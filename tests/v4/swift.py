#!/usr/bin/env python3
"""The game as an app: packed files and their budgets, pages fetched ahead, the one live channel, notifications on phones
(sent to a stand-in on this machine, never outside), the Go to box, and what belongs to this phone.

    python3 tests/v4/swift.py        (needs a fresh game from tools/dev/setup.php)
"""
import gzip
import http.server
import json
import os
import re
import subprocess
import sys
import threading
import time
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

# The budgets, in bytes and requests. The shell is what every page pays for. Raise one only on purpose, and say why.
JS_GZ, JS_RAW = 26200, 88000          # every shared script together: 20 KB and 66 KB at first, 25 and 83 with the sound switch, 26.1 with the bars that open a box to fill them (the box itself is fetched when wanted)
CSS_GZ, CSS_RAW = 19000, 90000        # every shared stylesheet together: at first 15 KB and 70 KB
PAGE_GZ = 24000                       # one page's HTML
PAGE_JS_GZ, PAGE_CSS_GZ = 9000, 9000  # a page's own script, and its own stylesheet
REQUESTS = 5                          # scripts and stylesheets a page may ask for, all told

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q) or 0))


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


def php(code):
    """run a few lines inside the game and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def raw(url, headers=None):
    """a plain request, with no session: status, headers, bytes"""
    try:
        r = urllib.request.build_opener(urllib.request.ProxyHandler({})).open(urllib.request.Request(url, headers=headers or {}), timeout=30)
        return r.status, r.headers, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.headers, e.read()


def ahead(s, path):
    """ask for a page the way js/shell/go.js does before it is wanted"""
    try:
        r = s.open(urllib.request.Request(s.base + path, headers={"X-MCC-Ahead": "1"}), timeout=30)
        return r.status, r.read().decode("latin-1")
    except urllib.error.HTTPError as e:
        return e.code, ""


def verf(page, near):
    m = re.search(near + r".*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


class Fake(http.server.BaseHTTPRequestHandler):
    """stands in for a phone maker's push service"""
    got, answer = [], 201

    def do_POST(self):
        Fake.got.append((dict(self.headers), self.rfile.read(int(self.headers["Content-Length"]))))
        self.send_response(Fake.answer)
        self.send_header("Content-Length", "0")
        self.end_headers()

    def log_message(self, *a):
        pass


# the phone's half, written apart from the game's: open a sealed message, and check the game's signature
OPEN = r"""
[$pem, $ua, $auth, $hex, $head] = json_decode(%r, true);
$un = fn ($s) => base64_decode(strtr($s, '-_', '+/'));
$b = hex2bin($hex); $salt = substr($b, 0, 16); $len = ord($b[20]); $as = substr($b, 21, $len); $sealed = substr($b, 21 + $len);
$spki = fn ($p) => "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $p), 64, "\n") . "-----END PUBLIC KEY-----\n";
$ecdh = openssl_pkey_derive($spki($as), $pem, 32);
$mac = fn ($k, $m, $n) => substr(hash_hmac('sha256', $m, $k, true), 0, $n);
$ikm = $mac($mac_key = hash_hmac('sha256', $ecdh, $un($auth), true), "WebPush: info\0" . $un($ua) . $as . "\1", 32);
$prk = hash_hmac('sha256', $ikm, $salt, true);
$plain = openssl_decrypt(substr($sealed, 0, -16), 'aes-128-gcm', $mac($prk, "Content-Encoding: aes128gcm\0\1", 16), OPENSSL_RAW_DATA, $mac($prk, "Content-Encoding: nonce\0\1", 12), substr($sealed, -16));
preg_match('/^vapid t=([^.]+)\.([^.]+)\.([^,]+), k=(\S+)$/', $head, $m);
$sig = $un($m[3]); $int = function ($n) { $n = ltrim($n, "\0"); $n = ord($n[0]) > 127 ? "\0$n" : $n; return "\2" . chr(strlen($n)) . $n; };
$der = $int(substr($sig, 0, 32)) . $int(substr($sig, 32)); $der = "\x30" . chr(strlen($der)) . $der;
echo json_encode(['plain' => rtrim($plain, "\2"), 'signed' => strlen($sig) === 64 && openssl_verify("$m[1].$m[2]", $der, $spki($un($m[4])), OPENSSL_ALGO_SHA256) === 1, 'claim' => json_decode($un($m[2]), true), 'key' => $m[4]]);
"""

