#!/usr/bin/env python3
"""Heists with people you know: asking by name, the same crew again, a crew with no promises, and the held breath. Two presses at
the same moment wherever only one may count, and every dollar of a job that somebody ran out on. Nothing here waits for luck or a date."""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
DAY = 86400


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def php(code):
    """a few lines inside the game, from the command line"""
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def together(calls):
    gate, out = threading.Barrier(len(calls)), []

    def go(c):
        gate.wait()
        out.append(c())
    ts = [threading.Thread(target=go, args=(c,)) for c in calls]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def clean():
    """nobody in a crew, nobody asked, players 2 to 4 fit, rested, known in the city and rich enough"""
    for t in ("v4_heists", "v4_heist_crew", "v4_heist_players", "v4_heist_buried", "v4_crew_asks", "v4_scores", "v4_score_crew", "v4_score_players", "friendslist", "blacklist", "events"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET money = 100000, exp = 0, level = 12, brave = 60, maxbrave = 60, energy = 100, maxenergy = 100, jail = 0, hospital = 0, gang = 0, location = 1, laston = UNIX_TIMESTAMP(), signedup = UNIX_TIMESTAMP() - {60 * DAY} WHERE userid IN (2, 3, 4)")
    sql("UPDATE userstats SET strength = 100, agility = 100, labour = 100, IQ = 100 WHERE userid IN (2, 3, 4)")
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED) VALUES (2, 3), (4, 2)")


def token(s, page="/heist.php"):
    m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else "none"


def act(s, do, page="/heist.php", **post):
    code, headers, _ = s.get(page, dict(post, do=do, verf=token(s, page)))
    return s.get("/" + (headers.get("Location") or page[1:]))[2] if code == 303 else f"no redirect: {code}"


def storm(presses, page="/heist.php"):
    """(session, do, fields) for each: all of them at once, each with a good token of its own"""
    ready = [(s, dict(f, do=do, verf=token(s, page))) for s, do, f in presses]
    return together([lambda s=s, f=f: s.get(page, f) for s, f in ready])


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(said nothing)"


def crew(uid=2):
    return num(f"SELECT heist FROM v4_heist_players WHERE userid = {uid}")


def answer(who, crew_id):
    return one(f"SELECT state FROM v4_crew_asks WHERE kind = 'heist' AND crew = {crew_id} AND userid = {who}")


