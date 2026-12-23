<?php
/**
 * The six plays (engine/mods/Con.php). Read by con_book(). All of it is theatre: sets, costumes and somebody with a moustache.
 *
 *   @ key | Name | room | cost and stake, percent of a day | rank | parts | beats, in order | v=.. g=.. the sorts it is made for
 *   line: what it is   shape: how it goes on the day   suits: who for, in words   roper: inside: table: what each part has to do
 *   raid: how it ends with noise
 *   # beat              the beats of its own; open and close take their choices from what you know about the mark
 *   > what you do | role=inside good=v:wits,g:quick bad=v:looks stake=10 $0.2 | what is done
 */
return <<<'BOOK'
@ wire | The Late Wire | wire | 1.5 | 100 | 0 | roper,inside,table | open,x,recall,y,crisis,close | v=wits,courage g=quick,more
line: A betting room at the back of a hat shop, with telephones that go nowhere, and results that you have always heard already.
shape: They bet three times. Decide how the first two go, and the third looks after itself.
suits: Somebody who would like it in their hand by tonight, and thinks they are too sharp to be had.
roper: Brings them in off the street as if it were against the rules.
inside: Runs the counter, and has never seen you before.
table: Wins, loudly, and loses, more loudly.
raid: There is a whistle, and eleven people go through one window. The Osgoods have been hired as policemen before now, and enjoy it.
# open
text+ You go in through the hats. There is a door that looks like a wardrobe, because it was one. Behind it are nine men in shirtsleeves, a blackboard, a great deal of smoke, and eight telephones, not one of which has a wire that comes out of the other side of the wall. {Name} looks round. {They} takes {their} gloves off.
text+ Somebody is chalking up a race that is being run in 1908, if you were to look into it. "Gentlemen, they are off," says a voice from behind a curtain, and he begins to read it out, very fast, from a book. {Name} has hold of the rail.
# x
text+ {Name} puts down a small one, to see. You have some say in how it goes.
text+ "I shall only watch," says {Name}, getting out a note. The horse is called Second Thoughts.
> Let it lose by a nose. | role=inside good=v:wits bad=g:quick | The horse comes in second, and you say how sorry you are, and {Name} says no: no, {they} sees what {they} did.
> Let it win, small, and pay it out in silver. | role=inside good=g:free,g:bargain,v:looks | It is counted into {their} hand, coin by coin. It is surprising how heavy a little is.
> Let it win like a bell. | role=table good=g:quick,g:more,v:courage bad=v:wits $0.5 stake=8 | The room goes up. Somebody kisses {Name}. The money has to be brought out in a hat.
# y
text+ {Name} has seen how it is done. {They} thinks {they} has seen how it is done. The result comes down a wire, says the wire, two minutes before it comes down the other one.
text+ "And nobody else knows?" says {Name}, looking at the telephone as other people look at a pudding.
> Say that it only works for people with the nerve to stand still. | role=table good=v:courage,g:secret bad=v:looks | A man at the next table loses his nerve, as arranged, and runs out into the road.
> Tell {them} not to. Say that it is not for amateurs. | role=inside good=v:wits,v:blood,v:rank | The man at the counter looks {them} over, and says that he does not think so, sir. Or madam. He does not think so at all.
> Show {them} what you made last week. | role=roper good=g:more,g:quick bad=g:secret stake=6 | It is newspaper, under the top one. The top one is very good.
# close
text+ It is the three-thirty. It has all been run already, in two senses. {Name} has the bag on {their} knees, with both hands on the catch.
text+ "How much will they take?" says {Name}. The man at the counter looks round to see if anybody heard.

