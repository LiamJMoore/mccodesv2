<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: gangs. Their record, crediting the vault, wars, and editing each part of a gang. */
global $db, $h;
require_once('sglobals.php');
staff_need('manage_gangs');

/** The same credit to one gang is refused for this many seconds. */
const MCC_GANG_CREDIT_AGAIN = 20;
const MCC_INT_MAX = 2147483647;

/**
 * The parts of a gang that can be edited: action => [title, needs a reason, fields]. A field is the name on the form
 * => [column, label, kind]. Kinds: 'name', 'short' (5 letters), 'long', 'int', 'capacity' (1 or more), 'member', 'crime'.
 */
const MCC_GANG_EDITS = [
    'gedit_name' => ['Name and description', false, ['gangNAME' => ['gangNAME', 'Name', 'name'], 'gangDESC' => ['gangDESC', 'Description', 'long']]],
    'gedit_prefix' => ['Tag', false, ['gangPREF' => ['gangPREF', 'Tag, up to 5 letters', 'short']]],
    'gedit_finances' => ['Vault and respect', true, ['money' => ['gangMONEY', 'Money', 'int'], 'crystals' => ['gangCRYSTALS', 'Gold', 'int'], 'respect' => ['gangRESPECT', 'Respect', 'int']]],
    'gedit_staff' => ['Leaders', true, ['president' => ['gangPRESIDENT', 'President', 'member'], 'vicepres' => ['gangVICEPRES', 'Vice-president', 'member']]],
    'gedit_capacity' => ['Capacity', true, ['capacity' => ['gangCAPACITY', 'Members it can hold', 'capacity']]],
    'gedit_crime' => ['Organised crime', true, ['crime' => ['gangCRIME', 'Crime being planned', 'crime'], 'chours' => ['gangCHOURS', 'Hours left', 'int']]],
    'gedit_ament' => ['Announcement', false, ['gangAMENT' => ['gangAMENT', 'Announcement', 'long']]],
];

$action = in_str('action', 20, '', $_GET);
match (true) {
    $action === 'grecord' => admin_gang_record(),
    $action === 'gcredit' => admin_gang_credit(),
    $action === 'gwar', $action === 'gwardelete' => admin_gang_wars(),
    $action === 'gops' => admin_gang_ops(),
    $action === '', $action === 'gedit' => admin_gang_edit_begin(),
    isset(MCC_GANG_EDITS[$action]) => admin_gang_edit($action),
    default => page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

function staff_gang_get(int $id): ?array
{
    global $db;
    return $id > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$id]) : null;
}

function gang_field(int $selected = 0): string
{
    global $db;
    $gangs = [];
    foreach ($db->all('SELECT `gangID`, `gangNAME` FROM `gangs` ORDER BY `gangNAME` LIMIT 2000') as $g) {
        $gangs[$g['gangID']] = html_entity_decode((string)$g['gangNAME'], ENT_QUOTES, 'ISO-8859-1') . " [{$g['gangID']}]";
    }
    return staff_select('Gang', 'gang', $gangs ?: ['0' => 'There are no gangs'], $selected);
}

function gang_reason(): string
{
    return strip_tags(in_str('reason', 150, '', $_POST));
}

function admin_gang_record(): void
{
    global $db;
    $said = $card = '';
    if (staff_sent('staff_gangs_record', $said)) {
        $g      = staff_gang_get(in_int('gang', 0, $_POST));
        $reason = gang_reason();
        if ($g === null || $reason === '') {
            $said = staff_error($g === null ? 'There is no such gang.' : 'Say why you are looking.');
        } else {
            $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', [(int)$g['gangPRESIDENT'], (int)$g['gangVICEPRES']]), 'username', 'userid');
            $crime = (int)$g['gangCRIME'] > 0 ? (string)$db->value('SELECT `ocNAME` FROM `orgcrimes` WHERE `ocID` = ?', [(int)$g['gangCRIME']], 'Unknown') : '';
            $who   = fn (string $col): string => (int)$g[$col] > 0 ? staff_who($g[$col], $names[$g[$col]] ?? null) : 'Nobody';
            $card  = '<h4>' . staff_text($g['gangNAME']) . ' [' . (int)$g['gangID'] . "]</h4><dl class='facts'><div><dt>Money</dt><dd>" . money_formatter((int)$g['gangMONEY']) . '</dd></div><div><dt>Gold</dt><dd>' . number_format((int)$g['gangCRYSTALS'])
                . '</dd></div><div><dt>Respect</dt><dd>' . number_format((int)$g['gangRESPECT']) . '</dd></div><div><dt>Capacity</dt><dd>' . number_format((int)$g['gangCAPACITY']) . '</dd></div></dl>'
                . staff_table(['What', 'Now'], [['Tag', staff_text($g['gangPREF'])], ['President', $who('gangPRESIDENT')], ['Vice-president', $who('gangVICEPRES')],
                    ['Organised crime', $crime === '' ? 'None' : staff_text($crime) . ', ' . (int)$g['gangCHOURS'] . ' hours left'], ['Description', staff_text($g['gangDESC'], true)], ['Announcement', staff_text($g['gangAMENT'], true)]]);
            staff_log("Looked at gang id {$g['gangID']} ({$g['gangNAME']})'s record with the reason {$reason}");
        }
    }
    echo staff_page_head('Gang record', 'Looking is recorded, with your reason.') . $said . $card
        . staff_form('staff_gangs.php?action=grecord', 'staff_gangs_record', gang_field(in_int('gang')) . staff_field('Why you are looking', 'reason'), 'Open the record');
}

