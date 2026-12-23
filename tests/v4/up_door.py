#!/usr/bin/env python3
"""A way back in for somebody who forgot their password: the recovery code, a word with the staff, a link by email.

    python3 tests/v4/up_door.py          (needs a fresh game from tools/dev/setup.php)

Player numbers in here: 1 admin (the owner), 2 player1, 3 player2 (staff in some parts), 4 player3, 21 a second administrator.
"""
import glob
import os
import re
import sys
import tempfile
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PW = {1: ("admin", "adminpass1"), 2: ("player1", "playerpass1"), 3: ("player2", "playerpass2"), 4: ("player3", "playerpass3"), 21: ("second", "adminpass1")}
TOLD = {"came": "In the summer, I think", "last": "I bought a knife and lost two fights", "money": "About 250000 in the bank", "more": "I lived over the Lantern"}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def words(page):
    page = page[page.find("<body"):]
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", re.sub(r"<(script|style)\b.*?</\1>", " ", page, flags=re.S)))


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def token(page, holds=""):
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        t = re.search(r"name='verf' value='([^']+)'", form)
        if t and holds in form:
            return t.group(1)
    raise RuntimeError(f"no form with {holds}: {words(page)[:300]}")


def send(s, page, post, holds="", to=None):
    """load a page, then send one of its forms: [status, headers, body]"""
    return s.get(to or page, dict(post, verf=token(s.get(page)[2], holds)))


def rank(user, name):
    sql(f"DELETE FROM users_roles WHERE userid = {user}")
    if name:
        sql(f"INSERT INTO users_roles (userid, staff_role) SELECT {user}, id FROM staff_roles WHERE name = '{name}'")


def tidy():
    sql("DELETE FROM v4_door_tries; DELETE FROM login_attempts")


def tag(page):
    m = re.search(r"class='dr-tag'>.*?<strong>([A-Z0-9-]+)</strong>", page, re.S)
    return m.group(1) if m else ""


def new(pw):
    return {"pass": pw, "again": pw}


def mails(box):
    return [open(f, encoding="latin-1").read() for f in sorted(glob.glob(box + "/m*"), key=os.path.getmtime)]


def wait_mails(box, n):
    for _ in range(50):
        if len(mails(box)) >= n:
            break
        time.sleep(0.1)
    time.sleep(0.2)
    return mails(box)


