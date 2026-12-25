#!/usr/bin/env python3
"""LMCodes: the first story is played, and the city remembers.

    python3 tests/v4/up_story.py

Needs a fresh game from tools/dev/setup.php. Player 2's stories are wiped. Tests are made certain by the odds themselves (a line is
pressed until both ways have been seen, straight through story_say), never by hoping.
"""
import json
import os
import re
import subprocess
import sys
import threading

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18942))
BAD = r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught \w+|QUERY ERROR|mysqli_sql_exception|Something broke"
WAY = "name='do' value='say'"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); "
                        "$me = fn (): array => $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); " + code, gamelib.ROOT],
                       capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def token(page):
    m = re.search(r"<form[^>]*action='story\.php[^']*'.*?name=['\"]verf['\"] value=['\"]([^'\"]+)", page, re.S)
    return m.group(1) if m else ""


def at(chapter, choices=None, finished=0, done=False):
    """player 2 in a chapter, with its work done or not, and no moment played"""
    sql(f"REPLACE INTO v4_story (userid, chapter, began, base, choices, finished) VALUES (2, {chapter}, 1, '{{\"location\":1}}', '{json.dumps(choices or {})}', {finished})")
    sql("DELETE FROM v4_story_moments WHERE userid = 2; DELETE FROM v3_progress WHERE userid = 2; DELETE FROM coursesdone WHERE userid = 2")
    sql(f"UPDATE users SET level = {8 if done else 1}, bankmoney = {0 if done else -1}, equip_primary = {2 if done else 0}, gang = {1 if done else 0}, course = {1 if done else 0}, location = {2 if done else 1}, jail = 0, hospital = 0 WHERE userid = 2")
    if done:
        sql("INSERT INTO v3_progress VALUES (2, 'crimes', 99), (2, 'gym', 99), (2, 'fights_won', 99), (2, 'heists', 9)")
        sql("INSERT INTO coursesdone (userid, courseid) VALUES (2, 1)")


def moment(chapter):
    r = sql(f"SELECT node, trail, marks, `over` FROM v4_story_moments WHERE userid = 2 AND chapter = {chapter}")
    return (r[0][0], json.loads(r[0][1]), json.loads(r[0][2]), int(r[0][3])) if r else None


def purse():
    return sql("SELECT money, crystals, exp, energy, will, brave, hp, jail, hospital, level FROM users WHERE userid = 2")[0] + sql("SELECT strength, agility, guard, labour, IQ FROM userstats WHERE userid = 2")[0] + (sql("SELECT * FROM v4_heat WHERE userid = 2") or [[]])[0]


def say(s, chapter, node, way, path="/story.php", **more):
    return s.get("/story.php", dict({"do": "say", "chapter": chapter, "node": node, "way": way, "verf": token(s.get(path)[2])}, **more))[2]


SETS = """
$sets = ['finch' => ['kept', 'told'], 'crane' => ['took', 'refused'], 'end' => ['burn', 'give', 'keep'], 'ch' => array_map('strval', range(1, 10))];
$look = function (array $options) use (&$sets): void { foreach ($options as $o) { foreach ($o['ways'] as $w) { foreach ($w['does'] as [$k, , $v]) { $sets[$k][] = $v; } } } };
$own = [];
foreach (story_moments() as $m) { foreach ($m['scenes'] as $s) { $look($s['options']); } }
$own = array_keys(array_diff_key($sets, ['finch' => 1, 'crane' => 1, 'end' => 1, 'ch' => 1]));
$first = $sets; $sets = [];
for ($n = 1; $n <= MCC_SAGA_LAST; $n++) { foreach (saga_scenes($n) as $s) { $look($s['options']); } }
foreach (saga_letters() as $l) { $look($l['options']); }
$both = array_intersect($own, array_keys($sets));
$sets += $first;
"""


