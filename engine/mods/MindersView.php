<?php
declare(strict_types=1);

/** How bodyguards look: the wall they stand against, the day and night of who is on, and the sheet about one of them. Rules in Minders.php, css/page/bodyguards.css. */

/** What somebody is doing now, in words: [words, tone]. */
function minder_state_words(array $m, int $now): array
{
    $at = fn (string $k): string => (int)$m[$k] - $now > 20 * 3600 ? date('D H:i', (int)$m[$k]) : date('H:i', (int)$m[$k]);
    return match (minder_state($m, $now)) {
        'hurt' => ['Hurt until ' . $at('hurt_until'), 'bad'],
        'training' => ['Learning until ' . $at('train_until'), 'even'],
        'unpaid' => ['Not working: unpaid', 'bad'],
        'idle' => ['No post', 'bad'],
        'asleep' => ['Asleep', 'even'],
        'late' => ['Not here yet', 'bad'],
        'drunk' => ['Here, and drunk', 'bad'],
        'winded' => ['Getting their breath back', 'even'],
        default => [$m['post'] === 'street' ? 'Beside you' : 'At the house', 'good'],
    };
}

/** People standing against the wall. $all: [[person, link, small print, tone, on, faded], ...]; $room: places still to fill */
function minder_wall(array $all, int $room = 0): string
{
    $o = '';
    foreach ($all as [$p, $href, $small, $tone, $on, $faded]) {
        $first = explode(' ', (string)$p['name'])[0];
        $o .= "<li class='" . ($on ? 'on' : '') . ($faded ? ' faded' : '') . "'><a href='" . e($href) . "'" . ($on ? " aria-current='true'" : '') . '>' . minder_figure($p, 150)
            . '<b>' . e($first) . '</b><span>' . e(MCC_MINDER_TRADES[$p['trade']][0]) . "</span><small class='t-{$tone}'>{$small}</small></a></li>";
    }
    return "<ol class='wall'>{$o}" . ($room ? "<li class='room'><a href='bodyguards.php?hall=1'><b>Hire</b><span>Room for " . ($room === 1 ? 'one more' : "{$room} more") . '</span></a></li>' : '') . '</ol>';
}

/** Twenty-four hours from eight in the morning: who is on, and where nobody is. */
function minder_rota(array $staff, int $now): string
{
    [, $which, $in] = minder_shift($now);
    $rows = '';
    foreach (['street' => 'With you', 'house' => 'At the house'] as $post => $label) {
        $rows .= "<div class='rota-row'><b>{$label}</b>";
        foreach (['day', 'night'] as $shift) {
            $who = [];
            foreach ($staff as $m) {
                if ($m['post'] === $post && $m['shift'] === $shift) {
                    $who[] = "<a href='bodyguards.php?m={$m['id']}' class='st-" . minder_state($m, $now) . "'>" . e(explode(' ', (string)$m['name'])[0]) . '</a>';
                }
            }
            $rows .= "<div class='turn {$shift}" . ($shift === $which ? ' now' : '') . ($who ? '' : ' none') . "'>" . ($who ? implode(' ', $who) : 'Nobody') . '</div>';
        }
        $rows .= '</div>';
    }
    $pc = round(($in + ($which === 'night' ? 43200 : 0)) / 864, 1);
    return "<section class='rota' style='--at:{$pc}%'><div class='rota-hours'><span></span><span>08:00</span><span>20:00</span></div>{$rows}<div class='rota-now' aria-hidden='true'><i></i></div><p class='sr'>It is " . date('H:i', $now) . ", the {$which} shift.</p></section>";
}

/** Marks out of five. */
function minder_pips(int $grade, int $top = 0): string
{
    $o = '';
    for ($i = 1; $i <= MCC_MINDER_GRADES; $i++) {
        $o .= "<i class='" . ($i <= $grade ? 'on' : ($i <= $top ? 'may' : '')) . "'></i>";
    }
    return "<span class='pips' role='img' aria-label='Grade {$grade} of " . MCC_MINDER_GRADES . "'>{$o}</span>";
}

/** The sheet's head: the figure, and what anybody can see. */
function minder_sheet(array $m, string $under, string $body): string
{
    return "<section class='sheet' id='sheet'><div class='stand'>" . minder_figure($m, 230) . "</div><div class='about'><header><h4>" . e($m['name']) . '</h4><p>' . minder_pips((int)$m['grade'], (int)$m['top']) . ' ' . minder_title($m) . "{$under}</p></header>{$body}</div></section>";
}

/** What they are good for, in plain numbers. */
function minder_use(array $m): string
{
    $w = minder_worth($m);
    $say = fn (float|int $n): string => rtrim(rtrim(number_format((float)$n, 1), '0'), '.') . '%';
    return "<dl class='use'><div><dt>Puts somebody off</dt><dd>{$say($w['stare'])}</dd></div><div><dt>Gets in the way of a blow</dt><dd>{$say($w['block'])}, at most " . ($w['most'] === 1 ? 'one' : ($w['most'] === 2 ? 'two' : 'three')) . " a fight</dd></div><div><dt>Gets you out before you drop</dt><dd>{$say($w['away'])}</dd></div></dl>";
}

