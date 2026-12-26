<?php
declare(strict_types=1);

/**
 * LMCodes: a word in somebody's ear. The Hand (engine/mods/God.php) puts one idea in a resident's head, and that is all it does: what becomes of it is up to them.
 *
 * HOW IT GOES. The idea is a row in v4_god_ideas, one to a head. At each of their own turns (resident_lead()) they take it up, say no, or go on thinking, by odds that go with their temper
 * (MCC_WHISPER_ODDS) and with how much an idea like that is like them (MCC_WHISPER_LIKES). Whoever takes it up does it with their own turns, their own money and the functions any resident's turn has:
 * a train is paid for, a crime can go wrong, a vote can be lost, and whoever is courted or asked for peace answers for themselves. Then the story (god_idea_step()) looks at them on the days after, and
 * says what has truly changed since.
 *
 * `tries`, in the row: below MCC_WHISPER_TAKEN how often they have thought about it, and from there on MCC_WHISPER_TAKEN and how much of it they have done. Then MCC_WHISPER_NO, or MCC_WHISPER_DONE
 * with what came of it in `idea`, until the story has read it and clears it away.
 *
 * WHAT IT COSTS. One read by key at a turn of anybody who has nothing on their mind. PLAYERS: whoever an idea is about is a resident who is in the city, looked at again at the moment itself
 * (never resident_street(), which may pick a player). Nobody leaves, joins or stands up in a gang with a player in it, nobody takes a chair from somebody a player stands behind, and whoever a player is
 * counting on is not talked into a cell, a hospital, a move or a company (MCC_WHISPER_RISKY).
 */
const MCC_WHISPER_TAKEN = 100;
const MCC_WHISPER_NO = 200;
const MCC_WHISPER_DONE = 250;
const MCC_WHISPER_ODDS = [                 // temper => in a hundred turns, how many times they do it, and how many times they say no. The rest of the time they are still thinking
    'hot' => [75, 8], 'kind' => [45, 8], 'proud' => [30, 22], 'sly' => [35, 12], 'nervy' => [15, 6], 'cold' => [14, 20],
];
const MCC_WHISPER_LIKES = [                // percent of the first of those two, for an idea that is like them or is not
    'work' => ['hot' => 50, 'kind' => 130, 'cold' => 130, 'sly' => 70], 'crime' => ['hot' => 120, 'sly' => 150, 'kind' => 40, 'nervy' => 60], 'fight' => ['hot' => 130, 'proud' => 130, 'kind' => 25, 'nervy' => 40],
    'peace' => ['kind' => 150, 'nervy' => 150, 'hot' => 45, 'proud' => 40], 'chair' => ['proud' => 160, 'sly' => 130, 'nervy' => 40, 'kind' => 60], 'gang' => ['proud' => 130, 'nervy' => 50], 'leave' => ['nervy' => 130, 'cold' => 80],
    'court' => ['kind' => 130, 'cold' => 70, 'nervy' => 70], 'train' => ['proud' => 120, 'hot' => 110], 'go' => ['cold' => 80, 'nervy' => 70], 'firm' => ['cold' => 130, 'sly' => 120, 'nervy' => 60],
];
const MCC_WHISPER_ANSWER = ['kind' => 90, 'nervy' => 70, 'sly' => 60, 'hot' => 55, 'cold' => 50, 'proud' => 45];       // in a hundred, that somebody who is asked for peace, or to walk out, says yes
const MCC_WHISPER_THINK = 4 * 86400;       // how long it stays in a head that has not made itself up
const MCC_WHISPER_DO = 4 * 86400;          // how long they have to do it, once they have
const MCC_WHISPER_TIMES = ['train' => 8, 'work' => 10, 'court' => 3];      // turns it takes. Everything else is done or not done
const MCC_WHISPER_CITIES = 4;              // places to go that are offered
const MCC_WHISPER_DAYS = 12;               // for the story: thinking, doing and the days after. Most are over sooner
const MCC_WHISPER_AFTER = [18 * 3600, 30 * 3600];      // between two looks at what it led to...
const MCC_WHISPER_LOOKS = [3, 1];          // ...and how many of them there are, when they did it and when they did not
const MCC_WHISPER_RISKY = ['crime', 'fight', 'gang', 'chair', 'leave', 'join', 'firm', 'go'];      // not to somebody a player is counting on
const MCC_WHISPER_ANY = ['go', 'train', 'work', 'crime'];       // can always be tried, and says itself when it comes to nothing
const MCC_WHISPER_SAVING = 5;              // turns of saving that somebody who wants a gang may still be short of
/** key => [what the form says, how it reads after "Whispered to them:"]. A trip and a dream have theirs made up. */
const MCC_WHISPERS = [
    'train' => ['Train hard for a while', 'train hard'],
    'work' => ['Go straight for a while, and work', 'go straight, and work'],
    'crime' => ['Try a crime', 'try a crime'],
    'gang' => ['Start a gang of their own', 'start a gang'],
    'chair' => ['Stand up against the president of their gang', 'stand up against the president'],
    'leave' => ['Leave their gang', 'leave the gang'],
    'job' => ['Look for work at a company', 'look for work at a company'],
    'firm' => ['Look round for a company of their own', 'look round for a company of their own'],
    'peace' => ['Make peace with them', 'make peace with %s'],
    'fight' => ['Pick a fight with them', 'pick a fight with %s'],
    'court' => ['Ask them to walk out', 'ask %s to walk out'],
    'join' => ['Follow them into their gang', 'follow %s into their gang'],
];

/* ---- what can be said ---- */

/** Which kind of idea it is: 'go:3' is a 'go', and 'dream:iron' a 'dream'. */
function god_idea_kind(string $arg): string
{
    return explode(':', $arg)[0];
}

/** A want of theirs without its "wants": "to be known for their fists". */
function god_dream(string $key): string
{
    return (string)preg_replace('/^wants /', '', resident_words()['ambitions'][$key][0] ?? 'something else');
}

/** An idea in half a sentence, for titles and beats. */
function god_idea_says(string $arg, string $other = ''): string
{
    return match (god_idea_kind($arg)) {
        'go' => 'see ' . text_from_html(city_name((int)substr($arg, 3))),
        'dream' => 'want something else: ' . god_dream(substr($arg, 6)),
        default => sprintf(MCC_WHISPERS[$arg][1] ?? 'something', $other),
    };
}

