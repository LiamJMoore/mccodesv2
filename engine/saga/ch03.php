<?php
// The Fourth Column, chapter 3. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 3 | Two in the Morning | Vesper | city=3 level=9 act=1 thing=cuckoo
is: One person has been asked to leave a door open. Another has been asked to walk through it.

# start | pic=shop who=amsel
Vesper has been robbing itself for four hundred years and has got good at it. The streets are too narrow to run in. The silver goes round and round.

Josef Amsel mends clocks. He is about eighty, in an apron, with a glass screwed into one eye, and when you put his own grey card down on his bench he goes on looking at it through the glass, enormously, for a long time.

"It has not come yet," he says. "This is for Thursday. It is Tuesday."

"We got to the post first."

"Ah." He unscrews the eyeglass. Behind it is a much smaller, more worried eye. "Then you will tell me what happens on Thursday. I have been wondering. All it says is that I am to leave the door. In thirty years they have asked me for three things: once to stop a clock, once to start it, and now the door."

You ask what they have on him. He tells you quite readily, the way old men tell you about an operation. In the war he sold a man a watch and told the wrong people what time the man would be collecting it.

"So," says Mr Amsel. "I am not a good person who is being pressed. I am a bad person who is being reminded. It makes one very obliging."
> Ask what he has that is worth a door -> clock :: Mr Amsel told you the worst thing he ever did, in the voice of somebody reading out an address.

# clock | pic=shop who=amsel
He shows you round. It is clocks: long ones, fat ones, one with a ship that rocks. Nothing you would trouble to carry downstairs.

"And this," he says, not very willingly, "which I do not sell."

It is a cuckoo clock and it is hideous. It came to him years ago in a crate, with a card asking him to keep it wound. The bird comes out once a day, at ten to four. It does not sing. It clicks, like somebody turning over a page.

"I looked behind the bird, once," says Mr Amsel. "It is only paper. I am a clockmaker. If I had wanted to know things I would have been a priest."

So that is what the door is for. You could take it now, and never know who had been told to walk through at two o'clock on Thursday. Or you could be here.

There is a coal hole at the back of the shop. It goes down to the cellar, and the cellar, like every cellar in Vesper, goes down to something older.
> Come up under the shop by the old tunnels -> wait ; need=under:1 ; way=under :: You spent a night in the tunnels and came up under Mr Amsel's shop, with somebody else's century on your boots.
> Learn the street the ordinary way, by robbing it -> wait ; need=crimes:10 ; way=street ; heat=5 :: You worked the streets round Mr Amsel's shop until you knew every loose brick in them.

# wait | pic=shopnight who=amsel
Thursday. The clocks do not agree about when it gets to be two, and for a minute and a half the whole shop is striking.

Then it is quiet, and the door opens. It was, after all, on the latch.

They have sent somebody small. She comes in sideways with a torch in her teeth and goes straight to the cuckoo clock. She does not touch the silver. She reaches up, and the light swings across her face.

You know her. She hits a bag at a gym in Harrow Cross twice as hard as you do. She once nodded to you, the way you would to a person.

She has seen you too. She takes the torch out of her mouth.

"Oh, no," she says. "You're not in it as well?"
> Say you are not in it. Say you came to see who was -> talk :: The burglar was the girl from the bag. You had been hoping for somebody you could dislike.
? quick 1 > Get between her and the door before you say anything -> talk ; block=yes :: You got to the door first, and then had to think of something to say. // ran ; heat=6 :: You went for the door, and so did she, and she has been in training.

# ran | pic=roofs who=wren
You have never chased anybody over a roof in Vesper before. The tiles are four hundred years old and hold nothing against you personally.

She lets you catch up on the ridge of the wool exchange. She has the clock under one arm, and she is not even breathing hard. That is a little insulting.

"I'm not a thief," she says. "I'm really not. I'd got a card."
> Sit down on the roof and hear it -> talk

# talk | pic=shopnight who=wren
Her name is Wren Tarn. She is nineteen. She sleeps at the gym, on the mats, and Mags pretends not to know.

