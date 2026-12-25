#!/usr/bin/env python3
"""Companies, end to end over HTTP, checked against the database: opening, the till, the night's books, people, contracts,
sales, rough business, the oil rig, and the old businesses that became companies."""
import json
import os
import re
import subprocess
import sys
import tempfile
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
DAY = "FLOOR(UNIX_TIMESTAMP() / 86400)"
TABLES = ["v4_firms", "v4_firm_books", "v4_firm_weeks", "v4_firm_staff", "v4_firm_asks", "v4_firm_owed", "v4_firm_skill", "v4_firm_log", "v4_firm_deals", "v4_firm_offers", "v4_firm_plots",
          "v4_firm_bids", "v4_firm_surveys", "v4_firm_hits", "v4_firm_guards", "v4_firm_market", "events", "v3_ledger", "v3_business", "v4_wire"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def firm(fid):
    keys = ["owner", "state", "till", "day", "size", "wa", "ver", "manager", "price", "ask", "st"]
    r = dict(zip(keys, sql("SELECT IFNULL(owner, 0), state, till, day, size, wa, ver, manager, price, ask, TO_BASE64(st) FROM v4_firms WHERE id = %d" % int(fid))[0]))
    import base64
    r["st"] = json.loads(base64.b64decode(r["st"].replace("\\n", "")) or "{}")
    return {k: int(v) if isinstance(v, str) and v.lstrip("-").isdigit() else v for k, v in r.items()}


def state(fid, **changes):
    """change the JSON a company keeps its machines in"""
    st = firm(fid)["st"]
    st.update(changes)
    text = json.dumps(st).encode().hex()
    sql(f"UPDATE v4_firms SET st = 0x{text} WHERE id = {fid}")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing said)"


def field(body, name):
    m = re.search(rf"name='{name}' value='([^']*)'", body)
    return m.group(1) if m else ""


def look(s, page):
    code, _, body = s.get(page)
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body and "<b>Fatal" not in body and "Deprecated" not in body, page + body[-500:]
    return body


def act(s, page, token_page=None, **post):
    body = look(s, token_page or page)
    assert field(body, "verf"), "no form to take a token from on " + (token_page or page)      # or the refusal would be for the wrong reason
    code, _, body = s.get(page, {"v": field(body, "v"), **post, "verf": field(body, "verf")})
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body and "<b>Fatal" not in body, body[-600:]
    return said(body)


def boss(s, fid, **post):
    return act(s, f"/business.php?f={fid}&t=work", f=fid, **post)


def together(calls):
    """[(session, page, post), ...] sent at the same moment, each with a token of its own; returns what each was told"""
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


def fresh(cash=200000, level=50):
    for t in TABLES:
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET money = {cash}, level = {level}, exp = 0, location = 1, hospital = 0, jail = 0, new_events = 0 WHERE userid IN (2, 3, 4)")
    sql("UPDATE userstats SET strength = 2000, agility = 2000, guard = 2000, labour = 2000, IQ = 200 WHERE userid IN (2, 3, 4)")


def make(uid, kind, till, cls=1, size=1, **kw):
    """a company straight into the database, as it is the day after opening"""
    cols = {"owner": uid, "class": cls, "kind": f"'{kind}'", "name": f"'{kind.title()} {uid}'", "opened": f"{NOW} - 864000", "till": till, "day": f"{DAY} - 1", "tended": DAY, "size": size, "st": "''", **kw}
    sql(f"INSERT INTO v4_firms ({', '.join(f'`{c}`' for c in cols)}) VALUES ({', '.join(str(v) for v in cols.values())})")
    return num("SELECT MAX(id) FROM v4_firms")


def counter():
    """a company of the admin's, up for sale: its page has a form for everybody, and so a token for firms.php"""
    return f"/firms.php?f={make(1, 'laundry', 0, ask=5000)}"


