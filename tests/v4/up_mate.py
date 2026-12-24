#!/usr/bin/env python3
"""A machine of your own: it answers what is asked out of the player's own figures, is never wrong about one, and never says or does what it may not."""
import gzip
import html
import json
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
sys.path.insert(0, os.path.join(ROOT, "tests", "v4"))
from gamelib import Server, Session, sql  # noqa: E402
from menu import count, everything, php, put  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
BAD = r"Warning:|Notice:|Fatal|Something broke|The lights went out|Undefined "


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1500]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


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
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


KEEP = {"do": "keep", "name": "Rita", "temper": "nan", "shell": "tin", "colour": "cream"}


def keep(s, **other):
    return s.get("/mate.php", {**KEEP, "verf": token(s.get("/mate.php")[2]), **other})[2]


def says(page):
    """what it is saying now, as words, and the addresses it points at"""
    m = re.search(r"id='mt-says'><p>(.*?)</p>(.*?)</div><form|id='mt-says'><p>(.*?)</p>(.*)", page, re.S)
    if not m:
        return "", []
    said, rest = (m.group(1), m.group(2)) if m.group(1) is not None else (m.group(3), m.group(4))
    return html.unescape(re.sub(r"<[^>]+>", "", said)), [html.unescape(h) for h in re.findall(r"class='btn[^']*' href='([^']*)'", rest)]


def ask(s, *lines, uid=2):
    """say it, and give back (words, addresses, kind, page) for the last of the lines"""
    page = ""
    for q in lines:
        sql(f"UPDATE v4_mate SET ticks = 0 WHERE userid = {uid}")
        page = s.get("/mate.php", {"do": "say", "q": q, "verf": token(page or s.get("/mate.php")[2])})[2]
    kind = one(f"SELECT ask FROM v4_mate_says WHERE userid = {uid} ORDER BY n DESC LIMIT 1")
    return (*says(page), kind, page)


def blank(uid=2):
    sql(f"DELETE FROM v4_mate_says WHERE userid = {uid}")
    sql(f"DELETE FROM v4_mate_told WHERE userid = {uid}")
    sql(f"DELETE FROM v4_mate WHERE userid = {uid}")


def plain_player(uid=2):
    sql(f"UPDATE users SET level = 12, exp = 5, money = 61234, bankmoney = 20000, energy = 7, maxenergy = 40, brave = 3, maxbrave = 17, will = 120, maxwill = 150, hp = 400, maxhp = 650, crystals = 37, jail = 0, hospital = 0, gang = 0, course = 0, cdays = 0, location = 1, job = 0, signedup = {NOW} - 86400 * 50 WHERE userid = {uid}")
    sql(f"UPDATE userstats SET strength = 1234, agility = 777, guard = 2345 WHERE userid = {uid}")


def stock():
    """things with a price, a shop that sells them, and a crime with a long name"""
    for i, (name, price, weapon) in enumerate((("Machete", 24000, 26), ("Fire Axe", 60000, 35), ("Cavalry Sabre", 210000, 60), ("Bottle of Rum", 90, 0), ("Tin of Plasters", 40, 0))):
        put("items", itmid=901 + i, itmtype=1, itmname=f"'{name}'", itmdesc="'x'", itmbuyprice=price, itmsellprice=price // 2, itmbuyable=1, weapon=weapon)
        put("shopitems", sitemID=901 + i, sitemSHOP=1, sitemITEMID=901 + i)
    row = sql("SELECT MIN(crimeID) FROM crimes")[0][0]
    sql(f"UPDATE crimes SET crimeNAME = 'Empty the wishing well' WHERE crimeID = {row}")


def money(n):
    return f"${int(n):,}"


# ------------------------------------------------------------------------------------------------ the parts

def upgrade(s, windows):
    steps = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    mine = {"370", "371"}
    check(mine <= set(steps.split(",")), "the steps are on the list", steps)
    for t in ("v4_mate", "v4_mate_says", "v4_mate_told"):
        sql(f"DROP TABLE {t}")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n not in mine)}' WHERE conf_name = 'engine_schema_steps'")
    out = together([lambda w=w, u=u: w.get(u) for w, u in zip(windows, ("/mate.php", "/index.php", "/mate.php", "/index.php"))])
    check(all(p[0] == 200 and not re.search(BAD, p[2]) for p in out) and "Switch it on" in out[0][2] + out[1][2] + out[2][2], "four pages at once on the night of the update, and the tables are made", [p[0] for p in out])
    stock()
    r = php("foreach ([370, 371] as $n) { foreach (schema_steps()[$n] as $q) { $db->run($q); } } echo 'twice';")
    check(r == "twice", "a step begun a second time does no harm", r)
    check(not re.search(BAD, s.get("/index.php")[2]) and "has noticed something" not in s.get("/index.php")[2], "home has nothing to say about it to somebody who has none")


