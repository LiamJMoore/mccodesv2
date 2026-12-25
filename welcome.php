<?php
declare(strict_types=1);
/**
 * LMCodes: company. Three doors for somebody new in town: a gang with room, somebody to ask, and the chat.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$new = kin_is_new($ir);
$gangs = (int)$ir['gang'] > 0 ? [] : kin_gangs(3, (int)$ir['level']);
$mentor = mentor_of($userid);
$mentors = $new && $mentor === null ? mentors_for($userid, 2) : [];
$lines = array_slice(chat_after('all', $userid, 0, 3), -3);

/** A doorway in a brick wall. Each of the three is a different kind of place. */
$door = function (string $kind): string {
    $d = match ($kind) {
        'gang' => "<path d='M30 40h120v130H30z' fill='#3A2A20'/><path d='M38 48h104v122H38z' fill='#5B4B33'/><path d='M38 62h104M38 76h104M38 90h104M38 104h104M38 118h104' stroke='#3F3322' stroke-width='3'/><path d='M38 130h104v40H38z' fill='#F2C75B'/><path d='M62 170v-22a9 9 0 0118 0v22zM98 170v-27a10 10 0 0120 0v27z' fill='#17110A'/><circle cx='71' cy='136' r='7' fill='#17110A'/><circle cx='108' cy='130' r='8' fill='#17110A'/>",
        'mentor' => "<path d='M22 52h136v118H22z' fill='#22342F'/><path d='M30 74h78v62H30z' fill='#F2C75B'/><path d='M16 52h148l-10 22H26z' fill='#8E2F2A'/><path d='M41 52l-4 22M66 52l-2 22M90 52v22M114 52l2 22M139 52l4 22' stroke='#E9DDBF' stroke-width='9'/><path d='M116 74h34v96h-34z' fill='#15211E'/><path d='M121 80h24v48h-24z' fill='#D8AE4B'/><path d='M44 136v-10a10 10 0 0120 0v10zM74 136v-14a10 10 0 0120 0v14z' fill='#17110A'/><circle cx='54' cy='110' r='7' fill='#17110A'/><circle cx='84' cy='104' r='7' fill='#17110A'/><path d='M66 128h7v8h-7z' fill='#F1EDE2'/><path d='M30 146h78v24H30z' fill='#1A2925'/>",
        default => "<path d='M34 30h112v140H34z' fill='#2B2735'/><path d='M50 54h80v24H50z' fill='#C5402F'/><path d='M62 72V60h9l3 3-3 3h-9 10l3 3-3 3zM84 72l6-12 6 12M86 68h8M105 72V60h9l3 3-3 3h-9M112 66l6 6' stroke='#F6E6C2' stroke-width='3' fill='none'/><path d='M58 86h64v84H58z' fill='#17131E'/><path d='M64 92h52v78H64z' fill='#E3A93A'/><path d='M74 170v-34a7 7 0 0114 0v34zM93 170v-28a7 7 0 0114 0v28z' fill='#17110A'/><circle cx='81' cy='122' r='7' fill='#17110A'/><circle cx='100' cy='128' r='7' fill='#17110A'/>",
    };
    return "<svg class='door' viewBox='0 0 180 184' aria-hidden='true'><path d='M0 6h180v164H0z' fill='#1F1C1D'/><path d='M0 26h180M0 46h180M0 66h180M0 86h180M0 106h180M0 126h180M0 146h180M20 6v20M100 6v20M60 26v20M165 26v20M12 46v20M172 66v20M8 86v20M168 106v20M14 126v20M170 146v24' stroke='#121011' stroke-width='2'/>{$d}<path d='M0 170h180v14H0z' fill='#0F0E10'/></svg>";
};

echo '<h3>Company</h3><p class="lede">' . ($new ? 'Nobody lasts long in this city alone, and nobody is checking whether you try. Three doors. Knock on any of them, or none.'
    : 'You know these doors by now. <a href="mentors.php">Stand behind one</a> for somebody new.') . '</p>';

