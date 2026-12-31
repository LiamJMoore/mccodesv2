#!/usr/bin/env python3
"""A way out with the loan shark, the truth after a long absence, a press of a button whose answer is lost, and the bars.

    python3 tests/v4/up_mercy.py        (needs a fresh game from tools/dev/setup.php)
"""
import json
import os
import re
import subprocess
import sys
import threading
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
NOW = int(sql("SELECT UNIX_TIMESTAMP()")[0][0])
DAY = 86400


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def num(q):
    r = sql(q)
    return int(float((r[0][0] if r and r[0][0] != "NULL" else 0) or 0))


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def php(code):
    """run a few lines inside the game and return what they print, read as JSON"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush(); $t = %d;\n" % (ROOT, NOW)
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    try:
        return json.loads(r.stdout)
    except ValueError:
        return r.stdout + r.stderr


def loan(principal=10000, age=9, due=-2, **more):
    """player1 owes: borrowed so many days ago, due in so many"""
    sql("DELETE FROM v3_loans WHERE userid = 2")
    cols = {"userid": 2, "principal": principal, "repaid": 0, "taken": NOW - age * DAY, "due": NOW + due * DAY, "chased": 0, **more}
    sql("INSERT INTO v3_loans (`%s`) VALUES (%s)" % ("`, `".join(cols), ", ".join(repr(v) for v in cols.values())))


def have(money=0, bank=0):
    sql(f"UPDATE users SET money = {money}, bankmoney = {bank}, hospital = 0, hp = maxhp, jail = 0, laston = {NOW}, level = 10 WHERE userid = 2")


def row():
    r = sql("SELECT principal, repaid, extra, `off`, week, share, since, favour, fav_done FROM v3_loans WHERE userid = 2")
    return r[0] if r else None


def money():
    return num("SELECT money FROM users WHERE userid = 2")


def verf(page, form="loan_talk", do=None):
    """a form's token: of the form with this in its field `do`"""
    for f in re.findall(r"<form\b.*?</form>", page, re.S):
        if do is None or f"name='do' value='{do}'" in f:
            return re.search(r"name='verf' value='([^']+)'", f).group(1)
    return ""


def shark(s, do, **more):
    page = s.get("/loanshark.php")[2]
    return s.get("/loanshark.php", {"do": do, "verf": verf(page, do=do), **more})[2]


# ---- the sums

def the_books():
    print("The loan shark: his books")
    sql("DELETE FROM v3_perks WHERE userid = 2; DELETE FROM usermerits WHERE userid = 2") if num("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usermerits'") else None
    have()
    loan(age=0, due=7)
    owed = php("echo json_encode(array_map(fn ($d) => loan_of(2, $t + $d * 86400)['owed'], [0, 6, 13, 18, 19, 20, 60, 400]));")
    check(owed == [10500, 13500, 17000, 19500, 20000, 20000, 20000, 20000], "interest is added for twenty days and then stops, at twice what was borrowed", owed)
    r = php("echo json_encode([loan_week(2, $t), loan_share(2, $t), loan_favour_take(2, 'crimes', $t), loan_talks(loan_of(2, $t + 5 * 86400), $t + 5 * 86400), loan_talks(loan_of(2, $t + 4 * 86400), $t + 4 * 86400)]);")
    check(isinstance(r, list) and all(r[:3]) and r[3] is True and r[4] is False and row()[2] == "0", "he only talks from two days before it is due", r)

    loan()
    r = php("$a = loan_of(2, $t); $w = loan_week(2, $t); $b = loan_of(2, $t); echo json_encode([$a['owed'], $w, $b['owed'], $b['due'] - $t, $b['overdue'], loan_week(2, $t + 6 * 86400)]);")
    sql(f"UPDATE v3_loans SET due = {NOW} + 60 WHERE userid = 2")
    check(r[:5] == [15000, None, 16000, 7 * DAY, False] and "does not give two" in str(r[5]), "one more week costs a tenth of the loan, and there is only one", r)
    r = php("echo json_encode([loan_share(2, $t), loan_of(2, $t)['owed'], loan_of(2, $t + 300 * 86400)['owed'], loan_share(2, $t), loan_week(2, $t)]);")
    check(r[0] is None and r[1] == 18000 and r[2] == 18000 and r[3] and r[4], "a share costs a fifth, and what is owed never grows again", r)

    # whatever is done, he gets more than paying on the day it is due would have cost
    worst = php("""$out = [];
        foreach ([500, 10000, 500000] as $p) { foreach ([5, 7, 12, 19, 40] as $age) { foreach (['', 'week', 'share', 'both'] as $deal) {
            $db->exec('DELETE FROM v3_loans WHERE userid = 2');
            $db->exec('INSERT INTO v3_loans (userid, principal, repaid, taken, due, chased) VALUES (2, ?, 0, ?, ?, 0)', [$p, $t - $age * 86400, $t - $age * 86400 + 7 * 86400]);
            if ($deal === 'week' || $deal === 'both') { loan_week(2, $t); }
            if ($deal === 'share' || $deal === 'both') { loan_share(2, $t); }
            for ($i = 0; $i < 9; $i++) { $l = loan_of(2, $t); $db->exec('UPDATE v3_loans SET `off` = `off` + ?, fav_done = fav_done + 1 WHERE userid = 2', [$i < MCC_LOAN_FAVOURS ? loan_favour_worth($l) : 0]); }
            $l = loan_of(2, $t);
            $out[] = $l['owed'] / $p;
            $half[] = 2 * $l['off'] <= $l['interest'] + $l['extra'];
        } } } echo json_encode([min($out), max($out), !in_array(false, $half, true)]);""")
    check(isinstance(worst, list) and worst[0] >= 1.1 and worst[1] <= 2.4 and worst[2] is True, "with every favour and every arrangement, more comes back than went out, and favours never take off more than half of what he added", worst)


