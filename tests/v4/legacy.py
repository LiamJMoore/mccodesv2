#!/usr/bin/env python3
"""LMCodes: the long game, over HTTP: a family and its heirs, great works, and the book of masters. What each does, what is
refused, the same press from many logins at once, and where every dollar went."""
import os
import re
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
FOUND = {"do": "found", "name": "O'Dwyer", "shape": "heater", "field": "bend", "a": "midnight", "b": "brass", "charge": "crow", "motto": "2"}


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def n(query):
    return int(one(query) or 0)


def user(uid=2, **values):
    sql("UPDATE users SET " + ", ".join(f"{k} = '{v}'" for k, v in values.items()) + f" WHERE userid = {uid}")


def money(uid=2):
    return n(f"SELECT money FROM users WHERE userid = {uid}")


def token(s, page):
    return re.search(r"name='verf' value='([^']+)'", s.get(page)[2]).group(1)


def post(s, page, data):
    return s.get(page, {**data, "verf": token(s, page)})[2]


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "nothing was said"


def press(sessions, page, data):
    """the same press from every login at the same moment"""
    tokens = [token(s, page) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, t):
        gate.wait()
        out.append(s.get(page, {**data, "verf": t})[2])
    ts = [threading.Thread(target=go, args=p) for p in zip(sessions, tokens)]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def pick(body, name):
    return re.findall(rf"name='{re.escape(name)}' value='(\w+)'", body)


def founding(crowd, a, b):
    print("A name and a crest")
    user(level=4, money=1000000)
    body = a.get("/family.php")[2]
    check("level 5" in body and "<form action='family.php'" not in body, "below level 5 the engraver is shut")
    user(level=5)
    a.get("/family.php", FOUND)
    check(n("SELECT COUNT(*) FROM v4_families") == 0 and money() == 1000000, "no token, no family")
    for bad in ({"name": "<b>x</b>"}, {"name": "A"}, {"name": "x" * 30}, {"shape": "octopus"}, {"a": "brass"}, {"motto": "99"}):
        post(a, "/family.php", {**FOUND, **bad})
    check(n("SELECT COUNT(*) FROM v4_families") == 0 and money() == 1000000, "tampered names, crests and mottoes are refused and cost nothing")
    out = press(crowd, "/family.php", FOUND)
    check(one("SELECT CONCAT(name, '/', crest, '/', generation) FROM v4_families") == "O'Dwyer/heater.bend.midnight.brass.crow/1", "a family is founded", said(out[0]))
    check(money() == 990000, "six presses at once: paid for once", money())
    check("O&#039;Dwyer" in b.get("/viewuser.php?u=2")[2] and "O&#039;Dwyer" in b.get("/family.php?u=2")[2], "and other players can see it")
    check("name='verf'" not in re.sub(r"(?s)^.*?class='fam-top'", "", b.get("/family.php?u=2")[2]), "without a button to press on somebody else's")


def draft(body, **more):
    d = {"do": "draft", "trait": pick(body, "trait")[0], "start[]": pick(body, "start[]")[0], "place": "sea", "wish": pick(body, "wish")[0], "heir": "", "words": "I was taller."}
    d.update(more)
    return d


def ready(s, **more):
    """papers drafted and signed, a day ago"""
    post(s, "/family.php?p=lawyer", draft(s.get("/family.php?p=lawyer&again=1")[2], **more))
    post(s, "/family.php?p=lawyer", {"do": "sign"})
    sql("UPDATE v4_families SET signed = signed - 90000 WHERE userid = 2 AND signed > 0")


