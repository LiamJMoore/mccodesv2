<?php
declare(strict_types=1);
/**
 * LMCodes: your block. The residents who live round about, what they are doing at this hour, who has moved in and who is gone. The work is in engine/mods/AmongBlock.php,
 * and where the block is in engine/mods/Among.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $said = verify_csrf_code('block', in_str('verf', 64, '', $_POST)) ? among_block_post($ir, $_POST) : play_expired();
    player_refresh();
}
$block = among_block_take($ir, among_me((int)$userid));
$page = among_block_page($ir, $block, request_csrf_code('block'));
$where = among_address($block['city'], $block['lot']);
echo '<h3>Your Block</h3>' . $said . ($page !== '' ? $page : talk_empty('home', e($where['street']) . ', ' . e(city_name($block['city'])), '<p>The curtains are drawn, all of them.</p>'));
$h->endpage();
