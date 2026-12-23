<?php
declare(strict_types=1);

/**
 * LMCodes: the pictures of night work, all drawn here: what a killer leaves behind, their card, the house with the windows,
 * the street, the kerb.
 */
/** Things left behind: [what it is called, the drawing in a square of 100]. The order is stored in v4_nw_names: add at the end. */
const MCC_NW_MARKS = [
    ['a black feather', "<path d='M22 84Q26 40 74 14Q82 44 52 66Q40 74 32 74z' fill='#17171C'/><path d='M22 86Q40 52 70 20' fill='none' stroke='#6D6F78' stroke-width='2.500'/><path d='M44 58l14 -2M52 46l15 -4M36 68l12 1' stroke='#3A3B43' stroke-width='2'/>"],
    ['a burnt match', "<path d='M20 80L62 34' stroke='#D9B98A' stroke-width='7' stroke-linecap='round'/><path d='M50 47L66 30' stroke='#3A2A20' stroke-width='7'/><circle cx='69' cy='27' r='8' fill='#151312'/><path d='M74 16q8 -6 2 -13' fill='none' stroke='#8C8779' stroke-width='2.500'/>"],
    ['a brass thimble', "<path d='M30 78L37 28Q50 16 63 28L70 78z' fill='#C39335'/><path d='M53 21q8 2 10 7l7 50H55z' fill='#8F6A22'/><path d='M26 76h48v8H26z' fill='#E3B53A'/><path d='M42 36h2M50 34h2M58 37h2M41 47h2M50 46h2M59 47h2M39 58h2M50 58h2M60 58h2' stroke='#5E4515' stroke-width='4' stroke-linecap='round'/>"],
    ['a chess knight', "<path d='M30 82h42v-8q-4 -4 -6 -12q12 -22 -4 -38l-8 -8l-3 9Q30 32 26 52l8 6q8 -8 14 -8q-2 12 -12 24l-6 4z' fill='#EDE6D4'/><circle cx='47' cy='36' r='3' fill='#17171C'/><path d='M26 82h50v7H26z' fill='#CFC6B4'/>"],
    ['a pressed violet', "<path d='M50 52Q46 74 36 88' fill='none' stroke='#55703F' stroke-width='4'/><path d='M44 68q-16 -4 -20 8q12 4 20 -8z' fill='#6A8A4E'/><ellipse cx='38' cy='30' rx='13' ry='10' fill='#6C4C96' transform='rotate(35 38 30)'/><ellipse cx='62' cy='30' rx='13' ry='10' fill='#6C4C96' transform='rotate(-35 62 30)'/><ellipse cx='34' cy='47' rx='12' ry='9' fill='#8663B2'/><ellipse cx='66' cy='47' rx='12' ry='9' fill='#8663B2'/><ellipse cx='50' cy='57' rx='11' ry='13' fill='#9A79C4'/><circle cx='50' cy='44' r='6' fill='#E3B53A'/>"],
    ['a tram ticket', "<path d='M22 30l54 -12l10 48l-54 12z' fill='#CFC19A'/><path d='M30 38l40 -9M32 47l24 -5M35 60l38 -8' stroke='#6E6248' stroke-width='3'/><circle cx='69' cy='42' r='6' fill='#1B1A1C'/><path d='M34 78l-10 -47' stroke='#A3966F' stroke-width='2' stroke-dasharray='3 3'/>"],
    ['a lump of sugar', "<path d='M24 42l28 -14l26 12l-27 15z' fill='#FBF8F0'/><path d='M24 42l27 13v30L25 70z' fill='#DAD4C6'/><path d='M78 40L51 55v30l26 -16z' fill='#B9B2A2'/><path d='M33 54h3M41 66h3M31 64h2M62 60h3M69 52h2M66 69h3' stroke='#F4F0E6' stroke-width='3'/>"],
    ['a bent nail', "<path d='M26 22h22v7H26z' fill='#B9BCC2'/><path d='M37 28v28q0 16 24 26' fill='none' stroke='#8D9098' stroke-width='8'/><path d='M57 77l17 10l-13 0z' fill='#8D9098'/><path d='M35 30v26' stroke='#D5D8DD' stroke-width='2'/>"],
    ['a lead seal', "<path d='M50 14v26' stroke='#A0793A' stroke-width='5'/><circle cx='50' cy='58' r='27' fill='#6E7278'/><circle cx='50' cy='58' r='19' fill='#84898F'/><path d='M50 45l4 9h9l-7 6l3 9l-9 -6l-9 6l3 -9l-7 -6h9z' fill='#4F535A'/>"],
    ['a die, showing one', "<path d='M26 30l36 -8l14 40l-38 14z' fill='#EDE6D4'/><path d='M26 30l12 46l-6 6L20 38z' fill='#B9B2A2'/><circle cx='51' cy='49' r='7' fill='#B8343A'/>"],
    ['a paper boat', "<path d='M16 56h68L70 80H30z' fill='#E9E2D0'/><path d='M50 20l22 36H28z' fill='#CFC7B3'/><path d='M50 20v36H28z' fill='#F6F1E6'/><path d='M36 66h28M40 73h20' stroke='#A79F8C' stroke-width='2'/>"],
    ['a cinema stub', "<path d='M20 34h60v10a6 6 0 0 0 0 12v10H20V56a6 6 0 0 0 0 -12z' fill='#B8413B'/><path d='M32 34v32' stroke='#7A2723' stroke-width='2' stroke-dasharray='4 3'/><path d='M40 45h32M40 54h20' stroke='#F2D8B0' stroke-width='4'/>"],
];
/** Cards: [what it is called, paper, ink, second colour, motif]. */
const MCC_NW_CARDS = [
    ['Plain ivory', '#E9E2D0', '#1A1719', '#B7AC94', "<path d='M206 0h2v180h-2z' fill='#B7AC94'/>"],
    ['Mourning', '#EDEBE6', '#0F0E10', '#0F0E10', "<path d='M0 0h300v180H0zM12 12v156h276V12z' fill='#0F0E10' fill-rule='evenodd'/>"],
    ['Midnight', '#151B2A', '#E8E4D8', '#8FA6C6', "<circle cx='246' cy='44' r='58' fill='#1E2740'/><path d='M262 12a34 34 0 1 0 20 50a28 28 0 1 1 -20 -50z' fill='#8FA6C6'/>"],
    ['Oxblood', '#5B1C20', '#F2E3C8', '#C98F3D', "<path d='M196 0h104v180h-44z' fill='#45151A'/><path d='M196 0h5l60 180h-5z' fill='#C98F3D'/>"],
    ['Keyhole', '#C9A04A', '#17130C', '#17130C', "<circle cx='248' cy='60' r='30' fill='#17130C'/><path d='M240 70h16l12 72h-40z' fill='#17130C'/>"],
    ['Rain', '#28323A', '#E9EDEA', '#6E8A97', "<path d='M20 -10l-30 60M70 -10L20 90M130 -20L70 100M190 -20L120 120M250 -20L170 140M310 -20L220 160M330 60L270 180' stroke='#3B4A55' stroke-width='5'/>"],
    ['Blinds', '#17171A', '#EFE6D0', '#D9A038', "<path d='M170 18h130v9H170zM170 42h130v9H170zM170 66h130v9H170zM170 90h130v9H170zM170 114h130v9H170zM170 138h130v9H170z' fill='#3A2F1B'/>"],
    ['Dockside', '#1F4A4B', '#F0E9D8', '#E3B53A', "<path d='M0 142q25 -14 50 0t50 0t50 0t50 0t50 0t50 0v38H0z' fill='#163637'/><path d='M0 158q25 -12 50 0t50 0t50 0t50 0t50 0t50 0v22H0z' fill='#0F2829'/>"],
];

