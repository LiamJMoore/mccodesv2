<?php
declare(strict_types=1);

/**
 * LMCodes: how pieces, the people in Grist's line-up, the legends and the wall at home are drawn. The page is arms.php.
 */

/** A piece on nothing but whatever is behind it. */
function arms_draw(array $p, int $size = 64, string $class = ''): string
{
    return "<svg class='thing {$class}' viewBox='4 4 56 56' width='{$size}' height='{$size}' aria-hidden='true' focusable='false'>" . item_art_draw($p['shape'], $p['item'] % count(MCC_ITEM_TINTS)) . '</svg>';
}

/** A maker's mark, struck in brass. */
function arms_mark(string $maker, int $size = 28): string
{
    return "<svg class='mark' viewBox='0 0 24 24' width='{$size}' height='{$size}' aria-hidden='true' focusable='false'><path d='" . (MCC_ARMS_MAKERS[$maker] ?? MCC_ARMS_MAKERS['none'])[3] . "' " . ($maker === 'none' ? "fill='none' stroke='currentColor' stroke-width='1.5'" : "fill='currentColor'") . '/></svg>';
}

/** Changes in words: "+2 reach, +1 weight, -1 quiet". */
function arms_changes(array $traits): string
{
    return implode(', ', array_map(fn (string $t, int $n): string => ($n > 0 ? '+' : '&minus;') . abs($n) . ' ' . lcfirst(MCC_ARMS_TRAITS[$t][0]), array_keys($traits), $traits));
}

/** Condition in a word, with its tone. */
function arms_cond(int $cond): array
{
    return match (true) { $cond >= 90 => ['perfect', 'good'], $cond >= MCC_ARMS_TIRED => ['sound', 'good'], $cond >= 25 => ['tired', 'warn'], $cond > 0 => ['failing', 'bad'], default => ['a wreck', 'bad'] };
}

/** A condition bar that says its number too. */
function arms_cond_bar(array $p): string
{
    [$word, $tone] = arms_cond($p['cond']);
    return "<span class='cond'><span>Condition <b>{$p['cond']}</b>, {$word}</span><span class='bar' style='--v:{$p['cond']}%;--c:var(--{$tone})'><i></i></span></span>";
}

/** The five traits as scales with the plain thing in the middle. */
function arms_scales(array $p): string
{
    $out = '';
    foreach (MCC_ARMS_TRAITS as $t => [$name, , $weapon, $armour, $less, $more]) {
        $n = $p['traits'][$t];
        $ticks = '';
        for ($i = -5; $i <= 5; $i++) {
            $ticks .= "<i class='" . ($i === 0 ? 'mid' : (($n > 0 && $i > 0 && $i <= $n) || ($n < 0 && $i < 0 && $i >= $n) ? 'on' : '')) . "'></i>";
        }
        $out .= "<div><dt>{$name}</dt><dd><span class='ticks' aria-hidden='true'>{$ticks}</span><b>" . ($n > 0 ? '+' : ($n < 0 ? '&minus;' : '')) . abs($n) . '</b> <em>' . ($n === 0 ? 'ordinary' : (abs($n) >= 4 ? 'very ' : '') . ($n > 0 ? $more : $less)) . '</em></dd><dd class="why">' . ($p['side'] === 'weapon' ? $weapon : $armour) . '</dd></div>';
    }
    return "<p class='quiet scale-says'>How it is made, and what more of each does</p><dl class='scales'>{$out}</dl>";
}

/** What it is worth in each place, beside the same thing off the stack. */
function arms_places(array $p, array $at): string
{
    $now = ['After dark' => $at['night'], 'In the rain' => $at['rain'], 'A dry street' => !$at['night'] && !$at['rain']];
    $out = '';
    foreach (arms_fares($p) as $words => $n) {
        $by = $n - 100;
        $out .= "<tr class='" . ($by > 1 ? 'up' : ($by < -1 ? 'down' : '')) . "'><th scope='row'>{$words}" . (!empty($now[$words]) ? " <span class='tag gold'>out there now</span>" : '') . '</th><td>' . ($by === 0 ? 'the same' : abs($by) . '% ' . ($by > 0 ? 'better' : 'worse')) . '</td></tr>';
    }
    return "<table class='fares'><caption>Beside the same thing with no papers</caption><tbody>{$out}</tbody></table>";
}

