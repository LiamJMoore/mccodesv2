<?php
// The streets of city 7: an island with a lighthouse, a fog and a living to make. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Hard | Boats pulled up, pots piled up, and a man mending something that broke in his father's time.
= downtown | The Harbour Office | One flag, one stove, and a chart with a great many small crosses on it.
= market | Wreckers' Sale | It came ashore. That is all that anybody will say about it.
= strip | The Lee | Both of the pubs. They have not spoken since the herring failed.
= yard | The Try-Works | Where they boiled down whales, once. The ground is still slippery with it.
= back | The Wynds | Built narrow, to keep out the wind. It has learnt to go sideways.

@ lamp | Hamish Rourke | sailor | Relief keeper of the light, afraid of the dark
@ choir | The Widow Strand | woman | Leads the singing, and the salvage
@ whale | Little Magnus | man | Harpooner. There has not been a whale since he qualified
@ post | Una Skerry | woman | Brings the post over, if it wants to come
@ bottle | Corin | kid | Reads other people's bottles

# c7_lamp | Afraid of the dark | at=docks,downtown face=lamp nomem=c7lamp fig=sailor
A big young man with a lantern in each hand is standing at the bottom of the lighthouse path, not going up it. "Rourke," he says. "Hamish. I am the relief. It is only from here to the door. Once I have lit it I am right as rain. But somebody has to walk up there in the dark to light it."
> Walk up with him | 100 | m0.7 x2 f:c7lamp=walked
+ He talks the whole way, about nothing, quite loudly. At the top he puts a match to it, and the whole sea is there. "See," says Hamish. "It was only that."
> Take the lanterns and light it yourself | labour 68 | m1.1 x1 f:c7lamp=walked | hp-6 f:c7lamp=walked
+ Two hundred and eleven steps. The lamp is as big as a cottage and it takes four matches. He is there at the bottom, looking up, with such a face that you do not charge him all of it.
- Two hundred and eleven steps, and you miss the hundred and ninetieth.
> Tell the Wynds that it will be late tonight | IQ 60 | m1.6 h5 | h3 hp-4
+ Word goes from door to door. By nine o'clock half of the island is on the beach with ropes. Something comes in, and you have a tenth.
- They know. They always know when it is Hamish's week. They had been hoping to keep it in the family.

# c7_lamp2 | One long, two short | at=any mem=c7lamp:walked face=lamp fig=sailor
Hamish Rourke has run all the way down. "There is somebody out there signalling back," he says. "One long and two short. It has been every night this week. I looked it up. It is not in the book. I do not want to go back up there and I do not want nobody to answer."
> Go up and answer it | IQ 64 | m1.4 x3 f:c7lamp=friend | x3 f:c7lamp=friend
+ One long, two short. There is a wait, and then a boat comes in out of the black, very low in the water, with three men in it who had been told that it was the sign for a clear beach. You and Hamish have a crate each. He carries his with both arms round it.
- You do it until dawn. It is the light on the mainland. The keeper there is on his own as well. They are at chess, now.
> Row out towards it | strength 60 | m1.7 h2 f:c7lamp=friend | hp-12 m0.6 f:c7lamp=friend
+ A buoy, adrift, with a lamp on it, and a rope, and at the end of the rope something that a customs cutter had been looking for since Tuesday.
- You row for an hour, and it stays just as far off as it was. When you get in, Hamish has got all of the lanterns lit, along the wall, for you.
> Sit up there with him and count them | 100 | m0.8 x2 h-4 f:c7lamp=friend
+ It stops at four. "It will be back tomorrow," says Hamish. He has begun to sound as if he would mind it if it were not.

# c7_lamp3 | Hamish has the kettle on | at=any by=dusk,night,dawn mem=c7lamp:friend face=lamp fig=sailor
There is a lantern hung on the gate, and that means that Hamish Rourke has seen you from the top and has put the kettle on. "I do the path by myself now," he tells you. "I sing. It is an awful row. I think that it is frightened of me."
> Use his telescope | IQ 68 | m1.2 x1 | x1
+ You can see the Hard, and who is on it, and what he thinks he is putting under that boat. You have a quiet word in the morning.
- You can see one gull, and it is very close to the glass.
> Mind the light while he sleeps | guard 70 | m1 x2 | hp-4 m0.5
+ You turn it on whoever wants it. Out on the water a skipper lifts his cap. In the morning there is a parcel on the step, and it is fish on top.
- There is a moth the size of a hat, and it wants the same thing that you do. You are up and down that ladder all night.
> Drink the tea | 100 | hp5 x1 m0.4 h-4
+ Nobody on this island can see who is up here with him. It has not crossed his mind that this could be of use to anybody.

