#!/usr/bin/env python3
"""The daily paper: made once, about what happened, kept as it was; the safe, the small ads, and what must never be printed.

    MCC_TEST_PORT=8906 python3 tests/v4/courier.py        (wipes the editions and the Wire of the game it is run in)
"""
import concurrent.futures as cf
import html
import json
import os
import re
import subprocess
import sys
from urllib.parse import quote

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "8906"))
BAD = r"(Fatal error|Parse error|Uncaught|Warning</b>|Warning:|Notice:|Deprecated:|Undefined |A critical error|SQLSTATE|Something broke)"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


def together(calls):
    with cf.ThreadPoolExecutor(len(calls)) as pool:
        return [f.result() for f in [pool.submit(c) for c in calls]]


def log_in(srv, user, password):
    s = Session(srv.base)
    ok, detail = s.login(user, password)
    if not ok:
        raise SystemExit(f"FAIL  {user} cannot log in: {detail}")
    return s


def token(page, action, name="verf"):
    """the token of the form that posts to this address (or has this field)"""
    for form in re.findall(r"<form\b.*?</form>", page, re.S):
        if action in html.unescape(form):
            return re.search(rf"name='{name}' value='([^']+)'", form).group(1)
    return ""


def said(page):
    m = re.search(r"data-outcome='(\w+)' role='status'><h4>(.*?)</h4>(.*?)</section>", page, re.S)
    return (m.group(1), re.sub("<[^>]+>", " ", m.group(2) + " " + m.group(3))) if m else ("", "")


def sheet(page):
    """the paper itself, without the menu round it, the live box and the forms' tokens"""
    m = re.search(r"<div class='np-front'>.*?<footer", page, re.S)
    return re.sub(r"value='[^']*'", "", re.sub(r"<section class='np-(?:late|wanted)'>.*?</section>", "", m.group(0), flags=re.S)) if m else ""


def anew():
    sql("DELETE FROM v4_courier")
    sql("DELETE FROM v4_courier_safe")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_courier_day'")


def wire(kind, who, text, city=1, at="@y"):
    sql(f"INSERT INTO v4_wire (kind, userid, city, text, at) VALUES ('{kind}', {who}, {city}, '{text}', {NOON if at == '@y' else at})")