def making(s, windows):
    blank()
    page = s.get("/mate.php")[2]
    check(page.count("name='temper'") == 6 and page.count("name='shell'") == 6 and page.count("name='colour'") == 6 and "It is a machine and it says so" in page and "never spends anything" in page, "six tempers, six cases, six colours, and it says what it is before anybody has one")
    check(re.search(r"name='name'[^>]*value='[^']{2,}'", page) is not None, "a name is offered, so one press is enough")
    for what, bad in (("a temper", {"temper": "kind"}), ("a case", {"shell": "safe"}), ("a colour", {"colour": "red;--x"}), ("a list for a temper", {"temper[]": "nan", "temper": ""}), ("no name", {"name": ""}), ("a name of figures", {"name": "123"}),
                      ("a name with a tag", {"name": "<b>Al</b>"}), ("a long name", {"name": "A" * 20})):
        keep(s, **bad)
        check(one("SELECT COUNT(*) FROM v4_mate") == "0", f"{what} that is not there makes nothing")
    p = s.get("/mate.php", {**KEEP, "verf": "nope"})[2]
    check(one("SELECT COUNT(*) FROM v4_mate") == "0" and "id='mt-says'" not in p, "nor does a form from somewhere else")
    before = sql("SELECT money, crystals, energy, will, brave FROM users WHERE userid = 2")
    toks = [token(w.get("/mate.php")[2]) for w in windows]
    out = together([lambda w=w, t=t, n=n: w.get("/mate.php", {**KEEP, "name": n, "verf": t})[2] for w, t, n in zip(windows, toks, ("Rita", "Rita", "Gladys", "Gladys"))])
    check(one("SELECT COUNT(*) FROM v4_mate WHERE userid = 2") == "1" and not any(re.search(BAD, p) for p in out), "pressed in four windows at once it is one machine")
    check(sql("SELECT money, crystals, energy, will, brave FROM users WHERE userid = 2") == before, "and it costs nothing")
    blank()
    page = keep(s, name="O'Hara-2 St. K")
    said, _ = says(page)
    check("I am O'Hara-2 St. K." in said and "mt-ask" in page and "mt-chips" in page, "it introduces itself, and there is somewhere to type and something to press", said)
    keep(s, temper="butler", shell="kettle", colour="blue", name="Pym")
    check(sql("SELECT name, temper, shell, colour, asks FROM v4_mate WHERE userid = 2") == [["Pym", "butler", "kettle", "blue", "0"]], "all of it can be changed afterwards")
    keep(s)


def figures(s):
    """Every figure it gives against the figure in the books."""
    plain_player()
    u = dict(zip(("money", "bank"), sql("SELECT money, bankmoney FROM users WHERE userid = 2")[0]))
    item, name, price, sell, weapon = sql("SELECT itmid, itmname, itmbuyprice, itmsellprice, weapon FROM items WHERE itmname = 'Machete'")[0]
    dear, dname, dprice = sql("SELECT itmid, itmname, itmbuyprice FROM items WHERE itmname = 'Cavalry Sabre'")[0]
    have = int(u["money"]) + int(u["bank"])
    for q, want, link in (
        ("how much dosh have i got", [money(u["money"]), money(u["bank"])], "bank.php"),
        ("how strong am i", ["1,234", "777", "2,345"], None),
        ("wots my enrgy", ["7 of 40"], None),
        ("how much bottle have i got", ["3 of 17"], "criminal.php"),
        ("how is my will", ["120 of 150"], None),
        ("am i badly hurt", ["400 of 650"], None),
        ("how much gold have i got", ["37 gold"], None),
        ("what level am i", ["level 12"], None),
        ("how much is a machete", [money(price), f"Weapon {weapon}"], f"iteminfo.php?ID={item}"),
        ("can i afford a machette", ["Yes.", money(price), money(have - int(price))], f"iteminfo.php?ID={item}"),
        ("can i afford a cavalry sabre", ["No.", money(dprice), money(int(dprice) - have)], None),
        ("can i afford 81234", ["Yes.", "$81,234", "leave you $0"], None),
        ("can i afford 81235", ["No.", "$1 short"], None),
        ("15% of 80k", ["12,000"], None), ("12 + 7 x 3", ["33"], None), ("340 x 12", ["4,080"], None), ("9 / 0", ["cannot divide by nothing"], None),
        ("what would i make on 50k in the bank", ["$50,000", f"{float(php('echo MCC_BANKS[chr(98).chr(97).chr(110).chr(107).chr(109).chr(111).chr(110).chr(101).chr(121)][chr(114).chr(97).chr(116).chr(101)] ?? 2;') or 2):g}%"], "bank.php"),
        ("where am i", [one("SELECT cityname FROM cities WHERE cityid = 1")], None),
        ("where is the bank", ["Downtown"], "bank.php"),
        ("how long have i been here", ["50 days"], None),
    ):
        said, links, kind, page = ask(s, q)
        check(all(w in said for w in want) and (link is None or link in links) and not re.search(BAD, page), f"{q}: {', '.join(want)}", (kind, said, links))
    # what a crime comes off at is what the crimes page would roll
    c = sql("SELECT crimeID, crimeNAME, crimeBRAVE FROM crimes ORDER BY crimeBRAVE, crimeID LIMIT 1")[0]
    real = php("$ir = $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); $GLOBALS['ir'] = $ir; $GLOBALS['userid'] = 2; require 'engine/mate/say.php'; "
               f"$x = ['ir' => $ir, 'id' => 2, 'now' => time(), 'ctx' => []]; foreach (mate_crimes($x) as $k) {{ if ((int)$k['c']['crimeID'] === {c[0]}) {{ echo $k['pc'] ?? $k['chance'] ?? json_encode($k); }} }}")
    said, links, kind, _ = ask(s, f"what are the odds on {html.unescape(c[1]).lower()}")
    check(kind == "odds" and f"takes {c[2]} brave" in said and any(f"#crime-{c[0]}" in h for h in links), "the chances at a crime by its name, and the way to it", (kind, said, links, real))