def opening(srv, all_, a, b, c):
    fresh(200000)
    body = look(a, "/business.php?new&k=stand")
    sql("UPDATE users SET level = 2")
    out = said(a.get("/business.php", {"do": "open", "kind": "stand", "name": "Corner", "verf": field(body, "verf")})[2])
    check("level 3" in out and money() == 200000, "nobody under level 3 opens a newsstand, and being refused is free", out)
    sql("UPDATE users SET level = 50")
    bad = [act(a, "/business.php?new", do="open", kind=k, name=n) for k, n in (("rig", "Deep"), ("palace", "Deep"), ("stand", "x"), ("stand", "<b></b>"))]
    check(money() == 200000 and num("SELECT COUNT(*) FROM v4_firms") == 0, "too dear, no such trade, no proper name: refused, nothing taken", bad)
    a.get("/business.php", {"do": "open", "kind": "stand", "name": "No token"})
    a.get("/business.php", {"do": "open", "kind": "stand", "name": "Bad token", "verf": "0" * 32})
    check(money() == 200000 and num("SELECT COUNT(*) FROM v4_firms") == 0, "without a good token nothing happens")
    out = together([(s, "/business.php?new&k=garage", {"do": "open", "kind": "garage", "name": "Six <i>Bays</i>"}) for s in all_])
    check(money() == 60000 and num("SELECT COUNT(*) FROM v4_firms") == 1 and one("SELECT name FROM v4_firms") == "Six Bays", "six logins opening a garage at once: one garage, paid for once ($140,000)", (out, money()))
    fid = num("SELECT id FROM v4_firms")
    check(firm(fid)["till"] == 11200, "8% of the price is in its till", firm(fid)["till"])
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    out = act(a, "/business.php", token_page=f"/business.php?f={fid}", do="open", kind="stand", name="Second")
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_firms") == 1 and "already run" in out, "a second company beside it is refused, and the money stays", out)
    sql("UPDATE users SET money = 20000000 WHERE userid = 2")
    act(a, "/business.php?new&k=mine", do="open", kind="mine", name="The Hole")
    check(money() == 12000000 and num("SELECT COUNT(*) FROM v4_firms WHERE owner = 2") == 2 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%The Hole%'") == 1, "a giant can be run beside it, and makes the wire")


def till(srv, all_, a, b, c):
    fresh(100000)
    fid = make(2, "garage", 50000)
    page = f"/business.php?f={fid}"
    boss(a, fid, do="put", n=30000)
    check(money() == 70000 and firm(fid)["till"] == 80000, "money put in leaves the pocket and reaches the till")
    out = together([(s, page, {"do": "draw", "f": fid, "n": 50000}) for s in all_])
    check(money() == 120000 and firm(fid)["till"] == 30000, "six logins drawing $50,000 from $80,000 at once: once", (out, money(), firm(fid)["till"]))
    for n in (30001, 0, -5000, "abc", 99999999999999):
        boss(a, fid, do="draw", n=n)
    check(money() + firm(fid)["till"] == 150000, "too much, nothing, less than nothing and nonsense move nothing out of nowhere", (money(), firm(fid)["till"]))
    for n in (99999999, 0, "x"):
        boss(a, fid, do="put", n=n)
    check(money() + firm(fid)["till"] == 150000, "you cannot put in what you do not carry")
    before = firm(fid)
    out = act(b, "/business.php", do="draw", f=fid, n=100, v=before["ver"])
    b2 = look(b, page)
    check(money(3) == 100000 and firm(fid)["till"] == before["till"] and "Garage 2" not in b2, "somebody else can neither draw from it nor see its desk", out)
    sql(f"UPDATE v4_firms SET till = 5000000 WHERE id = {fid}")
    price = firm(fid)
    out = together([(s, page, {"do": "build", "f": fid, "k": "size"}) for s in all_])
    now = firm(fid)
    check(now["size"] == 2 and num(f"SELECT built FROM v4_firm_books WHERE firm = {fid} AND day = {DAY}") == 5000000 - now["till"], "six logins building at once: one size, paid for once", (out, now["till"]))
    boss(a, fid, do="build", k="roof")
    boss(a, fid, do="build", k="wa")
    check(firm(fid)["size"] == 2 and firm(fid)["wa"] == 1, "a works is built; one that does not exist is not")
    till_ = firm(fid)["till"]
    out = together([(s, page, {"do": "buy", "f": fid, "n": 40}) for s in all_])
    parts = list(firm(fid)["st"]["stock"].values())[0]
    check(parts == 40 and firm(fid)["till"] < till_, "six logins ordering 40 crates of parts at once: 40", (out, parts))
    boss(a, fid, do="buy", n=10**9)
    check(list(firm(fid)["st"]["stock"].values())[0] == 40, "the store has walls")
    boss(a, fid, do="dials", price=900, ads=9, upkeep=2, train=1, cover=2)
    r = sql(f"SELECT price, ads, upkeep, train, cover FROM v4_firms WHERE id = {fid}")[0]
    check(int(r[0]) <= 140 and int(r[1]) <= 3 and r[2:] == ["2", "1", "2"], "the dials stop where they stop, whatever is posted", r)
    body = look(a, page)
    boss(a, fid, do="dials", upkeep=1)
    old = said(a.get(page, {"do": "draw", "f": fid, "n": 1000, "v": field(body, "v"), "verf": field(look(a, page), "verf")})[2])
    check("Something has changed" in old and firm(fid)["till"] == firm(fid)["till"], "a form from a page that is out of date is refused", old)
    st = firm(fid)["till"]
    sql(f"UPDATE v4_firms SET cond = 500 WHERE id = {fid}")
    out = together([(s, page, {"do": "mend", "f": fid}) for s in all_])
    check(num(f"SELECT cond FROM v4_firms WHERE id = {fid}") > 900 and sum("Overhauled" in x for x in out) == 1, "six overhauls at once: one, paid once", (out, st - firm(fid)["till"]))
    state(fid, event={"key": "copper", "until": num(f"SELECT {DAY}") + 2})
    t0 = firm(fid)["till"]
    out = together([(s, page, {"do": "answer", "f": fid, "k": "copper", "n": 0}) for s in all_])
    spent = t0 - firm(fid)["till"]
    paid = num(f"SELECT losses - other FROM v4_firm_books WHERE firm = {fid} AND day = {DAY}")
    check(firm(fid)["st"].get("event") is None and sum("No " == x[:3] for x in out) == 5 and spent == paid and spent > 0, "six answers to one question at once: one is heard, and its price is taken once", (out, spent, paid))


def nights(srv, all_, a, b, c):
    fresh(100000)
    sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'firm_tens_1', 1 FROM users")       # a day may happen to score ten out of ten, and that medal pays: had already, so the sums below are the firm's own
    fid = make(2, "garage", 200000, day=f"{DAY} - 6", tended=f"{DAY} - 6")
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, (SELECT 'mechanic'), 1000, {NOW} - 900000)")
    pages = [(s, f"/business.php?f={fid}") for s in all_] + [(b, f"/firms.php?f={fid}"), (c, f"/firms.php?f={fid}")]
    threads = [threading.Thread(target=lambda s=s, p=p: s.get(p)) for s, p in pages]
    [t.start() for t in threads]
    [t.join() for t in threads]
    f = firm(fid)
    books = sql(f"SELECT day, sales + other - goods - wages - hands - running - fees - upkeep - losses, wages FROM v4_firm_books WHERE firm = {fid} ORDER BY day")
    check(f["day"] == num(f"SELECT {DAY}") - 1 and len(books) == 5 and money(3) == 105000, "eight pages at once settle five nights once each: five lines in the books, five days' pay", (f["day"], books, money(3)))
    check(f["till"] == 200000 + sum(int(x[1]) for x in books), "the till is what it was plus every night's profit, to the dollar", (f["till"], books))
    check(num("SELECT skill FROM v4_firm_skill WHERE userid = 3 AND kind = 'garage'") == 5 and num("SELECT amount FROM v3_progress WHERE userid = 3 AND stat = 'shifts'") >= 5, "five days of the trade were learned and five shifts counted")
    look(a, f"/business.php?f={fid}")
    check(firm(fid)["till"] == f["till"] and money(3) == 105000, "looking again pays nothing again")
    # wages first
    sql(f"UPDATE v4_firms SET till = 0, day = {DAY} - 2, size = 1, st = '' WHERE id = {fid}")
    sql("UPDATE v4_firm_staff SET wage = 60000")
    look(a, f"/business.php?f={fid}")
    owed = num("SELECT COALESCE(SUM(amount), 0) FROM v4_firm_owed")
    had = money(3)
    check(owed > 0, "an empty till owes the wage and says so", (owed, had))
    sql(f"UPDATE v4_firms SET till = {owed + 5000} WHERE id = {fid}")
    out = boss(a, fid, do="draw", n=100)
    check("wages" in out and money() == 100000, "the owner cannot draw while wages are owed", (out, money(), sql("SELECT delta, page, note FROM v3_ledger WHERE userid = 2 ORDER BY id DESC LIMIT 4")))
    out = boss(a, fid, do="put", n=1000)
    check(num("SELECT COUNT(*) FROM v4_firm_owed") == 0 and money(3) == had + owed and firm(fid)["till"] == 6000, "the next money in the till pays them first, in full", (out, money(3), had, owed))
    state(fid, arrears=0)
    out = boss(a, fid, do="draw", n=1000)
    check("stay in the till" in out, "a day's wages stay in the till", out)
    # left alone
    sql(f"UPDATE v4_firms SET till = 100000, day = {DAY} - 40, tended = {DAY} - 40, size = 3 WHERE id = {fid}")
    look(a, f"/business.php?f={fid}")
    f = firm(fid)
    check(f["state"] == "quiet" and f["size"] == 3 and f["till"] >= 0 and num("SELECT COUNT(*) FROM v4_firm_staff") == 0, "after a month with nobody there the shutters come down, and nothing built is lost", f["state"])
    out = boss(a, fid, do="wake")
    check(firm(fid)["state"] == "open", "and go up again when asked", out)


