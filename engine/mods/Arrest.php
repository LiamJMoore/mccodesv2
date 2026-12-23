<?php
declare(strict_types=1);

/**
 * LMCodes: the first arrest, and what is open to somebody who is held.
 *
 * THE FIRST TIME. Whatever a player is put away for first is two minutes at most, once an account: every part of the game that hands out a
 * sentence asks arrest_minutes() (or arrest_first(), where the length is not subject to bonuses), and the row in v4_first_arrest is the
 * receipt. Mags sends word, and inside.php shows one scene with whoever has the other bunk (engine/yard/first.php). Either way of spending
 * the wait ends with the door open: with a keepsake for the cell, or with a few smokes that count towards the day like any other.
 * Neither is worth anything outside. Whoever was let out before they had read it can still answer it for a day; it opens the door only
 * of that first cell, never of a later one.
 *
 * WHILE HELD. held_places() is what can be done from a cell or a bed, for every page that is shut to somebody who is (page_needs_freedom()).
 * held_short_html() is inside.php for a first or a very short stay: what waits, and the button for it. held_ward_html() is the bed on hospital.php.
 */
const MCC_FIRST_MINUTES = 2;               // the longest that the very first sentence of an account can be
const MCC_FIRST_DAY = 86400;               // how long the scene can still be answered by somebody who was let out before they saw it
const MCC_HELD_SHORT = 10;                 // a stay with this many minutes left or fewer is a short one: one bell of the yard

// ---- the sentence

/** The minutes that somebody gets, with whatever shortens a sentence taken off. Ask only when they really are being put away: the first one is written down. */
function arrest_minutes(int|float $minutes, int $userid, int $least = 1): int
{
    return arrest_first($userid, max($least, (int)round(bonus_apply($minutes, $userid, 'jail_time'))));
}

/** The same for a length that nothing shortens. The first sentence of an account is written down here, cut to two minutes, and Mags hears of it. */
function arrest_first(int $userid, int $minutes): int
{
    global $db;
    if ($minutes < 1) {
        return $minutes;
    }
    if ($db->exec('INSERT IGNORE INTO `v4_first_arrest` (`userid`, `at`, `minutes`) VALUES (?, ?, ?)', [$userid, time(), min($minutes, MCC_FIRST_MINUTES)]) !== 1) {
        // a later sentence: if the first scene was never answered it still can be, but only from outside, however little is left of this one
        $db->exec('UPDATE `v4_first_arrest` SET `minutes` = 0 WHERE `userid` = ? AND `done` = 0', [$userid]);
        return $minutes;
    }
    event_add($userid, "Mags Dunmore has sent word in to you at Blackmoor. <a href='inside.php'>Read it</a>.");
    $GLOBALS['mcc_first_arrest'] = $userid;
    return min($minutes, MCC_FIRST_MINUTES);
}

/** For the card that tells a player they are caught: where to go now, when this is the first time. '' at any other. */
function arrest_word(): string
{
    global $userid;
    return ($GLOBALS['mcc_first_arrest'] ?? 0) === (int)$userid ? "<p class='sent' style='margin-top:14px'><a class='btn' href='inside.php'>Somebody has sent word in to you</a></p>" : '';
}

// ---- the scene

/** Is the first time still to be answered? $jail is what they have left now: any later sentence is another matter, and comes first (arrest_first()). */
function arrest_open(?array $row, int $jail): bool
{
    return $row !== null && (int)$row['done'] === 0 && (int)$row['at'] > time() - MCC_FIRST_DAY && $jail <= (int)$row['minutes'];
}

/** A player's first arrest while it can be answered, or null. */
function arrest_of(int $userid, int $jail): ?array
{
    global $db;
    $row = $db->row('SELECT * FROM `v4_first_arrest` WHERE `userid` = ? AND `done` = 0', [$userid]);
    return arrest_open($row, $jail) ? $row : null;
}

/** Who has the other bunk. Always the same for the same player. */
function arrest_mate(int $userid): string
{
    $all = array_keys(yard_words('first')['who']);
    return $all[crc32("bunk.{$userid}") % count($all)];
}

