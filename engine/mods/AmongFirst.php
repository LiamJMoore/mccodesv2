<?php
declare(strict_types=1);

/**
 * LMCodes: the first ten minutes. Three residents somebody new is met by, each with a name and a trouble, and each still there tomorrow (v4_among_first, among_keep()).
 * They are shown at the home page and on welcome.php, where they are talked to (welcome.php?who=); known.php hears the answer.
 *
 * WHO THEY ARE. Found as the account is made, among those who live round about: one from next door, one who has work, and one who wants something and has a real trouble
 * to ask about (AmongTrouble.php). Near a newcomer's level, up at this hour if any are, and as far as there is a choice not the three whom somebody else was given.
 *
 * WHAT IS SAID OF THEM IS READ AFRESH every time: a line about a cell or a quarrel is only there while it is so (first_topic()). The words are in engine/among/first.php.
 * They ask one question, once, and among_remember() keeps the answer. It pays nothing. Nothing here grows with the residents.
 *
 * It also has among_since(): what all four parts have to tell somebody who was out.
 */
const MCC_FIRST_DAYS = 14;                      // they stay for this long, and are shown for as long
const MCC_FIRST_LEVELS = [8, 15];               // up to here is best, up to there will do
/** Troubles for somebody with a hundred dollars and no ticket: none that must be carried to another city, and none that has to be paid for. */
const MCC_FIRST_KINDS = ['work', 'cell', 'feud', 'ring', 'patch', 'ward', 'heir'];
const MCC_FIRST_CSS = '#three{scroll-margin-top:130px}.kf{margin:0}.page .kf h4{margin:0 0 4px;font-size:24px}.kf ul{list-style:none;margin:0;padding:0}.kf li{display:grid;grid-template-columns:44px minmax(0,1fr) auto;gap:2px 12px;align-items:center;padding:9px 0;border-top:1px solid var(--line)}.kf li:first-child{border-top:0}'
    . '.kf .face{display:block;border-radius:8px}.kf li a:not(.btn){color:var(--ink);font-weight:600}.kf li small{display:block;color:var(--mute);font-size:14px;line-height:1.4}.kf form{margin:0}.kf .btn,.kf button{min-height:44px;white-space:nowrap}'
    . '.kf-line{margin:0;line-height:1.45}.kf-line a{display:inline-flex;align-items:center;min-height:44px;font-weight:600}.kf-say{display:grid;grid-template-columns:64px minmax(0,1fr);gap:14px;align-items:start;margin:0 0 18px}.kf-say .face{border-radius:10px}.kf-say blockquote{margin:4px 0 0;padding:0;border:0;font-size:18px;line-height:1.5}'
    . '.kf-do{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.page form.kf-do{margin:12px 0 0}.kf-do .btn,.kf-do button{min-height:44px;display:inline-flex;align-items:center}.kf-you{margin:0;color:var(--mute)}';

/* ---- who they are ---- */

/** An account has just been made (register.php), and nobody is logged in yet: three people are found for it. It must be quick, and may find nobody. */
function among_first_arrive(int $player): void
{
    if (faces_residents()) {
        backstage(fn () => first_find($player));             // whatever goes wrong here, the account is made and the door is open
    }
}

/** Find the three, if this player has none. Returns how many they have been given. */
function first_find(int $player): int
{
    global $db;
    $now = time();
    if ($db->value('SELECT 1 FROM `v4_among_first` WHERE `userid` = ? LIMIT 1', [$player]) !== null) {
        return 0;
    }
    $me = among_me($player);
    $pick = function () use ($db, $player, $me, $now): array {
        $all = first_near($player, $me, $now);
        $out = $names = [];
        $take = function (string $part, callable $fits) use ($all, &$out, &$names): void {
            foreach ($all as $r) {
                if (!isset($out[$r['userid']]) && !array_intersect($r['names'], $names) && $fits($r)) {
                    $out[$r['userid']] = $part;
                    array_push($names, ...$r['names']);          // two of a name on the first day are one too many
                    return;
                }
            }
        };
        $take('work', fn (array $r): bool => $r['firm'] > 0 && $r['taken'] === 0);
        in_array('work', $out, true) || $take('work', fn (array $r): bool => $r['firm'] > 0);            // of any level: hardly anybody near a newcomer's has a place yet
        $take('neighbour', fn (array $r): bool => $r['near']);
        $take('trouble', fn (array $r): bool => $r['worry'] && $r['score'] < 4 && $r['taken'] === 0);
        in_array('trouble', $out, true) || $take('trouble', fn (array $r): bool => $r['firm'] === 0);          // whoever has no work has that to ask about, if nothing else
        foreach (array_diff(['neighbour', 'trouble', 'work'], $out) as $part) {
            $take($part, fn (array $r): bool => true);
        }
        $rows = [];
        foreach ($out as $id => $part) {
            array_push($rows, $player, $id, $part, '{}', $now);
        }
        if (!$rows || $db->exec('INSERT IGNORE INTO `v4_among_first` (`userid`, `resident`, `part`, `facts`, `made`) VALUES ' . implode(', ', array_fill(0, count($out), '(?, ?, ?, ?, ?)')), $rows) === 0) {
            return [];
        }
        return $out;
    };
    $three = among_alone($pick) ?? $pick();                  // two who sign up in the same second are not given the same three
    foreach (array_keys($three) as $id) {
        among_keep($id, $player, 'first', $now + MCC_FIRST_DAYS * 86400);
    }
    $asks = array_search('trouble', $three, true);
    $asks === false || first_trouble($player, $asks);
    return count($three);
}

