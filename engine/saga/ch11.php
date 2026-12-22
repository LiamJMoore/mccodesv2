<?php
// The Fourth Column, chapter 11. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 11 | By Appointment | Carrow | city=11 level=67 act=3 thing=orange
is: The Undersecretary would like to buy the Reading Room, and to meet you. He has a very comfortable chair.

# start | pic=ministry who=crane
In the capital every building has a flag on the front, and a door round the back. On the steps of the Ministry of Works there is a bench, and on the bench, eating an egg sandwich in very small bites, is Aldous Crane.

[end=burn] He has got old. He has egg on his cuff, and he has not noticed. "They let me sit here," he says. "I used to have people thrown off this bench." He moves over to make room. "You burned my books. I've often wondered what you felt. I felt lighter. I didn't care for it."

[end=give] He is wearing handcuffs, with his cuffs turned down over them. On the other end is a young constable, asleep. "I am to be a witness," he says. "They've promised me a cell with a better class of person. How do you do? You put me in prison. I have been meaning to write."

[end=keep] "You're late," says Crane. "It's Thursday." It is, too. You have not missed a Thursday in all this time. He tears the sandwich in two and gives you what is, to your surprise, very nearly half. "I'm to give evidence. Don't look like that. I'm on our side. I am only trying to remember which one that is."

There is a committee sitting, on the National Register Bill. It wants to hear from somebody who has seen how the thing works. Crane kept the third drawer for thirty years. He could sink it with one sentence.

"I could," says Crane. "I had a card this morning, though. It says that I need only be vague." He looks down at the sandwich. "I was a frightened boy once with a stall on the harbour. Do you know, they are the only people who ever asked me about that?"
? talk 3 > Ask him about the boy with the stall -> crane2 ; need=city:11 ; witness=spoke ; mercy+1 :: You sat down on a bench in Carrow with Aldous Crane, and asked him about a boy with a stall. It took most of the afternoon. // crane2 ; need=city:11 ; witness=vague :: You sat down on a bench in Carrow with Aldous Crane, and asked him about a boy with a stall. He told you that it was a trick he had taught to other people.
> Tell him to be vague. You would rather see what the Undersecretary offers -> crane2 ; need=city:11 ; witness=vague :: You told Aldous Crane to be as vague as he liked in front of the committee. You wanted to hear the price first.
> Remind him what you still have on him -> crane2 ; need=city:11 ; witness=forced :: You reminded Aldous Crane what you had on him. He nodded several times. "Yes," he said. "That's how it's done."

# crane2 | pic=ministry who=crane
[witness=spoke] He sold oranges. He was eleven. There was a man who came round for a penny a day, to see that the stall was not turned over, and one day young Aldous had not got the penny, and it was not the stall that they turned over. It was his sister. "I thought, I shall be the man who comes round," says Crane. "It seemed the only other job." He wipes his fingers one at a time. "I believe I'll be rather clear in there. It'll be a novelty."

[witness=vague] "I shall be a fog," says Crane. He seems relieved, and he seems smaller. He goes on talking about oranges, for some reason, after you have got up.

[witness=forced] "Clear, then," says Crane. "Since you ask so nicely." He gives you a look that is almost tender. You have seen somebody look at an apprentice like that, across a till.

Now there is the matter of the door. The Undersecretary, whose name is Perrin Sloane, sees people by appointment. He has two kinds of visitor. The first kind are clean, and come up by the stairs. The second kind are brought.
> Be clean, and go up by the stairs -> sloane ; need=cool:0 ; entry=clean :: You went up the front stairs of the Ministry at Carrow, wanted by nobody, for once in your life, on two legs, in a tie.
> Be wanted enough to be brought -> sloane ; need=heat:3 ; entry=brought ; cool=30 :: You made such a nuisance of yourself in Carrow that they brought you up to the Undersecretary in a van, which saved the fare.

# sloane | pic=office who=sloane
It is a lovely room. It has a fire, and it has two chairs, and the chair for visitors is the better one.

[entry=brought] "Do take those off," says Perrin Sloane to the policeman. He comes round the desk to rub your wrists himself. "I am so sorry. They will be literal."

[entry=clean] "You came by the stairs," says Perrin Sloane. "Do you know how few people do?" He gets up to take your coat himself.

He is forty, with a tired and clever face, and he has read everything. He asks about Skerrin. He asks what it was like, and he listens to the answer. It is a full ten minutes before you remember that you hate him.

"I will tell you what I see," says Sloane. "I see an old woman in Cinderford who has been dead for a week before anybody knocks. I see that there is a card, in a drawer, that knew she was ill. And who has the drawer? Blackmailers. It is a crime. You think I want it so I can frighten people. I'm in the government! I can frighten people already." He leans forward. "I want somebody to *knock*."