@ heir | The Lost Heir | drawing | 1.7 | 108 | 1 | inside,table | open,recall,x,recall,crisis,close | v=blood,rank g=free,first
line: There is a house, a fortune, and a young person with the right ears. All that is wanted is somebody of standing to stand behind them.
shape: They will question everything, and you twice. Have your own story straight, or do not start this one.
suits: Somebody who minds about families, and would like to be thanked by one.
inside: Is the heir. Must be able to eat an artichoke.
table: Is the old nurse, who knows the birthmark.
raid: A cousin comes through the French windows with a dog and a solicitor. The heir goes through the other ones.
# open
text+ The drawing-room is yours until six, when the people come back who live in it. There is a portrait over the fire, and under it, with exactly the same ears, is the heir. The ears took two hours. {Name} looks from the one to the other, and lets out a breath.
text+ "They have been working in a laundry," you say. The heir puts down a cup, very nicely, and then turns it round, just as the late Earl does in the portrait. {Name} grips your arm.
# x
text+ {Name} would like some proof. {They} says so as if it hurt {them} to.
text+ "One hears of such things being got up," says {Name}, walking round the heir, as you would a horse.
> Bring in the nurse. | role=table good=v:blood,f:kin | She drops the tray. "Master Aubrey," she says, or something of that sort, and has to be helped to a chair. There is not one of you with a dry eye, and one of you is being paid.
> Have the heir be rude to {them}. | role=inside good=v:rank,v:wits bad=v:looks | "Who is this person?" says the heir, of {Name}. Nobody could do that who had not been born to it.
> Show {them} the letters, in a box, with a ribbon round it. | role=inside good=g:secret,v:taste bad=v:blood | The letters are tied up, and stay so. It is the ribbon that did it. The ribbon is genuine.
# close
text+ There are certain expenses, until the thing is settled. The heir could not possibly mention them, and blushes, and looks out of the window. {Name} has taken out a pen.
text+ "I should like it to be known, later on, who it was that helped," says {Name}. It is quite dark now. They will be back at six.

@ paint | The Painting That Is Not | gallery | 1.9 | 112 | 1 | inside,table | open,x,crisis,y,close | v=taste,blood g=bargain,secret
line: Under a bad picture of some cows there is a very good one of something else. The man who owns it thinks that he owns some cows.
shape: You must not sell it. You must be made to. Everything that you say against it is worth money.
suits: Somebody with an eye, or who has been told so, and who likes to pay less than a thing is worth.
inside: Cleans one corner, and begins to shake.
table: Would like to buy it too, and has a hat that cost more than the frame.
raid: The owner is on the stairs. He has heard, and he has brought a dog, and somebody has gone out by the skylight with some cows.
# open
text+ It is a very bad picture. There are four cows in it, and one of them has been put in by somebody else. You have it on an easel, with its face to the wall, and {Name} is not to look. {Name} is walking up and down behind it, not looking.
text+ "I must ask you to forget that you were ever here," you say. The attic smells of turpentine and lamb chops. {Name} says that {they} has forgotten already. There is a lamp, and a cloth, and under the cloth some cows.
# x
text+ One corner has been cleaned. It is the size of a stamp. In it is a hand, and the hand is holding something, and whoever painted it did not usually do cows.
text+ {Name} has {their} nose a quarter of an inch from it. There is a small window there where there were cows. There is evening in it.
> "It is nothing. It is a student's. I should put it out of your mind." | role=inside good=v:taste,v:wits bad=v:looks | The restorer opens his mouth, and shuts it. He puts the cloth back over it with great care. {Name} has seen all of that, as it was hung there to be seen.
> Say a name. Only the one, and very quietly. | role=inside good=v:blood,g:secret stake=6 | You say it. {Name} sits down on a box of rags. It is a name that there are only eleven of.
> Tell {them} what it will fetch. | role=inside good=g:more,g:quick bad=v:taste,g:secret | You say a number. It is quite a good number. But there was something in the room before you said it, and there is not now.
# y
text+ Somebody else has come up the stairs. There is a hat, and under it is the other buyer, who has been told that there are some cows.
text+ "Ah," says the other buyer, who can only be here by accident. "How much for the cows?"
> Let the other one bid once, lose heart, and go. | role=table good=g:bargain,g:free,f:rival | "For cows? No," says the hat, and goes. {Name} has not breathed since it came in.
> Let them bid each other up. | role=table good=v:courage,g:more bad=g:bargain,g:free stake=14 | It goes up like a kite. {Name} has no idea of what {they} is saying now, but {they} is saying it louder.
> Have the other one say that {Name} would not know. | role=table good=v:taste,v:wits,v:rank | "I dare say that it is lost on your friend," says the hat. There is a silence. You could frame it.
# close
text+ The owner wants what he thinks is a great deal for four cows. {Name} is trying to look like somebody who likes cows.
text+ You have told {Name} to leave it alone. You have told {them} three times. {They} has a bag with {them}, all the same, that {they} did not have at lunch.

