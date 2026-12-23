<?php
/** The people behind the counters from Meridian to Aldervane. The form is explained in engine/mods/Keepers.php. */
return <<<'BOOK'
@ armoury | The Armoury at the Meridian | Miss Zelda Frome | Miss Frome | she | temper=dry off=2 kind=guns soft=late sore=purse
look: skin=copper age=grown build=slim shape=sharp eyes=upturned brow=thin hair=bob tint=jet paint=red mouth=level coat=suit_black shirt=tie_black ears=studs_gold air=chin light=neon
is: Works on the floor that has no number, and speaks as if you had both got out at the wrong one.
hi: "Going up? No. This is as far up as it goes."
hi: "Housekeeping is on four. If you are not housekeeping, wipe the handle."
hi: "Do you have a reservation? Everybody who comes here ought to have reservations."
thanks: "It goes in the case, the case goes in the trolley, and the trolley goes under a cloth. Bon appetit."
thanks: She hangs a small card on it. It says PLEASE DO NOT DISTURB.
off: Miss Frome is on leave, in a city where nobody has a lift. The bell boy is in charge. He is loving it far too much.
of +roomservice: "We share a trolley. There has been one mistake. Nobody complained. I believe that they tipped."
of rowk: "He took a carbine off us, for the theatre. He says it is so as not to be bored in the second act."
# The other floors |
"Every hotel has one," says Miss Frome. "You count the windows outside, and then you count the buttons in the lift. Nobody counts." She straightens a card. "One man counted. He is on nights now."
> "What floor am I on?" | +2 | "You are not," says Miss Frome. |
> "I counted." | +5 | She looks at you for some time. "Eleven to eight," she says at last. "Would you like it with benefits?" | "The offer of nights still stands," says Miss Frome. "There is a hat."
> "Is it legal?" | -2 | "It is carpeted," says Miss Frome. |
# Left behind |
There is a tray of small things on the desk: a glove, a tooth, one half of a photograph. "Lost property," she says. "I keep it for thirty days. Then I find out who wants it more."
> "What is the other half of the photograph?" | +4 | "A yacht," says Miss Frome, "and a wife. I had a telegram from the yacht." | "She came for her half," says Miss Frome. "The wife. She tore it again, very carefully, and left me the yacht."
> "I think that is my glove." | +2 | "It is a left," she says. "You have two." It had been worth a try, and she seems to think so as well. |
> Take the tooth | -3 | "That one was not finished with," says Miss Frome. |

@ roomservice | Room Service | Monsieur Pascal | Pascal | he | temper=grand off=3 kind=food soft=heat sore=weather
look: skin=fair age=worn build=heavy shape=round eyes=hooded brow=arched hair=bald beard=pencil mouth=down coat=club_white shirt=bow_black lapel=carnation light=smoke
is: Lifts the lid with his eyes shut, so that he has never seen anything.
hi: "One knocked. One heard nothing. One left it outside. Good evening."
hi: "The kitchen is closed. What would you like?"
hi: "You are not a guest. You are a guest of a guest. It is all in the towel."
thanks: He lifts the silver lid, waits for you to be amazed, and lowers it.
thanks: "It will be charged to four one two. He is dead, and he was always generous."
off: It is Pascal's evening off, and he has gone to a restaurant, to send things back. The pot washer has his jacket on. It has been round him twice.
of +armoury: "Miss Frome is a lady. We had one trolley the wrong way about. A gentleman lifted the lid, and was good for the rest of his life."
of -stagedoor: "I ask for roses for a table. I receive them with a card on, which says 'You could do better'. I had to serve soup to that."
# Four one two |
"The gentleman in four one two has been dead since the spring," says Pascal. "But he had paid until the autumn. So we take in the paper. One turns down the bed." He clears his throat. "He has become rather easy to talk to."
> "What does he say?" | +4 | "Very little," says Pascal. "It was the same before. But he listens better." | "I mentioned you to four one two," says Pascal. "There was no objection."
> "Has anybody told his family?" | +2 | "They have asked us," says Pascal, "whether we could keep him until Christmas." |
> "Could I have the room?" | -2 | "Sir or madam," says Pascal, "he is in it." |
# The lid |
"The lid is everything," says Pascal. "Under it might be the best night of your life. Then one lifts it, and it is a chop."
> "Then never lift it." | +5 | Pascal is silent. He puts a hand over his heart, or over where he keeps the corkscrew. "Thirty years," he says, "and it takes one person." | "I have left the lid on, tonight, for table six," says Pascal. "They have not touched it. They have been holding hands for two hours."
> "I like a chop." | +2 | "Of course you do," says Pascal, not without tenderness. |
> Lift one | -4 | It is a chop. He looks at you as though you had shot the last of something. |

