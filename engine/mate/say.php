<?php
declare(strict_types=1);

/**
 * LMCodes: how a machine of a player's own puts an answer together. Loaded by mate.php alone, with the rest of engine/mate/.
 *
 * mate_answer() takes a line and gives back the answer and what is to be remembered. It writes nothing itself: engine/mods/Mate.php does, once, with the
 * player's row held. The facts of an answer are the same whatever the temper; the temper only says something before them. So a joke can be wrong and a
 * figure cannot.
 */

require_once __DIR__ . '/hear.php';
require_once __DIR__ . '/know.php';
require_once __DIR__ . '/town.php';
require_once __DIR__ . '/self.php';

/** A temper's own words: ['name', 'says', 'try', 'you', 'nomore', 'story' => [], 'lines' => [pool => [line, ...]]]. */
function mate_words_of(string $temper): array
{
    static $kept = [];
    $temper = isset(MCC_MATE_TEMPERS[$temper]) ? $temper : (string)array_key_first(MCC_MATE_TEMPERS);
    if (!isset($kept[$temper])) {
        $w = require __DIR__ . "/t_{$temper}.php";
        $pools = [];
        $in = '';
        foreach (explode("\n", $w['lines']) as $l) {
            if (preg_match('/^\[(\w+)\]$/', $l, $m)) {
                $in = $m[1];
            } elseif ($l !== '') {
                $pools[$in][] = $l;
            }
        }
        $kept[$temper] = ['lines' => $pools, 'story' => array_map('e', $w['story']), 'nomore' => e($w['nomore'])] + $w;
    }
    return $kept[$temper];
}

function mate_asks(): array
{
    static $all = null;
    return $all ??= require __DIR__ . '/asks.php';
}

/**
 * The next line out of a pool: every one of them before any comes again, in an order of this player's own, and never the same twice running.
 * $used is how many have been had from each pool, and is moved on.
 */
function mate_line(string $temper, string $pool, int $userid, array &$used, string $you): string
{
    $lines = mate_words_of($temper)['lines'][$pool] ?? [];
    $n = count($lines);
    if ($n === 0) {
        return '';
    }
    $c = (int)($used[$pool] ?? 0);
    $order = function (int $round) use ($n, $userid, $temper, $pool): array {
        $o = range(0, $n - 1);
        usort($o, fn (int $a, int $b): int => crc32("{$userid}{$temper}{$pool}{$round}.{$a}") <=> crc32("{$userid}{$temper}{$pool}{$round}.{$b}"));
        return $o;
    };
    $round = intdiv($c, $n);
    $now = $order($round);
    if ($n > 1 && $round > 0 && $now[0] === $order($round - 1)[$n - 1]) {
        [$now[0], $now[1]] = [$now[1], $now[0]];
    }
    $used[$pool] = $c + 1;
    return str_replace('{you}', $you, e($lines[$now[$c % $n]]));
}

/** A question as it is offered on a button. Where there is an "it" just now, the button says so; where there is none, one that needs it is not offered. */
function mate_offer(string $ask, array $ctx): string
{
    $of = ['afford' => ['thing', 'Can I afford it?'], 'price' => ['thing', 'What does it cost?'], 'shop' => ['thing', 'Where can I buy it?'], 'saving' => ['thing', 'How long to save for it?'], 'beat' => ['who', 'Could I beat them?'], 'person' => ['who', 'Who are they?'], 'how' => ['place', 'How does it work?'], 'place' => ['place', 'Where is it?'], 'odds' => ['crime', 'What are my chances?']][$ask] ?? null;
    if ($ask === 'more') {
        return 'What else?';
    }
    if ($of !== null) {
        return isset($ctx[$of[0]]) ? $of[1] : ($ask === 'saving' ? 'How is my goal?' : '');
    }
    return (string)(mate_asks()[$ask][0] ?? '');
}

/** How well it knows them, nought to four: by the days they have talked on, not by how much was said. */
function mate_stage(array $mate): int
{
    return match (true) { (int)$mate['days'] >= 100 => 4, (int)$mate['days'] >= 30 => 3, (int)$mate['days'] >= 10 => 2, (int)$mate['days'] >= 3 => 1, default => 0 };
}

