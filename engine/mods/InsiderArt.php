<?php
declare(strict_types=1);

/** LMCodes: the drawings for the insider: a wall of lockers with one of them open, and the five things that can be in it. */

/** One of the five sorts of thing, 80 by 80. */
function insider_thing(string $form): string
{
    return match ($form) {
        'tip' => "<path d='M16 20l42-6 8 46-42 7z' fill='#EFE6CF'/><path d='M16 20l25 18 17-24z' fill='#D5C9A8'/><path d='M27 46l28-4M28 53l20-3' stroke='#6B5F49' stroke-width='3'/>",
        'key' => "<path d='M22 22a14 14 0 1 0 .1 0zM22 30a6 6 0 1 1-.1 0z' fill='#D9A93A' fill-rule='evenodd'/><path d='M34 32l34 26-5 7-6-5-4 5-6-5 4-5-22-16z' fill='#D9A93A'/><path d='M34 32l34 26-2 3-34-25z' fill='#F2CC6B'/>",
        'coat' => "<path d='M40 10q7 0 6 6-1 4-6 5v5' fill='none' stroke='#B9BEC2' stroke-width='3'/><path d='M40 24l20 9 7 26-9 3-4-13v23H26V49l-4 13-9-3 7-26z' fill='#3F5F8C'/><path d='M40 24l-7 5 7 14 7-14z' fill='#E8E2D2'/><path d='M40 43v29' stroke='#27405F' stroke-width='2'/><path d='M46 50h3v3h-3zM46 59h3v3h-3z' fill='#E3B53A'/>",
        'eye' => "<path d='M6 32h30v12q-2 15-15 15T6 44zM44 32h30v12q-2 15-15 15T44 44z' fill='#C99A3A'/><path d='M10 36h22v8q-2 11-11 11T10 44zM48 36h22v8q-2 11-11 11T48 44z' fill='#33434D'/><path d='M34 37q6-5 12 0M7 34L3 22M73 34l4-12' fill='none' stroke='#C99A3A' stroke-width='4'/><path d='M12 38h9l-8 12zM50 38h9l-8 12z' fill='#7E97A3'/>",
        default => "<path d='M12 18h24l5 7h27v42H12z' fill='#B98A4B'/><path d='M17 24h46v14H17z' fill='#EFE6CF'/><path d='M12 31h56v36H12z' fill='#D2A562'/><path d='M40 31v36' stroke='#8C3B34' stroke-width='3'/><path d='M40 44a5 5 0 1 0 .1 0z' fill='#8C3B34'/>",
    };
}

function insider_thing_svg(string $form): string
{
    return "<svg class='thing' viewBox='0 0 80 80' aria-hidden='true'>" . insider_thing($form) . '</svg>';
}

