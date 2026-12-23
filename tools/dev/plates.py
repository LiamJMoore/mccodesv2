#!/usr/bin/env python3
"""Draws the nameplates: writes images/plates. Every plate is 240 by 40 and drawn here; the middle is kept dark, because a name goes on it.
To add one: a function below, its key in PLATES, and a line in MCC_PLATES (engine/mods/Plates.php). Then: python3 tools/dev/plates.py"""
import math
import os
import random

OUT = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), "images", "plates")


def r(x, y, w, h, f, more=""):
    return f"<rect x='{x:g}' y='{y:g}' width='{w:g}' height='{h:g}' fill='{f}' {more}/>"


def c(x, y, q, f, more=""):
    return f"<circle cx='{x:g}' cy='{y:g}' r='{q:g}' fill='{f}' {more}/>"


def p(d, f="none", s="", w=0, more=""):
    return f"<path d='{d}' fill='{f}'" + (f" stroke='{s}' stroke-width='{w:g}'" if s else "") + f" {more}/>"


def both(art):
    """The same at both ends, mirrored."""
    return f"<g>{art}</g><g transform='translate(240) scale(-1 1)'>{art}</g>"


def bricks():
    q = random.Random(4)
    o = r(0, 0, 240, 40, "#2A1512")
    for row in range(5):
        for i in range(-1, 13):
            o += r(i * 20 + (row % 2) * 10 + .8, row * 8 + .8, 18.4, 6.4, q.choice(["#6E2F25", "#7C382B", "#5E281F"]))
    return o + p("M8 30C14 6 22 34 30 10S44 30 50 12", s="#E8B53A", w=3.4, more="stroke-linecap='round'") + p("M190 12c10 22 14-6 22 14s12-16 20-4", s="#4FC3C8", w=3.4, more="stroke-linecap='round'")


def ring():
    o = r(0, 0, 240, 40, "#14202B") + r(0, 31, 240, 9, "#C9C2B0")
    for y, f in ((7, "#C9382F"), (15, "#E9E3D3"), (23, "#2F6DB5")):
        o += r(0, y, 240, 2.6, f)
    return o + both(r(10, 2, 9, 38, "#C9382F") + r(12, 2, 2.4, 38, "#E7796F"))


def iron():
    plates = r(34, 16, 200, 7, "#8C939B") + r(34, 16, 200, 2, "#C3C9CF")
    for x, h, f in ((10, 34, "#B23A2E"), (18, 28, "#2B5C96"), (25, 20, "#D0A02E")):
        plates += r(x, 20 - h / 2, 6, h, f, "rx='1.500'") + r(x, 20 - h / 2, 1.6, h, "#fff", "opacity='.3'")
    return r(0, 0, 240, 40, "#17191C") + both(plates + r(4, 16, 6, 7, "#C3C9CF"))


def quay():
    q = random.Random(9)
    o = r(0, 0, 240, 40, "#12303B") + r(0, 33, 240, 7, "#0A1B22")
    for x, y in ((4, 23), (32, 23), (4, 12), (180, 23), (208, 23), (208, 12)):
        f = q.choice(["#B5482E", "#C98A2B", "#3E7C6B", "#7B4A6A"])
        o += r(x, y, 27, 10, f) + "".join(r(x + 3 + i * 4, y + 1.5, 1.2, 7, "#000", "opacity='.22'") for i in range(6))
    return o + p("M36 13V3H70M44 3v9M172 13V3H138", s="#D9A33A", w=2)


