<?php
declare(strict_types=1);

/**
 * The story: ten chapters in two acts, played by using the real game. A chapter is a scene, one or two things to go
 * and do, and a reward; at three points it ends in a choice that later scenes and rewards remember.
 *
 * This file holds the rules and the figures. The words and the drawings are in engine/story/.
 *
 * What a chapter asks for is written as a short code: 'crimes:3' is three more of a counter from engine/Progress.php,
 * counted from the moment the chapter began, so somebody who has played for years does not finish the story in a
 * minute. Words without a number ('gang', 'bank') are facts about the player: those already true count at once, since
 * making a player do them again would be drudgery. A list inside the list is a choice of ways: any one will do.
 *
 * A game may lack what a chapter wants (no courses written, nobody to fight). story_ways() swaps in something that
 * can be done, and swaps back if the real thing appears.
 */
const MCC_STORY = [
    1 => ['title' => 'The Last Train In', 'who' => 'mags', 'asks' => [['crimes:3']], 'pays' => ['money' => 300, 'exp' => 8], 'go' => 'Take the room key'],
    2 => ['title' => 'The Lodger\'s Hat', 'who' => 'mags', 'asks' => [['gym:15']], 'pays' => ['money' => 500, 'exp' => 20], 'go' => 'Hang up the gloves'],
    3 => ['title' => 'Twice Finch', 'who' => 'finch', 'asks' => [['gear']], 'pays' => ['money' => 500, 'exp' => 30], 'pick' => 'finch',
        'picks' => ['kept' => ['say' => 'Say nobody was here', 'note' => 'You kept Finch\'s secret.', 'pays' => ['crystals' => 2]], 'told' => ['say' => 'Tell Mags everything', 'note' => 'You told Mags about Finch.', 'pays' => ['money' => 500]]]],
    4 => ['title' => 'A Question in an Alley', 'who' => 'calloway', 'asks' => [['fights_won:1']], 'pays' => ['money' => 1200, 'exp' => 60, 'crystals' => 1], 'go' => 'Let them talk'],
    5 => ['title' => 'A Good Table', 'who' => 'crane', 'asks' => [['level:5'], ['crimes:8']], 'pays' => ['money' => 2500, 'exp' => 150, 'crystals' => 2], 'pick' => 'crane',
        'picks' => ['took' => ['say' => 'Take the envelope', 'note' => 'You took Crane\'s money.', 'pays' => ['money' => 3000]], 'refused' => ['say' => 'Push it back across the table', 'note' => 'You turned Crane down.', 'pays' => ['crystals' => 4]]]],
    6 => ['title' => 'An Inch to the Left', 'who' => 'mags', 'asks' => [['bank'], ['crimes:8']], 'pays' => ['money' => 4000, 'exp' => 300, 'crystals' => 2], 'go' => 'Pocket the new key'],
    7 => ['title' => 'Evening Class', 'who' => 'calloway', 'asks' => [['enrol'], ['gym:20']], 'pays' => ['money' => 5000, 'exp' => 450, 'crystals' => 2], 'go' => 'Turn to page one'],
    8 => ['title' => 'Down the Line', 'who' => 'finch', 'asks' => [['travel']], 'pays' => ['money' => 6000, 'exp' => 600, 'crystals' => 3], 'go' => 'Remember the address'],
    9 => ['title' => 'People You Can Call', 'who' => 'mags', 'asks' => [['gang', 'fights_won:3'], ['course']], 'pays' => ['money' => 9000, 'exp' => 900, 'crystals' => 3], 'go' => 'Set the night'],
    10 => ['title' => 'The Harbour Books', 'who' => 'crane', 'asks' => [['heists:1', 'crimes:20']], 'pays' => ['money' => 20000, 'exp' => 2000, 'crystals' => 5], 'pick' => 'end',
        'picks' => ['burn' => ['say' => 'Burn them', 'note' => 'You burned the books.', 'pays' => ['crystals' => 15]], 'give' => ['say' => 'Give them to Calloway', 'note' => 'You gave the books to Calloway.', 'pays' => ['exp' => 2500]],
            'keep' => ['say' => 'Keep them', 'note' => 'You kept the books.', 'pays' => ['money' => 25000]]]],
];
const MCC_STORY_ACTS = [1 => 'Act one: Other people\'s change', 6 => 'Act two: Crane\'s city'];
/** The people in it: name, and the number their face is drawn from (engine/Art.php). */
const MCC_STORY_CAST = ['mags' => ['Mags Dunmore', 'soul:mags'], 'finch' => ['Tobias "Twice" Finch', 9023], 'crane' => ['Aldous Crane', 9045], 'calloway' => ['Inspector Calloway', 9067]];

