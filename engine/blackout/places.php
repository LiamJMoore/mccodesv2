<?php
// LMCodes: the Big Blackout, what is going on in each district (engine/mods/Blackout.php).
//   @ key
//   = when | edge | what anybody standing there can see
//   L what one of the Lamps can do | how it went well | how it went badly
//   D the same for the Dark
// "when" is lit, dim, dark or any. "edge" is points on the chance: above nothing it helps the Lamps, below it the Dark.
// How it went has to read after "You" and after somebody's name, so: past tense, and no "your", "their" or "they".
return <<<'TXT'
@ docks
= dark | -8 | Number two crane has stopped with a grand piano on the hook. It turns, a little, when the wind does.
L Light it down by hand | talked a grand piano down eleven floors of air with one lantern | lit the wrong side of the crane, and the piano came down on the right side of a van
D Bring it down quietly | had the piano on a barge and halfway to the next chapter before it stopped humming | cut the wrong rope, and was heard in three districts, in C
= dark | 0 | Forty dockers are standing about in the dark. Nobody has told them to go home, and nobody has told them to stay.
L Find them something to do | put forty dockers in a line with a lamp between every two | made a speech to forty dockers, who had heard it
D Buy the first round | bought forty dockers a drink and the rest of the night off | bought forty dockers a drink each and was left with the bill and no dockers
= dim | 6 | The harbour light still turns, on a clockwork that wants winding every ten minutes. The keeper is eighty.
L Take a turn at the crank | wound the harbour light until both arms gave out, and then wound it some more | let the crank slip, and the harbour light went round backwards for a while
D Tell the keeper to rest | tucked the keeper up with a blanket and a stopped clock | was beaten round the ear with an oil can by a man of eighty
= dim | -4 | A tug is running its lamp along the quay. It is not clear whose side the tug is on. It is not clear to the tug.
L Wave it in | brought a tug in close enough to read a newspaper by | waved the tug in, and it took the end off the jetty
D Get aboard | rode the tug out past the wall and left it there, looking at the sea | fell between the tug and the quay, which is where the water is
= lit | 8 | The customs shed is lit from end to end, and every crate in it has a man sitting on it.
L Count the crates | counted every crate in the customs shed out loud, and nobody dared move one | lost count at four hundred and had to say so
D Sign for one | signed for nine crates in the name of the man guarding them | signed for a crate that turned out to have another customs man in it
= lit | 0 | Lanterns on every bollard. From the water it looks as if somebody is getting married.
L String the next hundred yards | ran lanterns down to the coal wharf, one to a bollard | tied a lantern to something that was not a bollard, and it flew away
D Undo the knots | undid one knot, and a hundred yards of lanterns went into the harbour like a sentence | undid one knot, and was wearing a hundred yards of lanterns
= any | 0 | A freighter that knows nothing about any of this has sounded its horn, and would like an answer.
L Answer it with a lamp | sent the freighter a message by lamp, and got its searchlight for twenty minutes | sent the freighter a message by lamp that turned out to be a proposal
D Send it somewhere else | told the freighter there was plague, and it took its lights with it | told the freighter there was plague, and it sent a doctor
@ downtown
= dark | -6 | The doors of the City Bank work by electricity. So does the thing that keeps them shut.
L Stand in the doorway | stood in the door of the City Bank with a lantern and an expression | stood in the door of the City Bank and was taken for part of the robbery
D Lean on it | leaned on the bank, and the bank gave | leaned on the bank with an alarm in it that ran on a spring
= dark | 0 | There is a lift stuck between the ninth floor and the tenth, with a party in it. They have started on the olives.
L Walk up with a lamp | went up nine floors and passed a lamp down through the hatch, and got an olive for it | went up nine floors of the wrong building
D Take a collection | collected watches through the hatch from a very grateful party | put a hand through the hatch, and somebody shook it, and would not stop
= dim | 8 | The hospital has its own engine, and the engine has a cough. A nurse is listening to its chest.
L Fetch it something | fed the hospital engine lamp oil and brandy until it settled | gave the hospital engine the brandy first
D Borrow the fuse | walked out of the hospital with a fuse the size of a loaf, and the east wing walked into itself | was put to bed by the night sister, and it took an hour to get out of it
= dim | 0 | The clock on the exchange has stopped at the moment it happened. People are setting their watches by it.
L Get it going | climbed inside the exchange clock and pushed until it was tomorrow | climbed inside the exchange clock and was struck by the quarter
D Put it back an hour | put the exchange clock back an hour, and half of downtown went home for supper | hung off the minute hand for a quarter of an hour, exactly
= lit | 6 | Every window in the insurance building has a clerk in it with a candle. They have been told it is overtime.
L Send up more candles | sent four hundred candles up in the dumb waiter, and the insurance building came out like a birthday | sent up the candles and kept the matches
D Call a fire drill | walked four hundred clerks down eleven flights and out into the dark in good order | called a fire drill, and was made fire warden
= lit | -4 | The trams have been parked nose to tail with their lamps on. The drivers are playing cards on the roof of the last one.
L Bring up another | rolled a number nine down the hill and stopped it by the bank, more or less on purpose | rolled a number nine down the hill, and it is still going
D Pull the pole | dropped the pole on the first tram, and all of them went out, one after another, like a yawn | dropped the pole on the first tram and was seen from inside all of them
= any | 0 | A man in a very good coat is offering money for a taxi, a torch or an explanation.
L Give him a job | gave the man in the good coat a lamp to hold, and nobody could get it off him again | gave the man in the good coat a lamp, and he sold it
D Give him an explanation | explained things to the man in the good coat, who is now in a fair one | explained things to the man in the good coat, who turned out to be a judge
@ strip
= dark | 0 | The roulette wheels are still turning. Nobody can see where the ball went. Everybody is sure they won.
L Hold a lamp to the wheel | held a lamp to table nine and read out the number, which was not popular | held a lamp to table nine and set fire to red
D Collect | collected on fourteen numbers at once | collected on fourteen numbers, from a croupier who can count in the dark
= dark | -8 | Every neon sign on the Strip is out but one letter. It is an O, and it has drawn a crowd.
L Give it some company | wired the O to a milk float, and got OPEN | wired the O to a milk float, and got a very fast milk float
D Put the O out | put out the last letter on the Strip, and the crowd went off to look for another | threw a shoe at the O. It is still there. So is the shoe
= dim | 4 | The band at the Lantern has not stopped. The trumpet says he knows the way in the dark.
L Move them outside | got the band out onto the pavement with a candle on every hat | got the band outside, and the drummer went home with the van
D Request something slower | paid the band to play a lullaby, and a whole street put its lamps down | paid the band, who drank it, and played louder
= dim | -4 | Two casinos have sent out for the same generator. Both have paid for it.
L See it gets there | saw the generator to the door, and stayed until the chandeliers came up | got the generator to the door. It was the wrong side of the river
D See it gets lost | sold the generator to a third casino, which has no idea either | sold the generator to a man who had sold it that morning
= lit | 8 | The Picture House is showing with a hand crank. The film is running at the speed of the man's arm.
L Take over the crank | cranked two reels of a romance through at a gallop, and nobody minded | cranked it backwards, and everybody fell out of love
D Shout something | shouted a word in a full Picture House and had the street to work in | shouted a word in a full Picture House, and was asked to sit down
= lit | 0 | Somebody has wheeled out every chandelier on the Strip and hung them from the tram wires.
L Hang another | hung a chandelier over the crossing, and the traffic went round it with its hats off | hung a chandelier from a wire that was not as dead as advertised
D Take one down | took down a chandelier, prism by prism, in two coat pockets | took down a chandelier in one go
= any | 0 | A fortune teller has set up on a crate. She says she saw this coming. There is a queue of people who would like their money back.
L Borrow her candles | talked the fortune teller out of eleven candles and a skull | was told something about a tall stranger, and walked into him
D Ask who is out | paid the fortune teller for the names of everybody who was not at home | was told something about water, and stood in it
@ yard
= dark | 0 | The big boiler at the power house is cold. The night shift is standing round it with their caps off.
L Light the boiler | got the boiler lit with a door, two chairs and the shift rota | lit the boiler, and then the coal, and then a sleeve
D Pocket the big valve | went home by way of the coal hole with a brass valve the size of a hat | turned the big valve the wrong way and was steamed, lightly
= dark | -6 | There are miles of good copper lying about in the switch yard. For once none of it is doing anything.
L Splice what is left | joined up a mile of cable by feel, and most of it was cable | joined a cable to a fence, and the fence to a policeman
D Roll it up | rolled up enough copper to reach the next city, and sent it there | picked up the one wire in the yard with anything in it
= dim | 6 | One dynamo is running. It is held to the floor by six people, who take it in turns to be the seventh.
L Be the seventh | sat on a dynamo for a whole bell and was hardly thrown at all | sat on a dynamo, and was found in the next street
D Loosen a bolt | took out one bolt, and the dynamo went for a walk with everybody after it | took out one bolt, and then had to hold the thing down like everybody else
= dim | 0 | The foreman has a wiring plan from before the war. There is some doubt about which war.
L Follow it anyway | followed the old plan to the letter, and a street came on that has been dark since the old king | followed the old plan into a wall, and through it, and into the ladies' baths
D Correct it | added one line to the foreman's plan, and the whole shift went off down the wrong tunnel | was asked to explain the plan, and did, and was put in charge of it
= lit | 0 | The chimneys are going. You can hear the whole place hum. It is a note somewhere below comfort.
L Give it more coal | shovelled until the needle was past the red and into the maker's name | shovelled until the needle came off, and then the glass
D Throw the switch | threw a switch marked DO NOT, and it was good advice | threw a switch marked DO NOT, which turned out to be for the bell
= lit | 8 | A double line of people is passing coal by the bucket. Nobody started it. It simply seems to be happening.
L Join the line | passed two hundred buckets, and the last one as fast as the first | passed a bucket to somebody who was not there
D Pass it the other way | stood in the middle and sent every bucket back where it came from | stood in the middle and sent back a bucket with a foot in it
= any | 0 | The big door of the works is open, and nobody is on it. There is a sandwich, so there was somebody a minute ago.
L Guard the sandwich | held the door of the works alone, and gave up the sandwich but nothing else | held the door of the works against its own night watchman
D Borrow a trolley | wheeled a transformer out of the front door with a sandwich on top, for the look of it | was run over by a trolley with a transformer on it, slowly
@ market
= dark | -8 | The stalls are covered, the keepers have gone, and nobody has remembered the cheese.
L Open one up | opened a stall, lit it, and had sold nine cabbages before the owner came back | opened a stall, and was arrested for it by a grocer
D Take the cheese | rolled a cheese the size of a cartwheel out of the market and down the hill | rolled a cheese down the hill, and was in front of it
= dark | 0 | Pigeons. Hundreds of them, walking about on the ground, because they think it is over.
L Work round them | hung lamps down the whole fish row without waking more than a dozen | woke all of the pigeons, and all of them were pleased
D Wake them up | clapped once, and nobody in the market could see or be heard for a whole bell | clapped once, and has been given a bath by the city since
= dim | 4 | The candle man has sold out, and put his prices up anyway, out of respect.
L Get his other stock | found the candles under the floor, where the candle man had forgotten to mention them | bought the candle man's other stock, which was soap
D Buy the rest | bought every match in the market for the price of one of them | bought every match in the market, and they were damp. They had been damp all year
= dim | 0 | Two stallholders are fighting over an oil lamp. The lamp is winning.
L Settle it | cut the difference, and got two lamps out of one with a hacksaw and some tact | settled it, and now neither is speaking to the lamp
D Hold their coats | held the coats while they fought, and then held on to them | held the coats, and got the end of the fight that was left over
= lit | 6 | They are trading by lantern, and doing better than they do by day. You cannot see what you are buying.
L Bring in more lanterns | hung a lantern on every awning and got a cheer, and a turnip | hung a lantern on an awning, and the awning went up like good news
D Pass the bad money | passed off a week of bad notes in one bell of worse light | passed a bad note to the man who had made it
= lit | -4 | A choir has turned up. Nobody asked. They have brought their own candles, and four parts.
L Conduct | put the choir up on the fish slabs where all of them could be seen, and one of them could sing | conducted, and the basses left
D Go round with a hat | went round with a hat, and a sack, and a second hat | went round with a hat in front of a choir that has done this before
= any | 0 | A horse has got loose with a lantern on its harness. It is having the best night of anybody.
L Follow the horse | followed the horse down every alley in the market, and lit them all as it went | followed the horse home. It lives a long way off
D Catch the horse | caught the horse, blew out its lantern, and was forgiven for it | caught the horse. The horse had views
@ back
= dark | -10 | Nobody in the Back Streets has noticed the blackout. There were never any lamps here to go out.
L Put one up | hung the first lamp the Back Streets have ever had, and people came out to look at each other | hung the first lamp the Back Streets have ever had. It lasted as long as it took to climb down
D Go door to door | went down a whole street of open windows with a pillowcase | went in at an open window and found two others there already, and a queue
= dark | 0 | Someone is whistling in the alley. Someone else is whistling back. Neither of them is any good.
L Walk down there with a light | walked down the alley with a lantern held high, and both whistlers turned out to be looking for the other | walked down the alley with a lantern held high, and held it out politely when asked
D Whistle | whistled, and eleven people came out with sacks | whistled, and was given something to carry that ticked
= dim | 0 | There is a card game going on under the one lamp in Salt Lane. All of the players are losing. It is that sort of game.
L Get them on side | promised the whole table a lamp each, and got five pairs of hands and a crooked deck | joined in to be friendly, and is now friendly and owes eleven dollars
D Win the lamp | won the lamp in Salt Lane on a pair of threes, and took it home | lost to the lamp
= dim | 6 | An old woman is lighting candles in jam jars along the wall, one for every name she can remember. She is up to sixty.
L Carry the jars | carried jars for the old woman as far as the bridge, and heard about all sixty | carried the jars, and dropped somebody's uncle
D Wait until she has gone in | waited, and put out sixty candles, and does not want to talk about it | put out one candle, and turned round, and there she was
= lit | 0 | There is a light on every landing. People are leaning over the rails and seeing who lives opposite.
L Run a line across | ran a clothes line across the court with a lantern on every peg | ran a line across the court, and got as far as the middle
D Cut the line | cut a clothes line, and lost a whole court its light and its shirts | cut a clothes line, and was brought down by a sheet
= lit | -6 | Every door is open, and every pot is on. If you were going to rob somebody, they would want to feed you first.
L Eat something | ate at four tables, and four tables came out to help afterwards | ate at four tables, and could not get up from the fifth
D Eat something, and look round | ate at four tables and came away with the spoons | ate at four tables, and was given the washing up
= any | 0 | A small boy is selling directions. He has sold the same way out to the police and to four burglars.
L Hire the boy | hired the boy, and never once took a wrong turning again | hired the boy, who led the way with great confidence into the canal
D Hire the boy | hired the boy, and knew every back door in the street by its first name | hired the boy, who had been hired by somebody else first
@ old
= dark | -4 | The museum's night man has locked himself in with the exhibits. He says he is not coming out until one of them moves.
L Talk him round | got the night man out, and forty oil lamps from a room marked DO NOT LIGHT | got the night man out, and was locked in instead
D Move one of them | moved a suit of armour half an inch, and had the museum to work in | hid in a suit of armour, and is still in some of it
= dark | 0 | The bell of the old chapel has begun to ring. There is no rope on it. There has not been for years.
L Go up and see | went up the chapel tower and found the wind, and left a lantern in with it | went up the chapel tower and met whatever it was coming down
D Leave it ringing | worked a whole street to the time of the bell, and was never heard | counted thirteen, and ran, and left the sack
= dim | 0 | Old Town still has gas, in places, if you know where to put your ear.
L Find the main | found the main by smell, and lit a street of mantles that had been dark for forty years | found the main by smell, with a match
D Shut the cock | shut a brass tap behind the bakery, and nine streets sighed and went out | shut a brass tap behind the bakery, and nine streets got wet
= dim | 8 | The candle makers' guild has opened its cellar. It has been waiting two hundred years to be asked.
L Bring them up | carried up a church candle the height of a man, and lit it, and it will burn until Thursday | carried up a church candle the height of a man, and met one
D Go down as well | went down with everybody else and came up with the guild's silver under one coat | went down with everybody else, and came up last, and the door was shut
= lit | 0 | There are lanterns all the way up the steps, and people are walking up and down in their good clothes for no reason.
L Walk with them | walked up the steps in borrowed gloves with a lamp in each, and made quite a sight | walked down the steps faster than was intended
D Walk with them, closer | walked up the steps in borrowed gloves, and came down in better ones | picked a pocket on the steps, and there was a hand in it
= lit | 4 | Somebody has lit the window in the chapel from the inside. It is a saint. Nobody can agree which one.
L Light the others | lit all seven windows, and the whole square turned blue and red | lit the second window, and found that it was a wall with a painting on it
D Draw the curtains | drew one long black curtain, and seven saints went to bed | drew the curtain, and it had been holding up the rail, which had been holding up the organ
= any | 0 | A piano tuner is going from house to house by ear. She says it is the first quiet night she has had.
L Walk beside her | walked beside the tuner with a lamp, and doors opened for her that open for nobody | walked beside the tuner, talking, and was asked to stop
D Follow her in | followed the tuner into nine front rooms, and played nothing | followed the tuner in, and was made to hold a note
@ square
= dark | 0 | The court is still sitting. The judge says that justice is blind, and to get on with it.
L Bring in a lamp | took a lamp in to the judge, and was thanked in Latin | took a lamp in to the judge, and was sworn in, and was a hostile witness
D Take the evidence | walked out with exhibits A to F while everybody was standing for the judge | walked out with exhibit C, which was the police inspector's lunch
= dark | -6 | At the jail, somebody has thought to try the doors.
L Hold the gate | held the gate with a lantern and a list, and read out names until everybody felt silly | held the gate, and it was opened from the other side, all at once
D Say good evening | held the gate open and said good evening to thirty-one people | said good evening to thirty people and a warder
= dim | 4 | The police have one torch between them. There is a form for it.
L Fill in the form | got a torch for every constable in the Square, in triplicate | filled in the form, and was put down as a missing torch
D Lose the form | lost the form, and with it the torch, the sergeant and the keys | lost the form in front of the man who files them
= dim | 0 | The clerk of the works is up a ladder outside City Hall with a box of bulbs, trying them one at a time.
L Hold the ladder | held the ladder for a hundred and nine bulbs, and the last one worked | held the ladder, and then the clerk
D Take the ladder | took the ladder home, and the clerk had the night to think it over | took the ladder, and the clerk, who landed on the only soft thing there
= lit | 0 | The whole Square is lit, and the statue of the founder can be seen to have been pointing at the brewery all this time.
L Light the statue too | put a lantern in the founder's other hand, and people saluted it | climbed the founder with a lantern, and is remembered by him
D Borrow his hat | put the founder's hat over the biggest lamp in the Square. It fitted | borrowed the founder's hat, which came with a good deal of the founder
= lit | 8 | The Department has turned out in its best boots. Every constable has a lantern and somewhere to stand.
L Fill the gaps | stood in a police line all bell, and has asked for nobody to be told | stood in a police line, and was moved along by it
D Report a crime | reported a crime at the far end of the district, with tears, and the Square emptied | reported a crime, and was asked for a full description, and gave one that was a little too good
= any | 0 | Someone has chalked BACK IN FIVE MINUTES on the doors of City Hall. The handwriting is the Don's.
L Go in and carry on | ran the city from the Don's chair for a bell, and signed for the lamps | ran the city from the Don's chair, and was asked about the drains
D Rub out the FIVE | rubbed out one word, and three hundred people went home | was found with chalk on both hands by the only three people who had been waiting
@ fields
= dark | -8 | The greyhounds are out. So is the hare.
L Get them in | got sixteen greyhounds in behind one lantern, and the hare on a lead | got sixteen greyhounds in, and they were all somebody else's
D Take bets on it | took bets on a race that nobody could see, and paid out on none of it | took bets on a race that nobody could see, with a man who had the hare
= dark | 0 | The circus people have not stopped packing. They work in the dark every night of their lives, and find all this rather sweet.
L Ask for the big lamps | got the loan of two limelights and a woman who juggles them | got the loan of a lion, which was not what was asked for
D Ask for a hand | went off with six tumblers and came back with a chimney pot, a safe and seven | asked for a hand, and was fired out of something
= dim | 0 | A balloon has got away from its moorings, with a lantern in the basket and nobody else.
L Catch the rope | caught the rope, and the Fields had a moon of its own for a whole bell | caught the rope. It is a remarkable view
D Shoot it down | put a stone through the balloon at ninety yards, and the moon went out | put a stone through a window at ninety yards
= dim | 6 | Farmers have come in with carts, and a lamp on every shaft. They have heard there is no light, and have brought some to sell.
L Buy the lot | bought eleven carts of light at the country price | bought eleven carts, and the light was extra
D Take the lynchpins | took the pin out of the first cart, and there was not a wheel left on the road | took the pin out of a cart that was already going
= lit | 4 | The grandstand has been turned to face the city, and people have paid to come in and look at it.
L Give them something to look at | lit the finishing straight from end to end, to applause | lit the finishing straight, and was overtaken by it
D Sell them the seats | sold a whole row of seats, and unscrewed them, and sold them again | sold a seat to a steward
= lit | 0 | Bonfires, one to a field, all the way out to the ring road. There is an argument about who thought of it.
L Build the next one | built a bonfire you could have seen from the coast, out of things people swear were not theirs | built a bonfire, and somebody had been asleep in it
D Send in the ducks | let the duck pond into the bottom field, and put out four fires and a brass band | let the duck pond into the bottom field, and was in the bottom field
= any | 0 | From up here you can see all of it: what is lit, and what is not. Two people have brought sandwiches.
L Signal the others | called the streets by lamp from the hill, and four lanterns answered | called the streets by lamp from the hill, and the reply was a rude one
D Pick out a good one | picked out a dark roof with an open skylight from half a mile off, and was right | picked out a dark roof with an open skylight, and it was a pond
TXT;
