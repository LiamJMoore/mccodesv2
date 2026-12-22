#!/usr/bin/env python3
"""The Underground, the museum and the Case File, through the real pages.  python3 tests/v4/under.py  (needs a fresh game from tools/dev/setup.php)"""
import html
import itertools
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def token(sess, path):
    m = re.search(r"name='verf' value='([^']+)'", sess.get(path)[2])
    return m.group(1) if m else ""


def act(sess, path, **post):
    return sess.get(path, dict(post, verf=token(sess, path)))[2]


def title(body):
    m = re.search(r"data-outcome='(\w+)'.*?<h4>(.*?)</h4>", body, re.S)
    return m.groups() if m else ("", "")


def together(srv, path, post, n=6, who="player1", password="playerpass1"):
    """n logins of one player, each holding a good token, all sending at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login(who, password)
        ready.append((s, token(s, path)))
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get(path, dict(post, verf=t))[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def q(v):
    return "'" + json.dumps(v).replace("\\", "\\\\").replace("'", "\\'") + "'"


def way(danger="", find="none", what=0, long=False, miss="smell"):
    return {"look": 0, "long": long, "danger": danger, "find": find, "what": what, "miss": miss,
            "signs": {"sound": ["quiet", 0], "smell": ["old", 1], "draught": ["steady", 0]}}


def below(ways, uid=2, **row):
    """put a player on a trip we know the inside of"""
    r = dict(live=1, city=1, level=10, trouble="'gas'", step=50, depth=2, oil=8, knocks=0, heard=0, kit="''", bag=q({"money": 500, "relics": ["eye"]}), trail=q([["", 0, "none"], ["", 0, "scrap"]]))
    r.update(row)
    sql(f"INSERT IGNORE INTO v4_under (userid, day, ways, bag, trail) VALUES ({uid}, CURDATE(), '[]', '[]', '[]')")
    sql(f"UPDATE v4_under SET ways = {q(ways)}, " + ", ".join(f"`{k}` = {v}" for k, v in r.items()) + f" WHERE userid = {uid}")


def under(srv, s):
    sql("UPDATE users SET level = 10, money = 100000, energy = 100, maxenergy = 100, crystals = 100, hospital = 0, jail = 0, location = 1 WHERE userid IN (2, 3)")
    page = s.get("/under.php")[2]
    check("Go down" in page and "Gas mask" in page and "3 trips left" in page, "the grating offers tools and three trips")
    act(s, "/under.php", do="enter", take_mask=1, take_rope=1, take_gin=1)
    check(num("SELECT COALESCE(SUM(live), 0) FROM v4_under WHERE userid = 2") == 0 and num("SELECT money FROM users WHERE userid = 2") == 100000, "three tools do not fit in two pockets, and nothing is charged")
    s.get("/under.php", {"do": "enter"})
    check(num("SELECT COALESCE(SUM(live), 0) FROM v4_under WHERE userid = 2") == 0, "without the form's token nobody goes down")
    out = together(srv, "/under.php", {"do": "enter", "take_mask": 1, "can": 1})
    row = sql("SELECT live, trips, oil, kit, depth FROM v4_under WHERE userid = 2")[0]
    check(row == ["1", "1", "14", "mask", "0"] and num("SELECT money FROM users WHERE userid = 2") == 100000 - 7 * (60 + 70 + 110), "six logins go down at once: one trip, one price", row)
    ways = one("SELECT ways FROM v4_under WHERE userid = 2")
    a, b = s.get("/under.php")[2], s.get("/under.php")[2]
    strip = lambda p: re.sub(r"value='[0-9a-f]{32}'|<em>\d+%.*?</i>", "", p[p.index("class='ways"):p.index("class='bag'")])
    check(strip(a) == strip(b) and ways == one("SELECT ways FROM v4_under WHERE userid = 2"), "a refresh shows the same ways, and changes nothing")
    check("You cannot tell" in a and a.count("You cannot tell") == len(json.loads(ways)), "each way keeps one of its three signs back")
    check(not re.search(r"danger|\"find\"|data-find|scrap", a[a.index("class='ways"):a.index("Field guide")], re.I), "nothing in the page gives away what is behind a way")

    below([way("", "scrap", 700), way("drop"), way("water", "relic", "coin")], kit="'boots'")
    page = s.get("/under.php")[2]
    check("Camphor and velvet" not in page, "the missing sign is not in the page source")
    page = act(s, "/under.php", do="listen", step=50)
    check("Camphor and velvet" in page and one("SELECT CONCAT(oil, ' ', step, ' ', heard) FROM v4_under WHERE userid = 2") == "7 51 1", "listening burns 1 oil and gives the missing sign")
    act(s, "/under.php", do="listen", step=51)
    check(num("SELECT oil FROM v4_under WHERE userid = 2") == 7, "you cannot listen twice in one place")
    act(s, "/under.php", do="go", way=9, step=51)
    act(s, "/under.php", do="go", way=0, step=50)
    check(num("SELECT depth FROM v4_under WHERE userid = 2") == 2, "a way that is not there, or a step already taken, does nothing")
    sql("UPDATE users SET energy = 50 WHERE userid = 2")
    together(srv, "/under.php", {"do": "go", "way": 0, "step": 51})
    r = sql("SELECT depth, oil, step, bag FROM v4_under WHERE userid = 2")[0]
    check(r[:3] == ["3", "6", "52"] and json.loads(r[3])["money"] == 1200 and num("SELECT energy FROM users WHERE userid = 2") == 48, "six logins take the same step at once: one step, one find, energy once", r)

    below([way("water", "relic", "coin")], kit="'boots,rope'")
    page = act(s, "/under.php", do="go", way=0, step=50)
    r = sql("SELECT knocks, kit, bag FROM v4_under WHERE userid = 2")[0]
    check(r[0] == "0" and r[1] == "rope" and json.loads(r[2])["relics"] == ["eye", "coin"] and "Hollow coin" in page, "the right tool gets you past, is used up, and the find is yours", r)
    below([way("gas", "relic", "coin")])
    page = act(s, "/under.php", do="go", way=0, step=50)
    r = sql("SELECT knocks, bag, live FROM v4_under WHERE userid = 2")[0]
    check(title(page)[0] == "lose" and r[0] == "1" and json.loads(r[1])["relics"] == ["eye"] and r[2] == "1", "without it: a knock and no find", r)
    below([way()], oil=1)
    sql("UPDATE users SET energy = 1 WHERE userid = 2")
    act(s, "/under.php", do="go", way=0, step=50)
    check(num("SELECT depth FROM v4_under WHERE userid = 2") == 2 and num("SELECT oil FROM v4_under WHERE userid = 2") == 1, "too little energy: refused, and no oil burned")
    sql("UPDATE users SET energy = 100 WHERE userid = 2")
    below([way(long=True)], oil=1)
    act(s, "/under.php", do="go", way=0, step=50)
    check(num("SELECT depth FROM v4_under WHERE userid = 2") == 2, "a long way needs 2 oil")
    below([way("gas")], depth=5, knocks=1)
    money = num("SELECT money FROM users WHERE userid = 2")
    page = act(s, "/under.php", do="go", way=0, step=50)
    r = sql("SELECT live, lost, bag FROM v4_under WHERE userid = 2")[0]
    check(title(page) == ("lose", "Carried out") and r[0] == "0" and "500" not in r[2] and num("SELECT hospital FROM users WHERE userid = 2") > 0 and num("SELECT money FROM users WHERE userid = 2") == money, "the third knock: hospital, and the bag stays below", r)
    check("in hospital" in s.get("/under.php")[2] and "name='do' value='enter'" not in s.get("/under.php")[2], "from a hospital bed there is no going down")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")

    below([way()], depth=4, oil=2)
    sql("DELETE FROM v4_relics")
    out = together(srv, "/under.php", {"do": "leave", "step": 50})
    check(num("SELECT money FROM users WHERE userid = 2") == money + 500 and num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'eye'") == 1 and sum("You walk out with it" in o for o in out) == 1, "six logins walk out at once: the bag is paid once")
    check(num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'relics'") == 1 and num("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND wallet = 'money' AND delta = 500 AND page = 'under.php'") == 1, "it is counted and in the ledger")
    below([way()], depth=4, oil=1)
    page = act(s, "/under.php", do="leave", step=50)
    got = num("SELECT money FROM users WHERE userid = 2") - money - 500 + 1000 * (num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'eye'") - 1)
    check("Dropped in the dark" in page and got in (500, 1000) and num("SELECT knocks FROM v4_under WHERE userid = 2") == 1, "one oil short: one thing dropped, one knock", got)
    below([way()], depth=6, oil=0)
    page = act(s, "/under.php", do="leave", step=50)
    check(title(page)[1] == "Carried out", "three oil short: you do not make it")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    below([way()])
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    page = act(s, "/under.php", do="leave", step=50)
    check(num("SELECT live FROM v4_under WHERE userid = 2") == 1 and "Give up that trip" in page, "you cannot walk out into another city")
    act(s, "/under.php", do="abandon", step=50)
    check(num("SELECT live FROM v4_under WHERE userid = 2") == 0, "but you can let the trip go")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    sql("UPDATE v4_under SET trips = 3, day = CURDATE() WHERE userid = 2")
    page = act(s, "/under.php", do="enter")
    check(num("SELECT live FROM v4_under WHERE userid = 2") == 0 and "evening off" in page, "three trips a day and no more")
    sql("UPDATE v4_under SET day = CURDATE() - INTERVAL 1 DAY WHERE userid = 2")
    act(s, "/under.php", do="enter")
    check(sql("SELECT live, trips FROM v4_under WHERE userid = 2")[0] == ["1", "1"], "tomorrow the count starts again")


def museum(srv, s):
    sql("DELETE FROM v4_relics")
    sql("INSERT INTO v4_relics (userid, relic, qty, shown) VALUES (2,'token',1,1),(2,'punch',0,1),(2,'sign',0,1),(2,'lantern',0,1),(2,'watch',2,0),(2,'chip',1,0),(3,'croc',1,0),(3,'eye',1,0)")
    sql("UPDATE users SET money = 1000, crystals = 0 WHERE userid IN (2, 3)")
    page = s.get("/museum.php")[2]
    check(page.count("class='case'") == 8 and page.count("class='relic-pic'") == 40 and "4 of 5" in page, "eight cases, forty relics, four of five on display")
    s.get("/museum.php", {"do": "show", "relic": "watch"})
    check(num("SELECT shown FROM v4_relics WHERE userid = 2 AND relic = 'watch'") == 0, "without the form's token nothing is handed over")
    out = together(srv, "/museum.php", {"do": "show", "relic": "watch"})
    r = sql("SELECT money, crystals FROM users WHERE userid = 2")[0]
    check(r == ["41000", "10"] and num("SELECT COUNT(*) FROM v4_museum_sets") == 1 and num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'watch'") == 1, "six logins hand in the last piece at once: the set pays once and takes one relic", r)
    check(sum("Nobody has done that before" in o for o in out) == 1 and "First finished by <a href='viewuser.php?u=2'>player1</a>" in s.get("/museum.php")[2], "the wall says who was first")
    act(s, "/museum.php", do="gild", set="line")
    check(num("SELECT gilt FROM v4_museum_sets") == 0, "gilding a plaque needs the crystals")
    sql("UPDATE users SET crystals = 50 WHERE userid = 2")
    together(srv, "/museum.php", {"do": "gild", "set": "line"}, 4)
    check(num("SELECT gilt FROM v4_museum_sets") == 1 and num("SELECT crystals FROM users WHERE userid = 2") == 30, "and is paid for once")

    act(s, "/museum.php", do="sell", relic="chip")
    act(s, "/museum.php", do="sell", relic="nosuch")
    check(num("SELECT money FROM users WHERE userid = 2") == 41000 and num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'chip'") == 1, "your only one is not a spare, and the desk will not buy it")
    together(srv, "/museum.php", {"do": "sell", "relic": "watch"})
    check(num("SELECT money FROM users WHERE userid = 2") == 48500 and num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'watch'") == 0, "one spare sold from six logins at once is paid for once")
    sql("UPDATE v4_relics SET qty = 9 WHERE userid = 2 AND relic = 'token'")
    for _ in range(5):
        act(s, "/museum.php", do="sell", relic="token")
    check(num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'token'") == 6, "the desk buys four spares a day")

    t = "/museum.php?t=trade"
    p2 = Session(srv.base)
    p2.login("player2", "playerpass2")
    for bad in ({"to": "nobody at all", "want": "eye"}, {"to": "player1", "want": "eye"}, {"to": "player2", "want": "", "price": 0}, {"to": "player2", "want": "eye", "price": 5}, {"to": "player2", "want": "nosuch"}, {"to": "player2", "want": "chip"}):
        act(s, t, do="offer", relic="chip", **bad)
    act(s, t, do="offer", relic="cage", to="player2", want="eye")
    check(num("SELECT COUNT(*) FROM v4_museum_offers") == 0, "offers to nobody, to yourself, for nothing, for two things, or of what you do not have are refused")
    act(s, t, do="offer", relic="chip", to="player2", want="eye")
    o = num("SELECT id FROM v4_museum_offers")
    act(s, t, do="accept", offer=o)
    check(o and one("SELECT state FROM v4_museum_offers") == "open", "the one who made an offer cannot accept it")
    check("House chip" in p2.get("/museum.php?t=trade")[2] and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%House chip%'") == 1, "the other player is told, and sees it")
    together(srv, t, {"do": "accept", "offer": o}, 6, "player2", "playerpass2")
    held = {(u, r): int(n) for u, r, n in sql("SELECT userid, relic, qty FROM v4_relics WHERE relic IN ('chip', 'eye')")}
    check(held == {("2", "chip"): 0, ("2", "eye"): 1, ("3", "chip"): 1, ("3", "eye"): 0}, "accepted from six logins at once: one swap, both halves", held)
    act(p2, t, do="offer", relic="croc", to="player1", want="", price=5000)
    act(p2, t, do="offer", relic="croc", to="player1", want="eye")
    a, b = [int(x[0]) for x in sql("SELECT id FROM v4_museum_offers WHERE state = 'open' ORDER BY id")]
    m = num("SELECT SUM(money) FROM users WHERE userid IN (2, 3)")
    act(s, t, do="accept", offer=a)
    act(s, t, do="accept", offer=b)
    check(num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'croc'") == 1 and num("SELECT qty FROM v4_relics WHERE userid = 2 AND relic = 'eye'") == 1 and num("SELECT money FROM users WHERE userid = 3") == 6000
          and num("SELECT SUM(money) FROM users WHERE userid IN (2, 3)") == m, "one relic offered twice changes hands once, for the money")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    sql("INSERT INTO v4_museum_offers (sender, receiver, `give`, want, price, at) VALUES (3, 2, 'chip', '', 10, UNIX_TIMESTAMP()), (3, 2, 'chip', '', 0, UNIX_TIMESTAMP() - 400000)")
    c = num("SELECT MAX(id) FROM v4_museum_offers")
    act(s, t, do="accept", offer=c - 1)
    act(s, t, do="accept", offer=c)
    check(num("SELECT qty FROM v4_relics WHERE userid = 3 AND relic = 'chip'") == 1, "no money, or an offer gone stale: nothing moves")
    act(s, t, do="decline", offer=b)
    act(p2, t, do="withdraw", offer=c - 1)
    check(sql(f"SELECT state FROM v4_museum_offers WHERE id IN ({b}, {c - 1}) ORDER BY id") == [["declined"], ["withdrawn"]], "offers can be declined and withdrawn")


# ---- the rules of the Case File, written again from the words on the page rather than from the game's code
def holds(f, culprit, room, w):
    """is this clue true, if `culprit` did it and was really in `room`?"""
    where = [room if i == culprit else c for i, c in enumerate(w["claim"])]
    k = f["kind"]
    if k == "says":                                 # the innocent tell the truth, the guilty one lies
        inner = holds(f["what"], culprit, room, w)
        return (not inner) if f["by"] == culprit else inner
    if k in ("trait", "not"):
        return (w["traits"][f["trait"]][culprit] == f["value"]) == (k == "trait")
    if k == "taller":
        return w["height"][culprit] > w["height"][f["a"]]
    if k == "shorter":
        return w["height"][culprit] < w["height"][f["a"]]
    if k == "pair":
        return culprit not in (f["a"], f["b"])
    if k == "either":
        return culprit in (f["a"], f["b"])
    if k == "notthem":
        return culprit != f["b"]
    if k == "room":
        return where[culprit] == f["room"]
    if k == "count":
        return where.count(f["room"]) == f["n"]
    if k == "claimed":
        return where[f["b"]] == f["room"]
    raise ValueError(k)


def suspects(facts, w):
    return {c for c in range(5) for r in range(4) if r != w["claim"][c] and all(holds(f, c, r, w) for f in facts)}


def cases_logic():
    out = subprocess.run(["php", "tests/v4/under_cases.php", "2026-01-01", "400"], cwd=ROOT, capture_output=True, text=True).stdout
    cases = [json.loads(line) for line in out.splitlines()]
    check(len(cases) == 400 and all(c["again"] for c in cases), "400 days in a row make a case each, the same one every time")
    unique = single = par = path = steps = words = 0
    for c in cases:
        w, facts = c["world"], [k["fact"] for k in c["clues"]]
        unique += suspects(facts, w) == {c["culprit"]} and len(facts) == 8
        single += all(2 <= len(suspects([f], w)) <= 4 for f in facts)
        least = next(n for n in range(1, 9) if any(len(suspects(h, w)) == 1 for h in itertools.combinations(facts, n)))
        par += least == c["par"]
        path += len(c["path"]) == c["par"] and suspects([facts[i] for i in c["path"]], w) == {c["culprit"]}
        steps += c["solution"][-1]["left"] == c["people"][c["culprit"]]["last"] and all(s["out"] for s in c["solution"])
        texts = [k["text"] + k["title"] + k["about"] for k in c["clues"]] + [p["claim"] for p in c["people"]] + [s["why"] for s in c["solution"]]
        words += not any(re.search(r"[{}]|&#|&amp;|  ", t) for t in texts) and len({k["title"] for k in c["clues"]}) == 8 and len({p["last"] for p in c["people"]}) == 5
        # what the words say has to be the fact the logic uses
        for k in c["clues"]:
            f = k["fact"]
            n = c["people"]
            if f["kind"] in ("taller", "shorter"):
                words += 0 if f"{f['kind']} than {n[f['a']]['last']}." in k["text"] else -1000
            if f["kind"] == "pair":
                words += 0 if n[f["a"]]["last"] in k["text"] and n[f["b"]]["last"] in k["text"] else -1000
            if f["kind"] == "count":
                words += 0 if ["none", "one", "two", "three", "four", "five"][f["n"]] + " of your five" in k["text"] and c["rooms"][f["room"]][1] in k["text"] else -1000
    check(unique == 400, "every case has exactly one culprit, by trying them all", unique)
    check(single == 400, "no clue settles a case alone, and none is useless", single)
    check(par == 400 and path == 400, "par is the fewest clues that can prove it", (par, path))
    check(steps == 400, "every solution goes clue by clue to the culprit, and every step rules somebody out", steps)
    check(words == 400, "the wording matches the facts, with nothing left unfilled", words)
    who = [sum(c["culprit"] == i for c in cases) for i in range(5)]
    check(min(who) > 45, "the culprit stands in every place in the line about as often", who)
    check(len({c["title"] for c in cases[:30]}) == 30, "no crime comes round twice in a month")


def cases(srv, s):
    sql("UPDATE users SET level = 10, money = 100000, energy = 100, maxenergy = 100, exp = 0, hospital = 0, jail = 0, crystals = 0 WHERE userid IN (2, 3, 4)")
    page = s.get("/cases.php")[2]
    day = one("SELECT CURDATE()")
    raw = one("SELECT HEX(data) FROM v4_cases WHERE day = CURDATE()")
    case = json.loads(bytes.fromhex(raw).decode())
    text = lambda p: html.unescape(p)

    def leaks(p, seen=()):
        p = text(p[p.index("class='board'"):p.index("class='after'")])
        return [c["title"] for i, c in enumerate(case["clues"]) if i not in seen and c["text"] in p] + re.findall(r"culprit|guilty'|\"fact\"|data-answer", p)
    check(leaks(page) == [] and page.count("class='card suspect'") == 5 and page.count("clue shut") == 8, "the board shows five suspects and eight face-down clues, and gives nothing away", leaks(page))
    p2 = Session(srv.base)
    p2.login("player2", "playerpass2")
    cut = lambda p: re.sub(r"value='[0-9a-f]{32}'", "", p[p.index("class='board'"):p.index("class='after'")])
    check(cut(p2.get("/cases.php")[2]) == cut(page), "everybody gets the same case")
    s.get("/cases.php", {"do": "pay", "clue": 0, "day": day})
    act(s, "/cases.php", do="pay", clue=8, day=day)
    act(s, "/cases.php", do="pay", clue=0, day="2020-01-01")
    check(num("SELECT money FROM users WHERE userid = 2") == 100000, "no token, no such clue, or an old case: nothing is charged")
    path = case["path"]
    out = together(srv, "/cases.php", {"do": "pay", "clue": path[0], "day": day})
    check(num("SELECT money FROM users WHERE userid = 2") == 100000 - 280 and num("SELECT used FROM v4_case_files WHERE userid = 2") == 1, "six logins buy one clue at once: paid for once")
    page = s.get("/cases.php")[2]
    check(case["clues"][path[0]]["text"] in text(page) and leaks(page, (path[0],)) == [], "that clue is on the board, and no other")
    act(s, "/cases.php", do="walk", clue=path[1], day=day)
    check(num("SELECT energy FROM users WHERE userid = 2") == 98, "a clue fetched on foot costs energy instead")
    sql("UPDATE users SET hospital = 5 WHERE userid = 2")
    rest = [i for i in range(8) if i not in path][0]
    act(s, "/cases.php", do="walk", clue=rest, day=day)
    check(num("SELECT used FROM v4_case_files WHERE userid = 2") == 2, "there is no legwork from a hospital bed")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    for i in path[2:]:
        act(s, "/cases.php", do="walk", clue=i, day=day)
    act(s, "/cases.php", do="accuse", day=day)
    act(s, "/cases.php", do="accuse", day=day, suspect=7)
    check(num("SELECT status FROM v4_case_files WHERE userid = 2") == 0, "an accusation has to name one of the five")
    money = num("SELECT money FROM users WHERE userid = 2")
    sql(f"INSERT INTO v4_case_streaks (userid, last, streak, best, closed) VALUES (2, '{day}' - INTERVAL 1 DAY, 6, 6, 6)")
    out = together(srv, "/cases.php", {"do": "accuse", "suspect": case["culprit"], "day": day})
    r = sql("SELECT status, used, paid FROM v4_case_files WHERE userid = 2")[0]
    check(r == ["1", str(case["par"]), "7000"] and num("SELECT money FROM users WHERE userid = 2") == money + 7000 and sum("Case closed" in o for o in out) == 1, "proved at par from six logins at once: paid in full, once", r)
    check(num("SELECT crystals FROM users WHERE userid = 2") == 4 and num("SELECT streak FROM v4_case_streaks WHERE userid = 2") == 7 and num("SELECT ROUND(exp) FROM users WHERE userid = 2") == 59
          and num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'cases'") == 1, "the seventh day running pays crystals; it is counted, with a little experience")
    page = s.get("/cases.php")[2]
    check("Guilty" in page and "class='steps'" in page and case["people"][case["culprit"]]["last"] in page and "(you)" in page, "now the answer is explained, and the name is on the board")
    act(s, "/cases.php", do="pay", clue=rest, day=day)
    check(num("SELECT used FROM v4_case_files WHERE userid = 2") == case["par"], "a closed case sells no more clues")

    act(p2, "/cases.php", do="accuse", suspect=case["culprit"], day=day)
    check(sql("SELECT status, paid FROM v4_case_files WHERE userid = 3")[0] == ["2", "1400"], "right with nothing to show for it is a hunch, and pays like one")
    p3 = Session(srv.base)
    p3.login("player3", "playerpass3")
    wrong = (case["culprit"] + 1) % 5
    page = act(p3, "/cases.php", do="accuse", suspect=wrong, day=day)
    act(p3, "/cases.php", do="accuse", suspect=case["culprit"], day=day)
    check(sql("SELECT status, paid, accused FROM v4_case_files WHERE userid = 4")[0] == ["3", "0", str(wrong)] and title(page)[0] == "lose", "the wrong one pays nothing, and there is no second go")
    board = page[page.index("Sharpest today"):page.index("Yesterday")]
    check("player1" in board and "player2" not in board, "only a proof gets on the board")
    old = json.loads(bytes.fromhex(one("SELECT HEX(data) FROM v4_cases WHERE day = CURDATE() - INTERVAL 1 DAY")).decode())
    tail = text(page[page.index("Yesterday"):])
    check(old["title"] in tail and old["people"][old["culprit"]]["first"] in tail and old["clues"][old["path"][0]]["text"] in tail, "yesterday's case is there with its solution")


def odds():
    # 5,000 trips: with 700 the figure for level 5 wandered by a tenth, and one run in twenty fell under the floor of 500
    out = subprocess.run(["php", "tests/v4/under_odds.php", "5000"], cwd=ROOT, capture_output=True, text=True).stdout
    rows = [dict(zip(p[::2], map(float, p[1::2]))) for p in (x.split() for x in out.splitlines())]
    each = [r["cash"] / r["level"] for r in rows if r["level"] >= 5]
    check(len(rows) == 8 and all(500 < e < 1400 for e in each), "three sensible trips make about $1,000 a day for each level, and less below twenty", out)
    check(all(1.8 < r["relics"] < 3.4 and 0.02 < r["lost"] < 0.25 for r in rows), "and two or three relics, losing the bag now and then", out)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18760))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'cases_1', 1 FROM users")       # the first one's medal pays too: had already, so the sums below are the page's own
        under(srv, s)
        museum(srv, s)
        cases(srv, s)
    cases_logic()
    odds()
    print("\nThe Underground, the museum and the Case File work." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
