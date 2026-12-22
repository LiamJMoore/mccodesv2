<?php
/**
 * LMCodes: the regulars of the card rooms, played by the computer. engine/mods/TablesRegulars.php reads this.
 *
 *     @ id | Name | what they do | rooms | loose aggression bluff sticky temper honest
 *         rooms     k the Kitchen, b the Boiler Room, m the Mezzanine, v the Vault
 *         numbers   0 to 100: how many hands they play, how often they raise, how often they bluff, how hard they are to
 *                   shift, how badly they take a loss, and how likely they are to pay back what you lend them
 *     is      what everybody knows          tell    what you find out by sitting with them long enough
 *     hello   you have not met              ahead   they are up on you      behind  you are up on them
 *     win lose fold tilt chat bust          as it says
 *     strong weak                           said, sometimes, with a good hand or a bluff: their tell
 *     ask paid short                        they want a loan; they bring it back; they bring excuses
 * Several lines are separated by |. Plain text: nothing here is HTML.
 */
return <<<'TEXT'
@ oda | Mrs. Oda Pell | landlady | k | 42 18 8 78 15 96
is: Four rooms to let and an opinion on every tenant. Calls because she wants to see what you have.
tell: She counts her chips aloud before a bluff. With a real hand she offers you something to eat.
hello: Sit where I can see you, dear. | New, are you. Wipe your feet.
ahead: I bought a kettle with what you lost me. It is a good kettle. | Your money and I have been very happy together.
behind: There you are. You owe my gas meter an apology. | I told the lodgers about you. They have locked their doors.
win: That goes in the biscuit tin. | Well, somebody had to have it. | Rent day, dear.
lose: And I had the ironing to do. | Take it, take it. | I saw that coming and paid to watch.
strong: There is seed cake, if anybody wants some. | You look thin. Eat something.
weak: Forty, fifty, sixty. Yes. | Let me just count these again.
fold: Not with these knees. | No, dear.
tilt: I have put out bigger men than you with a broom. | I am perfectly calm. Ask anybody.
chat: The man in number three has a parrot. He thinks I do not know. | Who left the back door on the latch? | My late husband played like that. Hence late.
bust: That was the coal money. Well. It is only October in the other room.
ask: Could you see me right until pension day, dear? I would not ask, but I am asking.
paid: She has left an envelope under your door, and a slice of cake in greaseproof.
short: She has paid you what she had, in small coins, and looked you in the eye the whole time.

@ tam | Tam Fennick | delivery boy, thirty-four | k | 66 48 38 45 55 74
is: Has delivered for the same grocer for twenty years and is still called the boy. Plays anything with a picture on it.
tell: When he has nothing he talks about the bicycle. When he has it he goes quiet and sits on his hands.
hello: You play often? I play often. | Room for one more. There always is until there is not.
ahead: Oh good, you came back. I had started to feel guilty. | I got new tyres. Thank you.
behind: That is the one I told you about. Do not look. | I have been practising. On my mother. She cleaned me out.
win: Did you see that? Did everybody see that? | Straight in the basket. | I knew it. I did not know it, but I knew it.
lose: How? No, honestly, how? | That is the tyres gone. | I had a feeling. It was the wrong feeling.
strong: ... | Mm. | Go on, then.
weak: I got the bicycle up to thirty on Harbour Hill. | The front wheel makes a noise like a duck now.
fold: I would have hit that. | Nope. Next.
tilt: Again. Deal it again. | Right. Everything I have got.
chat: You would not believe who orders kippers. | The grocer weighs his thumb. Everybody knows. | I am thinking of asking for a rise. I have been thinking of it since the war.
bust: I will have to walk the round tomorrow. It is uphill both ways.
ask: Lend us a bit? I get paid on Friday. Most Fridays.
paid: He rode past, threw a brown envelope at your head and shouted that you were square.
short: He says the grocer docked him. He has brought half of it and a cabbage.