def main():
    box = tempfile.mkdtemp(prefix="mccdoor")
    os.makedirs(box + "/ini")
    with open(box + "/post.sh", "w") as f:
        f.write(f"#!/bin/sh\nf=$(mktemp {box}/part.XXXXXX)\ncat > $f\nmv $f {box}/m$(basename $f)\n")
    os.chmod(box + "/post.sh", 0o755)
    with open(box + "/ini/mail.ini", "w") as f:
        f.write(f'sendmail_path = "{box}/post.sh"\n')
    os.environ["PHP_INI_SCAN_DIR"] = os.environ.get("PHP_INI_SCAN_DIR", "") + ":" + box + "/ini"          # nothing this test sends leaves the folder

    with Server(int(os.environ.get("MCC_TEST_PORT", 18131))) as srv:
        who = lambda: Session(srv.base)

        def login(i, pw=None):
            s = who()
            ok, said = s.login(PW[i][0], pw or PW[i][1])
            if not ok:
                raise RuntimeError(f"{PW[i][0]} cannot log in: {said}")
            return s

        def reset(i):
            sql(f"UPDATE users SET userpass = (SELECT h FROM (SELECT '{old[i]}' AS h) x) WHERE userid = {i}")
        login(1)                                                  # brings the tables up to date
        cols = [c for c, in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name NOT IN ('userid', 'username', 'login_name') AND extra NOT LIKE '%GENERATED%'")]
        c = ", ".join(f"`{x}`" for x in cols)
        sql(f"INSERT INTO users (userid, username, login_name, {c}) SELECT 21, 'Second', 'second', {c} FROM users WHERE userid = 1; INSERT INTO userstats SELECT 21, strength, agility, guard, labour, IQ FROM userstats WHERE userid = 1")
        rank(21, "Administrator")
        old = {i: one(f"SELECT userpass FROM users WHERE userid = {i}") for i in PW}
        sql("UPDATE users SET signedup = UNIX_TIMESTAMP() - 600 WHERE userid = 2; DELETE FROM events WHERE evUSER = 2; UPDATE users SET bankmoney = 250000, email = 'player1.secret@example.test' WHERE userid = 2")

        print("--- the reminder")
        said = "SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%recovery code</a> and write%'"
        login(2).get("/loggedin.php")
        check(num(said) == 0, "somebody ten minutes old is left alone")
        sql("UPDATE users SET signedup = UNIX_TIMESTAMP() - 4000 WHERE userid = 2")
        a, b = login(2), login(2)
        together([lambda s=s: s.get("/loggedin.php") for s in (a, b)])
        a.get("/loggedin.php")
        login(2).get("/loggedin.php")
        check(num(said) == 1, "after the first hour they are told once, however many browsers they have", num(said))

        print("--- the recovery code")
        p = send(a, "/preferences.php?action=recover", {"oldpw": "nope"}, "oldpw")[2]
        check("was wrong" in p and not tag(p), "making a code needs the password")
        code = tag(send(a, "/preferences.php?action=recover", {"oldpw": PW[2][1]}, "oldpw")[2])
        check(re.fullmatch(r"([2-9A-Z]{4}-){3}[2-9A-Z]{4}", code), "and then it is shown", code)
        row = "\t".join(sql("SELECT * FROM v4_door_codes WHERE userid = 2")[0])
        check(code not in row and code.replace("-", "") not in row and re.search(r"\b[0-9a-f]{64}\b", row) and tag(a.get("/preferences.php?action=recover")[2]) == "", "only a fingerprint of it is kept, and it is not shown twice", row)
        second = tag(send(a, "/preferences.php?action=recover", {"oldpw": PW[2][1]}, "oldpw")[2])
        use = lambda name, c, pw="brandnew1", s=None: send(s or who(), "/recover.php?way=code", dict(new(pw), name=name, code=c))[2]
        no = "do not belong together"
        check(no in use("player1", code), "a new code ends the old one")
        check(no in use("player2", second), "it is no use with another name")
        p = send(who(), "/recover.php?way=code", {"name": "player1", "code": second, "pass": "abc", "again": "abc"})[2]
        q = send(who(), "/recover.php?way=code", {"name": "player1", "code": second, "pass": "abcdefg", "again": "abcdefh"})[2]
        check("6 to 72" in p and "not the same" in q, "a password too short, or typed two ways, does not use it up")
        tidy()
        a.get("/loggedin.php")
        out = together([lambda: use("player1", second.lower().replace("-", " ")) for _ in range(4)])
        won = [p for p in out if "You are in" in p]
        check(len(won) == 1 and sum(no in p for p in out) == 3, "sent four times at once it works once", [words(p)[:80] for p in out])
        third = tag(won[0]) if won else ""
        check(third and third != second and num("SELECT COUNT(*) FROM v4_door_codes WHERE userid = 2") == 1, "and the next one is handed over there and then")
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%changed with your recovery code%'") == 1, "the account is told, once")
        check(not who().login("player1", PW[2][1])[0] and who().login("player1", "brandnew1")[0], "the old password is over and the new one works")

        print("--- everybody else is put out")
        for path, ok in (("/events.php", lambda r: r[0] == 302 and "login.php" in r[1].get("Location", "")), ("/chat.php", lambda r: "talk-list" not in r[2]), ("/live.php", lambda r: "gone" in r[2] or r[0] in (204, 401, 403) or '"out"' in r[2])):
            s = b if path == "/events.php" else None
            if s is None:                                          # these are asked first, before a whole page has had a word
                tidy()
                s = login(2, "brandnew1")
                before = s.get(path)[2]
                sql("UPDATE users SET door_no = door_no + 1 WHERE userid = 2")
            r = s.get(path)
            check(ok(r) and (path == "/events.php" or r[2] != before), f"a login from before the change is over on {path}", (r[0], r[2][:300]))
        s = who()
        p = use("player1", third, "brandnew2", s)
        check("You are in" in p and s.get("/events.php")[0] == 200, "whoever chose the password is logged in with it", words(p)[:200])
        t = login(2, "brandnew2")
        p = send(s, "/preferences.php?action=passchange", {"oldpw": "brandnew2", "newpw": PW[2][1], "newpw2": PW[2][1]}, "newpw2")[2]
        check("Password changed" in p and s.get("/events.php")[0] == 200 and t.get("/events.php")[0] == 302, "changing it in the preferences puts the others out too", words(p)[:200])
        reset(2)
        tidy()
        thief = login(2)
        his = tag(send(thief, "/preferences.php?action=recover", {"oldpw": PW[2][1]}, "oldpw")[2])
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE 'A new recovery code was made%'") > 0, "a code that is made is an event")
        s = login(2)
        p = send(s, "/preferences.php?action=passchange", {"oldpw": PW[2][1], "newpw": "fresh123", "newpw2": "fresh123"}, "newpw2")[2]
        check(his and no in use("player1", his, "thief123") and tag(p) not in ("", his) and "You are in" in use("player1", tag(p), "fresh124"), "a code made by whoever knew the old password goes with it, and the player is shown the next", words(p)[-500:])
        reset(2)
        s = login(2)
        r = send(s, "/preferences.php?action=passchange", {"oldpw": PW[2][1], "newpw": "abc\0defg", "newpw2": "abc\0defg"}, "newpw2")
        q = send(who(), "/recover.php?way=code", dict(new("abc\0defg"), name="player1", code="x"))
        t = [send(who(), "/login.php", {"username": n, "password": "abc\0defg", "save": "OFF"}, to="/authenticate.php")[0] for n in ("player1", "nobodyhere")]
        check(r[0] == q[0] == 200 and "no keyboard" in r[2] and "no keyboard" in q[2] and t == [200, 200], "a password with a nought in it breaks no page", (r[0], q[0], t))
        tidy()
        # the password is changed elsewhere just after this login has been found right: that is when its try is taken back
        sql("CREATE TRIGGER up_door_race AFTER DELETE ON login_attempts FOR EACH ROW UPDATE users SET door_no = door_no + 1 WHERE userid = 2")
        s = login(2)
        sql("DROP TRIGGER up_door_race")
        check(s.get("/events.php")[0] == 302, "a login with the old password, sent as it is being changed, does not outlive it")
        s = login(2)
        sql("UPDATE users SET door_no = door_no + 1, force_logout = 1 WHERE userid = 2")
        s.get("/events.php")
        check(num("SELECT force_logout FROM users WHERE userid = 2") == 1, "a login that was over does not use up staff's order to log somebody out")
        sql("UPDATE users SET force_logout = 0 WHERE userid = 2")
        s = login(2)
        s.get("/index.php")
        sql("INSERT INTO v4_door_links (userid, hash, how, at, until) VALUES (2, 'x', 'mail', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 900)")
        send(s, "/preferences.php?action=emailchange", {"email": "player1.secret@example.test", "oldpw": PW[2][1]}, "email")
        check(num("SELECT COUNT(*) FROM v4_door_links") == 1, "saving the same email address again changes nothing")
        send(s, "/preferences.php?action=emailchange", {"email": "other@example.test", "oldpw": PW[2][1]}, "email")
        check(num("SELECT COUNT(*) FROM v4_door_links") == 0 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE 'The email address of your account%'") == 1, "a new one ends a link sent to the old one, and the account is told")
        sql("UPDATE users SET email = 'player1.secret@example.test' WHERE userid = 2")

        print("--- the same answer whoever they ask about")
        tidy()
        seen = {}
        for way, more in (("code", dict(new("whatever1"), code="AAAA-BBBB-CCCC-DDDD")), ("desk", dict(TOLD, email="x@example.test"))):
            for name in ("player1", "nobodyhere"):
                times = []
                tidy()
                for _ in range(3):
                    s = who()
                    tok = token(s.get(f"/recover.php?way={way}")[2])
                    at = time.time()
                    r = s.get(f"/recover.php?way={way}", dict(more, name=name, verf=tok))
                    times.append(time.time() - at)
                seen[way, name] = (r[0], sorted(k for k in r[1].keys()), re.sub(r"[2-9A-Z]{4}-[2-9A-Z]{4}-[2-9A-Z]{4}(?!-)", "SLIP", re.sub(r"value='[0-9a-f]{20,}'", "", r[2].replace(name, "NAME"))), min(times))
            x, y = seen[way, "player1"], seen[way, "nobodyhere"]
            check(x[:3] == y[:3], f"way={way} reads the same for a name that exists and one that does not", (x[:2], y[:2], words(x[2])[:200], words(y[2])[:200]))
            check(min(x[3], y[3]) >= 0.69 and abs(x[3] - y[3]) < 0.3, "and takes as long", (x[3], y[3]))
        check("nobodyhere" not in who().get("/recover.php")[2] and "way=mail" not in who().get("/recover.php")[2], "nothing about email is offered while it is off")

        print("--- tries are limited")
        tidy()
        for name in ("player1", "nobodyhere"):
            tidy()
            for i in range(10):
                sql(f"INSERT INTO v4_door_tries (who, at) VALUES (MD5('code|name|{name}'), UNIX_TIMESTAMP())")
            r = send(who(), "/recover.php?way=code", dict(new("whatever1"), name=name.upper(), code="x"))
            check(r[0] == 429 and "Too many tries" in r[2], f"ten tries at {name} from other places, and the eleventh is refused", r[0])
        sql("INSERT INTO v4_door_tries (who, at) VALUES " + ", ".join(["(MD5('code|name|player1'), UNIX_TIMESTAMP())"] * 10))
        s = login(2)
        s.get("/index.php")
        r = send(s, "/recover.php?way=code", dict(new("whatever1"), name="player1", code="x"))
        check(r[0] == 200 and no in r[2] and send(who(), "/recover.php?way=code", dict(new("whatever1"), name="player1", code="x"))[0] == 429, "a rival who uses up the tries does not shut out the browser the account is played on", r[0])
        tidy()
        out = together([lambda i=i: send(who(), "/recover.php?way=code", dict(new("whatever1"), name=f"some{i}", code="x"))[0] for i in range(14)])
        check(out.count(429) == 4 and out.count(200) == 10, "fourteen names at once from one address: ten are looked at", out)
        tidy()
        sql("DELETE FROM v4_door_asks; DELETE FROM v4_staff_once; DELETE FROM events WHERE evUSER = 2")
        out = together([lambda: send(who(), "/recover.php?way=desk", dict(TOLD, name="player1"))[0] for _ in range(5)])
        check(out.count(200) == 3 and num("SELECT COUNT(*) FROM v4_door_asks") == 3, "three letters a day about one name", out)
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%has written to staff%'") == 1, "and the account hears of it once")

        print("--- a word with the staff")
        def ask(name="player1", s=None, **more):
            tidy()
            s = s or who()
            slip = tag(send(s, "/recover.php?way=desk", dict(TOLD, name=name, **more))[2])
            return s, slip, num("SELECT MAX(id) FROM v4_door_asks")
        sql("DELETE FROM v4_door_asks")
        s, slip, n = ask(email="PLAYER1.secret@example.test", more="<script>alert(1)</script>")
        row = "\t".join(sql(f"SELECT * FROM v4_door_asks WHERE id = {n}")[0])
        check(slip and slip.replace("-", "") not in row and "secret@" not in row.lower() and "127.0.0.1" not in row, "neither the slip, the address they typed nor where they are is kept as it is", row)
        check("Still on the desk" in s.get("/recover.php?way=slip")[2] and "still on the desk" in s.get("/recover.php")[2], "the browser remembers the slip")
        r = send(who(), "/recover.php?way=slip", {"slip": slip.lower()})[2]
        check("Still on the desk" in r, "and it can be typed on another")
        check("no such slip" in send(who(), "/recover.php?way=slip", {"slip": "AAAA-BBBB-CCCC"})[2], "a slip nobody was given says nothing")
        admin = login(1)
        p = admin.get(f"/staff_door.php?id={n}")[2]
        check("address they gave is the one on the account" in p and "$250,000" in p and "About 250000" in p, "staff see both sides", words(p)[-900:])
        check("secret@" not in p.lower() and "127.0.0.1" not in p and "<script>alert" not in p and "&lt;script" in p, "but no address of either kind, and what was typed is shown as typed")
        q = admin.get("/staff_queue.php")[2]
        check(f"staff_door.php?id={n}" in q and "they are player1" in q, "it lies on the desk with everything else", words(q)[:300])
        check("Somebody has asked to be let in as you" in (mine := login(2)).get("/preferences.php?action=recover")[2], "the account's own player can see it")
        send(mine, "/preferences.php?action=recover", {"deny": 1}, "deny")
        check("says this was not them" in admin.get(f"/staff_door.php?id={n}")[2], "and say that it was not them, which staff see")

        print("--- who may answer")
        send(admin, "/staff_roles.php", {}, "Add", "/staff_roles.php?action=ladder")
        sql("UPDATE staff_roles SET manage_users = 0 WHERE name = 'Moderator'")
        rank(3, "Moderator")
        mod = login(3)
        check("Compare" not in mod.get(f"/staff_door.php?id={n}")[2] and f"staff_door.php?id={n}" not in mod.get("/staff_queue.php")[2] and "$250,000" not in mod.get(f"/staff_door.php?id={n}")[2], "somebody who may not manage accounts sees nothing of it")
        sql("UPDATE staff_roles SET manage_users = 1 WHERE name = 'Moderator'")
        mod = login(3)
        check("name='of'" in mod.get(f"/staff_door.php?id={n}")[2], "with the right to, they can answer for a player")
        for name, target, why in (("admin", 1, "the owner"), ("second", 21, "somebody above"), ("player2", 3, "themselves")):
            _, _, k = ask(name)
            p = mod.get(f"/staff_door.php?id={k}")[2]
            sql("DELETE FROM v4_staff_once")
            r = send(mod, f"/staff_door.php?id={k}", {"do": "link", "of": target}, "name='do'")[2]
            check("name='of'" not in p and "in the pocket" not in p and "recover.php?k=" not in r and one(f"SELECT state FROM v4_door_asks WHERE id = {k}") == "waiting" and num("SELECT COUNT(*) FROM v4_door_links") == 0, f"not for {why}, and nothing about them is shown", words(r)[-500:])
        rank(4, "Moderator")
        _, _, k = ask("player3")
        r = send(mod, f"/staff_door.php?id={k}", {"do": "slip", "of": 4}, "name='do'")[2]
        check("level with you or higher" in r and one(f"SELECT state FROM v4_door_asks WHERE id = {k}") == "waiting", "nor for somebody level with them")
        rank(4, "")
        two = login(21)
        _, _, k = ask("admin")
        r = send(two, f"/staff_door.php?id={k}", {"do": "link", "of": 1}, "name='do'")[2]
        check("owner" in r and "recover.php?k=" not in r and num("SELECT COUNT(*) FROM v4_door_links") == 0, "not even another administrator can open the owner's account")
        mod.get("/index.php")                                    # where the machine they play on is marked
        own, _, k = ask("player3", s=mod)
        r = send(mod, f"/staff_door.php?id={k}", {"do": "slip", "of": 4}, "name='do'")[2]
        check("a device you play on yourself" in r, "nobody answers a letter sent from their own machine", words(r)[-300:])

        print("--- a yes can be taken back, once")
        other, _, k = ask("player1")
        send(admin, f"/staff_door.php?id={k}", {"do": "link", "of": 2}, "value='link'")
        mine = login(2)
        p = mine.get("/preferences.php?action=recover")[2]
        check("Staff have said yes" in p and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE 'Staff have said yes%'") == 1, "the account hears that staff have said yes", words(p)[-500:])
        send(mine, "/preferences.php?action=recover", {"deny": 1}, "deny")
        check(sql(f"SELECT state, `by`, denied > 0 FROM v4_door_asks WHERE id = {k}")[0] == ["waiting", "0", "1"] and num("SELECT COUNT(*) FROM v4_door_links") == 0 and "Still on the desk" in other.get("/recover.php?way=slip")[2], "and can take it back, link and all")
        send(admin, f"/staff_door.php?id={k}", {"do": "slip", "of": 2}, "value='slip'")
        p = mine.get("/preferences.php?action=recover")[2]
        r = mine.get("/preferences.php?action=recover", {"deny": 1, "verf": token(p, "oldpw")})[2]
        check("said yes all the same" in p and "deny" not in p and "nothing waiting" in r and one(f"SELECT state FROM v4_door_asks WHERE id = {k}") == "given", "but not a second time: a thief in the account cannot keep its owner out", words(p)[-500:])
        _, _, k = ask("player1")
        check("another request was not them" in admin.get(f"/staff_door.php?id={k}")[2], "the next letter carries that it was denied")
        sql("DELETE FROM v4_door_asks WHERE userid = 2 AND id <> %d" % n)

        print("--- yes, no, and the link")
        logs = num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%player1 [2], request%'")
        toks = [(x, token(x.get(f"/staff_door.php?id={n}")[2], "value='slip'")) for x in (admin, mod)]
        out = together([lambda x=x, t=t: x.get(f"/staff_door.php?id={n}", {"do": "slip", "of": 2, "verf": t})[2] for x, t in toks])
        check(sum("from the slip they hold" in p for p in out) == 1 and sum("answered that one already" in p for p in out) == 1, "two of the staff at once: one answer")
        check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%player1 [2], request%'") == logs + 1, "and one line in the log")
        p = s.get("/recover.php?way=slip")[2]
        check("They believe you" in p and "recover.php?k=" not in p and num("SELECT COUNT(*) FROM v4_door_links") == 0, "the slip says yes, and there is no link until it is asked for")
        tidy()
        r = s.get("/recover.php?way=slip", {"do": "open", "slip": slip, "verf": token(p)})
        first = r[1].get("Location", "")
        r = s.get("/recover.php?way=slip", {"do": "open", "slip": slip, "verf": token(s.get("/recover.php?way=slip")[2])})
        key = r[1].get("Location", "")
        check("k=" in first and "k=" in key and first != key and "is finished" in who().get("/" + first)[2] and "Choose a new" in who().get("/" + key)[2], "asked for twice, only the newer link opens")
        check(key.split("k=")[1] not in str(sql("SELECT * FROM v4_door_links")) and 1700 < num("SELECT until - UNIX_TIMESTAMP() FROM v4_door_links") <= 1800, "it is kept as a fingerprint, for half an hour")
        h = who().get("/" + key)
        check(h[1].get("Referrer-Policy") == "no-referrer" and "no-store" in h[1].get("Cache-Control", "") and "secret@" not in h[2], "its address goes nowhere else")
        sql("UPDATE v4_door_links SET until = UNIX_TIMESTAMP() - 1")
        check("is finished" in who().get("/" + key)[2], "after that it is dead")
        sql("UPDATE v4_door_links SET until = UNIX_TIMESTAMP() + 900")
        if one(f"SELECT `by` FROM v4_door_asks WHERE id = {n}") == "3":
            rank(3, "")
            check("is finished" in who().get("/" + key)[2], "the staff who gave it is no longer staff: it opens nothing")
            rank(3, "Moderator")
        else:
            sql("UPDATE v4_door_links SET `by` = 4")
            check("is finished" in who().get("/" + key)[2], "the staff who gave it is no longer staff: it opens nothing")
            sql("UPDATE v4_door_links SET `by` = 1")
        tidy()
        inside = login(2)
        ss = [who() for _ in range(4)]
        toks = [(x, token(x.get("/" + key)[2])) for x in ss]
        out = together([lambda i=i, x=x, t=t: x.get("/" + key, dict(new(f"frombell{i}"), verf=t))[2] for i, (x, t) in enumerate(toks)])
        won = [i for i in range(4) if who().login("player1", f"frombell{i}")[0]]
        check(sum("You are in" in p for p in out) == 1 and sum("is finished" in p for p in out) == 3 and len(won) == 1, "four at once: one new password", [words(p)[:80] for p in out])
        check(inside.get("/events.php")[0] == 302 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%with a link from staff%'") == 1 and one(f"SELECT state FROM v4_door_asks WHERE id = {n}") == "used", "the others are out, the account is told, the slip is spent")
        reset(2)
        tidy()
        s, slip, n = ask("playerone")
        sql("UPDATE users SET username = 'Playerone the First' WHERE userid = 4")
        p = admin.get(f"/staff_door.php?id={n}")[2]
        check("Nobody has that name" in p and "u=4" in p and "value='slip'" not in p, "a name that is wrong: staff are shown some that are like it", words(p)[-600:])
        r = send(admin, f"/staff_door.php?id={n}&u=4", {"do": "link", "of": 4}, "value='link'")[2]
        m = re.search(r"value='(http[^']+recover\.php\?k=[0-9a-f]{48})'", r)
        check(m and "Choose a new" in who().get(m.group(1).replace(srv.base, ""))[2], "and can make a link to pass on", words(r)[:300])
        check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Made a one-time password link for%[4]%'") == 1 and m and m.group(1)[-48:] not in str(sql("SELECT action FROM stafflog")), "which is logged, without the link")
        s, slip, n = ask("player1")
        r = send(admin, f"/staff_door.php?id={n}", {"do": "refuse", "say": ""}, "value='refuse'")[2]
        check("Tell them why" in r, "a refusal needs words")
        send(admin, f"/staff_door.php?id={n}", {"do": "refuse", "say": "Which <b>gang</b> were you in?"}, "value='refuse'")
        p = s.get("/recover.php?way=slip")[2]
        check("could not be sure" in p and "&lt;b&gt;gang" in p, "and they are read on the slip")
        r = send(s, "/recover.php?way=slip", {"do": "open", "slip": slip})
        check(r[0] == 200 and "k=" not in (r[1].get("Location") or ""), "a slip that was refused opens nothing")

        print("--- by email")
        tidy()
        check(who().get("/recover.php?way=mail")[2].count("name='name'") == 0 and not mails(box), "off, the page is not there and nothing has been sent")
        check("lever" not in mod.get("/staff.php")[2] or "doormail" not in mod.get("/staff.php")[2], "the lever is the administrator's")
        p = send(two, "/staff.php", {"lever": "doormail=on"}, "doormail=on")[2]
        check("Only the owner" in p and not mails(box) and (one("SELECT conf_value FROM settings WHERE conf_name = 'door_mail'") or "") == "", "and only the owner can turn it on", words(p)[:300])
        sql("UPDATE users SET email = 'owner@example.test' WHERE userid = 1")
        p = send(admin, "/staff.php", {"lever": "doormail=on"}, "doormail=on")[2]
        got = wait_mails(box, 1)
        check(len(got) == 1 and "To: owner@example.test" in got[0] and "links by email are on" in p, "pulling it sends a test to whoever pulled it", (words(p)[:300], got))
        sql("DELETE FROM v4_door_links")

        def post(name, host=None):
            s = who()
            tok = token(s.get("/recover.php?way=mail")[2])
            req = urllib.request.Request(srv.base + "/recover.php?way=mail", data=urllib.parse.urlencode({"name": name, "verf": tok}).encode(), headers={"Host": host} if host else {})
            at = time.time()
            try:
                r = s.open(req, timeout=20)
                return r.status, r.read().decode("latin-1"), time.time() - at
            except urllib.error.HTTPError as e:
                return e.code, "", time.time() - at
        x = post("player1")
        y = post("nobodyhere")
        got = wait_mails(box, 2)
        check(x[:2] == y[:2] and abs(x[2] - y[2]) < 0.4 and "Look in your post" in x[1], "a name that exists and one that does not: the same page, as fast", (x[2], y[2]))
        check(len(got) == 2 and "To: player1.secret@example.test" in got[1] and "secret@" not in x[1], "one of them has a mail, and only the mail says so", got[1:])
        m = re.search(r"(http\S+)/recover\.php\?k=([0-9a-f]{48})", got[-1])
        check(m and m.group(1) == srv.base and m.group(2) not in str(sql("SELECT * FROM v4_door_links")), "with a link that is kept as a fingerprint", got[-1])
        post("player1")
        check(len(wait_mails(box, 2)) == 2 and "Choose a new" in who().get("/recover.php?k=" + m.group(2))[2], "asking again at once neither sends another nor ends the first")
        p = send(who(), "/recover.php?k=" + m.group(2), new("bymail123"))[2]
        check("You are in" in p and who().login("player1", "bymail123")[0] and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%sent to your email%'") == 1, "it opens the account, and says how", words(p)[:200])
        tidy()
        post("PLAYER1.secret@example.test", "evil.example")
        got = wait_mails(box, 3)
        check(len(got) == 3 and "evil" not in got[-1] and srv.base in got[-1], "the address asked with is never the address in the mail", got[-1])
        tidy()
        check([post("player1")[0] for _ in range(4)] == [200, 200, 200, 429], "three an hour for one name")
        send(admin, "/staff.php", {"lever": "doormail=off"}, "doormail=off")
        tidy()
        check("way=mail" not in who().get("/recover.php")[2], "turned off, it is gone again")

        print("--- odds and ends")
        reset(2)
        p = who().get("/login.php")[2]
        s = who()
        q = s.get("/authenticate.php", {"username": "player1", "password": "wrong", "save": "OFF", "verf": token(s.get("/login.php")[2])})[2]
        check("href='recover.php'" in p and 'href="recover.php"' in q, "it is linked from the login page and from a wrong password")
        r = who().get("/recover.php?way=code", dict(new("whatever1"), name="player1", code="x", verf="nope"))[2]
        check("had expired" in r, "a form from somewhere else is not taken")
        rank(3, "")
        s, slip, n = ask("player3")
        check(not [f for f in sql("SELECT * FROM v4_faults")], "and no page tripped", sql("SELECT * FROM v4_faults"))
    print(f"\n{failed} failed" if failed else "\nall good")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
