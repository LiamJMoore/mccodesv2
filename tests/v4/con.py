#!/usr/bin/env python3
"""The long con: the books (con_engine.php), then a whole one through the page: met, lied to, cast, played and paid, and forged, repeated and pressed at once."""
import gzip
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
PLAYERS = {2: ("player1", "playerpass1"), 3: ("player2", "playerpass2"), 4: ("player3", "playerpass3")}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


r = subprocess.run(["php", "tests/v4/con_engine.php"], cwd=ROOT, capture_output=True, text=True)
print((r.stdout + r.stderr).strip(), flush=True)
failed += 0 if r.returncode == 0 and "con done" in r.stdout else max(1, r.stdout.count("FAIL"))


def reset():
    for t in ("v4_con", "v4_con_known", "v4_con_me", "v4_con_parts"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET energy = 100, maxenergy = 100, brave = 40, maxbrave = 40, hp = 100, maxhp = 100, jail = 0, hospital = 0, money = 1000000, bankmoney = 0, location = 1, level = 20, laston = UNIX_TIMESTAMP() WHERE userid IN (2, 3, 4)")


def verf(page):
    return re.search(r"name='verf' value='([^']+)'", page).group(1)


def money(who=2):
    return num(f"SELECT money FROM users WHERE userid = {who}")


def the(what, con):
    r = sql(f"SELECT `{what}` FROM v4_con WHERE id = {con}")
    return r[0][0] if r else None


def best(con, bad=False):
    r = subprocess.run(["php", "tests/v4/con_best.php", str(con)] + (["bad"] if bad else []), cwd=ROOT, capture_output=True, text=True)
    return json.loads(r.stdout)


def post(s, form, page=None):
    return s.get("/con.php", {**form, "verf": verf(page) if page else token(s, form.get("m"))})[2]


def token(s, con=None):
    """A form's key: from the page of a con, or from the page of whoever is in town."""
    page = s.get(f"/con.php?m={con}" if con else "/con.php")[2]
    if "name='verf'" not in page:
        page = s.get("/con.php?new=" + re.findall(r"con\.php\?new=(\w+)", s.get("/con.php")[2])[0])[2]
    return verf(page)


def do(s, con, act, **more):
    return post(s, {"do": act, "m": con, "seq": the("seq", con), **more})


def begin(s, persona="captain", nth=0):
    slug = re.findall(r"con\.php\?new=(\w+)", s.get("/con.php")[2])[nth]
    page = post(s, {"do": "begin", "who": slug, "as": persona}, s.get("/con.php?new=" + slug)[2])
    return num("SELECT MAX(id) FROM v4_con"), page


def talk(s, con, bad=False):
    """Answer until the day is over."""
    page = ""
    for _ in range(12):
        b = best(con, bad)
        if b["n"] == 0:
            break
        page = do(s, con, "say", way=b["way"])
    return page


def tomorrow(con):
    sql(f"UPDATE v4_con SET last_day = DATE(NOW() - INTERVAL 1 DAY), prep_day = '', trust = GREATEST(trust, 60), doubt = 5 WHERE id = {con}")
    sql("UPDATE users SET energy = 100, brave = 40 WHERE userid = 2")


def together(srv, path, form, times=4):
    """The same form sent by several browsers of one player at the same moment."""
    ready, out = [], []
    for _ in range(times):
        b = Session(srv.base)
        b.login(*PLAYERS[2])
        ready.append((b, verf(b.get(path)[2])))
    gate = threading.Barrier(times)

    def go(b, key):
        gate.wait()
        out.append(b.get("/con.php", {**form, "verf": key})[2])
    threads = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    s, two = Session(srv.base), Session(srv.base)
    s.login(*PLAYERS[2])
    two.login(*PLAYERS[3])
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    reset()
    page = s.get("/con.php")[2]
    slugs = re.findall(r"con\.php\?new=(\w+)", page)
    check(len(slugs) == 4 and page.count("con-face") >= 4, "four of them in the lobby", slugs)
    sql("UPDATE users SET level = 2 WHERE userid = 2")
    check("con-marks" not in s.get("/con.php")[2], "but not for somebody who has just come to the city")
    sql("UPDATE users SET level = 20 WHERE userid = 2")

    new = s.get("/con.php?new=" + slugs[0])[2]
    s.get("/con.php", {"do": "begin", "who": slugs[0], "as": "captain", "verf": "nope"})
    for form in ({"who": "zzz", "as": "captain"}, {"who": slugs[0], "as": "secretary"}, {"who": slugs[0], "as": "king"}):
        post(s, {"do": "begin", **form})
    check(num("SELECT COUNT(*) FROM v4_con") == 0 and num("SELECT energy FROM users WHERE userid = 2") == 100, "no token, no such mark, nobody that you know how to be: nothing begins")
    together(srv, "/con.php?new=" + slugs[0], {"do": "begin", "who": slugs[0], "as": "captain"})
    con = num("SELECT MAX(id) FROM v4_con")
    check(num("SELECT COUNT(*) FROM v4_con") == 1 and num("SELECT energy FROM users WHERE userid = 2") == 92, "sat down with from four browsers, met once", sql("SELECT energy FROM users WHERE userid = 2"))

    a, b = s.get(f"/con.php?m={con}")[2], s.get(f"/con.php?m={con}")[2]
    ways = re.compile(r"name='way' value='\d'.*?</button>", re.S)
    check(ways.findall(a) == ways.findall(b) and len(ways.findall(a)) == 5, "looking again changes nothing")
    together(srv, f"/con.php?m={con}", {"do": "say", "m": con, "seq": the("seq", con), "way": 0})
    check(int(the("seq", con)) == 2, "one answer from four browsers is one answer", the("seq", con))
    was = the("seq", con)
    do(s, con, "say", way=9)
    post(s, {"do": "say", "m": con, "seq": 0, "way": 0})
    check(the("seq", con) == was, "nothing that was not offered, and nothing from an old page")
    post(two, {"do": "say", "m": con, "seq": was, "way": 0})
    check(the("seq", con) == was and "con-now" not in two.get(f"/con.php?m={con}")[2], "and nobody else can see it, or answer for you")
    s.get("/con.php", {"do": "say", "m": con, "seq": was, "way": best(con)["way"], "cuff": "Father: <b>judge</b>", "verf": verf(s.get(f"/con.php?m={con}")[2])})
    page = s.get(f"/con.php?m={con}")[2]
    check("Father: &lt;b&gt;judge" in page and int(the("seq", con)) == int(was) + 1, "answering keeps what is on the cuff, as it was written")
    do(s, con, "cuff", cuff="x" * 241)
    check(the("cuff", con).startswith("Father"), "and there is no more room on it than there is")
    sql("INSERT INTO v3_perks (userid, perk, value, bought) VALUES (2, 'know:letters', '1', UNIX_TIMESTAMP())")
    do(s, con, "cuff", cuff="Father: <b>judge</b>" + "x" * 300)
    check(len(the("cuff", con)) == 320, "but whoever learned shorthand has half as much again")
    page = talk(s, con)
    lies = best(con)["lies"]
    check(len(lies) == 2 and "That is all for today" in page, "the first day has two lies in it, and an end", lies)
    e = num("SELECT energy FROM users WHERE userid = 2")
    do(s, con, "call")
    check(the("days", con) == "1" and num("SELECT energy FROM users WHERE userid = 2") == e, "they cannot be seen twice in a day")
    do(s, con, "plan", play="wire")
    check(the("play", con) == "", "and it is too soon to say what it will be")

    # the second day, the company
    tomorrow(con)
    do(s, con, "call")
    talk(s, con)
    kept = best(con)["lies"]
    check(all(kept[k] == v for k, v in lies.items()) and len(kept) >= 3, "what was told yesterday is still what was told", kept)
    had, spent = money(), int(the("spent", con))
    do(s, con, "plan", play="order")
    check(the("play", con) == "" and money() == had, "a play that you have only heard of cannot be put on")
    together(srv, f"/con.php?m={con}", {"do": "plan", "m": con, "seq": the("seq", con), "play": "wire"})
    paid = had - money()
    check(the("play", con) == "wire" and paid == int(the("spent", con)) - spent == round(paid) and 1000 < paid < 2000, "a stage ordered from four browsers is paid for once", paid)
    had = money()
    do(s, con, "hire", role="table", npc="osgood")
    do(s, con, "hire", role="inside", npc="osgood")
    do(s, con, "hire", role="table", npc="tansy")
    do(s, con, "hire", role="prompter", npc="tansy")
    check(num(f"SELECT COUNT(*) FROM v4_con_parts WHERE con = {con}") == 1 and money() < had, "one actor, one part, and no part that is not in it")
    do(s, con, "sting")
    check(the("state", con) == "on", "it cannot begin without everybody")

    # somebody else takes one
    sql("DELETE FROM friendslist WHERE fl_ADDER IN (2, 3) AND fl_ADDED IN (2, 3)")
    sql("DELETE FROM blacklist WHERE bl_ADDER IN (2, 3)")
    do(s, con, "ask", role="inside", who=3)
    check(num(f"SELECT COUNT(*) FROM v4_con_parts WHERE con = {con} AND userid = 3") == 0, "a stranger cannot be asked")
    sql("INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 3, '')")
    page = do(s, con, "ask", role="inside", who=3)
    if num(f"SELECT COUNT(*) FROM v4_con_parts WHERE con = {con} AND userid = 3") == 0:
        check("too close" in page, "two players from one address are refused a company", re.findall(r"data-outcome.*?</section>", page, re.S))
        # everybody in a test has one address: from here on the part is put in by hand, as if they had not
        sql(f"INSERT INTO v4_con_parts (con, role, boss, userid, state, at, said) VALUES ({con}, 'inside', 2, 3, 'asked', UNIX_TIMESTAMP(), '')")
    asked = two.get("/con.php")[2]
    check(f"part={con}" in asked, "whoever is asked finds it in the lobby")
    check("I am in" in two.get(f"/con.php?part={con}")[2], "and can hear about it")
    post(two, {"do": "part", "part": con, "say": "play", "way": 0, "look": "f"})
    check(sql(f"SELECT state FROM v4_con_parts WHERE con = {con} AND userid = 3")[0][0] == "asked", "nobody plays a part that they have not said yes to")
    page = post(two, {"do": "part", "part": con, "say": "yes"})
    check(page.count("name='way'") == 3, "yes, and there is a scene of their own")
    page = post(two, {"do": "part", "part": con, "say": "play", "way": 1, "look": "f"})
    p = sql(f"SELECT state, quality, look, LENGTH(said) FROM v4_con_parts WHERE con = {con} AND userid = 3")[0]
    check(p[0] == "done" and int(p[1]) in (92, 62) and p[2] == "f" and int(p[3]) > 10 and "was the errand" in s.get(f"/con.php?m={con}")[2], "they do it, and what they noticed comes back", p)
    post(two, {"do": "part", "part": con, "say": "no"})
    check(sql(f"SELECT state FROM v4_con_parts WHERE con = {con} AND userid = 3")[0][0] == "done", "and cannot be out of it afterwards")
    do(s, con, "hire", role="roper", npc="tansy")

    facts = best(con)["facts"]
    do(s, con, "prep", what="square", who=facts["t"])
    do(s, con, "prep", what="dress")
    prep = num(f"SELECT COUNT(*) FROM v4_con WHERE id = {con} AND prep_day <> ''")
    check(prep == 1 and "One thing is ready today" in s.get(f"/con.php?m={con}")[2], "one thing is made ready in a day")
    for _ in range(2):
        tomorrow(con)
        do(s, con, "call")
        talk(s, con)
    do(s, con, "sting")
    check(the("state", con) == "on", "not on the same day that you have seen them")
    tomorrow(con)
    big = s.get(f"/con.php?m={con}")
    check(len(gzip.compress(big[2].encode("latin-1", "replace"))) < 24000, "the page is not heavy", len(gzip.compress(big[2].encode("latin-1", "replace"))))
    together(srv, f"/con.php?m={con}", {"do": "sting", "m": con, "seq": the("seq", con)})
    check(the("state", con) == "sting" and num("SELECT brave FROM users WHERE userid = 2") == 30, "the afternoon begins once", sql("SELECT brave FROM users WHERE userid = 2"))
    had, theirs = money(), money(3)
    for _ in range(12):
        b = best(con)
        if b["k"] in ("after", ""):
            break
        way = {"close": 2 if facts["h"] in ("debt", "con") else 0, "double": 1}.get(b["k"], b["way"])
        sql(f"UPDATE v4_con SET doubt = 5 WHERE id = {con}")
        do(s, con, "play", way=way)
    if best(con)["k"] == "after":
        sql(f"UPDATE v4_con SET doubt = 5 WHERE id = {con}")
        together(srv, f"/con.php?m={con}", {"do": "play", "m": con, "seq": the("seq", con), "way": 0})
        take = num(f"SELECT take FROM v4_con WHERE id = {con}")
        share = num(f"SELECT paid FROM v4_con_parts WHERE con = {con} AND userid = 3")
        spent = had - money() + take
        check(the("state", con) == "done" and the("end", con) in ("never", "clean") and take > 0 and 0 <= spent < take, "it comes off, from four browsers, once", (the("end", con), take, spent))
        check(share > 0 and money(3) == theirs + share and share < take / 4, "and whoever took a part has their end of it", (share, take))
        check(num("SELECT jobs FROM v4_con_me WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM v4_con_known WHERE userid = 2") == 1, "it is remembered, once")
        told = sql("SELECT userid, text FROM v4_wire WHERE text LIKE '%gone home early%'")
        check(len(told) == 1 and told[0][0] == "0", "the city hears of it, and not who did it", told)
    else:
        check(the("end", con) == "cold", "they thought better of it, which happens", the("end", con))

    # contradicting yourself
    reset()
    con, _ = begin(s)
    talk(s, con)
    for _ in range(8):
        if the("state", con) != "on":
            break
        sql(f"UPDATE v4_con SET last_day = DATE(NOW() - INTERVAL 1 DAY) WHERE id = {con}")
        sql("UPDATE users SET energy = 100 WHERE userid = 2")
        do(s, con, "call")
        talk(s, con, bad=True)
    check(the("state", con) == "done" and the("end", con) == "blown" and num("SELECT hospital FROM users WHERE userid = 2") == 0, "somebody who tells it differently every time is seen through", (the("state", con), the("doubt", con)))
    mark = the("mark", con)
    check("on account of you" in s.get("/con.php")[2], "and they leave town on account of it")
    sql(f"UPDATE v4_con_known SET back_at = 1 WHERE userid = 2 AND mark = '{mark}'")
    page = s.get("/con.php")[2]
    check(mark not in re.sub(r"<svg.*?</svg>", "", page) and "on account of you" not in page, "they come back, and the page does not say who it is")
    con, _ = begin(s, nth=len(re.findall(r"con\.php\?new=(\w+)", page)) - 1)
    check(the("hat", con) == "1" and the("mark", con) == mark, "in another hat")
    talk(s, con)
    tomorrow(con)
    do(s, con, "call")
    other = "gant" if mark != "gant" else "quince"
    before = num(f"SELECT doubt FROM v4_con WHERE id = {con}")
    do(s, con, "unhat", guess=other)
    check(num(f"SELECT doubt FROM v4_con WHERE id = {con}") == before + 30, "telling somebody that they are somebody else does not go down well")
    had = money()
    do(s, con, "unhat", guess=mark)
    check(the("end", con) == "known" and money() > had, "but it does when it is so", the("end", con))

    # whoever is sent
    reset()
    con, _ = begin(s)
    sql(f"UPDATE v4_con SET state = 'visit', end = 'sent', take = 10000 WHERE id = {con}")
    sql(f"""UPDATE v4_con SET data = '{{"after":{{"said":"","text":"x","tone":"bad","take":10000,"exp":0,"shares":0}},"heavy":"A man on the stairs.","now":null,"facts":{{"v":"wits","g":"more","f":"poor","t":"lawyer","h":"sold"}}}}' WHERE id = {con}""")
    page = s.get(f"/con.php?m={con}")[2]
    check(page.count("name='how'") == 3 and "in 100" in page, "somebody on the stairs, and the odds of it", re.findall(r"con-stairs.*?</section>", page, re.S)[:1])
    had = money()
    together(srv, f"/con.php?m={con}", {"do": "stairs", "m": con, "seq": the("seq", con), "how": "pay"})
    check(money() == had - 4000 and the("state", con) == "done", "paid off once, for what was said", had - money())

    con, _ = begin(s, nth=1)
    after = json.dumps({"after": {"said": "", "text": "x", "tone": "bad", "take": 10000, "exp": 0, "shares": 0}, "heavy": "A man on the stairs."})
    sql(f"UPDATE v4_con SET state = 'visit', end = 'sent', take = 10000, data = '{after}' WHERE id = {con}")
    sql("UPDATE users SET money = 1000, bankmoney = 2999 WHERE userid = 2")
    page = do(s, con, "stairs", how="pay")
    check(the("state", con) == "visit" and money() == 1000 and "You have not got that" in page, "nobody on the stairs is paid off with less than was said", (the("state", con), money()))
    sql("UPDATE users SET bankmoney = 3000 WHERE userid = 2")
    do(s, con, "stairs", how="pay")
    check(the("state", con) == "done" and money() == 0 and num("SELECT bankmoney FROM users WHERE userid = 2") == 0, "but the bank will do")

    # left standing in the middle of it
    for k, end, got in (("close", "cold", 0), ("after", "never", 5000)):
        reset()
        con, _ = begin(s)
        data = {"facts": best(con)["facts"], "i": 1, "now": {"k": k, "s": k, "text": "Well.", "ways": [["Go down with them.", "kind" if k == "after" else "ask"]]},
                "s": {"pull": 90, "mult": 100, "crew": {}, "beats": ["close", "after"], "at": int(time.time()) - 6 * 3600 - 60, "got": got}}
        sql(f"UPDATE v4_con SET state = 'sting', play = 'wire', trust = 90, doubt = 5, data = '{json.dumps(data)}' WHERE id = {con}")
        had = money()
        s.get("/con.php")
        s.get("/con.php")
        check(the("state", con) == "done" and the("end", con) == end and money() == had + got, "money that has been handed over is not taken back for being slow to say goodbye" if got else "they do not wait for ever for somebody to ask for it", (the("end", con), money() - had))

    # a part in something that goes on and on
    reset()
    con, _ = begin(s)
    sql(f"UPDATE v4_con SET play = 'wire' WHERE id = {con}")
    sql(f"INSERT INTO v4_con (userid, mark, persona, met, last_day, days, play, data) SELECT 4, mark, persona, met, last_day, days, play, data FROM v4_con WHERE id = {con}")
    other = num("SELECT MAX(id) FROM v4_con")

    def yes(first, at=0, day=0, state="on"):
        """whether player 3 can say yes to player 4, being in something of player 2's"""
        sql(f"UPDATE v4_con SET state = '{state}', last_day = DATE(NOW() - INTERVAL {day} DAY) WHERE id = {con}")
        sql(f"REPLACE INTO v4_con_parts (con, role, boss, userid, state, at, said) VALUES ({con}, 'inside', 2, 3, '{first}', UNIX_TIMESTAMP() - {at} * 86400, ''), ({other}, 'inside', 4, 3, 'asked', UNIX_TIMESTAMP(), '')")
        post(two, {"do": "part", "part": other, "say": "yes"})
        return sql(f"SELECT state FROM v4_con_parts WHERE con = {other}")[0][0] == "in"
    sql(f"INSERT INTO v4_con_parts (con, role, boss, userid, state, at, said) VALUES ({con}, 'inside', 2, 3, 'in', UNIX_TIMESTAMP(), '')")
    check("value='no'" in two.get(f"/con.php?part={con}")[2], "a part that has not been played can be given back")
    check(not yes("in") and not yes("done", 11), "one part at a time")
    post(two, {"do": "part", "part": con, "say": "no"})
    check(sql(f"SELECT state FROM v4_con_parts WHERE con = {con}")[0][0] == "done", "but not one that has")
    yes("in")
    post(two, {"do": "part", "part": con, "say": "no"})
    post(two, {"do": "part", "part": other, "say": "yes"})
    check([x[0] for x in sql("SELECT state FROM v4_con_parts ORDER BY con")] == ["no", "in"], "and then there is time for another", sql("SELECT con, state FROM v4_con_parts"))
    check(yes("done", 13), "nor does one that is done hold anybody for ever")
    check(yes("in", 1, 13) and f"part={con}'" not in two.get("/con.php")[2], "nor one for somebody who has stopped coming, and it is off the page")
    check(yes("done", 1, 3, "sting"), "nor an afternoon that was left in the middle, days ago")

    # those who are not there
    reset()
    con, _ = begin(s, nth=1)
    sql(f"UPDATE v4_con SET last_day = '2026-01-01' WHERE id = {con}")
    had = money()
    s.get("/con.php")
    check(the("end", con) == "gone" and money() == had, "somebody who is kept waiting goes home, and that is all")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    slug = re.findall(r"con\.php\?new=(\w+)", s.get("/con.php")[2])
    if slug:
        n = num("SELECT COUNT(*) FROM v4_con")
        s.get("/con.php", {"do": "begin", "who": slug[0], "as": "captain", "verf": token(s)})
        check(num("SELECT COUNT(*) FROM v4_con") == n, "nobody is charming in a cell")
    reset()

log = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
bad = re.findall(r".*(?:PHP (?:Warning|Notice|Fatal|Deprecated)|LMCodes notice).*", log)
check(not bad, "nothing in the log", bad[:3])
print(f"con: {failed} failed" if failed else "con ok", flush=True)
sys.exit(1 if failed else 0)
