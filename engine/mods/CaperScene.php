<?php
declare(strict_types=1);

/**
 * LMCodes: a crime done properly. The sums and the constants are at the head of engine/mods/Caper.php, the words in engine/capers/book.php.
 *
 * caper_open() sets a job up and costs nothing. The brave goes when the player first acts. From then on there is one job
 * for each player, and caper_choose() answers whatever is in front of them, once: `seq` is the moment they were looking at.
 */
/** The book: ['touch' => ['in' => [way, ...], 'moments' => [id => ['title', 'text', 'fig', 'ways' => [way, way]]]], ...]. A way is ['label', 'stat', 'odds', 'pay', 'risk', 'good', 'bad']. */
function caper_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    $trade = $id = '';
    $way = function (string $line): array {
        [$label, $stat, $odds, $pay, $risk, $good, $bad] = array_map('trim', explode('|', $line));
        return ['label' => $label, 'stat' => $stat, 'odds' => (int)$odds, 'pay' => (int)$pay, 'risk' => $risk, 'good' => $good, 'bad' => $bad];
    };
    foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/capers/book.php') as $line) {
        $rest = substr($line, 2);
        switch ($line === '' ? '' : substr($line, 0, 2)) {
            case '':
                break;
            case '= ':
                $book[$trade = $rest] = ['in' => [], 'moments' => []];
                break;
            case '@ ':
                $book[$trade]['in'][] = $way($rest);
                break;
            case '# ':
                $id = $trade . ':' . strtolower(preg_replace('/[^a-z]/i', '', $rest));
                $book[$trade]['moments'][$id] = ['title' => $rest, 'text' => '', 'fig' => '', 'ways' => []];
                break;
            case '> ':
                $book[$trade]['moments'][$id]['ways'][] = $way($rest);
                break;
            default:
                if (str_starts_with($line, 'fig ')) {
                    $book[$trade]['moments'][$id]['fig'] = substr($line, 4);
                } else {
                    $book[$trade]['moments'][$id]['text'] .= ($book[$trade]['moments'][$id]['text'] === '' ? '' : ' ') . $line;
                }
        }
    }
    return $book;
}

/** A moment by its id, or null if it has been taken out of the book. */
function caper_moment(string $id): ?array
{
    return caper_book()[explode(':', $id)[0]]['moments'][$id] ?? null;
}

/** How many decisions a crime takes, or 0 if one press is all there is to it. $taught: with an old hand in that trade you can take your time over anything. */
function caper_steps(int $brave, bool $taught = false): int
{
    if ($brave < MCC_SCENE_FROM && !$taught) {
        return 0;
    }
    $n = 0;
    foreach (MCC_SCENE_LENGTH as $from => $steps) {
        $n = $brave >= $from ? $steps : $n;
    }
    return $n;
}

/** What one decision starts from, so that $steps of them are as likely to end badly as one press with this chance. */
function caper_step_chance(int $chance, int $steps): float
{
    return MCC_SCENE_CARE + 100 - 200 * (1 - (max(0, min(100, $chance)) / 100) ** (1 / $steps));
}

/**
 * The real chance of a way, as it is rolled, and why: ['chance', 'stat' => points from the stat it asks for]. $base is from
 * caper_step_chance(), $job has 'marks' and 'look'.
 */
function caper_way_odds(array $way, float $base, array $job, array $who, int $heat): array
{
    $stat = (int)round(caper_skill($way['stat'], $who) * MCC_SCENE_STATS);
    $n = $base + $way['odds'] + $stat - MCC_SCENE_MARK * $job['marks'] + ($job['look'] ? MCC_SCENE_LOOK['points'] : 0) - MCC_SCENE_HEAT * max(0, $heat - 2);
    return ['chance' => (int)floor(max(5, min(95, $n))), 'stat' => $stat];
}

/** Percent of the crime's own pay that is in the player's hands: what they would leave with now. */
function caper_hand(array $job): int
{
    return (int)floor(max(10, $job['pot']) * ($job['step'] >= $job['steps'] ? 100 : MCC_SCENE_HAND * $job['step'] / $job['steps']) / 100);
}

