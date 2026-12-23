#!/usr/bin/env python3
"""The casino floor: the odds are what the pages say, counted over every outcome; a press is played once; one limit covers it all.

    python3 tests/v4/floor.py        (needs a fresh game from tools/dev/setup.php)
"""
import itertools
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
SLOTS, WHEEL, BOX, BOOK = "/slotsmachine.php?m=tram", "/roulette.php", "/lucky.php", "/backroom.php?t=book"
REDS = {1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36}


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


def tone(page):
    m = re.search(r"data-outcome='(\w+)'", page)
    return m.group(1) if m else ""


def title(page):
    m = re.search(r"data-outcome='\w+'[^>]*><h4>(.*?)</h4>", page)
    return m.group(1) if m else ""


def act(s, path, **post):
    return s.form(path, post, token_from=path)[0][2]


def last(game, uid=2):
    r = sql(f"SELECT round, came, bets, staked, paid FROM v4_floor_rounds WHERE userid = {uid} AND game = '{game}'")
    return dict(zip(("round", "came", "bets", "staked", "paid"), r[0])) if r else {"round": "0", "came": "", "bets": "", "staked": "0", "paid": "0"}


def book():
    """what the house's book says the player is up or down"""
    return num("SELECT CAST(COALESCE(SUM(returned), 0) AS SIGNED) - CAST(COALESCE(SUM(staked), 0) AS SIGNED) FROM v4_backroom_days WHERE userid = 2")


def fresh(cash=1000000, level=20):
    for t in ("v4_backroom_days", "v4_backroom_players", "v4_floor_rounds"):
        sql(f"DELETE FROM {t}")
    sql(f"UPDATE users SET money = {cash}, level = {level}, boxes_opened = 0, jail = 0, hospital = 0 WHERE userid = 2")


