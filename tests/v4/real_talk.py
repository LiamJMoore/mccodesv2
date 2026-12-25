#!/usr/bin/env python3
"""LMCodes: real players first in the news and the talk: the Wire, the home box, the paper, Earwig, the chat, the mark for who is here, the gym's board, and a race
that is left to players.  python3 tests/v4/real_talk.py  (needs a fresh game from tools/dev/setup.php)"""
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
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); global $db; echo json_encode((function () use ($db) { " + code + " })(), JSON_PARTIAL_OUTPUT_ON_ERROR);",
                        ROOT], capture_output=True, text=True, cwd=ROOT, encoding="latin-1")
    try:
        return json.loads(r.stdout)
    except ValueError:
        return (r.stdout + r.stderr)[:600]


def say(who, text, ago, kind="event"):
    sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('{kind}', {who}, 0, '{text}', UNIX_TIMESTAMP() - {ago})")


def lines(body):
    """the lines of the feed on a page: r for one about residents, p for anybody else's"""
    return "".join("r" if " npc'" in x else "p" for x in re.findall(r"<li class='(w-[^>]*)", body))


NOBODY = "UPDATE users SET laston = 0 WHERE userid > 2"

with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "a player comes in")
    p.get("/index.php")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'resident_target'")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'resident_paused'")
    res = php("for ($n = 0; $n < 4; $n++) { resident_arrive($n); } return array_map('intval', array_column($db->all('SELECT userid FROM v4_residents ORDER BY userid'), 'userid'));")
    if not isinstance(res, list) or len(res) != 4:
        raise SystemExit(f"FAIL  no residents: {res}")
    sql("UPDATE users SET level = 8, hospital = 0, jail = 0, money = 100000 WHERE userid IN (2, 3, 4)")

    print("The Wire")
    sql("DELETE FROM v4_wire")
    for i in range(12):
        say(3, f"did player thing {i}", 9000 - i)
    for i in range(20):
        say(res[i % 4], f"did resident thing {i}", 600 - i)
    body = p.get("/wire.php")[2]
    check(not BAD.search(body) and lines(body) == "p" * 12, "twenty lines of theirs on top of twelve of a player's do not push in front", lines(body))
    sql("DELETE FROM v4_wire")
    for i in range(48):
        say(res[i % 4] if i % 2 else (3 if i % 4 else 0), f"thing {i}", 9000 - i)
    body = p.get("/wire.php")[2]
    got = lines(body)
    check(got.startswith("pppp") and "rr" not in got and 0 < got.count("r") <= len(got) / 5 and got.count("p") == 24, "mixed up, there is one of theirs after every four", got)
    everybody = p.get("/wire.php?who=all")[2]
    check(lines(everybody) == "rp" * 15 and "before=" in everybody, "everybody's news is a tap away, as it came", lines(everybody))
    check(set(lines(p.get("/wire.php?who=residents")[2])) == {"r"} and set(lines(p.get("/wire.php?who=players")[2])) == {"p"}, "and so are residents, and players alone")
    check(all(f"wire.php{q}'" in body for q in ("?who=players", "?who=residents", "?who=all")), "with a way to each", re.findall(r"wire\.php[^']*'", body))
    names = re.findall(r"<li class='(w-[^']*)'[^>]*>(?:(?!</li>).)*?<a href='viewuser\.php\?u=(\d+)'", body)
    check(names and all((" npc" in c) == (int(u) in res) for c, u in names), "the class says whose a line is", names[:6])
    sql("INSERT INTO v4_wire (kind, userid, city, text, at) SELECT 'event', 3, 0, CONCAT('paged ', seq, ' end'), UNIX_TIMESTAMP() - 5000 FROM seq_1_to_70")
    seen, at = [], "/wire.php"
    for _ in range(6):
        page = p.get(at)[2]
        seen += re.findall(r"paged (\d+) end", page)
        older = re.search(r"wire\.php\?(before=\d+)'", page)
        if not older:
            break
        at = "/wire.php?" + older.group(1)
    check(seen == [str(i) for i in range(70, 0, -1)], "page after page, nothing of a player's is missed or told twice", seen)

    print("As it comes in")
    sql("DELETE FROM v4_wire")
    for i in range(8):
        say(3, f"did player thing {i}", 9000 - i)
    for i in range(5):
        say(res[i % 4], f"did resident thing {i}", 600 - i)
    home = re.search(r"<section class='wire-home'>.*?</section>", p.get("/index.php")[2], re.S).group(0)
    top = one("SELECT MAX(id) FROM v4_wire")
    check(lines(home) == "pppprr" and f"data-after='{top}'" in home, "at home: players' lines, and then two of residents'", (lines(home), top, home[:300]))
    asks = re.search(r"data-wire='([^']*)'", home).group(1)
    for i in range(4):
        say(res[i], f"late thing {i}", 5)
    say(3, "came late", 4)
    say(0, "It has begun to rain.", 3)
    live = p.get(f"/wire.php?after={top}&kind={asks}")[2]
    check(lines(live) == "pp" and "came late" in live and "late thing" not in live, "while the page is open, only players' and the city's come in", live)
    check(re.search(r"data-wire='([^']*)'", p.get("/wire.php")[2]).group(1) == asks and re.search(r"data-wire='([^']*)'", p.get("/wire.php?who=all")[2]).group(1) == "", "the first view of the Wire asks the same, and Everybody for all")
    check(lines(p.get(f"/wire.php?after={top}&kind=")[2]) == "pprrrr" and p.get(f"/wire.php?after={top}&kind=heist{asks}")[2] == "", "which it gets; and a kind is still a kind")

    print("What residents have to say")
    got = php("""$db->exec('DELETE FROM `v4_wire`'); $db->exec('DELETE FROM `v4_resident_news`'); $m = []; $out = [];
        foreach ([['gang', 3], ['gang', 3], ['gang', 3], ['want', 2]] as $i => [$k, $big]) { $db->insert('v4_resident_news', ['at' => time() - 60 + $i, 'kind' => $k, 'a' => %d, 'big' => $big, 'text' => "{$k} {$i}"]); }
        for ($i = 0; $i < 3; $i++) { $m['news'] = 0; resident_news_out($m); $out[] = $db->value('SELECT `text` FROM `v4_wire` ORDER BY `id` DESC LIMIT 1'); } return $out;""" % res[0])
    check(got == ["gang 2", "want 3", "gang 1"], "not the same kind twice running, when there is another", got)

    print("The paper")
    got = php("""foreach (['v4_wire', 'v4_souls_news', 'v4_living_log', 'v4_share_days', 'attacklogs', 'v4_track_races', 'v4_track_horses', 'v4_law_cases', 'v3_spouses'] as $t) { $db->exec("DELETE FROM `{$t}`"); }
        $to = (int)strtotime('today'); $from = (int)strtotime('yesterday');
        $say = fn (int $u, string $text, string $kind) => $db->insert('v4_wire', ['kind' => $kind, 'userid' => $u, 'city' => 0, 'text' => $text, 'at' => $from + 3600]);
        foreach ([%s] as $i => $r) { $say($r, "founded a gang: The Lamp Street {$i} (residents)", 'gang'); $say($r, "tried something {$i}", 'event'); $say($r, "tried another thing {$i}", 'event'); }
        $say(3, 'reached level 5', 'level'); $say(4, 'shook hands with nobody at the bridge', 'event'); $say(3, 'is new in town', 'arrival'); $say(4, 'is new in town', 'arrival');
        $say(0, 'The High Company (residents) stopped the 08:35 to Halcyon Sound and got away with some of the wages', 'heist');
        $n = courier_gather($from, $to); $d = courier_compose($n, [], 5, 12345, $to)['data'];
        return [$d['lead'], $d['seconds'], $d['brief']['city'], array_map(fn (array $x): array => [$x['t'], $x['npc']], $n['stories']), courier_story($d['lead'] + ['npc' => 1], $n['people'], 'lead')];""" % ", ".join(map(str, res)))
    if not isinstance(got, list):
        raise SystemExit(f"FAIL  the paper: {got}")
    lead, seconds, brief, stories, shown = got
    front = [lead] + seconds
    check(sum("npc" in x for x in front) == 1, "one story of residents' on the front page, however many there were", front)
    check(any("[[p:3]]" in " ".join(x["p"]) and x["t"] == "level" for x in front) and "npc" not in lead, "and a player's climb comes before it", front)
    city = [x[0] for x in brief]
    theirs = [any(f"[[p:{r}]]" in x for r in res) or "resident" in x for x in city]
    check(any("[[p:4]] shook hands" in x for x in city) and any("[[p:4]] and [[p:3]] got off the train" in x for x in city), "whoever arrived is named, and what players did is in", city)
    check(sum(theirs) <= 2 and theirs == sorted(theirs), "residents have two places at the most, after them", city)
    check(["rail", True] in stories and ["level", False] in stories and "from the residents" in shown, "a gang of theirs on a train is residents' news too, and is said to be", (stories, shown[:200]))

    print("Earwig")
    sql("DELETE FROM v4_feed_posts")
    sql("UPDATE v4_feed_rows SET ends = UNIX_TIMESTAMP() + 86400")
    voices = php("return array_slice(array_keys(feed_cast()), 0, 3);")
    for i, v in enumerate(voices):
        sql(f"INSERT INTO v4_feed_posts (userid, voice, at, text) VALUES (0, '{v}', UNIX_TIMESTAMP() - {60 + i}, 'city says {i}')")
    sql("INSERT INTO v4_feed_posts (userid, at, text) VALUES (3, UNIX_TIMESTAMP() - 70000, 'player says this'), (4, UNIX_TIMESTAMP() - 4 * 86400, 'player said that')")
    page = p.get("/feed.php")[2]
    order = [x for x in re.findall(r"<article class='ew-post (real|npc)(?! under)[^']*' id", page)]
    check(not BAD.search(page) and order[0] == "real" and "npc" in order[1:4] and order[-1] == "real", "yesterday's word from a player is above the city's; last week's is in its place", order)
    meet = re.search(r"<section class='ew-meet'>.*?</section>", page, re.S).group(0)
    check([int(x) for x in re.findall(r"class='real'.*?who=(\d+)", meet)] == [3, 4] and meet.count("<li") == 3, "players who have posted are worth an ear before the cast", re.sub(r"<[^>]+>", " ", meet))
    php("perk_set(3, 'unnamed', '1');")
    hush = re.search(r"<section class='ew-meet'>.*?</section>", p.get("/feed.php")[2], re.S).group(0)
    check(re.findall(r"class='real'.*?who=(\d+)", hush) == ["4"], "but nobody who has asked not to be named", hush[:300])
    sql("DELETE FROM v3_perks WHERE perk = 'unnamed'")
    tk = re.search(r"name='tk' value='([^']+)'", meet).group(1)
    p.get("/feed.php", {"tk": tk, "do": "listen", "who": 3})
    meet = re.search(r"<section class='ew-meet'>.*?</section>", p.get("/feed.php")[2], re.S).group(0)
    check(re.findall(r"class='real'.*?who=(\d+)", meet) == ["4"], "until they are listened to", meet[:300])

    print("Who is here")
    sql(NOBODY)
    mark = lambda: re.search(r"href='usersonline\.php'.*?</a>", p.get("/hub.php?at=people")[2].split("class='hubs'")[1], re.S).group(0)  # noqa: E731
    check("<em" not in mark(), "alone, there is no mark on the entry for people online", mark())
    sql("DELETE FROM v4_chat_seen")
    chat = p.get("/chat.php")[2]
    side = chat.split("class='chat-here'>")[1].split("</ul>")[0]
    check("Only you" in side and "viewuser.php?u=2'" not in side and "chat-count'></span>" in chat, "and the chat does not name the reader to themselves", side)
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 60 WHERE userid = 3")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 7200 WHERE userid = 4")
    sql(f"UPDATE users SET laston = 0 WHERE userid IN ({', '.join(map(str, res))})")
    check(">1 here</em>" in mark(), "one other: one here", mark())
    side = p.get("/chat.php")[2].split("class='chat-here'>")[1].split("</ul>")[0]
    late = side.split("Lately about")[-1]
    check("u=3'" in late and "In the city" in late and "2 hours ago" in late and late.index("u=3'") < late.index("u=4'") and "(resident)" not in side, "the chat shows who has been about, and how long ago", side)
    q = Session(srv.base)
    q.login("player2", "playerpass2")
    q.get("/chat.php")
    chat = p.get("/chat.php")[2]
    side = chat.split("class='chat-here'>")[1].split("</ul>")[0]
    check("chat-count'>1</span>" in chat and "Only you" not in side and side.count("u=3'") == 1 and side.index("u=3'") < side.index("Lately about"), "somebody in the room is there once, and first", side)
    key = re.search(r"data-key='([^']+)'", chat).group(1)
    d = json.loads(p.get(f"/chat.php?after=0&room=all&key={key}&here=1")[2])
    check(d["here"]["count"] == 1 and "u=2'" not in d["here"]["html"], "and the page is kept up with the same", d["here"])

    print("Boards and races")
    sql("DELETE FROM v4_gym_members")
    gym = php("return array_key_first(MCC_GYMS);")
    for u, n in ((2, 3), (3, 5), (res[0], 900), (res[1], 800), (res[2], 700)):
        sql(f"INSERT INTO v4_gym_members (userid, gym, sessions, here) VALUES ({u}, '{gym}', {n}, 1)")
    got = php(f"return array_map(fn (array $r): array => [(int)$r['userid'], (int)$r['heads']], gym_board('{gym}'));")
    check([x[0] for x in got] == [3, 2] and got[0][1] == 2, "the board in the gym is players'", got)
    page = p.get("/track.php")[2]
    check(not BAD.search(page) and "0 runners" not in page, "no race says that it has 0 runners", re.findall(r"tk-cond'>.*?</p>", page))
    race = """$db->exec("DELETE FROM `v4_motor_duels`"); $db->exec('DELETE FROM `v4_motor_cars`'); $db->exec('UPDATE `users` SET `laston` = 0 WHERE `userid` <> 2'); $db->exec('UPDATE `users` SET `level` = 8, `money` = 100000');
        resident_car(%d, 8); resident_car(2, 8); $car = (int)$db->value('SELECT MAX(`id`) FROM `v4_motor_cars` WHERE `userid` = 2'); $db->exec('UPDATE `v4_motor_cars` SET `cond` = 95');
        $take = function (int $hours, int $other) use ($db, $car): bool {
            $db->exec("DELETE FROM `v4_motor_duels`"); $db->exec('UPDATE `v4_motor_cars` SET `duel` = 0');
            $db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [$other > 0 ? time() - $other : 0]);
            $id = $db->insert('v4_motor_duels', ['from_user' => 2, 'to_user' => 0, 'day' => date('Y-m-d'), 'course' => 1, 'stake' => 100, 'car' => $car, 'plan' => array_key_first(MCC_MOTORS_PLANS), 'expires' => time() + 86400 - $hours * 3600 - 60]);
            $db->exec('UPDATE `v4_motor_cars` SET `duel` = ? WHERE `id` = ?', [$id, $car]);
            $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [%d]);
            return resident_as($u, fn (): bool => $db->transaction(fn (): bool => resident_duels((int)$u['userid'], $u)));
        };
        return [$take(0, 0), $take(1, 0), $take(1, 7200), $take(11, 7200), $take(12, 7200), $take(1, 90000)];""" % (res[0], res[0])
    got = php(race)
    check(got == [False, True, False, False, True, True], "a player's open challenge waits twelve hours for other players, and one when there are none", got)

    print("Told apart, and easy to read")
    sql(f"INSERT INTO v4_notes (userid, about, text, colour, at) VALUES (2, 3, 'owes me a hat', 1, 1), (2, {res[0]}, 'saw it', 1, 2) ON DUPLICATE KEY UPDATE text = VALUES(text)")
    page = p.get("/notebook.php")[2]
    rows = re.findall(r"<li class='n\d (real|npc)'>(?:(?!</li>).)*?u=(\d+)'", page)
    check(not BAD.search(page) and rows == [("real", "3"), ("npc", str(res[0]))], "the black book marks who is a player", rows)
    sql(f"UPDATE users SET location = 1 WHERE userid NOT IN ({', '.join(map(str, res))})")
    sql(f"UPDATE users SET location = 2 WHERE userid IN ({', '.join(map(str, res))})")
    stops = re.findall(r"<small>([^<]*) there\. Level", p.get("/monorail.php")[2])
    check("4 residents" in stops and not any(re.search(r"\b0 players and", x) for x in stops), "a stop with residents and no player does not begin with a nought", stops)
    sql("UPDATE settings SET conf_value = CONCAT('midwinter:', UNIX_TIMESTAMP() + 86400) WHERE conf_name = 'engine_year'")
    sql("INSERT INTO settings (conf_name, conf_value) SELECT 'engine_year', CONCAT('midwinter:', UNIX_TIMESTAMP() + 86400) FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE conf_name = 'engine_year')")
    more = php("$out = []; for ($n = 0; $n < 6; $n++) { $out[] = resident_arrive(4 + $n); } $db->exec('UPDATE `users` SET `jail` = 0'); $db->exec('UPDATE `users` SET `jail` = 50, `level` = 90 WHERE `user_level` = 0'); $db->exec('UPDATE `users` SET `money` = 10, `crimexp` = 0 WHERE `userid` = 2'); return (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` = 0');")
    page = p.get("/jail.php")[2]
    rest = re.search(r"locked-rest'>([^<]*)", page)
    check(more == 10 and page.count("Sign for them, free") == 4 and rest and rest.group(1) == "And 6 more residents, in the other wings.", "while a signature gets anybody out, nobody is said to be out of reach", (more, rest and rest.group(1)))
    sql("UPDATE settings SET conf_value = 'none' WHERE conf_name = 'engine_year'")
    rest = re.search(r"locked-rest'>([^<]*)", p.get("/jail.php")[2])
    check(rest and "whom you could not get out either" in rest.group(1), "and at any other time they are", rest and rest.group(1))
    got = php("return array_map(fn (array $b): string => bounty_quote($b + ['reason' => '', 'reason_n' => 0, 'anonymous' => 0, 'username' => 'Tobias']), [[], ['anonymous' => 1], ['username' => null], ['reason' => 'mug', 'reason_n' => 5]]);")
    check(got[:3] == ["From Tobias.", "No reason given.", "No reason given."] and got[3].endswith(" Tobias"), "a price with no reason says who put it up, unless that is a secret", got)

    def lit(h):
        v = [int(h[i:i + 2], 16) / 255 for i in (1, 3, 5)]
        return sum(k * (x / 12.92 if x <= .03928 else ((x + .055) / 1.055) ** 2.4) for k, x in zip((.2126, .7152, .0722), v))

    for page, at, ground in (("bounties", ".poster q", "#EDE3CB"), ("stall", ".counter-top", "#74492A"), ("friendslist", ".fr-album", "#F1ECDF"), ("friendslist", ".fr-album", "#C6DAE6"), ("friendslist", ".fr-album", "#EFCFCB")):
        css = open(os.path.join(ROOT, "css", "page", page + ".css"), encoding="latin-1").read()
        ink = re.search(re.escape(at) + r" res-mark\{color:(#[0-9A-Fa-f]{6})", css)
        a, b = sorted((lit(ink.group(1)) if ink else 0, lit(ground)), reverse=True)
        check(ink and ground in css and (a + .05) / (b + .05) >= 4.5, f"the word resident can be read on {page}, {ground}", ink and round((a + .05) / (b + .05), 2))
    paper = open(os.path.join(ROOT, "css", "page", "newspaper.css"), encoding="latin-1").read()
    check(not re.search(r"\.npc\{[^}]*opacity", paper), "and nothing in the paper is faded")

print("all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
