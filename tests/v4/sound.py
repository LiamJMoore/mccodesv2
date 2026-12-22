#!/usr/bin/env python3
"""The sound of the city: the facts the pages send for it, the switch in a real browser, and the audio itself, measured.

    python3 tests/v4/sound.py        (needs a fresh game from tools/dev/setup.php)

The last two need node, playwright and its Chromium. Where those are missing the checks are listed as not run.
"""
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"))
    failed += 0 if ok else 1


def php(code):
    """run a few lines inside the game and return what they print"""
    top = "$_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; chdir(%r); $MCC_BOOT = 'public'; require 'engine/boot.php'; $userid = 2; ob_end_flush();\n" % ROOT
    r = subprocess.run(["php", "-d", "display_errors=1"], input="<?php\n" + top + code, capture_output=True, text=True, cwd=ROOT)
    return (r.stdout + r.stderr).strip()


def facts(page):
    found = re.findall(r"class='sound-btn'[^>]*data-facts='([^']*)'", page)
    return json.loads(html.unescape(found[0])) if len(found) == 1 else None


def pages(srv):
    s = Session(srv.base)
    check(s.login("player1", "playerpass1")[0], "player1 logs in")
    s.get("/index.php")
    want = {"index.php": ("", "room"), "gym.php": ("yard", "gym"), "newspaper.php": ("", "press"), "backroom.php": ("strip", "bar"), "stocks.php": ("downtown", "floor"), "trade.php": ("docks", "street"),
            "criminal.php": ("back", "street"), "explore.php": ("", "street"), "streets.php?at=docks": ("docks", "street"), "streets.php?at=%27%22%3E%3Cb%3E": ("", "street"), "streets.php?at[]=docks": ("", "street")}
    wrong = {}
    for page, (area, room) in want.items():
        _, _, body = s.get("/" + page)
        f = facts(body)
        if not f or (f["area"], f["room"]) != (area, room) or f["city"] != 1 or not 0 <= f["rain"] <= 1 or not 0 <= f["wind"] <= 1 or not 0 <= f["secs"] < 86400:
            wrong[page] = f
    check(not wrong, "each page says once where the player is standing, and nonsense in the address is ignored", wrong)
    _, _, body = s.get("/gym.php")
    button = re.search(r"<button[^>]*class='sound-btn'[^>]*>", body).group(0)
    engine = re.search(r"data-engine='([^']+)'", button).group(1)
    check(" hidden" in button and "<script src='js/sound/" not in body and "js/shell/sound.js" in body, "the switch waits for its script, and the part that makes the sound is not loaded with the page")
    code, _, js = s.get("/" + engine)
    check(code == 200 and "MCCAudio" in js, "it can be fetched when it is wanted")
    a = Session(srv.base)
    a.login("admin", "adminpass1")
    check("sound-btn" not in a.get("/staff.php")[2] and "sound-btn" not in Session(srv.base).get("/login.php")[2], "the staff panel and the login page are silent")
    audio = [f for _, _, files in os.walk(ROOT) for f in files if re.search(r"\.(mp3|ogg|oga|wav|m4a|aac|flac|opus|webm)$", f, re.I)]
    check(not audio, "there is not one recording in the game", audio)


def server_side():
    out = php("""
        $set['engine_weather'] = ''; $ir = $db->row('SELECT * FROM users WHERE userid = 2'); $n = $db->num_queries; $wet = 0; $odd = [];
        for ($i = 0; $i < 800; $i++) { $f = sound_facts($ir, 1800000000 + $i * 10800); $wet += $f['rain'] > 0 ? 1 : 0; }
        $same = sound_facts($ir, 1800000100) == ['secs' => sound_facts($ir, 1800000100)['secs']] + sound_facts(['userid' => 3] + $ir, 1800000000);
        $q = $db->num_queries - $n;
        foreach (array_keys(MCC_SOUND_ROOMS) as $p) { if (!is_file($p)) { $odd[] = $p; } }
        $GLOBALS['mcc_sound_facts'][] = fn (array $f, array $ir): array => ['rain' => 0.8, 'wind' => 1] + $f;
        $f = sound_facts($ir);
        echo json_encode([$q, $wet, $same, $odd, $f['rain'], array_values(array_unique(MCC_SOUND_ROOMS))]);""")
    q, wet, same, odd, rain, rooms = json.loads(out.splitlines()[-1])
    check(q == 0, "finding all this out costs no query", q)
    check(30 <= wet <= 500 and same, "it rains now and then, and the same rain for everybody", (wet, same))
    check(not odd, "every page with a room of its own exists", odd)
    check(rain == 0.8, "another system can say what the weather is")
    js = open(os.path.join(ROOT, "js/sound/engine.js")).read()
    lost = [r for r in rooms if f"'{r}'" not in js and not re.search(rf"\b{r}: \.", js)]
    check(not lost, "the engine has a sound for each room", lost)
    check(json.loads(out.splitlines()[-1])[1] > 0 and (not os.path.exists(os.path.join(ROOT, "engine/mods/Weather.php")) or sky_agrees()), "it rains in the ears only when it rains on the page")


