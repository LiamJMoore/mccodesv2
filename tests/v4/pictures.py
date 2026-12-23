#!/usr/bin/env python3
"""The Picture House: the rules (pictures_engine.php), then real records as pictures, the pages with and without scripts, and a week made and voted on by many at once."""
import os
import re
import subprocess
import sys
import threading

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
sys.path.insert(0, os.path.join(ROOT, "tests", "v4"))
from gamelib import Server, Session, sql  # noqa: E402
from blade import MAKE, SCORE, TRAIN, php  # noqa: E402  (the records of a real fight, score and train)

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:700]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


CLEAR = "foreach(['pictures','picture_cast','picture_votes','wire','replays','replay_people','replay_faces','scores','score_crew','heists','heist_crew','rail_bands','chases','week_ladder','wars'] as $t)$db->exec(\"DELETE FROM v4_$t\");$db->exec('DELETE FROM events');"
SHOWN = "$o=[];foreach($db->all('SELECT * FROM v4_pictures WHERE house=0 ORDER BY place') as $p){$q=cinema_show([$p],4)[0];$o[$q['genre']]=[array_column($q['cast'],'name'),array_column($q['frames'],'say'),$p['title'].$p['data'],array_column($db->all('SELECT role FROM v4_picture_cast WHERE picture=? ORDER BY n',[$p['id']]),'role')];}return $o;"


def together(calls):
    gate, out = threading.Barrier(len(calls)), []

    def go(f):
        gate.wait()
        out.append(f())
    t = [threading.Thread(target=go, args=(f,)) for f in calls]
    [x.start() for x in t]
    [x.join() for x in t]
    return out


