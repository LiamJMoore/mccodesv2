<?php
declare(strict_types=1);

/**
 * Second wind. While a player's energy is full, part of what would have come back is kept for them, up to one more bar.
 * They take it in the gym. crons/classes/CronFiveMinute.php puts it by.
 *
 * It is slower than playing, and it stops at a bar, so somebody who sleeps or works a shift loses less, and nobody who
 * stays away gets more than somebody who was there. It fills at one speed for everybody: a membership does not change it.
 */
const MCC_WIND_TICKS = 50;                 // five-minute turns to fill it: a little over four hours. The bar itself takes 12.5
const MCC_WIND_DAYS = 7;                   // somebody away for longer than this is not counted for

/** The statement that puts it by, for one range of players. It needs [turns gone by, MCC_WIND_TICKS, seen since]. */
function wind_sql(): string
{
    return 'INSERT INTO `v4_second_wind` (`userid`, `kept`)
            SELECT `userid`, LEAST(`maxenergy`, `maxenergy` * ? / ?) FROM `users` WHERE `energy` >= `maxenergy` AND `maxenergy` > 0 AND `user_level` <> 0 AND `laston` > ? AND {range}
            ON DUPLICATE KEY UPDATE `kept` = LEAST(`kept` + VALUES(`kept`), `users`.`maxenergy`)';
}

/** How much a player has kept, in whole energy. */
function wind_kept(int $userid): int
{
    global $db;
    return (int)floor((float)$db->value('SELECT `kept` FROM `v4_second_wind` WHERE `userid` = ?', [$userid], 0));
}

/** Take it: as much as the bar has room for, and the rest stays kept. Returns how much, or 0 with nothing changed. */
function wind_take(int $userid): int
{
    global $db;
    return $db->transaction(function () use ($db, $userid): int {
        $me = $db->row('SELECT `energy`, `maxenergy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $kept = (int)floor((float)$db->value('SELECT `kept` FROM `v4_second_wind` WHERE `userid` = ? FOR UPDATE', [$userid], 0));
        $take = $me === null ? 0 : min($kept, (int)$me['maxenergy'] - (int)$me['energy']);
        if ($take < 1) {
            return 0;
        }
        $db->exec('UPDATE `v4_second_wind` SET `kept` = `kept` - ? WHERE `userid` = ?', [$take, $userid]);
        $db->exec('UPDATE `users` SET `energy` = `energy` + ? WHERE `userid` = ?', [$take, $userid]);
        return $take;
    });
}
