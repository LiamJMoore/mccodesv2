<?php
declare(strict_types=1);

/**
 * Pets, drawn from the side, facing right, 120 by 80 with the ground at y = 76.
 *
 * What a pet looks like follows from what it is: its breed; a coat picked by its owner's number; its age, which is its
 * level (young, grown, an old hand with a grey muzzle); its mood, which is how full it is; and a gold collar once it
 * has won enough. Nothing is stored. Legs, wings and tails carry classes that css/page/pet.css moves when it runs.
 */
const MCC_PET_GROWN = 4;                  // the level at which it is no longer young
const MCC_PET_OLD = 15;                   // and at which it goes grey
const MCC_PET_GOLD_COLLAR = 10;           // races won
/** breed => coats, each [body, shade, light] */
const MCC_PET_COATS = [
    'pitbull' => [['#8A6A4C', '#6B4F37', '#EADCC6'], ['#5C6470', '#434A55', '#D5D9DE'], ['#A65A34', '#824325', '#F0D9BE'], ['#3A3532', '#262220', '#D9CFC2']],
    'alleycat' => [['#C9793A', '#A05A25', '#F2D8B4'], ['#6B6F78', '#4F525A', '#E1E3E6'], ['#3B3A40', '#29282D', '#F0EDE6'], ['#B9A48A', '#93806A', '#F3EADB']],
    'hawk' => [['#7A5534', '#573A21', '#E7D3AE'], ['#6A6F78', '#4A4E56', '#DADDE0'], ['#93452C', '#6B2F1D', '#EED3AC'], ['#4A3B30', '#33281F', '#D9C6A5']],
    'ferret' => [['#B08D62', '#5A412A', '#F1E4CC'], ['#D9CDB6', '#8B7B63', '#FBF6EA'], ['#6E5A49', '#3E3128', '#E6D9C6'], ['#94826E', '#4C3F33', '#EFE6D8']],
    'greyhound' => [['#8E949C', '#6C727A', '#E4E7EA'], ['#C79A62', '#A17843', '#F3E2C6'], ['#40444D', '#2D3037', '#CBCFD6'], ['#D8D2C6', '#ACA595', '#FFFFFF']],
    'python' => [['#6F7F3B', '#49552A', '#D9C66A'], ['#A8763E', '#6E4A22', '#EFD59B'], ['#3F6B5B', '#28483D', '#BFD8A8'], ['#8C8A85', '#5C5A56', '#EDE7D2']],
];

/** How a pet is, in a word: 'young', 'grown' or 'old'. */
function pet_age(int $level): string
{
    return $level < MCC_PET_GROWN ? 'young' : ($level < MCC_PET_OLD ? 'grown' : 'old');
}

/** 'glad', 'fine' or 'hungry', from how full it is. */
function pet_mood(int $full): string
{
    return $full >= 70 ? 'glad' : ($full >= 30 ? 'fine' : 'hungry');
}

