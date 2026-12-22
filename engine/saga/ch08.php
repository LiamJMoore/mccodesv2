<?php
// The Fourth Column, chapter 8. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 8 | A Catalogue of Human Need | Saint Orrin | city=8 level=42 act=2 thing=drawer
is: Every machine was somebody's good idea. This one's inventor still gives a lecture on it, on Tuesdays.

# start | pic=lecture who=quire
The lecture hall has seats for three hundred. There is you, there is a woman who has come in to get warm, and there is Finch, taking notes in two notebooks.

"Suppose," says Dr Anselm Quire, "that a man is cold." He is very old and very thin and has chalk on his eyebrows. "He is cold in Cinderford. In Highmere there is a coat that nobody wears. The coat does not know about the man. That is all that poverty is! It is a filing error."

He pulls down a chart. It is a drawing of a cabinet with fourteen drawers, and in the drawers are cards, and on every card there are four columns.

| What they have done. What it would fetch. When it is due.
| And in the fourth: What do they need?

Finch has stopped writing in both of the books.

"I had it built," says Dr Quire. "We had forty thousand cards. There was a girl at every station, just asking people. You would not believe what they'll tell you if you ask them. It was the kindest thing that anybody ever made." He looks at the chart as if it were a photograph of a child. "It went wrong, of course. It went to another department. I have never quite liked to ask."
> Stay behind and tell him where it went -> told ; need=city:8 ; quire=told :: You stayed behind after Dr Quire's lecture and told him what had become of his filing system.
> Ask him how it worked, and let him be proud of it a little longer -> asked ; need=city:8 ; quire=gentle ; mercy+1 :: You did not tell Dr Quire what had become of his filing system. You asked him how it worked, and he drew it for you on the back of your ticket.

# told | pic=lecture who=quire
You put it down on the lectern one card at a time. The side gate, the second page. The key on the nail. *You need only lie down.*

He reads all of them. He has the sort of mind that has to.

"But these are perfectly correct," says Dr Quire. He takes his glasses off. "That is the system. Fourth column. What does she need? She needs her mother not to be hurt. It's all quite... I see. I see. They've only turned it round." His hands have begun to pat about on the desk for something that isn't there. "It says what everybody needs. So of course it says what everybody will do. I never thought of that. I had forty clever people in the room, and we were all so *happy*, and not one of us thought of that."

He sits down on the edge of the platform. The woman who came in to get warm gives him half her bun.
> Ask him how to find one card among so many -> library

# asked | pic=lecture who=quire
He draws as he talks. Fourteen drawers, a thread for every town, a cross-reference for a cousin or a creditor. It is beautiful. It is like watching somebody describe a bridge.

"Anyone can put a card in," says Dr Quire. "The art is to get one out. You would need the Concordance." And then, not looking up from the ticket: "You are being very kind. People are, now. I am old, but I read the newspapers, and I taught logic for forty years. It is not being used for coats, is it?"

"No," you say.

"No," says Dr Quire. He finishes the drawing all the same, and signs it.
> Ask him where the Concordance is -> library

# library | pic=library who=quire
The Concordance is chained up in the old library, on the ninth floor. It is a book the size of a door, and it gives you the place of any card, anywhere, if you have got the name.

Saint Orrin does not lend. It does not let you in, either. The librarian is called Proctor Lune, and she has a sword.

"There are three ways to read in this library," says Proctor Lune. "You may have a degree. You may make a gift to the collection. Or you may dispute the matter in the yard at dawn. Nobody has disputed the matter for some time." Behind her there is a stain on the flagstones, and a small brass plate.
> Make a gift to the collection: something old, from under the ground -> concord ; need=relic:2 ; give=relic:2 ; reader=gift :: You gave the library at Saint Orrin something out of the tunnels, and they gave you a chair, a lamp and a sharp look.
> Pass the entrance paper like anybody else -> concord ; need=course|cases:3 ; reader=scholar :: You sat the entrance paper at Saint Orrin. One of the questions was about you, though you do not think they knew it.
? force 3 > Dispute the matter in the yard at dawn -> concord ; reader=duel :: You disputed the matter with Proctor Lune in the yard at Saint Orrin, at dawn, in your socks, and were admitted to read. // stitches ; reader=duel ; hosp=10 :: You disputed the matter with Proctor Lune in the yard at Saint Orrin. There are now two brass plates.

# stitches | pic=library who=quire
She puts four stitches in you herself. It appears to be part of the duties.

"You are the first to dispute it in eleven years," says Proctor Lune, biting off the thread. "The others all went for the degree." She considers you. She has eyes like a card index. "It would be a poor sort of library that did not let in somebody who wanted it as badly as that. One hour. Do not lick your fingers."
> Go up to the ninth floor -> concord

