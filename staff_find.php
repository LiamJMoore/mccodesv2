<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the one search box. ?part=1 is the list alone, which js/page/staff-ui.js puts under the box.
 */
global $h;
$nohdr = isset($_GET['part']);
require_once('sglobals.php');

const FIND_ICONS = ['Page' => 'list', 'Setting' => 'gear', 'Item' => 'bag', 'Shop' => 'cart', 'Crime' => 'mask', 'Gang' => 'flag'];

$q = in_str('q', 60, '', $_GET);
$rows = '';
foreach (staff_find($q, isset($_GET['part']) ? 6 : 20) as [$kind, $words, $note, $href, $id]) {
    $rows .= "<li><a href='" . e($href) . "'>" . ($id > 0 ? art_face_img($id, 30) : ui_icon(FIND_ICONS[$kind] ?? 'list', 20)) . '<span>' . e($words) . '</span><small>' . e($kind . ($note !== '' ? ", {$note}" : '')) . '</small></a></li>';
}
$list = $rows !== '' ? "<ul class='found'>{$rows}</ul>" : "<p class='quiet'>" . ($q === '' ? 'Type a name, a number or a word.' : 'Nothing here is called that.') . '</p>';
if (isset($_GET['part'])) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/html; charset=windows-1252');
    header('Cache-Control: no-store');
    exit($list);
}
echo staff_page_head($q === '' ? 'Find anything' : 'Found for "' . $q . '"') . $list;
$h->endpage();
