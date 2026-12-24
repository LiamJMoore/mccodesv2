<?php
/** The people behind the counters of the first five cities. The form is explained in engine/mods/Keepers.php. */
return <<<'BOOK'
@ allhours | All Hours Corner Shop | Mr. Sidney Pettifer | Mr. Pettifer | he | temper=warm off=0 kind=grocer soft=late sore=dear
look: skin=fair age=old build=heavy shape=round eyes=tired brow=soft hair=receding tint=white beard=none specs=half mouth=smile coat=cardigan_green shirt=tie_red air=tilt light=lamp
is: Has been open for thirty-one years without a break, and would like somebody to notice that he is asleep.
hi: "Come in, come in. I was not asleep. I was resting my eyes from the outside."
hi: "What time is it? No, do not tell me. It only upsets the milk."
hi: "Mind the step. There is no step. I like people to look down as they come in, it is more respectful."
thanks: He puts it in a bag, puts the bag in a bag, and gives you a third bag in case.
thanks: "Lovely. Shall I open that for you? No? People do say no."
off: His sister has the till. She has turned all the tins to face the front, and he will never find anything again.
of +lamb: "Miss Lamb sent me something to help me sleep. I have not dared. I might like it."
of -pike: "Mr. Pike bought my clock off me in a bad year, and now he tells me the time."
of kiosk: "She sells chocolates to people on platforms. That is not a shop. That is an ambush."
# The bell over the door | 
"I had a bell," says Mr. Pettifer. "It rang when they came in. Then I began to hear it when they did not. Now I have no bell, and I hear it all the same."
> "Did you hear it just now?" | +4 | "I did," he says. "But that was you. I think that was you." | "You asked me about the bell. I have thought about it since. It rang twice after you left."
> "Put the bell back. Then you will know." | +3 | He looks at you as if you had opened a window. "Then I would know," he says. | "I put the bell back, as you said. Now I know. It is worse."
> "You should see somebody about that." | -2 | "I see everybody," says Mr. Pettifer. "I am open all hours." |
# Tins with no labels |
There is a box on the counter, marked ANY TIN TWO CENTS. The labels came off in the flood. "One of them is peaches," he says. "It keeps people going."
> Shake one, and listen | +3 | "Everybody shakes," he says. "It all sounds like peaches." You put it back. It might have been. | "Somebody got the peaches. I will not say who. She cried."
> "How do you know that one is peaches?" | +2 | "Faith," says Mr. Pettifer, with some dignity. |
> "Two cents for dog food is dear." | -2 | "It was not dog food when it went into the flood," he says, and moves the box an inch away from you. |

@ pike | Pike and Daughter Pawnbrokers | Mr. Enoch Pike | Mr. Pike | he | temper=grand off=7 kind=pawn soft=purse sore=late
look: skin=rose age=worn build=broad shape=square eyes=hooded brow=raised hair=slick tint=steel beard=handlebar specs=monocle mouth=smirk coat=pin_black shirt=cravat_wine lapel=watch_chain air=chin light=blinds
is: Weighs everything he is handed, including remarks. The daughter went to run the docks, and he has not repainted the sign.
hi: "Buying? How refreshing. Most people only visit me on the way down."
hi: "Everything here has a past. I would thank you not to ask it."
hi: "My daughter would have served you faster. My daughter is in shipping."
thanks: He wraps it in last year's newspaper, on the page that says who lost it.
thanks: "A bargain. I know, because it hurt me. Did you see it hurt me?"
off: The sign in the door says IN CHURCH. The boy minding the counter says that it is the one with the greyhounds.
of -lamb: "She has a pair of scales that are mine. She calls it borrowing. I know about borrowing. I have a shop full of it."
of allhours: "Pettifer sold me his clock. Every day at noon he walks past, slowly, and I pretend that it is slow."
# And Daughter |
"Lorna runs Harbour Yard now," says Mr. Pike. "Four hundred men, and they all do as she tells them. I taught her that. I taught her to look at a man as if he was already on the shelf."
> "You must be proud." | +5 | "I had her valued," he says. "Not for sale." He polishes something that was clean. | "I told Lorna what you said, that I must be proud. She wants to know what you are after."
> "When does the sign come down?" | -3 | "It is a good sign," says Mr. Pike. "It is only that half of it is at work." |
> "Does she ever come in?" | +3 | "On Sundays," he says. "She brings a pie, and leaves with a better price than she came for." |
# Somebody else's ring |
A ring lies on the green cloth. The writing inside it says FOREVER, E. "Nine times I have sold that," says Mr. Pike. "It always comes home. I am beginning to think E. is me."
> "Perhaps it should stay, then." | +4 | He puts it on his little finger, to see, and does not take it off while you are there. | He still has the ring on. When he sees you looking he puts the hand in his pocket.
> "What would you want for it?" | +2 | "From you? Nothing. I should only have to give it back." It is the kindest thing you have been told in a pawnshop. |
> "You could melt it." | -4 | Mr. Pike covers the ring with his hand, as if it might have heard. |

