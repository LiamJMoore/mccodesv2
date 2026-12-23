<?php
/*
 * The moments of the first story: the part of each chapter that the player plays. The rules are in engine/mods/StoryPlay.php.
 *
 *     @ chapter | early or late | what it is called            early: as soon as the chapter opens. late: once its work is done
 *     # name                                                   a scene. The first is always 'start'
 *     A paragraph. [finch=kept] A paragraph for those who did that. | A line typed on a card
 *     > What the button says -> scene ; key=value :: What is said about it afterwards.
 *     ? talk 0 > What the button says -> scene ; key=value :: note // other scene ; key=value :: note
 *
 * A scene with nothing to press ends the moment. Nothing here costs or pays: no money, no hospital, no heat. A test that fails
 * changes the words and still leads on. An early moment stands where the line ~ is in the chapter (scenes.php), or after it.
 */
return <<<'T'
@ 1 | early | One question
# start
She has not put the bottle down. "One question," says Mags. "I ask everybody. What did you leave behind you?"
> "Nothing that will follow me." -> nothing ; drink=nothing :: You told Mags that you had left nothing behind you that would follow.
> "A good coat and a bad name." -> coat ; drink=coat :: You told Mags that you had left a good coat behind you, and a bad name.
> Drink what is in front of you -> quiet ; drink=quiet :: Mags asked what you had left behind you. You finished your drink.

# nothing
"They all say that," says Mags. "It's generally the rent." She puts the cork back.

# coat
"How good?" says Mags. You tell her about the lining. She listens to all of it. She does not ask about the name.

# quiet
It is not a kind drink. You get to the bottom of it. "That's an answer," says Mags. "It's the one I'd have given."

@ 2 | early | Hold it or hit it
# start
The girl has stopped. She has a plaster through one eyebrow, and she is looking at your gloves, which are on the wrong hands.

"Do you want to hold it," she says, "or do you want to hit it?"
> Hold the bag for her -> held ; bag=held :: You held the bag for the girl at the gym, and did not let go of it.
? force 0 > Hit it as hard as you can -> swung ; bag=hit :: The first time you ever hit the bag it moved Mags Dunmore an inch. // sat ; bag=sat :: The first time you ever hit the bag, it hit you back.
? quick 0 > Ask her to aim at you, and get out of the way -> ducked ; bag=ducked :: You asked the girl at the gym to aim at you, and were not there when it arrived. // clipped ; bag=clipped :: You asked the girl at the gym to aim at you. She did.

# held
You put your shoulder to it. It is like leaning on a door with a horse on the other side. She gives it forty, and by the end of the forty you have slid all the way back to the wall.

"You didn't let go," says the girl. "They generally let go."

# swung
The bag goes up, thinks about it, and comes back. It is some time before the chain stops talking.

"Oh," says the girl. "There's somebody *in* there." Mags, who had hold of the other side, has been moved. She looks down at how far. It is about an inch.

# sat
It does not seem to have noticed. Then it comes back, in its own time, and sits you down on the boards as gently as a nurse.

Nobody laughs. The girl puts out a glove and pulls you up by it. "It does that," she says. "It did it to me for a month."

# ducked
The first one goes by your ear, and you hear it go. The second one moves your hair.

"Stand still," says the girl.

"No," you say. It is the best conversation that either of you has had all week.

# clipped
You get out of the way of the first one. It turns out that the first one was only there to show you where to stand for the second.

"Sorry," says the girl. "Sorry! You did ask." She has a wet sponge ready. You get the feeling that she always has.

@ 3 | early | Somebody on the stairs
# start
The stairs in this house creak on every step. They have started. Somebody is coming up with a lamp, humming, and it is one of Mags's tunes.

"That's her," says Finch. "That's her." There is a bed, a window, and a basin with a curtain round it.
> Put him behind the curtain, and hope -> curtain ; stairs=towel :: You hid Finch behind a curtain. His boots stuck out. Mags left an extra towel.
? quick 0 > Put him out on the sill, and the window down after him -> sill ; stairs=sill :: You kept Finch on a window sill, in his socks, while Mags told you about the towels. // cap ; stairs=cap :: You were half way through hiding Finch when Mags came in. You told her that the cap was yours, and put it on.
? talk 0 > Go out and meet her on the landing -> landing ; stairs=landing :: You met Mags on the landing, and talked about the gas until she went away. // sneeze ; stairs=sneeze :: You met Mags on the landing and told her that you were alone. Finch sneezed. He sneezed twice.

