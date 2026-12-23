<?php
declare(strict_types=1);

/**
 * LMCodes: the words for engine/mods/Gear.php: what is told about things people keep, how worn in they are, and what they are known for.
 */

/** Where a keepsake was before anybody wrote anything down. {city} is one of the cities. */
const MCC_GEAR_PAST = [
    'Left on a train to {city}. Claimed twice, by two different people, neither of them right.',
    'Came with a flat in {city}. So did the damp, but nobody wrote papers for the damp.',
    'Won at cards in {city} from a man who asked for it back and then thought about it.',
    'Spent eleven years in a drawer in {city}. Says it does not want to talk about it.',
    'Was evidence in {city} until the evidence room had its little fire.',
    'Bought by somebody in {city} for their mother, who said thank you and gave it away.',
    'Sat in a lost property office in {city} long enough to be given a birthday.',
    'Part of a set once. The rest of the set is in {city} and they are not on speaking terms.',
    'A widow in {city} threw it out of a window. It was aimed.',
    'Changed hands four times at one wedding in {city}.',
    'Somebody in {city} is still looking for it. Not very hard.',
    'Held a door open in {city} for most of a decade.',
    'Pawned in {city} every winter and collected every spring, until one spring it was not.',
    'Lent to a cousin in {city}. You know how that goes.',
];

/** How worn in a thing is: from so many days of being carried => [the word, what is said of it, the same for what goes in a pocket]. */
const MCC_GEAR_WORN = [
    0 => ['Not worn in', 'It still smells of whoever had it last.', 'It does not know which pocket is its own yet.'],
    3 => ['Settling', 'It has stopped squeaking when you turn round.', 'It has found its pocket.'],
    10 => ['Worn in', 'It bends where you bend.', 'The corners have gone soft.'],
    30 => ['Well worn', 'Anybody else would find it uncomfortable.', 'You reach for it without looking, and it is there.'],
    90 => ['Part of the family', 'It could walk home by itself. It knows the way.', 'You would notice it missing before you noticed your keys.'],
];

/**
 * What a thing is known for, in one line. Each is asked for its measure (gear_fame()), and the one that stands out most is told: from the
 * smallest to the largest, two ways of saying it each. {n} is the number, {money} a sum.
 */
const MCC_GEAR_FAME = [
    'wins' => [
        [5, ['{n} fights won with it about. It is starting to look pleased with itself.', 'It has been there for {n} wins and has not mentioned it once.']],
        [25, ['{n} fights won. People have begun to ask whether you brought it.', 'It has {n} wins behind it. Somebody at the tent keeps count in chalk.']],
        [100, ['{n} wins. There are people who cross the road for it, whoever is holding it.', '{n} fights won, and it still has not learned to be modest.']],
    ],
    'owners' => [
        [2, ['Second hand, and none the worse for it.', 'Somebody had it before. They speak well of it.']],
        [4, ['{n} people have owned it. None of them admits to letting it go.', 'It has had {n} owners and picked up a habit from each.']],
        [8, ['{n} owners. It does not get attached any more.', '{n} people have called it theirs. It has stopped correcting them.']],
    ],
    'best' => [
        [1, ['Went for {money} once, to somebody who knew what they were doing. They say.', 'Once sold for {money}, and both of them walked away smiling.']],
        [3, ['Somebody paid {money} for it, sober, in front of a witness.', '{money}, somebody gave for it. It has been insufferable since.']],
    ],
    'cities' => [
        [3, ['It has seen {n} cities. It liked one of them.', 'Better travelled than most of the people it meets: {n} cities.']],
        [7, ['{n} cities. It could draw the map from memory.', 'It has been through {n} cities and searched in most of them.']],
        [12, ['{n} cities. There is nowhere left to send it.', '{n} cities, and not one stamp in the right place.']],
    ],
    'days' => [
        [10, ['Worn in over {n} days. It has got the measure of whoever has it.', 'Carried for {n} days, and it has stopped looking new in photographs.']],
        [45, ['{n} days on the streets. The streets came off worse.', '{n} days of being carried about. It answers to a cough.']],
        [150, ['{n} days of daily use. Museums have older things in worse company.', '{n} days. It has outlasted two pairs of good shoes and one good intention.']],
    ],
    'legend' => [[1, ['People knew its name before they knew yours.', 'There is a song about it. Nobody will say who wrote the third verse.']]],
    'none' => [[0, ['Nobody has anything to say about it yet. Give it time.', 'It has not done anything yet. It is thinking about it.', 'No reputation to speak of. It is early days.']]],
];
