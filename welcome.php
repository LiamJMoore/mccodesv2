<?php
declare(strict_types=1);
/**
 * LMCodes: company. Four doors for somebody new in town, each with one name on it: somebody to meet, a gang, a post in a company and a
 * fight they can take. Then the chat. Who stands behind each is worked out in engine/mods/FirstFaces.php.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$new = kin_is_new($ir);
$has = faces_facts($ir);
$mentor = $has['mentor'] ? mentor_of($userid) : null;
$meet = $mentor === null ? faces_meet($ir) : null;
$gang = (int)$ir['gang'] > 0 || $has['letter'] !== null ? null : faces_gang($ir);
$post = $has['post'] !== null || $has['ask'] !== null ? null : faces_post($ir);
$foe = faces_fight($ir, (int)($meet['userid'] ?? 0));
$lines = array_slice(chat_after('all', $userid, 0, 3), -3);
$held = (int)$ir['hospital'] > 0 || (int)$ir['jail'] > 0;
if (($meet['as'] ?? '') === 'resident') {
    $GLOBALS['mcc_people'][(int)$meet['userid']] = '';            // residents and the tent's fighters have bought no colours: only people are asked about
}
if ($foe !== null) {
    $GLOBALS['mcc_people'][(int)$foe['userid']] = '';
}

/** A doorway in a brick wall. Each of them is a different kind of place. */
$door = function (string $kind): string {
    $d = match ($kind) {
        'gang' => "<path d='M30 40h120v130H30z' fill='#3A2A20'/><path d='M38 48h104v122H38z' fill='#5B4B33'/><path d='M38 62h104M38 76h104M38 90h104M38 104h104M38 118h104' stroke='#3F3322' stroke-width='3'/><path d='M38 130h104v40H38z' fill='#F2C75B'/><path d='M62 170v-22a9 9 0 0118 0v22zM98 170v-27a10 10 0 0120 0v27z' fill='#17110A'/><circle cx='71' cy='136' r='7' fill='#17110A'/><circle cx='108' cy='130' r='8' fill='#17110A'/>",
        'mentor' => "<path d='M22 52h136v118H22z' fill='#22342F'/><path d='M30 74h78v62H30z' fill='#F2C75B'/><path d='M16 52h148l-10 22H26z' fill='#8E2F2A'/><path d='M41 52l-4 22M66 52l-2 22M90 52v22M114 52l2 22M139 52l4 22' stroke='#E9DDBF' stroke-width='9'/><path d='M116 74h34v96h-34z' fill='#15211E'/><path d='M121 80h24v48h-24z' fill='#D8AE4B'/><path d='M44 136v-10a10 10 0 0120 0v10zM74 136v-14a10 10 0 0120 0v14z' fill='#17110A'/><circle cx='54' cy='110' r='7' fill='#17110A'/><circle cx='84' cy='104' r='7' fill='#17110A'/><path d='M66 128h7v8h-7z' fill='#F1EDE2'/><path d='M30 146h78v24H30z' fill='#1A2925'/>",
        'post' => "<path d='M20 44h140v126H20z' fill='#4A4037'/><path d='M14 38h152v10H14z' fill='#6A5B4A'/><path d='M34 56h112v20H34z' fill='#1D3A44'/><path d='M44 66h92' stroke='#E9DDBF' stroke-width='6' stroke-dasharray='15 5 9 5'/><path d='M34 88h64v50H34z' fill='#F2C75B'/><path d='M66 88v50M34 112h64' stroke='#4A4037' stroke-width='4'/><path d='M70 116h24v18H70z' fill='#F1EDE2'/><path d='M74 122h16M74 128h10' stroke='#17110A' stroke-width='2'/><path d='M110 88h36v82h-36z' fill='#17110A'/><path d='M115 93h26v77h-26z' fill='#E3A93A'/><path d='M120 170v-34a8 8 0 0116 0v34z' fill='#17110A'/><circle cx='128' cy='122' r='7' fill='#17110A'/><path d='M117 118h22v-3h-5v-6h-12v6h-5z' fill='#17110A'/><path d='M134 150h11v10h-11z' fill='#8E2F2A'/>",
        'fight' => "<path d='M22 170V84l68-52 68 52v86z' fill='#7E2B27'/><path d='M90 32L60 55v115h60V55z' fill='#D9CBA9'/><path d='M22 84l68-52 68 52-8 10-60-44-60 44z' fill='#A53B32'/><path d='M90 32V14' stroke='#6A5B4A' stroke-width='3'/><path d='M91 14l20 6-20 7z' fill='#F2C75B'/><path d='M50 170c4-34 18-56 40-68 22 12 36 34 40 68z' fill='#17110A'/><path d='M58 170c4-28 14-46 32-57 18 11 28 29 32 57z' fill='#E3A93A'/><path d='M58 158h64M61 144h58' stroke='#8E2F2A' stroke-width='3'/><path d='M66 170l5-20-2-8 12-3 7-8 3 4-8 9-2 12 5 14h-7l-4-9-3 9zM114 170l-5-20 2-8-12-3-6-5-2 4 7 7 2 12-5 13h7l4-9 3 9z' fill='#17110A'/><circle cx='74' cy='133' r='6' fill='#17110A'/><circle cx='106' cy='133' r='6' fill='#17110A'/>",
        default => "<path d='M34 30h112v140H34z' fill='#2B2735'/><path d='M50 54h80v24H50z' fill='#C5402F'/><path d='M62 72V60h9l3 3-3 3h-9 10l3 3-3 3zM84 72l6-12 6 12M86 68h8M105 72V60h9l3 3-3 3h-9M112 66l6 6' stroke='#F6E6C2' stroke-width='3' fill='none'/><path d='M58 86h64v84H58z' fill='#17131E'/><path d='M64 92h52v78H64z' fill='#E3A93A'/><path d='M74 170v-34a7 7 0 0114 0v34zM93 170v-28a7 7 0 0114 0v28z' fill='#17110A'/><circle cx='81' cy='122' r='7' fill='#17110A'/><circle cx='100' cy='128' r='7' fill='#17110A'/>",
    };
    return "<svg class='door' viewBox='0 0 180 184' aria-hidden='true'><path d='M0 6h180v164H0z' fill='#1F1C1D'/><path d='M0 26h180M0 46h180M0 66h180M0 86h180M0 106h180M0 126h180M0 146h180M20 6v20M100 6v20M60 26v20M165 26v20M12 46v20M172 66v20M8 86v20M168 106v20M14 126v20M170 146v24' stroke='#121011' stroke-width='2'/>{$d}<path d='M0 170h180v14H0z' fill='#0F0E10'/></svg>";
};