@ lamb | Lamb the Chemist | Miss Constance Lamb | Miss Lamb | she | temper=sharp off=3 kind=chemist soft=weather sore=purse
look: skin=porcelain age=worn build=slim shape=long eyes=narrow brow=thin hair=bun tint=steel specs=round mouth=thin paint=none coat=blouse_white shirt= neck=locket air=level light=paper
is: Knows what is wrong with everybody in the street, and has it in alphabetical order.
hi: "Name? No. I know your name. I meant the name of whatever that is on your sleeve."
hi: "Do not lean. People lean, and then they tell me things."
hi: "If it is a cough, it is that one. If it is for somebody else, it is still that one."
thanks: "One before meals. If there are no meals, that would be what is wrong with you."
thanks: She writes it in the book. You see your own name on the page. There is a good deal under it.
off: It is Miss Lamb's half day. A student has the counter, and is reading the backs of the bottles with real interest.
of -pike: "Enoch Pike gave me those scales. There was a moonlit night, and a pier. Now he says it was a loan. You may tell him that I have weighed the matter."
of +allhours: "I sent Pettifer a sleeping draught. He has it on a shelf, with the price on it."
# The answers |
"I ask no questions," says Miss Lamb. "I write down the answers. Would you like to hear yours?" She has turned the ledger round, and has a finger on the line.
> "Read it to me." | +4 | "Sleeps badly. Pays promptly. Says it is for a friend." She closes it. "It is a better entry than most." | "I have added to your entry. It is one word, and you may be pleased with it."
> "I would sooner not know." | +3 | "Very wise," she says. "I have written that down." |
> "Who else can read that?" | -2 | "Anybody who can read," she says. "In this street you are quite safe." |
# A bottle marked Do Not |
There is a small blue bottle on the top shelf, and all that the label says is DO NOT. "My father wrote it," says Miss Lamb. "He was about to finish, and then he looked surprised."
> "What do you think it was going to say?" | +4 | "Knowing him? Dust." She nearly smiles. The bottle has not been dusted. | "I dusted the blue bottle, after what you said. Nothing happened. I was a little disappointed."
> "Shall I open it?" | -3 | "There is always one," she says, and moves the ladder. |
> "I am sorry about your father." | +2 | "Oh, he is quite well," she says. "He is in Skerrin. He only looked surprised." |

@ kiosk | Station Arcade Kiosk | Dolores Finch | Dolores | she | temper=warm off=2 kind=flowers soft=sold sore=late
look: skin=honey age=grown build=even shape=heart eyes=wide brow=arched hair=waves tint=auburn paint=red mouth=smile coat=dress_dots ears=hoops_gold lapel=carnation light=window
is: Sells something to hold to people who are meeting trains. Can tell from your shoes whether they are coming.
hi: "Is it the ten past? They will want flowers for the ten past. It is always late, and somebody is always sorry."
hi: "First time meeting them, or last? I only ask because of the ribbon."
hi: "You have the look of somebody with nobody on the train. Have a sniff of that, it is free."
thanks: She ties a bow, frowns at it, and ties a better one. "They will not notice. You will."
thanks: "If they do not come, bring it back and we will eat the chocolates."
off: The kiosk is minded by a porter with enormous hands. He is holding a carnation as though it were a bird.
of allhours: "Mr. Pettifer? He has never met a train in his life. I took him a carnation once. He put it in the fridge."
of pike: "He buys a rose here, every spring. One. He says it is for the shop."
# Platform four |
"See him?" says Dolores. There is a man at the end of platform four, in a good coat. "Every Thursday since I have had this kiosk. I have never seen her. He buys two teas."
> "What does he do with the other one?" | +4 | "He holds it," she says, "until it is cold. Then he says goodnight to me, and he goes home. I put extra sugar in it." | "The man on platform four had only the one tea on Thursday. She was carrying the other. I shouted. The whole platform turned round."
> "Perhaps you should have a word with him." | +2 | "And say what?" says Dolores. "That is the trouble with Thursdays." |
> "He is a policeman, watching the kiosk." | +1 | She looks at the coat. She looks at the shoes. "Oh, you have spoiled that," she says. |
# The bear |
There is a bear on the top shelf with one ear and a price that has been changed four times, always downward. "People pick him up," says Dolores, "and put him down again. I turn him to the wall when it is busy. So that he does not see."
> Say good evening to the bear | +5 | "There," says Dolores. She is not talking to you. | "He has been asking after you," says Dolores. She means the bear.
> "What happened to the ear?" | +2 | "A little girl on the nine fifteen," she says. "She needed it more than he did." |
> "Put him in the bin and sell the space." | -5 | Dolores covers his ear. |

@ chandler | The Chandlery | Barnabas Quoin | Quoin | he | temper=gruff off=1 kind=sea soft=quiet sore=weather
look: skin=copper age=worn build=broad shape=square eyes=narrow brow=heavy hair=shag tint=dark beard=full mouth=level coat=roll_cream hat=captain smoke=pipe light=harbour
is: Sells rope by the fathom, and conversation by the inch. The back room is not mentioned, at some length.
hi: "Rope?"
hi: "You are dripping on the oilskins. They can take it. I am not sure that I can."
hi: "If you want the back room there is no back room. If you want rope, it is in the back room."
thanks: He ties the parcel with a knot that you will have to cut, and that he will hear about.
thanks: "It will outlast you," he says. It is what he says to everybody. It is on the bill.
off: Quoin is out in his boat, not catching anything. A cousin has the counter, and does not know what any of it is for.
of -shed: "Rope that has been round something is not rope. It is evidence. Ask him what it was round."
of +oysters: "Bessie knows her tides. That is all I will say, and it is more than I say of most."
# Knots |
Quoin has a length of cord in his hands, and does not look at it. It is a knot, and then it is not. "Name one," he says. It is possible that this is a conversation.
> "A bowline." | +4 | It is a bowline before you have finished the word. He hands it to you. You have the feeling of having been given a medal. | "Still got that bowline?" he says. "Good. Most people undo them."
> "A granny." | +2 | "Get out," says Quoin, and there is a movement in the beard. |
> "Do you know any other games?" | -2 | The cord goes back in the drawer. So, in a manner of speaking, does Quoin. |
# The back room |
The door behind the counter is open by the width of a hand. There is a light on, and somebody in there is singing, quite well.
> Look at the rope instead | +4 | "Good eyes," says Quoin. "Know where to put them." He gives you a foot more than you asked for. | "She has gone," he says, and nods at the back room. "Got over the border on Tuesday. You never heard any singing. It was good, though."
> "Who is that?" | -3 | "Rope," says Quoin. |
> "She is a little flat on the high notes." | +2 | There is a pause in the singing. "She heard that," says Quoin. He seems to be enjoying himself. |

