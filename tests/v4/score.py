#!/usr/bin/env python3
"""LMCodes: the big scores, over HTTP. The nine places are sound; one player plans, gets ready, goes in and shares out; a
second one joins, and is asked in turn; everybody who might cheat; the same press from many logins at once; and what
comes days later."""
import json
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def money(uid=2):
    return int(one(f"SELECT money FROM users WHERE userid = {uid}"))


def score(uid=2):
    keys = ["id", "job", "rule", "leader", "state", "wary", "rev", "looks", "prep", "night", "lose", "result"]
    r = sql("SELECT " + ", ".join(f"HEX(CONCAT(s.{k}, ''))" for k in keys) + f" FROM v4_scores s INNER JOIN v4_score_players p ON s.id = IF(p.score > 0, p.score, p.report) WHERE p.userid = {uid}")
    if not r:
        return None
    s = {k: bytes.fromhex(v).decode("latin1") for k, v in zip(keys, r[0])}
    for k in ("looks", "prep", "night", "result"):
        s[k] = json.loads(s[k] or "{}")
    return s


def clean():
    for t in ("v4_scores", "v4_score_crew", "v4_score_players", "v4_score_people", "v4_score_loot", "v4_score_sheet", "v4_score_first", "v4_score_later", "v4_chases", "v3_travel"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100000, exp = 0, level = 12, energy = maxenergy, jail = 0, hospital = 0, gang = 0, location = 1, new_events = 0")
    sql("UPDATE userstats SET strength = 2000, agility = 2000, labour = 2000, IQ = 2000")


def token(s, page="/score.php"):
    m = re.search(r"name='verf' value='([^']+)'", s.get(page)[2])
    return m.group(1) if m else "none"


def send(s, do, verf, **post):
    return s.get("/score.php", dict(post, do=do, verf=verf))


def act(s, do, **post):
    code, headers, _ = send(s, do, token(s), **post)
    return s.get("/" + (headers.get("Location") or "score.php"))[2] if code == 303 else f"no redirect: {code}"


def together(calls):
    gate, out = threading.Barrier(len(calls)), []

    def go(c):
        gate.wait()
        out.append(c())
    ts = [threading.Thread(target=go, args=(c,)) for c in calls]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def same(ss, do, **post):
    """the same press from every login at the same moment, each with a token of its own"""
    toks = [token(s) for s in ss]
    return together([lambda s=s, t=t: send(s, do, t, **post) for s, t in zip(ss, toks)])


def login(base, n):
    s = Session(base)
    s.login(f"player{n}", f"playerpass{n}")
    s.get("/index.php")
    return s


def edit(what, value, sid):
    sql(f"UPDATE v4_scores SET {what} = X'{json.dumps(value).encode('latin1').hex()}' WHERE id = {sid}")


def night(s, sid, uid=2, pick=None, most=140):
    """play until the night is over: the first answer on the list, or what pick says"""
    page = ""
    for _ in range(most):
        x = score(uid)
        if x["state"] != "night":
            return x
        n = x["night"]
        if n["asks"]:
            way = pick(n) if pick else ""
            if way == "":
                page = s.get("/score.php")[2]
                ways = re.findall(r"name='way' value='(\w+)'", page)
                way = ways[0] if ways else "none"
            page = act(s, "choose", score=sid, no=n["asks"][0]["no"], way=way)
        else:
            page = act(s, "next", score=sid, beat=n["beat"], far=1)
    return score(uid)


def main():
    out = subprocess.run(["php", "-r", "foreach(['helpers','Bonus','mods/ScorePlaces','mods/ScoreNight','mods/Score'] as $f) require_once \"engine/$f.php\";"
                          "foreach(MCC_SCORE_JOBS as $j){$bad=score_check($j); echo $j, ' ', $bad?json_encode($bad):'ok', \"\\n\";}"], cwd=ROOT, capture_output=True, text=True).stdout.split("\n")
    check(len([x for x in out if x.endswith(" ok")]) == 9, "nine places, each with every room reachable, every door in a wall and all its words", out)

    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(int(os.environ.get("MCC_TEST_PORT", 8847))) as srv:
        a, b, c = (login(srv.base, n) for n in (1, 2, 3))
        clean()
        page = a.get("/score.php")[2]
        check(page.count("href='score.php?job=") == 9 and "class='bp'" in page and "level 60" in page, "the board: nine places, a blueprint, and what is locked says so")
        check("score.php" in a.get("/heist.php")[2], "heists point to it")

        # ---- refusals
        code, _, _ = a.get("/score.php", {"do": "open", "job": "meridew", "share": "none"})
        check(code == 303 and score() is None, "no token, no plan")
        send(a, "open", "0" * 32, job="meridew", share="none")
        check(score() is None, "nor with somebody else's token")
        check("before level 60" in act(a, "open", job="evangeline", share="none"), "a place above your level is refused")
        check("Pick a place" in act(a, "open", job="moon", share="none") and "Pick a place" in act(a, "open", job="meridew", share="all") and score() is None, "a place or a share that does not exist is refused")
        check("ordinary way first" in act(a, "open", job="meridew", rule="blind", share="none"), "a harder rule wants the ordinary way done first")

        # ---- the plan
        a2 = [a] + [login(srv.base, 1) for _ in range(3)]
        same(a2, "open", job="meridew", share="city")
        check(one("SELECT COUNT(*) FROM v4_scores") == "1" and one("SELECT COUNT(*) FROM v4_score_crew") == "1", "taken on four times at once, there is one plan and one leader")
        sid = int(score()["id"])
        page = a.get("/score.php")[2]
        check(page.count("class='bp-q'") >= 4 and "bp-guard" not in page.split("s-key")[0], "the blueprint starts with question marks, and no guards on it")
        check("not in that crew" in act(b, "hire", score=sid, who="ada"), "a stranger cannot hire for you")
        for who in ("ada", "boxer"):
            sql(f"INSERT IGNORE INTO v4_score_people (userid, who, regard) VALUES (2, '{who}', 4)")
        same(a2, "hire", score=sid, who="ada")
        check(one("SELECT COUNT(*) FROM v4_score_crew WHERE who = 'ada'") == "1", "Ada is hired once, however many times you ask at once")
        check("not to be had" in act(a, "hire", score=sid, who="nobody"), "somebody who does not exist cannot be hired")
        act(a, "hire", score=sid, who="boxer")
        got = together([lambda s=s, t=token(s): send(s, "join", t, score=sid) for s in (b, c)])
        check(one(f"SELECT COUNT(*) FROM v4_score_crew WHERE score = {sid}") == "4" and one(f"SELECT COUNT(*) FROM v4_score_players WHERE score = {sid}") == "2", "two players go for the last place at once, and one gets it", got)
        in_, s2 = (3, b) if one("SELECT score FROM v4_score_players WHERE userid = 3") == str(sid) else (4, c)
        check("Only the one who leads" in act(s2, "drop", score=sid, slot=1) and "Only the one who leads" in act(s2, "go", score=sid), "only the leader sends people away, or says go")

        # ---- looking it over
        cost = int(one("SELECT energy FROM users WHERE userid = 2"))
        same(a2, "look", score=sid, close=0)
        x = score()
        spent = cost - int(one("SELECT energy FROM users WHERE userid = 2"))
        check(sum(v for k, v in x["looks"].items() if k != "who") == 1 and spent == max(1, -(-cost // 10)), "from over the road shows one line, once, for one lot of energy", (x["looks"], spent))
        check("once already" in act(a, "look", score=sid, close=1), "a second look at the same hour is refused")
        act(s2, "look", score=sid, close=0)
        check(sum(v for k, v in score()["looks"].items() if k != "who") == 2, "a partner looking adds theirs to the same plan")
        sql("UPDATE users SET location = 2 WHERE userid = 2")
        edit("looks", {}, sid)
        check("and you are not" in act(a, "look", score=sid, close=0), "from another city there is nothing to look at")
        sql("UPDATE users SET location = 1")
        edit("looks", {"dawn": 2, "day": 2, "dusk": 2, "night": 2}, sid)
        page = a.get("/score.php")[2]
        check("bp-q" not in page and page.count("data-tok='g") >= 2 and "bp-cam" in page and "hit'" in page, "with everything seen there are no question marks, and the plan shows where you would meet somebody")

        # ---- getting ready
        before = money()
        same(a2, "buy", score=sid, prep="key")
        price = before - money()
        x = score()
        check(price > 0 and x["prep"]["key"]["paid"] == price and x["prep"]["key"]["done"] > time.time() + 3600, "a key is paid for once, and takes hours", (price, x["prep"]))
        same(a2, "without", score=sid, prep="key")
        check(money() == before and "key" not in score()["prep"], "doing without gives the price back, once")
        act(a, "prep", score=sid, prep="uniform")
        check("Not yet" in act(a, "hand", score=sid, prep="uniform"), "washing lines have to be found first")
        sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'encounters', 50) ON DUPLICATE KEY UPDATE amount = amount + 50")
        check("nothing to hand over" in act(s2, "hand", score=sid, prep="uniform"), "somebody else's errand is not yours to finish")
        act(a, "hand", score=sid, prep="uniform")
        check(score()["prep"]["uniform"]["done"] > 0, "four encounters later there are uniforms")
        check("not in your lock-up" in act(a, "prep", score=sid, prep="van", **{"with": 999}), "a car that is not yours is refused")
        check("do not know you" in act(a, "prep", score=sid, prep="insider", **{"with": "nobody"}), "and so is a friend you do not have")
        for p in ("key", "van", "rope"):
            act(a if p != "rope" else s2, "buy", score=sid, prep=p)
        act(a, "prep", score=sid, prep="drill")
        check("Drop one first" in act(a, "buy", score=sid, prep="barrel"), "five things is as many as anybody can remember")

        # ---- orders
        good = {"score": sid, "slot": 1, "way": "back", "when": "0", "stand": "talk", "orders[0]": "watch:C", "orders[1]": "take:V"}
        check("Those orders do not" in act(a, "brief", **dict(good, **{"orders[0]": "fly"})) and "Those orders do not" in act(a, "brief", **dict(good, way="wall")), "orders that mean nothing are refused")
        check("bolt cutters" in act(a, "brief", **dict(good, way="low")), "the low way wants bolt cutters")
        check("not your orders" in act(s2, "brief", **good), "a partner cannot give the leader orders")
        act(a, "brief", **good)
        p1 = json.loads(one(f"SELECT plan FROM v4_score_crew WHERE score = {sid} AND slot = 1"))
        check(p1["orders"] == ["watch:C", "take:V", "out"] and p1["way"] == "back", "good orders are kept, with the way out at the end", p1)

        # ---- a partner leaves and is paid back
        m = money(in_)
        same([s2, login(srv.base, in_ - 1)], "leave", score=sid)
        check(money(in_) > m and "rope" not in score()["prep"] and one(f"SELECT score FROM v4_score_players WHERE userid = {in_}") == "0", "a partner who leaves takes back what they paid, once")
        act(s2, "join", score=sid)

        # ---- the night
        edit("prep", {k: dict(v, done=1) for k, v in score()["prep"].items() if k in ("uniform", "key", "van")}, sid)
        sql(f"UPDATE users SET hospital = 5 WHERE userid = {in_}")
        check("Everybody goes, or nobody" in act(a, "go", score=sid), "nobody goes without a partner who is in hospital")
        sql("UPDATE users SET hospital = 0")
        same(a2, "go", score=sid)
        x = score()
        check(x["state"] == "night" and x["night"]["beat"] == 0 and int(one("SELECT free_at FROM v4_score_players WHERE userid = 2")) > time.time() + 5 * 86400, "in you go, once, and six days of lying low begin")
        check("moved on" in act(a, "hire", score=sid, who="wick"), "it is too late to hire now")
        same(a2 + [s2], "next", score=sid, beat=0, far=0)
        check(score()["night"]["beat"] == 1, "pressed five times at once, a quarter of an hour goes by, not five")
        n = score()["night"]
        mate = next(i for i, m in n["men"].items() if m["u"] == in_)
        ask = [{"no": 900, "kind": "meet", "man": int(mate), "about": "0"}]
        # a page with nothing to press has no token on it, so somebody who tries has kept one from before
        n.update(no=900, asks=[])
        edit("night", n, sid)
        kept = [token(x) for x in (a, a2[1])]
        n["asks"] = ask
        n["men"][mate].update(st="in", at="C", orders=["out"])
        edit("night", n, sid)
        sql(f"UPDATE v4_scores SET touched = {int(time.time())} WHERE id = {sid}")
        page, _ = a.get("/score.php")[2], send(a, "choose", kept[0], score=sid, no=900, way="hide")
        got = a.get("/score.php")[2]
        send(a2[1], "next", kept[1], score=sid, beat=1, far=0)
        check("to say." in page and "s-ways" not in page and "not your call" in got, "a question for your partner is not yours to answer", re.sub(r"<[^>]+>", " ", page[page.find("<h3>Big"):])[:300] + " // " + re.sub(r"<[^>]+>", " ", got[got.find("<h3>Big"):])[:200])
        check("moment has gone" in a2[1].get("/score.php")[2] and score()["night"]["beat"] == 1, "and nothing moves until it is answered")
        sql(f"UPDATE v4_scores SET touched = touched - 1000 WHERE id = {sid}")
        check("Do as they said" in a.get("/score.php")[2] and "not your call" in act(a, "choose", score=sid, no=900, way="hide"), "after a quarter of an hour their standing orders can be used, and no more than that")
        same([a, a2[1]], "stand", score=sid, no=900)
        n2 = score()["night"]
        check(not any(q["no"] == 900 for q in n2["asks"]) and len([l for l in n2["log"] if len(l) > 3]) == 1, "and are carried out once", n2["log"])
        n2["asks"] = [{"no": 950, "kind": "meet", "man": int(mate), "about": "0"}]
        n2["no"] = 950
        edit("night", n2, sid)
        check("no such way" in act(s2, "choose", score=sid, no=950, way="fly"), "an answer that is not on the list is refused")
        k = len(score()["night"]["log"])
        same([s2, login(srv.base, in_ - 1)], "choose", score=sid, no=950, way="back")
        check(len([l for l in score()["night"]["log"][k:] if len(l) > 3]) == 1, "the one it is for answers, and it counts once")
        n = score()["night"]
        if not n["asks"]:
            check("not yours to tell" in act(s2, "whisper", score=sid, beat=n["beat"], slot=1, order="out"), "a partner cannot change the leader's orders")
        # play on, alone, with the partner away for a day
        sql("DELETE FROM v4_score_people WHERE who = 'boxer'")
        for _ in range(200):
            x = score()
            if x["state"] != "night":
                break
            sql(f"UPDATE v4_scores SET touched = {int(time.time()) - 22000} WHERE id = {sid}")
            n = x["night"]
            if n["asks"]:
                w = {"meet": "hide", "door": "again", "cam": "wait", "crown": "lift", "bells": "out", "corner": "window"}.get(n["asks"][0]["kind"]) or list("abc")[-1]
                if "no such way" in act(a, "choose", score=sid, no=n["asks"][0]["no"], way=w):
                    act(a, "choose", score=sid, no=n["asks"][0]["no"], way="a")
            else:
                act(a, "next", score=sid, beat=n["beat"], far=1)
        x = score()
        check(x["state"] in ("count", "away"), "the leader can finish a night whose other player has gone to bed", x["state"])
        check(max(int(v) for v in re.findall(r"(\d+) queries", a.get("/score.php")[2])) <= 24, "a page takes 24 queries at most")

        # ---- getting away
        sql("DELETE FROM v4_chases")
        sql("INSERT INTO v4_chases SET id = 77, userid = 2, state = 'on', why = '', turns = '[]', log = '[]', result = '{}', started = UNIX_TIMESTAMP(), touched = UNIX_TIMESTAMP()")
        edit("night", {**x["night"], "asks": []}, sid)
        sql(f"UPDATE v4_scores SET state = 'away', chase = 77, driver = 2 WHERE id = {sid}")
        check("href='chase.php'" in a.get("/score.php")[2] and score()["state"] == "away" and "is driving" in s2.get("/score.php")[2], "while the chase is on, the money is in the car")
        sql("UPDATE v4_chases SET state = 'caught' WHERE id = 77")
        a.get("/score.php")
        check(score()["state"] == "count" and score()["lose"] == "60", "and when they are caught, most of it is gone")

        # ---- the count
        n = score()["night"]
        for i, m in n["men"].items():
            m.update(st="out", bags=[[0, 14.0]] if m["w"] else [[3, 10.0]], hurt=0)
        n["crown"], n["later"] = "m1", []
        edit("night", n, sid)
        sql(f"UPDATE v4_scores SET lose = 0, touched = UNIX_TIMESTAMP() WHERE id = {sid}")
        page = a.get("/score.php")[2]
        total = int(re.search(r"It comes to <b>\$([\d,]+)", page).group(1).replace(",", ""))
        check("does the sharing" in act(s2, "count", score=sid), "a partner does not get to share out while the leader is about")
        sl = {m["w"]: i for i, m in n["men"].items() if m["w"]}
        cash = [money(2), money(in_)]
        same(a2, "count", score=sid, **{f"treat[{sl['ada']}]": "short", f"treat[{sl['boxer']}]": "more"})
        r = score()["result"]
        paid = [int(one(f"SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = {u} AND note LIKE '%your share%'")) for u in (2, in_)]        # a milestone may pay as well
        loot = int(one("SELECT COALESCE(SUM(worth), 0) FROM v4_score_loot"))
        cuts = sum(p["paid"] for p in r["people"].values()) if isinstance(r["people"], dict) else sum(p["paid"] for p in r["people"])
        check(paid == [r["players"]["2"]["cash"], r["players"][str(in_)]["cash"]] and min(paid) > 0 and money(2) - cash[0] >= paid[0], "pressed four times at once, each player is paid once", (paid, r["players"]))
        check(total - 4 <= sum(paid) + loot + cuts <= total * 1.02, "cash, pieces and cuts add up to what was on the table", (total, paid, loot, cuts))
        check(one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND note LIKE '%your share%'") == "1", "and it is in the ledger with a reason")
        mem = {w: (int(g), l) for w, g, l in sql("SELECT who, regard, last FROM v4_score_people WHERE userid = 2")}
        check(mem["ada"] == (0, "short") and mem["boxer"][0] == 3, "Ada remembers half, and Tiny remembers a quarter more", mem)
        check(one("SELECT COUNT(*) FROM v4_score_loot WHERE sort = 'crown'") == "2" and one("SELECT userid FROM v4_score_first WHERE job = 'meridew'") == "2", "each player has the bell for their wall, and the city knows who was first")
        page = a.get("/score.php")[2]
        check("The Meridew Bell" in page and "s-log" in page and "Fatal" not in page, "the report tells the whole night")
        check("The Meridew Bell" in s2.get("/home.php?u=2")[2] and "Hang something" not in s2.get("/home.php?u=2")[2], "a visitor sees it on the wall at home")
        act(a, "close")
        check("Start planning" in a.get("/score.php")[2] and "lying low" in a.get("/score.php")[2], "back at the board you can plan, and are told when you can go")

        # ---- the fence
        sql("INSERT INTO v4_score_loot SET userid = 2, `once` = 'x:1', job = 'meridew', name = 'A spoon', sort = 'metal', worth = 1000, got = UNIX_TIMESTAMP() - 86400 * 9")
        pid = one("SELECT id FROM v4_score_loot WHERE name = 'A spoon'")
        sql("UPDATE v4_heat SET points = 0 WHERE userid = 2")
        check("not under your bed" in act(s2, "fence", piece=pid) and "not yours to hang" in act(s2, "hang", piece=pid), "nobody sells or hangs what is yours")
        act(a, "hang", piece=pid)
        check("not under your bed" in act(a, "fence", piece=pid), "what is on the wall is not for sale")
        act(a, "fetch", piece=pid)
        m = money()
        same(a2, "fence", piece=pid)
        check(800 <= money() - m <= 1120, "a cold piece sells for about what it is worth, once", money() - m)
        bell = one("SELECT id FROM v4_score_loot WHERE sort = 'crown' AND userid = 2")
        check("not under your bed" in act(a, "fence", piece=bell) and "not yours to hang" in act(a, "fetch", piece=bell), "the bell is not for sale, and stays where it is")

        # ---- days later
        check(one("SELECT what FROM v4_score_later WHERE userid = 2 AND who = 'ada'") == "short", "Ada has gone to the wrong sort of place to complain")
        sql("UPDATE v4_score_later SET at = 1")
        same(a2, "none")
        together([lambda s=s: s.get("/score.php") for s in a2])
        check(one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%Ada Trench has been drinking%'") == "1", "days later it comes out, and you hear of it once")
        sql("UPDATE v4_score_people SET cells = UNIX_TIMESTAMP() + 5000 WHERE who = 'boxer'")
        page, m = a.get("/score.php?see=people")[2], money()
        same(a2, "bail", who="boxer")
        check("in a cell" in page and money() < m and int(one("SELECT regard FROM v4_score_people WHERE who = 'boxer'")) == 8, "bail is paid once, and remembered")
        check(all("Fatal" not in p and "s-" in p for p in (a.get("/score.php?see=sheet")[2], a.get("/score.php?see=take")[2])), "the sheet and the take are there")

        # ---- a harder rule, and a plan nobody came back to
        sql("UPDATE v4_score_sheet SET grade = 3")
        check("Pick a place" in act(a, "open", job="meridew", rule="drunk", share="none"), "a rule that does not exist is refused")
        act(a, "open", job="meridew", rule="blind", share="none")
        sid = int(score()["id"])
        check("goes for you as well" in act(a, "look", score=sid, close=0), "unseen means unseen")
        check("lying low" in act(a, "go", score=sid), "and six days are six days")
        m = money()
        act(a, "buy", score=sid, prep="key")
        sql(f"UPDATE v4_scores SET touched = 1 WHERE id = {sid}")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_city_due'")
        together([lambda s=s: s.get("/index.php") for s in a2])
        check(score() is None and money() == m, "a plan left for weeks goes on the fire, and what was paid comes back once", (score() is None, money() - m))

        # ---- on your own, all the way
        clean()
        act(a, "open", job="corvane", share="none")
        sid = int(score()["id"])
        act(a, "go", score=sid)
        x = night(a, sid)
        check(x["state"] in ("count", "away"), "one player, with nobody and nothing, can go in and come out", x["state"])
        sql(f"UPDATE v4_scores SET state = 'count' WHERE id = {sid}")
        act(a, "count", score=sid)
        check(score()["state"] == "done" and one("SELECT score FROM v4_score_players WHERE userid = 2") == "0", "and share it out with themselves")
        code, _, body = a.get("/score.php?peek=1")
        check(code == 200 and json.loads(body)["at"].startswith("0:"), "the page's quiet question gets a short answer")
    print("\n" + ("all good" if failed == 0 else f"{failed} failed"))
    sys.exit(1 if failed else 0)


main()
