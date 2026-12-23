#!/usr/bin/env python3
"""Life in a gang: the table, being made, orders, the slate, the black book and the past, end to end over HTTP.

    python3 tests/v4/made.py

Needs a fresh game from tools/dev/setup.php. player1 leads the Lamplighters, player2 is the vice-president, player3 a member.
Counters are moved by hand and time by taking it off what is stored, so nothing here waits, and nothing depends on luck.
"""
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = ("Critical Error", "Fatal error", "<b>Warning</b>", "<b>Notice</b>", "<b>Deprecated</b>", "QUERY ERROR", "Uncaught ")
GANG = "/yourgang.php?action="
ROOMS = ["", "table", "orders", "made", "black", "past"]
P1, P2, P3 = 2, 3, 4
POOL = {}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m.group(0))).strip() if m else "(said nothing)"


def login(srv, who, n=0):
    if (who, n) not in POOL:
        s = POOL[who, n] = Session(srv.base)
        s.login(who, who.replace("player", "playerpass"))
    return POOL[who, n]


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def token(sess, order, room):
    for form in re.findall(r"<form\b.*?</form>", sess.get(GANG + room)[2], re.S):
        if f"action={order}'" in form:
            m = re.search(r"name='verf' value='([^']+)'", form)
            if m:
                return m.group(1)
    return ""


def do(sess, order, room, post, tok=None):
    """send a form; the token is the one on the page, or made as the page would for somebody who is not shown the form"""
    t = token(sess, order, room) if tok is None else tok
    return sess.get(GANG + order, dict(post, verf=t))[2]


