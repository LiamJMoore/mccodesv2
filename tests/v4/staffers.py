#!/usr/bin/env python3
"""The people a company hires by name, over HTTP and against the database: the bench, posts, keys, school, matters that run for days, letters between
companies, and the players who work there and have their say. What they are worth and how matters end is in staffers_engine.php."""
import gzip
import json
import os
import re
import subprocess
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import firm as F  # noqa: E402
from firm import ROOT, DAY, NOW, Server, Session, act, check, firm, look, make, money, num, one, said, sql, state, together  # noqa: E402


def hands(kind, n, **kw):
    r = subprocess.run(["php", "tests/v4/staffers_engine.php", f"--hands={kind}", f"--n={n}", f"--day={num('SELECT ' + DAY)}"], cwd=ROOT, capture_output=True, text=True)
    out = json.loads(r.stdout)
    for h in out:
        h.update({"h": "even", "x": "sing", **kw})
        h["h"] = kw.get("h", "neat")
    return out


def staffed(uid, kind, n, till=400000, size=2, who=None, **more):
    """a company with people in it, each with a row in the city's list as the game would have made"""
    fid = make(uid, kind, till, size=size, opened=f"{NOW} - 8640000")
    hs = hands(kind, n, **(who or {}))
    for h in hs:
        h["id"] += uid * 100
        sql(f"INSERT INTO v4_firm_people (id, firm, kind, post, name, at, data) VALUES ({h['id']}, {fid}, '{kind}', '{h['p']}', '{h['n']}', 1, '{{}}')")
    state(fid, hands=hs, **more)
    return fid, hs


def matter(key, **more):
    day = num("SELECT " + DAY)
    return {"key": key, "step": 1, "day": day - 1, "until": day + 2, "n": 77, "log": [], **more}


def do(s, fid, page="crew", **post):
    return act(s, f"/business.php?f={fid}&t={page}", f=fid, t=page, **post)


def night(s, fid):
    """the day that was yesterday closes when the page is opened"""
    sql(f"UPDATE v4_firms SET day = {DAY} - 2 WHERE id = {fid}")
    look(s, f"/business.php?f={fid}&t=books")
    assert num(f"SELECT day + 1 = {DAY} FROM v4_firms WHERE id = {fid}") == 1


def wipe():
    F.fresh(300000)
    sql("DELETE FROM v4_firm_people")
    sql("DELETE FROM v4_heat WHERE userid IN (2, 3, 4)")


def plain(a, b):
    """a company that never hires anybody by name"""
    wipe()
    fid = make(2, "garage", 90000)
    look(a, f"/business.php?f={fid}&t=crew")
    look(a, f"/business.php?f={fid}")
    night(a, fid)
    st = firm(fid)["st"]
    check(not {"hands", "thread", "heard", "wall", "bench"} & set(st) and num("SELECT COUNT(*) FROM v4_firm_people") == 0, "a company that hires nobody by name keeps no trace of any of this", sorted(st))


