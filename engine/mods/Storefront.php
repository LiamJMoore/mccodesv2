<?php
declare(strict_types=1);

/**
 * LMCodes: how the store looks. The shop window with the packs standing in it, the open cases of the kits, the club's
 * door and the pass: all drawn here, from what is in each thing, so whatever the owner adds has a picture the same day.
 * store.php puts them on the page; staff_store.php uses them for its preview.
 */

/** One crystal, for piling up in things. */
function shop_gem(float $x, float $y, float $size = 1, int $turn = 0): string
{
    return "<g transform='translate({$x} {$y}) rotate({$turn}) scale({$size})'><path d='M-13-9L-6-18H6L13-9 0 12z' fill='#9CC7D8'/><path d='M4-9H13L0 12z' fill='#5C8CA3'/><path d='M-13-9L-6-18l2 9z' fill='#EAF6FA'/><path d='M-4-9L0-18l4 9z' fill='#C9E3EC'/></g>";
}

/** A crystal pack as what it comes in: 0 is the smallest on sale, 4 the biggest. */
function shop_vessel(int $size): string
{
    $g = fn (array $at): string => implode('', array_map(fn (array $a): string => shop_gem(...$a), $at));
    [$w, $h, $art] = match (max(0, min(4, $size))) {
        0 => [100, 92, "<path d='M14 88q-6-34 20-40l32 0q26 6 20 40z' fill='#CFC3A2'/><path d='M14 88q-6-34 20-40l6 40z' fill='#B5A67F'/>" . $g([[38, 46, .9, -12], [60, 44, .9, 14], [50, 32, 1, 0]]) . "<path d='M12 88q0-26 14-32 24 10 48 0 14 8 14 32z' fill='#E4D9BA'/><path d='M34 88q2-16-4-28M66 88q-2-16 5-29' stroke='#B5A67F' stroke-width='2' fill='none'/>"],
        1 => [132, 100, "<path d='M14 58h104v38H14z' fill='#7A2C27'/>" . $g([[34, 50, .9, -10], [56, 46, 1, 6], [78, 48, 1, -6], [99, 51, .9, 12], [67, 34, 1, 0]]) . "<path d='M8 62h116v36H8z' fill='#A33A33'/><path d='M8 90h116v8H8z' fill='#5B3A22'/><circle cx='66' cy='76' r='10' fill='#E9DDBE'/><path d='M66 69l3 5h5l-4 4 1 6-5-3-5 3 1-6-4-4h5z' fill='#7A2C27'/>"],
        2 => [160, 122, "<path d='M14 20h132l-8 42H22z' fill='#8A6A2C'/><path d='M24 27h112l-5 28H29z' fill='#5E4619'/><path d='M80 31l5 9 10 1-7 7 2 10-10-5-10 5 2-10-7-7 10-1z' fill='#C9A24A'/>" . $g([[38, 70, 1, -8], [60, 64, 1.1, 10], [84, 67, 1.1, -5], [106, 64, 1.1, 8], [126, 71, 1, -10]]) . "<path d='M10 72h140v46H10z' fill='#C9A24A'/><path d='M10 72h140v7H10z' fill='#E3C982'/><path d='M22 88h116v20H22z' fill='#8A6A2C'/><path d='M34 98h92' stroke='#E3C982' stroke-width='3' stroke-dasharray='9 5'/>"],
        3 => [190, 160, $g([[56, 62, 1.1, -12], [82, 54, 1.2, 6], [110, 56, 1.2, -6], [136, 63, 1.1, 12], [96, 36, 1.2, 0], [70, 42, 1, -18], [122, 42, 1, 14]]) . "<path d='M22 70h146v70q-73 28-146 0z' fill='#35424C'/><path d='M22 70q73 26 146 0v14q-73 26-146 0z' fill='#4F626F'/><path d='M85 80h20v72H85z' fill='#D98D86'/><path d='M95 92q-24-18-26 0 4 12 26 0 22 12 26 0-2-18-26 0z' fill='#F0B3AC'/><path d='M128 26q44 4 46 30l-6 12q-10-22-46-28z' fill='#4F626F'/>"],
        default => [230, 190, "<path d='M20 20h190v44H20z' fill='#3E454C'/><path d='M32 30h166v34H32z' fill='#20252A'/><path d='M100 20h30v-9h-30z' fill='#8B9198'/>" . $g([[46, 78, 1.2, -10], [72, 70, 1.4, 8], [102, 74, 1.4, -4], [132, 70, 1.4, 6], [160, 75, 1.3, -8], [185, 80, 1.2, 12], [88, 50, 1.3, -14], [118, 46, 1.4, 4], [148, 50, 1.3, 12]])
            . "<path d='M12 82h206v96H12z' fill='#59626B'/><path d='M12 82h206v10H12z' fill='#7B858F'/><path d='M12 168h206v10H12z' fill='#3E454C'/><path d='M22 98h12v12H22zM196 98h12v12h-12zM22 150h12v12H22zM196 150h12v12h-12z' fill='#8B9198'/><circle cx='115' cy='130' r='26' fill='#3E454C'/><circle cx='115' cy='130' r='19' fill='#C9A24A'/><path d='M115 113v34M98 130h34' stroke='#3E454C' stroke-width='5'/>"],
    };
    return "<svg viewBox='0 0 {$w} {$h}' width='{$w}' height='{$h}' aria-hidden='true'>{$art}</svg>";
}

