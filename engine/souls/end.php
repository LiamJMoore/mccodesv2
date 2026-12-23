<?php
// The people at the far end of the line: Carrow to Zero Halt. How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
@ augusta | Augusta Penn | Augusta | Passport Office, room forty | she | city=11 temper=sharp door=alibi sweet=barnaby
is: Knows who everybody is, on paper, which she says is the only place that it can be done.
stranger: A woman comparing a face with a photograph, and preferring the photograph
taste: crimes+0 heists+1 cases+1 chases+1 votes-1 fights-1 mug-2 courses+1
loves: Passport in a Good Name, Watermarked Paper, Notary Seal, Heavy Signet Ring, Bottle of Scent
hates: Week of Newspapers, Baseball Bat
ties: barnaby+15 vesper+40 nib-25 perpetua+20 wendell+15
day: 23-7 * * - | An address that she has not registered | asleep, presumably
day: 7-9 1-5 * downtown | The Ministry steps | going up them, for the exercise, and for the look on their faces
day: 9-17 1-5 * downtown | Room forty | behind a pile of people
day: 9-17 6 * market | The paper merchant | feeling the paper
day: 9-17 7 * docks | The river steps | burning something small
day: 0-24 * * strip | The Diplomatic Bag | facing the room, with her back to a very good mirror
of vesper: "I have never met her. She sends me a gentleman, with a hat and no past. I send him on with one. We have been doing it for thirty years. She once put in a scone."
of barnaby: "He makes them a coat for the name that I have given them. He asks me, 'What sort of a man is he, this Robinson?' Nobody else has ever read my work so closely."
of nib: "She wrote that four thousand people do not exist. It was very well researched. I had to give nine of them children."
secret: Augusta Penn has issued herself eleven passports, and cannot now say for certain which of them was the first
msg robinson: Mr A. Robinson has crossed the border. He was asked for the name of his mother, and he said yours. Quick of him. You have a son, therefore, aged forty-four. I have put it in the file.
# first | A poor likeness | first
"This is not you," says the woman. She has never seen you before. She is holding up a card with your picture on it, from some file that you were not aware of. "It is better than you. I would try to look more like it, if I were in your place."
> Try | w+6 t+3 | You try. She holds up the card and shuts one eye. "The chin," she says. "Up. There. Now you may go abroad." She puts the card away in a drawer with a lock. "Penn. Augusta Penn. Room forty."
> "Where did you get that?" | w+4 t+5 | "From where you left it," says the woman. "One always does leave it, somewhere." You see what she has written on the back: "Would do." "Penn," she tells you.
> "Which one of us do they want?" | w+5 t+4 | "Oh, him," she says. She drops it in the stove, and you watch your hat go. "I am Miss Penn. You owe me a face."
# robinson | A man without a mother | once t=8
"He has a name," says Augusta. "He has a trade, a scar and a sister in the country. He goes at midnight. I have just now seen that I have not given him a mother." She has got her pen in the air. "They always ask that. One cannot say 'Smith'. The whole border is on the look-out for a Mrs Smith."
> Give her your mother's name | w+7 t+7 msg:robinson:26 | She writes it down with great care. "It is a real one," says Augusta. "You can always tell, they come out so quickly." She blots it. "He will look after it."
> "Give him one who ran off." | w+5 t+5 msg:robinson:26 | "And he does not like to speak of it." She looks at you, very nearly with respect. "The sergeant will be ashamed of having asked. Oh, that is good. That is quite horrible."
# eleven | Eleven of her | once t=20 after=robinson secret
They are all laid out on the desk, like a hand of patience. Eleven, and it is her in every one. Anna. Greta. A Mrs Pell. "One likes to have a spare," says Augusta Penn. "And then one likes to have a spare for the spare. I had a birthday last week, and I looked in the drawer to find out how old I was." She moves one of them, a quarter of an inch. "It is not here, you see. I think I must have used it for somebody."
> "Pick the one that you would like." | w+7 t+6 | "Is that allowed?" says the woman who allows it. She has never yet been seen to hesitate. In the end she puts her finger on one of them. It has a slight squint, and is laughing at the photographer.
> "You are the one who does the crossword in pen." | w+6 t+7 | She opens her mouth, and she shuts it. "So I am," says Augusta. She looks round at the other ten as if to see whether they had known.
> "What is it worth, not to mention this?" | w-9 t-9 g+28 | "I have your card," says Augusta Penn. "I have your mother. It would take me four minutes to see to it that you had never been born." She caps her pen. "Do go on."
# queue | Number three hundred and six |
"Three hundred and six!" the clerk is calling. There is a bench a hundred yards long, and a man on the end of it who has gone to sleep. He has got three hundred and six in his hat. He has got moss on him. "He was here before I came," says Augusta. "Nobody likes to."
> Wake him | w+5 t+3 | "Is it me?" says the old man. He goes up to the window. It is about a dog licence. She stamps it and she comes round, on purpose, to shake his hand.
> Take the number, and leave him be | w+3 t+2 | You find yourself the owner of a licence for a dog called Major. Major, it turns out, is a very old dog. He is outside. He has been waiting as well.
# eyes | Colour of eyes |
"Hazel," says Augusta. "They all put hazel. I have got nine thousand hazels in here, and I never saw a pair in my life." She has pulled your lamp round. "What would you call those?"
> "Tired." | w+5 t+4 | She writes it down. She writes it down in the box. "It is the first honest one in the building," she says, "and they will have to let you in anywhere."
> "Hazel." | w+4 t+2 | She lays down her pen. She looks into them for so long that the queue starts to cough. "Well, I am damned," says Augusta Penn.
# committee | Form ninety | once did=pardon=signed,left,torn
"I had to type it," says Augusta Penn. "Your pardon. It came down from the Undersecretary with a cross where the name goes. I said, there is no form for that. He said, then make one." She lays it in front of you, blank. It has a number in the corner. "I made it," says Augusta. "Form ninety. It has only been used the once, and I was never told how it came out."
> "How does it file?" | w+5 t+3 | "Badly," she says. "It is the only paper in this building that says a thing did not happen. I have put it between Lighthouses and Livestock, and I look the other way."
> "How do you think it came out?" | w+3 t+4 | She takes her time. "You stand like someone who has not got it in their pocket," says Augusta, "or like someone who has, and can feel it. I am seldom at a loss." She stamps your hand. It says SEEN.
> "Give me one for a friend." | w+3 t+2 | "Forty people have asked me that since breakfast," she says. "You are the first who has not said what the friend did." She does not give you one. She does let you see that the drawer is not locked.

