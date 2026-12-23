#!/usr/bin/env python3
"""The city's secrets, through the real pages: every hunt from its first sign to its end, the three long mysteries, and everything that must be refused.

    python3 tests/v4/secrets.py        (needs a fresh game from tools/dev/setup.php)
"""
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def together(jobs):
    """run every job at the same moment and return what each gave back"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


BOOKS = r"""
$bad = []; $f = secret_files(); $bad = $f['bad']; $s = secret_state(2); $k = $f['keeps'];
$cities = array_fill_keys(range(1, 14), 1);
foreach ($f['finds'] as $id => $e) {
    [$at, $which] = explode(':', $e['at'], 2) + [1 => ''];
    if (!preg_match('/\[.+\]/', $e['pass']) || $e['body'] === '' || !isset(MCC_SECRET_PICS[$e['pic'] ?? '']) || strlen("f:{$id}") > 40) { $bad[] = "{$id}: shape"; }
    if (!in_array($at, ['map', 'line', 'page', 'paper', 'item', 'streets', 'cell', 'ward'], true) || ($at === 'map' && !isset(MCC_SECRET_MARKS[$e['sign'] ?? 'chalk']))) { $bad[] = "{$id}: place"; }
    if ($at === 'page' && (!city_page_exists($which) || in_array($which, MCC_SECRET_SILENT, true))) { $bad[] = "{$id}: {$which}"; }
    if ($at === 'streets' && $which !== '' && !isset(MCC_STREETS_DISTRICTS[$which])) { $bad[] = "{$id}: {$which}"; }
    if (isset($e['c']) && ($e['c'] < 1 || $e['c'] > 14)) { $bad[] = "{$id}: city"; }
    foreach (secret_gifts($e['gives'] ?? '') as [$g, $n]) {
        if (in_array($g, ['keep', ...MCC_SECRET_KINDS], true) ? !isset($k[$n]) : !in_array($g, ['map', 'exp', 'crystals', 'money', 'energy', 'brave', 'heat'], true) || abs((int)$n) > (MCC_SECRET_MOST[$g] ?? 0)) { $bad[] = "{$id}: gives {$g}:{$n}"; }
    }
}
foreach ($k as $id => $x) { if (!isset(MCC_SECRET_PICS[$x['pic']]) || !in_array($x['kind'], MCC_SECRET_KINDS, true) || ($x['kind'] === 'power') !== in_array($x['does'], MCC_SECRET_DOES, true)) { $bad[] = "keep {$id}"; } }
foreach ($f['hunts'] as $id => $h) { foreach (secret_check($id, $h, $cities, $k) as $b) { $bad[] = "{$id}: {$b}"; } }
$weeks = [];
for ($y = 2026; $y < 2030; $y++) { for ($w = 1; $w <= 52; $w++) {
    $id = sprintf('w%d-%02d', $y, $w); $h = secret_compose($id); $weeks[] = json_encode($h);
    foreach (secret_check($id, $h, $cities, $k) as $b) { $bad[] = "{$id}: {$b}"; }
} }
$forged = [];
for ($u = 2; $u < 60; $u++) { $forged[secret_forged($u)] = 1; }
echo json_encode(['finds' => count($f['finds']), 'hunts' => count($f['hunts']), 'cities' => count(array_unique(array_column($f['finds'], 'c'))), 'night' => count(secret_night_finds()), 'weeks' => count(array_unique($weeks)), 'forged' => count($forged), 'bad' => array_slice($bad, 0, 8)]);
"""

# the next time and place that a step of a hunt can be seen, found by nothing but the list that the game itself keeps
NEXT = r"""
$id = %r; $s = secret_state(2); $lv = (int)$db->value('SELECT level FROM users WHERE userid = 2'); $t0 = secret_now();
$h = secret_hunts($s)[$id]; $step = $s['threads'][$id]['step'] ?? 0; $n = count($h['steps']);
if ($step >= $n) { echo json_encode(['over' => true, 'done' => ($s['threads'][$id]['done'] ?? 0) > 0, 'ways' => array_keys($h['ways'])]); exit; }
for ($t = max($t0, $s['threads'][$id]['ready'] ?? 0); $t < $t0 + 30 * 86400; $t += 3600) {
    foreach (secret_list(2, $s, $lv, $t) as $c) {
        if ($c['k'] === "h:{$id}:{$step}" && secret_there($c, $c['c'] ?: 1, $t, 2)) {
            $ask = $h['steps'][$step]['ask'] ?? '';
            $v = secret_vars($id, $h, 2, $s['cities']);
            echo json_encode(['shift' => $t - time(), 'city' => $c['c'] ?: 1, 'mark' => secret_mark(2, $c['k'], $t), 't' => $c['t'], 'w' => $c['w'], 'kind' => strtok($ask, ':'), 'want' => $ask === '' ? '' : $v[trim(explode(':', $ask)[1], '{}')]['value']]); exit;
        }
    }
}
echo json_encode(['stuck' => $step]);
"""


def nxt(hunt):
    out = php(NEXT % hunt)
    try:
        return json.loads(out)
    except ValueError:
        return {"broken": out}


def shift(n):
    sql(f"UPDATE settings SET conf_value = '{n}' WHERE conf_name = 'engine_secrets_shift'; UPDATE settings SET conf_value = conf_value + 1 WHERE conf_name = 'engine_secrets_rev'")


def verf(page):
    m = re.search(r"<form action='secrets\.php'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def post(s, data, at=None):
    page = s.get("/" + (at or "secrets.php?at=" + data.get("at", "kept")))[2]
    return s.get("/secrets.php", dict(data, verf=verf(page)))[2]


def go(n):
    shift(n["shift"])
    sql(f"UPDATE users SET location = {n['city']} WHERE userid = 2")


def main():
    port = int(os.environ.get("MCC_TEST_PORT", 18990))
    with Server(port) as srv:
        s = Session(srv.base)                        # the first page makes the tables
        s.login("player1", "playerpass1")
        s.get("/index.php")
    b = php(BOOKS)
    b = json.loads(b) if b.startswith("{") else sys.exit(b[:1500])
    check(not b["bad"], "every find, keepsake and hunt in the files is whole, and every hunt tells before it asks", b["bad"])
    check(b["finds"] >= 120 and b["hunts"] >= 13 and b["cities"] >= 14 and b["night"] == 30, "at least 120 finds in 14 cities, 12 hunts and the ledger", b)
    check(b["weeks"] >= 200 and b["forged"] > 2, "four years of weekly cases, all fair and hardly two the same; which page is false differs by player", b)
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_secrets_shift', '0', 'int')")
    sql("UPDATE users SET level = 45, exp = 0, jail = 0, hospital = 0, location = 1 WHERE userid IN (2, 3, 4)")
    with Server(port) as srv:
        s, s3, admin = Session(srv.base), Session(srv.base), Session(srv.base)
        check(s.login("player1", "playerpass1")[0] and s3.login("player2", "playerpass2")[0] and admin.login("admin", "adminpass1")[0], "logged in")
        for x in (s, s3, admin):
            x.get("/index.php")

        # the first one, on the map
        page = s.get("/secrets.php")[2]
        check("Nothing written yet" in page, "an empty notebook says how it starts")
        page = s.get("/explore.php?see=map")[2]
        marks = re.findall(r"class='sc-sign' href='secrets\.php\?look=([0-9a-f]+)'", page)
        check(len(marks) >= 1 and "notebook</a> of things" not in page, "there is a mark on the map, and no word of a notebook yet")
        first = php("echo secret_mark(2, 'f:first', secret_now());")
        check(first in marks, "the first of them is always there", marks)
        look = s.get("/secrets.php?look=" + first)[2]
        check("Look closer" in look and "Four short strokes" not in look, "looking shows the thing, not what it says")
        check("Nobody here" in s3.get("/secrets.php?look=" + first)[2], "somebody else's mark is good for nothing")
        check("Nobody here" in s.get("/secrets.php?look=" + "0" * 20)[2] and "Nobody here" in s.get("/secrets.php?look=%3Cb%3E'")[2], "a made up mark is refused")
        s.get("/secrets.php", {"do": "take", "look": first})
        check(num("SELECT COUNT(*) FROM v4_secrets WHERE userid = 2") == 0, "nothing is found without the token")
        again = [Session(srv.base) for _ in range(3)]
        for x in again:
            x.login("player1", "playerpass1")
        tok = [(x, verf(x.get("/secrets.php?look=" + first)[2])) for x in again]
        r = together([lambda x=x, t=t: x.get("/secrets.php", {"do": "take", "look": first, "verf": t})[2] for x, t in tok])
        check(sum("Four short strokes" in p and "sc-new" in p for p in r) == 1 and num("SELECT COUNT(*) FROM v4_secrets WHERE userid = 2 AND what = 'f:first'") == 1 and num("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'secrets'") == 1, "three at once find it once")
        s = again[0]
        check("notebook</a> of things" in s.get("/explore.php")[2] and first not in s.get("/explore.php?see=map")[2], "it has gone from the map, and the notebook has a door")

        # what the other pages cost
        for p in ("gym.php", "bank.php"):
            shift(0)
            q = [int(re.search(r"(\d+) queries", s.get("/" + p)[2]).group(1)) for _ in range(3)]
            check(q[1] == q[2] and q[0] - q[1] <= 1, f"{p}: one query when the list is made, and none after", q)

        # the whole of every hunt that needs no map
        hunts = json.loads(php("echo json_encode(array_keys(array_filter(secret_files()['hunts'], fn ($h) => !isset($h['need']))));"))
        week = php("echo secret_week();")
        hunts.insert(0, week)
        ended, seen, wrongs, leaks, notes = [], {}, 0, [], []

        def walk(h):
            nonlocal wrongs
            for _ in range(16):
                n = nxt(h)
                if n.get("over"):
                    if not n["done"]:
                        page = post(s, {"do": "choose", "hunt": h, "way": n["ways"][0], "at": "hunts"}, "secrets.php?at=hunts")
                        if "sc-end" not in page:
                            return "no end"
                        post(s, {"do": "choose", "hunt": h, "way": n["ways"][-1], "at": "hunts"}, "secrets.php?at=hunts")
                    return "done"
                if "mark" not in n:
                    return n
                go(n)
                where = {"map": "explore.php?see=map", "paper": "newspaper.php"}.get(n["t"]) or (n["w"] if n["t"] == "page" else "")
                if where and n["t"] != "map":
                    seen.setdefault(n["t"], []).append(n["mark"] in s.get("/" + where)[2] or n["t"] == "page")
                look = s.get("/secrets.php?look=" + n["mark"])[2]
                if n["kind"]:
                    # the clue itself, without the drawing's coordinates and the form's tokens: three digits turn up in those, and in the page's clocks, by chance
                    body = re.search(r"<section class='sc-look'>.*?</section>", look, re.S)
                    clue = re.sub(r"value='[^']*'|<svg.*?</svg>", "", body.group(0) if body else "", flags=re.S)
                    if n["kind"] != "pick" and (clue == "" or n["want"] in clue):
                        leaks.append((h, n["want"], clue[:400]))
                    if wrongs == 0:
                        page = s.get("/secrets.php", {"do": "take", "look": n["mark"], "answer": "nonsense", "verf": verf(look)})[2]
                        wrongs += "Nothing gives" in page and nxt(h).get("mark") is not None
                        look = s.get("/secrets.php?look=" + n["mark"])[2]
                page = s.get("/secrets.php", {"do": "take", "look": n["mark"], "answer": n["want"], "verf": verf(look)})[2]
                if "sc-new" not in page or "Warning:" in page or "notice" in page.lower() and "LMCodes notice" in page:
                    return f"{n} {re.sub('<[^>]+>', ' ', page[page.find('Notebook'):])[:300]}"
            return "too long"

        for h in hunts:
            r = walk(h)
            ended.append(r == "done")
            if r != "done":
                notes.append((h, r))
        check(all(ended), f"all {len(hunts)} hunts, this week's among them, can be followed from the first sign to the end through the pages", notes)
        check(not leaks, "no page carries the answer to what it asks", leaks)
        check(wrongs == 1, "a wrong answer is told so, and costs nothing but a try")
        check(all(seen.get("paper", [False])), "what is in the paper is in the paper", seen)
        check(num("SELECT COUNT(*) FROM v4_secret_threads WHERE userid = 2 AND done > 0") == len(hunts) and num("SELECT COUNT(*) FROM v4_secret_keeps WHERE userid = 2") >= 12, "each is closed once, and leaves something to keep")
        last = num("SELECT MAX(GREATEST(post, done, ready)) FROM v4_secret_threads WHERE userid = 2")
        shift(last - num("SELECT UNIX_TIMESTAMP()") + 60)
        s.get("/gym.php"), s.get("/gym.php")
        letters = int(php("echo count(array_filter(secret_files()['hunts'], fn ($h) => !isset($h['need']) && reset($h['ends'])['later'] > 0));"))
        sent = num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%came for you by hand%'")
        check(sent == letters > 0 and num("SELECT COUNT(*) FROM v4_secret_threads WHERE userid = 2 AND post > 0") == 0, "the letters come days later, once each", (sent, letters))

        # the map
        shift(0)
        sql("DELETE FROM v4_secret_pieces")
        sql("INSERT INTO v4_secret_pieces VALUES (2, 1, 1), (2, 2, 5), (3, 3, 1)")
        post(s, {"do": "offer", "gives": 1, "wants": 3, "at": "map"}, "secrets.php?at=map")
        post(s, {"do": "offer", "gives": 1, "wants": 4, "at": "map"}, "secrets.php?at=map")
        offers = num("SELECT COUNT(*) FROM v4_secret_swaps WHERE state = 'open'")
        check(offers == 1 and num("SELECT COALESCE(SUM(qty), 0) FROM v4_secret_pieces WHERE userid = 2 AND piece = 1") == 0, "a piece that is offered is put by, and cannot be offered twice", offers)
        o = one("SELECT MAX(id) FROM v4_secret_swaps")
        b3 = Session(srv.base)
        b3.login("player2", "playerpass2")
        t1, t2, t3 = verf(s3.get("/secrets.php?at=map")[2]), verf(b3.get("/secrets.php?at=map")[2]), verf(s.get("/secrets.php?at=map")[2])
        together([lambda: s3.get("/secrets.php", {"do": "swap", "swap": o, "verf": t1}), lambda: b3.get("/secrets.php", {"do": "swap", "swap": o, "verf": t2}), lambda: s.get("/secrets.php", {"do": "back", "swap": o, "verf": t3})])
        got = (num("SELECT SUM(qty) FROM v4_secret_pieces WHERE piece = 1"), num("SELECT SUM(qty) FROM v4_secret_pieces WHERE piece = 3"), num("SELECT COUNT(*) FROM v4_secret_swaps WHERE state = 'open'"))
        check(got == (1, 1, 0), "taken twice and taken back at one moment: one of each piece still, in one hand each", got)
        post(s, {"do": "pedlar", "at": "map"}, "secrets.php?at=map")
        got = num("SELECT SUM(qty) FROM v4_secret_pieces WHERE userid = 2")
        check(num("SELECT qty FROM v4_secret_pieces WHERE userid = 2 AND piece = 2") == 2 and num("SELECT COUNT(*) FROM v4_secret_pieces WHERE userid = 2 AND qty > 0") >= 2, "the pedlar takes three spare ones and gives one that was missing", got)
        post(s, {"do": "paste", "at": "map"}, "secrets.php?at=map")
        check(num("SELECT COUNT(*) FROM v4_secret_keeps WHERE keep = 'survey'") == 0, "a map with holes cannot be pasted")
        sql("DELETE FROM v4_secret_pieces WHERE userid = 2")
        sql("INSERT INTO v4_secret_pieces VALUES " + ", ".join(f"(2, {i}, 1)" for i in range(1, 25)))
        post(s, {"do": "paste", "at": "map"}, "secrets.php?at=map")
        check(num("SELECT COUNT(*) FROM v4_secret_keeps WHERE userid = 2 AND keep = 'survey'") == 1 and num("SELECT SUM(qty) FROM v4_secret_pieces WHERE userid = 2") == 0, "a whole one can, and uses them up")
        money = num("SELECT money FROM users WHERE userid = 2")
        shift(last - num("SELECT UNIX_TIMESTAMP()") + 90000)
        r = walk("tally")
        paid = num("SELECT money FROM users WHERE userid = 2") - money
        day = int(float(php("echo phone_day(45);")))
        check(r == "done" and 0 < paid <= day * 0.1 + 1, "the map leads to the ledger, which pays a tenth of a day, once", (r, paid, day))

        # four wrong answers, on a player who is nowhere yet: put them at the door of the lamp's second lock
        sql("DELETE FROM v4_secret_threads WHERE userid = 2 AND hunt = 'lamp'")
        sql("INSERT INTO v4_secret_threads (userid, hunt, step, began, ready) VALUES (2, 'lamp', 2, 1, 1)")
        n = nxt("lamp")
        go(n)
        for i in range(5):
            page = s.get("/secrets.php?look=" + n["mark"])[2]
            if i < 4:
                s.get("/secrets.php", {"do": "take", "look": n["mark"], "answer": "000", "verf": verf(page)})
        check("wants to be left alone" in page, "after four wrong answers the lock is left alone for a while")
        t = verf(s.get("/secrets.php")[2])
        s.get("/secrets.php", {"do": "take", "look": n["mark"], "answer": n["want"], "verf": t})
        check(num("SELECT step FROM v4_secret_threads WHERE userid = 2 AND hunt = 'lamp'") == 2, "and even the right one waits")
        page = s.get("/secrets.php?at=hunts")[2]
        check("A thought, if you want one" in page, "somebody who has been stuck for long is offered a thought")

        # the night
        shift(0)
        sql("UPDATE users SET location = 1 WHERE userid = 2")
        night = json.loads(php("echo json_encode(['f' => array_keys(secret_night_finds()), 'x' => secret_forged(2), 'a' => array_map(fn ($q) => $q[1][$q[2]], secret_night()['asks'])]);"))
        sql("DELETE FROM v4_secrets WHERE userid = 2 AND what LIKE 'f:n%'")
        sql("INSERT INTO v4_secrets VALUES " + ", ".join(f"(2, 'f:{x}', 1, 1)" for x in night["f"][:8]))
        ans = {f"a[{i}]": a for i, a in enumerate(night["a"])}
        post(s, dict(ans, do="tell", at="night", false=night["x"]))
        check(num("SELECT COALESCE(told, 0) FROM v4_secret_book WHERE userid = 2") == 0, "the right answers are not enough without the finds")
        sql("INSERT IGNORE INTO v4_secrets VALUES " + ", ".join(f"(2, 'f:{x}', 1, 1)" for x in night["f"]))
        page = s.get("/secrets.php?at=night")[2]
        check("Write it down" in page and night["x"] not in re.sub(r"<option value='n\d+'", "", page), "with them, there is an account to give")
        post(s, {"do": "show", "at": "night", "to": "player2", "find": night["f"][0]}, "secrets.php?at=night")
        check(num("SELECT COUNT(*) FROM v4_secrets WHERE userid = 3") == 0, "a stranger to all this cannot be shown a page")
        sql("INSERT IGNORE INTO v4_secrets VALUES (3, 'f:first', 1, 1), (3, 'f:grocer', 1, 1), (3, 'f:lighter', 1, 1)")
        for x in night["f"][:3]:
            post(s, {"do": "show", "at": "night", "to": "player2", "find": x}, "secrets.php?at=night")
        check(num("SELECT COUNT(*) FROM v4_secrets WHERE userid = 3 AND what LIKE 'f:n%'") == 2, "two pages in a day can be shown, and no more")
        page = post(s, dict(ans, do="tell", at="night", false=next(x for x in night["f"] if x != night["x"])))
        check("All but one part" in page, "nearly right says how much holds up, and not which", page[page.find("outcome"):][:300])
        post(s, dict(ans, do="tell", at="night", false=night["x"]))
        check(num("SELECT told FROM v4_secret_book WHERE userid = 2") == 0, "one account in a day")
        sql("UPDATE v4_secret_book SET told_at = 1 WHERE userid = 2")
        page = post(s, dict(ans, do="tell", at="night", false=night["x"]))
        check("That is what happened" in page and num("SELECT COUNT(*) FROM v4_secret_keeps WHERE userid = 2 AND keep = 'ninth'") == 1 and "There was a ninth of November" in s3.get("/newspaper.php")[2], "the right one is right, and the paper prints a correction for everybody")

        # the last call
        ring = r"""$t = time(); $c = ['k' => 'c', 'c' => 0, 'f' => 0, 'h' => []]; for ($i = 0; $i < 400; $i++, $t += 900) { if (secret_there($c, 1, $t, %d)) { echo $t - time(), ' ', secret_mark(%d, 'c', $t); break; } }"""
        n, m = php(ring % (3, 3)).split()
        shift(n)
        page = s3.get("/secrets.php?look=" + m)[2]
        check("Answer it" in page, "a telephone rings", page[-300:])
        s3.get("/secrets.php", {"do": "take", "look": m, "verf": verf(page)})
        check(num("SELECT COUNT(*) FROM v4_secret_heard WHERE userid = 3") == 1, "whoever answers hears one word")
        words = int(php("echo count(secret_wall_words());"))
        right = php("echo (int)strrev(secret_number(2)) + secret_wall_adds();")
        other = php("echo (int)strrev(secret_number(3)) + secret_wall_adds();")
        shift(0)
        post(s, {"do": "ring", "answer": right, "at": "call"})
        check(num("SELECT rang FROM v4_secret_book WHERE userid = 2") == 0, "she cannot be rung before the message is all there")
        sql("INSERT IGNORE INTO v4_secret_wall VALUES " + ", ".join(f"({i}, 1)" for i in range(words)))
        sql("UPDATE settings SET conf_value = CONCAT(conf_value, 'w') WHERE conf_name = 'engine_secrets_news'")
        page = s.get("/secrets.php?at=call")[2]
        check("Ring her back" in page and not re.search(rf"\b{right}\b", re.sub(r"<[^>]*>", " ", page)), "then everybody can read it, and has a sum of their own to do")
        post(s, {"do": "ring", "answer": other, "at": "call"}, "secrets.php?at=call")
        check(num("SELECT rang FROM v4_secret_book WHERE userid = 2") == 0, "somebody else's answer does not work")
        sql("UPDATE v4_secret_book SET rang_at = 0 WHERE userid = 2")
        post(s, {"do": "ring", "answer": right, "at": "call"}, "secrets.php?at=call")
        check(num("SELECT rang FROM v4_secret_book WHERE userid = 2") > 0 and num("SELECT COUNT(*) FROM v4_secret_keeps WHERE userid = 2 AND keep = 'exchange'") == 1, "one's own does")

        # what is kept
        sql("INSERT IGNORE INTO v4_secret_keeps (userid, keep, at) VALUES (2, 'walkout', 1), (2, 'nerve', 1), (2, 'plainhat', 1)")
        sql("UPDATE v4_secret_keeps SET used = 0 WHERE userid = 2")
        sql("UPDATE users SET jail = 0 WHERE userid = 2")
        post(s, {"do": "use", "keep": "walkout"})
        check(num("SELECT used FROM v4_secret_keeps WHERE userid = 2 AND keep = 'walkout'") == 0, "a key is not wasted by somebody who is free")
        sql("UPDATE users SET jail = 30 WHERE userid = 2")
        toks = [(x, verf(x.get("/secrets.php?at=kept")[2])) for x in again]
        r = together([lambda x=x, t=t: x.get("/secrets.php", {"do": "use", "keep": "walkout", "verf": t})[2] for x, t in toks])
        check(num("SELECT jail FROM users WHERE userid = 2") == 0 and sum("It will not work again" in p for p in r) == 1, "it opens a cell, once")
        post(s, {"do": "use", "keep": "doctor' OR 1=1"})
        post(s, {"do": "wear", "keep": "plainhat"})
        check("<span>Wears " in s3.get("/viewuser.php?u=2")[2], "what is worn is on the profile")
        shelf = [x[0] for x in sql("SELECT keep FROM v4_secret_keeps WHERE userid = 2")]
        shelf = json.loads(php("echo json_encode(array_values(array_filter(json_decode('%s'), fn ($k) => (secret_files()['keeps'][$k]['kind'] ?? '') === 'shelf')));" % json.dumps(shelf)))
        for k in shelf[:4]:
            post(s, {"do": "wear", "keep": k})
        check(len(shelf) >= 4 and one("SELECT shelf FROM v4_secret_book WHERE userid = 2") == ",".join(shelf[:3]) and "On the shelf" in s.get("/home.php")[2], "three things stand on the shelf at home, and a fourth does not fit", shelf)
        post(s3, {"do": "wear", "keep": "plainhat"})
        check((one("SELECT worn FROM v4_secret_book WHERE userid = 3") or "") == "", "nobody can wear what they have not got")

        # the owner's own
        check("staff-form" not in s.get("/staff_secrets.php")[2] and "Write one" not in s.get("/staff_secrets.php")[2], "the staff page is for the owner")
        page = admin.get("/staff_secrets.php")[2]
        t = re.search(r"name='verf' value='([^']+)'", page).group(1)
        text = re.search(r"<textarea[^>]*>(.*?)</textarea>", page, re.S).group(1).replace("&#039;", "'").replace("&quot;", '"').replace("&gt;", ">").replace("&lt;", "<").replace("&amp;", "&")
        page = admin.get("/staff_secrets.php", {"do": "save", "text": text.replace('"{code|words}."', '"Never mind."'), "verf": t})[2]
        check("no earlier step has told" in page and num("SELECT COUNT(*) FROM v4_secret_hunts") == 0, "a hunt that asks what it never told is not let out", page[-500:])
        t = re.search(r"name='verf' value='([^']+)'", page).group(1)
        admin.get("/staff_secrets.php", {"do": "save", "text": text + "\n", "verf": t})
        t = re.search(r"name='verf' value='([^']+)'", admin.get("/staff_secrets.php")[2]).group(1)
        admin.get("/staff_secrets.php", {"do": "open", "id": "ferry", "verf": t})
        sql("UPDATE v4_secret_threads SET began = 1 WHERE userid = 2")
        r = walk("ferry")
        check(r == "done" and num("SELECT COUNT(*) FROM v4_secret_keeps WHERE userid = 2 AND keep = 'ferrybell'") == 1, "one that is fair goes out, and can be played to its end", r)

        for page in ("secrets.php", "secrets.php?at=hunts", "secrets.php?at=night", "secrets.php?at=map", "secrets.php?at=call", "secrets.php?at=kept", "explore.php", "explore.php?see=map", "streets.php", "newspaper.php"):
            body = s.get("/" + page)[2]
            q = int(re.search(r"(\d+) queries", body).group(1))
            check("Fatal" not in body and "Warning:" not in body and "LMCodes notice" not in body and q <= 24, f"{page} in {q} queries")
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
