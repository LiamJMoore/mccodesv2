<?php
declare(strict_types=1);

/**
 * The staff pages that keep a list of things (houses, cities, shops, jobs, crimes ...), all in one shape: the list, a
 * form to add or change one, and a page that says what deleting one will do before it is done.
 *
 *     staff_records('staff_houses.php', $action, [
 *         'one' => 'house', 'title' => 'Houses', 'table' => 'houses', 'key' => 'hID', 'name' => 'hNAME', 'order' => '`hWILL`',
 *         'add' => 'addhouse', 'edit' => 'edithouse', 'delete' => 'delhouse',       // the ?action= names
 *         'fields' => ['hNAME' => ['Name', 'text'], 'hPRICE' => ['Price', 'number', 0, 2000000000]],
 *         'heads' => ['Price'], 'cells' => fn ($r) => [money_formatter($r['hPRICE'])],   // safe HTML
 *     ]);
 *
 * Optional callbacks, all run inside the transaction that makes the change:
 *   check($new, $old)     why this cannot be saved, or null ($old is null for a new one). May change $new by reference.
 *   saved($id, $new, $old) what else has to follow
 *   deleting($row)        do everything that goes with it; return why it cannot go, or null
 * and for the pages: impact($row) what deleting it does (safe HTML), more_form($row) and more_delete($row) extra fields.
 *
 * and for the list: icon($row) a picture (safe HTML), preview($values) what players see and what is odd about it (safe HTML; $values is
 * an unsaved row). The list can be searched, sorted by any number and narrowed by the first field that is a choice. Every row can be
 * copied: &copy=ID on the page that adds one.
 *
 * A field is [label, kind, ...]: 'text' [, most letters], 'textarea' [, most letters], 'number', least, most, 'check',
 * or 'select', [value => words]. A fifth or later string under the key 'hint' is shown below it. Names may not hold < or >.
 * The page checks its permission with staff_need() before calling this, on every request.
 */

/** The biggest number an int(11) column holds. */
const MCC_STAFF_MOST = 2147483647;
/** What else is in each drawer: page => [address => words]. */
const MCC_STAFF_ALSO = [
    'staff_items.php' => ['staff_items.php?action=edititemtype' => 'Item types', 'staff_items.php?action=giveitem' => 'Give an item'],
    'staff_shops.php' => ['staff_shops.php?action=newstock' => 'Stock a shop'],
    'staff_crimes.php' => ['staff_crimes.php?action=editcrimegroup' => 'Crime groups', 'staff_crimes.php?action=reorder' => 'Order of the groups'],
    'staff_jobs.php' => ['staff_jobs.php?action=jobrankedit' => 'Job ranks'],
];
/** Things on one page of a drawer. */
const MCC_STAFF_SHELF = 40;
/** Most things listed on one staff page. */
const MCC_STAFF_LIST = 500;

