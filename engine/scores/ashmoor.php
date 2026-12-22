<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: Ashmoor Races
level: 15
seat: Fourteen thousand people were wrong today, and paid cash
text: Gold Cup night. The banks are shut until Monday, so the whole day's losing bets sit in the cage behind the counting hall. The horses know nothing about it.
night: 24
trophy: The Ashmoor Cup | Two handles, fourteen pounds of gold, and the names of ninety horses. The engraver left room for yours.
at: H
map:
TTTTTTTTTTTTTTTTHHHHHHHH
TTTTTTTTTTTTTTTTHHHHHHHH
TTTTTTTTTTTTTTTTHHHHHHHH
PPPPPPCCCCCCCCCCCCVVVVVV
PPPPPPCCCCCCCCCCCCVVVVVV
PPPPPPCCCCCCCCCCCCVVVVVV
PPPPPPCCCCCCCCCCCCVVVVVV
YYYYYYYYYYYYYYYYYYYYYYYY
YYYYYYYYYYYYYYYYYYYYYYYY
YYYYYYYYYYYYYYYYYYYYYYYY
SSSSSSWWWWWW....GGGGGGGG
SSSSSSWWWWWW....GGGGGGGG
SSSSSSWWWWWW....GGGGGGGG
SSSSSSWWWWWW....GGGGGGGG
end
room T p Tote hall
room H p Stewards' bar
room P s Press box
room C s Counting hall
room V v The cage
room Y b Paddock
room S b Stables
room W b Weighing room
room G s Gatehouse
doors: TH- TP- TCl HVs CVs CYl PCl PY- SY- WY- SW- GY-
way front T n The turnstiles
way back S w The horse gate
way roof P . Up the winning post
way low W . The storm drain
guard Gateman Orr | GYYWYG | Lost his wages on the third race and is taking it out on the gravel.
guard The stand man | THTPC | Whistles the same six notes. Stops when he is listening.
guard Handler and dog | YSWYPY | The dog is called Duchess. The handler is called whatever the dog wants.
cams: C T
desk: G
vault: V 5 The money cage
loot V cash 4 58 A day of losing bets
loot H metal 1 9 The stewards' silver
loot W paper 1 12 A jockey's notebook, with the results of races not run yet
loot C cash 1 13 The tote's float
loot S curio 1 8 A saddle that once had a king on it
# favourite | The favourite | room=S
Number six, Slow Goodbye. He was meant to win today and he came in ninth. He puts his head over the door and looks at your pockets.
> Give him an apple | feet 78 | a-4 | a12
+ He leans on you. The dog comes round the corner, sees the horse is happy, and goes away again.
- You have no apple. He finds this out, and he tells the other horses.
> Let him out | hands 70 | z a10 l:horse | a20 x
+ He goes across the paddock like something being paid at last. Everybody who has legs goes after him.
- He would rather go through you than round you. He is a big horse.
> Look in his nosebag | nerve 66 | g5 | a8
+ A roll of notes, and it smells of oats. So that is why he came in ninth.
- Oats. He takes it badly.
# clerk | One clerk still counting | room=C
A clerk in a green eyeshade, all alone, with the last tray. He has been forty dollars out since six o'clock, and he will not go home until he finds it.
> Give him forty dollars | nerve 84 | a-10 l:clerk | a8
+ He looks at it. He puts it in the tray. He closes the book, puts on his hat, and says good night to you like a man let out of prison.
- "That is not the same forty dollars," he says. He is right. He would know.
> Count with him | nerve 62 | v1 | t1 a6
+ It was a seven that looked like a one. He is so grateful that he shows you how the cage door sticks.
- You make it fifty-two. He starts again, out loud.
> Tie him to the chair | hands 78 | a4 | a18
+ He goes on counting under his breath. You find that you are doing it too.
- He has a bell under his foot. They all do. You had forgotten that.
# dog | Duchess | room=Y
The dog is sitting on the gravel, right in front of you, with nobody holding the other end of the lead. She has her head on one side.
> Sit, says you | nerve 64 | a-5 | a16
+ She was sitting. But she likes to be asked. She walks you across the paddock as if you were the one on the lead.
- She has been told that by experts.
> Throw something | feet 74 | a-2 | a12
+ It goes a long way. She brings it back, but to him, and he is very confused by it.
- It was a spanner. It lands on a tin roof. Good girl.
> Stand quite still | - 100 | t1 a5 | t1 a5
+ She sniffs you from the shoes up. It takes as long as it takes.
# photograph | The finish camera | beat=8
The photograph machine on the winning post goes off, with a flash like a small war. Somebody has left it on the timer. There is a picture of one of you, by a nose.
> Go up for the plate | feet 66 | a-3 | x a6
+ You bring it down in your coat. It is quite a good likeness.
- The ladder has been there since the first race. Not all of it wants to go on.
> Smash it | hands 88 | a7 | a12
+ Glass, and then quiet. Somewhere the gateman says a word about bookmakers.
- It goes off again. And then, for luck, again.
> Leave it | - 100 | a2 h8 | a2 h8
+ You leave it. It will be on somebody's desk by Monday.
TXT;