/** Spend the wait in one of the two ways, and walk out. Once in the life of an account, however many presses arrive. Returns the outcome card. */
function arrest_answer(int $userid, int $n): string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $n): string {
        [$p, $y] = [$pw, $yw] = yard_open($userid);              // the player's rows first, in the order that everything in the yard takes them
        $row = $db->row('SELECT * FROM `v4_first_arrest` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $who = arrest_mate($userid);
        $way = yard_words('first')['who'][$who]['ways'][$n] ?? null;
        if ($way === null || !arrest_open($row, (int)$p['jail'])) {
            return play_outcome('info', 'That was the first time', 'It only happens once. This is how things stand now.');
        }
        $db->exec('UPDATE `v4_first_arrest` SET `done` = ?, `way` = ? WHERE `userid` = ?', [time(), $n, $userid]);
        if ($db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `jail` > 0 AND `jail` <= ?', [$userid, (int)$row['minutes']]) === 1) {
            $p['jail'] = $p['seen_jail'] = 0;
        }
        yard_feel($y, $who, 6, "f.{$who}.{$n}");
        if (is_array($way[3])) {
            $y['cell']["f_{$who}"] = max(1, $y['sentence']);
            $got = "<b class='sm'>" . e($way[3][0]) . '.</b> ' . e($way[3][1]);
        } else {
            $got = "<b class='sm'>+" . inside_smokes($p, $way[3]) . ' smokes</b> They keep, for if you are ever back.';
        }
        $p['turn']++;
        inside_save($p, $pw);
        yard_save($y, $yw);
        $doors = yard_words('first')['door'];
        return play_outcome('win', 'You are out', e($way[1]) . '</p><p>' . e($doors[$userid % count($doors)]) . "</p><p class='did'>{$got}");
    });
}

/** The first time, on inside.php: the note, whoever has the other bunk, and the two ways to spend the wait. */
function arrest_html(array $p): string
{
    $id = (int)$p['userid'];
    $f = yard_words('first');
    $who = arrest_mate($id);
    $name = e(yard_person($who)['name']);
    $in = (int)$p['jail'] > 0;
    $do = '';
    foreach ($f['who'][$who]['ways'] as $i => $w) {
        $do .= "<button name='way' value='{$i}'><b>" . e($w[0]) . '</b><small>' . (is_array($w[3]) ? 'Something to keep' : "{$w[3]} smokes") . '</small></button>';
    }
    return "<section class='first'><div class='note'><p>" . e($f['mags'][$id % count($f['mags'])]) . '</p><b>Mags, at the Lantern</b></div>
<div class="bunks">' . arrest_art() . "<figure class='they'>" . yard_face($who, 132) . "<figcaption>{$name}</figcaption></figure><figure class='you'>" . art_face_img($id, 92) . '<figcaption>You</figcaption></figure></div>'
        . "<p class='tell'>" . e($f['who'][$who]['say']) . '</p>' . play_form('inside.php', 'inside', "<div class='takes'>{$do}</div>", ['do' => 'first'])
        . "<p class='quiet'>" . ($in ? 'Whichever you choose, the door opens after it.' : 'They have let you out already. Nobody minds if you finish the conversation.') . '</p></section>';
}

/** A cell for two at night: the bunks, the window, and light from under a door that is about to open. */
function arrest_art(): string
{
    return "<svg viewBox='0 0 720 270' preserveAspectRatio='xMidYMax slice' aria-hidden='true' focusable='false'><path class='w' d='M0 0h720v214H0z'/><path class='fl' d='M0 214h720v56H0z'/>
<path class='sm1' d='M0 44h720M0 88h720M0 132h720M0 176h720M90 0v44M270 0v44M450 0v44M630 0v44M180 44v44M360 44v44M540 44v44M90 88v44M270 88v44M450 88v44M630 88v44M180 132v44M360 132v44M540 132v44M90 176v38M270 176v38M450 176v38M630 176v38'/>
<path class='nt' d='M318 26h84v74h-84z'/><circle class='mn' cx='380' cy='50' r='11'/><path class='br' d='M339 24v78M360 24v78M381 24v78M314 26h92v74h-92z'/>
<path class='ir' d='M22 70h8v172h-8zM252 70h8v172h-8zM22 122h238v8H22zM22 214h238v8H22z'/><path class='tk' d='M30 104h222v18H30zM30 196h222v18H30z'/><path class='bl' d='M112 101h140v24H112zM112 193h140v24H112z'/>
<path class='ct' d='M284 150l2 9M290 149l2 9M296 148l2 9M302 147l2 9M281 158l26-10'/>
<path class='dr' d='M596 34h92v182h-92z'/><path class='gp' d='M588 28h10v188h-10z'/><path class='pn' d='M616 66h52v26h-52z'/><circle class='kn' cx='676' cy='132' r='5'/><path class='lt' d='M588 28h10v188l-196 54H232z'/></svg>";
}