@ barnaby | Barnaby Stile | Barnaby | Tailor, by appointment | he | city=11 temper=grand door=counter:armour sweet=augusta
is: Has measured four governments, and says that they were all of them shorter than you would think.
stranger: A man with pins in his mouth, walking round you
taste: heists+1 fights-1 crimes+0 mug-2 trade+1 crafted+2 races+0 gym+0 bosses+0
loves: Length of Lining Silk, Pair of Kid Gloves, Silk Scarf, Silver Cigarette Case, Bolt of Cloth
hates: Donkey Jacket, Can of Oil
ties: augusta+25 cosimo+35 lazar-20 fabian+30 isaura+5
day: 22-7 * * - | Over the shop | asleep, under a very well cut blanket
day: 7-18 1-5 * downtown | Stile and Daughter | on his knees, as if to propose
day: 7-13 6 * market | The cloth hall | with his eyes shut and his fingers out
day: 7-18 7 * yard | The parade ground | wincing at the infantry
day: 0-24 * * strip | The Diplomatic Bag | looking at how it all hangs
of augusta: "Miss Penn sent me round a name. That was all. 'Robinson, forty-four, has been unhappy in the north.' I thought, tweed. I cried over it, rather. It was the pockets."
of lazar: "I will say one thing. Nobody who really was a crook would dress like it."
of cosimo: "Nineteen years he has had that coat. He came in once to have it let out. By a quarter of an inch, across the chest. 'Has something happened, Mr Wray?' I said. He said, 'I have bought some spoons.'"
secret: There is no Daughter at Stile and Daughter. She went off to be a soldier, and he cuts one coat a year to what he thinks will be her size
msg coat: It has come back. The parcel. Not returned, you understand. It has been let down two inches at the cuff, with army thread, very badly, and there was a note in the sleeve. It said, "Taller than you think." I have shut the shop.
# first | Pins | first
"Do not breathe in," says the man with the pins in his mouth. He has gone round you twice. You have only stopped to look in at the window. "They all do it. They breathe in, and I make a suit for a man who is holding his breath. He has to go on doing it for the rest of his life."
> Breathe out | w+6 t+4 | You let go. It seems to have been in there since about March. "THERE you are," he says. "Forty-two, and worried. Stile. Barnaby Stile. That is what I am going to cut for."
> "How much is a suit?" | w+3 t+3 | He takes out the pins to tell you. You sit down. "Yes," he says, in sympathy, "I have a chair there for it. Barnaby Stile."
> "Which pocket do you think it is in?" | w+5 t+4 | "Left, under the arm," says the man, without so much as a blink, "and it is spoiling the line. I can move the seam for you. Stile. We never saw each other."
# robe | A coat for a condemned man | once t=8
"He is to be shot on Thursday," says Barnaby Stile, "and he wants a coat. The gentleman across the river. He was a colonel. It has got to have a heart on it, for them to aim for. He asked me to be so kind as to put it in the right place." It is lying there over the bench, bottle green, with one sleeve.
> "Put it an inch to the left." | w+6 t+7 | "It would not be anatomical," says Barnaby. He looks at the coat. He looks at it for a good while. Twelve men fire on Thursday morning; and all of them are very good shots, and hit it exactly.
> Help him with the other sleeve | w+6 t+4 | You hold the lamp. He sews like somebody writing home. "He has got a slight stoop," he says. "I have allowed for that. I should think that he will stand up straight, on the day, but one ought not to presume."
# daughter | And Daughter | once t=20 after=robe secret
There is a rail at the back with a sheet over it. He has let you see. There are fourteen coats there, and the first would fit a child. "It says 'and Daughter'," says Barnaby. "She did the buttons. She could do a buttonhole at six. Then she was going to be a soldier. I said a thing. I said that it did not hang well on her." He straightens a shoulder which nobody is in. "So I do one a year. I have to guess. I have put in a bit for the arms."
> "Send her this one." | w+7 t+7 msg:coat:70 | "There is no address," says Barnaby. "There is a regiment," you say. It is like watching a man go up to a very high window and look down. He begins to look about for some brown paper.
> "What was it that you ought to have said?" | w+6 t+6 | He takes time over it. He is a man who cuts only once. "I should have said, 'Turn round,'" says Barnaby Stile. "And then I should have said, 'There.'"
> "She will have grown out of them." | w-3 t+1 g+6 | "Yes," he says after a moment. "Naturally, she will." He puts the sheet back, and he makes sure that it is hanging straight.
# lining | What is in the lining |
"Look here," says Barnaby Stile. It is black, it is as plain as a vicar. He turns it back, and it is all birds. There are hundreds, red and gold, all going one way. "It is for a judge. He does not know. He will feel that there is something. I have found it often helps."
> "What is in mine?" | w+5 t+3 | "Ah," he says. He goes on basting. You turn out every pocket when you get home. It is a week before you find it, under the collar: a very small bee.
> "Does he not look?" | w+4 t+2 | "Nobody looks," says Barnaby. "Forty years, and there is not a man in the government who knows what he has got on the inside."
# march | The infantry | by=day
Nine hundred men go by in step. "Oh," says Barnaby Stile, as if somebody had trodden on him. "Oh, no. Look at the SEAT of them." He has turned up his collar. "I could weep. How can they be expected to go and die in that?"
> Salute | w+4 t+2 | Nine hundred heads go left. In the fourth rank there is a tall one, with a good straight back. Her coat fits. He does not see it, he has got his hands over his eyes. You wonder what you ought to say.
> "What would you put them in?" | w+5 t+2 | "Grey flannel," he says instantly. "Turn-ups. They would all of them sit down under a tree, and be sensible."
# oranges | A suit for a witness | once did=witness=spoke,vague,forced
"I dressed Aldous Crane for the committee," says Barnaby Stile, with pins in his mouth. "I made him a coat for a man who has nothing to be ashamed of. It is a matter of the shoulders." He takes the pins out, one at a time. "He put it on, and he looked in the glass. He said, take it in a little, Stile, I have got smaller. And I had, you know. I had measured him that morning."
> "It was a very good coat." | w+5 t+2 | "It was the best that I ever made," says Barnaby. "He sent it back, afterwards, brushed. There was orange peel in the pocket. I have left it there."
> "What would you make for me?" | w+4 t+3 | He walks all the way round you. "Something that does up," says Barnaby finally. "You go about as though you were expecting to be searched."
> "What did he say about me?" | w+3 t+4 | "That you never asked him the price," says Barnaby. "Or that you did. He said it twice, and I had my mouth full. He seemed to feel that it settled something."

