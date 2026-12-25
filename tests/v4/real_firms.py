#!/usr/bin/env python3
"""LMCodes: a player at work in a company residents run: paid by the level they have, both ways and said once, a word of thanks, an owner who does not sell the place
from under them, what the pages say; the lists that keep what was asked of them; and what the minute reads.  python3 tests/v4/real_firms.py  (needs a fresh game from tools/dev/setup.php)"""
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


def words(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


def look(who, path):
    body = who.get(path)[2]
    n = re.search(r"(\d+) queries", body)
    if n and int(n.group(1)) > 24:                       # the first look of the week draws up the ladder and the slate
        body = who.get(path)[2]
        n = re.search(r"(\d+) queries", body)
    check(not BAD.search(body) and n is not None and int(n.group(1)) <= 24, f"{path}: sound, and within 24 queries", n.group(0) if n else body[-300:])
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def pays(level):
    return php(f"echo resident_post_wage('garage', 'mechanic', {level});")


def said(like="%"):
    return [r[0] for r in sql(f"SELECT evTEXT FROM events WHERE evUSER = {P1} AND evTEXT LIKE '{like}' ORDER BY evID")]


def wage():
    return one(f"SELECT wage FROM v4_firm_staff WHERE userid = {P1}")


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    P1 = int(one("SELECT userid FROM users WHERE username = 'player1'"))
    p1 = Session(srv.base)
    p1.login("player1", "playerpass1")
    php("for ($n = 0; $n < 40; $n++) { resident_arrive($n); }")
    sql("UPDATE users SET level = 40, hospital = 0, jail = 0 WHERE user_level = 0")
    F = int(php("echo resident_quietly(fn () => resident_firm_open('garage'));"))
    # an owner who minds the place, with money in the till; and no resident has any other business
    mind = f"$f = firm_get({F}); $f['till'] = 5000000; $f['st']['slack'] = 0; $f['st']['head'] = 60; resident_firm_card($f); firm_save($f);"
    php(mind)
    step = "$m = ['firm' => PHP_INT_MAX, 'means_day' => PHP_INT_MAX, 'firm_day' => PHP_INT_MAX]; $db->exec('UPDATE `v4_resident_means` SET `next` = 4000000000'); resident_firms_step($m); "

    print("Hired at the level they have")
    sql(f"UPDATE users SET level = 1, laston = UNIX_TIMESTAMP() WHERE userid = {P1}")
    one_, two, five = pays(1), pays(2), pays(5)
    check(int(one_) < int(two) < int(five), "the wage goes by the level", (one_, two, five))
    p1.form("/firms.php", {"do": "ask", "n": F, "post": "mechanic", "f": F, "x": "0"}, f"/firms.php?f={F}")
    check(one(f"SELECT wage FROM v4_firm_asks WHERE userid = {P1}") == one_, "asked for at level 1")
    sql(f"UPDATE users SET level = 2 WHERE userid = {P1}")
    b = words(look(p1, f"/firms.php?f={F}"))
    check(f"You have asked for a post Mechanic, ${int(two):,} a day" in b, "at level 2, before the answer, the page has the wage of level 2", b[-500:])
    check(f"You asked: Mechanic, ${int(two):,} a day" in words(look(p1, "/firms.php?t=post")), "and so has the list of what is on the table")
    sql(f"UPDATE v4_firm_asks SET at = at - 3600 WHERE userid = {P1}")
    out = php(step)
    check(wage() == two and len(said(f"You start at%${int(two):,} a day%")) == 1, "and that is what they are taken on at", (wage(), two, said(), out))

    print("And paid by it after that")
    b = words(look(p1, "/firms.php?t=post"))
    check("They pay by your level, and look at it once a day. Two days without a sign of you" in b, "the post says how it goes", b[:700])
    sql(f"UPDATE users SET level = 5 WHERE userid = {P1}")
    out = php(f"resident_firm_look({F});")
    check(wage() == five and len(said("%gone up in the world%")) == 1 and f"${int(five):,} a day from now on" in said("%gone up in the world%")[0], "the owner's next look puts it up, and says so", (wage(), five, said(), out))
    php(f"resident_firm_look({F}); resident_firm_look({F});")
    check(wage() == five and len(said("%from now on%")) == 1, "once: with nothing new to say, nothing is said", said())
    sql(f"UPDATE users SET level = 100 WHERE userid = {P1}")
    php(f"resident_firm_look({F});")
    check(wage() == php("echo min(MCC_FIRMS['garage']['posts']['mechanic'][4], (int)(ordinary_day(100) * MCC_RESIDENT_POST_PAY / 100));"), "never past a hired hand's wage", wage())
    n = len(said("%from now on%"))
    sql(f"UPDATE users SET level = 1 WHERE userid = {P1}")
    php(f"resident_firm_look({F});")
    check(wage() == one_ and len(said("%yours is not what it was%")) == 1 and len(said("%from now on%")) == n + 1, "somebody who begins again is paid as anybody there is, and told once", (wage(), said()))
    hands = sql(f"SELECT s.userid, s.wage, s.post FROM v4_firm_staff s INNER JOIN users u USING (userid) WHERE s.firm = {F} AND u.user_level = 0")
    check(all(w == php(f"echo MCC_FIRMS['garage']['posts']['{p}'][4];") for _, w, p in hands), "the residents there have what they had", hands)

    print("A word of thanks")
    def turn_done(ago, counted, won):
        sql(f"""INSERT INTO v4_firm_turns (userid, day, firm, kind, post, what, pick, won, does, mate, learned, counted, closed, at)
            VALUES ({P1}, {today} - {ago}, {F}, 'garage', 'mechanic', 'p0', 0, {won}, 'T2', '', '', '{counted}', 1, 1)""")
    today = int(php("echo firm_today();"))
    turn_done(1, "", 1)
    turn_done(2, "t", 0)
    php(f"resident_firm_look({F});")
    check(not said("%thank you for%"), "nobody is thanked for what did no good")
    turn_done(3, "T2", 1)
    turn_done(4, "T2", 1)
    cash = one(f"SELECT money FROM users WHERE userid = {P1}")
    php(f"resident_firm_look({F}); resident_firm_look({F});")
    check(len(said("%thank you for%")) == 1 and [list(r) for r in sql("SELECT day, thanks, purse FROM v4_firm_turns WHERE thanks > 0")] == [[str(today - 3), "1", "0"]],
          "the last good one is thanked for, one a week", sql("SELECT day, thanks, purse FROM v4_firm_turns"))
    check(one(f"SELECT money FROM users WHERE userid = {P1}") == cash, "with a word and no money")

    print("Nobody trades up over their head")
    # the keenest of them has it, in a city with room for every trade
    owner = php("$all = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` NOT IN (SELECT `owner` FROM `v4_firms` WHERE `owner` IS NOT NULL)'), 'userid')); usort($all, fn (int $a, int $b): int => resident_drive($b) <=> resident_drive($a)); echo $all[0];")
    sql(f"DELETE FROM v4_firm_staff WHERE userid = {owner}")
    sql(f"UPDATE v4_firms SET owner = {owner} WHERE id = {F}")
    out = php(f"""resident_means_keep(resident_means({owner}, 40)); $GLOBALS['mcc_resident_trades'] = ['here' => 10000, 'pull' => []]; $bad = 0; for ($i = 0; $i < 150 && !$bad; $i++) {{
        $db->exec('UPDATE `v4_firms` SET `opened` = ?, `stars` = 8, `size` = 1, `wa` = 0, `wb` = 0 WHERE `owner` = {owner}', [time() - 15 * 86400]);
        $db->exec('UPDATE `v4_resident_means` SET `saved` = 90000000, `at` = ? WHERE `userid` = {owner}', [time()]);
        $db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = {owner}');
        resident_quietly(fn () => resident_firm_think({owner})); $bad = (int)!empty(firm_get({F})['st']['down']); }} echo $bad;""")
    check(out == "0" and one(f"SELECT firm FROM v4_firm_staff WHERE userid = {P1}") == str(F), "an owner with money for something bigger keeps the place a player works in", out)
    php(f"$db->transaction(function () use ($db): void {{ $f = firm_get({F}, true); resident_firm_down($f, ''); firm_save($f); }});")
    b = words(look(p1, "/firms.php?t=post"))
    check("They close for good on" in b and "They pay by your level" not in b, "when one does close, the post says that too", b[:700])

    print("The lists keep what was asked of them")
    nav = lambda b: re.search(r"<nav class='tabs' aria-label='Companies'>(.*?)</nav>", b, re.S).group(1)
    b = nav(look(p1, "/firms.php?t=hiring&who=players&k=cart"))
    check(all(f"href='firms.php?t={t}&amp;k=cart&amp;who=players'" in b for t in ("hiring", "all", "sale")), "from one tab to the next", b)
    check("href='firms.php?t=trades'" in b and "href='firms.php?t=post'" in b, "but not to those that are no list")
    check("who=" not in nav(look(p1, "/firms.php")) and "k=" not in nav(look(p1, "/firms.php?t=trades&k=cart")), "and nothing is added that nobody asked for")

    print("The minute")
    php("resident_quietly(function () { for ($n = 0; $n < 8 && resident_firm_posts_free() < MCC_RESIDENT_POSTS_FREE; $n++) { resident_firm_open(); } });")
    # the count of residents is kept in mcc_resident_trades, so it was not made if that is not there
    got = php("$free = resident_firm_posts_free(); " + step.replace("PHP_INT_MAX, 'means_day'", "time() + 600, 'means_day'") + "echo json_encode([$free >= MCC_RESIDENT_POSTS_FREE, isset($GLOBALS['mcc_resident_trades'])]);")
    check(got == "[true,false]", "with posts to be had nobody counts the residents", got)
    r = one("SELECT r.userid FROM v4_residents r LEFT JOIN v3_stalls s USING (userid) WHERE r.state = 1 AND s.userid IS NULL LIMIT 1")
    got = php(f"""$GLOBALS['mcc_resident_here'] = 0; $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = {r}'); $u = $db->row('SELECT * FROM `users` WHERE `userid` = {r}');
        $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = {r}'); $db->insert('inventory', ['inv_itemid' => 1, 'inv_userid' => {r}, 'inv_qty' => 1]);
        echo json_encode([resident_stall($r, $u), (int)$db->value('SELECT COUNT(*) FROM `inventory` WHERE `inv_userid` = {r}')]);""")
    check(got == "[false,1]", "and a stall goes by the number there is already", got)

print(f"\n{failed} failed" if failed else "\nAll good.")
sys.exit(1 if failed else 0)