/** What a counter reads now, kept beside a chapter so progress is measured from its start. */
function story_base(array $ir): string
{
    return json_encode(array_filter(progress_all((int)$ir['userid'])) + ['location' => (int)$ir['location']]);
}

/** The player's row in the story, begun on first asking. */
function story_row(array $ir): array
{
    global $db;
    $id = (int)$ir['userid'];
    $r = $db->row('SELECT *, EXISTS (SELECT 1 FROM `crimes`) AS `any_crimes` FROM `v4_story` WHERE `userid` = ?', [$id]);
    if ($r !== null) {
        $any = (int)$r['any_crimes'] === 1;
        once('any_crimes', fn () => $any);
        unset($r['any_crimes']);
    }
    if ($r === null) {
        $db->run('INSERT IGNORE INTO `v4_story` (`userid`, `chapter`, `began`, `base`) VALUES (?, 1, ?, ?)', [$id, time(), story_base($ir)]);
        $r = $db->row('SELECT * FROM `v4_story` WHERE `userid` = ?', [$id]);
    }
    $r['chapter'] = (int)$r['chapter'];
    $r['base'] = json_decode((string)$r['base'], true) ?: [];
    $r['choices'] = json_decode((string)$r['choices'], true) ?: [];
    return $r;
}

/** Can this game, as it stands, give the player what a code asks for? */
function story_possible(string $code, array $ir): bool
{
    global $db;
    [$what] = explode(':', $code);
    $id = (int)$ir['userid'];
    return match ($what) {
        'crimes' => once('any_crimes', fn () => $db->value('SELECT 1 FROM `crimes` LIMIT 1') !== null),
        'gear' => $db->value('SELECT 1 FROM `items` AS `i` INNER JOIN `shopitems` AS `s` ON `s`.`sitemITEMID` = `i`.`itmid` WHERE `i`.`weapon` > 0 AND `i`.`itmbuyable` = 1 LIMIT 1') !== null,
        'enrol', 'course' => $db->value('SELECT 1 FROM `courses` LIMIT 1') !== null,
        'travel' => $db->value('SELECT 1 FROM `cities` WHERE `cityid` <> ? AND `cityminlevel` <= ? LIMIT 1', [(int)$ir['location'], (int)$ir['level']]) !== null,
        'heists' => is_file(dirname(__DIR__, 2) . '/heist.php'),
        // somebody to fight: a challenge bot in a city this player can reach, or another player who has been about this week
        'fights_won' => $db->value('SELECT 1 FROM `challengebots` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`cb_npcid` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `c`.`cityminlevel` <= ? LIMIT 1', [(int)$ir['level']]) !== null
            || $db->value('SELECT 1 FROM `users` WHERE `userid` <> ? AND `user_level` > 0 AND `laston` > ?' . cast_not_sql('`userid`') . ' LIMIT 1', [$id, time() - 7 * 86400]) !== null,
        default => true,
    };
}

/** What stands in for a code the game cannot offer. Training is always possible. */
const MCC_STORY_INSTEAD = ['crimes' => 'gym:15', 'gear' => 'gym:15', 'fights_won' => 'gym:25', 'enrol' => 'gym:15', 'course' => 'crimes:10', 'travel' => 'crimes:8', 'heists' => 'crimes:20'];

/** The ways to meet one of a chapter's demands in this game: the written ones that are possible, or a stand-in. */
function story_ways(array $codes, array $ir): array
{
    $can = array_values(array_filter($codes, fn ($c) => story_possible($c, $ir)));
    if (!$can) {
        $stand = MCC_STORY_INSTEAD[explode(':', $codes[0])[0]];
        $can = [story_possible($stand, $ir) ? $stand : 'gym:20'];
    }
    return $can;
}

