#!/usr/bin/env python3
"""LMCodes: The Fourth Column, end to end.

    python3 tests/v4/saga.py

Needs a fresh game from tools/dev/setup.php. Player 2's story is wiped. The text files are checked by tests/v4/saga_walk.php
(every way through, no database) and tests/v4/saga_play.php (all fourteen chapters played for real, demands refused until met).
"""
import json
import os
import re
import subprocess
import sys
import threading

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18940))
BAD = r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught \w+|QUERY ERROR|mysqli_sql_exception|Something broke"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def purse():
    return tuple(int(float(x)) for x in sql("SELECT money, crystals, exp FROM users WHERE userid = 2")[0])


def token(page):
    m = re.search(r"<form[^>]*action='saga\.php[^']*'.*?name=['\"]verf['\"] value=['\"]([^'\"]+)", page, re.S)
    return m.group(1) if m else ""


def script(name, *args):
    r = subprocess.run(["php", os.path.join(gamelib.ROOT, "tests", "v4", name), *map(str, args)], capture_output=True, text=True, cwd=gamelib.ROOT)
    try:
        return json.loads(r.stdout.strip().splitlines()[-1])
    except (ValueError, IndexError):
        return {"broken": (r.stdout + r.stderr)[:600]}


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def fresh(level=5):
    sql("DELETE FROM v4_saga WHERE userid = 2; DELETE FROM v4_saga_marks WHERE userid = 2; DELETE FROM v4_saga_log WHERE userid = 2; DELETE FROM v4_saga_things WHERE userid = 2; DELETE FROM v4_saga_post WHERE userid = 2; DELETE FROM v4_chases WHERE userid = 2")
    sql(f"UPDATE users SET level = {level}, exp = 0, money = 100000, crystals = 10, hospital = 0, jail = 0, location = 1 WHERE userid = 2")
    sql("REPLACE INTO v4_story (userid, chapter, began, base, choices, finished) VALUES (2, 10, 1, '{}', '{\"finch\":\"kept\",\"crane\":\"took\",\"end\":\"burn\"}', 1)")


def go(s, chapter, node, pick, path="/saga.php"):
    page = s.get(path)[2]
    return s.get("/saga.php", {"do": "choose", "chapter": chapter, "node": node, "pick": pick, "verf": token(page)})[2]


def where():
    r = sql("SELECT chapter, node, run, paid FROM v4_saga WHERE userid = 2")
    return (int(r[0][0]), r[0][1], int(r[0][2]), int(r[0][3])) if r else None


def put(chapter, node, marks="{}"):
    sql(f"UPDATE v4_saga SET chapter = {chapter}, node = '{node}', marks = '{marks}', trail = '[]', finished = 0 WHERE userid = 2")


def text():
    w = script("saga_walk.php", 1500)
    check(w.get("faults") == [], "every scene leads somewhere, every test has two ways out, every name exists", w.get("faults", w))
    check(len(w.get("ends", {})) == 6 and "?" not in w.get("ends", {}), "all six endings are reached, and nothing else", w.get("ends"))
    check(w.get("letters_never") == [] and w.get("scenes_never") == [], "every scene and every letter is there for somebody", (w.get("letters_never"), w.get("scenes_never")))
    check(w.get("never_set") == [], "nothing is asked about that nobody could have done", w.get("never_set"))
    raw = b"".join(open(os.path.join(gamelib.ROOT, "engine", "saga", f), "rb").read() for f in os.listdir(os.path.join(gamelib.ROOT, "engine", "saga")))
    check(all(b < 128 for b in raw), "the text files are plain ASCII")


def played():
    for seed in (3, 8):
        p = script("saga_play.php", seed)
        check(p.get("wrong") == [] and p.get("finished") is True, f"all fourteen chapters can be played for real, and no demand is met by asking (seed {seed})", p)
        check(p.get("chapters") == 14 and p.get("ending") and p.get("ending") == p.get("did"), "and other pages can see how it ended", p)
        money = sum(x["money"] for x in p.get("pay", {}).values())
        check(0 < money < int(php("echo phone_day(97);")) / 2, "the whole of it pays less than half an ordinary day at its last level", money)
    return p


