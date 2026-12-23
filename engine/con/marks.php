<?php
/**
 * The people worth the trouble (engine/mods/Con.php). Read by con_book().
 *
 *   @ key | Name | Short name | he or she | how rich (percent) | room | v=a,b g=a,b f=a,b t=a,b h=a,b,c
 *   line: who they are    due: why they have it coming    habit: what they always do, whatever they are calling themselves
 *   at: where they sit    hat: Name | Short name | who they say they are | where they sit, when they come back as somebody else
 *   opens+ what they are doing when you come up    letter: what they write, if they never know
 *   # own                 the thing that only happens with them; > what you do | t+4 d-2 | what happens
 *
 * Every one of them is greedy, pompous, well off, and grown up. None is ill, grieving, old and alone, or poor.
 */
return <<<'BOOK'
@ pomfret | Sir Barnaby Pomfret | Sir Barnaby | he | 115 | palm | v=rank,blood g=more,bargain f=laughed,rival t=lawyer,valet h=sold,debt,cellar
line: Tinned fish. He was plain Barney Pomfret until March, when he gave a hospital wing to somebody who could do something for him.
due: The tins say salmon. Eleven people on Dock Street could tell you what they are, and he has paid nine of them not to.
habit: He taps his ring on the table, twice, before he says any number.
at: The best table in the Palm Court, facing the door
hat: Mr Basil Ferrow | Mr Ferrow | A dealer in ship's biscuit, with a beard he keeps checking is there | By the pillar in the Palm Court, where the light is poor
opens+ He is telling a waiter how he likes to be announced. The waiter has the look of somebody on his third lesson.
opens+ He has the paper open at the honours list. It is not today's paper.
opens+ He has sent back an egg. It is the principle of the egg, he says.
opens+ He is being measured for something with a cape, here, at the table, by a tailor who keeps apologising to the other guests.
opens+ There is a small gold fish in his buttonhole. He waits until you have looked at it, and then he waits until you have asked.
letter: "My dear friend, what a business, and how well we came out of it, considering. I have told everybody at the club about you, and they are green. Yours, Pomfret (Sir Barnaby)."
# own | The hospital wing
There is a photograph of the hospital wing. There is a photograph of him in front of it, and a photograph of him pointing at it. "They were going to put up a plate with everybody's name on," says Sir Barnaby. "I said, let us not be fussy."
> "One name is easier to read from the road." | t+6 | He puts his hand on your arm. He says you are the first person to see it.
> "Which of the beds is yours?" | t-2 d+4 | He laughs a second late, and looks at you for a second longer than that.
> Ask how much a wing costs. | t+3 d+2 | The ring taps the table, twice. The figure is wrong, and he watches to see whether you know.

@ vasser | Mrs Cordelia Vasser | Mrs Vasser | she | 125 | club | v=taste,blood g=free,more f=poor,papers t=sister,lawyer h=cellar,name,sold
line: She owns forty houses in Cinder Row and has never been down it. She says "Cinder Row?" as if somebody had sneezed.
due: Last winter she had the landings counted and began charging for them.
habit: She turns every spoon on the table face down before she can settle.
at: The window seat in the Ladies' Annexe of the Alcott Club
hat: Miss Edith Tarrant | Miss Tarrant | A governess who has come into something, in spectacles with no glass in them | A small table in the Annexe, near the coats
opens+ She is going down a list of tenants with a pencil the size of a tooth. She has not thrown the pencil away. She has not thrown any of them away.
opens+ She has asked for hot water, and has produced her own tea out of her bag.
opens+ A man is explaining a roof to her. "It has been raining since before I bought it," she tells him.
opens+ She is comparing two curtains against the light. Both, it turns out, belong to the club.
opens+ She has the sugar bowl in front of her, and there is a good deal less in it than there is in the others.
letter: "One meets so few people of feeling. I was sorry to lose the money, and sorrier for you, who minded it so much more than I did. I enclose a receipt for the coffee. C. Vasser."
# own | A tenant
A man in a wet coat has got past the porter. He has walked up from Cinder Row with a piece of his ceiling in a paper bag, and he puts it on the table between you. Mrs Vasser looks at it, and then, with interest, at you.
> "I should send that to be valued." | t+7 d-2 | It is a second before she laughs. Then she laughs until the man takes his ceiling and goes.
> Give the man the price of a plasterer, quietly. | t-3 d+3 $0.2 | He looks at the note, and at you. She has seen it. "How very odd," she says.
> Say nothing at all, and pass the sugar. | t+2 | She puts four lumps in her cup and two in her bag. The man is shown out. Nobody has asked his name, and you notice that.