/** How a player stands on one code: ['text', 'href', 'have', 'need', 'done']. $now is progress_all(). */
function story_measure(string $code, array $ir, array $row, array $now): array
{
    global $db;
    [$what, $n] = explode(':', $code) + [1 => '1'];
    $n = (int)$n;
    $id = (int)$ir['userid'];
    $fact = fn (string $text, string $href, bool $done): array => ['text' => $text, 'href' => $href, 'have' => $done ? 1 : 0, 'need' => 1, 'done' => $done];
    switch ($what) {
        case 'gear':
            return $fact('Buy a weapon and equip it', 'shops.php', (int)$ir['equip_primary'] > 0 || (int)$ir['equip_secondary'] > 0);
        case 'level':
            return ['text' => "Reach level {$n}", 'href' => 'criminal.php', 'have' => min($n, (int)$ir['level']), 'need' => $n, 'done' => (int)$ir['level'] >= $n];
        case 'bank':
            return $fact('Open an account at the City Bank', 'bank.php', (int)$ir['bankmoney'] >= 0);
        case 'enrol':
        case 'course':
            $done = $db->value('SELECT 1 FROM `coursesdone` WHERE `userid` = ? LIMIT 1', [$id]) !== null;
            return $what === 'enrol' ? $fact('Start a course at the school', 'education.php', $done || (int)$ir['course'] > 0) : $fact('Finish a course', 'education.php', $done);
        case 'travel':
            return $fact('Travel to another city', 'monorail.php', (int)$ir['location'] !== (int)($row['base']['location'] ?? 0));
        case 'gang':
            return $fact('Join a gang, or found one', 'gangcentral.php', (int)$ir['gang'] > 0);
    }
    $have = max(0, min($n, ($now[$what] ?? 0) - (int)($row['base'][$what] ?? 0)));
    [$text, $href] = match ($what) {
        'crimes' => ["Pull off {$n} crimes", 'criminal.php'],
        'gym' => ["Train {$n} times", 'gym.php'],
        'fights_won' => [$n === 1 ? 'Win a fight' : "Win {$n} fights", 'battletent.php'],
        'heists' => ['Pull off a heist', 'heist.php'],
    };
    return ['text' => $text, 'href' => $href, 'have' => $have, 'need' => $n, 'done' => $have >= $n];
}

/** The chapter a player is on, or null when the story is finished: ['n', 'row', 'asks' => [[ways measured]...], 'done' => bool]. */
function story_now(array $ir, ?array $now = null): ?array
{
    $row = story_row($ir);
    if ((int)$row['finished'] > 0 || !isset(MCC_STORY[$row['chapter']])) {
        return null;
    }
    $now ??= progress_all((int)$ir['userid']);
    $asks = [];
    foreach (MCC_STORY[$row['chapter']]['asks'] as $codes) {
        $asks[] = array_map(fn ($c) => story_measure($c, $ir, $row, $now), story_ways($codes, $ir));
    }
    $met = fn (array $ways): bool => (bool)array_filter($ways, fn ($w) => $w['done']);
    return ['n' => $row['chapter'], 'row' => $row, 'asks' => $asks, 'done' => count(array_filter($asks, $met)) === count($asks)];
}

/** What finishing a chapter pays, with what the choice adds. */
function story_pay(int $n, string $pick = ''): array
{
    $pay = MCC_STORY[$n]['pays'] + ['crystals' => 0];
    foreach (MCC_STORY[$n]['picks'][$pick]['pays'] ?? [] as $what => $more) {
        $pay[$what] += $more;
    }
    return $pay;
}

