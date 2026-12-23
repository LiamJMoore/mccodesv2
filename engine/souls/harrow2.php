<?php
// The three in Harrow Cross who are also on the phone (engine/streets/phone.php): their numbers, jobs and pasts are there.
return <<<'TXT'
@ nib | Nell "Nib" Osgood | Nib | Night desk, the evening paper | she | city=1 temper=sharp door=press sweet=
is: Writes everything down twice: once for the paper, and once in case.
stranger: A woman with two notebooks, using one to write down what is in the other
taste: crimes+0 fights+1 heists+2 cases+2 bosses+2 votes+1 mug-1 races+1
loves: Flask of Night Coffee, Watermarked Paper, Red Dispatch Box, Examination Coffee
hates: Goldfish in a Jar, Week of Newspapers
ties: mags-5 ottilie+20 tobit+5 vesper+10 hob+10 con+15 augusta-20
day: 5-13 * * - | A flat full of paper | asleep in a chair with her hat on
day: 13-16 1-5 * downtown | City Hall steps | asking a question that somebody hoped she had forgotten
day: 13-16 67 * yard | Ringside | with a pencil, and mustard on it
day: 16-19 * * market | The pie stall | interviewing a pie, and through it the pie man
day: 21-24 * rain strip | The Lantern | drying a notebook on the lamp, a page at a time
day: 0-24 * * downtown | The night desk | with two telephones, talking to neither
of mags: "She has reading glasses behind the bar. She does not drink, and there is no menu. So what is she reading? I have been working on it for a year."
of ottilie: "I love her. She gives me a cause of death like other people give you a biscuit. She will never tell me a thing I have not earned, and she always says so."
of vesper: "Sweet old lady. Lavender. Ninety-four people went in there and never came out, and she gave me the recipe for the scones. I have got BOTH notebooks open on that one."
of hob: "Four words. I got four words out of him, for a page on the harbour. 'Yes,' 'No,' and 'Mind that.' I printed them. It is the best thing that I did all year."
secret: Nib Osgood has written every letter on the problem page for six years, both the questions and the answers
msg column: Agony column, tonight's edition, third letter down. "Dear Aunt Constance, I have a friend who turns up." Do not say anything about it. I am only telling you what page it is on.
# first | Two notebooks | first
"Hold still," says a woman with a pencil in her hair and another in her hand. "Grey coat. Would you say grey? Shifty. Would you say shifty?" She has written it down. In the other notebook, you can see, she has written: "Nice eyes. Did not run."
> "Misunderstood." | w+5 t+3 | "How many S's?" She puts it in. "Osgood. The evening paper. Nib. If you ever do anything I should so like to be standing near it."
> Ask to read it back | w+4 t+4 | She reads it back. It is short, unfair and quite accurate. "I have never had anybody ask," says Nib Osgood. "I shall cross out shifty."
> "No comment." | w+3 t+2 | "Oh, a professional," she says, delighted, and gives you her card, with yesterday's date and a gravy stain on it.
# inches | Nothing happened | once t=5
"Eleven inches," says Nib. "Page four, and there is nothing to go on it. Nothing has happened. Do you know how much has to be going on, in a city this size, for it to look like nothing?" She has the pencil through her hair like a skewer.
> Tell her something true about yourself | w+6 t+5 | She does not write it down. It takes you both a moment to notice. "That is no good for page four," she says, in a different voice. "That is worth something."
> Tell her something untrue about a bishop | w+4 t+2 | "Which bishop?" She is off. By nine there are four bishops, and all of them have denied it, which comes to eleven inches exactly.
> "Print that. Print that it was quiet." | w+5 t+4 | She does. "A Quiet Night in Harrow Cross: Special Report." It is cut out and put up in the window of the barber's.
# spike | The spike | once t=13 after=inches
There is a spike on her desk, with a wad of paper on it as thick as a loaf. "Those are the ones they would not run," says Nib. "The mayor's brother. The milk. The thing at the infirmary." She spins it. "It makes a good paperweight. It is the best newspaper in the country and it has a circulation of one."
> Read the one at the bottom | w+5 t+6 | It is nine years old, very badly typed, and it is about a car going off the coal steps. "I had the name of who was driving," she says. "And I had met the brother. So I spiked that one myself."
> "Leave it where a rival might find it." | w+4 t+3 | "That is a dreadful thing to say," says Nib Osgood, and leaves it on a tram. The Saltgate paper has the milk on Thursday. She sends them a card.
> Offer to have a word with the editor | w+1 t+1 | "He is a nice man," she says. "He has got a boy at a good school. That is how it is done, you know. It is never the ones with the cigars."
# aunt | Dear Aunt Constance | once t=25 after=spike secret
"You have been sold a pup," says Nib. It is late, and she has given up looking for the other shoe. "There is no Aunt Constance. There never was. Six years, every Friday. And there are no letters. People in this town do not write to say that they are lonely. So I write it for them. And then I write back."
> "Which ones are yours?" | w+6 t+7 msg:column:30 | "Oh, about one in four," says Nib, quite lightly, going through a drawer for something that is not in it.
> "Do they help?" | w+5 t+6 msg:column:50 | "There was a man who kept one in his wallet," she says. "They found it on him. He was all right. He had only been run over a little. He told Ottilie Crewe that it had been written to him." She blows her nose, professionally.
> "So the paper is lying." | w-8 t-7 g+18 | "The paper is lying from page one to page sixteen," says Nib. "That was the half a column where it was not." She has found the shoe. She puts it on and goes to work.
# pie | The pie is a source |
"Shh," says Nib. "He is about to tell me what is in it." The man at the pie stall wipes his hands and looks up the street and down it. He bends close. He says one word. She does not write that down in either book.
> "What did he say?" | w+4 t+2 | "I gave my word," she says faintly. She gives her pie to a dog, who has a look at it and thanks her, but no.
> Eat yours, looking her in the eye | w+5 t+2 | "You are the bravest person that I know," says Nib Osgood, "and I have met four generals."
# cuff | Shorthand |
There is writing on her cuff, and down her wrist, and it goes on up the sleeve. "I ran out of book," says Nib. "There was a man on the tram. He said to another man, 'Not until she is back from Vesper.' What do you think that is? That could be ANYTHING."
> "An affair." | w+3 t+1 | "Everyone says that. Everyone says that first. I think it says more about you." She writes down that you said it.
> "A surprise party." | w+4 t+2 | She looks as if you had struck her. It is a surprise party. She has a photographer behind the piano when the lady walks in, and it is on page two, with balloons.
> "Smuggling. In a hat box." | w+4 t+3 | "I had not got as far as the hat box," says Nib. You watch her face while it grows. You have done something to somebody's week.
# sources | You did not hear it here | by=night,dusk
"I never reveal a source," says Nib Osgood. "I have been fined for it, and locked up for it, and once I was sat on. It is the only thing that I am any good at. So. Whatever you were going to say."
> Give her something small that is going round | w+4 t+4 | She tests it, like a coin, between her teeth. It is good. Your name is not in either of the notebooks. You look.
> "I was going to say good evening." | w+4 t+2 | "Was it?" says Nib. "A good one? In what way?" It takes you a quarter of an hour to get away.
# burnt | No comment | once did=end=burn
"I have a story," says Nib, "with a hole in it. An old man wakes up one Monday and nobody is afraid of him. I have the Monday. I have the old man. I have forty people who slept well." She puts her pencil down on the bar where you can see it is not in her hand. "All I am short of is a fire."
> "It was a cold night. People light fires." | w+4 t+3 | "I can use that," she says. "Resident says it was cold." She does use it. It is on page nine, by itself, in a box, and you have never seen anybody look so pleased with six words.
> "He might have lost his books. People do." | w+3 t+4 | She writes nothing. "I was in them," says Nib. "I never knew what under." She finishes your drink for you. It is how she says thank you.
> "No comment." | w+4 t+1 | "That is what guilty people say," says Nib with great affection. "And bishops."
# halt | The big one | once did=ending=ashes,morning,coats,ferry,register,chair
Nib has not touched her glass. "It is the biggest thing that has ever happened," she says. "I know what it is, and I know where it was, and I know that somebody went up there and did something. I wrote it. Four thousand words." She turns her cuffs over. There is nothing on them. "I did not hand it in."
> "Why not?" | w+4 t+5 | "I got to the end," says Nib, "and I had put your name. I took it out, and the whole thing fell down. So I thought, it can stay down." She drinks it off, all in one.
> "Hand it in." | w+3 t+3 | "I would be a liar in every paper on the line by the weekend," she says. "I will hand it in when I am ninety. They have to believe you then. It is the hat."
> Buy her another, and say nothing | w+5 t+3 cost:0.2 | "That is a yes, then," says Nib. You had not known it was a question. She never asks you again.

