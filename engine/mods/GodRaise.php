<?php
declare(strict_types=1);

/**
 * LMCodes: The Hand raises a nobody (God.php has the frame): to the head of a gang, to a company of their own, on to the ballot of their city. It puts them there and pays for it. Whether they
 * stay there is for the city: gangs, companies and elections run on as they do for any other resident, and the steps here read what became of it and set it down.
 *
 *   gang    A new gang, bought at the price a player pays, with a kitty that is rent and chairs for a while. Or the chair of the gang they are in: only where everybody is a resident, no player waits
 *           to be let in or stands behind whoever sits there, and nothing is on that a change would upset. Whoever had the chair takes it as they are made (MCC_RAISE_OLD). If most of the gang count for more
 *           than the new one does, the fortnight's peace a president has is off, and there can be a vote (resident_gang_vote()).
 *   firm    A company at the price a player pays, and a little to run it on. After that it is theirs to ruin.
 *   ballot  A poster for next week's Don. Never against a player: no player in the office, none on the ballot, no vote of one in the box, nor against a resident a player stands behind (Kingmaker.php). If one
 *           of those stands later the poster comes down again and the deposit goes back, unless a player has voted for them or stands behind them by then. When posters are closed, or the party has its one name, they wait for Monday.
 *
 * MONEY. The price and the kitty, the company and the deposit come out of Old Man Harrow's vault, less what they had put by for it themselves, last in the transaction.
 * LEVEL. A nobody who is short of the level it takes is brought up to it by the experience for each level, a level at a time, MCC_RAISE_LIFT of them at most. Their fists are not: that is their own business.
 */
const MCC_RAISE_LIFT = 10;                 // levels anybody is brought up by at most
const MCC_RAISE_GANG_LEVEL = 5;            // what a founder has to be (resident_club_turn())
const MCC_RAISE_KITTY = [5, 14, 10];       // a new gang's kitty buys so many chairs, and pays so many days of rent for so many people of its founder's level
const MCC_RAISE_CLOUT = 6;                 // for a chair somebody else gave up, as life_hand_over() has it
const MCC_RAISE_FEW = 3;                   // residents a gang has to have for its chair to be handed on
const MCC_RAISE_OLD = ['hot' => [45, 45], 'proud' => [40, 45], 'cold' => [5, 60], 'sly' => [10, 50], 'kind' => [5, 10], 'nervy' => [35, 10]];     // in a hundred: whoever had the chair walks out, or stays and has a rival
const MCC_RAISE_ALONE = 36 * 3600;         // a gang of one for so long is worth a word
const MCC_RAISE_ROOM = 40 * 3600;          // before a gang has made up its mind about a president nobody picked
const MCC_RAISE_AFTER = 12 * 3600;         // a story that has come to its point goes on so long, for what others make of it
const MCC_RAISE_LOOK = [5 * 3600, 10 * 3600];      // between two looks at a gang or a company
const MCC_RAISE_FIRM = [15, 3];            // percent of the price on top, put by: an owner lends the till money in a bad week. And the level anybody is brought up to for a newsstand
const MCC_RAISE_RACE = [2 * 3600, 5 * 3600, 20 * 3600];    // between two looks at a ballot, and between two at how the race stands
const MCC_RAISE_TRY = [900, 3600];         // before another try to put a poster up
const MCC_RAISE_MISS = 3 * 86400;          // into the week, after which a poster is not worth it
const MCC_RAISE_OFFICE = 86400;            // after the count, for a word about how it went on

/* ---- what the three have in common ---- */

/** A beat out of engine/god/raise.php. */
function raise_beat(array $a, string $key, array $with, int $now, int $who = 0): void
{
    $line = god_line('raise', $key, "{$a['id']}/{$key}/" . intdiv($now, 3600), $with);
    god_beat($a['id'], $key, ucfirst($line), $who, $now);
}

function raise_cash(int $n): string
{
    return ($n < 0 ? '-$' : '$') . number_format(abs($n));
}

/** "1 person", "3 people": what is counted is written out here, so that no line has to agree with it. */
function raise_many(int $n, string $one = 'person', string $more = 'people'): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : $more);
}

/** "a day", "6 days", "5 hours". */
function raise_span(int $seconds): string
{
    $h = max(1, intdiv($seconds, 3600));
    $d = intdiv($h, 24);
    return $d < 1 ? $h . ($h === 1 ? ' hour' : ' hours') : ($d === 1 ? 'a day' : "{$d} days");
}

/** The story has come to its point: a little longer, for what others make of it, and no more looks from here. */
function raise_done(array &$a, int $now, int $more = MCC_RAISE_AFTER): int
{
    $a['st']['done'] = 1;
    $a['ends'] = min($a['ends'], $now + $more);
    return 0;
}

/** Why somebody cannot be raised at all, or null. Three queries. */
function raise_no(array $x, bool $lock): ?string
{
    if ((int)$x['u']['hospital'] > 0 || (int)$x['u']['jail'] > 0) {
        return (int)$x['u']['jail'] > 0 ? 'They are in a cell. Nobody is raised up out of one of those.' : 'They are in a hospital bed. Let them get out of it first.';
    }
    if (!isset(string_free([$x['id']])[$x['id']])) {
        return 'A player is counting on them: a room, a post or a job. They stay what they are while that lasts.';
    }
    return string_backed([$x['id']], $lock) ? 'A player stands behind them already, and it is for the player to bring them up.' : null;
}

/** Whether they can be brought up to a level: null, or why not. */
function raise_level_no(int $level, int $to): ?string
{
    return $to - $level > MCC_RAISE_LIFT ? "That takes level {$to} and they are level {$level}. " . MCC_RAISE_LIFT . ' levels is as far as anybody is carried.' : null;
}

/** Bring them up to it, a level at a time, each with the experience it takes: resident_level() does the rest of what a level is. Their row is held. Returns it as it is after. */
function raise_level(array $u, int $to): array
{
    global $db;
    $id = (int)$u['userid'];
    for ($n = 0; (int)$u['level'] < $to && $n < MCC_RAISE_LIFT; $n++) {
        $db->exec('UPDATE `users` SET `exp` = GREATEST(`exp`, ?) WHERE `userid` = ? AND `user_level` = 0', [resident_exp_need((int)$u['level']), $id]);
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
        resident_level($u);
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
    }
    return $u;
}

function raise_level_line(int $level, int $to): array
{
    return $level < $to ? ["They are level {$level} and it takes {$to}: they are brought up " . ($to - $level === 1 ? 'a level' : ($to - $level) . ' levels') . ', with the experience it takes, and nothing for their fists.'] : [];
}

/** What it would take out of the vault, as a line, and whether it can be had today. */
function raise_short(int $money): ?string
{
    $left = harrow_spend_room()['left'];
    return $money > $left ? 'That takes ' . raise_cash($money) . ', and Old Man Harrow can part with ' . raise_cash($left) . ' today.' : null;
}

/* ---- a gang ---- */

/** A gang's name as it is said: v4 keeps it with the residents' mark and as the page shows it. */
function raise_gang_name(string $name): string
{
    return resident_plain(gang_plain($name));
}