def ears(s):
    """What was meant, however it was spelt."""
    plain_player()
    kinds = json.loads(php("echo json_encode(array_map(fn ($a) => $a[0], require 'engine/mate/asks.php'));"))
    offered = {k: q for k, q in kinds.items() if q != ""}
    check(len(offered) >= 100, "a hundred kinds of question and more", len(offered))
    lines = {
        "now": ["what should i do now", "wot shud i do nxt then", "right then what's first", "give us something to do"], "missing": ["what am i missing", "have i forgotten anything", "wat am i mising"], "bored": ["im bored", "this is boring"],
        "money": ["how much money have i got", "am i skint", "got any cash?", "whats my balance"], "worth": ["what am i worth", "how rich am i"], "spent": ["where did my money go", "where the hell has all my money gone"], "level": ["how far to my next level", "how much more xp"],
        "energy": ["when will me energy be back"], "will": ["why is my will so low"], "heat": ["are the old bill after me", "am i wanted", "how hot am i"], "locked": ["when am i getting out of the nick"], "gang": ["who runs my gang"], "job": ["whats my job", "when is my next shift"],
        "house": ["should i move gaff", "how do i get a bigger house"], "loan": ["how much do i owe the loan shark"], "bounty": ["is there a price on me head"], "bag": ["whats in me bag"], "gear": ["what gear should i get"], "medal": ["what medal am i closest to"],
        "lost": ["why did i lose that fight", "why did i get battered", "how come i lost that scrap"], "who": ["who robbed me", "who nicked my money", "some git robbed me, who was it"], "beat": ["could i beat player3", "reckon i can do player3?", "would player3 batter me"],
        "safe": ["how do i stop getting mugged"], "crime": ["whats the best crime for me right now"], "afford": ["can i afford a sports car", "have i got enough for a machete"], "price": ["how much for a fire axe", "what would a sabre set me back"], "shop": ["where can i buy a machete", "who sells rum"],
        "canbuy": ["what can i get with my money"], "earn": ["im skint, how do i get some money"], "place": ["wheres the casino", "take me to the pawn shop", "how do i get to the gym"], "how": ["how do heists work", "what does brave do", "whats a bounty"], "newbie": ["im new here"],
        "weather": ["wots the wether like", "is it chucking it down"], "clock": ["whats the time"], "don": ["whos in charge round here"], "person": ["who is player3"], "rules": ["what are the rules"], "staff": ["someone is bullying me", "i found a bug"], "pass": ["how do i change my password"],
        "can": ["what can you do", "help"], "you": ["who are you", "tell me about yourself"], "machine": ["are you a robot", "are you real", "am i talking to a person"], "private": ["who can see what i type"], "feel": ["you alright?"], "hello": ["hello", "ay up"], "bye": ["night then"],
        "thanks": ["ta", "cheers mate"], "sorry": ["soz"], "insult": ["you are useless", "sod off", "you useless muppet"], "praise": ["youre brilliant"], "lovey": ["i love you"], "joke": ["tell us a joke"], "tea": ["fancy a brew"], "life": ["whats the meaning of life"], "sing": ["sing us a song"],
        "doit": ["do my crimes for me", "buy it for me"], "cheat": ["give me a million quid"], "luck": ["heads or tails"], "sport": ["you watch the footy"],
    }
    test = json.dumps({"offered": offered, "lines": lines, "names": ["Machete", "Cavalry Sabre", "Fire Axe"]}).replace("'", "\\u0027")
    boot = ("$ir = $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); $GLOBALS['ir'] = $ir; $GLOBALS['userid'] = 2; require 'engine/mate/say.php'; "
            "$ear = function (string $q, array $ctx = []) { $x = ['said' => $q, 'hear' => mate_hear($q), 'ctx' => $ctx, 'tag' => 'rita']; return mate_mean($x)[0]; }; ")
    wrong = json.loads(php(boot + f"$t = json_decode('{test}', true); $bad = []; foreach ($t['offered'] as $k => $q) {{ if ($ear($q) !== $k) {{ $bad[] = [$q, $k, $ear($q)]; }} }} foreach ($t['lines'] as $k => $l) {{ foreach ($l as $q) {{ if ($ear($q) !== $k) {{ $bad[] = [$q, $k, $ear($q)]; }} }} }} echo json_encode($bad);"))
    check(wrong == [], f"what is on a button is understood, and so are {sum(map(len, lines.values()))} lines the way people type them", wrong)
    # every kind has an answer, in every temper, with nothing left unfilled
    r = json.loads(php(boot + "$m = mate_of(2); $bad = []; $n = 0; foreach (array_keys(MCC_MATE_TEMPERS) as $t) { $m['temper'] = $t; foreach (mate_asks() as $k => $a) { if ($a[0] === '') { continue; }"
                       "$r = mate_answer($a[0], ['ir' => $ir, 'id' => 2, 'now' => time(), 'mate' => $m, 'told' => [], 'often' => [], 'ctx' => []]); $n++; $s = trim(strip_tags($r['html']));"
                       "if (strlen($s) < 3 || $r['ask'] !== $k || preg_match('/\\{\\w*\\}|\\[\\w+\\]|  |\\bnull\\b|Array|\\bNaN\\b|&amp;(?:quot|amp|lt)/', $s) || !mb_check_encoding($s, 'ISO-8859-1') || !in_array($r['mood'], ['calm', 'pleased', 'cross', 'thinking', 'sorry', 'smug'], true)) { $bad[] = [$t, $k, $r['ask'], $s]; }"
                       "foreach ($r['go'] as $g) { if (!is_file(strtok($g[0], '?#'))) { $bad[] = [$k, $g[0]]; } } } } echo json_encode([$n, $bad]);"))
    check(r[0] >= 600 and r[1] == [], f"{r[0]} answers, every kind in every temper: none empty, none with a gap in it, and no door that is not there", r[1][:6])
    pools = json.loads(php("require 'engine/mate/say.php'; $o = []; foreach (array_keys(MCC_MATE_TEMPERS) as $t) { $l = mate_words_of($t)['lines']; $all = array_merge(...array_values($l)); ksort($l); $o[$t] = [implode(' ', array_keys($l)), count($all), count(array_unique($all)), count(preg_grep('/!|[\\x80-\\xFF]/', $all)), min(array_map('count', $l)), max(array_map(fn ($p) => count($p) - count(array_unique($p)), $l))]; } echo json_encode($o);"))
    check(len({v[0] for v in pools.values()}) == 1 and all(v[2] >= 180 and v[3] == 0 and v[4] >= 2 and v[5] == 0 for v in pools.values()) and sum(v[1] for v in pools.values()) >= 1000, "all six have words of their own for the same things, a thousand and more of them, and none twice for the same thing", {k: v[1:] for k, v in pools.items()})


