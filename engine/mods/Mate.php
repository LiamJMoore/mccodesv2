<?php
declare(strict_types=1);

/**
 * LMCodes: a machine of a player's own (mate.php). It knows their figures and the guide, it answers what is typed to it, and it has a temper.
 *
 * It is honest rules over the game's own books and nothing else. NOTHING IS SENT ANYWHERE: no service, no key, no words of a player's leaving the game.
 * It says that it is a machine. It never does anything for a player, never spends anything, and never says of anybody else what their own page would not.
 *
 * This file is what every page loads, so it holds only what is kept and what is written. What it hears and says is in engine/mate/, loaded by mate.php:
 *   hear.php      a line, to what it means          lexicon.php    slang, turns of phrase, and which words matter
 *   asks.php      every question, and the ways it is asked       know.php, town.php, self.php    the answers, one function to a question
 *   say.php       the answer put together, and what was said before taken with it       t_*.php    each temper's own words
 *
 * To add a question: a line in asks.php and a function mate_a_{key}(). To add a temper: a t_ file and a line in MCC_MATE_TEMPERS.
 */

const MCC_MATE_TEMPERS = ['nan' => 'Motherly', 'lag' => 'Old lag', 'butler' => 'Appalled butler', 'nerves' => 'Bag of nerves', 'cocky' => 'Cocky', 'blunt' => 'Few words'];
const MCC_MATE_SHELLS = ['wireless' => 'Wireless', 'tin' => 'Biscuit tin', 'telly' => 'Television', 'kettle' => 'Kettle', 'meter' => 'Gas meter', 'toaster' => 'Toaster'];
const MCC_MATE_COLOURS = ['walnut' => ['Walnut', '#7A4B2E'], 'cream' => ['Cream', '#CFC09A'], 'green' => ['Green', '#4F7A5B'], 'blue' => ['Blue', '#4A6C8F'], 'red' => ['Red', '#9A443B'], 'slate' => ['Slate', '#5B6270']];
const MCC_MATE_SAYS = 300;                 // letters in one question
const MCC_MATE_KEEP = 40;                  // exchanges that are kept
const MCC_MATE_TOLD = 30;                  // things it will remember for somebody
const MCC_MATE_MINUTE = 20;                // questions a minute
const MATE_KEEP = MCC_MATE_KEEP;