/** The gang of residents somebody is in, with who sits in the chair and what level the chair takes, or null. One query. */
function raise_gang(int $gang): ?array
{
    global $db;
    return $gang <= 0 ? null : $db->row('SELECT `x`.*, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `g`.`gangRESPECT`, `g`.`gangCAPACITY`, `p`.`username` AS `boss`, `p`.`user_level` AS `boss_level`, `p`.`gang` AS `boss_gang`, COALESCE(`c`.`cityminlevel`, 1) AS `least`
        FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` WHERE `x`.`gang` = ?', [$gang]);
}

/** What a new gang has to live on: chairs, and rent. */
function raise_kitty(int $level): int
{
    [$chairs, $days, $people] = MCC_RAISE_KITTY;
    return $chairs * MCC_GANG_ROOM_PRICE + $days * resident_gang_rent($people, $level);
}

/** Whether they have something on with the gang they are in, which others are counting on: a place in a job or on a roof, a post, a debt, or the president's chair to mind. One query. */
function raise_tied(int $id, int $gang): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_op_crew` WHERE `live` = 1 AND `userid` = ? UNION SELECT 1 FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` AND `s`.`state` IN ('called', 'on') WHERE `m`.`userid` = ? UNION SELECT 1 FROM `v4_gang_posts` WHERE `userid` = ?
        UNION SELECT 1 FROM `v4_gang_debts` WHERE `live` = 1 AND `userid` = ? UNION SELECT 1 FROM `v4_gang_loans` WHERE `back` = 0 AND `userid` = ? UNION SELECT 1 FROM `gangs` WHERE `gangID` = ? AND `gangACTING` = ? LIMIT 1", [$id, $id, $id, $id, $id, $gang, $id]) !== null;
}

/** Why the chair of this gang cannot change hands, or null. $lock: the people and the gang are held. */
function raise_chair_no(array $g, bool $lock): ?string
{
    global $db;
    [$gang, $old] = [(int)$g['gang'], (int)$g['gangPRESIDENT']];
    if (string_players_in([$gang], $lock)) {
        return 'There is a player in that gang. Who leads it is not for anybody else to say.';
    }
    if (string_asked_in([$gang], $lock)) {
        return 'A player has asked to be let into that gang. Not while they wait.';
    }
    if ($g['boss'] === null || (int)$g['boss_level'] !== 0 || (int)$g['boss_gang'] !== $gang || !resident_is($old)) {
        return 'Nobody sits in that chair who could get up from it.';
    }
    if (string_backed([$old], $lock)) {
        return 'A player stands behind the president of that gang, and it would be the player who paid for it.';
    }
    if (string_busy([$old])) {
        return 'The president is on a train or in a fight. Give it a few minutes.';
    }
    if (string_besieged($gang) || gang_close_gangs($gang)) {
        return 'That gang has a war or a night over a precinct on. Not until it is over.';
    }
    return (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 0) < MCC_RAISE_FEW ? 'There are fewer than ' . MCC_RAISE_FEW . ' in that gang. There is nobody there to lead.' : null;
}

function raise_gang_options(array $x): array
{
    $g = raise_gang((int)$x['u']['gang']);
    return ['new' => 'A gang of their own'] + ($g === null || (int)$g['gangPRESIDENT'] === $x['id'] ? [] : ['chair' => 'The chair of ' . raise_gang_name((string)$g['gangNAME'])]);
}

/** Why nobody is raised in the middle of an election they stand in against a player, or null: a gang or a company brings clout, and that is votes. */
function raise_against(int $id): ?string
{
    return god_stands_against([$id]) ? 'They are on a ballot against a player, and people vote for whoever is getting on. Not until it is counted.' : null;
}

function raise_gang_bar(array $x, bool $lock): ?string
{
    global $db;
    if (($why = raise_no($x, $lock)) !== null) {
        return $why;
    }
    [$level, $in] = [(int)$x['u']['level'], (int)$x['u']['gang']];
    $g = $db->row('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$in]);
    if ((int)($g['gangPRESIDENT'] ?? 0) === $x['id']) {
        return 'They run a gang as it is.';
    }
    if (($why = raise_against($x['id']) ?? god_chair_risk($x['id'], $x['arg'] === 'chair' ? $in : 0, $lock)) !== null) {
        return $why;
    }
    if ($x['arg'] === 'chair') {
        $g = raise_gang($in);
        return $g === null ? 'They are in no gang of residents.' : (raise_level_no($level, max(MCC_RAISE_GANG_LEVEL, (int)$g['least'])) ?? raise_chair_no($g, $lock)
            ?? (god_war_players([$in], $lock) ? 'That gang has a player among its friends by treaty. If it split over a new president it could come to a war.' : null));
    }
    if ($g !== null && raise_tied($x['id'], $in)) {
        return 'They have something on with the gang they are in, and others are counting on it: a job, a post, a debt or a night on a roof.';
    }
    if ($g !== null && string_players_in([$in], $lock) && gang_close_gangs($in)) {
        return 'They are in a war beside a player. Nobody is taken out of that.';
    }
    return raise_level_no($level, MCC_RAISE_GANG_LEVEL) ?? ($lock ? null : raise_short(raise_gang_needs($x)));
}

/** What a new gang takes from the vault: the price and the kitty, less what they have put by for one. */
function raise_gang_needs(array $x): int
{
    return max(0, MCC_GANG_PRICE + raise_kitty(max(MCC_RAISE_GANG_LEVEL, (int)$x['u']['level'])) - resident_club($x['id'])['saved']);
}

function raise_gang_plan(array $x): array
{
    global $db;
    $level = (int)$x['u']['level'];
    if ($x['arg'] === 'chair') {
        $g = raise_gang((int)$x['u']['gang']);
        [$leaves, $sulks] = MCC_RAISE_OLD[(string)$db->value('SELECT `temper` FROM `v4_residents` WHERE `userid` = ?', [(int)$g['gangPRESIDENT']], '')] ?? [10, 30];
        $weight = resident_gang_weight($x['id'], $level, sway_of($x['id']));
        $more = count(array_filter(resident_gang_people((int)$g['gang']), fn (array $p): bool => $p['id'] !== $x['id'] && $p['weight'] > $weight));
        return [...raise_level_line($level, max(MCC_RAISE_GANG_LEVEL, (int)$g['least'])), resident_plain((string)$g['boss']) . ' gets up and they sit down, at the head of ' . raise_gang_name((string)$g['gangNAME']) . ", with {$g['members']} in it. No money changes hands.",
            'Of a hundred like ' . resident_plain((string)$g['boss']) . ", {$leaves} would walk out over it and {$sulks} would stay and hold it against them.", ($more === 0 ? 'Nobody' : $more) . ' in the gang ' . ($more > 1 ? 'count' : 'counts') . ' for more than they do. If that is most of them, there can be a vote within days.'];
    }
    [$need, $kitty, $c] = [raise_gang_needs($x), raise_kitty(max(MCC_RAISE_GANG_LEVEL, $level)), resident_club($x['id'])];
    return [...raise_level_line($level, MCC_RAISE_GANG_LEVEL), 'A new gang: ' . raise_cash(MCC_GANG_PRICE) . ' for the name and the hall, and ' . raise_cash(max($kitty, $c['saved'] - MCC_GANG_PRICE)) . ' in the kitty, for ' . MCC_RAISE_KITTY[0] . ' more chairs and ' . MCC_RAISE_KITTY[1] . ' days of rent.',
        raise_cash($need) . ' of it out of Old Man Harrow\'s vault' . ($c['saved'] > 0 ? ', and what they had put by for one.' : '.'), (int)$x['u']['gang'] > 0 ? 'They walk out of the gang they are in, and its president may not like it.' : 'It opens where they live if there are gangs there, or where one of their level may go.',
        'Who comes, and whom they fall out with, is up to everybody else.'];
}

function raise_gang_go(array $x, int $act, int $now): array
{
    global $db;
    $did = $x['arg'] === 'chair' ? raise_gang_chair($x, $act, $now) : raise_gang_new($x, $act, $now);
    $did['st'] += ['from' => $now, 'log' => (int)$db->value('SELECT MAX(`id`) FROM `v4_power_log`', [], 0)];
    return $did + ['next' => $now + random_int(...MCC_RAISE_LOOK)];
}

/** Found one. The founder is out of whatever gang they were in, and the vault is asked last. */
function raise_gang_new(array $x, int $act, int $now): array
{
    global $db;
    [$id, $u, $from] = [$x['id'], $x['u'], (int)$x['u']['gang']];
    $old = $from > 0 ? (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$from], 0) : 0;
    if ($from > 0) {
        resident_as($u, fn (): bool => resident_club_leave($u, ['gang' => $from])) || string_no('They cannot get away from the gang they are in.');
    }
    $was = (int)$u['level'];
    $u = raise_level($u, MCC_RAISE_GANG_LEVEL);
    $x['u'] = $u;
    $need = raise_gang_needs($x);
    $money = resident_club($id)['saved'] + $need;
    $gang = resident_as($u, fn (): int => resident_gang_start($x['r'], $u, [$id], $money, 0, ''));
    $gang > 0 || string_no('No name could be found that nobody has had. Try once more.');
    crew_settled($id);
    $name = raise_gang_name((string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang], ''));
    $me = resident_plain((string)$u['username']);
    raise_beat(['id' => $act], 'new', ['name' => $me, 'gang' => $name, 'sum' => raise_cash($money - MCC_GANG_PRICE)], $now);
    if ($need > 0) {
        harrow_out($need, $now) || string_no('Old Man Harrow has not got that to spare today. No more than a fifth of his vault goes in a day.');
    }
    return ['title' => "{$me} has a gang of their own: {$name}", 'said' => "{$me} founded {$name}, with " . raise_cash($money - MCC_GANG_PRICE) . ' in the kitty.' . ((int)$u['level'] > $was ? " They were brought up from level {$was} to {$u['level']}." : '') . ' Now see who comes.',
        'st' => ['gang' => $gang, 'name' => $name, 'how' => 'new', 'm' => 1, 'old' => resident_is($old) ? $old : 0]];
}

/** Take the chair of the gang they are in. */
function raise_gang_chair(array $x, int $act, int $now): array
{
    global $db;
    [$id, $gang] = [$x['id'], (int)$x['u']['gang']];
    $old = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    $two = gang_lock('SELECT `userid`, `username`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id, $old]);
    $held = $db->row('SELECT `gangPRESIDENT`, `gangVICEPRES` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
    $g = raise_gang($gang);
    if ($g === null || $held === null || (int)$held['gangPRESIDENT'] !== $old || (int)($two[$old]['gang'] ?? 0) !== $gang || (int)($two[$id]['gang'] ?? 0) !== $gang) {
        string_no('Something has moved in that gang. Look again.');
    }
    if (($why = raise_chair_no($g, true)) !== null) {                  // once more, now that nobody can come in
        string_no($why);
    }
    $was = (int)$x['u']['level'];
    $u = raise_level($x['u'], max(MCC_RAISE_GANG_LEVEL, (int)$g['least']));
    $vice = (int)$held['gangVICEPRES'];
    resident_gang_seat($gang, $id, in_array($vice, [$id, $old, 0], true) ? $old : $vice);
    [$me, $them, $name] = [resident_plain((string)$u['username']), resident_plain((string)$two[$old]['username']), raise_gang_name((string)$g['gangNAME'])];
    house_note($gang, 'boss', $id, (string)$u['username'], 0, (string)$two[$old]['username']);
    gang_log($gang, gang_player_link($id, (string)$u['username']) . ' has the chair now. ' . gang_player_link($old, (string)$two[$old]['username']) . ' has stood down.');
    resident_club_set($old, ['rest' => $now + 7 * 86400]);
    resident_news('gang', $id, "has the chair of {$name}, where {$two[$old]['username']} has stood down", (int)$g['city'], 2, $old, $gang);
    power_note('gang', 'heir', "{$me} has the chair of {$name}, and {$them} has stood down", ['weight' => 2, 'city' => (int)$g['city'], 'who' => $id, 'other' => $old, 'gang' => $gang]);
    god_clout($id, MCC_RAISE_CLOUT);
    $n = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 1);
    raise_beat(['id' => $act], 'chair', ['name' => $me, 'old' => $them, 'gang' => $name, 'n' => raise_many($n)], $now, $old);
    return ['title' => "{$me} has the chair of {$name}", 'said' => "{$them} got up and {$me} sat down." . ((int)$u['level'] > $was ? " They were brought up from level {$was} to {$u['level']}." : '') . ' How the gang takes it will show.',
        'st' => ['gang' => $gang, 'name' => $name, 'how' => 'chair', 'm' => $n, 'old' => $old]];
}

/** Whoever had the chair, or the gang they left, has had a night to think about it. */
function raise_gang_old(array &$a, string $me, int $now): void
{
    global $db;
    $s = &$a['st'];
    [$old, $id, $gang] = [(int)$s['old'], $a['who'], (int)$s['gang']];
    $s['old'] = 0;
    $them = $old > 0 ? god_one($old) : null;
    if ($them === null) {
        return;
    }
    $chair = $s['how'] === 'chair';
    $with = ['name' => $me, 'old' => resident_plain((string)$them['u']['username']), 'gang' => $s['name']];
    [$leaves, $sulks] = MCC_RAISE_OLD[(string)$them['r']['temper']] ?? [10, 30];
    $dice = random_int(1, 100);
    if ($chair && $dice <= $leaves && (int)$them['u']['gang'] === $gang && !raise_tied($old, $gang) && resident_as($them['u'], fn (): bool => resident_club_leave($them['u'], ['gang' => $gang]))) {
        resident_news('gang', $old, "has left {$s['name']}, having had the chair of it", (int)$them['u']['location'], 2, $id, $gang);
        $s['m']--;
        raise_beat($a, 'walk', $with, $now, $old);
    } elseif ($dice <= $leaves + $sulks && god_may_quarrel($id, $old)) {
        $new = $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0 AND `state` = 1', [$id, $old]) === 1;
        $new && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0 AND `state` = 1', [$old, $id]);
        raise_beat($a, $new ? 'sulk' : 'sulk_more', $with, $now, $old);
    } elseif ($chair && (int)$them['u']['gang'] === $gang) {
        raise_beat($a, 'stay', $with, $now, $old);
    }
}

/** The gang has had time to look at a president nobody picked. When most of them count for more, the peace a new president has is over. */
function raise_gang_room(array &$a, string $me, int $now): void
{
    global $db;
    $s = &$a['st'];
    $s['room'] = 1;
    $people = array_column(resident_gang_people((int)$s['gang']), 'weight', 'id');
    $mine = $people[$a['who']] ?? 0;
    unset($people[$a['who']]);
    $more = count(array_filter($people, fn (int $w): bool => $w > $mine));
    $light = $more * 2 > count($people) && !string_backed([$a['who']]) && !god_war_players([(int)$s['gang']]);      // a player who has come to stand behind them since has the peace of it too, and so has one a war would reach
    if ($light) {
        $db->exec('UPDATE `v4_resident_gangs` SET `chair_at` = LEAST(`chair_at`, ?) WHERE `gang` = ?', [$now - MCC_CLUB_VOTE[2], (int)$s['gang']]);
    }
    raise_beat($a, $light ? 'light' : 'heavy', ['name' => $me, 'gang' => $s['name'], 'n' => raise_many($more)], $now);
}

function raise_gang_step(array &$a, int $now): int
{
    global $db;
    $s = &$a['st'];
    if (isset($s['done'])) {
        return 0;
    }
    [$id, $gang] = [$a['who'], (int)$s['gang']];
    $g = raise_gang($gang);
    $me = resident_plain(resident_user_name($id));
    $with = ['name' => $me, 'gang' => $s['name'], 'd' => raise_span($now - (int)$s['from'])];
    // what has gone on the record about the gang since: votes, wars, names for a crowd
    $last = (int)$db->value('SELECT MAX(`id`) FROM `v4_power_log`', [], 0);
    foreach ($last > (int)$s['log'] ? $db->all("SELECT `line`, `who` FROM `v4_power_log` WHERE `id` > ? AND `id` <= ? AND (`gang` = ? OR (`other` = ? AND `kind` IN ('war', 'won'))) AND `field` = 'gang' ORDER BY `id` LIMIT 3", [(int)$s['log'], $last, $gang, $gang]) : [] as $l) {
        raise_beat($a, 'record', ['line' => substr(rtrim((string)preg_replace('/ {2,}| (?=[,.])/', ' ', resident_plain((string)$l['line'])), '. '), 0, 200)], $now, (int)$l['who'] === $id ? 0 : (int)$l['who']);
    }
    $s['log'] = $last;
    if ($g === null) {
        raise_beat($a, 'fell', $with, $now);
        return raise_done($a, $now);
    }
    if ((int)$g['gangPRESIDENT'] !== $id) {
        raise_beat($a, 'lost', $with + ['who' => $g['boss'] === null ? 'Nobody' : resident_plain((string)$g['boss'])], $now, (int)$g['gangPRESIDENT']);
        return raise_done($a, $now);
    }
    if ((int)$s['old'] > 0) {
        raise_gang_old($a, $me, $now);
        return $now + random_int(...MCC_RAISE_LOOK);
    }
    [$had, $n] = [(int)$s['m'], (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 1)];
    $s['m'] = $n;
    if ($n > $had) {
        // a follower's coming in is told by god_ripple(); anybody else's is told here
        $new = $db->row("SELECT `userid`, `username` FROM `users` WHERE `gang` = ? AND `userid` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_god_hearts` AS `h` WHERE `h`.`who` = ? AND `h`.`heart` = `users`.`userid` AND `h`.`kind` = 'follow') ORDER BY `daysingang`, `userid` DESC LIMIT 1", [$gang, $id, $id]);
        $new === null || raise_beat($a, 'join', $with + ['who' => resident_plain((string)$new['username']), 'n' => raise_many($n)], $now, (int)$new['userid']);
    } elseif ($n < $had) {
        raise_beat($a, 'part', $with + ['n' => raise_many($n)], $now);
    } elseif (!isset($s['rent']) && (int)$g['broke'] > 0) {
        $s['rent'] = 1;
        raise_beat($a, 'rent', $with + ['sum' => raise_cash((int)$g['kitty'])], $now);
    } elseif ($s['how'] === 'chair' && !isset($s['room']) && $now >= (int)$s['from'] + MCC_RAISE_ROOM) {
        raise_gang_room($a, $me, $now);
    } elseif ($n === 1 && !isset($s['alone']) && $now >= (int)$s['from'] + MCC_RAISE_ALONE) {
        $s['alone'] = 1;
        raise_beat($a, 'alone', $with, $now);
    }
    return $now + random_int(...MCC_RAISE_LOOK);
}