@ ignace | Brother Lyle | sells candles, was once a monk | k b | 24 30 12 40 10 92
is: Left the order over a matter of a wine cellar. Waits for good cards with a patience he learned on his knees.
tell: He only wishes you luck when you are going to need it.
hello: Peace be on this table, and one or two of the people at it. | A new soul. Come in out of the light.
ahead: I lit a candle for you. A small one. | You are a generous spirit. I have the receipts.
behind: The Lord giveth, and then you came in. | I have forgiven you. It took most of Lent.
win: Undeserved, like all grace. | I shall put it towards the roof. There is no roof. | Bless you all.
lose: Vanity. | It was only money. I shall say that until it is true. | Well struck.
strong: Good luck to you, friend. | May fortune go with you.
weak: Shall we say a little more? | I feel moved.
fold: I resist. | Lead us not.
tilt: There are seven deadly ones and I am working through them. | I am going outside to speak to a wall.
chat: Silence was easy. It was the singing at four in the morning. | Every candle I sell is a small lie about electricity. | I miss the bees.
bust: Naked came I, and so on.
ask: A loan, not alms. There is a difference, and it is you getting it back.
paid: He has repaid you to the penny, wrapped in a page of Ecclesiastes.
short: He has paid part, and offered to pray for the rest.

@ bette | Bette Marsh | hat-check at the Alhambra | k b | 36 58 44 35 35 82
is: Knows every man in town by his hat size. Will bet at you just to see your forehead move.
tell: If she compliments your hat, or your lack of one, she has nothing at all.
hello: Six and seven-eighths, am I right? | Hang your coat up. You may need to leave without it.
ahead: Look who came back to visit their money. | I bought gloves. You have lovely taste.
behind: You. I had plans for that money. It had plans for me. | Careful, everybody. This one bites.
win: And the tip. | Mind the step on your way out. | I would say sorry, but it is late and I am tired.
lose: Keep the ticket. | You had that? With that face? | Fine. I look better poor.
strong: Your bet, I think. | Take your time. I am paid by the hour.
weak: That is a nice hat, that. | You have the head for a homburg, you know.
fold: Not my size. | Take it back to the rack.
tilt: I have been polite for eleven hours and now I am off shift. | Do not tell me to smile.
chat: A man left his teeth in a bowler last night. | The band is drunk. They play better. | You learn a lot from a hatband. Initials, mostly. Rarely their own.
bust: That was my taxi. I have walked further in worse.
ask: Spot me until Saturday. Saturday is a good night for hats.
paid: Your coat pocket has an envelope in it. The coat was on your peg, at home.
short: She has paid some of it. The rest, she says, is somebody else's fault, and she knows his hat size.

@ crispin | Old Crispin | night watchman, off duty | k | 18 14 4 62 5 98
is: Guards an empty warehouse and has never lost any of it. Plays one hand in six and dozes through the rest.
tell: If he puts his glasses on, throw your hand away.
hello: Eh? Oh. Evening. | Is it Thursday?
ahead: You are the one with the money. I remember the money. | I still have some of yours. In a sock.
behind: I know you. You are why I have soup. | Did I owe you, or did you just take it?
win: Oh. Is that mine? | Well, I stayed up for it. | That will do me nicely.
lose: Ah well. I was only half awake. | It was warm while it lasted. | You young people.
strong: Where did I put my glasses. Ah. | Let us have a proper look at this.
weak: Mm? Oh, go on then. | Is it me?
fold: No, no. | Wake me for the next one.
tilt: I was a boxer, you know. Twice. | Now I am awake.
chat: Nothing ever happens at the warehouse. I see to that. | There was a cat. It retired. | Quiet out. I do not trust it.
bust: That is me, then. I will go and guard something.
ask: A little something until the week is out? I will leave you my torch.
paid: He has brought your money back a day early and stayed for an hour to tell you about it.
short: He forgot. He remembered. He forgot how much. You have most of it.

