#!/usr/bin/env python3
"""The living city: the powers, standing, prices, callers and the month's storyline, through the real pages.

    python3 tests/v4/living.py

Needs a fresh game from tools/dev/setup.php. The calendar is moved by setting the city's day back in the database, so
that the next page load owes it some days; everything else is what a player's browser would send.
"""
import datetime
import html as htmllib
import json
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

failed = 0
POWERS = ["union", "press", "old", "law", "money", "street"]


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return htmllib.unescape(re.sub(r"<[^>]+>", " ", m.group(0))) if m else ""


def login(srv, n):
    s = Session(srv.base)
    ok, why = s.login(f"player{n}", f"playerpass{n}")
    if not ok:
        raise RuntimeError(f"player{n} cannot log in: {why}")
    return s


def act(s, page, **post):
    _, _, html = s.get("/" + page)
    return said(s.get("/" + page, dict(post, verf=token(html)))[2])


def ready(s, uid=2):
    """a login with a dossier open that still had its buttons, whatever has happened since"""
    was = one(f"SELECT today FROM v4_standing WHERE userid = {uid}") or ""
    jail, hospital = sql(f"SELECT jail, hospital FROM users WHERE userid = {uid}")[0]
    sql(f"UPDATE v4_standing SET today = '' WHERE userid = {uid}; UPDATE users SET jail = 0, hospital = 0 WHERE userid = {uid}")
    t = token(s.get("/dossier.php?f=union")[2])
    sql(f"UPDATE v4_standing SET today = '{was}' WHERE userid = {uid}; UPDATE users SET jail = {jail}, hospital = {hospital} WHERE userid = {uid}")
    check(t != "", "a dossier with buttons on it")
    return lambda **post: said(s.get("/dossier.php", dict(post, verf=t))[2])


