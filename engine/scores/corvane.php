<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: The Corvane Museum
level: 10
seat: Everything in it was stolen once already
text: Lord Corvane brought home whatever was not nailed down, and then went back for the nails. The best of it is not on show. It is behind the rotunda, in the dark, being good for it.
night: 24
trophy: Woman Not Looking | The most famous picture in the city. She has her back to you. Nobody has ever found out what she is looking at.
at: V
map:
GGGGGGGEEEEEEEEEENNNNNNN
GGGGGGGEEEEEEEEEENNNNNNN
GGGGGGGEEEEEEEEEENNNNNNN
GGGGGGGEEEEEEEEEENNNNNNN
WWWWWRRRRRRRRRRRRRRVVVVV
WWWWWRRRRRRRRRRRRRRVVVVV
WWWWWRRRRRRRRRRRRRRVVVVV
WWWWWRRRRRRRRRRRRRRVVVVV
WWWWWRRRRRRRRRRRRRRVVVVV
FFFFFFFFLLLLLLLLUUUUUUUU
FFFFFFFFLLLLLLLLUUUUUUUU
FFFFFFFFLLLLLLLLUUUUUUUU
FFFFFFFFLLLLLLLLUUUUUUUU
FFFFFFFFLLLLLLLLUUUUUUUU
end
room G p Hall of Kings
room E p Long Gallery
room N p The Whale
room W b Workshop
room R p Rotunda
room V v Store
room F s Curator
room L p Entrance
room U s Watch room
doors: GE- EN- GWl ER- WRl RVs NVs WFl FRl LR- UR- LUl FLl
way front L s The great doors
way back W w The delivery door
way roof E . The gallery skylight
way low F . The heating tunnel
guard Old Pim | LRENERLU | Has been round it eleven thousand times. Could do it blind, and nearly does.
guard The new man | EGERRFR | First week. Jumps at the bears.
cams: E R
desk: U
vault: V 4 The picture store
loot V picture 2 34 Four small Dutchmen, unframed
loot V cash 1 18 The patrons' fund, in an urn
loot G metal 2 18 A king's gold, off the king
loot N curio 1 9 A narwhal's horn, labelled unicorn
loot F paper 1 13 The curator's letters to a dealer
loot E picture 1 8 A saint with a very good frame
# whale | Under the whale | room=N
Eighty feet of bone, hung on wire. In the dark it looks like it is about to say something. The new man's lamp is coming along the ribs.
> Up into the ribs | feet 68 | a-3 | x a8
+ He walks right through beneath you, telling the whale about his mother.
- You are not the first thing to fall off that whale. You are the heaviest.
> Stand among the bears | nerve 70 | a-3 | a15
+ Arms up, teeth out. He says good night to every one of you by name.
- He counts the bears. It is what he does to stay calm.
> Back the way you came | - 100 | t1 a3 | t1 a3
+ You wait behind an elk until your feet go to sleep.
# restorer | A light in the workshop | room=W
The restorer never went home. She has a brush in her hand and a Woman Not Looking on the easel. There is another Woman Not Looking against the wall. They are both very good.
> Ask which is which | nerve 66 | g6 l:restorer | a10
+ "I have honestly forgotten," she says. She gives you an envelope to forget as well.
- "They are both real," she says, too loudly, and reaches for the telephone.
> Say you have come for the frame | nerve 76 | a-2 | a12
+ She helps you to carry it. She has been waiting for somebody since March.
- She made that frame. She tells you how. It takes a while and it carries.
> Take the lamp away | hands 80 | a5 | a14
+ In the dark she sits quite still, the way you would for a painter.
- Turpentine burns very prettily, for about four seconds.
# mummy | It moved | room=G
You are nearly past the third king when his lid slides an inch. There is a boy in there, about nine. He was left behind by a school on Tuesday, and he has been having a wonderful time.
> Give him a job | nerve 74 | a-8 | a12
+ He knows when the watch changes, where the biscuits are, and which floorboard to miss. He wants to be paid in biscuits.
- He would like to do the whistle now. He can do a really loud one.
> Send him home with cab fare | - 100 | a4 l:boy | a4
+ He shakes your hand. He walks out of the great doors as if he owned them.
> Shut the lid | hands 90 | t1 | a10
+ "All right," says the coffin.
- He holds the lid. He is stronger than he looks, and he is laughing.
# pendulum | The rotunda clock | room=R
A pendulum hangs down the middle of the rotunda, knocking over a peg every ten minutes to prove that the world goes round. Somebody has run a wire from the next peg to the wall.
> Hold the pendulum | feet 70 | a-2 | a18
+ For one minute, in one room, the world stops going round. You put it back a little late.
- It weighs as much as you do, and it has been doing this for longer.
> Cut the wire | locks 74 | c a2 | a16
+ It ran to the cameras as well. Somebody was saving money.
- It was not that wire. It was a wire very like that one.
> Move the peg | nerve 82 | t1 | a14
+ You move one small peg, and lie down flat on the marble until your heart does the same.
- It rolls. Marble is a wonderful floor for a thing to roll on.
TXT;
