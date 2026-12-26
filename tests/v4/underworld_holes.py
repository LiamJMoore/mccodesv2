#!/usr/bin/env python3
"""LMCodes: the underworld with somebody trying to lose by it, to gain by it, or to see through it: players in every awkward place and every row of theirs, and every page there is before and after everything nobody may know.
python3 tests/v4/underworld_holes.py  (reinstalls the game it is run in, with --world)"""
import json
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:2500]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


def fresh(what):
    c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))
    r = php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world", "--players=12")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    check(r.returncode == 0, what, r.stdout[-300:] + r.stderr[-300:])


fresh("a whole world")
r = php("tests/v4/underworld_holes_engine.php")
print(r.stdout, end="")
check(r.returncode == 0 and "all good" in r.stdout and "Warning" not in r.stderr, "players in every awkward place", r.stderr[-900:])

print("# what nobody may know")
fresh("another one, to look at")
t = php("tests/v4/underworld_holes_engine.php", "town")
check(t.returncode == 0 and t.stdout.startswith("{"), "a town with two files, a plan and some friends", (t.stdout + t.stderr)[-900:])
g = json.loads(t.stdout)["g"]
who = [int(r[0]) for r in sql(f"SELECT userid FROM users WHERE gang IN ({', '.join(map(str, g[:4]))}) AND user_level = 0 ORDER BY userid")]
PAGES = ["underworld.php" + at for at in ("", "?at=gangs", "?at=sides", "?at=law", "?at=talk", "?city=1", "?city=2", "?city=3")] \
    + [f"gangs.php?action={a}" for a in ("", "list", "wars")] + [f"gangs.php?action={a}&ID={x}" for x in g for a in ("view", "userlist")] \
    + ["gangcentral.php", "gangwars.php", "wire.php", "newspaper.php", "power.php", "record.php", "pacts.php", "follow.php", "world.php", "year.php", "history.php", "chronicle.php", "stories.php", "residents.php", "kingmaker.php", "heist.php", "turf.php",
       "firms.php", "jail.php", "hospital.php", "halloffame.php", "bounties.php", "spy.php", "vaults.php", "founders.php", "dynasties.php", "explore.php", "streets.php", "events.php", "mailbox.php", "userlist.php", "search.php", "thetwelve.php", "ledger.php"] \
    + [f"pacts.php?g={x}" for x in g[:4]] + [f"viewuser.php?u={u}" for u in who[:40]]
CASH = r"(?<=<dt>Cash on them</dt><dd>)[^<]*|"                        # what a resident has on them goes up and down all day
CLOCK = re.compile(CASH + r"\d+ queries.*?(?=<)|verf[\"'= a-z]*value=[\"'][^\"']*[\"']|data-[a-z-]*=[\"'][^\"']*[\"']|\b\d+ (?:second|minute|hour)s?\b|\b\d?\d:\d\d(?::\d\d)?(?: ?[ap]m)?\b|(?i:just now|a moment ago)|\b[0-9a-f]{32,}\b|\d+(?:\.\d+)? ?ms", re.S)


def read(s):
    out = {}
    for p in PAGES:
        code, _, page = s.get("/" + p)
        # what somebody reads, and every address on it, under the clock, the weather and the view, which are of the moment
        page = page.split("class='sound-btn'")[-1].split('<main class="main">')[-1]
        out[p] = (code, [w for w in re.split(r"\s*\n\s*|(?<=>)", CLOCK.sub("", page)) if w.strip()])
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 21700))) as srv:
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "a curious player")
    read(s)                                                          # a new game winds a good many clocks, and some things are said once
    was, still = read(s), read(s)
    noisy = {p for p in PAGES if was[p] != still[p]}
    check(sum(was[p][0] == 200 for p in PAGES) > 80 and not [p for p in noisy if p.startswith("underworld") or p.startswith("gangs.php")], "a hundred pages read the same twice", sorted(noisy))
    did = php("tests/v4/underworld_holes_engine.php", "secret")
    done = json.loads(did.stdout) if did.stdout.startswith("{") else {}
    check(len(done) > 8 and not any(done.values()), "an ear for the law and one for a gang, a detective who is paid, a warrant, a friend who means to turn, a word on the telephone, arms, a grudge, a quiet treaty", did.stdout + did.stderr[-600:])
    now = read(s)
    # a page about them may not differ at all; on one about everything, whatever has one of them in it may not
    names = [x[0] for x in sql(f"SELECT gangNAME FROM gangs WHERE gangID IN ({', '.join(map(str, g))})")] + [re.sub(r" \(.*", "", x[0]) for x in sql(f"SELECT username FROM users WHERE gang IN ({', '.join(map(str, g))}) AND user_level = 0")]
    ours = lambda p, x: p.split(".")[0] in ("underworld", "gangs", "viewuser", "pacts", "jail") or any(n in " ".join(x[0] + x[1]) for n in names)
    seen = {p: ([x for x in now[p][1] if x not in was[p][1]][:6], [x for x in was[p][1] if x not in now[p][1]][:6]) for p in PAGES if now[p] != was[p] and p not in noisy}
    seen = {p: x for p, x in seen.items() if ours(p, x)}
    check(not seen, "and not one page says anything else after it", json.dumps(seen, indent=1))
    said = [x[0] for x in sql("SELECT line FROM v4_uw_log WHERE open = 0 AND kind IN ('tell', 'plan', 'turn', 'ear', 'bent', 'hand') ORDER BY id")]
    pages = " ".join(" ".join(x[1]) for x in now.values())
    check(len(said) > 5 and not [x for x in said if x[:60] in pages], "nor is a line of the secret book on any of them", said[:5])

print("\nall good" if not failed else f"\n{failed} failed")
sys.exit(1 if failed else 0)