# curtain
Mags puts two towels on the bed. She looks at your chair, which is still warm. She looks at the curtain, which is shaking, and at the boots underneath it, which are not your size.

"I'll fetch another towel," says Mags.

# sill
He folds up like a ruler. When the door opens there is only you, admiring your view of a wall.

"There's a draught," says Mags. You say that you like one. She puts down the towels, looks at the window for longer than it deserves, and goes.

"There's a ledge," says Finch, when you have thawed him. "It's about that wide. I know all about that ledge."

# cap
You have got one leg of him out when the door opens. The rest goes after it by itself. You are left holding down a window, with a flat cap in your hand.

"That yours?" says Mags. You put it on. It would fit a boy of nine.

"It suits you," she says, and leaves the towels. She is not humming when she goes down.

# landing
You get there first, and ask her about the gas. It is a subject on which she has views. A quarter of an hour later you are holding the towels and she has forgotten what else she came up for.

Mags Dunmore does not forget things. You have a feeling that it has been put on your bill.

# sneeze
"Just you, is it?" says Mags. Just you, you say. Behind you, in the empty room, somebody sneezes. And then, because he is nervous, he does it again.

"You want to see about that cold," Mags tells you. She gives you the towels. "The pair of you," she says, half way down.

@ 4 | early | The man in the good gloves
# start
He is standing just where the light would be, if there were one. He is in no hurry. He has not taken off his gloves.
> "Tell him that I'm sentimental about my stairs." -> said ; alley=stairs :: You sent word to Aldous Crane that you were sentimental about your stairs.
? nerve 0 > Say nothing, and do not step back -> stood ; alley=stood :: A man in good gloves asked you a question in an alley. You looked at the middle button of his coat until he went away. // button ; alley=button :: A man in good gloves asked you a question in an alley. He took a button off your coat, very gently, and gave it to you.
? talk 0 > "What sort of a page?" -> page ; alley=page :: Crane's man wanted a page. You got him wondering what was on it. // columns ; alley=columns :: Crane's man wanted a page. You told him that you had never seen anything with columns in it. He had not said that it had columns.

# said
He thinks about it. You can watch it go in, and all the way down.

"That's not bad," he says. "I'll tell him that. He won't laugh."

# stood
You can hear the gutter. He takes one step, and there is not a great deal of room left for another. The middle button of his coat is level with your eyes, so you look at that, and go on looking at it.

"Hm," he says. It is the sound of a man putting something away to think about later.

# button
You do not step back. You do breathe in. He puts out a hand, takes hold of the top button of your coat, and turns it, quite slowly, until the thread gives.

He looks at it in his palm. Then he drops it into your breast pocket, and pats the pocket flat. "You'll want to sew that on," he says. It is much the most frightening thing that anybody has ever done to you.

# page
"With writing on," he says. "Lines. Down, and across." He has begun to frown. You see that nobody has told him what is on it, and that he has only this moment started to mind.

"What does it say?" says the man in the good gloves.

"If I'd ever seen one," you tell him, "I'd wonder that too."

# columns
"The torn sort," he says.

"I've never seen anything with columns in it," you say.

The gutter drips. "I didn't say columns," says the man in the good gloves. He says it without any malice. He looks like somebody who means to keep hold of a word all the way home.

@ 5 | early | What you had for breakfast
# start
A waiter puts a plate in front of you. There is one egg on it, and a great deal of white china.

"I ask everybody the same question," says Crane. "Men will tell you all about their courage. I would sooner know what they had for breakfast."
> "Toast. Burnt." -> toast ; plate=toast :: Aldous Crane asked what you had for breakfast, and you told him. He seemed to find it useful.
> "What did you have?" -> orange ; plate=orange :: Aldous Crane asked what you had for breakfast. You asked him back. It was an orange.
? wits 0 > Say nothing, and look over the table -> saucer ; plate=saucer :: You saw that Aldous Crane had something grey tucked under his saucer. He saw you see it. // doors ; plate=doors :: You counted the doors in Aldous Crane's restaurant. He told you that he used to do that.

