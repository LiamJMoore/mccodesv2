<?php
declare(strict_types=1);

/**
 * LMCodes: the black list, which is the one way to be left alone. Free, for everybody, from any profile, letter or line of chat.
 *
 * WHAT IT STOPS is everything somebody can send you: talk_blocks() (engine/mods/Talk.php) is asked by letters, money, things, presents
 * from the market and the tailor, proposals, deals and challenges, and the chat and the forum keep their words from you. Whoever is on
 * it is not told; what they send is not taken, and nothing leaves their pocket.
 * WHAT IT DOES NOT STOP is being attacked, a price on your head, or a war. The page says so.
 *
 * The rows are the old `blacklist` table, through contact_add() and contact_remove(). A member's list is longer and has room for notes;
 * notes written while somebody was a member are kept and shown afterwards, and only writing them is for members.
 */

function block_most(int $userid): int
{
    global $db;
    return MCC_BLOCK_MAX[(int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$userid], 0) > 0 ? 1 : 0];
}

/** What was on its way between the two when one blocked the other: a proposal goes back with its ring, a deal is called off. */
function block_after(int $userid, int $who): void
{
    marriage_unpropose($userid, $who);
    deal_block($userid, $who);
    follow_part($userid, $who);
}

/** Block or unblock somebody from their profile. Returns the outcome to show. */
function block_switch(int $userid, array $them, bool $on): string
{
    global $db;
    $id = (int)$them['userid'];
    $name = e((string)$them['username']);
    if (!$on) {
        $entry = (int)$db->value('SELECT `bl_ID` FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ?', [$userid, $id], 0);
        return $entry > 0 && contact_remove('enemies', $userid, $entry) ? play_outcome('info', 'Off your black list', "{$name} can write to you again.") : play_outcome('info', 'Nothing changed', "{$name} was not on it.");
    }
    if (resident_named((string)$them['username'])) {
        return play_outcome('info', 'No need', 'Nobody is there to write to you.');
    }
    $why = contact_add('enemies', $userid, $id);
    return $why === null || str_contains($why, 'already') ? play_outcome('info', "{$name} is blocked", 'Nothing they send will reach you, and they are not told. Undo it here, or on your <a href=\'blacklist.php\'>black list</a>.') : play_outcome('info', 'Nothing changed', e($why));
}

