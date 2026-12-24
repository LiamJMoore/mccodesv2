#!/usr/bin/env python3
"""The part of the menu that follows the player: what is going on, what is theirs by its own name, and what they could start."""
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"
SLOT = f"(({NOW} - 1767225600) DIV 7200)"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1500]}"))
    failed += 0 if ok else 1


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def put(table, **row):
    """a row with every column that has no default filled in: numbers with 0, words with '' """
    for name, kind, null, _, default, extra in sql(f"SHOW COLUMNS FROM `{table}`"):
        if name not in row and null == "NO" and default == "NULL" and "auto_increment" not in extra:
            enum = re.match(r"enum\('([^']*)'", kind)
            row[name] = repr(enum.group(1)) if enum else "'2026-01-01'" if kind == "date" else "0" if re.match(r"(tiny|small|medium|big)?int", kind) else "''"
    sql(f"REPLACE INTO `{table}` ({', '.join(f'`{k}`' for k in row)}) VALUES ({', '.join(str(v) for v in row.values())})")


MINE = "/hub.php?at=mine"


def nav(body):
    """the menu: {heading: [(href, words, badge)]}"""
    out, part = {}, ""
    for title, href, inner in re.findall(r"<b>([^<]+)</b>|<a href='([^']*)' class='nav-a[^']*'[^>]*>(.*?)</a>", body.split('<nav class="side-nav">')[1].split("</nav>")[0], re.S):
        if title:
            part = title
            continue
        words, badge = re.search(r"<span>(.*?)</span>", inner), re.search(r"nav-badge'>(.*?)</em>", inner)
        out.setdefault(part, []).append((href, words.group(1) if words else "", badge.group(1) if badge else ""))
    return out


def group(body, name):
    """one part of hub.php?at=mine: {href: (words, mark, hot, what it is for)}, or None if it is not there"""
    m = re.search(rf"<section class='hub'[^>]*><h4>{name}</h4>(.*?)</section>", body, re.S)
    if not m:
        return None
    out = {}
    for href, inner in re.findall(r"<li><a href='([^']*)'>(.*?)</a>", m.group(1), re.S):
        words, mark = re.search(r"<b>(.*?)</b><small>(.*?)</small>", inner), re.search(r"<em class='([^']*)'>(.*?)</em>", inner)
        out[href] = (words.group(1), mark.group(2) if mark else "", bool(mark and "hot" in mark.group(1)), words.group(2))
    return out


def everything(u=2):
    """player u has one of each, and one of each is under way"""
    put("gangs", gangID=77, gangNAME="'The <b>Red</b> Hand'", gangPREF="'RH'", gangPRESIDENT=u)
    put("v4_gang", gang=77, emblem="'shield-0-0-0'")
    sql(f"UPDATE users SET gang = 77, level = 20 WHERE userid = {u}")
    nasty = "'Ann <i>&</i> \\'Co\\''"
    put("v4_firms", id=901, owner=u, name=nasty, kind="'news'", state="'open'", **{"class": 1})
    put("v4_firms", id=902, owner=4, name="'Someone Else Ltd'", kind="'news'", state="'open'", was=902, **{"class": 1})
    put("v4_firm_staff", userid=u, firm=902)
    put("v4_clubs", userid=u, name=nasty, name_key="'annco'", day="CURDATE()")
    put("v4_outfit", userid=u, hired_from="'x'", name="'Jo'")
    put("v4_outfit", userid=u, hired_from="'y'", name="'Al'")
    put("v4_islands", userid=u, name="'A Very Long Name For An Island'")
    put("v4_lofts", userid=u, name="'<u>Top</u> Floor'", opened=NOW)
    put("v3_pets", userid=u, name="'<s>Rex</s>'", type="'dog'", last_fed=NOW)
    put("v4_families", userid=u, name="'O\\'Hara'")
    put("v3_stalls", userid=u, name="'Odds <b>&</b> Ends'")
    put("v3_vehicles", userid=u, vehicle="'car'")
    put("v4_motor_cars", userid=u, model="'x'")
    put("v4_port_boats", userid=u, type="'x'", name="'Little <b>Nell</b>'")
    put("v4_hunters", userid=u, licence=f"{NOW} + 432000 + 60")
    put("v4_corner_fighters", userid=u, state="'own'", first="'Kid'")
    put("v4_blocks", id=901, city=1, userid=u)
    put("v3_stock_holdings", userid=u, stock=1, shares=5)
    put("v4_guard_men", userid=u, name="'Al'", grade=1)
    put("v4_coin_held", userid=u, coin=1, cold=5)
    put("v4_track_horses", id=901, name="'Grey <b>Day</b>'", owner=u, state="'in'")


