<?php
declare(strict_types=1);

/**
 * LMCodes: your block. Who lives round about a player, what they do all day, who is new and who has gone (block.php). Where it is and who is on it comes from
 * engine/mods/Among.php: among_me(), among_block_sql(), among_address().
 *
 * NOTHING ON THE PAGE IS MADE UP. The hours are the resident's own, how the day is shared out is how resident_live() draws their turns, and what they were seen at is out of the
 * residents' story book, their train tickets and the turn they last took. A story with a player in it is left out: nobody is told here what another player did.
 *
 * NEW AND GONE are written when the player's time comes round (among_block_turn), by comparing who is there with who was. The page only reads; it wakes whoever was asleep to us.
 * A block is a run of numbers, so when a city fills up or empties it is made narrower or wider then, and nobody is said to have moved for it.
 *
 * TWO THINGS TO DO, each once a day for one pair of hands: a cup of tea with somebody who is up, and a pot sent round to somebody on the ward, in a cell, or just moved in.
 * They move what that resident thinks of the player, up to MCC_BLOCK_TEA_TOP and MCC_BLOCK_POT_TOP and no further, and pay nothing.
 *
 * Players who live on the same street come first, by the rules of real_shown_sql(). To say where somebody lives is to say what city to look in, so whoever has a price on their head, lies low, has a
 * false trail or a double, or is on the road is not there at all, in the list or in a window (seek_unseen_sql(), seek_away_sql()). Nor is anybody who has not taken rooms: the block that is
 * found for each player is for our own use until they first open this page (`taken`, among_block_take()), and the page tells them who can see it.
 */
const MCC_BLOCK_MOST = 30;                  // residents a block shows
const MCC_BLOCK_ROOM = [7, 28];             // fewer or more people than this, and the block grows or shrinks to MCC_AMONG_BLOCK again
const MCC_BLOCK_NEW = 14 * 86400;           // new for so long
const MCC_BLOCK_NEWS = 30 * 86400;
const MCC_BLOCK_MOVE = 7 * 86400;
const MCC_BLOCK_SEEN = 2 * 86400;           // how far back a day goes
const MCC_BLOCK_TEA_TOP = 3;                // "nods when you pass": good neighbours, not friends for life
const MCC_BLOCK_POT_TOP = 5;
const MCC_BLOCK_STORIES = ['fight', 'feud', 'jail', 'firm', 'wed', 'parted', 'want', 'rose', 'trade', 'gang', 'heir', 'hot', 'fell', 'house'];       // kinds of resident_news() that are about whoever did it

function among_block_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/among/block.php';
}

/** One of these lines, the same one all day for the same people. Plain text. */
function among_block_pick(array $lines, string $seed, array $with = []): string
{
    return strtr($lines[hexdec(substr(hash('sha256', date('Y-m-d') . $seed), 0, 6)) % count($lines)], $with);
}

/** Which of the block's numbers a player's own door is. $me: a row of v4_among_me. */
function among_block_door(array $me): int
{
    return (int)$me['lot'] + crc32("door {$me['userid']}") % max(1, (int)$me['wide']);
}

/** An address as words: "14 Weir Row", with the city if it is another one than $here. Plain text. */
function among_block_at(int $city, int $lot, int $here = 0): string
{
    $a = among_address($city, $lot);
    return "{$a['no']} {$a['street']}" . ($here > 0 && $here !== $city ? ', ' . text_from_html(city_name($city)) : '');
}

/** What the player pays in energy for a pot of soup. */
function among_block_pot_cost(array $me): int
{
    return max(5, (int)ceil((int)$me['maxenergy'] / 20));
}

