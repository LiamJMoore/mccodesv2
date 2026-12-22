<?php
// The longer hunts. How these are written is explained at the top of engine/mods/SecretsBook.php; an owner can add more on staff_secrets.php.
return <<<'TXT'
@ lamp | The Lamp Nobody Lit | lv=1
var where: district
var when: hours 20-0,21-1,22-2,19-23
var code: digits 3
* A light in an empty house | at=map by=dusk,night sign=window pic=window
~ [A lit window] in an empty house
The house has been shut for years: boards, chain, a notice from the council. On the top floor somebody has a lamp in the window. It goes off while you look, and on, and off. Then a paper dart comes down, and lands in the gutter, and it is not addressed to anyone else.
On it: NOT HERE. {where|caps}. I AM THERE {when|caps}, AND I DO NOT WAIT.
* The caretaker | at=streets:{where} by={when} pic=lamp
~ A figure with a lamp is [waiting, and pretending not to].
The caretaker is eighty and very annoyed. "Every night for thirty years I put that light on so she would think somebody was home. Now my knees are gone. You do it." He gives you a key that fits nothing and tells you the number of the box where the right one is, twice, because of the trams: "{code|words}. It is on the agent's wall, behind the board. Do not sign for it."
? He said where he would be, and when. The Streets are how you get to a part of town.
? The paper dart says {where}, {when}.
* Behind the agent's board | at=page:estate.php wait=12 ask=code:{code} pic=tin
~ Behind the key board is [a small steel box].
It opens. A key with a scrap of green ribbon on it, and a card: TOP FLOOR. BRING OIL.
? The box is at the Estate Agent, and the caretaker told you the number.
? The number is {code}.
* The top floor | at=map by=dusk,night wait=20 sign=window pic=door
~ [The window], dark tonight
You climb with the oil. The room is swept. There is a chair by the window, a lamp, and a bed that has never been slept in, turned down for somebody.
? Look at the map, after dark, for a window that ought to be lit.
> a | Light it, and say nothing to anyone
> b | Light it, and find out who it is for
= The lamp is lit | way=a gives=room:fourteen,keep:ribbonkey,map
You fill it, trim it, strike a match. Across the roofs, a long way off, a curtain moves, and another lamp comes on, and goes off, and on. You sit there longer than you meant to. The room is yours now, he says. Somebody has to have it. She is a hundred and one, and she knows perfectly well.
= Who it is for | way=b gives=room:fourteen,keep:ribbonkey,map
You light it, and follow the answering light across the roofs to a bedsit with a very old woman in it. "I know it is not him," she says. "He could never trim a wick. I put mine on so that whoever it is will not think he is alone." You decide not to tell the caretaker. You decide it on the stairs, in both directions.
& 72 | A letter, unstamped: "The light is better since you took over. I thought you should know that somebody notices. I was a telephonist, dear. One learns to tell who is there."

@ song | The End of a Slow Song | lv=1
var tune: tune 5
var where: district
var who: person
* Half a song | at=line by=dusk,night pic=radio
~ A barrel organ plays [five notes], and stops.
The organ grinder looks at the organ. "Been doing that a week," he says. "I never put that on the drum. It wants something." He turns the handle again, slowly, so that you can write it down:
{tune|stave}
* Wanted, an ending | at=paper wait=10 pic=letter
~ WANTED, the end of a song. I have the first five notes and [no more]. O.R.
The box is rented to a Miss O. Reeve, pianist, who has not been seen since the spring. The clerk is not supposed to tell you anything, and tells you that somebody comes to clear the box out all the same, wearing gloves, in the evening, and walks off toward {where}.
? She put it in the paper. Somebody would have to read all the way down to the small ads.
* A piano with the lid down | at=streets:{where} by=dusk,night wait=4 ask=tune:{tune} pic=disc
~ In a yard, under a sheet, there is [an upright piano].
You play the five notes. Upstairs, a window goes up so hard that it breaks. "The next one is an E," says a woman's voice. "It has been an E for seven months. I could not, I could NOT think of it."
? You were told which part of town. The lid is unlocked, and you wrote the notes down.
? The notes are {tune}.
* What she asks you | at=streets:{where} wait=20 pic=photo
~ Miss Reeve is [on the step, with two cups].
She is not lost. She walked out of a concert in the middle of a bar, and kept walking, and it was the best night of her life. But there is a sister, {who}, who has been putting flowers on the river.
? She only wants a day to finish the song. Go back to {where}.
> a | Tell the sister
> b | Keep it to yourself
= You told her | way=a gives=keep:sheetmusic,wear:whitegloves,exp:3
{who} did not cry. {who} asked for the address, and a coat, and which bar it was. You could hear them shouting from the end of the street, and then you could hear a piano, four hands, very badly.
& 72 | Two tickets, front row, and a note: "She has written the ending. It is all E's. Come and be sorry with the rest of us. {who}."
= You kept it | way=b gives=keep:sheetmusic,power:hush,exp:3
"Thank you," says Ottoline Reeve. "I shall tell her when it is finished. It will be finished on Thursday." It is what she has said every week. But she plays you what there is, and by the end of it the whole yard has its windows open.
& 96 | A postcard of the river, no signature: "It is Thursday. I told her. She threw a cup. You were quite right, and you were quite wrong, and there is an E in it for you."

