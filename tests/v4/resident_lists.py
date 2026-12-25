#!/usr/bin/env python3
"""LMCodes: residents in the lists, with a thousand of them: who is up, the hospital and the jail, the counts, the lodging house, search and
targets (engine/mods/ResidentLists.php).  python3 tests/v4/resident_lists.py  (needs a fresh game from tools/dev/setup.php)"""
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

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def ids(part):
    return list(dict.fromkeys(re.findall(r"viewuser\.php\?u=(\d+)", part)))


def lede(body):
    return re.sub(r"<[^>]+>", "", re.search(r"<p class='lede'>(.*?)</p>", body, re.S).group(1))


print("Sums")
got = json.loads(php("""echo json_encode(['near' => array_map('resident_near_levels', [1, 5, 9, 10, 50, 100, 400]),
    'say' => [locked_say(['players' => 3, 'residents' => 0, 'tent' => 0], 'in'), locked_say(['players' => 2, 'residents' => 9, 'tent' => 0], 'in'), locked_say(['players' => 0, 'residents' => 1, 'tent' => 0], 'in'), locked_say(['players' => 1, 'residents' => 2000, 'tent' => 1], 'in'), locked_say(['players' => 0, 'residents' => 7, 'tent' => 3], 'in')],
    'old' => resident_doing(['starts' => (int)date('G'), 'doing' => 'train', 'trade' => 'cook', 'did_at' => time() - 3 * 3600]), 'new' => resident_doing(['starts' => (int)date('G'), 'doing' => 'train', 'trade' => 'cook', 'did_at' => time() - 60]),
    'bed' => resident_doing(['starts' => ((int)date('G') + 2) % 24, 'doing' => 'train', 'trade' => 'cook', 'did_at' => time() - 60])]);"""))