@ jory | Lieutenant Jory Cadmus | Jory | Quartermaster, the Grey Fleet | he | city=12 temper=shy door=counter:gun sweet=
is: Has signed for eleven battleships, and can account for nine.
stranger: A young officer, counting something, and starting again
taste: barrels+1 heists+0 trade+2 crimes-1 fights+0 gym+1 courses+1 chases+1 mug-1
loves: Naval Rations, Campaign Medal, Cipher Manual, Chess Set of Strangers, Brass Barometer
hates: Dock Rum, Flare Pistol
ties: bill+25 ansel+20 morag+30 fabian-5 ilse+10
day: 23-5 * * - | A bunk, eighteen inches wide | asleep, by numbers
day: 5-12 1-5 * docks | Number nine store | counting blankets
day: 12-17 1-5 * downtown | The Admiral's office | explaining about the blankets
day: 5-17 67 * yard | The parade square | playing chess against himself, and cheating
day: 0-24 * fog docks | The signal tower | flashing "where are you" to a ship that he can hear breathing
day: 0-24 * * strip | The Slack Tide | with a lemonade, writing home
of bill: "She did the whole of the port watch in one night. They all wanted an anchor. I had to sign for them. 'Anchors, forty.' It is the only time that it has balanced."
of morag: "She comes out to lunch with us on a Friday. Everyone shaves. I think that it would break the Admiral's heart if we ever did sail, she would have to go home."
of ansel: "He finds them for me. The anchors. He has never asked how one loses an anchor. I wish that he would, because I would like to know, too."
secret: The Grey Fleet cannot sail. There are no engines in it. Lieutenant Cadmus found out in his first week, and has been forging the coal returns ever since
msg coal: The coal inspector came, and he has gone. He looked into four empty bunkers, and he wrote "Very clean." I have been sick. Then I had some toast. I do not know what I would have done if you had not told me about the hat.
# first | One short | first
"Four thousand, one hundred and six," says the young officer. There is a hill of blankets behind him. "There ought to be four thousand, one hundred and seven. I have done it three times. If I sign for them, it is a lie, and if I do not, there has got to be an inquiry, with a band."
> "You are sitting on it." | w+7 t+4 | He gets up. He looks. You have never seen anybody fall in love with a blanket. "Cadmus," he says, "Jory. Lieutenant. Do you want a job?"
> Count them again with him | w+5 t+6 | It is four thousand, one hundred and seven. It is four thousand, one hundred and nine, the next time. "They are breeding," he says, in a whisper, and he sits down, and begins to laugh. "I am Jory."
> "Sign for it. I will find you one." | w+5 t+4 | It has an admiral's name sewn in the corner. "I shall not ask," says the young man. He signs, with his tongue between his teeth. "Lieutenant Cadmus. I did not see you."
# inspector | The coal inspector | once t=8
"He is coming on Friday," says Jory. He is the colour of a sheet. "He is the coal inspector. He is going to want to look at the coal." You say that this seems natural, in a fleet. "Yes," says Jory. "It would be, wouldn't it?" He has got a button off his coat, and he is turning it over and over.
> "Lend me a hat, and I will meet him." | w+6 t+5 msg:coal:40 | It has a good deal of gold on it. You walk him round for four hours, and you tell him about your wife. By the time that you show him a hatch he would sign for the moon.
> "What is he fond of?" | w+5 t+5 msg:coal:40 | "Cleanliness," says Jory miserably. You wait. You see it come up on him, like the sun on a very small island. "CLEANLINESS," he says, and he runs to look for some white paint.
# engine | The engine room | once t=20 after=inspector secret
He holds up the lamp. You had expected that it would be loud. It is as big as a church, and there is nothing in it. There is a chair. "There never were any," says Jory Cadmus. "They ran out of money. They thought, nobody will ever ask them to go anywhere. It is eleven ships like this. Eight thousand men. They all think that it is one of the OTHERS that is being mended." There is a chess board on the chair. "I come here when I want to be by myself."
> "Has it ever been in a war?" | w+7 t+7 | "No," he says. And then you see what it is that he has been guarding. "No, it never has. None of them has. There are eight thousand of them, and every one of them is all right."
> "Your move, I think." | w+6 t+6 | You sit on the floor. It is so quiet that you can hear the pawns. "There is one other person who knows," says Jory after a time. "The Admiral plays black."
> "The enemy would pay for that." | w-9 t-10 g+30 | "They have not got any either," says Jory Cadmus. He is standing between you and the ladder. He is not in the least shy. "We had a letter. We have all been so careful. And now there is you."
# lemonade | Writing home |
"'Dear Mother,'" reads Jory. "'We are standing by.'" He looks at it. "I put that last week. And the week before that. She has got eleven years of it. She has them all in a tin." His lemonade has gone flat.
> "Tell her about the blankets." | w+6 t+3 | He thinks nobody could want to hear that. She writes by return. It is the best letter that he has ever sent, she says; how many was it in the end?
> "Tell her what you can see." | w+5 t+4 | He looks up. He puts: "There is a person here with an elbow in something. There is a moon." He goes on for four sides, and he has to be told that they are shutting.
# signal | Where are you | by=dusk,night
He is up in the tower, with the big lamp. Click, he goes, click, click. Far off somebody clicks back. "I ask them where they are," says Jory, "and they always say, 'Here.'" He is laughing. "It is Halberd. It is my friend Potts. He has been saying it for four years."
> Send something for him | w+5 t+2 | You give him a word to send. There is a pause. There is a very long string of clicks. "I had better not say that one out loud," says Jory, red to the ears. "He would like to know who you are."
> "Send, 'So am I.'" | w+6 t+4 | Click. Click, click. The answer is slow in coming. Then, one after another, right out to the edge of the dark, there are eleven little lights saying it.
# tide | On the tide | once did=fleet=sails,chose,stays
"I was on the signal deck," says Lieutenant Cadmus. "That night. I wrote down everything that was said, that is one of my duties. And then I looked at it, and there was a," he goes red, "there was a civilian in it." He has the log with him, wrapped in oilcloth. He has it open at the page. "I have put you down as weather," says Jory. "I hope that is all right."
> "What sort of weather?" | w+5 t+3 | "Fresh," he says. "Fresh, backing north." He is scarlet. "I could make it stronger. I did think about stronger."
> "Put my name in." | w+4 t+4 | He unscrews his pen. He writes it very small and very clear, and blots it, and looks at it with his head on one side. "They will shoot me for that," says Jory happily. "It looks *much* better."
> "Did they do right?" | w+4 t+5 | He thinks for so long that the tide turns. "I only do the stores," says Jory Cadmus. "But we have used a great deal more soap since. I do not think that people wash if they think it does not matter."

