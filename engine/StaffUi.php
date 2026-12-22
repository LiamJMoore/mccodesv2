<?php
declare(strict_types=1);

/**
 * The pieces every staff page is built from: a heading, a form, a table, and the checks that go with them.
 *
 *     staff_need('manage_polls');                       // on the form AND on the submit: it is one request each
 *     $said = '';
 *     if (staff_sent('staff_poll', $said)) {            // a POST with a good token
 *         ...change it, stafflog_add('...');
 *         $said = staff_done('Poll opened.');
 *     }
 *     echo staff_page_head('Open a poll', 'Players vote once each.') . $said
 *        . staff_form('staff_polls.php?action=spoll', 'staff_poll', staff_field('Question', 'question'), 'Open it');
 *
 * Everything passed in is escaped here, except what is plainly HTML: the fields given to staff_form(), the cells given
 * to staff_table(). Put e() round anything a player typed before it goes in a cell.
 */

/** The heading of a staff page, with the way back to the panel. $title and $lede are plain text. */
function staff_page_head(string $title, string $lede = ''): string
{
    return "<nav class='staff-crumb'><a href='staff.php'>Staff panel</a></nav><h3>" . e($title) . '</h3>' . ($lede !== '' ? "<p class='lede'>" . e($lede) . '</p>' : '');
}

/**
 * One labelled field. $type is any input type (text, number, password, email, date ...), or 'textarea', or 'checkbox'
 * ($value is then whether it is ticked, and it sends 1).
 */
function staff_field(string $label, string $name, string|int|float|bool|null $value = '', string $type = 'text', string $hint = ''): string
{
    static $n = 0;
    $id   = 'sf' . ++$n . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $name);
    $says = $hint !== '' ? "<small id='{$id}-h'>" . e($hint) . '</small>' : '';
    $by   = $hint !== '' ? " aria-describedby='{$id}-h'" : '';
    $name = e($name);
    if ($type === 'checkbox') {
        return "<div class='sf sf-check'><label for='{$id}'><input type='checkbox' id='{$id}' name='{$name}' value='1'" . ($value ? ' checked' : '') . "{$by} />" . e($label) . "</label>{$says}</div>";
    }
    if (is_bool($value)) {
        $value = (int)$value;
    }
    if ($type === 'textarea') {
        return "<div class='sf sf-wide'><label for='{$id}'>" . e($label) . "</label><textarea id='{$id}' name='{$name}' rows='6'{$by}>" . e($value) . "</textarea>{$says}</div>";
    }
    return "<div class='sf'><label for='{$id}'>" . e($label) . "</label><input type='" . e($type) . "' id='{$id}' name='{$name}' value='" . e($value) . "'" . ($type === 'password' ? " autocomplete='new-password'" : '') . "{$by} />{$says}</div>";
}

/** One labelled choice. $options is value => label. */
function staff_select(string $label, string $name, array $options, string|int|null $selected = null): string
{
    static $n = 0;
    $id  = 'ss' . ++$n . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $name);
    $out = "<div class='sf'><label for='{$id}'>" . e($label) . "</label><select id='{$id}' name='" . e($name) . "'>";
    foreach ($options as $value => $text) {
        $out .= "<option value='" . e((string)$value) . "'" . ($selected !== null && (string)$value === (string)$selected ? ' selected' : '') . '>' . e((string)$text) . '</option>';
    }
    return $out . '</select></div>';
}

/**
 * A form that acts in place and carries a token. $fields_html comes from staff_field() and staff_select(). $hidden is
 * name => value; $class 'danger' gives a red button; $token reuses one made with request_csrf_code().
 */
function staff_form(string $action, string $form_id, string $fields_html, string $button, array $hidden = [], string $class = '', ?string $token = null): string
{
    return play_form($action, $form_id, "<div class='sf-grid'>{$fields_html}</div><div class='sf-go'><button" . (str_contains($class, 'danger') ? " class='danger'" : '') . '>' . e($button) . '</button></div>', $hidden, trim('staff-form ' . $class), $token);
}

/** The same form reduced to one small button, for a table row. */
function staff_button(string $action, string $form_id, string $button, array $hidden = [], string $class = 'ghost', ?string $token = null): string
{
    return play_form($action, $form_id, "<button class='" . e($class) . "'>" . e($button) . '</button>', $hidden, 'staff-row-form', $token);
}

/** It worked. $message is plain text. */
function staff_done(string $message, string $back_href = ''): string
{
    return play_outcome('win', 'Done', e($message) . ($back_href !== '' ? " <a href='" . e($back_href) . "'>Go back</a>" : ''));
}

/** It did not happen, and why. $message is plain text. */
function staff_error(string $message, string $back_href = ''): string
{
    return play_outcome('info', 'Nothing changed', e($message) . ($back_href !== '' ? " <a href='" . e($back_href) . "'>Go back</a>" : ''));
}

/** A table. $headers are plain text; $rows is a list of lists of cells that are ALREADY SAFE HTML. On a phone each row becomes a block. */
function staff_table(array $headers, array $rows, string $empty = 'Nothing here.'): string
{
    if (!$rows) {
        return "<p class='quiet'>" . e($empty) . '</p>';
    }
    $out = "<div class='staff-scroll'><table class='table staff-table'><thead><tr>";
    foreach ($headers as $th) {
        $out .= '<th scope="col">' . e((string)$th) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    $names = array_values($headers);
    foreach ($rows as $row) {
        $out .= '<tr>';
        foreach (array_values($row) as $i => $cell) {
            $out .= "<td data-th='" . e((string)($names[$i] ?? '')) . "'>" . $cell . '</td>';
        }
        $out .= '</tr>';
    }
    return $out . '</tbody></table></div>';
}

/** Stop unless this member of staff holds the permission (or any one of a list). Call it on every action, not only on the form. */
function staff_need(string|array $permission): void
{
    foreach ((array)$permission as $one) {
        if (check_access($one)) {
            return;
        }
    }
    page_stop('Not your department', 'Your role does not cover this page.', 'lock', 'staff.php', 'Staff panel');
}

/** True when this form was posted with a good token. When it was posted with a bad one, $said gets the reason. */
function staff_sent(string $form_id, string &$said): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    if (!verify_csrf_code($form_id, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        return false;
    }
    return true;
}