@ braddle | Judge Lucian Braddle | The Judge | he | 105 | smoke | v=wits,rank g=secret,first f=law,laughed t=valet,doctor h=sold,watch,debt
line: Thirty years on the bench, and richer at the end of it than the salary allows. Nobody has done the sum aloud.
due: He gave a man four years for a stolen ham, and had the ham sent round to his house as evidence.
habit: He winds a watch that has not gone for years, and then looks at it.
at: The green leather corner of the Smoking Room at the Assize Club
hat: Dr Emmanuel Rusk | Dr Rusk | A dentist, retired, with a tan that stops at the collar | The Smoking Room, with his back to the portraits of the judges
opens+ He is asleep, or has his eyes shut. "I am listening," he says, though nobody has spoken.
opens+ He is telling two younger men what he once said to a bishop. Neither of them is laughing, and he has not noticed.
opens+ He has a glass of port in front of him and another behind the lamp, for afterwards.
opens+ He asks you to sit down in the voice that used to ask people to stand up.
opens+ He is reading a detective novel with a pencil, and is putting the author right.
letter: "I have considered the matter, and find that nobody was at fault. You will understand how rarely I have said so. L.B."
# own | A verdict
The Judge has a game that he plays with strangers. He tells you a case, one of his, and asks what you would have given. It is the ham. He does not say that it is the ham.
> "Four years. One has to think of the other hams." | t+7 | He slaps the table. He says that you have missed your vocation. There are people who would agree with him.
> "What became of the ham?" | t-3 d+7 | The watch comes out. He winds it for some time.
> "I should want to know who was asking." | t+4 d+1 | "Ha," says the Judge. It is what he says instead of laughing.

@ odile | Madame Odile Crane | Madame Crane | she | 110 | palm | v=looks,taste g=quick,first f=papers,poor t=stars,partner h=name,debt,con
line: Crane's Celebrated Cream, in the lilac jar. It is lard, violets and a photograph of somebody else.
due: The jar has said "as used by a Queen" for six years. She keeps a cat called Queen.
habit: She never finishes a biscuit. The halves go round her saucer in a ring, all facing in.
at: The table under the mirror in the Palm Court, facing the mirror
hat: Dona Paz Olmedo | Dona Paz | The widow of a man in copper, in a great deal of veil | Behind a palm in the Palm Court, and then behind the veil
opens+ She has moved the lamp, so as to be lit from the left. The people at the next table are now in the dark.
opens+ She gives you two fingers to shake, and then looks to see if anything has come off on them.
opens+ She is signing jars. There is a queue of one, and he works for her.
opens+ "You find me a ruin," she says, and waits.
opens+ She is telling a girl of nineteen that it is not too late.
letter: "Cheri, I weep for it, but one weeps so becomingly at my age. Which is thirty-eight. You will always have a jar, at the trade price. Odile."
# own | The jar
She takes a lilac jar out of her bag, puts a finger in it, and reaches across the table for your face. The whole of the Palm Court is pretending not to look.
> Hold still. | t+6 | It is cold, and smells of a kitchen with a vase in it. "Ten years," she says. "In front of witnesses."
> "Madame, I could not afford to look any better." | t+4 d-2 | She taps you on the nose with the clean finger. She will be saying that to somebody else by dinner, as her own.
> Ask what is in it. | t-4 d+6 | "Science," says Madame Crane, and the lid goes back on.