def words():
    check(php("echo json_encode(story_faults());") == "[]", "every chapter has a moment, every scene leads on, every test has two ways out, and none of it costs or pays", php("echo json_encode(story_faults());"))
    check(php(SETS + "echo json_encode(array_values($both));") == "[]", "no mark of the first story is also a mark of the long one")
    bad = php(SETS + "echo json_encode(echoes_faults($sets));")
    check(bad == "[]", "every remark needs something that a player really can have done, and names somebody there is", bad)
    left = php(SETS + """$no = []; $n = 0;
        foreach (souls_books()['people'] as $who => $p) { foreach ($p['scenes'] as $k => $s) { if (!isset($s['tags']['did'])) { continue; } $n++;
            foreach (saga_condition($s['tags']['did']) ?: [['nothing', '=', '']] as [$m, $t, $v]) { foreach (explode(',', $v) as $x) { if (!in_array($x, $sets[$m] ?? [], true)) { $no[] = "$who:$k $m=$x"; } } }
            if (!isset($s['tags']['once'])) { $no[] = "$who:$k comes round again"; } } }
        echo json_encode($no), $n > 25 ? 'many' : $n;""")
    check(left == "[]many", "and so do the scenes with the people of the city", left)
    seen = php(SETS + """require 'engine/story/scenes.php'; $no = [];
        foreach (MCC_STORY_SCENES as $n => $c) { foreach ($c as $t) { preg_match_all('/^\\[([^\\]]+)\\]/m', $t, $m); foreach ($m[1] as $if) { foreach (saga_condition($if) as [$k, , $v]) { foreach (explode(',', $v) as $x) { if (!in_array($x, $first[$k] ?? [], true)) { $no[] = "$n: $k=$x"; } } } } } }
        echo json_encode($no);""")
    check(seen == "[]", "the chapters only ask about what the moments and the choices leave behind", seen)
    raw = b"".join(open(os.path.join(gamelib.ROOT, "engine", "story", f), "rb").read() for f in ("moments.php", "echoes.php", "scenes.php"))
    check(all(b < 128 for b in raw), "the words are plain ASCII")


def played(srv, s):
    at(1)
    before = purse()
    page = s.get("/story.php")[2]
    check(page.count(WAY) == 3 and "One question" in page and "0 of 3" in page, "the first chapter asks one question, and its work is there beside it")
    say(s, 1, "start", 1, verf="")
    s.get("/story.php", {"do": "say", "chapter": 1, "node": "start", "way": 1})
    check(moment(1) is None, "without the page's own token nothing is said")
    for what, bad in (("a line that is not there", (1, "start", 9)), ("a scene that is not there", (1, "nowhere' OR 1=1", 0)), ("a scene further on", (1, "coat", 0)), ("a chapter that has not come", (2, "start", 0)), ("no chapter at all", (99, "start", 0))):
        page = say(s, *bad)
        check(sql("SELECT COUNT(*) FROM v4_story_moments WHERE userid = 2")[0][0] == "0" and "The moment has gone" in page and not re.search(BAD, page), f"refused: {what}")
    page = say(s, 1, "start", 1)
    check(moment(1) == ("coat", [["start", 1, None]], {"drink": "coat"}, 1) and "the lining" in page and WAY not in page, "one press answers it, and it is over", moment(1))
    say(s, 1, "start", 0)
    again = php("echo json_encode([story_say($me(), 1, 'start', 0), story_say($me(), 1, 'coat', 0)]);")
    check(moment(1)[2] == {"drink": "coat"} and again.count("already") == 2, "it is said once, and not unsaid")
    check(purse() == before, "and nothing was paid or lost by it", (before, purse()))
    # both ways of a test: the chance on the button is the chance that is rolled, and both are gone on from
    at(4, {"finch": "kept"})
    page = s.get("/story.php")[2]
    shown = re.findall(r"class='st-odds'><b>(\d+)</b>", page)
    sums = php("foreach (story_moments()[4]['scenes']['start']['options'] as $o) { if ($o['test']) { echo story_odds($o['test'], $me(), 4)['chance'], ' '; } }").split()
    check(len(shown) == 2 and shown == sums, "the odds on the page are the odds that are used", (shown, sums))
    check("you don&rsquo;t care to" not in page, "what comes after the question waits for it")
    both = php("""$seen = []; $wrong = 0;
        for ($i = 0; $i < 400 && count($seen) < 2; $i++) { $db->run('DELETE FROM v4_story_moments WHERE userid = 2'); $r = story_say($me(), 4, 'start', 1); $seen[$r['won'] ? 'won' : 'lost'] = story_played(2)[4]; $wrong += $r['over'] ? 0 : 1; }
        ksort($seen); echo json_encode([array_map(fn ($p) => [$p['node'], $p['marks']['alley'], $p['over'], count(story_notes(4, $p))], $seen), $wrong]);""")
    check(both == '[{"lost":["button","button",true,1],"won":["stood","stood",true,1]},0]', "a test that fails goes on as well as one that comes off, and says something else", both)
    sql("UPDATE v4_story_moments SET node = 'button', marks = '{\"alley\":\"button\"}', trail = '[[\"start\",1,false]]' WHERE userid = 2")
    page = s.get("/story.php")[2]
    check("you don&rsquo;t care to" in page and "It did not come off" in page and "button of your coat" in page, "the page shows it as it went, and goes on from there")
    sql("UPDATE v4_story SET chapter = 5 WHERE userid = 2")
    page = s.get("/story.php")[2]
    check("took a button off your coat" in page and "Mags sews your button back on" in page, "the chapter behind you is read again as you played it")
    # a line for one choice is not there for another
    at(9, {"crane": "refused"}, done=True)
    page = s.get("/story.php")[2]
    check("Put Crane" not in page and "how much he offered" in page, "what can be said goes by what was chosen before")
    say(s, 9, "start", 0)
    check(moment(9) is None, "and nobody can say what is not theirs to say")


