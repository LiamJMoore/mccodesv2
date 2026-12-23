<?php
/**
 * What they ask you, and what you may say (engine/mods/Con.php). Read by con_book().
 *
 *   @ topic          ask+ the question as it first comes up        sly+ the same thing, days later, from the side
 *   > what you say | key tag tag | how they would put it, after "You said"
 *
 * Tags are what an answer sounds like: grand, plain, bold, learned, sharp, idle. MCC_CON_PLEASES says who likes which, and the
 * cards in personas.php what suits whom. The pairs that cannot both be true are in MCC_CON_CLASHES.
 */
return <<<'BOOK'
@ father
ask+ "And your people?" says {Name}. "What was your father?"
ask+ {Name} looks at your hands. "What did your father do, if one may ask?"
sly+ {Name} is talking about fathers. {They} had one. "Yours, now. What was it that he did?"
sly+ "You take after your father, I dare say," says {Name}. "In the, ah. In the line that he was in."
> He kept a lock on a canal. | lock plain | that your father kept a lock on a canal
> He was a bishop. We did not see much of him, and he was very tall. | bishop learned grand | that your father was a bishop
> Nobody ever found out. He had an office, and wore gloves. | gloves sharp | that nobody ever knew what your father did
> He went to look at a river, when I was six, and is presumably still looking. | river bold | that your father went off to look at a river when you were six

@ home
ask+ "And where is home?" says {Name}, to be polite, and then waits, not to be.
ask+ "One can never place your voice," says {Name}. "Where were you brought up?"
sly+ "I had a letter from down your way," says {Name}. "Remind me where that is?"
sly+ {Name} is planning a tour, and thinks of calling on wherever it is that you come from.
> A house with too many stairs, in the north. We sold it to a school. | stairs grand | that you grew up in a big house in the north
> Over a shop. I can still tell cheese by the smell of the string. | shop plain | that you grew up over a cheese shop
> On ships, mostly. I was nine before I slept in a bed that stayed where it was. | ships bold | that you grew up on ships
> In hotels. My mother liked to be brought things. | hotels idle | that you grew up in hotels

@ school
ask+ "Where were you at school?" says {Name}. It is not a question about school.
ask+ "They must have taught you that somewhere," says {Name}. "Where was it?"
sly+ "I know a man who teaches," says {Name}. "I told him about you. He asked where you had been, and do you know, I had it quite wrong."
sly+ {Name} has been humming a school song, and stops to ask what yours was like.
> I was sent away from three, for the same thing. | three bold | that you were thrown out of three schools
> My aunt taught me. She had only the one book. | aunt plain | that an aunt taught you, out of one book
> St Osric's. I was very cold there for nine years. | osric grand | that you were nine years at St Osric's
> At a night school, after work, and I came out top. | night sharp learned | that you went to a night school after work

@ sea
ask+ There is a picture of a ship over the fireplace. "Do you sail?" says {Name}.
ask+ "I cannot abide boats," says {Name}. "You?"
sly+ "We might go out on the water, if it stays fine," says {Name}, and watches your face to see how you take that.
sly+ {Name} wants to know if you would mind the ferry. {They} cannot remember what you said about boats.
> I have never set foot on one, and never will. | never plain | that you have never been on a boat
> Round the Cape, twice. Once was by mistake. | cape bold | that you have been round the Cape twice
> I am sick in a bath, but I go. One must. | sick idle | that you are sick on boats, but go
> I had a share in one. She was a good ship. It was not a good share. | share sharp | that you once had a share in a ship

@ drink
ask+ The waiter is standing there. "What will you have?" says {Name}. "What do you drink?"
ask+ {Name} fills two glasses without asking, and then does ask.
sly+ "The usual?" says {Name}, with the waiter there, and then finds {they} cannot think what your usual is.
sly+ {Name} has had a bottle sent up, and looks from it to you. "Now, did you, or did you not?"
> Nothing. I promised somebody. | none plain | that you do not drink
> Only champagne. It saves having to choose. | champagne idle grand | that you only drink champagne
> Whisky, and no water. The water is what does the harm. | whisky bold | that you drink whisky, without water
> Whatever is in the cellar that they are not proud of. It is always the best one. | cellar learned sharp | that you ask for whatever they are not proud of

@ wed
ask+ "Is there a husband, or a wife, or anything?" says {Name}.
ask+ {Name} has noticed that there is no ring, or has noticed something about how you hold your hand.
sly+ "You must bring them to dinner," says {Name}. "If there is a them. Was there a them?"
sly+ {Name} is doing a seating plan, and asks how many you are.
> There was. We are both much happier. | was sharp | that you were married, and are both happier now
> Never. I am always just leaving. | never bold | that you never married
> Engaged, for eleven years. We are not hurrying. | engaged idle | that you have been engaged for eleven years
> Yes, at home, with the garden. I write every Sunday. | home plain | that there is somebody at home, to whom you write on Sundays

@ money
ask+ "And what is it that you live on?" says {Name}. "If one may be vulgar."
ask+ "You seem to have your afternoons free," says {Name}. "How is that managed?"
sly+ "It must be a great comfort, having what you have," says {Name}. "It came to you from where, exactly?"
sly+ {Name} has been saying to somebody how sensibly you are fixed, and then could not tell them how.
> An uncle remembered me. I had not remembered him. | uncle idle | that an uncle left you your money
> I sold something once, at the right moment, and have been resting. | sold sharp | that you sold something once, at the right moment
> I have not any. I find that people do not ask, if one's shoes are right. | shoes bold | that you have no money at all, only shoes
> A little from the family. It comes on the first of the month, with a sermon. | family grand | that the family sends you a little on the first of each month