def retiring(crowd, a, b):
    print("Retiring")
    user(level=79, money=1000000)
    body = a.get("/family.php?p=lawyer")[2]
    check("Stays behind" in body and "level 80" in body and "name='trait'" not in body, "at level 79 it is explained, and not offered")
    user(level=85, exp=500, money=50000000, bankmoney=30000000, cybermoney=-1, maxenergy=100, maxbrave=90, maxhp=4000, hp=4000, maxwill=2070, will=2070, job=1, location=2)
    sql("UPDATE userstats SET strength = 5000, agility = 6000, guard = 7000, labour = 800, IQ = 900 WHERE userid = 2")
    sql("INSERT INTO v4_skills (userid, skill, ranks) VALUES (2, 'x_test', 2)")
    sql("INSERT INTO coursesdone (userid, courseid) VALUES (2, 1)")
    body = a.get("/family.php?p=lawyer")[2]
    check("$30,000,000" in body and "$50,000,000" in body, "the page says what is kept and what is not, in dollars")
    check(sorted(pick(body, "trait")) == ["goodname", "hardhead", "ledger", "quiet"] and len(pick(body, "start[]")) == 3 and len(pick(body, "wish")) == 3, "four traits, three upbringings and three wishes")
    for bad in ({"trait": "gymblood"}, {"trait": "zzz"}, {"place": "moon"}, {"start[]": "zzz"}, {"wish": "zzz"}, {"heir": "<i>"}, {"heir": "player2"}):
        post(a, "/family.php?p=lawyer", draft(body, **bad))
    check(one("SELECT papers IS NULL FROM v4_families") == "1", "a trait out of reach, a made-up choice or a name in use is refused")
    out = post(a, "/family.php?p=lawyer", draft(body, trait="quiet", heir="Young Sal"))
    check("Drafted" in out and "Sign it" in out, "a draft can be read before it is signed", said(out))
    go = {"do": "retire", "generation": "1", "typed": "player1"}
    post(a, "/family.php?p=lawyer", go)
    post(a, "/family.php?p=lawyer", {"do": "sign"})
    out = post(a, "/family.php?p=lawyer", go)
    check(n("SELECT level FROM users WHERE userid = 2") == 85 and "Nothing was carried out" in out, "neither a draft nor fresh ink retires anybody")
    sql("UPDATE v4_families SET signed = signed - 90000 WHERE userid = 2")
    post(a, "/family.php?p=lawyer", {**go, "typed": "player2"})
    user(jail=5)
    post(a, "/family.php?p=lawyer", go)
    user(jail=0)
    check(n("SELECT level FROM users WHERE userid = 2") == 85, "nor the wrong name, nor from a cell")
    sql("UPDATE v4_families SET signed = signed - 8 * 86400 WHERE userid = 2")
    post(a, "/family.php?p=lawyer", go)
    check(n("SELECT level FROM users WHERE userid = 2") == 85, "and papers nobody came back for lapse")
    sql("UPDATE v4_families SET signed = signed + 8 * 86400 WHERE userid = 2")
    crystals = n("SELECT crystals FROM users WHERE userid = 2")
    item = one("SELECT itmid FROM items ORDER BY itmid LIMIT 1")
    sql(f"UPDATE items SET weapon = 200 WHERE itmid = {item}")
    sql(f"INSERT INTO v4_arms (id, item, owner, place, quality, maker, born) VALUES (700, {item}, 2, 'equip_primary', 100, (SELECT * FROM (SELECT COALESCE(MAX(maker), 'none') FROM v4_arms) x), 1)")
    user(equip_primary=item, equip_secondary=item)
    sql("INSERT INTO v4_estate (userid, vault, cash) VALUES (2, 3, 4000000) ON DUPLICATE KEY UPDATE vault = 3, cash = 4000000")
    out = press(crowd, "/family.php?p=lawyer", go)
    check(any("You are the 2nd" in x for x in out) and n("SELECT COUNT(*) FROM v4_family_elders") == 1 and one("SELECT generation FROM v4_families") == "2", "six presses at once: one retirement", [said(x) for x in out])
    row = sql("SELECT username, level, exp, bankmoney, cybermoney, maxenergy, maxbrave, maxhp, maxwill, job, location, money, crystals FROM users WHERE userid = 2")[0]
    check(row[:11] == ["Young Sal", "1", "0.0000", "0", "-1", "12", "5", "100", "2070", "0", "1"] or [str(x).split(".")[0] for x in row[:11]] == ["Young Sal", "1", "0", "0", "-1", "12", "5", "100", "2070", "0", "1"], "the heir starts at the beginning, in the family home", row)
    check(one("SELECT place FROM v4_arms WHERE id = 700") == "bag" and n(f"SELECT COALESCE(SUM(inv_qty), 0) FROM inventory WHERE inv_userid = 2 AND inv_itemid = {item}") == 1, "what they carried is in the bag: the piece as itself, the plain one on the stack, and neither twice")
    check(0 < int(row[11]) <= 5000 and int(row[12]) - crystals <= 6 and one("SELECT trust FROM v4_families") == "30000000", "with pocket money, and thirty million in trust")
    check(n("SELECT cash FROM v4_estate WHERE userid = 2") == 0 and n("SELECT vault FROM v4_estate WHERE userid = 2") == 3, "nothing was kept back in the vault at home, and the vault itself stays")
    check(n("SELECT COUNT(*) FROM v4_skills WHERE userid = 2") + n("SELECT COUNT(*) FROM coursesdone WHERE userid = 2") == 0 and float(one("SELECT GREATEST(strength, agility, guard, labour, IQ) FROM userstats WHERE userid = 2")) <= 36, "no skills, no certificates, ordinary stats")
    check(one("SELECT GROUP_CONCAT(trait) FROM v4_family_traits WHERE userid = 2") == "quiet" and n("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%has retired at level 85%'") == 1, "one trait for good, and one line in the paper")
    body = a.get("/family.php")[2]
    check("Letters from player1" in body and "class='tree'" in body and body.count("<details id=\"l-") == 1, "the first letter is waiting, and there is a portrait in the tree")
    body = b.get("/family.php?u=2&g=1")[2]
    check("I was taller." in body and "Letters from" not in body, "anybody can see the portrait, and nobody can read the letters")


