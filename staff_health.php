<?php
declare(strict_types=1);
/**
 * LMCodes: staff, how the game itself is doing and what to do about anything that is not right
 * (engine/mods/Health.php).
 */
global $db, $set, $h;
require_once('sglobals.php');
staff_need('administrator');

$said = '';
if (staff_sent('staff_health', $said)) {
    $do = in_choice('do', ['faults', 'slow', 'joblog'], '', $_POST);
    if ($do === '') {
        $said = staff_error('Choose what to clear.');
    } else {
        $n = match ($do) {
            'faults' => $db->exec('DELETE FROM `v4_faults`'),
            'slow' => $db->exec('DELETE FROM `v4_slow`'),
            'joblog' => $db->exec('DELETE FROM `logs_cron_runtimes` WHERE `time_started` < NOW() - INTERVAL ' . MCC_HEALTH_JOB_LOG . ' DAY'),
        };
        $what = ['faults' => 'faults', 'slow' => 'slow pages', 'joblog' => 'old lines of the timed jobs\' log'][$do];
        if ($n > 0) {
            staff_log("Cleared {$n} {$what}");
        }
        $said = $n > 0 ? play_outcome('win', 'Cleared', number_format($n) . " {$what}.") : staff_error('There was nothing to clear.');
    }
}
health_forget();
$token  = request_csrf_code('staff_health');
$jobs   = health_jobs();
$tables = health_tables();
$checks = health_checks($jobs, $tables);
$bad    = count(array_filter($checks, fn (array $c): bool => $c['state'] === 'bad'));
$warn   = count(array_filter($checks, fn (array $c): bool => $c['state'] === 'warn'));
$many   = fn (int $n, string $one, string $many): string => $n === 1 ? "One {$one}" : number_format($n) . " {$many}";

echo staff_page_head('Health', 'How the game itself is doing, not the players in it.') . $said
    . "<p class='hh-sum " . ($bad ? 'bad' : ($warn ? 'warn' : 'ok')) . "'>" . ($bad ? $many($bad, 'thing needs fixing.', 'things need fixing.') : ($warn ? 'Nothing is broken. ' . $many($warn, 'thing to see to when you can.', 'things to see to when you can.') : 'Everything is running.')) . '</p><ul class="hh-list">';
foreach ($checks as $c) {
    [$icon, $word] = ['bad' => ['ban', 'Fix this'], 'warn' => ['alert', 'See to it'], 'unknown' => ['help', 'Not known'], 'ok' => ['check', 'Fine']][$c['state']];
    echo "<li class='{$c['state']}'>" . ui_icon($icon, 20) . '<div><b>' . e($c['what']) . "</b> <span class='hh-word'>{$word}</span><p>" . e($c['says']) . '</p>' . ($c['do'] !== '' ? "<p class='hh-do'>" . e($c['do']) . '</p>' : '') . '</div></li>';
}
echo '</ul>';

echo '<h4>Timed jobs</h4>' . staff_table(['Job', 'Last ran', 'Slowest lately', ''], array_map(fn (array $j): array => [e($j['words']), $j['ago'] === null ? 'Never' : e(health_ago($j['ago'])),
    $j['slowest'] === null ? 'Not known' : ($j['slowest'] < 1 ? 'Under a second' : $j['slowest'] . ' seconds'), $j['late'] ? "<span class='tag bad'>Overdue</span>" : "<span class='tag good'>On time</span>"], array_values($jobs)), 'There are none, which cannot be right: import dbdata.sql again.');
echo "<p class='quiet'>" . (!empty($set['use_timestamps_over_crons']) ? 'They run from page loads: the first page anybody opens after one is due does it.' : 'The server\'s own timer runs them.') . " <a href='staff.php?action=fire-cron'>Run one now</a></p>";
$rows = [];
foreach (MCC_HEALTH_CHORES as $name => [$words, $kind]) {
    if (!isset($set[$name])) {
        continue;
    }
    $v    = (string)$set[$name];
    $last = $v === '' || $v === '0' ? 'Not yet' : match ($kind) {
        'time' => health_ago(time() - (int)$v * MCC_STOCK_TICK),
        'week' => 'Week ' . $v,
        default => $v === date('Y-m-d') ? 'Today' : $v,
    };
    $rows[] = [e($words), e($last)];
}
$due    = (int)($set['engine_contest_due'] ?? MCC_CONTEST_NEVER);
$rows[] = ['Contests', $due >= (int)MCC_CONTEST_NEVER ? 'None waiting' : 'Next one starts or ends ' . date('j M, H:i', $due)];
echo '<h5>Done by the first page opened after they are due</h5>' . staff_table(['What', 'Last done'], $rows);

