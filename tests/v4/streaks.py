#!/usr/bin/env python3
"""What the city sees of a gang: its roll, its rank, its wars on a scoreboard, and the banner over its door."""
import gzip
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
REDS, BLUES, MINE, BACK = "/gangs.php?action=view&ID=1", "/gangs.php?action=view&ID=2", "/yourgang.php", "/yourgang.php?action=staff"
HANG = "/yourgang.php?action=staff&act2=banner"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int((r[0][0] if r else 0) or 0)


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def php_together(codes):
    """each in a process of its own, all started at the same moment"""
    gate, out = threading.Barrier(len(codes)), []

    def go(c):
        gate.wait()
        out.append(php(c))
    threads = [threading.Thread(target=go, args=(c,)) for c in codes]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def win(winner, loser):
    return f"fight_win($db->row('SELECT * FROM users WHERE userid = ?', [{winner}]), {loser}, 'hospitalise'); echo 'done';"


def text(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


def queries(page):
    m = re.search(r"([0-9]+) queries", page)
    return int(m.group(1)) if m else 99


def token(page, action):
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        a = re.search(r"action='([^']*)'", form)
        t = re.search(r"name='(?:verf|tk)' value='([^']+)'", form)
        if a and t and a.group(1).replace("&amp;", "&") == action.lstrip("/"):
            return t.group(1)
    return ""


def hang(s, scene="docks", light="night", motto="", tok=None):
    return s.get(HANG, {"scene": scene, "light": light, "motto": motto, "verf": token(s.get(BACK)[2], HANG) if tok is None else tok})[2]


def banner(gang=1):
    return sql(f"SELECT banner, motto, motto_by FROM v4_gang WHERE gang = {gang}")[0]


def reset():
    for t in ("gangs", "v4_gang", "v4_wars", "v4_war_hits", "gangwars", "v4_rolls", "v4_roll_hits", "v4_chat", "gangevents", "events", "v4_wire", "v4_gang_left", "v4_gang_letters", "applications", "preports", "v4_talk_reports", "attacklogs", "stafflog"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET gang = 0, daysingang = 0, level = 10, exp = 0, hp = 100, maxhp = 100, hospital = 0, jail = 0, lastip = '127.0.0.1', laston = UNIX_TIMESTAMP(), money = 1000")
    for gid, name, boss in ((1, "Reds", 2), (2, "Blues", 4)):
        sql(f"INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES ({gid}, '{name}', '', '', 100, {boss}, 0, 9, '')")
        sql(f"INSERT INTO v4_gang (gang) VALUES ({gid})")
        sql(f"UPDATE users SET gang = {gid} WHERE userid = {boss}")
    sql("UPDATE users SET gang = 1 WHERE userid = 3")


def turn(gang=1):
    return php(f"echo gang_grade_turn({gang});")


def respect(n, gang=1):
    sql(f"UPDATE gangs SET gangRESPECT = {n} WHERE gangID = {gang}")


def rolls(s):
    print("The roll")
    reset()
    page = s.get(REDS)[2]
    check("On a roll" not in page, "a gang that has never been on one says nothing about it")
    sql("INSERT INTO v4_rolls (id, gang, started, last, until, quarters) VALUES (900, 1, 1, 1700000000, 1700010800, 48)")
    page = text(s.get(REDS)[2])
    check("Their longest is 12 , on 14 Nov 2023" in page and "Not just now" in page, "the longest a gang has had is kept, and shown", page[page.find("On a roll"):][:200])
    sql("INSERT INTO v4_rolls (id, gang, started, last, until, quarters) VALUES (901, 1, UNIX_TIMESTAMP() - 60, UNIX_TIMESTAMP() - 30, UNIX_TIMESTAMP() + 9000, 16)")
    page = text(s.get(REDS)[2])
    check(re.search(r"On a roll 4 wins in a row, and 2:\d\d:\d\d before it goes cold", page) and "longest is 12" in page, "the one it is on is there for anybody, with its clock", page[page.find("On a roll"):][:200])
    # two different people beaten at the same instant, by two different people: four becomes six, and five is said once
    sql("UPDATE users SET gang = 0 WHERE userid IN (1, 4)")
    was = num("SELECT gangRESPECT FROM gangs WHERE gangID = 1")
    out = php_together([win(2, 1), win(3, 4)])
    check(all(o.endswith("done") for o in out) and num("SELECT quarters FROM v4_rolls WHERE id = 901") == 24, "two wins at the same instant both count", (out, sql("SELECT * FROM v4_rolls")))
    said = [r[0] for r in sql("SELECT text FROM v4_chat WHERE room = 'g1' AND kind = 2")]
    check(len(said) == 1 and said[0].startswith("The roll is at 5, on a win by player"), "gang chat hears of the milestone once, and of nothing else", said)
    check(num("SELECT gangRESPECT FROM gangs WHERE gangID = 1") - was == 2, "and the respect is what it always was: one a win from the fifth on")
    php(win(2, 1))
    check(num("SELECT quarters FROM v4_rolls WHERE id = 901") == 24, "the same person again is worth nothing")
    me = Session(s.base)
    me.login("player2", "playerpass2")
    room = me.get("/chat.php?room=gang")[2]
    line = re.search(r"<li [^>]*class='notice'.*?</li>", room, re.S)
    check(line and "The roll is at 5" in line.group(0) and "<form" not in line.group(0) and "Report" not in line.group(0), "in the chat it is a notice: nobody said it, so there is nobody to report", line and line.group(0))
    check("On a roll" in me.get(MINE)[2], "the gang's own page has it as well")
    sql("UPDATE v4_rolls SET until = 5 WHERE id = 901")
    check("Not just now" in s.get(REDS)[2], "when the clock runs out it is over, with nothing having to run")


def ranks(s):
    print("Ranks")
    reset()
    check([int(php(f"echo gang_grade({r}, {w}, {h});")) for r, w, h in ((0, 0, 0), (149, 0, 0), (150, 0, 0), (300, 0, 0), (600, 0, 0), (1200, 0, 0), (1200, 1, 0), (2500, 3, 0), (5000, 4, 0), (5000, 5, 0))] == [1, 1, 2, 3, 4, 4, 5, 6, 6, 7], "each name asks for its respect, and the last three for wars won too")
    respect(310)
    check(turn() == "3" and num("SELECT COUNT(*) FROM gangevents") == 0 and num("SELECT COUNT(*) FROM v4_chat") == 0, "the first time it is only written down")
    respect(240)
    check(turn() == "3", "a fifth of the way down it still has the name")
    respect(239)
    check(turn() == "2" and num("SELECT grade_best FROM v4_gang WHERE gang = 1") == 3 and num("SELECT COUNT(*) FROM gangevents") == 1, "further down it does not, but what it was is not forgotten")
    page = text(s.get(REDS)[2])
    check("Outfit" in page and "They have been called Mob" in page, "and its page says so", page[page.find("Reds"):][:300])
    respect(299)
    check(turn() == "2", "having been there before is no help on the way up")
    respect(600)
    out = php_together(["echo gang_grade_turn(1);"] * 5)
    check(out == ["4"] * 5 and num("SELECT COUNT(*) FROM v4_chat WHERE kind = 2") == 1 and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%Combine%'") == 1, "five looks at the same instant raise it once, and the city hears once", (out, sql("SELECT * FROM v4_wire")))
    respect(100)
    turn()
    respect(700)
    turn()
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%Combine%'") == 1, "getting back a name it had is not news to the city")
    respect(1200)
    check(turn() == "4", "respect alone does not make a Cartel")
    sql("INSERT INTO v4_wars (id, a, b, a_name, b_name, started, state, how, ended) VALUES (40, 2, 1, 'Blues', 'Reds', 1, 'b', 'time', 2)")
    page = s.get(REDS)[2]
    check(one("SELECT grade FROM v4_gang WHERE gang = 1") == "5" and "Cartel" in page and "crest-5" in page, "a war won does, as soon as anybody looks, and the crest shows it")
    check("crest-5" in s.get("/viewuser.php?u=2")[2] and "Cartel, 2 members" in s.get("/viewuser.php?u=2")[2], "the crest on a member's profile is the same one")
    check("Cartel" in s.get("/gangcentral.php")[2], "and so is the list of gangs")
    respect(1)
    # a fight in a war moves respect, and the names follow without anybody opening a page
    reset()
    respect(149)
    respect(120, 2)
    sql("UPDATE v4_gang SET grade = 1, grade_best = 1 WHERE gang = 1")
    sql("UPDATE v4_gang SET grade = 2, grade_best = 2 WHERE gang = 2")
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (50, 1, 2, UNIX_TIMESTAMP())")
    sql("INSERT INTO v4_wars (id, a, b, a_name, b_name, started, ends) VALUES (50, 1, 2, 'Reds', 'Blues', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 9000)")
    out = php(win(2, 4))
    check([r[0] for r in sql("SELECT grade FROM v4_gang ORDER BY gang")] == ["2", "1"], "a win in a war can raise one gang and lower the other", (out, sql("SELECT gangID, gangRESPECT FROM gangs")))


def wars(s):
    print("The scoreboard")
    reset()
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (60, 1, 2, UNIX_TIMESTAMP() - 5000)")
    sql("INSERT INTO v4_wars (id, a, b, a_name, b_name, started, ends, stake, met, a_score, b_score) VALUES (60, 1, 2, 'Reds', 'Blues', UNIX_TIMESTAMP() - 5000, UNIX_TIMESTAMP() + 2 * 86400 + 7000, 5000, 1, 7, 4)")
    sql("INSERT INTO surrenders (surWAR, surWHO, surTO, surMSG) VALUES (60, 2, 1, 'Quietly please')")
    for w, l, side, pts in ((2, 4, "a", 4), (3, 4, "a", 3), (4, 2, "b", 4)):
        sql(f"INSERT INTO v4_war_hits (war, at, side, winner, loser, city, points) VALUES (60, UNIX_TIMESTAMP() - 100, '{side}', {w}, {l}, 1, {pts})")
    red, blue = s.get(REDS)[2], s.get(BLUES)[2]
    a, b = text(red), text(blue)
    check("Reds lead by 3" in a and "Reds lead by 3" in b and "2 days 1 hour left" in a, "both gangs' pages say who is ahead, and how long is left", a[a.find("At war"):][:300])
    check("aria-label='7 points to 4'" in red and "aria-label='4 points to 7'" in blue, "each with its own side first")
    check("$10,000 goes to whoever wins" in a and "They declared it" in a and "It was declared on them" in b, "what is staked, and who started it")
    card = text(re.search(r"<article class='war-card'.*?</article>", red, re.S).group(0))
    check(card.find("player1") > -1 and card.find("player1") < card.find("player2") < card.find("player3") and "4 points, 1 win" in card, "the best on each side, best first", card)
    check("Quietly" not in red + blue and "surrender" not in card.lower(), "an offer to surrender is between the two of them")
    sql("UPDATE v4_wars SET ends = UNIX_TIMESTAMP() - 5 WHERE id = 60")
    red = s.get(REDS)[2]
    b = text(s.get(BLUES)[2])
    a = text(red)
    check("war-card" not in red and re.search(r"Wars they have fought Won Blues .{5,40} 7 to 4", a) and re.search(r"Lost Reds .{5,40} 4 to 7", b), "a war whose time is up is settled by the first look, and goes in the book on both sides", a[a.find("Wars they"):][:200])


def banners(s, base):
    print("The banner")
    reset()
    boss, other, blue = Session(base), Session(base), Session(base)
    boss.login("player1", "playerpass1")
    other.login("player2", "playerpass2")
    blue.login("player3", "playerpass3")
    page = boss.get(MINE)[2]
    check("class='ban'" in page and "class='ban'" in s.get(REDS)[2] and "ban-motto" not in page, "a gang that has picked nothing has one anyway")
    out = hang(boss, "bridge", "ember", "We <b>own</b> the bridge")
    page = s.get(REDS)[2]
    check(banner() == ["bridge-ember", "We <b>own</b> the bridge", "2"] and "We &lt;b&gt;own&lt;/b&gt; the bridge" in page and "<b>own" not in page and "--s1:#A8482A" in page, "the president hangs one up, and the words are only ever words", (banner(), text(out)[:200]))
    form = boss.get(BACK)[2]
    check(re.search(r"value='bridge' checked", form) and re.search(r"value='ember'[^>]* checked", form) and form.count("name='scene'") == 6 and form.count("name='light'") == 6, "the form shows what is up now")
    was = banner()
    hang(boss, "castle", "ember", "x")
    hang(boss, "docks", "pink", "x")
    hang(boss, "docks", "night", "x" * 61)
    hang(boss, "docks", "night", "x", tok="nonsense")
    boss.get(HANG + "&scene=docks&light=night&motto=x")
    check(banner() == was, "a picture there is not, a light there is not, too many words, a bad token and a bare link change nothing", banner())
    check(token(other.get(BACK)[2], HANG) == "", "a member is not shown the form")
    hang(other, "docks", "night", "Mine now", tok=token(boss.get(BACK)[2], HANG))
    check(banner() == was, "and cannot send it")
    t = token(blue.get(REDS)[2], "/gangs.php?action=motto&ID=1")
    check(t != "" and token(boss.get(REDS)[2], "/gangs.php?action=motto&ID=1") == "", "anybody but the gang can report the words")
    said = [text(blue.get("/gangs.php?action=motto&ID=1", {"tk": t})[2]) for _ in (1, 2)]
    check("Staff will read the motto" in said[0] and num("SELECT COUNT(*) FROM preports") == 1 and "own" in one("SELECT prTEXT FROM preports"), "a report goes to staff, once", said[1][:200])
    page = blue.get(REDS)[2]
    blue.get("/gangs.php?action=unmotto&ID=1", {"tk": token(page, "/gangs.php?action=motto&ID=1")})
    check("action=unmotto" not in page and banner() == was, "a player cannot take it down")
    s.get("/gangs.php?action=unmotto&ID=1", {"tk": token(s.get(REDS)[2], "/gangs.php?action=unmotto&ID=1")})
    check(banner() == ["bridge-ember", "", "0"] and num("SELECT COUNT(*) FROM events WHERE evUSER = 2") == 1 and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%motto%own%'") == 1, "staff can: the picture stays, the writer is told, and it is in the staff log", (banner(), sql("SELECT * FROM stafflog")))
    # a new president who keeps the words does not take the blame for them
    hang(boss, "roofs", "fog", "Old words")
    sql("UPDATE gangs SET gangPRESIDENT = 3 WHERE gangID = 1")
    hang(other, "rails", "snow", "Old words")
    check(banner() == ["rails-snow", "Old words", "2"], "whoever wrote the words answers for them", banner())
    hang(other, "rails", "snow", "New words")
    check(banner()[2] == "3", "until somebody writes others", banner())
    return boss, blue, other


def costs(boss, blue, other):
    print("What it costs")
    sql("UPDATE gangs SET gangPRESIDENT = 2 WHERE gangID = 1")
    sql("INSERT INTO gangwars (warID, warDECLARER, warDECLARED, warTIME) VALUES (70, 1, 2, UNIX_TIMESTAMP())")
    sql("INSERT INTO v4_wars (id, a, b, a_name, b_name, started, ends) VALUES (70, 1, 2, 'Reds', 'Blues', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 90000)")
    for w, l, side in ((2, 4, "a"), (3, 4, "a"), (4, 2, "b")):
        sql(f"INSERT INTO v4_war_hits (war, at, side, winner, loser, city, points) VALUES (70, UNIX_TIMESTAMP(), '{side}', {w}, {l}, 1, 3)")
    sql("INSERT INTO v4_rolls (gang, started, last, until, quarters) VALUES (1, 1, 2, UNIX_TIMESTAMP() + 9000, 40)")
    sql("UPDATE v4_gang SET open = 1")
    sql("UPDATE users SET gang = 0 WHERE userid = 3")
    sql("UPDATE users SET new_events = 0, new_mail = 0")               # the bell's own two questions are not this page's
    for who, sess in (("a member", boss), ("the enemy", blue), ("somebody with no gang", other)):
        for p in (REDS, MINE, BACK, "/gangcentral.php") if who == "a member" else (REDS, BLUES):
            sess.get(p)                                              # the first look may write a rank down
            code, _, page = sess.get(p)
            size = len(gzip.compress(page.encode("latin-1", "replace"), 9))
            check(code == 200 and queries(page) <= 24 and size <= 24000 and not re.search(r"(Warning|Notice|Fatal error|Deprecated):", page), f"{who}, {p}: {queries(page)} queries, {size} bytes")


if __name__ == "__main__":
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(int(os.environ.get("MCC_TEST_PORT", 18231))) as srv:
        staff = Session(srv.base)
        staff.login("admin", "adminpass1")
        staff.get("/index.php")
        rolls(staff)
        ranks(staff)
        wars(staff)
        hands = banners(staff, srv.base)
        costs(*hands)
    print(f"\n{failed} failed" if failed else "\nall good")
    sys.exit(1 if failed else 0)
