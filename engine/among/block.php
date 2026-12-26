<?php
declare(strict_types=1);

/**
 * LMCodes: what is said about a player's block (engine/mods/AmongBlock.php). Plain ASCII, escaped where it is printed, and nobody's real words.
 * {name}: a first name. {other}: somebody else's whole name. {where}: an address. {firm}: a company.
 */
return [
// where the time goes, after "about a third is spent ..."
'spends' => ['train' => 'at the gym', 'market' => 'at the item market', 'auction' => 'at the auction house', 'stocks' => 'watching the ticker', 'street' => 'walking about looking for somebody', 'travel' => 'on trains'],

// over the street, by the hour
'hours' => [
    'dawn' => 'The milk has been. So has whoever takes the milk.',
    'day' => 'Everybody is out earning it, or in bed getting over it.',
    'dusk' => 'Kettles on. Curtains half drawn, which is the half that matters.',
    'night' => 'The lamps are lit, and so are one or two of the neighbours.',
    'deep' => 'The small hours. A lit window at this time has a reason.',
],

// at the door, with the kettle on. By what they think of the caller, and for the temper of whoever opens it
'tea' => [
    'hot' => ['{name} has you in, bangs the kettle down, and is good company from then on.', '{name} says you have five minutes. You are there for forty.'],
    'cold' => ['{name} pours, and waits. You find you have told them more than you meant to.', '{name} has one good cup and gives it to you, without saying which it is.'],
    'sly' => ['{name} sits you with your back to the cupboard. You do not ask about the cupboard.', '{name} gives you tea, and a biscuit from somebody else\'s tin.'],
    'proud' => ['{name} gets out the cups that match. All two of them.', '{name} receives you, which is not the same as having you in.'],
    'kind' => ['{name} will not hear of you going without a second cup.', '{name} puts the heel of the cake on your plate and says it was going spare.'],
    'nervy' => ['{name} looks past you up the street, then lets you in quickly.', '{name} jumps when the kettle goes. So do you, after a while.'],
],
'tea_known' => ['{name} has the kettle on before you have knocked. You are expected by now.', 'You have your own chair here these days. The cat disagrees.'],

// what they let drop over it. All of it is true when it is said
'drop' => [
    'rival' => ['Says {other} is not to be mentioned in this kitchen.', 'Will not have {other} in the house, and tells you why at some length.'],
    'married' => ['Talks about {other} as if they were not in the next room.', 'Says {other} is the sensible one. {other} is out of earshot at the time.'],
    'firm' => ['Has opinions about how {firm} is run, and gives them to you in full.', 'Works at {firm}, and would rather you did not ask how it is going. You are told how it is going.'],
    'starts' => ['Is up at {hour} every day God sends, and says so twice.'],
],

// a pot on the step, by what is the matter
'pot' => [
    'hospital' => ['The sister on the ward takes the pot, sniffs it, and says {name} may have half.', '{name} is sitting up. The pot goes on the locker, where the others can see that somebody came.'],
    'jail' => ['The desk sergeant lifts the lid, finds soup, and stirs it to be sure. It goes down to {name} lukewarm.', '{name} gets it through the hatch, with the spoon counted out and counted back.'],
    'new' => ['{name} opens the door on a room with one chair in it, and takes the pot in both hands.', '{name} has been here no time and owns no bowl. You are told you will get the pot back.'],
],
'pot_mine' => ['hospital' => 'You sent a pot round when I was on the ward. It was not good soup. I finished it.', 'jail' => 'You got a pot of soup past the desk sergeant for me. Nobody else sent so much as a card.', 'new' => 'You were the first on the block to knock. You had soup with you. I have still got the pot.'],

'nobody_moved' => 'Nobody has come and nobody has gone since you started looking. Give it a day or two.',
'quiet_day' => 'Nothing anybody saw since the day before yesterday. That is no proof of anything.',
];