def bench(a, six):
    wipe()
    fid = make(2, "garage", 90000)
    body = look(a, f"/business.php?f={fid}&t=crew")
    check(body.count("id='bs") == 4 and "works-photo" not in body, "four people wait on the bench, and there is no photograph of nobody")
    names = re.findall(r"class='seat'><b>([^<]+)", body)
    out = [do(a, fid, do="sit", k="s1", n=i) for i in (0, 0, 3, 5)]
    check("asked them that" in out[1] and "Two questions" in out[3] and names[1] in out[0], "two questions each, none of them twice", out)
    check(names == re.findall(r"class='seat'><b>([^<]+)", look(a, f"/business.php?f={fid}&t=crew")), "they are the same people when you look again")
    bad = [do(a, fid, do="sit", k=k, n=n) for k, n in (("s9", 0), ("p1", 0), ("' OR 1", 0), ("s0", 99))]
    check(all("gone" in x or "not a question" in x for x in bad), "nobody can be asked who is not there", bad)
    out = together([(s, f"/business.php?f={fid}&t=crew", {"f": fid, "t": "crew", "do": "sign", "k": "s1", "n": 0}) for s in six])
    st = firm(fid)["st"]
    check(len(st["hands"]) == 1 and num("SELECT COUNT(*) FROM v4_firm_people") == 1 and sum("starts now" in x for x in out) == 1, "six presses hire one person once", out)
    check(set(st["hands"][0]["kn"]) == {"k", "l"} and st["hands"][0]["n"] == names[1], "and what was asked is known afterwards", st["hands"][0])
    check("gone" in do(a, fid, do="sign", k="s1", n=0), "who has been hired is not on the bench any more")
    code, _, body = a.get(f"/business.php?f={fid}&t=crew", {"f": fid, "t": "crew", "do": "sign", "k": "s0", "n": 0, "v": firm(fid)["ver"]})
    check(len(firm(fid)["st"]["hands"]) == 1, "without the page's token nobody is hired")
    for k in ("s0", "s2", "s3"):
        do(a, fid, do="sign", k=k, n=0)
    st = firm(fid)["st"]
    sql(f"INSERT INTO v4_firm_people (id, firm, kind, post, name, was, at, data) VALUES (50, 0, 'garage', 'desk', 'Moll Tapper', 'Harbour <b>Lights', 1, '{{\"n\":\"Moll Tapper\",\"s\":77,\"p\":\"desk\",\"k\":61}}')")
    body = look(a, f"/business.php?f={fid}&t=crew")
    check("Harbour &lt;b&gt;Lights" in body and "works-photo" in body, "somebody who left another place turns up here, and says where they were")
    out = do(a, fid, do="sign", k="p50", n=0)
    check("starts now" in out and num("SELECT firm FROM v4_firm_people WHERE id = 50") == fid and len(firm(fid)["st"]["hands"]) == 5, "and can be hired", out)
    check(len(firm(fid)["st"]["hands"]) == 5 and "nowhere to put" in do(a, fid, do="sign", k="p50", n=0) or "gone" in do(a, fid, do="sign", k="p50", n=0), "a garage has room for so many")


def cards(a, b):
    wipe()
    fid, hs = staffed(2, "garage", 4)
    i = hs[0]["id"]
    out = [do(a, fid, do="hand", k="talk", n=i), do(a, fid, do="hand", k="talk", n=hs[1]["id"])]
    h = firm(fid)["st"]["hands"][0]
    check("half hour" in out[1] and h["mem"] and h["mem"][0][1] == "word", "a word with one of them a day, and they remember it", out)
    was = h["w"]
    out = [do(a, fid, do="hand", k="raise", n=i, x=x) for x in (was - 1, was * 5, was + int(was * 0.1))]
    h = firm(fid)["st"]["hands"][0]
    check("not a raise" in out[0] and "believe" in out[1] and h["w"] == was + int(was * 0.1), "wages go up, within reason", out)
    out = do(a, fid, do="hand", k="keys", n=i)
    check("Foreman" in out and firm(fid)["st"]["fore"] == i, "somebody who has been here long enough can have the keys", out)
    hs2 = firm(fid)["st"]["hands"]
    hs2[1]["d"] = num("SELECT " + DAY) - 3
    hs2[1]["g"] = 100
    state(fid, hands=hs2)
    check("still asks where the broom is" in do(a, fid, do="hand", k="keys", n=hs2[1]["id"]), "and somebody who has not, cannot")
    till = firm(fid)["till"]
    do(a, fid, do="hand", k="school", n=hs2[1]["id"])
    f = firm(fid)
    check(f["till"] == till - 4 * {"mechanic": 1500, "desk": 1100}[hs2[1]["p"]] and f["st"]["hands"][1]["y"] == "school", "school is paid from the till, and they are away", f["st"]["hands"][1])
    do(a, fid, do="hand", k="post", n=i, x=1 if hs[0]["p"] == "mechanic" else 0)
    check(firm(fid)["st"]["hands"][0]["p"] != hs[0]["p"], "people can be moved to another post")
    out = do(a, fid, do="hand", k="sack", n=hs[2]["id"])
    row = sql(f"SELECT firm, was FROM v4_firm_people WHERE id = {hs[2]['id']}")[0]
    f = firm(fid)
    check(len(f["st"]["hands"]) == 3 and row[0] == "0" and row[1] == "Garage 2" and f["st"]["wall"][0][4] == "sacked", "whoever is let go is looking for work, and is on the wall", (out, row))
    check("not work here" in do(a, fid, do="hand", k="raise", n=99999, x=9999) and "how to do that" in do(a, fid, do="hand", k="dance", n=i), "nothing can be done to somebody who is not there, and nothing odd to anybody")
    before = firm(fid)["ver"]
    b.get(f"/business.php?f={fid}&t=crew", {"f": fid, "do": "hand", "k": "sack", "n": i, "v": before, "verf": F.field(look(b, "/business.php?new&k=stand"), "verf")})
    check(firm(fid)["ver"] == before, "nobody else can touch them")


