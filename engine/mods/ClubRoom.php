<?php
declare(strict_types=1);

/**
 * LMCodes: the club, seen from inside. What a membership does, as a row of icons that each open a drawn scene with the
 * figures in it, and the keepsake a member may collect in each calendar month.
 *
 * No figure here is typed in. Every one is read from the constant (or the goods on sale) that the game itself applies, and
 * tests/v4/shop.py plays the game with and without a membership to see that the page told the truth. To add a benefit: an
 * entry in club_benefits(), and a picture in club_scene().
 *
 * A keepsake does nothing at all and cannot be sold. It is the same for every tier and for a membership that came with a
 * pass. Nothing about it is left to chance: which one it is depends on the month and on nothing else.
 */
const MCC_CLUB_GIFTS = [
    1 => ['A key to room nine', 'The hotel burned down. Nobody asked for the key back.'],
    2 => ['A pressed carnation', 'From a buttonhole, by the look of it. Somebody waited.'],
    3 => ['A paper umbrella', 'Off the rim of a glass. No use at all in the rain.'],
    4 => ['A ticket, not used', 'One way, first class. They stayed after all.'],
    5 => ['A tin sparrow', 'Wind it up and it walks in a small circle.'],
    6 => ['A book of matches', 'One is gone. There is half a number inside the flap.'],
    7 => ['A postcard of the pier', 'It says the weather is lovely. It does not say who from.'],
    8 => ['A mouth organ', 'Key of G. The low notes have sand in them.'],
    9 => ['A white knight', 'The rest of the set is in an evidence room.'],
    10 => ['An inkwell and a quill', 'Dry for years. It has signed worse things than letters.'],
    11 => ['A pocket compass', 'It points north, mostly. In fog you take what you can get.'],
    12 => ['A music box', 'Eight bars of a waltz, then a click, then eight bars.'],
];

// ---- what a membership does

/**
 * The benefits in the order they stand on the page: key => ['icon', 'label', 'title', 'what', 'tier' => the first that has it,
 * 'figs' => [[whose, figure], ...], 'note', 'href', 'keep' => gold to have it for good, or 0].
 * $members is tier => the membership on sale: what comes in the envelope is the owner's to set.
 */
function club_benefits(array $members): array
{
    $cash = fn (int $n): string => '$' . number_format($n);
    $more = fn (string $k, int $n): int => intdiv($n * (100 + MCC_UPGRADES[$k]['n']), 100);
    $plus = fn (string $k, int $n): int => $n + MCC_UPGRADES[$k]['n'];
    $two = fn (string|int $a, string|int $b): array => [['Without', (string)$a], ['With', (string)$b]];
    $minutes = fn (float $turns): int => (int)ceil($turns) * 5;
    $safe = max(MCC_HIDE_SAFE_HOLDS);
    $crew = max(MCC_OUTFIT_PLACES);
    $bays = max(array_keys(MCC_MOTORS_BAY_PRICE));
    $all = [
        'energy' => ['icon' => 'bolt', 'label' => 'Energy', 'title' => 'Energy comes back sooner', 'tier' => 1,
            'what' => 'From empty to full in about half the time. Nothing else on the bar changes: it is the same size, and a session costs the same.',
            'figs' => $two('About ' . $minutes(MCC_ENERGY_TURNS) . ' min', 'About ' . $minutes(MCC_ENERGY_TURNS_MEMBER) . ' min'),
            'note' => 'Saved energy, what is kept for you while the bar is full, fills at one speed for everybody.', 'href' => ['gym.php', 'The gym']],
        'lists' => ['icon' => 'heart', 'label' => 'Lists', 'title' => 'A longer album, and a black list', 'tier' => 1,
            'what' => 'Friends are free for everybody. Members have room for ' . MCC_LIST_MAX . ' of them, a note on the back of every picture, a choice of mounts, and a black list with notes of its own. Nobody else reads the notes.',
            'figs' => $two(MCC_FRIENDS_MOST . ' friends', '2 lists of ' . MCC_LIST_MAX), 'note' => 'Mail contacts are open to everybody, and anybody can stop somebody writing to them.', 'href' => ['friendslist.php', 'Your friends']],
        'mark' => ['icon' => 'star', 'label' => 'Mark', 'title' => 'A mark beside your name', 'tier' => 1,
            'what' => 'One, two or three small diamonds, beside your name in most places. It says you back the game, and does nothing else.',
            'figs' => array_map(fn (array $T, int $t): array => [$T['name'], (string)$t], MCC_TIERS, array_keys(MCC_TIERS)),
            'note' => 'Hide it on your purchases page whenever you like. Your profile and forum posts still show that you are a member.', 'href' => ['purchases.php', 'Your purchases']],
        'stall' => ['title' => 'A longer stall', 'label' => 'Stall', 'figs' => $two(MCC_STALL_LINES . ' kinds', $plus('stall', MCC_STALL_LINES) . ' kinds'),
            'what' => MCC_UPGRADES['stall']['n'] . ' more kinds of item on your market stall at once. You still pay for the pitch like anybody.', 'note' => ''],
        'swap' => ['title' => 'A second swap', 'label' => 'Missions', 'figs' => $two(MCC_MISSION_SWAPS . ' a day', $plus('swap', MCC_MISSION_SWAPS) . ' a day'),
            'what' => 'Do not fancy a mission? Hand it back for another of the same size and pay.', 'note' => 'The pay is the same for everybody.'],
        'gift' => ['icon' => 'gift', 'label' => 'Keepsake', 'title' => 'A keepsake each month', 'tier' => 1,
            'what' => count(MCC_CLUB_GIFTS) . ' of them, one for each month of the year, the same for every tier. They do nothing but stand on a shelf.',
            'figs' => $two('None', '1 a month'), 'note' => 'Come and collect it by hand. The same ' . count(MCC_CLUB_GIFTS) . ' come round again each year.', 'href' => ['#shelf', 'The shelf']],
        'place' => ['title' => 'One more on the payroll', 'label' => 'Payroll', 'figs' => $two("{$crew} at most", $plus('place', $crew) . ' at most'),
            'what' => 'Room for another person in your Outfit, at any level from ' . min(array_keys(MCC_OUTFIT_PLACES)) . ' up. You pay their wages.', 'note' => ''],
        'till' => ['title' => 'A bigger storeroom', 'label' => 'Stores', 'figs' => $two(MCC_FIRM_STORE_DAYS . ' days', $more('till', MCC_FIRM_STORE_DAYS) . ' days'),
            'what' => 'How long the goods your companies use will last from a full store. Buy in while they are cheap.', 'note' => 'Some trades can build a bigger store. That adds to either.'],
        'collect' => ['title' => 'A collector', 'label' => 'Takings', 'figs' => $two('By hand', 'At midnight'),
            'what' => 'Somebody goes round your companies and banks what they can spare. A day of wages and ' . MCC_COLLECT_LEAVES . ' days of trade stay in each till.', 'note' => 'It is money you had made already. A company that owes anything is left alone.'],
        'envelope' => ['icon' => 'gold', 'label' => 'Envelope', 'title' => 'Something in the envelope', 'tier' => 0, 'what' => '', 'figs' => [], 'note' => '', 'href' => ['crystalshop.php', 'What gold buys']],
        'safe' => ['title' => 'A thicker safe', 'label' => 'Safe', 'figs' => $two($cash($safe), $cash($more('safe', $safe))),
            'what' => 'The safe at home holds half as much again. Those are the figures for the best one; the smallest goes from ' . $cash(min(MCC_HIDE_SAFE_HOLDS)) . ' to ' . $cash($more('safe', min(MCC_HIDE_SAFE_HOLDS))) . '.', 'note' => 'You need a safe in the wall first.'],
        'bay' => ['title' => 'Another bay', 'label' => 'Garage', 'figs' => $two("{$bays} at most", $plus('bay', $bays) . ' at most'),
            'what' => 'Room for one more car in the Lock-up, however many bays you have.', 'note' => ''],
    ];
    foreach (array_intersect_key(MCC_UPGRADES, $all) as $k => $u) {
        $all[$k] += ['icon' => $u['icon'], 'tier' => $u['tier'], 'keep' => $u['price'], 'href' => [$u['href'], 'Where it is']];
    }
    // the envelope: whatever the owner has put in with the days
    $in = fn (int $t, string $k): int => (int)($members[$t]['contents'][$k] ?? 0);
    $least = 0;
    $hours = [];
    foreach (MCC_TIERS as $t => $T) {
        $all['envelope']['figs'][] = [$T['name'], number_format($in($t, 'crystals')) . ' gold'];
        $least = $least === 0 && $in($t, 'crystals') + $in($t, 'refills') + $in($t, 'hours') > 0 ? $t : $least;
        foreach (['refills' => 'refills', 'hours' => 'hours of finishing now'] as $k => $words) {
            $hours = $in($t, $k) > 0 ? [...$hours, "{$T['name']} has " . $in($t, $k) . " {$words} in it too."] : $hours;
        }
    }
    $lim = patron_limits();
    $all['envelope']['tier'] = $least;
    $all['envelope']['what'] = 'Gold with every thirty days, in your hand the moment they start. ' . implode(' ', $hours);
    $all['envelope']['note'] = "Finishing now takes hours off a journey or a course, {$lim['hours']} a day at the most for anybody. Never off hospital or jail.";
    if ($least === 0) {
        unset($all['envelope']);
    }
    return array_map(fn (array $b): array => $b + ['keep' => 0], $all);
}

