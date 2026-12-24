#!/usr/bin/env python3
"""Where everything is: the parts of the menu (hub.php), the pins, and a city that opens a little at each level (engine/mods/Places.php)."""
import html
import json
import os
import re
import subprocess
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import ROOT, Server, Session, sql  # noqa: E402

failed = 0
HUBS = ("you", "crime", "fight", "money", "gang", "shops", "out", "people", "help")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:900]}"))
    failed += 0 if ok else 1


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def rows(body):
    """the places a page lists: {href: name}"""
    return {html.unescape(h): re.sub(r"<[^>]+>", "", n) for h, n in re.findall(r"<li><a href='([^']+)'>(?:<svg.*?</svg>)?<span><b>(.*?)</b>", page_of(body), re.S)}


def pins(body):
    nav = body.split('<nav class="side-nav">')[1].split("</nav>")[0]
    part = nav.split("<b>Your places</b>")[1].split("</div>")[0] if "<b>Your places</b>" in nav else ""
    return [html.unescape(x) for x in re.findall(r"<a href='([^']+)' class='nav-a", part)]


def token(s, at="you"):
    return re.search(r"name='verf' value='([^']+)'", page_of(s.get("/hub.php?at=" + at)[2])).group(1)


def press(s, key, off=False, verf=None):
    return s.get("/hub.php?at=you", {"verf": token(s) if verf is None else verf, "pin": key, **({"off": "1"} if off else {})})


def lists():
    print("What there is")
    got = json.loads(php("""global $db, $ir; $ir = $db->row('SELECT u.*, us.* FROM users u JOIN userstats us ON us.userid = u.userid WHERE u.userid = 2');
        $o = ['none' => [], 'gone' => [], 'line' => [], 'twice' => [], 'level' => [], 'falls' => []]; $seen = [];
        foreach (places_all($ir) as $k => $p) { $file = strtok($p['href'], '?#');
            if (place_hub($k) === '' && !in_array($k, ['index.php', 'explore.php'], true)) { $o['none'][] = $k; } if (!is_file($file)) { $o['gone'][] = $k; } if (trim($p['line']) === '') { $o['line'][] = $k; } }
        foreach (MCC_HUBS as $id => $h) { foreach ($h[3] as $keys) { foreach ($keys as $k) { if (isset($seen[$k])) { $o['twice'][] = $k; } $seen[$k] = 1; } } }
        foreach (MCC_PINS_FIRST as $k) { if (!isset(places_all($ir)[$k]) || place_level($k) > 1) { $o['level'][] = $k; } }
        foreach (array_keys(MCC_PLACE_LEVELS) as $k) { if (!isset(places_all($ir)[$k]) && $k !== 'cyberbank.php') { $o['level'][] = $k; } }
        foreach (MCC_WEATHER_RARE as $k => $w) { if (in_array($w['as'], ['rain', 'storm', 'snow', 'fog'], true) && (MCC_STREET_FALLS[$k] ?? '') !== $w['as']) { $o['falls'][] = $k; } }
        echo json_encode($o);"""))
    check(not got["none"], "every place is in a part of the menu", got["none"])
    check(not got["gone"] and not got["twice"], "each is a page that is there, and in one part only", (got["gone"], got["twice"]))
    check(not got["line"], "each says what it is for", got["line"])
    check(not got["level"], "every level given is for a place there is, and the first pins are open to everybody", got["level"])
    check(not got["falls"], "a street in rare weather looks as the weather says", got["falls"])


def newcomers(s, old):
    print("Somebody new")
    sql("UPDATE users SET level = 1, donatordays = 0, jail = 0, hospital = 0, user_level = 1 WHERE userid = 2")
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_places_old'")
    new, few, seen = {}, {}, {}
    for at in HUBS:
        body = s.get("/hub.php?at=" + at)[2]
        new[at] = rows(body)
        check(queries(body) <= 24, f"{at}: no more than 24 queries", queries(body))
    city = page_of(s.get("/explore.php")[2])
    doors = set(re.findall(r"<li><a href='([^']+)'", city.split("all-places")[1].split("</div></div>")[0]))
    check(12 <= len(doors) <= 26 and "Opening next" in city, "a city of a couple of dozen doors, and what is next", len(doors))
    check("nightwork.php" not in new["crime"] and "criminal.php" in new["crime"] and "Night Work" in s.get("/hub.php?at=crime")[2], "what is not open yet is named with its level, and not a link")
    check("level 15" in s.get("/explore.php?see=map")[2], "the map has it with the level on it")
    code, _, body = s.get("/stocks.php")
    check(code == 200 and "lights went out" not in body and "Fatal" not in body, "nobody is stopped at a door they find for themselves")
    names = json.loads(re.search(r"id='mcc-places'>(.*?)</script>", s.get("/index.php")[2]).group(1))
    check(any("from level" in str(x) for x in names), "the Go to box finds it, and says from when")
    said = php("global $db, $ir; $ir = $db->row('SELECT u.*, us.* FROM users u JOIN userstats us ON us.userid = u.userid WHERE u.userid = 2'); echo implode(',', array_keys(places_new($ir, 1, 2))), '|', count(places_new($ir, 2, 2));")
    check("casino.php" in said and said.endswith("|0"), "going up a level opens some of it", said)
    sql("UPDATE users SET level = 100 WHERE userid = 2")
    for at in HUBS:
        few[at] = rows(s.get("/hub.php?at=" + at)[2])
    sql("UPDATE users SET level = 1 WHERE userid = 2")
    sql(f"UPDATE settings SET conf_value = '{old}' WHERE conf_name = 'engine_places_old'")
    sql("UPDATE settings SET conf_value = '2' WHERE conf_name = 'engine_places_old'")
    for at in HUBS:
        seen[at] = rows(s.get("/hub.php?at=" + at)[2])
    count = [sum(map(len, x.values())) for x in (new, few, seen)]
    check(count[0] < count[1] / 1.8 and set(few["money"]) <= set(seen["money"]), "at a hundred it is all there, and it is all there for whoever was here before", count)
    check("Opening" not in page_of(s.get("/explore.php")[2]), "who are not told of anything to come")


