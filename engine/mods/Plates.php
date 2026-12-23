<?php
declare(strict_types=1);

/**
 * Nameplates: a picture a player wears behind their name wherever people are listed. Most are earned, by what somebody has
 * done; a few are bought with gold, and one comes with backing the game. They help with nothing.
 *
 * What is worn and what was bought are lines in v3_perks ('plate' and 'plate:key'). What was earned is not stored: it follows
 * from the counters in engine/Progress.php, which never go down. The pictures are images/plates, drawn by tools/dev/plates.py.
 *
 * A page that lists people prints plate_name($id, $username) inside its link, and calls people_prime($ids) first.
 */
/** key => [name, how it is come by, what is said of it]. How: honour:counter:level, count:counter:how many, level:n, patron:standing, gold:price. */
const MCC_PLATES = [
    'bricks' => ['Back Alley', 'honour:crimes:8', 'Somebody has written on it. It might have been you.'],
    'ring' => ['Ringside', 'honour:fights_won:8', 'Close enough to be bled on.'],
    'iron' => ['Iron', 'honour:gym:10', 'Put it back where you found it.'],
    'quay' => ['Night Quay', 'honour:runs:7', 'Nothing in those boxes is what it says on the side.'],
    'rails' => ['The Night Mail', 'honour:travel:7', 'Second class, facing backwards.'],
    'flag' => ['Chequered', 'honour:races_won:6', 'It only looks like this if you are in front.'],
    'vault' => ['Both Doors', 'honour:heists:8', 'There were two. They mentioned one.'],
    'wanted' => ['Notice Board', 'honour:bosses:5', 'The people in the pictures know who took them down.'],
    'sights' => ['Two Good Eyes', 'honour:bounties:6', 'Breathe out. Then do not.'],
    'proof' => ['Overproof', 'honour:barrels:7', 'Keep away from naked flame.'],
    'cards' => ['House Rules', 'honour:pots:7', 'They count the deck when you leave.'],
    'dug' => ['Six Feet Down', 'honour:relics:7', 'It belongs in a museum, for a price.'],
    'file' => ['Case Closed', 'honour:cases:5', 'Stamped, tied up and put away.'],
    'postmarks' => ['Every Stop', 'count:landmarks:14', 'Fourteen cities, and something done in each that could not be done in the others.'],
    'rooftops' => ['Rooftops', 'level:15', 'You can see your old street from here.'],
    'gilt' => ['Gilt', 'level:40', 'Real gold leaf. Real enough.'],
    'crown' => ['The Whole Town', 'level:75', 'Nobody voted. Nobody complained.'],
    'lamp' => ['Lamplighter', 'patron:1', 'For those who keep the lights on.'],
    'rain' => ['Wet Street', 'gold:60', 'It suits everybody.'],
    'neon' => ['Open Late', 'gold:90', 'It buzzes. You stop hearing it after a year.'],
    'marble' => ['Marble', 'gold:120', 'Cut from the lobby of a bank that is not there now.'],
    'velvet' => ['Royal Box', 'gold:150', 'The best seats, and they never close.'],
    'aurora' => ['Northern Lights', 'gold:200', 'Seen once over the bay. Nobody had a camera.'],
];

/** The plate somebody wears, or ''. Asks nothing after people_prime(). */
function plate_worn(int $userid): string
{
    if (!isset($GLOBALS['mcc_people'][$userid])) {
        people_prime([$userid]);
    }
    return $GLOBALS['mcc_plates'][$userid] ?? '';
}

/** A name on its plate. $inner is the name as HTML. */
function plate_wrap(string $key, string $inner): string
{
    return isset(MCC_PLATES[$key]) ? "<span class='plate' style='background-image:url(" . ui_file("images/plates/{$key}.svg") . ")'><span>{$inner}</span></span>" : $inner;
}

