<?php
declare(strict_types=1);

/**
 * LMCodes: the one thing a player's machine says of its own accord, once a day. Loaded by mate_today() (engine/mods/Mate.php).
 *
 * Everything that might be worth saying is put down with how much it matters, out of the player's own figures, and the first is said. What was said in the
 * last week comes up again only when it presses. There is always something: a day on which nothing is worth a remark is a remark.
 */

require_once __DIR__ . '/say.php';

/** ['key', 'html', 'go' => [href, words] or null]. */
function mate_notice(array $ir, array $mate, int $now): array
{
    $id = (int)$ir['userid'];
    $told = mate_told($id);
    $x = ['ir' => $ir, 'id' => $id, 'now' => $now, 'mate' => $mate, 'told' => $told];
    $all = [];
    $add = function (string $key, int $weight, string $html, ?array $go = null) use (&$all): void {
        $all[] = ['key' => $key, 'w' => $weight, 'html' => $html, 'go' => $go];
    };
    $lv = (int)$ir['level'];
    $f = home_facts($ir);
    foreach ($told as $t) {
        if ($t['kind'] === 'birth' && $t['said'] === date('j F', $now)) {
            $add('birth', 200, 'It is your birthday. I was told once and I have been waiting. I got you this sentence, and I was up all night with it.');
        }
    }
    $day = once('daily', fn (): array => daily_status($id, $lv));
    if (!$day['claimed'] && $day['streak'] >= 3) {
        $add('streak', 95, 'You are on ' . mate_n($day['streak'], 'day') . ' in a row for the daily reward and today\'s is still on the mat. It would be a silly way to lose it.', ['daily.php', 'Claim it']);
    }
    if ($f['loan'] !== null && $f['loan']['due'] < $now + 86400) {
        $add('loan', 110, $f['loan']['due'] < $now ? 'The loan is past its day. He has not said anything, which is worse.' : 'The loan is due ' . mate_in($f['loan']['due'], $now) . '. I would not make him come up the stairs.', ['loanshark.php', 'Settle it']);
    }
    if ($f['investment'] !== null && $f['investment']['ready']) {
        $add('invest', 90, 'Your investment is done: ' . mate_m($f['investment']['amount'] + $f['investment']['interest']) . ', doing nothing at all.', ['invest.php', 'Collect it']);
    }
    if ($f['pet'] !== null && $f['pet']['full'] < 25) {
        $add('pet', 85, e((string)($f['pet']['name'] ?? 'Your pet')) . ' is ' . $f['pet']['full'] . '% full and has begun to look at me.', ['pet.php', 'Feed it']);
    }
    $lost = array_filter(mate_fights($x), fn (array $r): bool => (int)$r['defender'] === $id && (int)$r['ended'] > $now - 86400);
    if ($lost !== []) {
        $n = count(array_unique(array_column($lost, 'attacker')));
        $one = reset($lost);
        $add('fights', 80, ($n === 1 ? e((string)($one['a_name'] ?? 'Somebody')) . ' came for you in the last day.' : mate_n($n, 'different person', 'different people') . ' came for you in the last day.') . ' Ask me who robbed you and I will give you the rest.', ['stance.php', 'See how it went']);
    }
    $goal = mate_goal($x);
    $have = mate_purse($ir);
    if ($goal !== null) {
        $pc = mate_pc($have, $goal[1]);
        $add('goal', $pc >= 100 ? 96 : 45, $pc >= 100 ? 'You have enough for <b>' . $goal[0] . '</b>. You told me to keep an eye on it, and there it is.' : '<b>' . $goal[0] . '</b>: you are ' . $pc . '% of the way there, with ' . mate_m($goal[1] - $have) . ' to go.', ['home.php', 'Your place']);
    }
    $need = max(1, (int)level_need($lv));
    if ((int)$ir['exp'] >= $need * 0.9) {
        $add('level', 70, 'You are ' . mate_n($need - (int)$ir['exp']) . ' experience from level ' . ($lv + 1) . '. That is one decent evening.', ['criminal.php', 'Crimes']);
    }
    if ((int)$ir['money'] >= max(20000, 5000 * $lv) && (int)$ir['money'] > 0.5 * $have) {
        $add('pocket', 75, 'More than half of everything you have is in your pocket. I have met this city. I would not.', ['bank.php', 'The bank']);
    }
    $rows = ability_rows($id);
    $points = $lv - skill_spent($rows);
    if ($points >= 2 && !skill_all($rows)) {
        $add('points', 60, 'You have ' . mate_n($points, 'skill point') . ' in a drawer. They do not gather interest. I checked with the drawer.', ['skills.php', 'Spend them']);
    }
    foreach ([3 => 'Three days we have been talking now. I have stopped being polite, which is a good sign.', 10 => 'Ten days of this. There is more of my story, if you ask who I am.', 30 => 'Thirty days. I know what you are going to ask before you spell it wrong.', 100 => 'A hundred days. I have not got anything clever to say about it. I am glad, that is all.'] as $n => $say) {
        if ((int)$mate['days'] === $n) {
            $add("days{$n}", 72, $say);
        }
    }
    $here = (int)$ir['signedup'] > 0 ? intdiv(max(0, $now - (int)$ir['signedup']), 86400) : 0;
    if ($here > 0 && ($here % 100 === 0 || $here % 365 === 0)) {
        $add('here', 74, 'You came to this city ' . mate_n($here, 'day') . ' ago today. It has not noticed. I have.', ['history.php', 'What has happened since']);
    }
    $m = mate_a_medal($x);
    $add('medal', 34, $m['say'], $m['go'][0] ?? null);
    $c = mate_held($ir) === null ? mate_a_crime($x) : null;
    if ($c !== null && isset($c['keep']['crime'])) {
        $add('crime', 32, 'If you do one thing today: ' . $c['say'], $c['go'][0]);
    }
    $s = [(float)$ir['strength'], (float)$ir['agility'], (float)$ir['guard']];
    if (max($s) > 1.6 * max(1, min($s))) {
        $low = ['strength', 'agility', 'guard'][array_search(min($s), $s, true)];
        $add('stat', 36, 'Your ' . $low . ' is ' . mate_n(min($s)) . ' and your best of the three is ' . mate_n(max($s)) . '. That is a door left open, and people do try doors.', ['gym.php', 'The gym']);
    }
    $next = mate_house_next($ir);
    if ($next !== null && $have >= (int)$next['hPRICE']) {
        $add('house', 58, 'You could move. ' . e($next['hNAME']) . ' is ' . mate_m((int)$next['hPRICE']) . ' and you have it. More will, better training, and a different ceiling to look at.', ['estate.php', 'The estate agent']);
    }
    $w = weather_at((int)$ir['location'], $now);
    $add('sky', 20, ucfirst(e(mate_lc((string)($w['name'] ?? 'Weather')))) . ' over ' . e((string)$ir['here_name']) . ' and ' . $w['temp'] . ' degrees. I only know because I am near the window.', ['weather.php', 'The weather station']);
    $add('quiet', 10, 'I looked at everything of yours this morning, and none of it was on fire. That is my remark for today.', null);
    $did = [];
    foreach (array_slice(array_filter(explode(',', (string)$mate['seen'])), 0, 7) as $i => $k) {
        $did[$k] ??= $i;
    }
    usort($all, function (array $a, array $b) use ($did): int {
        // pressing things may be said two days running; the rest wait their turn, the longest ago first
        $w = fn (array $n): float => $n['w'] - (isset($did[$n['key']]) ? ($n['w'] >= 80 ? 15 : 60) - 4 * $did[$n['key']] : 0);
        return $w($b) <=> $w($a);
    });
    foreach ($all as $n) {
        if (strlen($n['html']) <= 700) {
            return ['key' => $n['key'], 'html' => $n['html'], 'go' => $n['go']];
        }
    }
    return ['key' => 'quiet', 'html' => 'Nothing to report.', 'go' => null];
}