/** The crime's row as a scene needs it. */
function caper_crime(int $crime): ?array
{
    global $db;
    return $db->row('SELECT `c`.*, `i`.`itmname`, `g`.`cgNAME`, `g`.`craft` FROM `crimes` AS `c` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `c`.`crimeSUCCESSITEM` LEFT JOIN `crimegroups` AS `g` ON `g`.`cgID` = `c`.`crimeGROUP` WHERE `c`.`crimeID` = ?', [$crime]);
}

/** The player as crimes see them. With $lock their row is held. */
function caper_player(int $userid, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT `u`.`level`, `u`.`crimexp`, `u`.`exp`, `u`.`will`, `u`.`jail`, `u`.`hospital`, `u`.`location`, `u`.`hp`, `u`.`maxhp`, `u`.`brave`, `u`.`maxbrave`, `s`.`IQ`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour` FROM `users` AS `u`
                     INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
}

/** The chance one press would have, without what the stats add (each choice has its own), or null when the crime's sum is broken. */
function caper_press_chance(array $c, array $who, array $row, int $extra): ?int
{
    $points = caper_points(caper_of($c), $who, $row);
    $points['stats'] = wake_mark($row, (int)($c['crimeID'] ?? 0))[0] ?? 0;
    try {
        return crime_odds((string)$c['crimePERCFORM'], $who, $extra, array_sum($points))['chance'];
    } catch (FormulaError) {
        return null;
    }
}

/** Set a job up. Null, or why not. A job already begun is left as it is and the player goes back to it. */
function caper_open(int $userid, int $crime): ?string
{
    global $db;
    $c = caper_crime($crime);
    if ($c === null) {
        return 'There is nothing to plan about that one.';
    }
    if (weather_crime_shut($c, weather_city_of($userid)) !== '') {
        return 'Wrong time of day for that one.';
    }
    $bonus = bonus_percent($userid, 'crime_success');
    return $db->transaction(function () use ($db, $userid, $crime, $c, $bonus): ?string {
        $me = caper_player($userid, true);
        if ($me === null || $me['jail'] > 0 || $me['hospital'] > 0) {
            return 'No crimes from a cell or a hospital bed.';
        }
        $row = caper_row($userid, true);
        if ($row['job'] !== null && ($row['job']['step'] > 0 || isset($row['job']['snag']))) {
            return null;
        }
        $trade = caper_of($c);
        $steps = caper_steps((int)$c['crimeBRAVE'], isset(elder_mine($row)[$trade]));
        if ($steps === 0) {
            return 'There is nothing to plan about that one.';
        }
        if ((int)$me['brave'] < (int)$c['crimeBRAVE']) {
            return 'You do not have enough brave for this one. It comes back every five minutes.';
        }
        $done = (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $crime], 0);
        $chance = caper_press_chance($c, $me, $row, crime_extra(0, $bonus, $done, 0)['chance']);
        if ($chance === null) {
            return 'This crime has not been set up correctly. Please tell a member of staff.';
        }
        if ($chance < MCC_SCENE_CHANCE) {
            return 'You can think about this one all night. It is still beyond you. Come back when it is at least ' . MCC_SCENE_CHANCE . '% on a good day.';
        }
        $book = caper_book();
        $all = array_keys(($book[$trade]['moments'] ?? []) + $book['any']['moments']);
        $fresh = array_values(array_diff($all, $row['seen'])) ?: $all;
        shuffle($fresh);
        // more than it needs: one for whoever can let a moment pass, and one for whoever stays for another thing
        $ahead = array_slice(array_values(array_unique([...$fresh, ...$row['seen']])), 0, $steps + (elder_open($row, [], ['more']) ? 1 : 0));
        $row['job'] = ['before' => $row['job']['before'] ?? $row['last'], 'crime' => $crime, 'trade' => $trade, 'step' => 0, 'steps' => $steps, 'ahead' => $ahead, 'pot' => 100, 'marks' => 0, 'look' => false, 'passed' => false, 'seen' => 0, 'hurt' => 0, 'paid' => false, 'said' => '']
            + (($note = elder_notice($row, $steps)) !== null ? ['note' => $note] : []);
        $row['last'] = $crime;
        caper_save($userid, $row);
        return null;
    });
}

/** The ways open at this moment: the book's, keyed as the buttons send them. */
function caper_ways(array $job): array
{
    if ($job['step'] === 0) {
        return caper_book()[$job['trade']]['in'];
    }
    return caper_moment($job['ahead'][$job['step'] - 1] ?? '')['ways'] ?? [];
}

/**
 * Do something. $key is 0, 1 or 2 for a way, or 'look', 'pass', 'leave'. Returns ['why' => reason nothing happened], or
 * ['on' => true, 'ok' => bool, 'text'] while the job goes on, or what it came to: ['end' => 'win', 'leave', 'run', 'jail' or 'off', 'text',
 * 'crime' => row, 'money', 'crystals', 'exp', 'item', 'jail', 'hurt', 'learned', 'rank_up', 'streak'].
 */
function caper_choose(int $userid, int $seq, string $key): array
{
    global $db;
    $bonus = ['pay' => bonus_percent($userid, 'crime_pay'), 'chance' => bonus_percent($userid, 'crime_success')];
    $heat = heat_facts($userid)['level'];
    $c = null;
    $later = [];
    $out = $db->transaction(function () use ($db, $userid, $seq, $key, $bonus, $heat, &$c, &$later): array {
        $later = [];
        $me = caper_player($userid, true);
        $row = caper_row($userid, true);
        $job = $row['job'];
        if ($me === null || $job === null || $row['seq'] !== $seq) {
            return ['why' => 'That moment has passed.'];
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return ['why' => 'You are going nowhere.'];
        }
        $c = caper_crime($job['crime']);
        if ($c === null || (!($ways = caper_ways($job)) && !isset($job['done']) && !isset($job['snag']))) {                 // staff took the crime, or the book lost the page
            $row['job'] = null;
            caper_save($userid, $row);
            return ['why' => 'The job fell through. Nobody is quite sure why.'];
        }
        $cost = (int)$c['crimeBRAVE'];
        $level = caper_level((int)($row['skill'][$job['trade']] ?? 0));
        $end = '';
        $jailed = 0;
        $text = '';
        $hp = 0;
        $slip = '';
        $ways += elder_ways($row, $job);
        $techs = elder_known($row);
        $still = function (array $job, string $title, string $text, bool $ok = true) use (&$row, $userid): array {          // the job goes on from here
            $job['said'] = '';
            $row['job'] = $job;
            caper_save($userid, $row);
            return ['on' => true, 'ok' => $ok, 'title' => $title, 'text' => $text];
        };
        if (isset($job['snag'])) {                                      // it has ended badly, and there is a way to stay in it
            $t = elder_open($row, $job, ['slip'])[$key] ?? null;
            if ($t === null) {
                if ($key !== 'take') {
                    return ['why' => 'There is no way round this one.'];
                }
                $end = $job['snag'];
                $text = $job['bad'];
            } else {
                $l = elder_words($t['trade'])['learn'][$t['n']];
                $job['used'][] = $key;
                unset($job['snag'], $job['bad']);
                if ($t['by'] === 'hp') {
                    $hp = min((int)$me['hp'] - 1, max(1, (int)round((int)$me['maxhp'] * elder_figure($t, 'hp', $job['trade']) / 100)));
                    if ($hp < 1) {
                        return ['why' => 'You have nothing left to go through them with.'];
                    }
                    $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$hp, $userid]);
                    $job['hurt'] += $hp;
                } elseif ($t['by'] === 'heat') {
                    $later[] = ['heat', (string)elder_figure($t, 'heat', $job['trade'])];
                }
                $job['pot'] = elder_left($t, $job);
                $job['step']++;
                if ($job['step'] < $job['steps']) {
                    return ['hurt' => $hp] + $still($job, $t['name'], $l['good']);
                }
                $text = $l['good'];
                $end = 'win';
            }
        } elseif (isset($job['done'])) {                                // it is done, and there is something to be done about that
            $t = elder_last($row, $job)[$key] ?? null;
            if ($t === null) {
                if ($key !== 'home') {
                    return ['why' => 'It is done. Go home.'];
                }
                $end = 'win';
                $text = 'You close the door behind you, the way a person does who lives there.';
            } else {
                $l = elder_words($t['trade'])['learn'][$t['n']];
                $job['used'][] = $key;
                if ($t['kind'] === 'tidy') {
                    $job['pot'] = max(10, $job['pot'] - elder_figure($t, 'pot', $job['trade']));
                    $job['tidy'] = true;
                    $end = 'win';
                    $text = $l['good'];
                } else {
                    unset($job['done']);
                    $job['base'] = $job['steps']++;
                    $job['more'] = elder_figure($t, 'pay', $job['trade']);
                    return $still($job, $t['name'], $l['good']);
                }
            }
        } elseif (isset($techs[$key]) && $techs[$key]['kind'] === 'dodge') {
            $t = elder_open($row, $job, ['dodge'])[$key] ?? null;
            if ($t === null || $job['step'] === 0) {
                return ['why' => 'Not here.'];
            }
            if ($t['by'] === 'brave' ? !bar_spend($userid, 'brave', elder_brave($t, $job, $cost)) : false) {
                return ['why' => 'You have not the brave left to sit and wait.'];
            }
            $job['used'][] = $key;
            $job['pot'] = elder_left($t, $job);
            $job['step']++;
            $text = elder_words($t['trade'])['learn'][$t['n']]['good'];
            if ($job['step'] < $job['steps']) {
                return $still($job, $t['name'], $text);
            }
            if (!isset($job['more']) && elder_last($row, $job)) {
                return $still(['done' => 1] + $job, $t['name'], $text);
            }
            $end = 'win';
        } elseif ($key === 'leave') {
            if ($job['step'] === 0) {
                $row['job'] = null;
                caper_save($userid, $row);
                return ['end' => 'off', 'text' => $job['look'] ? 'You have seen enough to know better. That cost you a little nerve.' : 'You think about it, and go home. It cost you nothing.', 'crime' => $c];
            }
            $end = 'leave';
        } elseif ($key === 'look') {
            if ($job['step'] !== 0 || $job['look']) {
                return ['why' => 'You have seen what there is to see.'];
            }
            $extra = max(1, (int)round($cost * MCC_SCENE_LOOK['cost'] / 100));
            if ((int)$me['brave'] < $cost + $extra || !bar_spend($userid, 'brave', $extra)) {
                return ['why' => 'You need ' . ($cost + $extra) . ' brave to look first and then do it.'];
            }
            $job['look'] = true;
            $job['said'] = '';
            $row['job'] = $job;
            caper_save($userid, $row);
            return ['on' => true, 'ok' => true, 'title' => 'You take a look', 'text' => 'You walk past it three times, in three different hats.'];
        } elseif ($key === 'pass') {
            if ($job['step'] === 0 || $job['passed'] || $level < 25) {
                return ['why' => 'There is no way round this one.'];
            }
            $job['passed'] = true;
            $next = array_pop($job['ahead']);                           // the spare one
            $job['ahead'][$job['step'] - 1] = $next;
            $row['job'] = $job;
            caper_save($userid, $row);
            return ['on' => true, 'ok' => true, 'title' => 'Not that one', 'text' => 'You have been here before. You let it go by, and there is something else behind it.'];
        } else {
            $way = $ways[$key] ?? null;
            if ($way === null) {
                return ['why' => 'That is not one of your choices.'];
            }
            $done = (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $job['crime']], 0);
            $chance = caper_press_chance($c, $me, $row, crime_extra(0, $bonus['chance'], $done, 0)['chance']);
            if ($chance === null) {
                return ['why' => 'This crime has not been set up correctly. Please tell a member of staff.'];
            }
            if (!$job['paid'] && !bar_spend($userid, 'brave', $cost)) {
                return ['why' => 'You do not have enough brave for this one. It comes back every five minutes.'];
            }
            $job['paid'] = true;
            $odds = caper_way_odds($way, caper_step_chance($chance, $job['base'] ?? $job['steps']), $job, $me, $heat)['chance'];
            if (isset($way['tech'])) {
                $job['used'][] = $way['tech'];
            }
            $job['bold'] = ($job['bold'] ?? 0) + ($key === '0' ? 1 : 0);
            $ok = random_int(1, 100) <= $odds;
            $text = $ok ? $way['good'] : $way['bad'];
            $luck = $ok ? 1 : random_int(1, 4);                           // of what goes wrong: half only costs something, a quarter you run, a quarter they have you
            if ($ok) {
                $job['pot'] += $way['pay'] + ($job['more'] ?? 0);
            } elseif ($luck <= 2) {
                $slip = $way['risk'];
                if ($way['risk'] === 'drop') {
                    $job['drop'] = true;
                    $job['pot'] = max(10, $job['pot'] - ($level >= 10 ? (int)round(MCC_SCENE_DROP * 0.6) : MCC_SCENE_DROP));
                } elseif ($way['risk'] === 'seen') {
                    $job['seen']++;
                    $job['marks']++;
                } else {
                    $hp = caper_hurt($userid, $me, $level);
                    $job['hurt'] += $hp;
                    $job['marks']++;
                }
            } else {
                $end = $luck === 3 ? 'run' : 'jail';
                if (elder_open($row, $job, ['slip'])) {
                    return $still(['snag' => $end, 'bad' => $text] + $job, $end === 'jail' ? 'They have you' : 'It is coming apart', $text, false);
                }
            }
            if ($end === '') {
                $job['step']++;
                if ($job['step'] < $job['steps']) {
                    $job['said'] = '';
                    $row['job'] = $job;
                    caper_save($userid, $row);
                    return ['on' => true, 'ok' => $ok, 'text' => $text, 'risk' => $slip, 'hurt' => $hp];
                }
                if (!isset($job['more']) && elder_last($row, $job)) {
                    return ['risk' => $slip, 'hurt' => $hp] + $still(['done' => 1] + $job, 'It is done', $text, $ok);
                }
                $end = 'win';
            }
        }

        // it is over
        $share = $end === 'win' || $end === 'leave' ? caper_hand($job) : 0;
        $clean = $end === 'win';
        $out = ['end' => $end, 'text' => $text, 'crime' => $c, 'money' => 0, 'crystals' => 0, 'exp' => 0, 'item' => '', 'jail' => 0, 'hurt' => $job['hurt'], 'seen' => $job['seen'], 'risk' => $slip, 'rank_up' => 0, 'share' => $share, 'tidy' => $job['tidy'] ?? false];
        $streak = crime_streak($userid);
        $done ??= (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $job['crime']], 0);
        if ($share > 0) {
            $pay = crime_extra($bonus['pay'] + (weather_crime_hours($c) !== '' ? MCC_WEATHER_HOURS_PAY : 0), 0, $done, $streak['streak'])['pay'];
            $out = array_merge($out, crime_pay($userid, $c, $pay, $share, $clean));
        }
        if ($clean) {
            $out['rank_up'] = crime_tally($userid, (int)$job['crime'], $done);
        } elseif ($end !== 'leave') {
            $out['ran'] = $streak['streak'];
            $db->exec('UPDATE `v4_crime_streak` SET `streak` = 0 WHERE `userid` = ?', [$userid]);
            if ($end === 'jail') {
                $out['jail'] = crime_jail($userid, $c);
            }
        }
        $out['learned'] = caper_learn($row, $job['trade'], $cost / max(1, (int)$me['maxbrave']), $end === 'win' ? 'scene' : ($end === 'leave' ? 'win' : 'part'), $clean ? MCC_CAPER_FIND['scene'] : 0);
        $out['learned']['more'] = wake_saw($userid, $row, $job['trade'], ['end' => $end, 'scene' => true, 'last' => $job['before'] ?? 0, 'seen' => $job['seen'] > 0, 'hurt' => $job['hurt'] > 0, 'drop' => !empty($job['drop']), 'look' => $job['look'],
            'bold' => ($job['bold'] ?? 0) >= $job['steps'], 'used' => $job['used'] ?? [], 'tidy' => $out['tidy']], $c, $cost / max(1, (int)$me['maxbrave']), $later);
        if ($end !== 'leave') {
            $out['said'] = crime_words($c, $end === 'run' ? 'fail' : $end, $row, $clean ? $streak['streak'] + 1 : 0, (int)$me['location']);
        }
        $met = array_slice($job['ahead'], 0, max(0, min($job['step'], $job['steps'] - 1)));
        $row['seen'] = array_slice(array_values(array_unique([...array_diff($row['seen'], $met), ...$met])), -7);
        $row['job'] = null;
        caper_save($userid, $row);
        return $out;
    });
    if (isset($out['end']) && $out['end'] !== 'off') {
        crime_after($userid, $c, $out['end'] === 'leave' ? 'win' : ($out['end'] === 'run' ? 'fail' : $out['end']), $out, $out['end'] === 'win' || $out['end'] === 'leave', $out['seen']);
        wake_after($userid, $later);
        if ($out['end'] === 'win') {
            progress_add($userid, 'capers');
        }
    } else {
        wake_after($userid, $later);
    }
    return $out;
}

/** What it came to, as a card. */
function caper_said(array $r, int $level = 0): string
{
    if (isset($r['why'])) {
        return play_outcome('info', 'Not now', e($r['why']));
    }
    $c = $r['crime'] ?? [];
    $line = e($r['text']);
    $slip = $r['risk'] ?? '';
    if (isset($r['on'])) {
        $cost = ['drop' => 'You have dropped some of it.', 'seen' => 'Somebody has seen your face. It gets harder from here.', 'hurt' => 'That hurt. It gets harder from here.'][$slip] ?? '';
        return play_outcome($r['ok'] ? 'win' : 'lose', $r['title'] ?? ($r['ok'] ? 'So far, so good' : 'It costs you, but you are still in it'), $line . ($cost !== '' ? " <b>{$cost}</b>" : ''), ['hp' => -($r['hurt'] ?? 0)]);
    }
    $more = ($level > 0 ? " <b>You are now level {$level}.</b>" : '') . (isset($r['learned']) ? caper_after($r['learned']) : '');
    $words = fn (string $end): string => $r['said'] ?? crime_versions((string)$c[MCC_CRIME_ENDS[$end]])[0];
    $gains = ['money' => $r['money'] ?? 0, 'crystals' => $r['crystals'] ?? 0, 'exp' => $r['exp'] ?? 0, 'item' => $r['item'] ?? ''];
    return match ($r['end']) {
        'off' => play_outcome('info', 'Another night', $line),
        'win' => play_outcome($r['rank_up'] > 0 || $r['learned']['find'] !== '' ? 'jackpot' : 'win', $r['rank_up'] > 0 ? 'Done properly, and you are now ' . crime_rank_a($r['rank_up']) : ($slip === '' ? 'Done properly' : 'Done, but not cleanly'),
            $line . (['drop' => ' <b>You drop some of it on the way out.</b>', 'seen' => ' <b>And somebody saw your face.</b>', 'hurt' => ' <b>That hurt.</b>'][$slip] ?? '') . ' ' . str_replace('{money}', number_format($r['money']), $words('win')) . $more, $gains),
        'leave' => play_outcome('win', 'You know when to leave', "Out the way you came, with {$r['share']}% of what there was. Nobody has ever been arrested for the rest." . $more, $gains),
        'jail' => play_outcome('lose', 'Caught', "{$line} " . $words('jail') . $more, ['jail' => $r['jail']]),
        default => play_outcome('lose', 'You run', "{$line} You leave with nothing but your hat. " . $words('fail') . $more),
    };
}