def pages(srv, s):
    sql("DELETE FROM v4_story WHERE userid = 2; DELETE FROM v4_saga WHERE userid = 2")
    page = s.get("/saga.php")[2]
    check("Another story first" in page and where() is None, "it does not begin before the first ten chapters are done")
    fresh(4)
    page = s.get("/saga.php")[2]
    check("somebody of level 5" in page and "name='pick'" not in page, "a chapter waits for its level, and says so")
    s.get("/saga.php", {"do": "choose", "chapter": 1, "node": "start", "pick": 0, "verf": token(s.get("/story.php")[2]) or "x"})
    check(where()[1] == "start", "without the page's own token nothing happens")
    fresh()
    page = s.get("/saga.php")[2]
    check("A Card for the Lodger" in page and "flake of ledger" in page and "awaiting trial" not in page, "the first page remembers how the last story ended")
    check(not re.search(BAD, page), "no errors on the page")
    check("class='sg'" not in page, "the page keeps off the class the staff badge uses")
    s.get("/saga.php", {"do": "choose", "chapter": 1, "node": "start", "pick": 0})
    check(where()[1] == "start", "a choice without a token changes nothing")
    for bad in ((1, "alley", 0), (2, "start", 0), (1, "start", 7), (99, "start", 0), (1, "nowhere' OR 1=1", 0)):
        go(s, *bad)
    check(where() == (1, "start", 1, 0), "scenes, chapters and lines that are not in front of the player are refused", where())
    page = go(s, 1, "start", 0)
    check(where()[1] == "mags" and "burnt it" in page, "a choice leads to its scene", where())
    check(one("SELECT value FROM v4_saga_marks WHERE userid = 2 AND mark = 'showed'") == "mags" and php("echo saga_did(2, 'showed'), saga_did(2, 'showed', 'cal') ? 1 : 0, saga_did(3, 'showed');") == "mags0", "and leaves a mark that other pages can read")
    page = go(s, 1, "mags", 0)
    check(where()[1] == "hunt" and "0 of 6" in page, "a scene says what it wants, and how far along that is")
    sql("REPLACE INTO v3_progress VALUES (2, 'encounters', 6)")
    t = token(s.get("/saga.php")[2])
    sql("REPLACE INTO v3_progress VALUES (2, 'encounters', 5)")
    page = s.get("/saga.php", {"do": "choose", "chapter": 1, "node": "hunt", "pick": 0, "verf": t})[2]
    check(t != "" and where()[1] == "hunt" and "something you need" in page, "and does not go on without it")
    sql("REPLACE INTO v3_progress VALUES (2, 'encounters', 6)")
    go(s, 1, "hunt", 0)
    check(where()[1] == "alley", "and goes on when it is done", where())
    sql("UPDATE users SET hospital = 5 WHERE userid = 2")
    page = go(s, 1, "alley", 0, "/saga.php?v=journal")
    check(where()[1] == "alley" and "in hospital" in s.get("/saga.php")[2], "from a hospital bed it can be read and not played")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    # money for a dinner: taken once, whoever asks at the same time
    ready = []
    for _ in range(5):
        x = Session(srv.base)
        x.login("player1", "playerpass1")
        ready.append((x, token(x.get("/saga.php")[2])))
    before = purse()
    gate = threading.Barrier(5)

    def at_once(x, t, post):
        gate.wait()
        x.get("/saga.php", dict(post, verf=t))

    def all_at_once(post, path="/saga.php"):
        these = [(x, token(x.get(path)[2])) for x, _ in ready]
        check(all(t for _, t in these), "the form is there for all five logins")
        th = [threading.Thread(target=at_once, args=(x, t, post)) for x, t in these]
        [t.start() for t in th]
        [t.join() for t in th]

    all_at_once({"do": "choose", "chapter": 1, "node": "alley", "pick": 0})
    check(where()[1] == "fed" and before[0] - purse()[0] == 100, "five requests at once pay for one dinner", (where(), before, purse()))
    check(one("SELECT COUNT(*) FROM v4_saga_log WHERE userid = 2 AND text LIKE '%plate of stew%'") == "1", "and write it down once")
    before = purse()
    all_at_once({"do": "choose", "chapter": 1, "node": "fed", "pick": 0})
    after = purse()
    day = int(php("echo phone_day(5);"))
    paid = (after[0] - before[0], after[1] - before[1])
    pay = round(day * .05 / 5) * 5                             # and the medal for a first chapter, $500 and a crystal, if it was not had before
    check(where() == (2, "start", 1, 1) and paid in ((pay, 2), (pay + 500, 3)), "five at once close a chapter once, and are paid once", (where(), before, after, day))
    check(one("SELECT COUNT(*) FROM v4_saga_things WHERE userid = 2") == "1" and "grey card" in s.get("/saga.php?v=shelf")[2], "there is something on the shelf")
    # the post
    check(one("SELECT GROUP_CONCAT(letter) FROM v4_saga_post WHERE userid = 2") == "grieve1" and "ironmongers" not in s.get("/saga.php?v=post")[2], "a letter is on its way, and is not there yet")
    sql("INSERT INTO v4_saga_post (userid, run, letter, at) VALUES (2, 1, 'grieve2', 5); UPDATE v4_saga_post SET at = 5 WHERE userid = 2")
    s.get("/index.php")
    check(one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%saga.php?v=post%'") == "1", "when it comes there is one notice for all of it")
    s.get("/index.php")
    page = s.get("/saga.php?v=post")[2]
    check("ironmongers" in page and "Send it back" in page and one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%saga.php?v=post%'") == "1", "and it can be read")
    letter = one("SELECT id FROM v4_saga_post WHERE userid = 2 AND letter = 'grieve2'")
    sql("INSERT INTO v4_saga_post (userid, run, letter, at) VALUES (3, 1, 'grieve2', 5)")
    theirs = one("SELECT id FROM v4_saga_post WHERE userid = 3")
    s.get("/saga.php?v=post", {"do": "answer", "id": theirs, "pick": 0, "verf": token(page)})
    check(one(f"SELECT answer FROM v4_saga_post WHERE id = {theirs}") == "0", "somebody else's letter cannot be answered")
    sql("DELETE FROM v4_saga_post WHERE userid = 3")
    all_at_once({"do": "answer", "id": letter, "pick": 0}, "/saga.php?v=post")
    marks = json.loads(one("SELECT marks FROM v4_saga WHERE userid = 2"))
    check(one(f"SELECT answer FROM v4_saga_post WHERE id = {letter}") == "1" and marks.get("grievepaid") == "yes" and int(marks.get("mercy", 0)) == 2, "a letter is answered once, and the answer counts", marks)
    check("plate of stew" in s.get("/saga.php?v=journal")[2], "the journal tells it back")
    for v in ("people", "shelf", "journal&run=99", "nonsense"):
        check(not re.search(BAD, s.get("/saga.php?v=" + v)[2]), f"no errors at {v}")


def tests(s):
    put(1, "alley")
    odds = [json.loads(php(f"$db->run('UPDATE userstats SET strength = {n} WHERE userid = 2'); echo json_encode(saga_odds(['force', 1], $db->row('SELECT * FROM users WHERE userid = 2'), saga_row(2)));"))["chance"] for n in (1, 60, 100000)]
    check(odds[0] < odds[1] < odds[2] and odds[0] >= 12 and odds[2] <= 92, "a test is read off the player: weak, ordinary and strong", odds)
    page = s.get("/saga.php")[2]
    check("in 100" in page and "Strength" in page, "and the page says the chance and what makes it up")
    seen = set()
    sql("UPDATE userstats SET strength = 60 WHERE userid = 2")
    for _ in range(40):
        put(1, "alley")
        sql("UPDATE users SET hospital = 0, jail = 0 WHERE userid = 2; DELETE FROM v4_chases WHERE userid = 2")
        go(s, 1, "alley", 1)
        seen.add(where()[1])
        if seen >= {"beat", "lost"}:
            break
    check(seen == {"beat", "lost"}, "failing leads somewhere else, and stops nothing", seen)
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")


def again(s, p):
    # saga_play.php left the player at the end of it
    check(where()[3] == 14, "the last chapter was paid for", where())
    page = s.get("/saga.php")[2]
    check("The end" in page and not re.search(BAD, page), "a finished story says how it finished")
    check("By another road" in s.get("/saga.php?v=journal")[2], "and offers the acts again")
    before = purse()
    t = token(s.get("/saga.php?v=journal")[2])
    s.get("/saga.php", {"do": "again", "act": 9, "verf": t})
    check(where()[2] == 1, "an act that is not there cannot be told again")
    s.get("/saga.php", {"do": "again", "act": 3, "verf": token(s.get("/saga.php?v=journal")[2])})
    check(where() == (10, "start", 2, 14), "the third act begins again", where())
    check(one("SELECT MAX(chapter) FROM v4_saga_log WHERE userid = 2 AND run = 2") == "9", "and the journal keeps what came before it")
    check(php("echo saga_did(2, 'ending');") == p["ending"], "the city still remembers the first ending")
    s.get("/saga.php", {"do": "again", "act": 3, "verf": token(s.get("/saga.php?v=journal")[2])})
    check(where()[2] == 2, "and not again until it has been played")
    sql("UPDATE users SET level = 97, location = 1, hospital = 0, jail = 0 WHERE userid = 2; DELETE FROM v4_chases WHERE userid = 2")
    put(14, "start", '{"ending":"chair","mercy":"0"}')
    node = php("foreach (saga_scenes(14) as $k => $s) { foreach ($s['options'] as $i => $o) { if ($o['ways'][0]['to'] === 'end' && $o['need'] === '' && !$o['if']) { echo $k, ' ', $i; exit; } } }").split()
    put(14, node[0], '{"ending":"chair","mercy":"0"}')
    go(s, 14, node[0], node[1])
    check(purse() == before and one("SELECT finished > 0 FROM v4_saga WHERE userid = 2") == "1", "another ending pays nothing", (before, purse()))
    check(one("SELECT COUNT(*) FROM v4_saga_things WHERE userid = 2 AND thing LIKE 'end\\_%'") in ("1", "2"), "and goes on the shelf beside the first")
    check("title='" in s.get("/viewuser.php?u=2")[2] and "profile-saga" in s.get("/viewuser.php?u=2")[2], "a profile shows what they have brought back")


def main():
    with Server(PORT) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        text()
        pages(srv, s)
        tests(s)
        p = played()
        again(s, p)
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
