<?php
declare(strict_types=1);
/**
 * LMCodes: staff, accounts that look as if one person plays them (engine/mods/Accounts.php). It shows its reasons
 * and leaves the deciding to people.
 */
global $db, $userid, $h;
require_once('sglobals.php');
staff_need('manage_punishments');

$said = '';
if (staff_sent('staff_accounts', $said)) {
    $do  = in_choice('do', ['note', 'household', 'end'], '', $_POST);
    $ids = accounts_named(in_str('who', 500, '', $_POST));
    if ($do === 'note') {
        $why  = accounts_note($ids, (int)$userid, in_str('text', 2000, '', $_POST));
        $said = $why !== null ? staff_error($why) : play_outcome('win', 'Note kept', 'Staff see it whenever any of these accounts comes up.');
        if ($why === null) {
            staff_log('Left a note on accounts ' . implode(', ', $ids));
        }
    } elseif ($do === 'household') {
        $why  = household_make($ids, (int)$userid, in_str('text', 1000, '', $_POST));
        $said = $why !== null ? staff_error($why) : play_outcome('win', 'Marked as a household', 'These accounts will not be put together again on each other\'s account. You can undo it under Households.');
        if ($why === null) {
            staff_log('Marked accounts ' . implode(', ', $ids) . ' as a household');
        }
    } elseif ($do === 'end') {
        $ids  = household_end(in_int('house', 0, $_POST));
        $said = $ids === null ? staff_error('That household is already undone.') : play_outcome('win', 'Household undone', 'Those accounts will be looked at like any others.');
        if ($ids !== null) {
            staff_log('Undid the household of accounts ' . implode(', ', $ids));
        }
    } else {
        $said = staff_error('Choose what to do.');
    }
}