/** What they asked to be called, ready to print, or ''. */
function mate_called(array $told): string
{
    foreach ($told as $t) {
        if ($t['kind'] === 'name') {
            return text_show((string)$t['said']);
        }
    }
    return '';
}

/** A sum in so many figures and signs: '340 x 12', '15% of 80000', '5m divided by 7'. [what it read, answer] or null. */
function mate_sum(string $flat): ?array
{
    $s = strtr($flat, [' divided by ' => ' / ', ' over ' => ' / ', ' times ' => ' * ', ' multiplied by ' => ' * ', ' x ' => ' * ', ' plus ' => ' + ', ' add ' => ' + ', ' minus ' => ' - ', ' take away ' => ' - ', ' less ' => ' - ', ' half of ' => ' 50% of ', ' percent of ' => '% of ', ' per cent of ' => '% of ', '% off ' => '% off ']);
    $s = (string)preg_replace('/(?<=\d)x(?=\d)/', '*', $s);
    $num = '(\d{1,12}(?:\.\d{1,4})?) ?(k|grand|thousand|m|mil|million|bn|billion)?';
    $val = fn (string $n, string $u): float => (float)$n * (['k' => 1e3, 'grand' => 1e3, 'thousand' => 1e3, 'm' => 1e6, 'mil' => 1e6, 'million' => 1e6, 'bn' => 1e9, 'billion' => 1e9][$u] ?? 1);
    $fine = fn (float $v): string => str_contains($t = number_format($v, $v == floor($v) ? 0 : 2), '.') ? rtrim(rtrim($t, '0'), '.') : $t;
    if (preg_match("/ {$num}% (of|off) {$num} /", $s, $m)) {
        $of = $val($m[4], $m[5] ?? '');
        $part = $of * $val($m[1], $m[2]) / 100;
        return [$fine($val($m[1], $m[2])) . '% ' . $m[3] . ' ' . $fine($of), $fine($m[3] === 'off' ? $of - $part : $part)];
    }
    if (!preg_match("/ ((?:{$num} ?[-+*\\/] ?)+{$num}) /", $s, $m)) {
        return null;
    }
    preg_match_all("/{$num}| ?([-+*\\/]) ?/", $m[1], $bits, PREG_SET_ORDER);
    $n = [];
    $ops = [];
    foreach ($bits as $b) {
        if (($b[3] ?? '') !== '') {
            $ops[] = $b[3];
        } else {
            $n[] = $val($b[1], $b[2] ?? '');
        }
    }
    if (count($n) !== count($ops) + 1 || count($n) > 8) {
        return null;
    }
    $read = $fine($n[0]);
    foreach ($ops as $i => $o) {
        $read .= ' ' . ($o === '*' ? 'x' : $o) . ' ' . $fine($n[$i + 1]);
    }
    for ($i = 0; $i < count($ops);) {
        if ($ops[$i] === '*' || $ops[$i] === '/') {
            if ($ops[$i] === '/' && $n[$i + 1] == 0) {
                return [$read, ''];
            }
            array_splice($n, $i, 2, [$ops[$i] === '*' ? $n[$i] * $n[$i + 1] : $n[$i] / $n[$i + 1]]);
            array_splice($ops, $i, 1);
        } else {
            $i++;
        }
    }
    $sum = $n[0];
    foreach ($ops as $i => $o) {
        $sum += $o === '+' ? $n[$i + 1] : -$n[$i + 1];
    }
    return abs($sum) > 9e15 ? null : [$read, $fine($sum)];
}

