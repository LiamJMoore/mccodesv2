<?php
declare(strict_types=1);

/**
 * The menu is drawn before a page acts, so after an action it shows the money and bars from before. A page that has
 * just changed the player calls player_refresh(): it reads them again into $ir, gives any level now due, and puts
 * the new figures into the menu already waiting in the output buffer.
 */
function player_refresh(): void
{
    global $db, $ir, $userid;
    $now = $db->row('SELECT `u`.`money`, `u`.`crystals`, `u`.`level`, `u`.`exp`, `u`.`crimexp`, `u`.`energy`, `u`.`maxenergy`, `u`.`will`, `u`.`maxwill`, `u`.`brave`, `u`.`maxbrave`, `u`.`hp`, `u`.`maxhp`,
                            `u`.`jail`, `u`.`hospital`, `u`.`course`, `u`.`cdays`, `u`.`job`, `u`.`jobrank`, `u`.`equip_primary`, `u`.`equip_secondary`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ`
                     FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [(int)$userid]);
    if ($now === null) {
        return;
    }
    foreach ($now as $k => $v) {
        $ir[$k] = in_array($k, ['exp', 'strength', 'agility', 'guard', 'labour', 'IQ'], true) ? (float)$v : (int)$v;
    }
    check_level();
    if (ob_get_level() < 1) {
        return;
    }
    $page = (string)ob_get_contents();
    $new = held_into(guide_into(heat_into(sidebar_with($page, $ir), (int)$userid), $ir), $ir);
    if ($new !== $page && ob_clean()) {
        echo $new;
    }
}

/** The page so far, with the figures in the menu replaced by those in $ir. */
function sidebar_with(string $page, array $ir): string
{
    foreach (['money' => money_formatter($ir['money']), 'crystals' => (string)$ir['crystals'], 'level' => (string)$ir['level']] as $k => $text) {
        $page = preg_replace_callback("/(data-live=\"{$k}\">)[^<]*/", fn ($m) => $m[1] . $text, $page, 1) ?? $page;
    }
    foreach (['energy' => 'maxenergy', 'will' => 'maxwill', 'brave' => 'maxbrave', 'exp' => 'exp_needed', 'hp' => 'maxhp'] as $k => $max) {
        $pc = (int)max(0, min(100, $ir[$k] / max(1, $ir[$max]) * 100));
        $page = preg_replace_callback("~(data-live-bar=\"{$k}\".*?<em>)([^<]*)(</em><i style=\"--v:)\d+%~s",
            fn ($m) => $m[1] . (str_contains($m[2], '/') ? (int)$ir[$k] . '/' . (int)$ir[$max] : $pc . '%') . $m[3] . $pc . '%', $page, 1) ?? $page;
    }
    return $page;
}
