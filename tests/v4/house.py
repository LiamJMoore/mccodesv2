#!/usr/bin/env python3
"""The Back Room and Inside: the games are fair as printed, every move happens once, and nobody sees what they should not."""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def money(uid=2):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def text(page):
    m = re.search(r"<div class=\"page\">(.*)</main>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(1) if m else page))


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)


def together(jobs):
    """jobs is [(session, path, post)]; tokens are fetched first, then everything is sent at the same moment"""
    ready = [(s, p, dict(post, verf=token(s, p))) for s, p, post in jobs]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p, post):
        gate.wait()
        out[i] = s.get(p, post)
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


JACK, DRAW, DICE, BOOK, IN = "/backroom.php?t=jack", "/backroom.php?t=draw", "/backroom.php?t=dice", "/backroom.php?t=book", "/inside.php?t=wall"


def act(s, path, **post):
    return s.form(path, post, token_from=path)[0][2]


def game(kind, uid=2):
    r = sql(f"SELECT id, step, open, mine, theirs, paid, result, stake, deck FROM v4_backroom_games WHERE userid = {uid} AND game = '{kind}' ORDER BY id DESC LIMIT 1")
    return dict(zip(("id", "step", "open", "mine", "theirs", "paid", "result", "stake", "deck"), r[0])) if r else {"id": 0, "open": "0"}


def deal(s, stake, mine, theirs, deck=""):
    """a hand of blackjack with known cards: deal a real one, then change what lies on the table"""
    for _ in range(40):
        act(s, JACK, do="deal", stake=stake, id=game("jack")["id"])
        if game("jack")["open"] == "1":
            break
    sql(f"UPDATE v4_backroom_games SET mine = '{mine}', theirs = '{theirs}', deck = CONCAT('00000000', RPAD('{deck}', 80, '01')) WHERE userid = 2 AND game = 'jack'")
    return game("jack")


def fresh():
    sql("DELETE FROM v4_backroom_games")
    sql("DELETE FROM v4_backroom_days")
    sql("DELETE FROM v4_backroom_players")
    sql("DELETE FROM v4_backroom_duels")
    sql("UPDATE users SET money = 100000, level = 10, jail = 0, hospital = 0, exp = 0")