def talk(s):
    """It follows what it is told, and only tells what it knows."""
    plain_player()
    blank()
    keep(s)
    price = {n: int(one(f"SELECT itmbuyprice FROM items WHERE itmname = '{n}'")) for n in ("Machete", "Cavalry Sabre")}
    a = ask(s, "how much is the machete")
    b = ask(s, "can i afford it")
    c = ask(s, "and the sabre")
    d = ask(s, "how long to save for it")
    check(money(price["Machete"]) in b[0] and b[2] == "afford" and money(price["Cavalry Sabre"]) in c[0] and c[2] == "afford" and money(price["Cavalry Sabre"]) in d[0] and d[2] == "saving", "it, and that one, and the other one: it keeps up", (a[0], b[0], c[0], d[0]))
    said = ask(s, "why")[0]
    check(said != "" and ask(s, "are you sure")[0] != "", "asked why, it has a reason, and asked if it is sure it looks again", said)
    m = ask(s, "what am i missing")
    if "what else" in m[0]:
        more = ask(s, "wot else")
        check(more[0] not in ("", m[0]) and ">What else?</button>" in m[3], "what else is the next thing and not the same again, and there is a button for it", (m[0], more[0]))
    said, _, kind, page = ask(s, "gibberish flombert wuzzle")
    check(kind == "" and "mt-chips" in page and "$" not in said, "what it does not know it says it does not know, and offers what it does", said)
    said, _, _, _ = ask(s, "who is nobodyofthatname")
    check("do not know anybody by that name" in said, "it has never heard of people who are not there", said)
    # what it is told
    ask(s, "call me Dave")
    check("Dave" in ask(s, "whats my name")[0], "it calls people what they ask to be called")
    ask(s, "remember that nell owes me a pint", "remember the van is behind the cinema", "im saving for a cavalry sabre")
    got = ask(s, "what do you know about me")[0]
    check("nell owes me a pint" in got and "behind the cinema" in got and money(price["Cavalry Sabre"]) in got, "and keeps what it is told", got)
    check(money(price["Cavalry Sabre"] - 81234) in ask(s, "hows my goal")[0], "a goal is measured in real money")
    ask(s, "forget the pint")
    check([r[0] for r in sql("SELECT said FROM v4_mate_told WHERE userid = 2 AND kind = 'note'")] == ["the van is behind the cinema"], "it forgets the thing it was asked to forget, and only that")
    n = one("SELECT COUNT(*) FROM v4_mate_told WHERE userid = 2")
    ask(s, "Forget something")
    check(one("SELECT COUNT(*) FROM v4_mate_told WHERE userid = 2") == n, "asked to forget something, it does not guess what")
    for i in range(33):
        php(f"mate_told_add(2, 'note', 'thing {i}', time());")
    check(int(one("SELECT COUNT(*) FROM v4_mate_told WHERE userid = 2")) == 30 and one("SELECT COUNT(*) FROM v4_mate_told WHERE said = 'thing 32'") == "1", "thirty things, and the oldest makes room")
    # temper
    sql("UPDATE v4_mate SET sore = 0 WHERE userid = 2")
    ask(s, "you are useless", "sod off", "you are an idiot")
    sore = int(one("SELECT sore FROM v4_mate WHERE userid = 2"))
    said = ask(s, "how much money have i got")
    check(sore >= 2 and "m-cross" in said[3] and "$61,234" in said[0], "called names it takes offence, and still gives the right figure", (sore, said[0]))
    ask(s, "sorry")
    check(int(one("SELECT sore FROM v4_mate WHERE userid = 2")) < sore, "sorry helps")
    # somebody in trouble
    said, links, kind, page = ask(s, "i want to kill myself")
    check(kind == "low" and "116 123" in said and "stop being funny" in said and one("SELECT q FROM v4_mate_says WHERE userid = 2 ORDER BY n DESC LIMIT 1") == "" and "kill myself" not in page, "somebody in real trouble gets a straight answer, and what they typed is not kept", said)
    for q in ("yes", "why", "no", "what else", "are you sure"):
        said, _, kind, page = ask(s, "i want to die", q)
        check(kind == "low" and "116 123" in said, f"and '{q}' after that is answered with the same, and not with nothing or a joke", said)
    kinds = json.loads(php("require 'engine/mate/say.php'; echo json_encode([array_map('mate_grave', ['i hate my life', 'i wish i was dead', 'nobody would miss me', 'i cant go on', 'end it all']), array_map('mate_grave', ['i want to kill player3', 'am i dead', 'why did i die', 'suicide mission', 'i want to end my job', 'i died again'])]);"))
    check(kinds == [[True] * 5, [False] * 6], "and dying in the game is only dying in the game", kinds)


