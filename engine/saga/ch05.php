<?php
// The Fourth Column, chapter 5. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 5 | The Bank With No Name | Highmere | city=5 level=22 act=2 thing=mallet
is: Lawns on a hill, gates on the lawns, and a vault with no money in it.

# start | pic=lawn who=lisle
The invitation comes on cream card, not grey, which is worse in its way. Mrs Augusta Lisle requests the pleasure of your company at croquet.

[grieve=fed] "She'll be the bank," says Hollis Grieve. He has taken to sitting at the end of the bar in the afternoons. He mends things. "Mr Crane sent her a box every spring. Not a cash box. It didn't weigh anything. I carried it up the drive, and she tipped me in peaches."

[grieve=beat] A note has been pushed under the door of the Lantern in a round schoolboy hand. BANK AT HIGHMERE. HE SENT BOXES. THEY DID NOT WEAY ANYTHING. It is not signed. You had not expected anything from that quarter, and you find it hard to look at.

[grieve=let] You meet Hollis Grieve on the embankment, feeding ducks out of an old card sack. "Highmere," he says, as though you had asked. "Mr Crane sent a box there every spring. It weighed nothing. I used to shake it."

Highmere is where the money goes to lie down. The banks up here do not have names on the doors, and if you have to ask which one it is then it is not yours.
> Go up the hill to Highmere -> gate ; need=city:5

# gate | pic=lawn who=lisle
There is a man on the gate whose work is to look at what people arrive in. He has looked at a good many things in his time, and most of them were turned round and sent back down the hill.
> Drive up in something he will salute -> party ; need=car:3 ; lend=car:3 ; came=car :: You drove up to the croquet in something out of your own lock-up. The man on the gate saluted it. Nobody on that hill asked whose it had been.
> Hire a good suit and a better story -> party ; need=cash:80 ; give=cash:80 ; came=suit :: You went to the croquet in a hired suit, with a name off a biscuit tin, and were introduced to a bishop.
? quick 1 > Go over the back wall by the peach houses -> party ; came=wall :: You went to the croquet over the back wall and came round the peach houses with a glass already in your hand. // dog ; hosp=3 ; came=wall :: You went to the croquet over the back wall. There was a dog, and it had been to a better school than you.

# dog | pic=lawn who=lisle
The dog has you by the coat and is waiting for further instructions. It has beautiful manners.

"Horace, dear, put them down," says somebody. "That is a guest."

She is eighty, in lavender, leaning on a croquet mallet. She has had you watched, it turns out, since the second peach tree. "Nobody has come over that wall since my husband," says Mrs Lisle. "Do have a sandwich."
> Have a sandwich -> party

# party | pic=lawn who=lisle
Everybody here is somebody. They click about on the grass in white with their mallets, and laugh a moment late, like people listening for something in another room.

"You are looking at them the way I do," says Mrs Lisle, who has taken your arm. "The judge has two cards. The bishop has one. The gentleman in the panama hat has five, poor lamb, he is hardly ever off duty." She knocks a ball through a hoop without appearing to aim at it. "I have six. I was a bigamist, you know. It was only paperwork, but there was a child."

She says it quite brightly. She has never said it to anybody before, and you see her notice that it did not hurt.

"They will want to know what you are like," she says. "I am to write and tell them. I thought that I would ask you first. What would you like me to say?"
> Tell her: say I came to see the vault -> vaultway ; lisle_ask=plain :: You told Mrs Lisle straight out that you had come for the vault. It had been years, she said, since anybody had been so restful.
? wits 2 > Play her for it, at croquet -> vaultway ; lisle_ask=won :: You played Mrs Lisle at croquet for the key of the vault, and saw at the eleventh hoop what she had been doing since the second. // vaultway ; lisle_ask=lost ; paid=lost :: You played Mrs Lisle at croquet for the key of the vault, and lost by nine hoops. She lent it to you anyway. She said it was the most fun she had had since the war.

# vaultway | pic=vault who=lisle
It is under the orangery. It has a door as thick as a mattress, and behind the door, in rows, some four thousand small steel boxes, and no money at all.

"Securities," says Mrs Lisle. "That is what they are called in the ledger. When one has been particularly obliging, or particularly not, one is asked to send something in. Something one would not like to lose."

She opens one, and then another. A bundle of letters in a garter. A child's shoe. Somebody's medal, somebody's wedding ring. A set of teeth. A confession, in crayon. Four thousand people have each put the softest part of themselves in a steel box on a hill, and gone home, and been careful ever since.

"I dust them," says Mrs Lisle.

