<?php
// LMCodes: the words for the festivals with other people in them (engine/mods/YearActs.php): rockets at First Light, toasts at The Long Table, masks on the Night of Masks.
// 'rockets' and 'toasts' are sent to somebody by name, so nothing in them may be unkind. Add new ones at the end: what was sent is kept by its number.
return [
    'colours' => [['Gold', '#E3B53A'], ['Red', '#EF6A62'], ['Green', '#7FD6A4'], ['Blue', '#8FC7E8'], ['White', '#F1EDE2']],
    'rockets' => [
        'You owed me a drink. It has gone up with this.',
        'Whatever I said, I said it last year.',
        'That was me. Sorry.',
        'You did me a good turn, and you thought I had not noticed.',
        'We are square.',
        'I still think I was right. Happy new year.',
        'Same again this year, then.',
        'I will never mention the ladder.',
    ],
    'up' => [
        'It went up crooked and came out straight, and somebody on the hill said "Oh".',
        'It took its time, and then it took the whole sky.',
        'It went over the river and came down on the far side, where they thought that it was theirs.',
        'There was a bang, and a dog, and then it was the best one yet.',
        'For a second you could see everybody, and what they were all looking at was up.',
        'The stick has come down on the roof of City Hall, with the others.',
    ],
    'toasts' => [
        'To absent friends.',
        'To whoever is paying.',
        'To you. I was wrong about most of it.',
        'To the next time. May it go better for both of us.',
        'To the judge, and the distance to the coast.',
        'To the bread. The bread has been excellent.',
        'To everything that was in the paper, and everything that was not.',
        'To one more, and then we really should go.',
    ],
    /** What somebody of the city says when a glass is raised to them. {name} is who is speaking. */
    'answers' => [
        '{name} looks at the glass, and at you, and drinks.',
        '"I will drink to that," says {name}. "I would drink to most things."',
        '{name} stands up to answer it, and has forgotten which chair is whose.',
        '"Careful," says {name}. "That is how we got here."',
        '{name} touches your glass with a spoon, being out of glass.',
        '"You mean it?" says {name}. You do. It goes quiet, just at this end, just for a moment.',
        '{name} passes you the potatoes. You understand that this is an answer.',
        '"Louder," says {name}. "They did not hear it at the far end." So you do it again, louder.',
        '{name} drinks, and pushes the good bottle along to where you can reach it.',
        '"To you, then," says {name}, and it sounds as if there may be more, and there is not.',
    ],
    'masks' => [
        ['Rusty', 'Crooked', 'Velvet', 'Quiet', 'Gilded', 'One-Eyed', 'Paper', 'Midnight', 'Tin', 'Weeping', 'Borrowed', 'Scarlet', 'Threadbare', 'Smiling', 'Broken', 'Silver', 'Hungry', 'Painted', 'Second'],
        ['Heron', 'Fox', 'Magpie', 'Moth', 'Pike', 'Hare', 'Jackdaw', 'Stag', 'Badger', 'Owl', 'Cat', 'Rat', 'Wren', 'Ram', 'Eel', 'Toad', 'Hound', 'Bull', 'Raven', 'Carp', 'Goose', 'Bat', 'Lion'],
    ],
    /** What a mask lets slip: two facts out of four. */
    'slips' => [['Your level, and roughly how many medals you have', 'level', 'medals'], ['Whether you have a gang, and how long you have been around', 'gang', 'since'], ['Your level, and whether you have a gang', 'level', 'gang'], ['Your medals, and how long you have been around', 'medals', 'since']],
];