def heir(crowd, a, b):
    print("Being an heir")
    # what holds an heir back
    big, small = [r[0] for r in sql("SELECT itmid FROM items ORDER BY itmid LIMIT 2")]
    sql(f"UPDATE items SET weapon = IF(itmid = {big}, 200, 4), armor = 0 WHERE itmid IN ({big}, {small})")
    sql(f"INSERT INTO inventory (inv_id, inv_itemid, inv_userid, inv_qty) VALUES (99001, {big}, 2, 1), (99002, {small}, 2, 1), (99003, {big}, 3, 1)")
    a.form("/equip_weapon.php?ID=99001", {"type": "equip_primary"})
    check(n("SELECT equip_primary FROM users WHERE userid = 2") == 0, "the old one's best weapon stays locked at level 1")
    a.form("/equip_weapon.php?ID=99002", {"type": "equip_primary"})
    check(n("SELECT equip_primary FROM users WHERE userid = 2") == int(small), "a small one does not")
    b.form("/equip_weapon.php?ID=99003", {"type": "equip_primary"})
    check(n("SELECT equip_primary FROM users WHERE userid = 3") == int(big), "and somebody who is nobody's heir is not asked")
    before = float(one("SELECT strength FROM userstats WHERE userid = 2"))
    user(energy=5, will=2070)
    a.form("/gym.php", {"stat": "Strength", "amnt": "5"})
    gain = float(one("SELECT strength FROM userstats WHERE userid = 2")) - before
    check(0 < gain < 16, "a grand house trains a level 1 heir like a level 1", gain)
    # the trust
    user(level=10)
    was = money()
    press(crowd, "/family.php", {"do": "draw"})
    got = money() - was
    check(got > 0 and n("SELECT trust FROM v4_families") == 30000000 - got and one("SELECT trust_level FROM v4_families") == "10", "the trust pays at each fifth level, once", got)
    # the name
    user(energy=1)
    user(3, level=39)
    out = press(crowd, "/family.php", {"do": "favour", "what": "kitchen"})
    check(n("SELECT energy FROM users WHERE userid = 2") == 4 and one("SELECT favours FROM v4_families") == "1", "the family name is good for one favour a week, however many ask", said(out[0]))
    out = post(b, "/family.php", {"do": "favour", "what": "kitchen"})
    check("somebody before you" in out or "Nothing" in said(out) or "kept the name" in said(out), "and for nobody who has no family", said(out))
    # the post
    sql("INSERT INTO v4_family_letters (userid, generation, letter, at) VALUES (2, 2, 'any4', UNIX_TIMESTAMP())")
    letter = one("SELECT id FROM v4_family_letters WHERE letter = 'any4'")
    out = post(b, "/family.php", {"do": "reply", "letter": letter, "way": "a"})
    check(one("SELECT reply FROM v4_family_letters WHERE letter = 'any4'") == "", "nobody else can answer their letter")
    user(money=1000000)
    press(crowd, "/family.php", {"do": "reply", "letter": letter, "way": "a"})
    paid = 1000000 - money()
    check(paid > 0 and n("SELECT COUNT(*) FROM v3_ledger WHERE note = 'in an envelope to the old one'") == 1, "an answer with money in it is posted once", paid)
    sql("UPDATE v4_family_letters SET due = 1 WHERE letter = 'any4'")
    was = n("SELECT crystals FROM users WHERE userid = 2")
    ts = [threading.Thread(target=s.get, args=("/family.php",)) for s in crowd]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(n("SELECT crystals FROM users WHERE userid = 2") == was + 14, "what comes back in the envelope comes once, however many open the door")
    sql("UPDATE v4_families SET letter_next = 1 WHERE userid = 2")
    before = n("SELECT COUNT(*) FROM v4_family_letters")
    ts = [threading.Thread(target=s.get, args=("/family.php",)) for s in crowd]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(n("SELECT COUNT(*) FROM v4_family_letters") == before + 1, "and one letter at a time")
    # the wish
    stat = {"races": "races_won", "crimes": "crimes", "fights": "fights_won", "cases": "cases", "runs": "runs", "relics": "relics", "streets": "encounters", "errands": "errands"}[one("SELECT wish FROM v4_families WHERE userid = 2")]
    post(a, "/family.php", {"do": "wish"})
    check(one("SELECT wish_done FROM v4_families WHERE userid = 2") == "0", "the wish is not done until it is")
    sql(f"INSERT INTO v3_progress (userid, stat, amount) VALUES (2, '{stat}', 100000) ON DUPLICATE KEY UPDATE amount = amount + 100000")
    was = n("SELECT crystals FROM users WHERE userid = 2")
    press(crowd, "/family.php", {"do": "wish"})
    check(n("SELECT crystals FROM users WHERE userid = 2") == was + 60 and one("SELECT gilt FROM v4_family_elders") == "1", "then the frame is gilded and it pays once")


