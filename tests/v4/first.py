#!/usr/bin/env python3
"""The first ten minutes, walked the way the pages say.

    python3 tests/v4/first.py        (needs a fresh game from tools/dev/setup.php; puts the ready-made city in it, so the database in config.php is WIPED)

A new account is made through the real page. From then on the test does only what somebody would do who reads: it presses the
one gold button at the top of the home page, does what is asked on the page it opens, and comes back. If a step leads to a page
where it cannot be done, or the next one is not shown, that is a failure. Luck is taken out of the crime and the fight.
"""
import html
import os
import re
import subprocess
import sys

HERE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(HERE, "tools", "dev"))
from gamelib import ROOT, Server, Session, config, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", 18910))
BAD = r"Critical Error|<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught \w+|QUERY ERROR|mysqli_sql_exception"
NAME, WORD = "Ada Quill", "harbour-22-lamp"
failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"), flush=True)
    failed += 0 if ok else 1
    return bool(ok)


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def words(s):
    s = re.sub(r"<(style|script|svg)\b.*?</\1>", " ", s, flags=re.S)
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", s))).strip()


def attr(tag, name):
    m = re.search(rf"\b{name}=(['\"])(.*?)\1", tag, re.S)
    return html.unescape(m.group(2)) if m else None


class Phone:
    """Reads a page and presses what is on it. Knows nothing of the game's addresses beyond the front door."""

    def __init__(self, base):
        self.s, self.at, self.page = Session(base), "", ""

    def go(self, href, data=None):
        for _ in range(4):
            href = href.split("#")[0]
            code, headers, self.page = self.s.get("/" + href.lstrip("/"), data)
            self.at = href
            if code not in (301, 302, 303):
                break
            href, data = headers.get("Location"), None
        if code != 200 or re.search(BAD, self.page):
            check(False, f"{href} opens", (code, words(self.page)[:300]))
        return self.page

    def link(self, text, within=None):
        """the address of the first link that says this, or None"""
        for tag, inner in re.findall(r"(<a\b[^>]*>)(.*?)</a>", self.page if within is None else within, re.S):
            if text in words(inner):
                return attr(tag, "href")
        return None

    def press(self, text, near="", **typed):
        """send the first form with a live button that says this (and, with near, that comes after those words), as a browser would"""
        page = self.page[self.page.index(near):] if near in self.page else ""
        for tag, inner in re.findall(r"(<form\b[^>]*>)(.*?)</form>", page, re.S):
            for button, label in re.findall(r"(<button\b[^>]*>)(.*?)</button>", inner, re.S) + [(b, attr(b, "value") or "") for b in re.findall(r"<input\b[^>]*type='submit'[^>]*>", inner)]:
                if text not in words(label) or re.search(r"\sdisabled\b", button):
                    continue
                data = {attr(i, "name"): attr(i, "value") or "" for i in re.findall(r"<input\b[^>]*>", inner) if attr(i, "name") and attr(i, "type") not in ("submit", "radio", "checkbox")}
                for i in re.findall(r"<input\b[^>]*type=['\"]radio['\"][^>]*>", inner):
                    if attr(i, "name") not in data or " checked" in i:
                        data[attr(i, "name")] = attr(i, "value")
                for name, options in re.findall(r"<select\b[^>]*name=['\"]([^'\"]+)['\"][^>]*>(.*?)</select>", inner, re.S):
                    data[name] = attr(re.search(r"<option\b[^>]*>", options).group(0), "value")
                if attr(button, "name"):
                    data[attr(button, "name")] = attr(button, "value") or ""
                self.go(attr(tag, "action") or self.at, {**data, **typed})
                return True
        return False

    def lead(self):
        """what the home page puts first: (title, the button's words, where it goes or None for a form)"""
        self.go("index.php")
        m = re.search(r"<section class='lead'>(.*?)</section>", self.page, re.S)
        if not m:
            return "", "", None
        title = words(re.search(r"<h2>(.*?)</h2>", m.group(1), re.S).group(1))
        link = re.search(r"<a class='btn big' href='([^']+)'>(.*?)</a>", m.group(1), re.S)
        button = re.search(r"<button[^>]*>(.*?)</button>", m.group(1), re.S)
        return title, words((link.group(2) if link else button.group(1)) if link or button else ""), html.unescape(link.group(1)) if link else None

    def strip(self):
        m = re.search(r"<div class='notice n-first[^>]*>(.*?)</div>", self.page, re.S)
        return words(m.group(1)) if m else ""