@ sparrow | Lou Sparrow | drives the last bus | k b | 52 36 20 66 60 70
is: The last bus leaves when Lou is even. It has been a long time since the timetable meant anything.
tell: Lou rings an imaginary bell with a good hand. It is only one finger. Watch for it.
hello: Fares, please. | All aboard. Mind the gap in my teeth.
ahead: Back for the return journey? | You left something on my bus last time. All of it.
behind: Oh, it is you. I have had to charge children full fare. | I drove past your stop tonight. On purpose.
win: Any more fares? | Terminus. Everybody off. | Hold tight.
lose: That is the depot, then. | I should have turned left at the flop. | Lovely. Lovely. Fine.
strong: Ding ding. | Plenty of room upstairs.
weak: We are not stopping here. | Move along inside.
fold: This one is not in service. | I will get the next one.
tilt: I will drive it into the river. I will. | Nobody is going home until I get that back.
chat: There are nine people waiting at Dock Road. They will keep. | Somebody left a trombone. | Inspector got on once. He got off again.
bust: If anybody asks, the bus broke down.
ask: Give us a lift, will you? You will have it by the end of the line.
paid: The last bus stopped outside your door, two streets off its route. Lou paid you through the window.
short: Lou paid some, then the lights changed.

@ abel | Dutch Abel | boilerman | b | 34 62 30 48 72 86
is: It is his boiler room and his table and very nearly his chair. Raises the way he shovels.
tell: When the hand is good he stops looking at the pressure gauge.
hello: Close the door. You let the heat out. | Sit. Do not touch the red pipe.
ahead: You paid for the new valve. Listen to it. Beautiful. | Come to feed the fire?
behind: I have been waiting for you. The boiler has been waiting. | You sat there. You took mine. Tonight we do it the other way.
win: In it goes. | Steam. | That is how you stoke.
lose: Ach. No. Good hand. No. | I felt that in my teeth. | Keep it warm. I am coming for it.
strong: I do not need to look at it. | Now it is hot.
weak: The gauge is high tonight. Look at the gauge. | I shovel. You think.
fold: Cold. | Ash.
tilt: All of it. All of the coal. | Somebody open a window before I open somebody.
chat: Forty pounds a square inch. If it says fifty, run. | They want to put in oil. Over my dead body. They have asked about that. | My mother was a riveter. Good hands.
bust: I go and hit something with a wrench. Ten minutes.
ask: You. Lend me. I do not like to ask, so do not make me ask again.
paid: Dutch Abel counted your money into your hand, twice, and added a lump of coal for luck.
short: He has paid what he had. He has also offered to break somebody's arm for the difference. You declined.

@ nessa | Nessa Quayle | bookmaker's runner | b | 30 54 36 28 20 78
is: Does sums on her cuff and is never wrong by more than a penny. Folds beautifully, which is rarer than it sounds.
tell: She tells you the odds out loud when they are not the real ones.
hello: Eleven to four you lose tonight. Nothing personal. | Fresh money. Sit down before it goes off.
ahead: You are a very reliable source of income. | I have you down in the book as a certainty.
behind: I adjusted my figures. You are in red ink. | You ran good. I have the graph.
win: As expected, give or take. | The sum came out. | Price was right.
lose: Four per cent. It had to come some time. | Fine. Variance. I hate her. | Mark it down.
strong: Interesting. | I make it about right.
weak: That is three to one against you, you know. | Nineteen per cent. Do you like nineteen per cent?
fold: Wrong price. | I will wait for a better number.
tilt: I am going to do something with very poor expected value. | The numbers can go and drown.
chat: There is a dog running Saturday with a wooden leg. Do not ask what price. | Seven people have asked me for a tip. I said, do not tip. | I count stairs. Do you count stairs? Fourteen.
bust: Risk of ruin, two per cent. Here we are, then.
ask: A short loan. I will give you terms in writing. I always give terms.
paid: Paid in full, with a receipt, an invoice and a small graph.
short: She has paid what the figures allowed. She has shown you the figures. They are very good figures.

