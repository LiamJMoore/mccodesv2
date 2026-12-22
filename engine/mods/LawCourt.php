<?php
declare(strict_types=1);

/**
 * LMCodes: the trial. A few minutes in a room with a judge, a prosecutor and six people who have not decided.
 *
 * An opening, the three weightiest things still in the file, and a closing. Each round offers ways of arguing, and
 * each has odds of coming off, on the page. What is not on the page is what it does to the jury: every juror has a way
 * they like and a way they cannot stand, and shows it only in what they are doing with their hands (engine/law/words.php).
 * So the likeliest thing to say is not always the thing to say.
 *
 *     comes off    a juror who likes it moves two towards you, one who cannot stand it one away, and half of the others one towards
 *     falls flat   a juror who cannot stand it moves two away, half of the others one; and that count is proved
 *     truth, quiet always come off. The count is proved, but owning up is worth something at sentencing. Own up to more
 *                  than one, and it takes a juror who likes you a good deal to vote the other way (law_votes)
 *
 * Saying the same thing twice in one trial is weaker the second time, and the prosecutor keeps a card on you: what you
 * leaned on in earlier trials is expected in the next (v4_law.habits). Jurors past the middle vote for you; three all is a hung
 * jury, which is as good as walking. Every round is rolled once, under lock, by law_do().
 */
const MCC_COURT_BASE = 43;                           // percent, before anybody is taken into account
const MCC_COURT_NOTHING = 1.5;                       // a file that weighs no more than this is thrown out before the jury sits
const MCC_COURT_COUNTS = 3;                          // things from the file that are argued over
const MCC_COURT_AGAIN = 10;                          // points off for each time a way has been used in this trial
const MCC_COURT_CARD = [3, 15];                      // points off for each earlier trial it was used in, and the most
const MCC_COURT_HATES = 8;                           // points off for what this prosecutor is best at
const MCC_COURT_QUIET = 8;                           // points on the next round after saying nothing
const MCC_COURT_OBJECTIONS = 2;
const MCC_COURT_LATE = 25;                           // percent, for Fenn Tolliver
const MCC_COURT_MOVES = ['like' => 2, 'some' => 50, 'flat' => 55];     // how far a juror goes who likes it; percent of the others who move one, either way
const MCC_COURT_THIN = 1.5;                          // for every so much weight gone from the file, one juror starts out a step nearer to you

/** Go in. */
function law_enter(int $userid, int $seq): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        global $db;
        if ($c === null || $p['state'] !== 'called') {
            return $p['state'] === 'open' ? 'They are not ready for you yet.' : 'Nobody has called your name.';
        }
        if ($me['hospital'] > 0) {
            return 'The court will wait for the doctors.';
        }
        $names = law_names($c);
        if (law_weights($c) <= MCC_COURT_NOTHING) {
            return law_free($me, $p, $c, 'dismissed', $later);
        }
        $order = array_keys(array_filter($c['evidence'], fn (array $e): bool => $e['st'] !== 'gone'));
        usort($order, fn (int $a, int $b): int => law_weight($c['evidence'][$b]) <=> law_weight($c['evidence'][$a]));
        $plan = array_slice($order, 0, MCC_COURT_COUNTS);
        // people who will say a word for you, and your own name, before anybody speaks
        $lift = [];
        foreach ($db->all('SELECT `worth` FROM `v4_law_stood` WHERE `case_id` = ?', [$c['id']]) as $w) {
            $lift[] = (int)$w['worth'];
        }
        if (isset($c['prep']['friend'])) {
            $lift[] = 2;
        }
        if ($c['lawyer'] === 'halloran') {
            $lift[] = 2;
        }
        $jury = &$c['court']['jury'];
        foreach ($lift as $n) {
            foreach ((array)array_rand($jury, $n) as $i) {
                $jury[$i]['mood'] = min(3, $jury[$i]['mood'] + 1);
            }
        }
        for ($n = law_thin($c); $n > 0; $n--) {
            $i = random_int(0, 5);
            $jury[$i]['mood'] = min(3, $jury[$i]['mood'] + 1);
        }
        $against = min(2, law_record($p)) + ($p['skipped'] > 0 && isset($c['prep']['run']) ? 1 : 0);
        for ($i = 0; $i < $against; $i++) {
            $n = random_int(0, 5);
            $jury[$n]['mood'] = max(-3, $jury[$n]['mood'] - 1);
        }
        $late = $c['lawyer'] === 'tolliver' && random_int(1, 100) <= MCC_COURT_LATE;
        $c['court'] = ['round' => 0, 'plan' => $plan, 'used' => [], 'law' => MCC_COURT_OBJECTIONS, 'proved' => 0, 'truth' => 0, 'carry' => 0, 'late' => $late ? 1 : 0, 'log' => []] + $c['court'];
        $p['state'] = 'trial';
        return play_outcome('info', 'All rise', e(law_words('prosecutors')[$c['prosecutor']]['opens']) . ($late ? ' There is nobody in the chair next to yours. Fenn Tolliver is said to be on his way.' : ' ' . e($names['law']) . ' squares up the papers and nods at you.')
            . ($lift ? ' Somebody has already said a word for you, and it went down well.' : ''));
    });
}

