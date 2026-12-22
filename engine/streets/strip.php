<?php
// Street encounters: the Strip. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# st_bulb | One bulb short | at=strip by=dusk,night fig=man
The sign over the Paradise Club has lost a letter and now says PARA ISE. The owner is in the street with his hands on his head. The mayor is due at nine.
> Go up and fix it | labour 68 | m1.4 x1 | hp-9
+ You borrow a D from the cinema across the road. The film is now called LOVE AND EATH, and business there has never been better.
- You learn where the current goes. It goes through you.
> Sell him the idea that it is French | IQ 65 | m1.3 x1 | m0.1
+ "Para-eez," he says, trying it. He puts the prices up while you are still standing there.
- "I am French," he says.
> Wager him the mayor will not notice | 70 | m1.5 | m-0.6
+ The mayor does not notice the sign, the stage, or the bill.
- The mayor was a sign-writer. Nobody had told you, or him.

# st_double | The other you | at=strip by=dusk,night lv=2- fig=man
A doorman lifts the rope and calls you by a name that is not yours. Behind you, a person with your coat and roughly your face is coming along the street, in a hurry.
> Go in as him | IQ 64 | m1.8 h3 x1 | hp-8 h3
+ He has a table, a tab, and winnings to collect. You collect them. You leave him the tab.
- He also has debts, and the men he owes are at the table.
> Wait, and introduce yourself | 72 | m1 x2 | h3
+ You buy each other a drink and swap hats. For an hour nobody in {city} knows who owes what to whom.
- He takes one look, says "so it is true, then", and runs. The doorman looks at you for an explanation.
> Tell the doorman he has the wrong one | 100 | h-8 x1
+ He is so put out that he describes you to everybody, wrongly, for a week. It is the wrong one they will be looking for.

# st_bookie | The runner with the satchel | at=strip fig=kid
A bookmaker's runner has sat down on the kerb with the day's slips in his satchel and a stitch in his side. He has ten minutes and eight streets to go.
> Run it for him | agility 69 | m1.3 x1 f:bookie=ran | f:bookie=late
+ You make it with the clock on its last stroke. The bookmaker gives you a look, a number and a note folded in half.
- You arrive as the bell goes. Somewhere, a grey mare is winning without anybody's money on her.
> Run it somewhere else | agility 57 | m2.4 h6 f:bookie=late | hp-10 h3
+ Nobody chases satchels like the people who own them. You go over a wall that would have made a horse think.
- There was a second runner, whose job is to run after the first one.
> Carry him | strength 64 | m1.2 x2 f:bookie=ran | hp-6 m0.3
+ Him, satchel and all, up eight streets. They cheer you in. He says next time he will bring a saddle.
- You get as far as street six. He walks the last two, and you do not.

# st_bookie2 | The bookmaker pays attention | at=strip mem=bookie:ran fig=man
The bookmaker with the grey mare waves you over to his pitch. "My runner speaks of you as if you were weather," he says. "There is a dog in the fourth. I would not call it a tip. I would call it a kindness."
> Take the kindness | cost:0.8 68 | m2.6 f:bookie=done | f:bookie=done x1
+ The dog wins by a street. The bookmaker takes his money back from everybody else.
- The dog stops halfway to be sick. The bookmaker is ashamed for it, and tells you so.
> Ask for work instead | 100 | m1.1 x1 f:bookie=done go:lottery.php
+ He puts you on the door for the last race. You learn what men look like when they have run out of numbers.

# st_bookie3 | About those slips | at=strip mem=bookie:late fig=pair
Two men with matching necks would like a word about a satchel. They are polite about it, because it is early.
> Say it was the boy's fault | IQ 56 | x1 f:bookie=done | hp-14 f:bookie=done
+ They look at each other. "What boy?" says one. You have talked your way into a smaller problem.
- The boy is standing behind them. He is their nephew.
> Pay what the mare would have paid | cost:0.9 100 | x3 f:bookie=done
+ They count it, tear up a photograph of you, and ask if you are free on Saturdays.
> Hit the taller one first | strength 58 | m1.8 h5 f:bookie=done | hp-15 f:bookie=done
+ The shorter one was only there because the taller one was. You keep the contents of both.
- It is always the shorter one.

# st_piano | The pianist's left hand | at=strip by=dusk,night fig=window
The pianist at the Blue Door has shut his left hand in it. There is a full house and a song in the wrong key coming from somebody who used to dance.
> Play the left hand | labour 60 | m1.6 x1 f:piano=yes | m0.3
+ Between you there is one good pianist. People cry at the slow one, and tip at the fast one.
- You play the left hand of a different song. It gets quite a crowd, as fires do.
> Pass the hat while they wait | IQ 74 | m1.1 | m0.2
+ "For the hand," you say. You do not say whose. It is a good hat by the end.
- Somebody passes your hat on, and it does not come back. It had some of your money in it.
> Find him a doctor who does not write things down | know:doc 100 | m1.2 x2 f:piano=yes
+ Doc Marl sets it in the alley, by the light of a match, humming the tune. The pianist says it plays better on that side now.

# st_piano2 | The slow one, for you | at=strip by=dusk,night mem=piano:yes fig=window
Through the window of the Blue Door the pianist sees you, stops in the middle of the number, and plays the slow one instead. Four hard men at the bar begin to blink.
> Go round with the hat | 100 | m1.5 f:piano=done
+ Hard men tip very well when they do not want to be looked at.
> Go round the hard men | agility 60 | m2.4 h6 f:piano=done | hp-9 f:piano=done
+ Four handkerchiefs out, four wallets out. It is the best thing he has ever played.
- One of them was only pretending. It was his song too, but he had heard it before.
> Sit down and listen | 100 | x3 e12 f:piano=done
+ You had not noticed how tired you were. When it finishes, you are not.