@ oysters | Oyster Stall on the Quay | Bessie Marl | Bessie | she | temper=warm off=4 kind=food soft=weather sore=quiet
look: skin=rose age=grown build=heavy shape=round eyes=calm brow=straight hair=rolls tint=copper mark=freckles mouth=smile coat=work_blue hat=scarf_red ears=hoops_plain light=dawn
is: Opens forty dozen a day with a short knife, and has never cut herself, or a long story short.
hi: "Fresh today, my love. Yes, today. I will have you know that I was up before they were."
hi: "Do not smell it. Would you like it if it smelled you?"
hi: "Six and a slice of lemon, and tell me who upset you."
thanks: "Straight back, no chewing, and think of somebody you like."
thanks: She adds one for the road. It looks at the road.
off: Bessie is at the baths. Her nephew is opening oysters with a hammer.
of +chandler: "Quoin comes by at six every morning, has one oyster, and says 'Rope.' I think he means 'thank you'."
of mission: "That nice brother at the mission has never once bought an oyster. He says he has met too many people who had."
# A pearl |
"Eleven years," says Bessie, "and I have found one pearl. Do you want to see it?" It is the size of a full stop.
> "That is the best full stop I have seen." | +5 | She laughs so loudly that a gull gets up off the roof. She has it set in the handle of the knife. | "I have told everybody about the full stop," says Bessie. "I have told people who were only passing."
> "What is it worth?" | -1 | "It is worth eleven years," she says. "What have you got?" |
> "Did you sell the oyster?" | +3 | "I had it stuffed," says Bessie. It takes you a moment. She has all day. |
# Which today |
A man in a pale face goes by, holding on to the wall. Bessie watches him with interest. "He had a dozen," she says. "He asked if they were today's. I said yes, and he never asked which."
> "Which?" | +4 | "Yours are this one," she says. "I would not do that to you. You asked." | "You are the one who asks which," says Bessie. "I keep the good ones on this side for you."
> "That is a crime." | -3 | "It is an oyster," says Bessie. "It is a risk you put in your mouth. I should not have to explain that to you, of all people." |
> Go after him with a glass of water | +5 | He says that you are an angel. He is a strange colour. "Soft," says Bessie, when you come back, and gives you a chair. | "That man came back," says Bessie. "He wanted to know who you were. I told him that you were nobody, so as to be on the safe side."

@ mission | Seamens Mission Dispensary | Brother Anselm Crook | Brother Crook | he | temper=dry off=7 kind=chemist soft=heat sore=late
look: skin=umber age=old build=slim shape=long eyes=calm brow=soft hair=bald beard=chinstrap tint=white specs=half mouth=level coat=cassock_coat light=moon
is: Patches sailors for nothing and other people for something. Spent nine years at sea, and has given up everything but the language.
hi: "Come in. Sit. If you bleed on the bench, it is the third plank along that we keep for it."
hi: "Have you been fighting, or have you been to a wedding?"
hi: "There is soup, and there is a sermon. The soup is shorter."
thanks: "Go in peace. Failing that, go in by the side door next time."
thanks: He ties it off with a sailor's knot, and a word that he takes back at once.
off: Brother Crook does not trade on a Sunday. The cook does, and has washed one of his hands.
of shed: "He brought me a crate of bandages, and would not say where he got them. I said a prayer over it, and then I counted it."
of oysters: "Mrs. Marl and I have an understanding. She sends them to me, and I send them home."
# A word he used to know |
He has shut his thumb in the drawer. He stands quite still, with his eyes closed, and his lips move. It takes some time.
> "What did you say?" | +3 | "'Bless this drawer,'" says Brother Crook. "In Portuguese." You have been to sea with Portuguese. It was not that. |
> Say it for him | +5 | You say it, loudly, on his behalf. Somebody in the ward says it back. "Thank you," says Brother Crook. "I feel a good deal better, and I have done nothing wrong." | "I shut the other thumb in it," says Brother Crook, "and I thought of you."
> "Nine years at sea, and that is all?" | +2 | He looks at the ceiling, asks its pardon, and adds one. It is remarkable. You write it down later. |
# The bed by the door |
"We had a boy in that bed," says Brother Crook. "Nobody's name on him. He had a ticket for a boat that was sunk before he was born. He went out for a smoke, and left the ticket."
> "What did you do with it?" | +4 | "It is in the good book," he says, "at Jonah. I did not know what else you would do with it." | "I looked in at Jonah, after you had asked. The ticket has been punched."
> "Somebody was having you on." | +1 | "That is a comfort," says Brother Crook. "I shall think of it at night. It has not been working, but I shall think of it." |
> "What would you want for the ticket?" | -3 | "Something you are not carrying," he says, and gets on with the bandages. |

@ shed | Bonded Salvage Shed | Terence Mudd | Mudd | he | temper=shy off=5 kind=sea soft=quiet sore=heat
look: skin=sand age=young build=slim shape=oval eyes=wide brow=raised hair=fringe tint=brown mouth=level nose=button coat=oilskin hat=watch_navy light=rain
is: Keeps what the sea and the customs have finished with. Starts at noises, some of which are him.
hi: "Oh. Hello. It is all paid for. Not by me. Hello."
hi: "Could you, sorry, could you not stand there? It is only that it has started again. The ticking."
hi: "I have put prices on most things. Some of them would not hold still."
thanks: "Thank you. If anybody asks, you found it. I mean, you did. Here."
thanks: He wraps it, unwraps it to be sure that it is what it is, and wraps it again.
off: Mudd has gone to have his nerves looked at. The customs dog is behind the counter. It cannot make change.
of -chandler: "Mr. Quoin says my rope has a past. Everything has. I have never said a word about his back room. Oh. I have now."
of +mission: "Brother Crook never asks. He just looks at you until you have told him."
# The crate that ticks |
"It is not a bomb," says Mudd. "I had the bomb man in. He listened to it, and he said it was not a bomb, and then he left without his hat."
> Put your ear to it | +4 | It ticks. Then it stops, as though somebody inside had put an ear to you. "It does that," says Mudd. He is delighted to have a witness. | "It ticked eleven times after you had gone," says Mudd. "I think it liked you."
> "Have you tried opening it?" | +2 | "It says DO NOT," he says. "In nine languages. One of them is not a language." |
> "Boo." | -4 | When he has come down off the shelf he is very polite about it. |
# Unclaimed |
There is a wooden leg on the counter with a luggage label. The label says WILL CALL. "Four years," says Mudd. "I keep thinking, how is he managing?"
> "Perhaps he found a better one." | +5 | Mudd thinks about that, and his shoulders come down by an inch. "That would be nice," he says. | "He came," says Mudd. "For the leg. He had a better one. He only wanted to see that it was all right. You said."
> "Perhaps he is hopping mad." | +2 | It takes him a while. Then he has to go into the back. You hear him telling the crate. |
> "How much for the leg?" | -2 | "It is not mine to sell," says Mudd. In a shed made entirely of such things, it seems to matter to him. |