def matters(a, six):
    wipe()
    fid, hs = staffed(2, "brewery", 5, size=3)
    ids = [h["id"] for h in hs]
    look(a, f"/business.php?f={fid}")
    state(fid, thread=matter("theft", thief=ids[2], what="barrels", got={}))
    body = look(a, f"/business.php?f={fid}")
    check("Something is missing" in body and "Something is missing" in look(a, f"/business.php?f={fid}&t=crew"), "a matter is on the first page, and on the crew's")
    out = [do(a, fid, "floor", do="matter", k=k, n=n, x=x) for k, n, x in (("ask", 1, ids[0]), ("ask", 77, 5), ("dance", 77, 0), ("offer", 77, 3))]
    check("settled" in out[0] and all("cannot" in x or "not something" in x for x in out[1:]) and not firm(fid)["st"]["thread"]["log"], "an old matter, a stranger or an answer that was not there does nothing", out)
    out = together([(s, f"/business.php?f={fid}", {"f": fid, "do": "matter", "k": "sit", "n": 77, "x": 0}) for s in six])
    check(len(firm(fid)["st"]["thread"]["log"]) == 1, "six presses are one night in the dark", out)
    check("not something" in do(a, fid, "floor", do="matter", k="count", n=77), "and one thing a day is all there is time for")
    night(a, fid)
    t = firm(fid)["st"]["thread"]
    check(t["step"] == 2 and not t["done"], "the next morning there is another day of it", t)
    out = do(a, fid, "floor", do="matter", k="accuse", n=77, x=ids[2])
    check(firm(fid)["st"]["thread"]["key"] == "caught", "the right name brings it out", out)
    out = do(a, fid, "floor", do="matter", k="keep", n=77)
    f = firm(fid)
    check(f["st"]["thread"] is None and [m[1] for m in f["st"]["hands"][2]["mem"]] == ["forgave"] and num(f"SELECT other FROM v4_firm_books WHERE firm = {fid} ORDER BY day DESC LIMIT 1") > 0, "they are kept on, remember it, and what came back is in the books", out)
    state(fid, thread=matter("theft", thief=ids[2], what="barrels", got={}))
    do(a, fid, "floor", do="matter", k="accuse", n=77, x=ids[0])
    f = firm(fid)
    check("accused" in str(f["st"]["hands"][0]["mem"]) and ids[2] not in [h["id"] for h in f["st"]["hands"]] and f["st"]["thread"] is None, "the wrong name is remembered, and the thief is gone", f["st"]["hands"][0]["mem"])


def strike(a, b):
    wipe()
    fid, hs = staffed(2, "brewery", 5, size=3)
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, '{hs[0]['p']}', 1000, {NOW} - 864000), (4, {fid}, '{hs[0]['p']}', 1000, {NOW} - 864000)")
    state(fid, thread=matter("union", who=hs[0]["id"], ask=6, floor=4, left=3, last=-1, used=[]))
    out = do(a, fid, "floor", do="matter", k="offer", n=77, x=3)
    check(firm(fid)["st"]["thread"]["last"] == 3 and "3%" in out, "an offer that is not enough is written down", out)
    night(a, fid)
    old = [h["w"] for h in firm(fid)["st"]["hands"]]
    do(a, fid, "floor", do="matter", k="offer", n=77, x=4)
    f = firm(fid)
    check(f["st"]["thread"] is None and all(h["w"] > w for h, w in zip(f["st"]["hands"], old)), "one that is, is shaken on, and everybody gets it", [h["w"] for h in f["st"]["hands"]])
    state(fid, thread=matter("union", who=hs[0]["id"], ask=6, floor=4, left=3, last=-1, used=[]))
    do(a, fid, "floor", do="matter", k="no", n=77)
    st = firm(fid)["st"]
    check(st["strike"] == 1 and st["thread"]["key"] == "strike" and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'has a strike%'") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%walked out%'") == 1, "saying no brings them out: the city hears, and so do the players who work there", st["thread"])
    page = look(b, f"/business.php?f={fid}&t=crew")
    check("Stand on the line" in page and "do' value='hire" not in page and "in the till" not in page, "a player who works there sees it from their own side, and not the owner's desk")
    out = act(b, f"/business.php?f={fid}&t=crew", f=fid, t="crew", do="say", k="picket", n=77)
    check("outside with them" in out and "player2" in look(a, f"/business.php?f={fid}"), "and can stand with them, by name", out)
    cash = (money(3), money(4))
    st = firm(fid)["st"]
    st["thread"]["will"] = 90
    state(fid, thread=st["thread"])
    night(a, fid)
    check(money(3) == cash[0] and money(4) == cash[1] + 1000, "whoever is outside is not paid for the day, and whoever went in is", (cash, money(3), money(4)))
    heat = num("SELECT COALESCE(SUM(points), 0) FROM v4_heat WHERE userid = 2")
    do(a, fid, "floor", do="matter", k="heavy", n=77)
    check(num("SELECT COALESCE(SUM(points), 0) FROM v4_heat WHERE userid = 2") > heat and "heavy" in str(firm(fid)["st"]["hands"]), "sending men to the gate is remembered by them and by the law")
    if firm(fid)["st"].get("thread"):
        do(a, fid, "floor", do="matter", k="settle", n=77)
    check(firm(fid)["st"]["strike"] == 0, "and it ends")


