#!/usr/bin/env python3
"""The hunter's trade: thousands of cases worked out by a solver of this file's own, then a contract played over HTTP and checked against the database."""
import json
import os
import re
import subprocess
import sys
import threading
import time
from collections import Counter

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
EACH = int(os.environ.get('EACH', 200))                    # cases of each kind for each number of cities; there are ten of those
CITIES = [("Harrow Cross", 1), ("Saltgate", 3), ("Vesper", 8), ("Cinderford", 14), ("Highmere", 22), ("Port Meridian", 35), ("Skerrin", 28), ("Saint Orrin", 42),
          ("Slagworth", 50), ("Aldervane", 58), ("Carrow", 67), ("Halcyon Sound", 76), ("Quillon", 86), ("Zero Halt", 97)]
RING = ["docks", "market", "downtown", "strip", "back", "yard"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def lines(*args):
    p = subprocess.run(["php", os.path.join(ROOT, "tests/v4/hunter_cases.php"), *map(str, args)], capture_output=True, text=True)
    if p.returncode or "Warning" in p.stdout[:400]:
        raise RuntimeError((p.stdout + p.stderr)[-600:])
    return [json.loads(x) for x in p.stdout.splitlines()]


# ---- the solver. It has the rules from the page, and nothing from engine/mods/HunterCase.php

def train_ok(c, t, like):
    k, v = c["k"], c.get("v")
    if k == "half":
        return train_ok(c["a"], t, like) ^ train_ok(c["b"], t, like)
    city = like[str(t["to"])] or {}
    if k in ("after", "rain"):
        return t["dep"] > c["t"]
    if k == "plat":
        return (t["plat"] not in v) if c.get("not") else (t["plat"] in v)
    return {"before": lambda: t["dep"] < c["t"], "digit": lambda: str(t["no"])[-1] == str(v), "head": lambda: str(t["no"])[0] == str(v),
            "dir": lambda: v in (city["ns"], city["ew"]), "water": lambda: city["water"] == v, "sort": lambda: city["sort"] == v, "exch": lambda: city["exch"] == v,
            "kind": lambda: t["kind"] == v, "short": lambda: t["mins"] < v, "long": lambda: t["mins"] > v, "arrby": lambda: t["arr"] < c["t"], "arrat": lambda: t["arr"] > c["t"],
            "not": lambda: t["to"] != v, "two": lambda: t["to"] in v}[k]()


def ring(a, b):
    d = (RING.index(a) - RING.index(b)) % 6
    return min(d, 6 - d)


def den_ok(c, pair, traits):
    k, v = c["k"], c.get("v")
    if k == "half":
        return den_ok(c["a"], pair, traits) ^ den_ok(c["b"], pair, traits)
    if k == "near":
        return v in pair
    if k == "tram":
        return ring(*pair) == v
    here = pair[0] if c["part"] == "day" else pair[1]
    return {"yes": lambda: here in traits[v], "no": lambda: here not in traits[v], "notin": lambda: here != v, "two": lambda: here in v, "friend": lambda: ring(here, v) < 2}[k]()


def solve(h):
    """work a case out. Returns what is wrong with it, and how many leads it took, reading them in the order they are listed"""
    wrong, took = [], []
    looks = [x["look"] for s in h["stops"][1:] for x in s["leg"] if x.get("fact") == "look"]
    for i, s in enumerate(h["stops"]):
        if i == 0:
            continue
        before = h["stops"][i - 1]
        leg = [x["c"] for x in s["leg"] if "c" in x]
        left = [t for t in s["board"] if all(train_ok(c, t, s["like"]) for c in leg)]
        if {t["to"] for t in left} != {s["city"]} or s["no"] not in [t["no"] for t in left] or before["dep"] not in [t["dep"] for t in left]:
            wrong.append(f"leg {i}: {[(t['no'], t['to']) for t in left]}")
        some = len({t["to"] for t in s["board"]}) > 2
        if some and any({t["to"] for t in s["board"] if train_ok(c, t, s["like"])} == {s["city"]} for c in leg):
            wrong.append(f"leg {i}: one lead gives it away")
        for n in range(1, len(leg) + 1):
            if len({t["to"] for t in s["board"] if all(train_ok(c, t, s["like"]) for c in leg[:n])}) == 1:
                took.append(n)
                break
        pairs = [(d, n) for d in RING for n in h["nights"] if d != n]
        den = [x["c"] for x in s["den"] if "c" in x]
        if [p for p in pairs if all(den_ok(c, p, h["traits"]) for c in den)] != [(s["day"], s["night"])]:
            wrong.append(f"den {i}")
        # the journey itself: a real train, onward, never back, and nobody leaves before they arrive
        if s["city"] in [x["city"] for x in h["stops"][:i]] or s["city"] not in h["cities"] or before["dep"] < before["arr"] or s["arr"] <= before["dep"]:
            wrong.append(f"journey {i}")
        # a witness with a bad clock: put right, what is on the card is what the lead says
        for x in s["leg"]:
            m = re.search(r"(\d+) minutes (fast|slow)", x["note"])
            seen = re.findall(r"\b(\d\d):(\d\d)\b", x["text"])
            if m and len(seen) == 1 and x["c"].get("t"):
                mins = int(seen[0][0]) * 60 + int(seen[0][1]) + (-1 if m.group(2) == "fast" else 1) * int(m.group(1))
                if mins % 1440 != x["c"]["t"] // 60 % 1440:
                    wrong.append(f"clock: {x['text']} / {x['note']} / {x['c']}")
    who, file = h["room"]["who"], h["who"]["look"]
    if [i for i, p in enumerate(h["room"]["people"]) if all(p[k] == file[k] for k in ("tall", "hand", "mark")) and all(p[x["attr"]] in x["v"] for x in looks)] != [who]:
        wrong.append("room")
    facts = Counter(x["fact"] for x in h["stops"][1]["leg"] + h["stops"][1]["den"] if "fact" in x)
    if facts != Counter(look=2, why=1, friend=1) or [x[0] for x in h["lines"]].count(h["who"]["why"]) != 1 or h["friends"].count(h["friend"]) != 1:
        wrong.append("person")
    if h["until"] < h["stops"][-1]["arr"] + 2 * 3600:
        wrong.append("time")
    words = json.dumps([h["who"], h["stops"], h["lines"], h["room"]])
    said = " ".join(x["title"] + x["text"] + x["note"] for s in h["stops"][1:] for x in s["leg"] + s["den"])
    if re.search(r"[{}]", said) or "  " in said:
        wrong.append("words: " + re.search(r".{0,40}([{}]|  ).{0,40}", said).group(0))
    return wrong, took, words


def cases():
    bad, took, slow, seen, n, again = [], [], 0, Counter(), 0, True
    for h in lines("cases", EACH):
        wrong, t, words = solve(h)
        n += 1
        bad += [(h["kind"], h["n"], w) for w in wrong]
        took += t
        slow = max(slow, h["ms"])
        again = again and h["again"]
        seen[(h["who"]["first"], h["who"]["last"], h["who"]["crime"][0], h["stops"][1]["no"], h["stops"][1]["day"], h["stops"][1]["night"])] += 1
    check(n == EACH * 10 and not bad, f"{n} cases made, and every one worked out from its own leads alone, to one answer", bad[:4])
    check(max(seen.values()) == 1, "no two of them the same person, story and answer", seen.most_common(2))
    check(again and slow < 400, f"the same seed makes the same case, and none took long (worst {slow:.0f} ms)")
    print(f"      a journey took {sum(took) / len(took):.1f} leads on average to settle, read in the order they lie")
    check(sum(took) / len(took) > 1.7, "one lead is seldom enough")
    c = lines("career", 400)
    near = [(i, j) for i in range(len(c)) for j in range(max(0, i - 12), i) if c[i]["crime"] == c[j]["crime"] or c[i]["name"] == c[j]["name"]]
    same = sum(1 for i in range(1, len(c)) for t in c[i]["text"] if any(t in c[j]["text"] for j in range(max(0, i - 3), i)))
    total = sum(len(x["text"]) for x in c)
    check(not near, "400 contracts in a row for one hunter: no name or crime comes back within a dozen", near[:3])
    check(same / total < 0.01, f"and of {total} leads, {same} were word for word one from the three before", same)
    s = lines("sums")[0]
    check(all(r["share"] <= 0.1 for r in s["rows"].values()), "the best there is to make is under a tenth of an active player's day", s["rows"])
    print("      best and usual a day: " + ", ".join(f"level {k} ${r['best']:,} / ${r['usual']:,}" for k, r in s["rows"].items()))
    check(0.3 < s["held"]["foot"]["legend"] < s["held"]["foot"]["evening"] < 0.75, "running somebody down is worse than knowing what to say (95%)", s["held"])


# ---- over HTTP

def one(query):
    r = sql(query)
    return r[0][0] if r else None


def me(what, uid=2):
    return int(float(one(f"SELECT {what} FROM users WHERE userid = {uid}")))


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def token_of(body, do):
    """the anti-forgery token of the form that does this, or of any form if there is none"""
    forms = re.findall(r"<form\b.*?</form>", body, re.S)
    for f in [f for f in forms if f"name='do' value='{do}'" in f] + forms:
        m = re.search(r"name='verf' value='([^']+)'", f)
        if m:
            return m.group(1)
    return ""


def act(s, page="/hunter.php", token_from=None, then=(), **post):
    """press something. `then` is what changes in the database between the page being read and the button being pressed"""
    _, _, body = s.get(token_from or page)
    for q in then:
        sql(q)
    code, _, body = s.get(page, dict(post, verf=token_of(body, post.get("do"))))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, logins, look, page="/hunter.php", user="player1", **post):
    ready, out = [], []
    for _ in range(logins):
        s = Session(srv.base)
        s.login(user, "playerpass" + user[-1])
        ready.append((s, token_of(s.get(look)[2], post.get("do"))))
    gate = threading.Barrier(logins)

    def go(s, token):
        gate.wait()
        out.append(said(s.get(page, dict(post, verf=token))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def hunt(uid=2):
    r = sql(f"SELECT id, TO_BASE64(data), TO_BASE64(play), pay, state FROM v4_hunts WHERE userid = {uid} ORDER BY id DESC LIMIT 1")
    import base64
    un = lambda x: json.loads(base64.b64decode(x.replace("\\n", "")))  # noqa: E731
    return {"id": int(r[0][0]), "data": un(r[0][1]), "play": un(r[0][2]), "pay": int(r[0][3]), "state": r[0][4]}


def play(h, **kw):
    """put a contract at a moment"""
    p = dict(h["play"], **kw)
    sql(f"UPDATE v4_hunts SET play = '{json.dumps(p)}' WHERE id = {h['id']}".replace("\\", "\\\\"))


def part():
    return "day" if 6 <= time.gmtime().tm_hour < 18 else "night"


def fresh(uid=2, **kw):
    sql(f"UPDATE users SET level = 20, exp = 0, money = 100000, energy = 24, maxenergy = 24, hp = 200, maxhp = 200, jail = 0, hospital = 0, location = 1 WHERE userid = {uid}")
    sql(f"UPDATE v4_hunts SET state = 'drop' WHERE userid = {uid} AND state = 'on'")
    sql(f"UPDATE v4_hunters SET today = 0, partner = 'otti', works = '', tips = 0, standing = 50 WHERE userid = {uid}")
    sql(f"DELETE FROM v4_heat WHERE userid = {uid}")
    for k, v in kw.items():
        sql(f"UPDATE users SET {k} = {v} WHERE userid = {uid}")


def folder(srv, s):
    sql("UPDATE users SET level = 7, money = 100000, location = 1 WHERE userid = 2")
    check("That is level 8" in s.get("/hunter.php")[2], "the door is shut below level 8")
    fresh()
    sql("DELETE FROM cities")
    sql("INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES (1, 'Harrow Cross', '', 1), (2, 'Saltgate', '', 1)")
    out, body = act(s, do="take", slot=0, n=0, then=["DELETE FROM v4_hunters WHERE userid = 2"])
    check("Nobody can run far" in out and "Take it" not in body, "in a world of two cities there is nobody to look for, and nothing breaks", out)
    sql("DELETE FROM v4_hunters")
    sql("DELETE FROM cities")
    sql("INSERT INTO cities (cityid, cityname, citydesc, cityminlevel) VALUES " + ", ".join(f"({i + 1}, '{n}', '', {lv})" for i, (n, lv) in enumerate(CITIES)))
    _, _, body = s.get("/hunter.php")
    check(body.count("<li class='folder") == 2, "two folders on the desk at level 20, with four cities")
    names = re.findall(r"<li class='folder.*?<h5>(.*?)<", body, re.S)
    check(names == re.findall(r"<li class='folder.*?<h5>(.*?)<", s.get("/hunter.php")[2], re.S), "and the same two when the page is loaded again", names)
    out = at_once(srv, 6, "/hunter.php", do="take", slot=1, n=0)
    check(one("SELECT COUNT(*) FROM v4_hunts WHERE userid = 2 AND state = 'on'") == "1" and one("SELECT today FROM v4_hunters WHERE userid = 2") == "1", "six logins taking a folder at once: one contract", out)
    h = hunt()
    name = h["data"]["who"]["first"] + " " + h["data"]["who"]["last"]
    check(name == names[1].replace("&#039;", "'"), "it is the person who was on the folder", (name, names))
    page = f"/hunter.php?c={h['id']}"
    _, _, body = s.get(page)
    answer = h["data"]["stops"][1]
    check(name in body and "Trains out of Harrow Cross" in body and "The board" in body, "the file, the board and the timetable are on the page")
    check(answer["day"] not in re.findall(r"name='place' value='(\w+)'", body) and str(h["data"]["lines"][0][1]) not in body and "data-answer" not in body, "and nothing about where they are")
    _, _, other = _login(srv, "player2").get(page)
    check(name not in other, "nobody else can open the file")
    e, m = me("energy"), me("money")
    leg = [i for i, x in enumerate(answer["leg"]) if x["how"] not in ("wire", "box") and not x.get("from")]
    out = at_once(srv, 6, page, c=h["id"], do="ask", lead=f"leg-1-{leg[0]}")
    check(me("energy") == e - 1 and me("money") == m, "asked by six logins at once, a witness costs one energy", (out, e, me("energy")))
    out, body = act(s, c=h["id"], do="ask", lead=f"leg-1-{leg[1]}", token_from=page)
    check(answer["leg"][leg[1]]["text"][:25].replace('"', "&quot;").replace("'", "&#039;") in body, "what they said is pinned up", out)
    for bad in ("den-1-0", "leg-9-9", "leg-2-0", "x"):
        out, _ = act(s, c=h["id"], do="ask", lead=bad, token_from=page)
        check("nobody there to ask" in out, f"a lead that is not there yet cannot be asked for ({bad})", out)
    e = me("energy")
    code, _, body = s.get("/hunter.php", {"do": "ask", "c": h["id"], "lead": f"leg-1-{leg[2]}"})
    check(me("energy") == e and f"leg-1-{leg[2]}" not in hunt()["play"]["read"], "without its token a form does nothing", said(body))
    # from elsewhere
    away = next(c for c in h["data"]["cities"] if c not in (1, answer["city"]))
    sql(f"UPDATE users SET location = {away} WHERE userid = 2")
    m, e = me("money"), me("energy")
    act(s, c=h["id"], do="ask", lead=f"leg-1-{leg[2]}", token_from=page)
    check(m - me("money") == 105 and me("energy") == e, "from another city it is a wire, for money", m - me("money"))
    sql("UPDATE v4_hunters SET partner = 'bram' WHERE userid = 2")
    left = [i for i in leg if i not in leg[:3]]
    out, body = act(s, c=h["id"], do="ask", lead=f"leg-1-{left[0]}", token_from=page)
    check("minutes" in out and "data-in=" in body, "without somebody on the exchange, the answer takes a while", out)
    sql("UPDATE users SET money = 5 WHERE userid = 2")
    if len(left) > 1:
        out, _ = act(s, c=h["id"], do="ask", lead=f"leg-1-{left[1]}", token_from=page)
        check(me("money") == 5 and "have not got it" in out, "and not without the money", out)
    # wrong, and then right
    out, _ = act(s, c=h["id"], do="station", token_from=page)
    check(hunt()["play"]["noise"] == 1 and "Nobody got off" in out, "the wrong station makes a noise", out)
    out, _ = act(s, c=h["id"], do="station", token_from=page)
    check(hunt()["play"]["noise"] == 1 and "asked here" in out, "once, and not twice", out)
    out, _ = act(s, c=h["id"], do="partner", token_from=page)
    check("crossed out" in out, "the partner says what is left", out)
    out, _ = act(s, c=h["id"], do="partner", token_from=page)
    check("one opinion" in out, "once for each question", out)
    sql(f"UPDATE users SET location = {answer['city']}, money = 100000 WHERE userid = 2")
    out = at_once(srv, 4, page, c=h["id"], do="station")
    check(hunt()["play"]["known"] == 1 and sum("They were here" in x for x in out) == 1, "at the right one a porter remembers, once", out)
    # doors
    now = part()
    wrong = next(p for p in RING if p != answer[now] and (now == "day" or p in h["data"]["stops"][1]["board"] or True))
    e = me("energy")
    out, _ = act(s, c=h["id"], do="knock", place=wrong, token_from=page)
    check(hunt()["play"]["noise"] == 2 and me("energy") == e - 1, "the wrong door makes a noise and costs energy", out)
    out, _ = act(s, c=h["id"], do="knock", place="moon", token_from=page)
    check("no such part" in out, "there is no door on the moon", out)
    out, body = act(s, c=h["id"], do="knock", place=answer[now], token_from=page)
    check("One of these" in body and body.count("name='face'") == 6, "behind the right one there are six people", out)
    _, _, again = s.get(page)
    check("name='place'" not in again, "and no more doors to try")
    room = h["data"]["room"]["who"]
    out, body = act(s, c=h["id"], do="face", face=9, n=0, token_from=page)
    check("nobody sitting there" in out, "a seventh face is nobody", out)
    out, body = act(s, c=h["id"], do="face", face=room, n=0, token_from=page)
    check("Send in a name" in body and "Take hold of" in body, "the right face sits down with you", out)
    # the right words nearly always work; if this is the one time in twenty, sit them down again
    line = next(i for i, x in enumerate(h["data"]["lines"]) if x[0] == h["data"]["who"]["why"])
    for _ in range(5):
        k = hunt()
        out, body = act(s, c=h["id"], do="try", how="talk", pick=line, n=k["play"]["met"]["n"], token_from=page)
        if "It is up to you" in body:
            break
        play(k, met={"step": "near", "scene": "x", "place": answer[now], "touched": int(time.time()), "n": 50})
    check("It is up to you" in body and "Bring them in" in body, "the right words end it", out)
    m, st = me("money"), int(one("SELECT standing FROM v4_hunters WHERE userid = 2"))
    n = hunt()["play"]["met"]["n"]
    out = at_once(srv, 6, page, c=h["id"], do="decide", how="brought", n=n)
    check(me("money") == m + h["pay"] + 1000 and me("exp") > 0 and hunt()["state"] == "brought", "six logins bringing them in at once: paid once, with the fare", (out, me("money") - m, h["pay"]))
    check(int(one("SELECT standing FROM v4_hunters WHERE userid = 2")) == st + 12, "and ten standing, and two for being quick")
    check(sql(f"SELECT state, name, due > UNIX_TIMESTAMP() FROM v4_hunt_people WHERE userid = 2") == [["cells", name, "1"]], "they are in the card index, and will be heard of")
    check(one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'hunts'") == "1" and name in s.get("/hunter.php?v=people")[2], "the index shows them")
    check("This is how it was" in s.get(page)[2], "the closed file has the answer in it")


def _login(srv, user):
    s = Session(srv.base)
    s.login(user, "playerpass" + user[-1])
    return s


def take(s):
    took = one("SELECT took FROM v4_hunters WHERE userid = 2") or 0
    act(s, do="take", slot=0, n=took)
    return hunt()


def near(h, step="near", **kw):
    st = h["data"]["stops"][1]
    sql(f"UPDATE users SET location = {st['city']} WHERE userid = 2")
    play(h, known=1, face=1, met=dict({"step": step, "scene": "x", "place": st[part()], "touched": int(time.time()), "n": 0}, **kw))
    return f"/hunter.php?c={h['id']}"


def endings(srv, s):
    # let go
    fresh()
    h = take(s)
    page = near(h, "theirs")
    m = me("money")
    out, _ = act(s, c=h["id"], do="decide", how="let", n=0, token_from=page)
    check(me("money") == m + h["pay"] * 125 // 100 and me("exp") == 0 and one("SELECT standing FROM v4_hunters WHERE userid = 2") == "36" and float(one("SELECT points FROM v4_heat WHERE userid = 2")) >= 600, "letting them go pays more, now, and costs standing and heat", out)
    fresh()
    h = take(s)
    page = near(h, "theirs")
    m = me("money")
    out, _ = act(s, c=h["id"], do="decide", how="hid", n=0, token_from=page)
    check(m - me("money") == round(h["pay"] * 0.02) * 10 and hunt()["state"] == "hid", "hiding them costs a room", (out, m - me("money")))
    sql(f"UPDATE v4_hunts SET state = 'on' WHERE id = {h['id']}")
    play(h, met={"step": "theirs", "scene": "x", "place": "docks", "touched": int(time.time()), "n": 1}, known=1)
    out, _ = act(s, c=h["id"], do="decide", how="brought", n=1, token_from=page, then=[f"UPDATE v4_hunts SET state = 'hid' WHERE id = {h['id']}"])
    check("closed" in out, "and cannot be thought better of", out)
    # what comes of it, while nobody is looking
    people = int(one("SELECT COUNT(*) FROM v4_hunt_people WHERE userid = 2"))
    for state in ("cells", "paid", "hidden", "away"):
        sql(f"INSERT INTO v4_hunt_people (userid, name, state, sum, at, due, who) SELECT 2, 'Test Person', '{state}', 1000, 1, 5, who FROM v4_hunt_people WHERE userid = 2 LIMIT 1")
    sql("UPDATE settings SET conf_value = '5' WHERE conf_name = 'engine_hunt_due'")
    events = int(one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%card index%'"))
    ready = [_login(srv, "player2") for _ in range(6)]
    threads = [threading.Thread(target=x.get, args=("/index.php",)) for x in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(one("SELECT COUNT(*) FROM v4_hunt_people WHERE due > 0 AND due <= UNIX_TIMESTAMP()") == "0" and int(one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%card index%'")) == events + 4, "four people have their say while the hunter is away, once each, with six pages loading")
    check(int(one("SELECT conf_value FROM settings WHERE conf_name = 'engine_hunt_due'")) > time.time() and int(one("SELECT COUNT(*) FROM v4_hunt_people WHERE userid = 2")) == people + 4, "and the next look is booked")
    # somebody met before comes back with a face that is known
    sql("DELETE FROM v4_hunt_people WHERE userid = 2 AND state = 'back'")
    sql("INSERT INTO v4_hunt_people (userid, name, state, times, at, who) SELECT 2, 'Back Again', 'back', 2, 1, who FROM v4_hunt_people WHERE userid = 2 LIMIT 1")
    fresh()
    _, _, body = s.get("/hunter.php")
    h = take(s)
    check("You have met" in body and h["data"]["who"]["before"] == 2 and one("SELECT state FROM v4_hunt_people WHERE name = 'Back Again'") == "hunted", "somebody who got out is on the desk again")
    # running
    d = dict(h["data"])
    turns = {"car": ["u_bridge", "u_market", "u_level", "u_tram", "u_hill", "u_quay"], "foot": ["u_roof", "u_crowd", "u_alley", "u_tunnel", "u_yard", "u_wash"], "brawl": ["b_table", "b_stairs", "b_corner", "b_chair", "b_coat", "b_last"]}
    ended = Counter()
    for go in range(6):
        fresh()
        sql(f"UPDATE v4_hunts SET state = 'on' WHERE id = {h['id']}")
        step = "brawl" if go % 2 else "run"
        page = near(h, step, gap=4, ride="", turns=turns, turn=0, last=None)
        for n in range(6):
            _, _, body = s.get(page)
            ways = re.findall(r"name='way' value='(\w)'", body)
            if not ways or "name='step'" not in body:
                break
            out, body = act(s, c=h["id"], do="way", step=step, way=ways[0], n=n, token_from=page)
        k = hunt()
        end = (k["play"]["met"] or {}).get("step", "gone")
        ended[(step, end if k["state"] == "on" else k["state"])] += 1
        if step == "brawl" and k["state"] == "lost":
            check(me("hospital") > 0, "losing a fight is a few minutes in hospital", out)
    check(set(e for _, e in ended) <= {"theirs", "lost"}, "every chase and fight ends with them held or gone, inside six turnings", ended)
    # left sitting, out of time, too much noise
    fresh()
    h = take(s)
    page = near(h, "near", touched=int(time.time()) - 1900)
    check("Nobody sits that long" in s.get(page)[2] and hunt()["state"] == "lost", "left for half an hour, they are gone")
    fresh()
    h = take(s)
    sql(f"UPDATE v4_hunts SET until = UNIX_TIMESTAMP() - 1 WHERE id = {h['id']}")
    check("Too late" in s.get("/hunter.php")[2] and hunt()["state"] == "late", "when the time is up, their plan comes off")
    fresh()
    h = take(s)
    play(h, noise=3)
    away = next(c for c in h["data"]["cities"] if c not in (1, h["data"]["stops"][1]["city"]))
    sql(f"UPDATE users SET location = {away} WHERE userid = 2")
    out, _ = act(s, c=h["id"], do="station", token_from=f"/hunter.php?c={h['id']}")
    check(hunt()["state"] == "lost" and "once too often" in out, "a fourth mistake is one too many", out)
    # two a day, heat, a licence
    fresh()
    sql("UPDATE v4_hunters SET today = 2, day = UTC_DATE() WHERE userid = 2")
    took = one("SELECT took FROM v4_hunters WHERE userid = 2")
    out, _ = act(s, do="take", slot=0, n=took)
    check("Tomorrow" in out, "two evenings a day", out)
    sql("UPDATE v4_hunters SET today = 0 WHERE userid = 2")
    sql("INSERT INTO v4_heat (userid, points, at, boons, file) VALUES (2, 7000, UNIX_TIMESTAMP(), '{}', '[]') ON DUPLICATE KEY UPDATE points = 7000, at = UNIX_TIMESTAMP(), low_until = 0")
    out, _ = act(s, do="take", slot=0, n=took)
    check("your own picture" in out, "nobody who is this hot is handed anybody's file", out)
    fresh()
    sql("UPDATE v4_hunters SET licence = 0, long_next = 0 WHERE userid = 2")
    sql("UPDATE users SET level = 40 WHERE userid = 2")
    out, _ = act(s, do="take", slot=2, n=took)
    check("need a licence" in out, "a long contract needs a licence", out)
    m = me("money")
    at_once(srv, 5, "/hunter.php", do="buy", what="licence")
    check(m - me("money") == 20000 and int(one("SELECT licence FROM v4_hunters WHERE userid = 2")) > time.time() + 29 * 86400, "five logins buying one at once: one licence, $500 a level", m - me("money"))
    out, _ = act(s, do="take", slot=3, n=took)
    check("Senior Agent" in out, "a legend is not for a hunter", out)
    act(s, do="take", slot=2, n=took)
    h = hunt()
    check(h["data"]["kind"] == "nights" and len(h["data"]["stops"]) == 4, "three nights: three cities to follow them through")
    # the trail moves by the clock
    s2 = h["data"]["stops"][2]
    # they came up to twelve hours ago, so they may have gone on already: here they have not, yet
    sql(f"UPDATE v4_hunts SET data = JSON_SET(data, '$.stops[1].dep', {int(time.time()) + 3600}, '$.stops[2].arr', {int(time.time()) + 7200}) WHERE id = {h['id']}")
    play(h, known=1)
    _, _, body = s.get(f"/hunter.php?c={h['id']}")
    check("they are at the" in body and "Trains out of" not in body, "while they are there, the question is where in the city")
    out, _ = act(s, c=h["id"], do="ask", lead="leg-2-0", token_from=f"/hunter.php?c={h['id']}")
    check("nobody there" in out, "nobody can say which train they took before they take it", out)
    d = h["data"]
    d["stops"][1]["dep"] = int(time.time()) - 60
    sql(f"UPDATE v4_hunts SET data = JSON_SET(data, '$.stops[1].dep', {d['stops'][1]['dep']}) WHERE id = {h['id']}")
    _, _, body = s.get(f"/hunter.php?c={h['id']}")
    check("Trains out of" in body, "when their train goes, the next leg opens")
    # ahead of them
    sql(f"UPDATE users SET location = {s2['city']} WHERE userid = 2")
    out, body = act(s, c=h["id"], do="station", token_from=f"/hunter.php?c={h['id']}")
    check("you are here first" in out and "Be here when it is" in body, "a hunter who works it out can be on the platform before the train", out)
    out, _ = act(s, c=h["id"], do="platform", token_from=f"/hunter.php?c={h['id']}")
    check("no train of theirs" in out, "and has to wait for it", out)
    sql(f"UPDATE v4_hunts SET data = JSON_SET(data, '$.stops[2].arr', UNIX_TIMESTAMP() - 60) WHERE id = {h['id']}")
    out, body = act(s, c=h["id"], do="platform", token_from=f"/hunter.php?c={h['id']}")
    check("One of these" in body, "when it is in, they come down the platform", out)
    # the office and the board
    out, _ = act(s, do="buy", what="phone")
    check("corridor" in out, "no telephone for a desk in the corridor", out)
    sql("UPDATE v4_hunters SET standing = 100 WHERE userid = 2")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    at_once(srv, 4, "/hunter.php", do="buy", what="phone")
    check(1000000 - me("money") == 36000 and one("SELECT works FROM v4_hunters WHERE userid = 2") == "phone" and "The door says player1" in s.get("/hunter.php")[2], "a Field Agent has one, once, and a name on the door")
    play(hunt(), met=None)
    _, _, body = s.get(f"/hunter.php?c={h['id']}")
    tk = re.search(r"data-tk='([^']+)'", body).group(1)
    good = json.dumps({"at": {"leg-1-0": [10, 20], "<b>": [1, 2]}, "tie": [["leg-1-0", "leg-1-1"], ["x", "y"]], "out": ["t1-3", "<script>"]})
    _, _, r = s.get(f"/hunter.php?pin={h['id']}", {"tk": tk, "board": good})
    kept = one(f"SELECT board FROM v4_hunts WHERE id = {h['id']}")
    check('"ok":true' in r and json.loads(kept) == {"at": {"leg-1-0": [10, 20]}, "tie": [["leg-1-0", "leg-1-1"]], "out": ["t1-3"]}, "the board is kept as it was left, and only what belongs on it", kept)
    _, _, r = s.get(f"/hunter.php?pin={h['id']}", {"tk": "no", "board": "{}"})
    check('"ok":false' in r and one(f"SELECT board FROM v4_hunts WHERE id = {h['id']}") == kept, "not without the token")
    _, _, r = s.get(f"/hunter.php?pin={h['id']}", {"tk": tk, "board": "[" * 5000})
    check('"ok":false' in r, "nor a board that is not one")
    q = [int(re.search(r"(\d+) queries", s.get(p)[2]).group(1)) for p in ("/hunter.php", f"/hunter.php?c={h['id']}", "/hunter.php?v=people", "/bounties.php")]
    check(max(q) <= 24, f"no page takes more than 24 queries {q}")


def trails(srv, s):
    page = "/bounties.php"
    fresh()
    fresh(3, location=3)
    sql("UPDATE users SET level = 30, location = 3 WHERE userid = 3")
    sql("DELETE FROM v4_tracks")
    sql("DELETE FROM v4_covers")
    sql("DELETE FROM events WHERE evUSER = 3")
    sql("DELETE FROM v3_bounties")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status) VALUES (3, 1, 5000, 0, {int(time.time())}, 'open')")
    sql("UPDATE v4_hunters SET licence = UNIX_TIMESTAMP() + 86400, standing = 50 WHERE userid = 2")
    out, body = act(s, page, do="ask", id=3, then=["UPDATE v4_hunters SET licence = 0 WHERE userid = 2"])
    check("licensed hunter" in out and "Ask around" not in body, "only a licensed hunter can ask after somebody on the hitlist", out)
    sql("UPDATE v4_hunters SET licence = UNIX_TIMESTAMP() + 86400, standing = 50 WHERE userid = 2")
    m = me("money")
    out = at_once(srv, 5, page, page, do="ask", id=3)
    asked = lambda: sql("SELECT cities FROM v4_tracks ORDER BY id DESC LIMIT 1")[0][0].split(",")  # noqa: E731
    check(one("SELECT COUNT(*) FROM v4_tracks") == "1" and m - me("money") == 260, "five logins asking at once: one answer, paid for once", (out, m - me("money")))
    first = asked()
    check(len(first) == 3 and "3" in first and first == sorted(first, key=int), "three cities, one of them right, in no telling order", first)
    check(one("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%which city you are in%'") == "1", "the hunted are told that somebody asked")
    sql("DELETE FROM v4_tracks")
    seen = "INSERT INTO v4_tracks (hunter, target, day, at, cities) VALUES (2, 3, UTC_DATE(), 1, '1')"
    out, _ = act(s, page, do="ask", id=3, then=[seen])
    check("asked about them today" in out, "once a day about anybody", out)
    sql("DELETE FROM v4_tracks")
    act(s, page, do="ask", id=3)
    check(asked() == first, "asked again another day it is the same three, so nothing is narrowed down", asked())
    # against it
    p2 = _login(srv, "player2")
    check("If hunters ask about you" in p2.get(page)[2], "the hunted are told what they can do")
    m = me("money", 3)
    at_once(srv, 4, page, page, "player2", do="hide", what="trail")
    cost = m - me("money", 3)
    check(cost == 1490, "a false trail is paid for once", cost)
    sql("DELETE FROM v4_tracks")
    act(s, page, do="ask", id=3)
    check(len(asked()) == 3 and "3" not in asked(), "and the right city is not among those named", asked())
    sql("DELETE FROM v4_tracks")
    sql("UPDATE v4_covers SET trail_until = 0")
    act(p2, page, do="hide", what="double")
    act(s, page, do="ask", id=3)
    check(len(asked()) == 6 and "3" in asked() and one("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%double%player1%'") == "1", "a double: every city there is at level 30, and the name of who asked", asked())
    sql("DELETE FROM v4_tracks")
    sql("DELETE FROM v4_heat WHERE userid = 3")
    sql("INSERT INTO v4_heat (userid, points, at, low_until, boons, file) VALUES (3, 500, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 3600, '{}', '[]')")
    out, _ = act(s, page, do="ask", id=3)
    check("Not seen" in out and asked() == [""], "nobody has seen somebody who is lying low", out)
    # limits
    sql("DELETE FROM v4_tracks")
    sql("INSERT INTO v4_tracks (hunter, target, day, at, cities) VALUES (90, 3, UTC_DATE(), 1, ''), (91, 3, UTC_DATE(), 1, ''), (92, 3, UTC_DATE(), 1, ''), (93, 3, UTC_DATE(), 1, '')")
    out, _ = act(s, page, do="ask", id=3)
    check("Too many people" in out, "four a day about one player, by everybody together", out)
    sql("DELETE FROM v4_tracks")
    sql("INSERT INTO v4_tracks (hunter, target, day, at, cities) VALUES " + ", ".join(f"(2, {t}, UTC_DATE(), 1, '')" for t in range(90, 95)))
    out, _ = act(s, page, do="ask", id=3)
    check("5 times today" in out, "five a day for one hunter", out)
    sql("DELETE FROM v4_tracks")
    out, _ = act(s, page, do="ask", id=3, then=["UPDATE users SET level = 5 WHERE userid = 3"])
    sql("UPDATE users SET level = 30 WHERE userid = 3")
    check("new here" in out, "never about anybody new", out)
    out, _ = act(s, page, do="ask", id=1)
    check("no price" in out, "nor anybody without a price on them", out)
    sql("UPDATE v4_covers SET double_until = 0")
    out, _ = act(p2, page, do="hide", what="double", then=["DELETE FROM v3_bounties"])
    check("Nobody has put a price" in out, "and nobody without one needs to hide", out)


def main():
    cases()
    with Server(int(os.environ.get("MCC_TEST_PORT", 8854))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("DELETE FROM v3_progress WHERE stat = 'hunts'")
        for t in ("v4_hunts", "v4_hunters", "v4_hunt_people"):
            sql(f"DELETE FROM {t}") if one(f"SHOW TABLES LIKE '{t}'") else None
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for step in (folder, endings, trails):
            try:
                step(srv, s)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{step.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