/** One animal. $seed picks the coat. $running draws a hawk with its wings out and a python at full stretch. */
function pet_svg(string $type, int $seed, int $level = 5, int $full = 100, int $wins = 0, bool $running = false, string $class = 'pet-pic'): string
{
    [$body, $shade, $light] = MCC_PET_COATS[$type][$seed % 4] ?? ['#777', '#555', '#ddd'];
    [$age, $mood] = [pet_age($level), pet_mood($full)];
    $sad = $mood === 'hungry';
    $collar = $wins >= MCC_PET_GOLD_COLLAR ? '#E3B53A' : '#A3322C';
    $eye = fn (int $x, int $y, float $r = 2.2): string => $sad ? "<path d='M" . ($x - 3) . " {$y}h6' stroke='#120E0A' stroke-width='1.8' stroke-linecap='round'/>" : "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='#120E0A'/><circle cx='" . ($x + .7) . "' cy='" . ($y - .7) . "' r='.7' fill='#fff'/>";
    // legs turn about the hip; the far pair is drawn first and darker
    $leg = fn (string $n, int $x, int $y, string $d, float $w, string $c): string => "<path class='leg {$n}' style='transform-origin:{$x}px {$y}px' d='M{$x} {$y}{$d}' fill='none' stroke='{$c}' stroke-width='{$w}' stroke-linecap='round' stroke-linejoin='round'/>";
    $tail = fn (int $x, int $y, string $d, float $w): string => "<path class='tail' style='transform-origin:{$x}px {$y}px' d='M{$x} {$y}{$d}' fill='none' stroke='{$body}' stroke-width='{$w}' stroke-linecap='round'/>";
    $head = '';
    switch ($type) {
        case 'pitbull':
            $o = $leg('b1', 38, 50, 'l-3 12l2 11', 9, $shade) . $leg('f1', 76, 50, 'l3 12l-2 11', 9, $shade) . $tail(25, 40, $sad ? 'q-9 8 -7 20' : 'q-12 -2 -15 -13', 5.5)
                . "<path d='M22 43q0 -13 17 -14l38 -2q16 1 17 17q-1 14 -16 15l-22 -3l-22 1q-12 -1 -12 -14z' fill='{$body}'/><path d='M74 30q18 0 18 16q-1 12 -13 13q6 -13 -5 -29z' fill='{$light}'/>"
                . $leg('b2', 32, 50, 'l-4 12l3 11', 10, $body) . $leg('f2', 82, 52, 'l1 11l0 10', 10, $body) . "<path d='M77 28q6 8 17 8' stroke='{$collar}' stroke-width='5' fill='none'/>";
            $head = "<path d='M78 20q1 -12 16 -12q10 0 13 8l8 3q4 6 0 12l-14 4q-22 2 -23 -15z' fill='{$body}'/><path d='M103 20l12 0q3 5 0 10l-12 3q-4 -7 0 -13z' fill='{$light}'/><path d='M112 19q5 0 5 4l-5 1z' fill='#120E0A'/><path d='M104 29l9 -1' stroke='#120E0A' stroke-width='1.3'/>"
                . "<path d='" . ($sad ? 'M84 11l-8 12l9 1z' : 'M82 12l-3 -9l11 5z') . "' fill='{$shade}'/>" . $eye(99, 17);
            break;
        case 'greyhound':
            $o = $leg('b1', 38, 45, 'l-8 11l7 7l-3 11', 5, $shade) . $leg('f1', 80, 48, 'l5 12l-3 14', 5, $shade) . $tail(28, 41, $sad ? 'q-10 9 -6 24' : 'q-14 6 -20 -8', 3.5)
                . "<path d='M26 42q5 -12 26 -10q22 -7 35 2q8 12 -4 20q-10 5 -17 -3q-14 -8 -24 0q-13 5 -16 -9z' fill='{$body}'/><path d='M78 56q10 -3 9 -16q7 10 -2 14z' fill='{$light}'/><path d='M80 37l12 -20l8 5l-7 23z' fill='{$body}'/>"
                . $leg('b2', 33, 46, 'l-9 11l8 7l-4 10', 5.6, $body) . $leg('f2', 84, 49, 'l0 12l-2 13', 5.6, $body) . "<path d='M86 26l11 5' stroke='{$collar}' stroke-width='5'/>";
            $head = "<path d='M91 17q0 -8 9 -8q6 0 8 4l10 5q2 4 -2 5l-15 2q-9 0 -10 -8z' fill='{$body}'/><path d='M107 15l10 3q2 4 -2 5l-9 1z' fill='{$light}'/><path d='M116 17.500q4 1 2 3.500l-3 -1z' fill='#120E0A'/><path d='" . ($sad ? 'M95 11l-9 10l9 3z' : 'M95 11l-9 -6l12 1z') . "' fill='{$shade}'/>" . $eye(103, 15, 1.9);
            break;
        case 'alleycat':
            $o = $leg('b1', 38, 46, 'l-4 13l3 15', 6, $shade) . $leg('f1', 76, 46, 'l4 14l-2 14', 6, $shade) . $tail(28, 42, $sad ? 'q-14 8 -10 20q4 10 -8 10' : 'q-20 -2 -16 -20q2 -14 -8 -16', 5.5)
                . "<path d='M26 43q3 -11 22 -10l30 -3q13 2 11 16q-4 9 -18 7l-30 0q-15 1 -15 -10z' fill='{$body}'/><path d='M44 33l3 11M54 32l2 12M64 31l1 11' stroke='{$shade}' stroke-width='3.4' stroke-linecap='round'/>"
                . $leg('b2', 33, 46, 'l-5 13l4 15', 6.6, $body) . $leg('f2', 82, 47, 'l0 13l0 14', 6.6, $body) . "<path d='M82 34q6 5 14 3' stroke='{$collar}' stroke-width='4' fill='none'/>";
            $head = "<path d='" . ($sad ? 'M82 20l-8 -4l12 -5zM100 14l11 0l-7 9z' : 'M82 20l0 -15l11 8zM97 11l12 -7l0 16z') . "' fill='{$shade}'/><ellipse cx='95' cy='23' rx='14' ry='12.5' fill='{$body}'/><path d='M92 28q8 -4 15 0q-1 7 -8 7t-7 -7z' fill='{$light}'/><path d='M99 27l4 0l-2 2.500z' fill='#7A2E2A'/><path d='M104 30l12 -2M104 32l11 3' stroke='#EEE' stroke-width='.8'/><path d='M91 11l0 5M96 11l0 4' stroke='{$shade}' stroke-width='2.4'/>"
                . ($sad ? $eye(93, 22) . $eye(104, 22) : "<ellipse cx='93' cy='22' rx='2.6' ry='3' fill='#D9C24A'/><ellipse cx='104' cy='22' rx='2.6' ry='3' fill='#D9C24A'/><path d='M93 19.500v5M104 19.500v5' stroke='#120E0A' stroke-width='1.5'/>");
            break;
        case 'ferret':
            $o = $leg('b1', 34, 58, 'l-2 8l4 7', 6, $shade) . $leg('f1', 80, 56, 'l4 9l0 8', 6, $shade) . $tail(22, 57, $sad ? 'q-10 8 -16 14' : 'q-10 -2 -16 -12', 8)
                . "<path d='M18 57q2 -16 28 -14q20 -11 40 -2q9 8 0 17l-54 5q-14 1 -14 -6z' fill='{$body}'/><path d='M34 61q30 -7 52 -7l-2 5l-46 4z' fill='{$light}'/>"
                . $leg('b2', 30, 59, 'l-3 8l4 6', 6.6, $shade) . $leg('f2', 84, 57, 'l1 8l1 8', 6.6, $shade) . "<path d='M81 40q3 9 11 12' stroke='{$collar}' stroke-width='4.4' fill='none'/>";
            $head = "<circle cx='90' cy='" . ($sad ? 36 : 32) . "' r='4.5' fill='{$light}'/><path d='M82 42q3 -11 16 -9q9 1 16 10q-1 6 -9 6l-15 1q-9 0 -8 -8z' fill='{$light}'/><path d='M94 34q9 1 14 8l-8 3q-8 -2 -6 -11z' fill='{$shade}'/><path d='M112 41q4 1 2 4l-4 -1z' fill='#7A2E2A'/>"
                . ($sad ? "<path d='M99 40h5' stroke='#fff' stroke-width='1.6'/>" : "<circle cx='102' cy='39.5' r='2.3' fill='#120E0A'/><circle cx='102.8' cy='38.8' r='.8' fill='#fff'/>");
            break;
        case 'hawk':
            if ($running) {
                $o = "<path d='M42 44l-30 -4l4 8l-6 5l32 -1z' fill='{$shade}'/><path d='M34 46q22 -14 48 -11q14 2 12 10q-10 10 -34 9q-18 0 -26 -8z' fill='{$body}'/><path d='M56 53q20 2 34 -6q-12 12 -34 6z' fill='{$light}'/><path class='wing' style='transform-origin:66px 42px' d='M76 42q-6 -28 -46 -38l6 8l-10 -1l10 9l-9 1q14 20 32 22z' fill='{$shade}'/>";
                $head = "<circle cx='93' cy='36' r='9.5' fill='{$body}'/><path d='M101 32q10 1 9 9l-9 -1z' fill='#E3B53A'/><path d='M91 30l12 2' stroke='{$shade}' stroke-width='2.6'/>" . $eye(97, 35);
                break;
            }
            $o = "<path d='M40 58l-16 14l6 1l-2 5l22 -14z' fill='{$shade}'/><path d='M58 62l-2 12M66 62l2 12' stroke='#C99A2E' stroke-width='4' stroke-linecap='round'/><path d='M51 75h11M63 75h11' stroke='#C99A2E' stroke-width='3' stroke-linecap='round'/>"
                . "<path d='M38 60q-4 -26 20 -36q24 -4 26 16q-2 22 -24 28q-14 2 -22 -8z' fill='{$body}'/><path d='M66 30q16 -2 17 11q-2 18 -21 26q12 -16 4 -37z' fill='{$light}'/><path d='M72 40l5 1M70 47l6 1M67 54l6 1' stroke='{$shade}' stroke-width='2'/>"
                . "<path class='tail' style='transform-origin:52px 32px' d='" . ($sad ? 'M50 28q-14 16 -14 44q22 -8 28 -34z' : 'M50 28q-16 14 -20 38q24 -4 34 -30z') . "' fill='{$shade}'/><path d='M66 64l5 0' stroke='{$collar}' stroke-width='4'/>";
            $head = "<path d='M58 20q2 -13 15 -13q13 1 13 14q-2 12 -15 12q-13 -1 -13 -13z' fill='{$body}'/><path d='M83 15q13 2 11 13q-5 -4 -11 -3z' fill='#E3B53A'/><path d='M91 21q4 3 3 7l-4 -3z' fill='#5B4413'/><path d='M72 " . ($sad ? '14l12 4' : '12l12 2') . "' stroke='{$shade}' stroke-width='3'/>" . $eye(79, 18, 2.6);
            break;
        default:                          // the python
            $band = fn (string $d): string => "<path d='{$d}' fill='none' stroke='{$body}' stroke-width='12' stroke-linecap='round'/><path d='{$d}' fill='none' stroke='{$light}' stroke-width='5' stroke-dasharray='5 8'/><path d='{$d}' fill='none' stroke='{$shade}' stroke-width='2' stroke-dasharray='2 11'/>";
            if ($running) {
                $o = "<g class='slide'>" . $band('M8 70q10 -14 22 -6t22 -2t20 -2t18 -8') . '</g>';
                $head = "<ellipse cx='98' cy='51' rx='12' ry='7.5' fill='{$body}' transform='rotate(-8 98 51)'/><path d='M109 51l9 -1l-4 -2M118 50l-4 3' stroke='#C4574F' stroke-width='1.5' fill='none'/>" . $eye(102, 48, 1.9);
                break;
            }
            $o = $band('M18 66q0 -8 38 -8t38 7t-38 8t-38 -7') . $band('M28 54q0 -7 28 -7t28 6t-28 7t-28 -6') . $band($sad ? 'M38 44q2 -6 20 -5t26 6' : 'M40 44q2 -8 20 -6t20 -4q8 -8 0 -18') . ($wins >= MCC_PET_GOLD_COLLAR ? "<path d='" . ($sad ? 'M74 38l-2 11' : 'M76 24l12 0') . "' stroke='{$collar}' stroke-width='4'/>" : '');
            $head = $sad ? "<ellipse cx='92' cy='47' rx='13' ry='7.5' fill='{$body}'/>" . $eye(96, 45) : "<ellipse cx='88' cy='13' rx='13' ry='8' fill='{$body}'/><path d='M100 14l10 0l-4 -2.500M110 14l-4 2.5' stroke='#C4574F' stroke-width='1.5' fill='none'/>" . $eye(92, 11);
    }
    // the young are small with big heads; the old are grey about the face
    $at = ['pitbull' => '92px 24px', 'greyhound' => '98px 20px', 'alleycat' => '94px 26px', 'ferret' => '92px 42px', 'hawk' => $running ? '92px 38px' : '72px 26px'][$type] ?? '88px 18px';
    $grey = $age === 'old' ? ['pitbull' => 'M100 26q6 6 13 4M97 11l5 2', 'greyhound' => 'M104 22l10 1M99 11l5 1', 'alleycat' => 'M92 32q7 5 14 0M99 13l0 4', 'ferret' => 'M100 47l9 0M96 36l4 1', 'hawk' => $running ? 'M88 41l6 2' : 'M66 26q4 4 9 4M66 12l4 -2'][$type] ?? '' : '';
    return "<svg class='{$class} is-{$type} is-{$mood}' viewBox='0 0 120 80' aria-hidden='true'><g" . ($age === 'young' ? " transform='translate(14 17.5) scale(.77)'" : '') . ">{$o}<g class='head' style='transform-origin:{$at}" . ($age === 'young' ? ';transform:scale(1.18)' : '') . "'>{$head}"
        . ($grey !== '' ? "<path d='{$grey}' stroke='#E8E6E0' stroke-width='2.4' stroke-linecap='round' fill='none'/>" : '') . '</g></g></svg>';
}
