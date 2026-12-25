<?php
declare(strict_types=1);

/**
 * LMCodes: asking for something, and everything that can be done about being asked. The rest of it is in Dirt.php.
 *
 * A demand is a line from a list and one of DIRT_WANTS: money on a scale of three that depends on the target's level, a
 * favour the game can check by itself, or a truce. It comes without a name.
 *
 * THE ONE WHO IS ASKED can always answer: pay, do the favour, refuse and take what is printed (dirt_publish(): stated on
 * the page before they choose), steal it back, find out who it is, or lay something they hold themselves on the table and
 * have both burned. They have DIRT_ANSWER hours, and never less than DIRT_SEEN hours from when they were next in the game.
 * Somebody who does not come back at all loses nothing: after DIRT_GONE days it lapses.
 *
 * WHERE IT IS HIDDEN. DIRT_HIDES is six places and three things about each: dry or damp, high or low, warm or cold. One of
 * the three can be told from the envelope. Asking about, which works DIRT_ASKING times in a hundred, gives another, or
 * something about who. There is one try at the place itself.
 *
 * Computer-run people are asked in the same way and answer in a few hours (dirt_think). Now and then they do the asking:
 * dirt_tick(), which runs from the first page after the moment in the setting engine_dirt_due.
 */
const DIRT_WANTS = ['money' => 'Money', 'noise' => 'Make some noise', 'carry' => 'Fetch me something', 'blame' => 'Take the blame', 'truce' => 'Leave me alone'];
const DIRT_PRICES = [1 => 1.0, 2 => 2.5, 3 => 5.0];      // percent of an ordinary day at the lower of the two levels
const DIRT_PRICE_WORDS = [1 => 'A token', 2 => 'A fair price', 3 => 'What it hurts'];
const DIRT_NPC_PRICES = [1 => 0.45, 2 => 0.9, 3 => 1.6]; // the same, of somebody computer-run
const DIRT_NPC_PAYS = [1 => 78, 2 => 58, 3 => 36];       // percent, that they do; a bad secret and a sharp picture add, and so does their temper
const DIRT_CUT = 10;                       // percent of money between players that the boy who carries the envelope keeps
const DIRT_ASKS = 2;                       // demands one player can send in a day
const DIRT_ANSWER = 48;                    // hours to answer
const DIRT_SEEN = 24;                      // hours to answer, from when they were next in the game
const DIRT_GONE = 7;                       // days, after which nobody was home
const DIRT_FAVOUR = 72;                    // hours to do a favour
const DIRT_NOISE = 12;                     // crimes: the favour
const DIRT_BLAME = [8, 16];                // points of heat taken on, and taken off
const DIRT_COOL = 14;                      // points off for the one who had the noise made for them
const DIRT_CARRIED = 25;                   // sheets of paper that come of a journey (Funny.php)
const DIRT_TRUCE_DAYS = 5;
const DIRT_ASKABOUT = 3;                   // times one can ask about, for each demand
const DIRT_ASKING = 48;                    // percent, that it gives something
const DIRT_LIFT = 88;                      // percent, that it can be got out of the right place
const DIRT_BRAVE = 0.15;                   // of the brave bar, for a try at it
const DIRT_LATE = 2 * 3600;                // seconds behind, while people play, before the health page says so
const DIRT_EVERY = 6;                      // days between two demands from computer-run people
/** [where, dry, high, warm, what is found if it is not there] */
const DIRT_HIDES = [
    ['Up a stove pipe', 1, 1, 1, 'soot, and a surprised bird'],
    ['Under the wash-house copper', 0, 0, 1, 'one sock'],
    ['In a hatbox, on a wardrobe', 1, 1, 0, 'a hat'],
    ['Behind the cistern', 0, 1, 0, 'a spider, and a bottle somebody else has hidden'],
    ['In a biscuit tin, in the cellar', 1, 0, 0, 'biscuits, of a certain age'],
    ['Under the boards of a rowing boat', 0, 0, 0, 'the river'],
];
const DIRT_CLUES = [['It has been damp. The ink has run at one corner.', 'It is bone dry, and it crackles.'], ['The boy says they went down to fetch it.', 'The boy says they went up to fetch it.'], ['It was cold to the touch when it came.', 'It was still warm when it came.']];

/** A row as the rules use it. */
function dirt_ask_unpack(array $a): array
{
    foreach (['id', 'dirt', 'holder', 'target', 'step', 'sum', 'line', 'hide', 'clues', 'known', 'asked', 'tried', 'from_n', 'need', 'sent', 'seen', 'due', 'ended'] as $k) {
        $a[$k] = (int)$a[$k];
    }
    return $a;
}