def favours():
    print("The loan shark: favours")
    have(); loan()
    sql("DELETE FROM v3_progress WHERE userid = 2")
    r = php("""$what = loan_favours(2, loan_of(2, $t))[0]; $n = MCC_LOAN_ASKS[$what][0]; $other = array_values(array_diff(array_keys(MCC_LOAN_ASKS), loan_favours(2, loan_of(2, $t))))[0];
        progress_add(2, $what, 500);
        $out = [loan_favour_take(2, $other, $t), loan_favour_take(2, $what, $t), loan_favour_take(2, $what, $t), loan_favour_done(2, $off, $t)];
        progress_add(2, $what, $n - 1); $out[] = loan_favour_done(2, $off, $t);
        progress_add(2, $what, 1); $before = loan_of(2, $t)['owed']; $out[] = loan_favour_done(2, $off, $t); $out[] = $off; $out[] = $before - loan_of(2, $t)['owed'];
        $out[] = loan_favour_done(2, $off, $t); $out[] = loan_favour_take(2, $what, $t + 3600); $out[] = (int)$db->value('SELECT chased FROM v3_loans WHERE userid = 2') === $t;
        $out[] = array_sum(array_map(fn ($k) => count(MCC_LOAN_ASKS[$k]) === 3 ? 0 : 1, array_keys(MCC_LOAN_ASKS)));
        echo json_encode($out);""")
    check(isinstance(r, list) and "not what he asked" in r[0] and r[1] is None and "One thing at a time" in r[2] and "not done" in r[3] and "not done" in r[4], "only what he asked for, one at a time, and what was done before does not count", r)
    check(isinstance(r, list) and r[5] is None and r[6] == 500 and r[7] == 500 and r[8] and "One a day" in r[9] and r[10], "a favour done takes a twentieth of the loan off, once, and keeps his men away for a day", r)
    counted = php("echo json_encode(array_values(array_filter(array_keys(MCC_LOAN_ASKS), fn ($k) => !is_file(ROOT_DIR . '/x') && trim((string)shell_exec('grep -rlE ' . escapeshellarg(\"progress_add\\\\([^;]*'\" . $k . \"'\") . ' --include=*.php . | head -1')) === '')));".replace("!is_file(ROOT_DIR . '/x') && ", ""))
    check(counted == [], "everything he asks for is something the game counts", counted)