def people(srv, all_, a, b, c):
    fresh(100000)
    fid = make(2, "garage", 500000, size=3, hiring="'Hands wanted'")
    other = make(4, "laundry", 500000)
    desk = counter()
    check("Hands wanted" in look(b, "/firms.php"), "a company with a card in the window is listed")
    act(b, f"/firms.php?f={fid}", do="ask", n=fid, post="mechanic", x=99999999)
    act(b, f"/firms.php?f={fid}", do="ask", n=fid, post="king", x=100)
    act(a, "/firms.php?t=post", token_page=desk, do="ask", n=fid, post="mechanic", x=100)
    check(num("SELECT COUNT(*) FROM v4_firm_asks") == 0, "a wage out of reason, a post that is not there, and your own company: refused")
    act(b, f"/firms.php?f={fid}", do="ask", n=fid, post="mechanic", x=1500)
    ask = num("SELECT id FROM v4_firm_asks")
    out = boss(a, fid, do="hire", n=ask, x=1)
    check(num("SELECT COUNT(*) FROM v4_firm_staff") == 0, "the wage cannot be changed on the way through", out)
    act(b, f"/firms.php?f={other}", do="ask", n=other, post=json.loads(subprocess.run(["php", "-r", "require 'engine/mods/FirmKinds.php'; echo json_encode(array_key_first(MCC_FIRMS['laundry']['posts']));"], cwd=ROOT, capture_output=True, text=True).stdout), x=500)
    ask2 = num(f"SELECT id FROM v4_firm_asks WHERE firm = {other}")
    out = together([(s, f"/business.php?f={fid}", {"do": "hire", "f": fid, "n": ask, "x": 1500}) for s in all_] + [(c, f"/business.php?f={other}", {"do": "hire", "f": other, "n": ask2, "x": 500})])
    check(num("SELECT COUNT(*) FROM v4_firm_staff") == 1, "two companies saying yes to one player at once: one post", out)
    sql("DELETE FROM v4_firm_staff")
    sql("DELETE FROM v4_firm_asks")
    boss(a, fid, do="invite", who="player2", post="mechanic", x=1500)
    check("They want you" in look(b, "/firms.php?t=post"), "an invitation arrives, with its terms")
    inv = num("SELECT id FROM v4_firm_asks")
    act(c, "/firms.php?t=post", token_page=desk, do="accept", n=inv, x=1500)
    act(b, "/firms.php?t=post", do="accept", n=inv, x=9999)
    check(num("SELECT COUNT(*) FROM v4_firm_staff") == 0, "nobody can accept for somebody else, or at another wage")
    act(b, "/firms.php?t=post", do="accept", n=inv, x=1500)
    check(sql("SELECT userid, firm, wage FROM v4_firm_staff") == [["3", str(fid), "1500"]], "a yes is a post, at that wage")
    boss(a, fid, do="raise", n=3, x=1200)
    check(num("SELECT wage FROM v4_firm_staff") == 1500, "a wage cannot be cut without being asked")
    boss(a, fid, do="raise", n=3, x=1800)
    check(num("SELECT wage FROM v4_firm_staff") == 1800, "but it can be raised")
    # a manager
    ver = firm(fid)["ver"]
    act(b, "/business.php", token_page="/business.php?new", do="dials", f=fid, v=ver, upkeep=0)
    check(num(f"SELECT upkeep FROM v4_firms WHERE id = {fid}") == 1, "somebody who only works there cannot touch the dials")
    boss(a, fid, do="manager", n=3)
    before = firm(fid)
    out = boss(b, fid, do="dials", upkeep=2)
    check(num(f"SELECT upkeep FROM v4_firms WHERE id = {fid}") == 2, "a manager can", (out, before))
    for post in ({"do": "draw", "n": 1000}, {"do": "put", "n": 1000}, {"do": "build", "k": "size"}, {"do": "close", "sure": 1}, {"do": "forsale", "n": 1}, {"do": "wash", "n": 2}, {"do": "rough", "n": 1},
                 {"do": "raise", "n": 3, "x": 5000}, {"do": "manager", "n": 4}, {"do": "fire", "n": 3}, {"do": "rename", "name": "Mine now"}, {"do": "deal", "k": other, "n": 1, "x": 1}):
        boss(b, fid, **post)
    now = firm(fid)
    check(all(now[k] == before[k] for k in ("till", "size", "state", "ask", "manager", "owner")) and money(3) == 100000 and num("SELECT wage FROM v4_firm_staff") == 1800 and num(f"SELECT wash + rough FROM v4_firms WHERE id = {fid}") == 0,
          "and can touch neither the money, the building, the papers nor anybody's wage, their own first of all", now)
    out = boss(b, fid, do="invite", who="player3", post="mechanic", x=5000)
    check(num("SELECT COUNT(*) FROM v4_firm_asks") == 0, "nor promise a friend a fortune", out)
    # leaving
    sql(f"UPDATE v4_firm_staff SET since = {NOW} - 900000")
    had, t = money(3), firm(fid)["till"]
    sixes = []
    for _ in range(3):
        s = Session(srv.base)
        s.login("player2", "playerpass2")
        sixes.append((s, "/firms.php?t=post", {"do": "leave"}))
    out = together(sixes)
    paid = money(3) - had
    check(num("SELECT COUNT(*) FROM v4_firm_staff") == 0 and 0 <= paid <= 1800 and t - firm(fid)["till"] == paid and firm(fid)["manager"] == 0 and sum("walked out" in x for x in out) == 1, "leaving three times at once: gone once, paid to the hour once, no longer manager", (out, paid))


