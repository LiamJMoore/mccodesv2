#!/usr/bin/env python3
"""LMCodes: the Twelve at play (engine/mods/CastPlay.php): how a page is read to them, what they may not do or say, letters and fights by the day, whose turn it is, the month's money, off at once, a key
that is refused, a host without proc_open, an update on its way in; the last step of clock.php; and that engine/cast_page.php is no door.

    MCC_TEST_PORT=8906 python3 tests/v4/cast_play.py        (moves the Twelve into the game it is run in. No key, and nothing is ever asked of the real service)
"""
import base64
import fcntl
import hashlib
import hmac
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import time
from urllib.parse import quote

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def run(*args, env=None, php="php"):
    r = subprocess.run([php, *args], cwd=ROOT, capture_output=True, text=True, encoding="latin-1", env=env, timeout=900)
    return r.returncode, r.stdout, r.stderr


def part(name, *more, php=()):
    global failed
    code, out, err = run(*php, "tests/v4/cast_play_engine.php", name, *more)
    print("\n".join(line for line in out.split("\n") if line.strip() and line != "all passed"), flush=True)
    check(code == 0, f"{name}: all of it", (out + err)[-600:])


for name in ("read", "rules", "limits", "plans", "fortune", "hall", "words", "money", "turns", "refused", "off", "shut", "slow", "diary"):
    part(name)
part("noproc", php=("-d", "disable_functions=proc_open"))
part("noproc", php=("-d", "disable_functions=proc_close"))
part("fenced", php=("-d", f"open_basedir={ROOT}:{tempfile.gettempdir()}"))          # as many cPanel hosts have it for the web

