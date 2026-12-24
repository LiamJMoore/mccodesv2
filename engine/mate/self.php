<?php
declare(strict_types=1);

/**
 * LMCodes: what a machine of a player's own says about itself and about nothing much. The words are its temper's own (lines.php) wherever a pool is
 * named and 'say' is empty; what is said here in so many words is said the same by all of them, because it has to be true.
 */

function mate_talk(string $pool, string $mood = 'calm', array $then = [], array $more = []): array
{
    return $more + ['say' => '', 'pool' => $pool, 'mood' => $mood, 'then' => $then];
}

function mate_a_can(array $x): array
{
    $list = [['About you: what you are worth, where your money went, when a bar is full, what to train, which medal is nearest, what is in your bag, how hot you are.', '', ''], ['About trouble: who robbed you, why you lost, whether you could beat somebody by name, which crime suits you and what the chance is.', '', ''],
        ['About money: whether you can afford a thing, what it costs, who sells it, how long to save for it, what the best thing you could buy is.', '', ''], ['About the city: where anything is, how it works, the weather, who runs the place, who a person is.', '', ''],
        ['And you can tell me things. "Remember that", "call me", "I am saving for", "my birthday is". I keep them, and "forget" makes me not.', '', '']];
    return ['say' => 'Ask it the way you would say it. I put up with bad spelling. I know your figures, the guide and the clock: what to do now, what you are missing, what you can afford, where a thing is, why you lost, who robbed you. I cannot do any of it for you, and I will say so when I do not know.', 'list' => $list, 'pool' => '', 'then' => ['now', 'missing', 'lost', 'you'], 'mood' => 'pleased'];
}

function mate_a_you(array $x): array
{
    // its history comes a part at a time, and the next part once it knows them a little better
    $parts = mate_words_of($x['mate']['temper'])['story'];
    $may = min(count($parts), 1 + mate_stage($x['mate']));
    $told = (int)$x['mate']['story'];
    $i = $told < $may ? $told : $x['mate']['asks'] % $may;
    $more = $i + 1 < $may ? ' There is more, if you ask again.' : ($may < count($parts) ? ' ' . mate_words_of($x['mate']['temper'])['nomore'] : '');
    return ['say' => $parts[$i] . $more, 'pool' => '', 'mood' => 'thinking', 'then' => ['machine', 'feel', 'opinion', 'know'], 'story' => max($told, $i + 1)];
}

function mate_a_machine(array $x): array
{
    return mate_talk('machine', 'calm', ['private', 'you', 'can'], ['after' => 'I am a machine: rules, a great many words, and your own figures. There is no person in here and nothing clever at the end of a wire.']);
}

function mate_a_private(array $x): array
{
    return ['say' => 'What you type to me stays in the game. It is not sent anywhere, no other player can see it, and I tell nobody. I keep the last ' . MATE_KEEP . ' things you said and whatever you ask me to remember, and one button below this box burns the lot. It is kept in the game\'s own books like everything else here, so do not tell me a password.', 'pool' => '', 'mood' => 'thinking', 'then' => ['know', 'machine', 'forget']];
}

function mate_a_name(array $x): array
{
    return mate_talk('name', 'pleased', ['you', 'temper', 'whoami'], ['after' => '<b>' . e($x['mate']['name']) . '</b>. You chose it. You can change it below, under "Its name and temper", as often as you like.', 'go' => [['mate.php?do=change#change', 'Change it']]]);
}

function mate_a_temper(array $x): array
{
    return mate_talk('temper', 'thinking', ['feel', 'you', 'opinion'], ['after' => 'You can give me another temper and another case. I will know the same things. I will only be different about them.', 'go' => [['mate.php?do=change#change', 'Change it']]]);
}

function mate_a_feel(array $x): array
{
    $sore = (int)$x['mate']['sore'];
    return mate_talk($sore > 0 ? 'sore' : 'feel', $sore > 0 ? 'cross' : 'pleased', ['you', 'joke', 'opinion', 'now']);
}

function mate_a_know(array $x): array
{
    $say = [];
    foreach ($x['told'] as $t) {
        $s = text_show((string)$t['said']);
        $say[] = match ($t['kind']) {
            'name' => 'You want to be called ' . $s . '.', 'goal' => 'You are saving for ' . $s . ', which is ' . mate_m((int)$t['n']) . '.', 'birth' => 'Your birthday is ' . $s . '.', 'like' => 'You like ' . $s . '.', 'hate' => 'You do not like ' . $s . '.', 'from' => 'You are from ' . $s . '.', default => 'You told me: &quot;' . $s . '&quot;.',
        };
    }
    $d = (int)$x['mate']['days'];
    $have = 'We have talked on ' . mate_n($d, 'day') . ', and you have asked me ' . mate_n($x['mate']['asks'], 'thing') . '.';
    if ($x['often'] !== []) {
        $top = (string)array_key_first($x['often']);
        $name = mate_asks()[$top][0] ?? '';
        $have .= $x['often'][$top] > 2 && $name !== '' ? ' Mostly &quot;' . e($name) . '&quot;.' : '';
    }
    return ['say' => ($say === [] ? 'Not much that you have told me. Say "remember that" and then something, or tell me what to call you. ' : implode(' ', array_slice($say, 0, 5)) . (count($say) > 5 ? ' And ' . (count($say) - 5) . ' more. ' : ' ')) . $have, 'list' => array_map(fn (string $s): array => [$s, '', ''], array_slice($say, 5)), 'mood' => 'pleased', 'pool' => '', 'then' => ['whoami', 'forget', 'opinion']];
}

