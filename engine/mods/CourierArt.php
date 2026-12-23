<?php
declare(strict_types=1);

/**
 * LMCodes: the pictures in the daily paper. They are the game's own drawings, chosen for the story by courier_picture() and put
 * through courier_ink(), which prints them in one ink on newsprint: every colour becomes paper, black, or one of six hatchings,
 * by how light it is among the colours of its own picture. A picture is made once, with its edition, and kept.
 */
const MCC_COURIER_INK = '#1B1812';
const MCC_COURIER_SHEET = '#EDE6D3';
const MCC_COURIER_HATCH = [1 => [4, 2.9], 2 => [4, 2.2], 3 => [4, 1.6], 4 => [4, 1.1], 5 => [5, .85], 6 => [7, .65]];     // tone => how far apart the lines are, and how thick

/** How light a colour is, 0 to 1. */
function courier_light(string $hex): float
{
    $h = ltrim($hex, '#');
    $h = strlen($h) < 6 ? $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2] : $h;
    return (hexdec(substr($h, 0, 2)) * .3 + hexdec(substr($h, 2, 2)) * .59 + hexdec(substr($h, 4, 2)) * .11) / 255;
}

/** A drawing as the paper prints it. $id keeps its hatchings apart from another picture's on the same page. $soft below 1 prints lighter. */
function courier_ink(string $svg, string $id, float $soft = .52): string
{
    $colour = '/#(?:[0-9a-f]{6}|[0-9a-f]{3})\b/i';
    if (!str_contains($svg, '<svg') || !preg_match_all($colour, $svg, $m)) {
        return '';
    }
    $light = array_map('courier_light', $m[0]);
    sort($light);
    $n = count($light);
    $lo = $light[(int)($n * .03)];
    $hi = max($lo + .12, $light[min($n - 1, (int)($n * .95))]);
    $tone = fn (string $hex): int => (int)round(max(0, min(1, (courier_light($hex) - $lo) / ($hi - $lo))) ** $soft * 7);
    $grey = fn (int $t): string => [MCC_COURIER_INK, '#4A4539', '#6B6555', '#8B8471', '#A9A18C', '#C4BCA6', '#DAD2BD', MCC_COURIER_SHEET][$t];
    // a gradient cannot run between hatchings, so it is printed as a wash
    $svg = (string)preg_replace_callback('/stop-color=([\'"])(#[0-9a-f]{3,6})\1/i', fn (array $x): string => 'stop-color=' . $x[1] . 'rgb(' . implode(',', array_map('hexdec', str_split(ltrim($grey($tone($x[2])), '#'), 2))) . ')' . $x[1], $svg);
    // ids are made its own, as two pictures can hold the same one
    if (preg_match_all('/\bid=[\'"]([\w-]+)[\'"]/', $svg, $ids)) {
        foreach (array_unique($ids[1]) as $was) {
            $svg = str_replace(["id='{$was}'", "id=\"{$was}\"", "url(#{$was})", "href='#{$was}'", "href=\"#{$was}\""], ["id='{$id}-{$was}'", "id='{$id}-{$was}'", "url(#{$id}-{$was})", "href='#{$id}-{$was}'", "href='#{$id}-{$was}'"], $svg);
        }
    }
    $svg = (string)preg_replace_callback("/(?<!url\\(|href='|href=\")" . substr($colour, 1), function (array $x) use ($tone, $id): string {
        $t = $tone($x[0]);
        return $t === 0 ? MCC_COURIER_INK : ($t === 7 ? MCC_COURIER_SHEET : "url(#{$id}{$t})");
    }, $svg);
    // the lines are as fine on a small drawing as on a big one
    $wide = preg_match('/viewBox=[\'"][-\d.]+ [-\d.]+ ([\d.]+)/', $svg, $v) ? (float)$v[1] : 800.0;
    $s = round(max(.25, $wide / 720), 2);
    $hatch = '';
    foreach (MCC_COURIER_HATCH as $k => [$gap, $line]) {
        if (str_contains($svg, "url(#{$id}{$k})")) {
            $hatch .= "<pattern id='{$id}{$k}' width='{$gap}' height='{$gap}' patternUnits='userSpaceOnUse' patternTransform='rotate(" . ($k % 2 ? 45 : -45) . ") scale({$s})'><path d='M0 0h{$gap}v{$gap}H0z' fill='" . MCC_COURIER_SHEET . "'/><path d='M0 0h{$gap}v{$line}H0z' fill='" . MCC_COURIER_INK . "'/></pattern>";
        }
    }
    // not a picture on its own page any more: no size or class of its own, and nothing for a screen reader but its caption
    $svg = (string)preg_replace_callback('/<svg\b[^>]*>/', function (array $x): string {
        $tag = (string)preg_replace('/\s(?:class|role|aria-\w+|style|width|height|preserveAspectRatio|focusable)=(?:\'[^\']*\'|"[^"]*")/', '', $x[0]);
        return substr($tag, 0, -1) . " aria-hidden='true' focusable='false'>";
    }, $svg, 1);
    return (string)preg_replace('/(<svg\b[^>]*>)/', "$1<defs>{$hatch}</defs>", $svg, 1);
}