def rails():
    o = r(0, 0, 240, 40, "#101A2E")
    for x in range(-6, 240, 25):
        o += r(x, 9, 18, 13, "#F3CC6A" if (x // 25) % 4 else "#5B4A2A", "rx='1.500'")
    return r(0, 0, 240, 40, "#0B1120") + o + r(0, 26, 240, 2.4, "#C9382F") + r(0, 36, 240, 1.4, "#6C7686") + "".join(r(x, 5 + (x * 7) % 27, 34, .9, "#fff", "opacity='.35'") for x in range(0, 240, 41))


def flag():
    o = r(0, 0, 240, 40, "#141416")
    for i in range(8):
        for j in range(4):
            if (i + j) % 2 == 0:
                o += both(p(f"M{i*10+j*3} {j*10}h10l3 10h-10z", "#EDE8DB", more=f"opacity='{1 - i * .1:.2f}'"))
    return o


def vault():
    door = c(20, 20, 25, "#4B5259") + c(20, 20, 21, "#767F88") + c(20, 20, 15, "#3A4046")
    door += "".join(c(20 + 18 * math.cos(a * math.pi / 5), 20 + 18 * math.sin(a * math.pi / 5), 1.7, "#D7DCE1") for a in range(10))
    door += p("M20 7v26M7 20h26M11 11l18 18M29 11L11 29", s="#D4AF37", w=2.2) + c(20, 20, 4.500, "#D4AF37")
    return r(0, 0, 240, 40, "#23282D") + "".join(r(x, 0, 1, 40, "#000", "opacity='.35'") for x in range(48, 200, 16)) + both(door)


def wanted():
    pin = f"<g transform='rotate(-6 26 20)'>" + r(12, 3, 28, 34, "#DCCBA1") + r(16, 7, 20, 3, "#7A2B20") + c(26, 19, 5.500, "#3B2F25") + p("M17 31c1-9 17-9 18 0z", "#3B2F25") + "</g>" + c(26, 4, 2, "#C9382F")
    return r(0, 0, 240, 40, "#4A3322") + "".join(r(0, y, 240, .8, "#2F1F14") for y in (9, 20, 31)) + both(pin)


def sights():
    s = c(24, 20, 15, "none", "stroke='#E2574C' stroke-width='2'") + c(24, 20, 7, "none", "stroke='#E2574C' stroke-width='1.400'") + p("M24 0v13M24 27v13M4 20h13M31 20h13", s="#E2574C", w=1.6) + c(24, 20, 1.6, "#E2574C")
    return r(0, 0, 240, 40, "#1B0F10") + "".join(r(x, 0, 1, 40, "#E2574C", "opacity='.1'") for x in range(0, 240, 12)) + both(s)


def proof():
    b = lambda x: p(f"M{x} 5h22q5 15 0 30h-22q-5-15 0-30z", "#8A5327") + "".join(p(f"M{x+i} 5q{(i-11)*.25:g} 15 0 30", s="#5C3415", w=.9) for i in (5, 11, 17)) + r(x - 2, 11, 26, 3, "#3B3F44") + r(x - 2, 26, 26, 3, "#3B3F44")
    return r(0, 0, 240, 40, "#21130B") + r(0, 35, 240, 5, "#3A2416") + both(b(6) + b(35))


def cards():
    def k(x, a, s, f):
        return f"<g transform='rotate({a} {x} 38)'>" + r(x - 10, 6, 20, 30, "#F3EEDF", "rx='2'") + f"<g transform='translate({x} 20)'>" + p(s, f) + "</g></g>"
    heart, spade = "M0 7C-9 0-6-7 0-3 6-7 9 0 0 7z", "M0-7C8-1 7 5 1.500 3L3 7H-3L-1.500 3C-7 5-8-1 0-7z"
    return r(0, 0, 240, 40, "#0F3B2C") + r(0, 0, 240, 2, "#D4AF37") + r(0, 38, 240, 2, "#D4AF37") + both(k(16, -18, spade, "#17171A") + k(28, 2, heart, "#C2362E") + k(40, 20, spade, "#17171A"))


def dug():
    q = random.Random(2)
    o = r(0, 0, 240, 40, "#4A3420") + r(0, 0, 240, 9, "#6C5230") + r(0, 24, 240, 16, "#33241A")
    o += "".join(c(q.uniform(0, 240), q.uniform(10, 39), q.uniform(.8, 2.2), "#8E6E45", "opacity='.6'") for _ in range(38))
    pot = p("M20 12h14l-2 4c8 5 7 16-1 19h-8c-8-3-9-14-1-19z", "#C86B3C") + p("M15 23l4 3 4-3 4 3 4-3 4 3 3-2", s="#3B1D10", w=1.8)
    return o + both(pot + c(48, 32, 4, "#E1B84A") + c(48, 32, 2, "none", "stroke='#8A6A1E' stroke-width='1'"))


def file():
    f = p("M4 8h16l4 5h30v24H4z", "#C99A4B") + p("M8 13h42v22H8z", "#F0E8D3") + r(12, 18, 26, 2, "#7A7365") + r(12, 23, 32, 2, "#7A7365") + r(12, 28, 20, 2, "#7A7365") + p("M30 17l18 12", s="#B5332A", w=3)
    return r(0, 0, 240, 40, "#26313A") + both(f)


def skyline(sky, wall, lit, seed):
    q = random.Random(seed)
    o = sky
    x = 0
    while x < 240:
        w = q.choice([10, 13, 16, 19])
        h = q.randint(12, 33) if x < 66 or x > 160 else q.randint(6, 13)
        o += r(x, 40 - h, w + .4, h, wall)
        for a in range(int(w // 4)):
            for b in range(int(h // 5)):
                if q.random() < .55:
                    o += r(x + 1.6 + a * 4, 42 - h + b * 5, 1.8, 2.4, lit)
        x += w
    return o


def rooftops():
    return skyline(r(0, 0, 240, 40, "#1C2B4A") + r(0, 20, 240, 20, "#33456B") + c(206, 10, 6, "#F2E9C9"), "#0C1426", "#F3CC6A", 5)


def gilt():
    ray = "".join(p(f"M0 20L{70} {y}v5z", "#F4D77C", more="opacity='.55'") for y in range(-34, 74, 14))
    return r(0, 0, 240, 40, "#5E4310") + r(0, 0, 240, 40, "#8A6518", "opacity='.6'") + both(ray + c(0, 20, 13, "#F4D77C") + c(0, 20, 9, "#7E5C14")) + r(0, 0, 240, 2.4, "#F4D77C") + r(0, 37.6, 240, 2.4, "#F4D77C")


def crown():
    cr = p("M8 31L5 11l10 9 9-14 9 14 10-9-3 20z", "#F0C64A", "#6B4A08", 1) + r(9, 29, 30, 5, "#C9382F") + c(24, 6, 2.6, "#fff") + c(5, 11, 2, "#fff") + c(43, 11, 2, "#fff")
    return r(0, 0, 240, 40, "#2B0A12") + "".join(p(f"M{x} 0l10 20-10 20-10-20z", "none", "#7A1F33", 1) for x in range(0, 250, 20)) + both(cr) + r(0, 0, 240, 1.6, "#F0C64A") + r(0, 38.4, 240, 1.6, "#F0C64A")


def rain():
    q = random.Random(7)
    o = r(0, 0, 240, 40, "#16222E") + c(24, 6, 15, "#F1B74A", "opacity='.25'") + c(24, 6, 7, "#F8D684", "opacity='.7'") + c(214, 10, 15, "#4FC3C8", "opacity='.25'") + c(214, 10, 6, "#A8ECEE", "opacity='.7'")
    for _ in range(80):
        x, y = q.uniform(-4, 240), q.uniform(-6, 38)
        o += p(f"M{x:.1f} {y:.1f}l-3 9", s="#B9D3E6", w=.9, more=f"opacity='{q.uniform(.25, .75):.2f}'")
    return o


def neon():
    t = lambda d, f: p(d, s=f, w=6, more="opacity='.25' stroke-linecap='round' stroke-linejoin='round'") + p(d, s=f, w=2.2, more="stroke-linecap='round' stroke-linejoin='round'") + p(d, s="#fff", w=.7, more="opacity='.8'")
    return r(0, 0, 240, 40, "#150B22") + t("M8 9h22L19 23zM19 23v10M12 33h14", "#FF4FA0") + t("M42 32c-7-6 0-9-3-16", "#38D6E8") + t("M232 20h-30M212 10l-10 10 10 10", "#FFC247") + t("M193 9v22", "#FF4FA0")


def marble():
    q = random.Random(3)
    o = r(0, 0, 240, 40, "#E7E3DA")
    for _ in range(11):
        x = q.uniform(-20, 220)
        o += p(f"M{x:.0f} -2q{q.uniform(6,20):.0f} 14 {q.uniform(14,34):.0f} 20t{q.uniform(10,30):.0f} 24", s=q.choice(["#9C978C", "#B8A36A", "#C5C0B4"]), w=q.uniform(.6, 1.8))
    return o + r(0, 0, 240, 2, "#C7A548") + r(0, 38, 240, 2, "#C7A548")


def velvet():
    o = r(0, 0, 240, 40, "#5A0F20")
    for x in range(0, 240, 12):
        o += r(x, 0, 5, 40, "#7F1B32") + r(x + 5, 0, 2, 40, "#A32C47", "opacity='.6'")
    return o + both("".join(p(f"M{x} 0q12 15 24 0", "#D9AE43") for x in (0, 24, 48))) + r(0, 36.5, 240, 3.5, "#D9AE43")


def aurora():
    q = random.Random(6)
    o = r(0, 0, 240, 40, "#07131F") + "".join(c(q.uniform(0, 240), q.uniform(0, 26), .7, "#fff", "opacity='.8'") for _ in range(34))
    for y, f in ((14, "#36E0A1"), (20, "#33B5E5"), (9, "#A06BE8")):
        o += p(f"M0 {y}C40 {y-16} 70 {y+14} 120 {y}S200 {y-14} 240 {y+4}", s=f, w=9, more="opacity='.42'") + p(f"M0 {y}C40 {y-16} 70 {y+14} 120 {y}S200 {y-14} 240 {y+4}", s=f, w=2, more="opacity='.9'")
    return o + p("M0 40V31l18-9 14 9 16-13 20 16 30 3h50l24-8 18-10 16 12 18-9 16 9v9z", "#050B12")


def lamp():
    post = r(24, 12, 2.6, 28, "#0C0C0E") + c(25.3, 11, 21, "#F9C85A", "opacity='.18'") + c(25.3, 11, 13, "#F9C85A", "opacity='.3'") + p("M19 5h12.600l-2 12h-8.600z", "#FFE7A6", "#0C0C0E", 1.4) + p("M17 5h16.600l-8.300-6z", "#0C0C0E")
    return r(0, 0, 240, 40, "#2A2135") + r(0, 35, 240, 5, "#15111B") + both(post)


def postmarks():
    o = r(0, 0, 240, 40, "#3A2C1E") + "".join(r(x, (x * 11) % 37, 17, 1, "#5C4730") for x in range(0, 240, 9))
    for x, y, q, f in ((15, 14, 17, "#D98A5C"), (47, 29, 15, "#7FB4C4"), (225, 27, 17, "#C9A0D8"), (194, 11, 14, "#8FC48E"), (72, 5, 11, "#E3C27A")):
        o += c(x, y, q, "none", f"stroke='{f}' stroke-width='2.200'") + c(x, y, q * .64, "none", f"stroke='{f}' stroke-width='1.300'") + p(f"M{x-q*.4:g} {y}h{q*.8:g}M{x} {y-q*.4:g}v{q*.8:g}", s=f, w=2)
    return o + "".join(p(f"M150 {y}q7-5 14 0t14 0 14 0 14 0", s="#C9B28C", w=1.300, more="opacity='.55'") for y in (22, 28, 34))


PLATES = {
    "bricks": bricks, "ring": ring, "iron": iron, "quay": quay, "rails": rails, "flag": flag, "vault": vault, "wanted": wanted, "sights": sights, "proof": proof,
    "cards": cards, "dug": dug, "file": file, "rooftops": rooftops, "gilt": gilt, "crown": crown, "rain": rain, "neon": neon, "marble": marble, "velvet": velvet, "aurora": aurora, "lamp": lamp,
    "postmarks": postmarks,
}
os.makedirs(OUT, exist_ok=True)
for k, f in PLATES.items():
    svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 240 40' preserveAspectRatio='xMidYMid slice'>" + f() + "</svg>\n"
    open(os.path.join(OUT, k + ".svg"), "w", encoding="ascii", newline="").write(svg)
print(f"{len(PLATES)} plates")
