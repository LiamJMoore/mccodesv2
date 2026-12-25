#!/usr/bin/env python3
"""What a page gave away, and what a post could carry: forum posts and signatures as others read them, the faces in the hunter's room, and the
numbers of false notes. What needs no page, and what has to happen at one moment, is in tests/v4/hole_leaks_engine.php."""
import base64
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def page(s, path, data=None):
    code, _, body = s.get(path, data)
    assert code in (200, 302) and "Critical Error" not in body and "<b>Warning" not in body and "<b>Fatal" not in body, body[-600:]
    return body


def token(body, do=""):
    forms = re.findall(r"<form\b.*?</form>", body, re.S)
    for f in [f for f in forms if f"name='do' value='{do}'" in f] + forms:
        m = re.search(r"name='verf' value='([^']+)'", f)
        if m:
            return m.group(1)
    return ""


# ---- the forums ------------------------------------------------------------------------------------------------------
def forum(a, b):
    tangle = "[size=[font=[img=a@b.example]] x7q=1 [/font]] onx7q=1 [/size]"
    for t in ("forum_forums", "forum_topics", "forum_posts"):
        sql(f"DELETE FROM {t}")
    sql("INSERT INTO forum_forums (ff_id, ff_name, ff_desc, ff_lp_poster_name, ff_lp_t_name, ff_auth, ff_owner) VALUES (5, 'General', 'Talk', 'N/A', 'N/A', 'public', 0)")
    sql(f"UPDATE users SET forums_signature = '[i]Yours[/i] {tangle}' WHERE userid = 2")
    a.form("/forums.php?act=newtopic&forum=5", {"ft_name": "Hello", "ft_desc": "", "fp_text": f"[b]Good[/b] evening. {tangle}"}, "/forums.php?act=newtopicform&forum=5")
    tid = num("SELECT ft_id FROM forum_topics WHERE ft_name = 'Hello'")
    body = page(b, f"/forums.php?viewtopic={tid}")
    words, sign = (re.search(rf"<div class='{c}'>(.*?)</div>", body, re.S) for c in ("fm-words", "fm-sign"))
    check(tid > 0 and words and sign and "<b>Good</b> evening." in words.group(1) and "<i>Yours</i>" in sign.group(1), "a post and a signature are read by somebody else, with what they look like", body[-300:])
    for what, m in (("post", words), ("signature", sign)):
        left = re.sub(r"</?(?:b|i|font)>|<font (?:size|face|color)='[#A-Za-z0-9 ,+-]+'>", "", m.group(1))
        check("<" not in left and "x7q" in left, f"and what was typed into the middle of a tag is only words in the {what}", m.group(1))
    sql("UPDATE users SET forums_signature = '' WHERE userid = 2")


# ---- the hunter's room -----------------------------------------------------------------------------------------------
def drawn(svg):
    """what the number of a face decides: the skin, the shape of the head and how long the hair is"""
    return re.search(r"M39 62h18v14l-9 9-9-9z' fill='(#\w+)'", svg).group(1), re.search(r"<path d='(M\d+ 42q0-18 \d+-18)", svg).group(1), "q-4 34 5 44h42" in svg


