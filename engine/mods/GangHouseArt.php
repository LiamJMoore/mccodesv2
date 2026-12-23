<?php
declare(strict_types=1);

/**
 * LMCodes: the back room of a gang's house, drawn: the bar, the book, the lamp, and a table with whatever it is lying on it. Whoever has
 * spoken sits at it; the rest is empty chairs. The two old hands are drawn by which one of them it is, so a new one has a new face.
 */

/** One of the two hands from the chest up, about (0, 0) at the chin, in a box of 100 by 110. */
function house_bust(string $job, int $seed): string
{
    $r = art_random($seed * 41 + ($job === 'bar' ? 7 : 23));
    $skin = ['#D9A97E', '#8C5B3C', '#E8C7A2', '#6A4430', '#C48F66'][$r(0, 4)];
    $shade = ['#D9A97E' => '#B98960', '#8C5B3C' => '#6F462D', '#E8C7A2' => '#C9A47E', '#6A4430' => '#523423', '#C48F66' => '#A3734D'][$skin];
    $hair = ['#C9C4B8', '#8E8A82', '#3A2A20', '#1D1A1C', '#8A4B2A'][$r(0, 4)];
    $face = "<path d='M-8 -6V12H8V-6Z' fill='{$shade}'/><path d='M-17 -40Q-17 -54 0 -54T17 -40V-22Q16 -4 0 0Q-16 -4 -17 -22Z' fill='{$skin}'/><path d='M0 -34L4 -20Q1 -17 -3 -19' fill='none' stroke='{$shade}' stroke-width='2.500' stroke-linecap='round'/>";
    $eyes = "<path d='M-11 -33H-4M5 -33H12' stroke='#1A1214' stroke-width='3' stroke-linecap='round'/>";
    if ($job === 'books') {
        // hair up with a pencil through it, spectacles, a high collar
        $knot = $r(0, 1) === 0 ? "<circle cx='4' cy='-62' r='11' fill='{$hair}'/>" : "<ellipse cx='0' cy='-60' rx='16' ry='8' fill='{$hair}'/>";
        $coat = ['#2C3A3A', '#3A2C38', '#33322A'][$r(0, 2)];
        return "<path d='M-42 56Q-42 18 -14 12L0 22L14 12Q42 18 42 56Z' fill='{$coat}'/><path d='M-13 4L0 10L13 4L15 14L0 24L-15 14Z' fill='#E9E1CB'/>{$knot}<path d='M-10 -72L22 -54' stroke='#E3B53A' stroke-width='3'/><path d='M22 -54L27 -51' stroke='#1A1214' stroke-width='3'/>{$face}
<path d='M-19 -30Q-22 -58 0 -58T19 -30Q14 -46 2 -47Q-12 -46 -19 -30Z' fill='{$hair}'/>{$eyes}<g fill='none' stroke='#D8D2C2' stroke-width='1.800'><circle cx='-8' cy='-32' r='7'/><circle cx='9' cy='-32' r='7'/><path d='M-1 -33H2M-15 -33L-18 -35M16 -33L18 -35'/></g><path d='M-5 -11H5' stroke='#5A2A28' stroke-width='2.400' stroke-linecap='round'/><circle cx='0' cy='17' r='3' fill='#E3B53A'/>";
    }
    $top = match ($r(0, 3)) {
        0 => "<path d='M-19 -40L-21 -50Q0 -68 21 -50L19 -40Q0 -48 -19 -40Z' fill='#3A3630'/><path d='M-22 -42Q0 -50 25 -42L27 -38Q0 -44 -22 -38Z' fill='#26231F'/>",
        1 => "<path d='M-19 -34Q-20 -60 2 -58Q22 -58 18 -34Q15 -48 0 -47Q-14 -48 -19 -34Z' fill='{$hair}'/>",
        2 => "<path d='M-18 -26V-40L-13 -44V-28ZM18 -26V-40L13 -44V-28Z' fill='{$hair}'/><path d='M-9 -51Q0 -55 9 -51' stroke='#F6E6CC' stroke-opacity='.35' stroke-width='3' fill='none' stroke-linecap='round'/>",
        default => "<path d='M-19 -30Q-24 -62 0 -60T19 -30L15 -44Q-2 -40 -10 -48Q-16 -42 -19 -30Z' fill='{$hair}'/><path d='M16 -40Q26 -24 18 -8L14 -14Z' fill='{$hair}'/>",
    };
    $mouth = $r(0, 1) === 0 ? "<path d='M-12 -13Q-6 -19 0 -15Q6 -19 12 -13Q6 -10 0 -12Q-6 -10 -12 -13Z' fill='{$hair}'/>" : "<path d='M-6 -10Q1 -7 7 -12' stroke='#5A2A28' stroke-width='2.400' fill='none' stroke-linecap='round'/>";
    $tie = $r(0, 1) === 0 ? "<path d='M0 14L-10 8V20ZM0 14L10 8V20Z' fill='#8E2F2A'/>" : "<path d='M-4 10H4L2 16L5 40H-5L-2 16Z' fill='#26231F'/>";
    return "<path d='M-46 56Q-45 20 -15 12L0 24L15 12Q45 20 46 56Z' fill='#D8D2C2'/><path d='M-26 56L-24 16L-14 12L0 34L14 12L24 16L26 56Z' fill='#33302C'/>{$tie}{$face}{$top}{$eyes}<path d='M-13 -39L-4 -38M5 -38L13 -40' stroke='{$hair}' stroke-width='2.500' stroke-linecap='round'/>{$mouth}";
}