function admin_gang_credit(): void
{
    global $db;
    $said = '';
    if (staff_sent('staff_gangs_credit', $said)) {
        $id       = in_int('gang', 0, $_POST);
        $money    = in_int('money', 0, $_POST);
        $crystals = in_int('crystals', 0, $_POST);
        $reason   = gang_reason();
        if (($money === 0 && $crystals === 0) || max($money, $crystals) > MCC_INT_MAX || $reason === '') {
            $said = staff_error($reason === '' ? 'Say why.' : 'Give an amount of money or gold.');
        } elseif (($why = staff_limited()) !== '') {
            $said = staff_error($why);
        } else {
            $said = $db->transaction(function () use ($db, $id, $money, $crystals, $reason): string {
                $g = $db->row('SELECT `gangNAME`, `gangMONEY`, `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$id]);
                if ($g === null) {
                    return staff_error('There is no such gang.');
                }
                if ($g['gangMONEY'] + $money > MCC_INT_MAX || $g['gangCRYSTALS'] + $crystals > MCC_INT_MAX) {
                    return staff_error('Their vault cannot hold that much.');
                }
                if (!staff_once("gangcredit:{$id}:{$money}:{$crystals}", MCC_GANG_CREDIT_AGAIN)) {
                    return staff_error('That gang was given exactly this a moment ago. Wait ' . MCC_GANG_CREDIT_AGAIN . ' seconds if you mean to do it twice.');
                }
                vault_why('other');
                vault_give($id, $money, $crystals);
                $what = money_formatter($money) . ' and ' . number_format($crystals) . ' gold';
                staff_log("Credited {$g['gangNAME']} (gang ID {$id}) with {$what} with the reason {$reason}");
                return staff_done("{$g['gangNAME']} was given {$what}.");
            });
        }
    }
    echo staff_page_head('Credit a gang', 'It goes into their vault.') . $said
        . staff_form('staff_gangs.php?action=gcredit', 'staff_gangs_credit', gang_field(in_int('gang')) . staff_field('Money', 'money', 0, 'number') . staff_field('Gold', 'crystals', 0, 'number') . staff_field('Reason', 'reason'), 'Give it');
}

function admin_gang_wars(): void
{
    global $db;
    $said = '';
    $sql  = 'SELECT `warID`, `warDECLARED`, `warDECLARER`, `warTIME`, `g1`.`gangNAME` AS `declarer`, `g1`.`gangRESPECT` AS `drespect`, `g2`.`gangNAME` AS `defender`, `g2`.`gangRESPECT` AS `frespect`
             FROM `gangwars` AS `w` LEFT JOIN `gangs` AS `g1` ON `w`.`warDECLARER` = `g1`.`gangID` LEFT JOIN `gangs` AS `g2` ON `w`.`warDECLARED` = `g2`.`gangID`';
    if (staff_sent('staff_gangs_wardelete', $said)) {
        $id = in_int('war');
        $r  = $db->row("{$sql} WHERE `w`.`warID` = ?", [$id]);
        if ($r !== null && gang_war_call_off($id)) {
            staff_log("Deleted war ID {$id} ({$r['declarer']} [{$r['drespect']} respect] vs. {$r['defender']} [{$r['frespect']} respect])");
            $said = staff_done('War called off.');
        } else {
            $said = staff_error('That war is already over.');
        }
    }
    $token = request_csrf_code('staff_gangs_wardelete');
    $rows  = [];
    $side  = fn (int|string $id, ?string $name, int|string|null $respect): string => $name === null ? 'Disbanded gang' : "<a href='gangs.php?action=view&amp;ID=" . (int)$id . "'>" . staff_text($name) . '</a><br /><small>' . number_format((int)$respect) . ' respect</small>';
    foreach ($db->all("{$sql} ORDER BY `warID` DESC") as $r) {
        $rows[] = [$side($r['warDECLARER'], $r['declarer'], $r['drespect']), $side($r['warDECLARED'], $r['defender'], $r['frespect']), date('j M Y', (int)$r['warTIME']),
            staff_button('staff_gangs.php?action=gwardelete', 'staff_gangs_wardelete', 'Call it off', ['war' => $r['warID']], 'danger', $token)];
    }
    echo staff_page_head('Gang wars') . $said . staff_table(['Declared by', 'Against', 'Since', ''], $rows, 'Nobody is at war.');
}

/** Operations in progress: bring the next moment nearer or put it off, or call one off and give the vault its money back. */
function admin_gang_ops(): void
{
    global $db;
    $said = '';
    foreach (['move' => 'staff_gangs_opmove', 'off' => 'staff_gangs_opoff'] as $what => $form) {
        if (in_str('what', 8, '', $_POST) !== $what || !staff_sent($form, $said)) {
            continue;
        }
        $id = in_int('op', 0, $_POST);
        $op = $db->row('SELECT `o`.`name`, `o`.`at`, `g`.`gangNAME` FROM `v4_gang_ops` AS `o` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `o`.`gang` WHERE `o`.`id` = ? AND `o`.`live` = 1', [$id]);
        $hours = max(0, min(240, in_int('hours', 0, $_POST)));
        if ($op !== null && $what === 'move' && time() + $hours * 3600 < (int)$op['at'] && ($why = staff_limited()) !== '') {
            $said = staff_error($why);                    // what they earn would come sooner
            continue;
        }
        if ($op === null || !($what === 'move' ? syn_staff_move($id, time() + $hours * 3600) : syn_staff_off($id))) {
            $said = staff_error('That operation is already over.');
            continue;
        }
        staff_log(($what === 'move' ? "Moved the next moment of operation ID {$id} to {$hours} hours from now" : "Called off operation ID {$id}") . " ({$op['name']}, {$op['gangNAME']})");
        $said = staff_done($what === 'move' ? 'Moved.' : 'Called off. What it cost went back in their vault.');
    }
    [$move, $off] = [request_csrf_code('staff_gangs_opmove'), request_csrf_code('staff_gangs_opoff')];
    $rows = [];
    foreach ($db->all('SELECT `o`.*, `g`.`gangNAME`, (SELECT COUNT(*) FROM `v4_op_crew` AS `c` WHERE `c`.`op` = `o`.`id` AND `c`.`userid` > 0) AS `n` FROM `v4_gang_ops` AS `o` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `o`.`gang` WHERE `o`.`live` = 1 ORDER BY `o`.`at` LIMIT 200') as $o) {
        $rows[] = ["<a href='staff_gangs.php?action=gedit&amp;gang={$o['gang']}'>" . staff_text($o['gangNAME']) . '</a>', e($o['name']) . '<br /><small>' . ['crew' => 'Finding a crew', 'prep' => 'Getting ready', 'night' => 'On the night, moment ' . ((int)$o['beat'] + 1) . ' of 3'][$o['state']] . ', ' . (int)$o['n'] . ' members</small>', date('j M, H:i', (int)$o['at']),
            "<form method='post' action='staff_gangs.php?action=gops'><input type='hidden' name='verf' value='{$move}' /><input type='hidden' name='what' value='move' /><input type='hidden' name='op' value='{$o['id']}' /><input type='number' name='hours' value='0' min='0' max='240' aria-label='Hours from now' style='width:80px' /> <button class='ghost'>Hours from now</button></form>",
            staff_button('staff_gangs.php?action=gops', 'staff_gangs_opoff', 'Call it off', ['op' => $o['id'], 'what' => 'off'], 'danger', $off)];
    }
    echo staff_page_head('Gang operations', 'What gangs are planning now. Plans of your own come from Organised crimes in the panel.') . $said . staff_table(['Gang', 'Plan', 'Next', '', ''], $rows, 'Nobody is planning anything.');
}

/** The tabs across the top of the editor, for one gang. */
function gang_tabs(int $id, string $on = ''): string
{
    $out = "<nav class='tabs'>";
    foreach (MCC_GANG_EDITS as $action => [$title]) {
        $out .= "<a href='staff_gangs.php?action={$action}&amp;gang={$id}'" . ($action === $on ? " class='on' aria-current='page'" : '') . '>' . e($title) . '</a>';
    }
    return $out . '</nav>';
}

function admin_gang_edit_begin(string $said = ''): void
{
    $g = staff_gang_get(in_int('gang'));
    if ($g !== null && $said === '') {
        echo staff_page_head('Editing ' . html_entity_decode((string)$g['gangNAME'], ENT_QUOTES, 'ISO-8859-1'), 'Choose what to change.') . gang_tabs((int)$g['gangID']) . "<p><a href='staff_gangs.php?action=gedit'>Edit another gang</a></p>";
        return;
    }
    $q = in_str('q', 60, '', $_GET);
    $rows = '';
    foreach ($GLOBALS['db']->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangMONEY`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username`, (SELECT COUNT(*) FROM `users` AS `m` WHERE `m`.`gang` = `g`.`gangID`) AS `n` FROM `gangs` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangNAME` LIKE ? ORDER BY `g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT 200',
        ['%' . addcslashes($q, '%_\\') . '%']) as $r) {
        $rows .= "<li><span class='shelf-pic'>" . ui_icon('flag', 30) . "</span><div class='shelf-is'><a href='staff_gangs.php?action=gedit&amp;gang={$r['gangID']}'>" . text_show(typed_back($r['gangNAME'])) . "</a> <small>#{$r['gangID']}</small><dl><div><dt>Tag</dt><dd>" . text_show(typed_back($r['gangPREF'])) . '</dd></div><div><dt>Boss</dt><dd>' . staff_who($r['gangPRESIDENT'], $r['username'])
            . '</dd></div><div><dt>Members</dt><dd>' . number_format((int)$r['n']) . '</dd></div><div><dt>Respect</dt><dd>' . number_format((int)$r['gangRESPECT']) . '</dd></div><div><dt>Vault</dt><dd>' . money_formatter((int)$r['gangMONEY']) . "</dd></div></dl></div><div class='shelf-do'><a class='btn ghost' href='staff_gangs.php?action=gedit&amp;gang={$r['gangID']}'>Edit</a><a class='btn ghost' href='staff_gangs.php?action=grecord&amp;gang={$r['gangID']}'>Record</a><a class='btn ghost' href='staff_gangs.php?action=gcredit&amp;gang={$r['gangID']}'>Credit</a></div></li>";
    }
    // choosing a gang changes nothing, so finding one is an ordinary form with no token
    echo staff_page_head('Gangs') . $said . "<div class='shelf-top'><a href='staff_gangs.php?action=gwar'>Wars</a><a href='staff_gangs.php?action=gops'>Operations</a></div><form action='staff_gangs.php' method='get' class='shelf-find'><input type='hidden' name='action' value='gedit' /><input type='search' name='q' value='" . e($q) . "' placeholder='Name' aria-label='Name' /><button>Find</button></form>" . ($rows === '' ? "<p class='quiet'>No gangs.</p>" : "<ul class='shelf'>{$rows}</ul>");
}