@ bill | Wilhelmina Treadgold | Bill | Tattooist | she | city=12 temper=dry door=fight sweet=
is: Has drawn on more of the Navy than the Admiralty has.
stranger: A woman with a needle, asking a stoker if he is quite sure about the spelling
taste: fights+2 gym+1 chases+1 heists+1 crimes+0 races+1 mug-1 bosses+2
loves: Blue Glass Vial, Surgical Spirit, Talking Parrot, Record of a Slow Song, Judge and Jury Flask
hates: Bottle of Scent, Pair of Kid Gloves
ties: jory+30 dinah+25 solly-5 isaura+30 emil+5
day: 4-11 * * - | Behind the bead curtain | asleep, on the couch, under a dragon
day: 11-15 1-6 * market | The fish quay | drawing a turbot, and it is holding still for it
day: 11-20 7 * docks | The rocks | with her sleeves rolled, letting the weather look at her
day: 0-24 * rain back | The Needle | with a full bench, all of them dripping
day: 0-24 * * back | The Needle | bent over somebody's arm
of jory: "That boy came in here for an anchor. He asked me would it hurt, and I said yes. He said, 'Then could you do it on somebody else, and I will watch?'"
of solly: "He wanted a swallow. I do what I see. He has never forgiven me, and he has never had it off, either. He shows it to people."
of isaura: "She cuts steel, I cut stokers. We swap patterns. There is a sword in Quillon that has got a mermaid down it, and a cook in this town with a quillon on his back."
secret: Bill Treadgold has one name on her that she did not put there, under the left arm, and she does not know whose hand it is
msg swallow: There was a stoker in. He wanted what you had. I said, what did they have? He said that he did not know, but you walked as if you had got it. I have done him a door. He was made up with it.
# first | About the spelling | first
"M, O, T, H, E, R," the woman is saying. "I have been asked to put MOTHRE. I ask everybody, now." The stoker nods, with his teeth in a rope. She does not look up. "Sit there. Do not touch the green one. What would you like, and who is she?"
> "What would you give me?" | w+6 t+5 | She does look up at that. She looks you over like a wall that she has been asked to paint. "A door," she says in the end. "Shut. With a light on under it. Come back when you know who is in there. Bill."
> "I am only here to get out of the rain." | w+4 t+3 | "So was he," she says, and the stoker nods. "Treadgold. Bill. The kettle is behind the snake."
> Hold the stoker's hand | w+7 t+3 | He has got a grip like a door. At the end he has MOTHER, and you have four broken fingers, or it feels like it. "You are all right, you are," says the woman. "I am Bill."
# cover | A name to cover up | once t=8
"This one wants a name gone," says Bill. He is a big sad man, with JOYCE on his arm in a heart. "I can do him an eagle. I can do him a ship. I can get anybody under a ship." She has not picked up the needle. "He has been sitting there since two o'clock, though, with his sleeve down."
> "Ask him how she takes her tea." | w+6 t+5 msg:swallow:60 | "Milk, and one," he says. "And she leaves it on the piano." He gets his handkerchief out. He goes off with JOYCE as she was, and a very small cup of tea underneath.
> "Do the ship." | w+4 t+3 msg:swallow:60 | She does him the ship. It is a lovely one, with all sail set. She shows it you after, by the lamp: down on the stern, where a ship has its name, about as big as a grain of rice.
# under | Not my hand | once t=20 after=cover secret
It is late, and the sign is off. She has lifted up her arm, to show you, like someone who shows you a bruise. "All the rest of it is me, in a mirror," says Bill. "Every line. I could tell you what I had for my dinner. But I got up, one morning, I was twenty, and that was there. One word. It is good work. It is better than mine." It is a very fine blue. It says: STAY.
> "And did you?" | w+7 t+7 | "Twenty-six years," says Bill. She lets her arm down. "I had a ticket for that night, and all. I have never been able to make up my mind if it was a threat."
> "Whose hand is it like?" | w+6 t+6 | "I have looked at every arm that has come through this door," she says. "Why did you think I do it?" She turns the lamp round, and she asks you, a bit too lightly, to push your sleeves up.
> "It is a brand, then." | w-6 t-5 g+14 | "It might be," says Bill Treadgold. She rolls down her sleeve and she does the button up. "I had been trying it out on you as something else."
# dragon | The other half of the dragon |
There is a man in the chair with half a dragon on him. "He ran out of money at the wings," says Bill. "Nine years ago. He has been round the world like that. He says that people are very kind about it, but they do ask."
> Pay for the tail | w+5 t+3 cost:1 | It goes down as far as the knee. He looks at it in the glass, over his shoulder, and he cannot speak. He turns up at your door every Christmas, from then on, to show you that it is still there.
> "Give him a knight, going the other way." | w+5 t+2 | It takes until morning. The knight has only got half a horse. "They have both of them had a hard day," says Bill, and she stands back. It is the best thing in the window.
# flash | On the wall |
The wall is all hearts, snakes, ladies, daggers. Up at the top there is a very plain one, and it is a chair. "Nobody ever has it," says Bill. "I keep it up. Every single one of them who comes in here looks at that one first. Then they have a snake."
> "Why a chair?" | w+5 t+4 | "Because you have never seen them come in here," she says, "on the day that they are paid off, with nowhere to go to."
> "I will have the chair." | w+6 t+4 | It is quite small. It hurts more than you had expected. She does not charge you. For weeks you catch sight of it, on your arm, and feel as though somebody had asked you to sit down.