def pinning(s, b):
    print("Pins")
    first = ["criminal.php", "gym.php", "streets.php", "job.php", "inventory.php", "missions.php"]
    check(pins(s.get("/index.php")[2]) == first, "six to begin with", pins(s.get("/index.php")[2]))
    press(s, "pet.php")
    page = s.get("/hub.php?at=you")[2]
    check(pins(page) == first, "there is no room for a seventh", pins(page))
    code, head, _ = press(s, "gym.php", True)
    check(pins(s.get("/gym.php")[2]) == [x for x in first if x != "gym.php"], "one can be taken down")
    press(s, "bank.php")
    check(pins(s.get("/index.php")[2])[-1] == "bank.php", "and another put up")
    press(s, "bank.php")
    check(pins(s.get("/index.php")[2]).count("bank.php") == 1, "once")
    press(s, "missions.php", True, "nonsense")
    check("missions.php" in pins(s.get("/index.php")[2]), "not without the page's own token")
    press(s, "missions.php", True)
    press(s, "<b>nowhere</b>")
    press(s, "../config.php")
    check(len(pins(s.get("/index.php")[2])) == 5 and "nowhere" not in sql("SELECT pins FROM v4_pins WHERE userid = 2")[0][0], "and only a place there is")
    v = token(s)
    ts = [threading.Thread(target=lambda k=k: Session_like(s).get("/hub.php?at=you", {"verf": v, "pin": k})) for k in ("pet.php", "shops.php", "store.php", "casino.php", "museum.php", "events.php")]
    [t.start() for t in ts]
    [t.join() for t in ts]
    kept = sql("SELECT pins FROM v4_pins WHERE userid = 2")[0][0].replace("\\n", "\n").split("\n")
    check(len(kept) == len(set(kept)) == 6, "six presses at once still leave six", kept)
    for k in kept:
        press(s, k, True)
    check(pins(s.get("/index.php")[2]) == [], "all of them can go, and stay gone", pins(s.get("/index.php")[2]))
    check(pins(b.get("/index.php")[2]) == first, "and nobody else's have moved")
    sql("UPDATE v4_pins SET pins = 'gone.php\ngym.php' WHERE userid = 2")
    check(pins(s.get("/index.php")[2]) == ["gym.php"], "a page that has left the game leaves the menu")
    press(s, "pet.php")
    sql("UPDATE v4_pins SET pins = 'cyberbank.php\ngym.php' WHERE userid = 2")
    press(s, "pet.php")
    check("cyberbank.php" in sql("SELECT pins FROM v4_pins WHERE userid = 2")[0][0], "a pin for another city's place waits there")
    for k in ("shops.php", "job.php", "events.php", "store.php"):
        press(s, k)
    check(len(pins(s.get("/index.php")[2])) == 6, "and gives way when the room is wanted", pins(s.get("/index.php")[2]))
    sql("DELETE FROM v4_pins")


def Session_like(s):
    """another request with the same cookies, for presses at the same moment"""
    import copy
    return copy.copy(s)


def shut(s):
    print("Jail and hospital")
    for what in ("jail", "hospital"):
        sql(f"UPDATE users SET {what} = 9 WHERE userid = 2")
        for at in ("you", "crime", "mine"):
            code, _, body = s.get("/hub.php?at=" + at)
            check(code == 200 and 'class="foot"' in body and "Fatal" not in body, f"{at} opens from {what}")
        sql(f"UPDATE users SET {what} = 0 WHERE userid = 2")
    print("What wants something")
    sql("INSERT INTO v3_travel (userid, origin, dest, left_at, arrives) VALUES (2, 1, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 900)")
    on = [at for at in HUBS + ("mine",) if "<section class='hub'" not in s.get("/hub.php?at=" + at)[2]]
    sql("DELETE FROM v3_travel WHERE userid = 2")
    check(not on, "every part of the menu opens on a journey", on)
    sql("UPDATE users SET new_announcements = 2 WHERE userid = 2")
    check(re.search(r"href='announcements.php'>.{0,900}<em class='hot'>2 new</em>", s.get("/hub.php?at=people")[2]), "the count beside People is explained on its page")
    sql("UPDATE users SET new_announcements = 0 WHERE userid = 2")
    sql("DELETE FROM v3_missions WHERE userid = 2")
    for bad in ("/hub.php?at[]=x", "/hub.php?at=nowhere", "/explore.php?d=nowhere", "/explore.php?d[]=docks", "/explore.php?see=x", "/art.php?k=street&id=0&d=x&x=rain", "/art.php?k=street&id[]=2&d[]=old"):
        code, _, body = s.get(bad)
        check(code == 200 and "Warning" not in body and "Fatal" not in body, f"{bad} is a page like any other", code)


def main():
    srv = Server(int(os.environ.get("MCC_TEST_PORT", 18188)))
    with srv:
        s, b = Session(srv.base), Session(srv.base)
        s.login("player1", "playerpass1")
        b.login("player2", "playerpass2")
        old = sql("SELECT conf_value FROM settings WHERE conf_name = 'engine_places_old'")[0][0]
        check(old.isdigit(), "whoever was here at the upgrade is written down", old)
        lists()
        newcomers(s, old)
        pinning(s, b)
        shut(s)
    print("\nall good" if failed == 0 else f"\n{failed} failed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
