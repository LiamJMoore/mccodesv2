<?php
/**
 * What can happen while you are being somebody else (engine/mods/Con.php). Read by con_book().
 *
 *   @ key | Title
 *   text                                       {you} is the player's own name, {as} is who they are being
 *   > what you do | t+4 d-2 $0.2 | what comes of it        a trailing "if v:rank" makes it better for one sort of person: t+6 d-4
 */
return <<<'BOOK'
@ called | Somebody you know
"{you}!" says somebody, across the whole of the room. He is coming over with his arms out. You owe him nothing, and he is going to ruin you out of pure friendliness. {Name} has looked up.
> "You must be thinking of my brother." | t+1 d+3 | He is not a quick man, but he is a kind one, and it gets to him in the end. "Ah," he says. "How is he?"
> Look straight through him. | t+0 d+6 | He stops, with his arms still out. {Name} watches him go all the way back to the door.
> Embrace him, and say in his ear what will happen to him. | t+2 d-2 | "Old friend of the family," you say. He sits down some way off, very white, and is brought something.

@ bill | The bill
It has come, and it has been put down exactly half way between you. {Name} is looking at a chandelier.
> Pay it, and do not look at what it says. | t+4 d-2 $0.35 if g:free | It is the not looking that does it. {Name} comes back from the chandelier refreshed.
> Reach for it slowly. | t-1 d+2 | It is a slow thing to watch, two people reaching slowly. The waiter has seen it before, and has brought a chair.
> "Put it on my account." | t+2 d+4 | The waiter looks at you. You look at the waiter. "Very good," he says, and you will be seeing him later.

@ rain | Under one umbrella
It is coming down like gravel, and there is one umbrella, and it is yours.
> Hold it over {Name}, and get wet. | t+6 | You are wet to the skin by the corner. {Name} says that you are too good. {They} moves a little further under.
> Share it. | t+3 | You walk in step, a thing that nobody can do and go on being quite strangers.
> Give it to somebody with a pram. | t-2 d+3 | "Did you know her?" says {Name}, from a doorway. {They} asks you again a bit later.

@ paper | A line in the paper
There is a piece in the Courier about swindlers. It is a column and a half. {Name} is reading it out. "'They are often charming,'" reads {Name}, and looks at you over the top.
> "It is always the charming ones. I should lock me up." | t+3 d-5 if v:wits | {Name} laughs, and turns the page, and you hear the column and a half go by like a tram.
> "How dreadful. Who falls for it?" | t+2 d+1 if v:wits | {Name} tells you who falls for it. {They} has it down to a type. It is not {their} type.
> Knock something over. | t-1 d+4 | It was coffee. There is coffee on the column and a half. {Name} is looking at the cup, and the distance to the paper.

@ child | A small boy
A boy in a sailor suit has come and stood beside the table. "That one is not really {as}," he says to {Name}. "They were different yesterday. I saw." He eats a biscuit, and waits for something to be done.
> "He is quite right. I was a pirate yesterday." | t+5 d-3 | He thinks about this, and finds it to be the case. {Name} gives him another biscuit so that he will go.
> Give him a coin. | t-1 d+5 $0.03 | He takes it. He looks at it, and at {Name}, and holds out the other hand.
> "Where is your mother?" | t+1 d+2 | "She is with a man," says the boy. It does change the subject.

@ quill | A sergeant at the bar
Sergeant Quill has come in out of the wet. He has his hat on the bar, and his back to you, and there is a mirror over the bar.
> Go over, and ask him for a light. | t+3 d-6 if v:courage | "Evening," says Quill. He gives you one. He says, not moving his face much, that he hopes it is worth it. {Name} thinks that you must be very important.
> Change places, for the draught. | t+0 d+3 | There is no draught. {Name} feels about for it for a while.
> Go on talking, with your hand over your mouth. | t-1 d+5 | "Toothache?" says {Name}.

@ expert | Somebody who really is one
It turns out that the gentleman at the next table really is whatever it is that you say you are. He is delighted. He has pulled his chair across. "Then you will know old Harbottle," he says.
> "I do. I would rather not say how." | t+4 d-3 | "No," he says slowly. "No, quite." He begins to look as if he may know something about Harbottle too.
> "Never heard of him." | t+0 d+6 | There is a pause. "But he is on the notes," says the gentleman.
> Agree with everything he says, warmly, for an hour. | t+2 d+1 | He tells {Name} that you are the soundest person that he has met in years. {Name} has gone to sleep, and misses it.