/** Straight after: what it was, said once, and the way back to it. */
function arrest_after_html(array $ir): string
{
    $kept = "<a href='inside.php'>Your cell</a> keeps what you were given.";
    return "<section class='after'><h4>Before you do it again</h4><ul><li>" . ui_icon('mask', 24) . '<p><b>Every crime has its chance beside the button.</b> Half of the ones that go wrong end in a cell.</p></li><li>' . ui_icon('clock', 24)
        . '<p><b>The next one is longer.</b> Nobody has a second ham. It still leaves you the gym, the story, and what there is to do inside.</p></li><li>' . ui_icon('users', 24) . "<p><b>They will know you.</b> {$kept}</p></li></ul><p class='row'><a class='btn big' href='"
        . ((int)$ir['brave'] > 0 ? "criminal.php'>Back to work" : "index.php'>Go home") . "</a><a class='btn ghost' href='gym.php'>Work it off in the gym</a></p></section>";
}

// ---- what is open to somebody who is held

/** The lines at the top of every page for somebody who is held. */
function held_notices(array $ir): string
{
    $out = '';
    foreach (['hospital' => ['hosp', 'In hospital'], 'jail' => ['jail', 'In jail']] as $k => [$class, $name]) {
        $n = (int)$ir[$k];
        $out .= $n > 0 ? "<div class='notice n-{$class}'><b>{$name}</b> for {$n} " . ($n === 1 ? 'minute' : 'minutes') . '.</div>' : '';
    }
    return $out;
}

/** The page so far, drawn before the player acted, with those lines brought up to date: whoever has just walked out is not told that they are in. */
function held_into(string $page, array $ir): string
{
    $at = strpos($page, '<div class="notices">');
    if ($at === false) {
        return $page;
    }
    $at += 21;
    $rest = substr($page, $at);
    $rest = preg_replace("~<div class='notice n-(?:hosp|jail)'>.*?</div>~", '', $rest, 2) ?? $rest;
    return substr($page, 0, $at) . held_notices($ir) . $rest;
}

/** What can be done from a cell or a bed: [page, icon, name, a line about it]. tests/v4/up_arrest.py opens every one of them from there. */
function held_places(array $ir): array
{
    $cell = (int)$ir['hospital'] <= 0;
    return [
        $cell ? ['inside.php', 'bars', 'Life inside', 'People, dinner, and a shift that shortens it.'] : ['hospital.php', 'cross', 'Your bed', 'What you have on you that would shorten it.'],
        $cell ? ['gym.php', 'dumbbell', 'The jail gym', (int)$ir['energy'] . ' energy to train with.'] : ['inventory.php', 'bag', 'Your bag', 'They let you keep it under the bed.'],
        ['story.php', 'book', 'The story', 'It goes on without your legs.'],
        ['daily.php', 'gift', 'The day&#39;s envelope', 'It is brought to you.'],
        ['missions.php', 'target', 'Missions', 'Collect for one that is done.'],
        ['shops.php', 'bag', 'The shops', 'Buy now, and use it later.'],
        ['education.php', 'cap', 'School', 'A course runs wherever you are.'],
        ['bank.php', 'bank', 'The bank', 'Put away what you are carrying.'],
    ];
}