/** The lockers, 1200 by 340. $forms is what is in the open one, up to six; $name goes on the card in its door. $drop is a big job that is on: a bag on the bench. */
function insider_lockers(array $forms, string $name, bool $drop): string
{
    $o = "<path d='M0 0h1200v340H0z' fill='#1B2426'/><path d='M0 0h1200v34H0z' fill='#11181A'/><path d='M0 286h1200v54H0z' fill='#2B2622'/><path d='M0 286h1200v5H0z' fill='#443B33'/>";
    for ($i = 0; $i < 11; $i++) {
        if ($i === 4 || $i === 5) {
            continue;
        }
        $x = 26 + $i * 106;
        $o .= "<path d='M{$x} 50h98v236h-98z' fill='" . ($i % 3 === 1 ? '#3B5F57' : '#35554E') . "'/><path d='M{$x} 50h98v4h-98zM{$x} 50h4v236h-4z' fill='#4F7A70'/><path d='M" . ($x + 24) . " 72h50M" . ($x + 24) . " 81h50M" . ($x + 24) . " 90h50' stroke='#213A35' stroke-width='4'/>"
            . "<path d='M" . ($x + 80) . " 156h7v26h-7z' fill='#A9B3AE'/><path d='M" . ($x + 28) . " 108h42v18h-42z' fill='#D9CFB6'/><path d='M" . ($x + 34) . ' 115h' . (14 + $i * 5 % 17) . "M" . ($x + 34) . " 120h20' stroke='#6B5F49' stroke-width='2'/>";
        if ($i % 4 === 2) {
            $o .= "<path d='M" . ($x + 74) . " 178a8 9 0 1 1 18 0v4h-3v-4a5 6 0 0 0-12 0v4h-3z' fill='#8D9490'/><path d='M" . ($x + 72) . " 182h22v17h-22z' fill='#B98A3A'/>";
        }
    }
    // the open one, its door swung out to the left, and the lamp that shines into it
    $o .= "<path d='M450 50h206v236H450z' fill='#0C1112'/><path d='M462 60h182v216H462z' fill='#25302F'/><path d='M462 60h182v10H462zM462 60h10v216h-10z' fill='#171F1F'/><path d='M462 162h182v9H462z' fill='#4F7A70'/><path d='M450 50l-48-16v268l48-16z' fill='#456D63'/><path d='M402 34l5 1v266l-5 1z' fill='#6A9A8D'/><path d='M412 100l28 5v26l-28-3z' fill='#E9DFC4'/>"
        . "<path d='M417 108l17 3M417 115l12 2' stroke='#6B5F49' stroke-width='2.500'/><path d='M412 160l28 2v40l-28 2z' fill='#D9CFB6'/><path d='M416 170l20 1v14l-20 1z' fill='#4C7FA3'/><path d='M416 190h16M416 196h12' stroke='#8A7D62' stroke-width='2'/>";
    foreach (array_slice(array_values($forms), 0, 6) as $i => $f) {
        $o .= "<g transform='translate(" . (474 + $i % 3 * 58) . ' ' . ($i < 3 ? 98 : 200) . ") scale(.66)'>" . insider_thing($f) . '</g>';
    }
    if (!$forms) {
        $o .= "<path d='M488 276l6-34h34l6 34z' fill='#3A4648'/><path d='M496 242q15-20 30 0' fill='none' stroke='#3A4648' stroke-width='4'/><path d='M556 84h34v10h-34z' fill='#171F1F'/><path d='M573 94v12q-14 4-16 14h32q-2-10-16-14' fill='none' stroke='#59686A' stroke-width='3'/>";
    }
    $o .= "<path d='M548 0h10v20h-10z' fill='#0A0E0F'/><path d='M520 34q4-18 33-18t33 18z' fill='#E3B53A'/><path d='M520 34h66l86 252H434z' fill='#FFE2A0' opacity='.09'/>";
    // the clock that everybody is paid by, and the bench
    $h = (int)date('G') % 12;
    $m = (int)date('i');
    $o .= "<path d='M846 8h128v96H846z' fill='#0E1415'/><path d='M910 14a42 42 0 1 0 .1 0z' fill='#E9DFC4'/><path d='M910 20v7M910 85v7M875 56h7M938 56h7' stroke='#4A4234' stroke-width='3'/><g stroke='#1A1613' stroke-linecap='round'><path d='M910 56V36' stroke-width='5' transform='rotate(" . ($h * 30 + intdiv($m, 2)) . " 910 56)'/><path d='M910 56V28' stroke-width='3' transform='rotate(" . $m * 6 . " 910 56)'/></g>"
        . "<path d='M690 268h380v14H690z' fill='#8A5F36'/><path d='M690 268h380v4H690z' fill='#B27F49'/><path d='M716 282h14v44h-14zM1030 282h14v44h-14z' fill='#5B3E22'/>"
        . ($drop ? "<path d='M850 268l8-40h84l8 40z' fill='#6E4A2A'/><path d='M858 228h84l1 8h-86z' fill='#8F6238'/><path d='M880 228q20-28 40 0' fill='none' stroke='#3B2715' stroke-width='6'/>" : "<path d='M860 268v-9q0-7 9-9l22-7q6-10 14-9l5 34z' fill='#241D18'/><path d='M916 268v-9q0-7 9-9l22-7q6-10 14-9l5 34z' fill='#30271F'/>");
    return "<svg class='lockers' viewBox='0 0 1200 340' preserveAspectRatio='xMidYMid slice' role='img' aria-label='" . e($name !== '' ? "The lockers at {$name}. Yours is open" : 'A row of lockers. One is open') . "'>{$o}</svg>";
}
