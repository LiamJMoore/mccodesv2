<?php
declare(strict_types=1);

/**
 * LMCodes: where the daily paper gets its stories. courier_gather() reads one day of what everybody could already see (the Wire,
 * the court lists, the racing, the exchange, the city's own log) and gives each piece a weight; Courier.php picks and writes.
 *
 * What may be printed: things done in the game that were public when they happened. Not here, and not to be added: mail, chat,
 * notes, photographs taken to be used against somebody (Dirt.php), spies' reports, evidence, anything staff did to anybody. Nobody
 * in federal jail is named, nor anybody who has asked not to be (courier_hush()), nor staff where staff are off the boards.
 */
const MCC_COURIER_RESIDENT = 14;           // a story about a resident weighs this much less than the same one about a player
const MCC_COURIER_WIRE = 1500;             // lines of the Wire read for one edition, at most
const MCC_COURIER_SWING = 7;               // percent a share has to move in a day to be a story
const MCC_COURIER_HARROW = [25, 150];      // what is said of Old Man Harrow: too little ever to lead, and in the corner of the front page only on a thin day. And his name, over everything there can be

/**
 * Lines of the Wire the paper knows how to tell: [what it looks like, the kind of story in engine/courier/stories.php, its weight].
 * The names in the patterns become the story's facts. The first that fits is taken. Anything else is printed as it came, as a short item.
 */
const MCC_COURIER_KNOWS = [
    ['~^is the new Don of (?<city>.+), on (?<votes>(?<n>\d+) votes?)\. The policy: (?<what>.+)$~', 'don', 90],
    ['~^was thrown out of City Hall in (?<city>.+)$~', 'ousted', 92],
    ['~^is standing for Don of (?<city>.+)$~', 'standing', 32],
    ['~^is Don of Dons now, with (?<what>.+) behind them$~', 'head', 95],
    ['~^is Don of Dons no longer\. (?<line>.+?)\.?$~', 'fallen', 93],
    ['~^led (?<gang>.+) to win the war with (?<foe>.+)$~', 'warwon', 88],
    ['~^led (?<gang>.+) to war with (?<foe>.+)$~', 'war', 82],
    ['~^signed a treaty with (?<foe>.+) for (?<gang>.+)$~', 'treaty', 46],
    ['~^(?<gang>.+) broke their treaty with (?<foe>.+?)\. ~', 'broken', 58],
    ['~^pulled off the (?<job>.+?) job(?<crew> with \d+ others?)? and got away with (?<sum>\$[\d,]+)$~', 'heist', 46],
    ['~^tried the (?<job>.+?) job(?<crew> with \d+ others?)?\. It went badly$~', 'heistbad', 40],
    ['~^ran off with the bags from the (?<job>.+?) job, and left (?<n>\d+) others? standing at the door$~', 'heistrun', 50],
    ['~^is the first ever to walk out with (?<what>.+?)(?<crew> with \d+ others?)?$~', 'first', 96],
    ['~^did (?<what>.+?)(?<crew> with \d+ others?)?\. (?<sum>\$[\d,]+) is missing$~', 'score', 60],
    ['~^went into (?<what>.+?)(?<crew> with \d+ others?)?, and came out with nothing$~', 'scorebad', 44],
    ['~^(?<line>.+has been stopped at .+)\.$~', 'rail', 66],
    ['~^landed the last hit on (?<what>.+?)\. ~', 'boss', 76],
    ['~^(?<what>.+) has been seen in (?<city>.+)\. There is (?<sum>\$[\d,]+) in it~', 'bossin', 42],
    ['~^(?<what>.+) slipped out of town ~', 'bossout', 40],
    ['~^got (?<what>.+?) out of Blackmoor(?:[.] | with )~', 'sprung', 62],
    ['~^went in to get (?<what>.+?) out of Blackmoor, and has been found a room there$~', 'sprungbad', 58],
    ['~^broke out of jail with (?<what>\d+ minutes?) still to serve$~', 'jailbreak', 54],
    ['~^(?<what>.+?) has gone home early, ~', 'conned', 47],
    ['~^was chased across the city, and is not there any more$~', 'chase', 42],
    ['~^is wanted on every street in the city$~', 'hot', 43],
    ['~^ran the (?<what>.+?) into (?<city>.+) under the nose of the patrol$~', 'smug', 44],
    ['~^reached level (?<n>\d+)$~', 'level', 18],
    ['~^had the best week in town among (?<what>.+)$~', 'ladder', 50],
    ['~^owns the winner of (?<race>.+?): (?<horse>.+), (?<jockey>.+) up$~', 'classic', 87],
    ['~^Owned by nobody you know, (?<horse>.+) has won (?<race>[^,.]+)~', 'classic', 70],
    ['~^took (?<sum>\$[\d,]+) off the bookmakers at (?<city>.+) with (?<horse>.+)$~', 'bookie', 40],
    ['~^won (?<sum>\$[\d,]+) in a street race at (?<what>.+)$~', 'driver', 36],
    ['~^won the Sunday Final at the card rooms, and (?<sum>\$[\d,]+) with it$~', 'cards', 50],
    ['~^has opened a nightclub, (?<what>.+)$~', 'opened', 42],
    ['~^opened (?<what>.+), an? (?:mining company|airline|casino|oil rig)$~', 'opened', 42],
    ['~^opened (?<what>.+), an? [^,]+, and is looking for people$~', 'opened', 34],
    ['~^bought an island and called it (?<what>.+)$~', 'island', 56],
    ['~^bought (?<what>.+)$~', 'bought', 38],
    ['~^The (?<what>.+) has opened in (?<city>.+?)\. ~', 'works', 64],
    ['~^(?:has brought out(?:, to polite applause)?|had the town on its feet with),? (?<what>[^,]+), .+$~', 'launch', 44],
    ['~^has a classic on their hands: (?<what>[^,]+), .+$~', 'classic', 58],
    ['~^is asked about (?<what>.+?)\. .+$~', 'recall', 50],
    ['~^won the tender for (?<what>.+), against (?<n>\d+) others$~', 'tender', 42],
    ['~^has made a mess of (?<what>.+)$~', 'botch', 54],
    ['~^has finished(?:, (?:after a fashion|to applause),)? (?<what>.+)$~', 'ribbon', 48],
    ['~^founded a gang: (?<gang>.+)$~', 'gang', 38],
    ['~^has taken (?<what>.+?) (?:from|out of the hands of) (?<foe>.+)$~', 'racket', 47],
    ['~^(?<what>.+) has retired at level (?<n>\d+)\. The (?<fam>.+) family is in its (?<nth>.+) generation\.$~', 'family', 66],
    ['~^has found (?<what>.+)\. There is only one$~', 'legend', 57],
    ['~^(?<what>.+?)\. .+Every hand counts, whatever it is good at$~s', 'crisis', 97],
    ['~^(?<what>.+?) is over: ~', 'crisisover', 94],
    ['~^The power will go, all of it: (?<what>.+?)\. ~', 'dusk', 95],
    ['~^The lights are back\. (?<what>.+?): (?<line>.+?)\. Lamps (?<n>\d+), Dark (?<nth>\d+)~', 'dawnafter', 96],
];

