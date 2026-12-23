<?php
// Who runs the hall by the docks (engine/mods/Bench.php). How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
@ edda | Edda Cope | Edda | Keeps the Hard Bench | she | city=1 temper=dry door=table sweet=
is: Runs a hall, a bell and a pot of soup for a hundred and forty on money for ninety, and has never explained how.
stranger: A broad woman in a grey cardigan, carrying a pot that you could bath a dog in
taste: crimes+0 mug-2 fights-1 heists+0 votes+1 crafted+1 barrels-1 cases+1
loves: Navvy Boots, Mug of Broth, Donkey Jacket, Bell of the Constance, Box of Chocolates
hates: Dock Rum, Bathtub Gin, Envelope for the Sergeant, Gold Tooth
ties: vesper+30 ottilie+20 mags+10 nettie+25 nib-10 hob+15
day: 22-5 * * - | The room over the hall | asleep, with the end of the bell rope round one wrist
day: 5-8 1-6 * market | The Market | asking what they mean to throw away, before they have thrown it
day: 10-15 * cold back | Back Streets | going round the doorways with a handcart of coats
day: 9-11 7 * strip | The Lantern | collecting the empties, for the pennies on them
day: 0-24 * * docks | The Hard Bench | at the pot, with her sleeves up, counting heads
of vesper: "She sends me the ones who cannot pay, and I send her the ones who can. It has come out even for eleven years. We are both of us very surprised."
of ottilie: "She comes on a Sunday to see if there is anybody that she knows. There was one, once. She sat with him until he had finished his soup."
of mags: "Forty glasses a month walk out of the Lantern. They walk in here. I have told her. She said, what glasses."
of nib: "Miss Osgood wished to know who gives, and how much, and what they had done. I gave her a bowl and a spoon. She has very neat writing, for a person with a bowl and a spoon."
of hob: "He mended the stove. He would not take anything for it. He asked if he could sit by it, and I said that it was a bench, not a shop."
secret: Edda Cope kept the books for a house of cards on the Strip, and the first pot, the first bell and nine years of soup were paid for by a mistake in the adding
msg boots: The boots are gone. He took them last night, when he thought that I was at the stove. He has left the old ones, side by side, with the laces tied. I thought you would like to know that they were the right size.
msg bell: They have paid for the bell. All eleven of them. I do not think that you said anything rude to them, so I have been wondering what you did say.
# first | Somebody at the pot | first
"Bowl," says the woman, without turning round. She is as wide as the door, and she has a ladle in each hand. "If you are here to eat, sit. If you are here to help, there are onions. If you are here about the rent, I am not her."
> Do the onions | w+6 t+3 | You do forty. She looks at what you have done, and then at you, streaming. "Edda Cope," she says. "I am her. You cut them too thick. Come back."
> Sit, and eat | w+4 t+4 | It is hot, and it has a carrot in it. Nobody asks you anything. When you look up there is a second bowl. "Cope," she says. "Edda. You were hungry. People will not say."
> "How much is the rent?" | w+4 t+5 | She turns round. "Now that," says Edda Cope, "is the first sensible thing that anyone has said in here since March."
# boots | A pair of boots | once t=5
There is a man on the end of the bench with newspaper round his feet. Edda has a pair of boots under the counter. "I have offered him them twice," she says, low. "He says they will do for somebody who needs them. If I say it a third time he will not come back, and it is going to freeze."
> Leave them by the stove, and say nothing | w+6 t+5 msg:boots:20 | "As if somebody had forgotten them," says Edda. She moves them an inch, so that they look more forgotten.
> "Tell him he has won them." | w+3 t+2 | "In what?" says Edda. You had not got as far as that. The man on the bench is, you see, trying not to laugh.
> Ask to swap with him for yours | w+5 t+3 cost:0.2 | He thinks about it like a horse dealer. You walk home in newspaper, and he has got the better of you, and has a story for a month.
# bell | What it is rung for | once t=11 after=boots
The bell in the hall is off its hook, on the table, with a crack in it as long as your hand. "It was for ships, in fog," says Edda. "Now it is for soup. A hundred and forty people can tell the time by it. I am told that it would be eleven hundred to cast again." She puts her hand flat on it, as you would with a dog.
> Go and see the captains who used it | w+6 t+6 msg:bell:44 | There are eleven of them left. Every one of them starts by telling you how thick the fog was. You do not have to ask any of them for anything.
> "Ring it cracked." | w+5 t+4 | She does. It is a flat, ugly, cheerful sort of a noise. All along the wharf you can see people put things down. "Well," says Edda. "It is not as if the soup was in tune."
> Put something towards it | w+4 t+4 cost:2 | She writes it down, and then looks at the name for a time, and rubs it out. "It is only that you would want to be thanked," she says, "and I have not got the evening."
# plate | Short by four dollars | once t=17 after=bell
"There was thirty one in the plate, and there is twenty seven," says Edda. She does not say it to the room. She says it to you. "It is the boy. The one with the ears. He has a sister. He is watching me count."
> Drop four on the floor, and find it | w+7 t+6 cost:0.2 | "Butterfingers," says Edda, loudly. The boy with the ears lets out a breath that you could have flown a kite in. He does the washing up that night, and every night after it.
> "Count it again. Slower." | w+5 t+5 | She does. It takes a quarter of an hour. By the end of it there is thirty one, and a button, and a boy who has gone very red. "I never could add," says Edda, and looks at nobody.
> Turn out his pockets | w-8 t-6 g+16 | "Thank you," says Edda. She has a voice like a shut door. "Now I have four dollars." He does not come back. She lays a place for him until the spring.
# adding | A mistake in the adding | once t=26 after=plate secret
The lamps are out but one. "I can add," says Edda. "I did it for a living. It was a house on the Strip, and I had the big book, and every Friday I made a mistake. A small one. It was always in the same direction." She is scraping the pot. "Nine years. Then I bought a hall and a bell, and I have been spending it on them ever since. They come in here, some of them, now. The ones who owned it. They have bad knees. They say that it is good soup."
> "They have paid for it." | w+7 t+7 | It takes her a moment. Then she has to sit down on her own bench, with the ladle, and wipe her eyes on her sleeve. "Every spoon," says Edda Cope. "Every single spoon."
> "Did you keep any back?" | w+4 t+6 | "A pair of shoes," she says. "I thought that I ought to have one thing. They pinch." She has them on.
> "What would they pay to know?" | w-10 t-10 g+30 | "I expect that they would pay a good deal," says Edda. She hangs up the ladle, and holds the door for you. It is raining, and she watches until you are quite wet.
# onions | Forty more | 
"Do not cry on them," says Edda. "It is salt enough." There is a sack, a knife and a stool, and she has already sat somebody else down opposite. It is a judge. He is not very good at it.
> Show him how it is done | w+4 t+2 | "One takes the top off," you say. "Ah," says the judge, with interest. "As with a witness." He does four, and has to have a plaster.
> Race him | w+5 t+1 | You win by nineteen onions. He asks for a retrial. Edda gives you both the same amount of soup, which he says is a disgrace.
> Ask what he is in for | w+3 t+3 | "He comes on Tuesdays," says Edda, later. "He sends them down on Mondays. I do not ask. He peels them very thin, as if they might appeal."
# spoon | A hundred and thirty nine | 
"There were a hundred and forty spoons," says Edda. "I do not grudge anybody a spoon. But I should like to know what a man does with one spoon."
> "He eats with it. Somewhere else." | w+5 t+4 | She thinks about it all the way down the washing up. "Then he has got a somewhere else," she says. "Good."
> Bring her a spoon | w+4 t+2 cost:0.2 | It is a good one, with a crest on it. She turns it over. "I will not ask," says Edda, and it goes in with the rest, and is given on Fridays to whoever has had the worst week.
> Count them yourself | w+2 t+3 | A hundred and forty one. She counts them after you. A hundred and forty one. The two of you do not speak of it again.
# horse | The one who sings | by=dusk,night
There is a very small man on the end of the bench who sings when he is full. He knows one song. It has thirty verses and it is about a horse. "He has got as far as the blacksmith," says Edda, without moving her lips. "We have an hour yet."
> Join in with the chorus | w+5 t+2 | There is not a chorus. You have made one. He is so happy that he goes back to the beginning.
> Ask him what became of the horse | w+5 t+3 | He stops, and looks at you with great kindness. "She lived," he says. You had not known that you were worried. Neither had the hall, and it goes quite quiet.
> Give him another bowl | w+3 t+2 | "He cannot sing with his mouth full," says Edda. "I had not thought of it. Eleven years." It lasts four minutes. He sings the next verse to the bowl.
# shut | Closing time | t=8
She puts the bolt across at ten, and then she stands with her hand on it. "There is always one," says Edda. "They walk up and down out there making up their minds. If I open it they go away. If I do not, they go away." You can both hear the feet.
> Go out, and walk up and down with them | w+6 t+5 | It is a woman with a birdcage. You walk to the end of the wharf and back. "They say that there is soup," you tell her. "Do they?" she says. The two of you go in as if it had been your own idea.
> Leave the door on the latch | w+4 t+4 | You sit and look at the stove. After a time there is a draught, and a creak from the bench, and neither of you turns round.
> Ring the bell again | w+4 t+2 | Four of them come in. It was not only the one. Edda has to put more water in the pot. "You can do the bell," she says.
TXT;