def undoing(a, admin, admin2):
    print("Putting it back")
    elder = one("SELECT id FROM v4_family_elders")
    a.get("/staff_legacy.php", {"do": "undo", "id": elder, "sure": "1"})
    check(n("SELECT level FROM users WHERE userid = 2") == 10, "a player cannot")
    out = post(admin, "/staff_legacy.php", {"do": "undo", "id": elder})
    check("Tick the box" in out, "staff have to mean it")
    was, trust = money(), n("SELECT trust FROM v4_families WHERE userid = 2")
    press([admin, admin2], "/staff_legacy.php", {"do": "undo", "id": elder, "sure": "1"})
    row = [str(x).split(".")[0] for x in sql("SELECT u.username, u.level, u.maxenergy, u.maxhp, u.job, s.strength, s.guard FROM users u JOIN userstats s USING (userid) WHERE userid = 2")[0]]
    check(row == ["player1", "85", "100", "4000", "1", "5000", "7000"], "the name, level, bars, job and stats are back", row)
    total = money() - was + n("SELECT bankmoney FROM users WHERE userid = 2")
    check(total == 84000000 - (30000000 - trust), "and the money, what was in the vault with it, less what the trust had paid out, once for two staff at once", total)
    check(n("SELECT COUNT(*) FROM v4_skills WHERE userid = 2") == 1 and n("SELECT COUNT(*) FROM v4_family_traits") == 0 and one("SELECT CONCAT(generation, '/', trust) FROM v4_families WHERE userid = 2") == "1/0", "skills back, the trait and the trust gone")
    user(money=1000000, bankmoney=0)
    ready(a)
    out = post(a, "/family.php?p=lawyer", {"do": "retire", "generation": "1", "typed": "player1"})
    check(one("SELECT generation FROM v4_families WHERE userid = 2") == "2", "and they can retire again, for real", said(out))


