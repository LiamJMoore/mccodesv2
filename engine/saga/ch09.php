<?php
// The Fourth Column, chapter 9. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 9 | Down the Shaft | Slagworth | city=9 level=50 act=2 thing=tally
is: Two hundred and twelve people are paid at a pit that says it employs ninety. Finch's wife has been counting the plates.

# start | pic=pit who=nora
"You'll be the friend," says Nora Finch.

She is five foot nothing with a ladle in her hand, and she runs the canteen at Slagworth Main. She is looking past your shoulder at her husband, who is trying to be a coat stand.

"Hello, Nora," says Finch. "Hello, Nora."

"Eight years," says Nora. "He went out for a newspaper. He sent me the *newspaper*. He posted it." She fills a bowl and bangs it down, and then fills a second and puts it down much more quietly in front of an empty chair. "Sit down, Toby, you're thin. I didn't write for your sake. I wrote because I can count."

She has it all in an exercise book. The pit has ninety names on its books. She sends down two hundred and twelve dinners. The plates come back clean, and nobody has ever come up to say thank you.

"I put a note under a potato," says Nora. "Last month. I put WHO ARE YOU. It came back underneath the gravy." She has kept it. It is written in coal.

| We are the ones who were ready.
> Go down and see -> down ; need=city:9 :: Nora Finch was sending two hundred and twelve dinners down a pit with ninety men in it. She had put a note under a potato, and somebody had answered.

# down | pic=pit who=nora
There is a cage, and there is a man on the cage, and there is a book to sign. None of those is any good to you.

"There's the old workings," says Nora. "They come up behind the chapel. My first husband went down there for a bet." Finch looks up. "Before you, Toby. I never told you, because you never asked." She pushes the salt over to him. "There's water coming in on the low level. They've known about it for a month. The office has stopped ordering lamp oil past Friday. Now why would anybody do that?"

You can think of one reason. So can Nora. She has already packed bandages.
> Go in by the old workings -> level ; need=under:2 ; went=old :: You went into Slagworth Main behind the chapel, by the old workings, with a candle in your hat and Nora Finch's ladle in your belt.
? graft 2 > Sign on as a miner and go down with the shift -> level ; went=shift :: You signed on at Slagworth Main under a dead man's name, and dug coal until they stopped looking at you. // level ; went=shift ; hosp=6 :: You signed on at Slagworth Main under a dead man's name, and very nearly earned it.
> Have friends on the winding gear, whatever happens -> level ; need=gang|crew|cash:150 ; went=friends ; winding=yes :: You put your own people on the winding gear at Slagworth, and went down in the cage like a lord.

# level | pic=gallery who=nora
There is a gallery at the nine-hundred-foot level that has electric light. It has desks in it.

There are two hundred and twelve people at them, in rows, in good clothes that have gone at the elbows. They are copying cards. The coal goes past the end of the room on a belt, and nobody looks up. This is where the Reading Room keeps its second set. You ought to have known there would be a second set.

[ship!=box] A young man looks at you, and then takes off his glasses and looks again. "You're not from the office," he says. "Is it still summer?"

[ship=box] A young man looks at you, and then takes off his glasses. You know his face. You had him down in a column of seven, off Skerrin. "I got ashore on a hatch," he says. "They sent another boat."

"Are you prisoners?" you say.

They discuss it. Nobody is quite sure. There is no lock on anything. Each one of them had a card to say that if they left, something would come out, and each of them had looked round at the others, and thought that *they* must be here because they had done something really bad.

Then somebody at the back says, "Listen." It has been going on for some time. It is a small sound, and very wide. It is water.
> Look at the lie of the place first -> choice

# choice | pic=gallery who=grieve
At one end is the cage, that takes thirty at a time. At the other is a steel door, with an open book stamped on it, and behind the door are the names: everyone who was ever sent for, for forty years, and where they went, and who to write to.

The water will be at the desks in about an hour. You can do that sum in your head. So can they.

[grieve=fed] "I'll take the gate," says somebody behind you, in a voice like a drawer opening. Hollis Grieve has followed you down nine hundred feet in a borrowed helmet and his good gloves. "I'm no reader," he says. "But I can hold a gate." He looks at the water. "I'd think about it after," he says. "But I'd hold it."

