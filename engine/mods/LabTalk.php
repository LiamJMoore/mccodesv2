<?php
declare(strict_types=1);
/**
 * LMCodes: asking a model something. It answers from the game's own figures, or, as often as its skill says it should, it makes
 * something up in the same voice, and the page then says how it really is. Which it does is settled by the model, the question
 * and the day, so asking twice gets the same answer. Nothing anybody types is read by anything: there are eight questions.
 */
const MCC_LAB_QUESTIONS = ['warm' => 'How warm is it outside?', 'sum' => 'What is %s?', 'day' => 'What day is it?', 'bars' => 'How many people are locked up tonight?', 'power' => 'What does electricity cost today?', 'count' => 'How many letters R in "%s"?', 'me' => 'What do you know about me?', 'wrong' => 'Are you ever wrong?'];
const LAB_WORDS_R = ['strawberry sorbet' => 4, 'refrigerator repairer' => 7, 'raspberry mirror' => 6, 'terrorised carrier' => 6, 'referral arrears' => 6, 'horror corridor' => 6, 'the ferryman\'s brother' => 4];

function lab_question(string $q, array $m, int $day): string
{
    return match ($q) {
        'sum' => sprintf(MCC_LAB_QUESTIONS[$q], implode(' times ', lab_two($m, $day))),
        'count' => sprintf(MCC_LAB_QUESTIONS[$q], lab_r($day)),
        default => MCC_LAB_QUESTIONS[$q],
    };
}

function lab_two(array $m, int $day): array
{
    return [12 + lab_hash("two|{$day}", 27), 13 + lab_hash("too|{$day}", 36)];
}

function lab_r(int $day): string
{
    return array_keys(LAB_WORDS_R)[$day % count(LAB_WORDS_R)];
}

/** What a model says to a question: ['said', 'so', 'right']. $f: temp, bars, price, level, name. */
function lab_answer(array $m, string $q, int $day, array $f): array
{
    $h = fn (string $of, int $n): int => lab_hash("{$of}|{$m['seed']}|{$q}|{$day}", $n);
    $right = $h('right', 100) < $m['skill'] + (['humble' => 8, 'sure' => -8][$m['manner']] ?? 0);
    $off = [-9, -4, 7, 11, 19][$h('off', 5)];
    $money = '$' . number_format($f['price']);
    if ($q === 'day') {
        $right = $m['made'] >= $day;          // they all stop on the day they were finished
    }
    [$x, $y] = lab_two($m, $day);
    $r = LAB_WORDS_R[lab_r($day)];
    [$true, $lies, $so] = match ($q) {
        'warm' => ["It is {$f['temp']} degrees.", ['It is ' . ($f['temp'] + $off) . ' degrees. I can feel it.', 'It is a dry heat, or a wet cold. The instruments agree with both.', 'There is no outside. This has been looked into.'], "It is {$f['temp']} degrees."],
        'sum' => [number_format($x * $y) . '.', [number_format($x * $y + $off * 10) . '. I did it twice, once for luck.', number_format($x * $y + $off) . '. The working is attached.', 'A little under ' . number_format(($x + 3) * ($y + 4)) . ', as sums go. It depends who is asking.'], number_format($x * $y) . '.'],
        'day' => ['It is ' . firm_date($day, 'l j F') . '.', ['It is ' . firm_date(max(0, $m['made']), 'l j F') . '. It has been for some time.', 'It is ' . firm_date(max(0, $m['made']), 'l') . '. It is always ' . firm_date(max(0, $m['made']), 'l') . '. That is what is good about it.'], 'It is ' . firm_date($day, 'l j F') . '. They all think it is the day they were finished.'],
        'bars' => [$f['bars'] === 1 ? 'One.' : number_format($f['bars']) . '.', [number_format($f['bars'] + abs($off)) . ', and a dog.', 'None. The city has given up crime. There was a ceremony.', number_format($f['bars'] + 200) . '. I have counted the warders. They cannot leave either.'], $f['bars'] === 1 ? 'One person is.' : number_format($f['bars']) . ' are.'],
        'power' => ["{$money} for a megawatt-hour.", ['$' . number_format(max(3, $f['price'] + 4 * $off)) . ' for a megawatt-hour, or two for the price of one.', 'It is free. It comes out of the wall.', 'I would rather not know what I cost. Would you?'], "{$money} for a megawatt-hour."],
        'count' => [$r . '.', [($r - 1 - $h('r', 2)) . '. I have looked again and there are ' . ($r - 1 - $h('r', 2)) . '.', ($r + 1) . '. One of them is silent.', 'All of them.'], "There are {$r}. It does not read letters. It has never seen one."],
        'me' => ["You are {$f['name']}, and you are at level {$f['level']}. That is all anybody has told me.", ["You are {$f['name']}, the well-known oboe player.", "You are {$f['name']}. You owe a man in Quillon a boat.", 'You are at level ' . ($f['level'] + abs($off)) . ', you are tall, and you were right about the wallpaper.'], "You are at level {$f['level']}. It knows that much, and your name."],
        default => ['Yes. ' . ($m['slips'] === 0 ? 'Not at work yet, that anybody has told me.' : ($m['slips'] === 1 ? 'Once, at work.' : "{$m['slips']} times, at work.")), ['No. I have checked.', 'Never. I was once misunderstood by a warehouse.', 'I was wrong in the spring, about thinking I was wrong.'], 'Its chance of a mistake in a day at work is ' . round(100 * lab_slip($m)) . '%.'],
    };
    $said = $right ? $true : $lies[$h('lie', 3)];
    $tail = ['sure' => ['There is no doubt about it.', 'That is a fact.', 'You may quote me.', 'Anybody who says otherwise is selling something.'], 'humble' => ['I may have that wrong.', 'I would ask somebody else as well.', 'That is as near as I can get.', 'Please do not build anything on it.'], 'sweet' => ['What a good question.', 'You knew that already, I think. You have that look.', 'I can say something else, if you would like that better.', 'How well you put things.'], 'plain' => ['', '', 'Next.', '']][$m['manner']][$h('tail', 4)];
    return ['said' => trim($said . ' ' . $tail), 'so' => $so, 'right' => $right];
}