// ---- a gang
echo "<section class='way'>{$door('gang')}<div><h4>" . ((int)$ir['gang'] > 0 ? 'Your gang' : 'A gang with room') . '</h4>';
if ((int)$ir['gang'] > 0) {
    echo '<p>You are in one. <a href="yourgang.php">Go and see them</a>, or <a href="chat.php?room=gang">say something in their room</a>.</p>';
} elseif ($gangs) {
    echo '<p>People to run with, a shared vault, and somebody who notices when you are in hospital. Ask to join, and an officer decides.</p><ul class="crews">';
    foreach ($gangs as $g) {
        echo "<li><div><b><a href='gangs.php?action=view&amp;ID={$g['id']}'>{$g['name']}</a></b>" . ($g['pitch'] !== '' ? "<p>{$g['pitch']}</p>" : '') . '<small>' . number_format($g['members']) . ($g['members'] === 1 ? ' member' : ' members') . ($g['active'] === null ? '. ' : ', ')
            . ($g['active'] === null ? '' : number_format($g['active']) . ' seen this week. ') . "{$g['where']}.</small></div><a class='btn ghost' href='gangs.php?action=apply&amp;ID={$g['id']}'>Ask to join</a></li>";
    }
    echo '</ul><p><a href="gangcentral.php">Every gang in town</a></p>';
} else {
    echo '<p>No gang has a place open just now. <a href="gangcentral.php">See who there is</a>, or <a href="creategang.php">start your own</a>.</p>';
}

// ---- a mentor
echo "</div></section><section class='way'>{$door('mentor')}<div><h4>" . ($mentor !== null ? 'Your mentor' : 'Somebody to ask') . '</h4>';
if ($mentor !== null) {
    echo "<ul class='people'>" . people_row(['userid' => $mentor['mentor']] + $mentor, people_status($mentor) . ' Level ' . number_format((int)$mentor['level']), "<a class='btn ghost' href='mentors.php'>How it is going</a>") . '</ul>';
} elseif ($mentors) {
    echo '<p>These have been here a while and said they would answer questions. When you get somewhere, you are both paid a little. Either of you can end it at any time.</p><ul class="people">';
    foreach ($mentors as $m) {
        echo people_row($m, ($m['words'] !== '' ? '<q>' . text_show($m['words']) . '</q><br />' : '') . people_status($m) . ' Level ' . number_format((int)$m['level']),
            talk_form('mentors.php', '<button class="ghost">Pick them</button>', ['do' => 'take', 'who' => $m['userid']]));
    }
    echo '</ul><p><a href="mentors.php">See everybody who offered</a></p>';
} elseif ($new) {
    echo '<p>Nobody has a free place at the moment. The chat is the next best thing, and <a href="mentors.php">this page</a> fills up again.</p>';
} else {
    echo '<p>Level ' . MCC_MENTOR_LEVEL . ' and up can take on somebody new. You are paid a little when they get somewhere. <a href="mentors.php">How mentoring works</a></p>';
}

// ---- the chat
echo "</div></section><section class='way'>{$door('chat')}<div><h4>The chat</h4>";
if ($lines) {
    echo '<p>What they were saying last.</p><ul class="said">';
    foreach ($lines as $m) {
        echo "<li><b><a href='viewuser.php?u={$m['userid']}'>" . e((string)$m['username']) . '</a></b> ' . text_show(text_cut($m['text'], 140)) . ' <small>' . talk_ago((int)$m['at']) . '</small></li>';
    }
    echo '</ul>';
} else {
    echo '<p>It is quiet. Somebody has to go first.' . (place_open('mate.php', $ir) ? ' Or talk to <a href="mate.php">a machine of your own</a>, which always answers.' : '') . '</p>';
}
echo '<p><a class="btn ghost" href="chat.php?room=all">Go in</a></p><small class="quiet">You can read without saying anything. Under each message there is a way to ignore whoever wrote it, or report it.</small></div></section>';
$h->endpage();