def every_way():
    """each moment, walked at random with every kind of past, always comes to an end"""
    out = php("""$bad = []; $longest = 0; $seen = [];
        for ($t = 0; $t < 400; $t++) { $marks = ['crane' => ['took', 'refused'][$t % 2], 'finch' => ['kept', 'told'][intdiv($t, 2) % 2]];
            foreach (story_moments() as $n => $m) { $node = 'start'; $steps = 0;
                while ($m['scenes'][$node]['options'] && $steps < 20) { $seen["$n.$node"] = 1; $steps++;
                    if (saga_html($m['scenes'][$node]['text'], $marks) === '') { $bad["$n.$node: no words"] = 1; }
                    $can = array_values(array_filter($m['scenes'][$node]['options'], fn ($o) => saga_holds($o['if'], $marks)));
                    if (!$can) { $bad["$n.$node: nothing to say"] = 1; break; }
                    $o = $can[random_int(0, count($can) - 1)]; $w = $o['ways'][random_int(0, count($o['ways']) - 1)];
                    foreach ($w['does'] as [$k, , $v]) { $marks[$k] = $v; } $node = $w['to']; }
                $longest = max($longest, $steps); if ($m['scenes'][$node]['options']) { $bad["$n goes round"] = 1; } if ($n < 10 && $steps > 1) { $bad["$n is long"] = 1; } } }
        echo json_encode([array_keys($bad), $longest]);""")
    check(out == "[[],7]", "every road through every moment ends: one press in the first nine, seven at the most in the last", out)
    size = int(php("""$most = 0; foreach (story_moments()[10]['scenes'] as $k => $s) { $most = max($most, strlen($k)); }
        $marks = 0; foreach (['up=alone', 'chairs=late', 'watched=starch', 'safe=number', 'left=straight'] as $m) { $marks += strlen($m) + 6; } echo 7 * ($most + 14) + $marks;"""))
    check(size < 600, "and the longest of them fits in its row", size)


def at_once(srv, s):
    windows = [s]
    for _ in range(4):
        w = Session(srv.base)
        w.login("player1", "playerpass1")
        windows.append(w)
    at(1)
    tokens = [token(w.get("/story.php")[2]) for w in windows]
    out = together([lambda w=w, t=t, i=i: w.get("/story.php", {"do": "say", "chapter": 1, "node": "start", "way": i % 3, "verf": t})[2] for i, (w, t) in enumerate(zip(windows, tokens))])
    m = moment(1)
    check(all(tokens) and m is not None and len(m[1]) == 1 and len(m[2]) == 1 and m[3] == 1 and sum("The moment has gone" in p for p in out) == 4, "five answers from five windows at once: one of them was said", (m, [("gone" in p) for p in out]))
    # an answer and the end of the chapter in the same second: paid once, and the answer kept if it was there first or not
    at(1, done=True)
    before = int(one("SELECT money FROM users WHERE userid = 2"))
    tokens = [token(w.get("/story.php")[2]) for w in windows]
    jobs = [lambda w=w, t=t: w.get("/story.php", {"do": "say", "chapter": 1, "node": "start", "way": 0, "verf": t})[2] for w, t in zip(windows[:2], tokens[:2])]
    jobs += [lambda w=w, t=t: w.get("/story.php", {"chapter": 1, "verf": t})[2] for w, t in zip(windows[2:], tokens[2:])]
    out = together(jobs)
    m = moment(1)
    paid = int(php("echo story_pay(1)['money'];"))
    got = int(one("SELECT money FROM users WHERE userid = 2")) - before
    check(one("SELECT chapter FROM v4_story WHERE userid = 2") == "2" and m is not None and len(m[1]) == 1 and got in (paid, paid + 500) and not any(re.search(BAD, p) for p in out), "an answer and the end of the chapter at once: one of each", (got, paid, m))


