<?php
/*
 * LMCodes: the households. Read by prowl_book() in engine/mods/ProwlHomes.php.
 *
 *     # id | plan | plot | what is drawn on the house | front lock, back lock | title | one line
 *     p Name | what you would notice | how they sleep (light, mid, deep), how fast they are (0 to 3), g if they would hold on to you | bedroom/where they sit
 *       | a weekday | saturday | sunday | the evening that is not like the others
 *     d Name | how much noise wakes it | the room it sleeps in
 *     k kind | the easy way in, as somebody would tell you        kinds: key, sash, coal, latch
 *     b what somebody would tell you | what you say if you are found, and what happens
 *     r room: things to take. ~ hidden, found only by looking slowly; ^ locked in something; * the thing that matters to them
 *     m id | thousandths of a day at the fence | name | what it looks like | the card they put in the window | what you hear after giving it back
 *     t something said about them (three)
 *     s room when | the scene | choice > what happens > effects | choice > what happens > effects      when: any, home, empty
 *       effects: n12 noise, q quiet, t5 minutes, +thing, k everybody sleeps deeper, w somebody wakes
 *
 * A day is written as hours and states: "0z 7h 8. 17.5h 23z" is asleep, up at seven, out at eight, home at half past five, asleep at eleven.
 * plan: T a terraced house, F a flat over a shop, V a big house. plot 0 to 11: a street has one household of each.
 */
return <<<'END'
# sergeant | T | 0 | curtain,flag | 3,2 | A sergeant, retired | Forty years on the force and a chair in the window.
p Mr. {s} | big, stiff in one knee, in the window from breakfast | light 0g | bed/parlour | 0z 6h 11. 12h 22.5z | 0z 6h 11. 12h 22.5z | 0z 7h 10. 12.5h 22z | 5 19. 23h
k coal | The coal hole has not had its bolt since the winter before last.
b He still thinks there is a night man on the beat called Tuffnell. | "Only Tuffnell, Sarge. Your back door was open." He says, "Good lad," and goes up again.
r hall: field topper
r parlour: tray hunter ~cigars
r kitchen: whisky caddy
r bed: ^signet *whistle
r back: boots typewr
m whistle | 4 | A police whistle | The ring is worn through. He had it on him the night his partner was shot. | WILL THE PERSON WHO HAS MY WHISTLE PLEASE BLOW IT. I shall not come out. I only want to know it is all right. | He blew it once, at six in the morning, in the back yard. Nobody complained.
t He writes down the number of every cab that stops here. He has eleven books of them.
t Thursdays he plays dominoes with the men he used to arrest.
t Take off your hat to him and he remembers you. Do not, and he remembers you longer.
s kitchen any | On the kitchen table is a ledger, open at today. "Man in dark coat, 4.10, looking at doors." It is not a bad likeness. | Tear the page out > One page fewer. He will count them; he numbers them. > n4 | Correct the spelling > "Suspicious" has an i in it that he missed. You cannot help yourself. > t2 q

# doctor | V | 1 | plate,lamp,ivy | 3,3 | A doctor and family | There is a brass plate, and a red lamp that is never quite off.
p Dr. {s} | tired, kind, washes his hands before shaking yours | light 2 | bed/study | 0z 7h 9.5. 13h 14. 18.5h 23.5z | 0z 8h 10. 13h 23.5z | 0z 9h 23z | 2 20.5. 23.5h
p Mrs. {s} | runs the house by a list on the kitchen door | mid 1 | bed/dining | 0z 7.5h 22.5z | 0z 8h 14. 17h 23z | 0z 9h 10. 12h 22.5z |
p the maid, Nell | nineteen, and reads until the candle goes | mid 3 | attic/kitchen | 0z 6h 22z | 0z 6h 14. 22h 23z | 0z 7h 13. 21.5h 22.5z |
k latch@study | The surgery door is left on the latch for anybody taken ill in the night.
b Half the street comes to that door at night, bent double. | You bend over and hold your side. "Surgery is through there," they say. "Sit down. I will get my bag." They go for the bag.
r hall: barom salver
r study: micros ^nurse camera
r dining: fishk teapot decanter
r kitchen: caddy ham
r bed: ^earrings hunter ~pearls
r back: atlas globe
r attic: *book jar
m book | 3 | A sixpenny notebook | Nell is teaching herself anatomy. The drawings are better than the ones downstairs. | LOST: a red notebook, of no value to anyone but me. I had got as far as the heart. NELL, at the doctor's, back door. | She has got as far as the lungs, and he has found her a place at the hospital school.
t He has never sent a bill to number three. Ask yourself why. I have.
t Tuesdays is the medical society. They drink more than the dockers.
t The wife has the only key to the good silver. She wears it.
s study any | A drawer of patients' cards. Your own name is on one of them. | Read it > "Sound as a bell. Lies about it." You put it back in its place. > t2 | Leave it shut > There are things a person is better off not knowing in somebody else's study. > q

# pawnflat | F | 2 | shop:LOANS,awning | 3,1 | Over the pawnshop | Three brass balls and a widow who can price you from across the road.
p Mrs. {s} | small, in black, a glass on a chain | light 0 | bed/sitting | 0z 6.5h 9. 18h 22z | 0z 6.5h 9. 21h 23z | 0z 8h 14. 18h 22z | 3 18.5. 21.5h
p Lionel, her son | thirty-five, and still told to wear a scarf | deep 2 | sitting/kitchen | 0z 8.5h 10. 18h 20. 23.5h | 0z 8.5h 10. 23.5h | 0z 11h 23z |
k sash | The yard window is propped with a hymn book. It has been, for years.
b Lionel brings home people he has met. They are always just leaving. | "Friend of Lionel's," you say. "I was just going." She says that they always are.
r shop: ~till gramoph cornet
r store: fiddle accordion badger
r sitting: dogs cameo candles
r kitchen: jar teapot
r bed: ^garnet ^bonds *ticket
m ticket | 2 | A pawn ticket, forty years old | Number 1. "One wedding ring, man's." It was never redeemed, and she never sold it. | A ticket was taken. It is number 1. We both know it is not worth anything. Ask yourself what I would give for it. | She gave Lionel the afternoon off. Nobody could remember her doing that before.
t She lends money on Saturdays and forgives nobody on Mondays.
t Wednesdays she sees her sister. They have not spoken since the war; they play patience.
t Lionel sleeps like a sack, and in the sitting room, so mind the settee.
s store any | A shelf of wedding rings, each on its own nail with its own name. | Put one back that has fallen > It rolls, and rings, and you catch it. That was the good part of your night's work. > n6 | Count them > Sixty-three. You stop looking at names after ten. > t3

# parrot | T | 3 | cage,boxes | 1,1 | A widow with a parrot | Mrs. {s} is not alone in the house, and it is the other one that talks.
p Mrs. {s} | seventy-one, and in slippers since the funeral | deep 0 | bed/parlour | 0z 7.5h 10. 11.5h 21.5z | 0z 7.5h 14. 16.5h 21.5z | 0z 8h 10. 12.5h 21z | 2 18.5. 21.5h
k key | The key is under the third flowerpot. The other two pots are for show.
b She leaves supper out for a nephew who went to sea. | "Is that you, Arthur?" You say that it is. "There is a pie," she says, and goes back to sleep. There is a pie.
r hall: barom ~caddy
r parlour: dogs seascape teapot
r kitchen: ham cruet
r bed: ^cameo *tapes locket
r back: ship ~map
m tapes | 3 | A gramophone record in a plain sleeve | You can hear the first line of it through the paper, nearly. It is a man, teaching a parrot to say her name. | To the gentleman who came on my night out. It is the black record with no label. You may keep the clock. MRS. {S}. | She plays it on Sundays. The parrot has started to answer back.
t Tuesdays is bingo at the Mission, and she has never once won.
t The bird was the captain's. It says what the captain said. Bring no children.
t She is as deaf as a post on the left, and she sleeps on the right.
s parlour any | A cage the size of a sentry box. One yellow eye opens. "WIPE YOUR FEET," says the parrot, in a dead man's voice. | Wipe your feet > You do it, on the rug, both feet. "GOOD LAD," it says, and puts its head away. > q t1 | Put the cloth over the cage > It is dark under there, and it says so, at some length. > n14