def blackjack(s, many):
    fresh()
    s.get(JACK, {"do": "deal", "stake": 500, "id": 0})
    check(money() == 100000 and game("jack")["id"] == 0, "blackjack: no token, no hand")
    s.get(JACK, {"do": "deal", "stake": 500, "id": 0, "verf": "0" * 32})
    check(money() == 100000, "blackjack: a made-up token does nothing")
    for stake in ("0", "-500", "55", "90", "105", "2510", "9999999", "abc", ""):
        act(s, JACK, do="deal", stake=stake, id=0)
    # a stake typed as -500 is read as 500 by in_int, as everywhere in the game: at most that one hand was dealt
    check(num("SELECT COALESCE(SUM(plays), 0) FROM v4_backroom_days") <= 1 and num("SELECT COALESCE(SUM(staked), 0) FROM v4_backroom_days") in (0, 500), "blackjack: stakes that are too small, too big or not in tens are refused")

    fresh()
    together([(x, JACK, {"do": "deal", "stake": 500, "id": 0}) for x in many])
    check(num("SELECT SUM(plays) FROM v4_backroom_days") == 1 and num("SELECT COUNT(*) FROM v4_backroom_games") == 1, "blackjack: five logins dealing at once get one hand",
          sql("SELECT * FROM v4_backroom_days"))

    fresh()
    g = deal(s, 500, "0808", "0712")                                                 # 9 and 9 against 8 and K
    a, b = s.get(JACK)[2], s.get(JACK)[2]
    cards = lambda p: re.findall(r"aria-label='([^']+ of \w+|A card face down)'", p)
    check(cards(a) == cards(b) and cards(a).count("A card face down") == 1 and "King" not in str(cards(a)), "blackjack: loading the page again deals nothing and the dealer's second card is not in it", cards(a))
    check(g["deck"] not in a and "Dealer 8" in text(a), "blackjack: the page shows only what is on the table", text(a)[:300])
    had = money()
    check(tone(act(s, JACK, do="stand", id=g["id"], step=99)) == "info" and game("jack")["open"] == "1", "blackjack: a move for another step is refused")
    check(tone(act(s, JACK, do="stand", id=int(g["id"]) + 1, step=g["step"])) == "info" and game("jack")["open"] == "1", "blackjack: a move for another hand is refused")
    check(tone(act(s, JACK, do="deal", stake=100, id=g["id"])) == "info" and money() == had, "blackjack: no second hand while one is open")
    # 18 each is a push: five logins stand at once, one refund
    out = together([(x, JACK, {"do": "stand", "id": g["id"], "step": g["step"]}) for x in many])
    check(money() == had + 500 and sorted(tone(o[2]) for o in out) == ["info"] * 5 and game("jack")["result"] == "push", "blackjack: a tie pays the stake back, once, and is not called a win", (money() - had, game("jack")))

    g = deal(s, 500, "0908", "0807")                                                 # 19 against 17
    had = money()
    p = act(s, JACK, do="stand", id=g["id"], step=g["step"])
    check(money() == had + 1000 and tone(p) == "win", "blackjack: a win pays even money")
    g = deal(s, 500, "0908", "0809", "05")
    had = money()
    p = act(s, JACK, do="hit", id=g["id"], step=g["step"])
    check(money() == had and tone(p) == "lose" and game("jack")["result"] == "bust" and "A card face down" in p, "blackjack: going over loses, and the dealer's card stays down")
    g = deal(s, 500, "0504", "0809", "08")                                           # 6 and 5, double, draw a 9 for 20 against 19
    had = money()
    p = act(s, JACK, do="double", id=g["id"], step=g["step"])
    check(money() == had - 500 + 2000 and tone(p) == "win", "blackjack: a double puts down a second stake and pays on both", money() - had)
    g = deal(s, 500, "0504", "0809", "0202")
    act(s, JACK, do="hit", id=g["id"], step=g["step"])
    g = game("jack")
    had = money()
    act(s, JACK, do="double", id=g["id"], step=g["step"])
    check(money() == had and game("jack")["open"] == "1", "blackjack: no double after a third card")
    g = game("jack")
    sql("UPDATE users SET jail = 10 WHERE userid = 2")
    check("In jail" in s.get(JACK)[2] and tone(act(s, JACK, do="stand", id=g["id"], step=g["step"])) in ("win", "lose", "info") and game("jack")["open"] == "0", "blackjack: a hand already begun can be finished from jail")
    had = money()
    s.get(JACK, {"do": "deal", "stake": 500, "id": g["id"], "verf": token(s, BOOK)})
    check(money() == had and "You are in jail" in s.get(JACK)[2], "blackjack: but no new one is dealt there")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    d, w = one("SELECT SUM(CAST(returned AS SIGNED) - CAST(staked AS SIGNED)) FROM v4_backroom_days WHERE userid = 2"), money() - 100000
    check(int(d) == w, "the week's sums match the player's pocket to the dollar", (d, w))


def machine(s, many):
    fresh()
    act(s, DRAW, do="deal", stake=1000, id=0)
    g = game("draw")
    page = s.get(DRAW)[2]
    check(money() == 99000 and g["open"] == "1" and page.count("type='checkbox'") == 5 and g["deck"] not in page and g["deck"][10:] not in page, "the machine deals five and says nothing of the next five")
    sql("UPDATE v4_backroom_games SET mine = '1023010203', deck = '10230102033605060708' WHERE userid = 2 AND game = 'draw'")      # J J 2 3 4, then J...
    out = together([(x, DRAW, {"do": "draw", "id": g["id"], "k0": 1, "k1": 1}) for x in many])
    check(money() == 102000 and game("draw")["result"] == "three", "the machine: kept cards stay, the rest are the next off the pack, and five logins draw once", (money(), game("draw")))
    check(sum(tone(o[2]) == "win" for o in out) == 1, "the machine: one of the five is told it won")
    for mine, result, back, how in (("1023010203", "high", 1000, "info"), ("0114040506", "none", 0, "lose"), ("0009101112", "royal", 400000, "jackpot")):
        act(s, DRAW, do="deal", stake=1000, id=game("draw")["id"])
        sql(f"UPDATE v4_backroom_games SET mine = '{mine}' WHERE userid = 2 AND game = 'draw'")
        had = money()
        p = act(s, DRAW, do="draw", id=game("draw")["id"], k0=1, k1=1, k2=1, k3=1, k4=1)
        check(money() == had + back and tone(p) == how and game("draw")["result"] == result, f"the machine: {result} pays {back} on 1000 and is shown as '{how}'", (money() - had, tone(p), game("draw")))
    check(num("SELECT COUNT(*) FROM v4_wire WHERE userid = 2 AND text LIKE '%royal flush%'") == 1, "a royal flush makes the Wire")


