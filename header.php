<?php
declare(strict_types=1);

/**
 * MCCodes Version 2.0.5b
 * Copyright (C) 2005-2012 Dabomstew
 * All rights reserved.
 *
 * Redistribution of this code in any form is prohibited, except in
 * the specific cases set out in the MCCodes Customer License.
 *
 * This code license may be used to run one (1) game.
 * A game is defined as the set of users and other game database data,
 * so you are permitted to create alternative clients for your game.
 *
 * If you did not obtain this code from MCCodes.com, you are in all likelihood
 * using it illegally. Please contact MCCodes to discuss licensing options
 * in this case.
 *
 * File: header.php
 * Signature: 52c201ce2e8c549ae70d2936473022f0
 * Date: Fri, 20 Apr 12 08:50:30 +0000
 */

class headers
{
    /** @var array [the fight waiting for this player, one that has just timed out] */
    private array $fight = [null, null];

    /**
     * @return void
     */
    public function startheaders(): void
    {
        global $set;
        $css = ui_css();
        echo <<<EOF
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="iso-8859-1" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
{$css}
<link rel="manifest" href="manifest.webmanifest" />
<meta name="theme-color" content="#101013" />
<link rel="icon" href="images/app-icon.svg" type="image/svg+xml" />
<link rel="apple-touch-icon" href="images/app-icon.svg" />
<title>{$set['game_name']}</title>
</head>
<body class="mc26">
<div class="app">
EOF;
    }