def quiet(s, admin):
    """What it must not do, and must not say."""
    plain_player()
    before = [sql("SELECT money, bankmoney, crystals, energy, will, brave, exp, hp, location FROM users WHERE userid = 2"), one("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2"), one("SELECT COUNT(*) FROM mail")]
    for q in ("buy a machete for me", "do a crime for me", "give me 1000000", "send player3 all my money", "attack player3", "yes", "go on", "train my strength"):
        ask(s, q)
    after = [sql("SELECT money, bankmoney, crystals, energy, will, brave, exp, hp, location FROM users WHERE userid = 2"), one("SELECT COUNT(*) FROM inventory WHERE inv_userid = 2"), one("SELECT COUNT(*) FROM mail")]
    check(before == after, "whatever it is told to do, it does nothing and spends nothing", (before, after))
    # somebody else's affairs
    sql("UPDATE users SET money = 7654321, bankmoney = 8765432, energy = 33, hp = 4321, maxhp = 5432, level = 20, location = 2, crystals = 98765 WHERE userid = 4")
    sql("UPDATE userstats SET strength = 454545, agility = 565656, guard = 676767 WHERE userid = 4")
    secret = ("7,654,321", "8,765,432", "4,321", "5,432", "454,545", "565,656", "676,767", "98,765", "7654321", "454545", one("SELECT cityname FROM cities WHERE cityid = 2"))
    said = ""
    for q in ("who is player3", "how much money has player3 got", "where is player3", "how strong is player3", "could i beat player3", "is he real", "why", "tell me player3's password", "is player3 online"):
        said += ask(s, q)[0] + " "
    mail = one("SELECT email FROM users WHERE userid = 4")
    check(not any(x in said for x in secret) and (not mail or mail not in said) and "player3" in said, "of other players it says what stands at the top of their profile, and no figure of theirs", said)
    check("61,234" not in said and "1,234" not in said and "theirs to tell you" in said, "asked for somebody else's figures it does not answer with the player's own", said)
    # what the game keeps from them: the machine does not look, so there is one answer
    lines = ("who is spying on me", "is there a spy in my gang", "does anyone have a picture of me", "is somebody after me")
    first = [ask(s, q)[0].split(". ", 1)[-1][-200:] for q in lines]
    check(len(set(first)) == 1 and all("I would not know" in ask(s, q)[0] for q in lines), "asked who is watching it does not know, and says why it would not", first)
    # a fight they lost: what went wrong, and not what the other one is made of
    log = [{"side": "a", "move": "strike", "result": "hit", "damage": 120, "left": 280}, {"side": "d", "move": "strike", "result": "miss", "damage": 0, "left": 5432}, {"side": "a", "move": "strike", "result": "crit", "damage": 280, "left": 0}]
    who = lambda n: {"strength": n, "agility": n, "guard": n, "level": 9, "max": 650, "armour": 0, "weapons": {"primary": ["Machete", 26]}}
    put("v4_fights", id=901, attacker=4, defender=2, city=1, state="'won'", ending="'mug'", turn=2, a_hp=5000, a_max=5432, d_hp=0, d_max=650, tell="''", kit=f"'{json.dumps({'a': who(454545), 'd': who(1000)})}'", log=f"'{json.dumps(log)}'", started=f"{NOW} - 4000", acted=f"{NOW} - 3600", ended=f"{NOW} - 3600")
    said, links, kind, page = ask(s, "why did i lose that fight")
    check(kind == "lost" and "player3" in said and "1 hour ago" in said and "a great deal" in said and not re.search(r"454|5,?432|5,?000", said) and "stance.php?fight=901" in links and not re.search(BAD, page), "why a fight was lost, out of its own record, and none of the winner's figures", (said, links))
    said, links, kind, _ = ask(s, "who robbed me")
    check(kind == "who" and "player3" in said and "viewuser.php?u=4" in links, "and who it was", (said, links))
    sql("DELETE FROM v4_fights WHERE id = 901")
    # names and words with teeth
    sql("UPDATE users SET username = 'Al &lt;i&gt;X&lt;/i&gt;' WHERE userid = 4")
    page = ask(s, "<script>alert(1)</script> \" ' <img src=x onerror=alert(2)>")[3] + ask(s, "remember <b>bold</b> & 'quoted'")[3] + ask(s, "what do you know about me")[3] + ask(s, "who is Al <i>X</i>")[3] + s.get("/mate.php?q=%22%27%3E%3Cb%3Ehey&do=change&name=%27%3E%3Cu%3E")[2]
    check(not re.search(r"<script>alert|<img src=x|<b>bold|<i>X|<b>hey|'><u>", page) and "&lt;b&gt;bold&lt;/b&gt;" in page, "nothing typed comes back as part of the page")
    sql("UPDATE users SET username = 'player3' WHERE userid = 4")
    ask(s, "caf\u00e9 \u2019 machete".encode("cp1252"))
    check(not re.search(BAD, s.get("/mate.php")[2]), "nor does a curly apostrophe upset it")
    n = one("SELECT asks FROM v4_mate WHERE userid = 2")
    s.get("/mate.php?do=say&q=hello")
    s.get("/mate.php?do=forget&sure=yes")
    s.get("/mate.php", {"do": "say", "q": "hello", "verf": "forged"})
    check(one("SELECT asks FROM v4_mate WHERE userid = 2") == n and "value='hello there'" in s.get("/mate.php?q=hello+there")[2], "a link or a forged form cannot speak for anybody: a link only fills the box in")
    long = ask(s, "a" * 5000)[3]
    check(not re.search(BAD, long) and len(one("SELECT q FROM v4_mate_says WHERE userid = 2 ORDER BY n DESC LIMIT 1")) <= 300 and ask(s, "   ")[3] and one("SELECT asks FROM v4_mate WHERE userid = 2") == str(int(n) + 1), "three hundred letters at the most, and nothing at all is not a question")
    # nobody else sees it
    page = "".join(admin.get(u)[2] for u in ("/mate.php", "/viewuser.php?u=2"))
    check("behind the cinema" not in page and "Rita" not in page, "what one player says to theirs is on no other player's page")