@ hallam | Hallam and Sons Gunsmiths | Mr. Aurelius Hallam | Mr. Hallam | he | temper=grand off=1 kind=guns soft=regular sore=sold
look: skin=fair age=old build=even shape=long eyes=calm brow=thin hair=side tint=white beard=pencil specs=none mouth=thin coat=vest_black shirt=bow_black lapel=watch_chain light=green
is: By appointment, to somebody. There are no sons. He thought that it would sound more settled.
hi: "Good day. One does not touch. One is shown."
hi: "You will find that we do not say 'gun'. We say 'the piece'. Gunmen say 'gun'."
hi: "My sons are out." He does not look at you as he says it.
thanks: He puts it into its case as if it were a child, and shuts the lid as if it had been a noisy one.
thanks: "It has never been fired in anger. It has been fired in some irritation."
off: Mr. Hallam is at his club. A very old assistant is asleep behind the counter with his finger on the bell.
of -orsini: "That family has had our cup since the spring. It is quite impossible. One does so hope that they are eating properly."
of vesperhost: "He keeps me the table by the wall. From it one can see who is no longer coming."
# The appointment |
"By appointment," you read, on the glass, "to His..." and there the gold leaf has come away. "It was a small country," says Mr. Hallam. "There was a morning when it was not there."
> "But the appointment stands." | +5 | "Exactly," says Mr. Hallam. He breathes on the glass, and polishes the H. "Exactly so." | "I repeated your remark at the club," he says. "'The appointment stands.' It was thought to be rather good. I may have implied that it was mine."
> "Which country?" | +2 | He tells you. You have never heard of it. "No," he says. "That is how thorough they were." |
> "So it does not mean anything." | -4 | "It means that one is still here," says Mr. Hallam, "and that they are not." |
# And Sons |
You see that there is a second bench, and a third, each with an apron, and that nobody has ever worn the aprons.
> Say nothing about it | +4 | He sees you not saying it. He brings out the good cloth, for the piece, and turns up the lamp. | "I have taken on a boy," says Mr. Hallam. "Tuesdays. He is quite hopeless. The apron fits."
> "You could take on a boy." | +4 | "One has thought of it," says Mr. Hallam. "He would have to be hopeless. I should not like to be hurried." | "I took your advice," he says. "The boy has broken two springs and a window. I have not been so happy since the war."
> "What are their names?" | -1 | "Aurelius," he says, after a time, "and Aurelius." |

@ orsini | Madame Orsini Tailoring | Madame Lucrezia Orsini | Madame Orsini | she | temper=grand off=4 kind=tailor soft=another sore=purse
look: skin=olive age=worn build=broad shape=wide eyes=almond brow=arched hair=rolls tint=jet paint=full mark=spot mouth=down coat=dress_wine neck=pearls ears=drops_ruby light=neon
is: Can tell what you are carrying by how your jacket falls, and has been polite about it only twice.
hi: "No. No. Turn round. No. Who did this to you?"
hi: "You have a revolver on the left and grief on the right. I can hide one of them."
hi: "Come into the light. Ah. Come out of the light."
thanks: "Wear it as if it were stolen. It should be a little ahead of you as you walk in."
thanks: She takes one thread off your shoulder, and lets it fall. You feel that you have been knighted.
off: Madame has gone to a wedding, to disapprove of it. The cutter is in charge, and speaks only with pins in his mouth.
of -hallam: "The old goat has stolen our cup again. Every night I leave the window open, in case he should catch cold in the getting of it."
of +vesperhost: "He is the only man in this city who can fold a napkin. If he were taller I would have married him."
# The measuring |
The tape goes round your chest and stops. "Here," says Madame Orsini, "somebody shot you. Do not tell me who. The shoulder tells me. He was left-handed, and he was sorry."
> "He was not sorry." | +3 | "They never know it at the time," she says. She writes it down, with the inches. |
> "How can a shoulder tell you that?" | +4 | "Forty years I have been putting coats on liars," says Madame. "The mouth, it learns. The shoulder is a peasant. It says what it sees." | "The shoulder is better," she says, before you have shut the door. "You have forgiven somebody. Do not make a habit of it."
> "It was a bicycle." | +1 | "Then the bicycle was left-handed," says Madame Orsini. |
# A coat for a dead man |
There is a coat on the stand, black, half made. It is beautiful. "He was shot on Tuesday," says Madame. "The fitting was on Wednesday. He was always early."
> "Finish it anyway." | +5 | She looks at you for the length of a cigarette. "Yes," she says. "He has nothing else to wear." | "I finished the coat," says Madame. "They buried him in it. Three people asked who his tailor was. One of them was the widow."
> "Would it fit me?" | -4 | "It would fit you on a Wednesday," says Madame Orsini, and there is ice on it. |
> "Who was he?" | +1 | "A forty-two long," she says, and crosses herself. |

