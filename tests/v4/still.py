#!/usr/bin/env python3
"""The Still and Your Outfit, end to end over HTTP, checked against the database."""
import os
import re
import sys
import threading

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def money(uid=2):
    return int(sql(f"SELECT money FROM users WHERE userid = {uid}")[0][0])


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def said(body):
    m = re.search(r"<section class='outcome.*?</section>", body, re.S)
    return re.sub(r"<[^>]+>", " ", m.group(0)) if m else "(nothing said)"


def act(s, page, **post):
    _, _, body = s.get(page)
    token = re.search(r"name='verf' value='([^']+)'", body)
    code, _, body = s.get(page, dict(post, verf=token.group(1) if token else ""))
    assert code == 200 and "Critical Error" not in body and "<b>Warning" not in body, body[-600:]
    return said(body), body


def at_once(srv, page, n, **post):
    """n logins of player1 send the same action at the same moment; returns what each was told"""
    ready, out = [], []
    for _ in range(n):
        s = Session(srv.base)
        s.login("player1", "playerpass1")
        ready.append((s, re.search(r"name='verf' value='([^']+)'", s.get(page)[2]).group(1)))
    gate = threading.Barrier(n)

    def go(s, token):
        gate.wait()
        out.append(said(s.get(page, dict(post, verf=token))[2]))
    threads = [threading.Thread(target=go, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


NOW = "UNIX_TIMESTAMP()"


def barrel(state="ageing", grade=0, top=3000, laid=f"{NOW}-21600", peak=21600, cask="pine", grain="ash", uid=2):
    sql(f"INSERT INTO v4_barrels (userid, state, grain, cask, proof, laid, peak, top, cost, grade) VALUES ({uid}, '{state}', '{grain}', '{cask}', 'straight', {laid}, {peak}, {top}, 100, {grade})")
    return one("SELECT MAX(id) FROM v4_barrels")


def cellar(**kw):
    sql("UPDATE v4_cellars SET " + ", ".join(f"{k} = {v}" for k, v in kw.items()) + " WHERE userid = 2")


def still(srv, s):
    page = "/still.php"
    sql("UPDATE users SET level = 1, exp = 0, money = 100000, location = 1 WHERE userid IN (2, 3)")
    said_, body = act(s, page, do="open")
    check(one("SELECT COUNT(*) FROM v4_cellars") == "0" and "before level 3" in body, "a cellar cannot be rented under level 3")
    sql("UPDATE users SET level = 10 WHERE userid IN (2, 3)")
    out = at_once(srv, page, 6, do="open")
    check(money() == 97000 and one("SELECT COUNT(*) FROM v4_cellars") == "1", "six logins renting at once: one cellar, one week's rent ($3,000)", (out, money()))

    out, _ = act(s, page, do="lay", grain="ash", cask="oak", proof="straight")
    b = sql("SELECT state, peak, top, cost FROM v4_barrels WHERE userid = 2")[0]
    check("Laid down" in out and b[0] == "ageing" and 61200 <= int(b[1]) <= 86400 and money() == 97000 - int(b[3]), "a barrel is laid down, paid for, and has a peak of its own near 20 hours", (out, b))
    check(one("SELECT heat FROM v4_cellars WHERE userid = 2") == "300", "laying it down drew 3 points of attention")
    before = money()
    for bad in ({"grain": "gold", "cask": "oak", "proof": "straight"}, {"grain": "ash", "cask": "", "proof": "over"}, {"grain": "ash", "cask": "oak", "proof": "' OR 1"}, {}):
        act(s, page, do="lay", **bad)
    check(money() == before and one("SELECT COUNT(*) FROM v4_barrels") == "1", "an unknown grain, cask or proof is refused and costs nothing")
    s.get(page, {"do": "lay", "grain": "ash", "cask": "oak", "proof": "straight"})
    s.get(page, {"do": "lay", "grain": "ash", "cask": "oak", "proof": "straight", "verf": "0" * 32})
    check(money() == before and one("SELECT COUNT(*) FROM v4_barrels") == "1", "without the form's token nothing happens")
    out = at_once(srv, page, 6, do="lay", grain="corn", cask="pine", proof="cut")
    check(one("SELECT COUNT(*) FROM v4_barrels WHERE userid = 2") == "3", "six logins laying down at once fill the two places left, no more", out)
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    sql("DELETE FROM v4_barrels")
    out, _ = act(s, page, do="lay", grain="ash", cask="oak", proof="straight")
    check("do not have it" in out and one("SELECT COUNT(*) FROM v4_barrels") == "0", "a barrel that cannot be paid for is not laid down", out)

    # bottling and the curve
    best, late, theirs = barrel(), barrel(laid=f"{NOW}-54000"), barrel(uid=3)
    _, _, body = s.get(page)
    check("At its best, 100%" in body and "Going off" in body, "the page tells a barrel at its best from one going off")
    out, _ = act(s, page, do="bottle", id=theirs)
    check("not in your cellar" in out and one(f"SELECT state FROM v4_barrels WHERE id = {theirs}") == "ageing", "somebody else's barrel cannot be bottled", out)
    out = at_once(srv, page, 5, do="bottle", id=best)
    check(sum("Caught at its best" in x for x in out) == 1 and sql(f"SELECT state, grade FROM v4_barrels WHERE id = {best}")[0] == ["bottled", "100"], "five logins bottling one barrel at its peak: once, at 100%", out)
    act(s, page, do="bottle", id=late)
    check(one(f"SELECT grade FROM v4_barrels WHERE id = {late}") == "15", "a pine barrel left for two and a half times its peak has fallen to the bottom")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    far = barrel()
    out, _ = act(s, page, do="bottle", id=far)
    check("and you are not" in out and one(f"SELECT state FROM v4_barrels WHERE id = {far}") == "ageing", "nothing is bottled from another city", out)

    # selling
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    _, _, body = s.get(page)
    offer = int(re.search(r"Sell for \$([\d,]+)", body).group(1).replace(",", ""))
    out, _ = act(s, page, do="sell", id=theirs)
    check(money() == 0 and "not carrying" in out, "a load that is not yours cannot be sold", out)
    out = at_once(srv, page, 8, do="sell", id=best)
    check(sum("over what you put in" in x for x in out) == 1 and money() == offer, "eight logins selling one load: paid once, the price on the button", (out, money(), offer))
    check(one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'barrels'") == "1", "one barrel is counted")
    check(one("SELECT COALESCE(SUM(delta), 0) FROM v3_ledger WHERE userid = 2 AND page = 'still.php' AND delta > 0") == str(offer), "the sale is in the ledger")
    sql("DELETE FROM v4_barrels WHERE userid = 2")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    [barrel(state="bottled", grade=100, top=1000) for _ in range(3)]
    _, _, body = s.get(page)
    total = int(re.search(r"Sell all 3 here for \$([\d,]+)", body).group(1).replace(",", ""))
    out = at_once(srv, page, 5, do="sell", all=1)
    prices = [int(r[0]) for r in sql("SELECT got FROM v4_barrels WHERE userid = 2 ORDER BY got DESC")]
    check(money() == total == sum(prices) and prices[0] > prices[1] > prices[2] > 0, "selling the lot pays what the button said, once, and each load less than the last", (money(), total, prices))

    # rent, the captain, lying low, moving, works
    sql("UPDATE users SET money = 1000000, location = 1 WHERE userid = 2")
    cellar(paid_until=f"{NOW}-10")
    out, _ = act(s, page, do="lay", grain="ash", cask="oak", proof="straight")
    check("changed the lock" in out, "with the rent unpaid, no work", out)
    act(s, page, do="rent")
    left = int(one(f"SELECT CAST(paid_until AS SIGNED) - {NOW} FROM v4_cellars WHERE userid = 2"))
    check(money() == 997000 and 604700 < left <= 604800, "paying the rent opens it for a week from now", (money(), left))
    cellar(heat=9000, heat_at=NOW, checked=NOW)
    _, _, body = s.get(page)
    chance = float(re.search(r"raid at midnight: <b>([\d.]+)%", body).group(1))
    check(20 < chance <= 40, "at 90 attention the chance of a raid tonight is on the page, after what fades by then", chance)
    before = money()
    out = at_once(srv, page, 5, do="bribe")
    check(before - money() == 6000 and 5900 < int(one("SELECT heat FROM v4_cellars WHERE userid = 2")) <= 6000, "five logins paying the captain: one envelope, 30 points off", (before - money(), out))
    cellar(heat=10500, heat_at=NOW)
    out, _ = act(s, page, do="lay", grain="ash", cask="oak", proof="straight")
    check("Too many eyes" in out, "over 100 attention nothing more is laid down", out)
    cellar(heat=5000, heat_at=NOW)
    act(s, page, do="low")
    load = barrel(state="bottled", grade=100)
    out, _ = act(s, page, do="sell", id=load)
    check("hatch is shut" in out and one(f"SELECT state FROM v4_barrels WHERE id = {load}") == "bottled", "nothing is sold while lying low", out)
    cellar(heat_at=f"{NOW}-7200", low_until=f"{NOW}+100")
    check(re.search(r"class='law-n'><b>44</b>", s.get(page)[2]) is not None, "two hours of lying low take 6 points off")
    cellar(low_until=0)
    out, _ = act(s, page, do="move")
    check("in this city" in out, "moving to where it already is is refused", out)
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    aged = barrel(top=1000)
    before = money()
    act(s, page, do="move")
    check(sql("SELECT city, heat <= 1000 FROM v4_cellars WHERE userid = 2")[0] == ["2", "1"] and before - money() == 11000 and one(f"SELECT top FROM v4_barrels WHERE id = {aged}") == "900", "moving costs money and a tenth of each barrel, and shakes off the law")
    before = money()
    out = at_once(srv, page, 5, do="work", work="racks")
    r, paid = int(one("SELECT racks FROM v4_cellars WHERE userid = 2")), before - money()
    check(1 <= r <= 5 and paid == sum([10000, 25000, 70000, 160000, 320000][:r]), "building work sent five times is paid for as many times as it is done", (r, paid))
    cellar(racks=5)
    before = money()
    act(s, page, do="work", work="racks")
    act(s, page, do="work", work="heat")
    check(money() == before and one("SELECT racks FROM v4_cellars WHERE userid = 2") == "5", "nothing is built past the last step, and a made-up work is refused")

    # the law: 1,000 nights' worth of heat cannot be waited for, so the attention is set beyond certain and the visit made several times
    raids = 0
    for i in range(40):
        sql("DELETE FROM v4_barrels WHERE userid = 2")
        [barrel(laid=f"{NOW}-172800", peak=165600, cask="cherry") for _ in range(4)]
        midnight = "UNIX_TIMESTAMP(CURDATE())"
        cellar(heat=20000, heat_at=f"{midnight}-60", checked=f"{midnight}-60", low_until=0, door=0)
        _, _, body = s.get(page)
        gone = int(one("SELECT COUNT(*) FROM v4_barrels WHERE userid = 2 AND state = 'seized'"))
        if gone:
            raids += 1
            if raids == 1:
                check(gone == 2 and "The law has been" in body, "a raid takes half of four barrels and says so", gone)
                check(sql(f"SELECT low_until = {midnight}+86400, heat FROM v4_cellars WHERE userid = 2")[0] == ["1", "4000"], "and seals the hatch for the day after")
                s.get(page)
                check(one("SELECT COUNT(*) FROM v4_barrels WHERE userid = 2 AND state = 'seized'") == "2", "looking again does not bring them back")
    check(6 <= raids <= 33, f"at full attention a raid comes about as often as the page says (48%: {raids} of 40)")
    cellar(heat=3900, heat_at=f"{midnight}-60", checked=f"{midnight}-60", low_until=0)
    check("The law has been" not in s.get(page)[2], "under 40 attention there is no raid")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    check("You are in jail" in s.get(page)[2], "no still from a jail cell")
    sql("UPDATE users SET jail = 0 WHERE userid = 2")


def person(**kw):
    d = dict(userid=2, hired_from=f"'t{os.urandom(4).hex()}'", face=500000001, name="'Test Hand'", trade="'bruiser'", strength="'earner'", flaw="'homebody'", level=1, loyalty=60, hired=1, paid_until=f"{NOW}+80000")
    d.update(kw)
    sql(f"INSERT INTO v4_outfit ({', '.join(d)}) VALUES ({', '.join(map(str, d.values()))})")
    return one("SELECT MAX(id) FROM v4_outfit")


def outfit(srv, s):
    page = "/outfit.php"
    sql("UPDATE users SET level = 1, exp = 0, money = 100000, location = 1 WHERE userid = 2")
    check("before level 2" in s.get(page)[2], "nobody works for a level 1 player")
    act(s, page, do="hire", place=0)
    check(one("SELECT COUNT(*) FROM v4_outfit") == "0", "and cannot be hired by asking anyway")
    sql("UPDATE users SET level = 5 WHERE userid = 2")
    _, _, body = s.get(page)
    names = re.findall(r"<li><img[^>]+><div><b>([^<]+)</b>", body)
    price = int(re.search(r"Hire for \$([\d,]+)", body).group(1).replace(",", ""))
    check(len(names) == 3 and names == re.findall(r"<li><img[^>]+><div><b>([^<]+)</b>", s.get(page)[2]), "three people are looking for work, the same three on every look", names)
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    check(names != re.findall(r"<li><img[^>]+><div><b>([^<]+)</b>", s.get(page)[2]), "and different ones in another city")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    out = at_once(srv, page, 6, do="hire", place=0)
    check(one("SELECT COUNT(*) FROM v4_outfit") == "1" and money() == 100000 - price, "six logins hiring the same person: hired once, paid once", (out, money(), price))
    act(s, page, do="hire", place=77)
    act(s, page, do="hire", place=1)
    out, _ = act(s, page, do="hire", place=2)
    check("cannot keep more than 2" in out and one("SELECT COUNT(*) FROM v4_outfit") == "2", "two is the limit at level 5", out)
    act(s, page, do="leave", m=one("SELECT MIN(id) FROM v4_outfit"))
    out, _ = act(s, page, do="hire", place=0)
    check(one("SELECT COUNT(*) FROM v4_outfit") == "1" and "spoken for" in out, "somebody let go does not come back the same day", out)
    s.get(page, {"do": "leave", "m": one("SELECT MIN(id) FROM v4_outfit")})
    check(one("SELECT COUNT(*) FROM v4_outfit") == "1", "without the form's token nobody is let go")

    sql("DELETE FROM v4_outfit")
    a, theirs = person(), person(userid=3)
    for bad in ("collect:3", "collect:", "nap:4", "collect:4:4", "", "collect:-1"):
        act(s, page, do="send", m=a, go=bad)
    act(s, page, do="send", m=theirs, go="collect:4")
    check(one("SELECT COUNT(*) FROM v4_outfit WHERE errand <> ''") == "0", "made-up errands and lengths, and other people's people, are refused")
    out = at_once(srv, page, 5, do="send", m=a, go="collect:4")
    check(sum("on the way" in x for x in out) == 1 and sql(f"SELECT errand, hours, day_hours FROM v4_outfit WHERE id = {a}")[0] == ["collect", "4", "4"], "five logins sending one person out: one errand", out)
    before = money()
    out, _ = act(s, page, do="collect", m=a)
    check(money() == before and "nothing to tell" in out, "there is nothing to collect before they are back", out)
    out, _ = act(s, page, do="leave", m=a)
    check(one(f"SELECT COUNT(*) FROM v4_outfit WHERE id = {a}") == "1", "nobody is let go in the middle of an errand", out)

    # pays once: until one try is not spoiled by a night in the cells
    done = int(one("SELECT COALESCE(SUM(amount), 0) FROM v3_progress WHERE userid = 2 AND stat = 'errands'"))
    for _ in range(6):
        sql(f"UPDATE v4_outfit SET errand = 'collect', hours = 4, ends = {NOW}-5, cells_until = 0, loyalty = 60, level = 10 WHERE id = {a}")
        before = money()
        out = at_once(srv, page, 6, do="collect", m=a)
        got = money() - before
        if got:
            break
    lines = one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'outfit.php' AND delta > 0")
    check(got > 0 and lines == "1" and sum("Most of them paid" in x for x in out) == 1, "six logins hearing one errand: paid once", (got, lines, out))
    check(int(one("SELECT amount FROM v3_progress WHERE userid = 2 AND stat = 'errands'")) == done + 1, "one errand is counted")
    sql(f"UPDATE v4_outfit SET errand = '', level = 1, xp = 7, cells_until = 0, day = CURDATE(), day_hours = 12, loyalty = 50 WHERE id = {a}")
    out, _ = act(s, page, do="send", m=a, go="books:8")
    check("all anyone can do" in out, "16 hours a day is the most", out)
    act(s, page, do="send", m=a, go="books:1")
    sql(f"UPDATE v4_outfit SET ends = {NOW}-1, hours = 8 WHERE id = {a}")
    act(s, page, do="collect", m=a)
    check(sql(f"SELECT level, loyalty < 50 FROM v4_outfit WHERE id = {a}")[0] == ["2", "1"], "work brings a level, and the wrong work costs loyalty", sql(f"SELECT level, xp, loyalty FROM v4_outfit WHERE id = {a}"))

    # the cells
    sql(f"UPDATE v4_outfit SET errand = '', cells_until = {NOW}+9000, loyalty = 50 WHERE id = {a}")
    out, _ = act(s, page, do="send", m=a, go="collect:1")
    check("busy" in out, "nobody runs errands from a cell", out)
    before = money()
    out = at_once(srv, page, 5, do="bail", m=a)
    check(before - money() == 585 and sql(f"SELECT cells_until, loyalty FROM v4_outfit WHERE id = {a}")[0] == ["0", "58"], "bail is paid once and remembered", (before - money(), out))

    # wages and loyalty
    sql(f"UPDATE v4_outfit SET paid_until = {NOW}-43300, docked = 0, loyalty = 50, level = 1 WHERE id = {a}")
    s.get(page)
    s.get(page)
    check(one(f"SELECT loyalty FROM v4_outfit WHERE id = {a}") == "44", "twelve hours unpaid cost 6 loyalty, once")
    out, _ = act(s, page, do="send", m=a, go="collect:1")
    check("paying first" in out, "nobody works unpaid", out)
    before = money()
    out = at_once(srv, page, 5, do="pay", m=0)
    check(before - money() in (350, 700) and money() >= 0, "pay for everyone, sent five times, never pays more than is due", (before - money(), out))
    sql(f"UPDATE v4_outfit SET paid_until = {NOW}-40, docked = 0 WHERE id = {a}")
    [act(s, page, do="pay", m=a) for _ in range(9)]
    check(int(one(f"SELECT CAST(paid_until AS SIGNED) - {NOW} FROM v4_outfit WHERE id = {a}")) <= 7 * 86400, "a week ahead is the most")
    before = money()
    out = at_once(srv, page, 5, do="round")
    check(before - money() == 262 and one(f"SELECT loyalty FROM v4_outfit WHERE id = {a}") == "50", "one round a day", (before - money(), out))

    # the right hand
    b = person(trade="'bookkeeper'", level=10)
    act(s, page, do="right", m=a)
    at_once(srv, page, 4, do="right", m=b)
    check(sql("SELECT id FROM v4_outfit WHERE right_hand = 1") == [[b]], "only one person is at the right hand")
    out, _ = act(s, page, do="send", m=b, go="books:1")
    check("busy" in out and "5%" in s.get(page + f"?m={b}")[2], "they run no errands, and the page says what they lend", out)
    act(s, page, do="right", m=theirs)
    check(one(f"SELECT right_hand FROM v4_outfit WHERE id = {theirs}") == "0", "somebody else's people cannot be put there")
    import subprocess
    php = "$MCC_BOOT='public'; require 'engine/boot.php'; echo bonus_percent(2,'crime_pay').','.bonus_percent(3,'crime_pay').','.bonus_percent(2,'exp_gain');"
    base = subprocess.run(["php", "-r", php], capture_output=True, text=True).stdout.strip().splitlines()[-1].split(",")
    sql(f"UPDATE v4_outfit SET paid_until = {NOW}-1 WHERE id = {b}")
    unpaid = subprocess.run(["php", "-r", php], capture_output=True, text=True).stdout.strip().splitlines()[-1].split(",")
    check(int(base[0]) - int(unpaid[0]) == 5, "a level 10 bookkeeper adds 5% to crimes, and nothing while unpaid", (base, unpaid))
    sql(f"UPDATE v4_outfit SET paid_until = {NOW}-900000, docked = 0, loyalty = 20 WHERE id = {b}")
    check("has left" in s.get(page)[2] and one(f"SELECT COUNT(*) FROM v4_outfit WHERE id = {b}") == "0", "left unpaid for long enough, they go")

    # a fixer and a cellar
    sql("UPDATE v4_outfit SET right_hand = 0 WHERE userid = 2")
    f = person(trade="'fixer'", level=10, strength="'steady'")
    cellar(heat=5000, heat_at=NOW, checked=NOW, low_until=0)
    for _ in range(8):
        sql(f"UPDATE v4_outfit SET errand = 'palms', hours = 8, ends = {NOW}-5, cells_until = 0 WHERE id = {f}")
        out, _ = act(s, page, do="collect", m=f)
        if "Attention" in out:
            break
    check(3700 <= int(one("SELECT heat FROM v4_cellars WHERE userid = 2")) <= 3800, "a fixer greasing palms for 8 hours takes 12 attention off the cellar", out)


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8822))) as srv:
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for part in (still, outfit):
            try:
                part(srv, s)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{part.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