/** The window: every crystal pack on one shelf, a paper tag on each. $link is false when nothing can be paid for. */
function shop_window(array $goods, string $currency, bool $link): string
{
    $out = '';
    $n = count($goods);
    foreach (array_values($goods) as $i => $g) {
        $pence = $g['prices'][$currency];
        $gems = $g['contents']['crystals'] ?? 0;
        $size = $n > 1 ? (int)round($i * 4 / ($n - 1)) : 2;
        $tag = "<b>" . number_format($gems) . "</b><span>crystals</span><strong>" . store_price($pence, $currency) . '</strong>';
        $out .= '<li>' . ($link ? "<a href='store.php?buy={$g['id']}'>" : '<div>') . shop_vessel($size) . "<span class='paper'>{$tag}</span><small><i>" . e($g['name']) . '</i>' . rtrim(rtrim(number_format($gems / $pence * 100, 1), '0'), '.') . ' a ' . MCC_STORE_MONEY[$currency][1] . '</small>' . ($link ? '</a>' : '</div>') . '</li>';
    }
    return "<div class='shopfront'><svg class='awning' viewBox='0 0 1200 78' preserveAspectRatio='none' aria-hidden='true'><path d='M0 0h1200v46H0z' fill='#1F3A33'/>"
        . implode('', array_map(fn (int $i): string => "<path d='M" . $i * 100 . " 0h50v46h-50z' fill='#E4D9BA'/><path d='M" . $i * 50 . " 46h50q-4 28-25 28t-25-28z' fill='" . ($i % 2 ? '#17302A' : '#C9BD9B') . "'/>", range(0, 11)))
        . implode('', array_map(fn (int $i): string => "<path d='M" . $i * 50 . " 46h50q-4 28-25 28t-25-28z' fill='" . ($i % 2 ? '#17302A' : '#C9BD9B') . "'/>", range(12, 23)))
        . "</svg><ol class='shelf'>{$out}</ol></div>";
}

