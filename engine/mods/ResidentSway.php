<?php
declare(strict_types=1);

/**
 * LMCodes: clout, and what residents do with it. Ten thousand people do not all want the same thing. A few of them want to run it.
 *
 * DRIVE is how much one of them wants power, 1 to 100. It is worked out from their number and never changes, so it costs nothing to ask:
 * about one in twelve is above 90 and goes after a gang, a company or an office; most would rather be left alone.
 *
 * CLOUT is how much they have. It comes from what they do (sway_give) and wears off by a tenth a week, so nobody stays on top by standing still.
 * It is a score among residents. It is never money, pays nobody, and no player has any or can take any.
 *
 * THE RECORD (power_note) is one plain line for each thing that changed hands: an office, a gang, a company. power.php tells the story from it.
 * It is kept for MCC_POWER_KEEP seconds; those of weight 3 stay for good.
 */
const MCC_POWER_KEEP = 60 * 86400;
const MCC_POWER_FIELDS = ['hall' => 'Government', 'gang' => 'Gangs', 'firm' => 'Business', 'city' => 'The city'];
const MCC_SWAY_FADE = 10;                  // percent a week

/** How much this one wants power, 1 to 100. */
function resident_drive(int $id): int
{
    return 1 + (crc32("drive/{$id}") & 0x3fffffff) % 100;
}

/** Give a resident clout, or take some with a number below zero. It never goes under nothing. */
function sway_give(int $id, int $n): void
{
    global $db;
    if ($id > 0 && $n !== 0) {
        $db->run('INSERT INTO `v4_resident_sway` (`userid`, `clout`, `peak`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `clout` = GREATEST(0, `clout` + ?), `peak` = GREATEST(`peak`, `clout`), `at` = VALUES(`at`)', [$id, max(0, $n), max(0, $n), time(), $n]);
    }
}

function sway_of(int $id): int
{
    global $db;
    return (int)$db->value('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$id], 0);
}

/**
 * Put one line on the record. $field: a key of MCC_POWER_FIELDS. $kind: a short word for what happened, for counting. $line: plain text, not HTML,
 * with names in it as they are printed; whoever shows it escapes it. $more: weight (1 a detail, 2 news, 3 history), city, who, other, gang, firm, amount.
 */
function power_note(string $field, string $kind, string $line, array $more = []): void
{
    global $db;
    $db->insert('v4_power_log', ['at' => time(), 'field' => $field, 'kind' => $kind, 'line' => substr($line, 0, 255)]
        + array_map('intval', array_intersect_key($more, array_flip(['weight', 'city', 'who', 'other', 'gang', 'firm', 'amount']))));
}

resident_house_step('sway', 86400, function (array &$m): void {
    global $db;
    if (($m['sway_week'] ?? '') !== turf_week()) {
        $m['sway_week'] = turf_week();
        $db->exec('UPDATE `v4_resident_sway` SET `clout` = `clout` - CEIL(`clout` * ' . MCC_SWAY_FADE . ' / 100) WHERE `clout` > 0');
        $db->exec('DELETE FROM `v4_resident_sway` WHERE `clout` = 0 AND `peak` < 20');
    }
    $db->exec('DELETE FROM `v4_power_log` WHERE `at` < ? AND `weight` < 3 LIMIT 2000', [time() - MCC_POWER_KEEP]);
});
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_resident_sway` WHERE `userid` = ?', [$id]);
});