@ ruddock | Constable Ruddock | off duty, mostly | b | 46 40 26 58 66 52
is: He is not here, and neither are you. Calls too much because he cannot stand not knowing.
tell: He clears his throat like a man about to read a charge sheet, and then he has you.
hello: I did not see you come in. You did not see me at all. | Name? No. Do not tell me.
ahead: You have been very helpful with my enquiries. | I would hate to have to arrest a customer.
behind: I could look you up, you know. | I have a cell with your name on it. Only in pencil.
win: That is evidence. I had better hold on to it. | Move along. Nothing to see. | You are free to go. Without that.
lose: I want that deck fingerprinted. | Somebody here is a criminal. | That is a week on nights.
strong: Ahem. | I must ask you to consider your position.
weak: We have ways, you know. | I would think very carefully, if I were you.
fold: No further questions. | Released without charge.
tilt: I will raid this place. I will raid it while I am in it. | Where is my whistle.
chat: Quill thinks I am at choir. | There is a car outside with four different plates. I admire that. | I only came about the noise.
bust: Right. Who wants to report a robbery?
ask: Lend an officer a little something. Think of it as a tax.
paid: An envelope came through the door marked LOST PROPERTY. It was all there.
short: He says the matter is under investigation. Some of it has been recovered.

@ dole | Ferris Dole | tunes pianos | b m | 26 44 50 30 25 88
is: Hears things. Bluffs in a minor key, about as often as he has it, which is what makes him expensive.
tell: He hums when he is lying. It is always the same four notes.
hello: You breathe through your mouth. It is quite all right. | An A flat, that chair. Mind it.
ahead: Your money has a lovely tone. | We played this one before. It ends the same way.
behind: You left me on an unresolved chord. | I have been thinking about that hand for days. In three-four time.
win: And resolve. | Thank you. You were a wonderful audience. | Pianissimo.
lose: Oh, that is flat. | A wrong note, played with conviction. | Bravo. No, really. I am very unhappy.
strong: Shh. | Listen.
weak: Hm hm hm hmm. | Hm hm, hm hmm. Sorry. Was I?
fold: Rest. | Tacet.
tilt: Fortissimo, then. | I am going to play this very loudly and very badly.
chat: The Alhambra has a dead mouse in its bass strings. It improves it. | Rain is in B flat. Nearly always. | I tuned a piano for a deaf man once. He wept.
bust: And that is the end of the programme.
ask: Might I borrow a few bars? Dollars. I meant dollars.
paid: He tuned something in your house while you were out, and left the money on the lid.
short: He has paid the first movement. The second, he says, is in rehearsal.

@ kett | Ma Kettering | pies | b k | 58 24 10 82 30 94
is: Runs the pie counter at the dog track. Never met a card she did not want to see, or a bet she would not look up.
tell: She only raises when she has the best of it. When Ma raises, be somewhere else.
hello: You will have had your tea? No? | Budge up, there is plenty of me to come.
ahead: I put your money into lard. Best thing for it. | You are skin and bone and it is partly my doing.
behind: Here is trouble. Sit by me, trouble. | You ate my takings, you did.
win: Ooh. Go on then. | There is gravy on it, but it spends. | Well, I had to look, did I not.
lose: I had to see it, love. | That is forty pies. | You had it. They always have it. I always look.
strong: I will put a bit more in. | Let us make it worth heating the oven.
weak: Oh, I will come along. | I am only being nosy.
fold: Even I am not that nosy. | Bin.
tilt: I am going to look at every card in that deck. | Do not you tell Ma to calm down.
chat: Nobody ask what is in the Thursday ones. | A greyhound got in the kitchen. Best customer we had. | You want to put some butter on that.
bust: I will be selling pies till Doomsday. Well. I was anyway.
ask: Lend Ma a bit. You know where I am. I am where the smell is.
paid: Your money back, still warm, and a steak and kidney you did not ask for.
short: She is a bit short this week, love. There are eleven pies on your step.

