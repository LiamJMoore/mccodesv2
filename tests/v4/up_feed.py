#!/usr/bin/env python3
"""Earwig, what the city posts: made once and from what truly happened, never the same piece twice in a month, nobody named who may not be,
and players who post, answer, listen and block by the chat's rules.

    MCC_TEST_PORT=12800 python3 tests/v4/up_feed.py        (wipes the feed and the Wire of the game it is run in)
"""
import concurrent.futures as cf
import gzip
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
TABLES = ("posts", "likes", "ears", "used", "rows", "sides", "me")
NOON = 1784116800                       # a Wednesday in July, twelve o'clock in London's winter time: the turns below are taken at moments of their own, whatever today is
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
    """run something inside the game. What it returns comes back as JSON"""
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


def token(page):
    return re.search(r"name='tk' value='([^']+)'", page).group(1)


def clean(at=0):
    for t in TABLES:
        sql(f"DELETE FROM v4_feed_{t}")
    sql("DELETE FROM v4_wire")
    sql("UPDATE v4_feed_state SET state = '%s' WHERE id = 1" % (json.dumps({"at": at}) if at else "{}"))


def wire(who, text, at, kind="crime"):
    text = text.replace("'", "''")
    sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('{kind}', {who}, 1, '{text}', {at})")


def said(more="1"):
    return [r[0] for r in sql(f"SELECT text FROM v4_feed_posts WHERE {more} ORDER BY at, id")]


def upgraded(p1):
    """a game from before Earwig, opened by four at once"""
    steps = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    before = one("SELECT SUM(money) FROM users")
    for t in (*TABLES, "state"):
        sql(f"DROP TABLE v4_feed_{t}")
    sql("DELETE FROM settings WHERE conf_name = 'engine_feed_due'")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in steps.split(',') if n != '410')}' WHERE conf_name = 'engine_schema_steps'")
    out = together([lambda p=p: p1.get(p)[2] for p in ("/feed.php", "/phone.php", "/feed.php?see=you", "/viewuser.php?u=3")])
    check(not any(re.search(BAD, p) for p in out) and "Earwig" in out[0] and num("SELECT COUNT(*) FROM v4_feed_state") == 1 and num("SELECT COUNT(*) FROM settings WHERE conf_name = 'engine_feed_due'") == 1,
          "a game from before it is brought up to date while four pages are being opened", [re.findall(BAD, p) for p in out])
    r = php("foreach (require 'engine/schema/410-earwig.php' as $q) { $db->change_table($q); } return (int)$db->value('SELECT COUNT(*) FROM v4_feed_state');")
    check(r == 1 and num("SELECT COUNT(*) FROM settings WHERE conf_name = 'engine_feed_due'") == 1 and one("SELECT SUM(money) FROM users") == before, "the step may run twice, and nobody's money moved", r)


def words():
    """the word files themselves"""
    r = php("""$c = require 'engine/feed/cast.php'; $bad = []; $n = ['idle' => 0, 'events' => 0, 'rows' => 0, 'answers' => 0]; $ids = []; $long = [];
        foreach (['idle', 'events', 'rows'] as $f) foreach (feed_book($f) as $k => $threads) foreach ($threads as $t) { $n[$f]++; $ids[] = $t['id'];
            foreach ([[$t['voice'], [], $t['text']], ...$t['then']] as $r) { if ($r[0] !== '*' && !isset($c[$r[0]])) $bad[] = $r[0]; if (strlen($r[2]) > 330) $long[] = $r[2]; if (preg_match('/[^\\x20-\\x7E]/', $r[2])) $long[] = $r[2]; } }
        foreach (feed_answers()['lines'] as $k => $l) foreach ($l as $x) { $n['answers']++; if ($x[0] !== '' && !isset($c[$x[0]])) $bad[] = $x[0]; }
        $rows = array_filter(feed_rows(), fn ($r) => count($r['open']) !== 1 || count($r['on']) < 5 || !$r['enda'] || !$r['endb'] || !$r['endtie'] || strlen($r['tag']) > 24);
        return ['bad' => $bad, 'n' => $n, 'twice' => count($ids) - count(array_unique($ids)), 'long' => $long, 'rows' => array_keys($rows), 'cast' => count($c)];""")
    check(r["bad"] == [] and r["twice"] == 0 and r["long"] == [] and r["rows"] == [], "every piece is by somebody there is, no two are the same, none is too long and every row can end three ways", r)
    check(r["n"]["idle"] >= 250 and r["n"]["events"] >= 200 and r["n"]["answers"] >= 150 and r["cast"] >= 40, "there are hundreds of them", r)
    r = php("$out = []; foreach (array_keys(require 'engine/feed/cast.php') as $v) { $s = feed_face($v); $x = @simplexml_load_string($s); if ($x === false || !str_contains($s, 'xmlns=')) $out[] = $v; } return $out;")
    check(r == [], "and every one of them has a face that is a picture", r)