/** One door: the place, what it is, and what is inside. */
$way = fn (string $at, string $picture, string $title, string $html): string => "<section class='way' id='{$at}'>{$door($picture)}<div><h4>{$title}</h4>{$html}</div></section>";
$one = fn (string $name, string $words, string $right): string => "<ul class='crews'><li><div><b>{$name}</b><small>{$words}</small></div>{$right}</li></ul>";
$more = fn (string $href, string $words): string => "<p class='more'><a href='{$href}'>{$words}</a></p>";

echo '<h3>Company</h3><p class="lede">' . ($new ? 'Nobody lasts long in this city alone. Here are a few doors, with a name on most of them. Knock on any, or none.'
    : 'You know these doors by now. <a href="mentors.php">Stand behind one</a> for somebody new.') . '</p>';

echo $three = among_first_html($ir);                 // three who live here, and have something on their mind (engine/mods/AmongFirst.php)

// ---- somebody to meet
if ($mentor !== null) {
    echo $way('meet', 'mentor', 'Your mentor', "<ul class='people'>" . people_row(['userid' => $mentor['mentor'], 'user_level' => 1] + $mentor, people_status($mentor) . ' Level ' . number_format((int)$mentor['level']), "<a class='btn ghost' href='mentors.php'>How it is going</a>") . '</ul>');
} elseif ($meet !== null && ($three === '' || $meet['as'] !== 'resident')) {         // three residents are enough on one page
    $who = (int)$meet['userid'];
    $level = 'Level ' . number_format((int)$meet['level']);
    $on = (int)$meet['laston'] > time() - MCC_ONLINE_SECONDS;
    echo $way('meet', 'mentor', 'Somebody to meet', match ($meet['as']) {
        'mentor' => "<p>They said they would answer questions, and you are both paid a little when you get somewhere.</p><ul class='people'>" . people_row($meet, ($meet['words'] !== '' ? '<q>' . text_show($meet['words']) . '</q><br />' : '') . people_status($meet) . ' ' . $level,
            talk_form('mentors.php', '<button class="ghost">Pick them</button>', ['do' => 'take', 'who' => $who])) . '</ul>' . $more('mentors.php', 'Everybody who offered'),
        'player' => '<p>' . ($on ? 'A person like you, and here now.' : 'A person like you, here ' . talk_ago((int)$meet['laston']) . '.') . " A hello costs nothing.</p><ul class='people'>" . people_row($meet, people_status($meet) . ' ' . $level, "<a class='btn ghost' href='mailbox.php?with={$who}'>Say hello</a>") . '</ul>'
            . $more('usersonline.php', 'Who else is here'),
        'known' => "<p>You have written to everybody who was here lately.</p><ul class='people'>" . people_row($meet, people_status($meet) . ' ' . $level, "<a class='btn ghost' href='mailbox.php?with={$who}'>Your letters</a>") . '</ul>' . $more('usersonline.php', 'Who else is here'),
        default => "<p>They have a small job going, and pay when it is done. One a day.</p><ul class='people'>" . people_row($meet, $level, "<a class='btn ghost' href='residents.php#work'>Hear them out</a>") . '</ul>' . $more('residents.php', 'The other residents'),
    });
}