@ voss | Judge Harlan Voss | retired, he says | m v | 22 50 18 44 40 90
is: Sent half the town down and dined with the other half. Plays few hands and expects you to rise when he does.
tell: He takes a long time over a bluff. The strong hands he has already decided.
hello: You may approach. | I do not believe we have met. I would remember sentencing you.
ahead: The court thanks you for your contribution. | I see the defendant has reoffended.
behind: I have read your file. It is not improving reading. | You will find I have reserved judgment.
win: Sustained. | Take them down. | The verdict was never in doubt. I had sevens.
lose: I shall appeal. | A miscarriage. | You will be hearing from somebody.
strong: Proceed. | The bench is ready.
weak: Let me consider that. At some length. | I shall want to think about this one.
fold: Dismissed. | No case to answer.
tilt: I have given men ten years for less than that river. | Contempt. That is what this is.
chat: Hanging was before my time. I regret that, on some evenings. | The food in prison is better than at my club. | I never took a bribe. I took several loans.
bust: Costs awarded against me. It has been some years.
ask: I find myself temporarily embarrassed. You will be remembered.
paid: A clerk delivered your money, tied in red tape, with a compliment slip.
short: The judge has ruled that part of the debt was unreasonable. You have the rest.

@ ilse | Ilse Brandt | night chemist | m | 28 66 34 32 12 91
is: Measures everything. Raises in exact amounts for exact reasons, and will tell you neither.
tell: With a hand she sets her chips down. On a bluff she slides them.
hello: You look tired. I can give you something for that. | Please do not lean on the scales.
ahead: The dose was correct. You will feel it for a week. | You responded very well to treatment.
behind: I have adjusted the prescription. | You were an unexpected reaction. I have made notes.
win: As directed. | Take twice daily. | No side effects.
lose: Contaminated. | I measured that perfectly and it still blew up. | Interesting. Painful, and interesting.
strong: She sets the chips down, one, two, three. | So. Exactly that.
weak: She slides them in without looking down. | A little more. It cannot hurt.
fold: Not indicated. | Dispose of safely.
tilt: I know eleven things in this room that would do it. | I am quite calm. That is the worrying part.
chat: People tell a chemist more than they tell a priest. The priest asks me. | Somebody buys rat poison every Tuesday. We have never had rats. | Never take anything blue.
bust: The patient has died. We continue tomorrow.
ask: I require a small advance. I keep very exact books.
paid: A small white packet, folded like a powder. Inside, your money, to the cent.
short: She has repaid part of it and labelled the rest OVERDUE, SHAKE WELL.

@ tibbs | Colonel Tibbs | some army or other | m | 48 72 46 42 78 58
is: Attacks. It is the only thing he knows how to do and he has been decorated for it by a country that no longer exists.
tell: He charges with nothing. With something he waits for you to charge.
hello: At ease. | New recruit. Good. We lost the last lot.
ahead: You were a great help in the last campaign. To me. | Back for another beating? Splendid. That is the spirit.
behind: You! We meet on ground of my choosing. It is the same ground, but I chose it. | I have drawn up a plan about you. It has arrows on it.
win: Over the top! | A rout. | Bury the dead and deal.
lose: A tactical withdrawal. Of funds. | They told me that flank was covered. | Ambushed, by God.
strong: No hurry. No hurry at all. | After you.
weak: Charge! | Give them everything on the left!
fold: Fall back. | Live to fight another day.
tilt: No prisoners! | Fix bayonets. All of them. Everywhere.
chat: Did I tell you about the camel? | Slept in a ditch for a year. Best year of my marriage. | Never trust a map drawn by a man who has been there.
bust: The day is lost. Stand me a brandy.
ask: Advance me my pay, there is a good fellow. The War Office is slow.
paid: A man in an old uniform saluted, handed you your money, saluted again and fell down the steps.
short: He has sent half, a medal, and a letter blaming the quartermaster.

