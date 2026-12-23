<?php
/**
 * LMCodes: the first time (engine/mods/Arrest.php). Seen once by each player, with whoever has the other bunk.
 *
 *   mags    what the note says that comes in under the door
 *   who     the eight, by their names in folk.php: 'say' is the scene; 'ways' the two ways to spend the wait:
 *           [button, what comes of it, what they remember: "you ...", what is kept: [name, words], or how many smokes]
 *   door    how it opens
 */
return [
'mags' => [
    'They tell me it was your first. Everybody\'s first is a stupid one. The desk sergeant owes me for a ham, so you will be out before the tea goes cold. Be civil to whoever has the other bunk. Sign nothing.',
    'I hear you are at Blackmoor. I have had worse news before breakfast. I have spoken to a man about the door. Talk to somebody while you wait, they know more than they look. Your room is as you left it, and so is the rent.',
    'So now you know what the inside smells of. It is cabbage, and it does not wash out the first day. A man is on his way with a key, because I asked him nicely and I know about his brother. Listen to whoever is in there with you. They have had time to think.',
    'No shouting, no crying, no confessing. You were never going to be lucky every time. The door is seen to. Have a word with your neighbour while you wait. It is rude not to.',
],
'who' => [
'halfpenny' => [
    'say' => 'The old man on the other bunk does not look up from his newspaper. There is a hole in it, and he is watching the landing through the hole. "First time," he says. It is not a question. "You folded the blanket. Nobody folds it the second time."',
    'ways' => [
        ['Ask him what gave you away', '"You looked at the policeman," says Halfpenny. "Everybody looks at the policeman. Look at his boots. You will see where he is going, and he will think that you are shy." He licks something very small, and sticks it to your cuff.', 'asked what had given you away, and listened',
            ['A twopenny stamp', 'Drawn by hand. The king has a slightly better nose than he has on the real one.']],
        ['Hold the newspaper for him', 'You hold it up. He writes for a minute behind it, in letters the size of ants. When he takes it back there are three smokes in the fold, and he is already looking through the hole.', 'held the newspaper and did not look behind it', 3]]],
'vetch' => [
    'say' => 'A round old lady with a locket is sewing by the light from the door. She looks you over, and holds out a hand for your coat. "They had you by the collar," says Mrs Vetch. "They always do. It wants a stitch."',
    'ways' => [
        ['Let her mend it', 'Small stitches, in green, very even. She bites the thread. "Next time wear something that tears," she says. "You leave them the collar, dear, and you keep the rest."', 'gave her your coat to mend',
            ['A green stitch', 'In the collar of your coat, by somebody who has sewn up worse.']],
        ['Thread the needle for her', 'It takes you four goes. She watches all four with great kindness. "Steady enough, when nobody is shouting," she says, and puts three smokes in your pocket, and pats it shut.', 'threaded her needle at the fourth go', 3]]],
'marlow' => [
    'say' => 'The man on the other bunk has flour to the elbows, and his boots on. He is due out with the bread van. "I saw them bring you in," says Marlow. "You ran left. That street goes right."',
    'ways' => [
        ['Ask which way he would have run', 'He draws it on the wall with a wet finger: two alleys, and a yard with a gate that looks locked. By the time that you have it, the wall has dried. He does it again, in pencil, on a bit of flour bag.', 'asked which way to run',
            ['A corner of a flour bag', 'Two alleys, and a gate that only looks locked, in pencil.']],
        ['Carry his trays to the van', 'Two trays, as far as the gate, which is as far as you were going anyway. It is the best smell in the building. He breaks a loaf to see if it is done, and there are three smokes in it.', 'carried the trays out to the van', 3]]],
'gussie' => [
    'say' => 'There is a heap of wet sheets on your bunk, and behind it a woman with her sleeves rolled. "You\'re not stopping," says Gussie Hale. She can tell by the shoes. "So make yourself useful."',
    'ways' => [
        ['Take the other end of a sheet', 'You fold eleven. On the twelfth the corners meet, and she stops, and looks at them. "Do the one in front of you, and then look up," she says. "You looked up first tonight, didn\'t you?" You did.', 'folded the twelfth sheet square',
            ['A laundry tag, number 12', 'Brass, with a hole for the pin. It was a very good corner.']],
        ['Ask what she finds in the pockets', '"Nothing, by the time I have done with them." She turns out the last one, and it has three smokes in it, a little damp. She looks at you. Then she laughs, and it goes all the way down the landing.', 'asked what was in the pockets', 3]]],
'tick' => [
    'say' => 'The other bunk is ticking. Then it sits up. "What did you do?" says Tick, who is young enough to be pleased to see you. "I did forty watches. It was the noise."',
    'ways' => [
        ['Tell them all of it', 'You tell it badly, and Tick enjoys it very much. "So you thought about it," they say, "and then you went anyway. I\'d have done it the other way round." There is something up their sleeve that the police did not count.', 'told the whole of it, badly',
            ['A watch that has stopped', 'Ten past four. It is right twice a day, and Tick says that is all anybody can ask.']],
        ['Ask them to do the noise', 'They do it with their tongue and two spoons. All forty. Somebody on the landing below begins to clap. What is thrown in at the door is divided up, and your half of it is three smokes.', 'stayed for all forty watches', 3]]],
'deacon' => [
    'say' => '"Do not despair," says a beautiful voice from the other bunk. "They have spelt you wrong in the book. I have been looking into it on your behalf." The Deacon closes a hymn book on his thumb.',
    'ways' => [
        ['Ask him for a blessing', 'He gives it, and it is a very good one. It has your name in it, and the name of a horse. Then he writes out the short form for you on a card, for use at the moment of arrest.', 'asked for a blessing, and kept a straight face',
            ['A blessing, short form', '"I was in chapel." On a card, signed by a bishop.']],
        ['Ask what it will cost', '"Cost?" says the Deacon, and looks at you with real pleasure. "Nobody asks. They generally find out." And he pays you, for once in his life: three smokes, out of the middle of the hymn book.', 'asked the price first', 3]]],
'fisk' => [
    'say' => 'There is nobody on the other bunk. There is somebody on the window ledge, eight feet up, eating an apple. "You went in at the front," says Nan Fisk, looking down at you. "Nobody to speak of goes in at the front."',
    'ways' => [
        ['Ask how she got up there', 'She shows you: the pipe, the hinge, the top of the door, in the time that it takes to say so. You get as far as the hinge. "That is further than most," she says, and takes something out of her heel for you.', 'got as far as the hinge',
            ['A bent nail', 'Out of Nan Fisk\'s heel. It has opened nineteen skylights and a tin of peaches.']],
        ['Catch the apple core', 'She drops it without looking, and you have it before it lands. "Hands," says Nan Fisk. "Well. That is half of it." The next thing that comes down is three smokes, tied up with thread.', 'caught the apple core', 3]]],
'pellet' => [
    'say' => '"Seven to two that you are out before the tea comes," says the man on the other bunk. He has it written down already. "And even money you tell me that you didn\'t do it. They all tell me that they didn\'t do it."',
    'ways' => [
        ['Say that you did it', 'Lou Pellet crosses something out. "That has cost me money," he says, "and I respect it." He tears off the slip for you. "Now. What were the odds, before you went in? You never looked. It is written on the thing, and you never looked."', 'said that you did it',
            ['A losing slip', '"Did it. Said so." L. Pellet would like it known that he paid.']],
        ['Take the seven to two', 'You shake on it. Somewhere below, a trolley squeaks. Then a key turns, and it is your door and not the trolley. He counts three smokes into your hand as if each of them were a tooth.', 'beat the tea trolley at seven to two', 3]]],
],
'door' => [
    'The door opens. "Friend of Dunmore\'s," says the guard, to nobody, and finds something to look at in the other direction.',
    'A key goes round. "You are not here," says the guard. "You have not been here. Mind the step."',
    'The guard has a ham under his arm. He holds the door for you with his foot.',
],
];