/** What can be said to this one and could come to something: [arg => label]. One query, asked for the form, when it is said, and again when they get up to do it. */
function god_whisper_options(array $x): array
{
    global $db;
    if ($x['u'] === null) {
        return [];
    }
    [$id, $level, $gang] = [$x['id'], (int)$x['u']['level'], (int)$x['u']['gang']];
    $f = $db->row("SELECT `s`.`strength`, `s`.`agility`, `s`.`guard`, `m`.`saved`, `c`.`saved` AS `tin`, `c`.`rest`, `x`.`gang` AS `theirs`, `x`.`chair_at`, `x`.`form`, `g`.`gangPRESIDENT` AS `boss`, `h`.`firm` AS `hand`,
        EXISTS (SELECT 1 FROM `users` AS `p` WHERE `p`.`gang` = ? AND ? > 0 AND `p`.`user_level` <> 0) AS `players`, EXISTS (SELECT 1 FROM `v4_king_patrons` AS `k` WHERE `k`.`climber` = `g`.`gangPRESIDENT`) AS `backed`,
        EXISTS (SELECT 1 FROM `v4_residents` AS `br` WHERE `br`.`userid` = `g`.`gangPRESIDENT` AND `br`.`state` = 1) AS `boss_here`, EXISTS (SELECT 1 FROM `v4_sieges` AS `si` WHERE `si`.`state` IN ('called', 'on') AND (`si`.`a` = ? OR `si`.`b` = ?)) AS `siege`,
        EXISTS (SELECT 1 FROM `v4_firm_staff` AS `fs` WHERE `fs`.`userid` = ?) AS `post`, EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = ? AND `o`.`state` <> 'closed') AS `owns`, EXISTS (SELECT 1 FROM `v4_hall_terms` AS `t` WHERE `t`.`userid` = ? AND `t`.`closed` = 0 AND `t`.`ousted` = 0) AS `don`,
        EXISTS (SELECT 1 FROM `v4_firms` AS `w` WHERE `w`.`npc` = 1 AND `w`.`state` = 'open' AND `w`.`city` = ?) AS `works`, (SELECT GROUP_CONCAT(`ci`.`cityid`) FROM `cities` AS `ci` WHERE `ci`.`cityminlevel` <= ? AND `ci`.`cityid` NOT IN (?, ?)) AS `cities`
        FROM (SELECT ? AS `id`) AS `one` LEFT JOIN `userstats` AS `s` ON `s`.`userid` = `one`.`id` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `one`.`id` LEFT JOIN `v4_resident_club` AS `c` ON `c`.`userid` = `one`.`id` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `one`.`id`
        LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = ? LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`", [$gang, $gang, $gang, $gang, $id, $id, $id, (int)$x['r']['home'], $level, (int)$x['u']['location'], (int)$x['r']['home'], $id, $gang]);
    $most = resident_stat_most($id, $level);
    $chief = $gang > 0 && (int)$f['boss'] === $id;
    $busy = (int)$f['post'] + (int)$f['owns'] + (int)$f['don'] > 0;
    $can = ['work', 'crime'];
    min((float)$f['strength'], (float)$f['agility'], (float)$f['guard']) < $most * 0.995 && array_unshift($can, 'train');
    $short = MCC_GANG_PRICE - (int)$f['tin'] - (int)$f['saved'];
    $gang === 0 && $level >= 5 && $short <= MCC_WHISPER_SAVING * intdiv(resident_pocket($level), 6) && $can[] = 'gang';
    if ($gang > 0 && $f['theirs'] !== null && !$chief && (int)$f['players'] === 0) {
        [, $days, $peace] = MCC_CLUB_VOTE;                               // a vote by the rules any resident has: all of them but the drive for it
        (int)$x['u']['daysingang'] >= $days && (int)$f['rest'] <= time() && ((int)$f['chair_at'] <= time() - $peace || (int)$f['form'] <= -2) && (int)$f['backed'] + (int)$f['siege'] === 0 && (int)$f['boss_here'] === 1 && $can[] = 'chair';
        $can[] = 'leave';
    }
    !$busy && !$chief && $f['hand'] === null && (int)$f['works'] === 1 && $can[] = 'job';
    !$busy && (int)$f['saved'] >= 1.2 * god_firm_least($level) && $can[] = 'firm';
    $out = array_map(fn (string $k): string => MCC_WHISPERS[$k][0], array_combine($can, $can));
    $cities = array_map(intval(...), array_filter(explode(',', (string)$f['cities'])));
    usort($cities, fn (int $a, int $b): int => crc32("go/{$id}/{$a}") <=> crc32("go/{$id}/{$b}"));      // the same few for the same one, or what was offered would not be there when it is chosen
    foreach (array_slice($cities, 0, MCC_WHISPER_CITIES) as $c) {
        $out["go:{$c}"] = 'See ' . text_from_html(city_name($c));
    }
    foreach (array_diff(array_keys(resident_words()['ambitions']), [(string)$x['r']['ambition']]) as $k) {
        $out["dream:{$k}"] = 'Another dream: ' . god_dream($k);
    }
    return $out;
}

/** What the cheapest company somebody of this level may open costs. */
function god_firm_least(int $level): int
{
    return min([PHP_INT_MAX, ...array_column(array_filter(MCC_FIRMS, fn (array $k): bool => $k['class'] === 1 && $k['level'] <= $level), 'price')]);
}

/** What can be said to this one about that one. One query. Before anybody has been chosen it is everything there is: which of it can be is asked again. */
function god_whisperof_options(array $x): array
{
    global $db;
    $all = array_map(fn (string $k): string => MCC_WHISPERS[$k][0], ['peace' => 'peace', 'fight' => 'fight', 'court' => 'court', 'join' => 'join']);
    if ($x['u'] === null || $x['ou'] === null) {
        return $all;
    }
    [$a, $b, $mine, $theirs] = [$x['id'], $x['other'], (int)$x['u']['gang'], (int)$x['ou']['gang']];
    $f = $db->row("SELECT `la`.`last` AS `a_last`, `la`.`house` AS `a_house`, `la`.`spouse` AS `a_spouse`, `la`.`sweet` AS `a_sweet`, `lb`.`last` AS `b_last`, `lb`.`house` AS `b_house`, `lb`.`spouse` AS `b_spouse`, `lb`.`sweet` AS `b_sweet`, `t`.`kind` AS `tie`, `x`.`gang`, `x`.`members`, `x`.`charter`, `g`.`gangCAPACITY` AS `room`,
        COALESCE(`gc`.`cityminlevel`, 1) AS `gate`, COALESCE(`oc`.`cityminlevel`, 1) AS `road`, `me`.`gangPRESIDENT` AS `boss`,
        EXISTS (SELECT 1 FROM `users` AS `p` WHERE `p`.`gang` IN (?, ?) AND `p`.`gang` > 0 AND `p`.`user_level` <> 0) AS `players`, EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = ?) OR (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = ?)) AS `war`
        FROM (SELECT ? AS `a`, ? AS `b`) AS `two` LEFT JOIN `v4_lives` AS `la` ON `la`.`userid` = `two`.`a` LEFT JOIN `v4_lives` AS `lb` ON `lb`.`userid` = `two`.`b` LEFT JOIN `v4_resident_ties` AS `t` ON `t`.`a` = LEAST(`two`.`a`, `two`.`b`) AND `t`.`b` = GREATEST(`two`.`a`, `two`.`b`)
        LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = ? LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `cities` AS `gc` ON `gc`.`cityid` = `x`.`city` LEFT JOIN `cities` AS `oc` ON `oc`.`cityid` = ? LEFT JOIN `gangs` AS `me` ON `me`.`gangID` = ?",
        [$mine, $theirs, $mine, $theirs, $theirs, $mine, $a, $b, $theirs, (int)$x['ou']['location'], $mine]);
    $level = (int)$x['u']['level'];
    $reach = $x['u']['location'] === $x['ou']['location'] || (int)$f['road'] <= $level;      // they may live where the other one does not let everybody in
    $sore = $f['tie'] === 'feud' || ((int)$f['war'] === 1 && $mine > 0 && $theirs > 0);
    $one = fn (string $k, array $u): array => ['userid' => (int)$u['userid'], 'gender' => $u['gender'], 'last' => $f["{$k}_last"] ?? life_last((string)$u['username']), 'house' => (int)$f["{$k}_house"], 'spouse' => (int)$f["{$k}_spouse"], 'gone' => 0];
    $can = [
        'peace' => $reach && ((int)$x['r']['rival'] === $b || (int)$x['or']['rival'] === $a || $f['tie'] !== null),
        'fight' => $reach && ($mine === 0 || ($mine !== $theirs && (int)$f['war'] === 0)),       // a fight in a war costs a gang its respect, and there may be a player in it
        'court' => $reach && !$sore && (int)$f['a_sweet'] + (int)$f['b_sweet'] === 0 && (int)$x['r']['rival'] !== $b && (int)$x['or']['rival'] !== $a && life_could($one('a', $x['u']), $one('b', $x['ou'])),
        'join' => $f['gang'] !== null && $mine !== $theirs && (int)$f['players'] === 0 && (int)$f['boss'] !== $a && (int)$f['room'] > (int)$f['members'] + MCC_RESIDENT_GANG_KEEP && $level >= max((int)$f['gate'], (int)(resident_charter((string)$f['charter'])[4] ?? 0)),
    ];
    return array_intersect_key($all, array_filter($can));
}

/** Of a hundred of their turns, in how many this one takes such an idea up, and in how many they say no: [yes, no]. */
function god_idea_odds(string $temper, string $arg): array
{
    [$yes, $no] = MCC_WHISPER_ODDS[$temper] ?? MCC_WHISPER_ODDS['sly'];
    return [(int)min(95 - $no, max(4, round($yes * (MCC_WHISPER_LIKES[god_idea_kind($arg)][$temper] ?? 100) / 100))), $no];
}

/** Why not, or null: they have something on their mind already, or a player would be the one to pay for it. */
function god_idea_bar(array $x, bool $lock): ?string
{
    global $db;
    if ($db->value('SELECT 1 FROM `v4_god_ideas` WHERE `userid` = ?', [$x['id']]) !== null) {
        return 'They have something on their mind already. One idea at a time.';
    }
    return god_idea_risk($x, $lock);
}

function god_idea_risk(array $x, bool $lock): ?string
{
    global $db;
    $kind = god_idea_kind($x['arg']);
    if ($kind === 'court') {                                             // as for bringing two together
        return god_stands_against([$x['id'], $x['other']]) ? 'One of them is on a ballot against a player. Not until it is counted.' : god_wed_no($x['id'], $x['other'], $lock);
    }
    if (!in_array($kind, MCC_WHISPER_RISKY, true)) {
        return null;
    }
    $them = match ($kind) {                                              // and whoever would lose by it
        'fight' => $x['other'],
        'chair' => (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [(int)$x['u']['gang']], 0),
        default => 0,
    };
    if (in_array($kind, ['gang', 'chair', 'firm'], true) && god_stands_against(array_filter([$x['id'], $them]))) {
        return 'They would be thought more of for it, or somebody else would, in the middle of a ballot against a player. Not until it is counted.';
    }
    if ($kind === 'chair' && god_war_players([(int)$x['u']['gang']], $lock)) {      // whoever loses the vote may walk out with their friends, and there is a war in that (resident_gang_walk())
        return 'That gang has a player at the door, behind its president or among its friends by treaty. If it split it could come to a war.';
    }
    if (in_array($kind, ['gang', 'chair'], true) && ($why = god_chair_risk($x['id'], $kind === 'chair' ? (int)$x['u']['gang'] : 0, $lock)) !== null) {
        return $why;
    }
    return god_counted_on(array_values(array_filter([$x['id'], $them])), $lock) ?? ($kind === 'fight' && god_war_risk($x['id'], $them, $lock) ? 'Each of them has a gang, or family who do, and there is a player in one. It could come to a war.' : null);
}

function god_idea_plan(array $x): array
{
    [$yes, $no] = god_idea_odds((string)$x['r']['temper'], $x['arg']);
    $kind = god_idea_kind($x['arg']);
    $name = resident_plain((string)$x['u']['username']);
    $them = $x['ou'] === null ? '' : resident_plain((string)$x['ou']['username']);
    $seed = "{$x['id']}/{$x['arg']}";
    return [god_line('whisper', "temper_{$x['r']['temper']}", $seed, ['name' => $name]),
        'Of ten people like that, about ' . max(1, min(9, (int)round(10 * $yes / ($yes + $no)))) . ' would do it in the end.',
        god_line('whisper', "plan_{$kind}", $seed, ['name' => $name, 'other' => $them]),
        'It is only an idea. In ' . intdiv(MCC_WHISPER_THINK, 86400) . ' days, if nothing has come of it, they will have forgotten what it was.'];
}

function god_idea_go(array $x, int $act, int $now): array
{
    global $db;
    $kind = god_idea_kind($x['arg']);
    [$name, $them] = [resident_plain((string)$x['u']['username']), $x['ou'] === null ? '' : resident_plain((string)$x['ou']['username'])];
    $db->insert('v4_god_ideas', ['userid' => $x['id'], 'act' => $act, 'idea' => $kind === 'go' ? 'go' : $x['arg'], 'other' => $x['other'], 'city' => $kind === 'go' ? (int)substr($x['arg'], 3) : 0, 'tries' => 0, 'until' => $now + MCC_WHISPER_THINK]);
    if (resident_awake((int)$x['r']['starts'], $now)) {                  // it is their next thought but one. Whoever is asleep has it in the morning
        $db->exec('UPDATE `v4_residents` SET `due` = LEAST(`due`, ?) WHERE `userid` = ? AND `state` = 1', [$now + random_int(60, 900), $x['id']]);
    }
    $says = god_idea_says($x['arg'], $them);
    $st = ['says' => $says, 'out' => '', 'n' => 0, 'seen' => 0, 'told' => []];
    if ($kind === 'firm') {                                              // whoever lives on a wage goes back to that if no company comes of it
        $st['wage'] = (int)((int)$db->value('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$x['id']], 0) === MCC_HANDS_NEVER);
    }
    god_beat($act, 'said', god_line('whisper', 'said', "{$act}", ['name' => $name, 'idea' => $says]), $x['other'], $now);
    return ['title' => "Whispered to {$name}: {$says}", 'said' => god_line('whisper', 'done', "{$act}", ['name' => $name]), 'st' => $st, 'next' => $now + random_int(6 * 3600, 10 * 3600)];
}

god_power('whisper', ['name' => 'Whisper an idea', 'line' => 'Something for them to think about. They may do it, and they may not.', 'icon' => 'chat', 'group' => 'idea', 'days' => MCC_WHISPER_DAYS, 'rest' => 2, 'fields' => ['arg'],
    'options' => god_whisper_options(...), 'bar' => god_idea_bar(...), 'plan' => god_idea_plan(...), 'go' => god_idea_go(...), 'step' => god_idea_step(...), 'over' => god_idea_over(...)]);
god_power('whisperof', ['name' => 'Whisper about somebody', 'line' => 'An idea with another resident in it. Two people get to say no.', 'icon' => 'megaphone', 'group' => 'idea', 'days' => MCC_WHISPER_DAYS, 'rest' => 2, 'fields' => ['other', 'arg'],
    'options' => god_whisperof_options(...), 'bar' => god_idea_bar(...), 'plan' => god_idea_plan(...), 'go' => god_idea_go(...), 'step' => god_idea_step(...), 'over' => god_idea_over(...)]);

/* ---- in their own turn ---- */

/**
 * Before their turn is drawn: is there something on their mind? What they did about it, as a key the turn knows, or '' for nothing, and then the turn is like any other. In the turn's own transaction, as them.
 * $roll: 1 to 100, for whoever wants to know beforehand.
 */
function god_idea_lead(array $r, array $u, ?int $now = null, ?int $roll = null): string
{
    global $db;
    $now ??= time();
    $id = (int)$u['userid'];
    $i = $db->row('SELECT * FROM `v4_god_ideas` WHERE `userid` = ?', [$id]);
    if ($i === null || (int)$i['tries'] >= MCC_WHISPER_NO || (int)$i['until'] < $now) {
        return '';
    }
    try {
        return $db->transaction(fn (): string => god_idea_turn($i, $r, $u, $now, $roll));
    } catch (DbDeadlock $e) {
        throw $e;                                                        // all of the turn has gone with it
    } catch (Throwable $e) {
        if (str_starts_with($e->getMessage(), '1205')) {
            throw $e;                                                    // somebody holds a row: the turn comes round again, like any other
        }
        // an idea that goes wrong goes wrong every time, and it would have cost them all their turns until it was forgotten
        error_log('Residents: an idea: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        god_idea_ends((int)$i['act'], $id, '', 'moot', god_line('whisper', 'moot', (string)$i['act'], ['name' => resident_plain((string)$u['username']), 'other' => '']), (int)$i['other'], $now);
        return '';
    }
}

/** What they make of it this time. $i: the idea's row. */
function god_idea_turn(array $i, array $r, array $u, int $now, ?int $roll): string
{
    global $db;
    $id = (int)$u['userid'];
    [$act, $other, $tries] = [(int)$i['act'], (int)$i['other'], (int)$i['tries']];
    $arg = $i['idea'] === 'go' ? "go:{$i['city']}" : (string)$i['idea'];
    $with = ['name' => resident_plain((string)$u['username']), 'other' => ''];
    if ($tries < MCC_WHISPER_TAKEN) {
        [$yes, $no] = god_idea_odds((string)$r['temper'], $arg);
        $roll ??= random_int(1, 100);
        if ($roll > 100 - $no) {
            god_idea_ends($act, $id, '', 'no', god_line('whisper', "no_{$r['temper']}", "{$act}", $with), $other, $now);
            return '';
        }
        if ($roll > $yes) {
            $db->exec('UPDATE `v4_god_ideas` SET `tries` = ? WHERE `userid` = ?', [min($tries + 1, MCC_WHISPER_TAKEN - 1), $id]);
            if ($tries === 0 || $tries === 3) {
                god_beat($act, 'think', god_line('whisper', "think_{$r['temper']}", "{$act}/{$tries}", $with), $other, $now);
            }
            return '';
        }
    }
    $them = $other > 0 ? god_one($other) : null;
    $x = ['id' => $id, 'u' => $u, 'r' => $r, 'other' => $other, 'ou' => $them['u'] ?? null, 'or' => $them['r'] ?? null, 'arg' => $arg, 'sum' => 0];
    if ($other > 0 && $them === null) {
        return '';                                                       // the story sees that they have gone
    }
    $with['other'] = $them === null ? '' : resident_plain((string)$them['u']['username']);
    $kind = god_idea_kind($arg);
    if (god_idea_risk($x, false) !== null) {
        return '';                                                       // a player has come to count on them since. Not today
    }
    if ($tries <= MCC_WHISPER_TAKEN && !in_array($kind, MCC_WHISPER_ANY, true) && !isset(($other > 0 ? god_whisperof_options($x) : god_whisper_options($x))[$arg])) {
        god_idea_ends($act, $id, '', 'moot', god_line('whisper', 'moot', "{$act}", $with), $other, $now);      // it could be done when it was said, and now it cannot
        return '';
    }
    if ($tries < MCC_WHISPER_TAKEN) {
        $tries = MCC_WHISPER_TAKEN;
        $db->exec('UPDATE `v4_god_ideas` SET `tries` = ?, `until` = ? WHERE `userid` = ?', [$tries, $now + MCC_WHISPER_DO, $id]);
        god_beat($act, 'took', god_line('whisper', "took_{$r['temper']}", "{$act}", $with), $other, $now);
    }
    [$did, $came, $out, $more] = god_idea_try($kind, $arg, $x, $tries - MCC_WHISPER_TAKEN, $now);
    $n = $tries - MCC_WHISPER_TAKEN + ($came ? 1 : 0);
    if ($out !== '') {
        god_idea_ends($act, $id, $out, 'did', god_line('whisper', "did_{$out}", "{$act}", $more + $with), $other, $now);
    } elseif ($came) {
        $db->exec('UPDATE `v4_god_ideas` SET `tries` = ? WHERE `userid` = ?', [min(MCC_WHISPER_TAKEN + $n, MCC_WHISPER_NO - 1), $id]);
        isset($more['beat']) && god_beat($act, 'going', god_line('whisper', $more['beat'], "{$act}/{$n}", $more + $with), $other, $now);
    } elseif ($did === 'travel') {
        god_beat($act, 'going', god_line('whisper', 'road', "{$act}/{$now}", $more + $with), $other, $now);
    }
    return $did;
}
resident_lead(fn (array $r, array $u, array $marks): string => god_idea_lead($r, $u));

/** That was that: $out is what came of it, or '' when they would not or could not. The story is told to look soon. */
function god_idea_ends(int $act, int $id, string $out, string $kind, string $line, int $other, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_god_ideas` SET `tries` = ?, `idea` = IF(? = \'\', `idea`, ?) WHERE `userid` = ? AND `act` = ?', [$out === '' ? MCC_WHISPER_NO : MCC_WHISPER_DONE, $out, $out, $id, $act]);
    $db->exec('UPDATE `v4_god_acts` SET `next` = ? WHERE `id` = ? AND `ended` = 0 AND `next` > ?', [$now, $act, $now]);
    god_beat($act, $kind, $line, $other, $now);
}