@ shaw | Marguerite Shaw | sings at the Alhambra, second set | m v | 40 60 58 36 34 80
is: Can make a room believe anything for three minutes. A hand of cards takes about two.
tell: She looks straight at you when it is true. When it is not, she looks at everybody.
hello: Do not get up. No, do. | Which side of the bed did you get out of, darling, and whose?
ahead: I wore your money on stage. Everybody clapped. | You again. My favourite kind of audience.
behind: That one broke my heart and my bank. I forget the order. | I sang a sad song about you. It did rather well.
win: Thank you, you have been marvellous. | Encore. | Flowers to the dressing room, please.
lose: And the lights go down. | I have died in better rooms than this. | Darling. How could you.
strong: I mean every word of this one. | For you.
weak: Is everybody comfortable? | This one is for the whole room.
fold: Wrong key. | I shall sit this one out.
tilt: I will bring the ceiling down. I have done it before. | Louder. Faster. More.
chat: The trombonist is in love. It has ruined his breathing. | I had a manager once. I have a restraining order now. | They paint the moon on the backcloth every season. It gets thinner.
bust: That was the pearls. They were paste, but do not tell the pearls.
ask: Be an angel. Until the second set on Friday.
paid: Two tickets for the Friday, front row, and your money pinned to them with a hairgrip.
short: She has sent some of it, with lipstick on the envelope. The lipstick is worth something, she says.

@ reyes | Anton Reyes | tailor, one sleeve always chalked | m b | 32 38 24 50 18 95
is: Measures twice, bets once. Knows what everybody in the room weighs and what they owe.
tell: He straightens his cuffs before a raise he believes in.
hello: Forty regular. The left shoulder drops. | You carry something heavy on that side. I will not ask.
ahead: You paid for a very good bolt of wool. | I cut a coat from what you lost. It hangs beautifully.
behind: You left me short in the arms. | I have let out my waistcoat of hope and taken in my wallet.
win: A clean seam. | It fits. | Made to measure.
lose: Cut on the bias, that one. | Moth. In everything I own. | I should have allowed more at the hem.
strong: One moment. My cuffs. | Yes. This one sits well.
weak: Let us see how it hangs. | A little more in the shoulder, perhaps.
fold: Not my cloth. | Offcuts.
tilt: I am coming apart at the seams, gentlemen, and you will all be wearing it. | Bring me the big scissors.
chat: Nobody has ever had two arms the same length. They cry when they hear it. | I buried a man in a suit he still owes me for. | Pockets tell you everything. I check.
bust: Down to my shirt. It is a very good shirt.
ask: A small advance against a coat. You would look well in a coat.
paid: Your money was in the pocket of a coat. The coat was yours, mended where you had not noticed it was torn.
short: He is a little short, and so, now, are your trousers. He has taken that off the bill.

@ quarry | Mr. Quarry | nobody has asked | v m | 16 58 14 38 2 97
is: Has never been seen arriving. Says eleven words a night and plays nine hands, and both are well chosen.
tell: He has only one tell. If he speaks before he bets, he has nothing.
hello: Evening. | You are in the light.
ahead: Again. | I kept your chair.
behind: You I remember. | Good. Sit.
win: Yes. | Mine. | Thank you.
lose: Hm. | Noted. | No.
strong: ... | ... ...
weak: Expensive, this one. | Think it over.
fold: No. | Pass.
tilt: Interesting. | Lock the door.
chat: Snow later. | Somebody followed me here. Not any more. | That clock is wrong.
bust: Tomorrow, then.
ask: Lend me. You will not regret it. You might regret not.
paid: You did not hear anybody come in. The money was on the kitchen table, in new notes, in order.
short: Part of it. A card with it says the rest is paid in another way. Nobody has troubled you since.