/** A name for a list of people: on the plate its owner wears, or as people_name() has it. The tag of somebody on the staff stands beside the plate. */
function plate_name(int $userid, ?string $username): string
{
    $plain = people_name($userid, $username);
    $key = $username === null || $username === '' ? '' : plate_worn($userid);
    if ($key === '') {
        return $plain;
    }
    $mark = founder_mark($userid);                       // a founder's stone stands beside the plate, not on it
    $plain = $mark !== '' && str_ends_with($plain, $mark) ? substr($plain, 0, -strlen($mark)) : $plain;
    $name = staff_name($userid, e($username), false) ?? $plain;
    return plate_wrap($key, str_starts_with($plain, $name) ? $name : $plain) . (str_starts_with($plain, $name) ? substr($plain, strlen($name)) : '') . $mark;
}

/** The same for a name already dressed (perk_name(), with its pin and marks): it all goes on the plate. */
function plate_or(int $userid, string $dressed): string
{
    return plate_wrap((string)(perks_of($userid)['plate'] ?? ''), $dressed);
}

/** How somebody stands with a plate: ['have', 'done', 'need', 'how' (in words), 'price' (gold, or 0)]. $totals is what progress_all() returns, $own what perks_of() returns. */
function plate_state(string $key, array $totals, int $level, array $own): array
{
    [$kind, $what, $n] = explode(':', MCC_PLATES[$key][1]) + [2 => ''];
    if ($kind === 'honour' || $kind === 'count') {
        $need = $kind === 'count' ? (int)$n : honour_needs($what, (int)$n);
        $done = (int)($totals[$what] ?? 0);
        return ['have' => $done >= $need, 'done' => $done, 'need' => $need, 'how' => MCC_PROGRESS[$what], 'price' => 0];
    }
    return match ($kind) {
        'level' => ['have' => $level >= (int)$what, 'done' => $level, 'need' => (int)$what, 'how' => 'Level', 'price' => 0],
        'patron' => ['have' => (int)($own['patron'] ?? 0) >= (int)$what, 'done' => 0, 'need' => 0, 'how' => 'Back the game in the store, once, with anything', 'price' => 0],
        default => ['have' => isset($own["plate:{$key}"]), 'done' => 0, 'need' => 0, 'how' => '', 'price' => (int)$what],
    };
}

/** Whether this plate can be had here at all: its counter's page is in the game. */
function plate_here(string $key): bool
{
    [$kind, $what] = explode(':', MCC_PLATES[$key][1]);
    return !in_array($kind, ['honour', 'count'], true) || counter_here($what);
}

/** Wear a plate, or none with ''. Null when done, or why not. */
function plate_wear(int $userid, int $level, string $key): ?string
{
    if ($key !== '' && (!isset(MCC_PLATES[$key]) || !plate_state($key, progress_all($userid), $level, perks_of($userid))['have'])) {
        return 'That one is not yours.';
    }
    perk_set($userid, 'plate', $key);
    unset($GLOBALS['mcc_people'][$userid], $GLOBALS['mcc_plates'][$userid]);
    return null;
}

/** Buy a plate and put it on. Null when done, or why not. */
function plate_buy(int $userid, int $level, string $key): ?string
{
    $price = isset(MCC_PLATES[$key]) ? plate_state($key, [], 0, [])['price'] : 0;
    if ($price < 1) {
        return 'That one is not for sale.';
    }
    return perk_buy_once($userid, "plate:{$key}", '1', $price) ?? plate_wear($userid, $level, $key);
}

/** A counter has moved: say so if a plate came with it. */
function plate_counted(int $userid, string $stat, int $added, int $total): void
{
    foreach (MCC_PLATES as $key => $p) {
        [$kind, $what, $n] = explode(':', $p[1]) + [2 => ''];
        $need = $kind === 'honour' && $what === $stat ? honour_needs($what, (int)$n) : ($kind === 'count' && $what === $stat ? (int)$n : ($kind === 'level' && $stat === 'level' ? (int)$what : 0));
        if ($need > 0 && $total >= $need && $total - $added < $need) {
            event_add($userid, "A nameplate is yours: <b>{$p[0]}</b>. <a href='plates.php'>Put it behind your name</a>");
        }
    }
}
progress_listen('plate_counted');