# newlyweds | T | 4 | boxes,pram | 1,2 | A young couple | Married in the spring. The curtains are up and the pictures are not.
p Mr. {s} | drives a tram, whistles until he reaches the gate | mid 3 | bed/parlour | 0z 5.5h 6. 15h 22z | 0z 5.5h 6. 15h 23z | 0z 9h 13.5. 17h 22z | 5 19. 22.5h
p Mrs. {s} | says good morning to everybody, so far | mid 2 | bed/kitchen | 0z 6h 8.5. 13h 22z | 0z 7h 10. 12h 23z | 0z 9h 13.5. 17h 22z | 5 19. 22.5h
k sash | The scullery window sticks open an inch. He is going to see to it on Sunday. He has said so since May.
b They bought every stick of it on the never-never, and one payment is late. | "About the wardrobe," you say. They go quite white, and shut the bedroom door, and whisper. You are left alone with the wardrobe.
r hall: coat
r parlour: wireless etching ~jar
r kitchen: toast caddy
r bed: ringbox ^mug
r back: sewing *shoes camera
m shoes | 2 | A pair of knitted shoes | Two inches long. One is finished. | Somebody took some knitting. It was only wool. If you have it, the left one was not done. No. {n}. | They have had a daughter. She has two shoes, and one of them is bigger than the other.
t They go dancing Fridays, and come home the long way.
t He is up before the birds. You could set a clock by him, and half the street does.
t Everything in there is new and nothing in there is paid for.
s bed any | A list, pinned up over the bed: PAINT WINDOW. FIX LATCH. BE KINDER TO MOTHER. The first two are not crossed out. | Cross out the third for them > It seems the sort of night for it. > q | Fix the latch > It takes four minutes and a hair pin. You will never tell anybody. > t4 q

# nightnurse | T | 5 | bike,boxes | 2,1 | A night nurse and her brother | The blinds are down all day, and there is a card on the bell.
p Sister {s} | walks like somebody who has been on her feet since the armistice | light 2 | back/kitchen | 0. 7.5h 9z 16h 20. | 0. 7.5h 9z 16h 20. | 0. 7.5h 9z 16h 23z | 7 20h 23z
p Mr. Joseph {s} | a clerk at the waterworks, sings bass | deep 1 | bed/parlour | 0z 7h 8. 17.5h 22.5z | 0z 8h 13. 18h 23z | 0z 8.5h 10. 12.5h 22.5z | 4 19. 22h
k key | It hangs on a string behind the letter box, so that she need not ring and wake him.
b Porters come from the hospital at all hours when they are short. | "They want you in," you say. "Ward six." She says a word that nurses know, and looks for her shoes.
r hall: *cap
r parlour: sheetm cornet mantel
r kitchen: caddy whisky
r bed: cuff signet stamps
r back: ^nurse locket ~jar
m cap | 2 | A soldier's cap | Too small for the brother. The name inside has been washed so many times that only the S is left. | Whoever has the cap: he was nineteen. I am not angry. I am on nights, so put it through the door before seven. | It was back on its hook when she came in. She stood in the hall for a good while with her coat on.
t She sleeps all day, and light as a cat. By day is no good. By night she is at the hospital.
t Mr. Joseph is in the choir, Thursdays. You can hear him from the canal.
t The card on the bell says NIGHT WORKER. The milkman carries his bottles past in his socks.
s kitchen any | A plate under a plate, and a note. "J. Eat this. You are getting thin. I am not to find it in the bin again. M." | Eat it > Cold mutton and pickle. It has been a long night, and nobody is getting thin on your account. > t4 q | Leave it > He will only put it in the bin. > q

# lodgers | T | 6 | bell,bike,cat | 1,1 | A lodging house | Five hats in the hall, and never the same five.
p Mrs. {s} | keeps the keys on her belt, and counts eggs | light 1g | parlour/kitchen | 0z 5.5h 10. 11.5h 22.5z | 0z 5.5h 10. 11.5h 23z | 0z 7h 15. 18h 22z |
p the lodger in the back | a commercial traveller in corsets | deep 1 | back/back | 0z 7.5h 8.5. 19h 23.5z | 0z 10h 12. | 0. | 2 19. 23h
p the lodger in the front | plays the trombone, for money when he can | deep 2 | bed/bed | 0. 2z 11h 18. | 0. 3z 12h 18. | 0. 2.5z 13h 18h 23z |
k latch@hall | The front door is never locked before two. There is always a lodger to come.
b Nobody in that house knows all the others. | "Room four," you say, with your sack. "New." They tell you that it is baths on Friday, and shut their door.
r hall: topper wallet coat
r parlour: ^rent nutmeg dogs
r kitchen: ham caddy
r bed: accordion metron *mute
r back: gown boots ~winnings
m mute | 2 | A trombone mute | A tin one, much dented, with a woman's name scratched inside it. | SOMEBODY HAS HAD MY MUTE. Until it is returned I shall practise without. This is not a threat, it is just how it is. FRONT ROOM. | The street slept, for the first time in nine days.
t She counts the hats at midnight. If there is one too many, she knocks on doors.
t There is a man in there who sells corsets, and a man who blows a trombone. Mornings are quiet.
t Rent day is Friday, and it does not go to the bank until Monday.
s hall any | Five hats on five pegs, and a sixth peg, empty. | Hang yours up > It looks well there. Anybody counting will count six and go to bed. > k | Try one on > A bowler. It comes down over your ears. You are seen by a cat. > t1

# bookie | T | 7 | plate,lamp | 3,2 | A bookmaker | "Turf Accountant", it says. The turf has a good deal to account for.
p Mr. {s} | rings on three fingers, sits facing the door | mid 1 | bed/parlour | 0z 9h 11. 18.5h 21. | 0z 9h 10. 20h 24z | 0z 11h 23z | 3 18.5h 23z
p a man called Teddy | does the asking; ears like dropped pastry | mid 3g | parlour/hall | 0h 3z 9h 11. 18.5h | 0h 3z 9h 10. 20h | 0h 3z 11h |
d Dividend | 20 | kitchen
k coal | There is a chute for the coal, and he has never been known to order any.
b Teddy only knows people by what they owe. | "I have come about what I owe," you say. Teddy is moved. "Tomorrow," he says. "He is asleep. It does you credit."
r hall: coat
r parlour: decanter horsepic ^winnings
r kitchen: whisky cigars
r bed: cuff ^signet fur
r back: ~bonds ^till *shoe
m shoe | 4 | A child's riding boot | One, very small, with the mud still on it. He has never mentioned a child. | IT IS A BOOT. You will know the one. There is no question of the money. I would take it kindly. {S}. | He has let two people off this week. Teddy is worried about him.
t Saturdays he is at the races until dark, and so is Teddy, and so is all the money.
t You want to know where the week's takings sleep? Same place Teddy does.
t The dog is called Dividend, because he has never seen one either.
s kitchen any | A dog the size of a sideboard opens one eye. It has a rosette on its collar: THIRD. | Congratulate it > It puts its chin on your boot. It is a while before you can have the boot back. > t3 q | Back away > It watches you do it. It has seen better. > n6

