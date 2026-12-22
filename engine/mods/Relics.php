<?php
declare(strict_types=1);

/**
 * The relics that turn up in the old tunnels: eight sets of five, each drawn in code. engine/mods/Under.php decides
 * who finds one and what the museum does with it; this file is only the list and the pictures.
 *
 * 'pic' is a small drawing on a 64 by 64 square, one shape after another, parted by semicolons:
 *     G o32 32 20         a gold circle: centre x, centre y, radius
 *     S r10 20 44 8 3     a steel rectangle: x, y, width, height, corner
 *     D M8 40h48z         a dark path
 *     -C2 M8 40h48        the same as a line, 2 wide
 * Colours: G gold, B old brass, S steel, D dark, C cream, W bone, R red, N green, U blue, K leather.
 */
const MCC_RELIC_INK = ['G' => '#DDAE42', 'B' => '#8F6A26', 'S' => '#A3ACB2', 'D' => '#1C1C20', 'C' => '#EADFC4', 'W' => '#CFC3A3', 'R' => '#B5483F', 'N' => '#427C60', 'U' => '#54799A', 'K' => '#7A4B2C'];
const MCC_RELIC_GRADES = [1 => 'Common', 2 => 'Scarce', 3 => 'Rare'];

/** set => [name, what the plaque says it is, money for completing it, crystals for completing it] */
const MCC_RELIC_SETS = [
    'line' => ['The Last Train', 'A railway that opened on a Monday and was denied by the Thursday.', 40000, 10],
    'dry' => ['The Dry Years', 'From the back rooms, when nobody in this city drank and everybody was drunk.', 40000, 10],
    'stage' => ['The Drowned Theatre', 'The river came up during the second act. Reviews were mixed.', 45000, 12],
    'mint' => ['The Other Mint', 'Money as good as the real thing, and rather better printed.', 60000, 15],
    'saints' => ['The Lower Chapel', 'The dead went down with a few comforts. Somebody has been comforting himself.', 50000, 12],
    'wire' => ['The Listening Room', 'Forty people worked here in the war. None of them has ever heard of it.', 60000, 15],
    'ring' => ['The Cellar Bouts', 'Saturday nights, no rounds, no gloves after ten, no refunds.', 45000, 12],
    'zoo' => ['Ambrose&#039;s Menagerie', 'A travelling zoo that went underground for the winter and stopped travelling.', 60000, 15],
];