@ admiral | What the Admiral Points At | lv=1
var where: district
var code: digits 3
var pages: pick museum.php,bank.php,monorail.php,gym.php
* The Admiral's hand | at=map by=day sign=statue pic=statue
~ [A statue], pointing
He stands on the avenue in the middle of the map: Admiral Quist, who never lost a ship, having never been given one. He was put up pointing out to sea. He is not pointing out to sea. Somebody has unscrewed him at the wrist and turned the hand, and the bolts are bright. You stand under it with the map open. He is pointing {where|way}.
* Where he points | at=streets:{where} by=dawn,day,dusk wait=2 pic=stone
~ One paving stone here is [set the wrong way up].
You get your fingers under it. On the side that has been face down there are strokes, cut with a chisel and patience:
{code|tally}
And under those, a drawing: {pages|door}.
? He stands in the middle of the map. Six districts lie around him. Which one is that?
? He is pointing at {where}.
* The Admiral's box | at=page:{pages} wait=12 ask=code:{code} pic=tin
~ There is a small iron door here, [low down], painted the same as the wall.
Three rings, three numbers, and a click like a tongue. Inside are his real orders, still sealed. You open them. PROCEED TO SEA AND STAY THERE UNTIL FORGOTTEN. On the back he has written: No.
? The drawing under the stone was a building you know. The strokes are its number.
? Count the strokes in each group. {code}.
= Orders refused | gives=keep:admiralhand,power:walkout,map
There is a note with it from whoever turned the hand. "He was a coward and he saved six hundred men by it, and they gave him a statue so that nobody would ask. I thought he should be allowed to point at the truth." With it is the bolt, and a key to somewhere he was once locked up. It still works. It will work once.

@ wrong | Wrong Number | lv=2
var who: person
var word: word
* It rings, and it is for you | at=line pic=radio
~ A telephone in a doorway [will not stop ringing].
"{who}?" says the voice. You say no. "Good," it says. "Don't be. If anybody asks you tonight, you are not {who}, you have never been {who}, and you did not get this from me. Read tomorrow's paper. Read it from the top. Not what it says. How it starts."
* How it starts | at=paper wait=14 pic=letter
~ [SITUATIONS], set by an apprentice and not corrected.
{word|acrostic}
You read it down, and not across.
? It is in the classifieds. The voice told you to look at how it starts.
* The number that answers | at=page:phone.php wait=6 ask=word:{word} pic=card
~ There is [a dead line] on your telephone, and somebody is breathing on it.
You say the word. A long pause, and then a laugh, a real one, the first that person has had for a year. "Then you can read. There were nine of us called {who}, you know. Not one of us was."
? The first letter of every line in that notice, read downward. Then pick up your telephone.
? The word is {word}.
* The ninth of them | at=streets wait=24 by=dusk,night pic=coat
~ Someone in a red scarf is [walking exactly beside you].
"It was a good name," they say, not turning their head. "We passed it round. Whoever had it that week got the blame, and the other eight had an alibi. We're all retired. Nobody else wants it. It's a shame to let a good name go." They take the scarf off without breaking step.
? They know you now. Take a walk after dark, any part of town.
= A name with some wear in it | gives=wear:redscarf,keep:phonetoken,heat:-30
You are not {who}. But if anybody is ever looking for you, it is a comfort to know that they might be looking for {who}. You notice, later, that a file at the precinct has gone thin.