@ vesperhost | Cafe Vesper | Florian Teck | Florian | he | temper=dry off=2 kind=food soft=late sore=fresh
look: skin=porcelain age=grown build=slim shape=sharp eyes=hooded brow=arched hair=slick tint=jet beard=pencil mouth=smirk coat=vest_black shirt=bow_black air=chin light=smoke
is: Brings you what you ought to have ordered. Has not been wrong yet, and it has not made him popular.
hi: "The table by the window is taken. Not by anybody. It is taken."
hi: "You will want the small one. You will think that you want the large one. That was last week."
hi: "Coffee. Then you may tell me that you wanted tea."
thanks: He sets it down in the one place where you will not knock it over. You knock it over later, elsewhere.
thanks: "I have put it on the slate as something else. You would be surprised what you had."
off: Florian is at the pictures. He goes to see how the waiters are done. A girl with a tray is doing her best, and it is plenty.
of +orsini: "Madame drinks it black, standing up, and looks at everyone's lapels. Business is better when she has left."
of -books: "Miss Penhallow has been nursing one cup since eleven. I have begun to charge it rent."
# Long conversations |
"That couple," says Florian, "came in in February. I do not say that they come in every day since February. I say that they came in." You look. There is a little dust.
> "Have they ordered?" | +4 | "They are still looking at the menu," says Florian. "It is the old menu. I have not the heart." | "They ordered," says Florian. "Two coffees. After all that. He did not even like it."
> "What are they talking about?" | +3 | "Whether to come in," he says. |
> "Throw them out. It is a business." | -3 | "It is a cafe," says Florian. "You are thinking of a business." |
# What you ought to have had |
He has put a plate in front of you. You did not ask for it. It is a kind of cake that you have not had since you were nine. "I may be wrong," says Florian. He does not look as though he may be wrong.
> Eat it, and say nothing | +5 | You finish it. It takes longer than a cake should. When you look up he has gone, and there is a clean handkerchief beside the plate. | There is a piece of that cake under a glass, with your initials on the card. Florian sees you see it. "It was going stale," he says.
> "How did you know?" | +3 | "You read the whole menu, and you went back to one line," says Florian. "Everybody has a line." |
> "I did not order this." | -2 | "No," says Florian, and takes it to somebody who has not, either. |

@ books | Penhallow Rare Books | Miss Orla Penhallow | Miss Penhallow | she | temper=shy off=6 kind=books soft=quiet sore=dear
look: skin=ebony age=grown build=slim shape=oval eyes=wide brow=soft hair=bun tint=jet specs=round mouth=full coat=cardigan_green neck=choker_black air=low light=lamp
is: Sells books, reluctantly, and one at a time, after a short interview.
hi: Somebody coughs, behind Volume Nine. It is a cough that means good morning.
hi: "Were you looking for something? Oh. Well, I hope that you do not find it. I am very fond of it."
hi: "Sorry. I was at a good part. They are about to be so unhappy."
thanks: She holds on to it for a moment after you have taken it. Then she lets go, a finger at a time.
thanks: "Clean hands. Not in the bath. And do not tell me how it ends."
off: She is at an auction, with a hat pulled down, buying back a book that she sold on Monday.
of vesperhost: "Florian lets me read there. He thinks I have not seen the bill. I am using it as a bookmark."
of +hallam: "Mr. Hallam comes in for books about boys. How to teach them. How to talk to them. I have not said anything."
# The bell |
"There was a bell," says Miss Penhallow. "Somebody offered me a good price for it. It was the only thing that I have ever wanted to sell." She looks round. "And I miss it dreadfully."
> Cough, on your way out | +5 | You cough at the door, properly, with a ring to it. Behind you there is a small, astonished laugh. | "You did the bell," says Miss Penhallow. "Last time. I have told everybody. I have told both of them."
> "Buy another bell." | +1 | "It would not be the same person," she says. |
> "How do you know when you are being robbed?" | -2 | "They cough as well," says Miss Penhallow. "It is a very polite street." |
# Written in the margin |
She shows you a page. Somebody has written in the margin, in brown ink: 'He is lying. Do not turn over.' "I have not turned over," says Miss Penhallow. "It has been since April."
> Turn over for her | +4 | You turn it. On the other side the same hand has written: 'I told you.' She has to sit down. She has not looked so well in months. | "I have written to them," she says. "The person in the margin. I put it in the margin. There was an answer."
> "Then do not." | +4 | "No," she says, gratefully. She shuts it with a strip of paper in the place, on which it says APRIL. |
> "Vandals. That will have halved the price." | -4 | "It is the best thing in the book," she says, more loudly than either of you had expected. |

@ canteen | Works Canteen | Gladys Thrupp | Gladys | she | temper=gruff off=7 kind=food soft=purse sore=quiet
look: skin=fair age=worn build=heavy shape=wide eyes=narrow brow=straight hair=rolls tint=brown mouth=down coat=work_ash hat=scarf_red light=dawn
is: Serves nine hundred dinners a day with one ladle, and an expression that keeps the queue straight.
hi: "Plate. Not that plate. You have not earned that plate."
hi: "It is brown. Yesterday it was brown, and you ate it. Do not start."
hi: "Move along. You are holding up nine hundred men and a pudding."
thanks: She gives you the corner piece. She does not say so. It would be all round the works.
thanks: "Eat it while it is hot. When it is cold you can see what it is."
off: Gladys is at chapel, singing louder than God. A boy has the ladle, and it is a riot. It is nearly a riot.
of +irons: "He mended my range with a bit of a tram. It has had one long run to the terminus every night since."
of -gymstores: "Broth, she gives them. Broth! She has lads coming in here crying."
# Brown |
"There was a man from the Ministry," says Gladys. "With a little spoon. He wanted to know what was in it. I said, how long have you got? He said, the doctor gives me six months. I said, not for you it hasn't."
> "What is in it?" | +2 | "Dinner," says Gladys. There is a silence in the queue, for the brave. |
> "What did he write in his report?" | +4 | "'Seconds'," says Gladys. She has it framed. It is over the urn. | "He is back," says Gladys. "The spoon man. Six months and a week, and he has brought his own plate."
> "You could put a carrot in it." | -3 | "I could put you in it," says Gladys, and gives it a stir. |
# Tick |
There is a list on the wall. It is headed OWES, and it is long, and every name on it has been crossed out in the same pencil. "They never paid," she says. "I got tired of looking at it."
> "That is a lot of dinners." | +4 | "It was a long strike," says Gladys. "You cannot hold a placard on nothing. Say a word about it and I will deny you pudding." | "Somebody has been and paid off the whole list," says Gladys. "I had already crossed them out. I had to write them all in again, to give it back."
> Put something in the tin, quietly | +5 | She does not turn round. "I heard that," says Gladys. You get the corner piece. |
> "Is that good business?" | -3 | "No," says Gladys. "Next." |