def limits(s):
    fresh()
    check("left to lose of $25,000" in text(s.get(BOOK)[2]), "limits: a level 10 player may lose $25,000 a day", text(s.get(BOOK)[2]))
    act(s, BOOK, do="limit", limit=400)
    act(s, DRAW, do="deal", stake=500, id=0)
    check(money() == 100000, "limits: a lower limit is in force at once")
    act(s, DRAW, do="deal", stake=300, id=0)
    act(s, BOOK, do="limit", limit=20000)
    act(s, BOOK, do="limit", limit="")
    sql("UPDATE users SET level = 50 WHERE userid = 2")
    act(s, DRAW, do="draw", id=game("draw")["id"])
    sql("UPDATE v4_backroom_days SET returned = 0")
    act(s, DRAW, do="deal", stake=200, id=game("draw")["id"])
    check(num("SELECT staked FROM v4_backroom_days WHERE userid = 2") == 300, "limits: it cannot be raised the same day, by asking or by a new level")
    sql("UPDATE v4_backroom_players SET day = '2020-01-01'")
    sql("UPDATE v4_backroom_days SET day = '2020-01-01'")
    act(s, DRAW, do="deal", stake=500, id=game("draw")["id"])
    check(num("SELECT staked FROM v4_backroom_days WHERE userid = 2 AND day > '2020-01-01'") == 500, "limits: tomorrow it can")
    fresh()
    g = deal(s, 500, "0504", "0809", "08")       # before the limit: a blackjack on the deal would use it up
    act(s, BOOK, do="limit", limit=700)
    sql("UPDATE v4_backroom_days SET staked = 500, returned = 0")
    act(s, JACK, do="double", id=g["id"], step=g["step"])
    check(game("jack")["open"] == "1" and num("SELECT SUM(staked) FROM v4_backroom_days") == 500, "limits: a double counts against it too")
    act(s, BOOK, do="limit", limit="1e9")
    act(s, BOOK, do="limit", limit="-1")
    check(num("SELECT day_limit FROM v4_backroom_players WHERE userid = 2") == 700, "limits: nonsense is refused")