def sky_agrees():
    return php("""
        $set['engine_weather'] = ''; $ir = $db->row('SELECT * FROM users WHERE userid = 2'); $bad = 0;
        for ($i = 0; $i < 200; $i++) { $t = 1800000000 + $i * 10800; $as = weather_at((int)$ir['location'], $t)['as']; $bad += (sound_facts($ir, $t)['rain'] > 0) === in_array($as, ['rain', 'storm'], true) ? 0 : 1; }
        echo $bad;""").splitlines()[-1] == "0"


def node():
    probe = "const f = require('playwright').chromium.executablePath(); process.exit(require('fs').existsSync(f) ? 0 : 1)"
    try:
        return subprocess.run(["node", "-e", probe], cwd=ROOT, capture_output=True, timeout=20).returncode == 0
    except (OSError, subprocess.TimeoutExpired):
        return False


def measured(proc):
    out, err = proc.communicate(timeout=240)
    got = {r["name"]: r for r in map(json.loads, out.splitlines())}
    fx = {k: v for k, v in got.items() if k.startswith("fx_")}
    if "carry" not in got or len(fx) != 10 or "worst" not in got:
        check(False, "the audio was rendered and measured", (out + err)[-600:])
        return
    long = {k: got[k] for k in ("all_rain", "music_calm", "music_chase", "city_yard", "press", "worst")}
    loud = {k: (v["lufs"], v["peak"]) for k, v in got.items() if "lufs" in v}
    check(all(v["over"] == 0 and v["peak"] <= -1 for v in got.values() if "peak" in v), "nothing clips, even with everything on at full volume and eighteen effects at once", loud)
    check(all(-40 <= v["lufs"] <= -14 for v in long.values()), "what plays all the time sits between -40 and -14 LUFS at full volume", loud)
    check(got["music_chase"]["lufs"] > got["music_calm"]["lufs"] and got["music_chase"]["state"]["anchor"]["bpm"] > 1.6 * got["music_calm"]["state"]["anchor"]["bpm"], "a chase is louder and much faster than a quiet night", loud)
    check(all(-32 <= v["top"] <= -10 for v in fx.values()) and all(v["ends"] <= 2.4 for v in fx.values()), "every effect can be heard, none of them shouts, and each is over in two seconds or so", {k: (v["top"], v["ends"]) for k, v in fx.items()})
    check(got["muted"]["peak"] < -90 and got["nothing_on"]["peak"] < -90, "volume nought is silence, and so is everything switched off", loud)
    check(all(v["quiet"] < 3 for v in long.values()), "no hole in it longer than three seconds", {k: v["quiet"] for k, v in long.items()})
    check(all(v["bands"]["sub60"] < 25 and v["bands"]["mid1k"] + v["bands"]["high4k"] + v["bands"]["air"] >= 20 for v in long.values()), "a fifth of it or more is where a phone's speaker can play it", {k: v["bands"] for k, v in long.items()})
    check(all(abs(v["dc"]) < .001 for v in long.values()), "it is centred on nought")
    c = got["carry"]
    check(c["same"] > .95 and c["other"] < .8, "cut in the middle and taken up on another page it is the same music; another visit has other music", c)
    check(c["phrases"] == 2000, "two thousand phrases in a row, about eighteen hours, and no two alike", c)


def main():
    sql("UPDATE settings SET conf_value = '0' WHERE conf_name = 'use_timestamps_over_crons'")
    with Server(int(os.environ.get("MCC_TEST_PORT", 18125))) as srv:
        pages(srv)
        server_side()
        if node():
            sql("UPDATE users SET energy = 500, maxenergy = 500, will = 100, jail = 0, hospital = 0 WHERE userid = 2")
            audio = subprocess.Popen(["node", "tests/v4/sound_measure.js", "--secs=24", "all_rain", "music_calm", "music_chase", "city_yard", "press", "worst", "fx", "muted", "nothing_on", "carry"], cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
            r = subprocess.run(["node", "tests/v4/sound_page.js", srv.base], cwd=ROOT, capture_output=True, text=True, timeout=240)
            print(r.stdout, end="")
            global failed
            failed += r.stdout.count("FAIL  ")
            check(r.returncode == 0 and r.stdout.count("ok    ") + r.stdout.count("FAIL  ") == 23, "every browser check was made", r.stderr)
            measured(audio)
        else:
            print("      not run: the browser and loudness checks (no node with playwright and its Chromium here)")
    print("\nAll sound checks passed." if not failed else f"\n{failed} failed.")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