function staff_records(string $page, string $action, array $s): void
{
    global $db;
    $id = in_int('ID', 0, $_GET);
    $said = '';
    $title = $s['title'];
    $one = $s['one'];
    $form_id = 'rec_' . $s['table'];
    $list = "{$page}?action={$s['edit']}";
    $row = $id > 0 ? $db->row("SELECT * FROM `{$s['table']}` WHERE `{$s['key']}` = ?", [$id]) : null;
    $do = $action === $s['add'] ? 'add' : ($action === $s['delete'] ? 'delete' : 'edit');
    $typed = null;
    if (isset($_GET['preview']) && isset($s['preview'])) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/html; charset=windows-1252');
        $_POST = $_GET;                            // what is in the form now; nothing is saved
        exit($s['preview'](staff_record_read($s['fields'])[0] + ($row ?? []), $id));
    }
    if (staff_sent($form_id, $said)) {
        if ($do !== 'add' && $row === null) {
            $said = staff_error("There is no such {$one}. Somebody may have deleted it.");
        } elseif ($do === 'delete') {
            $why = staff_record_delete($s, $id);
            $said = $why === null ? staff_done(ucfirst($one) . ' ' . $row[$s['name']] . ' deleted.') : staff_error($why);
            $row = $why === null ? null : $row;
        } else {
            [$typed, $why] = staff_record_read($s['fields']);
            $why ??= staff_record_save($s, $typed, $do === 'edit' ? $id : 0);
            if ($why === null) {
                $said = staff_done(ucfirst($one) . ' ' . $typed[$s['name']] . ($do === 'edit' ? ' changed.' : ' added.'));
                $typed = null;
                $row = $do === 'edit' ? $db->row("SELECT * FROM `{$s['table']}` WHERE `{$s['key']}` = ?", [$id]) : null;
            } else {
                $said = staff_error($why);
            }
        }
    }
    $form = function (?array $r) use ($s, $page, $do, $id, $form_id, $one): string {
        $html = '';
        foreach ($s['fields'] as $column => $f) {
            $v = $r[$column] ?? ($f['value'] ?? '');
            $html .= $f[1] === 'select' ? staff_select($f[0], $column, $f[2], $v) : staff_field($f[0], $column, $v, ['check' => 'checkbox'][$f[1]] ?? $f[1], $f['hint'] ?? '');
        }
        if (isset($s['preview'])) {
            $html = "<div class='pv' data-preview='{$page}?action={$s[$do]}&amp;preview=1" . ($do === 'edit' ? "&amp;ID={$id}" : '') . "'></div>" . $html;
        }
        return staff_form("{$page}?action={$s[$do]}" . ($do === 'edit' ? "&ID={$id}" : ''), $form_id, $html . (isset($s['more_form']) ? $s['more_form']($r) : ''), $do === 'edit' ? 'Save' : "Add the {$one}");
    };
    if ($do === 'add') {
        $from = in_int('copy', 0, $_GET);
        if ($typed === null && $from > 0 && ($typed = $db->row("SELECT * FROM `{$s['table']}` WHERE `{$s['key']}` = ?", [$from])) !== null) {
            $typed[$s['name']] = 'Copy of ' . $typed[$s['name']];
        }
        echo staff_page_head("New {$one}", $s['lede'] ?? '') . $said . $form($typed) . "<p><a href='{$list}'>All " . e(lcfirst($title)) . '</a></p>';
        return;
    }
    if ($row !== null && $do === 'edit') {
        echo staff_page_head("{$title}: " . $row[$s['name']], $s['lede'] ?? '') . $said . $form($typed === null ? $row : $typed + $row) . (isset($s['below']) ? $s['below']($row) : '')
            . "<p><a href='{$list}'>All " . e(lcfirst($title)) . "</a> &middot; <a href='{$page}?action={$s['add']}&amp;copy={$id}'>Copy it</a> &middot; <a href='{$page}?action={$s['delete']}&amp;ID={$id}'>Delete this {$one}</a></p>";
        return;
    }
    if ($row !== null) {
        echo staff_page_head("Delete {$row[$s['name']]}?", 'This cannot be undone.') . $said . (isset($s['impact']) ? '<p>' . $s['impact']($row) . '</p>' : '')
            . staff_form("{$page}?action={$s['delete']}&ID={$id}", $form_id, isset($s['more_delete']) ? $s['more_delete']($row) : '', "Delete the {$one}", [], 'danger')
            . "<p><a href='{$list}'>Keep it</a></p>";
        return;
    }
    if ($id > 0 && $said === '') {
        $said = staff_error("There is no such {$one}.");
    }
    staff_shelf($page, $s, $do, $said);
}

