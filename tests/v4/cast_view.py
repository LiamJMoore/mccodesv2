#!/usr/bin/env python3
"""LMCodes: the Twelve on the page: what everybody sees, what staff can do, and that they are counted as nobody's players.  python3 tests/v4/cast_view.py  (needs a fresh game from tools/dev/setup.php)"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def engine(*args):
    r = subprocess.run(["php", "tests/v4/cast_view_engine.php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0, "cast_view_engine.php passes" + (f" ({args[0]})" if args else ""), r.stderr or r.stdout[-300:])


def setting(name):
    return (sql(f"SELECT conf_value FROM settings WHERE conf_name = '{name}'") or [["0"]])[0][0]


def flat(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


STAFF = "/staff_twelve.php"
LINK = "href='thetwelve.php'"
COUNTS = [("/userlist.php", r"class='folk-tabs'.*?</nav>"), ("/stats.php", r"<h3.*"), ("/login.php", r"\d[\d,]* (?:players?|people)[^<]*")]

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p, a, out = Session(srv.base), Session(srv.base), Session(srv.base)
    check(p.login("player1", "playerpass1")[0] and a.login("admin", "adminpass1")[0], "logged in")
    sql("UPDATE users SET level = 30, laston = UNIX_TIMESTAMP() WHERE userid = 2")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() WHERE user_level <> 0")
    players = int(sql("SELECT COUNT(*) FROM users WHERE user_level <> 0")[0][0])
    tab = lambda: re.search(r"who=players[^>]*>.*?</a>", p.get("/userlist.php")[2], re.S).group(0)
    was = flat(tab())
    login = re.findall(r"[^<>]*players[^<>]*", out.get("/login.php")[2])
    stats = flat(p.get("/stats.php")[2])
    stats = re.findall(r"[^.]{0,40}players[^.]{0,40}", stats)[:3]

    # ---- off, and never been on ----
    check("thetwelve.php" not in p.get("/explore.php")[2] and LINK not in p.get("/userlist.php")[2], "nothing points at them while they are off")
    code, _, body = p.get("/thetwelve.php")
    check(code == 200 and "They have not come to town" in body, "and their page says nobody is here")
    code, headers, body = p.get(STAFF)
    check("Switch them on" not in body and "tw-needs" not in body, "a player does not get the staff page", (code, headers.get("Location")))
    p.get(STAFF, {"do": "on"})
    check(setting("cast_on") != "1", "nor its buttons")
    sql("UPDATE users SET user_level = 3 WHERE userid = 3")
    s = Session(srv.base)
    s.login("player2", "playerpass2")
    check("tw-needs" not in s.get(STAFF)[2], "nor does anybody on the staff but an administrator")
    sql("UPDATE users SET user_level = 1 WHERE userid = 3")

    body = a.get(STAFF)[2]
    check("Switch them on" in body and "They have never been here" in body and body.count("Not here yet") == 12, "staff see twelve who are not here yet")
    check("The Twelve" in a.get("/staff_residents.php")[2], "and the staff menu has the page")
    a.get(STAFF, {"do": "on"})
    check(setting("cast_on") != "1", "a press without the token does nothing")
    (code, _, body), _ = a.form(STAFF, {"do": "on"})
    check(setting("cast_on") == "1" and "within the hour" in body, "switched on, it says when they come")
    check(any("Switched the Twelve on" in r[0] for r in sql("SELECT action FROM stafflog")), "and the staff log has it")
    engine()

    # ---- what everybody sees ----
    code, _, body = p.get("/thetwelve.php")
    names = [r[0] for r in sql("SELECT u.username FROM v4_cast c JOIN users u ON u.userid = c.userid ORDER BY u.level DESC")]
    table = re.search(r"<ol class='ca-table'>.*?</ol>", body, re.S).group(0)
    at = [table.find(n.split(" (AI)")[0]) for n in names]
    check(code == 200 and len(names) == 12 and all(n.endswith("(AI)") for n in names) and table.count("(AI)") >= 12 and -1 not in at and at == sorted(at), "the table has twelve, each marked, the highest level first", at)
    check("played by Claude, an AI" in body and "not counted as players" in body and "Above " in table and "of residents" in table, "it says what they are, and how many residents they are above")
    check("From their diaries" in body and "&lt;b&gt;" in body and "you waited. <b>" not in body and "I waited. <b>" not in body and "Up early &amp; down" in body, "diaries are plain text, whatever is in them", re.findall(r"From their diaries.{0,900}", body, re.S))
    check("na&iuml;ve &#8364;5" in body and "&amp;#8364;" not in body, "and a letter latin1 has no room for is that letter", re.findall(r"I know the face.{0,40}", body)[:1])
    leads = {u: "thetwelve.php" in re.sub(r"<script.*?</script>", "", p.get(u)[2], flags=re.S) for u in ("/explore.php", "/userlist.php", "/hub.php?at=people")}
    check(all(leads.values()), "the city, the list of players and the menu lead there", leads)
    body = p.get("/userlist.php?by=level")[2]
    check(all(n in body.replace("&#039;", "'") for n in names[:3]) and body.count("class='ai") == 12, "the list of players has them, marked as what they are", body.count("class='ai"))
    check(flat(tab()) == was, "and counts as many players as before", (was, flat(tab())))
    check(re.findall(r"[^<>]*players[^<>]*", out.get("/login.php")[2]) == login, "so does the login page")
    now = re.findall(r"[^.]{0,40}players[^.]{0,40}", flat(p.get("/stats.php")[2]))[:3]
    check(now == stats, "and the page of numbers", (stats, now))
    body = p.get("/usersonline.php")[2]
    check("Of the Twelve" in body and "faces ai" in body and "not counted as players" in body and not re.search(r"faces real'>(?:(?!</ul>).)*\(AI\)", body, re.S), "who is about: under a heading of their own")

    who = int(sql("SELECT userid FROM v4_cast WHERE `key` = (SELECT `key` FROM v4_cast_diary ORDER BY id LIMIT 1)")[0][0])
    body = p.get(f"/viewuser.php?u={who}")[2]
    check("AI character, played by Claude" in body and "A real player" not in body and "From the diary" in body and "ca-is" in body, "a profile says an AI plays them, and has their diary")
    check(f"mailbox.php?action=compose&amp;ID={who}" in body and f"attack.php?ID={who}" in body and "Propose" not in body and "Make a deal" not in body and "Last logged in" not in body, "they can be written to and hit, and not married")
    body = p.get("/viewuser.php?u=3")[2]
    check("A real player" in body and "ca-is" not in body and "Propose" in body, "a player's profile is as it was")

    # ---- staff ----
    body = a.get(STAFF)[2]
    check(body.count("Send away") == 12 and "You gained 1.42 strength." in body and "Claude did not answer in time." in body and "31 moves" in body, "staff see the last move and the last trouble of each")
    check("There is none in config.php" in body and "sk-ant" not in body, "and whether there is a key, and nothing of it")
    key = sql(f"SELECT `key` FROM v4_cast WHERE userid = {who}")[0][0]
    body = a.get(f"{STAFF}?see={key}")[2]
    check("What they are working on" in body and "Your next company: " in body, "staff can read what one of them is working towards", re.sub(r"<[^>]+>", " ", body)[-900:])
    check("Trained &lt;i&gt;strength" in body and "gym.php" in body and "What they keep in mind" in body, "everything one did today, as plain text")
    check("for &#8364;5" in body and "&amp;#8364;" not in body + a.get(STAFF)[2], "with its letters as they were")
    sql(f"UPDATE v4_cast SET due = 1, sitting = 0 WHERE userid = {who}")
    soon = "Next in a moment" in a.get(STAFF)[2]
    sql("INSERT INTO v4_writer_log (job, model, at, cost) VALUES ('cast', 'x', UNIX_TIMESTAMP(), 900000000)")
    body = a.get(STAFF)[2]
    sql("DELETE FROM v4_writer_log WHERE cost = 900000000")
    check("Next when there is money for it" in body and "Next in a moment" not in body, "somebody who waits for money is not said to be about to move", soon)
    (_, _, body), _ = a.form(STAFF, {"do": "cap", "cap": "9999"})
    check(setting("cast_cap") == "200", "the limit has a limit", setting("cast_cap"))
    a.form(STAFF, {"do": "cap", "cap": "25"})
    check(setting("cast_cap") == "25" and setting("writer_cap") != "25", "and is their own")
    (_, _, body), _ = a.form(STAFF, {"do": "try"})
    if os.path.exists(os.path.join(ROOT, "engine", "mods", "CastPlay.php")):
        check("opened the city" in body and "&amp;#" not in body and "&amp;amp;" not in body, "Try one page opens a page as one of them", re.findall(r"class='(?:play-|staff-)[^>]*>.{0,300}", body, re.S)[:1])
    a.form(STAFF, {"do": "pause", "who": key})
    check(sql(f"SELECT state FROM v4_cast WHERE `key` = '{key}'")[0][0] == "paused", "one can be paused")
    a.form(STAFF, {"do": "go", "who": key})
    a.form(STAFF, {"do": "away", "who": key})
    name = sql(f"SELECT username FROM users WHERE userid = {who}")[0][0]
    check(sql(f"SELECT c.state, u.location FROM v4_cast c JOIN users u ON u.userid = c.userid WHERE c.`key` = '{key}'")[0] == ["away", "0"], "set going, and sent away")
    lists = {u: name in p.get(u)[2] for u in ("/userlist.php?by=level", "/usersonline.php", "/thetwelve.php", "/search.php?name=" + name.split(" ")[0])}
    check(not any(lists.values()), "whoever is away is on no list", lists)
    check("fedjail" not in str(sql("SELECT COUNT(*) FROM fedjail WHERE fed_userid = " + str(who))) and sql(f"SELECT COUNT(*) FROM fedjail WHERE fed_userid = {who}")[0][0] == "0", "and is not in federal jail for it")
    a.form(STAFF, {"do": "back", "who": key})
    check(name in p.get("/thetwelve.php")[2], "and back on them when brought back")
    entry = sql(f"SELECT id FROM v4_cast_diary WHERE `key` = '{key}'")[0][0]
    sql(f"UPDATE v4_cast_diary SET text = 'A thing nobody should read' WHERE id = {entry}")
    check("nobody should read" in p.get(f"/viewuser.php?u={who}")[2], "a diary entry is on the profile")
    a.form(STAFF, {"do": "strike", "entry": entry})
    check("nobody should read" not in p.get(f"/viewuser.php?u={who}")[2] + p.get("/thetwelve.php")[2] and "nobody should read" in a.get(STAFF)[2], "struck out, it is gone from every page but the staff's")
    engine("counts")
    # a name of its own, and an account that is deleted
    edit = a.get(f"/staff_users.php?action=edituserform&u={who}")[2]
    edit = re.search(r"<form[^>]*action=editusersub.*?</form>", edit, re.S).group(0)
    fields = dict(re.findall(r"name=['\"](verf|was_username)['\"] value=['\"]([^'\"]*)['\"]", edit))
    body = a.get("/staff_users.php?action=editusersub", {**fields, "userid": who, "username": "Rook the Real"})[2]
    check(sql(f"SELECT username FROM users WHERE userid = {who}")[0][0] == name and "one of the Twelve" in body, "staff cannot take the mark off one", flat(body)[-900:])
    (_, _, body), _ = a.form("/staff_users.php?action=deluser&step=2", {"user": who}, "/staff_users.php?action=deluser")
    check("one of the Twelve" in body, "who deletes one is told what comes of it")
    m = re.search(r"step=3'.*?name='verf' value='([^']+)'", body, re.S)
    a.get("/staff_users.php?action=deluser&step=3", {"userid": who, "yesorno": "Yes", "verf": m[1] if m else ""})
    left = [sql(f"SELECT COUNT(*) FROM {t} WHERE `key` = '{key}'")[0][0] for t in ("v4_cast", "v4_cast_log", "v4_cast_diary")]
    check(sql(f"SELECT COUNT(*) FROM users WHERE userid = {who}")[0][0] == "0" and left == ["0", "0", "0"] and str(who) not in setting("cast_ids").split(","), "deleted, they leave nothing behind, and their number is nobody's", (left, setting("cast_ids")))
    check(p.get("/thetwelve.php")[0] == 200 and a.get(STAFF)[2].count("Send away") == 11, "and the pages go on with eleven")

    # ---- off again ----
    a.form(STAFF, {"do": "off"})
    body = p.get("/thetwelve.php")[2]
    check(setting("cast_on") == "0" and "Asleep." in body and body.count("(AI)") >= 12, "off, they stand where they stood")
    check("thetwelve.php" not in p.get("/explore.php")[2] and "Of the Twelve" not in p.get("/usersonline.php")[2], "and nothing leads there")
    logged = " | ".join(r[0] for r in sql("SELECT action FROM stafflog"))
    check(all(w in logged for w in ("Paused ", "Set going again ", "Sent away ", "Brought back ", "Struck out", "may spend to $25", "Switched the Twelve off")), "every change is in the staff log", logged)

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