def dice(s, many, s2, s3):
    fresh()
    duel = lambda: dict(zip(("id", "a", "b", "status", "turn", "step", "claims", "a_dice", "b_dice", "winner", "ended"),
                            sql("SELECT id, a, b, status, turn, step, claims, a_dice, b_dice, winner, ended FROM v4_backroom_duels ORDER BY id DESC LIMIT 1")[0]))
    act(s, DICE, do="offer", stake=1000, who=2)
    act(s, DICE, do="offer", stake=1000, who=99999)
    act(s, DICE, do="offer", stake=99999990, who="")
    check(money() == 100000 and num("SELECT COUNT(*) FROM v4_backroom_duels") == 0, "dice: not against yourself, nobody, or beyond your level")
    together([(x, DICE, {"do": "offer", "stake": 1000, "who": 3}) for x in many])
    check(money() == 99000 and num("SELECT COUNT(*) FROM v4_backroom_duels") == 1, "dice: five offers at once put down one stake")
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%roll dice%'") == 1, "dice: the player asked is told, once")
    act(s3, DICE, do="take", id=duel()["id"])
    act(s3, DICE, do="drop", id=duel()["id"])
    check(duel()["status"] == "offer" and money(4) == 100000, "dice: a player who was not asked can neither take nor close it")
    act(s2, DICE, do="drop", id=duel()["id"])
    check(money() == 100000 and duel()["ended"] == "declined", "dice: turned down, the stake goes back")
    act(s, DICE, do="offer", stake=1000, who="")
    sql("UPDATE v4_backroom_duels SET until = 1 WHERE status = 'offer'")
    act(s2, DICE, do="take", id=duel()["id"])
    check(money() == 100000 and money(3) == 100000 and duel()["ended"] == "expired", "dice: an offer nobody took is paid back")

    act(s, DICE, do="offer", stake=1000, who="")
    d = duel()
    together([(s2, DICE, {"do": "take", "id": d["id"]}), (s3, DICE, {"do": "take", "id": d["id"]}), (s, DICE, {"do": "drop", "id": d["id"]})])
    d = duel()
    total = money(2) + money(3) + money(4)
    check((d["status"] == "live" and total == 298000) or (d["ended"] == "dropped" and total == 300000), "dice: taken by two and withdrawn at the same moment, one of the three happens", (d, total))

    fresh()
    act(s, DICE, do="offer", stake=1000, who="")
    act(s2, DICE, do="take", id=duel()["id"])
    d = duel()
    check(d["status"] == "live" and d["turn"] == "3" and money(3) == 99000 and re.fullmatch(r"[1-6]{5}", d["a_dice"]) is not None, "dice: both stakes are in and the taker claims first", d)
    sql(f"UPDATE v4_backroom_duels SET a_dice = '66666', b_dice = '11111' WHERE id = {d['id']}")
    p1, p2 = s.get(DICE)[2], s2.get(DICE)[2]
    seen = lambda p: re.findall(r"class='dice'>(.*?)</div>", p, re.S)
    check(all(x.count("A hidden die") == 5 for x in (seen(p1)[0], seen(p2)[0])) and "A 1" not in p1 and "66666" not in p2 and "A 6" in p1 and "11111" not in p1 and seen(p2)[1].count("A 1'") == 5,
          "dice: neither side's page holds the other's dice")
    act(s, DICE, do="claim", id=d["id"], step=1, count=3, face=6)
    act(s3, DICE, do="claim", id=d["id"], step=1, count=3, face=6)
    act(s2, DICE, do="call", id=d["id"], step=1)
    for c, f in ((0, 3), (11, 3), (3, 7), (3, 0)):
        act(s2, DICE, do="claim", id=d["id"], step=1, count=c, face=f)
    check(duel()["claims"] == "" and duel()["step"] == "1", "dice: no move out of turn, by a stranger, or that is not a claim", duel())
    act(s2, DICE, do="claim", id=d["id"], step=1, count=3, face=4)
    for c, f in ((3, 4), (3, 3), (2, 6)):
        s.get(DICE, {"do": "claim", "id": d["id"], "step": 2, "count": c, "face": f, "verf": token(s, DICE)})
    check(duel()["claims"] == "b34", "dice: a claim must beat the last", duel())
    act(s, DICE, do="claim", id=d["id"], step=2, count=5, face=6)
    check(duel()["claims"] == "b34a56" and duel()["turn"] == "3", "dice: more dice beats it")
    s2b = [s2]
    for _ in range(3):
        x = Session(s2.base)
        x.login("player2", "playerpass2")
        s2b.append(x)
    out = together([(x, DICE, {"do": "call", "id": d["id"], "step": 3}) for x in s2b])
    check(money(2) == 100960 and money(3) == 99000 and duel()["winner"] == "2", "dice: called on five sixes that were there: the claim wins, paid once, less 2% of the pot", (money(2), money(3), duel()))
    check(sum(tone(o[2]) == "lose" for o in out) == 1 and "A hidden die" not in s.get(DICE)[2], "dice: then both sides' dice are shown")

    act(s, DICE, do="offer", stake=1000, who="")
    act(s2, DICE, do="take", id=duel()["id"])
    had = money(2), money(3)
    sql("UPDATE v4_backroom_duels SET until = 1 WHERE status = 'live'")
    act(s2, DICE, do="claim", id=duel()["id"], step=1, count=1, face=1)
    s.get(DICE)
    check(duel()["ended"] == "clock" and (money(2), money(3)) == (had[0] + 1960, had[1]), "dice: whoever lets the clock run out loses the pot", duel())
    n = {u: int(one(f"SELECT SUM(CAST(returned AS SIGNED) - CAST(staked AS SIGNED)) FROM v4_backroom_days WHERE userid = {u}")) for u in (2, 3)}
    check(n == {2: money(2) - 100000, 3: money(3) - 100000}, "dice: both players' sums match their pockets", n)