/** relic => [set, grade, name, a line about it, picture] */
const MCC_RELICS = [
    'token' => ['line', 1, 'Fare token', 'Good for one journey. The journey has been cancelled.',
        'B o32 34 22;G o32 32 22;-B2 o32 32 17;D M27 24h10v3h-3v13h-4V27h-3z;D o20 32 2;D o44 32 2'],
    'punch' => ['line', 1, 'Ticket punch', 'Bites a small neat star out of anything you put in it.',
        'S M8 26l26-8 6 6-4 8-26 4z;D M12 28l18-5 1 3-18 4z;S M8 36l27 0 6 8-5 7-24-8z;K M38 24l18-8 3 6-18 9z;K M40 42l17 7-3 6-18-6z;B o38 33 5;D o38 33 2'],
    'sign' => ['line', 2, 'Enamel station sign', 'It says MERCY ST. There is no Mercy Street, and there never was one on the map.',
        'S r6 20 52 26 4;U r8 22 48 22 3;C r12 28 40 10 1;-D1.5 M15 37v-7l2.5 4 2.5-4v7M27 30h-4v7h4M23 33.5h3M30 37v-7h3q2.5 2 0 4h-3l4 3M42 31q-5-2-5 2.5t5 2.5M44 30l2.5 3.5 2.5-3.5M46.5 33.5V37;D o10 24 1;D o54 24 1;D o10 42 1;D o54 42 1;-B2 M46 44c1 5-2 7-1 12'],
    'lantern' => ['line', 2, 'Signal lantern', 'Red one side, green the other. It has not made up its mind since.',
        '-S3 M20 18a12 12 0 0124 0;D M22 16h20l3 6H19z;S r18 22 28 6 1;D r16 28 32 24 2;R o26 40 7;N o40 40 6;C o24 38 2;S r14 52 36 6 2'],
    'watch' => ['line', 3, 'The driver&#039;s watch', 'Stopped at 11.52. So did the train.',
        '-G3 M32 14a5 5 0 110-.1;G r29 12 6 6 1;B o32 38 21;G o32 37 20;C o32 37 16;-D2 M32 37V25M32 37l-3-11;-D1 M32 22v2M32 50v2M17 37h2M45 37h2;-R1 M32 37l9 7;D o32 37 2'],

    'chip' => ['dry', 1, 'House chip', 'Worth ten at a table that is now under eleven feet of silt.',
        'R o32 32 23;C M29 9h6v8h-6zM29 47h6v8h-6zM9 29h8v6H9zM47 29h8v6h-8z;C M47 13l4 4-6 6-4-4zM13 47l4 4 6-6-4-4zM13 17l4-4 6 6-4 4zM47 51l4-4-6-6-4 4z;D o32 32 14;G M27 26h3v12h-3zM33 26h7v12h-7zM35 28v8h3v-8z'],
    'card' => ['dry', 1, 'Membership card', 'Admits bearer. Forgets bearer on request.',
        'W M10 18l42-6 5 32-42 7z;C M8 16l44-4 3 32-43 5z;D M14 22l18-2 .3 3-18 2z;-B1 M15 31l31-3M15 36l28-3;R o44 38 6;C M41 38l2 2 4-5 1 1-5 6-3-3z;D M38 17l4 5-5 4-5-3z'],
    'flask' => ['dry', 1, 'Hip flask', 'Dented on the left, where the heart would be. It did its job.',
        'S M18 22q14-6 28 0l4 30q-18 8-36 0z;D M20 26q12-5 24 0l1 6q-13-4-26 0z;S r26 8 12 6 2;D r28 14 8 5 0;-C2 M22 36l2 14;D M36 40l4 3-3 4-4-2z'],
    'shaker' => ['dry', 2, 'Cocktail shaker', 'Engraved: To Dot, who never spilled a drop or a name.',
        'S M20 22h24l-4 34H24z;C M24 26h4l2 26h-3z;D M20 22h24v3H20z;S M22 20q2-9 10-9t10 9z;G r28 6 8 6 2;-D1 M33 36q4-3 6 0M33 40h5'],
    'bible' => ['dry', 3, 'The hollow Bible', 'Opens at Proverbs. There is room in Proverbs for a pint.',
        'K M8 16l24 4v36L8 50z;K M56 16L32 20v36l24-6z;C M11 18l20 4v30l-20-5z;C M53 18l-20 4v30l20-5z;D M37 27l12-3v18l-12 4z;S M40 31l5-1v3l2 1v7l-8 2v-8l1-1z;-B1 M15 26l12 2M15 31l12 2M15 36l12 2M15 41l9 2;R M31 20h2v40l-1-3-1 3z'],

    'stub' => ['stage', 1, 'Ticket stub', 'Row C, seat 9. Dry seats were at the back.',
        'W M10 20h30l3 4 3-4h8v26H10z;C M8 18h31l3 4 3-4h11v26H45l-3-4-3 4H8z;R M12 22h22v3H12z;D M12 29h14v2H12zM12 34h18v2H12z;R M47 24h5v3h-5zM47 30h5v8h-5z;-B1 M42 23v16'],
    'paint' => ['stage', 1, 'Greasepaint tin', 'Shade 5, Healthy Gentleman. Hardly used.',
        'B o30 38 20;G o30 35 20;R o30 35 14;C M22 30q6-6 14-2-9 0-14 2z;S M38 6l14 10-2 4-14-10z;D M50 16l6 5-2 4-6-5z'],
    'glasses' => ['stage', 2, 'Opera glasses', 'Focused on the third box from the left, and stuck there.',
        'G M14 20h12l3 26H11z;G M38 20h12l3 26H35z;D r12 16 15 6 2;D r37 16 15 6 2;B r26 26 12 5 1;U o20 47 9;U o44 47 9;C M15 45q3-4 7-3-4 1-6 5zM39 45q3-4 7-3-4 1-6 5z;-C1 M18 26l-1 12M42 26l-1 12'],
    'mask' => ['stage', 2, 'Comedy mask', 'Tragedy floated off. This one stayed for the laugh.',
        'W M12 12q20 9 40 0 4 26-7 37-13 12-26 0-11-11-7-37z;C M14 14q18 8 36 0 3 22-8 33-10 9-20 0-11-11-8-33z;D M19 26q5-6 11 0-5 3-11 0zM34 26q6-6 11 0-6 3-11 0z;D M20 38q12 6 24 0-3 12-12 12t-12-12z;R o18 34 3;R o46 34 3'],
    'tiara' => ['stage', 3, 'Paste tiara', 'All glass, except one stone. The insurers knew which.',
        'G M8 46q24-11 48 0v6q-24-9-48 0z;-G2 M12 44l6-16 6 13 8-23 8 23 6-13 6 16;C o18 27 3;C o32 16 4;C o46 27 3;U M32 27l5 7-5 7-5-7z;R o20 44 2;R o44 44 2;C M32 29l2 4-2 2z'],

    'band' => ['mint', 1, 'Paper band', 'Marked $5,000. It has outlived the five thousand.',
        'N M8 24h48v18H8z;-C1 M12 28h40v10H12z;N M8 42h48v4H8z;D M8 46h48v2H8z;C M25 20h14v32H25z;R M27 28h10v2H27zM27 33h10v2H27z;D M29 39h6v2h-6z'],
    'misprint' => ['mint', 1, 'Misprinted note', 'The governor is upside down and seems happier for it.',
        'W M6 20l50-4 3 30-50 4z;N M9 22l45-3 2 25-44 3z;C M12 25l39-3 2 19-39 3z;N o32 33 8;D M29 35q3 5 7 0l-2-4 1-3h-5l1 3z;D M14 28h5v2h-5zM46 38h5v2h-5z'],
    'ink' => ['mint', 2, 'Bottle of banker&#039;s green', 'The exact green. People went to prison over this green.',
        'S r26 8 12 8 1;D M27 16h10v6l9 6v26q-14 5-28 0V28l9-6z;N M20 36h24v16q-12 4-24 0z;C r22 34 20 13 1;D M25 37h14v2H25zM25 42h9v2h-9z;-C1 M22 30l4-3'],
    'vault' => ['mint', 2, 'Strongroom key', 'The strongroom is round here somewhere. So is whoever has the other key.',
        'G o20 20 13;D o20 20 7;G M27 26l25 25-5 5-25-25z;G M46 40l8-6 5 5-7 7zM39 34l6-5 4 4-6 6z;B M28 30l20 20-1 1-20-20z'],
    'die' => ['mint', 3, 'The engraver&#039;s die', 'Forty hours a letter. He signed it under the eagle, very small.',
        'D M14 40h36l4 14H10z;S M18 14h28v26H18z;C M18 14h28l-4 4H22z;D o32 28 9;S M25 28q7-8 14 0l-4-1-1 6h-4l-1-6z;S M10 54h44v4H10z;-D1 M21 18v18M43 18v18'],

    'candle' => ['saints', 1, 'Altar candlestick', 'Three inches of candle left. Somebody meant to come back.',
        'C r28 14 8 16 1;-D1 M32 14v-4;G M32 2q5 6 0 10-5-4 0-10z;B M22 28h20l-4 5H26z;G M29 33h6v16h-6z;B o32 40 5;G M16 56q2-8 16-8t16 8z;-W1 M30 20v9'],
    'seal' => ['saints', 1, 'Lead seal', 'Seals a letter from one pope to another, who did not get on.',
        'S M31 8q22 1 23 24-2 22-23 23-22-2-22-24Q10 9 31 8z;D o32 32 17;S o32 32 15;D M30 22h4v7h7v4h-7v10h-4V33h-7v-4h7z;-D1 M14 22l4 2M48 46l-3-3;R M29 53l-4 9 5-2 2 3 2-10z'],
    'beads' => ['saints', 2, 'Bone rosary', 'Fifty-eight beads. There ought to be fifty-nine.',
        '-B1 M32 42Q8 34 14 18T32 8t18 10-18 24v8;W o32 8 3;W o22 10 3;W o15 17 3;W o14 26 3;W o19 34 3;W o26 40 3;W o42 10 3;W o49 17 3;W o50 26 3;W o45 34 3;W o38 40 3;G M30 45h4v5h5v4h-5v8h-4v-8h-5v-4h5z'],
    'glass' => ['saints', 2, 'Window fragment', 'Half a saint. The better half, going by the book.',
        'D M12 8l36 4 8 26-20 20L8 44z;U M15 11l14 2-3 14-14 2z;R M32 13l14 2 4 12-15 1z;G M28 29l7 1 4 12-10 4-6-9z;N M12 32l9-2 2 12-12 0z;U M38 31l14-1 1 7-10 9z;C M26 47l12-4 3 5-7 6z;C o31 21 4'],
    'finger' => ['saints', 3, 'The reliquary', 'Contains the finger of a saint, pointing firmly at the exit.',
        'G M12 56h40v-5H12z;G M16 28h32v23H16z;B M14 28L32 12l18 16z;D M20 32h24v16H20z;C M30 46V36q0-4 3-4t3 4v10z;-W1 M31 41h4;G M30 3h4v3h3v3h-3v4h-4V9h-3V6h3z;R o32 22 3;-G2 M24 32v16M40 32v16'],

    'valve' => ['wire', 1, 'Radio valve', 'Warms up in thirty seconds. Has had thirty years.',
        'D r22 44 20 10 2;-S2 M26 54v6M32 54v6M38 54v6;U M22 44V22q0-14 10-14t10 14v22z;D r27 22 10 16 1;S r29 24 6 12 1;-C2 M26 20q1-7 4-8;-S1 M32 38v6;B M22 42h20v3H22z'],
    'headset' => ['wire', 1, 'Listener&#039;s headset', 'Still warm. That is the pipes. It is almost certainly the pipes.',
        '-S3 M14 38V28q0-18 18-18t18 18v10;D r8 32 12 18 5;D r44 32 12 18 5;K r17 34 5 14 2;K r42 34 5 14 2;-K2 M14 50q2 10 18 8t10 4;S o13 41 2;S o51 41 2'],
    'coin' => ['wire', 2, 'Hollow coin', 'Heads it opens, tails it opens.',
        'B M8 40a16 7 0 0032 0v5a16 7 0 01-32 0z;D e24 40 16 7;C M19 38l8-1 1 3-8 1z;G o40 23 16;-B1 o40 23 12;B M36 32v-3q-5-2-3-8 2-6 8-5 6 2 5 7l2 3-3 1v3h-4v2z'],
    'book' => ['wire', 2, 'Code book', 'Printed on paper that dissolves in water. It has been a close thing.',
        'D M14 8h36v48H14z;R M12 8h34v46H12z;C M14 50h32v4H14z;C r18 16 22 12 1;D M20 19h18v2H20zM20 23h12v2H20z;-D1 M17 10v38;S M46 24h8v3h-8z;-C1 M22 36h14M22 40h9'],
    'cipher' => ['wire', 3, 'Cipher wheel', 'Set to the last message. You could read it. You are not going to like it.',
        'B o32 33 25;G o32 32 25;C o32 32 21;-D1 M32 11v6M32 47v6M11 32h6M47 32h6M17 17l4 4M43 43l4 4M47 17l-4 4M21 43l-4 4;G o32 32 13;-D1 M32 20v4M32 40v4M20 32h4M40 32h4M24 24l3 3M40 24l-3 3;R M31 32l1-19 1 19z;D o32 32 3'],

    'tape' => ['ring', 1, 'Hand wraps', 'Unwashed. The museum has been asked not to wash them.',
        'W o26 34 18;C o26 32 18;-W2 o26 32 12;-W2 o26 32 6;D o26 32 2;C M38 44l18 4-2 9-22-7z;-R2 M40 48l14 4;R M18 24q3-3 6-2l-3 5z'],
    'stop' => ['ring', 1, 'Timekeeper&#039;s watch', 'Runs slow when the house has money on it.',
        'S r29 6 6 8 1;S M43 12l5 4-3 4-5-4z;D o32 36 21;S o32 35 20;C o32 35 16;R M32 35V21q9 1 12 8z;-D2 M32 35l10-9;-D1 M32 21v3M32 46v3M18 35h3M43 35h3;D o32 35 2'],
    'glove' => ['ring', 2, 'Weighted glove', 'Eight ounces, by the label. Nineteen, by the scales.',
        'R M16 30q-2-18 16-20 20 0 18 20l-4 14H20z;R M16 30q-8-6-9 2 0 8 13 12z;K r19 42 28 14 2;C r23 46 18 6 1;-D1 M27 14v9M34 12v10M41 14v9;-C1 M22 20q3-6 8-6;S M36 47h7v4h-7z'],
    'bell' => ['ring', 2, 'Ringside bell', 'Rung once for the start. Rung a great deal for the police.',
        'K r10 50 44 7 2;S M29 40h6v10h-6z;G M12 40q0-26 20-26t20 26z;B M12 38h40v4H12z;C M20 30q2-10 9-12-4 6-5 12z;-D3 M48 20l8-8;D o56 12 4'],
    'belt' => ['ring', 3, 'The Cellar Belt', 'Eleven champions. Nine of them signed it. Two of them were not able to.',
        'K M2 24q30 10 60 0v14q-30 10-60 0z;G M18 16h28l6 16-6 16H18l-6-16z;B M21 20h22l5 12-5 12H21l-5-12z;G M32 21l3 7 7 .5-5.5 4.5 2 7L32 36l-6.5 4 2-7-5.5-4.5 7-.5z;R o9 33 3;R o55 33 3'],

    'whistle' => ['zoo', 1, 'Feeding whistle', 'Do not blow it down here.',
        'S o24 36 14;D o24 36 7;S M24 22h32v10H37z;D M42 22h6v5h-6z;C M16 28q3-5 8-4-5 2-7 6z;-B2 M12 28Q4 20 12 12t18 0;S o12 28 3'],
    'collar' => ['zoo', 1, 'Belled collar', 'For a very large cat, or a very patient one.',
        '-K6 M32 12c-32 0-32 30 0 32 32-2 32-32 0-32;-G1 M32 9.500C-2 10-1 45 32 46.5 65 45 66 10 32 9.5;G r27 40 10 7 1;G o32 53 7;D M27 53h10v2H27z;D o32 57 1.5'],
    'eye' => ['zoo', 2, 'Glass eye', 'Tiger, left. It follows you round the room, which is a good trick for one eye.',
        'C o32 32 22;W M12 40a22 22 0 0040 0q-20 10-40 0z;G o34 30 13;B o34 30 10;D e34 30 3 9;C o29 24 3;-R1 M12 28l7 3M14 40l6-2'],
    'cage' => ['zoo', 2, 'Travelling birdcage', 'The door is open. The seed has gone. There is a note, signed with a foot.',
        '-G2 M32 8a4 4 0 110-.1M14 52V30Q14 12 32 12t18 18v22;-G1 M20 52V22M26 52V14M32 52V12M38 52V14M44 52V22M14 32h36;B r10 50 44 6 2;-K2 M24 42h16;U M30 40q-2-9 5-9l4 2-3 1q0 6-6 6z'],
    'croc' => ['zoo', 3, 'Mrs Ambrose', 'A crocodile, stuffed. The label reads: Much missed. By two inches, on one occasion.',
        'N M4 34q8-10 24-9l4-4 4 5 5-4 4 6 5-2 3 5q6 3 9 11-10-3-18 1H22L4 40z;N M22 42l-4 10h7l5-9zM42 42l1 10h7l-1-10z;C M5 37l3 3 2-3 3 3 2-3 3 3 2-3 3 2v2L4 40z;G o20 28 3.5;D e20 28 1 3;D o7 33 1;-D1 M30 30l4 3M37 30l4 3M44 31l4 3'],
];