# toast
"By whom?" says Crane, with real interest. You find that you do not want to tell him, and that you have already looked at the window, in the direction of the Lantern.

"Quite so," says Crane. He has not written it down. You would feel better if he had.

# orange
His knife stops. It is plain that nobody has ever done that.

"An orange," says Aldous Crane, after a time. He looks at his fingers as though there might be some left on them. For as long as it takes to say it he might be anybody. Then he picks the knife up.

# saucer
Two knives, two forks, salt, an egg. And his saucer is not sitting flat. There is a corner of something underneath it. It is grey, and it is face down.

He moves the cup half an inch, and the corner is gone. "A bill," says Aldous Crane. There are no prices in this restaurant, and nobody in the city sends him bills.

# doors
You find four ways out. One of them has a waiter standing in it, and he is not carrying anything.

"You are counting the doors," says Crane. "I did that for years. It is the people one ought to count."

@ 6 | early | An inch
# start
The bed, the chair, the soap. Whoever it was had beautiful manners. They had wiped their feet.
> Move everything an inch to the right -> back ; search=back :: Somebody moved everything in your room an inch to the left. You moved it back.
> Leave it all where they put it -> stay ; search=stay :: Somebody moved everything in your room an inch to the left. You got used to it.
? wits 0 > Work out what it was they wanted to know -> sat ; search=sat :: You found out that whoever searched your room had sat down in your chair for a while, to see what it was like. // tooth ; search=tooth :: You searched your own room for whatever somebody else had been looking for. You found a tooth.

# back
It takes an hour, and at the end of it nothing looks right at all. You stand in the middle of the floor and doubt the basin.

"You've missed the soap," says Mags, in the doorway.

# stay
You live in it as it is. You walk into the chair every night until Thursday. After that you have to admit they had a point about the bed.

"Suits the room," says Mags, looking round the door.

# sat
Dust does not lie. The case has been lifted down, and put back. The coat has been held up by its shoulders. And then somebody turned your chair to the window, and sat in it, long enough to leave the mark of two heels.

They had finished looking by then. They were only finding out what it was like to be you. You do not mention that part to anyone.

# tooth
You go over the whole room on your hands and knees. You find a dime, two pins and a tooth. It is not one of yours. It does not look recent.

"Leave that," says Mags from the door. "I know whose that is."

@ 7 | early | Four columns
# start
| 3 March. Tea. 40. M.B.
| 9 June. Tea. 40. M.B.
| 20 June. Tea. 90. M.B.

He waits. It is the kind of silence that he is paid for. "Well?" says Calloway. "What do you see?"
> "Somebody is fond of tea." -> fond ; page=fond :: You told Inspector Calloway that somebody was fond of tea. So had the jury.
> "Why do you pay for your coffee? None of the others do." -> coffee ; page=coffee :: You asked Inspector Calloway why he always paid for his coffee. He began to tell you.
? wits 0 > Look at it until it says something -> june ; page=june :: You looked at Finch's page for a long time, and saw that something had happened to somebody in June. // tea ; page=tea :: You looked at Finch's page for a long time. It went on saying tea.

# fond
"Yes," says the Inspector. "That is what the jury said."

# coffee
He looks at the coins in his hand. "So there's one thing," he says, "that I," and there he stops. You have never known him to start a sentence without having finished it beforehand.

"It's a nickel," says Calloway. "A man should be able to manage a nickel."

# june
"It's the same tea," you say. "It's the same M.B. Something happened to them in the middle of June."

He turns his cup until the handle is pointing at you. "She got married," says Calloway, "to somebody with a position to lose. I was at the wedding." He lets you look at the ninety for a while longer. "You don't know what that is yet. But you did see June. I was a month seeing June."

# tea
You look until the letters come apart. It goes on saying tea.

"I had it for a month before it said anything to me," the Inspector tells you. "And I had been at M.B.'s wedding."