# st_dice | Loaded, politely | at=strip lv=2- fig=pair
Two gentlemen are playing dice on an upturned crate. The dice are loaded, but so clumsily that they come up five and two, and then lie there looking guilty.
> Bet on seven | cost:0.7 73 | m1.7 | m0.2
+ Five and two. Five and two. Five and two. They seem as surprised as anybody.
- They have swapped the dice. They have swapped them for honest ones, in a panic, and honest dice hate you.
> Sell them better dice | IQ 66 | m1.5 h2 | m0.1
+ Yours are not loaded at all. You explain that this is what makes them undetectable.
- "What is wrong with ours?" says one, hurt.
> Tip over the crate and count | strength 60 | m1.9 h5 | hp-11
+ It was a better crate than a game. There was a cash box under it, doing quite well.
- There was a third gentleman under it.

# st_star | The understudy | at=strip by=dusk,night fig=woman
A young woman in a feather costume is smoking by a stage door as if it had insulted her. The star has a cold. The understudy has never been on. She would like you to tell her it will be all right.
> Tell her it will be all right | 100 | x2 f:star=kind
+ She puts the cigarette out on the wall and goes in. You hear the applause from the end of the street, and it goes on for a while.
> Sell her place in the queue of admirers | IQ 65 | m1.5 h1 f:star=sold | x1
+ You are managing her before she has reached the wings. Eleven men pay you to be introduced to a woman you met four minutes ago.
- The men in the alley are her brothers.
> Tell the star's understudy that the star is better | IQ 58 | m1.8 f:star=sold | hp-5
+ The star pays you handsomely, through her nose. The understudy puts her cigarette out on nothing in particular, and looks at you.
- The star is standing behind you with a hot lemon and a good right arm.

# st_star2 | Top of the bill | at=strip by=dusk,night mem=star:kind fig=woman
There is a new name in lights on the Alhambra, and it takes you a moment, because the last time you saw her she was all feathers and nerves. She has a box for you, a bottle in it, and a man who wants to meet people.
> Meet him | 100 | m1.8 x1 f:star=done
+ He finances things. He finances you, for an evening, under the impression that you are a musical.
> Drink the bottle and enjoy the show | 100 | x4 b15 e8 f:star=done
+ She sings the last one straight at the box. You walk home about a foot above the pavement.

# st_star3 | A name in lights, and yours | at=strip by=dusk,night mem=star:sold fig=crowd
The girl from the stage door is top of the bill at the Alhambra. There is a song about you in the second half. It has a chorus, and the whole street is singing it.
> Take a bow | guard 62 | m1.4 x1 f:star=done | hp-8 f:star=done
+ You stand up in the stalls and lift your hat. They throw money. Some of it is thrown quite hard.
- They throw what they have, and what they have is a grocery.
> Send her flowers | cost:0.5 100 | x3 h-6 f:star=done
+ The next night there is a new verse. You come out of it slightly better than the first three.

# st_wheel | The wheel in the back | at=strip by=night lv=6- fig=door
There is a room behind the barber's with a wheel in it. The croupier has a lisp and a foot pedal, and you are the only person in the place who has noticed the foot.
> Sit where you can watch the shoe | IQ 58 | m2.7 h4 | m-0.8
+ Brown shoe, black number. Brown shoe, black number. By midnight you have bought the shoes a drink.
- He has two feet. You had been watching the decoy.
> Tell the owner about the foot | 75 | m1.5 x1 | hp-8
+ The owner has no foot pedal, he says. He has a man with a foot pedal, whom he now has a talk with. You are paid for your eyes.
- "What do you think I pay him for?" says the owner.
> Tell the foot you know | IQ 70 | m1.9 h3 | x1
+ The foot is a reasonable foot. It comes to an arrangement with you under the table, where such things belong.
- The foot stamps on yours.

# st_sober | The man who only wants to walk home | at=strip by=night fig=man
A large, happy man is holding a lamp post and explaining to it that he is a surgeon. He would like to be walked home. It is not clear whether he means you or the lamp post.
> Walk him home | 100 | m0.8 x1 f:surgeon=yes
+ It is a big house. His wife pays you, and then pays you again to come round and do it next week.
> Walk him home the long way | agility 66 | m2 h5 | x1 h2
+ He thanks you at every corner, and at every corner he is lighter.
- At every corner he tells you about a different operation. You give up at the spleen.
> Ask what he is operating on tomorrow | IQ 64 | m1.3 x1 | x1
+ An alderman's appendix. You know a newspaper, a bookmaker and a rival alderman who would all like to know that.
- "You," he says, and laughs until the lamp post has to hold him.

# st_surgeon2 | The surgeon, sober | at=strip,downtown by=day,dusk mem=surgeon:yes fig=man
A large, upright man stops you in the street. It takes you a second, without the lamp post. "I am told I owe you," he says. "I am told it by my wife, who is never wrong and is standing over there."
> Ask him to look at that rib | 100 | hp25 x1 f:surgeon=done
+ He does it right there on a bench, with two fingers and a frown. You breathe in properly for the first time in a month.
> Ask for the money | 100 | m1.5 f:surgeon=done
+ He pays you what a surgeon pays for his good name, which is about what a surgeon charges.
TXT;
