<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: the staff lounge. A back room with a sofa, whoever is in, and the last things said in the staff room of
 * the chat (engine/mods/Chat.php). It changes nothing in the game.
 */
global $db, $h, $userid;
require_once('sglobals.php');
if (staff_member((int)$userid) === null || !staff_opt('staff_lounge')) {
    page_stop('The back room is locked', 'The owner keeps it shut.', 'lock', 'staff.php', 'Back to the desk');
}
$in = array_filter(staff_people(), fn (array $p): bool => $p['staff'] && ($p['duty'] || $p['id'] === (int)$userid));
uasort($in, fn (array $a, array $b): int => [$b['seniority'], $a['id']] <=> [$a['seniority'], $b['id']]);
$count = count($in);
$seats = '';
foreach (array_slice($in, 0, 6, true) as $id => $p) {
    $seats .= "<a href='viewuser.php?u={$id}' style='--rk:{$p['colour']}'>" . art_face_img($id, 84) . '<span>' . ($id === (int)$userid ? 'You' : e($p['username'])) . '</span></a>';
}
$keeps = '';
foreach (staff_people() as $p) {
    foreach ($p['staff'] && $p['since'] > 0 && $p['since'] < time() - 31557600 ? array_slice(array_filter(staff_keepsakes($p), fn (array $k): bool => $k[1] !== 'Member of the month'), -1) : [] as $k) {
        $keeps .= '<li>' . staff_emblem($k[0], 26) . '<span><b>' . e($k[1]) . '</b><small>' . e($p['username']) . ', ' . e(lcfirst($k[2])) . '</small></span></li>';
    }
}
$tk = link_token();
echo "<h3>The lounge</h3><p class='lede'>" . ($count === 1 ? 'Just you and the radiator.' : 'You and ' . staff_count($count - 1, 'other') . ' in here. The radiator knocks. Nobody answers it.') . "</p>
<div class='lounge'><svg viewBox='0 0 1200 420' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>
<rect width='1200' height='420' fill='#1D1A17'/><path d='M0 300H1200V420H0z' fill='#14110E'/><path d='M0 296H1200v6H0z' fill='#34291E'/>
<path d='M600 0v66' stroke='#0C0A08' stroke-width='4'/><path d='M548 104l26-38h52l26 38z' fill='#2F6B4F'/><path d='M548 104h104l190 230H358z' fill='#E9C46A' opacity='.1'/><ellipse cx='600' cy='106' rx='34' ry='6' fill='#FFE6A0'/>
<g fill='#0F1A24' stroke='#3A2E22' stroke-width='8'><path d='M70 54h190v150H70z'/><path d='M165 54v150M70 128h190' /></g><path d='M84 196v-50h20v50m6 0v-74h26v74m52 0v-60h22v60m8 0v-38h28v38' fill='#26394A'/><g fill='#E9C46A'><path d='M92 156h5v6h-5zM118 134h5v6h-5zM126 150h5v6h-5zM196 148h5v6h-5zM226 170h5v6h-5z'/></g>
<path d='M900 78h230v136H900z' fill='#8A6B42'/><path d='M900 78h230v136H900z' fill='none' stroke='#4A3722' stroke-width='8'/><g fill='#E9DFC6'><path d='M922 98l52 3-3 44-52-4z'/><path d='M996 96h46v62h-46z'/><path d='M1062 104l46-4 4 38-46 5z'/><path d='M930 164l66-3 1 30-66 3z'/></g><path d='M948 100l70-2 66 6-66 80z' fill='none' stroke='#A32C22' stroke-width='2'/><g fill='#A32C22'><circle cx='948' cy='100' r='5'/><circle cx='1018' cy='98' r='5'/><circle cx='1084' cy='104' r='5'/><circle cx='1018' cy='183' r='5'/></g>
<path d='M330 238h540v64H330z' fill='#5A2A22'/><path d='M330 238q-34-4-34 32v62h606v-62q0-36-34-32v58H330z' fill='#6E352B'/><path d='M330 296h540v28H330z' fill='#7C3D31'/><path d='M510 298v24M690 298v24' stroke='#5A2A22' stroke-width='3'/><path d='M312 332h18v18h-18zM870 332h18v18h-18z' fill='#0C0A08'/>
<path d='M980 300h150v12H980zM992 312h10v80h-10zM1108 312h10v80h-10z' fill='#4A3722'/><path d='M1006 300v-30q0-20 26-20t26 20v30z' fill='#8D867B'/><path d='M1058 268q20 4 12 28M1020 250q12-16 24 0' fill='none' stroke='#8D867B' stroke-width='5'/><path d='M1082 282h26v18h-26z' fill='#E9DFC6'/><path d='M1108 286h8v8h-8' fill='none' stroke='#E9DFC6' stroke-width='3'/>
<path d='M96 244h92v150H96z' fill='#2C3A34'/><path d='M96 290h92M96 340h92' stroke='#14110E' stroke-width='4'/><path d='M132 264h20v6h-20zM132 312h20v6h-20zM132 362h20v6h-20z' fill='#8D867B'/></svg><div class='seats'>{$seats}</div></div>
<div class='lounge-body'><section><h4>Said in here</h4>";
$room = chat_rooms(chat_player((int)$userid))['staff'] ?? null;
$said = $room === null ? [] : array_slice(array_filter(chat_after($room['key'], (int)$userid), fn (array $m): bool => (int)$m['kind'] !== 1), -8);
if ($said) {
    echo "<ol class='chat-log lounge-log'>";
    foreach ($said as $m) {
        echo '<li>' . art_face_img((int)$m['userid'], 36) . '<p>' . staff_name((int)$m['userid'], (string)$m['username']) . ' <time>' . talk_when((int)$m['at']) . '</time><br />' . text_show((string)$m['text']) . '</p></li>';
    }
    echo '</ol>';
} else {
    echo "<p class='quiet'>Nothing yet. Somebody has to be the one who talks.</p>";
}
echo $room === null ? '' : "<p><a class='btn' href='chat.php?room=staff'>Talk</a></p>";
echo '</section><section><h4>On the shelf</h4>' . ($keeps === '' ? "<p class='quiet'>Empty. Anybody who stays a year leaves something here.</p>" : "<ul class='lounge-keeps'>{$keeps}</ul>") . '</section></div>';
$h->endpage();
