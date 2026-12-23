<?php
// The streets of city 14: it is not on the timetable. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | Siding Nought | The rails go down into the water here, and there are wheel marks on the wet side.
= downtown | The Building | It has no name on it. It has no windows either, but somebody has painted some.
= market | Lost Luggage | Forty years of cases, from people who got off for a minute.
= strip | The Buffet | Open at all hours. The clock over the tea urn has only got the one hand.
= yard | Shunters' Ground | They couple things together in the dark, by the sound.
= back | The Numbered Houses | One to sixty. There is no nineteen, and the people at eighteen do not like to be asked.

@ porter | Porter Aske | porter | Will carry your bag. Knows what is in it
@ nineteen | The girl from nineteen | ghost | Lives at a number that is not there
@ urn | Mrs Quillfeather | woman | Tea, and she knows how you take it
@ tester | Subject Eleven | man | Tests it. Is not able to say what
@ timetable | Mr Isidore Lund | gown | Is writing the timetable. It is a great deal of work

# c14_nineteen | There is no nineteen | at=back,docks face=nineteen nomem=c14nineteen fig=ghost
A girl in a grey coat has stopped you between number eighteen and number twenty. They are next to one another. They share a wall. "Could you see me to my door?" she says. "It is only that they have painted the street again, and they always leave me out." She is holding a key, and there is frost on it.
> See her to her door | guard 72 | m1 x3 f:c14nineteen=seen | hp-6 x3 f:c14nineteen=seen
+ You walk from eighteen to twenty. It takes eleven minutes. She thanks you at the gate. When you look round the wall is there, and it is cold, and there is a coin in your hand that has a king on it whom you do not know. It is gold, though.
- You walk from eighteen to twenty. You come out at twenty. She is not with you, and it is Thursday.
> Knock at eighteen and ask | IQ 66 | m1.2 x1 f:c14nineteen=seen | hp-5
+ They open it on the chain. "We send the rent back every week," says the man at eighteen, "and every week it comes." He pushes out an envelope at you, and he shuts the door. You can hear them moving the wardrobe.
- They do not come to the door. But a voice says, "Which one of you knocked?"
> Paint a nineteen on the wall | labour 76 | m0.9 x3 f:c14nineteen=seen | x2 f:c14nineteen=seen
+ It is a good clear nineteen. "Oh," she says, "that is kind. Now I shall get my letters." In the morning there is a milk bottle standing under it. It is empty, and it has been washed.
- The paint will not take. You do it four times. The last time it stays for as long as you go on looking.

# c14_nineteen2 | A letter for nineteen | at=any mem=c14nineteen:seen face=nineteen fig=ghost
The girl from nineteen is standing at the end of the street, just where the light stops. "I have had a letter," she says. "It says that they are going to put the house back. All of us that were in it. It wants to know if we would like to come." She holds it out to you. The postmark is next year's. "Would you?"
> Read the small print | IQ 62 | m1.4 x3 f:c14nineteen=friend | x4 f:c14nineteen=friend
+ It is on the back, and it says that contents become the property of the Building. You tell her. She folds it very small. "Then I shall take the contents out first," she says, and she does it that night, and there is a clock on your step, and a box.
- There is one line of it, and it is in your handwriting.
> Go with her to the door, and look in | guard 62 | m1.6 x2 f:c14nineteen=friend | hp-11 x3 f:c14nineteen=friend
+ It is just a hall. There is a coat, and an umbrella, and somebody is laughing in a room at the back. You are holding the purse from the hall table when you find that you are outside. She does not seem to mind. "You left your hat," she says. You did not have a hat.
- It is just a hall. That is all you can remember. Your hair has got frost in it.
> Say that you would think about it | 100 | m0.8 x4 h-6 f:c14nineteen=friend
+ "Yes," says the girl. "I have been thinking about it since the war." You do not ask her which. She walks along with you as far as the lamp. A man in a grey hat, who had been following you, goes home.

# c14_nineteen3 | She waves | at=any by=dusk,night,dawn mem=c14nineteen:friend face=nineteen fig=ghost
There is one lit window between eighteen and twenty. It is only there if you are not quite looking. The girl from nineteen waves from it, and then she is next to you on the pavement, and a little out of breath. "I cannot stop," she says. "I only wanted to tell somebody. We have had the most ordinary day."
> Ask her what is coming in tomorrow | IQ 64 | m1.3 x1 | x2
+ She tells you, and it is a wagon, and a number. She has got tomorrow's from the milkman. You are waiting there for it with a barrow.
- "Oh, it was dull," she says. "It rained, and you were ever so late." You carry an umbrella about with you all the next day.
> Take the coat she is holding out | 78 | m1 x1 | hp-4 x1
+ It was her father's. There is money in the pocket and it has not been printed for forty years. There are people who will pay very much more than it says on it.
- It was her father's. He would like to have it back.
> Tell her about yours | 100 | m0.5 x3 h-4
+ She wants to know what you had for breakfast. She wants to know what the tram was like. She says "Gosh" about the tram. You walk away and find that you have been smiling at a wall.

# c14_porter | Nothing to declare | at=docks,market face=porter fig=porter
Porter Aske has got hold of your bag before you can say that you are not going anywhere. "Two shirts," he says, weighing it. "Something that you ought not to have. And a letter you have not answered." He looks at a trolley with one case on it, tied up with cord. "I have been carrying that one since Tuesday. I cannot tell what is in it. That does not happen to me."
> Open it | labour 62 | m1.4 h3 | hp-8
+ It is packed with a very great deal of straw, and in the middle is another case. In that is straw, and money, and a note: "For whoever could not leave it alone." Aske nods slowly. "That is very fair," he says.
- It is shut again before you have seen all of it. "Ah," says Aske, quite kindly. "It was you that it was waiting for."
> Listen to it | IQ 64 | m1.2 x2 | x2
+ It is breathing, and then it is not, when it hears you. You tell it what time it is. "Thank you," says the case. You wheel it over to the up line, and somebody under the lid pushes out a banknote.
- It is listening to you.
> Carry it with him as far as the train | 100 | m0.8 x2
+ It is the heaviest thing that you have ever had hold of. At the train it is as light as a hat. "They have got what they wanted," says Porter Aske, and he shares the tip. He does not say who with.