/** What Grist says about a piece, or about nothing. The same all day for the same thing. */
function arms_opinion(?array $p, int $userid): string
{
    $say = MCC_ARMS_SAYS;
    $kind = 'none';
    if ($p !== null) {
        $t = $p['traits'];
        $is = ['legend' => $p['legend'] !== null, 'wreck' => $p['cond'] < 25, 'tired' => $p['cond'] < MCC_ARMS_TIRED, 'old' => $p['wins'] >= MCC_ARMS_OLD, 'master' => $p['quality'] >= 86, 'rough' => $p['quality'] < MCC_ARMS_ROUGH,
            'loud' => $t['quiet'] <= -4, 'quiet' => $t['quiet'] >= 4, 'heavy' => $t['weight'] >= 4, 'light' => $t['weight'] <= -4, 'moody' => $t['trust'] <= -3, 'bare' => $p['parts'] === [], 'plain' => true];
        $kind = (string)array_search(true, $is, true);
    }
    return $say[$kind][(($p['id'] ?? $userid) + arms_day()) % count($say[$kind])];
}

/** The day's number, for lines that should hold still until tomorrow. */
function arms_day(): int
{
    return intdiv((int)strtotime(date('Y-m-d') . ' 12:00 UTC'), 86400);
}

/** The shop: a counter, a lamp, forty hooks, and Perpetua Grist with her glass in her eye. */
function arms_shop_art(int $seed): string
{
    $r = art_random($seed + 77);
    $wall = '';
    $hung = ['pistol', 'spanner', 'razor', 'revolver', 'hammer', 'sabre', 'bat', 'derringer', 'cleaver', 'chain', 'shotgun', 'knife', 'crowbar', 'cosh'];
    for ($i = 0; $i < 14; $i++) {
        $x = 24 + ($i % 7) * 62 + $r(-5, 5);
        $y = 16 + intdiv($i, 7) * 62 + $r(-4, 4);
        $wall .= "<circle cx='" . ($x + 26) . "' cy='" . ($y + 2) . "' r='2' fill='#8C6B3A'/>" . ($r(0, 9) < 1 ? "<path d='M" . ($x + 20) . ' ' . ($y + 12) . "q6-6 12 0v22q-6 6-12 0z' fill='#2A221B'/>" : "<g transform='translate({$x} {$y}) scale(.84) rotate(" . $r(-8, 8) . " 32 32)' opacity='.8'>" . item_art_draw($hung[$i], $i % 4) . '</g>');
    }
    return "<svg class='shop-art' viewBox='0 0 900 250' preserveAspectRatio='xMaxYMax slice' aria-hidden='true' focusable='false'><path fill='#1B1713' d='M0 0h900v250H0z'/>"
        . "<path stroke='#241E18' stroke-width='2' d='M0 34h900M0 68h900M0 102h900M0 136h900M0 170h900'/>{$wall}"
        // the lamp and what it lights
        . "<path fill='#2C2419' d='M636 40l-96 180h260l-96-180z'/><path fill='#3A2F1F' d='M648 40l-60 180h164l-60-180z'/><path stroke='#0C0B0A' stroke-width='4' d='M670 0v26'/><path fill='#6E2A24' d='M632 44q4-24 38-24t38 24z'/><path fill='#F2CF6B' d='M654 44h32q-4 9-16 9t-16-9z'/>"
        // Grist
        . "<path fill='#3E4A45' d='M590 250q0-78 48-92h64q48 14 48 92z'/><path fill='#9A8B6E' d='M632 162h12l10 34h32l10-34h12l6 88h-88z'/><path fill='#7E7159' d='M640 214h60v22h-60z'/><path stroke='#5F5542' stroke-width='2' d='M660 214v22M680 214v22'/>"
        . "<path fill='#B98B6C' d='M656 136h28v28q-14 12-28 0z'/><path fill='#CC9F7E' d='M640 104q0-34 30-34t30 34q0 42-30 46-30-4-30-46z'/><path fill='#BDB7AA' d='M636 112q-6-52 34-54 40 2 34 54-4-24-16-30-18 8-38 0-10 8-14 30z'/><circle cx='670' cy='52' r='14' fill='#BDB7AA'/><path stroke='#8E897E' stroke-width='2' fill='none' d='M660 48q10 8 20 0M646 82q24-14 48 0'/><path stroke='#6B4A35' stroke-width='3' stroke-linecap='round' d='M690 40l-34 22'/>"
        . "<path stroke='#7B5740' stroke-width='2' fill='none' d='M650 97q6-4 12 0M669 106q-5 12 2 13M660 132q10-5 22 0M649 118l-3 6M694 116l3 6'/><circle cx='656' cy='105' r='2.600' fill='#241913'/><circle cx='684' cy='104' r='10' fill='#1A1613'/><circle cx='684' cy='104' r='6.500' fill='#A9C2C4'/><circle cx='686' cy='102' r='2' fill='#fff'/><path stroke='#1A1613' stroke-width='2' d='M694 101l10-6'/>"
        // the counter, and what is on it
        . "<path fill='#4A3524' d='M0 214h900v36H0z'/><path fill='#5E4630' d='M0 208h900v9H0z'/><path fill='#6B8A6A' d='M604 201h136v8H604z'/><path fill='#CC9F7E' d='M612 196q14-12 30-4l14 10q-2 8-14 6l-28-2zM726 196q-14-12-28-4l-12 9q2 8 12 7l26-2z'/><path fill='#C7CBD0' d='M660 197h34l4 5-4 4h-34z'/><path fill='#8A5A34' d='M644 197h18v10h-18z'/>"
        . "<path fill='#2D3B46' d='M796 184h28v25h-28z'/><path fill='#D8D2C2' d='M799 176h22v10h-22z'/><path fill='#B98A22' d='M842 200h36v8h-36zM850 192h20v8h-20z'/><path fill='#D9CFB8' d='M520 200l48-4 4 11h-54z'/><path stroke='#8C8371' stroke-width='1.500' d='M526 203l38-3'/></svg>";
}

