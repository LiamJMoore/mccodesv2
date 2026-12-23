<?php
declare(strict_types=1);
/**
 * LMCodes: the story, a chapter at a time.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
require_once('engine/story/scenes.php');
require_once('engine/story/pictures.php');
$said = $fresh = '';
$at = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('story', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (in_str('do', 8, '', $_POST) === 'say') {
        $told = story_say($ir, in_int('chapter', 0, $_POST), in_str('node', 20, '', $_POST), in_int('way', -1, $_POST));
        if (is_string($told)) {
            $said = play_outcome('info', 'The moment has gone', e($told));
        } else {
            $at = $told['at'];
            $fresh = $told['won'] === null ? '' : play_outcome($told['won'] ? 'win' : 'lose', $told['won'] ? 'It came off' : 'It did not come off', "You had {$told['chance']} in 100." . ($told['won'] ? '' : ' It costs you nothing.'));
        }
    } else {
        $n = in_int('chapter', 0, $_POST);
        $paid = story_finish($ir, $n, in_str('pick', 12, '', $_POST));
        if (is_array($paid)) {
            foreach (['money', 'crystals', 'exp'] as $what) {
                $ir[$what] += $paid[$what];
            }
            $last = $n === count(MCC_STORY);
            $said = play_outcome($last ? 'jackpot' : 'win', $last ? 'The end' : story_quotes(MCC_STORY[$n]['title']) . ' is done', $last ? 'Of this one, anyway.' : 'Chapter ' . ($n + 1) . ' is open.', $paid);
        } else {
            $said = play_outcome('info', 'Not yet', e($paid));
        }
    }
}
$at ??= story_now($ir);
$row = $at['row'] ?? story_row($ir);
$choices = $row['choices'];
$played = story_played((int)$ir['userid']);
$now = story_marks($choices, $played);
$total = count(MCC_STORY);
$n = $at['n'] ?? $total + 1;
$end = in_array($choices['end'] ?? '', array_keys(MCC_STORY[$total]['picks']), true) ? $choices['end'] : 'burn';
$who = fn (string $k): string => str_replace('"', '&quot;', MCC_STORY_CAST[$k][0]);
$back = in_int('c', 0, $_GET);
$back = $back > 0 && $back < $n && story_moment_open($back, $at) ? $back : 0;          // a chapter that is behind them, for its moment
/** A chapter's own words, with its moment in its place. $ask is the token to play it with, or null to read it. What follows a question waits until it has been answered. */
$scene = function (int $i, ?string $ask, bool $after) use ($ir, $now, $played, $choices, $fresh): string {
    [$first, $rest] = preg_split('/\n\s*~\s*\n/', MCC_STORY_SCENES[$i]['scene']) + [1 => ''];
    $me = $played[$i] ?? story_played_row(null);
    $play = $ask !== null || $me['trail'] ? story_moment_html($i, $me, story_marks($choices, $played, $i), $ir, $ask, $ask !== null ? $fresh : '') : '';
    $go = $ask === null || $me['over'];
    return story_text($first, $now) . $play . ($go && $rest !== '' ? story_text($rest, $now) : '') . ($go && $after ? "<div class='st-after'>" . story_text(MCC_STORY_SCENES[$i]['after'], $now) . '</div>' : '');
};

