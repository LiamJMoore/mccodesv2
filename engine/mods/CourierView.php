<?php
declare(strict_types=1);

/** LMCodes: the daily paper as it looks on a page. The editions are made in Courier.php; the styles are in css/page/newspaper.css. */

/** A stored text as plain words: names put back, for a title or a list. */
function courier_flat(string $text, array $people): string
{
    return (string)preg_replace_callback('/\[\[p:(\d+)\]\]/', fn (array $m): string => ($people[(int)$m[1]][0] ?? '') !== '' ? $people[(int)$m[1]][0] . ($people[(int)$m[1]][1] ? ' (resident)' : '') : 'somebody', $text);
}

/** A stored text as HTML: every name a way to that player, and a resident said to be one. $links false for a headline inside a link. */
function courier_html(string $text, array $people, bool $links = true): string
{
    return (string)preg_replace_callback('/\[\[p:(\d+)\]\]/', function (array $m) use ($people, $links): string {
        [$name, $resident] = $people[(int)$m[1]] ?? ['', false];
        if ($name === '') {
            return 'somebody whose name is withheld';
        }
        $name = text_show($name);
        return ($links ? "<a href='viewuser.php?u={$m[1]}'>{$name}</a>" : $name) . ($resident && $links ? ' <small>(resident)</small>' : '');
    }, str_replace(["\x93", "\x94"], ['&ldquo;', '&rdquo;'], text_show($text)));       // the marks round what somebody told the night desk
}

/** The head of the paper, on every one of its pages: the line above, the name, the line below. */
function courier_mast(string $name, string $left, string $right, string $under, string $on): string
{
    $size = max(8, text_length($name));
    $tabs = '';
    foreach (['' => 'Front page', 'back' => 'Back numbers', 'ads' => 'Small ads', 'cuttings' => 'Your cuttings'] as $k => $say) {
        $tabs .= "<a href='newspaper.php" . ($k === '' ? '' : "?see={$k}") . "'" . ($on === $k ? " aria-current='page'" : '') . ">{$say}</a>";
    }
    return "<header class='np-mast'><p><span>{$left}</span><span>{$right}</span></p><h3 style='--n:{$size}'>" . text_show($name) . "</h3><p class='np-under'>{$under}</p><nav aria-label='The paper'>{$tabs}<a href='stories.php'>Up and down</a><a href='press.php'>The city writes</a></nav></header>";
}

/** The staff's own column. The first line is its headline, if it is short enough to be one. */
function courier_staff(string $content): string
{
    $text = text_from_html($content);
    if ($text === '') {
        return '';
    }
    [$head, $rest] = explode("\n", $text, 2) + [1 => ''];
    $is_head = trim($rest) !== '' && text_length($head) <= 90;
    return "<section class='np-staff'><p class='np-over'>From the editor</p>" . ($is_head ? '<h4>' . text_show($head) . '</h4>' : '') . '<div>' . nl2br(text_show(trim($is_head ? $rest : $text))) . '</div></section>';
}