@ irons | Ironmongers Row | Hector Bellows | Hector | he | temper=warm off=3 kind=iron soft=another sore=heat
look: skin=walnut age=worn build=heavy shape=square eyes=calm brow=heavy hair=shaved tint=jet beard=walrus mouth=smile coat=work_blue shirt=collarless light=window
is: Has two of everything, and can tell you where the other one went.
hi: "Now then. What is it that has broken, and did you hit it before or after?"
hi: "You want a left-handed one. Don't tell me. It's how you came through the door."
hi: "I have not got one. I have got two. What do you want it for? I don't mind, I just like to picture it."
thanks: "Oil it. Love it. If it squeaks, it's lonely."
thanks: He drops it on the floor to show you. The floor comes off worst. The floor has come off worst for years.
off: Hector is under somebody's sink, for a friend. His wife has the shop. She knows more, and says less.
of -nightshift: "He had my best chuck off me at Easter. For the weekend, he said. He did not say which weekend."
of +canteen: "Gladys's range? A bit of the number nine tram. It still stops if you ring a bell at it."
# The second one |
"People ask me why two," says Hector. "My dad had the one of everything. One hammer. And one night he lent it out." He looks at the pair of hammers over the door. "He never got over it."
> "Who did he lend it to?" | +4 | "My mother's fellow," says Hector. He takes down one of the hammers and looks at the maker's name. "Good hammer, too." | "Do you know what turned up?" says Hector. "Dad's hammer. In a sale. I bought it. I have three hammers now, and I don't know what to do."
> "Then you should charge double." | +1 | He laughs, kindly, as you would at a dog in a hat. |
> "Can I borrow a hammer?" | +3 | There is a dreadful pause. Then he hands it to you, with both hands, and he watches you as far as the corner. You bring it back. You would not dare not to. | "You brought it back," says Hector. He has told the story to everybody. In the story you are taller.
# It has an edge |
He is putting an edge on something, a stroke at a time, and he has stopped talking. That does not happen. "Listen," he says. The stone goes along the steel, and it sings, very quietly, one long note.
> Listen | +4 | You listen. After a while you find that you have not thought about anything for some time. "That's it," says Hector. "That's sharp, that is." | "You're the one who listens," says Hector. "I've a cleaver here in B flat."
> "What is it for?" | +1 | "Hedges," says Hector, looking at the thing, which is four feet long. "I expect it's hedges." |
> "You missed a bit." | -2 | He did. He is much hurt. |

@ nightshift | The Night Shift | Mr. Ivo Sallis | Sallis | he | temper=dry off=4 kind=guns soft=heat sore=regular
look: skin=honey age=grown build=slim shape=long eyes=tired brow=straight hair=crop tint=dark beard=stubble specs=square mouth=level coat=braces shirt=collarless light=blinds
is: Works the lathe from ten until four. Has never given a receipt, a surname, or a straight answer.
hi: "You did not knock. You did, I know. I am telling you what I will say if they ask."
hi: "Shut the door. The light gets out, and tells people."
hi: "There is no shop here. How may I help you?"
thanks: He rubs off the last thing that might be a number. "Happy birthday," he says. "That is all this is."
thanks: "If it jams, you did not get it here. If it does not, you did not get it here."
off: The lathe is running, but the man at it is somebody else. He says that his name is also Sallis. He says it too soon.
of -irons: "He wants his chuck. I have made him a new one, and it is better than the old one. He will not take it. He wants the one that his father cursed at."
of gymstores: "She stocks mouthguards. I have thought about that. We are in the same trade, at different ends."
# No receipts |
"A man came for a receipt," says Sallis. "I gave him one. I wrote down the date, and his name, and what he had bought. I held it up so that he could read it." He turns off the lathe. "Then I asked him if he still wanted it."
> "Did he?" | +4 | "He ate it," says Sallis. "I had not asked him to do that." | "The one who ate the receipt was in again," says Sallis. "He has asked for a menu."
> "Can I have a receipt?" | +2 | Something happens at the corner of his mouth. It may be the first of the year. "Salt?" he says. |
> "You ought to keep proper books." | -3 | "I will put that in my proper book," says Sallis. The lathe starts again. |
# Ten until four |
"What do you do in the daytime?" It seems a natural question. Sallis lines something up against the lamp, and shuts one eye. "I teach," he says.
> "What do you teach?" | +3 | "Infants," says Sallis. "They are more dangerous than you, and I count them out and I count them in." | "I told the infants about you," says Sallis. "Not the details. They have drawn you. You have eleven fingers."
> Wait for the joke | +4 | You wait. There is chalk on his sleeve, and a paper star. You decide not to have seen it. He sees you decide. |
> "Nobody would let you near a school." | -3 | "No," says Sallis, very evenly. "Imagine that." |