@ cat | A Cat Called Monday | lv=1
var where: district
* Monday | at=map by=dusk,night sign=cat pic=cat
~ [A cat], on a wall, looking at you
Black, one white foot, no collar. It gets up when you get near, walks ten yards, and sits down again. You follow it for an hour before it occurs to you that you are being shown the way round a place, by somebody who has the time.
* Tuesday | at=page:shops.php wait=18 pic=cat
~ The shopkeeper's cat is [the same cat].
"That's Duchess," says the shopkeeper. "Had her nine years. Sleeps here every night." The cat looks at you, and does not deny it, and then looks at the door.
? It keeps regular hours, and it likes to be fed. Where would you go?
* Wednesday | at=page:hospital.php wait=18 pic=cat
~ On the ward, on the sickest man's feet, is [the same cat].
"That's Matron," says the nurse. "She comes for the bad ones. They always get better. We don't put it in the notes." One white foot. She washes it. A tag has been tied to it with bandage: PLEASE RETURN, and the name of a district: {where}.
? It was well, on Tuesday. It goes where it is wanted.
* Thursday | at=streets:{where} wait=18 pic=door
~ The cat is sitting [outside one door].
It opens. Inside there is a very small old man, forty saucers, and no cats. "Did you come with her? Good. I can't get about to thank people any more. So she goes and finds them." He looks you up and down. "Been tired, have you?"
? The tag said {where}.
= Friday | gives=power:wind,keep:saucer
He does not say what it is in the saucer. It is only milk, probably. But it is the best sleep you have ever had, and you have it standing up, and when you wake the cat has gone to find the next one. He lets you take the saucer home. "Put it out full when you're done in," he says. "Once. Don't be greedy."

@ photo | Seven People and a Shadow | lv=3
var town: city
var who: person
var where: district
* Seven people | at=page:museum.php pic=photo
~ A photograph has slipped [down behind a case].
A works outing: seven people on a wall, squinting. The sun is behind whoever took it, and so there is an eighth shadow on the grass. Six names on the back. Under the seventh face someone has written "ask the photographer", and under the shadow, the photographer: STUDIO IN {town}.
* The studio | at=streets:downtown c={town} wait=2 pic=photo
~ A photographer's window has [sun-bleached brides in it], and a bell.
"I remember. Seven sat for me and six came for their prints. The one on the end gave the name of {who}, and paid for all, and said, if anyone ever asks, tell them I went to {where} for the quiet." He looks at his negatives. "They were very good at being in the picture and not in it."
? It says where on the back. You will need a ticket.
? The studio is Downtown, in {town}.
* For the quiet | at=streets:{where} c={town} by=dawn,day wait=12 ask=pick:{who} pic=door
~ A house with [no name on the bell] has a wall in front of it, just the height for sitting.
"Who sent you?" says the door. You say the name. The door considers it for some time. "Well. Nobody has called me that since the outing."
? The photographer told you both things: the name, and the part of town.
? Ask for {who}.
* The eighth | at=streets:{where} c={town} wait=24 pic=photo
~ [The person from the wall] is waiting for you, with a camera older than you are.
"I was going to disappear that afternoon. I had the ticket. And then they said squash up, there's room. Do you know, I nearly didn't go? I've been missing eleven years. Is anyone still looking?"
? They asked for a day to think about it.
> a | Say yes: somebody kept the photograph
> b | Say no: you are safe
= Somebody kept it | way=a gives=keep:outing,crystals:2,map
It is not even a lie. You kept it. They take one more picture, of you, on the wall, with the sun behind them, so that when it is printed there are two shadows on the grass.
& 72 | A photograph, no letter. Eight people on a wall, squinting, a good deal older. Somebody has squashed up. There is room on the end.
= Safe | way=b gives=keep:outing,crystals:2,map
"Yes," they say. "I expect I am." They take a picture of the wall, with nobody on it, and give you the plate, and shut the door very gently. You hold it up to the light on the way back. There is somebody in it.

