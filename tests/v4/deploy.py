#!/usr/bin/env python3
"""tools/deploy.sh, which cPanel runs to put the game on a site: what it copies, what it leaves alone, and what it takes away."""
import os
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


def run(*cmd, **env):
    r = subprocess.run(cmd, cwd=repo, env={**os.environ, **env}, capture_output=True, text=True)
    if r.returncode:
        sys.exit(f"{cmd}: {r.stdout}{r.stderr}")
    return r.stdout


def commit(message):
    run("git", "add", "-A")
    run("git", "-c", "user.name=t", "-c", "user.email=t@example.com", "commit", "-qm", message)


def has(name):
    return os.path.exists(os.path.join(site, name))


def write(folder, name, text):
    with open(os.path.join(folder, name), "w") as f:
        f.write(text)


top = tempfile.mkdtemp()
try:
    repo, site = os.path.join(top, "repo"), os.path.join(top, "public_html")
    os.makedirs(site, 0o750)
    os.chmod(site, 0o750)
    # the files as they are now, in a repository of their own (.gitignore keeps config.php out of it)
    shutil.copytree(ROOT, repo, ignore=shutil.ignore_patterns(".git", "vendor", "__pycache__"))
    run("git", "init", "-q")
    write(repo, "old page.php", "<?php\n")
    commit("one")
    check("config.php" not in run("git", "ls-files").split("\n"), "config.php is not in the repository")

    with open(os.path.join(repo, ".cpanel.yml")) as f:
        check("/bin/bash tools/deploy.sh" in f.read(), "cPanel is told to run it")
    run("bash", "tools/deploy.sh", HOME=top)                # as cPanel does: into public_html
    check(all(has(n) for n in ("index.php", "installer.php", "dbdata.sql", "engine/boot.php", "css", "old page.php")), "a new site gets the game and its installer")
    check(not any(has(n) for n in ("tests", "tools", "docs", ".git", ".github", ".cpanel.yml", "docker-compose.yml")), "and none of the workshop", os.listdir(site))
    bare = [d for d, ds, fs in os.walk(site) if not any(f in ("index.php", "index.html") for f in fs)]
    check(not bare, "no folder shows a list of its files", bare[:5])
    open_to_all = [os.path.join(d, n) for d, ds, fs in os.walk(site) for n in ds + fs if os.stat(os.path.join(d, n)).st_mode & 0o022]
    check(not open_to_all, "nobody else may write to any of it", open_to_all[:3])
    check(stat.S_IMODE(os.stat(site).st_mode) == 0o750, "the folder keeps its own rights", oct(os.stat(site).st_mode))

    write(site, "config.php", "<?php // mine\n")
    write(site, "mine.txt", "mine")
    for n in ("installer.php", "installer_head.php", "installer_foot.php"):
        os.remove(os.path.join(site, n))
    os.remove(os.path.join(repo, "old page.php"))
    write(repo, "new page.php", "<?php\n")
    commit("two")
    for time in ("an update", "the same update again"):
        run("bash", "tools/deploy.sh", HOME=top)
        with open(os.path.join(site, "config.php")) as f:
            check(f.read() == "<?php // mine\n", f"{time} leaves config.php alone")
        check(has("mine.txt") and has("new page.php"), f"{time} brings new files and keeps the owner's own")
        check(not has("old page.php"), f"{time} takes away a page the game no longer has")
        check(not has("installer.php") and not has("installer_head.php"), f"{time} does not bring the installer back")

    # the timer: tools/update.sh in a copy of the repository, as cPanel makes one
    home, copy = os.path.join(top, "home"), os.path.join(top, "home", "copy")
    os.makedirs(os.path.join(home, "public_html"))
    run("git", "clone", "-q", repo, copy)

    def tick():
        return subprocess.run(["bash", os.path.join(copy, "tools", "update.sh")], cwd=top, env={**os.environ, "HOME": home}, capture_output=True, text=True)

    live = os.path.join(home, "public_html", "new page.php")
    r = tick()
    check(r.returncode == 0 and os.path.exists(live), "the timer puts the game on the site", r)
    os.remove(live)
    r = tick()
    check(r.returncode == 0 and r.stdout + r.stderr == "" and not os.path.exists(live), "and does nothing, quietly, when nothing is new", r)
    write(repo, "new page.php", "<?php // newer\n")
    commit("three")
    r = tick()
    with open(live) as f:
        check("newer" in f.read() and "three" in r.stdout, "a change on GitHub reaches the site by itself", r)
    subprocess.run(["git", "-c", "user.name=t", "-c", "user.email=t@example.com", "commit", "-q", "--allow-empty", "-m", "mine"], cwd=copy, check=True)
    write(repo, "new page.php", "<?php // newest\n")
    commit("four")
    r = tick()
    with open(live) as f:
        check(r.returncode != 0 and r.stderr != "" and "newest" not in f.read(), "a copy somebody has changed is not overwritten, and it says so", r)
finally:
    shutil.rmtree(top)
print("deploy: all good" if not failed else f"{failed} failed")
sys.exit(1 if failed else 0)