# c14_urn | How you take it | at=strip,yard,downtown face=urn fig=cart
"Two sugars," says Mrs Quillfeather. "And you have stopped having milk." You have never been in here before. There are nine people at the tables, each of them with a cup that has gone cold, and they are all looking at the door. "They are waiting for the ten past," she says. "I have not told them. Would you tell them? They will not take it from me."
> Tell them | IQ 66 | m1 x3 | x2
+ "It has gone," you say. No one gets up. Then a man with a cello says, "Oh, good," and he laughs, and they all push the tables together. They have been putting it on the slate since the spring, and they settle, and there is something over for you.
- They look at you. They look at each other. "This one is new," they say.
> Look at what is in the bottom of the cups | 70 | m1.2 x1 | hp-3 x1
+ You had thought it would be leaves. It is a ring. She puts one in each, says Mrs Quillfeather, so that they will have some reason to finish it. No one ever has. You finish four.
- You see a leaf. It is waving.
> Drink your tea | 100 | hp6 m0.5 x2 h-3
+ It is exactly right. It is so exactly right that you have to go outside for a minute. She will not take any money. She says that you have paid. When you ask her when, she says, "It does not say."

# c14_tester | Subject Eleven is allowed out | at=downtown,yard,strip face=tester fig=man
A man in a paper suit is sitting on a wall outside the Building, enjoying the sun. "I test it," he says. "I am not able to say what it is. I do not mean that I am not allowed to." He holds out his hand, to show you. It is an ordinary hand. The shadow of it has got its fingers crossed. "They pay extremely well," says Subject Eleven, "and they are one short."
> Go in for an hour | guard 62 | m1.6 x2 | hp-12 m0.9
+ There is a white room, a chair and a very polite voice. "Tell us when you can see it," it says. You tell them. It goes quiet. "That is not what the others say," it says, and it doubles your money, and asks you not to come back.
- There is a white room and a chair. You are given a biscuit, and a form, and it says on it that you have already been.
> Sell him a proper suit | labour 72 | m1 x1 | m0.4
+ It is somebody's from Lost Luggage. He stands there and strokes the sleeve of it. He pays out of a thick roll, and he does not count it, he only weighs it.
- He puts it on, and he is not in it. He is very good about it. He says that it has been happening.
> Shake the hand | 100 | m0.6 x3
+ It is warm. "Thank you," says Subject Eleven. "They wear gloves." Your own shadow waves at him, a little after you have turned to go.

# c14_timetable | It does not stop here | at=docks,downtown,market,back face=timetable by=day,dusk,dawn fig=gown
"Now, you got here," says Mr Isidore Lund. He has a pencil behind each of his ears and a sheet of paper that goes out of the door. "At what time? They will have it that there are no trains. I have counted thirty-one. One of them is still arriving." He takes hold of your sleeve. "I must have it all down by the thirty-second."
> Tell him what time you got here | IQ 66 | m1.1 x1 f:c14lund=thirty | x2
+ He writes it down, and he frowns, and he puts it next to another one. It is the same minute. It was forty years ago. "You did not see anybody with a cello?" says Mr Lund, and he pays you for the information.
- You find that you do not know. He pats you on the arm. "No," he says. "No, they do not."
> Stand out there and flag down the thirty-second | guard 64 | m1.4 x1 f:c14lund=thirty | hp-9 f:c14lund=thirty
+ A light, a wind, and no sound whatever. It stops, with its door against your nose. The guard gives you a parcel, and he makes you sign for it, and it goes. It says "Lund" on it, and "Contents to bearer".
- A light, a wind, and no sound whatever. It does not stop.
> Sharpen his pencils | 100 | m0.6 x2 f:c14lund=thirty
+ He has a drawer full, and all of them have been worn down to an inch. He says that you would be surprised how much there is to say about a train that is not there.

# c14_timetable2 | First edition | at=any mem=c14lund:thirty face=timetable fig=gown
Mr Lund has finished it. It is bound in grey, it is as thick as a brick, and there is only one. "Everything is in it," he says. "To the minute. I looked up tonight, to see that it was right, and it says that I will give it to you, and that you will do something with it. It does not say what. I left a space."
> Sell it to the Building | IQ 62 | m1.7 h2 f:c14lund=done | m0.8 h4 f:c14lund=done
+ They already have a copy. They bring it out. It has the same coffee stain. They look from the one to the other, and then they pay you a very large sum to take theirs away.
- They pay you to go through a door. It is only the door to the street. But there is a different moon.
> Meet the train that is on the last page | guard 60 | m1.6 x3 f:c14lund=done | hp-10 x3 f:c14lund=done
+ It gets in at four minutes past. Everybody on it is asleep, and they all have your ticket. There is one empty seat, with a case on it, and on the case is your name. You take the case. You do not take the seat.
- It gets in at four minutes past. You are found on the platform at five past, with a beard.
> Give it back to him | 100 | m0.7 x4 f:c14lund=done
+ He opens it at the space, and he writes that down. He reads it over. "Yes," says Mr Isidore Lund. "Oh, that is much better than what I had." He rules a line under it, and he puts on his hat, and he goes home on the thirty-second.
TXT;
