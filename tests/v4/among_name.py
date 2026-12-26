#!/usr/bin/env python3
"""LMCodes: a name in each city (engine/mods/AmongName.php): what they call a player, who says it, and the doors it opens, on the pages.

    python3 tests/v4/among_name.py        (needs a fresh game from tools/dev/setup.php)

Everything is set by hand, so nothing turns on luck or on the hour. What is below the pages is in tests/v4/among_name_engine.php.
"""
import gzip
import html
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


def body_of(s, at, data=None):
    code, _, body = s.get("/" + at, data)
    if code != 200 or BAD.search(body):
        check(False, f"{at} opens", (code, BAD.search(body)))
    return body.split('<div class="page">')[-1].split('class="foot"')[0]


def token(body):
    m = re.search(r"name='part' value='name'", body)
    f = body[body.rfind("<form", 0, m.start()):] if m else ""
    v = re.search(r"name='verf' value='([^']+)'", f)
    return v.group(1) if v else ""


r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/among_name_engine.php")], capture_output=True, text=True, errors="replace", cwd=ROOT)
print(r.stdout + r.stderr, flush=True)
check(r.returncode == 0, "everything below the pages")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target')")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
    sql(f"UPDATE users SET level = 30, location = 1, jail = 0, hospital = 0, will = 10, maxwill = 100, user_level = 1 WHERE userid = {ME}")
    for t in ("doors", "name", "deeds", "hand", "trouble"):
        sql(f"DELETE FROM v4_among_{t}")
    who = one("SELECT MIN(userid) FROM v4_residents WHERE state = 1")
    sql(f"UPDATE v4_residents SET home = 1 WHERE userid = {who}; UPDATE users SET username = 'Ada Quill (resident)', location = 1, jail = 0, hospital = 0 WHERE userid = {who}")
    me = Session(srv.base)
    me.login("player1", "playerpass1")

    print("Before anybody has heard of them")
    body = body_of(me, "known.php")
    check("Nobody yet" in body and "Doors that are open" not in body and "kn-all" in body, "the page says so, and shows the cities")
    cities = int(one("SELECT COUNT(*) FROM cities"))
    shown, fold = (body.split("class='kn-all'")[1].split("class='kn-how'")[0] + "class='kn-rest'").split("class='kn-rest'")[:2]
    check(cities > 2 and "You are here" in shown and shown.count("<li") == 1 and fold.count("<li") == cities - 1, "where they are, and all the others in a fold", (cities, shown.count("<li"), fold.count("<li")))

    print("And after")
    sql(f"INSERT INTO v4_among_name (userid, city, trust, fear, since, at, today) VALUES ({ME}, 1, 400, 20, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), '')")
    sql(f"INSERT INTO v4_among_deeds (userid, city, deed, n, at, about) VALUES ({ME}, 1, 'wages', 12, UNIX_TIMESTAMP(), 'Odd & <Sons>')")
    sql(f"INSERT INTO v4_among_doors (userid, city, kind, resident, ref, facts, state, made, ends) VALUES ({ME}, 1, 'table', {who}, 0, '{{}}', 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 9000)")
    body = body_of(me, "known.php")
    check("A name in town" in body and "Nights' wages paid in full" in html.unescape(body) and "12 times" in body and "Odd &amp; &lt;Sons&gt;" in body, "what they call them, and the deed behind it, made safe")
    check("A table kept" in body and "Ada Quill" in body and "Sit down" in body, "and the door that is open")
    check("Marnie" not in body_of(me, "known.php?city=2").split("kn-town")[-1].split("kn-all")[0] and "Nobody yet" in body_of(me, "known.php?city=2"), "one city does not know what another does")
    shown = body_of(me, "known.php?city=3").split("class='kn-all'")[1].split("class='kn-rest'")[0]
    check("city=1#town" in shown and "city=3#town" in shown and shown.count("<li") == 2, "a city with a name in it is in sight, and so is the one that is looked at", shown.count("<li"))
    check("kn-town" in body_of(me, "known.php?city=99999"), "a city that is not there is another one")
    sql(f"UPDATE users SET user_level = 2 WHERE userid = {ME}")
    me.get("/known.php")
    raw = me.get("/known.php")[2]
    sql(f"UPDATE users SET user_level = 1 WHERE userid = {ME}")
    n = int((re.search(r'class="foot">(\d+) queries', raw) or [0, 999])[1])
    check(n <= 24, "within its queries", n)
    size = len(gzip.compress(raw.encode("latin-1", "replace")))
    check(size <= 24000, "and light enough", size)

    print("Pressed")
    door = one(f"SELECT id FROM v4_among_doors WHERE userid = {ME}")
    verf = token(body_of(me, "known.php"))
    got = body_of(me, "known.php", {"verf": "wrong", "part": "name", "do": "sit", "d": door})
    check(one(f"SELECT state FROM v4_among_doors WHERE id = {door}") == "open", "not without a token")
    got = body_of(me, "known.php", {"verf": token(got), "part": "name", "do": "sit", "d": door})
    check("You sat down" in got and one(f"SELECT state FROM v4_among_doors WHERE id = {door}") == "used" and int(one(f"SELECT will FROM users WHERE userid = {ME}")) == 40, "they sit down once", got[:500])
    check("A table kept</h4>" not in body_of(me, "known.php") and "Doors that are open" not in body_of(me, "known.php"), "and it is cleared away")
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    seen = body_of(other, "known.php")
    check("Odd &amp;" not in seen and "A name in town" not in seen and "Odd &amp;" not in body_of(other, f"viewuser.php?u={ME}"), "nobody else reads what they did")

    print("On a resident's profile")
    seen = html.unescape(body_of(me, f"viewuser.php?u={who}"))
    check("What they call you where they live" in seen and "a name in town" in seen, "it says what they call you here")
    check("What they call you where they live" not in body_of(other, f"viewuser.php?u={who}"), "and nothing to a stranger")

print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
sys.exit(1 if failed else 0)