/** The black list: a door with a chain on it, and the names of who it stays shut to. */
function block_page(array $ir): void
{
    $userid = (int)$ir['userid'];
    $member = (int)$ir['donatordays'] > 0;
    $said = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = in_choice('do', ['add', 'remove', 'note'], '', $_POST);
        $entry = in_int('entry', 0, $_POST);
        if (!verify_csrf_code('list_enemies', in_str('verf', 64, '', $_POST)) || $do === '') {
            $said = play_expired();
        } elseif ($do === 'add') {
            $who = player_find(in_str('who', 40, '', $_POST));
            $why = $who === null ? 'There is no such player.' : contact_add('enemies', $userid, (int)$who['userid'], $member ? in_str('comment', 1000, '', $_POST) : '');
            $said = $why === null ? play_outcome('info', e((string)$who['username']) . ' is blocked', 'Nothing they send will reach you, and they are not told.') : play_outcome('info', 'Not added', e($why));
        } elseif ($do === 'remove') {
            $said = contact_remove('enemies', $userid, $entry) ? play_outcome('info', 'Off the list', 'They can write to you again.') : play_outcome('info', 'Not there', 'That name is not on your list.');
        } else {
            $said = !$member ? play_outcome('info', 'Not written', "Writing notes here is for <a href='store.php#members'>members</a>. The list itself is everybody's.")
                : (contact_note('enemies', $userid, $entry, in_str('comment', 1000, '', $_POST)) ? play_outcome('info', 'Noted', 'Only you read it.') : play_outcome('info', 'Not there', 'That name is not on your list.'));
        }
    }
    $token = request_csrf_code('list_enemies');
    $rows = contact_rows('enemies', $userid);
    people_prime(array_column($rows, 'userid'));
    $prefill = in_int('ID', 0, $_GET);
    $most = MCC_BLOCK_MAX[$member ? 1 : 0];
    echo '<h3>Black List</h3>' . people_tabs('blacklist.php') . "{$said}<section class='door'>" . block_door() . "<div><p class='door-say'>Whoever is on this list cannot reach you.</p><p>They are not told. It is free, and it holds until you undo it.</p>"
        . play_form('blacklist.php', 'list_enemies', "<label for='who'>Block somebody<input type='text' id='who' name='who' required maxlength='40' autocomplete='off' placeholder='Name or number' value='" . ($prefill ?: '') . "' /></label>"
            . ($member ? "<label for='comment' class='wide'>What they did (only you read it)<input type='text' id='comment' name='comment' maxlength='255' /></label>" : '') . '<button>Block</button>', ['do' => 'add'], '', $token) . '</div></section>';
    echo "<div class='what'><section><h4>It stops</h4><p>Letters, money and things. Presents, proposals and deals. Challenges to race, to roll dice or to play. Their comments, and their words in the chat. In the forum they are folded away.</p></section>"
        . "<section><h4>It does not stop</h4><p>Being attacked, a price on your head, or a war. A list is not a shield. If somebody breaks the rules, <a href='preport.php'>tell the staff</a> as well.</p></section></div>";
    if (!$rows) {
        echo "<p class='none-yet'><b>Nobody is on it.</b> There is a Block button on every profile, and beside every letter and line of chat.</p>";
        return;
    }
    echo '<h4>' . number_format(count($rows)) . (count($rows) === 1 ? ' name' : ' names') . " <small>There is room for {$most}." . ($member ? '' : " A member has room for " . MCC_BLOCK_MAX[1] . ', and for notes.') . '</small></h4>' . real_list($rows, function (array $r) use ($member, $token): string {
        $id = (int)$r['userid'];
        $note = (string)$r['comment'];
        $words = $note === '' ? "<span class='none'>Write a note</span>" : e($note);
        return "<li class='" . (real_person($r) ? 'real' : 'npc') . "'><a class='pic' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 52) . "</a><div class='who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . "</a></b><small>Level {$r['level']}, ID {$id}</small></div>"
            . ($member ? "<details class='note' id='note{$r['entry']}'><summary>{$words}</summary>" . play_form('blacklist.php', 'list_enemies', "<input type='text' name='comment' maxlength='255' value='" . e($note) . "' aria-label='What they did' /><button class='ghost'>Save</button>", ['do' => 'note', 'entry' => $r['entry']], '', $token) . '</details>' : "<p class='note'>" . e($note) . '</p>')
            . "<div class='acts'>" . play_form('blacklist.php', 'list_enemies', "<button class='ghost'>Unblock</button>", ['do' => 'remove', 'entry' => $r['entry']], '', $token) . '</div></li>';
    }, "<ul class='of-enemies'>");
}

/** A front door from the inside: the chain on, the letter box screwed shut, and light under it. */
function block_door(): string
{
    return "<svg viewBox='0 0 180 230' width='180' height='230' aria-hidden='true'><path fill='#0E0E10' d='M0 0h180v230H0z'/><path fill='#2A2A2E' d='M14 8h152v216H14z'/><path fill='#4B2420' d='M24 18h132v206H24z'/><path fill='#3A1A17' d='M38 32h46v62H38zM96 32h46v62H96zM38 142h46v68H38zM96 142h46v68H96z'/><path fill='#5E302A' d='M38 32h46v4H38zM96 32h46v4H96zM38 142h46v4H38zM96 142h46v4H96z'/>"
        . "<path fill='#B98A22' d='M58 110h64v18H58z'/><path fill='#6F5320' d='M64 116h52v6H64z'/><path stroke='#181204' stroke-width='2.5' d='M61 112l8 14M69 112l-8 14M111 112l8 14M119 112l-8 14'/><circle cx='90' cy='62' r='6' fill='#B98A22'/><circle cx='90' cy='62' r='3' fill='#0E0E10'/>"
        . "<path fill='#8E8878' d='M20 100h9v26h-9z'/><path fill='none' stroke='#C9C3B3' stroke-width='3.5' stroke-linecap='round' stroke-dasharray='7 5' d='M26 104c14 22 34 20 46 -8'/><circle cx='136' cy='122' r='7' fill='#E3B53A'/><path fill='#E3B53A' d='M24 221h132v3H24z'/></svg>";
}
