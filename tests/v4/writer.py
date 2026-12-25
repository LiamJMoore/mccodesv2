#!/usr/bin/env python3
"""The outside writer: who may set it, that it is off until then, and, in writer_engine.php, everything it may send, cost and get wrong.

    MCC_TEST_PORT=8907 python3 tests/v4/writer.py        (wipes the editions of the game it is run in)
"""
import html
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "8907"))
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE|Something broke)"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def log_in(srv, user, password):
    s = Session(srv.base)
    ok, detail = s.login(user, password)
    if not ok:
        raise SystemExit(f"FAIL  {user} cannot log in: {detail}")
    return s


def token(page, action, name="verf"):
    """the token of the form that posts to this address (or has this field)"""
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        if action in html.unescape(form):
            return re.search(rf"name='{name}' value='([^']+)'", form).group(1)
    return ""


def said(page):
    m = re.search(r"data-outcome='(\w+)' role='status'><h4>(.*?)</h4>(.*?)</section>", page, re.S)
    return (m.group(1), re.sub("<[^>]+>", " ", m.group(2) + " " + m.group(3))) if m else ("", "")


DESK = "/newspaper.php?see=desk"
with Server(PORT) as srv:
    p1, admin = log_in(srv, "player1", "playerpass1"), log_in(srv, "admin", "adminpass1")
    p1.get("/index.php")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'writer_paper'") == "0", "it is off until somebody turns it on")
    page = admin.get(DESK)[2]
    check("The AI writer" in page and "It has no key yet" in page and "anthropic_key" in page and not re.search(BAD, page), "the owner is told how to set it up", re.findall(BAD + ".{0,200}", page))
    q = int(re.search(r'class="foot">(\d+) quer', page).group(1))
    check(q <= 24, "in 24 queries or fewer", q)
    check("The AI writer" not in p1.get(DESK)[2], "and players are not")

    # ---- who may
    mine = {"on": "1", "cap": "200", "model": "claude-opus-5-6"}
    for do in ("aiset", "ainow", "aiundo"):
        p1.get(f"{DESK}&do={do}", dict(mine, verf="x"))
        p1.get(f"{DESK}&do={do}", dict(mine, verf=token(p1.get("/newspaper.php")[2], "do=safe")))
        admin.get(f"{DESK}&do={do}", mine)
        admin.get(f"{DESK}&do={do}&on=1&cap=200")
    now = [one(f"SELECT conf_value FROM settings WHERE conf_name = '{k}'") for k in ("writer_paper", "writer_cap", "writer_model")]
    check(now == ["0", "5", "claude-opus-5-6"] and num("SELECT COUNT(*) FROM v4_writer_log") == 0, "no player can, nor a page that has no token", now)

    def do(what, **more):
        return admin.get(f"{DESK}&do={what}", dict(more, verf=token(admin.get(DESK)[2], f"do={what}")))[2]
    r = do("aiset", on="1", cap="9999", model="gpt' OR 1=1")
    now = [one(f"SELECT conf_value FROM settings WHERE conf_name = '{k}'") for k in ("writer_paper", "writer_cap", "writer_model")]
    check(now == ["1", "200", "claude-opus-5-6"] and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%AI writer%'") == 1, "the owner can, within reason, and it is in the log", (now, said(r)))
    r = do("ainow")
    check("no key" in said(r)[1] or "quiet day" in said(r)[1], "without a key nothing is asked", said(r))
    check(num("SELECT COUNT(*) FROM v4_writer_log") == 0 and "Written by an AI" not in p1.get("/newspaper.php")[2], "and the paper is its own")
    r = do("aiundo")
    check("Nothing changed" in said(r)[1], "there is nothing to put back", said(r))
    do("aiset", cap="5", model="claude-haiku-5-5")
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'writer_paper'") == "0" and one("SELECT conf_value FROM settings WHERE conf_name = 'writer_model'") == "claude-haiku-5-5", "and it goes off again")

r = subprocess.run(["php", "tests/v4/writer_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout, end="")
failed += r.stdout.count("FAIL  ")
check(r.returncode == 0 and r.stdout.count("ok    ") == 30, "every question about the engine was asked", r.stdout[-300:] + r.stderr[-500:])
print(f"{failed} failed" if failed else "all good")
sys.exit(1 if failed else 0)