/** Whether it stands when the story is over. */
function raise_gang_over(array $a, int $now, string $how = 'over'): void
{
    $s = $a['st'];
    if ($how === 'gone' || isset($s['done']) || !isset($s['gang']) || $now < $a['ends'] || god_one($a['who']) === null) {
        return;
    }
    $g = raise_gang((int)$s['gang']);
    $me = resident_plain(resident_user_name($a['who']));
    $with = ['name' => $me, 'gang' => $s['name'], 'd' => raise_span($now - (int)$s['from'])];
    match (true) {
        $g === null => raise_beat($a, 'fell', $with, $now),
        (int)$g['gangPRESIDENT'] !== $a['who'] => raise_beat($a, 'lost', $with + ['who' => $g['boss'] === null ? 'Nobody' : resident_plain((string)$g['boss'])], $now, (int)$g['gangPRESIDENT']),
        default => raise_beat($a, 'stands', $with + ['n' => raise_many((int)$g['members']), 'sum' => raise_cash((int)$g['kitty']), 'r' => number_format((int)$g['gangRESPECT'])], $now),
    };
}

god_power('gang', ['name' => 'Give them a gang', 'line' => 'Somebody nobody had heard of sits at the head of a table. Who comes to it, who gets up from it, and how long they last is another matter.', 'icon' => 'users', 'group' => 'raise', 'heavy' => true, 'days' => 7, 'rest' => 14,
    'fields' => ['arg'], 'options' => raise_gang_options(...), 'bar' => raise_gang_bar(...), 'plan' => raise_gang_plan(...), 'go' => raise_gang_go(...), 'step' => raise_gang_step(...), 'over' => raise_gang_over(...)]);