def say(a, b, c):
    wipe()
    fid, hs = staffed(2, "brewery", 4, size=3)
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, '{hs[0]['p']}', 1000, {NOW} - 864000)")
    state(fid, thread=matter("theft", thief=hs[1]["id"], what="barrels", got={}))
    p = f"/business.php?f={fid}&t=crew"
    first = act(b, p, f=fid, t="crew", do="say", k="tell", n=77, x=hs[1]["id"])
    second = b.get(p, {"f": fid, "t": "crew", "do": "say", "k": "vouch", "n": 77, "x": hs[2]["id"], "verf": ""})
    st = firm(fid)["st"]["thread"]
    check(list(st.get("says", {})) == ["3"] and st["says"]["3"][0] == "tell", "a player says one thing about a matter, once", (first, st.get("says")))
    check("player2" in look(a, f"/business.php?f={fid}"), "the owner reads it with their name on it")
    body = look(c, p)
    check("Something is missing" not in body, "somebody who does not work there sees none of it")
    do(a, fid, "floor", do="matter", k="accuse", n=77, x=hs[1]["id"])
    check(num(f"SELECT COUNT(*) FROM v4_firm_log WHERE firm = {fid} AND text LIKE 'player2 had told you the truth%'") == 1, "and when it is settled, whether it was true is in the diary")


def stripped(a, b):
    """what a buyer was looking at has to be there when the owner signs"""
    line = {"id": 0, "n": "Kestrel", "p": "0.0.0.plain", "q": 60, "fame": 900, "flaw": 0, "lie": 0, "took": 0, "age": 5, "stale": 5, "run": "steady", "sum": 0, "cop": 0, "ask": None, "askd": 0, "cls": 0, "was": []}

    def round_(spoil):
        wipe()
        sql("UPDATE users SET money = 1000000 WHERE userid = 3")
        fid, hs = staffed(2, "garage", 4, line=line)
        do(a, fid, "office", do="forsale", n=300000)
        act(b, f"/firms.php?f={fid}", do="offer", n=fid, x=300000)
        spoil(fid, hs)
        out = do(a, fid, "office", do="offer_take", n=num("SELECT id FROM v4_firm_offers"), x=300000)
        return num(f"SELECT owner FROM v4_firms WHERE id = {fid}"), out

    def raises(fid, hs):
        for h in hs:
            do(a, fid, do="hand", k="raise", n=h["id"], x=int(h["w"] * 1.3))
    for spoil, what in ((lambda fid, hs: do(a, fid, do="hand", k="sack", n=hs[0]["id"]), "somebody is let go"), (lambda fid, hs: do(a, fid, "line", do="l-off"), "the line is off sale"), (raises, "everybody's wage has gone up by a third")):
        owner, out = round_(spoil)
        check(owner == 2 and "would have to offer again" in out, f"an offer does not hold once {what}", out)
    owner, out = round_(lambda fid, hs: do(a, fid, do="hand", k="raise", n=hs[0]["id"], x=int(hs[0]["w"] * 1.05)))
    check(owner == 3, "a small raise for one of them does not spoil it", out)


