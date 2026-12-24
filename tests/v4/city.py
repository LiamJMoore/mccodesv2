#!/usr/bin/env python3
"""Finding your way: the city map, the home page, the "Go to" list, the monorail's line and the territory page."""
import html
import json
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def links(part):
    return [html.unescape(x) for x in re.findall(r"<a\b[^>]*?\bhref='([^']+)'", part)]


def page(x):
    return x.split("?")[0]


def main_part(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def together(srv, n, path, post):
    """n logins of player1 with a token each, sending at the same moment"""
    ready = []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        token = re.search(r"name='verf' value='([^']+)'", s.get(path)[2]).group(1)
        ready.append((s, dict(post, verf=token)))
    gate, out = threading.Barrier(n), []

    def go(s, p):
        gate.wait()
        out.append(s.get(path, p)[2])
    ts = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


# every page the old Explore page linked to
EXPLORE_V3 = """criminal trade stocks invest job bank loanshark business gym education battletent crystaltemple pet bounties turf gangcentral marriage gangwars fedjail shops itemmarket cmarket craft
auction stall estate monorail vehicles lottery slotsmachine roulette lucky daily missions season achievements store crystalshop userlist usersonline record halloffame stafflist stats polling""".split()


def explore(s, other):
    print("The map")
    sql("UPDATE users SET location = 1, energy = 12, brave = 5, gang = 0, jail = 0, hospital = 0")
    sql("UPDATE users SET signedup = signedup - 40 * 86400 WHERE userid = 2")      # the first days have a shorter page: tests/v4/first.py
    _, _, body = s.get("/explore.php")
    part = main_part(body)
    check("class='city at-" not in part and "href='explore.php?see=map'" in part and queries(body) <= 24, "the city is its districts, and the map is one press away", queries(body))
    rest = part.split("<div class='all-places pics'>")[1]
    streets = re.findall(r"class='pic' href='explore.php\?d=(\w+)'><img src='(art.php[^']+)'", rest)
    drawn = [s.get("/" + html.unescape(x[1])) for x in streets]
    check(len(streets) == 10 and all(d[0] == 200 and d[2].startswith("<svg") and len(d[2]) > 2000 for d in drawn) and len({d[2] for d in drawn}) == 10, "each has a picture of its own street", [(x[0], d[0]) for x, d in zip(streets, drawn)])
    plain = main_part(s.get("/explore.php?see=all")[2]).split("<div class='all-places'>")[1]
    check({page(x) for x in links(plain)} > {page(x) for x in links(rest)} and {'skills.php', 'forums.php', 'preferences.php'} <= {page(x) for x in links(plain)} and "<img" not in plain.split("</section>")[0], "and there is the plain list, for whoever wants every address")
    shown = set()
    for x in streets:
        _, _, one = s.get("/explore.php?d=" + x[0])
        shown |= {page(y) for y in links(main_part(one))}
        check("<svg class='street" in one and "<ul class='places two'>" in one and queries(one) <= 24, f"{x[0]} has a page", queries(one))
    hubs = set()
    for at in ("you", "crime", "fight", "money", "gang", "shops", "out", "people", "help", "mine"):
        hubs |= {page(y) for y in links(main_part(s.get("/hub.php?at=" + at)[2]))}
    check({page(x) for x in links(rest)} - {"register.php", "invite.php"} <= shown | hubs, "every door on the list is on its street's page")
    check(re.search(r"href='gym.php'>.*?<em class='hot'>12 energy</em>", rest), "what is waiting shows in the list")
    _, _, body = s.get("/explore.php?see=map")
    city = main_part(body)
    check("class='all-places'" not in city, "the map comes without the list")
    on_map = links(city.split("<div class='city at-")[1])
    in_list = {page(x) for x in links(rest)}
    lost = [p for p in EXPLORE_V3 if p + ".php" not in in_list | hubs]
    check(not lost, "every place the old page linked is in the city or in the menu's parts", lost)
    menu = {page(x) for x in links(body.split("<nav class=\"side-nav\">")[1].split("</nav>")[0])} - {"explore.php", "logout.php"}
    check(menu <= in_list | hubs | {"hub.php", "index.php"}, "and everything in the menu", menu - in_list - hubs)
    check(len(on_map) >= 34 and {page(x) for x in on_map} <= in_list, "every place on the map is a link, and is in the list too", len(on_map))
    check(all(os.path.isfile(os.path.join(ROOT, page(x))) for x in on_map + links(rest)), "nothing links to a page that is not installed")
    spots = re.findall(r"<li style='left:([\d.]+)%;top:([\d.]+)%'>", city)
    check(len(spots) == len(on_map) == len(set(spots)), "no two places share a lot")
    check("register.php?REF=2" in rest, "the referral link is still there")
    check(re.search(r"waiting' href='daily.php'.*?<em>claim</em>", city) and re.search(r"waiting' href='gym.php'.*?<em>12 energy</em>", city) and re.search(r"waiting' href='criminal.php'.*?<em>5 brave</em>", city),
          "the reward, the energy and the brave show on the map")
    check("<b>4</b> players are in" in part and "Nobody holds it" in part, "it says how many are in the city, and that nobody holds it")
    check(queries(body) <= 25, "the map is drawn in 25 queries or fewer", queries(body))
    strip = lambda b: re.sub(r"tresde=\d+", "", main_part(b).split("<div class='city at-")[1].split("</main>")[0])
    check(strip(s.get("/explore.php?see=map")[2]) == strip(body), "the same city is drawn the same way every time")
    # another city, held by a gang, with nothing left to do
    sql("INSERT INTO gangs (gangID, gangNAME, gangDESC, gangRESPECT, gangPRESIDENT, gangVICEPRES, gangCAPACITY, gangAMENT) VALUES (1, 'Reds &amp; Co', '', 100, 2, 2, 5, ''), (2, 'Blues', '', 100, 3, 3, 5, '')")
    sql("INSERT INTO v3_turf (city, gang, week, points) VALUES (2, 1, DATE_FORMAT(NOW(), '%x-W%v'), 12), (1, 2, DATE_FORMAT(NOW(), '%x-W%v'), 9)")
    sql("UPDATE users SET location = 2, energy = 0, brave = 0 WHERE userid = 2")
    s.form("/daily.php", {})
    _, _, there = s.get("/explore.php?see=map")
    check("Held by <a href='gangs.php?action=view&amp;ID=1'>Reds &amp; Co</a>" in there and "<b>1</b> player is in" in there, "a city says which gang holds it")
    check(strip(there) != strip(body) and [m for m in ("claim</em>", "energy</em>", "brave</em>") if m in main_part(there)] == [], "a different city is a different map, and what is done is no longer marked")
    sql("UPDATE users SET gang = 1 WHERE userid = 2")
    check("<b>Your gang</b> holds it" in s.get("/explore.php")[2], "and says when it is yours")
    check("Nobody holds it" in other.get("/explore.php")[2], "nine influence holds nothing")
    # the list for the Go to box
    data = re.search(r"<script type='application/json' id='mcc-places'>(.*?)</script>", there).group(1)
    names = {page(x[0]): x[1] for x in json.loads(data)}
    check("<" not in data and {p + ".php" for p in EXPLORE_V3} <= set(names) and "data-palette hidden" in there and "js/shell/palette.js" in there, "the Go to box has every place, and its buttons wait for the script")
    sql("UPDATE settings SET conf_value = '</script><b>x' WHERE conf_name = 'game_name'")
    raw = re.search(r"id='mcc-places'>(.*?)</script>", s.get("/index.php")[2]).group(1)
    check("<" not in raw and any("</script>" in x[1] for x in json.loads(raw)), "nothing in the list can break out of its script tag")
    sql("UPDATE settings SET conf_value = 'MCCodes v3 dev' WHERE conf_name = 'game_name'")
    for what, said in (("jail", "You are in jail"), ("hospital", "You are in hospital")):
        sql(f"UPDATE users SET {what} = 5 WHERE userid = 2")
        _, _, body = s.get("/explore.php")
        check(said in body and "class='city" not in body and 'class="foot"' in body and "mcc-places" in body, f"no wandering about from {what}, and the page still closes properly")
        check(f"<h2>{said}</h2>" in s.get("/index.php")[2], f"home leads with being in {what}")
        sql(f"UPDATE users SET {what} = 0 WHERE userid = 2")


def home(s):
    print("Home")
    for t in ("events", "v3_daily", "v3_missions"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET money = 100, bankmoney = 1234, energy = 12, maxenergy = 12, brave = 5, hp = 100, level = 1, gang = 1, user_notepad = '' WHERE userid = 2")
    _, _, body = s.get("/index.php")
    lead = body.split("<section class='lead'>")[1].split("</section>")[0]
    check("Claim your daily reward" in lead and "href='daily.php'" in lead and body.count("class='btn big'") == 1, "one thing leads, with one button")
    check("You have brave to spend" in body.split("class='next'")[1].split("</nav>")[0], "the next few follow it")
    check(main_part(body).count("Health") == 0 and "Reds &amp; Co" in body and "$1,234" in body, "the bars are not repeated; the bank and the gang are shown")
    _, _, body = s.get("/index.php")                      # the first page of the day also writes the day's missions
    check(queries(body) <= 24, "in two dozen queries or fewer", queries(body))
    s.form("/daily.php", {})
    sql("UPDATE users SET energy = 0, brave = 0, money = 0 WHERE userid = 2")
    sql("UPDATE v3_missions SET progress = target, claimed = 1 WHERE userid = 2")
    _, _, body = s.get("/index.php")
    check("Nothing is waiting on you" in body and "href='explore.php'>See the city" in body, "with nothing to do, it says so and points at the city")
    # the notepad
    s.get("/index.php", {"pn_update": "no token"})
    check(one("SELECT user_notepad FROM users WHERE userid = 2") == "", "a note without a token is not saved")
    (_, _, body), _ = s.form("/index.php", {"pn_update": "<script>alert(1)</script> it's \\ fine"})
    check("Noted" in body and "&lt;script&gt;alert(1)&lt;/script&gt; it&#039;s \\ fine" in body and "<script>alert(1)" not in body, "a note is kept as typed and shown as text")
    kept = one("SELECT user_notepad FROM users WHERE userid = 2")
    (_, _, body), _ = s.form("/index.php", {"pn_update": "x" * 501})
    check("Too long" in body and "x" * 501 in body and one("SELECT user_notepad FROM users WHERE userid = 2") == kept, "one that is too long is refused, and what was typed is not lost")
    s.form("/index.php", {"pn_update": ""})
    check(one("SELECT user_notepad FROM users WHERE userid = 2") == "", "a note can be wiped")
    (code, _, body), _ = s.form("/index.php", {"pn_update[]": "x"})
    check(code == 200 and "Fatal" not in body and "Warning" not in body, "a list sent as a note does no harm")


def travel(srv, s):
    print("The line")
    sql("DELETE FROM v3_travel")
    sql("DELETE FROM v3_vehicles")
    sql("UPDATE users SET money = 1000, location = 1, level = 1 WHERE userid = 2")
    _, _, body = s.get("/monorail.php")
    cities = int(one("SELECT COUNT(*) FROM cities"))
    check(body.count("<div class='track'") == cities and body.count("You are here") == 1 and "Level too low" in body and "Opens at level 50" in body and "$1,000, 5 min" in body, "every city is a stop, with the fare, the time and the level it needs")
    check("name='to' value='1'" not in body and "name='to' value='3'" not in body, "there is no ticket to where you are, or where you may not go")
    s.get("/monorail.php", {"to": "2"})
    check(one("SELECT COUNT(*) FROM v3_travel") == "0", "no token, no journey")
    (_, _, body), _ = s.form("/monorail.php", {"to": "3"})
    check("cannot go there" in body and one("SELECT money FROM users WHERE userid = 2") == "1000", "a tampered form cannot buy a ticket above your level")
    out = together(srv, 6, "/monorail.php", {"to": "2"})
    check(any("On your way to Far City" in x for x in out) and one("SELECT COUNT(*) FROM v3_travel") == "1" and one("SELECT money FROM users WHERE userid = 2") == "0", "six departures at once: one ticket, one journey")
    _, _, body = s.get("/monorail.php")
    check(re.search(r"<time data-left='\d+' data-reload>\d:\d\d</time>", body) and body.count("<div class='end'") == 2 and "k=city&amp;id=1" in body and "k=city&amp;id=2" in body and "class='ride'" in body, "the journey shows both cities, the train and a live clock")
    _, _, body = s.get("/index.php")
    check("<h2>On your way to Far City</h2>" in body and "You have brave" not in body, "home leads with the journey")
    sql("UPDATE v3_travel SET arrives = UNIX_TIMESTAMP() - 1")
    _, _, body = s.get("/monorail.php")
    check("class='line'" in body and one("SELECT location FROM users WHERE userid = 2") == "2", "at the end of it, you are there")
    check("short of a ticket" in body and re.search(r"<button disabled>Go", body), "without the fare it says how much is missing, and the button is off")


def turf(s):
    print("Territory")
    sql("DELETE FROM v3_turf")
    sql("UPDATE users SET gang = 2, location = 1 WHERE userid = 2")
    week = "DATE_FORMAT(NOW(), '%x-W%v')"
    sql(f"INSERT INTO v3_turf (city, gang, week, points) VALUES (1, 1, {week}, 30), (1, 2, {week}, 13), (2, 2, {week}, 40), (2, 1, {week}, 25)")
    _, _, body = s.get("/turf.php")
    check("1. Reds &amp; Co: 30" in body and "2. Blues: 13" in body and "<b>18 to take it:</b> 18 more crimes or 4 more fights won" in body, "behind an older gang, it takes one more than a tie")
    check("<b>Your gang</b>" in body and "Yours, by 15" in body and "1 of" in body, "a city you hold says by how much")
    check("<b>10 to take it:</b> 10 more crimes or 2 more fights won. You need level 50 to go." in body, "an empty city takes the least that holds one")
    sql("UPDATE users SET gang = 1 WHERE userid = 2")
    sql("UPDATE v3_turf SET points = 40 WHERE city = 2")
    _, _, body = s.get("/turf.php")
    check(body.count("<b>Your gang</b>") == 2, "a tie goes to the older gang")
    sql("UPDATE users SET gang = 0 WHERE userid = 2")
    _, _, body = s.get("/turf.php")
    check("Find a gang" in body and "to take it" not in body and queries(body) <= 25, "with no gang, it says where to find one")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8815))) as srv:
        s, other = Session(srv.base), Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        other.login("player2", "playerpass2")
        explore(s, other)
        home(s)
        travel(srv, s)
        turf(s)
    print("\nThe city checks passed." if not failed else f"\n{failed} city check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
