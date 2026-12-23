<?php
// The people of Saltgate, Vesper, Cinderford and Highmere. How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
@ con | Con Rafferty | Con | Secretary of the Dockers Local 40 | he | city=2 temper=warm door=work sweet=perpetua
is: Has called eleven strikes, won seven, and still owes the baker for the first one.
stranger: A broad man on a box, being listened to
taste: gym+1 crimes-1 mug-2 heists+1 fights+0 votes+2 barrels+1 trade-1
loves: Navvy Boots, Steak and Kidney Pie, Dock Rum, Campaign Medal
hates: Bottle of Fizz, Silver Cigarette Case
ties: perpetua-20 duke+45 mags+20 nib+10 ruth+30 bram+25
day: 23-5 * * - | Two rooms over the chandlery | asleep, and talking in it, to a crowd
day: 5-8 1-6 * docks | The call-on stand | seeing who gets picked, and who does not
day: 8-12 1-5 * downtown | The Port Office | waiting outside a door, which is most of the work
day: 12-19 1-5 * docks | On his box | speaking to forty men and a dog
day: 9-14 7 * docks | The quay | mending a net that is not his
day: 0-24 * rain docks | The union hut | round the stove, with a kettle and a grievance
day: 0-24 * * strip | The Bollard | buying a round he cannot afford
of perpetua: "Miss Shaw has cost my members nine thousand hours with that rubber stamp. She was right about every one of them. I have never forgiven her for it."
of duke: "I carried his bucket for thirty fights. I would carry it for thirty more. He never went down, you know. There was a night when they asked him to, that is all."
of nib: "The only one of them who ever wrote that we were cold. They always put that we were angry."
secret: Con Rafferty was a strike-breaker, once, for nine days, when he was seventeen, and he has the wages still
msg boots: The boots came. Forty pair. No card with them. I have got the lads lined up in them like a school. I do not know who it was, and I have told them all that it was you.
# first | On the box | first
"Brothers," says the man on the box, "and that lady at the back. And you." He means you. Forty faces turn round. "Here is somebody who has come down to the docks in good shoes. What do we say to them?" There is a pause. It does not sound as if they have agreed on it.
> "Nice shoes?" | w+5 t+3 | It gets a laugh, a good one, and he waits for it to finish like a man warming his hands. "Get down here," he says afterwards. "Rafferty. Con. You have done this before."
> Give the shoes to the man in none | w+7 t+5 | He looks down at them on his feet, and nobody laughs at all. "Con Rafferty," says the man, getting off his box, and shakes your hand for too long.
> Walk on | w+1 t+2 | "That is what we say," says the man, and they do laugh. He catches you up at the corner. "No harm meant. It is a cold stand, and you were handy. Rafferty."
# kettle | The strike kettle | once t=5
There is a kettle in the union hut with a dent in it. "Strike of the long winter," says Con. "Police sergeant's head. We won that one. Penny an hour." He pours. "He is retired now. He comes in for a cup, Fridays. He likes to sit where he can see it."
> "What are you out for this time?" | w+5 t+4 msg:boots:72 | "Boots," says Con. "It has come down to boots. They are handling acid in their socks. I had a better speech ready, but it is just boots."
> Put something in the tin | w+5 t+3 cost:1 | He writes it in the book, your name and the sum, in a very round hand. "It has to go in the book," says Con. "It is the only difference between us and them."
# scab | Nine days | once t=16 after=kettle secret
He has brought you down to the end of the mole, where there is nobody. He has got an envelope with him, very old. "Nine days," says Con. "I was seventeen. There was a lockout and my mother was ill, and I went in by the back gate. Every man here has walked over somebody. I am the only one who has kept the receipt."
> "Spend it on the strike fund." | w+7 t+7 | He looks at it for a good while. "It would have to go in the book," says Con. "They would have to know who from." He goes and does it. They are quiet, he tells you after. And then old Murphy said, "Eleven days, me."
> "You have paid that back, Con." | w+5 t+6 | "I pay it every morning, at five," he says. "It does not go down." He puts the envelope away. But he walks back along the wall like a man with less in his pockets.
> "Your members might like to know that." | w-9 t-10 g+30 | "They might," says Con. He does not raise his voice. "And there is the edge of the mole, and there is you. I am a different man now. You want to thank God for that, not me."
# whistle | Not our whistle | by=dawn,day
A whistle goes. Everybody stops with a crate in the air. "That is not ours," says Con. "Ours is flat." Nobody moves. A small boy comes out from behind a bollard with a whistle, followed by the whole of his school.
> Explain to him about picket lines | w+4 t+2 | He is a quick learner. The school is out until Thursday. They get the longer dinner hour, and a member of the board of governors asks Con for his card.
> Put the crate down, and take ten minutes | w+5 t+3 | "It HAS been blown," says Con judicially. Forty men sit down in the sun. The boy blows it again, by and by, very fairly.
# gulls | Gulls and governors |
"See that?" says Con. One gull has a whole fish, and thirty gulls are shouting at it. "That is the Port Board. Now watch." The thirty have a sort of meeting. The one with the fish begins to look about it.
> "What happens to the fish?" | w+4 t+3 | "It goes in the water," says Con. "It nearly always goes in the water. That is the bit that I leave out of the speech."
> Throw your sandwich to the thirty | w+4 t+1 | There is a riot. "That," shouts Con, over it, with his coat over his head, "is a short-term solution!"

