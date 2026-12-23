<?php
// The streets of city 12: grey ships on grey water. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Moorings | Eleven battleships, and weed on the anchor chains as long as your arm.
= downtown | The Admiralty | They move small ships about on a very large table. It is warm in there.
= market | Slops and Stores | Everything the fleet has signed for, at a third of what it signed.
= strip | Liberty Street | Four thousand sailors with a pass until midnight, and one piano.
= yard | The Gun Park | They polish them on Mondays, and on Tuesdays they polish the shells.
= back | Married Quarters | It has been eleven years of "any day now". Some of the hats have gone out of fashion twice.

@ bosun | Bosun Hake | sailor | Has a whistle for everything, and one for that
@ stow | Ordinary Seaman Fitch-Lacey | sailor | Has missed the boat back, every night, for a year
@ mine | Petty Officer Gale | mine | Knows where the mines are. Most of them
@ letters | Mrs Dorothea Kemp | woman | Writes to the fleet, for the wives, for sixpence
@ parrot | Admiral Tosh | parrot | A parrot. It has heard the sailing orders

# c12_parrot | The parrot has heard something | at=strip,docks face=parrot nomem=c12parrot fig=parrot
There is a parrot on the bar rail outside the Anchor, in a very small cocked hat. "Thursday!" it says. The whole of Liberty Street goes quiet. It used to belong to the flagship, and it was in the room. "Thursday!" says Admiral Tosh. "Tell nobody! Pretty boy!"
> Buy it a drink and ask which Thursday | IQ 66 | m1.3 x1 f:c12parrot=heard | hp-3 x1 f:c12parrot=heard
+ "Pork," says the parrot. "Thursday. Pork." It is the menu. You are the only one who has waited for the end of the sentence, and you sell short, all up and down the street, on it being the war.
- It puts its head on one side and looks at your finger, and it says "Biscuit" in the voice of a man giving the order to fire.
> Teach it something else to say | 72 | m1 x2 f:c12parrot=heard | x1 f:c12parrot=heard
+ By closing time it can say "Put it on the Admiral's slate." They do. They have to. It is his voice.
- It has got a very good ear. It says something that you had only thought.
> Take it back to the ship | 100 | m0.7 x2 h-3 f:c12parrot=heard
+ The officer of the watch salutes it, and then he gives you a tip, and then he gives you another one. "Did it say anything?" he asks you. "Thursday," says the parrot.

# c12_parrot2 | Absent without leave | at=any mem=c12parrot:heard face=parrot fig=parrot
Something lands on your shoulder. "Hide me," it says. There are two marines coming along the road, looking into trees. The parrot has got into the Admiral's cabin, and has learnt a number, and it is not going to be let out again now until it has forgotten it. "Seven," says Admiral Tosh in your ear, very low. "Seven. Four. Left."
> Write it down | IQ 60 | m1.7 h5 f:c12parrot=friend | h5 x1 f:c12parrot=friend
+ Seven, four, left, nine. It is the Admiral's drinks cabinet, and behind the drinks there is what he has been saving out of the paint. You leave him the drinks.
- "Seven, four, left," you say to yourself, going along. "Seven, four, left," says the parrot, louder, to the marines.
> Put it under your hat | agility 66 | m1.2 x2 h-3 f:c12parrot=friend | hp-5 x1 f:c12parrot=friend
+ They stop you. They ask if you have seen a parrot. "No," says your hat. They look at you. "No, sir," it says, and they let you go by. There is a feather in it afterwards, and it is quite a good one.
- It does not like the dark. You find that out all at once.
> Teach it a wrong number | 100 | m0.9 x2 f:c12parrot=friend
+ It takes you until the lamps are lit. Then you walk it in through the front gate on your arm. "Two!" it says to everybody. "Two, two, two!" The marines pay you the reward. As you go out it looks at you with one eye and says, so that nobody else can hear, "Seven."

# c12_parrot3 | Admiral Tosh inspects the street | at=any mem=c12parrot:friend face=parrot fig=parrot
"Friend!" shouts Admiral Tosh, from a lamp-post, and all the sailors in Liberty Street look round to see who it is. They shuffle over to make room for you. There is a good deal to be said for being vouched for by a parrot in this town. "Friend," it says again. "Sixpence."
> Ask it what is new | IQ 66 | m1.1 x1 | x1 m-0.1
+ It does the First Lord, coughing. It does a door shutting, and then a figure, for anchors. You go and see a man who has anchors.
- It does you. It has got you exactly. Everybody claps.
> Bet that it can do anybody in the room | 72 | m1 x1 | m-0.4
+ It does the cook, the padre and the padre's wife. At the padre's wife you have to stop, and share out the money, and go.
- Somebody says, do a parrot. It has no idea what they mean.
> Give it the sixpence | 100 | m0.6 x2 h-3
+ It takes it in one foot, bites it, and flies away with it. After a while it is back with half a crown. You have never found out what that is about, and you have never tried to stop it.

# c12_stow | He has missed the boat | at=docks,strip face=stow fig=sailor
"There it goes," says Ordinary Seaman Fitch-Lacey, sitting down on a bollard. The last boat is a light, going away. "Every night. I do run. I have an aunt who paid for me to be an officer, and there was a mix-up over the hat." He will be on a charge again. "I say, you could not row me out, I suppose? They look only at the front of the ship."
> Row him out | strength 68 | m1 x1 f:c12stow=aboard | hp-6 m0.4 f:c12stow=aboard
+ Up the anchor chain, in the dark, in his socks. He waves, and drops you down a ham. After that you go round the other ten. There is a good deal hanging out of portholes to dry.
- You had never rowed round a battleship. It goes on for a good deal longer than you would think, and there is a wash.
> Report for duty in his place | IQ 62 | m1.2 x2 f:c12stow=aboard | h4 hp-4
+ They count hats, not faces. You are in the Navy for nine hours. You are paid for it, you are given a tot, and you win a watch at cards from someone in the boiler room.
- They ask you to make a knot. It is a good knot, but it is one that they have only ever seen on a parcel.
> Find him a bed ashore | 100 | m0.5 x2 f:c12stow=aboard
+ He folds his collar. He says his prayers. In the morning he has gone, and he has made the bed with a corner that you could cut yourself on, and there is something under the pillow, in an envelope, "for the hotel".