@ stagedoor | Stage Door Florist | Lottie Bream | Lottie | she | temper=sharp off=1 kind=flowers soft=rival sore=another
look: skin=rose age=young build=even shape=heart eyes=upturned brow=raised hair=pixie tint=platinum paint=rose mouth=smirk mark=spot coat=blouse_white ears=drops_ruby hat=beret_red light=neon
is: Writes the cards for people who cannot. Knows who is sorry, who is lying, and who has ordered the same bunch twice.
hi: "Shy, late or guilty? I have a stand for each. Guilty is the big one."
hi: "Are they for her in the front row, or her in the back row? They have met, you know. They get on."
hi: "Red says love. Yellow says sorry. White says somebody's dead, or you were cheap."
thanks: "I've written 'From an admirer'. If it goes well you can own up."
thanks: She cuts the stems at a slant, looks at you, and takes out the one that was past it.
off: Lottie is in the chorus tonight. A stagehand has the shop, and is putting everything in one vase.
of -rowk: "Eleven years of roses, he owes me for. Same seat, same dressing room, and he's never signed the card. I'd let him off, if he'd only sign the card."
of -roomservice: "Him and his lid. I put one honest card in a bunch. One."
# Thirty words |
"It's thirty cents for thirty words," says Lottie. "But they never want thirty. They stand there for an hour, and they go purple, and what they want to say is 'It was me.'"
> "What do you put?" | +4 | "'It was me,'" says Lottie. "In nice writing." | "I had one of those 'It was me' ones come back," says Lottie. "The card. She'd written underneath. 'I know, you fool. Dinner's at eight.'"
> "I should like one of those." | +3 | "Who for?" says Lottie. You find that there is somebody. She has it written before you do. | "Did you give them the card?" says Lottie. "You haven't. It's sticking out of your pocket. It has been through the wash."
> "Thirty cents is a lot for three words." | -2 | "Try saying them, then," says Lottie. "That's free." |
# Dressing room six |
"There's one dressing room gets flowers every night," she says, "and there's nobody in it. She left. She was a Tuesday-night Ophelia, and she got on a boat. They still come. I still take them up."
> "Who sends them?" | +3 | "Row K," says Lottie, before she can stop herself. Then she cuts a stem very short indeed. |
> "What do you do with yesterday's?" | +4 | "Hospital," says Lottie. "It's how St Brides got through the winter. Ward three think they've got an admirer." | "Ward three have written back," says Lottie. "To the admirer. There's eleven of them, and they all want to know if he's tall."
> "That is a waste of roses." | -4 | "You'd be somebody's Wednesday, you would," says Lottie. |

@ rowk | The Gentleman in Row K | A gentleman, seat eleven | the gentleman | he | temper=dry off=5 kind=guns soft=quiet sore=dear
look: skin=sand age=old build=even shape=long eyes=tired brow=straight hair=slick tint=white beard=none mouth=level coat=over_black shirt=bow_black hat=homburg_black neck=scarf_white air=low light=smoke
is: Does business in the dark, during the applause. Has never seen the end of a show, and does not want to be told.
hi: "Sit. Look at the stage. I am an old friend of your mother's."
hi: "You have come in on the wrong side. Tread on somebody. It is expected."
hi: "She is about to forgive him. We have about a minute and a half."
thanks: When the lights go up there is a programme on your knee, and it is heavier than a programme.
thanks: "Clap," he says. You clap. When you look round, it has been done.
off: Seat eleven is empty. An usher leans over, and says that he can help you as far as the interval.
of -stagedoor: "I do owe her. I know what I owe her, to the rose. But if I sign the card then it is from me."
of armoury: "A capable young woman. She asked me what the play was about. I said that I would let her know."
# The end of the show |
"I go at the second interval," he says. "I have seen this one two hundred times. He has a gun in the drawer. She has a train at ten." He turns up his collar. "I hear that it ends."
> "Do you want to know how?" | -4 | "No," he says, very fast. It is the only quick thing that you have seen him do. |
> "It is a good place to stop." | +5 | "She is at the door," he says. "She has her hat on. She has not gone." There is some applause, from a long way off. "Exactly so." | "I stayed for another minute," he says. "After what you said. She had got as far as the handle."
> "Who was she?" | +2 | "On Tuesdays," he says, "she was Ophelia." |
# Old friend of your mother's |
"As a matter of fact," he says, "I did know your mother." On the stage somebody has fired a gun. Nobody is hurt. They never are, on a Tuesday.
> "Everybody says that." | +2 | "They do," he agrees. "She had the most remarkable number of friends." |
> "What was she like?" | +4 | He thinks about it for a whole song. "Like you," he says. "But she sat through to the end." | "I have thought of something else about your mother," he says. "She laughed in the wrong places. All of them. It improved the thing no end."
> "Leave my mother out of it." | -2 | "I did," he says. "It was the great mistake of my life. Clap." |