[grieve=let] There is somebody on the cage gate already, a big man in good gloves, letting them through by tens, very civil. "They gave me a job down here," says Hollis Grieve. "Watching. I've watched for four months. You were right not to run after me that night. I'd nothing to tell you then. I've something now. There's no second trip in that engine."

[grieve=beat] The cage gate is jammed, and there is a big man in good gloves with his back against it, holding it open. Hollis Grieve sees you. He does not say anything about dustbins. "Get on with it, then," he says. "I can't do this all day."
> Get the people up, all of them, and let the names drown -> men ; pit=men ; mercy+2 :: You brought two hundred and twelve people up out of Slagworth Main. The names of everybody who had gone before them are still down there under the water.
> Go for the names. Two hundred people can find their own way to a cage -> books ; pit=books :: You went for the steel door at Slagworth. Somebody had to know where they had all gone, you said. You were quite right. It is not a comfortable thing to have been right about.
? wits 3 > Read the names out. Have two hundred and twelve clerks take one each -> chorus ; pit=both ; mercy+3 :: At nine hundred feet, with the water coming in, you gave every clerk in Slagworth Main one page to learn by heart. // men ; pit=men ; mercy+2 :: You tried to have the names taken down by two hundred and twelve clerks at once. It was a good idea. The lights went out in the middle of the letter C.

# men | pic=pithead who=grieve
Thirty at a time, and thirty at a time. The last cage has forty-two in it, and Grieve is not one of them, because somebody has to work the gate from below.

[grieve=fed] You go back for him. It isn't a decision. You go down on the hook with a rope round you and find him up to his chest, holding a gate with nobody left to go through it. "I thought about it," he says, with his teeth knocking together. "During. That's new."

[grieve=let] You go back for him, on the hook, with a rope. He is standing on a desk with his hat on. "I wondered which it'd be," says Grieve. "I said to myself, it was you let me finish my round."

[grieve=beat] You send down the hook. It comes up with his gloves tied to it, the mended ones, buttoned together in a pair. You have never been able to decide whether it was a message or whether they had simply got in his way.

On the pithead two hundred and twelve people are standing in the snow, blinking. One of them has begun telling the next what it was that he did. It was a bicycle. The other one stares at him, and starts to laugh, and cannot stop.
[grieve=beat] > Get them into the canteen -> home ; grieve=dead
[grieve!=beat] > Get them into the canteen -> home ; grieve=friend

# books | pic=pithead who=grieve
You have the door open in ten minutes, and the names in a coal sack in fifteen. There are eleven thousand of them.

By the time you are back at the cage the lights are out. There is a great deal of shouting, and you do not hear it for very long.

One hundred and sixty of them came up. Hollis Grieve held the gate for all of those. He was not one of them.

You will write to eleven thousand families, and tell them where to look. You will do it for years, and people will thank you for it, with their whole hearts, by every post. And there will be fifty-two letters that you keep putting back at the bottom of the pile.
> Get them into the canteen -> home ; grieve=dead

# chorus | pic=gallery who=nora
"Pages!" you shout. "One each! Read it, learn it, drop it, and get in the cage!"

There is a silence, of the sort you get in a library. And then two hundred and twelve people who have been made to copy down other people's names for years stand up. They are extremely good at it. They come past the steel door in a line and take one page apiece, and go up into the dark, thirty at a time, muttering.

It takes them the whole night in the canteen to say it all back. Nora writes. Finch writes, with both hands. Eleven thousand names, and where they went. When somebody sticks, the rest of the room waits, and somebody pours them tea.

[grieve=fed] Hollis Grieve, who came up last with the rope in his teeth, had learned a page as well. He cannot read very well. He had got the clerk beside him to say it to him, twice.

[grieve!=fed] Hollis Grieve came up last. He had only got four names by heart, he says. He was busy. But he says them.
> Get some sleep. Then go home -> home ; grieve=friend

# home | pic=pithead who=nora
"I'll have him for a month," says Nora Finch. She means Toby, who is asleep with his face on the exercise book. "On approval. You can have him back for whatever it is you're all doing. But he brings his own newspaper."

