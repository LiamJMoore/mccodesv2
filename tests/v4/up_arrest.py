#!/usr/bin/env python3
"""The first arrest: two minutes, a note, one choice and the door, once in an account; and what is open to somebody in a cell or a hospital bed."""
import glob
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
IN, WARD = "/inside.php", "/hospital.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def user(column, uid=2):
    return one(f"SELECT {column} FROM users WHERE userid = {uid}")


def words(page):
    m = re.search(r"<div class=\"page\">(.*)</main>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<style>.*?</style>|<[^>]+>", " ", m.group(1) if m else page, flags=re.S))


def form(page, inner):
    """the hidden fields of the form whose HTML holds this"""
    for f in re.findall(r"<form\b.*?</form>", page, re.S):
        if inner in f:
            return dict(re.findall(r"name='([^']+)' value='([^']*)'", re.sub(r"<button.*?</button>", "", f, flags=re.S)))
    return {}


def together(ready):
    """[(session, path, post)] all sent at the same moment"""
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)[2]
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def fresh(uid=2):
    sql(f"DELETE FROM v4_first_arrest WHERE userid = {uid}; DELETE FROM v4_inside WHERE userid = {uid}; DELETE FROM v4_yard WHERE userid = {uid};"
        f"DELETE FROM v3_progress WHERE userid = {uid}; DELETE FROM v4_guide WHERE userid = {uid}; DELETE FROM events WHERE evUSER = {uid};"
        f"UPDATE users SET jail = 0, hospital = 0, jail_reason = '', level = 1, brave = maxbrave, energy = maxenergy WHERE userid = {uid}")


def caught(s, uid=2):
    """tries the same hopeless crime until it ends in a cell; the page that said so"""
    for _ in range(80):
        sql(f"UPDATE users SET brave = maxbrave WHERE userid = {uid}")
        page = s.get("/criminal.php?c=1")[2]
        path = re.search(r"<form[^>]*action='(docrime\.php[^']*|criminal\.php[^']*)'[^>]*>(?:(?!</form>).)*Do it", page, re.S)
        page = s.get("/" + path.group(1).replace("&amp;", "&"), form(page, "Do it"))[2]
        if int(user("jail", uid)) > 0:
            return page
    return ""