# concord | pic=library who=quire
You can look up one name.

It isn't a rule. It is only that the book is so large and the light so poor, and that it takes an hour to follow one thread to its end, from town to town, through every person who has ever owed that person anything. By the time you have done it for one, you understand what the Reader does all day. You understand something worse as well, and it is that it is *interesting*.

Dr Quire turns the pages for you. His cuffs leave chalk on them.

"Whose?" he says.
> Mags Dunmore -> look ; pulled=mags :: There was time to look up one name in the Concordance at Saint Orrin. You looked up Mags.
> Inspector Calloway -> look ; pulled=cal :: There was time to look up one name in the Concordance at Saint Orrin. You looked up Inspector Calloway.
> Emmett Lark, the lodger with the hat -> look ; pulled=lark :: There was time to look up one name in the Concordance at Saint Orrin. You looked up a dead man with a hat.
> Your own -> look ; pulled=self :: There was time to look up one name in the Concordance at Saint Orrin. You looked up your own.

# look | pic=cards who=quire
[pulled=mags] | DUNMORE, Margaret. Has done: kept the lease, by sending in a card on each lodger. Twenty-two years.
[pulled=mags] | Needs: for one of them to have been all right.

[pulled=mags] You read it for the whole of your hour. There is a line ruled under it, and the last entry is dated the week after you arrived. It says: *No longer reliable. Has become fond of one.*

[pulled=cal] | CALLOWAY, James, Insp. Has done: mislaid eleven drawers of evidence, at our request.
[pulled=cal] | Needs: his sister to go on breathing. Aldervane, room 40. Fees paid by this office.

[pulled=cal] He pays for his coffee, always, and to the cent. You think of the exact change on the bar, night after night. It was the only bill in his life that he could settle.

[pulled=lark] | LARK, Emmett. Has done: nothing at all. Was asked a question in an alley, and could not run.
[pulled=lark] | Needs: to be asked what he thinks. *Forwarded to Zero Halt, and retained. Not to be returned.*

[pulled=lark] It does not say that he died. You go back over the entry with your finger, to be certain. In all those years nobody has ruled a line under it. You had understood from Mags that there was only the hat.

[pulled=self] It is a grey card like the others. Three of the columns are quite full. They have your crimes down, and your prices, and the name of the first person you were ever ashamed in front of, and they have what you had for breakfast. The fourth column has been filled in and rubbed out, and filled in and rubbed out, until the card has gone furry.

[pulled=self] | Needs: *see Reader.*

"I should like to burn it," says Dr Quire. He is not looking at the book. He is looking at his own hands. "And I should like to have it back. I want both of those things. You're not a scholar, so perhaps you'd know. What does one do?"
> "You tell me what it was for. Nobody else remembers." -> forgive ; quire=forgiven ; mercy+1 :: Dr Quire asked you what he ought to do about the thing he had made. You told him to write down what it was for.
> "You tell your three hundred empty seats what it does." -> shame ; quire=public :: Dr Quire asked you what he ought to do about the thing he had made. You told him to give the lecture again, and get it right.
> "You die, I should think, and somebody else clears it up." -> cruel ; quire=broken :: Dr Quire asked you what he ought to do about the thing he had made. You told him. It was quite a short answer, and it was very well put.

# forgive | pic=library who=quire
"What it was for," says Dr Quire.

He begins that same evening, on the backs of old examination papers. He writes to the girls who used to sit at the stations. Some of them are grandmothers. A good many of them write back, and enclose cards: they had kept one or two. *A Mr Bell, Slagworth. Needs somebody to play chess with.* She had always wondered.

He gives you a small empty drawer out of the first cabinet, with a brass handle on it, and no label.

"In case you ever have the thing in front of you," he says. "It ran perfectly well in the other direction. For nearly a year."
> There is a pit town two stops up the line -> end

# shame | pic=lecture who=quire
On the next Tuesday there are nine people in the hall, and a week after that there are sixty. He gives it without notes. He puts up his beautiful chart, and explains, very clearly, how it can be used to make a girl lie down.

Somebody at the back throws an inkwell. He waits for the noise to stop, then turns his good ear to the hall, and asks whether there are any questions. There are. They go on until morning.

You have a parcel from him: a small empty drawer, with a brass handle. *Exhibit A,* says the label. *I should have started with this.*
> There is a pit town two stops up the line -> end

# cruel | pic=library who=quire
"Yes," says Dr Quire, after a time. "I dare say that is what will happen."

He thanks you. He puts the chain back on the great book, though it is really the librarian's job. The next Tuesday the hall is locked, and the woman who used to come in to get warm is sitting on the steps outside it.

There is a little brass-handled drawer on the desk in your room at the inn. He must have left it earlier in the day, before he asked you.
> There is a pit town two stops up the line -> end
T;
