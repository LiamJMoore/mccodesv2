<?php
// The Fourth Column, chapter 4. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 4 | Night Shift | Cinderford | city=4 level=14 act=1 thing=type
is: Eleven people in a factory town have each been asked for something small. Added up, it is a fire.

# start | pic=foundry who=ida
You can taste Cinderford from the train. Everything here makes something, and what is left over goes into the air.

Between a wire works and a place that casts church bells stands Grice and Company, Fine Printing. It does wedding invitations. It does labels for jam. In a back room, on a small flat press that is always warm, it does grey cards.

It is not doing anything this week. There are two hundred people sitting on the pavement outside, on boxes, with their arms folded.

"Printers, bindery, foundry, dray," says the woman on the tallest box. "Eleven hours for ten hours' money, and a fellow lost a thumb. Are you buying or are you selling?" She has a pencil in her hair and another behind her ear. Ida Marsh is steward of this strike, and the reason nobody has thrown anything yet. She has looked at everybody's hands to make sure.

You have the cards from the Saltgate bag for this town. There are eleven. In the station buffet Finch laid them out between the sugar and the salt, and stopped talking.
> Read the eleven cards again -> eleven :: Two hundred people were on strike at Cinderford, sitting down, very quietly, with a woman named Ida Marsh counting their hands.

# eleven | pic=cards who=finch
| Mr. B. The fire bucket on the second landing. Let it be empty.
| Mrs. O. Leave the lamp oil where it can be found.
| Constable T. Walk your beat the other way about, Saturday.
| Mr. L. Marsh. The pay office key, on the usual nail.

Eleven cards. A bucket, a lamp, a hose coupling, a key. A telephone that will be out of order. A carter who will leave his dray across the end of the road. No single one of them would trouble your sleep.

"Saturday," says Finch. "The pay office. It'll go up like a, it'll go up." He pushes his cup away. "And who was sitting outside with a grievance? They'll hang it on the strike. There's the strike gone, and the union, and her."

He taps the last card with one finger. L. Marsh is Ida's brother Lennie. He is minding the brazier at the gate, and has just given somebody his gloves.
> Tell Ida everything, Lennie included -> toldida ; ida=told ; mercy+1 :: You told Ida Marsh about the fire, and about her brother. She thanked you for the first and looked at you for a while about the second.
> Tell Ida about the fire, and keep Lennie's name out of it -> liedida ; ida=lied :: You told Ida Marsh about the fire. You did not tell her one of the eleven was her brother, and you were not certain which of them you were being kind to.
> Say nothing. A fire would cover you while you go for the press -> cold ; ida=silent :: You knew about the fire at Cinderford on the Wednesday. You told nobody until it was in the newspapers.

# toldida | pic=foundry who=ida
She reads Lennie's card twice, and then folds it into a very small square.

"He was sixteen," she says. "He took some copper. I put it back. I thought I was the only one who knew." She looks across at him. He is showing a child how to toast bread on a wire. "Do you know the worst of it? If they'd asked him to burn the place down he'd have come straight to me. But a key on a nail. He'll have thought, where's the harm."

She gets down off the box.

"Right," says Ida Marsh. "Saturday, then. I've two hundred people with nothing to do. And I want that press out of there before anybody can say there never was one. It weighs as much as a horse. Have you got anything with wheels?"
> Bring a car from your lock-up and shift the press -> saturday ; need=car:1 ; lend=car:1 ; have=car :: You brought a car of your own to Cinderford and got a printing press into the back of it. The springs have never forgiven you.
> Borrow a dray, and pay for the horse -> saturday ; need=cash:60 ; give=cash:60 ; have=dray :: You hired a dray in Cinderford at a price that assumed you had no choice. The horse was called Duchess.

# liedida | pic=foundry who=ida
"Ten people," says Ida. She has counted the cards in your hand. She counts everything. "You said there were ten of them."

"Ten," you say.

"Funny number. You'd think they'd have wanted the pay office key." She waits. It is a good wait, with a door left open in it, and you do not go through. "All right," says Ida Marsh. "Saturday. We'll want buckets, and I want that press out of there before anybody can say it was never there. It weighs as much as a horse. Have you anything with wheels?"
> Bring a car from your lock-up and shift the press -> saturday ; need=car:1 ; lend=car:1 ; have=car :: You brought a car of your own to Cinderford and got a printing press into the back of it. The springs have never forgiven you.
> Borrow a dray, and pay for the horse -> saturday ; need=cash:60 ; give=cash:60 ; have=dray :: You hired a dray in Cinderford at a price that assumed you had no choice. The horse was called Duchess.

# cold | pic=foundry who=finch
Finch does not say anything. He puts the cards back in order, squares the edges, and does not say it a second time either.

On Friday he tells you he has a cough. On Saturday he is not at the station. You go up to Cinderford alone, with a crowbar, and you stand in the shadow of the bell foundry, and you wait for a thing you could have stopped.
> Wait for Saturday -> saturday ; need=gym:20|crimes:12 :: You went up to Cinderford by yourself. Finch had a cough.

# saturday | pic=fire who=grice
It starts at a quarter to midnight, exactly where the cards said it would. It is quite a small fire. It has been so well looked after.

[ida=told] But there are forty people on the second landing with full buckets. A constable who has walked his beat the usual way round finds that the telephone works. Lennie Marsh is sitting on the pay office step with the key in his fist, crying like a boy, and Ida has her arm round his neck. It might be a hug. It might be to stop him going in.

[ida=lied] There are forty people on the stairs with buckets, and it should be enough. But the pay office door is standing open, with a key in it, and the draught goes through that door like a train. Somebody left it. Ida looks at the key, and then for a moment she looks at you.

