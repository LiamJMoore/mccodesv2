<?php
declare(strict_types=1);

/**
 * LMCodes: their trouble. What residents ask a player for out of their own lives, the choices there are, and what comes of it: it is the real rows that change (v4_among_trouble, v4_among_memory).
 * The ground is engine/mods/Among.php: among_people() for who they are, among_pays() and among_gives() for money, among_remember() for who does not forget it.
 *
 *   engine/among/trouble.php, trouble_more.php   the twelve kinds, all of their words and what each choice takes and leads to
 *   AmongTroubleFind.php                         whose life it is true of, and whether it still is
 *   AmongTrouble.php (here)                      a choice is made: what it takes, what it changes, how it ends and who remembers; and the turn
 *   AmongTroubleView.php                         everything that is shown
 *
 * THE LIFE OF ONE. A turn offers it. Hearing them out opens it, and until something has been chosen it can still be declined at no cost. Each choice is claimed by its stage, so that an old tab, a second
 * press or a second browser does nothing. What it is about is read again every time: if it is not true any more the thing closes with thanks. An end changes rows through the functions of whoever owns them,
 * writes a line in each life it changed (with no player in it: others read those) and a memory for them and theirs. Two weeks later or more one of the family says what became of it, read from the rows as
 * they are then.
 *
 * LOCKS. A choice waits for the residents to stand still (string_alone), as whoever writes in v4_lives has to; then for one person at a time (among_alone), for the fee; then it locks the players in it, lower
 * number first, and the row last. A resident who leaves holds their own row in `users` when they close theirs (among_gone), so the order is the same.
 *
 * MONEY. Nothing is made here. The player pays what the button says. A fee is at most among_fee() out of the pocket of whoever asked, once a day for one pair of hands. Fines and what a ward has run out of
 * are paid to nobody, as a bail is.
 */
const MCC_TROUBLE_STANDS = 4 * 86400;           // an offer stands for so long, and one that was taken up as long again
const MCC_TROUBLE_GAP = 40 * 3600;              // between two offers
const MCC_TROUBLE_OFFERS = 2;                   // and no more than so many at a time
const MCC_TROUBLE_AGAIN = 60 * 86400;           // before the same resident asks the same player for something
const MCC_TROUBLE_LATER = [14 * 86400, 7 * 86400];       // when somebody comes back to it: after so long, and up to so much more
const MCC_TROUBLE_SAID = 5 * 86400;             // and on their profile from here on
const MCC_TROUBLE_MOST = [3.0, 1.5];            // percent of an ordinary day of the player's: the most a kind asks them for, and the least that is worth asking about
const MCC_TROUBLE_ODDS = [10, 95];
const MCC_TROUBLE_BAND = 6;                     // points for each step of the name they have in that city
/** SQL, on `v4_residents`: nobody counts on finding them where they live now. Whoever is kept for a player does not move because their gang does. */
const MCC_TROUBLE_STAY = 'NOT EXISTS (SELECT 1 FROM `v4_among_kept` AS `ak` WHERE `ak`.`resident` = `v4_residents`.`userid`)';
/** SQL, on `v4_among_trouble` as `t`: one that is not over yet, with this somebody in it. The third one of an heir's or a ward's is its `ref`. */
const MCC_TROUBLE_NEEDS = "`t`.`state` IN ('offered', 'open') AND (`t`.`resident` = %1\$s OR `t`.`other` = %1\$s OR (`t`.`kind` IN ('heir', 'ward') AND `t`.`ref` = %1\$s))";
const MCC_TROUBLE_HELD = ['cell' => 10, 'till' => 15, 'hurt' => 15, 'hurt2' => 10, 'longer' => 20, 'rcell' => 40];       // minutes. The words say them as well

/** The twelve, and '*' for what they have in common. */
function among_trouble_words(): array
{
    static $w = null;
    return $w ??= (require dirname(__DIR__) . '/among/trouble.php') + (require dirname(__DIR__) . '/among/trouble_more.php');
}

/** Everybody who is in it, besides the player: whoever asked, whom it is about, and the third one in an heir's or a ward's. */
function among_trouble_all(array $t): array
{
    return array_values(array_unique(array_filter([$t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)])));
}

/** A row with its facts opened and its numbers as numbers. Null stays null, and so does a kind that is not there any more. */
function among_trouble_open(?array $t): ?array
{
    if ($t === null || !isset(among_trouble_words()[$t['kind']])) {
        return null;
    }
    foreach (['id', 'userid', 'resident', 'city', 'other', 'ref', 'sum', 'made', 'due', 'ends', 'ended'] as $k) {
        $t[$k] = (int)$t[$k];
    }
    return ['facts' => (living_unpack((string)$t['facts']) ?? []) + ['rn' => 'Somebody', 'on' => 'somebody', 'rel' => 'friend', 'city' => 'the city', 'there' => 'another city', 'what' => 'somewhere']] + $t;
}

