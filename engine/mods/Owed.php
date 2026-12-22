<?php
declare(strict_types=1);
/**
 * LMCodes: money the city owes for a week that is over. The week is closed by one request, and the paying takes a while
 * and can break half way: one bad row, or a host that stops the page. So what is owed is written down in the same moment
 * as the week is closed, as a setting called engine_owed|kind|mark, and crossed out when everybody has been paid. Until
 * then it is tried again every ten minutes. Each payment has a receipt of its own, so nobody is paid twice.
 */
const MCC_OWED_AGAIN = 600;
/** kind => the function that pays: it is given the mark, skips whoever has a receipt, and returns true when nobody is left out. */
const MCC_OWED = ['turf' => 'turf_pay', 'staff' => 'staff_pay'];

/** Close a week and write down what is owed for it, both or neither. True for the one request that did it. */
function owed_close(string $setting, string $from, string $to, string $kind, ?string $mark): bool
{
    global $db;
    return $db->attempt(function () use ($db, $setting, $from, $to, $kind, $mark): bool {
        if ($db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ? AND `conf_value` = ?', [$to, $setting, $from]) !== 1) {
            return false;
        }
        if ($mark !== null) {
            $db->insert('settings', ['conf_name' => "engine_owed|{$kind}|{$mark}", 'conf_value' => (string)(time() + MCC_OWED_AGAIN), 'data_type' => 'string']);
        }
        return true;
    });
}

/** Pay it, and cross it out if that was everybody. */
function owed_pay(string $kind, string $mark): bool
{
    global $db;
    $done = isset(MCC_OWED[$kind]) && backstage(fn () => (MCC_OWED[$kind])($mark), false) === true;
    if ($done) {
        $db->exec('DELETE FROM `settings` WHERE `conf_name` = ?', ["engine_owed|{$kind}|{$mark}"]);
    }
    return $done;
}

/** Whatever is still owed and due another try. engine/boot.php calls it; it asks nothing when there is nothing. */
function owed_again(?int $now = null): void
{
    global $db, $set;
    $now ??= time();
    foreach ($set as $name => $at) {
        if (!str_starts_with((string)$name, 'engine_owed|') || (int)$at > $now) {
            continue;
        }
        if ($db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ? AND `conf_value` = ?', [(string)($now + MCC_OWED_AGAIN), $name, (string)$at]) === 1) {
            [, $kind, $mark] = explode('|', (string)$name, 3);
            owed_pay($kind, $mark);
        }
    }
}