def nothing_lost(s):
    # half way through on the day that the moments arrived
    at(6, {"finch": "told", "crane": "took"})
    before = purse()
    page = s.get("/story.php")[2]
    row = sql("SELECT chapter, began, choices FROM v4_story WHERE userid = 2")[0]
    check(row == ["6", "1", '{"finch": "told", "crane": "took"}'] and purse() == before and "An Inch to the Left" in page and page.count("class='st-back'") == 5, "somebody in the middle keeps their chapter and their choices, and can go back to the others", (row, page.count("st-back")))
    page = s.get("/story.php?c=3")[2]
    check("Twice Finch" in page and WAY in page and "You never said" in page, "a chapter behind them can still be played")
    page = say(s, 3, "start", 0, path="/story.php?c=3")
    check(moment(3)[2] == {"stairs": "towel"} and sql("SELECT chapter, began, choices FROM v4_story WHERE userid = 2")[0] == row and purse() == before and not re.search(BAD, page), "and playing it changes nothing but what is remembered")
    check("Chapter 6 of 10" in s.get("/story.php?c=8")[2] and "Chapter 6 of 10" in s.get("/story.php?c=6")[2], "a chapter that has not come cannot be looked at early")
    # nobody has to
    at(1, done=True)
    page = s.get("/story.php")[2]
    check("Take the room key" in page, "the first chapter can be closed with the question unanswered")
    s.get("/story.php", {"chapter": 1, "verf": token(page)})
    check(one("SELECT chapter FROM v4_story WHERE userid = 2") == "2" and moment(1) is None, "and it is closed")
    at(10, {"finch": "kept", "crane": "refused"})
    check("LAUNDRY" not in s.get("/story.php")[2] and "2 of" not in str(moment(10)), "the last night does not begin before its work is done")
    say(s, 10, "start", 0)
    check(moment(10) is None, "nor for anybody who asks")
    at(10, {"finch": "kept", "crane": "refused"}, done=True)
    page = s.get("/story.php")[2]
    check("LAUNDRY" in page and "Go on without it" in page and page.count("name='pick'") == 3, "when it is, there is a night to play, and a way past it")
    for node, way in (("start", 1), ("yard", 0), ("rain", 0), ("safe", 1), ("mags", 0), ("out", 1)):
        page = say(s, 10, node, way)
    check(moment(10)[0] == "stairs" and moment(10)[2] == {"up": "mags", "watched": "rain", "safe": "mags", "left": "stairs"} and "Go on without it" not in page, "it is played a scene at a time to its end", moment(10))
    say(s, 10, "start", 0)
    s.get("/story.php", {"chapter": 10, "pick": "give", "verf": token(s.get("/story.php")[2])})
    page = s.get("/story.php")[2]
    check(int(one("SELECT finished FROM v4_story WHERE userid = 2")) > 0 and "The small things" in page and "with a hairpin" in page, "and the end tells it back")
    check(WAY in s.get("/story.php?c=2")[2], "somebody who has finished can go back as well")