check(got["near"][:3] == [[1, 3], [1, 7], [1, 11]], "under level 10 nobody more than two levels up is suggested", got["near"])
check(got["near"][3:] == [[8, 12], [40, 60], [80, 120], [20, 480]], "after that it is a fifth either way, and nobody is too high to find anybody", got["near"])
check(got["say"] == ["", "2 players and 9 residents in.", "No players, but 1 resident in.", "1 player, 2,000 residents and 1 fighter from the tent in.", "No players, but 7 residents and 3 fighters from the tent in."], "players and residents are two numbers", got["say"])
check(got["old"] == "Up and about" and got["new"] == "At the gym" and got["bed"] == "Asleep, or near enough", "what they did three hours ago is not told as if it were now", got)

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    print("With none")
    check("residents" not in page_of(p.get("/hospital.php")[2]) and "Every bed is made" in p.get("/hospital.php")[2] and "Every cell is empty" in p.get("/jail.php")[2], "an empty ward and an empty jail say so")
    check(not any(re.search(r"\d residents?\b|played by the computer", re.sub(r"<[^>]+>", "", b)) for b in (page_of(p.get("/stats.php")[2]), page_of(p.get("/monorail.php")[2]), Session(srv.base).get("/login.php")[2])), "and nothing is said of people who are not there")
    check("No resident near your level" in p.get("/targets.php")[2], "nor is anybody offered for a fight")

    print("With a thousand")
    check(php("for ($n = 0; $n < 1000; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "1000", "a thousand residents have moved in")
    # nobody has had a turn: a game where nobody has been about for a day
    sql("UPDATE v4_residents SET did_at = UNIX_TIMESTAMP() - 86400, doing = 'train'")
    sql("UPDATE users SET level = 5, location = 1, energy = maxenergy WHERE userid = 2")
    up = int(php("echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE ' . resident_awake_sql('v4_residents'), [(int)date('G')]);"))
    b = p.get("/usersonline.php")[2]
    check(f"{up} are up, played by the computer" in b and len(re.findall("Up and about</small>", b)) == 6, "whoever is first in after a quiet night finds them up", re.findall(r"<p class=.lede.>.*?</p>", b))
    check("No other player is in just now" in b and "(resident)" not in b.split("Residents about")[0], "and they are not counted as online")

    first = ids(b.split("Residents about")[1])[0]
    city = one(f"SELECT cityname FROM users JOIN cities ON cityid = location WHERE userid = {first}")
    cell = lambda body: re.search(rf"viewuser\.php\?u={first}'.*?</a>", body.split("Residents about")[1], re.S).group(0)
    check(city in cell(b), "the page says which city one is in")
    sql(f"UPDATE v4_residents SET did_at = UNIX_TIMESTAMP() WHERE userid = {first}")
    sql(f"INSERT INTO v3_bounties (target, placer, amount, status, placed, ends) VALUES ({first}, 3, 5000, 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400)")
    check(city not in cell(p.get("/usersonline.php")[2]), "until there is a price on them: then nobody will say", cell(p.get("/usersonline.php")[2]))
    here = one(f"SELECT location FROM users WHERE userid = {first}")
    sql(f"UPDATE v4_residents SET doing = 'street' WHERE userid = {first}")
    strip = php(f"echo resident_strip('street', {here}), '|', resident_strip('street');").split("|")
    check(f"u={first}'" not in strip[0] and f"u={first}'" in strip[1], "nor does the line on the street give them away", strip)

    print("Somebody to fight")
    sql(f"UPDATE users SET level = 5, location = 1 WHERE userid = {first}")
    b = p.get("/targets.php")[2]
    near = [i for i in re.findall(r"attack\.php\?ID=(\d+)", page_of(b))]
    rows = sql(f"SELECT u.level, u.location, u.hospital + u.jail, r.state FROM users u JOIN v4_residents r USING (userid) WHERE u.userid IN ({','.join(near) or 0})")
    check(3 <= len(near) <= 6 and all(int(r[0]) <= 7 and r[1:] == ["1", "0", "1"] for r in rows) and first not in near, "targets has some in reach (six when there are six real fights to be had: res2_match), none over their head, and nobody whose whereabouts are not told", rows)
    check("the kit" in p.get(f"/attack.php?ID={near[0]}")[2] or "do' value='start'" in p.get(f"/attack.php?ID={near[0]}")[2], "and one press is a fight")
    sql("UPDATE users SET energy = maxenergy WHERE userid = 2")
    p.form(f"/attack.php?ID={near[0]}", {"do": "start"}, f"/attack.php?ID={near[0]}")
    fight = one("SELECT MAX(id) FROM v4_fights WHERE attacker = 2")
    sql("UPDATE userstats SET strength = 900000, agility = 900000, guard = 900000 WHERE userid = 2")
    for _ in range(40):
        body = p.form(f"/attack.php?ID={near[0]}", {"do": "turn", "move": "strike", "fight": fight, "turn": one(f"SELECT turn FROM v4_fights WHERE id = {fight}")}, f"/attack.php?ID={near[0]}")[0][2]
        if one(f"SELECT state FROM v4_fights WHERE id = {fight}") != "on":
            break
    film = body.split("class='rounds'")[-1].split("</section>")[0]
    check("(resident)" in body.split("class='rounds'")[0] and "<li>" in film and "(resident)" not in film and ">resident<" not in film, "their name has its mark in the ring, and not in every line of the fight", film[:400])
    body = p.form(f"/attack.php?ID={near[0]}", {"do": "finish", "how": "leave", "fight": fight}, f"/attack.php?ID={near[0]}")[0][2]
    check(f"viewuser.php?u={near[0]}'>Their profile" in body and "'>Battle Tent" not in body, "and the way on from it is to them, not to the tent", re.findall(r"class='onward'.{0,300}", body))
    sql("UPDATE users SET energy = maxenergy, hospital = 0 WHERE userid = 2")
    sql("UPDATE users SET level = 100 WHERE userid = 2")
    b = p.get("/targets.php")[2]
    check(all(int(r[0]) >= 80 for r in sql(f"SELECT level FROM users WHERE userid IN ({','.join(re.findall(r'attack[.]php[?]ID=([0-9]+)', page_of(b))) or 0})")), "near level 100 they are near level 100")
    sql("UPDATE users SET level = 5 WHERE userid = 2")
    check("targets.php" in page_of(p.get("/battletent.php")[2]), "the tent says where else to look")
    link = html.unescape(re.search(r"<a href='([^']+)'><svg[^\n]{0,400}?</svg>Residents near your level</a>", p.get("/search.php")[2].replace("<li>", "\n")).group(1))
    b = p.get("/" + link)[2]
    found = ids(b.split("seek-found")[1])
    lv = [int(one(f"SELECT level FROM users WHERE userid = {i}")) for i in found[:25]]
    check(len(lv) == 25 and max(lv) <= 7 and [abs(x - 5) for x in lv] == sorted(abs(x - 5) for x in lv) and "nearest your level first" in b, "search has them in one tap, nearest first, and says so", (link, lv))
    check(one(f"SELECT COUNT(*) FROM users WHERE userid IN ({','.join(found)}) AND username NOT LIKE '%(resident)'") == "0", "and only residents, not the tent's fighters")
    check("They are not seen" in p.get("/search.php?folk=residents&seen=now")[2], "asked when a resident was seen, it says that nobody keeps count")
    check("last seen first" in p.get("/search.php?name=")[2] and "(resident)" not in p.get("/search.php?name=")[2], "a search for players is as it was")

    print("Lists on a phone")
    css = {k: open(os.path.join(ROOT, "css", "page", k + ".css"), encoding="latin-1").read() for k in ("residents", "userlist", "jail", "attack")}
    check("people.css" in css["residents"] and "class='people" in p.get("/residents.php")[2], "the list on the residents' page has the sheet that lays it out")
    check(re.search(r"[.]people [.]pp-right[{][^}]*max-width:46%", css["userlist"]), "what stands beside a name cannot take the whole row from it")
    check(re.search(r"[.]cells [.]who b[{][^}]*white-space:normal", css["jail"]) and re.search(r"[.]pl-name[{][^}]*overflow-wrap:anywhere", css["attack"]), "a long name in a cell or in the ring goes onto a second line, and is not cut off before its mark")
    b = page_of(p.get("/search.php?folk=residents")[2])
    check(len(ids(b)) > 20 and ">Resident</span>" not in b, "a name with the mark on it is not called a resident twice", re.findall(r"<span class='st[^<]*", b)[:3])

    print("Hospital and jail")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.jail = 300, u.jail_reason = 'x' WHERE u.userid % 5 = 0")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.hospital = 300, u.hospreason = 'x' WHERE u.userid % 5 = 1")
    sql("UPDATE users SET jail = 3, jail_reason = 'x' WHERE userid = 3")
    sql("UPDATE users SET hospital = 3, hospreason = 'x' WHERE userid = 4")
    sql("UPDATE users SET location = 1 WHERE userid IN (3, 4)")
    sql("UPDATE users SET money = 1000000 WHERE userid = 2")      # enough to bail out anybody
    for page, who, where, most in (("/jail.php", "3", "behind bars", 12), ("/hospital.php", "4", "in the beds", 8)):
        b = page_of(p.get(page)[2])
        n = one("SELECT COUNT(*) FROM users u JOIN v4_residents r USING (userid) WHERE u.%s > 0" % page[1:-4])
        got = ids(b.split("class='lede'")[1])
        check(f"1 player and {n} residents {where}." in lede(b) and got[0] == who and b.index(f"u={who}'") < b.index("<h4>Residents</h4>") and len(got) == most + 1, f"{page}: a player with three minutes to go stands before {n} residents with three hundred", (lede(b), len(got)))
        check(b.count("<ul class='ward'>" if "hosp" in page else "<ul class='cells'>") == 2 and f"And {int(n) - most} more residents" in b, "in lists of their own, and not a wall of them")
        check("bed" in where or "Bail costs $" in lede(b) and "A bust costs" in lede(b), "with residents inside too, it says what bail and a bust cost" if "jail" in page else "and nobody is sold bail in a hospital", lede(b))
    sql("UPDATE users SET hospital = 4 WHERE userid = 2")
    b = page_of(p.get("/hospital.php")[2])
    check("Who else is in" in b and b.index("Who else is in") < b.index("<h4>Residents</h4>"), "from a bed of your own too")
    sql("UPDATE users SET hospital = 0 WHERE userid IN (2, 4)")
    check("No players, but" in lede(p.get("/hospital.php")[2]), "with no player in, it says so")
    clerk = php("""$e = ['id' => 'test', 'key' => 'midwinter', 'name' => 'x']; $GLOBALS['userid'] = 2; $_SESSION = []; $ir = $db->row('SELECT * FROM users WHERE userid = 2');
        echo year_board_clerk($e, $ir, time(), false, false);""")
    check(ids(clerk)[:1] == ["3"] and len(ids(clerk)) == 5, "the Midwinter clerk has the player at the top of the pile", clerk[:300])
    sql("UPDATE users SET jail = 0, hospital = 0")

    print("Two numbers")
    folk = one("SELECT COUNT(*) FROM users u JOIN v4_residents r USING (userid) WHERE r.state = 1 AND u.location = 1")
    players = one("SELECT COUNT(*) FROM users WHERE user_level > 0 AND location = 1")
    text = re.sub(r"<[^>]+>", "", p.get("/explore.php")[2])
    check(f"{players} players and {folk} residents are in " in text and "1 player about right now" in text, "the city page")
    check(f"{players} players and {folk} residents there." in p.get("/monorail.php")[2], "every stop on the line")
    door = re.search(r"class='fd-strip'>.*?</div>", Session(srv.base).get("/login.php")[2], re.S).group(0)
    check("<b>1,000</b> residents, played by the computer" in door and "<b>4</b> players" in door and "<b>1</b> online now" in door, "the front door, with no resident online", door)
    api = json.loads(p.get("/api.php?do=game")[2])["data"]
    check((api["players"], api["residents"], api["online_now"]) == (4, 1000, 1), "the API", api)
    check("<dd>1,000</dd>" in p.get("/stats.php")[2] and "<b>4</b> players" in p.get("/stats.php")[2], "the city in numbers")
    check("All of this is players." in p.get("/stats.php")[2], "which says that its small print leaves residents out")

    print("The lodging house")
    town = one("SELECT COUNT(*) FROM v4_residents WHERE state = 1 AND home = 1")
    pages, seen = -(-int(town) // 48), []
    hall = lambda b: ids(re.search(r"<div class='rs-house'>.*?</ul>", b, re.S).group(0))
    for i in range(1, pages + 1):
        seen += hall(p.get(f"/residents.php?city=1&p={i}")[2])
    check(len(seen) == len(set(seen)) == int(town), f"its {pages} pages have everybody in them, once ({town})", len(set(seen)))
    lv = dict(sql("SELECT userid, level FROM users WHERE user_level = 0"))
    gaps = [abs(int(lv[i]) - 5) for i in seen]
    check(gaps == sorted(gaps), "nearest your own level first")
    sore = seen[-1]
    sql(f"INSERT INTO v4_resident_bonds (resident, userid, standing, note) VALUES ({sore}, 2, -5, 'beat')")
    check(hall(p.get("/residents.php?city=1")[2])[0] == sore, "but whoever holds a grudge against you is at the front")
    check(all(len(hall(p.get(f"/residents.php?city=1&p={x}")[2])) > 0 for x in ("0", "-4", "99999", "1%27", "x")), "a page that is not there is one that is")
    b = p.get("/residents.php?city=1")[2]
    check("Up and about</h4>" in b and "Up and about</h4>" not in p.get("/residents.php?city=1&p=2")[2], "who is up is on the first page")

    print("What it costs")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.jail = 300, u.jail_reason = 'x' WHERE u.userid % 5 = 0")
    sql("UPDATE users u JOIN v4_residents r USING (userid) SET u.hospital = 300, u.hospreason = 'x' WHERE u.userid % 5 = 1")
    for page in ("explore.php", "explore.php?d=market", "targets.php", "battletent.php", "hospital.php", "jail.php", "usersonline.php", "userlist.php?by=laston", "userlist.php?who=all&by=level", "residents.php", "residents.php?p=2", "search.php", "search.php?folk=residents", link, "monorail.php", "stats.php"):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "and nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
