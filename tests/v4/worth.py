#!/usr/bin/env python3
"""The books, the bank and the Investment Bank: the rules (worth_engine.php), then the pages, and opening a day from several browsers at once."""
import gzip
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
WHO = ("player1", "playerpass1")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


with Server(int(os.environ.get("MCC_TEST_PORT", 8909))) as srv:
    s = Session(srv.base)
    s.login(*WHO)
    s.get("/index.php")                                    # the schema
    r = subprocess.run(["php", "tests/v4/worth_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and "worth done" in r.stdout else max(1, r.stdout.count("FAIL"))
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")

    # the first page of the day, from six browsers that have only just come in
    sql("DELETE FROM v4_worth_days; DELETE FROM v4_worth_marks; DELETE FROM events; UPDATE users SET money = 150000, bankmoney = 40000 WHERE userid = 2")
    sql("INSERT INTO v4_worth_days (userid, day, at, total, parts) SELECT 2, FLOOR(UNIX_TIMESTAMP() / 86400) - 3, UNIX_TIMESTAMP() - 3 * 86400, 60000, '{\"cash\":20000,\"bank\":40000}'")
    many = []
    for _ in range(6):
        b = Session(srv.base)
        b.login(*WHO)
        many.append(b)
    sql("DELETE FROM v4_worth_days WHERE at > UNIX_TIMESTAMP() - 86400; DELETE FROM v4_worth_marks; DELETE FROM events")
    gate = threading.Barrier(len(many))
    codes = []

    def go(b, path):
        gate.wait()
        codes.append(b.get(path)[0])
    threads = [threading.Thread(target=go, args=(b, "/books.php" if i % 2 else "/index.php")) for i, b in enumerate(many)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    many[0].get("/books.php")
    check(codes == [200] * 6 and num("SELECT COUNT(*) FROM v4_worth_days WHERE userid = 2 AND at > UNIX_TIMESTAMP() - 86400") == 1, "six first pages at once open the day once", codes)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%for the first time%'") == 1 and num("SELECT COUNT(*) FROM v4_worth_marks WHERE userid = 2 AND kind = '100000'") == 1, "and the first hundred thousand is stamped and told once")
    code, _, page = s.get("/books.php")
    check(code == 200 and "$190,000</p>" in page and "+$130,000</span> since" in page and "Nobody wrote it down" in page, "the books say what they are worth, and what is new since the line of three days ago")
    check("<b>City Bank" not in page and "City Bank</a><b>$40,000" in page and "aria-label='What you were worth" in page and "The same in figures" in page, "with what it is made of, words for the chart and its figures in a table")
    b = Session(srv.base)
    b.login("player2", "playerpass2")
    check("$190,000" not in b.get("/books.php?u=2&userid=2")[2], "nobody else can read them")
    check(all(s.get(f"/books.php?r={x}")[0] == 200 for x in ("day", "month", "all", "%27", "week&r[]=1")), "every range opens, and a made up one is only the week")

    # a deposit and an investment through the pages themselves
    sql("UPDATE users SET hospital = 0, jail = 0, level = 10 WHERE userid = 2; DELETE FROM v3_investments; DELETE FROM v4_invest_past; DELETE FROM v3_ledger WHERE userid = 2")
    sql("DELETE FROM v4_worth_days WHERE userid = 2")
    s.get("/books.php")
    s.form("/bank.php?action=deposit", {"deposit": "10000"}, token_from="/bank.php")
    s.form("/invest.php", {"do": "open", "amount": "50000", "days": "14"}, token_from="/invest.php")
    page = s.get("/books.php?r=day")[2]
    flat = re.sub(r"<[^>]+>", "|", page)
    check("$188,500</p>" in page and "-$1,500" in flat.replace("&minus;", "-") and "Investment Bank|$0" not in flat and "Nobody wrote" not in page, "a deposit and an investment leave only the fee behind", flat[flat.find("Made"):][:300])
    page = s.get("/invest.php")[2]
    check("What it is worth, and when" in page and "$53,750" in page and "You are here" in page and "Nothing of yours has finished here yet" in page, "a running investment is drawn to its day")
    sql("UPDATE v3_investments SET matures = UNIX_TIMESTAMP() - 5, started = started - 14 * 86400")
    keys = []
    for b in many:
        keys.append((b, re.search(r"name='verf' value='([^']+)'", b.get("/invest.php")[2]).group(1)))
    threads = [threading.Thread(target=lambda b, k: (gate.wait(), b.get("/invest.php", {"do": "close", "verf": k})), args=x) for x in keys]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT COUNT(*) FROM v4_invest_past WHERE userid = 2 AND interest = 3750") == 1 and num("SELECT money FROM users WHERE userid = 2") == 143750, "collected from six browsers, it is paid and written down once", sql("SELECT money FROM users WHERE userid = 2"))
    page = s.get("/invest.php")[2]
    check("The same month, three ways" in page and "$3,750" in page and "What this money could do in 30 days" in page and page.count("data-gain") >= 7, "and then the ways to lay out a month, and what has been")
    page = s.get("/bank.php")[2]
    check("In a year" in page and "After two of them, your balance is drawn here" in page, "the bank says what leaving it brings, and when there will be a line to look at")
    sql("INSERT INTO v4_worth_days (userid, day, at, total, parts) SELECT 2, day - 1, at - 86400, 60000, '{\"cash\":20000,\"bank\":30000}' FROM v4_worth_days WHERE userid = 2")
    check("Your balance from $30,000" in s.get("/bank.php")[2], "which there is from the second day")

    # what it asks of the database and of the line
    admin = Session(srv.base)
    admin.login("admin", "adminpass1")
    for path in ("/books.php?r=all", "/bank.php", "/invest.php"):
        page = admin.get(path)[2]
        n = int(re.search(r"class=\"foot\">(\d+) queries", page).group(1))
        size = len(gzip.compress(page.encode("latin-1", "replace")))
        check(n <= 24 and size <= 24000, f"{path}: {n} queries, {size} bytes", (n, size))
    for f in ("css/page/books.css", "css/page/bank.css", "css/page/invest.css", "js/page/books.js"):
        more = open(os.path.join(ROOT, "css/page/parts-money.css"), "rb").read() if f.endswith(".css") else b""
        check(len(gzip.compress(open(os.path.join(ROOT, f), "rb").read() + more)) <= 9000, f"{f} is small enough")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'use_timestamps_over_crons'")

print("worth: " + ("all good" if failed == 0 else f"{failed} failed"))
sys.exit(1 if failed else 0)
