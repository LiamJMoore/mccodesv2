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
        swift_open();
        $css = swift_pack(ui_css(), 'css');
        $class = swift_html_class();
        $about = swift_body();
        echo <<<EOF
<!DOCTYPE html>
<html lang="en" class="{$class}">
<head>
<meta charset="iso-8859-1" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
{$css}
<link rel="manifest" href="manifest.webmanifest" />
<meta name="theme-color" content="#101013" />
<link rel="icon" href="images/app-icon.svg" type="image/svg+xml" />
<link rel="apple-touch-icon" href="images/app-180.png" />
<title>{$set['game_name']}</title>
</head>
<body class="mc26" {$about}>
<a class="skip" href="#main">Skip to the page</a>
<div id="mcc-say" class="sr" role="status" aria-live="polite"></div>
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
        $IP = (string)$_SERVER['REMOTE_ADDR'];
        $db->run('UPDATE `users` SET `laston` = ?, `lastip` = ?, `lasthome` = ? WHERE `userid` = ?', [(int)$_SERVER['REQUEST_TIME'], $IP, accounts_home($IP), (int)$userid]);
        if (!$ir['email'] && !cast_is((int)$ir['userid'])) {           // the Twelve have none, and nobody to write to (engine/mods/Cast.php)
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

        $gn = '';
        $bgcolor = 'FFFFFF';

        $face = art_face_img((int)$ir['userid']);
        $mark = look_mark();
        $gem  = ui_icon('gold', 16);             // a phone has no room for the word
        // engine v3: the notifications bell
        $bell = function_exists('notify_bell') ? notify_bell((int)$ir['userid'], (int)$ir['new_events'] + (int)$ir['new_mail']) : '';
        $box  = ui_file('js/refill.js');
        $heat = heat_mark(heat_facts((int)$ir['userid']));
        print
            <<<OUT
<aside class="side">
<a class="brand" href="index.php"><span class="brand-mark">{$mark}</span><span class="brand-name">{$set['game_name']}</span></a>
<section class="player">
  <div class="player-top">
    <a class="avatar" href="viewuser.php?u={$ir['userid']}" aria-label="Your profile">{$face}</a>
    <div class="who"><b>$gn{$u}</b> $d<small><span class="who-id">ID #{$ir['userid']} &middot; </span>Level <span data-live="level">{$ir['level']}</span></small></div>
    {$bell}
  </div>
  <div class="wallet">
    <div><small>Money</small><b data-live="money">{$fm}</b></div>
    <div><small>Gold</small><span class="gem" role="img" aria-label="Gold">{$gem}</span><b data-live="crystals">{$ir['crystals']}</b></div>
    {$heat}
  </div>
  <div class="meters" data-box="{$box}">
    <a href="bars.php?b=energy" class="meter m-energy" data-live-bar="energy" data-refill="energy"><span>Energy<b class="m-add" aria-hidden="true">+</b></span><em>{$enperc}%</em><i style="--v:{$enperc}%"></i></a>
    <a href="bars.php?b=will" class="meter m-will" data-live-bar="will" data-refill="will"><span>Will<b class="m-add" aria-hidden="true">+</b></span><em>{$wiperc}%</em><i style="--v:{$wiperc}%"></i></a>
    <a href="bars.php?b=brave" class="meter m-brave" data-live-bar="brave" data-refill="brave"><span>Brave<b class="m-add" aria-hidden="true">+</b></span><em>{$ir['brave']}/{$ir['maxbrave']}</em><i style="--v:{$brperc}%"></i></a>
    <a href="bars.php?b=exp" class="meter m-exp" data-live-bar="exp"><span>EXP</span><em>{$experc}%</em><i style="--v:{$experc}%"></i></a>
    <a href="bars.php?b=hp" class="meter m-hp" data-live-bar="hp"><span>Health</span><em>{$hpperc}%</em><i style="--v:{$hpperc}%"></i></a>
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
        // on a phone the places this player goes most sit in a bar along the bottom (engine/mods/Swift.php)
        print '</nav></aside>' . swift_tabbar();
        print '<main class="main">' . ui_scene($ir) . sound_button($ir) . guide_button() . '<div class="notices">';
        if (!empty($GLOBALS['MCC_TRIP'])) {
            echo "<div class='notice'><b>Travelling</b> to " . e($GLOBALS['MCC_TRIP']['cityname']) . ', arriving in <time data-left="' . $GLOBALS['MCC_TRIP']['left'] . '">' . travel_clock($GLOBALS['MCC_TRIP']['left']) . "</time>. <a href='monorail.php'>Journey</a></div>";
        }
        echo held_notices($ir) . guide_notice($ir) . heat_call((int)$ir['userid']) . fight_notice($this->fight);
        echo patron_notice();
        echo '</div><div class="page"><center>' . levelup_show($ir) . patron_flash() . press_card();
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
        print '</nav></aside><span id="main" tabindex="-1"></span>' . staff_bar() . '<main class="main staff">' . (ui_here() === 'staff.php' && empty($_GET['action']) ? '' : staff_search_box() . staff_tabs()) . '<div class="page"><center>';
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
        moment_page();                 // a medal, an honour, a best: said with the result that won it (engine/mods/Moments.php)
        $js = swift_pack(ui_js(), 'js');
        push_maybe();
        resident_maybe();              // the residents' round, once this page has gone (engine/mods/Clock.php)
        $clock   = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0);           // timed work this load happened to do for everybody
        $queries = ($db->num_queries - $clock) . ' queries' . ($clock > 0 ? ", and {$clock} for the city's clock" : '');
        $quiet   = is_staff() && check_access('administrator') ? '' : ' hidden';      // a note for whoever runs the game: players have no use for it
        print
            <<<OUT
</center></div>
<footer{$quiet} class="foot">{$queries}{$query_extra}</footer>
</main>
</div>
{$js}
</body>
</html>
OUT;
    }
}
