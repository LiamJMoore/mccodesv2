<?php
// The streets of city 1, where the last train stops: offices by day, everything else by night. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | Cold Wharf | Where the tide brings in whatever the river police dropped.
= downtown | The Paper Mile | Four thousand desks. By seven there is nobody at any of them but the cleaners.
= market | Lantern Market | It sells breakfast to people going home and supper to people going out.
= strip | Late Street | The street lamps go off at dawn. Nothing else does.
= yard | The Ropewalk | They made rope here once. They still know what it is for.
= back | The Rents | Six floors, one tap, and somebody awake at every window.

@ olwen | Olwen Pike | woman | Cleans eleven offices, and reads the baskets
@ wilf | Wilf Garrity | conductor | Wakes whoever has slept past the last stop
@ board | Mr Ames | board | Carries a board for whoever is paying
@ pie | Gus Fenner | cart | Pies, all night, no questions answered
@ tuppy | Tuppy | kid | Runs errands, and sells what the errand was

# c1_olwen | What is in the basket | at=downtown,back face=olwen nomem=c1olwen fig=woman
A woman with a mop and a very straight back is standing by the bins with a sheet of paper, holding it at arm's length. "I do the eleventh floor," she says. "They burn the important ones. What does 'liquidate' mean, dear, when it is a company?"
> Tell her | IQ 72 | m0.9 x2 f:c1olwen=told | m0.4 f:c1olwen=told
+ She nods slowly. "Then I had better get my wages Thursday." She gives you what she found in the lift, for the lesson. "Pike," she says. "I am in every night."
- You explain it so well that you frighten both of yourselves. She presses a coin on you and goes to have a word with the cashier.
> Offer to buy the paper | cost:0.3 100 | m1 x1 f:c1olwen=told go:stocks.php
+ You read it under a lamp and sell what it says to a man in braces before the ink is cold. When you look back she is still there, seeing how it is done.
> Carry her buckets up | 100 | m0.6 x2 f:c1olwen=told
+ Eleven floors. She talks the whole way, and by the top you know who is sleeping in his office and why. "Pike," she says. "Knock on the glass."

# c1_olwen2 | Eleven floors up | at=any mem=c1olwen:told face=olwen fig=woman
Olwen Pike raps on a window with a mop handle until you come over. She has eleven waste baskets' worth of torn paper in a pillowcase, and has got as far as the edges. "It is one letter," she says. "I cannot find the corner with the name on."
> Sit down and do the puzzle | IQ 68 | m1.4 x2 f:c1olwen=friend | m0.7 x1 f:c1olwen=friend
+ It takes until four. The name is the landlord's. She holds it up by one corner, like a mouse. "Well," she says, "that is the rent seen to." She splits the first month with you.
- You have made a very good letter, and it is from two different people. She laughs until she has to hold the mop.
> Go up and look in the twelfth basket | agility 62 | m1.7 h4 f:c1olwen=friend | h6 f:c1olwen=friend
+ It had stuck to the bottom. So had a banknote, and you both agree that is a kind of paper too.
- The night porter comes in while you have your head in it. Olwen tells him that you are from the agency, and that you are not very good.
> Tell her to burn it | 100 | m0.6 x2 h-4 f:c1olwen=friend
+ She thinks about that for a while. "You are probably right," she says, and burns it, and does not tell you that she had already read it.

# c1_olwen3 | Olwen says good evening | at=any mem=c1olwen:friend by=dusk,night,dawn face=olwen fig=woman
Olwen Pike is sitting on an upturned bucket with her shoes off. "Fourteenth floor was working late," she says. "Shouting. I gave them a good polish while they did it." She moves up to make room on the bucket next to hers.
> Ask what they were shouting | IQ 66 | m1.2 x1 | x2
+ A figure and a date. She has written both on her wrist. You know a man who would like the figure and another who would like the date.
- It was about whose turn it is to feed the fish.
> Do the last floor for her | labour 72 | m1 x1 | m0.5
+ You find a cuff link, a hatpin and half a sandwich. She lets you keep the cuff link.
- She does it again after you, without a word, and then gives you your half.
> Just sit | 100 | m0.4 x2 h-4
+ The whole of {city} goes by the end of the alley and not one of them looks in. "Lovely, isn't it," says Olwen.

