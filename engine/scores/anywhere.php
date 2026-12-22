<?php
// LMCodes: Things that can go wrong on any big score, whoever's place it is. Written as in the place files: see engine/mods/ScorePlaces.php.
return <<<'TXT'
# lamp | The lamp goes | beat=4
Your lamp dies. There is that smell, and then there is only the dark, and somebody breathing, and you work out that it is you.
> Go on by touch | feet 68 | a-1 | x a5
+ You have looked at the plan so long that you can see it better with the light off.
- There was a step. It was on the plan.
> Mend it | locks 78 | t1 | t1 a6
+ A bit of silver paper, and a thumbnail. Let there be light, a small one.
- It comes on. So does the one in the corridor, and you did not touch that.
> Strike a match | - 100 | a5 | a5
+ It lasts eleven seconds. You see a great deal in them. So might anyone.
# phone | It rings | beat=5
A telephone starts to ring in the next room. In the daytime you would not have noticed. Now it sounds like a fire engine with something on its mind.
> Answer it | nerve 66 | a-6 | a12
+ "Wrong number," you say. "Oh," says a voice. "Sorry. It is late, is it not?" You say that it is.
- "Who is that?" You say who you are not. It takes them no time at all to get the rest.
> Cut the cord | locks 80 | a2 | a9
+ It stops in the middle of a ring, and the silence has a hole in it.
- You have cut the lamp. It is still ringing.
> Let it ring | - 100 | a7 | a7
+ Nine rings. Ten. Somebody somewhere swears, and puts a slipper on. Then it stops.
# cleaner | A woman with a mop | beat=6
She comes round the corner with a bucket. She looks at you, and then at your boots, and then at the floor that she has just done.
> Take your boots off | nerve 84 | a-6 l:cleaner | a7
+ She nods. She has worked here for thirty years, and you are the first one who ever did.
- There is a hole in your sock. It does not help your standing at all.
> Pay her to go home early | - 100 | a-2 f1 | a-2 f1
+ She counts it. She puts the mop into your hands, and she goes to get her hat.
> Hide behind the door | feet 72 | a0 | a11
+ She mops right up to the door, and round it, and on down the corridor. She was humming. She knew.
- She needs to do behind the door.
# cough | Somebody has a cold | beat=7
It starts as a tickle. One of you has been fighting it since the street. You can see it coming from three rooms away, like a train.
> A hand over the face | hands 74 | a1 | a11
+ It goes off inside, like a boiler. Eyes water. Nothing else does.
- It comes out at the ears. They must have heard that in church.
> Do it on the hour | nerve 66 | a-1 | a10
+ You hold on, and hold on. Somewhere a clock strikes, and under it, four sneezes, in time.
- That clock is slow.
> Sneeze, and move | feet 80 | t1 a3 | t1 a9
+ It is not where you made the noise that matters. It is where you are when they come to look.
- You move the wrong way.
# drunk | A drunk at the window | beat=8
There is a face pressed against the glass. A man in evening dress, one sleeve torn. He knocks. He holds up a bottle and two glasses. He has come to the wrong house, and he is so pleased to see you.
> Let him in, let him sleep | hands 82 | t1 a-2 | t1 a8
+ He is asleep before he hits the chair. You put his hat over his face. Now it looks as though somebody belongs here.
- He sings. He does all the parts.
> Point to next door | nerve 74 | a-2 | a10
+ He bows, and goes next door, and you hear them not being pleased to see him. It keeps them busy.
- He wants to know next door to WHAT.
> Draw the curtain | - 100 | a5 | a5
+ He knocks for a while. Then he sings to the curtain. Then he tells it about Marjorie.
# coldfeet | Somebody wants to go home | beat=9
One of you has stopped. "I have a bad feeling," they say. They have had it since the stairs. It is the sort of thing that goes round a crew like measles.
> Tell them a joke | nerve 72 | a-5 | a6 t1
+ It is not a good joke. It is the worst one you know. But the shoulders come down.
- They have heard it. They tell you the end.
> Tell them their share | nerve 80 | v1 | a5
+ You say a number. They look at the wall for a moment, and then they go through it.
- "And what does a funeral cost?" they say.
> Let them stand a minute | - 100 | t1 | t1
+ Nobody says anything. You all listen to the building. It has a bad feeling as well.
# rival | Another crew | beat=10
You come round a corner, and there are two men there with a bag, and masks on, and one of them is holding your plan. The same plan. The one you paid for. Nobody moves.
> Split the building with them | nerve 64 | a-3 l:rivals | a12
+ You take the inside. They take the silver. You shake hands on it, all of you, in gloves.
- "We were here first," says one of them, and you find that you are having an argument in whispers, and then not in whispers.
> Send them off | hands 60 | g4 a4 l:rivals_cross | x a10
+ They go. They leave the bag. You will be hearing about it.
- There were three of them.
> Leave them to it, and hurry | - 100 | a7 | a7
+ You go round. Behind you, somebody drops something heavy, on somebody.
# painting | A door that is not on the plan | beat=5
You lean on a panel, and it gives. There is a passage behind it, full of dust, and one line of footprints. They go in. They do not come out.
> Follow them | nerve 70 | v1 a-2 | t2 a4
+ It comes out behind the vault. There is a man's hat on the floor, on its own. You step over it.
- It goes down, and round, and up, and it comes out where you started. You have lost half an hour and somebody's hat.
> Shut it quietly | - 100 | a1 | a1
+ You shut it. All night long you know which wall it is.
> Listen first | feet 78 | a-4 | a6
+ You can hear every room in the place down it, like a shell. You know where they all are, just for a minute.
- Something listens back.
TXT;