def events(uid, like):
    return num(f"SELECT COUNT(*) FROM events WHERE evUSER = {uid} AND evTEXT LIKE '%{like}%'")


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def asking(a, b, c):
    clean()
    page = act(a, "open", job="pawn", role="muscle", share="none")
    i = crew()
    check(num(f"SELECT life FROM v4_heists WHERE id = {i}") == 1800, "a crew that has asked nobody waits half an hour, as it always has")
    check("Ask player2" in page and "Ask player3" in page, "the leader sees a friend, and somebody who counts them as a friend")
    act(b, "join", crew=i, role="safecracker", deal="even")
    check(crew(3) == 0, "a crew closed to strangers is closed until somebody is asked")
    sql("DELETE FROM friendslist WHERE fl_ADDER = 4")
    check("somebody from your gang" in said(act(a, "ask", crew=i, who=4)) and answer(4, i) is None, "a stranger cannot be asked")
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED) VALUES (4, 2)")
    for adder, added, what in ((4, 2, "who has you on their ignore list"), (2, 4, "whom you ignore")):
        sql(f"INSERT INTO blacklist (bl_ADDER, bl_ADDED) VALUES ({adder}, {added})")
        shown = "Ask player3" in a.get("/heist.php")[2]
        act(a, "ask", crew=i, who=4)
        check(not shown and answer(4, i) is None, f"nor can anybody {what}")
        sql("DELETE FROM blacklist")
    act(b, "ask", crew=i, who=4)
    check(answer(4, i) is None, "only the leader asks")

    sql("UPDATE users SET location = 2 WHERE userid = 3")
    a2 = Session(a.base)
    a2.login("player1", "playerpass1")
    storm([(a, "ask", {"crew": i, "who": 3}), (a2, "ask", {"crew": i, "who": 3})])
    check(answer(3, i) == "asked" and events(3, "wants you in the crew") == 1, "two presses at once ask once, and there is one message", events(3, "wants you"))
    check(num(f"SELECT life FROM v4_heists WHERE id = {i}") == DAY, "and the crew now waits a day")
    page = b.get("/heist.php")[2]
    check("player1 wants you for Lucky Star Pawn" in re.sub(r"<[^>]+>", "", page) and "Join as safecracker" in page, "whoever is asked sees it on the board, in another city too")
    sql(f"UPDATE v4_heists SET touched = UNIX_TIMESTAMP() - {DAY - 600} WHERE id = {i}")
    c.get("/heist.php")
    check(num(f"SELECT COUNT(*) FROM v4_heists WHERE id = {i} AND state = 'lobby'") == 1, "nearly a day on it is still there")
    storm([(b, "join", {"crew": i, "role": "safecracker", "deal": "even"}), (b, "refuse", {"old": i})])
    check(crew(3) == i or answer(3, i) == "no", "a yes and a no at the same moment leave one answer", (crew(3), answer(3, i)))
    if crew(3) != i:
        act(b, "join", crew=i, role="safecracker", deal="even")
    check(crew(3) == i and answer(3, i) == "in" and events(2, "is in on Lucky Star Pawn, as safecracker. One place left.") == 1, "they come from another city, and the leader is told", sql("SELECT evTEXT FROM events WHERE evUSER = 2"))

    act(b, "ready", crew=i)
    ready = num(f"SELECT ready FROM v4_heist_crew WHERE heist = {i} AND userid = 3")
    sql(f"UPDATE v4_heist_crew SET ready_at = ready_at - 1900 WHERE heist = {i} AND userid = 3")
    act(a, "hire", crew=i, role="driver")
    brave = num("SELECT SUM(brave) FROM users WHERE userid IN (2, 3)")
    act(a, "start", crew=i)
    check(ready == 1 and one(f"SELECT state FROM v4_heists WHERE id = {i}") == "lobby" and num("SELECT SUM(brave) FROM users WHERE userid IN (2, 3)") == brave, "\"ready\" said long ago does not take anybody's brave today")
    act(a, "kick", crew=i, role="safecracker")
    act(b, "join", crew=i, role="safecracker", deal="even")
    check(crew(3) == 0 and answer(3, i) == "out", "somebody sent away does not walk back in on the old invitation")

    clean()
    sql("INSERT INTO v4_heist_players (userid, free_at) VALUES (3, UNIX_TIMESTAMP() + 5000)")
    act(a, "open", job="pawn", role="muscle", share="none")
    i = crew()
    act(a, "ask", crew=i, who=3)
    act(b, "join", crew=i, role="safecracker", deal="even")
    act(b, "ready", crew=i)
    act(a, "hire", crew=i, role="driver")
    act(a, "start", crew=i)
    check(crew(3) == i and one(f"SELECT state FROM v4_heists WHERE id = {i}") == "lobby", "somebody lying low may take a place, and the job waits until they are rested")

    clean()
    act(a, "open", job="pawn", role="muscle", share="none")
    i = crew()
    act(a, "ask", crew=i, who=3)
    act(b, "refuse", old=i)
    page = act(a, "ask", crew=i, who=3)
    check(answer(3, i) == "no" and events(2, "would rather not") == 1 and events(3, "wants you") == 1 and "Leave them be" in page, "a no is told to the leader once, and is left alone for days", said(page))
    sql(f"UPDATE v4_crew_asks SET at = at - {4 * DAY}")
    act(a, "ask", crew=i, who=3)
    check(answer(3, i) == "asked", "after that they can be asked again")
    sql(f"INSERT INTO v4_crew_asks (kind, crew, userid, `by`, state, at) SELECT 'heist', 900000 + n, 900000 + n, 2, 'asked', UNIX_TIMESTAMP() FROM (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11) x")
    page = act(a, "ask", crew=i, who=4)
    check(answer(4, i) is None and "12 people today" in page, "twelve in a day is the most anybody can ask", said(page))
    sql(f"UPDATE v4_heists SET touched = UNIX_TIMESTAMP() - {DAY + 5} WHERE id = {i}")
    c.get("/heist.php")
    b.get("/heist.php")
    check(crew(2) == 0 and "wants you for" not in b.get("/heist.php")[2], "after a day the crew breaks up and the request is gone")