@ isaura | Isaura Monk | Isaura | Cutler, in the street of the swords | she | city=13 temper=gruff door=fight sweet=fabian
is: Makes a blade a year, and asks to see the hand before she will sell it.
stranger: A woman flicking a sword with her fingernail, and listening
taste: fights+1 crafted+2 mug-2 gym+1 bosses+2 heists+0 crimes-1 courses+1 races-1
loves: Folded Steel Billet, Reel of Gold Wire, Side of Leather, Longsword With a History, Examination Coffee
hates: Zip Gun, Baseball Bat
ties: fabian+15 bill+30 tobit+15 ruth+25 lazar+5
day: 21-4 * * - | Over the forge | asleep, on her sword arm
day: 4-11 1-6 * back | The forge | at the only hour, she says, when you can see what red it is
day: 11-17 1-6 * market | The street of the swords | not selling one to a man with a deposit
day: 4-17 7 * yard | The duelling ground | walking over it slowly, looking for what has been dropped
day: 0-24 * rain back | The forge | drying things that rust, and swearing at them
day: 0-24 * * strip | The Honour Satisfied | with a glass of red, turning a table knife over
of fabian: "He has stood beside sixty men while they were killed with something that I had made. He always brings it back to me, after. Clean. He puts it down there, and he never says who won."
of bill: "She draws a line as if there was only the one. I had her do my back. I have never seen it. She says it is of a woman working."
of tobit: "A little man, with a little file. He came here on his holidays. He held a hinge of mine for an hour. I believe that he was praying."
secret: Isaura Monk leaves one flaw in every sword, an inch from the guard, so that it will break before it goes in
msg broke: There was a meeting this morning, with the Valmont boy. He had one of mine. It broke. They both stood there and looked at it. Then they went and had some breakfast. I thought that you might like to know it.
# first | The hand first | first
"No," says the woman, to a general. She has hit the sword with her nail, and she is listening to it. "It does not like you. Good day." She has another look, at you. "Show me the hand," she says. "The one that you would do it with."
> Show her your right hand | w+4 t+4 | She turns it over. She pushes on the bit by the thumb. "It has never been taught," she says, "but it is not stupid." She lets it go. "Isaura Monk. No. I will not sell you one. You may come back."
> Show her both of them, empty | w+7 t+5 | She takes a long time over that. "Oh," says the woman. She puts the sword away. You have an idea that you might have had any of them. "Monk," she tells you. "Isaura."
> "What is it saying?" | w+5 t+4 | She holds it to your ear. It is a very small high note, and it goes on and on, long after you would have thought it was over. "It is asking for somebody," says Isaura Monk. "They all of them do."
# boy | A boy with a deposit | once t=8
"He has got the money," says Isaura. "He is the Valmont boy. He is eighteen. Someone said something about his sister. He has a meeting, he says, at the end of the week, and he would like it by then." There is one on the bench, the best that she has done, and it has not got a handle on. "He held it the wrong way up."
> "Sell it to him." | w+5 t+6 msg:broke:54 | She looks at you as if you had spat. Then her face changes, a little at a time. "Yes," says Isaura Monk. "He had better have one of mine. He might go to somebody else." It is only much later that you wonder what she meant by it.
> Go and see the sister | w+6 t+5 msg:broke:54 | "It was quite true," says the sister, "what they said. It was a lovely summer." She is eating a peach. "I had better go round and tell him, hadn't I? He is so SILLY." It does not altogether work, but he is a good deal less sure of himself.
# flaw | An inch from the guard | once t=20 after=boy secret
"Give me your thumb," says Isaura. She puts it to the steel, and she draws it down. It is as smooth as water. It is as smooth as water, and there is a place. "There," she says. "In every one, for thirty years. You would never see it. If you wave it about, it will last you for your life. If you put it into a man, it goes." It is getting light, and the coals look like nothing much. "My husband was good. They gave me back his sword, and it was perfect. There was not a mark on it."
> "Does Fabian know?" | w+7 t+7 tie:fabian+8 | "He is the one who picks the swords," she says. "He has never said a thing. Somebody has a duel, and they ask Fabian, what should I have? 'Oh, a Monk,' he says. 'Nothing but a Monk.'"
> "How many has it been?" | w+6 t+7 | "Sixty bad ones," says Isaura, "that broke. They send it back, they want their money. I give it to them." There is a hook on the wall by the door, and sixty bits of steel hung on it. When the bellows go they ring.
> "So they are no good." | w-7 t-7 g+20 | "They are no good at all," says Isaura Monk. She takes your thumb off it. "It has taken me my whole life to make them so."
# red | The right red | by=dawn,day
"That is cherry," says Isaura. "That is blood. That is a bad orange, like a hotel. It wants to be the red that you get in your eyelids, if you look at the sun, and shut them." She has got the tongs in. "You are in the doorway. Either come in, or be a night."
> Shut your eyes, and tell her when | w+6 t+4 | You can feel it on your face. "Now," you say. There is a hiss like a cat, and then nothing. "Hm," she says. She holds it up. It is a bread knife. It is the best one in the world.
> Hold a coat over the door | w+4 t+3 | You stand there and are night until about half past eight. It is quite a responsibility. She thanks you, which nobody can remember her doing before.
# spoon | Knife and spoon |
She has bent the fork at the Honour Satisfied, just by looking at it. "Tin," says Isaura. "They put this in people's mouths." She has got out a small hammer; it seems that she has one on her. The waiter goes for the manager.
> Hold it still for her | w+5 t+2 | She does the whole canteen. It is two in the morning when they have the last one off you. The manager eats a pea with his, and has to go outside.
> "It is only a fork." | w+3 t+2 | "It is only a FORK," says Isaura Monk to the room. She goes on saying it all the way up the hill, stopping now and then to say it to a wall.
# valcourt | Two hundred gilt chairs | once did=duel=won,lost,stood
"I made both of those swords," says Isaura Monk. "Yours, and the Maestro's. People do not think of that. I sit at the back, and whatever happens it is me that has done it." She has got your blade across her knees. You had not seen her take it. "I know what this one did," she says. "I have been over it with a glass. I want to know what it was like."
> "Heavy." | w+5 t+4 | "Good," says Isaura. "It should be. I put that in. They come to me and they say, make it so I will not notice. I throw them out in the street."
> "It was the best thing in the room." | w+6 t+2 | She says nothing whatever. She goes on with the stone, long strokes, away from her. It is about a minute before you see that she has gone red to the ears.
> "I would sooner that I had never held it." | w+3 t+6 | "Then you can keep it," says Isaura. She gives it back to you by the handle. "It is the other sort that I worry about."

