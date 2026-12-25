#!/usr/bin/env python3
"""What people look like: the studio, the wardrobe, the tailor, marks of life, the photo booth and the Society Page.

    python3 tests/v4/looks.py          (needs a fresh game from tools/dev/setup.php)
"""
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


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def php(code):
    r = subprocess.run(["php", "-r", "chdir($argv[1]); $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $MCC_BOOT = 'public'; require 'engine/boot.php'; ob_end_clean(); " + code, ROOT], capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def outcome(page):
    m = re.search(r"class='outcome.*?</section>", page, re.S)
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", m.group(0)))).strip() if m else ""


def token(s, path):
    return re.search(r"name='verf' value='([^']+)'", s.get("/booth.php" if path.startswith("/booth.php") else path)[2]).group(1)


def post(s, path, **fields):
    return outcome(s.get(path, dict(fields, verf=token(s, path)))[2])


def together(sessions, path, fields):
    """every session sends the same thing at the same moment"""
    tokens = [token(s, path) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, tk):
        gate.wait()
        out.append(outcome(s.get(path, dict(fields, verf=tk))[2]))
    threads = [threading.Thread(target=go, args=x) for x in zip(sessions, tokens)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def queries(body):
    return int(re.search(r'class="foot">(\d+) queries', body).group(1))


def quiet(s, path):
    """What a page asks for by itself. One load in many also does the city's clocks (the paper, the trains, the book), so the lowest of a few counts."""
    return min(queries(s.get(path)[2]) for _ in range(4))


def cash(who=2):
    return int(one(f"SELECT money FROM users WHERE userid = {who}"))


def look(who=2):
    return json.loads(one(f"SELECT look FROM v4_looks WHERE userid = {who}"))


FACE = {"skin": "umber", "hair": "afro", "age": "old", "specs": "round"}


def drawing(a):
    """every choice, every piece of clothing, every pose and place draws without a complaint"""
    out = php("""
        $bad = []; $n = 0;
        $see = function (string $svg, string $what) use (&$bad, &$n): void {
            $n++;
            $x = new DOMDocument();
            if (!@$x->loadXML($svg) || preg_match('/NAN|INF|Array|  |--/', $svg)) { $bad[] = $what; }
        };
        foreach (MCC_PERSON as $k => [, $all]) { foreach ($all as $v => $_) { $see(person_svg([$k => $v] + person_from(7)), "$k $v"); } }
        foreach (MCC_CLOTHES as $k => $c) { $p = person_from(7); $p['wear'][$c[0]] = $k; $see(person_svg($p), $k); $see(figure_svg($p), "$k figure"); }
        foreach (MCC_POSES as $k => $_) { $see(figure_svg(person_from(9), $k, 'plain'), $k); }
        foreach (MCC_PLACES as $k => $_) { $see(figure_svg(person_from(9), 'easy', $k), $k); $see(photo_svg([person_from(1), person_from(2), person_from(3), person_from(4)], $k, 'sepia'), $k); }
        foreach (array_keys(MCC_LOOK_MARKS) as $k) { $see(person_svg(['signs' => [$k]] + person_from(7)), $k); }
        $round = 0;
        for ($i = 1; $i < 60; $i++) { $p = person_clean(person_from($i)); $q = person_decode(person_encode($p)); ksort($p['wear']); ksort($q['wear']); $round += array_diff_key($p, ['signs' => 1]) == array_diff_key($q, ['signs' => 1]) ? 1 : 0; }
        echo json_encode([$n, array_slice($bad, 0, 8), $round]);""")
    n, bad, whole = json.loads(out)
    fits = php("""$bad = 0; $soft = function (int $id): bool { $r = art_random($id * 131 + 17); $r(0, 9); return $r(0, 1) === 1; };
        for ($i = 1; $i < 1500; $i++) { $bad += $soft(person_seed($i, 'Female')) ? 0 : 1; $bad += $soft(person_seed($i, 'Male')) ? 1 : 0; $bad += person_seed($i, '') === $i ? 0 : 1; } echo $bad;""")
    check(fits == "0", "a resident's face goes with the name they were given, and a player's is the one they always had", fits)
    check(n > 350 and bad == [], f"{n} drawings: every choice, piece, pose and place is well-formed", bad)
    check(whole == 59, "a person written as a code for the mirror comes back the same", whole)
    for path, what in (("k=face&id=2", "a player"), ("k=face&id=900003", "somebody in the story"), ("k=face&id=500000044", "one of the Outfit"), ("k=figure&id=2", "a figure"), ("k=try&c=%3Cscript%3E", "a nonsense code"), ("k=photo&id=999999", "a print that is not there")):
        code, head, body = a.get("/art.php?" + path)
        check(body.startswith("<svg") and body.rstrip().endswith("</svg>") and "<script" not in body and code in (200, 404), f"art.php draws {what}", (code, body[:80]))
    check(a.get("/art.php?k=face&id=900003")[2] == a.get("/art.php?k=face&id=900003")[2] != a.get("/art.php?k=face&id=900004")[2], "computer characters keep one face each, and not the same one")


def studio(a, b, c, more):
    before = a.get("/art.php?k=face&id=2")[2]
    page = a.get("/looks.php")[2]
    check("This is me" in page and queries(page) <= 24, "the studio opens for somebody who has no face yet", queries(page))
    r = post(a, "/looks.php?at=face", do="try", **FACE)
    check("mirror" in r and one("SELECT COUNT(*) FROM v4_looks") == "0", "looking in the mirror keeps nothing", r)
    r = outcome(a.get("/looks.php?at=face", dict(FACE, do="save"))[2])
    check("too long" in r and one("SELECT COUNT(*) FROM v4_looks") == "0", "without the token no face is made", r)
    money = cash()
    out = together(more, "/looks.php?at=face", dict(FACE, do="save", coat="gown_red", hat="cap_grey"))
    check(sum("That is you" in r for r in out) == 1 and cash() == money, "the first face is free, and made once however many windows ask", out)
    me = look()
    check(all(me[k] == v for k, v in FACE.items()) and "gown" not in one("SELECT wear FROM v4_looks WHERE userid = 2"), "it is the face asked for, without clothes that are not theirs", me)
    check(a.get("/art.php?k=face&id=2")[2] != before, "the picture everywhere is the new one")
    r = post(a, "/looks.php?at=face", do="save", hair="'><script>", skin="purple", nose="hooked")
    me = look()
    check(me["hair"] == "afro" and me["skin"] == "umber" and me["nose"] == "hooked", "choices that do not exist are left as they were", me)
    check(cash() == money and "free" in r, "for a day a change is free", r)
    check("face you came in with" in post(a, "/looks.php?at=face", do="save"), "no change is no visit")

    v1 = one("SELECT changed FROM v4_looks WHERE userid = 2")
    other = b.get("/viewuser.php?u=2")[2]
    check(f"id=2&amp;v={v1}" in other and f"id=3&amp;v={php('echo MCC_PERSON_ART;')}'" in other, "other players' pages ask for the new picture, and for everybody else's old one")
    sql("UPDATE v4_looks SET wet = 1 WHERE userid = 2")
    barber = 80 + 15 * int(one("SELECT level FROM users WHERE userid = 2"))
    r = post(a, "/looks.php?at=face", do="save", hair="bald", tint="red")
    check(cash() == money - barber, "once it is dry the barber is paid, once for hair and colour together", (money - cash(), r))
    check(int(one("SELECT changed FROM v4_looks WHERE userid = 2")) > int(v1), "and the picture has a new number")
    sql("UPDATE users SET money = 5 WHERE userid = 2")
    r = post(a, "/looks.php?at=face", do="save", nose="broken", hair="bob")
    check("do not have it" in r and look()["hair"] == "bald" and cash() == 5, "without the money nothing changes", r)
    sql(f"UPDATE users SET money = {money} WHERE userid = 2")
    check(int(one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'looks.php'")) > 0, "what was paid is in the ledger")


def clothes(a, b, c, more):
    page = a.get("/looks.php?at=clothes")[2]
    check(queries(page) <= 24, "the wardrobe is drawn in 24 queries or fewer", queries(page))
    check("the tailor in <" not in page, "and names only cities this game has")
    r = post(a, "/looks.php?at=clothes", do="dress", coat="gown_red", hat="boater", pose="crossed", place="roof")
    row = sql("SELECT wear, pose, place FROM v4_looks WHERE userid = 2")[0]
    check("gown_red" not in row[0] and "boater" not in row[0] and row[1:] == ["crossed", "roof"], "clothes that are not yours stay off; how and where you stand is kept", row)
    for p in ("violin", "baker_brown", "under_white", "boots_black", "bow_black", "suit_navy"):
        sql(f"INSERT IGNORE INTO v4_wardrobe VALUES (2, '{p}', 1, '')")
    r = post(a, "/looks.php?at=clothes", do="dress", hand="violin", hat="baker_brown", shirt="under_white", shoes="boots_black", coat="work_blue")
    check(one("SELECT air FROM v4_looks WHERE userid = 2") == "rough" and "Rough" in r, "enough of one kind and the city takes you for it", r)
    check(php("echo look_bonus(2, 'crime_pay'), ',', look_bonus(2, 'job_pay'), ',', look_bonus(2, 'fight_damage'), ',', look_bonus(3, 'crime_pay');") == "2,-2,0,0", "which is worth two in a hundred, and nothing in a fight")
    check(php("$n = 0; foreach (MCC_LOOK_AIRS as $a) { foreach ($a[2] as $k => $v) { $n += abs($v) > 4 || str_starts_with($k, 'fight') ? 1 : 0; } } echo $n;") == "0", "no impression is worth more than four in a hundred")
    check(php("echo look_manner(2, 'door')[0], look_manner(3, 'judge')[0], look_manner(2, 'nobody')[0];") == "-100", "a doorman has an opinion; somebody unheard of has none")

    sql("INSERT INTO v4_heat (userid, points, at, file) VALUES (2, 4000, UNIX_TIMESTAMP(), '') ON DUPLICATE KEY UPDATE points = 4000, at = UNIX_TIMESTAMP()")
    heat = lambda: float(one("SELECT points FROM v4_heat WHERE userid = 2")) / 100
    out = together(more, "/looks.php?at=clothes", {"do": "dress", "coat": "suit_grey", "hat": ""})
    check(sum("heat drops" in r for r in out) == 1 and 33 <= heat() <= 34.5, "a different coat and hat lose some heat, once", (heat(), out))
    post(a, "/looks.php?at=clothes", do="dress", coat="suit_navy", hat="baker_brown")
    check(heat() > 33, "and not again the same evening", heat())

    r = post(a, "/looks.php?at=clothes", do="keep", n=1, name="<b>Sunday</b>")
    page = a.get("/looks.php?at=clothes")[2]
    check("&lt;b&gt;Sunday" in page and "<b>Sunday</b>" not in page.replace("<b>&lt;b&gt;", ""), "an outfit is kept under a name, escaped", r)
    post(a, "/looks.php?at=clothes", do="dress", coat="suit_grey")
    check("suit_navy" not in one("SELECT wear FROM v4_looks WHERE userid = 2") and post(a, "/looks.php?at=clothes", do="wear", n=1) and "suit_navy" in one("SELECT wear FROM v4_looks WHERE userid = 2"), "and put on again with one press")
    check("no such hanger" in post(a, "/looks.php?at=clothes", do="keep", n=99, name="x") and "empty" in post(a, "/looks.php?at=clothes", do="wear", n=5), "a hanger that is not there is refused")


def tailor(a, b, c, more):
    window = json.loads(php("echo json_encode(look_window(1));"))
    sql("DELETE FROM v4_wardrobe WHERE userid = 2 AND piece IN ('" + "','".join(window) + "')")
    sql("UPDATE users SET money = 1000000, location = 1 WHERE userid = 2")
    piece, price = [(k, v) for k, v in window.items()][1]
    check(len(window) >= 8 and window == json.loads(php("echo json_encode(look_window(1));")) and window != json.loads(php("echo json_encode(look_window(2));")), "the window is the same all day, and another one in another city", window)
    page = a.get("/looks.php?at=tailor")[2]
    check(f"value='{piece}'" in page and queries(page) <= 24, "the tailor shows it", queries(page))
    out = together(more, "/looks.php?at=tailor", {"do": "buy", "piece": piece})
    check(sum("Wrapped" in r for r in out) == 1 and cash() == 1000000 - price, "bought once and paid once, however many windows press", (cash(), out))
    r = post(a, "/looks.php?at=tailor", do="buy", piece="champion")
    r2 = post(a, "/looks.php?at=tailor", do="buy", piece=[p for p in ("coat_red", "gown_green", "cape_black", "oilskin", "robe_gold") if p not in window][0])
    check("not in the window" in r and "not in the window" in r2 and cash() == 1000000 - price, "what is not in the window is not for sale", (r, r2))
    gift, cost = [(k, v) for k, v in window.items()][2]
    sql(f"DELETE FROM v4_wardrobe WHERE userid = 3 AND piece = '{gift}'")
    r = post(a, "/looks.php?at=tailor", **{"do": "buy", "piece": gift, "for": "player2"})
    check("player2" in r and one(f"SELECT how FROM v4_wardrobe WHERE userid = 3 AND piece = '{gift}'") == "A present from player1" and cash() == 1000000 - price - cost, "a present arrives with a name on it, at the full price", r)
    check("already" in post(a, "/looks.php?at=tailor", **{"do": "buy", "piece": gift, "for": "player2"}) and cash() == 1000000 - price - cost, "a second one is not sent and not charged")
    check("nobody by that name" in post(a, "/looks.php?at=tailor", **{"do": "buy", "piece": gift, "for": "<i>x"}), "nor one to nobody")


def life(a, b, c, more):
    sql("DELETE FROM v4_wardrobe WHERE userid = 4")
    php("progress_add(4, 'fights_won', 24);")
    none = one("SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 4")
    php("progress_add(4, 'fights_won', 1);")
    won = php("echo implode(',', array_keys(array_filter(MCC_CLOTHES, fn ($c) => $c[6] === 'count:fights_won:25')));")
    check(none == "0" and one(f"SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 4 AND piece = '{won}'") == "1", "twenty-five fights won bring a piece of clothing, at the twenty-fifth", won)
    php("progress_add(4, 'heists', 1); look_fight(['username' => 'x'], ['userid' => 3, 'user_level' => 1], 'hospitalise', []); look_fight(['username' => 'x'], ['userid' => 9, 'user_level' => 0], 'leave', []); look_beaten(2, 'y');")
    marks = sorted(f"{u}:{m}" for u, m in sql("SELECT userid, mark FROM v4_look_marks"))
    check(marks == ["2:eye", "3:eye", "3:stitches", "4:soot"], "a lost fight leaves a black eye, a heist leaves soot, a computer character heals", marks)
    page = a.get("/looks.php?at=face")[2]
    start = one("SELECT starts FROM v4_look_marks WHERE userid = 2")
    check("A black eye" in page and int(re.search(r"id=2&amp;v=(\d+)", page).group(1)) >= int(start) > 1000, "it is on the page, and the picture has a new number", start)
    php("face_mark(2, 'eye', 60, 'a door');")
    check(one("SELECT ends - starts FROM v4_look_marks WHERE userid = 2") == "86400", "a smaller knock does not heal the first")
    money = cash()
    out = together(more, "/looks.php?at=face", {"do": "powder"})
    check(sum("Nothing happened" in r for r in out) == 1 and cash() == money - 60 - 10 * int(one("SELECT level FROM users WHERE userid = 2")), "powder hides it, paid once", (money - cash(), out))
    check(php("echo in_array('eye', look_of(2)['signs'], true) ? 'yes' : 'no';") == "no", "and the face is clean")

    sql("UPDATE users SET location = 6 WHERE userid = 2")
    php("progress_add(2, 'travel');")
    check(php("echo in_array('tan', look_of(2)['signs'], true) ? 'yes' : 'no';") == "no" and 6.9 < float(one("SELECT (starts - UNIX_TIMESTAMP()) / 86400 FROM v4_look_marks WHERE userid = 2 AND mark = 'tan'")) < 7.1, "a tan takes a week in the sun")
    sql("UPDATE v4_look_marks SET starts = UNIX_TIMESTAMP() - 5 WHERE userid = 2 AND mark = 'tan'")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    php("progress_add(2, 'travel');")
    left = float(one("SELECT (ends - UNIX_TIMESTAMP()) / 86400 FROM v4_look_marks WHERE userid = 2 AND mark = 'tan'"))
    check(php("echo in_array('tan', look_of(2)['signs'], true) ? 'yes' : 'no';") == "yes" and 4.9 < left < 5.1, "and fades after leaving", left)

    sql("UPDATE users SET jail = 90 WHERE userid = 4")
    c.get("/index.php")
    c.get("/index.php")
    check(one("SELECT COUNT(*) FROM v4_look_marks WHERE userid = 4 AND mark = 'pale'") == "1" and one("SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 4 AND piece = 'stripes'") == "1", "a long stay in a cell shows, and leaves a suit of stripes")
    sql("UPDATE users SET jail = 0 WHERE userid = 4")

    # lists of faces ask for nothing
    page, before = a.get("/halloffame.php")[2], quiet(a, "/halloffame.php")
    sql("INSERT INTO v4_looks (userid, look, wear, changed) SELECT 600000 + userid, '{}', '{}', UNIX_TIMESTAMP() - userid FROM users")
    after = quiet(a, "/halloffame.php")
    check(page.count("k=face") > 3 and after == before, "a list of faces costs no query, whoever has changed", (page.count("k=face"), before, after))
    got = php("$GLOBALS['mcc_faces'] = null; $l = $db->row('SELECT (' . looks_recent_sql() . ') AS l', looks_recent_params())['l']; looks_boot(2, substr($l, 0, 60), ''); echo look_version(600002) > 1000 ? 'asked again' : 'lost';")
    check(got == "asked again", "a list cut short by the database is noticed and asked for again", got)
    sql("DELETE FROM v4_looks WHERE userid > 600000")


def booth(a, b, c, more):
    sql("UPDATE users SET money = 100000 WHERE userid IN (2, 3)")
    page = a.get("/booth.php")[2]
    check(queries(page) <= 24, "the booth opens in 24 queries or fewer", queries(page))
    price = 250 + 25 * int(one("SELECT level FROM users WHERE userid = 2"))
    r = post(a, "/booth.php", do="open", place="bar", print="sepia", names="nobody at all")
    check("Nobody here is called" in r and cash() == 100000, "nobody by that name, and nothing paid", r)
    check("does not do that" in post(a, "/booth.php", do="open", place="moon", print="sepia"), "a backdrop that is not there is refused")
    out = together(more, "/booth.php", {"do": "open", "place": "bar", "print": "sepia", "names": "player2, player3", "caption": "<u>us</u>"})
    check(sum("booth is yours" in r for r in out) == 1 and cash() == 100000 - price, "held once and paid once", (cash(), out))
    shot = one("SELECT MAX(id) FROM v4_photos")
    check("not waiting for you" in post(a, "/booth.php", do="in", photo=shot) and "has been taken" in post(b, "/booth.php", do="take", photo=shot), "only those asked may step in, and only who paid may press the button")
    check("wants you in a picture" in b.get("/booth.php")[2] and "You are in" in post(b, "/booth.php", do="in", photo=shot), "a friend who was asked steps in")
    check(a.get(f"/art.php?k=photo&id={shot}")[0] == 404, "no print before it is taken")
    out = together(more, "/booth.php", {"do": "take", "photo": shot})
    people = json.loads(one(f"SELECT people FROM v4_photos WHERE id = {shot}"))
    check(sum("Flash" in r for r in out) == 1 and len(people) == 2 and one(f"SELECT COUNT(*) FROM v4_photo_people WHERE photo = {shot}") == "2", "taken once, with those who stepped in and nobody else", out)
    was = a.get(f"/art.php?k=photo&id={shot}")[2]
    post(a, "/looks.php?at=clothes", do="dress", coat="suit_grey", hat="", place="snow")
    check(was.startswith("<svg") and a.get(f"/art.php?k=photo&id={shot}")[2] == was, "a print stays as it was taken")
    check("On the wall" in post(a, "/booth.php", do="hang", photo=shot) and "not your print" in post(c, "/booth.php", do="hang", photo=shot), "yours can go on your wall, somebody else's cannot")
    home = c.get("/home.php?u=2")[2]
    check(f"k=photo&amp;id={shot}" in home and "&lt;u&gt;us" in home and "<u>us" not in home, "a visitor sees it there, with its caption escaped")
    post(b, "/booth.php", do="burn", photo=shot)
    check(one(f"SELECT COUNT(*) FROM v4_photos WHERE id = {shot}") == "1" and a.get("/booth.php")[2].count("class='print'") == 1, "burning your print leaves the others theirs")
    post(a, "/booth.php", do="burn", photo=shot)
    check(one(f"SELECT COUNT(*) FROM v4_photos WHERE id = {shot}") == "0", "and with the last one the negative goes")


def society(a, b, c, more):
    best = json.loads(php("""
        $s = society_subject(society_week()); $wear = [];
        foreach (MCC_SOCIETY as $k => $x) { foreach ($x[2] as $r) { foreach ($r[1] === '' ? [] : explode('+', $r[1]) as $slot) { if (!isset(MCC_CLOTHES_SLOTS[$slot])) { exit('slot'); } } } }
        for ($i = 0; $i < 60000; $i++) { $w = []; foreach (MCC_CLOTHES_SLOTS as $slot => $_) { $all = array_keys(array_filter(MCC_CLOTHES, fn ($c) => $c[0] === $slot)); if (random_int(0, 2)) { $w[$slot] = $all[array_rand($all)]; } }
            $n = count(array_filter(society_judge($w, $s))); if ($n === 5) { $wear = $w; break; } }
        echo json_encode($wear);"""))
    check(len(best) > 1, "the week's subject can be dressed for")
    page = a.get("/booth.php?at=society")[2]
    check(page.count("not on you") + page.count("you have it on") == 5 and queries(page) <= 24, "the five things wanted are printed", queries(page))
    sql("UPDATE v4_looks SET wear = '" + json.dumps(best) + "' WHERE userid = 2")
    out = together(more, "/booth.php?at=society", {"do": "send"})
    check(sum("Printed" in r for r in out) == 1 and one("SELECT COUNT(*) FROM v4_wardrobe WHERE userid = 2 AND piece = 'pin_page'") == "1", "sent once, printed, and the pin comes", out)
    check("quite enough" in post(a, "/booth.php?at=society", **{"do": "nod", "for": 2}) and "not on the page" in post(b, "/booth.php?at=society", **{"do": "nod", "for": 4}), "no nod for yourself or for nobody")
    post(b, "/booth.php?at=society", **{"do": "nod", "for": 2})
    r = post(b, "/booth.php?at=society", **{"do": "nod", "for": 2})
    check(one("SELECT nods FROM v4_society WHERE userid = 2") == "1" and "gave yours" in r, "one nod a week each", r)
    check("Make a face first" in post(c, "/booth.php?at=society", do="send"), "nobody is printed without a face")


def main():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(int(os.environ.get("MCC_TEST_PORT", 18971))) as srv:
        def login(name, password):
            s = Session(srv.base)
            ok = s.login(name, password)[0]
            s.get("/index.php")               # the first page after an update brings the database up to date
            return s, ok
        (a, ok), (b, _), (c, _) = login("player1", "playerpass1"), login("player2", "playerpass2"), login("player3", "playerpass3")
        check(ok, "player1 logs in")
        more = [login("player1", "playerpass1")[0] for _ in range(4)]
        drawing(a)
        for part in (studio, clothes, tailor, life, booth, society):
            part(a, b, c, more)
        stranger = Session(srv.base)
        check(all(stranger.get(p)[0] in (301, 302, 303) for p in ("/looks.php", "/booth.php")), "nobody gets in without logging in")
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
