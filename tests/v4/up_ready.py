#!/usr/bin/env python3
"""One list of what is ready and what comes next: on the home page, and for the phone of whoever asked."""
import html
import http.server
import json
import os
import re
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
sys.path.insert(0, os.path.join(ROOT, "tests", "v4"))
from gamelib import Server, Session, sql  # noqa: E402
from menu import busy, count, everything, idle, php, put  # noqa: E402

failed = 0
NOW = "UNIX_TIMESTAMP()"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:1500]}"))
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float(r[0][0])) if r and r[0][0] not in (None, "NULL") else 0


def together(jobs):
    """run every job at the same moment and return what each gave back"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def strip(body):
    """the list on home: what leads, what is ready, what is next and what is behind "more", each [(href, title, when)]"""
    lead = re.search(r"<section class='lead'>.*?<h2>(.*?)</h2>.*?href='([^']*)'", body, re.S)
    nav = re.search(r"<nav class='next'.*?</nav>", body, re.S)
    nav = nav.group(0) if nav else ""
    rows = lambda part: [(h, html.unescape(t), re.sub(r"<[^>]+>", " ", w or "").strip()) for h, t, w in re.findall(r"<a href='([^']*)'>.*?<span><b>(.*?)</b>.*?</span>(?:<em[^>]*>(.*?)</em>)?</a>", part, re.S)]
    now, soon, more = (re.search(p, nav, re.S) for p in (r"<section><h3>Ready now</h3>(.*?)</section>", r"<section class='soon'>(.*?)</section>", r"<details id=.ready-more.>(.*?)</details>"))
    return {"lead": (lead.group(2), html.unescape(lead.group(1))), "now": rows(now.group(1)) if now else [], "next": rows(soon.group(1)) if soon else [], "more": rows(more.group(1)) if more else [], "raw": nav}


def rested(u=2):
    """player u has done everything there is before, a while ago, and has the energy to do it again"""
    sql(f"UPDATE users SET level = 25, energy = maxenergy, brave = maxbrave, jail = 0, hospital = 0 WHERE userid = {u}")
    old = f"{NOW} - 90000"
    put("v4_prowl", userid=u, day="CURDATE() - INTERVAL 2 DAY", last=old, jobs=3)
    put("v4_convoy_players", userid=u, free_at=old, runs=2)
    put("v4_heist_players", userid=u, free_at=old)
    put("v4_case_streaks", userid=u, last="CURDATE() - INTERVAL 1 DAY", streak=4)


def clean(u=2):
    idle(u)
    for t in ("v4_prowl", "v4_prowl_jobs", "v4_convoy_players", "v4_heist_players", "v4_score_players", "v4_case_streaks", "v4_case_files", "v4_con", "v4_con_parts", "v4_outfit", "v4_nw_players", "v4_yard", "v4_cabs", "v4_siege_men", "v4_hunters", "v4_tender_sides", "v4_barrels", "v3_loans", "v3_investments"):
        sql(f"DELETE FROM {t} WHERE userid = {u}")
    sql("DELETE FROM v4_sieges WHERE id = 901")
    sql("DELETE FROM v4_gang_table WHERE gang = 77")
    sql(f"UPDATE users SET gang = 0, course = 0, cdays = 0, jail = 0, hospital = 0 WHERE userid = {u}")


def home(s):
    s.login("player1", "playerpass1")

    # ---- nobody is told about what they never touched
    clean()
    sql("UPDATE users SET level = 25 WHERE userid = 2")
    for _ in (1, 2):
        body = s.get("/index.php")[2]
    a = strip(body)
    seen = {h.split("?")[0] for h, _, _ in a["now"] + a["next"] + a["more"]}
    never = {"prowl.php", "convoy.php", "heist.php", "score.php", "con.php", "cases.php", "court.php", "outfit.php", "tenders.php", "nightwork.php", "train.php", "taxi.php", "track.php", "education.php"}
    check(not seen & never, "what a player never tried is not in their list", seen & never)
    plain = count(body)

    # ---- what they did before comes round
    rested()
    a = strip(s.get("/index.php")[2])
    all_now = {h: t for h, t, _ in [(*a["lead"], "")] + a["now"] + a["more"]}
    check({"prowl.php", "convoy.php", "heist.php", "cases.php"} <= set(all_now), "a house, the road, a heist and today's case are ready", all_now)
    sql(f"UPDATE v4_prowl SET last = {NOW} - 3600 WHERE userid = 2")
    sql("UPDATE v4_convoy_players SET free_at = UNIX_TIMESTAMP() + 1800 WHERE userid = 2")
    sql(f"UPDATE v4_heist_players SET free_at = {NOW} + 7200 WHERE userid = 2")
    a = strip(s.get("/index.php")[2])
    later = a["next"] + a["more"]
    check([h for h, _, _ in later if h in ("prowl.php", "convoy.php", "heist.php")] == ["convoy.php", "heist.php", "prowl.php"], "while they rest they come next, the soonest first", later)
    check(a["next"][0][0] == "convoy.php" and "data-left" in a["raw"] and re.search(r"\d\d:\d\d\s+\d+:\d\d", a["next"][0][2]), "with the hour, and a clock that runs for the last of it", a["next"])
    sql("UPDATE v4_convoy_players SET free_at = 0 WHERE userid = 2")
    sql("UPDATE users SET energy = 0 WHERE userid = 2")
    a = strip(s.get("/index.php")[2])
    check("convoy.php" not in {h for h, _, _ in a["now"]} and "convoy.php" in {h for h, _, _ in a["next"] + a["more"]}, "without the energy for it a thing is not ready: it comes when the energy does", a)

    # ---- what has an end of its own is told as it is
    clean()
    every = lambda: (lambda a: {h: t for h, t, _ in [(*a["lead"], "")] + a["now"] + a["next"] + a["more"]})(strip(s.get("/index.php")[2]))
    put("v4_barrels", userid=2, state="'ageing'", grain="'corn'", cask="'oak'", proof="'plain'", laid=f"{NOW} - 3600", peak=72000)
    check("still.php" not in every(), "a barrel laid down an hour ago is not at its best")
    sql(f"UPDATE v4_barrels SET laid = {NOW} - 73000 WHERE userid = 2")
    check("at its best" in every().get("still.php", ""), "and is when its hours are up")
    sql(f"UPDATE v4_barrels SET laid = {NOW} - 90 * 86400 WHERE userid = 2")
    check("going off" in every().get("still.php", ""), "and after a long time away it is not said to be")
    put("v4_con", userid=2, mark="'x'", persona="'x'", state="'on'", met=NOW, last_day="CURDATE() - INTERVAL 13 DAY", data="'{}'")
    check("con.php" not in every(), "somebody who has given up on you is not expecting you")
    sql("UPDATE v4_con SET last_day = CURDATE() - INTERVAL 11 DAY WHERE userid = 2")
    check("con.php" in every(), "on the last day they still are")
    put("v3_loans", userid=2, principal=5000, repaid=1000, taken=f"{NOW} - 86400", due=f"{NOW} + 86400")
    put("v3_investments", userid=2, amount=7000, rate=36, started=NOW, matures=f"{NOW} + 5000")
    a = every()
    owed = php("echo loan_of(2)['owed'];")
    check(a.get("loanshark.php") == "Your loan is due soon" and f"${int(owed):,}" in s.get("/index.php")[2] and a.get("invest.php") == "Your investment matures", "a loan and an investment say what their own pages say", (a, owed))
    sql(f"UPDATE v3_investments SET matures = {NOW} - 5 WHERE userid = 2")
    check(every().get("invest.php") == "Your investment has matured", "and when it has matured")

    # ---- a player who is in everything
    clean()
    everything()
    rested()
    busy()
    put("v4_dirt_asks", id=901, dirt=901, target=2, state="'open'", due=f"{NOW} + 5000")
    sql("UPDATE v4_gang_ops SET plan = 'count', name = 'The Short Count' WHERE id = 901")
    put("v4_gang_table", id=901, gang=77, live=1, matter="'tribute'", until=f"{NOW} + 86400 * 3")
    sql(f"UPDATE v4_outfit SET errand = 'watch', ends = {NOW} + 4000 WHERE userid = 2")
    s.get("/index.php")
    body = s.get("/index.php")[2]
    a = strip(body)
    shown = a["now"] + a["next"]
    check(len(shown) == 6 and len(a["next"]) == 2 and a["more"], "six lines, two of them for what comes next, and the rest behind one word", (len(a["now"]), len(a["next"]), len(a["more"])))
    check(f"<summary>{len(a['more'])} more</summary>" in a["raw"], "which says how many")
    got = {h for h, _, _ in shown + a["more"]} | {a["lead"][0]}
    want = {"yourgang.php?action=crimes", "yourgang.php?action=table", "dirt.php", "court.php", "nightwork.php", "hunter.php", "score.php", "outfit.php", "prowl.php", "cases.php", "track.php", "spy.php#hearing", "loft.php", "loft.php?u=4", "convoy.php", "heist.php"}
    check(want <= got, "everything they are in is there", want - got)
    check(len([h for h, _, _ in shown + a["more"]] + [a["lead"][0]]) == len({(h, t) for h, t, _ in shown + a["more"]} | {a["lead"]}), "and nothing is there twice")
    hot = [a["lead"][0]] + [h for h, _, _ in a["now"][:2]]
    check("dirt.php" in hot and "yourgang.php?action=crimes" in hot, "an envelope and a vote that runs out press the most", hot)
    put("v3_investments", userid=2, amount=7000, rate=36, started=NOW, matures=f"{NOW} + 5000")
    s.get("/index.php")
    body = s.get("/index.php")[2]
    check(count(body) <= 24, "with a gang, a company, an investment and all of this, home still asks no more than 24 questions", count(body))
    check(plain <= 24 and count(body) <= plain + 2, "and it costs home no query more than an empty list: the other two are their company's and their gang's", (plain, count(body)))
    check("<b>Day</b>" not in a["raw"] and "<b>Someone" not in a["raw"] and "Grey" in a["raw"], "names are names, not markup")
    check(body.count("still open") <= 1 and "aria-label='Also worth doing'" not in body, "the old row of suggestions is gone")

    # ---- a cell, and a bed
    sql("UPDATE users SET jail = 30 WHERE userid = 2")
    a = strip(s.get("/index.php")[2])
    got = {h for h, _, _ in a["now"] + a["next"] + a["more"]}
    check("jail" in a["lead"][1].lower() and {"dirt.php", "court.php", "yourgang.php?action=crimes", "cases.php", "outfit.php"} <= got and not got & {"prowl.php", "convoy.php", "heist.php", "score.php", "nightwork.php", "hunter.php", "criminal.php", "streets.php"},
          "in jail: only what can be done from a cell", (a["lead"], got))
    for h in sorted(got - {"court.php", "dirt.php", "business.php?f=901"}):          # the rows made here for those are too bare to open
        page = s.get("/" + h)[2]
        if "class='stop'" in page or 'class="stop"' in page:
            check(False, f"{h} can be opened from a cell")
    sql("UPDATE users SET jail = 0, hospital = 30 WHERE userid = 2")
    a = strip(s.get("/index.php")[2])
    got = {h for h, _, _ in a["now"] + a["next"] + a["more"]}
    check("dirt.php" in got and not got & {"gym.php", "prowl.php", "convoy.php", "heist.php", "score.php", "nightwork.php"}, "and in hospital, only what can be done from a bed", got)
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")

    # ---- on a journey
    put("v3_travel", userid=2, dest=2, left=NOW, arrives=f"{NOW} + 3000", method="'train'") if any(c[0] == "method" for c in sql("SHOW COLUMNS FROM v3_travel")) else put("v3_travel", userid=2, dest=2, arrives=f"{NOW} + 3000")
    a = strip(s.get("/index.php")[2])
    got = {h for h, _, _ in a["now"] + a["next"] + a["more"]} | {a["lead"][0]}
    check("prowl.php" not in got and "cases.php" in got, "on a train: only what can be done from a seat", got)
    sql("DELETE FROM v3_travel WHERE userid = 2")

    # ---- a whole night over a precinct
    put("v4_sieges", id=901, precinct=1, a=77, b=78, state="'called'", starts=f"{NOW} + 7200", next_at=f"{NOW} + 7200", called=NOW, seed=1)
    raw = strip(s.get("/index.php")[2])
    line = [x for x in raw["now"] + raw["more"] if x[0] == "siege.php?night=901"]
    check(line and "called to" in line[0][1], "a gang that is called says so to whoever has not put their name down", raw)
    put("v4_siege_men", siege=901, userid=2, side="'a'", at=NOW)
    raw = strip(s.get("/index.php")[2])
    line = [x for x in raw["next"] + raw["more"] if x[0] == "siege.php?night=901"]
    check(line and "It begins" in line[0][1], "and to whoever has, when it begins", raw)

    # ---- one bad line does not take the page with it, and neither does a bad question
    out = php("$n = count(ready_lines(2)); ready_add('bad', ['lines' => fn (array $r, int $now): array => throw new RuntimeException('no')]); $m = count(ready_lines(2)); ready_add('worse', ['cols' => ['z' => '`nothing`.`here`'], 'lines' => fn (array $r, int $now): array => []]); echo $n > 5 ? 'many' : $n, ' ', $n === $m ? 'same' : $m, ' ', count(ready_lines(2));")
    check("many same 0" in out, "a system that breaks loses its own line, and a broken question empties the list instead of breaking the page", out)
    sql("DELETE FROM v4_faults WHERE what LIKE '%: no' OR what LIKE '%nothing.here%'")            # the two faults made on purpose, which staff would see
    out = php("ready_add('mine', ['name' => 'The tide', 'words' => 'x', 'lines' => fn (array $r, int $now): array => [['href' => 'port.php', 'icon' => 'anchor', 'title' => 'The tide turns', 'at' => $now + 60]]]); $l = array_values(array_filter(ready_lines(2), fn ($l) => $l['key'] === 'mine')); echo $l[0]['title'], '|', ready_kinds()['mine'][0], '|', isset(swift_kinds()['mine']);")
    check(out.endswith("The tide turns|The tide|1"), "another system adds a line, and a switch, in one call", out)


class Fake(http.server.BaseHTTPRequestHandler):
    """stands in for a phone maker's push service"""
    got = []

    def do_POST(self):
        Fake.got.append(self.rfile.read(int(self.headers["Content-Length"])))
        self.send_response(201)
        self.send_header("Content-Length", "0")
        self.end_headers()

    def log_message(self, *a):
        pass