def broke(a):
    """an empty till does not make an answer free"""
    wipe()
    fid, hs = staffed(2, "garage", 4, till=0)
    mood = lambda: [h["m"] for h in firm(fid)["st"]["hands"]]  # noqa: E731
    state(fid, thread=matter("party", who=hs[0]["id"], yule=0))
    was = mood()
    out = do(a, fid, "floor", do="matter", k="big", n=77)
    check("till cannot pay" in out and mood() == was and firm(fid)["st"]["thread"]["step"] == 1 and not firm(fid)["st"]["thread"].get("done"), "nobody hires the hall with an empty till", out)
    do(a, fid, "floor", do="matter", k="none", n=77)
    check(firm(fid)["st"]["thread"] is None, "what costs nothing can still be said")
    state(fid, thread=matter("inspector", score=60, trouble=0, step=3), insp={"n": "Miss Quill", "like": 0, "met": 1})
    out = do(a, fid, "floor", do="matter", k="argue", n=77)
    check("till cannot pay" in out and firm(fid)["st"]["thread"], "nor gambles with a fine that could not be paid", out)
    state(fid, thread=None, event={"key": "copper", "until": num("SELECT " + DAY) + 2})
    out = do(a, fid, "floor", do="answer", k="copper", n=0)
    check("till cannot pay" in out and firm(fid)["st"]["event"], "the same goes for the sergeant's present", out)
    out = do(a, fid, do="hand", k="sack", n=hs[0]["id"])
    check(len(firm(fid)["st"]["hands"]) == 4, "and for two days' pay at the door", out)


def manager(a, b):
    """a manager answers, but the door, a strike and crime are the owner's"""
    wipe()
    fid, hs = staffed(2, "brewery", 5, size=3)
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, '{hs[0]['p']}', 1000, {NOW} - 864000)")
    sql(f"UPDATE v4_firms SET manager = 3 WHERE id = {fid}")
    union = dict(who=hs[0]["id"], ask=6, floor=4, left=3, last=-1, used=[])
    out, shown = [], []
    for key, picks, more in (("union", ["no"], union), ("strike", ["scab", "heavy"], {"floor": 4, "will": 50, "nights": 1}), ("inspector", ["pay"], {"score": 60, "trouble": 0}), ("caught", ["sack", "law"], {"who": hs[1]["id"]}), ("theft", ["police"], {"thief": hs[2]["id"], "what": "barrels", "got": {}})):
        for k in picks:
            state(fid, thread=matter(key, **more), strike=1 if key == "strike" else 0, insp={"n": "Miss Quill", "like": 0, "met": 1})
            before = firm(fid)["ver"]
            shown.append(f"name='k' value='{k}'" in look(b, f"/business.php?f={fid}"))
            out.append(do(b, fid, "floor", do="matter", k=k, n=77))
            if firm(fid)["ver"] != before:
                out[-1] = "DONE " + out[-1]
    check(all("for the owner to decide" in x for x in out) and not any(shown) and num("SELECT COUNT(*) FROM v4_heat WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_wire") == 0, "a manager starts no strike, breaks none, bribes nobody and shows nobody the door", (out, shown))
    state(fid, thread=matter("theft", thief=hs[2]["id"], what="barrels", got={}), strike=0)
    do(b, fid, "floor", do="matter", k="count", n=77)
    check(len(firm(fid)["st"]["thread"]["log"]) == 1, "but can look into things")
    state(fid, thread=matter("union", **union))
    check("name='k' value='no'" in look(a, f"/business.php?f={fid}"), "the owner has every answer there is")