/** Somebody in the hall. */
function minder_candidate(array $p, array $hall, int $place, Closure $form): string
{
    $asked = '';
    foreach ($p['asked'] as $a) {
        $asked .= '<dt>' . e(MCC_MINDER_ASKS[$a][0]) . '</dt><dd>' . minder_answer($p, $a) . '</dd>';
    }
    $left = MCC_MINDER_ASK - count($p['asked']);
    $asks = '';
    if ($left > 0 && !$p['taken']) {
        foreach (MCC_MINDER_ASKS as $k => [$q]) {
            $asks .= in_array($k, $p['asked'], true) ? '' : "<button type='submit' name='what' value='{$k}' class='ghost'>" . e($q) . '</button>';
        }
        $asks = "<div class='asks'><h5>" . ($left === 2 ? 'Ask two questions' : 'Ask one more') . "</h5><p>Everybody in this room has something wrong with them. The right question brings it out.</p>" . $form($asks, ['do' => 'ask', 'place' => $place], 'askform') . '</div>';
    }
    $trade = MCC_MINDER_TRADES[$p['trade']];
    return minder_sheet($p, '', "<p class='line'>{$trade[1]} {$trade[2]}</p>"
        . "<dl class='traits'><div><dt>" . MCC_MINDER_TEMPERS[$p['temper']][0] . '</dt><dd>' . MCC_MINDER_TEMPERS[$p['temper']][1] . '</dd></div></dl>'
        . ($asked !== '' ? "<dl class='talk'>{$asked}</dl>" : '') . $asks
        . ($p['taken'] ? "<p class='line'>They work for you now, or did.</p>" : "<div class='deal'>" . $form("<button type='submit' class='big'>Hire for " . money_formatter($p['wage']) . ' a week</button><small>The first week is paid now.</small>', ['do' => 'hire', 'place' => $place, 'day' => $hall['day']], '') . '</div>'));
}