@ boat | The Boat That Comes Back | lv=3
var word: word
var when: hours 4-8,17-21,20-0
* A boat with nobody in it | at=map c=2 by=dawn,dusk,night sign=boat pic=boat
~ [A rowing boat], coming in by itself
It comes in on every tide, says the harbour, and goes out on the next, and nobody rows it. You wade out. The oars are dry. The seat is warm. There is a lamp in the bow with a shutter on it, and a card under the seat: {when|caps}. WATCH THE LAMP.
* The lamp | at=map c=2 by={when} wait=6 sign=lamp pic=lamp
~ [A lamp], out on the water, winking
Long and short, long and short, over and over, with a rest between. You take it down on your sleeve:
{word|morse}
? The card said when. Saltgate, and the water.
? Be at the map of Saltgate {when}.
* The boathouse door | at=streets:docks c=2 wait=10 ask=word:{word} pic=door
~ A boathouse has [a slot in the door], and an eye in the slot.
"What does it say?" says the eye. You tell it. There is a noise of nine bolts. "Fourteen years I've been sending that," says the eye. "You would not believe how many people have waved."
? Long is a dash and short is a dot. There is a table for it in any grammar, and a sailor would know it.
? It says {word}.
* What is under the boathouse | at=streets:docks c=2 wait=20 pic=boat
~ The boathouse door is [on the latch] for you.
There is a cable. That is all it is, a cable, and an old woman with a winch who lets the boat out in the evening and winds it in at dawn. "They used to come in by this," she says. "The ones who had to be somewhere else. Then nobody came. But you cannot just stop, can you? What if it was the night somebody did?"
? She said to come back when it was light, or at any rate later.
= Somebody did | gives=room:boathouse,keep:shutter,power:hush
She shows you the room at the back, with the stove and six bunks, and where the key is. If you ever need to be somewhere else, you are to get in the boat, and lie down, and not say anything to the harbour master. The bunks are made up. There is a mark by each of them, four strokes and a slash.

@ silver | The Silver That Came Home | lv=8
var who: person
var code: digits 4
var where: district
* A family portrait, with gap | at=page:auction.php c=3 pic=photo
~ One portrait has a clean square [where something hung].
The Hallams and the Orsinis have been robbing each other of the same silver cup since 1530. It has now been gone for nine years, and neither of them has it. Both are frantic with worry about the other. A servant, {who}, left on the same day. Ask in {where}.
* Below stairs | at=streets:{where} c=3 by=day,dusk wait=4 pic=spoon
~ A cook is [counting spoons out loud], and leaving gaps.
"I don't know anything about {who}," says the cook, "except what time they wound the clock, which was wrong, every night, the same way." She counts it for you on the spoons, four heaps:
{code|tally}
"Now that's not a time, is it?" she says. "I always thought that was not a time."
? The portrait's card names a part of town. It is in Vesper, like the cup.
* The clock | at=page:museum.php c=3 wait=18 ask=code:{code} pic=clock
~ A long clock here has hands that [move when you touch them].
You set it to a time that is not a time. The back falls open. There is no cup in it, only a pawn ticket nine years old and a letter. "They will be so pleased to see each other. I do not think they have anything else to talk about."
? Four heaps of spoons, four figures, and a clock in a museum.
? Set it to {code}.
* The pawnshop | at=streets:market c=3 wait=20 pic=cup
~ A pawnbroker [has been expecting that ticket].
There it is: silver, dented, not very good. "{who} said whoever brought this would know which family it belongs to," he says. "And I said, that's a hard one. And {who} said, no it isn't."
? You have a ticket. A ticket wants a pawnbroker.
> a | Give it to both of them, in one room
> b | Put it back in the clock
= One room | way=a gives=keep:halfcup,crystals:3
You ask them both to dinner and put it in the middle of the table. It takes them until the fish. Then somebody laughs. They saw it in two, in the end, and a third time for the go-between, and you are given the handle.
& 96 | A stiff white card: "The Hallams and the Orsinis request the pleasure. There is no silver. We are having it with our fingers."
= Back in the clock | way=b gives=keep:clockhand,crystals:3
You wind it to the time that is not a time and shut the door. Somebody will notice, one of these centuries. Meanwhile there is a note through each family's letterbox saying only: warmer.
& 96 | Two letters by one post. One says: "Have you seen the Orsinis? They were here at the museum, looking under things. They look well." The other says the same about the Hallams.