// ---- a gang
echo $way('gang', 'gang', (int)$ir['gang'] > 0 ? 'Your gang' : 'A gang', match (true) {
    (int)$ir['gang'] > 0 => '<p>You are in one. <a href="yourgang.php">Go and see them</a>, or <a href="chat.php?room=gang">say something in their room</a>.</p>',
    $has['letter'] !== null => "<p>You have asked <a href='gangs.php?action=view&amp;ID={$has['letter'][0]}'>{$has['letter'][1]}</a>, and will hear what they decide.</p>" . $more('gangcentral.php?view=letters', 'Your letters'),
    $gang !== null => '<p>People to run with, and somebody who notices when you are in hospital.</p>' . $one("<a href='gangs.php?action=view&amp;ID={$gang['id']}'>{$gang['name']}</a>", ($gang['pitch'] !== '' ? "<span>{$gang['pitch']}</span> " : '') . number_format($gang['members']) . ($gang['members'] === 1 ? ' member. ' : ' members. ')
        . ($gang['active'] === null ? '' : number_format($gang['active']) . ' seen this week. ') . "{$gang['where']}.", "<a class='btn ghost' href='gangs.php?action=apply&amp;ID={$gang['id']}'>Ask to join</a>") . $more('gangcentral.php', 'Every gang in town'),
    default => '<p>No gang has a place open to you today. Somebody has to start one.</p>' . $more('gangcentral.php', 'See who there is') . $more('creategang.php', 'Start your own'),
});

// ---- a post
echo $way('post', 'post', $has['post'] !== null ? 'Your post' : 'A post', match (true) {
    $has['post'] !== null => "<p>You work at {$has['post']}. <a href='firms.php?t=post'>Your post there</a>.</p>",
    $has['ask'] !== null => "<p><a href='firms.php?f={$has['ask'][0]}'>{$has['ask'][1]}</a> " . ($has['ask'][2] === 'invited' ? 'have asked you. Say yes or no.' : 'have your name, and will say yes or no.') . '</p>',
    $post !== null => '<p>Companies pay every midnight, and a post goes with a job in the city.</p>' . $one("<a href='firms.php?f={$post['id']}'>" . gang_show(e($post['name'])) . '</a>', $post['title'] . ($post['wage'] > 0 ? ', ' . money_formatter($post['wage']) . ' a day' : ', for a wage you agree') . ($post['city'] !== '' ? '. In ' . e($post['city']) . ', wherever you live.' : '.'),
        $post['npc'] ? play_form("firms.php?f={$post['id']}", 'firms', '<button class="ghost">Ask for it</button>', ['do' => 'ask', 'n' => $post['id'], 'f' => $post['id'], 'x' => 0, 'post' => $post['post']]) : "<a class='btn ghost' href='firms.php?f={$post['id']}'>Ask for it</a>") . $more('firms.php', 'Everybody who is hiring'),
    default => '<p>No company has a place free today, but the city itself is always short of hands.</p><p><a class="btn ghost" href="job.php">See the jobs</a></p>' . $more('firms.php', 'The companies'),
});

// ---- a fight
if ($foe !== null) {
    $cost = fight_cost($ir);
    $short = $ir['energy'] < $ir['maxenergy'] * MCC_FIGHT_ENERGY;
    $bare = (int)$ir['equip_primary'] === 0 && (int)$ir['equip_secondary'] === 0;
    echo $way('fight', 'fight', 'A fight', '<p>' . (isset($foe['tent']) ? 'The tent is where everybody starts, and its fighters are the computer&rsquo;s.' : 'About your size, on their feet, and in this city.') . ($bare ? ' <a href="inventory.php">Put a weapon on</a> first; <a href="shops.php">the shops</a> have them.' : '') . "</p><ul class='people'>"
        . people_row($foe, $foe['say'], $held ? '<small>When you are out</small>' : ($short ? "<small>Takes {$cost} energy.<br />About " . fight_rest($ir) . ' minutes more</small>' : "<a class='btn ghost' href='attack.php?ID={$foe['userid']}'>Fight them</a>")) . '</ul>'
        . (isset($foe['tent']) ? $more('battletent.php', 'Everybody in the tent') : $more('targets.php', 'Somebody else')));
} else {
    echo $way('fight', 'fight', 'A fight', '<p>' . resident_match_first($ir) . '</p>');
}

// ---- the chat
echo "<section class='way' id='chat'>{$door('chat')}<div><h4>The chat</h4>";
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