/**
 * A turn spent on it, $n of them already. [what they did, as a key the turn knows, or ''; whether they are any further; what came of it (a line did_... of the words), or '' while it goes on; more names for the line].
 * Each thing here is what a resident's own turn would have done.
 */
function god_idea_try(string $kind, string $arg, array $x, int $n, int $now): array
{
    global $db;
    ['id' => $id, 'u' => $u, 'r' => $r, 'other' => $other, 'ou' => $ou] = $x;
    $last = $n + 1 >= (MCC_WHISPER_TIMES[$kind] ?? 1);
    if ($other > 0 && in_array($kind, ['peace', 'fight', 'court'], true) && (int)$ou['location'] !== (int)$u['location']) {
        if ($kind === 'court' && $n > 0) {
            $l = life_of($id);
            if ((int)$l['spouse'] !== $other && (int)$l['sweet'] !== $other) {
                return ['', true, 'court_over', []];
            }
            if ((int)$l['met'] > $now - MCC_LIFE_MEET) {
                return ['', false, '', []];                              // it is too soon for another evening, so there is no hurry
            }
        }
        if (!isset(string_free([$id])[$id])) {
            return ['', false, '', []];                                  // a player counts on finding them where they are
        }
        $to = text_from_html(city_name((int)$ou['location']));
        return travel_start($id, (int)$ou['location']) === null ? ['travel', false, '', ['city' => $to]] : ['', false, '', []];
    }
    switch ($kind) {
        case 'train':
            if (resident_train($r, $u)) {
                return ['train', true, $last ? 'train' : '', ['n' => $n + 1]];
            }
            $s = $db->row('SELECT `strength`, `agility`, `guard` FROM `userstats` WHERE `userid` = ?', [$id]);      // no energy today, or nothing left to gain
            return min(array_map(floatval(...), $s ?? [0])) >= resident_stat_most($id, (int)$u['level']) * 0.995 ? ['', false, 'train_top', []] : ['', false, '', []];
        case 'work':
            return resident_shift($u) ? ['work', true, $last ? 'work' : '', ['n' => $n + 1]] : ['', false, '', []];
        case 'crime':
            if (!resident_crime($u)) {
                return ['', false, '', []];
            }
            $is = $db->row('SELECT `jail`, `crimexp` FROM `users` WHERE `userid` = ?', [$id]);
            return ['crime', true, (int)$is['jail'] > 0 ? 'crime_jail' : ((int)$is['crimexp'] > (int)$u['crimexp'] ? 'crime' : 'crime_none'), ['n' => (int)$is['jail']]];
        case 'go':
            $city = (int)substr($arg, 3);
            return travel_start($id, $city) === null ? ['travel', true, 'go', ['city' => text_from_html(city_name($city))]] : ['', false, '', []];
        case 'dream':
            $key = substr($arg, 6);
            $to = resident_words()['ambitions'][$key];
            $db->exec('UPDATE `v4_residents` SET `ambition` = ?, `goal` = ?, `got` = 0 WHERE `userid` = ? AND `state` = 1', [$key, random_int($to[2], $to[3]), $id]);
            return ['', true, 'dream', ['dream' => god_dream($key)]];
        case 'gang':
            return god_idea_gang($x, $n);
        case 'chair':
            return god_idea_chair($x);
        case 'leave':
            $name = god_gang_name((int)$u['gang']);
            return resident_club_leave($u, ['gang' => (int)$u['gang']]) ? ['club', true, 'leave', ['gang' => $name]] : ['', false, '', []];
        case 'job':
            return god_idea_job($x, $now);
        case 'firm':
            $p = resident_means($id, (int)$u['level']);
            $p['next'] = $now;                                           // their own day for looking round is today. What they make of it is their affair (resident_firm_think())
            resident_means_keep($p);
            return ['', true, 'firm', []];
        case 'peace':
            if (random_int(1, 100) > (MCC_WHISPER_ANSWER[$x['or']['temper']] ?? 50)) {
                return ['street', true, 'peace_no', []];
            }
            $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($id, $other), max($id, $other)]);
            $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$id, $other, $id, $other]);
            resident_news('feud', $id, "has made peace with {$ou['username']}", (int)$u['location'], 1, $other);
            life_note($id, 'feud', 'made peace with ' . resident_plain((string)$ou['username']), $other);
            life_note($other, 'feud', 'made peace with ' . resident_plain((string)$u['username']), $id);
            return ['street', true, 'peace', []];
        case 'fight':
            if (fight_at_war((int)$u['gang'], (int)$ou['gang'])) {
                return ['', false, '', []];                              // there is a war between their gangs since: that is for them to begin, as god_foes_step() has it
            }
            $how = resident_fight($id, $other, ['leave', 'leave', 'hospitalise'][random_int(0, 2)]);
            return $how === '' ? ['', false, '', []] : ['street', true, "fight_{$how}", []];
        case 'court':
            return god_idea_court($x, $n, $now);
        case 'join':
            return god_idea_join($x);
        default:
            return ['', false, '', []];
    }
}

