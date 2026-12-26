#!/usr/bin/env python3
"""LMCodes: what residents believe: the engines (core, chapels, prayers), and then faith.php and a player in the pews.  python3 tests/v4/faith.py  (reinstalls the game it is run in, with --world)"""
import concurrent.futures as cf
import gzip
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1


def php(*args):
    return subprocess.run(["php", *args], cwd=ROOT, capture_output=True, text=True, errors="replace")


c = dict(re.findall(r"['\"](hostname|username|password|database)['\"]\s*=>\s*['\"]([^'\"]*)", open(os.path.join(ROOT, "config.php")).read()))


def fresh():
    return php("tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world")


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(one(q) or 0)


# each engine test has a game of its own, the core last: the pages below go on with the residents it leaves
for name in ("chapels", "prayers", "engine"):
    if not os.path.exists(os.path.join(ROOT, f"tests/v4/faith_{name}.php")):
        continue
    r = fresh()
    check(r.returncode == 0, "a whole world, with fourteen cities", r.stdout[-300:] + r.stderr[-300:])
    three = [(int(i), n) for i, n in sql("SELECT id, name FROM v4_faiths ORDER BY id")]
    check(three == [(1, "The Rent Book"), (2, "The Tenants"), (3, "The Long Platform")], "and three faiths, numbered as the game knows them", three)
    r = php(f"tests/v4/faith_{name}.php")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0 and "Warning" not in r.stdout + r.stderr, f"faith_{name}.php passes", r.stderr or r.stdout[-500:])

print("\n# the words")
for f in ("creeds", "pews", "pulpit", "prayers", "hand"):
    text = open(os.path.join(ROOT, f"engine/faith/{f}.php"), "rb").read()
    lines = [x for x in re.findall(r"'((?:[^'\\]|\\.)*)'", text.decode("latin-1").split("return [", 1)[1]) if " " in x]
    real = re.compile(r"\b(god|gods|lord|jesus|christ|allah|bible|gospel|amen|saints?|church|mosque|temple|synagogue|angel|heaven|hell|priest|bishop|pope|buddha|quran|torah|satan|devil)\b", re.I)
    check(all(b < 128 for b in text) and lines and not [x for x in lines if real.search(x)], f"{f}.php is plain letters, and nobody's real religion", [x for x in lines if real.search(x)][:3])
    check(not [x for x in lines if re.search(r"\b(staff|administrators?|admin|player\d)\b", x, re.I)], "and none of it says who asked for it", [x for x in lines if re.search(r"\b(staff|admin)", x, re.I)][:3])

print("\n# the pages")
P = "/faith.php"
MONEY = "SELECT GROUP_CONCAT(CONCAT_WS('/', userid, money, crystals, bankmoney, hospital, jail, gang, location, level, energy, will, brave, exp) ORDER BY userid) FROM users WHERE user_level <> 0"


def queries(body):
    m = re.search(r'class="foot">(\d+) queries', body)
    return int(m.group(1)) if m else 999


def page_of(body):
    return body.split('<div class="page">')[-1].split('class="foot"')[0]


def token(body):
    m = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", page_of(body))
    return m.group(1) if m else ""


def whole(answers):
    """every page of these is there, in 24 queries and 24000 bytes, with no trouble in it"""
    bad = {}
    for path, (code, _, body) in answers.items():
        size = len(gzip.compress(body.encode("latin-1", "replace"), 6))
        if code != 200 or queries(body) > 24 or size > 24000 or re.search(r"Warning|Fatal|Deprecated|Notice:|Undefined", body) or re.search(r"\{[a-z_]+\}", re.sub(r"<(style|script).*?</\1>", "", page_of(body), flags=re.S)):
            bad[path] = (code, queries(body), size, re.findall(r"(?:Warning|Fatal|Undefined).{0,120}", body)[:1])
    return bad


sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'")
sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
for t in ("v4_faith_players", "v4_faith_events", "v4_faith_log", "v4_prayers", "v4_chapels"):
    sql(f"DELETE FROM {t}")
sql("DELETE FROM v4_faiths WHERE id > 3")
sql("UPDATE v4_faiths SET souls = 0, was = 0, prophet = 0, ended = 0")
sql("UPDATE users SET location = 1, jail = 0, hospital = 0 WHERE user_level <> 0")
kept = sql("SELECT userid, faith, belief FROM v4_believers")
sql("DELETE FROM v4_believers")
soon = "UNIX_TIMESTAMP() + 40 * 86400"