"It says things about my mother," says Wren. She does not show you the card, but she keeps a hand flat on the pocket where it is. "She's Navy. She's important. There's something she signed, years ago, and if I didn't get a clock from a shop, people would read it. That's all it was. A clock." She looks at Mr Amsel in his nightshirt on the stairs, with a poker he plainly does not know how to use. "Nobody said there'd be a person."

"Nobody told me there would be a person either," says Mr Amsel.

And there it is, the whole machine, standing in one small shop at ten past two, embarrassed. One had been told to leave a door, and one had been told to walk through it. In the morning neither of them would have known the other's name.

At ten to four the bird comes out and turns over its page. Behind it is a roll of paper as thin as onion skin, with fourteen names in fourteen towns. Crane's is third, with a line through it.

They will expect the clock, and they will expect it from her.
> Send Wren home with nothing, and keep the clock -> sent ; wren=safe ; mercy+1 ; amsel=safe :: You sent Wren Tarn home empty-handed and kept the clock yourself, so that whatever came of it would come to your door.
> Ask her to deliver the clock and see where it goes -> used ; wren=used ; amsel=safe :: You sent Wren back to them with the clock and the roll copied, to find out where it went. You told her it was not dangerous. You did not know that.
> Take the clock from her and tell her what you think of thieves -> crossed ; wren=crossed ; amsel=safe :: You told Wren Tarn what you thought of thieves. It was a good speech, coming from you.
[way=street] > Clean out the shop while you are at it, and let her take the blame -> robbed ; wren=crossed ; amsel=robbed ; heat=8 ; cash=25 :: You cleaned out Mr Amsel's shop while he was putting the kettle on. It was a good night's work, and you have never told anybody about it.

# sent | pic=shopnight who=wren
"They'll put it in the papers," says Wren. "About my mother."

"They might," you say. "Then it'll be in the papers, and she'll still be your mother."

She thinks about this for longer than you expect. Then she hits you on the arm, not hard, and it goes dead to the elbow. You understand that you have been thanked.

Mr Amsel makes tea. He has decided to put a bell on the door, he says, a loud one. Thirty years late, but he has the parts.

You carry the cuckoo clock back to the Lantern under your coat, where at ten to four each morning it clicks. The names on the roll are in Finch's hand by breakfast, twice. Beside the fourth town is a word: PRINTER.
> See who does their printing -> end

# used | pic=roofs who=wren
She does it well, and that is the trouble. She takes the clock to a left luggage office, and a locker, and waits all day behind a newspaper with a hole in it, like somebody in a serial.

An old man collects it. A boy collects it from him. A nurse has it after that, and then a vicar, and by the vicar Wren has been noticed. She comes back on Saturday with a split lip and a train ticket somebody had put into her hand. It is a single, to a place that is not on the timetable.

"They were nice about it," she says. "They said when I was ready." She gives you the ticket. She goes on looking at it after you have taken it.

They sent the clock back to Mr Amsel, repaired. On the roll, beside the fourth town, is a word: PRINTER.
> See who does their printing -> end

# crossed | pic=shopnight who=wren
She hears you out. She has gone very white, with a spot of red high up on each cheek, and you remember too late what her right hand can do.

She does not do it. She puts the clock down on the counter, gently, so as not to upset the bird.

"I thought you were the one person at that place who wasn't going to say that," says Wren Tarn. She leaves by the door, which was open.

"I have three hundred clocks," Mr Amsel remarks after a while, "and it is remarkable how often one sees the exact minute that somebody was wrong."

On the roll behind the cuckoo, beside the fourth town, is a word: PRINTER.
> See who does their printing -> end

# robbed | pic=roofs who=wren
Silver, mostly. A gold watch, engraved to somebody who never collected it. You are over the roofs before the tea is made.

Wren stands in the shop, where you left her, holding an ugly clock. She is there when the constable comes. She will not say who else it was. They give her a night in the cells and a talking-to, and she serves both without a word, looking at the wall as though it were you.

Mr Amsel does not press the matter. He tells the constable that he must have left the door open. He says it is the kind of thing he does.

You have the roll, at any rate. Beside the fourth town is a word: PRINTER.
> See who does their printing -> end
T;