/** One of this player's, or null. One query. */
function among_trouble_get(int $player, int $id, bool $lock = false): ?array
{
    global $db;
    return among_trouble_open($db->row('SELECT * FROM `v4_among_trouble` WHERE `id` = ? AND `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id, $player]));
}

/** Text of a kind, with who and what it is about in it. Plain. $more: what else is to be filled in. */
function among_trouble_fill(string $text, array $t, array $more = []): string
{
    $f = $t['facts'];
    $in = $more;
    foreach (['r' => 'rn', 'o' => 'on', 'w' => 'wn'] as $k => $name) {
        $full = (string)($f[$name] ?? 'somebody');
        $in += ['{' . strtoupper($k) . '}' => $full, "{{$k}}" => explode(' ', $full)[0]];
        if ($k !== 'w') {
            [$he, $him, $his] = ($f[$k . 'g'] ?? '') === 'Female' ? ['she', 'her', 'her'] : ['he', 'him', 'his'];
            $in += ["{{$k}he}" => $he, "{{$k}him}" => $him, "{{$k}his}" => $his, "{{$k}himself}" => $him . 'self', '{' . strtoupper($k) . 'he}' => ucfirst($he), '{' . strtoupper($k) . 'his}' => ucfirst($his)];
        }
    }
    foreach (['rel', 'city', 'there', 'what', 'n', 'far', 'low', 'high', 'trade'] as $k) {
        $in += ["{{$k}}" => (string)($f[$k] ?? '')];
    }
    return strtr($text, $in + ['{sum}' => money_formatter($t['sum']), '{half}' => money_formatter(among_trouble_half($t))]);
}

function among_trouble_half(array $t): int
{
    return max(1, intdiv($t['sum'] + 1, 2));
}

/** Out of a hundred. $odds: a way's [base, trust|fear]. How clever they are for their level, and what they are known for in that city. $name: among_name_read(). */
function among_trouble_odds(array $odds, array $me, array $name): int
{
    $band = -1;
    foreach (array_keys(MCC_AMONG_BANDS) as $from) {
        $band += $name[$odds[1]] >= $from ? 1 : 0;
    }
    return max(MCC_TROUBLE_ODDS[0], min(MCC_TROUBLE_ODDS[1], $odds[0] + streets_skill((float)($me['IQ'] ?? 10), (int)$me['level']) + MCC_TROUBLE_BAND * max(0, $band)));
}

/** Whether it comes off. A test says beforehand what will be drawn. */
function among_trouble_luck(int $odds): bool
{
    return ($GLOBALS['mcc_trouble_draw'] ?? random_int(1, 100)) <= $odds;
}

/** The ways that are open at this stage: letter => way with 'need', why it cannot be done just now, or ''; and 'chance' when it may go wrong. $p: among_people(). $name: a function that asks for the name, called when it is wanted. */
function among_trouble_ways(array $t, array $p, array $me, ?array $name): array
{
    [$r, $o] = [$p[$t['resident']] ?? null, $p[$t['other']] ?? null];
    $out = $bars = [];
    foreach (among_trouble_words()[$t['kind']]['at'][$t['stage']]['ways'] ?? [] as $k => $w) {
        $mover = among_trouble_mover($t, $w);
        $bar = $mover > 0 ? $bars[$mover] ??= among_move_bar($mover, $t['userid']) : '';
        if (isset($w['if']) && ($bar === 'no' || ($w['if'] === 'rmove' && (int)($t['facts']['city2'] ?? 0) < 1))) {
            continue;                                                    // one that lasts. For anything else they need only wait a little
        }
        $sum = fn (string $which): int => $which === 'half' ? among_trouble_half($t) : $t['sum'];
        $w += ['need' => '', 'mine' => isset($w['pay']) ? $sum($w['pay'][0]) : 0, 'theirs' => isset($w['his']) ? $sum($w['his'][0]) : 0, 'chance' => isset($w['odds']) ? among_trouble_odds($w['odds'], $me, $name ?? among_name_read(0, 0, 0)) : 0];
        $there = ($w['at'] ?? '') === 'there';
        $where = $there ? (int)($t['facts']['city2'] ?? 0) : ($t['kind'] === 'letter' ? 0 : $t['city']);
        $w['need'] = match (true) {
            $bar !== '' && $bar !== 'no' => strtr(among_trouble_words()['*']['wait'][$bar], ['{who}' => explode(' ', (string)$t['facts'][$mover === $t['resident'] ? 'rn' : 'on'])[0]]),
            $where > 0 && (int)$me['location'] !== $where => 'You have to be in ' . ($there ? $t['facts']['there'] : $t['facts']['city']),
            $w['mine'] > (int)$me['money'] => 'You have not got it on you',
            $w['theirs'] > (int)($r['money'] ?? 0) => explode(' ', (string)$t['facts']['rn'])[0] . ' has not got it',
            ($w['energy'] ?? 0) > (int)$me['energy'] => 'You are too tired',
            ($w['brave'] ?? 0) > (int)$me['brave'] => 'You have not the nerve just now',
            default => '',
        };
        $out[$k] = $w;
    }
    return $out;
}

/* ---- a choice is made ---- */

/** A form of this part was sent (known.php, part=trouble), and its token was good. Returns what play_outcome() made of it, or ''. */
function among_trouble_post(array $me, array $post): string
{
    global $db;
    $player = (int)$me['userid'];
    $id = in_int('t', 0, $post);
    $do = in_choice('do', ['hear', 'no', 'way', 'drop'], '', $post);
    $t = $do === '' ? null : among_trouble_get($player, $id);
    if ($t === null) {
        return $do === '' ? '' : play_outcome('info', 'Nobody by that name', 'Whoever it was, it was not you that they asked.');
    }
    if (((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) && $do !== 'no') {
        return play_outcome('info', 'Not from here', 'This wants somebody who can walk about. Come back when you are out.');
    }
    $stage = in_str('stage', 12, '', $post);
    $way = in_str('w', 1, '', $post);
    try {
        // the residents stand still, one person decides at a time, and then one transaction for all of it
        $said = string_alone(fn (): ?string => among_alone(fn (): string => $db->transaction(fn (): string => match ($do) {
            'hear' => among_trouble_hear($me, $t),
            'no' => among_trouble_no($me, $t),
            'drop' => among_trouble_drop($me, $t, $stage),
            default => among_trouble_choose($me, $t, $stage, $way),
        })), null);
    } catch (DomainException $e) {
        if ($e->getCode() === 1) {                                       // it is not true any more, or cannot be done any more. Whatever had been taken for it has been put back
            $why = $e->getMessage();
            $db->transaction(fn () => among_trouble_shut($t, 'gone', $why, time()));
            return play_outcome('info', $why === 'full' ? 'It has come to nothing' : 'It has seen to itself', e(among_trouble_fill(among_trouble_words()['*']['gone'][$why] ?? among_trouble_words()['*']['gone']['settled'], $t)));
        }
        return play_outcome('info', 'Not like that', e($e->getMessage()));
    }
    return $said ?? play_outcome('info', 'Everybody is talking at once', 'You could not get a word in, and nothing has been done. Try it again.');
}

/** Say no to all of it, in words for the player. */
function among_trouble_stop(string $why): never
{
    throw new DomainException($why);
}

/** It cannot be done any more, for a reason out of the words under 'gone'. */
function among_trouble_over(string $why): never
{
    throw new DomainException($why, 1);
}

/** Lock everybody who is in it, and then the row, and see that it is as the page had it. Returns [the row, people]. In a transaction. */
function among_trouble_hold(array $t, string $state): array
{
    players_lock($t['userid'], ...among_trouble_all($t));
    $now = among_trouble_get($t['userid'], $t['id'], true);
    if ($now === null || $now['state'] !== $state || $now['stage'] !== $t['stage']) {
        among_trouble_stop('That has been seen to already. This is how things stand now.');
    }
    $now['ends'] > time() || among_trouble_stop('You are too late for that.');
    $p = among_people([$t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)]);
    $why = among_trouble_true($now, $p);
    $why === '' || among_trouble_over($why);
    return [$now, $p];
}

function among_trouble_hear(array $me, array $t): string
{
    global $db;
    [$t] = among_trouble_hold($t, 'offered');
    if ($db->value("SELECT 1 FROM `v4_among_trouble` WHERE `userid` = ? AND `state` = 'open' AND `ends` > ? LIMIT 1 FOR UPDATE", [$t['userid'], time()]) !== null) {
        among_trouble_stop('You are in the middle of somebody else\'s trouble. One at a time, or they all get half of you.');
    }
    $ends = time() + MCC_TROUBLE_STANDS;
    $db->exec("UPDATE `v4_among_trouble` SET `state` = 'open', `stage` = 'a', `ends` = ? WHERE `id` = ? AND `state` = 'offered'", [$ends, $t['id']]);
    foreach (among_trouble_all($t) as $who) {
        among_keep($who, $t['userid'], 'trouble', $ends);
    }
    return play_outcome('info', e(among_trouble_fill('You sit down with {r}', $t)), 'You have heard it now. You can still say that it is not for you, as long as you have not begun.');
}

function among_trouble_no(array $me, array $t): string
{
    if (!in_array($t['state'], ['offered', 'open'], true) || $t['way'] !== '') {
        among_trouble_stop('That has been seen to already. This is how things stand now.');
    }
    [$t] = among_trouble_hold($t, $t['state']);
    $t['way'] === '' || among_trouble_stop('You have begun on it. You can only leave off now.');
    among_trouble_shut($t, 'refused', '', time());
    return play_outcome('info', 'Not your business', e(among_trouble_fill('{r} says that it was only a question, and that {rhe} will ask somebody else. There is no harm done.', $t)));
}

/** Half way through, and out of it. */
function among_trouble_drop(array $me, array $t, string $stage): string
{
    if ($t['way'] === '') {
        return among_trouble_no($me, $t);
    }
    $t['stage'] === $stage || among_trouble_stop('That has been seen to already. This is how things stand now.');
    [$t] = among_trouble_hold($t, 'open');
    among_trouble_fails($t, 'drop');
    $w = among_trouble_words()['*']['drop'];
    return play_outcome('lose', $w['t'], e(among_trouble_fill($w['x'], $t)));
}

/** One of the ways. In a transaction, inside string_alone() and among_alone(). */
function among_trouble_choose(array $me, array $t, string $stage, string $way): string
{
    global $db;
    $t['stage'] === $stage && $t['state'] === 'open' || among_trouble_stop('That has been seen to already. This is how things stand now.');
    [$t, $p] = among_trouble_hold($t, 'open');
    $now = time();
    $player = $t['userid'];
    $t['due'] <= $now || among_trouble_stop(among_trouble_fill('It is too soon. {r} said that you should come back.', $t));
    // what they have now, and not what the page had when it began
    $me = $db->row('SELECT `money`, `energy`, `brave`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$player]) + $me;
    (int)$me['jail'] === 0 && (int)$me['hospital'] === 0 || among_trouble_stop('This wants somebody who can walk about. Come back when you are out.');
    $w = among_trouble_ways($t, $p, $me, among_name_of($player, $t['city']))[$way] ?? null;
    $w !== null || among_trouble_stop('That is not one of the ways.');
    $w['need'] === '' || among_trouble_stop($w['need'] . '.');
    $gains = [];
    foreach (['energy', 'brave'] as $bar) {
        if (($w[$bar] ?? 0) > 0) {
            bar_spend($player, $bar, $w[$bar]) || among_trouble_stop('You have not got that left in you.');
            $gains[$bar] = -$w[$bar];
        }
    }
    $to = fn (string $who): int => ['o' => $t['other'], 'r' => $t['resident'], 'out' => 0][$who];
    if ($w['mine'] > 0) {
        ($to($w['pay'][1]) > 0 ? among_gives($player, $to($w['pay'][1]), $w['mine']) : wallet_take($player, 'money', $w['mine'])) || among_trouble_stop('You have not got it on you.');
        $gains['money'] = -$w['mine'];
    }
    if ($w['theirs'] > 0) {
        ($to($w['his'][1]) > 0 ? among_passes($t['resident'], $to($w['his'][1]), $w['theirs']) === $w['theirs'] : resident_pay($t['resident'], -$w['theirs'], 'living')) || among_trouble_stop(among_trouble_fill('{r} has not got it.', $t));
    }
    $did = $w['chance'] > 0 ? (among_trouble_luck($w['chance']) ? $w['ok'] : $w['bad']) : $w;
    foreach (array_filter(explode(' ', $did['do'] ?? '')) as $what) {
        $why = among_trouble_do($what, $t, $p, $gains);
        $why === '' || among_trouble_over($why);
    }
    $t['facts']['path'][] = [$stage, $way, (int)($w['chance'] === 0 || $did === $w['ok'])];
    $t['way'] = substr($t['way'] . $way, 0, 12);
    if (isset($did['end'])) {
        return among_trouble_ends($me, $t, $did['end'], $gains);
    }
    $due = ($did['wait'] ?? 0) > 0 ? $now + $did['wait'] * 3600 : 0;
    $ends = max($t['ends'], $now + MCC_TROUBLE_STANDS);
    if ($db->exec("UPDATE `v4_among_trouble` SET `stage` = ?, `way` = ?, `facts` = ?, `due` = ?, `ends` = ? WHERE `id` = ? AND `state` = 'open' AND `stage` = ?", [$did['go'], $t['way'], living_pack($t['facts']), $due, $ends, $t['id'], $stage]) !== 1) {
        among_trouble_stop('That has been seen to already. This is how things stand now.');
    }
    if ($due > 0) {                                                      // so that word comes when it is time, and not at the next round
        $db->exec('UPDATE `v4_among_me` SET `next` = LEAST(`next`, ?) WHERE `userid` = ? AND `next` > 0', [$due, $player]);
    }
    foreach (among_trouble_all($t) as $who) {
        among_keep($who, $player, 'trouble', $ends);
    }
    $good = $w['chance'] === 0 || $did === $w['ok'];
    $did = e(among_trouble_fill($w['say'], $t));
    return play_outcome($good ? 'info' : 'lose', $w['chance'] > 0 ? ($good ? 'That went well' : 'That did not go well') : $did,
        ($w['chance'] > 0 ? "{$did}. " : '') . ($due > 0 ? 'Now it wants a little time. Come back after ' . date('g:i a', $due) . ', and in the meantime go about your business.' : ''), $gains);
}

/** How it ends: who is told, who remembers, what is paid. Everything else has been changed by now. In the same transaction. */
function among_trouble_ends(array $me, array $t, string $end, array $gains): string
{
    global $db;
    $e = among_trouble_words()[$t['kind']]['ends'][$end];
    $player = $t['userid'];
    $t['stage'] = $end;
    among_trouble_shut($t, $e['is'], '', time()) || among_trouble_stop('That has been seen to already. This is how things stand now.');
    $say = fn (string $text): string => among_trouble_fill($text, $t);
    $life = among_trouble_words()[$t['kind']]['life'];
    $third = (int)($t['facts']['x'] ?? 0);
    foreach (['note' => [$t['resident'], $t['other']], 'onote' => [$t['other'], $t['resident']], 'wnote' => [$third, $t['resident']]] as $k => [$who, $with]) {
        if ($who > 0 && isset($e[$k])) {
            life_note($who, $life, $say($e[$k]), $with);
        }
    }
    [$tone, $by, $mine] = $e['mine'];
    among_remember($t['resident'], $player, $t['kind'], $tone, $say($mine), $say($e['kin']), $t['id'], $by);
    foreach (['his' => $t['other'], 'who' => $third] as $k => $who) {
        if ($who > 0 && isset($e[$k])) {
            among_trouble_minds($who, $t, $e[$k][0], $e[$k][1], $say($e[$k][2]));
        }
    }
    if ($tone > 0 && $e['is'] === 'done') {
        among_did($player, 'kept', $t['city']);
    } elseif ($tone < 0 && $e['is'] === 'failed') {
        among_did($player, 'broke', $t['city']);
    }
    $more = '';
    if (!empty($e['fee'])) {
        $has = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$t['resident']], 0);
        $got = $has > 0 && among_hand_take($player, 'fee') ? among_pays($t['resident'], $player, among_fee((int)$me['level'])) : 0;
        $gains['money'] = ($gains['money'] ?? 0) + $got;
        $more = $got > 0 ? ' ' . $say('{r} presses ' . money_formatter($got) . ' into your hand, and will not hear about it.') : ' ' . ($has > 0 ? 'You are thanked for it in words. You have had one envelope today already.' : $say('{r} turns out both pockets, and there is nothing in either. You are thanked in words.'));
    }
    return play_outcome($e['is'] === 'done' && $tone >= 0 ? 'win' : 'lose', $tone < 0 ? 'That is the end of it' : ($e['is'] === 'done' ? 'It is seen to' : 'You did try'), e(trim($more)), $gains);        // the page under it says how it ended
}

/** The second or the third in it remembers something of their own. It takes the place of what they would remember as one of the family. */
function among_trouble_minds(int $who, array $t, int $tone, int $by, string $text): void
{
    global $db;
    $db->run('INSERT INTO `v4_among_memory` (`resident`, `userid`, `trouble`, `kind`, `about`, `tone`, `text`, `at`) VALUES (?, ?, ?, ?, 0, ?, ?, ?) ON DUPLICATE KEY UPDATE `about` = 0, `tone` = VALUES(`tone`), `text` = VALUES(`text`), `at` = VALUES(`at`), `told` = 0',
        [$who, $t['userid'], $t['id'], $t['kind'], $tone, substr($text, 0, 255), time()]);
    $tone === 0 || $by === 0 || resident_bond($who, $t['userid'], $tone * $by, $tone > 0 ? 'stoodby' : 'letdown');
}

/** It came to nothing because the player did: 'late' or 'drop'. In a transaction. */
function among_trouble_fails(array $t, string $how): void
{
    $w = among_trouble_words()['*'][$how];
    $t['stage'] = $how;
    among_trouble_shut($t, 'failed', '', time());
    life_note($t['resident'], 'want', among_trouble_fill($w['note'], $t));
    among_remember($t['resident'], $t['userid'], $t['kind'], -1, among_trouble_fill($w['mine'], $t), among_trouble_fill($w['kin'], $t), $t['id'], 2);
    among_did($t['userid'], 'broke', $t['city']);
}

/** Close the row, once, and let everybody go who was kept for it. $why: for one that is gone. In a transaction. */
function among_trouble_shut(array $t, string $state, string $why, int $now): bool
{
    global $db;
    if ($why !== '') {
        $t['facts']['why'] = $why;
    }
    if ($db->exec("UPDATE `v4_among_trouble` SET `state` = ?, `stage` = ?, `way` = ?, `facts` = ?, `ended` = ? WHERE `id` = ? AND `state` IN ('offered', 'open')", [$state, $t['stage'], $t['way'], living_pack($t['facts']), $now, $t['id']]) !== 1) {
        return false;
    }
    foreach (among_trouble_all($t) as $who) {                            // unless another one of theirs still needs them
        if ($db->value('SELECT 1 FROM `v4_among_trouble` AS `t` WHERE `t`.`userid` = ? AND ' . sprintf(MCC_TROUBLE_NEEDS, (string)$who) . ' LIMIT 1', [$t['userid']]) === null) {
            among_release($who, $t['userid'], 'trouble');
        }
    }
    return true;
}

/* ---- what really changes ---- */

/** Do one of the things a way does. '' when it is done, or a word under 'gone' when it cannot be any more: then all of it is undone. $gains: what happened to the player. In a transaction that holds everybody in it. */
function among_trouble_do(string $what, array $t, array $p, array &$gains): string
{
    global $db;
    [$player, $a, $b, $x] = [$t['userid'], $t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)];
    [$r, $o] = [$p[$a], $p[$b] ?? null];
    $two = [min($a, $b), max($a, $b)];
    $rival = function (int $of, int $is) use ($db): void {
        $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `state` = 1', [$is, $of]);
    };
    $over = function (int $of, int $was) use ($db): void {
        $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` = ? AND `rival` = ?', [$of, $was]);
    };
    $pair = $o !== null && ($r['spouse'] === $b || $r['sweet'] === $b);
    $warm = function (string $to) use ($db, $two, $pair): void {
        $pair && $db->exec("UPDATE `v4_lives` SET `warmth` = {$to} WHERE `userid` IN (?, ?)", $two);
    };
    $minutes = MCC_TROUBLE_HELD[$what === 'cell' ? $t['kind'] : $what] ?? 0;
    switch ($what) {
        case 'free':
            return $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `jail` > 0 AND `user_level` = 0', [$b]) === 1 ? '' : 'out';
        case 'longer':
            $db->exec('UPDATE `users` SET `jail` = LEAST(GREATEST(`jail`, 150), `jail` + ?) WHERE `userid` = ? AND `jail` > 0 AND `user_level` = 0', [$minutes, $b]);
            return '';
        case 'cell':
            $gains['jail'] = arrest_first($player, $minutes);
            $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$gains['jail'], $t['kind'] === 'till' ? 'Found in the flour, with a tin' : 'Gave their own name at the desk', $player]);
            return '';
        case 'hurt':
        case 'hurt2':
            $gains['hospital'] = $minutes;
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$minutes, $what === 'hurt' ? 'Sat between two people who do not get on' : 'Called on somebody about some stairs', $player]);
            return '';
        case 'rcell':
            if (resident_held($a)) {
                among_trouble_stop('Somebody is having a fight with them this minute. Let that finish first.');
            }
            resident_jailed($a, $minutes, 'Found in somebody else\'s storeroom, after dark');
            return '';
        case 'peace':
            $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', $two);
            $over($a, $b);
            $over($b, $a);
            return '';
        case 'let':                                                      // on the one side
            $db->exec("DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ? AND `kind` = ''", $two);
            $over($a, $b);
            return '';
        case 'feud':
            $was = $db->value('SELECT `kind` FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', $two);
            $room = $was === 'feud' || (int)$db->value("SELECT COUNT(*) FROM `v4_resident_ties` WHERE `kind` = 'feud'", [], 0) < resident_feuds_most();        // the city has room for so many; past that they are only on bad terms
            $db->run('INSERT INTO `v4_resident_ties` (`a`, `b`, `kind`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `kind` = VALUES(`kind`), `at` = VALUES(`at`)', [...$two, $room ? 'feud' : '', time()]);
            $rival($a, $b);
            $rival($b, $a);
            return '';
        case 'vanish':
            $them = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `rival` = ? ORDER BY `userid`', [$a]), 'userid'));
            if ($them) {
                $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (' . implode(', ', $them) . ') AND `rival` = ?', [$a]);
            }
            $over($a, $r['rival']);
            return '';
        case 'away':
        case 'goes':
            if (resident_held($a)) {
                among_trouble_stop('Somebody is having a fight with them this minute. Let that finish first.');
            }
            return among_trouble_moves($t, $a, (int)$t['facts']['city2'], $what === 'goes' ? $b : 0);
        case 'join':
            if (resident_held($b)) {
                among_trouble_stop('Somebody is having a fight with them this minute. Let that finish first.');
            }
            return among_trouble_moves($t, $b, $r['home'], $a);
        case 'warm':
            $pair && $db->exec('UPDATE `v4_lives` SET `warmth` = LEAST(?, `warmth` + 1), `met` = ? WHERE `userid` IN (?, ?)', [MCC_LIFE_WARM[1], time(), ...$two]);
            return '';
        case 'warmest':
            $warm('3');
            return '';
        case 'mend':
            $warm('GREATEST(1, `warmth`)');
            return '';
        case 'cool':                                                     // it never parts anybody by itself
        case 'chill':
            $warm($r['spouse'] === $b ? 'GREATEST(-1, `warmth` - 1)' : 'LEAST(`warmth`, 1)');
            return '';
        case 'wed':
            return life_wed($a, $b) ? '' : 'apart';
        case 'apart':
            life_apart($a);
            life_apart($b);
            return '';
        case 'part':
            return life_part($a, life_quarrel($a, $b)) ? '' : 'apart';
        case 'hire':
        case 'hire2':
            return among_trouble_hire($a, $t['ref'], (int)$t['facts'][$what === 'hire' ? 'lown' : 'highn']) ? '' : 'full';        // whether they have work already was looked at before
        case 'sent':
            return among_trouble_moves($t, $a, (int)$t['facts']['city2']) ?: (among_trouble_hire($a, (int)$t['facts']['firm2'], (int)$t['facts']['farn']) ? '' : 'full');
        case 'take':
            return among_passes($b, $a, $t['sum']) > 0 ? '' : 'settled';
        case 'swap':
            $fit = life_fit($x) && $db->value('SELECT 1 FROM `v4_lives` WHERE `heir` = ? LIMIT 1', [$x]) === null;
            if (!$fit || $db->exec('UPDATE `v4_lives` SET `heir` = ? WHERE `userid` = ? AND `heir` = ?', [$x, $a, $b]) !== 1) {
                return 'settled';
            }
            resident_news('heir', $a, 'has let it be known that ' . $p[$x]['username'] . ' is to come after them, and not ' . $o['username'], $r['home'], 2, $x);
            return '';
        case 'none':
            return $db->exec('UPDATE `v4_lives` SET `heir` = 0 WHERE `userid` = ? AND `heir` = ?', [$a, $b]) === 1 ? '' : 'settled';
        case 'even':
            $over($b, $x);
            $over($x, $b);
            return '';
        case 'sore':
            $rival($b, $x);
            $rival($x, $b);
            return '';
        case 'named':
            $rival($a, $x);
            return '';
        case 'unprice':
            $row = $db->row("SELECT * FROM `v3_bounties` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$t['ref']]);
            if (resident_held($a)) {
                among_trouble_stop('Somebody is standing over them this minute, waiting to be paid for it. It is too late, or too soon.');
            }
            return $row !== null && bounty_end($row, 'withdrawn', 'The price on ' . e((string)$r['username']) . ' has been taken down.') ? '' : 'down';
        case 'heal':
            $db->exec('UPDATE `users` SET `hospital` = FLOOR(`hospital` / 2) WHERE `userid` = ? AND `hospital` > 1 AND `user_level` = 0', [$b]);
            return '';
        case 'rest':
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(1, `hospital` - 10) WHERE `userid` = ? AND `hospital` > 1 AND `user_level` = 0', [$b]);
            return '';
        case 'sorry':
            among_passes($x, $b, max(1, min(intdiv((int)($p[$x]['money'] ?? 0), 10), (int)(ordinary_day(max(1, (int)($p[$x]['level'] ?? 1))) * MCC_TROUBLE_MOST[0] / 100))));
            return '';
    }
    throw new InvalidArgumentException("Nothing that a trouble does: {$what}");
}

/** They pack a bag and go. '' when they are there, or a word under 'gone' when they never will be. If it is only that they cannot this minute, nothing is done and it stays as it is. */
function among_trouble_moves(array $t, int $who, int $city, int $beside = 0): string
{
    $bar = among_move_bar($who, $t['userid']);
    $bar === '' || $bar === 'no' || among_trouble_stop(strtr(among_trouble_words()['*']['wait'][$bar], ['{who}' => explode(' ', (string)$t['facts'][$who === $t['resident'] ? 'rn' : 'on'])[0]]) . '.');
    return among_moves($who, $city, $beside, $t['userid']) ? '' : 'settled';
}

/** Whether a company of residents has room for one more pair of hands at this wage, as its owner would see it: work for them, and three days of everybody's wages in the till. $f: firm_get(). $n, $bill: resident_hands_of(). */
function among_trouble_room(array $f, int $n, int $bill, int $wage, int $posts): bool
{
    $full = resident_hands_full($f['kind'], (int)$f['size']);
    return (int)$f['npc'] === 1 && $f['state'] === 'open' && empty($f['st']['down']) && isset(MCC_HANDS[$f['kind']]) && $n < min($full, resident_hands_want($f, (int)($f['st']['roll']['pay'] ?? 100)) + intdiv($full, 10)) && $f['till'] >= 3 * ($posts + $bill + $wage);
}

/** Onto the payroll. False when there is no room by now, or they have something else. */
function among_trouble_hire(int $who, int $firm, int $wage): bool
{
    global $db;
    $f = firm_get($firm);
    if ($f === null || !among_trouble_room($f, ...[...resident_hands_of($firm), $wage, firm_reserve($firm)]) || $db->value('SELECT 1 FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND `r`.`state` = 1 AND `r`.`home` = ? AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `r`.`userid`)', [$who, (int)$f['city']]) === null) {
        return false;
    }
    if ($db->exec('INSERT IGNORE INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, ?, ?)', [$who, $firm, $wage, time()]) !== 1) {
        return false;
    }
    firm_note($firm, ['Took on ' . resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who], 'somebody')) . ', on somebody\'s word.']);
    return true;
}

/* ---- the turn ---- */

/** Their time has come round (among_on_turn): what was put off comes due, what is over is closed, and a new one may be offered. */
function among_trouble_turn(int $player, int $now): void
{
    global $db;
    if (cast_is($player)) {
        return;                                                          // the Twelve have a script of their own
    }
    $w = among_trouble_words()['*'];
    $on = array_filter(array_map(among_trouble_open(...), $db->all("SELECT * FROM `v4_among_trouble` WHERE `userid` = ? AND `state` IN ('offered', 'open') ORDER BY `id`", [$player])));
    $p = $on ? among_people(array_merge(...array_map(fn (array $t): array => [$t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)], array_values($on)))) : [];
    foreach ($on as $i => $t) {
        $why = $t['ends'] <= $now ? 'late' : among_trouble_true($t, $p);
        if ($why === 'late' && $t['state'] === 'open' && $db->exec('UPDATE `v4_among_trouble` SET `ends` = ? WHERE `id` = ? AND `ends` = ?' . (among_trouble_waits($t) ? ' AND ? > 0' : ' AND EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = ? AND `u`.`jail` + `u`.`hospital` > 0)'), [$now + 86400, $t['id'], $t['ends'], $player]) === 1) {
            foreach (among_trouble_all($t) as $who) {
                among_keep($who, $player, 'trouble', $now + 86400);
            }
            continue;                                                    // nobody could have come from a cell or a ward, or packed a bag there: they have a day more
        }
        if ($why === '') {
            if ($t['state'] === 'open' && $t['due'] > 0 && $t['due'] <= $now && $db->exec("UPDATE `v4_among_trouble` SET `due` = 0 WHERE `id` = ? AND `due` = ?", [$t['id'], $t['due']]) === 1) {
                event_add($player, among_trouble_link($w['due'], $t['resident'], (string)$p[$t['resident']]['username']) . " <a href='known.php?t={$t['id']}'>Go and see them</a>");
            }
            continue;
        }
        unset($on[$i]);
        $db->transaction(function () use ($t, $p, $why, $now): void {
            // nobody waited for them unless they had begun on it; and only somebody who is here can have
            $t['state'] === 'open' && $why === 'late' && ($p[$t['resident']]['state'] ?? 0) === 1 ? among_trouble_fails($t, 'late') : among_trouble_shut($t, 'gone', $why, $now);
        });
    }
    // whoever asked has left the city, and closed theirs (among_gone): the other one need not wait any more
    $db->exec("DELETE `k` FROM `v4_among_kept` AS `k` WHERE `k`.`userid` = ? AND `k`.`why` = 'trouble' AND NOT EXISTS (SELECT 1 FROM `v4_among_trouble` AS `t` WHERE `t`.`userid` = `k`.`userid` AND " . sprintf(MCC_TROUBLE_NEEDS, '`k`.`resident`') . ')', [$player]);
    if (among_trouble_later($player, $now)) {
        return;                                                          // one thing at a time
    }
    if (count(array_filter($on, fn (array $t): bool => $t['state'] === 'offered')) < MCC_TROUBLE_OFFERS && (int)$db->value('SELECT MAX(`made`) FROM `v4_among_trouble` WHERE `userid` = ?', [$player], 0) <= $now - MCC_TROUBLE_GAP && ($id = among_trouble_deal($player)) > 0) {
        $t = $db->row('SELECT `t`.`resident`, `u`.`username` FROM `v4_among_trouble` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`resident` WHERE `t`.`id` = ?', [$id]);
        event_add($player, among_trouble_link($w['word'][$id % count($w['word'])], (int)$t['resident'], (string)$t['username']) . " <a href='known.php?t={$id}'>Hear them out</a>");
    }
}
among_on_turn('trouble', among_trouble_turn(...), true);

/** A line of the city's about somebody, as HTML: {who} is a link to them. */
function among_trouble_link(string $line, int $who, string $name): string
{
    return str_replace('{who}', "<a href='viewuser.php?u={$who}'>" . e($name) . '</a>', e($line));
}

/** Weeks later one of the family comes back to it, whichever way it went, and says what has become of it as things stand now; or whoever asked does, in words of their own. Once for each. Whether somebody did. */
function among_trouble_later(int $player, int $now): bool
{
    global $db;
    $t = among_trouble_open($db->row("SELECT * FROM `v4_among_trouble` WHERE `userid` = ? AND `ended` BETWEEN 1 AND ? AND `state` IN ('done', 'failed') AND EXISTS (SELECT 1 FROM `v4_among_memory` AS `m` WHERE `m`.`userid` = `v4_among_trouble`.`userid` AND `m`.`trouble` = `v4_among_trouble`.`id` AND `m`.`told` = 0)
        ORDER BY `ended` LIMIT 1", [$player, $now - MCC_TROUBLE_LATER[0]]));
    if ($t === null || $t['ended'] > $now - MCC_TROUBLE_LATER[0] - $t['id'] * 7919 % MCC_TROUBLE_LATER[1]) {
        return false;
    }
    // one of the family who was in it only by belonging to it, if there is one; or whoever asked; and somebody they would tell it to
    $all = $db->all('SELECT `m`.*, `u`.`username`, `r`.`state` FROM `v4_among_memory` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`resident` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`resident` WHERE `m`.`userid` = ? AND `m`.`trouble` = ? ORDER BY `m`.`about` = 0, `m`.`resident` = ?, `m`.`resident` = ? DESC, `m`.`resident`',
        [$player, $t['id'], $t['other'], $t['resident']]);
    $here = array_values(array_filter($all, fn (array $m): bool => (int)$m['state'] === 1 && ((int)$m['about'] > 0 || (int)$m['resident'] === $t['resident'])));
    $p = $here ? among_people([$t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)]) : [];
    // the lines of the family are about whoever asked. They themselves say what they remember, unless it was something good and things have changed since
    $text = match (true) {
        !$here => '',
        (int)$here[0]['resident'] !== $t['resident'] => among_trouble_became($t, $p),
        (int)$here[0]['tone'] > 0 && !among_trouble_lasts($t, $p) => among_trouble_words()['*']['since'],
        default => (string)$here[0]['text'],
    };
    $db->transaction(function () use ($db, $player, $t, $here, $text, $now): void {
        $db->exec('UPDATE `v4_among_memory` SET `told` = ? WHERE `userid` = ? AND `trouble` = ? AND `told` = 0', [$now, $player, $t['id']]);
        if ($here) {
            $w = among_trouble_words()['*']['later'];
            $db->exec('UPDATE `v4_among_memory` SET `text` = ? WHERE `resident` = ? AND `userid` = ? AND `trouble` = ?', [substr($text, 0, 255), (int)$here[0]['resident'], $player, $t['id']]);
            event_add($player, among_trouble_link($w[$t['id'] % count($w)], (int)$here[0]['resident'], (string)$here[0]['username']) . ' &quot;' . e($text) . "&quot; <a href='known.php?t={$t['id']}'>What that was about</a>");
        }
    });
    return $here !== [];
}

/** What there is to say of it now. Plain text. */
function among_trouble_became(array $t, array $p): string
{
    $w = among_trouble_words();
    if (in_array($t['stage'], ['late', 'drop'], true)) {
        return among_trouble_fill($w['*'][$t['stage']]['yes'], $t);
    }
    $lasts = among_trouble_lasts($t, $p);
    return $lasts === null ? $w['*']['away'] : among_trouble_fill($w[$t['kind']]['ends'][$t['stage']][$lasts ? 'yes' : 'no'], $t);
}

/** Whether it is as its ending left it. Null when somebody in it has left the city. */
function among_trouble_lasts(array $t, array $p): ?bool
{
    $e = among_trouble_words()[$t['kind']]['ends'][$t['stage']] ?? null;
    return $e === null || array_filter(among_trouble_all($t), fn (int $id): bool => ($p[$id]['state'] ?? 0) !== 1) ? null : among_trouble_still_so($e['still'], $t, $p);
}
