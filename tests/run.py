#!/usr/bin/env python3
"""Run every check at once, each against its own copy of the game and its own database.

    python3 tests/run.py [--only name,name] [--host 127.0.0.1 --user mcc --password mccpass] [--jobs 3]

The checks do not depend on each other, so running them side by side makes the whole set take as long as the slowest.
The databases are named mcct_<tag><check> and are WIPED; the database user must be allowed to create them.
Your own config.php and game database are not touched.
"""
import argparse
import concurrent.futures as cf
import glob
import os
import shutil
import socket
import subprocess
import sys
import tempfile
import time

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def checks():
    out = {"engine": ["php", "tests/engine.php"], "smoke": [sys.executable, "tools/dev/smoke.py"]}
    for i in range(1, 5):
        out[f"flows{i}"] = [sys.executable, "tests/flows.py", "--part", f"{i}/4"]
    for f in sorted(glob.glob(os.path.join(ROOT, "tests/v4/*.py"))):
        out[os.path.basename(f)[:-3]] = [sys.executable, os.path.relpath(f, ROOT)]
    return out


def free_ports(first, n):
    """n ports nobody is listening on. A check that met somebody else's server would be testing somebody else's game."""
    out, port = [], first
    while len(out) < n:
        with socket.socket() as s:
            try:
                s.bind(("127.0.0.1", port))
                out.append(port)
            except OSError:
                pass
        port += 1
    return out


def day_ahead(now=None):
    """Seconds to wait before starting a set of checks: they count in days, and must not have one turn under them."""
    left = 86400 - (time.time() if now is None else now) % 86400
    return left + 2 if left < 240 else 0


def run(name, command, port, a, base):
    time.sleep(day_ahead())
    started, copy, db = time.time(), os.path.join(base, name), f"mcct_{a.tag}{name}"
    shutil.copytree(ROOT, copy, ignore=shutil.ignore_patterns(".git", "config.php", "__pycache__", ".smoke-server.log"))
    client = shutil.which("mariadb") or shutil.which("mysql")
    steps = [[client, "-h", a.host, "-u", a.user, f"-p{a.password}", "-e", f"CREATE DATABASE IF NOT EXISTS `{db}`"],
             ["php", "tools/dev/setup.php", f"--host={a.host}", f"--user={a.user}", f"--pass={a.password}", f"--db={db}", "--force"],
             # nothing refills in the middle of a sum (a set that is about the timed updates sets the clock itself);
             # no happening or weather may be on, and the living city may not touch prices or pay, while checks compare exact sums;
             # tests/v4/world.py sets the happenings it needs, tests/v4/weather.py the weather, and tests/v4/living.py turns the city back on.
             # Everybody's first arrest, which is two minutes whatever it is for, is behind them: tests/v4/up_arrest.py is about that one
             [client, "-h", a.host, "-u", a.user, f"-p{a.password}", db, "-e", "UPDATE cron_times SET last_run = NOW() + INTERVAL 1 DAY; UPDATE settings SET conf_value = '4000000000' WHERE conf_name = 'engine_resident_due'; DELETE FROM settings WHERE conf_name IN ('engine_happening', 'engine_living', 'engine_weather'); INSERT INTO settings (conf_name, conf_value, data_type) VALUES ('engine_happening', 'off', 'string'), ('engine_living', 'off', 'string'), ('engine_weather', 'off', 'string'); INSERT IGNORE INTO v4_first_arrest (userid, done) SELECT userid, 1 FROM users"], command]
    env = dict(os.environ, MCC_TEST_PORT=str(port))
    said = ""
    for step in steps:
        if step is command and name in ("smoke",):
            step = step + ["--port", str(port)]
        r = subprocess.run(step, cwd=copy, env=env, capture_output=True, text=True, errors="replace")
        said = r.stdout + r.stderr
        if r.returncode:
            break
    broken = r.returncode
    if not broken or step is command:
        # a page can break and the checks still read what they looked for: the game's own list of faults has to be empty.
        # After a failure it says why.
        r = subprocess.run([client, "-h", a.host, "-u", a.user, f"-p{a.password}", db, "-NBe", "SELECT ref, page, LEFT(what, 160), LEFT(place, 160) FROM v4_faults"], capture_output=True, text=True, errors="replace")
        if r.returncode or r.stdout.strip():
            return name, broken or 1, said + "\nFAIL  no page broke along the way\n      " + (r.stdout or r.stderr).strip().replace("\n", " | "), time.time() - started
    return name, broken, said, time.time() - started


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--only", default="")
    ap.add_argument("--host", default="127.0.0.1")
    ap.add_argument("--user", default="mcc")
    ap.add_argument("--password", default="mccpass")
    ap.add_argument("--jobs", type=int, default=max(2, (os.cpu_count() or 2) - 1))
    ap.add_argument("--tag", default=os.environ.get("MCC_TEST_TAG", ""), help="added to the database names, so two runs can share a server")
    ap.add_argument("--port", type=int, default=int(os.environ.get("MCC_TEST_PORTS", 18100)), help="the first of the ports used")
    a = ap.parse_args()
    want = {k: v for k, v in checks().items() if not a.only or k in a.only.split(",") or k.rstrip("1234") in a.only.split(",")}
    bad = 0
    ports = free_ports(a.port, len(want))
    with tempfile.TemporaryDirectory(prefix="mcc-tests-") as base, cf.ThreadPoolExecutor(a.jobs) as pool:
        for job in cf.as_completed([pool.submit(run, n, c, ports[i], a, base) for i, (n, c) in enumerate(want.items())]):
            name, code, said, took = job.result()
            lines = [x for x in said.splitlines() if x.strip()]
            good = sum(x.startswith("ok") for x in lines)
            print(f"{'PASS' if code == 0 else 'FAIL'}  {name:14} {took:5.0f}s  {good or ''}{' checks. ' if good else ''}{lines[-1] if lines else ''}", flush=True)
            if code:
                bad += 1
                fails = [i for i, x in enumerate(lines) if x.startswith("FAIL")]
                print("\n".join("      " + x for i in fails for x in lines[i:i + 2]) if fails else "\n".join("      " + x for x in lines[-70:]), flush=True)
    print("\nEverything passed." if not bad else f"\n{bad} set(s) of checks FAILED.")
    return 1 if bad else 0


if __name__ == "__main__":
    sys.exit(main())
