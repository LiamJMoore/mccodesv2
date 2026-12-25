<?php
declare(strict_types=1);

/**
 * The dashboard's brain: what a player could usefully do right now, most pressing first. Each suggestion is read
 * from the player's actual state, so the home page changes through the day instead of listing the same links.
 */

/**
 * [['href', 'icon', 'title', 'text', 'do', 'mark', 'urgent' => bool], ...] for the player row $ir. 'do' is what the
 * button says; 'mark' is a word or two for the map, over the place it happens in.
 */
function home_suggestions(array $ir): array
{
    global $db;
    $id = (int)$ir['userid'];
    $level = (int)$ir['level'];
    $out = [];
    $trip = $GLOBALS['MCC_TRIP'] ?? null;
    $free = (int)$ir['hospital'] <= 0 && (int)$ir['jail'] <= 0;
    $add = function (int $weight, string $href, string $icon, string $title, string $text, string $do, string $mark = '', bool $urgent = false) use (&$out, $trip) {
        if ($trip === null || in_array($href, MCC_TRAVEL_PAGES, true)) {       // from a train, only what can be done from a seat
            $out[] = ['weight' => $weight, 'href' => $href, 'icon' => $icon, 'title' => $title, 'text' => $text, 'do' => $do, 'mark' => $mark, 'urgent' => $urgent];
        }
    };
    if ($trip !== null) {
        $add(120, 'monorail.php', 'plane', 'On your way to ' . e($trip['cityname']), 'You arrive in ' . travel_clock($trip['left']) . '. The city waits until then.', 'See the journey');
    }
    if ((int)$ir['hospital'] > 0) {
        $add(110, 'hospital.php', 'cross', 'You are in hospital', "Out in {$ir['hospital']} minutes, if you do as you are told.", 'The ward', '', true);
    } elseif ((int)$ir['jail'] > 0) {
        $add(110, 'jail.php', 'bars', 'You are in jail', "Out in {$ir['jail']} minutes, unless somebody busts you or pays your bail.", 'The cells', '', true);
    }
    if ((int)$ir['hp'] < (int)$ir['maxhp'] / 3) {
        $add(100, 'crystalshop.php', 'cross', 'You are badly hurt', 'Health ' . (int)$ir['hp'] . ' of ' . (int)$ir['maxhp'] . '. Patch up before someone finds you.', 'Patch up', 'heal', true);
    }
    $heat = heat_facts($id);
    if ((int)$heat['row']['unread'] > 0) {
        $add(45, 'phone.php', 'phone', 'The phone is ringing', $heat['unread'] === 1 ? 'Somebody wants a word.' : "{$heat['unread']} messages you have not read.", 'Pick it up');
    }
    if ($free && (int)$ir['energy'] >= streets_cost((int)$ir['maxenergy'])) {
        $add(38, 'streets.php', 'lamp', 'Hit the streets', 'A walk costs ' . streets_cost((int)$ir['maxenergy']) . ' energy. Somebody is always up to something.', 'Go for a walk', 'walk');
    }
    if ((int)$ir['job'] === 0) {
        !home_facts($ir)['jobs'] || $add($level < 10 ? 80 : 20, 'job.php', 'briefcase', 'Get a job', 'Your first three shifts can be worked straight away, and they build your stats.', 'See who is hiring', 'hiring');
    } elseif (home_facts($ir)['shift']) {
        $add(65, 'job.php', 'briefcase', 'Your shift is waiting', 'Two things will happen. You choose what you learn.', 'Go to work', 'shift');
    }
    $has = home_facts($ir);
    $bounty = $has['bounty'];
    if ($bounty > 0) {
        $add(95, 'bounties.php', 'crosshair', 'There is a price on your head', money_formatter($bounty) . ' to whoever puts you in hospital.', 'See who wants you', 'you', true);
    }
    if ($has['rest'] > time() && (int)$ir['hospital'] === 0) {
        $add(88, (int)$ir['money'] > 0 ? 'bank.php' : 'hospital.php', 'shield', 'Nobody can start on you for ' . fair_left($has['rest'] - time()), 'You were beaten, and that buys you a while. It is over if you start on another player.' . ((int)$ir['money'] > 0 ? ' Time to put your ' . money_formatter((int)$ir['money']) . ' somewhere safe.' : ''), (int)$ir['money'] > 0 ? 'Go to the bank' : 'How it works');
    }
    $daily = once('daily', fn () => daily_status($id, $level));
    if (!$daily['claimed']) {
        $add(90, 'daily.php', 'gift', 'Claim your daily reward', 'Day ' . $daily['next'] . ' pays ' . money_formatter($daily['reward']['money']) . ($daily['reward']['crystals'] ? " and {$daily['reward']['crystals']} gold" : '') . '.', 'Claim it', 'claim', true);
    }
    $season = season_waiting($id, once('season', fn () => season_status($id)));
    if ($season > 0) {
        $add(85, 'season.php', 'star', 'Season rewards are waiting', $season . ' to collect.', 'Collect them', 'collect', true);
    }
    $missions = once('missions', fn () => missions_today($id, $level));
    $ready = count(array_filter($missions, fn ($m) => (int)$m['claimed'] === 0 && (int)$m['progress'] >= (int)$m['target']));
    $open = count(array_filter($missions, fn ($m) => (int)$m['progress'] < (int)$m['target']));
    if ($ready > 0) {
        $add(84, 'missions.php', 'target', 'A mission is finished', $ready . ' reward' . ($ready === 1 ? '' : 's') . ' to collect.', 'Collect', 'collect', true);
    } elseif ($open > 0) {
        $next = array_values(array_filter($missions, fn ($m) => (int)$m['progress'] < (int)$m['target']))[0];
        $add(40, 'missions.php', 'target', 'Today\'s missions', mission_text($next) . " ({$next['progress']} of {$next['target']}). {$open} still open.", 'See the missions', $open . ' open');
    }
    $firm = $has['business'] ? firm_waiting($id) : null;
    if ($firm !== null) {
        $add($firm['weight'], 'business.php?f=' . $firm['firm'], 'briefcase', $firm['title'], $firm['text'], $firm['do'], 'look in', $firm['weight'] >= 80);
    }
    $loan = $has['loan'] !== null && $has['loan']['due'] - time() < 2 * 86400 ? loan_of($id) : null;       // what it has come to is another question to the database
    if ($loan !== null && $loan['share'] === 0) {
        $add(92, 'loanshark.php', 'bank', $loan['overdue'] ? 'Your loan is overdue' : 'Your loan is due soon', 'You owe ' . money_formatter($loan['owed']) . '. His men collect what they can find. If you cannot pay, he can be talked to.', 'Go and see him', 'pay up', true);
    }
    $inv = $has['investment'];
    if ($inv !== null && $inv['ready']) {
        $add(83, 'invest.php', 'vault', 'Your investment has matured', money_formatter($inv['amount'] + $inv['interest']) . ' is ready to collect.', 'Collect it', 'collect', true);
    }
    $pet = $has['pet'];
    if ($pet !== null && $pet['full'] < 30) {
        $add(70, 'pet.php', 'paw', e($pet['name']) . ' is hungry', 'Fed ' . $pet['full'] . '%. It will not train or race until it eats.', 'Feed it', 'hungry', true);
    } elseif ($pet !== null && $pet['can_train_in'] === 0 && (int)$ir['energy'] >= MCC_PET_TRAIN_ENERGY) {
        $add(35, 'pet.php', 'paw', e($pet['name']) . ' is ready to train', 'A session costs ' . MCC_PET_TRAIN_ENERGY . ' energy.', 'Train it', 'ready');
    }
    if ($free && (int)$ir['brave'] > 0) {
        $add(60, 'criminal.php', 'mask', 'You have brave to spend', (int)$ir['brave'] . ' of ' . (int)$ir['maxbrave'] . '. Crimes pay cash and experience.', 'Find a crime', (int)$ir['brave'] . ' brave');
    }
    if ((int)$ir['hospital'] <= 0 && (int)$ir['energy'] >= (int)$ir['maxenergy'] / 2) {
        $add(55, 'gym.php', 'dumbbell', 'You have energy to train', (int)$ir['energy'] . ' of ' . (int)$ir['maxenergy'] . '. Will is at ' . (int)($ir['will'] / max(1, $ir['maxwill']) * 100) . '%.', 'Go and train', (int)$ir['energy'] . ' energy');
    }
    if ((int)$ir['money'] >= 25000 && (int)$ir['bankmoney'] >= 0) {
        $add(50, 'bank.php', 'bank', 'You are carrying a lot of cash', money_formatter((int)$ir['money']) . ' in your pocket can be mugged. The bank is safe.', 'Bank it', 'bank it');
    } elseif ((int)$ir['money'] >= 25000) {
        $add(50, 'bank.php', 'bank', 'Open a bank account', money_formatter((int)$ir['money']) . ' in your pocket can be mugged.', 'Open one', 'open one');
    }
    if ($has['work'] > time()) {
        $add(58, 'residents.php', 'briefcase', 'You have a job on', 'You said yes to a resident, and they pay when it is done. ' . ucfirst(fair_left($has['work'] - time())) . ' left.', 'What it was');
    } elseif ($has['work'] < 0 && $level >= MCC_RESIDENT_WORK_LEVELS[0] && $level <= MCC_RESIDENT_WORK_LEVELS[1]) {
        $add(48, 'residents.php#work', 'briefcase', 'Somebody has work for you', 'One small job a day for a resident, paid when it is done.', 'See who is asking');
    }
    if ((int)$ir['gang'] === 0 && $level >= 3) {
        $add(20, 'gangcentral.php', 'users', 'Join a gang', 'Gangs hold territory and get paid for it every Monday.', 'Meet the gangs');
    }
    if ($inv === null && (int)$ir['money'] >= 5000) {
        $add(15, 'invest.php', 'vault', 'Put money to work', 'A week in the investment bank pays ' . (MCC_INVEST_TERMS[7] / 10) . '%.', 'See the terms');
    }
    usort($out, fn ($a, $b) => $b['weight'] <=> $a['weight']);
    return $out;
}