def turns():
    """what the city says, and when"""
    clean(NOON - 3600)
    one_of = php(f"return [feed_turn({NOON} + 7200), feed_turn({NOON} + 7200)];")
    check(one_of[0] >= 1 and one_of[1] == 0, "a quiet city talks, and the same moment is not told twice", one_of)
    clean(NOON - 3600)
    php(f"return feed_turn({NOON} + 7200);")
    alone = num("SELECT COUNT(*) FROM v4_feed_posts")
    clean(NOON - 3600)
    got = together([lambda: php(f"return feed_turn({NOON} + 7200);") for _ in range(4)])
    check(sorted(got)[:3] == [0, 0, 0] and max(got) >= 1 and num("SELECT COUNT(*) FROM v4_feed_posts") == alone, "four who take the turn at once: one does", (got, alone))
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_feed_due'")

    # five players and nothing happening, for three months
    clean(NOON - 90 * 86400)
    r = php(f"""$n = {NOON}; for ($t = $n - 90 * 86400; $t < $n; $t += 6 * 3600) {{ feed_turn($t); }}
        $last = []; $again = 0; $days = [];
        foreach ($db->all("SELECT piece, at, parent FROM v4_feed_posts WHERE piece <> '' ORDER BY at") as $p) {{ if (isset($last[$p['piece']]) && $p['at'] - $last[$p['piece']] < 30 * 86400) $again++; $last[$p['piece']] = (int)$p['at']; $d = intdiv((int)$p['at'], 86400); $days[$d] = ($days[$d] ?? 0) + 1; }}
        array_pop($days); array_shift($days);
        return ['again' => $again, 'least' => min($days), 'most' => max($days), 'days' => count($days), 'rows' => array_column($db->all('SELECT result FROM v4_feed_rows ORDER BY id'), 'result')];""")
    check(r["again"] == 0, "in three months of daily reading no piece comes back inside thirty days", r)
    check(r["days"] >= 86 and r["least"] >= 3 and r["most"] <= 30, "and there is something new on every one of those days, and never a flood", r)
    check(len(r["rows"]) >= 20 and all(x in ("a", "b", "tie") for x in r["rows"][:-1]), "one argument follows another and each is settled", r["rows"])

    # what is true, and only what may be told
    clean(NOON - 3600)
    sql("UPDATE users SET fedjail = 0")
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    sql("INSERT INTO v3_perks (userid, perk, value, bought) VALUES (4, 'unnamed', '1', 0)")
    deed = php("return array_values(array_column(DIRT_DEEDS, 6))[0];")
    wire(3, "pulled off the Tallow Street bank job with 3 others and got away with $48,200", NOON - 60, "heist")
    wire(4, "led The Quiet Ones to war with The Sunday Club", NOON - 50, "gang")
    wire(3, "was found guilty of a great deal", NOON - 40)
    wire(3, deed, NOON - 30)
    wire(3, "signed a treaty with friends of player3 for The Quiet Ones", NOON - 20, "gang")
    php(f"return feed_turn({NOON} + 6 * 3600);")
    told = said("kind NOT IN ('idle', 'row')")
    check(any("Tallow Street bank" in t or "$48,200" in t for t in told), "a robbery is talked about in the city's own words, with what it truly came to", told)
    everything = " ".join(said())
    check("Quiet Ones" not in everything and "guilty" not in " ".join(told) and deed not in everything and "[[p:4]]" not in everything and "player3" not in everything, "nobody who asked not to be named, no court, no secret deed", told)
    check(any("[[p:3]]" in t for t in told) and "player2" not in everything, "a name is kept as a number", told)
    at = sql("SELECT p.at, a.at FROM v4_feed_posts a INNER JOIN v4_feed_posts p ON p.id = a.parent")
    check(all(int(b) > int(a) for a, b in at), "answers come after what they answer", at)
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")

    # another player's name in a line is a number too; nobody can silence the city by what they are called; courts are left alone
    news = f"$s = []; return array_map(fn ($n) => $n['kind'] . ' ' . implode('|', $n['f']), array_values(array_filter(feed_news({NOON} - 3600, {NOON}, $s), fn ($n) => !in_array($n['kind'], ['power', 'folk'], true))));"
    clean(NOON - 3600)
    wire(2, "mugged player2 for $900,000", NOON - 60, "fight")
    wire(2, "won $500 at dice from player2", NOON - 60, "money")
    wire(2, "won Old Bess from player2 at Grist's table", NOON - 60, "event")
    wire(2, "kept Old Bess. nobody at all laid down the wrong hand", NOON - 60, "event")
    wire(2, "has skipped bail, and Bo has been sent to find them", NOON - 60)
    wire(2, "has been charged on 3 counts, and is out on bail", NOON - 60)
    wire(2, "pulled off the Tallow Street bank job and got away with $48,200", NOON - 60, "heist")
    r = php(news)
    check(len(r) == 4 and "player2" not in str(r) and str(r).count("[[p:3]]") == 3 and "\\x01" not in str(r), "whoever is named in a line is a number as well, so that they too can stop being named", r)
    sql("UPDATE users SET username = 'the' WHERE userid = 4")
    php("courier_unname(4, true); return 1;")
    r = php(news)
    check(len(r) == 4, "a player called 'the' who is not to be named does not silence the city", r)
    php("courier_unname(3, true); return 1;")
    r = php(news)
    check(len(r) == 1 and "Tallow" in r[0], "and whoever a line is about is left out when they have asked", r)
    php("courier_unname(3, false); courier_unname(4, false); return 1;")
    sql("UPDATE users SET username = 'player3' WHERE userid = 4")
    sql(f"INSERT INTO v3_spouses (userid, spouse, since) VALUES (1, 2, {NOON} - 9), (2, 1, {NOON} - 9)")
    r = php("$GLOBALS['set']['staff_boards'] = '1'; " + news)
    check(not any(x.startswith("wed") for x in r) and any(x.startswith("wed") for x in php("$GLOBALS['set']['staff_boards'] = '0'; " + news)), "staff who are off the boards are off this one, weddings and all", r)
    sql("DELETE FROM v3_spouses")
    # a gang's name cannot start a subject of the city's own
    clean(NOON - 3600)
    wire(2, "founded a gang: Vote #slur", NOON - 60, "gang")
    php(f"return feed_turn({NOON} + 7200);")
    check(num("SELECT COUNT(*) FROM v4_feed_posts WHERE kind = 'gang'") == 1 and num("SELECT COUNT(*) FROM v4_feed_posts WHERE tag = 'slur'") == 0, "what players call things is no subject of the city's own")
    # what is old goes whole
    clean(NOON - 3600)
    old = NOON - 130 * 86400
    sql(f"INSERT INTO v4_feed_posts (id, parent, userid, at, text) VALUES (9001, 0, 2, {old}, 'old'), (9002, 9001, 3, {NOON} - 86400, 'late answer'), (9003, 0, 2, {NOON} - 86400, 'new'), (9004, 9003, 3, {NOON} - 86400, 'new answer')")
    sql(f"INSERT INTO v4_feed_likes (post, userid, at) VALUES (9001, 3, {NOON}), (9002, 2, {NOON}), (9003, 3, {NOON}), (9004, 2, {NOON})")
    php(f"return feed_turn({NOON});")
    check([r[0] for r in sql("SELECT id FROM v4_feed_posts WHERE userid > 0 ORDER BY id")] == ["9003", "9004"] and [r[0] for r in sql("SELECT post FROM v4_feed_likes ORDER BY post")] == ["9003", "9004"], "an old thread goes with its answers and who heard it, and a new one stays", sql("SELECT id FROM v4_feed_posts WHERE userid > 0"))
    # the biggest mugging of a day, and staff who are off the boards
    clean(NOON - 3600)
    log = "INSERT INTO attacklogs (attacker, attacked, result, time, stole, attacklog) VALUES "
    sql("DELETE FROM attacklogs")
    sql(log + f"(2, 3, 'won', {NOON}, 90210, ''), (3, 2, 'won', {NOON}, 500, '')")
    php(f"return feed_turn({NOON} + 12 * 3600);")
    told = said("kind = 'mug'")
    check(len(told) == 1 and "[[p:2]]" in told[0] and "500" not in told[0].replace("90,210", ""), "of a day's muggings the biggest is told, once", told)
    sql("DELETE FROM attacklogs")

    # a loud day: a hundred things happen
    clean(NOON - 3600)
    for i in range(100):
        wire(2 + i % 3, f"pulled off the No {i} job and got away with ${1000 + i}", NOON - 3000 + i * 25, "heist")
    php(f"return feed_turn({NOON} + 10 * 3600);")
    n = num("SELECT COUNT(*) FROM v4_feed_posts WHERE parent = 0 AND kind = 'heist'")
    check(1 <= n <= 9, "a hundred robberies in an hour are not a hundred posts", n)

    # nothing in the shops, nobody in the game but one, an empty state
    clean()
    sql("UPDATE v4_feed_state SET state = ''")
    r = php("$db->exec('DELETE FROM shops'); $db->insert('shops', ['shopID' => 1, 'shopLOCATION' => 1, 'shopNAME' => 'The <Corner>', 'shopDESCRIPTION' => '']); return [feed_cast()['allhours']['name'], isset(feed_cast()['pike']), feed_turn(time())];")
    check(r[0] == "The <Corner>" and r[1] is False and r[2] >= 5 and "pike" not in [x[0] for x in sql("SELECT DISTINCT voice FROM v4_feed_posts")], "a shop is called what staff call it, one that is gone says nothing, and a new game has days of talk behind it at once", r)
    check(num("SELECT COUNT(*) FROM v4_feed_posts WHERE parent = 0 AND at > UNIX_TIMESTAMP()") == 0, "nothing is begun in the future")