/** The panel: a row of icons, and the scene of the one that is chosen. Radio buttons do the choosing, so it needs no script and the arrow keys work. */
function club_panel(array $members, ?int $now = null): string
{
    $out = '';
    $heads = [1 => 'Every member', 2 => 'From Insider', 3 => 'High Table'];
    $all = club_benefits($members);
    uasort($all, fn (array $a, array $b): int => $a['tier'] <=> $b['tier']);
    $n = array_count_values(array_column($all, 'tier'));
    // twelve across on a wide page. On a phone six: the first tier on one row, the other two sharing the next
    $at = 1;
    foreach ($heads as $t => $words) {
        $w = $n[$t] ?? 0;
        $out .= $w > 0 ? "<p class='tier t{$t}' style='--w:{$w}' aria-hidden='true'>" . club_pips($t) . "<span>{$words}</span></p>" : '';
    }
    foreach ($all as $k => $b) {
        $figs = implode('', array_map(fn (array $f): string => "<div><dt>{$f[0]}</dt><dd>" . ($k === 'mark' ? club_pips((int)$f[1]) . "<span class='sr'>{$f[1]}</span>" : $f[1]) . '</dd></div>', $b['figs']));
        $who = $b['tier'] === 1 ? 'Every member has it.' : ($b['tier'] === count(MCC_TIERS) ? 'For the ' . MCC_TIERS[$b['tier']]['name'] . '.' : 'From ' . MCC_TIERS[$b['tier']]['name'] . ' up.');
        $out .= "<input class='sr' type='radio' name='b' id='b-{$k}' value='{$k}' autocomplete='off'" . ($k === 'energy' ? ' checked' : '') . " /><label for='b-{$k}' class='t{$b['tier']}'>" . ui_icon($b['icon'], 26) . "<span>{$b['label']}</span></label>
<article data-b='{$k}' data-tier='{$b['tier']}'><svg class='scn' viewBox='0 0 480 260' aria-hidden='true'>" . club_scene($k, $b, $now) . "</svg><div><h5>{$b['title']}</h5><p>{$b['what']}</p><dl class='n" . count($b['figs']) . "'>{$figs}</dl><p class='who'>" . club_pips($b['tier']) . "<span>{$who}" . ($b['keep'] > 0 ? " Or anybody can <a href='crystalshop.php#keep'>keep it for good for {$b['keep']} gold</a>." : '') . '</span></p>'
            . ($b['note'] !== '' ? "<p class='aside'>{$b['note']}</p>" : '') . "<a class='go' href='{$b['href'][0]}'>{$b['href'][1]}</a></div></article>";
    }
    return "<div class='room' role='radiogroup' aria-label='What a membership does'>{$out}</div>";
}

