<?php
declare(strict_types=1);

/**
 * LMCodes: films of a night in the Drafting Room (engine/mods/DraftsNight.php), played on the blueprint of the job.
 *
 * A FILM MUST NOT GIVE AWAY THE ANSWER. The job is on the board, anybody may still try it, and a plan that is taken back can go up again: so this
 * holds for every job and everybody who makes a film, whoever drew it. What is in one is what the board shows (the floor without its plates
 * and loose boards, and where everybody stands at the start), and then the way through is rubbed out. No square, no turn it happened on, no lock,
 * key, switch or coin that was used is said or stored: only that somebody saw them, that the vault is open, and how it ended, spaced evenly. There
 * is one stretch that is shown as it was: the last few steps before a guard or a camera had them, when the vault was still shut. That is a way
 * not to go, with only whoever stood near by. Neither the plate that rang nor anything else in the floor is marked on it.
 *
 * Whoever drew it is in the film, by name if they allow it, and can have it taken down. What they called it is not: no player's words are.
 */
const MCC_REPLAY_LAST = 5;                 // steps that are shown of a night that went wrong
const MCC_REPLAY_NEAR = 6;                 // squares away that a guard or a camera is still in the picture

/** A piece of the drawing with its colours on it and its marks written out, so that it can stand on any page and be painted. */
function replay_drawn(string $svg): string
{
    static $ink = ['vp-floor' => "fill='#17334A'", 'vp-grid' => "fill='none' stroke='#27506D' stroke-width='.6'", 'vp-wall' => "fill='#0F2233'", 'vp-hatch' => '', 'vp-edge' => "fill='none' stroke='#A9C4D8' stroke-width='1.7' stroke-linecap='square'",
        'vp-frame' => "fill='none' stroke='#A9C4D8' stroke-width='2.6'", 'vp-gap' => "fill='#1D3F5A'", 'vp-jamb' => "fill='none' stroke='#A9C4D8' stroke-width='1.7'", 'vp-leaf' => "fill='#A9C4D8'", 'vp-lock' => "fill='#E3B53A'", 'vp-steel' => "fill='#DCE7EE'",
        'vp-line' => "fill='none' stroke='#0A1826'", 'vp-dark' => "fill='#0A1826'", 'vp-glass' => "fill='#3F6F8F' stroke='#BFE0F2'", 'vp-shine' => "fill='none' stroke='#EAF6FC'", 'vp-safe' => "fill='#E3B53A'", 'vp-dial' => "fill='none' stroke='#181204' stroke-width='1.5'", 'vp-hub' => "fill='#181204'",
        'vp-key' => "fill='none' stroke='#F2CF6B' stroke-width='2.2' stroke-linecap='round'", 'vp-box' => "fill='#5C7E97'", 'vp-slot' => "fill='#0A1826'", 'vp-lever' => "fill='#EF6A62'", 'vp-go' => "fill='#4CC38A'", 'vp-out' => "fill='#7BC8A3'", 'vp-cam' => "fill='#EF6A62'", 'vp-lens' => "fill='#F9A7A1'",
        'vp-lamp' => "fill='#FFFFFF'", 'vp-body' => "fill='#B8413B'", 'vp-head' => "fill='#EF6A62'", 'vp-peak' => "fill='#181204'", 'vp-coat' => "fill='#8D6A1C'", 'vp-brim' => "fill='#E3B53A'", 'vp-crown' => "fill='#8D6A1C'", 'vp-ink' => "stroke='#0A1826' stroke-width='1'"];
    static $marks = null;
    if ($marks === null) {
        preg_match_all("~<symbol id='vp-(\w+)'[^>]*>(.*?)</symbol>~s", draft_symbols(), $all, PREG_SET_ORDER);
        $marks = array_column($all, 2, 1);
    }
    $svg = (string)preg_replace(["~<path class='vp-hatch'[^>]*/>~", "/ data-[lc]='[^']*'/"], '', $svg);
    $svg = (string)preg_replace_callback("~<use href='#vp-(\w+)'( transform='[^']*')?/>~", fn (array $m): string => '<g' . ($m[2] ?? '') . '>' . ($marks[$m[1]] ?? '') . '</g>', $svg);
    return (string)preg_replace_callback("/class='(vp-[^']+)'/", fn (array $m): string => implode(' ', array_map(fn (string $c): string => $ink[$c] ?? '', explode(' ', $m[1]))), $svg);
}