def inside(s, many):
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")   # a minute that passes halfway through would shorten the sentence being measured
    sql("DELETE FROM v4_inside")
    sql("UPDATE users SET jail = 0, money = 100000, level = 10, will = maxwill, energy = 1, hp = maxhp WHERE userid = 2")
    row = lambda c: num(f"SELECT {c} FROM v4_inside WHERE userid = 2")
    jail = lambda: num("SELECT jail FROM users WHERE userid = 2")
    p = s.get(IN)[2]
    check("You are out" in p and "Do a shift" not in p, "inside: closed to a free player")
    s.get(IN, {"do": "commissary", "turn": 0, "verf": token(s, BOOK)})
    check(money() == 100000 and row("smokes") == 0, "inside: and nothing can be done from outside")
    sql("UPDATE users SET jail = 60 WHERE userid = 2")
    p = s.get(IN)[2]
    check(row("nerve") == 12 and row("sentences") == 1 and "Do a shift" in p, "inside: an hour's sentence brings twelve nerve", sql("SELECT * FROM v4_inside"))
    s.get(IN)
    check(row("sentences") == 1 and row("nerve") == 12, "inside: loading the page again brings no more")
    s.get(IN, {"do": "work", "turn": row("turn")})
    check(jail() >= 59 and row("nerve") == 12, "inside: no token, no shift")
    was = jail()
    out = together([(x, IN, {"do": "work", "turn": row("turn")}) for x in many])
    check(was - jail() in (3, 4) and row("smokes") == 2 and row("nerve") == 10 and sum(tone(o[2]) == "win" for o in out) == 1, "inside: five shifts at once are one shift", (was, jail(), row("smokes")))
    sql("UPDATE v4_inside SET nerve = 20")
    for _ in range(6):
        act(s, IN, do="work", turn=row("turn"))
    check(row("off") == 12 and row("nerve") == 8, "inside: work takes off a fifth of a sentence and no more", row("off"))
    # one minute left: work cannot take the last of it, and a player busted out in the meantime stays out
    sql("UPDATE users SET jail = 1 WHERE userid = 2")
    sql("UPDATE v4_inside SET off = 0, nerve = 12, seen_jail = 1, seen_at = UNIX_TIMESTAMP()")
    act(s, IN, do="work", turn=row("turn"))
    check(jail() <= 1, "inside: the last minute is served", jail())
    t = token(s, IN) if jail() else None
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    if t:
        s.get(IN, {"do": "cards", "pick": "palm", "n": 2, "turn": row("turn"), "verf": t})
    check(jail() == 0, "inside: a bust stands, whatever was pressed")

    sql("UPDATE users SET jail = 100 WHERE userid = 2")
    s.get(IN)
    check(row("sentences") == 2 and row("sentence") == 100 and row("nerve") <= 12, "inside: a new sentence is noticed", sql("SELECT * FROM v4_inside"))
    sql("UPDATE v4_inside SET nerve = 1")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    s.get(IN)
    sql("UPDATE users SET jail = 100 WHERE userid = 2")
    s.get(IN)
    check(row("nerve") == 1, "inside: in and out within half an hour brings no fresh nerve")
    act(s, IN, do="lift", pick="strength", turn=row("turn"))
    check(row("nerve") == 1, "inside: nothing without the nerve for it")

    sql("UPDATE v4_inside SET nerve = 200, smokes = 30, day_smokes = 0")
    before = float(one("SELECT strength FROM userstats WHERE userid = 2"))
    act(s, IN, do="lift", pick="labour", turn=row("turn"))
    act(s, IN, do="lift", pick="strength", turn=row("turn"))
    gain = float(one("SELECT strength FROM userstats WHERE userid = 2")) - before
    check(1 < gain < 8 and row("nerve") == 197, "inside: lifting gives a little of what was chosen", gain)
    for post in ({"pick": "straight", "n": 11}, {"pick": "straight", "n": 1}, {"pick": "mark", "n": 5}):
        act(s, IN, do="cards", turn=row("turn"), **post)
    check(row("smokes") == 30 and row("nerve") == 197, "inside: cards refuse stakes and tricks that are not offered")
    act(s, IN, do="cards", pick="straight", n=10, turn=row("turn"))
    check(row("smokes") in (20, 40), "inside: a card game doubles the stake or takes it", row("smokes"))
    sql("UPDATE v4_inside SET day_smokes = 38, smokes = 10")
    act(s, IN, do="commissary", turn=row("turn"))
    act(s, IN, do="work", turn=row("turn"))
    act(s, IN, do="work", turn=row("turn"))
    act(s, IN, do="cards", pick="straight", n=5, turn=row("turn"))
    check(row("smokes") == 12 and money() == 100000, "inside: forty smokes a day is the most that comes in", row("smokes"))
    sql("UPDATE v4_inside SET day_smokes = 0, smokes = 60")
    act(s, IN, do="commissary", turn=row("turn"))
    check(row("smokes") == 65 and money() == 97500, "inside: the commissary sells five smokes for money", (row("smokes"), money()))
    for _ in range(4):
        sql("UPDATE users SET will = 0 WHERE userid = 2")
        act(s, IN, do="buy", pick="book", turn=row("turn"))
    check(row("smokes") == 50 and row("day_buys") == 3 and num("SELECT will <= maxwill FROM users WHERE userid = 2") == 1, "inside: three small comforts a day", row("smokes"))
    for _ in range(4):
        act(s, IN, do="ally", turn=row("turn"))
    check(row("allies") == 3 and row("smokes") == 19, "inside: three friends to be made, at their price", (row("allies"), row("smokes")))
    act(s, IN, do="break", turn=row("turn"))
    check(row("tried") == 0, "inside: no way out before it is dug")
    for _ in range(6):
        act(s, IN, do="dig", pick="careful", turn=row("turn"))
    check(row("dug") == 5 and row("heat") == 0 and row("smokes") == 12, "inside: five stages, and careful work is never heard", (row("dug"), row("heat"), row("smokes")))
    check("<b>65</b> in 100" in s.get(IN)[2], "inside: the odds are on the page")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    p = s.get(IN)[2]
    check("Your record" in p and "Go tonight" not in p and row("dug") == 5, "inside: the hole is kept between sentences")
    seen = set()
    for _ in range(40):
        sql("UPDATE users SET jail = 100 WHERE userid = 2")
        sql("UPDATE v4_inside SET seen_jail = 100, sentence = 100, seen_at = UNIX_TIMESTAMP(), nerve = 20, dug = 5, allies = 3, rope = 0, tried = 0")
        was = row("escapes"), row("caught")
        together([(x, IN, {"do": "break", "turn": row("turn")}) for x in many[:2]])
        now = row("escapes"), row("caught")
        if now == (was[0] + 1, was[1]):
            seen.add("out" if jail() == 0 and row("dug") == 0 and row("allies") == 2 else f"bad out {jail()}")
        elif now == (was[0], was[1] + 1):
            seen.add("caught" if 148 <= jail() <= 150 and row("dug") == 2 and row("allies") == 2 else f"bad caught {jail()}")
            act(s, IN, do="dig", pick="careful", turn=row("turn"))
            act(s, IN, do="break", turn=row("turn"))
            if row("caught") + row("escapes") != sum(now):
                seen.add("tried twice")
        else:
            seen.add(f"both {was} {now}")
        if len(seen) > 1:
            break
    check(seen == {"out", "caught"}, "inside: out means free, caught means fifty minutes more, and there is one try a sentence", seen)
    check(num("SELECT COUNT(*) FROM v4_wire WHERE userid = 2 AND text LIKE 'broke out%'") >= 1, "inside: a break makes the Wire")
    sql("UPDATE users SET jail = 239 WHERE userid = 2")
    sql("UPDATE v4_inside SET seen_jail = 239, seen_at = UNIX_TIMESTAMP(), sentence = 239, nerve = 90, smokes = 90, day_smokes = 0, heat = 0")
    for _ in range(12):
        act(s, IN, do="cards", pick="palm", n=2, turn=row("turn"))
    check(jail() <= 240, "inside: a sentence never grows past four hours", jail())


