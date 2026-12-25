#!/usr/bin/env python3
"""LMCodes: players stand before residents in every list of people: the list of everybody, who is online, search, contacts, friends, the
black list and book, and letters (engine/mods/RealFirst.php).  python3 tests/v4/real_lists.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")
REAL = ["1", "2", "3", "4"]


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


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


def ids(part):
    return list(dict.fromkeys(re.findall(r"viewuser\.php\?u=(\d+)", part)))


def split(part):
    """Who stands before the heading, and who after it."""
    a, _, b = part.partition("class='folk-then'>Residents</h4>")
    return ids(a), ids(b)


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    p = Session(srv.base)
    p.login("player1", "playerpass1")
    see = lambda path: page_of(p.get("/" + path)[2])      # noqa: E731
    # sixty residents who beat every player at everything a list can be sorted by
    check(php("for ($n = 0; $n < 60; $n++) { resident_arrive($n); } echo $db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');") == "60", "sixty residents have moved in")
    sql("UPDATE v4_residents SET did_at = UNIX_TIMESTAMP()")
    sql("UPDATE users SET level = 90, money = 9000000, hospital = 0, jail = 0, location = 1 WHERE user_level = 0 AND username LIKE '%(resident)'")
    sql("UPDATE users SET level = userid, money = userid * 10, hospital = 0, jail = 0, fedjail = 0, location = 1, gang = 0 WHERE user_level <> 0")
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() - 3600 * userid WHERE user_level <> 0 AND userid <> 2")
    folk = [r[0] for r in sql("SELECT userid FROM v4_residents ORDER BY userid")]

    print("The list of everybody")
    b = see("userlist.php")
    check(sorted(ids(b)) == REAL and "class='on' aria-current='true'>Players <small>4</small>" in b and "Residents <small>60</small>" in b, "it opens on the players, with both kinds counted", ids(b))
    check(ids(b) == ["2", "1", "3", "4"], "whoever was here last at the top", ids(b))
    for by, up in (("laston", ["4", "3", "1", "2"]), ("level", REAL), ("money", REAL), ("username", ["1", "2", "3", "4"]), ("userid", REAL)):
        for ord_, want in (("asc", up), ("desc", up[::-1])):
            a, z = split(see(f"userlist.php?who=all&by={by}&ord={ord_}"))
            check(a == want and len(z) == 46 and set(z) <= set(folk), f"with residents too, by {by} {ord_}: the four players, a heading, and then the residents", (a, len(z)))
    a, z = split(see("userlist.php?who=all&by=userid&ord=asc"))
    a2, z2 = split(see("userlist.php?who=all&by=userid&ord=asc&st=50"))
    check(a2 == [] and z + z2 == folk, "the next page goes on where the first stopped, with nobody twice and nobody left out", (a2, len(z2)))
    a, z = split(see("userlist.php?who=residents&by=userid"))
    check(z == [] and a == folk[:50], "residents alone have no heading between them")
    b = see("userlist.php?who=nonsense&by[]=1&ord=up&st=-9")
    check(sorted(ids(b)) == REAL, "an address that means nothing is the players")
    check(b.count("<li class='real'") == 3 and b.count("<li class='real me'") == 1, "a person's row is marked as one")

    print("Who is online")
    b = see("usersonline.php")
    top, rest = b.split("Residents about")
    check("No other player is in just now" in top and "chat.php" in top and ids(top) == ["1", "3", "4"], "alone, you are told so, and shown who was here last, not yourself", ids(top))
    check(0 < len(ids(rest)) <= 6 and "who=residents" in rest, "six residents at most, and the way to the rest", len(ids(rest)))
    sql("UPDATE users SET laston = UNIX_TIMESTAMP() WHERE userid = 3")
    top = see("usersonline.php").split("Residents about")[0]
    check("1 other player in the last" in top and ids(top) == ["3"], "with one other in, one is counted and one is shown", ids(top))

    print("Search")
    # six hundred copies of one resident: more than a search will list
    skip = "'userid', 'username', 'login_name'"
    cols = ",".join(f"`{r[0]}`" for r in sql(f"SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name NOT IN ({skip})"))
    sql(f"INSERT INTO users (userid, username, login_name, {cols}) SELECT 7000 + seq, CONCAT('Aplayer Copy', seq, ' (resident)'), CONCAT('rlcopy', seq), {cols} FROM seq_1_to_600 CROSS JOIN (SELECT * FROM users WHERE userid = {folk[0]}) AS x")
    for sort, want in (("level", ["4", "3", "2", "1"]), ("low", REAL), ("name", REAL), ("old", REAL), ("near", ["2", "1", "3", "4"])):
        a, z = split(see(f"search.php?folk=all&sort={sort}").split("seek-found")[1])
        check(a == want and len(z) == 21, f"among six hundred residents, by {sort}, the players are found first", (a, len(z)))
    b = see("search.php?folk=all&name=player")
    check(split(b.split("seek-found")[1])[0][:3] == ["2", "3", "4"] and "More than 500 people" in b and "players first" in b, "a name most residents have does not push a player off the end")
    b = see("search.php?folk=all&name=player&p=2").split("seek-found")[1]
    check(split(b)[0] == [] and "folk-then" in b, "the second page says that these are residents")
    b = see("search.php?name=copy5").split("seek-found")[1]
    check("No player by that name" in b and len(split(b)[1]) == 6 and "All 111 of them" in b and "folk=residents" in b, "a name no player has shows six residents who have it, and the way to the others", (split(b), re.findall(r"All \d+", b)))
    b = see("search.php?name=player2").split("seek-found")[1]
    check(split(b) == (["3"], []), "a name a player has shows the player and nobody else", split(b))
    b = see("search.php?name=qqzz")
    check("Nobody by that name" in b and "folk-then" not in b, "a name nobody has says so")
    check("folk=all" in see("search.php?from=5000"), "a search by level that finds no player still offers the residents")
    sql("DELETE FROM users WHERE userid > 7000")

    print("Your own lists")
    r1, r2 = folk[0], folk[1]
    sql(f"UPDATE users SET username = 'Aaron Aaby (resident)' WHERE userid = {r1}")
    name = "Aaron Aaby"
    for t, x in (("contactlist", "cl"), ("blacklist", "bl"), ("friendslist", "fl")):
        sql(f"DELETE FROM {t} WHERE {x}_ADDER = 2")
        sql(f"INSERT INTO {t} ({x}_ADDER, {x}_ADDED" + ("" if x == "cl" else f", {x}_COMMENT") + ") VALUES " + ", ".join(f"(2, {i}" + ("" if x == "cl" else ", ''") + ")" for i in (r1, r2, 4, 3)))
    a, z = split(see("contactlist.php"))
    b = see("contactlist.php")
    check(a == ["3", "4"] and sorted(z) == sorted([r1, r2]), "contacts: players by name, and then residents", (a, z))
    check(sorted(re.findall(r"action=compose&amp;ID=(\d+)", b)) == ["3", "4"], "and 'Write' only where somebody will read it")
    a, z = split(see("blacklist.php"))
    check(a == ["3", "4"] and len(z) == 2, "the black list the same", (a, z))
    album = see("friendslist.php").split("class='fr-album'")[1].split("class='fr-foot'")[0]
    check(ids(album) == ["3", "4", r1, r2] or ids(album) == ["3", "4", r2, r1], "the album has players first", ids(album))
    check(f"compose&amp;ID={r1}'" not in album and "compose&amp;ID=3'" in album, "and no letters to residents")
    sql("DELETE FROM v4_notes WHERE userid = 2")
    sql(f"INSERT INTO v4_notes (userid, about, colour, text, at) VALUES (2, {r1}, 0, 'x', 99), (2, 3, 0, 'x', 5), (2, 4, 1, 'x', 9)")
    a, z = split(see("notebook.php").split("class='nb-lines'", 1)[1])
    check(a == ["4", "3"] and z == [r1], "the black book: players, the last written first, and then residents", (a, z))
    b = see("search.php").split("Your contacts")[1]
    check(ids(b)[:2] == ["3", "4"], "and the contacts on the search page", ids(b))

    print("Letters")
    b = see("mailbox.php?action=compose")
    strip = b.split("class='mail-people'")[1].split("</ul>")[0]
    check(re.findall(r"with=(\d+)", strip) == ["3", "4"], "the faces over a new letter are players", strip[:300])
    b = see(f"mailbox.php?action=compose&ID={r1}")
    check("answer no letters" in b and "name='text'" not in b and "last seen" not in b, "a letter to a resident is not begun")
    tk = re.search(r"name='tk' value='([^']+)'", p.get("/mailbox.php?with=3")[2]).group(1)
    n = one("SELECT COUNT(*) FROM mail")
    out = p.get("/mailbox.php", {"do": "send", "with": r1, "text": "Hello?", "tk": tk})[2]
    out2 = p.get("/mailbox.php?action=compose", {"do": "send", "to": name + " (resident)", "text": "Hello?", "tk": tk})[2]
    check(one("SELECT COUNT(*) FROM mail") == n and "Not sent" in out and "Not sent" in out2, "nor sent, by number or by name")
    p.get("/mailbox.php", {"do": "send", "with": 3, "text": "Hello.", "tk": tk})
    check(int(one("SELECT COUNT(*) FROM mail")) == int(n) + 1, "one to a player goes as ever")

    print("Profiles")
    check("A real player" in see("viewuser.php?u=3") and "A real player" not in see(f"viewuser.php?u={r1}") and "A real player" not in see("viewuser.php?u=2"), "a player's page says it is one; a resident's does not, nor does your own")

    print("The sheets and the cost")
    css = {k: open(os.path.join(ROOT, "css", *k.split("/")), encoding="latin-1").read() for k in ("people.css", "page/contactlist.css", "page/targets.css", "page/blacklist.css")}
    check(re.search(r"[.]page [.]who b[{][^}]*white-space:normal", css["people.css"]) and "people.css" in css["page/contactlist.css"] and all("contactlist.css" in css[k] for k in ("page/targets.css", "page/blacklist.css")), "on a phone a name in these lists goes onto a second line, and keeps the mark that says resident")
    for page in ("userlist.php", "userlist.php?who=all&by=level", "userlist.php?who=all&st=50", "usersonline.php", "search.php?folk=all", f"search.php?name={r1}", "contactlist.php", "blacklist.php", "friendslist.php", "notebook.php", "mailbox.php?action=compose", f"mailbox.php?with={r1}", "viewuser.php?u=3"):
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "and nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
