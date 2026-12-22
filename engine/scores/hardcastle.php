<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: Hardcastle & Daughters
level: 50
seat: A tall house, a brass plate, and no sign that says bank
text: You cannot open an account at Hardcastle's. Your grandmother opened one, or she did not. Three sisters live over the shop. The vault is under it, cut into the rock, and older than the street. This drawing is the house from the side.
night: 22
trophy: The Black Ledger | Three hundred years of what the best families owe. It is written in a hand so small, and so neat, that you can hear it being disappointed.
at: P
map:
....MMMMMMMMQQQQQQQQ....
....MMMMMMMMQQQQQQQQ....
....MMMMMMMMQQQQQQQQ....
....DDDDDDDDSSSSPPPPPP..
....DDDDDDDDSSSSPPPPPP..
....DDDDDDDDSSSSPPPPPP..
..GGGGGGGGGGSSSSTTTTTT..
..GGGGGGGGGGSSSSTTTTTT..
..GGGGGGGGGGSSSSTTTTTT..
..KKKKKKKKKKSSSSWWWWWW..
..KKKKKKKKKKSSSSWWWWWW..
VVVVVVVVVVVVAAAAAAAAAAAA
VVVVVVVVVVVVAAAAAAAAAAAA
VVVVVVVVVVVVAAAAAAAAAAAA
end
room M b Attic
room Q p Library
room D p Dining room
room S p Stairs
room P s Partners
room G p Banking hall
room T s Deeds
room K b Kitchen
room W b Wine
room A s Undercroft
room V v The rock
doors: MQ- MDl QS- DS- SPl GS- STl KS- SWl WAl SAs AVs KVs
way front G w The brass plate
way back K w The area steps
way roof M . Over the slates
way low A . The river stairs
guard Crale, the butler | GSDSKS | Forty years in the family. Carries a lamp, and a poker, and a grudge.
guard The eldest Miss Hardcastle | QSPSQM | Sleeps badly. Counts, instead of sheep, money.
guard The man in the undercroft | AWSA | Nobody has been down to tell him the war is over.
cams: S A
desk: P
vault: V 6 The door in the rock
loot V cash 2 32 Bearer bonds in a hatbox
loot V metal 2 24 Bars, stamped with a crown nobody uses now
loot T paper 1 13 The deeds to half the harbour
loot D stone 1 12 The good diamonds, in the sugar bowl
loot Q picture 1 9 A great-aunt, by somebody important
loot W curio 1 10 Six bottles that were laid down for a coronation
# youngest | The youngest | room=D
The youngest Miss Hardcastle is fifty-one. She is under the dining table with a torch, a novel and half a cake. "Oh, good," she says. "Are you robbers? I have been hoping for robbers."
> Say yes | nerve 74 | a-9 l:youngest | a10
+ She tells you which stair to miss. She asks if you need anyone. She would not want paying.
- She is thrilled. She goes to wake the others, so that they do not miss it.
> Say no, the gas | nerve 66 | a-3 | a13
+ "Oh," she says, and goes back to her book. You have never felt so sorry for anybody.
- "We have not got gas," she says, with her eyes shining.
> Have some cake | - 100 | t1 a-4 | t1 a-4
+ It is seed cake. You sit under there for ten minutes. She reads you a bit.
# stair | The ninth stair | room=S
There is a stair in this house that squeaks. There is always one. The butler knows which it is, and so do the sisters, and you have just stood on it.
> Do not take your foot off | feet 70 | t1 | t1 a14
+ You stand there like a heron. Doors open. Doors close. You step off it at last, a hair at a time.
- You get cramp. Nobody has ever got cramp quietly.
> Miaow | nerve 52 | a-6 | a17
+ "That blasted cat," says somebody. There is no cat. There has never been a cat. But there will be a saucer out tomorrow.
- "We have not had a cat," says a voice, "since Father."
> Run up the rest | feet 82 | a7 | a15
+ Four at a time. If you are quick enough it is only one noise.
- You find the other one that squeaks.
# undercroft | The man who was not told | room=A
He has a helmet, a rifle older than he is, and a chair facing the river door. "Password," he says. He is ninety if he is a day. He has not had a visitor since the Armistice. The first one.
> Tell him it is over | nerve 78 | z a-5 l:sentry | a10
+ He thinks about it. "Did we win?" he says. You say that you did. He puts down the rifle, and asks if he may go up now.
- "That is exactly what they would say," he says, and he works the bolt.
> Say the password | nerve 50 | v2 | a14
+ You say "Victoria". It is not a bad guess, for a password. He salutes, and he tells you the trick of the door.
- "That was Tuesday's," he says.
> Relieve him | nerve 68 | z a3 | a12
+ You tap the chair. You say "I have the watch." He goes off up the stairs on legs like string. He has waited so long to hear that.
- He wants it in writing.
# sums | It does not add up | room=P
The middle sister has gone to bed and left the books open, with a line ruled under a column, and under the line, a question mark. You see it at once. There is a nought missing. It has been missing since 1887.
> Write it in | nerve 72 | a-6 l:sums | a8
+ One small round nought. Somewhere above you, in her sleep, somebody turns over and sighs.
- The pen blots. You have made it a nine.
> Take the page | locks 84 | g6 | a10
+ There are people who would pay for that nought. There are people who would pay more for it to stay missing.
- It is sewn in. So is the bell.
> Shut the book | - 100 | a1 | a1
+ It closes with a small sound, like somebody saying "well".
TXT;