/** $look picks one of four cases. A kit as an open case, with a drawing of each thing in it. */
function shop_case(array $c, int $look = 0): string
{
    $in = [];
    foreach ($c['up'] ?? [] as $k) {
        $in[] = MCC_UPGRADES[$k]['icon'];
    }
    foreach (['pass' => 'ticket', 'tier' => 'star', 'hours' => 'clock', 'refills' => 'bolt', 'colour' => 'eye'] as $k => $icon) {
        $in = isset($c[$k]) ? [...$in, $icon] : $in;
    }
    foreach ($c['pins'] ?? [] as $_) {
        $in[] = 'medal';
    }
    $in = array_slice($in, 0, isset($c['crystals']) ? 7 : 8);
    $n = count($in) + (isset($c['crystals']) ? 1 : 0);
    $cols = $n > 4 ? 4 : max(1, $n);
    $o = '';
    foreach ($in as $i => $icon) {
        $x = 90 + ($i % 4 - ($i < 4 ? $cols - 1 : $n - 5) / 2) * 34;
        $y = $n > 4 ? 66 + intdiv($i, 4) * 32 : 80;
        $o .= "<g transform='translate(" . ($x - 12) . ' ' . ($y - 12) . ")' color='#EFE7D3'>" . ui_icon($icon, 24) . '</g>';
    }
    if (isset($c['crystals'])) {
        $i = count($in);
        $o .= shop_gem(90 + ($i % 4 - ($i < 4 ? $cols - 1 : $n - 5) / 2) * 34, ($n > 4 ? 66 + intdiv($i, 4) * 32 : 80) + 3, .95);
    }
    [$wood, $lid, $line, $dark] = [['#74492A', '#7A2C27', '#5F211D', '#5B3A22'], ['#35424C', '#8A6A2C', '#6E5422', '#26313A'], ['#5E4619', '#1F3A33', '#17302A', '#453311'], ['#4E3A44', '#305873', '#244459', '#372830']][$look % 4];
    return "<svg class='case' viewBox='0 0 180 132' width='180' height='132' aria-hidden='true'><path d='M20 6h140q6 0 6 6v32H14V12q0-6 6-6z' fill='{$dark}'/><path d='M24 14h132v30H24z' fill='{$lid}'/><path d='M24 14l132 30M156 14L24 44' stroke='{$line}' stroke-width='3'/><path d='M6 44h168v76q0 6-6 6H12q-6 0-6-6z' fill='{$wood}'/><path d='M14 50h152v66H14z' fill='#1D1512'/>{$o}<path d='M6 118h168v2q0 6-6 6H12q-6 0-6-6z' fill='{$dark}'/><path d='M34 40h12v10H34zM134 40h12v10h-12z' fill='#C9A24A'/></svg>";
}

/** The pass: a card with a torn-off stub. */
function shop_ticket(string $price): string
{
    return "<svg class='passcard' viewBox='0 0 420 190' role='img' aria-label='A membership pass, {$price}'><path d='M10 10h270a14 14 0 0028 0h102v170H308a14 14 0 00-28 0H10z' fill='#E4D9BA'/><path d='M22 22h246v146H22z' fill='none' stroke='#8A6A2C' stroke-width='2'/><path d='M294 30v130' stroke='#8A6A2C' stroke-width='3' stroke-dasharray='3 9'/>
<text x='38' y='72' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='44' fill='#1B1712'>ADMIT THE</text><text x='38' y='114' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='44' fill='#1B1712'>BEARER</text><text x='38' y='148' font-family='Barlow,sans-serif' font-weight='600' font-size='17' fill='#5B4A2A'>Thirty days, as a Regular</text>
<text x='352' y='92' text-anchor='middle' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='52' fill='#7A2C27'>30</text><text x='352' y='116' text-anchor='middle' font-family='Barlow,sans-serif' font-weight='600' font-size='16' fill='#5B4A2A'>days</text><path d='M214 120l18-22 18 22-18 26z' fill='#C9A24A'/></svg>";
}

