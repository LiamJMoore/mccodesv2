#!/usr/bin/env python3
"""The store over HTTP: ordering, paying (with signed stand-ins for Stripe's messages), gifts, codes, limits, finishing now, and the owner's side.

    python3 tests/v4/patron.py          (or through tests/run.py)

Nobody may ever pay for one thing and get another, get something twice, or get anything without paying. Nothing here
leaves the machine: the development key never calls Stripe. What the browser cannot see is in patron_engine.php.
"""
import hashlib
import hmac
import json
import os
import re
import subprocess
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def bal(what="crystals", uid=2):
    return int(one(f"SELECT {what} FROM users WHERE userid = {uid}"))


def part(body):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body.split('class="page"')[-1]))


def token(s, page, do=None):
    """the token of the form on a page that has this 'do', or of the first form"""
    forms = re.findall(r"<form\b.*?</form>", s.get(page)[2].split('class="page"')[-1], re.S)
    for f in forms:
        m = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)['\"]", f)
        if m and (do is None or f"value='{do}'" in f or f'value="{do}"' in f):
            return m.group(1)
    return "none"


def at_once(jobs):
    gate, out = threading.Barrier(len(jobs)), [None] * len(jobs)

    def go(i):
        gate.wait()
        out[i] = jobs[i]()
    ts = [threading.Thread(target=go, args=(i,)) for i in range(len(jobs))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def clean():
    for t in ("v4_orders", "v4_order_log", "v4_subs", "v4_tokens", "v4_spend_limits", "v4_first_buys", "v4_codes", "v4_code_uses", "v4_store_calls", "v3_perks", "v3_perk_uses", "events", "inventory"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET crystals = 0, money = 1000, donatordays = 0, new_events = 0, jail = 0, hospital = 0, course = 0, cdays = 0, level = 5, energy = 1, brave = 0")


def order(s, good, page="", **over):
    """press Pay at the counter; returns (the page that answers, the newest order as a dict)"""
    counter = s.get(f"/store.php?buy={good}{page}" + (f"&for={over['for']}" if over.get("for") else ""))[2]
    seen = {k: (re.search(rf"name=['\"]{k}['\"] value=['\"]([^'\"]*)", counter.split("class='till'")[-1]) or [0, ""])[1] for k in ("verf", "pence")}
    data = {"do": "order", "buy": good, "for": "me", "adult": "1", "now": "1", "pay": "once", **seen}
    data.update({k: v for k, v in over.items() if v is not None})
    for k in [k for k, v in over.items() if v is None]:
        data.pop(k, None)
    body = s.get("/store.php", data)[2]
    r = sql("SELECT id, ref, pence, currency, state, session_ref, receiver FROM v4_orders ORDER BY id DESC LIMIT 1")
    return body, dict(zip(("id", "ref", "pence", "currency", "state", "session", "receiver"), r[0])) if r else None


def paid(o, **over):
    obj = {"id": "cs_" + o["ref"], "payment_status": "paid", "payment_intent": "pi_" + o["ref"], "amount_total": int(o["pence"]), "currency": o["currency"], "metadata": {"order": o["ref"]}}
    return {"id": "evt_1", "type": "checkout.session.completed", "created": int(time.time()), "data": {"object": dict(obj, **over)}}


def refund(o):
    return {"id": "evt_2", "type": "charge.refunded", "data": {"object": {"id": "ch_1", "payment_intent": "pi_" + o["ref"], "amount": int(o["pence"]), "amount_refunded": int(o["pence"]), "refunded": True}}}


def hook(base, payload, secret="whsec_devonly", t=None, sign=True, change=b""):
    raw = json.dumps(payload).encode()
    t = t or int(time.time())
    sig = hmac.new(secret.encode(), f"{t}.".encode() + raw, hashlib.sha256).hexdigest()
    req = urllib.request.Request(base + "/stripe_webhook.php", data=raw + change, headers={"Stripe-Signature": f"t={t},v1={sig}"} if sign else {})
    try:
        r = urllib.request.urlopen(req, timeout=30)
        return r.status, r.read().decode()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode()


def ordering(s, base):
    print("Ordering and paying")
    clean()
    _, _, body = s.get("/store.php")
    text = part(body)
    prices = re.findall(r"<b>([\d,]+)</b><span>crystals</span><strong>&pound;([\d.]+)</strong>", body)
    rates = [int(n.replace(",", "")) / float(p) for n, p in prices]
    check([p for _, p in prices] == ["1.99", "4.99", "9.99", "19.99", "49.99"] and rates == sorted(rates), "five crystal packs, and the bigger the pack the more crystals to the pound", prices)
    check("data-left" not in body.split('class="page"')[-1] and "onation" not in text and "only" not in text.lower().split("cannot be turned")[0].replace("it is only", ""), "no clock, no 'only a few left', and nothing sold is called a donation")
    check("a pound" in text and "The club" in text and "&pound;11.99" in text, "the club and its prices are on the same page")
    _, _, body = s.get("/store.php?buy=11")
    counter = body.split('class="page"')[-1]
    box = re.search(r"<form class='till'.*?</form>", counter, re.S).group(0)
    check("data-play" not in box and re.findall(r"<input[^>]*checked[^>]*>", box) == ["<input type='radio' name='pay' value='once' checked />"] and "then &pound;5.99 on" in box, "at the counter nothing is ticked beforehand but paying once, and a renewal's price and date are said first")
    for what, over in {"without the form's token": {"verf": "wrong"}, "with a box left unticked": {"adult": None}, "without asking for it to start at once": {"now": None}, "at a made-up price": {"pence": "1"},
                       "for a pack that is not there": {"buy": "9999"}, "for nobody": {"for": "gift", "who": "no such player"}, "for yourself as a gift": {"for": "gift", "who": "player1"}, "with a code nobody made": {"code": "FREEFREE"}}.items():
        order(s, 2, **over)
        check(one("SELECT COUNT(*) FROM v4_orders") == "0", f"no order is made {what}")
    body, o = order(s, 2)
    check("could not be opened" in body and "Nothing has been charged" in body and o["pence"] == "499", "with keys Stripe does not take, the player is told nothing was charged")
    s.get(f"/purchases.php?o={o['ref']}")
    check(bal() == 0, "opening the page people come back to credits nothing")
    e = paid(o)
    bad = [hook(base, e, sign=False), hook(base, e, secret="whsec_wrong"), hook(base, e, t=int(time.time()) - 4000), hook(base, e, change=b" ")]
    check([c for c, _ in bad] == [400] * 4 and bal() == 0, "a message that is unsigned, wrongly signed, old or changed on the way is refused", bad)
    sql("UPDATE v4_goods SET contents = '{\"crystals\":1}' WHERE id = 2")
    sql("UPDATE v4_goods_prices SET pence = 9999 WHERE good = 2")
    check(hook(base, paid(o, amount_total=9999))[1] == "mismatch" and hook(base, paid(o, currency="usd"))[1] == "mismatch" and hook(base, paid(o, metadata={"order": "nope"}))[1] == "unknown" and bal() == 0
          and "but the order is for GBP 4.99" in one("SELECT look FROM v4_orders"), "the wrong sum, the wrong money or no order credits nothing, and staff are told")
    out = sorted(b for _, b in at_once([lambda: hook(base, e) for _ in range(8)]))
    check(out == ["already"] * 7 + ["credited"] and bal() == 135 + 30, "the same payment eight times at once is credited once, as it was ordered and not as the catalogue is now", (out, bal()))
    sql("UPDATE v4_goods SET contents = '{\"crystals\":135}' WHERE id = 2")
    sql("UPDATE v4_goods_prices SET pence = CASE currency WHEN 'gbp' THEN 499 WHEN 'usd' THEN 649 ELSE 599 END WHERE good = 2")
    text = part(s.get(f"/purchases.php?o={o['ref']}")[2])
    check("4.99" in text and "Delivered" in text and "135 crystals" in text and "A matchbox" in part(s.get("/purchases.php")[2]), "there is a receipt", text)
    other = Session(base)
    other.login("player2", "playerpass2")
    check("not one of yours" in part(other.get(f"/purchases.php?o={o['ref']}")[2]), "somebody else's receipt is not shown")
    sql("UPDATE users SET crystals = 100 WHERE userid = 2")
    out = [b for _, b in at_once([lambda: hook(base, refund(o)) for _ in range(5)])]
    check(out.count("refunded") == 1 and bal() == 0 and one("SELECT missing FROM v4_orders") == "35 crystals, 30 crystals of the first-purchase bonus", "a refund takes back what is left, once, and never below nothing", (out, bal(), one("SELECT missing FROM v4_orders")))
    check(hook(base, e)[1] == "refunded" and bal() == 0, "and the payment cannot be played again afterwards")
    # back to where they were
    sql("UPDATE users SET crystals = 0")
    _, o = order(s, 1, "&back=crystalshop.php", back="crystalshop.php")
    hook(base, paid(o))
    check("href='crystalshop.php' data-back" in s.get(f"/purchases.php?o={o['ref']}")[2], "after paying, the way back to what they were doing is there")
    _, o = order(s, 1, back="https://evil.test/")
    check(one(f"SELECT back FROM v4_orders WHERE id = {o['id']}") == "", "and it only ever leads somewhere in the game")
    return other


def presents(s, other, base):
    print("Gifts, codes and passes")
    clean()
    _, o = order(s, 10, **{"for": "gift", "who": "player2", "note": "Mind the <b>stairs</b>", "anon": "1"})
    hook(base, paid(o))
    e = one("SELECT evTEXT FROM events WHERE evUSER = 3 LIMIT 1")
    check(bal("donatordays", 3) == 30 and bal("donatordays") == 0 and "player1" not in e and "<b>stairs" not in e and "stairs" in e, "a gift reaches the other player, unsigned when asked, with the note made safe", e)
    a = Session(base)
    a.login("admin", "adminpass1")
    text = part(a.get(f"/staff_store.php?v=orders&o={o['id']}")[2])
    check("player1" in text and "player2" in text and "not told who" in text, "staff can always see who sent it", text)
    _, o = order(s, 2, **{"for": "code"})
    hook(base, paid(o))
    code = one("SELECT code FROM v4_codes")
    check(code in s.get(f"/purchases.php?o={o['ref']}")[2].replace("-", "") and "-".join(re.findall("....", code)) in s.get(f"/purchases.php?o={o['ref']}")[2], "a gift code is on the receipt")
    logins = [other]
    for _ in range(3):
        x = Session(base)
        x.login("player2", "playerpass2")
        logins.append(x)
    x = Session(base)
    x.login("player3", "playerpass3")
    logins.append(x)
    sql("UPDATE users SET crystals = 0")
    ready = [(x, token(x, "/store.php", "redeem")) for x in logins]
    at_once([lambda x=x, t=t: x.get("/store.php", {"do": "redeem", "gift_code": code.lower(), "verf": t}) for x, t in ready])
    check(bal(uid=3) + bal(uid=4) == 135, "one gift code typed in from five logins at once is opened once", (bal(uid=3), bal(uid=4)))
    for _ in range(12):
        s.get("/store.php", {"do": "redeem", "gift_code": "AAAABBBBCCCCDDDD", "verf": token(s, "/store.php", "redeem")})
    check("Too many wrong codes" in part(s.get("/store.php", {"do": "redeem", "gift_code": "AAAABBBBCCCCDDDD", "verf": token(s, "/store.php", "redeem")})[2]), "guessing codes is stopped after a few tries")
    # a pass, used
    clean()
    _, o = order(s, 20)
    hook(base, paid(o))
    bag = one("SELECT inv_id FROM inventory WHERE inv_userid = 2")
    mine = [Session(base) for _ in range(3)]
    for x in mine:
        x.login("player1", "playerpass1")
    t = [(x, token(x, f"/itemuse.php?ID={bag}")) for x in mine]
    body = at_once([lambda x=x, v=v: x.get(f"/itemuse.php?ID={bag}", {"verf": v})[2] for x, v in t])
    check(bal("donatordays") == 30 and one("SELECT COUNT(*) FROM inventory") == "0" and "Regular" in part(s.get("/purchases.php")[2]), "a pass used three times at once gives its thirty days once", (bal("donatordays"), one("SELECT COUNT(*) FROM inventory"), part(body[0])))


def spending(s, base):
    print("Finishing now, refills and upgrades")
    clean()
    sql("DELETE FROM v4_motor_cars")
    sql("UPDATE users SET crystals = 50 WHERE userid = 2")
    now = int(time.time())
    sql(f"INSERT INTO v4_motor_cars (userid, model, paint, cond, taken, hot_until) VALUES (2, 'vesper', 'navy', 80, {now}, {now + 3600 * 8}), (3, 'vesper', 'navy', 80, {now}, {now + 3600 * 8})")
    mine, theirs = one("SELECT id FROM v4_motor_cars WHERE userid = 2"), one("SELECT id FROM v4_motor_cars WHERE userid = 3")
    page = s.get("/motors.php?v=garage")[2]
    check("Finish now" in page and "about &pound;0." in page.lower(), "the button says what it costs, in crystals and in money")

    def rush(x, **over):
        data = {"do": "finish", "kind": "car", "id": mine, "seen": "14", "back": "motors.php?v=garage", "verf": rush.verf[id(x)]}
        return x.get("/rush.php", dict(data, **over))
    logins = [s]
    for _ in range(4):
        x = Session(base)
        x.login("player1", "playerpass1")
        logins.append(x)

    def ready():
        rush.verf = {id(x): token(x, "/motors.php?v=garage", "finish") for x in logins}
    ready()
    rush(s, verf="wrong")
    check(bal() == 50, "nothing is hurried without the page's token")
    ready()
    rush(s, id=theirs)
    ready()
    rush(s, kind="nonsense")
    ready()
    rush(s, seen="1")
    check(bal() == 50 and int(one(f"SELECT hot_until FROM v4_motor_cars WHERE id = {theirs}")) > now + 3600 * 7, "not somebody else's, not a made-up clock, and not at a price other than the one shown")
    ready()
    where = at_once([lambda x=x: rush(x)[1].get("Location") for x in logins])
    check(bal() == 36 and int(one(f"SELECT hot_until FROM v4_motor_cars WHERE id = {mine}")) <= time.time() + 1 and set(where) == {"motors.php?v=garage"}, "one wait finished from five logins at once is paid for once, and everybody lands back on the page", (bal(), where))
    sql("UPDATE users SET crystals = 500 WHERE userid = 2")
    sql(f"UPDATE v4_motor_cars SET hot_until = {int(time.time()) + 3600 * 10} WHERE id = {mine}")
    ready()
    rush(s, seen="99")
    left = int(one(f"SELECT hot_until FROM v4_motor_cars WHERE id = {mine}")) - time.time()
    check(5.8 * 3600 < left < 6.1 * 3600 and "all you can today" in s.get("/motors.php?v=garage")[2], "twelve hours a day is all anybody can hurry", left)
    ready_ = [(x, token(x, "/crystalshop.php", "keep")) for x in logins]
    before = bal()
    at_once([lambda x=x, t=t: x.get("/crystalshop.php", {"do": "keep", "what": "bay", "verf": t}) for x, t in ready_])
    check(bal() == before - 120 and one("SELECT COUNT(*) FROM v3_perks WHERE perk = 'up:bay'") == "1", "an upgrade bought from five logins at once is paid for once", bal())
    before = bal()
    for _ in range(4):
        sql("UPDATE users SET brave = 0 WHERE userid = 2")
        s.get("/crystalshop.php", {"do": "refill", "what": "brave", "verf": token(s, "/crystalshop.php", "refill")})
    check(before - bal() == 16, "two brave refills a day, whatever is in the purse", before - bal())
    sql("UPDATE users SET money = 0, crystals = 1000 WHERE userid = 2")
    for n in ("1000", "25", "1"):
        s.get("/crystaltemple.php?spend=money2", {"crystals": n, "verf": token(s, "/crystaltemple.php")})
    check(bal("money") == 25 * 200 and bal() == 975, "the temple turns only so many crystals a day into money", (bal("money"), bal()))
    # short of crystals: one quiet offer, and it goes away when told to
    sql("UPDATE users SET crystals = 1, brave = 0 WHERE userid = 2")
    body = s.get("/crystalshop.php")[2]
    check(body.count("class='short'") == 1 and "back=crystalshop.php" in body, "somebody short of crystals is offered the smallest pack that covers it, once")
    s.get("/rush.php", {"do": "hush", "back": "crystalshop.php", "verf": token(s, "/crystalshop.php", "hush")})
    check("class='short'" not in s.get("/crystalshop.php")[2], "and not again that day once they close it")


def limits(s, base):
    print("Limits and renewals")
    clean()
    s.get("/purchases.php", {"do": "limit", "pounds": "5", "verf": token(s, "/purchases.php", "limit")})
    order(s, 3)
    check(one("SELECT COUNT(*) FROM v4_orders") == "0", "nothing over a player's own limit can be ordered")
    text = part(s.get("/purchases.php", {"do": "limit", "pounds": "50", "verf": token(s, "/purchases.php", "limit")})[2])
    order(s, 3)
    check("takes a day" in text and one("SELECT COUNT(*) FROM v4_orders") == "0", "raising it waits a day", text)
    clean()
    _, o = order(s, 10, pay="month")
    hook(base, paid(o, subscription="sub_web", customer="cus_1"))
    text = part(s.get("/purchases.php")[2])
    check("Renews on" in text and "2.99" in text and "Stop it renewing" in text, "the renewal, its date and its price are on the purchases page", text)
    text = part(s.get("/purchases.php", {"do": "stop", "sub": "sub_web", "verf": token(s, "/purchases.php", "stop")})[2])
    check("may still renew" in text and one("SELECT look <> '' FROM v4_orders") == "1", "when Stripe cannot be reached, the player is told so and staff are too", text)
    e = {"id": "evt_9", "type": "invoice.paid", "data": {"object": {"id": "in_9", "billing_reason": "subscription_cycle", "amount_paid": 299, "currency": "gbp", "customer": "cus_1", "payment_intent": "pi_9", "parent": {"subscription_details": {"subscription": "sub_web"}}}}}
    out = sorted(b for _, b in at_once([lambda: hook(base, e) for _ in range(6)]))
    check(out == ["already"] * 5 + ["credited"] and bal("donatordays") == 61 and one("SELECT COUNT(*) FROM v4_orders") == "2", "one renewal told six times at once adds one month", (out, bal("donatordays")))


def owner(s, base):
    print("The owner's side")
    for v in ("takings", "orders", "goods", "codes", "balance", "setup", "preview"):
        body = part(s.get(f"/staff_store.php?v={v}")[2])
        check("Staff only" in body and "Your role" not in body, f"a player is not shown {v}")
    a = Session(base)
    a.login("admin", "adminpass1")
    for v in ("takings", "orders", "orders&q=player", "orders&q=%25%27", "orders&state=paid", "goods", "goods&g=36", "goods&new=1", "codes", "balance", "setup"):
        code, _, body = a.get(f"/staff_store.php?v={v}")
        n = re.search(r"(\d+) queries", body)
        check(code == 200 and "Warning" not in body and "Deprecated" not in body and "Something broke" not in body and n and int(n.group(1)) <= 25, f"{v} opens cleanly, with {n.group(1) if n else '?'} queries")
    form = {"do": "good", "id": "4", "kind": "crystals", "name": "A hat box", "words": "x", "crystals": "620", "price_gbp": "29.99", "sort": "13", "live": "1"}
    s.get("/staff_store.php?v=goods", dict(form, verf="x"))
    a.get("/staff_store.php?v=goods", dict(form, verf="wrong"))
    check(one("SELECT pence FROM v4_goods_prices WHERE good = 4 AND currency = 'gbp'") == "1999", "a price changes only with the token, and only for an administrator")
    body = part(a.get("/staff_store.php?v=preview&" + urllib.parse.urlencode(form))[2])
    check("fewer than" in body and one("SELECT pence FROM v4_goods_prices WHERE good = 4 AND currency = 'gbp'") == "1999", "the preview warns when a bigger pack is worse value, and saves nothing", body)
    body = part(a.get("/staff_store.php?v=goods&g=4", dict(form, verf=token(a, "/staff_store.php?v=goods&g=4", "good")))[2])
    check("fewer than" in body and one("SELECT pence FROM v4_goods_prices WHERE good = 4 AND currency = 'gbp'") == "2999", "saving it does what was asked, with the warning still there", body)
    for what, change in {"a price that is not one": {"price_gbp": "lots"}, "a price under the least": {"price_gbp": "0.01"}, "an empty pack": {"crystals": "0"}, "a crystal pack with extras": {"up[]": "bay"}, "no name": {"name": ""}}.items():
        a.get("/staff_store.php?v=goods&g=4", dict(form, **dict(change, verf=token(a, "/staff_store.php?v=goods&g=4", "good"))))
        check(one("SELECT CONCAT(g.name, p.pence, g.contents) FROM v4_goods g JOIN v4_goods_prices p ON p.good = g.id WHERE g.id = 4 AND p.currency = 'gbp'") == 'A hat box2999{"crystals":620}', f"not saved: {what}")
    a.get("/staff_store.php?v=goods&g=4", dict(form, price_gbp="19.99", words="Carry it by the ribbon and look bored.", verf=token(a, "/staff_store.php?v=goods&g=4", "good")))
    a.get("/staff_store.php?v=balance", {"do": "limits", "brave": "5", "energy": "2", "will": "2", "hp": "3", "hours": "99", "temple": "25", "verf": token(a, "/staff_store.php?v=balance", "limits")})
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'store_a_day_brave'") == "5" and one("SELECT conf_value FROM settings WHERE conf_name = 'store_a_day_hours'") == "24", "the daily limits can be turned, within reason")
    sql("UPDATE settings SET conf_value = '2' WHERE conf_name = 'store_a_day_brave'")
    sql("UPDATE settings SET conf_value = '12' WHERE conf_name = 'store_a_day_hours'")
    a.get("/staff_store.php?v=codes", {"do": "off", "code": "winter 25", "percent": "25", "uses": "1", "verf": token(a, "/staff_store.php?v=codes", "off")})
    text = part(s.get("/store.php?buy=3&code=winter25")[2])
    check("25% off" in text and "7.50" in text, "a discount code shows what it takes off before paying", text)


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "8987"))
    with Server(port) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        print("Inside")
        r = subprocess.run(["php", "tests/v4/patron_engine.php"], cwd=ROOT, capture_output=True, text=True)
        for line in r.stdout.splitlines():
            if line.startswith(("ok ", "FAIL", "      ")):
                print(line, flush=True)
        check(r.returncode == 0, "the checks from the inside ran to the end", (r.stdout[-300:] + r.stderr[-300:]))
        n = re.search(r"order (\d+)", r.stdout)
        if n:
            out = at_once([lambda: subprocess.run(["php", "tests/v4/patron_engine.php", "pay", n.group(1)], cwd=ROOT, capture_output=True, text=True).stdout for _ in range(5)])
            check(sorted(out) == ["already credited"] * 4 + ["credited"], "PayPal: one message delivered five times at once is credited once", out)
        sql("DELETE FROM v4_paypal")
        other = ordering(s, srv.base)
        presents(s, other, srv.base)
        spending(s, srv.base)
        limits(s, srv.base)
        owner(s, srv.base)
        clean()
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal)", x)]
        check(not bad, "PHP had nothing to complain about", bad[:3])
    print(f"\n{'all passed' if not failed else str(failed) + ' failed'}")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