function dirt_ask_get(int $id, bool $lock = false): ?array
{
    global $db;
    $a = $db->row('SELECT * FROM `v4_dirt_asks` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $a === null ? null : dirt_ask_unpack($a);
}

function dirt_ask_set(int $id, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_dirt_asks` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), $id]);
}

/** The demand on a player's mat, with the print it is about, or null. One query. */
function dirt_mat(int $userid): ?array
{
    global $db;
    $a = $db->row("SELECT `a`.*, `d`.`deed`, `d`.`ref`, `d`.`city`, `d`.`at`, `d`.`sharp`, `d`.`seed`, `h`.`username` AS `h_name`, `h`.`level` AS `h_level`, `h`.`gang` AS `h_gang` FROM `v4_dirt_asks` AS `a` INNER JOIN `v4_dirt` AS `d` ON `d`.`id` = `a`.`dirt`
        LEFT JOIN `users` AS `h` ON `h`.`userid` = `a`.`holder` WHERE `a`.`target` = ? AND `a`.`state` IN ('open', 'doing') ORDER BY `a`.`id` LIMIT 1", [$userid]);
    return $a === null ? null : ['ref' => (int)$a['ref'], 'city' => (int)$a['city'], 'at' => (int)$a['at'], 'sharp' => (int)$a['sharp'], 'seed' => (int)$a['seed'], 'who' => ''] + dirt_ask_unpack($a);
}

/** The last few demands a player sent, or was sent, that are over. */
function dirt_past(int $userid, int $limit = 8): array
{
    global $db;
    return array_map(fn (array $a): array => ['ref' => (int)$a['ref'], 'd_target' => (int)$a['d_target']] + dirt_ask_unpack($a), $db->all("SELECT `a`.*, `d`.`deed`, `d`.`ref`, `d`.`who`, `d`.`target` AS `d_target`, `u`.`username` FROM `v4_dirt_asks` AS `a` INNER JOIN `v4_dirt` AS `d` ON `d`.`id` = `a`.`dirt`
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`target` WHERE (`a`.`holder` = ? OR `a`.`target` = ?) ORDER BY `a`.`id` DESC LIMIT " . max(1, min(20, $limit)), [$userid, $userid]));
}

/** What a step of the scale comes to between these two levels. */
function dirt_price(int $step, int $level, int $other): int
{
    return dirt_sum(DIRT_PRICES[$step], min($level, $other));
}

/** What the picture can carry: a blur is worth a token and no more. */
function dirt_most(array $d): int
{
    return max(1, min(3, $d['sharp'], dirt_weight($d) + 1));
}

/** What refusing costs, in words, for the page and before anybody chooses. */
function dirt_threat(array $d): string
{
    return DIRT_HEAT[dirt_weight($d) - 1] . ' points of heat out of a hundred, a line on the Wire, and the papers, the money and the law all think a little less of you';
}

// ---------------------------------------------------------------- asking

/** Send a demand. $want is one of DIRT_WANTS, $step 1 to 3 for money, $line a number in the list of lines, $hide where the print will be. */
function dirt_send(int $userid, int $id, string $want, int $step, int $line, int $hide): array|string
{
    global $db;
    $target = (int)(dirt_get($id)['target'] ?? 0);
    return dirt_do($userid, function (array $u, array $me, array &$later, array $rows) use ($db, $userid, $id, $want, $step, $line, $hide, $target): array|string {
        $d = dirt_mine($userid, $id);
        if (is_string($d)) {
            return $d;
        }
        $alone = dirt_alone($d);
        $why = match (true) {
            !isset(DIRT_WANTS[$want]) || !isset(DIRT_HIDES[$hide]) || !isset(dirt_words('lines')[$line]) || ($alone && $want !== 'money') => 'That is not one of the things you can ask for.',
            $want === 'money' && (!isset(DIRT_PRICES[$step]) || $step > dirt_most($d)) => 'The picture will not carry that much. ' . DIRT_SHARP[$d['sharp']] . ' is worth ' . lcfirst(DIRT_PRICE_WORDS[dirt_most($d)]) . ' at most.',
            $me['asks'] >= DIRT_ASKS => 'Two envelopes a day. After that the boy starts to wonder.',
            $db->value("SELECT 1 FROM `v4_dirt_asks` WHERE `holder` = ? AND `state` IN ('open', 'doing', 'wait') LIMIT 1", [$userid]) !== null => 'You are waiting for an answer already. One at a time.',
            !$alone && (int)$u['user_level'] > 1 => 'Staff keep out of the other players\' business.',
            !$alone && !isset($rows[$target]) => 'They have left town.',
            !$alone => dirt_shielded($rows[$target], $userid) ?? dirt_rested($target, true),
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $now = time();
        $sum = $want !== 'money' ? 0 : ($alone ? dirt_sum(DIRT_NPC_PRICES[$step], (int)$u['level']) : dirt_price($step, (int)$u['level'], (int)$rows[$target]['level']));
        $due = $now + ($alone ? random_int(90, 9 * 60) * 60 : DIRT_ANSWER * 3600);
        $db->insert('v4_dirt_asks', ['dirt' => $id, 'holder' => $userid, 'target' => $target, 'want' => $want, 'step' => $want === 'money' ? $step : 1, 'sum' => $sum, 'line' => $line, 'hide' => $hide, 'clues' => 1 << random_int(0, 2),
            'state' => $alone ? 'wait' : 'open', 'sent' => $now, 'due' => $due]);
        $db->exec("UPDATE `v4_dirt` SET `state` = 'out', `stale` = GREATEST(`stale`, ?) WHERE `id` = ?", [$due + 10 * 86400, $id]);
        dirt_me_set($userid, $me, ['asks' => $me['asks'] + 1]);
        dirt_due($due);
        if (!$alone) {
            $later[] = fn () => event_add($target, "There is an envelope on your mat, with a photograph of you in it, and no name. You have at least " . DIRT_SEEN . " hours to think. <a href='dirt.php'>Open it</a>");
        }
        return ['name' => dirt_name($d), 'sum' => $sum, 'alone' => $alone];
    }, [$target]);
}

// ---------------------------------------------------------------- answering

/**
 * An answer: the target's row and the holder's are locked, then the demand, then the print. $work gets (user, demand,
 * print, &$later, rows, me) and returns as in dirt_do().
 */
function dirt_reply(int $userid, int $id, callable $work, array $states = ['open']): array|string
{
    $first = dirt_ask_get($id);
    if ($first === null || $first['target'] !== $userid) {
        return 'There is nothing like that on your mat.';
    }
    $gone = false;
    $out = dirt_do($userid, function (array $u, array $me, array &$later, array $rows) use ($id, $work, $states, &$gone): array|string {
        $a = dirt_ask_get($id, true);
        $d = dirt_get($a['dirt'], true);
        $gone = $a['holder'] > 0 && !isset($rows[$a['holder']]);
        if ($gone) {
            return 'Whoever sent it has left town, and nobody is waiting for an answer. It is over, and it costs you nothing.';
        }
        if (!in_array($a['state'], $states, true) || $d['state'] !== 'out') {
            return 'That is settled already.';
        }
        return $work($u, $a, $d, $later, $rows, $me);
    }, [$first['holder']]);
    if ($gone) {
        dirt_void($first['dirt']);
    }
    return $out;
}

/** End a demand and the print with it, and tell whoever is waiting. $tell is safe HTML, or ''. */
function dirt_settle(array $a, string $state, string $print, array &$later, string $tell = ''): void
{
    dirt_ask_set($a['id'], ['state' => $state, 'ended' => time()]);
    dirt_end($a['dirt'], $print);
    if ($a['holder'] > 0 && $tell !== '') {
        $later[] = fn () => event_add($a['holder'], $tell . " <a href='dirt.php'>The darkroom</a>");
    }
}

/** Pay, or take on the favour. The two that are only a promise or a bit of heat are over at once. */
function dirt_yes(int $userid, int $id): array|string
{
    global $db;
    return dirt_reply($userid, $id, function (array $u, array $a, array $d, array &$later, array $rows) use ($db, $userid): array|string {
        $name = e($u['username']);
        if ($a['want'] === 'money') {
            if (!wallet_take($userid, 'money', $a['sum'])) {
                return 'It says ' . money_formatter($a['sum']) . ', and you do not have that on you.';
            }
            $gets = $a['sum'] - (int)ceil($a['sum'] * DIRT_CUT / 100);
            if (isset($rows[$a['holder']])) {
                wallet_give($a['holder'], 'money', $gets);
            }
            dirt_settle($a, 'paid', 'used', $later, "{$name} paid. The boy kept his tenth, and " . money_formatter($gets) . ' is yours. They have the print, and there was only the one.');
            return ['did' => 'money', 'money' => -$a['sum']];
        }
        if ($a['want'] === 'truce') {
            $pair = [min($userid, $a['holder']), max($userid, $a['holder'])];
            $db->run('INSERT INTO `v4_dirt_truces` (`a`, `b`, `until`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `until` = VALUES(`until`)', [...$pair, time() + DIRT_TRUCE_DAYS * 86400]);
            dirt_settle($a, 'done', 'used', $later, "{$name} gives you their word: " . DIRT_TRUCE_DAYS . ' days. Yours is given too. Neither of you can start a fight with the other.');
            return ['did' => 'truce', 'name' => (string)($rows[$a['holder']]['username'] ?? '')];
        }
        if ($a['want'] === 'blame') {
            $later[] = fn () => heat_change($userid, fn (array $row): array => ['points' => $row['points'] + DIRT_BLAME[0]]);
            if ($a['holder'] > 0) {
                $later[] = fn () => heat_cool($a['holder'], DIRT_BLAME[1]);
            }
            dirt_settle($a, 'done', 'used', $later, "{$name} walked into the precinct and said it was them. " . DIRT_BLAME[1] . ' points of heat have gone from your name.');
            return ['did' => 'blame'];
        }
        $n = progress_get($userid, $a['want'] === 'noise' ? 'crimes' : 'travel');
        dirt_ask_set($a['id'], ['state' => 'doing', 'from_n' => $n, 'need' => $a['want'] === 'noise' ? DIRT_NOISE : 1, 'due' => time() + DIRT_FAVOUR * 3600, 'seen' => time()]);
        return ['did' => 'doing'];
    });
}

/** How far a favour has got: [done, wanted]. One query. */
function dirt_favour_at(array $a): array
{
    return [max(0, min($a['need'], progress_get($a['target'], $a['want'] === 'noise' ? 'crimes' : 'travel') - $a['from_n'])), $a['need']];
}

/** A favour that has been done: said so, and over. */
function dirt_favour_done(int $userid, int $id): array|string
{
    global $db;
    return dirt_reply($userid, $id, function (array $u, array $a, array $d, array &$later, array $rows) use ($db): array|string {
        [$has, $need] = dirt_favour_at($a);
        if ($has < $need) {
            return 'It is not done yet.';
        }
        $name = e($u['username']);
        if ($a['want'] === 'noise') {
            if ($a['holder'] > 0) {
                $later[] = fn () => heat_cool($a['holder'], DIRT_COOL);
            }
            dirt_settle($a, 'done', 'used', $later, "{$name} has made so much noise that nobody is looking at you: " . DIRT_COOL . ' points of heat off.');
        } else {
            if ($a['holder'] > 0) {
                funny_paper_add($a['holder'], DIRT_CARRIED);
            }
            dirt_settle($a, 'done', 'used', $later, "{$name} has been, and is back, with " . DIRT_CARRIED . " sheets of very good paper. <a href='funny.php'>It is by your press</a>, if you have one.");
        }
        return ['did' => $a['want'] . '_done'];
    }, ['doing']);
}

/** No. It is printed, and that is all that can come of it. */
function dirt_no(int $userid, int $id): array|string
{
    return dirt_reply($userid, $id, function (array $u, array $a, array $d, array &$later): array|string {
        dirt_settle($a, 'refused', 'paper', $later, e($u['username']) . ' would not. It is in the paper, and you have nothing in your hand.');
        $later[] = fn () => dirt_publish($d);
        return ['did' => 'refused'];
    }, ['open', 'doing']);
}

/** Ask about: where it is, or who it is. Three times, and it does not always work. */
function dirt_ask_about(int $userid, int $id, string $what): array|string
{
    return dirt_reply($userid, $id, function (array $u, array $a) use ($userid, $what): array|string {
        $left = array_values(array_filter([0, 1, 2], fn (int $i): bool => ($a['clues'] & (1 << $i)) === 0));
        $why = match (true) {
            !in_array($what, ['where', 'who'], true) => 'Ask about what?',
            $a['asked'] >= DIRT_ASKABOUT => 'You have asked everybody who will talk to you.',
            $what === 'where' && !$left => 'You know all there is to know about where.',
            $what === 'who' && $a['known'] >= 2 => 'You know who.',
            !bar_spend($userid, 'energy', dirt_energy($u)) => 'It takes ' . dirt_energy($u) . ' energy to walk about asking.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $set = ['asked' => $a['asked'] + 1];
        if (random_int(1, 100) > DIRT_ASKING) {
            dirt_ask_set($a['id'], $set);
            return ['did' => 'silence'];
        }
        if ($what === 'where') {
            $i = $left[random_int(0, count($left) - 1)];
            dirt_ask_set($a['id'], $set + ['clues' => $a['clues'] | (1 << $i)]);
            return ['did' => 'where', 'clue' => DIRT_CLUES[$i][DIRT_HIDES[$a['hide']][$i + 1]]];
        }
        dirt_ask_set($a['id'], $set + ['known' => $a['known'] + 1]);
        if ($a['known'] + 1 >= 2 && $a['holder'] > 0) {
            global $db;
            $db->exec('UPDATE `v4_dirt_people` SET `after` = ?, `after_to` = ? WHERE `userid` = ?', [$a['holder'], time() + 7 * 86400, $userid]);
        }
        return ['did' => 'who', 'known' => $a['known'] + 1];
    }, ['open', 'doing']);
}

/** What is known about whoever sent it, as safe HTML, or ''. $a is a row from dirt_mat(). */
function dirt_known(array $a): string
{
    if ($a['known'] === 0) {
        return '';
    }
    if ($a['holder'] === 0) {
        $n = dirt_npc($a['npc']);
        return $a['known'] === 1 ? 'They were born here, more or less, and will be here when we have all gone. That is somebody who belongs to ' . e(city_name($n['city'])) . '.' : 'It is ' . ($n['link'] !== '' ? "<a href='" . e($n['link']) . "'>" . e($n['name']) . '</a>' : e($n['name'])) . '.';
    }
    $from = max(1, intdiv($a['h_level'] ?? 1, 10) * 10);
    return $a['known'] === 1 ? 'Somebody like you: about level ' . $from . ' to ' . ($from === 1 ? 9 : $from + 9) . ', ' . ((int)$a['h_gang'] > 0 ? 'with a gang behind them.' : 'and nobody\'s colours on.')
        : "It is <a href='viewuser.php?u={$a['holder']}'>" . e($a['h_name'] ?? 'Somebody who has left') . '</a>. You will be looking out for them for a week: when you go out with the camera, that is who you are hoping to see.';
}

/** The one try at taking it back. */
function dirt_steal(int $userid, int $id, int $hide): array|string
{
    return dirt_reply($userid, $id, function (array $u, array $a, array $d, array &$later) use ($userid, $hide): array|string {
        $brave = max(1, (int)ceil((int)$u['maxbrave'] * DIRT_BRAVE));
        $why = match (true) {
            !isset(DIRT_HIDES[$hide]) => 'Look where?',
            $a['tried'] > 0 => 'You have had your try. They have moved it, and bought a dog.',
            (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 => 'Not from in here.',
            !bar_spend($userid, 'brave', $brave) => "It takes {$brave} brave to go through somebody's house in the dark.",
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        if ($hide === $a['hide'] && random_int(1, 100) <= DIRT_LIFT) {
            dirt_settle($a, 'taken', 'back', $later, 'It has gone. ' . DIRT_HIDES[$hide][0] . ', where you left it, there is a space, very neat, and a thank-you card.');
            return ['did' => 'got', 'where' => $hide];
        }
        dirt_ask_set($a['id'], ['tried' => 1]);
        return ['did' => 'missed', 'where' => $hide, 'right' => $hide === $a['hide']];
    }, ['open', 'doing']);
}

/** Lay something of your own on the table: both are burned, and nobody owes anybody. Needs a name, and a print with that person in it. */
function dirt_square(int $userid, int $id): array|string
{
    global $db;
    return dirt_reply($userid, $id, function (array $u, array $a, array $d, array &$later) use ($db, $userid): array|string {
        if ($a['known'] < 2 || $a['holder'] === 0) {
            return 'You would need to know who, and to have something on them.';
        }
        $mine = $db->row("SELECT `id` FROM `v4_dirt` WHERE `holder` = ? AND `target` = ? AND `state` = 'held' AND `stale` > ? ORDER BY `id` LIMIT 1 FOR UPDATE", [$userid, $a['holder'], time()]);
        if ($mine === null) {
            return 'You have nothing on them. Go out and look.';
        }
        dirt_end((int)$mine['id'], 'square');
        dirt_settle($a, 'square', 'square', $later, e($u['username']) . ' knew it was you, and had one of you. Two matches, one saucer. Nobody owes anybody.');
        return ['did' => 'square'];
    }, ['open', 'doing']);
}

/** Whether a player holds something on another that could be laid on the table. */
function dirt_has_on(int $userid, int $other): bool
{
    global $db;
    return $other > 0 && $db->value("SELECT 1 FROM `v4_dirt` WHERE `holder` = ? AND `target` = ? AND `state` = 'held' AND `stale` > ? LIMIT 1", [$userid, $other, time()]) !== null;
}

/** Tell staff about a demand. What they get is the number and what was asked: there are no words of anybody's in it to quote. */
function dirt_report(int $userid, int $id): array|string
{
    global $db;
    return dirt_reply($userid, $id, function (array $u, array $a) use ($db, $userid): array|string {
        if ($a['holder'] === 0) {
            return 'That one came from somebody computer-run. If it is wrong all the same, <a href="tickets.php">tell us</a>.';
        }
        if ($db->exec("INSERT IGNORE INTO `v4_talk_reports` (`kind`, `ref`, `userid`, `at`) VALUES ('dirt', ?, ?, ?)", [$a['id'], $userid, time()]) !== 1) {
            return 'Staff have that already.';
        }
        $db->insert('preports', ['prREPORTER' => $userid, 'prREPORTED' => $a['holder'], 'prTEXT' => "Demand number {$a['id']} in the darkroom (" . DIRT_WANTS[$a['want']] . '). See staff_dirt.php?ask=' . $a['id']]);
        return ['did' => 'reported'];
    }, ['open', 'doing']);
}

// ---------------------------------------------------------------- truces

/** Until when two players have promised to leave each other alone, or 0. One query. */
function dirt_truce(int $a, int $b): int
{
    global $db;
    return (int)$db->value('SELECT `until` FROM `v4_dirt_truces` WHERE `a` = ? AND `b` = ? AND `until` > ?', [min($a, $b), max($a, $b), time()], 0);
}

// ---------------------------------------------------------------- what happens by itself

/** Something will be due then. */
function dirt_due(int $at): void
{
    global $db, $set;
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_dirt_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
    $set['engine_dirt_due'] = min($at, (int)($set['engine_dirt_due'] ?? $at));
}

/**
 * Do a piece of the clock's work without its trouble becoming that of whoever's page this is, or of the piece after it. A fault is
 * undone, and written down where staff see it (staff_health.php). True if it was done, false if it broke, null if somebody else had the row.
 */
function dirt_quietly(callable $do): ?bool
{
    $was = $GLOBALS['mcc_db_throw'] ?? false;
    $GLOBALS['mcc_db_throw'] = true;
    set_error_handler(static function (int $no, string $what, string $file = '', int $line = 0): bool {
        if (in_array($no, [E_WARNING, E_RECOVERABLE_ERROR, E_USER_ERROR, E_USER_WARNING], true) && (error_reporting() & $no) !== 0 && !mcc_is_legacy_notice($what)) {
            throw new ErrorException($what, 0, $no, $file, $line);
        }
        return true;
    });
    try {
        $do();
        return true;
    } catch (Throwable $e) {
        if (preg_match('/^(1205|1213)\b/', $e->getMessage()) === 1) {
            return null;
        }
        error_note('The darkroom\'s clock: ' . get_class($e) . ': ' . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), error_trace($e->getTrace()));
        return false;
    } finally {
        restore_error_handler();
        $GLOBALS['mcc_db_throw'] = $was;
    }
}

/** Everything that hangs on somebody whose account is gone, whether they are in the picture or hold it: nobody pays, and the print goes. */
function dirt_orphans(): void
{
    global $db;
    foreach ($db->all("SELECT `d`.`id` FROM `v4_dirt` AS `d` LEFT JOIN `users` AS `t` ON `t`.`userid` = IF(`d`.`target` > 0, `d`.`target`, CAST(SUBSTRING(`d`.`who`, 2) AS UNSIGNED)) LEFT JOIN `users` AS `h` ON `h`.`userid` = `d`.`holder`
        WHERE `d`.`state` IN ('held', 'out', 'sale') AND (((`d`.`target` > 0 OR `d`.`deed` = 'folk') AND `t`.`userid` IS NULL) OR (`d`.`holder` > 0 AND `h`.`userid` IS NULL)) LIMIT 50") as $r) {
        dirt_void((int)$r['id']);
    }
}

/** Percent, that somebody computer-run pays. */
function dirt_npc_odds(array $d, int $step): int
{
    $by = ['shy' => 14, 'warm' => 8, 'grand' => 4, 'dry' => 0, 'sharp' => -6, 'gruff' => -12][dirt_npc($d['who'])['temper']] ?? 0;
    return max(5, min(94, DIRT_NPC_PAYS[$step] + $by + (dirt_weight($d) - 1) * 8 + ($d['sharp'] - 2) * 6));
}

/** Somebody computer-run has thought about it. */
function dirt_think(int $id): void
{
    global $db;
    $holder = (int)(dirt_ask_get($id)['holder'] ?? 0);
    if ($holder === 0) {
        return;
    }
    dirt_do($holder, function (array $u, array $me, array &$later) use ($db, $id, $holder): array|string {
        $a = dirt_ask_get($id, true);
        if ($a['state'] !== 'wait' || $a['due'] > time()) {
            return 'Not now.';
        }
        $d = dirt_get($a['dirt'], true);
        $n = dirt_npc($d['who']);
        $folk = dirt_folk($d['who']);
        $says = dirt_words('answers')[$n['temper']] ?? dirt_words('answers')['dry'];
        $cost = fn (int $w, int $t, int $g, string $mem) => $folk > 0 ? resident_bond($folk, $holder, $w < -5 ? -3 : -2, 'late') : souls_nudge($holder, $d['who'], $w, $t, $g, ['squeezed', $mem]);
        if (random_int(1, 100) <= dirt_npc_odds($d, $a['step'])) {
            wallet_give($holder, 'money', $a['sum']);
            dirt_settle($a, 'paid', 'used', $later, '<b>' . e($n['name']) . '</b> has answered. ' . e($says[0]) . ' ' . money_formatter($a['sum']) . '.');
            $later[] = fn () => $cost(-5, -4, 8, 'You asked them for money, over a photograph. They paid.');
            return ['ok' => true];
        }
        dirt_settle($a, 'refused', 'paper', $later, '<b>' . e($n['name']) . '</b> has answered. ' . e($says[1]) . ' It is in the paper, for nothing, and there is some talk at the precinct about who sends envelopes.');
        $later[] = fn () => dirt_print_line($d);
        $later[] = fn () => $cost(-7, -5, 12, 'You asked them for money, over a photograph. They did not pay.');
        $later[] = fn () => heat_change($holder, fn (array $row): array => ['points' => $row['points'] + 4]);
        return ['ok' => true];
    });
}

/** The time to answer has run out for a player. */
function dirt_overdue(int $id): void
{
    $first = dirt_ask_get($id);
    if ($first === null || $first['target'] === 0) {
        return;
    }
    dirt_do($first['target'], function (array $u, array $me, array &$later) use ($id): array|string {
        $a = dirt_ask_get($id, true);
        $now = time();
        if (!in_array($a['state'], ['open', 'doing'], true) || $a['due'] > $now) {
            return 'Not now.';
        }
        $name = e($u['username']);
        $d = dirt_get($a['dirt'], true);
        $since = $a['state'] === 'doing' ? $a['seen'] : $a['sent'];
        if ((int)$u['laston'] <= $since) {                                   // nobody has been home
            if ($now - $since > DIRT_GONE * 86400) {
                dirt_settle($a, 'lapsed', 'stale', $later, "{$name} has not been seen since you wrote. The envelope is still on the mat, and nobody cares any more.");
            } else {
                dirt_ask_set($a['id'], ['due' => $now + 12 * 3600]);
            }
            return ['ok' => true];
        }
        if ($a['state'] === 'open' && $a['seen'] === 0) {                    // they have been in the game since: so many hours from then
            $until = (int)$u['laston'] + DIRT_SEEN * 3600;
            if ($until > $now) {
                dirt_ask_set($a['id'], ['seen' => (int)$u['laston'], 'due' => $until]);
                return ['ok' => true];
            }
        }
        if ($a['state'] === 'doing' && dirt_favour_at($a)[0] >= $a['need']) {
            dirt_ask_set($a['id'], ['due' => $now + 86400]);                 // done, and not said so. The page says it for them; this is only the clock
            $later[] = fn () => dirt_favour_done($a['target'], $a['id']);
            return ['ok' => true];
        }
        dirt_settle($a, 'refused', 'paper', $later, "{$name} said nothing at all, which is an answer. It is in the paper.");
        $later[] = fn () => dirt_publish($d);
        return ['ok' => true];
    });
}

/**
 * Somebody computer-run writes to a player about something they did: to people who are about, who have not had an envelope
 * for a while, and never more than two in one go. They ask for a token or a fair price, a bit of noise, or the blame.
 */
function dirt_npc_asks(int $now): int
{
    global $db;
    $sent = 0;
    // what they have seen for themselves comes first, then what there is to be seen
    $some = array_map('dirt_unpack', $db->all("SELECT * FROM `v4_dirt` WHERE `holder` = 0 AND `state` = 'held' AND `target` > 0 AND `stale` > ? ORDER BY `id` LIMIT 4", [$now]));
    if (random_int(1, 100) <= 60) {
        $some = array_merge($some, dirt_deeds(0, [], 3));
    }
    foreach ($some as $d) {
        if ($sent >= 2) {
            break;
        }
        $done = null;
        dirt_quietly(function () use ($db, $d, $now, &$done): void {
            $done = dirt_do($d['target'], function (array $u, array $me, array &$later) use ($db, $d, $now): array|string {
                if (dirt_shielded($u, 0) !== null || (int)$u['laston'] < $now - 86400 || $me['squeezed'] > $now - DIRT_EVERY * 86400 || dirt_rested((int)$u['userid'], true) !== null) {
                    return 'Not them.';
                }
                if (isset($d['id'])) {
                    $id = $d['id'];
                    $npc = $d['npc'];
                    if ((dirt_get($id, true)['state'] ?? '') !== 'held') {
                        return 'Gone.';
                    }
                } else {
                    $there = array_values(array_filter(souls_people(), fn (array $p): bool => (int)$p['city'] === $d['city']));
                    if (!$there) {
                        return 'Nobody saw.';
                    }
                    $npc = $there[random_int(0, count($there) - 1)]['id'];
                    if (!dirt_take(0, $d, 2, $npc)) {
                        return 'Gone.';
                    }
                    $id = (int)$db->value('SELECT `id` FROM `v4_dirt` WHERE `deed` = ? AND `ref` = ? AND `target` = ? AND `who` = ?', [$d['deed'], $d['ref'], $d['target'], '']);
                }
                $want = ['money', 'money', 'money', 'noise', 'blame'][random_int(0, 4)];
                $step = random_int(1, 2);
                $db->insert('v4_dirt_asks', ['dirt' => $id, 'npc' => $npc, 'target' => $d['target'], 'want' => $want, 'step' => $step, 'sum' => $want === 'money' ? dirt_sum(DIRT_PRICES[$step], (int)$u['level']) : 0,
                    'line' => random_int(0, count(dirt_words('lines')) - 1), 'hide' => random_int(0, 5), 'clues' => 1 << random_int(0, 2), 'sent' => $now, 'due' => $now + DIRT_ANSWER * 3600]);
                $db->exec("UPDATE `v4_dirt` SET `state` = 'out', `stale` = ? WHERE `id` = ?", [$now + 20 * 86400, $id]);
                $later[] = fn () => event_add($d['target'], 'There is an envelope on your mat, with a photograph of you in it, and no name. You have at least ' . DIRT_SEEN . " hours to think. <a href='dirt.php'>Open it</a>");
                return ['ok' => true];
            });
        });
        $sent += is_array($done) ? 1 : 0;
    }
    return $sent;
}

/**
 * Runs as each page draws its skyline: one comparison, until something is due. Then one request sees to it: answers,
 * demands whose time is up, prints gone brown, notes in the change (Funny.php), and now and then an envelope for somebody.
 */
function dirt_tick(array $ir, ?int $now = null): string
{
    global $db, $set;
    $now ??= time();
    if ((int)($set['engine_dirt_due'] ?? PHP_INT_MAX) > $now || isset(city_shut()['dirt'])) {
        return '';
    }
    $mark = (string)$set['engine_dirt_due'];
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_dirt_due' AND `conf_value` = ?", [(string)($now + 60), $mark]) !== 1) {
        return '';
    }
    $page = $GLOBALS['mcc_ledger_page'] ?? null;
    $GLOBALS['mcc_ledger_page'] = 'dirt.php';                                // whoever's page this happens to be
    dirt_quietly(fn () => $db->exec("UPDATE `v4_dirt` SET `state` = 'stale', `ended` = ?, `price` = 0 WHERE `state` IN ('held', 'sale') AND `stale` <= ?", [$now, $now]));
    dirt_quietly('dirt_orphans');
    dirt_quietly(function () use ($db, $now): void {
        foreach ($db->all("SELECT `id`, `state` FROM `v4_dirt_asks` WHERE `state` IN ('open', 'doing', 'wait') AND `due` <= ? ORDER BY `due` LIMIT 20", [$now]) as $a) {
            if (dirt_quietly(fn () => $a['state'] === 'wait' ? dirt_think((int)$a['id']) : dirt_overdue((int)$a['id'])) === false) {
                dirt_ask_set((int)$a['id'], ['due' => $now + 3600]);         // out of the way of the others, and tried again
            }
        }
    });
    $hour = intdiv($now, 3600);
    dirt_quietly(function () use ($db, $set, $now, $hour): void {
        if ((int)($set['engine_dirt_hour'] ?? 0) === $hour || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_dirt_hour' AND `conf_value` <> ?", [(string)$hour, (string)$hour]) !== 1) {
            return;
        }
        dirt_quietly(fn () => funny_change($now));
        dirt_quietly(fn () => dirt_npc_asks($now));
        if ($hour % 24 === 5) {                                              // once a day: what is long over is forgotten
            $db->exec("DELETE FROM `v4_dirt` WHERE `ended` > 0 AND `ended` < ?", [$now - 45 * 86400]);
            $db->exec("DELETE FROM `v4_dirt_asks` WHERE `ended` > 0 AND `ended` < ?", [$now - 45 * 86400]);
            $db->exec('DELETE FROM `v4_dirt_truces` WHERE `until` < ?', [$now]);
        }
    });
    $wet = 0;
    dirt_quietly(function () use ($now, &$wet): void {
        $wet = funny_dry($now);
    });
    dirt_quietly(function () use ($db, $now, $wet): void {
        global $set;
        $next = (int)$db->value("SELECT MIN(`due`) FROM `v4_dirt_asks` WHERE `state` IN ('open', 'doing', 'wait')", [], 0);
        $next = max($now + 1, min($next > 0 ? $next : PHP_INT_MAX, $wet > 0 ? $wet : PHP_INT_MAX, $now - $now % 3600 + 3600 + 137));
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_dirt_due'", [(string)$next]);
        $set['engine_dirt_due'] = $next;
    });
    $GLOBALS['mcc_ledger_page'] = $page;
    return '';
}

/** Staff take a print away, and whatever was being asked for it. Nobody pays, and nothing is printed. */
function dirt_void(int $id): bool
{
    global $db;
    return (bool)$db->transaction(function () use ($db, $id): bool {
        $db->exec("UPDATE `v4_dirt_asks` SET `state` = 'void', `ended` = ? WHERE `dirt` = ? AND `state` IN ('open', 'doing', 'wait')", [time(), $id]);
        return $db->exec("UPDATE `v4_dirt` SET `state` = 'void', `ended` = ?, `price` = 0 WHERE `id` = ? AND `state` IN ('held', 'out', 'sale')", [time(), $id]) === 1;
    });
}

/**
 * For the health page: [state, what, says, do]. The clock runs from players' pages, so it is late only by the last time a
 * player was here: a night with nobody about is not a fault.
 */
function dirt_health(): array
{
    global $db, $set;
    if (isset(city_shut()['dirt'])) {
        return ['ok', 'Demands', 'The darkroom is shut, and its clock with it.', ''];
    }
    $r = $db->row("SELECT (SELECT COALESCE(MAX(`laston`), 0) FROM `users` WHERE `user_level` = 1" . cast_not_sql('`userid`') . ") AS `seen`, COUNT(*) AS `n`, COALESCE(MIN(`due`), 0) AS `due` FROM `v4_dirt_asks` WHERE `state` IN ('open', 'doing', 'wait')");
    $late = max((int)$r['n'] > 0 ? (int)$r['seen'] - (int)$r['due'] : 0, (int)$r['seen'] - (int)($set['engine_dirt_due'] ?? 0));
    return $late > DIRT_LATE
        ? ['bad', 'Demands', 'The darkroom\'s clock has stood still for ' . time_left($late) . ' while people were playing: answers are not coming, and nothing overdue is being settled.', 'Look under Broken pages for a fault in DirtAsk.php or Funny.php. If one demand is the cause, take it away on the Darkroom page.']
        : ['ok', 'Demands', (int)$r['n'] === 0 ? 'None open.' : number_format((int)$r['n']) . ' open, and settled when they are due.', ''];
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'dirt_tick');