/** So many brass diamonds: the mark of a tier. */
function club_pips(int $n): string
{
    return "<svg class='pips' viewBox='0 0 " . $n * 12 . " 16' width='" . $n * 12 . "' height='16' aria-hidden='true'><path d='" . implode('', array_map(fn (int $i): string => 'M' . ($i * 12 + 6) . ' 2l5 6-5 6-5-6z', range(0, $n - 1))) . "' fill='#E3B53A'/></svg>";
}

// ---- the scenes

/** One benefit, drawn, 480 by 260, with walls and floor that run on above and below for a taller frame. What is counted in it is counted from the same constants as the figures beside it. */
function club_scene(string $key, array $b, ?int $now = null): string
{
    $t = fn (int $x, int $y, int $size, string $s, string $fill = '#E4D9BA', string $anchor = 'middle'): string => "<text x='{$x}' y='{$y}' font-size='{$size}' fill='{$fill}' text-anchor='{$anchor}'>{$s}</text>";
    $room = fn (string $wall, string $floor, int $y = 214): string => "<path d='M0-90h480v440H0z' fill='{$wall}'/><path d='M0 {$y}h480v" . (350 - $y) . "H0z' fill='{$floor}'/>";
    // so many crates of one size, the last $new of them in gold: one path for each colour, as there can be dozens
    $crates = function (int $n, int $new, int $w, int $h, callable $at): string {
        $o = '';
        foreach ([['#6B4A2E', '#4A3420', 0, $n - $new], ['#E3B53A', '#A87A1E', $n - $new, $n]] as [$wood, $slat, $from, $to]) {
            $box = $line = '';
            for ($i = $from; $i < $to; $i++) {
                [$x, $y] = $at($i);
                $box .= "M{$x} {$y}h{$w}v{$h}h-{$w}z";
                $line .= "M{$x} " . ($y + intdiv($h, 3)) . "h{$w}m0 " . intdiv($h, 3) . "h-{$w}";
            }
            $o .= "<path d='{$box}' fill='{$wood}'/><path d='{$line}' stroke='{$slat}' stroke-width='2'/>";
        }
        return $o;
    };
    $man = fn (int $x, int $y, string $c, float $s = 1): string => "<g transform='translate({$x} {$y}) scale({$s})' fill='{$c}'><path d='M-26 88V34q0-20 16-24h20q16 4 16 24v54z'/><circle cy='-4' r='13'/><path d='M-20-10h40l-7-4-3-15q-10-5-20 0l-3 15z'/></g>";
    switch ($key) {
        case 'energy':
            // two bags on chains. In the time a member's fills, the other gets this far
            $far = (int)floor(min(1, MCC_ENERGY_TURNS_MEMBER / MCC_ENERGY_TURNS) * 100);
            $bag = fn (int $x, int $pc, string $id): string => "<path d='M{$x}-90V34M" . ($x - 26) . " 52l26-20 26 20' stroke='#8B9198' stroke-width='4' fill='none'/><clipPath id='bag{$id}'><path d='M" . ($x - 38) . " 52h76v128q0 16-38 16t-38-16z'/></clipPath><g clip-path='url(#bag{$id})'><path d='M" . ($x - 38) . " 52h76v144h-76z' fill='#2B3A35'/><path class='fill' d='M" . ($x - 38) . ' ' . (196 - $pc * 1.44) . "h76v144h-76z' fill='#4CC38A'/><path d='M" . ($x + 20) . " 52h18v144h-18z' opacity='.18'/></g><path d='M" . ($x - 38) . " 66h76M" . ($x - 38) . " 164h76' stroke='#17130F' stroke-width='5'/>";
            return $room('#1C2422', '#3A2A1C') . "<path d='M0 150h480v64H0z' fill='#17201D'/><path d='M0 150h480' stroke='#2F3D38' stroke-width='4'/>"
                . $bag(100, $far, 'a') . $bag(380, 100, 'b')
                . "<circle cx='240' cy='92' r='50' fill='#E4D9BA'/><circle cx='240' cy='92' r='50' fill='none' stroke='#C9A24A' stroke-width='7'/><path d='M240 92V52" . club_arc(240, 92, 40, (int)ceil(MCC_ENERGY_TURNS_MEMBER) * 5 * 6) . "z' fill='#D98A3A'/><path d='M240 52v7M280 92h-7M240 132v-7M200 92h7' stroke='#1B1712' stroke-width='4'/><path d='M240 92V58' stroke='#1B1712' stroke-width='5' stroke-linecap='round'/><circle cx='240' cy='92' r='5' fill='#1B1712'/>"
                . $t(240, 176, 24, 'After ' . (int)ceil(MCC_ENERGY_TURNS_MEMBER) * 5 . ' min') . $t(100, 246, 24, "Without: {$far}%", '#EADFC2') . $t(380, 246, 24, 'With: full', '#F2CF6B');
        case 'lists':
            $face = fn (int $x, int $y, string $c, string $hair): string => "<path d='M{$x} {$y}h44v50h-44z' fill='#EFE7D3'/><path d='M" . ($x + 4) . ' ' . ($y + 4) . "h36v36h-36z' fill='{$c}'/><path d='M" . ($x + 10) . ' ' . ($y + 40) . "q0-12 12-12t12 12z' fill='#1B1712'/><circle cx='" . ($x + 22) . "' cy='" . ($y + 20) . "' r='8' fill='#C9A98A'/><path d='M" . ($x + 13) . ' ' . ($y + 17) . "{$hair}z' fill='#1B1712'/>";
            $lines = fn (int $x, int $y): string => "<path d='M{$x} {$y}h74M{$x} " . ($y + 12) . "h60M{$x} " . ($y + 24) . "h68' stroke='#8C7B58' stroke-width='3' stroke-linecap='round'/>";
            return $room('#241A1C', '#3E2A1D', 150) . "<path d='M36 214q100-16 200 6 104-22 208-6v18q-104-14-208 6-100-20-200-6z' fill='#120E0C'/><path d='M36 34q100-16 200 6v180q-100-22-200-6z' fill='#D9CCA6'/><path d='M236 40q104-22 208-6v180q-104-16-208 6z' fill='#3A3438'/><path d='M236 40v180' stroke='#120E0C' stroke-width='4'/>"
                . $face(58, 62, '#5E7F78', 'q0-12 9-12t9 12') . $face(58, 130, '#A8874E', 'q-2-14 10-13t9 16l-9-6') . $lines(116, 74) . $lines(116, 142) . "<path d='M212 62q-13-8-9-16 5-4 9 2 4-6 9-2 4 8-9 16z' fill='#A33A33'/>"
                . $face(262, 62, '#6B3A36', 'h18l-3-11h-12z M260 17') . $face(262, 130, '#4B5560', 'q0-12 9-12t9 12') . "<path d='M262 62l44 50M306 62l-44 50' stroke='#D4564B' stroke-width='6' stroke-linecap='round'/><g opacity='.75'>" . $lines(322, 74) . $lines(322, 142) . '</g>';
        case 'mark':
            $plate = '';
            foreach (MCC_TIERS as $n => $T) {
                $y = 22 + ($n - 1) * 72;
                $plate .= "<path d='M88 {$y}h304v58H88z' fill='#C9A24A'/><path d='M94 " . ($y + 6) . "h292v46H94z' fill='#2A1A1D'/><path d='M99 " . ($y + 11) . "h2M379 " . ($y + 11) . "h2M99 " . ($y + 47) . "h2M379 " . ($y + 47) . "h2' stroke='#C9A24A' stroke-width='4' stroke-linecap='round'/>" . $t(116, $y + 40, 32, $T['name'], '#EFE7D3', 'start')
                    . "<path d='" . implode('', array_map(fn (int $i): string => 'M' . (350 - $i * 30) . ' ' . ($y + 12) . 'l12 17-12 17-12-17z', range(0, $n - 1))) . "' fill='#E3B53A'/>";
            }
            return $room('#1F3A33', '#1F3A33') . "<path d='M28-90h424v440H28z' fill='#17302A'/><path d='M60-90v440M420-90v440' stroke='#122621' stroke-width='5'/>{$plate}";
        case 'stall':
            $n = MCC_STALL_LINES + $new = MCC_UPGRADES['stall']['n'];
            $o = $crates($n, $new, 28, 22, fn (int $i): array => [64 + $i % 10 * 36, 92 + intdiv($i, 10) * 38]);
            return $room('#1A2027', '#2B2A28', 226) . "<path d='M40 40h12v196H40zM428 40h12v196h-12z' fill='#4A3420'/><path d='M46 78h388v128H46z' fill='#130F0D'/><path d='M46 114h388v5H46zM46 152h388v5H46zM40 190h400v14H40z' fill='#5B3A22'/>{$o}" . implode('', array_map(fn (int $i): string => "<path d='M" . (24 + $i * 54) . " 14h54v38q-4 22-27 22t-27-22z' fill='" . ($i % 2 ? '#7A2C27' : '#E4D9BA') . "'/>", range(0, 7)))
                . $t(240, 240, 25, MCC_STALL_LINES . ' kinds, and ' . $new . ' more', '#F2CF6B');
        case 'swap':
            $card = fn (int $x, int $r, bool $new): string => "<g transform='translate({$x} 98) rotate({$r})'><path d='M-42-58h84V58h-84z' fill='" . ($new ? '#E3B53A' : '#E4D9BA') . "'/><path d='M-30-32h60M-30 24h60M-30 38h40' stroke='#6B5836' stroke-width='5'/><circle cy='-4' r='16' fill='none' stroke='#7A2C27' stroke-width='5'/><circle cy='-4' r='5' fill='#7A2C27'/></g>";
            $n = MCC_MISSION_SWAPS + MCC_UPGRADES['swap']['n'];
            $o = '';
            for ($i = 0; $i < $n; $i++) {
                $o .= $card((int)(240 + ($i - ($n - 1) / 2) * 116), $i % 2 ? 7 : -7, $i >= MCC_MISSION_SWAPS);
            }
            return $room('#211C22', '#5B3A22', 168) . "<path d='M0 168h480v12H0z' fill='#7A5230'/><path d='M0 116h60q34 4 46 26l-14 8q-14-16-34-14l-6 34H0z' fill='#35424C'/><path d='M480 116h-60q-34 4-46 26l14 8q14-16 34-14l6 34h52z' fill='#1F3A33'/><circle cx='106' cy='148' r='11' fill='#C9A98A'/><circle cx='374' cy='148' r='11' fill='#C9A98A'/>{$o}" . $t(240, 226, 26, 'Hand back ' . $n . ' a day', '#F2CF6B');
        case 'till':
            $n = intdiv(MCC_FIRM_STORE_DAYS * (100 + MCC_UPGRADES['till']['n']), 100);
            $o = $crates($n, $n - MCC_FIRM_STORE_DAYS, 50, 38, fn (int $i): array => [52 + $i % 6 * 65, 36 + (2 - intdiv($i, 6)) * 56]);
            return $room('#20242A', '#2E2B28') . "<path d='M34-90h8v308h-8zM438-90h8v308h-8z' fill='#59626B'/><path d='M34 18h412v7H34z' fill='#8B9198'/><path d='M34 74h412v7H34zM34 130h412v7H34zM34 186h412v7H34z' fill='#8B9198'/>{$o}" . $t(240, 244, 25, 'A crate is a day of goods: ' . MCC_FIRM_STORE_DAYS . ', then ' . $n, '#F2CF6B');
        case 'collect':
            $pile = fn (int $x, int $n, string $c): string => implode('', array_map(fn (int $i): string => "<path d='M{$x} " . (196 - $i * 8) . "h40v6h-40z' fill='{$c}'/>", range(0, $n - 1)));
            return $room('#141A24', '#23242A') . "<circle cx='66' cy='54' r='30' fill='#E4D9BA'/><circle cx='66' cy='54' r='30' fill='none' stroke='#4B5560' stroke-width='6'/><path d='M66 54V32M66 54V38' stroke='#1B1712' stroke-width='5' stroke-linecap='round'/><path d='M190-90h270v304H190z' fill='#2A1A1D'/><path d='M206-60h50v62h-50zM300-60h50v62h-50zM392-60h50v62h-50z' fill='#1A1012'/><path d='M190 34h270v30H190z' fill='#7A2C27'/><path d='M206 76h150v112H206z' fill='#F2CF6B'/><path d='M206 76h150v112H206z' fill='#E3B53A' opacity='.5'/><path d='M374 76h68v138h-68z' fill='#17302A'/><circle cx='384' cy='148' r='4' fill='#C9A24A'/><path d='M206 160h150v28H206z' fill='#4A3420'/>"
                . implode('', array_map(fn (int $i): string => "<g transform='translate(" . (228 + $i * 46) . " -44)'>" . $pile(0, 5, '#8A6A2C') . '</g>', range(0, MCC_COLLECT_LEAVES - 1))) . $man(120, 126, '#4B5560') . "<path d='M140 168q22-10 34 8l8 34q-24 12-48 0z' fill='#C9A24A'/><path d='M150 168q8-14 16 0' stroke='#8A6A2C' stroke-width='5' fill='none'/>" . $t(162, 202, 22, '$', '#4A3420') . $t(281, 57, 20, MCC_COLLECT_LEAVES . ' days of trade stay', '#EFE7D3') . $t(240, 246, 24, 'Every midnight, to the bank', '#F2CF6B');
        case 'place':
            $n = max(MCC_OUTFIT_PLACES) + MCC_UPGRADES['place']['n'];
            $o = '';
            for ($i = 0; $i < $n; $i++) {
                $new = $i >= max(MCC_OUTFIT_PLACES);
                $o .= $man((int)(240 + ($i - ($n - 1) / 2) * min(74, 420 / $n)), $new ? 112 : 118 + $i % 2 * 6, $new ? '#E3B53A' : '#0D0B0C', 1.15);
            }
            return $room('#3A2528', '#5B3A22', 206) . "<path d='M210 0h60l70 206H140z' fill='#F2CF6B' opacity='.16'/><path d='M240 0V-90' stroke='#17130F' stroke-width='4'/><path d='M206 0h68l12 22h-92z' fill='#1F3A33'/><path d='M0 70h480' stroke='#2A1A1D' stroke-width='6'/>{$o}<path d='M0 218h480v132H0z' fill='#5B3A22'/><path d='M0 200h480v18H0z' fill='#7A5230'/>" . $t(240, 246, 25, max(MCC_OUTFIT_PLACES) . ' at level ' . max(array_keys(MCC_OUTFIT_PLACES)) . ', and ' . MCC_UPGRADES['place']['n'] . ' more', '#F2CF6B');
        case 'safe':
            // the stacks are in the same proportion as the figures
            $was = 6;
            $n = (int)round($was * (100 + MCC_UPGRADES['safe']['n']) / 100);
            $o = '';
            for ($i = 0; $i < $n; $i++) {
                $x = 196 + $i % 3 * 58;
                $y = 158 - intdiv($i, 3) * 40;
                $c = $i >= $was ? ['#E3B53A', '#A87A1E'] : ['#5E9465', '#3B6343'];
                $o .= "<path d='M{$x} {$y}h48v30h-48z' fill='{$c[0]}'/><path d='M" . ($x + 18) . " {$y}h12v30h-12z' fill='#E4D9BA'/><path d='M{$x} " . ($y + 10) . 'h18M' . $x . ' ' . ($y + 20) . 'h18M' . ($x + 30) . ' ' . ($y + 10) . 'h18M' . ($x + 30) . ' ' . ($y + 20) . "h18' stroke='{$c[1]}' stroke-width='2'/>";
            }
            return $room('#2A2321', '#4A3420') . "<path d='M166 34h230v182H166z' fill='#59626B'/><path d='M182 50h198v150H182z' fill='#14171A'/><path d='M182 110h198M182 150h198' stroke='#2C3238' stroke-width='3'/>{$o}<path d='M166 34L70 16v220l96-20z' fill='#7B858F'/><path d='M154 48L84 36v180l70-14z' fill='#4F5962'/><circle cx='118' cy='126' r='22' fill='#C9A24A'/><circle cx='118' cy='126' r='13' fill='#3E454C'/><path d='M118 98v56M92 126h52' stroke='#C9A24A' stroke-width='6'/>" . $t(281, 246, 25, 'Half as much again', '#F2CF6B');
        case 'bay':
            $was = max(array_keys(MCC_MOTORS_BAY_PRICE));
            $n = $was + MCC_UPGRADES['bay']['n'];
            $o = '';
            $w = 444 / $n;
            for ($i = 0; $i < $n; $i++) {
                $x = round(18 + $i * $w, 1);
                $d = round($w - 8, 1);
                $new = $i >= $was;
                $o .= "<path d='M{$x} 70h{$d}v138h-{$d}z' fill='" . ($new ? '#F2CF6B' : '#3E454C') . "'/>" . ($new ? "<path d='M{$x} 70h{$d}v20h-{$d}z' fill='#59626B'/>" : "<path d='M{$x} 92h{$d}M{$x} 114h{$d}M{$x} 136h{$d}M{$x} 158h{$d}M{$x} 180h{$d}' stroke='#2A2F34' stroke-width='4'/>") . $t((int)($x + $d / 2), 60, 22, (string)($i + 1), $new ? '#F2CF6B' : '#A89B77');
            }
            $x = (int)(18 + ($n - .5) * $w - 4);
            return $room('#2A2422', '#1D1D21', 208) . "<path d='M0-90h480V30H0z' fill='#4A3420'/><path d='M0-30h480M0 0h480' stroke='#3A281A' stroke-width='3'/>{$o}<g transform='translate({$x} 0)'><path d='M-24 200v-28l7-26h34l7 26v28z' fill='#7A2C27'/><path d='M-15 168l5-16h20l5 16z' fill='#20252A'/><path d='M-24 206v-12h11v12zM13 206v-12h11v12z' fill='#0C0E12'/><circle cx='-16' cy='182' r='5' fill='#EFE7D3'/><circle cx='16' cy='182' r='5' fill='#EFE7D3'/><path d='M-8 178H8v10H-8z' fill='#8B9198'/></g>" . $t(240, 244, 25, "{$was} shutters, and a light left on in " . ($n - $was === 1 ? 'one' : $n - $was) . ' more', '#F2CF6B');
        case 'envelope':
            $o = '';
            foreach (array_values($b['figs']) as $i => [$who, $said]) {
                $bars = min(9, (int)ceil((int)str_replace(',', '', $said) / 25));
                $x = 88 + $i * 152;
                for ($g = 0; $g < $bars; $g++) {
                    $row = $g < 3 ? 0 : ($g < 5 ? 1 : 2);
                    $o .= shop_gem($x + [-32, 0, 32, -16, 16, 0, -32, 0, 32][$g], 112 - $row * 21, 1);
                }
                $o .= $bars > 0 ? "<path d='M" . ($x - 58) . " 116h116v72h-116z' fill='#E4D9BA'/><path d='M" . ($x - 58) . " 188l46-38h24l46 38z' fill='#CFC3A2'/><circle cx='{$x}' cy='150' r='11' fill='#7A2C27'/>" : "<path d='M" . ($x - 58) . " 178h116v8h-116z' fill='#3E2A1D'/>";
                $o .= $t($x, 216, 21, $who, '#A89B77') . $t($x, 242, 25, $said, $bars > 0 ? '#F2CF6B' : '#A89B77');
            }
            return $room('#221B1E', '#2E201A', 188) . "<path d='M0 186h480v8H0z' fill='#5B3A22'/>{$o}";
        case 'gift':                      // the things themselves are drawn once, on the shelf further down: club_shelf()
            $m = (int)date('n', $now ?? time());
            $o = '';
            foreach (array_keys(MCC_CLUB_GIFTS) as $i => $g) {
                $x = 22 + $i % 6 * 32 + ($i % 6 > 2 ? 244 : 0);
                $y = 46 + intdiv($i, 6) * 86;
                $o .= $g === $m ? '' : "<g transform='translate({$x} {$y}) scale(.31)' opacity='.8'><use href='#keep{$g}'/></g>";
            }
            return $room('#1F2A28', '#3E2A1D', 232) . "<path d='M12 78h128v8H12zM12 164h128v8H12zM340 78h128v8H340zM340 164h128v8H340z' fill='#5B3A22'/>{$o}<path d='M196-90h88l52 322H144z' fill='#F2CF6B' opacity='.14'/><path d='M168 184h144v48H168z' fill='#5B3A22'/><path d='M160 178h160v10H160z' fill='#7A5230'/><g transform='translate(172 44) scale(1.42)'><use href='#keep{$m}'/></g>" . $t(240, 217, 24, date('F', mktime(12, 0, 0, $m, 1)), '#F2CF6B');
        default:
            return $room('#1D1D21', '#17171A');
    }
}