VECTOR = r"""
$d = push_unb64('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
$pub = push_unb64('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
$pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode(hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $pub), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
echo push_b64(push_encrypt('When I grow up, I want to be a watermelon', push_unb64('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4'), push_unb64('BTBZMqHH6r4Tts7J_aSIgg'), [$pub, $pem], push_unb64('DGv6ra1nlYgDCS1FRnbzlw')));
"""
SEALED = "DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN"


def files(server, s):
    page = s.get("/index.php")[2]
    packs = [u.replace("&amp;", "&") for u in re.findall(r"(?:href|src)='(pack\.php[^']+)'", page)]
    check(len(packs) == 2, "the shared styles and the shared scripts are one file each", packs)
    listed = page
    check(all(f"js/shell/{n}.js" in listed for n in ("go", "channel", "sheet", "push", "palette")) and "js/notify.js" in listed and "css/swift.css" in listed, "nothing was left out of them")
    for u in packs:
        code, h, body = raw(f"{server.base}/{u}")
        zipped, kind = len(gzip.compress(body, 6)), "css" if "f=css" in u else "js"
        most = (CSS_GZ, CSS_RAW) if kind == "css" else (JS_GZ, JS_RAW)
        check(code == 200 and "immutable" in h["Cache-Control"], f"the {kind} pack is kept until it changes", h["Cache-Control"])
        check(zipped <= most[0] and len(body) <= most[1], f"budget: shared {kind} is {zipped} bytes packed, {len(body)} open (at most {most[0]}, {most[1]})")
        h2, small = raw(f"{server.base}/{u}", {"Accept-Encoding": "gzip"})[1:]
        check(h2["Content-Encoding"] == "gzip" and gzip.decompress(small) == body, f"the {kind} pack travels packed")
    check("no-store" in raw(f"{server.base}/pack.php?v=0&f=css/v4.css")[1]["Cache-Control"], "an old address for a new file is not kept")
    bad = ["config.php", "../config.php", "js/../config.php", "css/v4.css,js/play.js", "css/v4.css,config.php", "js/page/gym.js/../../../config.php", "", "js/none.js", "css/v4.css%00.css"]
    check(all(raw(f"{server.base}/pack.php?v=1&f={b}")[0] == 404 for b in bad), "it gives out nothing else", [b for b in bad if raw(f"{server.base}/pack.php?v=1&f={b}")[0] != 404])

    def heavy(kind):
        out = []
        for f in sorted(os.listdir(os.path.join(ROOT, kind, "page"))):
            n = len(gzip.compress(open(os.path.join(ROOT, kind, "page", f), "rb").read(), 6))
            if n > (PAGE_JS_GZ if kind == "js" else PAGE_CSS_GZ):
                out.append(f"{f} {n}")
        return out
    check(not heavy("js") and not heavy("css"), "budget: no page has a heavy script or stylesheet of its own", heavy("js") + heavy("css"))
    over, deep = [], []
    for p in ("index", "explore", "gym", "criminal", "bank", "inventory", "mailbox", "events", "streets", "phone", "app", "preferences"):
        body = s.get(f"/{p}.php")[2]
        n = len(re.findall(r"<script[^>]*\ssrc=|<link[^>]*rel=['\"]stylesheet", body))
        if n > REQUESTS or len(gzip.compress(body.encode("latin-1"), 6)) > PAGE_GZ:
            over.append(f"{p}: {n} files, {len(gzip.compress(body.encode('latin-1'), 6))} bytes")
        q = int((re.search(r"(\d+) queries", body) or [0, 0])[1])
        if q > 24 and p in ("app", "preferences"):
            deep.append(f"{p}: {q}")
    check(not over, f"budget: at most {REQUESTS} scripts and styles a page, and {PAGE_GZ} bytes of page", over)
    check(not deep, "app.php and preferences.php ask the database little", deep)


