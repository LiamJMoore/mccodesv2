#!/usr/bin/env python3
"""The street map: taking a block, running it, holding it and what it pays, through the real pages.  python3 tests/v4/rackets.py  (needs a fresh game from tools/dev/setup.php)"""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def user(cols, uid=2):
    return [float(x) for x in sql(f"SELECT {cols} FROM users u JOIN userstats s USING (userid) WHERE userid = {uid}")[0]]


def token(sess, path):
    m = re.search(r"name='verf' value='([^']+)'", sess.get(path)[2])
    return m.group(1) if m else ""


logins = {}


def together(srv, path, post, n=6, who="player1"):
    """n logins of one player, each holding a good token, all sending at the same moment"""
    if who not in logins:
        logins[who] = [Session(srv.base) for _ in range(6)]
        [x.login(who, who.replace("player", "playerpass")) for x in logins[who]]
    first = path + (f"?block={post['block']}" if "block" in post else "")
    ready = [(x, token(x, first)) for x in logins[who][:n]]
    gate, out = threading.Barrier(n), []

    def go(x, t):
        gate.wait()
        out.append(x.get(path, dict(post, verf=t) if post else None)[2])
    ts = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def title(body):
    m = re.search(r"data-outcome='(\w+)'.*?<h4>(.*?)</h4>", body, re.S)
    return m.group(2) if m else ""


def do(s, block, **post):
    return s.form("/turf.php", dict(post, block=str(block)), token_from=f"/turf.php?block={block}")[0][2]


def row(cols, block):
    r = sql(f"SELECT {cols} FROM v4_blocks WHERE id = {block}")[0]
    return [int(x) if re.fullmatch(r"-?\d+", x or "") else x for x in r]


def own(block, uid=2, **cols):
    """hand a block over, quiet and with nothing due"""
    sql("UPDATE v4_leans SET live = NULL, state = 'dropped' WHERE live = 1 AND block = %d" % block)
    base = dict(userid=uid, since="UNIX_TIMESTAMP()", at="UNIX_TIMESTAMP()", racket="''", rate=1, good=6000, eyes=1000, till=0, filled=0, orders="'men'", beat_until=0, shut_until=0, stock_until=0, walked=0, treated=0,
                safe_until=0, raid_at=0, raid_told=0, mob_at="UNIX_TIMESTAMP()+900000", inc="''", inc_at="UNIX_TIMESTAMP()+900000", tended="UNIX_TIMESTAMP()", taken=0, next_at="UNIX_TIMESTAMP()+90000")
    base.update(cols)
    sql("UPDATE v4_blocks SET " + ", ".join(f"{k} = {v}" for k, v in base.items()) + f" WHERE id = {block}")


def tick(block):
    sql(f"UPDATE v4_blocks SET next_at = 1 WHERE id = {block}")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_rackets_due'")


def bars(uid="2, 3, 4", money=100000):
    sql(f"UPDATE users SET energy = 100, maxenergy = 100, brave = 40, maxbrave = 40, money = {money}, jail = 0, hospital = 0, location = 1 WHERE userid IN ({uid})")


WEAK = {"men": "whisper", "terms": "muscle", "quiet": "money"}
STOP = {"men": "muscle", "terms": "money", "quiet": "whisper"}