def together(sessions, path, post):
    ready = [(s, dict(post, verf=re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1))) for s in sessions]
    gate, out = threading.Barrier(len(ready)), [None] * len(ready)

    def go(i, s, p):
        gate.wait()
        out[i] = s.get(path, p)[2]
    threads = [threading.Thread(target=go, args=(i, *r)) for i, r in enumerate(ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def pays(lines, window):
    """what a window pays, worked out here and not by the game"""
    for times, what, need in lines:
        if isinstance(what, list) and all(x in window for x in what):
            return times
        if isinstance(what, str) and window.count(what) >= need:
            return times
    return 0


def covers(spot, n):
    if spot[0] == "n":
        return int(spot[1:]) == n
    if n == 0:
        return False
    return {"red": n in REDS, "black": n not in REDS, "odd": n % 2 == 1, "even": n % 2 == 0, "low": n < 19, "high": n > 18, "d1": n < 13, "d2": 12 < n < 25, "d3": n > 24,
            "c1": n % 3 == 1, "c2": n % 3 == 2, "c3": n % 3 == 0}[spot]


def php(code):
    r = subprocess.run(["php", "-r", "require 'engine/mods/Casino.php'; " + code], cwd=ROOT, capture_output=True, text=True)
    return json.loads(r.stdout) if r.stdout else r.stderr


def odds(s):
    print("Every outcome, counted")
    machines = php("echo json_encode(MCC_MACHINES);")
    for key, m in machines.items():
        page = s.get(f"/slotsmachine.php?m={key}")[2]
        ways = back = paying = small = 0
        for window in itertools.product(m["strip"], repeat=m["reels"]):
            p = pays(m["lines"], window)
            ways, back, paying, small = ways + 1, back + p, paying + (p > 0), small + (0 < p < 2)
        share = 100 - 100 * back / ways
        check(3 <= share <= 6 and small == 0, f"{m['name']}: the house keeps {share:.2f}% over all {ways} ways to stop, and no line pays less than twice the stake", (back, small))
        check(f"<strong>{share:.1f}%</strong>" in page and f"{ways:,} ways" in page and f"{paying:,} of them pay" in page and f"{back:,} stakes" in page, f"{m['name']}: and the page says so")
        check(page.count("<li><svg") == len(m["strip"]) and len(re.findall(r"<td>&times;\d+</td>", page)) == len(m["lines"]), f"{m['name']}: the whole strip and every line that pays are printed")
        check([x[0] for x in m["lines"]] and all(pays(m["lines"][i:], w) <= pays(m["lines"], w) for w in set(itertools.product(sorted(set(m["strip"])), repeat=m["reels"])) for i in range(1, len(m["lines"]))),
              f"{m['name']}: a window is always paid by its best line")
    spots = [f"n{i}" for i in range(37)] + ["red", "black", "odd", "even", "low", "high", "d1", "d2", "d3", "c1", "c2", "c3"]
    got = php(f"$o = []; foreach (json_decode('{json.dumps(spots)}') as $s) {{ $o[$s] = [roulette_pays($s), array_values(array_filter(range(0, 36), fn ($n) => roulette_covers($s, $n)))]; }} echo json_encode($o);")
    check(all(got[x][1] == [n for n in range(37) if covers(x, n)] and got[x][0] * len(got[x][1]) == 36 for x in spots), "roulette: all 49 bets win on their own numbers, and give back 36 of every 37", got)
    check(php("echo json_encode([count(array_unique(MCC_WHEEL)), min(MCC_WHEEL), max(MCC_WHEEL), casino_tone(37, 36), casino_tone(10, 10), casino_tone(10, 20)]);") == [37, 0, 36, "lose", "info", "win"],
          "the wheel has every number once, and less back than the stake is a loss")


def slots(s, many):
    print("The machines")
    fresh()
    page = act(s, SLOTS, bet=100, after=0)
    r = last("tram")
    words = re.search(r"aria-label='On the line: ([^']+)'", page).group(1)
    m = php("echo json_encode([MCC_MACHINES['tram'], MCC_SYMBOLS]);")
    window = [m[0]["strip"][int(i)] for i in r["came"].split(",")]
    due = 100 * pays(m[0]["lines"], window)
    check(words == ", ".join(m[1][x][0] for x in window) and "sl-cab spun" in page and int(r["paid"]) == due and money() == 1000000 - 100 + due, "a pull shows what the server drew, and pays what the card says", (words, r, money()))
    for reel in re.findall(r"<span class='reel.*?</i></span>", page):
        check(re.search(r"#cs-(\w+)", reel).group(1) == window.pop(0), "each reel comes to rest on its own symbol, with or without motion")
    check("sl-cab spun" not in s.get(SLOTS)[2] and last("tram") == r, "opening the page again spins nothing")
    before = money()
    page = act(s, SLOTS, bet=100, after=0)
    check("already been played" in page and money() == before and last("tram") == r, "the same press again plays nothing")
    out = together(many, SLOTS, {"bet": 100, "after": 1})
    check(sum("You bet" in b for b in out) == 1 and last("tram")["round"] == "2" and num("SELECT plays FROM v4_backroom_days WHERE game = 'slot'") == 2 and money() == 1000000 + book(), "five logins pulling at once: one pull, paid for once",
          (last("tram"), money(), book()))
    before = (money(), last("tram"))
    s.get(SLOTS, {"bet": 100, "after": 2})
    s.get(SLOTS, {"bet": 100, "after": 2, "verf": "wrong"})
    check("over the max bet" in act(s, SLOTS, bet=5001, after=2) and "No bet" in act(s, SLOTS, bet=0, after=2) and (money(), last("tram")) == before, "nothing for a missing token, too much, or nothing at all")
    sql("UPDATE users SET money = 50 WHERE userid = 2")
    check("more than you have" in act(s, SLOTS, bet=51, after=2) and money() == 50, "or for money that is not there")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")
    act(s, "/slotsmachine.php?m=vault", bet=5000, after=0)
    check(len(last("vault")["came"].split(",")) == 4 and last("vault")["staked"] == "5000" and last("tram")["round"] == "2", "each machine keeps its own count, up to the ceiling for the level")
    check("Last Tram</h3>" in s.get("/slotsmachine.php?m=nonsense")[2], "a machine that is not there is the first one")


def roulette(s, many):
    print("The table")
    fresh()
    every = ",".join(f"n{i}:10" for i in range(37))
    page = act(s, WHEEL, bets=every, after=0)
    r = last("wheel")
    check(r["staked"] == "370" and r["paid"] == "360" and money() == 999990 and tone(page) == "lose" and "less than you put down" in page, "a chip on every number: one spin, 36 of 37 back, and it is not called a win", (r, money(), tone(page)))
    check(f"The ball is in {r['came']}'" in page and title(page).startswith(r["came"] + ", "), "the ball lies in the number the server drew")
    page = act(s, WHEEL, bets="red:10,black:10", after=1)
    r = last("wheel")
    check((r["paid"], tone(page)) == (("0", "lose") if r["came"] == "0" else ("20", "info")), "red and black together come out level, except on zero", r)
    bets = {"n17": 5, "red": 20, "d2": 30, "c2": 15, "odd": 1, "high": 7}
    before = money()
    act(s, WHEEL, bets=",".join(f"{k}:{v}" for k, v in bets.items()), after=2)
    r = last("wheel")
    due = sum(v * (36 if k[0] == "n" else 3 if k[0] in "dc" else 2) for k, v in bets.items() if covers(k, int(r["came"])))
    check(int(r["paid"]) == due and money() == before - 78 + due, "six different bets are settled together in one spin", (r, due))
    out = together(many, WHEEL, {"bets": "n1:100,black:50", "after": 3})
    check(sum("You bet" in b for b in out) == 1 and last("wheel")["round"] == "4" and money() == 1000000 + book(), "five logins spinning at once: one spin", (last("wheel"), money(), book()))
    before = money()
    act(s, WHEEL, **{"bets": "", "chip": 25, "on[0]": "n7", "on[1]": "even", "after": 4})
    check(last("wheel")["bets"] == "even:25,n7:25" and num("SELECT SUM(plays) FROM v4_backroom_days WHERE game = 'roul'") == 5, "without the script: a chip on everything that is ticked", last("wheel"))
    act(s, WHEEL, number=7, bet=150)
    check(last("wheel")["bets"] == "n7:150" and last("wheel")["round"] == "6", "the old page's form still lays one bet on one number")
    before = (money(), last("wheel"))
    for post in ({"bets": "n37:5"}, {"bets": "red:-5"}, {"bets": "red"}, {"bets": "red:5;n1:5"}, {"bets": "green:5"}, {"bets": "red:3000,black:1"}, {"bets": "", "chip": 3, "on[0]": "red"}, {"bets": "", "chip": 5}, {"bets": "", "chip": 5, "on[0]": "n99"},
                 {"number": 37, "bet": 5}, {"bets": "red:5,red:2996"}):
        act(s, WHEEL, after=6, **post)
    s.get(WHEEL, {"bets": "red:5", "after": 6})
    check((money(), last("wheel")) == before, "bets that are not on the table, too much on it, and a missing token all do nothing", (money(), last("wheel"), before))


def limit(s):
    print("One limit")
    fresh(level=2)
    act(s, BOOK, do="limit", limit=300)
    act(s, "/slotsmachine.php?m=tram", bet=100, after=0)
    sql("UPDATE v4_backroom_days SET returned = 0")
    act(s, WHEEL, bets="n1:100", after=0)
    sql("UPDATE v4_backroom_days SET returned = 0")
    before = money()
    check("past your loss limit" in act(s, SLOTS, bet=101, after=1) and "past your loss limit" in act(s, WHEEL, bets="n1:60,red:60", after=1) and "past your loss limit" in act(s, "/backroom.php?t=jack", do="deal", stake=200, id=0)
          and "past your loss limit" in act(s, SLOTS, bet=300, after=1) and money() == before, "what the machines and the wheel took counts for each other, and for the Back Room")
    s.get(BOX)
    page = s.get(BOX)[2]
    check("past your loss limit" in page and "Open one" not in page, "and the boxes stay shut")
    page = s.get(BOOK)[2]
    check("Slot machines" in page and "Roulette" in page and "$100</b> left to lose of $300" in page, "Your limits lists them with the rest")
    sql("UPDATE v4_backroom_players SET day_limit = 200")
    pages = [s.get(p)[2] for p in (SLOTS, WHEEL, BOX, "/casino.php")]
    check(all("limit" in p for p in pages) and all("data-play" not in p.split("<div class=\"page\">")[1] for p in pages[:3]), "at the limit there is nothing left to press")
    # what a thief takes over a box counts too, so a box cannot cost more than is left
    for _ in range(4):
        fresh(level=2)
        act(s, BOOK, do="limit", limit=1000)
        act(s, BOX)
        lost = 1000000 - money()
        if lost > 1000 or money() != 1000000 + book():
            break
    check(lost <= 1000 and money() == 1000000 + book() and num("SELECT boxes_opened FROM users WHERE userid = 2") == 1, "a box never costs more than what is left of the limit", (lost, book()))


def front(s):
    print("The floor")
    fresh(level=20)
    page = s.get("/casino.php")[2]
    want = ["slotsmachine.php?m=tram", "slotsmachine.php?m=alibi", "slotsmachine.php?m=vault", "roulette.php", "backroom.php?t=jack", "backroom.php?t=draw", "backroom.php?t=dice", "cardroom.php", "crosstown.php", "track.php", "lottery.php", "lucky.php"]
    part = page.split("<div class='cf'>")[1]
    things = re.findall(r"<li><a href='([^']+)'>.*?<span class='brass'><i>(.*?)</i><i>(.*?)</i></span></a></li>", part, re.S)
    check([t[0] for t in things] == want and all("$" in t[1] and re.search(r"keeps \d", t[2]) for t in things), "every game of chance is there, with its stakes and what the house keeps", things)
    check(things[0][1] == "$1 to $5,000" and things[3][1] == "$1 to $3,000", "the ceilings are the ones there were: 250 and 150 for each level", things[:4])
    check(all(s.get("/" + w)[0] == 200 for w in want), "and every one opens")
    for p in ("/casino.php", SLOTS, WHEEL, BOX):
        q = re.search(r'class="foot">(\d+) queries', s.get(p)[2])
        check(q is not None and int(q.group(1)) <= 24, f"{p}: 24 queries or fewer", q and q.group(1))


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", "8904"))) as srv:
        s = Session(srv.base)
        ok, said = s.login("player1", "playerpass1")
        check(ok, "player1 logs in", said)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        many = [Session(srv.base) for _ in range(5)]
        for x in many:
            x.login("player1", "playerpass1")
        odds(s)
        slots(s, many)
        roulette(s, many)
        limit(s)
        front(s)
    print(f"\n{failed} failed" if failed else "\nall fine")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
