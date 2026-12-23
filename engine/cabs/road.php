<?php
// What happens on the road, for a passenger and for somebody driving a cab themselves. Read by cab_road() in engine/mods/Cabs.php.
//
//   ~ manner | what you might say to the driver
//   # id | when | Title        something in the road. Then its words, and:   > what you do | liking | heat | what comes of it
//   * id | Title               a favour for the driver. The same, but:       > what you do | stat odds | what goes wrong: c cash, h heat, p health | it works | it does not
//                                                                            > what you say, to get out of it | no | what the driver says
//   % id | chance in 100 that they will not pay | what they look like       somebody who wants a cab. Then how they look at the kerb, and:
//   " what they say on the way         > what you do | percent on top of the fare | what comes of it
// {D} is the driver's first name.
return <<<'TXT'
~ ask | "How long have you been doing this?"
~ ask | "Has it been a good day?"
~ ask | "Who was in here before me?"
~ ask | "What did you do before the cab?"
~ joke | Tell the one about the bishop and the tram
~ joke | "Is this seat always damp?"
~ joke | "Do you charge extra for the corners?"
~ joke | "I only wanted to get out of the wind"
~ hush | Look out of the window
~ hush | Say nothing, and watch the shops go by
~ hush | Pull your collar up and close your eyes
~ push | "Can it go any faster?"
~ push | "There is something in it for you if we hurry"
~ push | Look at your watch, so that it can be seen
# bridge | any | The bridge is up
A bell, a barrier, and then a very small boat, taking its time. The man in it waves. There are eleven cars behind you and all of them have horns.
> Wave back | 2 | 0 | The man in the boat takes his cap off to you. {D} looks at the boat, and at you, and the queue is not so long after that.
> Lean over and sound the horn | -1 | 0 | The man in the boat stops, to see what the matter is. {D} gives your hand back to you.
> "We have time" | 3 | 0 | It turns out to be true. {D} puts the brake on and looks at the water, which there is never a moment to do.
# tram | any | A tram across the road
It has come off at the corner, and is sitting in the road like a cow. The conductor is still selling tickets.
> Get out and help to push | 4 | 0 | Forty people, and a dog, and you. It goes back on with a noise like a dropped piano, and there is a cheer. You have grease on you. {D} finds a rag.
> "Go round it" | 1 | 0 | There is not a round. {D} finds one anyway, through the front garden of a dentist.
> Buy a ticket | 2 | 0 | It is good until midnight, on a tram that is not going anywhere. {D} thinks it is the best thing anybody has done all week.
# goose | day,dawn | Geese
Somebody is walking thirty geese to market up the middle of the road. The one in front has seen the cab, and does not care for it.
> Get out and talk to it | 3 | 0 | You lose. Everybody sees. But while it was dealing with you the others went past, and {D} has not been so happy in days.
> "Drive at them, slowly" | -1 | 0 | They walk at the cab, slowly. You learn that a goose can look into a car.
> Let them pass | 2 | 0 | It takes four minutes. The last one stops and looks back, as if it had forgotten its umbrella.
# wedding | day,dusk | A wedding
They have come out of the church into the road, and there is rice in everything. The best man wants to know whether you have a cork.
> Drink to the two of them | 3 | 0 | It is warm and it comes in a boot. {D} has one as well, a small one, for the axle.
> Throw your loose change to the children | 2 | 0 | They leave you alone after that, all but one, who gives you a button. {D} saw the button.
> Keep your hat down | 0 | 0 | The bride looks in at the window and says, "Wrong cab," and is gone. She was running. {D} says nothing for a while.
# drunk | night,dusk | A second passenger
At the lights the other door opens and a man in evening dress gets in, says "Home," and falls asleep on your shoulder.
> Take him home | 4 | 0 | The address is in his hat. He lives in a very tall house. A butler takes the other end of him, and has clearly done so before. {D} does not start the clock again until you are back where you were.
> Put him out at the next corner | 0 | 0 | He says "Thank you, Parker," and shakes your hand. {D} was hoping for a different corner.
> Go through his pockets | -4 | 0 | A theatre ticket, half a cigar, and in the mirror {D}, watching you. You put them back.
# race | night | Another cab
A cab from the other company draws level at the lights. Its driver looks across. He revs.
> "Well?" | 3 | 0 | There are laws about it, and they go by the window. You are first at the bridge by a bumper, and {D} hums all the way down the other side.
> Bow to him | 2 | 0 | He bows, out of surprise, and the lights change, and {D} has gone. It was not fair, and it was beautiful.
> "Let him go" | -1 | 0 | He goes. You hear about it from {D}, in sighs, for a mile.
# dog | any | A dog in the front seat
At the corner a dog gets in at the front. It looks at the road, and then at {D}, as if it wondered what the delay was.
> Ask it where it is going | 3 | 0 | It barks once at each turning, and twice for left. You drop it outside a butcher's. {D} says that it does not tip, either.
> Put it out | -2 | 0 | It stands in the road and gets smaller, and does not look away. {D} does not look away from you.
> Share your sandwich with it | 2 | 0 | It was not much of a sandwich. {D} keeps a tin in the glove box after that, you notice, with a dog on it.
# crowd | dusk,night,day | Speeches
A man on a box is telling two hundred people something that they had been hoping to hear. They are in the road, and they are warming up.
> Get out and clap | 1 | 0 | You are embraced by a plumber. They let the cab through and somebody puts a leaflet in {D}'s hat.
> "Back up. Slowly" | 3 | 0 | {D} was doing so already. Behind you there is a sound of glass, and then of whistles.
> Stay and hear the end | 2 | 0 | It is about drains. It is very good on drains. {D} says that that is how it starts.
# child | day,dusk | A small person
A girl of about six is standing in the road with her hand up like a policeman. She gives you to understand that there is a toll.
> Pay it | 3 | 0 | It is one button or a riddle. You have a button. {D} pays with the riddle, which is not fit for children, and she writes it down.
> "Whose child are you?" | 1 | 0 | "Whose are you?" she says. It is as you drive off that you find you have thought about it.
> Turn out your pockets, honestly | 2 | 0 | She looks it all over and gives you back a penny, out of pity. {D} has to stop for a moment, a little way on.
# puddle | rain | A very deep puddle
It goes right across, and nobody knows how deep it is. There is a hat floating on it.
> "Straight through" | 1 | 0 | Nobody speaks until the middle, where the fish is. {D} says that it cannot have been a fish.
> Take your shoes off and walk in front | 4 | 0 | It comes to the knee. {D} follows you across with the lights on, like a bishop. Your shoes are on the heater when you get back in.
> Rescue the hat | 3 | 0 | There is no one under it. {D} had been wondering, too, and had not liked to say.
# stuck | snow,rain | Stuck
The back wheels go round, and the cab does not. {D} says a word that you had only seen written.
> Get out and push | 4 | 0 | You are painted brown from the hat down, and the cab is free. {D} spreads a newspaper for you and is very gentle about it.
> Put the floor mat under the wheel | 3 | 0 | It works, and the mat goes over a wall and through somebody's scullery window. {D} was tired of that mat.
> Offer advice | -2 | 0 | {D} listens to all of it, standing in the wet.
# tail | hot | Two lamps, three back
They have been there since the bridge. When you turn, they turn. {D} saw them before you did. "Friends of yours?"
> "Lose them" | 3 | -4 | Left, and left, and through an arch that you would have said was a drawing of one. When you look again there is only the road. {D} turns the lights back on.
> "Drive like somebody with nothing to hide" | 1 | -2 | You go to a church, and round it, and look at the windows. By the third saint they are bored, and gone.
> Get down on the floor | 0 | -3 | There is a good deal on the floor. You read half of a newspaper from last spring, while {D} tells a policeman that the back seat is always like that.
# whistle | hot | A policeman with his hand up
He is alone, and it is raining on him, or it has been. He would like to look in the back. {D} winds the window down one inch.
> Be somebody's aunt | 2 | -3 | You give him a piece of your mind, in the voice of a woman who knew his mother. He salutes. {D} says nothing at all until the river, and then has to stop.
> Hold out your hands and sneeze | 2 | -3 | "There is a good deal of it about," says {D}, and the window goes up, and the hand comes down.
> Say that it is fine, and smile | 0 | -1 | He looks at the smile for some time. He lets you go on, and you see him try to remember.
* parcel | Something for number nine
"You could do me a kindness," says {D}. "This is to go in at number nine, over there. By hand. They do not care for my face at number nine." It is the size of a loaf. It is heavier than a loaf.
> Walk up to the door as if you were the postman | IQ 72 | c | The door opens three inches, and a hand comes out, and then the hand comes out again with an envelope. "From them," says {D}. "To you. I have got mine." | The door opens three inches, and a dog comes out of it. By the time you have your sleeve back somebody has been through your pocket.
> Go over the wall and leave it in the coal | agility 66 | p | There is an envelope in the coal, with a cross on it. You had only half believed it. | The wall has glass on it. You leave the parcel, and some of yourself.
> "I am not a postman" | no | "No," says {D}. "It was only that you were going that way."
* tail2 | A car that will not go away
"It is me that they want, this time," says {D}. "It is about some tyres. I am going to go round the corner and you are going to get out and be interesting."
> Step into the road and drop your parcels | agility 68 | p | You have no parcels. You drop your hat, and your hat, and your hat. {D} is waiting two streets on with the door open and a share of the tyres. | The driver of the other car is a person who does not stop for hats. It is only a bruise, but it is a big one.
> Tell them that the cab went the other way | IQ 70 | h | They thank you. One of them asks you the time. {D} counts out your half, laughing so much that some of it goes on the floor. | They thank you, and they ask you for your name, and one of them has seen it somewhere, on a wall.
> Stay down and say nothing | no | {D} loses them alone, in the end. It takes a wing mirror.
* fare | The man who would not pay
"See him?" says {D}. "Green scarf. He has had four rides out of me and I have had a story each time. I am not built to ask. You look as if you were."
> Ask him | strength 68 | p | He looks at you, and at how the light falls on you, and remembers that he had it all the time. {D} gives you a third of it, and the scarf. | He has a friend. The friend has a friend. {D} helps you back into the cab, and will not hear of being paid for the plaster.
> Ask him loudly, in front of his mother-in-law | IQ 74 | c | It is she who pays, out of a very old purse, with something for you. Then she shuts the door, with him on the inside. | She is on his side. She sells you two tickets for the church raffle.
> "It is only money" | no | "It is," says {D}. "It is only ever only money."
* gate | A gate with a chain on it
"There is a short cut," says {D}, "and there is a gate. There did not use to be a gate. There is a man I have to see on the other side of it, before six, and it would be worth something to the both of us."
> Lift it off its hinges | strength 66 | p | It weighs what a gate weighs. {D} goes through at a walk, and you put it back, and it looks better than it did. | You lift it. That is the easy half. The other half is letting go.
> Pick the lock | agility 70 | h | It was not much of a lock. It had been left there by an optimist. {D} is back in a minute, with an envelope for you. | It opens, and a bell rings, and a window goes up, and somebody has a very good look at you by the light of the lamp.
> "Go the long way" | no | {D} goes the long way. It is ten past six when you go by the end of the road, and there is no one standing there.
% nun | 3 | hijab_slate dress_black skin=fair age=old specs=round mouth=smile
A nun, with a cricket bag. She has put her hand out like somebody who has never been left standing.
" "I shall say one for the engine," she says. It has been making that noise all day.
> Ask who won | 60 | "We did," she says, "by an innings, and Sister Bernard is not to be told how." She tips like a bookmaker.
> Drive quietly | 25 | She prays the whole way, with her eyes open, looking at the road over your shoulder.
> Drive fast | 10 | She does not scream. She says "Oh dear" eleven times. It is worse.
% suit | 62 | fedora_grey suit_grey skin=fair age=grown mouth=smirk hair=slick
A man in a very good coat, with the ticket still on the sleeve. He looks up the street, and down it, and then he sees you.
" "Nice little motor," he says. He is sitting very near the door.
> Talk about the weather | 0 | He agrees with all of it, including the parts that contradict each other.
> Ask whose coat it is | 20 | There is a silence. Then he laughs, and sits back in the seat like a man who has been let off something.
> Watch him in the mirror | 10 | You watch him. He watches the door handle. You see quite a lot of the pavement.
% widow | 6 | pillbox_black dress_black neck=pearls skin=rose age=worn paint=none mouth=level
A woman in black with a brown paper parcel, held level, as if it were full to the brim.
" She says nothing at all, for a long time. Then she says, "He never liked cabs."
> Say nothing | 70 | At the end she puts the money into your hand, and shuts your fingers over it. It is a good deal too much. "That is from him," she says.
> "I am sorry for your trouble" | 45 | "It was no trouble," she says. "It was forty years." She thinks. "It was some trouble."
> Tell her about your uncle | 0 | She listens to it. She is a person who has had to listen to a good many people's uncles this week.
% sailor | 24 | watch_navy pea_navy skin=copper age=young beard=stubble mouth=smile
A sailor, with a parrot cage and no parrot. He is walking as though the street were doing it.
" "Have you seen a parrot?" he says. "You would have heard it. It says a name."
> Ask what name | 50 | It is not his wife's. He tells you all about it, and pays you with the notes the wrong way up, and one of them is a big one.
> Look out for the parrot | 40 | You see it, on a tram wire. He is so happy that he tries to give you the cage.
> "Not in the cab" | 10 | He holds it in. He holds it in with everything he has. You have to admire it.
% clerk | 9 | bowler_black suit_black specs=round skin=sand age=grown mouth=thin
A clerk with an umbrella and a train to catch. He has his watch in his hand. It is a big watch, and he shows it to you.
" "I have never missed it," he says. "In sixteen years. I should like you to know that."
> Drive fast | 60 | He holds on to his hat, and at the last corner he makes a noise like a kettle. "Again," he says, and then goes red, and pays.
> Ask what would happen if he did | 30 | He opens his mouth. You see the thought go in. He pays, and gets out, and does not run.
> Tell him a story | 0 | He is on the wrong side of the glass when it goes. He counts out the fare in pennies.
% actress | 15 | picture_black coat_red skin=porcelain paint=red hair=waves tint=platinum mouth=full ears=drops_ruby
A lady in dark red, talking to nobody. She gets in without looking to see whether the door has been opened for her. It has.
" "And I said to him," she says, "either she goes, or I do. Well. What would you have said?"
> "I would have said the same" | 45 | "You understand people," she tells you. She gives you a photograph of herself, wrapped round a banknote.
> "She goes" | 60 | "SHE goes!" She beats on the back of your seat. "Yes! Turn round! Take me back!" She pays you twice.
> Keep your eyes on the road | 5 | It is the smallest house that she has ever played to, and it did not clap.
% boy | 45 | cap_grey work_ash skin=honey age=young mouth=level
A boy of fifteen or so in a man's jacket. He has the door open before you have stopped. He is out of breath, and he does not sit back.
" "Is there a back way?" he says. "It is only that I like back ways."
> "Who is after you?" | 0 | "Nobody," he says. He is looking behind him as he says it.
> Go by the back way, and do not ask | 40 | Nobody is behind you now. He goes through every pocket he has and finds it, all of it, in the last one. He says, "You are all right."
> Tell him that your boy is his age | 25 | It is not true. It works anyhow. He sits back.
% professor | 11 | homburg_black vest_brown skin=umber age=old beard=full specs=half tint=white
An old man with a great many books, some of which are still in the road. He is reading one of them.
" "Would you say," he says, not looking up, "that a man can be lost if he does not care where he is?"
> "He can if the clock is running" | 60 | He puts down his book. He writes it on his cuff. He pays you for the thought as well as the ride.
> "Yes" | 20 | "Ah," he says. "Then I have wasted my life." It seems to take a weight off him.
> Pick up the last of the books | 40 | It is his own. There is only one copy, he says. He holds it all the way, and tips with both hands.
% gambler | 38 | porkpie_brown double_cream skin=olive age=worn mouth=smirk beard=pencil
A man in a cream suit with one shoe. He is in excellent spirits. He asks you what you think of the number eleven.
" "I will toss you for it," he says. "The fare. Double, or nothing. What do you say?"
> "I say that you pay" | 10 | He sighs. He has it. It was in the shoe that he still has.
> "Let me see the coin" | 55 | It has two heads. "Everybody else just calls it," he says, delighted, and pays you double for the principle of the thing.
> Talk about horses | 25 | He knows nothing about them. It explains the shoe.
% mother | 5 | scarf_red coat_heather skin=walnut age=grown mouth=level
A woman with four children and one coat between them. She counts them in. She counts them again, and there are five.
" "He is not mine," she says, of the one in the front, "but he may as well come."
> Let the one in the front do the horn | 55 | He does it at everything. When they get out he shakes your hand. She has the money ready, in a knot in a handkerchief, and will not take the change.
> "It is by the head" | -20 | She pays by the head. You have the exact money, and you feel every cent of it.
> Sing | 40 | By the bridge you have all four, and the one that is not hers, and her, very low, doing the tune underneath.
% quiet | 28 | fedora_black over_black skin=porcelain age=grown specs=dark mouth=thin
A man in black, with a violin case. He puts it on the seat beside him, and puts the belt round it.
" "Do you play?" you say. He says, "No."
> Say nothing more | 50 | He gives you exactly twice what is on the clock, in new notes, and says, "You were never here." It was your cab.
> Ask what is in the case | 0 | He looks at you in the mirror. He says, "A violin." He is a long time getting out.
> Turn up the wireless | 30 | It is a string quartet. After a minute you see that his fingers are moving.
% bride | 18 | cloche_grey band_ivory skin=amber age=young paint=rose hair=ripple mouth=smile
A bride. She is on her own, she is running, and she has her shoes in her hand.
" "Just drive," she says. Then, a mile on, "Oh dear. What have I done? Do not tell me."
> Do not tell her | 45 | She laughs until she cries, and then the other way about. She gives you a very expensive bunch of flowers, and the fare is pinned to it.
> "I could turn round" | 30 | She thinks about it for exactly as long as it takes to go by the church. "No," she says. "Isn't that funny. No."
> "He will be all right" | 15 | "I know he will," she says. "That is why."
% butcher | 7 | cap_tweed work_blue skin=rose age=grown build=heavy beard=walrus mouth=level
A big man with a side of something over his shoulder, in a cloth. "It is only a small one," he says.
" "People do not ask me about myself," he says, as if it had just struck him.
> Ask him about himself | 65 | He paints. Flowers, small ones. He has never told anyone. He gives you two pounds of sausages on top of the fare, and you sell them on at the kerb.
> Ask what it is | 25 | "Pork," he says. It is quite a long leg, for pork.
> Drive with the window down | 5 | He notices. He says that he can get out, if you like.
% swell | 34 | topper cape_black skin=fair age=worn mouth=smirk specs=monocle
A top hat, a cape, and a cane, some way ahead of the man they belong to. He says, "The opera, driver," though it is not where he wants to go.
" "I seem to have come out," he says presently, "without a single thing on me."
> "Then I will have the cane" | 35 | It turns out that he had something on him after all. It was in the cane.
> "Tomorrow will do, my lord" | 15 | He is touched. You will never see it. But he leaves the monocle on the seat, and somebody gives you a little for that.
> Stop the cab and look at him | 20 | It is a long street, and it is cold in it. He finds that there is another pocket.
TXT;
