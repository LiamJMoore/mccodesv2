<?php
declare(strict_types=1);

/**
 * LMCodes: the Drafting Room for a friend who has no account (dare.php). A player makes a link to one job on the board. Whoever opens it is
 * standing in the doorway already, plays as often as they like through the same referee, and sees their turns beside those of whoever sent it.
 *
 * WHAT THE PAGE SHOWS. The building, as anybody sees it from the street, and what draft_view() lets a night tell. How many turns the sender took:
 * making the link says so. Their name only if they tick it, and their invitation goes with a sign-up only if they tick that. What a player called
 * a job and wrote under it, and who drew it, are never on it; the city's own jobs have their names. The best run is never sent.
 *
 * WHAT IT COSTS. The first look writes nothing down. The first step makes one row, found again by a random number in a cookie, of which only a
 * fingerprint is kept; it is gone MCC_DARE_DAYS after it was last used. An address may ask for so much a minute and so many visitors a day.
 *
 * WHAT IT COUNTS FOR. Nothing: no record, rating, star, cross on the plan or money for anybody. When a visitor signs up their nights go with them
 * (dares_follow()), and the first time they look into the Drafting Room their best one is played again and settled as if they had just done it
 * (dares_claim()), under every rule there is for a player: strangers, first times a day, the lot. It waits until then because only by then is it
 * known which device they use (engine/mods/Accounts.php).
 */
const MCC_DARE_UP = 20;                   // links a player can have out at once
const MCC_DARE_DAYS = 14;                 // that a visitor's nights are kept
const MCC_DARE_LOOKS = 60;                // pages and pictures one address may ask for in a minute...
const MCC_DARE_MOVES = 300;               // ...times it may send moves...
const MCC_DARE_FACES = 60;                // ...and new visitors it may bring in a day
const MCC_DARE_TELLS = 3;                 // times a day the sender hears about one link
const MCC_DARE_COOKIE = 'MCCDARE';
const MCC_DARE_ART = 1;                   // raise it when the picture for previews changes

/* ---- whoever sends it ---- */

/** The link a player has out for a job, or null. */
function dares_mine(int $userid, int $design): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_draft_dares` WHERE `userid` = ? AND `design` = ?', [$userid, $design]);
}

/** Make the link, or change what was agreed to on the one there is. Null, or why not. */
function dares_make(int $userid, int $design, bool $named, bool $invite, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $design, $named, $invite, $now): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->value("SELECT 1 FROM `v4_drafts` WHERE `id` = ? AND `state` = 'out'", [$design]) === null) {
            return 'That job is not on the board any more.';
        }
        $had = $db->value('SELECT `id` FROM `v4_draft_dares` WHERE `userid` = ? AND `design` = ? FOR UPDATE', [$userid, $design]);
        if ($had !== null) {
            $db->exec('UPDATE `v4_draft_dares` SET `named` = ?, `invite` = ? WHERE `id` = ?', [(int)$named, (int)$invite, $had]);
            return null;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_draft_dares` WHERE `userid` = ?', [$userid]) >= MCC_DARE_UP) {
            return 'You have ' . MCC_DARE_UP . ' links out. Take one back first.';
        }
        $db->insert('v4_draft_dares', ['code' => bin2hex(random_bytes(10)), 'userid' => $userid, 'design' => $design, 'named' => (int)$named, 'invite' => (int)$invite, 'made' => $now]);
        return null;
    });
}

