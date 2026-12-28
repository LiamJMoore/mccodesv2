<?php
declare(strict_types=1);

/**
 * What the city hears when somebody has had enough of Old Man Harrow, and what he hears himself (engine/mods/HarrowPlots.php). harrow_plot_words() picks one and puts the {names} in.
 * 'lines' are for the street: what a street would know, and no more. Who he is nobody knows, and nobody here says they do. 'room' is for his room only. Under 190 letters with the names in, or the Wire cannot print it. Plain ASCII.
 */
return ['lines' => [
    'strike' => ['Half the shutters in the city have the same note on them this morning. It says: not this week, old man.', 'Residents have stopped paying Old Man Harrow, all on the same day. Nobody arranged it, and they are all giving the same reason.',
        'The man who collects for Old Man Harrow went round today and came back with an empty bag and a biscuit. Nobody is paying.'],
    'won' => ['A cellar was found open this morning, with nothing in it but a chair. They say it was Old Man Harrow\'s, and that he now asks for {cap} in the hundred and says please.', 'There are residents buying each other breakfast and not saying why. The word is that Old Man Harrow has lost a good deal of money overnight, and will take {cap} in the hundred from now on.',
        'Somebody has been at Old Man Harrow\'s savings, according to four people who were all at home. He is said to be content with {cap} in the hundred.'],
    'struck' => ['The notes have come down from the shutters. They say Old Man Harrow has settled for {cap} in the hundred, and that he is not a penny the richer for waiting.', 'Residents are paying Old Man Harrow again: {cap} in the hundred, which is what they said in the first place.'],
    'rock' => ['Some people went looking for Old Man Harrow\'s vault last night, in a boat. The boat has come back. Residents are paying as before, and nobody wishes to talk about fins.', 'It is over between the residents and Old Man Harrow, and he has not given a cent. They found out where the money is. Then they found out what swims round it.'],
    'peace' => ['They say Old Man Harrow has thought it over and will take {cap} in the hundred. Nobody knows who told him to, and everybody says it was them.', 'The word on the stairs is {cap} in the hundred for Old Man Harrow, and no hard feelings. The hard feelings have been put somewhere safe.'],
    'held' => ['Two people in grey coats came for {who} in {city}. They were very polite, and wiped their feet.', '{who} was asked to come along in {city} this evening, by somebody who already had their hat. Nobody saw it, and everybody describes the car the same way.'],
    'down' => ['Residents are paying Old Man Harrow again. He came down, they went back to work, and both sides say they never noticed the other.'],
], 'room' => [
    'begins' => ['Somebody is counting heads. There are {n} of them, and they have stopped meeting at the usual place.', 'A back room has been taken by the evening, for {n}, and paid for in advance. They do not play cards.'],
    'strike' => ['They have stopped being afraid. Most will pay nothing until you come down, or until they have had enough.'],
    'out_thought' => ['{who} has thought again, and has a cold.', '{who} has gone home and is not answering the door.'],
    'out_gone' => ['{who} is out of it, for reasons that have nothing to do with you.'],
    'nothing' => ['There are not enough of them left to fill a table. It has come to nothing.', 'They met, and looked at the empty chairs, and went home one at a time.'],
    'calm' => ['It has come to nothing. It is hard to be angry on a full stomach.'],
    'won' => ['They found one of the cellars. {took} is gone, and you have given your word: {cap} percent until {until}.'],
    'struck' => ['They held out longer than you did. {took} is gone, and it is {cap} percent until {until}.'],
    'rock' => ['They came for the vault, and found a mile of water with something in it. It has come to nothing. Not a dollar is gone, and you have promised nobody anything.'],
    'peace' => ['You came down to {cap} percent, and gave your word on it until {until}. They shook hands with whoever you sent.'],
    'down' => ['You came down, and they went home. They took it as a promise: no more than {cap} percent until {until}.'],
    'word_yes' => ['{who} was glad somebody asked. They are out of it.', 'Your man mentioned a sister in the country to {who}. They are going to stay with her for a while.'],
    'word_no' => ['{who} listened politely, and told the others.', '{who} asked your man to say it again, louder, so that the kitchen could hear.'],
    'bought' => ['{who} has remembered who their friends are.', '{who} counted it twice, and then wished everybody else luck.'],
]];