@ perpetua | Perpetua Shaw | Perpetua | Customs clerk, long room, window four | she | city=2 temper=sharp door=counter:food sweet=con
is: Has never let a crate through that was not what it said, or failed to notice one that was not.
stranger: A woman with an ink stamp, and somebody's whole life under it
taste: crimes-1 barrels-1 heists-2 trade+1 mug-2 votes+1 courses+2 relics+1
loves: Grammar for Gentlemen, Pair of Kid Gloves, Notary Seal, Refectory Porridge
hates: Carton of Export Cigarettes, Bathtub Gin
ties: con-20 duke+5 delphine+35 augusta+15 morag-10
day: 22-7 * * - | A flat with a view of a wall | asleep, with the alarm clock on a tin tray
day: 9-17 1-5 * docks | The long room, window four | stamping things, or not
day: 7-13 6 * market | The Market | weighing it again on her own scales
day: 7-13 7 * docks | The far breakwater | swimming, whatever the month, in a black cap
day: 13-22 7 * strip | The Alhambra | in the ninepenny seats, crying at a picture, silently and in order
day: 0-24 * fog docks | The end of the mole | listening to ships that she has papers for
day: 0-24 * * market | The reading room | with a dictionary, for enjoyment
of con: "Mr Rafferty shouts. I have asked him not to. He then lowers his voice, and it is a good deal worse. One hears all the words."
of delphine: "My sister. She hears everything, and I read everything, and between us we have never understood a single man."
of duke: "He came to window four to declare a parrot. He had filled the form in for it. Under 'occupation' he had put 'heckler'. I passed it."
secret: Perpetua Shaw writes the speeches that are pushed under the door of the dockers union
msg pearl: Regarding the crate. It has been "destroyed", per Regulation 12. I have forty jars of marmalade and I do not eat marmalade. One is outside your door. This message is not an admission.
# first | Window four | first
"Purpose," says the woman at window four. There is nobody else in the queue. You had only come in to get out of the wind. She has the stamp in the air. "I cannot put 'wind'," she says. "There is a box and it is not that sort of box."
> "Pleasure, then." | w+5 t+3 | She looks at the long room, the green paint, the clock. She looks at you. The stamp comes down. "That is the first one this year," she says. "Shaw. Window four."
> Fill the form in, properly, in ink | w+5 t+6 | She reads it twice. She finds nothing. You see her look for a second time, and then a small and unwilling pinkness. "Perpetua Shaw," she tells you, "and you have dotted your i's."
> "What if I had nothing to declare?" | w+3 t+2 | "Then you would be the only person who ever came through that door who did not." She stamps it NIL. "Miss Shaw," she says. "Mind the step. It is also undeclared."
# jars | Forty jars | once t=6
"This crate," says Perpetua, "is marked marmalade. It weighs what marmalade weighs. It smells of oranges." She has a face like a shut door. "I have opened six. They are marmalade. I do not like it. Nobody goes to such trouble to be honest."
> "Open the other thirty-four." | w+4 t+5 msg:pearl:48 | It is nine at night before you get to the last. Marmalade. She sits down on the floor. "Thirty-one years," she says, "and that is the first one that was just what it said." You are both a little shaken.
> "Who sent it?" | w+5 t+4 msg:pearl:48 | She turns up the paper. A Mrs Gow, aged eighty, to her son, a ship's cook, who jumped ship in the spring. Perpetua writes "delivered" on it, and goes to look for him herself. It takes her a month of Sundays.
# leaflet | A speech under the door | once t=16 after=jars secret
You have seen that hand before. A page of it was pushed under the union's door on Thursday, and Con Rafferty read it out from his box, and men threw their hats up. It is the same hand as on the form in front of you. The seven has a line through it. "I should be obliged," says Perpetua Shaw, going white, "if you would look at some other window."
> "It is a very good speech." | w+7 t+7 | "He puts the stress on the wrong word," she says. It comes out like something that has been under a stamp for years. "It is not 'WE shall not starve.' It is 'we shall NOT.' I have marked it. I have underlined it, and he will not see."
> "Does he know?" | w+6 t+6 tie:con+6 | "Certainly not. He thinks it is a clerk at the Seamen's Mission. He has sent him a ham." She straightens the forms. "I have written to say that the clerk was very much obliged for it."
> "The Port Office would love to see this." | w-9 t-10 g+30 | "Yes," she says. She takes the form back, tears it across, and then across again. "The window is closed."
# swim | Black cap | by=dawn,day
"It is four degrees," says Perpetua. She has come up the ladder like something launched. "People will tell you that one gets used to it. One does not. That is the whole point of it. Hand me the towel."
> Get in | w+6 t+3 | You say a word that is not in her dictionary. She is still laughing when they fish you out, and she looks quite different, and about nineteen.
> Hand her the towel, and look at a ship | w+4 t+4 | "The Halvard," says Perpetua, following your eye. "Timber. It says." You can hear her thinking about it all the way back to the steps.
# word | The word for it |
"There is a word," says Perpetua, "for the noise a stamp makes when there is no paper under it. I have been through as far as S." She has the dictionary open under the counter, where some people would have gin.
> "Thwartle." | w+5 t+2 | She looks. It is not there. "It ought to be," she says, and writes it in, in ink, in the margin, in a public dictionary. You are now accomplices.
> "There is no word for it." | w+3 t+3 | "Then how would one report it?" says Perpetua Shaw. She is really asking. You both think about that for some time.
# colleague | Window two | once did=pell=covered,friend,burned
"I had a colleague," says Perpetua Shaw. "At the next window but one. Nineteen years. A Miss Pell. She ruled her margins with a hair." She looks at you across the long room. It is not a warm look, but it is a very thorough one. "I believe that you were the last member of the public to be served by her before the business with the bag."
> "She was very correct." | w+4 t+3 | "She was *perfect*," says Perpetua. She has gone pink. "I have never told anybody. I used to go in early, to look at her ledgers." She stamps something that did not want stamping.
> "What do they say about it here?" | w+2 t+3 | "They say it was the damp," she says. "In this building everything is the damp. I have filed it under D."
> "I would sooner not discuss it." | w+3 t+4 | "Thank you," says Perpetua, with real relief. "Nor would I." It is the first thing that you have had in common.