# ---- the page file is no way in
CODE = re.search(r"'code' => '([^']+)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()).group(1)
WHO = int(one("SELECT userid FROM v4_cast WHERE `key` = 'vera'"))


PASS = re.search(r"'password' => '([^']*)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()).group(1)


def ask(code=f"{CODE} {PASS}", **more):
    q = json.dumps({"at": int(time.time()), "userid": WHO, "door": 0, "sid": "", "method": "GET", "page": "gym.php", "get": "", "post": "", "press": "", **more})
    return hmac.new(f"cast page {code}".encode(), q.encode(), hashlib.sha256).hexdigest() + "." + q


def cast_page(told, script="engine/cast_page.php", php="php", **env):
    base = {k: v for k, v in os.environ.items() if k != "MCC_CAST_ASK"}
    return run(script, env={**base, **({"MCC_CAST_ASK": told} if told is not None else {}), **env}, php=php)


code, out, err = cast_page(ask())
check(code == 0 and "<main" in out and "MCC-CAST:" in err, "signed by the game, and from a command line, it opens a page", (code, out[:200], err[:300]))
check("<main" in cast_page(ask(), "tools/cast_page.php")[1], "tools/cast_page.php is the same one")
no = {"nothing asked": cast_page(None), "no signature": cast_page(ask().split(".", 1)[1]), "another game's": cast_page(ask("x")), "one who knows only the clock's code": cast_page(ask(CODE)), "an old one": cast_page(ask(at=int(time.time()) - 600)), "a staff page": cast_page(ask(page="staff_users.php")),
      "a page not for them": cast_page(ask(page="sendcash.php")), "a file that is no page": cast_page(ask(page="../config.php")), "changed on the way": cast_page(ask().replace("gym.php", "bank.php")),
      "a web server's PHP": cast_page(ask(), GATEWAY_INTERFACE="CGI/1.1", REQUEST_METHOD="GET", SCRIPT_FILENAME=os.path.join(ROOT, "engine/cast_page.php"), REDIRECT_STATUS="200")}
check(all(r[1].strip() == "" for r in no.values()), "anything else gets nothing at all", {k: r[1][:100] for k, r in no.items() if r[1].strip()})
cgi = shutil.which("php-cgi")
if cgi:
    r = cast_page(ask(), php=cgi, GATEWAY_INTERFACE="CGI/1.1", REQUEST_METHOD="GET", SCRIPT_FILENAME=os.path.join(ROOT, "engine/cast_page.php"), REDIRECT_STATUS="200")
    check("<main" not in r[1] and "404" in r[1], "nor does the web's own kind of PHP answer with a page", r[1][:200])
    r = cast_page(ask(), php=cgi)
    check("<main" in r[1], "which will do when a timer runs it", (r[1][:200], r[2][:300]))
SID = one("SELECT sid FROM v4_cast WHERE `key` = 'mags'")
check(SID is not None and len(SID) > 15, "they have sessions of their own")

with Server(int(os.environ.get("MCC_TEST_PORT", 8906))) as srv:
    s = Session(srv.base)
    for path in ("/engine/cast_page.php", "/tools/cast_page.php"):
        got = [s.get(path), s.get(path + "?MCC_CAST_ASK=" + quote(ask())), s.get(path, {"MCC_CAST_ASK": ask()})]
        check(all(g[0] in (403, 404) and g[2].strip() == "" for g in got), f"{path} is of no use over the web", [(g[0], g[2][:100]) for g in got])
    r = subprocess.run(["curl", "-s", "-o", "/dev/null", "-w", "%{http_code} %{redirect_url}", "-H", f"Cookie: MCCSID={SID}", f"{srv.base}/gym.php"], capture_output=True, text=True)
    check("login.php" in r.stdout, "and a session of theirs opens nothing there", r.stdout)
    login = one(f"SELECT login_name FROM users WHERE userid = {WHO}")
    check(s.login(login, "")[0] is False and s.login("Vera Lindqvist (AI)", "x")[0] is False, "nobody logs in as one")

    # ---- a host that lets no PHP start another: the game asks its own web server
    NOPROC = ("-d", "disable_functions=proc_open,proc_close,proc_terminate")

    def door(told):
        return s.get("/cast_door.php", {"ask": base64.b64encode(told.encode()).decode()})

    MARK = "ab" * 16
    got = door(ask(mark=MARK))
    check(got[0] == 200 and "<main" in got[2] and f"{MARK} MCC-CAST:" in got[2], "cast_door.php opens a page for whoever can sign for it", (got[0], got[2][-300:]))
    no = {"a visit": s.get("/cast_door.php"), "a form": s.get("/cast_door.php", {"x": "1"}), "a list": s.get("/cast_door.php", {"ask[]": "1"}), "no signature": door(ask(mark=MARK).split(".", 1)[1]), "another game's": door(ask("x", mark=MARK)),
          "only the clock's code": door(ask(CODE, mark=MARK)), "an old one": door(ask(mark=MARK, at=int(time.time()) - 600)), "no word": door(ask()), "changed on the way": door(ask(mark=MARK).replace("gym.php", "bank.php"))}
    check(all(g[0] == 404 and g[2].strip() == "" for g in no.values()), "and nothing for anybody else", {k: (g[0], g[2][:100]) for k, g in no.items()})
    got = [door(ask(mark=MARK, page=p)) for p in ("staff_users.php", "sendcash.php", "../config.php", "cast_door.php")]
    check(all("<main" not in g[2] and "MCC-CAST-NO:not a page for them" in g[2] for g in got), "nor a page that is not for them, signed or not", [g[2][:100] for g in got])
    part("doorless", php=NOPROC)
    a = Session(srv.base)
    check(a.login("admin", "adminpass1")[0], "the owner comes in")
    sql("UPDATE settings SET conf_value = UNIX_TIMESTAMP() + 3000 WHERE conf_name = 'cast_hold'; UPDATE settings SET conf_value = 'This host has proc_open switched off' WHERE conf_name = 'cast_hold_why'")
    s.get("/staff_twelve.php")
    check(one("SELECT COUNT(*) FROM settings WHERE conf_name = 'cast_home' AND conf_value <> ''") == "0", "a stranger tells the game nothing about where it is")
    page = a.get("/staff_twelve.php")[2]
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'cast_home'") == srv.base + "/", "when the owner looks at their page the game learns its own address", one("SELECT conf_value FROM settings WHERE conf_name = 'cast_home'"))
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'cast_hold'") == "0" and "Waiting." not in page, "and whoever was waiting for that waits no longer")
    part("door", srv.base, php=NOPROC)
    part("play", "25", php=NOPROC)
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'cast_on'")

    # ---- the clock's last step
    SAID = r"^\d\d:\d\d:\d\d, \d+ ms: \d+ turns for residents, \d+ told\n$"
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'cast_on'; UPDATE settings SET conf_value = '0' WHERE conf_name IN ('cast_hold', 'cast_fails', 'cast_round_at'); UPDATE v4_cast SET due = 1, since = UNIX_TIMESTAMP(), state = 'here'")
    before = one("SELECT COUNT(*) FROM v4_writer_log")
    code, out, err = run("clock.php", f"code={CODE}")
    check(code == 0 and re.match(SAID, out) and int(one("SELECT conf_value FROM settings WHERE conf_name = 'cast_round_at'")) > 0, "without a key the clock says its one line, and the round has looked in", (out, err))
    check(one("SELECT COUNT(*) FROM v4_writer_log") == before, "and asked for nothing")
    r = s.get(f"/clock.php?code={CODE}")
    check(r[0] == 200 and re.match(SAID, r[2]), "fetched from the web as well", r[2])
    # with somebody to answer, slowly: the clock's own locks are free meanwhile
    fake = os.path.join(ROOT, "cast_fake_writer.php")
    with open(fake, "w") as f:
        f.write("""<?php $GLOBALS['mcc_writer_http'] = function (string $json): array { touch(__DIR__ . '/cast_fake_asked'); sleep(3); return [200, json_encode(['stop_reason' => 'end_turn', 'content' => [['type' => 'text',
            'text' => json_encode(['do' => 'look', 'page' => 'gym.php', 'n' => 0, 'fields' => [], 'note' => 'n', 'minutes' => 0])]], 'usage' => ['input_tokens' => 10, 'output_tokens' => 10]])]; };""")
    for name in ("gate.lock", "clock.lock"):
        open(os.path.join(ROOT, "engine", name), "w").close()
    sql("UPDATE settings SET conf_value = '200' WHERE conf_name = 'cast_cap'; DELETE FROM v4_cast_log; UPDATE v4_cast SET due = 1, sitting = 0")
    asked = os.path.join(ROOT, "cast_fake_asked")
    began = time.time()
    p = subprocess.Popen(["php", "-d", f"auto_prepend_file={fake}", "clock.php", f"code={CODE}"], cwd=ROOT, stdout=subprocess.PIPE, text=True)
    line = p.stdout.readline()
    first = time.time() - began
    while not os.path.exists(asked) and time.time() - began < 30:
        time.sleep(0.05)
    free = []
    for name in ("clock.lock", "gate.lock"):
        with open(os.path.join(ROOT, "engine", name)) as f:
            try:
                fcntl.flock(f, fcntl.LOCK_EX | fcntl.LOCK_NB)
                free.append(name)
            except OSError:
                pass
    check(free == ["clock.lock", "gate.lock"], "while they wait for an answer an update could begin", free)
    code, out, _ = run("clock.php", f"code={CODE}")
    check(p.poll() is None and re.match(SAID, out), "and the next clock does its minute", out)
    # an update takes the gate: the round ends by itself
    with open(os.path.join(ROOT, "engine", "gate.lock")) as f:
        fcntl.flock(f, fcntl.LOCK_EX)
        rest = p.communicate(timeout=60)[0]
        took = time.time() - began
    check(re.match(SAID, line) and rest == "", "it had said its line before, and says no more", (line, rest))
    check(took < 30 and p.returncode == 0 and first < 25, "and with the gate shut they stop", (first, took))
    os.unlink(asked)
    sql("DELETE FROM v4_cast_log; UPDATE v4_cast SET due = 1, sitting = 0")
    began = time.time()
    code, out, _ = run("-d", f"auto_prepend_file={fake}", "clock.php", f"code={CODE}")
    took = time.time() - began
    check(re.match(SAID, out) and int(one("SELECT COUNT(*) FROM v4_cast_log")) >= 2 and took < 80, "left alone a round is over in good time, and some have moved", (out, took, one("SELECT COUNT(*) FROM v4_cast_log")))
    for name in (fake, asked, os.path.join(ROOT, "engine", "gate.lock"), os.path.join(ROOT, "engine", "clock.lock")):
        if os.path.exists(name):
            os.unlink(name)

check(one("SELECT COUNT(*) FROM v4_faults") == "0", "nothing broke behind any of it", sql("SELECT page, what FROM v4_faults"))
part("play", os.environ.get("CAST_MOVES", "90"))
print(f"\n{failed} failed" if failed else "\nall passed")
sys.exit(1 if failed else 0)