[ida=silent] The bucket on the second landing is empty. The hose will not couple. The telephone is out of order. It all goes off as beautifully as clockwork, and the pavement is full of people running the wrong way, in the direction of the thing they are about to be blamed for.

The back room is at the end of the passage. Through the smoke you can see the press. Bolted to the wall beside it is an iron cupboard with a slot in the door, where the orders come in.

And a big man in a scorched waistcoat is in the way. Foreman Grice has been told that there are thieves in the building. For once somebody has told him the truth.
? force 2 > Go through Foreman Grice -> press ; press=took ; beat_grice=yes :: You went through Foreman Grice, who was brave and entirely in the wrong. // smoke ; press=lost ; hosp=6 :: Foreman Grice hit you with a length of pipe. In fairness he thought you were the fire.
? nerve 2 > Take the roof beam on your shoulder and get him out first -> press ; press=took ; grice=saved ; mercy+1 :: A beam came down on Foreman Grice, and you held it up while he crawled. Then he took the other end of the press. // smoke ; press=lost ; grice=saved ; mercy+1 ; hosp=5 :: You got Foreman Grice out from under a beam, and there was no going back in after that.
[ida=silent] > Leave the press. Go and unhook the buckets -> smoke ; press=lost ; ida=late ; mercy+1 :: You had come for the press. In the end you spent the night of the fire in a line of strangers, passing buckets.

# press | pic=foundry who=ida
It comes down the back stairs an inch at a time, on rollers, with eleven people swearing in turn. By dawn it is under a tarpaulin with a case of type, and you have ink to the elbows.

[grice=saved] Grice sits on the kerb in a blanket. "I thought it was invitations," he keeps saying. "They always paid. I thought they were just very formal people."

[ida=silent] Across the road they are putting Ida Marsh into a van, and nine others after her. She is counting the policemen's hands. She does not see you, under your tarpaulin, and you do not go over and make sure of it.

In the iron cupboard are forty years of orders, all signed the same way, with no name, only a stamp: an open book. And there is one card still locked in the forme, set and inked and never printed. You pull a proof of it with your thumb.

| You read quickly. We noticed at Saltgate.
| It is a wasted gift, where you are.
| There is a desk here with a lamp on it.
| You need only say yes.

[ida=lied] When you turn round Ida is standing there with a key. "Ten people," she says. "You might have told me. I'd have been sick, and then I'd have shut that door." She puts the key in your hand and folds your fingers over it. "I know why you did it. Don't do it again to somebody."
> Set the answer yourself: YES -> answer ; answer=yes :: There was an unprinted card in the forme, addressed to you, offering a desk with a lamp on it. You set the answer in ten point: YES. You told yourself it was bait.
> Set the answer yourself: NO -> answer ; answer=no :: There was an unprinted card in the forme, addressed to you, offering a desk with a lamp on it. You set the answer in forty-eight point, which was the largest there was: NO.
> Break up the type and answer nothing -> answer ; answer=silence :: There was an unprinted card in the forme, addressed to you. You broke up the type and swept the letters into your pocket. You remembered what somebody had said about writing back.

# smoke | pic=fire who=finch
You come round on the pavement with a wet cloth on your face. It is dawn, or it is the bell foundry.

The back room has gone through the floor into the cellar. There will be no press, and no orders, and nobody at Grice and Company who can remember ever having printed anything grey.

[ida=told] Ida Marsh squats down beside you. "Nobody dead," she says. "Two hundred people on that pavement and nobody dead, and they can't say it was us, for I had the vicar on the bucket line. You did that. Drink this. It's horrible."

[ida=lied] Ida Marsh squats down beside you with a key in her hand. "Nobody dead," she says. "No thanks to this. You might have told me about Lennie." She waits until you have drunk the tea before she says the rest. She is fair like that.

[ida=late] Somebody says there were strangers on the bucket line. Somebody says the steward has been taken in for questioning. She went, they say, counting the policemen's hands.

[ida=silent] By noon they have arrested Ida Marsh and nine others. It is in the evening paper, with a drawing.

In your pocket is a fistful of loose type you do not remember picking up, and a grey card you certainly do not.

| You read quickly. We noticed at Saltgate.
| There is a desk here with a lamp on it.
| You need only say yes.
> Pencil YES on it and drop it in the nearest box -> answer ; answer=yes :: They offered you a desk with a lamp on it. You wrote YES and posted it, and told yourself it was bait.
> Pencil NO on it, with some additions -> answer ; answer=no :: They offered you a desk with a lamp on it. You wrote NO, and some other words, and pressed hard enough to go through the card.
> Put it in your pocket and answer nothing -> answer ; answer=silence :: They offered you a desk with a lamp on it. You did not answer. You kept the card, though.

# answer | pic=lantern who=mags
Mags runs you a bath and does not ask. When you come down she has set out two glasses, and the hat is on the bar. It is the lodger's hat, off the peg by your own door. She is turning it round by the brim.

"His name was Emmett Lark," she says. "I don't know that I ever told you that. He read everything. He read the labels on the bottles. He'd have got on with that machine of yours." She puts the hat down. "He said yes. I think he thought it was bait."

[answer=yes] You find you have nothing to say to that. The bird in the clock upstairs comes out and turns over its page.

[answer!=yes] "I didn't," you say. She nods, and lets go of the brim, and you see how hard she had been holding it.

"There'll be a stop where the money's kept," says Mags. "There always is. Somewhere with lawns."
> Go up to bed, and leave the lamp on -> end
T;
