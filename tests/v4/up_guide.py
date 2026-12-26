#!/usr/bin/env python3
"""The guide covers the whole game and opens from every page, and there is a medal for everything there is a counter for:
what had been done before counts at once, is paid once, and nothing private is shown to anybody else.

    python3 tests/v4/up_guide.py        (needs a fresh game from tools/dev/setup.php)
"""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

HIDDEN = {"saga.php", "secrets.php"}              # found by looking: the guide says nothing of them, and the button on them is the plain one
UNCOUNTED = {"daily", "chat"}                     # the streak has the medals for daily rewards; chat is never counted
MOST_MONEY = 305000                               # all the new medals together, over a whole life in the game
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


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """a few lines inside the game; what they return, through JSON"""
    top = ("error_reporting(E_ALL); $_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; "
           "set_error_handler(function ($n, $s, $f, $l) { throw new ErrorException(\"$s in $f:$l\"); });\n"
           "$out = (function () use ($db) { %s })(); while (ob_get_level()) { ob_end_clean(); }\n"
           "array_walk_recursive($out, function (&$v) { $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'Windows-1252') : $v; }); echo '<<<' . json_encode($out);") % (ROOT, code)
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top, capture_output=True, text=True, cwd=ROOT)
    if "<<<" not in r.stdout:
        raise RuntimeError((r.stdout + r.stderr)[-900:])
    return json.loads(r.stdout.split("<<<", 1)[1])


def the_guide(server, s):
    g = php("""$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 2'); $pages = [];
        foreach (city_links(['gang' => 1, 'donatordays' => 5] + $ir) as $l) { $pages[] = $l[0]; }
        $keys = []; foreach ($pages as $href) { parse_str((string)parse_url($href, PHP_URL_QUERY), $q); $keys[$href] = guide_key((string)strtok($href, '?'), (string)($q['see'] ?? '')); }
        $boxes = []; foreach (array_keys(guide_topics()) as $k) { $boxes[$k] = guide_box($k); }
        return ['keys' => $keys, 'boxes' => $boxes, 'map' => require 'engine/guide/pages.php', 'words' => require 'engine/guide/words.php',
            'bank' => MCC_BANKS['bankmoney']['year'], 'bail' => MCC_BAIL_PER_LEVEL, 'fade' => MCC_HEAT_FADE, 'low' => MCC_HEAT_LOW_HOURS, 'mug' => MCC_BANK_MUG_PERCENT];""")
    bare = sorted(h for h, k in g["keys"].items() if k == "" and h.split("?")[0] not in HIDDEN | {"index.php", "helptutorial.php"})
    check(len(g["keys"]) > 70 and bare == [], "every place in the city and every office has its topic in the guide", bare)
    mapped = [p for ps in g["map"].values() for p in ps]
    check(len(mapped) == len(set(mapped)) and all(k in g["boxes"] for k in g["map"]) and all(os.path.isfile(os.path.join(ROOT, p.split("?")[0] + ".php")) for p in mapped),
          "every page is explained once, by a topic that exists, and is itself a page")
    told = json.dumps([g["boxes"], g["words"]]).lower()
    check(not {p[:-4] for p in HIDDEN} & {p.split("?")[0] for p in mapped} and not re.search(r"saga|secrets\.php|second story|chalk mark", told), "what is found by looking is not given away")
    dead = [(k, h) for k, b in g["boxes"].items() for h in re.findall(r"href='([a-z_0-9]+\.php)", b) if not os.path.isfile(os.path.join(ROOT, h))]
    empty = [k for k, b in g["boxes"].items() if len(re.sub("<style>.*?</style>|<[^>]+>", "", b)) < 120 or re.search(r"\{\$|MCC_[A-Z]", re.sub("<style>.*?</style>", "", b, flags=re.S))]
    check(len(g["boxes"]) >= 100 and dead == [] and empty == [], f"all {len(g['boxes'])} topics have something to say, and lead to pages that exist", (dead, empty))
    check(f"{g['bank']}% a year" in g["boxes"]["bank"] and f"${g['bail']:,} a level" in g["boxes"]["jail"] and f"{g['fade']} points in 100 an hour" in g["boxes"]["heat"] and f"for {g['low']} hours" in g["boxes"]["heat"], "figures come from what the game itself goes by")
    lost = [w[0] for w in g["words"] if w[1] not in g["boxes"] or len(w[2]) > 115 or "{" in w[2]]
    check(len(g["words"]) > 70 and lost == [], "every word in the index leads somewhere, and has a short answer", lost)

    # one tap from every page
    want = {"gym.php": "gym", "criminal.php": "crimes", "criminal.php?see=name": "elders", "bank.php": "bank", "heat.php": "heat", "jail.php": "jail", "cardroom.php": "cards", "mailbox.php": "talk", "job.php": "jobs", "viewuser.php?u=3": "plates"}
    got = {}
    for p in want:
        m = re.search(r"<a class='gd-how' data-guide href='helptutorial\.php\?t=(\w+)'", s.get("/" + p)[2])
        got[p] = m.group(1) if m else None
    check(got == want, "a page's button opens the page's own topic", got)
    for p in sorted(HIDDEN):
        body = s.get("/" + p)[2]
        check("<a class='gd-how' href='helptutorial.php'>" in body, f"{p}: the button is there and gives nothing away")
    check("gd-how'" not in s.get("/helptutorial.php")[2], "the guide does not offer itself")

    code, head, body = s.get("/helptutorial.php?t=heat&pop=1")
    check(code == 200 and "utf-8" in head["Content-Type"] and "<h2" in body and "Heat" in body and "<html" not in body and "player1" not in body and "<script" not in body, "a topic by itself, with nothing of the player's in it", (code, body[:200]))
    check(s.get("/helptutorial.php?t=nonsense&pop=1")[0] == 404 and Session(server.base).get("/helptutorial.php?t=heat&pop=1")[0] == 401, "not one that does not exist, and not for a stranger")

    # looking for a word, with and without JavaScript
    for w, k in (("heat", "heat"), ("bail", "jail"), ("will", "bars"), ("interest", "bank"), ("heir", "family"), ("BAIL", "jail")):
        d = json.loads(s.get("/goto.php?q=" + w)[2])
        first = d["guide"][0] if d.get("guide") else {}
        body = s.get("/helptutorial.php?q=" + w)[2]
        check(first.get("key") == k and first["name"] and first["say"] and f"helptutorial.php?t={k}'" in body.split("gd-found", 1)[-1].split("</section>")[0], f"{w} gives the answer in the Go to box and in the guide", d)
    page = s.get("/helptutorial.php?q=%3Cscript%3Ealert(1)%3C/script%3E")[2]
    check("<script>alert(1)" not in page and "Nothing under" in page, "a word it does not know is said so, and stays a word")
    check(all("guide" not in json.loads(s.get("/goto.php?q=" + q)[2]) for q in ("secret", "x")), "secrets stay secret, and one letter is not a question")