# c7_choir | Practice night | at=back,strip,market face=choir fig=crowd
Twenty women are singing in the chapel with their boots on and their sleeves rolled up. There is a rope down the middle of the aisle. "Basses, you are flat," says the Widow Strand. "If a ship should happen to strike in the third verse, we go out by the vestry." The barometer is on the altar.
> Take a place on the rope | strength 70 | m1.1 x1 f:c7choir=sang | hp-6 m0.5 f:c7choir=sang
+ It strikes in the second verse. Everybody that was in it is got off, and given soup, and sung to. Then everything else that was in it is got off as well.
- You are on the end. The end is the part that goes into the sea.
> Sing | 80 | m0.8 x2 f:c7choir=sang | x1 hp-2
+ You did not know you could. She does not smile, but she moves you up a row, and there is a coin in your hymn book.
- The Widow Strand puts down her stick. A ship out in the bay changes course.
> Go round their kitchens while they are at it | agility 56 | m1.6 h6 | hp-9
+ Twenty kitchens, and there is something in each of them with a ship's name on it that is not the ship that you would think.
- The Widow Strand can hear a door open from the other side of an anthem.

# c7_choir2 | A hymn with a boat in it | at=any mem=c7choir:sang face=choir fig=woman
The Widow Strand does not say good morning. "There is a customs man at the Office," she says. "He has a list from the insurers of what was in the Corazon. He is going to go from door to door. You sang for us. Can you lie?"
> Lie | IQ 64 | m1.6 x1 f:c7choir=done | m0.5 h5 f:c7choir=done
+ You were there. You saw it go down in deep water. You describe the bubbles. He closes the book, and he has to wipe his glasses, and that evening there is something on your step from every house in the Wynds.
- He asks what the captain had been wearing. You say a hat. It seems that there was some trouble about the hat.
> Move it all, tonight, before he starts | strength 62 | m1.6 h2 f:c7choir=done | hp-8 m0.7 f:c7choir=done
+ Forty people and not one lamp. It goes into the chapel, under the floor, in the time that it takes to sing the long one with the Amen.
- You carry the piano. Nobody had said that there was a piano.
> Take him out for a drink at the wrong pub | 100 | m0.8 h-5 x1 f:c7choir=done
+ There are two, and you tell him that everybody goes to the other. He sits there on his own until the last boat.

# c7_whale | A harpooner | at=yard,docks face=whale fig=man
The man on the slip is six and a half feet tall. He is called Little Magnus, and he has got a harpoon, polished, with a ribbon on it. "I passed out top," he says. "There were three of us. They told us that the whales would be back in the spring." He has a good look at the sea. "It is very well balanced. Would you like to hold it?"
> Bet a boatman that he can hit the bell buoy | 70 | m1.5 x1 | m-0.5 x1
+ It goes on going up for longer than you would think it could. There is a pause, and then the buoy says "Dong". You have never seen anybody so happy. You are paid by eleven men, all of them looking out to sea.
- He hits the boatman's boat. It is right through the middle of it, and very well balanced.
> Throw it yourself | strength 58 | m1.4 x2 | hp-7
+ It lands in the side of a crate that is going by on the tide, and you haul the lot in, hand over hand. "That is a whale!" shouts Little Magnus. "I will allow it!"
- There is a rope on the other end. You had been told about the rope.
> Ask him to reach something down | 100 | m0.6 x1
+ It is a gutter with forty years of lost things in it. He goes along the whole street, by hand, without a ladder, and he hums.

# c7_post | The post is not coming | at=downtown,docks,strip face=post fig=boat
Una Skerry has the post for the whole island in a boat, and the boat is on the wrong side of the harbour wall. She is standing on the wall, looking down at it with her hands on her hips. "It has come four miles," she says, "and it will not come the last bit. There is a wages packet in there. There is a birthday cake."
> Jump for it | agility 62 | m1.3 x1 | hp-9
+ You land in the birthday cake. It is somebody's fortieth. When they have heard about it they make you stay.
- You land where the boat had been.
> Get a line on it | labour 68 | m1.1 x1 | m0.4
+ Third throw. You walk it in along the wall, like a cow. Every door on the island pays for its letters, and two of them pay for you not to have noticed who they are from.
- You catch it, and pull, and the part that you had caught comes off.
> Read out the names and see who swims | IQ 70 | m1 x1 | x1
+ You call out the wages packet. Nine men go in, in their boots.
- You call out the final demands by mistake. The whole of the Hard goes indoors.

# c7_bottle | A bottle for somebody else | at=docks,yard,back face=bottle fig=kid
"It is not for me," says a boy with wet knees, "but it is quite interesting." Corin has thirty bottles stood along the wall, with the letters taken out and put back. "This one is a proposal. This one is a map. This one is somebody saying that he is on an island, and would we come. It was this island."
> Buy the map | cost:0.4 58 | m1.9 x1 | x2
+ It is a very bad map of a very good place. You are digging where the X was before Corin has finished his toffee.
- It is a map of the inside of the bottle. Whoever it was had been out there for a long time.
> Take the proposal to where it was going | IQ 66 | m1.2 x2 | x1
+ She is seventy. She reads it standing up. Then she asks you which way the current runs, and she gives you the ring off her hand to find out who else has seen it.
- There is no name on it. You ask nine women. Three of them say yes.
> Write one and let him find it | 100 | x2 m0.6
+ You see him find it. He reads it twice, and puts it in his shirt, and not in the row. He leaves you a crab, as if he did not know who it was from.
TXT;
