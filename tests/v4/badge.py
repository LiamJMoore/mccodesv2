#!/usr/bin/env python3
"""The staff: ranks and how far each reaches, the desk and its cases, appeals, applications, benefits, the switchboard, and names.

    python3 tests/v4/badge.py          (needs a fresh game from tools/dev/setup.php)

Player numbers in here: 1 admin, 2 player1, 3 player2 (whose rank changes), 4 player3, 11 to 15 copies of player1 made for the test.
"""
import os
import re
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
LADDER = ["Helper", "Moderator", "Senior Moderator", "Game Master", "Head of Staff"]
CLEAN = "UPDATE users SET fedjail = 0, mailban = 0, forumban = 0, mb_reason = '', fb_reason = '', force_logout = 0; DELETE FROM fedjail; DELETE FROM v4_chat_mutes; DELETE FROM v4_staff_acts; DELETE FROM v4_staff_asks; DELETE FROM v4_staff_appeals; DELETE FROM v4_staff_claims; DELETE FROM v4_staff_once"


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    r = sql(query)
    return r[0][0] if r else None


def num(query):
    return int(one(query) or 0)


def setting(name, value):
    sql(f"DELETE FROM settings WHERE conf_name = '{name}'; INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('{name}', '{value}', 'string')")


def words(page):
    """what the page says in answer to a form"""
    page = page[page.find("<body"):]
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page))


def token(s, page, holds):
    """the token of the first form on a page that has this in it"""
    body = s.get(page)[2]
    for form in re.findall(r"<form\b.*?</form>", body, re.S):
        t = re.search(r"name='verf' value='([^']+)'", form)
        if t and holds in form:
            return t.group(1)
    raise RuntimeError(f"no form with {holds} on {page}: {words(body)[:300]}")


def send(s, page, holds, post, to=None):
    """load the page, then send one of its forms"""
    return s.get(to or page, dict(post, verf=token(s, page, holds)))[2]


def rank(user, name):
    sql(f"DELETE FROM users_roles WHERE userid = {user}; DELETE FROM v4_staff_people WHERE userid = {user}")
    if name:
        sql(f"INSERT INTO users_roles (userid, staff_role) SELECT {user}, id FROM staff_roles WHERE name = '{name}'")


def role_id(name):
    return one(f"SELECT id FROM staff_roles WHERE name = '{name}'")


def together(jobs):
    """run all of them at the same moment"""
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def file_act(s, target, act, amount=0, reason="Because", **more):
    return send(s, f"/staff_player.php?u={target}", "name='act'", {"act": act, "amount": amount, "reason": reason, **more})


def upgrade(srv, admin, p2):
    """a running game's own roles, from before there were ranks"""
    before = sql("SELECT * FROM staff_roles WHERE id IN (1, 2, 3) ORDER BY id")
    check(num("SELECT COUNT(*) FROM v4_staff_ranks") == 0, "after the update the old roles have no limits set for them")
    rank(3, "Secretary")
    file_act(p2, 2, "fed", 40)
    check(one("SELECT fed_days FROM fedjail WHERE fed_userid = 2") == "40", "a Secretary still jails for as long as ever")
    file_act(p2, 4, "money", 5000000)
    check(num("SELECT COUNT(*) FROM v4_staff_acts WHERE kind = 'money' AND amount = 5000000") == 1, "and still credits without a limit")
    send(p2, "/staff_punit.php?action=mailform", "name='days'", {"user": 4, "days": 2, "reason": "Old form"}, "/staff_punit.php?action=mailsub")
    check(num("SELECT mailban FROM users WHERE userid = 4") == 2, "the old mail ban form still works at its old address")
    rank(3, "Assistant")
    pages = [p2.get(p)[2] for p in ("/staff.php", "/staff_logs.php", "/staff_users.php?action=creditform")]
    check("On your desk" in pages[0] or "desk" in pages[0].lower(), "an Assistant has a desk")
    check("name='money'" not in pages[2], "an Assistant still cannot credit")
    out = send(admin, "/staff_roles.php", "Add", {}, "/staff_roles.php?action=ladder")
    check([one(f"SELECT COUNT(*) FROM staff_roles WHERE name = '{n}'") for n in LADDER] == ["1"] * 5, "the ready-made ranks are added", words(out)[:300])
    check(sql("SELECT * FROM staff_roles WHERE id IN (1, 2, 3) ORDER BY id") == before, "Administrator, Secretary and Assistant are exactly as they were")
    sql(CLEAN)


