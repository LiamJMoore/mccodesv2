<?php
declare(strict_types=1);

/**
 * LMCodes: a player's own figure (engine/Figure.php) with what they carry on them: the weapon in the right hand, the other
 * one through the belt or across the back, and the coat or the plate they put on this morning. For kitart.php, which asks no
 * database: everything is in the address, so a browser keeps the picture until the player changes something.
 *
 * Things are the drawings of engine/ItemArt.php. All they need besides is where a hand goes on each and which way it points.
 */
require_once __DIR__ . '/Art.php';
require_once __DIR__ . '/ItemArt.php';
require_once __DIR__ . '/Figure.php';

/** Where the hand goes on a thing's 64 by 64 tile, the way it points there in degrees (0 to the right, 90 down), and how large it is on somebody 640 tall. */
const MCC_KIT_GRIPS = [
    'club' => [19, 46, -47, 2.7], 'nailbat' => [19, 47, -47, 2.7], 'cosh' => [17, 49, -47, 1.9], 'spanner' => [20, 45, -45, 2.2], 'sledge' => [25, 43, -52, 3], 'hammer' => [22, 46, -52, 2.3], 'pick' => [24, 45, -52, 3], 'boathook' => [22, 44, -45, 3.8],
    'cranehook' => [32, 14, 90, 2.2], 'grapnel' => [36, 23, 105, 2.4], 'chain' => [19, 16, 45, 2.4], 'knuckles' => [32, 27, 90, 1.1], 'glove' => [32, 48, -90, 1], 'gloves' => [30, 46, -90, 1], 'belt' => [54, 41, 180, 1.7],
    'knife' => [21, 43, -47, 1.6], 'razor' => [47, 38, 200, 1.5], 'scalpel' => [25, 42, -47, 1.3], 'swordcane' => [16, 48, -47, 3], 'brokenbottle' => [22, 47, -50, 1.6],
    'machete' => [21, 48, -47, 2.4], 'cleaver' => [24, 46, -50, 1.9], 'sword' => [20, 46, -47, 3], 'sabre' => [21, 45, -47, 2.9], 'sabres' => [19, 47, -47, 2.8], 'rapier' => [18, 47, -47, 3.1], 'axe' => [24, 45, -52, 3], 'halberd' => [27, 39, -47, 3.8], 'billhook' => [22, 45, -47, 2.8], 'harpoon' => [25, 42, -47, 3.6],
    'hand' => [17, 41, 0, 1.5], 'zipgun' => [22, 42, 0, 1.5], 'machinepistol' => [28, 40, 0, 1.9],
    'rifle' => [23, 42, -32, 3], 'sawnoff' => [20, 45, -26, 2.2], 'riotgun' => [28, 38, -36, 3], 'carbine' => [30, 38, -30, 2.7], 'harpoongun' => [18, 42, -20, 2.4], 'canegun' => [32, 33, 118, 3], 'bow' => [47, 27, 45, 3.2],
    'tommygun' => [24, 44, -27, 3], 'puntgun' => [20, 46, -28, 3.9], 'antitank' => [30, 42, -26, 3.6],
    'lambleg' => [16, 48, -45, 2.2], 'selfiestick' => [17, 47, -45, 2.4], 'breakerbar' => [16, 48, -45, 2.6], 'chainsaw' => [22, 49, -60, 2.8], 'trimmer' => [19, 48, -50, 2.8], 'pan' => [17, 47, -45, 2.2], 'foamsword' => [17, 47, -45, 2.4], 'putter' => [22, 50, -60, 3],
    'nailgun' => [18, 37, 0, 1.7], 'boulder' => [32, 44, 64, 1.7],
];
/** The rest use the numbers of the shape after them. */
const MCC_KIT_LIKE = ['bat' => 'club', 'crowbar' => 'club', 'flick' => 'knife', 'revolver' => 'hand', 'silenced' => 'hand', 'pistol' => 'hand', 'derringer' => 'hand', 'flare' => 'hand', 'shotgun' => 'rifle', 'scoped' => 'rifle', 'doublerifle' => 'rifle', 'blunderbuss' => 'rifle'];
/** Nobody carries one of these. It stands on the floor beside them. */
const MCC_KIT_STANDS = ['machinegun', 'watergun', 'cannon', 'pompom'];
/** What goes through a belt; anything longer is on a strap across the back. */
const MCC_KIT_SMALL = ['cosh', 'spanner', 'hammer', 'knuckles', 'glove', 'gloves', 'belt', 'chain', 'cranehook', 'knife', 'flick', 'razor', 'scalpel', 'brokenbottle', 'cleaver', 'revolver', 'silenced', 'pistol', 'derringer', 'zipgun', 'flare', 'machinepistol', 'nailgun', 'pan', 'lambleg', 'boulder'];
/** Armour that is clothes: the piece of engine/Clothes.php it is most like. */
const MCC_KIT_CLOTHES = ['jacket' => ['coat', 'work_blue'], 'leather' => ['coat', 'jacket_leather'], 'donkey' => ['coat', 'work_ash'], 'overcoat' => ['coat', 'over_grey'], 'raincoat' => ['coat', 'oilskin'], 'furcoat' => ['coat', 'fur_silver'], 'waistcoat' => ['coat', 'vest_brown'],
    'jersey' => ['coat', 'roll_cream'], 'dinnerjacket' => ['coat', 'dinner_black'], 'suit' => ['coat', 'suit_grey'], 'platecoat' => ['coat', 'over_black'], 'boots' => ['shoes', 'boots_brown'], 'shoes' => ['shoes', 'twotone'], 'hat' => ['hat', 'fedora_brown'], 'cap' => ['hat', 'cap_tweed'], 'trenchcoat' => ['coat', 'trench_sand'], 'leathers' => ['coat', 'gang_coat']];
