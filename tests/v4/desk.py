#!/usr/bin/env python3
"""Staff's own tools (shared accounts, contests, the look of the game, health), the pages a player sees when there is no
page, and the installer from nothing to a running game.

    python3 tests/v4/desk.py

Needs a fresh game from tools/dev/setup.php. The installer is run in a copy of the game with a database of its own.
"""
import html
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import threading
import time

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
import gamelib  # noqa: E402
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18132))
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def setting(name):
    return one(f"SELECT conf_value FROM settings WHERE conf_name = '{name}'")


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, gamelib.ROOT], capture_output=True, text=True, cwd=gamelib.ROOT)
    return (r.stdout + r.stderr).strip()


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def text(page):
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", re.sub(r"<style.*?</style>", "", page, flags=re.S))))


def said(page):
    m = re.search(r"<section class='outcome.*?</section>", page, re.S)
    return text(m.group(0)) if m else ""


def login(srv, name, password):
    s = Session(srv.base)
    ok, why = s.login(name, password)
    if not ok:
        raise RuntimeError(f"{name} cannot log in: {why}")
    return s


def act(s, page, **post):
    """what the page's own form does; returns (what it said, the page)"""
    t = token(s.get("/" + page)[2])
    out = s.get("/" + page, dict(post, verf=t))[2]
    return said(out), out