/** One of the things left behind, alone. */
function nw_mark(int $mark, string $class = 'nw-mark'): string
{
    return "<svg class='{$class}' viewBox='0 0 100 100' aria-hidden='true'>" . MCC_NW_MARKS[$mark][1] . '</svg>';
}

/** A working name's card. */
function nw_card(string $name, int $card, int $mark, string $under = ''): string
{
    [, $paper, $ink, $two, $motif] = MCC_NW_CARDS[$card];
    $parts = explode(' ', $name, 2);
    $dark = hexdec(substr($paper, 1, 2)) < 128;
    return "<svg class='nw-card' viewBox='0 0 300 180' role='img' aria-label='" . e("{$name}. Leaves " . MCC_NW_MARKS[$mark][0]) . ".'><path d='M0 0h300v180H0z' fill='{$paper}'/>{$motif}<g font-family='Big Shoulders, Arial Narrow, Impact, sans-serif' font-weight='900' fill='{$ink}'><text x='24' y='56' font-size='26'>" . e($parts[0]) . "</text><text x='22' y='104' font-size='" . (strlen($parts[1] ?? '') > 8 ? 46 : 54) . "'>" . e($parts[1] ?? '') . "</text></g>"
        . ($under === '' ? '' : "<text x='24' y='154' font-family='Barlow, sans-serif' font-size='14' font-weight='600' fill='{$ink}'>" . e($under) . '</text>')
        . "<circle cx='248' cy='134' r='33' fill='#1E1C21' stroke='{$two}' stroke-width='" . ($dark ? 3 : 0) . "'/><g transform='translate(220 106) scale(.56)'>" . str_replace(['#17171C', '#151312'], ['#8C8F9A', '#77706B'], MCC_NW_MARKS[$mark][1]) . '</g></svg>';
}