def early(s):
    page = s.get("/gym.php")[2]
    before = verf(page, "class='play gym" if "class='play gym" in page else "<form")
    code, again = ahead(s, "/gym.php")
    check(code == 200 and before != "" and before in again, "a page made ahead of time leaves the form on the screen its token")
    r = s.get("/gym.php", {"verf": before, "stat": "Strength", "amnt": "1", "amount": "1"})[2]
    check("had expired" not in r and "took too long" not in r, "and that form still works")
    refused = [p for p in ("/events.php", "/mailbox.php", "/chat.php", "/attack.php", "/streets.php", "/gym.php?x=1", "/cases.php", "/announcements.php") if ahead(s, p)[0] == 200 and ahead(s, p)[1] != ""]
    check(not refused, "pages that change when they are looked at are never made ahead", refused)
    home = s.get("/index.php")[2]
    check("logout" in re.search(r"data-whole='([^']*)'", home)[1].split(), "signing out is always an ordinary link")
    names = re.search(r"data-ahead='([^']*)'", home)[1].split()
    sql("UPDATE users SET money = 5000, crystals = 5, energy = 5, brave = 3 WHERE userid = 2")
    watch = "SELECT CONCAT_WS('.', money, crystals, energy, brave, hp, new_events, new_mail, jail, hospital) FROM users WHERE userid = 2"
    was, count = one(watch), num("SELECT COUNT(*) FROM events") + num("SELECT COUNT(*) FROM mail")
    broken = [n for n in names if ahead(s, f"/{n}.php")[0] not in (200, 204, 302)]
    check(not broken and one(watch) == was and num("SELECT COUNT(*) FROM events") + num("SELECT COUNT(*) FROM mail") == count, f"{len(names)} pages may be made ahead, and doing so changed nothing about the player", broken or one(watch))
    check("<a href='gym.php'" in home and 'class="skip" href="#main"' in home and 'id="main"' in home, "every link is a link without JavaScript, and the keyboard can skip the menu")


