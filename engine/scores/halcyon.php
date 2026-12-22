<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: The Halcyon Club
level: 34
seat: Members, their guests, and their guests' money
text: Mr. Lisle has never been robbed. He tells people so, in a quiet voice, and they go home and tell other people. The house always wins, and then it puts it all in one room.
night: 22
trophy: The Honest Wheel | There was only ever one roulette wheel in the Halcyon that was not crooked. Mr. Lisle kept it locked up, so that nobody could use it by mistake.
at: O
map:
TTTTTTTTTTTTKKKKKK......
TTTTTTTTTTTTKKKKKK......
TTTTTTTTTTTTKKKKKK......
TTTTTTTTTTTTKKKKKK......
SSSSSSSSSSSSSCCCCC......
SSSSSSSSSSSSSCCCCC......
SSSSSSSSSSSSSCCCCC......
SSSSSSSSSSSSSHHHHHHHHHHH
SSSSSSSSSSSSSHHHHHHHHHHH
SSSSSSSSSSSSSHHHHHHHHHHH
BBBBBBEEEEEEEVVVVVVOOOOO
BBBBBBEEEEEEEVVVVVVOOOOO
BBBBBBEEEEEEEVVVVVVOOOOO
BBBBBBEEEEEEEVVVVVVOOOOO
end
room T p Terrace
room K b Kitchens
room S p Salon
room C s The bank
room H p Hall
room B p Baccarat
room E s The Eye
room V v Vault
room O s Mr. Lisle
doors: TS- TK- KCl SCl SH- CHl HOl HVs OVs SEl SB- BEl EVs
way front H e The front steps
way back K e The fish door
way roof T . Down from the terrace roof
way low E . The lift shaft
guard The floor man | SBSTSH | Smiles with his mouth. Remembers every face that ever lost.
guard Mr. Lisle | OHCHO | Walks his own rounds. Does not trust anyone he pays.
guard The man in the Eye | EEESE | Watches the glass. Now and then goes out to see if it is true.
guard The kitchen boy | KTKKCK | Not a guard. But he shouts.
cams: S H
desk: E
vault: V 6 The vault
loot V cash 4 52 The house's winnings
loot C cash 1 14 The night's bank
loot O paper 1 13 The book of who owes what
loot B stone 1 11 Earrings, left as a stake
loot T picture 1 10 A Venus Mr. Lisle does not know is good
# gambler | The last man in | room=S
One player is still at the table, with no dealer. He is dealing to himself, and he is losing. He pushes a chair out for you with his foot. "One hand," he says, "or I shall make a scene."
> Play it | nerve 60 | g6 | a10 t1
+ You win. He is delighted. He has been waiting all night to see somebody do it.
- He wins, and tells the whole room so. The room is empty, but it has ears.
> Deal him the winner | locks 72 | a-6 l:gambler | a12
+ You were always good with your fingers. He looks at his cards for a long time, gets up, and goes home a happy man.
- "That one came from the bottom," he says, with great interest.
> Take his chair away | hands 80 | a5 | a18
+ He sits on the carpet. He seems to find it very peaceful.
- He makes a scene. He was right, he is good at it.
# mirror | The wrong side of the glass | room=E
From in here you can see the whole club, through the backs of the mirrors. You can see your own people. You can see how they walk. It is dreadful. You can also see a red telephone, and it is lit.
> Answer it | nerve 64 | a-10 | a16
+ "All quiet?" says Mr. Lisle. "All quiet," you say. "You sound better," he says.
- "Who won the fourth race?" says Mr. Lisle. It seems that is what they always say.
> Pull the film | locks 80 | c a-2 | a9
+ Yards and yards of it, down over your shoes. Tonight never happened. Nor did Thursday.
- It snaps, and the reel goes round and round, clapping.
> Take it off the hook | - 100 | a5 | a5
+ It makes a small noise, like a wasp in a glass. You put a cushion on it.
# chef | The night kitchen | room=K
The chef is alone, making a sauce. It has reached the point where it cannot be left. She looks at you, and at the sauce, and she makes up her mind. "Stir," she says.
> Stir | hands 72 | a-5 t1 | a12
+ You stir. She goes and finds the boy, and sends him out for lemons. "There," she says. "Now you may go."
- It catches. You have never been so frightened of anybody in your life.
> Say it needs salt | nerve 48 | z l:chef | a20 x
+ She tastes it. There is a long silence. She takes the floor man a bowl herself, to ask him, and he will be some time.
- It did not need salt.
> Go round behind her | feet 76 | a0 | a10
+ She does not turn her head. "I can see you in the pan," she says. But she does not call out.
- There are ninety copper pots on that wall. There were.
# lisle | Mr. Lisle stops | room=H
He has stopped at the far end of the hall, with his back to you. He is looking at a picture of himself. "I always know," he says, to it, or to you, "when there is one more person in the house than there should be."
> Say nothing | nerve 66 | a-4 | a17
+ He straightens the frame. He goes on. You find that you have stopped breathing, and you start again.
- "Ah," he says.
> Turn out the lights | locks 70 | t1 a3 | a15
+ In the dark he laughs, once. When they come on again you are not there, and he is not quite sure.
- It is the other switch. That one is the fountain.
> Tell him he is right | nerve 45 | z a-6 | a24
+ "The kitchen boy has let his brother in," you say. He thanks you. He goes off to see about it with a small, pleased smile.
- He turns round. He does not look at your face. He looks at your shoes, and he knows what you do, and who for, and how much you paid for them.
TXT;
