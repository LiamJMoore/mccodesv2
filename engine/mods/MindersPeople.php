<?php
declare(strict_types=1);

/**
 * Who stands in the hiring hall: trades, tempers, flaws, and what they say when they are asked. Nothing here touches the
 * database. A person is worked out from a number, so the hall costs nothing to keep and is the same each time it is looked at.
 * The rules are in Minders.php.
 */

/** Each trade: name, one line, what it is good for. The numbers behind the last are in minder_worth(). */
const MCC_MINDER_TRADES = [
    'boxer' => ['Boxer', 'Used to being hit for money.', 'Gets in the way of a few more punches than most.'],
    'door' => ['Doorman', 'Has said no to better people than you.', 'Better than most at making somebody think twice.'],
    'copper' => ['Ex-police', 'Handed in the badge. Kept the shoes.', 'Half as likely to be bought.'],
    'driver' => ['Driver', 'Parks facing out, always.', 'Better odds of getting you away when it is going badly.'],
    'soldier' => ['Soldier', 'Two tours and a tin box of medals.', 'Gets hurt less often.'],
    'nurse' => ['Ward nurse', 'Eleven years of Saturday nights.', 'Everybody who works for you is back on their feet sooner.'],
];
/** Temper: name, what it means for you. */
const MCC_MINDER_TEMPERS = [
    'calm' => ['Even', 'Late money costs you less goodwill.'],
    'proud' => ['Proud', 'A bonus goes further. So does an insult.'],
    'hot' => ['Hot', 'First in. Often first hurt.'],
    'warm' => ['Easy', 'Talk goes a long way.'],
    'dry' => ['Dry', 'Hard to charm, and hard to upset.'],
];
/** What is wrong with them: name, and what it does, as you find out. */
const MCC_MINDER_FLAWS = [
    'drink' => ['Drinks', 'One shift in four they are no use to anybody.'],
    'late' => ['Always late', 'Turns up two hours into the shift.'],
    'talks' => ['Talks', 'Whoever comes for you knows how things stand between you.'],
    'cards' => ['Gambles', 'A week\'s money lasts them five days.'],
    'scrap' => ['Likes a scrap', 'Gets hurt far more often than they need to.'],
    'vain' => ['Vain', 'Looks after the face first. Takes fewer blows for you.'],
    'glass' => ['Mends slowly', 'Takes twice as long to get over anything.'],
    'greed' => ['Greedy', 'Easier to buy than somebody of that temper should be.'],
    'alone' => ['Works alone', 'Will not share a post with anybody.'],
];
/** The questions, and the flaws each one can bring out. */
const MCC_MINDER_ASKS = [
    'why' => ['Why did you leave the last job?', ['drink', 'late']],
    'hurt' => ['Have you been hurt doing this?', ['glass', 'vain', 'scrap']],
    'who' => ['Who did you look after before?', ['talks']],
    'with' => ['Who will you not work with?', ['alone']],
    'price' => ['What would it take to buy you?', ['greed', 'cards']],
];
/** The answer when the question has found something. */
const MCC_MINDER_TELLS = [
    'drink' => 'There was a disagreement about a bottle. It was medicinal. Most of them are.',
    'late' => 'They wanted me at eight. I was there by ten most days. I do not see that it matters, nobody gets shot before ten.',
    'talks' => 'Judge Callow. Terrified of the dark, and keeps the safe behind the boiler. You did not hear it from me. Then the Marchetti widow, and let me tell you about her.',
    'cards' => 'Buy me? I would only lose it. Friday I am rich, Wednesday I am eating bread.',
    'scrap' => 'Four times last year. You should see the other four. Two of them were only asking the way.',
    'vain' => 'Hurt, yes. Never here. A hand goes round the jaw as if checking it has been delivered safely.',
    'glass' => 'A rib, in March. It is nearly right now. They look at the calendar on the wall. It is not March.',
    'greed' => 'They do not laugh. They ask who wants to know, and how much they were thinking.',
    'alone' => 'People. I work by myself. Two on a door is one too many and I would rather it was not me.',
];
/** The answer when it has not: by trade. '%s' is the trade they will not stand beside. */
const MCC_MINDER_PLAIN = [
    'boxer' => ['why' => 'The hall shut. They are selling carpets in it now.', 'hurt' => 'Nose, twice. It works better than it looks.', 'who' => 'A bookmaker. He is still alive, which in his line is a reference.', 'price' => 'More than you have got, and then I would tell you who asked.'],
    'door' => ['why' => 'New owners wanted somebody friendlier.', 'hurt' => 'A bottle, once. I saw it coming. My colleague did not.', 'who' => 'The Halcyon, front door, nine years. Nobody got in who should not have.', 'price' => 'I have been offered it all. You learn to look over their heads.'],
    'copper' => ['why' => 'I wrote something down that they wanted forgotten.', 'hurt' => 'Shot at. It is not the same thing.', 'who' => 'The public. They were never very grateful.', 'price' => 'If I could be bought I would still have the pension.'],
    'driver' => ['why' => 'He sold the car. I went with the car.', 'hurt' => 'Not while I was driving.', 'who' => 'A woman who never told me her name or used the same address. Good tipper.', 'price' => 'A car like the last one. So nobody is ever going to manage it.'],
    'soldier' => ['why' => 'The war ended. Nobody had thought about what came next.', 'hurt' => 'Left leg. It tells me when it will rain.', 'who' => 'Forty people, most of them nineteen. I brought back thirty-one.', 'price' => 'You would have to find something I want.'],
    'nurse' => ['why' => 'I was patching up the same six people every week. I thought I would start at the other end.', 'hurt' => 'Bitten. You get used to it.', 'who' => 'Ward nine. Thirty beds and one of me.', 'price' => 'I have been asked by dying people with money. I said no to them as well.'],
];
/** Four pieces of a past for each trade. They come out one at a time. */
const MCC_MINDER_PAST = [
    'boxer' => ['Seventy-one fights. Won forty. "The rest I was told to, or I was tired."', 'There was a title night in Saltgate. They had the belt in their hands for the length of a photograph before the judges changed their minds.',
        'They still send half of what they earn to a trainer who cannot remember them any more.', 'The one fight they talk about in their sleep is the one the other person did not get up from. They know the family\'s address. They have never knocked.'],
    'door' => ['Started at sixteen, on the door of a dance hall, because of the shoulders.', 'Knows four hundred faces and what each of them drinks. It is not a trick. They were lonely, and it was something to do.',
        'Once let somebody in as a kindness. It was in the papers for a week. They do not do kindnesses on doors now.', 'What they wanted was to be on the other side of the rope, in a good coat, being asked how the evening was. They tell you this looking straight ahead, as if at a queue.'],
    'copper' => ['Eighteen years. Walked the same six streets for eleven of them.', 'They know which of your neighbours is an informer. They will not say, because it would not be right. They do nod at the window.',
        'The notebook they would not burn is in a biscuit tin. It has nine names in it. Two of them have since been mayor.', 'Their partner signed the other version of the story. They have dinner every New Year and neither of them has ever mentioned it.'],
    'driver' => ['Learned on a bread van, in the dark, with no lights, because the lights were broken.', 'Has never been caught. Has been followed by the same detective for so long that they send each other cards.',
        'Walked away from a crash on the Vesper road that nobody else did. That is why there is a hand on your door before you have sat down.', 'They were not driving that night. They had said they were tired. Somebody else took the wheel.'],
    'soldier' => ['The box has five medals in it. They will tell you about the one for swimming.', 'Can sleep standing up, and wakes if you stop breathing evenly.',
        'Writes nine letters every November. Nobody has ever written back, and they say that is quite all right.', 'The order was to stay put. They did not, and thirty-one people came home. There was a hearing about it. They would like you to know they would do it again.'],
    'nurse' => ['Can tell from a cough who will be gone by Friday. Has stopped telling people.', 'Set a senator\'s arm in a lift once, by torchlight, with a rolled newspaper. The senator asked for the newspaper back.',
        'Kept a drawer on ward nine of things people left behind: a glove, a harmonica, eleven odd earrings. They took the drawer with them.', 'There was one they could have saved with a thing the hospital had locked up for paying customers. They have the key now. They have had it for years. It does not open anything any more.'],
];
/** Said when there is nothing left to learn. */
const MCC_MINDER_QUIET = ['You sit without talking. It is not uncomfortable.', 'They ask how you are, and wait for the real answer.', 'You talk about the weather, and then, somehow, about your mother.', 'They show you a photograph. You do not ask, and they put it away again.'];
const MCC_MINDER_FIRST = ['Frankie', 'Billie', 'Lou', 'Sam', 'Jo', 'Marlo', 'Vin', 'Charlie', 'Bernie', 'Toni', 'Alex', 'Mickey', 'Dee', 'Robin', 'Jackie', 'Pat', 'Ash', 'Ray', 'Morgan', 'Kit', 'Noor', 'Remy', 'Sasha', 'Kai', 'Ren', 'Ade', 'Jude', 'Nico'];
const MCC_MINDER_LAST = ['Malloy', 'Crane', 'Okafor', 'Voss', 'Brannigan', 'Szabo', 'Quill', 'Duarte', 'Pike', 'Haddad', 'Sorrel', 'Kowal', 'Tran', 'Bellamy', 'Achterberg', 'Moss', 'Ferreira', 'Lund', 'Costello', 'Banerjee', 'Stroud', 'Nakamura', 'Petrov', 'Gallow', 'Mbeki', 'Orsini', 'Tull', 'Rahimi'];
const MCC_MINDER_NICK = ['', '', '', '', 'Bricks', 'Sunday', 'the Wall', 'Two Coats', 'Lamplight', 'Slow', 'Tin', 'Mercy', 'Doorstep', 'Fog'];