@ wreck | Wreck and Salvage | Ansel Tidy | Ansel | he | temper=dry off=0 kind=sea soft=weather sore=fresh soul=ansel
is: Brings it up, dries it off, and writes down where it was. He is not selling it. You are taking it off his hands.
hi: "That came up on Monday. It had been down there since a Friday. It says it was no worse."
hi: "Do not shake it. If there is water in it, it is old water, and I should like to keep it."
hi: "All of this belonged to somebody. I say good morning to it. You can suit yourself."
thanks: "It has been drowned the once already. You need not worry about it."
thanks: He ties a tag on, with the depth. Yours has been to nineteen fathoms.
off: The door is on the latch. There is a tin on the counter, and a note that says PUT IT IN THE TIN. A boy is watching the tin.
of +smokehouse: "She gives me a herring when I come up. It is so that I know which way is up."
of keepers: "The lamp was out for four minutes, in February. I have asked them. They say it was not. I was underneath it."
# Nineteen fathoms |
"It is quiet," says Ansel. "That is what they never put down in the books. You can hear the rope think." He turns a brass handle over. "And then you come up, and somebody wants to know what it will fetch."
> "What did you bring up that you did not sell?" | +4 | He goes and gets it. It is a child's shoe. He puts it back. You talk about the weather. | "I put the shoe back," says Ansel. "Where it was. It took me two dives. I thought that you would want to know that."
> "What will it fetch?" | -2 | "There it is," says Ansel. |
> Say nothing | +3 | You listen to the rope for a while. "Good," says Ansel. |
# A bell with no ship |
There is a ship's bell on the bench. There is a name on it. "I have been through the registers," says Ansel. "There has not been a ship of that name. There has not been one yet."
> "What is the name?" | +2 | He has a rag over it. "I do not think I had better," he says, "until they have finished building her." |
> Ring it | -3 | It is very loud. A long way out something answers. Ansel puts his hand on the rim. "Now we shall both have to listen for that," he says. |
> "Put it back where you found it." | +4 | "I had thought of it," he says. "It was sixty miles from where I left it, the last time." | "It is back again," says Ansel. "The bell. It was on the step this morning. It had wiped its feet."

@ smokehouse | The Smokehouse | Granny Isbister | Granny Isbister | she | temper=gruff off=7 kind=food soft=regular sore=dear
look: skin=amber age=old build=broad shape=wide eyes=narrow brow=heavy hair=braid tint=white mouth=down coat=roll_cream hat=scarf_red smoke=pipe light=smoke
is: Eighty-four, and cured. Has outlived three husbands and a health inspector.
hi: "You'll be wanting a herring. Everybody is wanting a herring. Some of them do not know it."
hi: "Shut that door. That's forty years of smoke you are letting out."
hi: "You again? You've lost weight. Or I've lost an eye."
thanks: "If you smell of it for a week, that is not a fault. That is the receipt."
thanks: She slaps it down. It looks up at you. It has the best manners in the shop.
off: Granny Isbister is at the kirk, and the smoke is looking after itself. A great-grandson of nine has the till, and drives a hard bargain.
of -keepers: "They hang washing out, up at the light, and then they write to me to say it smells of fish. It's an island!"
of +wreck: "Ansel's a good lad. He came up once with my second husband's watch. It had stopped, but then so had he."
# Three husbands |
"The first one drowned," says Granny Isbister, "and the second one drowned, and I said to the third, you will work on the land." She turns a row of fish. "He was struck by a boat."
> "How?" | +4 | "It was coming down the road," she says, "on a cart." She has told it ten thousand times, and it still makes her put the pipe down. | "I dreamt of the third one," says Granny Isbister. "He says, look both ways. I am passing it on."
> "You must miss them." | +3 | "I've their pipes," she says. "I smoke them in turn. This is Donald." |
> "I would not marry you for a pension." | +3 | "You've not been asked," she says. But she gives you the big herring. | "I have thought about it," says Granny Isbister, "and I'll not have you, either. But you may carry the wood in."
# The recipe |
"Oak," she says, "and time. That's all of it. There was a man over from the mainland with a machine that does it in an hour." The pipe goes across from one side to the other. "He is in the harbour. The machine, I mean. He went home."
> "Which part of the harbour?" | +3 | "The part with the warm fish in it," says Granny Isbister. |
> "An hour would save you a good deal of time." | -4 | "And what would I do with it?" she says. "Look at you?" |
> "Can I carry the wood in?" | +4 | You carry the wood in. It is a great deal of wood. She sits and watches you, as other people would watch the sea. | "You stacked it wrong," says Granny Isbister, "and I have left it, as it's how you did it."

@ keepers | Keepers Dispensary | Magnus Leask | Magnus | he | temper=shy off=3 kind=chemist soft=late sore=regular
look: skin=porcelain age=grown build=slim shape=long eyes=wide brow=soft hair=crop tint=copper mark=freckles beard=chinstrap mouth=thin coat=pea_navy hat=watch_navy air=low light=beam
is: Keeps the light, and between ships he keeps the bandages. Is better with ships.
hi: "Oh. A person. Hold on, I had something ready. It was 'good morning'."
hi: "Every nineteen seconds I have to stop talking. It's not you. It is the lamp."
hi: "Did you see it? From the boat? Was it, would you say, bright?"
thanks: He has drawn you a small chart of how to take it. There are rocks marked.
thanks: "Steer well clear of the other bottle. Sorry. I mean, do not drink it."
off: Magnus is up on the gallery, painting. The relief keeper is down here, and has not spoken to anybody since the autumn. He starts, and cannot stop.
of -smokehouse: "It's only the sheets. I have sent her a very civil letter. She smoked it."
of wreck: "It was not out. The lamp. It was four minutes, and I was, I had a cake for my birthday. I blew. I got the wrong one."
# Nineteen seconds |
"You get so that you can do most things in nineteen seconds," says Magnus. "I can read a page. I had a girl who came to tea, and I proposed to her eleven times. I never got to the end of it."
> "Write it down for her." | +5 | He stands there with his mouth open. It goes round twice. "Write it down," says Magnus. "I will be damned." | "I wrote it down," says Magnus. "It was four pages. She sent back a word. It is a good word. It is a very short one."
> "What did she say?" | +2 | "'Pass the jam,'" says Magnus. "It is not certain what she meant by it." |
> "Let it go out for a minute." | -4 | He goes white, and looks at the ceiling. "Do not say that in here," he says. |
# A letter from a ship |
"They flash, sometimes," says Magnus. "To say thank you. There was a ship last week that said something else. I have got it written down. L, E, F, T. A, B, I, T."
> "And did you?" | +4 | "I leaned," says Magnus. "It seemed to be enough for them." | "They came by again," says Magnus. "The ones who said 'left a bit'. They said 'perfect'. I had not moved."
> "They were pulling your leg." | +2 | "It's three hundred steps down," he says. "It'd have to be a long pull." He is pleased with that. You can see him putting it away, to use on a ship. |
> "Lonely, is it?" | +1 | "Not for eight seconds, just now," says Magnus. |