/** How many jurors have noticed that there is less in the file than they were promised. */
function law_thin(array $c): int
{
    return (int)(max(0, array_sum(array_column($c['evidence'], 'w')) - law_weights($c)) / MCC_COURT_THIN);
}

/** What the trial has come to: ['at' => 'open', 'evidence' or 'close', 'e' => which, or null, 'of' => rounds]. */
function law_stage(array $c): array
{
    $n = count($c['court']['plan']);
    $r = $c['court']['round'];
    return ['at' => $r === 0 ? 'open' : ($r > $n ? 'close' : 'evidence'), 'e' => $r > 0 && $r <= $n ? $c['court']['plan'][$r - 1] : null, 'of' => $n + 2];
}

/** The odds of a way of arguing, by what they are made of: ['Your lawyer' => 9, ...]. The base is not in it. */
function law_odds_parts(string $way, array $me, array $p, array $c): array
{
    $e = law_stage($c)['e'];
    $ev = $e === null ? null : $c['evidence'][$e];
    $l = law_words('lawyers')[$c['lawyer']];
    $j = law_words('judges')[$c['judge']];
    $away = $c['court']['late'] && $c['court']['round'] === 0;
    $lawyer = $away ? -4 : ($l['likes'][$way] ?? 0) + $l['all'] + ($c['lawyer'] === 'pike' ? 2 * $p['pike'] : 0) - ($c['lawyer'] === 'quarrel' && !$j['bent'] ? 5 : 0);
    $judge = $j['likes'][$way] ?? 0;
    $judge = $judge < 0 && $way === 'show' && $c['lawyer'] === 'lisle' ? 2 * $judge : $judge;
    return array_filter([
        'Your lawyer' => $lawyer, 'The judge' => $judge - (($c['prep']['envelope'] ?? 0) === 2 ? 6 : 0),
        'Your wits' => in_array($way, ['logic', 'doubt', 'law'], true) ? law_wits($me) : 0,
        'How strong it is' => $ev === null ? 0 : -(int)round(($ev['s'] - 48) / 2.5), 'Already shaken' => $ev !== null && $ev['st'] === 'shaken' ? 12 : 0,
        'The prosecutor' => -(law_words('prosecutors')[$c['prosecutor']]['hates'] === $way ? MCC_COURT_HATES : 0), 'Their card on you' => -min(MCC_COURT_CARD[1], MCC_COURT_CARD[0] * ($p['habits'][$way] ?? 0)),
        'You have said it before' => -MCC_COURT_AGAIN * ($c['court']['used'][$way] ?? 0), 'You kept them waiting' => $c['court']['carry']]);
}

/** What can be said now: [way => ['label', 'win', 'lose', 'chance' (100: it cannot go wrong), 'parts']]. */
function law_says(array $me, array $p, array $c): array
{
    $stage = law_stage($c);
    $ev = $stage['e'] === null ? null : $c['evidence'][$stage['e']];
    $book = $stage['at'] === 'evidence' ? law_words($ev['kind']) + ($c['court']['law'] > 0 ? ['law' => law_words('law')] : []) + ['truth' => law_words('truth'), 'quiet' => law_words('quiet')] : law_words($stage['at']);
    if ($ev !== null && isset($c['prep']['alibi']) && $c['prep']['alibi']['e'] === $stage['e']) {
        $book = ['alibi' => law_words('alibi')] + $book;
    }
    $out = [];
    foreach ($book as $way => $lines) {
        $line = $lines[($c['id'] + $c['court']['round']) % count($lines)];
        $parts = law_odds_parts($way, $me, $p, $c);
        $base = $way === 'alibi' ? MCC_LAW_ALIBI[$c['prep']['alibi']['by']] + 6 : MCC_COURT_BASE - ($way === 'law' ? 8 : 0);
        $out[$way] = ['label' => $line[0], 'win' => $line[1], 'lose' => $line[2], 'chance' => $line[2] === '' ? 100 : max(10, min(90, $base + array_sum($parts))), 'parts' => $line[2] === '' ? [] : $parts];
    }
    return $out;
}