/** One story. $size: 'lead', 'second' or 'third'. */
function courier_story(array $s, array $people, string $size, string $art = '', string $caption = ''): string
{
    $body = '';
    foreach ($size === 'lead' ? array_chunk($s['p'], 2) : [$s['p']] as $part) {
        $body .= '<p>' . implode(' ', array_map(fn (string $t): string => courier_html($t, $people), $part)) . '</p>';
    }
    if ($size === 'column') {                                                   // much about one person: they are said to be a resident once
        $marks = array_combine(array_map(fn (int $id): string => "p{$id}", array_keys($people)), array_values($people)) ?: [];
        $body = '<p>' . str_replace("\n", '</p><p>', tale_html(implode("\n", array_map(fn (array $part): string => implode(' ', $part), array_chunk($s['p'], count($s['p']) > 6 ? 3 : 2))), $marks)) . '</p>';
    }
    if ($size === 'lead' && $s['t'] === 'city' && $s['u'] === '') {                              // one long piece: broken in the middle, at a full stop
        $body = '<p>' . courier_html($s['p'][0], $people) . '</p>';
    }
    $more = $s['u'] !== '' ? " <a class='np-more' href='" . e($s['u']) . "'>" . (['courts' => 'The case list', 'money' => 'More of this'][$s['d']] ?? 'Go and see') . '</a>' : '';
    $resident = array_filter(courier_names_in([$s['h']]), fn (int $id): bool => (bool)($people[$id][1] ?? false));
    return "<article class='np-{$size}'><p class='np-over'>" . e($s['k']) . ($resident || isset($s['npc']) ? ', from the residents' : '') . '</p><h4>' . courier_html($s['h'], $people, false) . '</h4>'
        . ($art !== '' ? "<figure>{$art}" . ($caption !== '' ? '<figcaption>' . e($caption) . '</figcaption>' : '') . '</figure>' : '') . "<div class='np-body'>{$body}{$more}</div>" . courier_ai_mark($s) . '</article>';
}

/** A department's short items. */
function courier_items(array $items, array $people): string
{
    return $items ? '<ul>' . implode('', array_map(fn (array $i): string => '<li>' . courier_html($i[0], $people) . ($i[1] !== '' ? " <a class='np-more' href='" . e($i[1]) . "'>More</a>" : '') . '</li>', $items)) . '</ul>' : '';
}

/** The day's fights, cells and ward. An edition from before the residents were left out of them counted everybody, and has to go on saying so. */
function courier_figures(array $f): string
{
    $only = isset($f['players']);
    $fights = number_format($f['fights']) . ($f['fights'] === 1 ? ' fight' : ' fights') . ($only ? ' with a player in it' : '') . ($f['stolen'] > 0 ? ', with ' . money_formatter($f['stolen']) . ' changing pockets' : '') . '. ';
    $none = $only ? 'No player was in the cells or on the ward at midnight, and the matron slept.' : 'The cells and the ward were empty at midnight, and the matron slept.';
    return ($f['fights'] === 0 ? 'Not one fight that ' . ($only ? 'a player' : 'anybody') . ' will admit to. ' : $fights)
        . ($f['jail'] + $f['ward'] === 0 ? $none : 'At midnight there were ' . number_format($f['jail']) . ($only ? ($f['jail'] === 1 ? ' player' : ' players') : '') . ' in the cells and ' . number_format($f['ward']) . ' on the ward.');
}