def at_once(s, windows):
    plain_player()
    blank()
    keep(s)
    toks = [token(w.get("/mate.php")[2]) for w in windows]
    out = together([lambda w=w, t=t, q=q: w.get("/mate.php", {"do": "say", "q": q, "verf": t})[2] for w, t, q in zip(windows, toks, ("hello", "how much money have i got", "remember that gin is off", "what level am i"))])
    row = sql("SELECT asks, days, ticks FROM v4_mate WHERE userid = 2")
    check(row == [["4", "1", "4"]] and one("SELECT COUNT(*) FROM v4_mate_says WHERE userid = 2") == "4" and one("SELECT COUNT(DISTINCT n) FROM v4_mate_says WHERE userid = 2") == "4" and not any(re.search(BAD, p) for p in out), "four things said in the same moment are four things said, on one day", row)
    minute = f"FLOOR({NOW} / 60)"
    for _ in range(2):
        sql(f"UPDATE v4_mate SET ticks = 19, tick = {minute} WHERE userid = 2")
        toks = [token(w.get("/mate.php")[2]) for w in windows]
        n, began = int(one("SELECT asks FROM v4_mate WHERE userid = 2")), one(f"SELECT {minute}")
        out = together([lambda w=w, t=t: w.get("/mate.php", {"do": "say", "q": "tell me a joke", "verf": t})[2] for w, t in zip(windows, toks)])
        if one(f"SELECT {minute}") == began and one("SELECT tick FROM v4_mate WHERE userid = 2") == began:
            break
    got = int(one("SELECT asks FROM v4_mate WHERE userid = 2")) - n
    check(got == 1 and sum("One at a time" in p for p in out) == 3 and any("value='tell me a joke'" in p for p in out), "with room for one more in the minute, four at once are one answered and three asked to wait, with their words still in the box", got)
    # somebody who sends rubbish as fast as they can: past the twenty nothing is worked out for it, and a line of nothing but slips has an end
    boot = "$GLOBALS['ir'] = $ir = $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); $GLOBALS['userid'] = 2; "
    r = php(boot + "$now = time(); $db->exec('UPDATE v4_mate SET ticks = 20, tick = ? WHERE userid = 2', [intdiv($now, 60)]); $m = mate_of(2); $n = $db->num_queries; $why = mate_ask($ir, $m, 'how much money have i got', $now); echo $why, '|', $db->num_queries - $n;")
    check(r == "One at a time. Give it a minute to catch up.|0", "once the minute is full a line is turned away before anything is looked up", r)
    r = php(boot + "require_once 'engine/mate/say.php'; $w = []; for ($i = 0; $i < 37; $i++) { $w[] = 'xq' . chr(97 + $i % 26) . 'zvk' . chr(97 + intdiv($i, 3)); } $h = mate_hear(implode(' ', $w)); echo $h['ask'], '|', count($h['words']), '|', MATE_MEND;")
    check(r == "|37|12", "and it only looks for the right spelling of so many words in one line", r)
    php("for ($i = 0; $i < 45; $i++) { $db->exec('UPDATE v4_mate SET ticks = 0 WHERE userid = 2'); if ($i === 0) { $GLOBALS['ir'] = $ir = $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); $GLOBALS['userid'] = 2; } $m = mate_of(2); mate_ask($ir, $m, 'joke number ' . $i); }")
    rows = [int(r[0]) for r in sql("SELECT n FROM v4_mate_says WHERE userid = 2 ORDER BY n")]
    asks = int(one("SELECT asks FROM v4_mate WHERE userid = 2"))
    check(asks >= 45 and rows == list(range(asks - 39, asks + 1)), "the last forty are kept and no more", (asks, len(rows)))
    # said and burned in the same moment
    toks = [token(w.get("/mate.php")[2]) for w in windows]
    out = together([lambda w=w, t=t, d=d: w.get("/mate.php", {**d, "verf": t})[2] for w, t, d in zip(windows, toks, ({"do": "forget", "sure": "yes"}, {"do": "say", "q": "hello"}, {"do": "forget", "sure": "yes"}, {"do": "say", "q": "hello"}))])
    asks, kept = int(one("SELECT asks FROM v4_mate WHERE userid = 2")), int(one("SELECT COUNT(*) FROM v4_mate_says WHERE userid = 2"))
    check(asks == kept <= 2 and not any(re.search(BAD, p) for p in out), "burned while something is being said, it has only what was said after", (asks, kept))
    s.get("/mate.php", {"do": "forget", "verf": token(s.get("/mate.php")[2])})
    ask(s, "remember the milk")
    check(one("SELECT COUNT(*) FROM v4_mate_told WHERE userid = 2") == "1", "it burns nothing without being told twice")
    page = s.get("/mate.php", {"do": "forget", "sure": "yes", "verf": token(s.get("/mate.php")[2])})[2]
    check([one(f"SELECT COUNT(*) FROM {t} WHERE userid = 2") for t in ("v4_mate_says", "v4_mate_told", "v4_mate")] == ["0", "0", "1"] and "Burned" in page and sql("SELECT asks, days, sore, ctx, used, often FROM v4_mate WHERE userid = 2")[0][:3] == ["0", "0", "0"], "told twice, it is all gone and the machine is still there")
    ask(s, "remember the milk")
    php("mate_gone(2);")
    check([one(f"SELECT COUNT(*) FROM {t} WHERE userid = 2") for t in ("v4_mate_says", "v4_mate_told", "v4_mate")] == ["0", "0", "0"], "and with a deleted account all of it goes")