# baker | F | 8 | shop:BREAD,awning,chimney | 2,1 | Over the bakery | The one house in the street that gets up when you do.
p Mr. {s} | white to the elbows, sings to the dough | mid 2g | bed/store | 0z 2h 3. 12h 19z | 0z 2h 3. 13h 20z | 0z 7h 9. 12h 19z |
p Mrs. {s} | in the shop by six, and knows what everybody eats | mid 1 | bed/sitting | 0z 5h 6. 14h 21z | 0z 5h 6. 14h 21z | 0z 7h 9. 12h 21z | 3 18. 20.5h
k latch | The yard door is open from two, for the flour and the cat.
b They are always short of a boy to carry trays. | "I have come about the trays," you say. He puts one in your arms. It is some minutes before you can put it down.
r shop: till cruet
r store: ham honey ~caddy
r sitting: cuckoo wireless dogs
r kitchen: jar teapot
r bed: ^pearls brooch *tin
m tin | 3 | A biscuit tin full of somebody else's letters | They are all to "the girl in the bread shop". None of them is from Mr. {s}. | A tin has gone. Please read no further than the first one. They were very young. BREAD SHOP. | She has started putting an extra roll in, for people who look as though they may have done something decent.
t He is asleep by seven and up by two. If you come at four he is under your feet with a shovel.
t Mornings there is nobody upstairs at all. They are all down in the shop, or out with the cart.
t The best time to rob a baker is when you want bread. You will feel terrible, and it is delicious.
s kitchen any | Tomorrow's first loaf, under a cloth, still warm, with a slice gone. | Have a slice > You sit down to it. It is a mistake; you begin to like them. > t4 q | Do not > You will think about it for a week. > q

# banker | V | 9 | plate,ivy,lamp,flag | 3,3 | A banker | The hedge is cut with a ruler. So was he.
p Mr. {s} | gives way to nobody on the pavement | mid 1 | bed/study | 0z 7h 8.5. 18h 19.5. 22.5h 23.5z | 0z 8.5h 11. 16h 23z | 0z 9h 10.5. 13h 22z |
p Mrs. {s} | "At Home" on Wednesdays, and seldom otherwise | light 1 | back/dining | 0z 9h 11. 16h 19.5. 22.5h 24z | 0z 9.5h 14. 18h 20. 24z | 0z 9.5h 10.5. 13h 22z | 3 11h 24z
p Hobbs | the butler; has never been seen to arrive | light 2g | attic/kitchen | 0z 5.5h 23.5z | 0z 5.5h 23.5z | 0z 6h 14. 21h 22.5z | 4 14. 22.5h
k sash@dining | The dining-room window has a new catch on it, and Hobbs has never got the hang of it.
b Hobbs has been lending his room to a cousin, and nobody is to know. | "Cousin of Mr. Hobbs," you say. There is a very long silence. "The back stairs," it says at last, "are at the back."
r hall: salver barom topper
r study: ^bonds stamps ~cigars
r dining: tray candles fishk
r kitchen: port caddy
r bed: hunter ^cuff coat
r back: ^tiara fur earrings
r attic: *shine jar
m shine | 2 | A shoe-shine box | Old, home-made, and polished every week. The initials on it are the banker's. | A wooden box is missing from the top floor. It is of no value. The household would prefer that nobody ask about it. A generous sum. | He walked to the bank last week, and stopped, and had his shoes shined, and was seen to talk.
t Thursday is Hobbs's evening off. Nothing in that house gets locked properly on a Thursday.
t They dine out. They dine out so as not to dine in.
t He started with nothing. He will tell anybody that. He does not say what sort of nothing.
s dining any | The table is laid for tomorrow: two places, one at each end, eleven feet apart. | Move them together > It takes no time at all. It would have taken them years. > t2 | Pace it out > Eleven feet exactly. You feel you know them now. > t1

# brood | T | 10 | bike,boxes,cat,gnome | 1,1 | A family of seven | Boots on the step in order of size.
p Mr. {s} | a docker, sleeps as if dropped from a height | deep 2g | bed/kitchen | 0z 5h 5.5. 17h 21z | 0z 5h 5.5. 13h 14.5. 18h 22z | 0z 9h 12. 14h 21.5z | 6 19. 23h
p Mrs. {s} | has not finished a cup of tea in eleven years | light 2 | bed/kitchen | 0z 5h 22.5z | 0z 5h 15. 17.5h 22.5z | 0z 6.5h 10. 11.5h 22z |
p the children | five of them, end to end in two beds | mid 3 | back/parlour | 0z 7h 8.5. 16h 20z | 0z 7.5h 10. 17h 20.5z | 0z 8h 10. 11.5h 20z |
k latch | Nobody has shut that back door since the third one learned to walk.
b The father walks in his sleep. | You walk past with your arms out. "Back to bed, Dad," says somebody, and turns over.
r hall: boots alarm
r parlour: accordion bible ~jar
r kitchen: caddy gasm
r bed: locket *tooth
r back: snow pbooks bottleship
m tooth | 1 | A matchbox with a tooth in it | It says "FOR THE FAIRY. I want a horse or a drum." | DEAR BURGLAR you took my TOOTH it is no good to you it is MINE. from Maud age 6 PS the fairy will be cross with you not me. | She got the drum. The whole street now wishes that you had kept the tooth.
t There is always somebody up in that house. Always. I have checked.
t They have nothing in the world, and the door is open, and nobody has ever taken it.
t Sunday mornings they are all at chapel in a row, like a set of jugs.
s back any | A small girl is sitting up in the dark. "Are you the tooth fairy?" | Say that you are > "You are bigger than I thought," she says, and lies down, satisfied. You leave something under the pillow. You have to, now. > t2 q | Put a finger to your lips > She puts a finger to hers. It is a secret for nearly eight seconds. > n10

# clockman | T | 11 | clocks,chimney | 3,2 | A man with sixty clocks | They do not all agree, and he is waiting for them to.
p Mr. {s} | a glass in one eye, and always just about to be late | light 1 | back/parlour | 0z 6h 13. 15h 23.5z | 0z 6h 13. 15h 23.5z | 0z 6h 23z | 3 18.5. 22.5h
k coal | The coal hole is painted shut, but the paint is the only thing holding it.
b A man from the museum is expected. He has been expected for nine years. | "From the museum," you say. He takes your hand in both of his. He would like you to begin with the ones upstairs.
r hall: cuckoo alarm
r parlour: mantel carriage ^skeleton
r kitchen: caddy barom
r bed: hunter wristw ~ship
r back: ^nurse *watch
m watch | 5 | A tin watch, stopped | Ten past three. It is the only one in the house that is not going, and the only one by the bed. | One watch, not going. PLEASE DO NOT MEND IT. {S}, No. {n}. | He says that it lost no time at all while it was away. He told that to everybody, and laughed until he had to sit down.
t On the hour you could drive a coach through that house and nobody would hear.
t He goes out Wednesdays, to hear a lecture about time.
t He is a light sleeper until they strike, and then he is not.
s parlour any | It is a minute to. All round you, sixty small hammers draw back. | Wait, and move while they strike > It goes on for a minute and a half. You could have moved a piano. You nearly do. > t2 q k | Stop the nearest > It leaves a hole in the noise the shape of a clock. He will feel it in his sleep. > n12

# spinster | T | 0 | curtain,boxes,cat | 2,1 | Miss {s}, and her lace curtain | It is always moving, and there is never any wind.
p Miss {s} | thin, upright, a pencil on a ribbon | light 1 | bed/parlour | 0z 6.5h 10. 11h 23z | 0z 6.5h 10. 11h 23z | 0z 7h 10. 12h 22z | 4 18.5. 21h
k key | Inside the stone rabbit. She has told eleven people, in confidence.
b She writes letters to the newspaper about the noise, and signs them "A Friend". | "I came about your letters," you say. "The one about the drains was very fine." She makes tea. You have to drink it.
r hall: hatpin caddy
r parlour: teapot field fan
r kitchen: cruet honey
r bed: cameo *letters ^opal
r back: firsted ~stamps
m letters | 3 | Forty letters in one hand | They are to "A Friend". Somebody has been writing back. | To whom it may concern. I do not mind about the opal. MISS {S}. | The postman says there was one this morning, and she opened it in the street.
t If you have sneezed in this road she has the date.
t Thursday is the Ladies' Improvement. They improve until nine.
t She sleeps sitting up, so as not to miss anything.
s bed any | By the window there is a chart of the whole street, in coloured inks: who, when, with whom. | Study it > It is the finest work of its kind you have ever seen. You take off your hat to it. > t5 q | Add something > "No. 6, a giraffe, 2 a.m." It will keep her busy until Christmas. > t2