/* ---- a company ---- */

function raise_firm_options(array $x): array
{
    global $db;
    $has = array_map('intval', array_column($db->all('SELECT `class` FROM `v4_firms` WHERE `owner` = ?', [$x['id']]), 'class'));
    $out = [];
    foreach (MCC_FIRMS as $kind => $k) {
        if (!in_array($k['class'], $has, true) && $k['level'] <= max(MCC_RAISE_FIRM[1], (int)$x['u']['level'])) {
            $out[$kind] = $k['name'] . ', ' . raise_cash($k['price']);
        }
    }
    return $out;
}

/** What a company takes from the vault: its price and something to run it on, less what they have put by. */
function raise_firm_needs(string $kind, int $saved): int
{
    return max(0, MCC_FIRMS[$kind]['price'] + intdiv(MCC_FIRMS[$kind]['price'] * MCC_RAISE_FIRM[0], 100) - $saved);
}

function raise_firm_bar(array $x, bool $lock): ?string
{
    global $db;
    if (($why = raise_no($x, $lock)) !== null) {
        return $why;
    }
    if ($db->value('SELECT 1 FROM `v4_hall_terms` WHERE `week` = ? AND `userid` = ? AND `ousted` = 0 LIMIT 1', [turf_week(), $x['id']]) !== null) {
        return 'They are a Don this week, and nobody opens a shop from that desk.';
    }
    if (harrow_spared([$x['id']])) {
        return 'They own a company with a player in it, and have enough on their plate.';
    }
    if (($why = raise_against($x['id'])) !== null) {
        return $why;
    }
    return $lock ? null : raise_short(raise_firm_needs($x['arg'], god_saved($x['id'])));
}

function raise_firm_plan(array $x): array
{
    $k = MCC_FIRMS[$x['arg']];
    $head = resident_head($x['id'], $x['arg'], (string)$x['r']['trade']);
    return [...raise_level_line((int)$x['u']['level'], $k['level']), 'They open a ' . strtolower($k['name']) . ' at the price anybody pays, ' . raise_cash($k['price']) . ', and have ' . raise_cash(intdiv($k['price'] * MCC_RAISE_FIRM[0], 100)) . ' or so put by for a bad week.',
        (($gift = raise_firm_needs($x['arg'], god_saved($x['id']))) > 0 ? raise_cash($gift) . ' of it out of Old Man Harrow\'s vault.' : 'They have that much put by themselves, so Old Man Harrow is out of it.'), "They have a head for business of {$head} out of 100 in that trade, so it may " . ($head >= 60 ? 'well do.' : ($head >= 34 ? 'do, or not.' : 'well not last.')), 'Whatever post they have now they leave. After that it is a company like any other, and can fail.'];
}

