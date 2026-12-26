#!/usr/bin/env python3
"""The weather and the weather station, through the real pages.

    python3 tests/v4/weather.py        (needs a fresh game from tools/dev/setup.php)
"""
import os
import re
import subprocess
import sys
import threading
import time

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:400]}"))
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def num(q):
    return int(float(one(q)))


def together(jobs):
    gate, out = threading.Barrier(len(jobs)), []

    def go(job):
        gate.wait()
        out.append(job())
    threads = [threading.Thread(target=go, args=(j,)) for j in jobs]
    [t.start() for t in threads]
    [t.join() for t in threads]
    return out


def setting(name, value):
    sql(f"UPDATE settings SET conf_value = '{value}' WHERE conf_name = '{name}'")


def hold(key, hours=6):
    """one weather everywhere until then, on the hour, as staff can do it; returns the event a rare one has"""
    to = (int(time.time()) // 3600 + hours) * 3600
    setting("engine_weather", f"{key}:{to}")
    return f"{key}-h{to}"


class Player(Session):
    def get(self, path, data=None):
        self.last = super().get(path, data)
        return self.last if path in ("/login.php", "/authenticate.php") else self.last[2]


def token(page):
    m = re.search(r"<form action='weather\.php'.*?name='verf' value='([^']+)'", page, re.S)
    return m.group(1) if m else ""


def post(s, data, tok=None):
    return s.get("/weather.php", {**data, "verf": token(s.get("/weather.php")) if tok is None else tok})


def tick():
    """what the city does by itself once its hour has come, on the next page anybody opens"""
    setting("engine_city_due", "1")


def ask(code):
    """a line of the game's own code, run beside it"""
    boot = ("$_SERVER['SCRIPT_NAME']='/index.php';$_SERVER['REMOTE_ADDR']='127.0.0.1';$MCC_BOOT='public';require 'engine/boot.php';while(ob_get_level())ob_end_flush();")
    r = subprocess.run(["php", "-r", boot + code], cwd=ROOT, capture_output=True, text=True, errors="replace")
    return r.stdout.strip() or r.stderr.strip()


port = int(os.environ.get("MCC_TEST_PORT", 8838))
with Server(port) as srv:
    base = srv.base
    p1 = Player(base)
    p1.login("player1", "playerpass1")
    p1.get("/index.php")
    twins = []
    for _ in range(4):
        t = Player(base)
        t.login("player1", "playerpass1")
        twins.append(t)
    setting("use_timestamps_over_crons", "0")
    sql("UPDATE users SET level = 10, money = 50000, location = 1, jail = 0, hospital = 0, hp = 100, maxhp = 100 WHERE userid = 2")
    if num("SELECT COUNT(*) FROM cities") < 2:
        sql("INSERT INTO cities (cityname, citydesc, cityminlevel) VALUES ('Testport', 'A second city.', 1)")
    two = num("SELECT MAX(cityid) FROM cities")

    # ---- stopped, held, and running by itself
    setting("engine_weather", "off")
    page = p1.get("/index.php")
    check("wx-chip" not in page and "class='scene" in page, "stopped weather leaves the skyline plain")
    check("No weather" in p1.get("/weather.php"), "and shuts the station")
    setting("engine_weather", "")
    page = p1.get("/index.php")
    check("wx-chip" in page and "data-weather='" in page and "data-hour='" in page, "every skyline says what the weather is")
    page = p1.get("/weather.php")
    check(page.count("% sure</em>") + page.count("Certain</em>") == 13 and "Call tomorrow" in page, "the board shows a day and a half")
    n = re.search(r"(\d+) quer", page)
    check(n is not None and int(n.group(1)) <= 24, "within 24 queries", n and n.group(0))
    check("In 36 h</span>" in page and "h=36" not in page, "a poor eye cannot run the chart ahead")
    check("The chart now" in p1.get("/weather.php?h=36"), "nor ask for it by hand")

    art = p1.get("/art.php?k=city&id=1&p=day&x=snow&v=3")
    check("<svg" in art and art != p1.get("/art.php?k=city&id=1&p=day&v=2"), "a skyline is drawn in its weather")
    check(p1.get("/art.php?k=city&id=1&p=day&x=%3Cscript%3E&v=3") == p1.get("/art.php?k=city&id=1&p=day&v=2"), "an unknown weather draws a plain one")

    # ---- the sums
    # a sure hour is right, but for rare weather still to come: an eye with no warning of it is told the ordinary sky, as the page says
    r = ask("$w=true;$e=weather_eye(0);foreach(range(0,399) as $q){$now=time()+$q*3600;foreach(range(1,3) as $h){$t=$now+$h*3600-1800;$f=weather_forecast(1,$t,$e,$now);$a=weather_at(1,$t);"
            "$k=$a['rare']!==null&&$a['rare']['from']>$now?weather_sky(1,intdiv($t,3600))[0]:$a['key'];$w=$w&&$f['sure']===100&&$f['key']===$k;}}"
            "$n=$ok=0;foreach(range(0,199) as $d){$t=$now+$d*86400;foreach([10,20,30] as $a){$f=weather_forecast(2,$t+$a*3600,$e,$t);if($f['sure']<100){$n++;$ok+=$f['key']===weather_sky(2,intdiv($t+$a*3600,3600))[0];}}}echo $w?'true':'false',' ',(int)(100*$ok/$n);")
    check(re.fullmatch(r"true (4[5-9]|5\d|6[0-5])", r) is not None, "certain hours are certain, and a 55% guess is right about that often", r)
    r = ask("$k=[];foreach(range(0,300) as $n){$x=weather_rare_of(12000+$n);$k[]=$x['key'];}$same=0;foreach($k as $i=>$v)$same+=$i>0&&$k[$i-1]===$v;echo count(array_unique($k)),' ',$same;")
    check(r.split(" ")[1:] == ["0"] and int(r.split(" ")[0]) >= 3, "rare weather varies and never comes twice running", r)

    # ---- what it changes, and that it says so
    hold("rain")
    r = ask("$t=time();echo weather_bonus(2,'mug_pay'),' ',round(weather_fade(1,$t-1800,$t)),' ',weather_run(1,true);")
    check(r in ("-10 2250 -3", "-10 2249 -3", "-10 2251 -3"), "rain: poorer muggings, heat fades a quarter faster, worse at the wheel", r)
    check("Heat fades 25% faster" in p1.get("/heat.php"), "and the heat page says so")
    hold("snow")
    check("Heat fades 35% slower" in p1.get("/heat.php"), "snow keeps heat, and says so")
    hold("heat")
    check("damage in fights" in p1.get("/index.php") and ask("echo weather_bonus(2,'fight_damage');") == "8", "heat shortens tempers, and says so")
    hold("storm")
    check("Nothing flies in or out" in p1.get("/monorail.php"), "a storm grounds planes, and Departures says so")
    check(ask(f"echo weather_grounds(1,{two});").startswith("Grounded: a storm over"), "with the reason")
    check(ask("$me=travel_me(2);$me['vehicle']=array_keys(array_filter(MCC_VEHICLES,fn($v,$k)=>vehicle_flies($k),ARRAY_FILTER_USE_BOTH))[0];$me['there']=false;"
              f"echo travel_quote($me,'own',100,false,{two})['why'];").startswith("Grounded"), "a plane of one's own stays down in it")
    hold("clear")
    check(ask(f"echo weather_grounds(1,{two})??'none';") == "none", "and not in a clear sky")

    # ---- night work
    crime = num("SELECT crimeID FROM crimes ORDER BY crimeBRAVE LIMIT 1")
    sql(f"UPDATE users SET brave = 100, maxbrave = 100 WHERE userid = 2")
    day = ask("echo weather_dark(1)?'dark':'light';")
    other = "light" if day == "dark" else "dark"
    sql(f"UPDATE crimes SET crimeHOURS = '{other}' WHERE crimeID = {crime}")
    page = p1.get("/criminal.php")
    check(("Only after dark" if other == "dark" else "Only by daylight") in page, "a crime says when it can be done")
    r = ask(f"$ir=null;echo crime_commit(2,{crime})['result'];")
    check(r == "hours" and num("SELECT brave FROM users WHERE userid = 2") == 100, "and is refused at other hours, for no brave", r)
    sql(f"UPDATE crimes SET crimeHOURS = '{day}' WHERE crimeID = {crime}")
    check(ask(f"echo crime_commit(2,{crime})['result'];") not in ("hours", ""), "and goes ahead at the right ones")
    hold("fog")
    check(ask("echo weather_dark(1)?'dark':'light';") == "dark", "fog is dark enough for night work")
    sql("UPDATE users SET jail = 0, hospital = 0, hp = 100, money = 50000 WHERE userid = 2")
    sql("DELETE FROM v4_chases WHERE userid = 2")

    # ---- the call
    setting("engine_weather", "")
    call = {"do": "call", "city": 1, "sky": "clear"}
    post(p1, call, "")
    check(num("SELECT COUNT(*) FROM v4_weather_calls") == 0, "a call without a token is not written down")
    post(p1, {**call, "sky": "frogs"})
    post(p1, {**call, "city": 99999})
    post(p1, {"do": "call", "city": 1, "sky[]": "clear"})
    check(num("SELECT COUNT(*) FROM v4_weather_calls") == 0, "nor a sky or a city there is not")
    toks = [token(t.get("/weather.php")) for t in twins]
    together([lambda t=t, k=k: post(t, call, k) for t, k in zip(twins, toks)])
    check(num("SELECT COUNT(*) FROM v4_weather_calls WHERE userid = 2") == 1, "one call a day, however many ask at once")
    check("ink" in post(p1, {**call, "sky": "rain"}) and one("SELECT sky FROM v4_weather_calls WHERE userid = 2") == "clear", "and it stands")
    # a day later: yesterday's call, right, read by several pages and the city at the same moment
    yesterday = ask("echo date('Y-m-d',strtotime('yesterday'));")
    was = ask("echo weather_at(1,weather_call_at(date('Y-m-d',strtotime('yesterday'))))['as'];")
    sql(f"UPDATE v4_weather_calls SET day = '{yesterday}', sky = '{was}', points = 3 WHERE userid = 2")
    before = num("SELECT money FROM users WHERE userid = 2")
    unit = float(ask("echo streets_unit((int)$db->value('SELECT level FROM users WHERE userid=2'));"))
    tick()
    together([lambda t=t: t.get("/weather.php") for t in twins])
    got = num("SELECT money FROM users WHERE userid = 2") - before
    check(abs(got - unit * 4.5) <= 1, "a right call pays its points, once", f"{got} for {unit * 4.5}")
    check(one("SELECT CONCAT(points, '/', made, '/', came_true) FROM v4_weather_eyes WHERE userid = 2") == "3/1/1", "and sharpens the eye", one("SELECT points FROM v4_weather_eyes"))
    check(num("SELECT COUNT(*) FROM events WHERE evUSER = 2 AND evTEXT LIKE '%You called it%'") == 1, "and is told once")
    wrong = "heat" if was != "heat" else "snow"
    sql(f"UPDATE v4_weather_calls SET state = 'open', sky = '{wrong}', paid = 0 WHERE userid = 2")
    before = num("SELECT money FROM users WHERE userid = 2")
    tick()
    p1.get("/index.php")
    check(num("SELECT money FROM users WHERE userid = 2") == before and one("SELECT state FROM v4_weather_calls WHERE userid = 2") == "wrong", "a wrong one pays nothing, and the city settles it without them")

    # ---- a better eye
    sql("UPDATE v4_weather_eyes SET points = 90 WHERE userid = 2")
    page = p1.get("/weather.php?h=36")
    check("The chart at" in page and "<span>In 36 h</span>" not in page, "points buy a chart a day and a half ahead")

    # ---- rare weather
    ask("progress_add(2,'wonders');")                    # the achievement for the first one pays by itself, and would be in the sums below
    event = hold("hollowtide")
    page = p1.get("/weather.php")
    check("The Hollow Tide" in page and "You can do one of these, once" in page, "rare weather can be gone out in")
    deed = {"do": "deed", "event": event, "way": "a"}
    post(p1, {**deed, "event": "hollowtide-h1"})
    post(p1, {**deed, "way": "z"})
    check(num("SELECT COUNT(*) FROM v4_weather_deeds") == 0, "not in one that is over, nor in a way there is not")
    sql("UPDATE users SET jail = 5 WHERE userid = 2")
    post(p1, deed)
    sql("UPDATE users SET jail = 0 WHERE userid = 2")
    check(num("SELECT COUNT(*) FROM v4_weather_deeds") == 0, "nor from a cell")
    before = num("SELECT money FROM users WHERE userid = 2")
    toks = [token(t.get("/weather.php")) for t in twins]
    together([lambda t=t, k=k, w=w: post(t, {**deed, "way": w}, k) for t, k, w in zip(twins, toks, "aaca")])
    d = sql("SELECT way, money, due > 0 FROM v4_weather_deeds WHERE userid = 2")
    check(len(d) == 1 and num("SELECT money FROM users WHERE userid = 2") - before == int(d[0][1]), "once, however many go out at once, and the money is what the book says", d)
    check(num("SELECT points FROM v4_weather_eyes WHERE userid = 2") == 93, "the first of a kind is worth a page of the almanac")
    check("1 of 12 pages" in p1.get("/weather.php"), "which shows it")

    event = hold("redrain")
    sql("UPDATE users SET money = 0 WHERE userid = 2")
    post(p1, {"do": "deed", "event": event, "way": "c"})
    check(num(f"SELECT COUNT(*) FROM v4_weather_deeds WHERE event = '{event}'") == 0, "the slow one needs its price")
    sql("UPDATE users SET money = 50000 WHERE userid = 2")
    post(p1, {"do": "deed", "event": event, "way": "c"})
    paid = 50000 - num("SELECT money FROM users WHERE userid = 2")
    check(paid > 0 and num(f"SELECT money FROM v4_weather_deeds WHERE event = '{event}'") == -paid, "and takes it")
    p1.get("/weather.php")
    check(num("SELECT money FROM users WHERE userid = 2") == 50000 - paid, "nothing comes back before its time")
    hold("clear")
    sql(f"UPDATE v4_weather_deeds SET due = UNIX_TIMESTAMP() - 5 WHERE event = '{event}'")
    b = num(f"SELECT base FROM v4_weather_deeds WHERE event = '{event}'")
    tick()
    together([lambda t=t: t.get("/weather.php") for t in twins])
    check(num("SELECT money FROM users WHERE userid = 2") == 50000 - paid + 7 * b, "two dry days later it pays, once", num("SELECT money FROM users WHERE userid = 2"))

    event = hold("whiteout")
    sql("UPDATE users SET hp = 100, crystals = 10 WHERE userid = 2")
    page = post(p1, {"do": "deed", "event": event, "way": "b"})
    ok = num(f"SELECT ok FROM v4_weather_deeds WHERE event = '{event}'")
    check((num("SELECT crystals FROM users WHERE userid = 2") == 11) if ok else (num("SELECT hp FROM users WHERE userid = 2") == 86), "the risky one pays with a crystal or costs health")
    check("The Whiteout" in page, "and says what happened")

    # ---- the Wire hears of a real one, once, from whoever comes by (it may be on already, and told: then it is told again here)
    setting("engine_weather", "")
    r = ask("$n=intdiv(intdiv(time(),3600),40);$r=null;while($r===null){$r=weather_rare_of($n++);if($r['to']<=time())$r=null;}$was=(int)$db->value('SELECT MAX(id) FROM v4_wire');$db->exec(\"UPDATE settings SET conf_value = '' WHERE conf_name = 'engine_weather_said'\");weather_tick($r['from']+60);weather_tick($r['from']+120);weather_tick($r['to']+60);weather_tick($r['to']+120);"
            "echo $db->value(\"SELECT COUNT(*) FROM v4_wire WHERE id > ? AND (text LIKE CONCAT('%', ?, '%') OR text LIKE CONCAT('%', ?, '%'))\",[$was,city_name($r['city']).': '.MCC_WEATHER_RARE[$r['key']]['wire'],MCC_WEATHER_RARE[$r['key']]['name'].' has left '.city_name($r['city']).'.']);")
    check(r == "2", "the Wire says when rare weather comes and when it goes, once each", r)

    # ---- encounters that need the sky
    r = ask("$b=streets_book();$n=0;foreach($b as $e){foreach($e['wx']??[] as $k){if(!isset(MCC_WEATHER[$k])&&!isset(MCC_WEATHER_RARE[$k])){echo $k;}}$n+=isset($e['wx']);}echo $n;")
    check(r.isdigit() and int(r) >= 18, "every encounter that asks for a sky asks for one there is", r)
    for page in ("/explore.php", "/streets.php", "/motors.php?v=race", "/monorail.php", "/criminal.php"):
        for key in ("greenlights", "glassstorm"):
            hold(key)
            body = p1.get(page)
            check(f"wx-{key}" in body and "Fatal" not in body and "Warning" not in body, f"{page} stands up in {key}")

print("all passed" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