def hunter(a):
    sql("UPDATE users SET level = 20, exp = 0, money = 100000, energy = 24, maxenergy = 24, hp = 200, maxhp = 200, jail = 0, hospital = 0, location = 1 WHERE userid = 2")
    sql("DELETE FROM v4_hunts")
    sql("DELETE FROM v4_hunters")
    sql("DELETE FROM cities WHERE cityid > 1")
    sql("INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES (2, 'Saltgate', '', 1), (3, 'Vesper', '', 1), (4, 'Cinderford', '', 1), (5, 'Highmere', '', 1)")
    body = page(a, "/hunter.php")
    page(a, "/hunter.php", {"do": "take", "slot": 0, "n": 0, "verf": token(body, "take")})
    r = sql("SELECT id, TO_BASE64(data), TO_BASE64(play) FROM v4_hunts WHERE userid = 2")[0]
    data, play = (json.loads(base64.b64decode(x.replace("\\n", ""))) for x in r[1:])
    room = data["room"]
    for i, p in enumerate(room["people"]):                      # as it is kept: the one they want has the face on the file, the others any other
        p["sex"] = data["who"]["sex"]
        p["face"] = data["who"]["face"] if i == room["who"] else 1000 + 77 * i
    play.update({"known": 1, "noise": 0, "met": {"step": "room", "scene": "x", "place": "docks", "touched": num("SELECT UNIX_TIMESTAMP()"), "n": 0}})
    sql(f"UPDATE users SET location = {data['stops'][1]['city']} WHERE userid = 2")
    sql(f"UPDATE v4_hunts SET data = 0x{json.dumps(data).encode().hex()}, play = 0x{json.dumps(play).encode().hex()} WHERE id = {r[0]}")
    body = page(a, f"/hunter.php?c={r[0]}")
    file = re.search(r"<figure>(<svg class='bust'.*?</svg>)", body, re.S)
    six = re.findall(r"<button name='face' value='\d'>(<svg.*?</svg>)<span>(.*?)</span>", body, re.S)
    check(file and len(six) == 6 and len({x[1] for x in six}) == 6, "six people in a room, and no two are described alike", body[-400:])
    faces = [drawn(x[0]) for x in six]
    check(set(faces) == {drawn(file.group(1))}, "every one of them could be the face on the file, so far as a drawing can say", (drawn(file.group(1)), faces, room["who"]))
    sql("DELETE FROM v4_hunts")


# ---- false notes -----------------------------------------------------------------------------------------------------
def notes(a):
    plate, false, good = 1234567891, 1122334455, 1555666777
    sql("UPDATE users SET level = 40, money = 100000, jail = 0, hospital = 0, location = 1 WHERE userid = 2")
    stray = [{"k": k, "f": f, "v": 390, "l": 0, "at": 1} for k, f in ((false, 1), (good, 0))]

    def give():
        sql("DELETE FROM v4_funny WHERE userid = 2")
        sql(f"INSERT INTO v4_funny (userid, hand, quality, cut_at, seed, proofed, city, strays, passes) VALUES (2, 'abel', 60, UNIX_TIMESTAMP(), {plate}, 0, 1, '{json.dumps(stray)}', '{{}}')")

    def wrong(seed, n):
        return json.loads(subprocess.run(["php", "-r", "foreach (['helpers', 'Art', 'Bonus', 'Progress', 'Combat', 'mods/Payday', 'mods/Souls', 'mods/Dirt', 'mods/DirtAsk', 'mods/Funny'] as $f) require_once 'engine/' . $f . '.php'; "
                                         f"echo json_encode(funny_wrong({seed}, {n}));"], cwd=ROOT, capture_output=True, text=True).stdout)

    give()
    body = page(a, "/funny.php")
    check("Correct the plate" in body and body.count("class='stray'") == 2, "a proof to look at, and two odd notes")
    check(not [x for x in (plate, false, good) if str(x) in body], "the page does not say the numbers that decide what is wrong with them", [x for x in (plate, false, good) if str(x) in body])
    ids = re.findall(r"id='(m\d+-\w+)'", body)
    fors = re.findall(r"<label for='(m\d+-\w+)'", body)
    check(len(ids) == 36 and len(set(ids)) == 36 and sorted(ids) == sorted(fors), "every place on a note still has a box of its own", (len(ids), len(set(ids)), len(fors)))
    ks = [re.search(r"name='k' value='(\d+)'", x).group(1) for x in body.split("<div class='stray'>")[1:]]
    page(a, "/funny.php", [("do", "look"), ("k", ks[0]), ("verf", token(body, "look"))] + [("mark[]", x) for x in wrong(false, 2)])
    had = num("SELECT money FROM users WHERE userid = 2")
    page(a, "/funny.php", {"do": "hand", "k": ks[0], "verf": token(page(a, "/funny.php"), "hand")})
    got = num("SELECT money FROM users WHERE userid = 2") - had
    check(got == 468 and str(false) not in one("SELECT strays FROM v4_funny WHERE userid = 2"), "the one that was looked at is the one the bank pays for", got)
    page(a, "/funny.php", {"do": "hand", "k": ks[0], "verf": token(page(a, "/funny.php"), "hand")})
    check(num("SELECT money FROM users WHERE userid = 2") - had == 468 and str(good) in one("SELECT strays FROM v4_funny WHERE userid = 2"), "pressed twice, it does not take the other one along")
    page(a, "/funny.php", {"do": "hand", "k": good, "verf": token(page(a, "/funny.php"), "hand")})
    check(num("SELECT money FROM users WHERE userid = 2") - had == 468 + 390, "a page that was open before the change still means the same note")
    body = page(a, "/funny.php")
    page(a, "/funny.php", [("do", "proof"), ("verf", token(body, "proof"))] + [("mark[]", x) for x in wrong(plate, 3)])
    check(num("SELECT quality FROM v4_funny WHERE userid = 2") == 75, "and a good eye still makes a better plate")
    sql("DELETE FROM v4_funny WHERE userid = 2")