@ gymstores | Institute Gymnasium Stores | Miss Hilda Broadbent | Miss Broadbent | she | temper=sharp off=1 kind=gym soft=regular sore=late
look: skin=sand age=grown build=broad shape=square eyes=calm brow=straight hair=braid tint=blond mouth=level mark=freckles coat=roll_cream air=chin light=window
is: Hands out dumb-bells and advice. The advice is heavier.
hi: "Shoulders. No, yours. Thank you. Now, what do you want?"
hi: "You took the stairs in one breath. I heard. We'll say no more about it."
hi: "Knees. I say it to everybody, and they all look down as if they had been left."
thanks: "Ten in the morning and ten at night. Lift it, I mean. I have had people put it next to the bed."
thanks: She lets you carry it yourself. She is watching how you do it.
off: Miss Broadbent has swum to somewhere. The caretaker is minding the stores, and is sitting on the medicine ball.
of -canteen: "That woman puts dripping on the bread and then puts bread on the dripping. I have to undo it, a lad at a time."
of nightshift: "He came in for a splint, once. He did it up himself, one-handed. I've never asked, and I've never forgotten it."
# The Foundry pays |
"It is the owners who pay for all this," says Miss Broadbent. "A tired man does not organise. That's what they think." She hangs up the skipping ropes. "So I teach them to breathe, and to stand up straight, and to do things together, on a count."
> "On a count of what?" | +5 | "One, two," says Miss Broadbent, "and out." She lets that lie there. Something falls into place in your head, with a small clang. | "They did it," says Miss Broadbent. "The whole of the number two shed. One, two. You should have seen the manager's face. Lovely posture, all of them."
> "Do the owners know?" | +3 | "They gave me a cup," she says. "For fitness." |
> "It would be easier to let them be tired." | -4 | "Yes," she says. "That's what it is for." |
# Hit the bag |
"You hit that bag as though it owed you something," she says. "What does it owe you?"
> "An apology." | +4 | "You won't get it out of a bag," says Miss Broadbent. But she holds it steady for you, for another ten minutes. | "Did you ever get that apology?" says Miss Broadbent. "No? Then keep the elbow in."
> "Four hundred dollars." | +2 | She looks at the bag with new respect. |
> "I was only passing the time." | -1 | "It passes without that," she says. |

@ fields | Field Sports of Highmere | The Hon. Peregrine Slaughter | Slaughter | he | temper=grand off=5 kind=guns soft=sold sore=fresh
look: skin=rose age=worn build=even shape=long eyes=hooded brow=raised hair=side tint=honey beard=moustache mouth=smirk specs=monocle coat=coat_heather shirt=tie_green hat=cap_tweed light=dawn
is: Has shot at most things, from a distance, and has written to several of them to apologise.
hi: "Good morning. Are you a gun, or a beater? One can usually tell by the ears."
hi: "Do come in. Wipe your feet. That is a rug, and that is Colonel Fenner."
hi: "Have we met? I did not hit you, did I?"
thanks: "Splendid. The bird goes up, you go bang, and the bird goes on to a full and happy life. That is the sport of it."
thanks: "Do bring it back if it kicks. I once had one that bit."
off: Slaughter is on the moor, missing things. The gamekeeper has the counter, and will not say what he thinks.
of +hampers: "Ravensworth sends me up a hamper for the shoot. We have not needed to hit anything since March."
of -ames: "Ames took four pellets out of me and gave them back in a jar. With a label. It said 'Own goal'."
# The one that got away |
There is an empty space on the wall, with a brass plate under it. THE HIGHMERE STAG, it says, and then there is a date, and then it says SO CLOSE.
> "What happened?" | +3 | "It looked at me," says Slaughter. "I looked at it. I thought, I know that expression. That is how I looked at my father. So I shot a tree." |
> "It is the best thing on the wall." | +5 | "Is it not?" says Slaughter. "Everybody asks who shot the others." | "He was at the window," says Slaughter. "The stag. This morning. I showed him the plate. I think that he was touched."
> "So you missed." | -2 | "One does not say 'missed'," says Slaughter. "One says 'was outvoted'." |
# Colonel Fenner |
"It is not really the Colonel," says Slaughter, of the rug. "It is a bear. But it has his eyes, and he left us the same week, and one does get fond of a conversation."
> "Good morning, Colonel." | +5 | "He likes you," says Slaughter, after giving it time. "He did not care for the last one at all." | "The Colonel has been asking when you would be in," says Slaughter. "He says that you are the only one who wipes your feet."
> "What do you talk about?" | +3 | "The regiment," says Slaughter. "He is very sound on the regiment." |
> Tread on it | -4 | Slaughter shuts his eyes. "At ease, sir," he says, softly, to the floor. |

@ ames | Doctor Ames, by Referral | Doctor Leopold Ames | Doctor Ames | he | temper=dry off=6 kind=chemist soft=heat sore=weather
look: skin=amber age=worn build=slim shape=sharp eyes=tired brow=straight hair=receding tint=steel beard=goatee specs=half mouth=thin coat=suit_grey shirt=tie_black air=low light=green
is: Discretion itself. He has forgotten more names than you will ever use.
hi: "I have never seen you before. How is the leg?"
hi: "Who referred you? Do not say it. Think it. Quite so."
hi: "Do sit down. Not there. That is where the last one is still sitting."
thanks: "Twice a day, and once if you are being followed."
thanks: He washes his hands before you have paid, and again after.
off: Doctor Ames is walking up a hill, on his own advice. The nurse is in. She is better at it than he is, and the bill says so.
of -hampers: "Ravensworth sends every one of my patients a basket, with a ribbon. Then they come back, with gout. With a ribbon."
of fields: "I have taken eleven pieces of lead out of that man. All of them were his."
# A very clean table |
"I had a patient," says Doctor Ames, "who gave a false name. Naturally. They all do. He gave mine." He dries a glass. "So for a month I treated Doctor Ames. He was most ungrateful. I am told that I died."
> "Were you missed?" | +5 | "There was a wreath," says the doctor. "It was from the bank." He seems to have taken it well. | "I have had another letter for the late Doctor Ames," he says. "He is popular. I have decided to let him have the bills."
> "Did he pay?" | +2 | "He left me everything," says Doctor Ames. "It was mine already, but one appreciates the thought." |
> "What was his real name?" | -3 | "What is yours?" says the doctor, looking interested. |
# One honest conversation |
"I prescribe it," says Doctor Ames. "One honest conversation, daily. You would be amazed at how few can keep it down." He looks at the clock. "You have four minutes."
> Tell him something true | +5 | It takes you three. He does not write it down. "Good," he says. "The same again tomorrow, with somebody else." | "You look better," says Doctor Ames. "It was the four minutes. It is nearly always the four minutes."
> "You first." | +4 | He takes off his glasses. "I faint," he says, "at blood. I have done it eleven hundred times. They think that I am kneeling to see better." |
> "I am fine." | -1 | "That will be the four hundredth this week," he says. "It is going round." |

