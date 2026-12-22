<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: The Hotel Meridew
level: 6
seat: Every room taken, and nobody in them under their own name
text: The Meridew keeps a strongroom for guests who do not trust banks. This week it holds a week of takings and the luggage of a Contessa who is not one.
night: 24
trophy: The Meridew Bell | It sat on the front desk for sixty years. Ring it, and somewhere in the hotel a man still gets up.
at: D
map:
KKKKKKSSSSSOOOOOOOVVVVVV
KKKKKKSSSSSOOOOOOOVVVVVV
KKKKKKSSSSSOOOOOOOVVVVVV
KKKKKKSSSSSOOOOOOOVVVVVV
KKKKKKSSSSSOOOOOOOVVVVVV
CCCCCCCCCCCCCCCCCCCCCCCC
CCCCCCCCCCCCCCCCCCCCCCCC
CCCCCCCCCCCCCCCCCCCCCCCC
BBBBBBBLLLLLLLLLLDDDDDDD
BBBBBBBLLLLLLLLLLDDDDDDD
BBBBBBBLLLLLLLLLLDDDDDDD
BBBBBBBLLLLLLLLLLDDDDDDD
BBBBBBBLLLLLLLLLLDDDDDDD
BBBBBBBLLLLLLLLLLDDDDDDD
end
room K b Kitchens
room S b Back stair
room O s Manager
room V v Strongroom
room C s Corridor
room B p Bar
room L p Lobby
room D s Front desk
doors: KC- SC- KS- OCl OVl VCs LC- BL- DLl BCl
way front L s The revolving door
way back K w The kitchen door
way roof S . The skylight over the stairs
way low B . The beer chute
guard The night porter | DDLCLD | Sixty years on nights. Asleep for some of them.
guard The house detective | CCOCSCBL | Flat hat, soft shoes, and he has read about people like you.
cams: C L
desk: D
vault: V 4 The strongroom door
loot V cash 3 46 The deposit boxes
loot V stone 1 16 The Contessa's pearls
loot O cash 1 13 The manager's cash box
loot B curio 1 9 A case of brandy older than the hotel
loot S metal 1 8 A dinner service for eighty, less the forks
loot K cash 1 8 The kitchen's Christmas fund
# sleeper | The man in room 12 | room=C
A door opens. A guest in striped pyjamas stands there with one shoe in his hand. He looks at you as if you have come about the shoe.
> Take the shoe | nerve 72 | a-4 | a14
+ You promise it by breakfast. He thanks you, and gives you a dollar, and shuts the door.
- He wanted the other one looked at. He says so. He says so quite loudly.
> Walk him back to bed | hands 66 | t1 | a18
+ An arm round the shoulders, a word about draughts. He is snoring before you find the light.
- He does not care to be touched, it turns out, and nor does his wife.
> Keep walking | - 100 | a8 | a8
+ You feel him watching you all the way to the corner. Then a door closes, slowly.
# lift | The lift is coming down | beat=6
The arrow over the lift goes round: five, four, three. It is half past one in the morning, and nobody in this hotel is going anywhere good.
> Jam the gate with a chair | locks 70 | a3 | a12
+ It stops between two and one. Somebody presses the button, politely, for a very long time.
- The chair goes in and the bell comes on. It is a small bell. It has a lot to say.
> Stand by it like staff | nerve 62 | a-3 | a16
+ Two honeymooners get out, and do not see you, or the lobby, or the time.
- It is the assistant manager. He asks which one of you is new.
> Everybody still | feet 76 | t1 | a10 t1
+ It goes past. You breathe out, all of you, in different rooms.
- Somebody's knee cracks. You would not think that a knee could do that.
# contessa | The Contessa | room=O
She is sitting in the manager's chair in the dark, going through his drawers. She is not a Contessa, and you are not the manager, and you both see it at once.
> Offer to look the other way | nerve 74 | a-6 l:contessa | a10
+ "Then we never met," she says. "It will be the best part of my evening." She leaves the drawer open for you.
- She screams, beautifully, like somebody who has practised. Then she stops, and holds out her hand for money.
> Ask what she has found | nerve 60 | g5 | a12
+ An envelope, and she counts you out your half. You have dealt with worse people in better chairs.
- "Nothing," she says, and goes out with it in her sleeve. She does not close the door behind her.
> Lock her in the cupboard | hands 78 | a4 l:contessa_cross | a20
+ It has a coat in it, and a chair. She asks for the brandy as well.
- She bites. You had heard that about her.
# dumbwaiter | The dumb waiter | room=K
There is a dumb waiter from the kitchen up to the strongroom landing. It takes two hundredweight of soup. You are looking at it, and then at whoever is smallest.
> Ride it up | feet 64 | o:VC a2 | x a10
+ It is like being posted. The hatch lets you out behind the strongroom grille, and you slip the bolt from the inside.
- The rope runs. It is only one floor, but it is all of one floor.
> Send the tools up in it | locks 78 | v1 | a9
+ They are waiting at the top like breakfast.
- The bell at the top rings. Of course it has a bell. It is for soup.
> Leave it alone | - 100 | a0 | a0
+ You leave it alone. It creaks at you anyway.
TXT;