function raise_firm_go(array $x, int $act, int $now): array
{
    global $db;
    [$id, $kind] = [$x['id'], $x['arg']];
    $k = MCC_FIRMS[$kind];
    $was = (int)$x['u']['level'];
    $u = raise_level($x['u'], $k['level']) + ['home' => $x['r']['home'], 'trade' => $x['r']['trade'], 'starts' => $x['r']['starts']];
    unset($GLOBALS['mcc_resident_trades']);
    $p = resident_means($id, (int)$u['level']);
    $gift = raise_firm_needs($kind, $p['saved']);
    $p['saved'] += $gift;
    $firm = resident_as($x['u'], function () use ($u, &$p, $kind): int {
        return resident_firm_found($u, $p, $kind);
    });
    $firm > 0 || string_no('They could not open it: they have one of the kind, or no name could be found. Try once more.');
    $p['next'] = resident_firm_next((int)$u['starts'], 1);             // and they are in tomorrow
    $p['worth'] = $p['saved'] + $k['price'];
    resident_means_keep($p);
    $f = raise_firm($firm);
    $me = resident_plain((string)$u['username']);
    raise_beat(['id' => $act], 'open', ['name' => $me, 'firm' => $f['name'], 'n' => raise_many($f['people']), 'sum' => raise_cash($f['till'])], $now);
    if ($gift > 0) {
        harrow_out($gift, $now) || string_no('Old Man Harrow has not got that to spare today. No more than a fifth of his vault goes in a day.');
    }
    return ['title' => "{$me} owns a company: {$f['name']}", 'said' => "{$me} opened {$f['name']}, a " . strtolower($k['name']) . ', for ' . raise_cash($k['price']) . '.' . ((int)$u['level'] > $was ? " They were brought up from level {$was} to {$u['level']}." : '') . ' It is theirs to run now.',
        'st' => ['firm' => $firm, 'name' => $f['name'], 'kind' => $kind, 'from' => $now, 'stars' => $f['stars'], 'head' => resident_head($id, $kind, (string)$x['r']['trade'])], 'next' => $now + random_int(...MCC_RAISE_LOOK)];
}

/** A company as the room sees it, or null: name, owner, state, stars, till, st, and how many people and players work there. One query. */
function raise_firm(int $firm): ?array
{
    global $db;
    $f = $db->row('SELECT `f`.`name`, `f`.`owner`, `f`.`state`, `f`.`stars`, `f`.`till`, `f`.`st`, `u`.`username`, (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) + (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) AS `people`,
        (SELECT COUNT(*) FROM `v4_firm_staff` AS `p` INNER JOIN `users` AS `w` ON `w`.`userid` = `p`.`userid` WHERE `p`.`firm` = `f`.`id` AND `w`.`user_level` <> 0) AS `players` FROM `v4_firms` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE `f`.`id` = ?', [$firm]);
    return $f === null ? null : ['name' => resident_plain(text_from_html((string)$f['name'])), 'st' => firm_unpack_st((string)$f['st'])] + array_map('intval', array_diff_key($f, ['name' => 1, 'st' => 1, 'state' => 1, 'username' => 1])) + ['state' => $f['state'], 'who' => resident_plain((string)$f['username'])];
}

/** How a company they raised has ended, if it has: the beat for it, or ''. */
function raise_firm_end(?array $f, int $id): string
{
    return $f === null || $f['state'] === 'closed' ? 'shut' : ($f['owner'] !== $id ? ($f['owner'] > 0 ? 'sold' : 'shut') : '');
}

function raise_firm_step(array &$a, int $now): int
{
    global $db;
    $s = &$a['st'];
    if (isset($s['done'])) {
        return 0;
    }
    $id = $a['who'];
    $f = raise_firm((int)$s['firm']);
    $with = ['name' => resident_plain(resident_user_name($id)), 'firm' => $s['name'], 'd' => raise_span($now - (int)$s['from'])];
    if (($end = raise_firm_end($f, $id)) !== '') {
        raise_beat($a, $end, $with + ['who' => $f['who'] ?? ''], $now, $end === 'sold' ? $f['owner'] : 0);
        return raise_done($a, $now);
    }
    $next = $now + random_int(...MCC_RAISE_LOOK);
    if (!isset($s['notice']) && !empty($f['st']['down'])) {
        $s['notice'] = 1;
        raise_beat($a, 'notice', $with, $now);
    } elseif (!isset($s['met'])) {
        $s['met'] = 1;
        raise_beat($a, $s['head'] >= 50 ? 'head_good' : 'head_bad', $with + ['n' => $s['head']], $now);
    } elseif (!isset($s['player']) && $f['players'] > 0) {
        $s['player'] = 1;
        raise_beat($a, 'player', $with, $now);
    } elseif ($f['stars'] !== (int)$s['stars']) {
        raise_beat($a, $f['stars'] > (int)$s['stars'] ? 'up' : 'down', $with + ['n' => raise_many($f['stars'], 'star', 'stars'), 'm' => raise_many((int)$s['stars'], 'star', 'stars')], $now);
        $s['stars'] = $f['stars'];
    } elseif ((int)($f['st']['lent'] ?? 0) > (int)($s['lent'] ?? 0)) {
        $s['lent'] = (int)$f['st']['lent'];
        raise_beat($a, 'lent', $with + ['sum' => raise_cash($s['lent'])], $now);
    } elseif ($now >= (int)($s['books'] ?? 0)) {
        // the days that are closed, with what was put in, drawn or built left out: that is not what a company makes
        $b = $db->row('SELECT COUNT(*) AS `days`, COALESCE(SUM(`sales` + `other` - `goods` - `wages` - `hands` - `running` - `fees` - `upkeep` - `losses`), 0) AS `net` FROM `v4_firm_books` WHERE `firm` = ? AND `sales` + `other` + `fees` > 0', [(int)$s['firm']]);
        if ((int)$b['days'] > (int)($s['days'] ?? 0)) {
            $s['days'] = (int)$b['days'];
            $s['books'] = $now + 40 * 3600;
            raise_beat($a, (int)$b['net'] >= 0 ? 'gain' : 'loss', $with + ['sum' => raise_cash(abs((int)$b['net'])), 'n' => raise_many($f['people'])], $now);
        }
    }
    return $next;
}

function raise_firm_over(array $a, int $now, string $how = 'over'): void
{
    $s = $a['st'];
    if ($how === 'gone' || isset($s['done']) || !isset($s['firm']) || $now < $a['ends'] || god_one($a['who']) === null) {
        return;
    }
    $f = raise_firm((int)$s['firm']);
    $end = raise_firm_end($f, $a['who']) ?: 'trades';
    raise_beat($a, $end, ['name' => resident_plain(resident_user_name($a['who'])), 'firm' => $s['name'], 'd' => raise_span($now - (int)$s['from']), 'who' => $f['who'] ?? '', 'n' => raise_many($f['people'] ?? 0), 'm' => raise_many($f['stars'] ?? 0, 'star', 'stars'), 'sum' => raise_cash($f['till'] ?? 0)], $now, $end === 'sold' ? $f['owner'] : 0);
}

god_power('firm', ['name' => 'Give them a company', 'line' => 'The price, the keys and a sign with their name on it. Whether there is anything on the shelves in a month is up to them.', 'icon' => 'briefcase', 'group' => 'raise', 'heavy' => true, 'days' => 7, 'rest' => 14,
    'fields' => ['arg'], 'options' => raise_firm_options(...), 'bar' => raise_firm_bar(...), 'plan' => raise_firm_plan(...), 'go' => raise_firm_go(...), 'step' => raise_firm_step(...), 'over' => raise_firm_over(...)]);

/* ---- a ballot ---- */

/** The Monday after this moment, when the week's election is counted. */
function raise_monday(int $now): int
{
    return $now + turf_week_left($now);
}

/** Who is on a ballot, held if asked: ['names' => how many, 'player' => whether one of them is, stands behind one of them, or has voted there, 'parties' => those of residents that have a name on it]. Two to four queries. */
function raise_ballot(int $city, string $week, bool $lock): array
{
    global $db;
    $hold = $lock ? ' LOCK IN SHARE MODE' : '';
    $up = array_column($db->all('SELECT `userid`, `party` FROM `v4_hall_candidates` WHERE `week` = ? AND `city` = ?' . $hold, [$week, $city]), 'party', 'userid');
    $players = $up ? array_column($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', array_map('intval', array_keys($up))) . ') AND `user_level` <> 0'), 'userid') : [];
    return ['names' => count($up), 'player' => array_diff(array_map('intval', $players), cast_ids()) !== [] || string_backed(array_keys($up), $lock) || $db->value('SELECT 1 FROM `v4_hall_votes` WHERE `week` = ? AND `city` = ? LIMIT 1' . $hold, [$week, $city]) !== null, 'parties' => array_values(array_diff_key($up, array_flip($players)))];
}

/** Whether a player is Don of a city this week, or stands behind the resident who is. */
function raise_player_don(int $city, int $now): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_hall_terms` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` LEFT JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `u`.`userid` WHERE `t`.`city` = ? AND `t`.`week` = ? AND `t`.`ousted` = 0 AND ((`u`.`user_level` <> 0' . cast_not_sql() . ') OR `k`.`userid` IS NOT NULL) LIMIT 1', [$city, turf_week($now)]) !== null;
}