def money():
    return int(one(f"SELECT money FROM users WHERE username = '{NAME}'"))


def follow(p, title):
    """press the button at the top of home and be where it says"""
    said, button, href = p.lead()
    ok = check(said == title and href, f"home leads with: {title}", (said, button, href))
    if href:
        p.go(href)
    return ok


def collect(p, pays, what):
    """a step is done: the page it was done on says so, and home pays for it"""
    check(f"Collect ${pays}" in p.strip(), f"{what}: the page it was done on says there is something to collect", (p.at, p.strip(), words(p.page)[:300]))
    had = money()
    link = p.link("Collect")
    check(link == "index.php", "and the way to it is a link", link)
    said, button, _ = p.lead()
    check(button == f"Collect ${pays}" and p.page.count("name='guide' value='collect'") == 1, "home leads with collecting, once on the page", (said, button))
    p.press("Collect")
    check(money() == had + pays, f"and pays ${pays}", (had, money()))


def newcomer(srv):
    print("In at the door")
    p = Phone(srv.base)
    p.go("login.php")
    door = p.link("Create a free account")
    check(door, "the front door has a way in for somebody new")
    p.go(door or "register.php")
    check(p.press("Create account", username=NAME, password=WORD, cpassword=WORD, email="ada@example.test"), "the form can be sent")
    check(p.at == "index.php" and f"{NAME}" in p.page and "name='password'" not in p.page, "a new player is let straight in, and is not asked for the password again", (p.at, words(p.page)[:200]))
    uid = one(f"SELECT userid FROM users WHERE username = '{NAME}'")
    check(int(one(f"SELECT last_login FROM users WHERE userid = {uid}")) > 0, "and counts as having logged in")
    home = words(p.page)
    check("1970" not in re.sub(r"[0-9A-Za-z+/=_-]{16,}", "", home) and "Back again" not in home, "nobody new is welcomed back")
    check(all(x in home for x in ("Energy 12 of 12 for the gym and for fights", "Brave 5 of 5 for crimes", "Will 100 of 100")), "the three bars are named, counted and explained", home[:500])
    top = re.split(r"<details class='later'", p.page)
    check(len(top) == 2 and "class='today'" not in top[0] and "class='you'" not in top[0] and "class='next'" not in p.page, "one thing to do is shown, and the rest of the desk waits in a fold")
    check(all(x in top[-1] for x in ("class='today'", "class='you'", "name='pn_update'")), "nothing is missing from it")
    p.go("loggedin.php")
    check(p.at == "index.php", "logging in on the first day goes home as well", p.at)
    return p, uid


