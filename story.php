<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: the story, a chapter at a time.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
require_once('engine/story/scenes.php');
require_once('engine/story/pictures.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('story', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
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
$at = story_now($ir);
$row = $at['row'] ?? story_row($ir);
$choices = $row['choices'];
$total = count(MCC_STORY);
$n = $at['n'] ?? $total + 1;
$end = in_array($choices['end'] ?? '', array_keys(MCC_STORY[$total]['picks']), true) ? $choices['end'] : 'burn';
$who = fn (string $k): string => str_replace('"', '&quot;', MCC_STORY_CAST[$k][0]);

echo $said . "<article class='st'><header class='st-head'>" . story_picture($at === null ? $end : $n) . "<div class='st-title'>";
if ($at === null) {
    echo '<p>The end</p><h3>Morning</h3>';
} else {
    echo "<p>Chapter {$n} of {$total}</p><h3>" . story_quotes(MCC_STORY[$n]['title']) . '</h3>';
}
echo '</div></header>';
if ($at === null) {
    echo "<div class='st-body'><div class='st-text'>" . story_text(MCC_STORY_SCENES[$end]['scene'], $choices) . "</div><aside class='st-slip'><h4>How it went</h4><ul class='st-went'>";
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
        foreach (['money' => fn ($v) => money_formatter($v), 'crystals' => fn ($v) => $v . ($v === 1 ? ' crystal' : ' crystals'), 'exp' => fn ($v) => number_format($v) . ' EXP'] as $k => $f) {
            if (($pay[$k] ?? 0) > 0) {
                $out[] = $f($pay[$k]);
            }
        }
        return implode(', ', $out);
    };
    echo "<div class='st-body'><div class='st-text'><figure>" . art_face_img(MCC_STORY_CAST[$ch['who']][1], 72) . "<figcaption>{$who($ch['who'])}</figcaption></figure>" . story_text(MCC_STORY_SCENES[$n]['scene'], $choices);
    if ($at['done']) {
        echo "<div class='st-after'>" . story_text(MCC_STORY_SCENES[$n]['after'], $choices) . '</div>';
    }
    echo "</div><aside class='st-slip" . ($at['done'] ? ' ready' : '') . "'><h4>" . ($at['done'] ? (isset($ch['picks']) ? 'Your move' : 'All done') : 'To do') . '</h4>' . story_asks_html($at['asks']);
    if ($at['done']) {
        $token = request_csrf_code('story');
        if (isset($ch['picks'])) {
            echo '<p>Pays ' . $pays($ch['pays']) . '. What you choose adds to it, and will be remembered.</p>';
            foreach ($ch['picks'] as $k => $p) {
                echo play_form('story.php', 'story', '<button>' . story_quotes($p['say']) . '<small>+ ' . $pays($p['pays']) . '</small></button>', ['chapter' => $n, 'pick' => $k], 'st-pick', $token);
            }
        } else {
            echo '<p>Pays ' . $pays($ch['pays']) . '.</p>' . play_form('story.php', 'story', "<button class='big'>" . story_quotes($ch['go']) . '</button>', ['chapter' => $n], '', $token);
        }
    } else {
        echo '<p>Pays ' . $pays($ch['pays']) . (isset($ch['picks']) ? ', and then there is a choice to make' : '') . '.</p>';
    }
    echo '</aside></div>';
}
echo '</article>';
// the chapters so far, to read again; the ones to come are only numbers
echo "<section class='st-list'>";
foreach (MCC_STORY as $i => $c) {
    if (isset(MCC_STORY_ACTS[$i])) {
        echo ($i > 1 ? '</ol>' : '') . '<h4>' . story_quotes(MCC_STORY_ACTS[$i]) . '</h4><ol>';
    }
    if ($i < $n) {
        $note = $c['picks'][$choices[$c['pick'] ?? ''] ?? '']['note'] ?? '';
        echo "<li class='past'><details id='st-{$i}'><summary><b>{$i}</b><span>" . story_quotes($c['title']) . '</span>' . ($note !== '' ? '<small>' . story_quotes($note) . '</small>' : '') . "</summary><div class='st-text'>"
            . story_text(MCC_STORY_SCENES[$i]['scene'], $choices) . story_text(MCC_STORY_SCENES[$i]['after'], $choices) . '</div></details></li>';
    } else {
        echo '<li' . ($i === $n ? " class='here' aria-current='step'" : '') . "><b>{$i}</b><span>" . ($i === $n ? story_quotes($c['title']) . '<small>You are here</small>' : 'Not yet') . '</span></li>';
    }
}
echo '</ol></section>';
$h->endpage();
