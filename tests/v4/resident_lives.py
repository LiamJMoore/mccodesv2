#!/usr/bin/env python3
"""LMCodes: residents' lives and the great houses: a life on a profile, dynasties.php, and what is below them.  python3 tests/v4/resident_lives.py  (needs a fresh game from tools/dev/setup.php)"""
import gzip
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
sys.path.insert(0, os.path.join(ROOT, "tools", "dev"))
from gamelib import Server, Session, sql  # noqa: E402

failed = 0
BAD = re.compile(r"Warning:|Fatal error|Notice:|Deprecated:|lights went out")


def check(ok, what, detail=""):
    global failed
    print(("ok    " if ok else "FAIL  ") + what + ("" if ok or detail == "" else f"\n      {str(detail)[:600]}"), flush=True)
    failed += 0 if ok else 1


def one(q):
    r = sql(q)
    return r[0][0] if r else None


def page_of(body):
    return body.split('<div class="page">')[1].split('class="foot"')[0]


with Server(int(os.environ.get("MCC_TEST_PORT", 8765))) as srv:
    p = Session(srv.base)
    check(p.login("player1", "playerpass1")[0], "logged in")
    b = page_of(p.get("/dynasties.php")[2])
    check("No houses yet" in b and "gh-list" not in b, "with no houses, the page says so")
    check("No such house" in p.get("/dynasties.php?h=77")[2] and not BAD.search(p.get("/dynasties.php?h[]=1")[2]), "and there is no such house, whatever is asked for")
    code, _, b = Session(srv.base).get("/dynasties.php")
    check(code in (301, 302) or "gh-" not in b and "No houses yet" not in b, "nobody sees it from outside", code)

    r = subprocess.run(["php", "tests/v4/resident_lives_engine.php"], cwd=ROOT, capture_output=True, text=True, errors="replace")
    print(r.stdout.replace("\nall good\n", "").rstrip())
    check(r.returncode == 0, "resident_lives_engine.php passes", r.stderr or r.stdout[-300:])

    print("The pages")
    # forty houses at their fullest, with a tie wherever there can be one: the most there is to draw
    sql("DELETE FROM v4_great_ties")
    sql("DELETE FROM v4_great")
    sql("UPDATE v4_lives SET house = 0, kin = '', parent = 0, spouse = 0, heir = 0, gone = 0")
    here = [int(r[0]) for r in sql("SELECT userid FROM v4_residents WHERE state = 1 ORDER BY userid")]
    crest = "banner.chief.plum.bone.hat"
    for i in range(40):
        sql(f"INSERT INTO v4_great (id, name, crest, motto, founder, head, city, fame, standing, size, known, made, due) VALUES ({i + 1}, 'House{chr(65 + i % 26)}{chr(97 + i // 26)}', '{crest}', {i % 5}, {here[i]}, {here[i]}, 1, 5, {200 - i}, 1, 'gang', 1700000000, 4000000000)")
        sql(f"UPDATE v4_lives SET house = {i + 1}, kin = 'first' WHERE userid = {here[i]}")
    fam = here[40:61]
    kin = ["sibling", "wed", "cousin", "grown", "heir", "kin"]
    for n, who in enumerate(fam):
        sql(f"UPDATE v4_lives SET house = 1, kin = '{kin[n % 6]}', parent = {here[0] if n < 6 else fam[n - 6]}, gone = {1700000000 if n > 15 else 0} WHERE userid = {who}")
    sql(f"UPDATE v4_lives SET spouse = {fam[1]}, wed = 1700000000, heir = {fam[4]} WHERE userid = {here[0]}")
    sql(f"UPDATE v4_lives SET spouse = {here[0]}, wed = 1700000000 WHERE userid = {fam[1]}")
    for i in range(1, 9):
        sql(f"INSERT INTO v4_great_ties (a, b, kind, why, x, y, won_a, won_b, began, at) VALUES ({i}, {i + 9}, '{'feud' if i % 2 else 'kin'}', '{'trade' if i % 2 else 'wed'}', {here[i - 1]}, {here[i + 8]}, 3, 1, 1700000000, 1700000000)")
    sql(f"INSERT INTO v4_great_ties (a, b, kind, why, began, at) VALUES (1, 2, 'past', 'war', 1700000000, 1700000000)")
    sql(f"UPDATE users SET username = '<b>Mal</b> O\\'Dell (resident)' WHERE userid = {here[0]}")
    sql("DELETE FROM v4_life_lines")
    for n in range(14):
        sql(f"INSERT INTO v4_life_lines (userid, at, kind, big, house, text) VALUES ({here[0]}, {1700000000 + n * 86400}, 'want', {2 if n % 2 else 4}, 1, 'did <i>thing</i> number {n}')")

    b = page_of(p.get("/dynasties.php")[2])
    check(len(re.findall("class='gh-n'", b)) == 40 and b.index("HouseAa</a>") < b.index("HouseBa</a>"), "every house is in the list, the greatest first")
    check(b.count("<path class='feud'") == 2 and b.count("<path class='kin'") == 2 and "<path class='past'" not in b, "the table seats the greatest dozen with a tie, draws what is so today between them, and nothing that is past", (b.count("<path class='feud'"), b.count("<path class='kin'")))
    check("played by the computer" in b, "and it says who these people are")
    h = page_of(p.get("/dynasties.php?h=1")[2])
    tree = re.search(r"<svg class='gh-tree'.*?</svg>\s*</div>", h, re.S).group(0)
    check(all(f"viewuser.php?u={w}'" in tree for w in [here[0], *fam]) and tree.count("class='t-name'") == 22, "the tree has everybody in it, once", tree.count("class='t-name'"))
    check("Hung up their coat, Nov 2023" in tree and "<path class='t-wed'" in tree, "those who have gone, and who married whom")
    check("<b>Mal" not in h and "<i>thing" not in h and "&lt;b&gt;Mal" in h, "a name and a line are shown, not run")
    check("It began over customers" in h and "3 won, 1 lost" in h and "First to be 8 ahead has it" in h, "a feud has its cause and its score", re.findall(r"gh-feud.{0,500}", h)[:1])
    for a, b, says in ((fam[0], fam[2], 'married One Side'), (fam[2], fam[0], 'married Other Side')):
        sql(f"INSERT INTO v4_life_lines (userid, at, kind, big, other, house, text) VALUES ({a}, 1790000000, 'wed', 4, {b}, 1, '{says}')")
    twice = page_of(p.get("/dynasties.php?h=1")[2])
    check(twice.count("married O") == 1, "a wedding of two of the house is remembered once", twice.count("married O"))
    check("They would have to ask who you are" in h, "what they make of a player who has done nothing")
    sql(f"INSERT INTO v4_resident_bonds (resident, userid, standing, note) VALUES ({here[0]}, 2, -5, 'beat') ON DUPLICATE KEY UPDATE standing = -5")
    check("wish they did not" in p.get("/dynasties.php?h=1")[2], "and of one who has")

    v = page_of(p.get(f"/viewuser.php?u={here[0]}")[2])
    life = re.search(r"<section class='rp gh-life'>.*?</section>", v, re.S).group(0)
    check("Their life so far" in life and "Got off the train with one bag" in life and life.count("<li>") == 7, "a profile has six lines and an arrival", life.count("<li>"))
    check(life.index("number 2") < life.index("number 12") if "number 2" in life else "number 12" in life, "the greater ones, in the order they happened")
    check("dynasties.php?h=1" in life and f"u={fam[1]}'" in life and f"u={fam[4]}'" in life and "<i>thing" not in life, "with their family, whom they married and who comes after them")
    check("gh-life" not in p.get("/viewuser.php?u=3")[2], "a player's profile has none of this")
    quiet = here[-1]
    sql(f"DELETE FROM v4_life_lines WHERE userid = {quiet}")
    sql(f"UPDATE v4_lives SET house = 0, spouse = 0, heir = 0 WHERE userid = {quiet}")
    check("gh-life" not in p.get(f"/viewuser.php?u={quiet}")[2], "nor has a resident with nothing to tell")
    sql("UPDATE v4_great SET ended = 1700000000 WHERE id = 3")
    check("is no more" in p.get("/dynasties.php?h=3")[2] and "h=3'" not in page_of(p.get("/dynasties.php")[2]), "a house that has closed is off the list, and its page says so")
    check("dynasties.php" in page_of(p.get("/residents.php")[2]) and "dynasties.php" in page_of(p.get("/helptutorial.php?t=folk")[2]), "the residents' page and the guide say where it is")

    print("What it costs")
    for page in ("dynasties.php", "dynasties.php?h=1", f"viewuser.php?u={here[0]}"):
        p.get("/" + page)
        code, _, b = p.get("/" + page)
        n, size = int(re.search(r'class="foot">(\d+) queries', b).group(1)), len(gzip.compress(b.encode("latin-1")))
        check(code == 200 and n <= 24 and size <= 24000 and not BAD.search(b), f"{page}: {n} queries, {size} bytes", BAD.findall(b))
    log = open(os.path.join(ROOT, ".smoke-server.log"), encoding="latin-1").read()
    check(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|SQL", log), "and nothing went wrong behind them", re.findall(r".*(?:PHP (?:Warning|Fatal|Notice)|SQL).*", log)[:3])
print("\n" + (f"{failed} failed" if failed else "all good"))
sys.exit(1 if failed else 0)