@ hob | Hob Tarrant | Hob | Mechanic, under the arches | he | city=1 temper=gruff door=car sweet=
is: Mends cars and does not discuss it.
stranger: A pair of boots sticking out from under a car
taste: cars+2 races+2 chases+2 gym+1 fights-1 crimes+0 barrels+0 mug-2
loves: Can of Oil, Mug of Broth, Steel Spring, Yard Long Spanner
hates: Bottle of Scent, Bicycle Chain
ties: mags+30 tobit+25 nib+0 vesper+5 ruth+20
day: 22-6 * * - | The room behind the arches | asleep, in his overalls, in a car
day: 6-12 7 * docks | The coal steps | looking at the water
day: 12-14 * * back | The arches | having a sandwich, standing up
day: 19-22 4 * strip | The Lantern | not talking to Tobit Lisle
day: 0-24 * cold back | The arches | with a fire in a drum and his hands in an engine
day: 0-24 * * back | The arches | under a car
of tobit: "Lisle. Good hands. Does not go on."
of mags: "Pours two. Never said why. Never asked. Good woman."
of ruth: "Cast me a block once. Cinderford. Not one bubble in it. I wrote her a letter. Well. I wrote 'Good block.'"
of nib: "Talks. Bought me a pie, though. Did not write down when I looked at the water."
secret: Hob Tarrant cannot drive, and has never told a single customer
msg sandwich: Made two sandwiches. Force of habit. One is yours. It is on the bonnet of the grey one. Mind the oil. Some of it is mustard.
# first | The boots | first
"Nine-sixteenths," says a voice from under the car. A hand comes out, and it waits. There is a box beside you with forty spanners in it and not a number on any of them.
> Give it the one with the most wear | w+6 t+5 | There is a pause, and a clunk. "Hm," says the voice. After a minute, as if it had been thinking it over: "Hob."
> "Which one is that?" | w+3 t+2 | "It is that one," says the voice. The hand has not moved. You get it at the fourth try. "Knew you would," it says. "Hob."
> Give it a sandwich | w+5 t+3 | The hand looks at it, if a hand can. It goes back under. You hear chewing. "Right," says the voice. "Hob Tarrant. Still need the spanner."
# seat | The blue one | once t=5
There is a blue car at the back, under a sheet, that he does not sell. "Do not adjust the seat," says Hob. It is set for somebody with very long legs. Hob has not got very long legs.
> "It looks comfortable like that." | w+5 t+6 | He nods for some time. He pulls the sheet straight at one corner, where it was straight already. "Tea," says Hob.
> "Who was he?" | w+4 t+5 | "Wilf," says Hob. That is all that there is, that day. But you see him go round later and tell the car that you asked.
> Sit in it | w-4 t-2 g+8 | You do not touch the seat. You just sit. He does not say anything, and he goes on not saying it at you until you get out.
# noise | A noise at forty | once t=13 after=seat
"Listen," says Hob. A black car is running, and he has got one hand flat on the bonnet, like a vet. "There. Hear that? He says it is nothing. Customer. Says it has always done it." He listens. "Brakes are cut. Nearly through. Somebody has been under there. Neat job."
> "Mend it, and tell him." | w+4 t+4 | He tells him. It takes nine words. The customer sits down on a tyre, and is there for a long time. He pays with a watch.
> "Mend it. Do not tell him." | w+3 t+5 | "Then he will not know somebody wants him dead," says Hob. You both watch him drive off, waving. "He looked happy," says Hob, troubled. A month later he rings the man up.
> "Who has neat hands, round here?" | w+5 t+7 | He thinks. He looks along the arches to number nine, where there is a light on. "Could not say," says Hob. He gets his coat. He is gone ten minutes, and comes back with a skinned knuckle, and has a sandwich.
# drive | Never learned | once t=24 after=noise secret
"Take it round the block," you say to him. A customer's car, just done, ticking over like a clock. Hob wipes his hands. He wipes them again. "No," he says. "Cannot drive. Wilf did the driving. I did the car. It never came up." There are eleven cars in the place, and each of them has gone out of here faster than it came in.
> "I could teach you." | w+7 t+6 msg:sandwich:26 | "No," says Hob at once. Then: "When?" You go round the gasworks at four miles an hour, with a lamp. He finds fault with the car, all the way, very happily.
> "Your secret is safe." | w+5 t+7 msg:sandwich:26 | "Not a secret," says Hob. "Nobody asked." He thinks. "Suppose it is, though. Suppose that is how you make one."
> Laugh | w-5 t-4 g+10 | You did not mean to. It was only surprise. He goes back under the car, and there is a lot of hammering for something that was finished.
# radio | One station |
Hob has made a wireless out of parts of a taxi. It gets one station. The station is in a language that neither of you know, and there is a woman on it who sounds as if she were telling somebody off. "Good, this," says Hob.
> Listen to the end | w+5 t+3 | She gets louder. She stops. There is a long silence, and then, quite softly, an accordion. "She has told him," says Hob, and turns back to the gearbox, satisfied.
> "What do you think it is about?" | w+4 t+2 | "Boots," says Hob, without hesitating. "He has come in with his boots on." You will never know. But you listen for it, after that, and by heaven, it is.
# tyre | Good for another year |
"That tyre," says Hob, looking at your feet, or at something near them. "The left." You look down. It is your shoe. "Through by Friday," says Hob.
> Let him mend it | w+5 t+3 | It has a tread now. It is the only shoe in the city with a guarantee. You leave a remarkable footprint.
> "It has sentimental value." | w+3 t+2 | "So has your foot," says Hob, which for him is close to poetry.
# cold | The drum | wx=cold
There is a fire going in an oil drum. Three men you do not know are standing round it, and one that you do, and a dog. Nobody has introduced anybody. "They come when it is cold," says Hob. "Not mine." He puts on another crate.
> Fetch something to burn | w+5 t+3 | You find half a piano. It gives out one last chord as it goes on, and everyone takes their hats off.
> Stand there and be warm | w+3 t+4 | An hour goes by. Somebody passes you a mug. It is the kind of thing that you would never think of telling anyone about, and you think of it for days.