def the_medals():
    m = php("""$goals = []; $stated = []; foreach (MCC_ACHIEVEMENTS as $k => $a) { $goals[$k] = achievement_goal($a); $stated[$k] = medal_shelf($a['stat']) !== 'odds' && isset(MCC_MEDAL_ICONS[$a['stat']]) && medal_svg($k) !== '' && medal_svg($k, false) !== ''; }
        return ['all' => MCC_ACHIEVEMENTS, 'stats' => array_keys(MCC_PROGRESS), 'goals' => $goals, 'drawn' => $stated, 'merit' => array_filter(array_combine(array_keys(MCC_ACHIEVEMENTS), array_map('achievement_merit', array_keys(MCC_ACHIEVEMENTS)))),
            'icons' => array_diff(MCC_MEDAL_ICONS, array_keys(MCC_ICONS)), 'labels' => MCC_PROGRESS, 'fame' => MCC_FAME_POINTS, 'quiet' => MCC_QUIET_COUNTERS, 'steps' => require 'engine/schema/326-medals.php'];""")
    without = set(m["stats"]) - {a["stat"] for a in m["all"].values()} - UNCOUNTED
    check(without == set(), "every counter has a medal", without)
    plain = [k for k, g in m["goals"].items() if g.startswith(m["labels"][m["all"][k]["stat"]] + ":")]
    check(plain == [] and all(m["drawn"].values()) and not m["icons"] and len(set(a["name"] for a in m["all"].values())) == len(m["all"]), "each says what it asks, has a shelf and a picture that exists, and a name of its own", (plain, [k for k, v in m["drawn"].items() if not v], m["icons"]))
    new = {k: a for k, a in m["all"].items() if a.get("merit") is False}
    check(len(new) == 60 and len(m["merit"]) == len(m["all"]) - 60 == 66 and all(a["crystals"] == 0 for a in new.values()) and sum(a["money"] for a in new.values()) <= MOST_MONEY,
          "the new ones pay a little money, no gold and no merit, and merits are as many as they were", sum(a["money"] for a in new.values()))
    past = {k: (st, int(n)) for k, st, n in re.findall(r"`userid`, '(\w+)', UNIX.*?`stat` = '(\w+)' AND `p`\.`amount` >= (\d+)", "\n".join(m["steps"]))}
    # nobody had done a turn in a disaster before there were any (ActsWork.php), so there is no past to pay for
    check(past == {k: (a["stat"], a["target"]) for k, a in new.items() if a["stat"] != "relief"}, "what is given for the past is what the medals ask for", set(past) ^ set(new))
    check(not set(m["quiet"]) & set(m["fame"]) and not {"crime_money", "heist_money", "trade_profit", "run_profit", "travel", "shop_buy", "firms"} & set(m["fame"]) and list(m["fame"])[:6] == ["fights_won", "bounties", "missions", "crimes", "crafted", "daily"],
          "fame gives nothing for money, for what money buys, or away what is private")
    return m