# what, the page its form is on, something in that form, what is sent, where to, something that must move, who may
PUNISH = {"Secretary", "Assistant", *LADDER, "Administrator"}
MATRIX = [
    ("warn", "/staff_player.php?u=2", "name='act'", {"act": "warn", "reason": "R"}, None, "SELECT COUNT(*) FROM v4_staff_acts WHERE kind = 'warn' AND target = 2", PUNISH),
    ("mute for an hour", "/staff_player.php?u=2", "name='act'", {"act": "mute", "amount": 60, "reason": "R"}, None, "SELECT COUNT(*) FROM v4_chat_mutes WHERE userid = 2", PUNISH),
    ("jail for a day", "/staff_player.php?u=2", "name='act'", {"act": "fed", "amount": 1, "reason": "R"}, None, "SELECT fedjail FROM users WHERE userid = 2", PUNISH - {"Helper"}),
    ("mail ban, old form", "/staff_punit.php?action=mailform", "name='days'", {"user": 2, "days": 1, "reason": "R"}, "/staff_punit.php?action=mailsub", "SELECT mailban FROM users WHERE userid = 2", PUNISH - {"Helper"}),
    ("give $50", "/staff_player.php?u=2", "name='act'", {"act": "money", "amount": 50, "reason": "R"}, None, "SELECT money FROM users WHERE userid = 2", {"Secretary", "Game Master", "Head of Staff", "Administrator"}),
    ("credit, old form", "/staff_users.php?action=creditform", "name='money'", {"user": 2, "money": 50, "crystals": 0, "reason": "R"}, "/staff_users.php?action=creditsub", "SELECT money FROM users WHERE userid = 2", {"Secretary", "Game Master", "Head of Staff", "Administrator"}),
    ("read mail", "/staff_player.php?u=2", "name='act'", {"read": "mail"}, None, "SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Read the mail of%'", PUNISH - {"Helper"}),
    ("see an address", "/staff_player.php?u=2", "name='act'", {"read": "address"}, None, "SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Looked up the address%'", PUNISH),
    ("log somebody out", "/staff_player.php?u=2", "name='act'", {"out": 1}, None, "SELECT force_logout FROM users WHERE userid = 2", {"Head of Staff", "Administrator"}),
    ("grant Helper", "/staff_roles.php?action=grant", "name='role'", {"user": 2, "role": "Helper"}, None, "SELECT COUNT(*) FROM users_roles WHERE userid = 2", {"Head of Staff", "Administrator"}),
    ("edit Helper", "/staff_roles.php?action=edit&id=HELPER", "name='seniority'", {"name": "Helper", "seniority": 20, "tag": "Helper", "about": "x", "manage_punishments": 1, "max_mute": 60, "max_ban": 0, "max_jail": 0, "day_money": 0, "day_crystals": 0}, None, "SELECT use_staff_forums = 0 FROM staff_roles WHERE name = 'Helper'", {"Head of Staff", "Administrator"}),
    ("pull a lever", "/staff.php", "name='lever'", {"lever": "page:casino=off"}, None, "SELECT COUNT(*) FROM settings WHERE conf_name = 'city_off' AND conf_value <> ''", {"Administrator"}),
    ("change the wage", "/staff_benefits.php", "name='staff_wage_case'", {"has_staff_wage_case": 1, "staff_wage_case": 777}, None, "SELECT COUNT(*) FROM settings WHERE conf_name = 'staff_wage_case' AND conf_value = '777'", {"Administrator"}),
    ("add the ladder", "/staff_roles.php", "action=ladder", {}, "/staff_roles.php?action=ladder", "SELECT COUNT(*) FROM staff_roles WHERE name = 'Moderator' AND id <> MODERATOR", {"Administrator"}),
]


def matrix(srv, admin, p2):
    """every rank against every action, by direct request with a good token: it was got while an administrator, and the rank changed after"""
    ids = {n: role_id(n) for n in LADDER}
    saved = sql("SELECT * FROM staff_roles WHERE name = 'Helper'")
    for what, page, holds, post, to, moved, may in MATRIX:
        wrong = []
        for who in ["", "Secretary", "Assistant", *LADDER, "Administrator"]:
            sql(CLEAN + "; UPDATE users SET money = 0, jail = 0, hospital = 0; DELETE FROM settings WHERE conf_name IN ('city_off', 'staff_wage_case'); DELETE FROM stafflog; DELETE FROM users_roles WHERE userid = 2; DELETE FROM v4_staff_people WHERE userid = 2; UPDATE staff_roles SET use_staff_forums = 1 WHERE name = 'Helper'")
            if what == "add the ladder":
                sql("UPDATE staff_roles SET name = 'Put aside' WHERE name = 'Moderator'")
            rank(3, "Administrator")
            at = page.replace("HELPER", ids["Helper"])
            t = token(p2, at, holds)
            rank(3, who if not (what == "add the ladder" and who == "Moderator") else "Put aside")
            data = {k: ids.get(v, v) if k == "role" else (f"For {who}" if v == "R" else v) for k, v in post.items()}
            p2.get(to or at, dict(data, verf=t))
            did = num(moved.replace("MODERATOR", ids["Moderator"])) > 0
            if did != (who in may):
                wrong.append((who or "a player", "did" if did else "could not"))
            if what == "add the ladder":
                sql(f"DELETE FROM staff_roles WHERE name = 'Moderator' AND id <> {ids['Moderator']}; UPDATE staff_roles SET name = 'Moderator' WHERE id = {ids['Moderator']}")
        check(not wrong, f"nine ranks try to {what}: only those who may", wrong)
    check(len(saved) == 1, "the Helper rank is still there")
    sql(CLEAN + f"; DELETE FROM users_roles WHERE userid = 2; DELETE FROM settings WHERE conf_name IN ('city_off', 'staff_wage_case'); UPDATE staff_roles SET use_staff_forums = 1, manage_player_reports = 1 WHERE id = {ids['Helper']}")


