#!/usr/bin/env python3
"""Bodyguards over HTTP: the hall, wages, posts, talk, and what a guard does when somebody comes for the player. The odds are played in
minders_odds.php and the parts without a page in minders_engine.php; both are run from here."""
import json
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def money(uid):
    return num(f"SELECT money FROM users WHERE userid = {uid}")


def queries(page):
    m = re.search(r'class="foot">(\d+) queries', page)
    return int(m.group(1)) if m else 999


def token(page):
    m = re.search(r"name='verf' value='([^']+)'", page)
    return m.group(1) if m else ""


def do(s, act, at="", **post):
    page = s.get(f"/bodyguards.php{at}")[2]
    return s.get(f"/bodyguards.php{at}", dict(post, do=act, verf=token(page)))[2]


def together(sessions, at, act, **post):
    """the same press from several windows at once, each with a token of its own"""
    tokens = [token(s.get(f"/bodyguards.php{at}")[2]) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(s.get(f"/bodyguards.php{at}", dict(post, do=act, verf=t))[2])
    threads = [threading.Thread(target=go, args=(s, t)) for s, t in zip(sessions, tokens)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def login(base, name, password):
    s = Session(base)
    s.login(name, password)
    return s


def guard(uid, **more):
    """one of them, straight into the book"""
    now = int(time.time())
    row = dict(userid=uid, born=num("SELECT COALESCE(MAX(born), 0) + 1 FROM v4_guard_men WHERE born < 10000"), seed=4242, name="Bernie Pike", trade="copper", temper="warm", flaw="vain", against="nurse", grade=3, top=4, wage=10000,
               post="", shift="day", loyal=50, hired=now - 86400, paid_until=now + 5 * 86400, settled=now // 86400)
    row.update(more)
    sql("INSERT INTO v4_guard_men (`" + "`, `".join(row) + "`) VALUES ('" + "', '".join(str(v) for v in row.values()) + "')")
    return num("SELECT MAX(id) FROM v4_guard_men")


def man(i, cols="loyal"):
    r = sql(f"SELECT {cols} FROM v4_guard_men WHERE id = {i}")[0]
    return r[0] if len(r) == 1 else r


def fresh():
    for t in ("v4_guard_men", "v4_guard_halls", "v4_guard_words", "v4_fair", "v4_fights", "attacklogs", "events", "v3_travel"):
        sql(f"DELETE FROM {t}")
    sql("UPDATE users SET attacking = 0, hospital = 0, jail = 0, gang = 0, level = 30, exp = 0, maxhp = 1000, hp = 1000, energy = 100, maxenergy = 100, location = 1, money = 1000000, equip_primary = 0, equip_secondary = 0, "
        "equip_armor = 0 WHERE userid IN (1, 2, 3)")
    sql("UPDATE userstats SET strength = 100, agility = 100, guard = 100 WHERE userid IN (1, 2, 3)")


def halls(s, windows):
    print("The hall")
    page = s.get("/bodyguards.php")[2]
    check(page.count("class='minder-fig'") == 6 and "Ask two questions" in page and queries(page) <= 24, "five people stand in the hall, and one is in front of you", (page.count("class='minder-fig'"), queries(page)))
    again = s.get("/bodyguards.php?p=2")[2]
    names = re.findall(r"aria-label='([^']+)' ?>?", page.split("class='wall'")[1].split("</ol>")[0])
    check([n for n in names if n] == [n for n in re.findall(r"aria-label='([^']+)' ?>?", again.split("class='wall'")[1].split("</ol>")[0]) if n], "they are the same people on the next look")
    day = re.search(r"name='day' value='(\d+)'", page).group(1)
    s.get("/bodyguards.php", {"do": "hire", "place": 0, "day": day, "verf": "nonsense"})
    check(num("SELECT COUNT(*) FROM v4_guard_men") == 0 and money(2) == 1000000, "nothing happens without the page's own token")
    out = do(s, "ask", "?p=2", place=2, what="why") + do(s, "ask", "?p=2", place=2, what="with")
    third = do(s, "ask", "?p=2", place=2, what="price")
    check("Ask one more" in out and "Two questions is what you get" in third and one("SELECT asked FROM v4_guard_halls WHERE userid = 2") == "2:why,2:with", "two questions each, and no third", one("SELECT asked FROM v4_guard_halls WHERE userid = 2"))
    check("did not follow" in do(s, "ask", place=9, what="why") and "did not follow" in do(s, "ask", place=1, what="flaw"), "a question nobody offered is not one")

    hired = together(windows, "?p=1", "hire", place=1, day=day)
    row = sql("SELECT id, wage, paid_until - hired, flaw, post FROM v4_guard_men")
    check(len(row) == 1 and money(2) == 1000000 - int(row[0][1]) and int(row[0][2]) == (5 if row[0][3] == "cards" else 7) * 86400, "hired from five windows at once, they are hired and paid once", (len(row), money(2), sum("works for you" in h for h in hired)))
    check("gone home" in do(s, "hire", place=3, day=int(day) - 1), "yesterday's faces cannot be hired today")
    sql("UPDATE users SET money = 10 WHERE userid = 2")
    check("wants the first week now" in do(s, "hire", place=3, day=day) and money(2) == 10, "no money, no guard")
    sql("UPDATE users SET money = 90000000 WHERE userid = 2")
    for i in (0, 2, 3, 4):
        do(s, "hire", place=i, day=day)
    sql(f"DELETE FROM v4_guard_men WHERE born = {int(day) * 10}")
    guard(2)
    check(num("SELECT COUNT(*) FROM v4_guard_men") == 5 and "an army" in do(s, "hire", place=0, day=day), "five is as many as anybody keeps", num("SELECT COUNT(*) FROM v4_guard_men"))
    sql("UPDATE users SET level = 4 WHERE userid = 3")


def work(s, windows, other):
    print("Work and wages")
    fresh()
    a = guard(2)
    b = guard(2, name="Noor Haddad", trade="boxer")
    c = guard(2, name="Lou Moss", trade="nurse")
    d = guard(2, name="Kit Lund", flaw="alone")
    do(s, "post", m=a, where="street:day")
    check("like a parade" in do(s, "post", m=b, where="street:day") and man(b, "post") == "", "one at your side at a time")
    do(s, "post", m=b, where="street:night")
    check(man(b, "post, shift") == ["street", "night"], "and another by night")
    do(s, "post", m=a, where="house:day")
    said = do(s, "post", m=c, where="house:night")
    check("will not stand beside" in said and man(c, "post") == "", "some will not work with some others")
    check("works alone" in do(s, "post", m=d, where="house:day"), "and some with nobody")
    check("no such post" in do(s, "post", m=a, where="roof:day") and "do not work for you" in do(other, "post", m=a, where="street:day") and man(a, "post") == "house", "a post is one of ours, and so is the guard")
    page = s.get(f"/bodyguards.php?m={a}")[2]
    check(queries(page) <= 24 and "class='rota'" in page and "Nobody" in page, "the page shows who is on, and where nobody is, within its queries", queries(page))

    now = int(time.time())
    sql(f"UPDATE v4_guard_men SET paid_until = {now - 3600} WHERE id = {a}")
    was = money(2)
    together(windows, f"?m={a}", "pay", m=a)
    check(money(2) == was - 10000 and int(man(a, "paid_until")) == now - 3600 + 7 * 86400, "paid from five windows at once, one week is paid once", (was - money(2)))
    was = money(2)
    together(windows, f"?m={a}", "bonus", m=a)
    check(money(2) == was - 2500 and int(man(a)) == 58, "one bonus a week", (was - money(2), man(a)))
    together(windows, f"?m={a}", "talk", m=a, about="past")
    check(man(a, "loyal, know") == ["64", "1"], "one talk a day, and it says something new", man(a, "loyal, know"))
    page = do(s, "talk", m=b, about="work")
    check("<b>Vain.</b>" in page and man(b, "flaw_seen") == "1" and "Looks after the face" in page, "walking the block shows you what is wrong with them")
    sql(f"UPDATE v4_guard_men SET hurt_until = {now + 30000} WHERE id = {a}")
    was = money(2)
    together(windows, f"?m={a}", "doctor", m=a)
    check(money(2) == was - 1500 and abs(int(man(a, "hurt_until")) - now - 10000) < 60 and int(man(a)) == 72, "a doctor comes once, and it takes a third of the time", (was - money(2), int(man(a, "hurt_until")) - now))
    was = money(2)
    together(windows, f"?m={b}", "train", m=b)
    wage = round(10000 * 140000 / 55000, -2)
    check(man(b, "grade, wage") == ["4", str(int(wage))] and money(2) == was - 2 * wage and "as good as they are going to get" in do(s, "train", m=b), "a grade can be taught, once, and it costs more ever after", (man(b, "grade, wage"), was - money(2)))
    do(s, "auto", m=b)
    check(man(b, "auto") == "1", "a wage can pay itself")
    do(s, "fire", m=c)
    check(num(f"SELECT gone > 0 FROM v4_guard_men WHERE id = {c}") == 1 and "do not work for you" in do(s, "pay", m=c), "somebody let go is gone")


def start(s, target=3):
    page = s.get(f"/attack.php?ID={target}")[2]
    return page, s.get(f"/attack.php?ID={target}", {"do": "start", "verf": token(page)})[2]


def rig(**more):
    """write what the guard will do into the fight that is on"""
    i, kit = sql("SELECT id, REPLACE(TO_BASE64(kit), '\\n', '') FROM v4_fights ORDER BY id DESC LIMIT 1")[0]
    import base64
    k = json.loads(base64.b64decode(kit.replace("\\n", "")))
    k["d"]["man"].update(more)
    sql(f"UPDATE v4_fights SET kit = FROM_BASE64('{base64.b64encode(json.dumps(k).encode()).decode()}') WHERE id = {i}")


def field(page, name):
    m = re.search(rf"name='{name}' value='([^']*)'", page)
    return m.group(1) if m else ""


def turns(s, page, most=80):
    pages = [page]
    while "name='move'" in page and len(pages) < most:
        page = s.get("/attack.php?ID=3", {"do": "turn", "move": "strike", "slot": "fists", **{k: field(page, k) for k in ("verf", "fight", "turn")}})[2]
        pages.append(page)
    return pages


def street(s, other):
    print("In the street")
    # what these pages cost with nobody hired. A blow that lands is written down, so a turn costs up to two more than one in which both miss: fight until both have been seen
    costs = []
    for _ in range(8):
        fresh()
        face, page = start(s)
        costs += [queries(p) for p in turns(s, page)[1:-1]]
        if costs and max(costs) - min(costs) >= 2:
            break
    plain = queries(face), max(costs)
    fresh()
    for sh in ("day", "night"):
        guard(3, post="street", shift=sh, grade=5, loyal=100, name="Marlo Voss", trade="soldier")
    sql("UPDATE userstats SET strength = 25 WHERE userid = 3")          # hits softly, so that the fight lasts
    # nobody may think better of it here: that is counted in minders_engine.php
    for _ in range(20):
        face, page = start(s)
        if "name='move'" in page:
            break
        sql("UPDATE v4_guard_men SET id = id + 7")
    check("Marlo Voss</b> is standing with player2" in face and "class='corner c-m'" in face and queries(face) <= plain[0] + 2, "the face-off shows who is standing there, for two queries at most", (queries(face), plain))
    check("class='corner c-m'" in page and one("SELECT energy FROM users WHERE userid = 2") == "50", "the fight begins, and costs what a fight costs", one("SELECT energy FROM users WHERE userid = 2"))
    busy = num("SELECT MAX(CAST(busy_until AS SIGNED)) - UNIX_TIMESTAMP() FROM v4_guard_men")
    check(1100 < busy <= 1200, "while it lasts they have their hands full", busy)
    rig(block=100, most=2, away=0, hurt=0)
    pages = turns(s, page)
    log = json.loads(one("SELECT log FROM v4_fights ORDER BY id DESC LIMIT 1"))
    took = [b for b in log if "man" in b]
    check(len(took) == 2 and all(b["side"] == "a" and b["man"] > 0 for b in took), "they take the blows they can, and no more than that", took)
    check(any("Marlo Voss</b> gets in the way and takes" in p for p in pages) and any('&quot;k&quot;:' in p for p in pages), "it is in the words of the fight, and in what is played back")
    check(max(queries(p) for p in pages[1:-1]) <= plain[1] + 1, "a turn costs what it did before", (max(queries(p) for p in pages[1:-1]), plain))
    on = num("SELECT MAX(blows) FROM v4_guard_men")
    if "name='how'" in pages[-1]:
        last = s.get("/attack.php?ID=3", {"do": "finish", "how": "leave", "verf": field(pages[-1], "verf"), "fight": field(pages[-1], "fight")})[2]
        on = num("SELECT MAX(blows) FROM v4_guard_men")
        check("You put your weapon away" in last and "gets in the way" in one("SELECT attacklog FROM attacklogs ORDER BY log_id DESC LIMIT 1"), "an attacker can still win, and staff can read who did what")
    busy = num("SELECT MAX(CAST(busy_until AS SIGNED)) - UNIX_TIMESTAMP() FROM v4_guard_men")
    check(on == 2 and 3500 < busy <= 3600, "afterwards they need an hour", (on, busy))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%took 2 blows meant for you%'") == 1, "and the player hears of it, once")
    film = subprocess.run(["php", "-r", 'chdir($argv[1]); function bonus_provide($f){} function fight_listen($f){} function replay_offer($k, $o){} require "engine/helpers.php"; require "engine/mods/FightView.php"; $s = file_get_contents("engine/mods/ReplayStage.php"); '
                           'preg_match("~^function replay_blow.*?^}~ms", $s, $m); eval($m[0]); foreach (json_decode($argv[2], true) as $b) { if (isset($b["man"])) { echo replay_blow($b, ["man" => "Marlo Voss"]), "\n"; } }', ROOT, json.dumps(log)], capture_output=True, text=True).stdout
    check(film.count("Marlo Voss gets in the way of most of it.") == 2, "the film says so too", film)
    sql("UPDATE users SET hp = 1000, energy = 100, hospital = 0, attacking = 0 WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_fair")         # and not resting after the last beating
    face, page = start(s)
    check("c-m" not in face and "c-m" not in page and "name='move'" in page, "the second attacker finds them alone")
    sql("DELETE FROM v4_fights")

    # hurt, and carried off
    sql("UPDATE users SET hp = 1000, energy = 100, hospital = 0, attacking = 0 WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_fair")         # and not resting after the last beating
    sql("UPDATE v4_guard_men SET busy_until = 0, blows = 0")
    face, page = start(s)
    rig(block=100, most=1, away=100, hurt=100)
    sql("UPDATE users SET hp = 60 WHERE userid = 3")
    sql("UPDATE users SET exp = 0 WHERE userid = 2")
    pages = turns(s, page)
    f = dict(zip(("state", "ending", "d_hp"), sql("SELECT state, ending, d_hp FROM v4_fights ORDER BY id DESC LIMIT 1")[0]))
    ends = f["state"] == "void" and f["ending"] == "away"
    if f["state"] != "lost":
        check(ends and "had player2 out of there" in pages[-1] and num("SELECT hp FROM users WHERE userid = 3") >= 5, "when it goes badly they get the player out, on their feet", f)
        check(num("SELECT exp FROM users WHERE userid = 2") == 0 and num("SELECT attacking FROM users WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%got you away from%'") == 1, "nobody wins, and the attacker is free to go")
    hurt = num("SELECT MAX(CAST(hurt_until AS SIGNED)) - UNIX_TIMESTAMP() FROM v4_guard_men")
    check(3 * 3600 * .5 < hurt <= 10 * 3600 and num("SELECT MIN(loyal) FROM v4_guard_men") < 100, "one who is hurt is off their feet for hours", hurt)
    check("Hurt until" in other.get("/bodyguards.php")[2], "and the player is told to see to them")

    # nobody helps with a fight you start
    sql("DELETE FROM v4_fights")
    sql("DELETE FROM v4_guard_men")
    sql("UPDATE users SET hp = 1000, energy = 100, hospital = 0, attacking = 0 WHERE userid IN (2, 3)")
    sql("DELETE FROM v4_fair")         # and not resting after the last beating
    for sh in ("day", "night"):
        guard(2, post="street", shift=sh, grade=5)
    face, page = start(s)
    check("c-m" not in page and "man" not in json.loads(one("SELECT kit FROM v4_fights ORDER BY id DESC LIMIT 1"))["a"] and num("SELECT MAX(busy_until) FROM v4_guard_men") == 0, "your own guard does not join a fight you start")


def bought(s, windows):
    print("Money for looking away")
    fresh()
    ids = [guard(3, post="street", shift=sh, loyal=90) for sh in ("day", "night")]
    page = s.get("/bodyguards.php?buy=3")[2]
    check("$20,000" in page and queries(page) <= 24, "the price is two weeks' wages", queries(page))
    together(windows, "?buy=3", "bribe")
    check(money(2) == 1000000 - 4000 and num("SELECT COUNT(*) FROM v4_guard_words") == 1, "asked five times at once, they are asked once, and keep a fifth", money(2))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%was offered money by%'") == 1 and num("SELECT MAX(bought_by) FROM v4_guard_men") == 0, "somebody well kept says no, and says who asked")
    took = asked = 0
    while asked < 12 or (took in (0, asked) and asked < 80):       # on until there has been a yes and a no
        asked += 1
        sql("DELETE FROM v4_guard_words")
        sql("UPDATE v4_guard_men SET loyal = 0, bought_by = 0, bought_until = 0")
        sql("UPDATE users SET money = 1000000 WHERE userid = 2")
        said = do(s, "bribe", "?buy=3")
        if "looking somewhere else" in said:
            took += 1
            if took == 1:
                check(money(2) == 980000 and num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%new shoes%'") == 0, "badly kept, they may take it, and nobody is told that day", money(2))
                face, page = start(s)
                check("name='move'" in page and "c-m" not in page, "and then they are not there")
                sql("DELETE FROM v4_fights")
                sql("UPDATE users SET attacking = 0, energy = 100 WHERE userid = 2")
    check(0 < took < asked, "it is never certain", (took, asked))
    check("nobody beside them" in s.get("/bodyguards.php?buy=1")[2] and "nobody beside them" in s.get("/bodyguards.php?buy=2")[2], "there has to be somebody to ask")
    sql("UPDATE users SET location = 2 WHERE userid = 3")
    sql("DELETE FROM v4_guard_words")
    check("walk up to them" in do(s, "bribe", "?buy=3"), "and you have to be able to walk up to them")
    return ids


def low(base):
    sql("DELETE FROM v4_guard_men")
    sql("UPDATE users SET level = 4 WHERE userid = 2")
    s = login(base, "player1", "playerpass1")
    page = s.get("/bodyguards.php")[2]
    check("Come back at level 5" in page and "do=hire" not in page, "a newcomer is told when")
    sql("UPDATE users SET level = 30 WHERE userid = 2")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8796))) as srv:
        s = login(srv.base, "player1", "playerpass1")
        s.get("/bodyguards.php")
        fresh()
        windows = [s] + [login(srv.base, "player1", "playerpass1") for _ in range(4)]
        other = login(srv.base, "player2", "playerpass2")
        halls(s, windows)
        work(s, windows, other)
        street(s, other)
        bought(s, windows)
        low(srv.base)
        for name in ("minders_engine.php", "minders_odds.php"):
            print(name)
            out = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", name)], capture_output=True, text=True)
            print(out.stdout.strip())
            check(out.returncode == 0, f"{name} is content", out.stdout[-500:] + out.stderr[-300:])
    print(f"\n{failed} check(s) FAILED" if failed else "\nAll bodyguard checks passed.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
