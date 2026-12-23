#!/usr/bin/env python3
"""The city's book, the founders' wall and bringing a friend: the rules (founders_engine.php), then the pages, the link, and several browsers at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def token(page):
    m = re.search(r"name='tk' value='([^']+)'", page)
    return m.group(1) if m else ""


def broken(page):
    return re.search(r"Warning:|Notice:|Fatal|Something broke|Deprecated:", page) is not None


def at_once(browsers, path):
    """The same page asked for at the same moment by each of these."""
    gate = threading.Barrier(len(browsers))
    out = []

    def go(b):
        gate.wait()
        out.append(b.get(path)[2])
    threads = [threading.Thread(target=go, args=(b,)) for b in browsers]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    s.get("/index.php")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    r = subprocess.run(["php", "tests/v4/founders_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and "founders done" in r.stdout else max(1, r.stdout.count("FAIL"))
    r = subprocess.run(["php", "tools/dev/founders_sim.php"], cwd=ROOT, capture_output=True, text=True)
    check(r.returncode == 0 and "Not worth doing" in r.stdout, "ten false accounts are not worth the trouble", r.stdout[-400:])

    # everything as on the day it opens; the clock is held, so that only what is asked for here happens
    for t in ("chronicle", "chronicle_best", "chronicle_read", "founders", "invites", "invite_steps", "invite_codes", "marks", "hall_terms", "wars", "wanted_hits", "crisis_help", "firms", "household_members"):
        sql(f"DELETE FROM v4_{t}")
    sql("DELETE FROM referals; DELETE FROM users WHERE email LIKE 't%@example.test'; UPDATE users SET level = 1, fedjail = 0 WHERE user_level > 0; DELETE FROM v3_achievements; DELETE FROM v3_progress")
    first = num("SELECT MIN(signedup) FROM users WHERE user_level = 1")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_history_due'")
    sql(f"UPDATE settings SET conf_value = '{first}:0' WHERE conf_name = 'engine_founders'; UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_founders_worn'")

    # ---- the book
    page = s.get("/history.php")[2]
    check("Nothing has been written here yet" in page and "Lines left blank" in page and "The first to reach level 10 was" in page and not broken(page), "on the first day the book says that it is empty, and whose the first lines could be")
    check("There has only been one" in page, "and that this day has only been once")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_history_due'")
    page = s.get("/history.php")[2]
    check("First off the train was" in s.get("/history.php")[2], "the first page to ask has it written, and the next one reads it")
    check(num("SELECT conf_value FROM settings WHERE conf_name = 'engine_history_due'") > 0, "and the next round has its time")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_history_due'")
    sql("DELETE FROM v4_chronicle")
    rows = ",".join(f"('t:{i}','contest','{'wars' if i % 2 else 'people'}',{1 + i % 3},2,'{{\"id\":{i},\"name\":\"Cup {i}\"}}',UNIX_TIMESTAMP('2019-01-01 12:00:00') + {i} * 9000,2019,DATE_FORMAT(NOW(), '%c%d'))" for i in range(1, 901))
    sql(f"INSERT INTO v4_chronicle (`once`, kind, sort, big, who, data, at, yr, md) VALUES {rows}")
    page = s.get("/history.php?y=2019")[2]
    check("Leaf 35 of 35" in page and "Cup 900" in page and "Cup 800" not in page and not broken(page), "a long year opens where the writing stops")
    check(re.search(r"Cup 1\b", s.get("/history.php?y=2019&p=1")[2]) is not None, "and can be read from its first leaf")
    page = s.get("/history.php?y=2019&s=wars&p=1")[2]
    check("Leaf 1 of 18" in page and "Cup 3" in page and "Cup 2." not in page.split("class='leaf right'")[0], "a chapter by itself")
    page = s.get("/history.php")[2]
    check("On this day" in page and "<i>2019.</i>" in page, "and what happened on this day in another year")
    check(all(not broken(s.get(f"/history.php?{q}")[2]) for q in ("y=-1", "y=99999&p=77777", "s=x&p=-4", "y[]=3&s[]=1")), "nonsense in the address is a page like any other")
    n = [int(x) for x in re.findall(r"(\d+) queries", s.get("/history.php?y=2019")[2])]
    check(n and n[0] <= 24, "a leaf is not many questions", n)
    line = num("SELECT id FROM v4_chronicle WHERE `once` = 't:899'")
    s.get("/history.php", {"line": line, "tk": token(s.get("/invite.php")[2])})
    check(num(f"SELECT struck FROM v4_chronicle WHERE id = {line}") == 0, "a player cannot ink out a line")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    page = boss.get("/history.php?y=2019")[2]
    boss.get("/history.php?y=2019", {"line": line, "tk": "wrong"})
    check(num(f"SELECT struck FROM v4_chronicle WHERE id = {line}") == 0, "nor can a form from elsewhere")
    boss.get("/history.php?y=2019", {"line": line, "tk": token(page)})
    page = s.get("/history.php?y=2019")[2]
    check(num(f"SELECT struck FROM v4_chronicle WHERE id = {line}") == 1 and "Cup 899" not in page and "inked out" in page, "staff can, and the page keeps the stroke")

    # ---- the wall
    sql(f"UPDATE settings SET conf_value = '{first + 5000000}:0' WHERE conf_name = 'engine_founders'")
    check("The wall went up on" in s.get("/founders.php")[2], "in an older city the page says when the wall went up")
    sql(f"UPDATE settings SET conf_value = '{first}:0' WHERE conf_name = 'engine_founders'")
    check("The city opened on" in s.get("/founders.php")[2], "and otherwise when the city opened")
    page = s.get("/founders.php")[2]
    check("<b>100</b> stones are left" in page and "Four levels to go" in page and not broken(page), "a hundred stones, and what to do for one")
    sql("UPDATE users SET level = 5 WHERE userid IN (2, 3)")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_history_due'")
    others = []
    for who in (1, 2, 3, 1):
        b = Session(srv.base)
        b.login(f"player{who}", f"playerpass{who}")
        others.append(b)
    sql("DELETE FROM v4_marks")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_history_due'")
    at_once(others, "/index.php")
    s.get("/index.php")
    check(sql("SELECT n, userid FROM v4_founders ORDER BY n") == [["1", "2"], ["2", "3"]], "two people have one each, in the order they came, whoever set the clock off", sql("SELECT n, userid FROM v4_founders"))
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_history_due'")
    page = s.get("/founders.php")[2]
    check("Number 1 is yours" in page and "<b>98</b>" in page, "the wall says so")
    seen = others[2].get("/viewuser.php?u=2")[2]
    check("Founder, number 1" in seen and "id='sc-founder'" in seen, "and so do the name and the profile")
    s.get("/founders.php", {"do": "off", "tk": "wrong"})
    check(num("SELECT worn FROM v4_founders WHERE userid = 2") == 1, "a form from elsewhere takes nothing off")
    s.get("/founders.php", {"do": "off", "tk": token(page)})
    check("Founder, number 1" not in others[2].get("/viewuser.php?u=2")[2] and "Number 1 is yours" in s.get("/founders.php")[2], "its owner can take it off, and keeps it")

    # ---- the link
    page = s.get("/invite.php")[2]
    code = re.search(r"register\.php\?i=([A-Z0-9]{6})", page).group(1)
    check("Nobody has come yet" in page and "Nothing for signing up" in page and not broken(page), "a card, a link, and what it pays")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'regcap_on'")
    door = Session(srv.base)
    page = door.get(f"/register.php?i={code}")[2]
    check("class='tk'" in page and "player1" in page and "og:title" in page, "the link shows whose it is to somebody without an account")
    check("player1" not in door.get("/register.php?REF=2")[2] and "player1" not in door.get("/register.php?i=ZZZZZZ")[2], "the old link, and a wrong code, name nobody")

    # the files of an update are there before its tables, and the first to come is somebody with a link
    had = sql("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")[0][0]
    codes = sql("SELECT userid, code, words, made FROM v4_invite_codes")
    sql("DROP TABLE v4_invite_codes; UPDATE settings SET conf_value = '" + ",".join(x for x in had.split(",") if x != "246") + "' WHERE conf_name = 'engine_schema_steps'")
    status, _, page = Session(srv.base).get(f"/register.php?i={code}")
    check(status == 200 and "Create account" in page and not broken(page) and sql("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")[0][0] == had, "a link followed before the update's tables are there makes them, and opens", (status, page[-300:]))
    sql("REPLACE INTO v4_invite_codes (userid, code, words, made) VALUES " + ",".join("(%s, '%s', %s, %s)" % tuple(r) for r in codes))

    def join(name, post, path="/register.php"):
        b = Session(srv.base)
        verf = re.search(r"name='verf' value='([^']+)'", b.get(path)[2]).group(1)
        _, _, body = b.get("/register.php", {"username": name, "password": "secretpass9", "cpassword": "secretpass9", "email": f"{name.lower()}@example.test", "gender": "Female", "promo": "", "ref": "", "verf": verf, **post})
        return b, num(f"SELECT userid FROM users WHERE username = '{name}'"), body
    before = sql("SELECT money, crystals FROM users WHERE userid = 2")
    kit, one, body = join("Newcomer", {"i": code})
    check(one > 0 and num(f"SELECT `by` FROM v4_invites WHERE friend = {one}") == 2 and sql("SELECT money, crystals FROM users WHERE userid = 2") == before, "signing up with the link is remembered and pays nothing", body[-300:])
    _, two, _ = join("Typist", {"promo": f" {code.lower()} "})
    _, three, _ = join("Oldlink", {"ref": "2"})
    _, four, _ = join("Lost", {"ref": "987654"})
    check([num(f"SELECT `by` FROM v4_invites WHERE friend = {x}") for x in (two, three)] == [2, 2] and four > 0 and num(f"SELECT COUNT(*) FROM v4_invites WHERE friend = {four}") == 0, "so does typing the code, or the old link; a link to nobody opens an account all the same")
    check(num("SELECT money FROM users WHERE username = 'Typist'") == 100, "a friend's code is not a promo code")
    _, lost, body = join("Slip", {"promo": "BCDFG0"})
    check(lost == 0 and "Nobody has that code" in body and "value='BCDFG0'" in body, "a code nobody has is said before the account is opened, and can be put right", re.findall(r"reg-no.{120}", body))
    page = s.get("/invite.php")[2]
    check("Three came" in page and "Newcomer" in page and "Level 1, " in page and "example.test" not in page and "127.0.0.1</" not in page, "the page has them, and says nothing about them but the game")

    # paid once, however many pages are open, on either side
    sql("DELETE FROM v4_marks")
    sql(f"UPDATE users SET level = 5, money = 0 WHERE userid = {one}; UPDATE v4_invites SET days = 3 WHERE friend = {one}; UPDATE users SET money = 0, crystals = 0 WHERE userid = 2")
    more = [kit]
    for _ in range(3):
        b = Session(srv.base)
        b.login("Newcomer", "secretpass9")
        more.append(b)
    sql("DELETE FROM v4_marks")
    for b in more:                                     # a page each, so that nobody's first page of the day marks a device in the middle of it
        b.get("/index.php")
    sql("DELETE FROM v4_marks")
    at_once(more + [s, others[0]], "/invite.php")
    pay = re.findall(r"^    5 => \[2, \[(\d+), (\d+)\], \[(\d+), (\d+)\]\]", open(os.path.join(ROOT, "engine/mods/Invites.php")).read(), re.M)[0]
    check(num(f"SELECT money FROM users WHERE userid = {one}") == int(pay[0]) and num("SELECT money FROM users WHERE userid = 2") == int(pay[2]), "six browsers at once, and each side is paid once", (sql(f"SELECT userid, money FROM users WHERE userid IN (2, {one})"), pay))
    page = kit.get("/invite.php")[2]
    check("Who brought you" in page and "player1" in page and "At level 10" in page, "a friend sees who brought them, and what is next")
    kit.get("/invite.php", {"do": "end", "tk": token(page)})
    mine, theirs = s.get("/invite.php")[2], kit.get("/invite.php")[2]
    check("Two came" in mine and "Newcomer</a>" not in mine and "Who brought you" not in theirs, "and can end it", re.findall(r"<h4>[^<]*|.{60}Newcomer.{30}", mine + theirs))
    s.get("/invite.php", {"do": "card", "words": "2", "quiet": "1", "tk": token(s.get("/invite.php")[2])})
    page = door.get(f"/register.php?i={code}")[2]
    check("The hours are terrible" in page and "player1" not in page, "a card can say something else, and leave the name off")
    check("name='ref'" not in page and f"name='i' value='{code}'" in page, "nor is there a number that says whose it is")

    # a day of real play: ten things done, on pages that do them, and the step it was the last day for
    b = Session(srv.base)
    b.login("Typist", "secretpass9")
    b.get("/index.php")
    sql("DELETE FROM v4_marks")
    sql(f"UPDATE users SET level = 5, energy = 5000, maxenergy = 5000, money = 0 WHERE userid = {two}; UPDATE v4_invites SET days = 1 WHERE friend = {two}")
    for turn in range(11):
        verf = re.search(r"<input[^>]*name='verf'[^>]*value='([^']+)'", b.get("/gym.php")[2]).group(1)
        b.get("/gym.php", {"stat": "Strength", "amnt": 1, "verf": verf})
        if turn == 8:
            check(num(f"SELECT days FROM v4_invites WHERE friend = {two}") == 1, "nine things are not a day of play")
    b.get("/index.php")
    check(num(f"SELECT days FROM v4_invites WHERE friend = {two}") == 2 and num(f"SELECT COUNT(*) FROM v4_invite_steps WHERE friend = {two} AND step = 5") == 1, "ten are, and the step is taken without anybody opening the page", sql(f"SELECT * FROM v4_invites WHERE friend = {two}"))

    sql("UPDATE users SET fedjail = 1 WHERE userid = 2")
    check("class='tk'" not in door.get(f"/register.php?i={code}")[2], "nobody in federal jail hands out cards")
    sql("UPDATE users SET fedjail = 0 WHERE userid = 2")
    for path in ("/history.php", "/founders.php", "/invite.php"):
        n = [int(x) for x in re.findall(r"(\d+) queries", s.get(path)[2])]
        check(n and n[0] <= 24, f"not many questions: {path}", n)
    log = open(srv.log.name, errors="replace").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)", log), "and nothing in the server's log", re.findall(r"PHP .*", log)[:3])
    check(num("SELECT COUNT(*) FROM v4_faults") == 0, "nor on the health page", sql("SELECT what, place FROM v4_faults LIMIT 2"))
print(f"{failed} failed" if failed else "all well")
sys.exit(1 if failed else 0)
