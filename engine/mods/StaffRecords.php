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
 * A field is [label, kind, ...]: 'text' [, most letters], 'textarea' [, most letters], 'number', least, most, 'check',
 * or 'select', [value => words]. A fifth or later string under the key 'hint' is shown below it. Names may not hold < or >.
 * The page checks its permission with staff_need() before calling this, on every request.
 */

/** The biggest number an int(11) column holds. */
const MCC_STAFF_MOST = 2147483647;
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
        return staff_form("{$page}?action={$s[$do]}" . ($do === 'edit' ? "&ID={$id}" : ''), $form_id, $html . (isset($s['more_form']) ? $s['more_form']($r) : ''), $do === 'edit' ? 'Save' : "Add the {$one}");
    };
    if ($do === 'add') {
        echo staff_page_head("New {$one}", $s['lede'] ?? '') . $said . $form($typed) . "<p><a href='{$list}'>All " . e(lcfirst($title)) . '</a></p>';
        return;
    }
    if ($row !== null && $do === 'edit') {
        echo staff_page_head("{$title}: " . $row[$s['name']], $s['lede'] ?? '') . $said . $form($typed === null ? $row : $typed + $row) . (isset($s['below']) ? $s['below']($row) : '')
            . "<p><a href='{$list}'>All " . e(lcfirst($title)) . "</a> &middot; <a href='{$page}?action={$s['delete']}&amp;ID={$id}'>Delete this {$one}</a></p>";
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
    $rows = [];
    foreach ($db->all("SELECT * FROM `{$s['table']}` ORDER BY {$s['order']} LIMIT " . MCC_STAFF_LIST) as $r) {
        $rid = (int)$r[$s['key']];
        $rows[] = array_merge(['<b>' . e((string)$r[$s['name']]) . "</b> <small>#{$rid}</small>"], $s['cells']($r),
            ["<a class='btn ghost' href='{$page}?action={$s['edit']}&amp;ID={$rid}'>Edit</a> <a class='btn ghost' href='{$page}?action={$s['delete']}&amp;ID={$rid}'>Delete</a>"]);
    }
    echo staff_page_head($title, $do === 'delete' ? "Choose the {$one} to delete. You see what goes with it first." : ($s['lede'] ?? '')) . $said
        . "<p><a class='btn' href='{$page}?action={$s['add']}'>New {$one}</a></p>" . staff_table(array_merge(['Name'], $s['heads'], ['']), $rows, 'None yet.');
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
    return number_format($n) . ' ' . $what . ($n === 1 ? '' : 's');
}
