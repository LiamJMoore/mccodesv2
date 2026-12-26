<?php
declare(strict_types=1);

/** LMCodes: the news of power as it looks: stories.php, the card on the home page and after logging in, and the button to follow somebody. Styles: css/page/stories.css. */
const MCC_TALE_PAGE = 12;                     // stories on a page of the list
/** What the list can be narrowed to: [title, kinds]. */
const MCC_TALE_SHELVES = [
    'hall' => ['City Hall', ['night', 'elected', 'ousted', 'standing', 'law', 'hallrow', 'r_hall']], 'gangs' => ['Gangs', ['coup', 'founded', 'folded', 'feud', 'settled', 'moved', 'r_gang']], 'firms' => ['Business', ['opened', 'broke', 'notice', 'takeover', 'boom', 'sacked', 'r_firm']],
    'city' => ['The city', MCC_ACT_PAPER_KINDS],
    'people' => ['People', ['climb', 'retired', 'scandal', 'priced', 'any', 'r_city', 'profile']], 'columns' => ['The columns', ['gossip', 'leader']],
];

/** A marked text as HTML: every person, gang and company a way to it, and a resident said to be one where they are first named. $links false for a headline that is a link itself, $mark whether it says so there. */
function tale_html(string $text, array $names, bool $links = true, ?bool $mark = null): string
{
    $said = [];
    return tale_fill(text_show($text), function (string $k, int $id) use ($names, $links, $mark, &$said): array {
        [$name, $resident, $gone] = ($names[$k . $id] ?? ['', false]) + [2 => false];
        if ($name === '') {
            return [['p' => 'somebody whose name is withheld', 'g' => 'a gang', 'f' => 'a company'][$k], false, true];
        }
        $to = ['p' => 'viewuser.php?u=', 'g' => 'gangs.php?action=view&amp;ID=', 'f' => 'firms.php?f='][$k];
        $tag = ($mark ?? $links) && $resident && !isset($said[$id]) ? ' <small>(resident)</small>' : '';
        $said += $resident ? [$id => true] : [];
        return [($links && !$gone ? "<a href='{$to}{$id}'>" . text_show($name) . '</a>' : text_show($name)) . $tag, $tag === '' && str_ends_with($name, '.'), false];
    });
}

/** The button to follow somebody, on any page: no query. $on: whether they are followed already, where the page knows. $say: the words on it. $to: the page of stories to be on afterwards. */
function follow_button(string $kind, int $id, bool $on = false, string $say = '', string $to = 'stories.php?see=mine'): string
{
    return talk_form($to, "<button class='btn ghost'>" . ($say !== '' ? e($say) : ($on ? 'Stop following' : 'Follow')) . '</button>', ['do' => $on ? 'unfollow' : 'follow', 'kind' => $kind, 'id' => $id], 'fo');
}

/** Buttons for everybody and everything a story is about. $mine: "p12" and so on, as keys. Nobody follows themselves, or what is gone. */
function tale_buttons(array $s, array $names, array $mine, int $me): string
{
    $out = '';
    $left = array_filter(["p{$s['who']}" => (int)($s['who_state'] ?? 1), "p{$s['them']}" => (int)($s['them_state'] ?? 1)], fn (int $state): bool => $state !== 1);
    preg_match_all('/\[\[([pgf]:\d+)\]\]/', "{$s['head']} {$s['body']} {$s['watch']}", $m);
    $in = array_unique(array_map(fn (string $k): string => str_replace(':', '', $k), $m[1]));
    // a line of the record may be about somebody whom it does not name, and election night is about everybody in it
    foreach ($s['kind'] === 'night' ? array_slice(array_filter($in, fn (string $k): bool => $k[0] === 'p'), 0, 4) : (str_starts_with((string)$s['kind'], 'r_') ? array_intersect(tale_about($s), $in) : tale_about($s)) as $k) {
        $id = (int)substr($k, 1);
        $name = $names[$k][0] ?? '';
        if ($name !== '' && $k !== "p{$me}" && (isset($mine[$k]) || (empty($names[$k][2]) && !isset($left[$k])))) {
            $out .= follow_button($k[0], $id, isset($mine[$k]), (isset($mine[$k]) ? 'Stop following ' : 'Follow ') . $name, "stories.php?id={$s['id']}");
        }
    }
    return $out !== '' ? "<div class='st-follow'>{$out}</div>" : '';
}

/** Every text of a story, to look the names up in. */
function tale_texts(array $s): array
{
    $about = array_map(fn (string $k): string => "[[{$k[0]}:" . substr($k, 1) . ']]', tale_about($s));
    return [$s['head'], $s['body'], $s['watch'], ...$about];
}

/** What it says over a story: "Gangland, 3 hours ago". */
function tale_over(array $s): string
{
    return "<p class='st-over'>" . e(MCC_TALE_KINDS[$s['kind']][0] ?? 'About town') . ", <time datetime='" . date('c', (int)$s['at']) . "'>" . talk_ago((int)$s['at']) . '</time></p>';
}