He means it. That is what you will not be able to explain to anyone afterwards. He pushes a paper across the desk. It has your name on it, and a seal the size of a saucer. It is a pardon, for everything, from the first telephone box on.

"It only wants signing," he says. "And I should want the way to Zero Halt."
> Sign it. Tell him the way -> signed ; pardon=signed ; cool=100 ; thing=pardon :: The Undersecretary offered you a pardon for everything, in return for the way to Zero Halt. You signed. It was a very good pen.
> Ask to see his own card first -> card ; asked_card=yes :: The Undersecretary offered you a pardon for everything. You asked if you could see his own card first.
> Tear it across -> torn ; pardon=torn ; heat=20 ; mercy+1 :: The Undersecretary offered you a pardon for everything. You tore it across, and then you tore the halves across. He watched you do it with real interest.

# card | pic=office who=sloane
"Mine?" says Sloane.

"If everyone's to have one."

It is the first time that he has had to stop and think. You hear the fire. There is a photograph on the desk, turned a little away from the visitor's chair, and he puts out a hand, and turns it the rest of the way.

"I expect there would be certain exemptions," says Perrin Sloane slowly, "in the first instance." And then, because he is clever, and it is a curse, you see him hear it.

[edith!=left] "She was in the next bath," you say. "She has got it all written down. You told her that nobody would ever be lonely again."

[edith=left] "You said it in the bath, at Aldervane," you say. "There was a woman two along. You said that nobody would ever be lonely again."

"No," he says. He is looking at the back of the photograph. "Well. One does say that kind of thing. In the bath."
> Leave him with the paper, unsigned -> hearing ; pardon=left ; mercy+1 :: You left the pardon on the Undersecretary's desk, and left him sitting in front of it. You were not sure which of you it would have been for.
> Sign it anyway -> signed ; pardon=signed ; cool=100 :: You saw the Undersecretary's face when he understood what he was making. Then you signed. It was still a pardon.

# signed | pic=office who=sloane
"There," says Sloane. He blots it for you. "Now you've never done anything."

It is a strange feeling. You go down the front stairs and every policeman in the hall looks straight through you. You could have come in on the last train tonight.

You have told him the line, and the station past the end of it, and the lamps going off. He has written it down in a small green notebook. He was very nice about it. All the way back to the bench you keep thinking of things that you had meant to say.
> Go and hear Crane -> hearing

# torn | pic=office who=sloane
"Ah," says Sloane. He picks up the pieces, and squares off the edges. He is a tidy man. "I'll have it typed out again, shall I? Things look different by the winter." At the door he shakes your hand. "I meant it about the old woman," he says. "I do wish you'd believe that."

You do believe it. You think it is the most frightening thing you have been told since the first card.

They take you down by the back stairs, and all four of the policemen know your name.
> Go and hear Crane -> hearing

# hearing | pic=ministry who=crane
The committee sits in a room with a painted ceiling. All the virtues are up there, looking uncomfortable.

[witness=spoke] "I kept the third drawer," says Aldous Crane. His voice hardly reaches the front row, so they have to be quiet. "I had four thousand people in it. I never hurt one of them. I should like the committee to understand how little it takes. You find out what a man loves. Then you ask him the time." He tells them about the oranges. He names every name except yours. When it is over nobody gets up to help him down, so you do.

[witness=forced] "I kept the third drawer," says Aldous Crane, and he goes on from there. He is clear and he is thorough. He leaves nothing out, and you are in it, in your place, between a judge and a harbour pilot. He looks up at you in the gallery as he says it. He does not seem angry. He might be handing you a receipt.

[witness=vague] "I really couldn't say," says Aldous Crane. He says it eleven times. There is a kind of art in it. The committee thanks him, and adjourns, and Mr Sloane's bill goes on to its second reading, with cheers.

[witness!=vague] The bill is put back until the spring. It isn't dead. Nothing that has such a good idea in it ever is. But it will have to wait for the thing itself, and there is nobody yet who can say where the thing itself will be by then.

On the wall behind the chairman is a painting. It is a harbour, but a better one: grey ships on grey water, under a clean sky. You last saw it on the second floor of an office in Harrow Cross, with a safe behind it.

"Halcyon Sound," says Crane, following your eye. "It was a present, from them. I always thought that it was a view. Then it came to me, years later, in the night. It was a *receipt*."

He has something in his coat pocket, and seems surprised to find it there. It is an orange. He turns it over a few times, and then he puts it in your hand and shuts your fingers on it. "No charge," says Aldous Crane.
> Find out who paid for a fleet -> end
T;