@ duke | Ambrose Tull, "the Duke" | Duke | Middleweight, retired | he | city=2 temper=gruff door=train sweet=
is: Ninety-one fights, two hundred and six stitches, and lost on points to a door.
stranger: A big old man teaching a small boy how to fall down
taste: fights+2 gym+2 mug-2 heists+0 crimes+0 bosses+2 chases+1 races+0
loves: Middleweight Belt, Lessons From a Punchbag, Steak Dinner, Mug of Broth, Talking Parrot
hates: Loaded Glove, Brass Knuckles
ties: con+45 perpetua+10 solly+25 ottilie+5 dinah+15
day: 21-5 * * - | The back of the gymnasium | asleep, on his left side, guard up
day: 5-7 * * docks | The long quay | running, or what he now calls running
day: 7-16 1-5 * yard | Tull's gymnasium | holding the pads for people a quarter of his age
day: 7-16 6 * market | The Market | having his hand shaken by men who say that they were there
day: 7-16 7 * docks | The mole | fishing, without a hook, he does not like to bother them
day: 0-24 * cold yard | Tull's gymnasium | by the boiler, with six boys who say they are here to train
day: 0-24 * * strip | The Bollard | with half a pint and a parrot
of con: "He held the bucket. You find out about a man, who holds your bucket. He used to count along with the referee, only slower."
of perpetua: "She put my parrot through customs. She asked him if he had anything to say, and he said it, and she wrote it down."
of solly: "Best cut man alive. He shut my eye up in the ninth in Port Meridian with a cobweb and some swearing. I saw the tenth. I wish I had not."
secret: The Duke threw the only fight that anybody remembers, for the price of an operation, and it was not his operation
msg boy: Alfie won. On points. He was sick in the bucket and then he won. He says to say that he kept his left up like you said. You never said that, I did. I let him have it.
# first | How to fall down | first
"Chin in," says the big old man. "Arm out. And you let the floor have it, son, do not argue with a floor." The boy falls down, beautifully. The old man sees you in the doorway. "You are next," he says. He seems to mean it kindly.
> Take off your coat | w+7 t+4 | You go down eleven times. The twelfth is good. "There you are," says the old man, and he puts you on your feet with one hand. "Tull. They call me the Duke. Everybody can punch. That is what'll save your life."
> "I would rather learn to stay up." | w+4 t+3 | "So would I, once," he says. He holds a hand out, and it is like being passed a boxing glove full of walnuts. "Tull. It was on the posters as the Duke."
> Ask the boy how he does it | w+5 t+4 | He shows you, with great patience. The old man goes and looks out of the window. "That is Alfie," he tells you after. "He has not said a word to anyone since March. I am Tull."
# alfie | The left hand | once t=5
"He drops his left," says the Duke. Alfie is hitting a bag that has been mended so often there is no bag left in it. "He has got a fight on Friday. He is nine stone of string. He drops it because he is looking to see if his dad has come." The stool by the door has been empty all week.
> Go and find the father | w+6 t+6 msg:boy:60 | He is in the Bollard. It is not a thing that can be done by hitting him, and you do not do that. He comes. He stands at the back with his hat in his hands, and he does not sit on the stool.
> Sit on the stool | w+6 t+4 msg:boy:60 | You sit there every evening until Friday. Nobody says anything about it. The left hand comes up, a little, and then it stays there.
# tenth | The tenth round | once t=16 after=alfie secret
"You will have heard about the Meridian fight," says the Duke. Everyone has. Nine rounds of him winning. And then the tenth. "I went down like a gentleman. Chin in. Arm out." He is winding a bandage up, very small. "There was a girl who needed a surgeon. She was not mine. She was the other fellow's. He did not know that I knew. He still does not."
> "Did she live?" | w+7 t+7 | "She teaches the piano," says the Duke. "In Vesper. She cannot see, but by God you should hear her." He puts the bandage in his pocket. "I listen from over the road."
> "You should tell him." | w+4 t+6 | "He won the title that night," says the Duke. "He has got it on the wall. What would I be telling him?" You think it over. There is no answer that is not a punch.
> "So you did throw it." | w-6 t-6 g+18 | "I did," says the Duke. He gets up, all of him, a bit at a time. "Thirty years, they have been saying that to me in the street. I had thought you might have said something else."
# parrot | The heckler |
"Keep your hands up!" says the parrot. "Rubbish! Get a mop!" It is looking at you. "He was a present," says the Duke. "Lived nine years in the cheap seats at the Meridian Garden. He has seen some marvellous fights, that bird, and he has not got one good word for any of them."
> Keep your hands up | w+5 t+2 | The parrot looks you over, one side, then the other. "Seen worse," it says. The Duke has to sit down. It has never said that to anybody.
> Heckle it back | w+4 t+2 | There is an exchange. You lose, on vocabulary. It is asked to leave, and so are you.
# rope | Skipping |
The Duke is skipping. It is like seeing a cathedral do it. "Seventy," he says, not at all out of breath, "one. Seventy, two." The floor is taking it well. On the bench the boys are laying bets, in marbles.
> Bet on a hundred | w+4 t+2 | He does a hundred and one. He gives you a look on the last. You have eleven marbles and the respect of some very hard children.
> Take the other end of the rope | w+5 t+3 | You turn and the boys come in, one, two, three. Then there are nine of them in there and the Duke, all going up and down like the works of a clock.