def live(server, s, other):
    ask = lambda q="", who=s: who.get("/live.php" + q)
    code, _, body = Session(server.base).get("/live.php")
    check(code == 401 and json.loads(body)["ok"] is False, "the channel says nothing to a stranger")
    d = json.loads(ask()[2])
    check(d["live"]["money"] == 5000 and {"bars", "notifications", "clocks", "now"} <= set(d["live"]), "the first answer has everything", d)
    t = time.time()
    r = json.loads(ask(f"?s={d['sig']}")[2])
    check(r.get("same") and r["next"] >= 5 and time.time() - t < 2, "nothing new, and not asked to wait: answered at once, and told when to ask again", r)
    out = {}

    def wait():
        t = time.time()
        out["r"] = json.loads(ask(f"?s={d['sig']}&hold=1")[2])
        out["t"] = time.time() - t
    th = threading.Thread(target=wait)
    th.start()
    time.sleep(1.5)
    t = time.time()
    s.get("/bank.php")
    check(time.time() - t < 1.4, "a page opens while the question is held")
    sql("UPDATE users SET money = money + 1 WHERE userid = 2")
    th.join()
    check(out["r"].get("again") and 1 < out["t"] < 6, "a held question is answered when something happens", out)
    d = json.loads(ask(f"?s={d['sig']}")[2])
    check(d["live"]["money"] == 5001, "and the next has the news")
    # more askers than slots: one player asking twice gets one slot
    # (on a busy machine an ask can wait behind the held one and be answered with the news; if they all did, it is tried again)
    for n in range(1, 6):
        stop = threading.Timer(2.5, lambda: sql("UPDATE users SET money = money + 1 WHERE userid = 2"))
        stop.start()
        rs = [json.loads(x) for x in together([lambda: ask(f"?s={d['sig']}&hold=1")[2]] * 3)]
        stop.join()
        held = [r for r in rs if r.get("again")]
        away = [r for r in rs if r.get("same") and r["next"] > 0]
        late = [r for r in rs if "live" in r]
        right = len(held) == 1 and len(held) + len(away) + len(late) == 3 and all(r["live"]["money"] == 5001 + n for r in late)
        if away or not right:
            break
        d = json.loads(ask(f"?s={d['sig']}")[2])
    check(right and len(away) >= 1, "one player holds one slot, however many tabs ask", rs)
    sql("INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP(), 0, '<b>player2</b> attacked you &amp; left you there')")
    sql("UPDATE users SET new_events = new_events + 1, hospital = 5 WHERE userid = 2")
    d = json.loads(ask()[2])
    check(d["live"]["notifications"]["items"][0]["kind"] == "fight" and "<" not in d["live"]["notifications"]["items"][0]["text"], "news comes with its kind, as plain words", d["live"]["notifications"])
    c = [x for x in d["live"]["clocks"] if x["key"] == "hospital"]
    check(len(c) == 1 and 200 < c[0]["at"] - d["live"]["now"] <= 300, "and with the moment the player gets out of hospital", d["live"]["clocks"])
    sql("UPDATE users SET fedjail = 1 WHERE userid = 3")
    check(ask("", other)[0] == 403, "somebody locked out of the game gets nothing")
    sql("UPDATE users SET fedjail = 0, hospital = 0")
    kinds = php("foreach (['player2 attacked you', 'You have arrived in Vesper', 'player2 bought your 3 x Rope for $50', 'player2 wants to marry you', 'You claimed your daily reward'] as $t) { echo swift_kind($t), ','; }")
    check(kinds == "fight,done,money,people,,", "events are sorted into kinds", kinds)


