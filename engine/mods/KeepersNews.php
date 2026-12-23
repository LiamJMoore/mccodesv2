<?php
declare(strict_types=1);

/**
 * LMCodes: what the shopkeepers have heard. Nothing here is made up: every line is put together from the state of the game at the
 * moment of asking (what is on in each city, the sky, prices and why they are what they are, the law's interest in this player, the quarrels, who
 * is off tomorrow, what works on another shopkeeper, who else sells a thing). A shop has one thing to tell a player a day, two for a
 * regular, and shops in the same street tell different ones. All of it is plain text until keepers_e().
 */
const MCC_KEEPERS_NEWS_KINDS = ['city', 'price', 'law', 'soft', 'feud', 'people', 'sky', 'off', 'of', 'here', 'on', 'sellers'];
const MCC_KEEPERS_GOODS = ['grocer' => 'food', 'food' => 'food', 'chemist' => 'medicine', 'guns' => 'arms', 'blades' => 'arms', 'iron' => 'parts', 'tech' => 'parts', 'pawn' => 'finery', 'jewel' => 'finery', 'tailor' => 'finery', 'clocks' => 'finery', 'flowers' => 'finery', 'sea' => 'fuel', 'gym' => 'medicine', 'books' => 'favours', 'games' => 'finery', 'home' => 'work'];
const MCC_KEEPERS_GOOD_WORDS = ['food' => 'food', 'drink' => 'a drink', 'medicine' => 'medicine', 'arms' => 'a weapon', 'parts' => 'parts', 'finery' => 'fine things', 'fuel' => 'coal and oil', 'work' => 'an honest pair of hands', 'favours' => 'a favour'];

/** Something written for the page, as plain ASCII, with nothing inside it that would end a quotation. */
function keepers_plain(string $html): string
{
    $t = strtr(strip_tags($html), ['&ldquo;' => "'", '&rdquo;' => "'", '&quot;' => "'", '&lsquo;' => "'", '&rsquo;' => "'", '&#39;' => "'", '&#039;' => "'", '&middot;' => ',', '&ndash;' => '-', '&nbsp;' => ' ', '"' => "'"]);
    return trim((string)preg_replace(['/&#?\w+;/', '/[^\x20-\x7e]/', '/\s+/'], ['', '', ' '], str_replace('&amp;', '&', $t)));
}

/** A time some time today or tomorrow, as somebody would say it. */
function keepers_when(int $at, int $now): string
{
    $day = keepers_day($at) - keepers_day($now);
    return date('H:i', $at) . ($day <= 0 ? '' : ($day === 1 ? ' tomorrow' : ' on ' . date('l', $at)));
}