@ shift | The Extra Shift | lv=14
var code: digits 3
var word: word
var when: hours 21-1,22-2,2-6
* One card too many | at=page:job.php c=4 pic=card
~ The time clock at the works has [a card with no name].
It clocks on each night and off each morning, to the minute, and has for sixteen years. Wages has been paying it. It has never collected. You turn it over. Somebody has punched holes in it, by hand:
{code|tally}
And a line in pencil: ASK AT THE GATE {when|caps}.
* At the gate | at=streets:yard c=4 by={when} wait=2 pic=lamp
~ The night gate has [a watchman with his back turned].
He goes on having it turned. "There's a shop floor under the shop floor," he says to the wall. "It was sealed up, the year they changed the drawings. There's a door behind the pattern store with three dials on it. I can't tell you the number as I've never seen the card." He coughs. "I'd not go tonight."
? The card gave you an hour. Cinderford, the Yard.
? The gate, in the Yard, {when}.
* The pattern store | at=page:craft.php c=4 wait=20 ask=code:{code} pic=door
~ Behind the pattern store there is [a door with three dials].
Stairs. Warm air. A row of lathes in the dark, oiled, and one of them still turning. There is a drawing pinned up. It has been written on, in a mirror hand:
{word|back}
? Holes in a card. How many, in each place?
? {code}, on the dials.
* The foreman of nothing | at=page:craft.php c=4 wait=20 ask=word:{word} pic=badge
~ On the lower floor somebody [says "password", quite shyly].
You read it the right way round. She is about sixty. Her sleeves are rolled up. "Oh, thank goodness," she says, "I made it up when I was forty and I had nobody to tell." When they sealed the floor she was on it. She could have got out. She had a half-finished job.
? Mirror writing. Read it from the other end.
? {word}.
= The half-finished job | gives=room:lathe,keep:ironwing,energy:50
It is a pair of wings. It has always been a pair of wings. One of them is done. She does not think they would work. "But it's nice, isn't it," she says, "to have the evenings." There is a bench for you if you want it, and a mug. She has been drawing one wage and leaving the other for whoever came.

@ keeper | Eleven, Then Twelve | lv=28
var tune: tune 5
var code: digits 3
var where: district
* Eleven bells | at=line c=7 by=dusk,night,dawn pic=bell
~ The fog bell rings eleven times, and then, [very softly, five notes].
Eleven went down with the Constance, and the bell rings eleven of itself. But there were twelve on the crew list. You looked it up; you are becoming that sort of person. Between the tolls there is a little tune, and the keeper swears he cannot hear it:
{tune|stave}
* The crew list | at=page:cityhall.php c=7 wait=10 pic=letter
~ The harbour records have [a page stuck to another page].
Twelfth hand: cook, no name given. Signed with a drawing of a spoon. Next of kin, "whoever is in {where}". Berth: {code|roman}.
? Twelve on the list, eleven on the bell. Lists are kept at City Hall.
* The kitchen | at=streets:{where} c=7 wait=12 ask=tune:{tune} pic=cup
~ A kitchen door is open, and there is [a kettle that whistles in tune], nearly.
You put it right for her. She turns round with the spoon still in her hand. "I had a cold," says the twelfth. "That's all. I was in bed. I had a cold and they went without me, and there was no way to say so that did not sound as if I was glad."
? The cook's next of kin is in {where}. You wrote the tune down.
? {tune}.
* The last berth | at=page:trade.php c=7 wait=20 ask=code:{code} pic=tin
~ There is a sea chest in the bonded store that [nobody has claimed].
A combination lock, for a cook. Inside there are twelve tin mugs, with names on. She packed them, you see. They left without those as well.
? Berth, in the record, in the old style of numbers.
? {code}.
= Twelve | gives=keep:tinmug,power:doctor,room:kitchen
You carry the mugs up to the light, and the two of you hang them on the bell frame, all but one. It rings that night with the swell. You both count. You both get twelve. She gives you the odd mug, and what is in it would raise a man off a slab. It has, she says. It was a cold night and he had only fainted, but he does tell it well.