/** The same as a small picture beside what they say. */
function house_face(string $job, int $gang, int $n, int $size = 64): string
{
    return "<svg class='yh-face' viewBox='-46 -76 92 118' width='{$size}' height='" . (int)round($size * 118 / 92) . "' aria-hidden='true'><path d='M-46 -76H46V42H-46Z' fill='" . ($job === 'bar' ? '#2A2119' : '#1E2723') . "'/>" . house_bust($job, $gang * 7 + $n) . '</svg>';
}

/** Whatever it is about, standing on the table at (0, 0), about 90 wide. */
function house_prop(string $prop): string
{
    $o = [
        'hat' => "<ellipse cx='0' cy='-6' rx='46' ry='9' fill='#2B2622'/><path d='M-26 -8L-22 -40Q-10 -48 0 -42Q10 -48 22 -40L26 -8Q0 0 -26 -8Z' fill='#3B342E'/><path d='M-26 -8L-25 -17Q0 -9 25 -17L26 -8Q0 0 -26 -8Z' fill='#8E2F2A'/>",
        'note' => "<path d='M-30 -4L-22 -40L32 -34L26 2Z' fill='#EFE7CF'/><path d='M-17 -31L22 -27M-19 -23L20 -19M-20 -15L6 -12' stroke='#6B5F4A' stroke-width='2.500'/><path d='M8 -44L14 -24' stroke='#C9C4B8' stroke-width='4'/><path d='M14 -24L15 -18' stroke='#EFE7CF' stroke-width='2'/>",
        'key' => "<path d='M-14 -14A14 14 0 1 1 -14 -13.900ZM-22 -14A6 6 0 1 0 -34 -14A6 6 0 1 0 -22 -14Z' fill='#E3B53A' fill-rule='evenodd'/><path d='M-15 -17H42V-3H36V-11H30V-5H24V-11H-15Z' fill='#E3B53A'/>",
        'crate' => "<path d='M-38 0V-40H38V0Z' fill='#7A5A36'/><path d='M-38 -40L-28 -50H48L38 -40Z' fill='#94714A'/><path d='M38 0V-40L48 -50V-10Z' fill='#5C4327'/><path d='M-38 -27H38M-38 -13H38M-26 -40V0M26 -40V0' stroke='#4A351E' stroke-width='3'/><path d='M-12 -33H12V-8H-12Z' fill='#5C4327'/><path d='M-6 -27L6 -14M6 -27L-6 -14' stroke='#E9E1CB' stroke-width='3'/>",
        'ring' => "<path d='M-30 0V-14Q0 -24 30 -14V0Q0 8 -30 0Z' fill='#57262B'/><ellipse cx='0' cy='-15' rx='30' ry='8' fill='#742F36'/><path d='M0 -42A15 15 0 1 1 -.1 -42ZM0 -37A10 10 0 1 0 .1 -37Z' fill='#E3B53A' fill-rule='evenodd'/><path d='M-8 -46L0 -58L8 -46L0 -38Z' fill='#DCEBF0'/><path d='M-8 -46H8L0 -38Z' fill='#A3CBE6'/>",
        'cap' => "<path d='M-34 -8Q-34 -42 2 -42Q34 -42 34 -14L48 -6Q30 2 8 -4Q-16 -2 -34 -8Z' fill='#4A4438'/><path d='M2 -42Q-6 -26 -4 -5M2 -42Q16 -28 18 -8' stroke='#342F27' stroke-width='2.500' fill='none'/><path d='M34 -14L48 -6Q30 2 8 -4Q22 -6 34 -14Z' fill='#2B2721'/><circle cx='2' cy='-42' r='4' fill='#342F27'/>",
        'ledger' => "<path d='M-48 -2L-42 -26L0 -18L42 -26L48 -2L0 8Z' fill='#5E2622'/><path d='M-44 -6L-38 -29Q-16 -34 0 -22Q16 -34 38 -29L44 -6Q18 -12 0 2Q-18 -12 -44 -6Z' fill='#EFE7CF'/><path d='M0 -22V2' stroke='#B9AE92' stroke-width='2'/><path d='M-34 -23Q-18 -26 -6 -18M-36 -16Q-20 -19 -6 -11M34 -23Q18 -26 6 -18M36 -16Q20 -19 6 -11' stroke='#8A7B5E' stroke-width='2' fill='none'/>",
        'letter' => "<path d='M-40 -2L-32 -38H40L32 -2Z' fill='#EFE7CF'/><path d='M-32 -38L4 -16L40 -38' fill='none' stroke='#B9AE92' stroke-width='3'/><circle cx='3' cy='-16' r='8' fill='#8E2F2A'/><path d='M0 -19L6 -13M6 -19L0 -13' stroke='#C96A5E' stroke-width='2'/>",
        'coin' => implode('', array_map(fn (int $i): string => "<path d='M" . (-34 + $i % 2 * 2) . ' ' . (-4 - $i * 7) . "v-5a18 6 0 0 1 36 0v5a18 6 0 0 1 -36 0Z' fill='#B98A22'/><ellipse cx='" . (-16 + $i % 2 * 2) . "' cy='" . (-9 - $i * 7) . "' rx='18' ry='6' fill='#E3B53A'/>", [0, 1, 2, 3])) . "<path d='M8 -2v-5a18 6 0 0 1 36 0v5a18 6 0 0 1 -36 0Z' fill='#B98A22'/><ellipse cx='26' cy='-7' rx='18' ry='6' fill='#F2CF6B'/>",
        'glass' => "<path d='M-34 0L-38 -34H-6L-10 0Z' fill='#C2CBD0' fill-opacity='.28'/><path d='M-35.500 -14H-8.500L-10 0H-34Z' fill='#B9742A'/><path d='M12 0V-36L18 -46V-58H28V-46L34 -36V0Z' fill='#2F5140'/><path d='M12 -28H34V-10H12Z' fill='#EFE7CF'/><path d='M18 -58H28V-64H18Z' fill='#8A5A2A'/><path d='M17 -22H29M17 -16H25' stroke='#6B5F4A' stroke-width='2'/>",
        'music' => "<path d='M-48 -4L-42 -20H42L48 -4Z' fill='#EFE7CF'/><path d='M-36 -20L-39 -4M-24 -20L-26 -4M-12 -20L-13 -4M0 -20V-4M12 -20L13 -4M24 -20L26 -4M36 -20L39 -4' stroke='#8A7B5E' stroke-width='1.500'/><path d='M-34 -20H-27L-29 -11H-36ZM-21 -20H-15L-16 -11H-22ZM3 -20H9V-11H4ZM15 -20H21L22 -11H16ZM28 -20H34L36 -11H30Z' fill='#1A1214'/><path d='M-14 -30A5 4 0 1 1 -14 -29.900V-54L8 -58V-34A5 4 0 1 1 7.900 -34V-50L-14 -46Z' fill='#E3B53A'/>",
        'pail' => "<path d='M-28 -40L-21 0Q0 6 21 0L28 -40Z' fill='#6F7B80'/><ellipse cx='0' cy='-40' rx='28' ry='7' fill='#2A3236'/><ellipse cx='0' cy='-38' rx='23' ry='4.500' fill='#5AA9D6'/><path d='M-28 -40Q0 -78 28 -40' fill='none' stroke='#9AA6AB' stroke-width='3'/><path d='M40 -52q5 8 0 11q-5 -3 0 -11ZM40 -28q5 8 0 11q-5 -3 0 -11Z' fill='#5AA9D6'/>",
        'paw' => "<path d='M-26 0Q-36 -20 -20 -36L-22 -52L-11 -43H3L14 -52L13 -36Q22 -26 24 -12Q38 -6 40 -24Q43 -34 49 -29Q48 -2 26 0Z' fill='#3A3734'/><path d='M-14 -32H-9M2 -32H7' stroke='#E3B53A' stroke-width='3.500' stroke-linecap='round'/><path d='M-6 -26L-1 -26L-3.500 -23Z' fill='#C98A84'/><path d='M-12 0V-10M8 0V-10' stroke='#26231F' stroke-width='3'/>",
        'vault' => "<path d='M-34 0V-56H34V0Z' fill='#3E444A'/><path d='M-28 -6V-50H28V-6Z' fill='#535B62'/><circle cx='-4' cy='-28' r='14' fill='#2A2F33'/><circle cx='-4' cy='-28' r='8' fill='#E3B53A'/><path d='M-4 -36V-20M-12 -28H4' stroke='#2A2F33' stroke-width='2.500'/><path d='M18 -38V-18' stroke='#C2CBD0' stroke-width='5' stroke-linecap='round'/>",
        'eye' => "<path d='M-44 -10L10 -40L22 -22L-36 2Z' fill='#5A4A2E'/><path d='M10 -40L30 -51L43 -31L22 -22Z' fill='#C99A3A'/><path d='M-44 -10L-36 2L-41 5L-49 -7Z' fill='#C99A3A'/><path d='M30 -51L43 -31L47 -33L34 -53Z' fill='#A3CBE6'/>",
        'megaphone' => "<path d='M-34 -18L22 -50V2L-34 -10Z' fill='#A33A32'/><path d='M22 -50Q32 -24 22 2Q14 -24 22 -50Z' fill='#5E2622'/><path d='M-42 -20H-34V-8H-42Z' fill='#C9C4B8'/><path d='M-18 -8L-14 4H-4L-8 -5Z' fill='#3A3734'/><path d='M36 -40L46 -46M38 -24H50M36 -8L46 -2' stroke='#E3B53A' stroke-width='3' stroke-linecap='round'/>",
        'horse' => "<path d='M-24 0Q-22 -18 -10 -26L-28 -20Q-36 -24 -32 -31L-8 -48L-6 -58L2 -50Q24 -44 24 -16L26 0Z' fill='#6B4326'/><path d='M2 -50Q24 -44 24 -16L26 0H16Q18 -30 -2 -42Z' fill='#2B1C12'/><circle cx='-10' cy='-39' r='2.500' fill='#0F0F12'/><path d='M-32 -4H34V4H-32Z' fill='#E3B53A'/>",
        'moon' => "<path d='M-14 0V-6H-6L-3 -40H3L6 -6H14V0Z' fill='#B98A22'/><path d='M-6 -40H6V-52H-6Z' fill='#EFE7CF'/><path d='M0 -52Q-9 -61 0 -74Q9 -61 0 -52Z' fill='#F2CF6B'/><path d='M34 -44A14 14 0 1 0 44 -22A17 17 0 0 1 34 -44Z' fill='#DCD6C4'/>",
        'glove' => "<path d='M-20 0V-22L-26 -44Q-24 -50 -18 -46L-10 -28L-12 -54Q-7 -60 -2 -54L1 -29L6 -55Q12 -59 15 -52L12 -26L22 -44Q29 -46 29 -39L20 -14V0Z' fill='#2B2622'/><path d='M-20 0V-9H20V0Z' fill='#E3B53A'/><path d='M-10 -20V-13M0 -20V-13M10 -20V-13' stroke='#4A433B' stroke-width='2'/>",
    ];
    return $o[$prop] ?? $o['note'];
}