@ lazar | Lazar Binnick | Lazar | Antiques, restored and otherwise | he | city=3 temper=grand door=counter:keep sweet=delphine
is: Will sell you a chair that a king sat in, and introduce you to the man who made it on Tuesday.
stranger: A man in a velvet jacket, ageing a chair with a bunch of keys
taste: relics+2 crimes+0 heists+1 fights-1 cases-1 trade+2 crafted+2 mug-1
loves: Painted Miniature, Carnival Mask, Ivory Bishop, Folio With a Missing Page, Bronze Hand
hates: Baseball Bat, Bag of Nails
ties: delphine+25 ottilie+10 imogen+30 barnaby-25 isaura+10
day: 23-8 * * - | Four posts and a canopy | asleep, in a bed that he says was a cardinal's
day: 8-12 1-5 * back | His workshop | putting three hundred years on a table
day: 12-19 1-6 * market | The shop with the lion | sitting in the window as if he were for sale
day: 8-23 7 * downtown | The museum | looking at the ones that they have not found out about
day: 0-24 * rain back | His workshop | with the shutters to, for the varnish
day: 0-24 * * strip | The Cafe Vesper | with one small coffee, holding court
of delphine: "She put her hand on a piano that I had sold for an old one. Just the flat of it. 'He was sad, the man who made this,' she said. My dear, I was. I was very sad that week."
of imogen: "I sell her mother's furniture for her. I then make some more of it. She has never had to part with a thing. I believe that they call that philanthropy."
of barnaby: "A tailor. He told me that my lapels were from two different decades. They are from two different curtains."
secret: Lazar Binnick has never sold a fake. They are all quite real, and he tells people they are fakes to keep the thieves away
msg frame: You recall the frame that we could not date? There was a letter behind the canvas. A love letter. Four hundred years, and nobody had delivered it. I have put it back. One does not like to be the one who reads it out.
# first | A chair for a king | first
He is hitting a chair with a bunch of keys, tenderly, about the legs. "Mice," he says. "Four generations of dogs. A child called Leopold." He stands away from it, and he looks at you over his glasses. "You are thinking, that man is a forger. It is quite all right. Everybody does. Sit on it, and tell me who you are."
> Sit like a king | w+6 t+3 | "Oh, but that is GOOD," he says. "From the shoulders. You have done a little treason in your time." He bows, with the keys. "Lazar Binnick. For you, half price."
> Look underneath it | w+4 t+5 | There is a chalk mark there, worn almost to nothing, that no one would ever have taken the trouble to fake. When you come up he is watching you, and he is not smiling at all. "Binnick," he says. "We shall say no more about it."
> "Who is Leopold?" | w+5 t+3 | You hear about Leopold for forty minutes. The measles. The pony. You are quite upset when he goes into the army. "Lazar Binnick," the man finishes, with a wet eye. "At your service."
# frame | A frame with nothing in it | once t=6
"What do you see?" says Lazar. It is a gold frame with a brown picture in it: a lady, or a bowl of fruit. "I have had it nine years. I cannot tell you when it is from. I, Binnick. It is like not being able to remember the name of one's wife." He has never, as far as you know, had a wife.
> "Look behind it." | w+5 t+5 msg:frame:60 | "Behind it," says Lazar slowly, "is where one keeps the prices." He takes it down from the wall, and his hands are not entirely steady.
> "It is a lady." | w+5 t+3 | He takes his glasses off and looks for a long time. "She is waiting for somebody," he says. "Do you know, I had her down as grapes."
# real | The truth about Binnick | once t=17 after=frame secret
It is all round you, in the dark of the back shop. "I shall tell you what I am," says Lazar Binnick, "and you will be so disappointed. It is real. All of it. The chair, the king, all of it. I find them in barns. But if I SAY that they are real, somebody will come in the night with a van. So I tell them I am a crook." He spreads his hands. "It is a perfect alarm. It costs nothing. Only, I have rather a bad name."
> "Does Delphine know?" | w+7 t+7 tie:delphine+6 | "She has put her hand on them," he says. "She has known for years. She says to people, 'Poor Lazar, he is such a liar.' She does it beautifully. It is the kindest thing that anybody has done for me."
> "Then what are you hitting with the keys?" | w+6 t+6 | "Kitchen chairs," says Lazar with dignity. "One has to be seen to be doing something."
> "So there is a van's worth here." | w-9 t-10 g+30 | He looks at you. All the velvet goes out of his voice. "No," he says. "There is not. It is all fake. I have told you so a hundred times. Good night."
# price | What it is worth |
A man has come in, and he wants a thing for his wife. Not a nice thing. A dear thing. "This," says Lazar, "I could not let you have. It was given to a duchess by somebody who was not the duke." It is an egg cup.
> Offer more than the man does | w+5 t+2 | You go up in fives. It is a beautiful quarter of an hour. When he has gone, with his egg cup, running, Lazar gives you the other five of the set. "One must not be greedy," he says.
> "What does she like, your wife?" | w+4 t+4 | It comes out that he does not know. It comes out over a good while, and in the end he has the chair with keys in it, and is on a tram home to ask her.
# mask | Who one is today |
There is a box of masks open on the counter. "Everyone in this town had one," says Lazar. "You wore it for a month, and you could say what you liked to whom you liked. They did away with it. They said that it led to trouble." He holds up two of them. "Which are you?"
> The one that is laughing | w+4 t+2 | "Yes," he says. "I had thought so. People do take that one, when they have had a bad week." He lets you wear it as far as the corner.
> The one with no face on it | w+3 t+4 | "That was the policeman's," says Lazar. You put it back rather quickly. "Oh, and he was the worst of the lot," he says, fondly.
# amsel | Another trade | once did=amsel=safe,robbed
"I hear you know Josef Amsel," says Lazar. "The clocks. People confuse us. He mends a thing so that it is what it was. I mend it so that it is what it ought to have been." He holds a spoon to the light. "He has a new bell on his door. It is not in keeping. I offered him a much older one. I had only just finished it."
> "He likes a loud one." | w+4 t+2 | "It is a *fire* bell," says Lazar, in pain. "I hear it from here. I have started to set my clocks by it, and that is not a thing that one says of a fire bell."
> "Is he all right?" | w+4 t+4 | Lazar takes off his glass. "He sings," he says. "He never used to. It is dreadful. I have left my window open so that he will not think anybody minds."
> "What would you say that spoon is?" | w+3 t+1 | "Georgian," says Lazar at once. He turns it over. "By Thursday," he adds, because it is you.

