#!/usr/bin/env python3
"""What has just been won is shown once, with what won it: medals, honours, the front page, the reporter's call, and a player's own bests.

    MCC_TEST_PORT=12800 python3 tests/v4/up_moment.py        (wipes the editions and the Wire of the game it is run in)
"""
import concurrent.futures as cf
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "12800"))
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE|Something broke)"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def php(code):
    """run something inside the game, with player1 (2) at the keyboard. What it returns comes back as JSON"""
    head = "$MCC_BOOT='public';$_SERVER['SCRIPT_NAME']='/x.php';require 'engine/boot.php';global $db,$ir,$userid;$_SESSION=[];$userid=2;$ir=$db->row('SELECT * FROM users WHERE userid=2');"
    p = subprocess.run(["php", "-r", head + "$r=(function(){global $db,$ir,$userid;" + code + "})();echo \"\\n@@\",json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE);"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    if "@@" not in p.stdout:
        raise RuntimeError((p.stdout + p.stderr)[-900:])
    return json.loads(p.stdout.rsplit("@@", 1)[1])


def together(calls):
    with cf.ThreadPoolExecutor(len(calls)) as pool:
        return [f.result() for f in [pool.submit(c) for c in calls]]


def log_in(srv, user, password):
    s = Session(srv.base)
    ok, detail = s.login(user, password)
    if not ok:
        raise SystemExit(f"FAIL  {user} cannot log in: {detail}")
    return s


def form(page, has):
    """the hidden fields of the form that holds this"""
    for f in re.findall(r"<form\b.*?</form>", page, re.S):
        if has in html.unescape(f):
            return {k: html.unescape(v) for k, v in re.findall(r"<input type='hidden' name='([^']+)' value='([^']*)'", f)}
    return {}


def won(who, *keys, ago=0):
    for k in keys:
        sql(f"REPLACE INTO v3_achievements (userid, ach, earned, told) VALUES ({who}, '{k}', UNIX_TIMESTAMP() - {ago}, 0)")
    sql(f"UPDATE users SET new_events = new_events + 1 WHERE userid = {who}")


def quiet():
    """nothing waiting for anybody"""
    sql("UPDATE v3_achievements SET told = 1")
    sql("UPDATE v4_courier_cuts SET told = 1")


MEDAL = "class='moment mo-medal'"
FRONT = "class='moment mo-front'"
with Server(PORT) as srv:
    p1, p2, p3 = (log_in(srv, f"player{n}", f"playerpass{n}") for n in (1, 2, 3))
    # every medal the setting up could win is won and told already, so that only what is staged here turns up
    sql("UPDATE users SET level = 10, exp = 0, money = 100000, energy = 100, maxenergy = 100, will = 100, maxwill = 100, hp = maxhp, hospital = 0, jail = 0, fedjail = 0 WHERE userid < 5")
    sql("REPLACE INTO v3_achievements (userid, ach, earned) VALUES " + ",".join(f"({u}, 'level_{n}', 1)" for u in (2, 3, 4) for n in (5, 10)))
    for s in (p1, p2, p3):
        s.get("/gym.php")
        s.get("/gym.php")
    quiet()

    # ---- a medal, with the result that won it
    sql("DELETE FROM v3_progress WHERE userid = 2 AND stat = 'gym'")
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'gym', 99)")
    page = p1.get("/gym.php")[2]
    check(MEDAL not in page and "css/moment.css" not in page, "a page with nothing to say does not even load the styles")
    before = num("SELECT money FROM users WHERE userid = 2")
    r = p1.get("/gym.php", {**form(page, "name='stat'"), "stat": "Strength", "amnt": "1"})[2]
    check(r.count(MEDAL) == 1 and "Gym Member" in r and "href='merits.php'" in r and r.index("data-outcome='win'") < r.index(MEDAL), "a medal is shown on the page that won it, after the result, with the way to the merit", re.findall(r"data-outcome='\w+'.{0,300}", r, re.S))
    check(num("SELECT COUNT(*) FROM v3_achievements WHERE userid = 2 AND ach = 'gym_100' AND told = 1") == 1 and num("SELECT money FROM users WHERE userid = 2") == before + 1000, "it paid what it always paid, once")
    check(MEDAL not in p1.get("/gym.php")[2] and MEDAL not in p1.get("/index.php")[2], "and is not shown again")
    check(len(re.findall(r"class='mo-line'", r)) == 0, "one training is not a new level of the honour")
    want = php("$n=1100;while(honour_level('gym',$n+1)===honour_level('gym',$n))$n++;return [honour_level('gym',$n),honour_level('gym',$n+1),$n];")
    sql(f"UPDATE v3_progress SET amount = {want[2]} WHERE userid = 2 AND stat = 'gym'")
    sql("REPLACE INTO v3_achievements (userid, ach, earned) VALUES (2, 'gym_1000', 1)")
    r = p1.get("/gym.php", {**form(p1.get("/gym.php")[2], "name='stat'"), "stat": "Strength", "amnt": "1"})[2]
    line = " ".join(re.findall(r"<p class='mo-line'>.*?</p>", r, re.S))
    check(want[1] == want[0] + 1 and f"level {want[1]}</b>" in line and MEDAL not in r, "an honour that goes up is one line, and no card", (want, line))
    check(f"level {want[1]}</b>" not in p1.get("/gym.php")[2], "said once")

    # ---- won while they were away, in two windows, and by a page nobody has looked at
    won(2, "crimes_10")
    r = php("$_SERVER['HTTP_X_MCC_AHEAD']='1';$ir['new_events']=9;ob_start();echo '<div class=\"page\"><center>';moment_page();$a=ob_get_clean();unset($_SERVER['HTTP_X_MCC_AHEAD']);return [$a,(int)$db->value(\"SELECT told FROM v3_achievements WHERE userid=2 AND ach='crimes_10'\")];")
    check(MEDAL not in r[0] and r[1] == 0, "a page fetched ahead does not use it up", r)
    windows = [log_in(srv, "player1", "playerpass1") for _ in range(4)]
    won(2, "crimes_10")
    pages = together([lambda s=s: s.get("/explore.php")[2] for s in windows])
    seen = sum(p.count(MEDAL) for p in pages)
    check(seen <= 1 and seen + sum(s.get("/explore.php")[2].count(MEDAL) for s in windows) + p1.get("/explore.php")[2].count(MEDAL) <= 1 and num("SELECT told FROM v3_achievements WHERE userid = 2 AND ach = 'crimes_10'") == 1, "four windows at once: it is shown once at the most", [p.count(MEDAL) for p in pages])
    won(2, "crimes_10", "crimes_100")
    r = p1.get("/explore.php")[2]
    check(r.count(MEDAL) == 1 and "Two medals" in r and "$11,000" in r and "5 gold" in r and "2 merits" in r, "several at once are one card, with the sum of what they paid", re.findall(MEDAL + ".{0,1500}", r, re.S))
    won(2, "crimes_1000", ago=20 * 86400)
    check(MEDAL not in p1.get("/explore.php")[2] and num("SELECT told FROM v3_achievements WHERE userid = 2 AND ach = 'crimes_1000'") == 1, "what is weeks old is not news")
    won(3, "crimes_10")
    check(MEDAL not in p1.get("/explore.php")[2] and MEDAL in p2.get("/explore.php")[2], "nobody is shown somebody else's")

    # ---- the reporter rings
    BIG, SMALL = "pulled off the Fish Market job with 2 others and got away with $900,000", "reached level 3"
    for t in ("v4_wire", "v4_courier_calls", "v4_courier_cuts", "v4_courier", "v4_souls_news", "v4_living_log", "v4_small_ads", "attacklogs", "v4_track_races", "v4_law_cases"):
        sql(f"DELETE FROM {t}")
    sql("DELETE FROM v4_phone_msgs WHERE who = 'press'")
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    res = num("SELECT userid FROM users WHERE userid > 4 LIMIT 1")
    if res == 0:
        sql("SET SESSION sql_mode = ''; INSERT INTO users (username, login_name, userpass, email, level, user_level, location) VALUES ('Old Mossop (resident)', 'oldmossop', '', 'm@example.invalid', 3, 1, 1)")
        res = num("SELECT MAX(userid) FROM users")
    else:
        sql(f"UPDATE users SET username = 'Old Mossop (resident)', user_level = 1 WHERE userid = {res}")
    sql("UPDATE users SET fedjail = 1 WHERE userid = 4")
    php("$db->exec(\"INSERT INTO v3_perks (userid, perk, value, bought) VALUES (3, 'unnamed', '1', 1)\");return 1;")
    r = php(f"return [press_ring(2,'{SMALL}'),press_ring(3,'{BIG}'),press_ring(4,'{BIG}'),press_ring({res},'{BIG}'),press_ring(0,'{BIG}'),(int)$db->value('SELECT COUNT(*) FROM v4_courier_calls')];")
    check(r == [False] * 5 + [0], "she does not ring over nothing, nor somebody who asked to be left out, nor a prisoner, a resident or nobody", r)
    r = together([lambda: php(f"return press_ring(2,'{BIG}');") for _ in range(5)])
    check(r.count(True) == 1 and num("SELECT COUNT(*) FROM v4_courier_calls") == 1 and num("SELECT COUNT(*) FROM v4_phone_msgs WHERE who = 'press'") == 1, "five big things at once: she rings once", r)
    page = p1.get("/phone.php")[2]
    f = form(page, "What do you tell her?")
    words = php("return press_words(press_call(2));")
    check("The night desk is on the line" in page and "Fish Market" in page and all(html.escape(words[k], quote=False) in html.unescape(page) for k in ("ask", "proud", "sly")) and "<textarea" not in re.search(r"<section class='press'.*?</section>", page, re.S).group(0), "the phone has her question and three answers, and nothing to type in", words)
    check(num("SELECT COUNT(*) FROM v4_phone_msgs WHERE who = 'press' AND seen = 0") == 0, "and stops ringing")
    r = p1.get("/phone.php?do=press", {**f, "say": "rude"})[2]
    check(num("SELECT COUNT(*) FROM v4_courier_calls WHERE said <> ''") == 0, "an answer that is not on the list is not taken")
    r = p1.get("/phone.php?do=press", {"day": f["day"], "verf": "x", "say": "sly"})[2]
    check(num("SELECT COUNT(*) FROM v4_courier_calls WHERE said <> ''") == 0, "nor one from another site")
    r = p1.get("/phone.php?do=press", {**form(p1.get("/phone.php")[2], "What do you tell her?"), "day": "2001-01-01", "say": "sly"})[2]
    check("gone to print" in r and num("SELECT COUNT(*) FROM v4_courier_calls WHERE said <> ''") == 0, "nor one for a paper that is out")
    r = together([lambda k=k: php(f"return press_answer(2,'{f['day']}','{k}');") for k in ("proud", "sly", "none", "sly")])
    said = one("SELECT said FROM v4_courier_calls")
    check(sum("She writes it down" in x for x in r) == 1 and said in ("proud", "sly", "none"), "four answers at once: the first stands", r)
    page = p1.get("/phone.php")[2]
    check("For tomorrow" in page and "What do you tell her?" not in page, "and it is not asked twice")

    # ---- it is printed, and those on the front are told
    p1.get("/index.php")
    today = one("SELECT day FROM v4_courier") or php("return date('Y-m-d');")
    noon = php(f"return strtotime('{today}') - 43200;")
    sql("UPDATE users SET fedjail = 0 WHERE userid = 4")
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    for who, text in ((2, BIG), (3, "led The Late Tram to war with The Quiet Men"), (res, "broke out of jail with 90 minutes still to serve"), (4, SMALL)):
        sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('event', {who}, 1, '{text}', {noon})")
    # and two of the city's own, so that the front has no place left for the small one, whatever the shares did that day
    for kind, text in (("event", "Owned by nobody you know, Slow Boat has won the Harbour Cup"), ("heist", "Persons unknown tried to rob the night mail and went home with nothing")):
        sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('{kind}', 0, 1, '{text}', {noon})")
    sql("DELETE FROM v4_courier_calls")
    sql(f"INSERT INTO v4_courier_calls (userid, day, kind, weight, text, at, said) VALUES (2, '{today}', 'heist', 70, '{BIG}', 1, 'sly'), (4, '{today}', 'level', 40, '{SMALL}', 1, 'none')")
    quote = php("return press_words($db->row('SELECT * FROM v4_courier_calls WHERE userid = 2'))['sly'];")

    def anew():
        sql("DELETE FROM v4_courier")
        sql("DELETE FROM v4_courier_cuts")
        sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_courier_day'")

    anew()
    quiet()
    ev = {u: num(f"SELECT COUNT(*) FROM events WHERE evUSER = {u} AND evTEXT LIKE '%see=cuttings%'") for u in (2, 3, 4, res)}
    together([lambda: php(f"return courier_make('{today}');") for _ in range(4)])
    got = {u: num(f"SELECT COUNT(*) FROM events WHERE evUSER = {u} AND evTEXT LIKE '%see=cuttings%'") - ev[u] for u in (2, 3, 4, res)}
    cuts = sql("SELECT userid, slot FROM v4_courier_cuts ORDER BY userid")
    check(num("SELECT COUNT(*) FROM v4_courier") == 1 and got == {2: 1, 3: 1, 4: 0, res: 0} and [int(c[0]) for c in cuts] == [2, 3], "four make the paper at once: each player on the front is told once, and nobody else is", (got, cuts))
    data = json.loads(one("SELECT data FROM v4_courier"))
    piece = " ".join(next(s for s in [data["lead"], *data["seconds"]] if s["t"] == "heist")["p"])
    check(quote in piece and "[[p:2]]" in piece, "what they said is printed with the story", piece)
    everything = json.dumps(data)
    check(everything.count(json.dumps(quote)[1:-1]) == 1 and all("[[p:4]]" in x[1] for x in data["said"]) and SMALL not in " ".join(s["t"] for s in data["seconds"]), "once, and not again in the list at the back", data["said"])
    windows = [log_in(srv, "player2", "playerpass2") for _ in range(3)]
    pages = together([lambda s=s: s.get("/explore.php")[2] for s in windows])
    seen = sum(p.count(FRONT) for p in pages)
    check(seen <= 1 and FRONT not in p2.get("/explore.php")[2] and num("SELECT told FROM v4_courier_cuts WHERE userid = 3") == 1, "the piece is shown once, whichever window", [p.count(FRONT) for p in pages])
    won(2, "crimes_10")
    a, b, c = (p1.get("/explore.php")[2] for _ in range(3))
    check((MEDAL in a, FRONT in a, MEDAL in b, FRONT in b, FRONT in c) == (True, False, False, True, False) and "Fish Market" in b, "one card a page: the medal first, the paper on the next, and then nothing", [(MEDAL in x, FRONT in x) for x in (a, b, c)])
    check(not re.search(BAD, a + b), "whole pages", re.findall(BAD + ".{0,200}", a + b))
    check("It is with your cuttings" in p1.get("/newspaper.php")[2] and "np-you" not in p3.get("/newspaper.php")[2], "the paper says so to a reader who is in it")

    # ---- the cuttings
    page = p1.get("/newspaper.php?see=cuttings")[2]
    check(page.count("class='cut'") == 1 and quote.split(".")[0] in html.unescape(page), "the cutting is kept, as it was printed")
    check("nothing in the envelope" in p3.get("/newspaper.php?see=cuttings")[2], "and somebody who was not in it has none")
    p1.get("/newspaper.php?see=cuttings", form(page, "Pin it to my profile"))
    check("cut-pinned" in p3.get("/viewuser.php?u=2")[2] and "cut-pinned" not in p3.get("/viewuser.php?u=3")[2], "one can be pinned to the profile, for anybody to read")
    r = php(f"$a=cutting_pin(4,'{today}');$db->exec(\"INSERT INTO v4_courier_cuts (userid,day,told) VALUES (2,'2001-01-01',1)\");$b=cutting_pin(2,'2001-01-01');return [$a,$b,(int)$db->value('SELECT COUNT(*) FROM v4_courier_cuts WHERE userid=2 AND pinned=1')];")
    check(r == [False, True, 1], "one at a time, and only their own", r)
    php(f"cutting_pin(2,'{today}');courier_unname(2,true);return 1;")
    check("cut-pinned" not in p3.get("/viewuser.php?u=2")[2], "not while they have asked not to be named")
    php("courier_unname(2,false);return 1;")
    php(f"return courier_strike('{today}','player1');")
    page = p1.get("/newspaper.php?see=cuttings")[2]
    check("cut-pinned" not in p3.get("/viewuser.php?u=2")[2] and "taken the name out" in page and "Fish Market" not in page, "what the editor strikes out of the paper is gone from the cutting")

    # ---- the player's own best
    sql("DELETE FROM v4_bests")
    r = php("$o=[];for($i=1;$i<=10;$i++)$o[]=best_try(2,'pull',$i*10);$o[]=best_try(2,'pull',105);$o[]=best_try(2,'pull',50);$o[]=best_try(2,'pull',200);$o[]=best_try(2,'pull',200);return [$o,$_SESSION['moment']['best']??null];")
    check(r[0] == [False] * 12 + [True, False] and r[1] == {"pull": [200, 105]}, "a best is said after ten tries, by a fair margin, and once", r)
    r = together([lambda: php("return best_try(2,'pull',400);") for _ in range(5)])
    check(r.count(True) == 1 and num("SELECT best FROM v4_bests WHERE userid = 2 AND what = 'pull'") == 400 and num("SELECT tries FROM v4_bests WHERE userid = 2 AND what = 'pull'") == 19, "five equal ones at once: every try is counted and one of them is the best", r)
    r = php("$db->exec(\"INSERT INTO v4_bests (userid,what,best,tries) VALUES (3,'heist',100,9)\");$a=best_try(3,'heist',900,true);$none=$_SESSION['moment']??null;$userid=3;$GLOBALS['userid']=3;best_tell(3,'heist');$one=$_SESSION['moment']['best']??null;$_SESSION=[];best_tell(3,'heist');return [$a,$none,$one,$_SESSION];")
    check(r == [True, None, {"heist": [900, 100]}, []], "a crew's cut is kept for each of them until they open the report", r)
    r = php("$_SESSION=['moment'=>['best'=>['crime'=>[4200,1000]],'at'=>time()]];$ir['new_events']=0;ob_start();echo '<div class=\"page\"><center><section class=\"x\" data-outcome=\\'win\\'><p>a</p></section><p>b</p>';moment_page();$a=ob_get_clean();ob_start();echo '<div class=\"page\"><center>';moment_page();return [$a,ob_get_clean()];")
    check(0 < r[0].find("It was $1,000") < r[0].find("</section>") and r[1] == '<div class="page"><center>', "it is a line inside the result, and gone from the next page", r)
    check("Your best so far" in p1.get("/record.php")[2] and "400 times the stake" in p1.get("/record.php")[2] and "Your best so far" not in p3.get("/record.php?u=2")[2], "the list is on their own record, for nobody else")
    src = open(os.path.join(ROOT, "slotsmachine.php"), encoding="latin-1").read()
    check("best_try($userid, 'pull', $line === null ? 0 : (int)$m['lines'][$line][0])" in src, "a pull is measured in what it paid for each dollar, never in dollars")
    r = php("$b=courier_words('quotes');$bad=[];foreach(MCC_PRESS_SETS as $k=>$s)isset($b['sets'][$s])||$bad[]=$k;foreach($b['sets'] as $s=>$x)foreach(['ask'=>4,'proud'=>5,'sly'=>5] as $k=>$n)count(array_unique($x[$k]))>=$n||$bad[]=\"$s $k\";return $bad;")
    check(r == [], "every kind of news has its answers", r)
    q = [int(re.search(r'class="foot">(\d+) quer', p1.get(u)[2]).group(1)) for u in ("/phone.php", "/newspaper.php", "/newspaper.php?see=cuttings", "/record.php")]
    check(max(q) <= 24, "in 24 queries or fewer", q)

print(f"{failed} failed" if failed else "all good")
sys.exit(1 if failed else 0)
