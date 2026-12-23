<?php
declare(strict_types=1);

/**
 * LMCodes: who is at the door. A deed can say whom it was done to, and then it is they who turn up, with their own name and face, and nobody made up:
 *   con:gant:proud:       one of the twelve marks, how it ended, and h if it was in disguise   engine/con/marks.php
 *   yard:marlow           a prisoner who was got out, while they are still out                 engine/yard/folk.php
 *   home:doctor:Lovell    whoever lives where the player broke in                              engine/prowl/homes.php
 *   res:123               one of the residents, marked as one
 * A real player is never any of these. No words are ever put in a real player's mouth: a caller may talk about one, and that is all.
 *
 * Which scene it is: one that knows this person comes first, then one about the same kind of thing, and when all of those have been heard, a second
 * visit from whoever came longest ago (engine/living/again.php). The same words come round again only after MCC_GUEST_AGAIN days, and if there is
 * nothing to say nobody comes.
 */
const MCC_GUEST_KIN = ['conned' => 'robbed', 'house' => 'robbed', 'chase' => 'robbed', 'car' => 'robbed', 'sprung' => 'helped'];   // whose scenes will do when there are none of its own
const MCC_GUEST_SECOND = 7;                // days before somebody comes a second time
const MCC_GUEST_AGAIN = 90;                // ...and before the same words are said again
const MCC_GUEST_OUT = 7 * 86400;           // how long a prisoner stays out: MCC_SPRING_OUT
const MCC_GUEST_YARD = [1, 5];             // so they come within these days
const MCC_GUEST_TITLES = ['Mr', 'Mr.', 'Mrs', 'Mrs.', 'Miss', 'Ms', 'Dr', 'Dr.', 'Sir', 'Sister', 'Madame', 'Captain', 'Colonel', 'Granny', 'The', 'Nurse', 'Brother', 'Dona', 'old'];

/** Somebody by the key a deed gives: ['name' => in full, 'short' => what they are called, 'say' => what they are to the player], or null if there is no such person. */
function guest_of(string $whom): ?array
{
    [$kind, $a, $b, $c] = array_pad(explode(':', $whom), 4, '');
    switch ($kind) {
        case 'con':
            $m = function_exists('con_mark') ? con_mark($a, $c === 'h') : null;
            return $m === null ? null : ['name' => $m['name'], 'short' => $m['short'], 'say' => in_array($b, ['proud', 'sent'], true) ? 'You took their money, and they know' : 'You took their money, and they do not know'];
        case 'yard':
            $p = function_exists('yard_person') ? yard_person($a) : null;
            return $p === null ? null : ['name' => $p['name'], 'short' => guest_short($p['name']), 'say' => 'You got them out of Blackmoor'];
        case 'home':
            $p = function_exists('prowl_book') ? (prowl_book()[$a]['people'][0]['name'] ?? null) : null;
            return $p === null || $b === '' ? null : ['name' => strtr($p, ['{s}' => $b]), 'short' => strtr($p, ['{s}' => $b]), 'say' => 'You have been in their house'];
        case 'res':
            return (int)$a < 1 ? null : ['name' => $b, 'short' => guest_short($b), 'say' => 'A resident: the city plays them'];
    }
    return null;
}

/** What somebody is called to their face: Ada, but Mrs Vetch. */
function guest_short(string $name): string
{
    $first = (string)strtok($name, ' ');
    return in_array($first, MCC_GUEST_TITLES, true) ? $name : $first;
}

/** Their picture. */
function guest_face(array $c, int $size): string
{
    [$kind, $a, $b, $d] = array_pad(explode(':', (string)($c['who'] ?? '')), 4, '');
    return match (true) {
        $kind === 'con' && guest_of($c['who']) !== null => con_face($a, $size, $d === 'h', in_array($b, ['proud', 'sent'], true) ? 'sore' : 'plain'),
        $kind === 'yard' && guest_of($c['who']) !== null => yard_face($a, $size),
        default => living_portrait((int)$c['face'], $size),
    };
}