/** Residents round a player's block who would do, the best first: [['userid', 'names' (first and last), 'firm', 'near' (on the block itself), 'worry' (husband, wife or sweetheart in a cell or in hospital), 'taken' (by how many others who are new), 'score'], ...]. Nobody in a cell or a hospital bed, and nobody who runs a gang or a city. One query. */
function first_near(int $player, array $me, int $now): array
{
    global $db;
    [$from, $to] = [$me['lot'], $me['lot'] + $me['wide'] - 1];
    $out = [];
    foreach ($db->all('SELECT `r`.`userid`, `r`.`lot`, `r`.`starts`, `u`.`username`, `u`.`level`, COALESCE(`s`.`firm`, `h`.`firm`, 0) AS `firm`, GREATEST(COALESCE(`m`.`jail`, 0), COALESCE(`m`.`hospital`, 0)) AS `worry`, (SELECT COUNT(*) FROM `v4_among_first` AS `f` WHERE `f`.`resident` = `r`.`userid` AND `f`.`made` > ?) AS `taken`
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` LEFT JOIN `users` AS `m` ON `m`.`userid` = IF(`l`.`spouse` > 0, `l`.`spouse`, `l`.`sweet`) LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid`
        WHERE `r`.`home` = ? AND `r`.`lot` BETWEEN ? AND ? AND `r`.`state` = 1 AND `u`.`location` = `r`.`home` AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND COALESCE(`g`.`gangPRESIDENT`, 0) <> `r`.`userid`
        AND NOT EXISTS (SELECT 1 FROM `v4_hall_terms` AS `t` WHERE `t`.`userid` = `r`.`userid` AND `t`.`closed` = 0) LIMIT 300',
        [$now - MCC_FIRST_DAYS * 86400, $me['city'], max(0, $from - 2 * $me['wide']), $to + 2 * $me['wide']]) as $r) {
        $level = (int)$r['level'];
        $far = $level <= MCC_FIRST_LEVELS[0] ? 0 : ($level <= MCC_FIRST_LEVELS[1] ? 2 : 4 + intdiv($level, 10));
        $out[] = ['userid' => (int)$r['userid'], 'names' => explode(' ', resident_plain((string)$r['username'])), 'firm' => (int)$r['firm'], 'near' => (int)$r['lot'] >= $from && (int)$r['lot'] <= $to, 'worry' => (int)$r['worry'] > 20, 'taken' => (int)$r['taken'], 'score' => $far + min(3, (int)$r['taken']), 'up' => resident_awake((int)$r['starts'], $now), 'turn' => crc32("{$r['userid']}/{$player}")];
    }
    usort($out, fn (array $a, array $b): int => [$a['score'], !$a['up'], !$a['near'], $a['turn']] <=> [$b['score'], !$b['up'], !$b['near'], $b['turn']]);
    return $out;
}