/** Who lives there, by the door: [id => row of among_people() with standing (what they think of this player), owns and owns_id (a company of theirs)]. Two queries. */
function among_block_people(int $player, array $block): array
{
    global $db;
    $on = array_column($db->all('SELECT `r`.`userid`, COALESCE(`b`.`standing`, 0) AS `standing`, `f`.`id` AS `owns_id`, `f`.`name` AS `owns` FROM `v4_residents` AS `r` LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `r`.`userid` AND `b`.`userid` = ?
        LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = (SELECT MIN(`o`.`id`) FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid` AND `o`.`state` <> \'closed\')
        WHERE ' . among_block_sql($block) . ' ORDER BY `r`.`lot`, `r`.`userid` LIMIT ' . MCC_BLOCK_MOST, [$player]), null, 'userid');
    $who = among_people(array_keys($on));
    $out = [];
    foreach ($on as $id => $b) {
        if (isset($who[$id])) {
            $out[$id] = $who[$id] + ['standing' => (int)$b['standing'], 'owns' => (string)$b['owns'], 'owns_id' => (int)$b['owns_id']];
        }
    }
    return $out;
}

/** The players who have taken rooms on the same street, the last seen first. Nobody whom a search would not find (Seek.php). One query. */
function among_block_players(int $player, array $block): array
{
    global $db;
    $long = intdiv(MCC_AMONG_LOTS, MCC_AMONG_STREETS);
    [$from, $to] = [$block['lot'] - $block['lot'] % $long, $block['lot'] + $block['wide'] - 1];
    $to += $long - 1 - $to % $long;
    $now = time();
    $out = [];
    foreach ($db->all('SELECT ' . MCC_REAL_ROW . ', `m`.`lot`, `m`.`wide` FROM `v4_among_me` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`city` = ? AND `m`.`lot` BETWEEN ? AND ? AND `m`.`userid` <> ? AND `m`.`taken` > 0 AND `u`.`user_level` <> 0 AND `u`.`laston` > ? AND '
        . real_shown_sql('u', $player) . ' AND NOT ' . seek_unseen_sql('u', $now) . ' AND NOT ' . seek_away_sql('u', $now) . ' ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT 12', [$block['city'], $from, $to, $player, $now - 30 * 86400]) as $r) {
        $out[(int)$r['userid']] = $r + ['door' => among_block_door($r)];
    }
    return $out;
}

/* ---- what is known of one of them ---- */

/** How it is with somebody at this hour: 'up', 'bed', 'ward', 'cell' or 'away'. */
function among_block_state(array $r): string
{
    return match (true) {
        $r['hospital'] > 0 => 'ward',
        $r['jail'] > 0 => 'cell',
        $r['location'] !== $r['home'] => 'away',
        default => resident_awake($r['starts']) ? 'up' : 'bed',
    };
}

/** Where they are, in words: resident_doing(), or that they are out of town. Plain text. */
function among_block_now(array $r): string
{
    $s = among_block_state($r);
    $city = $r['location'] > 0 ? text_from_html(city_name($r['location'])) : '';
    return $s === 'away' ? ($city !== '' ? "Away, in {$city}" : 'Away, on a train') : resident_doing($r);
}

/** What they are, and where: "Barman, at The Eel and Anchor". HTML. */
function among_block_is(array $r, bool $link = false): string
{
    $trade = e(resident_words()['trades'][$r['trade']][0] ?? 'Resident');
    $firm = fn (int $id, string $name): string => $link ? "<a href='firms.php?f={$id}'>" . e(resident_plain($name)) . '</a>' : e(resident_plain($name));
    if ($r['owns_id'] > 0) {
        return "{$trade}. Runs " . $firm($r['owns_id'], $r['owns']);
    }
    if ($r['firm'] < 1) {
        return $trade;
    }
    $post = $r['post'] === null ? 'hand' : strtolower(html_entity_decode(MCC_FIRMS[$r['firm_kind']]['posts'][$r['post']][0] ?? 'post', ENT_QUOTES, 'ISO-8859-1'));
    return "{$trade}. A " . e($post) . ' at ' . $firm($r['firm'], (string)$r['firm_name']);
}

/** How a day of theirs is shared out: [what => part of it], the most first, by the same odds resident_live() draws their turns with. */
function among_block_shares(string $trade): array
{
    $w = resident_words()['trades'][$trade][2] ?? [];
    $does = ['work' => 1 + ($w['work'] ?? 0), 'train' => 2, 'market' => 2 + ($w['market'] ?? 0), 'auction' => $w['auction'] ?? 0, 'stocks' => $w['stocks'] ?? 0, 'street' => 1 + ($w['street'] ?? 0), 'travel' => $w['travel'] ?? 1];
    $all = array_sum($does);
    foreach ($GLOBALS['mcc_resident_does'] ?? [] as $what => $more) {
        $all += isset($does[$what]) ? 0 : max(0, (int)(is_array($more['odds']) ? $more['odds'][$trade] ?? $more['odds'][''] ?? 0 : $more['odds']));
    }
    arsort($does);
    return array_map(fn (int $n): float => $n / $all, $does);
}

/** Their day in two sentences. HTML. */
function among_block_day(array $r): string
{
    $part = fn (float $s): string => match (true) { $s >= 0.42 => 'nearly half', $s >= 0.29 => 'about a third', $s >= 0.225 => 'about a quarter', $s >= 0.175 => 'a fifth', default => 'a little' };
    $trade = resident_words()['trades'][$r['trade']] ?? ['', 'at work'];
    $at = $r['owns_id'] > 0 ? $r['owns'] : (string)$r['firm_name'];
    $says = [];
    foreach (array_slice(among_block_shares($r['trade']), 0, 3, true) as $what => $s) {
        $says[] = [$part($s), ($what === 'work' ? 'at work (' . e(lcfirst($trade[1])) . ($at !== '' ? ', or at ' . e(resident_plain($at)) : '') . ')' : among_block_words()['spends'][$what])];
    }
    $says[0][0] === 'a little' && $most = "They are most often {$says[0][1]}, {$says[1][1]} or {$says[2][1]}.";         // a bit of everything: shares would say nothing
    return 'On their feet from ' . resident_hours($r['starts']) . '. ' . ($most ?? "Of a day like that {$says[0][0]} is spent {$says[0][1]}, {$says[1][0]} {$says[1][1]} and {$says[2][0]} {$says[2][1]}.");
}

/** What they were seen at in the last two days: [[at, plain text], ...], the latest first. Nothing with a player in it. Two queries. */
function among_block_log(array $r, int $now): array
{
    global $db;
    $id = $r['userid'];
    $from = $now - MCC_BLOCK_SEEN;
    $in = "'" . implode("', '", MCC_BLOCK_STORIES) . "'";
    $rows = $db->all("(SELECT `n`.`at`, `n`.`kind`, `n`.`a`, `n`.`text`, '' AS `by` FROM `v4_resident_news` AS `n` LEFT JOIN `users` AS `x` ON `x`.`userid` = `n`.`b` WHERE `n`.`a` = ? AND `n`.`at` > ? AND `n`.`kind` IN ({$in}) AND (`n`.`b` = 0 OR `x`.`user_level` = 0) ORDER BY `n`.`at` DESC LIMIT 8)
        UNION ALL (SELECT `n`.`at`, `n`.`kind`, `n`.`a`, '' AS `text`, `x`.`username` AS `by` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `x` ON `x`.`userid` = `n`.`a` WHERE `n`.`b` = ? AND `n`.`at` > ? AND `n`.`kind` = 'fight' AND `x`.`user_level` = 0 ORDER BY `n`.`at` DESC LIMIT 6)", [$id, $from, $id, $from]);
    $out = [];
    foreach ($rows as $n) {
        $out[] = [(int)$n['at'], $n['by'] !== '' ? 'Came off worse against ' . resident_plain((string)$n['by']) : ucfirst(life_past((string)$n['text']))];
    }
    foreach ($db->all("SELECT `x`.`at`, `x`.`note` FROM (SELECT `at`, `note` FROM `v3_ledger` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 80) AS `x` WHERE `x`.`at` > ? AND `x`.`note` LIKE 'Monorail to %' ORDER BY `x`.`at` DESC LIMIT 5", [$id, $from]) as $t) {
        $out[] = [(int)$t['at'], 'Took the ' . lcfirst(text_from_html((string)$t['note']))];
    }
    $did = (int)$r['did_at'];
    if ($did > $from && !in_array($r['doing'], ['', 'rest', 'travel'], true)) {
        $was = resident_words()['doing'][$r['doing']] ?? $GLOBALS['mcc_resident_does'][$r['doing']]['words'] ?? ($r['doing'] === 'work' ? resident_words()['trades'][$r['trade']][1] ?? 'At work' : '');
        $was === '' || $out[] = [$did, $was];
    }
    usort($out, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    return array_slice($out, 0, 7);
}

/** Whether they are new here: moved in while the player was already living there. $came: [resident => when], out of the news of this block. */
function among_block_new(array $r, array $came): bool
{
    return ($came[$r['userid']] ?? 0) > time() - MCC_BLOCK_NEW;
}

/** What could be done for them today: 'pot', 'tea' or ''. */
function among_block_can(array $r, bool $new): string
{
    return match (among_block_state($r)) { 'ward', 'cell' => 'pot', 'up' => $new ? 'pot' : 'tea', default => '' };
}

/* ---- the drawing ---- */

/** One window, 48 by 56 with its margin, at 0,0. $p: state, label, href ('' for none), on (picked), real, in (somebody is standing in it), seed. */
function among_block_window(array $p): string
{
    $lit = $p['state'] === 'up';
    $s = "<rect x='5' y='4' width='38' height='47' class='bf'/><rect x='8' y='7' width='32' height='40' class='" . ($lit ? 'bl' : 'bd') . "'/>";
    if ($lit) {
        $s .= "<path d='M8 7h32v12H8z' class='bh'/>";
        $s .= !$p['in'] ? "<path d='M22 47v-9h-4l3-8h7l3 8h-4v9zM12 47q-3-9 2-11 1 6 0 11z' class='bs'/>" : match ($p['seed'] % 4) {        // out, with a lamp left on; or at home
            0 => "<path d='M13 47q0-12 8-13v-2a5 6 0 1 1 6 0v2q8 1 8 13z' class='bs'/>",
            1 => "<path d='M10 47q0-12 7-13v-3h-4v-2h2v-5h10v5h3v2h-4v3q8 1 9 13z' class='bs'/>",
            2 => "<path d='M16 47q0-12 8-13v-2a5 6 0 1 1 6 0v2q8 1 8 13zM9 36h10v11H9z' class='bs'/>",
            default => "<path d='M12 47q0-11 7-12v-2a5 6 0 1 1 6 0v2q5 1 6 5h4v-3h4v7H30v3z' class='bs'/>",
        };
        $s .= "<path d='M8 7h7q0 22-7 31zM40 7h-7q0 22 7 31z' class='bc'/>";
    } else {
        $s .= match ($p['state']) {
            'cell' => "<path d='M14 7v40M20 7v40M28 7v40M34 7v40' class='bb'/>",
            'ward' => "<path d='M21 18h6v6h6v6h-6v6h-6v-6h-6v-6h6z' class='bw'/>",
            'away' => "<path d='M8 7h32v27H8z' class='bp'/><path d='M24 34v5' class='bb'/>",
            'bed' => "<path d='M8 7h15.500v40H8zM24.500 7H40v40H24.500z' class='bq'/>",
            default => '',
        };
    }
    $s .= "<path d='M24 7v40M8 24h32' class='bm'/><path d='M3 50h42v4H3z' class='bx'/>";
    if ($p['on'] || $p['real']) {
        $s .= "<rect x='3.500' y='2.500' width='41' height='50' class='" . ($p['on'] ? 'bo' : 'br') . "'/>";
    }
    if ($p['label'] === '') {
        return $s;
    }
    $s .= "<rect width='48' height='56' fill='transparent'/><title>" . e($p['label']) . '</title>';
    return $p['href'] !== '' ? "<a href='" . e($p['href']) . "' aria-label='" . e($p['label']) . "'>{$s}</a>" : "<g role='img' aria-label='" . e($p['label']) . "'>{$s}</g>";
}

/** One house, with a window for everybody in it: its number over the door, and smoke from the chimney when anybody is up. */
function among_block_house(int $city, int $lot, array $windows, array $sky, bool $mine): string
{
    $rand = art_random($city * 1009 + $lot);
    $cols = count($windows) > 4 ? 3 : 2;
    $up = max(2, (int)ceil(count($windows) / $cols));
    [$w, $wall] = [$cols * 48 + 20, $up * 56 + 6];
    $roof = [18, 26, 30][$rand(0, 2)];
    $top = $roof + 20;
    $h = $top + $wall + 66;
    $dark = 24;
    $brick = art_mix(['#6B4236', '#5C5247', '#74583A', '#46565C', '#644754', '#6A5A4A'][$rand(0, 5)], $sky[4], $dark);
    $stone = art_mix('#9A8E78', $sky[4], $dark + 10);
    $slate = art_mix('#3A3D45', $sky[4], $dark + 10);
    $door = art_mix(['#2F5D50', '#7A2E2A', '#2E4266', '#5A4A1E', '#4A2F4F'][$rand(0, 4)], $sky[4], 12);
    $lit = array_filter($windows, fn (array $p): bool => $p['state'] === 'up') !== [];
    $chim = $rand(0, 1) ? 14 : $w - 32;
    $svg = "<svg viewBox='0 0 {$w} {$h}' width='{$w}' height='{$h}' role='group' aria-label='Number " . among_address($city, $lot)['no'] . "'>";
    $svg .= $lit ? "<g class='bz'><circle cx='" . ($chim + 9) . "' cy='7' r='4'/><circle cx='" . ($chim + 12) . "' cy='1' r='3'/></g>" : '';
    $svg .= "<path d='M{$chim} 12h18v" . ($top - 6) . "h-18zM" . ($chim + 2) . " 7h5v5h-5zM" . ($chim + 11) . " 7h5v5h-5z' fill='{$brick}'/>";
    $svg .= $roof === 18 ? "<path d='M2 {$top}v-14h" . ($w - 4) . "v14z' fill='{$brick}'/><path d='M0 " . ($top - 18) . "h{$w}v5H0z' fill='{$stone}'/>"
        : "<path d='M0 {$top}L" . ($roof === 26 ? "14 20H" . ($w - 14) : intdiv($w, 2) . ' 14') . "L{$w} {$top}z' fill='{$slate}'/>";
    $svg .= "<path d='M4 {$top}h" . ($w - 8) . 'v' . ($h - $top) . "H4z' fill='{$brick}'/><path d='M0 {$top}h{$w}v4H0zM2 " . ($top + $wall) . 'h' . ($w - 4) . "v5H2z' fill='{$stone}'/>";
    for ($i = 0; $i < $cols * $up; $i++) {
        $p = $windows[$i] ?? ['state' => 'none', 'label' => '', 'href' => '', 'on' => false, 'real' => false, 'in' => false, 'seed' => 0];
        $svg .= "<g transform='translate(" . (10 + $i % $cols * 48) . ' ' . ($top + 5 + intdiv($i, $cols) * 56) . ")'>" . among_block_window($p) . '</g>';
    }
    $dx = $cols === 3 ? 63 : 14;
    $y = $h - 54;
    $svg .= "<path d='M" . ($dx - 4) . " {$h}V" . ($y - 2) . "h50V{$h}z' fill='{$stone}'/><path d='M" . ($dx + 6) . ' ' . $h . 'V' . ($y + 17) . "h30V{$h}z' fill='{$door}'/><rect x='" . ($dx + 1) . "' y='" . ($y + 1) . "' width='40' height='15' class='" . ($lit ? 'bn on' : 'bn') . "'/>"
        . "<text x='" . ($dx + 21) . "' y='" . ($y + 13) . "' class='bt" . ($lit ? ' on' : '') . "'>" . among_address($city, $lot)['no'] . "</text><circle cx='" . ($dx + 31) . "' cy='" . ($y + 37) . "' r='1.800' fill='{$stone}'/>";
    $svg .= $cols === 3 ? "<path d='M12 " . ($y + 4) . "h38v30H12zM118 " . ($y + 4) . "h34v30h-34z' class='bd'/><path d='M12 " . ($y + 19) . "h38M31 " . ($y + 4) . 'v30M118 ' . ($y + 19) . 'h34M135 ' . ($y + 4) . "v30' class='bm'/>"
        : "<path d='M70 " . ($y + 4) . "h34v30H70z' class='bd'/><path d='M70 " . ($y + 19) . 'h34M87 ' . ($y + 4) . "v30' class='bm'/>";
    return $svg . ($mine ? "<path d='M" . ($dx - 7) . ' ' . ($h - 4) . "h56v4h-56z' fill='#E3B53A'/>" : '') . '</svg>';
}

/** The street, a house for each door that anybody lives behind. */
function among_block_street(array $me, array $block, array $people, array $real, int $who): string
{
    $phase = art_hour();
    $sky = art_sky($phase, (string)weather_at($block['city'])['key']);
    $doors = [];
    foreach ($real as $id => $u) {
        if ($u['door'] >= $block['lot'] && $u['door'] < $block['lot'] + $block['wide']) {
            $doors[$u['door']][] = ['state' => (int)$u['laston'] > time() - MCC_ONLINE_SECONDS ? 'up' : 'bed', 'label' => $u['username'] . ', a player like you', 'href' => "viewuser.php?u={$id}", 'on' => false, 'real' => true, 'in' => true, 'seed' => $id];
        }
    }
    $mine = among_block_door($block);
    $doors[$mine] = [['state' => 'up', 'label' => 'You', 'href' => '', 'on' => false, 'real' => true, 'in' => true, 'seed' => (int)$me['userid']], ...$doors[$mine] ?? []];
    foreach ($people as $id => $r) {
        $s = among_block_state($r);
        $out = $r['did_at'] > time() - MCC_RESIDENT_FRESH && !in_array($r['doing'], ['', 'rest'], true);
        $doors[$r['lot']][] = ['state' => $s, 'label' => $r['username'] . '. ' . among_block_now($r), 'href' => "block.php?who={$id}#day", 'on' => $id === $who, 'real' => false, 'in' => !$out, 'seed' => $id];
    }
    ksort($doors);
    $streets = count(array_unique(array_map(fn (int $lot): int => among_address($block['city'], $lot)['of'], array_keys($doors)))) > 1;
    $out = "<div class='bk-sky' style='background:linear-gradient({$sky[0]},{$sky[1]} 60%,{$sky[2]})'><ol class='bk-row'>";
    foreach ($doors as $lot => $windows) {
        $out .= '<li>' . among_block_house($block['city'], $lot, $windows, $sky, $lot === $mine) . ($streets ? '<small>' . e(among_address($block['city'], $lot)['street']) . '</small>' : '') . '</li>';
    }
    $far = '';                                                           // the rest of the street, which is nobody they know: only roofs
    for ($i = 0, $x = 0, $rand = art_random($block['city'] * 31 + $block['lot']); $i < 11; $i++, $x += $wide) {
        [$wide, $high] = [$rand(70, 118), $rand(66, 150)];
        $far .= "<path d='M{$x} 170v-{$high}l" . intdiv($wide, 2) . ' -' . $rand(0, 1) * 18 . 'L' . ($x + $wide) . ' ' . (170 - $high) . "V170z'/>";
        $far .= $rand(0, 2) === 0 ? "<path d='M" . ($x + 16) . ' ' . (190 - $high) . "h9v13h-9z' class='bl'/>" : '';
    }
    $far = "<svg class='bk-far' viewBox='0 0 1100 170' width='1100' height='170' fill='" . art_mix($sky[3], '#8A7A60', 14) . "'>{$far}</svg>";
    $glow = in_array($phase, ['day', 'dawn'], true) ? '' : "<circle cx='30' cy='22' r='20' class='bg'/>";
    return $out . "<li class='bk-end' aria-hidden='true'>{$far}<svg viewBox='0 0 60 170' width='60' height='170'>{$glow}<path d='M28 170V34h4v136zM24 170h12v-8H24zM22 34h16l3-18H19zM26 16h8v-5h-8z' class='bi'/><path d='M24 31h12l2-12H22z' class='" . ($glow !== '' ? 'bl' : 'bd') . "'/></svg></li></ol></div>";
}

/** The clock round for one of them: the hours they are about in gold, what they were seen at as marks, and now. */
function among_block_clock(array $r, array $log, int $now): string
{
    $svg = '';
    for ($h = 0; $h < 24; $h++) {
        $up = ($h - $r['starts'] + 24) % 24 < MCC_RESIDENT_AWAKE;
        $svg .= "<rect x='" . ($h * 10 + 0.5) . "' y='6' width='9' height='" . ($up ? 18 : 6) . "'" . ($up ? '' : " transform='translate(0 12)'") . " class='" . ($up ? 'bl' : 'bq') . "'/>";
    }
    $at = fn (int $t): float => round(((int)date('G', $t) + (int)date('i', $t) / 60) * 10, 1);
    foreach ($log as [$t]) {
        if ($t > $now - 86400) {
            $svg .= "<circle cx='" . $at($t) . "' cy='28.500' r='2' class='be'/>";
        }
    }
    return "<div class='bk-clock'><svg viewBox='0 0 240 32' role='img' aria-label='On their feet from " . resident_hours($r['starts']) . '. It is ' . date('g:i a', $now) . "'>{$svg}<path d='M" . $at($now) . " 1v30' class='bnow'/></svg><p aria-hidden='true'><span>midnight</span><span>6 am</span><span>noon</span><span>6 pm</span><span>midnight</span></p></div>";
}

/* ---- the page ---- */

/** On a resident's profile: that they live on the player's block, or ''. No query. */
function among_block_panel(array $r, array $view, array $me): string
{
    return $view['near'] ? "<p class='quiet'>Lives on your block, at " . e("{$view['address']['no']} {$view['address']['street']}") . ". <a href='block.php?who=" . (int)$r['userid'] . "#day'>What the neighbours see</a></p>" : '';
}

/** Where somebody is from here: "under the same roof", "two doors down", or their address. $doors: the numbers people live at, in order. Plain text. */
function among_block_far(array $from, int $city, int $lot, array $doors): string
{
    [$a, $b] = [array_search($from['lot'], $doors, true), array_search($lot, $doors, true)];
    if ($city !== $from['home'] || $a === false || $b === false || among_address($city, $lot)['of'] !== among_address($city, $from['lot'])['of']) {
        return 'at ' . among_block_at($city, $lot, $from['home']);
    }
    $n = abs($a - $b);
    return match ($n) { 0 => 'under the same roof', 1 => 'next door', default => ([2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six'][$n] ?? $n) . ' doors down' };
}

/** One of them, up close: their day, their people, what they were seen at, and what the player might do. Three queries more. $kin: rows of among_people() for whoever they have to do with. */
function among_block_one(array $me, array $r, array $people, array $kin, array $doors, array $came, array $used, string $token): string
{
    global $db;
    $now = time();
    $log = among_block_log($r, $now);
    $link = fn (array $x): string => "<a href='viewuser.php?u={$x['userid']}'>" . e($x['name']) . '</a>';
    $far = fn (array $x): string => e(among_block_far($r, $x['home'], $x['lot'], $doors));
    $facts = '';
    foreach (['spouse' => 'Married to', 'sweet' => 'Seen out with', 'parent' => 'Comes after', 'heir' => 'To come after them'] as $k => $word) {
        if (isset($kin[$r[$k]])) {
            $facts .= "<div><dt>{$word}</dt><dd>" . $link($kin[$r[$k]]) . '<small>' . ucfirst($far($kin[$r[$k]])) . '.</small></dd></div>';
        }
    }
    $foe = $kin[$r['rival']] ?? null;
    if ($foe !== null) {
        $t = $db->row('SELECT * FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($r['userid'], $foe['userid']), max($r['userid'], $foe['userid'])]);
        [$won, $lost] = $t === null ? [0, 0] : ((int)$t['a'] === $r['userid'] ? [(int)$t['won_a'], (int)$t['won_b']] : [(int)$t['won_b'], (int)$t['won_a']]);
        $facts .= '<div><dt>' . (($t['kind'] ?? '') === 'feud' ? 'Has a feud with' : 'Not speaking to') . '</dt><dd>' . $link($foe) . '<small>' . ucfirst($far($foe)) . '.' . ($won + $lost > 0 ? " Fights: {$won} won, {$lost} lost." : '') . '</small></dd></div>';
    }
    if ($r['gang'] > 0 && (string)$r['gang_name'] !== '') {
        $facts .= "<div><dt>Runs with</dt><dd><a href='gangs.php?action=view&amp;ID={$r['gang']}'>" . e(resident_plain(text_from_html((string)$r['gang_name']))) . '</a></dd></div>';
    }
    $facts .= '<div><dt>You</dt><dd>' . e(resident_feels($r['standing'])) . '</dd></div>';
    $seen = '';
    foreach ($log as [$at, $text]) {
        $seen .= "<li><time datetime='" . date('c', $at) . "'>" . (date('Y-m-d', $at) === date('Y-m-d', $now) ? '' : date('l ', $at)) . date('g:i a', $at) . '</time><span>' . e(rtrim($text, '. ')) . '.</span></li>';
    }
    $new = among_block_new($r, $came);
    return "<section class='bk-one' id='day'><header>" . art_face_img($r['userid'], 64) . "<div><h4><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a></h4><p>' . among_block_is($r, true) . ". Level {$r['level']}, at " . e(among_block_at($r['home'], $r['lot'])) . ".</p><p class='bk-now'>" . e(among_block_now($r)) . '.'
        . ($new ? " <span class='tag'>New here</span>" : '') . '</p></div></header>' . among_block_clock($r, $log, $now) . '<p>' . among_block_day($r) . "</p><dl class='bk-facts'>{$facts}</dl><h5>Seen lately</h5>"
        . ($seen !== '' ? "<ol class='bk-seen'>{$seen}</ol>" : "<p class='quiet'>" . e(among_block_words()['quiet_day']) . '</p>') . among_block_offer($me, $r, among_block_can($r, $new), $used, $token) . '</section>';
}

/** The one thing there is to do for them now, as a button, or why not. */
function among_block_offer(array $me, array $r, string $can, array $used, string $token): string
{
    $name = e(explode(' ', $r['name'])[0]);
    $why = match (true) {
        $can === '' => among_block_state($r) === 'away' ? "Nobody is in. {$name} is out of town." : "{$name} is asleep. Leave the knocker alone.",
        (int)$me['location'] !== $r['home'] => 'You are not in town yourself. This is what the neighbours write.',
        (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Paying calls will have to wait until you are on your feet and at large.',
        $can === 'tea' && $r['standing'] <= -3 => "{$name} would not open the door to you. It is nothing you said. It is what you did.",
        isset($used[$can]) => $can === 'tea' ? 'You have had your cup of tea for today.' : 'You have sent a pot round today. There is only the one pot.',
        default => '',
    };
    if ($why !== '') {
        return "<p class='bk-not quiet'>{$why}</p>";
    }
    $cost = among_block_pot_cost($me);
    [$button, $note] = $can === 'tea' ? ['Call in for a cup of tea', 'Once a day, one house. It is only tea, but people remember who came.']
        : [['ward' => 'Send a pot of soup to the ward', 'cell' => 'Send a pot of soup to the cells'][among_block_state($r)] ?? 'Take a pot of soup round', "{$cost} energy, once a day. Nobody pays you for it."];
    return "<div class='bk-do'>" . play_form('block.php', 'block', "<button>{$button}</button>", ['do' => $can, 'who' => $r['userid']], '', $token) . "<small>{$note}</small></div>";
}

/** A form of block.php was sent, and its token was good. Returns what play_outcome() made of it, or ''. */
function among_block_post(array $me, array $post): string
{
    $do = in_choice('do', ['move', 'tea', 'pot'], '', $post);
    return $do === '' ? '' : ($do === 'move' ? among_block_moves($me) : among_block_calls($me, $do, in_int('who', 0, $post)));
}

/** The first time a player opens the page the rooms are theirs, in the city they are in by now. From then on the street can know of it. $block: among_me(); returns the same, as it is after. */
function among_block_take(array $me, array $block): array
{
    global $db;
    if ($block['taken'] > 0) {
        return $block;
    }
    $id = (int)$me['userid'];
    $city = (int)$me['location'];
    $db->attempt(function () use ($db, $id, $city): bool {
        $r = $db->row('SELECT `city`, `taken` FROM `v4_among_me` WHERE `userid` = ? FOR UPDATE', [$id]);
        if ($r === null || (int)$r['taken'] > 0) {
            return false;
        }
        if ((int)$r['city'] !== $city && isset(city_names()[$city])) {
            among_settle($id, $city);
        }
        return $db->exec('UPDATE `v4_among_me` SET `taken` = ? WHERE `userid` = ?', [time(), $id]) === 1;
    });
    return among_me($id);
}

/** The player takes rooms in the city they are in. */
function among_block_moves(array $me): string
{
    global $db;
    $id = (int)$me['userid'];
    $city = (int)$me['location'];
    if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0 || !isset(city_names()[$city])) {
        return play_outcome('info', 'Not from here', 'You cannot look at rooms until you are on your feet, at large, and in a city.');
    }
    among_me($id);
    $done = $db->attempt(function () use ($db, $id, $city): bool {
        $r = $db->row('SELECT `city`, `moved` FROM `v4_among_me` WHERE `userid` = ? FOR UPDATE', [$id]);
        if ($r === null || (int)$r['city'] === $city || (int)$r['moved'] > time() - MCC_BLOCK_MOVE) {
            return false;
        }
        among_settle($id, $city);
        $db->exec('UPDATE `v4_among_me` SET `taken` = ? WHERE `userid` = ?', [time(), $id]);
        return true;
    });
    $at = among_me($id);
    return $done ? play_outcome('win', 'You have moved', 'One bag, two trips. You are at ' . e(among_block_at($city, among_block_door($at))) . ' now, and somebody across the way has already seen your curtains.')
        : play_outcome('info', 'You are staying put', 'Rooms are let by the week, and you live in one city at a time.');
}

/** A cup of tea, or a pot of soup. Everything is read again here: who lives there, whether they are in, and whose hands have done it today. */
function among_block_calls(array $me, string $do, int $who): string
{
    global $db;
    $id = (int)$me['userid'];
    $w = among_block_words();
    $now = time();
    $out = among_alone(function () use ($db, $me, $id, $do, $who, $w, $now): string {
        $block = among_me($id);
        $r = among_block_people($id, $block)[$who] ?? null;
        if ($r === null) {
            return play_outcome('info', 'Not on this block', 'They do not live here. Perhaps they did.');
        }
        $new = among_block_new($r, [$who => (int)$db->value("SELECT MAX(`at`) FROM `v4_among_news` WHERE `userid` = ? AND `at` > ? AND `resident` = ? AND `kind` = 'came'", [$id, max($block['moved'], $now - MCC_BLOCK_NEW), $who], 0)]);
        $name = explode(' ', $r['name'])[0];
        if ((int)$me['location'] !== $r['home'] || (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 || among_block_can($r, $new) !== $do) {
            return play_outcome('info', 'Not now', e("It is not the moment. {$name}: " . lcfirst(among_block_now($r)) . '.'));
        }
        if ($do === 'tea' && $r['standing'] <= -3) {
            return play_outcome('lose', 'The door stays shut', e("{$name} looks at you through the letterbox until you go away."));
        }
        if (among_hand_used($id, $do)) {
            return play_outcome('info', 'That was it for today', $do === 'tea' ? 'You have had your cup of tea for today.' : 'You have sent a pot round today. There is only the one pot.');
        }
        $why = ['ward' => 'hospital', 'cell' => 'jail'][among_block_state($r)] ?? 'new';
        $cost = $do === 'pot' ? among_block_pot_cost($me) : 0;
        $by = max(0, min($do === 'tea' ? 1 : 2, ($do === 'tea' ? MCC_BLOCK_TEA_TOP : MCC_BLOCK_POT_TOP) - $r['standing']));
        $ok = $db->attempt(function () use ($db, $id, $do, $who, $w, $why, $cost, $by): bool {
            if (($cost > 0 && !bar_spend($id, 'energy', $cost)) || !among_hand_take($id, $do)) {
                return false;
            }
            if ($do === 'pot' && $db->value('SELECT 1 FROM `v4_among_memory` WHERE `resident` = ? AND `userid` = ? AND `trouble` > 0 LIMIT 1', [$who, $id]) === null) {
                among_remember($who, $id, 'pot', 1, $w['pot_mine'][$why], '', 0, $by);
            } else {
                resident_bond($who, $id, $by, 'gift');                   // what they remember of real trouble is not to be written over with soup
            }
            return true;
        });
        if (!$ok) {
            return play_outcome('info', 'You are too tired to cook', "A pot of soup takes {$cost} energy.");
        }
        if ($do === 'pot') {
            return play_outcome('win', 'A pot of soup', e(among_block_pick($w['pot'][$why], "pot {$who} {$id}", ['{name}' => $name])), ['energy' => -$cost]);
        }
        return play_outcome('win', 'A cup of tea', e(among_block_pick($r['standing'] >= MCC_BLOCK_TEA_TOP ? $w['tea_known'] : $w['tea'][$r['temper']] ?? $w['tea']['kind'], "tea {$who} {$id}", ['{name}' => $name]) . ' ' . among_block_drop($r, $id)));
    });
    return $out ?? play_outcome('info', 'Not now', 'Somebody else is at the door. Try again in a moment.');
}

/** Something true that somebody lets drop over a cup of tea. Plain text. */
function among_block_drop(array $r, int $player): string
{
    $w = among_block_words()['drop'];
    $of = ['starts' => ['{hour}' => ($r['starts'] % 12 ?: 12) . ($r['starts'] < 12 ? ' am' : ' pm')]];
    $r['rival'] > 0 && (string)$r['rival_name'] !== '' && $of['rival'] = ['{other}' => resident_plain((string)$r['rival_name'])];
    $r['spouse'] > 0 && (string)$r['spouse_name'] !== '' && $of['married'] = ['{other}' => explode(' ', resident_plain((string)$r['spouse_name']))[0]];
    $r['firm'] > 0 && $of['firm'] = ['{firm}' => resident_plain((string)$r['firm_name'])];
    $key = array_keys($of)[hexdec(substr(hash('sha256', date('Y-m-d') . "drop {$r['userid']} {$player}"), 0, 6)) % count($of)];
    return explode(' ', $r['name'])[0] . ' ' . lcfirst(among_block_pick($w[$key], "said {$r['userid']} {$player}", $of[$key]));
}

/** The whole page. $block: among_me(). */
function among_block_page(array $me, array $block, string $token): string
{
    global $db;
    $id = (int)$me['userid'];
    $now = time();
    $block['next'] > 0 || among_wake($id);                               // whoever was away is looked after again from now on
    $people = among_block_people($id, $block);
    $real = among_block_players($id, $block);
    $news = $db->all('SELECT * FROM `v4_among_news` WHERE `userid` = ? AND `at` > ? ORDER BY `at` DESC, `id` DESC LIMIT 60', [$id, max($block['moved'] - 1, $now - MCC_BLOCK_NEWS)]);
    $came = [];
    foreach ($news as $n) {
        $n['kind'] !== 'came' || $came[(int)$n['resident']] ??= (int)$n['at'];
    }
    $who = in_int('who', in_int('who', 0, $_POST), $_GET);
    $one = $people[$who] ?? null;
    $need = $one !== null ? [$one['rival'], $one['spouse'], $one['sweet'], $one['parent'], $one['heir']] : [];
    $kin = $people + among_people(array_diff($need, array_keys($people)));
    $kin = array_filter($kin, fn (array $r): bool => (int)$r['state'] === 1);
    $doors = array_values(array_unique(array_column($people, 'lot')));
    $used = array_flip(array_column($db->all('SELECT `what` FROM `v4_among_hand` WHERE `day` = ? AND `what` IN (\'tea\', \'pot\') AND `userid` = ?', [date('Y-m-d'), $id]), 'what'));

    people_prime([...array_keys($real), ...array_keys($people)]);
    $long = intdiv(MCC_AMONG_LOTS, MCC_AMONG_STREETS);
    $city = text_show(text_from_html(city_name($block['city'])));
    $up = count(array_filter($people, fn (array $r): bool => among_block_state($r) === 'up'));
    $n = count($people);
    $where = among_address($block['city'], among_block_door($block));
    $out = "<div class='bk'><header class='bk-top'><h4>" . e($where['street']) . "</h4><p>{$city}. You are at number {$where['no']}" . ($block['wide'] > $long ? ', and in a place this size the next street counts as next door' : '') . ". It is " . date('g:i a', $now) . '. '
        . ($n === 0 ? 'Every other door is empty.' : ($up === 0 ? 'Nobody else is up.' : ($up === $n ? 'Everybody is up.' : "{$up} of " . $n . ' neighbours ' . ($up === 1 ? 'is' : 'are') . ' up.'))) . ' ' . e(among_block_words()['hours'][art_hour($now)]) . '</p></header>';
    $out .= among_block_street($me, $block, $people, $real, $who);
    $out .= "<p class='bk-key'><span class='k-up'>Up</span><span class='k-bed'>In bed</span><span class='k-away'>Out of town</span><span class='k-cell'>In a cell</span><span class='k-ward'>On the ward</span><span class='k-real'>A player</span></p>";
    if ($one !== null) {
        $out .= among_block_one($me, $one, $people, $kin, $doors, $came, $used, $token);
    }
    if ($real) {
        $out .= "<section><h4>Real people on this street</h4><ul class='people'>";
        foreach ($real as $u) {
            $out .= people_row($u, 'Level ' . (int)$u['level'] . '. Has rooms at ' . e(among_block_at($block['city'], $u['door'])) . '.', people_status(['hospital' => 0, 'jail' => 0] + $u));
        }
        $out .= '</ul></section>';
    }
    $lines = '';
    foreach (array_slice($news, 0, 8) as $l) {
        $lines .= "<li class='n-" . e($l['kind']) . "'>" . talk_when((int)$l['at']) . "<span><a href='viewuser.php?u={$l['resident']}'>" . e($l['text']) . '</a></span></li>';
    }
    $out .= '<section><h4>New here, and gone</h4>' . ($lines !== '' ? "<ol class='bk-seen'>{$lines}</ol>" : "<p class='quiet'>" . e(among_block_words()['nobody_moved']) . '</p>') . '</section>';
    if ($n > 0) {
        $out .= among_block_silent($people, $doors);
        $out .= "<section><h4>Who lives here</h4><p class='quiet'>Residents: characters played by the computer. Tap a window or a name's day to see how they spend it.</p><ul class='people bk-list'>";
        foreach ($people as $r) {
            $out .= people_row(['user_level' => 0] + $r, ($block['wide'] > $long ? e(among_block_at($r['home'], $r['lot'])) : 'No ' . among_address($r['home'], $r['lot'])['no']) . '. ' . among_block_is($r) . '. ' . e(among_block_now($r)) . '.' . (among_block_new($r, $came) ? ' <b>New here.</b>' : ''),
                "<a class='btn ghost' href='block.php?who={$r['userid']}#day' aria-label='" . e("The day of {$r['name']}") . "'>Day</a>");
        }
        $out .= '</ul></section>';
    }
    return $out . among_block_letting($me, $block, $token) . "<p class='quiet'>Other players with rooms on this street can see that you live here. Not while there is a price on you, or while you lie low.</p></div>";
}

/** Who is not on speaking terms: two who both live here first, then those who will not speak to this player. Whom they cannot stand elsewhere is in their day. */
function among_block_silent(array $people, array $doors): string
{
    $rows = [[], []];
    $said = [];
    $link = fn (array $x): string => "<a href='viewuser.php?u={$x['userid']}'>" . e($x['name']) . '</a>';
    foreach ($people as $id => $r) {
        if ($r['standing'] <= -3) {
            $rows[1][] = $link($r) . ' is not speaking to you.';
        }
        $foe = $people[$r['rival']] ?? null;
        if ($foe === null || isset($said["{$foe['userid']}-{$id}"])) {
            continue;
        }
        $said["{$id}-{$foe['userid']}"] = true;
        $both = $foe['rival'] === $id;
        $far = among_block_far($r, $foe['home'], $foe['lot'], $doors);
        $far = !str_starts_with($far, 'at ') ? '. ' . e(ucfirst($far)) . '.' : ($both ? '.' : ', ' . e($far) . '.');
        $rows[0][] = $link($r) . ($both ? ' and ' . $link($foe) . ' do not speak' : ' does not speak to ' . $link($foe)) . $far;
    }
    $all = array_slice(array_merge(...$rows), 0, 4);
    return $all ? "<section><h4>Not on speaking terms</h4><ul class='bk-silent'><li>" . implode('</li><li>', $all) . '</li></ul></section>' : '';
}

/** Rooms in the city the player is in, if that is another one. */
function among_block_letting(array $me, array $block, string $token): string
{
    $city = (int)$me['location'];
    if ($city === $block['city'] || !isset(city_names()[$city])) {
        return '';
    }
    $name = text_show(text_from_html(city_name($city)));
    $wait = $block['moved'] + MCC_BLOCK_MOVE - time();
    return "<section><h4>Rooms in {$name}</h4>" . ($wait > 0 ? "<p class='quiet'>Rooms are let by the week. You can take some here in " . fair_left($wait) . '.</p>'
        : "<p>You could live here instead. It costs nothing, you will not know a soul, and you may move again in a week.</p><div class='bk-do'>" . play_form('block.php', 'block', '<button>Take rooms here</button>', ['do' => 'move'], '', $token) . '</div>') . '</section>';
}

/* ---- new and gone ---- */

/** The block with about as many people on it as it is meant to have, when there are far too many or too few. Their own door stays inside it. True when it was changed. */
function among_block_fit(array &$block, int $n): bool
{
    global $db;
    [$few, $many] = MCC_BLOCK_ROOM;
    $wide = max(1, min(MCC_AMONG_LOTS, (int)round($block['wide'] * MCC_AMONG_BLOCK / max(1, $n))));
    if (($n >= $few && $n <= $many) || ($n < $few && $block['wide'] >= MCC_AMONG_LOTS) || $wide === $block['wide']) {
        return false;
    }
    $long = intdiv(MCC_AMONG_LOTS, MCC_AMONG_STREETS);
    $door = among_block_door($block);
    [$from, $room] = $wide <= $long ? [$door - $door % $long, $long] : [0, MCC_AMONG_LOTS];         // on one street, if that will do
    $lot = max($from, min($from + $room - $wide, $door - crc32("door {$block['userid']}") % $wide));
    $db->exec('UPDATE `v4_among_me` SET `lot` = ?, `wide` = ? WHERE `userid` = ? AND `lot` = ? AND `wide` = ?', [$lot, $wide, $block['userid'], $block['lot'], $block['wide']]);
    [$block['lot'], $block['wide']] = [$lot, $wide];
    return true;
}

/** Their time has come round (among_on_turn): who has come and who has gone since the last time, into v4_among_news. */
function among_block_turn(int $player, int $now): void
{
    global $db;
    $block = among_me($player);
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE ' . among_block_sql($block), [], 0);
    $fit = among_block_fit($block, $n);
    $here = [];
    foreach ($db->all('SELECT `r`.`userid`, `r`.`lot`, `r`.`home`, `r`.`came`, `u`.`username`, `u`.`jail`, `u`.`hospital`, `u`.`location`, `l`.`spouse`, `l`.`wed`, `m`.`username` AS `spouse_name` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` LEFT JOIN `users` AS `m` ON `m`.`userid` = `l`.`spouse` WHERE ' . among_block_sql($block) . ' ORDER BY `r`.`lot`, `r`.`userid` LIMIT 60') as $r) {
        $here[(int)$r['userid']] = $r;
    }
    $was = $block['seen'];
    $say = [];
    if ($block['at'] > 0 && !$fit) {
        $said = [];
        foreach ($db->all("SELECT `resident`, `kind` FROM `v4_among_news` WHERE `userid` = ? AND `at` > ? AND `kind` IN ('cell', 'out') ORDER BY `id`", [$player, max($block['moved'] - 1, $now - 3 * 86400)]) as $l) {
            $said[(int)$l['resident']] = $l['kind'];
        }
        foreach ($here as $id => $r) {
            $name = resident_plain((string)$r['username']);
            $wed = (int)$r['spouse'] > 0 && (int)$r['wed'] > $block['at'];
            $no = 'number ' . among_address($block['city'], (int)$r['lot'])['no'];
            if (!isset($was[$id])) {
                $say[] = [$id, 'came', "{$name} has moved in at {$no}" . ($wed ? ', having married ' . resident_plain((string)$r['spouse_name']) : ((int)$r['came'] > $block['at'] ? ', off the train with one bag' : ''))];
            } elseif ($wed && !(isset($here[(int)$r['spouse']]) && isset($was[(int)$r['spouse']]) && (int)$r['spouse'] < $id)) {        // the two of them, once
                $say[] = [$id, 'wed', "{$name} has married " . resident_plain((string)$r['spouse_name'])];
            }
            if ((int)$r['jail'] > 0 && ($said[$id] ?? '') !== 'cell') {
                $say[] = [$id, 'cell', "{$name} is in a cell"];
            } elseif ((int)$r['jail'] === 0 && ($said[$id] ?? '') === 'cell') {
                $say[] = [$id, 'out', "{$name} is out" . ((int)$r['hospital'] === 0 && (int)$r['location'] === (int)$r['home'] ? ", and back at {$no}" : '')];
            }
        }
        $gone = array_values(array_diff(array_map('intval', array_keys($was)), array_keys($here)));
        foreach ($gone ? $db->all('SELECT `r`.`userid`, `r`.`home`, `r`.`lot`, `r`.`state`, `l`.`spouse`, `l`.`wed`, `m`.`username` AS `spouse_name` FROM `v4_residents` AS `r` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` LEFT JOIN `users` AS `m` ON `m`.`userid` = `l`.`spouse`
            WHERE `r`.`userid` IN (' . implode(', ', array_slice($gone, 0, 60)) . ')') : [] as $r) {
            $name = (string)$was[$r['userid']];
            $say[] = [(int)$r['userid'], 'went', $name . match (true) {
                (int)$r['state'] === 2 => ' has hung up their coat for good, and the room is to let',
                (int)$r['state'] !== 1 => ' has left the city, and not said for where',
                default => ' has moved to ' . among_block_at((int)$r['home'], (int)$r['lot'], $block['city']) . ((int)$r['spouse'] > 0 && (int)$r['wed'] > $block['at'] ? ', having married ' . resident_plain((string)$r['spouse_name']) : ''),
            }];
        }
    }
    $rows = [];
    foreach (array_slice($say, 0, 40) as [$id, $kind, $text]) {
        array_push($rows, $player, $id, $kind, substr($text, 0, 200), $now);
    }
    $seen = living_pack(array_map(fn (array $r): string => resident_plain((string)$r['username']), $here));
    $db->transaction(function () use ($db, $rows, $seen, $now, $player, $block): void {
        // only if it is still the block that was looked at: they may have moved in the meantime
        if ($db->exec('UPDATE `v4_among_me` SET `seen` = ?, `at` = ? WHERE `userid` = ? AND `city` = ? AND `lot` = ? AND `wide` = ? AND `at` = ?', [$seen, $now, $player, $block['city'], $block['lot'], $block['wide'], $block['at']]) === 1 && $rows) {
            $db->run('INSERT INTO `v4_among_news` (`userid`, `resident`, `kind`, `text`, `at`) VALUES ' . implode(', ', array_fill(0, intdiv(count($rows), 5), '(?, ?, ?, ?, ?)')), $rows);
        }
    });
}
among_on_turn('block', among_block_turn(...));