@ 8 | late | The street with the door in it
# start
You get off with three people who are going home. The street is where the page said it would be, and so is the door. The man outside the door is reading a newspaper. He has been on the same page since you turned the corner.
> Buy a paper of your own, and sit down across the street -> bench ; blind=bench :: You sat across the street from Crane's other office with a newspaper until it was dark, and counted the shadows on the blind.
? talk 0 > Ask him the way to the station -> way ; blind=way :: You asked Crane's man the way to the station. He took such care not to let you see the letter box that you noticed the letter box. // ticket ; blind=ticket :: You asked Crane's man the way to the station. You had only just come from it. There was a ticket in your hat.
? quick 0 > Go round to the back, and up -> sky ; blind=sky :: You looked down through a skylight on Aldous Crane's other set of books. Somebody was hanging a picture over them. // cabbage ; blind=cabbage :: You fell off the back of Crane's other office into a crate of cabbages. They blamed a cat.

# bench
You read it four times. You could tell anyone who asked about the price of herring. When it gets dark a lamp goes on behind the blind, and you count the shadows, and then you count the hats, and the sums do not agree. One of them has two hats, or one of them is a coat stand.

# way
He tells you. He tells you very well, with the turnings, and draws it for you in the margin of the paper. He could not have been nicer. But all the time he is doing it he keeps one shoulder in front of the letter box.

So there is a letter box. So things come here by post.

# ticket
"You've just come from it," says the man. He nods at your hat, where your ticket is. "It's behind you. It's the big thing with the trains."

He watches you all the way to the corner, to be sure. He has to turn his back on the door to do it. You see it open in the window of the shop opposite, and you see who comes out.

# sky
There is a skylight, and it has not been cleaned since they built it. Under it are a stove, some chairs, and a safe as tall as you are. A man on a ladder is trying to hang a picture in front of it. It is a harbour. It is raining on you, but it is not raining in there.

# cabbage
There is a drainpipe. Then there is a cat. Then there is not a drainpipe. You lie in a crate of cabbages, and for a minute or two you do your best to be one.

"Cat," says a voice on the other side of the wall. "That's the third this week," says another. It is worth knowing. They are not men who come out and look.

@ 9 | late | Somebody has to say something
# start
Nobody wants to be the first to sit down. There are the people that you asked, and the people that they asked. Mags has put out five glasses, and has filled four of them.

[crane=took] "Well?" she says to you. "Is it you that tells them, or is it him?"

[crane=refused] "Well?" she says to you. "They've come to have a look at you. Say something."
[crane=took] > Put Crane's envelope on the table -> owned ; chairs=owned :: You put Crane's envelope on the table in front of everybody, and told them how much had been in it.
[crane=took] > Keep it to yourself, for now -> hid ; chairs=hid :: You did not tell the others about Crane's envelope. Mags noticed that.
[crane=refused] > Tell them how much he offered, and that you do think about it -> honest ; chairs=honest :: You told the others what Crane had offered you, and that you thought about it at night.
> "If anybody would sooner go home, go home." -> home ; chairs=home :: You told everybody at the back table that they could go home. Finch got as far as the door.
? talk 0 > Tell them what is in those books -> speech ; chairs=speech :: You stood up at the back table at the Lantern and told them what was in Crane's books. Nobody touched their glass until you had finished. // mumble ; chairs=mumble :: You stood up at the back table at the Lantern to make a speech. You got as far as the word tonight.

# owned
It is empty, and it is good paper. You tell them the figure. Somebody whistles.

"Is there any left?" says somebody else, and there is not, and they laugh, and that is the end of that. Mags fills the fifth glass right up to the top.

# hid
You talk about tides instead. Finch, who knows, studies his tables. When you look round, the fifth glass has been filled. It is not quite as full as the others.

"There's time yet," says Mags, very low, going by with the bottle.

# honest
You say the figure, and you say that there are nights when you can see it. Nobody tells you what you ought to have done.

"I'd have had his arm off," says somebody at last. Everybody breathes out. Mags fills the fifth glass.

# home
There is a scrape. It is Finch. He gets as far as the door, puts on his cap, takes it off, and stands looking at the handle.

"I just wanted to see if I would," says Finch. "I just wanted to see." He sits down again. Nobody else had moved. Mags fills the fifth glass.

# speech
You had not known that you were going to. You tell them that it is not money. It is everybody they know, each with a figure beside them. By the end you are speaking quite quietly, and they have all leaned in.