@ hobday | Mr Augustus Hobday | Mr Hobday | he | 130 | dining | v=wits,courage g=more,bargain f=rival,poor t=partner,doctor h=cellar,sold,watch
line: Flour. He bought all of it one August, sat down on it, and got up in February.
due: That was the winter the Harbour Mission ran out of bread. He sent them a calendar.
habit: He smells a banknote before he pays with it, as you would a melon.
at: The long table at the Commercial Rooms, by himself, with four chairs pulled up for his papers
hat: Mr Clement Oddy | Mr Oddy | Something in umbrellas, he says, thinner than he was and not used to it | The far end of the Commercial Rooms, behind a stand of umbrellas
opens+ He has a cutlet, a second cutlet, and a waiter standing by with the look of a third.
opens+ He is on the telephone, and it is not going well for whoever is at the other end. "Then burn it," he says, and sits down smiling.
opens+ He shows you a map of the county with pins in it. He does not say what the pins are. He says there will be more of them.
opens+ He is cutting a bread roll into very exact halves, and then the halves into halves.
opens+ "Sit down, sit down, you are making a draught," says Mr Hobday, who has had the window opened himself.
letter: "Lost a bit, eh? Did you see my face? Nor did anybody. Never let them see your face. Come and have a cutlet when you are next through. A.H."
# own | The calendar
He gives you a calendar. On it is a mill, at sunset, and under the mill it says GIVE US THIS DAY. He had ten thousand printed. "Kept the rest of the paper for wrapping," says Mr Hobday.
> "And they say there is no money in art." | t+6 | He writes that down. He asks how you are spelling your name.
> Turn to February, and look at it for a while. | t-2 d+5 | "What?" says Mr Hobday. He takes the calendar back and looks at February too.
> Ask for another, for a friend. | t+4 $0.05 | He is delighted. He charges you for it.

@ blandish | Colonel Ivo Blandish | The Colonel | he | 100 | smoke | v=courage,rank g=quick,secret f=laughed,law t=valet,sister h=name,sold,debt
line: Eleven medals, of which he was given two. The boots his regiment marched in were bought from a firm that he owned.
due: The soles were cardboard. It was a wet spring.
habit: He takes the chair against the wall, and moves it an inch to the left before he will sit in it.
at: The corner of the Smoking Room under the stuffed pike
hat: The Reverend Hugh Allard | The Reverend | A clergyman, he says, though the collar is on back to front from even the usual way | The other corner of the Smoking Room, facing the pike
opens+ He is laying out a battle in walnuts. His own side is the cruet.
opens+ He has a stick today, and limps with it. Last time, if there was a last time, it was the other leg.
opens+ "Down!" he shouts, at a slammed door, and then finds that nobody else has got down.
opens+ He is having a medal pinned back on. The pin has gone through to the Colonel, and he is being very brave about it.
opens+ He asks if you have ever been under fire. He does not leave a gap for the answer.
letter: "Outflanked, by God, and nobody's fault but the weather's. You stood firm, and I have said so in my memoirs, where you are taller. Blandish, Col."
# own | The regiment
A man selling matches at the door has seen the Colonel's tie. He says that he was in that lot. He looks down at his boots when he says it. The Colonel has gone a curious colour, and turns to you as if you had been speaking.
> "You were saying, Colonel. About the ridge." | t+7 d-3 | He was not, but he is now. By the time that he has taken it the man has gone. You bought a box of matches on the way in, and you think of that.
> Buy all the man's matches. | t-3 d+4 $0.15 | "Soft," says the Colonel. He says it into his glass.
> "Which lot was that?" | t-5 d+7 | Nobody answers. The pike looks at all three of you.

@ peverell | The Honourable Rosalind Peverell | Miss Peverell | she | 110 | club | v=blood,taste g=free,secret f=kin,papers t=sister,stars h=debt,cellar,name
line: The Peverells came over with somebody. Miss Peverell has sold the pictures, the spoons, and last year the village's water.
due: The village found out when it turned on the tap.
habit: She hums three notes, always the same three, going down, when she thinks that she is ahead.
at: The good end of the sofa in the Alcott Club
hat: Nurse Agnes Bell | Nurse Bell | A nurse, in the kind of shoes that nurses do not wear | On a hard chair at the Alcott Club, which she has never sat on in her life
opens+ She is telling somebody who their grandmother was. They had been under another impression.
opens+ She looks at your shoes, and then all the way up. It takes as long as you would think.
opens+ She has forgotten her purse. She says so as other people say good morning.
opens+ "One hears such things about trade," says Miss Peverell, to a man who is in it.
opens+ There is a very old dog asleep on her feet. It is not hers. She has not enquired.
letter: "Papa always said that only the lower orders keep accounts, so let us say no more. You behaved almost as one of us. R.P."
# own | The family tree
It unrolls. It goes over the arm of the sofa, and along the carpet, and a waiter steps across the fourteenth century with a tray. She is looking for your people. She says that everybody is on it somewhere, if one is generous.
> Point to somebody who was hanged. | t+6 | "Oh, him," says Miss Peverell warmly. She moves up, and pats the sofa.
> "We were never written down. It was safer." | t+4 d+2 | She looks at you with real respect. Two of hers should have thought of that.
> Hold the end, and say that it is a very long piece of paper. | t-3 d+3 | It rolls itself up again with a snap.