@ engine | The Fog Engine | workshop | 2.1 | 118 | 2 | inside,table | open,x,fault,recall,crisis,close | v=courage,looks g=first,more
line: It runs on fog. There is a good deal of fog in Harrow Cross, and nobody is charging for it yet.
shape: It will break down in front of them, and only you will be looking at why. Keep your head and read the machine.
suits: Somebody who has to be first, and would look well beside it in a photograph.
inside: Is the inventor. Has not slept, washed, or been believed.
table: Is from the coal people, and very worried.
raid: It explodes. It was always going to, and has been practised with a bag of flour.
# open
text+ It takes up most of the shed. It has a wheel, a funnel to let the fog in, nine brass taps, and a very small boy inside with a bicycle. {Name} takes off {their} hat to it.
text+ "Do not touch the blue one," says the inventor. {Name} puts {their} hand behind {their} back. The door is open to let the fog in, and the needle, very slowly, comes up off its stop.
# x
text+ The wheel is going round. You put a lamp to it, and the lamp comes on. Nobody says anything, and the fog goes in at the top.
text+ "How much of it is there?" says {Name}. You all look out at the fog.
> Let {them} start it with {their} own hand. | role=inside good=v:looks,v:courage,v:rank | {They} pulls the lever. The boy pedals as he has never pedalled. {Name} stands there with one hand on it, and has turned three-quarters on.
> Let in the man from the coal people. | role=table good=g:first,f:rival,g:secret | He looks at it. He has gone as white as a sheet. "How much," he says, "to break it up?"
> Read out what a ton of coal costs. | role=inside good=g:more,g:bargain bad=v:looks,v:courage | You read it out. You then read out what a ton of fog costs, and take your time over it.
# fault | rattle | It is rattling. A bolt is walking about on top of it by itself. From inside comes a sound very like a bell on a bicycle.
> Cough, loudly, until it stops. | right | You have a dreadful cough. It goes on until the bell has been found and sat upon.
> Turn up the lamp. | wrong | The lamp gets brighter. The bell rings again. {Name} counts it.
> Tighten the bolt. | wrong | You tighten it, and it was nothing to do with the bolt, and everybody has seen you find that out.
# fault | stops | The wheel has stopped. The needle has gone down like a man sitting. There is some heavy breathing, and it is not any of yours.
> "It has had enough. So would you have." Give it a moment, and a pat. | right | You pat it. It breathes. There is a crunch, as of an apple. In a minute or so the wheel begins to go round.
> Kick it. | wrong | "Ow," says the engine.
> Open the hatch, and look. | wrong | You look in. You shut it again, quite quickly. {Name} asks you what you saw.
# fault | backwards | It is going backwards. Fog is coming out of it. There is a good deal more of it in the shed than there was, and somebody has begun to laugh in the funnel.
> "It is giving us some back," you say. "It does that, when it is full." | right | {Name} writes it down. {They} asks if one could sell it twice.
> Shut off all nine taps. | wrong | There are only two of them that do anything, and one of those is the tea.
> Run. | wrong | You are half way across the yard before you see that you are the only one.
# fault | smoke | There is smoke coming out of it, and it smells of pipe. The inventor looks at you. The inventor does not smoke. The boy, it seems, has started.
> Lean on the funnel, and light a pipe of your own. | right | It is a very strong tobacco. You smoke all of it. By the end nobody could tell you which of you is on fire.
> Throw a bucket of water over it. | wrong | There is a cry from inside. It is not the cry of a machine.
> Say that it is steam. | wrong | "I thought that there was no steam in it," says {Name}. "I thought that this was the point."
# close
text+ The first hundred shares have not been printed yet. You could let {Name} have number one. There is a wet place on the number.
text+ The inventor would rather give it to the nation. {Name} has taken the inventor by the elbow, and is walking the two of them away from the nation.

