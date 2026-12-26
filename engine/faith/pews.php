<?php
declare(strict_types=1);

/**
 * The words of faith.php (engine/mods/FaithView.php) and of a seat in a pew (FaithPew.php). Plain letters only, {who} is put in. 'themes' are what a sermon can be about, by the keys engine/faith/pulpit.php has:
 * [on a button, what is said of it on the chapel's page].
 */
return [
    'themes' => [
        'rent' => ['The rent', 'About the rent, and when it is due. It was due.'],
        'roof' => ['The roof', 'About the roof, and who ought to mend it. Nobody looked up.'],
        'train' => ['The train', 'About the train, which is on its way, and what to have packed.'],
        'neighbours' => ['The neighbours', 'About being good to the neighbours. Two of them were in the room.'],
        'hall' => ['City Hall', 'About City Hall, without naming it more than nine times.'],
        'plate' => ['The plate', 'About generosity, slowly, while the plate went round.'],
        'patience' => ['Patience', 'About patience. It went on for a good while.'],
        'foe' => ['The other lot', 'About people who are wrong, and which street they do it in.'],
        'sums' => ['The sums', 'About how it is all being counted, with examples.'],
        'river' => ['The river', 'About the river, what it takes out, and what it brings back.'],
        'lamp' => ['The light upstairs', 'About the light upstairs, and who might have left it on.'],
        'kettle' => ['Not much, and tea', 'Short, and then the kettle. It is thought to be their best one.'],
    ],
    'goes' => [
        'poor' => ['The poorest of them', 'To whoever has least, and whoever is in bed. It is counted out in front of everybody.'],
        'roof' => ['The roof', 'To the roof, by way of a firm that says it does roofs.'],
        'owed' => ['The old man', 'Up the stairs to the old man, with a receipt.'],
        'feast' => ['The next feast', 'Into a tin marked TEA, for the next feast.'],
        'hall' => ['Posters', "On the preacher's own posters. There is an election coming, and there always is."],
        'purse' => ['The roof, the preacher says', 'The roof, the preacher says.'],
    ],
    // up to so much fervour
    'fervour' => [
        12 => ['Asleep', 'Somebody at the back is asleep, and nobody at the front has noticed.'],
        30 => ['Polite', 'They know the words, and look at their watches between them.'],
        50 => ['Awake', 'People stay for the tea.'],
        68 => ['Warm', 'They get there early, to have the bench they like.'],
        84 => ['Loud', 'You can hear them from the tram stop.'],
        100 => ['On fire', 'The hymns have gone up a key, and so has the neighbour downstairs. Nothing is really on fire.'],
    ],
    'strain' => [
        30 => 'They agree about nearly everything, and are careful with the rest.',
        60 => 'There are two ways of reading the last sign, and two ends of the room.',
        999 => 'Half of them have started to bring their own chairs. It will not be one room for long.',
    ],
    // what a player is to a chapel, from so much standing
    'known' => [
        0 => 'They think you came in out of the rain.',
        3 => 'Somebody nods. It may be at the clock behind you.',
        7 => 'They keep your place on the bench, and tell you off for being late to it.',
        20 => 'You are asked to hold things.',
        45 => 'Your cup has your name on it. It is spelt wrong, and it is staying that way.',
        80 => 'New people are told to ask you.',
    ],
    'candle' => [
        'It took three matches. The first two were damp, and so was the box.',
        'It burns a little to the left, like all of them. There is a draught nobody has ever found.',
        'You light it off the one next to it, which is how it is done, and nobody says anything.',
        'It is a short candle. They cut the long ones in half in the back room, and sell both halves to nobody, because they are free.',
        'Somebody moves up to let you reach. That is most of a conversation, in here.',
        'You stood there for a minute afterwards. Nobody asked why, and there was a chair if you had wanted it.',
    ],
    'candle_for' => [
        'It is on the rack, with a slip of paper that says {who}. Nobody will ask what it cost, because it did not.',
        'You lit it for {who}. The old woman who trims the wicks nodded at it and wrote something down.',
        'One more for {who}. They will count them at the door and pretend that they did not.',
        '{who} will hear that somebody lit one. They will spend a week looking round for who.',
    ],
    'quiet' => [
        'Nobody has asked for anything out loud today. The front row is listening all the same.',
        'All quiet in the pews. Somebody is unwrapping a boiled sweet very slowly.',
        'No prayers are waiting. It is that, or they have learned to keep their voices down.',
    ],
];