@ fabian | Fabian Crewe | Fabian | Professional second | he | city=13 temper=dry door=train sweet=isaura
is: Has attended two hundred and eleven duels, and has persuaded a hundred and fifty of them to have lunch.
stranger: A gentleman holding two coats that are not his
taste: fights+0 mug-2 bosses+1 crimes+0 heists+1 votes-1 courses+1 gym+1 races+1
loves: Matched Pair of Sabres, Supper for the Second, Pair of Kid Gloves, Half Hunter Watch, Confiscated Brandy
hates: Loaded Glove, Broken Bottle
ties: isaura+30 barnaby+35 imogen+20 cuthbert+15 ottilie+20
day: 23-4 * * - | Rooms on the square | asleep, with a card on the door, giving the hours
day: 4-8 1-6 * yard | The duelling ground | holding the coats
day: 8-13 * * market | The Cafe of the Two Colonels | getting them to talk to each other, over an egg
day: 4-8 7 * docks | The canal | walking, and not looking at his watch
day: 13-19 * * downtown | The Court of Honour | asking what, precisely, was said
day: 0-24 * * strip | The Honour Satisfied | with two glasses, in case
of isaura: "I bring them back to her, when it is over. I put it on the bench, and I would like to say something, I have it all ready. And she says, 'It was the damp.' And I say, 'It must have been.'"
of ottilie: "My sister. She sees them afterwards. I made up my mind, when I was quite young, that I should like to see them before."
of barnaby: "He sews a card into the lapel, for my gentlemen. It says, 'Are you sure?' You have to turn it back to read it. It has saved four that I know of."
secret: Fabian Crewe fought one duel himself, at nineteen, over nothing, and won it
msg colonels: The two colonels have dined. There was a coolness over the fish. By the cheese they had got as far as the war, and they found that they had both of them been frightened at the same bridge. They are going fishing. My fee is one trout.
# first | Two coats | first
"Would you be so good?" says the gentleman, and you have got a coat in your arms. It is warm. There are two men on the grass, in their shirts, a long way from one another. "It will take about four minutes. They very seldom hit anything. It is a question of who is first to notice that it is raining."
> "It is raining!" you call out | w+7 t+4 | It is not. They both of them look up. "So it is," says one, with his whole heart. The gentleman takes back the coat. "Fabian Crewe," he says. "I have been working up to that for a quarter of an hour."
> "What was it about?" | w+5 t+4 | "A hat," he says. "Or it was a goose. It has moved about a good deal." There are two bangs, and a branch comes down. "Honour is satisfied," the gentleman calls out. "Crewe, Fabian Crewe. Do you eat breakfast?"
> Hold it, and keep quiet | w+4 t+6 | There are two bangs. He shuts his eyes for it, and you see that he does. Nobody has been hit. "Thank you," he says. "One does get so tired of doing that by oneself. Crewe."
# colonels | The Two Colonels | once t=8
"They have not spoken for thirty years," says Fabian. There is a colonel at each end of the cafe, behind a newspaper. "They come here every day so as not to. They have now decided to kill each other, on Saturday. They are seventy-nine. They want me to hold both of the coats."
> Send each of them an egg, from the other | w+6 t+5 msg:colonels:50 | The newspapers come down an inch. You see an eye. There is a great deal of looking at the egg. "He remembered," says one of them, to the salt. "Soft."
> "Ask them what they will do on Sunday." | w+6 t+5 msg:colonels:50 | Fabian puts down his cup. He goes from one to the other. It is so quiet that you can hear them think. "Sunday?" says the first colonel; and the other one says, down the whole length of the room, "Good God, Percy. Sunday."
# won | A meeting at dawn | once t=20 after=colonels secret
"I did fight, once," says Fabian Crewe. He has poured out the second glass. He always does, and he never drinks it. "I was nineteen. He said that my sister was cold. She was! She would have been the first to tell you so. I was a very good shot. He had a yellow waistcoat on." He sets the glass down on the far side of the table, in front of nobody. "I won, you know. It is quite easy. It takes about as long as a sneeze."
> Drink the second glass | w+6 t+7 | He looks at you, as if you had come in through the wall. You say what you think he might have said, the man in the waistcoat: that it was a long time ago, and that she WAS cold. Fabian laughs. It does not sound as though he has had much practice.
> "And two hundred and eleven since." | w+7 t+6 | "A hundred and fifty," he says. "Out of two hundred and eleven. I do the sum, at night. I keep on thinking that there must be some number where it comes out."
> "What is a win worth, round here?" | w-7 t-7 g+18 | "I will tell you exactly," says Fabian Crewe, "one yellow waistcoat." He gets up, and puts on his gloves. You are glad, all the way home, that he has given it up.
# insult | Precisely what was said |
"'Your mother,'" reads Fabian, off a card, "'was a something.' It is the something that we cannot agree on. My principal heard 'baggage'. The other side says that it was 'cabbage'." He looks at you over the card. "I would so like it to be cabbage."
> "It was cabbage." | w+5 t+3 | You swear to it. You were behind the door. It is read into the record: Cabbage. They fall on each other's necks. The mother is said to be livid.
> "Could it have been 'bandage'?" | w+4 t+3 | He starts to write it down. He stops. "She did break her leg," says Fabian slowly. "In the spring. My dear friend. It was SYMPATHY."
# dawn | Nobody came | by=dawn
It is ten past five, and the grass is wet. There is a case there with two pistols in it, there are two chairs for the surgeons, and there is Fabian. And nobody else has come. "Neither of them," he says. "Not one." He has got a look on him that you cannot at first put a name to. "It is my favourite kind," says Fabian Crewe.
> Watch the sun come up with him | w+6 t+4 | You have one chair and he has the other. A hare comes out. It sits down exactly where a man would have stood. "Honour," says Fabian, very softly, "is satisfied."
> Do the paces | w+4 t+2 | You walk ten; you turn; you point your finger. He takes a long time to die. He does it beautifully, all over the wet grass, and then has to go home and change.
# folio | A second's opinion | once did=folio=forged,stolen,given
"I was asked to be second to Madame Beatrix," says Fabian Crewe, "in the matter of lot one hundred. There was no duel. I was to stand beside her and look as if there might be one." He taps his ash into his own hat. "I had an excellent view of your Mr Finch. I have seen men go to be shot who walked better. And do you know, I would have given anything to be him."
> "Why?" | w+4 t+4 | "She *laughed*," says Fabian. "When he had gone. I had stood beside that woman for six hours. She has a very nice laugh. It has a sort of a hinge in it."
> "He practises that walk." | w+5 t+2 | "Does he?" says Fabian. He tries it, to the corner and back. It is alarmingly good. He says that he will use it for the next one.
> "You do not miss much." | w+3 t+4 | "I am paid to count," says Fabian. "Paces, mostly. I counted the folio in, and I counted it out." He looks at the end of his cigar. "I have not been asked what I made it come to. I thought that I would mention that I had not been asked."