# dentist | V | 1 | plate,lamp | 3,2 | A dentist | You can hear the house from the pavement, between two and four.
p Mr. {s} | soft hands, hums to cover the drill | mid 1 | bed/study | 0z 7h 9. 12h 14. 17h 23z | 0z 8h 9. 13h 23.5z | 0z 9h 14. 18h 22.5z | 1 19.5. 23h
p Mr. Aubrey | his friend, who paints, and has lived in the attic for twenty years | light 2 | attic/dining | 0z 10h 14. 16h 24z | 0z 10h 19. 24z | 0z 10h 14. 18h 23.5z | 1 19.5. 23h
k sash | Mr. Aubrey smokes out of the pantry window and never shuts it.
b People in pain come at any hour, holding their faces. | You hold your face. "Oh, you poor thing," says somebody, and goes to put the gas on.
r hall: etching barom
r study: ^signet micros ~snuff
r dining: candles decanter seascape
r kitchen: whisky ham
r bed: hunter ^cuff
r back: gramoph topper
r attic: *portrait2 mask fan
m portrait2 | 6 | A small painting of a man asleep in a chair | On the back it says "He never sat still for me but once." | A small picture, unfinished. I have others but I was younger when I did that one. A., top floor. | It hangs in the waiting room now, where anybody can see it. Nobody has said a word. Everybody has seen it.
t Mondays they go to the opera, and argue about it all the way home.
t He puts a gold tooth in the plate at chapel if he has had a good week.
t The attic light is on until all hours. Paint does not dry any faster for being watched.
s study any | The chair. Leather, brass, a little basin. You find that you have sat down in it. | Stay a moment > It is really very comfortable, once you know that nobody is coming. > t4 q | Get out of it > Your legs have done it before you decide. The basin goes over. > n12

# florist | F | 2 | shop:FLOWERS,awning,boxes | 1,1 | Over the florist | Lilies in the window. They have sent them to everybody you ever knew.
p Miss Oriel {s} | green thumbs, a black dress, a very good memory for funerals | mid 2 | bed/sitting | 0z 4.5h 5. 8h 9. 18h 22z | 0z 4.5h 5. 8h 9. 19h 23z | 0z 9h 11. 17h 22z | 5 19. 23h
p her father | was the florist; now he is mostly the chair | deep 0 | sitting/sitting | 0z 8h 21z | 0z 8h 21z | 0z 9h 21z |
k latch | The yard gate and the shop door are on one bolt, and the bolt is a daffodil cane.
b Wreaths come at night, for the morning. Somebody always brings the ribbon. | "Ribbon," you say. "Black or purple?" says the old man, quite awake. You say black. He nods. He was always good at this.
r shop: till glassp ~wallet
r store: honey jar
r sitting: ^bonds dogs wireless
r kitchen: teapot whisky
r bed: opal ^brooch *press
m press | 3 | A book of pressed flowers | One from every wreath, with the name under it. There are two pages stuck together. | THE BOOK OF FLOWERS. It is not a pretty thing and I should not have shown it to people. But there is only one of it. O. | There is a flower in it now that did not come from a wreath. She will not say who gave it to her.
t The old man never goes out. You may take that as read. But he sleeps like the customers.
t She is at the market before five, and back by eight with her arms full.
t Fridays she goes to the pictures by herself and cries at the comic ones.
s shop any | Cards, ready to be written on. WITH DEEPEST SYMPATHY. There is a pen. | Leave one for them > It seems the least you can do. It is, in fact, the least you can do. > t2 q | Smell the lilies > They smell of somebody's uncle. You sneeze. > n13

# captain | T | 3 | flag,barrel | 2,1 | A ship's captain, ashore | He walks up and down the bedroom. It is exactly as long as a bridge.
p Captain {s} | eighty, and has the watch from midnight | light 0 | bed/bed | 0h 4z 11h 14. 17h 22z | 0h 4z 11h 14. 17h 22z | 0h 4z 11h 22z | 2 17. 22h
d Bosun | 60 | hall
k sash | He sleeps with every window open. He says that he can smell the weather.
b He is waiting for a relief. | "Eight bells, sir," you say. "I have the watch." He looks at you for a long time, and salutes, and lies down. He has been on duty for thirty years.
r hall: barom map
r parlour: ship bottleship ^sextant
r kitchen: whisky ham
r bed: field *log
r back: netsuke mask ~jade
m log | 4 | A ship's log | The last entry is unfinished: "4 a.m. Lights to starboard. I have ordered" | One log book, SS Marigold. To the finder: it is not that I need reminding. It is that nobody else was there. | He has finished the entry. It is one word long. He will not tell anybody what it is.
t He keeps ship's hours. Awake at midnight, awake at two. Try him at breakfast.
t The dog is older than he is, and hears about as much as the doormat.
t Tuesdays he sits at the harbour office and is in the way.
s bed any | On the wall there is a brass speaking tube. It goes nowhere. Something in it says, "Report." | Say, "All quiet, sir" > There is a grunt of satisfaction from somewhere in the plaster. > q | Put the cork in > It whistles. Of course it whistles. That is what the cork is for. > n16

# teacher | T | 4 | bike,books | 1,1 | Two schoolteachers | They mark each other's shopping lists.
p Mr. {s} | geography, elbows gone at the elbows | mid 2 | bed/parlour | 0z 7h 8. 16.5h 23z | 0z 8.5h 14. 17h 23.5z | 0z 9h 23z | 4 19. 22h
p Mrs. {s} | arithmetic, and she has counted the spoons | light 2 | bed/back | 0z 6.5h 8. 16.5h 23z | 0z 8h 14. 17h 23z | 0z 9h 23z | 4 19. 22h
k key | It is on the lintel, where the tall one can reach it and the children cannot.
b Boys come to climb in for the examination papers. It happens every term. | "Please, sir," you say, as high as you can. "See me on Monday," says a voice, not getting up.
r hall: globe caddy
r parlour: atlas chess pbooks
r kitchen: toast jar
r bed: wristw ^locket
r back: typewr ~firsted *slate
m slate | 1 | A slate with a sum on it | The sum is wrong. Beside it, in another hand, very small, it says "nearly". | A slate. The sum on it is 7 x 8. PLEASE DO NOT CORRECT IT. No. {n}. | It is on the wall at the school now. When somebody gets a sum wrong they are sent to look at it, and come back feeling better.
t Out by eight, back at half past four, and you could teach the trams from them.
t Thursdays they take the evening class, for grown men who never learned to read.
t Mrs. {s} hears a dropped pin, and can tell you which child dropped it.
s back any | Forty essays: "What I Did On My Holidays". One begins, "My dad went on the roofs again". | Read it to the end > It is a good description. It is a very good description. You wonder which school. > t4 | Give it full marks > In red. The boy can write. > t1 q

# watchman | T | 5 | lamp,barrel | 2,1 | A night watchman | He guards a warehouse from people like you, and leaves his own door to luck.
p Mr. {s} | a lamp, a flask, a bad chest | deep 1 | bed/kitchen | 0. 6.5h 8z 15h 21. | 0. 6.5h 8z 15h 21. | 0. 6.5h 8z 14h 22z | 7 14h 22z
p Mrs. {s} | takes in washing, and what goes with it | light 2 | bed/kitchen | 0z 7h 9.5. 12h 22z | 0z 7h 9.5. 12h 15. 18h 22z | 0z 8h 11. 13h 22z | 1 19. 22h
k coal | The coal plate lifts. The boy next door gets his ball back that way.
b Other people's washing is always being called for. | "Number four's sheets," you say. "In the basket," she says. "Tell her there is a hole in one, and I did not put it there."
r hall: boots
r parlour: sewing mantel ~caddy
r kitchen: gasm whisky ham
r bed: wallet ^garnet
r back: gown coat *vest
m vest | 1 | A boy's football jersey | Number 7, washed until you can see through it. It has not been worn for a good while. | It is a football shirt. I had only that minute ironed it. No. {n}. | It was on the line on Monday with the rest, where the whole street could see it, blowing about as though there were somebody in it.
t He is out all night, and she sleeps with one ear open for him. It is a big ear.
t Mondays she goes to her club, and it is ten before she is back.
t He told me he has not caught anybody in nineteen years. He told me that as if it were good.
s kitchen any | Washing, hung from wall to wall, in the dark. Something damp puts an arm round your neck. | Stand still until it lets go > It is a nightshirt. You part as friends. > t1 q | Fight it > You win. The clothes horse does not. > n18

