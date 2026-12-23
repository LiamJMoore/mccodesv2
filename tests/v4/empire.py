#!/usr/bin/env python3
"""What a company grows into, end to end over HTTP and checked against the database: a line of its own from the sketch to the
shelf, and tenders from the sealed offer to the ribbon. Nothing here depends on luck: where a die is rolled, only what holds
for every face of it is checked."""
import base64
import json
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
DAY = "FLOOR(UNIX_TIMESTAMP() / 86400)"
TABLES = ["v4_firms", "v4_firm_books", "v4_firm_staff", "v4_firm_log", "v4_firm_lines", "v4_tenders", "v4_tender_bids", "v4_tender_sides", "v4_tender_marks", "events", "v4_wire"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def till(fid):
    return num(f"SELECT till FROM v4_firms WHERE id = {fid}")


def state(fid, change=None):
    """the JSON a company keeps its machines in; change(st) alters it"""
    st = json.loads(base64.b64decode((one(f"SELECT TO_BASE64(st) FROM v4_firms WHERE id = {fid}") or "").replace("\\n", "")) or "{}")
    if change:
        change(st)
        sql(f"UPDATE v4_firms SET st = 0x{json.dumps(st).encode().hex()} WHERE id = {fid}")
    return st


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing said)"


def field(body, name):
    m = re.search(rf"name='{name}' value='([^']*)'", body)
    return m.group(1) if m else ""


def look(s, page):
    code, _, body = s.get(page)
    bad = re.search(r"(Critical Error|<b>(Warning|Fatal|Notice|Deprecated)</b>|<b>Fatal|Uncaught).{0,300}", body, re.S)
    assert code == 200 and not bad, page + " " + str(code) + (bad.group(0) if bad else "")
    return body


def act(who, page, **post):
    body = look(who, page)
    assert field(body, "verf"), "no form to take a token from on " + page      # or the refusal would be for the wrong reason
    code, _, body = who.get(page, {"v": field(body, "v"), **post, "verf": field(body, "verf")})
    assert code == 200 and not re.search(r"Critical Error|<b>(Warning|Fatal|Notice|Deprecated)|Uncaught", body), body[-600:]
    return said(body)


def together(calls):
    """[(session, page, post), ...] sent at the same moment, each with a token of its own"""
    ready = []
    for s, page, post in calls:
        body = look(s, page)
        assert field(body, "verf"), "no form to take a token from on " + page
        ready.append((s, page, {"v": field(body, "v"), **post, "verf": field(body, "verf")}))
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, page, post):
        gate.wait()
        out[i] = said(s.get(page, post)[2])
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def fresh():
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, level = 50, location = 1, hospital = 0, jail = 0, new_events = 0 WHERE userid IN (2, 3, 4)")


def make(uid, kind, cash, name, cls=1):
    sql(f"INSERT INTO v4_firms (owner, class, kind, name, opened, till, day, tended, size, st) VALUES ({uid}, {cls}, '{kind}', '{name}', {NOW} - 864000, {cash}, {DAY} - 1, {DAY}, 1, '')")
    return num("SELECT MAX(id) FROM v4_firms")