def works(crowd, a, b, admin, admin2):
    print("Great works")
    # a full city, where a work costs its full price and takes level 40 (up_ballot.py has the small one)
    sql("SET sql_mode = ''; INSERT INTO users (username, login_name, user_level, level, signedup, laston) SELECT CONCAT('crowd', seq), CONCAT('crowd', seq), 1, 1, 1, UNIX_TIMESTAMP() FROM seq_1_to_100")
    user(level=85, money=100000000, location=1, jail=0, hospital=0)
    user(3, level=39, money=100000000, location=1, jail=0, hospital=0)
    start = {"do": "found", "kind": "statue", "as": "me", "builder": "firm"}
    user(3, level=40)
    held = token(b, "/works.php")
    user(3, level=39)
    b.get("/works.php", {**start, "verf": held})
    a.get("/works.php", start)
    post(a, "/works.php", {**start, "as": "zzz"})
    post(a, "/works.php", {**start, "kind": "pyramid"})
    check(n("SELECT COUNT(*) FROM v4_works") == 0 and money() == 100000000 == money(3), "not below level 40, not without a token, not with a made-up name or building")
    press(crowd, "/works.php", start)
    check(n("SELECT COUNT(*) FROM v4_works") == 1 and money() == 99400000, "six spades at once: one statue, one payment", money())
    user(3, level=45)                             # so that there is always a form on their page to press
    out = post(a, "/works.php", {**start, "kind": "park"})
    check("plot already" in out and money() == 99400000, "one thing to a plot", said(out))
    work = one("SELECT id FROM v4_works")
    give = {"do": "give", "work": work}
    post(b, "/works.php", {**give, "amount": "-5000"})
    post(b, "/works.php", {**give, "amount": "10"})
    held = token(b, "/works.php")
    user(3, location=2)
    b.get("/works.php", {**give, "amount": "5000", "verf": held})
    user(3, location=1)
    check(money(3) == 100000000, "nothing negative, nothing tiny, and not from another city", (money(3), sql("SELECT userid, stage, amount FROM v4_work_gifts"), sql("SELECT delta, note, page FROM v3_ledger WHERE userid = 3")))
    both = crowd + [b]
    press(both, "/works.php", {**give, "amount": "3000000"})
    gone = 99400000 - money() + 100000000 - money(3)
    check(gone == 5400000 and n("SELECT raised FROM v4_works") == 6000000, "seven gifts at once: the stage takes what it needs and not a dollar more", gone)
    check(n("SELECT SUM(amount) FROM v4_work_gifts") == 6000000 == n("SELECT SUM(total) FROM v4_work_givers") == n("SELECT total FROM v4_works"), "and the books agree")
    check(one("SELECT state FROM v4_works") == "building" and "going up" in a.get("/works.php")[2], "it is paid for, so it goes up")
    post(b, "/works.php", {**give, "amount": "5000"})
    check(n("SELECT total FROM v4_works") == 6000000, "and takes nothing while it does")
    # trouble
    sql("UPDATE v4_works SET trouble = 'bones', delay = 100000, until = UNIX_TIMESTAMP() + 300000")
    was = money()
    press(crowd, "/works.php", {"do": "pay", "work": work})
    left = n("SELECT CAST(until AS SIGNED) - UNIX_TIMESTAMP() FROM v4_works")
    check(was - money() == 180000 and 199000 < left <= 200000 and one("SELECT trouble FROM v4_works") == "", "trouble is paid away once, and the days come back", (was - money(), left))
    # the rest of it
    for stage in (2, 3):
        sql("UPDATE v4_works SET until = 1 WHERE state = 'building'")
        sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_works_due'")
        ts = [threading.Thread(target=s.get, args=("/index.php",)) for s in crowd]
        [t.start() for t in ts]
        [t.join() for t in ts]
        check(one("SELECT CONCAT(state, stage, '/', raised) FROM v4_works") == f"raising{stage}/0", f"stage {stage - 1} is finished by whoever next looks at any page")
        post(a, "/works.php", {**give, "amount": "50000000"})
    sql("UPDATE v4_works SET until = 1, trouble = ''")
    sql("UPDATE settings SET conf_value = '1' WHERE conf_name = 'engine_works_due'")
    ts = [threading.Thread(target=s.get, args=("/index.php",)) for s in crowd]
    [t.start() for t in ts]
    [t.join() for t in ts]
    check(one("SELECT state FROM v4_works") == "open" and n("SELECT COUNT(*) FROM v4_wire WHERE text LIKE '%Statue has opened%'") == 1, "it opens once, and it is in the paper")
    body = a.get("/index.php")[2]
    check("w=statue4" in body and "Bunting" in body, "it stands in the skyline of every page there")
    pic = a.get("/art.php?k=city&id=1&p=night&v=1&w=statue4")[2]
    check(len(pic) > len(a.get("/art.php?k=city&id=1&p=night&v=1")[2]) and "<script" not in a.get("/art.php?k=city&id=1&p=night&v=1&w=%3Cscript%3E")[2], "the picture draws it, and ignores anything else")
    # upkeep
    kept = one("SELECT kept FROM v4_works")
    was = money()
    press(crowd, "/works.php", {"do": "keep", "work": work, "kept": kept})
    check(was - money() == 100000 and n("SELECT kept FROM v4_works") == int(kept) + 7 * 86400, "a week of upkeep is paid once for each time you look", was - money())
    post(b, "/works.php", {"do": "fund", "work": work, "kept": one("SELECT kept FROM v4_works")})
    check(n("SELECT COUNT(*) FROM v4_work_gifts WHERE stage = 0") == 1 and n("SELECT COALESCE(SUM(spent), 0) FROM v4_hall_fund") == 0, "only the Don can spend the city's money on it")
    week = time.strftime("%G-W%V")
    sql(f"INSERT INTO v4_hall_terms (city, week, userid) VALUES (1, '{week}', 3) ON DUPLICATE KEY UPDATE userid = 3, ousted = 0")
    sql("INSERT INTO v4_hall_fund (city, balance) VALUES (1, 150000) ON DUPLICATE KEY UPDATE balance = 150000")
    was = money(3)
    for _ in range(2):
        out = post(b, "/works.php", {"do": "fund", "work": work, "kept": one("SELECT kept FROM v4_works")})
    check(n("SELECT balance FROM v4_hall_fund WHERE city = 1") == 50000 and money(3) == was and "city fund does not hold" in out, "the Don pays a week from it, and never more than it holds", said(out))
    sql("UPDATE v4_works SET kept = 5")
    sql("UPDATE settings SET conf_value = '5' WHERE conf_name = 'engine_works_due'")
    a.get("/index.php")
    check(one("SELECT shut FROM v4_works") == "1" and "Shut" in a.get("/works.php")[2], "when nobody pays, it shuts")
    post(b, "/works.php", {"do": "keep", "work": work, "kept": "5"})
    check(one("SELECT shut FROM v4_works") == "0", "and one week opens it again")
    # staff
    check(n("SELECT SUM(amount) FROM v4_work_gifts") == n("SELECT total FROM v4_works") - 100000 == n("SELECT SUM(total) FROM v4_work_givers"), "every dollar is in the book")
    due = [n(f"SELECT COALESCE(SUM(amount), 0) FROM v4_work_gifts WHERE userid = {u}") for u in (2, 3)]
    was = [money(), money(3)]
    post(admin, "/staff_legacy.php", {"do": "name", "id": work, "name": "Harrow"})
    check(one("SELECT name FROM v4_works") == "Harrow Statue", "staff can change a name")
    press([admin, admin2], "/staff_legacy.php", {"do": "remove", "id": work, "sure": "1"})
    check([money() - was[0], money(3) - was[1]] == due and n("SELECT COUNT(*) FROM v4_works") == 0 and "w=statue" not in a.get("/index.php")[2], "and take it down, with everybody paid back once", due)