@ dance | A slow number
The band has started. {Name} is looking at the floor, and then at you, and then at the floor.
> Dance. | t+6 d-1 if v:looks | You are neither of you any good. You go round twice, like people moving a wardrobe, and come back friends.
> "My knee." | t+1 | "Which?" says {Name}. You say which. You make a note of which.
> Find them a better partner. | t+3 d+1 | He is twenty-five, and dances like a swan. {Name} comes back with {their} hair down, and says that you are a dear, and forgets your name for a moment. So do you.

@ letter | A letter for you
A waiter has a letter on a tray, and it is for {as}. This is odd. There is no {as}. You did not send it. {Name} would like to know who it is from.
> Read it, and put it slowly in the fire. | t+3 d-2 if g:secret | It is a bill for hats, and it was for the last person to use the name. {Name} is in agony. It does you a great deal of good.
> Read it aloud. | t+0 d+5 | It says "Dear Madam". You are some way in before you can stop.
> "It can wait." | t+1 d+3 | It leans against the salt for the rest of the evening, and {Name} talks to it more than to you.

@ help | A little loan
{Name} has come out without any money. It is only for the evening. {They} gives a short laugh, as if a tree had fallen across a drive.
> Hand it over, before the laugh is finished. | t+5 d-4 $0.45 if g:free | It goes. You will not see it again, and {Name} will not forget it, though not in the way that you would like.
> Lend it, and ask for a note of hand. | t-2 d-3 $0.45 if t:lawyer | You have it in writing. "One would think you were somebody respectable," says {Name}, not quite pleased.
> "How funny. So have I." | t-2 d+4 | You look at one another with interest. Then you both turn and look at the waiter.

@ window | A crowd in the street
Down in the street there are a lot of people round a man with three cups and a pea. {Name} has come to the window to look. "How is it done?" says {Name}.
> "I have no idea. I always lose." | t+3 d-2 if v:wits | {Name} explains it to you. {They} has got it wrong. You thank {them}.
> "It is up his sleeve." | t+0 d+7 | "How do you know?" says {Name}. The man with the cups has looked up, and has raised his hat to you.
> "Shall we go down, and try it?" | t+4 $0.1 if v:courage | {Name} loses four times, and has never been so happy. It takes both of you to get {them} away.

@ old | Something true
It is late, and the lamps are down. {Name} has been quiet for a bit. "I was not always like this, you know," {they} says. It does not sound like the rest.
> Say nothing. | t+5 d-2 | You sit there, both of you. In the morning it will not have happened. You will remember that you minded, a little.
> "Tell me." | t+4 | {Name} does, for a while. It is not much of an excuse. {They} knows it is not. {They} tells you what {they} did, and to whom, and then calls for the bill.
> "Nor was I." | t+3 d+3 | It is the only true thing you have said in this room, and it is the one that {Name} looks at twice.

@ rival | Competition
There is somebody else at {Name}'s table. Good teeth, good tie. He is telling {them} about a silver mine. You know the mine. You know him, come to that: he has the room below yours.
> Sit down, and believe every word of it. | t+2 d-3 | You are so taken with the mine that he has nothing left to say. {Name} sees somebody being had, and it is not {them}, and {they} gets rid of him for your sake.
> "Hello, Teddy. Are you out?" | t+4 d+4 if f:law | He is, but only just. He goes. "What did you mean by out?" says {Name}.
> Come back later. | t-3 | He has done some of your work for you. {Name} is quite keen on mines. It takes you half an hour to get {them} off it.

@ fire | Smoke
There is smoke coming under the door. It is only the kitchen, but nobody knows it yet, and {Name} has hold of your sleeve.
> Get everybody out, calmly, in the voice of {as}. | t+7 d-4 if v:courage | It is a very good voice. Forty people do as it says. You stand out on the pavement, rather shaken by who that was.
> Go back for {Name}'s coat. | t+5 $0.05 if f:poor | You are gone for less than a minute. When you put it round {their} shoulders it is heavier than a coat is.
> Go out first. | t-6 d+2 | "I was making sure of the stairs," you say. {Name} says that yes, you were very quick about the stairs.

@ photo | A flash
There was a flash. A girl with a camera is winding it on. "For the Courier!" she says. "Just the two of you, having such a nice time."
> Buy the plate off her. | t+0 d-3 $0.3 if f:papers | She was going to ask for less. {Name} saw you do it, and says that some people have no idea of privacy.
> Turn your head. | t+0 d+3 | She has a very good one of {Name}, and of somebody's ear.
> Smile, and spell your name for her. | t+3 d+2 if v:looks | It is in on Thursday. "{as}, who is visiting", and so you are.
BOOK;
