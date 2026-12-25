#!/usr/bin/env python3
"""The first ten minutes, and who is met in them: the card on the home page, the four doors of welcome.php, the line about who is here, the first mission,
and what somebody who has been here a while hears of a new face (engine/mods/FirstFaces.php).

    python3 tests/v4/real_start.py        (needs a fresh game from tools/dev/setup.php)

Everything here is set by hand, so nothing turns on luck or on the hour: the residents are up at every hour, and their places are given to them.
"""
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
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out|Critical Error|<b>Warning")
ME, SHE, HE, BOSS = 2, 3, 4, 1


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def words(s):
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", re.sub(r"<(style|script|svg)\b.*?</\1>", " ", s, flags=re.S)))).strip()


def page(s, at):
    code, _, body = s.get("/" + at)
    check(code == 200 and not BAD.search(body), f"{at} opens", (code, BAD.search(body) and words(body)[:400])) if code != 200 or BAD.search(body) else None
    return body


def door(body, at):
    m = re.search(rf"<section class='way' id='{at}'>(.*?)</section>", body, re.S)
    return m.group(1) if m else ""


def asked(at, uid=ME, extra=""):
    """how many queries a page takes, by the page's own count, which only staff are shown"""
    level = one(f"SELECT user_level FROM users WHERE userid = {uid}")
    sql(f"UPDATE users SET user_level = 2, new_events = 0 WHERE userid = {uid}; UPDATE events SET evREAD = 1 WHERE evUSER = {uid}")
    me.get("/" + at)
    m = re.search(r'class="foot">(\d+) queries', me.get("/" + at)[2])
    sql(f"UPDATE users SET user_level = {level} WHERE userid = {uid}")
    return int(m.group(1)) if m else 999