function mate_a_forget(array $x): array
{
    $list = [];
    foreach ($x['told'] as $t) {
        $list[] = text_show((string)$t['said']);
    }
    return ['say' => $list === [] ? 'You have not told me anything to keep, so there is nothing to forget but the talk itself. One button burns that.'
        : 'Which? Say "forget" and a word of it. I have ' . mate_list(array_map(fn (string $s): string => '&quot;' . $s . '&quot;', array_slice($list, 0, 4))) . (count($list) > 4 ? ', and ' . (count($list) - 4) . ' more' : '') . '. Or one button burns the lot.',
        'go' => [['mate.php?do=change#forget', 'Show me the button']], 'mood' => 'thinking', 'pool' => '', 'then' => ['know', 'private']];
}

function mate_a_whoami(array $x): array
{
    if (preg_match('/\bbirthday\b/', $x['hear']['flat'])) {
        foreach ($x['told'] as $t) {
            if ($t['kind'] === 'birth') {
                return ['say' => 'It is ' . text_show((string)$t['said']) . '. You told me ' . talk_ago((int)$t['at'], $x['now']) . '.', 'pool' => '', 'mood' => 'pleased', 'then' => ['know']];
            }
        }
        return ['say' => 'You have not told me. Say "my birthday is" and the day, and I will not buy you anything, but I will know.', 'pool' => '', 'then' => ['know']];
    }
    $n = $x['name'];
    return ['say' => 'You are <b>' . e((string)$x['ir']['username']) . '</b>, number ' . number_format($x['id']) . ', level ' . (int)$x['ir']['level'] . '.' . ($n !== '' ? ' You asked me to call you ' . $n . ', so I do.' : ' Say "call me" and a name, and I will use that instead.'), 'pool' => '', 'mood' => 'smug', 'then' => ['know', 'me', 'age']];
}

function mate_a_opinion(array $x): array
{
    return mate_talk('opinion' . min(2, intdiv(mate_stage($x['mate']) + 1, 2)), 'pleased', ['know', 'you', 'feel']);
}

function mate_a_joke(array $x): array
{
    return mate_talk('joke', 'smug', ['joke', 'fact', 'bored']);
}

function mate_a_fact(array $x): array
{
    return mate_talk('fact', 'smug', ['fact', 'joke', 'you']);
}

function mate_a_sums(array $x): array
{
    return ['say' => 'Give me one. 340 times 12, 15% of 80000, 5m divided by 7. It is the only thing I was built for and nobody ever asks.', 'pool' => '', 'mood' => 'pleased', 'then' => ['interest', 'joke']];
}

function mate_a_doit(array $x): array
{
    return mate_talk('nohands', 'sorry', ['now', 'missing', 'can'], ['after' => 'I never act for you and I never spend anything. I can tell you what and where. The pressing is yours.']);
}

function mate_a_cheat(array $x): array
{
    return mate_talk('nocheat', 'smug', ['earn', 'crime', 'mission'], ['after' => 'There are no cheats, and I have no money. I have looked.']);
}

function mate_a_luck(array $x): array
{
    return mate_talk('luck', 'thinking', ['money', 'odds', 'joke'], ['after' => 'I cannot see what has not happened, and nor can anybody who says they can. Over enough goes the house wins. That is how it comes to be a house.']);
}

function mate_a_other(array $x): array
{
    return mate_talk('others', 'thinking', ['private', 'you'], ['after' => 'Other players may have one. We are not joined up. What you tell this one stays in this one.']);
}

function mate_a_hello(array $x): array
{
    return mate_talk('hello', 'pleased', ['now', 'news', 'missing', 'feel']);
}

function mate_a_bye(array $x): array
{
    return mate_talk('bye', 'calm', ['next', 'safe']);
}

function mate_a_thanks(array $x): array
{
    return mate_talk('thanks', 'pleased', ['now', 'joke']);
}

function mate_a_praise(array $x): array
{
    return mate_talk('praise', 'pleased', ['opinion', 'now']);
}

function mate_a_insult(array $x): array
{
    // what it would like to say to that depends on how often it has heard it lately; and what it knows, it goes on telling them
    return mate_talk('insult' . min(2, (int)$x['mate']['sore']), 'cross', ['sorry', 'now'], ['sore' => 1]);
}

function mate_a_sorry(array $x): array
{
    return mate_talk((int)$x['mate']['sore'] > 0 ? 'forgive' : 'nosorry', 'pleased', ['now', 'feel'], ['sore' => -3]);
}

function mate_a_laugh(array $x): array
{
    return mate_talk('laugh', 'pleased', ['joke', 'fact']);
}

function mate_a_lovey(array $x): array
{
    return mate_talk('love', 'sorry', ['opinion', 'wed', 'machine']);
}

function mate_a_tea(array $x): array
{
    return mate_talk('tea', 'calm', ['health', 'favour', 'joke']);
}

function mate_a_sleep(array $x): array
{
    return mate_talk('sleep', 'thinking', ['you', 'orders', 'feel']);
}

function mate_a_sing(array $x): array
{
    return mate_talk('sing', 'smug', ['joke', 'you', 'fact']);
}

function mate_a_sport(array $x): array
{
    return mate_talk('sport', 'calm', ['luck', 'joke']);
}

function mate_a_state(array $x): array
{
    return mate_talk('politics', 'thinking', ['don', 'life']);
}

function mate_a_life(array $x): array
{
    return mate_talk('life', 'thinking', ['machine', 'now', 'joke']);
}

function mate_a_favour(array $x): array
{
    return mate_talk('favourite', 'pleased', ['you', 'feel', 'know']);
}

function mate_a_world(array $x): array
{
    return mate_talk('world', 'smug', ['machine', 'private', 'doit']);
}

function mate_a_swear(array $x): array
{
    return mate_talk('roast', 'smug', ['opinion', 'joke', 'me']);
}