/** The look of some players, for a drawing of them. One query. */
function courier_looks(array $ids): array
{
    global $db;
    $rows = [];
    foreach ($db->all('SELECT `userid`, `look`, `wear` FROM `v4_looks` WHERE `userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $r) {
        $rows[(int)$r['userid']] = $r;
    }
    return array_map(fn (int $id): array => person_row($id, isset($rows[$id]) ? $rows[$id] + ['pose' => '', 'place' => '', 'marks' => ''] : null), $ids);
}

/** The picture for a story (from courier_gather(), or ['t' => 'city', 'pic' => ['art' => a name]]), in ink, or ''. */
function courier_picture(array $s): string
{
    foreach (['Figure', 'WorksArt', 'story/pictures'] as $f) {
        require_once dirname(__DIR__) . "/{$f}.php";
    }
    $city = max(1, (int)($s['city'] ?? 0));
    $by = (int)($s['by'] ?? 0);
    $pic = $s['pic'] ?? [];
    $n = crc32(json_encode($s['f']) ?: '');
    $crew = 1 + (int)preg_replace('/\D/', '', (string)($s['f']['crew'] ?? ''));
    $job = ['market', 'depot', 'border', 'tunnel', 'chapel', 'exchange', 'gallery', 'bridge'][$n % 8];
    $named = (string)($s['f']['what'] ?? '') . ' ' . (string)($s['f']['job'] ?? '');
    foreach (['fish' => 'market', 'market' => 'market', 'depot' => 'depot', 'warehouse' => 'depot', 'border' => 'border', 'tunnel' => 'tunnel', 'vault' => 'exchange', 'bank' => 'exchange', 'chapel' => 'chapel', 'church' => 'chapel', 'exchange' => 'exchange', 'gallery' => 'gallery', 'museum' => 'gallery', 'paint' => 'gallery', 'bridge' => 'bridge'] as $word => $art) {
        if (stripos($named, $word) !== false) {
            $job = $art;
            break;
        }
    }
    $people = fn (array $ids, string $place): string => photo_svg(courier_looks($ids), $place);
    $wanted = function (string $name): string {
        foreach (MCC_WANTED as $key => $v) {
            if (stripos($name, $v['name']) !== false || stripos($v['name'], trim($name)) !== false) {
                return "<svg viewBox='0 0 260 230'>" . wanted_portrait($key) . '</svg>';
            }
        }
        return story_picture(10);
    };
    $office = fn (): string => firm_scene(['id' => 3, 'kind' => 'press', 'name' => strtoupper((string)preg_replace('/^The /', '', courier_name())), 'size' => 4, 'wa' => 3, 'wb' => 3, 'state' => 'open', 'pull' => 400, 'wash' => 0, 'st' => firm_state_new('press', 4)], 'clear', 'day');
    $svg = match ($s['t']) {
        'don', 'ousted', 'standing' => hall_building($city, 0, 60, true, 1767265200),
        'war', 'broken' => story_picture(9),
        'warwon', 'racket' => syn_scene('plain', 'away', 4, ''),
        'treaty', 'gang', 'bought', 'opened', 'launch', 'classic', 'recall', 'tender', 'ribbon', 'botch' => story_picture(5),
        'heist', 'first', 'score' => syn_scene($job, $n % 2 ? 'away' : 'inside', $crew, ''),
        'heistrun' => syn_scene($job, 'away', 1, ''),
        'heistbad', 'scorebad' => syn_scene($job, 'street', $crew, ''),
        'rail' => story_picture(8),
        'boss', 'bossin', 'bossout' => $wanted((string)($s['f']['what'] ?? '')),
        'mug', 'chase', 'hot' => story_picture($s['t'] === 'mug' ? 4 : 10),
        'jailbreak', 'sprung', 'sprungbad' => story_picture(10),
        'verdict' => law_room(['judge' => $pic['judge'], 'prosecutor' => array_keys(law_words('prosecutors'))[$n % count(law_words('prosecutors'))], 'lawyer' => array_keys(law_words('lawyers'))[$n % count(law_words('lawyers'))], 'prep' => [], 'court' => [], 'evidence' => []]),
        'classic', 'raced', 'bookie' => track_horse_svg((string)($pic['coat'] ?? 'dark'), (int)($pic['looks'] ?? $n % 9000)),
        'foal' => track_horse_svg((string)$pic['coat'], (int)$pic['looks'], 240, null, true),
        'driver' => motors_car_svg(['model' => 'calloway', 'paint' => 'oxblood', 'cond' => 100, 'trim' => 'stripe']),
        'smug' => port_harbour_svg($city, [['ship' => 1], ['ship' => 3], ['ship' => 5]]),
        'wed' => $people([$by, (int)$pic['them']], 'parlour'),
        'level', 'ladder', 'cards', 'legend', 'ring' => $by > 0 ? $people([$by], ['level' => 'office', 'ladder' => 'stage', 'cards' => 'bar', 'legend' => 'plain', 'ring' => 'stage'][$s['t']]) : story_picture(2),
        'family' => $people($by > 0 ? [$by] : [$n % 900 + 1], 'parlour'),
        'boom', 'crash' => syn_scene('exchange', 'street', 1, ''),
        'arrivals' => story_picture(1),
        'crisis', 'crisisover' => story_picture(10),
        'works', 'rare', 'island' => art_city($city, 'dusk', 'clear'),
        'power', 'folk' => [story_picture(7), nw_street('', 0, ''), $office(), story_picture(5), syn_scene('bridge', 'street', 2, '')][$n % 5],
        default => match ($pic['art'] ?? '') {
            'harbour' => port_harbour_svg(1, [['ship' => 1], ['ship' => 3], ['ship' => 5]]),
            'line' => story_picture(8),
            'lamp', 'baker' => nw_street('', 0, ''),
            'chapel' => syn_scene('chapel', 'street', 2, ''),
            'office' => story_picture(7),
            'market' => syn_scene('market', 'street', 3, ''),
            'bridge' => syn_scene('bridge', 'street', 2, ''),
            'stage' => syn_scene('gallery', 'inside', 1, ''),
            'press' => $office(),
            'vault' => story_picture(6),
            default => syn_scene('depot', 'street', 2, ''),
        },
    };
    return courier_ink($svg, 'c' . substr(md5($svg), 0, 4));
}