@ vesper | Auntie Vesper | Vesper | Rooms to let, long and short | she | city=1 temper=warm door=room sweet=
is: Has had ninety-four lodgers and has never been sent a forwarding address.
stranger: An old lady with a pram, who has stopped to let you go by
taste: fights-1 mug-2 crimes+0 heists+0 gym+1 chases+1 cases-2 bosses-1
loves: Bottle of Scent, Silk Scarf, Pot of Tea, One Eyed Bear, Good Umbrella
hates: Dozen Oysters, Cut Throat Razor
ties: mags+20 tobit+25 nib-10 ottilie-15 hob+5 augusta+30
day: 21-7 * * - | Lavender House | in bed with a book about poisons, for the plot
day: 7-10 1-6 * market | The Market | with the pram, buying a little of everything for a houseful
day: 10-12 7 * downtown | The big church | singing the alto, at the front
day: 12-16 * rain back | Lavender House | at the parlour window, watching who has no umbrella
day: 12-16 * * docks | The Docks | feeding the gulls, and counting the boats
day: 0-24 * * back | Lavender House | in the parlour, behind a very large teapot
of nib: "She has such a lively mind, dear. She came to see me about my lodgers, and I gave her tea, and she had to be helped to a cab. I do make it rather strong."
of ottilie: "A handsome woman. She always looks at my flower beds. I have told her that it is only bone meal, but that seemed to make it worse."
of mags: "She does the ones who want to be found, dear, and I do the ones who do not. We never tread on each other's toes."
of tobit: "Mr Lisle made me a lovely quiet hinge. He asked after the cat. I have had to get one."
secret: Auntie Vesper has never married, and the late Captain Vesper on the parlour wall came with the frame
msg scarf: A parcel, dear. No name on it, but there is sand in the paper. A shawl! For me! One of them has written to me, dear. After all these years, one of them wrote.
# first | The pram | first
"After you, dear," says the old lady. You say no, after her. This goes on for some time. There is a blanket in the pram, and something under it with corners. "He is teething," she says, and pats it, and it clinks.
> Admire the baby | w+6 t+4 | "Has he not got his father's nose?" she says, quite openly delighted with you. "Vesper. Auntie, dear, to everybody. You must come to tea. You look as if you are on your way from somewhere."
> Hold the traffic up for her | w+5 t+3 | She crosses like a queen. On the other side she writes an address on a paper bag. "There is always a bed," she tells you. "One never likes to have to look for one in a hurry."
> "That is not a baby." | w+2 t+4 | "No, dear," says the old lady. She looks at you, and her eyes are not vague at all. "And yours is not a walking stick. Shall we have some tea?"
# captain | The Captain's chair | once t=5
There is a chair in the parlour that nobody is asked to sit in. Over it there is a naval gentleman, in oils, with whiskers. "The Captain," says Auntie Vesper. "Lost, dear. With all hands." She pours. "Thirty-one years ago on Tuesday. I am going to do a seed cake."
> "What was he like?" | w+4 t+4 | "He was very good about draughts," she says after some thought. "He had a beautiful voice. He sang me the one about the anchor." She has told you a different song by the second cup.
> Bring something for the cake | w+6 t+3 cost:0.4 | "Caraway!" she cries. "You found caraway!" You are given the first slice and the second. The Captain looks on, slightly to the left of you.
> Look at the brass plate on the frame | w+2 t+4 | "Admiral Sir T. Boyle," it says, under a good deal of polish. When you look round she is holding out the sugar. "One lump, dear? Or shall we say nothing about it?"
# pram | Two in the morning | once t=13 after=captain
"I must ask you to push something for me, dear, and not to look down," says Auntie Vesper. It is the pram. It weighs as much as a man, because there is one. He is folded up in it like a deck chair, and has a bonnet on. There are lanterns at the end of the street.
> Push, and sing to it | w+7 t+7 heat+4 | The constable takes his helmet off, not to wake him. "What do you call him?" he says. "Reginald," says Auntie Vesper. You hear the pram say, very quietly, "Oh, please."
> Go ahead and trip over a constable | w+5 t+6 heat+6 | It takes both of them to get you upright, and to agree what street this is. When you look back there is nobody there but one old lady, having a rest on a bench, and an empty pram.
> "I would rather not know, Auntie." | w+3 t+2 | "Quite right, dear, one should not take up a thing one does not like." She squares her hat, and leans on the handle, and it moves an inch. You stand it for about that long.
# oils | It came with the frame | once t=25 after=pram secret
"I shall tell you a thing, dear, because you have been so good," says Auntie Vesper. "There was no Captain. A woman on her own cannot let rooms. People ask. So I bought a dead man, at a sale, with whiskers. Four dollars. And they stopped asking." She looks up at him. "I have got so used to him. I do hope that he was nice."
> "He would have been lucky." | w+8 t+6 msg:scarf:80 | "Oh, get along with you," says Auntie Vesper, and has to go and see about the kettle, which is not on.
> "Was there never anybody, really?" | w+5 t+7 msg:scarf:80 | "There have been ninety-five, dear," she says. "All of them very frightened and most of them very untidy. I do not think that there would have been room."
> "So you have been lying to me." | w-6 t-5 g+12 | "Yes, dear," she says, quite calmly. "I lie to everybody. It is the only thing which has ever kept anybody safe in this house." She does not offer you the cake.
# scones | Somebody's scones |
"Have another, dear," says Auntie Vesper. You have had four. They are perfect. You have felt for some time that you cannot move your legs, and it turns out to be the cat.
> Have another | w+4 t+2 | "There. I do like to see it," she says. You wake at half past six with a rug over you and the washing-up done. You do not think that you did it, but you are holding the cloth.
> Ask what is in them | w+3 t+3 | "Butter," says Auntie Vesper. She waits, and leans over, and drops her voice. "And a bit of lard."
# names | A name for a stranger |
"What would you call a gentleman, dear, about forty, with a limp, if you had just met him?" She has got a pencil, and a sort of a form. "I had thought Mr Robinson, but we have had so many Mr Robinsons."
> "Mr Tidmarsh." | w+4 t+3 | "Oh, that is good! He could have a sister." She writes it in. Somewhere above you there is the sound of a man learning to limp on the other foot.
> "What does he want to be called?" | w+6 t+4 | She puts down the pencil. "Do you know, dear, in all these years," she says. She goes up to ask him. She is a long time, and when she comes down she has been crying a bit, and it is going to be Albert.
# gulls | The one with one leg | by=day
"That one is Gerald," says Auntie Vesper. A gull looks at you, sidelong, on its one leg. "He lost it to a banker. He has never been the same about hats." She has brought him a kipper, wrapped in a page of Nib Osgood.
> Give Gerald your hat | w+5 t+1 | He considers it. He gets into it. He seems to feel that a wrong has been put right. You walk home in the rain.
> Count the boats with her | w+3 t+4 | "Eleven," you say. "Twelve, dear," says Auntie Vesper. You look again. You can see only eleven. "That is right," she says comfortably. "Eleven."
TXT;