# c12_stow2 | The aunt | at=any mem=c12stow:aboard face=stow fig=pair
Fitch-Lacey is walking about with a very large lady, and he is in the wrong uniform. It is a captain's. "This is my friend," he says to her, with his eyes rolling at you like a horse's. "They will tell you about the ship. My ship. Which I have got." The aunt puts up a pair of glasses on a stick, to look at you with. "Well?" she says.
> Tell her about the battle | IQ 64 | m1.5 x1 f:c12stow=done | m0.4 x1 f:c12stow=done
+ You give her two hours of it. There were eleven of them. He was on the bridge with his arm in a sling. She has to sit down. She has brought him his allowance, for the last four years, in case he turned out well, and he counts your half into your hand behind her back.
- "And which arm was it?" says the aunt.
> Borrow a battleship | agility 60 | m1.6 h4 f:c12stow=done | h5 m0.5 f:c12stow=done
+ Everybody is at dinner. You pipe her aboard. She inspects the guns. She runs a glove along something, and looks at it, and says that he always was a clean boy. She gives a guinea to the entire watch, and there is only you.
- Everybody is at dinner but the captain. He would like to have his uniform back.
> Tell her that everybody likes him | 100 | x3 m0.7 f:c12stow=done
+ It is true, and it is all that she had come to find out. "He is not a captain, is he?" she says to you, at the station. "He has his trousers on from the ranks." She has been looking after sailors for a good while longer than you.

# c12_bosun | There is a whistle for it | at=yard,back,docks face=bosun fig=sailor
Bosun Hake has a silver whistle, and there are ninety men in front of him in a line. He blows, and they all sit down. He blows, and they are up, and saluting. "There is a call for everything," he says. "Boats. Dinner. Man lost. There is one that no one has ever blown, because we do not know what they would do." He looks at the whistle, and at you. "I am sixty-one."
> Blow it | 62 | m1.5 x2 h2 | hp-7
+ There is a silence. Then ninety men turn out their pockets, all of them, on the cobbles, very neatly, and look straight ahead. "Well, now," says Bosun Hake. "I have wondered about that since I was a boy."
- There is a silence. Then ninety men charge.
> Pinch it off its chain | agility 58 | m1.4 h4 | hp-7 h2
+ You get out behind the Gun Park, and try the one for dinner. Eleven cooks come out at a run, with trays.
- He has got one for that.
> Ask him for the one that means home | 100 | x3 m0.5
+ He does it quite softly. It goes over the wall, and all along the Married Quarters the curtains move. He puts it away in his shirt. "Not yet, though," says the Bosun. "Any day now."

# c12_mine | One of ours | at=docks,yard,market lv=5- face=mine fig=mine
There is a mine on the beach. It is round and black, and it has got horns, and Petty Officer Gale is sitting next to it on a camp stool, with a flask. "It is one of ours," she says. "That is the good news. It is off my list, and I had thought my list was all of them." Something inside it goes tick. "It did not do that before you came."
> Hold this | guard 64 | m1.5 x3 | hp-14 m0.5
+ It is a spring, and there is a very great deal of it. You hold it with both hands for eleven minutes while she sings under her breath. Then she takes out a thing like a watch. "You may let go," says Gale. "You may let go. They have to be told twice, as a rule."
- She says, "Down," and you are already on your way. It takes out four bathing huts and a notice about bathing.
> Sell tickets, from a long way back | IQ 68 | m1.1 h1 | m0.4
+ You find the exact yard of sea wall where people are happy to pay to be frightened. It moves about a bit. You move the rope with it.
- She has it done in two minutes. They all want their money back, and some of them seem rather put out to be alive.
> Bring her another flask | 100 | m0.7 x2
+ "I shall find that it was on the list," says Petty Officer Gale, after some thought. "I shall find it was the number of the page." She has a drink. "There are two more pages," she says.

# c12_letters | My dearest, comma | at=back,market,downtown face=letters fig=woman
Mrs Dorothea Kemp writes the letters. There are forty wives waiting on the wall, with their sixpences. "One gets the sailors' answers to do as well," she says, flexing her fingers. "It is the same nib. I have been writing to myself, in a manner of speaking, for eleven years, in forty different hands. And now he has asked her to marry him, and they are already married."
> Take over the husbands | IQ 66 | m1.1 x2 | m0.5 x1
+ You do nine of them. You find that they are all sorry, and that they are all going to put up that shelf. She reads them over your shoulder. "That is very good," says Mrs Kemp. "I am in tears. I shall have to answer that."
- You sign two of them with the same name. There is a scene on the wall, and it is a naval one.
> Carry the bag out to the fleet | labour 72 | m1 x1 h-2 | hp-3 m0.5
+ Nobody stops the post. You go up eleven gangways and down eleven gangways, and it is not only letters that a man will put in your bag if you let him know there is room.
- The bag goes in. You go in after it. Four hundred "my dearests", going out with the tide.
> Read her one of her own | 100 | x3 m0.5
+ You take it from the bottom of the pile, and read it to her as if you had written it. She stops moving her fingers. "Oh," says Mrs Kemp. "Is that how he sounds?"
TXT;