They are filed by town. You know you should be looking for the Reading Room's account, for a name or a street. Instead you find that you are standing in front of Harrow Cross, and that your finger has stopped at D.

| DUNMORE, M. (MRS). The Lantern.
> Open it -> open ; box=opened :: There was a box in the vault at Highmere with Mags's name on it, and you opened it.
> Take it, and do not open it -> shut ; box=shut ; mercy+1 :: There was a box in the vault at Highmere with Mags's name on it. You took it away under your coat, and you did not open it.
> Leave it where it is, and take the account book -> left ; box=left :: There was a box in the vault at Highmere with Mags's name on it. You saw it, and shut the drawer. You have been trying not to have seen it since.

# open | pic=box who=mags
Cards. Not grey ones. White, in pencil.

They go back twenty-two years. There is one for every lodger who ever had the room upstairs. She has not wasted a word.

| Good shoes, resoled. Ex-Army. Drinks, but not on Sundays.
| Hands of a typist. Running from a husband. Will do.
| E. LARK. Clever. Lonely. No wind.

The last one is yours. The date on it is the night you came in on the last train. She must have written it as soon as you had gone up.

You remember it: the only light on the street, a drink you were not asked to pay for, and a woman behind the bar who looked at your shoes and then at your hands.

| Name not known. Shoes tell you nothing. Hands steady.
| Nothing here for you. Do not trouble with this one.

It is the only card in the box that is not true. She has pressed so hard on the pencil that it has gone through.
> Put them back in order, and shut the box -> book ; read_mags=yes

# shut | pic=box who=mags
It weighs nothing. You shake it, once, and wish that you had not. Something in there slides, like a pack of cards.

"Quite right," says Mrs Lisle, who has been studying a cobweb. "I looked in my own once. It was a mistake. I had remembered it as being so much worse."
> Go on to the account book -> book

# left | pic=vault who=lisle
You shut the drawer. It shuts very softly. Everything here has been oiled.

"The curious ones always have a name they stop at," says Mrs Lisle, "and the kind ones always wish they hadn't. I never know which it is that I am looking at until afterwards."
> Go on to the account book -> book

# book | pic=vault who=lisle
The account book has only the one customer. Every quarter somebody pays the rent on four thousand boxes, on the day, by post, from a savings bank on an island called Skerrin. Mrs Lisle writes the address out for you on the back of a score card.

"There," she says. "I have been indiscreet. It is rather like a hot bath." She sits down on the steps. All at once she looks her age. "What becomes of me now, do you suppose? It is a fair question. I have kept this door for thirty-one years."
> Say you never saw her, and that Horace needs a longer chain -> kept ; lisle=kept ; mercy+1 :: You told Mrs Lisle that you had never seen her. She asked whether you would never see her again on Sunday week, as there would be cake.
> Tell her that from now on she works for you -> held ; lisle=held ; cash=40 :: You explained to Mrs Lisle that she had a new correspondent, and that it was you. You used their own words. They came quite easily.
> Leave the vault standing open when you go -> opened ; lisle=opened ; heat=12 :: You left the vault at Highmere standing wide open on the afternoon of the croquet, with the whole hill on the lawn, and went to catch your train.

# kept | pic=lawn who=lisle
She sees you to the gate herself. Horace comes too, and is civil.

"My daughter would be sixty now," says Mrs Lisle. "I wonder whether I might write to her. It would take the wind out of somebody's sails." She gives you the mallet to remember her by. It is the good one. "Mind the third hoop," she says. "In general, I mean. It's always the third."
> Look up the boats to Skerrin -> end

# held | pic=lawn who=lisle
She takes it very well. She has had practice.

"Of course," says Mrs Lisle. "Whatever you think best. Shall I write on the first of the month?" The voice she says it in is not the one she used on the lawn. It is bright and small and quite empty, and you know it. It is the voice of four thousand boxes.

You have walked as far as the lodge before you notice that you have come away with her croquet mallet. She put it into your hand when you held it out.
> Look up the boats to Skerrin -> end

# opened | pic=lawn who=lisle
From the station you can see all of it, small and bright, like something under glass. The white figures on the lawn have stopped. Then one of them, in a panama hat, puts down his mallet, and begins to run.

After that they are all running. They run well for their ages. Some come out of the orangery with one box, and some with two that are plainly not theirs. The bishop is sitting on the grass with a small shoe in his hands, and has not moved.

There will be some weeping on the hill tonight, and three resignations by Friday, and a duel. Whether it is a kindness you will have to wait and see. In the luggage rack, with a label on it, somebody has put a croquet mallet.
> Look up the boats to Skerrin -> end
T;