@ delphine | Delphine Arrow | Delphine | Tunes pianos | she | city=3 temper=dry door=alibi sweet=lazar
is: Cannot see a thing, and is very hard to hide from.
stranger: A woman with a white cane, with one ear against a wall
taste: fights-1 crimes+0 heists+1 races-1 courses+1 mug-2 relics+1 chases+0
loves: Record of a Slow Song, Music Box, Violin With a Crack, Box of Chocolates, Silk Scarf
hates: Flare Pistol, Baseball Bat
ties: lazar+25 perpetua+35 tobit+30 duke+10 cosimo+5
day: 0-9 * * - | A top floor in the old town | asleep, in the dark, she says that it saves on lamps
day: 9-12 1-5 * back | Somebody's front room | with her arm in a piano to the shoulder
day: 12-18 1-5 * downtown | The opera house | having words with a grand piano
day: 9-18 67 * market | The fountain | listening to who walks past, and who with
day: 0-24 * rain market | The arcade | under the glass, where the rain is best
day: 0-24 * * strip | The Cafe Vesper | playing something slow, for her supper
of lazar: "Poor Lazar, he is such a liar. You will have been told that he is a crook. He tells everybody. I should not go into it any further, if I were you, he has worked so hard at it."
of perpetua: "My sister rings me up on a Sunday to tell me what she has stopped at the border. This week it was a man's feelings. She did not put it like that."
of tobit: "He taught me locks, and I taught him pitch. It is all listening. He has a very quiet heart, that man. It goes like something in the next room."
secret: Delphine Arrow had her sight back for eleven days, once, and has told nobody but her piano
msg played: Somebody played under my window last night. A barrel organ, with two notes gone. It was dreadful. I opened the window so that I could hear it better. If that was you, you may do it again. Not soon.
# first | One ear against the wall | first
"You have a stone in your left shoe," says the woman with the cane. She has not turned round. "And you have been standing there for a minute, wondering if I had noticed. This wall is a B flat, by the way. Come and see."
> Put your ear against it | w+6 t+4 | It hums. You had walked by it all your life, or all today. "It is the trams, they are three streets off," she tells you. "Delphine. Now you will never be able not to hear it. I am so sorry."
> Take the stone out | w+4 t+3 | "Oh, that is much better," she says. "You were in five-four, it was making me sea-sick. Delphine Arrow. I tune pianos. And people, if they will hold still."
> "What else can you hear?" | w+4 t+5 | She puts her head on one side. "Coins, not many. A gun. A sandwich, egg." She smiles, not quite at you. "I made up the egg. Delphine."
# wrong | The wrong note | once t=6
"There is a note wrong in the opera house," says Delphine. "Not in the piano. In the audience. Row F. Every Thursday someone in row F hums, a quarter tone flat, under the soprano. She has asked me to find out who it is. She has asked me to bring her his ears."
> Sit in row F, on Thursday | w+5 t+5 | It is an old man, on his own, in a very good coat. He does not know that he is doing it. There is an empty seat next to him, and he has paid for that one too. You tell Delphine. "I shall tell her that it was the pipes," she says.
> "Tune the soprano down." | w+5 t+3 | It is so quiet that you think you have offended her. Then you see that she is doing sums on her fingers. On Thursday, for the first time in four years, everybody in the building is in tune, and only three of you know why.
# eleven | Eleven days | once t=17 after=wrong secret
She has shut the lid of the piano. "I had an operation, when I was small," says Delphine. "Somebody paid, I never learned who. It worked. I had eleven days. Then it went off again, like a lamp when you have not got another penny." She has turned her face to where the window is. "I do not tell people. They want to know if I was sad. I want to tell them about a yellow tram."
> "Tell me about the tram." | w+8 t+7 | "It was so YELLOW," says Delphine Arrow. She talks until it is dark, and then you notice that it is dark, and she does not. There was a dog, too. There was a boy with a balloon.
> Think of a man in Saltgate, and keep quiet | w+4 t+8 msg:played:70 | "You breathed in," says Delphine. "You were about to say something, and did not." She waits. "Is it that somebody would not thank you for it?" You say that it is. "Then that," she says, "is him, isn't it? That is what he would be like."
> "You could have made something of that story." | w-6 t-6 g+15 | "I did," she says. "I made it into eleven days." She opens the lid again, and plays you a scale, rather hard, until you go.
# steps | Who goes there |
You are sitting by the fountain with her. "Butcher," says Delphine, as somebody goes by. "In love. Late. Priest. In love." You look. She has got every one of them right, as far as anyone could see. "That one is following somebody. Oh. It is you."
> "What does he walk like?" | w+4 t+4 heat-4 | "Like a man paid by the hour." You take the long way, by the stairs, and she sits down on the bottom one, right in his road, and has a great deal of trouble with her cane.
> "Which am I? Late, or in love?" | w+5 t+2 | "You walk like somebody counting," says Delphine. "I have been wondering what."
# moth | Moth in the works |
"Here is the trouble," says Delphine, with her arm in the piano. "Moth. It has had all of the F sharps." She feels about. "And here is somebody's ring, and four cents, and a letter. People do put things in a piano. It is like telling a priest, only it goes out of tune."
> Read her the letter | w+4 t+3 | "'Thursday,'" you read. "'Bring the dog.'" It is signed with a cross. "Well?" says Delphine. "Which Thursday?" It bothers you both for weeks.
> "Put it back." | w+4 t+5 | She does. She puts the ring back too, and the four cents. "There," she says. She plays a chord, and it has all of it in it.

@ ruth | Ruth Gannet | Ruth | Forewoman, number two foundry | she | city=4 temper=gruff door=counter:part sweet=pip
is: Runs forty men and a furnace, and has a softer voice for the furnace.
stranger: A woman with a burned sleeve, looking at the inside of a fire
taste: gym+2 crafted+2 crimes-1 cars+1 fights+0 heists+0 votes+1 barrels+0
loves: Steel Plate, Alloy Ingot, Pit Stew, Navvy Boots, Bar of Lead
hates: Bottle of Scent, Dancing Pumps
ties: pip+15 con+30 hob+25 bram+20 nettie+30
day: 22-5 * * - | A terrace, end of the row | asleep, with the window open for the noise
day: 5-15 1-6 * yard | Number two foundry | telling steel what to do
day: 5-15 7 * back | Her step | with her boots off, and one eye on the chimneys
day: 0-24 * cold yard | Number two foundry | by the furnace door, where half the street has come to get warm
day: 0-24 * * strip | The Crucible | with a pint and a drawing of a crane
of pip: "He reads to it, nights. My furnace. I went back for my hat, once, and he was on a bucket, reading it a poem. It was burning very nice and even. I have not said anything."
of hob: "Wrote to me about a block. 'Good block,' he put. It is over my bed."
of con: "He wants me out on strike in the spring. I said, for what? He said, on principle. I said, principle does not know what it is to relight a furnace."
secret: Ruth Gannet cast the bell that hangs in the cathedral, and cast her own name inside it, where only the clapper can read it
msg crack: The crane hook had a crack in it like a hair. I would have had four men under that on Monday. You said look at it again, and I did. I am sending you a thing. It is heavy. It is a hook. Do not hang anything off it.
# first | The inside of a fire | first
"Orange," says the woman, to the fire. "I said white." It has a think about it. She sees you, in the door of the foundry, with the sweat standing on you. "You are letting it out," she says. "Come in, or do not. And stand where I can see your feet."
> Go in, and take a shovel | w+6 t+4 | You are at it till the hooter. You could not lift a spoon. "Well, it is white," she says. She has a look at your hands. "Gannet. Ruth. That will be blisters. You are welcome."
> "How do you know when it is right?" | w+4 t+5 | "It goes quiet," she says. You both listen. It is about as quiet as a train. And then you hear it, under that: it has stopped arguing. She nods at you. "Ruth Gannet."
> Stay exactly where you are | w+3 t+4 | Something goes by at about the height of your chest, on a chain, the size of a pony. "Good," says the woman. "The last one waved. Gannet."
# hook | A hair in it | once t=6
"I have passed that," says Ruth. It is a crane hook, as big as you are, chalked with a tick. "I looked at it and I passed it. It is a good hook. And I have been back to look at it four times." She has got her hand flat on it, as if it were hot.
> "Look at it again." | w+5 t+6 msg:crack:30 | She lights a second lamp. She does not say anything at all for twenty minutes. Then she rubs out the tick with her thumb.
> "If you passed it, it is good." | w+3 t+2 | "That is what they all say," says Ruth. "Forty of them. 'Ruth passed it.' It is a hell of a thing to go to bed with." She goes back to look at it by herself.
# bell | Inside the bell | once t=17 after=hook secret
It is noon. The cathedral has begun, and all down the row people look at their clocks. Ruth is not looking at anything. "Hear that?" she says. "Under the note. There is a bit of a burr." You cannot hear any burr. "Four foot wide. Five ton. They put the bishop's name on the outside of it. I thought, right. So I cut mine in the core, the night before we poured. Nobody will ever see it. It gets hit, though. Twelve times, dinnertimes."
> "I can hear it." | w+7 t+6 | And you can, very nearly. "R," says Ruth on the one. "U," on the two. Neither of you says a word until it has got all the way to the end and started over.
> "That should be on the outside." | w+5 t+6 | "What for? So as pigeons can read it?" says Ruth. But she has gone a dark red, and it is not the furnace.
> "The bishop could have it melted." | w-7 t-7 g+20 | "He could," says Ruth Gannet. "He would have to get it down first. Five ton. And I know who has got the only hook."
# glove | A glove on a spike |
There is a glove, on a spike, by the furnace door. A thumb is all that is left on it. "That is Harris's," says Ruth. "New lads always ask. I tell them that Harris said it was quicker without the tongs." She waits. "Harris is in the office. He just lost his glove."
> Do not tell the new lad | w+4 t+3 | "Is Harris still, you know?" the new lad asks you in a whisper. "In a way," you say. He never once forgets his tongs. Ruth buys you a pint.
> Ask Harris | w+4 t+2 | "I get asked for my autograph," says Harris, holding up all ten. "It is nice, really. They always have to go and sit down."
# crane | A drawing of a crane |
She has a pencil behind each ear, and she is drawing on the table, under the beer. "If you put the weight THERE," says Ruth, "it could lift itself. It could pick itself up, and walk to the next job." It has long legs in the drawing. It seems to be enjoying itself.
> Give it a hat | w+5 t+1 | She stares. Slowly she puts a feather in it. The landlord wants to wipe the table, and is told what will happen to him.
> "What is it for?" | w+4 t+3 | "For?" says Ruth. She has a drink. "I am forty-four. I have made eleven hundred hooks. It is for looking at."
# ida | Ida's fire | once did=ida=told,lied,silent,late,freed
"You were in town," says Ruth Gannet. "The night of Grice's." She does not say it as a question. "I have known Ida Marsh since we were both nine. She bit me. She has got a list of who was on that pavement, and I have read it." She folds her arms, and it is like watching a door shut. "I want to hear what you say that you were doing there."
> "The wrong thing, for some of it." | w+4 t+6 | She lets that stand in the heat for a bit. "Well," says Ruth. "That is what she says about you. I wanted to see if you would." She gives you half of her sandwich. It has a thumb print on it, in soot.
> "Carrying water." | w+3 t+2 | "Everybody was carrying water," says Ruth. "If everybody had been that says so, we would have been washed into the river." But she nearly smiles.
> "Ask Ida." | w+4 t+4 | "I did," says Ruth. "She said to ask you." She looks at you for a while longer. "You are both as bad," she says.

