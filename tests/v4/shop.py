#!/usr/bin/env python3
"""The club in the store: every figure on its panel is read off the page and tried out in the game, and the keepsake of the
month is collected once however many browsers ask.

    python3 tests/v4/shop.py          (or through tests/run.py)

The playing is in shop_engine.php.
"""
import gzip
import html
import json
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

WHO = ("player1", "playerpass1")
STORE = "/store.php"
GIFT = "/store.php?do=gift"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def words(x):
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", x))).strip()


def panel(page):
    """what the panel says: {benefit: {tier, figs, text}}"""
    return {k: {"tier": int(t), "figs": [words(x) for x in re.findall(r"<dd>(.*?)</dd>", a, re.S)], "text": words(a)}
            for k, t, a in re.findall(r"<article data-b='(\w+)' data-tier='(\d)'>(.*?)</article>", page, re.S)}


def member(days, tier=1):
    sql(f"DELETE FROM v3_perks WHERE perk = 'member'; UPDATE users SET donatordays = {days} WHERE userid = 2")
    if days:
        sql(f"INSERT INTO v3_perks (userid, perk, value, bought) VALUES (2, 'member', '{tier}', 1)")


def key(page):
    m = re.search(r"action='store.php\?do=gift'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else "none"


with Server(int(os.environ.get("MCC_TEST_PORT", 8197))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    s.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    member(0)
    page = s.get(STORE)[2]
    said = panel(page)
    check(len(said) == 12 and all(len(b["figs"]) in (2, 3) and all(b["figs"]) for b in said.values()), "twelve signs, each with its figures", {k: b["figs"] for k, b in said.items()})
    ids = re.findall(r"<input class='sr' type='radio' name='b' id='([\w-]+)'", page)
    check(len(ids) == 12 and all(f"<label for='{i}'" in page for i in ids) and page.count("name='b' id='b-energy' value='energy' autocomplete='off' checked") == 1, "each is a radio button with a label of its own: a tap, the arrow keys, and no script")
    check(re.search(r"Nothing here wins a fight", words(page)) and "None of it wins a fight." in words(page) and "quicker energy is more training" in words(page), "the page says plainly that nothing bought wins a fight, and what quicker energy does do")
    club = page[page.index("id='members'"):page.index("class='bearer'")]
    check(not re.search(r"\b(countdown|hurry|only \d+ left|last chance|best value|most popular|days left to|ends in)\b", words(club), re.I) and "<s>" not in club and "<del" not in club, "and does not lean on anybody")
    check("store.php?do=gift" not in page and "For members of any tier" in words(page), "somebody who is not a member sees the shelf and has nothing to press")
    q = int(re.search(r"(\d+) queries", page)[1])
    check(q <= 24, "the store is drawn in two dozen queries or fewer", q)
    size = len(gzip.compress(page.encode("latin-1", "replace")))
    check(size <= 24000, "and the page is small enough to send", size)

    sql("UPDATE v4_goods SET contents = '{\"tier\":2,\"days\":30,\"crystals\":65,\"refills\":3}' WHERE id = 11")
    now = panel(s.get(STORE)[2])["envelope"]
    check(now["figs"][1] == "65 gold" and "Insider has 3 refills in it too" in now["text"], "when the owner changes what comes with a membership, the panel changes with it", now)
    sql("UPDATE v4_goods SET contents = '{\"tier\":2,\"days\":30,\"crystals\":50}' WHERE id = 11")

    free = s.get("/friendslist.php")[2]
    check("For members only" not in free and "40 friends" in str(said["lists"]["figs"]) and "For members only" in s.get("/blacklist.php")[2], "friends are open to everybody, and the black list is shut to somebody who is not a member")
    member(5)
    check("For members only" not in s.get("/friendslist.php")[2] and "For members only" not in s.get("/blacklist.php")[2], "and open to a Regular, both of them")

    print("The keepsake")
    s.get(GIFT, {"do": "gift", "verf": "nope"})
    check(num("SELECT COUNT(*) FROM v4_club_gifts") == 0, "a forged form collects nothing")
    ready, out = [], []
    for _ in range(6):
        b = Session(srv.base)
        b.login(*WHO)
        ready.append((b, key(b.get(STORE)[2])))
    gate = threading.Barrier(len(ready))

    def go(b, k):
        gate.wait()
        out.append(b.get(GIFT, {"do": "gift", "verf": k})[2])
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    months = num("SELECT COUNT(DISTINCT month) FROM v4_club_gifts")          # two, if the month turned in the middle of this
    check(num("SELECT COUNT(*) FROM v4_club_gifts") == months >= 1 and sum("It is on your shelf, for good." in x for x in out) == months, "six browsers at once collect it once", [len(x) for x in out])
    page = s.get(STORE)[2]
    check(page.count("<li class='got") == months and (months > 1 or "On your shelf" in words(page)) and key(page) == "none", "it stands on the shelf and there is nothing more to press")
    member(0)
    old = ready[0][0]
    sql("DELETE FROM v4_club_gifts")
    member(3)
    k = key(old.get(STORE)[2])
    member(0)
    check("for members" in words(old.get(GIFT, {"do": "gift", "verf": k})[2]) and num("SELECT COUNT(*) FROM v4_club_gifts") == 0, "a form kept from when they were a member does not work after")
    check("Kept from the year" not in s.get("/viewuser.php?u=2")[2], "and it is not mixed up with the keepsakes that are earned")

    print("What the panel says, played out")
    r = subprocess.run(["php", "tests/v4/shop_engine.php"], cwd=ROOT, input=json.dumps(said), capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and "club done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too
    log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
    bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal)", x)]
    check(not bad, "PHP had nothing to complain about", bad[:3])

print(f"\n{failed} failed" if failed else "\nall good")
sys.exit(1 if failed else 0)