def at_once(jobs):
    out = [None] * len(jobs)

    def go(i):
        out[i] = jobs[i]()
    ts = [threading.Thread(target=go, args=(i,)) for i in range(len(jobs))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def count(user, stat, n):
    sql(f"INSERT INTO v3_progress (userid, stat, amount) VALUES ({user}, '{stat}', {n}) ON DUPLICATE KEY UPDATE amount = amount + {n}")


def vault():
    return num(f"SELECT gangMONEY FROM gangs WHERE gangID = {G}")


def put(matter, seed=77):
    """put something on the table by hand, with a day worth $100,000"""
    sql(f"UPDATE v4_gang_table SET live = NULL WHERE gang = {G}")
    sql(f"INSERT INTO v4_gang_table (gang, matter, seed, day, opened, until) VALUES ({G}, '{matter}', {seed}, 100000, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 90000)")
    return num(f"SELECT id FROM v4_gang_table WHERE gang = {G} AND live = 1")


def due():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_house_due'")


def content():
    """every matter and every line can be shown and settled"""
    out = php(r"""
        $bad = []; $book = table_book(); $h = table_house(1); $starts = 0;
        $fx = function (string $k, string $s) use (&$bad, $book) {
            foreach (array_filter(explode(' ', $s)) as $f) {
                if (preg_match('/^next:(\w+):\d+$/', $f, $m)) { if (!isset($book[$m[1]])) { $bad[] = "$k leads to $m[1]"; } }
                elseif (preg_match('/^deed:(\w+)$/', $f, $m)) { if (!isset(MCC_DEEDS[$m[1]])) { $bad[] = "$k has deed $m[1]"; } }
                elseif (!preg_match('/^((v|r|bar|books|heat)[+-][\d.]+|folk[+=-]\w+|firebar|firebooks)$/', $f)) { $bad[] = "$k: $f"; }
            }
        };
        foreach ($book as $k => $m) {
            if (strlen($k) > 12 || !in_array($m[2], MCC_GTABLE_PROPS, true)) { $bad[] = "$k key or prop"; }
            $all = array_merge([$m[0], $m[5], $m[6]], $m[4]);
            foreach ($m[7] as $w) {
                if (count($w[2]) !== 3) { $bad[] = "$k reasons"; }
                array_push($all, $w[0], $w[3], ...$w[2]); $fx($k, $w[4]);
                if (strlen($w[4]) > 120) { $bad[] = "$k fx too long"; }
                foreach ($w[5] as $l) { $all[] = $l[2]; $fx($k, $l[3]); if ($l[0] < 1 || $l[1] < 1) { $bad[] = "$k later"; } }
            }
            foreach ($all as $t) { $s = table_text($t, 5, $h, 'O<b>x'); if (preg_match('/[{}]|<b>x|[^\x20-\x7E]/', $s)) { $bad[] = "$k: " . substr($s, 0, 60); } }
        }
        foreach (['bar', 'books'] as $j) { foreach (house_words('talk')[$j] as $k => $l) { foreach ($l as $t) { if (preg_match('/[^\x20-\x7E]/', $t)) { $bad[] = $t; } } } }
        foreach (house_words('oath')['tests'] as $k => $t) { foreach ($t[2] as $w) { if (strlen($k) > 12 || strlen(table_text($w[3], 5, $h)) < 10) { $bad[] = $k; } } }
        foreach (house_words('talk')['slate'] as $k => $x) { if (strlen($k) > 12) { $bad[] = $k; } }
        echo $bad ? implode(' | ', $bad) : 'fine ' . count($book);""")
    check(out.startswith("fine "), "every matter has three reasons a way, chapters that exist and no empty names", out)
    out = php(r"""
        $w = table_book()['crate'][7]; $k = array_keys($w); $f = fn ($a) => implode(',', table_count($w, $a));
        echo $f([]), ' ', $f([['way' => $k[1], 'weight' => 1, 'boss' => false]]), ' ', $f([['way' => $k[0], 'weight' => 3, 'boss' => true], ['way' => $k[1], 'weight' => 3, 'boss' => false]]), ' ', $f([['way' => $k[0], 'weight' => 3, 'boss' => true], ['way' => $k[1], 'weight' => 4, 'boss' => false]]),
            ' ', table_weight('president', false, 2), table_weight('president', false, 40), table_weight('vice', false, 9), table_weight('member', true, 9), table_weight('member', false, 9), ' ', table_cost(['', 50], 100000, 20000), ' ', order_text('crimes', 1), '/', order_text('gym', 20), '/', order_text('boss_damage', 5000);""")
    check(out == "a,books b,said a,boss b,said 37221 2000 pull off 1 crime/train 20 times/do 5,000 damage to the Most Wanted", "votes: weight decides, a level table goes the president's way, silence is the bookkeeper's, and a cost is a tenth of the vault at most", out)


def the_table(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    sql(f"UPDATE v4_gang_house SET next = 0 WHERE gang = {G}")
    due()
    at_once([lambda: a.get(GANG + "table"), lambda: b.get(GANG + "table"), lambda: c.get("/index.php")])
    check(num(f"SELECT COUNT(*) FROM v4_gang_table WHERE gang = {G}") == 1, "when it is time one thing comes up, whoever opens a page", sql("SELECT * FROM v4_gang_table"))
    check(num(f"SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%come up at the gang%' AND evUSER IN ({P1},{P2},{P3})") == 3, "and everybody who is about is told")
    check("What do you say?" in a.get(GANG + "table")[2], "it is there to be argued about")

    t = put("safe") if one("SELECT 1") else 0
    way = php("$w = table_book()['safe'][7]; foreach ($w as $k => $x) { if ((float)$x[1] > 0) { echo $k; break; } }") or "a"
    body = do(a, "say", "table", {"matter": t, "say": f"{way}1"})
    check("You have said it" in body and num(f"SELECT COUNT(*) FROM v4_gang_says WHERE matter = {t}") == 1, "a word is said", said(body))
    body = do(a, "say", "table", {"matter": t, "say": f"{way}2"})
    check(num(f"SELECT why FROM v4_gang_says WHERE matter = {t}") == 2, "and can be changed")
    for bad in ({"matter": t, "say": "z1"}, {"matter": t, "say": f"{way}7"}, {"matter": t, "say": "<b>"}, {"matter": 999999, "say": f"{way}1"}):
        do(b, "say", "table", bad)
    check(num(f"SELECT COUNT(*) FROM v4_gang_says WHERE matter = {t}") == 1, "something nobody offered is not heard")
    do(b, "say", "table", {"matter": t, "say": f"{way}0"}, "")
    check(num(f"SELECT COUNT(*) FROM v4_gang_says WHERE matter = {t}") == 1, "nor is a form with no token")
    do(b, "say", "table", {"matter": t, "say": f"{way}0"})
    before = vault()
    cost = int(php(f"echo table_cost(table_book()['safe'][7]['{way}'], 100000, {before});"))
    c2 = login(srv, "player3", 1)
    toks = token(c, "say", "table"), token(c2, "say", "table")
    at_once([lambda: do(c, "say", "table", {"matter": t, "say": f"{way}0"}, toks[0]), lambda: do(c2, "say", "table", {"matter": t, "say": f"{way}0"}, toks[1])])
    row = sql(f"SELECT live, way, cost FROM v4_gang_table WHERE id = {t}")[0]
    moves = num(f"SELECT COALESCE(SUM(money), 0) FROM v4_gang_book WHERE gang = {G} AND kind = 'house'")
    check(str(row[0]) in ("None", "NULL", "") and row[1] == way and int(row[2]) == cost > 0 and vault() - before == moves, "when the last of them has spoken it is settled, once, and paid for once", (row, cost, before, vault(), moves))
    check(num(f"SELECT COUNT(*) FROM v4_gang_past WHERE gang = {G} AND kind = 'matter'") == 1, "and it goes down in the past")
    laters = num(f"SELECT COUNT(*) FROM v4_gang_later WHERE gang = {G}")
    check(laters >= 1, "something will come of it")
    sql(f"UPDATE v4_gang_later SET at = 1 WHERE gang = {G} AND kind = 'word'")
    due()
    a.get(GANG)
    check(num(f"SELECT COUNT(*) FROM v4_gang_past WHERE gang = {G} AND kind = 'later'") == 1 and num(f"SELECT COUNT(*) FROM v4_gang_later WHERE gang = {G} AND kind = 'word'") == 0, "and weeks later it does, once")

    # nobody says anything: the house does not wait
    t = put("crate")
    sql(f"UPDATE v4_gang_table SET until = 1 WHERE id = {t}")
    due()
    login(srv, "player3").get("/index.php")
    row = sql(f"SELECT way, how FROM v4_gang_table WHERE id = {t}")[0]
    check(row[0] != "" and row[1] == "books", "a matter nobody speaks to is settled by the clock", row)
    # chapters keep their people
    sql(f"INSERT INTO v4_gang_later (gang, at, kind, matter, seed) VALUES ({G}, 1, 'next', 'cousin2', 4242)")
    due()
    a.get(GANG)
    check(num(f"SELECT seed FROM v4_gang_table WHERE gang = {G} AND matter = 'cousin2' AND live = 1") == 4242, "the next chapter comes, with the same people in it")
    # an empty vault buys nothing for nothing
    out = php(f"$db->exec('UPDATE gangs SET gangMONEY = 0 WHERE gangID = {G}'); $r = $db->transaction(fn () => table_fx({G}, 'v+10 v-10', ['day' => 100000, 'seed' => 1], table_house({G}), 0)); echo $r['money'], ' ', (int)$db->value('SELECT gangMONEY FROM gangs WHERE gangID = {G}'); $db->exec('UPDATE gangs SET gangMONEY = 500000 WHERE gangID = {G}');")
    check(out == "0 0", "a gang that could not pay gets nothing back, and a vault never goes under", out)


def being_made(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    body = c.get(GANG + "made")[2]
    check("You are not made." in body and "Ask them" in body, "a new member sees how it is done")
    body = do(c, "made_ask", "made", {"who": 0})
    check(num(f"SELECT COUNT(*) FROM v4_gang_made WHERE gang = {G}") == 0, "the bar does not step in while there is somebody to ask", said(body))
    do(c, "made_ask", "made", {"who": P2})
    check(one(f"SELECT state FROM v4_gang_made WHERE gang = {G} AND userid = {P3}") == "ask" and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P2} AND evTEXT LIKE '%stand up for them%'") == 1, "they ask, and whoever it is is told")
    do(b, "made_vouch", "made", {"who": P3, "ask": "nonsense"})
    check(one(f"SELECT state FROM v4_gang_made WHERE userid = {P3}") == "ask", "a sponsor cannot ask for something there is not")
    do(b, "made_vouch", "made", {"who": P3, "ask": "crimes"})
    r = sql(f"SELECT state, sponsor, ask1, ask2, test FROM v4_gang_made WHERE userid = {P3}")[0]
    check(r[0] == "path" and int(r[1]) == P2 and r[2] == "crimes" and r[3] not in ("", "crimes") and r[4] != "", "somebody stands up for them: one thing from the sponsor, one from the house, and a scene", r)
    tok = token(c, "made_ask", "made") or token(b, "made_vouch", "made")
    do(c, "made_call", "made", {"who": P3}, tok)
    check(one(f"SELECT state FROM v4_gang_made WHERE userid = {P3}") == "path", "they cannot call anybody in before it is done")
    do(c, "made_answer", "made", {"way": "q"})
    check(one(f"SELECT answer FROM v4_gang_made WHERE userid = {P3}") == "", "a way out of the scene that is not there is not taken")
    do(c, "made_answer", "made", {"way": "b"})
    check(one(f"SELECT answer FROM v4_gang_made WHERE userid = {P3}") == "b", "what they did in the scene is written down")
    for s in ("crimes", "missions", "gym", "encounters", "daily"):
        count(P3, s, 200)
    sql(f"UPDATE users SET daysingang = 1 WHERE userid = {P3}")
    check("I am ready" not in c.get(GANG + "made")[2], "nobody is made on their first day")
    sql(f"UPDATE users SET daysingang = 12 WHERE userid = {P3}")
    do(c, "made_call", "made", {"who": P3})
    check(one(f"SELECT state FROM v4_gang_made WHERE userid = {P3}") == "call", "everything done, everybody is called in")
    check("They have been told" in c.get(GANG + "made")[2] and "name='verf'" in a.get(GANG + "made")[2], "and it waits for them to come")
    out = php(f"echo json_encode(made_swear({G}, {P3}));")
    check('"ok":false' in out, "the words are not said to an empty room", out)
    do(a, "made_stand", "made", {"who": P3})
    do(b, "made_stand", "made", {"who": P3})
    check(num(f"SELECT COUNT(*) FROM v4_gang_stood WHERE userid = {P3}") == 2, "two come and stand there")
    c2 = login(srv, "player3", 1)
    toks = token(c, "made_swear", "made"), token(c2, "made_swear", "made")
    out = at_once([lambda: do(c, "made_swear", "made", {}, toks[0]), lambda: do(c2, "made_swear", "made", {}, toks[1])])
    check(sum("You are made" in said(o) for o in out) == 1 and num(f"SELECT COUNT(*) FROM v4_gang_past WHERE kind = 'made' AND userid = {P3}") == 1, "the words are said once, however many times the button is pressed", [said(o) for o in out])
    check("vouched for by player2" in a.get(f"/viewuser.php?u={P3}")[2], "and it is on their profile")
    # with nobody about but the house
    sql(f"UPDATE users SET laston = 1 WHERE userid IN ({P2}, {P3})")
    sql(f"UPDATE users SET daysingang = 5 WHERE userid = {P1}")
    do(a, "made_ask", "made", {"who": 0})
    check(one(f"SELECT state FROM v4_gang_made WHERE userid = {P1}") == "path" and num(f"SELECT sponsor FROM v4_gang_made WHERE userid = {P1}") == 0, "a president with nobody to ask has the bar stand up for them")
    for s in ("crimes", "missions", "gym", "encounters", "daily"):
        count(P1, s, 200)
    do(a, "made_answer", "made", {"way": "a"})
    do(a, "made_call", "made", {"who": P1})
    do(a, "made_swear", "made", {})
    check(one(f"SELECT state FROM v4_gang_made WHERE userid = {P1}") == "made", "and a gang of one who is about is not stuck: the house stands for them")
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid IN ({P2}, {P3})")
    # the words
    do(a, "oath", "made", {"hand": 1, "keep": 2, "owe": 3, "else": 4})
    check(one(f"SELECT oath FROM v4_gang_house WHERE gang = {G}") == "1-2-3-4", "the president chooses the words")
    do(a, "oath", "made", {"hand": 1, "keep": 2, "owe": 3, "else": 44})
    check(one(f"SELECT oath FROM v4_gang_house WHERE gang = {G}") == "1-2-3-4", "from the ones there are")
    tok = token(b, "made_ask", "made")
    check("Not your call" in do(b, "oath", "made", {"hand": 0, "keep": 0, "owe": 0, "else": 0}, tok), "and nobody else does")


def orders(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    v = vault()
    form = {"who": 0, "stat": "crimes", "target": "5", "money": "1,000", "places": 2, "days": 3, "words": 1}
    body = do(a, "order_set", "orders", form)
    o = num(f"SELECT MAX(id) FROM v4_gang_orders WHERE gang = {G}")
    check(o > 0 and vault() == v - 2000 and num(f"SELECT COUNT(*) FROM v4_gang_order_in WHERE `order` = {o}") == 3, "an order puts aside what it pays, and is for everybody", said(body))
    for bad in ({"stat": "money"}, {"target": "0"}, {"target": "-5"}, {"target": "99999999"}, {"money": "-1"}, {"money": "99999999999"}, {"places": 99}, {"days": 90}, {"words": 77}, {"who": 1}):
        do(a, "order_set", "orders", dict(form, **bad))
    check(num(f"SELECT COUNT(*) FROM v4_gang_orders WHERE gang = {G}") == 1 and vault() == v - 2000, "an order that makes no sense is not given and costs nothing")
    tok = token(c, "slate", "orders") or token(c, "made_vouch", "made")
    check("Not your call" in do(c, "order_set", "orders", form, tok), "somebody with no say over the vault gives none")
    body = do(c, "order_done", "orders", {"order": o}, "x")
    check(num(f"SELECT paid FROM v4_gang_orders WHERE id = {o}") == 0, "it is not done until it is done")
    count(P3, "crimes", 5)
    c2 = login(srv, "player3", 1)
    m = num(f"SELECT money FROM users WHERE userid = {P3}")
    toks = token(c, "order_done", "orders"), token(c2, "order_done", "orders")
    at_once([lambda: do(c, "order_done", "orders", {"order": o}, toks[0]), lambda: do(c2, "order_done", "orders", {"order": o}, toks[1])])
    check(num(f"SELECT money FROM users WHERE userid = {P3}") == m + 1000 and num(f"SELECT paid FROM v4_gang_orders WHERE id = {o}") == 1, "done, it is paid, once")
    count(P2, "crimes", 6)
    m2 = num(f"SELECT money FROM users WHERE userid = {P2}")
    sql(f"UPDATE v4_gang_orders SET until = 1 WHERE id = {o}")
    due()
    a.get(GANG)
    check(num(f"SELECT money FROM users WHERE userid = {P2}") == m2 + 1000 and vault() == v - 2000 and num(f"SELECT COUNT(*) FROM v4_gang_orders WHERE id = {o} AND live IS NULL") == 1, "when time is up, whoever did it and never said so is paid")
    do(a, "order_set", "orders", dict(form, who=P2, places=5))
    o = num(f"SELECT MAX(id) FROM v4_gang_orders WHERE gang = {G}")
    check(vault() == v - 3000 and num(f"SELECT COUNT(*) FROM v4_gang_order_in WHERE `order` = {o}") == 1, "one asked of one member pays one")
    out = php(f"echo json_encode(order_drop({G}, {P3}, {o})), json_encode(order_done({G}, {P3}, {o}));")
    check(out.count('"ok":false') == 2, "it is not for a member to call off, nor for somebody it was not asked of", out)
    do(a, "order_drop", "orders", {"order": o})
    check(vault() == v - 2000, "called off, the money goes back")
    # done, and shown the door before saying so
    do(a, "order_set", "orders", dict(form, who=P3, places=1))
    do(a, "order_set", "orders", dict(form, target="50"))
    one_of, all_of = (r[0] for r in sql(f"SELECT id FROM v4_gang_orders WHERE gang = {G} AND live = 1 ORDER BY id"))
    count(P3, "crimes", 5)
    m, v2 = num(f"SELECT money FROM users WHERE userid = {P3}"), vault()
    php(f"$db->transaction(function () use ($db) {{ $db->row('SELECT userid FROM users WHERE userid = {P3} FOR UPDATE'); gang_remove($db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE'), {P3}); }});")
    check(num(f"SELECT money FROM users WHERE userid = {P3}") == m + 1000 and num(f"SELECT COUNT(*) FROM v4_gang_orders WHERE id = {one_of} AND live IS NULL AND paid = 1") == 1, "somebody put out of the gang is paid for what they had done")
    check(num(f"SELECT COUNT(*) FROM events WHERE evUSER = {P3} AND evTEXT LIKE '%never said so%'") == 1 and num(f"SELECT paid FROM v4_gang_orders WHERE id = {all_of} AND live = 1") == 0, "and told so, and not for what they had not")
    do(a, "order_drop", "orders", {"order": one_of})
    do(a, "order_drop", "orders", {"order": all_of})
    check(vault() == v2 + 2000 and num(f"SELECT money FROM users WHERE userid = {P3}") == m + 1000, "calling it off afterwards takes nothing back")
    php(f"$db->transaction(function () use ($db) {{ $g = $db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE'); crew_seat($g, {P3}); }});")
    sql(f"DELETE FROM v4_gang_past WHERE userid = {P3} AND kind IN ('back', 'left')")
    # the slate
    v = vault()
    c.get(GANG + "orders")
    r = sql(f"SELECT ask, target FROM v4_gang_slate WHERE userid = {P3}")[0]
    body = do(c, "slate", "orders", {}, tok)
    check(vault() == v and num(f"SELECT done FROM v4_gang_slate WHERE userid = {P3}") == 0, "a line on the slate is not rubbed off for nothing", said(body))
    count(P3, r[0], int(r[1]))
    toks = token(c, "slate", "orders"), token(c2, "slate", "orders")
    at_once([lambda: do(c, "slate", "orders", {}, toks[0]), lambda: do(c2, "slate", "orders", {}, toks[1])])
    pay = int(php(f"echo days_share(MCC_SLATE_PAY, (int)$db->value('SELECT level FROM users WHERE userid = {P3}'));"))
    check(vault() == v + pay and num(f"SELECT marks FROM v4_gang_slate WHERE userid = {P3}") == 1, "done, it is, and the vault has it once", (v, vault(), pay))


def books_and_past(srv):
    a, b, c = (login(srv, f"player{i}") for i in (1, 2, 3))
    old = php("echo turf_week(time() - 7 * 86400), ' ', turf_week(time() - 14 * 86400), ' ', turf_week();").split()
    sql(f"DELETE FROM v4_gang_deeds WHERE gang = {G}")
    sql(f"DELETE FROM v4_gang_tally WHERE gang = {G}")
    sql(f"UPDATE v4_gang_house SET rolled = '' WHERE gang = {G}")
    for w, n in zip(old, (30, 12, 5)):
        sql(f"INSERT INTO v4_gang_deeds (gang, week, userid, stat, amount) VALUES ({G}, '{w}', {P3}, 'crimes', {n})")
    php(f"for ($i = 0; $i < 2; $i++) {{ $db->transaction(fn () => house_roll({G})); }}")
    check(num(f"SELECT amount FROM v4_gang_tally WHERE gang = {G} AND userid = {P3} AND stat = 'crimes'") == 42, "the weeks that are over go in the black book, once")
    check(php(f"echo house_deeds({G}, {P3})['crimes'];") == "47", "and this week is counted with them")
    body = a.get(GANG + f"black&who={P3}")[2]
    check(">47<" in body and "Made " in body, "anybody in the gang can read a member's page")
    check("There is no page for them" in a.get(GANG + "black&who=99999999")[2] and "There is no page for them" in a.get(GANG + "black&who=1")[2], "nobody outside it has one")
    sql(f"UPDATE users SET daysingang = 30 WHERE userid = {P3}")
    do(c, "leave", "members", {"submit": "Yes, leave!"})
    check(num(f"SELECT COUNT(*) FROM v4_gang_frames WHERE gang = {G} AND userid = {P3} AND turned = 0 AND days = 30") == 1, "somebody who leaves after a month has a picture on the wall")
    check("yh-wall" in a.get(GANG + "past")[2] and ">47<" in a.get(GANG + f"black&who={P3}")[2], "and their page stays")
    do(a, "frame", "past", {"who": P3, "turned": 1})
    check(num(f"SELECT turned FROM v4_gang_frames WHERE userid = {P3}") == 1, "the president can turn it to the wall")
    php(f"$db->transaction(function () use ($db) {{ $g = $db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE'); crew_seat($g, {P3}); }});")
    check("yh-wall" not in a.get(GANG + "past")[2] and one(f"SELECT state FROM v4_gang_made WHERE userid = {P3}") == "made" and num(f"SELECT COUNT(*) FROM v4_gang_past WHERE userid = {P3} AND kind = 'back'") == 1, "somebody who comes back is still made, and their picture comes down")
    do(a, "kick", "members", {"ID": P3})
    check(num(f"SELECT turned FROM v4_gang_frames WHERE userid = {P3}") == 1 and num(f"SELECT COUNT(*) FROM v4_gang_past WHERE userid = {P3} AND kind = 'kicked'") == 1, "somebody shown the door faces the wall")


def pages(srv):
    a = login(srv, "player1")
    put("cousin1")
    php(f"for ($i = 0; $i < 130; $i++) {{ house_note({G}, 'order', {P2}, 'player2', 5000, 'pull off 40 crimes', time() - $i * 86400); house_note({G}, 'later', 0, '', 0, str_repeat('Something came of it. ', 9), time() - $i * 90000); }}")
    a.get(GANG)
    worst = []
    for room in ROOMS + ["table&ask=old", "table&ask=short", "table&ask=carry", f"black&who={P2}", "past&page=2", "building", "members", "crimes"]:
        code, _, body = a.get(GANG + room)
        import gzip
        q = re.search(r"([\d,]+) quer", body)
        n, size = int(q.group(1)) if q else 0, len(gzip.compress(body.encode("latin-1", "replace"), 6))
        if code != 200 or any(b in body for b in BAD) or n > 24 or size > 24000 or re.search(r"\{\w+\}", re.sub(r"<(script|style).*?</\1>", "", body, flags=re.S)):
            worst.append((room, code, n, size, [b for b in BAD if b in body]))
    check(not worst, "every room opens, in 24 queries and 24,000 bytes, with no name left out", worst)


def the_end(srv):
    v = vault()
    sql(f"UPDATE users SET gang = 0 WHERE userid = {P2}")
    a = login(srv, "player1")
    do(a, "order_set", "orders", {"who": 0, "stat": "gym", "target": "50", "money": "700", "places": 3, "days": 7, "words": 0})
    check(vault() == v - 2100, "(money is put aside)")
    php(f"$db->transaction(function () use ($db) {{ gang_close($db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE')); }});")
    left = [t for t in ("house", "made", "stood", "orders", "order_in", "slate", "table", "says", "later", "folk", "past", "tally", "frames") if num(f"SELECT COUNT(*) FROM v4_gang_{t} WHERE gang = {G}")]
    check(not left and num(f"SELECT COUNT(*) FROM gangs WHERE gangID = {G}") == 0, "a gang that closes takes its house with it", left)
    check(num(f"SELECT money FROM users WHERE userid = {P1}") == MONEY + v, "and what was put aside is shared out with the vault", (num(f"SELECT money FROM users WHERE userid = {P1}"), MONEY, v))


with Server(int(os.environ.get("MCC_TEST_PORT", "8879"))) as srv:
    login(srv, "player1").get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql(f"UPDATE users SET gang = 0, daysingang = 0, level = 14, money = 9000000, crystals = 0, laston = UNIX_TIMESTAMP() WHERE userid IN ({P1}, {P2}, {P3})")
    out = php(f"$r = gang_found({P1}, 'The Lamplighters', 'Boats.'); echo $r['id'] ?? $r['why'];")
    G = int(out) if out.isdigit() else 0
    check(G > 0 and num(f"SELECT COUNT(*) FROM v4_gang_house WHERE gang = {G} AND founded > 0") == 1 and num(f"SELECT COUNT(*) FROM v4_gang_past WHERE gang = {G} AND kind = 'founded'") == 1, "a gang that is founded has a house, and a first line in its past", out)
    php(f"$db->transaction(function () use ($db) {{ $g = $db->row('SELECT * FROM gangs WHERE gangID = {G} FOR UPDATE'); crew_seat($g, {P2}); crew_seat($g, {P3}); }});")
    sql(f"UPDATE gangs SET gangVICEPRES = {P2}, gangMONEY = 500000 WHERE gangID = {G}")
    content()
    the_table(srv)
    being_made(srv)
    orders(srv)
    books_and_past(srv)
    pages(srv)
    MONEY = num(f"SELECT money FROM users WHERE userid = {P1}")
    the_end(srv)

sys.exit(1 if failed else 0)