/** The end of a clock hand's sweep, as the arc to it. $deg from the top, up to a whole turn. */
function club_arc(int $x, int $y, int $r, int $deg): string
{
    $a = deg2rad(min(359, $deg));
    return sprintf('A%d %d 0 %d 1 %.1F %.1F', $r, $r, $deg > 180 ? 1 : 0, $x + $r * sin($a), $y - $r * cos($a));
}

// ---- the keepsakes

/** The month a moment falls in, as 202612. */
function club_month(?int $now = null): int
{
    return (int)date('Ym', $now ?? time());
}

/** What a player has collected: [month of the year => [years, oldest first]]. */
function club_gifts(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `month` FROM `v4_club_gifts` WHERE `userid` = ? ORDER BY `month`', [$userid]) as $r) {
        $out[(int)$r['month'] % 100][] = intdiv((int)$r['month'], 100);
    }
    return $out;
}

/** Collect this month's. Null when it is on the shelf, or why not. Any membership will do, whatever the tier and however it was come by. */
function club_gift_take(int $userid, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $now): ?string {
        if ((int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0) < 1) {
            return 'The keepsakes are for members, of any tier.';
        }
        // the primary key (player, month) is what makes it once
        return $db->exec('INSERT IGNORE INTO `v4_club_gifts` (`userid`, `month`, `at`) VALUES (?, ?, ?)', [$userid, club_month($now), $now]) === 1 ? null : 'You have had this one. There is another next month.';
    });
}

