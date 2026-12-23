#!/usr/bin/env python3
"""tools/backup.sh: a copy that can be put back, kept where nobody else can read it, and never a broken one in its place."""
import glob
import os
import re
import shutil
import stat
import subprocess
import sys
import tempfile

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
failed = 0


def check(ok, what, seen=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok else f": {seen}"))
    failed += not ok


config = open(os.path.join(ROOT, "config.php"), encoding="latin-1").read()
host, user, password, base = (re.search(rf"'{k}' => '([^']*)'", config).group(1) for k in ("hostname", "username", "password", "database"))
client = [shutil.which("mariadb") or shutil.which("mysql"), "-h", host, "-u", user, f"-p{password}", "-N", "-B"]
other = base + "_back"


def rows(db, query):
    return subprocess.run([*client, db, "-e", query], capture_output=True, text=True, check=True, errors="replace").stdout


def backup(game=ROOT):
    return subprocess.run(["bash", os.path.join(ROOT, "tools", "backup.sh"), game, to], capture_output=True, text=True)


top = tempfile.mkdtemp()
to = os.path.join(top, "backups")
try:
    r = backup()
    made = glob.glob(to + "/*")
    check(r.returncode == 0 and len(made) == 1 and r.stdout + r.stderr == "", "one copy is made, without a word", (r, made))
    check(stat.S_IMODE(os.stat(to).st_mode) == 0o700 and stat.S_IMODE(os.stat(made[0]).st_mode) == 0o600, "nobody else on the server can read it")

    subprocess.run([*client, "-e", f"DROP DATABASE IF EXISTS `{other}`; CREATE DATABASE `{other}`"], check=True)
    dump = subprocess.run(["gunzip", "-c", made[0]], capture_output=True, check=True).stdout
    subprocess.run([*client, other], input=dump, check=True)
    for t in ("users", "userstats", "items", "settings", "v4_goods", "crimes"):
        check(rows(base, f"SELECT * FROM {t} ORDER BY 1, 2") == rows(other, f"SELECT * FROM {t} ORDER BY 1, 2") != "", f"put back, {t} is as it was")
    count = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()"
    check(rows(base, count) == rows(other, count), "and no table is missing", (rows(base, count), rows(other, count)))

    for day in range(1, 21):
        open(os.path.join(to, f"game-2020-01-{day:02d}-030000.sql.gz"), "w").close()
    open(os.path.join(to, "mine.sql.gz"), "w").close()
    r = backup()
    left = sorted(os.path.basename(f) for f in glob.glob(to + "/game-*"))
    check(r.returncode == 0 and len(left) == 14 and left[0] == "game-2020-01-09-030000.sql.gz", "the last fourteen are kept, and the oldest go first", left)
    check(os.path.exists(os.path.join(to, "mine.sql.gz")), "a file it did not make is left alone")

    wrong = os.path.join(top, "game")
    os.makedirs(wrong)
    r = backup(wrong)
    check(r.returncode != 0 and "config.php" in r.stderr, "it says so when there is no game there", r)
    with open(os.path.join(wrong, "config.php"), "w", encoding="latin-1") as f:
        f.write(config.replace(f"'{password}'", "'not \\\\ \"it'"))
    r = backup(wrong)
    now = sorted(os.path.basename(f) for f in glob.glob(to + "/game-*"))
    check(r.returncode != 0 and r.stderr != "" and now == left and not glob.glob(to + "/.part*"), "a copy that fails is not kept, costs no older one, and says so", (r, now))
finally:
    subprocess.run([*client, "-e", f"DROP DATABASE IF EXISTS `{other}`"])
    shutil.rmtree(top)
print("backup: all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
