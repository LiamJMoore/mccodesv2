#!/usr/bin/env python3
"""LMCodes: the pipes under Blackfin Rock, and the room they run into.  python3 tests/v4/rock.py  (reinstalls the game it is run in, with --world)"""
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")
sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
r = php("tests/v4/rock_engine.php")
print(r.stdout.replace("\nall good\n", "").rstrip())
check(r.returncode == 0, "rock_engine.php passes", r.stderr or r.stdout[-300:])



def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


R = "/rock.php"
with Server(int(os.environ.get("MCC_TEST_PORT", 21600))) as srv:
    him, her = Session(srv.base), Session(srv.base)
    him.login("admin", "adminpass1")
    her.login("player1", "playerpass1")
    sql("UPDATE users SET jail = 0, hospital = 0 WHERE user_level <> 0")
    check("open water" in him.get(R)[2] and "cavern" not in him.get(R)[2], "from the shore there is only water")
    him.form("/estate.php", {"rock": "take"}, token_from="/estate.php")
    page = him.get(R)[2]
    check("$600,000" in page and page.count("<fieldset>") == 4 and "rock.php" in him.get("/estate.php")[2], "from the island there are four pipes, and what is in the cavern")
    check("open water" in her.get(R)[2] and "rock.php" not in her.get("/estate.php")[2] + her.get("/explore.php")[2], "nobody else sees any of it")
    her.form(R, {"do": "pocket", "sum": "5", "verf": "x"})
    him.form(R, {"do": "taps", "vault": "1", "people": "2", "gangs": "0", "halls": "3"}, token_from=R)
    check([num(f"SELECT open FROM v4_rock_pipes WHERE kind = '{k}'") for k in ("vault", "people", "gangs", "halls")] == [1, 2, 0, 3], "the taps turn")
    had = num("SELECT money FROM users WHERE userid = 1")
    him.form(R, {"do": "pocket", "sum": "$100,000"}, token_from=R)
    check(num("SELECT money FROM users WHERE userid = 1") == had + 100000 and num("SELECT cavern FROM v4_harrow") == 500000, "a hundred thousand comes up in the lift")
    him.form(R, {"do": "pocket", "sum": "lots"}, token_from=R)
    him.form(R, {"do": "pocket", "sum": "-7"}, token_from=R)
    him.get(R, {"do": "pocket", "sum": "50", "verf": "wrong"})
    check(num("SELECT cavern FROM v4_harrow") == 500000, "what is not a sum, or was not asked here, brings nothing")
    him.form(R, {"do": "vault", "sum": ""}, token_from=R)
    him.form(R, {"do": "all"}, token_from=R)
    check(num("SELECT cavern FROM v4_harrow") == 900000 and num("SELECT vault FROM v4_harrow") == 0, "to the vault, and all of it back again", sql("SELECT vault, cavern FROM v4_harrow"))
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Blackfin Rock:%'") >= 5, "his own book has it")
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE page = 'rock.php'") == 0, "and the books that other staff read have no word of it")
    check("only you can see" in him.get("/economy.php")[2] and "Blackfin" not in her.get("/economy.php")[2], "what is down there is counted for him alone")
    hid = num("SELECT hID FROM houses WHERE hWILL = 12000")
    had = num("SELECT money FROM users WHERE userid = 1")
    him.form(f"/staff_houses.php?action=delhouse&ID={hid}", {}, token_from=f"/staff_houses.php?action=delhouse&ID={hid}")
    him.form(f"/staff_houses.php?action=edithouse&ID={hid}", {"hNAME": "Rock", "hPRICE": "5", "hWILL": "12001"}, token_from=f"/staff_houses.php?action=edithouse&ID={hid}")
    check(num("SELECT COUNT(*) FROM houses WHERE hWILL = 12000 AND hPRICE = 100000000000") == 1 and num("SELECT money FROM users WHERE userid = 1") == had and num("SELECT maxwill FROM users WHERE userid = 1") == 12000, "nobody pulls it down for a hundred billion, or moves it")
    check(not re.search(r"Fatal|Warning:|Notice:", him.get(R)[2]) and int((re.search(r"(\d+) queries", him.get(R)[2]) or [0, 99])[1]) <= 24, "and it is a light page")
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
