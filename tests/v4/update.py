#!/usr/bin/env python3
"""A new version put on a site while people are playing (tools/update.sh, tools/deploy.sh, tools/upgrade.php, engine/Gate.php): nobody
meets half of it, a version that does not work is taken back, and whatever is cut off in the middle is finished once and not twice."""
import collections
import glob
import os
import re
import shutil
import signal
import socket
import stat
import subprocess
import sys
import tempfile
import threading
import time
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Session, sql  # noqa: E402

PORT = int(os.environ.get("MCC_TEST_PORT", "18199"))
failed = 0


def check(ok, what, seen=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok else f": {str(seen)[:900]}"), flush=True)
    failed += not ok


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def read(*path):
    with open(os.path.join(*path), encoding="latin-1", newline="") as f:
        return f.read()


def write(text, *path):
    with open(os.path.join(*path), "w", encoding="latin-1", newline="") as f:
        f.write(text)


def git(*cmd):
    subprocess.run(["git", "-c", "user.name=t", "-c", "user.email=t@example.com", *cmd], cwd=repo, check=True, capture_output=True)


def commit(message):
    git("add", "-A")
    git("commit", "-qm", message)


def step(n, *statements):
    write("<?php\nreturn [" + ", ".join('"' + s + '"' for s in statements) + "];\n", repo, "engine", "schema", f"{n}.php")


def update(wait=True, **env):
    p = subprocess.Popen(["bash", os.path.join(home, "copy", "tools", "update.sh")], cwd=top, env={**os.environ, "HOME": home, "LC_ALL": "C.UTF-8", **env}, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, errors="replace", start_new_session=True)
    if not wait:
        return p
    out, err = p.communicate(timeout=120)
    return p.returncode, out, err


def version(n):
    """Two files that only work together. Every page asks one for the other's number."""
    write(helpers + f"\nfunction half_a(): int {{ return {n}; }}\n", repo, "engine", "helpers.php")
    write(ui + f"\nif (half_a() !== {n}) {{ throw new LogicException('half a game'); }}\nfunction half_b(): int {{ return {n}; }}\n", repo, "engine", "mods", "Swift.php")
    write(f"<?php\n$MCC_BOOT = 'public';\nrequire 'engine/boot.php';\nwhile (ob_get_level()) {{ ob_end_clean(); }}\nif (half_a() !== {n} || half_b() !== {n}) {{ throw new LogicException('half a game'); }}\necho 'whole {n}';\n", repo, "whole.php")


def players(until):
    """Six people with the game open, and the city's clock, until the event is set. What each request was answered with."""
    seen, lock, n = [], threading.Lock(), []

    def play(i):
        s = who[i % 3]
        while not until.is_set():
            path = ("/index.php", "/explore.php", "/whole.php", "/gym.php", "/whole.php")[len(n) % 5]
            for _ in range(5):
                code, _, body = s.get(path)
                if code != 307:
                    break
            with lock:
                n.append(1)
                seen.append((code, "" if code in (200, 302) else re.sub(r"\s+", " ", re.sub("<[^>]+>", " ", body))[-300:]))
            time.sleep(0.05)

    def wind():
        while not until.is_set():
            r = subprocess.run(["php", os.path.join(site, "clock.php"), "code=" + secret], capture_output=True, text=True)
            with lock:
                seen.append(("clock", r.stdout + r.stderr) if r.returncode or not re.search(r"turns for residents|being updated|still at it", r.stdout) else ("clock", ""))
            time.sleep(0.4)
    ts = [threading.Thread(target=play, args=(i,)) for i in range(6)] + [threading.Thread(target=wind)]
    [t.start() for t in ts]
    return seen, ts


def during(work):
    until = threading.Event()
    seen, ts = players(until)
    try:
        time.sleep(1)
        out = work()
        time.sleep(1.5)
    finally:
        until.set()
        [t.join() for t in ts]
    odd = [x for x in seen if x[1] and x[0] != 503] + [x for x in seen if x[0] == 503 and "Nearly ready" not in x[1]]
    return out, odd, collections.Counter(x[0] for x in seen)