def first_time(srv, s):
    print("The first time")
    fresh()
    sql("UPDATE crimes SET crimePERCFORM = '0', crimeJAILTIME = 30")
    out = caught(s)
    check(user("jail") == "2" and "2 min in jail" in words(out), "the first sentence of an account is two minutes, and the page says two", (user("jail"), words(out)[:300]))
    check("Somebody has sent word in to you" in out and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Mags Dunmore has sent word%'") == 1, "somebody has sent word: on the page, and in the events")
    code, head, _ = s.get("/jail.php")
    check(code == 302 and head.get("Location") == "inside.php", "the jail page leads to what there is to do", (code, head.get("Location")))
    check("player1" in words(s.get("/jail.php?who=all")[2]), "and the list of prisoners is still there")
    page = s.get(IN)[2]
    check(page.count("name='way'") == 2 and "Mags, at the Lantern" in page and "class='tabs'" not in page and "jail.php?who=all" in page, "inside there is a note, somebody on the other bunk, and two things to do")
    print("Eight logins answer at once")
    crowd = [Session(srv.base) for _ in range(8)]
    [c.login("player1", "playerpass1") for c in crowd]
    outs = together([(c, IN, dict(form(c.get(IN)[2], "name='way'"), way=i % 2)) for i, c in enumerate(crowd)])
    won = [o for o in outs if "data-outcome='win'" in o]
    row = sql("SELECT done > 0, way FROM v4_first_arrest WHERE userid = 2")[0]
    smokes = num("SELECT smokes FROM v4_inside WHERE userid = 2")
    keep = one("SELECT cell FROM v4_yard WHERE userid = 2") or ""
    check(len(won) == 1 and user("jail") == "0" and row[0] == "1", "one of them walks out, and the door has opened once", (len(won), user("jail"), row))
    check((row[1] == "0" and keep.count("f_") == 1 and smokes == 0) or (row[1] == "1" and "f_" not in keep and smokes == 3), "with the one thing that was chosen, and not the other", (row, keep, smokes))
    check("In jail</b>" not in won[0], "and nothing at the top of the page still says that they are in")
    check("name='way'" not in s.get(IN)[2] and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Mags%'") == 1, "it is never offered again")
    print("The second time")
    out = caught(s)
    check(user("jail") == "30" and "class='sent'" not in out, "the sentence is the whole of it", user("jail"))
    page = s.get(IN)[2]
    check("name='way'" not in page, "and there is no scene")


def both_ways(s):
    print("Each way, by itself")
    for way in (0, 1):
        fresh()
        caught(s)
        out = s.get(IN, dict(form(s.get(IN)[2], "name='way'"), way=way))[2]
        smokes, keep = num("SELECT smokes FROM v4_inside WHERE userid = 2"), one("SELECT cell FROM v4_yard WHERE userid = 2") or ""
        check("You are out" in out and user("jail") == "0" and (smokes, keep.count("f_")) == ((0, 1), (3, 0))[way], ("a keepsake", "three smokes")[way], (smokes, keep))
        if way == 0:
            sql("UPDATE users SET jail = 30 WHERE userid = 2")
            name = re.search(r"class='did'><b class='sm'>(.*?)\.</b>", out).group(1)
            check(name in s.get(f"{IN}?t=cell")[2], "which is in the cell the next time", name)
    fresh()
    caught(s)
    bad = s.get(IN, dict(form(s.get(IN)[2], "name='way'"), way=7))[2]
    nokey = s.get(IN, {"do": "first", "way": 0, "verf": "x"})[2]
    check("You are out" not in bad + nokey and user("jail") == "2" and num("SELECT done FROM v4_first_arrest WHERE userid = 2") == 0, "a way that there is not, or a form from elsewhere, opens nothing")


def late(s):
    print("Too late, and too long")
    fresh()
    caught(s)
    old = form(s.get(IN)[2], "name='way'")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    check("name='way'" in s.get(IN)[2], "let out before they had read it, they can still finish the conversation")
    sql("UPDATE users SET jail = 45 WHERE userid = 2")
    out = s.get(IN, dict(old, way=0))[2]
    check(user("jail") == "45" and "You are out" not in out, "but it opens the door of the first cell only, not of a longer sentence since", user("jail"))
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    print("The first one never answered, and then a second")
    fresh()
    caught(s)
    old = form(s.get(IN)[2], "name='way'")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    caught(s)
    check(user("jail") == "30", "the second is the whole of it", user("jail"))
    sql("UPDATE users SET jail = 2 WHERE userid = 2")
    page = s.get(IN)[2]
    out = s.get(IN, dict(old, way=0))[2]
    check("name='way'" not in page and "You are out" not in out and user("jail") == "2", "and its last two minutes are not the first two: no scene, and no open door", user("jail"))
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    check("name='way'" in s.get(IN)[2], "but the conversation can still be had from outside")
    sql("UPDATE v4_first_arrest SET at = at - 90000 WHERE userid = 2")
    check("name='way'" not in s.get(IN)[2], "and a day later it is over")


def every_door():
    print("Every way into a cell")
    wrong = []
    for f in glob.glob(os.path.join(ROOT, "engine/**/*.php"), recursive=True) + glob.glob(os.path.join(ROOT, "*.php")):
        src = open(f, encoding="latin-1").read()
        name = os.path.relpath(f, ROOT)
        if re.search(r"bonus_apply\((?:[^;]*)'jail_time'", src) and name not in ("engine/mods/Arrest.php", "engine/Bonus.php"):
            wrong.append(name)
        hands = [m for m in re.findall(r"UPDATE `users` SET [^;]*`jail` = (?:\?|GREATEST)[^;]*", src) if "`user_level` = 0" not in m]      # one that asks for residents only is no sentence of a player's
        if hands and not re.search(r"arrest_(minutes|first)\(", src) and name not in ("engine/mods/Inside.php", "engine/mods/Yard.php", "engine/mods/Ability.php", "engine/mods/UnderworldHouse.php",      # these only shorten one
                "engine/mods/ResidentCrime.php"):      # and this one is for residents only: its statement asks for user_level 0
            wrong.append(name)
    check(not wrong, "every sentence that the game hands out is asked for in one place", sorted(set(wrong)))


def held(s, srv):
    print("What is open from a cell and from a bed")
    for change, name, page, title in (("jail = 40, hospital = 0", "cell", IN, "You are in jail"), ("jail = 0, hospital = 40, hospreason = 'x'", "ward", WARD, "You are in hospital")):
        sql(f"UPDATE users SET {change}, energy = maxenergy, level = 30 WHERE userid = 2")
        shut = s.get("/streets.php")[2]
        box = re.search(r"<section class='held-open'>.*?</section>", shut, re.S)
        links = re.findall(r"href='([^']+)'", box.group(0)) if box else []
        check(title in shut and f"href='{page[1:]}'" in shut and len(links) >= 6, f"{name}: a page that is shut says what is open", links)
        bad = [h for h in links if (lambda r: r[0] != 200 or title in words(r[2]) or "while you are in" in words(r[2]) or "Warning" in r[2])(s.get("/" + h))]
        check(not bad, f"{name}: and every one of them really is", bad)
    print("The first hour goes on")
    for change, name, page in (("jail = 40, hospital = 0", "cell", IN), ("jail = 0, hospital = 40", "ward", WARD)):
        fresh()
        sql(f"UPDATE users SET {change}, money = 0 WHERE userid = 2; INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'crimes', 3)")
        body = s.get(page)[2]
        card = re.search(r"<section class='guide-card'>.*?</section>", body, re.S).group(0)
        check("shops.php" in card and "attack" not in card.split("gd-out")[0] and "criminal.php" not in card and ("gym.php" in card) == (name == "cell") and "Collect $250" in card, f"{name}: the list keeps to what can be done there", words(card))
        elsewhere = s.get("/shops.php")[2]
        check(f"<a href='{page[1:]}'>Collect $250</a>" in elsewhere, f"{name}: the line at the top leads to the button")
        crowd = [Session(srv.base) for _ in range(6)]
        [c.login("player1", "playerpass1") for c in crowd]
        together([(c, page, form(c.get(page)[2], "Collect $250")) for c in crowd])
        check(user("money") == "250", f"{name}: six logins collect it at once, and it is paid once", user("money"))
        s.get(page)
        check("From here:" in s.get("/shops.php")[2], f"{name}: and the line says what is next from there")


def stays(s):
    print("A short stay and a long one")
    fresh()
    sql("INSERT INTO v4_first_arrest (userid, at, minutes, done) VALUES (2, 1, 2, 1); UPDATE users SET level = 20, jail = 60, jail_reason = 'x' WHERE userid = 2")
    page = s.get(IN)[2]
    check("class='waiting'" in page and "inside.php?t=people" not in page and "inside.php?t=wing" in page and "jail.php?who=all" in page, "a first sentence has one plain page, with the wing a link away")
    check(re.search(r"You have \d+ nerve to spend\. .*Dinner is on the table", words(page)), "which says what waits", words(page)[:300])
    page = s.get(f"{IN}?t=wing")[2]
    check("inside.php?t=people" in page and "Dinner is on the table" in page and "jail.php?who=all" in page, "the wing says it too, over its tabs")
    sql("UPDATE v4_inside SET sentences = 5 WHERE userid = 2")
    check("inside.php?t=people" in s.get(IN)[2], "whoever has been in before, for an hour, starts at the wing")
    sql("UPDATE users SET jail = 8 WHERE userid = 2")
    page = s.get(IN)[2]
    check("class='waiting'" in page and "inside.php?t=people" not in page, "eight minutes are a short stay for anybody")
    place = re.search(r"name='place' value='(\w+)'", page).group(1)
    out = s.get(f"{IN}?t=now", dict(form(page, "name='place'"), place=place))[2]
    check("name='way'" in out and "inside.php?t=people" not in out and one("SELECT scene FROM v4_yard WHERE userid = 2") != "", "and going somewhere from there stays on the plain page", words(out)[:300])
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def bedside(s, srv):
    print("The bed")
    fresh()
    sql("UPDATE users SET username = 'O<b>x</b>' WHERE userid = 3; DELETE FROM inventory WHERE inv_userid IN (2, 3);"
        "UPDATE users SET hospital = 200, hospreason = 'Attacked by <a href=\\'viewuser.php?u=3\\'>somebody</a>' WHERE userid = 2")
    for i, name, off in ((901, "Smelling Salts", 10), (902, "Morphine", 75)):
        e = 'a:4:{s:4:"stat";s:8:"hospital";s:3:"dir";s:3:"neg";s:8:"inc_type";s:6:"figure";s:10:"inc_amount";i:%d;}' % off
        sql("INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1_on, effect1, effect2_on, effect2, effect3_on, effect3, weapon, armor) "
            f"SELECT {i}, itmtype, '{name}', 'x', 100, 50, 1, 1, '{e}', 0, '', 0, '', 0, 0 FROM items WHERE itmid = 1")
    sql("INSERT INTO shopitems (sitemSHOP, sitemITEMID) SELECT shopID, 901 FROM shops WHERE shopLOCATION = 1 LIMIT 1")
    page = s.get(WARD)[2]
    bed = re.search(r"<section class='bedside'>.*?</section>", page, re.S).group(0)
    check("<b>200</b>" in bed and "viewuser.php?u=3" in bed and "O&lt;b&gt;x&lt;/b&gt;" in bed and "O<b>" not in page, "says how long, and who put them there, by a name that is only a name", bed)
    check("Nothing in your bag shortens it" in page and "Smelling Salts" in page, "and what a shop would send up when they carry nothing")
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (901, 2, 1), (901, 3, 1), (1, 2, 1)")
    mine, theirs, other = (one(f"SELECT inv_id FROM inventory WHERE inv_userid = {u} AND inv_itemid = {i}") for u, i in ((2, 901), (3, 901), (2, 1)))
    page = s.get(WARD)[2]
    check(f"name='use' value='{mine}'" in page and f"value='{other}'" not in page, "medicine that they carry has a button, and nothing else has", words(page)[:500])
    crowd = [Session(srv.base) for _ in range(8)]
    [c.login("player1", "playerpass1") for c in crowd]
    outs = together([(c, WARD, form(c.get(WARD)[2], "name='use'")) for c in crowd])
    check(user("hospital") == "190" and num("SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = 901") == 0 and sum("used successfully" in o for o in outs) == 1, "eight logins use the last one at once: one dose, ten minutes", (user("hospital"), sum("used successfully" in o for o in outs)))
    sql("INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (902, 2, 1)")
    for thing, what in ((theirs, "somebody else's"), (other, "something that is not medicine")):
        s.get(WARD, dict(form(s.get(WARD)[2], "name='use'"), use=thing))
        check(user("hospital") == "190" and num(f"SELECT inv_qty FROM inventory WHERE inv_id = {thing}") == 1, f"not {what}")
    print("Medicine that is a share of the stay")
    half = 'a:4:{s:4:"stat";s:8:"hospital";s:3:"dir";s:3:"neg";s:8:"inc_type";s:7:"percent";s:10:"inc_amount";i:50;}'
    sql(f"UPDATE items SET effect1 = '{half}' WHERE itmid = 901; UPDATE users SET hospital = 40 WHERE userid = 2; INSERT INTO inventory (inv_itemid, inv_userid, inv_qty) VALUES (901, 2, 1)")
    tray = re.findall(r"<li>.*?</li>", re.search(r"<section class='tray'>.*?</section>", s.get(WARD)[2], re.S).group(0), re.S)
    check("Salts" in tray[0] and "on your feet" not in tray[0] and "on your feet" in tray[1], "half of forty minutes does not promise to have them up; seventy-five does", [words(x) for x in tray])
    sql("DELETE FROM inventory WHERE inv_userid = 2 AND inv_itemid = 901; UPDATE users SET hospital = 190 WHERE userid = 2")
    last = form(s.get(WARD)[2], "name='use'")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    s.get(WARD, last)
    check(num("SELECT inv_qty FROM inventory WHERE inv_userid = 2 AND inv_itemid = 902") == 1, "and a dose is not wasted on somebody who is up already")
    sql("UPDATE users SET username = 'player2' WHERE userid = 3")


def main():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    every_door()
    with Server(int(os.environ.get("MCC_TEST_PORT", "8297"))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "a player logs in")
        first_time(srv, s)
        both_ways(s)
        late(s)
        held(s, srv)
        stays(s)
        bedside(s, srv)
    print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