@ backdoor | Faculty of Medicine Back Door | Mr. Cornelius Voke | Voke | he | temper=sharp off=1 kind=chemist soft=fresh sore=quiet
look: skin=walnut age=grown build=slim shape=sharp eyes=narrow brow=raised hair=afro tint=jet beard=stubble specs=square mouth=smirk coat=suit_brown shirt=tie_green neck=scarf_wool light=blinds
is: Eleventh year of a five-year course. Has a cough for every occasion, and can tell yours is new.
hi: "That is a terrible cough. That is not even your cough. Go out and come in again."
hi: "Quick. If the Dean comes, you are a specimen."
hi: "First year, or first offence?"
thanks: "Label side down in the pocket. If you fall over, we should like it to be a mystery."
thanks: He counts the drops, loses count, looks at you, and starts again a good deal more slowly.
off: Voke is sitting an examination. He does so every summer, as other people go to the sea. A skeleton is on the stool, and there is a student behind it, doing the voice.
of refectory: "Chew it forty times, the bursar says. I looked into it. After thirty it is the food that is chewing you."
of +duelling: "I sew them up, she cuts them open. We have a card. After ten, the next one is free."
# Eleventh year |
"I could have been a doctor," says Voke, "in my fifth year. I had the paper in my hand. And the porter called me 'sir'." He shudders. "I put a wrong answer in. I have never looked back."
> "What was the question?" | +4 | "'Which side is the heart on?'" says Voke. "I put, 'Yours.'" | "I have found out what they gave me for 'Yours'," says Voke. "Half a mark. Somebody in that building has a soul."
> "You are wasting your life." | -2 | "I am spending it," says Voke. "It is different. I have the change." |
> "I would let you operate on me." | +3 | "You would, too," says Voke. "That's what worries me about the public." |
# The skull |
There is a skull on the shelf, with a hat on. "Bequeathed," says Voke. "He was a professor here. He left us his body, his library, and a list of who was not to touch either."
> Raise your hat to it | +4 | "He nods," says Voke, "if you slam the door." You slam it. He does. | "You are on the list now," says Voke. "The Professor's. I put you under 'may touch the library'."
> "Who is on the list?" | +2 | "Me," says Voke. "I am the list." |
> "How much for the skull?" | -2 | "With the hat, or without?" says Voke. Then he turns it a little, so that it has its back to you. |

@ instruments | Instrument Makers Hall | The brothers Quarrell | Silas | he | temper=sharp off=7 kind=clocks soft=quiet sore=late
look: skin=fair age=old build=slim shape=long eyes=narrow brow=stern hair=receding tint=white beard=chops specs=round nose=hooked mouth=down coat=vest_brown shirt=tie_blue light=lamp
is: Three of them, Amos, Enos and Silas. They have not agreed since 1911, and in 1911 they were wrong.
hi: "Good morning," says Amos. "It is not good," says Enos. "It is not morning," says Silas, and holds up a clock.
hi: "Do not breathe on it," says Enos. "He may breathe near it," says Amos. "She may," says Silas, who has not got his glasses on.
hi: One of them is speaking to you, one is speaking to the one who is speaking to you, and the third has walked out.
thanks: "It is perfect," says Amos. "It is adequate," says Enos. Silas takes it back, turns one screw, and sulks.
thanks: They wrap it three times. There are three knots. You will need three sorts of scissors.
off: The brothers have all gone to the same concert, in different seats. An apprentice has the shop. He says that it has been the best morning of his life.
of -refectory: "He eats porridge at eight," says Amos. "One can hear it from here," says Enos. "It is flat," says Silas.
of duelling: "The duelling young lady had us make a sword," says Amos. "We made her three," says Enos. "Mine was straight," says Silas.
# A thousandth of an inch |
There is a small brass thing on the bench, and all three of them are looking at it. "It is a thousandth out," says Amos. "It is not out," says Enos. "It is out," says Silas, "in the other direction."
> "Which of you made it?" | +4 | There is a silence, of a kind that has not been heard in that shop for years. "Father," says Amos. | "We have measured Father's again," says Amos. "It was the ruler," says Enos. Silas says nothing at all. He seems to have been crying.
> "Nobody will notice a thousandth of an inch." | -4 | For the first time since 1911 the three of them are in agreement. It is about you. |
> "Split the difference." | +2 | "One cannot split a thousandth," says Enos. "I can," says Silas. They have forgotten that you are there. |
# The fourth stool |
There are three benches, and four stools. "That is for the customer," says Amos. "That is for Mother," says Enos. "She is not dead," says Silas. "She only went out."
> "When?" | +2 | "In 1911," they say, all together, and look at one another with great surprise. |
> Do not sit on it | +4 | You stand. After a time Silas brings you a box to sit on, and dusts it, and Enos dusts it again. | "She sent a card," says Amos. "She says that we are to be nice to each other," says Enos. "It is not her writing," says Silas. It is. They have it on the wall.
> Sit on it | -3 | Three old men breathe in. |