"My mother's in there," says somebody. "She must be." Mags fills the fifth glass, and has to have two goes at it.

# mumble
"Tonight," you say, and find that there is nothing behind it. They look at you, very kindly, all of them. It lasts about a year.

"Hear, hear," says Finch. "Hear, hear." He means it. He bangs on the table, and then they all do. Mags fills the fifth glass.

@ 10 | late | The night
# start
It is a quarter past two. The van says LAUNDRY on the side, and that is one more thing that Mags is not discussing. Across the yard the harbour office is dark, except for one window that somebody has forgotten.

"One of us stops with the van," says Mags. "One keeps a look out. And you want somebody up there with you to hold the lamp."
> "Finch. He knows what they look like." -> yard ; up=finch :: You took Finch up with you, to hold the lamp.
> "You, Mags. Nobody ever asks you what you are doing." -> yard ; up=mags :: You took Mags up with you, to hold the lamp.
> "I'll hold my own lamp." -> yard ; up=alone :: You went up to Crane's safe by yourself.
[chairs=hid] > Tell them about the envelope, before you do anything else -> van ; chairs=late :: You told the others about Crane's envelope in the back of a laundry van, at a quarter past two in the morning.

# van
It sounds very small, said in a van. Nobody answers for a bit. The rain goes on overhead.

"He's paid for the drill, then," says somebody. It starts at the back, and then all of them are laughing, with their hands over their mouths, and the van is rocking on its springs.

"There," says Mags, to the windscreen. "That's what I was waiting for. Now who's holding the lamp?"
> "Finch. He knows what they look like." -> yard ; up=finch :: You took Finch up with you, to hold the lamp.
> "You, Mags. Nobody ever asks you what you are doing." -> yard ; up=mags :: You took Mags up with you, to hold the lamp.
> "I'll hold my own lamp." -> yard ; up=alone :: You went up to Crane's safe by yourself.

# yard
[up=finch] "Me?" says Finch. "Me?" But he has the lamp already, and he is holding it as if it were full to the brim.

[up=mags] Mags looks at you for a moment. Then she takes off her good shoes, puts them side by side on the seat, and picks up the lamp.

[up=alone] "Suit yourself," says Mags. She gives you the lamp. She has trimmed it for you.

There is a side door, and there is a watchman. He has a torch and a cape and a very regular walk, and he will be round the end of the coal store in a minute.

[crane=refused] There is another one behind him. That is what comes of refusing people.
> Stand in the rain until he has gone by, and gone by again -> rain ; watched=rain :: You stood in the rain for forty minutes, until you knew the watchman's walk better than he did.
? quick 0 > Do the lock before he gets there -> lock ; watched=lock :: You were through the side door of the harbour office while the watchman was still looking at the coal. // coal ; watched=coal :: The lock on the side door gave you away. You went into the harbour office down the coal hole.
? talk 0 > Let him find you, with a laundry basket -> basket ; watched=basket :: The watchman carried your laundry basket up to the second floor for you. // starch ; watched=starch :: The watchman at the harbour office kept you ten minutes on the subject of starch.

# rain
You learn him by heart. Eleven steps, a cough, nine steps, a look at the water. On the third time round you go in behind the cough.
> Up to the second floor -> safe

# lock
It is an old lock, and it has been waiting for somebody to be polite to it. The door shuts behind you. You hear him go past on the other side: eleven steps, and a cough.
> Up to the second floor -> safe

# coal
The lock shrieks. The torch swings round. But nobody puts a guard on a coal hole, and by the time he has finished looking at the door you are underneath it, and black to the eyebrows.

"Rats," says the watchman, in the yard. He sounds sorry for them.
> Up to the second floor -> safe

# basket
"At this hour?" says the watchman. It is for the early boat, you say, and forty tablecloths. He looks at you, and he looks at the rain.

"Give us that," he says, and he carries it up two flights for you, puts it down outside the very door, and wishes you a good night.
> In at the door -> safe

# starch
He is delighted to see you. He was in laundry himself, before his chest. He has a great deal to say about starch, and he says it, and you stand there and nod with the rain going down your neck.

"I mustn't keep you," he says at last, and unlocks the door.
> Up to the second floor -> safe