/** The list: a drawer of cards, with a search, a sort and one filter. */
function staff_shelf(string $page, array $s, string $do, string $said): void
{
    global $db;
    $one = $s['one'];
    $q = in_str('q', 60, '', $_GET);
    $numbers = array_filter($s['fields'], fn (array $f): bool => $f[1] === 'number');
    $sorts = ['' => 'As players see it', 'name' => 'Name', 'new' => 'Newest'] + array_map(fn (array $f): string => $f[0], $numbers);
    $sort = in_choice('sort', array_keys($sorts), '', $_GET);
    $by = array_key_first(array_filter($s['fields'], fn (array $f): bool => $f[1] === 'select'));
    $of = $by === null ? '' : in_choice('of', array_map(strval(...), array_keys($s['fields'][$by][2])), '', $_GET);
    $where = '1 = 1';
    $vals = [];
    if ($q !== '') {
        $where .= " AND (`{$s['name']}` LIKE ? OR `{$s['key']}` = ?)";
        $vals = ['%' . addcslashes($q, '%_\\') . '%', ctype_digit($q) ? min((int)$q, MCC_STAFF_MOST) : 0];
    }
    if ($of !== '') {
        $where .= " AND `{$by}` = ?";
        $vals[] = $of;
    }
    $order = match ($sort) {
        '' => $s['order'], 'name' => "`{$s['name']}`", 'new' => "`{$s['key']}` DESC", default => "`{$sort}` DESC, `{$s['key']}`"
    };
    $total = (int)$db->value("SELECT COUNT(*) FROM `{$s['table']}`");
    $also = '';
    foreach (MCC_STAFF_ALSO[$page] ?? [] as $href => $words) {
        $also .= str_ends_with($href, "action={$s['edit']}") ? '' : "<a href='" . e($href) . "'>" . e($words) . '</a>';
    }
    $also .= ($first = array_search(strtok($page, '?'), array_map(fn (array $l): string => strtok($l[0], '?'), MCC_STAFF_MENU['World'][1]), true)) !== false && ($main = MCC_STAFF_MENU['World'][1][$first]) && !str_ends_with($main[0], "action={$s['edit']}") ? "<a href='" . e($main[0]) . "'>All " . lcfirst(e($main[1])) . '</a>' : '';
    echo staff_page_head($s['title'], $do === 'delete' ? "Choose the {$one} to delete. You see what goes with it first." : ($s['lede'] ?? '')) . $said
        . "<div class='shelf-top'><a class='btn' href='{$page}?action={$s['add']}'>New {$one}</a>{$also}</div><form class='shelf-find' action='{$page}' method='get'><input type='hidden' name='action' value='" . e($s[$do === 'delete' ? 'delete' : 'edit']) . "' /><input type='search' name='q' value='" . e($q) . "' placeholder='Name or number' aria-label='Name or number' />"
        . ($by !== null && $s['fields'][$by][2] ? staff_select($s['fields'][$by][0], 'of', ['' => 'Any'] + $s['fields'][$by][2], $of) : '') . staff_select('Sort by', 'sort', $sorts, $sort) . '<button>Show</button></form>';
    $found = (int)$db->value("SELECT COUNT(*) FROM `{$s['table']}` WHERE {$where}", $vals);
    $st = in_int('st', 0, $_GET);
    $st = $st >= $found ? 0 : $st - $st % MCC_STAFF_SHELF;
    $rows = '';
    foreach ($db->all("SELECT * FROM `{$s['table']}` WHERE {$where} ORDER BY {$order} LIMIT " . MCC_STAFF_SHELF . " OFFSET {$st}", $vals) as $r) {
        $rid = (int)$r[$s['key']];
        $cells = '';
        foreach ($s['cells']($r) as $i => $cell) {
            $cells .= (string)$cell === '' ? '' : '<div><dt>' . e($s['heads'][$i] ?? '') . "</dt><dd>{$cell}</dd></div>";
        }
        $rows .= '<li>' . (isset($s['icon']) ? "<span class='shelf-pic'>" . $s['icon']($r) . '</span>' : '') . "<div class='shelf-is'><a href='{$page}?action={$s['edit']}&amp;ID={$rid}'>" . e((string)$r[$s['name']]) . "</a> <small>#{$rid}</small><dl>{$cells}</dl></div><div class='shelf-do'>"
            . ($do === 'delete' ? "<a class='btn ghost' href='{$page}?action={$s['delete']}&amp;ID={$rid}'>Delete</a>" : "<a class='btn ghost' href='{$page}?action={$s['edit']}&amp;ID={$rid}'>Edit</a><a class='btn ghost' href='{$page}?action={$s['add']}&amp;copy={$rid}'>Copy</a><a class='btn ghost' href='{$page}?action={$s['delete']}&amp;ID={$rid}'>Delete</a>") . '</div></li>';
    }
    echo "<p class='shelf-n'>" . ($found === $total ? staff_count($total, $one) : number_format($found) . ' of ' . staff_count($total, $one)) . '</p>' . ($rows === '' ? "<p class='quiet'>" . ($total === 0 ? 'None yet.' : 'None like that.') . '</p>' : "<ul class='shelf" . (isset($s['icon']) ? '' : ' plain') . "'>{$rows}</ul>") . staff_pages("{$page}?" . http_build_query(array_filter(['action' => $do === 'delete' ? $s['delete'] : $s['edit'], 'q' => $q, 'of' => $of, 'sort' => $sort], fn ($v): bool => $v !== '')), $found, MCC_STAFF_SHELF, $st);
}