/** A whole edition. $e from courier_open(); $live: what only today's paper has (crisis, late, wanted, players, safe, secret); $ads: the players' small ads of that day. */
function courier_sheet(array $e, array $live, array $ads): string
{
    $d = $e['data'];
    $people = $d['people'];
    $say = fn (string $t): string => courier_html($t, $people);
    $today = $live !== [];
    $out = courier_staff($today ? $live['staff'] : (string)$e['staff']) . ($live['crisis'] ?? '');
    $out .= "<div class='np-front'>" . courier_story($d['lead'], $people, 'lead', (string)($e['art']['lead'] ?? ''), $d['caption']) . "<div class='np-side'>" . ($live['late'] ?? '');
    $under = '';
    foreach ($d['seconds'] as $i => $s) {
        $i === 0 ? $out .= courier_story($s, $people, 'second', (string)($e['art']['second'] ?? '')) : $under .= courier_story($s, $people, 'third');
    }
    $out .= "</div><div class='np-more-news'>{$under}</div></div>";

    // the back pages
    $f = $d['figures'];
    $city = '<h4>The city</h4>' . courier_items($d['brief']['city'], $people) . ($d['wed'] ? "<p><b>Married.</b> " . implode('; ', array_map($say, $d['wed'])) . '.</p>' : '') . ($d['born'] ? '<p><b>Born.</b> ' . e(implode('; ', $d['born'])) . '.</p>' : '')
        . '<p><b>The day in figures.</b> ' . courier_figures($f) . '</p>';
    $courts = '<h4>From the courts</h4>';
    foreach ($d['cases'] as [$id, $head]) {
        $courts .= "<p class='np-case'><a href='court.php?c={$id}'>" . courier_html($head, $people, false) . '</a></p>';
    }
    $courts .= courier_items($d['brief']['courts'], $people) . '<p><b>' . e($d['jury'][0]) . '.</b> ' . e($d['jury'][1]) . ($today ? " <a href='court.php?v=jury'>Sit on today&rsquo;s jury</a>" : '') . '</p>';
    $money = '<h4>Money</h4>';
    if ($d['market']['index'] !== null) {
        [$at, $by] = $d['market']['index'];
        $money .= '<p>The index closed at ' . number_format($at) . ', ' . ($by > 0 ? "up {$by}%" : ($by < 0 ? 'down ' . -$by . '%' : 'where it began')) . '.</p>';
    }
    if ($d['market']['moves']) {
        $money .= "<table><caption>Best and worst</caption>";
        foreach ($d['market']['moves'] as [$by, $id, $name, $close]) {
            $money .= '<tr><td>' . e($name) . '</td><td>' . money_formatter($close) . "</td><td class='" . ($by < 0 ? 'down' : 'up') . "'>" . ($by > 0 ? '+' : ($by < 0 ? '&minus;' : '')) . abs($by) . '%</td></tr>';
        }
        $money .= '</table>';
    }
    if ($d['rich']) {
        $money .= '<table><caption>The fullest pockets</caption>';
        foreach ($d['rich'] as $i => [$id, $sum, $move]) {
            $money .= '<tr><td>' . $say("[[p:{$id}]]") . '</td><td>' . money_formatter($sum) . "</td><td>" . ($move === 9 ? 'new' : ($move > 0 ? "up {$move}" : ($move < 0 ? 'down ' . -$move : ''))) . '</td></tr>';
        }
        $money .= '</table>';
    }
    $money .= courier_items($d['brief']['money'], $people) . ($today ? "<p><a class='np-more' href='stocks.php'>The exchange</a></p>" : '');
    $talk = ($d['said'] ?? []) ? '<h4>They told us</h4><ul>' . implode('', array_map(fn (array $q): string => '<li>' . $say("{$q[0]} {$q[1]}") . '</li>', $d['said'])) . '</ul>' : '';
    $sport = '<h4>Sport</h4>';
    if ($d['races']) {
        $sport .= '<table><caption>Yesterday&rsquo;s winners</caption>';
        foreach ($d['races'] as [$id, $at, $where, $horse, $odds, $jockey, $owner]) {
            $sport .= "<tr><td>{$at} " . e($where) . '</td><td><b>' . e($horse) . '</b>' . ($owner !== '' ? ', for ' . $say($owner) : ($jockey !== '' ? ', ' . e($jockey) . ' up' : '')) . "</td><td>{$odds}</td></tr>";
        }
        $sport .= '</table>';
    } else {
        $sport .= '<p>No racing yesterday. The horses were pleased, and the bookmakers were not.</p>';
    }
    $sport .= courier_items($d['brief']['sport'], $people) . ($d['next'] !== null ? '<p><b>First race:</b> ' . date('H:i', $d['next'][0]) . ' at ' . e($d['next'][1]) . '.' . ($today ? " <a class='np-more' href='track.php'>The card</a>" : '') . '</p>' : '');
    $sky = "<h4>Weather</h4><table class='np-sky'><caption>Noon today, we think</caption>";
    foreach ($d['sky'] as [$where, $icon, $name, $temp, $was]) {
        $sky .= '<tr><td>' . ui_icon($icon, 20) . '</td><td><b>' . e($where) . '</b><br>' . e($name) . '</td><td>' . weather_degrees($temp) . '</td></tr>';
    }
    $sky .= '</table><p>Our forecast is right about six times in ten.' . ($today ? " <a href='weather.php'>Maud does better</a>." : '') . '</p>';
    $part = courier_words('city')['serial'];
    $serial = "<p class='np-over'>Our serial, part " . ($d['part'] + 1) . ' of ' . count($part[1]) . "</p><h4>{$part[0]}</h4><p>" . e($part[1][$d['part']]) . '</p><p><i>' . ($d['part'] + 1 < count($part[1]) ? 'More tomorrow.' : 'The end.') . '</i></p>';
    $box = fn (string $k, string $html): string => "<section class='np-{$k}'>{$html}</section>";
    $rise = '';
    foreach ($d['tales']['rise'] ?? [] as ['h' => $head, 'p' => $first, 'u' => $to]) {
        $rise .= "<li><b><a href='" . e($to) . "'>" . courier_html($head, $people, false) . '</a></b> ' . $say($first) . '</li>';
    }
    $columns = '';
    foreach ($d['tales']['columns'] ?? [] as $s) {
        $columns .= courier_story($s, $people, 'column');
    }
    $out .= $columns !== '' ? "<div class='np-columns'>{$columns}</div>" : '';
    $out .= "<div class='np-pages'>" . $box('city', $city) . ($rise !== '' ? $box('rise', "<h4>Up and down</h4><ul>{$rise}</ul><p><a class='np-more' href='stories.php'>All the stories</a></p>") : '') . $box('courts', $courts) . ($talk !== '' ? $box('said', $talk) : '') . $box('sky', $sky) . $box('sport', $sport) . $box('money', $money) . (isset($live['wanted']) ? $box('wanted', $live['wanted']) : '') . '</div>';
    $out .= "<div class='np-leisure'>" . '<div>' . $box('serial', $serial) . ($live['players'] ?? '') . '</div>' . $box('safe', courier_safe_box($e, $live['safe'] ?? null)) . '</div>';

    // small ads
    $list = '';
    foreach ($ads as $a) {
        $list .= '<p><b>' . MCC_ADS_KINDS[$a['kind']] . '.</b> ' . text_show($a['text']) . " <a href='viewuser.php?u={$a['userid']}'>" . e((string)$a['username']) . '</a></p>';
    }
    foreach ($d['ads'] as $i) {
        [$caps, $text, $href, $link] = courier_words('city')['ads'][$i];
        $list .= "<p><b class='np-caps'>" . e($caps) . '</b> ' . e($text) . ($href !== '' ? " <a href='{$href}'>" . e($link) . '</a>' : '') . '</p>';
    }
    return $out . "<footer class='np-ads'><h4>Small ads</h4><div>{$list}" . ($live['secret'] ?? '') . "</div><p><a href='newspaper.php?see=ads'>" . ($today ? 'Place an ad, or report one' : 'Today&rsquo;s small ads') . '</a></p></footer>';
}