@ gant | Mr Silas Gant | Mr Gant | he | 120 | dining | v=wits,taste g=bargain,more f=kin,law t=partner,lawyer h=sold,con,cellar
line: Gant and Sons, Funerals, eleven branches. There are no sons. He thought that it sounded kinder.
due: The brass handles come off again when the family has gone. He has had the same set since he started.
habit: He folds his napkin, whatever it is made of, into a very small box with a lid.
at: The Commercial Rooms, at the table nearest the clock
hat: Mr Joy | Mr Joy | A maker of paper hats, who smiles as if it had been explained to him | The Commercial Rooms, under a paper streamer that he has brought with him
opens+ He looks you up and down, once, and you see his lips move. Six foot, or five foot ten.
opens+ He is eating a boiled sweet with great sorrow.
opens+ "A sad day," says Mr Gant. It is his birthday.
opens+ He is choosing between two blacks. He holds them to the window. He says that people always know.
opens+ He has a bill in front of him with FLOWERS on it twice, in two different hands.
letter: "With deepest sympathy on our mutual loss. I am told that it was quick. Yours in sorrow, S. Gant. P.S. We do a very nice oak."
# own | A small discount
He has a card for you. It has a black edge, and it entitles you to ten in the hundred off. "Transferable," says Mr Gant. "But not for long."
> Put it away carefully, next to your heart. | t+6 | He watches where it goes. He nods. He has seen where people keep things.
> "Do the handles come with it?" | t-3 d+8 | The napkin is a box, and the box has a lid, and he shuts it.
> Ask whether he takes his own advice about oak. | t+4 | "Pine," says Mr Gant, very low. "But you did not hear that from me."

@ felsing | Baron Otto Felsing | The Baron | he | 135 | terrace | v=rank,looks g=first,quick f=rival,laughed t=doctor,stars h=name,con,debt
line: A baron of somewhere that has since been divided up. Railways, mostly on paper, and mostly other people's paper.
due: He sold nine hundred schoolteachers a line across a marsh. There is a station. There is one of those.
habit: He taps his ash into the turn-up of his own trousers, and never looks down.
at: The terrace of the Belvedere, wrapped in a rug that is not the hotel's
hat: Herr Doktor Anton Weck | Dr Weck | A professor of something with no students, whose accent comes and goes with the soup | The terrace of the Belvedere, on the side with no view
opens+ He clicks his heels at you. One of them is loose.
opens+ He is feeding a swan, and telling it about the Emperor.
opens+ "You have the face of a man who can wait," says the Baron. He says it to everybody, and to the waiter twice.
opens+ He has a toy train running round the breakfast things. It goes in at the toast and out by the marmalade.
opens+ He is having his portrait done, in charcoal, by a man who has been told how it will look.
letter: "The great houses are always robbed by history, never by men. You and I will dine on this. I salute you, with both hands. Felsing."
# own | The station
A small, neat person has come out on to the terrace with a carpet bag. She taught geography. She would like to know when the train is. The Baron looks behind him, for whoever it is that she means.
> "Madam, the Baron only owns the marsh." | t+7 | He bows to you, very slightly, from the neck. She writes it down. She is somebody who writes things down.
> Give her your chair, and order her some tea. | t-2 d+4 $0.1 | She has two cups, and tells you about oxbow lakes. The Baron finds that he is wanted indoors.
> Ask him, with interest, when the train is. | t-4 d+6 | Ash goes into his turn-up. "Soon," says the Baron. "You must not listen to geography."