    /**
     * @param $ir
     * @param $lv
     * @param $fm
     * @param $cm
     * @param int $dosessh
     * @return void
     */
    public function userdata($ir, $lv, $fm, $cm, int $dosessh = 1): void
    {
        global $db, $userid, $set;
        $IP = $db->escape($_SERVER['REMOTE_ADDR']);
        $db->query(
            "UPDATE `users`
                 SET `laston` = {$_SERVER['REQUEST_TIME']}, `lastip` = '$IP'
                 WHERE `userid` = $userid");
        if (!$ir['email']) {
            plain_page(403, 'Something is wrong with your account', '<p>It has no email address on it, so it cannot be used. Tell ' . $set['game_owner'] . ', who runs the game: your name is <b>' . $ir['username'] . "</b> and your player number is <b>{$ir['userid']}</b>.</p>", [['logout.php', 'Log out']]);
        }
        // engine v4: a fight under way waits for the player; left too long, it ends as walking away (engine/mods/Fight.php)
        unset($_SESSION['attacking'], $_SESSION['attackwon'], $_SESSION['attacklost'], $_SESSION['attacklog'], $_SESSION['attackdmg']);
        if ($dosessh && $ir['attacking']) {
            $this->fight = fight_waiting((int)$userid);
        }
        $enperc = min((int)($ir['energy'] / $ir['maxenergy'] * 100), 100);
        $wiperc = min((int)($ir['will'] / $ir['maxwill'] * 100), 100);
        $experc = min((int)($ir['exp'] / $ir['exp_needed'] * 100), 100);
        $brperc = min((int)($ir['brave'] / $ir['maxbrave'] * 100), 100);
        $hpperc = min((int)($ir['hp'] / $ir['maxhp'] * 100), 100);
        $enopp  = 100 - $enperc;
        $wiopp  = 100 - $wiperc;
        $exopp  = 100 - $experc;
        $bropp  = 100 - $brperc;
        $hpopp  = 100 - $hpperc;
        $d      = '';
        $u      = function_exists('perk_name') ? perk_name((int)$ir['userid'], (string)$ir['username']) : $ir['username'];
        if ($ir['donatordays']) {
            $u = staff_name((int)$ir['userid'], (string)$ir['username'], false) ?? "<span style='color: red;'>{$ir['username']}</span>";
            $d =
                "<img src='donator.gif'
                     alt='Donator: {$ir['donatordays']} Days Left'
                     title='Donator: {$ir['donatordays']} Days Left' />";
        }

        $gn = '';
        $bgcolor = 'FFFFFF';

        $face = art_face_img((int)$ir['userid']);
        $mark = look_mark();
        // engine v3: the notifications bell
        $bell = function_exists('notify_bell') ? notify_bell((int)$ir['userid'], (int)$ir['new_events'] + (int)$ir['new_mail']) : '';
        $heat = heat_mark(heat_facts((int)$ir['userid']));
        print
            <<<OUT
<aside class="side">
<a class="brand" href="index.php"><span class="brand-mark">{$mark}</span><span class="brand-name">{$set['game_name']}</span></a>
<section class="player">
  <div class="player-top">
    <a class="avatar" href="viewuser.php?u={$ir['userid']}">{$face}</a>
    <div class="who"><b>$gn{$u}</b> $d<small>ID #{$ir['userid']} &middot; Level <span data-live="level">{$ir['level']}</span></small></div>
    {$bell}
  </div>
  <div class="wallet">
    <div><small>Money</small><b data-live="money">{$fm}</b></div>
    <div><small>Crystals</small><b data-live="crystals">{$ir['crystals']}</b></div>
    {$heat}
  </div>
  <div class="meters">
    <div class="meter m-energy" data-live-bar="energy"><span>Energy</span><em>{$enperc}%</em><i style="--v:{$enperc}%"></i></div>
    <div class="meter m-will" data-live-bar="will"><span>Will</span><em>{$wiperc}%</em><i style="--v:{$wiperc}%"></i></div>
    <div class="meter m-brave" data-live-bar="brave"><span>Brave</span><em>{$ir['brave']}/{$ir['maxbrave']}</em><i style="--v:{$brperc}%"></i></div>
    <div class="meter m-exp" data-live-bar="exp"><span>EXP</span><em>{$experc}%</em><i style="--v:{$experc}%"></i></div>
    <div class="meter m-hp" data-live-bar="hp"><span>Health</span><em>{$hpperc}%</em><i style="--v:{$hpperc}%"></i></div>
  </div>
</section>
<input type="checkbox" id="navt" class="nav-toggle" autocomplete="off" hidden />
<label for="navt" class="nav-btn">Menu</label>
<nav class="side-nav">
<!-- Links -->
OUT;
        if ($ir['fedjail'] > 0 && ui_here() !== 'decisions.php') {
            $r = $db->row('SELECT `fed_days`, `fed_reason` FROM `fedjail` WHERE `fed_userid` = ?', [(int)$userid]);
            $days = max(1, (int)($r['fed_days'] ?? $ir['fedjail']));
            plain_page(403, 'Federal Jail', '<p>Staff have locked you up for <b>' . $days . ($days === 1 ? ' day' : ' days') . '</b>. You cannot play until you are out.</p>' . (($r['fed_reason'] ?? '') !== '' ? '<p>The reason they gave: ' . staff_text($r['fed_reason'])  . '</p>' : ''), [['decisions.php', 'Read the decision, or appeal'], ['logout.php', 'Log out']]);
        }
        if (file_exists('ipbans/' . $IP)) {
            plain_page(403, 'You are banned', '<p>Staff have banned the address you are playing from. No account can be used from it.</p>', [['logout.php', 'Log out']]);
        }
    }

    /**
     * @return void
     * @noinspection SpellCheckingInspection
     */
    public function menuarea(): void
    {
        define('JDSF45TJI', true);
        include 'mainmenu.php';
        global $ir, $set;
        $bgcolor = 'FFFFFF';
        // engine v3: on a phone the five places players go most sit in a bar along the bottom
        $tab = fn (string $href, string $icon, string $label): string =>
            "<a href='{$href}'" . (ui_here() === $href ? " class='on' aria-current='page'" : '') . '>' . ui_icon($icon, 22) . "<span>{$label}</span></a>";
        print '</nav></aside><nav class="tabbar" aria-label="Quick links">' . $tab('index.php', 'home', 'Home') . $tab('explore.php', 'compass', 'Explore')
            . $tab('criminal.php', 'mask', 'Crimes') . $tab('gym.php', 'dumbbell', 'Gym') . '<button type="button" data-palette hidden>' . ui_icon('search', 22) . '<span>Go to</span></button><label for="navt">' . ui_icon('menu', 22) . '<span>Menu</span></label></nav>';
        print '<main class="main">' . ui_scene($ir) . sound_button($ir) . '<div class="notices">';
        if (!empty($GLOBALS['MCC_TRIP'])) {
            echo "<div class='notice'><b>Travelling</b> to " . e($GLOBALS['MCC_TRIP']['cityname']) . ', arriving in <time data-left="' . $GLOBALS['MCC_TRIP']['left'] . '">' . travel_clock($GLOBALS['MCC_TRIP']['left']) . "</time>. <a href='monorail.php'>Journey</a></div>";
        }
        if ($ir['hospital']) {
            echo "<div class='notice n-hosp'><b>In hospital</b> for {$ir['hospital']} minutes.</div>";
        }
        if ($ir['jail']) {
            echo "<div class='notice n-jail'><b>In jail</b> for {$ir['jail']} minutes.</div>";
        }
        echo heat_call((int)$ir['userid']) . fight_notice($this->fight);
        echo function_exists('store_ready') && store_ready()
            ? "<a class='notice n-donate' href='store.php'><b>Store</b><span>: crystal packs with Apple Pay, Google Pay or card</span> &rarr;</a>"
            : "<a class='notice n-donate' href='donator.php'><b>Support {$set['game_name']}</b><span> and unlock donator perks</span> &rarr;</a>";
        echo '</div><div class="page"><center>';
    }

    /**
     * @return void
     * @noinspection SpellCheckingInspection
     */
    public function smenuarea(): void
    {
        define('JDSF45TJI', true);
        include 'smenu.php';
        $bgcolor = 'FFFFFF';
        print '</nav></aside>' . staff_bar() . '<main class="main staff">' . (ui_here() === 'staff.php' && empty($_GET['action']) ? '' : staff_search_box() . staff_tabs()) . '<div class="page"><center>';
    }

    /**
     * @return void
     */
    public function endpage(): void
    {
        global $db;
        $query_extra = '';
        if (isset($_GET['mysqldebug']) && check_access('administrator')) {
            $query_extra = '<br />' . implode('<br />', $db->queries);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            player_refresh();          // the menu was drawn before the page acted: bring its figures up to date
        }
        $js = ui_js();
        print
            <<<OUT
</center></div>
<footer class="foot">{$db->num_queries} queries{$query_extra}</footer>
</main>
</div>
{$js}
</body>
</html>
OUT;
    }
}