/** Strokes on a wall, five and five, from the top: one for each turn. */
function replay_tally(int $n): string
{
    $o = '';
    $r = art_random(41);
    for ($i = 0; $i < $n; $i++) {
        $x = intdiv($i, 5) % 6 * 78;
        $y = intdiv($i, 30) * 62;
        $o .= "<path data-n='{$i}' d='" . ($i % 5 === 4 ? 'M' . ($x - 9) . ' ' . ($y + 36 + $r(-3, 3)) . 'L' . ($x + 50) . ' ' . ($y + 8 + $r(-3, 3)) : 'M' . ($x + $i % 5 * 12 + $r(-1, 2)) . ' ' . ($y + $r(-3, 2)) . 'l' . $r(-2, 2) . ' ' . (44 + $r(-3, 3))) . "' stroke='#DCE9F2' stroke-width='4' stroke-linecap='round'/>";
    }
    return "<g class='tally'>{$o}</g>";
}

function replay_stage_draft(array $film): string
{
    $s = $film['show'];
    $clip = end($s['clip']) ?: null;
    $at = fn (int $c): string => ($c % MCC_DRAFT_W * 20 + 10) . ' ' . (intdiv($c, MCC_DRAFT_W) * 20 + 10);
    $token = fn (string $mark, int $c, int $dir, string $more): string => "<g {$more} transform='translate({$at($c)}) rotate(" . $dir * 90 . ")'>" . replay_drawn("<use href='#vp-{$mark}'/>") . '</g>';
    $door = (int)strpos($s['map'], 'E');
    $me = $clip['me'] ?? [$door, 0];
    // rubbed out, square by square, with the side of a thumb
    $r = art_random(replay_seed($film));
    $fog = '';
    for ($c = 0; $c < MCC_DRAFT_W * MCC_DRAFT_H; $c++) {
        $x = $c % MCC_DRAFT_W * 20;
        $y = intdiv($c, MCC_DRAFT_W) * 20;
        $far = $clip === null ? ($c === $door ? 0 : 9) : max(abs($me[0] % MCC_DRAFT_W - $c % MCC_DRAFT_W), abs(intdiv($me[0], MCC_DRAFT_W) - intdiv($c, MCC_DRAFT_W)));
        $a = $r(-5, 5);
        $fog .= "<path data-f='{$c}' d='M" . ($x - 5 + $a) . ' ' . ($y + 21) . 'L' . ($x + 25 + $a) . ' ' . ($y - 1 + $r(-3, 3)) . "' stroke='" . ['#4C6C82', '#52718A', '#48677D'][$r(0, 2)] . "' stroke-width='" . $r(15, 21) . "' stroke-linecap='round' opacity='" . ($far <= 2 ? 0 : ($far === 3 ? .4 : .8)) . "'/>";
    }
    $watch = $sees = '';
    foreach ($s['watch'] as $k => [$sort, $c, $dir]) {
        $here = $clip['w'][$k] ?? null;
        $watch .= $token($sort === 'g' ? 'guard' : 'cam', $here[0] ?? $c, $here[1] ?? $dir, "data-w='{$k}'" . ($here === null ? " opacity='0'" : ''));
        $sees .= $here === null ? '' : draft_cells($here[2]);
    }
    $open = "<path d='M-9 -9H9V9H-9z' fill='#0A1826' stroke='#0A1826'/><path d='M-9 -9L-3 -6V6L-9 9z' fill='#E3B53A' stroke='#0A1826'/><path d='M-13 -13H13V13H-13z' fill='none' stroke='#F2CF6B' stroke-width='2'/>";
    $doors = '';
    foreach (['E', 'X'] as $d) {
        $doors .= ($c = strpos($s['map'], $d)) === false ? '' : "<g transform='translate({$at($c)})'><path d='M-13 -13H13V13H-13z' fill='none' stroke='#4CC38A' stroke-width='3'/></g>";
    }
    $x = $clip !== null && $s['by'] >= 0 && isset($clip['w'][$s['by']]) ? "<path class='stare' d='M{$at($clip['w'][$s['by']][0])}L{$at($me[0])}' stroke='#FFD9D5' stroke-width='1.6' stroke-dasharray='4 3'/>" : '';
    $won = $s['won'];
    return "<path d='M0 0H1200V630H0z' fill='#1B1612'/><path d='M0 158H1200M0 330H1200M0 512H1200' stroke='#120E0B' stroke-width='5'/><path d='M300 158V330M940 0V158M720 330V512M180 512V630M1040 512V630' stroke='#120E0B' stroke-width='4'/>"
        . "<g class='sheet'><path d='M88 26L612 18L618 606L82 612z' fill='#0D0A08'/><path d='M78 14H602V604H78z' fill='#0F2233'/><g transform='translate(101 28) scale(1.99)'>" . replay_drawn(draft_building($s['map'])) . "<path class='sees' d='{$sees}' fill='#EF6A62' opacity='.26'/><g class='who'>{$watch}</g>"
        . $token('me', $me[0], $me[1], "class='me'") . "<g class='rub'>{$fog}</g>{$x}<g class='vault' transform='translate({$at((int)strpos($s['map'], 'V'))})' opacity='" . ($won ? 1 : 0) . "'>{$open}</g><g class='doors' opacity='" . ($won ? 1 : 0) . "'>{$doors}</g></g>"
        . "<path d='M70 6h26v26h-26zM584 6h26v26h-26z' fill='#B8413B'/></g><g class='side'>" . replay_words(664, 166, 170, '#F1EDE2', (string)$s['turns'], " class='count'") . "<text x='668' y='208' font-size='27' font-weight='600' font-family='Barlow,sans-serif' fill='#C9C3B4'>turns inside</text><g class='out' transform='translate(676 262)'>" . replay_tally($s['turns']) . '</g></g>';
}

