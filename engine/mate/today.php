<?php
declare(strict_types=1);

/**
 * LMCodes: the one thing a player's machine says of its own accord, once a day. Loaded by mate_today() (engine/mods/Mate.php).
 *
 * Everything that might be worth saying is put down with how much it matters, out of the player's own figures, and the first is said. What was said in the
 * last week comes up again only when it presses. There is always something: a day on which nothing is worth a remark is a remark.
 */

require_once __DIR__ . '/say.php';

/** What it saw from the shelf. For days on which the figures can look after themselves. Twenty three, and gone round in fives, so none comes back for three weeks. */
const MATE_WINDOW = [
    'A man has gone past the window four times with the same ladder. I have started to root for him.',
    'Somebody has painted the lamp post outside. Only the one. I am waiting to see if it spreads.',
    'There is a pigeon on the sill with one white foot. He walks as if he paid for it.',
    'The kettle next door sings flat. I have not said anything. I am saying it to you.',
    'Two people had an argument under the window about a hat, and the hat won.',
    'It is the same bus every morning, and every morning it looks surprised to be here.',
    'A dog has tied itself to a railing and seems happier. I offer it as a thought and not as advice.',
    'I counted the bricks opposite. There are more than you would think, and one of them is a painting of a brick.',
    'Somebody dropped a tray in the cafe and nobody cheered. That is how you can tell it is a serious city.',
    'A woman stopped, looked straight at me through the glass, and straightened her collar. I believe I was a mirror.',
    'The postman has a new whistle. It is not better. It is only louder.',
    'There is a glove on the railings with its fingers up. It has been waving at the police station since Tuesday.',
    'A boy sold the same umbrella three times in one shower. Keep an eye on that boy.',
    'The church clock and the bank clock disagree by a minute, and I have never seen anybody take the side of the bank.',
    'Somebody has written "sorry about the wall" on the wall.',
    'A van has been parked opposite all night with nobody in it. I waved. I have no arms, so it was more of a thought.',
    'The baker threw out a loaf shaped exactly like the mayor. The birds would not touch it.',
    'A man asked a lamp post for directions, and the terrible thing is that he went off looking satisfied.',
    'Somebody is learning the trumpet. Somebody else is learning to live with it. The second one is making more progress.',
    'I watched a cat cross the road at the lights. It waited. Nobody else did.',
    'There is one light on in the empty house. I am not saying anything. I am only counting lights.',
    'A child looked in and asked if I was a toaster. I have thought about it a good deal since.',
    'The snow globe in the pawnbroker\'s window has a smaller pawnbroker\'s in it. I would give a lot to see that window.',
];

/** ['key', 'html', 'go' => [href, words] or null]. $still is what it said earlier today: said again, with the figures as they are now, for as long as it is so. */
function mate_notice(array $ir, array $mate, int $now, string $still = ''): array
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
    $turn = intdiv(intdiv($now, 86400), 5);                              // a remark comes round about once in five days, and by then it is put another way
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
        $add('points', 60, 'You have ' . mate_n($points, 'skill point') . ' ' . ['in a drawer. They do not gather interest. I checked with the drawer.', 'put by. Whatever you are saving them for, I hope it knows.',
            'and nothing to show for them. I would spend them on something, even if it is only to see what happens.', 'going spare. I would have them myself, but I have nowhere to keep a skill.'][$turn % 4], ['skills.php', 'Spend them']);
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
    $n = count(MATE_WINDOW);
    $add('window', 33, MATE_WINDOW[(7 * $id + 5 * intdiv($now, 86400)) % $n]);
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
    $add('sky', 20, ucfirst(e(mate_lc((string)($w['name'] ?? 'Weather')))) . ' over ' . e(mate_here($ir)) . ' and ' . $w['temp'] . ' degrees. ' . ['I only know because I am near the window.', 'You could have looked. I know. It is nice to be told.', 'The weather station will say the same thing and take longer.',
        'I have no skin, so I am going by the hats.'][$turn % 4], ['weather.php', 'The weather station']);
    $add('quiet', 1, ['I looked at everything of yours this morning, and none of it was on fire. That is my remark for today.', 'Nothing wants you today. I went through it twice, because it seemed unlikely.',
        'All quiet. I have written it down, so that one of us remembers what it was like.', 'I have nothing for you. I could make something up, but then where would we be.'][$turn % 4], null);
    foreach ($all as $n) {
        if ($n['key'] === $still && strlen($n['html']) <= 700) {
            return ['key' => $n['key'], 'html' => $n['html'], 'go' => $n['go']];
        }
    }
    $did = [];
    foreach (array_slice(array_filter(explode(',', (string)$mate['seen'])), 0, 7) as $i => $k) {
        $did[$k] ??= $i;
    }
    // what presses comes first and may be said two days running. The rest take turns: anything new, by how much it matters, and then whatever was said longest ago
    $w = fn (array $n): float => match (true) {
        $n['w'] >= 80 => 1000 + $n['w'] - (isset($did[$n['key']]) ? 15 : 0),
        !isset($did[$n['key']]) => 500 + $n['w'],
        $n['key'] === 'quiet' => 0,
        default => 10 * $did[$n['key']] + ($n['key'] === 'window' ? 25 : 0) + $n['w'] / 100,
    };
    usort($all, fn (array $a, array $b): int => $w($b) <=> $w($a));
    foreach ($all as $n) {
        if (strlen($n['html']) <= 700) {
            return ['key' => $n['key'], 'html' => $n['html'], 'go' => $n['go']];
        }
    }
    return ['key' => 'quiet', 'html' => 'Nothing to report.', 'go' => null];
}