/** The drawing of one relic. $known false draws only its outline, for a gap in a set. */
function relic_svg(string $key, int $size = 64, bool $known = true): string
{
    return relic_draw(MCC_RELICS[$key][4] ?? '', $size, $known);
}

/** Any drawing written in the short form described at the top. */
function relic_draw(string $pic, int $size = 64, bool $known = true): string
{
    $out = '';
    foreach (explode(';', $pic) as $shape) {
        if (!preg_match('/^(-?)([A-Z])([\d.]*) (.+)$/', trim($shape), $m)) {
            continue;
        }
        $ink = $known ? MCC_RELIC_INK[$m[2]] : '#3A3A40';
        $paint = $m[1] === '-' ? "fill='none' stroke='{$ink}' stroke-width='" . ($m[3] ?: '1') . "' stroke-linecap='round' stroke-linejoin='round'" : "fill='{$ink}'";
        $n = array_map('floatval', explode(' ', substr($m[4], 1)));
        $out .= match ($m[4][0]) {
            'o' => "<circle cx='{$n[0]}' cy='{$n[1]}' r='{$n[2]}' {$paint}/>",
            'e' => "<ellipse cx='{$n[0]}' cy='{$n[1]}' rx='{$n[2]}' ry='{$n[3]}' {$paint}/>",
            'r' => "<rect x='{$n[0]}' y='{$n[1]}' width='{$n[2]}' height='{$n[3]}' rx='{$n[4]}' {$paint}/>",
            default => "<path d='{$m[4]}' fill-rule='evenodd' {$paint}/>",
        };
    }
    return "<svg class='relic-pic' viewBox='0 0 64 64' width='{$size}' height='{$size}' aria-hidden='true'>{$out}</svg>";
}

/** The name of a relic, ready to print. */
function relic_name(string $key): string
{
    return MCC_RELICS[$key][2] ?? 'Something';
}

/** ['line' => ['token', 'punch', ...], ...] */
function relics_by_set(): array
{
    static $out = null;
    if ($out === null) {
        $out = array_fill_keys(array_keys(MCC_RELIC_SETS), []);
        foreach (MCC_RELICS as $key => $r) {
            $out[$r[0]][] = $key;
        }
    }
    return $out;
}

/** How rare, in words and in pips, so it does not depend on colour. */
function relic_grade(int $grade): string
{
    return "<span class='grade g{$grade}'>" . str_repeat('&#9670;', $grade) . ' ' . MCC_RELIC_GRADES[$grade] . '</span>';
}
