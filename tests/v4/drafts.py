#!/usr/bin/env python3
"""LMCodes: the Drafting Room, over HTTP. A solver walks out of every job the city drew; a player draws one, is told what is wrong with it,
does it, and only then can put it up; strangers and people who are not strangers try it; what the browser is told and what it is not;
and the same press many times at once."""
import html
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
W = 12


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def php(*args):
    out = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", "drafts_check.php"), *args], cwd=ROOT, capture_output=True, text=True)
    try:
        return json.loads(out.stdout)
    except ValueError:
        return {"said": out.stdout + out.stderr}


def login(base, name, password):
    s = Session(base)
    s.login(name, password)
    s.get("/index.php")
    s.tk = re.search(r"name='tk' value='([^']+)'", s.get("/vaults.php")[2]).group(1)
    return s


def send(s, do, **post):
    post.setdefault("tk", s.tk)
    return s.get("/vaults.php", dict(post, do=do))


def act(s, do, **post):
    """an ordinary press: the page it leads to"""
    code, head, body = send(s, do, **post)
    return s.get("/" + head.get("Location"))[2] if code == 303 else f"no redirect: {code} {body[:200]}"


def ask(s, do, **post):
    """what the page's script gets"""
    body = send(s, do, js=1, **post)[2]
    try:
        return json.loads(body)
    except ValueError:
        return {"bad": body[:500]}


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
    for t in ("marks", "runs", "people", "days", "falls"):
        sql(f"DELETE FROM v4_draft_{t}")
    sql("DELETE FROM v4_drafts WHERE city IS NULL")
    sql("DELETE FROM v4_talk_reports WHERE kind = 'draft'")
    sql("DELETE FROM v4_draft_days")
    sql("UPDATE v4_drafts SET state = 'out', tries = 0, people = 0, beaten = 0, stars = 0, votes = 0, `rank` = 3, best_moves = 0, best_by = 0, best_run = '', best_secs = 0, secs_by = 0, first_by = 0, first_at = 0, day_at = 0")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0, gang = 0, new_events = 0, lastip_signup = CONCAT('198.51.100.', userid), email = CONCAT('p', userid, '@example.test') WHERE userid < 5")


def enter(s, job):
    page = act(s, "enter", job=job)
    m = re.search(r"data-night='([^']+)'", page)
    return json.loads(html.unescape(m.group(1))) if m else None


def play(s, job, moves, each=8):
    """a whole night; the last view, and everything the browser was told on the way"""
    v = enter(s, job)
    told = [v]
    n = 0
    while n < len(moves) and v and v.get("st") == "on":
        v = ask(s, "move", no=v["no"], n=n, m=moves[n:n + each])
        told.append(v)
        n = v.get("t", 999)
    return v, told


def plan(rows, cams=(), guards=()):
    return json.dumps({"map": "".join(rows), "cams": list(cams), "guards": list(guards)}, separators=(",", ":"))


SHUT = ["############", "#..........#", "#..........#", "#..........#", "#..........#", "############", "#..........#", "#..........#", "#..........#", "#..........#", "#..........#", "#..........#", "#..........#", "#####E######"]


def rows(*changes):
    r = [list(x) for x in SHUT]
    for y, x, t in changes:
        r[y][x] = t
    return ["".join(x) for x in r]


# a way in at F14, a wall with a lock in it, a plate and a board by the vault, and one guard who goes along the top
GOOD = plan(rows((5, 5, "l"), (1, 5, "V"), (3, 2, "t"), (3, 8, "b")), guards=[[[13, 14, 15, 16], 1, 0]])


