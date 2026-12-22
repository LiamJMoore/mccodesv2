<?php
declare(strict_types=1);

/**
 * LMCodes: the post from whoever retired last. A letter comes every two or three days, chosen by how the heir is doing; some
 * can be answered in one of two ways, and the answer arrives days later with something in the envelope.
 *
 * The post is brought by the daily reward and by opening the family page, so no other page pays for it. Each letter comes
 * once to a generation. The gifts are small: a year of answering everything comes to about 100 crystals and half a day's crime.
 */

function family_letters_book(): array
{
    static $book = null;
    return $book ??= require dirname(__DIR__) . '/family/letters.php';
}

/** How things stand with the heir, for choosing a letter. Two queries, and only when one is due. */
function family_news(int $userid, array $f): array
{
    global $db;
    $u = $db->row("SELECT `u`.`level`, `u`.`jail`, `u`.`hospital`, `u`.`money`, `u`.`gang`, EXISTS (SELECT 1 FROM `v3_spouses` WHERE `userid` = `u`.`userid`) AS `married`, EXISTS (SELECT 1 FROM `v4_motor_cars` WHERE `userid` = `u`.`userid`) AS `car`,
                   EXISTS (SELECT 1 FROM `v4_islands` WHERE `userid` = `u`.`userid`) AS `island`, EXISTS (SELECT 1 FROM `v4_work_givers` AS `g` INNER JOIN `v4_works` AS `w` ON `w`.`id` = `g`.`work` WHERE `g`.`userid` = `u`.`userid` AND `w`.`opened` > 0) AS `works`
                   FROM `users` AS `u` WHERE `u`.`userid` = ?", [$userid]);
    $level = (int)$u['level'];
    return ['level' => $level, 'first' => true, 'jail' => (int)$u['jail'] > 0, 'hospital' => (int)$u['hospital'] > 0, 'heat' => heat_facts($userid)['level'] >= 3, 'married' => (int)$u['married'] === 1, 'car' => (int)$u['car'] === 1,
        'island' => (int)$u['island'] === 1, 'gang' => (int)$u['gang'] > 0, 'works' => (int)$u['works'] === 1, 'wish' => $f['wish_done'] > 0, 'rich' => (int)$u['money'] > 3 * days_work($level) && $level >= 5, 'poor' => (int)$u['money'] < days_work($level) / 100 && $level >= 3];
}

/** The next letter for this news, out of those not sent yet. Ones this family has not seen in an earlier generation go first. */
function family_letter_pick(array $news, string $place, array $sent, array $seen): ?string
{
    $any = [];
    foreach (family_letters_book() as $key => $l) {
        if (in_array($key, $sent, true) || ($l['from'] !== '' && $l['from'] !== $place)) {
            continue;
        }
        [$when, $n] = explode(':', $l['when'] . ':0');
        if ($when === '') {
            $any[in_array($key, $seen, true) ? 1 : 0][] = $key;
        } elseif ($when === 'level' ? $news['level'] >= (int)$n : ($news[$when] ?? false)) {
            return $key;
        }
    }
    $any = $any[0] ?? $any[1] ?? [];
    return $any ? $any[random_int(0, count($any) - 1)] : null;
}

/** Bring whatever post is due: the next letter, and answers to replies. Costs one kept query for a family with nothing to come. */
function family_tend(int $userid, ?int $now = null): void
{
    global $db;
    $now ??= time();
    $f = family_of($userid);
    if ($f === null || $f['generation'] < 2) {
        return;
    }
    foreach ($db->all('SELECT `id`, `letter`, `reply` FROM `v4_family_letters` WHERE `userid` = ? AND `generation` = ? AND `due` BETWEEN 1 AND ? AND `settled` = 0', [$userid, $f['generation'], $now]) as $l) {
        family_answer($userid, $l, $now);
    }
    if ($f['letter_next'] > $now || $db->exec('UPDATE `v4_families` SET `letter_next` = ? WHERE `userid` = ? AND `letter_next` = ?', [$now + random_int(...MCC_FAMILY_LETTER_HOURS) * 3600, $userid, $f['letter_next']]) !== 1) {
        return;                                              // not yet, or another request has just taken it
    }
    family_forget($userid);
    $elder = $db->row('SELECT `name`, `place` FROM `v4_family_elders` WHERE `userid` = ? AND `generation` = ? AND `undone` = 0', [$userid, $f['generation'] - 1]);
    $all = $db->all('SELECT `letter`, `generation` FROM `v4_family_letters` WHERE `userid` = ?', [$userid]);
    $sent = array_column(array_filter($all, fn ($l) => (int)$l['generation'] === $f['generation']), 'letter');
    $key = $elder === null ? null : family_letter_pick(family_news($userid, $f), (string)$elder['place'], $sent, array_column($all, 'letter'));
    if ($key !== null && $db->exec('INSERT IGNORE INTO `v4_family_letters` (`userid`, `generation`, `letter`, `at`) VALUES (?, ?, ?, ?)', [$userid, $f['generation'], $key, $now]) === 1) {
        event_add($userid, "There is a letter from <a href='family.php#post'>" . e((string)$elder['name']) . '</a>.');
    }
}

/** An answer has come: what is in the envelope is handed over by whoever settles it, once. */
function family_answer(int $userid, array $letter, int $now): void
{
    global $db;
    $r = family_letters_book()[$letter['letter']][$letter['reply']] ?? null;
    if ($r === null) {
        return;
    }
    $db->attempt(function () use ($db, $userid, $letter, $r, $now): bool {
        $u = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->exec('UPDATE `v4_family_letters` SET `settled` = ?, `seen` = 0 WHERE `id` = ? AND `settled` = 0', [$now, (int)$letter['id']]) !== 1) {
            return false;
        }
        foreach ($r['gives'] as $what => $n) {
            match ($what) {
                'crystals' => wallet_give($userid, 'crystals', $n),
                'money' => trade_money($userid, days_share($n, (int)$u['level']), 'in an envelope from home'),
                'cool' => heat_cool($userid, $n),
                default => $db->exec("UPDATE `users` SET `{$what}` = LEAST(`max{$what}`, `{$what}` + CEIL(`max{$what}` * ? / 100)) WHERE `userid` = ? AND `{$what}` < `max{$what}`", [$n, $userid]),
            };
        }
        event_add($userid, "An answer has come <a href='family.php#post'>from home</a>.");
        return true;
    });
}

