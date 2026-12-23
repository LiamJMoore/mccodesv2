#!/usr/bin/env python3
"""Staff pages (first half) and preferences, over HTTP: who may do what, forged and repeated requests, typed-in script.

    MCC_TEST_PORT=8819 python3 tests/v4/eng2.py
"""
import html
import os
import re
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "tools", "dev"))
from gamelib import Server, Session, sql as run_sql  # noqa: E402

failed = 0
BAD = "<script>alert(1)</script><img src=x onerror=alert(2)>"


def sql(query):
    """as the game does it: a column left out gets its empty value"""
    return run_sql("SET SESSION sql_mode = ''; " + query)


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:500]}"))
    failed += 0 if ok else 1


def one(query):
    rows = sql(query)
    return rows[0][0] if rows else None


def num(query):
    return int(float(one(query)))


def text(page):
    """what the page's own panel says, without the menus"""
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page.split("class='page'")[-1]))


def hidden(page, action):
    """every field of the form that posts to this address, as a browser would send it untouched"""
    for form in re.findall(r"<form\b.*?</form>", page, re.S | re.I):
        to = re.search(r"action=['\"]([^'\"]*)", form)
        if not to or html.unescape(to.group(1)) != action:
            continue
        out = {}
        for tag in re.findall(r"<input\b[^>]*>", form, re.S):
            name, value = re.search(r"name=['\"]([^'\"]+)", tag), re.search(r"value=(['\"])(.*?)\1", tag, re.S)
            if name and "type='checkbox'" not in tag:
                out[name.group(1)] = html.unescape(value.group(2)) if value else ""
        for name, value in re.findall(r"<textarea\b[^>]*name=['\"]([^'\"]+)['\"][^>]*>(.*?)</textarea>", form, re.S):
            out[name] = html.unescape(value.lstrip("\n"))
        for name, options in re.findall(r"<select\b[^>]*name=['\"]([^'\"]+)['\"][^>]*>(.*?)</select>", form, re.S):
            pick = re.search(r"<option value=['\"]([^'\"]*)['\"][^>]*selected", options) or re.search(r"<option value=['\"]([^'\"]*)", options)
            out[name] = html.unescape(pick.group(1)) if pick else ""
        return out
    return {}


def log_in(srv, who, password):
    s = Session(srv.base)
    if not s.login(who, password)[0]:
        raise RuntimeError(f"{who} could not log in")
    return s


