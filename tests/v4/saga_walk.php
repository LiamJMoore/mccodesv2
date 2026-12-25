<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: read The Fourth Column many times over with nobody at the desk, and say what is wrong with it. No database rows are touched.
 *
 *     php tests/v4/saga_walk.php [how many times]
 *
 * Every way on is taken at random and every test goes either way. Prints JSON: faults in the text, scenes with nothing to
 * press, endings and letters reached, scenes never seen, and marks that a condition asks for and nothing ever sets.
 */
$MCC_BOOT = 'public';
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
$times = max(1, (int)($argv[1] ?? 2000));
$bad = saga_faults();
$ends = $post = $seen = $set = $asked = $values = [];
$scenes = $words = $needs = 0;
$look = function (array $ifs) use (&$asked): void {
    foreach ($ifs as [$k, $t, $v]) {
        foreach ($t === '=' || $t === '!=' ? explode(',', $v) : [''] as $one) {
            $asked["{$k}={$one}"] = [$k, $one];
        }
    }
};
$old = [['finch', ['kept', 'told']], ['crane', ['took', 'refused']], ['end', ['burn', 'give', 'keep']]];
for ($t = 0; $t < $times; $t++) {
    $marks = [];
    foreach ($old as [$k, $v]) {
        $marks[$k] = $v[random_int(0, count($v) - 1)];
        $values["{$k}={$marks[$k]}"] = 1;
    }
    for ($n = 1; $n <= MCC_SAGA_LAST; $n++) {
        $marks['ch'] = $n - 1;
        for ($at = 'start', $steps = 0; $at !== 'end'; $steps++) {
            $s = saga_scenes($n)[$at];
            $seen["{$n}.{$at}"] = 1;
            $scenes++;
            foreach ($s['text'] as [$if, , $w]) {
                $look($if);
                $words += saga_holds($if, $marks) ? str_word_count($w) : 0;
            }
            $can = array_values(array_filter($s['options'], fn (array $o): bool => saga_holds($o['if'], $marks)));
            array_map(fn (array $o) => $look($o['if']), $s['options']);
            if (!$can || $steps > 60) {
                $bad["{$n}.{$at}"] = "chapter {$n}, {$at}: " . ($can ? 'goes round for ever' : 'nothing to press with ' . json_encode($marks));
                break 2;
            }
            $o = $can[random_int(0, count($can) - 1)];
            $needs += $o['need'] !== '' ? 1 : 0;
            $way = $o['ways'][random_int(0, count($o['ways']) - 1)];
            foreach ($way['does'] as [$k, $sign, $v]) {
                $marks[$k] = $sign === '+' ? (int)($marks[$k] ?? 0) + (int)$v : $v;
                $values[$sign === '+' ? "{$k}=" : "{$k}={$v}"] = 1;
            }
            $at = $way['to'];
        }
        $marks['ch'] = $n;
        foreach (saga_letters() as $key => $l) {
            $look($l['if']);
            if ($l['after'] === $n && saga_holds($l['if'], $marks)) {
                $post[$key] = ($post[$key] ?? 0) + 1;
                if ($l['options']) {
                    foreach ($l['options'][random_int(0, count($l['options']) - 1)]['ways'][0]['does'] as [$k, $sign, $v]) {
                        $marks[$k] = $sign === '+' ? (int)($marks[$k] ?? 0) + (int)$v : $v;
                        $values[$sign === '+' ? "{$k}=" : "{$k}={$v}"] = 1;
                    }
                }
            }
        }
    }
    $ends[$marks['ending'] ?? '?'] = ($ends[$marks['ending'] ?? '?'] ?? 0) + 1;
}
foreach (saga_people() as $p) {
    foreach ($p['lines'] as [$if]) {
        $look($if);
    }
}
$all = [];
for ($n = 1; $n <= MCC_SAGA_LAST; $n++) {
    foreach (saga_scenes($n) as $k => $_) {
        $all[] = "{$n}.{$k}";
    }
}
$never = array_values(array_filter(array_keys($asked), fn (string $k): bool => !isset($values[$k]) && !str_starts_with($k, 'ch=')));
echo json_encode(['faults' => array_values($bad), 'ends' => $ends, 'letters_never' => array_values(array_diff(array_keys(saga_letters()), array_keys($post))), 'scenes_never' => array_values(array_diff($all, array_keys($seen))),
    'never_set' => $never, 'scenes' => count($all), 'scenes_each' => round($scenes / $times, 1), 'words_each' => (int)round($words / $times), 'needs_each' => round($needs / $times, 1), 'letters' => count(saga_letters())]), "\n";