/** The party whose name they could have on this ballot: their own, '' for on their own where the game would let them (hall_nominate()), or null when they come too late. */
function raise_party(int $id, array $r, array $ballot): ?string
{
    $party = resident_party((string)$r['trade'], (string)$r['temper']);
    if (!in_array($party, $ballot['parties'], true)) {
        return $party;
    }
    return !in_array('', $ballot['parties'], true) && resident_drive($id) >= MCC_HALL_R_ALONE && in_array($r['temper'], ['proud', 'hot'], true) ? '' : null;
}

function raise_party_says(string $party): string
{
    return $party === '' ? 'for nobody but themselves' : 'for ' . lcfirst(hall_party($party)['name']);
}

function raise_ballot_bar(array $x, bool $lock): ?string
{
    global $db;
    $now = time();
    [$city, $u] = [(int)$x['r']['home'], $x['u']];
    if (($why = raise_no($x, $lock)) !== null) {
        return $why;
    }
    if (!isset(hall_state()[$city])) {
        return 'Where they live there is no City Hall.';
    }
    if ((int)$u['location'] !== $city) {
        return 'They are away from home, and can only stand in the city they are in. Wait until they are back.';
    }
    if (hall_snap($city, $now) !== null) {                              // whoever stood now would stand in that one, and this is a story about Monday's
        return 'An election has been called in ' . city_name($city) . ' for today. Let them count that one first.';
    }
    if (!hall_has_residents(hall_next_week($now))) {
        return 'Residents do not stand in this election.';
    }
    if ((int)$u['signedup'] > $now - MCC_HALL_STAND_DAYS * 86400) {
        return 'They have not been in the city for ' . MCC_HALL_STAND_DAYS . ' days, and nobody can stand before that.';
    }
    if ($db->value('SELECT 1 FROM `v4_hall_candidates` WHERE `userid` = ? AND `settled` = 0', [$x['id']]) !== null) {
        return 'They are on a ballot as it is.';
    }
    if (raise_player_don($city, $now)) {
        return 'A player is Don of ' . city_name($city) . ', or stands behind the one who is. Nobody is raised up against a player.';
    }
    if (raise_ballot($city, hall_next_week($now), $lock)['player']) {
        return 'A player stands or has voted in ' . city_name($city) . ' this week, or is behind somebody who stands. That election is theirs.';
    }
    return raise_level_no((int)$u['level'], MCC_HALL_STAND_LEVEL) ?? ($lock ? null : raise_short(MCC_HALL_DEPOSIT));
}

function raise_ballot_plan(array $x): array
{
    [$city, $now] = [(int)$x['r']['home'], time()];
    $on = raise_ballot($city, hall_next_week($now), false);
    $party = raise_party($x['id'], $x['r'], $on);
    $go = hall_posters_open($now) && $party !== null;
    $own = resident_party((string)$x['r']['trade'], (string)$x['r']['temper']);
    return [...raise_level_line((int)$x['u']['level'], MCC_HALL_STAND_LEVEL), $go ? 'Their name goes on the ballot of ' . city_name($city) . ' tonight, ' . raise_party_says($party) . ". There are {$on['names']} on it now, and it is counted on Monday."
        : (hall_posters_open($now) ? ucfirst(lcfirst(hall_party($own)['name'])) . ' has its one name on the ballot of ' . city_name($city) . ' already' : 'It is too late for new posters this week') . '. They wait for Monday, and it is counted the Monday after.',
        'The deposit, ' . raise_cash(MCC_HALL_DEPOSIT) . ', comes out of Old Man Harrow\'s vault when the poster goes up. They have it back with ' . MCC_HALL_KEEP_PERCENT . ' in a hundred at the count.',
        'If a player stands in ' . city_name($city) . ' after all, or somebody a player is behind, the poster comes down again, unless a player has voted for them or is behind them by then.', 'They do their own campaigning, and residents vote as they like.'];
}

/** The poster, and the deposit for it out of the vault, all of it or nothing: throws when it cannot be. Their row is held. Returns the policy. */
function raise_poster(array $u, array $r, int $city, string $party, int $now): string
{
    $id = (int)$u['userid'];
    $policy = resident_policy($id, (string)$r['trade'], (string)$r['temper'], $party);
    $pledge = resident_pledge($policy, (string)$r['trade'], hall_next_week($now), $city);
    $why = resident_as($u, fn (): ?string => wallet_give($id, 'money', MCC_HALL_DEPOSIT) ? hall_stand($id, $pledge, $policy, $now, $party) : 'They have no pocket to put it in.');
    $why === null || string_no($why);
    // the line the parties' own candidates get (hall_nominate())
    power_note('hall', 'stands', "{$u['username']} is standing for Don of " . city_name($city) . ($party !== '' ? ', for ' . lcfirst(hall_party($party)['name']) : ', against their own party, ' . lcfirst(hall_party(resident_party((string)$r['trade'], (string)$r['temper']))['name']))
        . '. The policy: ' . MCC_HALL_POLICIES[$policy]['name'] . '.', ['city' => $city, 'who' => $id]);
    harrow_out(MCC_HALL_DEPOSIT, $now) || string_no('Old Man Harrow has not got the deposit to spare today.');
    return $policy;
}

/** What a story keeps of a poster that is up. */
function raise_ballot_up(int $city, string $party, string $policy, int $now): array
{
    return ['state' => 'up', 'city' => $city, 'party' => $party, 'policy' => $policy, 'week' => hall_next_week($now), 'count' => raise_monday($now), 'race' => $now + 12 * 3600];
}

/** When to look at a ballot again: now and then, and once when posters close and once when the count is due. */
function raise_ballot_next(int $count, int $now): int
{
    $next = $now + random_int(MCC_RAISE_RACE[0], MCC_RAISE_RACE[1]);
    foreach ([$count - MCC_HALL_POSTERS_CLOSE + 60, $count + 120] as $must) {
        $next = $now < $must ? min($next, $must) : $next;
    }
    return $next;
}