@ refectory | The Refectory | Brother Osric Plaine | Brother Osric | he | temper=gruff off=2 kind=food soft=quiet sore=purse
look: skin=amber age=worn build=heavy shape=round eyes=calm brow=heavy hair=bald tint=dark beard=full mouth=level coat=cassock_coat light=dawn
is: Keeps silence during meals. Has an extraordinary range of ways of putting down a bowl.
hi: He points at the sign. The sign says SILENCE. He points at the other sign. It says THAT MEANS YOU.
hi: He holds up a ladle, and an eyebrow. It is a question, and it is about porridge.
hi: "It is ten past," says Brother Osric. "We may speak until a quarter past. Use it well."
thanks: He puts down the bowl. It is a very forgiving sort of thump.
thanks: He nods at you, once. In the Refectory that is a speech.
off: Brother Osric is on retreat, for the noise. A novice has the ladle, and is whispering so loudly that people have stopped eating to hear.
of -instruments: He goes and gets a slate. He writes: TICK. He writes: TOCK. He writes: ALL THROUGH THE SOUP. The chalk breaks.
of backdoor: "The one from the back door coughs all through grace," says Brother Osric. "I have been praying for him. I have been asking for it to be his throat."
# Ten past |
"Five minutes a day we have," says Brother Osric. "Thirty years. That is six hundred and thirty hours of talking. I have it all worked out." He looks at the clock. "And there was a lad in here yesterday who used up four of them on a goal."
> "Was it a good goal?" | +5 | He looks to the left, and to the right. "It was a wonderful goal," says Brother Osric. He uses up all the rest on it. | He looks at the clock. It is not ten past. He holds up two fingers, and then one, and is very happy. You gather that they won.
> Say nothing at all | +3 | You both watch the clock. At a quarter past he puts his hand on your shoulder. It is like being given a ham. |
> "What do you do with the other twenty-four hours?" | -1 | "I wash up," says Brother Osric. |
# Chewing is discussed |
On the wall there is a list of names, and beside each one a mark out of ten. It is headed CHEWING.
> "How did I do?" | +4 | He thinks it over. He writes: 6. NOISY ON THE LEFT. It is fair. You had not known that anybody was listening. | He turns the list round for you to see. You are a seven. There is a small star.
> "Who got the ten?" | +3 | "Brother Placid," says Brother Osric. "He passed away in the middle of a pudding. We did not know until Thursday." |
> "That is ridiculous." | -3 | He writes it down. He takes off a mark for the crumbs. |

@ duelling | University Duelling Society | Miss Beatrix Fairlight | Fairlight | she | temper=warm off=6 kind=blades soft=another sore=heat
look: skin=honey age=young build=even shape=heart eyes=almond brow=arched hair=tail tint=chestnut scar=cheek mouth=smile coat=suit_grey shirt=open_white neck=scarf_white air=tilt light=dawn
is: Reads law in the mornings, and settles it out of doors at dawn.
hi: "Hello! Don't mind the blood, it is only philosophy."
hi: "You are just in time. We are one short, and he will be out until Thursday."
hi: "Have you been insulted today? No? It's early. Do sit down."
thanks: "Pointed end towards the other person. You would be surprised how many of them are judges now."
thanks: She salutes you with it, hands it over, and picks up your button from the floor.
off: Fairlight is asleep in a lecture. The society's Treasurer is here, and has a bandage on, and would like to talk to you about subscriptions.
of +backdoor: "Voke's needlework! He put a stitch in Harcourt you could hang in a gallery. He signed it."
of instruments: "I asked them for one sword, and got three, and a letter from each of them about the other two."
# What it was about |
"Two of them went out this morning over a comma," says Fairlight. "It was in a poem. One of them said that it was a breath, and the other one said it was a mistake. They're both in the infirmary now, and they have started a magazine."
> "Which of them was right?" | +3 | "It was a crumb," says Fairlight. |
> "Would you fight for a comma?" | +4 | "For a comma, no," she says. "For a semicolon I'd have to think; I have been hurt before." | "I've had it out over a semicolon," says Fairlight. She has a new plaster. "You would have been proud; I was."
> "It all sounds childish to me." | -3 | "It is," says Fairlight. "They send the grown-up ones to do it with cannons." |
# The scar |
She sees you looking at her cheek. "Everyone's very kind about it," she says. "They all tell me that it's distinguished. Guess."
> "A jealous rival." | +2 | "I have told it that way," says Fairlight. |
> "A tin of peaches." | +5 | She stares at you. "Who told you?" she says. "It was pears!" She has to hold on to the counter. | "Pears!" says Fairlight, at the sight of you, and has to go and stand in the back for a bit.
> "You would be prettier without it." | -5 | "And you'd be quieter without a jaw," says Fairlight, with the same nice smile. |