def busy(u=2):
    put("v4_rail_crew", train=f"{SLOT} + 1", userid=u, side="'g'")
    put("v4_gang_ops", id=901, gang=77, plan="'x'", name="'x'", state="'night'", at=f"{NOW} + 600", log="'[]'")
    put("v4_op_crew", op=901, seat=1, userid=u, since=NOW)
    put("v4_nw_jobs", id=901, killer=u, state="'work'", ready_at=NOW, until=f"{NOW} + 36000 + 60", day="CURDATE()")
    put("v4_scores", id=901, leader=u, state="'plan'", touched=NOW)
    put("v4_score_players", userid=u, score=901)
    put("v4_draft_runs", userid=u, state="'on'")
    put("v4_funny", userid=u, hand="'five'", notes=40, run_n=0)
    for i in (1, 2, 3):
        put("v4_dirt", id=900 + i, deed="'x'", ref=i, target=4, holder=u, state="'held'", stale=f"{NOW} + 86400")
    put("v4_hunts", id=901, userid=u, state="'on'", until=f"{NOW} + 7200 + 60")
    put("v4_track_races", id=901, slot=1, off=f"{NOW} + 3000 + 30", state="'card'")
    sql("UPDATE v4_track_horses SET entered = 901 WHERE id = 901")
    put("v4_spies", id=901, userid=u, live=1, role="'spy'", state="'asked'", asked=NOW, target=88)
    put("v4_spy_hearings", id=901, gang=77, live=1, accused=4, at=NOW, ends=f"{NOW} + 7200")
    put("v4_pacts", id=901, a=78, b=77, state="'offer'", offered=NOW, a_name="'Them'")
    put("v4_loft_parties", id=901, host=u, starts=f"{NOW} + 7200 + 60", ends=f"{NOW} + 9000", list="'keys'")
    put("v4_loft_parties", id=902, host=4, starts=f"{NOW} - 60", ends=f"{NOW} + 9000", list="'shut'")
    put("v4_loft_keys", home=4, guest=u)
    put("v4_law_cases", id=901, userid=u, state="'open'", trial_at=f"{NOW} + 259200 + 60", evidence="'[]'", prep="'{}'", court="'{}'", result="'{}'")
    put("v4_law", userid=u, state="'open'", case_id=901, seen=1, owed="'[]'", rap="'[]'", terms="'[]'", habits="'[]'")