FRONT = "/newspaper.php"
with Server(PORT) as srv:
    p1, p2, p3, admin = (log_in(srv, *u) for u in (("player1", "playerpass1"), ("player2", "playerpass2"), ("player3", "playerpass3"), ("admin", "adminpass1")))
    sql("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'use_timestamps_over_crons'")
    p1.get("/index.php")
    today = one("SELECT day FROM v4_courier")
    check(num("SELECT COUNT(*) FROM v4_courier") == 1 and one("SELECT conf_value FROM settings WHERE conf_name = 'engine_courier_day'") == today, "the first page anybody opens has the paper made", today)
    NOON = int(subprocess.run(["php", "-r", f"include '{ROOT}/config.php'; echo strtotime('{today}') - 43200;"], capture_output=True, text=True).stdout.strip()[-10:])
    sql("UPDATE users SET level = 6, money = 100000, hospital = 0, jail = 0 WHERE userid < 5")
    for t in ("v4_wire", "v4_souls_news", "v4_living_log", "v4_share_days", "v4_small_ads", "attacklogs", "v4_track_races", "v4_law_cases", "v3_spouses"):
        sql(f"DELETE FROM {t}")
    res = num("SELECT userid FROM users WHERE userid > 4 LIMIT 1")
    if res == 0:
        sql("SET SESSION sql_mode = ''; INSERT INTO users (username, login_name, userpass, email, level, user_level, location) VALUES ('Old Mossop (resident)', 'oldmossop', '', 'm@example.invalid', 3, 1, 1)")
        res = num("SELECT MAX(userid) FROM users")
    else:
        sql(f"UPDATE users SET username = 'Old Mossop (resident)' WHERE userid = {res}")

    # ---- a day with news in it
    wire("heist", 2, "pulled off the Fish Market job with 2 others and got away with $900,000")
    wire("gang", 3, "led The Late Tram to war with The Quiet Men")
    wire("level", res, "reached level 30")
    wire("event", 4, "found a <b>bold</b> thing in the river")
    wire("fight", 4, "was photographed with ink to the elbows, and no newspaper")
    wire("crime", 0, "Old Fence was taken in for questioning. Somebody has been talking")
    wire("level", 4, "reached level 99", at=NOON - 86400 * 3)
    sql("UPDATE papercontent SET content = 'Big news<script>alert(1)</script>\nThe rest of it'")
    anew()
    many = [log_in(srv, "player2", "playerpass2") for _ in range(5)]
    pages = together([lambda s=s: s.get(FRONT)[2] for s in many])
    check(num("SELECT COUNT(*) FROM v4_courier") == 1 and all("np-lead" in p for p in pages) and len({sheet(p) for p in pages}) == 1, "five first readers at once: one edition, and the same one", [len(p) for p in pages])
    page = p1.get(FRONT)[2]
    data = json.loads(one("SELECT data FROM v4_courier"))
    check(not re.search(BAD, page), "the page is whole", re.findall(BAD + ".{0,200}", page))
    check(data["lead"]["t"] == "war" and 3 <= len(data["lead"]["p"]) <= 4 and data["seconds"][0]["t"] == "heist", "a war leads, and the robbery is beside it", (data["lead"], [s["t"] for s in data["seconds"]]))
    front = sheet(page)
    check("The Late Tram" in front and "$900,000" in front and front.count("<figure><svg") == 2 and "viewuser.php?u=3" in front, "with a headline, a picture and the names")
    check("&lt;b&gt;bold" in front and "<b>bold" not in page, "what anybody typed is escaped")
    check("ink to the elbows" not in front and "has been talking" not in front and "level 99" not in front, "no dirt, no informers, nothing old")
    check("Old Mossop" in front and re.search(r"Old Mossop.{0,120}resident", front, re.S) is not None, "a resident is said to be one", re.findall(r".{0,80}Old Mossop.{0,160}", front))
    check("<h4>Big news" in page and "The rest of it" in page and "<script>alert(1)" not in page, "the staff's own column is at the top")
    check(all(x in page for x in ("From the courts", "Weather", "Sport", "Money", "Small ads", "The Night Porter", "safe", "press.php")) and "MonoPaper" not in page, "and all the pages are there")
    q = int(re.search(r'class="foot">(\d+) quer', page).group(1))
    check(q <= 24, "in 24 queries or fewer", q)
    p1.get(FRONT)
    wire("event", 2, "is the new Don of Harrow Cross, on 12 votes. The policy: Cheap trains")
    check(sheet(p2.get(FRONT)[2]) == sheet(p1.get(FRONT)[2]) and sheet(p1.get(FRONT)[2]) == front, "what comes out later does not change it")

    # ---- the safe
    code = data["safe"]["code"]
    check(code not in re.sub(r"<svg.*?</svg>", "", front, flags=re.S), "the answer is not on the page")

    def turn(s, guess, page=None):
        page = page or s.get(FRONT)[2]
        return s.get(FRONT + "?do=safe", {"code": guess, "verf": token(page, "do=safe")})[2]
    check("goes" in said(turn(p2, "12"))[1] or "Three figures" in said(turn(p2, "12"))[1], "two figures are not a go")
    wrong = [w for w in ("111", "222", "333", "444") if w != code][:3]
    check("2 more goes" in said(turn(p2, wrong[0]))[1] and "tried that" in said(turn(p2, wrong[0]))[1], "a wrong go counts once")
    turn(p2, wrong[1])
    r = turn(p2, wrong[2])
    check("tomorrow" in said(r)[1] and "do=safe" not in r, "after three the handle locks", said(r))
    locked = p2.get(FRONT + "?do=safe", {"code": code, "verf": token(p1.get(FRONT)[2], "do=safe")})[2]
    check(num("SELECT opened FROM v4_courier_safe WHERE userid = 3") == 0, "and stays locked", said(locked))
    before = num("SELECT money FROM users WHERE userid = 2")
    ones = [log_in(srv, "player1", "playerpass1") for _ in range(4)]
    got = [(s, s.get(FRONT)[2]) for s in ones]
    out = together([lambda s=s, g=g: said(turn(s, code, g))[0] for s, g in got])
    paid = num("SELECT money FROM users WHERE userid = 2") - before
    check(out.count("win") == 1 and 0 < paid <= 5000, "opened by four hands at once, it pays once, and little", (out, paid))
    check(said(p3.get(FRONT + "?do=safe", {"code": code})[2])[0] == "info" and num("SELECT COUNT(*) FROM v4_courier_safe WHERE userid = 4") == 0, "not without a token")

    # ---- the next day
    old = "2026-01-15"
    sql(f"UPDATE v4_courier SET day = '{old}'")
    sql(f"UPDATE v4_courier_safe SET day = '{old}'")
    sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_courier_day'")
    page = p1.get(FRONT)[2]
    check("No. 2," in page and f"The last one was {code}. One reader opened it: <a href='viewuser.php?u=2'>" in page, "the next edition says how the last safe went", re.findall(r"np-was.{0,200}", page))
    check(json.loads(one(f"SELECT data FROM v4_courier WHERE day = '{today}'"))["lead"]["t"] == "don", "and leads with what came out later")
    sql("UPDATE papercontent SET content = 'Something else'")
    back = p2.get(f"/newspaper.php?day={old}")[2]
    check("The Late Tram" in back and "$900,000" in back and "Big news" in back and "Something else" not in back and f"It was <b>{code}</b>" in back and "Stop press" not in back, "the old one opens by its date, as it was, with the answer")
    check(not re.search(BAD, back) and sheet(p3.get(f"/newspaper.php?day={old}")[2]) == sheet(back), "the same for everybody")
    r = p2.get("/newspaper.php?see=back")[2]
    check(f"newspaper.php?day={old}" in p2.get("/newspaper.php?see=back&month=2026-01")[2] and r.count("<li><a href='newspaper.php?day=") == 2, "and it is in the list")
    for bad in ("2031-01-01", "x' OR 1=1 -- ", "2026-01-16"):
        r = p1.get("/newspaper.php?day=" + quote(bad))[2]
        check("no paper for that day" in r and not re.search(BAD, r), f"no paper for {bad[:12]}")

    # ---- names kept out
    r = p3.get(FRONT, {"do": "unname", "out": "1", "tk": token(p3.get(FRONT)[2], "value='unname'", "tk")})[2]
    check(num("SELECT COUNT(*) FROM v3_perks WHERE userid = 4 AND perk = 'unnamed'") == 1 and "print my name again" in r, "anybody can ask to be left out", said(r))
    sql("UPDATE users SET username = 'Quietly' WHERE userid = 4")
    wire("event", 4, "bought an island and called it Dunmoor")
    wire("event", 2, "shook hands with Quietly at the bridge")
    sql("UPDATE users SET fedjail = 1 WHERE userid = 3")
    anew()
    page = p1.get(FRONT)[2]
    check("Dunmoor" not in sheet(page) and "Quietly" not in sheet(page).split("The fullest pockets")[0] and "Quietly" not in sheet(page), "and then they are not in it, nor when somebody else names them")
    check("The Late Tram" not in sheet(page), "nor is anybody the staff have locked up")
    sql("UPDATE users SET fedjail = 0")
    sql("UPDATE users SET username = 'player3' WHERE userid = 4")

    # ---- a quiet day
    sql("DELETE FROM v4_wire")
    anew()
    page = p1.get(FRONT)[2]
    data = json.loads(one("SELECT data FROM v4_courier"))
    check(data["lead"]["t"] == "city" and len(data["seconds"]) == 3 and page.count("<figure><svg") == 2 and not re.search(BAD, page), "when nothing happened there is a paper all the same", data["lead"])

    # ---- small ads
    ADS = "/newspaper.php?see=ads"

    def place(s, text, days=1, kind="sell", page=None):
        page = page or s.get(ADS)[2]
        return s.get(ADS + "&do=ad", {"kind": kind, "text": text, "days": str(days), "verf": token(page, "do=ad")})[2]
    money = num("SELECT money FROM users WHERE userid = 2")
    r = place(p1, "One <img src=x onerror=alert(1)> crowbar & a hat", 3)
    check(said(r)[0] == "win" and money - num("SELECT money FROM users WHERE userid = 2") == 1100 and "&lt;img src=x" in r and "<img src=x" not in r, "an ad costs what it says, and is escaped", said(r))
    check("&lt;img src=x" in p2.get(FRONT)[2] and "<img src=x" not in p2.get(FRONT)[2], "it is on the front page at once")
    more = [log_in(srv, "player1", "playerpass1") for _ in range(4)]
    got = [(s, s.get(ADS)[2]) for s in more]
    out = together([lambda s=s, g=g, i=i: said(place(s, f"Second ad number {i}", 1, "word", g))[0] for i, (s, g) in enumerate(got)])
    check(out.count("win") == 1 and num("SELECT COUNT(*) FROM v4_small_ads") == 2 and money - num("SELECT money FROM users WHERE userid = 2") == 1500, "two at a time, however many hands", out)
    bad = [said(place(p2, "short", 1))[1], said(place(p2, "x" * 121, 1))[1], said(place(p2, "long enough", 5))[1], said(place(p2, "long enough", 1, "drugs"))[1]]
    check(all("Not placed" in b for b in bad) and num("SELECT COUNT(*) FROM v4_small_ads") == 2, "not too short, too long, for odd days or odd kinds", bad)
    sql("UPDATE users SET money = 10 WHERE userid = 3")
    check("on you" in said(place(p2, "I am broke, as anybody can see"))[1] and num("SELECT money FROM users WHERE userid = 3") == 10, "not without the money")
    sql("UPDATE users SET money = 100000, level = 1 WHERE userid = 3")
    check("do=ad'" not in html.unescape(p2.get(ADS)[2]) and "level 3" in p2.get(ADS)[2], "nor below level 3")
    sql("UPDATE users SET level = 6, forumban = 5 WHERE userid = 3")
    check("banned from writing" in p2.get(ADS)[2], "nor when banned from writing")
    sql("UPDATE users SET forumban = 0 WHERE userid = 3")
    ad = num("SELECT MIN(id) FROM v4_small_ads")
    tk = token(p2.get(ADS)[2], "adreport", "tk")
    n = num("SELECT COUNT(*) FROM preports")
    first, again = p2.get(ADS, {"do": "adreport", "id": ad, "tk": tk})[2], p2.get(ADS, {"do": "adreport", "id": ad, "tk": tk})[2]
    check(num("SELECT COUNT(*) FROM preports") == n + 1 and "Reported" in said(first)[1] and "already" in said(again)[1], "a reader reports one, once, to the reports staff read", (said(first), said(again)))
    p2.get(ADS, {"do": "adpull", "id": ad, "tk": tk})
    p2.get(ADS, {"do": "adback", "id": ad, "tk": tk})
    check(num(f"SELECT COUNT(*) FROM v4_small_ads WHERE id = {ad} AND state = 'on' AND ends > placed + 3600") == 1, "a reader cannot take out what is not theirs")
    r = admin.get(ADS, {"do": "adpull", "id": ad, "tk": token(admin.get(ADS)[2], "adpull", "tk")})[2]
    check(one(f"SELECT state FROM v4_small_ads WHERE id = {ad}") == "pulled" and "crowbar" not in p2.get(FRONT)[2] and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%small ad%'") == 1, "staff can, and the writer is told", said(r))
    ad = num("SELECT MAX(id) FROM v4_small_ads")
    p1.get(ADS, {"do": "adback", "id": ad, "tk": token(p1.get(ADS)[2], "adback", "tk")})
    check("Second ad" not in p2.get(ADS)[2], "and anybody can take back their own")

    # ---- staff
    r = p1.get("/newspaper.php?see=desk")[2]
    check("Take words out" not in r, "the desk is not for players")
    p1.get("/newspaper.php?see=desk&do=name", {"name": "Mine", "verf": "x"})
    page = admin.get("/newspaper.php?see=desk")[2]
    r = admin.get("/newspaper.php?see=desk&do=name", {"name": "The Harrow <i>Bugle</i>", "verf": token(page, "do=name")})[2]
    check(one("SELECT conf_value FROM settings WHERE conf_name = 'paper_name'") == "The Harrow Bugle" and "The Harrow Bugle</h3>" in p1.get(FRONT)[2] and "Harrow Bugle" in p1.get("/press.php")[2], "the owner can call it something else", said(r))
    wire("heist", 2, "pulled off the Fish Market job and got away with $900,000")
    anew()
    p1.get(FRONT)
    page = admin.get("/newspaper.php?see=desk")[2]
    r = admin.get("/newspaper.php?see=desk&do=strike", {"day": today, "words": "player1", "verf": token(page, "do=strike")})[2]
    page = p2.get(FRONT)[2]
    check("Struck out" in said(r)[1] and "$900,000" in page and "viewuser.php?u=2'" not in sheet(page) and "name is withheld" in page and num("SELECT COUNT(*) FROM stafflog WHERE action LIKE '%player1%paper%'") == 1, "and a name can be taken out of an edition, with a line in the log", said(r))
    sql("UPDATE settings SET conf_value = 'The Evening Courier' WHERE conf_name = 'paper_name'")
    for path in (FRONT, "/newspaper.php?see=back", ADS, "/newspaper.php?see=desk"):
        r = admin.get(path)[2]
        q = int(re.search(r'class="foot">(\d+) quer', r).group(1))
        check(q <= 24 and not re.search(BAD, r), f"{path} is whole, in {q} queries")

r = subprocess.run(["php", "tests/v4/courier_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
print(r.stdout, end="")
failed += r.stdout.count("FAIL  ")
check(r.returncode == 0 and r.stdout.count("ok    ") == 15, "every question about the engine was asked", r.stdout[-300:] + r.stderr[-500:])
print(f"{failed} failed" if failed else "all good")
sys.exit(1 if failed else 0)
