<?php
declare(strict_types=1);

/**
 * LMCodes: the people of Souls.php on pages that are not theirs: the telephone (phone.php) and the streets (streets.php).
 */

/** Who has rung the player and is not in the telephone's own book for them: [who => person], latest first. */
function souls_lines_on(int $userid, array $but): array
{
    global $db;
    $out = [];
    $rang = $GLOBALS['mcc_phone_rang'][$userid] ?? array_column($db->all('SELECT `who` FROM `v4_phone_msgs` WHERE `userid` = ? AND `at` <= ? GROUP BY `who` ORDER BY MAX(`at`) DESC', [$userid, time()]), 'who');
    foreach ($rang as $who) {
        $p = in_array($who, $but, true) ? null : (souls_people()[$who] ?? elder_line_on((string)$who));      // or one of the old hands of the trades: Elders.php
        if ($p !== null) {
            $out[$who] = $p;
        }
    }
    return $out;
}

/** Their rows in the list of people on the telephone. */
function souls_line_list(array $souls, array $unread, string $open): string
{
    $o = '';
    uksort($souls, fn (string $a, string $b): int => ($unread[$b] ?? 0) <=> ($unread[$a] ?? 0));
    foreach ($souls as $who => $p) {
        $n = $unread[$who] ?? 0;
        $o .= "<li><a href='phone.php?who={$who}'" . ($who === $open ? " aria-current='true'" : '') . '>' . (isset($p['elder']) ? elder_face($p['elder'], 48) : souls_face($who, 48)) . '<span><b>' . souls_e($p['name']) . '</b><small>' . souls_e($p['trade']) . '</small></span>' . ($n ? "<em aria-label='{$n} unread'>{$n}</em>" : '') . '</a></li>';
    }
    return $o;
}

/** What one of them has said down the line. */
function souls_line(int $userid, string $who, bool $read): string
{
    $p = souls_people()[$who] ?? elder_line_on($who);
    $k = isset($p['elder']) ? null : souls_known($userid)[$who] ?? null;
    $w = isset($p['elder']) ? null : souls_where($p);
    $o = $w === null ? elder_line_head($p) : "<section class='line' id='line'><a class='back' href='phone.php'>Everybody</a><header>" . souls_face($who, 72, $p['state'] === 'hurt' ? 'hurt' : 'plain') . '<div><h4>' . souls_e($p['name']) . '</h4><p>' . souls_e($p['is']) . '</p><small>' . souls_e($p['trade']) . '. ' . souls_e(souls_terms($k)) . '.</small></div></header>'
        . "<p class='hush'>" . souls_e($w['place']) . ', ' . souls_e(city_name($p['city'])) . ". <a href='souls.php?who={$who}'>" . ($w['at'] === '-' ? 'What you know' : 'Go and see') . "</a></p><ol class='talk' aria-label='What has been said' tabindex='0'>";
    $day = '';
    foreach (phone_thread($userid, $who, $read) as $m) {
        $d = date('l, j F', (int)$m['at']);
        if ($d !== $day) {
            $o .= "<li class='day'>" . ($d === date('l, j F') ? 'Today' : $d) . '</li>';
            $day = $d;
        }
        $o .= '<li' . ($m['me'] ? " class='me'" : ($m['seen'] ? '' : " class='new'")) . '><p>' . souls_e((string)$m['text']) . '</p><time>' . date('H:i', (int)$m['at']) . '</time></li>';
    }
    return $o . '</ol></section>';
}

/** One line on the pavement: who can be found in this district now. One query. */
function souls_street(int $userid, int $city, string $district): string
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `s`.*, `k`.`met` FROM `v4_souls` AS `s` LEFT JOIN `v4_souls_known` AS `k` ON `k`.`who` = `s`.`who` AND `k`.`userid` = ?', [$userid]) as $r) {
        $p = souls_person($r['who']);
        if ($p === null) {
            continue;
        }
        $p = souls_whole($p, $r);
        if ($p['city'] === $city && ($w = souls_where($p))['at'] === $district) {
            $out[] = "<a href='souls.php?who={$p['id']}'>" . ($r['met'] !== null || echoes_known($userid, $p['id']) ? souls_e($p['name']) : souls_e($p['stranger'])) . '</a>, ' . souls_e(lcfirst($w['place']));
        }
    }
    return "<p class='who-is-here'>" . ($out ? 'Here now: ' . implode('. ', $out) . '. ' : 'Nobody here that you would know. ') . "<a href='souls.php'>People you know</a></p>";
}