@ floor13 | The Thirteenth Floor | lv=35
var code: digits 4
var who: person
var ledger: ledger
* The lift | at=page:crystaltemple.php c=6 pic=door
~ The lift here goes from twelve to fourteen, and [takes a little too long over it].
You ride it four times. There is a brass plate over the buttons, polished by one thumb: IN CASE OF 13 RING {who|caps}. The lift boy is looking at the ceiling with his whole face.
* The lift boy | at=streets:strip c=6 by=dusk,night wait=6 pic=hat
~ The lift boy is off duty, and [cannot stop talking].
"{who} booked the whole floor in the year it opened, and paid for ever. I only ever took up trays. I'm to press them in this order." He tells you on his fingers, and has to use yours as well: "{code|words}."
? Lift boys have evenings, and this is the Strip.
* Thirteen | at=page:crystaltemple.php c=6 wait=18 ask=code:{code} pic=key
~ The lift is empty, and the buttons are [waiting].
The doors open on a corridor with the lamps lit. One door. One table. Four chairs, and a book of house accounts, open. "Sit down," says nobody. There is a note on the blotter. ONE OF MY GUESTS HAS BEEN CHEATING ME FOR YEARS. I AM TOO FOND OF THEM TO LOOK.
{ledger|table}
? He told you the order. Go back to the lift.
? {code}.
* The guest | at=page:crystaltemple.php c=6 wait=12 ask=pick:{ledger} pic=ledger
~ On the thirteenth floor [the book is still open].
You write the name on the blotter and turn it face down. In the morning there is one word under it, in another hand. Yes. And lower down: I did so hope it was the bishop.
? Add up every row. The house can add. Somebody has relied on nobody checking.
? It is {ledger}.
= Paid for ever | gives=room:thirteen,wear:liftcap,crystals:3
{ledger} has been asked to dinner. You will never know what was said. But the plate over the buttons has been changed, by one thumb, and now it says IN CASE OF 13, and underneath, your name.

@ bell | The Bell Ringers' Quarrel | lv=42
var word: word
var code: digits 3
var where: district
* Two notices | at=page:education.php c=8 pic=letter
~ Two notices are [pinned one over the other].
"The ringers of the North Tower do not speak to the ringers of the South." "The ringers of the South Tower had noticed." It has been so since a night in November. They answer each other in bells. You write tonight's out on the back of a notice:
{word|morse}
* North | at=map c=8 wait=4 sign=bell ask=word:{word} pic=bell
~ [The North Tower], with the door ajar
"You can read that?" says the captain of the ringers. "Then you can take it back to them, for they've had the last word for forty years. We rang that night. By hand. On our own ropes. They say it was them." He shows you a peg with a number cut over it, {code|roman}, and will not say what hangs there. "Try {where}. If you like Southerners."
? Long, short. It is not quite music. Then there is a tower on the map.
? They ring {word}.
* South | at=streets:{where} c=8 by=day,dusk wait=12 ask=code:{code} pic=badge
~ The South ringers have [a locked peg], and are sitting in front of it.
The padlock takes the North's number. Of course it does. There is half a bell rope on the peg. "We found that end," says the South captain, slowly. "We always thought they had cut it." You ask how long the rope is, how long the other half would be.
? The number was over the peg, in the old style, and he told you which part of town.
? {code}.
* One rope | at=map c=8 wait=24 by=dusk,night sign=bell pic=bell
~ [Both towers], lit
Neither tower's bell can be heard at ten miles. It takes both, on one stroke, and there was one rope over the lane between, and each end thought it was alone. They are all up there now, thirty old men, not looking at each other. You are handed the middle of it.
? It will take them a day to climb the stairs.
= Ten to one | gives=keep:ropeend,exp:4,map
You pull. It goes out over the roofs and the fields, one note from both sides. Ten miles off, on a line that no longer runs, somebody would have known exactly where he was. Afterward there is a silence of several seconds while thirty men decide who will say it first.