/** What a finished night leaves for a film: the steps before somebody was caught, or nothing. $s: how it ended. */
function replay_last_steps(array $plan, string $moves, array $s): array
{
    if ($s['st'] !== 'caught' || $s['by'] < 0 || $s['loot']) {
        return [];
    }
    $n = strlen($moves);
    $clip = [];
    $near = [];
    for ($k = max(0, $n - MCC_REPLAY_LAST); $k <= $n; $k++) {
        $v = draft_replay($plan, substr($moves, 0, $k));
        $w = [];
        foreach ($v['watch'] as $i => $_) {
            [$at, $dir] = draft_at($v, $i);
            $w[$i] = [$at, $dir, $v['sees'][$i]];
            if (max(abs($at % MCC_DRAFT_W - $v['at'] % MCC_DRAFT_W), abs(intdiv($at, MCC_DRAFT_W) - intdiv($v['at'], MCC_DRAFT_W))) <= MCC_REPLAY_NEAR) {
                $near[$i] = true;
            }
        }
        $clip[] = ['me' => [$v['at'], $v['dir']], 'w' => $w];
    }
    $near[$s['by']] = true;
    return array_map(fn (array $f): array => ['me' => $f['me'], 'w' => array_intersect_key($f['w'], $near)], $clip);
}

