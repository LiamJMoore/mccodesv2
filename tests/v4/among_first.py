#!/usr/bin/env python3
"""The first ten minutes: the three residents somebody new is met by, what is said to them and what they make of it, the day after, and what a digest has to tell
(engine/mods/AmongFirst.php).

    python3 tests/v4/among_first.py        (needs a fresh game from tools/dev/setup.php)

Everything here is set by hand, so nothing turns on luck, on the hour or on the date.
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


def page(s, at, data=None):
    code, _, body = s.get("/" + at, data)
    if code != 200 or BAD.search(body):
        check(False, f"{at} opens", (code, words(body)[:400]))
    return body


def card(body):
    """the rows of the card with the three: [(number, words, where its button goes)]"""
    m = re.search(r"<section class='kf'[^>]*>(.*?)</section>", body, re.S)
    out = []
    for li in re.findall(r"<li>(.*?)</li>", m.group(1) if m else "", re.S):
        go = re.search(r"class='btn ghost' href='([^']+)'", li)
        out.append((int(re.search(r"viewuser\.php\?u=(\d+)", li).group(1)), words(li), go.group(1) if go else ""))
    return out


def arrive(base, name):
    s = Session(base)
    body = s.get("/register.php")[2]
    verf = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", body).group(1)
    code, *_ = s.get("/register.php", {"verf": verf, "username": name, "password": "firstpass1", "cpassword": "firstpass1", "email": f"{name}@example.com", "gender": "Female"})
    uid = one(f"SELECT userid FROM users WHERE username = '{name}'")
    check(code == 302 and uid is not None, f"{name} has an account, and is let in", (code,))
    return s, int(uid)


def three(uid):
    return [(int(r), part) for r, part in sql(f"SELECT resident, part FROM v4_among_first WHERE userid = {uid} ORDER BY resident")]


def answer(s, body, who, a):
    form = re.search(r"<form action='known\.php'.*?</form>", body, re.S).group(0)
    verf = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", form).group(1)
    return page(s, "known.php", {"verf": verf, "part": "first", "who": who, "a": a})


def asked(s, uid, at):
    """how many queries a page takes, by the page's own count, which only staff are shown"""
    sql(f"UPDATE users SET user_level = 2, new_events = 0 WHERE userid = {uid}; UPDATE events SET evREAD = 1 WHERE evUSER = {uid}")
    s.get("/" + at)
    m = re.search(r'class="foot">(\d+) queries', s.get("/" + at)[2])
    sql(f"UPDATE users SET user_level = 1 WHERE userid = {uid}")
    return int(m.group(1)) if m else 999


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'resident_target', 'regcap_on')")
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
    for k in ("happening", "living", "weather", "year"):
        sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")

    print("A city with no residents")
    s, uid = arrive(srv.base, "Firstcomer")
    check(three(uid) == [] and "class='kf" not in page(s, "index.php") and "id='three'" not in page(s, "welcome.php"), "nobody is introduced, and nothing is missed")
    out = json.loads(php(f"$ir = $db->row('SELECT * FROM `users` WHERE `userid` = {uid}'); $_SESSION = ['first_nobody' => {uid + 1}]; $n = $db->num_queries; first_three($ir); $a = $db->num_queries - $n; first_three(['userid' => {uid}] + $ir); echo json_encode([$a, $_SESSION['first_nobody'], $db->num_queries - $n]);"))
    check(out == [1, uid, 1], "one question finds out that there is nobody, and it is not asked again", out)

    print("Two who arrive together")
    check(php("for ($n = 0; $n < 40; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "40", "forty residents have moved in")
    folk = [int(r[0]) for r in sql("SELECT userid FROM v4_residents ORDER BY userid")]
    given = "Ada Bram Cora Dirk Elsa Finn Greta Hal Ines Joss Kit Lena Max Nell Otis Pia Quin Rosa Sid Tess Ulf Vera Walt Xena Yves Zoe Abel Bess Carl Dora Emil Faye Gus Hope Ivo Jude Kate Leo May Ned".split()
    for n, r in enumerate(folk):
        sql(f"UPDATE users SET username = '{given[n]} Test{chr(65 + n // 26)}{chr(97 + n % 26)} (resident)' WHERE userid = {r}")
    everybody = ",".join(map(str, folk))
    hour = "MOD(HOUR(NOW()) + 24 - 2, 24)"
    sql(f"UPDATE settings SET conf_value = '40' WHERE conf_name = 'resident_target'; UPDATE users SET location = 1, level = 60, gang = 0, jail = 0, hospital = 0, money = 500 WHERE userid IN ({everybody})")
    sql(f"UPDATE v4_residents SET home = 1, rival = 0, trade = 'nurse', doing = 'work', did_at = UNIX_TIMESTAMP(), starts = {hour}")
    sql(f"DELETE FROM v4_resident_hands; DELETE FROM v4_firm_staff; DELETE FROM v4_lives; INSERT INTO v4_lives (userid) SELECT userid FROM v4_residents; DELETE FROM v4_life_lines; DELETE FROM v4_resident_gangs; UPDATE gangs SET gangPRESIDENT = 0 WHERE gangPRESIDENT IN ({everybody})")
    low = folk[:10]
    sql(f"UPDATE users SET level = 2 WHERE userid IN ({','.join(map(str, low))})")
    jailed, boss, away = low[:3]
    sql(f"UPDATE users SET jail = 500, jail_reason = 'x' WHERE userid = {jailed}; UPDATE users SET location = 2 WHERE userid = {away}")
    sql(f"SET sql_mode = ''; INSERT INTO gangs (gangID, gangNAME, gangDESC, gangPREF, gangCAPACITY, gangRESPECT, gangPRESIDENT, gangVICEPRES) VALUES (71, 'Far Lot (residents)', 'x', 'FL', 15, 900, {boss}, {boss}); UPDATE users SET gang = 71 WHERE userid = {boss}")
    good = low[3:]
    sql(f"UPDATE v4_residents SET rival = {folk[39]} WHERE userid IN ({','.join(map(str, good))})")
    sql("DELETE FROM v4_firms")
    firm = php("echo resident_firm_open('stand');")
    firm = one("SELECT id FROM v4_firms LIMIT 1")
    check(firm is not None, "there is a company", firm)
    sql(f"UPDATE v4_firms SET name = 'Odd & Sons (residents)', city = 1, owner = {folk[38]}; DELETE FROM v4_firm_staff; DELETE FROM v4_resident_hands; INSERT INTO v4_resident_hands (userid, firm, wage, since) VALUES ({good[0]}, {firm}, 123, 1), ({good[1]}, {firm}, 123, 1)")
    # one of them has a husband in a cell, which is a trouble to ask about
    sql(f"UPDATE v4_lives SET spouse = {folk[30]}, wed = 1, warmth = 5 WHERE userid = {good[2]}; UPDATE v4_lives SET spouse = {good[2]}, wed = 1, warmth = 5 WHERE userid = {folk[30]}; UPDATE users SET jail = 500, jail_reason = 'x' WHERE userid = {folk[30]}")
    sql(f"UPDATE users SET level = 60 WHERE userid = {good[1]}")            # one of the two with work is far above them
    a, ann = arrive(srv.base, "Annie")
    b, bob = arrive(srv.base, "Bobbie")
    hers, his = three(ann), three(bob)
    check(sorted(p for _, p in hers) == ["neighbour", "trouble", "work"] == sorted(p for _, p in his), "each is met by a neighbour, somebody with work and somebody who wants something", (hers, his))
    check(not {r for r, _ in hers} & {r for r, _ in his}, "and not by the same three", (hers, his))
    check({r for r, _ in hers + his} <= set(good), "all of them near their level and at home: nobody in a cell, out of town, or at the head of a gang", (hers, his, good))
    check({r for r, p in hers + his if p == "work"} == {good[0], good[1]}, "whoever is said to have work has it, and is taken from any level", (hers, his))
    check((good[2], "trouble") in hers, "whoever has somebody in a cell is the one with something to ask", (hers, good[2]))
    asks = sql(f"SELECT id, kind FROM v4_among_trouble WHERE userid = {ann} AND resident = {good[2]} AND state = 'offered'")
    check(len(asks) == 1 and asks[0][1] == "cell" and card(page(a, "index.php"))[2][2] == f"known.php?t={asks[0][0]}", "and it is a real one, a press away from the home page", asks)
    body = page(a, f"known.php?t={asks[0][0]}") if asks else ""
    check(given[good.index(good[2]) + 3] in words(body) and "Nobody has heard" not in body, "which they tell in full", words(body)[:300])
    kept = {int(r[0]) for r in sql(f"SELECT resident FROM v4_among_kept WHERE userid = {ann} AND why = 'first' AND until > UNIX_TIMESTAMP() + 13 * 86400")}
    check(kept == {r for r, _ in hers}, "they are kept for a fortnight", kept)
    free = php("echo implode(',', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND ' . MCC_RESIDENT_FREE_SQL), 'userid'));").split(",")
    check(len(free) > 5 and not {str(r) for r, _ in hers + his} & set(free), "so that nobody sends them away, and they do not hang up their coat", free)
    check(php(f"echo first_find({ann});") == "0" and three(ann) == hers, "somebody who has three is given no more")

    out = php(f"""$who = array_values(array_filter([{','.join(map(str, good))}], fn (int $id): bool => !in_array($id, [{','.join(str(r) for r, _ in hers + his)}], true)))[0];
        $ask = fn (): bool => first_trouble(7001, $who);
        $db->run("INSERT INTO `v4_among_first` (`userid`, `resident`, `part`, `facts`, `made`) VALUES (7001, {folk[20]}, 'work', '{{}}', ?), (7001, ?, 'trouble', '{{}}', ?)", [time(), $who, time()]);
        $db->run("INSERT INTO `users` (`userid`, `username`, `login_name`, `userpass`, `level`, `user_level`, `location`, `gender`, `signedup`, `staffnotes`, `voted`, `user_notepad`, `display_pic`) VALUES (7001, 'Setby', 'setby', 'x', 1, 1, 1, 'Male', ?, '', '', '', '')", [time()]);
        $db->exec("UPDATE `v4_firms` SET `kind` = 'casino', `till` = 90000000 WHERE `id` = {firm}");
        $none = $ask(); $db->run('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 5, 1)', [{folk[20]}, {firm}]); $some = $ask(); $why = among_trouble_firm(1) ? 'room' : 'no room';
        $kind = $db->value('SELECT `kind` FROM `v4_among_trouble` WHERE `userid` = 7001'); $db->exec('DELETE FROM `users` WHERE `userid` = 7001'); among_forget(7001); $db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = {folk[20]}'); $db->exec("UPDATE `v4_firms` SET `kind` = 'stand' WHERE `id` = {firm}");
        echo json_encode([$none, $some, $kind, $why]);""")
    check(out == '[false,true,"work","room"]', "nobody is asked to find one of them work while the other has none either", out)

    # by hand from here on, whatever trouble it was that they found
    sql(f"UPDATE v4_lives SET spouse = 0 WHERE userid IN ({good[2]}, {folk[30]})")
    sql("DELETE FROM v4_among_trouble; DELETE FROM v4_among_memory; UPDATE v4_among_first SET facts = '{}'; UPDATE v4_among_me SET next = 0")
    near, work, sore = ([r for r, p in hers if p == k][0] for k in ("neighbour", "work", "trouble"))
    sql(f"UPDATE v4_residents SET flat = 45 WHERE userid = {near}; UPDATE v4_residents SET flat = 46 WHERE userid = {folk[39]}")
    street = php("$a = among_address(1, 45); echo $a['no'] . ' ' . $a['street'];")

    print("The home page")
    home = page(a, "index.php")
    rows = card(home)
    check([r[0] for r in rows] == [near, work, sore], "all three are on it before the first crime", rows)
    check(all("(resident)" in r[1] for r in rows), "each marked for what they are", rows)
    check(street in rows[0][1] and "Odd & Sons" in rows[1][1] and "$123" in rows[1][1] and "Ned Test" in rows[2][1], "each with a true line: the door, the wage and the quarrel", rows)
    check(home.index("class='kf'") < home.index("class='later'") and home.index("Find a crime") < home.index("class='kf'"), "in sight and not in the fold, and the first mission stays first")
    check("Ned Test" in rows[0][1], "and a quarrel with somebody in the same street", rows[0])
    said = set()
    for where in ("flat = 85", "flat = 46, home = 2"):                  # another street, and the same number in another city
        for temper in ("hot", "cold", "sly", "proud", "kind", "nervy"):
            sql(f"UPDATE v4_residents SET {where} WHERE userid = {folk[39]}; UPDATE v4_residents SET temper = '{temper}' WHERE userid = {near}")
            said.add(card(page(a, "index.php"))[0][1])
    check(len(said) == 6 and "Ned Test" not in str(said) and all(street in s for s in said), "but not with somebody who lives further off: then it is what they are like at the door", said)
    talk = php(f"$r = first_rows({ann})[0]; foreach (array_keys(resident_words()['tempers']) as $t) {{ $x[] = first_say(first_words()['hello']['door'], ['temper' => $t] + $r, {ann}); }} echo implode('|', array_unique($x));").split("|")
    check(len(talk) == 6 and all(s.endswith("What brought you here?") for s in talk), "each of the tempers has a hello of its own for that", talk)
    sql(f"UPDATE v4_residents SET flat = 46, home = 1 WHERE userid = {folk[39]}")
    sql(f"UPDATE users SET jail = 30 WHERE userid = {near}")
    row = card(page(a, "index.php"))[0]
    check("In jail for another 30 min" in row[1] and row[2] == "", "whoever has been put in a cell since is said to be there, and is not to be spoken to", row)
    sql(f"UPDATE users SET jail = 0 WHERE userid = {near}; UPDATE v4_lives SET spouse = {folk[20]} WHERE userid = {near}; UPDATE users SET jail = 30 WHERE userid = {folk[20]}")
    row = card(page(a, "index.php"))[0]
    check("Ulf Test" in row[1] and "in a cell" in row[1], "a husband in a cell comes before a quarrel", row)
    sql(f"UPDATE users SET jail = 0 WHERE userid = {folk[20]}")
    sql(f"INSERT INTO v3_progress (userid, stat, amount) VALUES ({ann}, 'crimes', 3) ON DUPLICATE KEY UPDATE amount = 3")
    home = page(a, "index.php")
    line = re.search(r"<p class='kf-line'>(.*?)</p>", home, re.S)
    check(card(home) == [] and line and "welcome.php#three" in line.group(1) and words(line.group(1)).count("Test") == 3 and home.index("kf-line") < home.index("class='later'"), "after it there is one line, in sight", line and line.group(1))

    print("Saying hello")
    check([r[0] for r in card(page(a, "welcome.php"))] == [near, work, sore], "the three are above the doors")
    check(asked(a, ann, "welcome.php") <= 24 and asked(a, ann, f"welcome.php?who={near}") <= 24, "and the page asks no more than it may", asked(a, ann, "welcome.php"))
    was = sql(f"SELECT * FROM v4_among_first WHERE userid = {ann}")
    body = page(a, f"welcome.php?who={near}")
    talk = re.search(r"<section class='kf-say'.*?</section>", body, re.S)
    check(talk and "What brought you here?" in words(talk.group(0)) and re.findall(r"name='a' value='(\w+)'", talk.group(0)) == ["money", "low", "name"] and [r[0] for r in card(body)] == [work, sore], "one of them talks, asks, and there are three ways to answer", talk and words(talk.group(0)))
    check(sql(f"SELECT * FROM v4_among_first WHERE userid = {ann}") == was, "a look changes nothing")
    page(a, "known.php", {"verf": "0" * 32, "part": "first", "who": near, "a": "money"})
    answer(a, page(a, f"welcome.php?who={near}"), near, "job")
    answer(a, page(a, f"welcome.php?who={near}"), his[0][0], "money")
    check(one(f"SELECT COUNT(*) FROM v4_among_memory WHERE userid = {ann}") == "0" and one(f"SELECT COUNT(*) FROM v4_among_first WHERE userid = {ann} AND stage > 0") == "0", "nothing comes of an old form, of an answer to somebody else's question, or of somebody else's neighbour")
    money = one(f"SELECT money FROM users WHERE userid = {ann}")
    said = answer(a, page(a, f"welcome.php?who={near}"), near, "money")
    who = words(page(a, f"viewuser.php?u={near}"))
    check("You have been introduced." in who and "not had dealings" not in who, "their own page knows it as well", who[:600])
    check("in other people's coats" in words(said) and f"welcome.php?who={work}#three" in said, "they have something to say to that, and the next one is a press away", words(said)[:400])
    check(one(f"SELECT text FROM v4_among_memory WHERE resident = {near} AND userid = {ann}").startswith("You told me you came here for the money"), "and remember it, in their own words")
    check(sql(f"SELECT standing, note FROM v4_resident_bonds WHERE resident = {near} AND userid = {ann}") == [("1", "met")] or [list(r) for r in sql(f"SELECT standing, note FROM v4_resident_bonds WHERE resident = {near} AND userid = {ann}")] == [["1", "met"]], "they think a little of the player, for having met them and for nothing else")
    again = answer(a, page(a, f"welcome.php?who={work}"), near, "name")
    check("You told me you came here for the money" in words(again) and one(f"SELECT standing FROM v4_resident_bonds WHERE resident = {near} AND userid = {ann}") == "1" and one(f"SELECT text FROM v4_among_memory WHERE resident = {near} AND userid = {ann}").startswith("You told me you came here for the money"), "it is said once: the second time they remind the player", words(again)[:300])
    check(one(f"SELECT money FROM users WHERE userid = {ann}") == money, "and it pays nothing")
    sql(f"UPDATE users SET location = 2 WHERE userid = {ann}")
    check("Too far to shout" in answer(a, page(a, f"welcome.php?who={work}"), work, "job"), "nobody hears an answer from another city")
    sql(f"UPDATE users SET location = 1 WHERE userid = {ann}")
    said = answer(a, page(a, f"welcome.php?who={work}"), work, "job")
    check("href='job.php'" in said, "whoever asks for work is shown where there is some")

    print("Somebody with a real trouble")
    sql(f"INSERT INTO v4_among_trouble (userid, resident, kind, state, city, facts, made, ends) VALUES ({ann}, {sore}, 'work', 'offered', 1, '{{}}', UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 86400)")
    t = one(f"SELECT id FROM v4_among_trouble WHERE userid = {ann}")
    rows = card(page(a, "welcome.php"))
    check(rows and rows[0][0] == sore and rows[0][2] == f"known.php?t={t}", "the way to them leads to what they are asking", rows)
    check("<form action='known.php'" not in page(a, f"welcome.php?who={sore}"), "and not past it")
    sql(f"UPDATE v4_among_trouble SET state = 'refused' WHERE id = {t}")
    check("class='kf" not in page(a, "index.php") and "id='three'" not in page(a, "welcome.php"), "once all three are met, whatever they were told, both pages are as they were before")
    check(len(card(page(b, "index.php"))) == 3, "and it is all still there for the other one")

    print("Tomorrow")
    sql(f"UPDATE v4_among_first SET made = made - 86400 WHERE userid = {ann}; INSERT INTO v4_life_lines (userid, at, kind, big, other, house, text) VALUES ({near}, UNIX_TIMESTAMP(), 'jail', 1, 0, 0, 'went to a cell for 98 minutes'), ({near}, UNIX_TIMESTAMP(), 'fight', 1, {bob}, 0, 'got the better of Bobbie'), ({near}, UNIX_TIMESTAMP(), 'fight', 1, 987654, 0, 'was beaten by Removed Player')")
    rows = card(page(a, "index.php"))
    check([r[0] for r in rows] == [near, work, sore], "all three are still there", rows)
    check("Went to a cell for 98 minutes. Asks whether you have found the money yet." in rows[0][1], "with what they did last night, and what they have not forgotten", rows)
    check("Bobbie" not in str(rows) and "Removed" not in str(rows), "and no word of another player, whether they are still here or not", rows)
    check("On the ward" in rows[1][1], "or what they are at, when it was a quiet night", rows)
    sql(f"UPDATE v4_among_first SET made = made - 3 * 86400 WHERE userid = {ann}")
    rows = card(page(a, "index.php"))
    check([r[0] for r in rows] == [near], "after that only those are on it to whom something has happened", rows)
    sql("DELETE FROM v4_life_lines")
    check("class='kf" not in page(a, "index.php"), "and nothing at all when nothing has")
    sql(f"UPDATE users SET signedup = signedup - 15 * 86400 WHERE userid = {ann}; INSERT INTO v4_life_lines (userid, at, kind, big, other, house, text) VALUES ({near}, UNIX_TIMESTAMP(), 'jail', 1, 0, 0, 'went to a cell')")
    out = json.loads(php(f"$ir = $db->row('SELECT * FROM `users` WHERE `userid` = {ann}'); $n = $db->num_queries ?? 0; $html = among_home($ir) . among_first_html($ir); echo json_encode([$html, ($db->num_queries ?? 0) - $n]);"))
    check(out == ["", 0], "after a fortnight it is over, and costs nothing", out)

    print("When their time comes round")
    ours = [r for r, _ in his]
    sql(f"UPDATE v4_residents SET state = 0 WHERE userid = {ours[0]}")
    php(f"among_first_turn({bob}, time());")
    check([r for r, _ in three(bob)] == ours[1:] and len(card(page(b, "index.php"))) == 2, "whoever was sent away is not waited for", three(bob))
    sql(f"UPDATE v4_residents SET state = 1 WHERE userid = {ours[0]}; UPDATE v4_among_kept SET until = 1 WHERE userid = {ann}")
    php("$m = []; among_round($m);")
    check(one(f"SELECT COUNT(*) FROM v4_among_kept WHERE userid = {ann}") == "0" and one(f"SELECT COUNT(*) FROM v4_among_kept WHERE userid = {bob} AND why = 'first'") != "0", "after the fortnight they may go where they like")

    print("What they missed")
    since = "time() - 3600"
    sql(f"DELETE FROM v4_among_trouble; DELETE FROM v4_among_doors; DELETE FROM v4_among_news WHERE userid = {bob}")
    check(php(f"echo among_since({bob}, {since});") == "", "a quiet day is not mentioned")
    sql(f"INSERT INTO v4_among_trouble (userid, resident, kind, state, city, facts, made, ends) VALUES ({bob}, {sore}, 'work', 'offered', 1, '{{}}', 1, UNIX_TIMESTAMP() + 86400); INSERT INTO v4_among_news (userid, resident, kind, text, at) VALUES ({bob}, {near}, 'came', 'Tess & co have moved in', UNIX_TIMESTAMP() - 60), ({bob}, {near}, 'went', 'Old news', UNIX_TIMESTAMP() - 7200), ({ann}, {near}, 'came', 'Not for you', UNIX_TIMESTAMP())")
    out = php(f"echo among_since({bob}, {since});")
    check(f"known.php?t={one('SELECT MAX(id) FROM v4_among_trouble')}" in out and "would like a word" in out and "Tess &amp; co have moved in." in out and "block.php" in out and "Old news" not in out and "Not for you" not in out, "who would like a word and who has come, since then and for this player", out)
    sql(f"UPDATE users SET laston = UNIX_TIMESTAMP() - 40000, signedup = signedup - 200000 WHERE userid = {bob}; UPDATE v4_among_news SET at = UNIX_TIMESTAMP() - 60 WHERE userid = {bob} AND text LIKE 'Tess%'")
    b = Session(srv.base)
    b.login("Bobbie", "firstpass1")
    last = "SELECT " + php("echo among_since_sql();") + f" FROM (SELECT {bob} AS id) AS w"
    now = int(one("SELECT UNIX_TIMESTAMP()"))
    waits = int(one(last))
    sql(f"UPDATE v4_among_trouble SET state = 'done' WHERE userid = {bob}")
    news = int(one(last))
    check(waits >= now and now - 120 < news < now and int(one(last.replace(f"SELECT {bob} AS", "SELECT 999999 AS"))) == 0, "the page knows beforehand whether there is anything to ask", (waits, news, now))
    check("Asking after you" in page(b, "loggedin.php"), "and it is on the page they come in by")

sys.exit(1 if failed else 0)