/** One whole story. $far: what went before, from tale_before(). */
function tale_article(array $s, array $names, array $mine, int $me, array $far = [], bool $editor = false): string
{
    $lines = explode("\n", tale_html((string)$s['body'], $names));
    $body = '';
    if ($s['kind'] === 'night') {                                                // the results are a list, between the opening and the last remarks
        $first = array_shift($lines);
        $last = array_splice($lines, -min(3, max(0, count($lines) - 2)));
        $body = "<p>{$first}</p><ul class='st-count'><li>" . implode('</li><li>', $lines) . '</li></ul><p>' . implode(' ', $last) . '</p>';
    } else {
        $each = ['profile' => 3, 'gossip' => 1, 'leader' => 1][$s['kind']] ?? 9;
        $body = implode('', array_map(fn (array $part): string => '<p>' . implode(' ', $part) . '</p>', array_chunk($lines, $each)));
    }
    $before = '';
    foreach ($far as $b) {
        $before .= '<li><time>' . date('j M', (int)$b['at']) . "</time><a href='stories.php?id={$b['id']}'>" . tale_html((string)$b['head'], $names, false) . '</a></li>';
    }
    return "<article class='st-story st-{$s['kind']}'>" . tale_over($s) . '<h3>' . tale_html((string)$s['head'], $names, false) . "</h3><div class='st-body'>{$body}</div>"
        . ((string)$s['watch'] !== '' ? "<p class='st-watch'><b>What to watch.</b> " . tale_html((string)$s['watch'], $names) . '</p>' : '')
        . ($s['src'] === 'e' ? act_paper_go($s) : '') . tale_buttons($s, $names, $mine, $me) . ($before !== '' ? "<section class='st-far'><h4>The story so far</h4><ol>{$before}</ol></section>" : '')
        . ($editor ? talk_form('stories.php', "<button class='btn ghost'>Take this story out</button>", ['do' => 'drop', 'id' => $s['id']], 'fo') : '') . '</article>';
}

/** Earlier stories about anybody or anything in this one, the latest first. One query, or none. */
function tale_before(array $s, int $most = 5): array
{
    if ($s['src'] === 'e') {
        return act_paper_before($s, $most);
    }
    $where = [];
    foreach (tale_about($s) as $k) {
        $id = (int)substr($k, 1);
        $where[] = ['p' => "`s`.`who` = {$id} OR `s`.`them` = {$id}", 'g' => "`s`.`gang` = {$id}", 'f' => "`s`.`firm` = {$id}"][$k[0]];
    }
    return $where ? tale_list('`s`.`id` < ? AND (' . implode(' OR ', $where) . ')', [(int)$s['id']], $most) : [];
}

/** The list: a headline, and the news in a sentence. */
function tale_rows(array $all, array $names): string
{
    $out = '';
    foreach ($all as $s) {
        $first = explode("\n", (string)$s['body'])[$s['kind'] === 'gossip' ? 1 : 0] ?? '';
        $out .= '<li>' . tale_over($s) . "<h4><a href='stories.php?id={$s['id']}'>" . tale_html((string)$s['head'], $names, false, $s['kind'] === 'night') . '</a></h4><p>' . tale_html($first, $names) . '</p></li>';
    }
    return "<ol class='st-list'>{$out}</ol>";
}

/** What became of whoever this player follows: lines of the log, newest first. $seen: up to which one they have read. */
function follow_items(array $lines, array $names, int $seen): string
{
    $out = '';
    foreach ($lines as $l) {
        $out .= '<li' . ((int)$l['id'] > $seen ? " class='new'" : '') . '><time>' . talk_ago((int)$l['at']) . '</time><span>' . tale_html(follow_say($l), $names) . '</span></li>';
    }
    return "<ol class='st-lines'>{$out}</ol>";
}

/** For somebody who has been away: the heaviest stories since then, as headlines, or ''. One query. */
function tale_since(int $since, int $most): string
{
    $all = tale_list("`s`.`at` > ? AND `s`.`kind` NOT IN ('gossip', 'leader')", [$since], 40);
    usort($all, fn (array $a, array $b): int => [(int)$b['weight'], (int)$b['id']] <=> [(int)$a['weight'], (int)$a['id']]);
    $all = array_slice($all, 0, $most);
    if (!$all) {
        return '';
    }
    $names = tale_names(array_column($all, 'head'), $all);
    return "<section class='digest'><h5>The " . (count($all) === 1 ? 'story' : 'stories') . " to catch up on</h5><ul class='news'>" . implode('', array_map(fn (array $s): string => "<li><a href='stories.php?id={$s['id']}'>" . tale_html((string)$s['head'], $names, false, true) . '</a></li>', $all)) . '</ul></section>';
}

/** The home page's card: the one story to have read today, or ''. One query. */
function tale_card(): string
{
    $s = tale_lead();
    if ($s === null) {
        return '';
    }
    $first = explode("\n", (string)$s['body'])[0];
    $names = tale_names([$s['head'], $first], [$s]);
    return "<section class='st-card'><header><h4>The story today</h4><a href='stories.php'>All the stories</a></header><h5><a href='stories.php?id={$s['id']}'>" . tale_html((string)$s['head'], $names, false, $s['kind'] === 'night') . '</a></h5><p>' . tale_html($first, $names)
        . ' ' . tale_html((string)$s['watch'], $names) . "</p><p class='st-go'><a href='stories.php?id={$s['id']}'>Read it, and follow what comes next</a></p></section>";
}