/** Ask for a trouble of theirs: true when there is one now. Not for want of work while the one who was to have some has none either: that would be one story told twice. */
function first_trouble(int $player, int $resident): bool
{
    global $db;
    $idle = $db->value("SELECT 1 FROM `v4_among_first` AS `f` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `f`.`resident` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `f`.`resident` WHERE `f`.`userid` = ? AND `f`.`part` = 'work' AND `s`.`userid` IS NULL AND `h`.`userid` IS NULL LIMIT 1", [$player]) !== null;
    $t = among_trouble_deal($player, array_values(array_diff(MCC_FIRST_KINDS, $idle ? ['work'] : [])), $resident);
    $db->exec('UPDATE `v4_among_first` SET `facts` = ? WHERE `userid` = ? AND `resident` = ?', [json_encode($t > 0 ? ['trouble' => $t] : ['asked' => date('Y-m-d')]), $player, $resident]);
    return $t > 0;
}

/**
 * The three as they are this minute, in the order they are shown: rows with name (plain), username, gender, level, starts, trade, doing, did_at, hospital, jail, home, lot; mate, mate_how, mate_jail, mate_hospital; rival, rival_home, rival_lot;
 * firm_name, firm_kind, post, wage; line, line_at (the last thing in their story book); t_id, t_state (what they are asking); and part, facts (an array), made, met, stage. One query. Whoever has left is not among them.
 */
