#!/usr/bin/env python3
"""LMCodes: the Drafting Room for a friend with no account, a route walked in one piece, and the room in words, over HTTP. What a link says and what
it never says; who may ask and how often; what a visitor's night is worth (nothing) and what it is worth once they sign up (what it is worth to
anybody); a walk that stops when it should and gives nothing away; and the same press many times at once."""
import html
import json
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
W = 12


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def php(script, *args):
    out = subprocess.run(["php", os.path.join(ROOT, "tests", "v4", script), *args], cwd=ROOT, capture_output=True, text=True)
    try:
        return json.loads(out.stdout)
    except ValueError:
        return {"said": out.stdout + out.stderr}


def login(base, name, password):
    s = Session(base)
    s.login(name, password)
    s.get("/index.php")
    s.tk = re.search(r"name='tk' value='([^']+)'", s.get("/vaults.php")[2]).group(1)
    return s


def act(s, do, **post):
    code, head, body = s.get("/vaults.php", dict({"tk": s.tk}, **post, do=do))
    return s.get("/" + head.get("Location").split("#")[0])[2] if code == 303 else f"no redirect: {code} {body[:200]}"


def ask(s, path, **post):
    """what the page's script gets"""
    if path == "/vaults.php":
        post["tk"] = s.tk
    body = s.get(path, dict(post, do="move", js=1))[2]
    try:
        return json.loads(body)
    except ValueError:
        return {"bad": body[:500]}


def night(page):
    m = re.search(r"data-night='([^']+)'", page)
    return json.loads(html.unescape(m.group(1))) if m else None


def play(s, path, moves, v):
    """steps, eight at a time, as an ordinary night takes them; the last view, and everything the browser was told"""
    told, n = [v], v["t"]
    while n < len(moves) and v.get("st") == "on":
        v = ask(s, path, no=v["no"], n=n, m=moves[n:n + 8])
        told.append(v)
        n = v.get("t", 999)
    return v, told


def together(calls):
    gate, out = threading.Barrier(len(calls)), []

    def go(c):
        gate.wait()
        out.append(c())
    ts = [threading.Thread(target=go, args=(c,)) for c in calls]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return out


def clean():
    for t in ("marks", "runs", "people", "days", "falls", "dares", "guests", "posters"):
        sql(f"DELETE FROM v4_draft_{t}")
    sql("DELETE FROM v4_drafts WHERE city IS NULL")
    sql("DELETE FROM v4_api_guests")
    sql("UPDATE v4_drafts SET state = 'out', tries = 0, people = 0, beaten = 0, stars = 0, votes = 0, `rank` = 3, best_moves = 0, best_by = 0, best_run = '', best_secs = 0, secs_by = 0, first_by = 0, first_at = 0, day_at = 0, crowd_due = 0")
    sql("DELETE FROM users WHERE username LIKE 'Dared%'")
    sql("DELETE FROM events WHERE evTEXT LIKE '%vaults.php%'")
    sql("UPDATE users SET money = 100000, level = 20, jail = 0, hospital = 0, gang = 0, new_events = 0, signedup = 1000, lastip_signup = CONCAT('198.51.100.', userid), email = CONCAT('p', userid, '@example.test') WHERE userid < 5")


def plan(changes, guards=(), cams=()):
    rows = [list(x) for x in ["############", "#..........#", "#..........#", "#..........#", "#..........#", "############"] + ["#..........#"] * 7 + ["#####E######"]]
    for y, x, t in changes:
        rows[y][x] = t
    return json.dumps({"map": "".join("".join(r) for r in rows), "cams": list(cams), "guards": list(guards)}, separators=(",", ":"))


# a lock in the wall, a plate and a board by the vault, one guard along the top who never sees the way in
GOOD = plan([(5, 5, "l"), (1, 5, "V"), (3, 2, "t"), (3, 8, "b")], [[[13, 14, 15, 16], 1, 0]])