# music | T | 6 | plate,bell,cat | 2,2 | A teacher of the pianoforte | Scales until six. The dog across the road has learned them.
p Madame {s} | rings, scarves, a cane for the wrists | light 1 | back/parlour | 0z 8h 12. 13h 23.5z | 0z 9h 19. 24z | 0z 10h 15. 18h 23z | 3 19. 23h
p a pupil who boards, Felix | seventeen, a genius, eats like a horse | mid 3 | bed/parlour | 0z 9h 11. 14h 22.5z | 0z 10h 12. 17h 24z | 0z 11h 22.5z | 3 19. 23h
k sash | The back window is open for the cat, whose name is Pedal.
b There is a gentleman who used to call on her, very late, by way of the kitchen. | You say nothing, and bow. "After eleven years," she says from the stairs. "Go away, Rudolf." You go away, Rudolf.
r hall: *baton
r parlour: metron sheetm fiddle
r kitchen: ham port
r bed: cornet pbooks ~wallet
r back: fur ^pearls wallpic
m baton | 4 | A conductor's baton | Broken and glued. She says that she broke it over a tenor. | A small stick. The thief will have thought it was nothing, which is what the critics said. MADAME {S}. | She beat time with it out of the window on Sunday morning, and two milk carts and a tram went by in three-four.
t Lessons all day. A mouse could not get in between two scales.
t Wednesdays is the concert at the Rotunda. She goes to hiss.
t The boy sleeps through trams, thunder and himself.
s parlour any | The piano is open. In the dark the keys look like something smiling. | Play one note, very low > It goes on for longer than you would believe. So do you, afterwards, in the silence. > n11 | Close the lid > Softly, on both hands. She would have hit you with the cane. > t1 q

# forger | T | 7 | chimney,lamp | 3,3 | A sign writer | He does a lovely capital S. He does lovely everything. That is the trouble.
p Mr. {s} | ink in the cracks of his fingers, and a green eyeshade | light 2 | back/back | 0h 4z 12h 15. 17h | 0h 4z 12h 15. 17h | 0h 4z 13h 19. 22h | 1 17. 21h
k latch | There is a second door behind the water butt. It is for other people like you.
b The trade comes to that house after dark, and never gives a name. | "Collecting," you say. "It is not dry," he says. "Tuesday." He goes back to his lamp and has forgotten your face already. He makes a point of it.
r hall: topper
r parlour: icon etching ^bonds
r kitchen: whisky caddy
r bed: ~bonds coat signet
r back: map *deed stamps
m deed | 5 | A birth certificate | It is the only one in the house that is real. The name on it is not Mr. {s}'s. | A PAPER has been taken from this house. I could make another. I would know. {S}. | He sent you something: a library ticket, in your name, from a library that burned down. It is beautiful.
t He works all night with the blind down. He is at the tea room from three to five, like a gentleman.
t Mondays he takes his mother out. She thinks that he is in insurance.
t Do not take paper from that house. How would you know?
s back any | On the desk, under the lamp, there is a pass in your own name. The photograph is even flattering. | Pocket it > You will never dare to use it. It is nice to have been thought of. > t1 | Leave it > It may not be for you. You do not look for long at the reason it says. > q

# barber | F | 8 | shop:SHAVES,awning | 1,2 | Over the barber's | He hears everything, and has a razor at the throat of whoever is saying it.
p Mr. {s} | a white coat, a comb, other people's business | mid 2 | bed/sitting | 0z 7h 8.5. 19h 23z | 0z 7h 8. 20h 24z | 0z 10h 13. 17h 23z | 2 19.5. 23h
p Mrs. {s} | does the wigs | mid 1 | bed/kitchen | 0z 7h 10. 13h 23z | 0z 7.5h 10. 13h 24z | 0z 10h 13. 17h 23z | 2 19.5. 23h
k key | It is on the hook inside the letter box of the shop. Every barber's boy there has ever been knows that.
b He cuts one customer's hair at night, because the man is supposed to be dead. | You pull your collar up. "Not tonight," he whispers. "She is awake. Mind how you go. You look well."
r shop: ~till topper cuff
r store: whisky cigars
r sitting: decanter gramoph seascape
r kitchen: caddy cruet
r bed: ^garnet wristw *lock
m lock | 2 | A curl in an envelope | "First cut. He never cried." It is dated, and it has never been posted. | AN ENVELOPE. It had some hair in it. You can see how we might have a lot of hair, but not that hair. | He gave free haircuts all Saturday and would not say why. There are some very short people in the street.
t Tuesdays they are at the dogs, the pair of them, and she picks.
t Eight in the morning until seven at night there is nobody upstairs but the wigs.
t He told me, over a hot towel, about a man who is supposed to be dead. I have said too much.
s store any | Forty heads on forty stands, all facing you, all with beautiful hair. | Straighten one that is crooked > It is better. They all look grateful. > t1 q | Turn them round > It takes three minutes, and you feel no better. Now they are all pretending not to look. > t3

# collector | V | 9 | ivy,lamp,flag | 3,3 | A colonel with a collection | He brought it all home. Nobody ever asked him to whom it belonged.
p Colonel {s} | one lung, two sticks, three wars | light 0 | study/study | 0z 9h 23z | 0z 9h 23z | 0z 9h 10.5. 12.5h 23z | 6 18. 22h
p Miss Ada {s} | his daughter, forty, and reads the shipping times | mid 2 | bed/dining | 0z 7.5h 11. 13h 23z | 0z 7.5h 14. 18h 23z | 0z 8h 10.5. 12.5h 22.5z | 6 18. 22h
d Havoc | 24 | hall
k coal | There is an ice-house door behind the laurels. It comes out in the kitchen, under the sink.
b He was a prisoner once, and it was a guard who let him go. | You say, very quietly, "Go on, then, sir. Quick." He looks at you, and the years go out of his face. He turns round and walks back to bed like a free man.
r hall: *drum topper
r study: jade ^egg field
r dining: tray port mask
r kitchen: caddy ham
r bed: ^opal pbooks jar
r back: netsuke icon ~fan
r attic: badger map
m drum | 5 | A small drum | Goatskin, much mended. A card on it: "taken at the river". Under that, in a woman's hand, "ask him from whom". | A drum has left this house. My father wants it back. I am not sure that he should have it. ADA {S}. | She has written to the place by the river. There was a stamp on the answer that nobody at the post office had ever seen.
t Saturdays there is a dinner for the regiment. There are four of them left.
t The old man sleeps downstairs, in the study, with the best of it. That is on purpose.
t Miss Ada has a trunk packed. It has been packed for eleven years.
s hall any | A suit of armour. As you go by, it says, "Halt." | Halt > Nothing else happens. After a time you notice the speaking tube, and the dog, and the dog's expression. > t2 q | Salute it > You catch it on the elbow. It salutes back, in pieces. > n22