def powers(srv, admin, p2):
    """the hole there was: whoever could manage roles could make themselves anything"""
    rank(3, "Head of Staff")
    head = role_id("Head of Staff")
    add = {"name": "Mine", "seniority": 5, "tag": "Mine", "max_mute": 60, "max_ban": 0, "max_jail": 0, "day_money": 0, "day_crystals": 0}
    n = num("SELECT COUNT(*) FROM staff_roles")

    def new(**more):
        return send(p2, "/staff_roles.php?action=add", "name='seniority'", {**add, **more})
    for more, what in (({"administrator": 1}, "an administrator role"), ({"manage_items": 1}, "a role holding what they do not hold"), ({"seniority": 80}, "a role level with their own"), ({"seniority": 99}, "a role above their own"), ({"credit_user": 1, "day_money": ""}, "a role with no money limit, past their own")):
        new(**more)
        check(num("SELECT COUNT(*) FROM staff_roles") == n, f"a Head of Staff cannot add {what}")
    new()
    check(num("SELECT COUNT(*) FROM staff_roles") == n + 1, "but can add one that stands below and holds less")
    before = sql("SELECT * FROM staff_roles ORDER BY id")
    t = token(p2, "/staff_roles.php?action=add", "name='seniority'")
    p2.get(f"/staff_roles.php?action=edit&id={head}", {**add, "name": "Head of Staff", "administrator": 1, "verf": t})
    t = token(p2, "/staff_roles.php?action=add", "name='seniority'")
    p2.get("/staff_roles.php?action=edit&id=1", {**add, "name": "Administrator", "verf": t})
    check(sql("SELECT * FROM staff_roles ORDER BY id") == before, "nor give their own role more, nor take the administrators' role apart")
    for user, r in ((3, 1), (3, role_id("Helper")), (2, 1), (2, head), (1, role_id("Helper"))):
        send(p2, "/staff_roles.php?action=grant", "name='role'", {"user": user, "role": r, "instead": 1})
    check(sql("SELECT userid, staff_role FROM users_roles WHERE staff_role > 0 ORDER BY userid") == [["1", "1"], ["3", head]], "nor grant themselves anything, or anybody a role at or above theirs", sql("SELECT userid, staff_role FROM users_roles"))
    rank(4, "Head of Staff")
    t = token(p2, "/staff_roles.php?action=grant", "name='role'")
    rank(3, "Administrator")
    t = token(p2, "/staff_roles.php?action=revoke", "name='role'")
    rank(3, "Head of Staff")
    p2.get("/staff_roles.php?action=revoke", {"user": 4, "role": head, "verf": t})
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 4 AND staff_role > 0") == 1, "nor revoke from somebody level with them")
    sql("UPDATE users SET money = 0")
    for act in ("warn", "fed", "money"):
        for who in (4, 1, 3):
            p2.get(f"/staff_player.php?u={who}", {"act": act, "amount": 5, "reason": "R", "verf": token(p2, "/staff_player.php?u=2", "name='act'")})
    check(num("SELECT COUNT(*) FROM v4_staff_acts") == 0 and num("SELECT SUM(money) + SUM(fedjail) FROM users") == 0, "nor act on an equal, an administrator or themselves", sql("SELECT * FROM v4_staff_acts"))
    rank(4, "")
    # the last administrator
    send(admin, "/staff_roles.php?action=revoke", "name='role'", {"user": 1, "role": 1})
    admin.get("/staff_team.php", {"leave": 1, "sure": "yes", "verf": token(admin, "/staff_team.php", "name='card'")})
    send(admin, "/staff_roles.php?action=grant", "name='role'", {"user": 1, "role": role_id("Helper"), "instead": 1})
    t = token(admin, "/staff_roles.php?action=add", "name='seniority'")
    admin.get("/staff_roles.php?action=edit&id=1", {"name": "Administrator", "verf": t})
    t = token(admin, "/staff_roles.php?action=remove&id=1", "name='confirm'")
    admin.get("/staff_roles.php?action=remove&id=1", {"confirm": 1, "verf": t})
    check(num("SELECT COUNT(*) FROM users_roles AS u INNER JOIN staff_roles AS r ON r.id = u.staff_role WHERE u.userid = 1 AND r.administrator = 1") == 1, "the only administrator cannot be locked out by revoking, leaving, moving, editing or removing")
    # two administrators each take the other's away at once: one stays
    rank(3, "Administrator")
    ta, tb = token(admin, "/staff_roles.php?action=revoke", "name='role'"), token(p2, "/staff_roles.php?action=revoke", "name='role'")
    together([lambda: admin.get("/staff_roles.php?action=revoke", {"user": 3, "role": 1, "verf": ta}), lambda: p2.get("/staff_roles.php?action=revoke", {"user": 1, "role": 1, "verf": tb})])
    check(num("SELECT COUNT(*) FROM users_roles WHERE staff_role = 1") == 1, "two administrators revoking each other at once leave one", sql("SELECT * FROM users_roles"))
    rank(1, "Administrator")
    rank(3, "")
    sql("DELETE FROM staff_roles WHERE name = 'Mine'; DELETE FROM v4_staff_ranks WHERE role NOT IN (SELECT id FROM staff_roles)")