def join(s, name, link, n):
    """sign up on the page the link leads to; the new player's number"""
    page = s.get("/" + link)[2]
    token = re.search(r"name='verf' value='([^']+)'", page).group(1)
    code = re.search(r"[?&]i=([A-Za-z0-9]+)", link)
    s.get("/register.php", dict({"verf": token, "username": name, "password": "longenough1", "cpassword": "longenough1", "email": f"{name.lower()}@example.com", "gender": "Male"}, **({"i": code.group(1)} if code else {})))
    uid = num(f"SELECT userid FROM users WHERE username = '{name}'")
    sql(f"UPDATE users SET lastip_signup = '203.0.113.{n}', lastip = '203.0.113.{n}' WHERE userid = {uid}")
    return uid


def main():
    said = php("up_draft_check.php")
    check(said.get("asked", 0) > 2000 and said["stops"] > 100 and said["leaks"] == [], "what stops a walk, and every word read out, is the same whatever the player has not been shown", said)
    check(said.get("sentences", 0) > 1000 and said["traps"] == [], "no plate or board is spoken of before it is found", said)

    sql("UPDATE settings SET conf_value = '0' WHERE conf_name IN ('use_timestamps_over_crons', 'regcap_on')")
    clean()
    with Server(int(os.environ.get("MCC_TEST_PORT", 8902))) as srv:
        a, b = (login(srv.base, f"player{n}", f"playerpass{n}") for n in (1, 2))
        act(a, "new", **{"from": "empty"})
        mine = num("SELECT id FROM v4_drafts WHERE userid = 2")
        a.get("/vaults.php", {"do": "save", "js": 1, "tk": a.tk, "job": mine, "plan": GOOD, "name": "Ring 555 <b>Zebedee</b>", "note": "Quagga note"})
        run = php("drafts_check.php", GOOD, "solve")["run"]

        # ---- making the link
        act(a, "dare", job=mine)
        check(num("SELECT COUNT(*) FROM v4_draft_dares") == 0, "no link to a drawing that is not on the board")
        play(a, "/vaults.php", run, night(act(a, "enter", job=mine)))
        act(a, "publish", job=mine)
        check(one(f"SELECT state FROM v4_drafts WHERE id = {mine}") == "out", "a job on the board")
        page = b.get(f"/vaults.php?job={mine}")[2]
        check("Dare a friend" in page and "name='named' value='1'>" in page and "name='invite' value='1'>" in page, "its page offers a dare, and neither name nor invitation is ticked beforehand")
        code, _, _ = b.get("/vaults.php", {"do": "dare", "job": mine})
        check(code == 303 and num("SELECT COUNT(*) FROM v4_draft_dares") == 0, "no token, no link")
        together([lambda: b.get("/vaults.php", {"do": "dare", "job": mine, "tk": b.tk}) for _ in range(6)])
        check(sql("SELECT COUNT(*), SUM(named), SUM(invite) FROM v4_draft_dares")[0] == ["1", "0", "0"], "pressed six times at once: one link, and nothing agreed to")
        link = "/dare.php?k=" + one("SELECT code FROM v4_draft_dares")
        page = b.get(f"/vaults.php?job={mine}")[2]
        check(link[1:] in page and "Nobody has gone in yet" in page, "it is on the page, to send")
        q = int(re.search(r"([\d,]+) quer", page).group(1))
        check(q <= 24, "within 24 queries", q)

        # ---- looking
        g = Session(srv.base)
        code, head, page = g.get(link)
        v = night(page)
        check(code == 200 and v["t"] == 0 and v["st"] == "on" and "data-map=" in page and "name='m' value='N'" in page, "a stranger is in the doorway at once, with buttons that need no script")
        check(len(g.jar) == 0 and num("SELECT COUNT(*) FROM v4_draft_guests") == 0 and num("SELECT tries FROM v4_draft_dares") == 0, "looking leaves no cookie and writes nothing down")
        mapped = re.search(r"data-map='([^']+)'", page).group(1)
        secret = ["player1", "player2", "Zebedee", "Quagga", run, "register.php?i="]
        check(not [x for x in secret if x in page] and "t" not in mapped and "b" not in mapped and v["traps"] == [], "not who sent it or drew it, nor what a player called it or wrote under it, nor what is in the floor, nor a way through", [x for x in secret if x in page])
        check("noindex" in (head.get("X-Robots-Tag") or "") and "default-src 'none'" in (head.get("Content-Security-Policy") or "") and "og:image" in page and "They have not managed it themselves" in page, "search engines are asked to stay away, and it says how the sender did")
        code, head, img = g.get(link + "&poster=1")
        check(code == 200 and head.get("Content-Type") == "image/jpeg" and img.startswith("\xff\xd8") and len(img) < 200000 and "max-age" in head.get("Cache-Control", ""), "there is a picture for previews", (code, len(img)))
        was = one(f"SELECT MD5(img) FROM v4_draft_posters WHERE design = {mine}")
        sql("UPDATE v4_draft_posters SET img = 'kept'")
        check(was and g.get(link + "&poster=1")[2] == "kept", "painted once")
        sql("DELETE FROM v4_draft_posters")
        check([Session(srv.base).get("/dare.php" + x)[0] for x in ("", "?k=", "?k=" + "0" * 20, "?k[]=1", "?k=%27")] == [404] * 5, "a link that is not one leads nowhere")
        code, _, page = a.get(link)
        check(code == 200 and "data-night" not in page and f"vaults.php?job={mine}" in page, "somebody who lives here is sent to the room itself")
        check(ask(a, link, no=0, n=0, m="N").get("no", "").startswith("You live here") and num("SELECT COUNT(*) FROM v4_draft_guests") == 0, "and cannot walk about in it as a visitor")

        # ---- playing
        r = ask(g, link, no=0, n=5, m="N")
        check("cookie" in r.get("no", "") and r.get("stay") == 1 and num("SELECT COUNT(*) FROM v4_draft_guests") == 0, "without its cookie the page says so and starts nothing", r)
        r = ask(g, link, no=0, n=0, m=run[0])
        check(r["t"] == 1 and len(g.jar) == 1 and all(c.has_nonstandard_attr("HttpOnly") for c in g.jar), "the first step leaves one cookie")
        cookie = next(iter(g.jar)).value
        check(num(f"SELECT COUNT(*) FROM v4_draft_guests WHERE who = '{cookie}'") == 0 and num("SELECT COUNT(*) FROM v4_draft_guests WHERE src LIKE '%127.0%'") == 0, "of which, and of the address, only a fingerprint is kept")
        rs = together([lambda: ask(g, link, no=1, n=1, m=run[1]) for _ in range(6)])
        check(all(x.get("t") == 2 for x in rs) and num("SELECT LENGTH(moves) FROM v4_draft_guests") == 2 and num("SELECT tries FROM v4_draft_dares") == 1, "the same step sent six times at once is taken once", rs)
        check(night(g.get(link)[2])["t"] == 2, "coming back to the page finds the same night")
        code, head, _ = g.get(link, {"do": "move", "no": 1, "n": 2, "m": run[2]})
        check(code == 303 and night(g.get("/" + head["Location"])[2])["t"] == 3, "without the script the buttons do the same")
        full = play(g, link, run[:-1], night(g.get(link)[2]))[0]
        rs = together([lambda: ask(g, link, no=full["no"], n=len(run) - 1, m=run[-1]) for _ in range(6)])
        check(all(x.get("st") == "out" for x in rs) and sql("SELECT beaten, best FROM v4_draft_dares")[0] == ["1", str(len(run))], "the last step six times at once: out once")
        heard = f"SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%Somebody you dared%in {len(run)} turns. You have not done it yet.%'"
        check(num(heard) == 1, "and whoever sent it hears once, with the number of turns")
        page = g.get(link)[2]
        check(f"<b>{len(run)}</b>" in page and "Keep it under a name" in page and "register.php?i=" not in page and run not in page, "their turns are on the page, and the door to an account carries no invitation nobody agreed to")
        r = sql(f"SELECT tries, people, beaten, best_moves, votes, first_by FROM v4_drafts WHERE id = {mine}")[0]
        check(r == ["0"] * 6 and num("SELECT COUNT(*) FROM v4_draft_marks") == 0 and num("SELECT COALESCE(SUM(owed), 0) + COALESCE(SUM(beaten), 0) FROM v4_draft_people") == 0 and num("SELECT COUNT(*) FROM v4_draft_falls") == 0, "it counts for nothing: no record, no money, nothing for whoever drew it", r)
        no = num("SELECT no FROM v4_draft_guests")
        together([lambda: g.get(link, {"do": "again", "no": no}) for _ in range(5)])
        check(num("SELECT no FROM v4_draft_guests") == no + 1, "in again, once, however often it is pressed")
        play(g, link, run, night(g.get(link)[2]))
        check(num(heard) == 1 and sql("SELECT tries, beaten FROM v4_draft_dares")[0] == ["1", "1"], "a second time out is not news")

        # ---- once the sender has done it, and says yes
        play(b, "/vaults.php", run[:-1] + "." + run[-1], night(act(b, "enter", job=mine)))
        mark = num(f"SELECT moves FROM v4_draft_marks WHERE design = {mine} AND userid = 3")
        page = act(b, "dare", job=mine, named=1, invite=1)
        check("Saved" in page and num("SELECT COUNT(*) FROM v4_draft_dares") == 1, "what is agreed to can be changed on the same link")
        g2 = Session(srv.base)
        page = g2.get(link)[2]
        check("player2 says you cannot do this" in page and mark == len(run) + 1 and f"<b>{mark} turns</b>" in page and "player1" not in page, "the name they agreed to, and their turns", mark)
        beat = (re.search(r"register\.php\?i=[A-Za-z0-9]+", page) or [""])[0]
        check(beat and one(f"SELECT userid FROM v4_invite_codes WHERE code = '{beat[15:]}'") == "3", "and their invitation goes with a sign-up", beat)
        play(g2, link, run, night(page))
        page = g2.get(link)[2]
        check("You beat them" in page and "In 1 fewer" in page and f"<b>{mark}</b>" in page and f"<b>{len(run)}</b>" in page, "side by side", page[-600:])
        for _ in range(4):
            x = Session(srv.base)
            play(x, link, run, night(x.get(link)[2]))
        check(num("SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%Somebody you dared%'") == 3 and num("SELECT beaten FROM v4_draft_dares") == 6, "the sender hears of three a day, and the page counts them all")

        # ---- signing up
        money, before = num("SELECT money FROM users WHERE userid = 2"), num(f"SELECT beaten FROM v4_drafts WHERE id = {mine}")
        ann = join(g2, "DaredAnn", beat, 11)
        check(ann > 4 and num(f"SELECT COUNT(*) FROM v4_draft_guests WHERE userid = {ann}") == 1 and num(f"SELECT COUNT(*) FROM events WHERE evUSER = {ann} AND evTEXT LIKE '%before you had a name here, in {len(run)} turns%'") == 1, "signing up takes the finished run along, and says where it is")
        check(num(f"SELECT COUNT(*) FROM referals WHERE refREFER = 3 AND refREFED = {ann}") == 1, "and the sender brought them", sql("SELECT * FROM referals"))
        check(not [c for c in g2.jar if c.name == "MCCDARE"], "the visitor's cookie is gone")
        cash = num(f"SELECT money FROM users WHERE userid = {ann}")
        pages = [p[2] for p in together([lambda: g2.get("/vaults.php") for _ in range(6)])]
        got = num(f"SELECT money FROM users WHERE userid = {ann}") - cash
        r = sql(f"SELECT beaten_at > 0, counts, moves FROM v4_draft_marks WHERE design = {mine} AND userid = {ann}")
        check(sum("under your name now" in p for p in pages) == 1 and r == [["1", "1", str(len(run))]] and num(f"SELECT beaten FROM v4_drafts WHERE id = {mine}") == before + 1 and 0 < got < 2000, "the first look into the room settles it once, six pages at once, as if they had just done it", (got, r))
        check(num(f"SELECT COUNT(*) FROM v4_draft_guests WHERE userid = {ann}") == 0 and num("SELECT money FROM users WHERE userid = 2") == money, "and it is not kept twice")
        play(g2, "/vaults.php", run, night((setattr(g2, "tk", re.search(r"name='tk' value='([^']+)'", g2.get(f"/vaults.php?job={mine}")[2]).group(1)), act(g2, "enter", job=mine))[1]))
        check(num(f"SELECT money FROM users WHERE userid = {ann}") == cash + got, "doing it again as a player pays nothing more")

        # not a stranger to whoever drew it: the same rules as for any player
        act(b, "dare", job=mine)
        g3 = Session(srv.base)
        page = g3.get(link)[2]
        play(g3, link, run, night(page))
        check("register.php?i=" not in page, "an invitation taken back is off the page at once")
        bob = join(g3, "DaredBob", "register.php", 12)
        sql(f"UPDATE users SET lastip_signup = '198.51.100.2' WHERE userid = {bob}")
        cash, r = num(f"SELECT money FROM users WHERE userid = {bob}"), sql(f"SELECT people, beaten FROM v4_drafts WHERE id = {mine}")
        g3.get("/vaults.php")
        check(num(f"SELECT money FROM users WHERE userid = {bob}") == cash and sql(f"SELECT people, beaten FROM v4_drafts WHERE id = {mine}") == r and num("SELECT COUNT(*) FROM referals WHERE refREFED = %d" % bob) == 0, "the drafter's other hand can carry a run in, and nothing comes of it")

        # ---- limits
        sql("DELETE FROM v4_api_guests")
        me = one(f"SELECT src FROM v4_draft_guests WHERE userid = 0 ORDER BY at DESC LIMIT 1")
        for i in range(60):
            sql(f"INSERT INTO v4_draft_guests (who, dare, design, rev, src, at) VALUES (MD5('{i}'), 999, {mine}, 1, '{me}', UNIX_TIMESTAMP())")
        x = Session(srv.base)
        r = ask(x, link, no=0, n=0, m="N")
        check("Try again tomorrow" in r.get("no", "") and r.get("stay") == 1, "an address brings in only so many visitors a day", r)
        check(ask(g, link, no=night(g.get(link)[2])["no"], n=0, m="N").get("st"), "and those who are in are not thrown out")
        sql("DELETE FROM v4_draft_guests WHERE dare = 999")
        sql("DELETE FROM v4_api_guests")
        g.get(link)
        sql("UPDATE v4_api_guests SET calls = 60, minute = minute + 1")          # the minute after this one as well, so that the clock cannot save it
        sql("INSERT INTO v4_api_guests SELECT * FROM (SELECT who, minute - 1 AS minute, 60 AS calls FROM v4_api_guests) AS x ON DUPLICATE KEY UPDATE minute = v4_api_guests.minute - 1")
        code, head, page = g.get(link)
        if code != 429:                                                          # the minute turned between the two
            sql("UPDATE v4_api_guests SET calls = 60")
            code, head, page = g.get(link)
        check(code == 429 and head.get("Retry-After") and "data-night" not in page, "and asks for only so many pages a minute", code)
        sql("DELETE FROM v4_api_guests")
        for i in range(19):
            sql(f"INSERT INTO v4_draft_dares (code, userid, design, made) VALUES (LEFT(MD5(RAND()), 20), 3, {1000 + i}, 1)")
        other = num(f"SELECT MIN(id) FROM v4_drafts WHERE city IS NOT NULL")
        check("links out. Take one back" in act(b, "dare", job=other) and num("SELECT COUNT(*) FROM v4_draft_dares WHERE userid = 3") == 20, "twenty links out at once")
        sql("DELETE FROM v4_draft_dares WHERE design >= 1000")

        # ---- when it is over
        sql("DELETE FROM settings WHERE conf_name = 'city_closed'; INSERT INTO settings (conf_name, conf_value) VALUES ('city_closed', '1')")
        check(Session(srv.base).get(link)[0] == 503 and "shut" in ask(Session(srv.base), link, no=0, n=0, m="N").get("no", ""), "when the city is shut, so is this")
        sql("UPDATE settings SET conf_value = '' WHERE conf_name = 'city_closed'")
        sql(f"UPDATE v4_drafts SET state = 'down' WHERE id = {mine}")
        check(g.get(link)[0] == 404 and "nowhere" in ask(g, link, no=1, n=0, m="N").get("no", ""), "a job that staff took down is gone from here too")
        sql(f"UPDATE v4_drafts SET state = 'out' WHERE id = {mine}")
        sql("UPDATE users SET fedjail = 1 WHERE userid = 3")
        check(g.get(link)[0] == 404, "and so is the link of somebody who was put away")
        sql("UPDATE users SET fedjail = 0 WHERE userid = 3")
        act(a, "undare", job=mine)
        check(g.get(link)[0] == 200, "nobody else can take it back")
        act(b, "undare", job=mine)
        check(g.get(link)[0] == 404, "whoever made it can")
        act(b, "dare", job=mine)
        check(one("SELECT code FROM v4_draft_dares WHERE userid = 3") not in link, "and the next one is another one")
        n = num("SELECT COUNT(*) FROM v4_draft_guests")
        sql("UPDATE v4_draft_guests SET at = 1000")
        for _ in range(8):
            subprocess.run(["php", "-r", "$_SERVER['SCRIPT_NAME'] = '/login.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; dares_sweep(time());"], cwd=ROOT, capture_output=True)
        check(n > 0 and num("SELECT COUNT(*) FROM v4_draft_guests") == 0, "and visitors are forgotten after two weeks", n)

        # ---- a route in one piece
        dark = plan([(5, 5, "l"), (1, 5, "V"), (11, 5, "b"), (3, 2, "t")], [[[13, 14, 15, 16], 1, 0]])
        sql("DELETE FROM v4_draft_runs; DELETE FROM v4_draft_marks")
        way = "N" * 16                       # up to the lock, through it, and on to the vault
        v = night(act(b, "enter", job=mine))
        r = ask(b, "/vaults.php", no=v["no"], n=0, m=way)
        check(r["t"] == 8 and "film" not in r or r.get("film") == [], "steps are still eight at a time", r["t"])
        act(b, "leave", no=v["no"])
        v = night(act(b, "enter", job=mine))
        v = ask(b, "/vaults.php", no=v["no"], n=0, m=run, walk=1)
        check(v["t"] > 8 and len(v["film"]) == v["t"] - 1 and [x["t"] for x in v["film"]] == list(range(1, v["t"])), "a route goes as far as it can in one piece, and every step of it can be played back", (v["t"], v["words"]))
        told, n, stops = v["film"] + [v], v["t"], [v["words"]]
        while v["st"] == "on" and n < len(run):
            w = ask(b, "/vaults.php", no=v["no"], n=n, m=run[n:], walk=1)
            if w["t"] == n:
                w = ask(b, "/vaults.php", no=v["no"], n=n, m=run[n:], walk=1, sure=1)
            if w.get("t", n) <= n:
                break
            v, n = w, w["t"]
            told += v["film"] + [v]
            stops.append(v["words"])
        check(v["st"] == "out" and num("SELECT LENGTH(moves) FROM v4_draft_runs WHERE userid = 3") == len(run), "pressed on, it comes to the same night as step by step", stops)
        check([x["t"] for x in told] == list(range(1, len(run) + 1)) and '"map"' not in json.dumps(told) and "proof" not in json.dumps(told), "with no moment left out, and nothing in it but what a step tells")
        spots = {3 * W + 2: "t", 3 * W + 8: "b"}
        early = [(x["t"], t) for i, x in enumerate(told) for t in x["traps"] if spots.get(t[0]) != t[1] or not any(max(abs(t[0] % W - o["at"] % W), abs(t[0] // W - o["at"] // W)) <= 1 for o in told[:i + 1])]
        check(not early, "no plate or board in it before they stood beside it", early)

        # the same route over a board nobody has found: it stops there and says so, and not a step sooner
        bare = plan([(5, 5, "l"), (1, 5, "V")], [[[13, 14, 15, 16], 1, 0]])
        out = []
        for p in (bare, dark):
            sql(f"UPDATE v4_drafts SET plan = '{p}', rev = rev + 1 WHERE id = {mine}")
            sql("DELETE FROM v4_draft_runs; DELETE FROM v4_draft_marks")
            v = night(act(b, "enter", job=mine))
            out.append(ask(b, "/vaults.php", no=v["no"], n=0, m="NNNNNNN", walk=1))
        check(out[0]["t"] == 7 and out[1]["t"] < 3 and "loose board" in out[1]["words"] and out[1]["traps"] == [[11 * W + 5, "b"]], "a board nobody knew of stops the walk where it is first noticed", (out[0]["t"], out[1]["t"], out[1]["words"]))

        # a camera that anybody can see: told before the step, and only pressing again risks it
        cam = plan([(5, 5, "l"), (1, 5, "V")], [[[13, 14, 15, 16], 1, 0]], [[9 * W + 0, 1, 0]])
        sql(f"UPDATE v4_drafts SET plan = '{cam}', rev = rev + 1 WHERE id = {mine}")
        sql("DELETE FROM v4_draft_runs; DELETE FROM v4_draft_marks")
        v = night(act(b, "enter", job=mine))
        r = ask(b, "/vaults.php", no=v["no"], n=0, m="NNNNNNN", walk=1)
        n, sees = r["t"], [c for x in r["watch"] if x["k"] == "c" for c in x["sees"]]
        check(0 < n < 5 and r["nerve"] == 1 and "a camera would probably see you" in r["words"] and r["at"] - W in sees and r["at"] not in sees, "a walk stops before a step that a camera plainly covers", (n, r["words"]))
        w = ask(b, "/vaults.php", no=v["no"], n=n, m="NNNN", walk=1)
        check(w["t"] == n and w["steps"] == [] and "Not yet" in w["words"], "and stays put when told to go on", w["words"])
        w = ask(b, "/vaults.php", no=v["no"], n=n, m="NNNN", walk=1, sure=1)
        check(w["t"] == n + 1 and w["nerve"] == 0, "until it is told twice; then it is their own fault", (w["t"], w["words"]))
        check(ask(b, "/vaults.php", no=v["no"], n=n + 1, m="NNNN", walk=1).get("t", 0) <= n + 5 and len(ask(b, "/vaults.php", no=v["no"], n=0, m="N" * 5000, walk=1).get("steps", [1])) == 0, "an old or an endless route does no harm")

        # ---- in words
        sql("DELETE FROM v4_draft_runs; DELETE FROM v4_draft_marks")
        page = act(b, "enter", job=mine)
        r = ask(b, "/vaults.php", no=night(page)["no"], n=0, m="N")
        check("Look round, in words" in page and "The vault is at F2" in page and "in a street door" in page, "the room in words is on the page without the script")
        check("F13" in r["label"] and "F13" in r["ear"]["at"] and "Camera 1 is at A10" in " ".join(r["ear"]["who"]) and "a wall" not in r["ear"]["sides"].split("East")[0], "and moves on with every step, the drawing's own label with it", r["ear"])
        page = Session(srv.base).get("/dare.php?k=" + one("SELECT code FROM v4_draft_dares WHERE userid = 3"))[2]
        check("Look round, in words" in page, "for a visitor too")
        page = a.get(f"/vaults.php?job={other}")[2]
        check("The way in is at" in page and "The vault is at" in page, "a job can be read before going in")
        q = [int(re.search(r"([\d,]+) quer", s.get("/vaults.php" + x)[2]).group(1)) for s in (a, b, g2) for x in ("", f"?job={mine}", f"?job={other}", "?see=play")]
        check(max(q) <= 24, "no more than 24 queries a page", q)
        with open(os.path.join(ROOT, ".smoke-server.log"), errors="replace") as f:
            bad = [x[:300] for x in f if re.search(r"Warning|Notice|Deprecated|Fatal", x)]
        check(not bad and num("SELECT COUNT(*) FROM v4_faults WHERE page LIKE '%dare%' OR page LIKE '%vaults%'") == 0, "and nothing went wrong behind the scenes", bad)
    clean()
    print("\n" + ("all good" if failed == 0 else f"{failed} failed"))
    sys.exit(1 if failed else 0)


main()