def phone(s):
    clean()
    rested()
    page = s.get("/app.php")[2]
    kinds = php("echo implode(',', array_keys(ready_kinds()));").split("\n")[-1].split(",")
    box = lambda k, body: re.search(rf"<input type='checkbox' name='kind\[\]' value='{k}'( checked)?", body)
    check({"prowl", "con", "road", "case", "heist", "court", "race", "gang", "outfit", "tender", "shift"} <= set(kinds) and all(box(k, page) for k in kinds), "each thing that comes round has a switch of its own on the page for this phone", kinds)
    check(not any(box(k, page).group(1) for k in kinds), "and all of them are off until somebody asks")
    verf = re.search(r"value='tell'.*?name='verf' value='([^']+)'", page, re.S).group(1)
    s.get("/app.php", [("do", "tell"), ("verf", verf), ("zone", "UTC"), ("per_day", "3")] + [("kind[]", k) for k in ["mail", "nonsense", *kinds]])
    row = sql("SELECT kinds, rounds FROM v4_push WHERE userid = 2")[0]
    check(row[0] == "mail" and set(row[1].split(",")) == set(kinds), "the choice is kept, all of it, and nonsense is not", row)
    page = s.get("/app.php")[2]
    check(all(box(k, page).group(1) for k in kinds) and not box("fight", page).group(1), "and shown again")

    pair = json.loads(php("[$p, $k] = push_new_pair(); echo json_encode([push_b64($p), push_b64(random_bytes(16))]);").split("\n")[-1])
    put("v4_push_devices", userid=2, endpoint="'https://fcm.googleapis.com/fcm/send/ready'", p256dh=f"'{pair[0]}'", auth=f"'{pair[1]}'")
    fake = http.server.ThreadingHTTPServer(("127.0.0.1", 0), Fake)
    threading.Thread(target=fake.serve_forever, daemon=True).start()
    rounds = lambda at: int(re.findall(r"-?\d+", php(f"$_CONFIG['push_fake'] = 'http://127.0.0.1:{fake.server_address[1]}'; echo push_round({at});") or "-1")[-1])
    noon = num("SELECT UNIX_TIMESTAMP(CURDATE()) + 12 * 3600")

    def away(choice):
        sql(f"UPDATE users SET laston = {noon - 3600}, hospital = 0, jail = 0, new_events = 0, new_mail = 0, energy = maxenergy, brave = maxbrave WHERE userid = 2")
        sql(f"UPDATE v4_push SET zone = 'UTC', quiet_from = 0, quiet_to = 0, per_day = 9, day = '', sent = 0, look_at = 0, clocks = '[]', clock_at = 0, clocks_for = 0, kinds = '', rounds = '{choice}' WHERE userid = 2")
        sql(f"UPDATE v4_prowl SET last = {noon} - 72000 + 600 WHERE userid = 2")
        sql(f"UPDATE v4_convoy_players SET free_at = {noon} + 600 WHERE userid = 2")
        Fake.got.clear()
    clocks = lambda: [c["key"] for c in json.loads(sql("SELECT clocks FROM v4_push WHERE userid = 2")[0][0])]
    try:
        away("prowl")
        check(rounds(noon) == 0 and clocks() == ["prowl"], "when they leave, what they chose is noted, and only that", clocks())
        n = sum(together([lambda: rounds(noon + 660)] * 4))
        check(n == 1 and len(Fake.got) == 1, "told once when its time comes, though four rounds ran at the same moment", (n, len(Fake.got)))
        check(rounds(noon + 9000) == 0 and len(Fake.got) == 1, "and not again")
        away("prowl,road")
        rounds(noon)
        check(rounds(noon + 660) == 1 and len(Fake.got) == 1, "two at once are one message", len(Fake.got))
        away("prowl")
        rounds(noon)
        sql("UPDATE users SET jail = 300 WHERE userid = 2")
        check(rounds(noon + 660) == 0 and not Fake.got, "nothing is said to somebody who has been put away since")
        sql("UPDATE users SET jail = 3 WHERE userid = 2")
        away("prowl")
        sql("UPDATE users SET jail = 3 WHERE userid = 2")
        rounds(noon)
        check(clocks() == ["prowl"], "somebody who leaves from a cell for three minutes is still told about tonight", clocks())
        sql("UPDATE users SET jail = 300 WHERE userid = 2")
        sql("UPDATE v4_push SET clocks_for = 0 WHERE userid = 2")
        rounds(noon)
        check(clocks() == [], "and one who will be in there past it is not", clocks())
        away("road")
        rounds(noon)
        sql(f"UPDATE v4_convoy_players SET free_at = {noon} + 5000 WHERE userid = 2")
        check(rounds(noon + 660) == 0 and not Fake.got and clocks() == ["road"], "what has been put off is not told early, and not forgotten", clocks())
        check(rounds(noon + 5060) == 1 and len(Fake.got) == 1 and clocks() == [], "but told when it comes", clocks())
        away("")
        check(rounds(noon) == 0 and rounds(noon + 660) == 0 and not Fake.got, "and nothing to whoever chose nothing")
    finally:
        fake.shutdown()
        sql("DELETE FROM v4_push_devices WHERE userid = 2")
        sql("UPDATE users SET jail = 0 WHERE userid = 2")


def main():
    srv = Server(int(os.environ.get("MCC_TEST_PORT", 18188)))
    with srv:
        s = Session(srv.base)
        s.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_push_due'")         # no rounds but the ones asked for here
        home(s)
        pages = together([lambda: s.get("/index.php")] * 4)
        check(all(p[0] == 200 and "class='next'" in p[2] for p in pages), "four looks at home at the same moment are four whole pages")
        phone(s)
        out = srv.log_text() if hasattr(srv, "log_text") else ""
        check("Fatal" not in out and "Warning" not in out, "nothing broke underneath", out[-1500:])
    print("everything passed" if not failed else f"{failed} failed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
