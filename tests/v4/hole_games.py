#!/usr/bin/env python3
"""Money and places that could be had for nothing, or lost for nothing: selling and closing a company, getting up from a card table, sealed
bids, spies coming home, and the Corner's offers, prices and matches. The last three are in tests/v4/hole_games_engine.php."""
import base64
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
PRICE = 5000000


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(float(one(query) or 0))


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(nothing said)"


def field(body, name):
    m = re.search(rf"name='{name}' value='([^']*)'", body) or re.search(rf"data-{name}='([^']+)'", body)
    return m.group(1) if m else ""


def act(s, page, **post):
    body = s.get(page)[2]
    assert field(body, "verf"), "no form to take a token from on " + page
    code, _, body = s.get(page, {"v": field(body, "v"), **post, "verf": field(body, "verf")})
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body and "<b>Fatal" not in body, body[-600:]
    return said(body)


# ---- companies -------------------------------------------------------------------------------------------------------
def firm(fid):
    r = sql(f"SELECT IFNULL(owner, 0), state, till, manager, TO_BASE64(st) FROM v4_firms WHERE id = {fid}")[0]
    return {"owner": int(r[0]), "state": r[1], "till": int(r[2]), "manager": int(r[3]), "st": json.loads(base64.b64decode(r[4].replace("\\n", "")) or "{}")}


def state(fid, **changes):
    st = firm(fid)["st"]
    st.update(changes)
    sql(f"UPDATE v4_firms SET st = 0x{json.dumps(st).encode().hex()} WHERE id = {fid}")


def company(a, till=1000000, kind="brewery", **st):
    """player1's, for sale; nobody else has one"""
    for t in ("firms", "firm_offers", "firm_books", "firm_staff", "firm_owed", "firm_deals", "firm_log"):
        sql(f"DELETE FROM v4_{t}")
    sql("DELETE FROM events")
    sql("UPDATE users SET money = 20000000, level = 50, exp = 0, location = 1, jail = 0, hospital = 0 WHERE userid IN (2, 3)")
    today = num("SELECT FLOOR(UNIX_TIMESTAMP(DATE(NOW())) / 86400 + 0.5)")
    sql(f"INSERT INTO v4_firms (owner, class, kind, name, opened, till, day, tended, size, st, ask, city) VALUES (2, 1, '{kind}', 'Sold As Seen', {NOW} - 864000, {till}, {today} - 1, {today}, 1, '', {PRICE}, 1)")
    fid = num("SELECT MAX(id) FROM v4_firms")
    a.get(f"/business.php?f={fid}")                             # the machines are put in
    if st:
        state(fid, **st)
    return fid


def boss(a, fid, **post):
    return act(a, f"/business.php?f={fid}&t=work", f=fid, **post)


def offer(b, fid):
    act(b, f"/firms.php?f={fid}", do="offer", n=fid, x=PRICE)
    return num(f"SELECT IFNULL(MAX(id), 0) FROM v4_firm_offers WHERE firm = {fid} AND state = 'open'")


def take(a, fid, n):
    return boss(a, fid, do="offer_take", n=n, x=PRICE)