@ paper | The Person Who Reads It Upside Down | lv=5
var word: word
var where: district
var town: city
var code: digits 3
* On the bench | at=streets by=dawn,day pic=hat
~ Someone on a bench is reading the paper [upside down].
You sit. A page turns. "Most people," says the paper, "tell me it's the wrong way up. You have sat here for four minutes. I put a notice in every day in the hope of somebody who would wait. Tomorrow's is for you. It is backwards, I'm afraid. One gets into habits."
* Tomorrow's | at=paper wait=16 pic=letter
~ [{word|back}] WANTED. Must have own hat.
You hold it up to a mirror in a hat shop, to the interest of the hatter. Then you read it. Then you buy a hat. In the lining is a day return to {town}, unused, dated today.
? In the classifieds. In capitals. From the other end.
* The other bench | at=streets:downtown c={town} wait=4 ask=word:{word} pic=hat
~ There is another bench, and [another newspaper, upside down].
"Not that one," says this one, when you give the word, "that's my twin. We have not agreed about a thing since the cradle and I can tell you that the word was right. Eleven people came. Eleven! All shouting." A number is written in the crossword, {code|words}, and then: a locker, at the gym, in any town. They are all the same locker.
? A second bench, and you were given the ticket: {town}. Benches are where the big buildings are.
? Downtown, in {town}, and the word is {word}.
* The locker | at=page:gym.php wait=12 ask=code:{code} pic=shoe
~ One locker has [three wheels in place of a key].
A hat. A very good one, very plain. Under it is every notice they ever placed: four thousand, in order. Read down the first letters. It is a novel. It is about two people on two benches, and who comes and sits between them.
? They are all the same locker. The number was in the crossword.
? {code}.
= Chapter one | gives=wear:plainhat,keep:novel,map
It ends in the middle of a sentence. There is a pencil in the hatband.

@ tally | The Tallymen's Ledger | lv=1 need=map
var where: district
var when: hours 19-23,20-0,21-1
var code: digits 4
var ledger: ledger
* The whole map | at=map sign=chalk by=dusk,night pic=map
~ [A mark], where your map says there is one
You hold the pasted map up to the real one. The streets agree. The tunnels do not have streets over them. And each of the surveyors marked their own copy: on yours the pencil has gone round and round {where}, with a clock face beside it, {when}, and four numerals along the fold: {code|roman}.
* The door on the map | at=streets:{where} by={when} wait=6 ask=code:{code} pic=door
~ There is a coal chute here with [four brass wheels on it], and there has never been any coal.
It opens inward on good hinges. Stairs, forty of them. Someone has chalked every fifth.
? Your copy of the map has a pencil ring round {where}, and an hour.
? The numerals along the fold: {code}.
* The counting room | at=streets:{where} wait=20 pic=ledger
~ The chute is [on the latch], and there is a lamp at the bottom.
One long table, forty chairs, forty pens. They sat here and counted. Who had been paid, and by whom, in fourteen cities, for nineteen years, and not one name wrong. At the end there is a ledger, and on it a slip: SOMEBODY SOLD US. THE BOOK KNOWS. WE HAD NO TIME TO ADD IT UP.
{ledger|table}
? The chute is where you left it. Give the lamp a day to be lit.
* The one who sold them | at=streets:{where} wait=20 ask=pick:{ledger} pic=ledger
~ The ledger is [where you left it], open at the page.
You put your finger on the line that does not add. They took less than they were given, and wrote down more, and somebody in a hurry signed for it. {ledger}. You sit for a while in one of the forty chairs.
? Eight rows. Seven of them are honest arithmetic.
? {ledger}.
> a | Cross the name out
> b | Leave it, and add the mark
= Crossed out | way=a gives=keep:tallypen,room:counting,wear:tallypin,money:10
One line of ink. It is a satisfying noise, a pen, in a quiet room. In the tin under the ledger is the float: nineteen years of petty cash, in notes that are still good, mostly. You think they would want it spent. You think they would want it written down.
& 96 | A letter with no stamp: "You found our room. You will want to know what became of us. Read the small things. There are thirty, and some of them are in your notebook already. One of yours is wrong; somebody has been at it. M.F."
= Four and a slash | way=b gives=keep:tallypen,room:counting,wear:tallypin,money:10
You chalk it by the name: four strokes and a slash. One more. Whoever they were, they had to live with it. In the tin under the ledger is the float: nineteen years of petty cash, in notes that are still good, mostly. You think they would want it spent. You think they would want it written down.
& 96 | A letter with no stamp: "You marked the name. I would not have, once. I do now. You will want to know what became of the rest of us. Read the small things. There are thirty. One of yours is wrong; somebody has been at it. M.F."
TXT;