/** Plain text that is safe to put a story's own marks round: the marks are [[p:12]], so nobody's typing may hold one. */
function courier_plain(string $text): string
{
    return trim(str_replace(['[[', ']]', '{', '}'], ['(', ')', '(', ')'], $text));
}

const MCC_COURIER_HUSH = "SELECT `u`.`userid`, `u`.`username` FROM `v3_perks` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`perk` = 'unnamed'
                       UNION SELECT `userid`, `username` FROM `users` WHERE `user_level` <> 0 AND `fedjail` > 0";

/** How many names somebody has had are remembered. */
const MCC_NAMES_KEPT = 5;

/**
 * Players who are not to be named: number => name. Those who asked, and those in federal jail. Two queries. What they were called before is among them, under numbers below nought, which are
 * nobody's: lines of the days before a change of name still have the old one.
 */
function courier_hush(): array
{
    global $db;
    $out = [];
    foreach ($db->all(MCC_COURIER_HUSH) as $r) {
        $out[(int)$r['userid']] = (string)$r['username'];
    }
    return courier_hush_had($out);
}

/** The same list with what they were called before, for whoever has read the names already. One query, or none. */
function courier_hush_had(array $out): array
{
    foreach ($out ? names_had() : [] as $i => $r) {
        isset($out[(int)$r['userid']]) ? $out[-1 - $i] = (string)$r['value'] : null;
    }
    return $out;
}

/** The names players had before the ones they have, of everybody or of one, but for a name that somebody else goes by now. */
function names_had(int $userid = 0): array
{
    global $db;
    return $db->all("SELECT `p`.`userid`, `p`.`value` FROM `v3_perks` AS `p` WHERE `p`.`perk` LIKE 'was:%' AND `p`.`bought` > ? AND (? = 0 OR `p`.`userid` = ?) AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`username` = `p`.`value`)",
        [time() - MCC_TALE_KEEP, $userid, $userid]);
}