# c1_wilf | Past the last stop | at=back,docks,yard face=wilf fig=conductor
A conductor is lifting a sleeping man down from the last tram by the armpits. There are five more on the kerb already, in a row, with their hats on their laps. "Nobody told them it stops," he says. "It says so on the front. In letters."
> See the richest one home | IQ 66 | m1.2 x1 | m0.3
+ He wakes up on his own doorstep and thinks you are the hotel. You accept a hotel's tip.
- He gives you an address with great confidence. It is the tram depot.
> Go through their pockets before they wake | agility 58 | m1.6 h6 | hp-9 h4
+ Six men who will each believe they spent it. In a way it is a kindness.
- The fifth was not asleep. He was waiting for the sixth to be asleep.
> Help him wake them, one at a time | 100 | m0.6 x1 f:c1wilf=helped
+ "Garrity," he says, over the last hat. "You did not take anything. I was watching for it." He sounds a little disappointed in himself.

# c1_wilf2 | Lost property | at=any mem=c1wilf:helped face=wilf fig=conductor
Wilf Garrity has his arms full: an umbrella, a trombone case, a wooden leg. "Forty years of what they leave behind," he says. "The office wants it burnt by Friday. You were straight with my six. Pick one, and do not tell me what is in it."
> The trombone case | 62 | m1.8 f:c1wilf=done | m0.5 x1 f:c1wilf=done
+ Not a trombone. Wilf turns to look at the river until you have shut it again.
- A trombone. You sell it to a man who is going to regret it, and so are his neighbours.
> The wooden leg | IQ 64 | m1.6 f:c1wilf=done | hp-3 x2 f:c1wilf=done
+ It is hollow, and somebody saved in it. There is a name inside. You find him, and he halves it with you without getting up.
- It is just a leg. You carry it as far as you can bear the looks.
> The umbrella | 100 | m0.6 x2 h-3 f:c1wilf=done
+ It starts to rain. "There you are," says Wilf. "Nobody ever picks that."

# c1_board | Repent, and try the soup | at=strip,downtown face=board fig=board
A tall man is wearing a sandwich board. The front says that the end is near. The back says that Dolan's do a two-course dinner. He is turning round slowly so that everybody gets some of both. "They will not pay for the front," he says. "I do that side for myself."
> Rent him the space for a night | cost:0.4 66 | m1.7 x1 | m0.3
+ You paint "ask me about the third race" on it. By midnight you have been asked by everybody, and you have an answer for every horse.
- It rains. The paint runs, and by nine it says something about the soup that Dolan's are going to be very upset by.
> Walk behind it, out of sight | agility 64 | m1.1 h-6 | h4
+ You are behind the end of the world, going at a steady pace. No policeman has ever looked twice at it. Several people look twice at where their wallet was.
- He turns round for the benefit of a tram, and there you are.
> Buy him the two-course dinner | cost:0.2 100 | x3 m0.5
+ He eats it as if it had been promised to him in scripture, and tells you what he sees all day from between two boards. Some of it is worth more than soup.

# c1_pie | The pie man is being watched | at=market,strip,yard face=pie fig=cart
Gus Fenner sells pies from a cart with a paraffin lamp. Tonight there is a man across the road writing down every pie. "Tax," says Gus, without moving his lips. "Buy one and look like a relation."
> Buy eleven, loudly, on credit | IQ 70 | m1 x1 | m-0.3
+ You are his cousin, his cousin's wife's brother, and a wedding. The man across the road runs out of page. Gus pays you in pie money.
- The taxman asks for the wedding's address. He would like to bring something.
> Knock over the lamp | agility 65 | m1.3 h3 | hp-6 h3
+ In the dark the pencil goes one way, the notebook goes another, and the notebook goes to the bidder. There is only one bidder.
- You are now a man covered in gravy, being written down.
> Eat a pie | 100 | hp6 m0.4 x1
+ It is a good pie. It is the best pie in {city}. He gives you your money back, because relations do not pay.

# c1_tuppy | An errand, slightly used | at=back,docks,market,downtown face=tuppy fig=kid
A child of about ten falls into step with you. "I have got a letter to take to Cold Wharf," says the child, "and I have been paid. I could be paid again. It is not even stuck down properly." The name, when you ask, is Tuppy. The hand stays out.
> Buy a look at the letter | cost:0.3 64 | m1.7 x1 | x1
+ A time, a berth, and "bring the van". You get there with a barrow, and have it away before the van is out of second gear.
- It says "This child will try to sell you this letter." Tuppy has gone, of course, and so has the coin.
> Take the errand off Tuppy's hands | 78 | m0.9 x1 | hp-6
+ The man at the other end tips for speed. Tuppy is sitting on a bollard when you come out and wants a third. You find that you are paying it.
- The man at the other end was expecting somebody smaller and throws a boot.
> Teach Tuppy to seal a letter properly | labour 70 | m0.9 x2 | x1
+ Wax, thread and a hot spoon. Tuppy has a customer for it before you have put down the spoon, and gives you a cut, exactly.
- You burn a thumb. Tuppy shows you how it is really done.
TXT;