def odds():
    r = subprocess.run(["php", "tools/dev/backroom_odds.php", "150000"], cwd=ROOT, capture_output=True, text=True)
    n = {a: float(b) for a, b in (x.split() for x in r.stdout.splitlines() if len(x.split()) == 2)}
    src = open(os.path.join(ROOT, "engine/mods/Backroom.php"), encoding="latin-1").read()
    says = {k: float(re.search(rf"MCC_BACK_{k}_EDGE = '([\d.]+)'", src).group(1)) for k in ("JACK", "DRAW")}
    check(n.get("draw_hands") == 2598960 and abs(n["draw_edge"] - says["DRAW"]) <= 0.05, f"the machine keeps {says['DRAW']}% against perfect play, over every hand there is", n or r.stderr)
    check(0.5 < says["JACK"] < 3 and abs(n.get("jack_edge", 99) - says["JACK"]) < 4 * n.get("jack_error", 0), f"blackjack keeps {says['JACK']}% against the best play, as near as 150,000 hands can tell", n or r.stderr)
    rules = subprocess.run(["php", "-r", """require 'engine/mods/Backroom.php';
        $ok = backroom_judge([0, 9], [8, 9]) === ['natural', 5] && backroom_judge([0, 12], [13, 9]) === ['push', 2] && backroom_judge([6, 6, 8], [0, 9]) === ['beaten', 0]
            && backroom_total([0, 0, 8]) === [21, true] && backroom_total([0, 5, 9]) === [17, false] && backroom_claim_chance('11234', 2, 1) === 100 && backroom_claim_chance('22222', 1, 1) === 60
            && !backroom_claim_beats(['who' => 'a', 'count' => 10, 'face' => 6], 11, 1);
        foreach (['0001020304' => 'sflush', '0009101112' => 'royal', '1409101112' => '', '1309101112' => 'straight', '0013263901' => 'four', '0013260114' => 'full', '0002040608' => 'flush', '0015172840' => '', '0013011427' => 'full', '0013011516' => 'high', '1023011416' => 'twopair', '0922011618' => ''] as $c => $line) {
            if (backroom_hand(backroom_unpack((string)$c)) !== $line) { $ok = false; echo $c, ' ', backroom_hand(backroom_unpack((string)$c)), ' '; }
        }
        $d = backroom_shuffle(1, 52); sort($d); echo $ok && $d === range(0, 51) ? 'fine' : 'wrong';"""], cwd=ROOT, capture_output=True, text=True)
    check(rules.stdout == "fine", "the rules read hands correctly", rules.stdout + rules.stderr)


def main():
    proof = threading.Thread(target=odds)                    # needs no server or database, so it runs beside the rest
    proof.start()
    with Server(int(os.environ.get("MCC_TEST_PORT", 18990))) as srv:
        many = [Session(srv.base) for _ in range(5)]
        check(all(x.login("player1", "playerpass1")[0] for x in many), "player1 logs in")
        many[0].get("/index.php")
        s2, s3 = Session(srv.base), Session(srv.base)
        s2.login("player2", "playerpass2")
        s3.login("player3", "playerpass3")
        blackjack(many[0], many)
        machine(many[0], many)
        limits(many[0])
        dice(many[0], many, s2, s3)
        inside(many[0], many)
        proof.join()
        said = open(os.path.join(ROOT, ".smoke-server.log"), errors="replace").read()
        bad = [x for x in said.splitlines() if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)", x)]
        check(not bad, "no PHP errors", "\n".join(bad[:4]))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