She gives you a brass tally. Every miner takes one down and hangs it up again when he comes back, so they will know. This one has no number on it. She had it made.

You have a long wait for the train, and time to think.

[read_mags=yes] You think about a box of cards in white, in pencil, twenty-two years of them. And you think about one that was not true.

[read_mags!=yes] The young man with the glasses had told you something in the cage. He had taken a room, he said, his first night in the city. Over a bar. A very kind woman. She never even asked him for money. Half of the people in that gallery had started to nod.

It is four stops to Harrow Cross. You had better have this out with her.
> Go home to the Lantern -> mags ; need=city:1 :: Half the people down that pit had once spent a night in the same room over the same bar.

# mags | pic=lantern who=mags
She has the chairs up on the tables. It is the only time you have ever seen the Lantern with nobody in it. The hat is on the bar.

"You've got a face on you," says Mags, "like somebody who's been to Highmere."

You say nothing. You have learned how from her.

"It was the lease," she says. "I was twenty-nine. They wanted to know who came in on the last train, that was all. Just what I noticed. I notice things, I'd have noticed anyway. I never knew where it went." She is wiping the same glass that she was wiping a minute ago. "That's not so. I knew by the third year. And then I had a lodger who read the labels on the bottles, and I put down *lonely*, and I put down *no wind*, because it was true, and I thought, where's the harm."

She puts the glass down.

[box=shut] You bring out a steel box and set it on the bar between you. You say that you have not looked in it. For a moment there is nothing on her face at all, and then there is everything, twenty-two years of it, and she has to hold on to the pump.

[box=opened] "You put that there was nothing here for them," you say. "On mine." "Well," says Mags. "I'd got tired of being right."

[box=left] "There's a box with my name on," she says. "I expect you saw it. I expect you've been wondering how to say." You have been wondering for some time.
> "You're the only one who ever left a lamp on for me." -> forgave ; mags=forgiven ; mercy+1 :: You had it out with Mags, over the bar, with the chairs up. When it was all said you took a cloth and dried the other glasses.
> "I'll stop on upstairs. I won't be stopping down here." -> cool ; mags=cool :: You had it out with Mags, over the bar, with the chairs up. You kept the room. You stopped coming down in the evenings.
> "Take the hat. I'm going." -> gone ; mags=left :: You had it out with Mags, over the bar, with the chairs up. You were out of the Lantern in ten minutes, with one bag, which was how you came.

# forgave | pic=lantern who=mags
She does not say thank you. It would be a liberty. She pours two, and turns the sign on the door to CLOSED, which nobody had known that it could do.

"I'll tell you what I've never told a soul," says Mags. "After he went, I sent them rubbish. Six years. Any old thing. I sent them the vicar's shoes. I thought, I'll jam it up." She drinks. "And then you walked in, and I thought, not that one. They can have the Lantern. They can't have that one."

It is getting light. Out on the street the first people of the day are going past with their collars up, carrying whatever it is that they carry.

"There's somewhere up the mountain," says Mags. "Calloway knows. You want to ask him about his sister."
> Leave the lamp on -> end

# cool | pic=lantern who=mags
"That's fair," says Mags.

She has your key cut again in the morning anyway. For some weeks you pass on the stairs, and you say good evening. She puts a plate outside your door, and you eat it, and leave the plate outside. It is not forgiveness, and neither of you mistakes it for that. But she goes on leaving the plate.

One night there is a note underneath it, in pencil, on a white card. She must have thought hard about using one. ASK CALLOWAY ABOUT HIS SISTER. UP THE MOUNTAIN. M.
> Go and ask him -> end

# gone | pic=rain who=mags
The hat stays on the bar. You get as far as the end of the street, and look back, which you had not meant to do. She has put on every light in the place.

You take a room by the gasworks. It has a bed, a basin and a view of a wall. The landlord looks at your money, and does not look at your shoes.

After a week a card comes under the door, white, in pencil. It has no greeting, and no name. ASK CALLOWAY ABOUT HIS SISTER. You would know the writing anywhere. You have it in your pocket for days before you go.
> Go and ask him -> end
T;
