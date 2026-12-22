<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: Greywater Gaol
level: 42
seat: Plenty of people know the way in. Nobody has used it on purpose
text: What the courts take away goes to the evidence store at Greywater: thirty years of other people's best work, labelled and dated. All you have to do is break into a prison. The walls were built to stop the opposite.
night: 22
trophy: The Key to Cell Nine | Cell nine has been empty since it was built. Nobody has ever said who it is being kept for. Now they will have to leave it open.
at: G
map:
....AAAAAA....BBBBBB....
....AAAAAA....BBBBBB....
....AAAAAACCCCBBBBBB....
....AAAAAACCCCBBBBBB....
....AAAAAACCCCBBBBBB....
WWWWWWHHHHHHHHHHHHGGGGGG
WWWWWWHHHHHHHHHHHHGGGGGG
WWWWWWHHHHHHHHHHHHGGGGGG
WWWWWWHHHHHHHHHHHHGGGGGG
WWWWWWHHHHHHHHHHHHGGGGGG
..LLLLLLLNNNNNVVVVVVVV..
..LLLLLLLNNNNNVVVVVVVV..
..LLLLLLLNNNNNVVVVVVVV..
..LLLLLLLNNNNNVVVVVVVV..
end
room A p A wing
room B p B wing
room C p Chapel
room W b Workshop
room H p The Hub
room G s Governor
room L b Laundry
room N p Lodge
room V v Evidence
doors: AHl BHl CH- ACl BCl WHl GHl LH- NHl VHs NVs LNl LW- GVs
way front N s The gate lodge
way back L w The laundry van
way roof B . Over the wing roof
way low W . Fenwick's old tunnel
guard The chief officer | HCHN | Stands in the middle, where he can see down all of it.
guard The A wing officer | AHAAC | Reads the men their letters. Leaves bits out, to be kind.
guard The B wing officer | BHGHB | Bangs every door with his stick, to hear if it is still a door.
guard The laundry officer | LWHL | Would rather be anywhere. Has asked.
cams: H N
desk: N
vault: V 6 The evidence store
loot V cash 3 44 Bank money, tied up with string and labels
loot V stone 1 15 Exhibit 40, which was never found
loot G cash 1 12 The governor's retirement
loot W curio 1 9 A ship in a bottle, by a man with ninety years
loot C metal 1 9 The chapel plate
loot L paper 1 11 A sheet with every name in the place, and a price
# lifer | "Evening" | room=A
"Evening," says a voice from behind a door. "You are going the wrong way." An old man, sitting on his bunk with his hands folded. He has been in here since before you were born. He does not ask to be let out.
> Ask him the right way | nerve 80 | a-8 l:lifer | a8
+ He tells you. He knows it by the sound of the feet. "Turn left at the cough," he says.
- He tells you. He tells you about 1911 as well, and he will not be hurried.
> Offer him the door | locks 70 | l:lifer a4 | a12
+ It swings open. He looks at it for some time. "Pull it to, would you?" he says. "There is a draught."
- The lock is louder than it was in 1911.
> Put a finger to your lips | - 100 | a2 | a2
+ He puts one to his. He is enjoying himself.
# chaplain | The chaplain is up | room=C
The chaplain is practising a sermon, to forty empty chairs. It is about thieves. He sees you, and he does not stop, but he does slow down.
> Sit, and hear it out | nerve 78 | t1 a-9 | t1 a8
+ It is a good sermon. At the end he turns his back, and is a long time over the candles.
- He stops at the part about the left-hand thief. He wants to know what you think.
> Ask for sanctuary | nerve 58 | z | a16
+ He looks at the chief officer's lamp, coming. "He may wait," says the chaplain, and goes to have a word with him about his soul.
- "Not since 1623," he says, sadly.
> Say amen and go | - 100 | a5 | a5
+ "Amen," you say. It echoes. All down the wing, in the dark, men say it after you.
# whistle | Somebody has whistled | beat=8
One whistle, from the top of B wing. Then another, from A. It is not the officers. It is the men, all of them, a cell at a time. They know that you are in. They think it is the best thing that has ever happened.
> Use the noise | hands 74 | v2 a3 | a14
+ You could drop a piano. You more or less do.
- It stops all at once, as if they were waiting to hear you.
> Shout for quiet, like an officer | nerve 66 | a-8 | a15
+ "SETTLE DOWN," you say. And they do. It is a little frightening, how well you did that.
- Nine hundred men laugh at you.
> Wave | - 100 | a8 l:prison | a8
+ You wave. There is a cheer. It goes round the wings and out over the wall, and the chief officer starts to run.
# file | Your own file | room=V
The shelves go by the alphabet. You were not going to look. It is thinner than you had hoped. There is a photograph in it, and a note in red ink, and it is not wrong.
> Take it | nerve 76 | h-15 | a9 h-8
+ You put it inside your shirt. The shelf closes up behind it, as if there had never been anybody there.
- There is a thread tied to it. You are not the first to have looked himself up.
> Swap it with somebody else's | locks 74 | h-20 l:file | a10
+ From tonight a deputy commissioner called Harold Pike is wanted for everything you have ever done.
- The labels will not stick. You are standing in a gaol, licking an envelope.
> Leave it. Work | - 100 | v1 | v1
+ You leave it where it is. You know what it says.
TXT;