/** Those as a list of links. $but leaves out the page it is on, and $said whatever is linked in that HTML already: the list of the first hour. */
function held_places_html(array $ir, string $title, string $but = '', string $said = ''): string
{
    $rows = '';
    foreach (held_places($ir) as [$href, $icon, $name, $text]) {
        $rows .= $href === $but || str_contains($said, "href='{$href}") || !is_file(dirname(__DIR__, 2) . '/' . $href) || city_shut_page($href) !== '' ? '' : "<li><a href='{$href}'>" . ui_icon($icon, 22) . "<span><b>{$name}</b><small>{$text}</small></span></a></li>";
    }
    return '<style>' . MCC_HELD_CSS . "</style><section class='held-open'><h4>{$title}</h4><ul>{$rows}</ul></section>";
}

/** Carried with the list, because it is shown on every page that is shut. */
const MCC_HELD_CSS = '.held-open{max-width:760px;margin:6px auto 24px;text-align:left}.held-open h4{margin:0 0 6px}.held-open ul{list-style:none;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:0 32px;margin:0;padding:0}'
    . '.held-open a{display:grid;grid-template-columns:26px minmax(0,1fr);gap:12px;align-items:center;min-height:44px;padding:9px 0;border-top:1px solid var(--line);color:var(--ink)!important}.held-open .ic{color:var(--acc)}.held-open b{display:block}.held-open small{display:block;color:var(--mute);font-size:14px}.held-open a:hover b{text-decoration:underline}';

/** What waits for a prisoner this minute, in a line: nerve, the bell, dinner. */
function held_waits(array $p, array $y): string
{
    $bell = yard_bell();
    $n = (int)$p['nerve'];
    return ($n > 0 ? "You have {$n} nerve to spend. " : 'Your nerve is spent. ')
        . ($y['scene'] !== '' ? 'Somebody is waiting for your answer. ' : ($y['bell'] >= $bell || $y['at_bell'] === $bell ? 'The next bell goes ' . yard_next_bell() . '. ' : 'The bell has gone, so you can go somewhere. '))
        . (yard_hungry($y) ? 'Dinner is on the table.' : 'You have eaten.');
}

/** A first or a very short stay: the minutes, and the three things that there are to do, instead of a wing with six tabs. */
function held_short_html(array $p, array $y, array $ir): string
{
    $bell = yard_bell();
    $left = (int)$p['jail'];
    $why = reason_html((string)$ir['jail_reason']);
    $out = "<section class='brief'><div class='hatch'><b>{$left}</b><small>" . ($left === 1 ? 'minute' : 'minutes') . '</small></div><div><h4>' . ($why !== '' ? $why : 'Nobody wrote down why') . "</h4><p class='waits'>" . held_waits($p, $y) . "</p><p class='quiet'>You are let out when the minutes are up, wherever you are in the game.</p></div></section>";
    if ($y['trouble'] !== '') {
        $out .= yard_trouble_html($p, $y, 'now');
    }
    if ($y['scene'] !== '') {
        return $out . yard_scene_html($p, $y, 'now');
    }
    $been = $y['bell'] >= $bell || $y['at_bell'] === $bell;
    $go = '';
    if (!$been) {
        foreach (yard_about($y, $bell, yard_deal($y, $bell)) as $place => $who) {
            $go .= "<button class='ghost' name='place' value='{$place}' aria-label='Go to " . lcfirst(MCC_YARD_PLACES[$place]) . "'><span class='faces'>" . implode('', array_map(fn (string $w): string => yard_face($w, 40), array_slice($who, 0, 3))) . '</span>' . MCC_YARD_PLACES[$place] . '</button>';
        }
    }
    $rows = "<li class='" . ($been ? 'past' : '') . "'><b>" . ($been ? 'You have been out of your cell' : 'Go somewhere') . '</b><p>' . ($been ? 'The next bell goes ' . yard_next_bell() . '.' : 'Something is going on in all four. You can be in one of them before the next bell.') . '</p>'
        . ($been ? '' : yard_form($p, 'now', 'go', $go, [], 'spots')) . '</li>';
    if (yard_hungry($y)) {
        $sit = '';
        foreach (MCC_YARD_CROWDS as $c => [$name]) {
            $faces = '';
            foreach (yard_words('folk') as $who => $f) {
                $faces .= $f['crowd'] === $c && !yard_out($y, $who) ? yard_face($who, 40) : '';
            }
            $sit .= $y['trouble'] === $c ? '' : "<button class='ghost' name='table' value='{$c}'><span class='faces'>{$faces}</span>{$name}</button>";
        }
        $rows .= '<li><b>Eat</b><p>Three tables, and they do not get on. Whichever you sit at remembers it.</p>' . yard_form($p, 'now', 'dine', $sit . "<button class='ghost' name='table' value='alone'>By yourself</button>", [], 'spots') . '</li>';
    } else {
        $rows .= "<li class='past'><b>You have eaten</b><p>They ring again at " . date('H:i', $y['dined'] + MCC_YARD_DINNER) . '.</p></li>';
    }
    $w = MCC_INSIDE_WORK;
    $most = max(1, intdiv((int)$p['sentence'] * $w['most'], 100));
    $take = min($most - (int)$p['off'], max(1, intdiv((int)$p['sentence'] * $w['percent'], 100)), $left - 1);
    $rows .= '<li' . ((int)$p['nerve'] < $w['nerve'] ? " class='past'" : '') . '><b>Do a shift in the laundry</b><p>' . ($take > 0 ? "Takes {$take} " . ($take === 1 ? 'minute' : 'minutes') . ' off' : 'It takes nothing more off') . ", and there are {$w['smokes']} smokes in the pockets.</p>"
        . ((int)$p['nerve'] < $w['nerve'] ? "<p class='quiet'>That takes {$w['nerve']} nerve.</p>" : yard_form($p, 'now', 'work', "<button class='ghost'>Do a shift, {$w['nerve']} nerve</button>")) . '</li>';
    return $out . "<ul class='waiting'>{$rows}</ul>";
}

