#!/usr/bin/env python3
"""The store's limits, held to however late, often or close together the orders and the payments come.

    python3 tests/v4/hole_store.py          (or through tests/run.py)

A code, a kit or a monthly limit counts once for every payment there is, and a payment that cannot be honoured is kept for
staff with its number. Two steps side by side are made to meet: a third connection holds the row they both need until both
are waiting for it. The messages from Stripe and PayPal are in hole_store_engine.php; nothing leaves the machine.
"""
import os
import re
import subprocess
import sys
import threading
import time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, config, sql  # noqa: E402

ENGINE = ["php", "tests/v4/hole_store_engine.php"]
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def words(x):
    """what a page says, from its own part on"""
    x = x.split('class="page"')[-1]
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", x)).strip()


def clean():
    for t in ("v4_orders", "v4_order_log", "v4_spend_limits", "v4_first_buys", "v4_codes", "v4_code_uses", "v3_perks", "v3_perk_uses", "v4_paypal", "events"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET crystals = 0, donatordays = 0")


def code(word, uses=1):
    sql(f"INSERT INTO v4_codes (code, kind, percent, uses_max, until_at, made_by, created) VALUES ('{word}', 'off', 75, {uses}, 0, 1, 1)")


def play(*what):
    """start one step in a process of its own; call what comes back for its answer"""
    p = subprocess.Popen(ENGINE + [str(x) for x in what], cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)

    def answer(wait=True):
        return p.communicate(timeout=60)[0].strip() if wait else p.poll() is not None
    return answer


def look(s, path, data=None):
    """ask for a page in a thread; the same as play()"""
    out = []
    t = threading.Thread(target=lambda: out.append(s.get(path, data)[2]))
    t.start()

    def answer(wait=True):
        if not wait:
            return not t.is_alive()
        t.join(60)
        return out[0]
    return answer


def press(s, data):
    return look(s, "/store.php", data)


def together(lock, steps, waits):
    """hold what 'lock' locks, start the steps, let go once each is waiting for it, and return what they said. Only this game's own
    queries count, and a step that got past without waiting has failed: then there was no lock, and nothing was put to the test"""
    db = config()["database"]
    h = subprocess.Popen(ENGINE + ["hold", lock], cwd=ROOT, stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True)
    try:
        assert h.stdout.readline().strip() == "held", "the lock was not taken"
        going, seen, asked = [], 0, []
        for step in steps:
            going.append(step())
            for _ in range(600):                 # a step that has to wait is seen at it three times running
                asked = [r[7] for r in sql("SHOW FULL PROCESSLIST") if len(r) > 7 and r[3] == db and "PROCESSLIST" not in r[7]]
                past = any(g(False) for g in going)
                seen = seen + 1 if sum(any(re.search(w, q) for w in waits) for q in asked) >= len(going) and not past else 0
                if seen >= 3 or past:
                    break
                time.sleep(0.02)
            check(seen >= 3, f"step {len(going)} waits for the lock", asked) if seen < 3 else None
            seen = 0
    finally:
        h.communicate("\n", timeout=60)
    return [g() for g in going]


def counter(s, good, page="", **more):
    """the counter's form, filled in"""
    till = s.get(f"/store.php?buy={good}{page}")[2].split("class='till'")[-1]
    seen = {k: (re.search(rf"name=['\"]{k}['\"] value=['\"]([^'\"]*)", till) or [0, ""])[1] for k in ("verf", "pence")}
    return {"do": "order", "buy": good, "for": "me", "way": "paypal", "adult": "1", "now": "1", **seen, **more}


def side_by_side(a, b):
    print("Two at the same moment")
    clean()
    code("ONCEONLY")
    forms = [counter(s, 4, "&code=ONCEONLY", code="ONCEONLY") for s in (a, b)]
    said = together("SELECT * FROM v4_codes WHERE code = 'ONCEONLY' FOR UPDATE", [lambda s=s, f=f: press(s, f) for s, f in zip((a, b), forms)], [r"v4_codes.*FOR UPDATE"])
    check(one("SELECT COUNT(*) FROM v4_orders WHERE code = 'ONCEONLY'") == "1" and sum("used up" in x for x in said) == 1, "a code good for one use goes on one of two orders made together", [words(x)[:200] for x in said])

    clean()
    forms = [counter(s, 30, "&for=gift", **{"for": "gift", "who": "player3"}) for s in (a, b)]
    said = together("SELECT id FROM v4_orders FOR UPDATE", [lambda s=s, f=f: press(s, f) for s, f in zip((a, b), forms)], [r"^INSERT INTO .v4_orders", r"^SELECT .userid. FROM .users. WHERE .userid. = \S+ FOR UPDATE"])
    check(one("SELECT COUNT(*) FROM v4_orders WHERE receiver = 4") == "1" and sum("cannot be given another" in x for x in said) == 1, "a kit sold once to each player is ordered once for somebody two others are buying for", [words(x)[:200] for x in said])

    clean()
    code("ONCEONLY")
    ids = []
    for s in (a, b):
        s.get("/store.php", counter(s, 4, "&code=ONCEONLY", code="ONCEONLY"))
        ids.append(one("SELECT MAX(id) FROM v4_orders"))
        s.get("/store.php?dropped=" + one("SELECT ref FROM v4_orders ORDER BY id DESC LIMIT 1"))
    check(ids[0] != ids[1] and one("SELECT COUNT(*) FROM v4_orders WHERE state = 'dropped'") == "2", "(two orders with the code, both closed again)", ids)
    said = together("SELECT * FROM v4_codes WHERE code = 'ONCEONLY' FOR UPDATE", [lambda i=i: play("pay", i) for i in ids], [r"v4_codes.*FOR UPDATE"])
    check(sorted(said) == ["credited", "held"] and one("SELECT COUNT(*) FROM v4_orders WHERE state = 'paid'") == "1", "two late payments with one code, at once: one is handed over and one is kept for staff", said)

    clean()
    a.get("/store.php", counter(a, 1, "&for=code", **{"for": "code"}))
    i = one("SELECT MAX(id) FROM v4_orders")
    play("pay", i)()
    gift = one("SELECT code FROM v4_codes")
    # whoever types the code in has its row and waits for their own; the refund comes along behind
    said = together("SELECT userid FROM users WHERE userid = 4 FOR UPDATE", [lambda: play("redeem", 4, gift), lambda: play("undo", i)], [r"FROM .users. WHERE .userid. = \S+ FOR UPDATE", r"v4_codes"])
    check(said == ["given", "refunded"] and "used by player 4" in one(f"SELECT missing FROM v4_orders WHERE id = {i}") and one("SELECT crystals FROM users WHERE userid = 4") == "50", "a gift code used while its order is being refunded is written down as used", (said, sql(f"SELECT missing, given FROM v4_orders WHERE id = {i}"), one("SELECT crystals FROM users WHERE userid = 4")))


def many_codes(srv):
    print("Wrong codes at the same moment")
    clean()
    sql("INSERT INTO v3_perk_uses (userid, day, perk, uses) VALUES (2, CURDATE(), 'code_try', 9)")
    many = [Session(srv.base) for _ in range(3)]
    for s in many:
        s.login("player1", "playerpass1")
    said = together("SELECT * FROM v3_perk_uses WHERE userid = 2 AND perk = 'code_try' FOR UPDATE", [lambda s=s, i=i: look(s, f"/store.php?buy=1&code=GUESS{i}") for i, s in enumerate(many)], [r"^(INSERT INTO|UPDATE) .v3_perk_uses"])
    check([sum(w in x for x in said) for w in ("not one of ours", "Too many wrong codes")] == [1, 2], "one try left is one answer, however many are asked for together", [words(x)[-300:] for x in said])
    check(one("SELECT uses FROM v3_perk_uses WHERE perk = 'code_try' AND userid = 2") == "10", "and ten are counted")
    clean()
    code("SPRING75")
    x = many[0].get("/store.php?buy=1&code=SPRING75")[2]
    check("name='code' value='SPRING75'" in x and (one("SELECT uses FROM v3_perk_uses WHERE perk = 'code_try' AND userid = 2") or "0") == "0", "a good code costs no try", words(x)[-300:])


def pages(a, owner):
    print("On the pages")
    clean()
    code("SPRING75")
    form = counter(a, 1)
    said = []
    for i in range(12):
        said.append(words(a.get("/store.php", dict(form, buy="0000000001", code=f"GUESS{i}", verf=counter(a, 1)["verf"]))[2]))
        if i == 0:
            check(one("SELECT uses FROM v3_perk_uses WHERE perk = 'code_try' AND userid = 2") == "1", "a wrong code sent with an order counts as one try")
    check("not one of ours" in said[9] and "Too many wrong codes" in said[10] and one("SELECT uses FROM v3_perk_uses WHERE perk = 'code_try' AND userid = 2") == "10", "and after ten there are no more that day", said[10][-300:])
    x = words(a.get("/store.php", dict(form, buy="0000000001", code="SPRING75", verf=counter(a, 1)["verf"]))[2])
    check("Too many wrong codes" in x and one("SELECT COUNT(*) FROM v4_orders") == "0", "a real one says nothing either", x[-300:])
    sql("DELETE FROM v3_perk_uses")
    a.get("/store.php", dict(form, code="MISTYPED", verf=counter(a, 1)["verf"]))
    check(one("SELECT uses FROM v3_perk_uses WHERE perk = 'code_try' AND userid = 2") == "1", "one mistake at the counter is one try, though the page asks about it again")

    clean()
    code("SPRING75")
    refs = []
    for _ in range(2):
        a.get("/store.php", counter(a, 1, "&code=SPRING75", code="SPRING75"))
        refs.append(sql("SELECT id, ref FROM v4_orders ORDER BY id DESC LIMIT 1")[0])
        a.get("/store.php?dropped=" + refs[-1][1])
    said = [play("pay", i)() for i, _ in refs]
    held, ref = refs[1]
    check(said == ["credited", "held"], "a code used again by closing the order in between is caught when the payment comes", said)
    x = owner.get("/staff_store.php")[2]
    check(f"Order {held}," in x and "SPRING75 has been used on another order" in x, "the owner sees it on the first page of the store's desk", words(x)[-400:])
    x = words(owner.get(f"/staff_store.php?v=orders&o={held}")[2])
    check("Paid, held" in x and f"T{held}" in x and "Nothing was handed over" in x, "and on the order, with the number of the payment", x[-600:])
    check("Paid, held" in words(owner.get("/staff_store.php?v=orders&state=failed")[2]), "and in the list of orders")
    x = words(a.get(f"/purchases.php?o={ref}")[2])
    check("Paid, and held" in x and "Staff have been told" in x and "To pay" not in x and "Held for staff" in words(a.get("/purchases.php")[2]), "the player is told that it is held, not that nothing was paid", x[-500:])


def dealt_with(owner):
    print("A note that came after the page was opened")
    clean()
    sql("INSERT INTO v4_orders (ref, buyer, receiver, good, kind, title, contents, currency, list_pence, pence, worth, provider, state, look, created, paid_at)"
        " VALUES ('abcabcabcabcabcabcabcabc', 2, 2, 1, 'crystals', 'A twist', '{}', 'gbp', 199, 199, 199, 'paypal', 'paid', 'Part of it was refunded.', 1700000000, 1700000000)")
    i = one("SELECT MAX(id) FROM v4_orders")

    def button():
        x = owner.get(f"/staff_store.php?v=orders&o={i}")[2]
        form = next((f for f in re.findall(r"<form.*?</form>", x, re.S) if "I have dealt with it" in f), "")
        return {m[1]: (re.search(r"value=['\"]([^'\"]*)", m[0]) or [0, ""])[1] for m in re.finditer(r"<input[^>]*?name=['\"](\w+)['\"][^>]*>", form)}
    old = button()
    play("flag", i, "It was paid for twice.")()
    x = words(owner.get(f"/staff_store.php?v=orders&o={i}", old)[2])
    left = one(f"SELECT look FROM v4_orders WHERE id = {i}")
    check("Part of it" in left and "paid for twice" in left and "Read it again" in x, "the button of an old page does not take away a note nobody has read", (left, x[-300:]))
    x = words(owner.get(f"/staff_store.php?v=orders&o={i}", button())[2])
    check(one(f"SELECT COUNT(*) FROM v4_orders WHERE id = {i} AND look = ''") == "1" and "off the list" in x, "and that of the new one takes both", x[-300:])


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
        was = one("SELECT conf_value FROM settings WHERE conf_name = 'paypal'")
        sql("UPDATE settings SET conf_value = 'owner@game.test' WHERE conf_name = 'paypal'")
        sql("DELETE FROM settings WHERE conf_name = 'store_paypal'")
        sql("INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('store_paypal', '1', 'string')")
        a, b, owner = (Session(srv.base) for _ in range(3))
        a.login("player1", "playerpass1")
        b.login("player2", "playerpass2")
        owner.login("admin", "adminpass1")
        side_by_side(a, b)
        many_codes(srv)
        pages(a, owner)
        dealt_with(owner)
        print("What Stripe and PayPal say, in any order")
        r = subprocess.run(ENGINE + ["play"], cwd=ROOT, capture_output=True, text=True)
        print((r.stdout + r.stderr).strip(), flush=True)
        global failed
        failed += 0 if r.returncode == 0 and "store done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too
        clean()
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'store_paypal'")
        sql(f"UPDATE settings SET conf_value = '{was}' WHERE conf_name = 'paypal'")
        log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal)", x)]
        check(not bad, "PHP had nothing to complain about", bad[:3])
    print(f"\n{failed} failed" if failed else "\nall good")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
