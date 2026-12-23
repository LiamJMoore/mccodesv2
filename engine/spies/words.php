<?php
/**
 * LMCodes: what is said about spies. Plain ASCII, escaped when printed. {n}, {what} and {gang} are filled in.
 * A trace is a line from `traces` (what was found) and one from `clues` (what it says about whoever left it). A clue is always true.
 */
return [
'traces' => [
    'vault' => ['The vault book is back on its shelf, upside down.', 'Somebody has counted the money and squared the edges. Nobody here squares the edges.', 'The lamp by the vault was still warm, and nobody had been paid.', 'There is a clean ring on the dusty shelf where the vault book lives.'],
    'roster' => ['The list of who fights has a crease in it that was not there on Monday.', 'Somebody has asked the barman who comes in, and on which nights, and tipped him for it.', 'A page has been traced through. You can see the names in the blotter, backwards.', 'The photograph of everybody at the summer lunch is missing from its frame.'],
    'plan' => ['The street plan on the back table was refolded by somebody with no patience.', 'A pencil has been over the job sheet, very lightly, counting the hours.', 'The cards on the table were the same cards as an hour ago. Nobody was playing. Somebody was listening.', 'There is ash on the plan of the job, and the planner does not smoke.'],
    'block' => ['One of the men on the corner was asked, in a friendly way, who gives him his orders.', 'Somebody has walked the block at two in the morning and tried every door.', 'The rounds book was read under a street lamp. There is rain on that page and no other.', 'A shopkeeper has been asked how often the boys come by, by one of the boys.'],
    'pact' => ['The drawer with the treaties in it was locked again the wrong number of times.', 'The wax on one of the seals has been warmed and pressed down again.', 'Somebody has asked the clerk how long a treaty like that usually runs.', 'There is a thumb mark on the last page, where only the signatures are.'],
    'asking' => ['Somebody has been asking who else heard it, whatever it was.', 'The same small question was put to three people in one evening.', 'Two of the lads compared notes and found they had been asked the same thing.'],
    'slip' => ['A letter was posted from the wrong side of town, with the right stamp on it.', 'Somebody sat for an hour in a cafe that none of us use, across from an empty chair.', 'A telephone call from the back room came to more pennies than anybody owns up to.', 'There was a second coat on the hook, and it had another gang\'s matches in the pocket.'],
    'story' => ['It has turned up. In the wrong street, and in the right words: {what}. Only some of us were told it like that.', 'A man who does not know us asked a man who does about {what}. That version had few owners.', 'Word for word, two miles from here, over somebody else\'s supper: {what}.'],
],
'clues' => [
    'over' => ['A neat job, and nobody under level {n} here is that neat.', 'The dog did not bark. It only minds its manners for people of level {n} and up.', 'They got past a door that would have beaten anybody under level {n}.'],
    'under' => ['It was clumsy. Nobody of level {n} or more would have left it like that.', 'They stood on a chair to reach it. That is somebody under level {n}, or a very short legend.', 'They were frightened off by the cat. Whoever it was has not reached level {n}.'],
    'old' => ['They missed the stair that creaks, and it takes {n} days here to learn which one it is.', 'They used the old name for the back room. Whoever it is has been here {n} days or more.', 'They went to where the spare key used to be. We moved it {n} days ago.'],
    'new' => ['They tried the painted-up door first. Nobody who has been here {n} days does that.', 'They hung their coat on the president\'s hook. That is somebody with fewer than {n} days in the house.', 'They woke the parrot. After {n} days here you learn not to look at it.'],
    'ranked' => ['The inner door was opened with a key, and only people with a rank carry one.', 'They signed for the lamp with an officer\'s number. Somebody with a rank.'],
    'plain' => ['They went round by the yard, as you do if nobody has given you a key. Somebody without a rank.', 'Whoever it was waited for the inner door to be opened for them. Somebody with no rank.'],
    'street' => ['A collector\'s string was left on the table. It belongs to somebody who holds a block.', 'There was a shopkeeper\'s receipt under the chair, made out to one of us. Somebody who holds a block.'],
    'indoor' => ['They had to ask which day the shops pay. That is somebody who holds no block.', 'Their shoes were dry, and it was collection night. Somebody with no block to walk.'],
    'city' => ['The ticket in the wastebasket was for {n}, that same day.', 'The mud was from {n}. You cannot get that colour anywhere else.'],
    'first' => ['The blotter kept half a signature. The name begins with a letter before M.', 'They left an initial in the dust, from the first half of the alphabet: before M.'],
    'last' => ['The blotter kept half a signature. The name begins with M, or a letter after it.', 'There is an initial on the lost glove, from the back half of the alphabet: M or later.'],
    'any' => ['It could have been anybody, which is a poor sort of comfort.', 'It says nothing at all about who, only that there is a who.'],
],
// to whoever sent somebody, when it ends without them
'handler' => [
    'caught' => 'They have found your agent in {gang}, and the whole city will know who the letters were for. What was in the purse has come back to the vault.',
    'off' => 'The matter of {gang} is off, and nobody went. What was in the purse has come back to the vault.',
    'lost' => 'Your agent for {gang} has left the city for good. What was in the purse has come back to the vault.',
    'gone' => 'Your agent has been shown the door at {gang}. Nobody there seems to know why, least of all the person who did it.',
    'ran' => 'Your agent left {gang} by the window, with the chairs already out. They are safe. They will not be asked back.',
    'stayed' => 'No more letters will come from {gang}. Your agent is well, and seems to like it there. What was in the purse has come back to the vault.',
    'refused' => 'About {gang}: the answer is no. No reason was given, and the note was not signed. What was in the purse has come back to the vault.',
    'lapsed' => 'Your agent never got through the door at {gang}, and has given up. What was in the purse has come back to the vault.',
    'void' => 'The people who run the city have put a stop to the matter of {gang}. Nobody was found out. What was in the purse has come back to the vault.',
    'folded' => 'There is no more {gang} to write about. Your agent has been paid.',
],
// what a resident says when they ask to be let in. Honest ones and the other kind say the same
'asks' => ['I saw the card in your window. I can carry, count and keep quiet, and I am best at the last.', 'My last place closed. I bring my own lunch.', 'I hear you are taking people in. I have no bad habits that cost anybody else money.', 'I have a coat, a bicycle and most of my teeth. Try me for a week.',
    'Somebody told me this was a good house. I would like to find out.', 'I am not looking for trouble. I would like to be near it, indoors, with a chair.'],
];