replay_offer('draft', [
    'name' => 'A night in the Drafting Room',
    'take' => function (int $userid, int $ref): array|string {
        $night = drafts_night($userid);
        if ($night === null || (int)$night['run']['no'] !== $ref || !in_array($night['run']['state'], ['out', 'caught'], true)) {
            return 'There is no film of that. It has to be the last night you were in, once it is over.';
        }
        ['run' => $run, 'job' => $d, 'plan' => $plan] = $night;
        if ($d['state'] !== 'out') {
            return $d['state'] === 'draft' ? 'It is still on your table. Put it on the board first.' : 'That job is not on the board any more.';
        }
        $s = draft_replay($plan, $run['moves']);
        if ($s === null) {
            return 'Nobody can make out what happened there.';
        }
        $n = strlen($run['moves']);
        $won = $s['st'] === 'out';
        $city = $d['city'] !== null;
        $people = [['u' => $userid]];
        if (!$city && (int)$d['userid'] !== $userid) {
            $people[] = ['u' => (int)$d['userid']];
        }
        $by = $city ? html_entity_decode(strip_tags(drafts_by($d)), ENT_QUOTES, 'UTF-8') : (count($people) > 1 ? '{1}' : '{0}');
        $job = $city ? html_entity_decode($d['name'], ENT_QUOTES, 'UTF-8') : '';
        $begin = draft_begin($plan);
        $watch = [];
        foreach ($begin['watch'] as $k => $w) {
            [$at, $dir] = draft_at($begin, $k);
            $watch[] = [$w[0], $at, $dir];
        }
        $count = fn (string $sort, string $one): string => ($c = count(array_filter($watch, fn (array $w): bool => $w[0] === $sort))) === 0 ? '' : (['', 'one', 'two', 'three', 'four', 'five'][$c] ?? $c) . " {$one}" . ($c === 1 ? '' : 's');
        $them = implode(' and ', array_filter([$count('g', 'guard'), $count('c', 'camera')]));
        $lines = [[$city ? "{$job}. {$by} drew it, and says it cannot be done." : "{$by} drew it, and says it cannot be done.", ''], ['{0} goes in at the front' . ($them === '' ? '.' : ", with {$them} in there."), ''],
            ['The way through is rubbed out. Somebody else may still want to try it.', '']];
        // the few things that happen to everybody, in the order they came, and not when
        $seen = $open = -1;
        for ($k = 1; $k <= $n; $k++) {
            $v = draft_replay($plan, substr($run['moves'], 0, $k));
            $seen = $seen < 0 && $v['nerve'] < 1 ? $k : $seen;
            $open = $open < 0 && $v['loot'] ? $k : $open;
        }
        $clip = replay_last_steps($plan, $run['moves'], $s);
        $mid = array_filter([$seen > 0 && (!$clip || $seen <= $n - MCC_REPLAY_LAST) ? [$seen, 'Something notices {0}. That is allowed once.', 'bad'] : null, $open > 0 ? [$open, 'The vault is open.', 'good'] : null]);
        usort($mid, fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $lines = [...$lines, ...array_map(fn (array $m): array => [$m[1], $m[2]], $mid)];
        if ($clip) {
            $lines[] = ['This is how it went wrong.', 'last'];
        }
        $lines[] = [match (true) {
            $won => $s['nerve'] > 0 ? "{0} is out, after {$n} turns. Nobody ever knew." : "{0} is out, after {$n} turns.",
            $s['by'] >= 0 => ($s['watch'][$s['by']][0] === 'g' ? 'A guard has {0}' : 'A camera has the face of {0}') . ($s['loot'] ? ', with the goods in both hands.' : '.'),
            $s['t'] >= MCC_DRAFT_DAWN => 'It gets light, with {0} still in there.',
            default => 'A bell rings, and it does not ring for {0} alone.',
        }, 'big'];
        return ['people' => $people, 'where' => $city ? "{$job}, the Drafting Room" : 'The Drafting Room', 'at' => (int)$run['began'] + (int)$run['secs'],
            'data' => ['map' => draft_floor($plan), 'watch' => $watch, 'turns' => $n, 'won' => $won, 'by' => $clip ? $s['by'] : -1, 'clip' => $clip, 'lines' => $lines, 'end' => $won ? 'Out, clean away' : 'Caught'],
            'titles' => array_values(array_filter([$city ? "{0} against {$job}" : (count($people) > 1 ? '{0} against {1}' : '{0} goes in'), $won ? "In and out in {$n}" : 'It looked easy on paper', $won ? 'They said it could not be done' : "{$n} turns inside"]))];
    },
    'recent' => function (int $userid): array {
        global $db;
        $r = $db->row("SELECT `r`.`no`, `r`.`state`, `r`.`began`, `r`.`secs`, `d`.`name`, `d`.`city` FROM `v4_draft_runs` AS `r` INNER JOIN `v4_drafts` AS `d` ON `d`.`id` = `r`.`design` AND `d`.`rev` = `r`.`rev` AND `d`.`state` = 'out' WHERE `r`.`userid` = ? AND `r`.`state` IN ('out', 'caught')", [$userid]);
        return $r === null ? [] : [[(int)$r['no'], $r['name'] . ($r['state'] === 'out' ? ', and out again' : ', where they caught you'), (int)$r['began'] + (int)$r['secs']]];
    },
    'own' => 1, 'stage' => 'replay_stage_draft', 'poster' => [1.02, 0, 0], 'script' => 'js/page/replay-draft.js',
    'tale' => fn (array $film): array => array_column($film['show']['lines'], 0),
]);
