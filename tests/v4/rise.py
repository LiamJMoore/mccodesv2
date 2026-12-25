#!/usr/bin/env python3
"""Skills, the story and the ready-made city, end to end.

    python3 tests/v4/rise.py

Needs a fresh game from tools/dev/setup.php. The city is tested in a copy of the game with a database of its own
(the name in config.php with _world added, which is WIPED): once through setup.php --world, once through the staff page
and once through the installer.
"""
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import threading

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18920))
BAD = r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught \w+|QUERY ERROR|mysqli_sql_exception"
failed = 0
size = {}          # what the city holds, asked of the game itself, so new data needs no change here


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def purse():
    return tuple(int(float(x)) for x in sql("SELECT money, crystals, exp FROM users WHERE userid = 2")[0])


def token(page, action):
    m = re.search(rf"<form[^>]*action='{re.escape(action)}'.*?name=['\"]verf['\"] value=['\"]([^'\"]+)", page, re.S)
    return m.group(1) if m else ""


def together(base, n, user, password, path, post):
    """the same form, sent by n logins of one player at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(base)
        s.login(user, password)
        ready.append((s, token(s.get(path)[2], path.lstrip("/"))))
    check(all(t for _, t in ready), f"{path} offers its form to all {n} logins")
    gate, out = threading.Barrier(n), []

    def go(s, t):
        gate.wait()
        out.append(s.get(path, dict(post, verf=t))[2])
    threads = [threading.Thread(target=go, args=x) for x in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def skills(srv, s):
    sql("DELETE FROM v4_skills WHERE userid = 2; DELETE FROM v4_skill_resets WHERE userid = 2; UPDATE users SET level = 3, exp = 0, crystals = 100, jail = 0, hospital = 0 WHERE userid = 2")
    ranks = lambda: dict((k, int(v)) for k, v in sql("SELECT skill, ranks FROM v4_skills WHERE userid = 2"))
    learn = lambda key: s.form("/skills.php", {"do": "learn", "s": key})[0][2]
    page = s.get("/skills.php")[2]
    check(re.search(r"3</b>\s*points", page) or "points to spend" in page, "an existing player of level 3 has points to spend")
    learn("fingers")
    check(ranks() == {"fingers": 1}, "a point buys a rank", ranks())
    check(php("echo bonus_percent(2, 'crime_success');") == "1", "the rank counts wherever the game asks for that bonus", php("echo bonus_percent(2, 'crime_success');"))
    learn("eye")
    check(ranks() == {"fingers": 1}, "a skill whose way in is not learned is refused", ranks())
    learn("nonsense")
    learn("fingers' OR 1=1")
    check(ranks() == {"fingers": 1}, "a made-up skill is refused", ranks())
    s.get("/skills.php", {"do": "learn", "s": "fingers"})
    check(ranks() == {"fingers": 1}, "learning without a token changes nothing", ranks())
    together(srv.base, 5, "player1", "playerpass1", "/skills.php", {"do": "learn", "s": "fingers"})
    check(ranks() == {"fingers": 3}, "with two points left, five requests at once buy two ranks", ranks())
    learn("shoes")
    check(ranks() == {"fingers": 3}, "with no points left nothing more is learned", ranks())
    sql("UPDATE users SET level = 9 WHERE userid = 2")
    sql("DELETE FROM v4_skills WHERE userid = 2; INSERT INTO v4_skills VALUES (2, 'fingers', 3)")
    s.form("/skills.php", {"do": "learn", "s": "fingers"})
    check(ranks() == {"fingers": 3}, "a skill at its last rank goes no further", ranks())
    s.form("/skills.php", {"do": "reset", "price": "0"})
    check(ranks() == {} and purse()[1] == 100, "the first reset is free and gives every point back", (ranks(), purse()))
    learn("road")
    s.form("/skills.php", {"do": "reset", "price": "0"})
    check(ranks() == {"road": 1}, "sending the old price does not make the second reset free", ranks())
    together(srv.base, 4, "player1", "playerpass1", "/skills.php", {"do": "reset", "price": "10"})
    check(ranks() == {} and purse()[1] == 90, "the second costs 10 crystals, once, however many ask together", (ranks(), purse()))
    learn("road")
    sql("UPDATE v4_skill_resets SET resets = 40 WHERE userid = 2; UPDATE users SET crystals = 49 WHERE userid = 2")
    s.get("/skills.php")
    check(php("echo skill_reset_price(40);") == "50", "the price of a reset stops at 50 crystals")
    sql("UPDATE users SET crystals = 50 WHERE userid = 2")
    page = s.get("/skills.php")[2]
    sql("UPDATE users SET crystals = 49 WHERE userid = 2")
    s.get("/skills.php", {"do": "reset", "price": "50", "verf": token(page, "skills.php")})
    check(ranks() == {"road": 1} and purse()[1] == 49, "a reset the player cannot pay for is refused", (ranks(), purse()))
    said = php("$b = []; foreach (MCC_SKILLS as $k => $s) { foreach ($s['gives'] as $w => $n) { $b[$s['line']][$w] = ($b[$s['line']][$w] ?? 0) + $n * $s['ranks']; } foreach ($s['needs'] as $n => $r) { if (!isset(MCC_SKILLS[$n]) || MCC_SKILLS[$n]['ranks'] < $r) echo \"bad need $k \"; } }"
               " foreach ($b as $l => $g) foreach ($g as $w => $n) if ($n >= MCC_BONUS_KINDS[$w]) echo \"$l $w \"; echo 'done';")
    check(said == "done", "every way in can be learned, and no full line reaches a cap", said)


def story(srv, s):
    def at(chapter, **counters):
        base = {"location": 1}
        sql(f"REPLACE INTO v4_story (userid, chapter, began, base, choices, finished) VALUES (2, {chapter}, 1, '{str(base).replace(chr(39), chr(34))}', '{{}}', 0)")
        sql("DELETE FROM v3_progress WHERE userid = 2")
        for k, v in counters.items():
            sql(f"INSERT INTO v3_progress VALUES (2, '{k}', {v})")
    where = lambda: int(one("SELECT chapter FROM v4_story WHERE userid = 2"))
    finish = lambda n, pick=None: s.form("/story.php", dict({"chapter": n}, **({"pick": pick} if pick else {})))[0][2]
    # somebody who has played for years starts at nothing
    sql("DELETE FROM v4_story WHERE userid = 2; DELETE FROM v3_progress WHERE userid = 2; INSERT INTO v3_progress VALUES (2, 'crimes', 500); UPDATE users SET level = 1, exp = 0, location = 1, bankmoney = -1, gang = 0, equip_primary = 0, equip_secondary = 0 WHERE userid = 2")
    page = s.get("/story.php")[2]
    check("The Last Train In" in page and "0 of 3" in page, "the story opens at chapter one, and old crimes do not count")
    before = purse()
    page_token = s.get("/skills.php")[2]
    s.get("/story.php", {"chapter": 1, "verf": token(page_token, "skills.php")})
    s.get("/story.php", {"chapter": 1})
    check(where() == 1 and purse() == before, "without the story's own token nothing happens")
    sql("REPLACE INTO v3_progress VALUES (2, 'crimes', 503)")
    page = s.get("/story.php")[2]
    check("Take the room key" in page, "three crimes later the chapter can be finished")
    together(srv.base, 5, "player1", "playerpass1", "/story.php", {"chapter": 1})
    after = purse()
    check(where() == 2 and after[0] - before[0] == 300 + 500 and after[1] - before[1] == 1 and after[2] - before[2] == 8, "five requests at once finish it once and pay it once", (where(), before, after))
    check(one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'story'") == "1", "a finished chapter counts towards progress")
    finish(2)
    s.get("/story.php", {"chapter": 2, "verf": "x"})
    check(where() == 2, "a chapter whose work is not done cannot be finished")
    # a choice is needed, and is remembered
    at(3)
    sql("UPDATE users SET equip_primary = 2 WHERE userid = 2")
    page = s.get("/story.php")[2]
    check("Say nobody was here" in page and "Tell Mags everything" in page, "chapter three ends in a choice")
    finish(3)
    finish(3, "neither")
    check(where() == 3, "it cannot be finished without choosing, or with a choice that is not there")
    before = purse()
    finish(3, "told")
    page = s.get("/story.php")[2]
    check(where() == 4 and purse()[0] - before[0] == 1000 and "wrong lodger" in page and "asleep on your floor" not in page, "the choice changes the reward and the next scene", (where(), purse()))
    # the story in a game that has no courses and nobody to fight
    at(7)
    sql("UPDATE users SET laston = 0 WHERE userid <> 2")
    page = s.get("/story.php")[2]
    check("Start a course" not in page and "Train 15 times" in page, "with no courses written, training stands in")
    at(4)
    page = s.get("/story.php")[2]
    check("Win a fight" not in page and "Train 25 times" in page, "with nobody to fight, training stands in")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = 3")
    check("Win a fight" in s.get("/story.php")[2], "when somebody turns up, the fight is asked for")
    # every chapter in order, doing what each asks
    sql("UPDATE users SET level = 6, bankmoney = 0, gang = 1, location = 2 WHERE userid = 2")
    at(1)
    picks = {3: "kept", 5: "refused", 10: "burn"}
    for n in range(1, 11):
        for k in ("crimes", "gym", "fights_won", "heists"):
            sql(f"INSERT INTO v3_progress VALUES (2, '{k}', 30) ON DUPLICATE KEY UPDATE amount = amount + 30")
        if n == 8:
            sql("UPDATE users SET location = 1 WHERE userid = 2")
        page = s.get("/story.php")[2]
        if re.search(BAD, page):
            check(False, f"chapter {n} shows without an error", re.search(BAD, page).group(0))
        finish(n, picks.get(n))
        if n < 10 and where() != n + 1:
            check(False, f"chapter {n} can be finished", page[page.find("st-slip"):][:900])
            break
    page = s.get("/story.php")[2]
    check(int(one("SELECT finished FROM v4_story WHERE userid = 2")) > 0 and "You burned the books" in page and "feed them to the grate" in page, "all ten chapters can be finished, and the ending is the one chosen")
    before = purse()
    s.get("/story.php", {"chapter": 10, "pick": "keep", "verf": "x"})
    finish(10, "keep")
    check(purse() == before, "a finished story pays nothing more")
    check(php("$ir = $db->row('SELECT u.* FROM users u WHERE userid = 2'); echo '[' . story_home($ir) . ']';") == "[]", "the dashboard card is gone when the story is over")
    home = php("$ir = $db->row('SELECT u.* FROM users u WHERE userid = 3'); echo story_home($ir);")
    check("The Last Train In" in home and "href='story.php'" in home, "and is there for a player who has just begun", home)


WORLD_CHECKS = r"""
foreach ($db->all('SELECT * FROM crimes') as $c) {
    $level = max(1, (int)ceil(($c['crimeBRAVE'] - 3) / 2));
    $now = formula_value($c['crimePERCFORM'], ['LEVEL' => $level, 'CRIMEXP' => 0, 'EXP' => 0, 'WILL' => 60, 'IQ' => 10]);
    if ($now < 50 || $now > 85) echo "{$c['crimeNAME']} starts at {$now}; ";
    foreach (['crimeNAME'] as $f) if (!preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i", $c[$f])) echo "{$c[$f]} is not a name staff could save; ";
    if (!str_contains($c['crimeSTEXT'], '{money}')) echo "{$c['crimeNAME']} never says what it paid; ";
}
$none = fn ($what, $sql) => ($n = (int)$db->value($sql)) > 0 ? print("$n $what; ") : 0;
$none('crimes give an item that is not there', 'SELECT COUNT(*) FROM crimes LEFT JOIN items ON itmid = crimeSUCCESSITEM WHERE crimeSUCCESSITEM > 0 AND itmid IS NULL');
$none('shop lines lead nowhere', 'SELECT COUNT(*) FROM shopitems LEFT JOIN items ON itmid = sitemITEMID LEFT JOIN shops ON shopID = sitemSHOP WHERE itmid IS NULL OR shopID IS NULL OR itmbuyable = 0');
$none('items sell for more than they cost', 'SELECT COUNT(*) FROM items WHERE itmbuyable = 1 AND itmsellprice >= itmbuyprice');
$none('buyable items are in no shop', 'SELECT COUNT(*) FROM items WHERE itmbuyable = 1 AND itmid NOT IN (SELECT sitemITEMID FROM shopitems)');
$none('recipes make money from shop goods', 'SELECT COUNT(*) FROM (SELECT r.id FROM v3_recipes r JOIN items made ON made.itmid = r.result_item JOIN v3_recipe_parts p ON p.recipe = r.id JOIN items part ON part.itmid = p.item GROUP BY r.id, r.cost, r.result_qty, made.itmsellprice HAVING made.itmsellprice * r.result_qty >= r.cost + SUM(part.itmbuyprice * p.qty)) t');
$none('jobs have no first rank', 'SELECT COUNT(*) FROM jobs LEFT JOIN jobranks ON jrID = jFIRST AND jrJOB = jID WHERE jrID IS NULL');
$none('bots are unarmed or have no figures', 'SELECT COUNT(*) FROM challengebots LEFT JOIN users u ON u.userid = cb_npcid LEFT JOIN userstats s ON s.userid = cb_npcid LEFT JOIN items ON itmid = equip_primary WHERE s.userid IS NULL OR itmid IS NULL OR weapon = 0 OR user_level <> 0');
foreach ($db->all('SELECT * FROM items') as $i) for ($n = 1; $n <= 3; $n++) if ($i["effect{$n}_on"] && !is_array(@unserialize($i["effect$n"]))) echo "{$i['itmname']} has a broken effect; ";
echo 'done';
"""


def world():
    c = gamelib.config()
    db = c["database"] + "_world"
    sql(f"CREATE DATABASE IF NOT EXISTS `{db}`")
    with tempfile.TemporaryDirectory(prefix="mcc-world-") as base:
        copy = os.path.join(base, "game")
        shutil.copytree(HERE, copy, ignore=shutil.ignore_patterns(".git", "config.php", "__pycache__", ".smoke-server.log"))
        gamelib.ROOT = copy
        try:
            r = subprocess.run(["php", "tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={db}", "--force", "--world"], cwd=copy, capture_output=True, text=True)
            check(r.returncode == 0 and " crimes, " in r.stdout, "setup.php --world installs the ready-made city", r.stdout + r.stderr)
            if r.returncode:
                return
            with Server(PORT + 400) as srv:
                size.update((k, int(v)) for k, v in (x.split("=") for x in php("require 'engine/world/World.php'; foreach (world_size() as $k => $n) echo strtr($k, ' ', '_'), '=', $n, ' ';").split()))
                check(size["cities"] >= 6 and int(one("SELECT COUNT(*) FROM crimes")) == size["crimes"] and int(one("SELECT COUNT(*) FROM items")) == size["items"], "all that is in the data is in the game", size)
                world_live(srv)
                world_staff(srv, c, db)
                world_installer(srv, c, db)
                world_topup(srv, c, db)
        finally:
            gamelib.ROOT = HERE
    sql(f"DROP DATABASE `{db}`")


def world_live(srv):
    said = php(WORLD_CHECKS)
    check(said == "done", "everything in it refers to something real, and nothing in it makes free money", said)
    check(int(one("SELECT COUNT(*) FROM crimes WHERE crimeBRAVE <= 5")) >= 6 and int(one("SELECT COUNT(*) FROM shops WHERE shopLOCATION = 1")) >= 3, "a new player has crimes and shops within reach")
    sql("UPDATE users SET money = 100, crystals = 0 WHERE userid = 2")
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "a player logs in to it")
    broken = []
    for path in ("index.php", "explore.php", "criminal.php", "gym.php", "shops.php", "monorail.php", "estate.php", "job.php", "education.php", "battletent.php", "inventory.php", "craft.php", "bank.php", "forums.php", "newspaper.php", "gangcentral.php",
                 "missions.php", "skills.php", "story.php", "hospital.php", "jail.php") + tuple(f"shops.php?shop={x[0]}" for x in sql("SELECT shopID FROM shops WHERE shopLOCATION = 1")):
        code, head, body = s.get("/" + path)
        if code != 200 or re.search(BAD, body) or path == "monorail.php" and "Saltgate" not in body:
            broken.append((path, code, head.get("Location"), (re.search(BAD, body) or [""])[0]))
    check(not broken, "its main pages and first shops open without an error", broken)
    check("Win a fight" in php("$ir = $db->row('SELECT u.* FROM users u WHERE userid = 2'); story_row($ir); $db->exec('UPDATE v4_story SET chapter = 4 WHERE userid = 2'); $db->exec('UPDATE users SET laston = 0'); echo story_home($ir);"), "its story asks for a fight from level 1, because Dusty Pete is there")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    page = a.get("/staff_world.php")[2]
    before = one("SELECT COUNT(*) FROM items")
    a.get("/staff_world.php", {"do": "topup", "kinds[]": "items", "verf": "x"})
    a.get("/staff_world.php", {"do": "build", "verf": token(a.get("/staff_world.php")[2], "staff_world.php")})
    check("Add what is ticked" not in page and "has all of it" in page and "Build the city" not in page and one("SELECT COUNT(*) FROM items") == before, "a game with content is refused and left alone")
    check(php("require 'engine/world/World.php'; echo json_encode(world_install());") == '"This game already has crimes."' and one("SELECT COUNT(*) FROM items") == before, "even when the page is gone round")


def empty(c, db):
    """wipe the test database, so the installer finds what a new customer gives it"""
    was = gamelib.ROOT
    gamelib.ROOT = HERE
    sql(f"DROP DATABASE `{db}`; CREATE DATABASE `{db}`")
    gamelib.ROOT = was
    for f in ("installer.php", "installer_head.php", "installer_foot.php"):
        shutil.copy(os.path.join(HERE, f), was)
    os.remove(os.path.join(was, "config.php"))         # with one there, the installer refuses: there is a game already


def install(srv, c, db, world_too):
    form = Session(srv.base).get("/installer.php?code=config")[2]
    check("Start with a ready-made city" in form and re.search(r"name='world'[^>]*checked", form), "the installer offers the city, already ticked")
    post = {"hostname": c["hostname"], "username": c["username"], "password": c["password"], "database": db, "driver": "mysqli", "game_name": "Test", "game_owner": "Owner", "game_description": "x", "paypal": "a@example.test", "a_username": "admin", "a_password": "adminpass1",
            "a_cpassword": "adminpass1", "a_email": "a@example.test", "gender": "Male", **({"world": "1"} if world_too else {})}
    return Session(srv.base).get("/installer.php?code=install", post, gamelib.INSTALL)[2]


def world_staff(srv, c, db):
    empty(c, db)
    body = install(srv, c, db, False)
    check("Installation Complete" in body and one("SELECT COUNT(*) FROM crimes") == "0", "with the box unticked the installer makes an empty game", re.sub(r"<[^>]+>", " ", body)[-300:])
    p = Session(srv.base)
    code, _, body = p.get("/staff_world.php")
    check(code in (301, 302), "somebody who is not logged in cannot open the staff page", (code, re.sub(r"<[^>]+>", " ", body)[-900:]))
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    page = a.get("/staff_world.php")[2]
    check("Build the city" in page, "an administrator of an empty game is offered it")
    a.get("/staff_world.php", {"do": "build", "verf": "wrong"})
    check(one("SELECT COUNT(*) FROM crimes") == "0", "without the right token nothing is built")
    out = together(srv.base, 3, "admin", "adminpass1", "/staff_world.php", {"do": "build"})
    check(sum("The city is open" in x for x in out) == 1 and int(one("SELECT COUNT(*) FROM crimes")) == size["crimes"] and int(one("SELECT COUNT(*) FROM challengebots")) == size["challenge_bots"], "three requests at once build one city", one("SELECT COUNT(*) FROM crimes"))
    sql("DELETE FROM users_roles WHERE userid = 1")
    code, _, body = a.get("/staff_world.php")
    check("Build the city" not in body and "Cinderford" not in body, "a player cannot open the staff page", (code, re.sub(r"<[^>]+>", " ", body)[-900:]))


def world_installer(srv, c, db):
    empty(c, db)
    body = install(srv, c, db, True)
    check("Installation Complete" in body and "Not built" not in body and int(one("SELECT COUNT(*) FROM crimes")) == size["crimes"], "with the box ticked the installer makes a game that is ready to play", (one("SELECT COUNT(*) FROM crimes"), re.findall(r"Building.{0,600}", body, re.S)))
    check(one("SELECT cityname FROM cities WHERE cityid = 1") == "Harrow Cross" and one("SELECT userid FROM users WHERE username = 'admin'") == "1", "the first city has its name, and the owner is still player 1")
    s = Session(srv.base)
    s.login("admin", "adminpass1")
    code, _, page = s.get("/criminal.php")
    check(code == 200 and "Check the telephone boxes" in page and not re.search(BAD, page), "and the owner can walk straight out and commit a crime", code)


def everything():
    """every row of every table a top-up may write to"""
    out = {t: set(map(tuple, sql(f"SELECT * FROM {t}"))) for t in ("cities", "houses", "itemtypes", "items", "shops", "shopitems", "crimegroups", "crimes", "jobs", "jobranks", "courses", "orgcrimes", "v3_recipes", "v3_recipe_parts", "users", "userstats", "challengebots", "settings", "inventory")}
    # the administrator is the one logging in and loading pages, which moves when and where they were last seen; the rest of their row must stand still
    mine = ", ".join(f"`{x[0]}`" for x in sql("SHOW COLUMNS FROM users") if x[0] not in ("laston", "lastip", "last_login", "lastip_login"))
    out["users"] = set(map(tuple, sql("SELECT * FROM users WHERE userid <> 1") + sql(f"SELECT {mine} FROM users WHERE userid = 1")))
    # the city keeps its own clocks among the settings (engine_..._due and the like), and they tick whenever a page is opened: their names must stay, their times may move
    held = lambda n: not n.startswith("engine_") or n.endswith("_key") or n.startswith("engine_schema")
    out["settings"] = {tuple(r) if held(r[0]) else r[0] for r in sql("SELECT conf_name, conf_value, data_type FROM settings") if not r[0].startswith("engine_owed|")}
    return out


def world_topup(srv, c, db):
    r = subprocess.run(["php", "tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={db}", "--force"], cwd=gamelib.ROOT, capture_output=True, text=True)
    check(r.returncode == 0, "a game with content of its own is set up", r.stderr)
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    a.get("/index.php")
    # its own Saltgate in another place, its own whisky at another price, its own house at one of the city's wills, a player with a bot's name, and a table that cannot take a change back
    sql("INSERT INTO cities VALUES (9, ' SALTGATE ', 'Ours.', 2); INSERT INTO items (itmid, itmtype, itmname, itmdesc, itmbuyprice, itmsellprice, itmbuyable, effect1, effect2, effect3) VALUES (900, 1, 'nip of whisky', 'Ours.', 10, 5, 1, '', '', ''), (901, 1, 'Good Umbrella', 'Ours.', 0, 900000, 0, '', '', '');"
        " INSERT INTO houses VALUES (90, 'Our House', 5, 450); INSERT INTO shops VALUES (90, 9, 'the chandlery', 'Ours.'); UPDATE users SET username = 'Dusty Pete', login_name = 'Dusty Pete' WHERE userid = 4; ALTER TABLE courses ENGINE=MyISAM")
    before = everything()
    send = lambda *kinds, **more: a.get("/staff_world.php", dict({"do": "topup", "verf": token(a.get("/staff_world.php")[2], "staff_world.php")}, **{f"kinds[{i}]": k for i, k in enumerate(kinds)}, **more))[2]
    kept = lambda now: [t for t in before if not before[t] <= now[t]]
    page = a.get("/staff_world.php")[2]
    check("Add what is ticked" in page and "Build the city" not in page and "Nip of Whisky" in page, "a game with content is offered a top-up, with a list of what it would add")
    send()
    send("nonsense", "users")
    a.get("/staff_world.php", {"do": "topup", "kinds[]": "cities"})
    check(everything() == before, "nothing ticked, made-up kinds and a missing token add nothing")
    send("houses")
    now = everything()
    check(not kept(now) and len(now["houses"]) > len(before["houses"]) and all(now[t] == before[t] for t in now if t != "houses") and one("SELECT COUNT(*) FROM houses WHERE hWILL = 450") == "1", "ticking houses adds houses and nothing else, and no two share a will", kept(now))
    send("shops")
    now = everything()
    check(not kept(now) and len(now["shops"]) > len(before["shops"]) and len(now["items"]) > len(before["items"]) and now["crimes"] == before["crimes"] and now["users"] == before["users"], "ticking shops brings their cities and items, and not the rest", kept(now))
    check(one("SELECT COUNT(*) FROM cities WHERE TRIM(cityname) = 'saltgate'") == "1" and int(one("SELECT COUNT(*) FROM shops WHERE shopLOCATION = 9")) > 1 and int(one("SELECT COUNT(*) FROM shopitems WHERE sitemSHOP = 90")) > 0, "a city and a shop of the same name are used as they are, and the new shops and stock point to them")
    check(int(one("SELECT COUNT(*) FROM shopitems WHERE sitemITEMID = 900")) > 0 and one("SELECT COUNT(*) FROM items WHERE itmname = 'Nip of Whisky'") == "1", "so is an item of the same name, at its own price")
    out = together(srv.base, 3, "admin", "adminpass1", "/staff_world.php", {"do": "topup", **{f"kinds[{i}]": k for i, k in enumerate(("cities", "houses", "items", "shops", "recipes", "crimes", "jobs", "courses", "gang_crimes", "bots"))}})
    now = everything()
    check(sum("Added to your game" in x for x in out) == 1 and not kept(now), "three requests at once for everything add it once, and every row the game had is byte for byte as it was", (kept(now), [re.sub(r"<[^>]+>", " ", x)[:80] for x in out]))
    twice = [t for t, n in (("cities", "cityname"), ("items", "itmname"), ("crimes", "crimeNAME"), ("jobs", "jNAME"), ("courses", "crNAME"), ("houses", "hWILL"), ("orgcrimes", "ocNAME"), ("users", "username"), ("crimegroups", "cgNAME")) if sql(f"SELECT 1 FROM {t} GROUP BY LOWER(TRIM({n})) HAVING COUNT(*) > 1 LIMIT 1")]
    check(not twice and len(now["crimes"]) == len(before["crimes"]) + size["crimes"] and len(now["challengebots"]) == size["challenge_bots"] - 1, "nothing is there twice, and a bot stays away from a player's name", twice)
    check(one("SELECT COUNT(*) FROM crimes WHERE crimeSUCCESSITEM = 901") == "0" and int(one("SELECT COUNT(*) FROM crimes WHERE crimeNAME = 'Lift a coat from the cafe'")) == 1, "a crime does not hand out an item this game prices at a fortune")
    loops = sql("SELECT r.name FROM v3_recipes r JOIN items made ON made.itmid = r.result_item JOIN v3_recipe_parts p ON p.recipe = r.id JOIN items part ON part.itmid = p.item GROUP BY r.id, r.name, r.cost, r.result_qty, made.itmsellprice HAVING made.itmsellprice * r.result_qty >= r.cost + SUM(IF(part.itmbuyprice > 0, part.itmbuyprice, part.itmsellprice) * p.qty)")
    check(not loops and one("SELECT COUNT(*) FROM v3_recipes WHERE name = 'Bat, Improved'") == "0", "a recipe that would make money at this game's prices is left out", loops)
    check(one("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses'") == "InnoDB", "a table that could not take a change back is converted first")
    check(int(one("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Topped up%'")) == 3, "each top-up that added something is in the staff log", sql("SELECT action FROM stafflog"))
    check(php("require 'engine/world/World.php'; echo json_encode(world_topup(array_keys(MCC_WORLD_KINDS)));") == "[]" and everything() == now, "running it again adds nothing")
    os.makedirs(os.path.join(gamelib.ROOT, "engine/world/more"), exist_ok=True)
    extra = os.path.join(gamelib.ROOT, "engine/world/more/zz_test.php")
    with open(extra, "w") as f:
        f.write("<?php return ['cities' => [77 => ['Testholm', 1, 'x']], 'items' => ['zz_thing' => ['food', 'Zz Thing', 100, 10, 'x', []]], 'shops' => [[77, 'Zz Shop', 'x', ['zz_thing', 'coffee']], [1, 'All Hours Corner Shop', '', ['zz_thing']]], 'crimes' => ['Loose Change' => [['Zz crime', 1, 40, 70, 2, 'x', 'x', '${money}', 'x', 'x']]]];")
    said = php("require 'engine/world/World.php'; echo json_encode(world_topup(array_keys(MCC_WORLD_KINDS)));")
    check(said.startswith("{") and json.loads(said) == {"cities": 1, "items": 1, "shops": 1, "stock": 3, "crimes": 1} and not [t for t in now if not now[t] <= everything()[t]], "after new data arrives, only what is new is added", said)
    with open(extra, "w") as f:
        f.write("<?php return ['items' => ['zz_thing' => ['food', ' black coffee', 100, 10, 'x', []]]];")
    said = php("require 'engine/world/World.php'; try { world_data(); } catch (RuntimeException $e) { echo $e->getMessage(); }")
    check("black coffee" in said and "twice" in said, "data with a name in it twice is refused", said)
    os.remove(extra)
    sql("DELETE FROM users_roles WHERE userid = 1; DELETE FROM courses")
    a.get("/staff_world.php", {"do": "topup", "kinds[]": "courses", "verf": token(page, "staff_world.php")})
    check(one("SELECT COUNT(*) FROM courses") == "0", "somebody who is not an administrator cannot top up")


def main():
    with Server(PORT) as srv:
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        skills(srv, s)
        story(srv, s)
    world()
    print("\nAll good." if not failed else f"\n{failed} FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