def goods(a, b):
    fid = company(a, stock={"beer": 3000, "grain": 5000})
    n = offer(b, fid)
    check(n > 0 and money(3) == 20000000 - PRICE, "an offer for a company with a full store")
    boss(a, fid, do="sell")
    check(firm(fid)["st"]["stock"].get("beer", 0) == 0 and firm(fid)["till"] > 1000000, "the owner sells what is in it", firm(fid)["st"]["stock"])
    out = take(a, fid, n)
    check(firm(fid)["owner"] == 2 and "not what it was" in out, "and the offer does not stand for an empty one", out)

    # what a few nights do to a store is not that
    fid = company(a, stock={"beer": 3000, "grain": 5000})
    n = offer(b, fid)
    room = num_room(fid)
    state(fid, stock={"beer": 3200, "grain": 5000 - room // 4})
    out = take(a, fid, n)
    check(firm(fid)["owner"] == 3, "three days of brewing and the offer still stands", (out, room))
    fid = company(a, stock={"beer": 3000, "grain": 5000})
    n = offer(b, fid)
    seen = json.loads(one(f"SELECT CONVERT(crew USING utf8mb4) FROM v4_firm_offers WHERE id = {n}") or "{}") if has("crew") else {}
    if seen:
        seen.pop("stock", None)
        sql(f"UPDATE v4_firm_offers SET crew = 0x{json.dumps(seen).encode().hex()} WHERE id = {n}")
    state(fid, stock={})
    take(a, fid, n)
    check(firm(fid)["owner"] == 3, "an offer from before the goods were written down is taken as it was")

    # what a place uses goes in the nights, and the better it does the more of it. Nobody can sell that out of the store
    for kind, good in (("cart", "meat"), ("stand", "papers"), ("garage", "metal")):
        fid = company(a, kind=kind)
        room = num_room(fid)
        state(fid, stock={good: room})
        n = offer(b, fid)
        state(fid, stock={good: room * 2 // 5})
        out = take(a, fid, n)
        check(n > 0 and room > 9 and firm(fid)["owner"] == 3, f"a {kind} that has done well for three nights is sold as offered for", (out, room))
    # and a maker that sells a little by hand is not
    fid = company(a)
    room = num_room(fid, ", true")
    state(fid, stock={"beer": room, "grain": 100}, floor=room * 7 // 10)
    n = offer(b, fid)
    boss(a, fid, do="sell")
    left = firm(fid)["st"]["stock"].get("beer", 0)
    out = take(a, fid, n)
    check(left == room * 7 // 10 and firm(fid)["owner"] == 2 and "not what it was" in out, "a store the owner has sold a third of is not the one that was offered for", (left, room, out))
    n = act(b, f"/firms.php?f={fid}", do="unoffer", n=n) and offer(b, fid)
    out = take(a, fid, n)
    check(firm(fid)["owner"] == 3, "somebody who offers for what is left has it", out)


def has(column):
    return bool(sql(f"SHOW COLUMNS FROM v4_firm_offers LIKE '{column}'"))


BOOT = ("global $db; $MCC_BOOT = 'public'; $_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => 'localhost']; $_SERVER['PHP_SELF'] = '/test.php'; require 'engine/boot.php'; ")


def num_room(fid, makes=""):
    r = subprocess.run(["php", "-r", BOOT +
                        f"echo firm_store_room(firm_get({fid}){makes});"], cwd=ROOT, capture_output=True, text=True)
    return int(r.stdout)


def rent(a, b):
    fid = company(a, arrears=400000)
    n = offer(b, fid)
    before = money()
    out = take(a, fid, n)
    check(firm(fid)["owner"] == 2 and money() == before and "rent is behind" in out, "a company is not sold with the rent behind and the till in your pocket", out)
    state(fid, arrears=0)
    take(a, fid, n)
    check(firm(fid)["owner"] == 3 and money() == before + PRICE + 1000000, "once it is paid the sale goes through, with what is in the till", (firm(fid)["owner"], money() - before))

    fid, before = company(a), money()
    boss(a, fid, do="close", sure=1)
    clear = money() - before
    fid, before = company(a, arrears=400000), money()
    page = a.get(f"/business.php?f={fid}&t=office")[2]
    boss(a, fid, do="close", sure=1)
    check(firm(fid)["state"] == "closed" and clear > 1000000 and money() - before == clear - 400000, "closing down pays the rent that is behind first", (clear, money() - before))
    check(num(f"SELECT SUM(fees) FROM v4_firm_books WHERE firm = {fid}") == 400000 and "comes out of that first" in page, "it is in the books, and the page says so beforehand")
    fid, before = company(a, till=0, arrears=90000000), money()
    boss(a, fid, do="close", sure=1)
    check(money() == before and firm(fid)["state"] == "closed", "and somebody who owes more than it is all worth leaves with nothing, and no less", money() - before)


def own_hand(a, b):
    def hired(till):
        fid = company(a, till=till)
        sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES (3, {fid}, 'brewer', 8640000, {NOW} - 864000)")      # a hundred dollars a second: there is something to pay at any hour of the day
        sql(f"UPDATE v4_firms SET manager = 3 WHERE id = {fid}")
        return fid
    fid = hired(20000000)
    n = offer(b, fid)
    had, theirs = money(), money(3)
    out = take(a, fid, n)
    wage = money(3) - theirs
    check(firm(fid)["owner"] == 3 and wage > 0 and num("SELECT COUNT(*) FROM v4_firm_staff") == 0 and firm(fid)["manager"] == 0, "somebody who buys the company they work for is paid to the hour first", (out, wage))
    check(money() - had == PRICE + 20000000 - wage and num(f"SELECT SUM(wages) FROM v4_firm_books WHERE firm = {fid}") == wage, "out of the till, and not a dollar more or less", (money() - had, wage))
    fid = hired(0)
    n = offer(b, fid)
    had = money(), money(3)
    out = take(a, fid, n)
    check(firm(fid)["owner"] == 2 and (money(), money(3)) == had and num("SELECT COUNT(*) FROM v4_firm_staff") == 1, "with nothing in the till to pay them the papers are not signed, and they still have their post", out)


# ---- the card rooms --------------------------------------------------------------------------------------------------
def table(tid):
    r = sql(f"SELECT step, HEX(state), HEX(secret) FROM v4_tables WHERE id = {tid}")[0]
    return {"step": int(r[0]), "s": json.loads(bytes.fromhex(r[1])), "x": json.loads(bytes.fromhex(r[2]) or "[]")}


def seated(*who):
    """everybody at one table in the Kitchen, with a hand under way"""
    for t in ("tables", "table_chairs", "table_regulars", "table_people", "table_flow", "table_hands", "table_hand_of", "table_markers", "backroom_days", "backroom_players", "marks"):
        sql(f"DELETE FROM v4_{t}")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0, exp = 0, lastip = '127.0.0.1', lastip_login = '127.0.0.1'")
    for medal in ("pots_10", "pots_500"):
        sql(f"INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, '{medal}', 1 FROM users")
    for s in who:
        act(s, "/cardroom.php", do="sit", room="k", buy=1000)
    tid = num("SELECT table_id FROM v4_table_chairs WHERE userid = 2")
    for _ in range(80):
        t = table(tid)
        seats = {p["id"]: n for n, p in enumerate(t["s"]["seats"]) if p and p["k"] == "u"}
        if t["s"]["next"] == "act" and len(seats) == len(who) and all(t["s"]["seats"][n]["in"] for n in seats.values()):
            return tid, t, seats
        tick(who[0], tid)
    raise AssertionError("no hand was dealt")


def tick(s, tid):
    sql(f"UPDATE v4_tables SET due = ROUND(UNIX_TIMESTAMP(NOW(3)) * 1000) - 5 WHERE id = {tid} AND due > 0")
    s.get(f"/cardroom_live.php?table={tid}&step=0")


def over(tid, t, alive, board=5):
    """the betting is over and the pot is about to be paid: everybody has 300 in it, those in `alive` have 700 in front of them and cards"""
    s, x = t["s"], t["x"]
    s.update({"next": "show", "turn": -1, "run": 0, "street": 3, "to": 0, "end": None})
    for n, p in enumerate(s["seats"]):
        if p:
            p.update({"in": 1, "fold": 0 if n in alive else 1, "bet": 0, "put": 300, "chips": 700})
    used = {c for h in (x["hole"].values() if isinstance(x["hole"], dict) else x["hole"]) if h for c in h}
    s["board"] = [c for c in range(52) if c not in used][:board]
    s["board_at"] = [0] * len(s["board"])
    sql(f"UPDATE v4_tables SET state = 0x{json.dumps(s).encode().hex()}, secret = 0x{json.dumps(x).encode().hex()}, due = ROUND(UNIX_TIMESTAMP(NOW(3)) * 1000) + 60000 WHERE id = {tid}")
    return 1000 * sum(1 for p in s["seats"] if p)


def end(s, tid):
    """the pot is paid and the next hand is about to be dealt; returns the table as the pot was paid"""
    tick(s, tid)
    t = table(tid)
    tick(s, tid)
    return t


def chips(t):
    return sum(p["chips"] for p in t["s"]["seats"] if p) + t["s"]["rake"]


def cards(a, b):
    tid, t, at = seated(a)
    page = f"/cardroom.php?table={tid}"
    total = over(tid, t, [at[2]], 0)
    pot = total - 700 * (total // 1000)
    before = money()
    out = act(a, page, do="leave")
    check("When this hand is over" in out, "everybody else has folded, and you ask to get up before the pot is pushed over", out)
    paid = end(a, tid)
    check(money() - before == 700 + pot, "your chips and the pot are yours", (money() - before, 700 + pot))
    check(chips(paid) == total, "every chip is somewhere", (chips(paid), total))
    check(num("SELECT COUNT(*) FROM v4_table_chairs WHERE userid = 2") == 0 and "You leave with" in a.get("/cardroom.php")[2], "and you are up from the table")

    tid, t, at = seated(a, b)
    page = f"/cardroom.php?table={tid}"
    total = over(tid, t, [at[2], at[3]])
    before = money() + money(3)
    act(a, page, do="leave")
    act(b, page, do="leave")
    act(b, page, do="leave")
    paid = end(a, tid)
    got = money() + money(3) - before
    others = 700 * (total // 1000 - 2)
    check(got == total - others - paid["s"]["rake"] and chips(paid) == total, "two with cards who get up together before they are turned over: the pot goes to the better hand, and is not lost", (got, total, others, paid["s"]["rake"], chips(paid)))
    check(num("SELECT COUNT(*) FROM v4_table_chairs") == 0, "and both chairs are empty")

    tid, t, at = seated(a, b)
    page = f"/cardroom.php?table={tid}"
    total = over(tid, t, [at[2]], 0)
    before = money(), money(3)
    act(b, page, do="leave")                                    # folded: up at once
    check(money(3) - before[1] == 700, "somebody who has folded gets up at once with their chips", money(3) - before[1])
    act(a, page, do="leave")
    paid = end(a, tid)
    check(money() - before[0] == 700 + total * 3 // 10 and chips(paid) + 700 == total, "and what they had put in is still in the pot for the one who won it", (money() - before[0], chips(paid), total))

    # a hand that can still act is folded, as ever, and the last one left has the pot although they leave as well
    tid, t, at = seated(a, b)
    page = f"/cardroom.php?table={tid}"
    total = over(tid, t, [at[2], at[3]])
    t = table(tid)
    t["s"].update({"next": "act", "turn": at[3]})
    sql(f"UPDATE v4_tables SET state = 0x{json.dumps(t['s']).encode().hex()} WHERE id = {tid}")
    before = money(), money(3)
    act(b, page, do="leave")
    act(a, page, do="leave")
    paid = end(a, tid)
    rake = paid["s"]["rake"]
    check(money(3) - before[1] == 700 and money() - before[0] == 700 + total * 3 // 10 - rake and chips(paid) + 700 == total, "one folds by getting up, the other gets up after them: the pot is paid", (money(3) - before[1], money() - before[0], rake, chips(paid), total))


def lists(a):
    """what a page is asked to do, sent as a list"""
    sql("DELETE FROM v4_faults")
    said_ = []
    # somebody who is up at this hour, wherever that is: half the city is asleep at three in the morning
    who, city = subprocess.run(["php", "-r", BOOT + "foreach (array_filter(souls_people(), fn (array $p): bool => souls_about($p, (int)$p['city'])) as $id => $p) { exit($id . ' ' . $p['city']); }"], cwd=ROOT, capture_output=True, text=True).stdout.split()
    was = num("SELECT location FROM users WHERE userid = 2")
    sql(f"UPDATE users SET location = {city} WHERE userid = 2")
    for page, more in (("/souls.php?who=" + who, {"who": who}), ("/phone.php", {})):
        body = a.get(page)[2]
        token = field(body, "verf")
        code, _, body = a.get(page, {**more, "do[]": "take", "verf": token})
        said_.append((page, token != "", code, "Critical Error" in body or "<b>Warning" in body))
    check(all(x[1:] == (True, 200, False) for x in said_) and num("SELECT COUNT(*) FROM v4_faults") == 0, "a list where one word belongs is nothing, and no fault for staff to read", said_)
    sql(f"UPDATE users SET location = {was} WHERE userid = 2")


def staff_list(srv):
    """and the same for the token of a staff form"""
    sql("DELETE FROM v4_faults")
    s = Session(srv.base)
    ok = s.login("admin", "adminpass1")[0]
    s.get("/index.php")
    code, _, body = s.get("/staff_world.php", {"do": "nothing", "verf[]": "x"})
    check(ok and code == 200 and "Critical Error" not in body and num("SELECT COUNT(*) FROM v4_faults") == 0, "a staff form with a list for its token is refused, and that is all", (ok, code, body[-200:]))


def income():
    """the tool that adds up a day: a big score there is what the game itself pays for one"""
    r = subprocess.run(["php", "tools/dev/income.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    row = lambda name: [int(x.replace(",", "")) for x in re.search(rf"^ *{name} +(.*)$", r.stdout, re.M).group(1).split()]
    at = dict(zip(row("Level"), row("Big scores")))
    code = """foreach (['helpers', 'Bonus', 'mods/ScorePlaces', 'mods/ScoreNight', 'mods/Score'] as $f) { require "engine/{$f}.php"; }
        foreach (MCC_SCORE_JOBS as $job) { echo score_place($job)['level'], ' ', score_stake($job) * 86400 / MCC_SCORE_REST, "\\n"; }"""
    haul = [x.split() for x in subprocess.run(["php", "-r", code], cwd=ROOT, capture_output=True, text=True).stdout.splitlines()]
    part = {lv: at[lv] / max([float(x) for n, x in haul if int(n) <= lv] or [1]) for lv in at}
    check(r.returncode == 0 and "Within bounds" in r.stdout, "a day of everything is within its bounds", r.stdout[-300:])
    check(len(haul) == 9 and all((at[lv] == 0) if lv < 6 else 0.12 < part[lv] < 0.5 for lv in at) and part[50] > 0.3, "and a big score is counted there at what the game pays for it", part)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18992))) as srv:
        a, b = Session(srv.base), Session(srv.base)
        check(a.login("player1", "playerpass1")[0] and b.login("player2", "playerpass2")[0], "two players log in")
        [x.get("/index.php") for x in (a, b)]
        goods(a, b)
        rent(a, b)
        own_hand(a, b)
        cards(a, b)
        lists(a)
        staff_list(srv)
        income()
        for page in ("/corner.php", "/corner.php?do=find", "/corner.php?do=nights"):
            body = a.get(page)[2]
            check("Something broke" not in body and "<b>Warning" not in body, f"{page} opens")
        r = subprocess.run(["php", "-d", "display_errors=1", "tests/v4/hole_games_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
        print(r.stdout.strip())
        global failed
        failed += r.stdout.count("FAIL  ")
        check(r.returncode == 0 and "Warning" not in r.stdout, "the parts without a page hold", (r.stdout + r.stderr)[-500:])
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    print("All checks of the closed holes passed." if not failed else f"{failed} FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