/** Armour that goes on over them: where the middle of its top edge is on its tile, and its size for somebody of ordinary build. */
const MCC_KIT_OVER = ['padded' => [32, 10, 3.1], 'lifejacket' => [32, 11, 3.1], 'apron' => [32, 13, 3.4], 'corset' => [32, 13, 2.6], 'fencing' => [32, 13, 2.9], 'vest' => [32, 10, 3.1], 'flak' => [32, 10, 3.1], 'ballistic' => [32, 10, 3.1], 'boilervest' => [32, 10, 3.1],
    'mailapron' => [32, 14, 3.3], 'breastplate' => [32, 10, 2.8], 'turret' => [32, 20, 2.7], 'scarf' => [32, 12, 1.9],
    'puffer' => [32, 6, 3.2], 'stabvest' => [32, 10, 3.1], 'undervest' => [32, 7, 3.1], 'softvest' => [32, 10, 3.1], 'platecarrier' => [32, 8, 3], 'ceramicplates' => [32, 6, 2.4]];
/** On the head: the middle of the chin or the brim, its size, and how far up it sits. */
const MCC_KIT_HEAD = ['balaclava' => [32, 42, 2.15, 138], 'helmet' => [32, 34, 2, 82], 'diving' => [32, 46, 2.6, 160], 'platesuit' => [32, 13, 3.8, 84], 'bombsuit' => [32, 17, 4, 88], 'rescuesuit' => [32, 19, 4, 88], 'knitmask' => [32, 50, 2.15, 142], 'bikehelmet' => [32, 38, 2, 84], 'visorhelmet' => [32, 50, 2.3, 148], 'fullkit' => [32, 13, 4.6, 96]];
const MCC_KIT_SHIELDS = ['shield' => 3, 'roundshield' => 2.6, 'manhole' => 2.8];

/** One thing, turned about the point $from of its tile, which is put at $to. $flip draws it the other way round. */
function kit_thing(string $shape, int $seed, array $from, array $to, float $size, float $turn = 0, bool $flip = false): string
{
    return "<g transform='translate({$to[0]} {$to[1]}) rotate(" . round($turn, 1) . ') scale(' . ($flip ? -$size : $size) . " {$size}) translate(" . -$from[0] . ' ' . -$from[1] . ")'>" . item_art_draw($shape, $seed) . '</g>';
}

/** [shape, seed] from 'shotgun.3', or null. */
function kit_code(string $code): ?array
{
    return preg_match('/^([a-z]{1,20})\.(\d{1,2})$/', $code, $m) && isset(MCC_ITEM_SHAPES[$m[1]]) ? [$m[1], (int)$m[2]] : null;
}