/** Every true thing of one kind that this one could tell this player now: [plain text, ...]. */
function keepers_news_of(string $kind, array $ir, array $p, array $quarrels, int $now): array
{
    global $db;
    $w = keepers_words()['news'];
    $u = (int)$ir['userid'];
    $out = [];
    switch ($kind) {
        case 'city':
        case 'here':
            foreach (today_lines($u, (int)$ir['level'], 2, $now) as $city => $lines) {
                foreach (($city === $p['city']) === ($kind === 'here') ? $lines : [] as $l) {
                    $out[] = [$w[$kind], ['place' => keepers_plain(city_name($city)), 'line' => rtrim(keepers_plain($l['t']), '. ')]];
                }
            }
            break;
        case 'price':
            foreach (array_unique([MCC_KEEPERS_GOODS[$p['kind']] ?? 'food', 'food', 'drink', 'medicine', 'arms', 'parts', 'finery']) as $good) {
                $n = (int)round((market_index($good, $p['city']) - 1) * 100);
                $why = market_parts($good, $p['city'])[0][1] ?? '';
                if (abs($n) >= 5 && $why !== '') {
                    $out[] = [$w[$n > 0 ? 'dear' : 'cheap'], ['good' => ucfirst(MCC_MARKET_GOODS[$good]['name']), 'good2' => MCC_KEEPERS_GOOD_WORDS[$good], 'n' => (string)abs($n), 'why' => rtrim(keepers_plain($why), '. ')]];
                }
            }
            break;
        case 'law':
            $level = (int)heat_facts($u)['level'];
            $out[] = [$w[$level >= 1 ? 'law' : 'clear'], ['lamps' => (string)$level]];
            break;
        case 'sky':
            if (!(weather_at($p['city'], $now)['off'] ?? false)) {
                $out[] = [$w['sky'], ['when' => keepers_when(weather_until($p['city'], $now), $now)]];
            }
            break;
        case 'on':
            $on = happening_now($now);
            $next = $on === null ? happening_next($now) : null;
            if ($on !== null || $next !== null) {
                $out[] = $on !== null ? [$w['on'], ['what' => keepers_plain($on['name']), 'when' => keepers_when((int)$on['to'], $now)]] : [$w['next'], ['what' => keepers_plain($next['name']), 'when' => keepers_when((int)$next['from'], $now)]];
            }
            break;
        case 'feud':
            foreach ($quarrels as $q) {
                if ($q['a'] !== $p['id'] && $q['b'] !== $p['id']) {
                    $out[] = [$w[$q['mended'] ? 'peace' : 'feud'], ['a' => $q['a_is']['short'], 'b' => $q['b_is']['short'], 'over' => $q['over'], 'over2' => ucfirst($q['over'])]];
                }
            }
            break;
        case 'off':
        case 'soft':
            foreach (keepers_city($p['city']) as $o) {
                if ($o['id'] === $p['id']) {
                    continue;
                }
                $rival = keepers_quarrel_of($o, $quarrels);
                if ($kind === 'off' && (int)$o['off'] > 0) {
                    $out[] = [$w['off'], ['who' => $o['short'], 'day' => MCC_KEEPERS_WEEK[(int)$o['off']] ?? '']];
                } elseif ($kind === 'soft' && isset(keepers_words()['claims'][$o['soft']]) && ($o['soft'] !== 'rival' || ($rival !== null && !$rival['mended']))) {
                    $out[] = [$w['soft'], ['who' => $o['short'], 'hint' => keepers_text(keepers_words()['claims'][$o['soft']]['hint'], $o, ['rival' => $rival['other']['short'] ?? ''])]];
                }
            }
            break;
        case 'of':
            foreach ($p['of'] as $id => [$sign, $line]) {
                $q = $quarrels["{$p['id']}-{$id}"] ?? $quarrels["{$id}-{$p['id']}"] ?? null;
                if ($sign !== '-' || $q === null || !$q['mended']) {
                    $out[] = [[$line], []];
                }
            }
            break;
        case 'people':
            foreach (souls_latest(4) as $n) {
                if ((int)$n['at'] > $now - 4 * 86400) {
                    $out[] = [$w['people'], ['line' => rtrim(keepers_plain($n['text']), '. ') . '.']];
                }
            }
            break;
        case 'sellers':
            foreach ($db->all('SELECT i.`itmname`, s.`shopNAME`, s.`shopLOCATION` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP` INNER JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID` INNER JOIN `cities` AS c ON c.`cityid` = s.`shopLOCATION`
                WHERE s.`shopLOCATION` <> ? AND c.`cityminlevel` <= ? AND i.`itmbuyable` = 1 AND i.`itmtype` IN (SELECT ii.`itmtype` FROM `shopitems` AS m INNER JOIN `items` AS ii ON ii.`itmid` = m.`sitemITEMID` WHERE m.`sitemSHOP` = ?)
                AND NOT EXISTS (SELECT 1 FROM `shopitems` AS h WHERE h.`sitemSHOP` = ? AND h.`sitemITEMID` = i.`itmid`) ORDER BY si.`sitemID` LIMIT 40', [$p['city'], (int)$ir['level'], $p['shop'], $p['shop']]) as $r) {
                $out[] = [$w['sellers'], ['thing' => keepers_plain($r['itmname']), 'shop' => keepers_plain($r['shopNAME']), 'place' => keepers_plain(city_name((int)$r['shopLOCATION']))]];
            }
            break;
    }
    return $out;
}
const MCC_KEEPERS_WEEK = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/** What they tell this player today: [text, ...], one, or two for a regular. */
function keepers_news(array $ir, array $p, array $k, array $quarrels, ?int $now = null): array
{
    $now ??= time();
    $day = keepers_day($now);
    $want = keepers_regular($k) ? 2 : 1;
    $w = keepers_words();
    $r = keepers_dice("news|{$ir['userid']}|{$p['shop']}|{$day}");
    $r(0, 9);
    $kinds = MCC_KEEPERS_NEWS_KINDS;
    $from = ($day * 5 + $p['shop'] * 7) % count($kinds);        // 5 and 7 share nothing with 12: a kind comes round again after twelve days, and next door it is another
    $out = [];
    for ($i = 0; $i < count($kinds) && count($out) < $want; $i++) {
        $kind = $kinds[($from + $i) % count($kinds)];
        $all = keepers_news_of($kind, $ir, $p, $quarrels, $now);
        if (!$all) {
            continue;
        }
        [$lines, $more] = $all[$r(0, count($all) - 1)];
        $line = keepers_text($lines[$r(0, count($lines) - 1)], $p, $more);
        $out[] = $kind === 'of' ? $line : keepers_text(keepers_turn($w['heard'], $p['id'], $day + count($out)), $p, ['news' => str_replace('"', "'", $line)]);
    }
    return $out ?: [keepers_text(keepers_turn($w['quiet_day'], $p['id'], $day), $p)];
}