def done(**counters):
    sql(f"DELETE FROM v3_progress WHERE userid = {ME}")
    for k, n in counters.items():
        sql(f"INSERT INTO v3_progress (userid, stat, amount) VALUES ({ME}, '{k}', {n})")


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target')")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
    sql(f"UPDATE users SET jail = 0, hospital = 0, laston = 0, signedup = UNIX_TIMESTAMP() - 90 * 86400, location = 1, level = 20 WHERE user_level > 0")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP(), level = 1, gang = 0, job = 0, money = 100, equip_primary = 0, equip_secondary = 0 WHERE userid = {ME}")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 90 * 86400, gang = 0 WHERE userid IN ({SHE}, {HE}, {BOSS})")
    # somebody in the tent: a bare game has nobody
    sql(f"UPDATE users SET user_level = 0, level = 1, location = 1, hospital = 0, jail = 0, hp = 100, maxhp = 100 WHERE userid = {HE}; INSERT INTO challengebots VALUES ({HE}, 300)")
    me = Session(srv.base)
    me.login("player1", "playerpass1")
    me.get("/index.php")

    print("Nobody else in the whole city")
    done()
    home = page(me, "index.php")
    check("faces" not in home and "class='bars'" in home and "faces-here" not in home, "at first there is one thing to do, and nothing is said of people who are not there")
    done(crimes=3)
    home = page(me, "index.php")
    card = re.search(r"<section class='kin-card faces'>.*?</section>", home, re.S)
    check(card and re.findall(r"welcome\.php#(\w+)", card.group(0)) == ["meet", "gang", "post", "fight"], "after three crimes there is a card with four doors on it", card and card.group(0))
    check(card and home.index("kin-card faces") < home.index("Your first hour") < home.index("class='later'") and "class='bars'" not in home, "in sight above the list, not in the fold, and the bars make way for it")
    body = page(me, "welcome.php")
    check(door(body, "meet") == "" and "id='chat'" in body, "with nobody to meet there is no empty door, and the chat is there")
    check("creategang.php" in door(body, "gang") and "job.php" in door(body, "post"), "with no gang and no company they are told what there is instead", words(door(body, "gang") + door(body, "post")))
    check("Nobody has a free place" not in body and "played by the computer" not in body, "and no word of residents where there are none")
    check(re.search(r"attack\.php\?ID=\d+", door(body, "fight")) and "Put a weapon on" in door(body, "fight") and "class='npc'" in door(body, "fight"), "somebody in the tent can be fought, and a weapon comes first", words(door(body, "fight")))
    check("See who is looking" in page(me, "job.php") and "played by the computer" not in page(me, "register.php"), "the jobs page says that companies hire")

    sql(f"DELETE FROM challengebots; UPDATE users SET user_level = 1, laston = 0 WHERE userid = {HE}")

    print("With residents, and no other player")
    check(php("for ($n = 0; $n < 40; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "40", "forty residents have moved in")
    hour = "MOD(HOUR(NOW()) + 24 - 2, 24)"
    sql(f"UPDATE settings SET conf_value = '40' WHERE conf_name = 'resident_target'; UPDATE v4_residents SET starts = {hour}, did_at = UNIX_TIMESTAMP(), doing = 'work'")
    folk = [r[0] for r in sql("SELECT userid FROM v4_residents ORDER BY userid")]
    sql(f"UPDATE users SET location = 1, level = 2, gang = 0, hospital = 0, jail = 0, hp = 100, maxhp = 100, equip_primary = 0, equip_secondary = 0, equip_armor = 0 WHERE userid IN ({','.join(folk)})")
    sql(f"UPDATE userstats SET strength = 10, agility = 10, guard = 10 WHERE userid IN ({','.join(folk)}, {ME})")
    sql("DELETE FROM v4_resident_gangs; DELETE FROM v4_firms")
    sql("SET sql_mode = ''; INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangCAPACITY, gangRESPECT, gangPRESIDENT, gangVICEPRES) VALUES (71, 'Far Lot (residents)', 'x', 'FL', 15, 900, %s, %s), (72, 'Lamp Lot (residents)', 'x', 'LL', 15, 100, %s, %s)" % (folk[0], folk[0], folk[1], folk[1]))
    far = one("SELECT cityid FROM cities WHERE cityminlevel > 1 ORDER BY cityminlevel DESC LIMIT 1")
    if far is None:
        sql("INSERT INTO cities (cityname, citydesc, cityminlevel) VALUES ('Farside', 'x', 40)")
        far = one("SELECT MAX(cityid) FROM cities")
    sql(f"INSERT INTO v4_resident_gangs (gang, charter, city, made, feud, size, due) VALUES (71, 'ferry', {far}, 1, 4000000000, 5, 4000000000), (72, 'lamps', 1, 1, 4000000000, 5, 4000000000)")
    sql(f"UPDATE users SET gang = 72 WHERE userid = {folk[1]}")
    sql(f"UPDATE users SET level = 20 WHERE userid = {folk[2]}")
    php("resident_firm_open('stand');")
    sql(f"UPDATE users SET level = 2 WHERE userid = {folk[2]}")
    sql(f"UPDATE v4_firms SET hiring = 'Place going.', state = 'open' WHERE npc = 1")
    firm = one("SELECT id FROM v4_firms WHERE npc = 1")
    check(firm, "one of them has opened a newsstand", firm)
    home = page(me, "index.php")
    check("Names marked <b>resident</b> are played by the computer" in home and "here now" not in home, "what a resident is, once, and no count of players where there are none")
    body = page(me, "welcome.php")
    meet, gang, post, fight = (door(body, x) for x in ("meet", "gang", "post", "fight"))
    check("residents.php#work" in meet and "class='npc'" in meet, "somebody to meet: a resident with work, marked as one", words(meet))
    check("Lamp Lot" in gang and "Far Lot" not in gang and "gangs.php?action=apply&amp;ID=72" in gang and "1 member." in words(gang), "a gang: the one in a city they may enter comes before a better known one far off", words(gang))
    check(f"firms.php?f={firm}" in post and re.search(r"\$\d+ a day", post) and "<button" in post, "a post: with its pay, to be asked for on the spot", words(post))
    check([len(re.findall(r"class=[\"']btn|<button", x)) for x in (meet, gang, post, fight)] == [1, 1, 1, 1] and [x.count("class='more'") for x in (meet, gang, post, fight)] == [1, 1, 1, 1], "each door has one button and one quiet link")
    check("firms.php" in page(me, "job.php") and re.search(r"would pay you \$\d+ a day", page(me, "job.php")), "the jobs page names an open post")
    signup = Session(srv.base).get("/register.php")[2]
    check("marked (resident)" in signup and "gold frame" in signup and "The rest are people" not in signup, "and the sign-up page says what a resident is, and how to know a player")
    check("a few old characters" in home and "gold frame" in home and "Everybody else is a person" not in home, "as home does: there are some whom the computer plays and nobody has marked", words(home)[:600])
    known = [re.search(r"viewuser\.php\?u=(\d+)", x).group(1) for x in (meet, fight)]
    check(known[0] != known[1] and known[1] in folk, "whoever has work for them is not whom they are sent to fight", known)
    check("four doors" not in body and "a name on most of them" in body, "and it does not promise a number of doors")
    n = asked("welcome.php")
    check(n <= 24, "in 24 queries or fewer", n)

    club = one("SELECT itmid FROM items WHERE weapon > 0 ORDER BY weapon, itmid LIMIT 1")
    sql(f"UPDATE users SET equip_primary = {club} WHERE userid = {ME}; UPDATE userstats SET strength = 14, agility = 14, guard = 14 WHERE userid = {ME}")
    fight = door(page(me, "welcome.php"), "fight")
    foe = re.search(r"attack\.php\?ID=(\d+)", fight)
    check(foe and foe.group(1) in folk and "Level 2" in fight and "targets.php" in fight and "Put a weapon" not in fight, "with a weapon on, the fight is a resident they can beat", words(fight))
    n = asked("welcome.php")
    check(n <= 24, "still in 24 queries or fewer", n)
    sql(f"UPDATE users SET energy = 0 WHERE userid = {ME}")
    check("minutes more" in door(page(me, "welcome.php"), "fight"), "without the energy it says how long until there is enough")
    sql(f"UPDATE users SET energy = maxenergy WHERE userid = {ME}")

    print("Asking, and being let in")
    m = re.search(r"<form action='([^']*)'.*?</form>", post, re.S)
    data = {k: v for k, v in re.findall(r"name='(\w+)' value='([^']*)'", door(page(me, "welcome.php"), "post"))}
    me.get("/firms.php?f=" + firm, data)
    check(one(f"SELECT COUNT(*) FROM v4_firm_asks WHERE userid = {ME} AND firm = {firm}") == "1", "one press asks for the post", data)
    tk = re.search(r"name='tk' value='([^']+)'", page(me, "gangs.php?action=apply&ID=72")).group(1)
    me.get("/gangs.php?action=apply&ID=72", {"application": "New here, and willing.", "tk": tk})
    body = page(me, "welcome.php")
    check("You have asked" in door(body, "gang") and "have your name" in door(body, "post") and "<button" not in door(body, "gang") + door(body, "post"), "both doors then say who has their name", words(door(body, "gang") + door(body, "post")))
    sql(f"UPDATE v4_firm_asks SET at = at - 3 * 86400 WHERE userid = {ME}; UPDATE v4_gang_letters SET at = at - 3 * 86400 WHERE userid = {ME}")
    late = page(me, "welcome.php")
    check("You have asked" not in door(late, "gang") and "have your name" not in door(late, "post"), "for two days: after that somebody who never answers does not keep them shut", words(door(late, "gang") + door(late, "post")))
    check(re.findall(r"action=apply&amp;ID=(\d+)", door(body, "gang") + door(late, "gang")) == [], "and the gang they have asked is not named to them again as a new one", words(door(late, "gang")))
    sql(f"UPDATE v4_firm_asks SET at = at + 3 * 86400 WHERE userid = {ME}; UPDATE v4_gang_letters SET at = at + 3 * 86400 WHERE userid = {ME}")
    sql(f"DELETE FROM applications; UPDATE users SET gang = 72 WHERE userid = {ME}")
    home = page(me, "index.php")
    check("welcome.php#gang" not in home and "welcome.php#post" in home, "with a gang, that door is off the card")
    sql(f"INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES ({ME}, {firm}, '{data.get('post', '')}', 100, 1)")
    check("kin-card faces" not in page(me, "index.php") and "Your post" in door(page(me, "welcome.php"), "post"), "with a gang and a post the card is gone")
    sql(f"DELETE FROM v4_firm_staff WHERE userid = {ME}; DELETE FROM v4_firm_asks; UPDATE users SET gang = 0 WHERE userid = {ME}")

    print("Several who come together")
    cols = "class, kind, 'Copy', city, state, opened, till, day, tended, size, wa, wb, price, ads, upkeep, train, cover, wash, rough, rep, cond, morale, heat, stars, pull, manager, hiring, ask, ver, st, NULL, 1"
    for i in range(11):
        sql(f"INSERT INTO v4_firms SELECT {801 + i}, {folk[10 + i]}, {cols} FROM v4_firms WHERE id = {firm}")
    posts = lambda who: json.loads(php("$out = []; foreach (%s as $n) { $p = faces_post(['userid' => $n, 'level' => 1]); $out[] = [$p['id'] ?? 0, $p['post'] ?? '']; } echo json_encode($out);" % json.dumps(who)))
    crowd = list(range(1001, 1013))
    seen = posts(crowd)
    check(len({f for f, _ in seen}) >= 5 and 0 not in [f for f, _ in seen], "twelve newcomers are not all sent to one company", seen)
    check(posts(crowd) == seen, "and each of them is sent to the same one on the next look")
    sql(f"DELETE FROM v4_firm_asks; DELETE FROM v4_firm_staff WHERE userid IN ({ME}, {SHE}, {HE})")
    mine, post = posts([ME])[0]
    named = lambda: re.search(r"firms\.php\?f=(\d+)", door(page(me, "welcome.php"), "post")).group(1)
    check(named() == str(mine), "the page names that one", (named(), mine))
    room = int(php(f"echo resident_firm_posts((int)$db->value('SELECT `size` FROM `v4_firms` WHERE `id` = {mine}'));"))
    others = [SHE, HE, BOSS][:room]
    for u in others:
        sql(f"INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({mine}, {u}, '{post}', 1, 'asks', UNIX_TIMESTAMP())")
    check(len(others) == room and named() not in (str(mine), "0"), "a place that others have asked for already is not offered again", (named(), mine, room))
    sql("UPDATE v4_firm_asks SET at = at - 3 * 86400")
    check(named() == str(mine), "but not kept for ever for somebody nobody answers")
    sql(f"UPDATE users SET lastip = '10.9.8.7' WHERE userid IN ({ME}, {SHE}); DELETE FROM v4_firm_asks; INSERT INTO v4_firm_staff (userid, firm, post, wage, since) SELECT {SHE}, MIN(id), 'sweeper', 100, 1 FROM v4_firms WHERE npc = 1 AND id <> {mine}")
    sql(f"INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({mine}, {ME}, '{post}', 1, 'asks', UNIX_TIMESTAMP())")
    php(f"resident_firm_answer($db->row('SELECT * FROM `v4_firm_asks` WHERE `userid` = {ME}'));")
    said = door(page(me, "welcome.php"), "post")
    check("shares your computer" in (one(f"SELECT evTEXT FROM events WHERE evUSER = {ME} ORDER BY evID DESC LIMIT 1") or "") and "firms.php?f=" not in said and "job.php" in said, "somebody the residents turned down for the address they share is not sent to the next of them", words(said))
    sql(f"UPDATE v4_prompts SET at = at - 8 * 86400 WHERE userid = {ME} AND prompt = 'no-post'")
    check(named() != "0", "for a week")
    sql(f"DELETE FROM v4_firm_asks; DELETE FROM v4_firm_staff WHERE userid = {SHE}; DELETE FROM v4_prompts WHERE prompt = 'no-post'; UPDATE users SET lastip = CONCAT('10.1.1.', userid) WHERE userid IN ({ME}, {SHE})")
    till = one(f"SELECT till FROM v4_firms WHERE id = {mine}")
    sql(f"UPDATE v4_firms SET till = 0 WHERE id = {mine}")
    check(named() != str(mine), "nor is a company named that has not the money to say yes")
    sql(f"UPDATE v4_firms SET till = {till} WHERE id = {mine}")
    sql(f"DELETE FROM v4_firm_asks; INSERT INTO v4_firm_asks (firm, userid, post, wage, side, at) VALUES ({mine}, {ME}, '{post}', 1, 'asks', UNIX_TIMESTAMP())")
    said = re.search(r"Companies hire as well.*?</p>", page(me, "job.php"), re.S).group(0)
    check("would pay you" in said and f"f={mine}'" not in said, "a company they have asked is not named to them again on the jobs page", said)
    sql(f"DELETE FROM v4_firm_asks; INSERT INTO v4_firm_staff (userid, firm, post, wage, since) VALUES ({ME}, {mine}, '{post}', 100, 1)")
    check("Companies hire as well" not in page(me, "job.php") and "Find a job" in page(me, "job.php"), "and somebody with a post is offered none there")
    sql(f"DELETE FROM v4_firm_staff WHERE userid = {ME}; DELETE FROM v4_firms WHERE id BETWEEN 801 AND 811")

    print("People come first")
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 3600, level = 2 WHERE userid = {HE}")
    meet = door(page(me, "welcome.php"), "meet")
    check(f"mailbox.php?with={HE}" in meet and "class='real'" in meet, "a player who was here an hour ago comes before any resident", words(meet))
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP(), level = 30 WHERE userid = {SHE}")
    meet = door(page(me, "welcome.php"), "meet")
    check(f"mailbox.php?with={SHE}" in meet and "here now" in meet, "and one who is here now before one who was", words(meet))
    check("1 player is here now" in words(page(me, "index.php")), "home counts them, and not the newcomer")
    check(f"mailbox.php?with={SHE}" in page(me, "mentors.php") and "Nobody just now" not in page(me, "mentors.php"), "with no mentor to be had, their page names people too")
    sql(f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({SHE}, {ME}, '')")
    check(f"with={HE}" in door(page(me, "welcome.php"), "meet"), "nobody is sent to somebody who has shut them out")
    sql("DELETE FROM blacklist")
    for what, put, back in (("in federal jail", f"UPDATE users SET fedjail = 5 WHERE userid = {SHE}", f"UPDATE users SET fedjail = 0 WHERE userid = {SHE}"),
                            ("who may not write", f"UPDATE users SET mailban = 5 WHERE userid = {SHE}", f"UPDATE users SET mailban = 0 WHERE userid = {SHE}"),
                            ("who asked not to be named", f"INSERT INTO v3_perks (userid, perk, bought) VALUES ({SHE}, 'unnamed', 1)", f"DELETE FROM v3_perks WHERE userid = {SHE} AND perk = 'unnamed'")):
        sql(put)
        got = page(me, "welcome.php"), page(me, "mentors.php")
        check(f"with={HE}" in door(got[0], "meet") and f"with={SHE}" not in got[1], f"nor to somebody {what}", words(door(got[0], "meet")))
        sql(back)
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() WHERE userid = {SHE}")
    names = page(me, "mentors.php")
    check(f"with={HE}" in names and f"with={SHE}" not in names, "the mentors' page does not offer somebody who is new as knowing the place")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 90 * 86400 WHERE userid = {SHE}; UPDATE users SET laston = UNIX_TIMESTAMP() - 60, level = 40 WHERE userid = {HE}")
    names = page(me, "mentors.php")
    check(-1 < names.find(f"with={HE}") < names.find(f"with={SHE}"), "and puts whoever has come furthest first")
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 3600, level = 2 WHERE userid = {HE}")
    write = "INSERT INTO mail (mail_read, mail_from, mail_to, mail_time, mail_subject, mail_text) VALUES (0, %d, %d, 1, '', 'Hello.')"
    sql(write % (ME, SHE))
    check(f"with={HE}" in door(page(me, "welcome.php"), "meet"), "whoever has had their hello makes room for the next")
    sql(write % (ME, HE) + ";" + write % (ME, BOSS))
    meet = door(page(me, "welcome.php"), "meet")
    check("residents.php#work" in meet and "class='npc'" in meet, "with everybody written to, a resident who has work", words(meet))
    n = asked("welcome.php")
    check(n <= 24, "in 24 queries or fewer", n)
    sql(f"INSERT INTO v4_resident_jobs (userid, day, resident, kind, ref, pay, state, taken, ends) VALUES ({ME}, CURDATE(), {folk[7]}, 'fetch', 1, 1, 'open', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 400000)")
    meet = door(page(me, "welcome.php"), "meet")
    check("written to everybody" in meet and f"with={SHE}" in meet and "residents.php#work" not in meet, "and with a job on for one of them, where their letters are", words(meet))
    sql("DELETE FROM v4_resident_jobs; DELETE FROM mail")
    sql(f"INSERT INTO v4_firms SELECT 900, {SHE}, class, kind, 'Red News', city, state, opened, till, day, tended, size, wa, wb, price, ads, upkeep, train, cover, wash, rough, rep, cond, morale, heat, stars, pull, manager, 'Come in.', ask, ver, st, NULL, 0 FROM v4_firms WHERE id = {firm}")
    sql("SET sql_mode = ''; INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangCAPACITY, gangRESPECT, gangPRESIDENT, gangVICEPRES) VALUES (73, 'Real Lot', 'x', 'RL', 5, 100, %d, %d)" % (SHE, SHE))
    sql(f"INSERT INTO v4_gang (gang, week, open, pitch, want_level) VALUES (73, '2020-W01', 1, 'Come in.', 0); UPDATE users SET gang = 73 WHERE userid = {SHE}")
    sql(f"INSERT INTO v4_mentors (userid, words, places, open, since) VALUES ({HE}, 'Ask <me>', 1, 1, 1)")
    sql(f"UPDATE users SET lastip = '198.51.100.7', lastip_login = '198.51.100.7', lastip_signup = '198.51.100.7', email = 'he@example.test', mailban = 0 WHERE userid = {HE}")
    body = page(me, "welcome.php")
    check("Real Lot" in door(body, "gang") and "Red News" in door(body, "post") and "Ask &lt;me&gt;" in door(body, "meet") and "Pick them" in door(body, "meet"), "a players' gang, a players' company and a mentor come before all others", [words(door(body, x)) for x in ("meet", "gang", "post")])
    n = asked("welcome.php")
    check(n <= 24, "in 24 queries or fewer", n)
    sql("UPDATE v4_firms SET hiring = '' WHERE id = 900")
    check("Red News" in door(page(me, "welcome.php"), "post"), "a players' company with a place free needs no card for that")
    sql(f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({SHE}, {ME}, '')")
    check("Red News" not in door(page(me, "welcome.php"), "post"), "but its owner has to be on speaking terms with them")
    sql("DELETE FROM blacklist; SET sql_mode = ''; INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangCAPACITY, gangRESPECT, gangPRESIDENT, gangVICEPRES) VALUES (74, 'Other Lot', 'x', 'OL', 5, 100, %d, %d)" % (HE, HE))
    sql(f"INSERT INTO v4_gang (gang, week, open, pitch, want_level) VALUES (74, '2020-W01', 1, 'Come here.', 0); UPDATE users SET gang = 74 WHERE userid = {HE}")
    gangs = json.loads(php("$out = []; foreach (range(1001, 1012) as $n) { $out[] = faces_gang(['userid' => $n, 'level' => 1])['id'] ?? 0; } echo json_encode($out);"))
    check(set(gangs) == {73, 74}, "of two players' gangs, some newcomers are sent to the one and some to the other, and nobody to the residents'", gangs)
    sql("DELETE FROM v4_gang WHERE gang = 74; DELETE FROM gangs WHERE gangID = 74; UPDATE users SET gang = 0 WHERE gang = 74")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 40 * 86400 WHERE userid = {ME}")
    check("kin-card faces" not in page(me, "index.php"), "somebody who is not new is not shown the card")

    print("Somebody who has been here a while")
    sql(f"UPDATE users SET level = 20, gang = 0 WHERE userid = {ME}; DELETE FROM v4_mentors")
    check("Somebody new" not in page(me, "index.php"), "with nobody new, nothing is said")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 600, level = 1 WHERE userid = {HE}")
    note = lambda: "Somebody new is in town" in page(me, "index.php")
    check(note() and f"viewuser.php?u={HE}" in page(me, "index.php") and note(), "a new player is named, with where to offer, and the line stays while they look")
    role = one("SELECT id FROM staff_roles ORDER BY id LIMIT 1") or 1
    for what, put, back in (("in federal jail", f"UPDATE users SET fedjail = 5 WHERE userid = {HE}", f"UPDATE users SET fedjail = 0 WHERE userid = {HE}"),
                            ("whom they have blocked", f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({ME}, {HE}, '')", "DELETE FROM blacklist"),
                            ("who has blocked them", f"INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES ({HE}, {ME}, '')", "DELETE FROM blacklist"),
                            ("who asked not to be named", f"INSERT INTO v3_perks (userid, perk, bought) VALUES ({HE}, 'unnamed', 1)", f"DELETE FROM v3_perks WHERE userid = {HE} AND perk = 'unnamed'"),
                            ("on the staff, where staff are off the boards", f"DELETE FROM settings WHERE conf_name = 'staff_boards'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('staff_boards', '1', 'string'); INSERT INTO users_roles (userid, staff_role) VALUES ({HE}, {role})",
                             f"DELETE FROM settings WHERE conf_name = 'staff_boards'; DELETE FROM users_roles WHERE userid = {HE}")):
        sql(put)
        check(not note(), f"but not somebody {what}")
        sql(back)
    check(note(), "and with all that undone, they are named again")
    sql("UPDATE v4_prompts SET at = at - 7200 WHERE prompt = 'new-face'")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP() - 60 WHERE userid = {HE}")
    check(not note(), "two hours later it is gone, whoever else has come")
    sql("UPDATE v4_prompts SET at = at - 90000 WHERE prompt = 'new-face'")
    check(note(), "a day later somebody newer may be named")
    sql(f"UPDATE v4_prompts SET at = UNIX_TIMESTAMP() - 90000 WHERE prompt = 'new-face'; UPDATE users SET signedup = UNIX_TIMESTAMP() - 100000 WHERE userid = {HE}")
    check(not note(), "but nobody is named twice")
    sql(f"DELETE FROM v4_prompts WHERE prompt = 'new-face'; INSERT INTO v4_mentors (userid, words, places, open, since) VALUES ({ME}, '', 1, 0, 1)")
    check(not note(), "nor is it said to somebody who has offered, or has stopped")
    sql(f"DELETE FROM v4_mentors; UPDATE users SET level = 5 WHERE userid = {ME}")
    check(not note(), "nor to somebody who could not")

    print("The first mission")
    done()
    got = json.loads(php("""$f = mission_facts(2, 1); $out = ['fresh' => isset($f['fresh']), 'easy' => [], 'full' => true];
        foreach (range(0, 9) as $x) { $d = missions_deal([0, 1, 2], $f, [], fn (int $n): int => $x % $n); $out['easy'][] = $d[0]['mission']; $out['full'] = $out['full'] && count(array_unique(array_column($d, 'mission'))) === 3; }
        $db->exec("INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (2, 'missions', 1)"); $out['later'] = isset(mission_facts(2, 1)['fresh']); $out['high'] = isset(mission_facts(3, 12)['fresh']); echo json_encode($out);"""))
    check(got["fresh"] and set(got["easy"]) <= {"crimes", "gym", "shop"} and len(set(got["easy"])) > 1 and got["full"], "somebody's first easy mission can be done at home, and the three still differ", got)
    check(not got["later"] and not got["high"], "after the first one, or higher up, they are dealt as ever", got)
    sql("INSERT INTO v3_recipes (id, name, result_item, result_qty, cost, min_level, enabled) SELECT 9001, 'Odd thing', MIN(itmid), 1, 1, 1, 1 FROM items")
    sql("UPDATE v3_recipes SET enabled = 0 WHERE id <> 9001; INSERT INTO v3_recipe_parts (recipe, item, qty) VALUES (9001, 987654, 1)")
    check(php("echo mission_facts(2, 1)['recipes'];") == "0", "nobody is asked to make a thing whose parts no shop has")

    print("A fight that is won and not finished")
    sql(f"UPDATE users SET signedup = UNIX_TIMESTAMP(), level = 1, attacking = {folk[5]} WHERE userid = {ME}")
    cols = {r[0]: r for r in sql("SHOW COLUMNS FROM v4_fights")}
    row = {"attacker": ME, "defender": folk[5], "state": "'won'", "kit": "'{}'", "log": "'[]'", "started": "UNIX_TIMESTAMP()", "acted": "UNIX_TIMESTAMP()"}
    sql("SET sql_mode = ''; INSERT INTO v4_fights (" + ", ".join(k for k in row if k in cols) + ") VALUES (" + ", ".join(str(v) for k, v in row.items() if k in cols) + ")")
    lead = re.search(r"<section class='lead'>.*?</section>", page(me, "index.php"), re.S).group(0)
    check("is down" in lead and f"attack.php?ID={folk[5]}" in lead, "home leads back to it", words(lead))

print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
sys.exit(1 if failed else 0)