/** The player's machine, or null. */
function mate_of(int $userid): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_mate` WHERE `userid` = ?', [$userid]);
}

/** A name for it as it may be kept, or why not. */
function mate_name(string $typed): array
{
    $n = trim((string)preg_replace('/\s+/', ' ', $typed));
    return preg_match('/^[A-Za-z0-9\xC0-\xFF][A-Za-z0-9\xC0-\xFF .\'-]{1,18}$/', $n) && preg_match('/[A-Za-z\xC0-\xFF]/', $n) ? [$n, ''] : ['', 'A name is 2 to 19 letters. Figures, spaces, dots, hyphens and apostrophes are allowed as well.'];
}

/** Take one home, or change the one there is. What is chosen is held against the lists here, whatever the form sent. '' when done, or why not. */
function mate_keep(int $userid, string $name, string $temper, string $shell, string $colour): string
{
    global $db;
    [$name, $why] = mate_name($name);
    if ($why !== '') {
        return $why;
    }
    if (!isset(MCC_MATE_TEMPERS[$temper], MCC_MATE_SHELLS[$shell], MCC_MATE_COLOURS[$colour])) {
        return 'Choose one of the tempers, cases and colours that are there.';
    }
    // the key is the player, so two presses make one machine and the second only says the same of it
    $db->run("INSERT INTO `v4_mate` (`userid`, `name`, `temper`, `shell`, `colour`, `made`, `used`) VALUES (?, ?, ?, ?, ?, ?, '') ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `temper` = VALUES(`temper`), `shell` = VALUES(`shell`), `colour` = VALUES(`colour`)",
        [$userid, $name, $temper, $shell, $colour, time()]);
    return '';
}

/** What they told it to keep, newest first. */
function mate_told(int $userid): array
{
    global $db;
    return $db->all('SELECT `id`, `kind`, `said`, `n`, `at` FROM `v4_mate_told` WHERE `userid` = ? ORDER BY `id` DESC LIMIT ' . MCC_MATE_TOLD, [$userid]);
}

/** [ask => how often], the most asked first. */
function mate_often(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `ask`, `n` FROM `v4_mate_often` WHERE `userid` = ? ORDER BY `n` DESC, `ask` LIMIT 6', [$userid]), 'n', 'ask'));
}

/** The last things said, newest first. */
function mate_said(int $userid, int $most = 12): array
{
    global $db;
    return $db->all('SELECT `id`, `at`, `q`, `a`, `go`, `ask`, `mood` FROM `v4_mate_says` WHERE `userid` = ? ORDER BY `id` DESC LIMIT ' . max(1, min(MCC_MATE_KEEP, $most)), [$userid]);
}

/**
 * Say something to it. Null when it was answered (mate_said() has it), or why not. The answer is worked out first and written once with the player's machine
 * held, so that lines arriving together are counted one after another and none is lost.
 */
function mate_ask(array $ir, array $mate, string $said, ?int $now = null): ?string
{
    global $db;
    require_once dirname(__DIR__) . '/mate/say.php';
    $now ??= time();
    $id = (int)$ir['userid'];
    $said = mate_fit(text_cut(trim((string)preg_replace('/\s+/', ' ', $said)), MCC_MATE_SAYS), 700);
    if ($said === '') {
        return 'You did not type anything.';
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_mate_says` WHERE `userid` = ? AND `at` > ?', [$id, $now - 60]) >= MCC_MATE_MINUTE) {
        return 'One at a time. Give it a minute to catch up.';
    }
    $a = mate_answer($said, ['ir' => $ir, 'id' => $id, 'now' => $now, 'mate' => $mate, 'told' => mate_told($id), 'often' => mate_often($id), 'ctx' => json_decode((string)$mate['ctx'], true) ?: []]);
    $go = json_encode(['go' => array_slice($a['go'], 0, 3), 'then' => $a['then']], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    $day = (int)date('Ymd', $now);
    $db->transaction(function () use ($db, $id, $said, $now, $a, $go, $day): void {
        $m = $db->row('SELECT `used`, `sore`, `days`, `last_day`, `asks`, `story` FROM `v4_mate` WHERE `userid` = ? FOR UPDATE', [$id]);
        if ($m === null) {
            return;
        }
        $used = $a['used'] + (json_decode((string)$m['used'], true) ?: []);
        $sore = max(0, min(3, (int)$m['sore'] + ($a['sore'] !== 0 ? $a['sore'] : (((int)$m['asks'] + 1) % 4 === 0 || (int)$m['last_day'] !== $day ? -1 : 0))));
        $db->exec('UPDATE `v4_mate` SET `asks` = `asks` + 1, `days` = `days` + ?, `last_day` = ?, `sore` = ?, `story` = ?, `ctx` = ?, `used` = ? WHERE `userid` = ?',
            [(int)$m['last_day'] === $day ? 0 : 1, $day, $sore, max((int)$m['story'], min(9, (int)($a['story'] ?? 0))), substr((string)json_encode($a['ctx']), 0, 400), json_encode($used), $id]);
        // somebody in real trouble is answered, and what they typed is not kept
        $says = $db->insert('INSERT INTO `v4_mate_says` (`userid`, `at`, `q`, `a`, `go`, `ask`, `mood`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$id, $now, $a['grave'] ? '' : $said, $a['html'], strlen((string)$go) <= 700 ? $go : '{}', $a['ask'], $a['mood']]);
        $keep = $db->value('SELECT `id` FROM `v4_mate_says` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1 OFFSET ' . MCC_MATE_KEEP, [$id]);
        if ($keep !== null && $keep !== false) {
            $db->exec('DELETE FROM `v4_mate_says` WHERE `userid` = ? AND `id` <= ?', [$id, (int)$keep]);
        }
        if ($a['ask'] !== '' && !in_array($a['ask'], ['low', 'insult', 'hello', 'bye', 'thanks', 'laugh', 'sorry', 'praise'], true) && $a['how'] === '') {
            $db->run('INSERT INTO `v4_mate_often` (`userid`, `ask`, `n`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `n` = `n` + 1', [$id, $a['ask']]);
        }
        foreach ($a['write'] as $w) {
            match ($w[0]) {
                'one' => mate_told_one($id, $w[1], $w[2], (int)$w[3], $now), 'add' => mate_told_add($id, $w[1], $w[2], $now),
                'drop' => $db->exec('DELETE FROM `v4_mate_told` WHERE `userid` = ? AND `kind` = ?', [$id, $w[1]]), 'id' => $db->exec('DELETE FROM `v4_mate_told` WHERE `userid` = ? AND `id` = ?', [$id, $w[1]]),
            };
        }
    });
    return null;
}

/** Text cut so that it goes in a column of so many bytes: letters from other alphabets are kept as numbers and take eight each. */
function mate_fit(string $text, int $bytes): string
{
    for ($n = $bytes; strlen($text) > $bytes; $n -= 20) {
        $text = text_cut($text, max(8, $n));
    }
    return $text;
}

/** Something there can only be one of: a name, a goal, a birthday. */
function mate_told_one(int $userid, string $kind, string $said, int $n, int $now): void
{
    global $db;
    $db->exec('DELETE FROM `v4_mate_told` WHERE `userid` = ? AND `kind` = ?', [$userid, $kind]);
    $db->insert('INSERT INTO `v4_mate_told` (`userid`, `kind`, `said`, `n`, `at`) VALUES (?, ?, ?, ?, ?)', [$userid, $kind, mate_fit($said, 500), $n, $now]);
}

/** Something there can be many of. The oldest makes room. */
function mate_told_add(int $userid, string $kind, string $said, int $now): void
{
    global $db;
    $db->exec('DELETE FROM `v4_mate_told` WHERE `userid` = ? AND `kind` = ? AND `said` = ?', [$userid, $kind, mate_fit($said, 500)]);
    $db->insert('INSERT INTO `v4_mate_told` (`userid`, `kind`, `said`, `n`, `at`) VALUES (?, ?, ?, 0, ?)', [$userid, $kind, mate_fit($said, 500), $now]);
    $old = $db->value('SELECT `id` FROM `v4_mate_told` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1 OFFSET ' . MCC_MATE_TOLD, [$userid]);
    if ($old !== null && $old !== false) {
        $db->exec('DELETE FROM `v4_mate_told` WHERE `userid` = ? AND `id` <= ?', [$userid, (int)$old]);
    }
}

/** Forget everything that was said and told. The machine stays, and has to get to know them again. */
function mate_forget(int $userid): void
{
    global $db;
    $db->transaction(function () use ($db, $userid): void {
        $db->row('SELECT `userid` FROM `v4_mate` WHERE `userid` = ? FOR UPDATE', [$userid]);
        foreach (['v4_mate_says', 'v4_mate_told', 'v4_mate_often'] as $t) {
            $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$userid]);
        }
        $db->exec("UPDATE `v4_mate` SET `asks` = 0, `days` = 0, `last_day` = 0, `sore` = 0, `story` = 0, `ctx` = '', `used` = '', `day` = 0, `line` = '', `line_go` = '', `line_key` = '', `seen` = '' WHERE `userid` = ?", [$userid]);
    });
}

