#!/usr/bin/env python3
"""Heists, over HTTP: two real players through a job, everybody who might cheat, the same press from many logins, and
where every dollar went. Also works out from the numbers in engine/mods/Heist.php what a heist is worth."""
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
FEE, PLANS, INSIDE, VAN = 300, 315, 350, 420          # what the first job charges


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def money(uid):
    return int(one(f"SELECT money FROM users WHERE userid = {uid}"))


def heist(uid=2):
    """the heist a player is in (or was last in), as a dict"""
    keys = ["id", "job", "leader", "share", "state", "phase", "heat", "take", "prep", "outlay", "rev"]
    r = sql(f"SELECT {', '.join('h.' + k for k in keys)} FROM v4_heists h INNER JOIN v4_heist_players p ON h.id = IF(p.heist > 0, p.heist, p.report) WHERE p.userid = {uid}")
    return {k: (int(v) if v.isdigit() else v) for k, v in zip(keys, r[0])} if r else None


def clean(**users):
    """no crews, and players 2 to 4 fit, rested and with $100,000"""
    for t in ("v4_heists", "v4_heist_crew", "v4_heist_players"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, exp = 0, level = 1, brave = 5, maxbrave = 5, jail = 0, hospital = 0, gang = 0, location = 1, new_events = 0")
    sql("UPDATE userstats SET strength = 10, agility = 10, labour = 10, IQ = 10")
    sql("DELETE FROM v3_travel")


def token(s, page="/heist.php"):
    m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else "none"


def send(s, do, verf, **post):
    return s.get("/heist.php", dict(post, do=do, verf=verf))


def act(s, do, **post):
    """press a button, then read the page the player lands on"""
    code, headers, _ = send(s, do, token(s), **post)
    return s.get("/" + (headers.get("Location") or "heist.php"))[2] if code == 303 else f"no redirect: {code}"


def together(calls):
    """run every call at the same moment"""
    gate, out = threading.Barrier(len(calls)), []

    def go(c):
        gate.wait()
        out.append(c())
    ts = [threading.Thread(target=go, args=(c,)) for c in calls]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def logins(base, n, user, password):
    out = []
    for _ in range(n):
        s = Session(base)
        s.login(user, password)
        out.append(s)
    return out


def storm(sessions, do, **post):
    """the same press from every login at once, each with a good token of its own"""
    ready = [(s, token(s)) for s in sessions]
    return together([lambda s=s, v=v: send(s, do, v, **post) for s, v in ready])


def crew_up(a, b, prep=()):
    """player1 leads as muscle, player2 is the safecracker, a hired hand drives; b is ready"""
    act(a, "open", job="pawn", role="muscle", share="city")
    i = heist()["id"]
    act(b, "join", crew=i, role="safecracker")
    act(a, "hire", crew=i, role="driver")
    for p in prep:
        act(a, "buy", crew=i, prep=p)
    act(b, "ready", crew=i)
    return i


def lobby(srv, a, b, c):
    clean()
    page = a.get("/heist.php")[2]
    check(all(x in page for x in ("Lucky Star Pawn", "First Reserve", "Crews looking for hands", "<svg class='hp'")), "the board shows the jobs, a plan and the open crews")
    code, _, _ = a.get("/heist.php", {"do": "open", "job": "pawn", "role": "muscle", "share": "city"})
    check(heist() is None, "opening a crew without the form's token does nothing")
    send(a, "open", "0" * 32, job="pawn", role="muscle", share="city")
    check(heist() is None, "nor does a made-up token")
    for bad in ({"job": "bank", "role": "driver"}, {"job": "nope", "role": "driver"}, {"job": "pawn", "role": "mastermind"}, {"job": "pawn", "role": "muscle", "share": "gang"}, {"job": "pawn", "role": "' OR 1"}):
        act(a, "open", **dict({"share": "city"}, **bad))
    check(heist() is None, "a job above your level, a made-up job, a role it has no place for, and a gang you are not in are refused")
    page = act(a, "open", job="pawn", role="muscle", share="city")
    h = heist()
    check(h["state"] == "lobby" and h["leader"] == 2 and "The odds as you stand" in page, "a crew opens with its leader in the role they picked", h)
    page = act(a, "open", job="pawn", role="driver", share="city")
    check("already in a crew" in page or int(one("SELECT COUNT(*) FROM v4_heists")) == 1, "a player leads one crew at a time")
    i = h["id"]
    check("Join as safecracker" in b.get("/heist.php")[2], "another player in the city sees it")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    page = b.get("/heist.php")[2]
    act(b, "join", crew=i, role="safecracker")
    check("Join as" not in page and heist(3) is None, "a player in another city neither sees it nor can join it by its number")
    sql("UPDATE users SET location = 1 WHERE userid = 3")
    act(b, "join", crew=i, role="muscle")
    check(heist(3) is None, "a place that is taken cannot be joined")
    peek = json.loads(a.get("/heist.php?peek=1")[2])["at"]
    act(b, "join", crew=i, role="safecracker")
    now = json.loads(a.get("/heist.php?peek=1")[2])["at"]
    check(heist(3)["id"] == i and peek != now and "player2" in a.get("/heist.php")[2], "a player joins, and the leader's page is told that something changed", (peek, now))

    # the leader's own business
    for do, post in (("hire", {"role": "driver"}), ("buy", {"prep": "van"}), ("kick", {"role": "muscle"}), ("share", {"share": "none"}), ("start", {})):
        act(b, do, crew=i, **post)
    h = heist()
    check(h["state"] == "lobby" and h["outlay"] == 0 and h["share"] == "city" and money(3) == 100000 and int(one("SELECT COUNT(*) FROM v4_heist_crew")) == 2, "a member cannot hire, buy, drop, open up or start", h)
    before = heist()
    for do, post in (("hire", {"role": "driver"}), ("buy", {"prep": "van"}), ("kick", {"role": "muscle"}), ("ready", {}), ("start", {}), ("leave", {}), ("choose", {"phase": 0, "way": "kick"}), ("bail", {"phase": 0})):
        page = act(c, do, crew=i, **post)
    check(heist() == before and money(4) == 100000 and "Not your crew" in page, "somebody outside the crew can do nothing to it by sending its number")

    act(a, "hire", crew=i, role="driver")
    act(a, "buy", crew=i, prep="plans")
    act(a, "buy", crew=i, prep="plans")
    act(a, "buy", crew=i, prep="tank")
    h = heist()
    check(money(2) == 100000 - FEE - PLANS and h["outlay"] == FEE + PLANS and h["prep"] == "plans", "a hired hand and blueprints are paid for once each", (money(2), h))
    act(a, "return", crew=i, prep="plans")
    act(a, "kick", crew=i, role="driver")
    check(money(2) == 100000 and heist()["outlay"] == 0, "sent back before the start, both return their price", money(2))
    page = act(a, "start", crew=i)
    check(heist()["state"] == "lobby" and "empty place" in page, "the job does not start with an empty place")
    act(a, "hire", crew=i, role="driver")
    page = act(a, "start", crew=i)
    check(heist()["state"] == "lobby" and "not ready" in page, "nor before everybody is ready")
    act(b, "ready", crew=i)
    for column, value, words in (("jail", 5, "in jail"), ("hospital", 5, "in hospital"), ("brave", 2, "2 brave")):
        sql(f"UPDATE users SET {column} = {value} WHERE userid = 3")
        page = act(a, "start", crew=i)
        check(heist()["state"] == "lobby" and words in page and one("SELECT brave FROM users WHERE userid = 2") == "5", f"with a member {words} it does not start, and the leader's brave is untouched")
        sql(f"UPDATE users SET {column} = {5 if column == 'brave' else 0} WHERE userid = 3")
    act(a, "kick", crew=i, role="safecracker")
    check(heist(3) is None and one("SELECT heist FROM v4_heist_players WHERE userid = 3") == "0" and "dropped from the crew" in b.get("/events.php")[2], "a dropped member is free again and is told")
    act(b, "join", crew=i, role="safecracker")
    act(a, "buy", crew=i, prep="van")
    act(a, "leave", crew=i)
    h = heist(3)
    check(money(2) == 100000 and h["leader"] == 3 and h["outlay"] == 0 and h["prep"] == "" and int(one("SELECT COUNT(*) FROM v4_heist_crew")) == 1, "when the leader leaves they are paid back and the next in line leads", h)
    act(b, "buy", crew=i, prep="inside")
    act(b, "leave", crew=i)
    check(money(3) == 100000 and heist(3) is None and int(one("SELECT COUNT(*) FROM v4_heists")) == 0, "the last one out closes the crew and is paid back")
    act(a, "open", job="pawn", role="muscle", share="none")
    check("Join as" not in b.get("/heist.php")[2] and "not open to you" in act(b, "join", crew=heist()["id"], role="driver"), "a closed crew is not listed and cannot be joined by its number")
    act(a, "buy", crew=heist()["id"], prep="van")
    sql("UPDATE v4_heists SET touched = touched - 4000")
    c.get("/heist.php")
    check(money(2) == 100000 and heist() is None and "broke up" in a.get("/events.php")[2], "a forgotten crew closes by itself and pays its leader back, whoever opens the page")


def job(srv, a, b, c):
    clean()
    sql("UPDATE userstats SET strength = 100, agility = 100, labour = 100 WHERE userid IN (2, 3)")
    i = crew_up(a, b, ("inside", "plans", "van"))
    spent = FEE + PLANS + INSIDE + VAN
    kept = token(b)                               # a page with nothing to press has no token, so keep a good one from the lobby
    page = act(a, "start", crew=i)
    h = heist()
    check(h["state"] == "running" and sql("SELECT brave FROM users WHERE userid IN (2, 3)") == [["2"], ["2"]] and "Pry it open" in page, "the job starts and takes three brave from each player", h)
    check("Get in there" in b.get("/events.php")[2] and "is making the call" in b.get("/heist.php")[2], "the other member is told, and sees who is choosing")
    for do, post in (("leave", {}), ("buy", {"prep": "van"}), ("kick", {"role": "safecracker"}), ("start", {}), ("bail", {"phase": 0})):
        act(a, do, crew=i, **post)
    check(heist() == h, "once it is on nobody leaves, buys, drops or starts again, and there is nothing yet to walk away with")
    send(b, "choose", kept, crew=i, phase=0, way="kick")
    page = b.get("/heist.php")[2]
    check(heist()["phase"] == 0 and "not your call" in page, "a member cannot choose in another's phase")
    act(a, "choose", crew=i, phase=0, way="dial")
    act(a, "choose", crew=i, phase=1, way="dial")
    act(a, "choose", crew=i, phase=2, way="gun")
    check(heist()["phase"] == 0, "nor can anybody use a way from another phase, or skip ahead")
    shown = int(re.search(r"value='pry'.*?h-odds'>(\d+)%", a.get("/heist.php")[2]).group(1))
    act(a, "choose", crew=i, phase=0, way="pry")
    h = heist()
    log = json.loads(one(f"SELECT log FROM v4_heists WHERE id = {i}"))
    check(h["phase"] == 1 and (h["take"], h["heat"]) in ((2000, 4), (700, 22)) and log[0]["chance"] == shown, "the leader's choice is rolled at the chance that was shown, and moves the take and the heat", (h, log, shown))
    page = b.get("/heist.php")[2]
    check(("it works" in page or "it goes wrong" in page) and "That is you" in page, "the other member sees how it went, and that it is their turn")

    # nobody can hold up the crew
    page = act(a, "choose", crew=i, phase=1, way="dial")
    check(heist()["phase"] == 1, "in the first minute the choice belongs to the player who leads the phase")
    sql("UPDATE v4_heists SET touched = touched - 61")
    check("has not chosen. You can" in a.get("/heist.php")[2], "after a minute it passes to the leader")
    sql("UPDATE v4_heists SET touched = touched + 61")
    sql("UPDATE users SET jail = 3 WHERE userid = 3")
    check("<button name='way'" in a.get("/heist.php")[2], "at once, if that player has been locked up")
    sql("UPDATE users SET jail = 0 WHERE userid = 3")
    act(b, "choose", crew=i, phase=1, way="dial")
    check(heist()["phase"] == 2 and "A hired hand does this part" in a.get("/heist.php")[2], "a hired hand's phase is the leader's to call")
    sql("UPDATE v4_heists SET touched = touched - 125")
    check("<button name='way'" in b.get("/heist.php")[2], "and after two minutes without the leader, anybody's")

    # the getaway, again if the dice are unkind (it is at most 95%)
    sql(f"UPDATE v4_heists SET take = 20000, heat = 0, touched = UNIX_TIMESTAMP() WHERE id = {i}")
    for _ in range(12):
        before = money(2) + money(3)
        ledger = int(one("SELECT COALESCE(MAX(id), 0) FROM v3_ledger"))
        page = act(a, "choose", crew=i, phase=2, way="gun")
        if heist()["state"] == "won":
            break
        sql(f"UPDATE v4_heists SET state = 'running', take = 20000, heat = 0 WHERE id = {i}")
        sql(f"UPDATE v4_heist_players SET heist = {i}, report = 0")
        sql("UPDATE users SET jail = 0, hospital = 0")
    paid = {int(u): int(p) for u, p in sql(f"SELECT userid, paid FROM v4_heist_crew WHERE heist = {i} AND userid > 0")}
    hands = -(-(20000 - spent) * 36 // 100)
    each = (20000 - spent - hands) // 2
    got = money(2) + money(3) - before
    check(heist()["state"] == "won" and paid[2] >= each and paid[3] >= each and paid[3] < each * 2, "getting away pays both players an even share, after costs and the hired hand's cut", (paid, each))
    check(got == sum(paid.values()) + spent, "the leader's costs come back once, and nothing else is made or lost", (got, paid, spent))
    lines = sql(f"SELECT userid, SUM(delta), MAX(note) FROM v3_ledger WHERE id > {ledger} AND wallet = 'money' GROUP BY userid")
    check({int(r[0]): int(r[1]) for r in lines} == {2: paid[2] + spent, 3: paid[3]} and all("Lucky Star Pawn" in r[2] for r in lines), "the ledger says the same, and names the job", lines)
    check("You got away with it" in page and "The split" in b.get("/heist.php")[2], "both see how it ended")
    check(one("SELECT GROUP_CONCAT(amount) FROM v3_progress WHERE stat = 'heists' AND userid IN (2, 3)") == "1,1" and int(one("SELECT COUNT(*) FROM v4_wire WHERE kind = 'heist' AND text LIKE 'pulled off%'")) == 1, "it counts for both, and the Wire carries it once")
    check("Your cut is" in b.get("/events.php")[2], "each has an event about their cut")
    check(c.get(f"/heist.php?view={i}")[2].count("Not your story") == 1 and "The split" in b.get(f"/heist.php?view={i}")[2], "a member can read the record later; a stranger cannot")
    act(a, "close")
    page = a.get("/heist.php")[2]
    check("lying low" in page and "Best cut" in page and "Got away" in page, "the board shows the wait before the next one, and the record")
    act(a, "open", job="pawn", role="muscle", share="city")
    check(heist() is None, "nobody works again until the wait is over")


def endings(srv, a, b, c):
    clean()
    i = crew_up(a, b)
    act(a, "start", crew=i)
    sql(f"UPDATE v4_heists SET phase = 1, take = 4001, heat = 30 WHERE id = {i}")
    page = act(b, "bail", crew=i, phase=1)
    check(heist()["state"] == "running" and "leader calls it off" in page, "a member cannot call it off while the leader is there")
    before = [money(2), money(3)]
    act(a, "bail", crew=i, phase=1)
    h = heist()
    paid = [int(r[0]) for r in sql(f"SELECT paid FROM v4_heist_crew WHERE heist = {i} AND userid > 0 ORDER BY userid")]
    check(h["state"] == "bailed" and h["take"] == 2000 and [money(2), money(3)] == [before[0] + paid[0] + FEE, before[1] + paid[1]] and paid[0] >= 544, "walking away keeps half, shared the same way", (h, paid))

    clean()
    i = crew_up(a, b)
    act(a, "start", crew=i)
    sql(f"UPDATE v4_heists SET phase = 1, take = 4000, heat = 99 WHERE id = {i}")
    before = money(2) + money(3)
    act(b, "choose", crew=i, phase=1, way="dial")
    held = int(one("SELECT COUNT(*) FROM users WHERE userid IN (2, 3) AND (jail > 0 OR hospital > 0)"))
    check(heist()["state"] == "busted" and money(2) + money(3) == before and held >= 1, "at 100 heat the job is blown: no money, the costs are lost, and somebody is locked up or hurt", (heist(), held))
    check("It went wrong" in a.get("/heist.php")[2] and "It went wrong" in b.get("/heist.php")[2], "and both can read about it, in a cell or not")

    clean()
    i = crew_up(a, b)
    act(a, "start", crew=i)
    sql(f"UPDATE v4_heists SET phase = 1, take = 4000, touched = touched - 4000 WHERE id = {i}")
    c.get("/heist.php")
    check(heist()["state"] == "bailed" and heist()["take"] == 2000, "a crew that all go home in the middle walks away by itself")

    clean()
    act(a, "open", job="pawn", role="muscle", share="none")
    i = heist()["id"]
    act(a, "hire", crew=i, role="safecracker")
    act(a, "hire", crew=i, role="driver")
    act(a, "start", crew=i)
    for phase, way in ((0, "kick"), (1, "drill"), (2, "dump")):
        act(a, "choose", crew=i, phase=phase, way=way)
    check(heist()["state"] in ("won", "busted") and one("SELECT heist FROM v4_heist_players WHERE userid = 2") == "0", "a player alone can take a job from start to end with hired hands", heist())


def races(srv, a, b, c):
    many = logins(srv.base, 6, "player1", "playerpass1")
    clean()
    storm(many, "open", job="pawn", role="muscle", share="city")
    check(sql("SELECT (SELECT COUNT(*) FROM v4_heists), (SELECT COUNT(*) FROM v4_heist_crew)") == [["1", "1"]], "six logins opening a crew at once: one crew", sql("SELECT * FROM v4_heist_crew"))
    i = heist()["id"]
    storm(many, "hire", crew=i, role="driver")
    storm(many, "buy", crew=i, prep="van")
    check(money(2) == 100000 - FEE - VAN and heist()["outlay"] == FEE + VAN, "a hand hired and a van bought six times at once are paid for once", (money(2), heist()))
    storm(many, "return", crew=i, prep="van")
    storm(many, "kick", crew=i, role="driver")
    check(money(2) == 100000 and heist()["outlay"] == 0, "and handed back once", money(2))
    storm([b, c], "join", crew=i, role="safecracker")
    who = one("SELECT userid FROM v4_heist_crew WHERE role = 'safecracker'")
    check(int(one("SELECT COUNT(*) FROM v4_heist_crew WHERE heist = %d" % i)) == 2 and int(one("SELECT COUNT(*) FROM v4_heist_players WHERE heist = %d" % i)) == 2, "two players after one place: one gets it, the other stays free", who)
    clean()
    act(a, "open", job="pawn", role="muscle", share="city")
    act(c, "open", job="pawn", role="muscle", share="city")
    one_id, two_id = heist(2)["id"], heist(4)["id"]
    twice = logins(srv.base, 6, "player2", "playerpass2")
    ready = [(s, token(s)) for s in twice]
    together([lambda s=s, v=v, n=n: send(s, "join", v, crew=(one_id, two_id)[n % 2], role=("driver", "safecracker")[n // 2 % 2]) for n, (s, v) in enumerate(ready)])
    check(int(one("SELECT COUNT(*) FROM v4_heist_crew WHERE userid = 3")) == 1, "a player joining two crews at once is in one")
    act(a, "buy", crew=one_id, prep="van")
    storm(many, "leave", crew=one_id)
    check(money(2) == 100000, "six logins leaving at once: the costs come back once", money(2))

    clean()
    i = crew_up(a, b)
    storm(many, "start", crew=i)
    check(heist()["state"] == "running" and sql("SELECT brave FROM users WHERE userid IN (2, 3)") == [["2"], ["2"]], "six logins starting at once: brave is taken once", sql("SELECT brave FROM users"))
    storm(many, "choose", crew=i, phase=0, way="pry")
    log = json.loads(one(f"SELECT log FROM v4_heists WHERE id = {i}"))
    check(heist()["phase"] == 1 and len(log) == 1 and heist()["take"] in (2000, 700), "six logins making the same choice: one roll", log)
    sql(f"UPDATE v4_heists SET phase = 2, take = 20000, heat = 0 WHERE id = {i}")
    for _ in range(6):                                # until the getaway works, so there is a payout to race for
        before = money(2) + money(3)
        sql("DELETE FROM events")
        storm(many, "choose", crew=i, phase=2, way="dump")
        if heist()["state"] == "won":
            break
        sql(f"UPDATE v4_heists SET state = 'running', take = 20000 WHERE id = {i}")
        sql(f"UPDATE v4_heist_players SET heist = {i}, report = 0 WHERE userid IN (2, 3)")
        sql("UPDATE users SET jail = 0, hospital = 0")
    paid = int(one(f"SELECT SUM(paid) FROM v4_heist_crew WHERE heist = {i}"))
    check(heist()["state"] == "won" and money(2) + money(3) == before + paid + FEE and paid > 0 and sql("SELECT evUSER, COUNT(*) FROM events WHERE evTEXT LIKE 'You got away with%' GROUP BY evUSER ORDER BY evUSER") == [["2", "1"], ["3", "1"]], "six logins driving away at once: one payout, one event each", (heist(), before, paid, money(2) + money(3)))

    clean()
    i = crew_up(a, b)
    act(a, "start", crew=i)
    sql(f"UPDATE v4_heists SET phase = 1, take = 4000 WHERE id = {i}")
    before = money(2) + money(3)
    other = logins(srv.base, 3, "player2", "playerpass2")
    ready = [(s, token(s), "bail") for s in many[:3]] + [(s, token(s), "choose") for s in other]
    together([lambda s=s, v=v, d=d: send(s, d, v, crew=i, phase=1, way="dial") for s, v, d in ready])
    h = heist()
    paid = int(one(f"SELECT SUM(paid) FROM v4_heist_crew WHERE heist = {i}"))
    check((h["state"] == "bailed" and paid > 0 and money(2) + money(3) == before + paid + FEE) or (h["state"] == "running" and h["phase"] == 2 and money(2) + money(3) == before), "walking away and going on at the same moment: one of them happens", (h, paid))

    clean()
    i = crew_up(a, b)
    ready = [(a, token(a), "start"), (b, token(b), "leave")]
    together([lambda s=s, v=v, d=d: send(s, d, v, crew=i) for s, v, d in ready])
    state, left = heist(2)["state"], heist(3) is None
    brave = sql("SELECT brave FROM users WHERE userid IN (2, 3)")
    check((state == "running" and not left and brave == [["2"], ["2"]]) or (state == "lobby" and left and brave == [["5"], ["5"]]), "a member leaving as the leader starts: either they are in and paid, or out and nobody did", (state, left, brave))


BALANCE = r"""
require $argv[1] . '/engine/mods/Heist.php';
// the average result of playing a phase as well as it can be played, and all that follow
function best($j, $ph, $heat, $take, $sk, $prep, $players, $out) {
    $n = count(MCC_HEIST_JOBS[$j]['phases']);
    $worth = function ($t) use ($n, $players, $out) { $s = heist_split($t, $out, $n, $players); return $s['each'] + $s['back'] / $players; };
    $top = $ph > 0 ? $worth(intdiv($take * MCC_HEIST_BAIL_KEEP, 100)) : -INF;
    foreach (MCC_HEIST_JOBS[$j]['phases'][$ph]['ways'] as $w => $_) {
        $c = heist_chance($j, $ph, $w, $heat, $sk[$ph], $prep) / 100;
        $sum = 0;
        foreach ([[true, $c], [false, 1 - $c]] as [$ok, $p]) {
            $a = heist_after($j, $ph, $w, $ok, $heat, $take);
            $sum += $p * ($a['blown'] ? 0 : ($ph === $n - 1 ? $worth($a['take']) : best($j, $ph + 1, $a['heat'], $a['take'], $sk, $prep, $players, $out)));
        }
        $top = max($top, $sum);
    }
    return $top;
}
$out = [];
foreach (MCC_HEIST_JOBS as $j => $job) {
    $n = count($job['phases']); $l = $job['level'];
    $crimes = MCC_HEIST_COOLDOWN / 3600 * (2.4 * $l + 9.6) * (80 + 4 * $l);
    $good = heist_skill(1.5 * $job['par'], $job['par']);
    foreach (['crew' => $n, 'solo' => 1] as $kind => $players) {
        $top = -INF;
        for ($bits = 0; $bits < 8; $bits++) {
            $prep = array_values(array_filter(array_keys(MCC_HEIST_PREP), fn ($k) => $bits >> array_search($k, array_keys(MCC_HEIST_PREP)) & 1));
            $cost = ($n - $players) * $job['fee'] + array_sum(array_map(fn ($p) => heist_prep_price($j, $p), $prep));
            for ($me = 0; $me < ($players === 1 ? $n : 1); $me++) {
                $sk = array_fill(0, $n, $players === 1 ? MCC_HEIST_HAND_SKILL : $good);
                $sk[$me] = $good;
                $top = max($top, best($j, 0, 0, 0, $sk, $prep, $players, $cost) - $cost / $players);
            }
        }
        $out[$j][$kind] = round($top / $crimes * 100 / MCC_HEIST_PAY_PERCENT, 2);
    }
}
$leak = 0;
for ($i = 0; $i < 3000; $i++) {
    $n = random_int(3, 4); $p = random_int(1, $n); $t = random_int(0, 900000); $o = random_int(0, 50000);
    $s = heist_split($t, $o, $n, $p);
    $lost = $t - $s['back'] - $s['hands'] - $s['each'] * $p;
    $leak += $lost < 0 || $lost >= $p || min($s) < 0 ? 1 : 0;
}
echo json_encode(['worth' => $out, 'leak' => $leak]);
"""


def balance():
    r = json.loads(subprocess.run(["php", "-r", BALANCE, "--", ROOT], capture_output=True, text=True).stdout)
    w = r["worth"]
    check(all(1.5 <= x["crew"] <= 2.0 for x in w.values()), "a full crew's evening is worth 1.5 to 2 times the crimes it could have done, on every job", w)
    check(all(0.85 <= x["solo"] <= 1.35 for x in w.values()), "one player with hired hands makes 0.85 to 1.35 times, before the pay percent and after the fees, which it does not touch", w)
    check(r["leak"] == 0, "3,000 random splits never share more than the take, or lose more than the odd dollar")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8770))) as srv:
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        a, b, c = Session(srv.base), Session(srv.base), Session(srv.base)
        check(a.login("player1", "playerpass1")[0], "player1 logs in")
        a.get("/index.php")                       # brings the database up to date
        b.login("player2", "playerpass2")
        c.login("player3", "playerpass3")
        sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) SELECT userid, 'heists_1', 1 FROM users")       # the first one's medal pays too: had already, so the sums below are the page's own
        balance()
        for part in (lobby, job, endings, races):
            part(srv, a, b, c)
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nHeists: everything passed." if not failed else f"\n{failed} heist check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
