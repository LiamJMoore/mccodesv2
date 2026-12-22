<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, crafting recipes (engine/mods/Crafting.php). A recipe is one form: what it makes, what goes in,
 * who may make it. The sums beside each one show at once when a recipe would print money.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('manage_items');

/** The ingredients the form sent, as [item id => quantity]. */
function recipe_parts_sent(): array
{
    $parts = [];
    $items = is_array($_POST['part_item'] ?? null) ? $_POST['part_item'] : [];
    $qtys  = is_array($_POST['part_qty'] ?? null) ? $_POST['part_qty'] : [];
    foreach (array_slice($items, 0, 40, true) as $i => $item) {
        $item = is_string($item) && ctype_digit($item) ? (int)substr($item, 0, 10) : 0;
        $qty  = is_string($qtys[$i] ?? null) && ctype_digit(trim($qtys[$i])) ? (int)substr(trim($qtys[$i]), 0, 7) : 0;
        if ($item > 0 && $qty > 0) {
            $parts[$item] = ($parts[$item] ?? 0) + $qty;
        }
    }
    return $parts;
}

/** What it costs to make once and what the result sells for. $items is id => row. */
function recipe_sums(array $r, array $items): array
{
    $cost   = (int)$r['cost'];
    $shops  = true;                          // whether every part can be bought
    foreach ($r['parts'] as $p) {
        $i     = $items[(int)$p['item']] ?? null;
        $cost += (int)$p['qty'] * (int)($i['itmbuyprice'] ?? 0);
        $shops = $shops && $i !== null && (int)$i['itmbuyable'] === 1;
    }
    return [$cost, (int)$r['result_qty'] * (int)($items[(int)$r['result_item']]['itmsellprice'] ?? 0), $shops];
}

function recipe_form(?array $r, array $items, string $token): string
{
    $pick  = [0 => 'Nothing'] + array_map(fn (array $i): string => typed_back((string)$i['itmname']) . " [{$i['itmid']}]", $items);
    $parts = $r['parts'] ?? [];
    $rows  = '';
    for ($i = 0; $i < max(4, count($parts) + 2); $i++) {
        $rows .= "<div class='cr-part'>" . staff_field('How many', 'part_qty[]', (string)($parts[$i]['qty'] ?? ''), 'number') . staff_select('Item', 'part_item[]', $pick, (int)($parts[$i]['item'] ?? 0)) . '</div>';
    }
    return staff_form('staff_crafting.php', 'staff_crafting',
        staff_field('Name', 'name', typed_back((string)($r['name'] ?? '')))
        . "<fieldset class='cr-set'><legend>What goes in</legend>{$rows}</fieldset>"
        . "<fieldset class='cr-set'><legend>What comes out</legend><div class='cr-part'>" . staff_field('How many', 'result_qty', (int)($r['result_qty'] ?? 1), 'number') . staff_select('Item', 'result_item', $pick, (int)($r['result_item'] ?? 0)) . '</div></fieldset>'
        . staff_field('Workshop fee', 'cost', (int)($r['cost'] ?? 0), 'number', 'In dollars, each time. It leaves the game.')
        . staff_field('Lowest level', 'min_level', (int)($r['min_level'] ?? 0), 'number', '0 lets anybody make it.')
        . staff_field('Players can make it', 'enabled', (bool)($r['enabled'] ?? true), 'checkbox'),
        $r === null || empty($r['id']) ? 'Add recipe' : 'Save changes', ['do' => 'save', 'id' => (int)($r['id'] ?? 0)], '', $token);
}