def phone(server, s, other, fake):
    check(php(VECTOR) == SEALED, "messages are sealed exactly as the standard's own example (RFC 8291)")
    sql("DELETE FROM v4_push_keys")
    keys = together([lambda: json.loads(s.get("/push.php")[2])["key"], lambda: json.loads(other.get("/push.php")[2])["key"]])
    check(len(set(keys)) == 1 and len(keys[0]) == 87 and num("SELECT COUNT(*) FROM v4_push_keys") == 1, "the game makes its keys on first use, once", keys)
    check(Session(server.base).get("/push.php")[0] == 401, "a stranger gets no key")
    pair = json.loads(php("[$p, $k] = push_new_pair(); echo json_encode([push_b64($p), $k, push_b64(random_bytes(16))]);"))
    tk = json.loads(s.get("/push.php")[2])["tk"]
    want = {"do": "on", "tk": tk, "endpoint": "https://fcm.googleapis.com/fcm/send/one", "p256dh": pair[0], "auth": pair[2], "zone": "Europe/London"}
    check(s.get("/push.php", dict(want, tk=""))[0] == 403 and s.get("/push.php", dict(want, tk="x"))[0] == 403 and num("SELECT COUNT(*) FROM v4_push_devices") == 0, "no token, no subscription")
    bad = ["http://fcm.googleapis.com/x", "https://127.0.0.1/x", "https://localhost/x", "https://fcm.googleapis.com.evil.test/x", "https://evil.test/fcm.googleapis.com", "https://fcm.googleapis.com:8080/x", "https://u:p@fcm.googleapis.com/x",
           "https://fcm.googleapis.com@evil.test/x", "https://169.254.169.254/latest", "file:///etc/passwd", "https://fcm.googleapis.com/x\r\nX: y", "https://fcm.googleapis.com/" + "a" * 700, "", "https://evil.test#.push.apple.com/"]
    let = [b for b in bad if s.get("/push.php", dict(want, endpoint=b))[0] != 422]
    check(not let and num("SELECT COUNT(*) FROM v4_push_devices") == 0, "the game will only ever send to a phone maker's push service", let)
    check(s.get("/push.php", dict(want, p256dh="AAAA"))[0] == 422 and s.get("/push.php", dict(want, auth="AA"))[0] == 422, "keys that are not keys are refused")
    check(s.get("/push.php", want)[0] == 200 and s.get("/push.php", want)[0] == 200 and num("SELECT COUNT(*) FROM v4_push_devices") == 1 and one("SELECT zone FROM v4_push WHERE userid = 2") == "Europe/London", "a phone is remembered once, with its own clock")
    check(s.get("/push.php", dict(want, do="test"))[0] == 200 and not Fake.got, "the development server sends nothing outside")
    check(s.get("/push.php", dict(want, do="test"))[0] == 429, "and a trial message is one a minute")
    otk = json.loads(other.get("/push.php")[2])["tk"]
    other.get("/push.php", {"do": "off", "tk": otk, "endpoint": want["endpoint"]})
    check(num("SELECT COUNT(*) FROM v4_push_devices WHERE userid = 2") == 1, "nobody can turn off somebody else's phone")

    noon = num("SELECT UNIX_TIMESTAMP(CURDATE()) + 12 * 3600")
    rounds = lambda at: int(php(f"$_CONFIG['push_fake'] = '{fake}'; echo push_round({at});") or -1)

    def away(at, more=""):
        """the player left an hour ago, and has seen everything up to now"""
        sql(f"UPDATE users SET laston = {at - 3600}, hospital = 0, jail = 0, new_events = 1, new_mail = 1, energy = maxenergy, brave = maxbrave WHERE userid = 2")
        sql("UPDATE v4_push SET zone = 'UTC', quiet_from = 22, quiet_to = 8, per_day = 3, day = '', sent = 0, look_at = 0, clocks = '[]', clock_at = 0, clocks_for = 0, kinds = 'fight,mail,done', "
            "last_event = (SELECT COALESCE(MAX(evID), 0) FROM events), last_mail = (SELECT COALESCE(MAX(mail_id), 0) FROM mail)" + more + " WHERE userid = 2")
        Fake.got.clear()
    event = lambda text: sql(f"INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) VALUES (2, UNIX_TIMESTAMP(), 0, '{text}')")

    def opened(i=0):
        h, b = Fake.got[i]
        return json.loads(php(OPEN % json.dumps([pair[1], pair[0], pair[2], b.hex(), h["Authorization"]])))
    away(noon)
    check(rounds(noon) == 0 and not Fake.got, "nothing has happened, nothing is sent")
    event("<b>player2</b> attacked you and left you in hospital.")
    n = sum(together([lambda: rounds(noon + 60)] * 4))
    check(n == 1 and len(Fake.got) == 1, "an attack is told once, though four rounds ran at the same moment", (n, len(Fake.got)))
    m = opened()
    words = json.loads(m["plain"])
    check(m["signed"] and m["claim"]["aud"] == "https://fcm.googleapis.com" and m["key"] == keys[0], "signed by this game, for that push service", m)
    check(words == {"t": "player2 attacked you and left you in hospital.", "b": "", "u": "events.php", "n": 1}, "the phone can open it and read the words", words)
    event("player3 attacked you.")
    check(rounds(noon + 120) == 0, "the next one waits a while")
    event("You claimed your daily reward: $500")
    sql("INSERT INTO mail (mail_read, mail_from, mail_to, mail_time, mail_subject, mail_text) VALUES (0, 3, 2, UNIX_TIMESTAMP(), 'the plan', 'meet me at nine')")
    check(rounds(noon + 60 + 2700) == 1 and len(Fake.got) == 2, "and then")
    words = json.loads(opened(1)["plain"])
    check(words["n"] == 2 and "A letter from player2." in words["b"] and "plan" not in str(words) and "nine" not in str(words) and "daily" not in str(words), "everything since comes as one, and a letter's words stay in the game", words)
    event("player3 attacked you.")
    a = rounds(noon + 9000)
    event("player3 attacked you again.")
    check(a == 1 and rounds(noon + 18000) == 0 and len(Fake.got) == 3, "three a day, and no more", (a, len(Fake.got)))
    night = noon + 11 * 3600
    away(night)
    event("player3 attacked you.")
    check(rounds(night) == 0 and num("SELECT look_at FROM v4_push WHERE userid = 2") == noon + 20 * 3600 and rounds(noon + 20 * 3600 - 60) == 0, "nothing in the quiet hours")
    check(rounds(noon + 20 * 3600) == 1, "in the morning, it is told")
    q = php("foreach ([[22, 8, 'America/New_York', '2026-07-01 03:00'], [22, 8, 'America/New_York', '2026-07-01 13:00'], [1, 5, 'UTC', '2026-01-01 04:00'], [0, 0, 'UTC', '2026-01-01 04:00'], [22, 8, 'Europe/London', '2026-03-29 00:30']] as [$f, $t, $z, $at]) { $u = push_quiet_until($f, $t, $z, strtotime($at . ' UTC')); echo $u ? gmdate('H:i', $u) : '-', ' '; }")
    check(q == "12:00 - 05:00 - 07:00", "quiet hours go by the player's own clock, the night it changes too", q)
    away(noon, ", kinds = 'mail'")
    event("player3 attacked you.")
    check(rounds(noon) == 0 and not Fake.got, "a kind they did not choose is not told")
    away(noon)
    event("player3 attacked you.")
    sql(f"UPDATE users SET laston = {noon - 60} WHERE userid = 2")
    check(rounds(noon) == 0, "nobody is told while they are playing")
    sql(f"UPDATE users SET laston = {noon - 20 * 86400} WHERE userid = 2")
    check(rounds(noon) == 0, "nor after two weeks away")
    away(noon)
    sql("UPDATE users SET hospital = 30 WHERE userid = 2")
    check(rounds(noon) == 0 and num("SELECT clock_at FROM v4_push WHERE userid = 2") == noon + 1800, "what they are waiting for is noted when they leave")
    sql("UPDATE users SET hospital = 0 WHERE userid = 2")
    check(rounds(noon + 1800) == 1 and json.loads(opened()["plain"])["t"] == "You are out of hospital.", "and told when its time comes")
    away(noon)
    event("player3 attacked you.")
    Fake.answer = 410
    rounds(noon)
    Fake.answer = 201
    check(len(Fake.got) == 1 and num("SELECT COUNT(*) FROM v4_push_devices") == 0, "a phone that is gone is forgotten")
    code = re.search(r"'code' => '([^']*)'", open(os.path.join(ROOT, "config.php"), encoding="latin-1").read())[1]
    check(raw(f"{server.base}/push_run.php")[0] == 403 and raw(f"{server.base}/push_run.php?code[]=1")[0] == 403 and raw(f"{server.base}/push_run.php?code={code}")[2].strip() == b"0 told", "the crontab's door wants its code")