/** Somebody has another name now. $was: the one they had, which stays with them for as long as a story with it in is kept. */
function name_was(int $userid, string $was): void
{
    global $db;
    $db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` LIKE 'was:%' AND `bought` <= ?", [$userid, time() - MCC_TALE_KEEP]);
    if ($was === '' || $was === (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '')) {
        return;
    }
    $db->exec('INSERT INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `bought` = VALUES(`bought`)', [$userid, 'was:' . substr($was, 0, 36), substr($was, 0, 40), time()]);
    foreach ($db->all("SELECT `perk` FROM `v3_perks` WHERE `userid` = ? AND `perk` LIKE 'was:%' ORDER BY `bought` DESC, `perk` LIMIT 50 OFFSET " . MCC_NAMES_KEPT, [$userid]) as $r) {
        $db->exec('DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = ?', [$userid, $r['perk']]);
    }
}

/** Where a line of the Wire has a player's name in it that is not whose line it is, besides MCC_FEED_OTHERS. */
const MCC_COURIER_PLACES = [
    '~^(?<n>.+?) was found at the kerb in ~', '~ has a face\. It is (?<n>.+), said (?<m>.+), in front of everybody$~', '~^(?<n>.+) has retired at level \d+\. ~', '~^(?<n>.+?) took .+ from (?<m>.+)\.$~',
    '~^(?:took|saw|had the winner at the big fight:) (?<n>.+?) (?:to|hold on to|knocked out) ~', '~^got (?<n>.+?) out of a cell$~', '~^brought in (?<n>.+), ~',
];

/** And where that is not at an end of the line, which may be part of a longer one: {n} is the name. What a Don does at the table (HallTable.php), and what residents say of whoever stood behind them (Kingmaker.php). */
const MCC_COURIER_ROUND = '~(?:^|\. ){n} (?:has changed chairs|got up from the table)(?:\.|$)|has started to talk about {n} as if they had it coming|has been sold by {n}, who used to stand behind them|(?:does not remember|has not forgotten) {n}, who carried them |has {n} going round saying they are ~';

/**
 * Whether a name is made of the game's own words, or is in the name of a city or a resident: then a line may have it in it and be about something else. Anybody may give a gang or a company a name,
 * so of those with this name in theirs a list comes back, the longest first: a line is about one of them only where all of its name stands there.
 */
function courier_common(string $name): bool|array
{
    global $db;
    $words = once('courier_common', function (): array {
        $dir = dirname(__DIR__);
        $all = implode(' ', array_column(MCC_COURIER_KNOWS, 0)) . ' king star wireless nightclub airline jailed arrested questioning drafting examination museum trophy silver grist contest network ';
        foreach (['courier', 'power', 'hall', 'strings', 'feed'] as $of) {
            foreach (glob("{$dir}/{$of}/*.php") ?: [] as $f) {
                $all .= ' ' . file_get_contents($f);
            }
        }
        return array_fill_keys(preg_split('/[^a-z]+/', strtolower($all)), true);
    });
    if (!array_filter(preg_split('/[^a-z0-9]+/', strtolower($name)), fn (string $w): bool => !ctype_digit($w) && !isset($words[$w]))) {
        return true;
    }
    // LOCATE looks at letters without regard to capitals; whether it is whole words in there is seen here
    $whose = [];
    foreach ($db->all('SELECT `cityname` AS `n`, 0 AS `own` FROM `cities` WHERE LOCATE(?, `cityname`) > 0 UNION SELECT `gangNAME`, 1 FROM `gangs` WHERE LOCATE(?, `gangNAME`) > 0 UNION SELECT `name`, 1 FROM `v4_firms` WHERE LOCATE(?, `name`) > 0
                       UNION (SELECT `u`.`username`, 0 FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE LOCATE(?, `u`.`username`) > 0 LIMIT 50)', array_fill(0, 4, $name)) as $r) {
        if (preg_match('/(?<![A-Za-z0-9_])' . preg_quote($name, '/') . '(?![A-Za-z0-9_])/', (string)$r['n'])) {
            if ((int)$r['own'] === 0) {
                return true;
            }
            array_push($whose, (string)$r['n'], courier_plain((string)$r['n']), tale_name('g', (string)$r['n']), tale_name('f', gang_plain((string)$r['n'])));
        }
    }
    usort($whose, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    return array_values(array_unique($whose)) ?: false;
}

/**
 * Is somebody who is not to be named in a line? A question to ask of each line; $hush is courier_hush(). The paper and Earwig both ask it.
 *
 * Whole words only. A name that is nobody else's and no word of ours hides a line wherever it stands in it. Anybody may call themselves "The" or "the chair", and that hides only a line that has it
 * where a player's name goes: what a player is called is no reason for others not to hear of something else. With $marks a mark for one of them hides it too, where names have been put into marks.
 */
function courier_hushed(array $hush): Closure
{
    $common = [];
    return function (string $text, bool $marks = false) use ($hush, &$common): bool {
        if ($marks && preg_match_all('/\[\[p:(\d+)\]\]/', $text, $m) && array_intersect_key(array_flip($m[1]), $hush)) {
            return true;
        }
        foreach ($hush as $name) {
            // a resident who is called the same has that said after the name
            if ($name === '' || !str_contains($text, $name) || !preg_match('/(?<![A-Za-z0-9_])' . preg_quote($name, '/') . '(?![A-Za-z0-9_]| \(residents?\))/', $text)) {
                continue;
            }
            $is = $common[$name] ??= courier_common($name);
            $as = preg_quote($name, '/');                    // one of a row of people, beside the mark of another
            if (preg_match("/\\]\\](?:,|,? and) {$as}(?:,| and| were| have| are|\$)|(?:^|, ){$as}(?:,|,? and) \\[\\[p:/", $text)) {
                return true;
            }
            if ($is === false || (is_array($is) && preg_match("/(?<![A-Za-z0-9_]){$as}(?![A-Za-z0-9_])/", str_ireplace($is, '-', $text))) || preg_match(str_replace('{n}', preg_quote($name, '~'), MCC_COURIER_ROUND), $text)) {
                return true;
            }
            foreach ([...array_column(MCC_FEED_OTHERS, 0), ...MCC_COURIER_PLACES] as $like) {
                if (preg_match($like, $text, $m) && in_array($name, [$m['n'], $m['m'] ?? ''], true)) {
                    return true;
                }
            }
        }
        return false;
    };
}

/** A sum in words the Wire prints, as a number. */
function courier_sum(string $money): int
{
    return (int)preg_replace('/\D/', '', $money);
}

/** One line of the Wire as a story: ['t' kind, 'w' weight, 'f' facts], or null when the paper has no way of telling it. */
function courier_tell(string $text): ?array
{
    foreach (MCC_COURIER_KNOWS as [$like, $kind, $weight]) {
        if (!preg_match($like, $text, $m)) {
            continue;
        }
        $f = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
        if (in_array($kind, ['heist', 'heistbad', 'first', 'score', 'scorebad'], true)) {
            $f['crew'] = ($f['crew'] ?? '') === '' ? 'alone' : trim($f['crew']);
        }
        if (in_array($kind, ['crisis', 'crisisover'], true)) {
            $f['line'] = rtrim($text, '.');
        }
        if (isset($f['sum'])) {                                              // ten times the money is worth eight more
            $weight += (int)min(32, max(0, (log10(max(1, courier_sum($f['sum']))) - 3) * 8));
        }
        if ($kind === 'level') {
            $weight += (int)min(38, (int)$f['n'] * 0.6);
        }
        return ['t' => $kind, 'w' => $weight, 'f' => array_map('courier_plain', $f)];
    }
    return null;
}

/**
 * One day of news. $from and $to are its first and last moments, $prev the edition before (its data) or []. Returns
 *   stories   [['t', 'w', 'f' => facts, 'by' => player or 0, 'at', 'city', 'pic' => more for the picture, 'npc' => about residents only], ...]
 *   lines     what the paper has no story for, as [player, text, kind, about residents only]
 *   people    number => [name, is a resident]
 *   and the tables of the back pages: races, next, market, rich, cases, jury, figures, wed, born.
 */
function courier_gather(int $from, int $to, array $prev = []): array
{
    global $db;
    $hush = courier_hush();
    $people = $stories = $lines = $npc = [];
    $who = function (int $id, ?string $name) use (&$people): string {
        $people[$id] = [courier_plain(resident_plain((string)$name)), resident_named($name)];
        return "[[p:{$id}]]";
    };
    $quiet = fn (int $id): bool => isset($hush[$id]);
    $said = courier_hushed($hush);
    $add = function (string $kind, float $w, array $f, int $by = 0, int $at = 0, int $city = 0, array $pic = [], ?bool $npc = null) use (&$stories, &$people): void {
        $npc ??= $people[$by][1] ?? false;
        $stories[] = ['t' => $kind, 'w' => $w - ($npc ? MCC_COURIER_RESIDENT : 0), 'f' => $f, 'by' => $by, 'at' => $at, 'city' => $city, 'pic' => $pic, 'npc' => $npc];
    };
    $off = staff_off_boards('u');

    // what the city's own people did, and what the powers did: the Wire carries the same words, so these are read first
    $day = [intdiv($from, 86400), intdiv($to - 1, 86400)];
    $own = [];
    foreach ($db->all('SELECT `text`, `kind`, `at` FROM `v4_souls_news` WHERE `at` >= ? AND `at` < ? ORDER BY `id` DESC LIMIT 6', [$from, $to]) as $r) {
        $own[$r['text']] = ['folk', $r['kind'] === 'wed' ? 48 : 31];
    }
    foreach ($db->all('SELECT `text`, `big`, `city` FROM `v4_living_log` WHERE `day` BETWEEN ? AND ? ORDER BY `day` DESC, `big` DESC, `id` DESC LIMIT 6', $day) as $r) {
        $own[$r['text']] = ['power', (int)$r['big'] === 1 ? 45 : 33];
        $add('power', $own[$r['text']][1], ['line' => courier_plain($r['text']), 'city' => (int)$r['city'] > 0 ? city_name((int)$r['city']) : ''], 0, 0, (int)$r['city']);
    }
    foreach ($own as $text => [$kind, $w]) {
        $kind === 'folk' ? $add('folk', $w, ['line' => courier_plain((string)$text)]) : null;
    }

    // what is being said of Old Man Harrow (HarrowTales.php): about once a week it is an item, and otherwise it is left to the Wire. The day he says who he is there is nothing else to put first
    $harrow = harrow_heard($from, $to);
    $him = harrow_shown();
    $shown = harrow()['shown'];
    if ($him !== null && $him['at'] >= $from && $him['at'] < $to) {
        $add('harrowname', MCC_COURIER_HARROW[1], ['who' => $who($him['userid'], $him['name'])], $him['userid'], $him['at']);
    }

    // the Wire
    $told = press_said(date('Y-m-d', $to));
    $new = [];
    $deeds = array_column(DIRT_DEEDS, 6);
    foreach ($db->all("SELECT `w`.`kind`, `w`.`userid`, `w`.`city`, `w`.`text`, `w`.`at`, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid`
                       WHERE `w`.`at` >= ? AND `w`.`at` < ? AND (`w`.`userid` = 0 OR (`u`.`userid` IS NOT NULL{$off})) ORDER BY `w`.`id` DESC LIMIT " . MCC_COURIER_WIRE, [$from, $to]) as $w) {
        $id = (int)$w['userid'];
        $text = (string)$w['text'];
        if ($quiet($id) || isset($own[$text]) || in_array($text, $deeds, true) || $said($text) || $text === MCC_HARROW_IS) {
            continue;
        }
        if ($id === 0 && isset($harrow[$text])) {
            // once he is known the paper has other things to say of him, and nothing that was written before that
            $harrow[$text] && (int)$w['at'] >= $shown ? $add($shown > 0 ? 'harrowafter' : 'harrow', MCC_COURIER_HARROW[0], ['line' => courier_plain($text)], 0, (int)$w['at']) : null;
            continue;
        }
        if ($w['kind'] === 'arrival') {
            resident_named($w['username']) ? null : $new[] = [$id, (string)$w['username']];
            continue;
        }
        if ($w['kind'] === 'fight' && preg_match('/^(mugged|beat) /', $text)) {
            continue;                                                        // the attack log has the biggest of them, with both names
        }
        if (preg_match('/Somebody has been talking|^(?:was in court for|was found (?:not )?guilty|has split a jury|has made a bargain with|was tried without|skipped bail)/', $text)) {
            continue;                                                        // the first is about an informer; the rest are in the court list
        }
        $city = (int)$w['city'];
        $s = courier_tell($text);
        if ($s === null && $w['kind'] === 'fight' && $city > 0 && (str_contains($text, 'belt') || str_contains($text, 'big fight') || str_contains($text, ', past '))) {
            $s = ['t' => 'ring', 'w' => 52, 'f' => ['line' => courier_plain(rtrim($text, '.'))]];
        }
        if ($s === null && $w['kind'] === 'heist' && preg_match('/^(?:Persons unknown |The .+ )?(?:tried to rob|stopped|had .+ off) /', $text)) {
            $s = ['t' => 'rail', 'w' => str_contains($text, 'tried') ? 44 : 64, 'f' => ['line' => ($id > 0 ? $who($id, $w['username']) . ' ' : '') . courier_plain(rtrim($text, '.'))]];
        }
        if ($s === null && $id === 0 && $city > 0 && $w['kind'] === 'event' && array_filter(MCC_WEATHER_RARE, fn (array $r): bool => str_contains($text, $r['wire']))) {
            $s = ['t' => 'rare', 'w' => 38, 'f' => ['line' => courier_plain(rtrim($text, '.'))]];
        }
        if ($s === null) {
            if (wire_npc($w)) {                                              // residents fill what room players leave
                count($npc) < 15 ? $npc[] = [$id === 0 ? '' : $who($id, $w['username']), courier_plain($text), $w['kind'], true] : null;
            } elseif (count($lines) < 40) {
                $lines[] = [$id === 0 ? '' : $who($id, $w['username']), courier_plain($text), $w['kind'], false];
            }
            continue;
        }
        $f = $s['f'];
        if ($id > 0) {
            $f['who'] = $who($id, $w['username']);
        }
        if ($city > 0 && !isset($f['city'])) {
            $f['city'] = city_name($city);
        }
        $q = ($told[$id]['text'] ?? '') === $text ? $told[$id]['q'] : null;                                 // they had something to say about this one
        $add($s['t'], $s['w'] + ($q !== null ? MCC_PRESS_VOICE : 0), $f, $id, (int)$w['at'], $city, [], wire_npc($w));
        if ($q !== null) {
            $stories[count($stories) - 1] += ['q' => $q, 'line' => $f['who'] . ' ' . courier_plain(rtrim($text, '.')) . '.'];
            unset($told[$id]);
        }
    }
    if (count($new) > 4) {
        $add('arrivals', 14 + min(20, count($new)), ['n' => (string)count($new), 'who' => $who(...$new[0])], 0);
    } elseif ($new) {
        $names = array_map(fn (array $n): string => $who(...$n), $new);       // while there are few of them each is called by name
        $last = array_pop($names);
        $lines[] = [$names ? implode(', ', $names) . " and {$last}" : $last, 'got off the train yesterday with one bag' . ($names ? ' each' : ''), 'arrival', false];
    }
    $lines = [...$lines, ...$npc];

    // the biggest mugging
    $m = $db->row("SELECT `a`.`attacker`, `a`.`attacked`, `a`.`stole`, `u`.`username`, `v`.`username` AS `them`, `u`.`location` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`attacker` INNER JOIN `users` AS `v` ON `v`.`userid` = `a`.`attacked`
        WHERE `a`.`time` >= ? AND `a`.`time` < ? AND `a`.`result` = 'won' AND `a`.`stole` > 0 AND `u`.`fedjail` = 0 AND `v`.`fedjail` = 0{$off}" . staff_off_boards('v') . "
        AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`perk` = 'unnamed' AND `p`.`userid` IN (`a`.`attacker`, `a`.`attacked`)) ORDER BY `a`.`stole` DESC, `a`.`log_id` LIMIT 1", [$from, $to]);
    if ($m !== null) {
        $who((int)$m['attacker'], $m['username']);
        $add('mug', 26 + (int)min(34, max(0, (log10((int)$m['stole']) - 2) * 9)), ['who' => $who((int)$m['attacker'], $m['username']), 'them' => $who((int)$m['attacked'], $m['them']), 'sum' => money_formatter((int)$m['stole'])], (int)$m['attacker'], 0, 0, [], resident_named($m['username']) && resident_named($m['them']));
    }

    // the courts
    $cases = [];
    foreach ($db->all("SELECT `c`.`id`, `c`.`userid`, `c`.`verdict`, `c`.`judge`, `c`.`closed`, `u`.`username` FROM `v4_law_cases` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid`
                       WHERE `c`.`state` = 'done' AND `c`.`verdict` <> 'grass' AND `c`.`closed` < ? AND `u`.`fedjail` = 0{$off} ORDER BY `c`.`closed` DESC LIMIT 6", [$to]) as $c) {
        $say = MCC_COURIER_VERDICTS[$c['verdict']] ?? null;
        if ($quiet((int)$c['userid']) || $say === null) {
            continue;
        }
        $judge = law_words('judges')[$c['judge']] ?? null;
        $name = $who((int)$c['userid'], $c['username']);
        $cases[] = [(int)$c['id'], str_replace('{who}', $name, $say[1])];
        if ((int)$c['closed'] >= $from) {
            $add('verdict', $c['verdict'] === 'cold' ? 47 : 56, ['who' => $name, 'front' => str_replace('{who}', $name, $say[1]), 'what' => $say[0], 'judge' => (string)($judge['name'] ?? 'the court'), 'sums' => (string)($judge['sums'] ?? '')], (int)$c['userid'], (int)$c['closed'], 0, ['judge' => $c['judge'], 'case' => (int)$c['id']]);
        }
    }
    $j = law_service(date('Y-m-d', $from + 43200));
    $jury = [courier_plain($j['title']), ($j['truth'] ? 'They did it.' : 'They did not do it.') . ' ' . courier_plain($j['why'])];

    // weddings, and the stables
    $wed = $born = [];
    foreach ($db->all('SELECT `s`.`userid`, `s`.`spouse`, `u`.`username`, `v`.`username` AS `them` FROM `v3_spouses` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` INNER JOIN `users` AS `v` ON `v`.`userid` = `s`.`spouse`
                       WHERE `s`.`since` >= ? AND `s`.`since` < ? AND `s`.`userid` < `s`.`spouse` ORDER BY `s`.`since` DESC LIMIT 8', [$from, $to]) as $r) {
        if (!$quiet((int)$r['userid']) && !$quiet((int)$r['spouse'])) {
            $f = ['who' => $who((int)$r['userid'], $r['username']), 'them' => $who((int)$r['spouse'], $r['them'])];
            $wed[] = "{$f['who']} and {$f['them']}";
            $add('wed', 62, $f, (int)$r['userid'], 0, 0, ['them' => (int)$r['spouse']]);
        }
    }
    foreach ($db->all('SELECT `name`, `dam_name`, `coat`, `looks` FROM `v4_track_horses` WHERE `foaled` >= ? AND `foaled` < ? ORDER BY `id` DESC LIMIT 3', [$from, $to]) as $r) {
        $born[] = courier_plain($r['name']) . ((string)$r['dam_name'] !== '' ? ', a foal, out of ' . courier_plain($r['dam_name']) : ', a foal');
        $add('foal', 29, ['horse' => courier_plain($r['name']), 'what' => courier_plain((string)$r['dam_name'])], 0, 0, 0, ['coat' => $r['coat'], 'looks' => (int)$r['looks']]);
    }

    // the racing
    $races = [];
    foreach ($db->all("SELECT `r`.`id`, `r`.`off`, `r`.`city`, `r`.`class`, `r`.`name`, `x`.`win`, `x`.`jockey`, `x`.`owner`, `h`.`name` AS `horse`, `h`.`coat`, `h`.`looks`, `u`.`username` FROM `v4_track_races` AS `r` INNER JOIN `v4_track_runners` AS `x` ON `x`.`race` = `r`.`id` AND `x`.`official` = 1
                       INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `x`.`horse` LEFT JOIN `users` AS `u` ON `u`.`userid` = `x`.`owner` WHERE `r`.`off` >= ? AND `r`.`off` < ? AND `r`.`state` IN ('run', 'paid') ORDER BY `r`.`class`, `r`.`off` LIMIT 6", [$from, $to]) as $i => $r) {
        $owner = (int)$r['owner'] > 0 && $r['username'] !== null && !$quiet((int)$r['owner']) ? $who((int)$r['owner'], $r['username']) : '';
        $jockey = (string)(track_words()['jockeys'][(int)$r['jockey']][0] ?? '');
        $race = courier_plain(html_entity_decode($r['name'], ENT_QUOTES, 'ISO-8859-1'));
        $races[] = [(int)$r['id'], date('H:i', (int)$r['off']), city_name((int)$r['city']), courier_plain($r['horse']), track_odds((int)$r['win']), $jockey, $owner];
        if ($i < 2 && (int)$r['class'] > 0) {
            $add('raced', 35 - 2 * (int)$r['class'] + ($owner !== '' ? 9 : 0), ['horse' => courier_plain($r['horse']), 'race' => $race, 'city' => city_name((int)$r['city']), 'odds' => track_odds((int)$r['win']), 'jockey' => $jockey] + ($owner !== '' ? ['who' => $owner] : []),
                $owner !== '' ? (int)$r['owner'] : 0, (int)$r['off'], (int)$r['city'], ['coat' => $r['coat'], 'looks' => (int)$r['looks']]);
        }
    }
    $next = $db->row("SELECT `off`, `city`, `name` FROM `v4_track_races` WHERE `off` >= ? ORDER BY `off` LIMIT 1", [$to]);

    // the exchange
    $market = ['index' => null, 'moves' => []];
    $moves = [];
    foreach ($db->all('SELECT `d`.`stock`, `d`.`open`, `d`.`close`, `s`.`name`, `s`.`symbol` FROM `v4_share_days` AS `d` LEFT JOIN `v3_stocks` AS `s` ON `s`.`id` = `d`.`stock` WHERE `d`.`day` = ?', [intdiv($from + 43200, 86400)]) as $r) {
        $by = (int)$r['open'] > 0 ? round(100 * ((int)$r['close'] - (int)$r['open']) / (int)$r['open'], 1) : 0.0;
        if ((int)$r['stock'] === 0) {
            $market['index'] = [(int)$r['close'], $by];
        } elseif ($r['name'] !== null) {
            $moves[] = [$by, (int)$r['stock'], courier_plain($r['name']), (int)$r['close']];
        }
    }
    usort($moves, fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
    if (count($moves) >= 4) {
        $market['moves'] = [...array_slice($moves, 0, 3), ...array_slice($moves, -3)];
        [$top, $low] = [$moves[0], end($moves)];
        $most = $top[0] >= -$low[0] ? $top : $low;
        if (abs($most[0]) >= MCC_COURIER_SWING) {
            $add($most[0] > 0 ? 'boom' : 'crash', 22 + min(24, abs($most[0])), ['what' => $most[2], 'n' => (string)(int)round(abs($most[0])), 'sum' => money_formatter($most[3])]);
        }
    }

    // who has the most in their pockets, as the hall of fame has it, and who has passed whom since the last edition
    $rich = [];
    $was = array_flip(array_column($prev['rich'] ?? [], 0));
    foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`money` FROM `users` AS `u` WHERE `u`.`user_level` <> 0 AND `u`.`fedjail` = 0 AND `u`.`money` > 0{$off} ORDER BY `u`.`money` DESC, `u`.`userid` LIMIT 12") as $r) {
        $id = (int)$r['userid'];
        if (!$quiet($id) && count($rich) < 5) {
            $who($id, $r['username']);
            $rich[] = [$id, (int)$r['money'], !$was ? 0 : (isset($was[$id]) ? $was[$id] - count($rich) : 9)];
        }
    }
    $n = $db->row("SELECT (SELECT COUNT(*) FROM `attacklogs` WHERE `time` >= ? AND `time` < ? AND " . fight_players_sql() . ") AS `fights`, (SELECT COALESCE(SUM(`stole`), 0) FROM `attacklogs` WHERE `time` >= ? AND `time` < ? AND `result` = 'won' AND " . fight_players_sql() . ") AS `stolen`,
        (SELECT COUNT(*) FROM `users` WHERE `jail` > 0 AND `fedjail` = 0 AND `user_level` <> 0" . cast_not_sql('`userid`') . ") AS `jail`, (SELECT COUNT(*) FROM `users` WHERE `hospital` > 0 AND `user_level` <> 0" . cast_not_sql('`userid`') . ") AS `ward`", [$from, $to, $from, $to]);
    return ['stories' => $stories, 'lines' => $lines, 'people' => $people, 'races' => $races, 'next' => $next === null ? null : [(int)$next['off'], city_name((int)$next['city'])], 'market' => $market,
        'rich' => $rich, 'cases' => array_slice($cases, 0, 4), 'jury' => $jury, 'figures' => array_map('intval', $n) + ['new' => count($new), 'players' => 1], 'wed' => $wed, 'born' => $born];
}

/** How a case ended: [what happened to them, the headline]. An informer is in neither list, and never will be. */
const MCC_COURIER_VERDICTS = [
    'walked' => ['was found not guilty', '{who} walks free'], 'dismissed' => ['had no case to answer', 'The case against {who} falls over'], 'hung' => ['was sent home by a jury that could not agree', 'Three all in the case of {who}'],
    'guilty' => ['was found guilty', '{who} is guilty'], 'deal' => ['made a bargain with the prosecutor', '{who} signs in the corridor'], 'absent' => ['was tried without being there, and lost', '{who} does not come to court'],
    'cold' => ['did not turn up, and has not been found', 'Where is {who}?'],
];