/** What the dashboard needs to know before asking for the details: the price on their head, their gang's name (HTML), and which things they have. One query. */
function home_facts(array $ir): array
{
    return once('home_facts', function () use ($ir) {
        global $db;
        $id = (int)$ir['userid'];
        [$work, $asked] = resident_work_home_sql($ir);
        $r = $db->row("SELECT (SELECT COALESCE(SUM(`amount`), 0) FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open') AS `bounty`, (SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?) AS `gang`,
            EXISTS (SELECT 1 FROM `v4_firms` WHERE `owner` = ? OR `manager` = ?) AS `business`, EXISTS (SELECT 1 FROM `jobs`) AS `jobs`,
            (SELECT CONCAT(`rest_from`, ' ', `rest_to`) FROM `v4_fair` WHERE `userid` = ? AND `dare_to` <= ?) AS `rest`, " . MCC_CAREER_WAITING . " AS `shift`, {$work} AS `work`, " . '`p`.`name`, `p`.`level`, `p`.`last_fed`, `p`.`last_trained`,
            `l`.`principal`, `l`.`repaid`, `l`.`taken`, `l`.`due`, `l`.`chased`, `i`.`amount`, `i`.`rate`, `i`.`started`, `i`.`matures`
            FROM (SELECT ? AS `id`) AS `w` LEFT JOIN `v3_pets` AS `p` ON `p`.`userid` = `w`.`id` LEFT JOIN `v3_loans` AS `l` ON `l`.`userid` = `w`.`id` LEFT JOIN `v3_investments` AS `i` ON `i`.`userid` = `w`.`id`',
            [$id, (int)$ir['gang'], $id, $id, $id, time(), $id, career_day(), MCC_CAREER_FREE, ...$asked, $id]);
        [$from, $to] = array_map('intval', explode(' ', (string)$r['rest'])) + [1 => 0];
        $rest = fair_rest_until(fair_up(['rest_from' => $from, 'rest_to' => $to, 'dare_to' => 0], $id, (int)$ir['hospital'], time()), (int)$r['bounty'] >= fair_price((int)$ir['level']), time());
        $of = fn (string ...$cols): array => array_intersect_key($r, array_flip($cols));
        return ['bounty' => (int)$r['bounty'], 'gang' => (string)$r['gang'], 'business' => (bool)$r['business'], 'rest' => $rest,
            'loan' => $r['principal'] === null ? null : array_map('intval', $of('principal', 'repaid', 'taken', 'due', 'chased')),
            'investment' => $r['matures'] === null ? null : invest_sums($of('amount', 'rate', 'started', 'matures'), time()),
            'pet' => $r['last_fed'] === null ? null : pet_now($r, time()), 'jobs' => (bool)$r['jobs'], 'shift' => (bool)$r['shift'], 'work' => (int)$r['work']];
    });
}