/** Under everything on inside.php: the wing in full, and who else is in. */
function held_more(bool $short): string
{
    global $set;
    $n = (int)($set['jail_count'] ?? 0);
    return "<p class='row more'>" . ($short ? "<a class='btn ghost' href='inside.php?t=wing'>All of C wing: people, your cell, the trade, the way out</a>" : '') . "<a class='btn ghost' href='jail.php?who=all'>Who else is in the cells" . ($n > 1 ? " ({$n})" : '') . '</a></p>';
}

// ---- the ward

/** What this player carries that would get them out of a hospital bed sooner, the strongest last: stacks as bag_stack(), with ['off' => minutes]. */
function held_medicine(int $userid, int $left): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `v`.`inv_id`, `v`.`inv_qty`, `i`.*, `t`.`itmtypename` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                       WHERE `v`.`inv_userid` = ? AND `v`.`inv_qty` > 0 AND (`i`.`effect1` LIKE '%\"hospital\"%' OR `i`.`effect2` LIKE '%\"hospital\"%' OR `i`.`effect3` LIKE '%\"hospital\"%')", [$userid]) as $i) {
        $off = held_cures($i, $left);
        if ($off !== null) {
            $out[] = $i + ['off' => $off];
        }
    }
    usort($out, fn (array $a, array $b): int => $a['off'] <=> $b['off']);
    return $out;
}

/** The minutes that an item takes off a stay with $left to go, or null when it is not medicine. */
function held_cures(array $item, int $left = 100): ?float
{
    foreach (item_effects($item) as $e) {
        if ($e['stat'] === 'hospital' && !$e['up'] && $e['amount'] > 0) {
            return $e['percent'] ? round($left / 100 * $e['amount']) : $e['amount'];      // as item_use() does it
        }
    }
    return null;
}

/** Medicine that a shop in this city has on the shelf, the cheapest first: rows of an item with its shop. */
function held_chemist(int $city, int $most = 3): array
{
    global $db;
    $rows = $db->all("SELECT `i`.*, `t`.`itmtypename`, `s`.`shopID`, `s`.`shopNAME` FROM `shopitems` AS `l` INNER JOIN `shops` AS `s` ON `s`.`shopID` = `l`.`sitemSHOP` INNER JOIN `items` AS `i` ON `i`.`itmid` = `l`.`sitemITEMID` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                      WHERE `s`.`shopLOCATION` = ? AND `i`.`itmbuyable` = 1 AND (`i`.`effect1` LIKE '%\"hospital\"%' OR `i`.`effect2` LIKE '%\"hospital\"%' OR `i`.`effect3` LIKE '%\"hospital\"%') ORDER BY `i`.`itmbuyprice`, `i`.`itmid` LIMIT 12", [$city]);
    return array_slice(array_filter($rows, fn (array $i): bool => held_cures($i) !== null), 0, $most);
}