function raise_ballot_go(array $x, int $act, int $now): array
{
    [$id, $city] = [$x['id'], (int)$x['r']['home']];
    $was = (int)$x['u']['level'];
    $u = raise_level($x['u'], MCC_HALL_STAND_LEVEL);
    $me = resident_plain((string)$u['username']);
    $up = (int)$u['level'] > $was ? " They were brought up from level {$was} to {$u['level']}." : '';
    $on = raise_ballot($city, hall_next_week($now), true);
    $party = raise_party($id, $x['r'], $on);
    if (!hall_posters_open($now) || $party === null) {
        $monday = raise_monday($now);
        raise_beat(['id' => $act], hall_posters_open($now) ? 'wait_place' : 'wait_shut', ['name' => $me, 'city' => city_name($city), 'party' => hall_party(resident_party((string)$x['r']['trade'], (string)$x['r']['temper']))['name']], $now);
        return ['title' => "{$me} means to stand for Don of " . city_name($city), 'said' => "{$me} has made up their mind, and the poster goes up on Monday." . $up, 'st' => ['state' => 'wait', 'city' => $city, 'monday' => $monday], 'next' => $monday + 60,
            'ends' => strtotime('+7 days', $monday) + 2 * MCC_RAISE_OFFICE];
    }
    $policy = raise_poster($u, $x['r'], $city, $party, $now);
    raise_beat(['id' => $act], 'stand', ['name' => $me, 'city' => city_name($city), 'party' => raise_party_says($party), 'n' => $on['names'] + 1, 'policy' => MCC_HALL_POLICIES[$policy]['name']], $now);
    $st = raise_ballot_up($city, $party, $policy, $now);
    return ['title' => "{$me} stands for Don of " . city_name($city), 'said' => "{$me} is on the ballot, " . raise_party_says($party) . ', for ' . MCC_HALL_POLICIES[$policy]['name'] . '. It is counted on Monday.' . $up, 'st' => $st, 'next' => raise_ballot_next($st['count'], $now), 'ends' => $st['count'] + 2 * MCC_RAISE_OFFICE];
}