def limits(srv, admin, p2, more):
    """past a limit it is asked for, once, and somebody higher answers"""
    sql(CLEAN)
    rank(3, "Moderator")
    out = file_act(p2, 2, "fed", 10, "Ten days please")
    check(num("SELECT fedjail FROM users WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_staff_asks") == 1, "a Moderator asking for ten days in jail only asks", words(out)[:200])
    ask = one("SELECT id FROM v4_staff_asks")
    t = token(p2, "/staff_player.php?u=2", "name='act'")
    p2.get("/staff.php", {"case": "ask", "ref": ask, "do": "approve", "verf": t})
    rank(3, "Administrator")
    t = token(p2, "/staff.php", "name='duty'")
    p2.get("/staff.php", {"case": "ask", "ref": ask, "do": "approve", "verf": t})
    check(num("SELECT fedjail FROM users WHERE userid = 2") == 0, "nobody approves their own request, not even once promoted")
    rank(3, "Moderator")
    ts = [token(s, "/staff.php", f"name='ref' value='{ask}'") for s in more]
    together([lambda s=s, t=t: s.get("/staff.php", {"case": "ask", "ref": ask, "do": "approve", "verf": t}) for s, t in zip(more, ts)])
    check(one("SELECT fed_days FROM fedjail WHERE fed_userid = 2") == "10" and num("SELECT COUNT(*) FROM jaillogs WHERE jaJAILED = 2 AND jaDAYS = 10") == 1 and num("SELECT COUNT(*) FROM v4_staff_acts") == 1,
          "an administrator approving it in four windows at once: done once", (sql("SELECT * FROM fedjail"), sql("SELECT * FROM v4_staff_acts")))
    # a day's giving
    sql(CLEAN + "; UPDATE users SET money = 0")
    rank(3, "Game Master")
    sql("UPDATE v4_staff_ranks SET day_money = 1000 WHERE role = " + role_id("Game Master"))
    mods = [p2] + [Session(srv.base) for _ in range(3)]
    [s.login("player2", "playerpass2") for s in mods[1:]]
    ts = [token(s, "/staff_player.php?u=4", "name='act'") for s in mods]
    together([lambda s=s, t=t, i=i: s.get("/staff_player.php?u=4", {"act": "money", "amount": 400 + i, "reason": f"Refund {i}", "verf": t}) for i, (s, t) in enumerate(zip(mods, ts))])
    given = num("SELECT money FROM users WHERE userid = 4")
    check(800 < given < 807 and num("SELECT COUNT(*) FROM v4_staff_asks WHERE state = 'waiting'") == 1, "four windows giving $400 with $1,000 a day: two go through, the rest is asked for once", (given, sql("SELECT * FROM v4_staff_asks")))
    item = one("SELECT itmid FROM items WHERE itmbuyprice > 300 AND itmbuyprice < 100000000 ORDER BY itmid LIMIT 1")
    send(p2, "/staff_items.php?action=giveitem", "name='qty'", {"user": 4, "item": item, "qty": 1})
    check(num(f"SELECT COUNT(*) FROM inventory WHERE inv_userid = 4 AND inv_itemid = {item}") == 0, "nor can the rest go out as things worth money")
    t = token(p2, "/staff_player.php?u=4", "name='act'")
    p2.get("/staff_player.php?u=4", {"act": "money", "amount": 10, "reason": "R", "verf": t})
    p2.get("/staff_player.php?u=4", {"act": "money", "amount": 10, "reason": "R", "verf": t})
    p2.get("/staff_player.php?u=4", {"act": "money", "amount": 10, "reason": "R"})
    check(num("SELECT money FROM users WHERE userid = 4") == given + 10, "a token works once, and nothing works without one", one("SELECT money FROM users WHERE userid = 4"))
    for amount in ("1e3", "99999999999999999999", "0", "' OR 1"):
        file_act(p2, 4, "money", amount)
    out = p2.get("/staff_player.php?u=4", {"act[]": "money", "amount[]": "5", "reason[]": "x", "verf": token(p2, "/staff_player.php?u=4", "name='act'")})
    check(out[0] == 200 and num("SELECT money FROM users WHERE userid = 4") == given + 10, "nonsense amounts and lists give nothing", one("SELECT money FROM users WHERE userid = 4"))
    file_act(p2, 4, "money", 10, "")
    check(num("SELECT money FROM users WHERE userid = 4") == given + 10, "nor does giving without a reason")
    sql("UPDATE v4_staff_ranks SET day_money = 100000 WHERE role = " + role_id("Game Master"))
    # on trial: half
    rank(3, "Moderator")
    sql(CLEAN + f"; INSERT INTO v4_staff_people (userid, since, trial) VALUES (3, {int(time.time())}, {int(time.time()) + 86400}) ON DUPLICATE KEY UPDATE trial = VALUES(trial)")
    file_act(p2, 2, "mute", 1440)
    check(num("SELECT COUNT(*) FROM v4_chat_mutes WHERE userid = 2") == 0 and num("SELECT COUNT(*) FROM v4_staff_asks") == 1, "on trial, limits are half")