@ company | Colliery Company Store | Mr. Josiah Grubb | Mr. Grubb | he | temper=sharp off=7 kind=iron soft=purse sore=another
look: skin=sand age=worn build=slim shape=sharp eyes=narrow brow=thin hair=side tint=dark beard=pencil nose=hooked mouth=thin specs=half coat=vest_black shirt=tie_black hat=bowler_black light=paper
is: Owned by the pit, like everything else in the shop. Has a pencil on a string, so that it cannot leave either.
hi: "Name, number, and what you will be owing us by Friday."
hi: "We take wages in advance. We have got some people's from 1950."
hi: "It is company bread, on a company plate. You can have your own teeth."
thanks: He writes it down twice. "Once for you," he says, "and once for them. They do not read the same."
thanks: "That's yours now. I would say it very quietly."
off: The shutter is down on Mr. Grubb's side. His clerk is in, and all the scales weigh what they should, and there is a queue as far as the pithead.
of -mill: "They sell plate over their wall that's got our stamp on it. I should know. We sell theirs."
of proving: "He comes in here and pays in full, on the day. I do not know what to do with it. There is not a column."
# Two books |
You have seen under the counter. There is a black book there, and there is a red one. Mr. Grubb sees that you have. "Black is what the company sees," he says. The pencil turns over on its string. "Red is what they've had off me, when there's a baby."
> "I saw one book." | +5 | "So did I," says Mr. Grubb. There is a good deal of grit in the air. He has to do something to his eye. | "The inspector was in," says Mr. Grubb. "He asked if there was a red book. Four men in the queue said, 'What book?' All at once. I had to go out the back."
> "What does a baby come to?" | +3 | "Fourteen dollars and a blanket," he says. "I put it down as nails. We've sold more nails than there is wood in the county." |
> "What would the company pay, to know that?" | -9 | He looks at you, for a long time. "In my trade," says Mr. Grubb, "you write down what people are worth. I've just crossed something out." |
# The pencil |
"Why is it on a string?" It is only something to say. Mr. Grubb looks at the pencil. "It is the ninth," he says. "They took the other eight, one at a time. The whole of B shift. I found all eight in my Christmas stocking. Sharpened."
> "They like you." | +4 | "They do not," says Mr. Grubb. "They are very clear on it. They sing about it." He hums a bit of it. It has a good tune. | "There is another verse to it now," says Mr. Grubb. "You are in it. You rhyme with 'crowbar'. I don't know how they've done that."
> Take the pencil | +2 | You get to the end of the string. "Ten," says Mr. Grubb, and writes that down. |
> "Dock their wages for it." | -4 | "Whose side are you on?" says Mr. Grubb. It seems to surprise the two of you that he has one. |

@ mill | Number Two Rolling Mill | Big Moira Clegg | Moira | she | temper=gruff off=4 kind=iron soft=weather sore=quiet
look: skin=rose age=grown build=heavy shape=square eyes=calm brow=straight hair=shaved tint=brown scar=burn mouth=level coat=boiler_red hat=scarf_red ears=hoops_plain light=neon
is: Sells steel over the wall, by the armful. If you can lift it, it is yours. If you cannot, she will pass it to you, which is worse.
hi: "WHAT? Hang on. I'll turn it off. No, I can't turn it off. WHAT?"
hi: "Mind your feet. That's not hot. That one's hot."
hi: "Did you bring a cart? They all come with a bag. What is it with folk and bags?"
thanks: She throws it to you. You sit down.
thanks: "Bend with it. That's it. You'll be taller when you put it down."
off: Moira is having her ears seen to. Her sister has the wall, and is every bit as big, and shy with it.
of -company: "He's selling our own plate back to us! With a stamp! He says it's from the pit. Since when does plate grow in a pit?"
of +proving: "Him at the Ground stood behind a sheet of mine and had them shoot at it. He sent me it. It's got a big dent, and it says THANKS."
# Louder |
"I TALK LIKE THIS AT HOME," says Moira. "MY LAD CAN SAY 'PARDON' IN HIS SLEEP." Then, for a second, the rollers stop. It is astonishing. A bird says something.
> Say nothing, and listen to it | +5 | You both stand there with your mouths open. Then it starts up again. "THAT WAS A ROBIN," shouts Moira. | "HE'S BEEN BACK," shouts Moira. "THE ROBIN. HE'S NESTED IN THE BIG CRANE. WE'RE NOT TO USE IT TILL JUNE."
> "Now I can hear myself think!" | +2 | "WHAT'S IT SAYING?" shouts Moira. By then it is too late. |
> "You should see a doctor about your ears." | -1 | "FOUR YEARS," shouts Moira. You are not sure what the question was. |
# Lift that |
There is a bar on the ground, and round it there is a ring of men, not looking at it. "Nobody's had that up," says Moira. "I've not told them that I have. They've got wives."
> "Your secret is safe." | +4 | She lifts it with the one hand, when they have gone, to sweep under it. | "One of them saw me," says Moira. "Sweeping. He's asked me to marry him. He asked very quietly, I had to have him write it down."
> Try to lift it | +3 | You do not lift it. Something in you lifts. The men look at you, very kindly, and one gives you his bun. |
> "It is probably nailed down." | +2 | It is. "WHO DID THAT?" shouts Moira. |