with Server(int(os.environ.get("MCC_TEST_PORT", 8198))) as srv:
    sql("UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY")          # the clock stands still while we count
    php("return 1;")
    r = subprocess.run(["php", "tests/v4/pictures_engine.php"], cwd=ROOT, capture_output=True, text=True)
    print((r.stdout + r.stderr).strip(), flush=True)
    failed += 0 if r.returncode == 0 and "pictures done" in r.stdout else max(1, r.stdout.count("FAIL"))     # an early way out is a failure too

    # ---- the record behind a deed: a fight, a score, a train, a chase and a job
    f = php(CLEAR + MAKE + "$db->insert('v4_wire',['kind'=>'fight','userid'=>2,'city'=>1,'text'=>'mugged player2 for $48,200','at'=>$now]);cinema_ready($now+5);" + SHOWN)["fight"]
    check(f[0] == ["player1", "a stranger"] and f[3] == ["star", "lost"], "a mugging: who did it is named and who lost it is not", f[:1])
    check(any("goes down" in x or "a stranger" in x.lower() for x in f[1]) and 4 <= len(f[1]) <= 8 and "player" not in f[2], "it is told from the blows, with no name kept in it", f[1])
    f = php(CLEAR + SCORE + "cinema_ready($now+5);" + SHOWN).get("score")
    check(f and f[0][0] == "player1" and f[0][1:3] == ["a stranger", "another stranger"] and f[3] == ["star", "with", "with"], "a score: the crew are strangers until they agree", f and f[0])
    check(f and "Oldname" not in f[2] and "player" not in f[2], "and nobody is in the words, not even by an old name")
    f = php(CLEAR + TRAIN + "$db->exec('UPDATE v4_rail_bands SET result=? WHERE id=?',[json_encode(['players'=>[],'home'=>12]),$id]);$db->exec(\"UPDATE v4_rail_trains SET state='done'\");cinema_ready($now=time()+5);" + SHOWN)
    f = f.get("train") if f else None
    check(f and "Robin" not in str(f) and f[3] == ["with"] and "ZZSECRET" not in str(f) and one("SELECT COUNT(*) FROM v4_picture_cast WHERE userid = 3") == "0", "a band with no name has none here: no robber's number is kept with it, only the guard's", f)
    php("$db->exec(\"UPDATE users SET username='player2' WHERE userid=3\");return 1;")
    f = php(CLEAR + "$t=array_slice(array_keys(chase_turns()),0,4);$db->insert('v4_chases',['userid'=>3,'state'=>'clean','turns'=>'[]','result'=>'[]','log'=>json_encode(array_map(fn($x)=>[$x,array_key_first(chase_turns()[$x]['ways']),1,50,3],$t)),'started'=>1,'touched'=>$now=time()]);"
            "$db->insert('v4_wire',['kind'=>'crime','userid'=>3,'city'=>1,'text'=>'was chased across the city, and is not there any more','at'=>$now]);$k=array_key_first(MCC_HEIST_JOBS);$log=[];foreach(MCC_HEIST_JOBS[$k]['phases'] as $i=>$p)$log[]=['phase'=>$i,'way'=>array_key_first($p['ways']),'by'=>4,'chance'=>50,'ok'=>true,'heat'=>1,'take'=>1];"
            "$id=$db->insert('v4_heists',['job'=>$k,'leader'=>2,'city'=>1,'state'=>'won','take'=>88000,'log'=>json_encode($log),'created'=>1,'touched'=>1,'ended'=>$now]);foreach([2,4] as $i=>$u)$db->insert('v4_heist_crew',['heist'=>$id,'role'=>array_keys(MCC_HEIST_ROLES)[$i],'userid'=>$u,'joined'=>1+$i]);cinema_ready($now+5);" + SHOWN)
    check("chase" in f and "heist" in f and len(f["chase"][1]) >= 6 and f["heist"][0] == ["player1", "a stranger"], "a chase is told turning by turning, and a job by its parts", {k: v[1] for k, v in f.items()})

    # ---- the pages
    s = Session(srv.base)
    s.login("player1", "playerpass1")
    guest = Session(srv.base)
    pid = one("SELECT id FROM v4_pictures WHERE genre = 'heist'")
    chase = one("SELECT id FROM v4_pictures WHERE genre = 'chase'")
    seen = guest.get(f"/cinema.php?p={pid}")
    check("player1" not in seen[2] and "c-strip" not in seen[2], "somebody with no account sees nothing of it")
    front = s.get("/cinema.php")[2]
    check(front.count("class='poster'") == 4 and "The Picture House" in front and front.count("Vote for it") == 3 and "You are in this one" in front, "the front of the house: four posters, and no vote for your own", (front.count("class='poster'"), front.count("Vote for it")))
    page = s.get(f"/cinema.php?p={pid}")[2]
    check(page.count("<div class='c-shot'>") == len(f["heist"][1]) and "Take my name off it" in page and "The End" in page, "a showing is all there without a script: every scene with its card")
    tk = re.search(r"name='tk' value='([^']+)'", page).group(1)
    s.get(f"/cinema.php?p={pid}", {"do": "name", "p": pid, "yes": 0, "tk": "nope"})
    check(one(f"SELECT credit FROM v4_picture_cast WHERE picture = {pid} AND userid = 2") == "0", "a forged form changes no name")
    page = s.get(f"/cinema.php?p={pid}", {"do": "name", "p": pid, "yes": 0, "tk": tk})[2]
    check("Put my name on it" in page and "A stranger" in page, "a name comes off when its owner says so")
    other = Session(srv.base)
    other.login("player2", "playerpass2")
    body = other.get(f"/cinema.php?p={pid}")[2]
    body = body[body.index("class='cinema'"):]
    check("player1" not in body and "u=2'" not in body and ";id=2&" not in body, "and then nobody else's page has it, nor a number to find it by")
    s.get(f"/cinema.php?p={chase}", {"do": "name", "p": chase, "yes": 0, "tk": tk})
    check(one(f"SELECT credit FROM v4_picture_cast WHERE picture = {chase}") == "0", "nobody can change a name that is not theirs")
    s.get("/cinema.php", {"do": "off", "p": chase, "tk": tk})
    check(one(f"SELECT state FROM v4_pictures WHERE id = {chase}") == "on", "a player cannot take a picture off the bill")
    make = s.get(f"/films.php?make=picture&ref={pid}")[2]
    check("What is it called?" in make, "somebody in it can make a film of it to send")
    check("What is it called?" not in s.get(f"/films.php?make=picture&ref={chase}")[2], "and nobody else can")
    r = php(f"$r=replay_make(2,'picture',{pid},0,false);return is_string($r)?$r:$r['code'];")
    seen = guest.get(f"/replay.php?k={r}")
    check(seen[0] == 200 and "player" not in re.sub(r"[\w-]*player[\w-]*(?=[^<>]*\{)|js/[^'\"]+", "", re.sub(r"<script.*?</script>|<style.*?</style>", "", seen[2], flags=re.S)), "which shows no name to somebody without an account", re.findall(r".{40}player.{40}", seen[2])[:3])

    # ---- many at once
    out = together([lambda: s.get("/cinema.php", {"do": "vote", "p": chase, "tk": tk})] * 5)
    check(sql("SELECT userid, picture FROM v4_picture_votes") == [["2", chase]], "a vote sent five times is one vote")
    s.get("/cinema.php", {"do": "vote", "p": pid, "tk": tk})
    check(sql("SELECT userid, picture FROM v4_picture_votes") == [["2", chase]], "a vote for your own picture is refused, however it is sent")
    # the week turns over: what is on becomes last week's, and five browsers come in at once
    php("$old=turf_week(time()-7*86400);foreach(['pictures','picture_votes'] as $t)$db->exec(\"UPDATE v4_$t SET week=?\",[$old]);$db->exec('UPDATE v4_pictures SET made=made-604800');$db->exec(\"UPDATE settings SET conf_value=? WHERE conf_name='engine_cinema_week'\",[$old]);$db->exec('DELETE FROM events');return 1;")
    ways = []
    for who, path in (("1", "/cinema.php"), ("2", "/cinema.php"), ("3", "/index.php"), ("1", "/index.php"), ("2", "/cinema.php")):
        b = Session(srv.base)
        b.login(f"player{who}", f"playerpass{who}")
        ways.append((b, path))
    php("$db->exec('DELETE FROM v4_picture_cast WHERE picture IN (SELECT id FROM v4_pictures WHERE week=?)',[$w=turf_week()]);$db->exec('DELETE FROM v4_pictures WHERE week=?',[$w]);$db->exec(\"UPDATE v4_pictures SET state='on'\");$db->exec('UPDATE v4_picture_cast SET prize=0');$db->exec(\"UPDATE settings SET conf_value=? WHERE conf_name='engine_cinema_week'\",[turf_week(time()-7*86400)]);$db->exec('DELETE FROM events');return 1;")
    out = together([lambda b=b, p=p: b.get(p)[0] for b, p in ways])
    n = sql("SELECT week, COUNT(*), COUNT(DISTINCT place) FROM v4_pictures GROUP BY week ORDER BY week DESC")
    check(set(out) == {200} and len(n) == 2 and n[0][1] == n[0][2], "five browsers find a new week, and it has one bill", (out, n))
    check(one("SELECT COUNT(*) FROM events WHERE evTEXT LIKE '%brass usher%'") == "1" and sql("SELECT userid FROM v4_picture_cast WHERE prize = 1") == [["3"]], "one usher is given, to whoever was in the favourite, once", sql("SELECT evUSER, evTEXT FROM events"))
    check("brass usher" in s.get("/viewuser.php?u=3")[2], "and it stands on their profile")
    week = one("SELECT MIN(week) FROM v4_pictures")
    body = s.get(f"/cinema.php?week={week}")[2]
    check("The favourite" in body and "Vote for it" not in body, "last week's bill can be looked at, but not voted on")
    boss = Session(srv.base)
    boss.login("admin", "adminpass1")
    tk = re.search(r"name='tk' value='([^']+)'", boss.get(f"/cinema.php?p={chase}")[2]).group(1)
    boss.get("/cinema.php", {"do": "off", "p": chase, "tk": tk})
    check(one(f"SELECT state FROM v4_pictures WHERE id = {chase}") == "off" and "is not showing" in s.get(f"/cinema.php?p={chase}")[2] and one("SELECT COUNT(*) FROM v4_picture_cast WHERE prize = 1") == "0", "staff can take one down, and its usher goes with it")

print("FAILED" if failed else "pictures: all good")
sys.exit(1 if failed else 0)