/** The puzzle. $mine: what the reader has done with today's, or null for an old edition, which prints its answer. */
function courier_safe_box(array $e, ?array $mine): string
{
    $s = $e['data']['safe'];
    $was = $e['data']['was'] ?? null;
    $out = "<p class='np-over'>Puzzle of the day</p><h4>The editor&rsquo;s safe</h4><p>Three figures open it. Our man heard this much through the wall:</p><ul>" . implode('', array_map(fn (string $c): string => '<li>' . e($c) . '</li>', $s['clues'])) . '</ul>';
    if ($mine === null) {
        $out .= "<p>It was <b>{$s['code']}</b>.</p>";
    } elseif ($mine['opened']) {
        $out .= "<p class='np-dial'><b>" . implode('</b><b>', str_split($s['code'])) . '</b></p><p>It is open, and you have had what was in it.</p>';
    } elseif ($mine['tries'] >= MCC_COURIER_TRIES) {
        $out .= '<p>You have had your three goes: ' . e(implode(', ', $mine['said'])) . '. The answer is in tomorrow&rsquo;s paper.</p>';
    } else {
        $left = MCC_COURIER_TRIES - $mine['tries'];
        $out .= play_form('newspaper.php?do=safe', 'courier_safe', "<label for='np-code'>The combination</label><input type='text' id='np-code' name='code' inputmode='numeric' pattern='[0-9]{3}' maxlength='3' size='3' autocomplete='off' required /><button>Turn the handle</button>")
            . '<p>' . ($mine['said'] ? 'Not ' . e(implode(', nor ', $mine['said'])) . '. ' : '') . ($left === 1 ? 'One go left.' : ucfirst([2 => 'two', 3 => 'three'][$left]) . ' goes a day.') . ' There is a little something in it.</p>';
    }
    if ($was !== null && $was['code'] !== '') {
        $out .= "<p class='np-was'>The last one was {$was['code']}. " . ($was['won'] === 0 ? 'Nobody opened it.' : ($was['won'] === 1 ? 'One reader opened it' : number_format($was['won']) . ' readers opened it') . ($was['first'] > 0 ? ($was['won'] === 1 ? ': ' : ', first of all ') . courier_html("[[p:{$was['first']}]]", $e['data']['people']) : '') . '.') . '</p>';
    }
    return $out;
}

