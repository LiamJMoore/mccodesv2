#!/usr/bin/env python3
"""Night work and films: contracts under a working name from the envelope to the kerb, the target's side, clues and unmasking; then films played to visitors, and all that must never be in one."""
import json
import os
import re
import subprocess
import sys
import threading
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def php(code):
    """run something inside the game, as player1 (2) unless it says otherwise. What it returns comes back as JSON"""
    head = "$MCC_BOOT='public';$_SERVER['SCRIPT_NAME']='/x.php';require 'engine/boot.php';global $db,$ir,$userid;schema_behind()&&schema_upgrade();$be=function(int $u){global $db,$ir,$userid;$userid=$u;$ir=$db->row('SELECT * FROM users WHERE userid=?',[$u]);};$be(2);" \
           "$apart=function(){global $db;foreach([1,2,3,4] as $u)$db->exec('UPDATE users SET lastip=?,lastip_login=?,lastip_signup=? WHERE userid=?',[\"10.0.$u.1\",\"10.0.$u.1\",\"10.0.$u.1\",$u]);$db->exec('DELETE FROM v4_marks');};$apart();"
    p = subprocess.run(["php", "-r", head + "$r=(function()use($be,$apart){global $db,$ir,$userid;" + code + "})();echo \"\\n@@\",json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE);"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    if "@@" not in p.stdout:
        raise RuntimeError((p.stdout + p.stderr)[-900:])
    return json.loads(p.stdout.rsplit("@@", 1)[1])


def act(s, page="nightwork.php", **post):
    _, _, b = s.get("/" + page)
    m = re.search(r"name='tk' value='([^']+)'", b)
    return s.get("/" + page, {"tk": m.group(1) if m else TK[0], **post})[2]


TK = [""]


def many(s, page, post, n=6):
    """the same post sent n times at once"""
    out = []
    t = [threading.Thread(target=lambda: out.append(s.get("/" + page, post)[2])) for _ in range(n)]
    [x.start() for x in t]
    [x.join() for x in t]
    return out


def money(u=2):
    return int(one(f"SELECT money FROM users WHERE userid = {u}"))


def fresh():
    for t in ("names", "players", "jobs", "clues", "found", "said"):
        sql(f"DELETE FROM v4_nw_{t}")
    sql("DELETE FROM events")
    sql("DELETE FROM v3_ledger")
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")      # the clock is moved by hand here
    sql("UPDATE users SET level = 20, energy = 100, maxenergy = 100, hp = 1000, maxhp = 1000, money = 1000000, hospital = 0, jail = 0, gang = 0, location = 1, signedup = UNIX_TIMESTAMP() - 8640000, laston = UNIX_TIMESTAMP(), attacking = 0 WHERE userid IN (1, 2, 3, 4)")
    sql("UPDATE userstats SET strength = 500, agility = 500, guard = 500 WHERE userid IN (2, 3, 4)")


NAME = "$n=nw_deal($userid,0)[0]; $e=nw_put_on($userid,$n,1,1,0); if($e!==null) throw new Exception($e);"


# ---------------------------------------------------------------- the city's own work

def work(srv, s):
    fresh()
    sql("UPDATE users SET level = 9 WHERE userid = 2")
    b = s.get("/nightwork.php")[2]
    check("Come back at level 10" in b and "Go by that name" not in b, "a newcomer is told when to come back")
    sql("UPDATE users SET level = 20 WHERE userid = 2")
    b = s.get("/nightwork.php")[2]
    names = re.findall(r"name='name' value='([^']+)'", b)
    TK[0] = re.search(r"name='tk' value='([^']+)'", b).group(1)
    check(len(names) == 3, "three names are offered", names)
    check(one("SELECT COUNT(*) FROM v4_nw_names") == "0" and "Somebody else goes by that" in act(s, do="name", name="<b>Me</b>", card=1, mark=1, deal=0) and one("SELECT COUNT(*) FROM v4_nw_names") == "0", "a name cannot be made up in the form")
    s.get("/nightwork.php", {"do": "name", "name": names[0], "card": 1, "mark": 1, "deal": 0})
    check(one("SELECT COUNT(*) FROM v4_nw_names") == "0", "nothing happens without the token")
    many(s, "nightwork.php", {"tk": TK[0], "do": "name", "name": names[0], "card": 2, "mark": 3, "deal": 0})
    check(sql("SELECT userid, name, card, mark, state FROM v4_nw_names") == [["2", names[0], "2", "3", "on"]], "six clicks at once put one name on", sql("SELECT userid, name FROM v4_nw_names"))
    wall = json.loads(one("SELECT lineup FROM v4_nw_names"))
    check(10 <= len(wall) <= 24 and sum(p[0] == 2 for p in wall) == 1 and not any(p[0] == 1 for p in wall), "the wall has its wearer once, and no staff", len(wall))

    many(s, "nightwork.php", {"tk": TK[0], "do": "take", "slot": 0})
    check(one("SELECT COUNT(*) FROM v4_nw_jobs") == "1", "one envelope is taken, however often it is asked for")
    check("One at a time" in act(s, do="take", slot=1), "and not a second one with it")
    j, truth = one("SELECT id FROM v4_nw_jobs"), json.loads(one("SELECT truth FROM v4_nw_jobs"))
    spot, hour = truth["spot"], truth["hour"]
    b = s.get("/nightwork.php")[2]
    check(b.count("name='at'") == 24 and '"spot"' not in b, "24 windows to stand under, and the page does not say which")
    check("Right place" in act(s, do="watch", job=j, at=f"{spot}-{(hour + 1) % 4}"), "the right street at the wrong hour is said to be that")
    many(s, "nightwork.php", {"tk": TK[0], "do": "watch", "job": j, "at": f"{(spot + 1) % 6}-{hour}"})
    check(one("SELECT energy FROM users WHERE userid = 2") == "84", "a watch costs its energy once", one("SELECT energy FROM users WHERE userid = 2"))
    check("There is nothing to watch" in act(s, do="watch", job=j, at="9-9"), "there is no ninth street")
    check("You know where, and you know when" in s.get("/nightwork.php")[2], "two watches can be enough")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    check("You are not" in act(s, do="strike", job=j, way="close"), "it cannot be done from another city")
    sql("UPDATE users SET location = 1, energy = 10 WHERE userid = 2")
    check("a quarter of your energy" in act(s, do="strike", job=j, way="close"), "or without the energy")
    sql("UPDATE users SET energy = 100 WHERE userid = 2")
    act(s, do="strike", job=j, way="close")
    f = json.loads(one("SELECT bout FROM v4_nw_jobs"))
    check(f["d_hp"] < .75 * f["d_max"] and f["a_hp"] == f["a_max"], "somebody who has been studied starts well down", (f["d_hp"], f["d_max"]))
    many(s, "nightwork.php", {"tk": TK[0], "do": "turn", "job": j, "turn": 0, "move": "strike", "slot": list(f["kit"]["a"]["weapons"])[0]})
    check(json.loads(one("SELECT bout FROM v4_nw_jobs"))["turn"] == 1, "a turn sent six times is played once")

    # an ending that does not hang on luck
    before = money()
    php(f"$j=nw_job($db->row('SELECT * FROM v4_nw_jobs WHERE id={j}'));$b=$j['bout'];$b['state']='won';$b['d_hp']=0;$b['a_hp']=max(1,$b['a_hp']);nw_save({j},['state'=>'choose','bout'=>$b]);")
    b = s.get("/nightwork.php")[2]
    check("Finish the job" in b and "Let them go" in b, "somebody made up can be let go")
    many(s, "nightwork.php", {"tk": TK[0], "do": "finish", "job": j})
    price = int(one("SELECT price FROM v4_nw_jobs"))
    check(money() == before + price and one("SELECT state FROM v4_nw_jobs") == "done", "it is paid once", (before, money(), price))
    check(sql("SELECT jobs, rep FROM v4_nw_names") == [["1", "6"]], "the name grows by it once", sql("SELECT jobs, rep FROM v4_nw_names"))
    check("Lie low a little longer" in act(s, do="take", slot=1), "one night's work in a night")
    check(one("SELECT COUNT(*) FROM v3_ledger WHERE userid = 2 AND page = 'nightwork.php' AND delta = %d" % price) == "1", "the pay is in the ledger, under its page")

    r = php("$b=nw_board(2);$j=['id'=>0];$out=[];foreach([0,1] as $talk){$db->exec('UPDATE v4_nw_players SET work_at=0');$db->exec(\"DELETE FROM v4_nw_jobs\");nw_take(2,1,0);$j=nw_working(2);$j['bout']=['state'=>'won','turn'=>3];nw_save($j['id'],['state'=>'choose','bout'=>$j['bout']]);nw_choose(2,$j['id'],true);"
            "$s=nw_job($db->row('SELECT * FROM v4_nw_jobs'));$s['study']['talks']=$talk;nw_save($s['id'],['study'=>$s['study']]);$m=(int)$db->value('SELECT money FROM users WHERE userid=2');$c=(int)$db->value('SELECT COUNT(*) FROM v4_nw_clues');nw_tick(time()+3*86400);nw_tick(time()+3*86400);"
            "$out[]=[(int)$db->value('SELECT money FROM users WHERE userid=2')-$m,(int)$db->value('SELECT COUNT(*) FROM v4_nw_clues WHERE job=?',[$s['id']]),(int)$s['price']];}return $out;")
    check(r[0][0] == r[0][2] * 7 // 10 and r[1][0] == 0 and r[1][1] >= 1, "somebody let go pays once, or talks once", r)
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")


# ---------------------------------------------------------------- players and their contracts

def people(srv, s):
    fresh()
    r = php("$be(2);$o=[];$o['self']=nw_hire(2,2,'firm');$db->exec('UPDATE users SET level=5 WHERE userid=3');$o['new']=nw_hire(2,3,'firm');$db->exec('UPDATE users SET level=20,laston=0 WHERE userid=3');$o['away']=nw_hire(2,3,'firm');$db->exec('UPDATE users SET laston=UNIX_TIMESTAMP(),gang=9 WHERE userid=3');$db->exec('UPDATE users SET gang=9 WHERE userid=2');$o['gang']=nw_hire(2,3,'firm');"
            "$db->exec('UPDATE users SET gang=0 WHERE userid IN (2,3)');$o['staff']=nw_hire(2,1,'firm');$db->exec(\"UPDATE users SET lastip='10.0.2.1' WHERE userid=3\");$o['kin']=nw_hire(2,3,'firm');$apart();$db->exec(\"INSERT INTO v4_marks (mark,userid,first_at,last_at) VALUES ('t',2,1,1),('t',3,1,1)\");$o['device']=nw_hire(2,3,'firm');$db->exec('DELETE FROM v4_marks');"
            "$o['tier']=nw_hire(2,3,'gold');$o['money']=(int)$db->value('SELECT money FROM users WHERE userid=2');$o['ok']=nw_hire(2,3,'firm');$o['paid']=$o['money']-(int)$db->value('SELECT money FROM users WHERE userid=2');$o['two']=nw_hire(2,4,'firm');$be(4);$o['same']=nw_hire(4,3,'loud');return $o+['job'=>$db->row('SELECT * FROM v4_nw_jobs')];")
    check(all(r[k] for k in ("self", "new", "away", "gang", "staff", "kin", "device", "tier", "two", "same")) and r["money"] == 1000000, "yourself, newcomers, the absent, your gang, staff, your own household, a second at once, and somebody already on a list: all refused, and free", r)
    held, price = int(r["job"]["held"]), int(r["job"]["price"])
    check(r["ok"] is None and r["paid"] == held + -(-held * 15 // 100) and price == held - held * 20 // 100, "a contract takes the price and the fee, and the broker's cut comes out of what it pays", (r["paid"], held, price))

    r = php("$o=[];$be(3);" + NAME + "$o['target']=nw_take(3,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));$be(2);$n=nw_deal(2,0)[0];nw_put_on(2,$n,1,1,0);$o['client']=nw_take(2,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));$be(4);$n=nw_deal(4,0)[0];nw_put_on(4,$n,1,1,0);$db->exec('REPLACE INTO v4_peace (a, b, state, `by`, at, until) VALUES (3, 4, ?, 3, ?, ?)',['on',time(),time()+99]);$o['peace']=nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));$db->exec('DELETE FROM v4_peace');$o['ok']=nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));"
            "$j=nw_working(4);$o['wait']=$j['ready_at']-time();$o['soon']=nw_strike(4,$j['id'],'close');$o['told']=array_column($db->all('SELECT evTEXT FROM events WHERE evUSER=3'),'evTEXT');$o['name']=$n;return $o;")
    check(r["target"] and r["client"] and r["peace"] and r["ok"] is None, "neither the target nor the client can take it, nor anybody at peace with the target, and somebody else can", r)
    check(r["wait"] > 28000 and "Too soon" in r["soon"], "nothing can happen for eight hours", r)
    check(len(r["told"]) == 1 and r["name"] not in r["told"][0] and "player" not in r["told"][0], "the target is told at once, and not who", r["told"])

    r = php("$o=[];$be(3);$d=nw_danger(3);$t=$d['truth'];$be(4);nw_watch(4,$d['id'],$t['spot'],$t['hour']);$o['knew']=nw_known(nw_working(4));$be(3);$o['route']=nw_care(3,'route');$o['again']=nw_care(3,'route');$o['guard']=nw_care(3,'guard');$o['trap']=nw_care(3,'trap','roof');$o['knows']=nw_known(nw_working(4));$db->exec('UPDATE v4_nw_jobs SET ready_at=0 WHERE id=?',[$d['id']]);"
            "$be(4);$o['go']=nw_strike(4,$d['id'],'roof');$j=nw_working(4);$b=$j['bout'];$o['start']=[$b['d_hp'],$b['d_max'],$b['d_edge']];$b['state']='lost';$b['a_hp']=0;$b['turn']=3;nw_tell(nw_close(['bout'=>$b]+$j,'lost'));$o['c']=(int)$db->value('SELECT money FROM users WHERE userid=2');$o['ev']=array_column($db->all('SELECT evUSER,evTEXT FROM events'),'evTEXT');$o['h']=$db->row('SELECT (SELECT hospital FROM users WHERE userid=4) AS k,(SELECT hospital FROM users WHERE userid=3) AS t');$o['held']=(int)$db->value('SELECT held FROM v4_nw_jobs');$o['clues']=(int)$db->value('SELECT COUNT(*) FROM v4_nw_clues');return $o;")
    check(r["knew"] == 2 and r["knows"] == 0 and r["route"] is None and r["again"], "going home another way makes what they know worthless", r)
    check(r["go"] is None and r["start"][0] == r["start"][1] and r["start"][2] == 2, "a trap that is right finds the target awake", r["start"])
    check(r["c"] == 1000000 - -(-held * 15 // 100) and r["held"] == 0, "a contract that fails gives the client the price back, less the fee", r["c"])
    check(any("player1" in x and "envelope" in x for x in r["ev"]) and not any("player3" in x for x in r["ev"]) and r["clues"] == 3, "the envelope names the client; nothing names the killer", r["ev"])
    check(int(r["h"]["k"]) == 0 and int(r["h"]["t"]) == 0, "and neither of them is in the hospital, where anybody could read a list", r["h"])

    r = php("$o=[];$db->exec('DELETE FROM v4_nw_jobs');$db->exec('UPDATE v4_nw_players SET work_at=0');$db->exec('UPDATE users SET hospital=0,hp=maxhp,money=1000000');$be(2);$o['w']=nw_hire(2,3,'plain');$id=(int)$db->value('SELECT id FROM v4_nw_jobs');$be(4);nw_take(4,-1,$id);$j=nw_working(4);$j['bout']=['state'=>'won','turn'=>3,'a_hp'=>1,'d_hp'=>0];$j['study']['way']='close';$db->exec('DELETE FROM events');$j=nw_close($j,'done');nw_tell($j);"
            "$o['m']=[(int)$db->value('SELECT money FROM users WHERE userid=3'),(int)$db->value('SELECT money FROM users WHERE userid=4')-1000000,$j['price']];$o['h']=(int)$db->value('SELECT hospital FROM users WHERE userid=3');$o['ev']=$db->value('SELECT evTEXT FROM events WHERE evUSER=3');$o['wire']=$db->all('SELECT * FROM v4_wire ORDER BY id DESC LIMIT 1');$o['found']=(int)$db->value('SELECT COUNT(*) FROM v4_nw_found WHERE userid=3');$be(2);$db->exec('UPDATE users SET hospital=0 WHERE userid=3');$be(1);$o['week']=nw_out_of_reach($db->row('SELECT * FROM users WHERE userid=3'),time());return $o;")

    if r:
        check(r["m"][0] == 1000000 and r["h"] == 45 and r["m"][2] * .95 <= r["m"][1] <= r["m"][2], "a target loses 45 minutes and not a cent, and the killer gets the price, give or take", r)
        check("player3" not in r["ev"] and "player1" not in r["ev"] and "player3" not in json.dumps(r["wire"]) and r["found"] == 2, "neither the target nor the news learns who, and the target has the first clue of both jobs", (r["ev"], r["wire"]))
        check(r["week"], "nobody can be sent after them again this week")

    r = php("$o=[];$db->exec('DELETE FROM v4_nw_jobs');$db->exec('UPDATE users SET money=1000000,hospital=0');$be(2);nw_hire(2,3,'plain');$h=(int)$db->value('SELECT held FROM v4_nw_jobs');nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));$db->exec('UPDATE v4_nw_players SET work_at=0');$be(4);nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));$be(3);$o['buy']=nw_care(3,'buy');$o['twice']=nw_care(3,'buy');"
            "$o['m']=array_map('intval',array_column($db->all('SELECT money FROM users WHERE userid IN (2,3,4) ORDER BY userid'),'money'));$o['h']=$h;$db->exec('DELETE FROM v4_nw_jobs');$be(2);nw_hire(2,3,'plain');$db->exec('UPDATE v4_nw_jobs SET until=1');$m=(int)$db->value('SELECT money FROM users WHERE userid=2');nw_tick();nw_tick();$o['late']=(int)$db->value('SELECT money FROM users WHERE userid=2')-$m;return $o;")
    h = r["h"]
    check(r["buy"] is None and r["twice"] and r["m"] == [1000000 - -(-h * 15 // 100), 1000000 - h * 130 // 100, 1000000], "buying it back costs the target more, returns the client's price, and gives nobody anything", r)
    check(r["late"] == h, "a contract that runs out is given back once", r)


# ---------------------------------------------------------------- who wears the name

def wall(srv, s):
    fresh()
    r = php("for($i=0;$i<4;$i++)nw_tick();$bad=[];$left=[];foreach($db->all('SELECT id FROM v4_nw_names') as $x){$n=nw_name((int)$x['id']);$f=array_map('nw_face',$n['lineup']);$me=array_values(array_filter($f,fn($p)=>$p['id']===$n['userid']))[0];"
            "$c=$db->all('SELECT kind,val,COUNT(*) AS n FROM v4_nw_clues WHERE name_id=? GROUP BY kind,val',[$n['id']]);foreach($c as $k){if(!nw_fits($k['kind'],$k['val'],$me)||(int)$k['n']>1)$bad[]=$k;}for($i=0;$i<9;$i++)nw_leave($n,1,2,'road',time());$c=$db->all('SELECT kind,val FROM v4_nw_clues WHERE name_id=?',[$n['id']]);$left[]=count(array_filter($f,function($p)use($c){foreach($c as $k)if(!nw_fits($k['kind'],$k['val'],$p))return false;return true;}));}return [$bad,$left];")
    check(r[0] == [] and len(r[1]) == 4, "residents wear four names, and everything they leave behind is true and new", r)
    check(max(r[1]) <= 2, "with enough jobs behind it a name comes down to one face, or two", r[1])
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")
    n = one("SELECT MIN(id) FROM v4_nw_names")
    who = one(f"SELECT userid FROM v4_nw_names WHERE id = {n}")
    b = s.get(f"/nightwork.php?n={n}")[2]
    check("Who it could be" in b and "class='it'" not in b, "the wall does not point")
    job = one(f"SELECT job FROM v4_nw_clues WHERE name_id = {n} ORDER BY id LIMIT 1")
    sql(f"UPDATE v4_nw_jobs SET city = 1 WHERE id = {job}")
    left = int(one(f"SELECT COUNT(*) FROM v4_nw_clues WHERE job = {job}"))
    check("Something was left" in act(s, f"nightwork.php?n={n}", do="look", job=job, n=n) and one("SELECT COUNT(*) FROM v4_nw_found WHERE userid = 2") == "1", "looking round a place finds something")
    sql("UPDATE users SET location = 2 WHERE userid = 2")
    b = act(s, f"nightwork.php?n={n}", do="look", job=job, n=n)
    check("You are not there" in b or left == 1, "but only from there")
    sql("UPDATE users SET location = 1 WHERE userid = 2")
    wrong = [p[0] for p in json.loads(one(f"SELECT lineup FROM v4_nw_names WHERE id = {n}")) if str(p[0]) not in (who, "2")][0]
    before = money()
    b = act(s, f"nightwork.php?n={n}", do="say", n=n, who=wrong)
    stake = before - money()
    check("It is not them" in b and stake > 0, "a wrong name costs the round", b[-400:])
    check("Nobody is listening yet" in act(s, f"nightwork.php?n={n}", do="say", n=n, who=who) and money() == before - stake, "and then a day of not being listened to")
    sql("UPDATE v4_nw_players SET say_at = 0")
    check("Point at somebody on the wall" in act(s, f"nightwork.php?n={n}", do="say", n=n, who=999999), "only a face on the wall can be named")
    tk = re.search(r"name='tk' value='([^']+)'", s.get(f"/nightwork.php?n={n}")[2]).group(1)
    sql("INSERT IGNORE INTO v3_achievements (userid, ach, earned) VALUES (2, 'unmasked_1', 1)")          # the medal for the first pays too
    before = money()
    out = many(s, "nightwork.php", {"tk": tk, "do": "say", "n": n, "who": who})
    prize = php("return nw_price(20,MCC_NW_REWARD);")
    check(money() == before + prize and sum("The bar goes quiet" in x for x in out) == 1, "the right name is paid for once, however often it is said", (money() - before, prize))
    b = s.get(f"/nightwork.php?n={n}")[2]
    check("class='nw-out'" in b and b.count("class='it'") == 1, "and the wall shows who it was, for good")
    n2 = sql("SELECT id, userid FROM v4_nw_names WHERE state = 'on' LIMIT 1")[0]
    before = money()
    act(s, f"nightwork.php?n={n2[0]}", do="say", n=n2[0], who=n2[1])
    check(money() == before and one(f"SELECT state FROM v4_nw_names WHERE id = {n2[0]}") == "out", "a second within three days is worth the pleasure only", money() - before)

    r = php("$db->exec('UPDATE users SET money=1000000');$be(4);" + NAME + "$id=nw_me(4)['name_id'];$db->exec('UPDATE v4_nw_names SET jobs=5 WHERE id=?',[$id]);$db->exec('UPDATE v4_nw_players SET say_at=0,paid_at=0');$be(2);nw_hire(2,3,'plain');$h=(int)$db->value(\"SELECT held FROM v4_nw_jobs WHERE state='open'\");$be(4);nw_take(4,-1,(int)$db->value(\"SELECT id FROM v4_nw_jobs WHERE state='open'\"));$m=(int)$db->value('SELECT money FROM users WHERE userid=2');"
            "$db->exec(\"UPDATE users SET lastip='10.0.4.1' WHERE userid=3\");$be(3);$self=nw_say(4,$id,4);$r=nw_say(3,$id,4);$me=nw_me(4);return ['self'=>$self,'r'=>$r,'m'=>(int)$db->value('SELECT money FROM users WHERE userid=3'),'back'=>(int)$db->value('SELECT money FROM users WHERE userid=2')-$m,'h'=>$h,'none'=>$me['name']===null&&$me['name_at']>time()+2*86400,'open'=>(int)$db->value(\"SELECT COUNT(*) FROM v4_nw_jobs WHERE state='work'\"),'ev'=>(int)$db->value('SELECT COUNT(*) FROM events WHERE evUSER=4')];")
    check(isinstance(r["self"], str) and r["r"]["right"] is True and r["m"] == 1000000, "accounts that share an address earn nothing by unmasking each other", r)
    check(r["none"] and r["back"] == r["h"] and r["open"] == 0 and r["ev"] >= 1, "the name is gone, its wearer is told and has to wait, and whoever had hired it has their money", r)


# ---------------------------------------------------------------- what a job must not leave on whoever did it

BOUT = "$go=function(int $u,string $how)use($be,$db){$be($u);$db->exec('UPDATE v4_nw_players SET work_at=0');$db->exec(\"DELETE FROM v4_nw_jobs WHERE killer=$u\");$e=nw_take($u,0,0);if($e)throw new Exception($e);$j=nw_working($u);$b=['state'=>$how==='lost'?'lost':'won','turn'=>3,'a_hp'=>$how==='lost'?0:5,'d_hp'=>$how==='lost'?5:0,'log'=>[]];$j['study']['way']='close';$j['bout']=$b;$j=nw_close($j,$how);nw_tell($j);return $j;};"


def traces(srv, s):
    fresh()
    sql("UPDATE users SET money = 5000000 WHERE userid = 4")
    r = php("$be(4);" + NAME + BOUT + "$tables=array_diff(array_column($db->all('SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()'),'t'),['settings','v3_ledger']);"
            "$look=function()use($db,$tables){$o=[];foreach($tables as $t)$o[$t]=(string)array_values(array_slice($db->row(\"CHECKSUM TABLE `$t`\"),1))[0];return $o;};$row=fn()=>$db->row('SELECT * FROM users WHERE userid=4')+$db->row('SELECT * FROM userstats WHERE userid=4');"
            "$out=[];foreach(['done','spared','lost'] as $how){$a=$row();$t=$look();$j=$go(4,$how);$b=$row();$out[$how]=[array_keys(array_diff_assoc(array_map('strval',$b),array_map('strval',$a))),array_keys(array_diff_assoc($look(),$t)),(int)$a['money']-(int)$b['money'],(int)$db->value('SELECT work_at FROM v4_nw_players WHERE userid=4')-time(),$j['study']];}return $out;")
    check(all(r[k][0] == ["money"] for k in r), "whatever way a job ends, nothing on the wearer moves but the cash in hand: no hospital, jail, health, experience or reason", {k: r[k][0] for k in r})
    check(all(set(r[k][1]) <= {"users", "v4_nw_names", "v4_nw_players", "v4_nw_jobs", "v4_nw_clues"} for k in r), "no heat, medal, counter, event, wire or record is written anywhere", {k: r[k][1] for k in r})
    check(r["lost"][2] == r["lost"][4]["bill"] > 0 and r["lost"][3] > 120000 > 80000 > r["done"][3], "a killer who loses pays a doctor and rests longer", r["lost"])
    r = php("$db->exec('UPDATE users SET money=3 WHERE userid=4');" + BOUT + "$j=$go(4,'lost');return [(int)$db->value('SELECT money FROM users WHERE userid=4'),$j['study']['bill']];")
    check(r == [0, 3], "or whatever they have", r)
    b = open(os.path.join(ROOT, "engine", "mods", "Nightwork.php"), encoding="latin-1").read()
    check(b.count("`hospital` =") == 1 and "heat_add" not in b and "progress_add" not in b, "there is one place that puts anybody in hospital, and it is the target")
    r = php("$db->exec('UPDATE users SET money=100000000');$p=[];for($i=0;$i<14;$i++){$j=nw_job($db->row('SELECT * FROM v4_nw_jobs WHERE killer=4'));$j=['target'=>3,'client'=>2,'price'=>100000]+$j;$p[]=nw_close($j,'done')['study']['paid'];}return $p;")
    check(len(set(r)) > 1 and min(r) >= 95000 and max(r) <= 100000, "what a contract pays is not to the cent what its client knows it to be", r)

    # the wall is made up the same, whoever is behind it
    r = php("$db->exec('DELETE FROM v4_nw_jobs');$ids=[];for($i=0;$i<16;$i++){$ids[]=$db->insert('users',['username'=>\"extra$i\",'login_name'=>\"extra$i\",'userpass'=>'x','level'=>20,'user_level'=>1,'laston'=>time(),'signedup'=>1,'location'=>1,'email'=>\"x$i@x.x\"]);}"
            "$res=(int)$db->value('SELECT userid FROM v4_residents WHERE state=1 LIMIT 1');$kind=function($w)use($db){$n=[0,0,0];foreach(nw_lineup($w) as $p){$id=(int)$p[0];$n[$db->value('SELECT 1 FROM users_roles WHERE userid=? AND staff_role>0',[$id])!==null?2:((int)$db->value('SELECT user_level FROM users WHERE userid=?',[$id])>0?0:1)]++;}return $n;};"
            "$many=[$kind(3),$kind($ids[0]),$kind($res)];$db->exec(\"DELETE FROM users WHERE username LIKE 'extra%'\");$few=[$kind(3),$kind($res)];return [$many,$few];")
    check(r[0][0] == r[0][1] == r[0][2] == [12, 12, 0], "with many players about, a player's wall and a resident's have the same twelve and twelve, and no staff", r[0])
    check(r[1][0] == r[1][1] and r[1][0][2] == 0 and sum(r[1][0]) == 24, "and the same again with only a few", r[1])
    r = php("$be(1);$ir['level']=20;return [nw_put_on(1,nw_deal(1,0)[0],1,1,0),(int)$db->value('SELECT COUNT(*) FROM v4_nw_names WHERE userid=1')];")
    check(isinstance(r[0], str) and r[1] == 0, "staff cannot wear a name", r)
    sql("DELETE FROM v4_nw_names")
    r = php("for($i=0;$i<5;$i++)nw_tick();$first=(int)$db->value('SELECT MIN(jobs) FROM v4_nw_names');$id=(int)$db->value('SELECT MAX(id) FROM v4_nw_names');$db->exec(\"UPDATE v4_nw_names SET state='out',out_at=1 WHERE id=?\",[$id]);nw_tick();$n=$db->row('SELECT jobs,rep FROM v4_nw_names ORDER BY id DESC LIMIT 1');$k=(int)$db->value('SELECT MAX(id) FROM v4_nw_names');"
            "for($i=0;$i<60;$i++)nw_rival_works($k,time());return [$first,$k>$id,$n,(int)$db->value(\"SELECT COUNT(*) FROM v4_nw_jobs WHERE state='lost' AND name_id=?\",[$k]),(int)$db->value(\"SELECT COUNT(*) FROM v4_wire WHERE text LIKE CONCAT('%',(SELECT name FROM v4_nw_names WHERE id=?),'%')\",[$k])];")
    check(r[0] == 3 and r[1] and int(r[2]["jobs"]) == 1 and int(r[2]["rep"]) < 10, "a new name that a resident wears turns up with one job, as a player's does", r)
    check(r[3] > 0 and r[4] > 0, "and it fails now and then, and makes the news, as a player's does", r)
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")

    # from a cell
    fresh()
    r = php(NAME + "$o=[];foreach(['jail','hospital'] as $w){$db->exec('DELETE FROM v4_nw_jobs');$db->exec(\"UPDATE users SET jail=0,hospital=0,energy=100\");$db->exec(\"UPDATE users SET $w=9 WHERE userid=2\");$o[]=nw_take(2,0,0);$db->exec(\"UPDATE users SET $w=0\");$o[]=nw_take(2,0,0)===null;$j=nw_working(2);$db->exec(\"UPDATE users SET $w=9 WHERE userid=2\");$o[]=nw_watch(2,$j['id'],1,1);$o[]=nw_ask(2,$j['id']);$o[]=nw_strike(2,$j['id'],'close');}"
            "$o[]=(int)$db->value('SELECT energy FROM users WHERE userid=2');$db->exec('UPDATE users SET jail=0,hospital=0');return $o;")
    check([x is True or x == "Not from where you are." for x in r[:-1]] == [True] * 10 and r[-1] == 100, "none of the work can be done from a cell or a ward, and it costs nothing to try", r)

    # people who are not there any more. Each is put back afterwards
    def without(who, code):
        return php("$keep=$db->row('SELECT * FROM users WHERE userid=?',[" + str(who) + "]);$db->exec('DELETE FROM users WHERE userid=?',[" + str(who) + "]);try{" + code + "}finally{$db->exec('DELETE FROM users WHERE userid=?',[" + str(who) + "]);$db->insert('users',$keep);}")
    for who, what in ((3, "target"), (4, "killer")):
        fresh()
        php("$be(4);" + NAME + "$be(2);nw_hire(2,3,'plain');$be(4);nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));return 1;")
        held, before = int(one("SELECT held FROM v4_nw_jobs")), money()
        if who == 3:
            k = Session(srv.base)
            k.login("player3", "playerpass3")
        r = without(who, "nw_tick();nw_tick();return [$db->value('SELECT state FROM v4_nw_jobs WHERE target=3'),(int)$db->value('SELECT money FROM users WHERE userid=2')," + ("nw_working(4)" if who == 3 else "$db->value('SELECT state FROM v4_nw_names')") + "];")
        check(r[0] == "off" and r[1] == before + held and r[2] in (None, "gone"), f"a deleted {what} ends the contract, once, and the client has the price back", (r, before, held))
        sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")
    n = one("SELECT id FROM v4_nw_names WHERE state = 'gone' LIMIT 1")
    check("Nobody goes by that" in s.get(f"/nightwork.php?n={n}")[2] and "Everybody knows already" in act(s, f"nightwork.php?n={n}", do="say", n=n, who=4), "and a deleted killer's name is nobody's: no page, and nothing to say")
    fresh()
    php("$be(4);" + NAME + "$be(2);nw_hire(2,3,'plain');$be(4);nw_take(4,-1,(int)$db->value('SELECT id FROM v4_nw_jobs'));return 1;")
    r = without(2, "$j=nw_working(4);$j['bout']=['state'=>'lost','turn'=>3,'a_hp'=>0,'d_hp'=>5];$j['study']['way']='close';$j['study']['sprung']=true;$j=nw_close($j,'lost');nw_tell($j);return [$j['state'],$db->value('SELECT held FROM v4_nw_jobs'),implode('|',array_column($db->all('SELECT evTEXT FROM events WHERE evUSER=3'),'evTEXT')),nw_working(4)];")
    check(r[0] == "lost" and int(r[1]) == 0 and "somebody who has left town" in r[2] and r[3] is None, "a deleted client leaves the job to be finished", r)
    r = without(4, "$id=(int)$db->value('SELECT id FROM v4_nw_names');$db->exec(\"UPDATE v4_nw_names SET state='out',out_at=5,out_by=99999999 WHERE id=?\",[$id]);$n=nw_name($id);nw_tick();return nw_unmasked($n,array_map('nw_face',$n['lineup']));")
    check("Said by somebody who has left town" in r, "a name put to a face stays so when whoever said it is gone", r[-300:])
    sql("UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_nightwork_due'")


# ---------------------------------------------------------------- films

def visit(srv, path):
    class No(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None
    try:
        r = urllib.request.build_opener(No()).open(srv.base + path, timeout=30)
    except urllib.error.HTTPError as e:
        r = e
    return r.status if hasattr(r, "status") else r.code, r.headers, r.read()


MAKE = """$two=fight_fighters([2,3]);$now=time();$db->exec('DELETE FROM v4_fights WHERE attacker=2');
$f=['attacker'=>2,'defender'=>3,'city'=>1,'state'=>'done','turn'=>2,'a_hp'=>500,'a_max'=>1000,'a_edge'=>0,'d_hp'=>0,'d_max'=>1000,'d_edge'=>0,'tell'=>'strike','slot'=>(string)array_key_first($two[2]['kit']['weapons']),'pace'=>1,'kit'=>json_encode(['a'=>$two[2]['kit'],'d'=>$two[3]['kit']]),
'log'=>json_encode([['turn'=>1,'side'=>'a','move'=>'strike','slot'=>'fists','result'=>'hit','damage'=>400,'left'=>600],['turn'=>1,'side'=>'d','move'=>'heavy','slot'=>'fists','result'=>'hit','damage'=>500,'left'=>500],['turn'=>2,'side'=>'a','move'=>'heavy','slot'=>'fists','result'=>'crit','damage'=>700,'left'=>0]]),'started'=>$now,'acted'=>$now,'ended'=>$now,'ending'=>'leave'];
$f['kit']=str_replace('\\"primary\\"','\\"fists\\"',$f['kit']);$id=$db->insert('v4_fights',$f);"""


SCORE = """$db->exec('DELETE FROM v4_replays');$db->exec('DELETE FROM v4_replay_people');$db->exec('DELETE FROM v4_replay_faces');$now=time();$job=MCC_SCORE_JOBS[1];$who=score_people();$men=[];foreach([1=>[2,'player1'],2=>[3,'Oldname'],3=>[4,'player3']] as $i=>[$u,$n])$men[$i]=['u'=>$u,'w'=>'','name'=>$n,'skill'=>[4,4,4,4],'quirk'=>''];
$men[4]=['u'=>0,'w'=>'boxer','name'=>$who['boxer']['name'],'skill'=>$who['boxer']['points'],'quirk'=>$who['boxer']['quirk']];$plan=score_suggest($job,array_map(fn($m)=>$m['skill'],$men),['uniform','key'],false,null,[1,2]);foreach($men as $i=>$m)$men[$i]=$m+$plan[$i];
$n=score_night($job,$men,['uniform','key'],'',0,'');for($g=0;!$n['done']&&$g<400;$g++){if(!$n['asks']){score_step($n);continue;}score_answer($n,score_standing($n,$n['asks'][0],'hide'));}$n['log'][]=[5,'Oldname is out of the window.','good'];
$sid=$db->insert('v4_scores',['job'=>$job,'leader'=>2,'city'=>1,'state'=>'done','prep'=>'{}','night'=>json_encode($n),'result'=>json_encode(['total'=>9,'grade'=>4,'players'=>[],'people'=>[],'crown'=>false,'dropped'=>0,'first'=>false]),'created'=>$now,'touched'=>$now,'ended'=>$now]);
foreach($men as $i=>$m)$db->insert('v4_score_crew',['score'=>$sid,'slot'=>$i,'userid'=>$m['u'],'who'=>$m['w'],'joined'=>$now]);"""

TRAIN = """foreach(['trains','bands','crew'] as $x)$db->exec("DELETE FROM v4_rail_$x");$db->exec('DELETE FROM v4_replays');$db->exec('DELETE FROM v4_replay_faces');$db->exec("UPDATE users SET username='Robin' WHERE userid=3");
$n=rail_slot()-4;$t=rail_times($n);$g=['men'=>['e'=>1,'r'=>1,1=>1,2=>1,3=>2,4=>1,5=>0],'real'=>3,'strong'=>4,'story'=>2,'kit'=>['tele'],'alarm'=>'gather','look'=>1];$b=['place'=>'bridge','how'=>'flag','door'=>1,'kit'=>['powder','torch'],'aims'=>[3,4],'style'=>'quick','spare'=>1];
$r=rail_run($g,$b,['cargo'=>$t['cargo'],'left'=>100,'hands'=>5,'down'=>0,'fog'=>false]);for($j=0;$j<30&&$r['over']==='';$j++)rail_minute($r,rail_think_robber($r,$b),rail_think_guard($r,$g));$r['log'][]=['m'=>1,'k'=>'zz','t'=>'ZZSECRET one of ours is hurt.'];
$db->insert('v4_rail_trains',['n'=>$n,'state'=>'out','captain'=>2,'plan'=>json_encode($g),'result'=>json_encode(['kept'=>50,'late'=>0,'tried'=>1,'players'=>[2=>['fee'=>1,'bond'=>1,'bonus'=>0,'exp'=>1,'lost'=>0]]]),'fate'=>1]);
$id=$db->insert('v4_rail_bands',['train'=>$n,'spot'=>'bridge','place'=>'bridge','leader'=>3,'name'=>'','plan'=>json_encode($b),'looks'=>'{}','state'=>'done','run'=>json_encode($r),'starts'=>$t['spots']['bridge']['at'],'named'=>0,'result'=>json_encode(['players'=>[],'home'=>$r['bag']]),'ended'=>time()]);
foreach([[2,'g',0],[3,'r',$id]] as [$u,$side,$band])$db->insert('v4_rail_crew',['train'=>$n,'userid'=>$u,'side'=>$side,'band'=>$band,'level'=>20,'joined'=>1]);"""


def trains(srv, s):
    r = php(TRAIN + "$o=[$id,replay_make(2,'train',$id,0,true)];$db->exec(\"UPDATE v4_rail_trains SET state='done'\");$o[]=replay_make(4,'train',$id,0,true);replay_face_set(3,'name');$f=replay_make(2,'train',$id,0,true);$o[]=is_array($f)?[$f['code'],$f['data'],$db->all('SELECT userid FROM v4_replay_people WHERE replay=?',[$f['id']])]:$f;$g=replay_make(3,'train',$id,0,false);$o[]=is_array($g)?[$g['code'],$g['data']]:$g;return $o;")
    check(isinstance(r[1], str), "there is no film of a train that is not in yet", r[1])
    check(isinstance(r[2], str), "nor for somebody who was not on it", r[2])
    page = visit(srv, f"/replay.php?k={r[3][0]}")[2].decode("latin-1")
    check("player1" in page and "Persons unknown" in page and "Robin" not in page and "Robin" not in r[3][1] and [int(p["userid"]) for p in r[3][2]] == [2], "the guards' film never says who a band were that nobody has named, even to somebody who allows it elsewhere", r[3][2])
    check("ZZSECRET" not in r[3][1] + r[4][1], "only what the public account said is in one")
    own = visit(srv, f"/replay.php?k={r[4][0]}")[2].decode("latin-1")
    check("Robin" not in own and "player1" not in own, "their own film does not name them unless they ask", own[:200])
    code, _, img = visit(srv, f"/replay.php?k={r[3][0]}&poster=1")
    check(code == 200 and img[:3] == b"\xff\xd8\xff" and len(img) > 15000, "and there is a poster of the train", (code, len(img)))


def drafts(srv, s):
    r = php("""$db->exec('DELETE FROM v4_replays');$db->exec('DELETE FROM v4_draft_runs');$db->exec('DELETE FROM v4_replay_faces');$db->exec("UPDATE users SET username='Robin' WHERE userid=3");$db->exec('UPDATE users SET jail=0,hospital=0');
$run=function(int $u,int $id,string $moves)use($db){$e=drafts_enter($u,$id);if($e)throw new Exception($e);$no=(int)$db->value('SELECT no FROM v4_draft_runs WHERE userid=?',[$u]);$n=0;foreach(str_split($moves,8) as $m){$r=drafts_send($u,$no,$n,$m);$n+=count($r['steps']);if($r['st']!=='on')break;}return $no;};
$d=$db->row("SELECT * FROM v4_drafts WHERE state='out' AND proof<>'' ORDER BY id LIMIT 1");$db->exec("DELETE FROM v4_drafts WHERE userid=3");$id=$db->insert('v4_drafts',['userid'=>3,'name'=>'Rude Player Words','note'=>'more words','plan'=>$d['plan'],'hash'=>md5('blade'),'state'=>'out','proof'=>$d['proof'],'made'=>1,'out_at'=>1]);
$no=$run(2,$id,$d['proof']);$o=['proof'=>$d['proof'],'state'=>$db->value('SELECT state FROM v4_draft_runs WHERE no=?',[$no]),'no'=>$no];$o['other']=replay_make(4,'draft',$no,0,true);$f=replay_make(2,'draft',$no,0,true);$o['film']=is_array($f)?$f['data']:$f;$o['code']=is_array($f)?$f['code']:'';$o['shown']=is_array($f)?json_encode(replay_films([$f])[0]['show']):'';
$plan=drafts_plan(drafts_get($id));for($i=0;$i<4000;$i++){$m='';$t=draft_begin($plan);while($t['st']==='on'&&!$t['loot']&&strlen($m)<60){$c='NESWNN.'[random_int(0,6)];if(draft_move($plan,$t,$c))$m.=$c;}if($t['st']==='caught'&&$t['by']>=0&&!$t['loot']&&strlen($m)>9)break;}
$no=$run(4,$id,$m);$g=replay_make(4,'draft',$no,0,true);$o['caught']=[$db->value('SELECT state FROM v4_draft_runs WHERE userid=4'),is_array($g)?json_decode($g['data'],true)['show']:$g,strlen($m)];
$db->exec("UPDATE v4_drafts SET state='down' WHERE id=?",[$id]);$o['down']=replay_make(3,'draft',$no,0,true);$db->exec("UPDATE v4_drafts SET state='draft' WHERE id=?",[$id]);$o['desk']=replay_look(2,'draft',$o['no']);$db->exec("UPDATE v4_drafts SET state='out' WHERE id=?",[$id]);return $o;""")
    check(r["state"] == "out" and r["code"] != "", "somebody who got out of the Drafting Room can film it", r["film"][:300])
    check(isinstance(r["other"], str), "and only they can")
    show = json.loads(r["film"])["show"]
    text = json.dumps({k: v for k, v in show.items() if k != "map"})
    check(r["proof"] not in text and not re.search(r"[NESW.]{6,}", text) and not show["clip"], "a night that worked says nothing of the way through: no moves, no squares, no last steps", text[:500])
    check(not re.search(r"trap|\bkey\b|switch|coin|lock", text, re.I), "nor of what is hidden in there", re.findall(r".{30}(?:trap|key|switch|coin|lock).{30}", text, re.I)[:3])
    page = visit(srv, f"/replay.php?k={r['code']}")[2].decode("latin-1")
    check("Rude Player" not in page and "more words" not in page and "Robin" not in page and "rubbed out" in page, "what a player called the job, and who drew it, are not in it")
    state, show, n = r["caught"]
    check(state == "caught" and isinstance(show, dict) and 0 < len(show["clip"]) <= 6 < n, "of a night that went wrong, before the vault, there are the last steps and no more", (state, str(show)[:400]))
    check(isinstance(r["desk"], str), "a job that is not up has no films", r["desk"])
    b = php(f"$r=$db->row('SELECT * FROM v4_draft_runs WHERE userid=2');$be(2);$d=drafts_get((int)$r['design']);return drafts_ending($r,$d,['loot'=>1,'nerve'=>1,'at'=>0],false,2);")
    check(f"films.php?make=draft&amp;ref={r['no']}" in b, "the button is where the night ends", b[-300:])


def films(srv, s):
    fresh()
    for t in ("replays", "replay_people", "replay_faces", "replay_posters"):
        sql(f"DELETE FROM v4_{t}")
    sql("DELETE FROM v4_api_guests")
    sql("UPDATE users SET username = 'Zed<i>Quux' WHERE userid = 3")
    ref = php(MAKE + "return $id;")
    b = s.get(f"/films.php?make=fight&ref={ref}")[2]
    check("name='title'" in b, "a fight you won can be made into a film", b[-300:])
    s.get("/films.php", {"do": "make", "kind": "fight", "ref": ref, "title": 0, "named": 1})
    check(one("SELECT COUNT(*) FROM v4_replays") == "0", "not without the token")
    tk = re.search(r"name='tk' value='([^']+)'", b).group(1)
    many(s, "films.php", {"tk": tk, "do": "make", "kind": "fight", "ref": ref, "title": 0, "named": 1})
    check(one("SELECT COUNT(*) FROM v4_replays") == "1", "one fight makes one film, however often it is asked for")
    k, fid = sql("SELECT code, id FROM v4_replays")[0]
    code, head, body = visit(srv, f"/replay.php?k={k}")
    page = body.decode("latin-1")
    check(code == 200 and "player1" in page and head.get("Set-Cookie") is None, "anybody with the link sees it, and is given no cookie", (code, head.get("Set-Cookie")))
    check("noindex" in (head.get("X-Robots-Tag") or "") and "og:image" in page and "register.php" in page, "search engines are asked to stay away; there is a picture for previews, and a door")
    check("Quux" not in page and "userid" not in page and "viewuser" not in page and "10.0." not in page and "@" not in re.sub(r"<style.*?</style>|@(media|font-face|keyframes)", "", page, flags=re.S), "the other fighter is not named, and nothing of an account is there", re.findall(r".{40}@.{40}", page)[:2])
    check(one(f"SELECT COUNT(*) FROM events WHERE evUSER = 3 AND evTEXT LIKE '%films.php?see={fid}%'") == "1", "they are told, once, where to have it taken down")
    code, head, img = visit(srv, f"/replay.php?k={k}&poster=1")
    check(code == 200 and head.get("Content-Type") == "image/jpeg" and img[:3] == b"\xff\xd8\xff" and len(img) > 15000, "the poster is a real JPEG", (code, len(img)))
    check(visit(srv, "/replay.php?k=" + "A" * 24)[0] == 404 and visit(srv, f"/replay.php?k={fid}")[0] == 404 and visit(srv, f"/replay.php?k={k[:-1]}'")[0] == 404, "a guess, a number and a trick all find nothing")

    p2 = Session(srv.base)
    check(p2.login("player2", "playerpass2")[0], "player2 logs in")
    p3 = Session(srv.base)
    p3.login("player3", "playerpass3")
    check("No film" in p3.get(f"/films.php?make=fight&ref={ref}")[2] or "There is no film" in p3.get(f"/films.php?make=fight&ref={ref}")[2], "somebody who was not there cannot make one")
    check(k not in p3.get(f"/films.php?see={fid}")[2], "and its number does not give them the link")
    act(p3, "films.php", do="down", film=fid)
    check(one(f"SELECT down FROM v4_replays WHERE id = {fid}") == "", "nor can they take it down")
    act(p2, "films.php", do="face", shown="name")
    page = visit(srv, f"/replay.php?k={k}")[2].decode("latin-1")
    check("Quux" in page and "<i>Quux" not in page, "the other fighter may say yes to their name, and it is escaped")
    act(s, "films.php", do="list", film=fid, on=1)
    check("X-Robots-Tag" not in visit(srv, f"/replay.php?k={k}")[1], "the maker may let search engines in")
    act(p2, "films.php", do="down", film=fid)
    check(visit(srv, f"/replay.php?k={k}")[0] == 404 and visit(srv, f"/replay.php?k={k}&poster=1")[0] == 404, "the other fighter can take it down, picture and all")
    act(s, "films.php", do="make", kind="fight", ref=ref, title=0, named=1)
    check(one("SELECT COUNT(*) FROM v4_replays WHERE down = ''") == "0", "and it stays down")
    ref = php(MAKE + "return $id;")
    act(p2, "films.php", do="face", shown="none")
    act(s, "films.php", do="make", kind="fight", ref=ref, title=0, named=0)
    check(one("SELECT COUNT(*) FROM v4_replays WHERE down = ''") == "0", "somebody who wants no films gets none")
    act(p2, "films.php", do="face", shown="stand")
    act(s, "films.php", do="make", kind="fight", ref=ref, title=0, named=0)
    k, fid = sql("SELECT code, id FROM v4_replays WHERE down = ''")[0]
    check("player1" not in visit(srv, f"/replay.php?k={k}")[2].decode("latin-1"), "the maker is not named unless they say so")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    act(a, "films.php", do="down", film=fid)
    check(one(f"SELECT down FROM v4_replays WHERE id = {fid}") == "staff", "staff can take a film down")

    # up, down and up again
    sql("DELETE FROM v4_replays")
    sql("DELETE FROM v4_replay_people")
    sql("DELETE FROM events")
    ref = php(MAKE + "return $id;")
    told = "(int)$db->value(\"SELECT COUNT(*) FROM events WHERE evUSER=3 AND evTEXT LIKE '%There is a film%'\")"
    r = php(f"$o=[];$f=replay_make(2,'fight',{ref},0,false);$o[]={told};replay_down($f['id'],'maker');$o[]=replay_make(2,'fight',{ref},0,false);$db->exec('UPDATE v4_replays SET made=made-90000');$g=replay_make(2,'fight',{ref},0,false);$o[]=is_array($g)&&$g['id']!==$f['id'];$o[]={told};$o[]=$db->value(\"SELECT COUNT(*) FROM events WHERE evUSER=3 AND evTEXT LIKE '%see=\".$g['id'].\"%'\");replay_down($g['id'],'them');$db->exec('UPDATE v4_replays SET made=made-90000');$o[]=replay_make(2,'fight',{ref},0,false);return $o;")
    check(r[0] == 1 and isinstance(r[1], str) and r[2] is True and r[3] == 2 and int(r[4]) == 1, "a film can be put up again a day later, and the others in it are told again, where it is now", r)
    check(isinstance(r[5], str) and "stays down" in r[5], "but not once one of them has had it taken down", r)

    # a score, told in the names of that night
    r = php(SCORE + "$o=[];$db->exec(\"UPDATE users SET username='Newname' WHERE userid=3\");$f=replay_make(2,'score',$sid,0,true);if(is_string($f))return $f;$o[]=$f['code'];$o[]=str_contains($f['data'],'Oldname')||str_contains($f['data'],'Newname');"
            "$g=replay_make(4,'score',$sid,0,true);$o[]=is_array($g);replay_down($f['id'],'them');$db->exec('DELETE FROM v4_replays WHERE maker=4');$o[]=replay_make(4,'score',$sid,0,true);return $o;")
    page = visit(srv, f"/replay.php?k={r[0]}")
    check(r[1] is False, "after a rename, a film of a score has neither the old name in it nor the new", r)
    check(r[2] is True and isinstance(r[3], str) and "stays down" in r[3], "taken down by somebody in it, the same night cannot go up from another of the crew", r)
    r = php(SCORE + "$keep=$db->row('SELECT * FROM users WHERE userid=3');$db->exec('DELETE FROM users WHERE userid=3');try{$f=replay_make(2,'score',$sid,0,true);$x=is_array($f)?json_encode(replay_films([$f])):'';return [is_array($f),str_contains($x,'Oldname'),str_contains($x,'player1')];}finally{$db->insert('users',$keep);}")
    check(r == [True, False, True], "nor is a deleted player's name in one", r)
    r = php("$GLOBALS['mcc_replay_kinds']['leak']=['name'=>'A leak','take'=>fn(int $u,int $ref):array=>['people'=>[['u'=>2],['u'=>3,'was'=>['Longago']]],'titles'=>[$ref===1?'Newname was here':'{0}'],'where'=>$ref===2?'At Newname&#039;s':'x','data'=>['a'=>[['b'=>$ref===3?'then LONGAGO, or Longago.':($ref===4?'Newnamed':'fine')]]]]];$db->exec(\"UPDATE users SET username='Newname' WHERE userid=3\");$o=[];foreach([1,2,3,4] as $n)$o[]=is_array(replay_make(2,'leak',$n,0,true));$db->exec('DELETE FROM v4_replays');return $o;")
    check(r == [False, False, False, True], "no film of any kind goes up with a name in its words that has not been agreed to", r)

    trains(srv, s)
    drafts(srv, s)

    b = s.get("/films.php")[2]
    n = re.search(r"(\d+) queries", b)
    check("<h3>Films</h3>" in b and (n is None or int(n.group(1)) <= 24), "the projection room has its title, and asks the database little", n and n.group(0))

    # a night's work, whose maker is a secret
    r = php("$be(2);" + NAME + "$db->exec('UPDATE v4_nw_players SET work_at=0');nw_take(2,0,0);$j=nw_working(2);nw_strike(2,$j['id'],'close');$j=nw_working(2);$b=$j['bout'];$b['log']=[['turn'=>1,'side'=>'a','move'=>'strike','slot'=>$b['slot'],'result'=>'hit','damage'=>5,'left'=>0]];$b['turn']=1;$b['d_hp']=0;$b['state']='won';nw_close(['bout'=>$b]+$j,'done');$r=replay_make(2,'job',$j['id'],0,true);return [is_string($r)?$r:$r['code'],$n,replay_look(4,'job',$j['id'])];")
    page = visit(srv, f"/replay.php?k={r[0]}")[2].decode("latin-1")
    check(r[1] in page and "player1" not in page and isinstance(r[2], str), "a film of a night's work shows the working name and never whose it is", (r, page[:200]))
    code, _, img = visit(srv, f"/replay.php?k={r[0]}&poster=1")
    check(code == 200 and img[:3] == b"\xff\xd8\xff", "and has its poster")

    sql("UPDATE v4_api_guests SET calls = 500")
    code = visit(srv, f"/replay.php?k={r[0]}")[0]
    if code == 200:                                       # the minute turned over just then
        sql("UPDATE v4_api_guests SET calls = 500")
        code = visit(srv, f"/replay.php?k={r[0]}")[0]
    check(code == 429, "one address cannot ask for ever", code)
    sql("DELETE FROM v4_api_guests")


def main():
    with Server(int(os.environ.get("MCC_TEST_PORT", 8905))) as srv:
        check("too few people" in str(php("$ir['level']=20;return count(nw_lineup(2))<MCC_NW_WALL_MIN?nw_put_on(2,nw_deal(2,0)[0],1,1,0):'too few people';")), "nobody goes by a name in a city with nobody to hide among")
        php("for($i=(int)$db->value('SELECT COUNT(*) FROM v4_residents WHERE state=1');$i<30;$i++)resident_arrive($i);$db->exec('UPDATE v4_residents SET due=4000000000');return 1;")
        sql("UPDATE users SET jail = 0, hospital = 0")
        sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")
        sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
        s = Session(srv.base)
        check(s.login("player1", "playerpass1")[0], "player1 logs in")
        s.get("/index.php")
        for step in (work, people, wall, traces, films):
            try:
                step(srv, s)
            except Exception as e:                    # noqa: BLE001
                check(False, f"{step.__name__} ran to the end", repr(e))
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