def whole():
    for _ in range(100):
        code, _, body = who[0].get("/whole.php")
        if code == 200:
            return body
        time.sleep(0.2)
    return code


def left_lying():
    return glob.glob(home + "/.lmcodes*") + glob.glob(site + "/.lmcodes*") + glob.glob(site + "/engine/gate-state.*[0-9n]")


def killed():
    """An update as it is left when the host stops everything: half of the files moved, and the old ones put by."""
    before = {f: read(site, f) for f in ("engine/helpers.php", "whole.php")}
    beside = os.path.join(home, ".lmcodes-new.abcdef")
    for f in before:
        os.makedirs(os.path.dirname(os.path.join(beside, "old", f)), exist_ok=True)
        shutil.move(os.path.join(site, f), os.path.join(beside, "old", f))
    write("<?php\nthrow new LogicException('half a game');\n", site, "whole.php")
    write("<?php\n", site, "engine", "mods", "Stray.php")
    write(before["engine/helpers.php"], site, "engine", "helpers.php")
    write("engine/helpers.php\nwhole.php\nengine/mods/Stray.php\n", beside, "changed")
    write(beside + "\n", home, "copy", ".git", "unfinished")
    return before, beside


def afresh():
    """A host that starts PHP again for every request, each with an empty memory, and does not let it write beside the game."""
    print("A host that starts PHP afresh for every page")
    small = os.path.join(top, "small")
    os.makedirs(small + "/engine")
    shutil.copytree(os.path.join(ROOT, "lib"), small + "/lib")
    shutil.copy(os.path.join(ROOT, "engine", "Gate.php"), small + "/engine")
    write("", small, "engine", "gate.lock")
    write("<?php\nrequire 'engine/Gate.php';\ngate_pass();\necho 'in';\n", small, "page.php")
    os.chmod(top, 0o711)
    os.chmod(small + "/engine", 0o555)
    root = os.geteuid() == 0

    def say(word, ago, n):
        for f in glob.glob(small + "/engine/gate-*"):
            os.chmod(small + "/engine", 0o755)
            os.remove(f)
        os.chmod(small + "/engine", 0o755)
        write("<?php exit;\n", small, "engine", f"gate-mark.{n}.php")
        os.utime(small + f"/engine/gate-mark.{n}.php", (1, 1))
        write(f"<?php exit; ?>\n{word} {time.time() - ago:.4f} {n}\npage.php\npart.php\n", small, "engine", "gate-state.php")
        os.chmod(small + "/engine", 0o555)

    def start(*more):
        with socket.socket() as s:
            s.bind(("127.0.0.1", 0))
            port = s.getsockname()[1]
        p = subprocess.Popen((["setpriv", "--reuid=65534", "--regid=65534", "--clear-groups"] if root else []) + ["php", "-d", "opcache.enable=1", "-d", "opcache.enable_cli=1", *more, "-S", f"127.0.0.1:{port}", "-t", small],
                             stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        for _ in range(200):
            try:
                socket.create_connection(("127.0.0.1", port), 1).close()
                break
            except OSError:
                time.sleep(0.02)
        return p, port

    def ask(port):
        with socket.create_connection(("127.0.0.1", port), 10) as s:
            s.sendall(b"GET /page.php HTTP/1.0\r\nHost: x\r\n\r\n")
            got = b""
            while x := s.recv(65536):
                got += x
        return int(got.split()[1])

    def says(port):
        with socket.create_connection(("127.0.0.1", port), 10) as s:
            s.sendall(b"GET /page.php HTTP/1.0\r\nHost: x\r\n\r\n")
            got = b""
            while x := s.recv(65536):
                got += x
        return got.split(b"\r\n\r\n", 1)[1].decode("latin-1") if got.split()[1] == b"200" else int(got.split()[1])

    def version(n):
        write(f"<?php\nrequire 'engine/Gate.php';\ngate_pass();\necho 'page {n}, ';\nrequire 'part.php';\n", small, "page.php")
        write(f"<?php\necho 'part {n}';\n", small, "part.php")

    def one_each(times, *more):
        out = []
        for _ in range(times):
            p, port = start(*more)
            try:
                out.append(ask(port))
            finally:
                p.kill()
                p.wait()
        return out
    say("fresh", 10, 1)
    out = one_each(5)
    check(out == [200] * 5, "ten seconds after an update each of them is let in", out)
    out = one_each(3, "-d", "disable_functions=opcache_get_status")
    check(out == [200] * 3, "also where the host does not say how old a memory is", out)
    time.sleep(1.1)
    say("shut", 60, 2)
    out = one_each(3)
    check(out == [200] * 3, "and after an update that was killed", out)
    say("fresh", 0, 3)
    out = []
    while len(out) < 30 and out[-1:] != [200]:
        out += one_each(1)
    check(out[-1] == 200 and len(out) < 15, "in the first second a browser is not sent round so often that it gives up", out)
    p, port = start()
    try:
        ask(port)
        time.sleep(1.1)
        say("fresh", 0, 4)
        out = [ask(port), ask(port)]
        say("shut", 60, 5)
        os.utime(small + "/page.php")
        out += [ask(port), ask(port)]
    finally:
        p.kill()
        p.wait()
    check(out == [307, 200, 307, 200], "one that was there before forgets the old files first, once for each update", out)

    kept = os.path.join(top, "kept")
    os.makedirs(kept)
    os.chmod(kept, 0o777)
    disk = ("-d", f"opcache.file_cache={kept}", "-d", "opcache.validate_timestamps=0", "-d", "opcache.file_update_protection=0")
    version(1)
    say("open", 600, 6)
    out = []
    for again in (False, True):
        if again:
            time.sleep(1.1)
            version(2)
            say("fresh", 1, 7)
        p, port = start(*disk)
        try:
            out += [says(port), says(port)]
        finally:
            p.kill()
            p.wait()
    check(out[:2] == ["page 1, part 1"] * 2 and out[3] == "page 2, part 2" and out[2] in (307, out[3]), "one that keeps what it has compiled on the disk does not bring the old files back from there", out)

    def browser(ago, n, *more):                               # as a browser goes round, with the cookies it is given
        version(n)
        say("fresh", ago, n)
        out, jar = [], ""
        while len(out) < 20 and (not out or out[-1] == 307):
            p, port = start(*more)
            try:
                with socket.create_connection(("127.0.0.1", port), 10) as s:
                    s.sendall(f"GET /page.php HTTP/1.0\r\nHost: x\r\nCookie: {jar}\r\n\r\n".encode())
                    got = b""
                    while x := s.recv(65536):
                        got += x
            finally:
                p.kill()
                p.wait()
            head, body = got.decode("latin-1").split("\r\n\r\n", 1)
            m = re.search(r"Set-Cookie: (mcc_gate=[^;]+)", head)
            jar = m.group(1) if m else jar
            out.append(body if " 200 " in head.split("\r\n")[0] else int(head.split()[1]))
        return out
    out = browser(200, 20, *disk)
    check(len(out) < 15 and out[-1] == "page 20, part 20", "a new one for every page, with old files on the disk, is not asked for ever", out)
    out = browser(130, 21, "-d", "disable_functions=opcache_get_status", "-d", "opcache.revalidate_freq=300", "-d", "opcache.file_update_protection=0")
    check(len(out) < 15 and out[-1] == "page 21, part 21", "nor for as long as the host's longest wait", out)
    version(2)

    gate = os.path.join(small, "engine", "Gate.php")
    text = open(gate, encoding="latin-1", newline="").read()
    os.chmod(small + "/engine", 0o755)
    write(re.sub(r"(const MCC_GATE_STALE_MOST = )[\d.]+", r"\g<1>4.0", text), small, "engine", "Gate.php")         # so that nobody has to wait two minutes here
    say("open", 600, 8)
    p, port = start("-d", "opcache.revalidate_freq=300", "-d", "opcache.file_update_protection=0")
    try:
        out = [says(port)]
        time.sleep(1.1)
        version(3)
        say("fresh", 0, 9)
        time.sleep(4.5)
        out += [says(port), says(port)]
    finally:
        p.kill()
        p.wait()
    check(out == ["page 2, part 2", 307, "page 3, part 3"], "and one that looks at its files every five minutes never makes a page of both", out)


top = tempfile.mkdtemp()
server = None
try:
    repo, home = os.path.join(top, "repo"), os.path.join(top, "home")
    site = os.path.join(home, "public_html")
    os.makedirs(site)
    shutil.copytree(ROOT, repo, ignore=shutil.ignore_patterns(".git", "vendor", "__pycache__", "config.php", ".smoke-server.log"))
    git("init", "-q")
    helpers, ui, boot = read(repo, "engine", "helpers.php"), read(repo, "engine", "mods", "Swift.php"), read(repo, "engine", "boot.php")
    gate = read(repo, "engine", "Gate.php")
    asks = re.search(r"if \(is_file\(__DIR__ \. '/gate\.lock'\)\) \{\n.*?\n\}\n", boot, re.S).group(0)

    # an older game, which has not heard of the gate
    version(1)
    write(boot.replace(asks, ""), repo, "engine", "boot.php")
    os.remove(os.path.join(repo, "engine", "Gate.php"))
    write("<?php\nfunction moved_house(): int { return 1; }\n", repo, "engine", "mods", "OldHouse.php")
    commit("one")
    subprocess.run(["git", "clone", "-q", repo, os.path.join(home, "copy")], check=True)
    code, out, err = update()
    check(code == 0 and err == "", "an older game is on the site", (out, err))
    shutil.copy(os.path.join(ROOT, "config.php"), site)
    secret = re.search(r"'code' => '(\w+)'", read(site, "config.php")).group(1)
    server = subprocess.Popen(["php", "-d", "opcache.enable=1", "-d", "opcache.enable_cli=1", "-d", "opcache.revalidate_freq=3", "-d", "display_errors=0", "-S", f"127.0.0.1:{PORT}", "-t", site],
                              cwd=site, env=dict(os.environ, PHP_CLI_SERVER_WORKERS="8"), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True)
    for _ in range(50):
        try:
            urllib.request.urlopen(f"http://127.0.0.1:{PORT}/login.php", timeout=2)
            break
        except Exception:
            time.sleep(0.2)
    who = [Session(f"http://127.0.0.1:{PORT}") for _ in range(3)]
    for i, s in enumerate(who):
        check(s.login(f"player{i + 1}", f"playerpass{i + 1}")[0], f"player {i + 1} is playing it")
    check(whole() == "whole 1", "and it is whole")

    print("The first version that knows the gate")
    version(2)
    write(boot, repo, "engine", "boot.php")
    write(gate, repo, "engine", "Gate.php")
    git("mv", "engine/mods/OldHouse.php", "engine/mods/NewHouse.php")
    step(901, "ALTER TABLE t_nowhere ADD COLUMN a INT")
    commit("one that fails")
    (code, out, err), odd, n = during(update)
    check(code != 0 and not odd and whole() == "whole 1" and os.path.exists(os.path.join(site, "engine", "Gate.php")) and os.path.exists(os.path.join(site, "engine", "mods", "OldHouse.php")), "if it fails the old game comes back, with the gate, and nobody notices", (code, err, n, odd[:3], whole()))
    sql("DELETE FROM v4_faults")
    shutil.rmtree(home + "/backups-before-updates")
    step(901, "ALTER TABLE users ADD COLUMN t_half INT NOT NULL DEFAULT 0", "UPDATE users SET t_half = t_half + 1")
    step(902, "CREATE TABLE IF NOT EXISTS t_new (a INT PRIMARY KEY) ENGINE=InnoDB", "INSERT IGNORE INTO t_new VALUES (1)")
    commit("two")
    (code, out, err), odd, n = during(update)
    check(code == 0 and err == "" and "two" in out, "it goes up while people play", (out, err))
    check(not odd and n[200] > 20, "and nobody meets half a game, or a file that is not there", (n, odd[:3]))
    check(whole() == "whole 2", "the new one is what they have now", whole())
    check(not os.path.exists(os.path.join(site, "engine", "mods", "OldHouse.php")), "a file that moved is only in its new place")
    had = one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'")
    check(had.endswith("901,902") and one("SELECT MAX(t_half) + MIN(t_half) FROM users") == "2", "the database came along, each step once", had[-30:])
    copies = glob.glob(home + "/backups-before-updates/before-*.sql.gz")
    check(len(copies) == 1 and stat.S_IMODE(os.stat(copies[0]).st_mode) == 0o600 and stat.S_IMODE(os.stat(os.path.dirname(copies[0])).st_mode) == 0o700, "there is a copy of the database from before, which nobody else can read", copies)
    was = subprocess.run(["gunzip", "-c", copies[0]], capture_output=True).stdout
    check(b"CREATE TABLE `users`" in was and b"t_half" not in was, "as it was before")
    check(left_lying() == [], "nothing is left lying about", left_lying())
    check(who[0].get("/engine/gate-state.php")[2] == "", "what the gate says is not for browsers")

    print("The next one")
    version(3)
    commit("three")
    (code, out, err), odd, n = during(update)
    check(code == 0 and not odd and whole() == "whole 3", "goes the same way", (err, n, odd[:3]))
    check(len(glob.glob(home + "/backups-before-updates/*")) == 1, "a version that changes no table needs no copy")

    print("One that does not work")
    version(4)
    step(903, "UPDATE users SET t_half = t_half + 10", "ALTER TABLE t_nowhere ADD COLUMN a INT")
    write("<?php\n", repo, "engine", "mods", "OnlyFour.php")
    commit("four")
    (code, out, err), odd, n = during(update)
    check(code != 0 and "t_nowhere" in err and "old files back" in err, "the owner is told what is wrong with it", (code, out, err))
    check(not odd and whole() == "whole 3" and not os.path.exists(os.path.join(site, "engine", "mods", "OnlyFour.php")), "and the game goes on as it was", (n, odd[:3], whole()))
    check([update()[0] != 0 for _ in range(2)] == [True, True] and update() == (0, "", ""), "it is tried three times and then left, without a word")
    check(one("SELECT MAX(t_half) FROM users") == "11", "what the step had done before it broke was done once, however often it was tried", one("SELECT MAX(t_half) FROM users"))
    # put right with its statements in another order, and a step before it that comes late
    step(903, "CREATE TABLE IF NOT EXISTS t_somewhere (a INT)", "UPDATE users SET  t_half = t_half + 10", "INSERT INTO t_somewhere VALUES (1)")
    step(900, "UPDATE users SET t_half = t_half + 0", "ALTER TABLE t_new ADD COLUMN c INT")
    commit("five")
    code, out, err = update()
    check(code == 0 and whole() == "whole 4" and one("SELECT MAX(t_half) FROM users") == "11" and one("SELECT COUNT(*) FROM t_somewhere") == "1", "a newer one that is right goes on from there", (out, err, whole(), one("SELECT MAX(t_half) FROM users")))

    print("One that is killed among the files, and the next does not work either")
    before, beside = killed()
    version(40)
    step(904, "ALTER TABLE t_nowhere ADD COLUMN a INT")
    commit("five and a half")
    code, out, err = update()
    check(code != 0 and all(read(site, f) == t for f, t in before.items()) and not os.path.exists(os.path.join(site, "engine", "mods", "Stray.php")) and whole() == "whole 4", "the game goes back to what it was before both", (out, err, whole()))
    os.utime(beside, (1, 1))
    os.remove(os.path.join(repo, "engine", "schema", "904.php"))

    print("One that is wrong on the face of it")
    said = read(site, "engine", "gate-state.php")
    version(41)
    write("<?php\n$price = 'five' '\xa3 5';\n", repo, "engine", "mods", "Typo.php")       # PHP will quote the pound sign, which is not UTF-8
    commit("a slip of the pen")
    code, out, err = update()
    check(code != 0 and "Typo.php" in err and "Nothing was changed" in err and "gate.lock" not in err, "a file PHP cannot read stops it", (code, out, err))
    before, beside = killed()
    git("commit", "-q", "--allow-empty", "-m", "the same slip again")
    code, out, err = update()
    check(code != 0 and "Typo.php" in err and "old files back" in err and all(read(site, f) == t for f, t in before.items()) and not os.path.exists(os.path.join(site, "engine", "mods", "Stray.php")) and whole() == "whole 4",
          "after one that was killed the game goes back to what it was before both", (code, out, err, whole()))
    said = read(site, "engine", "gate-state.php")
    os.utime(beside, (1, 1))
    settings = read(site, "config.php")
    write(re.sub(r"'hostname' => '[^']*'", "'hostname' => '127.0.0.1:9'", settings), site, "config.php")
    git("commit", "-q", "--allow-empty", "-m", "and again")
    code, out, err = update()
    write(settings, site, "config.php")
    check(code != 0 and "Typo.php" in err and "Nothing was changed" in err, "it is found out as well when the database does not answer", (code, out, err))
    os.remove(os.path.join(repo, "engine", "mods", "Typo.php"))
    step(905, "ALTER TABLE t_nowhere ADD COLUMN a INT")
    os.rename(os.path.join(repo, "engine", "schema", "905.php"), os.path.join(repo, "engine", "schema", "905-one.php"))
    shutil.copy(os.path.join(repo, "engine", "schema", "905-one.php"), os.path.join(repo, "engine", "schema", "0905-two.php"))
    commit("two of one number")
    code, out, err = update()
    check(code != 0 and "numbered 905\n" in err and "Nothing was changed" in err, "and so do two database steps of one number", (code, out, err))
    check(whole() == "whole 4" and read(site, "engine", "gate-state.php") == said and left_lying() == [], "the game was not shut for either of them", (whole(), left_lying()))
    for f in ("905-one.php", "0905-two.php"):
        os.remove(os.path.join(repo, "engine", "schema", f))

    print("One that will not load at all")
    version(5)
    write("<?php\nfunction half_b(): int { return 9; }\n", repo, "engine", "mods", "Broken.php")
    commit("six")
    (code, out, err), odd, n = during(update)
    check(code != 0 and not odd and whole() == "whole 4", "never reaches a player", (code, err, n, odd[:3]))
    check(sql("SELECT page FROM v4_faults") == [["update"]], "and staff can read why on the health page", sql("SELECT page, what FROM v4_faults"))
    sql("DELETE FROM v4_faults")

    print("One that is killed")
    os.remove(os.path.join(repo, "engine", "mods", "Broken.php"))
    step(904, "SELECT SLEEP(3)", "UPDATE users SET t_half = t_half + 100")
    commit("seven")
    p = update(wait=False)
    for _ in range(300):
        if one("SELECT COUNT(*) FROM information_schema.processlist WHERE info LIKE 'SELECT SLEEP(3)%' AND db = DATABASE()") == "1":
            break
        time.sleep(0.1)
    code, head, body = who[1].get("/whole.php")
    check(code == 503 and "Nearly ready" in body and head.get("Retry-After"), "while it is shut a page says so, and when to come back", (code, body[-200:]))
    timer = subprocess.run(["php", os.path.join(site, "clock.php"), "code=" + secret], capture_output=True, text=True)
    check(timer.returncode == 0 and timer.stdout == "The game is being updated\n", "and the clock leaves it for a minute", timer)
    os.killpg(p.pid, signal.SIGKILL)
    p.wait()
    at = time.time()
    check(whole() == "whole 5" and time.time() - at < 15, "a killed update does not leave the game shut", (whole(), time.time() - at))
    code, out, err = update()
    check(code == 0 and one("SELECT MAX(t_half) FROM users") == "111", "the next one finishes the work, and does nothing twice", (out, err, one("SELECT MAX(t_half) FROM users")))
    left = [f for f in left_lying()]
    check(len(left) == 1, "what the killed one left is kept for an hour, in case it is still at it", left)
    os.utime(left[0], (1, 1))
    version(6)
    commit("eight")
    update()
    check(left_lying() == [] and whole() == "whole 6", "and then goes", left_lying())

    afresh()

    print("Without the script: files put up by hand, and pages that find the database behind")
    write("<?php\nreturn ['SELECT SLEEP(1)', 'UPDATE users SET t_half = t_half + 1000', 'SELECT SLEEP(1)', 'UPDATE users SET t_half = t_half + 1000'];\n", site, "engine", "schema", "905.php")
    until = threading.Event()
    seen, ts = players(until)
    time.sleep(5)
    until.set()
    [t.join() for t in ts]
    odd = [x for x in seen if x[1] and x[0] != 503] + [x for x in seen if x[0] == 503 and "Nearly ready" not in x[1]]
    check(not odd and one("SELECT MAX(t_half) FROM users") == "2111", "six pages and the clock at once do it one time", (odd[:3], one("SELECT MAX(t_half) FROM users")))
    # cut off half way: as when the host stops the page that was at it
    write("<?php\nreturn ['UPDATE users SET t_half = t_half + 10000', 'ALTER TABLE users ADD COLUMN t_more INT NOT NULL DEFAULT 0', 'SELECT SLEEP(2)', 'UPDATE users SET t_half = t_half + 10000'];\n", site, "engine", "schema", "906.php")
    p = subprocess.Popen(["php", os.path.join(site, "clock.php"), "code=" + secret], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(300):
        if one("SELECT COUNT(*) FROM information_schema.processlist WHERE info LIKE 'SELECT SLEEP(2)%' AND db = DATABASE()") == "1":
            break
        time.sleep(0.05)
    p.kill()
    p.wait()
    whole()
    who[0].get("/index.php")
    for _ in range(40):
        if (one("SELECT conf_value FROM settings WHERE conf_name = 'engine_schema_steps'") or "").endswith("906"):
            break
        time.sleep(0.3)
        who[0].get("/index.php")
    check(one("SELECT MAX(t_half) FROM users") == "22111", "a page that is stopped half way through a step is followed by one that goes on from there", one("SELECT MAX(t_half) FROM users"))

    print("A server whose command-line PHP cannot run the game")
    weak = os.path.join(top, "weak")
    os.mkdir(weak)
    write(f'#!/bin/sh\nexec "{shutil.which("php")}" -n "$@"\n', weak, "php")               # no php.ini, so no mysqli
    os.chmod(os.path.join(weak, "php"), 0o755)
    copies = sorted(glob.glob(home + "/backups-before-updates/*"))
    version(7)
    step(907, "CREATE TABLE IF NOT EXISTS t_weak (a INT)")
    commit("nine")
    code, out, err = update(PATH=weak + ":" + os.environ["PATH"])
    check(code == 0 and "nine" in out and "cannot run the game" in err and "not copied first" in err, "the owner is told that the database is not copied first", (code, out, err))
    check(sorted(glob.glob(home + "/backups-before-updates/*")) == copies and one("SHOW TABLES LIKE 't_weak'") is None, "and that is so: no copy, and the step is still to come")
    whole()
    who[0].get("/index.php")                    # whole.php is a public page, and those leave the database as it is
    check(whole() == "whole 7" and one("SHOW TABLES LIKE 't_weak'") == "t_weak", "the first page a player opens does it", whole())
    faults = one("SELECT GROUP_CONCAT(page, ' ', LEFT(what, 200)) FROM v4_faults")
    check(faults in (None, "NULL"), "and no page broke in all of this", faults)
finally:
    if server:
        os.killpg(server.pid, signal.SIGTERM)
        server.wait()
    if os.path.isdir(os.path.join(top, "small", "engine")):
        os.chmod(os.path.join(top, "small", "engine"), 0o755)          # afresh() leaves it shut, and only root may clear away what is in there
    shutil.rmtree(top)
print("update: all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