function god_gang_name(int $gang): string
{
    global $db;
    return resident_plain(gang_plain((string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang], '')));
}

/** A gang of their own: with what is in the tin and what they have put by, if that is the price of one, and otherwise another half pocket in the tin. */
function god_idea_gang(array $x, int $n): array
{
    global $db;
    ['id' => $id, 'u' => $u, 'r' => $r] = $x;
    if ((int)$u['gang'] > 0) {
        return ['', false, '', []];
    }
    $c = resident_club($id);
    $need = MCC_GANG_PRICE - $c['saved'];
    $next = $need > 0 ? $db->value('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ? AND `saved` > 0', [$id]) : null;
    if ($next !== null) {
        $p = resident_means($id, (int)$u['level']);
        $p['next'] = (int)$next;                                         // they think no more and no less of companies than they did
        if ($p['saved'] >= $need) {
            $p['saved'] -= $need;
            $p['worth'] = max(0, $p['worth'] - $need);
            resident_means_keep($p);
            $c['saved'] += $need;
            resident_club_set($id, ['saved' => $c['saved']]);
        }
    }
    if ($c['saved'] < MCC_GANG_PRICE) {
        if ((int)$u['money'] < intdiv(resident_pocket((int)$u['level']), 4)) {
            return resident_shift($u) ? ['work', false, '', []] : ['', false, '', []];      // there has to be something to save
        }
        return resident_club_save($u, $c) ? ['club', true, '', $n % 3 === 0 ? ['beat' => 'going_gang', 'sum' => money_formatter(resident_club($id)['saved'])] : []] : ['', false, '', []];
    }
    if (!resident_gang_found($r, $u, $c)) {
        return ['', false, '', []];
    }
    return ['club', true, 'gang', ['gang' => god_gang_name((int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$id], 0))]];
}