@ hampers | Ravensworth Fine Foods | Mrs. Honoria Ravensworth | Mrs. Ravensworth | she | temper=warm off=2 kind=food soft=fresh sore=sold
look: skin=porcelain age=worn build=heavy shape=round eyes=wide brow=arched hair=rolls tint=platinum paint=rose mark=spot mouth=smile coat=dress_green neck=pearls ears=studs_pearl light=window
is: Believes that there is nothing in this life that cannot be put in a basket.
hi: "Oh, you poor thing. Look at those wrists. I am speaking to the ham."
hi: "Taste this. No, taste it. Now try to be cross with me."
hi: "Is it a birthday, a funeral, or an apology? The ribbon is different. The pie is the same."
thanks: "I have put in a little something. Do not look until you are sad."
thanks: She ties the ribbon on you, by mistake, and says that it suits you.
off: Mrs. Ravensworth is judging marmalade. Her husband has the shop. It is the first that anybody has seen of him.
of -ames: "The doctor told a customer of mine to eat a lettuce. On its own. In a house."
of +fields: "Dear Peregrine. He came home without a bird again, so I sold him one. He had shot at it, to make it look right."
# A hamper for one |
"There is a gentleman at Number One," she says, "who orders a hamper for eight, every Sunday. And I know for a fact that nobody calls." She folds a napkin. "I put in eight napkins. I am not going to be the one."
> "Somebody should call." | +5 | She looks at you, and at the hamper, and you find that you are carrying it. You are there until ten. He knows a great many card games. | "Six, last Sunday," says Mrs. Ravensworth. "Six at Number One. I had to send for more pie. I hold you responsible."
> "Perhaps he is hungry." | +2 | "Oh, my dear," she says. "They all are." |
> "Charge him for ten." | -4 | She looks at the ham, as though it had better not have heard that. |
# The secret of the pie |
"People ask me for the secret of the pie," says Mrs. Ravensworth. She looks both ways, and comes very close. She smells of cloves. "I buy it," she says, "in Cinderford. From a canteen."
> "I will take it to my grave." | +5 | "Take a slice for the journey," she says, and squeezes your arm, a good deal harder than you would have thought. | "You did not tell," she says. "I know, because I have been listening. Have a slice of Cinderford."
> "What do you sell it for?" | +2 | She tells you. You have to hold on to the ham. |
> "I thought that it tasted brown." | +3 | "It is the gold paper that brings it out," says Mrs. Ravensworth. |

@ jewel | Carrington and Lowe Jewellers | Mr. Crispin Lowe | Mr. Lowe | he | temper=sharp off=7 kind=jewel soft=another sore=heat
look: skin=onyx age=grown build=slim shape=oval eyes=narrow brow=thin hair=crop tint=jet mouth=smirk specs=round coat=pin_navy shirt=tie_white lapel=square_white light=beam
is: The one who is left. Knows the price of everything, and to the nearest divorce.
hi: "For a wife? For somebody's wife? The case is different. The case is always different."
hi: "Hands where I can admire them, please."
hi: "You have been in the window for ten minutes. The glass is thicker than it looks. Do come in."
thanks: "It suits them. I have not met them. It suits everybody, from across a room, at that price."
thanks: He shuts the box. It makes a small, exact sound, like the end of a discussion.
off: Mr. Lowe is lunching with a widow. A man with no neck is minding the diamonds, and breathing on them.
of galerie: "In Carrow there is a man who sells pictures by looking sorry for you. I went to watch. I bought one."
of +hampers: "Honoria bites the pearls. To see if they are real, she says. She was wearing them at the time."
# And Carrington |
"There was a Carrington," says Mr. Lowe. "He had the eye. I had the voice. One day he said that the Sallow emerald was glass, and he said it in front of Lady Sallow."
> "Was it?" | +4 | "Oh yes," says Mr. Lowe. "I had made it. He had the eye, you see. I miss him every time I look at something." | "I have had a card from Carrington," says Mr. Lowe. "From abroad. It says 'Glass'. There is no picture of what he was looking at."
> "What became of him?" | +2 | "He is selling the truth," says Mr. Lowe, "in a much smaller town." |
> "Is this one glass?" | -3 | "It is whatever they say when they open the box," says Mr. Lowe. He shuts the box. |
# They will not ask twice |
A man comes in, buys two rings the same, and asks for them in two bags. Mr. Lowe wraps both, with his face quite still. "One learns not to ask," he says, when the man has gone. "And one learns to put the right name on the right bag."
> "Did you?" | +4 | "I am an honest man," says Mr. Lowe. "I put both names on both." The two of you listen. It is quite a small city. | "He came back," says Mr. Lowe. "With both ladies. They were getting on extremely well. He bought a third thing, to say sorry with."
> "Poor man." | +1 | "Not yet," says Mr. Lowe, consulting the receipt. |
> "That is none of your business." | -1 | "It is thirty percent of my business," says Mr. Lowe. |
BOOK;
