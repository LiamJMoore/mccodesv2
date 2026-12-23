<?php
declare(strict_types=1);

/**
 * LMCodes: degrees, for whoever has finished everything in two subjects. Three evenings, a week apart, with something to decide on each; then a thesis,
 * which is a thing done in the city and counted by the game's own counters from the day it is chosen. The title is made of what was said on the evenings.
 * One at a time: beginning another gives up the one that is held, and the fee is paid again. The ability of each is asked for by name where it is used:
 * law_errands_left(), school_mends(), school_listens() and fight_leave_it().
 */
const MCC_SCHOOL_DEGREE_FEE = 100;        // percent of a day's earnings
const MCC_SCHOOL_DEGREE_DAYS = 7;         // between one evening and the next
const MCC_SCHOOL_DEGREE_NEEDS = 2;        // finished subjects

/** How many subjects somebody has finished. No query on their own page. */
function school_finished(int $userid): int
{
    $own = perks_of($userid);
    return count(array_filter(array_keys(MCC_SUBJECTS), fn (string $k): bool => isset($own["school:{$k}"])));
}

/** Begin a degree. A degree that is held, or half done, is given up. */
function degree_begin(int $userid, int $seq, string $key, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $key, $now): array|string {
        global $db;
        if (!isset(school_words('degrees')[$key])) {
            return 'They do not teach that here.';
        }
        if (school_finished($userid) < MCC_SCHOOL_DEGREE_NEEDS) {
            return 'Finish everything in two subjects first.';
        }
        if ($me['degree'] === $key || ($me['book']['study']['key'] ?? '') === $key) {
            return $me['degree'] === $key ? 'You have that one.' : 'You are doing that one.';
        }
        if (($why = school_shut($me, $now)) !== '') {
            return $why;
        }
        $fee = days_share(MCC_SCHOOL_DEGREE_FEE, (int)$u['level']);
        if (!wallet_take($userid, 'money', $fee)) {
            return 'The fee is ' . money_formatter($fee) . ', and you do not have it on you.';
        }
        $gone = $me['degree'];
        if ($gone !== '') {
            $db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'school:degree'", [$userid]);
            $GLOBALS['mcc_perks_stale'][$userid] = true;
        }
        $me['degree'] = '';
        $me['book']['study'] = ['key' => $key, 'picks' => [], 'next' => living_day($now), 'thesis' => null, 'base' => 0];
        return ['fee' => $fee, 'gone' => $gone];
    });
}

/** One evening's answer. */
function degree_answer(int $userid, int $seq, int $pick, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($pick, $now): array|string {
        $s = $me['book']['study'];
        $n = count($s['picks'] ?? []);
        if ($s === null || $n > 2 || !isset(school_words('degrees')[$s['key']]['weeks'][$n][1][$pick])) {
            return 'There is nothing to answer.';
        }
        if ($s['next'] > living_day($now)) {
            return 'Not until next week.';
        }
        $d = school_words('degrees')[$s['key']];
        $s['picks'][] = $pick;
        $s['next'] = living_day($now) + MCC_SCHOOL_DEGREE_DAYS;
        $me['book']['study'] = $s;
        school_regard($me, 't', $d['teacher'], 1);
        return ['did' => $d['weeks'][$n][1][$pick][0], 'came' => $d['weeks'][$n][1][$pick][1]];
    });
}

/** Choose what the thesis is about. It is counted from now, and it can be changed, which starts the count again. */
function degree_thesis(int $userid, int $seq, int $pick, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $pick, $now): array|string {
        $s = $me['book']['study'];
        $t = $s === null ? null : (school_words('degrees')[$s['key']]['thesis'][$pick] ?? null);
        if ($t === null || count($s['picks']) < 3 || $s['thesis'] === $pick) {
            return 'That is not yours to choose.';
        }
        if ($s['next'] > living_day($now)) {
            return 'Not until next week.';
        }
        $me['book']['study'] = ['thesis' => $pick, 'base' => progress_get($userid, $t[1])] + $s;
        return ['thesis' => $t[0]];
    });
}

/** How far a thesis has got: [done, needed]. */
function degree_far(int $userid, array $study): array
{
    $t = school_words('degrees')[$study['key']]['thesis'][$study['thesis']];
    return [max(0, min($t[2], progress_get($userid, $t[1]) - $study['base'])), $t[2]];
}

/** The title that the answers make. */
function degree_title(array $study): string
{
    $w = school_words('degrees')[$study['key']]['weeks'];
    return 'On ' . $w[0][1][$study['picks'][0]][2] . ', ' . $w[1][1][$study['picks'][1]][2];
}

/** Hand it in. */
function degree_hand_in(int $userid, int $seq, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $now): array|string {
        global $db;
        $s = $me['book']['study'];
        if ($s === null || $s['thesis'] === null) {
            return 'There is nothing to hand in.';
        }
        [$done, $need] = degree_far($userid, $s);
        if ($done < $need) {
            return 'It is not finished. You have ' . $done . ' of ' . $need . '.';
        }
        $d = school_words('degrees')[$s['key']];
        $title = degree_title($s);
        $id = $db->insert('v4_theses', ['userid' => $userid, 'degree' => $s['key'], 'title' => $title, 'by_way' => $d['thesis'][$s['thesis']][0], 'at' => $now]);
        $me['degree'] = $s['key'];
        $me['taken'] = $now;
        $me['book']['study'] = null;
        perk_set($userid, 'school:degree', $s['key']);
        school_regard($me, 't', $d['teacher'], 2);
        wire_post('event', $userid, "is now {$d['title']}. The thesis is in the library: {$title}");
        event_add($userid, 'You are now <b>' . e($d['title']) . '</b>. ' . e($d['does']) . ". <a href='education.php?v=degree'>Your degree</a>");
        return ['degree' => $s['key'], 'title' => $title, 'id' => $id];
    });
}

/** The library: the last theses handed in, by anybody. */
function degree_library(int $limit = 12): array
{
    global $db;
    return $db->all('SELECT `t`.*, `u`.`username` FROM `v4_theses` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` ORDER BY `t`.`id` DESC LIMIT ' . $limit);
}
