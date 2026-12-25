<?php
declare(strict_types=1);
/**
 * The workshop: what is on the bench, what is missing, and where to get it. The work is in engine/mods/Crafting.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$recipes = craft_recipes();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('craft_make', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $times = max(1, min(100, in_int('times', 1, $_POST)));
        $r = $recipes[in_int('recipe', 0, $_POST)] ?? null;
        $why = craft_make($userid, in_int('recipe', 0, $_POST), (int)$ir['level'], $times);
        $said = $why === null ? play_outcome('win', 'Made!', 'You wipe your hands and pocket it.', ['item' => number_format((int)$r['result_qty'] * $times) . ' x ' . $r['result_name'], 'money' => -(int)$r['cost'] * $times]) : play_outcome('lose', 'Not made', e($why));
    }
}
$recipes = array_filter($recipes, fn (array $r): bool => $r['parts'] && $r['result_name'] !== null);
echo "<h3>Workshop</h3>{$said}";
if (!$recipes) {
    echo "<p class='quiet'>The workshop has no recipes yet. There is a bench, a vice and a kettle.</p>";
    $h->endpage();
    exit;
}
$have = craft_holdings($userid);
$cash = my_money((int)$userid)['money'];
$level = (int)$ir['level'];
$token = request_csrf_code('craft_make');
$need = [];
foreach ($recipes as $k => $r) {
    $recipes[$k]['stand'] = craft_stand($r, $have, $cash, $level);
    $need += $recipes[$k]['stand']['locked'] ? [] : $recipes[$k]['stand']['short'];
}
$sold = craft_sold_at(array_keys($need), (int)$ir['location']);
$ready = array_filter($recipes, fn (array $r): bool => $r['stand']['can'] > 0);
$wait = array_filter($recipes, fn (array $r): bool => $r['stand']['can'] < 1 && !$r['stand']['locked']);
$locked = array_filter($recipes, fn (array $r): bool => $r['stand']['locked']);
uasort($wait, fn (array $x, array $y): int => $y['stand']['near'] <=> $x['stand']['near'] ?: (int)$x['min_level'] <=> (int)$y['min_level']);

/** One recipe: the parts, a hand to put them together, and what comes out. The first so many parts have their picture, about ten recipes' worth; further down there is an outline (css/page/craft.css). */
$drawn = 0;
$bench = function (array $r) use (&$drawn, $have, $sold, $token, $cash): string {
    $st = $r['stand'];
    $parts = '';
    $where = [];
    foreach ($r['parts'] as $p) {
        $held = $have[(int)$p['item']] ?? 0;
        $ok = $held >= (int)$p['qty'];
        $parts .= '<li' . ($ok ? '' : " class='gone'") . "><a href='iteminfo.php?ID={$p['item']}'>" . (++$drawn <= 30 ? item_art($p, 64) : '') . '<span>' . e((string)$p['itmname']) . '</span></a><b>' . ($ok ? "{$p['qty']} of {$p['qty']}" : "{$held} of {$p['qty']}") . '<small>' . ($ok ? ($held > (int)$p['qty'] ? 'you have ' . number_format($held) : 'ready') : 'missing') . '</small></b></li>';
        if (!$ok) {
            $at = $sold[(int)$p['item']] ?? null;
            $where[] = '<b>' . number_format($st['short'][(int)$p['item']]) . ' &times; ' . e((string)$p['itmname']) . '</b>, ' . ($at === null ? (($heap = tip_heap_of((string)$p['itmname'])) === null ? 'not sold in any shop' : "dug out of <a href='tip.php'>the Tip</a> (" . MCC_TIP_HEAPS[$heap][0] . ')') : ($at['here'] ? "sold here at <a href='shops.php?shop={$at['shop']}'>" . e($at['name']) . '</a>' : 'sold at ' . e($at['name']) . " in <a href='monorail.php'>" . e($at['city']) . '</a>'));
        }
    }
    if ($st['fee'] > 0) {
        $where[] = '<b>' . money_formatter($st['fee']) . '</b> more for the bench';
    }
    $many = $st['can'] > 1 ? amount_field('times', 1, 'How many times', ['All ' . $st['can'] => $st['can']], '', "times-{$r['id']}") : "<input type='hidden' name='times' value='1' />";
    return "<article class='bench" . ($st['can'] > 0 ? ' ready' : '') . "'><ul class='parts'>{$parts}</ul><div class='makes'>" . item_art($r, 104) . '<div><h4>' . e($r['name']) . '</h4><p>Makes ' . ((int)$r['result_qty'] > 1 ? number_format((int)$r['result_qty']) . ' &times; ' : '') . "<a href='iteminfo.php?ID={$r['result_item']}'>" . e((string)$r['result_name']) . '</a>. ' . ((int)$r['cost'] > 0 ? 'The bench costs ' . money_formatter((int)$r['cost']) . '.' : 'The bench is free.') . '</p>'
        . ($st['can'] > 0 ? play_form('craft.php', 'craft_make', $many . "<input type='submit' value='Make' />", ['recipe' => (int)$r['id']], 'make', $token) : "<div class='short'><p>Missing something</p><ul><li>" . implode('</li><li>', $where) . '</li></ul></div>') . '</div></div></article>';
};
echo "<p class='lede'>" . ($ready ? (count($ready) === 1 ? 'One thing on the bench is ready to be put together.' : count($ready) . ' things on the bench are ready to be put together.') : 'Nothing can be made with what you have on you.') . ' Whatever goes in is used up.</p>';
foreach ($ready as $r) {
    echo $bench($r);
}
if ($wait) {
    echo '<h4>Not yet</h4>';
    // the nearest to being done first; a few are a plan, forty are a wall
    foreach (array_slice($wait, 0, 5) as $r) {
        echo $bench($r);
    }
    if (count($wait) > 5) {
        echo "<details id='more'><summary class='btn ghost'>" . number_format(count($wait) - 5) . ' more that you could make</summary>';
        foreach (array_slice($wait, 5) as $r) {
            echo $bench($r);
        }
        echo '</details>';
    }
}
if ($locked) {
    echo "<h4>Beyond you, for now</h4><ul class='later'>";
    foreach ($locked as $r) {
        echo '<li>' . item_art($r, 44) . '<span>' . e($r['name']) . '<small>' . e(implode(', ', array_map(fn (array $p): string => ((int)$p['qty'] > 1 ? "{$p['qty']} x " : '') . $p['itmname'], $r['parts']))) . "</small></span><b>Level {$r['min_level']}</b></li>";
    }
    echo '</ul>';
}
$h->endpage();