@ order | The Order of the Heron | hall | 2.0 | 122 | 3 | roper,inside,table | open,crisis,x,recall,y,close | v=rank,looks g=free,secret
line: Very old, very quiet, and there is a cloak. One is not asked to join it. One is asked if one would mind being asked.
shape: Slow, and all of it depends on their not being quite good enough. The dues come at the end, and must hurt to mention.
suits: Somebody who would like something to put after their name, and could carry off a cloak.
roper: Wears the pin, and will not talk about it.
inside: Is the Grand Heron. Must not laugh.
table: Is somebody that they have wanted to know for years, in a cloak.
raid: Word comes that the Palace knows. The candles are put out, forty people take off their cloaks at once, and there is a fire door.
# open
text+ There are forty candles, and a banner with a bird on it. The bird is standing on one leg. So, you notice, is {Name}, without having been asked.
text+ "You will find that we are quite informal," says the porter, in knee breeches, taking {Name}'s hat from {them} on a cushion.
# x
text+ The Grand Heron comes down the steps, and looks at {Name}, for some time. "Is this the one?" says the Grand Heron.
text+ There is a form of words. {Name} has got it wrong, and has gone scarlet, and forty people are looking at their feet.
> Say that there has been a mistake, and begin to lead {them} out. | role=inside good=v:rank,f:laughed,v:blood bad=v:looks | You get as far as the door. "Wait," says the Grand Heron. It is the best "wait" that you have ever heard.
> Put the cloak on {them}. | role=table good=v:looks,g:free | It is blue, with a white lining, and it was made for a larger bishop. {Name} has seen {themself} in a window. {They} is not coming out of it now.
> Whisper to {them} who the man in the third row is. | role=table good=g:secret,v:wits,f:kin | You say who it is. It is not. {Name} bows to him, and he bows back, and it will be round the club by Friday that they know each other.
# y
text+ They vote with little stones. There is a dish, and a white stone for yes, and a black one. It is passed from hand to hand in silence.
text+ "It has to be all of us," says the porter to {Name}. "It nearly always is not."
> Let there be one black stone. | role=table good=v:rank,v:courage,f:rival bad=v:looks stake=10 | It makes a noise like a tooth. {Name} looks along the row, and wants it now as {they} has never wanted anything.
> Let it be all white, and let somebody weep. | role=table good=v:looks,g:free | An old man is crying in the second row. He has waited, he says, for so long to see it. He was here at four for the lamp oil.
> Have the dish dropped. | role=roper good=g:secret,v:wits bad=v:rank | Forty stones go all over the floor, and forty members go after them on their hands and knees. When you look at {Name} {they} is down there too.
# close
text+ "There is one other thing," says the porter, and stops, and looks at the ceiling. He cannot go on. You have to say it for him. There are dues.
text+ The cloak goes back into its box. It could be sent round. It all depends, it seems, on something that nobody in the room is able to bring themselves to mention.

@ ship | The Ship That Is Late | harbour | 1.2 | 92 | 0 | inside | open,x,crisis,close | v=wits,courage g=quick,bargain
line: The Marguerite is three weeks overdue, and everybody has given her up. You have just seen her, with a telescope, coming round the point.
shape: Short and quick, and you need only the one other person. There is no time to put anything right.
suits: Somebody who likes a bargain, and does not mind whose. It is for people in a hurry.
inside: Is the clerk who has not opened the telegram.
raid: The harbour bell. There is no harbour bell. By the time that somebody has said so you are round the point yourself.
# open
text+ It is a room over the harbour office, with one window, a telescope, and a clock that is louder than it should be. The people who own what is in her will take ten in the hundred for it, and be thankful. They shut in an hour. {Name} has {their} eye to the glass. There is indeed a ship.
text+ "Say nothing," you tell {Name}, on the stairs. "They think that she went down." {Name} says nothing. It is very loud. The clock on the landing says twenty to.
# x
text+ The clerk is looking at a telegram. He has not opened it. He is a man who finishes his sandwich first.
text+ On the other side of the glass a clerk is telling a man in black, who has been hired with the hat, how sorry he is. The telegraph has begun to click.
> Look at the clock, and say nothing at all. | role=inside good=g:quick,v:wits | You look at it. {Name} looks at it. The clerk has started on the crust.
> "It seems hard on them," you say. "The owners." | role=inside good=g:bargain,f:rival bad=g:quick | "Business is business," says {Name}. You had thought that {they} might say so. {They} has begun to feel in {their} coat.
> Sit on the telegram. | role=inside good=v:courage,g:secret bad=v:rank,v:blood stake=8 | You sit on it. The clerk looks for it. {Name} is looking at you with {their} whole face alight, like somebody who has been let off school.
# close
text+ It is nine minutes to. The clerk has wiped his fingers, and is feeling about on the desk. {Name} has it all in an envelope. {They} has it in both hands.
text+ Down on the quay somebody has shouted something, and pointed. In another minute anybody could know. {Name} is breathing through {their} mouth.
BOOK;