/** Take it back: the link is dead from now on, and another one will be a different one. */
function dares_drop(int $userid, int $design): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_draft_dares` WHERE `userid` = ? AND `design` = ?', [$userid, $design]) === 1;
}

function dares_url(string $code): string
{
    return str_replace('replay.php?k=', 'dare.php?k=', replay_url($code));
}

/** The corner of a job's page where a link is made and looked after. */
function dares_html(array $d, int $userid): string
{
    $id = (int)$d['id'];
    $l = dares_mine($userid, $id);
    $tick = fn (string $name, bool $on, string $say, string $more): string => "<label class='v-tick'><input type='checkbox' name='{$name}' value='1'" . ($on ? ' checked' : '') . "><span>{$say}<small>{$more}</small></span></label>";
    $ask = $tick('named', (int)($l['named'] ?? 0) === 1, 'Put my name on it', 'Otherwise it says that somebody who knows them sent it.')
        . $tick('invite', (int)($l['invite'] ?? 0) === 1, 'If they sign up, they are a friend I brought', "They are shown your <a href='invite.php'>invitation</a>, as you have set it.");
    $out = "<section class='v-dare' id='v-dare'><h4>Dare a friend</h4>";
    if ($l === null) {
        return $out . '<p>They need no account. The link puts them in the doorway of this building, and they see how many turns you took. You hear if they get out.</p>'
            . drafts_form('dare', $ask . '<button>Make the link</button>', ['job' => $id]) . '</section>';
    }
    $url = e(dares_url($l['code']));
    $how = (int)$l['tries'] === 0 ? 'Nobody has gone in yet.' : drafts_n((int)$l['tries'], 'has', 'have') . ' gone in. ' . ((int)$l['beaten'] === 0 ? 'None got out.' : drafts_n((int)$l['beaten'], 'got out', 'got out') . ", the best in {$l['best']} turns.");
    return $out . "<p>{$how}</p><label for='v-link'>The link</label><input id='v-link' type='text' readonly value='{$url}'>"
        . "<div class='v-go'><button type='button' data-give='share' data-text='I bet you cannot get out of this building.' hidden>Send it</button><button type='button' class='ghost' data-give='copy' hidden>Copy it</button><a class='btn ghost' href='{$url}' target='_blank' rel='noopener'>See what they see</a></div>"
        . "<details class='v-report' id='v-dare-set'><summary>What it says, and taking it back</summary>" . drafts_form('dare', $ask . "<button class='ghost'>Save</button>", ['job' => $id])
        . drafts_form('undare', "<button class='ghost' data-sure='Take the link back? It stops working at once, wherever it has been sent.'>Take it back</button>", ['job' => $id]) . '</details></section>';
}

/* ---- whoever opens it ---- */

/** A link by its code: the job, with 'dare', what its sender agreed to and 'theirs', their fewest turns. Null when it leads nowhere any more. */
function dares_find(string $code): ?array
{
    global $db;
    if (!preg_match('/^[0-9a-f]{20}$/', $code)) {
        return null;
    }
    $d = $db->row("SELECT `d`.*, NULL AS `username`, `l`.`id` AS `dare`, `l`.`code`, `l`.`userid` AS `sender`, `l`.`named`, `l`.`invite`, `u`.`username` AS `sender_name`, `m`.`moves` AS `theirs`
        FROM `v4_draft_dares` AS `l` INNER JOIN `v4_drafts` AS `d` ON `d`.`id` = `l`.`design` AND `d`.`state` = 'out' INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`user_level` > 0 AND `u`.`fedjail` = 0
        LEFT JOIN `v4_draft_marks` AS `m` ON `m`.`design` = `l`.`design` AND `m`.`userid` = `l`.`userid` WHERE `l`.`code` = ?", [$code]);
    if ($d !== null) {
        $d['theirs'] = (int)$d['sender'] === (int)$d['userid'] ? strlen($d['proof']) : (int)$d['theirs'];
    }
    return $d;
}

/** What the page calls the job: the city's own name for its own, and for a player's no word that a player typed. */
function dares_title(array $d): string
{
    return $d['city'] !== null ? text_show($d['name']) : 'A building with no way out';
}

/** Whether this address may ask again. $what: 'look' or 'move'. Kept as a fingerprint for five minutes, like the films' (engine/mods/Replay.php). */
function dares_ok(string $what, string $address): bool
{
    global $db, $_CONFIG;
    $minute = intdiv(time(), 60);
    $who = substr(hash_hmac('sha256', "dare|{$what}|{$address}", (string)($_CONFIG['code'] ?? 'guest')), 0, 32);
    $db->run('INSERT INTO `v4_api_guests` (`who`, `minute`, `calls`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `calls` = IF(`minute` = VALUES(`minute`), `calls` + 1, 1), `minute` = VALUES(`minute`)', [$who, $minute]);
    if (random_int(1, 200) === 1) {
        $db->exec('DELETE FROM `v4_api_guests` WHERE `minute` < ?', [$minute - 5]);
    }
    return (int)$db->value('SELECT `calls` FROM `v4_api_guests` WHERE `who` = ?', [$who], 0) <= ($what === 'move' ? MCC_DARE_MOVES : MCC_DARE_LOOKS);
}

/** Who a visitor is, from their cookie: a fingerprint, or '' when they have none. */
function dares_who(): string
{
    $c = $_COOKIE[MCC_DARE_COOKIE] ?? '';
    return is_string($c) && preg_match('/^[0-9a-f]{32}$/', $c) ? substr(hash('sha256', "dare|{$c}"), 0, 32) : '';
}

/** Give a visitor their cookie, or with '' take it away. */
function dares_cookie(string $value): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(MCC_DARE_COOKIE, $value, ['expires' => $value === '' ? 1 : time() + MCC_DARE_DAYS * 86400, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE[MCC_DARE_COOKIE] = $value;
}

/** The night a visitor is in. Before their first step there is no row, and it is the start of one. */
function dares_night(array $d, string $who): array
{
    global $db;
    $r = $who === '' ? null : $db->row('SELECT * FROM `v4_draft_guests` WHERE `who` = ? AND `dare` = ?', [$who, $d['dare']]);
    return $r !== null && (int)$r['rev'] === (int)$d['rev'] ? $r : ['no' => 0, 'moves' => '', 'state' => 'on', 'known' => 0, 'traps' => '', 'secs' => 0, 'best_run' => '', 'best_secs' => 0];
}

/** Moves from a visitor, as drafts_send() takes them from a player. Null when there is no such night; a sentence when they cannot come in. */
function dares_send(array $d, string $who, string $address, int $no, int $after, string $moves, bool $walk = false, bool $sure = false, ?int $now = null): array|string|null
{
    global $db, $_CONFIG;
    $now ??= time();
    $src = substr(hash_hmac('sha256', 'dare|' . drafts_day($now) . "|{$address}", (string)($_CONFIG['code'] ?? 'guest')), 0, 32);
    return $db->transaction(function () use ($db, $d, $who, $src, $no, $after, $moves, $walk, $sure, $now): array|string|null {
        $find = fn (): ?array => $db->row('SELECT * FROM `v4_draft_guests` WHERE `who` = ? AND `dare` = ? FOR UPDATE', [$who, $d['dare']]);
        $run = $db->row('SELECT `id` FROM `v4_draft_guests` WHERE `who` = ? AND `dare` = ?', [$who, $d['dare']]) === null ? null : $find();
        if ($run === null) {
            if ($no !== 0 || $after !== 0) {
                return null;
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `v4_draft_guests` WHERE `src` = ?', [$src]) >= MCC_DARE_FACES) {
                return 'A great many people have come from where you are today. Try again tomorrow.';
            }
            if ($db->exec('INSERT IGNORE INTO `v4_draft_guests` (`who`, `dare`, `design`, `rev`, `src`, `made`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$who, $d['dare'], $d['id'], $d['rev'], $src, $now, $now]) === 1) {
                $db->exec('UPDATE `v4_draft_dares` SET `tries` = `tries` + 1 WHERE `id` = ?', [$d['dare']]);
            }
            $run = $find();
        }
        if ($run === null || ((int)$run['no'] !== $no && !($no === 0 && (int)$run['no'] === 1)) || (int)$run['rev'] !== (int)$d['rev']) {
            return null;
        }
        $plan = drafts_plan($d);
        $s = draft_replay($plan, $run['moves']) ?? draft_begin($plan);
        if ($run['state'] !== 'on' || strlen($run['moves']) !== $after) {
            return drafts_see($run, $plan, $s) + ['steps' => []];
        }
        $did = drafts_walk($plan, $s, $run, $moves, $walk, $sure);
        if (!$did['steps']) {
            return $did + drafts_see($run, $plan, $s);
        }
        $run['began'] = $after === 0 ? $now : (int)$run['began'];
        $run['state'] = $s['st'];
        $run['secs'] = max(1, $now - (int)$run['began']);
        $run['known'] = max((int)$run['known'], draft_learned($s));
        $run['traps'] = implode(',', array_keys($s['found'] + drafts_traps($plan['map'], $run['traps'])));
        if ($s['st'] === 'out') {
            $first = $run['best_run'] === '';
            $n = strlen($run['moves']);
            if ($first || $n < strlen($run['best_run'])) {
                [$run['best_run'], $run['best_secs']] = [$run['moves'], $run['secs']];
                dares_beaten($d, $n, $first, $now);
            }
        }
        $db->exec('UPDATE `v4_draft_guests` SET `moves` = ?, `state` = ?, `known` = ?, `traps` = ?, `began` = ?, `secs` = ?, `best_run` = ?, `best_secs` = ?, `at` = ? WHERE `id` = ?',
            [$run['moves'], $run['state'], $run['known'], $run['traps'], $run['began'], $run['secs'], $run['best_run'], $run['best_secs'], $now, $run['id']]);
        return $did + drafts_see($run, $plan, $s);
    });
}

/** A visitor is out in $n turns, for the first time or in fewer than before. The sender hears of the first few new ones in a day. */
function dares_beaten(array $d, int $n, bool $first, int $now): void
{
    global $db;
    $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$d['sender']]);           // their row before the link's, as dares_make() has it
    $l = $db->row('SELECT * FROM `v4_draft_dares` WHERE `id` = ? FOR UPDATE', [$d['dare']]);
    if ($l === null) {
        return;
    }
    $today = drafts_day($now);
    $told = (int)$l['told_day'] === $today ? (int)$l['told_n'] : 0;
    $tell = $first && $told < MCC_DARE_TELLS;
    $db->exec('UPDATE `v4_draft_dares` SET `beaten` = `beaten` + ?, `best` = ?, `told_day` = ?, `told_n` = ? WHERE `id` = ?', [$first ? 1 : 0, (int)$l['best'] === 0 ? $n : min((int)$l['best'], $n), $today, $told + ($tell ? 1 : 0), $l['id']]);
    if ($tell) {
        event_add((int)$d['sender'], "Somebody you dared got out of <a href='vaults.php?job={$d['id']}'>" . drafts_name($d) . "</a> in {$n} turns. " . ($d['theirs'] > 0 ? "You took {$d['theirs']}." : 'You have not done it yet.'));
    }
}

/** Another night in the same building. What was seen is still known. A press that comes twice starts one. */
function dares_again(array $d, string $who, int $no): bool
{
    global $db;
    $no = max(1, $no);                    // a page from before the first step says 0
    return $who !== '' && $db->exec("UPDATE `v4_draft_guests` SET `no` = `no` + 1, `moves` = '', `state` = 'on', `began` = 0, `secs` = 0, `at` = ? WHERE `who` = ? AND `dare` = ? AND `no` = ?", [time(), $who, $d['dare'], $no]) === 1;
}

/** Nights nobody came back for. */
function dares_sweep(int $now): int
{
    global $db;
    return $db->exec('DELETE FROM `v4_draft_guests` WHERE `at` < ? LIMIT 500', [$now - MCC_DARE_DAYS * 86400]);
}

/* ---- and if they sign up ---- */

/** Somebody has just opened an account (register.php): the nights they had as a visitor are theirs. */
function dares_follow(int $userid): void
{
    global $db;
    $who = dares_who();
    if ($who === '') {
        return;
    }
    $n = $db->transaction(function () use ($db, $who, $userid): int {
        $rows = $db->all('SELECT `design`, `best_run` FROM `v4_draft_guests` WHERE `who` = ? AND `userid` = 0 AND `at` >= ? ORDER BY `best_run` = \'\', `at` DESC FOR UPDATE', [$who, time() - MCC_DARE_DAYS * 86400]);
        if ($rows) {
            $db->exec('UPDATE `v4_draft_guests` SET `userid` = ? WHERE `who` = ? AND `userid` = 0', [$userid, $who]);
            event_add($userid, $rows[0]['best_run'] !== '' ? 'You got out of a building before you had a name here, in ' . strlen($rows[0]['best_run']) . " turns. Look into <a href='vaults.php?job={$rows[0]['design']}'>the Drafting Room</a> and it goes under yours."
                : "The building you were dared to get out of is still standing, and you remember what you saw of it. <a href='vaults.php?job={$rows[0]['design']}'>Go back in</a>.");
        }
        return count($rows);
    });
    if ($n > 0) {
        dares_cookie('');
    }
}

/**
 * Settle what somebody did as a visitor, now that they look into the room as a player. Once: the rows are gone afterwards. A night that got out is
 * played again here and goes through drafts_settle() like any other; from one that did not, what was seen is kept. Returns [[job, turns or 0, news]].
 */
function dares_claim(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if ($db->value('SELECT 1 FROM `v4_draft_guests` WHERE `userid` = ? LIMIT 1', [$userid]) === null) {
        return [];
    }
    return $db->transaction(function () use ($db, $userid, $now): array {
        $out = [];
        $rows = $db->all('SELECT * FROM `v4_draft_guests` WHERE `userid` = ? ORDER BY `id` FOR UPDATE', [$userid]);
        $db->exec('DELETE FROM `v4_draft_guests` WHERE `userid` = ?', [$userid]);
        foreach ($rows as $r) {
            $d = $db->row('SELECT * FROM `v4_drafts` WHERE `id` = ?', [$r['design']]);
            if ($d === null || $d['state'] !== 'out' || (int)$d['rev'] !== (int)$r['rev'] || (int)$d['userid'] === $userid) {
                continue;
            }
            $id = (int)$d['id'];
            $plan = drafts_plan($d);
            $db->exec('INSERT IGNORE INTO `v4_draft_marks` (`design`, `userid`, `at`) VALUES (?, ?, ?)', [$id, $userid, $now]);
            $m = $db->row('SELECT `traps` FROM `v4_draft_marks` WHERE `design` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
            $r['traps'] = implode(',', array_keys(drafts_traps($plan['map'], $r['traps']) + drafts_traps($plan['map'], $m['traps'])));
            $db->exec('UPDATE `v4_draft_marks` SET `tries` = `tries` + 1, `known` = GREATEST(`known`, ?), `traps` = ?, `at` = ? WHERE `design` = ? AND `userid` = ?', [(int)$r['known'], $r['traps'], $now, $id, $userid]);
            $db->exec('UPDATE `v4_drafts` SET `tries` = `tries` + 1 WHERE `id` = ?', [$id]);
            $won = draft_beats($plan, $r['best_run']);
            $news = $won ? drafts_settle($userid, $d, $plan, (array)draft_replay($plan, $r['best_run']), ['moves' => $r['best_run'], 'secs' => max(1, (int)$r['best_secs']), 'known' => (int)$r['known'], 'traps' => $r['traps']], $now) : [];
            $out[] = [$d, $won ? strlen($r['best_run']) : 0, $news];
        }
        return $out;
    });
}

/** What dares_claim() came to, for the top of the room. */
function dares_claimed_html(array $claimed): string
{
    $out = '';
    foreach ($claimed as [$d, $turns, $news]) {
        $name = "<a href='vaults.php?job={$d['id']}'>" . drafts_name($d) . '</a>';
        $out .= $turns > 0 ? play_outcome('win', 'It is under your name now', "You got out of {$name} in {$turns} turns, before anybody here knew who you were." . (isset($news['first']) ? ' Nobody had done it before you.' : ''), ['money' => (int)($news['pay'] ?? 0)])
            : play_outcome('info', 'You have been here before', "What you saw inside {$name} is on your copy of the plan.");
    }
    return $out;
}

/* ---- the picture for link previews ---- */

/** The building, from the street, as a JPEG; or ''. The same for every link to a job, so it says nothing about who sent it. Painted once. */
function dares_poster(array $d): string
{
    global $db;
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg') || !function_exists('simplexml_load_string')) {
        return '';
    }
    $look = md5(MCC_DARE_ART . '|' . MCC_POSTER_ART . '|' . $d['hash'] . '|' . $d['rev']);
    $kept = $db->row('SELECT `look`, `img` FROM `v4_draft_posters` WHERE `design` = ?', [(int)$d['id']]);
    if ($kept !== null && $kept['look'] === $look) {
        return (string)$kept['img'];
    }
    $plan = drafts_plan($d);
    $s = draft_begin($plan);
    $at = fn (int $c): string => ($c % MCC_DRAFT_W * 20 + 10) . ' ' . (intdiv($c, MCC_DRAFT_W) * 20 + 10);
    $who = $sees = '';
    foreach ($s['watch'] as $k => [$sort]) {
        [$c, $dir] = draft_at($s, $k);
        $sees .= draft_cells($s['sees'][$k]);
        $who .= "<g transform='translate({$at($c)}) rotate(" . $dir * 90 . ")'>" . replay_drawn("<use href='#vp-" . ($sort === 'g' ? 'guard' : 'cam') . "'/>") . '</g>';
    }
    $door = (int)strpos($plan['map'], 'E');
    $who .= "<g transform='translate({$at($door)}) rotate(" . $s['dir'] * 90 . ")'>" . replay_drawn("<use href='#vp-me'/>") . '</g>';
    $line = fn (string $t, int $y, int $size, string $ink, string $font = ''): string => "<text x='640' y='{$y}' font-size='{$size}' fill='{$ink}'{$font}>{$t}</text>";
    $svg = @simplexml_load_string("<svg><path d='M0 0H1200V630H0z' fill='#121216'/><path d='M60 14H600V616H60z' fill='#0F2233'/><g transform='translate(76 21) scale(2.12)'>" . replay_drawn(draft_building(draft_floor($plan))) . "<path d='{$sees}' fill='#EF6A62' opacity='.26'/>{$who}</g>"
        . $line('Get in.', 190, 118, '#F1EDE2') . $line('Empty the vault.', 286, 78, '#F1EDE2') . $line('Get out again.', 372, 78, '#E3B53A')
        . $line('No account. No download. No luck in it.', 440, 27, '#C9C3B4', " font-family='Barlow'") . '</svg>');
    if ($svg === false) {
        return '';
    }
    $p = new Poster(2 * MCC_REPLAY_W, 2 * MCC_REPLAY_H);
    $p->svg($svg, [2, 0, 0, 2, 0, 0], ['fill' => '#000000', 'stroke' => 'none', 'stroke-width' => '1', 'stroke-dasharray' => '', 'stroke-linecap' => 'butt', 'font-size' => '16', 'text-anchor' => 'start', 'font-family' => '', 'opacity' => 1.0]);
    $small = imagescale($p->im, MCC_REPLAY_W, MCC_REPLAY_H, IMG_BICUBIC_FIXED);
    ob_start();
    $ok = $small !== false && imagejpeg($small, null, 86);
    $img = (string)ob_get_clean();
    if (!$ok) {
        return '';
    }
    $db->run('INSERT INTO `v4_draft_posters` (`design`, `look`, `img`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `look` = VALUES(`look`), `img` = VALUES(`img`)', [(int)$d['id'], $look, $img]);
    return $img;
}
