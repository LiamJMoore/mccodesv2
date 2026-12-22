<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: The Evangeline
level: 60
seat: Eight hundred feet long, and tied to the city by one rope
text: The last of the great airships is at the mast for one night, with a ball on board, and the crown of a country that has just lost its king. The money for the crown is there as well. They were going to be introduced at midnight.
night: 21
trophy: The Travelling Crown | Made light, for a king who was often leaving in a hurry. It fits you. It fits everybody. That was the point of it.
at: B
map:
......OOOOOOGGGGGG......
......OOOOOOGGGGGG......
......OOOOOOGGGGGG......
..BBBBBBLLLLLLLLLRRRRR..
..BBBBBBLLLLLLLLLRRRRR..
..BBBBBBLLLLLLLLLRRRRR..
..BBBBBBLLLLLLLLLRRRRR..
..CCCCCCCCPPPPPPVVVVVV..
..CCCCCCCCPPPPPPVVVVVV..
..CCCCCCCCPPPPPPVVVVVV..
..CCCCCCCCPPPPPPVVVVVV..
......KKKKKKEEEEEE......
......KKKKKKEEEEEE......
......KKKKKKEEEEEE......
end
room O p Observation
room G b Gas cells
room B s Bridge
room L p Ballroom
room R s Radio
room C p Cabins
room P p Promenade
room V v Strong cabin
room K b Galley
room E b Engine car
doors: OBl OL- GLl GRl OGl BLl LRl BCl LC- LP- RVs PVs CP- CK- PKl PEl EVs KEl
way front C w The mooring gangway
way back K s The provisions hoist
way roof G . The mast ladder
way low E . The engine car
guard The first officer | BLRLBC | Can feel a pound of extra weight anywhere in the ship.
guard The purser | PCLP | Has the guest list by heart. You are not on it.
guard The rigger | GOLG | Walks on canvas in his socks. You will not hear him.
guard The engineer | EKCPE | Likes engines. Has never been sure about people.
cams: L P
desk: R
vault: V 6 The strong cabin
loot V cash 3 46 The price of a crown
loot V stone 1 17 The loose stones that did not fit
loot B paper 1 11 The route, with one stop crossed out
loot O picture 1 8 The city from above, painted in 1802, from life
loot C stone 1 10 Forty guests, forty dressing tables
loot K curio 1 8 The last ice in the northern half of the world
# waltz | They think you are the band | room=L
The ball stops as you come in. Two hundred people turn to look at you, and at the bag that you are carrying. "At last," says a duke. "The cello."
> Play something | nerve 54 | a-12 l:duke | a20
+ You are never sure, afterwards, what it was. But they danced. One of them cried.
- You open the case. It is mostly crowbars.
> Say it is broken | nerve 72 | a-4 | a12
+ There is a groan. Somebody finds a gramophone. You are bought a drink, and called poor fellow.
- "Then let us see," says the duke. "I am rather good with my hands."
> Back out, bowing | feet 78 | t1 a2 | t1 a11
+ You bow. You keep on bowing until you are round the corner.
- You bow into a tray.
# ballast | She knows your weight | beat=7
A voice in the pipe: "We are sixty pounds heavy aft." A pause. "It is moving." They fly this thing by ounces, and they have just felt you walk.
> Throw out some ballast | hands 76 | a-6 | a12
+ Sixty pounds of the best champagne goes over the side. A long way down, someone has a birthday.
- It lands on the mooring crew. They ring up to ask.
> Stand still, all of you | feet 70 | t1 a-3 | t1 a10
+ Four people, not moving, in four rooms. "Lost it," says the pipe. "Must have been a waiter."
- You are standing still. It is the bags that are sliding.
> Drop something you took | - 100 | d a-8 | d a-8
+ It goes out through the hatch, and turns over once in the lamplight. "Better," says the pipe.
# queen | The other half of the crown | room=C
A girl of about twelve is sitting on a trunk in the corridor, in a nightgown and an enormous coat. "It is mine," she says. "They are selling it, and it is mine. Are you stealing it?" You say that you are. "Good," says the Queen.
> Promise it will not be sold | nerve 82 | a-10 l:queen | a6
+ She thinks. She takes a ring off her thumb and gives it you. "For the expenses," she says. "I do not have any other money."
- "People promise me things all day," she says, and she rings the bell for her aunt.
> Ask her where the officer is | nerve 70 | z | a11
+ She goes and has hysterics at him. She is very good at them. You get the idea that she has been saving them up.
- "I do not tell on people," she says.
> Tell her to go to bed | - 100 | a5 | a5
+ She looks at you as if you were the four hundredth person to say that. You are.
# rope | One rope | room=G
You are up among the gas cells, all silk and breathing. The mast cable is right there under your hand. It is as thick as your leg, with a brass pin through it. It would only take a moment. The whole ship would be out over the sea by morning.
> Loosen it, a little | locks 62 | z a6 l:adrift | a18 x
+ She lifts her nose. Every man in uniform runs forward to the mast, and nobody at all is looking aft.
- The pin comes out like a cork. You put it back. It takes you, and all of your weight, and a prayer.
> Cut through into the radio room | feet 74 | o:GR c | a11
+ Down through the silk, and you land on the operator's hat. The hat is on the peg, thank God.
- You land on the operator.
> Leave it alone | - 100 | a-2 | a-2
+ You take your hand off it. It is one of the better things you have done.
TXT;