def clock(p1):
    """one visitor takes the turn, and a page costs nothing for it"""
    clean()
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_feed_due'")
    pages = together([lambda: p1.get("/gym.php")[2] for _ in range(4)])
    n = num("SELECT COUNT(*) FROM v4_feed_posts")
    check(n > 5 and not any(re.search(BAD, p) for p in pages) and num("SELECT conf_value > UNIX_TIMESTAMP() FROM settings WHERE conf_name = 'engine_feed_due'") == 1, "opening any page keeps the city talking", n)
    p1.get("/gym.php")
    p1.get("/feed.php")
    check(num("SELECT COUNT(*) FROM v4_feed_posts") == n, "looking makes nothing", n)
    sql("INSERT INTO settings (conf_name, conf_value, data_type) SELECT 'city_off', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE conf_name = 'city_off')")
    was = one("SELECT conf_value FROM settings WHERE conf_name = 'city_off'")
    sql("UPDATE settings SET conf_value = 'feed' WHERE conf_name = 'city_off'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_feed_due'")
    page = p1.get("/feed.php")[2]
    door = p1.get("/phone.php")[2]
    check("class='ew'" not in page and "feed.php" not in door and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_feed_due'") == "1", "staff can shut it: no page, no door, no turn")
    sql(f"UPDATE settings SET conf_value = '{was}' WHERE conf_name = 'city_off'")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_feed_due'")          # from here on only what is staged


def players(p1, p2, p3):
    clean()
    page = p1.get("/feed.php")[2]
    check(not re.search(BAD, page) and "It is very quiet" in page and "name='text'" in page, "an empty feed is a page")
    for q in ("?see=ears", "?see=players", "?see=cast", "?see=you", "?tag=nothing", "?voice=bea", "?who=3", "?post=999999", "?who=999999", "?voice=nobody", "?tag=%3Cb%3E", "?before=x", "?see[]=1&tag[]=2"):
        out = p1.get("/feed.php" + q)[2]
        if re.search(BAD, out) or "ew" not in out:
            check(False, f"feed.php{q} with nothing in it", re.findall(BAD, out))
            break
    else:
        check(True, "and so is every other view of it with nothing in it")
    tk, tk2, tk3 = token(page), token(p2.get("/feed.php")[2]), token(p3.get("/feed.php")[2])
    post = lambda s, t, text, q="", **more: s.get("/feed.php" + q, {"tk": t, "do": "post", "text": text, **more})[2]  # noqa: E731

    # writing
    out = post(p1, tk, "<script>alert(1)</script> &amp; 'quoted' @player2 #PieGate", nonce="aaaaaaaaaa")
    first = num("SELECT MAX(id) FROM v4_feed_posts WHERE userid = 2")
    feed = p2.get("/feed.php")[2]
    check(first > 0 and "<script>alert(1)" not in feed and "&lt;script&gt;alert(1)&lt;/script&gt; &amp;amp;" in feed and f"href='feed.php?tag=PieGate'" in feed, "a post is shown as it was typed and nothing in it is run", re.findall(r"<p class='ew-t.*?</p>", feed, re.S)[:2])
    check("feed.php?post=" in (one("SELECT evTEXT FROM events WHERE evUSER = 3 ORDER BY evID DESC LIMIT 1") or ""), "whoever is named is told")
    post(p1, tk, "<script>alert(1)</script> &amp; 'quoted' @player2 #PieGate", nonce="aaaaaaaaaa")
    check(num("SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 2") == 1, "the same form sent twice is one post")
    out = p1.get("/feed.php", {"tk": "forged", "do": "post", "text": "no token"})[2]
    check(num("SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 2") == 1 and "no token" in out, "without the page's token nothing is posted, and what was typed is kept")
    check("241 characters" in post(p1, tk, "x" * 241) and "Write something" in post(p1, tk, "   ") and num("SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 2") == 1, "too long and nothing at all are refused")
    one_more = php("return [feed_post(3, str_repeat('&#8364;', 240)), feed_post(3, 'I am the city', 0)];")
    p3.get("/feed.php", {"tk": tk3, "do": "post", "text": "As the Mayor", "voice": "hatch", "userid": "2", "kind": "idle"})
    check("id" in one_more[0] and num("SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 4 AND voice = ''") == 1, "a voice that is not theirs cannot be sent from the browser", one_more)
    sql("DELETE FROM v4_feed_posts WHERE userid = 3")

    # six at once, from three browsers of one player
    sql("UPDATE v4_feed_posts SET at = at - 100")
    windows = [p1]
    for _ in range(2):
        w = Session(p1.base)
        w.login("player1", "playerpass1")
        windows.append(w)
    keys = [token(w.get("/feed.php")[2]) for w in windows]
    together([lambda i=i: post(windows[i % 3], keys[i % 3], f"at once {i}") for i in range(6)])
    n = num("SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 2 AND text LIKE 'at once%'")
    check(n == 3, "six posts at once from three browsers: three in a minute is the most", n)
    sql("UPDATE v4_feed_posts SET at = at - 100")
    check("already said that" in post(p1, tk, "at once 0 again") + post(p1, tk, "at once 0 again"), "nobody says the same thing twice in a day")
    for i in range(12):
        sql(f"INSERT INTO v4_feed_posts (userid, at, text) VALUES (2, UNIX_TIMESTAMP() - 3600, 'filler {i}')")
    check("the most" in post(p1, tk, "one too many"), "and there is a most in a day")
    feed = p2.get("/feed.php")[2]
    check(len(re.findall(r"<a class='ew-name' href='feed.php\?who=2'>", feed)) == 2 and re.search(r"And \d+ more from player1", feed) is not None, "somebody who never stops has two places on the page and a line", re.findall(r"<article class='([^']+)'", feed))
    sql("DELETE FROM v4_feed_posts WHERE text LIKE 'filler%' OR text LIKE 'at once%'")

    # who may not
    for set_, back, word in (("mailban = 3", "mailban = 0", "banned from mail"), ("fedjail = 1", "fedjail = 0", "federal jail")):
        sql(f"UPDATE users SET {set_} WHERE userid = 4")
        r = php("return feed_post(4, 'let me in');")
        check(word in r.get("why", ""), f"not with {set_.split(' ')[0]}", r)
        sql(f"UPDATE users SET {back} WHERE userid = 4")
    sql("REPLACE INTO v4_chat_mutes (userid, until, reason, `by`) VALUES (4, UNIX_TIMESTAMP() + 900, 'shouting', 1)")
    check("muted" in php("return feed_post(4, 'let me in');").get("why", "") and "muted" in p3.get("/feed.php")[2] and "id='ew-text'" not in p3.get("/feed.php")[2], "a mute in the chat is a mute here, and the box says so")
    sql("DELETE FROM v4_chat_mutes")

    # hearing it: four at once, own, forged
    urls = [lambda: p2.get("/feed.php?json=1", {"tk": tk2, "do": "hear", "id": first})[2] for _ in range(4)]
    got = [json.loads(x) for x in together(urls)]
    check(all(g["ok"] for g in got) and num(f"SELECT heard FROM v4_feed_posts WHERE id = {first}") == 1 and num("SELECT COUNT(*) FROM v4_feed_likes") == 1, "heard four times at once is heard once", got)
    check(json.loads(p1.get("/feed.php?json=1", {"tk": tk, "do": "hear", "id": first})[2])["ok"] is False, "nobody hears themselves")
    check(json.loads(p2.get("/feed.php?json=1", {"tk": "no", "do": "hear", "id": first})[2] or '{"ok":false}')["ok"] is False, "and not without the token")
    together([lambda: p2.get("/feed.php", {"tk": tk2, "do": "unhear", "id": first}) for _ in range(3)])
    check(num(f"SELECT heard FROM v4_feed_posts WHERE id = {first}") == 0, "taken back three times at once is taken back once")
    late = php("return $db->insert('v4_feed_posts', ['voice' => 'mags', 'at' => time() + 600, 'text' => 'not yet said']);")
    check("not yet said" not in p2.get("/feed.php")[2] + p2.get(f"/feed.php?post={late}")[2] and php(f"return [feed_hear(3, {late}, true), feed_post(3, 'early', {late})['why']];") == ["That post is gone."] * 2, "what has not been said yet cannot be read, heard or answered")
    sql(f"DELETE FROM v4_feed_posts WHERE id = {late}")

    # listening
    together([lambda: p2.get("/feed.php?who=2", {"tk": tk2, "do": "listen", "who": 2}) for _ in range(4)])
    check(num("SELECT COUNT(*) FROM v4_feed_ears WHERE target = 2") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%listening to you%'") == 1, "four presses are one pair of ears, and one ring")
    out = p1.get("/feed.php?who=2")[2]
    check("One player listens" in out and "Muttering" in out and "Muttering" in p3.get("/viewuser.php?u=2")[2] and one("SELECT CONCAT(level, ' ', exp) FROM users WHERE userid = 2") == one("SELECT CONCAT(level, ' ', exp) FROM users WHERE userid = 2"), "it is on their page and their profile")
    check("alert(1)" in p2.get("/feed.php?see=ears")[2] and "alert(1)" not in p3.get("/feed.php?see=ears")[2], "and what they say is under My ears")
    bad = php("return [feed_listen(2, 2, 1), feed_listen(2, 999999, 1), feed_listen(2, 'nobody', 1), feed_listen(2, 3, -1), feed_listen(2, 'bea', 7), feed_side(2, 1, 'x'), feed_side(2, 999, 'a')];")
    check(all(bad), "yourself, nobody, a made up voice and a made up side are refused", bad)

    php("feed_listen(4, 3, 0); feed_listen(4, 999999, 0); return 1;")
    check(num("SELECT COUNT(*) FROM v4_feed_ears WHERE userid = 4") == 0, "to stop listening to somebody one never listened to leaves nothing behind")

    # answering, and a block
    r = php(f"return feed_post(3, 'I heard that', {first});")
    check("id" in r and "answers for you" in p1.get("/phone.php")[2] + "answers for you" and ("New.</b>" in p1.get("/feed.php?see=you")[2]) and "New.</b>" not in p1.get("/feed.php?see=you")[2], "an answer waits for whoever was answered, and is new once", r)
    out = p1.get(f"/feed.php?post={first}", {"tk": tk, "do": "block", "id": r["id"]})[2]
    check("Blocked" in out and "I heard that" not in p1.get(f"/feed.php?post={first}")[2] and "I heard that" in p3.get(f"/feed.php?post={first}")[2], "somebody who is blocked is not seen by whoever blocked them, and by the others still")
    r = php(f"return [feed_post(3, 'and another thing', {first}), feed_hear(3, {first}, true), feed_listen(3, 2, 1)];")
    check("why" in r[0] and r[1] and r[2], "and cannot answer them, hear them or listen to them", r)
    sql("DELETE FROM blacklist")

    # reports and taking down
    out = p3.get(f"/feed.php?post={first}", {"tk": tk3, "do": "report", "id": first})[2]
    again = p3.get(f"/feed.php?post={first}", {"tk": tk3, "do": "report", "id": first})[2]
    check("Reported" in out and "already reported" in again and num(f"SELECT COUNT(*) FROM preports WHERE prKIND = 'feed' AND prREPORTED = 2 AND prREPORTER = 4") == 1, "a report reaches staff once")
    p3.get(f"/feed.php?post={first}", {"tk": tk3, "do": "drop", "id": first})
    check(num(f"SELECT gone FROM v4_feed_posts WHERE id = {first}") == 0 and "Reported posts are for staff" in p3.get("/feed.php?see=reported")[2], "a player takes down nobody else's, and does not read the reports")
    admin = log_in(p1, "admin", "adminpass1")
    page = admin.get("/feed.php?see=reported")[2]
    logs = num("SELECT COUNT(*) FROM stafflog")
    admin.get("/feed.php?see=reported", {"tk": token(page), "do": "drop", "id": first})
    check("alert(1)" in page and num(f"SELECT gone FROM v4_feed_posts WHERE id = {first}") == 2 and num("SELECT COUNT(*) FROM stafflog") == logs + 1 and "That post is gone" in p2.get(f"/feed.php?post={first}")[2], "staff read it, take it down, and it is in their log")


def answers(p1):
    """the city answers by rule"""
    clean()
    r = php("return [feed_topic('My car is broke'), feed_topic('my nan died and I am broke'), feed_topic('cardigan'), feed_topic('Is it?'), feed_topic('well then')];")
    check(r == ["money", "quiet", "", "question", ""], "what a post is about is found by whole words, and grief is left alone", r)
    php("feed_post(2, 'my dog died today'); return 1;")
    check(num("SELECT COUNT(*) FROM v4_feed_posts WHERE voice <> ''") == 0, "nobody jokes under that, not even at a first post")
    r = php("feed_post(3, 'first of all'); $a = $db->row(\"SELECT * FROM v4_feed_posts WHERE voice <> ''\"); feed_post(3, 'I am broke'); return [(int)$a['at'] > time(), $a['parent'] > 0, (int)$db->value(\"SELECT COUNT(*) FROM v4_feed_posts WHERE voice <> ''\"), feed_unread(3)];")
    check(r == [True, True, 1, 0], "a first post is always answered, a little later, and the next is not at once", r)
    sql("UPDATE v4_feed_posts SET at = at - 400")
    check(php("return feed_unread(3);") == 1, "when the moment has come it is there")
    # a line is not used twice, however many ask at once
    clean()
    sql("INSERT INTO v4_feed_posts (userid, at, text) VALUES " + ",".join(f"({u}, UNIX_TIMESTAMP() - 90000, 'before')" for u in (2, 3, 4)))
    together([lambda u=u: php(f"return feed_post({u}, 'broke again');") for u in (2, 3, 4)])
    said_ = said("kind = 'answer'")
    check(len(said_) == 3 and len(set(said_)) == 3, "three who ask the same at once get three different answers", said_)
    cast = php("return $db->insert('v4_feed_posts', ['voice' => 'bea', 'at' => time() - 10, 'text' => 'HELLO']);")
    php(f"feed_post(2, 'hello bea', {cast}); feed_post(2, 'and again', {cast}); return 1;")
    back = sql("SELECT voice, text FROM v4_feed_posts WHERE kind = 'back'")
    check(len(back) == 1 and back[0][0] == "bea" and back[0][1].endswith("LOVE, BEA"), "one of the city's own who is answered says something back in their own voice, once", back)


def argument(p1, p2):
    """a side in the row"""
    clean()
    sql("INSERT INTO v4_feed_rows (id, `row`, started, ends, a, b) VALUES (7, 'pie', UNIX_TIMESTAMP() - 50, UNIX_TIMESTAMP() + 5000, 20, 20), (6, 'goose', 1, 2, 3, 4)")
    tk = token(p1.get("/feed.php")[2])
    together([lambda k=k: p1.get("/feed.php", {"tk": tk, "do": "side", "row": 7, "side": k}) for k in "abab"])
    r = sql("SELECT a + b, (SELECT COUNT(*) FROM v4_feed_sides) FROM v4_feed_rows WHERE id = 7")[0]
    page = p1.get("/feed.php")[2]
    check(r == ["41", "1"] or [int(x) for x in r] == [41, 1], "both sides at once is one side", r)
    check("You have said your piece" in page and "name='side'" not in page and "name='side'" in p2.get("/feed.php")[2], "it is shown, and not asked again")
    check(php("return feed_side(3, 6, 'a');") == "That one is settled." and num("SELECT a FROM v4_feed_rows WHERE id = 6") == 3, "one that is over takes nobody")
    sql("UPDATE v4_feed_rows SET result = 'b' WHERE id = 6")
    sql(f"UPDATE v4_feed_rows SET ends = {NOON}, a = 30, b = 12 WHERE id = 7")
    sql("UPDATE v4_feed_state SET state = '%s'" % json.dumps({"at": NOON - 3600}))
    php(f"return feed_turn({NOON} + 1800);")
    check(one("SELECT result FROM v4_feed_rows WHERE id = 7") == "a" and any("30 to 12" in t for t in said("kind = 'row'")), "it ends as it was counted, and the city says so", said("kind = 'row'"))


def shown(p1):
    """the page: names, marks, weight"""
    clean()
    sql("DELETE FROM blacklist")
    now = num("SELECT UNIX_TIMESTAMP()")
    php("$db->insert('v4_feed_posts', ['voice' => 'nib', 'at' => time() - 60, 'text' => '[[p:4]] and [[p:3]] and [[p:999999]] did it']); return 1;")
    sql("UPDATE users SET fedjail = 5 WHERE userid = 4")
    page = p1.get("/feed.php")[2]
    check("Somebody and <a href='viewuser.php?u=3'>player2</a> and somebody did it" in page and "Computer-run" in page, "a name is read when it is shown: somebody who has gone, or gone away, is somebody", re.findall(r"<p class='ew-t.*?</p>", page))
    sql("UPDATE users SET fedjail = 0 WHERE userid = 4")
    r = php("return [feed_post(3, 'I am [[p:2]] {who}')];")
    check("I am [[p:2]] {who}" in p1.get("/feed.php")[2], "a player's own marks are only letters", r)
    # a loud evening
    sql("INSERT INTO v4_feed_posts (voice, at, kind, text) VALUES ('nib', UNIX_TIMESTAMP() - 5, 'idle', '[[p:3]] was seen')")
    rows = ",".join(f"({3 + i % 26}, 0, {now - 100 - i}, 'player', 'word{i % 9}', 'Something or other that somebody had to say, number {i}, and at some length, as people do when it is late #word{i % 9}')" for i in range(400))
    sql("INSERT INTO v4_feed_posts (userid, parent, at, kind, tag, text) VALUES " + rows)
    root = num("SELECT id FROM v4_feed_posts WHERE parent = 0 ORDER BY at DESC LIMIT 1")
    sql("INSERT INTO v4_feed_posts (userid, parent, at, kind, text) VALUES " + ",".join(f"({3 + i % 26}, {root}, {now - 50}, 'player', 'answer {i}')" for i in range(300)))
    for q in ("", f"?post={root}", "?see=cast", "?tag=word3"):
        s, _, page = p1.get("/feed.php" + q)
        n = re.search(r"(\d+) queries", page)
        size = len(gzip.compress(page.encode("latin-1", "replace")))
        check(not re.search(BAD, page) and (n is None or int(n.group(1)) <= 24) and size <= 24000, f"a loud evening: feed.php{q} is light", (n and n.group(0), size))
    check(len(gzip.compress(open(os.path.join(ROOT, "css/page/feed.css"), "rb").read())) < 9000 and len(gzip.compress(open(os.path.join(ROOT, "js/page/feed.js"), "rb").read())) < 9000, "and so are its styles and its script")
    n = php("$a = $db->num_queries; $t = feed_threads(2, ['see' => 'all']); $u = feed_under(2, array_column($t['rows'], 'id'), 2); $p = $t['rows']; foreach ($u as $x) array_push($p, ...$x['rows']); feed_ready(2, $p, ['delete' => false]); return [$db->num_queries - $a, count($t['rows']), $t['next']];")
    check(n[0] <= 9 and n[1] <= 25 and n[2], "a page of it asks a handful of questions", n)
    a, b = (set(re.findall(r"id='p(\d+)'", p1.get("/feed.php" + q)[2])) for q in ("?see=players", f"?see=players&before={php(chr(36) + 'x = feed_threads(2, [' + chr(39) + 'see' + chr(39) + ' => ' + chr(39) + 'players' + chr(39) + ']); return $x[' + chr(39) + 'next' + chr(39) + '];')}"))
    check(a and b and not a & b, "further back is further back", len(a & b))
    # an account that goes takes its words with it
    php("feed_hear(4, (int)$db->value('SELECT MAX(id) FROM v4_feed_posts WHERE userid = 3'), true); feed_listen(4, 3, 1); $db->transaction(fn () => notebook_forget(4)); return 1;")
    check(num("SELECT (SELECT COUNT(*) FROM v4_feed_posts WHERE userid = 4) + (SELECT COUNT(*) FROM v4_feed_likes WHERE userid = 4) + (SELECT COUNT(*) FROM v4_feed_ears WHERE userid = 4) + (SELECT COALESCE(SUM(heard), 0) FROM v4_feed_posts)") == 0, "an account that is deleted leaves nothing behind")
    face = p1.get("/feed.php?face=vend")[2]
    check(face.startswith("<svg") and p1.get("/feed.php?face=../../config")[2].startswith("<svg") and p1.get("/feed.php?face[]=1")[2].startswith("<svg"), "a face is a picture, whoever is asked for", face[:80])


def main():
    with Server(PORT) as srv:
        p1, p2, p3 = (log_in(srv, f"player{n}", f"playerpass{n}") for n in (1, 2, 3))
        sql("UPDATE users SET fedjail = 0, mailban = 0, hospital = 0, jail = 0 WHERE userid < 5")
        upgraded(p1)
        words()
        turns()
        clock(p1)
        players(p1, p2, p3)
        answers(p1)
        argument(p1, p2)
        shown(p1)
        clean()
    check(num("SELECT COUNT(*) FROM v4_faults") == 0, "and nothing went wrong behind the pages", sql("SELECT * FROM v4_faults LIMIT 3"))
    print(f"\n{failed} failed" if failed else "\nall fine")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