def trade(srv, all_, a, b, c):
    fresh(100000)
    brew = make(3, "brewery", 1000000)
    club = make(2, "club", 1000000)
    look(a, f"/business.php?f={club}&t=trade")
    look(b, f"/business.php?f={brew}")
    boss(b, brew, do="dials", upkeep=1)                    # fills in what a company keeps
    state(brew, stock={"beer": 1000})
    price = json.loads(one(f"SELECT prices FROM v4_firm_days WHERE day = {DAY}"))["beer"]
    total = int(price * 100)
    beer = lambda f: int(firm(f)["st"].get("stock", {}).get("beer", 0))  # noqa: E731
    boss(b, brew, do="deal", k=club, n=5000, x=total * 50)
    boss(b, brew, do="deal", k=club, n=100, x=1)
    boss(b, brew, do="deal", k=club, n=100, x=total * 3)
    check(num("SELECT COUNT(*) FROM v4_firm_deals") == 0 and beer(brew) == 1000, "a contract needs the goods and a price somewhere near the day's: no gifts, no fortunes")
    out = boss(b, brew, do="deal", k=club, n=100, x=total)
    did = num("SELECT id FROM v4_firm_deals")
    check(beer(brew) == 900, "the seller's 100 barrels are set aside at once", out)
    boss(a, club, do="deal_take", n=did, x=total - 1)
    act(c, "/business.php", token_page="/business.php?new", do="deal_take", n=did, x=total)
    check(beer(club) == 0, "only the other owner can sign, and only at the price shown")
    calls = [(s, f"/business.php?f={club}&t=trade", {"do": "deal_take", "f": club, "n": did, "x": total}) for s in all_] + [(b, f"/business.php?f={brew}&t=trade", {"do": "deal_no", "f": brew, "n": did})]
    out = together(calls)
    signed = sum("Signed" in x for x in out)
    goods, tills = (beer(brew), beer(club)), (firm(brew)["till"], firm(club)["till"])
    check((signed, goods, tills) in ((1, (900, 100), (1000000 + total, 1000000 - total)), (0, (1000, 0), (1000000, 1000000))), "six signatures and a withdrawal at once: either one sale or none, goods and money both", (out, goods, tills))
    out = boss(a, club, do="deal", k=brew, n=100, x=total)
    did = num("SELECT MAX(id) FROM v4_firm_deals")
    t = firm(club)["till"]
    check(t == tills[1] - total, "a buyer's money is set aside at once", out)
    sql(f"UPDATE v4_firm_deals SET until = {NOW} - 5 WHERE id = {did}")
    pages = [threading.Thread(target=lambda s=s: s.get("/firms.php")) for s in all_]
    [p.start() for p in pages]
    [p.join() for p in pages]
    check(firm(club)["till"] == tills[1] and one(f"SELECT state FROM v4_firm_deals WHERE id = {did}") == "off", "a contract nobody signs ends by itself and gives it back, once")
    # rough business
    rival = make(4, "club", 1000000)
    boss(a, club, do="hit", n=rival)
    check(num("SELECT COUNT(*) FROM v4_firm_hits") == 0, "nobody can be touched who has not chosen it")
    boss(a, club, do="rough", n=1)
    boss(a, club, do="hit", n=rival)
    check(num("SELECT COUNT(*) FROM v4_firm_hits") == 0, "one of the two is not enough")
    boss(c, rival, do="rough", n=1)
    out = together([(s, f"/business.php?f={club}&t=trade", {"do": "hit", "f": club, "n": rival}) for s in all_])
    r = firm(rival)
    check(num("SELECT COUNT(*) FROM v4_firm_hits") == 1 and r["size"] == 1 and r["till"] >= 1000000 - 60000, "six raids at once: one, and it cost less than a day's takings and nothing built", (out, r["till"]))
    boss(a, club, do="hit", n=rival)
    check(num("SELECT COUNT(*) FROM v4_firm_hits") == 1, "and not again for three days")