/** A vote, as any resident may call one (resident_gang_vote()). They count heads first, and it may be that there is no point. Nobody a player counts on walks out with whoever loses. */
function god_idea_chair(array $x): array
{
    global $db;
    $gang = (int)$x['u']['gang'];
    $g = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
    $with = ['gang' => resident_plain(gang_plain((string)$g['gangNAME'])), 'boss' => resident_plain(resident_user_name((int)$g['gangPRESIDENT']))];
    if (!resident_gang_vote($x['r'], $x['u'], $g, uw_house_may_go(...))) {
        return ['club', true, 'chair_short', $with];
    }
    return ['club', true, (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0) === $x['id'] ? 'chair_won' : 'chair_lost', $with];
}

/** Round the doors of the companies where they live: the best wage there is room for. The company's owner decides about them afterwards like about any other hand. */
function god_idea_job(array $x, int $now): array
{
    global $db;
    [$id, $best, $most] = [$x['id'], null, 0];
    foreach ($db->all("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`size`, `f`.`city`, `f`.`npc`, `f`.`st`, COUNT(`h`.`userid`) AS `n` FROM `v4_firms` AS `f` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`owner` <> ? GROUP BY `f`.`id` ORDER BY `f`.`id`", [(int)$x['r']['home'], $id]) as $f) {
        $st = firm_unpack_st((string)$f['st']);
        $wage = econ_hand_wage($f, (int)($st['roll']['pay'] ?? 100));
        if (empty($st['down']) && (int)$f['n'] < resident_hands_full((string)$f['kind'], (int)$f['size']) && $wage > $most && !econ_out($f)) {
            [$best, $most] = [$f, $wage];
        }
    }
    if ($best === null || $db->exec('INSERT IGNORE INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, ?, ?)', [$id, (int)$best['id'], $most, $now]) !== 1) {
        return ['', false, '', []];
    }
    resident_shift($x['u']);
    return ['work', true, 'job', ['firm' => resident_plain(text_from_html((string)$best['name'])), 'sum' => money_formatter($most)]];
}

