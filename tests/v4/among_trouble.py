#!/usr/bin/env python3
"""LMCodes: their trouble (engine/mods/AmongTrouble.php) on its pages: heard, chosen, ended and remembered.

    python3 tests/v4/among_trouble.py        (needs a fresh game from tools/dev/setup.php)

Everything is set by hand, so nothing turns on luck or on the hour. What is below the pages is in tests/v4/among_trouble_engine.php.
"""
import html
import os
import re
import subprocess
import sys
import threading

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


def form(body, words):
    """the fields of the form whose button says this"""
    for f in re.findall(r"<form.*?</form>", body, re.S):
        if words in html.unescape(re.sub(r"<[^>]+>", " ", f)):
            return dict(re.findall(r"<input type='hidden' name='([^']+)' value='([^']*)'", f))
    return {}


r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/among_trouble_engine.php")], capture_output=True, text=True, errors="replace", cwd=ROOT)
print(r.stdout + r.stderr, flush=True)
check(r.returncode == 0, "everything below the pages")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target')")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
    for t in ("trouble", "memory", "kept", "hand", "name", "deeds", "me"):
        sql(f"DELETE FROM v4_among_{t}")
    sql("DELETE FROM v4_resident_ties; DELETE FROM v4_resident_hands; DELETE FROM v4_life_lines; DELETE FROM v4_fights; UPDATE v4_residents SET rival = 0, home = 1, state = 1; UPDATE users SET jail = 0, hospital = 0, gang = 0, location = 1 WHERE user_level = 0")
    a, b = (int(x[0]) for x in sql("SELECT userid FROM v4_residents ORDER BY userid LIMIT 2"))
    sql("UPDATE v4_lives SET spouse = 0, sweet = 0, heir = 0, parent = 0, gone = 0")
    sql(f"UPDATE v4_lives SET parent = {b}, kin = 'grown' WHERE userid = {a}; UPDATE users SET username = 'Ada <Quill> (resident)', gender = 'Female', money = 50000 WHERE userid = {a}; UPDATE users SET username = 'Bertie Moss (resident)', gender = 'Male', jail = 60 WHERE userid = {b}")
    sql(f"UPDATE users SET level = 20, location = 1, jail = 0, hospital = 0, energy = maxenergy, brave = maxbrave, money = 500000 WHERE userid = {ME}")
    n = int(php(f"echo among_trouble_deal({ME}, ['cell'], {a});") or 0)
    check(n > 0, "somebody has a relation in a cell, and says so", n)
    me = Session(srv.base)
    me.login("player1", "playerpass1")
    you = Session(srv.base)
    you.login("player2", "playerpass2")

    print("From being asked to being thanked")
    page = body_of(me, "known.php")
    check("Somebody would like a word" in page and f"known.php?t={n}" in page and "Ada &lt;Quill&gt;" in page and "<Quill>" not in page, "it is on the page of what they are known for", page[:600])
    seen = body_of(me, f"viewuser.php?u={a}")
    check(f"known.php?t={n}" in seen and "Hear them out" in seen, "and on their profile")
    check(asked(me, f"viewuser.php?u={a}") <= 24 and asked(me, "known.php") <= 24, "which take no more than they may", (asked(me, f"viewuser.php?u={a}"), asked(me, "known.php")))
    check(f"known.php?t={n}" in body_of(me, "explore.php"), "and in the city")
    spots = [k for k in re.findall(r"streets\.php\?at=(\w+)", body_of(me, "streets.php")) if f"known.php?t={n}" in body_of(me, f"streets.php?at={k}")]
    check(len(set(spots)) == 1, "and in one part of town", spots)
    check(f"known.php?t={n}" not in body_of(you, f"viewuser.php?u={a}") and "Ada" not in body_of(you, f"known.php?t={n}"), "for nobody else")
    page = body_of(me, f"known.php?t={n}")
    said = body_of(me, f"known.php?t={n}", form(page, "Hear them out"))
    text = html.unescape(re.sub(r"<[^>]+>", " ", said))
    check("My father Bertie Moss has gone in for 60 minutes" in text and "Pay the fine" in text and "You pay $" in text and "in 100" in text and "5 energy" in text and "twenty minutes more" in text, "all of it is said, with what each way takes and risks", text[:900])
    check("{" not in text and one(f"SELECT state FROM v4_among_trouble WHERE id = {n}") == "open", "and nothing is left out", text[:600])
    check(asked(me, f"known.php?t={n}") <= 24, "within its queries", asked(me, f"known.php?t={n}"))
    late = body_of(me, f"known.php?t={n}", dict(form(said, "Pay the fine"), verf="wrong"))
    check(one(f"SELECT jail FROM users WHERE userid = {b}") == "60", "nothing happens without the page's own token", late[:300])
    page = body_of(me, f"known.php?t={n}")
    was = int(one(f"SELECT money FROM users WHERE userid = {ME}"))
    cost = int(one(f"SELECT sum FROM v4_among_trouble WHERE id = {n}"))
    # two presses at the same moment, from two browsers
    two = Session(srv.base)
    two.login("player1", "playerpass1")
    forms = [form(page, "Pay the fine"), form(body_of(two, f"known.php?t={n}"), "Pay the fine")]
    if one(f"SELECT 1 FROM v4_among_trouble WHERE id = {n} AND state = 'open'") == "1":
        got = [None, None]

        def press(i, s):
            got[i] = s.get(f"/known.php?t={n}", forms[i])[2]
        ts = [threading.Thread(target=press, args=(i, s)) for i, s in enumerate((me, two))]
        [t.start() for t in ts]
        [t.join() for t in ts]
        if one(f"SELECT state FROM v4_among_trouble WHERE id = {n}") == "open":       # the second login ended the first one, and neither of them was let in: once more by the one that is
            page = body_of(two, f"known.php?t={n}")
            two.get(f"/known.php?t={n}", form(page, "Pay the fine"))
    fee = int(one(f"SELECT 50000 - money FROM users WHERE userid = {a}"))
    now = int(one(f"SELECT money FROM users WHERE userid = {ME}"))
    check(one(f"SELECT jail FROM users WHERE userid = {b}") == "0" and now == was - cost + fee and 0 < fee, "the fine is paid once, by however many presses, and the door opens", (was, cost, fee, now))
    me = two
    page = body_of(me, f"known.php?t={n}")
    check("Bertie Moss is out" in html.unescape(re.sub(r"<[^>]+>", "", page)) and "Who will not forget it" in page and f"viewuser.php?u={b}" in page, "it is written down", page[:700])
    check("What you have been asked into" in body_of(me, "known.php"), "and kept")
    seen = html.unescape(re.sub(r"<[^>]+>", "", body_of(me, f"viewuser.php?u={a}")))
    check("They have not forgotten what you did." in seen and "You put your own" not in seen, "on the day itself only that it is not forgotten", "")
    sql("UPDATE v4_among_memory SET at = at - 90000")
    seen = html.unescape(re.sub(r"<[^>]+>", "", body_of(me, f"viewuser.php?u={a}")))
    check("You put your own money on that desk for Bertie Moss" in seen, "and she says so to their face", "")
    sql(f"UPDATE v4_among_memory SET at = 5; UPDATE v4_residents SET due = 2000000000 WHERE userid = {b}")
    theirs = body_of(you, f"viewuser.php?u={b}") + body_of(you, f"viewuser.php?u={a}")
    lines = " ".join(x[0] for x in sql("SELECT text FROM v4_life_lines"))
    check("bailed out of a cell" in lines and "player1" not in lines and "put your own money" not in theirs, "others read that he was bailed out, and not by whom", lines)
    check(one(f"SELECT COUNT(*) FROM v4_among_kept WHERE userid = {ME}") == "0", "and nobody is waiting for anybody")

    print("When somebody is not there")
    sql(f"DELETE FROM v4_among_trouble; DELETE FROM v4_among_memory; UPDATE users SET jail = 60 WHERE userid = {b}")
    n = int(php(f"echo among_trouble_deal({ME}, ['cell'], {a});") or 0)
    sql(f"UPDATE users SET jail = 0 WHERE userid = {b}")
    page = body_of(me, f"known.php?t={n}")
    check("It has seen to itself" in page and "So much the better" in page, "the page says that it is not true any more", page[:500])
    body_of(me, f"known.php?t={n}", form(page, "So much the better"))
    check(one(f"SELECT state FROM v4_among_trouble WHERE id = {n}") == "gone" and "It saw to itself" in body_of(me, f"known.php?t={n}"), "and then it is over")
    check("Nobody has heard of you" in body_of(me, "known.php") or "<h4>" in body_of(me, "known.php"), "and the page still has something to say")

print("\n" + (f"{failed} failed" if failed else "All of it holds"))
sys.exit(1 if failed else 0)