/** The same, as marks for the map: [page => ['text', 'hot']]. Where a page has two things waiting, the more pressing one shows. */
function home_marks(array $suggestions): array
{
    $out = [];
    foreach ($suggestions as $s) {
        $page = strtok($s['href'], '?');
        if ($s['mark'] !== '' && !isset($out[$page])) {
            $out[$page] = ['text' => $s['mark'], 'hot' => $s['weight'] >= 50];
        }
    }
    return $out;
}

/** The player's last few events, newest first: [['time', 'text' (HTML, as the game wrote it), 'unread'], ...]. */
function home_events(int $userid, int $limit = 6): array
{
    global $db;
    return $db->all('SELECT `evTIME` AS `time`, `evTEXT` AS `text`, (`evREAD` = 0) AS `unread` FROM `events` WHERE `evUSER` = ? ORDER BY `evTIME` DESC, `evID` DESC LIMIT ' . max(1, min($limit, 20)), [$userid]);
}

/** Everything the player owns that has a cash value the game knows, less what they owe. What counts, and for how much, is in engine/mods/Worth.php. One query. */
function home_net_worth(array $ir): int
{
    return worth_of($ir)['sum'];
}

/**
 * Where the player ranks for each battle stat and for all five together, in one query (the dashboard used to ask
 * six separate questions). Returns ['strength' => rank, ..., 'total' => rank]; 1 is top. NPCs are left out.
 */
function home_ranks(array $ir): array
{
    global $db;
    $cols = ['strength', 'agility', 'guard', 'labour', 'IQ'];
    $select = [];
    $params = [];
    $total = 0.0;
    foreach ($cols as $c) {
        $select[] = "COALESCE(SUM(`us`.`{$c}` > ?), 0) AS `{$c}`";
        $params[] = (float)$ir[$c];
        $total += (float)$ir[$c];
    }
    $select[] = 'COALESCE(SUM(`us`.`strength` + `us`.`agility` + `us`.`guard` + `us`.`labour` + `us`.`IQ` > ?), 0) AS `total`';
    $params[] = $total;
    $params[] = (int)$ir['userid'];
    $r = $db->row('SELECT ' . implode(', ', $select) . ' FROM `userstats` AS `us` INNER JOIN `users` AS `u` ON `u`.`userid` = `us`.`userid` WHERE `us`.`userid` <> ? AND `u`.`user_level` <> 0', $params);
    return array_map(fn ($n) => (int)$n + 1, $r);
}