/** The question first, and the answer is the other one's. After that evenings, like anybody's (life_evening()). */
function god_idea_court(array $x, int $n, int $now): array
{
    global $db;
    ['id' => $id, 'other' => $other] = $x;
    $l = life_of($id);
    if ($n === 0) {
        life_of($other);
        if (random_int(1, 100) > (MCC_WHISPER_ANSWER[$x['or']['temper']] ?? 50)) {
            return ['evening', true, 'court_no', []];
        }
        if ($db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = ? WHERE `userid` IN (?, ?) AND `sweet` = 0 AND `spouse` = 0', [$id, $other, $id, $now, $id, $other]) !== 2) {
            throw new RuntimeException('one of the two was not free after all');
        }
        return ['evening', true, '', ['beat' => 'going_court']];
    }
    if ((int)$l['spouse'] !== $other && (int)$l['sweet'] !== $other) {
        return ['', true, 'court_over', []];
    }
    if (!life_evening($x['r'], $x['u'], $now)) {
        return ['', false, '', []];
    }
    return ['evening', true, $n + 1 >= MCC_WHISPER_TIMES['court'] ? 'court' : '', []];
}

/** Into the gang the other one is in, out of their own first if they have one, on the terms resident_club_join() has. */
function god_idea_join(array $x): array
{
    global $db;
    ['id' => $id, 'u' => $u, 'other' => $other] = $x;
    $gang = (int)$x['ou']['gang'];
    if ((int)$u['gang'] > 0 && !resident_club_leave($u, ['gang' => (int)$u['gang']])) {
        return ['', false, '', []];
    }
    gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id]);
    $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
    if ($g === null || (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) >= (int)$g['gangCAPACITY'] - MCC_RESIDENT_GANG_KEEP) {
        return ['', false, '', []];                                      // the list of its people was wrong: those who left theirs for it are between two gangs now, which happens
    }
    $city = (int)$db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang], 0);
    crew_seat($g, $id);
    $city > 0 && $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$city, $id]);
    resident_hands_moved($id);
    $db->exec('UPDATE `v4_resident_gangs` SET `members` = `members` + 1 WHERE `gang` = ?', [$gang]);
    resident_club_set($id, ['paid' => 0]);
    gang_log($gang, gang_player_link($id, (string)$u['username']) . ' was taken in.');
    $name = resident_plain(gang_plain((string)$g['gangNAME']));
    resident_news('gang', $id, "has followed {$x['ou']['username']} into {$name}", $city, 1, $other, $gang);
    return ['club', true, 'join', ['gang' => $name]];
}