/** What a posted value becomes, or null when it will not do. */
function gang_value(string $kind, string $typed, int $gang): string|int|null
{
    global $db;
    $n = ctype_digit($typed) && strlen($typed) < 11 && (int)$typed <= MCC_INT_MAX ? (int)$typed : null;
    return match ($kind) {
        'name' => strlen($typed) <= 60 && preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i", $typed) ? $typed : null,
        'short' => strlen($typed) <= 5 && ($text = trim(strip_tags($typed))) !== '' ? $text : null,
        'long' => strlen($typed) <= 20000 && ($text = trim(strip_tags($typed))) !== '' ? $text : null,
        'int' => $n,
        'capacity' => $n === null || $n < 1 ? null : $n,
        'member' => $n === 0 || ($n !== null && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `userid` = ? AND `gang` = ?', [$n, $gang]) > 0) ? $n : null,
        'crime' => $n === 0 || ($n !== null && (int)$db->value('SELECT COUNT(*) FROM `orgcrimes` WHERE `ocID` = ?', [$n]) > 0) ? $n : null,
    };
}

function staff_gang_plain(string $text): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", $text));
}

/** Save one part of a gang: only what was changed, and only if the game has not changed it in the meantime. */
function gang_save(string $action, int $id): string
{
    global $db;
    [$title, $needs, $fields] = MCC_GANG_EDITS[$action];
    $reason = gang_reason();
    if ($needs && $reason === '') {
        return staff_error('Say why you are changing it.');
    }
    if ($action === 'gedit_finances' && ($why = staff_limited()) !== '') {
        return staff_error($why);
    }
    return $db->transaction(function () use ($db, $action, $id, $title, $needs, $fields, $reason): string {
        $now = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$id]);
        $set = $log = [];
        foreach ($fields as $name => [$col, $label, $kind]) {
            if (!is_string($_POST[$name] ?? null)) {
                continue;
            }
            $typed = staff_gang_plain($_POST[$name]);
            $has   = staff_gang_plain((string)$now[$col]);
            $was   = is_string($_POST["was_{$name}"] ?? null) ? staff_gang_plain($_POST["was_{$name}"]) : $has;
            if ($typed === $was || $typed === $has) {
                continue;
            }
            if ($was !== $has) {
                return staff_error("{$label} changed in the game while you were editing. The form now shows the new figure.");
            }
            $value = gang_value($kind, $typed, $id);
            if ($value === null) {
                return staff_error("{$label}: " . ($kind === 'member' ? 'they must be a member of the gang.' : 'that value will not do.'));
            }
            if ($col === 'gangPRESIDENT' && $value === 0) {
                return staff_error('A gang needs a president.');
            }
            $set[$col] = $value;
            $log[]     = $kind === 'long' ? $label : "{$label} {$has} -> {$value}";
        }
        if (!$set) {
            return staff_error('You did not change anything.');
        }
        // a crime set for them, or brought nearer, pays into the vault
        if ($action === 'gedit_crime' && ($set['gangCRIME'] ?? (int)$now['gangCRIME']) > 0 && (isset($set['gangCRIME']) || $set['gangCHOURS'] < (int)$now['gangCHOURS']) && ($why = staff_limited()) !== '') {
            return staff_error($why);
        }
        $db->exec('UPDATE `gangs` SET ' . implode(', ', array_map(fn ($c) => "`{$c}` = ?", array_keys($set))) . ' WHERE `gangID` = ?', [...array_values($set), $id]);
        staff_log("Edited gang ID {$id}: " . implode(', ', $log) . ($needs ? " with the reason {$reason}" : ''));
        return staff_done("{$title} saved.");
    });
}