def idle(u=2):
    for t in ("v4_rail_crew", "v4_score_players", "v4_draft_runs", "v4_funny", "v4_law", "v4_law_cases", "v4_hunts"):
        sql(f"DELETE FROM {t} WHERE userid = {u}")
    for t in ("v4_nw_jobs", "v4_dirt", "v4_dirt_asks", "v4_spies", "v4_spy_hearings", "v4_spy_votes", "v4_pacts", "v4_pact_calls", "v4_loft_parties", "v4_loft_keys", "v4_op_crew", "v4_gang_ops"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE v4_track_horses SET entered = 0")


def count(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def main():
    srv = Server(int(os.environ.get("MCC_TEST_PORT", 18188)))
    with srv:
        s, b = Session(srv.base), Session(srv.base)
        s.login("player1", "playerpass1")
        b.login("player2", "playerpass2")

        # ---- somebody new
        body = s.get(MINE)[2]
        yours, start = group(body, "Yours"), group(body, "Start something")
        check(group(body, "Going on") is None, "a new player has nothing going on, and no empty heading for it")
        check(yours is not None and set(yours) == {"house.php"}, "they have a place to live, and the menu claims nothing else for them", yours)
        check(start is not None and {"gangcentral.php", "business.php", "firms.php", "club.php", "outfit.php", "island.php", "loft.php", "vehicles.php", "motors.php", "pet.php", "family.php", "track.php", "corner.php", "hunter.php", "stall.php", "port.php", "stocks.php", "crypto.php", "bodyguards.php"} == set(start),
              "everything they could start is in one list", start)
        check(re.search(r"level \d+", start["club.php"][1]) and [int((re.findall(r"^level (\d+)", v[1]) or [0])[0]) for v in start.values()] == sorted(int((re.findall(r"^level (\d+)", v[1]) or [0])[0]) for v in start.values()), "with what opens later last, and from when", start)
        menu = nav(s.get("/index.php")[2])
        check(set(menu) == {"Word for you", "Your places", "Everything", ""} or set(menu) == {"Word for you", "Your places", "Everything"}, "and the menu itself is short", menu)
        check(sum(map(len, menu.values())) <= 26, "no more than twenty-six lines of it", menu)
        pages = ["index.php", "explore.php", "gym.php", "criminal.php", "events.php", "inventory.php", "missions.php", "season.php", "home.php", "pet.php", "train.php", "wire.php", "viewuser.php?u=2"]
        for p in pages:
            s.get("/" + p)                                                       # a first look at a page can settle things that a second does not
        before = {p: count(s.get("/" + p)[2]) for p in pages}
        check(max(before.values()) <= 30 and before["index.php"] <= 24, "the pages ask no more than they may", before)

        # ---- somebody with everything
        everything()
        body = s.get(MINE)[2]
        yours, start = group(body, "Yours"), group(body, "Start something")
        want = {"yourgang.php": "The Red Hand", "club.php": "Ann &lt;i&gt;&amp;&lt;/i&gt; &#039;Co&#039;", "business.php": "Ann &lt;i&gt;&amp;&lt;/i&gt; &#039;Co&#039;", "firms.php?see=902": "Someone Else Ltd", "outfit.php": "Your Outfit",
                "turf.php": "Your Blocks", "island.php": "A Very Long Name For An Island", "house.php": "Your House", "loft.php": "&lt;u&gt;Top&lt;/u&gt; Floor", "vehicles.php": "Your Saloon", "motors.php": "The Lock-up", "pet.php": "&lt;s&gt;Rex&lt;/s&gt;",
                "family.php": "The O&#039;Hara family", "track.php": "Grey &lt;b&gt;Day&lt;/b&gt;", "corner.php": "Your Fighters", "hunter.php": "Hunter&rsquo;s Licence", "stall.php?mine": "Odds &lt;b&gt;&amp;&lt;/b&gt; Ends", "port.php": "The Little &lt;b&gt;Nell&lt;/b&gt;", "stocks.php?v=own": "Your Shares", "crypto.php": "Your Coins", "bodyguards.php": "Your Bodyguards"}
        got = {k: v[0] for k, v in (yours or {}).items()}
        check(set(got) == set(want), "all of it is under Yours", set(got) ^ set(want))
        wrong = {k: (got.get(k), v) for k, v in want.items() if k != "yourgang.php" and got.get(k) != v}
        check(not wrong, "by its own name, with nothing in a name read as markup", wrong)
        gang = got.get("yourgang.php", "")
        check("Hand" in gang and "<b" not in gang and "<svg" in body.split("href='yourgang.php'")[1][:300], "the gang has its name and a mark", gang)
        check(not start, "and nothing is left to start", start)
        check(yours["outfit.php"][1] == "2" and yours["hunter.php"][1] == "5d" and all(v[3] for v in yours.values()), "with a count, a time, and what each is for", yours)
        check(group(body, "Going on") is None, "still nothing going on")

        busy()
        body = s.get(MINE)[2]
        on = group(body, "Going on") or {}
        want = {"court.php": ("Court Date", "3d", False), "dirt.php": ("The Darkroom", "3", False), "vaults.php": ("Drafting", "inside", False), "score.php": ("Big Score", "plan", False),
                "nightwork.php": ("Night Work", "10h", False), "hunter.php": ("Your Contract", "2h", True), "track.php": ("Your Race", "50m", False), "funny.php": ("Funny Money", "40", False), "spy.php": ("A Quiet Job", "asked", True),
                "yourgang.php?action=crimes": ("Gang Operation", "vote", True), "spy.php#hearing": ("A Hearing", "vote", True), "pacts.php#offers": ("A Treaty", "1", True), "loft.php": ("Your Evening", "2h", False), "loft.php?u=4": (None, "now", True)}
        wrong = {k: (on.get(k), v) for k, v in want.items() if k not in on or any(x is not None and on[k][i] != x for i, x in enumerate(v))}
        check(not wrong and "train.php" in on and on["train.php"][0] == "Your Train", "everything under way is there, with the useful bit beside it", wrong or on)
        check(set(on) == set(want) | {"train.php"}, "and nothing besides", set(on) ^ set(want))
        check(not set(on) & set(group(body, "Yours")), "no page is in both groups")
        menu = nav(s.get("/gym.php")[2])
        check(len(menu["Going on"]) == 4 and menu["Going on"][-1][0] == "hub.php?at=mine" and all(on[h][2] for h, _, _ in menu["Going on"][:-1]), "the menu has the three that matter most, and a way to all of them", menu.get("Going on"))
        asks = php("heat_facts(2); $n = $db->num_queries; $m = menu_mine(2); daily_status(2, 1, null, once('menu_facts', fn () => null)); echo $db->num_queries - $n, ' ', count($m['going']), ' ', count($m['yours']);")
        check(asks == "1 15 18", "all of it, and today's reward, is one question to the database", asks)
        sql("UPDATE v4_loft_parties SET told = 1 WHERE id = 901")
        sql("INSERT INTO v4_spy_votes (hearing, userid, guilty) VALUES (901, 2, 0)")
        sql("UPDATE v4_funny SET run_n = 20, run_due = UNIX_TIMESTAMP() - 5 WHERE userid = 2")
        sql("UPDATE v4_law SET state = 'called' WHERE userid = 2")
        body = s.get(MINE)[2]
        on = group(body, "Going on")
        check("loft.php" not in on and "spy.php#hearing" not in on and on["funny.php"][1:3] == ("dry", True) and on["court.php"][1:3] == ("now", True), "it follows: an evening that is over, a vote given, notes that are dry, a case called", on)
        check([v[2] for v in on.values()] == sorted((v[2] for v in on.values()), reverse=True), "what wants something now comes first", on)

        # ---- places that are shut, and jail and hospital
        sql("UPDATE users SET jail = 20, jail_reason = 'x' WHERE userid = 2")
        menu = nav(s.get("/inside.php")[2])
        check("inside.php" in [x[0] for x in menu["Meanwhile"]] and menu["Going on"] and group(s.get(MINE)[2], "Yours"), "it is there in jail, with the jail's own links", menu)
        sql("UPDATE users SET jail = 0, hospital = 20, hospreason = 'x' WHERE userid = 2")
        menu = nav(s.get("/hospital.php")[2])
        check("hospital.php" in [x[0] for x in menu["Meanwhile"]] and menu["Going on"] and group(s.get(MINE)[2], "Yours"), "and in hospital", menu)
        sql("UPDATE users SET hospital = 0 WHERE userid = 2")

        # ---- what the menu must not tell
        idle()
        put("v4_dirt", id=911, deed="'x'", ref=11, target=2, holder=3, state="'held'", stale=f"{NOW} + 86400")
        put("v4_nw_jobs", id=911, killer=3, target=2, state="'work'", until=f"{NOW} + 9000")
        put("v4_spies", id=911, userid=3, live=1, role="'spy'", state="'in'", asked=NOW, target=77)
        put("v4_loft_parties", id=911, host=4, starts=f"{NOW} + 60", ends=f"{NOW} + 9000", list="'latch'")
        check(group(s.get(MINE)[2], "Going on") is None, "not that somebody holds a picture of them, has been paid to find them, or is writing home about their gang; nor of an evening they were not asked to")
        put("v4_spies", id=912, userid=2, live=1, role="'plain'", state="'in'", asked=NOW, target=77)
        check(group(s.get(MINE)[2], "Going on") is None, "nor of a row that is only the city's own bookkeeping")
        put("v4_dirt_asks", id=911, dirt=911, holder=3, target=2, state="'open'", due=f"{NOW} + 7200 + 60", sent=NOW)
        body = s.get(MINE)[2]
        on = group(body, "Going on") or {}
        check(on.get("dirt.php", ("",) * 4)[:3] == ("An Envelope", "2h", True) and "player2" not in "".join(map(str, on.values())), "once the envelope is on the mat it says so, and not whose it is", on)
        mutual = "INSERT INTO friendslist (fl_ADDER, fl_ADDED, fl_COMMENT) VALUES (2, 4, ''), (4, 2, '')"
        sql(mutual)
        check("loft.php?u=4" in (group(s.get(MINE)[2], "Going on") or {}), "a friend's evening, when each has the other on their list")
        sql("INSERT INTO blacklist (bl_ADDER, bl_ADDED, bl_COMMENT) VALUES (4, 2, '')")
        check("loft.php?u=4" not in group(s.get(MINE)[2], "Going on"), "and not from somebody who will not hear from them")

        # ---- the gang's papers are for those who may answer them
        sql("DELETE FROM v4_spies")
        sql("UPDATE users SET gang = 77 WHERE userid = 3")
        put("v4_pacts", id=901, a=78, b=77, state="'offer'", offered=NOW)
        put("v4_pact_calls", id=901, pact=901, war=1, caller=78, called=77, enemy=79, due=f"{NOW} + 7200 + 60", state="'open'")
        on = group(b.get(MINE)[2], "Going on") or {}
        check(not [h for h in on if h.startswith("pacts")], "a member who cannot answer is not asked to", on)
        put("v4_gang_ranks", id=901, gang=77, name="'Warlord'", can="'war'")
        put("v4_gang_posts", userid=3, gang=77, rank=901)
        on = group(b.get(MINE)[2], "Going on") or {}
        check(on.get("pacts.php", ("",) * 4)[:3] == ("A Call to Arms", "2h", True), "one whose rank may go to war is", on)
        check("yourgang.php" in group(b.get(MINE)[2], "Yours") and "gangcentral.php" not in group(b.get(MINE)[2], "Start something"), "and has a gang, and is not told to find one")
        sql("UPDATE v4_pacts SET offered = 1000")
        sql("DELETE FROM v4_pact_calls")
        check(not [h for h in group(s.get(MINE)[2], "Going on") or {} if h.startswith("pacts")], "an offer that has lapsed is gone")

        # ---- a page does without it
        sql("RENAME TABLE v3_stalls TO v3_stalls_away")
        try:
            code, _, body = s.get("/gym.php")
            check(code == 200 and "class='nav-a'" in body and "Going on" not in nav(body) and len(nav(body)["Everything"]) >= 8 and "Critical" not in body and "could not be worked out" in s.get(MINE)[2] and "href='gym.php'" in s.get("/hub.php?at=fight")[2] + s.get("/hub.php?at=you")[2], "if it cannot be worked out, the page goes on with the plain list")
        finally:
            sql("RENAME TABLE v3_stalls_away TO v3_stalls")
        gone = "FROM v4_faults WHERE what LIKE '%v3_stalls%'"
        check(int(sql(f"SELECT COUNT(*) {gone}")[0][0]) == 1, "and staff are told what broke")
        sql(f"DELETE {gone}")                                             # that one was made on purpose
    print("\nall good" if failed == 0 else f"\n{failed} failed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