/** Close a chapter, once. Returns what was paid, or a string saying why not. */
function story_finish(array $ir, int $n, string $pick): array|string
{
    global $db;
    $id = (int)$ir['userid'];
    $ch = MCC_STORY[$n] ?? null;
    if ($ch === null || (isset($ch['picks']) ? !isset($ch['picks'][$pick]) : $pick !== '')) {
        return isset($ch['picks']) ? 'You have to choose.' : 'There is no such chapter.';
    }
    $paid = 'That chapter is already closed.';
    $db->attempt(function () use ($db, $ir, $id, $n, $ch, $pick, &$paid) {
        // the player's place in the story is the lock: a second request waits here, then finds the page turned
        if ((int)$db->value('SELECT `chapter` FROM `v4_story` WHERE `userid` = ? AND `finished` = 0 FOR UPDATE', [$id]) !== $n) {
            return false;
        }
        $at = story_now($ir);
        if ($at === null || !$at['done']) {
            $paid = 'There is something left to do first.';
            return false;
        }
        $choices = $at['row']['choices'] + ($pick !== '' ? [$ch['pick'] => $pick] : []);
        $last = $n === count(MCC_STORY);
        $db->exec('UPDATE `v4_story` SET `chapter` = ?, `began` = ?, `base` = ?, `choices` = ?, `finished` = ? WHERE `userid` = ?',
            [$last ? $n : $n + 1, time(), story_base($ir), json_encode($choices), $last ? time() : 0, $id]);
        $paid = story_pay($n, $pick);
        wallet_give($id, 'money', $paid['money']);
        wallet_give($id, 'crystals', $paid['crystals']);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$paid['exp'], $id]);
        return true;
    });
    if (is_array($paid)) {
        echoes_forget($id);
        progress_add($id, 'story');
        if ($n === count(MCC_STORY)) {
            wire_post('crime', $id, 'walked out of the harbour office with Aldous Crane\'s books');
        }
    }
    return $paid;
}

/** Somebody in the story: a face of the city's own, or the one they have when they are met in it. */
function story_face(string $who, int $size): string
{
    $face = MCC_STORY_CAST[$who][1];
    return is_int($face) ? art_face_img($face, $size) : souls_face(substr($face, 5), $size);
}

/** One demand on the slip: its ways, joined by "or", each with a tick or a count. */
function story_asks_html(array $asks): string
{
    $out = "<ul class='st-asks'>";
    foreach ($asks as $ways) {
        $done = array_values(array_filter($ways, fn ($w) => $w['done']));
        $out .= '<li' . ($done ? " class='done'" : '') . '>' . ($done ? ui_icon('check', 20) : "<i class='st-box'></i>") . '<div>';
        foreach ($done ? [$done[0]] : $ways as $i => $w) {
            $out .= ($i ? '<span class="st-or">or</span>' : '') . ($w['done'] ? '<s>' . $w['text'] . '</s><span class="sr"> (done)</span>' : "<a href='{$w['href']}'>{$w['text']}</a>" . ($w['need'] > 1 ? "<small>{$w['have']} of {$w['need']}</small>" : ''));
        }
        $out .= '</div></li>';
    }
    return $out . '</ul>';
}

/** The story on the dashboard: a small card with the chapter and what is next, or nothing once it is finished. */
function story_home(array $ir): string
{
    $at = story_now($ir, once('progress_home', fn (): array => progress_all((int)$ir['userid'])));
    if ($at === null) {
        return '';
    }
    $ch = MCC_STORY[$at['n']];
    $lines = '';
    foreach ($at['asks'] as $ways) {
        $best = $ways[0];
        foreach ($ways as $w) {
            $best = $w['done'] ? $w : $best;
        }
        $pc = (int)floor($best['have'] / max(1, $best['need']) * 100);
        $lines .= "<div style='margin-top:10px'><div style='display:flex;justify-content:space-between;gap:12px;margin-bottom:5px'>" . ($best['done'] ? "<span>{$best['text']}</span>" : "<a href='{$best['href']}'>{$best['text']}</a>")
            . "<small>" . ($best['done'] ? 'Done' : "{$best['have']} of {$best['need']}") . "</small></div><span class='bar'><i style='--v:{$pc}%'></i></span></div>";
    }
    return "<section class='box story-card'><div style='display:flex;gap:14px;align-items:center'>" . story_face($ch['who'], 52) . '<div><small>Story, chapter ' . $at['n'] . ' of ' . count(MCC_STORY) . "</small><h4 style='margin:2px 0 0'>{$ch['title']}</h4></div></div>{$lines}"
        . "<a class='btn" . ($at['done'] ? '' : ' ghost') . "' style='margin-top:14px' href='story.php'>" . ($at['done'] ? (isset($ch['picks']) ? 'Make your choice' : 'Finish the chapter') : 'Read the scene') . '</a></section>';
}