def remembered(s):
    for t in ("v4_saga", "v4_saga_marks", "v4_story", "v4_story_moments", "v4_souls_known", "v4_souls_me"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    none = php("$n = 0; foreach (array_keys(echoes_book()) as $p) { for ($d = 0; $d < 30; $d++) { $n += echoes_line($p, 2, $d) === null ? 0 : 1; } } echo $n;")
    check(none == "0", "somebody who has done nothing is told nothing, on any page, on any day", none)
    # what is said to one who has got as far as Port Meridian is about that and what came before, and goes by the latest telling
    look = "$out = []; foreach (['ring', 'train:6'] as $p) { for ($d = 0; $d < 12; $d++) { $l = echoes_line($p, 2, $d); if ($l) { $out[$l[1]] = 1; } } } $all = implode(' ', array_keys($out)); "
    sql("INSERT INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'bout', 'thrown', 1)")
    said = php(look + "echo $all;")
    check("sixth round" in said.lower() and "named a sandwich" not in said and "ninth" not in said, "the boxing hall knows how the fight went", said)
    sql("REPLACE INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'bout', 'own', 2)")
    said = php(look + "echo $all;")
    check("ninth" in said and "pale square" not in said and "ixth round" not in said, "and a story told again is remembered as it was told last", said)
    wrong = php("$n = 0; foreach (array_keys(echoes_book()) as $p) { if (!in_array($p, ['ring', 'train:6'], true)) { for ($d = 0; $d < 30; $d++) { $n += echoes_line($p, 2, $d) === null ? 0 : 1; } } } echo $n;")
    check(wrong == "0", "nothing else is given away by it", wrong)
    days = php("$n = $same = 0; for ($d = 0; $d < 12; $d++) { $l = echoes_line('ring', 2, $d); $n += $l ? 1 : 0; $same += $l === echoes_line('ring', 2, $d) ? 1 : 0; } echo $n, ' ', $same;")
    check(days == "6 12", "the hall has something to say every other day, and says the same all that day", days)
    # one query, however much is asked
    asked = php("$a = $db->num_queries; echoes_marks(2); $one = $db->num_queries - $a; foreach (['court', 'ring', 'bank', 'lantern', 'street', 'train:6'] as $p) { echoes($p, 2); } echo $one, ' ', $db->num_queries - $a;")
    check(asked == "1 1", "all of it is one question to the database", asked)
    sql("REPLACE INTO v4_story_moments (userid, chapter, node, marks, at, `over`) VALUES (2, 2, 'held', '{\"bag\":\"held\"}', 1, 1), (2, 4, 'page', '{\"alley\":\"page\"}', 1, 1)")
    sql("REPLACE INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'wren', 'safe', 2)")
    same = php("$r = $db->row('SELECT ' . MCC_ECHOES_RING, [2, 2]); $m = echoes_ring($r); ksort($m); $all = array_intersect_key(echoes_marks(2), ['bout' => 1, 'wren' => 1, 'bag' => 1, 'alley' => 1]); ksort($all); echo json_encode([$m, $m == $all]);")
    check(same == '[{"alley":"page","bag":"held","bout":"own","wren":"safe"},true]', "the hall reads its part of it along with its own list, and reads the same", same)
    sql("DELETE FROM v4_story_moments WHERE userid = 2; DELETE FROM v4_saga_marks WHERE userid = 2 AND mark = 'wren'")
    # the pages: an arrival, whatever the day is
    sql("REPLACE INTO v4_travellers (userid, trips, origin, city, way, fare, miles, landed, news, bad) VALUES (2, 1, 1, 6, 'rail', 1, 1, UNIX_TIMESTAMP(), 'On time.', 0)")
    sql("UPDATE users SET location = 6, level = 40, jail = 0, hospital = 0 WHERE userid = 2")
    page = s.get("/monorail.php")[2]
    check("class='echo'" in page and "sandwich" in page, "getting off where something happened, something is different")
    sql("DELETE FROM v4_saga_marks WHERE userid = 2; UPDATE v4_travellers SET landed = UNIX_TIMESTAMP() WHERE userid = 2")
    page = s.get("/monorail.php")[2]
    check("You are in" in page and "class='echo'" not in page, "and for anybody else it is only a station")
    sql("UPDATE users SET location = 1 WHERE userid = 2; INSERT INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'mags', 'cool', 1)")
    page = s.get("/landmark.php")[2]
    check("class='echo'" in page and "a plate at the end of the bar" in page and not re.search(BAD, page), "at the Lantern it goes by how you left things with Mags")
    given = php("$a = $db->num_queries; echoes('ring', 2, ['bout' => 'won']); echoes('ring', 2, []); echo $db->num_queries - $a;")
    check(given == "0" and not re.search(BAD, s.get("/battletent.php")[2]), "the boxing hall asks for nothing more than it did", given)
    # some of these have a remark on some days only: the question is counted whether today is one or not
    for p, more in (("/bank.php", 1), ("/streets.php?at=docks", 1), ("/court.php", 1), ("/landmark.php", 1), ("/monorail.php", 1), ("/souls.php", 0), ("/story.php", 0)):
        page = s.get(p)[2]
        q = int((re.search(r"(\d+) queries", page) or [0, 99])[1]) + (more if "class='echo'" not in page else 0)
        check(not re.search(BAD, page) and q <= 24, f"no errors on {p}, and two dozen queries at the most", q)


def people(s):
    pick = """$p = souls_people()['mags']; $u = $me(); $k = %s; $f = souls_facts($u, $p, $k, []);
        $k0 = ['seen' => %s, 'grudge' => 0, 'trust' => 0, 'warm' => 5, 'story_day' => '2000-01-01']; echo souls_pick($p, $f, %s, %s, []) ?? '';"""
    for t in ("v4_saga_marks", "v4_story", "v4_story_moments", "v4_souls_known", "v4_souls_me"):
        sql(f"DELETE FROM {t} WHERE userid = 2")
    sql("UPDATE users SET location = 1, jail = 0, hospital = 0 WHERE userid = 2; UPDATE v4_souls SET city = 0, state = '', until = 0 WHERE who = 'mags'")
    stranger = php(pick % ("null", "0", "null", "[]"))
    name = lambda: php("echo json_encode(echoes_known(2, 'mags')), json_encode(echoes_known(2, 'nib'));")
    check(stranger == "mags:first" and name() == "falsefalse", "somebody who has not finished the first chapter meets Mags as a stranger", (stranger, name()))
    at(2)
    check(php(pick % ("null", "0", "null", "[]")) == "mags:known" and name() == "truefalse", "her lodger does not have to be introduced")
    page = s.get("/souls.php?who=mags")[2]
    check("<h3>Mags Dunmore</h3>" in page and "<h3>Somebody</h3>" not in page and not re.search(BAD, page), "and she has her name")
    check(php(pick % ("null", "0", "['seen' => 0] + $k0", "['mags:known' => 1]")) not in ("mags:known", "mags:first"), "the first time is only once")
    sql("INSERT INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'mags', 'left', 1)")
    sat = php(pick % ("null", "time()", "$k0", "['mags:first' => 1]"))
    check(sat == "mags:key", "what was settled with her in the long story is the next thing that she talks about", sat)
    sql("REPLACE INTO v4_saga_marks (userid, mark, value, at) VALUES (2, 'mags', 'forgiven', 2)")
    sat = php(pick % ("null", "time()", "$k0", "['mags:first' => 1]"))
    check(sat == "mags:white", "and it goes by the latest telling", sat)
    face = php("require_once 'engine/saga/pictures.php'; $cut = fn (string $s): string => preg_replace('/sf-mags-\\\\d+-\\\\d+/', '', $s); echo json_encode([$cut(story_face('mags', 72)) === $cut(souls_face('mags', 72)), $cut(saga_face(saga_people()['mags']['face'], 72)) === $cut(souls_face('mags', 72)), $cut(echoes_face('mags', 72)) === $cut(souls_face('mags', 72))]);")
    check(face == "[true,true,true]", "she has the same face everywhere", face)
    check(php("echo saga_people()['calloway']['face'] === (string)MCC_STORY_CAST['calloway'][1] ? 'one' : 'two';") == "one", "and so has the inspector")


def at_odds(s):
    """what one story undoes, the other does not go on saying; rows that are old, empty or behind the words are played on from"""
    heard = lambda place, marks: php(f"$out = []; for ($d = 0; $d < 60; $d++) {{ $l = echoes_line('{place}', 2, $d, json_decode('{json.dumps(marks)}', true)); if ($l) {{ $out[$l[1]] = 1; }} }} echo implode(' / ', array_keys($out));")
    check("mended gloves" in heard("ring", {"alley": "stood"}) and heard("ring", {"alley": "stood", "grieve": "dead"}) == "", "a man who died in the long story does not lean on the ropes")
    row = php("echo json_encode(echoes_ring(['long_story' => 'grieve=dead', 'first_story' => '{\"alley\":\"stood\"}']));")
    check("'grieve'" in php("echo MCC_ECHOES_RING;") and "dead" in row, "and the hall's own query knows of it", row)
    said = heard("court", {"end": "give", "page": "june", "cal": "free"})
    check("sandwiches" in said and "/" not in said, "an inspector who handed in his card does not sit with the police", said)
    warm = [heard("lantern", dict({"mags": how, "ch": 10}, **{k: v})) for how in ("cool", "left") for k, v in (("drink", "coat"), ("drink", "quiet"), ("stairs", "sneeze"), ("stairs", "cap"))]
    check(all(w and "/" not in w for w in warm) and "handkerchief" in heard("lantern", {"stairs": "sneeze", "ch": 5}), "Mags is not warm at the bar to somebody who walked out on her", warm)
    early = php("""$m = ['ch' => 10]; $no = []; foreach (echoes_book() as $p => $ls) { foreach ($ls as [$if, , $w]) { foreach ($if as [$k, $t, $v]) { if ($t === '=' && in_array($k, ['bag', 'alley', 'drink', 'stairs', 'plate', 'search', 'page', 'blind', 'chairs', 'left'], true) && preg_match('/Tarn|Wren|Grieve|Lark/', $w)) { $no[] = $w; } } } } echo json_encode($no);""")
    check(early == "[]", "nobody's name is told to somebody who has only read the first story", early)
    towel = lambda finch: php(f"echo souls_fits(souls_people()['mags']['scenes']['towel']['tags'], ['did' => ['stairs' => 'towel', 'finch' => '{finch}']]) ? 'yes' : 'no';")
    check(towel("kept") + towel("told") == "yesno", "Mags does not ask whose towel it was if she was told")
    at(10, {"finch": "kept", "crane": "took"}, done=True)
    sql("INSERT INTO v4_story_moments (userid, chapter, node, marks, at, `over`) VALUES (2, 10, 'yard', '{\"chairs\":\"late\"}', 1, 0), (2, 9, 'hid', '{\"chairs\":\"hid\"}', 1, 1)")
    check(php("echo echoes_marks(2)['chairs'];") == "late", "where two chapters settle one thing, the later holds")
    # a scene that has been taken out of the words since, and a row with nothing in it
    sql("DELETE FROM v4_story_moments WHERE userid = 2; INSERT INTO v4_story_moments (userid, chapter, node, trail, marks, at) VALUES (2, 10, 'attic', '[[\"attic\",3,null]]', '', 1)")
    page = s.get("/story.php")[2]
    check(not re.search(BAD, page) and "name='node' value='start'" in page and "attic" not in page, "somebody left waiting in a scene that is gone is asked from the start")
    say(s, 10, "start", 0)
    check(moment(10)[0] == "yard", "and can go on", moment(10))
    # the night of the update, with six pages open
    at(6, {"finch": "told", "crane": "took"})
    row = sql("SELECT * FROM v4_story WHERE userid = 2")
    steps = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    sql("DROP TABLE v4_story_moments")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '305')}' WHERE conf_name = 'engine_schema_steps'")
    windows = [s]
    for _ in range(3):
        w = Session(s.base)
        w.login("player1", "playerpass1")
        windows.append(w)
    sql("DROP TABLE IF EXISTS v4_story_moments")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '305')}' WHERE conf_name = 'engine_schema_steps'")
    out = together([lambda w=w, p=p: w.get(p)[2] for w, p in zip(windows, ("/story.php", "/souls.php", "/story.php?c=3", "/battletent.php"))])
    check(not any(re.search(BAD, p) for p in out) and sql("SELECT * FROM v4_story WHERE userid = 2") == row and one("SELECT COUNT(*) FROM v4_story_moments") == "0" and "An Inch to the Left" in out[0] + out[1] + out[2], "the table is made while four pages are being opened, and nobody's story moves")
    asked = php("$a = $db->num_queries; $r = story_say($me(), 3, 'start', 0); echo $db->num_queries - $a, json_encode($r['over']);")
    check(asked == "4true", "an answer to a chapter that is behind you does not measure the one you are in", asked)


def main():
    with Server(PORT) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        words()
        played(srv, s)
        every_way()
        at_once(srv, s)
        nothing_lost(s)
        remembered(s)
        people(s)
        at_odds(s)
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