# safe
There is a carpet. There is a desk with nothing on it. There is a painting of a better harbour, with grey ships in it and a clean sky, and it is hanging a little crooked.

Behind it is the safe.
[up=finch] > Let Finch listen to it -> finch ; safe=finch :: Finch opened Aldous Crane's safe by listening to it. He said that he had only ever been caught at that the once.
[up=mags] > Ask Mags if she would mind -> mags ; safe=mags :: Mags opened Aldous Crane's safe with a hairpin and a word that you had not heard before. You were asked to forget both.
? force 0 > Use the drill -> drill ; safe=drill :: You drilled Aldous Crane's safe, a turn each time the watchman coughed. // loud ; safe=loud :: You drilled Aldous Crane's safe. They heard it on the boats.
? wits 0 > Think what number a man like that would use -> number ; safe=number :: The number of Aldous Crane's safe was painted on the picture in front of it. // thumb ; safe=thumb :: You guessed at the number of Aldous Crane's safe eleven times, and then you leaned on the handle. He had not locked it.

# finch
He takes off his cap and lays his ear against the door. His face goes quite smooth. It is the first time that you have ever seen him not nervous.

"I was caught at this," he says. "I was only ever caught at this the once." It opens. He does not say it again.
> Take what is in there -> out

# mags
"I don't know how you mean," says Mags. She gives you the lamp to hold, takes out a hairpin, puts her shoulder between you and the lock, and says something to it that you had not known she knew.

The door swings open. She puts the pin back in her hair. "You never saw that," says Mags.
> Take what is in there -> out

# drill
You take it a turn at a time, on the cough. Eleven steps, cough, turn. It is a kind of music, if you are not in a hurry. When it gives there is no more noise than a cork.
> Take what is in there -> out

# loud
It screams like a tram. Down on the water somebody shouts to know if they are all right. You go on, because there is nothing else to do, and it gives, and the silence afterwards is so thick that you can hear the watchman thinking.
> Take what is in there -> out

# number
You think about a man who cuts his food very small. He would never write it down, and he would never trust himself to remember it. You lift the lamp to the painting. In the corner, where the date should be, are six figures, and there is no month with that many days in it.
> Take what is in there -> out

# thumb
You try the year. You try the price of the drill. On the eleventh go you lean on the handle, to have a rest, and it goes down. It was never locked. It had not entered his head that anybody would come up here and try.
> Take what is in there -> out

# out
There they are, four of them, in green cloth. They are lighter than you had expected. And there is a step on the stairs, and it is not eleven of anything. It is somebody coming up in a hurry.
> Go out by the window, on to the roof of the van -> window ; left=window :: You left the harbour office by a second-floor window, on to the roof of a van.
> Go down past him, with the books under one arm -> stairs ; left=stairs :: You walked down the stairs of the harbour office with Crane's books under your arm, and said good night to the watchman.
? nerve 0 > Put the painting straight first -> straight ; left=straight :: You stopped to put Aldous Crane's painting straight, with somebody coming up the stairs. // crooked ; left=crooked :: You stopped to put Aldous Crane's painting straight, and it came down on your head.

# window
It is further than it looks. The roof of the van takes it well, on the whole. It has had the word LAUNDRY on it for one night, and now it has a dent in it for good.

[up=mags] Mags comes down after you, stockinged, with the lamp still lit. "Mind the paint," she says.

[up!=mags] "Mind the paint," says Mags, from the cab. The engine is already running.

# stairs
It is the watchman, with a mug in each hand. "I thought you might like a cup," he says.

You drink it. You have to. You stand there on the stairs at three in the morning with everybody in the city under your arm, and you say that it is just what you wanted, and it is.

# straight
You do not know why. It has been bothering you ever since you came in. You hold it by the two bottom corners and get it level, with the step on the landing, and the step at the door. Then you go out along the ledge as the door opens.

He never knew how it was done, they tell you afterwards. What upset him was that somebody had tidied up.

# crooked
It comes off its hook, and you wear it, like a collar. That is how the watchman meets you. He sees a harbour coming at him through the dark, with somebody's head sticking out of the sky.

He was very good about it, but he has given up the drink. You left the painting on the landing. It had suited you.
T;