def again():
    """what the update does to a game that is already going, a second time over"""
    php("""foreach (require 'engine/schema/326-medals.php' as $q) { str_starts_with($q, 'ALTER') ? $db->change_table($q) : $db->run($q); } return [1];""")


def the_past(s, other, m):
    sql("DELETE FROM v3_achievements")
    sql("DELETE FROM v3_progress")
    sql("DELETE FROM events")
    sql("UPDATE users SET new_events = 0, money = 5000, laston = UNIX_TIMESTAMP() WHERE userid IN (2, 3)")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'hunts', 55), (2, 'pots', 10), (2, 'prowls', 3), (2, 'unmasked', 1), (2, 'secrets', 3), (2, 'travel', 9), (3, 'pots', 9)")
    again()
    again()
    held = {r[0] for r in sql("SELECT ach FROM v3_achievements WHERE userid = 2")}
    check(held == {"hunts_5", "hunts_50", "pots_10", "prowls_3", "unmasked_1", "secrets_3"} and num("SELECT COUNT(*) FROM v3_achievements WHERE userid = 3") == 0, "what was done before the medal was made counts, and one short does not", held)
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3") == 0 and num("SELECT new_events FROM users WHERE userid = 2") == 1 and num("SELECT money FROM users WHERE userid = 2") == 5000,
          "one message about all of it, to those it is about, however often the update runs")
    owed = sum(m["all"][k]["money"] for k in held)
    page = s.get("/achievements.php")[2]
    check(f"Take ${owed:,}" in page, "the page says what is waiting", owed)
    s.form("/achievements.php?m=hunts_50", {"do": "wear", "m": "hunts_50"}, "/achievements.php?m=hunts_50")
    check(one("SELECT title FROM v4_showcase WHERE userid = 2") == "hunts_50", "a medal can be worn while money is still waiting on the same page")
    sql("DELETE FROM v4_showcase WHERE userid = 2")
    page = s.get("/achievements.php?m=hunts_50")[2]
    verf = re.search(r"name='verf' value='([^']+)'", page[page.index("owedm"):]).group(1)
    together([lambda: s.get("/achievements.php", {"do": "past", "verf": verf})] * 4)
    together([lambda: php("return [achievements_past_take(2)];")] * 3)
    check(num("SELECT money FROM users WHERE userid = 2") == 5000 + owed and num("SELECT COUNT(*) FROM v3_achievements WHERE past = 1") == 0, "taken by several hands at once, it is paid once", num("SELECT money FROM users WHERE userid = 2") - 5000)
    again()
    check(num("SELECT COUNT(*) FROM v3_achievements WHERE past = 1") == 0 and "owedm" not in s.get("/achievements.php")[2], "and it does not come back")
    # the city's book, if it is first opened after the update, names nobody as first out of several who were given a medal at the same second
    sql("DELETE FROM v4_chronicle WHERE kind = 'first'")
    sql("DELETE FROM v4_chronicle_read WHERE source = 'counters'")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (3, 'unmasked', 1), (3, 'hunts', 1), (3, 'bouts', 1)")
    sql("INSERT INTO v3_achievements (userid, ach, earned) VALUES (3, 'unmasked_1', (SELECT x.earned FROM (SELECT earned FROM v3_achievements WHERE userid = 2 AND ach = 'unmasked_1') AS x))")
    php("chronicle_gather(); return [1];")
    first = {re.search(r'"what":"(\w+)"', d).group(1): int(u) for u, d in sql("SELECT who, data FROM v4_chronicle WHERE kind = 'first'")}
    check(first.get("unmask") == 0 and first.get("bout") == 3, "the city's book does not guess who was first among those the update paid together", first)
    sql("DELETE FROM v3_progress WHERE userid = 3 AND stat IN ('unmasked', 'hunts', 'bouts')")
    sql("DELETE FROM v3_achievements WHERE userid = 3")
    # from here on a medal comes as it is won
    sql("DELETE FROM events")
    was = num("SELECT money FROM users WHERE userid = 2")
    together([lambda: php("return [progress_add(2, 'travel')];")] * 4)
    check(num("SELECT money FROM users WHERE userid = 2") == was + m["all"]["travel_10"]["money"] and num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == 1, "a medal won by four things at the same moment is one medal")
    check(php("return [merit_earned(2)];") == [0], "none of these is a merit to spend")
    sql("INSERT INTO v3_achievements (userid, ach, earned) VALUES (2, 'crimes_10', 1)")
    check(php("return [merit_earned(2)];") == [1], "an older one still is")


