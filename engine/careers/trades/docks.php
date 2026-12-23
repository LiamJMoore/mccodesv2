<?php
/**
 * LMCodes: dock work, for the Harbour Yard and the shipyard. Every file in this folder has the same parts; docks.php explains them.
 *
 * 'first'    the first thing that ever happens to a new hand here: warm, quick, and it shows what the three ways are for
 * 'happens'  more of what is in ../shifts.php, written the same way
 * 'forks'    the two directions at the middle rung: name, what it is, its perk [kind, size, words] and things that happen only to them
 * 'pieces'   what can be made to show on the day somebody asks to go up
 * 'story'    eight parts, some shifts apart. Each way leans to one of three ends ('@a', '@b', '@c'); the most leaned to is how it ends.
 *            'before' opens the first part for whoever comes after somebody ({who}) who settled it; 'lead' says how it is going, where a part has {lead}.
 *            'ends': who has the keys afterwards ('' is the boss), their temper, the last scene, and the line in the record. The name on the door never changes.
 */
return [
'first' => ["{pal} puts a hook in your hand and a hat on your head, both somebody else's. Something large is coming down on a rope. She says there is a safe way, a proper way and a stupid way, and that all three get paid.", [
    ["The safe way: stand back and point", 'guard', "It lands where you point. You feel like a small king.", "It lands where it likes. She says that it always does that to new people.", 'pal+3'],
    ["The proper way: take the rope", 'labour', "It comes down like a cat off a wall. Your arms will complain tonight. That is them learning, she says.", "You both land. She helps up the crate first, and then you.", 'pal+5'],
    ["The stupid way: catch it", 'strength', "You catch it. The whole quay goes quiet. {rival} puts down his sandwich.", "You catch some of it. She has bandages in her hat, for this.", 'pal+4 rival-1']], 'pal'],
'happens' => [
    ["The tide is an hour early. Nobody told the ship, which is tied up short, and is starting to climb the wall.", [
        ["Let the ropes out by hand", 'labour', "Foot by foot, for an hour. The ship sits down again as if nothing had been said.", "One goes out by itself, with your cap."],
        ["Do the sum and tell the captain", 'IQ', "Eleven inches to spare. The captain asks to see the working, and frames it.", "You forgot the moon."],
        ["Cut one", 'strength', "One stroke. It sings over your head, and the ship drops a foot and thanks you.", "It was the one with the lamp on it."]]],
    ["A horse has walked on to the wrong ship and likes it there. They sail in ten minutes.", [
        ["Offer it an apple", 'guard', "It considers you, and the apple, and the sea. It comes.", "It eats the apple, on the ship."],
        ["Push", 'strength', "You and the horse have a long conversation, shoulder to shoulder, and you win it.", "You are now also on the wrong ship."],
        ["Ride it off", 'agility', "Down the plank at a trot. You had only meant to hold on.", "It goes down the plank. You go down beside it."]]],
    ["Two hundred barrels, and one of them is leaking something that has eaten through a boot.", [
        ["Follow the smoke", 'IQ', "Row nine, third from the end. It goes over the side and the harbour clears its throat.", "It is your boot."],
        ["Roll out the whole row", 'strength', "Nineteen good ones, one bad one, and nobody has to buy new feet.", "You roll it out over the good ones."],
        ["Plug it", 'labour', "A cork, some tar and a prayer to nobody. It holds until it is somebody else's harbour.", "The cork goes. So does the hammer."]]],
    ["The fog is so thick that a ship is asking where the land is. It is asking quite close by.", [
        ["Ring the bell and do not stop", 'labour', "Forty minutes. It comes in along the sound like somebody feeling along a wall.", "It comes to the bell. That is, to you."],
        ["Shout directions", 'guard', "Left. Left. Your other left. A bow comes out of the white and stops at arm's length.", "Somebody is shouting back. It is a second ship."],
        ["Light the tar barrel", 'agility', "It goes up orange. The captain says afterwards that it was like seeing the sun apologise.", "Now they have to put you out first."]]],
    ["The new crane has a book of instructions. It is in Danish, and so is the crane.", [
        ["Look at the pictures", 'IQ', "The man in the pictures is happy at the end, and so are you.", "In the last picture the man is lying down."],
        ["Find a Dane", 'agility', "There is one asleep in a lifeboat. She mends it with her shoe.", "You find a Swede. There is an argument, and still no crane."],
        ["Pull each lever and see", 'guard', "The fourth is up. You mark it with chalk, and you are now the expert.", "The fourth is let go."]]],
    ["A diver is down there, and has pulled the line three times. Nobody can remember what three is.", [
        ["Pull him up", 'strength', "Three was up. He comes out blue and shakes everybody's hand twice.", "Three was more line. He is very cross, and has lost his spanner."],
        ["Pull back three times", 'IQ', "He answers with one. One is yes. You go on like this until he is out.", "He pulls four. Nobody knows what four is, either."],
        ["Go down and ask", 'agility', "He was only waving. He has found a bicycle.", "You are now both down there, asking."]]],
    ["A crate of oranges has burst and every child in the harbour has heard it.", [
        ["Count them as damaged", 'IQ', "It is on the form: one crate, bruised. The children are very thorough.", "Somebody asks to see the bruises."],
        ["Catch what you can", 'agility', "You save half. The other half you were not looking at.", "You are standing on one. Then you are not standing."],
        ["Glare", 'guard', "Eleven children put back eleven oranges. One gives you a marble, to say sorry.", "They glare back. There are more of them."]]],
    ["The night's cargo is a piano, and it is going up three floors to a harbour master who cannot play.", [
        ["Take the legs off it first", 'labour', "It goes up like a coffin and comes back to life on the landing.", "You put them back in the wrong order. It leans, as if listening."],
        ["Carry it on your back", 'strength', "Every stair plays a note. At the top somebody claps.", "On the second floor it plays the whole tune, going down."],
        ["Winch it in by the window", 'IQ', "It hangs over the street in the lamplight for a minute. People take their hats off.", "It goes in by the window. It was shut."]]],
    ["There is a man in the hold who paid for a cabin. He has a receipt and a very small moustache.", [
        ["Find him a cabin", 'IQ', "The mate's. The mate is on shore, and does not find out until Lisbon.", "It is the captain's. The captain finds out at once."],
        ["Tell him that this is one", 'guard', "He looks round. He asks what time dinner is.", "He asks for the manager, and there is something about how he asks."],
        ["Carry his trunk up", 'strength', "He tips you a coin from a country that has gone. It is worth more than he is.", "He is not in the trunk, but somebody else is."]]],
    ["The scales say that the ship weighs less full than it did empty.", [
        ["Weigh yourself on them", 'IQ', "You weigh nothing at all. There is a rat in the works, eating the numbers.", "You weigh the same as the ship. It ruins your week."],
        ["Take them apart", 'labour', "One spring, one mouse nest, one coin from the last king. It tells the truth again.", "You have a spring left over."],
        ["Load it again, and count", 'strength', "Two hundred and six. The paper said two hundred and ten. Four of them are still in the shed.", "You lose count at a hundred and ninety, when somebody says hello."]]],
    ["The union has called everybody out for an hour over the soup. {boss} wants the ship turned round all the same.", [
        ["Taste the soup", 'guard', "You put down the spoon. You go out too. The soup is changed by three.", "It is the best soup you have ever had. You are in a difficult position.", 'pal+3'],
        ["Do the paperwork that hour", 'IQ', "Nobody has crossed anything, and the ship leaves on time. Both sides think that you are theirs.", "Both sides think that you are the other's."],
        ["Move it by yourself, very slowly", 'labour', "One man can turn a ship, if he leans and waits. They come back to find it done, and laugh.", "One man can also turn it too far.", 'pal-3']]],
    ["A rope as thick as your leg has come up with something on the end that has been down there since the last war.", [
        ["Put it back", 'guard', "Slowly. Nobody breathes. It goes to sleep again.", "Slowly. The rope is not in on it."],
        ["Send for the army and clear the quay", 'agility', "You have four hundred people behind a wall in five minutes. It is an anchor. It was good practice.", "You have them all behind the wrong wall."],
        ["Look closer", 'IQ', "It is a stove. Somebody has scratched a heart on it. You leave it by the gate, for whoever it was.", "It ticks."]]],
    ["Every hook in the shed is being used to dry fish.", [
        ["Ask whose fish", 'guard', "It is everybody's. By noon you own three.", "It is {boss}'s."],
        ["Take them down, neatly, in order", 'labour', "Two hundred fish on a wall like a library. Their owner weeps.", "Halfway along you are joined by the cats."],
        ["Work round them", 'agility', "In and out like a dancer. You smell of it until Easter.", "You go in, and you come out with one down your neck."]]],
    ["The harbour ice has caught a rowing boat with two people in it, who are pretending to be fine.", [
        ["Throw a line", 'agility', "First throw, across her knees. They are still pretending when you pull them in.", "You hit him with it. They stop pretending."],
        ["Walk out to them on planks", 'guard', "One plank, then the other. It groans, and you talk to it.", "It listens to you for as long as it can."],
        ["Break a way with the bar", 'strength', "Sixty yards of it. Your arms hang down to your knees, and they ask you to the wedding.", "You break a way. It goes the other way."]]],
    ["A chain has parted and gone past your ear with a noise like a bee. Everybody is looking to see if you still have it.", [
        ["Check all the other chains", 'labour', "Two more were thinking of it. You hang the links on {boss}'s door.", "They are all fine now that you have pulled on them. Were."],
        ["Work out why", 'IQ', "Somebody has been buying the cheap ones and charging for the dear ones. You write it down.", "It is because you were under it."],
        ["Go on as if nothing had happened", 'guard', "You finish the lift. Then you go behind the shed and sit down for a bit.", "You go on. You cannot hear {boss} telling you to stop."]]],
    ["A small dog has claimed the end of the quay and will not let the mail boat in.", [
        ["Bark", 'guard', "There is a pause. Then it shows you its belly, and the city has its letters.", "It is a very good bark. It brings the rest of them."],
        ["Bribe it", 'IQ', "Your lunch, for the whole quay. It is a fair price, and the dog knows it.", "It takes the lunch, and the quay."],
        ["Pick it up and hold on", 'agility', "It works under your arm for the rest of the day, giving orders.", "You find out which end does what."]]],
],
'forks' => [
    'a' => ['name' => 'Crane driver', 'line' => 'Ninety feet up, alone, with a lever in each hand and the whole yard the size of a tray.', 'perk' => ['job_pay', 2, 'on your wages'], 'happens' => [
        ["You are ninety feet up and the wind has begun to play the crane like a flute. There are two tons on the hook.", [
            ["Bring it in low and slow", 'labour', "It touches down without a sound. You find that you have bitten through your pipe.", "It touches down. Then it touches down further along."],
            ["Wait between gusts", 'IQ', "You count eleven seconds, every time. On the fourth you go, and it is there.", "On the fourth it counts to nine."],
            ["Swing with it", 'agility', "You let the wind do half. From below it looks like dancing.", "From below it looks like running, and it is."]]],
        ["From up here you can see something that nobody on the ground can: two men behind shed four, and a rowing boat.", [
            ["Lower the hook between them", 'guard', "Very slowly. They look at it. They look up. They go home.", "They tie the boat to it."],
            ["Write down the time and the boat", 'IQ', "You have the number and the oars. It is worth something to somebody, next week.", "You drop the pencil. It is a long way, and they look up."],
            ["Pick up the boat", 'strength', "It rises out of the water with everything in it, dripping, and they stand there with the oars.", "You pick up the shed."]]],
        ["The ladder has iced over. You are at the top of it, the shift is done, and your dinner is at the bottom.", [
            ["Chip your way down", 'labour', "One rung at a time, two hours. The soup has been kept.", "You chip off the rung."],
            ["Ride the hook", 'agility', "There is nobody on the levers. You had tied them with your scarf, and it held.", "Your scarf was not made for this."],
            ["Stay up", 'guard', "You see the sun come up out of the sea with nobody else in the world. You would not have missed it.", "It is a very long night, and you have finished your sandwich."]]],
        ["Somebody has left a lunch tin on the load, and it is over the water, and it is ticking.", [
            ["Set it down on the empty barge", 'agility', "As soft as an egg. It is an alarm clock, for a man who sleeps at lunch.", "As soft as an egg. It is an egg. It was."],
            ["Hold it out there and send for somebody", 'guard', "Twenty minutes, not a tremble. They tell you about it in the canteen, holding out their hands to show how.", "Twenty minutes. Then you sneeze."],
            ["Drop it", 'strength', "There is a tall white splash and a great silence, and then a man asks about his clock.", "It lands on the barge after all."]]],
    ]],
    'b' => ['name' => 'Union hand', 'line' => 'You speak for people who would sooner not. There is a badge, and it is mostly a target.', 'perk' => ['jail_time', 3, 'less time in jail'], 'happens' => [
        ["Eleven people want eleven different things, and you have one chair, one table and one hour with {boss}.", [
            ["Ask for the thing all of them need", 'IQ', "Boots. Nobody had asked for boots. You have boots for eleven by Friday.", "You ask for boots. You get one pair.", 'pal+4'],
            ["Ask for all eleven", 'guard', "You read them out like a sentence. You are given seven, to stop you reading.", "You are given a pamphlet.", 'pal+3'],
            ["Bring all eleven people", 'strength', "It is a small office. By the time the door will shut again it has all been signed.", "It is a small office, and the floor goes.", 'pal+5']]],
        ["Somebody has crossed the line. He is nineteen, he has a baby, and forty people are waiting for him at the gate.", [
            ["Walk out beside him", 'guard', "Nobody touches you, so nobody touches him. He joins on Monday.", "Nobody touches you. They throw things.", 'pal+3'],
            ["Start a collection", 'IQ', "It comes to three weeks' wages. He was not expecting that, and nor were the forty.", "It comes to a button and a rude note."],
            ["Take him over the wall", 'agility', "Over the wall, the shed and a cow. He is home for supper, and you have a hoof mark.", "Over the wall there are ten more."]]],
        ["The company has sent a man with a nice voice, who would like to be your friend. He has ordered the good wine.", [
            ["Drink it, and tell him nothing", 'guard', "He tells you a great deal instead. It is on the notice board by eight.", "It is very good wine. It is on their notice board by eight."],
            ["Ask what the other side is offering", 'IQ', "There is another side? He goes quite white. By night you have a better paper than you asked for.", "He tells you. You had better not have known."],
            ["Carry him home", 'strength', "He sings all the way. His wife turns out to be in the union.", "He sings all the way, in the company's favour."]]],
        ["Two men both say that the other one is an informer. One of them is right.", [
            ["Tell each of them a different date", 'IQ', "The police come on the ninth. The ninth was his.", "The police come on both."],
            ["Lock them in the net loft till morning", 'strength', "In the morning one of them has told the other everything, and they have both been sick.", "In the morning they are friends, and there is no net."],
            ["Say it to the whole hall", 'guard', "You say it, and wait. Somebody stands up at the back, and it is neither of them.", "Everybody stands up."]]],
    ]],
],
'pieces' => [
    ['A loading plan', "Every crate, its place and its reason, on one sheet of brown paper."],
    ['A splice', "Forty strands into one. It has taken your evenings and most of your fingernails."],
    ['A berth cleared', "The one behind shed six, that has been full of something since before anybody can say."],
],
'story' => ['name' => 'The boat with no name',
    'before' => ['a' => "They say that {who} went through the old book here with a lamp, and that {boss} came out of it clean, and has counted everything since.", 'b' => "{pal} has had the keys since {who}'s time, and the kettle is always on. It has not stopped the night boat.", 'c' => "Since {who}'s time {rival} has had the keys. He counts everything. He would have to, to be this careful about what he leaves out."],
    'lead' => ['a' => "People have started to say that {boss} would put a stop to it, if anybody dared to go up and say it out loud.", 'b' => "People have started to bring things to {pal}, as if she were already somebody.", 'c' => "{rival} has begun to walk about with his hands behind his back."],
    'parts' => [
        ["There is a boat that comes at three in the morning. It is on no list and it has no name, only a clean patch where a name was. You have stayed late, and here it is.", [
            ["Go home, and remember the time", 'IQ', "Three o'clock and the second of the month. You write it on your cuff.", "You remember the time. {thief} has seen you remembering it.", '@b'],
            ["Tell {boss} in the morning", 'guard', "{boss} says nothing for so long that you hear the clock. Then: was it low in the water?", "{boss} says that there is no boat, and asks who you were with.", '@a'],
            ["Give them a hand with the ropes", 'strength', "They take you for one of theirs. There is a note in your palm afterwards, and {rival}'s voice in the dark, counting.", "They ask who you are. You say nobody. They say that is what the last one said.", '@c thief+4']], 'thief'],
        ["Six crates went off that boat and five of them are in the book, under a name that you know. It is {old}'s. He cannot write.", [
            ["Show him", 'guard', "He looks at it for a long time. He says that it is a better hand than he would have had.", "He cannot read, either. You have to say it out loud, and he sits down on a bollard.", '@b old+5'],
            ["Show {boss}", 'guard', "The book is shut, locked and put under an arm. It does not go back on the hook.", "{boss} knew. It was thought that nobody would mind, as he would never see it.", '@a'],
            ["Show nobody, and see who comes to write in it next", 'IQ', "{rival}. He licks the pencil first. You are quite close enough to hear it.", "Nobody comes. They have a second book.", '@c']], 'old'],
        ["{thief} walks beside you to the tram, which she has never done. She says that the crates are only sugar. She says that people have been paid extra not to ask, and that nobody has paid you.", [
            ["Say that you were not going to ask", 'guard', "She lets out a breath. Then she tells you the lot, because it has been so heavy.", "She says good, in a voice that somebody has lent her.", '@c thief+6'],
            ["Ask who pays her", 'IQ', "She looks behind her first. She says that she has only ever seen a glove.", "She jumps on the tram. You are left with the question, and it is raining.", '@a'],
            ["Ask what she would sooner be doing", 'guard', "She has to think. Lemons, she says. She would like to grow lemons. She has stopped lying by the next stop.", "She laughs until the tram comes, and it is not a nice sound.", '@b thief+4']], 'thief'],
        ["A crate has come open. It was not sugar. It is rifles, wrapped in shirts, and one of the shirts is a child's.", [
            ["Nail it shut and mark it", 'labour', "A cross in chalk, on the underside. Now you will know it wherever it turns up.", "You nail it shut. You have nailed your sleeve in with it.", '@a'],
            ["Fetch {pal}", 'agility', "She looks for one second. She says: right. You have never heard a word do so much.", "You fetch {pal}. When you get back there is only a dry place on the floor.", '@b pal+5'],
            ["Close the lid and forget it", 'guard', "You are good at it. By the evening there is an envelope in your boot, and it is thicker than your boot.", "You close the lid. You do not sleep, and {rival} asks you why.", '@c rival+5']], 'pal'],
        ["Everybody knows now, in the way that everybody knows things here: nobody says it. {lead} There is to be a meeting, in the net loft, with the lamp out.", [
            ["Speak", 'guard', "You say what was in the crate. You say about the shirt. Somebody lights the lamp again.", "You say it badly. In the dark somebody laughs, and somebody else tells them not to.", '@b pal+3'],
            ["Say that {boss} should hear it first", 'IQ', "There is muttering. Then {old} says that it is fair, and that is that.", "There is muttering. You are asked to wait outside while they talk about you.", '@a old+3'],
            ["Count who came, and tell {rival}", 'agility', "Nineteen. He writes them down, and gives you his good gloves.", "Nineteen. He knew already. He wanted to see whether you would.", '@c rival+6 pal-6']], 'rival'],
        ["{old} has been hurt. A hook came down that should have been up. He says that it was his own fault. He is looking at the wall as he says it.", [
            ["Sit with him", 'guard', "At four in the morning he tells you the name. You had thought it would be another one.", "He holds your hand and calls you by the name of somebody who has been dead for thirty years.", '@b old+9'],
            ["Look at the rope", 'labour', "It has been cut two thirds through. It is clean work, and there is a kind of knife that does it.", "You look at the rope. Somebody has taken it away and coiled up a new one.", '@a old+4'],
            ["Take the job that he has left", 'strength', "Somebody has to. It comes with a key, and with a nod from {rival} that you do not enjoy.", "Somebody has to, says {rival}, and it is him.", '@c old-5']], 'old'],
        ["The man with the glove has come in daylight. He would like to know who here speaks for the yard. He has asked it twice, and he is not looking at {boss}.", [
            ["Look at {pal}", 'guard', "Then {kid} does. Then all of them do. She puts down her hook and wipes her hands and says: well, I suppose that I do.", "She shakes her head at you. Not yet. The man has seen it.", '@b pal+5'],
            ["Look at {rival}", 'IQ', "He has his hat on straight already. They go into the shed together, and only one of them has his hand out.", "{rival} drops his hat.", '@c rival+5'],
            ["Say that {boss} does", 'guard', "{boss} stands up a little straighter than anybody has seen, and asks the gentleman to take off his glove.", "You say it. {boss} is looking at the sea.", '@a']], 'rival'],
        ["The second of the month, three in the morning. The boat is coming in, low in the water. {lead} Everybody has found a reason to be here, and there is one lamp, and you are holding it.", [
            ["Put it out, and let the police launch in", 'IQ', "It is very dark, and then it is very bright. {boss} is standing on the end of the quay with the real book.", "It is very dark. By the time it is bright there are only four crates and somebody's glove.", '@a@a'],
            ["Hold it up so that everybody can see everybody", 'strength', "Forty people stand on the edge of the quay and say nothing. The boat looks at them. It goes away. It does not come back.", "They stand there, and some of them have come for the other side. It is settled with hooks and boots, and it is settled.", '@b@b'],
            ["Swing it twice, for yes", 'agility', "She comes in like a lamb. {rival} counts the crates in out loud, and nobody writes them down.", "You swing it twice. Twice was no. It takes an hour to call her back.", '@c@c']], 'pal'],
    ],
    'ends' => [
        'a' => ['', 'strict', "{boss} reads the real book out loud, from the first line to the last, with the door open and the police writing it down. It takes until noon. At the end of it the book is given to you to hang up, on the hook, where anybody can see it. {rival} is moved to days. {thief} is sent a lemon tree, and nobody ever finds out by whom. {boss} still has the keys, and now counts the crates in person.", 'Put the real book back on its hook.'],
        'b' => ['pal', 'dry', "Nobody votes. It is only that on Monday they all stand and wait, and it is {pal} they are waiting for. {boss} keeps the office, the chair and the name on the gate, and seems ten years younger. {pal} has the keys on a bit of tarred string. The first thing she does is to paint a name on the clean patch of a small old boat, and give it to {old} to sit in.", 'Held up the lamp on the night of the boat.'],
        'c' => ['rival', 'greedy', "The boat has a name now. It is on the list, in ink, with the right number of crates, and the number is a lie. {rival} has the keys, a coat with a collar, and a way of saying your name. {boss} signs what is put on the desk. It all runs very well. Nobody asks what is in the shirts. {pal} still says good morning to you, and you notice it each time.", 'Swung the lamp twice.'],
    ]],
];