def collectors():
    print("The loan shark: who calls, and when")
    have(400, 300); loan()
    r = php("echo json_encode(loan_collect(2, $t));")
    check(r == {"took": 700, "cleared": False} and num("SELECT hospital FROM users WHERE userid = 2") > 0, "with nothing agreed his men still take what they find", r)
    ev = sql("SELECT evTEXT FROM events WHERE evUSER = 2 ORDER BY evID DESC LIMIT 1")[0][0]
    check("loanshark.php#talk" in ev, "and the player is told that he can be talked to", ev)

    have(400, 300); loan(chased=0)
    sql(f"UPDATE users SET laston = {NOW} - 30 * {DAY} WHERE userid = 2")
    r = php("echo json_encode([loan_collect(2, $t), loan_collect(2, $t + 3600), loan_of(2, $t)['owed']]);")
    check(r == [None, None, 15000] and money() == 400 and num("SELECT hospital FROM users WHERE userid = 2") == 0, "somebody back from a month away gets a day to talk before anybody calls", r)

    have(5000, 0); loan()
    php("loan_share(2, $t); echo 1;")
    r = php("echo json_encode([loan_collect(2, $t + 3600), loan_collect(2, $t + 86401), loan_collect(2, $t + 86500), (int)$db->value('SELECT hospital FROM users WHERE userid = 2')]);")
    check(r == [None, {"took": 300, "cleared": False}, None, 0] and money() == 4700, "with a share agreed a boy has three in a hundred, once a day, and hurts nobody", r)
    sql("UPDATE v3_loans SET since = 250 WHERE userid = 2")
    r = php("echo json_encode(loan_collect(2, $t + 3 * 86400));")
    check(r and r["took"] == 50, "less what he has had since he last called, and nothing for the days in between", r)
    have(0, 0)
    r = php("echo json_encode([loan_collect(2, $t + 5 * 86400), (int)$db->value('SELECT hospital FROM users WHERE userid = 2')]);")
    check(r == [{"took": 0, "cleared": False}, 0], "and from an empty pocket he takes nothing", r)

    have(9000, 0); loan(repaid=26000, age=40, due=-33)
    r = php("echo json_encode(loan_collect(2, $t));")
    check(r == {"took": 0, "cleared": True} and money() == 9000 and row() is None, "an old loan that has been paid twice over is closed, and nobody takes anything", r)