$fails = $db->all('SELECT `cron`, `method`, `message`, `time_logged` FROM `logs_cron_fails` WHERE `handled` = 0 ORDER BY `id` DESC LIMIT 10');
echo '<h4>Failed jobs</h4>' . staff_table(['Job', 'Step', 'What went wrong', 'When'], array_map(fn (array $r): array => [e($r['cron']), e($r['method']), staff_text($r['message'], true), date('j M, H:i', (int)strtotime((string)$r['time_logged']))], $fails), 'None waiting to be dealt with.')
    . (staff_can('view_logs') ? "<p><a href='staff_logs.php?action=cron-fails'>The whole log</a></p>" : '');

$faults = $db->all('SELECT * FROM `v4_faults` ORDER BY `last_at` DESC LIMIT 20');
echo '<h4>Broken pages</h4>';
if ($faults) {
    echo "<p class='quiet'>A player who hits one is shown the reference, so they can quote it. They see nothing else on this list.</p><div class='hh-faults'>";
    foreach ($faults as $f) {
        echo '<details><summary><b>' . e($f['ref']) . '</b> <span>' . e($f['page']) . '</span> <small>' . ((int)$f['times'] === 1 ? 'Once' : number_format((int)$f['times']) . ' times') . ', last ' . health_ago(time() - (int)$f['last_at']) . '</small></summary><p>' . e($f['what']) . "</p><p class='quiet'>" . e($f['place'])
            . ((int)$f['userid'] > 0 ? '. Last met by player ' . (int)$f['userid'] : '') . '</p>' . ($f['trace'] !== '' ? '<pre tabindex="0">' . e($f['trace']) . '</pre>' : '') . '</details>';
    }
    echo '</div>' . staff_button('staff_health.php', 'staff_health', 'Clear the list', ['do' => 'faults'], 'ghost', $token);
} else {
    echo "<p class='quiet'>None on record.</p>";
}

$slow = $db->all('SELECT * FROM `v4_slow` ORDER BY `worst_ms` DESC LIMIT 10');
echo '<h4>Slowest pages</h4>' . staff_table(['Page', 'Slow', 'On average', 'Worst', 'Queries at worst', 'Last'], array_map(fn (array $r): array => [e($r['page']), (int)$r['times'] === 1 ? 'Once' : number_format((int)$r['times']) . ' times',
    number_format((int)$r['total_ms'] / max(1, (int)$r['times']) / 1000, 1) . ' s', number_format((int)$r['worst_ms'] / 1000, 1) . ' s', number_format((int)$r['queries']), health_ago(time() - (int)$r['last_at'])], $slow), 'No page has taken over a second.')
    . ($slow ? staff_button('staff_health.php', 'staff_health', 'Clear the list', ['do' => 'slow'], 'ghost', $token) : '');

$big  = max(1, (int)($tables[0]['bytes'] ?? 1));
$size = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`DATA_LENGTH` + `INDEX_LENGTH`), 0) AS `b` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE()');
echo "<h4>Size</h4><p class='quiet'>" . number_format((int)$size['n']) . ' tables, ' . health_size((float)$size['b']) . " in all. The largest:</p><dl class='hh-size'>";
foreach ($tables as $t) {
    echo "<div style='--v:" . max(1, (int)round((int)$t['bytes'] * 100 / $big)) . "%'><dt>" . e($t['name']) . '</dt><dd>' . health_size((float)$t['bytes']) . ' <small>about ' . number_format((int)$t['rows']) . ((int)$t['rows'] === 1 ? ' line' : ' lines') . '</small></dd><i></i></div>';
}
echo '</dl>' . staff_button('staff_health.php', 'staff_health', 'Clear job times older than ' . MCC_HEALTH_JOB_LOG . ' days', ['do' => 'joblog'], 'ghost', $token);
echo "<h4>Versions</h4><dl class='hh-ver'><div><dt>Engine</dt><dd>" . e(MCC_ENGINE_VERSION) . '</dd></div><div><dt>Database step</dt><dd>' . (int)($set['engine_schema'] ?? 0) . ' of ' . schema_latest() . '</dd></div><div><dt>PHP</dt><dd>' . e(PHP_VERSION) . '</dd></div><div><dt>Database</dt><dd>' . e((string)$db->value("SELECT IF(VERSION() LIKE '%MariaDB%', VERSION(), CONCAT('MySQL ', VERSION()))")) . '</dd></div></dl>';
$h->endpage();