/**
 * The back room. $prop is on the table; $seats is [[userid, has spoken], ...] and at most seven of them sit down. $say is what the picture shows,
 * for somebody who cannot see it.
 */
function house_scene(array $h, string $prop, array $seats, string $say): string
{
    $gang = (int)$h['gang'];
    [$field, $mark] = gang_colours($gang);
    $r = art_random($gang * 97 + 3);
    $bottles = '';
    foreach ([64, 104] as $shelf) {
        for ($x = 14; $x < 178; $x += $r(13, 20)) {
            $t = $r(18, 29);
            $c = ['#2F5140', '#6B4A22', '#57262B', '#3A4A54', '#8A7B5E'][$r(0, 4)];
            $bottles .= "<path d='M{$x} {$shelf}v-" . ($t - 9) . "l3 -4v-5h4v5l3 4v" . ($t - 9) . "Z' fill='{$c}'/>";
        }
    }
    $n = max(3, min(7, count($seats)));
    $chairs = $faces = '';
    for ($i = 0; $i < $n; $i++) {
        $a = M_PI * (1 + ($i + .5) / $n);
        [$x, $y] = [360 + 146 * cos($a), 224 + 34 * sin($a)];
        $seat = $seats[$i] ?? null;
        $chairs .= sprintf("<path d='M%.1f %.1fq0 -30 21 -30t21 30v32h-42Z' fill='#241C17' stroke='#4A3A2C' stroke-width='3'/>", $x - 21, $y);
        if ($seat !== null && $seat[1]) {
            $faces .= sprintf("<path d='M%.1f %.1fq2 -24 28 -24t28 24v24h-56Z' fill='%s'/>", $x - 28, $y + 24, ['#2B2A31', '#2A2F33', '#332A26'][$i % 3]) . sprintf("<circle cx='%.1f' cy='%.1f' r='24' fill='%s'/><image href='%s' x='%.1f' y='%.1f' width='44' height='44' clip-path='inset(0 round 22px)'/>", $x, $y - 14, $mark, art_face_url((int)$seat[0]), $x - 22, $y - 36);
        }
    }
    $flag = "<path d='M330 0H390V8H330Z' fill='#2B2622'/>";
    return "<svg class='yh-scene' viewBox='0 0 720 320' preserveAspectRatio='xMidYMax slice' role='img' aria-label='{$say}'><path d='M0 0H720V320H0Z' fill='#1B1714'/><path d='M0 150H720V262H0Z' fill='#231C17'/><path d='M0 148H720V154H0Z' fill='#3A2D22'/><g stroke='#1B1512' stroke-width='3'><path d='M218 156V262M290 156V262M430 156V262M502 156V262'/></g>
<path d='M0 262H720V320H0Z' fill='#120F0E'/><path d='M360 40L560 262H160Z' fill='#E3B53A' fill-opacity='.07'/><ellipse cx='360' cy='292' rx='220' ry='24' fill='#E3B53A' fill-opacity='.06'/>
<g><path d='M240 44H292V110H240Z' fill='{$field}'/><path d='M240 110L266 98L292 110V44H240Z' fill='{$field}'/><circle cx='266' cy='74' r='14' fill='none' stroke='{$mark}' stroke-width='4'/><path d='M236 40H296V46H236Z' fill='#B98A22'/></g>
<g><path d='M430 40H512V104H430Z' fill='#0F1418' stroke='#3A2D22' stroke-width='6'/><path d='M433 54H509M433 66H509M433 78H509M433 90H509' stroke='#2A343A' stroke-width='5'/></g>
<path d='M0 64H190V70H0ZM0 104H190V110H0Z' fill='#4A3A2C'/>{$bottles}
<g transform='translate(136 176)'>" . house_bust('bar', $gang * 7 + (int)$h['bar']) . "</g><path d='M0 218H208V232H0Z' fill='#6B4A2C'/><path d='M0 232H200V320H0Z' fill='#3A2A1C'/><path d='M20 244H88V320H20ZM106 244H182V320H106Z' fill='#2E2116'/><path d='M168 218V200H186V218Z' fill='#C2CBD0' fill-opacity='.4'/><path d='M36 218L40 196H60L64 218Z' fill='#C9C4B8'/><path d='M50 196V188' stroke='#C9C4B8' stroke-width='4'/>
<g transform='translate(586 178)'>" . house_bust('books', $gang * 7 + (int)$h['books']) . "</g><path d='M508 222H720V234H508Z' fill='#6B4A2C'/><path d='M520 234H720V320H520Z' fill='#33251A'/><path d='M536 246H700V276H536ZM536 284H700V314H536Z' fill='#281C13'/><path d='M610 260h16M610 298h16' stroke='#B98A22' stroke-width='4'/><path d='M540 222L546 212H592L598 222Z' fill='#EFE7CF'/><path d='M569 212V222' stroke='#B9AE92' stroke-width='2'/>
<path d='M652 222V190' stroke='#B98A22' stroke-width='4'/><path d='M634 192Q636 172 652 172T670 192Z' fill='#2F6B4C'/><path d='M640 222H664V217H640Z' fill='#B98A22'/>
{$flag}<path d='M360 0V34' stroke='#0F0D0C' stroke-width='3'/><path d='M322 58Q326 32 360 32T398 58Z' fill='#2F5140'/><path d='M326 58H394L386 65H334Z' fill='#F2CF6B'/>
{$chairs}{$faces}<ellipse cx='360' cy='262' rx='168' ry='36' fill='#5C3F26'/><ellipse cx='360' cy='256' rx='168' ry='36' fill='#7A5533'/><ellipse cx='360' cy='256' rx='120' ry='24' fill='#8A623D'/><path d='M340 290H380L388 320H332Z' fill='#3A2A1C'/><g transform='translate(360 262)'>" . house_prop($prop) . '</g></svg>';
}