def cases(srv, admin, p1, p2, more):
    """a case belongs to one person at a time"""
    sql(CLEAN + "; DELETE FROM preports; DELETE FROM v3_tickets; DELETE FROM v3_ticket_posts; DELETE FROM v4_staff_work; DELETE FROM events")
    rank(3, "Moderator")
    rank(4, "Moderator")
    p3 = Session(srv.base)
    p3.login("player3", "playerpass3")
    sql("INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (11, 2, 'Rude'), (12, 2, 'Very rude <b>x</b>')")
    upto = one("SELECT MAX(prID) FROM preports")
    body = p2.get("/staff.php")[2]
    check("Very rude &lt;b&gt;" in body and "name='lever'" not in body, "a Moderator's desk has the report as plain text, and no switchboard")
    ta, tb = token(p2, "/staff.php", "name='case'"), token(p3, "/staff.php", "name='case'")
    together([lambda: p2.get("/staff.php", {"case": "report", "ref": 2, "do": "take", "verf": ta}), lambda: p3.get("/staff.php", {"case": "report", "ref": 2, "do": "take", "verf": tb})])
    held = one("SELECT `by` FROM v4_staff_claims WHERE kind = 'report' AND ref = 2")
    check(num("SELECT COUNT(*) FROM v4_staff_claims") == 1, "two Moderators taking one case at once: one has it")
    has, has_not = (p2, p3) if held == "3" else (p3, p2)
    has_not.get("/staff.php", {"case": "report", "ref": 2, "do": "warn", "upto": upto, "verf": token(has_not, "/staff.php", "name='duty'")})
    check(num("SELECT COUNT(*) FROM v4_staff_acts") == 0 and num("SELECT COUNT(*) FROM preports") == 2, "the other cannot answer it")
    t = token(has, "/staff.php", "name='case'")
    has.get("/staff.php", {"case": "report", "ref": 2, "do": "mute60", "upto": upto, "reason": "Rude in chat", "verf": t})
    check(num("SELECT COUNT(*) FROM preports WHERE prSTATE = 'open'") == 0 and num("SELECT COUNT(*) FROM preports AS r INNER JOIN v4_staff_acts AS a ON a.id = r.prACT WHERE r.prSTATE = 'acted' AND a.kind = 'mute'") == 2 and num("SELECT COUNT(*) FROM v4_chat_mutes WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER IN (11, 12)") == 2, "muting from the case mutes, closes both reports, keeps them with the decision and tells both reporters")
    t = token(has, "/staff.php", "name='duty'")
    has.get("/staff.php", {"case": "report", "ref": 2, "do": "warn", "upto": upto, "verf": t})
    check(num("SELECT COUNT(*) FROM v4_staff_acts") == 1, "a case already closed is not answered twice")
    sql(f"INSERT INTO preports (prREPORTER, prREPORTED, prTEXT) VALUES (11, {held}, 'It was them')")
    t = token(has, "/staff.php", "name='duty'")
    body = has.get("/staff.php")[2]
    t = token(has, "/staff.php", "name='duty'")
    has.get("/staff.php", {"case": "report", "ref": held, "do": "dismiss", "upto": 9999, "verf": t})
    check("It was them" not in body and num("SELECT COUNT(*) FROM preports WHERE prSTATE = 'open'") == 1, "nobody sees or closes a report about themselves")
    sql("DELETE FROM preports; DELETE FROM v4_staff_claims")
    # a ticket, answered from the desk
    send(p1, "/tickets.php", "name='subject'", {"do": "open", "topic": "bug", "subject": "Lost", "text": "My hat"})
    tid = one("SELECT id FROM v3_tickets")
    send(p2, "/staff.php", f"name='ref' value='{tid}'", {"case": "ticket", "ref": tid, "do": "reply", "answer": "Look again."})
    check(num("SELECT COUNT(*) FROM v3_ticket_posts WHERE staff = 1") == 1 and num("SELECT COUNT(*) FROM v4_staff_work WHERE kind = 'ticket' AND `by` = 3") == 1, "a ticket is answered from the desk and counts as work once")
    rank(4, "")
    return p3


def trust(srv, admin, p1, p2, p3):
    """why, and one appeal, heard by somebody else"""
    sql(CLEAN + "; DELETE FROM events; DELETE FROM stafflog")
    rank(3, "Moderator")
    file_act(p2, 2, "mail", 2, "Spam <script>x</script>")
    act = one("SELECT id FROM v4_staff_acts")
    body = p1.get("/decisions.php")[2]
    check("banned from mail" in body and "Spam" in body and "<script>x" not in body, "the player sees what was decided and why")
    check("player2" not in re.sub(r"(?s)^.*?Decisions about you", "", body), "and not who by")
    form = {"act": act, "text": "It was not spam"}
    p3.get("/decisions.php", dict(form, verf="x"))
    ps = [p1] + [Session(srv.base) for _ in range(3)]
    [s.login("player1", "playerpass1") for s in ps[1:]]
    ts = [token(s, "/decisions.php", "name='act'") for s in ps]
    together([lambda s=s, t=t: s.get("/decisions.php", dict(form, verf=t)) for s, t in zip(ps, ts)])
    check(num("SELECT COUNT(*) FROM v4_staff_appeals") == 1, "one appeal, from four windows at once")
    check("It was not spam" not in p2.get("/staff.php")[2], "whoever decided does not get the appeal")
    t = token(p2, "/staff.php", "name='duty'")
    p2.get("/staff.php", {"case": "appeal", "ref": act, "do": "stands", "answer": "No", "verf": t})
    check(one("SELECT state FROM v4_staff_appeals") == "waiting", "nor can they answer it by direct request")
    rank(4, "Helper")
    t = token(p3, "/staff.php", "name='duty'")
    p3.get("/staff.php", {"case": "appeal", "ref": act, "do": "overturn", "answer": "Yes", "verf": t})
    check(one("SELECT state FROM v4_staff_appeals") == "waiting", "nor can somebody of a lower rank overturn it")
    rank(4, "Senior Moderator")
    send(p3, "/staff.php", f"name='ref' value='{act}'", {"case": "appeal", "ref": act, "do": "overturn", "answer": "You were right."})
    check(num("SELECT mailban FROM users WHERE userid = 2") == 0 and one("SELECT state FROM v4_staff_appeals") == "won" and num("SELECT undone > 0 FROM v4_staff_acts") == 1, "a Senior Moderator overturns it, and the ban is gone")
    check("You were right." in p1.get("/decisions.php")[2] and "name='act'" not in p1.get("/decisions.php")[2], "the player is told, and cannot appeal twice")
    # taking back
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    file_act(admin, 2, "money", 500, "Prize")
    act = one("SELECT MAX(id) FROM v4_staff_acts")
    adm = [admin] + [Session(srv.base) for _ in range(3)]
    [s.login("admin", "adminpass1") for s in adm[1:]]
    sql("UPDATE users SET money = 800 WHERE userid = 2")
    ts = [token(s, "/staff_logs.php?action=stafflogs", f"value='{act}'") for s in adm]
    together([lambda s=s, t=t: s.get("/staff_logs.php?action=stafflogs", {"undo": act, "verf": t}) for s, t in zip(adm, ts)])
    check(num("SELECT money FROM users WHERE userid = 2") == 300, "a credit taken back from four windows at once goes back once", one("SELECT money FROM users WHERE userid = 2"))
    file_act(admin, 2, "money", 600, "Prize again")
    act = one("SELECT MAX(id) FROM v4_staff_acts")
    sql("UPDATE users SET money = 10 WHERE userid = 2")
    send(admin, "/staff_logs.php?action=stafflogs", f"value='{act}'", {"undo": act})
    check(num("SELECT money FROM users WHERE userid = 2") == 10 and num(f"SELECT undone FROM v4_staff_acts WHERE id = {act}") == 0, "money that was spent is not taken back, and the record says so")
    t = token(p3, "/staff_player.php?u=2", "name='act'")
    sql("UPDATE users SET money = 900 WHERE userid = 2")
    p3.get("/staff_player.php?u=2", {"undo": act, "verf": t})
    check(num("SELECT money FROM users WHERE userid = 2") == 900, "a Senior Moderator cannot take back what an administrator did")
    return adm