/** The shelf: twelve places, filled as the months are collected, and this month's with the button if there is something to press. */
function club_shelf(int $userid, bool $member, ?int $now = null): string
{
    $now ??= time();
    $have = club_gifts($userid);
    $m = (int)date('n', $now);
    $had = in_array((int)date('Y', $now), $have[$m] ?? [], true);
    [$name, $line] = MCC_CLUB_GIFTS[$m];
    $n = count($have);
    $out = '';
    foreach (MCC_CLUB_GIFTS as $g => [$what]) {
        $got = isset($have[$g]);
        $out .= "<li class='" . ($got ? 'got' : 'gap') . ($g === $m ? ' now' : '') . "'><svg viewBox='0 0 96 96' width='96' height='96' aria-hidden='true'><g id='keep{$g}'>" . club_gift_art($g) . '</g></svg><b>' . date('F', mktime(12, 0, 0, $g, 1)) . '</b><small>' . ($got ? "{$what}, " . implode(', ', $have[$g]) : 'Empty') . '</small></li>';
    }
    return "<section class='keeps' id='shelf'><header><svg viewBox='0 0 96 96' width='132' height='132' aria-hidden='true'><use href='#keep{$m}'/></svg><div><h4>For " . date('F', $now) . ': ' . lcfirst($name) . "</h4><p>{$line}</p>"
        . ($had ? "<p class='done'>" . ui_icon('check', 18) . '<span>On your shelf. There is another next month.</span></p>' : ($member ? play_form('store.php?do=gift', 'store_gift', '<button>Put it on my shelf</button>', ['do' => 'gift']) : "<p class='quiet'>For members of any tier, a pass included. It does nothing but look well on a shelf.</p>"))
        . "</div></header><ol>{$out}</ol><p class='quiet'>" . ($n === 0 ? 'The shelf has room for twelve.' : ($n === count(MCC_CLUB_GIFTS) ? 'All twelve.' : "{$n} of " . count(MCC_CLUB_GIFTS) . '.')) . ' A month you miss comes round again next year, with the same keepsake. They are yours for good, member or not, and cannot be sold.</p></section>';
}