/** Whether somebody is saying that they are in trouble that is not in the game. Then there are no jokes. */
function mate_grave(string $said): bool
{
    $said = (string)preg_replace("/&#\d+;|[\x91\x92`]/", "'", $said);                      // a curly apostrophe is an apostrophe
    return preg_match("/\b(kill(ing)? my ?self|kms|suicid\w*(?! mission)|want(ed)? to die|wanna die|end(ing)? my (own )?life|end(ing)? it all|take my own life|self[ -]?harm\w*|(hurt|harm)(ing)? my ?self|cut(ting)? myself|better off dead|(better off|be better) without me|wish i (was|were) (dead|never born)|(no reason to|(no|nothing) (point|reason) (in |to )?|nothing to )(live|living)|(nobody|no ?one) would (miss me|care if i)|(can'?t|can ?not) (go on|take (it|this) any ?more|cope)|hate my ?(self|life)|i am so depressed|i'?m (so |really )?depressed|(don'?t|do not) want to (be here|live|wake up|be alive)( any ?more)?)\b/i", $said) === 1;
}

function mate_a_low(array $x): array
{
    return ['say' => 'I am going to stop being funny for a minute. I am a machine in a game, and this deserves a person. If you mean it about yourself and not the game, please tell somebody you trust today, in those words. If you might be in danger now, ring your emergency number. In Britain and Ireland 116 123 is free, day and night, and somebody will answer and listen. Wherever you are, your doctor can help. The city will keep. Nothing here is worth more than you are.',
        'pool' => '', 'mood' => 'sorry', 'then' => ['staff'], 'grave' => true];
}

/**
 * Something they want kept, or let go. ['say', 'write' => [[verb, ...]], 'mood', 'pool'] or null when the line is a question like any other.
 * Read from what was typed and not from the plain words, since it is their own words that are kept.
 */