def chapel(cid, faith, city, more=""):
    sql(f"INSERT INTO v4_chapels (id, faith, city, name, preacher, souls, fervour, plate, goes, theme, feast, began, next) SELECT {cid}, {faith}, {city}, 'The Test Room {cid}', MIN(userid) + {cid}, 30, 70, 500, 'poor', 'rent', {soon}, 1, 4000000000 FROM v4_residents")


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p, twin, q, x = (Session(srv.base) for _ in range(4))
    check(all((p.login("player1", "playerpass1")[0], twin.login("player1", "playerpass1")[0], q.login("player2", "playerpass2")[0], x.login("player3", "playerpass3")[0])), "they are in")
    me, other, third = (num(f"SELECT userid FROM users WHERE username = 'player{n}'") for n in (1, 2, 3))
    was = one(MONEY)
    seat = f"SELECT chapel FROM v4_faith_players WHERE userid = {me}"
    standing = f"SELECT standing FROM v4_faith_players WHERE userid = {me}"

    front = p.get(P)
    check(not whole({P: front}) and "Nobody has made their mind up" in front[2] and "The Rent Book" in front[2] and "do' value='join'" not in front[2], "on the first morning there are three faiths and nobody in them, and the page says so", whole({P: front}))
    for i in range(0, len(kept), 200):
        sql("INSERT INTO v4_believers (userid, faith, belief) VALUES " + ",".join(f"({u}, {f}, {b})" for u, f, b in kept[i:i + 200]))
    sql("UPDATE v4_faiths AS f SET f.souls = (SELECT COUNT(*) FROM v4_believers AS b WHERE b.faith = f.id), f.was = 1")
    for cid, faith, city in ((1, 1, 1), (2, 2, 1), (3, 3, 2), (4, 1, 2)):
        chapel(cid, faith, city)
    sql("UPDATE v4_chapels SET foe = 3 - id, foe_at = UNIX_TIMESTAMP(), foe_why = 'chairs', score = id WHERE id IN (1, 2)")
    sql("INSERT INTO v4_faith_log (at, kind, weight, city, faith, chapel, line) VALUES (UNIX_TIMESTAMP(), 'open', 2, 1, 1, 1, 'The Test Room 1 has opened. It smells of paint.'), (UNIX_TIMESTAMP(), 'sermon', 1, 1, 1, 1, 'Somebody spoke for a good while.')")
    for i, (cid, end) in enumerate(((1, soon), (1, soon), (2, soon), (1, "1"))):
        sql(f"INSERT INTO v4_prayers (id, userid, faith, chapel, city, kind, line, at, ends) SELECT {i + 1}, MIN(userid) + 30 + {i}, 1, {cid}, 1, 'thanks', 'Let the kettle number {i + 1} boil.', 1, {end} FROM v4_residents")
    front = p.get(P)
    body = page_of(front[2])
    check(not whole({P: front}) and all(w in body for w in ("The Rent Book", "The Tenants", "The Long Platform", "<svg", "The Test Room 1", "The Test Room 2", "Not on speaking terms", "It smells of paint", "Coming up", "In other cities")), "who believes what, the chapels, the feud, the record and the feasts are on it", whole({P: front}))
    check("spoke for a good while" not in body and body.index("The Test Room 1") < body.index("In other cities") < body.index("The Test Room 3") if "The Test Room 3" in body else "In other cities" in body, "with the player's own city before the others, and small talk left out")
    room, far = p.get(P + "?c=1"), p.get(P + "?c=3")
    body = page_of(room[2])
    check(not whole({"1": room, "3": far}) and "kettle number 1" in body and "kettle number 2" in body and "number 3" not in body and "number 4" not in body and "spoke for a good while" in body and "viewuser.php?u=" in body and "The Test Room 2" in body, "a chapel has its preacher, its own waiting prayers, its foe and its record", whole({"1": room, "3": far}))
    check("value='join'" in body and "value='join'" not in page_of(far[2]) and "value='candle'" not in body, "a seat may be had in a chapel of the city they are in, and there only")
    faith = p.get(P + "?f=1")
    check(not whole({"f": faith}) and "The Test Room 1" in faith[2] and "The Test Room 4" in faith[2] and "The Test Room 2" not in page_of(faith[2]).split("What is remembered")[0], "a faith has its own chapels", whole({"f": faith}))
    odd = {a: p.get(P + a) for a in ("?c=99999", "?f=99999", "?c=-1", "?f=1%27", "?c[]=1", "?f[]=2", "?c=1&f=2")}
    check(not whole(odd), "nonsense in the address is a page like another", whole(odd))

    print("\n# a seat")
    n = num("SELECT COUNT(*) FROM v4_faith_players")
    p.get(P, {"do": "join", "c": 1})
    p.get(P, {"do": "join", "c": 1, "verf": "nonsense"})
    check(num("SELECT COUNT(*) FROM v4_faith_players") == n, "nothing happens without a token")
    p.get(P, {"do": "join", "c": 3, "verf": token(p.get(P)[2])})
    check(num(seat) == 0, "nor in another city, whatever the form says")
    t1, t2 = token(p.get(P)[2]), token(twin.get(P)[2])
    with cf.ThreadPoolExecutor(2) as pool:
        got = list(pool.map(lambda s: s[0].get(P + "?c=1", {"do": "join", "c": 1, "verf": s[1]})[2], ((p, t1), (twin, t2))))
    check(num(seat) == 1 and sum("Nobody asks what you believe" in g for g in got) == 1, "two clicks at once are one seat", [page_of(g)[:200] for g in got])
    check("player1" in page_of(q.get(P + "?c=1")[2]).split("Players in the pews")[1], "and the others can see who sits there")
    t1, t2 = token(p.get(P + "?c=1")[2]), token(twin.get(P + "?c=1")[2])
    with cf.ThreadPoolExecutor(2) as pool:
        got = list(pool.map(lambda s: s[0].get(P + "?c=1", {"do": "candle", "prayer": 1, "verf": s[1]})[2], ((p, t1), (twin, t2))))
    check(num(standing) == 1 and num("SELECT candles FROM v4_prayers WHERE id = 1") == 1 and sum("It is lit" in g for g in got) == 1, "two candles at once are one", num(standing))
    body = page_of(p.get(P + "?c=1")[2])
    check("value='candle'" not in body and "value='candle'" not in page_of(p.get(P)[2]), "and there is no second button that day")
    q.get(P, {"do": "candle", "prayer": 1, "verf": token(q.get(P)[2])})
    check(num("SELECT candles FROM v4_prayers WHERE id = 1") == 1, "whoever has no seat lights nothing")

    print("\n# the keys")
    p.get(P, {"do": "keep", "verf": token(p.get(P)[2])})
    p.get(P, {"do": "plate", "goes": "roof", "verf": token(p.get(P)[2])})
    check(num("SELECT keeper FROM v4_chapels WHERE id = 1") == 0 and one("SELECT goes FROM v4_chapels WHERE id = 1") == "poor", "not for a newcomer")
    sql(f"UPDATE v4_faith_players SET standing = 7 WHERE userid = {me}")
    body = p.get(P + "?c=1")[2]
    check("value='keep'" in body, "for somebody they know there is a button")
    p.get(P + "?c=1", {"do": "keep", "verf": token(body)})
    body = page_of(p.get(P + "?c=1")[2])
    check(num("SELECT keeper FROM v4_chapels WHERE id = 1") == me and "You have the keys" in body and "value='sermon'" in body and "value='plate'" in body and [k for k in ("poor", "roof", "feast", "purse", "hall", "owed") if f"value='{k}'" in re.search(r"<select[^>]*name='goes'.*?</select>", body, re.S).group(0)] == ["poor", "roof", "feast"], "and they have them, with a say in two things")
    for goes in ("purse", "hall", "1", "roof", "feast"):
        p.get(P + "?c=1", {"do": "plate", "goes": goes, "verf": token(p.get(P)[2])})
    for theme in ("money", "roof", "train"):
        p.get(P + "?c=1", {"do": "sermon", "theme": theme, "verf": token(p.get(P)[2])})
    check(sql("SELECT goes, theme, plate FROM v4_chapels WHERE id = 1") == [["roof", "roof", "500"]] or [str(v) for v in sql("SELECT goes, theme, plate FROM v4_chapels WHERE id = 1")[0]] == ["roof", "roof", "500"], "once a day each, never to a pocket, and the plate itself is not touched", sql("SELECT goes, theme, plate FROM v4_chapels WHERE id = 1"))
    sql(f"INSERT INTO v4_faith_players (userid, faith, chapel, standing, lit) SELECT {other}, 1, 1, 50, lit FROM v4_faith_players WHERE userid = {me}")
    check("value='keep'" not in q.get(P + "?c=1")[2], "nobody else is offered them")
    # who sits there says where they are, and nobody does whom the rest of the game does not tell of
    pew = lambda s: (f"viewuser.php?u={other}'" in page_of(s.get(P + "?c=1")[2]), rack(s))
    rack = lambda s: re.sub(r"\s+", " ", re.search(r"<svg.*?</svg>", page_of(s.get(P + "?c=1")[2]), re.S).group(0))
    sql(f"UPDATE v4_faith_players SET lit = (SELECT d FROM (SELECT MAX(lit) AS d FROM v4_faith_players) AS m) WHERE userid = {other}")
    seen, full = pew(p)
    ways = {
        "a bounty": (f"INSERT INTO v3_bounties (target, placer, amount, anonymous, placed, status, ends) VALUES ({other}, {third}, 500, 0, UNIX_TIMESTAMP(), 'open', 2000000000)", f"DELETE FROM v3_bounties WHERE target = {other}"),
        "lying low": (f"INSERT INTO v4_heat (userid, low_until, file) VALUES ({other}, 2000000000, '') ON DUPLICATE KEY UPDATE low_until = 2000000000", f"UPDATE v4_heat SET low_until = 0 WHERE userid = {other}"),
        "on a train": (f"REPLACE INTO v3_travel (userid, dest, left_at, arrives, origin) VALUES ({other}, 3, 1, 2000000000, 1)", f"DELETE FROM v3_travel WHERE userid = {other}"),
    }
    told = {}
    for way, (on, off) in ways.items():
        sql(on)
        told[way] = pew(p)
        sql(off)
    check(seen and not any(t[0] for t in told.values()) and pew(p)[0], "nobody in the pews is named who has a bounty, lies low or is on a train", {k: v[0] for k, v in told.items()})
    check(all(t[1] != full for t in told.values()) and pew(p)[1] == full, "nor does their candle give them away")
    q.get(P, {"do": "keep", "verf": token(q.get(P)[2])})
    check(num("SELECT keeper FROM v4_chapels WHERE id = 1") == me, "or gets them")
    p.get(P, {"do": "hand", "verf": token(p.get(P)[2])})
    check(num("SELECT keeper FROM v4_chapels WHERE id = 1") == 0, "until they are hung up again")
    sql("UPDATE v4_chapels SET goes = 'purse' WHERE id = 1")
    check("the preacher says" in page_of(p.get(P + "?c=1")[2]), "where the preacher keeps the plate, the page has the preacher's word for it")

    print("\n# as much as there can be")
    kinds = [k for k in re.findall(r"^    '([a-z]+)' => \[", open(os.path.join(ROOT, "engine/faith/creeds.php"), encoding="latin-1").read(), re.M)]
    for i in range(4, 10):
        sql(f"INSERT INTO v4_faiths (id, name, creed, line, colour, parent, souls, was, began) VALUES ({i}, 'The Second Tenants of Number {i}', '{kinds[i % len(kinds)]}', 'Somebody is up there, and has not paid either.', '#7a9e5b', 1, {i * 7}, 3, 1)")
    cid = 10
    for city in (int(r[0]) for r in sql("SELECT cityid FROM cities ORDER BY cityid")):
        for f in range(4, 8):
            chapel(cid, f, city)
            cid += 1
    sql("UPDATE v4_chapels SET foe = IF(id % 2 = 0, id + 1, id - 1), foe_at = 5, foe_why = 'chairs', score = 3 WHERE id >= 10")
    sql("INSERT INTO v4_faith_log (at, kind, weight, city, faith, chapel, line) SELECT UNIX_TIMESTAMP() - userid, 'open', 2, 1, 1, 1, CONCAT('Number ', userid, ' has said something about the benches again, at some length, and the benches have not answered. It is written down in case anybody asks about it later.') FROM v4_residents LIMIT 40")
    sql("INSERT INTO v4_prayers (userid, faith, chapel, city, kind, line, at, ends) SELECT userid, 1, 1, 1, 'thanks', 'Let it stop raining on my side of the road.', 1, UNIX_TIMESTAMP() + 90000 FROM v4_residents LIMIT 30")
    full = {a: p.get(P + a) for a in ("", "?c=1", "?c=11", "?f=1", "?f=5")}
    check(not whole(full), "nine faiths and four chapels to a city are still 24 queries and 24000 bytes at most", {a: (queries(b), len(gzip.compress(b.encode('latin-1', 'replace'), 6))) for a, (_, _, b) in full.items()})
    print("      " + ", ".join(f"{a or 'front'} {queries(b)} queries {len(gzip.compress(b.encode('latin-1', 'replace'), 6))} bytes" for a, (_, _, b) in full.items()))
    check(page_of(full["?c=1"][2]).count("on my side of the road") == 5 - page_of(full["?c=1"][2]).count("kettle number"), "five prayers at most are overheard")

    print("\n# on a life")
    who, faith = sql("SELECT b.userid, f.name FROM v4_believers AS b INNER JOIN v4_faiths AS f ON f.id = b.faith INNER JOIN v4_residents AS r ON r.userid = b.userid WHERE r.state = 1 LIMIT 1")[0]
    p.get(f"/viewuser.php?u={who}")                                  # the first look at anybody writes down that it was one
    life = {who: p.get(f"/viewuser.php?u={who}")}
    check(life[who][0] == 200 and "Holds with" in life[who][2] and faith in life[who][2] and "Warning" not in life[who][2], "a resident's page says what they hold with")
    n = queries(life[who][2])
    sql(f"DELETE FROM v4_believers WHERE userid = {who}")
    bare = p.get(f"/viewuser.php?u={who}")
    check("Holds with" not in bare[2] and bare[0] == 200 and queries(bare[2]) == n, "somebody nobody has asked says nothing, and it costs no query either way", (n, queries(bare[2])))
    check("Holds with" not in p.get(f"/viewuser.php?u={other}")[2], "and a player's page does not say")
    check("faith.php" in p.get("/residents.php")[2] and "faith.php" in p.get("/explore.php")[2], "there is a way in from the residents' page and from the city")
    check("Faiths and chapels" in p.get("/helptutorial.php?t=faith")[2], "and a page in the guide")

    print("\n# when it is over")
    sql("UPDATE v4_chapels SET ended = UNIX_TIMESTAMP() WHERE id = 1")
    gone = {a: p.get(P + a) for a in ("", "?c=1", "?c=2")}
    check(not whole(gone) and "has closed" in gone["?c=1"][2] and "value='candle'" not in page_of(gone[""][2]), "a closed chapel breaks nobody's page", whole(gone))
    p.get(P, {"do": "candle", "verf": token(p.get(P)[2])})
    p.get(P, {"do": "join", "c": 1, "verf": token(p.get(P)[2])})
    sql("UPDATE v4_faiths SET ended = UNIX_TIMESTAMP() WHERE id = 1")
    gone = {a: p.get(P + a) for a in ("", "?f=1", "?c=1", "?c=4", f"?f=5")}
    check(not whole(gone) and "is over" in gone["?f=1"][2], "nor does a faith that is over", whole(gone))
    p.get(P, {"do": "leave", "verf": token(p.get(P)[2])})
    check(num(f"SELECT COUNT(*) FROM v4_faith_players WHERE userid = {me} AND chapel > 0") == 0, "and the player may go")
    sql(f"UPDATE users SET jail = 9 WHERE userid = {third}")
    jailed = x.get(P)
    check(not whole({"jail": jailed}) and "value='join'" not in jailed[2], "from a cell it can be read, and no seat taken")
    sql(f"UPDATE users SET jail = 0 WHERE userid = {third}")

    print("\n# and nobody pays for it")
    check(one(MONEY) == was, "no player has lost or gained a thing")
    seen = "".join(page_of(b) for _, _, b in [*full.values(), *gone.values()])
    check(not re.search(r"administrator|\bstaff\b", seen, re.I), "and nothing on any of the pages says that somebody is behind it")

print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
