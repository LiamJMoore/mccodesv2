<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: The Old Mint
level: 27
seat: They make it on Tuesdays
text: Four walls round a yard, and in the yard nothing at all, so that they can see you cross it. The notes made this week have not been counted yet. So far as anyone can prove, they do not exist.
night: 23
trophy: The Nine Dollar Plate | Engraved by a man who had been told to stop. Perfect in every way, but one.
at: A
map:
GGGGGGFFFFFFFFFFFFFSSSSS
GGGGGGFFFFFFFFFFFFFSSSSS
GGGGGGFFFFFFFFFFFFFSSSSS
GGGGGGFFFFFFFFFFFFFSSSSS
RRRRRRYYYYYYYYYYYYYPPPPP
RRRRRRYYYYYYYYYYYYYPPPPP
RRRRRRYYYYYYYYYYYYYPPPPP
RRRRRRYYYYYYYYYYYYYPPPPP
RRRRRRYYYYYYYYYYYYYPPPPP
OOOOOOOAAAAAAAAVVVVVVVVV
OOOOOOOAAAAAAAAVVVVVVVVV
OOOOOOOAAAAAAAAVVVVVVVVV
OOOOOOOAAAAAAAAVVVVVVVVV
OOOOOOOAAAAAAAAVVVVVVVVV
end
room G p Gatehouse
room F b Foundry
room S b Stores
room R s Rolling room
room Y p Yard
room P s Press hall
room O p Offices
room A s Assay room
room V v Note vault
doors: GF- FS- GRl RYl FY- SPl PYl RO- OYl AYl OAl AVs PVs
way front G w The gatehouse
way back S e The coal lorry's gate
way roof F . The foundry chimney
way low O . The culvert
guard The sergeant | GFYFGR | Counts his men, his keys and his steps. All three come out right.
guard The assay watch | AORYA | Weighs things in his hand without knowing that he does it.
guard The press man | PSFYP | Deaf from the machines. Feels you through the floor.
cams: Y A
desk: G
vault: V 5 The note vault
loot V cash 4 56 Notes with no numbers on yet
loot A metal 1 12 Assay gold, in little cups
loot P paper 1 11 A sheet of tens, uncut
loot O cash 1 11 Wages for four hundred men
loot S metal 1 10 A sack of blanks, waiting to be something
# furnace | The furnace is lit | room=F
There should be nobody in the foundry. There is a fire in the furnace and a queue of old notes beside it, tied up in bricks, waiting to be burned. The man who burns them has gone for his supper.
> Take his place | nerve 68 | g6 | a13
+ You shovel. A guard says good evening. Some of it goes into the fire, and some of it does not.
- "Where is Walter?" There is no good answer to where Walter is.
> Shut the damper | locks 72 | z a3 | x a8
+ The smoke goes down into the guardroom, instead of up. They all go outside to cough.
- It comes out at you like a dog from under a table.
> Leave it burning | - 100 | a2 | a2
+ You go past with your collar up. It is the warmest you have been all week.
# yard | Forty paces | room=Y
You are halfway across the yard when the lamp on the gatehouse roof comes on. It has not worked for a year. Somebody has finally mended it, tonight.
> Run | feet 62 | a-2 | a16
+ Twenty paces, eighteen of them in the light. It is a matter of which eighteen.
- Your own shadow gets there before you do. It is thirty feet high.
> Salute it | nerve 66 | a-4 | a14
+ You face the light, and salute it. After a moment, up there behind it, somebody salutes back.
- He salutes. And then he counts.
> Go flat, and wait | - 100 | t2 | t2
+ The stones are wet. The lamp goes over you, and back, and over. After a long time it goes out.
# forger | A very good ten | room=P
There is a workbench behind the presses with a green lamp, and a man at it, engraving. He looks up. "I am not supposed to be here either," he says. "I only come in to do it properly."
> Ask to see | nerve 72 | g5 l:forger | a9
+ He shows you what they get wrong. He gives you a few of his, which are better than theirs.
- Nobody has ever asked before. He talks for some time. He gets louder as he goes.
> Tell him to go home | nerve 80 | a-3 | a11
+ "One more line," he says. Then he turns off his lamp, and he goes home through a wall you had not noticed.
- "This IS my home," he says.
> Take his light | hands 82 | a3 v1 | a13
+ A good strong lamp on a bracket. It is just what you need for the vault.
- It was wired to something. In here everything is wired to something.
# scales | The floor weighs you | room=A
The assay room has a brass floor. You read the plate on the wall, too late: it weighs whoever comes in, and it weighs them again when they go out.
> Leave your coat and boots | nerve 74 | t1 a-2 | a15
+ You leave behind eleven pounds of clothes, to take away eleven pounds of gold. You go out in your socks.
- You are four ounces over. It must be the ideas.
> Step where the brass is worn | feet 64 | a-3 | a14
+ Forty years of clever clerks have made a path. You follow it.
- It is worn because that is where they all got caught.
> Break the needle | locks 78 | a5 | a14
+ It will now say, for ever, that nobody has ever left.
- It goes right round and starts again. There is a bell on it for that.
TXT;