def the_share(srv, s):
    print("The loan shark: a share of what is made")
    have(1000); loan()
    php("loan_share(2, $t); echo 1;")
    made = "ledger_as('criminal.php', fn () => wallet_give(2, 'money', 1000)); ledger_as('bank.php', fn () => wallet_give(2, 'money', 5000));"
    r = php(made + "echo json_encode([loan_share_take(2), loan_share_take(2)]);")
    check(r == [250, 0] and money() == 6750 and row()[1] == "250" and row()[6] == "250", "a quarter of what was made at work, once, and nothing of money that only moved", (r, money(), row()))
    php(made + "echo 1;")
    out = together([lambda: php("echo json_encode(loan_share_take(2));")] * 4)
    check(sorted(out) == [0, 0, 0, 250], "four at the same moment take it once", out)
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    r = php("ledger_as('criminal.php', fn () => wallet_give(2, 'money', 1000)); $db->exec('UPDATE users SET money = 90 WHERE userid = 2'); echo json_encode(loan_share_take(2));")
    check(r == 90 and money() == 0, "never more than there is", r)
    sql("UPDATE v3_loans SET repaid = 16900 WHERE userid = 2")
    r = php("ledger_as('criminal.php', fn () => wallet_give(2, 'money', 100000)); echo json_encode(loan_share_take(2));")
    check(r == 100 and row() is None and money() == 99900, "and the last of it closes the book", (r, row(), money()))

    # through a page: a real crime, whatever comes of it
    have(0); loan(principal=50000)
    php("loan_share(2, $t); echo 1;")
    sql("UPDATE users SET brave = 500, maxbrave = 500 WHERE userid = 2")
    seen, got = num("SELECT COALESCE(MAX(id), 0) FROM v3_ledger"), 0
    for _ in range(12):
        sql("UPDATE users SET jail = 0, hospital = 0 WHERE userid = 2")
        page = s.get("/criminal.php")[2]
        f = next((f for f in re.findall(r"<form\b.*?</form>", page, re.S) if "name='verf'" in f and "data-play" in f), "")
        fields = dict(re.findall(r"<(?:input|button)[^>]*name='([^']+)'[^>]*value='([^']*)'", f))
        s.get("/" + (re.search(r"action='([^']+)'", f).group(1).replace("&amp;", "&") if f else "criminal.php"), fields)
        got = num(f"SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = 2 AND id > {seen} AND delta > 0 AND page = 'criminal.php' AND wallet = 'money'")
        if got:
            break
    paid = num(f"SELECT COALESCE(SUM(-delta), 0) FROM v3_ledger WHERE userid = 2 AND id > {seen} AND delta < 0 AND page = 'loan'")
    check(got > 0 and paid == got // 4 and num("SELECT repaid FROM v3_loans WHERE userid = 2") == paid, "a crime that pays, on the page, pays him his quarter", (got, paid))


def at_once(srv, s):
    print("The loan shark: the page, and everything at once")
    have(20000); loan(chased=NOW)
    logins = [s] + [Session(srv.base) for _ in range(3)]
    [x.login("player1", "playerpass1") for x in logins[1:]]
    page = s.get("/loanshark.php")[2]
    check(page.count("name='do' value='week'") == 1 and "Shake on it" in page and page.count("value='favour'") == 2 and "id='talk'" in page, "late, the page offers a week, a share and two favours")
    tokens = [verf(x.get("/loanshark.php")[2], do="week") for x in logins]
    out = together([lambda x=x, t=t: x.get("/loanshark.php", {"do": "week", "verf": t})[2] for x, t in zip(logins, tokens)])
    check(sum("One more week" in o for o in out) == 1 and row()[2] == "1000", "four logins ask for the week at once: it is given, and charged, once", row())
    sql(f"UPDATE v3_loans SET due = {NOW} - 60, chased = {NOW} WHERE userid = 2")
    tokens = [verf(x.get("/loanshark.php")[2], do="share") for x in logins]
    out = together([lambda x=x, t=t: x.get("/loanshark.php", {"do": "share", "verf": t})[2] for x, t in zip(logins, tokens)])
    check(sum("You shake on it" in o for o in out) == 1 and row()[2] == "3000", "and so is the share", row())
    page = s.get("/loanshark.php")[2]
    check("It does not grow any more" in page and "value='week'" not in page and "value='share'" not in page, "after that the page shows how far along it is")
    what = php("echo json_encode(loan_favours(2, loan_of(2))[0]);")
    shark(s, "favour", what=what)
    need = num("SELECT fav_base FROM v3_loans WHERE userid = 2")
    php(f"progress_add(2, '{what}', 1000); echo 1;")
    owed = php("echo json_encode(loan_of(2)['owed']);")
    tokens = [verf(x.get("/loanshark.php")[2], do="done") for x in logins]
    out = together([lambda x=x, t=t: x.get("/loanshark.php", {"do": "done", "verf": t})[2] for x, t in zip(logins, tokens)])
    check(sum("He had heard already" in o for o in out) == 1 and row()[3] == "500" and php("echo json_encode(loan_of(2)['owed']);") == owed - 500, "a favour told four times at once comes off once", (row(), need, owed))
    had, owed = money(), owed - 500
    tokens = [verf(x.get("/loanshark.php")[2], do="repay") for x in logins]
    out = together([lambda x=x, t=t: x.get("/loanshark.php", {"do": "repay", "amount": 99999999, "verf": t})[2] for x, t in zip(logins, tokens)])
    check(money() == had - owed and row() is None, "and clearing it four times at once pays it once", (had, owed, money()))
    page = s.get("/loanshark.php")[2]
    out = s.get("/loanshark.php", {"do": "share", "verf": verf(page, do="borrow")})[2]
    check("had expired" in out or "owe him nothing" in out, "nobody without a loan can shake on anything", re.findall(r"<section class='outcome.*?</section>", out, re.S))
    have(0); loan(principal=10000, repaid=26000, age=40, due=-3, chased=NOW)
    check("You owe him nothing" in s.get("/loanshark.php")[2] and row() is None, "an old loan already paid twice over is closed when it is looked at")
    have(5000); loan(principal=10000, age=30, due=-23, chased=NOW)
    w = php("$u = $db->row('SELECT * FROM users WHERE userid = 2'); echo json_encode(-(worth_of($u, $t)['parts']['loan'] ?? 0));")
    check(w == 20000, "the books give the same sum as he does", w)


# ---- a press whose answer is lost

def ask(s, path, data, n, how=None):
    req = urllib.request.Request(s.base + path, data=urllib.parse.urlencode(data).encode(), headers={"X-MCC-Press": n} if n else {})
    try:
        with s.open(req, timeout=30) as r:
            return r.status, r.read().decode("latin-1")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("latin-1")


def presses(srv, s):
    print("A press of a button, and what became of it")
    sql("DELETE FROM v4_presses")
    have(10000); loan(principal=50000, age=1, due=5)
    page = s.get("/loanshark.php")[2]
    form = {"do": "repay", "amount": 100, "verf": verf(page, do="repay")}
    n = "a" * 24
    first = ask(s, "/loanshark.php", form, n)[1]
    r = json.loads(ask(s, "/sent.php", {"n": n}, None)[1])
    card = re.search(r"<section class='outcome .*?</section>", first, re.S)
    check(money() == 9900 and r["is"] == "done" and "$100" in r["card"] and card and card.group(0) == r["card"], "the answer to a press is kept, and is the card the page showed", r)
    again = ask(s, "/loanshark.php", {**form, "verf": verf(s.get("/loanshark.php")[2], do="repay")}, n)[1]
    check(money() == 9900 and r["card"] in again, "the same press again does nothing, even with a fresh code, and is shown that card", money())

    # the same number at the same moment, from logins that do not wait for each other
    logins = [Session(srv.base) for _ in range(4)]
    [x.login("player1", "playerpass1") for x in logins]
    codes = [verf(x.get("/loanshark.php")[2], do="repay") for x in logins]
    together([lambda x=x, c=c: ask(x, "/loanshark.php", {**form, "verf": c}, "b" * 24) for x, c in zip(logins, codes)])
    check(money() == 9800, "one press that arrives four times at once counts once", money())

    # asked before it arrives: then it never will
    code = verf(s.get("/loanshark.php")[2], do="repay")
    r = json.loads(ask(s, "/sent.php", {"n": "c" * 24}, None)[1])
    late = ask(s, "/loanshark.php", {**form, "verf": code}, "c" * 24)[1]
    check(r == {"is": "never"} and money() == 9800 and "Nothing was done" in late, "a press the player was told never arrived is refused when it does", money())
    for i in range(6):
        k = f"race{i}" + "d" * 20
        code, had = verf(s.get("/loanshark.php")[2], do="repay"), money()
        out = together([lambda: ("page", ask(s, "/loanshark.php", {**form, "verf": code}, k)[1]), lambda: ("said", json.loads(ask(logins[0], "/sent.php", {"n": k}, None)[1])["is"])])
        said = dict(out)["said"]
        if said == "working":
            said = json.loads(ask(s, "/sent.php", {"n": k}, None)[1])["is"]
        if (said, had - money()) not in (("done", 100), ("never", 0)):
            check(False, "asking while it arrives", (said, had - money()))
            break
    else:
        check(True, "asked while it is arriving, what is said is what happened, six times of six")

    # two players do not see each other's, and nobody signed out sees any
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    check(json.loads(ask(other, "/sent.php", {"n": n}, None)[1]) == {"is": "never"}, "a number means nothing to anybody else")
    check(ask(Session(srv.base), "/sent.php", {"n": n}, None)[0] == 401 and ask(s, "/sent.php", {"n": "<b>"}, None)[0] == 400 and s.get("/sent.php")[0] == 400, "nor to somebody signed out, and only a number will do")
    r = php("""$db->exec("INSERT INTO v4_presses (userid, n, state, at, card) VALUES (2, 'eeeeeeeeeeeeeeeeeeee', 0, ?, ''), (2, 'ffffffffffffffffffff', 0, ?, ''), (2, 'gggggggggggggggggggg', 2, ?, '')", [$t, $t - 100, $t]);
        echo json_encode(array_map(fn ($c) => press_ask(2, str_repeat($c, 20), $t)['is'], ['e', 'f', 'g']));""")
    check(r == ["working", "unsure", "unsure"], "one still being dealt with, one that has hung and one that broke are told apart", r)

    # the one-use codes, with no script and no number
    page = s.get("/loanshark.php")[2]
    f = {**form, "verf": verf(page, do="repay")}
    had = money()
    s.get("/loanshark.php", f)
    twice = s.get("/loanshark.php", f)[2]
    check(money() == had - 100 and "You had pressed that already" in twice, "without the script, the second press of a used button is told that the first one counted", money())
    check("had expired" in s.get("/loanshark.php", {**form, "verf": "0" * 32})[2] and money() == had - 100, "and a code nobody gave out is still an expired page")


# ---- back after a long time

def back(srv, s):
    print("The truth after a long time away")
    sql("DELETE FROM v3_loans; DELETE FROM v4_away WHERE userid = 2; DELETE FROM v4_guard_men WHERE userid = 2; DELETE FROM v4_block_news WHERE userid = 2; DELETE FROM v3_ledger WHERE userid = 2; DELETE FROM v3_pets WHERE userid = 2; DELETE FROM v4_mortgages WHERE userid = 2")
    have(777, 0)
    away = f"REPLACE INTO v4_away (userid, left_at, back_at, closed) VALUES (2, {NOW} - 30 * {DAY}, {NOW} - 60, 0)"
    sql(away)
    page = s.get("/back.php")[2]
    check("Nothing. No money went" in page and "Nothing is waiting on you" in page and "See to this first" not in page, "somebody who lost nothing is told so")
    loan(age=29, due=-22, chased=NOW)
    man = "seed = 1, trade = 'door', temper = 'calm', flaw = 'late', against = 'x', grade = 1, top = 2, wage = 100, hired = 1, paid_until = 1, settled = 1"
    sql(f"INSERT INTO v4_guard_men SET userid = 2, name = 'Otto Vane', born = 1, gone = {NOW} - 20 * {DAY}, why = 'money', {man}")
    sql(f"INSERT INTO v4_guard_men SET userid = 2, name = 'Old Bill', born = 2, gone = {NOW} - 50 * {DAY}, why = 'money', {man}")
    sql(f"INSERT INTO v4_block_news (userid, block, at, tone, text) VALUES (2, 3, {NOW} - 9 * {DAY}, 'bad', 'Nobody has seen you on Salt Row for two weeks, so the mob moved back in. Your share of the till was sent on.')")
    sql(f"INSERT INTO v3_ledger (userid, wallet, delta, at, page, note) VALUES (2, 'money', -5200, {NOW} - 3 * {DAY}, 'attack.php', ''), (2, 'money', -44, {NOW} - 40 * {DAY}, 'attack.php', ''), (2, 'money', -55, {NOW}, 'attack.php', '')")
    sql(f"INSERT INTO v4_mortgages (userid, deed, borrowed, owed, since, due, missed, state, at) VALUES (2, 0, 100000, 0, {NOW} - 5 * {DAY}, 0, 3, 'taken', 1), (2, 0, 100000, 90000, {NOW} - {DAY}, {NOW} + 2 * {DAY}, 2, 'on', 1)")
    page = s.get("/back.php")[2]
    first = page.split("What it cost you")[0]
    check("The loan shark: $20,000" in first and "loanshark.php#talk" in first and "The bank sells the house unless" in first, "what needs them comes first, with the sum", first[-1500:])
    check("Otto Vane" in page and "Old Bill" not in page and "A block" in page and "sold by the bank" in page, "who left, which block and which house went, since they left and not before")
    check("$5,200" in page and "$5,244" not in page and "$5,255" not in page, "and the money that went while they were out, and only that")
    check(page.count("loan shark: $") == 1 and "Your loan is overdue" not in page, "the same thing is not asked for twice")
    check(re.search(r"On you</a><b>\$777<", page) is not None, "what is still theirs is on it, as it is now")
    q = re.search(r"class=\"foot\">(\d+) queries", page) or re.search(r"foot\">(\d+) quer", page)
    check(q is None or int(q.group(1)) <= 40, "in a reasonable number of queries", q and q.group(1))
    home = php("echo json_encode(kin_home($db->row('SELECT * FROM users WHERE userid = 2')));")
    check("where you left it" not in home and "Good to see you" in home, "the home page no longer promises that all is as it was")
    for f in ("back.php", "loggedin.php", "engine/mods/Kin.php"):
        check("where you left" not in open(os.path.join(ROOT, f), encoding="latin-1").read(), f"nor does {f}")

    # new doors
    sql("DELETE FROM v4_doors")
    ir = "$ir = $db->row('SELECT * FROM users WHERE userid = 2'); "
    php("const CRON_OVERRIDE = true; require_once 'crons/CronHandler.php'; CronOneDay::getInstance($db)->doorsDay(); echo 1;")
    n = num("SELECT COUNT(*) FROM v4_doors")
    check(n > 40 and num("SELECT MAX(seen) FROM v4_doors") == 0 and "New since you left" not in s.get("/back.php")[2], "the first look calls nothing new", n)
    sql("DELETE FROM v4_doors WHERE page = 'pet.php'")
    together([lambda: php(ir + "doors_look($ir); echo 1;")] * 3)
    page = s.get("/back.php")[2]
    check(num("SELECT COUNT(*) FROM v4_doors") == n and num("SELECT COUNT(*) FROM v4_doors WHERE seen > 0") == 1 and "New since you left" in page and "pet.php" in page.split("New since you left")[1], "a page that was not there before is, to those who were away when it came")
    sql(f"UPDATE v4_doors SET seen = {NOW} - 60 * {DAY} WHERE seen > 0")
    check("New since you left" not in s.get("/back.php")[2], "and not to those who had seen it")


def bars(s):
    print("The bars")
    sql(f"UPDATE users SET energy = 0, maxenergy = 100, donatordays = 0, brave = 20, maxbrave = 40, will = 60, maxwill = 100, laston = {NOW} WHERE userid = 2")
    page = s.get("/bars.php?b=brave")[2]
    check(re.search(r"<ul class='dials'><li id='brave'", page) is not None and all(f"<li id='{b}'" in page for b in ("energy", "will", "exp", "hp")), "the one that was pressed comes first, and all five are there")
    plain = re.sub(r"<time[^>]*>|</time>", "", page)
    check("20 <small>of 40" in page and "about 65 minutes" in page and "Full in about 20:00" in plain and "Full in about 1:05:00" in plain, "with what there is and when it is full, by the rules of the clock", re.findall(r"Full in about [^<]*", plain))
    sql("UPDATE users SET donatordays = 5 WHERE userid = 2")
    check("about 30 minutes, as you are a member" in s.get("/bars.php")[2], "and a member's fills at a member's pace")
    sql("UPDATE users SET donatordays = 0 WHERE userid = 2")
    check(s.get("/bars.php?b=%3Cb%3E")[0] == 200, "a bar that does not exist is the first one")
    me = int(re.search(r"viewuser\.php\?u=(\d+)\" aria-label=\"Your profile", page).group(1))
    sql(f"DELETE FROM v3_perk_uses WHERE userid = {me}")
    sql(f"DELETE FROM v4_tokens WHERE userid = {me}")
    sql(f"UPDATE users SET crystals = 20, energy = 0, brave = 0, will = maxwill WHERE userid = {me}")
    now = lambda: tuple(int(x) for x in sql(f"SELECT crystals, energy = maxenergy, brave = maxbrave FROM users WHERE userid = {me}")[0])
    page = s.get("/bars.php?b=brave")[2]
    check(page.count("Fill for ") == 2 and "data-refill=\"brave\"" in page and "<span class='tag'>Full</span>" in page, "an empty bar can be filled for gold from where it is, and a full one cannot")
    s.get("/bars.php?b=brave", {"what": "brave", "verf": "nope"})
    check(now() == (20, 0, 0), "not by a forged form")
    s.form("/bars.php?b=brave", {"what": "brave"}, token_from="/bars.php?b=brave")
    check(now() == (12, 0, 1), "brave costs eight gold", now())
    s.form("/bars.php?b=energy", {"what": "energy"}, token_from="/bars.php")
    check(now() == (0, 1, 1), "and energy twelve", now())
    sql(f"UPDATE users SET brave = 0 WHERE userid = {me}")
    s.form("/bars.php?b=brave", {"what": "brave"}, token_from="/bars.php")
    page = s.get("/bars.php")[2]
    check(now() == (0, 1, 0) and "Get more gold" in page and " disabled>Fill for 8" in page, "with none left nothing is filled", now())
    check(len(re.findall(r'<a href="bars\.php\?b=\w+" class="meter', page)) == 5 and 'aria-label="Your profile"' in page, "each bar on every page leads there, and the portrait says what it is")


sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
with Server(int(os.environ.get("MCC_TEST_PORT", 8094))) as srv:
    s = Session(srv.base)
    ok, said = s.login("player1", "playerpass1")
    check(ok, "player1 can sign in", said)
    s.get("/index.php")
    the_books()
    favours()
    collectors()
    the_share(srv, s)
    at_once(srv, s)
    presses(srv, s)
    back(srv, s)
    bars(s)
    print("A bad line, in a browser")
    have(10000); loan(principal=50000, age=1, due=5)
    r = subprocess.run(["node", "tests/v4/up_mercy_page.js", srv.base], cwd=ROOT, capture_output=True, text=True, timeout=240)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += r.stdout.count("FAIL  ") + (1 if r.returncode != 0 and "FAIL" not in r.stdout else 0)
print("ALL OK" if failed == 0 else f"{failed} FAILED")
sys.exit(1 if failed else 0)