$tab   = in_choice('tab', ['groups', 'households'], 'groups', $_GET);
$token = request_csrf_code('staff_accounts');
$tabs  = '<nav class="tabs">';
foreach (['groups' => 'To look at', 'households' => 'Households'] as $k => $words) {
    $tabs .= "<a href='staff_accounts.php" . ($k === 'groups' ? '' : "?tab={$k}") . "'" . ($tab === $k ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
}
$tabs .= "<a href='staff_tables.php'>Card tables</a></nav>";

if ($tab === 'households') {
    $rows = [];
    foreach (households() as $id => $x) {
        $names = [];
        foreach ($x['who'] as $who => $name) {
            $names[] = staff_who($who, $name);
        }
        $rows[] = [implode('<br />', $names), typed_show($x['why']), staff_who($x['made_by'], $x['username']) . '<br /><small>' . date('j M Y', (int)$x['at']) . '</small>',
            staff_button('staff_accounts.php?tab=households', 'staff_accounts', 'Undo', ['do' => 'end', 'house' => $id], 'ghost', $token)];
    }
    echo staff_page_head('Shared accounts', 'People known to share a home. They are not put together again, but somebody new who joins them is.') . $said . $tabs
        . staff_table(['Accounts', 'How we know', 'Marked by', ''], $rows, 'Nobody has been marked as a household.');
    $h->endpage();
    exit;
}

$groups = accounts_groups();
$shown  = array_slice($groups, 0, MCC_ACCT_SHOWN);
$all    = array_merge([], ...array_map(fn (array $g): array => array_keys($g['who']), $shown));
$notes  = [];
foreach (accounts_notes(array_values(array_unique($all))) as $n) {
    $notes[(int)$n['on']][(int)$n['id']] = $n;
}
echo staff_page_head('Shared accounts', 'Accounts that share devices, addresses or one-way gifts. None of it proves anything: families, flatmates and libraries look like this too. The game does nothing about it by itself.')
    . $said . $tabs;
if (!$groups) {
    echo "<p class='quiet'>Nothing stands out in the last " . MCC_ACCT_DAYS . ' days.</p>';
}
foreach ($shown as $g) {
    $ids  = array_keys($g['who']);
    $list = implode(',', $ids);
    $level = ['Strong' => 3, 'Fair' => 2, 'Weak' => 1][$g['strength']];
    echo "<article class='ac'><header><h4>" . implode(', ', array_map(fn (array $w): string => staff_text($w['username']), $g['who'])) . "</h4><p class='ac-weight w{$level}'><i></i><i></i><i></i><b>{$g['strength']} evidence</b></p></header><div class='ac-in'><ul class='ac-who'>";
    foreach ($g['who'] as $id => $w) {
        echo '<li>' . art_face_img($id, 44) . '<div>' . staff_who($id, $w['username']) . '<small>Level ' . (int)$w['level'] . ', joined ' . date('j M Y', (int)$w['signedup']) . ((int)$w['fedjail'] > 0 ? ', in federal jail' : '') . '</small>'
            . ((int)$w['laston'] > 0 ? '<small>Seen ' . health_ago(time() - (int)$w['laston']) . '</small>' : '') . (staff_can(['administrator', 'manage_users']) ? "<a href='staff_ledger.php?u={$id}'>Ledger</a>" : '') . '</div></li>';
    }
    echo "</ul><div class='ac-why'>";
    foreach (array_slice($g['pairs'], 0, 12, true) as $key => $p) {
        [$a, $b] = array_map('intval', explode('-', $key));
        if (count($ids) > 2) {
            echo '<h5>' . staff_text($g['who'][$a]['username']) . ' and ' . staff_text($g['who'][$b]['username']) . '</h5>';
        }
        echo '<ul>';
        $far = staff_private($a) || staff_private($b);
        foreach ($p['why'] as $why) {
            if ($far && preg_match('/\baddress\b|^Both signed up from/', $why) === 1) {
                echo '<li>Private</li>';                 // it would give away the address of staff above whoever is looking
                continue;
            }
            // the reasons say who by number, so that nothing a player typed is ever inside them
            echo '<li>' . preg_replace_callback('/\[(\d+)\]/', fn (array $m): string => staff_text($g['who'][(int)$m[1]]['username'] ?? $m[1]), e($why)) . '</li>';
        }
        foreach ($p['but'] as $but) {
            echo "<li class='but'>But: " . lcfirst(e($but)) . '</li>';
        }
        echo '</ul>';
    }
    if (count($g['pairs']) > 12) {
        echo "<p class='quiet'>And " . (count($g['pairs']) - 12) . ' more pairs like these.</p>';
    }
    $said_of = [];
    foreach ($ids as $id) {
        $said_of += $notes[$id] ?? [];
    }
    ksort($said_of);
    foreach ($said_of as $n) {
        echo "<blockquote class='ac-note'>" . typed_show($n['text']) . '<footer>' . staff_text($n['username'] ?? 'Somebody') . ', ' . date('j M Y', (int)$n['at']) . '</footer></blockquote>';
    }
    echo "</div></div><details class='ac-do'><summary>Leave a note, or mark them as a household</summary><div>";
    if (count($ids) > 40) {
        echo "<p class='quiet'>There are too many accounts here to mark together.</p>";
    } else {
        echo staff_form('staff_accounts.php', 'staff_accounts', staff_field('Note', 'text', '', 'textarea', 'Only staff see it.'), 'Keep the note', ['do' => 'note', 'who' => $list], 'ac-form', $token)
            . staff_form('staff_accounts.php', 'staff_accounts', staff_field('How you know they share a home', 'text', '', 'textarea', 'Such as "two sisters, wrote in on ticket 41". They are not put together again.'), 'Mark as a household', ['do' => 'household', 'who' => $list], 'ac-form', $token);
    }
    echo '</div></details></article>';
}
if (count($groups) > MCC_ACCT_SHOWN) {
    echo "<p class='quiet'>The strongest " . MCC_ACCT_SHOWN . ' of ' . number_format(count($groups)) . ' are shown.</p>';
}
echo "<details class='ac-how'><summary>How this is worked out</summary><ul><li>It looks back " . MCC_ACCT_DAYS . " days. A device is known by a random number in a cookie. Only its fingerprint is kept, and it is cleared when nobody has used it for " . MCC_ACCT_DAYS . ' days.</li>
    <li>An address or device used by more than ' . MCC_ACCT_CROWD . ' accounts is left out: that is a phone company or a school, not a person. More than ' . MCC_ACCT_BUSY . ' and it counts for half.</li>
    <li>Gifts count from ' . MCC_ACCT_GIFTS . ' of them one way with next to nothing coming back. Being in one gang, or married in the game, counts against it.</li>
    <li>Strong evidence is at least two of these together. One shared address alone is always weak.</li></ul></details>';
$h->endpage();
