#!/usr/bin/env python3
"""LMCodes: who rose and who fell, told as stories, and following somebody.  python3 tests/v4/stories.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import os
import re
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))



r = subprocess.run(["php", "tests/v4/stories_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "stories_engine.php passes", r.stderr or r.stdout[-300:])

BAD = r"Warning:|Notice:|Fatal|lights went out|\[\[[pgf]:|\{[a-z]+\}"


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def story(kind, who, head, body, at=3600, **more):
    cols = {"who": who, "them": 0, "gang": 0, "firm": 0, "weight": 70, "gangn": "", "firmn": "", **more}
    n = int(one("SELECT COALESCE(MAX(ref), 0) + 1 FROM v4_tales WHERE src = 't'"))
    keys = ", ".join(cols)
    vals = ", ".join(str(v) if isinstance(v, int) else f"'{v}'" for v in cols.values())
    sql(f"INSERT INTO v4_tales (at, kind, src, ref, head, body, watch, {keys}) VALUES (UNIX_TIMESTAMP() - {at}, '{kind}', 't', {n}, '{head}', '{body}', 'What comes next?', {vals})")
    return int(one(f"SELECT id FROM v4_tales WHERE src = 't' AND ref = {n}"))


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    for t in ("v4_tales", "v4_follow", "v4_follow_me", "v4_follow_log", "v4_wire", "v4_courier", "blacklist"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    sql("UPDATE users SET level = 20, signedup = UNIX_TIMESTAMP() - 90 * 86400, laston = UNIX_TIMESTAMP() WHERE userid BETWEEN 2 AND 6")
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    p.get("/index.php")
    code, _, body = p.get("/stories.php")
    check(code == 200 and "Nothing to tell" in body and "You follow nobody yet" in body and not re.search(BAD, body), "with nothing to tell it says so")
    who = [int(r[0]) for r in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid LIMIT 14")]
    sql(f"INSERT INTO gangs (gangNAME, gangDESC, gangPREF, gangSUFF, gangAMENT, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY) VALUES ('The &lt;b&gt;Bold', '', '', '', '', 100, {who[1]}, {who[1]}, 5)")
    gang = int(one("SELECT MAX(gangID) FROM gangs"))
    old = story("founded", who[0], f"The start of [[p:{who[0]}]]", f"[[p:{who[0]}]] began something.", 90000, weight=60)
    big = story("coup", who[0], f"[[p:{who[0]}]] has the chair", f"[[p:{who[0]}]] has taken [[g:{gang}]] from [[p:3]].\nNobody clapped.", 3600, them=3, gang=gang, weight=99)
    for i in range(16):
        story("scandal", who[2 + i % 8], f"Talk about [[p:{who[2 + i % 8]}]] {i}", f"[[p:{who[2 + i % 8]}]] was talked about.", 7200 + i * 60)

    code, _, body = p.get("/stories.php")
    check(code == 200 and not re.search(BAD, body) and body.count("<article") == 1 and "has the chair" in body and "The story so far" in body and f"stories.php?id={old}" in body, "the story of the day, and what went before it", re.sub(r"<[^>]+>", " ", body)[-900:])
    check("<b>Bold" not in body and "The &lt;b&gt;Bold" in body, "a gang's name is text", re.findall(r"The [^ ]{0,30}Bold", body)[:3])
    check(queries(body) <= 24 and len(gzip.compress(body.encode("latin-1", "replace"))) <= 24000, "a cheap page", [queries(body), len(gzip.compress(body.encode("latin-1", "replace")))])
    check("Follow player2" in body and "Older" in body and body.count("<li><p class='st-over'>") == 12, "a button for everybody in it, and twelve more below")
    ids = [re.findall(r"<h[34]><a href='stories.php\?id=(\d+)'", p.get("/stories.php?p=%d" % n)[2]) for n in (1, 2)]
    check(len(ids[1]) == 5 and not set(ids[0]) & set(ids[1]), "no story is on two pages", ids)
    check(p.get("/stories.php?p=2")[2].count("<li><p class='st-over'>") == 5, "and the rest on the next page", p.get("/stories.php?p=2")[2].count("<li><p class='st-over'>"))
    check("Talk about" not in p.get("/stories.php?of=gangs")[2] and "has the chair" in p.get("/stories.php?of=gangs")[2], "gangs alone")
    for bad in ("id=0", "id=-1", "id=99999999999999999999", "id=1%27", "of=nothing", "p=0", "p=99999999999", "see=else", "id[]=1", "of[]=x"):
        code, _, b = p.get(f"/stories.php?{bad}")
        check(code == 200 and "class=\"foot\"" in b and not re.search(BAD, b), f"{bad} is only a page")
    check("That story is gone" in p.get("/stories.php?id=888888")[2], "a story that is not there says so")

    # following, with the button and not otherwise
    tk = re.search(r"name=['\"]tk['\"] value=['\"]([^'\"]+)", body).group(1)
    n = lambda: int(one("SELECT COUNT(*) FROM v4_follow WHERE userid = 2"))  # noqa: E731
    p.get(f"/stories.php?do=follow&kind=p&id={who[0]}&tk={tk}")
    p.get("/stories.php", {"do": "follow", "kind": "p", "id": who[0]})
    p.get("/stories.php", {"do": "follow", "kind": "p", "id": who[0], "tk": "x" * 20})
    check(n() == 0, "a link or a form without the token follows nobody")
    b = p.get("/stories.php", {"do": "follow", "kind": "p", "id": who[0], "tk": tk})[2]
    check(n() == 1 and "You follow " in b and "Back to" in b and "Stop following" in b, "the button does")
    for kind, i in (("p", 2), ("p", 0), ("p", -4), ("q", 3), ("g", 999999), ("f", 999999), ("p", "1 OR 1")):
        p.get("/stories.php", {"do": "follow", "kind": kind, "id": i, "tk": tk})
    check(n() <= 2 and int(one("SELECT COUNT(*) FROM v4_follow WHERE target IN (0, 2, 999999)")) == 0, "oneself, nobody and what is not there cannot be followed", sql("SELECT kind, target FROM v4_follow"))
    sql("DELETE FROM v4_follow WHERE target = 1")
    with ThreadPoolExecutor(8) as pool:
        list(pool.map(lambda i: p.get("/stories.php", {"do": "follow", "kind": "p", "id": i, "tk": tk}), who + who[:2]))
    check(n() == 12, "sixteen presses at once are twelve followed", n())
    check(int(one("SELECT COUNT(*) FROM events WHERE evUSER <> 2 AND evTEXT LIKE '%follow%'")) == 0, "and nobody is told that they are", sql("SELECT evUSER, evTEXT FROM events WHERE evUSER <> 2 AND evTEXT LIKE '%follow%'"))
    sql(f"INSERT INTO v4_follow_log (kind, target, src, ref, at, who, text) VALUES ('p', {who[0]}, 't', 1, UNIX_TIMESTAMP(), 0, 'has <i>fallen</i> off a chair')")
    b = p.get("/stories.php")[2]
    check("1 new" in b and "&lt;i&gt;fallen" in b, "what became of them stands beside the stories, as text")
    b = p.get("/stories.php?see=mine")[2]
    check("off a chair" in b and "class='new'" in b and "12 of 12" in b and queries(b) <= 24, "and on a page of its own", queries(b))
    b = p.get("/stories.php?see=mine")[2]
    check("off a chair" in b and "class='new'" not in b, "which is new once")
    p.get("/stories.php?see=mine", {"do": "quiet", "quiet": 1, "tk": tk})
    check(one("SELECT quiet FROM v4_follow_me WHERE userid = 2") == "1" and "Ring the bell for them" in p.get("/stories.php?see=mine")[2], "the bell can be left out of it")
    p.get("/stories.php", {"do": "unfollow", "kind": "p", "id": who[0], "tk": tk})
    check(n() == 11, "and anybody let go")
    b = p.get("/stories.php?see=mine", {"do": "unfollow", "kind": "p", "id": one("SELECT MAX(target) FROM v4_follow WHERE userid = 2 AND kind = 'p'"), "tk": tk})[2]
    check(n() == 10 and "You have let " in b and "Back to" in b, "by name, and with the way back")
    code, _, b = p.get("/stories.php?see=mine", {"do": "unfollow", "kind": "p", "id": 5, "tk[]": "x"})
    check(code == 200 and n() == 10, "a token that is a list is no token, and no fault", code)

    # taking a story out
    p.get("/stories.php", {"do": "drop", "id": big, "tk": tk})
    check(one(f"SELECT kind FROM v4_tales WHERE id = {big}") == "coup" and "Take this story out" not in p.get(f"/stories.php?id={big}")[2], "a player cannot take a story out")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    b = a.get(f"/stories.php?id={old}")[2]
    atk = re.search(r"name=['\"]tk['\"] value=['\"]([^'\"]+)", b).group(1)
    a.get("/stories.php", {"do": "drop", "id": old, "tk": atk})
    a.get("/stories.php", {"do": "drop", "id": old, "tk": atk})
    check(int(one(f"SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Took story {old} out%'")) == 1, "which the staff log has once, however often it is pressed")
    check("Take this story out" in b and one(f"SELECT kind FROM v4_tales WHERE id = {old}") == "gone" and "That story is gone" in p.get(f"/stories.php?id={old}")[2], "staff can")

    # where else it is met
    b = p.get("/index.php")[2]
    check("The story today" in b and "has the chair" in b, "the home page has the story of the day")
    p.get("/index.php")
    check(queries(p.get("/index.php")[2]) <= 24, "and stays cheap", queries(p.get("/index.php")[2]))
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 10 * 3600 WHERE userid = 2")
    b = p.get("/loggedin.php")[2]
    check("The story to catch up on" in b and f"stories.php?id={big}" in b and queries(b) <= 24, "so has the page for somebody who was away", queries(b))
    page = "/viewuser.php?u=" + one("SELECT MIN(target) FROM v4_follow WHERE userid = 2 AND kind = 'p'")        # whichever twelve of the fourteen were quickest
    p.get(page)                                                                # the first look at anybody fills their showcase
    b = p.get(page)[2]
    check("Stop following" in b and queries(b) <= 24, "a profile has the button, and knows", queries(b))
    b = p.get(f"/gangs.php?action=view&ID={gang}")[2]
    check("Follow this gang" in b and queries(b) <= 24 and not re.search(BAD, b), "so has a gang", queries(b))
    sql("UPDATE v4_tales SET at = UNIX_TIMESTAMP(CURDATE()) - 3000 WHERE src = 't' AND kind <> 'gone'")
    sql("DELETE FROM v4_courier")                                    # today's was printed with the first page
    b = p.get("/newspaper.php")[2]
    check("Up and down" in b and "stories.php?id=" in b and not re.search(BAD, b) and "<b>Bold" not in b, "the paper has them", [b.count("stories.php?id="), re.findall(".{60}(?:" + BAD + "|<b>Bold).{20}", b)[:3]])
    check(len(gzip.compress(b.encode("latin-1", "replace"))) <= 24000 and queries(p.get("/newspaper.php")[2]) <= 24, "within its size", len(gzip.compress(b.encode("latin-1", "replace"))))

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