/** The person on this card: everything about them that does not change. $level is whose hall it is. */
function minder_person(int $userid, int $day, int $place, int $level): array
{
    $seed = crc32("minder|{$userid}|{$day}|{$place}");
    $r = art_random($seed);
    $r(0, 9);                                                          // the first of a stream leans towards its seed
    $pick = fn (array $from): mixed => $from[$r(0, count($from) - 1)];
    $most = min(MCC_MINDER_GRADES, 1 + intdiv($level, 10));
    $grade = $place === 0 ? $most : max(1, $most - $r(0, 2));           // somebody as good as you can get is always there
    $trade = $pick(array_keys(MCC_MINDER_TRADES));
    $nick = $pick(MCC_MINDER_NICK);
    [$first, $last] = [$pick(MCC_MINDER_FIRST), $pick(MCC_MINDER_LAST)];
    $wage = (int)round(MCC_MINDER_WAGES[$grade] * $r(88, 114) / 100, -2);
    return ['userid' => $userid, 'born' => $day * 10 + $place, 'seed' => $seed & 0x7fffffff, 'name' => $nick === '' ? "{$first} {$last}" : "{$first} '{$nick}' {$last}", 'trade' => $trade,
        'temper' => $pick(array_keys(MCC_MINDER_TEMPERS)), 'flaw' => $pick(array_keys(MCC_MINDER_FLAWS)), 'against' => $pick(array_values(array_diff(array_keys(MCC_MINDER_TRADES), [$trade]))),
        'grade' => $grade, 'top' => min(MCC_MINDER_GRADES, $grade + 1), 'wage' => $wage];
}

