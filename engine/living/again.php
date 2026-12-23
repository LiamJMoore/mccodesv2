<?php
/**
 * LMCodes: the second time. When a player has heard everything new that one kind of deed can bring, whoever came longest ago comes back,
 * with the same face and name, and it has moved on. Written like engine/living/callers.php, which see; the key is the first
 * scene's with a 2 after it, `from` is 'again', and there is one thing more at the end: a line for each answer they may have been given the first time,
 * which goes where the text says {last}.
 *
 * Whatever was answered then, the rest of the scene has to be true.
 */
return [
    // ------------------------------------------------------------ somebody you robbed
    'wallet2' => ['again', '', 'The edge of the picture', '{last} It is {p} again, and they have the photograph with them. There is somebody at the edge of it, half out of the picture. They have always wondered who it was. They think that it might be you.', [
        ['Look closely', '', 'It is. You were nineteen, and running. {f} is delighted.', 'x+2 street+3', '', ''],
        ['Say that it is, whoever it is', 'odds:60 +15:skill:shoes', 'They have been keeping something for whoever that was. You take it on their behalf.', 'm+6', '"That is a pillar box," they say, after a while.', 'street-3'],
        ['Tell them to cut the edge off', '', 'They do it there, with nail scissors. It is a better picture, and they are sorry about it.', 'old+2', '', ''],
    ], ['You gave {f} a photograph back once.', 'You sold {f} their own photograph once.', 'You told {f} once that there was no photograph. They have found another print.']],
    'watchman2' => ['again', '', 'Number six', '{last} {p} is back, and has not brought a chair. They have been put in charge of eleven other watchmen, for a firm that likes to see experience. Every one of the eleven is asleep by two.', [
        ['Ask which one sleeps deepest', 'brave:3 odds:75 +10:skill:fingers', '"Number six," says {f}, without looking at the list. Number six has brought a pillow.', 'm+7 money-4', '"Number six," says {f}. It was number nine.', 'jail:20 money-3'],
        ['Tell them how to keep a man awake', 'energy:4', 'A marble in a tin lid, balanced under the chin. They order eleven.', 'm+3 union+4 x+1', '', ''],
        ['Congratulate them', '', 'They had wanted to tell somebody. They pick a thread off your coat.', 'union+3', '', ''],
    ], ['You paid a night watchman for a month once.', 'You wrote a night watchman a reference once.', 'A night watchman sat outside your window once, until morning.']],
    'witness2' => ['again', '', 'Nothing to report', '{last} Nothing has happened, says {p}. That is what they have come about. They have washed every window in {city} that is opposite something, and nobody has done anything in front of them for months. It is telling on their work.', [
        ['Do something in front of them', 'brave:3 odds:70 +10:skill:shoes +10:skill:fingers', 'They applaud, quietly, with a wash leather.', 'm+7 law-2', 'They applaud. People look up.', 'jail:20 law-2'],
        ['Buy what they have seen already', 'm-2', 'It is a notebook, with neat little drawings of other people\'s safes.', 'm+6 street+1', '', ''],
        ['Suggest that they look at the view', '', '"I never have," says {f}, and goes back up. They are still up there at dusk, looking.', 'street+4 x+1', '', ''],
    ], ['You paid a window cleaner\'s rent once, to help them forget.', 'You paid a window cleaner\'s rent for a year once.', 'You mentioned to a window cleaner once how high up they worked.']],
    'insurer2' => ['again', 'level>=3', 'Good locks', '{last} {p} has another shop now, under another name, and has come to ask about locks. They would like some good ones. "It turns out that I like having the things," says {f}. "Nobody told me that I would."', [
        ['Choose the locks', 'energy:5', 'You tell them what has always put you off. They pay you for the evening, and send you a drawing of the door.', 'm+4 union+2 x+1', '', ''],
        ['Choose the locks, and keep a key', '', 'You only use it the once. They never do find out how, and they did so like having the things.', 'm+6 money-5 street-3', '', ''],
        ['Tell them to sleep in the shop', '', 'They do. They say that they have never slept better, and that the stock is good company.', 'street+3 money+2', '', ''],
    ], ['You robbed a shop twice once, the second time by appointment.', 'You were asked to rob a shop by appointment once, and would not.', 'You had a word with the insurers about a shop once.']],
    'landlady2' => ['again', '', 'It has stopped', '{last} Now the third stair has stopped creaking, and {p} does not care for it. "Anybody could come up," they say. "I would be the last to hear."', [
        ['Loosen it again', 'energy:4', 'You do it with a butter knife. It shrieks like a gull. {p} is quite moved.', 'street+5 x+1', '', ''],
        ['Sit up all night and listen', 'energy:8 odds:70 +15:skill:hands', 'Somebody does come up, at three. They go down again a good deal faster, and leave a bag.', 'm+7 street+2', 'Somebody does come up, at three. There are a great many stairs, and you meet most of them.', 'hosp:15'],
        ['Say that it is progress', '', '"I dare say," says {p}, who has never once dared to say it.', 'street-2', '', ''],
    ], ['You carried coal up four flights for {p} once.', 'You paid a boy once to carry coal up for {p}.', 'You told {p} once that you owed nobody anything.']],
    'copycat2' => ['again', 'level>=4', 'Red ink', '{last} {p} has the scrapbook, and it is for sale. It is about you from the first page to the last, and somebody has been through it in red ink, correcting things.', [
        ['Buy it', 'm-2', 'Whoever it was has been very fair. You learn two things about yourself, and get to work on one of them.', 'x+3 old+1', '', ''],
        ['Offer it to the Courier', '', 'They run it in parts. You come out of it taller.', 'm+4 press+4 law-4', '', ''],
        ['Correct the corrections', 'energy:6', 'You are up until four with a pen. {p} finds a collector, and sends you half.', 'm+5 x+1', '', ''],
    ], ['You went round once to see whoever was signing your name.', 'You sent the police round once to whoever was signing your name.', 'You let somebody go on signing your name once.']],
    'dog2' => ['again', '', 'Four of them', '{last} {p} is at the door again, with a crate, and there are four small dogs in the crate. They are all looking at the ceiling. "I think that these are yours," says {p}. "In a manner of speaking."', [
        ['Find them homes', 'energy:7', 'Four homes. One is a police station, which you feel may come in useful.', 'street+6 x+1', '', ''],
        ['Train them', 'energy:10', 'Between them they can open a door. The Four Houses take three, for cash. The other one will not leave.', 'm+5 old+3 mark:dog', '', ''],
        ['Say that they are cats', 'odds:50 +10:skill:shoes', '{p} looks into the crate for a long time. "I see," they say, and carry it away very carefully.', 'x+2', 'One of them barks.', 'street-2 m-1'],
    ], ['You gave a guard dog back once.', 'You bought a guard dog once.', 'You said once that it was a different dog.']],
    'constable2' => ['again', '', 'Bees', '{last} {p} has left the Department. They keep bees. They have come to tell you that there was a file, and that it was thick, and that on their last day they were told to carry it down to the boiler, and did not.', [
        ['Ask where it is', 'm-3', 'It is under a hive. You collect it at dusk, in a hat with a net.', 'law+7 x+2', '', ''],
        ['Tell them to carry it down now', 'odds:70 +10:law>=25', 'They still have the key. It burns for an hour and a half. You had not realised.', 'law+8', 'There is a new boiler. It runs on oil.', 'law-5'],
        ['Ask how the bees are', '', 'They tell you. It gets dark. You do not think about the file until the next day, and then not much.', 'street+2 x+1', '', ''],
    ], ['You lent money to a constable once.', 'You gave money to a constable once, and said that you were giving it.', 'You took down a constable\'s number once.']],
    'pawn2' => ['again', 'level>=2', 'Another clock', '{last} {p} has a different clock in the window. Nobody sold it to them. It was there on Monday when they opened up. It is ticking, and what it is telling is not the time.', [
        ['Open the back', 'odds:75 +10:skill:fingers +10:skill:blueprints', 'It is counting down to the minute that a certain bank\'s clock will be wrong. Somebody has gone to a lot of trouble. You go instead of them.', 'm+7 money-3', 'It was counting down to somebody opening the back.', 'hosp:20'],
        ['Carry it to the river, slowly', 'energy:5', 'It goes on ticking the whole way down. {p} gives you your pick of the window.', 'm+3 street+3', '', ''],
        ['Buy it', 'm-1', 'It strikes when it likes. You grow fond of it.', 'x+2', '', ''],
    ], ['You bought a clock back out of a window once.', 'You posted a clock to its owner once.', 'You had {f} change the face of a clock once.']],
    'marked2' => ['again', 'law<=-60', 'Pudding', '{last} It is the same table, and Inspector {p} has started without you. "They have given me six men now," they say. "I have nowhere to put them. One of them has begun to water your window boxes."', [
        ['Pay for lunch, and for the six men', 'm-8', 'The inspector counts it under the cloth. Your window boxes will have to manage.', 'law+19 street-3', '', ''],
        ['Give the six something to do', 'odds:70 +10:old>=25', 'You mention a warehouse. It is even the right warehouse. It is merely not yours.', 'law+12 old-4 x+1', 'It is the superintendent\'s warehouse.', 'law-5 jail:15'],
        ['Have the pudding', '', '"You are the only one who has ever stayed for it," says {p}, and for a few minutes you are two people having pudding.', 'law+3', '', ''],
    ], ['You paid for an inspector\'s lunch once, and for four men.', 'You gave an inspector a name over lunch once.', 'You left an inspector with the bill for a lobster once.']],

    // ------------------------------------------------------------ to do with somebody you mugged
    'iou2' => ['again', '', 'A box of paper', '{last} {p} has another slip. This one has your name at the bottom of it and nothing at the top. "It came in a box," they say. "I buy them by the box. Somebody is signing you."', [
        ['Buy the slip', 'm-2', 'You look at it under the lamp. It is a better signature than yours, and you practise it.', 'old+3 x+2', '', ''],
        ['Buy the box', 'm-5 odds:75 +10:money>=25', 'Forty names. Thirty of them would sooner pay you than explain.', 'm+11 street-3', 'Forty names, and every one of them is at sea.', 'm+2'],
        ['Fill in the top yourself', '', '"I owe you nothing," you write. {p} has it framed.', 'x+1 old+1', '', ''],
    ], ['You paid a debt to {p} once that was not yours.', 'You told {p} once where somebody could be found.', 'You ate a slip of paper in front of {p} once.']],
    'ring2' => ['again', '', 'By the kitchen', '{last} There is to be a wedding. {p} has an envelope for you, with your name spelled the way that the grandmother says it. You are at the table by the kitchen, with an uncle.', [
        ['Go', 'energy:4', 'The uncle does a trick with a napkin. By midnight he is calling you by somebody else\'s name, very warmly, and it turns out that he is a judge.', 'old+5 law+2 x+1', '', ''],
        ['Go, and go through the coats', 'odds:60 +10:skill:fingers', 'Two hundred coats. The grandmother\'s has a brick in it, for visitors.', 'm+7 old-5', 'The grandmother is sitting among the coats, with her knitting.', 'hosp:25 old-5'],
        ['Send a fish slice', 'm-1', 'They have eleven. Yours is the one that gets used.', 'old+3 street+1', '', ''],
    ], ['You handed a ring back once.', 'You sold a family its own ring once.', 'You offered to find a ring once that you had in your pocket.']],
    'cousin2' => ['again', '', 'How to fall', '{last} {p} has to lose a fight on Saturday, to somebody half the size, over a bet that was made at a christening. They do not know how. They have never had to. "You look," they say, "as if you would know."', [
        ['Teach them to fall', 'energy:8', 'They bring down part of a wall. The family agrees that there has never been a better one.', 'm+4 street+3 x+1', '', ''],
        ['Put money on the small one', 'm-2 odds:75', '{p} goes over like a church.', 'm+8', '{p} sneezes, and it is the small one who goes over.', 'street+1'],
        ['Tell them to win', '', 'They are so relieved. The christening is still talked about.', 'street+4 old+1', '', ''],
    ], ['You settled up with a large cousin once.', 'You swung at a large cousin once.', 'You left a large cousin by way of the window once.']],
    'quote2' => ['again', '', 'The smallest type in the paper', '{last} {p} writes the corrections now. It is the smallest type in the Courier, and the only part that everybody reads. There is a space on Thursday, about so long, and it could say that you were never there.', [
        ['Buy the space', 'm-3', 'It says that you were never there. It does not say where.', 'law+6 press+1', '', ''],
        ['Sell it to somebody else', '', 'A gentleman on the Hill was never there either, and has the money to prove it.', 'm+5 press-3 money+2', '', ''],
        ['Ask for a correction that is true', '', 'Somebody had been blamed for one of yours. It comes to two lines. {p} reads them twice, and shakes your hand.', 'press+6 street+4 law-3', '', ''],
    ], ['You gave the Courier a good quote once.', 'You paid for four hundred words about ducks once.', 'You took a camera off the Courier once.']],

    // ------------------------------------------------------------ to do with somebody you put in hospital
    'nurse2' => ['again', '', 'The man in the end bed', '{last} {p} has walked over from the ward again, and it is not about a bill. The man in the end bed will not say who he is. He asks for you, by name, in his sleep.', [
        ['Go and sit with him', 'energy:7', 'He wakes at five, tells you where he put it, and is asleep again before you can ask what it is. It is behind a cistern.', 'm+6 street+2', '', ''],
        ['Send somebody to say that you came', 'm-1', 'He pats their hand, calls them by your name, and sleeps.', 'street+4', '', ''],
        ['Say that you know no such man', '', '"He told me that you would say so," says {f}.', 'street-2 old+2 x+1', '', ''],
    ], ['You paid a hospital bill for somebody once.', 'You sent {f} something for the ward once.', 'You let {f} walk home with a bill in their hand once.']],
    'hired2' => ['again', '', 'A clock mender\'s arm', '{last} {p} has been hired again, and not for you. It is somebody who mends clocks, and it is about eleven minutes that a train was late. "I have done this for years," they say. "Lately I have started to look at the arms."', [
        ['Buy the arm back', 'm-3', 'The clock mender never hears about it. You pass the shop now and then. All of the clocks are right.', 'street+6 x+1', '', ''],
        ['Go and talk to whoever is paying', 'odds:70 +10:skill:hands +10:gang', 'They would like the matter dropped. They would like everything dropped. They turn out their pockets.', 'm+6 old+2', 'They had hired two people.', 'hosp:25'],
        ['Tell {f} that it is a living', '', '"So is clocks," says {f}.', 'old+3 street-3', '', ''],
    ], ['You paid {p} once not to break your arm.', 'You paid {p} once to go back where they came from.', 'You told {p} once to pick an arm.']],
    'promoter2' => ['again', 'level>=3', 'One Saturday left', '{last} {p} has sold the hall in {city}. It is to be a picture house. There is one Saturday left in it, and four hundred seats, and they would like it to end with something. "Not a fight," they say. "I have seen enough of faces."', [
        ['Find them a band', 'm-2 odds:75 +10:press>=25', 'They play until the lights are taken down round them by the men who have bought the lights.', 'm+7 press+3 street+2', 'They find their own way to the bar, and stay in it.', 'street+1'],
        ['Shake hands with everybody who ever lost there', 'energy:7', 'It takes two hours. A good many want to show you where.', 'street+6 x+2', '', ''],
        ['Buy the ring', 'm-2', 'You have nowhere to put it. You sell it by the foot, and there is a story to every foot, and most of the stories are yours as well.', 'm+5', '', ''],
    ], ['You fought for {p} on a Saturday once.', 'You lost for {p} on a Saturday once.', 'There was a Saturday once when {p} asked, and you stayed at home.']],
    'kitchen2' => ['again', '', 'The stove', '{last} {p} has put the wooden spoon down on your table. It has a crack in it. There are two hundred for supper, the stove has gone out, and the man who mends stoves wants paying first. "I am not asking," says {f}. "I am telling you about my day."', [
        ['Pay the man', 'm-3', 'It is alight by six. He stays for the soup, and pays for it.', 'street+7 push:food:-0.01', '', ''],
        ['Talk to the man', 'odds:75 +10:union>=25 +10:gang', 'You know each other from somewhere. He mends it for nothing, and cannot get out of the door fast enough.', 'street+5 x+2', 'You know each other from somewhere. He has been hoping to see you.', 'hosp:15'],
        ['Buy them a new spoon', 'm-1', 'They hang it on the wall, and go on using the old one.', 'street+3 x+1', '', ''],
    ], ['You washed up four hundred bowls for {p} once.', 'You sent {p} the price of some onions once.', 'You told {p} once to mind their own soup.']],

    // ------------------------------------------------------------ to do with somebody you beat and walked away from
    'walked2' => ['again', '', 'From the front of the tram', '{last} {p} drives the tram now. One sees everything from up there, and nobody looks at the driver. The same four men have got on outside the bank every day this week, got off at the next stop, and walked back.', [
        ['Get on with them', 'energy:5 odds:70 +10:skill:eye +10:skill:shoes', 'One of them has it all drawn out inside his newspaper. He gets off without his newspaper.', 'm+7 old-2', 'There are five of them. You are sitting beside the fifth.', 'hosp:15'],
        ['Tell the bank', '', 'They give you a calendar. Then they look into it, and give you some money.', 'm+3 money+5 law+2', '', ''],
        ['Ask {f} not to stop there tomorrow', '', 'Four men watch the tram go by. You raise your hat to them.', 'street+3 x+1', '', ''],
    ], ['You let {p} buy you a drink once, and listened.', 'You bought {p} a drink once.', 'You asked {p} once who had sent them, and nobody had.']],
    'warned2' => ['again', '', 'Not your stairs', '{last} {p} is out of breath again. "It is not your stairs this time," they say. "It is mine." They live at the top of a house with one way out, and somebody is sitting on it.', [
        ['Go and move them', 'odds:70 +10:skill:hands +10:gang', 'They leave when they see who it is. They leave quickly enough to forget what they had been paid.', 'm+6 street+3', 'They had been told that you might come.', 'hosp:25 street+2'],
        ['Give {f} your floor for the night', '', 'They fold the blanket so exactly in the morning that you are ashamed of your blankets.', 'street+5 x+1', '', ''],
        ['Find them another way out', 'energy:5', 'There is a skylight, a plank, and next door\'s pigeons. {f} goes to work by it now.', 'street+3 x+2', '', ''],
    ], ['{p} told you once to stay out until morning, and you did.', '{p} warned you once about two men on your stairs, and you went up the back.', '{p} warned you once about two men on your stairs, and you sent the Department.']],
    'soft2' => ['again', 'level>=5', 'A blank sheet', '{last} {p} has put another piece of paper on the table, and it is blank. The Four Houses have lost the list. "Nobody will say so," says {p}. "I am to go round and ask people, politely, who it is that we are angry with."', [
        ['Suggest somebody who can afford it', 'odds:75 +10:old>=25', 'They write it down gratefully. So does the somebody, on a cheque, when you offer to have it crossed out.', 'm+7 old+2 money-2', 'It is their uncle.', 'hosp:15 old-4'],
        ['Write "nobody"', '', 'They look at it for a while. "They will not like it," says {p}. "But it is a start."', 'street+6 x+1', '', ''],
        ['Offer to keep the list for them', '', 'It is a short list, by the time that you have copied it out.', 'old+6 street-2', '', ''],
    ], ['You gave a name a fright once, for the Four Houses.', 'The Four Houses gave you a name once, and you warned it.', 'The Four Houses offered you work once, and you were not looking.']],
    'foreman2' => ['again', '', 'A brass plate', '{last} The strike is over, and nobody can say who won it. {p} has been told to put up a plate to whoever kept the gate, and nobody can agree on that either. "I could put your name on it," they say. "Or I could give you the brass."', [
        ['Take the brass', '', 'It is a small plate, and it says NO PARKING now.', 'm+4', '', ''],
        ['Give them the names of everybody who stood in the road', 'energy:4', 'There are sixty. They have to order a bigger plate.', 'union+7 street+3', '', ''],
        ['Have your name on it', '', 'It is the right way up, and spelled nearly right, and somebody has polished it already.', 'press+2 union+2 x+2', '', ''],
    ], ['You stood on {p}\'s gate for a night once.', 'You opened {p}\'s gate for the trucks once.', '{p} asked you once to stand on a gate, and you would not.']],
    'apprentice2' => ['again', 'level>=4', 'About seventeen', '{last} You would not have known them. {p} has a good coat now, and somebody following them, badly. "About seventeen," they say, "and will not go home. What was it that you said to me?"', [
        ['Tell them what you said', '', 'You had forgotten most of it. They have not. They say it along with you.', 'x+3 street+2', '', ''],
        ['Take them both out on a job', 'brave:3 odds:75 +10:gang +10:skill:shoes', 'You stand at the corner and watch one of them teach the other. Nobody needs you, which is new.', 'm+7 old+2', 'The young one says good evening to a constable.', 'jail:20'],
        ['Give the young one the fare', 'm-1', 'They take the long way round. You and {f} both know exactly how long it is.', 'street+4 x+1', '', ''],
    ], ['You taught {p} how to leave once.', 'You sent {p} home with the fare once.', 'You sent {p} on an errand once, and they came back with a black eye.']],

    // ------------------------------------------------------------ to do with something the law was glad of
    'inspector2' => ['again', '', 'A shoe box', '{last} Inspector {p} has retired, and would like it noted that nobody gave them a clock. There is one case that they never closed. It has been in a shoe box for eleven years, and they have walked past your door with it four times.', [
        ['Look in the shoe box', 'energy:6 odds:75 +10:skill:eye', 'It was the brother. It is always the one who was being so helpful. There was a reward that nobody ever claimed, and {p} gives you half.', 'm+6 law+4 x+1', 'It was the brother. He is a superintendent.', 'law-5'],
        ['Buy them a clock', 'm-2', 'They have wound it before they get to the gate.', 'law+6 street+1', '', ''],
        ['Tell them that you did it', '', '"No," says {p}, after a bit. "You would have been nine." But it has cheered them up.', 'x+2 law+1', '', ''],
    ], ['You coughed at a list for an inspector once.', 'You coughed at the wrong address once, on purpose.', 'You admired an inspector\'s handwriting once.']],
    'parcel2' => ['again', '', 'Eleven countries', '{last} {p} has another. This one has your name on it, and the postmark is from before you lived here. "It has been to eleven countries," says {f}. "Somebody has gone on paying the postage."', [
        ['Open it', 'odds:80', 'A key, a number, and the address of a very old bank. They had almost stopped expecting anybody.', 'm+6 x+1', 'It is sand, mostly, and one very tired scorpion.', 'hosp:20'],
        ['Send it on again', 'm-1', 'You put the first address that comes into your head. It takes {f} some time to find a corner without a stamp on it.', 'x+2 union+2', '', ''],
        ['Ask {f} what they think it is', '', 'A hat, says {f}, who has carried it up a good many stairs and thought about it on all of them. Your grandfather\'s. You decide to leave it shut.', 'street+3 union+2', '', ''],
    ], ['You opened a parcel once that {p} had brought.', 'You handed in a parcel once that {p} had brought.', 'You gave {p} a parcel once that was meant for you.']],
    'widow2' => ['again', '', 'Something to do with his hands', '{last} {p} has come alone this time. He is out, the one that you helped to put away. He sits in the kitchen, and does not know what to do with his hands. "He asked me who it was," they say. "I have not told him. I thought that I would ask you."', [
        ['Go and tell him yourself', 'odds:65 +10:street>=25 +10:level>=10', 'He looks at you. Then he puts the kettle on, because it is something to do with his hands.', 'street+8 x+2', 'He finds something to do with his hands.', 'hosp:20 street+2'],
        ['Find him some work', 'm-2', 'It is gates. He is good at gates, he says. He has had time to study them.', 'union+4 street+5', '', ''],
        ['Ask {p} to leave it', '', 'They fold their gloves. "He will hear it from the children," they say.', 'street-3 law+1', '', ''],
    ], ['You gave {p} something every month once.', 'You went looking for work for {p} once.', 'You told {p} once that it was the law\'s doing.']],
    'informer2' => ['again', 'level>=5', 'A bird that talks', '{last} {p} has given all that up, and sells birds, in cages, off a barrow. One of them was brought up in the back room of the Four Houses\' own bar. It has not stopped talking since they bought it.', [
        ['Buy the bird', 'm-2', 'Most of it is orders for drinks. Some of it is not.', 'm+7 old-2', '', ''],
        ['Sell the Houses their bird', 'odds:75 +10:old>=25', 'They ask what it has said. You ask it. It asks for a double.', 'm+5 old+4', 'They ask what it has said, and it says your name.', 'hosp:20 old-3'],
        ['Open the cage', '', 'It sits on the tram wire and tells the whole street. People stop to listen. It is the best morning that the street has had in months.', 'street+6 press+2 old-4', '', ''],
    ], ['You went halves with {p} once.', 'You told the Department about {p} once.', 'You told the Four Houses about {p} once.']],
    'clerk2' => ['again', '', 'Person unknown', '{last} {p} keeps the Department\'s museum now. It is one room, with a rope. There is a glass case in it for a piece of your work, and a card that says PERSON UNKNOWN. They wondered whether you would care to look over the wording.', [
        ['Improve the wording', '', '"Person unknown, and very able." {f} has it printed.', 'x+2 old+2', '', ''],
        ['Rearrange the case', 'brave:3 odds:70 +10:skill:fingers +10:skill:shoes', 'They had it wrong. You leave it right, and you leave with what was in the next one.', 'm+7 law-4', 'There is a rope. You had noticed the rope.', 'jail:20 law-3'],
        ['Give {f} a photograph of you, from behind', '', 'It is the most popular thing in the museum. They send you something from the box at the door.', 'law-2 press+5 m+2', '', ''],
    ], ['You swapped some evidence for bricks once.', '{p} offered you a fur once, and you let it burn.', 'You reported {p}\'s evidence room once.']],

    // ------------------------------------------------------------ something you sold, moved or took from a vault
    'short2' => ['again', '', 'Thirteen', '{last} {p} has the crate with them again, and the same friend, who still has not taken their hands out of their pockets. "Thirteen," says {p}. They have never been given one too many before. They would like to know what you mean by it.', [
        ['Say that it was a present', '', 'They had not thought of that. The friend takes one hand out. It has a sandwich in it.', 'union+4 old+2 x+1', '', ''],
        ['Ask for it back', 'odds:75 +10:union>=25', 'They pay you for it instead, to be rid of the question.', 'm+5', 'It is in the friend\'s other pocket. So is something else.', 'hosp:15'],
        ['Say that one of them is not like the rest', '', 'They look for an hour. When they leave they take them one at a time, at arm\'s length.', 'x+2 old+2 union-2', '', ''],
    ], ['You made up the difference once when {p} was one short.', 'You counted a crate in front of {p} once.', 'You told {p} once that a dozen is eleven here.']],
    'taster2' => ['again', '', 'Two of whatever it was', '{last} {p} is still a secretary, but to somebody else. The last one took up mountains. The new one met the last one on a mountain, heard all about you, and would like two of whatever it was.', [
        ['Two of whatever it was', 'odds:80 +10:level>=10', 'It has the same effect, on a larger scale. This one is grateful.', 'm+6 money+2', 'It has the same effect.', 'money-5'],
        ['Something milder', 'm-1', 'It is tea. They have never had such a night.', 'm+4 money+4', '', ''],
        ['Tell {p} to try a mountain', '', 'They go on the Friday. There is a card, with a mountain on it, and they are waving.', 'street+3 x+1', '', ''],
    ], ['You suggested a generous figure to {p} once.', 'You suggested a doctor to {p} once.', 'You suggested to {p} once that somebody on the Hill should drink less.']],
    'customs2' => ['again', 'level>=3', 'Four pages', '{last} {p} has a form again, and this time it is their own. They are leaving the service at {city}, and they must declare what they are taking with them. It comes to four pages. They thought that you might know how one fills this in.', [
        ['Help them to fill it in honestly', 'energy:4', '"One mug, one pair of boots, eleven years." They sign it, and stand up straighter.', 'law+5 x+2', '', ''],
        ['Help them to fill it in', '', '"Personal effects," you put, on page one, and they give you one of the effects.', 'm+4 law-2 union+2', '', ''],
        ['Buy pages two to four', 'm-4 odds:80', 'It is everything that ever went astray between the ship and the shed, with where it is now, in alphabetical order.', 'm+9 law-2', 'Page three has been sold already, to somebody who comes to collect it while you are reading.', 'm+1 hosp:15'],
    ], ['You helped {p} to forget a form once.', 'You paid {p} the duty once.', 'You mislaid {p}\'s spectacles once.']],
    'driver2' => ['again', '', 'A fare who will not get out', '{last} {p} has a car of their own now, nearly paid for, and a cap. There is a fare in the back who will not get out. He has been there since Tuesday, with a suitcase. He only says to drive about.', [
        ['Get in beside him', 'odds:70 +10:skill:hands +10:skill:lawyer', 'You ask him where he would like to go. Nobody had. He gives you both something out of the suitcase.', 'm+6 union+3', 'You ask him where he would like to go. It is the wrong thing to ask.', 'hosp:20'],
        ['Take a turn at the wheel', 'energy:6', 'You drive about, so that {f} can sleep. It is rather a nice city, if one does not stop in it.', 'union+5 x+2', '', ''],
        ['Drive him to the station, the one with cells', '', 'There was a reward. {f} holds the door for him, and touches the cap.', 'm+3 law+5 old-3', '', ''],
    ], ['You paid {p} a third of something once.', 'You offered {p} the next job once.', 'You told {p} once that you had said "bird".']],
    'vault_clerk2' => ['again', 'level>=6', 'Brown as a boot', '{last} But here they are, brown as a boot, in a very plain hat. {p} fits locks now, for a firm that has not asked them anything. "They have given me a bank to do," says {f}. "It is that bank."', [
        ['Ask how long it takes to change a lock', 'brave:4 odds:70 +10:skill:blueprints +10:skill:inside', 'An hour, if one is careful, and an hour and a quarter if one is not. You have the quarter.', 'm+10 money-5', 'An hour. The manager likes to watch.', 'jail:25 money-4'],
        ['Tell {f} to do it properly', '', 'It is the best lock in the city. {f} sends you a photograph of it, in a frame.', 'money+4 union+3 x+1', '', ''],
        ['Order one for yourself', 'm-2', '{f} fits it on a Sunday. You lie awake, listening to nobody getting in.', 'union+2 x+2', '', ''],
    ], ['You paid for a boat once, and you thought that {p} had stayed wherever it went.', 'You gave {p} a story to tell once, and never heard how it ended for them.', 'You told {p} once to stand firm, and thought that you had seen the last of them.']],
    'buyer2' => ['again', '', 'One needs a tie', '{last} {p} has come off the barge for good. The river got into it. What they have now is a box at the opera, with the same people in it, at the same price. "One needs a tie," they say.', [
        ['Wear a tie', 'odds:70 +10:money>=25 +10:old>=25', 'Nobody looks round. The whole thing is done in the second act, while somebody is dying.', 'm+7', 'The second act is very quiet, as it turns out.', 'jail:15 m+1'],
        ['Sell it to them on the steps', '', 'They come out one at a time, as if for the air.', 'm+4 street+1', '', ''],
        ['Stay for the opera', 'm-1', 'You had thought that you would hate it. {p} lends you a handkerchief.', 'x+2 money+2 press+1', '', ''],
    ], ['You went out to {p}\'s barge once.', 'You sent somebody out to {p}\'s barge once.', 'You asked {p} once to meet you somewhere dry.']],
];