echo $said . "<article class='st'><header class='st-head'>" . story_picture($back ?: ($at === null ? $end : $n)) . "<div class='st-title'>";
if ($back) {
    echo "<p>Chapter {$back}, again</p><h3>" . story_quotes(MCC_STORY[$back]['title']) . '</h3>';
} elseif ($at === null) {
    echo '<p>The end</p><h3>Morning</h3>';
} else {
    echo "<p>Chapter {$n} of {$total}</p><h3>" . story_quotes(MCC_STORY[$n]['title']) . '</h3>';
}
echo '</div></header>';
if ($back) {
    $over = $played[$back]['over'] ?? false;
    $cast = MCC_STORY[$back]['who'];
    echo "<div class='st-body'><div class='st-text'><figure>" . story_face($cast, 72) . "<figcaption>{$who($cast)}</figcaption></figure>" . $scene($back, request_csrf_code('story'), true)
        . "</div><aside class='st-slip" . ($over ? ' ready' : '') . "'><h4>" . ($over ? 'So that is what happened' : 'You never said') . '</h4>'
        . ($over ? "<ul class='st-went'><li>" . implode('</li><li>', array_map('saga_words', story_notes($back, $played[$back]))) . '</li></ul>'
            : '<p>This chapter is behind you, and nothing in it can be lost. But nobody asked you at the time what you did.</p>')
        . "<a class='btn st-on' href='story.php'>" . ($at === null ? 'Back to the end' : 'Back to where you are') . '</a></aside></div>';
} elseif ($at === null) {
    $small = '';
    foreach ($played as $i => $me) {
        $small .= $me['over'] ? '<li>' . implode(' ', array_map('saga_words', story_notes($i, $me))) . '</li>' : '';
    }
    $small = $small !== '' ? "<h4>The small things</h4><ol class='st-small'>{$small}</ol>" : '';
    echo "<div class='st-body'><div class='st-text'>" . story_text(MCC_STORY_SCENES[$end]['scene'], $now) . $small . "</div><aside class='st-slip'><h4>How it went</h4><ul class='st-went'>";
    foreach (MCC_STORY as $c) {
        if (isset($c['picks'][$choices[$c['pick'] ?? ''] ?? ''])) {
            echo '<li>' . story_quotes($c['picks'][$choices[$c['pick']]]['note']) . '</li>';
        }
    }
    echo "</ul><p>The city is still out there. So is everybody in it.</p>" . (function_exists('saga_choose') ? "<p>Three weeks later, something grey came under your door.</p><a class='btn st-on' href='saga.php'>The Fourth Column</a>" : '') . '</aside></div>';
} else {
    $ch = MCC_STORY[$n];
    $pays = function (array $pay): string {
        $out = [];
        foreach (['money' => fn ($v) => money_formatter($v), 'crystals' => fn ($v) => $v . ' gold', 'exp' => fn ($v) => number_format($v) . ' EXP'] as $k => $f) {
            if (($pay[$k] ?? 0) > 0) {
                $out[] = $f($pay[$k]);
            }
        }
        return implode(', ', $out);
    };
    echo "<div class='st-body'><div class='st-text'><figure>" . story_face($ch['who'], 72) . "<figcaption>{$who($ch['who'])}</figcaption></figure>";
    $open = story_moment_open($n, $at);
    $token = $open || $at['done'] ? request_csrf_code('story') : '';
    $waits = $open && !($played[$n]['over'] ?? false);
    echo $scene($n, $open ? $token : null, $at['done']);
    echo "</div><aside class='st-slip" . ($at['done'] ? ' ready' : '') . "'><h4>" . ($at['done'] ? (isset($ch['picks']) ? 'Your move' : 'All done') : 'To do') . '</h4>' . story_asks_html($at['asks']);
    if ($at['done']) {
        // a late moment is the end of its chapter, so the way past it is there and folded away
        $fold = $waits && story_moments()[$n]['when'] === 'late';
        echo $fold ? "<p>One thing is left, and it is up to you how it goes. It costs nothing, whatever you do.</p><details id='st-skip'><summary>Go on without it</summary>" : '';
        if (isset($ch['picks'])) {
            echo '<p>Pays ' . $pays($ch['pays']) . '. What you choose adds to it, and will be remembered.</p>';
            foreach ($ch['picks'] as $k => $p) {
                echo play_form('story.php', 'story', '<button>' . story_quotes($p['say']) . '<small>+ ' . $pays($p['pays']) . '</small></button>', ['chapter' => $n, 'pick' => $k], 'st-pick', $token);
            }
        } else {
            echo '<p>Pays ' . $pays($ch['pays']) . '.</p>' . play_form('story.php', 'story', "<button class='big'>" . story_quotes($ch['go']) . '</button>', ['chapter' => $n], '', $token);
        }
        echo $fold ? '</details>' : '';
    } else {
        echo '<p>Pays ' . $pays($ch['pays']) . (isset($ch['picks']) ? ', and then there is a choice to make' : '') . '.</p>';
    }
    echo '</aside></div>';
}
echo '</article>';
// the chapters so far, to read again; the ones to come are only numbers
echo "<section class='st-list'>";
$never = array_filter(range(1, min($n - 1, $total)), fn (int $i): bool => $i > 0 && $i < $n && !($played[$i]['over'] ?? false));
echo $never ? "<p class='st-never'>In " . (count($never) === 1 ? 'one of the chapters behind you' : 'some of the chapters behind you') . ' nobody ever asked what you did. You can go back and say, whenever you like.</p>' : '';
foreach (MCC_STORY as $i => $c) {
    if (isset(MCC_STORY_ACTS[$i])) {
        echo ($i > 1 ? '</ol>' : '') . '<h4>' . story_quotes(MCC_STORY_ACTS[$i]) . '</h4><ol>';
    }
    if ($i < $n) {
        $note = $c['picks'][$choices[$c['pick'] ?? ''] ?? '']['note'] ?? '';
        $over = $played[$i]['over'] ?? false;
        $did = $over ? implode(' ', array_map('saga_words', story_notes($i, $played[$i]))) : '';
        $note = implode('<br />', array_filter([$did, $note !== '' ? story_quotes($note) : '']));
        echo "<li class='past'><details id='st-{$i}'><summary><b>{$i}</b><span>" . story_quotes($c['title']) . '</span>' . ($note !== '' ? '<small>' . $note . '</small>' : '') . "</summary><div class='st-text'>" . $scene($i, null, true) . '</div></details>'
            . ($over || $i === $back ? '' : "<a class='st-back' href='story.php?c={$i}'>" . (isset($played[$i]) ? 'Finish what you were doing' : 'Go back') . "<span class='sr'> in " . story_quotes($c['title']) . '</span>' . '</a>') . '</li>';
    } else {
        echo '<li' . ($i === $n ? " class='here' aria-current='step'" : '') . "><b>{$i}</b><span>" . ($i === $n ? story_quotes($c['title']) . '<small>You are here</small>' : 'Not yet') . '</span></li>';
    }
}
echo '</ol></section>';
$h->endpage();