def at_once(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def together(sessions, page, post):
    """each session has its own valid token, and all of them post at the same moment"""
    tokens = [token(s.get("/" + page)[2]) for s in sessions]
    check(all(tokens), f"{page}: every login has a token")
    return at_once([lambda s=s, t=t: said(s.get("/" + page, dict(post, verf=t))[2]) for s, t in zip(sessions, tokens)])


def php(code, *args):
    """ask the engine itself; what is printed comes back as JSON"""
    boot = ("chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; ob_start(); require 'engine/boot.php'; ob_end_clean(); "
            "$a = array_slice($argv, 2); echo json_encode((function () use ($a) { global $db, $set; " + code + " })());")
    r = subprocess.run(["php", "-r", boot, "--", ROOT, *map(str, args)], capture_output=True, text=True, cwd=ROOT)
    try:
        return json.loads(r.stdout)
    except ValueError:
        return r.stdout + r.stderr


def stand(uid=2, **who):
    """set a player's standing, in points, as of now"""
    sql(f"INSERT IGNORE INTO v4_standing (userid, at, last, today, recent, marks) VALUES ({uid}, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), '', '', '')")
    sql(f"UPDATE v4_standing SET " + ", ".join(f"{f}_ = {int(who.get(f, 0) * 100)}" for f in POWERS) + f", at = UNIX_TIMESTAMP(), last = UNIX_TIMESTAMP(), today = '' WHERE userid = {uid}")


def standing(f, uid=2):
    return num(f"SELECT {f}_ FROM v4_standing WHERE userid = {uid}") / 100


def well(uid=2):
    sql(f"UPDATE users SET jail = 0, hospital = 0, energy = 100, maxenergy = 100, brave = 50, maxbrave = 50 WHERE userid = {uid}")


def caller(scene, uid=2):
    sql(f"DELETE FROM v4_callers WHERE userid = {uid}")
    sql(f"INSERT INTO v4_callers (userid, scene, face, person, about, city, made, due) VALUES ({uid}, '{scene}', 4242, 'Ada Fenn', 'player3', 1, UNIX_TIMESTAMP() - 90000, UNIX_TIMESTAMP() - 60)")
    return num(f"SELECT id FROM v4_callers WHERE userid = {uid}")


# ------------------------------------------------------------------------------------------------- the calendar

def calendar(p1, all_of_them):
    today = num("SELECT day FROM v4_living WHERE id = 1")
    check(today == int(datetime.datetime.now(datetime.timezone.utc).timestamp()) // 86400 and num("SELECT COUNT(*) FROM v4_living_log") >= 8, "the first page load of a new game gives the city a past")
    # three days owed, and everybody arrives at once
    before = php("$s = living_state(); $s['day'] -= 3; $db->exec('UPDATE v4_living SET day = day - 3, state = ?', [living_pack($s)]); $db->exec('DELETE FROM v4_living_log');"
                 "$db->exec(\"DELETE FROM v4_wire\"); $db->exec(\"UPDATE settings SET conf_value = ? WHERE conf_name = 'engine_living_day'\", [(string)$s['day']]); return [$s['day'], $s];")
    day = before[0]
    expect = php("$s = living_state(); $n = 0; $in = ['cities' => array_map(fn ($n) => html_entity_decode($n, ENT_QUOTES, 'ISO-8859-1'), array_column($db->all('SELECT cityid, cityname FROM cities ORDER BY cityid'), 'cityname', 'cityid')), 'n' => 0, 'op' => array_fill_keys(array_keys(MCC_POWERS), 0), 'weight' => [0, 0]];"
                 "while ($s['day'] < (int)$a[0]) { [$s, $l] = living_step($s, $in); $n += count($l); } return [$s['f'], $n];", day + 3)
    at_once([lambda s=s: s.get("/index.php") for s in all_of_them])
    now = php("$s = living_state(); return [$s['day'], $s['f']];")
    logged = num("SELECT COUNT(*) FROM v4_living_log")
    check(now[0] == day + 3 == num("SELECT day FROM v4_living") and now[1] == expect[0], "nine page loads at once: the three days owed are worked out once, and as the rules say", (now, expect))
    check(logged == expect[1] and num("SELECT COUNT(*) FROM (SELECT day, kind, text FROM v4_living_log GROUP BY day, kind, text HAVING COUNT(*) > 1) t") == 0, "and written down once", (logged, expect[1]))
    check(num("SELECT COUNT(*) - COUNT(DISTINCT text) FROM v4_wire WHERE kind = 'event'") == 0 and php("return living_settle();") == 0, "after that there is nothing left to settle")
    check(php("$n = living_settle(time() + 400 * 86400); return $n;") <= 30, "a game asleep for a year catches up a month at most")
    php("$db->exec('DELETE FROM v4_living'); $db->exec('DELETE FROM v4_living_log'); $db->exec('DELETE FROM v4_living_history'); living_settle(); return 1;")


# ------------------------------------------------------------------------------------------------- standing

def standings(p1, same):
    sql("DELETE FROM v4_standing")
    _, _, page = p1.get("/dossier.php")
    check("Who runs this town" in page and "Nobody has made their mind up" in page and "lv-web" not in page and "at level 4" in page, "a newcomer sees who holds the town, and not everything at once")
    php("living_deed(2, 'crimes', 3); living_deed(2, 'hospitalise', 1, 'player3'); return 1;")
    check(standing("law") < 0 < standing("old") and num("SELECT deeds FROM v4_standing WHERE userid = 2") == 4, "crimes and a beating please the Houses and not the Department", sql("SELECT * FROM v4_standing"))
    was = standing("law")
    php("for ($i = 0; $i < 40; $i++) living_deed(2, 'crimes', 5); return 1;")
    low = standing("law")
    php("living_deed(2, 'crimes', 50); return 1;")
    sql("DELETE FROM v4_standing WHERE userid = 4")
    out = at_once([lambda: php("for ($i = 0; $i < 5; $i++) { living_deed(4, 'crimes', 1); living_flush(); } return 1;") for _ in range(6)])
    check(out == [1] * 6 and num("SELECT deeds FROM v4_standing WHERE userid = 4") == 30, "thirty deeds from six requests at once are all counted", (out, sql("SELECT userid, deeds FROM v4_standing")))
    check(low < was and standing("law") == low, "a day's crimes stop counting after ten", (was, low, standing("law")))
    sql("UPDATE v4_standing SET law_ = -3000, old_ = 100, at = at - 5 * 86400 WHERE userid = 2")
    check(php("return living_standing(2, 'law');") == -20 and php("return living_standing(2, 'old');") == 0, "standing drifts back by two points a day and stops at nothing")
    php("$db->transaction(function () { $me = living_lock(2, time()); living_move($me, ['law' => -900]); living_save(2, $me, time()); }); return 1;")
    check(standing("law") >= -100, "and never leaves the scale", standing("law"))
    stand(law=70, old=-70)
    good, bad = php("return [bonus_percent(2, 'jail_time'), bonus_percent(2, 'crime_pay')];"), php("return living_gives(living_state(), living_me(2), 1);")
    check(good[0] > 0 and good[1] < 0, "friends shorten a sentence, and enemies cost money", (good, bad))
    check(0.7 <= php("return living_police(1, 2);") < php("$GLOBALS['mcc_living_me'] = []; $db->exec('UPDATE v4_standing SET law_ = -9000'); return living_police(1, 2);") <= 1.4, "the police look harder for somebody they cannot stand")

    # ---- work
    sql("UPDATE users SET level = 10, money = 0 WHERE userid = 2")
    well()
    stand(law=-30)
    check("would not have you" in act(p1, "dossier.php?f=law", do="work", power="law"), "nobody hires somebody unwelcome")
    out = together(same, "dossier.php?f=union", {"do": "work", "power": "union"})
    paid = num("SELECT money FROM users WHERE userid = 2")
    used = 150 - num("SELECT energy + brave FROM users WHERE userid = 2")
    check(sum("day's work for somebody already" in x or "in no state" in x for x in out) == len(same) - 1 and 0 < used <= 12 and paid <= 12000, "a job taken from six logins at once is done once", (out, paid, used))
    well()
    check("day's work" in ready(p1)(do="work", power="street"), "one job a day, whoever it is for")

    # ---- amends
    stand(money=-5)
    sql("UPDATE users SET money = 50 WHERE userid = 2")
    check("do not have it on you" in act(p1, "dossier.php?f=money", do="amends", power="money") and standing("money") == -5, "amends cost money")
    sql("UPDATE users SET money = 100000 WHERE userid = 2")
    out = together(same, "dossier.php?f=money", {"do": "amends", "power": "money"})
    left = num("SELECT money FROM users WHERE userid = 2")
    check(sum("Taken, and counted" in x for x in out) == 1 and 90000 < left < 100000 and standing("money") == 0, "six envelopes at once: one is taken, and it never makes a friend", (out, left, standing("money")))
    check("nothing against you" in act(p1, "dossier.php?f=money", do="amends", power="money"), "and none when there is nothing to mend")

    # ---- a favour
    stand(law=70, union=30)
    check("not locked up" in act(p1, "dossier.php?f=law", do="favour", power="law"), "a favour is not spent for nothing")
    sql("UPDATE users SET jail = 60 WHERE userid = 2")
    _, _, page = p1.get("/dossier.php?f=law")
    check("Call in a favour" in page and "Ask them" in page, "the page can be reached from a cell")
    out = together(same, "dossier.php?f=law", {"do": "favour", "power": "law"})
    check(sum(" Out " in x for x in out) == 1 and num("SELECT jail FROM users WHERE userid = 2") == 0 and standing("law") == 58, "one of theirs is let out, once, and it costs twelve points", (out, standing("law")))
    sql("UPDATE users SET hospital = 41 WHERE userid = 2")
    check("asked once today" in ready(p1)(do="favour", power="union") and num("SELECT hospital FROM users WHERE userid = 2") == 41, "one favour a day")
    sql("UPDATE v4_standing SET today = '' WHERE userid = 2")
    check("Half of it" in act(p1, "dossier.php?f=union", do="favour", power="union") and num("SELECT hospital FROM users WHERE userid = 2") == 20, "a friend halves it")
    sql("UPDATE v4_standing SET today = '' WHERE userid = 2")
    check("like you a good deal" in ready(p1)(do="favour", power="press"), "strangers do nothing")
    well()

    # ---- tampering
    stand()
    before = sql("SELECT money, energy, brave FROM users WHERE userid = 2")
    check("nobody knows" in act(p1, "dossier.php", do="work", power="nobody").lower() and "Nobody knows" in act(p1, "dossier.php", do="marry", power="law"), "a made-up power or request is refused")
    check("two sides" in act(p1, "dossier.php", do="lend", side="z"), "and a made-up side")
    _, _, out = p1.get("/dossier.php", {"do": "work", "power": "union"})
    _, _, out2 = p1.get("/dossier.php", {"do": "work", "power": "union", "verf": "0" * 32})
    check("expired" in out.lower() + out2.lower() and before == sql("SELECT money, energy, brave FROM users WHERE userid = 2"), "without the page's own token nothing happens", (said(out), said(out2)))
    for bad in ("dossier.php?f=<script>", "dossier.php?v=prices&c=-1&g='", "dossier.php?v=prices&c=99999", "dossier.php?f[]=law&v[]=x", "dossier.php?v=people", "dossier.php?v=history"):
        code, _, page = p1.get("/" + bad.replace("<", "%3C").replace(">", "%3E").replace("'", "%27"))
        check(code == 200 and "class='lv'" in page.replace('"', "'") and "<script>'" not in page, f"{bad} is only a page")


# ------------------------------------------------------------------------------------------------- prices

def prices(p1, srv):
    x = php("$o = []; foreach (MCC_MARKET_GOODS as $g => $_) foreach ([1, 2, 3, 99] as $c) $o[] = market_index($g, $c); $o[] = market_index('nonsense', 1); return $o;")
    check(isinstance(x, list) and all(0.6 <= v <= 1.6 for v in x) and x[-1] == 1, "every index is within its bounds, and there is one for anything asked", x)
    # everybody buying as hard as they can, for ever
    y = php("for ($i = 0; $i < 300; $i++) { market_push('food', 1, 5); market_push('fuel', 1, -9.0); market_flush(); } market_pushes(true); return [market_index('food', 1), market_index('fuel', 1), (float)$db->value(\"SELECT push FROM v4_market WHERE good = 'food' AND city = 1\"), (float)$db->value(\"SELECT push FROM v4_market WHERE good = 'fuel' AND city = 1\")];")
    check(0.6 <= y[1] < y[0] <= 1.6 and 0.2 < y[2] <= 0.25 and -0.25 <= y[3] < -0.2, "three hundred pushes cannot take a price past what players may move it", y)
    sql("UPDATE v4_market SET at = at - 43200 * 6")
    z = php("return [market_index('food', 1), market_pushes()[1]['food'] ?? 0];")
    check(abs(z[1]) < 0.01, "and it wears off in days", z)
    check(php("market_push('food', 1, NAN); market_push('gold', 1, 1); market_push('food', -4, 1); market_flush(); return (int)$db->value(\"SELECT COUNT(*) FROM v4_market WHERE city < 1 OR good = 'gold'\");") == 0, "nonsense is not written down")

    # ---- a shop says what it will charge, and why
    sql("DELETE FROM v4_market")
    sql("INSERT INTO v4_market (city, good, push, at) VALUES (1, 'food', 0.25, UNIX_TIMESTAMP()), (1, 'medicine', 0.25, UNIX_TIMESTAMP()), (1, 'arms', 0.25, UNIX_TIMESTAMP())")
    _, _, page = p1.get("/shops.php?shop=1")
    offers = re.findall(r"itembuy\.php\?ID=(\d+)' method='post'[^>]*>\s*<input type='hidden' name='verf' value='([^']+)' />\s*<input type='hidden' name='quoted' value='(\d+)'", page)
    moved = [(i, t, int(q)) for i, t, q in offers if int(q) > num(f"SELECT itmbuyprice FROM items JOIN shopitems ON sitemITEMID = itmid WHERE sitemID = {i}")]
    check(bool(moved) and "dearer</a>" in page and "#why" in page, "a shop charges what the city makes of it, with the reason one tap away", offers)
    if moved:
        item, verf, quoted = moved[0]
        sql("UPDATE users SET money = 1000000 WHERE userid = 2")
        _, _, out = p1.get(f"/itembuy.php?ID={item}", {"qty": 1, "verf": verf, "quoted": quoted - 1})
        check("price has just gone up" in out and num("SELECT money FROM users WHERE userid = 2") == 1000000, "a price that has gone up since the page was opened is not charged behind your back", out[-300:])
        _, _, page = p1.get("/shops.php?shop=1")
        verf = re.search(r"name='verf' value='([^']+)'", page).group(1)
        p1.get(f"/itembuy.php?ID={item}", {"qty": 1, "verf": verf, "quoted": quoted})
        check(num("SELECT money FROM users WHERE userid = 2") == 1000000 - quoted, "and the price on the page is the price paid", num("SELECT money FROM users WHERE userid = 2"))
    trip = php("$bad = []; foreach ($db->all('SELECT i.*, t.itmtypename FROM items i JOIN itemtypes t ON t.itmtypeid = i.itmtype WHERE itmbuyable = 1 AND itmbuyprice > itmsellprice') as $i) { $lo = $hi = null; foreach ([-0.25, 0.25] as $p) foreach ([-100, 100] as $v) {"
               "$db->exec('DELETE FROM v4_market'); foreach (MCC_MARKET_GOODS as $g => $_) foreach ([1, 2] as $c) $db->insert('v4_market', ['city' => $c, 'good' => $g, 'push' => $p, 'at' => time()]); market_pushes(true); $GLOBALS['mcc_living_me'] = [];"
               "foreach ([1, 2] as $c) { $b = market_buy_price($i, $c, 2); $s = market_sell_price($i, $c); $lo = min($lo ?? $b, $b); $hi = max($hi ?? $s, $s); } } if ($hi >= $lo && $i['itmbuyprice'] >= 10) $bad[] = [$i['itmname'], $lo, $hi]; } return $bad;")
    check(trip == [], "nothing bought in one city can be sold for more in another, whatever the market does", trip)
    sql("DELETE FROM v4_market")


# ------------------------------------------------------------------------------------------------- callers

def callers(p1, p2, same):
    stand()
    well()
    sql("DELETE FROM v4_callers; UPDATE v4_standing SET seeded = 0, deeds = 0 WHERE userid = 2")
    php("living_deed(2, 'hospitalise', 1, 'player3'); return 1;")
    php("living_deed(2, 'mug', 1, 'player3'); living_deed(2, 'crimes', 1); return 1;")
    row = sql("SELECT scene, about, due - UNIX_TIMESTAMP(), state FROM v4_callers WHERE userid = 2")
    check(len(row) == 1 and row[0][1] == "player3" and 0 < int(row[0][2]) <= 27 * 3600, "the first person you wrong comes back within a day, and only one is sent a day", row)
    check("lv-caller" not in p1.get("/dossier.php")[2], "nobody is shown before they arrive")

    cid = caller("wallet")
    home = p1.get("/index.php")[2]
    check("Somebody to see you" in home and "Ada Fenn" in home, "home says somebody is waiting")
    _, _, page = p1.get("/dossier.php")
    box = page[page.find("lv-caller"):page.find("</section>", page.find("lv-caller"))]
    check("The photograph" in box and "55%" in box and "15 min in hospital" in box and "The Long Table" in box, "every choice says its odds, its danger and who will mind", box)
    check("They have gone" in ready(p2, 3)(do="answer", id=cid, pick=1), "nobody can answer for somebody else")
    check("not one of the choices" in act(p1, "dossier.php", do="answer", id=cid, pick=7) and "They have gone" in act(p1, "dossier.php", do="answer", id=cid + 999, pick=1), "or make up an answer")
    sql("UPDATE users SET money = 0, jail = 5 WHERE userid = 2")
    check("until you are out" in ready(p1)(do="answer", id=cid, pick=1), "they wait while you are inside")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    stand()
    out = together(same, "dossier.php", {"do": "answer", "id": cid, "pick": 1})
    got = num("SELECT money FROM users WHERE userid = 2")
    check(sum("small notes" in x for x in out) == 1 and got == 4 * (140 + 60 * 10) and standing("street") == -4, "sold from six logins at once: paid once", (out, got, standing("street")))
    nxt = sql("SELECT scene, person, face, came_from FROM v4_callers WHERE userid = 2 AND state = 'waiting'")
    check(nxt == [["photo_bill", "Ada Fenn", "4242", str(cid)]] or [list(r) for r in nxt] == [["photo_bill", "Ada Fenn", "4242", str(cid)]], "and the same person will be back about it, once", nxt)
    check("Ada Fenn" in p1.get("/dossier.php?v=people")[2] and "Sell it to them" in p1.get("/dossier.php?v=people")[2], "it is written down on the page of people you met")

    cid = caller("taster")
    _, _, page = p1.get("/dossier.php")
    check("You would need a Doctors Bag" in page and "disabled" in page, "a choice you cannot make says what is missing")
    check("would need" in act(p1, "dossier.php", do="answer", id=cid, pick=1), "and asking for it anyway is refused")
    sql("UPDATE users SET money = 100 WHERE userid = 2")
    check("do not have" in act(p1, "dossier.php", do="answer", id=cid, pick=0) and num("SELECT money FROM users WHERE userid = 2") == 100 and num("SELECT COUNT(*) FROM v4_callers WHERE state = 'waiting'") == 1, "nor can you pay what you have not got")
    sql(f"UPDATE v4_callers SET due = due - 13 * 86400 WHERE id = {cid}")
    check("lv-caller" not in p1.get("/dossier.php")[2] and "They have gone" in ready(p1)(do="answer", id=cid, pick=2), "somebody kept waiting too long goes away")

    # every scene and every answer, both ways it can go
    sql("UPDATE users SET money = 10000000 WHERE userid = 2")
    bad = php("$bad = []; foreach (folk_scenes() as $k => $sc) foreach ($sc[4] as $i => $c) for ($t = 0; $t < 3; $t++) {"
              "$db->exec('UPDATE users SET energy = 100, brave = 50, jail = 0, hospital = 0, money = 10000000 WHERE userid = 2'); $db->exec('DELETE FROM v4_callers WHERE userid = 2');"
              "foreach (['Doctors Bag', 'Roll of Bandage'] as $n) if (!$db->value('SELECT itmid FROM items WHERE itmname = ?', [$n])) $db->insert('items', ['itmname' => $n, 'itmtype' => 1, 'itmdesc' => '', 'effect1' => '', 'effect2' => '', 'effect3' => '']);"
              "if ($t === 0) foreach (['Doctors Bag', 'Roll of Bandage'] as $n) item_add(2, (int)$db->value('SELECT itmid FROM items WHERE itmname = ?', [$n]), 1);"
              "$id = folk_send(2, $k, time() - 5, 'player3', 1, time()); $m = (int)$db->value('SELECT money FROM users WHERE userid = 2');"
              "$o = folk_answer(2, $id, $i); $GLOBALS['mcc_living_me'] = []; $st = $db->value('SELECT state FROM v4_callers WHERE id = ?', [$id]);"
              "$needs = str_contains($c[1], 'needs') || $t > 0 && str_contains($c[1], 'give:');"
              "if ($st !== 'done' && !$needs || preg_match('/[{}]/', $o)) $bad[] = [$k, $i, strip_tags($o)]; } return $bad;")
    check(bad == [], "every caller can be answered every way", bad)
    sql("DELETE FROM v4_callers")
    well()


# ------------------------------------------------------------------------------------------------- the storyline

def storyline(p1, p2, same):
    stand()
    stand(3)
    well()
    well(3)
    sql("UPDATE users SET level = 10 WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_living_weight; DELETE FROM v4_callers")
    arc = php("return living_state()['arc'];")
    out = together(same, "dossier.php", {"do": "lend", "side": "b"})
    check(sum("you were counted" in x for x in out) == 1 and num("SELECT maxenergy - energy FROM users WHERE userid = 2") == 10 and float(one("SELECT b FROM v4_living_weight WHERE userid = 2")) == 3.0, "lending a hand six times at once counts once", (out, sql("SELECT * FROM v4_living_weight"), sql("SELECT energy, maxenergy FROM users WHERE userid = 2")))
    act(p2, "dossier.php", do="lend", side="a")
    check(standing(arc["b"]) > 0 > standing(arc["a"]), "and the other side noticed")
    sql("UPDATE v4_living_weight SET b = 4000 WHERE userid = 2")
    # the month ends, and four requests notice at the same moment
    code = "$n = living_settle(gmmktime(0, 5, 0, (int)gmdate('n') + 1, 1)); return $n;"
    got = at_once([lambda: php(code) for _ in range(4)])
    h = sql("SELECT arc, ending, a, b, names, people, month FROM v4_living_history")
    check(sorted(map(str, got))[:3] == ['0', '0', '0'] and got.count(0) == 3 and len(h) == 1, "the month is settled once, whoever notices", (got, h))
    if h:
        check(h[0][0] == arc["key"] and h[0][1] == "b" and "player1" in h[0][4] and h[0][5] == "2", "the side players stood behind won, and their names are kept", h)
        check(num("SELECT COUNT(*) FROM v4_callers WHERE scene = 'thanks' AND userid = 2") == 1 and num("SELECT COUNT(*) FROM v4_callers WHERE userid = 3") == 0, "and one person is sent to thank the one who did it")
        _, _, page = p1.get("/dossier.php?v=history")
        check("viewuser.php?u=2'>player1" in page and "lv-month" in page and "2 people had a hand" in page, "the city's history names who mattered")
        s = php("return living_state();")
        check(s["arc"]["month"] != h[0][6], "and a new storyline has begun", s["arc"])


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18099))) as srv:
        p1 = login(srv, 1)
        sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_living'")      # tests/run.py holds the city off for the others
        p1.get("/index.php")                      # the first page load brings the database up to date
        p2, p3 = login(srv, 2), login(srv, 3)
        same = [p1] + [login(srv, 1) for _ in range(5)]
        calendar(p1, same + [p2, p3, login(srv, 2)])
        standings(p1, same)
        prices(p1, srv)
        callers(p1, p2, same)
        storyline(p1, p2, same)
        sql("UPDATE settings SET conf_value = 'off' WHERE conf_name = 'engine_living'")
        stand(law=90, old=-90)
        check(php("return [market_index('fuel', 2), bonus_percent(2, 'jail_time'), bonus_percent(2, 'crime_pay'), living_police(1, 2)];") == [1, 0, 0, 1] and p1.get("/dossier.php")[0] == 200, "switched off, the city goes on and leaves every price and wage alone")
        sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_living'")
        year = subprocess.run(["php", os.path.join(ROOT, "tools/dev/living_year.php"), "--quick"], capture_output=True, text=True, cwd=ROOT)
        check(year.returncode == 0 and "BAD" not in year.stdout, "a made-up year stays within bounds (tools/dev/living_year.php)", year.stdout[-400:] + year.stderr[-200:])
        srv.log.flush()
        log = open(srv.log.name, encoding="latin-1").read()
        bad = [x for x in log.splitlines() if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)", x)]
        check(not bad, "no PHP errors were logged", bad[:3])
    print(f"\n{failed} FAILED" if failed else "\nThe living city: all good.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