def score(a, b):
    clean()
    sql("UPDATE users SET level = 60 WHERE userid IN (2, 3, 4)")
    job = php("echo MCC_SCORE_JOBS[0];")
    act(a, "open", "/score.php", job=job, share="none")
    i = num("SELECT score FROM v4_score_players WHERE userid = 2")
    act(b, "join", "/score.php", score=i)
    before = num(f"SELECT COUNT(*) FROM v4_score_crew WHERE score = {i}")
    check(i > 0 and "Ask player2" in a.get("/score.php")[2], "a big score has its own list of people to ask")
    act(a, "ask", "/score.php", score=i, who=3)
    seen = "wants you for" in b.get("/score.php")[2]
    act(b, "join", "/score.php", score=i)
    check(before == 1 and seen and num("SELECT score FROM v4_score_players WHERE userid = 3") == i and events(3, "wants you in the crew") == 1 and events(2, "is in on") == 1, "a closed one opens for whoever was asked, and both are told")
    slot = num(f"SELECT slot FROM v4_score_crew WHERE score = {i} AND userid = 3")
    act(a, "drop", "/score.php", score=i, slot=slot)
    act(b, "join", "/score.php", score=i)
    check(num("SELECT score FROM v4_score_players WHERE userid = 3") == 0, "and shuts again behind somebody who was sent away")
    sql("UPDATE v4_crew_asks SET state = 'asked', at = UNIX_TIMESTAMP()")
    act(b, "refuse", "/score.php", score=i)
    check(one(f"SELECT state FROM v4_crew_asks WHERE kind = 'score' AND crew = {i}") == "no" and events(2, "would rather not") == 1, "a no is an answer here too")


def crew_up(a, b, deal, job="pawn"):
    """player1 as muscle, player2 asked in as safecracker, a hired driver, and both of them through the door"""
    act(a, "open", job=job, role="muscle", share="none", deal=deal)
    i = crew()
    act(a, "ask", crew=i, who=3)
    act(b, "join", crew=i, role="safecracker", deal=deal)
    act(a, "hire", crew=i, role="driver")
    act(b, "ready", crew=i)
    act(a, "start", crew=i)
    return i


def last_door(i, take=9000):
    sql(f"UPDATE v4_heists SET phase = 2, take = {take}, heat = 0, outlay = 0, log = '[]', touched = UNIX_TIMESTAMP() WHERE id = {i} AND state = 'running'")


def settle(i, take=9000):
    """what heist_choose() does when the last roll has gone well"""
    return php(f"echo heist_locked({i}, function ($h) {{ if ($h['state'] !== 'running') {{ return 'over'; }} heist_finish($h, 'won', {take}); return null; }}) ?? 'done';")


def again(a, b):
    clean()
    i = crew_up(a, b, "even")
    check(one(f"SELECT state FROM v4_heists WHERE id = {i}") == "running", "an asked crew starts like any other", said(a.get("/heist.php")[2]))
    act(a, "again", old=i)
    check(num("SELECT COUNT(*) FROM v4_heists") == 1, "a crew is not called together again while it is still inside")
    last_door(i)
    had = money(2) + money(3)
    check(settle(i) == "done" and settle(i) == "over", "a job is settled once")
    each = json.loads(php("echo json_encode(heist_split(9000, 0, 3, 2));"))["each"]
    sql("UPDATE v4_heist_players SET free_at = 0")
    check(money(2) + money(3) - had >= 2 * each and num("SELECT COUNT(*) FROM v4_heist_buried") == 0 and num("SELECT SUM(fair + ran) FROM v4_heist_players") == 0, "an ordinary crew shares evenly, and nobody is asked about it", (money(2) + money(3) - had, each))
    page = a.get(f"/heist.php")[2]
    check("Same crew again" in page and "No promises" not in page, "the report offers the same crew again")
    storm([(a, "again", {"old": i}), (b, "again", {"old": i})])
    n = num(f"SELECT COUNT(*) FROM v4_heists WHERE again = {i}")
    j = crew(2)
    check(n == 1 and j == crew(3) and j not in (0, i), "both pressing it at the same moment make one crew with both of them in it", (n, crew(2), crew(3)))
    roles = dict(sql(f"SELECT userid, role FROM v4_heist_crew WHERE heist = {j}"))
    check(roles == {"2": "muscle", "3": "safecracker"}, "each in their old place", roles)
    page = a.get("/heist.php")[2]
    check("worked together 1 time<" in page, "and the crew is told how often it has worked together")
    act(a, "again", old=i)
    check(num("SELECT COUNT(*) FROM v4_heists") == 2, "pressing it again changes nothing")
    c_old = num("SELECT MAX(id) FROM v4_heists")
    act(Pool["c"], "again", old=i)
    check(crew(4) == 0 and num("SELECT MAX(id) FROM v4_heists") == c_old, "somebody who was not there cannot call it together")