def main():
    out = php()
    check(len(out) >= 12 and all(d.get("solved") and d["proof"] for d in out.values()), f"{len(out)} jobs of the city's own, and a solver gets out of every one unseen", {k: d for k, d in out.items() if not d.get("solved")})
    check(all(15 <= d["points"] <= 100 and not d["faults"] for d in out.values()), "each keeps to the rules players are held to", {k: (d["points"], d["faults"]) for k, d in out.items()})
    check({d["grade"] for d in out.values()} == {1, 2, 3, 4, 5} and len({d["by"] for d in out.values()}) >= 12, "from gentle to fiendish, by a dozen different people")

    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    clean()
    with Server(int(os.environ.get("MCC_TEST_PORT", 8902))) as srv:
        a, b, c = (login(srv.base, f"player{n}", f"playerpass{n}") for n in (1, 2, 3))
        boss = login(srv.base, "admin", "adminpass1")
        page = a.get("/vaults.php")[2]
        check(page.count("class='v-sheet'") == 12 and "Job of the day" in page and "Page 1 of 2" in page, "the board: a job of the day and twelve to a page")
        day = num("SELECT design FROM v4_draft_days")
        check(day > 0 and num("SELECT COUNT(*) FROM v4_draft_days") == 1, "one job of the day, picked by itself")
        q = [int(re.search(r"([\d,]+) quer", a.get("/vaults.php" + x)[2]).group(1)) for x in ("", "?see=table", "?see=hall", f"?job={day}")]
        check(max(q) <= 24, "no more than 24 queries a page", q)

        # ---- drawing
        code, _, _ = a.get("/vaults.php", {"do": "new", "from": "shop"})
        check(code == 303 and num("SELECT COUNT(*) FROM v4_drafts WHERE userid = 2") == 0, "no token, no drawing")
        act(a, "new", **{"from": "empty"})
        mine = num("SELECT id FROM v4_drafts WHERE userid = 2")
        edit = a.get(f"/vaults.php?edit={mine}")[2]
        check("data-plan=" in edit and edit.count("data-tool=") == 15, "a drawing on the table, and fifteen tools")
        check("data-plan" not in b.get(f"/vaults.php?edit={mine}")[2] and "not on the board" in b.get(f"/vaults.php?job={mine}")[2], "nobody else can see it")
        words = [(plan(rows((1, 5, "V"))), "Nobody can reach the vault."), (plan(rows((5, 5, "d"))), "There is no vault."), (plan([x.replace("E", "#") for x in rows((5, 5, "d"), (1, 5, "V"))]), "There is no way in"),
                 (plan(rows((5, 5, "s"), (1, 5, "V"))), "there is no key"), (plan(rows((5, 5, "s"), (1, 5, "V"), (2, 2, "K"))), "shut in behind the steel"), (plan(rows((5, 5, "d"), (1, 5, "V"))), "Hardly anybody is minding it")]
        for p, say in words:
            d = ask(a, "save", job=mine, plan=p, name="", note="")
            check(any(say in f[1] for f in d.get("faults", [])), f"told plainly: {say}", d)
        dear = plan(rows((5, 5, "d"), (1, 5, "V"), *[(3, x, "t") for x in range(1, 7)]), [[c, 2, 2] for c in (1, 2, 3, 4, 5)], [[[73 + i, 74 + i], 0, 0] for i in range(4)])
        check(any("costs" in f[1] and f[0] for f in ask(a, "save", job=mine, plan=dear, name="", note="").get("faults", [])), "and when it costs too much")
        before = one(f"SELECT plan FROM v4_drafts WHERE id = {mine}")
        broken = ["", "[]", "{", '{"map":"x","cams":[],"guards":[]}', GOOD.replace("V", "Q"), GOOD.replace("[13,14,15,16]", "[13,14,40]"), GOOD.replace("[13,14,15,16]", "[0,1]"), GOOD.replace("[13,14,15,16]", "[]"), GOOD.replace('"cams":[]', '"cams":[[30,0,0]]'),
                  GOOD.replace('"cams":[]', '"cams":[[1,0,9]]'), GOOD.replace(".", "V"), GOOD.replace("[13,14,15,16],1,0", "[13,14,15,16],1,1"), GOOD.replace("[13,", '["13",'), GOOD.replace(",16]", ",16" + ",15,16" * 40 + "]")]
        check(all("no" in ask(a, "save", job=mine, plan=x, name="", note="") for x in broken) and one(f"SELECT plan FROM v4_drafts WHERE id = {mine}") == before, "a plan that is not one is not kept")
        check("no" in ask(b, "save", job=mine, plan=GOOD, name="Mine now", note="") and one(f"SELECT plan FROM v4_drafts WHERE id = {mine}") == before, "nor one saved by somebody else")
        name, note = "Mrs <i>Ash</i> & 'Co'", "Mind the \"piano\" <script>alert(1)</script>"
        d = ask(a, "save", job=mine, plan=GOOD, name=name, note=note)
        check(d.get("ok") and not [f for f in d["faults"] if f[0]] and d["proof"] == 0, "a good one is saved with nothing against it", d)
        film = ask(a, "film", plan=GOOD).get("film", [])
        check(len(film) == 60 and len({f[0][0] for f in film}) == 4, "and its guard can be watched walking")

        # ---- only what its drafter has done can go up
        check("Do it yourself first" in act(a, "publish", job=mine) and one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "draft", "it cannot go up before its drafter has done it")
        run = php(GOOD, "solve")["run"]
        v, _ = play(a, mine, run[:-3])
        check(v["st"] == "on" and "Do it yourself" in act(a, "publish", job=mine), "nearly out is not out")
        v, _ = play(a, mine, run)
        check(v["st"] == "out" and num(f"SELECT LENGTH(proof) FROM v4_drafts WHERE id = {mine}") == len(run) and num(f"SELECT tries FROM v4_drafts WHERE id = {mine}") == 0, "out, and that is the proof; it counts for no record", v)
        harder = GOOD.replace('"cams":[]', '"cams":[[4,2,0],[6,2,0]]')
        d = ask(a, "save", job=mine, plan=harder, name=name, note=note)
        check(d["proof"] == 0 and "Do it yourself" in act(a, "publish", job=mine), "changed so that the old way does not work, it has to be done again", d)
        ask(a, "save", job=mine, plan=GOOD, name=name, note=note)
        play(a, mine, run)
        sql("UPDATE users SET level = 2 WHERE userid = 2")
        check("from level 3" in act(a, "publish", job=mine), "from level 3")
        sql("UPDATE users SET level = 20 WHERE userid = 2")
        together([lambda: send(a, "publish", job=mine) for _ in range(4)])
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out" and num("SELECT out_n FROM v4_draft_people WHERE userid = 2") == 1, "then it goes up, once")
        page = b.get(f"/vaults.php?job={mine}")[2] + b.get("/vaults.php?show=players")[2]
        check("<i>Ash" not in page and "<script>alert" not in page and "&lt;i&gt;Ash" in page, "what was typed is shown as typed, and is not run")
        act(b, "new", **{"from": "empty"})
        copy = num("SELECT id FROM v4_drafts WHERE userid = 3")
        ask(b, "save", job=copy, plan=GOOD, name="All my own work", note="")
        play(b, copy, run)
        check("on the board already" in act(b, "publish", job=copy), "the very same plan cannot go up twice")
        act(b, "drop", job=copy)

        # ---- what the browser is told
        spots = {3 * W + 2: "t", 3 * W + 8: "b"}
        page = act(b, "enter", job=mine)
        mapped = re.search(r"data-map='([^']+)'", page).group(1)
        v = json.loads(html.unescape(re.search(r"data-night='([^']+)'", page).group(1)))
        check("t" not in mapped and "b" not in mapped and v["traps"] == [] and "#vp-t' transform" not in page and all("next" not in w and len(w["trail"]) == 1 for w in v["watch"]), "a newcomer is not told of the plate, the board or where the guard goes next", v)
        check("one thing" in b.get(f"/vaults.php?job={mine}")[2] or "2 things" in b.get(f"/vaults.php?job={mine}")[2], "only that there is something in the floor")
        v, told = play(b, mine, run)
        bad = []
        for t in told:
            x, y = t["at"] % W, t["at"] // W
            bad += [z for z in t["traps"] if z[0] not in spots]
            bad += [z for z in t["traps"] if not any(max(abs(z[0] % W - o["at"] % W), abs(z[0] // W - o["at"] // W)) <= 1 for o in told) and t is told[0]]
        check(v["st"] == "out" and not bad and "proof" not in json.dumps(told) and '"map"' not in json.dumps(told), "and all the way through, nothing they had not come across", bad)

        # ---- records, money, exactly once
        r = sql(f"SELECT people, beaten, tries, best_moves, best_by, first_by FROM v4_drafts WHERE id = {mine}")[0]
        check(r == ["1", "1", "1", str(len(run)), "3", "3"], "the first to do it holds everything", r)
        first = money(3) - 100000
        check(0 < first < 2000 and num("SELECT owed FROM v4_draft_people WHERE userid = 2") > 0 and num("SELECT rep FROM v4_draft_people WHERE userid = 2") == 2, "it pays them a little, and leaves something on the drafter's table", first)
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%vaults.php?job=%'") == 1, "whoever drew it hears once")
        play(b, mine, run)
        check(money(3) == 100000 + first and num("SELECT rep FROM v4_draft_people WHERE userid = 2") == 2, "a second time pays nobody")
        owed = num("SELECT owed FROM v4_draft_people WHERE userid = 2")
        was = money(2)
        together([lambda: send(a, "collect") for _ in range(5)])
        check(money(2) == was + owed and num("SELECT owed FROM v4_draft_people WHERE userid = 2") == 0, "the drafter takes it, once", (money(2) - was, owed))
        v = enter(c, day)
        proof = one(f"SELECT proof FROM v4_drafts WHERE id = {day}")
        for i in range(0, len(proof) - 1, 8):
            v = ask(c, "move", no=v["no"], n=i, m=proof[i:min(i + 8, len(proof) - 1)])
        ends = together([lambda: ask(c, "move", no=v["no"], n=len(proof) - 1, m=proof[-1]) for _ in range(6)])
        got = money(4) - 100000
        check(all(e.get("st") == "out" for e in ends) and num(f"SELECT beaten FROM v4_drafts WHERE id = {day}") == 1 and got == round(got) and got > first, "the job of the day, with the last step sent six times at once: done once, paid once", (got, first))
        play(c, day, proof)
        check(money(4) == 100000 + got, "and once a day")
        sql("UPDATE v4_draft_people SET pay_n = 3 WHERE userid = 4")
        other = sql(f"SELECT id, proof FROM v4_drafts WHERE city IS NOT NULL AND id <> {day} ORDER BY id LIMIT 1")[0]
        play(c, other[0], other[1])
        check(money(4) == 100000 + got and num(f"SELECT beaten_at FROM v4_draft_marks WHERE userid = 4 AND design = {other[0]}") > 0, "after three first times in a day the rest are for pride")

        # ---- an old page, a wrong move, somebody else's night
        v = enter(c, mine)
        w = ask(c, "move", no=v["no"], n=0, m="N")
        x = ask(c, "move", no=v["no"], n=0, m="N")
        check(w["t"] == 1 and x["t"] == 1 and x["steps"] == [], "the same step sent twice is taken once")
        check(ask(c, "move", no=v["no"] - 1, n=1, m="N").get("no") == "That night is over." and "no" in ask(b, "move", no=v["no"] + 50, n=1, m="N"), "an old night takes no moves")
        z = ask(c, "move", no=v["no"], n=1, m="<x>")
        check(z["t"] == 1, "nor does nonsense")
        check(ask(c, "move", no=v["no"], n=1, m="N", tk="0" * 32).get("no", "").startswith("This page is too old"), "nor a stranger's page")
        code, head, _ = send(c, "move", no=v["no"], n=1, m="N")
        page = c.get("/" + head["Location"])[2]
        check(code == 303 and "data-h='t'>2<" in page, "without the script the buttons do the same")
        act(c, "leave", no=v["no"])
        check("You walked away" in c.get("/vaults.php?see=play")[2] and ask(c, "move", no=v["no"], n=2, m="N").get("steps") == [], "a night can be given up")
        check(num("SELECT LENGTH(moves) FROM v4_draft_runs WHERE userid = 4") == 2, "and after that it stands still")

        # ---- stars
        check("Play it first" in act(c, "rate", job=mine, stars=5) and num(f"SELECT votes FROM v4_drafts WHERE id = {mine}") == 0, "no stars from somebody who only looked round the door")
        act(b, "rate", job=mine, stars=5)
        act(b, "rate", job=mine, stars=4)
        r = sql(f"SELECT votes, stars, `rank` FROM v4_drafts WHERE id = {mine}")[0]
        check(r == ["1", "4", "3.250"] and num("SELECT rep FROM v4_draft_people WHERE userid = 2") == 7, "one player, one rating, however often they change it", r)
        act(b, "rate", job=mine, stars=9)
        act(a, "rate", job=mine, stars=5)
        check(sql(f"SELECT votes, stars FROM v4_drafts WHERE id = {mine}")[0] == ["1", "4"], "not nine stars, and not their own")
        check("film" in json.loads(b.get(f"/vaults.php?watch={mine}")[2]) and "no" in json.loads(c.get(f"/vaults.php?watch={mine}")[2]), "the best run can be watched by those who have done it, and by nobody else")

        # ---- not a stranger
        sql("UPDATE users SET lastip_signup = '198.51.100.2' WHERE userid = 4")
        was, rep, owed = money(4), num("SELECT rep FROM v4_draft_people WHERE userid = 2"), num("SELECT owed FROM v4_draft_people WHERE userid = 2")
        sql("UPDATE v4_draft_people SET pay_n = 0 WHERE userid = 4")
        play(c, mine, run)
        page = act(c, "rate", job=mine, stars=1)
        r = sql(f"SELECT people, beaten, votes, stars FROM v4_drafts WHERE id = {mine}")[0]
        check(money(4) == was and r == ["1", "1", "1", "4"] and rep == num("SELECT rep FROM v4_draft_people WHERE userid = 2") and owed == num("SELECT owed FROM v4_draft_people WHERE userid = 2"), "an account that shares a hand with the drafter's can play, and nothing comes of it for either", r)
        check(not re.search(r"connected|same (hand|device|address|person)|your other account", page, re.I), "and the page does not say why")

        # ---- the job of the day comes from players when they are good enough
        sql(f"UPDATE v4_drafts SET votes = 6, stars = 28, `rank` = 4.111 WHERE id = {mine}")
        sql("DELETE FROM v4_draft_days")
        together([lambda s=s: s.get("/vaults.php") for s in (a, b, c, a, b, c)])
        check(num("SELECT design FROM v4_draft_days") == mine and num("SELECT rep FROM v4_draft_people WHERE userid = 2") == rep + 25, "a well rated job is the job of the day, and its drafter is told and honoured once")

        # ---- residents
        sql(f"UPDATE v4_drafts SET crowd_due = 1 WHERE id = {mine}")
        a.get("/vaults.php")
        r = sql(f"SELECT crowd, people, beaten FROM v4_drafts WHERE id = {mine}")[0]
        if num("SELECT COUNT(*) FROM v4_residents WHERE state = 1"):
            check(r[0] == "1" and r[1:] == ["1", "1"], "a resident has a go, and counts for no record", r)
            check("They count towards nothing" in a.get(f"/vaults.php?job={mine}")[2], "whoever drew it can read how they did")
        else:
            check(r[0] == "0", "with nobody living here, nobody comes", r)

        # ---- reports and staff
        act(b, "report", job=mine)
        act(b, "report", job=mine)
        check(num(f"SELECT COUNT(*) FROM preports WHERE prREPORTED = 2 AND prTEXT LIKE '%vaults.php?job={mine})%'") == 1, "a name can be reported, once each")
        act(b, "down", job=mine, why="I do not like it")
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out", "players cannot take a job down")
        check("Say why" in act(boss, "down", job=mine, why="") and one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out", "staff have to say why")
        act(boss, "down", job=mine, why="The name <b>will</b> not do")
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "down" and "not on the board" in b.get(f"/vaults.php?job={mine}")[2] and enter(b, mine) is None, "then it is gone from the board")
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%The reason they gave%&lt;b&gt;%'") == 1 and "Staff took it down" in a.get("/vaults.php?see=table")[2], "and its drafter is told why")
        check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%Drafting Room%'") >= 1, "it is in the staff log")
        b.get("/vaults.php")
        check(num("SELECT design FROM v4_draft_days") != mine, "the day gets another job")
        act(boss, "up", job=mine)
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out", "and staff can put it back")

        # ---- a drafter's own hand on it
        act(b, "drop", job=mine)
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out", "nobody else can take it back")
        act(a, "new", copy=mine)
        again = num(f"SELECT id FROM v4_drafts WHERE userid = 2 AND state = 'draft' AND id > {mine}")
        check(again > 0 and "not one of yours" in act(b, "new", copy=mine), "its drafter can draw from it again, and nobody else")
        for _ in range(9):
            act(a, "new", **{"from": "bank"})
        check(num("SELECT COUNT(*) FROM v4_drafts WHERE userid = 2 AND state = 'draft'") == 8, "eight drawings on a table")
        act(a, "drop", job=mine)
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "gone" and "class='v-sheet'" not in b.get("/vaults.php?show=players")[2], "and they can take it back")
        for x in ("?see=table", "?see=hall", "?see=play", "?show=todo", "?show=new&page=2", "?show=city&page=99", "?job=0", "?job=99999", "?edit=abc", "?watch=5", f"?job={mine}"):
            code, _, body = b.get("/vaults.php" + x)
            if code != 200 or re.search(r"(Warning|Notice|Deprecated|Fatal error)</b>|Warning: |Fatal error", body):
                check(False, f"vaults.php{x} is sound", body[:300])
        q = [int(re.search(r"([\d,]+) quer", s.get("/vaults.php" + x)[2]).group(1)) for s in (a, b) for x in ("", "?see=table", "?see=hall", "?see=play", f"?job={day}", f"?edit={again}")]
        check(max(q) <= 24, "still no more than 24 queries", q)
    clean()
    print("\n" + ("all good" if failed == 0 else f"{failed} failed"))
    sys.exit(1 if failed else 0)


main()