/** Her shop, with what she has to say. */
function arms_shop(string $says, int $regard, string $under = ''): string
{
    $off = arms_discount($regard);
    $word = match (true) { $regard >= 30 => 'She has your mug on the shelf', $regard >= 14 => 'She knows your step on the stairs', $regard >= 6 => 'She remembers your name', $regard > 0 => 'She has seen you before', default => 'She does not know you' };
    return "<section class='shop'>" . arms_shop_art(3) . "<blockquote><p>&ldquo;" . e($says) . "&rdquo;</p><footer>Perpetua Grist. {$word}" . ($off > 0 ? ", and takes {$off}% off" : '') . ".</footer></blockquote>{$under}</section>";
}

/**
 * One of the people, standing in the line-up. Everybody has the same feet; the hat, the coat and what they hold are theirs.
 * Somebody you have not been yet is only a shape.
 */
function arms_figure(string $who, bool $known): string
{
    $c = ['porter' => ['#2B3A55', '#1F2A3F', '#C9A56A'], 'second' => ['#D9D2C0', '#A79F8B', '#8C4A42'], 'butcher' => ['#C9C4B8', '#6E2A24', '#3B4B57'], 'door' => ['#7C2B2B', '#571D1D', '#C9A56A'], 'rain' => ['#8A7B4C', '#6A5E38', '#2D3B46'],
        'regular' => ['#5B5146', '#443C34', '#7C6A4E'], 'caller' => ['#23232A', '#17171C', '#E9E4D6'], 'pair' => ['#4C5B45', '#39452F', '#B59A5A']][$who];
    [$coat, $dark, $trim] = $known ? $c : ['#24221F', '#24221F', '#24221F'];
    $skin = $known ? '#C79A78' : '#24221F';
    $steel = $known ? '#C7CBD0' : '#24221F';
    $legs = "<path fill='{$dark}' d='M36 128h12v54H34zM52 128h12l2 54H52z'/><path fill='#0F0E0D' d='M30 180h18v8H28q0-6 2-8zM52 180h18q2 2 2 8H52z'/>";
    $head = "<path fill='{$skin}' d='M44 44h12v12H44z'/><path fill='{$skin}' d='M38 30q0-14 12-14t12 14q0 18-12 20-12-2-12-20z'/>";
    $body = match ($who) {
        'porter' => "<path fill='{$coat}' d='M30 60q8-8 20-8t20 8l6 74H24z'/><path fill='{$trim}' d='M44 64h3v3h-3zM53 64h3v3h-3zM44 78h3v3h-3zM53 78h3v3h-3zM44 92h3v3h-3zM53 92h3v3h-3zM28 58h12v3H28zM60 58h12v3H60z'/><path fill='{$dark}' d='M34 24h32v-9q-16-6-32 0z'/><path fill='{$trim}' d='M34 22h32v3H34z'/><path fill='{$steel}' d='M70 112h10v3H70zM74 115h3v14h-3z'/>",
        'second' => "<path fill='{$coat}' d='M32 60q8-8 18-8t18 8l2 50H30z'/><path fill='{$trim}' d='M30 98h40v8H30z'/><path fill='{$dark}' d='M48 54h4v42h-4z'/><path stroke='{$steel}' stroke-width='2.500' d='M78 104L94 42'/><path stroke='{$trim}' stroke-width='4' d='M72 100l12 4'/><path fill='{$dark}' d='M37 28q0-15 13-15t13 13q-8-6-14-5t-12 7z'/>",
        'butcher' => "<path fill='{$trim}' d='M30 60q8-8 20-8t20 8l4 60H26z'/><path fill='{$coat}' d='M38 66h24l6 72H32z'/><path fill='{$dark}' d='M46 104q8-4 10 6t-8 12-8-10zM56 88q5 0 4 6t-7 2z'/><path fill='{$dark}' d='M34 24h32q-2-12-16-12t-16 12zM60 22h12v3H60z'/><path fill='{$steel}' d='M72 88h16v22H76z'/><path fill='#5F432B' d='M74 108h5v16h-5z'/>",
        'door' => "<path fill='{$coat}' d='M22 62q12-10 28-10t28 10l8 84H14z'/><path fill='{$dark}' d='M48 56h4v90h-4z'/><path fill='{$trim}' d='M18 58h16v5H18zM66 58h16v5H66zM40 70h4v4h-4zM56 70h4v4h-4zM40 88h4v4h-4zM56 88h4v4h-4zM40 106h4v4h-4zM56 106h4v4h-4z'/><path fill='{$dark}' d='M36 24h28V2q-14-5-28 0zM30 22h40v4H30z'/><path fill='{$trim}' d='M36 17h28v3H36z'/>",
        'rain' => "<path fill='{$coat}' d='M28 60q8-8 22-8t22 8l10 92H18z'/><path fill='{$dark}' d='M32 92h36v6H32zM48 54h4v98h-4z'/><path fill='{$dark}' d='M36 24h28q-2-15-14-15T36 24zM26 23h48q2 6-2 6H28q-4 0-2-6z'/><path stroke='{$trim}' stroke-width='1.500' d='M16 40l-4 14M88 30l-4 14M92 70l-4 14M10 90l-4 14M84 120l-4 14'/>",
        'regular' => "<path fill='{$coat}' d='M28 62q10-10 22-10t22 10l2 62H26z'/><path fill='{$trim}' d='M42 56h16l-8 26z'/><path fill='{$dark}' d='M35 24q2-13 17-12t16 11q4 1 4 4H33z'/><path fill='{$dark}' d='M42 42q8-5 16 0l-1 4q-7-3-14 0z'/><path fill='{$trim}' d='M72 92h13v16H72z'/><path fill='{$steel}' d='M72 89h13v4H72z'/>",
        'caller' => "<path fill='{$coat}' d='M30 60q8-8 20-8t20 8l4 70-14 4-10-30-10 30-14-4z'/><path fill='{$trim}' d='M43 54h14l-7 34z'/><path fill='{$dark}' d='M44 56l6 3 6-3v7l-6-3-6 3zM37 22h26V0H37zM29 21h42v4H29z'/><path stroke='{$dark}' stroke-width='4' stroke-linecap='round' d='M78 96v86'/><circle cx='78' cy='94' r='4' fill='{$trim}'/><path fill='{$trim}' d='M34 108h-8v6h8z'/>",
        default => "<path fill='{$coat}' d='M30 60q8-8 20-8t20 8l3 72H27z'/><path stroke='{$dark}' stroke-width='1.500' d='M36 58v74M43 54v78M57 54v78M64 58v74M29 76h42M28 92h44M28 108h44M27 124h46'/><path fill='{$trim}' d='M46 54h8l-2 24h-4z'/><path fill='{$coat}' d='M36 23q0-12 14-12t14 12z'/><path fill='{$dark}' d='M33 22h34v4H33z'/><path fill='{$trim}' d='M36 20h28v2H36z'/>",
    };
    $arms = $who === 'butcher' || $who === 'second' || $who === 'regular' ? "<path fill='{$skin}' d='M70 92h8v9h-8z'/>" : '';
    return "<svg class='figure' viewBox='0 -4 100 194' aria-hidden='true' focusable='false'>{$legs}{$head}{$body}{$arms}" . ($known ? "<path fill='#241913' d='M44 30h3v2h-3zM53 30h3v2h-3zM46 40h8v1.500h-8z'/>" : '') . '</svg>';
}

