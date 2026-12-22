<?php
// Scenes that anybody the player knows may turn up in. {Name}, {They}, {they}, {them}, {their}: who it is. {city}: where.
// How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
# d_crimes_like | Light fingers | deed=crimes like
"I hear that somebody has been busy," says {Name}, stirring. "I hear that it was done very neatly, and nobody hurt, and one lady did not notice until Thursday." {They} looks at your hands and moves the sugar an inch further off.
> "It was a quiet week." | w+4 t+2 | "Was it?" says {Name}, pleased. {They} pushes the sugar back. It is a compliment. You count the lumps, all the same, and so does {they}.
> Put {their} watch back on the table | w+5 t+1 | {They} looks at the watch. {They} looks at {their} wrist. {They} laughs so much that people turn round, and then {they} puts it in the other pocket.
# d_crimes_hate | What it said in the paper | deed=crimes hate
"Four doors down from me," says {Name}. "They took her clock. It was not worth a thing, it was only that it was hers." {They} is not saying that it was you. {They} is looking at the table while {they} is not saying it.
> "I will see what I can do about a clock." | w+5 t+4 cost:0.6 | It is on her step by the morning, and it is going. {Name} never brings it up. But there is a cup out for you, the next time, before you have sat down.
> "It was not me." | w+1 t-1 | "I did not say so," says {Name}. It is probably even true. It does not seem to have helped anybody.
> "People should buy better doors." | w-4 g+6 | "Yes," says {Name}, "I suppose that is how you would see it," and does up {their} coat.
# d_fights_like | Somebody else's tooth | deed=fights like
"Go on, then," says {Name}. "From the beginning. I have had it from three people, and in one of them you had a horse." {They} has cleared a space on the table, and put the salt in it, for you, and the pepper, for the other one.
> Tell it straight | w+4 t+4 | It takes about nine seconds, told straight. {Name} nods. "That is how you can tell," {they} says. "It is only the ones who were not there who have it going on all night."
> Tell it with the horse | w+6 t+1 | You do the horse. The next table has turned its chairs round. By the end of it the pepper is under the piano, and {Name} has to be thumped on the back.
# d_fights_hate | Your knuckles | deed=fights hate
"Let me see them," says {Name}. {They} means your knuckles. {They} does not say anything about them. "He has got a mother, I dare say," says {Name}, in the end, "whoever he was."
> "He started it." | w+1 t+1 | "They always did," {they} says, and you see {them} make up {their} mind to leave it there. It cannot have been easy.
> "I went round after, with some grapes." | w+5 t+3 cost:0.3 | You had not. You do, though, that night, as you have said it now. He is quite nice. He has a mother, and she makes you stay for soup.
> Put them in your pockets | w+2 t+2 | You talk about something else, the two of you, and make a very fair job of it.
# d_mug_hate | Out of a pocket | deed=mug hate
"I knew a man who was robbed in the street," says {Name}. "They got four dollars. He was all right. It was only that he never went out in the evening, after that. He was that sort of a man who used to go for a walk." {They} has not once looked at you.
> Give {them} four dollars, for him | w+4 t+3 g-6 cost:0.3 | "He is dead," says {Name}. {They} takes it, though. There is a box, by the door of the church. You hear it go in.
> "It was a hard week." | w+1 t+1 | "I know," {they} says, "it was for him." {They} sighs. "Sit down. You look dreadful. I am not going to go on about it."
> "Then he should have run." | w-6 g+10 | {Name} gets up. {They} does it quite slowly, and {they} does not come back.
# d_heists_like | A very good dinner | deed=heists like
"I am not asking," says {Name}. "I should only like you to know that I had it from someone who had it from a policeman, that it was BEAUTIFUL. He had tears in his eyes. He said that there was not a thing out of place, but the money."
> Draw it for {them}, on a napkin | w+6 t+2 | You put in the van, the clock and the man with the sandwich. {Name} follows it with one finger all the way out to the street, lets out {their} breath, and then eats the napkin.
> "I was at home with a book." | w+4 t+4 | "Which book?" says {Name} at once. You tell {them}. "Good," {they} says. "Say it just like that. Say that it was a bit slow in the middle."
# d_heists_hate | The clerk | deed=heists hate
"There was a clerk," says {Name}. "At that place that was done. He is all right. They shut him in a cupboard, he said that they were very civil. He has asked if he can go on working in the cupboard. He finds that it is the only place he can think."
> Send the clerk a bottle | w+4 t+3 cost:0.6 | There is no card with it. He has a very good idea, however. It comes round to you, by way of {Name}, that he has got a chair in there now and a lamp.
> "I hear that nobody was hurt." | w+2 t+1 | "No," {Name} agrees. "Nobody was hurt." {They} seems to have been given something heavy to hold and cannot see where to put it.
# d_cars_like | Not your car | deed=cars like
"Whose is that?" says {Name}. You say that it is a friend's. "He has a lot of friends, your friend," says {Name}. "He came by in a red one, on Monday. I will say this for him, he has a lovely taste in seats."
> "Get in." | w+6 t+2 heat+2 | You go out as far as the water, and stop. {They} winds the window down, and up. "I have never been anywhere," says {Name}, "without knowing where we were going." You drive back a different way.
> "I am only minding it." | w+3 t+2 | "Mind it round the corner, then," says {Name}. "There is a man there who used to mind it."
# d_cars_hate | On the tram | deed=cars hate
"I came on the tram," says {Name}. "There was a doctor on it. He used to have a car. He was telling everybody about it. He goes out at night, to people. He is going to have to go on the tram." It goes round and round in {their} cup, the spoon.
> Find the doctor something with wheels | w+6 t+4 cost:1 | It is not much. It has a horn like a goose. He is seen in it by half {city}, at three in the morning, going the right way for once.
> "There are other doctors." | w-3 g+4 | "I am sure," {they} says. "They will all of them be on the tram."
# d_races_like | Second gear | deed=races like
"I was on the corner," says {Name}. "I only went out for the milk. You came round there on two wheels and I threw it up in the air! I shouted! I do not know WHAT I shouted. A nun asked me to stop."
> "I heard you." | w+6 t+2 | You had not, over the engine. But {Name} goes about for the rest of the day like somebody who has won something. In a way {they} has.
> Buy {them} a pint of milk | w+4 t+2 cost:0.1 | "To the winner," says {Name}, and {they} drinks it off, there on the pavement, with {their} hat pushed back.
# d_races_hate | A cat called Bishop | deed=races hate
"They were racing again last night," says {Name}. "Down our end. There is a cat who sits in the road, there. He is called Bishop. He has got used to a certain kind of life." You wait. "He is all right. He is up a tree."
> Go up after him | w+6 t+3 | It is a tall tree. He is a big cat. It is hard to say afterwards which of you had brought down which. "Bishop," says {Name}, into his fur, "that is the person who does the driving."
> "I will take the other road." | w+4 t+4 | You do, too. It costs you a second and a half. Bishop sits out there in the middle of it as you go by the end, and he does not even look round.
# d_chases_like | Lost them at the river | deed=chases like
"They came in HERE," says {Name}. "Two of them, wet through. 'Which way did they go?' I said that I had not seen a soul. I said it was a disgrace, on a night like that, and I gave them a towel." {They} has got a glow on.
> "What did you do with the towel?" | w+5 t+4 heat-3 | {They} has it still. One of them left his notebook in it. You have a very pleasant evening with that, {Name} doing the voices.
> "You should not have done that for me." | w+5 t+5 | "I did not do it for you," says {Name}. "I have wanted to say 'I have not seen a soul' all my life."
# d_chases_hate | A loud night | deed=chases hate
"Bells," says {Name}. "Whistles. A man with a megaphone. All of it went by under my window at four in the morning, and I thought, somebody has done something terrible. And I looked out, and it was you." There are rings under {their} eyes you could put a glass on.
> "I am sorry. I will go by the canal." | w+4 t+3 | "Thank you," {they} says. After a time: "You were a good long way in front of them." {They} would not like you to make anything of it.
> "Did I wave?" | w+4 t+1 | "You did," says {Name}. "I was so cross. I had waved BACK, you see, before I could think."
# d_gym_like | Broader | deed=gym like
"Turn round," says {Name}. "No. Go on. You have come up a size." {They} gets hold of your arm above the elbow as one might feel a melon. "What is it for? You are not going to tell me that it is for the sake of it."
> Pick {them} up | w+5 t+2 | You have {them} up under the lamp before {they} has got to the end of saying no. "The dust!" says {Name}, from up there. "Put me down. No! Go along a bit first."
> "I would like to be harder to knock over." | w+4 t+4 | "Oh," says {Name}. {They} lets go of the arm. "Well, that is not the part they knock you over by." {They} seems to be sorry to have to bring it up.
# d_barrels_like | A cough mixture | deed=barrels like
"It took the varnish off my table," says {Name}. "I have never tasted anything like it. It was YOURS? I had it off a man, who had it off a man with a pram." There is a ring on the wood, and it has gone right through to the other side.
> "I have another bottle here." | w+6 t+2 | You have one glass each. You find yourselves, some hours later, on a bridge. {Name} is teaching a policeman to waltz.
> "I would put water in it." | w+3 t+3 | "I put it in the LAMP," {they} says. "It has been alight since Sunday."
# d_barrels_hate | A man asleep in a doorway | deed=barrels hate
"There is a man in my doorway," says {Name}. "He was there last night as well. He was not a drinker, he used to be a piano mover. They have found somewhere cheaper to get it, he says." {They} has put a blanket on him. "I just wondered where it all came from."
> Get him in off the step | w+5 t+4 | He is heavy, for somebody that there is so little of. He wakes up at about noon and shifts {Name}'s piano, without being asked, to where it ought to have been.
> "People will drink." | w+0 t+1 g+3 | "Yes," says {Name}. "I know. I have met people."
# d_relics_like | Out of the dirt | deed=relics like
"Let me hold it," says {Name}. You had only meant to show {them}. It is a small thing, still with the mud on it, from underneath. {They} has got it in both hands. "Somebody dropped this," says {Name}. "Somebody went back along the whole of a street, looking for that."
> "What do you think that they told people?" | w+6 t+4 | "That it was stolen," {they} says straight away. "You would have to. You could not say that you had been running." It is an odd thing: neither of you can look at it again without seeing them run.
> Give {them} the story of where it was | w+4 t+2 | You tell it, with the dark, and the drip. {Name} looks down between {their} own two feet. "And that is all under THERE?" {they} says. "All this time? And I have been walking on it?"
# d_cases_like | How you knew | deed=cases like
"The butter," says {Name}. "They say that you looked at the butter, and you said, 'It was the brother.' I have been going over it. I have looked at butter all my LIFE."
> Explain about the butter | w+4 t+2 | {They} follows it as far as the window. {They} has you go back. At last {Name} looks up with an expression of real horror. "Then who," {they} says, "ate the toast?"
> "It is mostly sitting still." | w+5 t+4 | "I do that," {they} says. {They} goes away to try it. Three days later {Name} has worked out who has been taking the milk, and is not speaking to him.
# d_cases_hate | Somebody's brother | deed=cases hate
"You found him, then," says {Name}. "They are saying how clever it was. He has two little girls. I dare say that he did it. I dare say it was wrong. I used to see him go by, on a Sunday, with one on each hand."
> "He did do it." | w+1 t+4 | "I know," says {Name}. "I do not want you to say anything. I wanted to say it to somebody who had been there."
> See that the girls are all right | w+5 t+4 cost:1 | There is an aunt. There is also, now, an envelope. {Name} hears of it, as {they} does of everything, and {they} squeezes your arm in passing, hard enough that it hurts.
# d_votes_like | Behind the curtain | deed=votes like
"I saw you go in," says {Name}. "To the place with the curtain. You were in there for a good four minutes. There are only two names on it!" {They} has the ribbon on still. You had not thought of {them} as someone with a ribbon.
> "I wanted to be sure." | w+4 t+4 | "I always want to go back," says {Name}. "I get as far as the street, and I think, oh, what if I put it in the wrong box and I have made it all happen?"
> "I drew a horse on it." | w+5 t+1 | {They} is appalled. "What sort of a horse?" says {Name} after a decent interval. It is announced on the wireless that there has been one vote for the horse.
# d_votes_hate | The other man won | deed=votes hate
"I hope that you are happy," says {Name}. It turns out that there was an election. It turns out that you have views, and that they are the wrong ones, and that {they} had a bet on it.
> "They are all the same, once they are in." | w+4 t+2 | "That is the first sensible thing I have heard this week," says {Name}. You drink to it. You find that by the third round you have formed a party.
> "Tell me why, then." | w+4 t+4 | {They} had not expected to be asked. {They} has to stop and think. It is about a lamp post, when you get down to it, on a bad corner, that somebody promised {them} in the spring.
# d_bosses_like | The big one | deed=bosses like
"I had his picture up," says {Name}. "From the wall. WANTED. I used to say good night to it, so as to be on the safe side. And I come down this morning and they have put a cross through it." {They} looks at you, and a bit round the edges of you. "Was he very large?"
> "He was as frightened as I was." | w+5 t+5 | {Name} thinks about that for a good long time. "Do not go telling anybody," {they} says at last. "It is doing them all so much good that you were not."
> Show {them} how large | w+5 t+2 | You have to stand on the chair. {They} looks up at you, in the lamplight, and {they} puts the picture back on the wall, only now with a bit of black ribbon on it, and one of you, next to it, for company.
# d_trade_like | Buy low | deed=trade like
"You got HOW much for it?" says {Name}. "I had nine of those. I used them to stand the bed on." It is only what a thing is worth in one town, you say, and what it is worth in the next. "And who is it that carries it?" says {Name}. You say that you do. "Ah," {they} says. "So THAT is it."
> "Come in with me on the next." | w+4 t+3 | {They} puts in two dollars and a button. In a week you give {them} back three, and the button. {They} has the third dollar framed.
> Buy {them} a bed | w+6 t+2 cost:1 | It has legs. {Name} lies there and looks up at the ceiling. "It is a good foot further off," {they} says, not altogether as if that was an improvement.
# d_trade_hate | What a thing is worth | deed=trade hate
"She sells eggs, there, on the corner," says {Name}. "They were four cents. You people came through on Friday with your cart, and now they are six. She has not got any more HENS." {They} has bought the eggs, you notice.
> "I will go and have a word with the hens." | w+4 t+2 | {They} tries not to. It gets out at the side of {their} mouth. "Do not make me laugh," says {Name}, "I am being angry about the price of eggs."
> Buy the whole basket at eight, and hand them round | w+5 t+3 cost:0.4 | There is an omelette in every house in the street. {Name} says that you have learned nothing at all from what {they} told you, with {their} mouth full.
# d_crafted_like | Made it yourself | deed=crafted like
"You MADE that?" says {Name}. {They} turns it over to see if there is a label. "With your hands? Out of what?" You tell {them} out of what. {They} holds it further away, and then closer to.
> Show {them} the bit that went wrong | w+5 t+5 | "I should never have seen it," says {Name}. "No," you say, "but it is there." {They} runs a thumb along it. "That is the nicest part," says {Name}. "That is the bit where you were."
> "I could make you one." | w+4 t+2 | "What would I do with it?" {they} says. But you see that {they} is already working out where it would go.
# d_courses_like | A certificate | deed=courses like
"Is it true they give you a piece of paper?" says {Name}. You show {them} the piece of paper. It has a seal. {They} reads it right through, and then the printer's name at the bottom. "'With credit,'" says {Name}. "It has got 'with credit' on it!"
> "Ask me something." | w+5 t+3 | {They} asks you why the sea is salt. It is not the course that you did. You do your best, and {they} goes off looking so satisfied that you make a note to find out.
> "I only went in to get warm." | w+4 t+3 | "I went to school for that," says {Name}, "for six years. They never gave ME a seal."
# w_rain1 | Coming down in rods | wx=rain
There is nobody out in it but you, and {Name}, and a dog who has made a mistake. You have got one doorway between the three of you. "It has only just come on," says {Name}, who has water running out of {their} sleeves.
> "It will stop in a minute." | w+3 t+2 | It does not stop in a minute. You say it again at a quarter past, at half past and at nine. By then it has become a thing that the two of you say.
> Make a run for it, together | w+5 t+2 | You run. The dog runs. There is an awning, and it holds for as long as it takes to look up at it. {Name} says a word that you had not known {they} knew.
# w_rain2 | One umbrella | wx=rain
{Name} has an umbrella. It has four ribs, and it only goes up on the one side. "You had better come under," {they} says. It is like standing under a wounded crow.
> Hold it for {them} | w+4 t+3 | You each of you try to give the other one the good half. You get exactly as wet as you would have done anyway, and it takes you twice as long.
> "You first." | w+3 t+2 | {They} goes in front, and you walk behind {them} in the dry bit, down the whole length of the street, like a very small procession.
# w_rain3 | The gutter | wx=rain
There is a paper boat going down the gutter, very fast. {Name} has stopped to look. There is another one behind it. "Somebody is up there," {they} says, "making those." You look up the hill, both of you, into the rain.
> Race them to the drain | w+5 t+1 | You back the second. {Name} has a dollar on the first, and shouts at it. It goes down with its flag up. {They} takes off {their} hat.
> Go up and see who it is | w+4 t+4 | It is a small boy at a window, with no shoes on, and yesterday's paper. "How far did they get?" he says. "The sea," says {Name}, without so much as a glance at you.
# w_fog1 | Who is that? | wx=fog
"Who is that?" says the fog. You say who it is. "Prove it," says the fog, in the voice of {Name}. You find that this is harder than you would think.
> "You owe me a dollar." | w+5 t+1 | "I do not know anybody of that name," says the fog at once, and it moves off, coughing. You bump into it again at the next corner, and it has got the dollar ready.
> Whistle something | w+4 t+3 | You do two lines. The fog comes in on the third, a bit flat. You go along like that, about a yard from each other, all the way to the lamps.
# w_fog2 | The edge of things | wx=fog
You can see {Name}, and a bit of wall. That is all there is today. "It is quite nice, isn't it?" {they} says. "It is as if they had only got round to doing us."
> "I hope they do lunch next." | w+4 t+2 | There is a smell of onions. It gets stronger. "There!" says {Name}. "You see? You only have to ASK."
> Stay there until it lifts | w+4 t+4 | A church comes back first, and then a tram, looking surprised. {Name} is quite sorry. "It was tidier before," {they} says.
# w_cold1 | Your breath | wx=cold
It is so cold that the pigeons are walking. {Name} has got {their} hands up {their} own sleeves and is talking in little clouds. "I read that it is the same water," {they} says. "It goes round. That was in somebody else, last week."
> "Then I would like to know who had the kippers." | w+5 t+2 | {They} laughs, and it makes a very big cloud. You both watch it go up past the lamp, and over the roofs, towards somebody.
> Give {them} your gloves | w+6 t+2 | "And what will YOU do?" {they} says, putting them on. You have one each, in the end, and the bare one in a pocket. It looks as if you had been sawn in half.
# w_cold2 | Chestnuts | wx=cold
There is a man with a brazier, and {Name} has bought a bag. "I cannot eat these," {they} says, "they are too hot. I cannot let go of them, because I am too cold." {They} has been stood here for some time, apparently.
> Take turns with the bag | w+4 t+3 | You pass it back and forward. It is like holding a small animal. By the time you can eat them neither of you much wants to, but you do.
> "Put them down your coat." | w+5 t+1 | There is a pause. Then {they} makes a noise that fetches the chestnut man out from behind his brazier. "It WORKS," says {Name}, with tears in {their} eyes.
# w_clear1 | A bit of sun | wx=clear by=day
The sun has come out, on the one side of the street. Everybody in {city} is walking on that side. {Name} is there with {their} face turned up and {their} eyes shut. "Shh," {they} says. "I have had three minutes. I should like it to be five."
> Keep people off {them} | w+5 t+3 | You stand there and people go round you, like water. At five minutes exactly {they} opens {their} eyes. "Your turn," says {Name}, and squares up to the crowd.
> Stand beside {them} and shut yours | w+4 t+3 | It is red, and very quiet. You are asked, twice, if you are waiting for the tram.
# w_clear2 | Stars, few | wx=clear by=night
It has cleared. You can see seven stars, which for {city} is a crowd. "That one is moving," says {Name}. "It is a chimney," you tell {them}. "Then what is it doing up THERE?" {they} says.
> Name them | w+5 t+2 | "The Kettle," you say. "The Broken Kettle," says {Name}. "The Man Who Came About the Kettle." There is no end to it. It has a plot, by the seventh.
> Ask {them} for a wish | w+4 t+5 | {They} is a while about it. "I have forgotten how it goes," says {Name}. "Do you have to say it, or do you have to not?" You think it is not. "Good," says {Name}.
# m_low1 | One of those days | mood=low
{Name} is not good today. You can tell; {they} has got the wrong buttons done up. "It is nothing," {they} says. "It is only that I got up, and there it all was."
> Do up the buttons | w+6 t+4 | You start at the bottom. Neither of you says anything. When you get to the top there is one over. "It was like that before," says {Name}, and {they} almost manages it.
> "Come out and look at the river." | w+4 t+4 | You go and look at the river. It is brown, and it is going somewhere. A crate goes by with a cat on it. "Well," says {Name}, by and by, "she seems to be getting on with it."
> Leave {them} be | w+2 t+3 | It is what {they} asked you for. You do it well. {They} is there again tomorrow and so, it is noticed, were you.
# m_low2 | An anniversary | mood=low
"It is today," says {Name}. You wait. "It is just a date. I should have been all right, only the butcher put it on the receipt." {They} has got the receipt there, folded up small.
> "What were they like?" | w+6 t+5 | "Loud," says {Name}. It comes out in a rush. Loud, and always late, and no good with money. {They} talks until the lamps go on, and {they} looks ten years younger, and dreadful.
> Order a drink for whoever it was | w+5 t+4 cost:0.2 | It sits there, between you, and it is nobody's. When they come round to clear, {Name} puts a hand flat over the top. "Leave that one," {they} says.
# m_worried1 | A brown envelope | mood=worried
There is a brown envelope on the table, and {Name} has put a cup on it. "It came this morning. I know what it is," {they} says. "It might not be. While it has got a cup on it, it might not be."
> "Shall I open it?" | w+4 t+5 | It is from a library. It is eleven years late, and they would like to know if {they} enjoyed it. {Name} puts {their} head down on the table, and you see {their} back shaking, and you cannot tell which it is.
> Put your own cup on it as well | w+5 t+2 | "That ought to hold it," you say. You both of you keep an eye on it for the rest of the hour. It does not get out.
# m_worried2 | Somebody at the gate | mood=worried
"Do not look," says {Name}. "There is a man at the corner. He was there yesterday. He was there in the rain! What does he want?" {They} has moved {their} chair twice, so that there is a wall behind it.
> Go over and ask him | w+6 t+4 | He is waiting for a girl. She said Tuesday. He does not know which Tuesday. You bring him over, and {Name}, who has not slept, gives him {their} cake.
> "Swap hats with me." | w+4 t+2 heat+1 | You go out in {their} hat. He does follow you: for about a mile, and then he catches up, very much out of breath, and says that you have dropped your glove.
# m_good1 | A very good day | mood=good
{Name} is in a good mood. It is alarming, rather, like seeing a bank with its door open. "I found it!" {they} says. "It was in the other coat!" It does not come out, then or afterwards, what it was.
> "I am so glad." | w+4 t+2 | "So am I," says {Name}. "I had got it into my head that it was my FAULT." {They} pays for everything. {They} gives a tram conductor a flower.
> Ask what it was | w+3 t+3 | {They} stops. {They} looks in all of the pockets, one after the other. The light goes slowly out of {their} face. You help {them} look till closing time.
# m_good2 | It is somebody's birthday | mood=good
"I do not make a fuss of it," says {Name}. There is one candle, in a pie. "Somebody has to know, that is all. In case of an accident." {They} is looking at you over the candle with a face of about seven.
> Sing | w+6 t+2 | You sing it all, both verses, and the one with the monkey in it. The whole place joins in at the end. {Name} is scarlet, and would like it written down that {they} asked you not to.
> "How old?" | w+3 t+2 | "Oh, about that," says {Name}, showing you with {their} hand, off the ground. {They} blows out the candle before you can think of anything else.
# m_sore1 | A cross word | mood=sore
"Do not you start," says {Name}. You have not so much as sat down. There has been a tram, a landlord, and a person who said "cheer up". You are the fourth.
> "I have come to be shouted at." | w+5 t+4 | {They} shouts at you. It is comprehensive. It takes in the price of coal. "Thank you," says {Name}, hoarsely, at the end. "What was it that you wanted?"
> Go out, and come in again | w+4 t+2 | "Good evening," you say. {They} looks at you. "Good evening," {they} says, with a very great effort, and you go on from there.
# m_sore2 | Not speaking | mood=sore
{Name} is not speaking to anybody. {They} has written it down on a bit of card, and is holding it up. It has been a long day, you gather; there is a lot on the back.
> Write one of your own | w+5 t+2 | GOOD, you put. {They} reads it. {They} turns over the card, and there is a bit of space at the bottom. YOU HAVE SPELT IT WRONG, writes {Name}. You had not. It cheers {them} up no end.
> Nod, and sit | w+3 t+4 | It is a very peaceful evening. At the end of it, {they} hands you the card. "Keep it," {they} says. "You never know."
# h_hot | They have your picture | heat=3-
"Sit with your back to the window," says {Name}. "They have been round, with a picture. It is not very like. They have made you look as if you had a plan." {They} moves the lamp, so that you are in the dark, and {they} is not.
> "Then I had better not stay." | w+4 t+6 heat-3 | "No," says {Name}. "Go by the yard." {They} puts something in your pocket as you pass. You find out afterwards that it is a sausage roll.
> Stay and finish the drink | w+4 t+1 heat+2 | You both of you listen to the street. It is the best drink that you have had all week. {Name}'s hand is quite steady, but {they} has put in salt for sugar.
# h_hot2 | A policeman's cup | heat=2-
There is a cup on the table, still warm. It has got a moustache on it, in tea. "He has just gone out," says {Name}. "He was asking whether I would say you were a violent sort of a person. I told him that you once cried at a horse."
> "That was private." | w+5 t+4 heat-3 | "He has put it in his book," says {Name}, very satisfied. "I saw him write it down. 'Horse.' They will be looking for quite a different sort of somebody by now."
> "What did he say about me?" | w+3 t+3 | "He said that you had got nice manners," {they} says. "He was ever so worried about it."
# n_new | New in town | lv=-5
"You are still looking at the street signs," says {Name}. "It will wear off. After a time you stop looking up, and the week after that somebody asks YOU the way. You will tell them wrong." It is said kindly. You had not thought it showed.
> "What should I know?" | w+4 t+4 | "Do not run," says {Name}. "Pay for the first one yourself. And if somebody tells you that they are only trying to help you, count your fingers." {They} thinks. "I am only trying to help you."
> "Which way is the river?" | w+4 t+2 | {They} points. It is in the other direction. "There," says {Name}. "Do you see how easily it happens?"
# n_gang | The company you keep | gang=1
"I saw some of your lot," says {Name}. "Outside the baker's. There were nine of them, all in a row, and all of them eating a bun." {They} appears to have been struck by it. "I have been frightened of those people for a YEAR."
> "It is mostly buns." | w+5 t+3 | "I shall not say a word," {they} promises. You are aware, afterwards, of having given away something quite important.
> "Did they give you any trouble?" | w+4 t+3 | "One of them held the door," says {Name}. "I should like to make a complaint about it. I had made up my mind about him."
# n_gone | Where have you been? | gone=6
"Oh," says {Name}. "It is you." {They} goes on with what {they} was doing. {They} has stopped doing it. "I had thought that you were dead, or that it was something I had said. I had got quite used to its being dead."
> "I have been about. I should have called." | w+5 t+3 | "You are here now," {they} says. {They} is not going to make it easy, but there is a chair, and it has been pushed out from the table, with a foot.
> "I thought of you on Tuesday." | w+6 t+1 | "What at?" says {Name}. You tell {them}. It was a hat, in a window. {They} tries hard to be offended by it. "What colour?" {they} says.
# n_cash | You are carrying a good deal | cash=40
"You have got money on you," says {Name}. "Do not tell me. You are walking as if you had an egg in your pocket. I noticed it, and I am a friend. What do you think that THEY notice?"
> "I will take it to the bank." | w+3 t+4 | "Do," {they} says. "I shall walk with you." {They} walks on the outside, all the way, with {their} chin up, daring people.
> Try to walk differently | w+5 t+1 | You go up and down. "Now you look as though you had stolen the egg," says {Name}. It ends in {their} showing you how, and in the two of you being moved along by a constable.
# n_hurt | What they have done to you | hurt=1
"Sit," says {Name}. "What have they done to your face?" {They} has got your chin in one hand, and is turning it to the lamp. "Does that hurt?" It does. "Good," {they} says. "It would be worse if it did not."
> "You should see the other one." | w+4 t+2 | "I should not like to," says {Name}. "I should only feel sorry for them as well. I cannot be going round the whole town with a flannel."
> Let {them} fuss | w+5 t+4 hp+10 | There is hot water, and there is something out of a bottle. There is a good deal of being told. You feel a great deal better, and about nine years old.
# n_night | The hour of the night | by=night
It is the time of night when people tell you things. The place has emptied, and the lamp is making that noise. "Do you ever wonder," says {Name}, and {they} stops, and moves a match from here to there.
> Wait | w+4 t+6 | It is some time. "Whether one could have been good at something else," {they} says. {They} would have liked to have been good at the trumpet. {They} has never told anyone that. {They} has never touched one.
> "All the time." | w+4 t+3 | "Yes," says {Name}. "I thought so. I see you doing it." {They} lines the match up with another one. "It passes about four."
# n_dawn | The first tram | by=dawn
There is nobody about, only the two of you and a man hosing the street. The light is coming up like something they are not sure about. "I like it now," says {Name}, "before it has been anybody's."
> Share the first bun out of the oven | w+5 t+3 cost:0.1 | The baker hands it out through the grating, in his bare arms. It is too hot for you to hold and too good to put down. You do not say one word till it is finished.
> "It will be somebody's by nine." | w+4 t+2 | "Then hurry up," says {Name}, and {they} walks off down the very middle of the road, with {their} arms out.
# n_stories | The one that everybody tells | 
"Has anybody told you about the elephant?" says {Name}. You have been told about the elephant by eleven people. In {city} they none of them agree on anything else about it.
> "No. What elephant?" | w+6 t+2 | It is a very good elephant. It is a different colour from the others. {Name} stands up for the part with the bridge. When it is done {they} looks at you, narrowly. "You had heard that," {they} says.
> "Was it you, or was it the bishop?" | w+4 t+3 | "It was ME," says {Name}. "It was me the entire time. I held the bucket. The bishop came along afterwards, and had his picture taken."
# n_cards | A hand of something | 
{Name} has got out a pack of cards. "Do you play?" You do. It turns out, after a quarter of an hour, that you have been playing one game, and {they} another, and that you are both of you winning.
> Say nothing, and play on | w+5 t+3 | It gets to be very exciting. A man at the next table asks what it is called. "It has not got a name," says {Name}, laying down the seven. You groan. You are not sure why.
> "What are the rules?" | w+4 t+2 | {They} tells you. You tell {them} yours. You write it all out, on the back of a menu, and get it down to one set. It is no good at all. You go back to the other way.
# n_dog | Somebody's dog | 
There is a dog here with a note tied to it. NOT LOST, it says. JUST LIKES A WALK. It sits down across your foot. {Name} reads out the note a second time. "I wish that I had one of those," {they} says.
> Write {them} one | w+6 t+2 | You put it on the back of a ticket. {Name} pins it on. {They} wears it for a week. Two people take {them} by the elbow, and bring {them} home.
> Walk the dog home | w+4 t+3 | It has no idea of going home. It takes the two of you to a butcher's, a church, and a widow with a biscuit. You are out till dark. It drops you off at your own door.
# n_photo | A photograph | t=15
It has dropped out of {their} coat. It is a photograph: six people on a beach, all with their eyes shut. {Name} picks it up quickly, and then not so quickly. "That is me," {they} says, "on the end. That was the good one. In all of the others we had our eyes open, and you could see."
> "Which of them took it?" | w+5 t+5 | {They} has never been asked that. {They} looks at it. In front, on the sand, there is a long thin shadow with its elbows out. "Oh," says {Name}. "So there WERE seven of us."
> "You have not changed." | w+5 t+2 | "I was FOUR," says {Name}. But you see {them} looking, in the back of a spoon, with {their} eyes shut.
# n_debt | A dollar, from before | t=8
"Here," says {Name}, and holds out a dollar. "It is yours. I had it off you." You do not remember this. "It was raining, and you said that it did not matter. It has been on my mind."
> Take it | w+4 t+5 | "There," {they} says, and breathes out. You see that it is not a small thing. You put it away as if it were not one.
> "It really did not matter." | w+3 t+2 | "I KNOW it did not," says {Name}. "That is how they get you." It goes on for some time. The dollar ends up in a blind man's hat, and he says that he hopes you two will be very happy.
# n_window | A light across the way | by=night,dusk
"There is a man over there who dances," says {Name}. Across the way there is one window lit. There is somebody going round and round in it, with his arms held out, and nobody in them. "It is every night at this time. I have never been able to hear what it is to."
> Try to guess from his feet | w+5 t+2 | "A waltz." "It is not, he is doing it in FOUR." You both of you have a go at it, on the pavement. He looks out. He holds up the record to the glass, so that you can read it.
> Watch | w+4 t+4 | It stops, after a bit. He bows. He turns down the lamp. "She must be very good," says {Name}. "He never steps on her."
# n_shoe | One shoe | 
{Name} has lost a shoe. {They} did have it. There was a grating, or there was a goose; the account is not very clear. {They} is standing on one leg, with a hand on your shoulder, as if this were something that might happen to anyone.
> Give {them} yours, and hop | w+7 t+1 | You go the length of the street like that, the two of you, with three shoes. People take off their hats. They must think that it is for charity.
> Go back for the goose | w+4 t+3 | You find the goose. It is not wearing it. It has the look, however, of a goose who knows something.
# n_advice | Asking for a friend | t=12
"What would you do," says {Name}, "if you knew something about a person, and they would be happier if you told them, and you would not?" {They} is not looking at you. "It is for a friend of mine."
> "Tell your friend to tell them." | w+4 t+4 | "{They} would not like it," says {Name}. "{They} thinks that it would all come down like a shelf." You say that people have been known to help pick things up.
> "Tell your friend to wait until they ask." | w+4 t+5 | "They have never asked," says {Name}. "That is what is so... No. You are right. I shall let {them} know." {They} does not say any more, but {they} pays for yours.
# n_quiet1 | Nothing much | 
It has been a day like any other. {Name} tells you about it. There was a queue. There was a man with a ladder. The soup was hot. It comes to you, at about the ladder, that you have been looking forward to this.
> "What did he want the ladder for?" | w+4 t+3 | "I do not know!" says {Name}. "I have been thinking about it ever since. He was not going to a wall."
> Tell {them} yours | w+4 t+4 | You leave out a certain amount. {They} nods where the holes are. "And did you have any lunch?" says {Name}.
# s_cold1 | A chair, turned round | grudge=25
{Name} has seen you come in. {They} turns {their} chair, so that you have got the back of it. "I have nothing to say to you," {they} says, to a wall. "I have been thinking of it all week, what it was that I had not got to say."
> "I was wrong. I am sorry." | w+6 t+2 g-20 | It is quiet for a good long while. "Say it to my face, then," says {Name}. {They} turns the chair. You say it to {their} face. It is a good deal harder, and you both of you know that it is.
> "Then I will say it, and you can listen." | w+2 t+3 g-10 | {They} listens. {They} does not once turn round. At the end of it {they} says, "Is that all?" But it has gone out of {their} shoulders, some of it.
> Leave | w-1 | "Yes," you hear {them} say, to the wall. "That is about what I thought."
# s_cold2 | You have got a nerve | grudge=25
"You have got a nerve," says {Name}. {They} says it as somebody might say that you had got a hat. "Coming in here. Sitting down. I dare say you will want a cup of tea, next." {They} has got the pot in {their} hand.
> "I would like to put it right. What would it take?" | w+5 t+3 g-18 cost:2 | {They} tells you. It is not much; it is only quite exact. You do it, to the letter, that same day. {Name} looks into the bag, and at you. "You forgot the string," {they} says, but {they} pours.
> "I deserved that." | w+3 t+4 g-12 | "Do not you agree with me," says {Name}. "I am not done." You are there until ten. You are given the tea about half way through, so that you will be able to go on being told.
> "It was nothing. You are making a lot of it." | w-5 g+8 | The tea goes over your shoes. It is only warm. {They} had let it go on standing while {they} made up {their} mind.
# s_cold3 | Across the street | grudge=25
You see {Name}, and {Name} sees you. {They} crosses over the road. There is a tram coming. You are left there, on two pavements, with the tram stopped in between, and forty people looking out of it to see who it is about.
> Shout that you are sorry, through the tram | w+6 t+2 g-18 | "What does it say?" an old man asks. It is passed down the seats to him. "They say that they are sorry!" "Well, go ON, then!" the whole of the tram tells {Name}. It cannot move until {they} does.
> Wait until it has gone by | w+2 t+4 g-10 | It goes by. {They} is still there. {They} could have been at the corner by now. "Well?" says {Name}, over the empty road.
# x_hurt1 | Visiting hours | state=hurt
{Name} is in the end bed, by the window, propped up like a letter. "It looks worse than it is," {they} says. It looks fairly bad. There is a grape on the blanket. It is just the one. It seems to be {their} whole supply.
> Sit there till they throw you out | w+8 t+6 | They throw you out at eight. You go round and come in by the coal door. "I was hoping that you would," says {Name}. "They turn the lamp off, you know. I am not frightened. It is only rather dull."
> "Who did this?" | w+4 t+5 | "A stair," says {Name}. "A bus. I have told four people, and I have got it different every time." {They} pats the blanket. "Do not go and hit a bus for me. Tell me what it is like out."
> Do the voice of the man in the next bed | w+7 t+3 | "Oh, DON'T," says {Name}, holding on to {their} ribs. The man in the next bed says that it is not a bit like him, in exactly that voice, and the nurse has to come.
# x_hurt2 | Something to read | state=hurt
"They have given me a book about bees," says {Name}, from the pillows. "I have read it four times. I know all that there is, now, about bees. I lie here at night, and I think, who is looking after them?"
> Read it aloud, as if it was a murder | w+7 t+4 | The whole ward has stopped coughing. "It was the drone," somebody whispers. When you get to the queen there is a cry from bed nine. You are asked to come back for chapter two.
> Bring {them} the news | w+5 t+5 | You tell {them} who has been seen with whom. {They} has a better colour by the end. "I shall have to get up," {they} says. "It is all going to pieces out there."
# x_wed1 | Newly married | state=wed
{Name} has a ring on, and keeps on catching it on things. "I am not used to it," {they} says. "I put my hand in my pocket and I think, who is THAT?" There is rice in {their} hat. It has been there since the wedding. {They} seems to know about it.
> "And how is {spouse}?" | w+6 t+3 | "{Spouse} hums," says {Name}. "In the mornings. I had never known. Nobody had told me!" You can see that {they} would like you to think of this as a complaint.
> Pick out the rice | w+5 t+3 | You put it in a saucer, eleven grains. "Leave one," says {Name}.
# x_sad1 | The one we do not mention | state=split
"You will have heard," says {Name}. "About me and {ex}. I would sooner that you got it from me. I said a thing. It was a true thing. I had been keeping it by for years, and I got it out, and I looked at it, and I threw it."
> "What would you say now?" | w+5 t+5 tie:ex+10 | It takes {them} a long time to find it. "I should say, 'Have you eaten?'" says {Name}. You mention, on your way past, as anyone might, that {ex} has not.
> "I am on your side." | w+4 t+2 tie:ex-4 | "I do not want you on my SIDE," {they} says, "I want it to be last week." {They} has a drink of your drink. "Thank you, though."
# x_away1 | Not from round here | state=away
"It is all the wrong way round, here," says {Name}. "The trams go up the hill! There is a man at the baker's who calls me 'love'." {They} is a long way from home, with one bag. You had not expected to see {them}, nor {they} you.
> Show {them} the only good place to eat | w+6 t+3 | You have found it yourself just this week. "Well, that is all right, then," {they} says, over the plate, to the town at large. "There is that."
> "Why did you go?" | w+4 t+6 | "I wanted to see if I was the same everywhere," says {Name}. {They} looks out at the wrong street. "I am. It is a great nuisance. I need not have brought the big case."
TXT;
