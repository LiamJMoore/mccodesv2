#!/usr/bin/env python3
"""LMCodes: visitors who are people you dealt with, and residents who rent a player's house: the rules with the clock and the dice in our own hands
(up_neigh_engine.php), then the pages, and what happens when everybody presses at once."""
import gzip
import html
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
WHO = {"p1": ("player1", "playerpass1"), "p2": ("player2", "playerpass2"), "p3": ("player3", "playerpass3"), "admin": ("admin", "adminpass1")}
D, V = "/deeds.php", "/dossier.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def together(base, jobs):
    """each job is its own browser, so that nothing but the database decides who was first"""
    ready = []
    for who, path, post in jobs:
        s = Session(base)
        s.login(*WHO[who])
        ready.append((s, path, dict(post, verf=token(s, path))))
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, path, post):
        gate.wait()
        out[i] = s.get(path, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def house(uid, will=450, rent=1680, asks=()):
    """a house on the board, and these residents asking: (resident, habit, rent, days)"""
    sql(f"INSERT INTO v4_deeds (owner, will, at, rent, days, listed) VALUES ({uid}, {will}, UNIX_TIMESTAMP(), {rent}, 7, 1)")
    deed = num(f"SELECT MAX(id) FROM v4_deeds WHERE owner = {uid}")
    text = json.dumps([dict(r=r, h=h, p=p, d=d, b=0) for r, h, p, d in asks]) if asks else ""
    sql(f"INSERT INTO v4_lodgings (deed, owner, since, asked, asks) VALUES ({deed}, {uid}, UNIX_TIMESTAMP() - 40000, UNIX_TIMESTAMP() - 3600, '{text}')")
    return deed


def clean():
    for t in ("v4_lodgings", "v4_deeds", "v4_mortgages", "v3_spouses", "v4_callers", "v4_resident_bonds"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET level = 20, money = 1000000, bankmoney = 0, maxwill = 100, will = 100, jail = 0, hospital = 0, energy = 100, maxenergy = 100, brave = 60, maxbrave = 60, lastip_signup = CONCAT('81.2.70.', userid) WHERE userid IN (1, 2, 3, 4)")


r = subprocess.run(["php", "tests/v4/up_neigh_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 else max(1, r.stdout.count("FAIL"))

sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
with Server(int(os.environ.get("MCC_TEST_PORT", 8194))) as srv:
    s = {k: Session(srv.base) for k in WHO}
    for k in WHO:
        s[k].login(*WHO[k])
    folk = [(int(a), b) for a, b in sql("SELECT r.userid, u.username FROM v4_residents AS r INNER JOIN users AS u USING (userid) WHERE r.state = 1 ORDER BY r.userid LIMIT 6")]
    rid = [f[0] for f in folk]
    check(len(rid) == 6, "there are residents to ask", folk)

    # ---------------------------------------------------------------------------------------- at the door
    clean()
    sql(f"INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, who) VALUES (2, 'con_gant', 700001, 'Mr Septimus Gant', 'Mr Gant', 1, UNIX_TIMESTAMP() - 90000, UNIX_TIMESTAMP() - 60, 'con:gant:proud:')")
    page = s["p1"].get(V)[2]
    box = page[page.find("lv-caller"):page.find("</section>", page.find("lv-caller"))]
    check("con-face" in box and "I bury people" in box and "they know" in box, "whoever was conned is at the door, with their own face, and knows it", box[:500])
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_living'")      # tests/run.py holds the city off for the others
    check("con-face" in s["p1"].get("/index.php")[2], "and is announced at home")
    sql("UPDATE settings SET conf_value = 'off' WHERE conf_name = 'engine_living'")
    cid = num("SELECT id FROM v4_callers")
    s["p1"].form(V, {"do": "answer", "id": cid, "pick": 1}, token_from=V)
    past = s["p1"].get(V + "?v=people")[2]
    check("con-face" in past and "Mr Septimus Gant" in past and "Tell the family why he is late" in past, "and is kept among the people you met")

    name = html.escape(folk[0][1].replace(" (resident)", ""))
    sql(f"INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, who) VALUES (2, 'res_rent', {rid[0]}, '{folk[0][1].replace(' (resident)', '').replace(chr(39), chr(39) * 2)}', 'x', 1, UNIX_TIMESTAMP() - 90000, UNIX_TIMESTAMP() - 60, 'res:{rid[0]}')")
    page = s["p1"].get(V)[2]
    box = page[page.find("lv-caller"):page.find("</section>", page.find("lv-caller"))]
    check(f"viewuser.php?u={rid[0]}" in box and ">Resident</a>" in box and name in box, "a resident at the door is marked as one", box[:500])
    cid, had = num("SELECT id FROM v4_callers WHERE state = 'waiting'"), money(2)
    price = 3 * (140 + 60 * 20)
    together(srv.base, [("p1", V, {"do": "answer", "id": cid, "pick": 0})] * 4)
    bond = num(f"SELECT standing FROM v4_resident_bonds WHERE resident = {rid[0]} AND userid = 2")
    check(0 < had - money(2) <= price and bond == 5, "an answer from four windows is one answer: paid once, and thought well of once", (had - money(2), bond))
    check("Has been round to see you" in s["p1"].get(f"/viewuser.php?u={rid[0]}")[2], "and their own page remembers it")

    sql("DELETE FROM v4_callers")
    sql("INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, state, choice, worked, done_at) VALUES (2, 'landlady', 4242, 'Ada Fenn', 'player3', 1, 1, 1, 'done', 2, 1, UNIX_TIMESTAMP() - 900000)")
    one = num("SELECT id FROM v4_callers")
    sql(f"INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, came_from) VALUES (2, 'landlady2', 4242, 'Ada Fenn', 'player3', 1, UNIX_TIMESTAMP() - 90000, UNIX_TIMESTAMP() - 60, {one})")
    page = s["p1"].get(V)[2]
    check("You told Ada Fenn once that you owed nobody anything." in page and "Ada Fenn, again" in page, "somebody who comes twice says what you said the first time")

    # ---------------------------------------------------------------------------------------- residents in a house
    clean()
    deed = house(2, asks=[(rid[0], "jars", 460, 12), (rid[1], "pigeons", 570, 9), (rid[2], "drums", 730, 6)])
    page = s["p1"].get(D)[2]
    check(all(html.escape(f[1], quote=False) in page or html.escape(f[1]) in page for f in folk[:3]) and page.count("(resident)") >= 3 and "Never late" in page and "might go without paying" in page, "the owner sees who has asked, that they are residents, what they pay and how often they are late")
    check("(resident)" not in s["p2"].get(D + "?at=board")[2] and "player1" in s["p2"].get(D + "?at=board")[2], "and nobody else does")
    check(s["p1"].get(D, {"do": "lodge", "deed": deed, "who": rid[0], "rent": 460, "verf": "no"})[0] == 200 and num("SELECT COUNT(*) FROM v4_lodgings WHERE resident IS NOT NULL") == 0, "a forged form lets nothing")
    had = money(2)
    together(srv.base, [("p1", D, {"do": "lodge", "deed": deed, "who": rid[i % 3], "rent": [460, 570, 730][i % 3]}) for i in range(6)])
    rent = num("SELECT rent FROM v4_lodgings WHERE resident IS NOT NULL")
    check(num("SELECT COUNT(*) FROM v4_lodgings WHERE resident IS NOT NULL") == 1 and money(2) - had == rent - rent // 10, "six answers at once are one lodger and one day's rent", (rent, money(2) - had))

    clean()
    a, b = house(2, asks=[(rid[0], "jars", 460, 12)]), house(3, asks=[(rid[0], "jars", 460, 12)])
    together(srv.base, [("p1", D, {"do": "lodge", "deed": a, "who": rid[0], "rent": 460}), ("p2", D, {"do": "lodge", "deed": b, "who": rid[0], "rent": 460})] * 2)
    check(num(f"SELECT COUNT(*) FROM v4_lodgings WHERE resident = {rid[0]}") == 1 and money(2) + money(3) == 2000000 + 414, "two owners who want the same resident do not both get them", (money(2), money(3)))
    lost = "p2" if num("SELECT owner FROM v4_lodgings WHERE resident IS NOT NULL") == 2 else "p1"
    page = s[lost].get(D)[2]
    check("have asked" not in page and "has asked" not in page, "and whoever lost them is not shown them any more")

    clean()
    deed = house(2, asks=[(rid[0], "jars", 460, 12)])
    together(srv.base, [("p1", D, {"do": "lodge", "deed": deed, "who": rid[0], "rent": 460}), ("p2", D, {"do": "rent", "deed": deed, "will": 450, "rent": 1680, "days": 7})] * 2)
    check(num("SELECT COALESCE(tenant, 0) FROM v4_deeds") == 3 and num("SELECT COUNT(*) FROM v4_lodgings WHERE resident IS NOT NULL") == 0, "a player and a resident at the same door: the player lives there, and nobody else")

    clean()
    deed = house(2, asks=[(rid[0], "pigeons", 460, 12)])
    s["p1"].form(D, {"do": "lodge", "deed": deed, "who": rid[0], "rent": 460}, token_from=D)
    sql(f"UPDATE v4_lodgings SET matter = 'boiler', matter_at = UNIX_TIMESTAMP(), matters = 'boiler ' WHERE deed = {deed}")
    page = s["p1"].get(D)[2]
    check("The boiler" in page and "does an impression of it" in page and "Still on the board for players" in page, "what has come up is there to be answered")
    had, ends = money(2), num("SELECT ends FROM v4_lodgings")
    together(srv.base, [("p1", D, {"do": "settle", "deed": deed, "matter": "boiler", "pick": 0})] * 4)
    check(had - money(2) == 920 and num("SELECT ends FROM v4_lodgings") - ends == 3 * 86400, "four windows send for one plumber", (had - money(2),))

    sql("UPDATE v4_lodgings SET paid = UNIX_TIMESTAMP() - 10, matters = 'a b ', calm = 1")
    had = money(2)
    code = "chdir('" + ROOT + "');" + re.sub(r"^<\?php|declare\(strict_types=1\);|chdir\(dirname\(__DIR__, 2\)\);", "", open(os.path.join(ROOT, "tests/v4/up_neigh_engine.php"), encoding="latin-1").read().split("$_SERVER")[0], flags=re.M) + "$ir = null; lodgers_tick();"
    jobs = [subprocess.Popen(["php", "-r", re.sub(r"/\*\*.*?\*/", "", code, flags=re.S)], cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True) for _ in range(4)]
    said = [j.communicate()[0] for j in jobs]
    check(money(2) - had == 414 and not any(x.strip() for x in said), "the hour struck four times at once is one day's rent", (money(2) - had, said))

    # ---------------------------------------------------------------------------------------- what it weighs
    sql("UPDATE v4_lodgings SET owner = 1; UPDATE v4_deeds SET owner = 1")
    house(1, asks=[(rid[1], "jars", 460, 12), (rid[2], "pigeons", 500, 9), (rid[3], "drums", 600, 6)])
    house(1, 320, 660, asks=[(rid[4], "jars", 160, 12), (rid[5], "pigeons", 200, 9)])
    sql("INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, state, choice, worked, done_at) VALUES (1, 'landlady', 4242, 'Ada Fenn', 'player3', 1, 1, 1, 'done', 2, 1, UNIX_TIMESTAMP() - 900000)")
    sql("INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due, came_from) SELECT 1, 'landlady2', 4242, 'Ada Fenn', 'player3', 1, UNIX_TIMESTAMP() - 90000, UNIX_TIMESTAMP() - 60, id FROM v4_callers WHERE userid = 1")
    for u in (D, V, V + "?v=people"):
        page = s["admin"].get(u)[2]
        q = int((re.search(r"(\d+) queries", page) or [0, 99])[1])
        weight = len(gzip.compress(page.encode("latin-1")))
        check(q <= 24 and weight <= 24000, f"{u} is drawn in two dozen queries or fewer, and weighs little", (q, weight))
        check(not re.search(r"\{[a-z]+\}|Warning|Notice:|Fatal", re.sub(r"<(script|style)\b.*?</\1>", "", page, flags=re.S)), f"{u} leaves no gap in the words")
    clean()

r = subprocess.run(["php", "tools/dev/income.php"], cwd=ROOT, capture_output=True, text=True)
check(r.returncode == 0 and "Letting to residents" in r.stdout, "everything at once still comes to no more than it should", r.stdout[-200:])

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