@ pip | Pip Arkwright | Pip | Night watchman, and poet | he | city=4 temper=shy door=mark sweet=ruth
is: Has guarded the works for nine years against anybody who might interrupt.
stranger: A thin man with a lantern, moving his lips
taste: crimes+0 heists+1 relics+1 courses+2 fights-1 mug-2 votes+0 chases+0
loves: Folio With a Missing Page, Flask of Night Coffee, Atlas With the Old Borders, Smoked Herring
hates: Sledgehammer, Dustbin Lid
ties: ruth+30 nib+10 cuthbert+25 cosimo+0 delphine+15
day: 8-16 * * - | A room behind the dye works | asleep, with a blue window
day: 16-19 1-5 * market | The library steps | taking nine books back and getting nine out
day: 16-19 67 * docks | The canal | sitting by it, as if he were waiting for it to finish
day: 19-21 * * strip | The Crucible | with a small beer, looking at one table and then not looking at it
day: 0-24 * fog yard | The works gate | swinging the lantern, for anybody who has lost the road
day: 0-24 * * yard | The works | on his rounds, with a torch in one pocket and a sonnet in the other
of ruth: "She has a laugh. I have heard it twice. I have tried it with 'hammer' and with 'river', and it does not go with either of them."
of cuthbert: "We write to each other. He is a porter in a college, and he sends me the words that they have finished with."
of nib: "She printed one of mine, once, where there was a gap. It was under the tides. It said 'by a watchman'. I have got forty of that paper."
secret: Pip Arkwright sleeps through nothing. He has let nine burglars go in nine years, because they each stopped to listen
msg verse: It is finished. It is fourteen lines, and I have left it on the furnace door, where it can be found, or burned. I have not signed it. I feel sick. Thank you.
# first | What rhymes with foundry | first
"Who goes there?" says the man with the lantern. You tell him that nobody does. "Oh," he says. He seems to be thinking about something else. "I am supposed to blow a whistle. Do you know a word that goes with 'foundry'? I have had 'laundry' for a week, and I do not think it can be borne."
> "Quandary." | w+6 t+4 | He puts the lantern down. He says it over. He takes your hand, and he shakes it, and the whistle falls out of his sleeve. "Pip," he says. "Arkwright. Did you come to steal anything?"
> "Start with a different line." | w+4 t+5 | He looks stricken, and then he looks at the page. He crosses out four verses. "That is a terrible thing to say to somebody," says the watchman, "and it is quite right. Pip Arkwright."
> "Blow the whistle, if it helps." | w+4 t+3 | He blows it. Nobody comes. "They never do," he says. "It is a nice note, though. I am Pip."
# burglar | The ninth burglar | once t=6
"There was one last night," says Pip. "Came in through the skylight. I was in the middle of the one about the canal, so I went on. I thought it would be rude not to finish." He is turning his cap round. "He sat on the stairs. He said was there any more? I ought to have reported it."
> "Was there any more?" | w+6 t+5 | "I did him the long one," says Pip. "He was crying, a bit. He went out by the door. He had left his jemmy, and I ran after him with it."
> "Did he take anything?" | w+4 t+4 | "A copy," says Pip Arkwright. It is a minute before he can go on. "He asked me if he could have a copy."
# door | On the furnace door | once t=17 after=burglar secret
"I am not a good watchman," says Pip. "Nine, there have been. I am never asleep. I hear them on the roof, and I sit there, and I think, please like poetry. And they do. They all of them stopped. If it got out I should be sent down for it." He gives you a sheet of paper, folded very small. "That is not the thing I wanted to ask you about. That one is for somebody. It has got 'hook' in it."
> "Give it to her." | w+6 t+6 msg:verse:40 tie:ruth+8 | "In my hand? Into her hand?" He looks at you as though you had told him to pick up the furnace. "There is the door," he says at last. "She looks at the door every morning. She looks at it before anything."
> "It is good, Pip." | w+7 t+5 | You have read it by the lantern twice. It is about a woman lifting something. It is good. He takes it back out of your hand, and he has to hold on to the gate.
> "Nine burglars. How much did they pay you?" | w-7 t-7 g+20 | "Pay me?" says Pip. He does not follow you at all, and then he does. He picks up the lantern. He puts it out, so that you should not see his face.
# mice | The audience |
"There are mice in the pattern shop," Pip says. "They come out at about two. They sit in a row." He would like you to understand that he is not being fanciful. "They go in again for anything about nature."
> Go and see | w+5 t+2 | There are eleven of them, in a row. He does them the one about the chimney. One of them, quite near the end, washes its face, and he falters, and he goes on.
> "What do they like?" | w+4 t+2 | "Cheese," says Pip. "It is about cheese. I do not think that it is one of my best, but one has to think of the house."
# lamp | Fog at the gate | wx=fog
You see the lantern before you see him. It goes over, and back. "Three so far," says the voice of Pip. "They were all going home the wrong way. One of them was on the canal." He sounds happier than you have ever heard him. "It is very like writing. You just keep doing this."
> Take a turn with the lantern | w+5 t+4 | You get a drunk, a doctor, and a woman with a goat. You find that you do not want to give the lantern back.
> Call out, from the other side | w+4 t+2 | "This way!" you call, and "This way!" calls Pip. Between the two of you a brass band goes by, very slowly, in single file, holding on to each other's coats.