def selling(srv, all_, a, b, c):
    fresh(1000000)
    fid = make(2, "garage", 50000)
    desk = counter()
    act(b, f"/firms.php?f={fid}", do="offer", n=fid, x=300000)
    check(money(3) == 1000000, "a company that is not for sale takes no offers")
    boss(a, fid, do="forsale", n=300000)
    act(a, "/firms.php", token_page=desk, do="offer", n=fid, x=300000)
    act(b, f"/firms.php?f={fid}", do="offer", n=fid, x=99000000)
    check(num("SELECT COUNT(*) FROM v4_firm_offers") == 0, "you cannot buy your own, or with money you do not carry")
    s3 = Session(srv.base)
    s3.login("player2", "playerpass2")
    out = together([(s, f"/firms.php?f={fid}", {"do": "offer", "n": fid, "x": 300000}) for s in (b, s3)])
    check(money(3) == 700000 and num("SELECT COUNT(*) FROM v4_firm_offers WHERE state = 'open'") == 1, "an offer is money down, once", out)
    act(c, f"/firms.php?f={fid}", do="offer", n=fid, x=250000)
    oid = num("SELECT id FROM v4_firm_offers WHERE buyer = 3")
    out = boss(a, fid, do="offer_take", n=oid, x=400000)
    check(firm(fid)["owner"] == 2, "the seller signs for the figure they were shown or not at all", out)
    calls = [(s, f"/business.php?f={fid}&t=office", {"do": "offer_take", "f": fid, "n": oid, "x": 300000}) for s in all_] + [(b, f"/firms.php?f={fid}", {"do": "unoffer", "n": oid, "f": fid})]
    out = together(calls)
    f = firm(fid)
    sold = f["owner"] == 3 and money(2) == 1350000 and money(3) == 700000 and money(4) == 1000000 and f["till"] == 0
    back = f["owner"] == 2 and money(2) == 1000000 and money(3) == 1000000
    check(sold or back, "six signatures and the buyer taking the money back, all at once: sold once with everybody else repaid, or not sold", (out, f["owner"], f["till"], money(2), money(3), money(4)))
    fresh(1000000)
    fid = make(2, "garage", 50000, size=2)
    sql(f"UPDATE v4_firms SET ask = 100000 WHERE id = {fid}")
    act(c, f"/firms.php?f={fid}", do="offer", n=fid, x=100000)
    boss(a, fid, do="close")
    check(firm(fid)["state"] == "open", "closing for good needs the box ticked")
    value = int(140000 * 1.4 * 0.5)
    out = together([(s, f"/business.php?f={fid}&t=office", {"do": "close", "f": fid, "sure": 1}) for s in all_])
    check(firm(fid)["state"] == "closed" and money() == 1000000 + 50000 + value and money(4) == 1000000, "six closings at once: paid once, the till and half of what was built, and the offer on it goes back", (out, money() - 1050000, value, money(4)))
    act(a, "/business.php?new&k=stand", do="open", kind="stand", name="Again")
    check(num("SELECT COUNT(*) FROM v4_firms WHERE owner = 2") == 1, "and something else can be opened the same day")