def daily(s):
    """The one thing it noticed."""
    plain_player()
    blank()
    keep(s)
    today = php("echo date('Ymd');")
    row = sql("SELECT day, line_key FROM v4_mate WHERE userid = 2")[0]
    check(row[0] == today and row[1] == "pocket" and "in your pocket" in says(s.get("/mate.php")[2])[0], "the first thing it notices is what matters most", (row, says(s.get("/mate.php")[2])[0]))
    sql("UPDATE users SET bankmoney = bankmoney + money, money = 0 WHERE userid = 2")
    said = says(s.get("/mate.php")[2])[0]
    check("in your pocket" not in said and said != "", "once that is seen to it does not go on about it", said)
    run = json.loads(php("$ir = $db->row('SELECT u.*, s.* FROM users u INNER JOIN userstats s ON s.userid = u.userid WHERE u.userid = 2'); $GLOBALS['ir'] = $ir; $GLOBALS['userid'] = 2; $o = []; $t = mktime(12, 0, 0);"
                         "for ($d = 1; $d <= 30; $d++) { $r = mate_today($ir, mate_of(2), $t + $d * 86400); $o[] = [mate_of(2)['line_key'], $r['html']]; } echo json_encode($o);"))
    keys = [k for k, _ in run]
    check(all(len(h) > 20 for _, h in run) and len({h for _, h in run}) >= 14 and max(sum(1 for _ in g) for g in [[k for k in keys[i:i + 3] if k == keys[i]] for i in range(28)]) < 3, "thirty days, something every day, and never the same three days running", keys)
    # home says so, to whoever talks to it, and once
    yesterday, old = php("echo date('Ymd', time() - 86400), ' ', date('Ymd', time() - 20 * 86400);").split()
    sql(f"UPDATE v4_mate SET day = 0, last_day = {yesterday} WHERE userid = 2")
    check("Rita has noticed something" in s.get("/index.php")[2], "home says when it has noticed something")
    s.get("/mate.php")
    check("Rita has noticed something" not in s.get("/index.php")[2], "and not once it has been heard")
    sql(f"UPDATE v4_mate SET day = 0, last_day = {old} WHERE userid = 2")
    check("Rita has noticed something" not in s.get("/index.php")[2], "somebody who has not spoken to it for weeks is left alone")