@ noor | Noor Ashby | Noor | Signal operator, box zero | she | city=14 temper=dry door=raid sweet=wendell
is: Knows where every train on the line is, and one or two that are not on it.
stranger: A woman in a lit box over the tracks, who has seen you, and has written it down
taste: chases+1 heists+1 crimes+0 relics+2 fights-1 mug-2 trade+0 races+0 cases+1
loves: Flask of Night Coffee, Brass Lighter, Cipher Manual, Atlas With the Old Borders, Railway Bond
hates: Flare Pistol, Tube of Grey Paste
ties: wendell+20 ilse+35 pip+15 augusta-5
day: 7-15 * * - | The bunk behind the levers | asleep, with a string from her wrist to the bell
day: 15-18 1-6 * yard | The sidings | walking the line, tapping it with a hammer
day: 15-20 7 * market | The canteen, sector two | having a cup of tea with nobody on either side
day: 0-24 * fog yard | Box zero | putting down detonators, and hoping
day: 0-24 * * yard | Box zero | with forty levers, one of them painted out
of wendell: "He sweeps a building that is not there. I can see his lamp go along the windows. Third floor, fourth floor. There are only two."
of ilse: "I flash the 11.02 through, and there is a woman in Saint Orrin who thinks that it is for her. I could not bring myself to mind. I give it one extra, now. For her."
of pip: "He wrote to the railway to ask what the signals mean. In case it could be used. I sent him the book. He sent it back, and he had put it into verse."
secret: Noor Ashby lets one train a year go through that has no number, and she has seen her own face at the window of it
msg lever: I have pulled it. The painted one. Nothing at all, for about a minute. Then a light came on a long way down, past the buffers, where the track stops. It is green. I have put it back. I thought that somebody should have that written down who is not me.
# first | Written down | first
"23.14," says the woman, up in the lit window. She has a pen. "One person. No ticket. Stood there for four minutes, looked at the box." She slides the glass back a bit further. "What are you waiting for? I only ask because I have to put it. There is not a train."
> "What do people generally put?" | w+6 t+4 | "'Lost,'" says the woman. She looks at the page. "'Lost,' 'Lost,' 'Inspector,' 'Lost.' I had one who put 'Early'." You have a think. "Put 'Early'," you say. She does. "Ashby. Noor. Mind the third rail."
> "Then what is that?" | w+4 t+6 | It is a rumble. It goes by, very low, under where you are standing, for a long time. Neither of you says a word till it has gone. "That," says the woman, "is not in the book. Noor Ashby. You had better come up."
> "I saw that you had a kettle." | w+5 t+3 | She considers it. "'Tea,'" she writes. It is warm up there, with forty brass levers, and the dark laid out below. "I am Noor," she says. "You are the first since the Tuesday before last."
# painted | Lever thirty-one | once t=8
There are forty levers and they are all polished but one. Thirty-one has been painted over, grey, and it has a bit of wire round it. "It was like that," says Noor. "There is nothing in the book. I asked, and they sent me a new book." She dusts it, you notice. She dusts round it.
> "Pull it." | w+5 t+5 msg:lever:40 | "I have been here for nine years," says Noor Ashby, "and I have never once thought of anything else." She does not pull it, not while you are there. But when you look back from the bottom of the steps she has got a pair of pliers.
> "Leave it alone." | w+4 t+6 msg:lever:90 | "That is what I say," she says. "I say it about four times a night." She pours the tea. You both of you sit so as to be able to see it.
# number | The one without a number | once t=20 after=painted secret
"Listen," says Noor. It is a train. It has got no lamps on. "I pass it through. It is one night in the year, and there is no paper on it, and I set the road and I let it by. There are people in it. They are reading, they are asleep. They look all right." The windows go past, yellow, yellow, yellow. "The third year, I was one of them. The fifth carriage. I had a blue hat on. I looked very well." She has not got hold of your sleeve; but it is close. "I do not own a blue hat."
> "Buy one." | w+7 t+7 | It is so quiet, after the last coach. Then Noor Ashby starts to laugh, up there in the dark, with forty levers. "Do you know," she says, "I had been thinking of it as something that was going to happen TO me."
> "Did you wave?" | w+7 t+6 | "She did," says Noor. "She put up her hand. Like that. As you would to somebody who was doing a good job." She polishes thirty, and thirty-two.
> "The company should be told of this." | w-7 t-8 g+20 | "They were," says Noor. "It was in the old book." She has got the pen, and she looks at the clock. "03.40," she writes. "One person. Left."
# moth | On the glass | by=night,dusk
There is a moth going round the lamp. "He is on the 21.10," says Noor. "He comes in with it, in the guard's van, he does two hours here, and goes back on the midnight. I have got him down as 'staff'." She turns the lamp down a little, so that he will not hurt himself.
> See him on to his train | w+6 t+3 | You carry him along the platform in your hat. The guard lifts his cap. "Evening, Arthur," says the guard; and he is not speaking to you.
> "What does he do?" | w+4 t+2 | "Lamps," says Noor.
# tap | The wheel tapper |
She hits the rail with the hammer, and puts her head on one side. Ting. "Good," says Noor. Ting. "Good." Tock. She stops there. She does it again. Tock. "That one is thinking about something," she says, and chalks a cross on it.
> Try the next one | w+4 t+3 | Ting. You are ridiculously happy. You do about half a mile. When you look up it is getting dark, there is a hammer in your hand, and you cannot see Noor or the station.
> "What does a person sound like?" | w+6 t+3 | She taps you on the forehead, quite gently, with one knuckle. She listens. She gets out the chalk.
# last | The ten to four | once did=ending=ashes,morning,coats,ferry,register,chair
"I put you through," says Noor Ashby. "That night. Zero Halt, one up, no lights. There is no train in the book at that hour. I pulled the lever, and the bell rang back once." It is dark in the box, except for the lamps on the frame. "I have worked here for eleven years," she says. "I never saw anybody come back down that line until you. I had to look up which light it was."
> "Which light was it?" | w+5 t+3 | "That one," says Noor. It is a small green one at the very end, and it is on. "I leave it," she says. "It uses next to nothing."
> "What did you think was up there?" | w+3 t+5 | "I thought that it was where they kept the end," says Noor. She sees your face. "Of the line," she says.
> "Thank you for the signal." | w+6 t+4 | "You saw it?" she says. You say that you did. She turns round to the frame and polishes a lever for a while. "Nobody ever says if they saw it," says Noor.