def hiring(srv, admin, p1, p2, p3, adm):
    sql(CLEAN + "; DELETE FROM users_roles WHERE userid IN (2, 3, 4); DELETE FROM v4_staff_people; DELETE FROM v4_staff_apps; DELETE FROM v4_staff_app_votes")
    check("Not hiring" in p1.get("/apply.php")[2], "applications are closed until the owner opens them")
    send(admin, "/staff_benefits.php", "name='has_staff_apply_open'", {"has_staff_apply_open": 1, "staff_apply_open": 1, "has_staff_apply_level": 1, "staff_apply_level": 5, "has_staff_apply_days": 1, "staff_apply_days": 3, "has_staff_apply_ask": 1, "staff_apply_ask": "Why you?\nWhen?"})
    sql("UPDATE users SET level = 4, signedup = 1 WHERE userid = 2")
    body = p1.get("/apply.php")[2]
    check("Not yet" in body and "name='a[0]'" not in body, "below the level asked for, there is no form")
    sql("UPDATE users SET level = 9 WHERE userid = 2")
    t = token(p1, "/apply.php", "name='a[0]'")
    sql(f"INSERT INTO v4_staff_acts (`by`, target, kind, amount, reason, at) VALUES (1, 2, 'warn', 0, 'x', {int(time.time())})")
    p1.get("/apply.php", {"a[0]": "Me", "a[1]": "Now", "verf": t})
    check(num("SELECT COUNT(*) FROM v4_staff_apps") == 0, "a record that is not clean is refused on the server too")
    sql("DELETE FROM v4_staff_acts")
    send(p1, "/apply.php", "name='a[0]'", {"a[0]": "Me <i>x</i>", "a[1]": ""})
    check(num("SELECT COUNT(*) FROM v4_staff_apps") == 0, "every question must be answered")
    send(p1, "/apply.php", "name='a[0]'", {"a[0]": "Me <i>x</i>", "a[1]": "Nights"})
    app = one("SELECT id FROM v4_staff_apps")
    check(app is not None and "It is being read" in p1.get("/apply.php")[2], "an application goes in, once")
    rank(3, "Helper")
    for vote in (1, 0):
        send(p2, f"/staff_apply.php?id={app}", "name='vote'", {"vote": vote, "text": "Seen them help"})
    check(sql("SELECT `by`, vote FROM v4_staff_app_votes") == [["3", "0"]], "a Helper has one vote, and may change it")
    t = token(p2, f"/staff_apply.php?id={app}", "name='vote'")
    p2.get(f"/staff_apply.php?id={app}", {"answer": "yes", "role": role_id("Helper"), "verf": t})
    check(one("SELECT state FROM v4_staff_apps") == "waiting", "but does not decide")
    ts = [token(s, f"/staff_apply.php?id={app}", "name='answer'") for s in adm]
    together([lambda s=s, t=t: s.get(f"/staff_apply.php?id={app}", {"answer": "yes", "role": role_id("Helper"), "trial": 14, "reply": "Welcome", "verf": t}) for s, t in zip(adm, ts)])
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 2 AND staff_role > 0") == 1 and num("SELECT trial > 0 FROM v4_staff_people WHERE userid = 2") == 1 and num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%was accepted%'") == 1, "accepted in four windows at once: one rank, on trial, told once",
          (sql("SELECT * FROM users_roles"), sql("SELECT * FROM v4_staff_people")))
    # a second one, turned down
    sql("UPDATE users SET level = 9, signedup = 1 WHERE userid = 4")
    send(p3, "/apply.php", "name='a[0]'", {"a[0]": "Please", "a[1]": "Any"})
    two = one("SELECT MAX(id) FROM v4_staff_apps")
    send(admin, f"/staff_apply.php?id={two}", "name='answer'", {"answer": "no", "reply": "Try again in spring"})
    check("Thank you for applying" in (one("SELECT evTEXT FROM events WHERE evUSER = 4 ORDER BY evID DESC LIMIT 1") or "") and "Try again in spring" in p3.get("/apply.php")[2], "turned down with thanks and the reason")
    # stepping down
    send(p1, "/staff_team.php", "name='leave'", {"leave": 1, "sure": "yes"})
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 2 AND staff_role > 0") == 0 and num("SELECT former > 0 FROM v4_staff_people WHERE userid = 2") == 1 and "Former staff" in p3.get("/viewuser.php?u=2")[2], "somebody steps down, and keeps the former staff mark")
    t = token(admin, "/staff_team.php", "name='forget'")
    p2.get("/staff_team.php", {"forget": 2, "verf": token(p2, "/staff_team.php", "name='card'")})
    check(num("SELECT former > 0 FROM v4_staff_people WHERE userid = 2") == 1, "a Helper cannot take the mark off")
    admin.get("/staff_team.php", {"forget": 2, "verf": t})
    check("Former staff" not in p3.get("/viewuser.php?u=2")[2], "the owner can")


