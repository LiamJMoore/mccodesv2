<?php
declare(strict_types=1);
/**
 * LMCodes: night work. Take contracts under a working name, put one out, find out who wears a name, or look behind you.
 * The rules are in engine/mods/Nightwork.php and NightworkWall.php, the pictures and the pieces of this page in NightworkArt.php and NightworkView.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');

$userid = (int)$userid;
$said = '';
$ended = null;
$played = false;
$view = in_choice('v', ['hire', 'names', 'me'], '', $_GET);
$wall = in_int('n', 0, $_GET);
$who = in_int('who', 0, $_GET);
$no = fn (string $why): string => play_outcome('info', 'No', $why);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['name', 'take', 'watch', 'ask', 'strike', 'turn', 'finish', 'spare', 'drop', 'clean', 'hire', 'care', 'look', 'wire', 'say'], '', $_POST);
    $job = in_int('job', 0, $_POST);
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
    } elseif ($do === 'name') {
        $why = nw_put_on($userid, in_str('name', 40, '', $_POST), in_int('card', 0, $_POST), in_int('mark', 0, $_POST), in_int('deal', 0, $_POST));
        $said = $why !== null ? $no($why) : play_outcome('win', 'That is you, then', 'Do not answer to it in daylight.');
    } elseif ($do === 'take') {
        $why = nw_take($userid, in_int('slot', -1, $_POST), $job);
        $said = $why !== null ? $no($why) : '';
    } elseif ($do === 'watch') {
        [$s, $t] = array_map('intval', explode('-', in_str('at', 3, '', $_POST) . '-9'));
        $why = nw_watch($userid, $job, $s, $t);
        if ($why === null) {
            $w = nw_working($userid)['study']['w'];
            $said = [play_outcome('info', 'Nobody', 'Four cigarettes, and nobody you know. Not here, and not at this hour.'), play_outcome('info', 'Right place', 'The paper boy knows the face. They come here, but not at this hour.'), play_outcome('info', 'Right hour', 'They are out and about now, a tram conductor says. Only not here.'),
                play_outcome('win', 'There they are', 'The same door, the same time, the same hat. People are creatures of habit.')][end($w)[2]];
        } else {
            $said = $no($why);
        }
    } elseif ($do === 'ask') {
        $why = nw_ask($userid, $job);
        $said = $why !== null ? $no($why) : '';
    } elseif ($do === 'strike') {
        $why = nw_strike($userid, $job, in_str('way', 8, '', $_POST));
        $said = $why !== null ? $no($why) : '';
    } elseif (in_array($do, ['turn', 'finish', 'spare'], true)) {
        $was = in_int('turn', -1, $_POST);
        $r = $do === 'turn' ? nw_turn($userid, $job, $was, in_str('move', 8, '', $_POST), in_str('slot', 10, '', $_POST)) : nw_choose($userid, $job, $do === 'spare');
        if (is_string($r)) {
            $said = $no($r);
        } else {
            $played = $do === 'turn' && $r['bout']['turn'] === $was + 1;
            $ended = $r['ended'] > 0 ? $r : null;
        }
    } elseif ($do === 'drop') {
        $why = nw_drop($userid, $job);
        $said = $why !== null ? $no($why) : play_outcome('info', 'You hand it back', 'The broker says nothing. The broker writes something down.');
    } elseif ($do === 'clean') {
        $why = nw_clean($userid);
        $said = $why !== null ? $no($why) : play_outcome('win', 'Swept', 'Somebody with a mop has been in. There is one thing less to find.');
    } elseif ($do === 'hire') {
        $why = nw_hire($userid, $who = in_int('who', 0, $_POST), in_str('tier', 8, '', $_POST));
        $view = 'hire';
        $said = $why !== null ? $no($why) : play_outcome('win', 'The envelope is on the bar', 'Somebody will pick it up. You will hear, one way or the other, within three days.');
    } elseif ($do === 'care') {
        $view = 'me';
        $what = in_choice('what', ['route', 'guard', 'trap', 'buy'], '', $_POST);
        $why = nw_care($userid, $what, in_str('way', 8, '', $_POST));
        $said = $why !== null ? $no($why) : play_outcome('win', ...['route' => ['The long way round', 'Another street, another hour. Whatever they had written down about you is wrong now.'], 'guard' => ['Company', 'A man with a neck walks two steps behind you until this is over.'],
            'trap' => ['You leave a window open', 'If they come the way you think, they will find you awake.'], 'buy' => ['Called off', 'You paid more for nothing than somebody paid for something. You can take the stairs again.']][$what]);
    } elseif ($do === 'look' || $do === 'wire') {
        $wall = in_int('n', 0, $_POST);
        $r = nw_search($userid, $job, $do === 'wire');
        $said = is_string($r) ? $no($r) : play_outcome('win', $do === 'wire' ? 'A wire from the Agency' : 'Something was left', nw_clue_words((string)$r['kind'], (string)$r['val']));
    } elseif ($do === 'say') {
        $wall = in_int('n', 0, $_POST);
        $r = nw_say($userid, $wall, in_int('who', 0, $_POST));
        if (is_string($r)) {
            $said = $no($r);
        } elseif ($r['right']) {
            $said = play_outcome('jackpot', 'The bar goes quiet', 'You had it right. Somebody puts a glass down very slowly.', array_filter(['money' => $r['paid']]));
        } else {
            $said = play_outcome('lose', 'It is not them', e(resident_plain(fight_name($r['who']))) . ' laughs first, then everybody does. The round is on you: ' . money_formatter($r['stake']) . '.');
        }
    }
    player_refresh();
}

$me = nw_me($userid);
$danger = nw_danger($userid);
echo "<div class='nw'>{$said}";

if ($ended !== null) {
    // ---- the end of a job
    $name = nw_name($ended['name_id']);
    $u = $ended['target'] > 0 ? $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$ended['target']]) : null;
    $t = nw_target($ended, $u);
    if ($played) {
        echo nw_bout_view($ended, $name, $t, true);
    }
    echo nw_end_view($ended, $name, $t) . '</div>';
    $h->endpage();
    exit;
}

$job = $view === '' && $wall === 0 && $me['name'] !== null ? nw_working($userid) : null;
if ($job !== null && $job['state'] !== 'work') {
    // ---- in the middle of it
    $u = $job['target'] > 0 ? $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$job['target']]) : null;
    $t = nw_target($job, $u);
    echo nw_bout_view($job, $me['name'], $t, $played);
    if ($job['state'] === 'choose') {
        echo "<section class='nw-choose'><h4>{$t['name']} is on the ground, and is offering you a watch.</h4>" . talk_form('nightwork.php', "<button type='submit' name='do' value='finish'><b>Finish the job</b><small>" . money_formatter($job['price']) . ", and your name gains weight.</small></button><button type='submit' name='do' value='spare' class='ghost'><b>Let them go</b><small>"
            . money_formatter(intdiv($job['price'] * 6, 10)) . ' for saying it was done. Later they may be grateful, or they may talk.</small></button>', ['job' => $job['id']]) . '</section>';
    }
    echo '</div>';
    $h->endpage();
    exit;
}

if ($wall > 0) {
    // ---- one name
    $n = nw_name($wall);
    $n = $n !== null && ($n['state'] === 'gone' || ($n['jobs'] === 0 && $n['userid'] !== $userid && $n['state'] === 'on')) ? null : $n;      // nobody has heard of it, or there is nobody behind it any more
    echo nw_tabs('names', $danger !== null);
    if ($n === null) {
        echo talk_empty('cards', 'Nobody goes by that', "<a href='nightwork.php?v=names'>The names that people do go by</a>") . '</div>';
        $h->endpage();
        exit;
    }
    $mine = $n['userid'] === $userid && $n['state'] === 'on';
    $jobs = $mine || $n['state'] !== 'on' ? [] : $db->all("SELECT `j`.`id`, `j`.`target`, `j`.`figure`, `j`.`city`, `j`.`ended`, `j`.`state`, `u`.`username`, (SELECT COUNT(*) FROM `v4_nw_clues` AS `c` WHERE `c`.`job` = `j`.`id` AND `c`.`gone` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_nw_found` AS `f` WHERE `f`.`clue` = `c`.`id` AND `f`.`userid` = ?)) AS `more`
        FROM `v4_nw_jobs` AS `j` LEFT JOIN `users` AS `u` ON `u`.`userid` = `j`.`target` WHERE `j`.`name_id` = ? AND `j`.`state` IN ('done', 'spared', 'lost') ORDER BY `j`.`ended` DESC, `j`.`id` DESC LIMIT 12", [$userid, $wall]);
    echo nw_wall_view($n, $ir, nw_found($userid, $wall), $jobs, $me, $mine, hunter_rank($userid));
} elseif ($view === 'names') {
    // ---- every name there is
    echo nw_tabs('names', $danger !== null) . '<h3>The names</h3><p class="lede">People who do things for money do not sign them. They leave a card. Find what else they left, and you can put a face to it.</p>';
    $on = $db->all("SELECT `n`.`id`, `n`.`name`, `n`.`card`, `n`.`mark`, `n`.`rep`, `n`.`jobs`, `n`.`userid`, (SELECT COUNT(*) FROM `v4_nw_clues` AS `c` INNER JOIN `v4_nw_found` AS `f` ON `f`.`clue` = `c`.`id` AND `f`.`userid` = ? WHERE `c`.`name_id` = `n`.`id`) AS `known` FROM `v4_nw_names` AS `n` WHERE `n`.`state` = 'on' AND (`n`.`jobs` > 0 OR `n`.`userid` = ?) ORDER BY `n`.`rep` DESC, `n`.`id` LIMIT 40", [$userid, $userid]);
    echo "<ul class='nw-names'>";
    foreach ($on as $n) {
        $k = (int)$n['known'];
        echo "<li><a href='nightwork.php?n={$n['id']}'>" . nw_card($n['name'], (int)$n['card'], (int)$n['mark'], MCC_NW_RANKS[nw_rank((int)$n['rep'])][1]) . '<span>' . ((int)$n['userid'] === $userid ? 'This is you' : ((int)$n['jobs'] === 1 ? 'One job. ' : "{$n['jobs']} jobs. ") . ($k === 0 ? 'You know nothing yet' : ($k === 1 ? 'You know one thing' : "You know {$k} things"))) . '</span></a></li>';
    }
    echo '</ul>' . ($on ? '' : talk_empty('cards', 'Nobody, tonight', 'It does not last.'));
    $out = $db->all("SELECT * FROM `v4_nw_names` WHERE `state` = 'out' ORDER BY `out_at` DESC LIMIT 12");
    if ($out) {
        $by = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(',', array_map(fn (array $n): int => (int)$n['out_by'], $out)) . ')'), 'username', 'userid');
        echo "<h4>Not any more</h4><ul class='nw-gone'>";
        foreach ($out as $n) {
            foreach (json_decode($n['lineup'], true) ?: [] as $p) {
                if ((int)$p[0] === (int)$n['userid']) {
                    $f = nw_face($p);
                    echo "<li><a href='nightwork.php?n={$n['id']}'>" . person_svg($f['look'], "o{$n['id']}") . '<span><b>' . e($n['name']) . '</b> was ' . e(resident_plain($f['name'])) . '<small>Said by ' . e((string)($by[$n['out_by']] ?? 'somebody')) . ', ' . date('j F', (int)$n['out_at']) . '</small></span></a></li>';
                }
            }
        }
        echo '</ul>';
    }
    echo "<p class='nw-small'>" . MCC_NW_RIVALS . ' of the names in the city are worn by residents, whom the city plays. The rest are worn by players.</p>';
} elseif ($view === 'hire') {
    // ---- put a price on somebody
    echo nw_tabs('hire', $danger !== null) . '<h3>Hire somebody</h3>';
    $mine = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `client` = ? AND `state` IN ('open', 'work', 'bout') LIMIT 1", [$userid]));
    if ($mine !== null) {
        $u = $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$mine['target']]);
        $t = nw_target($mine, $u);
        $by = $mine['name_id'] > 0 ? nw_name($mine['name_id']) : null;
        echo "<section class='nw-file'><div class='nw-face'>{$t['pic']}</div><div><h4>{$t['name']}</h4><p>" . ($by === null ? 'The envelope is on the bar. If nobody has picked it up in half a day, a resident will.' : '<b>' . e($by['name']) . '</b> has it. You do not know who that is, and they do not know you.') . "</p><p class='nw-pay'><b>" . money_formatter($mine['held']) . '</b> held for ' . nw_until($mine['until']) . '. If nothing happens by then it comes back to you, less the fee.</p></div></section>';
    } elseif ((int)$ir['level'] < MCC_NW_LEVEL) {
        echo talk_empty('lock', 'Not yet', 'The broker looks over your shoulder for whoever sent you. Come back at level ' . MCC_NW_LEVEL . '.');
    } else {
        $q = in_str('q', 40, '', $_GET);
        $u = $who > 0 || $q !== '' ? $db->row('SELECT `userid`, `username`, `level`, `location`, `signedup`, `laston`, `user_level` FROM `users` WHERE ' . ($who > 0 ? '`userid` = ?' : '`username` = ? OR `username` = ? LIMIT 1'), $who > 0 ? [$who] : [$q, $q . ' ' . MCC_RESIDENT_MARK]) : null;
        echo "<p class='lede'>You say who. Somebody you never meet does the rest: they will be found at the kerb, and spend " . MCC_NW_STAY . " minutes in hospital. They will know which name did it. They will not know yours, unless it goes wrong.</p>"
            . "<form action='nightwork.php' method='get' class='nw-find'><input type='hidden' name='v' value='hire' /><label for='nw-q'>Who</label><input type='text' name='q' id='nw-q' maxlength='40' value='" . e($u['username'] ?? $q) . "' placeholder='Their name' /><button type='submit' class='ghost'>Find them</button></form>";
        if ($u === null && ($q !== '' || $who > 0)) {
            echo "<p class='nw-far'>" . ui_icon('alert', 20) . '<span>There is nobody by that name.</span></p>';
        } elseif ($u !== null) {
            $why = (int)$u['userid'] === $userid ? 'There are doctors for that.' : nw_out_of_reach($u, time());
            $t = nw_target(['target' => (int)$u['userid'], 'city' => (int)$u['location']], $u);
            echo "<section class='nw-file'><div class='nw-face'>{$t['pic']}</div><div><h4><a href='{$t['href']}'>{$t['name']}</a></h4><p>{$t['line']}</p>" . ($why !== null ? "<p class='nw-far'>" . ui_icon('alert', 20) . "<span>{$why}</span></p>" : '') . '</div></section>';
            if ($why === null) {
                $tiers = '';
                foreach (MCC_NW_PRICES as $k => [$n, $percent]) {
                    $p = nw_price((int)$u['level'], $percent);
                    $tiers .= "<label><input type='radio' name='tier' value='{$k}'" . ($k === 'firm' ? ' checked' : '') . " /><span><b>{$n}</b><em>" . money_formatter($p) . '</em><small>and ' . money_formatter((int)ceil($p * MCC_NW_FEE / 100)) . ' for the broker</small></span></label>';
                }
                echo talk_form('nightwork.php?v=hire', "<fieldset class='nw-tiers'><legend>What it is worth to you</legend>{$tiers}</fieldset><button type='submit' class='big'>Put it on the bar</button>", ['do' => 'hire', 'who' => $u['userid']]);
            }
        }
        echo "<ul class='nw-rules'><li>They are warned " . intdiv(MCC_NW_NOTICE, 3600) . ' hours before anything can happen, and may take care, or buy you out. Then you get the price back, but never the fee.</li><li>If they lay a trap and it works, the envelope is found, and your name is on it.</li><li>Nobody can be hired against newcomers, people who are away, or the same person twice in a week.</li></ul>';
    }
} elseif ($view === 'me') {
    // ---- the target's side
    echo nw_tabs('me', $danger !== null);
    if ($danger === null) {
        $last = $db->all("SELECT `j`.`state`, `j`.`ended`, `j`.`name_id`, `n`.`name`, `n`.`state` AS `is` FROM `v4_nw_jobs` AS `j` INNER JOIN `v4_nw_names` AS `n` ON `n`.`id` = `j`.`name_id` WHERE `j`.`target` = ? AND `j`.`state` IN ('done', 'lost') ORDER BY `j`.`ended` DESC LIMIT 5", [$userid]);
        echo "<div class='nw-hero'>" . nw_street('empty') . '<div><h3>Nobody there</h3><p>You stop, and nobody else does. If somebody is ever paid to find you, you will be told here ' . intdiv(MCC_NW_NOTICE, 3600) . ' hours before they can do anything about it.</p></div></div>';
        if ($last) {
            echo "<h4>Before now</h4><ul class='nw-places'>";
            foreach ($last as $r) {
                echo '<li><div><b>' . e($r['name']) . '</b><small>' . ($r['state'] === 'done' ? 'Put you in hospital' : 'Came for you, and went away worse') . ', ' . date('j F', (int)$r['ended']) . "</small></div><a class='btn ghost' href='nightwork.php?n={$r['name_id']}'>" . ($r['is'] === 'on' ? 'Find out who' : 'See who it was') . '</a></li>';
            }
            echo '</ul>';
        }
    } else {
        $safe = $danger['study']['safe'];
        $lv = (int)$ir['level'];
        $sure = (int)$danger['study']['seen'] > 0 || (int)$danger['study']['sent'] > 0;
        echo "<div class='nw-hero'>" . nw_street('wait') . '<div><h3>Somebody is there</h3><p>' . ($sure ? 'The same coat, twice, across the road from your door. Whoever it is has started to be careless.' : 'Somebody has been asking what time you get home.') . ' ' . ($danger['ready_at'] > time() ? 'They will not try anything for another ' . nw_until($danger['ready_at']) . '.' : 'It could be any time now, until ' . date('j F, H:i', $danger['until']) . '.') . '</p></div></div>'
            . '<p>If they get to you, you lose ' . MCC_NW_STAY . ' minutes in hospital and nothing else. You need not be here for any of this to work.</p>';
        $act = fn (string $what, string $title, string $line, string $button, string $done, string $more = ''): string => '<li><div><b>' . $title . "</b><small>{$line}</small></div>" . (isset($safe[$what]) ? "<p class='nw-done'>" . ui_icon('star', 18) . " {$done}</p>" : talk_form('nightwork.php?v=me', $more . "<button type='submit' class='ghost'>{$button}</button>", ['do' => 'care', 'what' => $what])) . '</li>';
        $ways = '';
        foreach (MCC_NW_WAYS as $k => [$n]) {
            $ways .= "<option value='{$k}'>{$n}</option>";
        }
        echo "<ul class='nw-care'>" . $act('route', 'Go home another way', 'Whatever they have seen so far is worth nothing.', max(1, (int)ceil((int)$ir['maxenergy'] / 10)) . ' energy', 'You have changed your ways')
            . $act('guard', 'Take somebody with you', 'A man with a neck. He makes you harder to put down.', money_formatter(nw_price($lv, 1.5)), 'He is two steps behind you')
            . $act('trap', 'Lay a trap', 'Guess how they will come. If you are right they walk into it, and the envelope they carry has a name on it.', 'Bait it, ' . money_formatter(nw_price($lv, 1)), 'Baited: ' . strtolower(MCC_NW_WAYS[$safe['trap'] ?? ''][0] ?? ''), "<select name='way' aria-label='How they will come'>{$ways}</select>")
            . $act('buy', 'Buy it back', 'The broker does not mind who pays. It is over, and you will not know who wanted it.', money_formatter(intdiv($danger['held'] * MCC_NW_BUYBACK, 100)), '') . '</ul>';
    }
} elseif ($me['name'] === null) {
    // ---- nobody yet
    echo nw_tabs('', $danger !== null) . "<div class='nw-hero'>" . nw_street('wait') . '<div><h3>Night work</h3><p>There are people in this city who would like other people to have an accident. They do not want to know who you are. They want a name to ask for.</p></div></div>';
    if ((int)$ir['level'] < MCC_NW_LEVEL) {
        echo talk_empty('lock', 'Not yet', 'The broker does not deal with children. Come back at level ' . MCC_NW_LEVEL . ". Until then you can <a href='nightwork.php?v=names'>find out who the others are</a>.");
    } elseif (nw_staff($userid)) {
        echo talk_empty('lock', 'Not with your other job', "Whoever looks after the city cannot also hide in it. You can still <a href='nightwork.php?v=names'>find out who the others are</a>.");
    } elseif ($me['name_at'] > time()) {
        echo talk_empty('eye', 'Everybody knows your face', 'You can go by another name in ' . nw_until($me['name_at']) . '. Nobody will connect the two, for a while.');
    } else {
        echo nw_name_form($userid, max(0, min(200, in_int('deal', 0, $_GET))));
    }
} elseif ($job !== null) {
    // ---- working on it
    $u = $job['target'] > 0 ? $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$job['target']]) : null;
    echo nw_tabs('', $danger !== null) . nw_job_view($job, $ir, nw_target($job, $u));
} else {
    // ---- the board
    $n = $me['name'];
    $rank = nw_rank($n['rep']);
    $next = MCC_NW_RANKS[$rank + 1] ?? null;
    $rest = $me['work_at'] > time();
    $last = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `name_id` = ? AND `killer` = ? AND `state` IN ('done', 'spared', 'lost') ORDER BY `ended` DESC, `id` DESC LIMIT 1", [$n['id'], $userid]));
    $out = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(EXISTS (SELECT 1 FROM `v4_nw_found` AS `f` WHERE `f`.`clue` = `c`.`id`)), 0) AS `found` FROM `v4_nw_clues` AS `c` WHERE `c`.`name_id` = ? AND `c`.`gone` = 0', [$n['id']]);
    echo nw_tabs('', $danger !== null) . "<div class='nw-top'>" . nw_card($n['name'], $n['card'], $n['mark']) . '<div><h3>' . MCC_NW_RANKS[$rank][1] . '</h3><p>' . ($n['jobs'] === 0 ? 'No jobs' : ($n['jobs'] === 1 ? 'One job' : number_format($n['jobs']) . ' jobs')) . ' under this name.' . ($rank > 0 ? ' The city pays you ' . $rank * MCC_NW_RANK_PAY . '% more for it.' : '') . '</p>'
        . ($next !== null ? "<div class='nw-bar' role='img' aria-label='{$n['rep']} of {$next[0]}'><i style='width:" . round(100 * ($n['rep'] - MCC_NW_RANKS[$rank][0]) / ($next[0] - MCC_NW_RANKS[$rank][0])) . "%'></i></div><small>{$n['rep']} of {$next[0]} to be &ldquo;" . strtolower($next[1]) . '&rdquo;</small>' : '')
        . '<p>' . ((int)$out['all'] === 0 ? 'You have left nothing behind yet' : 'You have left <b>' . ((int)$out['all'] === 1 ? 'one thing' : (int)$out['all'] . ' things') . '</b> behind, and ' . ((int)$out['found'] === 0 ? 'nobody has found any of it' : ((int)$out['found'] === 1 ? 'somebody has found one' : "people have found {$out['found']}"))) . ".</p><p class='nw-row'><a class='btn ghost' href='nightwork.php?n={$n['id']}'>See your own wall</a></p></div></div>";
    if ($last !== null && $last['ended'] > time() - 86400 && empty($last['study']['mop']) && (int)($last['study']['left'] ?? 0) > 0) {
        echo "<section class='nw-mop'><div><b>Somebody with a mop</b><small>Takes away one thing from last night, if nobody has found it yet.</small></div>" . talk_form('nightwork.php', "<button type='submit' class='ghost'>" . money_formatter(nw_price((int)$ir['level'], MCC_NW_CLEAN)) . '</button>', ['do' => 'clean']) . '</section>';
    }
    if ($rest) {
        echo "<p class='nw-far'>" . ui_icon('clock', 20) . '<span>You were out last night. You can take another envelope in ' . nw_until($me['work_at']) . '.</span></p>';
    }
    $had = array_map('intval', array_column($db->all('SELECT `slot` FROM `v4_nw_jobs` WHERE `killer` = ? AND `day` = ?', [$userid, date('Y-m-d')]), 'slot'));
    echo "<h4>On the bar tonight</h4><ul class='nw-board'>";
    foreach (nw_board($userid) as $slot => $b) {
        $t = nw_target(['target' => 0, 'figure' => $b['figure']], null);
        echo "<li><div class='nw-face'>{$t['pic']}</div><div><b>{$t['name']}</b><small>{$t['line']}</small><small>" . ['Walks alone, most nights.', 'Has been careful lately.', 'Expects somebody. Perhaps you.'][$b['grade']] . "</small></div><div class='nw-take'><em>" . money_formatter(nw_price((int)$ir['level'], $b['percent'], $rank)) . '</em>'
            . (in_array($slot, $had, true) ? '<small>You have had this one</small>' : ($rest ? '' : talk_form('nightwork.php', "<button type='submit' aria-label='Take the envelope for {$t['name']}'>Take it</button>", ['do' => 'take', 'slot' => $slot]))) . '</div></li>';
    }
    echo '</ul>';
    $open = $db->all("SELECT `j`.*, `u`.`username`, `u`.`level`, `u`.`location` FROM `v4_nw_jobs` AS `j` INNER JOIN `users` AS `u` ON `u`.`userid` = `j`.`target` WHERE `j`.`state` = 'open' AND `j`.`client` <> ? AND `j`.`target` <> ? AND (`u`.`gang` = 0 OR `u`.`gang` <> ?) ORDER BY `j`.`id` LIMIT 8", [$userid, $userid, (int)$ir['gang']]);
    if ($open) {
        echo "<h4>Paid for by somebody</h4><p>Real people, with real friends. They are warned, and you wait " . intdiv(MCC_NW_NOTICE, 3600) . " hours before you can go in.</p><ul class='nw-board'>";
        foreach ($open as $r) {
            $t = nw_target(['target' => (int)$r['target'], 'city' => (int)$r['location']], $r);
            echo "<li><div class='nw-face'>{$t['pic']}</div><div><b><a href='{$t['href']}'>{$t['name']}</a></b><small>{$t['line']}</small></div><div class='nw-take'><em>" . money_formatter((int)$r['price']) . '</em>' . ($rest ? '' : talk_form('nightwork.php', "<button type='submit' aria-label='Take the envelope for {$t['name']}'>Take it</button>", ['do' => 'take', 'job' => (int)$r['id'], 'slot' => -1])) . '</div></li>';
        }
        echo '</ul>';
    }
}
echo '</div>';
$h->endpage();