def ten_minutes(p, uid):
    print("The first ten minutes")
    sql("UPDATE crimes SET crimePERCFORM = '100'")
    follow(p, "Get away with three crimes")
    easy = one("SELECT crimeNAME FROM crimes ORDER BY crimeBRAVE, crimeID LIMIT 1")
    fold = [f for f in re.findall(r"<details class='kind'[^>]*>.*?</details>", p.page, re.S) if easy in html.unescape(f)]
    check(not fold or fold[0].startswith("<details class='kind' open"), "the easiest crime is in sight, not in a closed fold", easy)
    for n in (1, 2, 3):
        check(p.press("Do it", near=html.escape(easy, quote=True)), f"it can be pressed, time {n}", words(p.page)[:300])
        if n < 3:
            check(f"{n} of 3" in p.strip(), "and the page keeps count", p.strip())
    check(int(one(f"SELECT money FROM users WHERE userid = {uid}")) > 100, "crime pays at once")
    collect(p, 250, "three crimes")

    follow(p, "Finish the first chapter of the story")
    check(p.press("Take the room key"), "the first chapter can be finished as soon as it leads", words(p.page)[:400])
    collect(p, 500, "the story")

    follow(p, "Buy something in a shop")
    arms = ""
    for tag in dict.fromkeys(re.findall(r"href='(shops\.php\?shop=\d+)'", p.page)):
        p.go(tag)
        arms = arms or (p.at if "Weapon, power" in words(p.page) else "")
    check(arms, "a shop in the first city sells a weapon")
    p.go(arms)
    before = money()
    names = [re.escape(html.escape(n, quote=True)) for n, in sql(f"SELECT itmname FROM items WHERE weapon > 0 AND itmbuyprice <= {before} * 0.8 AND itmbuyable = 1 ORDER BY weapon DESC")]
    here = next((html.unescape(n.replace("\\", "")) for n in names if n.replace("\\", "") in p.page), "")
    check(here and p.press("Buy", near=html.escape(here, quote=True)) and money() < before, "a new player can afford a weapon there", (here, before, money()))
    put = p.link("Put it on")
    check(put, "having bought it, they are told it has to be put on", words(p.page)[:300])
    collect(p, 250, "the shop")

    follow(p, "Put your weapon on")
    check(p.press("Equip") and int(one(f"SELECT equip_primary FROM users WHERE userid = {uid}")) > 0, "the bag has a button for it")
    check(p.strip().startswith("Next: Win a fight"), "and the next step moves on without a visit home", p.strip())

    follow(p, "Win a fight")
    foe = re.search(r"<li class='standing'>.*?<a class='btn' href='(attack\.php\?ID=(\d+))'>Challenge</a>", p.page, re.S)
    if check(foe, "the tent offers a fight", words(p.page)[:400]):
        first = re.search(r"<li class='standing'>.*?</li>", p.page, re.S).group(0)
        check("short work" in words(first) and foe.group(1) in first, "the gold button is on somebody they can beat", words(first))
        p.go(foe.group(1))
        check(p.press("Start the fight"), "and there is energy left for it", words(p.page)[:400])
        sql(f"UPDATE userstats SET agility = 1, strength = 1 WHERE userid = {foe.group(2)}")
        for _ in range(40):
            sql(f"UPDATE users SET hp = maxhp WHERE userid = {uid}")
            if "is down. What now?" in words(p.page) or not p.press("Strike"):
                break
        check(p.press("Mug them"), "won, it is finished with a press", words(p.page)[:400])
        check(int(one(f"SELECT hospital FROM users WHERE userid = {foe.group(2)}")) <= 2, "the easiest fighter is back on their feet before the next newcomer gets here", one(f"SELECT hospital FROM users WHERE userid = {foe.group(2)}"))
        p.go("battletent.php")
    collect(p, 500, "the fight")

    follow(p, "Train five times in the gym")
    left = int(float(one(f"SELECT energy FROM users WHERE userid = {uid}")))
    check(left >= 5, "after the fight there is still energy for the five", left)
    for _ in range(5):
        amount = "1"
        if not p.press("", near="name='amnt'") and not p.go("gym.php", {"stat": "Strength", "amnt": amount, "verf": attr(re.search(r"<input[^>]*name='verf'[^>]*>", p.page).group(0), "value")}):
            break
        if int(one(f"SELECT amount FROM v3_progress WHERE userid = {uid} AND stat = 'gym'") or 0) >= 5:
            break
    check(int(one(f"SELECT amount FROM v3_progress WHERE userid = {uid} AND stat = 'gym'") or 0) >= 5, "five sessions are done")
    collect(p, 250, "the gym")

    follow(p, "Take the day's envelope")
    check(p.press("Take the envelope"), "the envelope is there to be taken")
    collect(p, 250, "the envelope")

    said, _, href = p.lead()
    check(said == "Finish a mission" and href, "then a mission", (said, href))
    p.go(href or "missions.php")
    check(p.link("Go and do it") or "Collect" in words(p.page), "the mission says where it is done")
    print("      ten minutes in: level", one(f"SELECT level FROM users WHERE userid = {uid}"), "with", money(), "dollars")