/** The bed on hospital.php: how long, who put them there, and what they have on them that would shorten it. */
function held_ward_html(array $ir): string
{
    global $db;
    $id = (int)$ir['userid'];
    $left = (int)$ir['hospital'];
    $why = reason_html((string)$ir['hospreason']);
    $by = preg_match('~u=(\d+)~', $why, $m) && (int)$m[1] !== $id ? $db->row('SELECT `userid`, `username`, `level` FROM `users` WHERE `userid` = ?', [(int)$m[1]]) : null;
    $out = "<section class='bedside'><div class='big-bed'>" . art_face_img($id, 96) . "<i></i><div class='clip'><b>{$left}</b><small>" . ($left === 1 ? 'minute' : 'minutes') . "</small></div></div><div class='told'>"
        . ($by !== null ? "<a class='who' href='viewuser.php?u={$by['userid']}'>" . art_face_img((int)$by['userid'], 58) . '<span><small>Who put you here</small><b>' . e($by['username']) . '</b><small>Level ' . number_format($by['level']) . '</small></span></a>' : '<h4>On your chart</h4>')
        . '<p>' . ($why !== '' ? $why : 'Nobody wrote down what happened.') . '</p>' . ($by !== null ? "<p class='quiet'>You can look at them from here. Anything else needs legs.</p>" : '') . '</div></section>';
    $rows = '';
    $have = held_medicine($id, $left);
    $token = $have ? request_csrf_code('medicine') : '';
    $first = true;
    foreach (array_slice($have, 0, 8) as $i) {
        $enough = $i['off'] >= $left;
        $rows .= '<li>' . item_icon($i, 48) . '<div><b>' . e($i['itmname']) . '</b><small>' . item_does($i) . '. You have ' . number_format($i['inv_qty']) . '.' . ($enough ? ' That would have you on your feet.' : '') . '</small></div>'
            . play_form('hospital.php', 'medicine', "<button aria-label='Use one: " . e($i['itmname']) . "'" . ($first ? '' : " class='ghost'") . '>Use one</button>', ['use' => (int)$i['inv_id']], '', $token) . '</li>';
        $first = false;
    }
    if ($rows !== '') {
        return $out . "<section class='tray'><h4>What you have on you</h4><ul>{$rows}</ul></section>";
    }
    foreach (held_chemist((int)$ir['location']) as $i) {
        $rows .= '<li>' . item_icon($i, 48) . '<div><b>' . e($i['itmname']) . '</b><small>' . item_does($i) . ". <a href='shops.php?shop={$i['shopID']}'>" . e($i['shopNAME']) . '</a></small></div><strong>' . money_formatter(market_buy_price($i, (int)$ir['location'], $id)) . '</strong></li>';
    }
    return $out . "<section class='tray'><h4>Nothing in your bag shortens it</h4><p class='quiet'>" . ($rows !== '' ? 'A shop will send it up. What you do not need today keeps for the next time.' : 'No shop in this city sells anything that would.') . "</p><ul>{$rows}</ul></section>";
}

/** Take one of something at the bedside. Only medicine, and only from a bed: a dose is not wasted on somebody who is up. */
function held_dose(int $userid, int $inv_id): string
{
    global $db;
    $item = bag_stack($userid, $inv_id);
    if ($item === null || held_cures($item) === null) {
        return play_outcome('info', 'It is not there', 'You may have used the last one already.');
    }
    $was = (int)$db->value('SELECT `hospital` FROM `users` WHERE `userid` = ?', [$userid], 0);
    if ($was <= 0) {
        return play_outcome('info', 'You are up already', 'Keep it for the next time.');
    }
    return item_use($userid, $inv_id);
}