def benefits(srv, admin, p1, p2, p3):
    sql(CLEAN + "; DELETE FROM v4_staff_work; DELETE FROM v4_staff_wages; DELETE FROM v4_staff_hours; UPDATE users SET money = 0")
    rank(3, "Moderator")
    send(p2, "/staff_team.php", "name='card'", {"card": 1, "motto": "Here <b>to</b> help"})
    for page in ("/viewuser.php?u=3", "/stafflist.php"):
        body = p1.get(page)[2]
        check("class='sg" in body and "on the staff" in body, f"{page}: the rank shows")
        check("Here to help" in body and "Here <b>" not in body, f"{page}: and their line, as plain text")
    send(p2, "/staff_team.php", "name='card'", {"card": 1, "motto": "", "hidden": 1})
    send(p2, "/staff.php", "name='duty'", {"duty": "off"})
    mine = re.search(r"player2(?:(?!</a>).)*Mod\b", p1.get("/stafflist.php")[2], re.S)
    check(mine is None and "player2" in admin.get("/staff_team.php")[2], "off duty with the tag hidden: players do not see it, the owner does")
    sql("UPDATE v4_staff_people SET hidden = 0, duty = 1 WHERE userid = 3")
    # last week's wage: from work, capped, once, and never for punishments
    monday = int(time.time()) - 86400 * (time.gmtime().tm_wday + 3)
    rows = ", ".join(f"('t{i}', 3, 'case', {monday})" for i in range(4)) + ", " + ", ".join(f"('u{i}', 4, 'case', {monday})" for i in range(90))
    rank(4, "Moderator")
    sql(f"INSERT INTO v4_staff_work (`what`, `by`, `kind`, `at`) VALUES {rows}; INSERT INTO v4_staff_acts (`by`, target, kind, amount, reason, at) SELECT 3, 2, 'fed', 5, 'x', {monday} FROM items LIMIT 50; UPDATE settings SET conf_value = '2001-01-01' WHERE conf_name = 'engine_staff_week'; UPDATE settings SET conf_value = '0' WHERE conf_name = 'engine_city_due'")
    ss = [admin, p1, p2, p3]
    [together([lambda s=s: s.get("/staff.php") for s in ss] + [lambda s=s: s.get("/index.php") for s in ss]) for _ in range(2)]
    check(num("SELECT money FROM users WHERE userid = 3") == 1000, "four cases last week, paid once at $250 each, and nothing for fifty punishments", (one("SELECT money FROM users WHERE userid = 3"), sql("SELECT * FROM v4_staff_wages")))
    check(num("SELECT money FROM users WHERE userid = 4") == 5000, "ninety cases stop at the most a week pays", one("SELECT money FROM users WHERE userid = 4"))
    # member of the month
    sql("UPDATE users SET level = 20")
    for who in (3, 4, 2):
        t = token(p1, "/stafflist.php", "name='for'")
        p1.get("/stafflist.php", {"for": who, "verf": t})
    t = token(p2, "/stafflist.php", "name='for'")
    p2.get("/stafflist.php", {"for": 3, "verf": t})
    check(sql("SELECT voter, userid FROM v4_staff_votes") == [["2", "4"]], "one vote a month, for staff only, never for yourself", sql("SELECT * FROM v4_staff_votes"))
    # the boards
    sql("UPDATE users SET level = 99 WHERE userid = 3")
    on = "player2" in re.sub(r"(?s)^.*?<h3", "", p1.get("/halloffame.php")[2])
    setting("staff_boards", "1")
    off = "player2" in re.sub(r"(?s)^.*?<h3", "", p1.get("/halloffame.php")[2])
    check(on and not off, "staff stay on the leaderboards unless the owner takes them off", (on, off))
    setting("staff_boards", "0")
    rank(4, "")
    # reading is written down
    sql("DELETE FROM stafflog")
    send(p2, "/staff_player.php?u=2", "name='act'", {"read": "mail"})
    send(p2, "/staff_player.php?u=2", "name='act'", {"read": "address"})
    check(num("SELECT COUNT(*) FROM stafflog WHERE user = 3 AND (action LIKE 'Read the mail of%' OR action LIKE 'Looked up the address%')") == 2, "reading mail or an address is itself written down")