/** Nothing of it is left: for an account that is deleted. */
function mate_gone(int $userid): void
{
    global $db;
    foreach (['v4_mate_says', 'v4_mate_told', 'v4_mate_often', 'v4_mate'] as $t) {
        $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$userid]);
    }
}

/** The one thing it noticed today: ['html', 'go' => [href, words] or null]. Worked out on the first visit of a day, and the same until midnight. */
function mate_today(array $ir, array $mate, ?int $now = null): array
{
    global $db;
    require_once dirname(__DIR__) . '/mate/today.php';
    $now ??= time();
    $day = (int)date('Ymd', $now);
    if ((int)$mate['day'] !== $day) {
        $n = mate_notice($ir, $mate, $now);
        $seen = implode(',', array_slice([$n['key'], ...array_filter(explode(',', (string)$mate['seen']))], 0, 8));
        $go = $n['go'] === null ? '' : (string)json_encode($n['go'], JSON_UNESCAPED_SLASHES);
        if ($db->exec('UPDATE `v4_mate` SET `day` = ?, `line` = ?, `line_go` = ?, `line_key` = ?, `seen` = ? WHERE `userid` = ? AND `day` <> ?', [$day, $n['html'], strlen($go) <= 160 ? $go : '', $n['key'], $seen, (int)$ir['userid'], $day]) === 1) {
            return ['html' => $n['html'], 'go' => $n['go']];
        }
        $mate = mate_of((int)$ir['userid']) ?? $mate;                    // another window got there first: what it said is what was said today
    }
    $go = json_decode((string)$mate['line_go'], true);
    return ['html' => (string)$mate['line'], 'go' => is_array($go) && count($go) === 2 ? array_map('strval', $go) : null];
}

/** On home, for whoever has one and has spoken to it lately: it has noticed something, once a day and below everything that matters. */
$GLOBALS['mcc_ready']['mate'] = [
    'cols' => ['mate_name' => '`mt`.`name`', 'mate_day' => '`mt`.`day`', 'mate_last' => '`mt`.`last_day`'],
    'join' => 'LEFT JOIN `v4_mate` AS `mt` ON `mt`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        if ($r['mate_name'] === null || (int)$r['mate_day'] === (int)date('Ymd', $now) || (int)$r['mate_last'] < (int)date('Ymd', $now - 14 * 86400)) {
            return [];
        }
        return [['href' => 'mate.php', 'icon' => 'chat', 'title' => e((string)$r['mate_name']) . ' has noticed something', 'text' => 'It only takes a sentence.', 'at' => 0, 'weight' => 6, 'from' => 'jail ward']];
    },
];