function first_rows(int $player): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `f`.`part`, `f`.`facts`, `f`.`made`, `f`.`met`, `f`.`stage`, `r`.`userid`, `r`.`trade`, `r`.`temper`, `r`.`starts`, `r`.`doing`, `r`.`did_at`, `r`.`home`, `r`.`lot`, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`hospital`, `u`.`jail`,
            `m`.`username` AS `mate`, IF(`l`.`spouse` > 0, 'wed', 'sweet') AS `mate_how`, `m`.`jail` AS `mate_jail`, `m`.`hospital` AS `mate_hospital`, IF(`vr`.`state` = 1, `v`.`username`, NULL) AS `rival`, `vr`.`home` AS `rival_home`, `vr`.`lot` AS `rival_lot`,
            `c`.`name` AS `firm_name`, `c`.`kind` AS `firm_kind`, `s`.`post`, COALESCE(`s`.`wage`, `h`.`wage`, 0) AS `wage`, `x`.`text` AS `line`, `x`.`at` AS `line_at`, `t`.`id` AS `t_id`, `t`.`state` AS `t_state`
        FROM `v4_among_first` AS `f` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `f`.`resident` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` LEFT JOIN `users` AS `m` ON `m`.`userid` = IF(`l`.`spouse` > 0, `l`.`spouse`, `l`.`sweet`) AND `m`.`user_level` = 0
        LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` AND `v`.`user_level` = 0 LEFT JOIN `v4_residents` AS `vr` ON `vr`.`userid` = `r`.`rival`
        LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid` LEFT JOIN `v4_firms` AS `c` ON `c`.`id` = COALESCE(`s`.`firm`, `h`.`firm`)
        LEFT JOIN `v4_life_lines` AS `x` ON `x`.`id` = (SELECT MAX(`y`.`id`) FROM `v4_life_lines` AS `y` LEFT JOIN `users` AS `yo` ON `yo`.`userid` = `y`.`other` WHERE `y`.`userid` = `r`.`userid` AND (`y`.`other` = 0 OR `yo`.`user_level` = 0))
        LEFT JOIN `v4_among_trouble` AS `t` ON `t`.`id` = (SELECT MAX(`q`.`id`) FROM `v4_among_trouble` AS `q` WHERE `q`.`resident` = `r`.`userid` AND `q`.`userid` = `f`.`userid`)
        WHERE `f`.`userid` = ?", [$player]) as $r) {
        foreach (['userid', 'made', 'met', 'stage', 'level', 'starts', 'did_at', 'home', 'lot', 'hospital', 'jail', 'mate_jail', 'mate_hospital', 'wage', 'line_at', 't_id'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $out[] = ['facts' => json_decode((string)$r['facts'], true) ?: [], 'name' => resident_plain((string)$r['username'])] + $r;
    }
    $order = ['neighbour' => 0, 'work' => 1, 'trouble' => 2];
    usort($out, fn (array $a, array $b): int => $order[$a['part']] <=> $order[$b['part']]);
    return $out;
}

/** The same, only while it is these days that matter: [] and no query for whoever has been here longer, and one query a visit to the city for whoever is new and was given nobody. */
function first_three(array $ir): array
{
    $id = (int)$ir['userid'];
    if ((int)$ir['signedup'] <= time() - MCC_FIRST_DAYS * 86400 || ($_SESSION['first_nobody'] ?? 0) === $id) {
        return [];
    }
    return once("first_three_{$id}", function () use ($id): array {
        $rows = first_rows($id);
        if (!$rows) {
            $_SESSION['first_nobody'] = $id;             // they are found as the account is made, before anybody is logged in, and never later
        }
        return $rows;
    });
}

/** Whether this one has something to ask the player that waits for an answer now. */
function first_asks(array $r): bool
{
    return $r['t_id'] > 0 && in_array($r['t_state'], ['offered', 'open'], true);
}

/** Whether the player has had a word with this one: said hello and answered, or taken up what they asked, or told them no. */
function first_met(array $r): bool
{
    return $r['stage'] > 1 || ($r['t_id'] > 0 && in_array($r['t_state'], ['open', 'done', 'failed', 'refused'], true));
}

/** What there is to say about them, a key of 'hello' in engine/among/first.php: only what is true this minute. */
function first_topic(array $r): string
{
    $works = $r['firm_name'] !== null && $r['wage'] > 0;
    return match (true) {
        $r['part'] === 'work' => $works ? 'work' : 'idle',
        $r['part'] === 'neighbour' && $r['mate_jail'] > 0 => 'cell',
        $r['part'] === 'neighbour' && $r['mate_hospital'] > 0 => 'ward',
        $r['part'] === 'neighbour' => $r['rival'] !== null && (int)$r['rival_home'] === $r['home'] && among_address($r['home'], (int)$r['rival_lot'])['of'] === among_address($r['home'], $r['lot'])['of'] ? 'near' : 'door',         // nobody shouts across town
        $r['rival'] !== null => 'sore',
        default => $works ? 'work' : 'idle',
    };
}

/* ---- what is said ---- */

function first_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/among/first.php';
}

/** One of these lines, or the one for their temper where there is one for each, with this resident's own facts in it, as HTML. The same line for the same two people every time. */
function first_say(array $lines, array $r, int $player): string
{
    $at = among_address($r['home'], $r['lot']);
    $works = $r['firm_name'] !== null;
    return e(strtr($lines[$r['temper']] ?? array_values($lines)[crc32("{$player}/{$r['userid']}/first") % count($lines)], ['{name}' => $r['name'], '{no}' => (string)$at['no'], '{street}' => $at['street'], '{trade}' => resident_words()['trades'][$r['trade']][0] ?? 'A bit of everything', '{mate}' => resident_plain((string)$r['mate']),
        '{rival}' => resident_plain((string)$r['rival']), '{firm}' => resident_plain((string)$r['firm_name']), '{post}' => $works && $r['post'] !== null ? (MCC_FIRMS[$r['firm_kind']]['posts'][$r['post']][0] ?? 'A post') : 'Hand', '{wage}' => money_formatter($r['wage'])]));
}

/** The line under their name. The day after, it is what they have been doing, and what they have not forgotten. */
function first_line(array $r, int $player, bool $later): string
{
    $w = first_words();
    if (first_asks($r)) {
        return first_say($w['card'][$r['t_state'] === 'open' ? 'open' : 'asks'], $r, $player);
    }
    if ($r['jail'] > 0 || $r['hospital'] > 0) {
        return e(resident_doing($r)) . '.';
    }
    if (!$later) {
        return first_say($w['card'][first_topic($r)], $r, $player);
    }
    $did = $r['line'] !== null && $r['line_at'] >= strtotime('yesterday') ? ucfirst((string)$r['line']) : resident_doing($r);
    $said = $w['answers'][$r['facts']['said'] ?? ''][3] ?? '';
    return e(rtrim($did, '.')) . '.' . ($said !== '' ? ' ' . e($said) : '');
}

/** One of the three, as a row: their face, their name with its mark, a line about them, and the way to them if there is anything to do about it. */
function first_row(array $r, int $player, bool $later): string
{
    $do = match (true) {
        first_asks($r) => "<a class='btn ghost' href='known.php?t={$r['t_id']}'>" . ($r['t_state'] === 'open' ? 'Go back' : 'Hear it') . '</a>',
        first_in($r) => "<a class='btn ghost' href='welcome.php?who={$r['userid']}#three'>Say hello</a>",
        default => '',
    };
    return "<li>" . art_face_img($r['userid'], 44) . "<div><a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a><small>' . first_line($r, $player, $later) . "</small></div>{$do}</li>";
}

/** A card with these of them on it. */
function first_card(array $rows, int $player, string $title, bool $later = false, string $under = '', string $id = 'three'): string
{
    return '<style>' . MCC_FIRST_CSS . "</style><section class='kf'" . ($id !== '' ? " id='{$id}'" : '') . "><h4>{$title}</h4><ul>" . implode('', array_map(fn (array $r): string => first_row($r, $player, $later), $rows)) . "</ul>{$under}</section>";
}

/** "Edna Pike", "Edna Pike and Tom Lock", "Edna Pike, Tom Lock and May Cole": plain. */
function first_names(array $rows): string
{
    $n = array_column($rows, 'name');
    $last = array_pop($n);
    return $n ? implode(', ', $n) . ' and ' . $last : (string)$last;
}

/* ---- the pages ---- */

/**
 * A card for the home page of somebody new, or ''. Whoever is not new costs no query; otherwise one.
 * $here: the caller shows what comes back where it stands, above the line of faces_here(), which says what a resident is; it is shown once a page.
 * Before the first crime it is the three of them, after it one line, and once all three are met it goes. From the next day on it is what they have been up to: the first time whatever that is, and after that only when something has happened to one of them.
 */
function among_home(array $ir, bool $here = false): string
{
    static $shown = false;
    $rows = $shown ? [] : first_three($ir);
    if (!$rows) {
        return '';
    }
    $shown = $here;
    $id = (int)$ir['userid'];
    $new = array_values(array_filter($rows, fn (array $r): bool => !first_met($r)));
    $days = (int)round((strtotime('today') - strtotime(date('Y-m-d', $rows[0]['made']))) / 86400);
    $start = guide_begin($ir);
    $card = '';
    if ($days > 0) {
        $news = array_filter($rows, fn (array $r): bool => first_asks($r) || $r['jail'] > 0 || $r['hospital'] > 0 || ($r['line'] !== null && $r['line_at'] >= strtotime('yesterday')));
        $card = $days === 1 || $news ? first_card($days === 1 ? $rows : array_values($news), $id, $days === 1 ? 'Still round the corner' : 'Round the corner', true) : '';
    } elseif ($new) {
        $card = $start['begin'] && !$start['st']['steps']['crime']['done'] ? first_card($new, $id, 'They live round the corner')
            : '<style>' . MCC_FIRST_CSS . "</style><p class='kf-line'>" . e(first_names($new)) . (count($new) === 1 ? ' lives' : ' live') . " round the corner. <a href='welcome.php#three'>Say hello</a></p>";
    }
    if ($card !== '' && $start['begin'] && !$here) {
        echo "<div class='home-slot'>{$card}</div>";         // index.php puts whatever comes back in the fold at the foot of the page, where nobody new would see it: so it goes where we are, under the list
        return '';
    }
    return $card;
}

/** Above the four doors of welcome.php: whoever of the three has not been met yet, or ''. With ?who= one of them is talking, and there are the ways to answer. One query at most, that page has none to spare. */
function among_first_html(array $ir): string
{
    $new = array_values(array_filter(first_three($ir), fn (array $r): bool => !first_met($r)));
    if (!$new) {
        return '';
    }
    $who = in_int('who', 0, $_GET);
    $talk = '';
    foreach ($new as $i => $r) {
        if ($r['userid'] === $who && first_in($r)) {
            unset($new[$i]);
            $w = first_words();
            $topic = first_topic($r);
            $say = '';
            foreach ($w['ask'][$topic] as $a) {
                $say .= "<button class='ghost' name='a' value='{$a}'>" . e($w['answers'][$a][0]) . '</button>';
            }
            // a plain form, and not one that acts in place: the answer is another page's, with a style of its own
            $talk = first_talk($r, '<blockquote>' . first_say($w['hello'][$topic], $r, (int)$ir['userid']) . '</blockquote>', '', "<form action='known.php' method='post' class='kf-do'>" . request_csrf_html('known') . "<input type='hidden' name='part' value='first' /><input type='hidden' name='who' value='{$who}' />{$say}</form>");
        }
    }
    return ($talk !== '' ? "<div id='three'>{$talk}</div>" : '') . ($new ? first_card($new, (int)$ir['userid'], $talk !== '' ? 'And round the corner' : 'Round the corner', false, '', $talk !== '' ? '' : 'three') : '');
}

/** Whether there is somebody at home who has not been spoken to, and has nothing better to say than hello. */
function first_in(array $r): bool
{
    return !first_met($r) && !first_asks($r) && $r['jail'] === 0 && $r['hospital'] === 0;
}

/** An answer to one of them (known.php, part=first), and its token was good. Returns what they say to it, or ''. */
function among_first_post(array $me, array $post): string
{
    global $db;
    $id = (int)$me['userid'];
    $who = in_int('who', 0, $post);
    $a = in_str('a', 8, '', $post);
    $r = array_values(array_filter(first_three($me), fn (array $r): bool => $r['userid'] === $who))[0] ?? null;
    if ($r === null) {
        return play_outcome('info', 'Nobody there', 'They are not at home to you. Try <a href="block.php">your block</a>.');
    }
    if ($r['stage'] < 2 && first_asks($r)) {
        return play_outcome('info', e($r['name']) . ' has something to ask you', "<a href='known.php?t={$r['t_id']}'>Hear it</a>");
    }
    if ($r['jail'] > 0 || $r['hospital'] > 0) {
        return play_outcome('info', 'Not at home', e($r['name'] . ': ' . lcfirst(resident_doing($r))) . '. They will be back.');
    }
    if ((int)$me['location'] !== $r['home']) {
        return play_outcome('info', 'Too far to shout', e($r['name']) . ' lives in ' . e((string)(city_names()[$r['home']] ?? 'another city')) . ', and you are not there.');
    }
    $w = first_words();
    $all = $w['answers'];
    $may = array_merge(...array_map(fn (string $t): array => $w['ask'][$t], $r['part'] === 'neighbour' ? ['cell', 'near', 'door'] : ['work', 'idle', 'sore']));     // what is so may have changed while they thought it over
    if ($r['stage'] < 2 && !in_array($a, $may, true)) {
        return '';
    }
    $done = $r['stage'] < 2 && $db->transaction(function () use ($db, $id, $who, $a, $r, $all): bool {
        if ($db->exec('UPDATE `v4_among_first` SET `stage` = 2, `met` = ?, `facts` = ? WHERE `userid` = ? AND `resident` = ? AND `stage` < 2', [time(), json_encode(['said' => $a] + $r['facts']), $id, $who]) !== 1) {
            return false;                                        // answered already, in another tab
        }
        $was = resident_bond_of($who, $id)['note'];
        among_remember($who, $id, 'hello', 1, $all[$a][2], '', 0, 1);
        resident_bond($who, $id, 0, $was !== '' ? $was : 'met');         // among_remember() says that somebody stood by them, and a hello is not that
        return true;
    });
    if (!$done) {
        return first_talk($r, '<blockquote>' . e($all[$r['facts']['said'] ?? ''][2] ?? 'We have met.') . '</blockquote>', "<a class='btn ghost' href='viewuser.php?u={$who}'>Their page</a><a class='btn ghost' href='block.php'>Your block</a>");
    }
    $next = $a === 'job' ? "<a class='btn' href='job.php'>See the jobs</a>" : '';
    foreach (first_three($me) as $x) {
        if ($x['userid'] !== $who && !first_met($x) && (first_asks($x) || first_in($x))) {
            $next .= "<a class='btn ghost' href='" . (first_asks($x) ? "known.php?t={$x['t_id']}" : "welcome.php?who={$x['userid']}#three") . "'>Meet " . e($x['name']) . '</a>';
        }
    }
    return first_talk($r, "<p class='kf-you'>" . e($all[$a][0]) . '.</p><blockquote>' . e($all[$a][1]) . '</blockquote>', $next . "<a class='btn ghost' href='index.php'>Home</a>");
}

/** Somebody talking: their face, their name and what is said, with the ways to go on under it. */
function first_talk(array $r, string $html, string $do, string $form = ''): string
{
    return '<style>' . MCC_FIRST_CSS . "</style><section class='kf-say' role='status'>" . art_face_img($r['userid'], 64) . "<div><a href='viewuser.php?u={$r['userid']}'><b>" . e((string)$r['username']) . "</b></a>{$html}" . ($do !== '' ? "<div class='kf-do'>{$do}</div>" : '') . "{$form}</div></section>";
}

/** Their time has come round (among_on_turn). Whoever is not new is none of this part's business. */
function among_first_turn(int $player, int $now): void
{
    global $db;
    $rows = $db->all("SELECT `f`.`resident`, `f`.`part`, `f`.`facts`, `f`.`stage`, `r`.`state` FROM `v4_among_first` AS `f` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `f`.`resident` WHERE `f`.`userid` = ? AND `f`.`made` > ?", [$player, $now - MCC_FIRST_DAYS * 86400]);
    foreach ($rows as $r) {
        $facts = json_decode((string)$r['facts'], true) ?: [];
        if ((int)$r['state'] !== 1) {
            $db->exec('DELETE FROM `v4_among_first` WHERE `userid` = ? AND `resident` = ?', [$player, (int)$r['resident']]);         // sent away by the staff, say: among_keep() sees to all the rest
        } elseif ($r['part'] === 'trouble' && (int)$r['stage'] === 0 && !isset($facts['trouble']) && ($facts['asked'] ?? '') !== date('Y-m-d', $now)) {
            first_trouble($player, (int)$r['resident']);            // there was nothing to ask when they came. There may be now: once a day
        }
    }
}
among_on_turn('first', among_first_turn(...));

/* ---- the digest ---- */

/** For home_facts() (Home.php), where `w`.`id` is the player: when there was last something for among_since() to tell, so that a page asks only when there is. A trouble that waits is always now. */
function among_since_sql(): string
{
    return "GREATEST((SELECT COALESCE(MAX(`aw`.`at`), 0) FROM `v4_among_news` AS `aw` WHERE `aw`.`userid` = `w`.`id`), (SELECT COALESCE(MAX(`ad`.`made`), 0) FROM `v4_among_doors` AS `ad` WHERE `ad`.`userid` = `w`.`id` AND `ad`.`state` = 'open' AND `ad`.`ends` > UNIX_TIMESTAMP()),
        IF(EXISTS (SELECT 1 FROM `v4_among_trouble` AS `at` WHERE `at`.`userid` = `w`.`id` AND `at`.`state` IN ('offered', 'open') AND `at`.`ends` > UNIX_TIMESTAMP() AND `at`.`due` <= UNIX_TIMESTAMP()), UNIX_TIMESTAMP(), 0))";
}

/**
 * What a life among them has to tell somebody who was out since $since, for the page that says what they missed, or '': who is waiting for a word, who has come and gone on their block, and which door has opened.
 * Four lines at most, and it repeats only what is written down. One query.
 */
function among_since(int $player, int $since): string
{
    global $db;
    $now = time();
    $lines = $news = [];
    foreach ($db->all("(SELECT 'ask' AS `is`, `t`.`id` AS `n`, `t`.`state` AS `kind`, `u`.`username` AS `name`, '' AS `text`, `t`.`city` AS `city` FROM `v4_among_trouble` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`resident` WHERE `t`.`userid` = ? AND `t`.`state` IN ('offered', 'open') AND `t`.`ends` > ? AND `t`.`due` <= ? ORDER BY `t`.`state` = 'open' DESC, `t`.`id` LIMIT 1)
        UNION ALL (SELECT 'door', `d`.`id`, `d`.`kind`, `u`.`username`, '', `d`.`city` FROM `v4_among_doors` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`resident` WHERE `d`.`userid` = ? AND `d`.`state` = 'open' AND `d`.`made` > ? AND `d`.`ends` > ? ORDER BY `d`.`id` DESC LIMIT 1)
        UNION ALL (SELECT 'news', `w`.`id`, `w`.`kind`, '', `w`.`text`, 0 FROM `v4_among_news` AS `w` WHERE `w`.`userid` = ? AND `w`.`at` > ? ORDER BY `w`.`at` DESC, `w`.`id` DESC LIMIT 2)", [$player, $now, $now, $player, $since, $now, $player, $since]) as $r) {
        if ($r['is'] === 'news') {
            $news[] = e(rtrim(ucfirst((string)$r['text']), '.')) . '.';
        } elseif ($r['is'] === 'ask') {
            $lines[] = "<a href='known.php?t={$r['n']}'>" . e((string)$r['name']) . '</a> ' . ($r['kind'] === 'open' ? 'is waiting to hear from you.' : 'would like a word with you.');
        } else {
            $lines[] = e((string)$r['name']) . " has <a href='known.php?city={$r['city']}'>something for you</a>, on the strength of your name.";
        }
    }
    if ($news) {
        $lines[] = "<a href='block.php'>On your block</a>: " . implode(' ', $news);
    }
    return $lines ? '<h4>Asking after you</h4><ul class="news"><li><p>' . implode('</p></li><li><p>', $lines) . '</p></li></ul>' : '';
}