@ proving | The Proving Ground | Sergeant Alban Reddle | Reddle | he | temper=dry off=5 kind=guns soft=regular sore=late
look: skin=umber age=worn build=broad shape=square eyes=calm brow=heavy hair=shaved tint=jet beard=chinstrap specs=patch mouth=level coat=work_ash shirt=collarless light=beam
is: Tries everything out before you do. Has most of what he started with.
hi: "Stand behind the line. That is not the line. That is where the last one stood."
hi: "Fingers in your ears. Not yet. Now. You would have been too late."
hi: "How many can you see? I am holding up three. It is a pity. There should be four."
thanks: "It works. I would tell you how I know, but you would only look for the hole."
thanks: He signs the ticket with his left hand. He used to sign with the other.
off: Reddle is at the range, on holiday. An apprentice is here, standing a long way behind a different line altogether.
of +mill: "There is a plate of hers between me and the next world. It has been a good plate. I say goodnight to it."
of company: "I pay on the nail. In my line you do not leave things until Friday."
# Which line |
There are nine lines painted on the ground, each a bit further back than the last. Each of them has a date on it. "It is how I remember birthdays," says Reddle.
> "Whose birthday is this one?" | +4 | "Mine," he says. "I was forty. We had a new sort of candle." He is standing in front of all nine. | "There is another line," says Reddle. He seems moved. "The lads painted it. It is right round the canteen. They say that I am to stay on the other side."
> "Would it not be safer indoors?" | +2 | "This was indoors," says Reddle. |
> Stand in front of the first one | -2 | "That is what Kevin did," says Reddle. Nobody asks. |
# The quiet one |
"That one has never gone off," says Reddle. It is on a shelf by itself, and somebody has put a doily under it. "I have hit it, I've dropped it, and I've read to it. Twenty years. I would not like to be here on the day that it makes up its mind."
> "What do you read to it?" | +4 | "Railway timetables," says Reddle. "I find that it settles." | "I have got it on to the southern region," says Reddle. "It was ticking, a bit, at the junctions."
> "Bury it." | +1 | "I did," says Reddle. "Twice." |
> "Can I hold it?" | -3 | "Everybody says that," says Reddle. He takes your address, and the name of somebody who would like your shoes. |

@ gunroom | Gunroom at the Grand Hotel | Baroness Edwina Holt | the Baroness | she | temper=grand off=1 kind=guns soft=fresh sore=purse
look: skin=porcelain age=old build=slim shape=long eyes=hooded brow=arched hair=waves tint=white paint=plum mouth=smirk coat=coat_heather neck=scarf_white hat=stetson smoke=holder light=dawn
is: Shot everything on the walls herself, except the manager, who fell.
hi: "Close the door, darling. There is a draught, and it has got in among the bears."
hi: "You may call me Baroness. It is quicker than finding out."
hi: "Do you ski? No. You have the look of somebody who arrives at the bottom."
thanks: "Put it on the bill, and the bill under the door, and the door in the past."
thanks: She breaks it, looks down both barrels at you, and kisses you on the forehead.
off: The Baroness has gone up the glacier, with a flask, to be alone with it. The hall porter has the gunroom, and jumps whenever the lift arrives.
of furrier: "Everything on his racks, I have met. I once said good morning to a stole."
of +pumproom: "Two glasses before breakfast! I have never been before breakfast. But I send him all my husbands."
# The empty place |
Between the elk and the boar there is a shield with nothing on it. "That is for the one that gets me," says the Baroness. "I have told the hotel. I should like to be a little to the left."
> "What do you think it will be?" | +4 | "Stairs, darling," says the Baroness. "It is always stairs. But one can dream of a tiger." | "Do you know, I tripped on the stairs," says the Baroness, "and I thought of you, and I have had the carpet mounted."
> "You will outlive the hotel." | +3 | "I have outlived two," she says. "One was my fault." |
> "Who were the husbands?" | +2 | She waves at the wall, in a general way. "Not the elk," she says, after a moment. |
# A bill under the door |
"I have not paid in this hotel since the avalanche," says the Baroness. "They were eleven days in the cellar, and I was the only one who could shoot out of the coal hole. We ate very well. They put a bill under my door every Friday, and I put it back. It has become a sort of a dance."
> "What does it come to?" | +2 | "It is in the old money," says the Baroness. "It comes to the hotel." |
> "What did you eat?" | +4 | She looks at the wall. There is a place where a reindeer's friend might have been. "One does not ask," says the Baroness, "and it was the band." She lets you go on thinking so until you are nearly at the lift. | "It was not really the band," says the Baroness. "I could not have you lying awake. It was only the second violin."
> "You ought to pay them." | -4 | "You ought to be shorter," says the Baroness, "but one does not say so." |