/** "Unusual" lines under a preview. $odd is a list of plain sentences. */
function staff_odd(array $odd): string
{
    return $odd ? "<ul class='pv-odd'>" . implode('', array_map(fn (string $o): string => '<li>' . ui_icon('alert', 18) . '<span>' . e($o) . '</span></li>', $odd)) . '</ul>' : "<p class='pv-fine'>" . ui_icon('check', 18) . 'In line with the rest of the game.</p>';
}

/** Read the fields of a form. Returns [values, why they cannot be used or null]; numbers are checked as they were typed, so -5 is refused and not turned into 5. */
function staff_record_read(array $fields): array
{
    $new = [];
    $why = null;
    foreach ($fields as $column => $f) {
        [$label, $kind] = $f;
        if ($kind === 'check') {
            $new[$column] = empty($_POST[$column]) ? 0 : 1;
            continue;
        }
        $v = in_str($column, 0, '', $_POST);
        $new[$column] = $v;
        if ($kind === 'number') {
            if (!preg_match('/^\d{1,10}$/', $v) || (int)$v < $f[2] || (int)$v > $f[3]) {
                $why ??= "{$label} must be a whole number from " . number_format($f[2]) . ' to ' . number_format($f[3]) . '.';
            } else {
                $new[$column] = (int)$v;
            }
        } elseif ($kind === 'select') {
            if (!array_key_exists($v, $f[2])) {
                $why ??= "{$label}: choose one from the list.";
            } else {
                $new[$column] = is_numeric($v) ? (int)$v : $v;
            }
        } else {
            $most = $f[2] ?? ($kind === 'textarea' ? 5000 : 100);
            if ($v === '') {
                $why ??= "{$label} is empty.";
            } elseif (strlen($v) > $most) {
                $why ??= "{$label} is too long. The most is {$most} letters.";
            } elseif (preg_match('/[<>]/', $v)) {
                $why ??= "{$label} cannot hold < or >.";
            }
        }
    }
    return [$new, $why];
}

/** Save one, new when $id is 0. Null when it is saved, or why it is not. */
function staff_record_save(array $s, array $new, int $id): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $s, $new, $id, &$why): bool {
        $old = null;
        if ($id > 0) {
            $old = $db->row("SELECT * FROM `{$s['table']}` WHERE `{$s['key']}` = ? FOR UPDATE", [$id]);
            if ($old === null) {
                $why = "There is no such {$s['one']}. Somebody may have deleted it.";
                return false;
            }
        }
        if (isset($s['check'])) {
            $why = $s['check']($new, $old);
            if ($why !== null) {
                return false;
            }
        }
        $row = $new;
        if ($id > 0) {
            $db->run("UPDATE `{$s['table']}` SET " . implode(', ', array_map(static fn ($c) => "`{$c}` = ?", array_keys($row))) . " WHERE `{$s['key']}` = ?", [...array_values($row), $id]);
        } else {
            $id = (int)$db->insert($s['table'], $row);
        }
        if (isset($s['saved'])) {
            $s['saved']($id, $row, $old);
        }
        stafflog_add(($old === null ? 'Created' : 'Edited') . " {$s['one']} {$row[$s['name']]} [{$id}]");
        return true;
    });
    return $why;
}

/** Delete one. Null when it is gone, or why it is not. */
function staff_record_delete(array $s, int $id): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $s, $id, &$why): bool {
        $row = $db->row("SELECT * FROM `{$s['table']}` WHERE `{$s['key']}` = ? FOR UPDATE", [$id]);
        $why = $row === null ? "There is no such {$s['one']}. Somebody may have deleted it." : (isset($s['deleting']) ? $s['deleting']($row) : null);
        if ($why !== null) {
            return false;
        }
        $db->run("DELETE FROM `{$s['table']}` WHERE `{$s['key']}` = ?", [$id]);
        stafflog_add("Deleted {$s['one']} {$row[$s['name']]} [{$id}]");
        return true;
    });
    return $why;
}

/** value => words for a select: every row of a table. $name and $key are column names from the code, never from a form. */
function staff_options(string $table, string $key, string $name, string $where = '1 = 1', array $with = []): array
{
    global $db;
    return array_column($db->all("SELECT `{$key}` AS k, `{$name}` AS n FROM `{$table}` WHERE {$where} ORDER BY `{$name}`, `{$key}`", $with), 'n', 'k');
}

/** "1 player", "12 players". */
function staff_count(int $n, string $what): string
{
    return number_format($n) . ' ' . ($n === 1 ? $what : (preg_match('/[^aeiou]y\z/', $what) ? substr($what, 0, -1) . 'ies' : $what . 's'));
}