def the_wall(server, s, other, m):
    mine, theirs = s.get("/achievements.php")[2], other.get("/achievements.php?u=2")[2]
    quiet = [a["name"] for a in m["all"].values() if a["stat"] in m["quiet"]]
    check(all(n in mine for n in quiet) and not [n for n in quiet if n in theirs] and "eyes only" not in theirs, "what is private is on your own wall, and not on it when somebody else looks")
    seen = other.get("/viewuser.php?u=2")[2] + other.get("/record.php?u=2")[2]
    check(not [n for n in quiet if n in seen] and not [q for q in m["quiet"] if m["labels"][q] in seen], "nor on a profile, nor in the police file")
    check(all(m["labels"][q] in s.get("/record.php")[2] for q in m["quiet"]), "your own file still has everything")
    check("What Was That" not in other.get("/achievements.php")[2] and "What Was That" not in other.get("/achievements.php?m=secrets_3")[2], "somebody who has found nothing is not told there is something to find")
    n = php("$t = array_column(api_top('achievements', 50), 'value', 'id'); return [$t[2] ?? 0, api_player(2)['achievements'], count(achievements_earned(2))];")
    check(n[0] == n[1] == n[2] - 3 > 0, "the public board counts the medals anybody may see, and the difference tells nobody the rest", n)
    big = s.get("/achievements.php?m=hunts_50")[2]
    check("Nobody else has it" in big and "Be known as Nobody Gets Away" in big, "a medal can be looked at, with how many have it")
    check("id='one'" not in other.get("/achievements.php?u=2&m=prowls_3")[2] and "Nobody else is shown this one" in s.get("/achievements.php?m=prowls_3")[2], "a private one only by whoever has it")
    sql("DELETE FROM v4_showcase WHERE userid = 2")
    sql("INSERT INTO v4_showcase (userid, back, `lead`, title, hide) VALUES (2, 'island', 'gang', '', 'pet')")
    s.form("/achievements.php?m=hunts_50", {"do": "wear", "m": "hunts_50"}, "/achievements.php?m=hunts_50")
    check(sql("SELECT back, `lead`, title, hide FROM v4_showcase WHERE userid = 2") == [["island", "gang", "hunts_50", "pet"]] and "Known as <b>Nobody Gets Away" in other.get("/viewuser.php?u=2")[2], "worn by name, and nothing else on the profile moves")
    s.form("/achievements.php?m=hunts_50", {"do": "wear", "m": "prowls_3"}, "/achievements.php?m=hunts_50")
    s.form("/achievements.php?m=hunts_50", {"do": "wear", "m": "gym_100000"}, "/achievements.php?m=hunts_50")
    check(one("SELECT title FROM v4_showcase WHERE userid = 2") == "hunts_50", "not one that is private, and not one you do not have")
    f = php("$t = array_column(fame_top(50), 'fame', 'userid'); $p = fame_of(2); $q = fame_of(3); return [$p['total'], (int)$t[2], $q['total'], (int)($t[3] ?? 0), array_sum(array_column($p['parts'], 3))];")
    check(f[0] == f[1] == f[4] == 55 * m["fame"]["hunts"] + 50 * 5 and f[2] == f[3], "fame counts the new things, the same on the board as on the page, and private medals not at all", f)
    page = s.get("/fame.php")[2]
    check("Fugitives brought in" in page and "more things count" in page and "places have moved" in page, "and the page says why places moved")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8856))) as server:
        s, other = Session(server.base), Session(server.base)
        check(s.login("player1", "playerpass1")[0] and other.login("player2", "playerpass2")[0], "log in")
        s.get("/index.php")
        other.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")       # nothing happens by itself while this runs
        the_guide(server, s)
        m = the_medals()
        the_past(s, other, m)
        the_wall(server, s, other, m)
    with open(os.path.join(ROOT, ".smoke-server.log"), errors="replace") as f:
        said = [line.strip()[:300] for line in f if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)|\[5\d\d\]:", line)]
    check(said == [], "and the server had nothing to complain of", said[:5])
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
