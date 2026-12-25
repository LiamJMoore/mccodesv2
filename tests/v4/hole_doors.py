#!/usr/bin/env python3
"""The doors of the game: what a stranger may open by address, what a new password ends, whom the login counts, and what a name is made of.

    python3 tests/v4/hole_doors.py          (needs a fresh game from tools/dev/setup.php)
"""
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, config, sql  # noqa: E402

failed = 0
HELPER = "tests/v4/hole_doors_engine.php"
SHUT = ("engine", "tools", "tests", "crons", "class", "lib", "upgrades", "docs", "views")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(*args):
    r = subprocess.run(["php", HELPER, *args], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return r.stdout + r.stderr


def ask(s, path, data=None, **headers):
    """a request with headers of its own: [status, where it sends us, body]"""
    req = urllib.request.Request(s.base + path, data=urllib.parse.urlencode(data).encode() if data is not None else None, headers={k.replace("_", "-"): v for k, v in headers.items()})
    try:
        r = s.open(req, timeout=30)
    except urllib.error.HTTPError as e:
        r = e
    return r.status, r.headers.get("Location") or "", r.read().decode("latin-1")


def token(page, holds=""):
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        t = re.search(r"name='verf' value='([^']+)'", form)
        if t and holds in form:
            return t.group(1)
    raise RuntimeError(f"no form with {holds}: {page[-300:]}")


def send(s, page, post, holds=""):
    return s.get(page, dict(post, verf=token(s.get(page)[2], holds)))


def login(srv, i, pw=None):
    s = Session(srv.base)
    ok, said = s.login(f"player{i}", pw or f"playerpass{i if i < 4 else 1}")
    if not ok:
        raise RuntimeError(f"player{i} cannot log in: {said}")
    return s


def hexed(uid):
    return one(f"SELECT HEX(username) FROM users WHERE userid = {uid}")


def behind(first, then, request, waiting):
    """Send a request while FIRST is held in an open transaction; when it is waiting on that, run THEN, commit, and give its answer."""
    db = config()["database"]
    held = subprocess.Popen(["php", HELPER, "hold", first, then], cwd=ROOT, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
    held.stdout.readline()
    out = []
    t = threading.Thread(target=lambda: out.append(request()))
    t.start()
    seen = False
    for _ in range(200):
        seen = any(r[3] == db and waiting in r[7] for r in sql("SHOW FULL PROCESSLIST") if len(r) > 7)
        if seen:
            break
        time.sleep(0.05)
    held.communicate("go\n")
    t.join()
    return seen, out[0]


def scripts(srv):
    print("--- what is opened by address")
    check(php("guards") == "", "every script of the tests and the tools turns a visitor away before it does anything", php("guards"))
    before = sql("SELECT * FROM users WHERE userid = 2")
    r = Session(srv.base).get("/tests/v4/craft_jobs.php")
    check(r[2] == "Command line only." and sql("SELECT * FROM users WHERE userid = 2") == before, "a test asked for by address says so and changes nobody", r[2][:200])
    lost = [d for d in SHUT if not os.path.isfile(os.path.join(ROOT, d, ".htaccess")) or "Require all denied" not in open(os.path.join(ROOT, d, ".htaccess")).read()]
    check(not lost, "every folder that is not for visitors tells the web server so", lost)
    crons = os.path.join(ROOT, "crons", ".htaccess")
    check(os.path.isfile(crons) and re.search(r'<Files "CronHandler.php">.*Require all granted', open(crons).read(), re.S), "the timed updates can still be fetched by address, as some hosts do")
    check(not os.path.exists(os.path.join(ROOT, ".htaccess")), "the game brings none for its own root, where the host keeps one")
    top = tempfile.mkdtemp()
    try:
        repo, site = os.path.join(top, "repo"), os.path.join(top, "site")
        os.makedirs(site)
        for d in SHUT:
            shutil.copytree(os.path.join(ROOT, d), os.path.join(repo, d), ignore=shutil.ignore_patterns("__pycache__", "schema", "mods"))
        run = lambda *c: subprocess.run(c, cwd=repo, check=True, capture_output=True, text=True)
        run("git", "init", "-q")
        run("git", "add", "-A")
        run("git", "-c", "user.name=t", "-c", "user.email=t@example.com", "commit", "-qm", "one")
        run("bash", "tools/deploy.sh", site)
        got = [d for d in SHUT if os.path.isfile(os.path.join(site, d, ".htaccess"))]
        check(got == [d for d in SHUT if d not in ("tools", "tests", "docs")] and not os.path.exists(os.path.join(site, ".htaccess")), "a deploy brings those files along", got)
    finally:
        shutil.rmtree(top)


def locks(srv):
    print("--- what a new password ends")
    phone = "INSERT INTO v4_push_devices (userid, mark, endpoint, p256dh, auth, name, made) VALUES (4, '%s', 'https://fcm.googleapis.com/x', 'x', 'x', 'Theirs', 1)"
    scopes = {"do": "make", "name": "Theirs", "scopes[]": "money"}

    def make(s):
        page = s.get("/apidocs.php")[2]
        tk = re.search(r"name='tk' value='([^']+)'", page).group(1)
        return lambda: re.search(r"class='key-shown'[^>]*value='([0-9a-f]{40})'", s.get("/apidocs.php", dict(scopes, tk=tk))[2])
    thief = login(srv, 3)
    key = make(thief)().group(1)
    sql(phone % ("a" * 64))
    mine = lambda k: Session(srv.base).get(f"/api.php?do=me&key={k}")
    check(mine(key)[0] == 200, "a key opens the account it was made in")
    page = login(srv, 3).get("/app.php")[2]
    check("data-push='none'" not in page and "data-push" in page, "a player with a phone on the list is told of it")
    sql("INSERT INTO v4_api_keys (userid, name, key_hash, scopes, created) VALUES (5, 'Another', REPEAT('b', 64), 'money', 1)")
    s = login(srv, 3)
    p = send(s, "/preferences.php?action=passchange", {"oldpw": "playerpass3", "newpw": "another33", "newpw2": "another33"}, "newpw2")[2]
    check(mine(key)[0] == 401 and num("SELECT COUNT(*) FROM v4_api_keys WHERE userid = 4") == 0, "a new password ends the keys made before it", mine(key)[2][:200])
    check(num("SELECT COUNT(*) FROM v4_push_devices WHERE userid = 4") == 0, "and the phones that were told")
    check(num("SELECT COUNT(*) FROM v4_api_keys WHERE userid = 5") == 1, "nobody else's")
    check("Password changed" in p and "API keys" in p and "notifications are off" in p, "and the page says so")
    check("data-push='none'" in s.get("/app.php")[2], "a browser that still thinks it is told is put right")

    code = re.search(r"class='dr-tag'>.*?<strong>([A-Z0-9-]+)</strong>", send(s, "/preferences.php?action=recover", {"oldpw": "another33"}, "oldpw")[2], re.S).group(1)
    key = make(s)().group(1)
    sql(phone % ("c" * 64))
    p = send(Session(srv.base), "/recover.php?way=code", {"name": "player3", "code": code, "pass": "playerpass3", "again": "playerpass3"})[2]
    check("You are in" in p and "API keys" in p and mine(key)[0] == 401 and num("SELECT COUNT(*) FROM v4_push_devices WHERE userid = 4") == 0, "the way back in does the same, and says so", p[-500:])

    # asked for before the change, and kept waiting until after it
    s = login(srv, 3)
    go = make(s)
    seen, got = behind("SELECT userid FROM users WHERE userid = 4 FOR UPDATE", "UPDATE users SET door_no = door_no + 1 WHERE userid = 4; DELETE FROM v4_api_keys WHERE userid = 4", go, "`laston` =")
    check(seen and got is None and num("SELECT COUNT(*) FROM v4_api_keys WHERE userid = 4") == 0, "a key asked for while the password changes is not made", (seen, got))
    s = login(srv, 3)
    tk = json.loads(s.get("/push.php")[2])["tk"]
    where = "https://fcm.googleapis.com/fcm/send/doors"
    point = "BAAA" + "A" * 83                      # 65 bytes, the first of them 4
    mark = one(f"SELECT SHA2('{where}', 256)")
    seen, got = behind((phone % mark), f"UPDATE users SET door_no = door_no + 1 WHERE userid = 4; DELETE FROM v4_push_devices WHERE mark = '{mark}'",
                       lambda: s.get("/push.php", {"do": "on", "tk": tk, "endpoint": where, "p256dh": point, "auth": "A" * 22}), "v4_push_devices")
    check(seen and got[0] == 401 and num("SELECT COUNT(*) FROM v4_push_devices") == 0, "nor is a phone put on the list", (seen, got[0], got[2][:200]))
    s = login(srv, 3)
    tk = json.loads(s.get("/push.php")[2])["tk"]
    r = s.get("/push.php", {"do": "on", "tk": tk, "endpoint": where, "p256dh": point, "auth": "A" * 22})
    check(r[0] == 200 and num("SELECT COUNT(*) FROM v4_push_devices WHERE userid = 4") == 1, "at any other time it is", r[2])
    sql("DELETE FROM v4_push_devices; DELETE FROM v4_push; DELETE FROM v4_api_keys")


def tries(srv):
    print("--- whom the login counts")

    def guess(addresses, name="player4", password="wrong"):
        sql("DELETE FROM login_attempts")
        out = []
        for a in addresses:
            s = Session(srv.base)
            r = ask(s, "/authenticate.php", {"username": name, "password": password, "verf": token(s.get("/login.php")[2])}, X_Test_From=a)
            out.append("shut" if "Too many failed logins" in r[2] else "in" if "loggedin.php" in r[1] else "no")
        return out
    ten = ["no"] * 10
    check(guess(["192.0.2.7"] * 11 + ["192.0.2.8"]) == ten + ["shut", "no"], "ten wrong guesses from one address, and the next address is another matter")
    check(sorted(sql("SELECT ip, COUNT(*) FROM login_attempts GROUP BY ip")) == [["192.0.2.7", "10"], ["192.0.2.8", "1"]], "each is written down as it is")
    got = guess([f"2001:db8:1:2::{i:x}" for i in range(1, 12)] + ["2001:db8:1:3::1"])
    check(got == ten + ["shut", "no"], "one home on IPv6 has ten as well, however many addresses it has, and the house next door its own", got)
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    p = boss.get("/staff_dashboard.php")[2]
    check(">2001:db8:1:2::/64<" in p and "20010db8" not in p, "staff see that home by an address they can look up", re.findall(r"data-th='Address'>.{0,80}", p))
    got = guess(["::ffff:192.0.2.7"] * 10 + ["192.0.2.7", "::ffff:192.0.2.8"])
    check(got == ten + ["shut", "no"], "an old address written the new way is that address, and not everybody's", got)
    code = "AAAABBBBCCCCDDDDEEEEFFFF"
    for page, what in ((f"/replay.php?k={code}", "films"), ("/api.php?do=game", "questions"), (f"/dare.php?k={code[:20]}", "dares")):
        sql("DELETE FROM v4_api_guests")
        for a in ("2001:db8:1:2::1", "2001:db8:1:2:ffff::9", "2001:db8:1:3::1"):
            ask(Session(srv.base), page, X_Test_From=a)
        check(num("SELECT COUNT(*) FROM v4_api_guests") == 2, f"so it is with {what} for visitors", sql("SELECT * FROM v4_api_guests"))
    sql("DELETE FROM login_attempts; DELETE FROM v4_api_guests")


def names(srv):
    print("--- what a name is made of")
    a, b = login(srv, 4), login(srv, 5)
    change = lambda s, n: send(s, "/preferences.php?action=namechange2", {"newname": n}, "newname")[2]
    change(a, "Big Al")
    check(one("SELECT username FROM users WHERE userid = 5") == "Big Al", "a name may have a plain space")
    for ch in "\t\n\v\f\r":
        p = change(b, f"Big{ch}Al")
        check("single spaces" in p and one("SELECT username FROM users WHERE userid = 6") == "player5", f"but not {ch!r}, which looks like one", hexed(6))
    check("already in use" in change(b, "Big Al"), "and a name that is taken stays taken")
    check("Username changed" in change(b, "_Sal 9 Font_"), "letters, figures, underscores and single spaces are as good as ever")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    page = "/staff_users.php?action=newuser"
    new = {"username": "Big\tAl", "login_name": "bigal", "userpass": "bigalpass", "email": "bigal@example.test", "user_level": "1", "gender": "Male"}
    boss.get("/staff_users.php?action=newusersub", dict(new, verf=token(boss.get(page)[2], "login_name")))
    check(num("SELECT COUNT(*) FROM users WHERE login_name = 'bigal'") == 0, "staff cannot make one either")
    sql("UPDATE users SET username = 'player4' WHERE userid = 5")
    r = json.loads(php("papers").strip().split("\n")[-1])
    check("single spaces" in str(r["tab"]) and r["plain"] is None and r["signed"] is None, "nor can an heir be given one", r)
    check("name will not do" in str(r["old papers"]) and r["still"] == "player1", "papers from before the rule are not carried out, and the player hears why", r)
    check(r.get("retired", 0) is None and r.get("undone", 0) is None and r.get("back") == "Old Hand", "and one who is put back comes back with a plain name", r)

    print("--- names that were given before")
    sql("UPDATE users SET username = CONCAT('player', userid - 1) WHERE userid BETWEEN 2 AND 7")
    step = "UPDATE settings SET conf_value = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', conf_value, ','), ',449,', ',')) WHERE conf_name = 'engine_schema_steps'"
    every = "SELECT userid, HEX(username), HEX(login_name) FROM users ORDER BY userid"
    was = sql(every)
    sql(step)
    Session(srv.base).get("/recover.php")
    check(",449" in one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'") and sql(every) == was, "a game with plain names is left as it is")
    for uid, name in ((2, "'big al'"), (3, "CONCAT('Big', CHAR(9), 'Al')"), (4, "CONCAT('Big', CHAR(10), 'Al')"), (5, "CONCAT('Big', CHAR(11), 'Al')"), (6, "CONCAT('Tom', CHAR(13), 'Cat')"), (7, "CONCAT('Tom', CHAR(9), 'Cat')")):
        sql(f"UPDATE users SET username = {name} WHERE userid = {uid}")
    sql(step)
    Session(srv.base).get("/recover.php")
    got = [r[0] for r in sql("SELECT username FROM users WHERE userid BETWEEN 2 AND 7 ORDER BY userid")]
    check(got == ["big al", "Big_Al", "Big_Al_4", "Big_Al_5", "Tom Cat", "Tom_Cat"], "each is made plain, and no two come out the same", got)
    check([r[2] for r in sql(every)] == [r[2] for r in was], "the name they log in with is untouched")
    sql("UPDATE users SET username = CONCAT('player', userid - 1) WHERE userid BETWEEN 2 AND 7")


def small(srv):
    print("--- small things")
    s = login(srv, 4)
    for page in ("events", "mailbox", "feed", "chat", "push"):
        r = s.get(f"/{page}.php", {"tk[]": "1"})
        check(r[0] in (200, 302, 403), f"a token that is a list is no token, and breaks nothing: {page}", r[0])
    r = s.get("/chat.php?tk[]=1")
    check(r[0] == 200 and num("SELECT COUNT(*) FROM v4_faults") == 0, "nor in the address, and staff hear of no fault", r[0])
    sql("DELETE FROM v4_faults")
    r = send(s, "/preferences.php?action=picchange2", {"newpic": "https://picture.invalid./a.png"}, "newpic")
    check("Invalid image: give an address" in r[2], "a picture's host with a dot at its end is not looked up", re.findall(r"(?:Invalid image|That picture)[^<]*", r[2]))
    r = send(s, "/preferences.php?action=picchange2", {"newpic": "https://127.0.0.1/a.png"}, "newpic")
    check("could not be fetched" in r[2], "an ordinary one is looked at as before")

    inside = lambda: s.get("/index.php")[0] == 200
    for site in ("cross-site", "same-site"):
        r = ask(s, "/logout.php", Sec_Fetch_Site=site)
        check(inside() and r[0] == 200 and "action='logout.php' method='post'" in r[2], f"a link somewhere else ({site}) does not log a player out: they are asked", r)
    r = ask(s, "/logout.php", {}, Sec_Fetch_Site="same-origin")
    check(not inside() and "login.php" in r[1], "the button does")
    for how in ({"Sec_Fetch_Site": "same-origin"}, {"Sec_Fetch_Site": "none"}, {}):
        s = login(srv, 4)
        r = ask(s, "/logout.php", **how)
        check(not inside() and "login.php" in r[1], f"the game's own link does, with {how or 'an old browser'}", r[:2])
    r = ask(Session(srv.base), "/logout.php", Sec_Fetch_Site="cross-site")
    check("login.php" in r[1], "somebody who is not logged in is not asked")


def main():
    box = tempfile.mkdtemp(prefix="mccdoors")
    with open(box + "/from.php", "w") as f:                  # stands in for the web server: a request can come from any address
        f.write("<?php\nif (PHP_SAPI === 'cli-server' && isset($_SERVER['HTTP_X_TEST_FROM'])) {\n    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_TEST_FROM'];\n}\n")
    with open(box + "/from.ini", "w") as f:
        f.write(f'auto_prepend_file = "{box}/from.php"\n')
    was = os.environ.get("PHP_INI_SCAN_DIR")
    os.environ["PHP_INI_SCAN_DIR"] = (was or "") + ":" + box
    try:
        with Server(int(os.environ.get("MCC_TEST_PORT", 18131))) as srv:
            sql("UPDATE users SET level = 10, jail = 0, hospital = 0 WHERE userid BETWEEN 2 AND 7")
            login(srv, 1)                                            # brings the tables up to date
            cols = ", ".join(f"`{c}`" for c, in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name NOT IN ('userid', 'username', 'login_name', 'email') AND extra NOT LIKE '%GENERATED%'"))
            for i in (5, 6, 7):                                      # three more, with player1's password
                sql(f"DELETE FROM users WHERE userid = {i}; DELETE FROM userstats WHERE userid = {i}; INSERT INTO users (userid, username, login_name, email, {cols}) SELECT {i}, 'player{i - 1}', 'player{i - 1}', 'p{i}@example.test', {cols} FROM users WHERE userid = 2; "
                    f"INSERT INTO userstats SELECT {i}, strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2")
            scripts(srv)
            locks(srv)
            tries(srv)
            names(srv)
            small(srv)
    finally:
        shutil.rmtree(box)
    print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