Pool = {}


def promises(a, b, c):
    clean()
    sql("UPDATE users SET level = 9 WHERE userid = 4")
    act(c, "open", job="pawn", role="muscle", share="city", deal="open")
    sql(f"UPDATE users SET level = 12, signedup = UNIX_TIMESTAMP() - {6 * DAY} WHERE userid = 4")
    act(c, "open", job="pawn", role="muscle", share="city", deal="open")
    check(crew(4) == 0, "nobody new to the city can open a crew with no promises")
    page = act(a, "open", job="pawn", role="muscle", share="city", deal="open")
    i = crew()
    check("Ask player2" in page and "Ask player3" not in page, "nor are they on the list to be asked")
    act(a, "ask", crew=i, who=4)
    act(c, "join", crew=i, role="safecracker", deal="open")
    check(answer(4, i) is None and crew(4) == 0, "nor can they be asked or join")
    page = b.get("/heist.php")[2]
    check("<b>No promises.</b> Anybody in this crew may run with the bags" in page, "it is said plainly before anybody joins")
    act(b, "join", crew=i, role="safecracker", deal="even")
    act(b, "join", crew=i, role="safecracker")
    check(crew(3) == 0, "a press that did not come from that warning does not join")
    sql("DELETE FROM v4_household_members")
    sql("INSERT INTO v4_household_members (house, userid) VALUES (77, 2), (77, 3)")
    act(b, "join", crew=i, role="safecracker", deal="open")
    check(crew(3) == 0, "nor do two from one household")
    sql("DELETE FROM v4_household_members")
    act(b, "join", crew=i, role="safecracker", deal="open")
    check(crew(3) == i, "with it, they do")
    act(a, "hire", crew=i, role="driver")
    act(b, "ready", crew=i)
    act(a, "start", crew=i)
    act(a, "quietly", crew=i, quiet="run")
    check(num(f"SELECT COUNT(*) FROM v4_heist_crew WHERE heist = {i} AND quiet <> ''") == 0, "nothing is chosen before the last door")
    last_door(i)
    page = a.get("/heist.php")[2]
    check(all(x in page for x in ("Nobody here has promised anything.", "value='share'", "value='watch'", "value='run'", "say nothing and you share")), "at the last door it is said again, with the three choices")
    act(a, "choose", crew=i, phase=2, way=way(2))
    check(num(f"SELECT phase FROM v4_heists WHERE id = {i}") == 2 and one(f"SELECT log FROM v4_heists WHERE id = {i}") == "[]", "the door waits until everybody has made up their mind")
    a2 = Pool["a2"]
    storm([(a, "quietly", {"crew": i, "quiet": "run"}), (a2, "quietly", {"crew": i, "quiet": "share"})])
    first = one(f"SELECT quiet FROM v4_heist_crew WHERE heist = {i} AND userid = 2")
    act(a, "quietly", crew=i, quiet="watch")
    check(first in ("run", "share") and one(f"SELECT quiet FROM v4_heist_crew WHERE heist = {i} AND userid = 2") == first, "two choices at once leave one, and it cannot be changed", first)
    sql(f"UPDATE v4_heist_crew SET quiet = 'run' WHERE heist = {i} AND userid = 2")
    page = b.get("/heist.php")[2]
    check("Run with the bags" in page and "you run" not in page and "Thinking" in page and page.count("Thinking") == 1, "the others can see that a choice is made, and not which")
    sql(f"UPDATE v4_heists SET touched = UNIX_TIMESTAMP() - 95 WHERE id = {i}")
    act(b, "quietly", crew=i, quiet="watch")
    check(one(f"SELECT quiet FROM v4_heist_crew WHERE heist = {i} AND userid = 3") == "", "after a minute and a half it is too late to choose")

    # player1 runs, player2 said nothing
    had = {u: money(u) for u in (2, 3)}
    each = json.loads(php("echo json_encode(heist_split(9000, 0, 3, 2));"))["each"]
    check(settle(i) == "done", "the job comes off")
    got = {u: money(u) - had[u] for u in (2, 3)}
    held = num(f"SELECT amount FROM v4_heist_buried WHERE heist = {i} AND runner = 2 AND victim = 3 AND state = 'held'")
    cut = {int(u): (int(x), did) for u, x, did in sql(f"SELECT userid, paid, did FROM v4_heist_crew WHERE heist = {i} AND userid > 0")}
    check(held == each * 40 // 100 and cut == {2: (each, "ran"), 3: (each - held, "shared")}, "whoever said nothing shares, and the one who ran has buried two fifths of their part", (each, held, cut))
    check(cut[2][0] + cut[3][0] + held == 2 * each, "to the dollar what an even split would have paid")
    check(got[2] >= each and got[3] >= each - held and got[2] + got[3] <= 2 * each - held + 5000, "and that is what was paid", (got, each, held))
    check(sql("SELECT userid, fair, ran FROM v4_heist_players WHERE userid IN (2, 3) ORDER BY userid") == [["2", "0", "1"], ["3", "1", "0"]], "it goes on both their records")
    check(num("SELECT COUNT(*) FROM v4_wire WHERE userid = 2 AND text = 'ran off with the bags from the Lucky Star Pawn job, and left 1 other standing at the door'") == 1, "the Wire says so")
    check(events(3, "ran with") == 1 and "Find them" in b.get("/heist.php")[2] + act(b, "close"), "and the other is told, and where to look")
    page = act(a, "close")
    check("in the ground" in page, "the runner sees what is buried")
    return i, held


def way(phase, job="pawn"):
    return php(f"echo array_key_first(MCC_HEIST_JOBS['{job}']['phases'][{phase}]['ways']);")


WIN = "$db->exec('UPDATE users SET hp = 100, hospital = 0 WHERE userid = {l}'); fight_win($db->row('SELECT * FROM users WHERE userid = {w}'), {l}, 'leave'); echo 'done';"
DIG = "echo heist_dig({h}, 2, 3, '{to}');"


def buried(i, held):
    paid = "SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%about an old job%'"
    php(WIN.format(w=4, l=2))
    check(one("SELECT state FROM v4_heist_buried") == "held", "somebody else beating the runner wins nothing back")
    php(WIN.format(w=2, l=3))
    check(one("SELECT state FROM v4_heist_buried") == "held", "nor does the runner beating them")
    had = money(3)
    out = php(WIN.format(w=3, l=2))
    check(out.endswith("done") and one("SELECT state FROM v4_heist_buried") == "back" and money(3) - had >= held and num(paid) == 1, "beating them in a fight does, and it is theirs again", (out, money(3) - had, held))
    had = money(3)
    php(WIN.format(w=3, l=2))
    check(num(paid) == 1 and money(3) - had < held, "once")

    for state, to, who, back in (("held, inside the three days", "back", 3, 3600), ("past them", "kept", 2, -5)):
        sql(f"UPDATE v4_heist_buried SET state = 'held', until = UNIX_TIMESTAMP() + {back}")
        had = {u: money(u) for u in (2, 3)}
        out = together([lambda t=t: php(DIG.format(h=i, to=t)) for t in ("back", "kept", "back", "kept")])
        gain = {u: money(u) - had[u] for u in (2, 3)}
        check(sorted(out) == sorted(["0", "0", "0", str(held)]) and gain == {who: held, 5 - who: 0} and one("SELECT state FROM v4_heist_buried") == to, f"dug up by both at the same moment, {state}: one spade finds it, and the right one", (out, gain))

    sql("UPDATE v4_heist_buried SET state = 'held', until = UNIX_TIMESTAMP() - 5")
    had = money(2)
    together([lambda s=s: s.get("/heist.php") for s in (Pool["a"], Pool["a2"], Pool["b"], Pool["c"])])
    check(money(2) - had == held and events(2, "nobody came for it") == 1, "after three days the next visit to the page digs it up for the runner, once", (money(2) - had, held))


def sums():
    """the split itself, over many crews and every sort of choice, and the balance of the three"""
    out = php("""$bad = []; mt_srand(7); foreach (range(1, 4000) as $_) { $n = mt_rand(2, 4); $each = mt_rand(0, 90000); $q = $r = [];
        foreach (range(1, $n) as $u) { $q[$u * 7] = ['share', 'watch', 'run', ''][mt_rand(0, 3)]; $r[$u * 7] = mt_rand(1, 100); }
        $m = heist_moves($q, $each, $r); $sum = 0;
        foreach ($m as $u => $x) { $sum += $x['now'] + array_sum($x['buried']); if ($x['now'] < 0) { $bad[] = 'below nothing'; } if (isset($x['buried'][$u])) { $bad[] = 'robbed themselves'; } if ($q[$u] === '' && $x['did'] !== 'shared') { $bad[] = 'silence was held against them'; } }
        if ($sum > $n * $each) { $bad[] = "{$sum} out of " . $n * $each; }
        if (!array_intersect(['run', 'watch'], $q) && $sum !== $n * $each) { $bad[] = 'lost some'; } } echo $bad ? implode(', ', array_unique($bad)) : 'good';""")
    check(out == "good", "however they choose, no crew is ever paid more than its shares, and nobody less than nothing", out)
    r = subprocess.run(["php", "tools/dev/heist_sim.php"], capture_output=True, text=True, cwd=ROOT)
    check(r.returncode == 0, "sharing, watching and running are all worth doing some of the time, and never pay more than an ordinary heist", r.stdout + r.stderr)
    out = php("echo json_encode([courier_tell('ran off with the bags from the Pier Nine job, and left 2 others standing at the door'), array_keys(require 'engine/courier/stories.php')]);")
    told, kinds = json.loads(out)
    check(told["t"] == "heistrun" and told["f"]["job"] == "Pier Nine" and "heistrun" in kinds, "the Courier has words for it", out)


def breath(a, b):
    clean()
    i = crew_up(a, b, "even")
    page = act(a, "choose", crew=i, phase=0, way=way(0))
    m = re.search(r"<section class='h-breath'.*?</section>", page, re.S)
    check(m is not None and " hidden" in m.group(0)[:40] and "<button type='button' class='ghost hb-skip'>Skip</button>" in m.group(0), "a choice brings the held breath, hidden until a script plays it, with a way to skip it")
    check("class='outcome" in page and "h-breath" not in a.get("/heist.php")[2], "the answer is on the page without it, and it is held once")
    check("h-breath" in b.get("/heist.php")[2], "the rest of the crew hold theirs when they next look")
    js = open(os.path.join(ROOT, "js/page/heist.js"), encoding="latin-1").read()
    check("MCC.calm" in js and "Escape" in js and "prefers-reduced-motion:no-preference" in open(os.path.join(ROOT, "css/page/heist.css"), encoding="latin-1").read(), "with movement turned off it is not played at all")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8137"))) as srv:
        a, a2, b, c = (Session(srv.base) for _ in range(4))
        a.login("player1", "playerpass1")
        a.get("/index.php")
        a2.login("player1", "playerpass1")
        b.login("player2", "playerpass2")
        c.login("player3", "playerpass3")
        Pool.update(a=a, a2=a2, b=b, c=c)
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'heists_1', 1 FROM users")       # its reward is money too
        sums()
        asking(a, b, c)
        score(a, b)
        again(a, b)
        i, held = promises(a, b, c)
        buried(i, held)
        breath(a, b)
    log = os.path.join(ROOT, ".smoke-server.log")
    bad = re.findall(r".*(?:PHP (?:Warning|Notice|Fatal|Deprecated)|LMCodes notice).*", open(log, errors="replace").read()) if os.path.exists(log) else []
    check(not bad, "nothing in the log", bad[:3])
    print("up_heist ok" if not failed else f"up_heist: {failed} FAILED", flush=True)
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