def waits_and_stops(p, uid):
    print("When there is nothing left to spend, and when it goes wrong")
    sql(f"DELETE FROM v4_guide WHERE userid = {uid}; DELETE FROM v3_progress WHERE userid = {uid}")
    sql(f"UPDATE users SET brave = 0, energy = 0 WHERE userid = {uid}")
    said, button, href = p.lead()
    check(said == "Finish the first chapter of the story" and href, "with no brave, home does not lead to a crime that cannot be tried", (said, href))
    sql(f"REPLACE INTO v3_progress VALUES ({uid}, 'crimes', 3), ({uid}, 'story', 1), ({uid}, 'shop_buy', 1), ({uid}, 'daily', 1), ({uid}, 'missions', 1)")
    p.lead()
    p.press("Collect")
    said, button, href = p.lead()
    check(href and said not in ("Win a fight", "Train five times in the gym", "Reach level 3", "Get away with three crimes"), "with every bar empty it leads with something that costs none", (said, href))
    p.go(href or "index.php")
    foe = one("SELECT u.userid FROM users u INNER JOIN challengebots c ON c.cb_npcid = u.userid WHERE u.location = 1 AND u.hospital = 0 AND u.hp > 5 ORDER BY u.level DESC LIMIT 1")
    p.go(f"attack.php?ID={foe}")
    check(re.search(r"half your energy bar, and you have 0 of \d+\. It comes back a little every five minutes: about \d+ minutes more", words(p.page)), "a fight refused for want of energy says how long until there is enough", words(p.page)[:400])
    for change, title in (("jail = 5", "You are in jail"), ("jail = 0, hospital = 5", "You are in hospital")):
        sql(f"UPDATE users SET {change} WHERE userid = {uid}")
        said, _, href = p.lead()
        check(said == title and href, f"{title.lower()}: that leads", (said, href))
        p.go(href or "index.php")
        check(p.strip() == "", "and nothing tells them to go and do what they cannot")
    sql(f"UPDATE users SET hospital = 0, energy = maxenergy, brave = maxbrave WHERE userid = {uid}")
    p.lead()
    p.press("Put this away")
    p.go("index.php")
    check("Your first hour" not in p.page and "class='later'" not in p.page and "class='today'" in p.page and "class='next'" in p.page, "put away, the whole desk is open")
    p.go("gym.php")
    check(p.strip() == "", "and the other pages stop mentioning it")
    p.go("welcome.php")
    for text in ("Every gang in town", "See who there is"):
        href = p.link(text)
        if href:
            check("No such gang" not in p.go(href), f"'{text}' goes to a list of gangs", href)
    p.go("explore.php")
    check("class='doors'" in p.page and p.page.index("class='doors'") < p.page.index("<div class='all-places pics'>") and "class='city at-" not in p.page, "the city shows somebody new four doors first, and then every address")


def way_back(srv):
    print("Three days away")
    sql("UPDATE users SET level = 15, signedup = signedup - 40 * 86400, laston = UNIX_TIMESTAMP() - 3 * 86400 - 600, new_events = 1 WHERE userid = 2")
    sql("INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP() - 86400, 0, 'Somebody put a brick through your window.')")
    p = Phone(srv.base)
    p.go("login.php")
    check(p.s.login("player1", "playerpass1")[0], "an old hand logs in")
    p.go("loggedin.php")
    said = words(p.page)
    check(p.at == "loggedin.php" and "You have been away 3 days" in said and "1970" not in said, "and is told how long they were away", said[:400])
    check("a brick through your window" in said, "what happened to them is on the page, not behind a count")
    go = re.search(r"<section class='first'>.*?<a class='btn' href='([^']+)'>", p.page, re.S)
    check(go, "there is one thing to do first")
    used = re.search(r'class="foot">(\d+) queries', p.page)
    check(used and int(used.group(1)) <= 24, "in 24 queries or fewer", used and used.group(1))
    if go:
        p.go(html.unescape(go.group(1)))
    p.go("explore.php")
    check("class='doors'" not in p.page and "<div class='all-places pics'>" in p.page, "somebody who knows the city gets the whole list, open")


def main():
    c = config()
    r = subprocess.run(["php", "tools/dev/setup.php", f"--host={c['hostname']}", f"--user={c['username']}", f"--pass={c['password']}", f"--db={c['database']}", "--force", "--world"], cwd=ROOT, capture_output=True, text=True)
    check(r.returncode == 0, "the ready-made city goes in", r.stdout + r.stderr)
    with Server(PORT) as srv:
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        for k in ("happening", "living", "weather"):
            sql(f"DELETE FROM settings WHERE conf_name = 'engine_{k}'")
            sql(f"INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_{k}', 'off', 'string')")
        p, uid = newcomer(srv)
        ten_minutes(p, uid)
        waits_and_stops(p, uid)
        way_back(srv)
    print("\nEverything passed." if failed == 0 else f"\n{failed} check(s) FAILED.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