function mate_tell(string $said, array $x): ?array
{
    $s = trim((string)preg_replace('/\s+/', ' ', $said));
    $clean = fn (string $t, int $most): string => text_cut(trim($t, " .,;:!?\"'"), $most);
    if (preg_match("/^(?:please |ok,? |you can |just )*(?:call me|my name is|my name's|my names|i am called|i'm called|im called) (.{1,60})$/i", $s, $m)) {
        $n = $clean($m[1], 20);
        if (preg_match('/^(a|an|the|back|later|when|if|what|whatever|by|something)\b/i', $n) || !preg_match('/^[A-Za-z0-9\xC0-\xFF][A-Za-z0-9\xC0-\xFF .\x27-]{0,19}$/', $n) || strlen($n) < 2) {
            return ['say' => 'I will call you something, but it has to be a name: letters, and no more than twenty of them.', 'pool' => '', 'mood' => 'thinking', 'then' => ['whoami']];
        }
        return ['say' => 'I will call you <b>' . text_show($n) . '</b> from now on.', 'write' => [['one', 'name', $n, 0]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['whoami', 'know'], 'called' => $n];
    }
    if (preg_match("/^(?:i am|i'm|im|i want to|i will be|i'll be|i would like to)? ?(?:start(?:ed)? )?sav(?:e|ing)(?: up)?(?: money)? (?:for|to buy|up to|to get|to) (.{1,80})$/i", $s, $m) && !str_contains($s, '?')) {
        $w = $x['hear']['thing'] !== '' || preg_match('/\b(house|gaff)\b/i', $s) ? mate_which($x) : null;
        $n = $w !== null ? $w[1]['price'] : $x['hear']['amount'];
        if ($n === null || $n < 1) {
            return ['say' => 'I would like to keep an eye on that, but I do not know what it costs. Say it as a sum, or by the name on the ticket.', 'pool' => '', 'mood' => 'thinking', 'then' => ['canbuy', 'house']];
        }
        $name = $w !== null ? $w[1]['name'] : money_formatter($n);
        $have = mate_purse($x['ir']);
        return ['say' => 'You are saving for ' . ($w !== null ? mate_the($w[1]) : '<b>' . text_show($name) . '</b>') . ($w !== null ? ', which is ' . mate_m($n) : '') . '. You have ' . mate_m($have) . ' counting the bank' . ($have >= $n ? ', so you could stop saving now.' : ', so there is ' . mate_m($n - $have) . ' to go.') . ' Ask me how your goal is, any time.', 'write' => [['one', 'goal', $name, $n]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['saving', 'earn'], 'keep' => $w !== null ? ['thing' => $w[0]] : []];
    }
    if (preg_match("/^my (?:birthday|bday|b-day) (?:is|'s)?(?: on)? ?(?:the )?(.{1,40})$/i", $s, $m) && !str_contains($s, '?')) {
        $at = mate_day_named($m[1]);
        if ($at === null) {
            return ['say' => 'Which day is that. Say it like "4 March".', 'pool' => '', 'mood' => 'thinking'];
        }
        $name = date('j F', $at);
        return ['say' => 'The ' . $name . '.' . (date('j F', $x['now']) === $name ? ' That is today. Many happy returns. I got you this sentence.' : ' I will say something on the day. It will not be much. It will be on time.'), 'write' => [['one', 'birth', $name, 0]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['know']];
    }
    if (preg_match("/^(?:please |can you |could you |will you )*(?:remember|keep in mind|make a note|note|don'?t forget)(?: that| this| to)?[:,]? (.{3,400})$/i", $s, $m) && !preg_match('/^(me|when|the time|what|who|how)\b/i', $m[1]) && !str_ends_with($s, '?')) {
        $n = $clean($m[1], 160);
        if (preg_match('/\b(pass ?word|pin number|passcode)\b/i', $n)) {
            return ['say' => 'I would rather not. Never tell anybody a password, and that includes a shelf. I have not kept it.', 'pool' => '', 'mood' => 'cross', 'then' => ['private', 'pass'], 'grave' => true];
        }
        return ['say' => '&quot;' . text_show($n) . '&quot;.', 'write' => [['add', 'note', $n, 0]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['know', 'private']];
    }
    if (preg_match("/^i (?:really |do |quite |absolutely )*(like|love|enjoy|adore|hate|can'?t stand|don'?t like|do not like|dislike) (.{2,60})$/i", $s, $m) && !preg_match('/^(you|it|that|this|him|her|them|to |your|when|how|what)\b/i', $m[2]) && !str_ends_with($s, '?')) {
        $like = in_array(strtolower($m[1]), ['like', 'love', 'enjoy', 'adore'], true);
        $n = $clean($m[2], 60);
        return ['say' => 'You ' . ($like ? 'like ' : 'do not like ') . '<b>' . text_show($n) . '</b>.', 'write' => [['add', $like ? 'like' : 'hate', $n, 0]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['favour', 'know']];
    }
    if (preg_match("/^i(?: am|'m|m)? (?:from|live in|come from) (.{2,40})$/i", $s, $m) && !str_ends_with($s, '?')) {
        $n = $clean($m[1], 40);
        return ['say' => 'From <b>' . text_show($n) . '</b>. I have never been. I have never been anywhere.', 'write' => [['one', 'from', $n, 0]], 'pool' => 'kept', 'mood' => 'pleased', 'then' => ['know', 'you']];
    }
    if (preg_match("/^(?:please )?(?:your name is|your new name is|i(?:'ll| will| am going to|'m going to) call you|i(?: am going to| want to)? (?:re)?name you) (.{1,40})$/i", $s, $m)) {
        return ['say' => 'That is for you to write on the label. I have put it in the box for you, and you only have to press the button.', 'pool' => '', 'mood' => 'pleased', 'go' => [['mate.php?do=change&name=' . rawurlencode($clean($m[1], 20)) . '#change', 'Write it on']], 'then' => ['name', 'temper']];
    }
    if (preg_match('/^(?:please |can you |could you )*(?:forget|delete|wipe|clear|unlearn)\b(.*)$/i', $s, $m)) {
        $what = strtolower($m[1]);
        if (preg_match('/^ (something|a thing|it)\W*$/', $what)) {                    // which thing, then: nothing is thrown away on a guess
            return null;
        }
        if ($x['told'] === [] && !preg_match('/\b(everything|all|memory)\b/', $what)) {
            return ['say' => 'There is nothing of that sort to forget. You have not told me anything to keep.', 'pool' => '', 'then' => ['know', 'private']];
        }
        foreach (['name' => 'name', 'goal' => 'goal', 'saving' => 'goal', 'birthday' => 'birth', 'from' => 'from'] as $word => $kind) {
            if (preg_match("/\b{$word}\b/", $what)) {
                return ['say' => 'Gone. I have no idea what we were talking about.', 'write' => [['drop', $kind]], 'pool' => '', 'mood' => 'calm', 'then' => ['know']];
            }
        }
        if (preg_match('/\b(everything|all|memory|me)\b/', $what)) {
            return ['say' => 'I can do that, and I cannot undo it. There is a button for it at the bottom of this page, so that nobody does it by accident.', 'pool' => '', 'mood' => 'thinking', 'go' => [['mate.php?do=change#forget', 'Show me the button']], 'then' => ['know', 'private']];
        }
        $last = $x['told'][0];
        // "forget the pint": the one with that word in it, where there is one
        $of = array_filter(preg_split('/[^a-z0-9]+/', strtolower((string)preg_replace('/^.*?forget(?: about| that| the| my| what i said about)*/i', '', $s)), -1, PREG_SPLIT_NO_EMPTY) ?: [], fn (string $w): bool => strlen($w) > 2 && !in_array($w, ['that', 'last', 'one', 'thing', 'the', 'about', 'please', 'you', 'told', 'said'], true));
        if ($of !== []) {
            $hit = array_values(array_filter($x['told'], fn (array $t): bool => array_filter($of, fn (string $w): bool => str_contains(strtolower((string)$t['said']), $w)) !== []));
            if ($hit === []) {
                return ['say' => 'I have nothing about that to forget.', 'pool' => '', 'then' => ['know']];
            }
            return ['say' => 'Gone: &quot;' . text_show((string)$hit[0]['said']) . '&quot;.', 'write' => [['id', (int)$hit[0]['id']]], 'pool' => '', 'then' => ['know']];
        }
        return ['say' => 'Gone: &quot;' . text_show((string)$last['said']) . '&quot;. That was the last thing you told me to keep.', 'write' => [['id', (int)$last['id']]], 'pool' => '', 'then' => ['know']];
    }
    return null;
}

/** '4 March', 'march 4th', '04/03': a day of any year, or null. */
function mate_day_named(string $s): ?int
{
    $s = strtolower(trim($s, " .!"));
    $months = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];
    $d = $m = 0;
    if (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?(?: of)? (jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*/', $s, $r)) {
        [$d, $m] = [(int)$r[1], $months[$r[2]]];
    } elseif (preg_match('/\b(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]* (?:the )?(\d{1,2})/', $s, $r)) {
        [$d, $m] = [(int)$r[2], $months[$r[1]]];
    } elseif (preg_match('/^(\d{1,2})[\/.-](\d{1,2})(?:[\/.-]\d{2,4})?$/', $s, $r)) {
        [$d, $m] = [(int)$r[1], (int)$r[2]];
    }
    return checkdate(max(1, $m), $d, 2024) && $m > 0 ? mktime(12, 0, 0, $m, $d, 2024) : null;
}

/** What is asked of a player's own figures and has no answer for anybody else's. */
const MATE_OWN = ['money', 'worth', 'spent', 'level', 'energy', 'brave', 'will', 'health', 'stats', 'train', 'rank', 'heat', 'locked', 'where', 'gang', 'job', 'course', 'house', 'car', 'pet', 'loan', 'invest', 'shares', 'medal', 'bag', 'gear', 'skill', 'gold', 'age', 'edge', 'record', 'orders', 'pass', 'private', 'news', 'me', 'bounty', 'online', 'wed', 'whoami', 'city'];

/** Which question a line comes to once what was said before is taken with it: [ask, how], how being '', 'why', 'more', 'sure', 'no' or 'near'. */
function mate_mean(array &$x): array
{
    $h = &$x['hear'];
    $ctx = $x['ctx'];
    $last = (string)($ctx['ask'] ?? '');
    $w = implode(' ', array_values(array_filter($h['words'], fn (string $s): bool => !in_array($s, ['please', 'then', 'well', 'oh', 'mate', 'so', 'um', 'er', 'right', 'just', $x['tag']], true))));
    if ($last !== '') {
        if (preg_match('/^(yes|ok|yes please|go on|yes ok|ok go on|sure|please do|do that|tell me|go ahead|yes tell me)$/', $w)) {
            if (($ctx['offer'] ?? '') !== '') {
                return [(string)$ctx['offer'], ''];
            }
            return [$last, 'more'];
        }
        if (preg_match('/^(no|no thanks|not now|never mind|nevermind|forget it|no ok)$/', $w)) {
            return [$last, 'no'];
        }
        if (preg_match('/^(why|why not|how come|why is that|how do you know( that)?|says who|who says|what makes you say that|because why|why do you say that|explain|how did you work that out|where did you get that)$/', $w)) {
            return [$last, 'why'];
        }
        if (preg_match('/^(and )?(what else|anything else|something else|more|tell me more|another|another one|next|next one|and|continue|and after that|after that|what after that|and what else|again|one more|more please|give me another|keep going|the rest|what are the others|show me more|list them|is that all|is that it)$/', $w)) {
            return [$last, 'more'];
        }
        if (preg_match('/^(are you sure( about that)?|really|is that right|is that true|sure|you are wrong|that is wrong|that is not right|no way|check again|check that|wrong|are you certain|honestly|not true|i do not believe you)$/', $w)) {
            return [$last, 'sure'];
        }
    }
    // a question off one of the buttons is that question, whatever the rules would have made of it
    foreach (mate_asks() as $k => $a) {
        if ($a[0] !== '' && strcasecmp($a[0], trim((string)($x['said'] ?? ''))) === 0) {
            return [$k, ''];
        }
    }
    // "who is" and a name nobody has: better said than guessed at
    if ($h['who'] === null && preg_match('/^(who is|who are|could i beat|can i beat|should i fight|find) (\S+)$/', $w, $m) && !isset(mate_ear()['known'][$m[2]]) && !isset(mate_lexicon()['light'][$m[2]])) {
        $h['stranger'] = true;
        return [preg_match('/beat|fight/', $m[1]) ? 'beat' : 'person', ''];
    }
    $asks = ['thing' => ['afford', 'price', 'shop', 'saving'], 'who' => ['beat', 'person'], 'crime' => ['odds'], 'place' => ['how', 'place']];
    $first = ['thing' => 'price', 'who' => 'person', 'crime' => 'odds', 'place' => 'how'];
    $has = array_values(array_filter(['who', 'thing', 'crime', 'place'], fn (string $k): bool => $k === 'who' ? $h['who'] !== null : $h[$k] !== ''));
    // "and the sabre?", "what about Nell?": the same question again of something else
    if ($last !== '' && preg_match('/^(and|what about|or|but what about|and what about)\b/', $w)) {
        foreach ($has as $k) {
            if (in_array($last, $asks[$k], true)) {
                return [$last, ''];
            }
        }
        if ($h['amount'] !== null && in_array($last, ['afford', 'interest', 'saving'], true)) {
            return [$last, ''];
        }
        if ($has !== [] && !($h['ask'] !== '' && $h['by'] === '')) {
            return [$first[$has[0]], ''];
        }
    }
    // "how much money has Nell got": a question about their own affairs, asked about somebody else's
    if ($h['who'] !== null && (int)$h['who']['userid'] !== (int)$GLOBALS['ir']['userid'] && $h['by'] !== 'who' && in_array($h['ask'], MATE_OWN, true)) {
        $x['nosy'] = true;
        return ['person', ''];
    }
    if ($h['ask'] !== '') {
        // the name alone, right after a question that takes one: "how much is it" ... "the fire axe"
        if ($h['bare'] && $h['by'] !== '' && in_array($h['by'], $has, true) && in_array($last, $asks[$h['by']], true) && in_array($h['ask'], $asks[$h['by']], true) && count($h['words']) <= 4) {
            return [$last, ''];
        }
        return [$h['ask'], ''];
    }
    if ($has !== [] && ($h['bare'] || $h['like'] >= MATE_NEAR)) {
        return [$first[$has[0]], ''];
    }
    return ['', 'near'];
}

/**
 * Answer a line. $x: 'ir', 'id', 'now', 'mate' (row), 'told' (rows, newest first), 'often' [ask => times], 'ctx'.
 * Gives 'html' (all it says), 'go' [[address, words]], 'ask', 'mood', 'then' [ask, ...], and what is to be kept: 'ctx', 'used', 'sore', 'story', 'write', 'grave'.
 */
function mate_answer(string $said, array $x): array
{
    $mate = $x['mate'];
    $x['tag'] = strtolower((string)$mate['name']);
    $x['name'] = mate_called($x['told']);
    $you = $x['name'] !== '' ? $x['name'] : e(mate_words_of($mate['temper'])['you']);
    $used = json_decode((string)$mate['used'], true) ?: [];
    $was = $used;
    $line = function (string $pool) use ($mate, $x, &$used, &$you): string {
        return mate_line($mate['temper'], $pool, $x['id'], $used, $you);
    };
    // its own name at either end is only somebody getting its attention
    $bare = trim((string)preg_replace('/^(?:hey |oi |ok |hello |hi )?' . preg_quote((string)$mate['name'], '/') . '[,:]? +(?=\S)|[, ]+' . preg_quote((string)$mate['name'], '/') . '(?=[?.! ]*$)/i', '', $said)) ?: $said;
    $x['said'] = $bare;
    $x['hear'] = mate_hear($bare);
    $how = '';
    $ask = '';
    if (mate_grave($said)) {
        $ask = 'low';
        $a = mate_a_low($x);
    } elseif (($sum = mate_sum($x['hear']['flat'])) !== null) {
        $ask = 'sums';
        $a = $sum[1] === '' ? ['say' => 'You cannot divide by nothing. People have tried. They are still in there.', 'mood' => 'cross'] : ['say' => $sum[0] . ' is <b>' . $sum[1] . '</b>.', 'mood' => 'smug', 'then' => ['money', 'saving', 'interest']];
        $a += ['pool' => ''];
    } elseif (($a = mate_tell($bare, $x)) !== null) {
        $ask = 'know';
        $you = isset($a['called']) ? text_show($a['called']) : $you;
    } else {
        [$ask, $how] = mate_mean($x);
        $a = $ask === '' ? null : mate_know($ask, $x);
    }
    $ctx = $x['ctx'];
    $own = [];
    if ($a === null) {
        $near = array_values(array_filter($x['hear']['near'], fn (string $k): bool => function_exists("mate_a_{$k}")));
        $hit = $x['hear']['words'] === [] ? null : (guide_find(implode(' ', $x['hear']['words']), 1, true)[0] ?? null);
        $a = ['say' => ($near !== [] ? 'Was it one of these?' : 'Ask me what I can do, and I will tell you what I am good for.') . ($hit !== null && isset($hit['say']) && $hit['say'] !== '' && $x['hear']['words'] !== [] ? ' The guide has something under &quot;' . e($hit['name']) . '&quot;.' : ''), 'pool' => 'unknown', 'mood' => 'thinking', 'then' => $near !== [] ? array_slice($near, 0, 4) : ['can', 'now', 'missing'],
            'go' => $hit !== null ? [['helptutorial.php?t=' . $hit['key'], 'Look in the guide']] : []];
        $ask = '';
    }
    if ($ask === 'low') {
        $how = '';                                                      // "yes", "why", "no" after that: it is said again, all of it, and nothing is made light of
    }
    $a += ['go' => [], 'mood' => 'calm', 'pool' => 'plain', 'why' => '', 'then' => [], 'offer' => '', 'list' => [], 'keep' => [], 'after' => ''];
    $n = 0;
    if ($how === 'more') {
        if (in_array($ask, ['joke', 'fact', 'you'], true)) {
            $how = '';
        } else {
            $n = (int)($ctx['n'] ?? 0);
            if (isset($a['list'][$n])) {
                [$say, $href, $do] = $a['list'][$n];
                $left = count($a['list']) - $n - 1;
                $a = ['say' => $say . ($left > 0 ? ' <small>' . $left . ' more.</small>' : ''), 'go' => $href !== '' ? [[$href, $do]] : [], 'pool' => ''] + $a;
                $n++;
            } else {
                $a = ['say' => '', 'go' => [], 'pool' => 'allout', 'mood' => 'calm'] + $a;
            }
        }
    } elseif ($how === 'why') {
        $a = ['say' => $a['why'] !== '' ? $a['why'] : 'Because that is what is written down. I only read it out.', 'pool' => '', 'mood' => 'thinking', 'go' => array_slice($a['go'], 0, 1)] + $a;
        $n = (int)($ctx['n'] ?? 0);
    } elseif ($how === 'sure') {
        $a = ['pool' => 'sure', 'mood' => 'smug'] + $a;
    } elseif ($how === 'no') {
        $a = ['say' => 'As you like.', 'pool' => '', 'go' => [], 'mood' => 'calm', 'then' => ['now', 'can']] + $a;
    }
    $sore = (int)$mate['sore'];
    $pool = (string)$a['pool'];
    // the same thing asked again at once
    $same = $how === '' && $ask !== '' && $ask === ($ctx['ask'] ?? '') && ($ctx['q'] ?? 0) === crc32(implode(' ', $x['hear']['words'])) && $x['now'] - (int)($ctx['at'] ?? 0) < 600 && !in_array($ask, ['joke', 'fact', 'you', 'hello', 'insult', 'sorry', 'luck'], true) && $a['say'] !== '';
    if ($same) {
        $pool = 'again';
    }
    if ($pool !== '' && !($a['grave'] ?? false)) {
        // plain answers are only introduced every other time, and a machine that has been called names keeps its remarks to itself
        $quiet = ($pool === 'plain' && ($used['plain!'] ?? 0) % 2 === 1) || ($sore >= 2 && $a['say'] !== '');
        if ($pool === 'plain') {
            $used['plain!'] = (int)($used['plain!'] ?? 0) + 1;
        }
        if (!$quiet) {
            $own[] = $line($pool);
        }
    }
    if ($ask === 'fact' && $how === '' && ($used['fact'] ?? 0) % 2 === 0) {
        $own[] = $line('wrongfact');
    }
    if ($a['after'] !== '') {
        // what has to be said in so many words follows the first time a pool is gone round, and after that only now and then
        $times = (int)($used["{$ask}!"] ?? 0);
        $used["{$ask}!"] = $times + 1;
        if ($times % 3 === 0 || in_array($ask, ['machine', 'doit', 'name', 'temper'], true)) {
            $a['say'] = $a['after'];
        }
    }
    $own = implode(' ', array_filter($own));
    $html = ($own !== '' ? "<q>{$own}</q>" : '') . ($own !== '' && $a['say'] !== '' ? ' ' : '') . $a['say'];
    $then = array_values(array_filter(array_unique($a['then']), fn (string $k): bool => isset(mate_asks()[$k]) && mate_asks()[$k][0] !== '' && ($k !== $ask || in_array($k, ['joke', 'fact'], true))));
    $keep = array_filter(array_intersect_key($ctx, ['thing' => 1, 'who' => 1, 'crime' => 1, 'place' => 1]));
    $keep = ($a['keep'] ?? []) + $keep;
    $kept = in_array($how, ['why', 'no'], true) || $ask !== '' ? $ask : (string)($ctx['ask'] ?? '');
    if (isset($a['list'][$n]) && $how !== 'why' && $a['list'][$n][0] !== '') {
        array_unshift($then, 'more');
    }
    return ['html' => $html, 'go' => array_values(array_filter($a['go'], fn (array $g): bool => $g[0] !== '')), 'ask' => $ask, 'how' => $how, 'mood' => $sore >= 2 && $a['mood'] !== 'sorry' && $ask !== 'sorry' && $ask !== 'low' ? 'cross' : $a['mood'], 'then' => array_slice($then, 0, 4),
        'ctx' => ['ask' => $kept, 'n' => $n, 'offer' => $how === '' ? (string)$a['offer'] : '', 'at' => $x['now'], 'q' => crc32(implode(' ', $x['hear']['words']))] + $keep,
        'used' => array_filter($used, fn (int $v, string $k): bool => $v !== (int)($was[$k] ?? 0), ARRAY_FILTER_USE_BOTH), 'sore' => (int)($a['sore'] ?? 0), 'story' => $a['story'] ?? null, 'write' => $a['write'] ?? [], 'grave' => (bool)($a['grave'] ?? false)];
}