def goto(server, s):
    find = lambda q, who=s: json.loads(who.get("/goto.php?q=" + q)[2])
    check(Session(server.base).get("/goto.php?q=play")[0] == 401, "a stranger finds nobody")
    r = find("playe")
    check(len(r["players"]) == 2 and all(p["id"] != 2 for p in r["players"]), "Go to finds players, not yourself", r)
    thing = one("SELECT itmname FROM items WHERE itmname REGEXP '^[A-Za-z]{4,}$' ORDER BY itmid LIMIT 1")
    r = find(thing.lower()[:4])
    check(any(i["name"] == thing for i in r["items"]), "and things", (thing, r))
    check(find("%25%25") == {"players": [], "items": []} and find("a") == {"players": [], "items": []} and find("'%20OR%201=1") == {"players": [], "items": []} and s.get("/goto.php?q[]=1")[0] == 200, "and nothing for tricks")


def mine(s):
    page = s.get("/app.php")[2]
    bar = lambda p: re.findall(r"<a href='([^']+)'", re.search(r'<nav class="tabbar".*?</nav>', p, re.S)[0])
    check(bar(page) == ["index.php", "explore.php", "criminal.php", "gym.php"], "the bar as it is at first")
    tabs = [("tab[]", t) for t in ("mailbox.php", "bank.php", "bank.php", "../config.php", "explore.php", "staff.php")]
    s.get("/app.php", [("do", "bar"), ("verf", "wrong")] + tabs)
    check(bar(s.get("/app.php")[2])[0] == "index.php", "no token, no change")
    page = s.get("/app.php")[2]
    code, h, _ = s.get("/app.php", [("do", "bar"), ("verf", verf(page, "value='bar'"))] + tabs)
    page = s.get("/app.php")[2]
    check(code == 303 and bar(page) == ["mailbox.php", "bank.php", "explore.php", "index.php"], "the bar as the player wants it, and only pages that may be on it", bar(page))
    s.get("/app.php", {"do": "look", "verf": verf(page, "value='look'"), "size": "t2", "calm": "1"})
    page = s.get("/app.php")[2]
    check('class="t2 calm"' in page, "larger text and calm, with no script")
    s.get("/app.php", [("do", "tell"), ("verf", verf(page, "value='tell'")), ("kind[]", "mail"), ("kind[]", "nonsense"), ("per_day", "99"), ("quiet", "1"), ("from", "99"), ("to", "7"), ("zone", "Not/AZone")])
    check(sql("SELECT kinds, per_day, quiet_from, quiet_to, zone FROM v4_push WHERE userid = 2")[0] == ["mail", "3", "23", "7", "UTC"], "choices are kept, nonsense is not", sql("SELECT kinds, per_day, quiet_from, quiet_to, zone FROM v4_push WHERE userid = 2"))
    page = s.get("/app.php")[2]
    s.get("/app.php", {"do": "look", "verf": verf(page, "value='look'"), "size": "<script>"})
    check('<html lang="en" class="">' in s.get("/app.php")[2], "and back to how it was")
    m = json.load(open(os.path.join(ROOT, "manifest.webmanifest")))
    check(all(os.path.isfile(os.path.join(ROOT, i["src"])) for i in m["icons"]) and all(os.path.isfile(os.path.join(ROOT, x["url"])) for x in m["shortcuts"]), "the installed game's icons and shortcuts are there")
    kept = re.search(r"const KEPT = \[(.*?)\]", open(os.path.join(ROOT, "sw.js")).read(), re.S)[1]
    check(all(os.path.isfile(os.path.join(ROOT, f)) for f in re.findall(r"'([^']+)'", kept)) and ".php" not in kept, "the helper keeps files that exist, and no page")


def main():
    fake = http.server.ThreadingHTTPServer(("127.0.0.1", 0), Fake)
    threading.Thread(target=fake.serve_forever, daemon=True).start()
    with Server(int(os.environ.get("MCC_TEST_PORT", 8856))) as server:
        s, other = Session(server.base), Session(server.base)
        check(s.login("player1", "playerpass1")[0] and other.login("player2", "playerpass2")[0], "log in")
        owner = Session(server.base)
        owner.login("admin", "adminpass1")
        check("<footer hidden " in s.get("/gym.php")[2] and "<footer class" in owner.get("/gym.php")[2], "the line about queries is for the owner; a player is not shown it")
        s.get("/index.php")
        other.get("/index.php")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_push_due'")       # no rounds but the ones asked for here
        files(server, s)
        early(s)
        live(server, s, other)
        phone(server, s, other, f"http://127.0.0.1:{fake.server_address[1]}/")
        goto(server, s)
        mine(s)
    fake.shutdown()
    print(f"\n{failed} failed" if failed else "\nall passed")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