def rig(srv, all_, a, b, c):
    fresh(1000000)
    fid = make(2, "rig", 20000000, cls=2)
    other = make(3, "rig", 20000000, cls=2)
    page = f"/business.php?f={fid}&t=sea"
    look(b, f"/business.php?f={other}&t=sea")
    sql("UPDATE v4_firm_plots SET size = 313007 + (id % 400) * 1009 WHERE state = 'open'")       # a nearly dry one holds a number that could be anything's
    body = look(a, page)
    plots = sql("SELECT id, size FROM v4_firm_plots WHERE state = 'open' ORDER BY id")
    check(len(plots) == 12 and not any(re.search(rf"\b{int(p[1]):,}\b", body) or f"'{p[1]}'" in body for p in plots), "twelve plots on the chart, and what is under them is nowhere on the page")
    p = int(plots[0][0])
    boss(a, fid, do="survey", n=p)
    check("reading" in look(a, page) and num(f"SELECT `reads` FROM v4_firm_surveys WHERE firm = {fid}") == 1 and num(f"SELECT COUNT(*) FROM v4_firm_surveys WHERE firm = {other}") == 0, "a survey is a reading, for whoever paid for it")
    out = together([(s, page, {"do": "lease", "f": fid, "n": p}) for s in all_] + [(b, f"/business.php?f={other}&t=sea", {"do": "lease", "f": other, "n": p})])
    t = (firm(fid)["till"], firm(other)["till"])
    check(num(f"SELECT COUNT(*) FROM v4_firm_plots WHERE id = {p} AND state = 'leased'") == 1 and (t[0] < 19950000) != (t[1] < 20000000), "two rigs after one lease at once: one gets it, one pays", (out, t))
    q = int(plots[1][0])
    t = (firm(fid)["till"], firm(other)["till"])
    boss(a, fid, do="bid", n=q, x=3000000)
    boss(b, other, do="bid", n=q, x=3500000)
    check(firm(fid)["till"] == t[0] - 3000000 and firm(other)["till"] == t[1] - 3500000 and "3,500,000" not in look(a, page), "sealed bids are paid in and stay sealed")
    sql(f"UPDATE v4_firm_plots SET opens = {NOW} - 5 WHERE id = {q}")
    pages = [threading.Thread(target=lambda s=s: s.get("/firms.php")) for s in all_]
    [x.start() for x in pages]
    [x.join() for x in pages]
    check(firm(fid)["till"] == t[0] and num(f"SELECT firm FROM v4_firm_plots WHERE id = {q}") == other, "opened once: the highest has the lease, the other has their money", (firm(fid)["till"], t))
    r = int(plots[2][0])
    boss(a, fid, do="lease", n=r)
    out = boss(a, fid, do="spud", n=0, x=q)
    check(firm(fid)["st"]["units"][0]["s"] == "empty", "you cannot drill somebody else's lease", out)
    boss(a, fid, do="spud", n=0, x=r)
    t = firm(fid)["till"]
    out = together([(s, page, {"do": "drill", "f": fid, "n": 0, "k": "steady"}) for s in all_])
    well = firm(fid)["st"]["units"][0]
    paid = t - firm(fid)["till"]
    check(well["s"] == "drill" and well["ready"] > 0 and paid == 160000, "six orders to drill at once: one stage, paid once", (out, paid, well))
    units = firm(fid)["st"]["units"]
    units[0].update(ready=1000)
    state(fid, units=units)
    look(a, page)
    check(firm(fid)["st"]["units"][0]["stage"] == 1, "a stage that is due is done when somebody looks", firm(fid)["st"]["units"][0])
    units[0].update(s="kick", ready=num(f"SELECT {NOW}") + 9999, stage=3)
    state(fid, units=units)
    check("has kicked" in look(a, f"/business.php?f={fid}"), "a kick is the first thing on the page")
    out = together([(s, page, {"do": "kick", "f": fid, "n": 0, "k": "shut"}) for s in all_])
    check(firm(fid)["st"]["units"][0]["s"] in ("drill", "blown") and sum(x[:3] == "No " for x in out) == 5, "one decision about it counts", out)