@ mortlake | Miss Winifred Mortlake | Miss Mortlake | she | 105 | dining | v=wits,looks g=quick,more f=papers,law t=doctor,lawyer h=con,watch,cellar
line: Hair, by post. Mortlake's Method has been growing it on nobody since the turn of the century.
due: It comes in two bottles. The second is for the rash.
habit: She salts her food before she has tasted it, and throws two pinches over her left shoulder, whoever is there.
at: The round table at the Commercial Rooms, with the post
hat: Captain Jo Penny | Captain Penny | Skipper of a yacht, with very clean hands, and a wig a shade too good | The Commercial Rooms, where there has never been a yacht
opens+ She is opening letters with a butter knife. The postal orders go to the left, and the letters go on the fire.
opens+ She takes one look at your hairline and is kind about it.
opens+ "Testimonials," says Miss Mortlake, writing one.
opens+ The man behind her has salt on his shoulders, and has begun to move his chair.
opens+ She is dictating to a girl who has stopped writing some time ago. "Lustrous," she says. "No. Say 'visible'."
letter: "Another woman would complain. I put it down to experience, and have put experience up by a shilling a bottle. With regards, W. Mortlake (Miss)."
# own | Before and after
She lays out two photographs. In one a man has no hair, and in the other he has a great deal. "What do you notice?" says Miss Mortlake.
> "That he has been worrying about it less." | t+5 | She thinks about that, and moves it to the front of the leaflet.
> "That they are brothers." | t+7 d+3 | There is a silence. Then she salts your dinner for you, which seems to be a mark of esteem.
> "That it works." | t-2 | She takes the photographs back. She had thought better of you, or worse.

@ quince | Mr Percival Quince | Mr Quince | he | 110 | terrace | v=taste,wits g=first,secret f=rival,kin t=partner,sister h=con,name,watch
line: Quince's Rooms, sales every Thursday. If nobody bids against you, there is a man behind the curtain who will.
due: He told a lady that her grandmother's clock was worthless, and got her a good price for it, and then a better one for himself.
habit: He knocks on wood with one knuckle, three times, whenever he has finished a thing.
at: The terrace of the Belvedere, with a catalogue
hat: Brother Fabian | Brother Fabian | A monk, on business, from an order that he is vague about | The terrace of the Belvedere, in sandals, in this weather
opens+ He is looking at the underneath of his plate.
opens+ He asks what you gave for your watch. Then he looks sorry, and will not say why.
opens+ "Going," says Mr Quince, about the last cake. "Going."
opens+ He is explaining to the head waiter that the painting in the hall is a copy. It is a window.
opens+ He has a magnifying glass in his eye, and has forgotten it. It looks at you separately.
letter: "It happens to all of us once, dear friend, and to the best of us in public. Not a word at the Rooms, I beg. I have kept your chair. P.Q."
# own | The vase
He puts a vase in front of you. It is blue. He takes his hand away from it slowly, and does not say anything whatever. This is something that he does to people.
> Look at it for a full minute, and then sigh. | t+7 | Mr Quince sighs too. You both look at it. It came with the hotel.
> "What do you want me to say it is?" | t+4 d+4 | Knock, knock, knock. "Oh, very good," says Mr Quince, and he laughs, and he puts it away.
> Say that it is lovely, and move it so as to see him better. | t-3 | He winces, as if you had stood on something small.

@ fanshawe | Mrs Leonora Fanshawe | Mrs Fanshawe | she | 120 | club | v=taste,rank g=free,first f=laughed,kin t=stars,valet h=debt,sold,name
line: Friend to the arts. The arts have been to the house about it several times, and have been told that she is out.
due: A man painted her ceiling for two years on his back. She paid him in introductions.
habit: She writes something on the corner of every menu, tears the corner off, and keeps it.
at: The card table at the Alcott Club, holding court over nobody in particular
hat: Miss Pru Hathersage | Miss Hathersage | A plain woman who has never cared for pictures, she says, more than once | The Alcott Club, with her back to a very nice watercolour
opens+ There is a poet beside her, eating as if it might be taken away.
opens+ She is naming a colour. Nobody may speak until it is done.
opens+ "I discovered him," she says, of a composer who has been dead for a century.
opens+ She is having a cheque book explained to her. She keeps saying how charming it is.
opens+ She holds up a hand for silence. Somewhere in the kitchen somebody has dropped a tray, and she thinks that it may be new music.
letter: "It was all so vivid. I feel that I have been in something. I shall not forget your little part in it. Do come on the ninth: there will be soup, or a string quartet. Leonora Fanshawe."
# own | The ceiling
There is paint in the hair of the man at the door, and he has a bill. It is for a ceiling. Mrs Fanshawe looks up, as one does. "Tell him what you feel when you see it," she says to you. "They live for that."
> "I feel that I could not possibly put a price on it." | t+7 d-1 | "You see?" says Mrs Fanshawe. The man looks at you, not for long. He will know you again.
> "I feel that it is about eleven weeks' wages." | t-4 d+5 | The poet stops chewing.
> Admire it until your neck hurts, and say nothing. | t+3 | This is thought to be very fine. The bill goes under the menu, and the corner comes off the menu.
BOOK;