/** A face for somebody in a house: always the same one for the same people, and one that goes with "Mrs" or "Granny". */
function guest_face_id(string $whom, string $name): int
{
    $soft = preg_match('/^(old )?(Mrs|Miss|Sister|Madame|Granny)\b/', $name) === 1;
    $age = preg_match('/^(Granny|old)\b/', $name) === 1 ? ['old'] : ['grown', 'worn', 'old'];
    $at = crc32($whom);
    for ($i = 0; $i < 60; $i++) {
        $id = 700000 + ($at + $i) % 100000;
        $r = art_random($id * 131 + 17);                                    // as person_from() begins: the second roll decides which kind of face it is
        $r(0, 9);
        if (($r(0, 1) === 1) === $soft && in_array(person_from($id)['age'], $age, true)) {
            return $id;
        }
    }
    return 700000 + $at % 100000;
}

/** The start of a caller's row for somebody real to the game, or null: then they are made up as they always were. */
function guest_row(string $whom): ?array
{
    global $db;
    [$kind, $id] = array_pad(explode(':', $whom), 2, '');
    if ($kind === 'res') {
        $name = (string)$db->value('SELECT `u`.`username` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [(int)$id], '');
        return resident_named($name) ? ['who' => 'res:' . (int)$id, 'person' => substr(resident_plain($name), 0, 40), 'face' => (int)$id] : null;
    }
    $p = guest_of($whom);
    return $p === null || strlen($whom) > 60 ? null : ['who' => $whom, 'person' => substr($p['name'], 0, 40), 'face' => guest_face_id($whom, $p['name'])];
}

/** What tells one person from another, whatever came of it the last time: con:gant: and con:gant::h are two people, con:gant:proud and con:gant:never are one. */
function guest_same(string $whom): string
{
    $k = explode(':', $whom);
    return $k[0] === 'con' ? "con:{$k[1]}:" . ($k[3] ?? '') : $whom;
}

/** Whether a scene may be used. $who is folk_who(), with 'whom', 'about' and 'met' (they have been to the door before). */
function guest_true(string $if, array $who): ?bool
{
    $whom = explode(':', (string)($who['whom'] ?? ''));
    return match (true) {
        $if === 'them' => $whom[0] !== '',
        $if === 'met' => !empty($who['met']),
        $if === 'npc' => ($who['about'] ?? '') === '' || $whom[0] === 'res',
        str_starts_with($if, 'who:') => ($whom[1] ?? '') === substr($if, 4) && ($whom[3] ?? '') !== 'h',
        default => null,
    };
}

/**
 * Who comes of a deed, and with what to say: ['scene', 'whom' => '' if it is nobody in particular, 'last' => the visit it follows or null], or null for nobody.
 * One read: every visit there has been. $dice picks from 0 to a number.
 */
function guest_pick(int $userid, string $kind, string $whom, string $about, array $who, int $now, ?callable $dice = null): ?array
{
    global $db;
    $dice ??= random_int(...);
    $visits = $db->all("SELECT * FROM `v4_callers` WHERE `userid` = ? AND `state` <> 'gone' ORDER BY `id` DESC LIMIT 600", [$userid]);
    $seen = [];                                                             // scene => when it was last played, or now if it is still to come
    $met = $met_at = null;
    foreach ($visits as $v) {
        $seen[$v['scene']] = max($seen[$v['scene']] ?? 0, $v['state'] === 'done' ? (int)$v['done_at'] : $now);
        if ($whom !== '' && $v['who'] !== '' && guest_same($v['who']) === guest_same($whom)) {
            if ($v['state'] === 'waiting') {
                $whom = '';                                                 // they are on their way already
            } else {
                $met ??= $v;
            }
        }
    }
    $who = ['whom' => $whom, 'about' => $about, 'met' => $whom !== '' && $met !== null] + $who;
    $all = folk_scenes();
    $kin = MCC_GUEST_KIN[$kind] ?? '';
    $tiers = [[], [], [], [], []];
    $stale = [];
    foreach ($all as $key => [$from, $if]) {
        if (!in_array($from, [$kind, $kin], true)) {
            continue;
        }
        $if = preg_split('/\s+/', $if, -1, PREG_SPLIT_NO_EMPTY);
        if (array_filter($if, fn (string $i): bool => !folk_true($i, $who))) {
            continue;
        }
        $tier = $from !== $kind ? 3 : (!in_array('them', $if, true) ? 2 : (preg_grep('/^(met$|who:)/', $if) ? 0 : 1));
        if (!isset($seen[$key])) {
            $tiers[$tier][] = $key;
        } elseif ($seen[$key] < $now - MCC_GUEST_AGAIN * 86400) {
            $stale[$key] = $seen[$key];
        }
    }
    foreach ($tiers as $n => $keys) {
        if ($keys) {
            $scene = $keys[$dice(0, count($keys) - 1)];
            $them = str_contains(' ' . $all[$scene][1] . ' ', ' them ');
            return ['scene' => $scene, 'whom' => $them ? $whom : '', 'about' => $them || $kind !== 'house' ? $about : '', 'last' => null, 'after' => $them && $met !== null ? (int)$met['id'] : 0];
        }
    }
    // a second visit, from whoever came longest ago
    foreach (array_reverse($visits) as $v) {
        $key = $v['scene'] . '2';
        if ($v['state'] === 'done' && ($all[$key][0] ?? '') === 'again' && !isset($seen[$key]) && in_array($all[$v['scene']][0] ?? '', [$kind, $kin], true) && $seen[$v['scene']] <= $now - MCC_GUEST_SECOND * 86400
            && !array_filter(preg_split('/\s+/', $all[$key][1], -1, PREG_SPLIT_NO_EMPTY), fn (string $i): bool => !folk_true($i, $who))) {
            return ['scene' => $key, 'whom' => '', 'about' => '', 'last' => $v, 'after' => (int)$v['id']];
        }
    }
    if ($stale) {
        asort($stale);
        $scene = (string)array_key_first($stale);
        $them = str_contains(' ' . $all[$scene][1] . ' ', ' them ');
        return ['scene' => $scene, 'whom' => $them ? $whom : '', 'about' => $them || $kind !== 'house' ? $about : '', 'last' => null, 'after' => $them && $met !== null ? (int)$met['id'] : 0];
    }
    return null;
}

/** What was said the last time, for a scene that remembers it. One read, and only for those. Plain text. */
function guest_last(array $c): string
{
    global $db;
    $scene = folk_scenes()[$c['scene']] ?? null;
    if ($scene === null || !str_contains(is_array($scene[3]) ? implode('', $scene[3]) : $scene[3], '{last}')) {
        return '';
    }
    $was = (int)$c['came_from'] > 0 ? $db->row("SELECT `scene`, `choice` FROM `v4_callers` WHERE `id` = ? AND `userid` = ? AND `state` = 'done'", [(int)$c['came_from'], (int)$c['userid']]) : null;
    if (isset($scene[5])) {
        return $was !== null && $was['scene'] . '2' === $c['scene'] ? ($scene[5][(int)$was['choice']] ?? '') : '';
    }
    $say = $was !== null ? (folk_scenes()[$was['scene']][4][(int)$was['choice']][0] ?? '') : '';
    return $say !== '' ? '"' . $say . '"' : '"Another time"';
}

/** When a caller gives up waiting. */
function guest_until(array $c): int
{
    $until = (int)$c['due'] + MCC_FOLK_WAITS * 86400;
    return str_starts_with((string)($c['who'] ?? ''), 'yard:') ? min($until, (int)$c['made'] + MCC_GUEST_OUT) : $until;
}

/** The line under a name: what they are to the player. HTML. */
function guest_role(array $c): string
{
    $g = ($c['who'] ?? '') !== '' ? guest_of($c['who']) : null;
    if ($g === null) {
        return '';
    }
    return str_starts_with($c['who'], 'res:') ? "<a href='viewuser.php?u=" . (int)substr($c['who'], 4) . "'>Resident</a>" : e($g['say']);
}