def letters(a, b):
    wipe()
    mine, _ = staffed(2, "garage", 2)
    theirs, hs = staffed(3, "garage", 3, who={"m": 1})
    i, w = hs[0]["id"], hs[0]["w"]
    page = look(a, f"/business.php?f={mine}&t=crew")
    check("Write to somebody" in page and hs[0]["n"] in page, "people who work for others in the trade can be written to")
    out = [do(a, mine, do="write", n=i, x=x) for x in (w, w * 3)]
    out.append(do(a, mine, do="write", n=firm(mine)["st"]["hands"][0]["id"], x=w + 100))
    check(all("Posted" not in x for x in out) and not firm(theirs)["st"].get("thread"), "not for what they get already, not for a fortune, and not to your own", out)
    out = do(a, mine, do="write", n=i, x=w + 200)
    t = firm(theirs)["st"]["thread"]
    check("Posted" in out and t["key"] == "poach" and t["to"] == mine and "written to somebody this week" in do(a, mine, do="write", n=hs[1]["id"], x=w + 200), "a letter goes out, one a week", out)
    do(b, theirs, "floor", do="matter", k="go", n=t["n"])
    row = sql(f"SELECT firm, promised, wage FROM v4_firm_people WHERE id = {i}")[0]
    check(row == ["0", str(mine), str(w + 200)] or list(row) == ["0", str(mine), str(w + 200)], "their employer lets them go, and they are promised to whoever wrote", row)
    out = do(a, mine, do="sign", k=f"p{i}", n=0)
    got = [h for h in firm(mine)["st"]["hands"] if h["id"] == i]
    check(got and got[0]["w"] == w + 200 and got[0]["mem"] == [], "and start there at the wage that was written", out)


def ends(a, b):
    wipe()
    fid, hs = staffed(2, "garage", 3)
    sql(f"UPDATE v4_firms SET day = {DAY} - 40, tended = {DAY} - 40 WHERE id = {fid}")
    a.get(f"/business.php?f={fid}")
    for _ in range(3):
        look(a, f"/business.php?f={fid}")
    f = firm(fid)
    check(len(f["st"]["hands"]) == 3, "an owner who was away for weeks finds everybody still there", (f["state"], len(f["st"]["hands"])))
    if f["state"] == "quiet":
        do(a, fid, "floor", do="wake")
        check("shut" in str(firm(fid)["st"]["hands"][0]["mem"]), "and a little hurt about the shutters")
    act(a, f"/business.php?f={fid}&t=office", f=fid, do="close", sure=1)
    check(num("SELECT COUNT(*) FROM v4_firm_people WHERE firm = 0") == 3 and one(f"SELECT state FROM v4_firms WHERE id = {fid}") == "closed", "when a company closes for good, its people look for something else")


def pages(srv, a, b):
    wipe()
    fid, hs = staffed(2, "casino", 30, size=6, heard=["Somebody <i>said</i> something."], wall=[["Ines Skerritt", 44, "x", 212, "retired", 20000]])
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, '{hs[0]['p']}', 1000, {NOW} - 864000)")
    state(fid, thread=matter("theft", thief=hs[2]["id"], what="chips", got={}))
    most, size = 0, 0
    for s, p in ((a, f"/business.php?f={fid}&t=crew"), (a, f"/business.php?f={fid}"), (b, f"/business.php?f={fid}&t=crew")):
        look(s, p)
        look(s, p)
        _, h, body = s.get(p)
        n = re.search(r"(\d+) quer", body)
        most = max(most, int(h.get("X-Queries") or h.get("X-MCC-Queries") or (n.group(1) if n else 0)))
        size = max(size, len(gzip.compress(body.encode("latin-1"))))
        assert "<i>said" not in body
    check(size <= 24000, f"the fullest casino there can be is {size} bytes, packed", size)
    print("      queries seen:", most)


def main():
    r = subprocess.run(["php", "tests/v4/staffers_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print(r.stdout.rstrip())
    check(r.returncode == 0, "the rules hold", r.stdout[-600:] + r.stderr[-600:])
    with Server(int(os.environ.get("MCC_TEST_PORT", 8867))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        a, b, c = [Session(srv.base) for _ in range(3)]
        check(all(s.login(f"player{i + 1}", f"playerpass{i + 1}")[0] for i, s in enumerate((a, b, c))), "three players log in")
        a.get("/index.php")
        six = [a] + [Session(srv.base) for _ in range(5)]
        for s in six[1:]:
            s.login("player1", "playerpass1")
        for part, args in ((plain, (a, b)), (bench, (a, six)), (cards, (a, b)), (matters, (a, six)), (strike, (a, b)), (say, (a, b, c)), (stripped, (a, b)), (broke, (a,)), (manager, (a, b)), (letters, (a, b)), (ends, (a, b)), (pages, (srv, a, b))):
            if sys.argv[1:] and part.__name__ not in sys.argv[1:]:
                continue
            try:
                part(*args)
            except Exception as e:                    # noqa: BLE001
                import traceback
                check(False, f"{part.__name__} ran to the end", repr(e) + traceback.format_exc()[-400:])
    return 1 if F.failed else 0


if __name__ == "__main__":
    sys.exit(main())