$said  = '';
$typed = null;
if (staff_sent('staff_crafting', $said)) {
    $do = in_choice('do', ['save', 'delete'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    if ($do === 'save') {
        $parts = recipe_parts_sent();
        $name  = in_str('name', 100, '', $_POST);
        $typed = ['id' => $id, 'name' => $name, 'result_item' => in_int('result_item', 0, $_POST), 'result_qty' => in_int('result_qty', 0, $_POST), 'min_level' => in_int('min_level', 0, $_POST), 'cost' => in_int('cost', 0, $_POST),
            'enabled' => !empty($_POST['enabled']), 'parts' => array_map(fn ($i, $q) => ['item' => $i, 'qty' => $q], array_keys($parts), $parts)];
        $saved = max($typed['result_qty'], $typed['cost'], $typed['min_level']) > 2000000000 ? 'One of those numbers is too large.'
            : ($id > 0 && $db->value('SELECT `id` FROM `v3_recipes` WHERE `id` = ?', [$id]) === null ? 'That recipe is gone.'
                : $db->transaction(fn () => $id === 0 && !staff_once('recipe:' . json_encode([$name, $typed['result_item'], $parts], JSON_INVALID_UTF8_SUBSTITUTE), 60) ? 'You have just added that one.'
                    : craft_save($id ?: null, $name, $typed['result_item'], $typed['result_qty'], $typed['min_level'], $typed['cost'], $typed['enabled'], $parts)));
        if (is_string($saved)) {
            $said = staff_error($saved);
        } else {
            staff_log(($id === 0 ? 'Created' : 'Edited') . ' crafting recipe ' . $name . " [{$saved}]");
            $said  = play_outcome('win', 'Recipe saved', e($name) . ($typed['enabled'] ? ' is on the workshop wall.' : ' is saved, and hidden from players.'));
            $typed = null;
        }
    } elseif ($do === 'delete') {
        $name = $db->value('SELECT `name` FROM `v3_recipes` WHERE `id` = ?', [$id]);
        if ($name === null) {
            $said = staff_error('That recipe is already gone.');
        } else {
            craft_delete($id);
            staff_log("Deleted crafting recipe {$name} [{$id}]");
            $said = play_outcome('win', 'Recipe deleted', 'What players have already made stays theirs.');
        }
    }
}

$recipes = craft_recipes(false);
$items   = [];
foreach ($db->all('SELECT `itmid`, `itmname`, `itmbuyprice`, `itmsellprice`, `itmbuyable` FROM `items` ORDER BY `itmname`') as $i) {
    $items[(int)$i['itmid']] = $i;
}
$token  = request_csrf_code('staff_crafting');
$edit   = in_int('edit', 0, $_GET);
$delete = in_int('delete', 0, $_GET);
if ($typed !== null && $typed['id'] > 0) {
    $edit = $typed['id'];
}
if ($edit > 0 && isset($recipes[$edit])) {
    echo staff_page_head('Edit a recipe', 'Changes count from the next time somebody makes it.') . $said . recipe_form($typed ?? $recipes[$edit], $items, $token)
        . "<p><a class='btn ghost' href='staff_crafting.php'>All recipes</a> <a class='btn ghost' href='staff_crafting.php?delete={$edit}'>Delete this recipe</a></p>";
    $h->endpage();
    exit;
}
if ($delete > 0 && isset($recipes[$delete])) {
    echo staff_page_head('Delete ' . typed_back((string)$recipes[$delete]['name']) . '?', 'It comes off the workshop wall for good. To take it down for a while, edit it and untick "Players can make it".') . $said
        . staff_form('staff_crafting.php', 'staff_crafting', '', 'Delete it', ['do' => 'delete', 'id' => $delete], 'danger', $token) . "<p><a class='btn ghost' href='staff_crafting.php'>Keep it</a></p>";
    $h->endpage();
    exit;
}

$rows = [];
foreach ($recipes as $r) {
    [$cost, $sells, $shops] = recipe_sums($r, $items);
    $needs = implode('<br />', array_map(fn (array $p): string => (int)$p['qty'] . ' x ' . ($p['itmname'] === null ? "<span class='tag bad'>Deleted item</span>" : staff_text($p['itmname'])), $r['parts']));
    $sums  = 'Costs ' . money_formatter($cost) . '<br />Sells for ' . money_formatter($sells);
    if ($sells > $cost && $shops) {
        $sums .= "<br /><span class='tag bad'>Prints money</span><br /><small>Every part is sold in shops, for less than the result fetches.</small>";
    }
    $rows[] = ['<b>' . staff_text($r['name']) . '</b>' . ((int)$r['enabled'] ? '' : "<br /><span class='tag'>Hidden from players</span>"), $needs,
        (int)$r['result_qty'] . ' x ' . ($r['result_name'] === null ? "<span class='tag bad'>Deleted item</span>" : staff_text($r['result_name'])), $sums, (int)$r['min_level'] > 0 ? 'Level ' . (int)$r['min_level'] : 'Anybody',
        "<a class='btn ghost' href='staff_crafting.php?edit={$r['id']}'>Edit</a>"];
}
echo staff_page_head('Recipes', 'What players can make in the workshop. The sums take shop prices for the parts, plus the fee.') . $said
    . staff_table(['Recipe', 'Goes in', 'Comes out', 'Sums', 'Who', ''], $rows, 'There are no recipes yet.')
    . '<h4>Add a recipe</h4>' . recipe_form($typed, $items, $token);
$h->endpage();