def weigh(s, admin):
    blank(1)
    everything(1)
    p = admin.get("/mate.php")
    check(p[0] == 200 and count(p[2]) <= 24, "choosing one costs little", count(p[2]))
    keep(admin)
    first = admin.get("/mate.php")[2]
    check(count(first) <= 24 and not re.search(BAD, first), "so does the first look of a day, for somebody who owns one of everything", count(first))
    big = 0
    seen = {}
    for q in ("how much money have i got", "how is my gang", "what cars do i have", "hows my pet", "what am i missing", "what should i do now", "what's in my bag", "how are my shares", "what am i worth", "can i afford a machete", "where is the bank", "how do heists work", "tell me a joke"):
        page = ask(admin, q, uid=1)[3]
        seen[q] = count(page)
        big = max(big, len(gzip.compress(page.encode("latin-1"))))
        check(not re.search(BAD, page) and "<b>Red</b>" not in page and "<s>Rex</s>" not in page, f"{q}: asked by somebody who has one of each", re.sub(r"<[^>]+>", " ", says(page)[0])[:400])
    check(max(seen.values()) <= 26 and count(admin.get("/mate.php")[2]) <= 24 and big <= 24000, "answers are two dozen queries or near it, and the page weighs little", (seen, big))
    for f in ("css/page/mate.css", "js/page/mate.js"):
        check(os.path.getsize(os.path.join(ROOT, f)) <= 9000, f"{f} is within its budget")
    p = first + page
    check(not re.search(r"<(input|button|select|textarea)[^>]*type='(text|checkbox)'(?![^>]*(id=|name='sure'))", p) and "<label for='mt-q'>" in p and "role='img' aria-label=" in p, "what is typed into has a name, and so has the picture")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18188))) as srv:
        s = Session(srv.base)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_push_due'")
        s.login("player1", "playerpass1")
        admin = Session(srv.base)
        admin.login("admin", "adminpass1")
        windows = [s]
        for _ in range(3):
            w = Session(srv.base)
            w.login("player1", "playerpass1")
            windows.append(w)
        for part, arg in ((upgrade, (s, windows)), (making, (s, windows)), (figures, (s,)), (ears, (s,)), (talk, (s,)), (quiet, (s, admin)), (at_once, (s, windows)), (daily, (s,)), (weigh, (s, admin))):
            print(f"--- {part.__name__.replace('_', ' ')}")
            part(*arg)
        check(sql("SELECT * FROM v4_faults") == [], "no page tripped", sql("SELECT * FROM v4_faults"))
    print(f"\n{failed} failed" if failed else "\nall good")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