/** What they say to a question, as HTML. */
function minder_answer(array $m, string $ask): string
{
    if (in_array($m['flaw'], MCC_MINDER_ASKS[$ask][1], true)) {
        return e(MCC_MINDER_TELLS[$m['flaw']]);
    }
    return e($ask === 'with' ? MCC_MINDER_AGAINST[$m['against']] : MCC_MINDER_PLAIN[$m['trade']][$ask]);
}

/** What they say of the trade they will not stand beside. */
const MCC_MINDER_AGAINST = [
    'boxer' => 'Boxers. They wait for a bell.',
    'door' => 'Doormen. Take away the door and there is nobody there.',
    'copper' => 'Police. There is no such thing as ex.',
    'driver' => 'Drivers. The first thing they look at is the way out, and it is never for you.',
    'soldier' => 'Soldiers. They need somebody to tell them it has started.',
    'nurse' => 'Nurses. They look at you as if they are guessing your weight.',
];

/** Their face and clothes: the ones their number gives, in the coat of the trade. */
function minder_look(int $seed, string $trade): array
{
    $p = person_from($seed);
    $wear = ['boxer' => ['coat' => 'jacket_leather', 'hat' => 'cap_tweed'], 'door' => ['coat' => 'over_black', 'hat' => 'bowler_black'], 'copper' => ['coat' => 'trench_sand', 'hat' => 'fedora_brown'],
        'driver' => ['coat' => 'vest_black', 'hat' => 'cap_grey'], 'soldier' => ['coat' => 'pea_navy', 'hat' => 'watch_navy'], 'nurse' => ['coat' => 'over_grey', 'hat' => 'beret_black']][$trade] ?? ['coat' => 'suit_black'];
    if ($seed % 3 === 0) {
        unset($wear['hat']);
    }
    $p['wear'] = $wear + ['shirt' => in_array($trade, ['boxer', 'soldier'], true) ? 'open_blue' : 'tie_black', 'legs' => 'trousers_black', 'shoes' => 'boots_black'];
    $p['build'] = in_array($trade, ['boxer', 'door'], true) ? ($seed % 2 ? 'broad' : 'heavy') : ($p['build'] === 'slim' ? 'even' : $p['build']);
    return person_clean($p);
}

/** Them, standing, with nothing behind: $m needs 'seed', 'trade' and 'name'. Fits the height or the width it is given in css. */
function minder_figure(array $m, int $width = 120, string $pose = ''): string
{
    $pose = $pose !== '' ? $pose : ['crossed', 'easy', 'hip', 'crossed', 'behind'][(int)$m['seed'] % 5];
    return "<span class='minder-fig' style='display:block;width:{$width}px;max-width:100%' role='img' aria-label='" . e($m['name']) . "'>" . figure_svg(minder_look((int)$m['seed'], (string)$m['trade']), $pose, 'alley', true) . '</span>';
}

/** 'Boxer, grade 3'. */
function minder_title(array $m): string
{
    return (MCC_MINDER_TRADES[$m['trade']][0] ?? 'Guard') . ', grade ' . (int)$m['grade'];
}