def taking(srv, s, two):
    print("Taking a block")
    page = s.get("/turf.php")[2]
    blocks = sorted({int(x) for x in re.findall(r"data-block='(\d+)'", page)})
    check(len(blocks) == 10 and all(b // 100 == 1 for b in blocks) and "The precinct" in page and one("SELECT COUNT(*) FROM v4_blocks WHERE city = 1 AND userid = 0") == "10", "a city is ten blocks and a precinct, all of them in somebody's hands", blocks)
    page = s.get("/turf.php")[2]
    q = int(re.search(r"(\d+) queries", page).group(1))
    check(q <= 24, "the map takes 24 queries or fewer", q)
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    check("before level 2" in do(s, blocks[0], do="lean", move="muscle") and one("SELECT COUNT(*) FROM v4_leans") == "0", "level 1 is refused, and nothing is started")
    sql("UPDATE users SET level = 10 WHERE userid IN (2, 3, 4)")
    bars()
    pages = {b: s.get(f"/turf.php?block={b}")[2] for b in blocks}
    loose = [b for b in blocks if "Their grip: loose" in pages[b]]
    check(len(loose) >= 3 and any("home to them" in p for p in pages.values()), "some blocks are loosely held and some are not", len(loose))
    b = loose[0]
    for post in ({"do": "lean", "move": "muscle", "block": str(b)}, {"do": "lean", "move": "muscle", "block": str(b), "verf": "0" * 32}):
        s.get("/turf.php", post)
    s.get(f"/turf.php?do=lean&move=muscle&block={b}")
    check(one("SELECT COUNT(*) FROM v4_leans") == "0" and one("SELECT energy FROM users WHERE userid = 2") == "100", "a post with no token, a made-up one, or a link does nothing")
    for bad in ({"do": "lean", "move": "x' OR 1=1"}, {"do": "lean", "move": ""}, {"do": "teleport"}):
        do(s, b, **bad)
    code = [s.form("/turf.php", {"do": "lean", "move": "muscle", "block": x})[0][0] for x in ("0", "-1", "999999", "1e9", "abc", "113")]
    check(one("SELECT COUNT(*) FROM v4_leans") == "0" and one("SELECT energy FROM users WHERE userid = 2") == "100" and set(code) == {200}, "made-up moves and made-up blocks are refused and cost nothing", code)
    sql(f"UPDATE v4_blocks SET orders = 'terms' WHERE id = {b}")
    body = do(s, b, do="lean", move="muscle")
    lean = (sql("SELECT moves, dmg, state FROM v4_leans WHERE live = 1") or [["0", "0", re.sub("<[^>]+>", " ", body[body.find("data-outcome") - 50:][:900])]])[0]
    check(title(body) == "That hurt them" and lean[0] == "1" and int(lean[1]) >= 25 and one("SELECT energy FROM users WHERE userid = 2") == "85" and float(one("SELECT points FROM v4_heat WHERE userid = 2") or 0) > 0, "a move that gets past them costs energy, brings heat and tells", (title(body), lean))
    do(s, b, do="lean", move="muscle")
    check(one("SELECT moves FROM v4_leans WHERE live = 1") == "1", "the next move has to wait")
    check("One at a time" in s.get(f"/turf.php?block={loose[1]}")[2], "one attempt at a time")
    sql("UPDATE v4_leans SET opens = UNIX_TIMESTAMP() - 5 WHERE live = 1")
    o = row("orders", b)[0]
    out = together(srv, "/turf.php", {"do": "lean", "move": WEAK[o], "block": str(b)})
    won = sum(title(x).endswith("is yours") for x in out)
    check(won == 1 and row("userid", b) == [2] and one("SELECT COUNT(*) FROM v4_leans WHERE state = 'won' AND moves = 2") == "1", "six logins make the last move at once: one move is made, and the block changes hands once", [title(x) for x in out])
    sql(f"UPDATE v4_blocks SET orders = 'men' WHERE id = {loose[1]}")
    bars("2", 0)
    sql("UPDATE users SET energy = 0 WHERE userid = 2")
    do(s, loose[1], do="lean", move="muscle")
    check(one("SELECT COUNT(*) FROM v4_leans WHERE live = 1") == "0", "a move you cannot pay for starts nothing")
    for i in range(3):
        bars("2")
        sql(f"UPDATE v4_blocks SET orders = 'men' WHERE id = {loose[1]}")
        sql("UPDATE v4_leans SET opens = UNIX_TIMESTAMP() - 5, dmg = LEAST(dmg, 5) WHERE live = 1")      # three lucky throws in a row would win it
        body = do(s, loose[1], do="lean", move="muscle")
        if title(body) in ("They held", ) or title(body).endswith("is yours"):
            break
    check(title(body) == "They held" and "Let it cool" in do(s, loose[1], do="lean", move="muscle"), "three moves they were ready for: they hold, and they are expecting you for a while", title(body))
    return b, loose


def running(srv, s, two, b):
    print("Running it")
    bars()
    own(b)
    page = s.get(f"/turf.php?block={b}")[2]
    check("What will you run here?" in page and page.count("Set up</button>") == 8, "eight rackets to choose from")
    check(title(do(two, b, do="setup", racket="bar")) == "Not now" and title(do(two, b, do="leave")) == "Not now" and row("userid, racket", b) == [2, ""], "somebody else cannot run your block or give it up")
    do(s, b, do="setup", racket="casino")
    check(row("racket", b) == [""], "a made-up racket is refused")
    out = together(srv, "/turf.php", {"do": "setup", "racket": "protection", "block": str(b)})
    cost = 100000 - int(one("SELECT money FROM users WHERE userid = 2"))
    check(row("racket", b) == ["protection"] and 0 < cost < 5000 and sum(title(x) == "Open for business" for x in out) == 1, "set up once, paid for once", cost)
    do(s, b, do="rate", rate="7")
    do(s, b, do="orders", orders="none")
    check(row("rate, orders", b) == [1, "men"], "made-up rates and orders are refused")
    do(s, b, do="rate", rate="3")
    do(s, b, do="orders", orders="quiet")
    check(row("rate, orders", b) == [3, "quiet"], "the rate and the orders are yours to set")
    own(b, racket="'protection'", at="UNIX_TIMESTAMP() - 5 * 3600 - 60")
    s.get("/turf.php")
    till, filled = row("till, filled", b)
    check(filled == 5 and till > 0, "five hours put five hours in the till", (till, filled))
    s.get("/turf.php")
    check(row("till", b) == [till], "looking again adds nothing")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    out = together(srv, "/turf.php", {"do": "collect", "block": str(b)})
    check(one("SELECT money FROM users WHERE userid = 2") == str(till // 100) and row("till, filled, taken", b) == [0, 0, till // 100] and sum(title(x) == "Collected" for x in out) == 1, "six collections at once pay the till once", (till, one("SELECT money FROM users WHERE userid = 2")))
    own(b, racket="'protection'", at="UNIX_TIMESTAMP() - 400 * 3600")
    s.get("/turf.php")
    full = row("till, filled", b)
    check(full[0] < till * 12, "a till left alone fills and stops", full)
    own(b, racket="'protection'", till=100000, filled=5)
    sql("UPDATE users SET money = 0, location = 2 WHERE userid = 2")
    body = do(s, b, do="collect")
    check(one("SELECT money FROM users WHERE userid = 2") == "800" and "kept $200" in body, "from another city whoever brings it keeps a fifth")
    own(b, racket="'protection'", till=100000, filled=5)
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    s.form("/turf.php", {"do": "collect", "all": f"{b},{b},{b},0,999"}, token_from="/turf.php")
    check(one("SELECT money FROM users WHERE userid = 2") in ("800", "0"), "naming a block three times pays it once", one("SELECT money FROM users WHERE userid = 2"))

    # looking after it
    bars()
    own(b, racket="'bar'", till=5000, filled=1)
    out = together(srv, "/turf.php", {"do": "walk", "block": str(b)})
    check(row("good", b) == [6600] and one("SELECT energy FROM users WHERE userid = 2") == "88", "six walks at once are one walk", row("good", b))
    out = together(srv, "/turf.php", {"do": "treat", "block": str(b)})
    check(row("good", b) == [7600] and sum(title(x) == "They will remember that" for x in out) == 1, "and one kindness")
    out = together(srv, "/turf.php", {"do": "beat", "block": str(b)})
    check(sum(title(x) == "An understanding" for x in out) == 1 and row("beat_until > UNIX_TIMESTAMP() + 2 * 86400", b) == [1], "the constable is paid once")
    sql("DELETE FROM v4_barrels WHERE userid = 2")
    check("nothing bottled" in do(s, b, do="stock"), "a bar cannot be stocked from an empty cellar")
    sql("INSERT INTO v4_barrels (userid, state, grain, cask, proof, laid, peak, top, cost, grade) SELECT 2, 'bottled', 'corn', 'oak', 'full', 1, 2, 3, 4, 70")
    out = together(srv, "/turf.php", {"do": "stock", "block": str(b)})
    check(one("SELECT GROUP_CONCAT(state) FROM v4_barrels WHERE userid = 2") == "sold" and row("stock_until > UNIX_TIMESTAMP()", b) == [1] and sum(title(x) == "Your own label" for x in out) == 1, "one barrel goes up from the cellar once", (row("stock_until", b), re.sub("<[^>]+>", " ", out[0])[-600:]))

    # somebody wants a word
    own(b, racket="'bar'", till=5000, filled=1, inc="'piano'", inc_seq=5)
    page = s.get(f"/turf.php?block={b}")[2]
    check("It will not go through the door" in page and page.count("name='way'") == 3, "somebody wants a word, and there are three ways to answer")
    do(s, b, do="answer", seq="4", way="0")
    do(s, b, do="answer", seq="5", way="9")
    check(row("inc", b) == ["piano"], "an old page or a made-up answer changes nothing")
    bars()
    out = together(srv, "/turf.php", {"do": "answer", "seq": "5", "way": "1", "block": str(b)})
    spent = 100000 - int(one("SELECT money FROM users WHERE userid = 2"))
    check(row("inc", b) == [""] and sum(title(x) == "It will not go through the door" for x in out) == 1 and spent > 0, "it is answered once", spent)

    # somebody from the outfit on the corner
    sql("DELETE FROM v4_outfit WHERE userid IN (2, 3)")
    sql("INSERT INTO v4_outfit (id, userid, hired_from, face, name, trade, strength, flaw, level, loyalty, hired, paid_until) VALUES (901, 2, 'a', 500000123, 'Dutch <i>', 'bruiser', 'steady', 'loud', 4, 70, 1, UNIX_TIMESTAMP() + 90000), (902, 3, 'b', 500000124, 'Other', 'bruiser', 'steady', 'loud', 4, 70, 1, UNIX_TIMESTAMP() + 90000)")
    before = int(re.search(r"Your grip</span><b>(\d+)", s.get(f"/turf.php?block={b}")[2]).group(1))
    do(s, b, do="post", who="902")
    check(one("SELECT GROUP_CONCAT(posted) FROM v4_outfit WHERE id IN (901, 902)") == "0,0", "somebody else's crew cannot be posted")
    do(s, b, do="post", who="901")
    page = s.get(f"/turf.php?block={b}")[2]
    check(one("SELECT posted FROM v4_outfit WHERE id = 901") == str(b) and "Dutch &lt;i&gt;" in page and "Dutch <i>" not in page and int(re.search(r"Your grip</span><b>(\d+)", page).group(1)) > before and "On a corner" in s.get("/outfit.php")[2], "one of yours on the corner makes the block harder to take, and the outfit page says where they are")
    do(s, b, do="unpost")
    check(one("SELECT posted FROM v4_outfit WHERE id = 901") == "0", "and they come back")


def law(srv, s, b):
    print("The law")
    own(b, racket="'bar'", till=50000, filled=4, eyes=6000, raid_at="UNIX_TIMESTAMP() + 7200", raid_told=1)
    check("Pull the blinds down" in s.get(f"/turf.php?block={b}")[2], "a raid the street has warned you of is on the page")
    do(s, b, do="blinds")
    sql(f"UPDATE v4_blocks SET raid_at = UNIX_TIMESTAMP() - 10 WHERE id = {b}")
    tick(b)
    s.get("/index.php")
    check(row("till, raid_at", b) == [50000, 0], "with the blinds down they find nothing", row("till, raid_at", b))
    own(b, racket="'bar'", till=50000, filled=4, eyes=6000, raid_at="UNIX_TIMESTAMP() - 10", raid_told=1, at="UNIX_TIMESTAMP() - 3600")
    tick(b)
    together(srv, "/index.php", {}, 6)
    r = row("till, raid_at, shut_until > UNIX_TIMESTAMP(), eyes < 4000", b)
    check(r[0] < 20000 and r[1:] == [0, 1, 1] and one(f"SELECT COUNT(*) FROM v4_block_news WHERE block = {b} AND text LIKE 'They raided%'") == "1", "with them up they take the till, once, and go away less interested", r)


def holding(srv, s, two, b, loose):
    print("Holding it")
    sql("DELETE FROM v4_block_news")
    own(b, racket="'bar'", good=9000, mob_at="UNIX_TIMESTAMP() - 5")
    tick(b)
    s.get("/index.php")
    lean = sql(f"SELECT by_user, moves, opens - UNIX_TIMESTAMP() > 7 * 3600 FROM v4_leans WHERE block = {b} AND live = 1")
    check(lean == [["0", "0", "1"]] and row("userid", b) == [2] and one(f"SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%back%block={b}%'") != "0", "a mob says it is coming, hours before its first move", lean)
    sql(f"UPDATE v4_leans SET opens = UNIX_TIMESTAMP() - 5 * 86400 WHERE block = {b} AND live = 1")
    sql(f"UPDATE v4_blocks SET at = UNIX_TIMESTAMP() WHERE id = {b}")
    tick(b)
    together(srv, "/index.php", {}, 6)
    lean = sql(f"SELECT moves, opens > UNIX_TIMESTAMP() + 7 * 3600 FROM v4_leans WHERE block = {b} AND live = 1")
    check(lean == [["1", "1"]] and row("userid", b) == [2], "days late and asked for by six pages, it still makes one move and waits again", lean)
    bars()
    was = int(one(f"SELECT dmg FROM v4_leans WHERE block = {b} AND live = 1"))
    out = together(srv, "/turf.php", {"do": "stand", "block": str(b)})
    now = int(one(f"SELECT dmg FROM v4_leans WHERE block = {b} AND live = 1"))
    check(now == max(0, was - 8) and one("SELECT energy FROM users WHERE userid = 2") == "90", "standing on the corner counts once between moves", (was, now, one("SELECT energy FROM users WHERE userid = 2"), [title(x) for x in out]))
    sql(f"UPDATE v4_leans SET moves = 2, dmg = 0, opens = UNIX_TIMESTAMP() - 5 WHERE block = {b} AND live = 1")
    tick(b)
    s.get("/index.php")
    check(row("userid", b) == [2] and one(f"SELECT state FROM v4_leans WHERE block = {b} ORDER BY id DESC LIMIT 1") == "lost" and "held" in one("SELECT text FROM v4_block_news ORDER BY id DESC LIMIT 1"), "a grip like that holds with nobody awake")
    own(b, racket="'bar'", good=0, till=30000, filled=2)
    sql(f"INSERT INTO v4_leans (block, by_user, by_name, against, moves, dmg, opens, log, started) VALUES ({b}, 0, 'Them', 2, 1, 95, 1, '[]', 1)")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    tick(b)
    together(srv, "/index.php", {}, 6)
    check(row("userid, racket", b) == [0, ""] and one("SELECT money FROM users WHERE userid = 2") == "300", "a grip that breaks loses the block and nothing else: the till is sent on once", (row("userid", b), one("SELECT money FROM users WHERE userid = 2")))

    # another player
    bars()
    own(b, racket="'cards'", till=40000, filled=2, good=5000)
    page = two.get(f"/turf.php?block={b}")[2]
    check("$400" not in page and "Send word" in page and "player1" in page and "card room" not in page.split("id='block'")[1].split("Best for")[0].lower(), "a rival sees whose it is and not what is in it")
    sql("UPDATE users SET level = 40 WHERE userid = 3")
    check("long way below" in two.get(f"/turf.php?block={b}")[2], "somebody far above you cannot lean on you")
    sql("UPDATE users SET level = 10 WHERE userid = 3")
    out = together(srv, "/turf.php", {"do": "lean", "move": "word", "block": str(b)}, who="player2")
    lean = sql(f"SELECT by_user, moves, opens - UNIX_TIMESTAMP() > 7 * 3600 FROM v4_leans WHERE block = {b} AND live = 1")
    check(lean == [["3", "0", "1"]] and one("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%has sent word%'") == "1", "word is sent once, and the first move is hours away", lean)
    do(two, b, do="lean", move="muscle")
    check(one(f"SELECT moves FROM v4_leans WHERE block = {b} AND live = 1") == "0", "no move before its time")
    three = Session(srv.base)
    three.login("player3", "playerpass3")
    own(loose[2], racket="'cards'")
    check("somebody else to deal with" in do(three, loose[2], do="lean", move="word"), "one rival at a time")
    for _ in range(3):
        bars()
        sql(f"UPDATE v4_leans SET opens = UNIX_TIMESTAMP() - 5 WHERE block = {b} AND live = 1")
        sql(f"UPDATE v4_blocks SET orders = 'terms', good = 1000 WHERE id = {b}")
        body = do(two, b, do="lean", move="muscle")
        if row("userid", b) != [2]:
            break
    money = [int(x[0]) for x in sql("SELECT money FROM users WHERE userid IN (2, 3) ORDER BY userid")]
    check(row("userid, till, racket", b) == [3, 0, ""] and money == [100400, 100000], "a rival who breaks the grip gets the block; what was in the till stays with whoever earned it", (row("userid, till", b), money))
    own(b, racket="'cards'")
    check("had your go" in do(two, b, do="lean", move="word"), "and cannot come back for you the same week")
    own(b, uid=3)
    own(loose[2], uid=2)

    # the gang
    sql("DELETE FROM gangs")
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds', '', 100, 2, 2, 5, '')")
    check("somebody in your gang" in do(three, loose[2], do="mind"), "only your own gang can watch a block")
    sql("UPDATE users SET gang = 1 WHERE userid IN (2, 4)")
    do(three, loose[2], do="mind")
    do(three, loose[2], do="mind")
    page = s.get(f"/turf.php?block={loose[2]}")[2]
    check(one("SELECT COUNT(*) FROM v4_block_minders WHERE userid = 4") == "1" and "Watching it for you" in page and "It belongs to one of your own" not in page, "somebody in it can, once")
    do(three, loose[2], do="lean", move="word")
    check(one(f"SELECT COUNT(*) FROM v4_leans WHERE block = {loose[2]} AND live = 1") == "0", "and cannot lean on it")
    sql("DELETE FROM v3_turf")
    own(loose[2], racket="'cards'", till=10000, filled=5)
    do(s, loose[2], do="collect")
    check(one("SELECT points FROM v3_turf WHERE gang = 1 AND city = 1") == "2", "a till emptied after four hours or more earns the gang influence")

    # Monday
    own(loose[2], racket="'cards'", since="UNIX_TIMESTAMP() - 2 * 86400")
    own(b, uid=2, racket="'cards'")
    sql("DELETE FROM v3_turf")
    sql("DELETE FROM v4_block_pay")
    sql("UPDATE gangs SET gangMONEY = 0")
    sql("UPDATE settings SET conf_value = '2020-W01' WHERE conf_name = 'engine_turf_week'")
    together(srv, "/index.php", {}, 6)
    level = int(one("SELECT GREATEST(1, cityminlevel) FROM cities WHERE cityid = 1"))
    want = 2000 + 200 * level
    check(sql("SELECT gang, blocks, money FROM v4_block_pay") == [["1", "1", str(want)]] and one("SELECT gangMONEY FROM gangs WHERE gangID = 1") == str(want) and one("SELECT COUNT(*) FROM gangevents WHERE gevTEXT LIKE 'The streets paid%'") == "1",
          "on Monday the vault is paid once for a block held a day, and not for one taken an hour ago", sql("SELECT * FROM v4_block_pay"))


if __name__ == "__main__":
    with Server(int(os.environ.get("MCC_TEST_PORT", 18311))) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        two = Session(srv.base)
        two.login("player2", "playerpass2")
        b, loose = taking(srv, s, two)
        running(srv, s, two, b)
        law(srv, s, b)
        holding(srv, s, two, b, loose)
        sql("DELETE FROM gangs")
    print("Everything passed." if not failed else f"{failed} FAILED.")
    sys.exit(1 if failed else 0)