/** Monday has come: the poster, if it can still be. */
function raise_ballot_wait(array &$a, int $now): int
{
    global $db;
    $s = &$a['st'];
    $city = (int)$s['city'];
    if ($now < (int)$s['monday']) {
        return (int)$s['monday'] + 60;
    }
    if ((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_week'", [], '') !== turf_week($now)) {
        return $now + 300;                                               // last week has not been counted yet
    }
    if (($snap = hall_snap($city, $now)) !== null) {
        return $snap['ends'] + 600;                                      // an election called for today comes first: a poster now would be in that one
    }
    $them = god_one($a['who'], true);
    $with = ['name' => resident_plain((string)$them['u']['username']), 'city' => city_name($city), 'party' => hall_party(resident_party((string)$them['r']['trade'], (string)$them['r']['temper']))['name']];
    $on = raise_ballot($city, hall_next_week($now), true);
    $mine = $db->row('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ?', [hall_next_week($now), $a['who']]);
    if ($mine !== null) {                                                // their party asked them before we did: then it is their own deposit, and their own affair
        $s = ['own' => 1] + raise_ballot_up((int)$mine['city'], (string)$mine['party'], (string)$mine['policy'], $now);
        $a['ends'] = $s['count'] + 2 * MCC_RAISE_OFFICE;
        raise_beat($a, 'stand', ['city' => city_name((int)$mine['city']), 'party' => raise_party_says((string)$mine['party']), 'n' => $on['names'], 'policy' => MCC_HALL_POLICIES[$mine['policy']]['name']] + $with, $now);
        return raise_ballot_next($s['count'], $now);
    }
    if ($on['player'] || raise_player_don($city, $now) || string_backed([$a['who']], true)) {
        raise_beat($a, 'blocked', $with, $now);
        return raise_done($a, $now);
    }
    $party = raise_party($a['who'], $them['r'], $on);
    if ($party === null) {
        raise_beat($a, 'passed', $with, $now);
        return raise_done($a, $now);
    }
    if ($now > (int)$s['monday'] + MCC_RAISE_MISS) {
        raise_beat($a, 'late', $with, $now);
        return raise_done($a, $now);
    }
    $u = $them['u'];
    $why = match (true) {
        (int)$u['jail'] > 0 => 'a cell door',
        (int)$u['hospital'] > 0 => 'a hospital bed',
        (int)$u['location'] !== $city || isset(string_busy([$a['who']])[$a['who']]) => 'they are out of town, or have their hands full',
        harrow_spend_room()['left'] < MCC_HALL_DEPOSIT => 'there is no money for the deposit today',
        default => '',
    };
    if ($why === '') {
        try {
            $policy = $db->transaction(fn (): string => raise_poster($u, $them['r'], $city, $party, $now));
            harrow(true);
            $s = raise_ballot_up($city, $party, $policy, $now);
            $a['ends'] = $s['count'] + 2 * MCC_RAISE_OFFICE;
            raise_beat($a, 'stand', ['party' => raise_party_says($party), 'n' => $on['names'] + 1, 'policy' => MCC_HALL_POLICIES[$policy]['name']] + $with, $now);
            return raise_ballot_next($s['count'], $now);
        } catch (DomainException $no) {
            $why = lcfirst(rtrim($no->getMessage(), '. '));
        }
    }
    if (!isset($s['told'])) {
        $s['told'] = 1;
        raise_beat($a, 'wait_away', $with + ['why' => $why], $now);
    }
    return $now + random_int(...MCC_RAISE_TRY);
}

/** The poster comes down again: the name off the ballot, what they had done for the crowds with it, and the deposit back. Not when a player has voted for them, or stands behind them by now: that would be for nobody. Whether it did. */
function raise_withdraw(array $a, int $now): bool
{
    global $db;
    $s = $a['st'];
    [$id, $city, $week] = [$a['who'], (int)$s['city'], (string)$s['week']];
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0 FOR UPDATE', [$id]);
    $c = $db->row('SELECT `deposit` FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ? AND `city` = ? AND `settled` = 0 FOR UPDATE', [$week, $id, $city]);      // hall_vote() holds this row too, so a vote is in before this or finds no name
    if ($u === null || $c === null || string_backed([$id], true) || $db->value('SELECT 1 FROM `v4_hall_votes` WHERE `week` = ? AND `city` = ? AND `candidate` = ? LIMIT 1 LOCK IN SHARE MODE', [$week, $city, $id]) !== null) {
        return false;
    }
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ? AND `settled` = 0', [$week, $id]);
    $db->exec('DELETE FROM `v4_hall_favour` WHERE `week` = ? AND `city` = ? AND `userid` = ?', [$week, $city, $id]);
    $db->exec('DELETE FROM `v4_hall_polls` WHERE `week` = ? AND `city` = ? AND `candidate` = ?', [$week, $city, $id]);
    resident_as($u, fn (): bool => wallet_give($id, 'money', (int)$c['deposit']));
    resident_news('hall', $id, 'has taken their poster down, and will not stand in ' . city_name($city), $city, 1);
    power_note('hall', 'withdrew', resident_plain((string)$u['username']) . ' has taken their poster down, and will not stand in ' . city_name($city), ['weight' => 1, 'city' => $city, 'who' => $id]);
    return true;
}

/** Their line at the count, or as it stands: ['n' => points, 'm' => of so many, 'who' => the one in front, or the next one when that is them, 'them' => their number, 'lead' => bool, 'polled' and 'polls' => residents, 'back' => whether the deposit would be back]. Four queries. */
function raise_race(int $city, int $id, int $at): ?array
{
    $race = hall_race($city, 0, $at);
    $mine = $race['posters']["u{$id}"] ?? null;
    if ($mine === null) {
        return null;
    }
    $rest = array_values(array_diff_key($race['posters'], ["u{$id}" => 1]));
    return ['n' => (int)$mine['score'], 'm' => (int)$race['total'], 'who' => $rest ? resident_plain((string)$rest[0]['username']) : 'nobody', 'them' => (int)($rest[0]['userid'] ?? 0), 'lead' => array_key_first($race['posters']) === "u{$id}", 'polled' => (int)$mine['polled'], 'polls' => (int)$race['polls'],
        'back' => $mine['score'] > 0 && $mine['score'] * 100 >= $race['total'] * MCC_HALL_KEEP_PERCENT];
}

function raise_ballot_step(array &$a, int $now): int
{
    global $db;
    $s = &$a['st'];
    if (isset($s['done'])) {
        return 0;
    }
    if ($s['state'] === 'wait') {
        return raise_ballot_wait($a, $now);
    }
    [$id, $city, $week, $count] = [$a['who'], (int)$s['city'], (string)$s['week'], (int)$s['count']];
    $with = ['name' => resident_plain(resident_user_name($id)), 'city' => city_name($city) ?: 'a city that is gone'];
    if ($s['state'] === 'in') {                                          // a day in the office, or a day after it
        return raise_ballot_after($a, $with, $now);
    }
    if ($now >= $count) {
        return raise_ballot_count($a, $with, $now);
    }
    $c = $db->row('SELECT `u`.`hospital`, `u`.`jail`, `u`.`hospreason`, `u`.`jail_reason`, `u`.`location` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`userid` = ?', [$week, $id]);
    if ($c === null) {
        raise_beat($a, 'gone', $with, $now);
        return raise_done($a, $now);
    }
    if (!isset($s['kept']) && !isset($s['own']) && $db->value('SELECT 1 FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`city` = ? AND `c`.`userid` <> ? AND ((`u`.`user_level` <> 0' . cast_not_sql() . ') OR `k`.`userid` IS NOT NULL) LIMIT 1', [$week, $city, $id]) !== null) {
        if (raise_withdraw($a, $now)) {
            raise_beat($a, 'off', $with + ['sum' => raise_cash(MCC_HALL_DEPOSIT)], $now);
            return raise_done($a, $now);
        }
        $s['kept'] = 1;
        raise_beat($a, 'kept', $with, $now);
    } elseif (!isset($s['laid']) && ((int)$c['hospital'] > 0 || (int)$c['jail'] > 0)) {
        $s['laid'] = 1;
        raise_beat($a, 'laid', $with + ['why' => (int)$c['jail'] > 0 ? 'a cell' : 'a hospital bed'], $now);
    } elseif ($now >= (int)$s['race']) {
        $s['race'] = $now + MCC_RAISE_RACE[2];
        $race = raise_race($city, $id, $now);
        $race === null || raise_beat($a, $race['lead'] ? 'lead' : 'race', $with + $race, $now, $race['them']);
    }
    return raise_ballot_next($count, $now);
}

/** The count is known, or will be when somebody has opened a page this week. */
function raise_ballot_count(array &$a, array $with, int $now): int
{
    global $db;
    $s = &$a['st'];
    [$id, $city] = [$a['who'], (int)$s['city']];
    $t = $db->row('SELECT `t`.`userid`, `t`.`soul`, `t`.`score`, `t`.`outof`, `t`.`polled`, `t`.`polls`, `u`.`username` FROM `v4_hall_terms` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`city` = ? AND `t`.`week` = ?', [$city, (string)$s['week']]);
    if ($t === null) {
        if ((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_week'", [], '') >= (string)$s['week'] || $db->value('SELECT 1 FROM `cities` WHERE `cityid` = ?', [$city]) === null) {
            raise_beat($a, 'gone', $with, $now);                         // it has been counted without them, or there is no such city any more: there is nothing to wait for
            return raise_done($a, $now);
        }
        $a['ends'] = max($a['ends'], $now + 7200);
        return $now + 600;
    }
    $won = (int)$t['userid'] === $id;
    $race = raise_race($city, $id, (int)$s['count'] - 1);                // counted once more, as it was on the last minute of Sunday: the record has only the winner's part
    if ($race === null) {
        raise_beat($a, 'gone', $with, $now);
        return raise_done($a, $now);
    }
    $polled = $won ? (int)$t['polled'] : $race['polled'];
    $s['state'] = 'in';
    $s['won'] = $won ? 1 : 0;
    $s['score'] = [$won ? (int)$t['score'] : $race['n'], $won ? (int)$t['outof'] : $race['m'], $polled, $race['polls']];
    raise_beat($a, $won ? 'won' : 'beaten', $with + ['n' => $s['score'][0], 'm' => $s['score'][1], 'who' => (int)$t['userid'] > 0 ? resident_plain((string)$t['username']) : (hall_folk((string)$t['soul'])['name'] ?? 'a caretaker'),
        'votes' => number_format($polled) . ' of ' . number_format($race['polls']) . ' residents who voted were for them' . ($won || $race['back'] ? '' : ', and the deposit is gone')], $now, $won ? 0 : (int)$t['userid']);
    $a['ends'] = $now + MCC_RAISE_OFFICE + 3600;
    return $now + MCC_RAISE_OFFICE;
}

function raise_ballot_after(array &$a, array $with, int $now): int
{
    global $db;
    $s = &$a['st'];
    $t = $s['won'] ? $db->row('SELECT `policy`, `promise`, `works`, `ousted` FROM `v4_hall_terms` WHERE `city` = ? AND `week` = ? AND `userid` = ?', [(int)$s['city'], (string)$s['week'], $a['who']]) : null;
    if ($t !== null) {
        $f = (int)$db->value('SELECT `works` FROM `v4_hall_fund` WHERE `city` = ?', [(int)$s['city']], 0);
        raise_beat($a, 'office', $with + ['policy' => hall_policy((string)$t['policy'])['name'], 'n' => $f, 'out' => (int)$t['ousted'] > 0 ? 'And they are out of it already.' : ($t['policy'] !== $t['promise'] ? 'It is not what the poster said.' : 'It is what the poster said.')], $now);
    } else {
        raise_beat($a, 'after', $with + ['n' => sway_of($a['who'])], $now);
    }
    return raise_done($a, $now, 3600);
}

/** Let go of before the count, nobody would be there to take the poster down for a player who stands after that: so it comes down now. */
function raise_ballot_over(array $a, int $now, string $how = 'over'): void
{
    $s = $a['st'];
    if ($how !== 'gone' && ($s['state'] ?? '') === 'up' && !isset($s['done']) && !isset($s['kept']) && !isset($s['own']) && $now < (int)$s['count'] && god_one($a['who']) !== null && raise_withdraw($a, $now)) {
        raise_beat($a, 'gone', ['name' => resident_plain(resident_user_name($a['who'])), 'city' => city_name((int)$s['city'])], $now);
    }
}

god_power('ballot', ['name' => 'Put them on the ballot', 'line' => 'Their name on the wall of their own city, for Don. The city does the rest, and the city has its own ideas.', 'icon' => 'hall', 'group' => 'raise', 'heavy' => true, 'days' => 12, 'rest' => 7,
    'bar' => raise_ballot_bar(...), 'plan' => raise_ballot_plan(...), 'go' => raise_ballot_go(...), 'step' => raise_ballot_step(...), 'over' => raise_ballot_over(...)]);