def line(srv, six, a, b, c):
    fresh()
    fid = make(2, "garage", 500000, "Hill Motors")
    page = f"/business.php?f={fid}&t=line"
    body = look(a, page)
    check(len(re.findall(r"value='l-idea'", body)) >= 3 and body.count("<svg") > 3, "three sketches are pinned over an empty bench")
    a.get(page, {"do": "l-idea", "f": fid, "i": 0, "v": field(body, "v")})
    a.get(page, {"do": "l-idea", "f": fid, "i": 0, "v": field(body, "v"), "verf": "0" * 32})
    check("shop" not in state(fid) and till(fid) == 500000, "without a good token nothing is begun")
    out = [act(a, page, do="l-idea", f=fid, i=i) for i in (9, "x")]
    check("shop" not in state(fid), "a sketch that is not on the wall cannot be chosen", out)
    before = till(fid)
    out = together([(s, page, {"do": "l-idea", "f": fid, "i": 1}) for s in six])
    spent = before - till(fid)
    check(state(fid)["shop"]["stage"] == 1 and spent == num(f"SELECT built FROM v4_firm_books WHERE firm = {fid} AND day = {DAY}"), "six logins choosing at once: one bench, paid for once", (out, spent))
    check(b.get(page)[2].count("l-step") == 0, "somebody else does not see the bench")
    v = field(look(a, page), "v")
    b.get("/business.php", {"do": "l-bin", "f": fid, "v": v, "verf": field(look(b, "/business.php?new&k=stand"), "verf")})
    check("shop" in state(fid), "and cannot sweep it either")
    t0 = till(fid)
    act(a, page, do="l-step", f=fid, s=1, i=9)
    act(a, page, do="l-step", f=fid, s=3, i=0)
    act(a, page, do="l-open", f=fid, name="Too soon", place="hall", guest="press")
    check(state(fid)["shop"]["stage"] == 1 and till(fid) == t0, "no fourth way, no stage left out, no launch before its time")
    for stage in (1, 2, 3, 4):
        state(fid, lambda st: st["shop"].update(due=0))
        t0 = till(fid)
        out = together([(s, page, {"do": "l-step", "f": fid, "s": stage, "i": 0}) for s in six[:3]])
        st = state(fid)["shop"]
        if st["stage"] != stage + 1 or till(fid) > t0 or len(st["did"]) != stage:
            check(False, f"stage {stage} is done once", (out, st))
        state(fid, lambda st: st["shop"].update(due=0, snag="quit" if stage == 1 else None))
        if stage == 1:
            held = act(a, page, do="l-step", f=fid, s=2, i=0)
            check(state(fid)["shop"]["stage"] == 2, "trouble has to be settled before the work goes on", held)
            together([(s, page, {"do": "l-snag", "f": fid, "k": "quit", "i": 0}) for s in six[:3]])
            check(state(fid)["shop"]["snag"] is None and num(f"SELECT COUNT(*) FROM v4_firm_log WHERE firm = {fid}") <= 3, "and is settled once")
    check(state(fid)["shop"]["stage"] == 5, "four stages, each done once however many press the button")
    act(a, page, do="l-open", f=fid, name="x", place="hall", guest="press")
    act(a, page, do="l-open", f=fid, name="Kestrel", place="moon", guest="press")
    check(state(fid)["shop"]["stage"] == 5, "a name of one letter, and a room on the moon: refused")
    act(a, page, do="l-open", f=fid, name="Kestrel <b>II</b>", place="hall", guest="press")
    body = look(a, page)
    check(state(fid)["shop"]["n"] == "Kestrel II" and "<b>II" not in body, "a name keeps no markup")
    for i in (0, 1, 2):
        together([(s, page, {"do": "l-night", "f": fid, "s": i, "i": 0}) for s in six[:3]])
    st = state(fid)
    check(st.get("line", {}).get("n") == "Kestrel II" and "shop" not in st and num("SELECT COUNT(*) FROM v4_firm_lines") == 1 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%Kestrel II%'") == 1, "three moments, one launch, one line in the news", st)
    check("Kestrel II" in look(b, f"/firms.php?f={fid}") and "Kestrel II" in look(b, "/viewuser.php?u=2"), "everybody sees it at the company's door and on the owner's card")
    act(a, page, do="l-run", f=fid, run="flood")
    act(a, page, do="l-run", f=fid, run="everything")
    check(state(fid)["line"]["run"] == "flood", "how many are let out is the owner's to say, within reason")

    # nights: the line earns, and nothing else about the company moves
    sql(f"UPDATE v4_firms SET day = {DAY} - 4, tended = {DAY} WHERE id = {fid}")
    sql(f"DELETE FROM v4_firm_books WHERE firm = {fid}")
    t0 = till(fid)
    look(a, page)
    books = sql(f"SELECT SUM(sales + other + put), SUM(goods + wages + hands + running + fees + upkeep + losses + built + drawn) FROM v4_firm_books WHERE firm = {fid}")[0]
    check(till(fid) - t0 == int(books[0]) - int(books[1]) and state(fid)["line"]["age"] == 3, "three nights: it is three days older, and the books add up to the till", (t0, till(fid), books, state(fid)["line"]["age"]))

    # a question about it, answered once, and one that nobody answers
    state(fid, lambda st: st["line"].update(ask="star", askd=num(f"SELECT {DAY}")))
    t0 = till(fid)
    out = together([(s, page, {"do": "l-life", "f": fid, "k": "star", "i": 0}) for s in six[:4]])
    check(state(fid)["line"].get("ask") is None and sum("settled itself" in x or "Not now" in x or "changed" in x for x in out) == 3, "four answers to one question: one is heard", out)
    state(fid, lambda st: st["line"].update(ask="star", askd=num(f"SELECT {DAY}") - 30))
    sql(f"UPDATE v4_firms SET day = {DAY} - 2 WHERE id = {fid}")
    look(a, page)
    check(state(fid)["line"].get("ask") != "star" or state(fid)["line"]["askd"] > num(f"SELECT {DAY}") - 5, "a question nobody answers settles itself")
    state(fid, lambda st: st["line"].update(age=364, fame=900, ask=None))
    sql(f"UPDATE v4_firms SET day = {DAY} - 3 WHERE id = {fid}")
    look(a, page)
    check(state(fid)["line"].get("cls") and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'has a classic on their hands%'") == 1, "a year on sale and still asked for: a classic, announced once")
    act(a, page, do="l-off", f=fid)
    st = state(fid)
    check("line" not in st and st["kept"][0]["n"] == "Kestrel II" and one("SELECT CONCAT(state, classic) FROM v4_firm_lines") == "shelf1", "off sale it goes on the shelf, and a classic stays in the shop", st)

    check("Kestrel II" in look(b, f"/firms.php?f={fid}"), "and is still seen at the door")

    # a name with accents, in the bytes a browser sends from these pages
    fancy = "Cr\xe8me br\xfbl\xe9e d'\xe9t\xe9 fran\xe7ais"
    state(fid, lambda st: st.update(shop={"s": [0, 0, 0, "plain"], "stage": 5, "due": 0, "q": 50, "soul": 20, "flaw": 5, "lie": 0, "took": 0, "cost": 0, "snag": None, "did": []}))
    act(a, page, do="l-open", f=fid, name=fancy.encode("latin-1"), place="door", guest="crowd")
    for i in (0, 1, 2):
        act(a, page, do="l-night", f=fid, s=i, i=0)
    seen = "Cr&egrave;me br&ucirc;l&eacute;e d&#039;&eacute;t&eacute; fran&ccedil;ais"
    check(one("SELECT HEX(name) FROM v4_firm_lines ORDER BY id DESC LIMIT 1") == fancy.encode("latin-1").hex().upper() and seen in look(b, f"/firms.php?f={fid}") and state(fid)["line"]["n"] == fancy, "a name with accents is the same after the launch, in the book and at the door", (one("SELECT HEX(name) FROM v4_firm_lines ORDER BY id DESC LIMIT 1"), state(fid)["line"]["n"]))


def tender(client="old", grp=2, worth=100000, closes=86400):
    """a notice of a known sort, with one house offer in the box that nearly anything beats"""
    sql(f"INSERT INTO v4_tenders (grp, work, title, client, city, worth, opened, closes, st) SELECT grp, work, title, '{client}', 1, {worth}, {NOW}, {NOW} + {closes}, '' FROM v4_tenders WHERE grp = {grp} ORDER BY id LIMIT 1")
    t = num("SELECT MAX(id) FROM v4_tenders")
    sql(f"INSERT INTO v4_tender_bids (tender, house, name, price, pace, promise, at) VALUES ({t}, 'northern', 'The Northern Company', {worth * 9}, 'slow', 'quiet', {NOW})")
    return t


def favour(t, fid, client="old"):
    """the desk is so fond of this company that its offer comes first whatever the client cares about this quarter"""
    knows = json.dumps({"lean": {str(t): 60}})
    sql(f"INSERT INTO v4_tender_marks (firm, client, knows) VALUES ({fid}, '{client}', '{knows}') ON DUPLICATE KEY UPDATE knows = '{knows}'")


def offers(srv, six, a, b, c):
    fresh()
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_tenders_due'")
    fid = make(2, "garage", 500000, "Hill Motors")
    look(c, "/tenders.php")
    groups = sql("SELECT grp, COUNT(*) FROM v4_tenders WHERE state = 'open' GROUP BY grp")
    houses = num("SELECT COUNT(*) FROM v4_tender_bids WHERE house <> ''")
    look(c, "/tenders.php")
    check(len(groups) == 6 and houses >= 12 and num("SELECT COUNT(*) FROM v4_tenders") == sum(int(g[1]) for g in groups), "somebody without a company sees a full board, with rivals in every box, and looking twice adds nothing", (groups, houses))
    t = tender()
    page = f"/tenders.php?t={t}"
    good = dict(do="bid", f=fid, price=100000, pace="usual", promise="sound")
    # refusals
    body = look(a, page)
    check("The Northern Company" in body and "$900,000" not in body, "the names in the box can be read, what they asked cannot")
    a.get(page, good)
    a.get(page, {**good, "verf": "0" * 32})
    bad = [act(a, page, **{**good, **x}) for x in ({"price": 1}, {"price": 10**9}, {"price": -100000}, {"price": "abc"}, {"pace": "now"}, {"promise": "gold"}, {"promise": ""}, {"f": 999999}, {"m1": 999999})]
    check(num(f"SELECT COUNT(*) FROM v4_tender_bids WHERE tender = {t} AND firm > 0") == 0 and till(fid) == 500000, "no token, silly prices, unknown words, no such company: refused, and nothing taken", bad)
    other = make(3, "laundry", 500000, "White Sheets")
    act(b, page, **good)
    act(b, page, do="clerk", how="tea", f=fid)
    check(till(fid) == 500000 and num("SELECT COUNT(*) FROM v4_tender_sides") == 0, "nobody bids with, or buys tea from, a till that is not theirs")
    big = make(2, "mine", 100, "The Hole", 2)
    wrong = act(a, page, **{**good, "f": big})
    check("not work for" in wrong, "a mine is not asked to wash sheets", wrong)
    # the clerk
    out = together([(s, page, {"do": "clerk", "how": "tea", "f": fid}) for s in six])
    knows = json.loads(one(f"SELECT knows FROM v4_tender_marks WHERE firm = {fid}"))
    check(till(fid) == 499000 and knows.get("top") == 1 and "word" not in knows, "six pots of tea at once: one is drunk, one thing is learned", (out, till(fid), knows))
    out = act(a, page, do="clerk", how="shout", f=fid)
    sql(f"UPDATE v4_tender_marks SET clerk = 100 WHERE firm = {fid}")
    act(a, page, do="clerk", how="lean", f=fid)
    act(a, page, do="clerk", how="lean", f=fid)
    check(till(fid) == 495000, "an envelope is left once for each notice, taken or not", till(fid))
    # sealing
    out = together([(s, page, good) for s in six])
    check(num(f"SELECT COUNT(*) FROM v4_tender_bids WHERE tender = {t} AND firm = {fid}") == 1 and till(fid) == 495000 - 61000, "six envelopes at once: one is sealed, one stake put down", (out, till(fid)))
    bid = num(f"SELECT id FROM v4_tender_bids WHERE tender = {t} AND firm = {fid}")
    act(b, page, do="pull", b=bid)
    check(one(f"SELECT state FROM v4_tender_bids WHERE id = {bid}") == "sealed", "somebody else cannot take it out")
    out = together([(s, page, {"do": "pull", "b": bid}) for s in six])
    check(till(fid) == 495000 - 1000 and one(f"SELECT state FROM v4_tender_bids WHERE id = {bid}") == "gone", "taken back six times at once: the stake comes home once, the fee does not", (out, till(fid)))
    # partners
    sql(f"UPDATE v4_firms SET till = 400000 WHERE id IN ({fid}, {other})")
    act(a, page, **{**good, "m1": big})
    check(num("SELECT COUNT(*) FROM v4_tender_sides") == 0, "your own other company is not a partner")
    out = act(a, page, **{**good, "m1": other})
    check(till(fid) == 400000 - 31000 and till(other) == 400000 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 1, "a partner is asked, and pays nothing until it says yes", out)
    act(b, page, do="no", f=other)
    check(till(fid) == 399000 and num("SELECT COUNT(*) FROM v4_tender_sides") == 0, "a no sends the stake back")
    act(a, page, **{**good, "m1": other})
    act(a, page, do="yes", f=other)
    check(num(f"SELECT said FROM v4_tender_sides WHERE firm = {other}") == 0 and till(other) == 400000, "nobody says yes for somebody else")
    bs = [b] + [Session(srv.base) for _ in range(3)]
    for s in bs[1:]:
        s.login("player2", "playerpass2")
    out = together([(s, page, {"do": "yes", "f": other}) for s in bs])
    check(till(other) == 370000 and one(f"SELECT state FROM v4_tender_bids WHERE tender = {t} AND state <> 'gone' AND firm > 0") == "sealed", "four times yes: one stake, and the envelope is sealed", (out, till(other)))
    # the box is opened: looked at by many at once
    favour(t, fid)
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {t}")
    threads = [threading.Thread(target=s.get, args=(page,)) for s in six + bs]
    [x.start() for x in threads]
    [x.join() for x in threads]
    r = sql(f"SELECT state, firm FROM v4_tenders WHERE id = {t}")[0]
    check(r == ["work", str(fid)] and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'won the tender%'") == 1, "ten people open the box at once: one winner, announced once", r)
    look(a, page)
    pot = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {t}"))["pot"]
    check(pot == 60000 + 30000 - 16400, "both stakes and the first cheque go into the pot, and a fifth of the cost comes out for the first days", pot)
    check("Every offer, opened" in look(c, page) and "$900,000" in look(c, page), "now everybody can read every offer")


def site(srv, six, a, b, c):
    fresh()
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_tenders_due'")
    look(a, "/tenders.php")
    fid, other = make(2, "garage", 400000, "Hill Motors"), make(3, "laundry", 400000, "White Sheets")
    t = tender()
    page = f"/tenders.php?t={t}"
    act(a, page, do="bid", f=fid, price=100000, pace="usual", promise="sound", m1=other)
    act(b, page, do="yes", f=other)
    favour(t, fid)
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {t}")
    for _ in range(2):
        look(a, page)
    for turn in range(5):
        for _ in range(4):
            st = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {t}"))
            if st["ask"] is not None:
                break
            sql(f"UPDATE v4_tenders SET due = {NOW} - 1 WHERE id = {t}")
            sql(f"UPDATE v4_tenders SET st = JSON_SET(st, '$.start', {NOW} - {turn} * 172800 - 60) WHERE id = {t}")
            look(a, page)
        if turn == 0:
            check(st["ask"] is not None and st["i"] == 0, "the site has a question", st)
            m = act(b, page.replace(str(t), str(num("SELECT MIN(id) FROM v4_tenders WHERE grp = 2"))), do="clerk", how="ask", f=other)      # b has a token, but not the say
            tok = field(look(b, page.replace(str(t), str(num("SELECT MIN(id) FROM v4_tenders WHERE grp = 2")))), "verf")
            b.get(page, {"do": "site", "i": st["i"], "p": 0, "verf": tok})
            act(a, page, do="site", i=3, p=0)
            act(a, page, do="site", i=0, p=7)
            check(json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {t}"))["i"] == 0, "a partner does not decide, and nobody answers what was not asked", m)
        out = together([(s, page, {"do": "site", "i": st["i"], "p": 1}) for s in six[:4]]) if turn == 0 else [act(a, page, do="site", i=st["i"], p=next(p for p in (2, 1, 0) if act_ok(a, page, p)))]
        now = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {t}"))
        if now["i"] != st["i"] + 1 or len(now["log"]) != len(st["log"]) + 1:
            check(False, f"question {turn + 1} is answered once", (out, st, now))
    st = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {t}"))
    check(st["i"] == 5 and st["ask"] is None, "five questions, each answered once", st)
    left = till(fid) + till(other)
    sql(f"UPDATE v4_tenders SET due = {NOW} - 1, ends = {NOW} - 1 - {st['late']} * 86400 WHERE id = {t}")
    threads = [threading.Thread(target=s.get, args=(page,)) for s in six + [b, c]]
    [x.start() for x in threads]
    [x.join() for x in threads]
    grade, result = sql(f"SELECT grade, result FROM v4_tenders WHERE id = {t}")[0]
    share = {1: 0.40, 2: 0.75, 3: 1.0, 4: 1.04}[int(grade)]
    each = (st["pot"] + round(70000 * share * max(0.7, 1 - 0.03 * st["late"]))) // 2
    check(abs(till(fid) + till(other) - left - 2 * each) <= 1 and till(fid) - till(other) == -1000, "eight people cut the ribbon at once: it is paid out once, in equal parts", (grade, st, left, till(fid), till(other), each))
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'has %finished%' OR text LIKE 'has made a mess%'") == 1 and num(f"SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%{t}%The whole of it%'") == 2 and result != "", "the city hears once, and each partner once")
    books = sql(f"SELECT SUM(put + other), SUM(drawn + losses + running) FROM v4_firm_books WHERE firm = {other}")[0]
    check(int(books[0]) - int(books[1]) == till(other) - 400000, "the books of the partner add up to its till", (books, till(other)))
    sql(f"UPDATE v4_tenders SET grade = 4 WHERE id = {t}")
    title = re.sub(r"'", "&#039;", one(f"SELECT title FROM v4_tenders WHERE id = {t}"))
    check(title in look(c, f"/firms.php?f={fid}") and title in look(c, "/works.php?city=1") and title in look(c, "/tenders.php"), "a plaque at the door, and the thing itself among the works of the city")

    # one that nobody looks at finishes by itself; one that is lost gives the stake back and teaches something
    sql(f"UPDATE v4_firms SET till = 400000 WHERE id = {fid}")
    lone, lost = tender(), tender("press")
    act(a, f"/tenders.php?t={lone}", do="bid", f=fid, price=100000, pace="fast", promise="clean")
    act(a, f"/tenders.php?t={lost}", do="bid", f=fid, price=130000, pace="slow", promise="clean")
    third = tender()
    full = act(a, f"/tenders.php?t={third}", do="bid", f=fid, price=100000, pace="slow", promise="clean")
    check("hands full" in full, "two at a time is all", full)
    sql(f"UPDATE v4_tender_bids SET price = 70000, pace = 'fast', house = 'stamp' WHERE tender = {lost} AND firm = 0")
    for care in ("sound", "local", "quiet", "show"):
        sql(f"INSERT INTO v4_tender_bids (tender, house, name, price, pace, promise, at) VALUES ({lost}, 'stamp', 'Stamp', 70000, 'fast', '{care}', {NOW})")
    favour(lone, fid)
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id IN ({lone}, {lost})")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_tenders_due'")
    look(c, "/firms.php")
    check(one(f"SELECT state FROM v4_tender_bids WHERE tender = {lost} AND firm = {fid}") == "lost" and till(fid) == 400000 - 122000 + 60000, "a lost offer gives its stake back", till(fid))
    check(num(f"SELECT lost FROM v4_tender_marks WHERE firm = {fid} AND client = 'press'") == 1 and "top" in one(f"SELECT knows FROM v4_tender_marks WHERE firm = {fid} AND client = 'press'") and "Why it was not you" in look(a, f"/tenders.php?t={lost}"), "and teaches one thing about the client")
    sql(f"UPDATE v4_tenders SET due = {NOW} - 1, ends = {NOW} - 20 * 86400, st = IF(st = '', '', JSON_SET(st, '$.start', {NOW} - 60 * 86400)) WHERE state = 'work'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_tenders_due'")
    look(c, "/business.php")
    r = sql(f"SELECT state, grade FROM v4_tenders WHERE id = {lone}")[0]
    check(r[0] == "done" and int(r[1]) in (1, 2, 3, 4) and num("SELECT COUNT(*) FROM v4_tenders WHERE state = 'work'") == 0, "work that nobody looks at is finished by the foreman, all of it at the next look", r)

    # a company that is sold takes its work with it, and one that has closed gives the money to whoever put it down
    t = tender()
    act(a, f"/tenders.php?t={t}", do="bid", f=fid, price=100000, pace="fast", promise="clean")
    sql(f"UPDATE v4_firms SET state = 'closed' WHERE id = {fid}")
    m0 = num("SELECT money FROM users WHERE userid = 2")
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {t}")
    look(c, f"/tenders.php?t={t}")
    check(num("SELECT money FROM users WHERE userid = 2") == m0 + 60000 and num(f"SELECT firm FROM v4_tenders WHERE id = {t}") == 0, "a company that has closed wins nothing, and its owner has the stake back")


def act_ok(s, page, p):
    """is this way open today? the button of a way the pot cannot pay for is off"""
    body = look(s, page)
    return any(field(f, "do") == "site" and field(f, "p") == str(p) and " disabled" not in f for f in re.findall(r"<form.*?</form>", body, re.S))


def hand_over(seller, buyer, fid, price=300000):
    """sold, as two players would: an asking price, money on the table, a signature"""
    act(seller, f"/business.php?f={fid}&t=office", do="forsale", f=fid, n=price)
    act(buyer, f"/firms.php?f={fid}", do="offer", n=fid, x=price)
    oid = num(f"SELECT MAX(id) FROM v4_firm_offers WHERE firm = {fid} AND state = 'open'")
    return act(seller, f"/business.php?f={fid}&t=office", do="offer_take", f=fid, n=oid, x=price)


def sold(srv, six, a, b, c):
    fresh()
    for t in ("v4_firm_offers", "v4_firm_owed", "v4_firm_people"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 1000000 WHERE userid IN (2, 3, 4)")
    fid = make(2, "garage", 500000, "Hill Motors")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_tenders_due'")
    look(a, "/tenders.php")
    sql(f"UPDATE settings SET conf_value = {NOW} + 21000 WHERE conf_name = 'engine_tenders_due'")      # the sweep is hours away, as it is on most pages
    won, lying = tender(), tender()
    for t in (won, lying):
        act(a, f"/tenders.php?t={t}", do="bid", f=fid, price=100000, pace="usual", promise="sound")
    favour(won, fid)
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {won}")
    for _ in range(2):
        look(a, f"/tenders.php?t={won}")
    out = hand_over(a, b, fid)
    check(num(f"SELECT owner FROM v4_firms WHERE id = {fid}") == 3 and num(f"SELECT COUNT(*) FROM v4_tender_sides WHERE firm = {fid} AND userid = 3") == 2, "a company that is sold takes its tenders with it at the signature", out)
    st = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {won}"))
    make(2, "garage", 500000, "The Next One")
    out = act(a, f"/tenders.php?t={lying}", do="pull", b=num(f"SELECT bid FROM v4_tender_sides WHERE tender = {lying}"))
    tok = field(look(a, f"/tenders.php?t={lying}"), "verf")
    a.get(f"/tenders.php?t={won}", {"do": "site", "i": st["i"], "p": 0, "verf": tok})
    now = json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {won}"))
    check(st["ask"] is not None and now["i"] == st["i"] and num(f"SELECT COUNT(*) FROM v4_tender_sides WHERE tender = {lying}") == 1, "whoever sold it has no say on the site any more, and cannot take the offer back", out)
    pick = next(p for p in (0, 1, 2) if act_ok(b, f"/tenders.php?t={won}", p))
    act(b, f"/tenders.php?t={won}", do="site", i=st["i"], p=pick)
    check(json.loads(one(f"SELECT st FROM v4_tenders WHERE id = {won}"))["i"] == st["i"] + 1, "whoever bought it has")
    act(b, f"/business.php?f={fid}&t=office", do="close", f=fid, sure=1)
    was = num("SELECT money FROM users WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 3")
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {lying}")
    look(c, f"/tenders.php?t={lying}")
    check((num("SELECT money FROM users WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 3")) == (was[0], was[1] + 60000), "and the stake is the buyer's, also when they have closed it since")


def owing(srv, six, a, b, c):
    fresh()
    for t in ("v4_firm_offers", "v4_firm_owed", "v4_worth_days"):
        sql(f"DELETE FROM {t}")
    fid, other = make(2, "garage", 500000, "Hill Motors"), make(4, "garage", 500000, "Vale Motors")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_tenders_due'")
    look(a, "/tenders.php")
    t = tender()
    page = f"/tenders.php?t={t}"
    good = dict(do="bid", f=fid, price=100000, pace="usual", promise="sound")
    sql(f"INSERT INTO v4_firm_owed (firm, userid, amount) VALUES ({fid}, 3, 200000)")
    out = act(a, page, **good)
    check("owe wages" in out and till(fid) == 500000, "nobody puts money into a tender while wages are owed", out)
    act(c, page, **{**good, "f": other, "m1": 0})
    sql("DELETE FROM v4_firm_owed")
    t2 = tender()
    act(c, f"/tenders.php?t={t2}", **{**good, "f": other, "m1": make(3, "laundry", 500000, "White Sheets")})
    laundry = num("SELECT id FROM v4_firms WHERE owner = 3")
    sql(f"INSERT INTO v4_firm_owed (firm, userid, amount) VALUES ({laundry}, 2, 100)")
    out = act(b, f"/tenders.php?t={t2}", do="yes", f=laundry)
    check("owe wages" in out and till(laundry) == 500000, "nor stands beside somebody else's", out)
    act(a, page, **good)
    check(till(fid) == 439000, "with nobody owed, the stake goes down")
    body = look(a, "/books.php")
    check("Put down on tenders" in body and "$60,000" in body, "a stake in the box is still its owner's in the books")
    sql(f"INSERT INTO v4_firm_owed (firm, userid, amount) VALUES ({fid}, 3, 900000)")       # more than the place will fetch
    act(a, f"/business.php?f={fid}&t=office", do="close", f=fid, sure=1)
    owed = num(f"SELECT amount FROM v4_firm_owed WHERE firm = {fid}")
    m = num("SELECT money FROM users WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 3")
    sql(f"UPDATE v4_tenders SET closes = {NOW} - 1 WHERE id = {t}")
    look(c, page)
    now = num("SELECT money FROM users WHERE userid = 2"), num("SELECT money FROM users WHERE userid = 3")
    check(owed > 60000 and now == (m[0], m[1] + 60000) and num(f"SELECT amount FROM v4_firm_owed WHERE firm = {fid}") == owed - 60000, "a stake that comes back to a closed company pays the people it owes before its owner", (owed, m, now))


def named(srv, six, a, b, c):
    """being asked to stand beside somebody binds nobody"""
    fresh()
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_tenders_due'")
    look(a, "/tenders.php")
    fid, other = make(2, "garage", 900000, "Hill Motors"), make(3, "laundry", 900000, "White Sheets")
    ts = [tender(), tender(), tender(), tender()]
    good = dict(do="bid", price=100000, pace="usual", promise="sound")
    for t in ts[:2]:
        act(a, f"/tenders.php?t={t}", **good, f=fid, m1=other)
    check(num(f"SELECT COUNT(*) FROM v4_tender_sides WHERE firm = {other} AND said = 0") == 2, "a rival is named on two notices, and has said nothing")
    act(b, f"/tenders.php?t={ts[2]}", **good, f=other)
    check(num(f"SELECT COUNT(*) FROM v4_tender_sides WHERE firm = {other} AND tender = {ts[2]} AND paid = 60000") == 1, "it can still bid on a third")
    body = look(b, f"/tenders.php?t={ts[0]}")
    was = till(fid)
    out = act(b, f"/tenders.php?t={ts[0]}", **{**good, "f": other, "price": 1})
    check("Seal it" in body and num(f"SELECT COUNT(*) FROM v4_tender_sides WHERE tender = {ts[0]}") == 2, "an offer of its own that is refused leaves the question where it was", out)
    out = act(b, f"/tenders.php?t={ts[0]}", **good, f=other)
    check(sql(f"SELECT firm, said, paid FROM v4_tender_sides WHERE tender = {ts[0]}") == [[str(other), "1", "60000"]] and till(fid) == was + 30000 and till(other) == 900000 - 122000, "and on one where it was named: that is a no, and the other stake goes home", out)
    out = act(b, f"/tenders.php?t={ts[1]}", do="yes", f=other)
    check("hands full" in out and till(other) == 900000 - 122000, "but two at a time is still all, whichever way they were taken on", out)


def pages(srv, six, a, b, c):
    fresh()
    for p in ("/tenders.php?t=0", "/tenders.php?t=-1", "/tenders.php?t=abc", "/tenders.php?t[]=1", "/tenders.php?t=99999999", "/works.php", "/business.php?t=line"):
        look(a, p)
    sql("DELETE FROM v4_tenders")
    look(a, "/tenders.php")
    empty = make(2, "press", 1000, "Bare Walls")
    look(a, f"/business.php?f={empty}&t=line")
    act(a, f"/business.php?f={empty}&t=line", do="l-idea", f=empty, i=0)
    state(empty, lambda st: st["shop"].update(due=0))
    out = act(a, f"/business.php?f={empty}&t=line", do="l-step", f=empty, s=1, i=2)
    check(state(empty)["shop"]["stage"] == 1 and till(empty) == 1000, "a till that cannot pay for the best stuff does not get it", out)
    check(True, "odd addresses, an empty board and a company without a past all open")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8871))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        a, b, c = [Session(srv.base) for _ in range(3)]
        check(all(s.login(f"player{i + 1}", f"playerpass{i + 1}")[0] for i, s in enumerate((a, b, c))), "three players log in")
        a.get("/index.php")                       # the first page a new game shows brings its tables up to date
        six = [a] + [Session(srv.base) for _ in range(5)]
        for s in six[1:]:
            s.login("player1", "playerpass1")
        only = sys.argv[1:]
        for part in (line, offers, site, sold, owing, named, pages):
            if only and part.__name__ not in only:
                continue
            try:
                part(srv, six, a, b, c)
            except Exception as e:                    # noqa: BLE001
                import traceback
                check(False, f"{part.__name__} ran to the end", repr(e) + traceback.format_exc()[-400:])
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