/** The list of old editions. */
function courier_archive(string $month): string
{
    global $db;
    $rows = courier_back($month);
    $first = (string)$db->value('SELECT MIN(`day`) FROM `v4_courier`', [], date('Y-m-d'));
    $out = "<section class='np-back'><h4>Back numbers</h4><form action='newspaper.php' method='get'><label for='np-day'>A day</label><input type='date' id='np-day' name='day' min='{$first}' max='" . date('Y-m-d') . "' required /><button>Open it</button></form>";
    if (!$rows) {
        return $out . '<p>There was no paper that month.</p></section>';
    }
    $out .= '<ol>';
    foreach ($rows as $r) {
        $t = (int)strtotime($r['day']);
        $out .= "<li><a href='newspaper.php?day={$r['day']}'><time datetime='{$r['day']}'><b>" . date('j', $t) . '</b>' . date('D, M Y', $t) . '</time><span>' . text_show($r['head']) . "</span><small>No. " . number_format((int)$r['no']) . '</small></a></li>';
    }
    $last = (string)end($rows)['day'];
    $month = $month !== '' ? $month : substr($last, 0, 7);
    $older = $last > $first ? (substr($last, 8) === '01' || strlen($month) && $rows[0]['day'] <= date('Y-m-t', (int)strtotime("{$month}-01")) && count($rows) < MCC_COURIER_BACK ? date('Y-m', (int)strtotime("{$month}-01 -1 month")) : $month) : '';
    return $out . '</ol>' . ($older !== '' ? "<p><a href='newspaper.php?see=back&amp;month={$older}'>Older: " . date('F Y', (int)strtotime("{$older}-01")) . '</a></p>' : '') . '</section>';
}

