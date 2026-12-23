#!/usr/bin/env python3
"""The front door: what the login page tells somebody who has no account, and what it must never tell them.

    python3 tests/v4/door.py        (needs a fresh game from tools/dev/setup.php)
"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def part(page, name):
    """one section of the board, by the id of its heading"""
    m = re.search(r"<section[^>]*aria-labelledby='%s'.*?</section>" % name, page, re.S)
    return m.group(0) if m else ""


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18131))) as srv:
        def page():
            return Session(srv.base).get("/login.php")[2]

        sql("UPDATE users SET level = 1, fedjail = 0, laston = 0 WHERE user_level <> 0; DELETE FROM v4_wire")
        p = page()
        check("The top of the wall is free" in part(p, "fd-best") and "<img" not in part(p, "fd-best") and "No news yet" in p, "a new game says that nobody has made their name, and makes nobody up", part(p, "fd-best"))
        check("online now" not in p, "with nobody about it does not boast of it")

        sql("UPDATE users SET level = 30 WHERE userid = 2; UPDATE users SET level = 40, laston = UNIX_TIMESTAMP() WHERE userid = 3; UPDATE users SET level = 20, username = '<b>x</b>\\'\"' WHERE userid = 4")
        sql("INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('fight', 4, 1, 'won <script>alert(1)</script>', UNIX_TIMESTAMP())")
        p = page()
        best = part(p, "fd-best")
        ids = re.findall(r"id=(\d+)&amp;v=", best)
        check(ids[:3] == ["3", "2", "4"], "the best players stand in order of level", ids)
        check("<b>x</b>" not in p and "&lt;b&gt;x&lt;/b&gt;" in best and "<script>alert" not in p, "names and news are shown as typed, never run")
        check("<b>1</b> online now" in p, "who is online is counted", re.findall(r".{40}online now", p))
        check("level 0" not in best.lower() and not sql("SELECT userid FROM users WHERE user_level = 0 AND userid IN (%s)" % ",".join(ids)), "nobody the game made up is on the wall")
        check(not re.findall(r"href='(?!register\.php|css/|manifest)[^'#]*\.php", p[p.index("class='fd'"):]), "no link leads somebody without an account to a page they cannot open")

        sql("UPDATE users SET fedjail = 1 WHERE userid = 3")
        check("id=3&amp;" not in part(page(), "fd-best"), "somebody in federal jail is off the wall")
        sql("UPDATE users SET fedjail = 0 WHERE userid = 3")

        check("Administrator" in part(page(), "fd-staff"), "the staff are introduced")
        sql("INSERT INTO v4_staff_people (userid, since, hidden, motto) VALUES (1, 1, 1, 'Mind <i>yourself</i>') ON DUPLICATE KEY UPDATE hidden = 1, duty = 0, motto = VALUES(motto)")
        check(part(page(), "fd-staff") == "", "a member of staff who hides their mark is not given away")
        sql("UPDATE v4_staff_people SET hidden = 0 WHERE userid = 1")
        check("Mind &lt;i&gt;yourself" in part(page(), "fd-staff"), "their own words are shown as typed")
        sql("DELETE FROM settings WHERE conf_name = 'staff_page'; INSERT INTO settings (conf_name, conf_value) VALUES ('staff_page', '0')")
        check(part(page(), "fd-staff") == "", "with the staff page switched off, the door does not show them either")
        sql("DELETE FROM settings WHERE conf_name = 'staff_page'; INSERT INTO settings (conf_name, conf_value) VALUES ('staff_page', '')")

        sql("DELETE FROM settings WHERE conf_name = 'engine_happening'; INSERT INTO settings (conf_name, conf_value) VALUES ('engine_happening', CONCAT('blackout:', UNIX_TIMESTAMP() + 3600))")
        p = page()
        check("data-dark='1'" in p and "Blackout" in part(p, "fd-on"), "in a blackout the street is dark and the page says why")
        sql("UPDATE settings SET conf_value = CONCAT('none:', UNIX_TIMESTAMP() + 3600) WHERE conf_name = 'engine_happening'")   # as the switchboard does it: the timetable may have a blackout of its own today
        check("data-dark='0'" in page(), "and the lights come back")

        used = subprocess.run(["php", "-d", "display_errors=1"], input="<?php $_SERVER['SCRIPT_NAME'] = '/login.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; "
                              "$n = $db->num_queries; front_strip(); front_board(); echo 'used ', $db->num_queries - $n;" % ROOT, capture_output=True, text=True, cwd=ROOT).stdout
        m = re.search(r"used (\d+)", used)
        check(m is not None and int(m.group(1)) <= 10, "the whole board costs ten queries or fewer", used[-300:])
        r = Session(srv.base).get("/register.php")[2]
        check("id='scene'" in r and "name='register'" in r and "<h1>Put your name in lights.</h1>" in r and "css/front.css" in r and "Warning" not in r, "signing up happens on the same street")
        s = Session(srv.base)
        token = re.search(r"name='verf' value='([^']+)'", s.get("/register.php")[2]).group(1)
        new = {"verf": token, "username": '\"><i>Bo</i>', "password": "longenough1", "cpassword": "different1", "email": "bo@example.com", "gender": "Male"}
        back = s.get("/register.php", new)[2]
        check("role='alert'" in back and "<i>Bo" not in back and "id='scene'" in back, "a form sent back says what is wrong, and shows a name as typed", back[-900:])
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "and the door still opens")
        sql("UPDATE users SET username = 'player3' WHERE userid = 4; DELETE FROM v4_wire; DELETE FROM v4_staff_people WHERE userid = 1")
    print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
