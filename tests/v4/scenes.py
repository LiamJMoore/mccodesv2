#!/usr/bin/env python3
"""The crimes page: its places, its drawings, what happened shown where it happened, the next crime in one press, and why a chance is what it is.

    python3 tests/v4/scenes.py          (needs a fresh game from tools/dev/setup.php)
"""
import gzip
import html
import os
import re
import subprocess
import sys
import threading
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
PAGE = "/criminal.php"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def token(b):
    m = re.search(r"name='verf' value='([^']+)'", b)
    return m.group(1) if m else ""


def fit(**more):
    """player 2, free, and with nothing left over from the last thing tried"""
    for t in ("v4_heat", "v4_chases"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    now = dict({"brave": 30, "maxbrave": 30, "jail": 0, "hospital": 0, "level": 10, "exp": 0, "pace_seen": 0, "will": 100, "maxwill": 200, "hp": 600, "maxhp": 600}, **more)
    sql("UPDATE users SET " + ", ".join(f"{k} = {v}" for k, v in now.items()) + " WHERE userid = 2")


def section(b):
    """the place that is open: its number and what is in it"""
    found = re.findall(r"<section class='kind' id='kind-(\d+)' data-kind='\d+'>(.*?)</section>(?=<section class='kind'|<details)", b, re.S)
    return (int(found[0][0]), found[0][1]) if len(found) == 1 else (None, "")


def crime(b, n):
    m = re.search(rf"<li class='crime[^>]*id='crime-{n}'>.*?</li>", b, re.S)
    return m.group(0) if m else ""


def why(li):
    """the lines of a breakdown as [what, points], and what it says they come to"""
    lines = [(html.unescape(a), int(html.unescape(n).replace("\u2212", "-").replace("+", ""))) for a, n in re.findall(r"<dt>([^<]*)</dt><dd style='[^']*'>([^<%]*)</dd>", li)]
    total = re.search(r"class='sum'>.*?>(\d+)%</dd>", li, re.S)
    return lines, int(total.group(1)) if total else None


def drawn(b):
    return re.findall(r"#([a-z0-9-]+)'", re.search(r"<svg class='haunt'.*?</svg>", section(b)[1], re.S).group(0))


def main():
    r = subprocess.run(["php", "tests/v4/scenes_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout + r.stderr, end="")
    check(r.returncode == 0, "the rules hold")
    with Server(int(os.environ.get("MCC_TEST_PORT", "8100"))) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("DELETE FROM crimes")
        sql("DELETE FROM crimegroups")
        sql("INSERT INTO crimegroups (cgID, cgNAME, cgORDER, craft) VALUES (81, 'Loose Change', 1, ''), (82, 'After Hours', 2, ''), (83, 'Fixtures <i>and</i> fittings', 3, 'sea'), (84, 'Old Families', 4, '')")
        sql("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP, crimeHOURS) VALUES "
            "(801, 'Empty the wishing well', 1, '100', 50, 81, 'a ', 'b', 'c', 'd', 3, 'x', 1, ''), (802, 'Burgle a dentist', 9, 'min(95, 48 + LEVEL*1.2 + min(WILL/20, 8))', 680, 82, 'a ', 'b', 'c', 'd', 7, 'x', 1, ''),"
            "(803, 'Certain to fail', 9, '0-90', 900, 82, 'a ', 'b', 'Nothing.', 'Cuffs.', 7, 'x', 1, ''), (804, 'Sell the pier', 12, '70', 1000, 83, 'a ', 'b', 'c', 'd', 7, 'x', 1, ''), (805, 'Fix a duel', 144, '60', 20000, 84, 'a ', 'b', 'c', 'd', 60, 'x', 1, '')")
        sql("UPDATE userstats SET strength = 230, agility = 230, guard = 230, labour = 150, IQ = 45 WHERE userid = 2")
        sql("DELETE FROM v4_craft WHERE userid = 2")
        sql("DELETE FROM v4_crime_mastery WHERE userid = 2")
        sql("DELETE FROM v4_crime_streak WHERE userid = 2")

        # ---- the page as it is met
        fit()
        code, _, b = s.get(PAGE)
        check(code == 200 and not re.search(r"(Warning|Notice|Fatal error|Deprecated)</b>|LMCodes notice", b), "the page opens")
        tiles = re.findall(r"<a href='criminal\.php\?g=(\d+)' data-kind='\d+'([^>]*)>.*?<b>(.*?)</b><small>(.*?)</small>(?:<em>(.*?)</em>)?</a>", b, re.S)
        check([t[0] for t in tiles] == ["81", "82", "83", "84"] and sum("aria-current" in t[1] for t in tiles) == 1 and tiles[2][2] == "Fixtures &lt;i&gt;and&lt;/i&gt; fittings", "a row of places, one of them open", tiles)
        check(tiles[3][3] == "From level 67" and "far" in tiles[3][1] and tiles[3][4] == "" and tiles[1][4] == "2 new", "what is new is counted, and what is out of reach says from which level", tiles)
        pics = [re.search(r"crimes\.svg\?\d+#([a-z-]+)'", crime(b, n)).group(1) for n in (801, 802, 804, 805)]
        check(pics == ["well", "tooth", "t-sea", "duel"], "each crime has its own drawing, and one staff made up has its trade's", pics)
        check(re.findall(r"places\.svg\?\d+#(loose|hours|quay|manor)'", "".join(re.findall(r"<svg class='haunt'.*?</svg>", b, re.S))) == ["loose", "hours", "quay", "manor"], "and each kind its own place")
        check(all(f"id='do-{n}'" in b for n in (801, 802, 803, 804, 805)) and "About level 67" in crime(b, 805) and "Need 114 more" in crime(b, 805) and "class='why'" not in crime(b, 805), "every crime is in the page, whichever place is open")
        best = re.search(r"class='play best'>.*?name='c' value='(\d+)'", b, re.S)
        check(best and best.group(1) == "804" and "class='play again'" not in b and "Best now" in crime(b, 804), "a player who has done nothing is offered the best they can do, and nothing to do again", best and best.group(0)[-80:])
        check(section(b)[0] == 83, "and stands where that is", section(b)[0])

        # ---- why
        lines, total = why(crime(b, 802))
        dial = int(re.search(r"class='dial' style='--v:(\d+)'", crime(b, 802)).group(1))
        check(dict(lines).get("The job itself") == 48 and dict(lines).get("Level 10") == 12 and dict(lines).get("Will, 100 left") == 5 and sum(n for _, n in lines) == total == dial, "why: the job, your level, your will, and the rest, and it comes to the figure on the dial", (lines, total, dial))
        sums = [(n, sum(x for _, x in why(crime(b, n))[0]), why(crime(b, n))[1]) for n in (801, 802, 803, 804)]
        check(all(a == t for _, a, t in sums) and sums[2][2] == 0, "every one of them adds up, the hopeless too", sums)
        sql("INSERT INTO v4_craft (userid, skill, kit, finds, seen, job) VALUES (2, '{\"locks\":60000}', '{\"locks\":400}', '{}', '[]', '')")
        sql("INSERT INTO v4_crime_mastery VALUES (2, 802, 60)")
        b = s.get(PAGE)[2]
        after, total2 = why(crime(b, 802))
        check(dict(after).get("Rank in this crime: regular") == 2 and dict(after).get("Roll of picks") == 3 and dict(after).get("Skill at locks") == 3 and total2 == total + 8 == sum(n for _, n in after), "rank, tools and skill each say what they add", (after, total, total2))
        check("Would help" in crime(b, 804) and "dark lantern and a tide table <b>+3</b>" in crime(b, 804) and "roll of picks" not in crime(b, 802).split("Would help")[-1], "and what would help is only what you have not got")

        # ---- the one looked at, the one asked for, the one worked in
        check(section(s.get(PAGE + "?g=84")[2])[0] == 84 and section(s.get(PAGE + "?c=801")[2])[0] == 81, "an address can name a place or a crime")
        odd = [section(s.get(PAGE + q)[2])[0] for q in ("?g=999", "?g=-1", "?g[]=84", "?g=84x", "?c=99999")]
        check(odd == [83] * 5, "nonsense in it is ignored", odd)

        # ---- a crime, and again
        fit()
        (_, _, b), _ = s.form(PAGE, {"c": "801"})
        at, inside = section(b)
        check(at == 81 and "data-outcome='win'" in inside or "data-outcome='jackpot'" in inside, "what happened is told in the place it happened", at)
        check("run0" in drawn(b) and "bag" in drawn(b) and "aria-label='The square, with telephone boxes, a wishing well and a bus. You are away with it'" in inside, "and drawn: away with the bag", drawn(b))
        check(re.search(r"class='play again'>.*?name='c' value='801'.*?<button id='again'>", b, re.S) and one("SELECT last FROM v4_craft WHERE userid = 2") == "801", "the same again is one press away")
        b2 = s.get(PAGE)[2]
        check(section(b2)[0] == 81 and "data-outcome" not in b2 and "you0" in drawn(b2), "the page remembers where you were, and tells it once")
        t = re.search(r"class='play again'><input type='hidden' name='verf' value='([^']+)'", b2).group(1)
        money = int(one("SELECT money FROM users WHERE userid = 2"))
        s.get(PAGE, {"c": "801", "verf": t})
        s.get(PAGE, {"c": "801", "verf": t})
        check(int(one("SELECT money FROM users WHERE userid = 2")) > money and one("SELECT done FROM v4_crime_mastery WHERE userid = 2 AND crime = 801") == "2" and one("SELECT brave FROM users WHERE userid = 2") == "28", "a press of it counts once, however often it is sent")

        # ---- eight at once on brave for two
        fit(brave=2)
        ready = []
        for _ in range(8):
            x = Session(srv.base)
            x.login("player1", "playerpass1")
            ready.append((x, token(x.get(PAGE)[2])))
        gate = threading.Barrier(8)

        def go(x, k):
            gate.wait()
            x.get(PAGE, {"c": "801", "verf": k})
        ts = [threading.Thread(target=go, args=a) for a in ready]
        [x.start() for x in ts]
        [x.join() for x in ts]
        check(one("SELECT done FROM v4_crime_mastery WHERE userid = 2 AND crime = 801") == "4" and one("SELECT brave FROM users WHERE userid = 2") == "0", "eight presses at one moment on brave for two are two crimes")

        # ---- going wrong
        seen = {}
        for _ in range(60):
            fit()
            (_, _, b), _ = s.form(PAGE, {"c": "803"})
            title = re.search(r"data-outcome='lose'.*?<h4>(.*?)</h4>", b, re.S)
            seen.setdefault(title.group(1) if title else "?", b)
            if {"Caught", "It went wrong"} <= set(seen):
                break
        check(set(seen) == {"Caught", "It went wrong"}, "a crime that cannot come off ends two ways", list(seen))
        check({"cop", "cell", "hands3"} <= set(drawn(seen["Caught"])) and "You are out in" in section(seen["Caught"])[1] and "down3" in drawn(seen["It went wrong"]), "caught: two constables and the bars. Slipped: flat on your back. And at level 70 of the trade you look the part", [drawn(x) for x in seen.values()])
        check("<button id='again' disabled>" in seen["Caught"] and "class='play best'" not in seen["Caught"], "and nothing is offered to somebody in a cell")
        fit(jail=5)
        b = s.get(PAGE)[2]
        check("You are in jail" in b and "class='quick" not in b, "who finds the page shut when they come back")
        fit(brave=1)
        b = s.get(PAGE)[2]
        check("Need 8 more, about 15 min" in b and re.search(r"class='play best'>.*?name='c' value='801'", b, re.S), "short of brave for the last one, it says how long, and offers what can be done")

        # ---- somebody else's words, and the size of it
        sql("UPDATE crimes SET crimeNAME = '<b>x</b>\\'><script>' WHERE crimeID = 804")
        b = s.get(PAGE)[2]
        check("<script>'" not in b and "&lt;b&gt;x&lt;/b&gt;" in b, "a name is only ever a name")
        q = int(re.search(r'class="foot">(\d+) queries', s.get(PAGE)[2]).group(1))
        check(q <= 25, f"the page needs 25 queries or fewer: {q}")
        sizes = {}
        for f in ("places", "crimes"):
            at = re.search(rf"images/{f}\.svg\?\d+", b).group(0)
            body = urllib.request.build_opener(urllib.request.ProxyHandler({})).open(f"{srv.base}/{at}", timeout=20).read()
            sizes[f] = len(gzip.compress(body, 6))
        check(sizes["places"] <= 18000 and sizes["crimes"] <= 10000, "both sheets of drawings are small, and fetched once", sizes)
        check(one("SELECT COUNT(*) FROM v4_faults") == "0", "and no fault was written down on the way", sql("SELECT * FROM v4_faults LIMIT 2"))
    print("All good." if not failed else f"{failed} FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
