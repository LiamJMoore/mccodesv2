#!/usr/bin/env python3
"""LMCodes: the ground of a life among them (engine/mods/Among.php): the name, the money, where residents live, the one step, and the lines other pages have for it.

    python3 tests/v4/among.py        (needs a fresh game from tools/dev/setup.php)

Everything is set by hand, so nothing turns on luck or on the hour. What is below the pages is in tests/v4/among_engine.php.
"""
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out|Critical Error")
ME = 2


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def body_of(s, at, data=None):
    code, _, body = s.get("/" + at, data)
    if code != 200 or BAD.search(body):
        check(False, f"{at} opens", (code, BAD.search(body)))
    return body.split('<div class="page">')[-1].split('class="foot"')[0]


def asked(s, at):
    """how many queries a page takes, by the page's own count, which only staff are shown. The second time, when what is made once is there"""
    sql(f"UPDATE users SET user_level = 2, new_events = 0 WHERE userid = {ME}")
    s.get("/" + at)
    m = re.search(r'class="foot">(\d+) queries', s.get("/" + at)[2])
    sql(f"UPDATE users SET user_level = 1 WHERE userid = {ME}")
    return int(m.group(1)) if m else 999


r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/among_engine.php")], capture_output=True, text=True, errors="replace", cwd=ROOT)
print(r.stdout + r.stderr, flush=True)
check(r.returncode == 0, "everything below the pages")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target')")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
    sql(f"UPDATE users SET level = 10, location = 1, jail = 0, hospital = 0, brave = maxbrave, money = 5000 WHERE userid = {ME}")
    sql("DELETE FROM v4_among_trouble; DELETE FROM v4_among_name")
    who = one("SELECT MIN(userid) FROM v4_residents WHERE state = 1 AND home = 1")
    sql(f"UPDATE users SET username = 'Ada Quill (resident)', location = 1, jail = 0, hospital = 0 WHERE userid = {who}")
    me = Session(srv.base)
    me.login("player1", "playerpass1")

    print("The two pages")
    for at in ("known.php", "block.php"):
        body = body_of(me, at)
        check("<h3>" in body and len(body) > 100, f"{at} says something, whatever there is to say", body[:300])
        late = body_of(me, at, {"verf": "wrong", "part": "name", "do": "x"})
        check("expired" in late.lower() or "Send it again" in late or "again" in late, "and an old form is not taken", late[:400])
        check(asked(me, at) <= 24, "within its queries", asked(me, at))
    check(body_of(me, "known.php?t=999999") == body_of(me, "known.php") or "999999" not in body_of(me, "known.php?t=999999"), "a trouble that is nobody's is no page of its own")
    check(one(f"SELECT COUNT(*) FROM v4_among_me WHERE userid = {ME} AND wide > 0") == "1", "whoever looks at their block has one")

    print("What other pages have of it")
    seen = asked(me, f"viewuser.php?u={who}")
    check("a_name" in open(os.path.join(ROOT, "engine/mods/Among.php")).read() and seen <= 24, "a resident's profile is within its queries", seen)
    body_of(me, f"viewuser.php?u={who}")
    got = json.loads(php(f"""global $ir; $ir = $me = $db->row('SELECT * FROM `users` WHERE `userid` = {ME}');
        $db->run("INSERT INTO `v4_among_name` (`userid`, `city`, `trust`, `at`, `today`) VALUES ({ME}, 1, 400, ?, '')", [time()]);
        among_remember({who}, {ME}, 'cell', 1, 'You | got him out.', '', 3);
        $db->insert('v4_among_trouble', ['userid' => {ME}, 'resident' => {who}, 'kind' => 'debt', 'city' => 1, 'facts' => '{{}}', 'made' => time(), 'ends' => time() + 9000]);
        $r = $db->row('SELECT `r`.*, ' . among_view_sql({ME}) . ' FROM `v4_residents` AS `r` WHERE `r`.`userid` = {who}');
        $asked = $db->num_queries; $v = among_view($r); $line = among_say($r, $me, 'As it was.'); $panel = among_panel($r, $me); $none = among_view(['home' => 1]);
        echo json_encode(['v' => $v, 'line' => $line, 'asked' => $db->num_queries - $asked, 'none' => $none, 'today' => among_today({ME}, time()), 'other' => among_today(3, time())]);"""))
    v = got["v"]
    check(v["name"]["key"] == "name" and v["name"]["lean"] == "trust" and v["trouble"]["state"] == "offered" and v["memory"]["text"] == "You | got him out." and v["address"]["no"] > 0, "one question tells a profile the name, the trouble, the memory and the door", got)
    check(got["asked"] == 0 and got["line"] != "", "and what is made of it asks nothing more", got["asked"])
    check(got["none"]["trouble"] is None and got["none"]["memory"] is None and got["none"]["name"]["band"] == 0 and not got["none"]["near"], "without it nothing is known, and nothing breaks", got["none"])
    check(len(got["today"]) == 1 and "Ada Quill (resident)" in got["today"][0]["t"] and got["other"] == [], "who would like a word is a line on the city's day, for the one they want", got["today"])
    city = body_of(me, "explore.php")
    check("Ada Quill (resident) would like a word with you" in html.unescape(city) and "known.php?t=" in city, "and there it is")
    check(asked(me, "explore.php") <= 24, "the city page is within its queries", asked(me, "explore.php"))
    sql("UPDATE v4_among_trouble SET ends = 5")
    check("Ada Quill (resident) would like a word" not in body_of(me, "explore.php"), "until it is too late")
    for at, most in (("streets.php", 24), ("welcome.php", 24), ("index.php", 25)):         # the home page of somebody who is not new took 25 in a bare game before any of this, and takes none for it
        body_of(me, at)
        check(asked(me, at) <= most, f"{at} takes no more than it did", asked(me, at))

    print("What is done on a page")
    sql(f"DELETE FROM v4_among_name; DELETE FROM v4_among_deeds; UPDATE users SET jail = 30, location = 1 WHERE userid = {who}; UPDATE users SET money = 90000000, jail = 0 WHERE userid = {ME}")
    page = me.get("/jail.php")[2]
    verf = re.search(r"name='verf' value='([^']+)'", page.split('<div class="page">')[-1])
    me.get(f"/jailbail.php?ID={who}", {"verf": verf.group(1) if verf else ""})
    check(one(f"SELECT jail FROM users WHERE userid = {who}") == "0", "bail is paid for a resident")
    got = sql(f"SELECT deed, n, city FROM v4_among_deeds WHERE userid = {ME}")
    check([list(map(str, x)) for x in got] == [["freed", "1", "1"]], "and it is known in that city", got)
    check(int(one(f"SELECT next FROM v4_among_me WHERE userid = {ME}")) > 0, "and they are looked after from now on")

    print("The lines in other files")
    for f, line in (("engine/mods/Living.php", "among_deed($userid, $deed, $times)"), ("engine/mods/Business.php", "among_did((int)$f['owner'], 'wages', (int)$f['city']"), ("engine/mods/Crisis.php", "$job < 0 || among_did($userid, 'crisis')"),
                    ("engine/mods/ResidentLives.php", "among_moves_in($a, $b)"), ("register.php", "among_first_arrive($made)"), ("staff_users.php", "among_forget($id)"), ("streets.php", "among_trouble_street($id, $city, $at)"),
                    ("welcome.php", "among_first_html($ir)"), ("index.php", "'among_home' => [$ir]")):
        check(line in open(os.path.join(ROOT, f), encoding="latin-1").read(), f"{f} still has its one")

print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
sys.exit(1 if failed else 0)