def board(srv, admin, p1, p2, adm):
    out = send(admin, "/staff.php", "name='lever'", {"lever": "bonus:exp=on", "hours": 1})
    check('"exp":' in (one("SELECT conf_value FROM settings WHERE conf_name = 'city_bonus'") or ""), "double EXP for an hour from the desk", words(out)[:200])
    ts = [token(s, "/staff.php", "name='lever'") for s in adm]
    n = num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Switchboard%'")
    together([lambda s=s, t=t: s.get("/staff.php", {"lever": "page:casino=off", "verf": t}) for s, t in zip(adm, ts)])
    check("closed this for now" in p1.get("/roulette.php")[2] and p2.get("/roulette.php")[0] == 200 and "name=" in p2.get("/roulette.php")[2], "one feature is shut for players and still opens for staff")
    check(num("SELECT COUNT(*) FROM stafflog WHERE action LIKE 'Switchboard%'") == n + 1, "pulled in four windows at once, written down once", sql("SELECT action FROM stafflog WHERE action LIKE 'Switchboard%'"))
    send(admin, "/staff.php", "name='lever'", {"lever": "page:casino=on"})
    for name in ("prowl", "convoy", "insider", "tenders"):
        send(admin, "/staff.php", "name='lever'", {"lever": f"page:{name}=off"})
        shut = p1.get(f"/{name}.php")
        send(admin, "/staff.php", "name='lever'", {"lever": f"page:{name}=on"})
        check(shut[0] == 503 and "closed this for now" in shut[2] and p1.get(f"/{name}.php")[0] == 200, f"{name}.php can be shut by itself, and opened", shut[0])
    send(admin, "/staff.php", "name='lever'", {"lever": "closed=on"})
    check(p1.get("/index.php")[0] == 200, "closing the game asks first")
    send(admin, "/staff.php", "name='lever'", {"lever": "closed=on", "sure": 1, "say": "Back at <b>nine</b>"})
    check("closed the chat" in p1.get("/chat.php?after=0&room=all&key=all")[2] and "closed the chat" not in p2.get("/chat.php?after=0&room=all&key=all")[2], "the chat's own requests stop for players too, not for staff")
    code, _, body = p1.get("/index.php")
    check(code == 503 and "Back at &lt;b&gt;nine" in body, "then players get the message", (code, words(body)[:200]))
    fresh = Session(srv.base)
    ok = fresh.login("player2", "playerpass2")[0]
    check(ok and fresh.get("/staff.php")[0] == 200 and "name='lever'" in admin.get("/staff.php")[2], "staff can still log in and work, and the owner can open it again")
    check("No new faces" in fresh.__class__(srv.base).get("/register.php")[2], "nobody signs up meanwhile")
    send(admin, "/staff.php", "name='lever'", {"lever": "closed=off"})
    check(p1.get("/index.php")[0] == 200, "open again")
    send(admin, "/staff.php", "name='lever'", {"lever": "signups=off", "sure": 1})
    check("No new faces" in Session(srv.base).get("/register.php")[2], "sign-ups can be shut alone")
    send(admin, "/staff.php", "name='lever'", {"lever": "signups=on"})
    check("No new faces" not in Session(srv.base).get("/register.php")[2], "and opened")


def names(srv, admin, p1):
    sql("UPDATE users SET money = 100000000, crystals = 100000 WHERE userid = 2")

    def rename(new):
        body = p1.get("/preferences.php?action=namechange")[2]
        t = re.search(r"<form\b(?:(?!</form>).)*name='newname'.*?</form>", body, re.S)
        v = re.search(r"name='verf' value='([^']+)'", t.group(0)).group(1) if t else ""
        p1.get("/preferences.php?action=namechange2", {"newname": new, "verf": v})
        return one("SELECT username FROM users WHERE userid = 2")
    bad = ["Admin", "Adm1n", "ADMlN", "A d m i n", "Moderator", "M0derator", "Staff", "Staff Tony", "GM_Tony", "Rnod", "Senior Mod", "Head of Staff", "Aadmiin"]
    got = [(n, r) for n in bad for r in [rename(n)] if r != "player1"]
    check(not got, "names that pass for staff are refused, look-alikes included", got)
    good = [n for n in ("Stafford", "Badminton", "Modesto", "Falstaff") if rename(n) != n]
    check(not good, "names that only look a little like it are fine", good)
    sql("UPDATE users SET username = 'player1' WHERE userid = 2")
    sql("UPDATE users SET username = 'Admin Bob' WHERE userid = 11")
    check("Admin Bob" in admin.get("/staff_names.php")[2] and one("SELECT username FROM users WHERE userid = 11") == "Admin Bob", "an old account with such a name is left alone, and listed for administrators")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 18936))) as srv:
        def login(name, password):
            s = Session(srv.base)
            ok = s.login(name, password)[0]
            s.get("/index.php")               # the first page after an update brings the database up to date
            return s, ok
        (p1, ok), (p2, _), (p3, _), (admin, _) = login("player1", "playerpass1"), login("player2", "playerpass2"), login("player3", "playerpass3"), login("admin", "adminpass1")
        check(ok, "player1 logs in")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        for i in range(11, 16):
            sql(f"CREATE TEMPORARY TABLE c SELECT * FROM users WHERE userid = 2; UPDATE c SET userid = {i}, username = 'extra{i}', login_name = 'extra{i}', email = 'extra{i}@example.test'; INSERT INTO users SELECT * FROM c; "
                f"CREATE TEMPORARY TABLE d SELECT * FROM userstats WHERE userid = 2; UPDATE d SET userid = {i}; INSERT INTO userstats SELECT * FROM d")
        more = [login("admin", "adminpass1")[0] for _ in range(4)]
        upgrade(srv, admin, p2)
        matrix(srv, admin, p2)
        powers(srv, admin, p2)
        limits(srv, admin, p2, more)
        cases(srv, admin, p1, p2, more)
        adm = trust(srv, admin, p1, p2, p3)
        hiring(srv, admin, p1, p2, p3, adm)
        benefits(srv, admin, p1, p2, p3)
        board(srv, admin, p1, p2, adm)
        names(srv, admin, p1)
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    bad = re.findall(r"PHP (?:Warning|Notice|Deprecated|Fatal|Parse)[^\n]*", log)
    check(bad == [], "no PHP warnings in the server's log", bad[:3])
    print("\nAll passed." if not failed else f"\n{failed} check(s) FAILED.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