def moved(srv, all_, a, b, c):
    fresh(1000)
    sql(f"INSERT INTO v3_business (userid, kind, level, bought, collected) VALUES (2, 'shop', 3, {NOW} - 99999, {NOW} - 7205), (3, 'casino', 5, {NOW} - 99999, {NOW} - 7205), (4, 'club', 1, {NOW} - 99999, {NOW} - 999999)")
    php = "$s = require 'engine/schema/069-firm-move.php'; include 'config.php'; $c = mysqli_connect($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']); foreach ($s as $q) { for ($i = 0; ; $i++) { try { mysqli_query($c, $q); break; } catch (mysqli_sql_exception $e) { if ($e->getCode() !== 1213 || $i > 8) { throw $e; } usleep(random_int(2000, 20000)); } } }"      # 1213, undone whole because two waited for each other, is sent again as class database does
    procs = [subprocess.Popen(["php", "-r", php], cwd=ROOT) for _ in range(3)]
    codes = [p.wait() for p in procs]
    rows = sql("SELECT owner, kind, size, till FROM v4_firms ORDER BY owner")
    check(codes == [0, 0, 0] and len(rows) == 3, "the old businesses become companies once, however often the step is run", (codes, rows))
    scale = [1, 1.4, 1.95, 2.7, 3.7]
    price = {"stand": 25000, "garage": 140000, "club": 1000000, "casino": 14000000}
    paid = {"2": 200000, "3": 30000000, "4": 2500000}
    waiting = {"2": int(125 * 1.4) * 2, "3": int(8500 * 1.8) * 2, "4": 2400 * 24}
    worth = {r[0]: price[r[1]] * scale[int(r[2]) - 1] + float(r[3]) for r in rows}
    check(all(worth[u] >= paid[u] + (waiting[u] if u != "3" else 0) - 1 for u in paid) if worth["3"] < 30000000 else all(worth[u] >= paid[u] for u in paid), "each is worth at least what was paid for the old one", (rows, worth))
    fid = num("SELECT id FROM v4_firms WHERE owner = 2")
    body = look(a, "/business.php")
    check("Your old business is a company now" in body and "The Corner Stand" in body, "and its owner is told so")
    boss(a, fid, do="close", sure=1)
    subprocess.run(["php", "-r", php], cwd=ROOT)
    check(num("SELECT COUNT(*) FROM v4_firms WHERE owner = 2") == 0, "one that has been closed does not come back when the step is run again")