# twins | T | 10 | boxes,bell,gnome | 2,1 | Two sisters and a brother-in-law | One married him. Nobody in the street is certain which.
p Miss Pearl {s} | in blue | mid 1 | back/kitchen | 0z 7h 14. 16h 22z | 0z 7h 14. 17h 22.5z | 0z 8h 10. 12.5h 22z | 5 19. 22h
p Miss Opal {s} | in blue as well | light 1 | bed/parlour | 0z 7h 10. 12h 22z | 0z 7h 14. 17h 22.5z | 0z 8h 10. 12.5h 22z | 5 19. 22h
p Mr. Percy | says "yes, dear", in both directions | deep 1 | parlour/parlour | 0z 8h 9. 18h 21z | 0z 9h 12. 18h 21z | 0z 9h 21z | 5 19. 23h
k key | There is one under each boot scraper, because they had a disagreement.
b Mr. Percy is not sure how many people live there. | "Yes, dear," you say. "Yes, dear," says Mr. Percy.
r hall: barom topper
r parlour: dogs mantel whisky
r kitchen: teapot caddy
r bed: ^earrings brooch ~jar
r back: ^earrings brooch *plait
m plait | 1 | Two plaits in one ribbon | One is a little darker. You would have to know them very well. | They are the only thing we have never argued about. NO. {n}, both of us. | They have had a photograph taken with it, one at each side. In the picture you can see which is which. They have hidden it.
t Friday is whist. They have been barred from two clubs for signalling.
t They had words in the spring, and there is a chalk line down the middle of the kitchen.
t If you have stolen from one of them, you will have to steal the same from the other. It is only fair.
s kitchen any | There is a chalk line down the middle of the floor, over the table, and up the other wall. | Walk along it > Heel and toe. You belong to neither side. It is a strangely quiet way to cross a room. > t1 q | Rub a piece out > A yard of open frontier. You will hear about it from here to the canal. > t2

# medium | T | 11 | bell,plate,cat | 1,1 | A medium | The dead come through on weekdays, by appointment.
p Madame Zora | born {s}, in the next street | mid 1 | bed/parlour | 0z 10h 14. 16h 24z | 0z 10h 14. 16h | 0z 11h 16. 19h 23z | 4 12h 16. 17h 24z
p her sister, Joan | lives in the cupboard, professionally | deep 2 | back/kitchen | 0z 9h 12. 15h 23z | 0z 9h 12. 15h | 0z 11h 16. 19h 23z |
k latch | The side door does not lock. A spirit has to be able to get in.
b She has never seen a ghost, and is waiting. | You say nothing at all. You raise one arm. "Oh," she says. "Oh, thank God." She is crying. You go through the wall, or it may have been the door.
r hall: hatpin caddy
r parlour: glassp ^winnings fan
r kitchen: whisky honey
r bed: opal gown ~mattress
r back: gramoph *glove metron
m glove | 1 | A child's glove | It is on a stick. Joan wears it when somebody asks for a child. The inside is worn. | One white glove. Without it I have had to tell people the truth. Business is slow. MME. ZORA. | She still tells people the truth, some days. She says that it frightens them more, and that they come back.
t Saturday is the big circle. The table goes up at nine, and comes down about one.
t They sleep till ten. You would too, if you had been the dead all night.
t She told me I would meet a stranger. Then you came in.
s parlour any | A round table, a red lamp, seven chairs. As you pass, the table knocks once. | Knock back, twice > There is a pause. Under the table somebody whispers, "Joan, it's working." There is nobody under the table. > q k | Look under it > A string, a pedal, and a sleeping cat, which was sleeping. > n12

# invalid | T | 0 | curtain,bell | 2,2 | A man who is not getting up | He has a bed in the front room and a mirror on an arm. He can see round corners.
p Mr. {s} | in bed since the accident; it was not a bad accident | light 0 | parlour/parlour | 0h 1z 9h | 0h 1z 9h | 0h 1z 9h |
p Mrs. {s} | up and down those stairs since the accident | deep 2 | bed/kitchen | 0z 6.5h 9. 13h 22z | 0z 6.5h 9. 13h 22z | 0z 7h 10. 13h 22z | 4 18.5. 21.5h
k key | Mrs. {s} keeps it down the drain pipe, on a string, for the nurse.
b He can walk. He walks about the house when she is asleep. | You both stand there. "You have not seen me," says Mr. {s}, "and I have not seen you." It is the best bargain either of you will ever make.
r hall: topper boots
r parlour: field ~whisky chess
r kitchen: caddy ham teapot
r bed: ^garnet sewing jar
r back: camera *shoes2 cornet
m shoes2 | 2 | A pair of dancing shoes, men's | The soles are worn, and there is fresh mud on them. | Dancing shoes, size 9. I would be glad to know how they came to be muddy. MRS. {S}. | They were seen at the Palais on Saturday, both of them, and she led. He has got rid of the mirror. No, he has not.
t He is awake till one with that mirror. Nothing crosses this road without crossing him.
t She works mornings, and Thursdays she goes to her prayers, and prays for patience.
t It is a funny thing. He has been in bed six years, and his boots want soling.
s back any | A wardrobe, a wind-up gramophone, and on the floor in chalk the steps of a tango. | Follow the steps > Slow, slow, quick quick, slow. You are rather good. The boards take it well. > t3 q | Scuff them out > They have been drawn again so many times that they are in the wood. > n5

# judge | V | 1 | plate,lamp,ivy,flag | 3,3 | A judge | You may have met.
p Mr. Justice {s} | says very little at home either | mid 1 | bed/study | 0z 7h 9.5. 17h 19.5. 23h 24z | 0z 9h 12. 17h 23.5z | 0z 9h 10.5. 12.5h 22z | 3 17h 24z
p Mrs. Cope | the housekeeper, who heard all of that | light 2g | attic/kitchen | 0z 6h 14. 16h 22.5z | 0z 6h 14. 22h 23z | 0z 6.5h 10.5. 12.5h 22z |
k sash@study | The study window. He has it open for his cigar, and tells Mrs. Cope that he does not.
b He lets a young man in by the garden door on some nights, and it is his son, and there was a quarrel. | "It is me," you say, in the dark. "You will want money," he says after a while. "On the hall table. As usual. You might stay, once."
r hall: ~wallet salver coat
r study: ^bonds cigars folio
r dining: candles port apostle
r kitchen: caddy ham
r bed: hunter cuff ^signet
r back: horsepic ^miniature
r attic: trophy pbooks *black
m black | 4 | A square of black silk | He has to put it on his head to say certain words. There are nineteen small stitches along the hem, in red. | From No. {n}. An article of court dress. It should not be possible to steal it. It should not have been possible to use it. | He has retired. They gave him a clock. The black square was not among the things that he handed in.
t He dines at his club every night but Wednesday, and nobody sits with him.
t Mrs. Cope sleeps at the top with a poker. I would not be the first to find out.
t He gave my cousin six months, and sent the wife something every week, and thinks we do not know.
s study any | The desk. A file, with a pink ribbon, and a name on it that you know very well. It is a friend's. | Read it > It is thin. It is much thinner than you had been told. You will sleep better. > t4 | Lose a page of it > One page, up the chimney. You will never know whether it was the right one. > t1 n3

# tobacco | F | 2 | shop:TOBACCO,awning,cat | 2,1 | Over the tobacconist | He smells like Christmas, and coughs like February.
p Mr. {s} | knows what everybody smokes, and since when | mid 1 | bed/sitting | 0z 6h 7. 19.5h 22.5z | 0z 6h 7. 20h 23z | 0z 8h 9. 13h 22z | 4 19.5. 22.5h
p Mrs. {s} | does the crossword in ink | light 1 | bed/kitchen | 0z 7h 9. 12h 15. 18h 22.5z | 0z 7h 9. 12h 15. 18h 23z | 0z 8h 13.5. 17h 22z |
k coal | There is a hatch in the yard for the barrels. The padlock on it is made of tin.
b He sells something under the counter that is not tobacco, and people come for it after hours. | "The other sort," you say. "Shop," he says, "not house. How many times?" He goes down to get it. You do not wait.
r shop: till cigars snuff
r store: port whisky ~winnings
r sitting: chess wireless ^stamps
r kitchen: cruet jar
r bed: wristw *case ^locket
m case | 4 | A cigarette case with a dent in it | It is a dent that would have been a hole in somebody. | A tin cigarette case, bent. Ask any man of my age why I should want it. TOBACCONIST. | He gave up smoking on the strength of it. He is impossible.
t They shut at half past seven, and he counts the till, and then he counts it again.
t She goes out from three until six. It is called shopping.
t Thursdays he sings in a cellar with some Hungarians.
s sitting any | A crossword, nearly done, in ink. "Uninvited guest, 7 letters." She has B, blank, R, G. | Fill it in > You use her pen. It is honestly the least that you can do for her. > t1 q | Leave her the pleasure > She will get it by morning. She will get it in quite a new light. > q

