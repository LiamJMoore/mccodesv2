#!/usr/bin/env python3
"""LMCodes: your block (engine/mods/AmongBlock.php): the page, a day of somebody's, tea and soup, and moving.

    python3 tests/v4/among_block.py        (needs a fresh game from tools/dev/setup.php)

Everything is set by hand, so nothing turns on luck or on the hour. What is below the page is in tests/v4/among_block_engine.php.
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


r = subprocess.run(["php", os.path.join(ROOT, "tests/v4/among_block_engine.php")], capture_output=True, text=True, errors="replace", cwd=ROOT)
print(r.stdout + r.stderr, flush=True)
check(r.returncode == 0, "everything below the page")

raw = b"".join(open(os.path.join(ROOT, f), "rb").read() for f in ("engine/among/block.php", "engine/mods/AmongBlock.php", "css/page/block.css"))
check(max(raw) < 128, "our words are plain")

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target')")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
    who = [int(x[0]) for x in sql("SELECT userid FROM v4_residents ORDER BY userid LIMIT 14")]
    for t in ("me", "news", "hand", "memory"):
        sql(f"DELETE FROM v4_among_{t}")
    sql("DELETE FROM v4_resident_bonds; DELETE FROM v4_resident_news")
    hour = int(php("echo date('G');"))
    sql(f"UPDATE v4_residents SET home = 2, flat = NULL, rival = 0, state = 1, doing = '', did_at = 0, starts = {(hour + 20) % 24}")
    for i, u in enumerate(who):
        sql(f"UPDATE v4_residents SET home = 1, flat = {80 + i // 3} WHERE userid = {u}; UPDATE users SET username = 'Neighbour {chr(65 + i)} (resident)', location = 1, jail = 0, hospital = 0 WHERE userid = {u}")
    a, b, c, d = who[:4]
    sql(f"UPDATE v4_residents SET rival = {b} WHERE userid = {a}; UPDATE v4_residents SET rival = {a} WHERE userid = {b}; UPDATE users SET hospital = 40 WHERE userid = {c}; UPDATE users SET jail = 40 WHERE userid = {d}")
    sql(f"UPDATE users SET level = 10, location = 1, jail = 0, hospital = 0, energy = maxenergy, laston = UNIX_TIMESTAMP(), lastip = CONCAT('10.9.', userid, '.1') WHERE userid IN (2, 3)")
    sql("INSERT INTO v4_among_me (userid, next, city, lot, wide, moved, taken, seen, at) VALUES (2, 4000000000, 1, 80, 5, UNIX_TIMESTAMP() - 2000000, 5, '', 0), (3, 4000000000, 1, 81, 3, UNIX_TIMESTAMP() - 2000000, 5, '', 0)")
    sql(f"INSERT INTO v4_among_news (userid, resident, kind, text, at) VALUES (2, {who[5]}, 'came', 'Neighbour F has moved in at number 2', UNIX_TIMESTAMP() - 500), (2, 9999, 'went', 'Horace Finch has moved to 9 Eel Street', UNIX_TIMESTAMP() - 900), (3, 9998, 'went', 'Somebody of theirs', UNIX_TIMESTAMP() - 900)")
    me = Session(srv.base)
    me.login("player1", "playerpass1")
    form = lambda body, do: re.search(r"<form action='block.php'(?:(?!</form>).)*name='do' value='" + do + r"'.*?</form>", body, re.S)
    verf = lambda body, do: re.search(r"name='verf' value='([^']+)'", form(body, do).group(0)).group(1)
    words_of = lambda s: re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", re.sub(r"<svg\b.*?</svg>", " ", s, flags=re.S))))

    print("The page")
    page = body_of(me, "block.php")
    text = words_of(page)
    check(all(f"block.php?who={u}#day" in page for u in who) and len(re.findall(r"class='bk-row'", page)) == 1, "a street with a window for everybody on it")
    lit = len(re.findall(r"class='bh'", page))
    check(lit == 13 + (1 if int(one("SELECT COUNT(*) FROM users WHERE userid = 3 AND laston > UNIX_TIMESTAMP() - 600")) else 0), "lit for who is up: twelve of them, the player, and the player next door", lit)
    check(page.count("class='bw'") == 1 and "12 of 14 neighbours are up" in text, "and not for whoever is on the ward or in a cell", text[:400])
    check(page.find("Real people on this street") < page.find("Who lives here") and "viewuser.php?u=3'" in page.split("Who lives here")[0] and "<li class='real'" in page, "players come first, and are marked")
    check(page.count("<li class='npc'") == 14 and "played by the computer" in text, "and residents are marked as what they are", page.count("<li class='npc'"))
    check("Neighbour A and Neighbour B do not speak. Under the same roof." in text, "who is not speaking to whom", text[text.find("Not on"):][:300])
    check("Neighbour F has moved in at number 2" in text and "Horace Finch has moved to 9 Eel Street" in text and "Somebody of theirs" not in text and "New here." in text, "who is new and who has gone, on this block and no other")
    check(page.find("New here, and gone") < page.find("Who lives here"), "and it comes before the list of everybody")
    check("Rooms in" not in text and form(page, "tea") is None, "nothing to press until a door is picked")
    check(asked(me, "block.php") <= 24 and asked(me, f"block.php?who={a}") <= 24, "within its queries", (asked(me, "block.php"), asked(me, f"block.php?who={a}")))
    size = len(gzip.compress(me.get(f"/block.php?who={a}")[2].encode("latin-1", "replace")))
    check(size <= 24000, "and within its weight", size)
    n = one("SELECT CONCAT(COUNT(*), '/', (SELECT `at` FROM v4_among_me WHERE userid = 2), '/', (SELECT COUNT(*) FROM v4_among_news)) FROM v4_among_me")
    body_of(me, "block.php")
    check(one("SELECT CONCAT(COUNT(*), '/', (SELECT `at` FROM v4_among_me WHERE userid = 2), '/', (SELECT COUNT(*) FROM v4_among_news)) FROM v4_among_me") == n, "looking at it writes nothing")

    print("Behind a door")
    day = body_of(me, f"block.php?who={a}")
    check("id='day'" in day and "On their feet from" in day and "Neighbour B" in words_of(day.split("id='day'")[1].split("</section>")[0]) and form(day, "tea") is not None, "a neighbour's day, and whom they do not speak to")
    check("id='day'" not in body_of(me, f"block.php?who={who[-1] + 1}") and "id='day'" not in body_of(me, "block.php?who=3"), "nobody else's day: not a stranger's, and not a player's")
    ward = body_of(me, f"block.php?who={c}")
    check("to the ward" in ward and form(ward, "pot") is not None and form(ward, "tea") is None, "somebody on the ward can be sent a pot")
    check("to the cells" in body_of(me, f"block.php?who={d}"), "and somebody in a cell")
    day = body_of(me, f"block.php?who={a}")
    said = body_of(me, "block.php", {"verf": verf(day, "tea"), "do": "tea", "who": a})
    check("A cup of tea" in said and "id='day'" in said and "your cup of tea for today" in said and one(f"SELECT standing FROM v4_resident_bonds WHERE resident = {a} AND userid = 2") == "1", "tea is had, and then it has been had", words_of(said)[:400])
    late = body_of(me, "block.php", {"verf": "wrong", "do": "pot", "who": c})
    check(one("SELECT COUNT(*) FROM v4_resident_bonds") == "1" and "A pot of soup" not in words_of(late), "an old form does nothing")

    print("On their profile, and moving away")
    prof = body_of(me, f"viewuser.php?u={a}")
    check(f"block.php?who={a}#day" in prof and "Lives on your block" in prof, "a neighbour's profile says so")
    other = one("SELECT MIN(userid) FROM v4_residents WHERE home = 2 AND state = 1")
    check("Lives on your block" not in body_of(me, f"viewuser.php?u={other}"), "and nobody else's does")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    away = body_of(me, f"block.php?who={b}")
    check("You are not in town yourself" in away and form(away, "tea") is None and form(away, "move") is not None, "from another city there is only the news, and rooms to be had")
    moved = body_of(me, "block.php", {"verf": verf(away, "move"), "do": "move"})
    check("You have moved" in moved and one("SELECT city FROM v4_among_me WHERE userid = 2") == "2" and "Horace Finch" not in moved, "they take them, and the old street is left behind")
    sql("UPDATE v4_residents SET home = 1, flat = NULL")
    empty = body_of(me, "block.php")
    check("Every other door is empty" in empty and "Who lives here" not in empty, "a street with nobody else on it is still a street")

print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
sys.exit(1 if failed else 0)