/** The street from the roof across the way: a wet road, one lamp, one lit window, somebody waiting. $scene: 'wait', 'kerb' or 'empty'. */
function nw_street(string $scene, int $mark = 0, string $figure = ''): string
{
    $o = "<path d='M0 0h1200v420H0z' fill='#10141B'/><path d='M0 0h330v300H0z' fill='#1A1C22'/><path d='M330 40h250v260H330z' fill='#14161B'/><path d='M580 0h300v300H580z' fill='#1C1D23'/><path d='M880 60h320v240H880z' fill='#15171C'/>";
    $r = art_random(77);
    foreach ([[24, 26, 4, 4, 74, 64], [352, 66, 3, 4, 76, 58], [606, 26, 4, 4, 68, 64], [904, 86, 4, 3, 74, 66]] as [$x, $y, $nx, $ny, $dx, $dy]) {
        for ($i = 0; $i < $nx; $i++) {
            for ($k = 0; $k < $ny; $k++) {
                $lit = $r(0, 9);
                $o .= "<path d='M" . ($x + $i * $dx) . ' ' . ($y + $k * $dy) . "h40v40h-40z' fill='" . ($lit === 0 ? '#C98F3D' : ($lit < 3 ? '#34302A' : '#0D0F13')) . "'/>";
            }
        }
    }
    $o .= "<path d='M0 300h1200v120H0z' fill='#0B0C10'/><path d='M0 300h1200v14H0z' fill='#2A2B31'/><path d='M0 314h1200v5H0z' fill='#050608'/><path d='M812 96h112l150 220H662z' fill='#E3B53A' opacity='.12'/><ellipse cx='868' cy='330' rx='215' ry='26' fill='#4B3B1B'/><ellipse cx='868' cy='330' rx='130' ry='14' fill='#7A5D22'/>
<path d='M864 90h9v232h-9z' fill='#050608'/><path d='M838 84h60l-10 -18h-40z' fill='#050608'/><path d='M846 84h44q-4 13 -22 13t-22 -13z' fill='#FFE9A8'/><path d='M852 318h33v8h-33z' fill='#050608'/>
<path d='M90 372h210M390 388h130M560 366h90M1040 384h120' stroke='#1D2027' stroke-width='5'/>";
    if ($scene === 'wait') {
        $o .= "<g transform='translate(735 168) scale(.86)'><path d='M26 42q18 -10 36 0l10 58l6 74q-32 12 -68 0l6 -74z' fill='#050506'/><path d='M24 176h14l-2 14H22zM50 176h14l4 14H52z' fill='#050506'/><path d='M22 30q22 -10 48 0l-2 6q-24 -6 -46 0z' fill='#050506'/><path d='M30 30l3 -18q12 -8 26 0l3 18z' fill='#050506'/><path d='M34 34h24v10q-10 8 -22 0z' fill='#050506'/><circle cx='66' cy='42' r='3' fill='#F08A3A'/><path d='M69 36q8 -10 2 -20q-4 -8 4 -16' fill='none' stroke='#5B5E68' stroke-width='3'/></g>";
    } elseif ($scene === 'kerb') {
        $o .= $figure . "<g transform='translate(890 296) rotate(-12) scale(.62)'><ellipse cx='50' cy='90' rx='40' ry='6' fill='#000' opacity='.5'/>" . MCC_NW_MARKS[$mark][1] . '</g>';
    }
    return "<svg class='nw-street' viewBox='0 0 1200 420' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$o}</svg>";
}