/** Somebody ($look as engine/Person.php has them) with things on: each is [shape, seed] or null. */
function kit_figure(array $look, ?array $main, ?array $second, ?array $armour): string
{
    $p = person_clean($look);
    if ($main !== null && !in_array($main[0], MCC_KIT_STANDS, true)) {
        unset($p['wear']['hand']);                                        // that hand is taken
    }
    if ($armour !== null && isset(MCC_KIT_CLOTHES[$armour[0]])) {
        [$slot, $piece] = MCC_KIT_CLOTHES[$armour[0]];
        $p['wear'][$slot] = $piece;
    }
    if ($armour !== null && isset(MCC_KIT_HEAD[$armour[0]])) {
        unset($p['wear']['hat'], $p['wear']['mouth']);
    }
    $grip = fn (string $shape): array => MCC_KIT_GRIPS[$shape] ?? MCC_KIT_GRIPS[MCC_KIT_LIKE[$shape] ?? 'club'];
    $build = ['slim' => .92, 'even' => 1, 'broad' => 1.18, 'heavy' => 1.24][$p['build']] ?? 1;
    $behind = $front = '';
    if ($second !== null) {
        [$x, $y, $way, $size] = $grip($second[0]);
        if (in_array($second[0], MCC_KIT_STANDS, true)) {
            $behind .= kit_thing($second[0], $second[1], [32, 52], [96, 590], 2.6, 0, true);
        } elseif (in_array($second[0], MCC_KIT_SMALL, true)) {
            $front .= kit_thing($second[0], $second[1], [$x, $y], [200 - 26 * $build, 280], $size * .9, 78 - $way);
        } else {                                                          // the butt up by the left ear, the rest down behind
            $behind .= kit_thing($second[0], $second[1], [32, 32], [186, 218], $size * 1.1, 62 + $way + 90, false);
        }
    }
    if ($armour !== null && isset(MCC_KIT_OVER[$armour[0]])) {
        [$x, $y, $size] = MCC_KIT_OVER[$armour[0]];
        $front = kit_thing($armour[0], $armour[1], [$x, $y], [200, 154], $size * $build) . $front;
    } elseif ($armour !== null && isset(MCC_KIT_HEAD[$armour[0]])) {
        [$x, $y, $size, $at] = MCC_KIT_HEAD[$armour[0]];
        $front = kit_thing($armour[0], $armour[1], [$x, $y], [200, $at], $size) . $front;
    } elseif ($armour !== null && isset(MCC_KIT_SHIELDS[$armour[0]])) {
        $front .= kit_thing($armour[0], $armour[1], [32, 32], [136, 288], MCC_KIT_SHIELDS[$armour[0]]);
    }
    if ($main !== null && in_array($main[0], MCC_KIT_STANDS, true)) {
        $behind .= kit_thing($main[0], $main[1], [32, 52], [322, 596], 2.9);
    } elseif ($main !== null) {
        [$x, $y, $way, $size] = $grip($main[0]);
        $skin = MCC_PERSON_SKIN[$p['skin']];
        $front .= kit_thing($main[0], $main[1], [$x, $y], [259, 336], $size, 64 - $way)
            . "<g transform='translate(259 336) rotate(-20)'>" . px_path('M-9-11q8-5 16 0 5 5 3 14-1 9-9 10-9 0-11-8-3-10 1-16z', $skin) . px_line('M-7 0q7 3 15 0M-6 6q7 3 13 0', px_mix($skin, MCC_INK, .45), 1.6) . '</g>';
    }
    $svg = figure_svg($p, 'hip', 'plain', true);
    $svg = (string)preg_replace("/viewBox='[^']*'/", "viewBox='-10 14 420 612'", $svg, 1);
    $svg = (string)preg_replace('~</defs>~', '</defs>' . addcslashes($behind, '\\$'), $svg, 1);
    return str_replace('</svg>', $front . '</svg>', $svg);
}

/** Where they stand: a back room with one lamp, a long mirror that has gone dark, and a board with hooks. Drawn wide; the page shows the middle of it, or the left. */
function kit_room(): string
{
    $boards = $holes = '';
    for ($x = 0; $x < 1200; $x += 75) {
        $boards .= "M{$x} 0V470";
    }
    for ($x = 398; $x < 1180; $x += 28) {
        for ($y = 45; $y < 420; $y += 28) {
            $holes .= "M{$x} {$y}h.1";
        }
    }
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 560' preserveAspectRatio='xMinYMax slice'>" . px_path('M0 0h1200v480H0z', '#1C1917') . px_line($boards, '#141210', 3) . px_path('M0 470h1200v90H0z', '#100E0D') . px_path('M0 470h1200v12H0z', '#2B2420')
        . px_path('M210 0h16L400 500H36z', '#2A241C') . px_path('M212 0h12L330 500H106z', '#352C1F') . "<ellipse cx='218' cy='512' rx='186' ry='30' fill='#2A221A'/>"                    // the lamp's light, in two flat steps
        . px_path('M100 88q0-34 34-34h168q34 0 34 34v392H100z', '#3A2A1C') . px_path('M114 92q0-24 24-24h160q24 0 24 24v388H114z', '#1F2526') . px_path('M150 68h40L120 260v-90zM216 68h16L118 380v-46z', '#273031')
        . px_line('M218 0v18', '#0C0B0A', 4) . px_path('M196 34q2-18 22-18t22 18z', '#6F5320') . "<circle cx='218' cy='35' r='7' fill='#F2CF6B'/>"
        . px_path('M372 26h828v408H372z', '#0F0D0C') . px_path('M376 22h824v404H376z', '#26201B') . px_line($holes, '#15110E', 5) . px_line('M376 24h824', '#3B3128', 3) . '</svg>';
}