@ carrow | The Widow Carrow | widowed four times, never caught | v | 38 70 42 40 28 76
is: Buried four husbands and played the insurance back into the game. Bets the way they went: suddenly.
tell: She fingers the ring of whichever husband she is thinking of. If it is the third, she has it.
hello: Are you married? No matter. | I knew somebody with your chin. He is well out of it.
ahead: You are the cheapest one yet. | I do like it when they come back.
behind: You are not in my will. You are, however, in my diary. | I looked up where you live. Purely social.
win: He would have wanted me to have it. | How sad for you. | Another one gone so soon.
lose: I shall wear black. I was going to anyway. | You will want to be careful on the stairs. | Well. One cannot win them all. One can only outlive them.
strong: Poor Edmund. He had such faith. | This was the third one's. Lovely man.
weak: Do have some more tea. | How is your health, generally?
fold: Let the dead lie. | Not worth the funeral.
tilt: I have a trowel in this bag. | No more tea. No more manners.
chat: Lilies. Always lilies. You would think somebody would try something else. | The doctor said natural causes. He is a very natural doctor. | Insurance men have such trusting faces.
bust: I shall have to marry again.
ask: Tide me over, sweetheart. There is an estate being settled. There generally is.
paid: A black-edged envelope with your money in it and a sprig of something you are not going to touch.
short: Half of it. The probate is slow, she says. She asked if you were insured.

@ holt | Dr. Emeric Holt | struck off, still operating | v | 50 64 52 34 64 60
is: Steady hands, unsteady everything else. Cannot leave a pot alone while there is anything still moving in it.
tell: The hands shake when he has it. They are perfectly steady for a bluff, and for surgery.
hello: Say ah. No? Suit yourself. | Do you have both kidneys? Just making conversation.
ahead: You will find the scar fades. | I took out something you were not using.
behind: You left me open on the table. | I have been in a dark room thinking about you. It was the cinema, but still.
win: Clean incision. | We got it all. | Stitch them up.
lose: We lost him. Me. We lost me. | That should not have been there. | Clamp. Clamp! Oh, never mind.
strong: Cold in here, is it not? My hands. | Somebody hold this glass for me.
weak: Steady as a rock. See? | Scalpel.
fold: Nothing to be done for it. | Time of death, just now.
tilt: More. Cut deeper. | I was struck off for doing exactly this and I would do it again.
chat: They kept my name on the brass plate. Nobody could find a screwdriver. | You can do without more of yourself than you would think. | I still get cards at Christmas. Some of them from the living.
bust: Physician, heal thyself. With what?
ask: A small transfusion. You have plenty and I am very pale.
paid: He paid you back in the street and took your pulse while he was at it.
short: He has some of it. He has offered to take something out for the balance.

@ undine | Miss Undine | the hotel's longest guest | v | 34 46 40 46 22 84
is: Checked in for a weekend nine years ago. Pays by the month, in cash, in whatever she won here.
tell: She looks at the door when she wants you to call.
hello: You are standing in a draught. Everybody does, at first. | Room service sent you? No. Pity.
ahead: You paid for August. I spent it with the curtains open. | They changed my sheets with your money.
behind: I had to take the smaller room because of you. It has a view of the larger one. | They asked me about the bill. I gave them your name.
win: Put it on the room. | That is November. | How kind of the hotel.
lose: I shall have to stop having the eggs. | They will send up a letter. They fold it very small. | Oh. It was going so well.
strong: Is somebody at the door? | I thought I heard the lift.
weak: Do stay. The night is so long here. | I am in no hurry. I am never in any hurry.
fold: Do not disturb. | I will ring if I need it.
tilt: I will order everything on the menu. Twice. | Nine years. Nine years, and I have never once made a scene.
chat: There is a man on the fifth floor who only walks. Up and down. All night. | They repainted the lobby and thought I would not mind. | I have a key to every room. One collects things.
bust: I may have to go home. I wonder where they have put it.
ask: Until the first of the month. The desk is being so tiresome.
paid: The hotel sent a boy with your money, on a silver tray, under a cover.
short: She has sent what the desk would let her have, and a very good towel.
TEXT;