def pages(srv, all_, a, b, c):
    fresh(1000000)
    most = {}

    def count(s, path):
        body = look(s, path)
        most[path] = int(re.search(r"(\d+) queries", body).group(1))
        check(not re.search(r"[\x80-\xff]", body), f"{path}: plain characters only") if re.search(r"[\x80-\xff]", body) else None
    kinds = json.loads(subprocess.run(["php", "-r", "require 'engine/mods/FirmKinds.php'; echo json_encode(array_map(fn ($k) => $k['class'], MCC_FIRMS));"], cwd=ROOT, capture_output=True, text=True).stdout)
    for kind, cls in kinds.items():
        sql("DELETE FROM v4_firms")
        fid = make(2, kind, 900000, cls=cls, size=6, rough=1, ask=5000, hiring="'<script>x</script>'")
        r = make(3, kind, 900000, cls=cls, size=2, rough=1)
        sql(f"INSERT INTO v4_firm_guards (by_firm, on_firm, price, until) VALUES ({r}, {fid}, 100, {NOW} + 999)")
        sql(f"INSERT INTO v4_firm_deals (seller, buyer, good, qty, total, by_seller, at, until) VALUES ({r}, {fid}, 'oil', 1, 1, 1, {NOW}, {NOW} + 999)")
        look(b, f"/firms.php?f={fid}")
        look(a, f"/business.php?f={fid}" + ("&t=sea" if kind == "rig" else ""))
        for t in ("floor", "work", "crew", "trade") if kind != "rig" else ("floor", "work", "sea", "crew", "books", "trade", "office"):
            count(a, f"/business.php?f={fid}&t={t}")
        assert "<script>x" not in look(b, f"/firms.php?f={fid}") + look(b, "/firms.php")
    count(b, f"/firms.php?f={fid}")
    for t in ("hiring", "all", "sale", "post"):
        count(b, f"/firms.php?t={t}")
    count(c, "/business.php")
    check(max(most.values()) <= 24, "every page of every kind opens, in 24 queries or fewer", sorted(most.items(), key=lambda x: -x[1])[:6])


def hosts(srv, six, a, b, c):
    print("Other people's servers")
    fid = num("SELECT id FROM v4_firms WHERE owner = 2 AND kind IN ('stand', 'cart', 'garage', 'laundry') AND state = 'open' LIMIT 1")
    if not fid:
        sql(f"INSERT INTO v4_firms (owner, manager, kind, class, name, city, opened, tended, day, cond, morale, st) VALUES (2, 0, 'garage', 1, 'Long Numbers', 1, {NOW}, {DAY}, {DAY}, 800, 60, '')")
        fid = num("SELECT MAX(id) FROM v4_firms")
    whole = "SELECT COUNT(*) FROM v4_firm_days WHERE prices LIKE '%}'"
    body = look(a, f"/business.php?f={fid}&t=work")
    check(num("SELECT MAX(LENGTH(prices)) FROM v4_firm_days") < 400 and num(whole) >= 25, "a server that writes numbers out in full does not fill the price list", sql("SELECT day, LENGTH(prices) FROM v4_firm_days ORDER BY day DESC LIMIT 4"))
    good = num(whole)
    sql("UPDATE v4_firm_days SET prices = LEFT(prices, 100) WHERE prices <> ''")
    for tab in ("work", "floor", "trade", "books"):
        body = look(a, f"/business.php?f={fid}&t={tab}")
    check("lights went out" not in body and num(whole) >= min(good, 30), "price lists that were cut short are written again", (good, num(whole)))
    check("class='prices'" in look(a, f"/business.php?f={fid}&t=work"), "and the prices are back on the page")


def main():
    # some hosts write 56.98 as 56.97999999999999687361196265555918216705322265625: everything here is played on one of those
    ini = tempfile.mkdtemp(prefix="mcc-ini-")
    with open(os.path.join(ini, "host.ini"), "w") as out:
        out.write("serialize_precision = 100\nprecision = 17\n")
    os.environ["PHP_INI_SCAN_DIR"] = os.environ.get("PHP_INI_SCAN_DIR", "") + ":" + ini
    with Server(int(os.environ.get("MCC_TEST_PORT", 8834))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        a, b, c = [Session(srv.base) for _ in range(3)]
        check(all(s.login(f"player{i + 1}", f"playerpass{i + 1}")[0] for i, s in enumerate((a, b, c))), "three players log in")
        a.get("/index.php")                       # the first page a new game shows brings its tables up to date
        six = [a] + [Session(srv.base) for _ in range(5)]
        for s in six[1:]:
            s.login("player1", "playerpass1")
        only = sys.argv[1:]
        for part in (opening, till, nights, people, trade, selling, rig, moved, hosts, pages):
            if only and part.__name__ not in only:
                continue
            try:
                part(srv, six, a, b, c)
            except Exception as e:                    # noqa: BLE001
                import traceback
                check(False, f"{part.__name__} ran to the end", repr(e) + traceback.format_exc()[-300:])
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