# ---- names --------------------------------------------------------------------------------------------------------------
def names(a, b):
    """Player 2 is left out of the paper. What they are called, and were called, is looked for on the front page and in the city's news."""
    a.get("/newspaper.php")                                                                      # today's is made
    told = lambda: sql("DELETE FROM v4_wire; INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('fight', 4, 0, 'mugged Tobias Reck for $77', UNIX_TIMESTAMP()), ('event', 4, 0, 'reached level 41', UNIX_TIMESTAMP())")
    late = lambda: page(a, "/newspaper.php")
    was = one("SELECT username FROM users WHERE userid = 3")

    def call(name):
        body = page(b, "/preferences.php?action=namechange")
        m = re.search(r"name=['\"]verf['\"][^>]*value=['\"]([^'\"]+)", body.split("namechange2", 1)[1])
        return page(b, "/preferences.php?action=namechange2", {"newname": name, "verf": m.group(1)})

    call("Tobias Reck")
    told()
    body = late()
    check("mugged Tobias Reck" in body and "reached level 41" in body, "the late news has both lines while nobody minds")
    call("Anna Lund")
    sql("INSERT INTO v3_perks (userid, perk, value, bought) VALUES (3, 'unnamed', '1', 1)")
    body = late()
    check("Tobias Reck" not in body and "reached level 41" in body, "a name somebody had before they asked to be left out is left out too", "Tobias Reck" in body)
    call("level")
    body = late()
    check("reached level 41" in body and one("SELECT username FROM users WHERE userid = 3") == "level", "and a word for a name takes no other line out of it")
    sql(f"DELETE FROM v3_perks WHERE userid = 3 AND (perk = 'unnamed' OR perk LIKE 'was:%'); UPDATE users SET username = '{was}' WHERE userid = 3; DELETE FROM v4_wire")


def main():
    global failed
    r = subprocess.run(["php", "-d", "display_errors=1", "tests/v4/hole_leaks_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")       # first, while nobody has been seen to share a computer
    print(r.stdout.strip(), flush=True)
    failed += r.stdout.count("FAIL  ")
    check(r.returncode == 0 and "Warning" not in r.stdout, "the parts without a page hold", (r.stdout + r.stderr)[-500:])
    with Server(int(os.environ.get("MCC_TEST_PORT", 18992))) as srv:
        a, b = Session(srv.base), Session(srv.base)
        check(a.login("player1", "playerpass1")[0] and b.login("player2", "playerpass2")[0], "two players log in")
        [x.get("/index.php") for x in (a, b)]
        forum(a, b)
        hunter(a)
        notes(a)
        names(a, b)
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    print("All checks of what was given away passed." if not failed else f"{failed} FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