# goldfish | T | 3 | bell,bike | 2,1 | Mr. {s}, and a goldfish | He says good night to it. You can see that from the road.
p Mr. {s} | buttoned up to the neck; a cashier, a bachelor, a cardigan | mid 1 | bed/parlour | 0z 7h 8.5. 18h 22.5z | 0z 8h 10. 12h 23z | 0z 9h 14. 16.5h 22z | 5 18. 23.5h
k sash | He airs the scullery for exactly the same hour every day, and forgets.
b He has been taking money from the till at work, a very little, for nineteen years. | "Mr. {s}," you say, "it is about the till." He sits down on the stairs. "I have it all written down," he says. "Would you like to see?" You say that another time will do.
r hall: caddy
r parlour: *fish wireless atlas
r kitchen: toast cruet
r bed: ~mattress ^cuff boots
r back: typewr stamps
m fish | 1 | A goldfish, in a jam jar | It has a very small castle. It looks at you, and forgets you, and looks at you. | He answers to Gerald. He does not answer, but he turns round. TEPID water. Please. | Gerald is back in the window. He has been told all about it, and was as shocked as if he had never heard it before.
t Fridays he puts on a clean collar and is not back until half past eleven, and he looks happy.
t You could rob that man for a week, and he would apologise for the state of the drawers.
t He leaves at half past eight. I have never seen him run, and I have never seen him late.
s kitchen any | A supper tray for one, laid for tomorrow: one egg cup, one spoon, one small paper hat. | Put the hat on > It is somebody's birthday. It might as well be yours. > t1 q | Put another egg cup beside it > He will wonder about that for years. He will hope. > n4

# seamstress | T | 4 | plate,boxes | 1,1 | A dressmaker and a sailor | He is home one week in five, and the whole street knows which.
p Mrs. {s} | pins in her mouth, says what she likes round them | mid 2 | bed/back | 0z 6.5h 10. 12h 23z | 0z 7h 10. 13h 24z | 0z 9h 14. 16h 22.5z | 3 18.5. 22h
p Mr. {s} @5 | a stoker, brown to the collar | deep 3g | bed/kitchen | 0z 10h 12. 15h 19. 23.5h 24z | 0z 11h 14. 24z | 0z 11h 14. 16h 23z |
k latch | The back door is on the latch when his ship is due, and she can never remember when it is due.
b She has a brother that the husband has not met. | "I am the brother," you say. He shakes your hand until your teeth meet. "She never said that you were so quiet," he says. "Stay to breakfast." You say you are expected.
r hall: coat ~wallet
r parlour: gown fan ^garnet
r kitchen: caddy whisky
r bed: locket mask cameo
r back: sewing *veil brooch
m veil | 3 | A wedding veil, half made | For somebody who came for one fitting and did not come back. She works on it on Sundays all the same. | Lace, about four yards. It is not mine; I am only keeping it. She may still come. MRS. {S}, dressmaker. | A young woman came for it, eleven years late, with grey in her hair. It needed letting out. They both laughed so much that they had to stop pinning.
t When he is ashore he sleeps like cargo.
t Wednesdays she takes the work round to the big houses, and has a look at them.
t She will tell you who has put on weight. It is not always food.
s back any | A dummy in a ball gown stands in the window with its arms out. | Take a turn with it > Once round the cutting table. It follows beautifully. > t2 q | Hang your hat on it > From the road it is a lady receiving a gentleman. By noon everybody will have heard. > t1

# printer | T | 5 | plate,bike | 2,1 | A newspaper compositor | He reads tomorrow upside down and backwards, every night.
p Mr. {s} | black thumbs; squints at you as if you were a proof | deep 2 | bed/parlour | 0. 5.5h 7z 14h 19. | 0. 5.5h 7z 13.5h 23z | 0z 9h 19. | 3 14h 17. 18h 19.
p Granny {s} | does not hold with him, or it, or you | light 0 | back/parlour | 0z 7h 21z | 0z 7h 21z | 0z 7h 10. 12.5h 21z | 4 13.5. 16h
k latch | He comes in at half past five with his hands full, so the back door is never shut.
b She thinks that everybody who comes in at night is from the paper. | "Late edition," you say. "Who is dead?" says Granny. You tell her a name. "About time," she says, and is asleep before you can feel bad.
r hall: boots caddy
r parlour: bible dogs ~whisky
r kitchen: jar teapot
r bed: pbooks wristw typewr
r back: ^brooch hatpin *type
m type | 2 | Eleven pieces of lead type | They make a name, backwards. He has carried them in his waistcoat since he was an apprentice. | LOTS: 11 small pieces of lead. Tehy are only worht somthing in one order. No. {n}. | He set the name on the front page, very small, at the bottom, where only one person would know to look. She looked.
t He is out all night, but Granny is not, and Granny is the one to worry about.
t Granny goes to have her feet seen to on Thursdays, after dinner.
t He told me who had won the two-thirty. It was last Tuesday's.
s parlour any | Tomorrow's front page is on the table, damp. LOCAL MAN DENIES EVERYTHING. | Read on > It is not you. It could be you. It is remarkable how much of it could be you. > t2 q | Turn it over > There is a crossword, a recipe for liver, and the tides. The world goes on. > q

# actors | T | 6 | bell,plate,gnome | 1,1 | A theatrical boarding house | Everybody in it is resting, and nobody gets any rest.
p Miss Delia {s} | has played queens, in towns that had one theatre | mid 1 | back/parlour | 0. 1h 2.5z 11h 13. 15h 18.5. | 0. 1.5h 3z 11h 12.5. | 0z 12h 23z | 1 11h 23z
p the Great Bardolini | saws people in half; can never find the saw | mid 2 | bed/bed | 0. 1h 3z 12h 14. 16h 18. | 0. 2h 4z 12h 13. | 0z 12h 15. 18h 24z | 1 12h 24z
k key | It is in the mouth of the gnome. The gnome is a prop.
b They run lines at all hours, and one part has not been cast. | "My lord," you say, "the carriage waits." There is a pause. "Louder," says a voice from the stairs, "and mean it." You say it again. You are told that they will let you know.
r hall: topper mask
r parlour: gramoph portrait ^cameo
r kitchen: ham port caddy
r bed: ~winnings *saw cuff
r back: gown fur tiara
m saw | 3 | A magician's wand | It has been snapped and splinted and snapped again. It says "Property of Papa". | THE WAND. Without it I have only skill. It is not enough. It was never enough. BARDOLINI (Great). | He made your footprints vanish off the back step. He swept them, but it was well meant.
t Curtain is at seven. From half past six to one in the morning that house is as dark as the gallery.
t Sundays and Mondays there is no show, and they are all at home, acting.
t The tiara is paste. Or she tells people that it is paste.
s bed any | A tall cabinet, painted with stars. Something inside it moves. | Open it > Two doves, a rabbit, and a very small assistant, asleep, standing up. You close it again. > t1 q | Knock > It knocks back. It goes on knocking. You have started something. > n15

# fixer | T | 7 | lamp,cat | 3,1 | A man who knows a man | No plate and no bell. People just seem to arrive.
p Mr. {s} | camel coat, soft voice, hard friends | mid 2 | bed/parlour | 0. 3z 12h 16. 19h 21. | 0. 4z 13h 15. | 0. 3z 13h 24z | 2 12h 24z
p old Mrs. {s} | his mother; thinks he is in furniture | light 0 | back/kitchen | 0z 7h 11. 12.5h 21z | 0z 7h 11. 12.5h 21z | 0z 7h 9. 11h 21z | 4 14. 17h
k sash | He climbs in at the kitchen himself, so as not to wake her.
b His friends come and go, and she feeds them. | "Friend of your boy's," you say. "They are all so thin," says old Mrs. {s}, and cuts you some cake. You leave with it. You leave with rather more than that.
r hall: coat wallet
r parlour: decanter cigars ^bonds
r kitchen: ham ~caddy
r bed: ^signet boots fur
r back: bible *teeth pearls
m teeth | 1 | False teeth, in a glass | They are smiling. | He says that you will know who you are and that it can all be settled. I only want them for Sunday. MRS. {S}. | He came into the bar and stood a drink to "whoever it was", and looked at each of us in turn, smiling. It was the same smile.
t He is out from nine at night until three, and what he does then he does to people.
t She is in bed by nine with her teeth out, and hears the grass grow.
t I would not do that house. I am only saying. If you do that house, I did not tell you when.
s hall any | On the mat is a parcel. It has your street on it, and no name. It is ticking, very slightly. | Pick it up > It is an alarm clock, gift-wrapped, for his mother. You find that you have aged. > t1 +alarm | Step over it > The longest step that you have ever taken. > q