@ wendell | Wendell Oake | Wendell | Caretaker of a building that is not on the plan | he | city=14 temper=warm door=learn sweet=noor
is: Has the keys to everything here, and has been asked not to look, and does not, and says so rather often.
stranger: A man with a broom, sweeping up to a line on the floor, and stopping
taste: relics+1 cases+2 crimes-1 fights-1 gym+0 courses+1 heists+1 mug-2 chases+0
loves: Key Marked Nine, One Eyed Bear, Pot of Tea, Red Carnation, Your Own File
hates: The Quiet Project, Bomb Disposal Suit
ties: noor+35 augusta+25 cosimo+10 nettie+10
day: 23-6 * * - | The boiler house | asleep, he thinks
day: 6-12 1-6 * downtown | The building | on the second floor, with a bucket
day: 12-14 * * yard | The bench by the fence | with a sandwich, and a bird that he says is new
day: 14-20 1-6 * downtown | The building | on the third floor, of two
day: 6-20 7 * back | The married quarters | mending a swing for nobody
day: 0-24 * * market | The canteen, sector two | having a cup of tea, at the next table but one to somebody's
of noor: "There is a lady in the signal box. We have tea on a Sunday. Not together. I sit there, and she sits there. I have been moving up a table every month."
of augusta: "I do not officially have a birthday. A lady in Carrow sends me a card. A different day each year. She says that one ought to get round to all of them."
of cosimo: "He wrote to ask me how I get a shine on a floor that nobody walks on. I said, you do it for the floor."
secret: Wendell Oake has a room in that building with his own name on the door, and it was painted there before he was born
msg swing: You will think that I am an old fool. I mended that swing on Sunday. This morning it was going. There was no wind. There was nobody on it, but it was somebody quite small. I have put a drop more oil on.
# first | A line on the floor | first
He sweeps right up to the line, and he stops, and he sweeps back from it. It is only a bit of yellow paint. The corridor on the other side is just the same as on this, but for the dust. "That is not mine, that side," says the man with the broom, very friendly. "I do not know whose it is. They have let it go, haven't they?"
> Sweep it for him | w+6 t+5 | You go over the line. He holds his breath. Nothing happens to you, or nothing that you notice at the time. "Oh, that IS nice," says the man, as the last of it goes. "Oake. Wendell. I shall sleep tonight."
> "What do they do in here?" | w+4 t+4 | "I have been asked not to look," he says, "and I do not. It is on four, mostly." You have seen the building from outside. It has got two floors. "Wendell Oake," he says. "Mind, that is wet."
> "That is a very good floor." | w+7 t+3 | He is so overcome that he has to lean on the broom. "Thirty years," says the man. "You are the first one who has looked DOWN." His name is Wendell Oake, and he would like you to see the stairs.
# swing | A swing for nobody | once t=8
There is a street here with nine little houses, and a green, and a swing. The curtains are up. "They built it for the families," says Wendell. "And then they never sent any. I cut the grass. I put the lamps on, at six. I take in the milk." The swing has got one chain gone. "I did think that I might mend that. But then you start to think, who for?"
> Mend it with him | w+7 t+5 msg:swing:44 | It takes you the whole of the afternoon. He makes you try it. You go quite high. From up there you can see over the fence, and there is nothing there at all, for a very long way, and then the sea.
> "For whoever gets here first." | w+5 t+5 msg:swing:44 | "They will be tired," says Wendell. "It is a long way." It seems to settle something. He goes round and puts a stone in every bed, hot from the boiler, just for the one night.
# door | A name on a door | once t=20 after=swing secret
"I have never shown it to anybody," says Wendell Oake. "I do not know that it is allowed." It is up a stair that you would have sworn was a cupboard. There is a passage with doors in it, all the same, all numbered. The ninth has a name on it, in good black paint, gone brown. W. OAKE. "That is not me," he says. "I looked it up. That was painted the year before I was born." He has got the ring of keys, and he has his thumb on one of them. "I sweep outside it. I have always been afraid that it is quite small."
> "Shall we knock?" | w+7 t+7 | You knock. You wait, the two of you, with your hats off. And after a bit there is a sound from inside: it is a broom, sweeping up to the door, and stopping, and sweeping back. "Oh," says Wendell, and he lets out a long breath. "He keeps it nice."
> "Come away, Wendell." | w+5 t+7 | "Yes," he says. He gives the door a bit of a pat. On the stairs he says that it was the oddest thing, but the brass had been done. He had not done it.
> "What would they pay to have that key back?" | w-7 t-8 g+20 | "I should have to ask them," says Wendell Oake unhappily, "and nobody has ever been there." He walks you to the line on the floor, and waits, till you have gone over it.
# bird | A new bird | by=day
"There he is," says Wendell, breaking his sandwich. "I have not got him in the book." It is brown. It goes about like a bird. It is only that it goes past you a second time, just the same, the same hop, with its head on the same side.
> Give it a crumb | w+5 t+2 | It stops. It looks at the crumb for what seems like a very long time. Then it eats it, and goes off a different way. "He has never done that," says Wendell. "Well DONE," he says to it.
> "What will you call it?" | w+4 t+3 | "I had thought Wednesday," says Wendell. "He was here on the Tuesday, though. He was carrying a bit of string that I had not dropped yet."
# tables | One table nearer |
"That will be the fourth table from the window," says Wendell. "It has been eleven months. I did think of asking you. Do you suppose that it is too fast?" He has put water on his hair. Noor Ashby is over there, with her back very straight, not looking round, and you can see that she has moved her handbag off the other chair.
> "I would go two tables, Wendell." | w+6 t+3 tie:noor+6 | "TWO?" he says. He gets up. He sits down. He gets up again, and goes over there with his cup rattling like a tram. "Is anybody," you hear him say. "No," says Noor. "Nobody has. Not for years."
> "It is just right." | w+5 t+4 tie:noor+3 | "I thought so," says Wendell. "You do not want to go startling people. It will be July." He looks into his tea, and he smiles at it, all the way to the bottom.
# rooms | A building on the plan | once did=ending=ashes,morning,coats,ferry,register,chair
"It is not my building, that one up the hill," says Wendell Oake. "I had the key to its coal hole, that is all. I used to go in, Christmas, and see to the boiler. All those people at all those desks, and not one of them ever looked up. I left them a mince pie each." He counts on his fingers. "And next day there would be a card for me. *Oake, W. Brings pies.*"
> "What did you do with the cards?" | w+5 t+3 | "Kept them," says Wendell. He has them on a shelf, in a row, eleven of them, like invitations. "They were very well observed," he says. "One year it was mutton, and they had put that."
> "You knew what it was?" | w+2 t+6 | He takes off his cap. "I knew that they were cold," says Wendell. "I thought, somebody ought to see to that first, and then see about the other. I never did get on to the other. I am glad that somebody did."
> "Will you be going up this year?" | w+6 t+3 | "I shall see if there is anybody there," says Wendell. "If there is not I shall leave them on the step. You never know who will be passing."
TXT;