/** A keepsake, drawn on 96 by 96. The number is the month of the year. */
function club_gift_art(int $month): string
{
    return match ($month) {
        1 => "<path d='M50 40l20 34 14-8-20-34z' fill='#7A2C27'/><path d='M50 40l20 34 5-3-20-34z' fill='#A33A33'/><circle cx='34' cy='24' r='17' fill='#C9A24A'/><circle cx='34' cy='24' r='8' fill='#1B1712'/><path d='M30 38h8v48h-8z' fill='#C9A24A'/><path d='M38 66h13v7H38zM38 78h17v7H38z' fill='#A87A1E'/><path d='M30 38h3v48h-3z' fill='#F2CF6B'/><path d='M45 30q8 4 10 12' stroke='#8B9198' stroke-width='3' fill='none'/><text x='67' y='59' font-size='16' font-weight='900' text-anchor='middle' transform='rotate(-30 67 53)' fill='#EFE7D3'>9</text>",
        2 => "<path d='M14 6h68v84H14z' fill='#8A6A2C'/><path d='M14 6h68v6H14z' fill='#C9A24A'/><path d='M22 14h52v68H22z' fill='#EFE7D3'/><path d='M49 46q-4 16 1 30' stroke='#3B6343' stroke-width='4' fill='none'/><path d='M48 62q-13-2-16-12 13 0 16 12zM49 68q12-2 15-11-12 0-15 11z' fill='#5E9465'/><path d='M48 50l-17-9 2-9-3-6 9-3 5-5 6 4 8-3 4 7 7 4-3 8 1 8z' fill='#A33A33'/><path d='M48 49l-9-14 5 3 4-9 5 8 7-3z' fill='#D4564B'/><path d='M43 45h11l-3 9h-5z' fill='#3B6343'/>",
        3 => "<path d='M50 34l-8 56' stroke='#D8C39A' stroke-width='4' stroke-linecap='round'/><path d='M6 44q14-34 46-34t38 40q-22-12-41-6-21-10-43 0z' fill='#D4564B'/><path d='M52 10q-20 6-24 32 10-2 21 2z' fill='#EFE7D3'/><path d='M52 10q15 8 16 34-10-3-19 0z' fill='#E3B53A'/><path d='M52 10v-6' stroke='#D8C39A' stroke-width='4' stroke-linecap='round'/><circle cx='16' cy='34' r='3' fill='#F2CF6B'/><circle cx='80' cy='36' r='3' fill='#EFE7D3'/><path d='M38 30l5 3M58 28l5 4' stroke='#7A2C27' stroke-width='3'/>",
        4 => "<g transform='rotate(-9 48 48)'><path d='M4 26h88v14a7 7 0 000 14v16H4V54a7 7 0 000-14z' fill='#E4D9BA'/><path d='M16 33h50v30H16z' fill='none' stroke='#1F3A33' stroke-width='2.5'/><path d='M71 30v36' stroke='#8C7B58' stroke-width='2.5' stroke-dasharray='3 4'/><path d='M23 53h30v-6l-4-7H34v6H23z' fill='#1F3A33'/><circle cx='30' cy='55' r='4' fill='#7A2C27'/><circle cx='46' cy='55' r='4' fill='#7A2C27'/><path d='M27 38h5v8h-5z' fill='#1F3A33'/><path d='M77 38v20M82 38v20' stroke='#7A2C27' stroke-width='3'/></g>",
        5 => "<path d='M30 72l-6 14h12M52 74l2 12h12' stroke='#A87A1E' stroke-width='4' fill='none' stroke-linejoin='round'/><path d='M12 38q6-20 28-18 26 4 48 34-14 0-20 4-10 20-34 18-22-4-22-38z' fill='#4C7F8F'/><path d='M16 52q8 14 26 12 12-2 18-12-6 24-26 24-16-2-18-24z' fill='#E4D9BA'/><path d='M38 38q24-2 36 16-26 10-36-16z' fill='#305873'/><path d='M44 42l22 10M42 48l14 6' stroke='#C9A24A' stroke-width='2.5'/><path d='M12 36L2 42l12 4z' fill='#E3B53A'/><circle cx='26' cy='34' r='4' fill='#1B1712'/><path d='M50 24V12M42 8q8 8 16 0-8-8-16 0z' stroke='#C9A24A' stroke-width='4' fill='none'/>",
        6 => "<path d='M18 40h60v46H18z' fill='#1F3A33'/><path d='M18 76h60v10H18z' fill='#17302A'/><path d='M34 81h28' stroke='#8B9198' stroke-width='3'/>" . implode('', array_map(fn (int $x): string => $x === 54 ? '' : "<path d='M{$x} 24h6v30h-6z' fill='#D8C39A'/><path d='M" . ($x - 1) . " 24q0-9 4-9t4 9z' fill='#C5402F'/>", [22, 32, 43, 54, 65])) . "<path d='M18 46h60v30H18z' fill='#254A40'/><path d='M34 53l7 9-7 9-7-9zM48 53l7 9-7 9-7-9zM62 53l7 9-7 9-7-9z' fill='#E3B53A'/><path d='M18 40L12 8h60l6 32' fill='none' stroke='#17302A' stroke-width='4'/>",
        7 => "<g transform='rotate(7 48 48)'><path d='M6 18h84v60H6z' fill='#EFE7D3'/><path d='M11 23h74v50H11z' fill='#E8B77A'/><circle cx='66' cy='41' r='9' fill='#D4564B'/><path d='M11 52h74v21H11z' fill='#305873'/><path d='M11 60q8-4 15 0t15 0 15 0 15 0 14 0' stroke='#7FB4CC' stroke-width='2.5' fill='none'/><path d='M11 46h42v5H11z' fill='#4A3420'/><path d='M15 50v14M27 50v14M39 50v14M50 50v14' stroke='#4A3420' stroke-width='3'/><path d='M34 46V34l8-7 8 7v12z' fill='#7A2C27'/><path d='M42 27v-6h7' stroke='#7A2C27' stroke-width='2.5' fill='none'/></g>",
        8 => "<g transform='rotate(-14 48 48)'><path d='M4 34h88v28H4z' fill='#B9BDC1'/><path d='M4 34h88v8H4z' fill='#E3E5E7'/><path d='M4 54h88v8H4z' fill='#7E858B'/><path d='M10 44h76v9H10z' fill='#33383D'/><path d='M18 44v9M27 44v9M36 44v9M45 44v9M54 44v9M63 44v9M72 44v9M81 44v9' stroke='#B9BDC1' stroke-width='3'/><path d='M4 34h5v28H4zM87 34h5v28h-5z' fill='#7A2C27'/></g><path d='M70 20V6l12-3v13' stroke='#E3B53A' stroke-width='3' fill='none'/><circle cx='66' cy='21' r='5' fill='#E3B53A'/><circle cx='78' cy='17' r='5' fill='#E3B53A'/>",
        9 => "<path d='M22 78h54v10H22z' fill='#B5A67F'/><path d='M28 68h42l4 10H24z' fill='#E4D9BA'/><path d='M34 68q0-14 10-22l-14 6q-8 4-12-4 2-14 18-24l2-12 9 8q26 2 26 34 0 8-3 14z' fill='#EFE7D3'/><path d='M50 21q17 6 15 33-1 8-3 14h8q3-6 3-14 0-32-26-34z' fill='#B5A67F'/><circle cx='39' cy='32' r='3' fill='#1B1712'/><path d='M22 47l5-2M34 68h30' stroke='#8C7B58' stroke-width='2.5'/>",
        10 => "<path d='M50 62Q46 30 84 4q4 30-26 46l-3 14z' fill='#33383D'/><path d='M84 4Q58 30 53 66' stroke='#8B9198' stroke-width='2.5' fill='none'/><path d='M66 34l12-4M62 42l12-4' stroke='#17171A' stroke-width='2.5'/><path d='M20 58h50l8 30H12z' fill='#305873'/><path d='M20 58h14l-6 30H12z' fill='#4C7FA8'/><path d='M32 48h26v12H32z' fill='#C9A24A'/><path d='M32 48h26v4H32z' fill='#F2CF6B'/><path d='M36 72h22v9H36z' fill='#E4D9BA'/><path d='M40 77h14' stroke='#1B1712' stroke-width='2'/>",
        11 => "<path d='M42 4h12v14H42z' fill='#A87A1E'/><circle cx='48' cy='9' r='7' fill='none' stroke='#C9A24A' stroke-width='4'/><circle cx='48' cy='54' r='36' fill='#C9A24A'/><circle cx='48' cy='54' r='29' fill='#EFE7D3'/><path d='M48 28v6M48 74v6M22 54h6M68 54h6' stroke='#1B1712' stroke-width='3'/><path d='M62 34L53 58l-10-8z' fill='#A33A33'/><path d='M34 74l9-24 10 8z' fill='#35424C'/><circle cx='48' cy='54' r='3.500' fill='#C9A24A'/><path d='M22 38q8-14 22-16' stroke='#F2CF6B' stroke-width='4' fill='none' stroke-linecap='round'/>",
        default => "<path d='M14 14l68-6v36H14z' fill='#5B2F33'/><path d='M20 20l56-5v26H20z' fill='#A9C4D8'/><path d='M10 44h76v40H10z' fill='#7A2C27'/><path d='M10 44h76v7H10z' fill='#A33A33'/><path d='M18 58h60v18H18z' fill='none' stroke='#C9A24A' stroke-width='3'/><path d='M48 22q-6 4-4 10l-8 12h24l-8-12q2-6-4-10z' fill='#EFE7D3'/><circle cx='48' cy='18' r='5' fill='#C9A98A'/><path d='M44 30l-12-6M52 30l12-8' stroke='#EFE7D3' stroke-width='3' stroke-linecap='round'/><path d='M86 62h6v-9' stroke='#C9A24A' stroke-width='4' fill='none'/><path d='M48 60l5 7-5 7-5-7z' fill='#E3B53A'/><path d='M12 84h10v5H12zM74 84h10v5H74z' fill='#C9A24A'/>",
    };
}