@ cosimo | Cosimo Wray | Cosimo | Butler, Number One, The Lawns | he | city=5 temper=grand door=mark sweet=
is: Has opened the same door for thirty years, and has formed a view of everyone who came through it.
stranger: A very upright man, walking somebody else's dogs
taste: heists+1 crimes+0 mug-2 fights-1 courses+1 relics+1 races-1 votes-1
loves: Good Umbrella, Silver Cigarette Case, Grammar for Gentlemen, Bottle of Fizz
hates: Bathtub Gin, Dustbin Lid
ties: imogen+25 delphine+5 barnaby+30 dinah-5 pip+0
day: 23-6 * * - | Below stairs | asleep, at attention
day: 6-10 * * downtown | The Lawns | walking nine dogs, none of whom he has been introduced to
day: 10-17 1-5 * downtown | The front step of Number One | not at home to anybody
day: 10-17 6 * market | The wine merchant | tasting it for another man
day: 10-17 7 * docks | The boating lake | rowing, in his waistcoat, very fast
day: 0-24 * * strip | The Boot Room | in the servants' own club, with his collar undone one stud
of imogen: "Her ladyship has sold the spoons. I went to the sale, and I bought the spoons. I take them round there when there is company. She counts them back to me."
of barnaby: "He made this coat. I have had it for nineteen years. It has never once told anybody how I felt."
of dinah: "She dealt my gentleman a card, in Port Meridian, that cost him a racehorse. I was holding his hat. I have never wanted so much to laugh, and I did not."
secret: Cosimo Wray's gentleman died four years ago, and Cosimo has gone on being told by him what to do
msg dogs: You left your glove. The spaniel has had it. I have spoken to him, and he regrets it, but not very much.
# first | Not at home | first
"The gentleman is not at home," says the butler. You had not rung. You were only looking at the door. "Nor," he goes on, after giving you his attention from the hat down, "would he be. One is sorry to be so frank. It is the shoes."
> "I came to see you." | w+7 t+4 | He is silent. You would not say that his face moved. "Nobody," he says, "has ever." He looks behind him, and he comes out on the step, and pulls the door to. "Wray. Cosimo Wray. I have six minutes."
> Ask him what one ought to wear | w+5 t+3 | He tells you. It takes some time. It goes down as far as garters. "You have been most attentive," he says. "Wray. I should burn the hat."
> Take your shoes off | w+4 t+4 | He considers your socks. "I see," he says, not unkindly. "One is always meeting courage in the wrong place. My name is Wray."
# spoons | A set of twelve | once t=6
There is a leather roll on the bench beside him. "I am a thief, in a manner of speaking," says Cosimo Wray. "There are eleven here. There were twelve. I have lost a spoon that is not mine, and that is not hers any more either, and she will count them tonight. She always counts them. It is how she knows who her friends are."
> Go and find a twelfth | w+6 t+6 | You find the pattern on a stall, black as a boot. He has it bright in four minutes with his thumb. That night she counts to twelve. She looks at the last for a second longer, and she says, "Thank you, Wray."
> "Tell her there are eleven." | w+5 t+4 | "I could not do that," he says; and he does it. She laughs until she has to hold on to the piano. "Oh, Wray," says her ladyship, "I stole that one MYSELF."
# bell | The bell from upstairs | once t=17 after=spoons secret
It is a big house and there is one light in it. He has laid a place for one, at the end of a table for thirty. "He takes it at eight," says Cosimo. He does not ring for anybody to come. You see the dust on the chair. You see that there are a great many letters on the tray. "Four years in March," he says, moving a fork. "In his sleep. I thought that I would give it until the end of the week. And there is so much to be done, you know, in a house like this."
> Ask what the gentleman would like next | w+6 t+7 msg:dogs:40 | He listens to the ceiling for a while. "He would like," says Cosimo Wray slowly, "for us to sit down." He takes the chair on the left. You take the one on the right. It is very good soup.
> "Who pays the wages, Cosimo?" | w+4 t+6 | "I do," he says. "I invested some of it for him. He has done rather well. I give him the figures on a Friday, and he is delighted with me."
> "So the house is empty." | w-8 t-9 g+25 | "The gentleman," says Cosimo Wray, "is not at home." You are on the step. You do not remember being shown out, and you can hear four bolts.
# nine | Nine dogs | 
"The pug is a snob," says Cosimo. The nine of them are going round the lawns like a small funeral. "The spaniel has been in trade. That one belongs to a bishop, and I do not let him near the ducks." The ducks have come down to the water's edge to jeer.
> Take four of the leads | w+4 t+3 | You come home by way of the lake, a flower bed, and a wedding. "I am told that one gets the knack of it," he says, taking a rose off the pug.
> "Do you like dogs?" | w+5 t+3 | "I have never been asked," he says. It seems to go a long way in. That evening you see him on the back stairs with the spaniel, giving it a biscuit, and telling it something.
# umbrella | The correct umbrella | wx=rain
He is holding an umbrella over a man who is getting out of a car. He is quite wet himself, in a straight line down the middle. "It is a matter of angle," Cosimo tells you, when the man has gone inside. "The rain should never be allowed to feel that it is welcome."
> Hold yours over him | w+6 t+3 | He stands there. He plainly has not got the least idea of what to do with his hands. "This is most irregular," says Cosimo Wray, and he does not go in, though the bell has rung twice.
> Stand in the rain as well, straight | w+4 t+3 | You get the angle, in the end. "Chin," he says out of the side of his mouth. Two wet people on a step, like lions.
# lawn | The affair of the hoops | once did=lisle=kept,held,opened,released
"I was not present at the croquet," says Cosimo Wray, polishing a fork. "I happened to be standing behind a hedge, with a tray. I should not dream of saying what I saw of your conduct on that lawn." He looks at himself in the fork. "The third hoop," says Cosimo, very quietly, "was *magnificent*."
> "I do not know what you mean." | w+5 t+4 | "Naturally not," he says, delighted. "Naturally not." You have never been approved of by so much waistcoat.
> "What became of your own box?" | w+2 t+5 | The fork stops. "I never had one," says Cosimo. "I was *asked* whether I would care for one. I found that I had done nothing. I was sixty-one. It was a very great shock."
> "Is Mrs Lisle well?" | w+4 t+2 | "Mrs Lisle has taken up the trombone," says Cosimo. "I understand that it is a form of happiness. One hears it in the soup."