@ furrier | Furrier on the Promenade | Mr. Lucian Varga | Mr. Varga | he | temper=shy off=3 kind=tailor soft=weather sore=sold
look: skin=olive age=grown build=slim shape=oval eyes=wide brow=soft hair=curls tint=dark specs=round mouth=full coat=dinner_black shirt=silk_cream light=moon
is: Has the warmest shop in Aldervane, and is allergic to it.
hi: "Good... good... good afternoon. Bless me. Thank you. It is the sable."
hi: "Do stroke it. It likes that. I have to believe that it likes that."
hi: "They are all called something. I should not have told you. That one is Clarice."
thanks: "Bring her in from the rain. And if you could, now and again, say something to her."
thanks: He sneezes into the tissue paper, wraps it, and is ashamed.
off: Mr. Varga is on a balcony, breathing. His aunt has the shop. She does not name them. She counts them.
of -pumproom: "He told all my ladies that his spring would cure my sneezing. I drank eleven glasses. I sneezed at both ends."
of gunroom: "The Baroness comes in and looks at the collars, and says, 'Oh, there you are.'"
# Clarice |
"Nobody buys Clarice," says Mr. Varga. "They try her on, and they are so happy, and then I hear myself say that there is a flaw in the lining. There is no flaw in the lining."
> "Then keep her." | +5 | "One cannot," he says. "It is a shop." He looks at Clarice. She looks, as far as a coat can, back. "Could one?" | "She is not for sale," says Mr. Varga. There is a card on Clarice that says so. He has not sneezed all day. "I feel as though I had robbed myself. It is wonderful."
> "I will take her. I would be good to her." | +2 | He nearly says yes. "There is a flaw," says Mr. Varga, in agony, "in the lining." |
> "It is a dead animal, Mr. Varga." | -5 | He puts his hands over the place where her ears were. |
# The imitation |
He brings you two pieces of fur, and asks you to shut your eyes, and to say which is real. One of them is warm. The other one is warm too.
> "The left." | +2 | "That is the hearthrug," says Mr. Varga, "from the staff lavatory." He is not laughing at you. He is delighted for the hearthrug. |
> "Neither." | +5 | "How did you know?" he says. He looks round at the whole shop, at row after row of it. "You must not tell the ladies. I could not bear to do it to the animals. I have not had one in the place since I was apprenticed." | "You have kept it to yourself," says Mr. Varga, very low. "All of us are grateful. I speak for the entire rail."
> "Both. I am never wrong." | -1 | "No," says Mr. Varga, kindly. |

@ pumproom | The Pump Room | Herr Doktor Ottmar Klee | Doctor Klee | he | temper=warm off=5 kind=chemist soft=dear sore=heat
look: skin=fair age=worn build=heavy shape=wide eyes=calm brow=raised hair=quiff tint=steel beard=walrus mouth=smile specs=monocle coat=linen_white shirt=bow_red lapel=rose light=green
is: Prescribes the spring for everything, including thirst. Is a doctor of music.
hi: "You are pale! You are red! You are both! It is a classic case. Drink this!"
hi: "Two glasses before breakfast, and by lunchtime you will know where everything is."
hi: "Do not ask me what is in it. In 1960 somebody asked me what is in it. We had to shut for a month."
thanks: "To your health! In the literal sense! We have had no complaints from anyone who came back!"
thanks: He sings you the dose. It is in three-four time.
off: Doctor Klee is taking the waters, elsewhere. The attendant has the pump, and is drinking tea.
of -furrier: "He sneezes on my terrace! I told him that my spring would cure him. He says that it did something else. That is also the spring!"
of +gunroom: "The Baroness has sent me four husbands. Three left cured, and one left with the attendant."
# What is in the spring |
"I had it looked into," says Doctor Klee. "By a chemist, in secret. He sent me a letter. I have never opened it. It is on the piano." He pats his waistcoat. "Fifty years people have been getting well on it. Who am I, to go and read them a letter?"
> "Leave it on the piano." | +5 | "I play to it," says Doctor Klee. "Something cheerful, in a major key. In case." | "I opened it!" says Doctor Klee. "I was weak! It says, 'Water.' It says, 'Very good water.' I have wept on the chemist's neck!"
> "Open it. They have a right to know." | +1 | "You are an honest person," says Doctor Klee, sadly. "It is a condition. Drink this." |
> "Are you a real doctor?" | -2 | "Of the bassoon," says Doctor Klee, with his hand on his heart, "I am THE doctor." |
# Eleven glasses |
There is a very large man in a very small towel at the end of the terrace, and he has a glass in each hand. "He came for a week," says Doctor Klee. "He came in my father's time. He will not go home until he is better. There was never anything wrong with him."
> "Have you told him?" | +4 | "Every morning," says Doctor Klee. "He says, 'You see? It is working.'" | "He has gone home!" says Doctor Klee. "The large gentleman! He felt a little unwell, and he said that he did not want to give it to us."
> "What does he pay?" | +1 | Doctor Klee tells you. It is a very well-kept terrace. |
> "Then you are robbing him." | -3 | "With what?" says Doctor Klee. "Water?" It is not, perhaps, the defence that he thinks it is. |
BOOK;