/** Somebody who works for the player. */
function minder_own(array $m, int $now, Closure $form): string
{
    $id = (int)$m['id'];
    [$state, $tone] = minder_state_words($m, $now);
    [$heart, $ht] = minder_heart((int)$m['loyal']);
    $known = minder_known($m, $now);
    $trade = MCC_MINDER_TRADES[$m['trade']];
    $traits = '<div><dt>' . $trade[0] . '</dt><dd>' . $trade[2] . '</dd></div><div><dt>' . MCC_MINDER_TEMPERS[$m['temper']][0] . '</dt><dd>' . MCC_MINDER_TEMPERS[$m['temper']][1] . '</dd></div>'
        . ($known ? "<div class='flaw'><dt>" . MCC_MINDER_FLAWS[$m['flaw']][0] . '</dt><dd>' . MCC_MINDER_FLAWS[$m['flaw']][1] . '</dd></div>' : "<div class='flaw'><dt>Something</dt><dd>You have not worked out what is wrong with them yet.</dd></div>");

    $posts = '';
    foreach (['street:day' => ['With you', 'by day'], 'street:night' => ['With you', 'by night'], 'house:day' => ['The house', 'by day'], 'house:night' => ['The house', 'by night'], ':night' => ['Nothing', 'for now']] as $k => [$a, $b]) {
        $on = $m['post'] === '' ? $k === ':night' : $k === "{$m['post']}:{$m['shift']}";
        $posts .= "<button type='submit' name='where' value='{$k}' class='ghost" . ($on ? ' on' : '') . "'" . ($on ? " aria-pressed='true'" : '') . "><b>{$a}</b><small>{$b}</small></button>";
    }
    $left = (int)$m['paid_until'] - $now;
    $owed = $left <= 0;
    $soon = $left < 2 * 86400;
    $pay = $owed ? "<b class='t-bad'>Owed since " . date('D j M', (int)$m['paid_until']) . '.</b> ' . ($left + MCC_MINDER_GRACE > 0 ? 'They stop turning up tomorrow.' : 'They are gone by ' . date('D j M', (int)$m['paid_until'] + MCC_MINDER_QUIT) . '.') : 'Paid until ' . date('D j M, H:i', (int)$m['paid_until']) . '.';
    $money = "<section><h5>Money</h5>" . ($soon ? '' : "<p>{$pay}</p>") . "<div class='row'>"
        . ((int)$m['bonus'] <= $now - MCC_MINDER_WEEK && !$owed ? $form("<button type='submit' class='ghost'>A bonus, " . money_formatter(intdiv((int)$m['wage'], 4)) . '</button>', ['do' => 'bonus', 'm' => $id]) : '')
        . $form("<button type='submit' class='ghost'>" . ((int)$m['auto'] ? 'Stop paying by itself' : 'Pay by itself') . '</button>', ['do' => (int)$m['auto'] ? 'hand' : 'auto', 'm' => $id]) . '</div>'
        . '<small>' . ((int)$m['auto'] ? 'The wage comes out of your pocket when it falls due, if it is there.' : money_formatter((int)$m['wage']) . ($m['flaw'] === 'cards' && $known ? ' every five days.' : ' a week.')) . '</small></section>';

    $wants = $soon ? "<section class='" . ($owed ? 'mend' : 'mend soon') . "'><h5>Wages</h5><p>{$pay}</p>" . $form("<button type='submit'>Pay " . money_formatter((int)$m['wage']) . '</button>', ['do' => 'pay', 'm' => $id]) . '</section>' : '';

    $talked = (int)$m['talked'] > $now - MCC_MINDER_TALK;
    $talk = '<section><h5>Get to know them</h5>' . ($talked ? '<p>You talked ' . talk_ago((int)$m['talked'], $now) . '. Leave them be until ' . date('H:i', (int)$m['talked'] + MCC_MINDER_TALK) . '.</p>'
        : $form("<button type='submit' name='about' value='past' class='ghost'>Ask about before</button><button type='submit' name='about' value='work' class='ghost'>Walk the block</button><button type='submit' name='about' value='nothing' class='ghost'>Buy them a drink</button>", ['do' => 'talk', 'm' => $id], 'row'));
    $past = array_slice(MCC_MINDER_PAST[$m['trade']], 0, (int)$m['know']);
    $talk .= $past ? "<ol class='past'><li>" . implode('</li><li>', array_map('e', $past)) . '</li></ol>' : '';
    $talk .= '</section>';

    $mend = '';
    if ((int)$m['hurt_until'] > $now) {
        $mend = "<section class='mend'><h5>Hurt</h5><p>Off their feet until " . date('D H:i', (int)$m['hurt_until']) . '.' . ((int)$m['doctor'] ? ' The doctor has been.' : '') . '</p>'
            . ((int)$m['doctor'] ? '' : $form("<button type='submit'>Send a doctor, " . money_formatter(minder_doctor_fee($m)) . '</button>', ['do' => 'doctor', 'm' => $id]) . '<small>A third of the time, and they do not forget it.</small>') . '</section>';
    }
    $learn = '';
    if ((int)$m['grade'] < (int)$m['top'] && minder_state($m, $now) !== 'hurt') {
        [$cost, $days, $wage] = minder_lesson($m);
        $learn = '<section><h5>Teach them</h5><p>Grade ' . ((int)$m['grade'] + 1) . ' after ' . $days . ($days === 1 ? ' day' : ' days') . ' away. They will want ' . money_formatter($wage) . ' a week.</p>'
            . $form("<button type='submit' class='ghost'>Send them, " . money_formatter($cost) . '</button>', ['do' => 'train', 'm' => $id]) . '</section>';
    }
    $done = (int)$m['blows'] + (int)$m['saves'] > 0 ? ((int)$m['blows'] ? number_format((int)$m['blows']) . ((int)$m['blows'] === 1 ? ' blow taken for you.' : ' blows taken for you.') : '') . ((int)$m['saves'] ? ' ' . ((int)$m['saves'] === 1 ? 'Saved you once.' : 'Saved you ' . (int)$m['saves'] . ' times.') : '') : 'Nothing has happened yet. That is what you are paying for.';
    $days = minder_days($m, $now);

    return minder_sheet($m, " <span class='tag " . ['good' => 'good', 'bad' => 'bad', 'even' => ''][$tone] . "'>{$state}</span>",
        "<div class='gauge'><span>{$heart}</span><b>" . (int)$m['loyal'] . "</b><span class='bar' style='--v:" . (int)$m['loyal'] . '%;--c:var(--' . ['good' => 'good', 'bad' => 'bad', 'even' => 'acc'][$ht] . ")'><i></i></span></div>"
        . $wants . $mend . "<section class='posts'><h5>Post</h5>" . $form($posts, ['do' => 'post', 'm' => $id], 'postform') . '</section>'
        . "<dl class='traits'>{$traits}</dl>" . minder_use($m) . "<p class='line'>With you " . ($days === 1 ? 'since today' : "{$days} days") . ". {$done}</p>"
        . "<div class='desk'>{$money}{$talk}{$learn}</div>"
        . "<details class='leave'><summary>Let them go</summary>" . $form('<p>They take their coat. What you have paid is theirs.</p><button type="submit" class="danger">Let ' . e(explode(' ', (string)$m['name'])[0]) . ' go</button>', ['do' => 'fire', 'm' => $id]) . '</details>');
}

/** On the face-off: who is standing next to them, and what that means. */
function minder_warning(array $m, int $target, string $name): string
{
    $talks = $m['flaw'] === 'talks' ? ' ' . e(explode(' ', (string)$m['name'])[0]) . ' has been telling everyone who will listen: &ldquo;' . minder_heart((int)$m['loyal'])[0] . '&rdquo; is about the size of it, and the ' . $m['shift'] . ' shift is all there is.' : '';
    return "<p class='minder-note'>" . ui_icon('shield', 22) . '<span><b>' . e($m['name']) . '</b> is standing with ' . e($name) . ': ' . lcfirst(minder_title($m)) . ". They may get in the way of a blow or two, and after that they need an hour.{$talks}</span> <a class='btn ghost' href='bodyguards.php?buy={$target}'>Have a word</a></p>";
}