/** Five moves, turned up. $marks are the results for whoever laid them. */
function legend_cards(string $hand, array $marks = []): string
{
    $out = '';
    foreach (str_split($hand) as $i => $m) {
        $icon = ['s' => 'fist', 'h' => 'hammer', 'a' => 'crosshair', 'g' => 'shield'][$m] ?? 'help';
        $won = $marks[$i] ?? 0;
        $out .= "<li class='" . ($won > 0 ? 'won' : ($won < 0 ? 'lost' : '')) . "'>" . ui_icon($icon, 20) . '<span>' . (MCC_ARMS_HAND[$m][0] ?? '?') . '</span>' . ($marks ? "<span class='sr'>" . ($won > 0 ? 'wins' : ($won < 0 ? 'loses' : 'draws')) . '</span>' : '') . '</li>';
    }
    return "<ol class='cards'>{$out}</ol>";
}

/** The controls for laying down five moves: a column for each, a move for each row. */
function legend_hand_form(string $id): string
{
    $out = '';
    for ($n = 1; $n <= 5; $n++) {
        $out .= "<fieldset><legend>{$n}</legend>";
        foreach (MCC_ARMS_HAND as $m => [$name]) {
            $out .= "<label><input type='radio' name='h{$n}' value='{$m}' required /><span>" . ui_icon(['s' => 'fist', 'h' => 'hammer', 'a' => 'crosshair', 'g' => 'shield'][$m], 20) . "<b>{$name}</b></span></label>";
        }
        $out .= '</fieldset>';
    }
    return "<div class='lay' id='{$id}'>{$out}</div>";
}

/** A wall in somebody's house: paper, a rail, and what hangs on it. $slot draws what is under each hook. */
function arms_wall(array $hung, callable $under, int $seed): string
{
    $paper = ['#3B2F35', '#2C3A38', '#3A3426', '#2E3344'][$seed % 4];
    $by = array_column($hung, null, 'spot');
    $out = '';
    for ($i = 1; $i <= MCC_ARMS_WALL; $i++) {
        $p = $by[$i] ?? null;
        $out .= "<li class='" . ($p ? 'full' : 'free') . "'><span class='hook' aria-hidden='true'></span>" . ($p ? arms_draw($p, 120) . "<span class='plate'><b>" . arms_title($p) . '</b><small>' . ($p['wins'] === 1 ? '1 win' : number_format($p['wins']) . ' wins') . '</small></span>' : '') . $under($p, $i) . '</li>';
    }
    return "<ul class='wall' style='--paper:{$paper}'>{$out}</ul>";
}