/** The small ads page: everybody's, a form for yours, and what you have had in. $draft: what to leave in the form after a refusal. */
function courier_ads_page(array $ir, array $draft): string
{
    global $db;
    $me = (int)$ir['userid'];
    $editor = paper_editor($ir);
    $now = time();
    $ads = ads_running($now, $now + 1);
    people_prime(array_map(fn (array $a): int => (int)$a['userid'], $ads));
    $out = "<div class='np-adpage'><section class='np-adlist'><h4>Small ads</h4>";
    if (!$ads) {
        $out .= '<p>Not one reader has anything to sell, to find or to say. It will not last.</p>';
    }
    foreach (MCC_ADS_KINDS as $kind => $name) {
        $these = array_filter($ads, fn (array $a): bool => $a['kind'] === $kind);
        $out .= $these ? "<h5>{$name}</h5><ul>" : '';
        foreach ($these as $a) {
            $own = (int)$a['userid'] === $me;
            $left = (int)ceil(((int)$a['ends'] - $now) / 86400);
            $out .= "<li id='ad{$a['id']}'><p>" . text_show($a['text']) . "</p><div><a href='viewuser.php?u={$a['userid']}'>" . plate_name((int)$a['userid'], $a['username']) . '</a> <small>' . ($left <= 1 ? 'last day' : "{$left} more days") . '</small>'
                . ($own ? talk_form('newspaper.php?see=ads', '<button>Take it back</button>', ['do' => 'adback', 'id' => $a['id']]) : talk_form('newspaper.php?see=ads', '<button>Report</button>', ['do' => 'adreport', 'id' => $a['id']]))
                . ($editor && !$own ? talk_form('newspaper.php?see=ads', '<button>Take it out</button>', ['do' => 'adpull', 'id' => $a['id']]) : '') . '</div></li>';
        }
        $out .= $these ? '</ul>' : '';
    }
    $out .= "</section><section class='np-adform'><h4>Place one</h4>";
    $why = ads_bar($ir);
    if ($why !== null) {
        $out .= "<p>{$why}</p>";
    } else {
        $kinds = $days = '';
        foreach (MCC_ADS_KINDS as $k => $name) {
            $kinds .= "<option value='{$k}'" . ($k === $draft['kind'] ? ' selected' : '') . ">{$name}</option>";
        }
        foreach (MCC_ADS_PRICES as $n => $cost) {
            $days .= "<label><input type='radio' name='days' value='{$n}'" . ($n === $draft['days'] ? ' checked' : '') . ' /> ' . ($n === 1 ? 'One day' : "{$n} days") . ', ' . money_formatter($cost) . '</label>';
        }
        $out .= play_form('newspaper.php?see=ads&do=ad', 'courier_ad', "<label for='ad-kind'>Under</label><select id='ad-kind' name='kind'>{$kinds}</select><label for='ad-text'>The line</label><textarea id='ad-text' name='text' rows='3' maxlength='" . MCC_ADS_MOST . "' required>" . text_show($draft['text']) . "</textarea><fieldset><legend>For how long</legend>{$days}</fieldset><button>Place it</button>")
            . '<p>One line, up to ' . MCC_ADS_MOST . ' characters, with your name under it. ' . ucfirst([2 => 'two'][MCC_ADS_RUNNING]) . ' at a time. It starts at once, and there is no money back. Nothing about who anybody is outside the game.</p>';
    }
    return $out . '</section></div>';
}

/** For staff who may edit the newspaper. */
function courier_desk(array $ir): string
{
    $out = "<section class='np-desk'><h4>For staff</h4><p>The first column of the front page is yours: <a href='staff_special.php?action=editnews'>write it here</a>. Small ads are taken out on <a href='newspaper.php?see=ads'>their own page</a>, and players&rsquo; pieces on <a href='press.php?see=desk'>the editors&rsquo; desk</a>.</p>";
    if (check_access('administrator')) {
        $out .= '<h5>What the paper is called</h5>' . play_form('newspaper.php?see=desk&do=name', 'courier_name', "<label for='np-name'>Name</label><input type='text' id='np-name' name='name' maxlength='40' value='" . text_show(courier_name()) . "' required /><button>Change it</button>") . '<p>Editions already printed keep the name they had.</p>' . courier_ai_desk();
    }
    return $out . '<h5>Take words out of an edition</h5>' . play_form('newspaper.php?see=desk&do=strike', 'courier_strike', "<label for='np-when'>The edition of</label><input type='date' id='np-when' name='day' value='" . date('Y-m-d') . "' max='" . date('Y-m-d') . "' required /><label for='np-words'>The words, or a player&rsquo;s name</label><input type='text' id='np-words' name='words' minlength='3' maxlength='60' required /><button>Strike them out</button>")
        . '<p>A name comes out wherever it was printed that day, and stops being a link. It cannot be put back.</p></section>';
}