def masters(crowd, a):
    print("The book of masters")
    sql("DELETE FROM v3_progress WHERE userid = 2")
    user(level=99)
    post_open = {"do": "open"}
    check("opens at level 100" in a.get("/mastery.php")[2], "it is shut below level 100")
    user(level=100)
    sql("INSERT INTO v3_progress (userid, stat, amount) VALUES (2, 'crimes', 5000)")
    press(crowd, "/mastery.php", post_open)
    check(n("SELECT COUNT(*) FROM v4_masters") == 1 and "0 of 100 points" in a.get("/mastery.php")[2], "it opens empty, whatever came before")
    sql("UPDATE v3_progress SET amount = 5260 WHERE userid = 2 AND stat = 'crimes'")
    press(crowd, "/mastery.php", {"do": "sign", "craft": "crime"})
    check(one("SELECT ranks FROM v4_masters") == "crime=2", "six pens: both lines earned are signed and no more", one("SELECT ranks FROM v4_masters"))
    post(a, "/mastery.php", {"do": "sign", "craft": "wheel"})
    post(a, "/mastery.php", {"do": "wear", "title": "crime.4"})
    post(a, "/mastery.php", {"do": "mend"})
    check(one("SELECT CONCAT(ranks, '/', title) FROM v4_masters") == "crime=2/", "nothing unearned can be signed or worn")
    post(a, "/mastery.php", {"do": "wear", "title": "crime.0"})
    check("Light-Fingered" in a.get("/viewuser.php?u=2")[2], "a title goes on the profile")
    crime = sql("SELECT crimeID, crimeBRAVE FROM crimes ORDER BY crimeBRAVE, crimeID LIMIT 1")[0]
    post(a, "/mastery.php", {"do": "choose", "crime": crime[0]})
    user(brave=3 * int(crime[1]), maxbrave=50, jail=0, hospital=0)
    out = post(a, "/mastery.php", {"do": "crimes"})
    did = re.search(r"(\d+) of (\d+) came off", out)
    left = n("SELECT brave FROM users WHERE userid = 2")
    check(did and 1 <= int(did.group(2)) <= 3 and left == 3 * int(crime[1]) - int(did.group(2)) * int(crime[1]), "the usual spends the brave it uses and stops when it runs out", said(out))


def main():
    port = int(os.environ.get("MCC_TEST_PORT", "22080"))
    with Server(port) as srv:
        base = srv.base
        a = Session(base)
        a.login("player1", "playerpass1")
        a.get("/index.php")                       # the first page load brings the database up to date
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        crowd = [a]
        for _ in range(5):
            s = Session(base)
            s.login("player1", "playerpass1")
            crowd.append(s)
        b, admin, admin2 = Session(base), Session(base), Session(base)
        b.login("player2", "playerpass2")
        admin.login("admin", "adminpass1")
        admin2.login("admin", "adminpass1")
        founding(crowd, a, b)
        retiring(crowd, a, b)
        heir(crowd, a, b)
        undoing(a, admin, admin2)
        works(crowd, a, b, admin, admin2)
        masters(crowd, a)
        srv.log.flush()
        bad = [x for x in open(srv.log.name, encoding="latin-1") if re.search(r"PHP (Warning|Notice|Deprecated|Fatal|Parse)", x)]
        check(not bad, "no PHP errors were logged", bad[:3])
    print(f"\n{failed} failed" if failed else "\nall good")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