@ imogen | Lady Imogen Sallow | Imogen | Of good family, and no money | she | city=5 temper=grand door=alibi sweet=
is: Has sold everything in the house but the view, and has had an offer for that.
stranger: A lady in furs, in a pawnbroker's window, haggling from the inside
taste: heists+2 races+2 crimes+1 fights+0 mug-1 trade+1 gym-1 chases+2
loves: Regatta Champagne, Hothouse Roses, Opera Glasses, Winning Horseshoe, Confiscated Brandy
hates: Refectory Porridge, Donkey Jacket
ties: cosimo+35 lazar+30 dinah+35 fabian+15 emil+5
day: 2-11 * * - | The east wing, which is all that is dry | in bed, in a tiara, for warmth
day: 11-14 1-6 * market | The pawnbroker's | visiting her mother's pearls
day: 14-18 * * downtown | The racecourse, members only | being a member, on the grounds that nobody has dared to ask
day: 11-18 * rain downtown | A hotel lobby | having tea on somebody's room, she is not sure whose
day: 0-24 * * strip | The Casino Room | with four chips and a straight back
of cosimo: "He has had my spoons for years, the dear man. He thinks that I believe they are mine."
of dinah: "My oldest friend. We were at school together. She was thrown out for cards, and I was thrown out for losing to her."
of lazar: "He has sold my grandmother's bureau eleven times. I shall be sorry when he gets round to the real one."
secret: Lady Imogen Sallow is a policeman's daughter from Cinderford, and learned the voice from a gramophone record
msg horse: DARLING. It came in at forty to one, backwards, I think, or at any rate last to be noticed. I have bought back a teaspoon and a small Old Master. No, keep the tip, it was yours.
# first | From the inside of the window | first
"Eleven," says the lady in the pawnbroker's window. She has got in among the clocks to do it. "My good man, the pin alone. ELEVEN." She sees you, on the pavement. She taps on the glass, and she holds up a brooch to her collar, and raises her eyebrows.
> Shake your head | w+5 t+5 | She takes it off and she looks at it. "My friend says that it is not me," she tells him, "and I must have it back." They let her. She takes your arm in the street. "Imogen Sallow. You were superb. It is paste."
> Offer twelve, through the glass | w+6 t+3 | He goes to fourteen, in a panic. "You ANGEL," she says, outside, with fourteen dollars in her glove. "Lady Imogen. We must go and spend this at once, before I feel sensible."
> Nod, and walk on | w+3 t+2 | You hear a step behind you, and furs. "People do not nod at me," says the lady. "They bow, or they send a bill. Sallow. Imogen. Who on earth are you?"
# tip | A horse called Regret | once t=6
"I have a sure thing," says Imogen, "and nine dollars. It is called Regret. It has got lovely sad eyes and it has never been known to run." She has taken hold of your sleeve. "I would not ask. But a girl does get so tired of being sensible about soup."
> Put some on it with her | w+6 t+3 cost:1 msg:horse:30 | "On the NOSE," she says to the man, in a voice that they can hear in the paddock. Regret looks round to see who it was.
> Buy her some soup | w+4 t+6 | She does not say anything for a moment. You think that you have been a fool. Then she takes her gloves off, one finger at a time. "Do you know," says Lady Imogen, "nobody ever simply buys one the soup."
# record | An elocution record | once t=17 after=tip secret
There is a gramophone in the east wing, on the floor. She has put the record on by mistake, or else not. "How now," it says. "The rain. In vain." It is her voice, or hers is its. She does not get up to stop it. "My father had a beat," says Imogen, in quite another voice, flat as a tray. "Cinderford, number two division. There was a real one, a Lady Imogen. She went to live in Peru. There was a house, there was a name on it, and nobody in it. It seemed such a waste."
> "Which one do you like best?" | w+7 t+7 | "Oh, her," she says at once, in the grand one. Then she thinks. "But it is me who gets up in the morning, and does the fires," she says, in the other.
> "How now." | w+6 t+6 | "Brown COW," says Lady Imogen, and shrieks, and throws a cushion at you. The two of you do the whole of side one, until Wray knocks to ask who has been taken ill.
> "There must be a law against that." | w-8 t-8 g+22 | "There is, my father used to read it to us," she says. She lifts the needle off, with great care. "Do see yourself out. It is what one has guests for."
# invite | The Consul's dinner | by=dusk,night
"You are a military attache," says Imogen. "You do not speak any English, and you have got a wound. There will be lobster." She has already pinned something on you. It is a prize for sheep.
> Have a wound | w+6 t+2 | You are such a success that you are asked to say a few words. You say some. A woman weeps. You leave with a lobster in each sleeve, and an invitation to a war.
> "What if the real one is there?" | w+4 t+3 | "He IS," says Imogen, going in on your arm. "He is that tall one. He has not eaten for two days, either. Be nice to him, he is from Slagworth."
# view | An offer for the view |
"A man has been," says Imogen. "He would like to buy the view. He wishes to put a hotel in front of it." You can see the whole of it from here: lawns, the water, a long gold light over everything that is not hers.
> "What did you tell him?" | w+4 t+3 | "I told him that it goes off at about seven," says Imogen. "He said that he would think it over."
> Sit there until it goes off | w+6 t+4 | It takes some time. Neither of you says a single amusing thing. "There," says Lady Imogen at the end, and she shivers, and gets up. "I should not have got a tenth of that for it."
TXT;