# fishshop | F | 8 | shop:WET FISH,awning,cat | 1,1 | Over the fishmonger | The cats of the whole ward pass by here on their way to anywhere.
p Mr. {s} | forearms like hams, the only man in the street who is happy | mid 2g | bed/kitchen | 0z 3.5h 4. 9h 10. 17h 21z | 0z 3.5h 4. 9h 10. 17h 22z | 0z 8h 12. 15h 21z | 5 18.5. 22h
p Mrs. {s} | keeps the books, and her distance | light 1 | sitting/sitting | 0z 6h 9. 17h 21.5z | 0z 6h 9. 17h 22z | 0z 8h 12. 15h 21z | 5 18.5. 22h
k latch | The yard is open for the ice cart from three. Nobody lingers in it.
b The cats get in, and she throws things at the noise. | You say, "Miaow." A shoe goes by. It is honestly meant, and it is honestly thrown, and then it is quiet.
r shop: ~till boots
r store: honey ham
r sitting: portrait candles ^pearls
r kitchen: caddy cruet teapot
r bed: accordion whisky *pearl
m pearl | 4 | One pearl, not round | He found it in an oyster on the day he was married, and it is the only thing she has ever let him keep in the bedroom. | A bad pearl. There are good ones here and you may have those. FISH SHOP. | He has had it made into a ring at last. She wears it to do the books, and has moved six inches closer.
t They are both downstairs from nine to five, up to the elbows.
t Friday they are too tired of fish to stay in. They go out and eat fish.
t You will never get the smell out of your clothes. The police only have to stand downwind.
s store any | A lobster in a bucket, with its claws tied. It looks at you like somebody who also had plans. | Untie it > It takes hold of your sleeve and will not discuss it. You leave with one cuff. > t2 n6 | Wish it luck > It has heard that before. > q

# heiress | V | 9 | ivy,lamp,bell | 3,2 | A house with the dust sheets on | Miss {s} has shut up the rooms one by one. She is down to four.
p Miss Augusta {s} | eighty-eight; dresses for dinner; there is no dinner | light 0 | bed/dining | 0z 9h 14. 15.5h 23z | 0z 9h 23z | 0z 9h 23z | 2 18. 21.5h
p Pruett | her chauffeur; the car was sold years ago | deep 1 | attic/kitchen | 0z 7h 14. 15.5h 22z | 0z 7h 13. 17h 22z | 0z 7h 22z | 2 18. 21.5h
k latch@dining | The garden door has been swollen open for years. They hang a carpet over it.
b She has been expecting burglars all her life, and nobody has ever thought her worth it. | "At last," says Miss Augusta. "Do sit down. What do people usually take?" She advises you for some minutes. She has better taste than you. Then she goes up, delighted.
r hall: portrait salver
r study: folio firsted ~bonds
r dining: candles apostle decanter
r kitchen: honey caddy
r bed: ^tiara opal *dance
r back: gown fan etching
r attic: globe cornet
m dance | 3 | A dance card | Every line of it has the same name. The pencil is still on its thread. | My dance card. I know perfectly well that it is only cardboard. I was engaged for all of them, you see. A. {S}. | She had Pruett wind the gramophone. The lights were on in all the rooms till two. All of them. The whole street stood outside, and nobody said a word.
t Pruett still washes the car every Saturday. There is no car. He washes where it was.
t Tuesdays they walk to the Assembly Rooms and look at the outside.
t There is nothing left in there, people say. People have not looked under the sheets.
s dining any | A long table under a dust sheet, and at the far end, one place laid, with a glass poured. | Raise the glass to her > It is cold tea. You drink to her in it, whoever she is. You mean it. > t2 q | Lift the sheet > Mahogany, going away into the dark like a road. The sheet slides off the end of it and does not stop. > n13

# inventor | T | 10 | chimney,clocks,bike | 2,2 | An inventor, with family | The chimney is new. So was the last one.
p Mr. {s} | no eyebrows | mid 2 | back/back | 0h 1z 7h 9. 17.5h | 0h 2z 9h 14. 16h | 0z 9h 12. 13h 24z |
p Mrs. {s} | keeps a bucket of sand in every room | light 2 | bed/kitchen | 0z 7h 10. 12h 22z | 0z 7.5h 14. 16h 22.5z | 0z 9h 12. 13h 22z | 3 19. 22h
p Edison, their son | nine; the brains of the family | mid 3 | parlour/parlour | 0z 7h 8.5. 16h 20.5z | 0z 7.5h 14. 16h 21z | 0z 8.5h 12. 13h 20.5z |
k coal | The coal hole opens itself. That was one of his.
b The machine for answering the door has never worked, and they are used to voices. | You say, "PLEASE. STATE. YOUR. NAME." There is a silence of pure joy. "It works," whispers Mr. {s}, and runs up to tell her.
r hall: alarm barom
r parlour: micros *engine pbooks
r kitchen: toast caddy
r bed: ^opal hunter ~jar
r back: typewr wireless camera
m engine | 2 | A toy engine made of tins | It runs, on nothing you can see. The boy made it. The father has written "HOW?" on the bench. | My train was taken. It is VERY ADVANCED and you must not wind it more than 8 times. I am not cross. I have made a better one but I liked that one. EDISON. | He wound it nine times, to see. The new chimney is newer than the last.
t He is in that workshop until one in the morning, and then there is a bang, and then he goes to bed.
t Sunday mornings they go to the park and fly something. The fire brigade goes as well.
t The boy sleeps in the front room because there is no ceiling in his.
s back any | On the bench is a brass box with one switch on it. The label says DO NOT. | Do > Every light in the room goes on, plays four bars of a march, and goes out. Well, you know now. > n24 | Do not > It is the hardest thing that you will do tonight. > t1 q

# recluse | T | 11 | boards,ivy,cat | 3,1 | Nobody, apparently | The milk goes in. Nobody has seen it go in.
p Mr. {s} | nobody is sure; a sleeve, once | light 1 | back/back | 0h 5z 13h | 0h 5z 13h | 0h 5z 13h | 4 13h 23. 24h
k sash | A pane is out at the back, and there is a jersey pushed into the hole. It has been there for two winters.
b He won something once, a long time ago, and people came to the door. | "It is all right," you say. "I do not want anything." It is a lie, and he can see your sack. But nobody has said it to him for years, and he goes back up quite slowly, thinking about it.
r hall: ~mattress pbooks
r parlour: accordion bible badger ^winnings
r kitchen: whisky jar
r bed: portrait firsted skeleton
r back: ^bonds *medal2 chess
m medal2 | 6 | A medal for saving life at sea | Eleven names on the back. Ten have a small cross next to them. | (There is no card in the window. There is a gap in the newspaper over the glass, the size of an eye, and it is there every day now.) | The newspaper has come down off one window. Just the one. There is a man in it, as plain as anything, looking at the weather.
t There is somebody in there. The milk goes in, and the empties come out, washed.
t He goes out one night a week, very late, Thursdays, and walks to the sea wall and back.
t They say there are thirty thousand newspapers in that hall. They say one of them has him in it.
s hall any | Newspapers, floor to ceiling, and a passage through them one person wide. A bell on a string at knee height. | Step over the string > One leg. The other leg. You have not breathed since the front door. > t2 q | Hold the bell and pass under > It is not on that string that the bell is. It is on the other one. > n20
END;