def together(sessions, page, post):
    tokens = [token(s.get("/" + page)[2]) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(s.get("/" + page, dict(post, verf=t))[2])
    threads = [threading.Thread(target=go, args=x) for x in zip(sessions, tokens)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def permissions(srv, admin, player, clerk):
    """every page and every action, asked for directly by somebody who may not"""
    pages = {"staff_accounts.php": [{"do": "note", "who": "2,3", "text": "x"}, {"do": "household", "who": "2,3", "text": "x"}, {"do": "end", "house": "1"}],
             "staff_contests.php": [{"do": "make", "name": "Sneaky", "stat": "crimes", "ends": "2099-01-01T00:00", "money1": "5"}, {"do": "cancel", "id": "1", "sure": "1"}],
             "staff_look.php": [{"do": "save", "accent": "#6CC5E8", "mark": "", "welcome": "x"}, {"do": "preview", "accent": "#6CC5E8", "mark": "", "welcome": "x"}],
             "staff_health.php": [{"do": "faults"}, {"do": "slow"}, {"do": "joblog"}],
             "staff_crafting.php": [{"do": "save", "name": "x", "result_item": "1", "result_qty": "1", "part_item[]": "2", "part_qty[]": "1"}, {"do": "delete", "id": "1"}], "staff_ledger.php": []}
    count = lambda: [num(f"SELECT COUNT(*) FROM {t}") for t in ("v4_account_notes", "v4_households", "v4_contests", "v3_recipes", "stafflog")] + [setting("look_accent")]
    before, leaks = count(), []
    for page, posts in pages.items():
        for who, s in (("a player", player), ("staff without the right", clerk)):
            for post in [None] + posts:
                code, _, body = s.get("/" + page, None if post is None else dict(post, verf="x"))
                if code not in (200, 403) or "<form action='" + page in body or (who == "a player" and "Staff only" not in body):
                    leaks.append((who, page, post, code, text(body)[:200]))
    check(not leaks and count() == before, "no staff page or action answers somebody without its permission", leaks or (before, count()))
    for page, posts in pages.items():
        for post in posts:
            admin.get("/" + page, dict(post, verf="wrong"))
            admin.get("/" + page, post)
    check(count() == before, "without the page's own token nothing happens, even for an administrator", (before, count()))

    def menu(s):
        """the areas in the rail, and the pages in each: every link of the staff menu"""
        rail = re.search(r"<div class='staff-side rail'>.*?</div>", s.get("/staff.php")[2], re.S).group(0)
        areas = re.findall(r"href='(staff[^']*)'", rail)
        return " ".join([rail] + ["".join(re.findall(r"<nav class='desk-tabs'.*?</nav>", s.get("/" + html.unescape(a))[2], re.S)) for a in areas])
    links, theirs = menu(admin), menu(clerk)
    check(all(p in links for p in pages) and not any(p in theirs for p in pages if p != "staff_tickets.php"), "the staff menu shows each link to those who may use it, and to nobody else")
    guest = Session(srv.base)
    check(all(guest.get("/" + p)[0] in (301, 302) for p in list(pages) + ["contests.php"]), "somebody who is not logged in is sent to the login page")


def accounts(srv, admin, twin):
    now = int(time.time())
    check(num("SELECT COUNT(*) FROM v4_marks WHERE userid = 2") == 1 and re.fullmatch(r"[0-9a-f]{32}", one("SELECT mark FROM v4_marks WHERE userid = 2")), "a player's device is remembered once, as a fingerprint")
    check("Nothing stands out" in admin.get("/staff_accounts.php")[2], "the test players share only 127.0.0.1, which says nothing")
    sql("INSERT INTO v4_marks VALUES ('old', 2, 1, 1)")
    php("accounts_forget();")
    check(num("SELECT COUNT(*) FROM v4_marks WHERE mark = 'old'") == 0, "a device nobody has used for 90 days is forgotten")
    # one shared address is weak; a device and one-way gifts on top make it strong
    sql(f"UPDATE users SET lastip = '81.2.69.142', laston = {now} WHERE userid IN (2, 3)")
    page = admin.get("/staff_accounts.php")[2]
    check("Weak evidence" in page and "81.2.69.142" in page and "player3" not in page, "one shared address is weak evidence, and says which address")
    sql(f"REPLACE INTO v4_marks VALUES ('{'a' * 32}', 2, {now}, {now}), ('{'a' * 32}', 3, {now}, {now})")
    for i in range(6):
        sql(f"INSERT INTO cashxferlogs (cxFROM, cxTO, cxAMOUNT, cxTIME, cxFROMIP, cxTOIP) VALUES (3, 2, 1000, {now - i}, '81.2.69.142', '81.2.69.142')")
    page = admin.get("/staff_accounts.php")[2]
    said_ = text(page)
    check("Strong evidence" in page and "Played on the same device" in said_ and "6 gifts one way, from player2 to player1: $6,000. Nothing came back" in said_, "a device and one-way gifts make it strong, with the reasons in words", said_[-900:])
    sql(f"INSERT INTO cashxferlogs (cxFROM, cxTO, cxAMOUNT, cxTIME, cxFROMIP, cxTOIP) VALUES (2, 3, 1, {now}, 'a', 'b')")
    check("gifts one way" not in admin.get("/staff_accounts.php")[2], "gifts that come back are not one way")
    sql("DELETE FROM cashxferlogs WHERE cxFROM = 2")
    check(one("SELECT CONCAT(fedjail, mailban, forumban, money) FROM users WHERE userid = 3") == one("SELECT CONCAT(0, 0, 0, money) FROM users WHERE userid = 3"), "nothing is done to anybody")
    s, page = act(admin, "staff_accounts.php", do="note", who="2,3", text="<b>caf\xe9</b> twins?".encode("cp1252"))
    check("Note kept" in s and "<b>caf" not in page and "twins?" in page and one("SELECT text FROM v4_account_notes") == "&lt;b&gt;caf&#233;&lt;/b&gt; twins?", "a note is kept on both, and cannot carry markup", (s, one("SELECT text FROM v4_account_notes")))
    act(admin, "staff_accounts.php", do="note", who="2,3", text="<b>caf\xe9</b> twins?".encode("cp1252"))
    for who in ("2", "2,999999", "2,2", "2,3 OR 1=1", "2;3", ""):
        act(admin, "staff_accounts.php", do="note", who=who, text="no")
        act(admin, "staff_accounts.php", do="household", who=who, text="no")
    check(num("SELECT COUNT(*) FROM v4_account_notes") == 1 and num("SELECT COUNT(*) FROM v4_households") == 0, "the same note twice, and accounts that are not two real ones, are refused")
    out = together([admin, twin], "staff_accounts.php", {"do": "household", "who": "2,3", "text": "Two sisters"})
    check(num("SELECT COUNT(*) FROM v4_households") == 1 and sum("Marked as a household" in x for x in out) == 1, "two staff marking a household at once make one", [said(x) for x in out])
    page = admin.get("/staff_accounts.php")[2]
    check("Nothing stands out" in page and "Two sisters" in admin.get("/staff_accounts.php?tab=households")[2], "a household is not flagged again")
    sql(f"UPDATE users SET lastip = '81.2.69.142', laston = {now} WHERE userid = 4")
    page = admin.get("/staff_accounts.php")[2]
    check("player3" in page and "Weak evidence" in page and "same device" not in page, "but a stranger who joins them is")
    house = one("SELECT id FROM v4_households")
    s, _ = act(admin, "staff_accounts.php?tab=households", do="end", house=house)
    check("Household undone" in s and num("SELECT COUNT(*) FROM v4_household_members") == 0 and "Strong evidence" in admin.get("/staff_accounts.php")[2], "a household can be undone, and they are looked at again")
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%household%'") == 2 and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Left a note%'") == 1, "each of these is in the staff log")
    sql(f"UPDATE users SET lastip = '127.0.0.1'; DELETE FROM cashxferlogs; DELETE FROM v4_marks WHERE mark = '{'a' * 32}'")


def when(seconds):
    return php(f"echo date('Y-m-d\\TH:i', {int(time.time() + seconds)});")


def contests(srv, admin, twin, p1, p2):
    item = one("SELECT itmid FROM items ORDER BY itmid LIMIT 1")
    good = {"do": "make", "name": "The long weekend", "words": "Quiet hands.", "stat": "crimes", "starts": "", "ends": when(7200), "money1": "5000", "crystals1": "7", "item1": item, "qty1": "2", "money2": "1000"}
    for what, bad in {"no prize": {"money1": "", "crystals1": "", "item1": "0", "money2": ""}, "a gap in the prizes": {"money2": "", "money3": "5"}, "too much money": {"money1": "5000001"}, "a made-up counter": {"stat": "x' OR 1"}, "an item that is not there": {"item1": "99999"},
                      "a day that does not exist": {"ends": "2027-02-31T10:00"}, "ten minutes": {"ends": when(600)}, "forty days": {"ends": when(40 * 86400)}, "a start in the past": {"starts": when(-7200)}, "a name with markup": {"name": "<b>x</b>"}}.items():
        s, _ = act(admin, "staff_contests.php", **{**good, **bad})
        if num("SELECT COUNT(*) FROM v4_contests"):
            check(False, f"a contest with {what} is refused", s)
            sql("DELETE FROM v4_contests")
    check(num("SELECT COUNT(*) FROM v4_contests") == 0 and setting("engine_contests") == "", "ten kinds of nonsense are refused")
    check("Nothing is running" in p1.get("/contests.php")[2] and "A contest is on" not in p1.get("/index.php")[2], "with no contest the player page says so")
    out = together([admin, twin], "staff_contests.php", good)
    check(num("SELECT COUNT(*) FROM v4_contests") == 1 and sum("The contest is set" in x for x in out) == 1, "two staff setting the same contest at once make one", [said(x) for x in out])
    cid = one("SELECT id FROM v4_contests")
    page = p1.get("/contests.php")[2]
    check("The long weekend" in page and "$5,000, 7 gold and 2 x" in page and "The board is empty" in page and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'Contest on: The long weekend%'") == 1, "it is on the player page and on the Wire", text(page)[-700:])
    # scoring: only this counter, only now, and staff not at all. player2 gets to 5 first, player1 equals it later
    php("progress_add(3, 'crimes', 5); progress_add(3, 'gym', 50); progress_add(4, 'crimes', 1);")
    time.sleep(0.02)
    php("progress_add(2, 'crimes', 2); progress_add(2, 'crimes', 3); progress_add(1, 'crimes', 500);")
    rows = sql("SELECT userid, score, barred FROM v4_contest_scores ORDER BY userid")
    check(rows == [["1", "500", "1"], ["2", "5", "0"], ["3", "5", "0"], ["4", "1", "0"]], "the counter scores for those who move it, and staff are marked as out of it", rows)
    board = lambda s: re.findall(r"viewuser\.php\?u=(\d+)'", s.get(f"/contests.php?part=board&id={cid}")[2])
    check(board(p1) == ["3", "2", "4"], "on a tie whoever got there first is ahead, and staff are not on the board", board(p1))
    check("number 2</b>" in p1.get("/contests.php")[2] and "out in front" in p2.get("/contests.php")[2] and "staff cannot be placed" in admin.get("/contests.php")[2], "each sees their own place")
    queries = php("$set = get_site_settings(); $a = $db->num_queries; contest_count(2, 'gym', 1, 1); contest_scene([]); $b = $db->num_queries; echo $b - $a;")
    check(queries == "0", "a counter that is not in a contest costs nothing more", queries)
    # paid once: four logins open a page at the moment it is over
    money = lambda: {r[0]: (int(r[1]), int(r[2])) for r in sql("SELECT userid, money, crystals FROM users WHERE userid < 5")}
    had, bag = money(), num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 3 AND inv_itemid = {item}")
    past = int(time.time()) - 60
    sql(f"UPDATE v4_contests SET starts = {past - 7200}, ends = {past} WHERE id = {cid}; UPDATE settings SET conf_value = '{past + 5}' WHERE conf_name = 'engine_contest_due'; UPDATE settings SET conf_value = '{cid}:crimes:{past - 7200}:{past}' WHERE conf_name = 'engine_contests'")
    php("$set = get_site_settings(); progress_add(4, 'crimes', 99);")
    check(num(f"SELECT score FROM v4_contest_scores WHERE userid = 4 AND contest = {cid}") == 1, "what is done after the end does not count")
    gate = threading.Barrier(4)

    def visit(s):
        gate.wait()
        s.get("/index.php")
    threads = [threading.Thread(target=visit, args=(s,)) for s in (p1, p2, admin, twin)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    got = money()
    check(got["3"][0] - had["3"][0] == 5000 and got["3"][1] - had["3"][1] == 7 and num(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 3 AND inv_itemid = {item}") - bag == 2 and got["2"][0] - had["2"][0] == 1000,
          "four pages opened as it ends pay each prize once", (had, got))
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE page = 'contests.php' AND userid NOT IN (2, 3)") == 0 and sql("SELECT place, userid FROM v4_contest_wins ORDER BY place") == [["1", "3"], ["2", "2"]], "nobody else is paid, staff least of all")
    check(num("SELECT COUNT(*) FROM v3_ledger WHERE page = 'contests.php' AND userid = 3") == 2 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%long weekend%'") == 1 and setting("engine_contests") == "", "the ledger, the winner's events and the settings agree")
    php("contest_tick(time() + 900); contest_settle(%s, time() + 900);" % cid)
    check(money() == got, "settling it again does nothing")
    check("Won before" in p1.get("/contests.php")[2] and "player2" in p1.get("/contests.php")[2], "the winners stay on the page")
    # to come, started by the clock, called off
    s, _ = act(admin, "staff_contests.php", **{**good, "name": "Later", "starts": when(3600), "ends": when(9000)})
    php("$set = get_site_settings(); progress_add(2, 'crimes', 4);")
    later = one("SELECT id FROM v4_contests WHERE name = 'Later'")
    check("The contest is set" in s and "To come" in p1.get("/contests.php")[2] and num(f"SELECT COUNT(*) FROM v4_contest_scores WHERE contest = {later}") == 0, "one that has not started is shown, and does not count yet", s)
    sql(f"UPDATE v4_contests SET starts = {int(time.time()) - 5} WHERE id = {later}; UPDATE settings SET conf_value = '{int(time.time()) - 5}' WHERE conf_name = 'engine_contest_due'")
    p1.get("/index.php")
    check(num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE 'Contest on: Later%'") == 1 and "A contest is on" in p1.get("/index.php")[2], "it starts by itself, and the Wire says so")
    sql(f"INSERT INTO staff_roles (name, manage_contests) VALUES ('Bookie', 1); INSERT INTO users_roles (userid, staff_role) VALUES (4, LAST_INSERT_ID())")
    php("$set = get_site_settings(); progress_add(4, 'crimes', 4); progress_add(2, 'crimes', 1);")
    sql("DELETE FROM users_roles WHERE userid = 4")
    p1_board = re.findall(r"viewuser\.php\?u=(\d+)'", p1.get(f"/contests.php?part=board&id={later}")[2])
    check(p1_board == ["2"], "somebody who was staff while scoring stays out of it after they step down", p1_board)
    s, _ = act(admin, "staff_contests.php", do="cancel", id=later)
    check("Tick the box" in s and one(f"SELECT status FROM v4_contests WHERE id = {later}") == "open", "calling one off needs the box ticked")
    was = money()
    out = together([admin, twin], "staff_contests.php", {"do": "cancel", "id": later, "sure": "1"})
    check(sum("Called off" in said(x) for x in out) == 1 and one(f"SELECT status FROM v4_contests WHERE id = {later}") == "cancelled" and money() == was and num("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%Later has been called off%'") == 1, "called off by two at once, it is called off once and pays nobody", [said(x) for x in out])
    check(p1.get(f"/contests.php?part=board&id={later}")[0] == 410 and p1.get("/contests.php?part=board&id=x")[0] == 410, "there is no live board for one that is over")


def look(srv, admin, p1):
    worked = json.loads(php("""$out = [];
        $l = function ($h) { $v = 0; foreach ([[1, .2126], [3, .7152], [5, .0722]] as [$a, $w]) { $c = hexdec(substr($h, $a, 2)) / 255; $v += $w * ($c <= .04045 ? $c / 12.92 : pow(($c + .055) / 1.055, 2.4)); } return $v; };
        $k = fn ($a, $b) => (max($l($a), $l($b)) + .05) / (min($l($a), $l($b)) + .05);
        foreach (MCC_LOOK_ACCENTS as $h => $n) { $s = look_shades($h); $out[$h] = min($k($h, '#1D1D21'), $k($h, '#0B0B0D'), $k($s['on-gold'], $h), $k($s['acc3'], $s['acc-tint'])); } echo json_encode($out);"""))
    check(len(worked) == 10 and min(worked.values()) >= 4.5, "every colour offered can be read, worked out a second time", worked)
    base = {"do": "preview", "accent": "#6CC5E8", "own": "", "mark": "letters", "letters": "TW", "welcome": "Mind the <step>. It's caf\xe9 night.".encode("cp1252"), "login": "Down at 4 for an hour."}
    s, page = act(admin, "staff_look.php", **base)
    check("This is how it will look" in page and "--acc:#6CC5E8" in page and "Mind the &lt;step&gt;" in page and "Down at 4" in page and setting("look_accent") == "" and "--acc:#6CC5E8" not in p1.get("/index.php")[2], "a preview shows it all and saves nothing", s)
    m = re.search(r"<form[^>]*>(?:(?!</form>).)*value='save'.*?</form>", page, re.S)
    fields = {k: html.unescape(v) for k, v in re.findall(r"name='(\w+)' value='([^']*)'", m.group(0))} if m else {}
    out = admin.get("/staff_look.php", {k: v.encode("latin-1") for k, v in fields.items()})[2]
    front = Session(srv.base).get("/login.php")[2]
    check("new coat" in said(out) and "--acc:#6CC5E8" in p1.get("/index.php")[2] and re.search(r"brand-mark.>TW<", p1.get("/index.php")[2]) and "--acc:#6CC5E8" in front and "Mind the &lt;step&gt;. It&#039;s caf&#233; night." in front and "Down at 4 for an hour." in front and "class='brand-mark'>TW<" in front, "what the preview's button sends is saved, and players and visitors see it", (said(out), fields, ["--acc:#6CC5E8" in p1.get("/index.php")[2], "class='brand-mark'>TW<" in p1.get("/index.php")[2], "--acc:#6CC5E8" in front, re.findall(r"auth-(?:about|notice).{0,200}", front)]))
    kept = (setting("look_accent"), setting("look_mark"), setting("game_description"))
    for what, bad in {"a dark colour": {"accent": "own", "own": "#7A1010"}, "black": {"accent": "own", "own": "000"}, "no colour": {"accent": "own", "own": "red;}body{display:none"}, "three letters": {"letters": "ABC"}, "markup for a mark": {"letters": "<b"}, "a drawing that is not there": {"mark": "icon:../../x"},
                      "no welcome": {"welcome": " "}, "a long login message": {"login": "x" * 301}}.items():
        s, _ = act(admin, "staff_look.php", **{**base, "do": "save", **bad})
        if (setting("look_accent"), setting("look_mark"), setting("game_description")) != kept or "new coat" in s:
            check(False, f"{what} is refused", s)
    s, page = act(admin, "staff_look.php", **{**base, "do": "save", "accent": "own", "own": "#7A1010"})
    check("too dark to read" in s and "to 1" in s and "#7A1010" in page, "an unreadable colour is refused with its contrast, and what was typed is kept", s)
    sql("UPDATE settings SET conf_value = '#000000' WHERE conf_name = 'look_accent'")
    check("--acc:#000000" not in p1.get("/index.php")[2], "an unreadable colour put in the database by hand is not used")
    sql("UPDATE settings SET conf_value = '</style><script>1</script>' WHERE conf_name IN ('look_accent', 'look_mark')")
    check("<script>1</script>" not in p1.get("/index.php")[2], "nor can anything there break out of the page")
    s, _ = act(admin, "staff_look.php", **{**base, "do": "save", "accent": "#E3B53A", "mark": "", "login": ""})
    check(setting("look_accent") == "" and "<style>:root" not in p1.get("/index.php")[2], "the game's own gold adds nothing to the page", (setting("look_accent"), s))
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Changed the look of the game%'") == 2, "each change is in the staff log")


def health(srv, admin, p1):
    # a page that breaks: what the player sees, and what staff see
    sql("RENAME TABLE v4_contests TO v4_contests_away")
    code, _, body = p1.get("/contests.php")
    sql("RENAME TABLE v4_contests_away TO v4_contests")
    ref = one("SELECT ref FROM v4_faults ORDER BY last_at DESC LIMIT 1") or "none"
    check(code == 500 and "Critical Error" in body and ref in body and not re.search(r"v4_contests|SELECT|\.php:|/engine/|mysqli", body), "when a page breaks, the player gets a reference and no detail", text(body))
    page = admin.get("/staff_health.php")[2]
    check(ref in page and "v4_contests" in page and "Broken pages" in page, "staff see what broke, by the same reference")
    # the city's own work breaks while somebody has a page open: it is not their page that suffers
    sql("RENAME TABLE v4_wanted TO v4_wanted_away, v4_dirt_asks TO v4_dirt_asks_away")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name IN ('engine_city_due', 'engine_dirt_due')")
    code, _, body = p1.get("/gym.php")
    sql("RENAME TABLE v4_wanted_away TO v4_wanted, v4_dirt_asks_away TO v4_dirt_asks")
    kept = [x[0] for x in sql("SELECT what FROM v4_faults WHERE page = 'gym.php'")]
    check(code == 200 and "Critical Error" not in body and 'class="foot"' in body and any("v4_wanted" in x for x in kept) and any("v4_dirt_asks" in x for x in kept), "work behind a page can break without the page, and staff still hear of each part", (code, kept))
    sql("UPDATE cron_times SET last_run = NOW() - INTERVAL 9 DAY WHERE name = 'day-1'; UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    sql("INSERT INTO v4_slow VALUES ('gym.php', 2, 5000, 3000, 40, UNIX_TIMESTAMP()); INSERT INTO logs_cron_fails (cron, method, message) VALUES ('day-1', 'x', 'It <i>fell</i> over')")
    page = text(admin.get("/staff_health.php")[2])
    check("Overdue: every day" in page and "crontab" in page and "It fell over" in page and "gym.php" in page and "3.0 s" in page, "a late job, a failed one and a slow page are named, with what to do", [x in page for x in ("Overdue: every day", "crontab", "It fell over", "gym.php", "3.0 s")])
    check("cannot tell whether anybody backs it up" in page and ("MariaDB" in page or "MySQL" in page) and (lambda m: m and m[1] == m[2])(re.search(r"Database step (\d+) of (\d+)", page)), "it says what it cannot know about backups, and which versions run")
    r = php("""$d = sys_get_temp_dir() . '/mcc-desk-' . getmypid(); mkdir($d); $_CONFIG['backup_dir'] = $d; $o = [health_backups()['state']];
        file_put_contents("$d/a.sql", str_repeat('x', 5000)); $o[] = health_backups()['state']; touch("$d/a.sql", time() - 5 * 86400); $o[] = health_backups()['says'];
        file_put_contents("$d/b.sql", ''); $o[] = health_backups()['says']; array_map('unlink', glob("$d/*")); rmdir($d); $o[] = health_backups()['state']; $_CONFIG['backup_dir'] = getcwd() . '/css'; $o[] = health_backups()['says']; echo implode('|', $o);""")
    check(re.match(r"bad\|ok\|The newest backup is 5 days old\.\|The newest backup is all but empty.*\|bad\|Backups are kept inside", r), "given the folder, it knows a good backup from an old, empty, missing or public one", r)
    for do in ("faults", "slow"):
        act(admin, "staff_health.php", do=do)
    act(admin, "staff_health.php", do="everything")
    check(num("SELECT COUNT(*) FROM v4_faults") + num("SELECT COUNT(*) FROM v4_slow") == 0 and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Cleared%'") == 2, "the lists can be cleared, and it is logged")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'use_timestamps_over_crons'; UPDATE cron_times SET last_run = NOW(); UPDATE logs_cron_fails SET handled = 1")


def refusals(srv, admin, p1, p2):
    page = p1.get("/staff.php")[2]
    check("Staff only" in page and "Big Shoulders" in page and p1.get("/staff.php")[0] == 403, "a player who tries the staff door is told so on a whole page")
    out = admin.get("/staff_tickets.php?id=999")[2]
    check("no ticket with that number" in out, "a ticket that is not there is refused politely")
    sql("UPDATE users SET fedjail = 1 WHERE userid = 3; INSERT INTO fedjail (fed_userid, fed_days, fed_jailedby, fed_reason) VALUES (3, 5, 1, '<b>multiple</b> accounts')")
    page = p2.get("/index.php")[2]
    check("<main class='page'>" in page and "<b>multiple" not in page and "multiple" in page and "5" in text(page), "somebody in federal jail reads why and for how long, and it cannot carry markup", text(page))
    sql("UPDATE users SET fedjail = 0 WHERE userid = 3; DELETE FROM fedjail")
    check(p2.get("/index.php")[0] == 200 and "Staff have locked you up" not in p2.get("/index.php")[2], "and gets back in when it is over", text(p2.get("/index.php")[2])[-600:])
    ban = os.path.join(gamelib.ROOT, "ipbans", "127.0.0.1")
    os.makedirs(os.path.dirname(ban), exist_ok=True)
    open(ban, "w").close()
    try:
        front, inside = Session(srv.base).get("/login.php"), p1.get("/index.php")
        check(front[0] == 403 and "barred" in front[2] and "<form" not in front[2] and inside[0] == 403 and "<main class='page'>" in inside[2], "a banned address gets a page that says so, at the door and inside", (front[0], inside[0], text(inside[2])[:300]))
    finally:
        os.remove(ban)
    sql("INSERT INTO v3_tickets (id, userid, topic, subject, status, opened, updated) VALUES (77, 2, 'bug', 'Stuck', 'waiting', 1, 1); INSERT INTO v3_ticket_posts (ticket, author, staff, at, text) VALUES (77, 2, 0, 1, '<i>help</i>')")
    out = together([admin, login(srv, "admin", "adminpass1")], "staff_tickets.php?id=77", {"do": "reply", "text": "Looking now."})
    check(num("SELECT COUNT(*) FROM v3_ticket_posts WHERE ticket = 77") == 2 and "<i>help" not in out[0] and "&lt;i&gt;help&lt;/i&gt;" in out[0], "the same reply from two logins at once is sent once, and staff read exactly what the player typed")


def installer(c):
    db = c["database"] + "_inst"
    cwd = gamelib.ROOT
    run = lambda q: subprocess.run([shutil.which("mariadb") or "mysql", "-h", c["hostname"], "-u", c["username"], f"-p{c['password']}", "-N", "-B", "-e", q], capture_output=True, text=True).stdout.strip()
    run(f"DROP DATABASE IF EXISTS `{db}`; CREATE DATABASE `{db}`; CREATE TABLE `{db}`.`shopping_list` (`a` INT); INSERT INTO `{db}`.`shopping_list` VALUES (7)")
    tables = lambda: run(f"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = '{db}'")
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        port = s.getsockname()[1]
    with tempfile.TemporaryDirectory(prefix="mcc-desk-") as base:
        copy = os.path.join(base, "game")
        shutil.copytree(HERE, copy, ignore=shutil.ignore_patterns(".git", "config.php", "installer.lock", "__pycache__", ".smoke-server.log"))
        there = lambda f: os.path.exists(os.path.join(copy, f))
        gamelib.ROOT = copy
        # a page of the game stops an upgrade after some seconds, for the next one to go on. The installer has no next page, so it sees it through however slow
        # the server is: here every page would stop at once
        steps = os.path.join(copy, "engine", "Schema.php")
        with open(steps, encoding="latin-1", newline="") as f:
            patient = f.read()
        check("MCC_SCHEMA_PAGE = 15.0;" in patient, "a page of the game stops an upgrade in time")
        with open(steps, "w", encoding="latin-1", newline="") as f:
            f.write(patient.replace("MCC_SCHEMA_PAGE = 15.0;", "MCC_SCHEMA_PAGE = -1.0;"))
        try:
            with Server(port) as srv:
                s = Session(srv.base)
                code, _, page = s.get("/login.php")
                check(code == 503 and "Not open yet" in page and "installer.php" in page, "a game that is not set up says so, and where to do it", (code, text(page)))
                code, _, page = s.get("/index.php")
                check(code == 503 and "Not open yet" in page and "installer.php" in page, "and so does its front door, to somebody not logged in", (code, text(page)))
                page = s.get("/installer.php")[2]
                check("The game may write in its own folder" in page and "code=config" in page and "css/installer.css" in page and s.get("/art.php?k=city&id=1")[0] == 200 and "http" not in re.sub(r"<style.*?</style>", "", page), "the first step looks at the server and asks nothing of any other")
                page = s.get("/installer.php?code=config")[2]
                good = {"hostname": c["hostname"], "username": c["username"], "password": c["password"], "database": db, "game_name": "Harbour Nights", "game_owner": "Owner", "game_description": "It's <b>late</b>.", "paypal": "", "a_username": "Boss", "a_password": "long enough",
                        "a_cpassword": "long enough", "a_email": "boss@example.test", "gender": "Female", "world": "1", "jobs": "pages"}
                check(set(good) <= set(re.findall(r"name='(\w+)'", page)), "the form asks for all of it", set(good) - set(re.findall(r"name='(\w+)'", page)))
                go = lambda **x: s.get("/installer.php?code=install", {**good, **x}, gamelib.INSTALL)[2]
                page = go(a_email="nope", a_password="short", game_name="<b>", paypal="x")
                check(page.count("class='wrong'") == 4 and "4 things need" in page and "value='Owner'" in page and c["password"] not in page and "value='short'" not in page and tables() == "1", "mistakes are shown beside their fields, nothing typed is lost but the passwords, and nothing is made", text(page)[:900])
                check("does not know that user and password" in go(password="wrong") and "the database said" not in go(database=db + "_none").lower() and not there("config.php"), "a wrong password for the database is said in words")
                run(f"CREATE TABLE `{db}`.`users` (`keep` INT)")
                page = go()
                check("already has tables" in page and tables() == "2" and not there("config.php"), "a database with a game in it is refused and left alone", text(page)[:600])
                run(f"DROP TABLE `{db}`.`users`")
                dump = os.path.join(copy, "dbdata.sql")
                whole = open(dump, encoding="latin-1").read()
                open(dump, "w", encoding="latin-1").write(whole + "\nINSERT INTO `nowhere` VALUES (1);\n")
                page = go()
                check("stopped part of the way" in page and "nowhere" in page and tables() == "1" and run(f"SELECT a FROM `{db}`.shopping_list") == "7" and not there("config.php") and c["password"] not in page, "when it fails half way it takes out what it made, only that, and says so", (tables(), text(page)[:600]))
                open(dump, "w", encoding="latin-1").write(whole)
                pages, gate = [], threading.Barrier(2)

                def press():
                    gate.wait()
                    pages.append(Session(srv.base).get("/installer.php?code=install", good, gamelib.INSTALL)[2])
                threads = [threading.Thread(target=press) for _ in range(2)]
                [t.start() for t in threads]
                [t.join() for t in threads]
                done = [p for p in pages if "Installation Complete" in p]
                check(len(done) == 1 and re.search(r"\d+ crimes", done[0]) and "Not built" not in done[0] and run(f"SELECT COUNT(*) FROM `{db}`.users WHERE username = 'Boss'") == "1", "the button pressed twice installs one game, with its city", [text(p)[:300] for p in pages])
                check(there("config.php") and not there("installer.php") and not there("installer_head.php") and c["password"] not in "".join(pages), "it writes config.php, and takes itself away")
                shutil.copy(os.path.join(HERE, "installer.php"), copy)
                shutil.copy(os.path.join(HERE, "installer_head.php"), copy)
                shutil.copy(os.path.join(HERE, "installer_foot.php"), copy)
                code, _, page = s.get("/installer.php?code=install", {**good, "database": db})
                check(code == 403 and "Already installed" in page and run(f"SELECT COUNT(*) FROM `{db}`.users WHERE username = 'Boss'") == "1", "put back, it will not touch the game that is there")
                front = s.get("/login.php")[2]
                check("Harbour Nights" in front and "It&#039;s late." in front, "the front page has the name and the welcome text")
                boss = Session(srv.base)
                ok, why = boss.login("Boss", "long enough")
                pages = {p: boss.get("/" + p) for p in ("index.php", "criminal.php", "explore.php", "staff.php", "staff_look.php", "staff_health.php")}
                check(ok and all(x[0] == 200 and "Critical Error" not in x[2] for x in pages.values()) and "Switchboard" in pages["staff.php"][2] and "Look of the game" in pages["staff_look.php"][2], "the owner logs in, plays, and has the staff panel", (why, {k: v[0] for k, v in pages.items()}))
                check(run(f"SELECT conf_value FROM `{db}`.settings WHERE conf_name = 'use_timestamps_over_crons'") == "1", "the clock is wound by visitors, as chosen")
        finally:
            gamelib.ROOT = cwd
            run(f"DROP DATABASE IF EXISTS `{db}`")


def halfway(p1):
    print("Half way through an update")
    at = setting("engine_schema")
    check(num(f"SELECT {at} >= 100") == 1 and num("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'v4_firms'") == 1, "a new game has every table before anybody visits")
    had = setting("engine_schema_steps")
    sql(f"UPDATE settings SET conf_value = '{had.rsplit(',', 1)[0]}' WHERE conf_name = 'engine_schema_steps'")
    busy = threading.Thread(target=sql, args=("SELECT GET_LOCK(CONCAT('mcc_schema_', LEFT(MD5(DATABASE()), 16)), 1); SELECT SLEEP(23)",))      # somebody else is doing it, slowly
    busy.start()
    time.sleep(1)
    code, _, page = p1.get("/index.php")[:3]
    sql(f"UPDATE settings SET conf_value = '{had}' WHERE conf_name = 'engine_schema_steps'")
    busy.join()
    check(code == 503 and "Nearly ready" in page, "a visitor who arrives while it is being updated is asked to wait, not let into half a game", (code, text(page)[:200]))
    check(p1.get("/index.php")[0] == 200, "and is let in when it is done")
    sql(f"UPDATE settings SET conf_value = '{','.join(n for n in had.split(',') if n != '58')}' WHERE conf_name = 'engine_schema_steps'")
    p1.get("/index.php")
    check(setting("engine_schema_steps") == had and setting("engine_schema") == at, "a step that arrives late, numbered below ones already done, is done too", setting("engine_schema_steps"))


def main():
    with Server(PORT) as srv:
        p1 = login(srv, "player1", "playerpass1")
        p1.get("/index.php")
        p2, p3 = login(srv, "player2", "playerpass2"), login(srv, "player3", "playerpass3")
        p2.get("/index.php")
        admin, twin = login(srv, "admin", "adminpass1"), login(srv, "admin", "adminpass1")
        sql("INSERT INTO staff_roles (name, manage_polls) VALUES ('Clerk', 1); INSERT INTO users_roles (userid, staff_role) VALUES (4, LAST_INSERT_ID())")
        halfway(p1)
        permissions(srv, admin, p1, p3)
        sql("DELETE FROM users_roles WHERE userid = 4")
        accounts(srv, admin, twin)
        contests(srv, admin, twin, p1, p2)
        look(srv, admin, p1)
        health(srv, admin, p1)
        refusals(srv, admin, p1, p2)
    installer(gamelib.config())
    print("\nAll good." if not failed else f"\n{failed} failed.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