@ stay
ask+ "Where are they putting you up?" says {Name}.
ask+ "One never sees you come in," says {Name}. "Where are you staying?"
sly+ "I nearly sent something round to you," says {Name}, "and then could not think where."
sly+ {Name} offers you a cab home, and has the door open. "Where to?" {they} asks, very easily.
> The Belvedere. I know the doorman. | belvedere grand idle | that you are at the Belvedere
> With friends, on the hill. They are being very good about it. | friends grand | that you are with friends, on the hill
> A room over a piano shop. I like to hear them being tuned. | piano learned plain | that you have a room over a piano shop
> I move about. A person can be found, if they stay put. | about sharp bold | that you do not stay in one place

@ hand
ask+ {Name} is looking at your left hand. There is a small white scar on it. "How did you come by that?"
ask+ "That looks as if it hurt," says {Name}, of the scar on your hand.
sly+ "I was trying to tell somebody about your hand," says {Name}. "I made a wretched job of it. How did it go?"
sly+ {Name} has cut a finger on a page, and holds it up. "Not a patch on yours. What was it, again?"
> A swan. | swan idle | that a swan did that to your hand
> A tin, on a Sunday, with nobody about. | tin plain | that you did that to your hand on a tin
> A man in Corrigan's Bar. He has one to match. | corrigan bold | that a man did that to your hand, in a bar
> Opening a letter. I have been careful of letters since. | letter sharp learned | that you did that to your hand opening a letter

@ town
ask+ "And what brings you to Harrow Cross?" says {Name}. "Nobody comes here for the air."
ask+ "Business, or pleasure?" says {Name}. {They} makes both sound like something in the kitchen.
sly+ "Is it going well, the thing that you came for?" says {Name}. "I forget what it was."
sly+ {Name} has introduced you to somebody passing. "And they are here for, what was it?"
> I missed a train, and found that I did not mind. | train idle | that you are only here because you missed a train
> To bury a cousin. It took no time at all. | cousin plain | that you came to bury a cousin
> There is something here that I should like to buy, before anybody else sees it. | buy sharp | that you came to buy something, before anybody else sees it
> To finish a book. It is about bridges. | book learned | that you are here finishing a book about bridges

@ last
ask+ "And before here?" says {Name}.
ask+ "You have some sun on you," says {Name}. "Where were you last?"
sly+ {Name} was saying that you had come on from somewhere, and now cannot say from where.
sly+ "You will find us dull, after the last place," says {Name}. "What did they do for amusement there?"
> Saltmarsh, for my chest. It rained on my chest. | salt plain idle | that you came on from Saltmarsh, for your chest
> The capital. One can have too much of being asked to things. | capital grand | that you came on from the capital
> Up a mountain. There was some question of whether it was the right one. | mountain bold | that you came on from up a mountain
> A library. They were very decent about when it shut. | library learned | that you came on from a library

@ dog
ask+ "I had a dog," says {Name}, softening for as long as it takes to say. "Do you keep anything?"
ask+ There is a dog hair on your sleeve. {Name} picks it off, and looks at it. "Whose is this?"
sly+ "And who is looking after the, ah," says {Name}. "The animal. Was there an animal?"
sly+ {Name} has saved you something off a plate, in a napkin, and then is not sure what it would be for.
> A greyhound, called Bishop. He came second. | greyhound sharp | that you have a greyhound called Bishop
> A parrot. It was my grandmother's, and says what she said. | parrot grand idle | that you have your grandmother's parrot
> Nothing. They only die. | nothing plain bold | that you keep no animals
> Bees. One gets to know them. | bees learned | that you keep bees

@ luck
ask+ "Do you play at all?" says {Name}. "Cards, horses?"
ask+ {Name} tosses a coin and covers it with a hand. "Are you a gambler, would you say?"
sly+ "Somebody was asking for a fourth at cards," says {Name}. "I said that I would ask whether you ever did."
sly+ {Name} has a tip for the three-thirty. {They} stops. "But were you not a person who does, or who does not?"
> Never. I have seen what it does to the furniture. | never plain | that you never gamble
> Once a year, everything that I have on me. | yearly bold | that you gamble once a year, with everything on you
> I play a little chess, for buttons. I have a great many buttons. | chess learned | that you play chess, for buttons
> Only when I know. | know sharp | that you only bet when you know

@ name
ask+ "I knew some people of that name," says {Name}. "Are you one of those?"
ask+ {Name} is writing your name down. "Is that the usual spelling?"
sly+ "I looked you up," says {Name} pleasantly. "There are two lots of you. Which was it?"
sly+ {Name} spells your name to the waiter, and looks across at you to see how {they} did.
> The other branch. We do not speak. | other grand | that you are from the other branch, and that they do not speak
> It was longer. I took the end off to go through a door. | longer sharp | that your name used to be longer
> There is only me, and I found it on a crate. | crate bold plain | that you found your name on a crate
> There are nine ways to spell it, and a very dull paper about them. | nine learned | that there are nine ways of spelling your name
BOOK;