/* ---- the days after ---- */

/** How they stand, as far as an idea can have to do with it. $other: whom it is about. One query, all by key. */
function god_idea_facts(int $id, int $other = 0): array
{
    global $db;
    $f = $db->row("SELECT `u`.`level`, `u`.`money`, `u`.`gang`, `u`.`location`, `u`.`jail`, `u`.`hospital`, `r`.`home`, `r`.`rival`, `r`.`wins`, `r`.`losses`, `r`.`ambition`, `r`.`goal`, `r`.`got`, COALESCE(`m`.`saved`, 0) AS `saved`, COALESCE(`m`.`next`, 0) AS `next`, ROUND(COALESCE(`s`.`strength` + `s`.`agility` + `s`.`guard`, 0)) AS `stats`,
        COALESCE(`x`.`members`, 0) AS `members`, COALESCE(`g`.`gangPRESIDENT`, 0) AS `boss`, `g`.`gangNAME` AS `gang_name`, COALESCE(`l`.`sweet`, 0) AS `sweet`, COALESCE(`l`.`spouse`, 0) AS `spouse`, COALESCE(`h`.`firm`, 0) AS `hand`, COALESCE(`y`.`clout`, 0) AS `clout`, COALESCE(`t`.`kind`, '-') AS `tie`, COALESCE(`t`.`won_a` + `t`.`won_b`, 0) AS `fought`,
        COALESCE(`o`.`gang`, 0) AS `their_gang`, `v`.`username` AS `rival_name`, `w`.`username` AS `spouse_name`, (SELECT `f`.`name` FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid` AND `f`.`state` <> 'closed' ORDER BY `f`.`class` LIMIT 1) AS `firm`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `u`.`userid` LEFT JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `u`.`gang`
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_sway` AS `y` ON `y`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_ties` AS `t` ON `t`.`a` = LEAST(`u`.`userid`, ?) AND `t`.`b` = GREATEST(`u`.`userid`, ?) LEFT JOIN `users` AS `o` ON `o`.`userid` = ?
        LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` LEFT JOIN `users` AS `w` ON `w`.`userid` = `l`.`spouse` WHERE `u`.`userid` = ?", [$other, $other, $other, $id]);
    if ($f === null) {
        return [];
    }
    $words = array_flip(['ambition', 'gang_name', 'tie', 'rival_name', 'spouse_name', 'firm']);
    return array_map(intval(...), array_diff_key($f, $words)) + ['ambition' => (string)$f['ambition'], 'tie' => (string)$f['tie'], 'gang_name' => resident_plain(gang_plain((string)$f['gang_name'])), 'rival_name' => resident_plain((string)$f['rival_name']), 'spouse_name' => resident_plain((string)$f['spouse_name']), 'firm' => resident_plain(text_from_html((string)$f['firm']))];
}

/** What is worth keeping of them from one look to the next. */
function god_idea_keep(array $f): array
{
    return array_diff_key($f, array_flip(['gang_name', 'rival_name', 'spouse_name', 'next', 'ambition', 'goal']));
}

function god_idea_step(array &$a, int $now): int
{
    global $db;
    $st = &$a['st'];
    $name = resident_plain(resident_user_name($a['who']));
    $them = $a['other'] > 0 ? resident_plain(resident_user_name($a['other'])) : '';
    $with = ['name' => $name, 'other' => $them, 'idea' => (string)$st['says']];
    $soon = fn (): int => $now + random_int(...MCC_WHISPER_AFTER);
    if ($st['out'] !== '') {
        return god_idea_look($a, $with, $now) ? $soon() : 0;
    }
    $i = $db->row('SELECT * FROM `v4_god_ideas` WHERE `userid` = ? AND `act` = ?', [$a['who'], $a['id']]);
    if ($i === null) {                                                   // cleared away with somebody who left, and is back
        $st['out'] = 'no';
        $a['ends'] = $now + 60;
        return $a['ends'];
    }
    [$tries, $kind, $line] = [(int)$i['tries'], god_idea_kind((string)$i['idea']), ''];
    $n = $tries - MCC_WHISPER_TAKEN;
    if ($tries >= MCC_WHISPER_NO) {
        $st['out'] = $tries === MCC_WHISPER_DONE ? $kind : 'no';
    } elseif ($a['other'] > 0 && !resident_is($a['other'])) {
        [$st['out'], $line] = ['no', 'other_gone'];
    } elseif ((int)$i['until'] < $now) {
        [$st['out'], $line] = $n > 0 && isset(MCC_WHISPER_TIMES[$kind]) ? [$kind, "part_{$kind}"] : ['no', $n >= 0 ? 'stuck' : 'forgot'];
    }
    if ($st['out'] === '') {
        if ($n > $st['seen'] && isset(MCC_WHISPER_TIMES[$kind]) && $kind !== 'court') {
            $st['seen'] = $n;
            god_beat($a['id'], 'going', god_line('whisper', $n === 1 ? "first_{$kind}" : "going_{$kind}", "{$a['id']}/{$n}", $with + ['n' => $n]), 0, $now);
        }
        return min((int)$i['until'] + 60, $now + random_int(9 * 3600, 14 * 3600));
    }
    $db->exec('DELETE FROM `v4_god_ideas` WHERE `userid` = ? AND `act` = ?', [$a['who'], $a['id']]);
    $line !== '' && god_beat($a['id'], $line === 'other_gone' || $n < 0 ? 'no' : 'did', god_line('whisper', $line, "{$a['id']}", $with + ['n' => max(0, $n)]), $a['other'], $now);
    $st['at'] = $now;
    $st['was'] = god_idea_keep(god_idea_facts($a['who'], $a['other']));
    $next = $soon();
    $looks = MCC_WHISPER_LOOKS[$st['out'] === 'no' ? 1 : 0];
    $a['ends'] = $now + ($looks + 1) * MCC_WHISPER_AFTER[1];              // no longer than it takes to see what came of it
    return $next;
}

/** One look at them, some days after: what the idea led to, and what else has happened to them since the last time. Whether there will be another. */
function god_idea_look(array &$a, array $with, int $now): bool
{
    $st = &$a['st'];
    $f = god_idea_facts($a['who'], $a['other']);
    $was = $st['was'] + $f;
    $st['n']++;
    $lines = [];
    [$key, $more] = god_idea_led($st['out'], $f, $was, $a);
    if ($key !== '' && !in_array($key, $st['told'], true)) {
        $lines[$key] = $more;
        $st['told'][] = $key;
    }
    $lines += array_slice(god_idea_else($f, $st['last'] ?? $was, $a), 0, 1);      // the one thing that says most
    $last = $st['n'] >= MCC_WHISPER_LOOKS[$st['out'] === 'no' ? 1 : 0];
    if (!$lines && $last) {
        $lines['quiet'] = [];
    }
    foreach ($lines as $k => $more) {
        god_beat($a['id'], 'after', god_line('whisper', $k, "{$a['id']}/{$st['n']}", $more + $with), in_array($k, ['else_rival', 'else_wed'], true) ? (int)$f[$k === 'else_wed' ? 'spouse' : 'rival'] : $a['other'], $now);
    }
    $st['last'] = god_idea_keep($f);
    if ($last) {
        $a['ends'] = $now + 60;
        return false;
    }
    return true;
}

/** What an idea has led to so far: [a line after_... of the words, its names]. $was: how they stood when it was done. */
function god_idea_led(string $out, array $f, array $was, array $a): array
{
    $gang = ['gang' => $f['gang_name'], 'n' => $f['members']];
    $money = $f['money'] + $f['saved'] - $was['money'] - $was['saved'];
    [$key, $with] = match (explode('_', $out)[0]) {
        'no' => ['', []],
        'train' => $f['stats'] > $was['stats'] * 1.005 ? ['train_up', ['n' => max(1, (int)round(($f['stats'] / max(1, $was['stats']) - 1) * 100))]] : ['train_flat', []],
        'work' => $money > 0 ? ['work_up', ['sum' => money_formatter($money)]] : ['work_flat', []],
        'crime' => $f['jail'] > 0 ? ['crime_in', []] : ['crime_out', []],
        'go' => $f['location'] === $f['home'] ? ['go_home', ['city' => text_from_html(city_name($f['home']))]] : ['go_away', ['city' => text_from_html(city_name($f['location']))]],
        'dream' => $f['ambition'] !== substr((string)$a['arg'], 6) ? ['dream_over', []] : ($f['got'] > 0 ? ['dream_some', ['n' => $f['got'], 'm' => $f['goal']]] : ['dream_none', []]),
        'gang' => $f['boss'] === $a['who'] ? ($f['members'] > 1 ? ['gang_grows', $gang] : ['gang_alone', $gang]) : ['gang_gone', []],
        'chair' => $f['boss'] === $a['who'] && $f['gang'] > 0 ? ['chair_sits', $gang] : ($f['gang'] === $was['gang'] && $out !== 'chair_won' ? ['chair_stays', $gang] : ($out === 'chair_won' ? ['chair_out', []] : ['chair_left', []])),
        'leave' => $f['gang'] > 0 ? ['leave_new', $gang] : ['leave_none', []],
        'job' => $f['hand'] > 0 ? ['job_keeps', []] : ['job_gone', []],
        'firm' => $f['firm'] !== '' ? ['firm_has', ['firm' => $f['firm']]] : ($f['next'] > $a['st']['at'] ? ['firm_none', []] : ['firm_waits', []]),
        'peace' => $out === 'peace' ? [$f['fought'] > $was['fought'] || $f['rival'] === $a['other'] ? 'peace_broken' : 'peace_holds', []] : [$f['fought'] > $was['fought'] ? 'peace_worse' : 'peace_never', []],
        'fight' => $f['tie'] === 'feud' ? ['fight_feud', []] : ($f['fought'] > $was['fought'] ? ['fight_more', ['n' => $f['fought'] - $was['fought']]] : ($f['rival'] === $a['other'] ? ['fight_sore', []] : ['fight_quiet', []])),
        'court' => $f['spouse'] === $a['other'] ? ['court_wed', []] : ($f['sweet'] === $a['other'] ? ['court_on', []] : ['court_off', []]),
        'join' => $f['gang'] > 0 && $f['gang'] === $f['their_gang'] ? ['join_in', $gang] : ['join_out', []],
        default => ['', []],
    };
    return [$key === '' ? '' : "after_{$key}", $with];
}

/** What else has become of them since the last look, whatever anybody whispered: [else_... => names], what says most first. */
function god_idea_else(array $f, array $was, array $a): array
{
    $total = [$was['money'] + $was['saved'], $f['money'] + $f['saved']];
    return array_filter([
        'else_wed' => $f['spouse'] > 0 && $f['spouse'] !== $was['spouse'] && $f['spouse'] !== $a['other'] ? ['them' => $f['spouse_name']] : null,
        'else_cell' => $f['jail'] > 0 && $was['jail'] === 0 ? [] : null,
        'else_bed' => $f['hospital'] > 0 && $was['hospital'] === 0 ? [] : null,
        'else_level' => $f['level'] > $was['level'] ? ['n' => $f['level']] : null,
        'else_gang' => $f['gang'] > 0 && $f['gang'] !== $was['gang'] && !in_array(explode('_', (string)$a['st']['out'])[0], ['gang', 'chair', 'leave', 'join'], true) ? ['gang' => $f['gang_name']] : null,
        'else_rival' => $f['rival'] > 0 && $f['rival'] !== $was['rival'] && $f['rival'] !== $a['other'] ? ['them' => $f['rival_name']] : null,
        'else_rich' => $total[1] >= 5000 && $total[1] > $total[0] * 1.5 ? ['sum' => money_formatter($total[1])] : null,
        'else_poor' => $total[0] >= 5000 && $total[1] < $total[0] * 0.6 ? ['sum' => money_formatter($total[1])] : null,
    ], fn (?array $v): bool => $v !== null);
}

/** Whatever happened, the idea is out of their head. Whoever lived on a wage, and looked at companies for once and has none, lives on a wage again. */
function god_idea_over(array $a, int $now, string $end = 'over'): void
{
    global $db;
    $db->exec('DELETE FROM `v4_god_ideas` WHERE `userid` = ? AND `act` = ?', [$a['who'], $a['id']]);
    if (!empty($a['st']['wage'])) {
        $db->exec("UPDATE `v4_resident_means` AS `m` SET `m`.`next` = ? WHERE `m`.`userid` = ? AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `m`.`userid` AND `f`.`state` <> 'closed')", [MCC_HANDS_NEVER, $a['who']]);
    }
    if ($end !== 'gone' && ($how = $a['st']['out'] ?? '')) {
        $name = resident_plain(resident_user_name($a['who']));
        god_one($a['who']) !== null && god_beat($a['id'], 'end', god_line('whisper', $how === 'no' ? 'end_no' : 'end_did', "{$a['id']}", ['name' => $name, 'idea' => (string)$a['st']['says']]), 0, $now);
    }
}
