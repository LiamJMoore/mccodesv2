#!/usr/bin/env python3
"""Finding people, the notebook and the target list: what a search finds, what it must never give away, and who can read a note."""
import os
import re
import sys
import threading
import urllib.parse

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
KIND = re.search(r"const MCC_FIRMS = .*?^    '(\w+)' =>", open(os.path.join(ROOT, 'engine', 'mods', 'FirmKinds.php'), encoding='latin-1').read(), re.S | re.M)[1]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def login(srv, n):
    s = Session(srv.base)
    s.login(f"player{n}", f"playerpass{n}")
    return s


def results(page):
    m = re.search(r"<section class='seek-found'.*?</section>", page, re.S)
    return m[0] if m else ""


def look(s, **q):
    """the numbers a search finds, in order, and the results as they are printed"""
    page = s.get("/search.php?" + urllib.parse.urlencode(q))[2]
    part = results(page)
    return [int(x) for x in re.findall(r"class='pp-face' href='viewuser\.php\?u=(\d+)'", part)], part


def field(page, name):
    return re.search(rf"name='{name}' value='([^']*)'", page).group(1)


def together(sessions, go):
    gate, out = threading.Barrier(len(sessions)), []

    def run(s):
        gate.wait()
        out.append(go(s))
    ts = [threading.Thread(target=run, args=(s,)) for s in sessions]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def searching(a):
    now = "UNIX_TIMESTAMP()"
    # thirty people of our own, so that nothing hangs on who else is in the game
    cols = [r[0] for r in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name NOT IN ('userid', 'username', 'login_name', 'level', 'location', 'gang', 'laston')")]
    names = ",".join(f"`{c}`" for c in cols)
    vals = ",".join(f"`u`.`{c}`" for c in cols)
    sql(f"INSERT INTO users (userid, username, login_name, level, location, gang, laston, {names}) SELECT 5000 + seq, CONCAT('Zeb_', LPAD(seq, 2, '0')), CONCAT('zeb', seq), 200 + seq, 1, 0, {now} - seq * 7200, {vals} FROM seq_1_to_30 CROSS JOIN users AS u WHERE u.userid = 4")
    sql("UPDATE users SET hospital = 0, jail = 0, fedjail = 0, donatordays = 0, money = 7654321, crystals = 456789 WHERE userid > 5000")
    try:
        ids, part = look(a, name="zeb")
        check(ids == list(range(5001, 5026)) and ">30 people<" in part and "Page 1 of 2" in part, "a part of a name finds everybody, twenty-five to a page", ids)
        check(look(a, name="zeb", p=2)[0] == list(range(5026, 5031)) == look(a, name="zeb", p=9999)[0], "the second page has the rest, and there is nothing past the last")
        check("search.php?name=zeb&amp;p=2" in part and "search.php?name=zeb'>its address" in part, "the address holds the search and nothing more")
        check(look(a, name="zebx")[0] == [] and look(a, name="Zeb%")[0] == [] and look(a, name="b_0")[0] == list(range(5001, 5010)), "an underscore and a percent sign are only letters")
        check(look(a, name="#5007")[0] == [5007] and look(a, name="5007")[0][:1] == [5007], "a number finds its owner")
        check(look(a, name="zeb", **{"from": 210, "to": 212})[0] == [5010, 5011, 5012] == look(a, name="zeb", **{"from": 212, "to": 210})[0], "level from and to, either way round")
        check(look(a, name="zeb", sort="level")[0][:2] == [5030, 5029] and look(a, name="zeb", sort="low")[0][:2] == [5001, 5002] and look(a, **{"from": 201, "to": 230, "sort": "seen"})[0][:3] == [5001, 5002, 5003], "highest, lowest, last seen")
        check(look(a, name="zeb", seen="day")[0] == list(range(5001, 5012)), "seen within a day", look(a, name="zeb", seen="day")[0])
        sql("UPDATE users SET hospital = 9 WHERE userid = 5002; UPDATE users SET jail = 9 WHERE userid = 5003; UPDATE users SET fedjail = 1 WHERE userid = 5004")
        r = {k: look(a, name="zeb_0", state=k)[0] for k in ("free", "hospital", "jail")}
        check(r == {"free": [5001, 5005, 5006, 5007, 5008, 5009], "hospital": [5002], "jail": [5003]}, "in hospital, in jail, or on the street", r)
        sql("UPDATE users SET hospital = 0, jail = 0, fedjail = 0 WHERE userid > 5000")

        sql("DELETE FROM gangs WHERE gangID IN (901, 902)")
        g = [r[0] for r in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'gangs' AND column_default IS NULL AND is_nullable = 'NO' AND extra = '' AND column_name NOT IN ('gangNAME', 'gangID')")]
        for i, n in ((901, "Ash &amp; Sons"), (902, "Ashtray")):
            sql("INSERT INTO gangs (gangID, gangNAME" + "".join(f", `{c}`" for c in g) + f") VALUES ({i}, '{n}'" + ", ''" * len(g) + ")")
        sql("UPDATE users SET gang = 901 WHERE userid IN (5001, 5002); UPDATE users SET gang = 902 WHERE userid = 5003")
        check(look(a, name="zeb", gang="Ash & S")[0] == [5001, 5002] and look(a, gang="ash", sort="old")[0] == [5001, 5002, 5003] and look(a, gang="902")[0] == [5003], "a gang by part of its name, or by its number")
        check(look(a, name="zeb", **{"in": "yes"})[0] == [5001, 5002, 5003] and 5001 not in look(a, name="zeb", **{"in": "no"})[0] and "No gang by that name" in look(a, gang="qqqq")[1], "in a gang, in none, and a gang there is not")

        # what the game keeps to itself
        part = look(a, name="zeb")[1]
        check(not re.search(r"7,?654,?321|456,?789|\$|strength|email|@", part), "no money, gold or strength in the results")
        same = look(a, name="zeb")[0]
        for k, v in (("sort", "money"), ("sort", "bankmoney"), ("user_level", "2"), ("folk", "staff"), ("state", "admin"), ("sort", "level; DROP TABLE users"), ("money", "9999999999")):
            check(look(a, name="zeb", **{k: v})[0] == same, f"asking for {k} = {v} changes nothing")
        everywhere = look(a, name="zeb_0", city=1)[0]
        check(everywhere == list(range(5001, 5010)), "who is in a city", everywhere)
        sql(f"INSERT INTO v3_bounties (target, placer, amount, placed) VALUES (5001, 4, 10, {now})")
        sql(f"REPLACE INTO v4_heat (userid, low_until, file) VALUES (5002, {now} + 9999, '')")
        sql(f"REPLACE INTO v4_covers (userid, trail_until, trail_city) VALUES (5003, {now} + 9999, 2)")
        sql(f"REPLACE INTO v4_covers (userid, double_until) VALUES (5004, {now} + 9999)")
        sql(f"REPLACE INTO v3_travel (userid, dest, left_at, arrives) VALUES (5005, 2, {now}, {now} + 9999)")
        check(look(a, name="zeb_0", city=1)[0] == [5006, 5007, 5008, 5009], "a price on them, lying low, a false trail, a double, on the road: none is in a search by city", look(a, name="zeb_0", city=1)[0])
        part = look(a, name="zeb_0")[1]
        rows = {int(re.search(r"u=(\d+)", x)[1]): x for x in re.findall(r"<li[^>]*><a class='pp-face'.*?</li>", part, re.S)}
        town = one("SELECT cityname FROM cities WHERE cityid = 1")
        check(all(town not in rows[i] and "Nobody will say where" in rows[i] for i in (5001, 5002, 5003, 5004)) and "Out of town" in rows[5005] and town in rows[5006], "nor is the city printed beside their names, and it does not say why")
        check("price on" in look(a, name="zeb", city=1)[1], "the page says who is left out")
        sql(f"REPLACE INTO v4_heat (userid, low_until, file) VALUES (2, {now} + 9999, '')")
        check(look(a, name="player1", city=1)[0] == [2], "you may still find yourself")
        sql("DELETE FROM v4_heat WHERE userid = 2")

        # companies that are open, as firms.php lists them
        sql(f"INSERT INTO v4_firms (owner, class, kind, name, state, opened, day, tended, st) VALUES (5006, 1, '{KIND}', 'Zeb One', 'open', 1, 1, 1, '{{}}'), (5007, 1, '{KIND}', 'Zeb Two', 'quiet', 1, 1, 1, '{{}}')")
        check(look(a, name="zeb", trade=KIND)[0] == [5006], "who runs a kind of company, if it is open", look(a, name="zeb", trade=KIND)[0])

        # staff who hide their mark, and computer-run people
        kept = sql("SELECT userid, hidden, duty FROM v4_staff_people WHERE userid = 1")
        sql("INSERT IGNORE INTO v4_staff_people (userid) VALUES (1)")
        marks = []
        for hidden in (0, 1):
            sql(f"UPDATE v4_staff_people SET hidden = {hidden}, duty = 0 WHERE userid = 1")
            ids, part = look(a, name="admin")
            marks.append((1 in ids, "class='sn " in part))
        check(marks == [(True, True), (True, False)], "somebody on the staff who hides it looks like anybody else", marks)
        sql(f"UPDATE v4_staff_people SET hidden = {kept[0][1]}, duty = {kept[0][2]} WHERE userid = 1" if kept else "DELETE FROM v4_staff_people WHERE userid = 1")
        sql("UPDATE users SET user_level = 0 WHERE userid = 5009")
        check(5009 not in look(a, name="zeb")[0] and look(a, name="zeb", folk="residents")[0] == [5009] and 5009 not in look(a, name="zeb", folk="all")[0] and look(a, name="zeb", folk="all", p=2)[0][-1] == 5009 and "Computer-run" in look(a, folk="residents", name="zeb")[1], "computer-run people only when asked for, after the players, and labelled")
        sql("UPDATE users SET location = 0 WHERE userid = 5009")
        check(look(a, name="zeb", folk="residents")[0] == [], "one who has left town is not found")
        check(5008 in [int(x) for x in re.findall(r"class='pp-face' href='viewuser\.php\?u=(\d+)'", a.get("/searchname.php", {"name": "zeb_08"})[2])] and "No such city" in a.get("/searchlocation.php?location=7777")[2], "the older addresses still work")
        # a tag in a name, a gang or an address
        sql("UPDATE users SET username = 'Zeb<i>x' WHERE userid = 5008")
        page = a.get("/search.php?" + urllib.parse.urlencode({"name": "b<i>", "gang": "'><script>1</script>", "in": "yes"}))[2] + a.get("/search.php?name=b%3Ci%3E")[2]
        check("<i>x" not in page and "<script>1" not in page and "Zeb&lt;i&gt;x" in page, "everything typed is escaped")
        page = a.get("/search.php?name[]=1&city[]=2&sort[]=3&p[]=1&gang[]=x")
        check(page[0] == 200 and "Fatal" not in page[2] and "Warning<" not in page[2], "lists in the address do no harm")
        # bounded
        sql(f"INSERT INTO users (username, login_name, level, location, gang, laston, {names}) SELECT CONCAT('Yob', seq), CONCAT('yob', seq), 3, 1, 0, 0, {vals} FROM seq_1_to_520 CROSS JOIN users AS u WHERE u.userid = 4")
        ids, part = look(a, name="yob", p=20)
        check("More than 500 people" in part and "Page 20 of 20" in part and len(ids) == 25 and look(a, name="yob", p=21)[0] == ids, "never more than five hundred, however deep somebody goes")
        q = re.search(r"(\d+) queries", a.get("/search.php?name=yob&city=1&gang=")[2])
        check(q is None or int(q[1]) <= 24, "few queries", q and q[1])
        keys = {r[2] for r in sql("SHOW INDEX FROM users")}
        plan = sql("EXPLAIN SELECT u.userid FROM users AS u WHERE u.user_level > 0 AND u.username LIKE '%zq%' ORDER BY u.level DESC, u.userid LIMIT 501")
        check("v5_seek" in keys and "v5_seek" in str(plan[0]) and "Using index" in str(plan[0]), "a name is looked for in the key, not in the rows", plan)
    finally:
        sql("DELETE FROM users WHERE userid > 5000 OR username LIKE 'Yob%'")
        for t, c in (("v3_bounties", "target"), ("v4_heat", "userid"), ("v4_covers", "userid"), ("v3_travel", "userid")):
            sql(f"DELETE FROM {t} WHERE {c} > 5000")
        sql("DELETE FROM gangs WHERE gangID IN (901, 902)")
        sql("DELETE FROM v4_firms WHERE owner > 5000")


def notebook(srv, a, b):
    sql("DELETE FROM v4_notes")
    sql("DELETE FROM v4_notebook")
    tk = field(a.get("/notebook.php?about=3")[2], "tk")
    note = lambda s, t, **d: s.get("/notebook.php?do=note", {"tk": t, "about": 3, "text": "Owes me <b>ten</b> \x80", "colour": 1, **d})[2]
    note(a, "wrong")
    check(num("SELECT COUNT(*) FROM v4_notes") == 0, "notes: not without the token")
    note(a, tk)
    check(sql("SELECT userid, about, colour FROM v4_notes") == [["2", "3", "1"]], "a note is written down")
    page = a.get("/viewuser.php?u=3")[2]
    check("Owes me &lt;b&gt;ten&lt;/b&gt;" in page and "my-note" in page and "Your note, red" in page, "its writer sees it on the profile, escaped, with its colour in words")
    theirs = "".join(b.get(p)[2] for p in ("/viewuser.php?u=3", "/viewuser.php?u=2", "/notebook.php", "/notebook.php?about=2", "/search.php?name=player"))
    check("Owes me" not in theirs, "the person it is about sees nothing of it")
    check("Owes me" in results(a.get("/search.php?name=player2")[2]) and "Owes me" in a.get("/notebook.php?c=1")[2] and "Owes me" not in a.get("/notebook.php?c=2")[2], "it is in searches and in the book, by colour")
    note(a, tk, colour=99, text="x" * 161)
    check(num("SELECT COUNT(*) FROM v4_notes WHERE text LIKE 'Owes%'") == 1, "a line that is too long does not replace it")
    note(a, tk, about=2)
    note(a, tk, about=99999)
    check(num("SELECT COUNT(*) FROM v4_notes") == 1, "no note about yourself or about nobody")
    q = [int((re.search(r"(\d+) queries", a.get("/viewuser.php?u=3")[2]) or [0, 0])[1]) for _ in (1, 2)]
    check(max(q) <= 24, "the profile is within its queries", q)
    note(a, tk, out=1)
    check(num("SELECT COUNT(*) FROM v4_notes") == 0, "and it can be rubbed out")
    sql("INSERT INTO v4_notes (userid, about, colour, text, at) SELECT 2, 100000 + seq, 0, 'x', 1 FROM seq_1_to_299")
    more = [login(srv, 1) for _ in range(4)]
    for i, s in enumerate(more):
        s.tk, s.who = field(s.get("/notebook.php?about=3")[2], "tk"), (1, 3, 4, 3)[i]
    together(more, lambda s: note(s, s.tk, about=s.who))
    check(num("SELECT COUNT(*) FROM v4_notes WHERE userid = 2") == 300, "three hundred people and no more, from four browsers at once", num("SELECT COUNT(*) FROM v4_notes WHERE userid = 2"))
    sql("DELETE FROM v4_notes")

    clean = a.get("/notebook.php?page=new")[2]
    mark = field(clean, "mark")
    leaf = lambda s, t, **d: s.get("/notebook.php?do=leaf", {"tk": t, "id": 0, "rev": 0, "mark": mark, "title": "Plan", "text": "Line one\r\nthe SECRET line </textarea><b>", **d})[2]
    together(more, lambda s: leaf(s, s.tk))
    check(num("SELECT COUNT(*) FROM v4_notebook") == 1, "pages: the same form from four browsers is one page", num("SELECT COUNT(*) FROM v4_notebook"))
    pid = one("SELECT id FROM v4_notebook")
    page = a.get(f"/notebook.php?page={pid}")[2]
    check("the SECRET line &lt;/textarea&gt;&lt;b&gt;" in page, "it is there to be read again, escaped")
    bk = field(b.get("/notebook.php?page=new")[2], "tk")
    leaf(b, bk, id=pid, rev=1, text="mine now")
    b.get("/notebook.php?do=tear", {"tk": bk, "id": pid})
    check("SECRET" not in b.get(f"/notebook.php?page={pid}")[2] and "SECRET" in one("SELECT text FROM v4_notebook WHERE userid = 2"), "another player can neither read, change nor tear it out")
    adm = Session(srv.base)
    adm.login("admin", "adminpass1")
    seen = "".join(adm.get(p)[2] for p in (f"/notebook.php?page={pid}", "/staff_player.php?u=2", "/viewuser.php?u=2", "/staff_find.php?q=SECRET"))
    readers = [f for d in (".", "engine", "engine/mods") for f in os.listdir(os.path.join(ROOT, d)) if f.endswith(".php") and re.search(r"v4_note(s|book)\b", open(os.path.join(ROOT, d, f), encoding="latin-1").read())]
    check("the SECRET line" not in seen and sorted(readers) == ["Notebook.php", "notebook.php", "viewuser.php"], "staff have no page that shows it: only the notebook and the profile read those tables", readers)
    check("no page where staff can" in page and "the person who runs the server could read it" in page, "and the page says who can")
    rev = int(field(page, "rev"))
    leaf(a, tk, id=pid, rev=rev, text="from the phone")
    out = leaf(a, tk, id=pid, rev=rev, text="from the desk")
    check(one("SELECT text FROM v4_notebook") == "from the phone" and "from the desk" in out and "somewhere else" in out, "an old window does not write over a newer one, and what was typed is not lost")
    leaf(a, tk, id=pid, rev=field(out, "rev"), text="from the desk")
    check(one("SELECT text FROM v4_notebook") == "from the desk", "saving again puts it there")
    out = leaf(a, "wrong", id=pid, rev=9, text="typed for an hour")
    check("typed for an hour" in out and one("SELECT text FROM v4_notebook") == "from the desk", "an expired form keeps nothing, and gives the words back")
    leaf(a, tk, id=pid, rev=num("SELECT rev FROM v4_notebook"), text="y" * 4001)
    check(one("SELECT text FROM v4_notebook") == "from the desk", "four thousand characters and no more")
    sql("INSERT INTO v4_notebook (userid, mark, title, text, at) SELECT 2, seq, 'x', 'x', 1 FROM seq_1_to_18")
    together(more, lambda s: leaf(s, s.tk, mark=s.tk[:16]))
    check(num("SELECT COUNT(*) FROM v4_notebook WHERE userid = 2") == 20, "twenty pages and no more, from four browsers at once", num("SELECT COUNT(*) FROM v4_notebook WHERE userid = 2"))
    a.get("/notebook.php?do=tear", {"tk": tk, "id": pid})
    check(num(f"SELECT COUNT(*) FROM v4_notebook WHERE id = {pid}") == 0, "a page can be torn out")
    return adm, more


def targets(srv, a, b, adm, more):
    now = "UNIX_TIMESTAMP()"
    sql("DELETE FROM v4_targets")
    sql(f"UPDATE users SET hospital = 0, jail = 0, fedjail = 0, gang = 0, location = 1, hp = maxhp, laston = {now} WHERE userid IN (2, 3, 4)")
    page = a.get("/targets.php?action=add&ID=3")[2]
    check(num("SELECT COUNT(*) FROM v4_targets") == 0 and "value='3'" in page, "targets: a link fills in the form and does no more")
    before = sql("SELECT enemy_count, new_events, new_mail FROM users WHERE userid = 3")
    for s in more:
        s.verf = field(s.get("/targets.php")[2], "verf")
    together(more, lambda s: s.get("/targets.php", {"do": "add", "who": 3, "verf": s.verf}))
    check(num("SELECT COUNT(*) FROM v4_targets") == 1, "added once from four browsers at once")
    check(sql("SELECT enemy_count, new_events, new_mail FROM users WHERE userid = 3") == before and num("SELECT COUNT(*) FROM blacklist WHERE bl_ADDER = 2 AND bl_ADDED = 3") == 0, "nobody is told or counted, and they are not on the black list")
    a.form("/targets.php", {"do": "add", "who": 4})

    def strip(pid):
        page = a.get("/targets.php")[2]
        for key in ("now", "away", "laid"):
            m = re.search(rf"<section class='strip s-{key}'>.*?</section>", page, re.S)
            for li in re.findall(r"<li>.*?</li>", m[0] if m else "", re.S):
                if f"viewuser.php?u={pid}'" in li:
                    return key, re.sub(r"name='verf' value='[^']*'", "", li)          # the form's token is new each time
        return None, ""
    key, li = strip(3)
    check(key == "now" and "attack.php?ID=3" in li and "About now" in li, "somebody in your city and on their feet is in reach, with a way to attack", li)
    sql("UPDATE users SET hospital = 14 WHERE userid = 3")
    key, li = strip(3)
    check(key == "laid" and "attack.php" not in li and "In hospital, 1" in li, "in hospital they are not", li)
    sql("UPDATE users SET hospital = 0, location = 2 WHERE userid = 3")
    key, li = strip(3)
    check(key == "away" and one("SELECT cityname FROM cities WHERE cityid = 2") in li, "in another city it says which")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, placed) VALUES (3, 4, 10, {now})")
    key, li = strip(3)
    far = li
    sql("UPDATE users SET location = 1 WHERE userid = 3")
    key, li = strip(3)
    check(key == "away" and li == far and "Nobody will say where" in li, "with a price on their head it says the same wherever they are", li)
    sql("DELETE FROM v3_bounties WHERE target = 3 AND placer = 4")
    entry = one("SELECT tg_ID FROM v4_targets WHERE tg_ADDED = 3")
    b.form("/targets.php", {"do": "remove", "entry": entry})
    check(num("SELECT COUNT(*) FROM v4_targets WHERE tg_ADDED = 3") == 1, "another player cannot take one off")
    a.form("/targets.php", {"do": "remove", "entry": entry})
    check(num("SELECT COUNT(*) FROM v4_targets WHERE tg_ADDED = 3") == 0, "you can")
    sql("INSERT INTO v4_targets (tg_ADDER, tg_ADDED) SELECT 2, 100000 + seq FROM seq_1_to_39")
    a.form("/targets.php", {"do": "add", "who": 3})
    check(num("SELECT COUNT(*) FROM v4_targets WHERE tg_ADDER = 2") == 40, "forty and no more")
    sql("DELETE FROM v4_targets")

    # an account that is deleted takes its notebook with it
    cols = ",".join(f"`{r[0]}`" for r in sql("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name NOT IN ('userid', 'username', 'login_name')"))
    sql(f"INSERT INTO users (userid, username, login_name, {cols}) SELECT 6001, 'Leaver', 'leaver', {cols} FROM users WHERE userid = 4")
    sql("INSERT INTO v4_notes VALUES (6001, 3, 0, 'x', 1), (2, 6001, 0, 'x', 1), (2, 4, 0, 'x', 1); INSERT INTO v4_notebook (userid, mark, title, text, at) VALUES (6001, 'm', 'x', 'x', 1); INSERT INTO v4_targets (tg_ADDER, tg_ADDED) VALUES (6001, 3), (2, 6001), (2, 4)")
    page = adm.get("/staff_users.php?action=deluser")[2]
    page = adm.get("/staff_users.php?action=deluser&step=2", {"user": 6001, "verf": re.search(r"step=2'.*?name='verf' value='([^']+)'", page, re.S)[1]})[2]
    m = re.search(r"step=3'.*?name='verf' value='([^']+)'", page, re.S)
    adm.get("/staff_users.php?action=deluser&step=3", {"userid": 6001, "yesorno": "Yes", "verf": m[1] if m else ""})
    left = [num(q) for q in ("SELECT COUNT(*) FROM users WHERE userid = 6001", "SELECT COUNT(*) FROM v4_notes", "SELECT COUNT(*) FROM v4_notebook WHERE userid = 6001", "SELECT COUNT(*) FROM v4_targets")]
    check(left == [0, 1, 0, 1], "a deleted account's notebook and targets go with it, and nobody else's", left)
    for t in ("v4_notes", "v4_notebook", "v4_targets"):
        sql(f"DELETE FROM {t}")


def hidden(a):
    """Somebody lying low, or hunted, is not given away by the pages that name everybody else's city."""
    city = sql("SELECT cityname FROM cities WHERE cityid = 1")[0][0]
    sql("UPDATE users SET location = 1, laston = UNIX_TIMESTAMP(), jail = 0, hospital = 0, signedup = signedup - 40 * 86400 WHERE userid IN (2, 3)")          # long enough here to be fair game (engine/mods/Fair.php)
    sql("DELETE FROM v4_heat WHERE userid = 3")
    line = lambda: re.search(r"<li[^>]*><a href='viewuser.php\?u=3'>.*?</li>", a.get("/usersonline.php")[2], re.S)[0]      # noqa: E731
    seen = lambda: re.search(r"class='pf-name'>.*", a.get("/viewuser.php?u=3")[2], re.S)[0].split("</section>")[0]             # noqa: E731
    check(city in line() and " in " + city in seen(), "a city is on the profile and the list")
    sql("INSERT INTO v4_heat (userid, points, at, low_until, file) VALUES (3, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 3000, '')")
    check(city not in line() and " in " + city not in seen(), "and on neither for somebody lying low", seen()[:400])
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    page = a.get("/attack.php?ID=3")[2]
    check("nobody will say where" in page, "nor does a fight say where they went", page[-1500:])
    sql("UPDATE users SET location = 1 WHERE userid = 2; DELETE FROM v4_heat WHERE userid = 3")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8196))) as srv:
        a = login(srv, 1)
        a.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        b = login(srv, 2)
        try:
            searching(a)
            targets(srv, a, b, *notebook(srv, a, b))
            hidden(a)
        finally:
            sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'use_timestamps_over_crons'")
    print(f"seek: {'all good' if not failed else str(failed) + ' failed'}")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
