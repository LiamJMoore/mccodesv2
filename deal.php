<?php
declare(strict_types=1);
/**
 * LMCodes: a deal between two players. ?id= is one table, ?with= is somebody to sit down with. The work is in engine/mods/Deals.php.
 * Its forms carry the login's lasting token, because a table can lie open for a day; what is agreed to is held by the version instead.
 */
global $ir, $userid, $h;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
$id = in_int('id', 0, $_GET);
if (isset($_GET['live'])) {
    $d = deal_get($userid, $id);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode($d === null ? null : ['ver' => (int)$d['ver'], 'state' => deal_state($d)]));
}
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['open', 'put', 'mine', 'purse', 'ask', 'yes', 'unsay', 'off'], '', $_GET);
    $no = fn (?string $why): string => $why === null ? '' : play_outcome('info', 'Not yet', $why);
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
    } elseif ($do === 'open') {
        $at = deal_open($userid, in_str('who', 40, '', $_POST));
        $said = is_string($at) ? play_outcome('info', 'No table', $at) : '';
        $id = is_int($at) ? $at : 0;
    } elseif ($do === 'put') {
        $said = $no(deal_put($userid, $id, in_int('side', 0, $_POST), in_str('kind', 8, '', $_POST), in_int('ref', 0, $_POST), in_int('qty', 0, $_POST)));
    } elseif ($do === 'mine') {
        [$kind, $ref] = explode('-', in_str('what', 20, '', $_POST), 2) + ['', ''];
        $said = in_array($kind, ['item', 'piece'], true) && ctype_digit($ref) ? $no(deal_put($userid, $id, $userid, $kind, (int)$ref, $kind === 'piece' ? 1 : max(1, in_int('qty', 1, $_POST)))) : $no('Pick something from your bag.');
    } elseif ($do === 'purse') {
        foreach (['money', 'crystals'] as $purse) {
            if ($said === '' && isset($_POST[$purse])) {
                $said = $no(deal_put($userid, $id, in_int('side', 0, $_POST), $purse, 0, in_int($purse, 0, $_POST)));
            }
        }
    } elseif ($do === 'ask') {
        $what = deal_item(in_str('what', 80, '', $_POST));
        $them = (int)(deal_get($userid, $id)['them'] ?? 0);
        $said = is_string($what) ? $no($what) : $no(deal_put($userid, $id, $them, 'item', $what, max(1, in_int('qty', 1, $_POST))));
    } elseif ($do === 'yes') {
        $done = false;
        $why = deal_yes($userid, $id, in_int('ver', 0, $_POST), $done);
        $said = $why !== null ? $no($why) : ($done ? play_outcome('win', 'Done', 'It has all changed hands.') : play_outcome('info', 'You said yes', 'It happens the moment they do.'));
    } elseif ($do === 'unsay') {
        $said = $no(deal_unsay($userid, $id));
    } else {
        $said = $no(deal_end($userid, $id));
    }
}
$d = $id > 0 ? deal_get($userid, $id) : null;
if ($d !== null) {
    echo "<h3>A deal with <a href='viewuser.php?u={$d['them']}'>" . e($d['name']) . "</a></h3>{$said}" . deal_table($d, $ir);
    $h->endpage();
    exit;
}
$with = in_int('with', 0, $_GET);
$them = $with > 0 && $with !== $userid ? player_find((string)$with) : null;
$all = deal_mine($userid);
$lines = deal_lines([...array_column($all['open'], 'id'), ...array_column($all['done'], 'id')]);
echo "<h3>Deals</h3>{$said}<section class='dl-start'>" . deal_hands(true) . '<div>' . ($them !== null ? '<p><b>Sit down with ' . e((string)$them['username']) . '.</b> You both see both sides, and nothing moves until you have both said yes to the same thing.</p>' . talk_form('deal.php?do=open', '<button>Lay a table</button>', ['who' => $with])
    : '<p>Something of yours for something of theirs. You both see both sides, and nothing moves until you have both said yes to the same thing.</p>' . talk_form('deal.php?do=open', "<label for='who'>Who with<input type='text' id='who' name='who' maxlength='40' placeholder='Name or number' autocomplete='off' required /></label><button>Lay a table</button>")) . '</div></section>';
$row = function (array $d) use ($lines, $userid): string {
    $l = $lines[(int)$d['id']] ?? [];
    $say = $d['state'] === 'done' ? talk_when((int)$d['touched']) : ($d['theirs'] && !$d['mine'] ? "<b class='dl-you'>Yours to answer</b>" : ($d['mine'] ? 'Waiting for them' : 'Still open'));
    return "<li><a href='deal.php?id={$d['id']}'>" . art_face_img($d['them'], 48) . '<span><b>' . e($d['name']) . '</b><small>You give ' . e(deal_side_said($l[$userid] ?? [])) . '.<br />You get ' . e(deal_side_said($l[$d['them']] ?? [])) . ".</small></span><em>{$say}</em></a></li>";
};
echo '<h4>On the table</h4>' . ($all['open'] ? "<ul class='dl-list'>" . implode('', array_map($row, $all['open'])) . '</ul>' : "<p class='quiet'>Nothing. There is a &ldquo;Make a deal&rdquo; under More on every profile.</p>");
echo $all['done'] ? "<h4>Done</h4><ul class='dl-list'>" . implode('', array_map($row, $all['done'])) . '</ul>' : '';
$h->endpage();