function admin_gang_edit(string $action): void
{
    global $db;
    $id   = in_int('gang');
    $said = '';
    if (staff_gang_get($id) === null) {
        admin_gang_edit_begin(staff_error('There is no such gang.'));
        return;
    }
    [$title, $needs, $fields] = MCC_GANG_EDITS[$action];
    if (staff_sent("staff_{$action}", $said)) {
        $said = gang_save($action, $id);
    }
    $g       = staff_gang_get($id);
    $form    = '';
    $hidden  = [];
    $members = array_column($action === 'gedit_staff' ? $db->all('SELECT `userid`, `username` FROM `users` WHERE `gang` = ? ORDER BY `username`', [$id]) : [], 'username', 'userid');
    foreach ($fields as $name => [$col, $label, $kind]) {
        $value = staff_gang_plain((string)$g[$col]);
        $hidden["was_{$name}"] = $value;
        $form .= match ($kind) {
            'long' => staff_field($label, $name, $value, 'textarea'),
            'int', 'capacity' => staff_field($label, $name, $value, 'number'),
            'member' => staff_select($label, $name, ($col === 'gangVICEPRES' || $value === '0' ? [0 => 'Nobody'] : []) + $members + ($value !== '0' && !isset($members[$value]) ? [$value => "Not a member [{$value}]"] : []), $value),
            'crime' => staff_select($label, $name, [0 => 'None'] + array_column($db->all('SELECT `ocID`, `ocNAME` FROM `orgcrimes` ORDER BY `ocID`'), 'ocNAME', 'ocID'), $value),
            default => staff_field($label, $name, $value),
        };
    }
    echo staff_page_head('Editing ' . html_entity_decode((string)$g['gangNAME'], ENT_QUOTES, 'ISO-8859-1'), 'Only what you change is saved.') . gang_tabs($id, $action) . $said
        . staff_form("staff_gangs.php?action={$action}&gang={$id}", "staff_{$action}", $form . ($needs ? staff_field('Reason', 'reason') : ''), 'Save', $hidden)
        . "<p><a href='staff_gangs.php?action=gedit'>Edit another gang</a></p>";
}
$h->endpage();