/** The club's front door, with the light on behind it. $street shows the wall above it too, with the sign. */
function shop_door(bool $street = false): string
{
    $wall = '';
    for ($y = -600; $street && $y < 0; $y += 40) {
        $wall .= "<path d='M0 {$y}h260M" . implode("M", array_map(fn (int $x): string => ($x + ($y / 40 % 2 ? 26 : 0)) . " {$y}v40", [0, 52, 104, 156, 208])) . "' stroke='#1D1113' stroke-width='3'/>";
    }
    foreach ($street ? ['C', 'L', 'U', 'B'] : [] as $i => $l) {
        $wall .= ($i ? '' : "<path d='M92 -262h76v212H92z' fill='#17130F'/><path d='M98 -256h64v200H98z' fill='none' stroke='#7A2C27' stroke-width='3'/><path d='M168 -230h26M168 -90h26' stroke='#17130F' stroke-width='8'/>")
            . "<text x='130' y='" . (-212 + $i * 48) . "' text-anchor='middle' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='46' fill='#F2CF6B'>{$l}</text>";
    }
    return "<svg class='clubdoor' viewBox='" . ($street ? "0 -490 260 820' preserveAspectRatio='xMidYMax slice" : '0 0 260 330') . "' aria-hidden='true'><path d='M0 -600h260v930H0z' fill='#2A1A1D'/>{$wall}<path d='M0 40h260M0 80h50M0 120h50M0 160h50M0 200h50M0 240h50M0 280h50M210 80h50M210 120h50M210 160h50M210 200h50M210 240h50M210 280h50M26 40v40M26 120v40M26 200v40M26 280v40M234 40v40M234 120v40M234 200v40M234 280v40M10 80v40M10 160v40M10 240v40M250 80v40M250 160v40M250 240v40' stroke='#1D1113' stroke-width='3'/>
<path d='M50 60h160v262H50z' fill='#17130F'/><path d='M62 72h136v250H62z' fill='#F2CF6B'/><path d='M62 72h136v250H62z' fill='#E3B53A' opacity='.55'/><path d='M62 72l74 16v234H62z' fill='#1F3A33'/><path d='M72 92l54 11v78l-54-5zM72 194l54 4v104H72z' fill='#17302A'/><circle cx='127' cy='196' r='5' fill='#C9A24A'/>
<path d='M152 322v-82q0-20 12-23h18q12 3 12 23v82z' fill='#17130F'/><circle cx='173' cy='203' r='12' fill='#17130F'/><path d='M157 197h32l-5-15h-22z' fill='#17130F'/><path d='M172 220l-4 8 5 14 5-14-4-8z' fill='#7A2C27'/>
<path d='M44 50h172v14H44z' fill='#C9A24A'/><path d='M20 322h220v8H20z' fill='#4B4034'/><path d='M88 18h84v26H88z' fill='#17130F'/><path d='M101 24l7 7-7 7-7-7zM130 24l7 7-7 7-7-7zM159 24l7 7-7 7-7-7z' fill='#E3B53A'/></svg>";
}

/** What each tier gives, for the club's table: [words, regular, insider, high table]. true is a mark, text is said as it is. */
function shop_tier_rows(array $members): array
{
    $of = fn (int $t, string $k): int => ($members[$t]['contents'][$k] ?? 0);
    $rows = [['Energy comes back twice as fast', true, true, true], ['A friends list and a black list, with notes', true, true, true], ['A mark beside your name, if you want one', true, true, true]];
    foreach (MCC_UPGRADES as $u) {
        $rows[] = [rtrim($u['what'], '.'), $u['tier'] <= 1, $u['tier'] <= 2, true];
    }
    foreach (['crystals' => 'Crystals with every thirty days', 'refills' => 'Refills with every thirty days', 'hours' => 'Hours of finishing now, with every thirty days'] as $k => $words) {
        if ($of(1, $k) + $of(2, $k) + $of(3, $k) > 0) {
            $rows[] = [$words, ...array_map(fn (int $t): string|false => $of($t, $k) > 0 ? (string)$of($t, $k) : false, [1, 2, 3])];
        }
    }
    return $rows;
}

/** The wording beside the pay button. The owner can replace the last part on staff_store.php; either way a professional should read it first. */
function shop_terms(): string
{
    return store_opt('terms') !== '' ? store_opt('terms') : 'If you buy at home in the UK you normally have 14 days to change your mind. What you buy here is delivered at once, so by asking for that you agree that the right to cancel ends when it arrives. That does not touch your rights if something is faulty or not as described.';
}