def together(sessions, path, post, page):
    """every session loads the form, then all send it at the same moment"""
    ready = [dict(post, verf=hidden(s.get(page)[2], path.lstrip("/")).get("verf", "")) for s in sessions]
    gate, out = threading.Barrier(len(sessions)), []

    def go(s, data):
        gate.wait()
        out.append(s.get(path, data)[2])
    threads = [threading.Thread(target=go, args=pair) for pair in zip(sessions, ready)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def role(srv_id, *permissions):
    """give player2 (ID 3) one role with exactly these permissions"""
    sql("DELETE FROM users_roles WHERE userid = 3")
    sql("DELETE FROM staff_roles WHERE id = 90")
    sql("INSERT INTO staff_roles SET id = 90, name = 'Clerk'" + "".join(f", `{p}` = 1" for p in permissions))
    sql("INSERT INTO users_roles SET userid = 3, staff_role = 90")


# page and form fields => the permission it needs, and something in the database that must not move
SUBMITS = [
    ("/staff_roles.php?action=add", {"name": "Mine", "administrator": "1"}, "SELECT COUNT(*) FROM staff_roles"),
    ("/staff_roles.php?action=edit&id=90", {"name": "Clerk", "administrator": "1"}, "SELECT administrator FROM staff_roles WHERE id = 90"),
    ("/staff_roles.php?action=grant", {"user": "3", "role": "1"}, "SELECT COUNT(*) FROM users_roles"),
    ("/staff_roles.php?action=revoke", {"user": "1", "role": "1"}, "SELECT COUNT(*) FROM users_roles"),
    ("/staff_roles.php?action=remove&id=3", {"confirm": "1"}, "SELECT COUNT(*) FROM staff_roles"),
    ("/staff_users.php?action=newusersub", {"username": "Sneaky", "login_name": "Sneaky", "email": "s@example.test", "userpass": "x"}, "SELECT COUNT(*) FROM users"),
    ("/staff_users.php?action=editusersub", {"userid": "2", "money": "99999", "was_money": "0"}, "SELECT money FROM users WHERE userid = 2"),
    ("/staff_users.php?action=deluser&step=3", {"userid": "4", "yesorno": "Yes"}, "SELECT COUNT(*) FROM users"),
    ("/staff_users.php?action=creditsub", {"user": "2", "money": "777", "crystals": "0"}, "SELECT money FROM users WHERE userid = 2"),
    ("/staff_users.php?action=masscreditsub", {"money": "777", "crystals": "0"}, "SELECT SUM(money) FROM users"),
    ("/staff_users.php?action=forcelogout", {"userid": "2"}, "SELECT force_logout FROM users WHERE userid = 2"),
    ("/staff_punit.php?action=fedsub", {"user": "2", "days": "3", "reason": "because"}, "SELECT COUNT(*) FROM fedjail"),
    ("/staff_punit.php?action=mailsub", {"user": "2", "days": "3", "reason": "because"}, "SELECT mailban FROM users WHERE userid = 2"),
    ("/staff_punit.php?action=forumsub", {"user": "2", "days": "3", "reason": "because"}, "SELECT forumban FROM users WHERE userid = 2"),
    ("/staff_special.php?action=subnews", {"newspaper": "Mine now"}, "SELECT MD5(content) FROM papercontent"),
    ("/staff_special.php?action=givedpsub", {"user": "2", "type": "12"}, "SELECT donatordays FROM users WHERE userid = 2"),
    ("/staff_special.php?action=massmailer", {"text": "Hello", "recipients": "all"}, "SELECT COUNT(*) FROM mail"),
    ("/staff_gangs.php?action=gcredit", {"gang": "70", "money": "777", "crystals": "0", "reason": "because"}, "SELECT gangMONEY FROM gangs WHERE gangID = 70"),
    ("/staff_gangs.php?action=gwardelete", {"war": "70"}, "SELECT COUNT(*) FROM gangwars"),
    ("/staff_gangs.php?action=gedit_finances&gang=70", {"money": "777", "reason": "because"}, "SELECT gangMONEY FROM gangs WHERE gangID = 70"),
    ("/staff_forums.php?action=addforum", {"name": "Mine", "desc": "Mine", "auth": "public"}, "SELECT COUNT(*) FROM forum_forums"),
    ("/staff_forums.php?action=delforum", {"forum": "70", "forum2": "71"}, "SELECT COUNT(*) FROM forum_forums"),
    ("/staff_polls.php?action=startpoll", {"question": "Mine", "choice1": "a", "choice2": "b", "hidden": "0"}, "SELECT COUNT(*) FROM polls"),
    ("/staff_polls.php?action=endpoll", {"poll": "70"}, "SELECT active FROM polls WHERE id = 70"),
    ("/staff_logs.php?action=cron-fails", {"id": "70"}, "SELECT handled FROM logs_cron_fails WHERE id = 70"),
    ("/staff.php?action=basicset", {"game_name": "Mine"}, "SELECT conf_value FROM settings WHERE conf_name = 'game_name'"),
    ("/staff.php?action=announce", {"text": "Mine"}, "SELECT COUNT(*) FROM announcements"),
    ("/staffnotes.php", {"ID": "2", "staffnotes": "Mine"}, "SELECT MD5(staffnotes) FROM users WHERE userid = 2"),
    ("/jailuser.php", {"user": "2", "days": "3", "reason": "because"}, "SELECT COUNT(*) FROM fedjail"),
    ("/mailban.php", {"user": "2", "days": "3", "reason": "because"}, "SELECT mailban FROM users WHERE userid = 2"),
]


def set_up():
    sql("DELETE FROM v4_staff_once")
    sql("UPDATE users SET money = 1000, crystals = 10, bankmoney = -1, mailban = 0, forumban = 0, fedjail = 0, force_logout = 0, donatordays = 0, new_mail = 0 WHERE userid IN (2, 3, 4)")
    sql("DELETE FROM fedjail")
    sql(f"INSERT INTO gangs SET gangID = 70, gangNAME = 'Test Mob', gangDESC = '{BAD}', gangPREF = 'TM', gangSUFF = '', gangMONEY = 5000, gangCRYSTALS = 9, gangRESPECT = 100, gangPRESIDENT = 2, gangVICEPRES = 0, gangCAPACITY = 5, gangAMENT = '{BAD}'")
    sql("INSERT INTO gangs SET gangID = 71, gangNAME = 'Other Lot', gangDESC = 'x', gangPREF = 'OL', gangSUFF = '', gangRESPECT = 100, gangPRESIDENT = 4, gangVICEPRES = 0, gangCAPACITY = 5, gangAMENT = ''")
    sql("UPDATE users SET gang = 70 WHERE userid = 2")
    sql("UPDATE users SET gang = 71 WHERE userid = 4")
    sql("INSERT INTO gangwars SET warID = 70, warDECLARER = 70, warDECLARED = 71, warTIME = UNIX_TIMESTAMP()")
    for i, name in ((70, "First Room"), (71, "Second Room")):
        sql(f"INSERT INTO forum_forums SET ff_id = {i}, ff_name = '{name}', ff_desc = '{BAD}', ff_auth = 'public', ff_lp_poster_name = 'N/A', ff_lp_t_name = 'N/A'")
    sql("INSERT INTO forum_forums SET ff_id = 72, ff_name = 'Mob Room', ff_desc = 'x', ff_auth = 'gang', ff_owner = 70, ff_lp_poster_name = 'N/A', ff_lp_t_name = 'N/A'")
    sql("INSERT INTO forum_topics SET ft_id = 70, ft_forum_id = 70, ft_name = 'Topic', ft_desc = '', ft_posts = 1, ft_owner_id = 2, ft_owner_name = 'player1', ft_start_time = 1, ft_last_id = 2, ft_last_name = 'player1', ft_last_time = 1")
    sql("INSERT INTO forum_posts SET fp_id = 70, fp_topic_id = 70, fp_forum_id = 70, fp_poster_id = 2, fp_poster_name = 'player1', fp_time = 5, fp_subject = '', fp_text = 'Hi'")
    sql(f"INSERT INTO mail SET mail_read = 0, mail_from = 2, mail_to = 4, mail_time = UNIX_TIMESTAMP(), mail_subject = 'Hi {BAD}', mail_text = 'Body {BAD}'")
    sql(f"INSERT INTO oclogs SET oclID = 70, oclOC = 1, oclGANG = 70, oclLOG = 'Secret {BAD}', oclRESULT = 'success', oclMONEY = 100, ocCRIMEN = 'Heist', ocTIME = UNIX_TIMESTAMP()")
    sql(f"INSERT INTO polls SET id = 70, active = '1', question = 'Best {BAD}', choice1 = 'A', choice2 = 'B', hidden = 0")
    sql(f"INSERT INTO logs_cron_fails SET id = 70, cron = 'day', method = 'run', message = 'bad {BAD}', time_started = NOW(), time_logged = NOW(), handled = 0")
    sql(f"INSERT INTO stafflog SET user = 1, time = UNIX_TIMESTAMP(), action = 'Did {BAD}', ip = '127.0.0.1'")
    for table in ("cashxferlogs", "crystalxferlogs", "bankxferlogs"):
        sql(f"INSERT INTO {table} SET cxFROM = 2, cxTO = 4, cxAMOUNT = 500, cxTIME = UNIX_TIMESTAMP(), cxFROMIP = '127.0.0.1', cxTOIP = '127.0.0.1'")
    if num("SELECT COUNT(*) FROM papercontent") == 0:
        sql("INSERT INTO papercontent SET content = 'Old news'")


def refusals(srv):
    admin, clerk, player = log_in(srv, "admin", "adminpass1"), log_in(srv, "player2", "playerpass2"), log_in(srv, "player1", "playerpass1")
    # a member of staff whose role holds nothing: every submit, sent straight at the server with a real token
    role(srv, "use_staff_forums")
    moved = []
    for path, post, watch in SUBMITS:
        before = one(watch)
        token = re.search(r"name='verf' value='([^']+)'", clerk.get("/staff.php")[2])
        clerk.get(path, dict(post, verf=token.group(1) if token else ""))
        player.get(path, post)
        if one(watch) != before:
            moved.append(path)
    check(not moved, f"{len(SUBMITS)} staff actions change nothing for a player, or for staff whose role does not cover them", moved)
    # the same with an administrator's login but no token, and with a wrong one: a page elsewhere cannot use their login
    for word, extra in (("no token", {}), ("a made-up token", {"verf": "abc123"})):
        moved = []
        for path, post, watch in SUBMITS:
            before = one(watch)
            admin.get(path, dict(post, **extra))
            if one(watch) != before:
                moved.append(path)
        check(not moved, f"with {word}, not even an administrator's request changes anything", moved)
    moved = []
    for path, post, watch in SUBMITS:
        before = one(watch)
        admin.get(path + ("&" if "?" in path else "?") + urllib.parse.urlencode(post))
        if one(watch) != before:
            moved.append(path)
    check(not moved, "following a link to any of them changes nothing", moved)


def roles(srv):
    clerk, admin = log_in(srv, "player2", "playerpass2"), log_in(srv, "admin", "adminpass1")
    role(srv, "manage_roles", "manage_staff", "manage_users", "manage_punishments", "view_logs")
    page = clerk.get("/staff_roles.php?action=grant")[2]
    check("Administrator</option>" not in page, "staff who hand out roles are not offered one above their own")
    clerk.form("/staff_roles.php?action=grant", {"user": "3", "role": "1"}, "/staff_roles.php?action=grant")
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 3 AND staff_role = 1") == 0, "and cannot make themselves an administrator by sending it anyway")
    clerk.form("/staff_roles.php?action=edit&id=90", {"name": "Clerk", "manage_roles": "1", "administrator": "1", "mass_mail": "1"}, "/staff_roles.php?action=edit&id=90")
    r = sql("SELECT administrator, mass_mail FROM staff_roles WHERE id = 90")[0]
    check(r == ["0", "0"], "nor add to their own role a permission they do not hold", r)
    clerk.form("/staff_roles.php?action=add", {"name": "Boss", "administrator": "1"}, "/staff_roles.php?action=add")
    check(num("SELECT COUNT(*) FROM staff_roles WHERE administrator = 1") == 1, "nor make a new role that holds more than theirs")
    clerk.form("/staff_roles.php?action=revoke", {"user": "1", "role": "1"}, "/staff_roles.php?action=revoke")
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 1") == 1, "nor take the administrator's role away")
    admin.form("/staff_roles.php?action=revoke", {"user": "1", "role": "1"}, "/staff_roles.php?action=revoke")
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 1") == 1, "the last administrator cannot be removed, not even by themselves")
    # their other powers stop at the administrator too
    page = clerk.form("/staff_users.php?action=edituserform", {"user": "1"}, "/staff_users.php?action=edituser")[0][2]
    check("name='was_money'" not in page, "a lower role cannot open an administrator's account to edit")
    for path, post, page in (("/staff_users.php?action=deluser&step=2", {"user": "1"}, "/staff_users.php?action=deluser"), ("/staff_users.php?action=forcelogout", {"userid": "1"}, "/staff_users.php?action=forcelogout"),
                             ("/staff_punit.php?action=fedsub", {"user": "1", "days": "5", "reason": "coup"}, "/staff_punit.php?action=fedform"), ("/jailuser.php", {"user": "1", "days": "5", "reason": "a coup"}, "/jailuser.php"),
                             ("/mailban.php", {"user": "1", "days": "5", "reason": "a coup"}, "/mailban.php"), ("/staffnotes.php", {"ID": "1", "staffnotes": "Bad boss"}, "/staffnotes.php?ID=1")):
        clerk.form(path, post, page)
    a = sql("SELECT COUNT(*), SUM(fedjail), SUM(mailban), SUM(force_logout), SUM(staffnotes = 'Bad boss') FROM users WHERE userid = 1")[0]
    check(a == ["1", "0", "0", "0", "0"], "nor delete, log out, jail, mail-ban or annotate them", a)
    # the administrator can do the honest version
    admin.form("/staff_roles.php?action=add", {"name": "Poll keeper", "manage_polls": "1"}, "/staff_roles.php?action=add")
    made = one("SELECT id FROM staff_roles WHERE name = 'Poll keeper' AND manage_polls = 1 AND administrator = 0")
    check(made is not None, "an administrator can make a role")
    admin.form("/staff_roles.php?action=grant", {"user": "player3", "role": made or "0"}, "/staff_roles.php?action=grant")
    check(num(f"SELECT COUNT(*) FROM users_roles WHERE userid = 4 AND staff_role = {made or 0}") == 1, "and grant it by the player's name")
    body = log_in(srv, "player3", "playerpass3").form("/staff_polls.php?action=startpoll", {"question": "Tea?", "choice1": "Yes", "choice2": "No", "hidden": "1' OR '1"}, "/staff_polls.php?action=spoll")[0][2]
    check(one("SELECT hidden FROM polls WHERE question = 'Tea?'") == "0", "whoever holds manage_polls can start a poll, and SQL in the hidden field is just a wrong answer", text(body))
    admin.form("/staff_roles.php?action=revoke", {"user": "4", "role": made or "0"}, "/staff_roles.php?action=revoke")
    check(num("SELECT COUNT(*) FROM users_roles WHERE userid = 4") == 0, "and it can be revoked")
    j = admin.get("/staff_api.php?get=user-roles&id=1")[2]
    role(srv, "view_logs")
    check('"Administrator"' in j and clerk.get("/staff_api.php?get=user-roles&id=1")[0] == 403, "the role lookup answers staff who manage roles, and nobody else", j[:200])


def editing(srv):
    admin, player = log_in(srv, "admin", "adminpass1"), log_in(srv, "player1", "playerpass1")
    sql("UPDATE users SET money = 1000, crystals = 10, bankmoney = -1, duties = '' WHERE userid = 2")
    open_it = lambda: hidden(admin.form("/staff_users.php?action=edituserform", {"user": "player1"}, "/staff_users.php?action=edituser")[0][2], "staff_users.php?action=editusersub")
    f = open_it()
    check(f.get("money") == "1000" and "userpass" not in "".join(f), "the account opens by name, and shows no password", f)
    sql("UPDATE users SET money = 7777 WHERE userid = 2")            # they win something while the form is open
    sql("UPDATE userstats SET strength = 123 WHERE userid = 2")
    admin.get("/staff_users.php?action=editusersub", dict(f, crystals="55"))
    r = sql("SELECT money, crystals, bankmoney, strength FROM users INNER JOIN userstats USING (userid) WHERE users.userid = 2")[0]
    check(r[:3] == ["7777", "55", "-1"] and float(r[3]) == 123, "saving writes only the field that was changed: money and stats won meanwhile stay, and no bank account is opened", r)
    f = open_it()
    sql("UPDATE users SET money = 8888 WHERE userid = 2")
    body = admin.get("/staff_users.php?action=editusersub", dict(f, money="5"))[2]
    check(num("SELECT money FROM users WHERE userid = 2") == 8888, "changing a figure the game has changed meanwhile is refused", text(body))
    check("crystals 10" in one("SELECT action FROM stafflog WHERE action LIKE '%player1%' ORDER BY id DESC LIMIT 1"), "the edit is in the staff log with the field it changed")
    # gangs: the same rule
    sql("UPDATE gangs SET gangMONEY = 5000 WHERE gangID = 70")
    at = "/staff_gangs.php?action=gedit_finances&gang=70"
    g = hidden(admin.get(at)[2], at[1:])
    sql("UPDATE gangs SET gangMONEY = 6000 WHERE gangID = 70")
    admin.get(at, dict(g, respect="150", reason="prize"))
    r = sql("SELECT gangMONEY, gangRESPECT, gangCRYSTALS FROM gangs WHERE gangID = 70")[0]
    check(r == ["6000", "150", "9"], "editing a gang leaves alone what changed while the form was open", r)
    at = "/staff_gangs.php?action=gedit_staff&gang=70"
    admin.get(at, dict(hidden(admin.get(at)[2], at[1:]), president="4", reason="coup"))
    check(one("SELECT gangPRESIDENT FROM gangs WHERE gangID = 70") == "2", "a gang's president has to be one of its members")
    admin.form("/staffnotes.php", {"ID": "2", "staffnotes": "Watch " + BAD}, "/viewuser.php?u=2")
    r = sql("SELECT staffnotes, (SELECT COUNT(*) FROM staffnotelogs WHERE snCHANGED = 2) FROM users WHERE userid = 2")[0]
    check(r[0].startswith("Watch") and "<" not in r[0] and r[1] == "1", "staff notes save from a profile, without markup, and are logged", r)
    check(player.get("/staffnotes.php?ID=2")[2].find("Watch") < 0, "a player cannot read the notes about them")


def once_only(srv):
    many = [log_in(srv, "admin", "adminpass1") for _ in range(4)]
    before, people = num("SELECT SUM(money) FROM users"), num("SELECT COUNT(*) FROM users")
    together(many, "/staff_users.php?action=masscreditsub", {"money": "321", "crystals": "0"}, "/staff_users.php?action=masscredit")
    got = num("SELECT SUM(money) FROM users") - before
    check(got == 321 * people, "a mass payment sent from four logins at once is paid once", got)
    rows = num("SELECT COUNT(*) FROM v3_ledger WHERE delta = 321")
    check(rows == people, "and everybody has one line for it in the ledger", rows)
    for what, path, page, post, watch, by in (
            ("a credit to a player", "/staff_users.php?action=creditsub", "/staff_users.php?action=creditform", {"user": "2", "money": "654", "crystals": "0"}, "SELECT money FROM users WHERE userid = 2", 654),
            ("a credit to a gang", "/staff_gangs.php?action=gcredit", "/staff_gangs.php?action=gcredit", {"gang": "70", "money": "654", "crystals": "0", "reason": "prize"}, "SELECT gangMONEY FROM gangs WHERE gangID = 70", 654),
            ("a store pack", "/staff_special.php?action=givedpsub", "/staff_special.php?action=givedpform", {"user": "2", "type": "1"}, "SELECT crystals FROM users WHERE userid = 2", 50),
            ("a mass mail", "/staff_special.php?action=massmailer", "/staff_special.php?action=massmailer", {"text": "Maintenance tonight", "recipients": "all"}, "SELECT COUNT(*) FROM mail WHERE mail_text = 'Maintenance tonight'", num("SELECT COUNT(*) FROM users WHERE user_level > 0")),
            ("a new forum", "/staff_forums.php?action=addforum", "/staff_forums.php?action=addforum", {"name": "Third Room", "desc": "Talk", "auth": "public"}, "SELECT COUNT(*) FROM forum_forums", 1),
            ("a poll", "/staff_polls.php?action=startpoll", "/staff_polls.php?action=spoll", {"question": "Rain?", "choice1": "Yes", "choice2": "No", "hidden": "0"}, "SELECT COUNT(*) FROM polls WHERE question = 'Rain?'", 1),
            ("a federal jailing", "/staff_punit.php?action=fedsub", "/staff_punit.php?action=fedform", {"user": "4", "days": "5", "reason": "testing"}, "SELECT COUNT(*) FROM fedjail WHERE fed_userid = 4", 1)):
        before = num(watch)
        out = together(many, path, post, page)
        check(num(watch) - before == by, f"{what} sent from four logins at once happens once", (num(watch) - before, text(out[0])[:300]))
    bad = [r[0] for r in sql("SELECT action FROM stafflog WHERE action LIKE '%654%' OR action LIKE '%mass mail%' OR action LIKE '%Third Room%' OR action LIKE '%from the store%'")]
    check(len(bad) == 5, "each of them has exactly one line in the staff log", bad)
    s = many[0]
    body = s.form("/staff_special.php?action=givedpsub", {"user": "99999", "type": "1"}, "/staff_special.php?action=givedpform")[0][2]
    check("no such player" in body, "a pack for somebody who does not exist is refused")
    was = [int(x) for x in sql("SELECT crystals, donatordays, money, (SELECT IQ FROM userstats WHERE userid = 2) FROM users WHERE userid = 2")[0]]
    body = s.form("/staff_special.php?action=givedpsub", {"user": "2", "type": "12"}, "/staff_special.php?action=givedpform")[0][2]
    now = [int(x) for x in sql("SELECT crystals, donatordays, money, (SELECT IQ FROM userstats WHERE userid = 2) FROM users WHERE userid = 2")[0]]
    check("was given High Table" in body and now[0] - was[0] == 150 and now[1] >= 30 and one("SELECT value FROM v3_perks WHERE userid = 2 AND perk = 'member'") == "3", "a store pack gives what the store sells under that name", (was, now, text(body)[:300]))
    check(now[2:] == was[2:], "and no cash or IQ, which the store does not sell", (was, now))
    s.form("/staff_punit.php?action=unfedsub", {"user": "4"}, "/staff_punit.php?action=unfedform")
    check(sql("SELECT fedjail FROM users WHERE userid = 4")[0] == ["0"] and num("SELECT COUNT(*) FROM fedjail WHERE fed_userid = 4") == 0, "letting them out again works")
    for path, col in (("/mailban.php", "mailban"), ("/staff_punit.php?action=mailsub", "mailban"), ("/staff_punit.php?action=forumsub", "forumban")):
        sql(f"UPDATE users SET {col} = 0 WHERE userid = 4")
        s.form(path, {"user": "player3", "days": "2", "reason": "rude <script>x</script>"}, path.replace("sub", "form"))
        check(num(f"SELECT {col} FROM users WHERE userid = 4") == 2, f"{path} bans")
    check("<script" not in one("SELECT mb_reason FROM users WHERE userid = 4"), "with the reason stored as plain words")
    sql("UPDATE users SET mailban = 0, forumban = 0 WHERE userid = 4")


def pages(srv):
    admin = log_in(srv, "admin", "adminpass1")
    raw, broken, heavy = [], [], []
    for page in ["staff.php"] + [f"staff_logs.php?action={a}" for a in ("atklogs", "itmlogs", "cashlogs", "cryslogs", "banklogs", "maillogs", "stafflogs", "cron-fails")] + [
            "staff_gangs.php?action=gwar", "staff_gangs.php?action=gedit&gang=70", "staff_gangs.php?action=gedit_name&gang=70", "staff_gangs.php?action=gedit_ament&gang=70", "staff_gangs.php?action=gedit_crime&gang=70", "staff_gangs.php?action=gedit_capacity&gang=70",
            "staff_gangs.php?action=gedit_prefix&gang=70", "staff_forums.php?action=editforum&id=70", "staff_forums.php?action=delforum", "staff_polls.php?action=endpoll", "staffnotes.php?ID=2", "staff_users.php?action=reportsview", "staff_roles.php",
            "staff_punit.php?action=fedeform", "staff_punit.php?action=unforumform", "staff_punit.php?action=ipform", "staff_special.php?action=editnews", "oclog.php?ID=70", "preferences.php"]:
        code, _, body = admin.get("/" + page)
        if "<script>alert" in body or "<img src=x" in body:
            raw.append(page)
        if code != 200 or "Warning:" in body or "Fatal error" in body or "went wrong" in text(body) and "cron" not in page and "oclog" not in page:
            broken.append((page, code))
        q = re.search(r"(\d+) queries", body)
        if q and int(q.group(1)) > 25:
            heavy.append((page, q.group(1)))
    body = admin.form("/staff_gangs.php?action=grecord", {"gang": "70", "reason": "why " + BAD}, "/staff_gangs.php?action=grecord")[0][2]
    if "<script>alert" in body or "<img src=x" in body or "Test Mob" not in body:
        raw.append("gang record")
    code, headers, body = log_in(srv, "player3", "playerpass3").get("/dlarchive.php?a=inbox")
    if "<script" in body or "<img" in body or "Body" not in body:
        raw.append("mail archive")
    check(not raw, "script typed into names, notes, mail, gangs, forums, polls and logs comes out as words on every page", raw)
    check(not broken, "every page opens cleanly", broken)
    check(not heavy, "none needs more than 25 queries", heavy)
    # numbers in the address reach the database as numbers
    n = num("SELECT COUNT(*) FROM stafflog")
    codes = [admin.get("/staff_logs.php?" + q.replace(" ", "+"))[0] for q in ("action=stafflogs&st=0;DROP TABLE stafflog", "action=atklogs&st=-1 UNION SELECT 1", "action=cashlogs&st=99999999999999999999")]
    check(codes == [200] * 3 and num("SELECT COUNT(*) FROM stafflog") >= n, "SQL and nonsense in a page number does nothing", codes)
    admin.form("/staff_logs.php?action=cron-fails", {"id": "70 OR 1=1"}, "/staff_logs.php?action=cron-fails")
    admin.form("/staff_logs.php?action=cron-fails", {"id": "70"}, "/staff_logs.php?action=cron-fails")
    check(one("SELECT handled FROM logs_cron_fails WHERE id = 70") == "1", "a failed job can be marked as handled")
    admin.form("/staff_forums.php?action=delforum", {"forum": "72", "forum2": "71"}, "/staff_forums.php?action=delforum")
    check(num("SELECT COUNT(*) FROM forum_forums WHERE ff_id = 72") == 1, "a gang's own forum cannot be deleted from here")
    admin.form("/staff_forums.php?action=delforum", {"forum": "70", "forum2": "71"}, "/staff_forums.php?action=delforum")
    r = sql("SELECT (SELECT COUNT(*) FROM forum_forums WHERE ff_id = 70), ff_posts, ff_topics, ff_lp_t_name FROM forum_forums WHERE ff_id = 71")[0]
    check(r == ["0", "1", "1", "Topic"], "deleting a forum moves its posts and recounts the other", r)
    admin.form("/staff_polls.php?action=endpoll", {"poll": "70"}, "/staff_polls.php?action=endpoll")
    check(one("SELECT active FROM polls WHERE id = 70") == "0", "a poll can be ended")
    admin.form("/staff_gangs.php?action=gwardelete", {"war": "70"}, "/staff_gangs.php?action=gwar")
    check(num("SELECT COUNT(*) FROM gangwars WHERE warID = 70") == 0, "a war can be called off")
    at = "/staff_special.php?action=subnews"
    f = hidden(admin.get("/staff_special.php?action=editnews")[2], at[1:])
    sql("UPDATE papercontent SET content = 'Somebody else wrote this'")
    admin.get(at, dict(f, newspaper="Mine"))
    check(one("SELECT content FROM papercontent") == "Somebody else wrote this", "the newspaper is not saved over another editor's version unseen")
    f = hidden(admin.get("/staff_special.php?action=editnews")[2], at[1:])
    admin.get(at, dict(f, newspaper="Fresh " + BAD))
    check(one("SELECT content FROM papercontent") == "Fresh alert(1)", "and is stored without markup")
    own, other = log_in(srv, "player1", "playerpass1").get("/oclog.php?ID=70")[2], log_in(srv, "player3", "playerpass3").get("/oclog.php?ID=70")[2]
    check("Secret" in own and "Secret" not in other, "a gang's crime report opens for its members and not for a rival")


def preferences(srv):
    s, rival = log_in(srv, "player1", "playerpass1"), log_in(srv, "player2", "playerpass2")
    p = "/preferences.php?action="
    was = one("SELECT userpass FROM users WHERE userid = 2")
    s.form(p + "passchange2", {"oldpw": "wrong", "newpw": "newpass99", "newpw2": "newpass99"}, p + "passchange")
    s.form(p + "passchange2", {"oldpw": "playerpass1", "newpw": "newpass99", "newpw2": "different"}, p + "passchange")
    s.form(p + "passchange2", {"oldpw": "playerpass1", "newpw": "abc", "newpw2": "abc"}, p + "passchange")
    s.get(p + "passchange2", {"oldpw": "playerpass1", "newpw": "newpass99", "newpw2": "newpass99"})
    check(one("SELECT userpass FROM users WHERE userid = 2") == was, "the password stays with a wrong current one, two that differ, one too short, or no token")
    s.form(p + "passchange2", {"oldpw": "playerpass1", "newpw": "new\\pass'99", "newpw2": "new\\pass'99"}, p + "passchange")
    check(one("SELECT userpass FROM users WHERE userid = 2") != was and "Preferences" in s.get("/preferences.php")[2], "with the right one it changes, and you stay logged in")
    s.form(p + "passchange2", {"oldpw": "new\\pass'99", "newpw": "playerpass1", "newpw2": "playerpass1"}, p + "passchange")
    check(Session(srv.base).login("player1", "playerpass1")[0], "the new password (one with a quote and a backslash too) is accepted, and the last one set logs in")
    mail = one("SELECT email FROM users WHERE userid = 2")
    s.form(p + "emailchange2", {"oldpw": "wrong", "email": "mine@example.test"}, p + "emailchange")
    s.form(p + "emailchange2", {"oldpw": "playerpass1", "email": "not an address"}, p + "emailchange")
    s.form(p + "emailchange2", {"oldpw": "playerpass1", "email": one("SELECT email FROM users WHERE userid = 3")}, p + "emailchange")
    check(one("SELECT email FROM users WHERE userid = 2") == mail, "the email stays with a wrong password, a bad address, or somebody else's")
    s.form(p + "emailchange2", {"oldpw": "playerpass1", "email": "mine@example.test"}, p + "emailchange")
    check(one("SELECT email FROM users WHERE userid = 2") == "mine@example.test", "and changes with the right one")
    g = one("SELECT gender FROM users WHERE userid = 2")
    s.get(p + "sexchange2")
    check(one("SELECT gender FROM users WHERE userid = 2") == g, "a link cannot change your gender")
    to = "Female" if g == "Male" else "Male"
    s.form(p + "sexchange2", {"to": to}, p + "sexchange")
    check(one("SELECT gender FROM users WHERE userid = 2") == to, "the form does")
    for bad in ("ab", BAD, "x' OR '1'='1", "admin", "a" * 40):
        s.form(p + "namechange2", {"newname": bad}, p + "namechange")
    check(one("SELECT username FROM users WHERE userid = 2") == "player1", "a name that is too short, too long, taken, or not a name is refused")
    ready = [(x, hidden(x.get(p + "namechange")[2], (p + "namechange2")[1:])) for x in (s, rival)]
    gate = threading.Barrier(2)

    def take(x, f):
        gate.wait()
        x.get(p + "namechange2", dict(f, newname="Sal Fontana"))
    threads = [threading.Thread(target=take, args=r) for r in ready]
    [t.start() for t in threads]
    [t.join() for t in threads]
    check(num("SELECT COUNT(*) FROM users WHERE username = 'Sal Fontana'") == 1, "two players taking the same name at once: one gets it")
    sql("UPDATE users SET username = CONCAT('player', userid - 1) WHERE userid IN (2, 3)")
    # the server must not be sent to look at itself or at the network behind it; none of these leaves this machine
    started = time.time()
    for bad in ("javascript:alert(1)", "http://127.0.0.1/a.png", "https://127.0.0.1/a.png", "https://localhost/a.png", "https://169.254.169.254/latest/meta-data", "https://10.0.0.1/a.png", "https://127.0.0.1:8819/", "file:///etc/passwd", "https://[::1]/a.png", "https://x' onerror='alert(1)"):
        s.form(p + "picchange2", {"newpic": bad}, p + "picchange")
        s.form(p + "forumchange2", {"forums_avatar": bad, "forums_signature": "x"}, p + "forumchange")
    r = sql("SELECT display_pic, forums_avatar FROM users WHERE userid = 2")[0]
    check(r == ["", ""] and time.time() - started < 15, "a picture address that points inside the server's own network, or is not a web address, is refused", r)
    s.form(p + "forumchange2", {"forums_avatar": "", "forums_signature": "Sig " + BAD}, p + "forumchange")
    check(one("SELECT forums_signature FROM users WHERE userid = 2") == "Sig alert(1)", "a signature is stored without markup")
    sql("UPDATE users SET display_pic = '\\' onerror=\\'alert(1)' WHERE userid = 2")
    check("onerror='alert" not in s.get(p + "picchange")[2], "an old picture address cannot break out of the form")
    sql("UPDATE users SET display_pic = '', forums_signature = '' WHERE userid = 2")


def registering(srv):
    def ask(page, field, value, ajax=True, method="POST"):
        req = urllib.request.Request(srv.base + "/" + page, data=urllib.parse.urlencode({field: value}).encode() if method == "POST" else None, headers={"X-Requested-With": "XMLHttpRequest"} if ajax else {})
        try:
            return urllib.request.urlopen(req, timeout=20).read().decode("latin-1")
        except urllib.error.HTTPError as e:
            return f"{e.code}"
    check("Taken" in ask("checkun.php", "username", "player1") and "Valid<" in ask("checkun.php", "username", "Nobody Yet"), "the register page is told when a name is taken")
    check("In Use" in ask("checkem.php", "email", "mine@example.test") and "Bad Format" in ask("checkem.php", "email", "nope"), "and when an email is in use or wrong")
    check("Valid<" in ask("checkun.php", "username", "x' OR '1'='1"), "SQL in a name is only a name")
    words = [re.sub("<[^>]+>", "", ask("check.php", "password", w)) for w in ("abc", "abcdefgh", "Abcde12345!?xyzQWER#$%")]
    check([w.split()[-1] for w in words] == ["Weak", "Moderate", "Excellent"], "and how strong a password is", words)
    check(ask("checkun.php", "username", "player1", ajax=False) == "400" and ask("check.php", "", "", method="GET") == "400", "other requests are turned away")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8819))) as srv:
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        first = log_in(srv, "player1", "playerpass1")      # the first page a player loads brings the database up to date
        first.get("/index.php")
        set_up()
        for part in (refusals, roles, editing, once_only, pages, preferences, registering):
            part(srv)
    sql("UPDATE cron_times SET last_run = NOW()")
    print("\nAll staff checks passed." if not failed else f"\n{failed} staff check(s) FAILED")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