/** Write back. $way is 'a' or 'b'. Null when posted, or why not. */
function family_reply(int $userid, int $id, string $way, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $f = family_of($userid);
    $l = $db->row("SELECT `letter` FROM `v4_family_letters` WHERE `id` = ? AND `userid` = ? AND `generation` = ? AND `reply` = ''", [$id, $userid, $f['generation'] ?? 0]);
    $r = $l === null || !in_array($way, ['a', 'b'], true) ? null : (family_letters_book()[$l['letter']][$way] ?? null);
    if ($r === null) {
        return 'You have answered that one, or it does not want an answer.';
    }
    $why = 'You have answered that one.';
    $ok = $db->attempt(function () use ($db, $userid, $id, $way, $r, $now, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->exec("UPDATE `v4_family_letters` SET `reply` = ?, `due` = ? WHERE `id` = ? AND `reply` = ''", [$way, $now + $r['days'] * 86400 - random_int(0, 5) * 3600, $id]) !== 1) {
            return false;
        }
        $cost = isset($r['costs']) ? days_share($r['costs'], $level) : 0;
        $why = 'That takes ' . money_formatter($cost) . ' in the envelope, and you do not have it on you.';
        return $cost === 0 || trade_money($userid, -$cost, 'in an envelope to the old one');
    });
    return $ok ? null : $why;
}

/** This generation's post, newest first: [['id', 'at', 'text', 'reply' => '', 'said', 'answer' => text or '', 'gives', 'ask' => ['a' => label, ...]], ...]. */
function family_post(int $userid, array $f, array $elder, string $heir, int $level, int $limit = 12): array
{
    global $db;
    $out = [];
    $fill = ['{heir}' => $heir, '{old}' => (string)$elder['name'], '{family}' => $f['name'], '{place}' => MCC_FAMILY_PLACES[$elder['place']][2], '{city}' => city_name(1), '{level}' => (string)$level];
    foreach ($db->all('SELECT * FROM `v4_family_letters` WHERE `userid` = ? AND `generation` = ? ORDER BY GREATEST(`at`, `settled`) DESC, `id` DESC LIMIT ' . $limit, [$userid, $f['generation']]) as $l) {
        $b = family_letters_book()[$l['letter']] ?? null;
        if ($b === null) {
            continue;
        }
        $r = $b[$l['reply']] ?? null;
        if (str_starts_with($b['when'], 'level:')) {
            $fill['{level}'] = substr($b['when'], 6);            // the level it was written about, whatever it is by now
        }
        $ask = [];
        foreach ($l['reply'] === '' ? ['a', 'b'] : [] as $w) {
            if (isset($b[$w])) {
                $ask[$w] = $b[$w]['label'] . (isset($b[$w]['costs']) ? ', ' . money_formatter(days_share($b[$w]['costs'], $level)) : '');
            }
        }
        $out[] = ['id' => (int)$l['id'], 'at' => (int)$l['at'], 'new' => (int)$l['seen'] === 0, 'text' => strtr($b['text'], $fill), 'said' => $r['label'] ?? '', 'answer' => (int)$l['settled'] > 0 ? strtr((string)($r['text'] ?? ''), $fill) : '',
            'gives' => (int)$l['settled'] > 0 ? ($r['gives'] ?? []) : [], 'ask' => $ask];
    }
    return $out;
}

/** The daily reward brings the post. */
function family_postman(int $userid, string $stat, int $added, int $total): void
{
    if ($stat === 'daily') {
        family_tend($userid);
    }
}

progress_listen('family_postman');