/** Move the jury. Returns how far each of the six went. */
function law_move(array &$jury, string $way, bool $ok): array
{
    $moves = [];
    foreach ($jury as &$j) {
        [, $likes, $hates] = law_words('jurors')[$j['j']];
        $some = fn (int $percent): int => random_int(1, 100) <= $percent ? 1 : 0;
        $by = match (true) {
            $way === 'quiet' => -$some(18),
            $way === 'law' => $ok ? ($likes === 'logic' ? 1 : 0) : -$some(45),
            $way === 'alibi' => $ok ? 1 + (in_array($likes, ['logic', 'doubt'], true) ? 1 : 0) : -1 - ($likes === 'truth' ? 1 : 0),
            $way === 'truth' => $likes === 'truth' ? 2 : ($hates === 'truth' ? -1 : $some(35)),
            $ok => $likes === $way ? MCC_COURT_MOVES['like'] : ($hates === $way ? -1 : $some(MCC_COURT_MOVES['some'])),
            default => $hates === $way ? -2 : ($likes === $way ? -$some(35) : -$some(MCC_COURT_MOVES['flat'])),
        };
        $was = $j['mood'];
        $j['mood'] = max(-3, min(3, $was + $by));
        $moves[] = $j['mood'] - $was;
    }
    return $moves;
}

/** Say something. $round is the round the page was showing. */
function law_argue(int $userid, int $seq, int $round, string $way): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $round, $way): string {
        if ($c === null || $p['state'] !== 'trial' || $c['court']['round'] !== $round) {
            return 'They have gone on to the next thing.';
        }
        $say = law_says($me, $p, $c)[$way] ?? null;
        if ($say === null) {
            return 'You cannot say that here.';
        }
        $stage = law_stage($c);
        $room = &$c['court'];
        $ok = $say['chance'] >= 100 || random_int(1, 100) <= $say['chance'];
        $moves = law_move($room['jury'], $way, $ok);
        $names = law_names($c);
        if ($stage['e'] !== null) {
            $it = &$c['evidence'][$stage['e']];
            $names['name'] = law_called($it);
            if ($way === 'truth' || $way === 'quiet' || !$ok) {
                $room['proved'] += law_weight($it) * ($way === 'quiet' ? 0.7 : 1);
                $it['court'] = 'proved';
            } else {
                $it['court'] = $way === 'law' ? 'struck' : 'answered';
            }
        }
        $room['truth'] += $way === 'truth' ? 1 : 0;
        $room['law'] -= $way === 'law' ? 1 : 0;
        $room['carry'] = $way === 'quiet' ? MCC_COURT_QUIET : 0;
        $room['used'][$way] = ($room['used'][$way] ?? 0) + 1;
        $room['round']++;
        $text = law_say($ok ? $say['win'] : $say['lose'], $names);
        $room['log'][] = [$say['label'], $ok ? 1 : 0, $say['chance'], $moves, $text];
        if ($stage['at'] !== 'close') {
            return play_outcome($way === 'truth' || $way === 'quiet' ? 'info' : ($ok ? 'win' : 'lose'), $way === 'truth' ? 'You own up to it' : ($way === 'quiet' ? 'You let it go by' : ($ok ? 'That landed' : 'That did not land')), e($text));
        }
        return law_verdict($me, $p, $c, e($text), $later);
    });
}

/** Which way each of the six votes: 1 to let you go. $lean is the chance in 100 of that from somebody who still cannot say. */
function law_votes(array $room, int $lean): array
{
    $over = max(0, $room['truth'] - 1);
    return array_map(fn (array $j): int => $j['mood'] > $over || ($j['mood'] === 0 && $over === 0 && random_int(1, 100) <= $lean - 25 * $room['truth']) ? 1 : 0, $room['jury']);
}

