#!/usr/bin/env python3
"""The kind of person your character is: what the city goes by, how slowly it moves, habits, names, words of one's own, the card, the lines on results, and that none of it does anything."""
import json
import os
import re
import subprocess
import sys
import threading
import zlib

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
BAD = r"(?:Warning|Notice|Fatal error|Deprecated|Parse error)\b.{0,160}"
T = 1_767_787_200                      # a day like any other, for everything that is worked out


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


def login(srv, name, word):
    s = Session(srv.base)
    s.login(name, word)
    return s


def php(code):
    """run a few lines inside the game; what they return, from JSON"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + "echo '<<<' . json_encode((function () { global $db;" + code + "})());", capture_output=True, text=True, cwd=ROOT)
    out = r.stdout + r.stderr
    try:
        return json.loads(out.split("<<<", 1)[1])
    except (IndexError, ValueError):
        return "BROKEN " + out[-700:]


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), [None] * len(jobs)

    def run(i, f):
        gate.wait()
        out[i] = f()
    ts = [threading.Thread(target=run, args=x) for x in enumerate(jobs)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", m[0])).strip() if m else ""


def token(s, do):
    m = re.search(rf"<form action='nature.php\?do={do}'.*?name='verf' value='([^']+)'", s.get("/nature.php")[2], re.S)
    return m[1] if m else "none"


def act(s, do, **post):
    return said(s.get(f"/nature.php?do={do}", {"do": do, **post, "verf": token(s, do)})[2])


def row(who=2):
    r = sql(f"SELECT `lead`, beside, alias, walk, motto, `catch`, `win`, `lose`, offer, hidden FROM v4_nature WHERE userid = {who}")
    return dict(zip(("lead", "beside", "alias", "walk", "motto", "catch", "win", "lose", "offer", "hidden"), r[0])) if r else None


def clean():
    for t in ("v4_nature", "attacklogs", "v3_loans", "events", "blacklist", "preports", "v4_talk_reports", "v4_fights"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM v3_progress WHERE userid IN (2, 3, 4); DELETE FROM v3_ledger WHERE userid IN (2, 3, 4)")
    sql(f"UPDATE users SET gang = 0, jail = 0, hospital = 0, hp = maxhp, energy = maxenergy, brave = maxbrave, attacking = 0, location = 1, laston = {NOW}, level = 10, mailban = 0, forumban = 0, fedjail = 0 WHERE userid IN (2, 3, 4)")


def a_life():
    """somebody who lets people go, gets away from the police and sends money to friends"""
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'chases', 40), (2, 'cars_stolen', 30), (2, 'gym', 300), (2, 'crimes', 640), (2, 'fights_won', 50)")
    sql(f"SET sql_mode = ''; INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) SELECT 2, 3, 'won', {NOW} - seq * 3000, -2, '' FROM seq_1_to_45")
    sql(f"INSERT INTO v3_ledger (userid, wallet, delta, at, page, note) SELECT 2, 'money', -100, {NOW} - seq * 9000, 'sendcash.php', '' FROM seq_1_to_6")


def the_words():
    print("\nthe words")
    r = php("""
        $k = nature_words('kinds'); $h = nature_words('habits'); $s = nature_words('said'); $l = nature_words('lines'); $bad = [];
        $poles = array_merge(...array_values(MCC_NATURE_AXES)); $n = 0;
        foreach ($poles as $i => $a) { foreach ($poles as $j => $b) { if ($i < $j && nature_axis($a) !== nature_axis($b)) { $n++; if (!isset($k['pairs']["$a.$b"])) { $bad[] = "$a.$b"; } if (nature_says($a, $b) !== nature_says($b, $a)) { $bad[] = "order $a.$b"; } } } }
        foreach ($poles as $p) { if (count($k['poles'][$p]) !== 5 || !isset(MCC_NATURE_ANIMALS[$k['poles'][$p][2]])) { $bad[] = $p; } foreach (['crime', 'fight', 'work'] as $w) { if (count($l[$p][$w] ?? []) < 3) { $bad[] = "$p.$w"; } } }
        foreach ($h as $key => $x) { if (!isset(MCC_NATURE_SIGNS[$x[2]]) || ui_icon($x[1]) === ui_icon('no-such-icon') || !in_array($x[0], ['good', 'bad', 'odd'], true) || count($x) !== 9) { $bad[] = "habit $key"; } }
        foreach ($s['names'] as $key => $x) { if (!isset(MCC_NATURE_SIGNS[$x[1]]) || strlen($key) > 16 || ($x[4] !== '' && !in_array($x[4], $poles, true))) { $bad[] = "name $key"; } }
        foreach (['walk', 'motto', 'catch', 'win', 'lose'] as $w) { foreach ($s[$w] as $key => $x) { if (strlen($key) > 14 || $key === 'own' || ($x[0] !== '' && !in_array($x[0], $poles, true))) { $bad[] = "$w $key"; } } }
        $quiet = array_values(array_intersect(array_keys(MCC_NATURE_SIGNS), array_merge(array_keys((array)MCC_QUIET_COUNTERS), array_filter((array)MCC_QUIET_COUNTERS, 'is_string'))));
        $all = file_get_contents('engine/nature/kinds.php') . file_get_contents('engine/nature/habits.php') . file_get_contents('engine/nature/said.php') . file_get_contents('engine/nature/lines.php');
        return [$bad, $n, count($k['pairs']), $quiet, preg_match('/[^\\x00-\\x7f]|mdash/', $all)];""")
    check(r[:3] == [[], 84, 84], "every two natures that can meet have a sentence, whichever leads, and every habit, name and saying is made of things that exist", r)
    check(r[3] == [] and r[4] == 0, "nothing goes by the counters that nobody else is shown", r)
    code = subprocess.run(["grep", "-rlE", r"nature_(of|open|settle|read|lock|kind|step)\(|v4_nature", "--include=*.php", ROOT], capture_output=True, text=True).stdout.split()
    code = sorted(os.path.relpath(f, ROOT) for f in code)
    check(code == ["engine/mods/Nature.php", "engine/mods/NatureView.php", "engine/schema/405-nature.php"], "no rule anywhere else asks what somebody's nature is", code)


def slowly():
    print("\nhow it moves")
    r = php("""
        $s = nature_step(nature_blank(), ['hospital' => 60, 'gamble' => 40], 30, 0, true); $out = [nature_kind($s['v'])];
        $day = $s; $most = 0;
        $day = nature_step($s, ['leave' => 5000, 'give' => 5000], 10, 1); foreach ($day['v'] as $a => $x) { $most = max($most, abs($x - $s['v'][$a])); }
        $out[] = $most; $out[] = nature_kind($day['v'], ...$out[0]);
        $when = 0; $kind = $out[0]; $t = $s; for ($d = 1; $d <= 60; $d++) { $t = nature_step($t, ['leave' => 6], 30, 1); $kind = nature_kind($t['v'], ...$kind); if (!$when && $kind[0] === 'soft') { $when = $d; } } $out[] = $when;
        for ($d = 0; $d < 200; $d++) { $t = nature_step($t, [], 0, 1); } $out[] = nature_kind($t['v'], ...$kind);
        $out[] = nature_kind(['heart' => 14.9, 'nerve' => 0]); $out[] = nature_kind(['heart' => 30, 'nerve' => -33], 'soft', 'wary'); $out[] = nature_kind(['heart' => 30, 'nerve' => -36], 'soft', 'wary');
        return $out;""")
    check(r[0][0] == "hard" and r[1] <= 9.001 and r[2][0] == "hard", "somebody hard who is kind for one day, however kind, is still hard", r)
    check(7 <= r[3] <= 40, f"kept up, it turns after {r[3]} days")
    check(r[4] == ["", ""], "and after a long time of nothing at all, nobody is sure any more", r[4])
    check(r[5] == ["", ""] and r[6] == ["soft", "wary"] and r[7] == ["wary", "soft"], "a slight lean says nothing, and one trait takes another's place only when it is clearly stronger", r[5:])
    r = php(f"""
        [$c, $h, $new, $off] = nature_habits([], [], ['gym' => 5000], 0, {T}); $k = $new; $days = 0;
        while ($h && $days < 90) {{ [$c, $h, , $off] = nature_habits($c, $h, [], 1, {T} + ++$days * 86400); }}
        $all = array_fill_keys(array_keys(MCC_NATURE_SIGNS), 99999); [, $many] = nature_habits([], [], $all, 0, {T}); $n = [count($many)]; for ($i = 0; $i < 6; $i++) {{ [$c2, $many] = nature_habits($c2 ?? [], $many, $all, 1, {T}); $n[] = count($many); }}
        return [$k, $days, $off, $c, $n];""")
    check(len(r[0]) >= 1 and set(r[2]) <= set(r[0]) and 7 <= r[1] <= 30, f"a habit is picked up from doing it, and gone {r[1]} days after the last time, however often it was", r)
    check(max(r[4]) == 7 and r[4][0] == 3, "nobody has more than seven, and nobody gets more than three at once", r)


def the_page(srv, a, b):
    print("\nthe page, for somebody new and somebody known")
    clean()
    page = a.get("/nature.php")[2]
    r = row()
    check(not re.search(BAD, page) and r["lead"] == "" and f"<h4>{php('return nature_title(\'\');')}</h4>" in page, "somebody who has done nothing is told so, and it is not an empty page", r)
    check("na-pegs" not in page and "na-offer" not in page and page.count("class='na-scale") == 7, "no habits, no name, seven scales")
    clean()
    a_life()
    quiet = b.get("/viewuser.php?u=2")[2]
    check("na-card" not in quiet and one("SELECT COUNT(*) FROM v4_nature") == "0", "nothing hangs on a profile whose owner has never looked, and looking at them makes nothing")
    page = a.get("/nature.php")[2]
    r = row()
    check({r["lead"], r["beside"]} & {"soft", "bold"} and r["lead"] != "" and not re.search(BAD, page), "somebody who lets people go and outruns the police is known for that", r)
    check("<b>45</b> people let walk home" in page and "<b>40</b> chases got away from" in page and "<b>6</b> times money was sent to somebody" in page, "and the page says what gave it away, with the true figures")
    check("na-pegs" in page and "na-offer" in page and r["offer"] != "", "habits hang on the pegs, and there is a name", r)
    queries = num("SELECT COUNT(*) FROM v4_nature")
    state = one("SELECT state FROM v4_nature WHERE userid = 2")
    a_more = "INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'cases', 900)"
    sql(a_more)
    a.get("/nature.php")
    check(queries == 1 and one("SELECT state FROM v4_nature WHERE userid = 2") == state, "looking again within the hour looks at nothing again")
    card = b.get("/viewuser.php?u=2")[2]
    title = re.search(r"class='na-who'>.*?<h4>(.*?)</h4>", page, re.S)[1]
    check("na-card" in card and f"<h4>{title}</h4>" in card, "it is on the profile, for others to read", title)
    inside = re.search(r"<section class='na-card'.*?</section>", card, re.S)[0]
    check("walk home" not in inside and "sent to somebody" not in inside and "na-offer" not in inside, "but not the reasons, nor a name that has not been answered")
    act(a, "show", hidden=1)
    check("na-card" not in b.get("/viewuser.php?u=2")[2] and "na-hint" in a.get("/viewuser.php?u=2")[2] and php("return nature_of(2);") is None, "taken off, it is gone for everybody, and only its owner is told where it went")
    act(a, "show", hidden=0)
    check("na-card" in b.get("/viewuser.php?u=2")[2] and php("return nature_of(2);")["title"] == title, "and back again")
    # several at once
    sql("UPDATE v4_nature SET settled = settled - 90000, state = JSON_SET(state, '$.fight', 0, '$.n.leave', 0)")
    together([lambda: php("nature_settle(2); return 1;") for _ in range(6)])
    n = json.loads(one("SELECT state FROM v4_nature WHERE userid = 2"))["n"]["leave"]
    check(n == 45, "six at once read the books once", n)
    sql("DELETE FROM v4_nature")
    r = together([lambda: php("return nature_settle(2)['lead'];") for _ in range(6)])
    check(len(set(r)) == 1 and r[0] and "BROKEN" not in r[0] and num("SELECT COUNT(*) FROM v4_nature") == 1, "and six first looks at once make one row, and agree", r)


def names(a, a2):
    print("\nwhat they call you")
    a.get("/nature.php")
    offer = row()["offer"]
    check(offer != "", "there is a name to answer")
    r = act(a, "name", name="steeple" if offer != "steeple" else "hatstand", answer="wear")
    check("Nothing has changed" in r and row()["alias"] == "" and row()["offer"] == offer, "a name that nobody has offered cannot be worn by asking for it", r)
    r = php("return nature_wear(2, '%s');" % ("hatstand" if offer != "hatstand" else "steeple"))
    check("Nobody has ever called you that" in str(r) and row()["alias"] == "", "nor taken from the list", r)
    r = said(a.get("/nature.php?do=name", {"do": "name", "name": offer, "answer": "wear", "verf": "x"})[2])
    check(row()["alias"] == "", "nor any of it from another site", r)
    ta, tb = token(a, "name"), token(a2, "name")
    r = together([lambda s=s, t=t, w=w: said(s.get("/nature.php?do=name", {"do": "name", "name": offer, "answer": w, "verf": t})[2]) for s, t, w in ((a, ta, "wear"), (a2, tb, "no"))])
    named = json.loads(one("SELECT named FROM v4_nature WHERE userid = 2"))
    check(sum("Nothing has changed" in x for x in r) == 1 and list(named) == [offer] and (row()["alias"] == offer) == (named[offer]["2"] == 1), "yes and no in two windows at once: one of them counts", [r, row(), named])
    act(a, "wear", name=offer)
    check(row()["alias"] == offer, "one that was refused can be worn later")
    act(a, "wear", name="")
    check(row()["alias"] == "" and row()["offer"] == "", "and taken off")
    php("$n = nature_settle(2, time() + 2 * 86400, 0); return 1;")
    check(row()["offer"] == "", "the city does not think of another on the next day")
    r = php("$n = nature_settle(2, time() + 4 * 86400, 0); return [$n['offer'], $n['named']];")
    check(r[0] != offer and r[0] != "" and list(r[1]) == [offer], "after a few it does, and never the same one", r)
    sql("DELETE FROM events")
    php("$n = nature_settle(2, time() + 5 * 86400, 0); return 1;")
    check(num("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%call you%'") == 0, "nobody is told twice of one name")


def words(srv, a, a2, b, staff):
    print("\nwords of one's own")
    pick = dict(walk="", motto="", catch="", win="", lose="")
    lists = php("""$s = nature_words('said'); $r = nature_lock(2, 1); $o = []; foreach (['walk', 'motto', 'catch', 'win', 'lose'] as $w) { $o[$w] = ['', '']; foreach ($s[$w] as $k => $x) { $o[$w][nature_open_to($s[$w], $k, $r) ? 0 : 1] = $k; } } return $o;""")
    for what in pick:
        r = act(a, "words", **{**pick, what: lists[what][1]})
        check("Not kept" in r and row()[what] == "", f"{what}: one that comes with being somebody else is refused", r)
    r = act(a, "words", **{**pick, "walk": "no_such", "catch": "'--"})
    check("Not kept" in r and row()["walk"] == "", "so is one that is on no list")
    r = act(a, "words", **{k: v[0] for k, v in lists.items()})
    now = row()
    check("That is you" in r and all(now[k].lstrip("=") == v[0] for k, v in lists.items()), "what is open to them is kept", [r, now])
    sql("UPDATE v4_nature SET `lead` = '', beside = '', settled = UNIX_TIMESTAMP() WHERE userid = 2")
    r = act(a, "words", **{k: v[0] for k, v in lists.items()})
    check("That is you" in r and row()["walk"] == lists["walk"][0], "and stays theirs when they turn into somebody else")
    nasty = "<script>alert('x')</script> & \"so\""
    r = act(a, "words", **{**pick, "catch": "own", "own_catch": nasty})
    mine, theirs = a.get("/nature.php")[2], b.get("/viewuser.php?u=2")[2]
    check("That is you" in r and all("<script>alert" not in p and "&lt;script&gt;alert" in p for p in (mine, theirs)), "whatever somebody writes is shown as they wrote it, and does nothing", r)
    check(re.search(r"name='own_catch'[^>]* value='&lt;script&gt;alert\((?:&#0?39;|&apos;)x", mine) is not None, "also inside the field that it can be changed in")
    act(a, "words", **{**pick, "catch": "own", "own_catch": "Na\u00efve, \u043d\u0435\u0442 \U0001F600 and all"})
    check("BROKEN" not in str(php("return nature_of(2);")) and not re.search(BAD, a.get("/nature.php")[2]), "letters from anywhere are taken or left out, and break nothing", row()["catch"])
    before = row()["catch"]
    for text, why in (("a", "Say something"), ("  ", "Say something"), ("x" * 71, "71 characters"), ("Come to www.example.test tonight", "web address"), ("=ab", "Say something")):
        r = act(a, "words", **{**pick, "catch": "own", "own_catch": text})
        check(why in r and row()["catch"] == before, f"{text[:20]!r} is not taken, and the old one stays", r)
    act(a, "words", **{**pick, "catch": "own", "own_catch": "=" + lists["catch"][1]})
    check(not row()["catch"].startswith("="), "one of ours cannot be had by typing its key", row()["catch"])
    sql("UPDATE v4_nature SET wrote = 9, wrote_day = FLOOR(UNIX_TIMESTAMP() / 86400) WHERE userid = 2")
    ta, tb = token(a, "words"), token(a2, "words")
    r = together([lambda s=s, t=t, i=i: said(s.get("/nature.php?do=words", {"do": "words", **pick, "catch": "own", "own_catch": f"Window {i} says so", "verf": t})[2]) for i, (s, t) in enumerate(((a, ta), (a2, tb)))])
    check(sum("That is you" in x for x in r) == 1 and sum("Tomorrow" in x for x in r) == 1, "the last change of the day, from two windows at once: one of them", r)
    sql("UPDATE v4_nature SET wrote = 0; UPDATE users SET mailban = 3 WHERE userid = 2")
    keep = row()["catch"]
    r = act(a, "words", **{**pick, "catch": "own", "own_catch": "Let me talk"})
    r2 = act(a, "words", **{**pick, "catch": "own", "own_catch": keep, "walk": "" })
    check("banned from writing" in r and row()["catch"] == keep and "That is you" in r2, "whoever may not write in the chat may not write here, and what they have stays", [r, r2])
    sql("UPDATE users SET mailban = 0 WHERE userid = 2")

    page = b.get("/nature.php?u=2")[2]
    tk = re.search(r"name='tk' value='([^']+)'", page)[1]
    check(keep in page and "Take it out" not in page, "others can read what was written, and report it")
    r = said(b.get("/nature.php?u=2", {"do": "strike", "tk": tk})[2])
    check("Only staff" in r and row()["catch"] == keep, "but not take it out", r)
    b.get("/nature.php?u=2", {"do": "report", "tk": "x"})
    check(num("SELECT COUNT(*) FROM preports") == 0, "a report from another site is none")
    together([lambda: b.get("/nature.php?u=2", {"do": "report", "tk": tk}) for _ in range(3)])
    check(num("SELECT COUNT(*) FROM preports WHERE prKIND = 'nature' AND prREPORTED = 2 AND prREPORTER = 3") == 1 and keep in one("SELECT prTEXT FROM preports"), "three presses are one report, with the words in it")
    page = staff.get("/nature.php?u=2")[2]
    tk = re.search(r"name='tk' value='([^']+)'", page)[1]
    act(a, "words", **{**pick, "catch": "own", "own_catch": keep, "lose": lists["lose"][0] if php("return nature_words('said')['lose']['" + lists["lose"][0] + "'][0];") == "" else ""})
    lose = row()["lose"]
    r = said(staff.get("/nature.php?u=2", {"do": "strike", "tk": tk})[2])
    check("Taken out" in r and row()["catch"] == "" and row()["lose"] == lose and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE 'Staff have taken out%'") == 1, "staff can: only what they wrote themselves goes, and they are told", [r, row()])
    check("Nothing of their own" in b.get("/nature.php?u=2")[2] and "Nothing of their own" in b.get("/nature.php?u=999999")[2], "then there is nothing to report, as with nobody at all")
    sql("UPDATE v4_nature SET `catch` = 'Hidden words', hidden = 1 WHERE userid = 2")
    check("Hidden words" not in b.get("/nature.php?u=2")[2], "nor can words be read that are not on the profile")
    check("nature.php?u=2" not in b.get("/viewuser.php?u=2")[2], "and the profile does not speak of them")
    sql("UPDATE v4_nature SET win = 'Said over people' WHERE userid = 2")
    page, profile = b.get("/nature.php?u=2")[2], b.get("/viewuser.php?u=2")[2]
    check("Said over people" in page and "Hidden words" not in page and "nature.php?u=2" in profile and "na-card" not in profile, "what is said in a fight can be reported though the profile is bare, and the rest stays hidden")
    send = lambda s, do: said(s.get("/nature.php?u=2", {"do": do, "tk": re.search(r"name='tk' value='([^']+)'", s.get("/nature.php?u=2")[2])[1]})[2])  # noqa: E731
    sql("DELETE FROM preports; DELETE FROM v4_talk_reports")
    first = send(b, "report"), send(b, "report")
    told = one("SELECT prTEXT FROM preports")
    check("Passed to staff" in first[0] and "Not sent" in first[1] and "Said over people" in told and "Hidden words" not in told, "once, and only the words that they can have heard", [first, told])
    send(staff, "strike")
    sql("UPDATE v4_nature SET win = 'Said over people' WHERE userid = 2")
    check("Passed to staff" in send(b, "report") and num("SELECT COUNT(*) FROM preports") == 2, "words that staff took out and that come back can be reported again")
    sql("UPDATE v4_nature SET hidden = 0, win = '' WHERE userid = 2; DELETE FROM preports; DELETE FROM v4_talk_reports")


def due(where, low):
    """the first number from low on whose result is asked about"""
    return next(n for n in range(low, low + 400) if zlib.crc32(f"2|{where}|{n}".encode()) % 8 == 0)


def results(a, b):
    print("\na line that only somebody like you would get")
    clean()
    a_life()
    sql("DELETE FROM v4_nature")
    n = due("crime", 641)
    sql(f"UPDATE v3_progress SET amount = {n - 1} WHERE userid = 2 AND stat = 'crimes'")
    crime = num("SELECT crimeID FROM crimes WHERE crimeBRAVE > 0 ORDER BY crimeBRAVE, crimeID LIMIT 1")
    old = sql(f"SELECT crimePERCFORM FROM crimes WHERE crimeID = {crime}")[0][0]
    sql(f"UPDATE crimes SET crimePERCFORM = '100' WHERE crimeID = {crime}")
    page = ""
    for _ in range(40):                      # no crime is ever quite certain: the number only counts the ones that come off
        sql("UPDATE users SET brave = maxbrave, jail = 0, hospital = 0, energy = maxenergy WHERE userid = 2")
        page = a.get("/criminal.php", {"c": crime, "verf": re.search(r"name='verf' value='([^']+)'", a.get("/criminal.php")[2])[1]})[2]
        if num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'crimes'") >= n:
            break
    m = re.search(r"mo-nature.*?<span>(.*?)</span></p>", page, re.S)
    r = row()
    allowed = php("$r = nature_open($db->row('SELECT * FROM v4_nature WHERE userid = 2')); return [array_map(nature_line(...), nature_lines('crime', $r['lead'], $r['beside'], $r['habits'])), array_keys($r['said'])];")
    check(m is not None and m[1] in allowed[0] and len(allowed[1]) == 1, "a crime has one, and it is one for this nature or this habit", [n, r, allowed[1], page[-300:]])
    sql(f"UPDATE crimes SET crimePERCFORM = '{old}' WHERE crimeID = {crime}")
    ask = lambda k, extra="": php(f"global $ir; $_SESSION = []; $GLOBALS['userid'] = 2; {extra} nature_hint(2, 'crime', {k}); nature_say(); return array_keys($_SESSION['moment']['nature'] ?? []);")  # noqa: E731
    check(ask(due("crime", n + 1)) == [], "the next is hours away")
    sql("UPDATE v4_nature SET said_at = said_at - 20000 WHERE userid = 2")
    r = together([lambda: ask(due("crime", n + 1)) for _ in range(5)])
    got = [x for x in r if x]
    check(len(got) == 1 and got[0][0] not in allowed[1], "then five at once get one, and not the same as before", r)
    sql("UPDATE v4_nature SET said_at = 0 WHERE userid = 2")
    other = next(k for k in range(n, n + 50) if zlib.crc32(f"2|crime|{k}".encode()) % 8)
    check(ask(other) == [] and ask(due("crime", n), "$GLOBALS['userid'] = 3;") == [], "most results are never asked about, and nobody gets somebody else's")
    q = php("$_SESSION = []; $GLOBALS['userid'] = 2; $a = $db->num_queries; nature_hint(2, 'crime', %d); nature_say(); $b = $db->num_queries; $_SESSION = ['nature_at' => time()]; nature_hint(2, 'crime', %d); nature_say(); $c = $db->num_queries; nature_settle(2, null, 0); $d = $db->num_queries; nature_card(2, false, $db->row('SELECT ' . nature_card_sql('na') . ' FROM users AS u ' . nature_card_join('na', 'u') . ' WHERE u.userid = 2')); return [$b - $a, $c - $b, $d - $c, $db->num_queries - $d];" % (other, due("crime", n)))
    check(q[:2] == [0, 0] and q[2] <= 7 and q[3] == 1, "a result that is not asked about costs no query at all, and the card on a profile one", q)

    print("\nwhat is said over somebody, and from the floor")
    r = php("""$w = $db->row('SELECT * FROM users WHERE userid = 2'); $l = $db->row('SELECT * FROM users WHERE userid = 3');
        $o = [nature_parting($w, 3)];
        $db->exec("UPDATE v4_nature SET win = 'Mind <b>how</b> you go' WHERE userid = 2"); $o[] = nature_parting($w, 3);
        $db->insert('blacklist', ['bl_ADDER' => 3, 'bl_ADDED' => 2, 'bl_COMMENT' => '']); $o[] = nature_parting($w, 3); $db->exec('DELETE FROM blacklist'); return $o;""")
    check(r[0] == "" and "&ldquo;Mind &lt;b&gt;how&lt;/b&gt; you go&rdquo;" in r[1] and r[2] == "", "the loser is told what was said, as text, and not if they have blocked the one who said it", r)
    # a real one
    sql("INSERT IGNORE INTO v4_nature (userid) VALUES (3)")
    sql("UPDATE v4_nature SET `lose` = 'I was sitting down anyway' WHERE userid = 3")
    sql("UPDATE users SET energy = maxenergy, hp = maxhp, hospital = 0, attacking = 0, level = 10, equip_primary = 2, signedup = 1000000000 WHERE userid IN (2, 3); DELETE FROM events; DELETE FROM attacklogs")      # nobody new, whom nobody may start on
    f = lambda p, k: (re.search(rf"name='{k}' value='([^']*)'", p) or [0, ""])[1]  # noqa: E731
    post = lambda p, do, **more: a.get("/attack.php?ID=3", dict({k: f(p, k) for k in ("verf", "fight", "turn")}, do=do, **more))[2]  # noqa: E731
    page = post(a.get("/attack.php?ID=3")[2], "start")
    sql("UPDATE v4_fights SET pace = 1, d_hp = 1, kit = JSON_SET(kit, '$.a.strength', 90000000, '$.a.agility', 90000000, '$.a.guard', 90000000)")
    for _ in range(60):
        if one("SELECT state FROM v4_fights ORDER BY id DESC LIMIT 1") != "on":
            break
        page = post(a.get("/attack.php?ID=3")[2], "turn", move="strike", slot="primary")
    state = one("SELECT state FROM v4_fights ORDER BY id DESC LIMIT 1")
    page = post(a.get("/attack.php?ID=3")[2], "finish", how="leave")
    told = one("SELECT evTEXT FROM events WHERE evUSER = 3 AND evTEXT LIKE '%Mind%'")
    check("I was sitting down anyway" in page and told is not None and "&lt;b&gt;how" in told, "after a real fight both are heard, each by the other", [state, told, said(page)])


def nothing_else(a):
    print("\nit does nothing, and copes with anything")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'cases', 300) ON DUPLICATE KEY UPDATE amount = 300")
    skip = "SELECT money, crystals, bankmoney, exp, level, energy, will, brave, hp FROM users WHERE userid = 2"
    was = sql(skip), sql("SELECT strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2"), num("SELECT COUNT(*) FROM v3_ledger")
    php("nature_settle(2, time() + 40 * 86400, 0); return 1;")
    a.get("/nature.php")
    check((sql(skip), sql("SELECT strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2"), num("SELECT COUNT(*) FROM v3_ledger")) == was, "turning into somebody else moves no money, no bar and no figure")
    for state in ("NULL", "''", "'[]'", "'{\"v\":3,\"a\":{\"heart\":7},\"h\":null}'", "'not json'"):
        sql(f"UPDATE v4_nature SET state = {state}, habits = 'x', named = '[1,2]', said = '', offer = 'gone', alias = 'gone', walk = 'gone', motto = 'gone', `catch` = '=gone', settled = 0 WHERE userid = 2")
        p, v = a.get("/nature.php"), a.get("/viewuser.php?u=2")
        check(p[0] == 200 and v[0] == 200 and not re.search(BAD, p[2] + v[2]) and "na-scale" in p[2], f"a row with {state[:24]} in it and words that no longer exist opens")
    # the night of the update
    steps = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql("DROP TABLE v4_nature")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '405')}' WHERE conf_name = 'engine_schema_steps'")
    users = sql(skip)
    out = together([lambda: a.get("/nature.php")[2], lambda: Session(a.base).get("/login.php")[2]])
    after = a.get("/nature.php")[2]
    check(not any(re.search(BAD, p) for p in (*out, after)) and "na-scale" in after and num("SELECT COUNT(*) FROM v4_nature") == 1 and sql(skip) == users, "a city from before this gets its table on the first page, and nobody in it changes")


with Server(int(os.environ.get("MCC_TEST_PORT", "8821"))) as srv:
    a = login(srv, "player1", "playerpass1")
    a.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    a2, b, staff = login(srv, "player1", "playerpass1"), login(srv, "player2", "playerpass2"), login(srv, "admin", "adminpass1")
    staff.get("/index.php")
    the_words()
    slowly()
    the_page(srv, a, b)
    names(a, a2)
    words(srv, a, a2, b, staff)
    results(a, b)
    nothing_else(a)
    clean()

print(f"\n{'all good' if not failed else str(failed) + ' failed'}")
sys.exit(1 if failed else 0)