/** Six slips of paper. */
function law_verdict(array $me, array &$p, array &$c, string $before, array &$later): string
{
    $judge = law_words('judges')[$c['judge']];
    $lean = 50 + ($judge['kind'] ? 12 : 0) - ($judge['fits'] ? 8 : 0) + (($c['prep']['envelope'] ?? 0) === 1 ? 25 : 0);      // for those who still cannot say, the summing-up decides
    $votes = law_votes($c['court'], $lean);
    $free = array_sum($votes);
    $c['court']['votes'] = $votes;
    // what was leaned on goes on the prosecutor's card, and what was not is slowly forgotten
    $card = [];
    foreach (['heart', 'logic', 'doubt', 'show', 'law', 'alibi'] as $way) {
        $n = max(0, ($p['habits'][$way] ?? 0) + (isset($c['court']['used'][$way]) ? $c['court']['used'][$way] : -1));
        if ($n > 0) {
            $card[$way] = min(6, $n);
        }
    }
    $p['habits'] = $card;
    if ($free >= 3) {
        return law_free($me, $p, $c, $free === 3 ? 'hung' : 'walked', $later, $before);
    }
    $c['court']['proved'] = max(1, $c['court']['proved']);
    $s = law_sentence($p, $c);
    $said = $before . ' ' . e($judge['sums']) . ' ' . e(law_say(law_words('verdicts')['guilty'][1], law_names($c)));
    if ($s['only']) {
        $f = law_fine($c['userid'], $s['fine']);
        $jail = $f['minutes'] > 0 ? law_jail($c['userid'], $f['minutes'], 'Could not pay a fine') : 0;
        law_close($p, $c, 'guilty', ['money' => -$f['paid'], 'jail' => $jail], $later);
        return play_outcome('lose', 'Guilty, and a fine', $said . ' There was not much of it proved, and so there is not much to pay.', ['money' => -$f['paid'], 'jail' => $jail]);
    }
    $p['state'] = 'guilty';
    return play_outcome('lose', 'Guilty', $said);
}

/** Out by the front door. */
function law_free(array $me, array &$p, array &$c, string $verdict, array &$later, string $before = ''): string
{
    global $db;
    $userid = $c['userid'];
    $back = $verdict === 'hung' ? 0 : intdiv((int)$c['prep']['fee'], 2);
    $exp = $verdict === 'hung' ? 0 : (int)bonus_apply(max(2, (int)round(streets_unit($me['level']) * ($verdict === 'dismissed' ? 1.4 : 1.1))), $userid, 'exp_gain');
    wallet_give($userid, 'money', $back);
    $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
    if ($verdict !== 'hung') {
        heat_change($userid, fn (): array => ['points' => 0]);
    }
    law_close($p, $c, $verdict, ['money' => $back, 'exp' => $exp], $later);
    [$title, $text] = law_words('verdicts')[$verdict];
    return play_outcome($verdict === 'hung' ? 'win' : 'jackpot', $title, ($before === '' ? '' : $before . ' ') . e(law_say($text, law_names($c))) . ($back > 0 ? ' The city pays half of what your lawyer cost you.' : ''), ['money' => $back, 'exp' => $exp]);
}

/** What the judge has in mind: ['severity', 'fine', 'only' => just that, 'minutes', 'half', 'days', 'conditions']. */
function law_sentence(array $p, array $c): array
{
    $s = law_severity((float)$c['court']['proved'], $p, $c);
    $fine = days_share(law_fine_percent($s), $c['level']);
    return ['severity' => $s, 'fine' => $fine, 'only' => $s <= 2, 'minutes' => min(MCC_LAW_CELL, 10 + 5 * $s), 'half' => intdiv($fine, 2), 'days' => MCC_LAW_TERMS, 'conditions' => $s >= 8 ? 3 : 2];
}

/** Found guilty: the cell, or a fine and a week of conditions. */
function law_choose(int $userid, int $seq, string $way): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $way): string {
        if ($c === null || $p['state'] !== 'guilty' || !in_array($way, ['inside', 'terms'], true)) {
            return 'That is not what you were asked.';
        }
        $s = law_sentence($p, $c);
        $judge = law_words('judges')[$c['judge']]['name'];
        if ($way === 'inside') {
            $n = law_jail($userid, $s['minutes'], 'Sent down by ' . $judge);
            law_close($p, $c, 'guilty', ['jail' => $n], $later);
            return play_outcome('lose', 'You go down the stairs', 'They are the only stairs in the building without a carpet. <a href="inside.php">There are things to do down there</a>.', ['jail' => $n]);
        }
        $f = law_fine($userid, $s['half']);
        $jail = $f['minutes'] > 0 ? law_jail($userid, $f['minutes'], 'Could not pay a fine') : 0;
        law_terms_start($p, $s['days'], $s['conditions']);
        law_close($p, $c, 'guilty', ['money' => -$f['paid'], 'jail' => $jail, 'days' => $s['days']], $later);
        return play_outcome('info', 'A week on your honour', e($judge) . ' reads out the conditions, and has you say them back.', ['money' => -$f['paid'], 'jail' => $jail]);
    });
}
