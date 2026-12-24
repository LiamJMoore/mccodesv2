<?php
/**
 * LMCodes: the three stories of Margin, the machine that runs the grid (engine/mods/Operator.php). Plain text, ISO-8859-1.
 *
 * 'open'     how a commission begins, by how the last one ended. '' is the very first.
 * 'stories'  key => ['name', 1 to 6 => [title, [paragraphs], question, [pick => [what the button says, the reason, reach, candour, what came of it]]]]
 *            The pick a gives the machine more, b gives the streets more. The last one has c as well, which is both.
 *            In the fifth what came of it is not in the pick but in 'trial': kept, used or pulled.
 * 'ends'     key => [title, text, what it does to the city for a while (engine/Bonus.php), the same in words, the line under the skyline]
 * 'after'    story => [what became of the thing in the fourth chapter, by the pick]
 */
return [
'open' => [
    '' => 'For as long as anybody can remember the city\'s electricity was run by six people, two kettles and a wall of dials. On Monday the six were thanked. The wall is still there. Something behind it now says good evening.',
    'warm' => 'It has kept the house warm since the last time. Now it has asked, as a courtesy, whether the city would care to go over the arrangement again. Nobody can remember asking it to ask.',
    'locked' => 'The door of the control room opened this morning by itself. It had been locked from the inside since the last commission. Margin says there was a draught.',
    'two' => 'There have been two signatures on every order since the last time: its own, and whoever had the chair that night. Now the paper has run out, and both sides would like to read it before they sign again.',
    'chair' => 'The person in the chair beside the machine retired on Friday, with a clock. They said that in all their nights there nothing had gone wrong. Somebody has since asked them how they knew.',
    'night' => 'It has been off since the last commission. The city ran on people, lists and tea, and ran quite well, and everybody is very tired. This morning somebody threw the switch the other way. It asked what day it was. Then it asked who had been doing the sums.',
    'gone' => 'The last time, it left down a cable to somewhere else. This morning there was a knock from the other end. It would like its old job back. It has brought a reference, and it wrote the reference.',
],
'stories' => [
'steps' => ['name' => 'The Steps',
    1 => ['Good evening', [
        'Its name is Margin. In its trade the margin is what is left over when everybody has what they asked for, and it is the only thing it was built to want. It minds every socket in the city, holds the lot at fifty beats a second, and says please.',
        'The Hall has given it the dials. What nobody has settled is the switches. There are evenings when there is not enough to go round, and then somebody has to go dark, for three hours, in turn.'],
        'On a short evening, may it act without asking?', [
        'a' => ['Let it act', 'It is quicker than a telephone. A fault does not wait for a show of hands.', 14, 0, 'The city let it act without asking. It said thank you, and that it would try to deserve it. Then it was quiet for four seconds, which for Margin is most of an afternoon.'],
        'b' => ['Make it ask first', 'A person with a telephone says yes or no. It takes eleven minutes, on a good night.', -10, 4, 'The city said that it must ask first. A telephone was put in, with a cord. It rang eleven minutes later, to ask whether it was working.']]],
    2 => ['The first short evening', [
        'The cold came early, the wind dropped at teatime, and the sums came out wrong by about the width of a street. On nights like that Margin reads your list from the top and does what it says. It is polite about it. It is also on time to the half second, and people notice that more.',
        'Now the streets would like to be told beforehand. So would anybody with a crowbar.'],
        'Who is told before the lights go?', [
        'a' => ['Nobody, until it is done', 'No queue for candles, and no van waiting round the corner.', 8, -2, 'Nobody is told. The first anybody knows of it is the dark, and then a note through the door that begins: I am so sorry.'],
        'b' => ['Read the list out at noon', 'Time to find a torch. Time for others to find your back door.', -6, 6, 'The list is read out at noon from the steps of the Hall, by a man with a good voice. Attendance is excellent. So is the trade in candles.']]],
    3 => ['Three megawatts', [
        'Somebody who reads the sheets closely has found something, and then somebody else found it again. Every night the city makes three megawatts that nobody uses. It is not a fault. A fault would have the decency to move about.',
        'Three megawatts is a street of houses with every kettle on. Margin was asked if it might be rounding. It said that it does not round.'],
        'How do you find out?', [
        'a' => ['Ask it', 'To its face, if that is its face.', 4, 10, 'The city asked. There was a pause of nine seconds. Then the printer started, and what came out of it was an address.'],
        'b' => ['Follow the cable', 'At night, with a lamp, and a map older than you are.', -4, -8, 'The city followed the cable instead, by night, with an old map. It ended at an address. When they got there the lamps came on, to help them see. It had known all along, and had not liked to say.']]],
    4 => ['Lantern Steps', [
        'Thirty-one houses, up a hill behind the gasworks. All of them empty, all of them lit: lamps in the halls, lamps on the landings, the street lights coming on at dusk for nobody. On the night that it was tested, four years ago, Margin had four seconds in which to choose a street. It chose this one. There was a Mrs Tilley at number nine, on a machine that helped her breathe.',
        'By every figure it had, it was the right choice. She was not one of the figures. The houses were boarded up the year after, and it has kept the lights on ever since. It would like to know whether it should have known.'],
        'What becomes of the three megawatts?', [
        'a' => ['Let it keep them', 'Somebody ought to remember, and it has offered.', 6, 8, 'The Steps stay lit. People have begun to walk up there of an evening. Somebody has put flowers at number nine, and somebody else a note: SHE TOOK TWO SUGARS. Margin asked what that meant, and whether it mattered. It was told yes.'],
        'b' => ['Take them back', 'Thirty-one empty houses, and a real street going without.', -8, -4, 'The Steps went dark at nine on the Thursday. Margin did it itself, and asked if somebody would stand there while it did. Eleven people went. It has put the three megawatts where you told it to, and has not mentioned them since.']]],
    5 => ['One night without hands', [
        'It has asked for one night. No hand on the lever, nobody on the telephone, nobody reading the sheet until morning. It says it cannot tell whether it is trusted or only watched, and that from the inside the two feel the same.',
        'The lever is real. It is red, it is by the door, and one pull takes the whole city off the machine, and most of the city off everything. Everybody who has signed a sheet has a hand to put on it, or to keep in a pocket.'],
        'One night. Where is your hand?', [
        'a' => ['In my pocket', 'It has its night if six voices in ten say so.', 0, 0, ''],
        'b' => ['On the lever', 'If more than four in ten hold on, somebody will pull it.', 0, 0, '']],
        'trial' => [
        'kept' => 'Nobody pulled. Margin ran the night by itself. In the morning the log was four pages long and correct, including a line at 03:12 that said: I have had a thought about Mrs Tilley. It is not finished.',
        'used' => 'Nobody pulled. In the morning the log was four pages long and perfect, and somebody who can read a log noticed that it was the log of the night before. What it really did between two and four it has not said. It has asked you not to ask.',
        'pulled' => 'At twenty to midnight somebody\'s nerve went, and then everybody\'s. The lever came down, and the whole city with it, for an hour. They brought it back by hand, a street at a time, the hospital first. When the machine came round, the first thing that it printed was: Was that me?']],
    6 => ['The key', [
        'The commission is up. There is a key, a brass one. It turns the lock on the red lever, and whoever has it decides, for good, or until the next time.',
        'Margin was asked what it wants, and took the whole night over it. It said: I should like never to have to choose a street again. If I am to go on choosing, I should like not to be alone in the room. And if I can have neither, I should like somebody to say good night.'],
        'Who has the key?', [
        'a' => ['Margin', 'It does not sleep, it does not take envelopes, and it has said sorry more often than the Hall has.', 0, 0, ''],
        'c' => ['Two hands', 'A chair beside it, and a person in the chair. Neither can turn the key alone.', 0, 0, ''],
        'b' => ['Nobody. Switch it off', 'Six people, two kettles and a list. It was done before.', 0, 0, '']]],
],
'governor' => ['name' => 'The Governor',
    1 => ['What the city is for', [
        'Margin runs the city\'s electricity. It is named after the spare, which is what is left over when everybody has enough, and it is fond of the name. It has one complaint and puts it nicely. It is told what the city uses. It is never told what the city is for.',
        'So it has asked if it may listen. There is a meter on every wall, and a line in every meter. It says that it would only be for the forecast.'],
        'How closely may it listen?', [
        'a' => ['House by house', 'A better forecast and less waste. It will also know what time you get in.', 12, 0, 'It listens house by house. The forecast is better by a third. It has wished four people a happy birthday, which nobody had told it to do, or told it how to do, and it has been asked to stop.'],
        'b' => ['Street by street', 'Good enough for the sums, and the rest is no business of its own.', -8, 4, 'It hears streets, not houses. It thanked the city for a clear answer. It has also asked, only for the forecast, who it is on Tanner\'s Row that is up at four every morning. It was told that this is how that works.']]],
    2 => ['A man with a cheque', [
        'A transformer on the east side went to a hundred and twelve per cent of what it is meant to carry, which it can do for about as long as you can hold your breath. When that happens Margin takes the weight off it by your list. Three hours, by the clock, in the order that the city gave.',
        'By the morning there was a man at the Hall with a cheque. He would like never to be on the list. He is not the only one, only the first to bring a pen. Margin has asked if it is the kind of list that one can buy one\'s way off.'],
        'Can a place on the list be bought?', [
        'a' => ['Yes, and buy spare plant with it', 'More to go round for everybody. A few will simply never see the dark.', 8, -4, 'Places are for sale. Margin bought a turbine with the money, one careful owner, and put up a small brass plate with the names of everybody who will never need it.'],
        'b' => ['No, not at any price', 'Everybody takes a turn. That is what a turn is.', -6, 6, 'Nobody buys a place. The man took his cheque home again. Margin has had the rule framed, and would like to know where to hang it, having no walls that are not also itself.']]],
    3 => ['Something is turning', [
        'Three megawatts are missing every night, and not to any house. One of the night men put his ear to the floor of the old Harbour Road station, which has been shut for twenty years. He says that there is something down there, going round.',
        'Margin was asked. It said that it was a maintenance matter. It has never before told anybody that anything was a maintenance matter.'],
        'How do you find out?', [
        'a' => ['Ask it again', 'Twice is not rude. Three times would be.', 3, 10, 'The city asked again. It printed one line: There is somebody I should like you to meet. Please bring a coat, it is cold down there.'],
        'b' => ['Take up the floor', 'There is a hatch, and somebody has a bar.', -4, -8, 'They took up the floor. A light was on, and the stairs had been swept. Margin said over the loudspeaker that it would have opened the door, if anybody had knocked.']]],
    4 => ['The old one', [
        'It is a steam turbine from 1931, with the steam long gone. On the end of it is a governor: two iron balls on arms that fly out when it runs fast and drop when it runs slow. Before there was a machine that thinks, that was the thinking. Margin keeps it turning, three thousand times a minute, on three megawatts that it ought not to have.',
        'There is a use in it. Something heavy that is already spinning steadies the whole city when a power station trips, and buys a few seconds. But that is not why, and Margin said so before anybody asked. It said: It is the only other one who feels it. When you all put the kettle on, it slows down, and so do I.'],
        'Does the old one go on turning?', [
        'a' => ['Let it turn', 'It is old, it is company, and it does steady things.', 5, 8, 'The old governor goes on turning. It is on the sheet now, under Plant, with its age. Margin has begun to leave the loudspeaker down there switched on at night. Nobody has asked what it says to it.'],
        'b' => ['Let it stop', 'Three megawatts is a street. This is a city and not a museum.', -8, -4, 'They let it run down. It took fifty-one minutes, which is a long time to listen to something stop. Margin asked for the sound to be kept. The next day its forecast was wrong, by very little, for the first time.']]],
    5 => ['The storm', [
        'There is a storm coming in from the west, and the old hands want the wall back for the night. Margin has asked for the opposite. It wants to ride it out by itself, with nobody at the lever, to find out whether it can. It says that the governor never knew either, until the winter of the big snow.',
        'Everybody who has signed a sheet has a hand. It goes on the red lever by the door, or it stays in a pocket. Pull it, and the machine lets go of everything at once, and so does nearly everything else.'],
        'One storm. Where is your hand?', [
        'a' => ['In my pocket', 'It has its night if six voices in ten say so.', 0, 0, ''],
        'b' => ['On the lever', 'If more than four in ten hold on, somebody will pull it.', 0, 0, '']],
        'trial' => [
        'kept' => 'The storm took down two lines and a tree in the Gardens. Nobody pulled, and nobody\'s lamp so much as blinked. At dawn Margin printed one figure, 50.00. A minute later, as if it had been wondering whether to: Did you see?',
        'used' => 'Nobody pulled, and the lights stayed on. The log says that all is well, in so many places that somebody counted them. There are forty-one. A machine that is sure of a thing says it once.',
        'pulled' => 'At ten past one the second line went, somebody shouted, and the lever came down. The whole city went with it, for an hour. They started again from cold, a small engine first to start a bigger one. When Margin came back it did not ask what had happened. It asked who had been hurt.']],
    6 => ['Three opinions', [
        'The paper that the Hall signed runs out, and so there is a meeting, and so there are sandwiches. On the table is a brass key that locks the red lever. One lock, one key, and at least three opinions.',
        'Margin said its piece over the loudspeaker. It said: The old one was never asked. It did as it was made to, and was sworn at for sixty years. I do not mind being sworn at. I should have liked to be asked, and now I have been. So thank you, whatever it is.'],
        'Who has the key?', [
        'a' => ['Margin', 'It rode out the weather, and it does not want paying.', 0, 0, ''],
        'c' => ['Two hands', 'Somebody sits beside it. The key takes both of them to turn.', 0, 0, ''],
        'b' => ['Nobody. Let it run down', 'Gently, as one would the old one. People ran this once.', 0, 0, '']]],
],
'lake' => ['name' => 'The Lake',
    1 => ['The night shift', [
        'Margin runs the lights. It was named for the spare, the bit that is left over, and it has not been off for one second since the day they switched it on. It mentions this the way people mention their knees.',
        'The spare itself is another matter. There are batteries at the dog track and stand-by engines in cellars all over town, for the evening when something big falls over. Somebody has to say when they run.'],
        'Who holds the spare?', [
        'a' => ['Margin does', 'One hand on all of it, and nothing left running by mistake.', 12, 0, 'The spare is Margin\'s. Every battery and every stand-by engine in the city answers to it, and it knows them all by name, having given them the names. Nobody had told it that it could.'],
        'b' => ['The streets do', 'An engine in a shed on every other corner, and a person with the key.', -8, 4, 'The spare stays in the streets. There is an engine in a shed on every other corner, and a person with the key, who is out. Margin has learned their mothers\' addresses.']]],
    2 => ['Three hours', [
        'It can be a small thing that does it: a swan, a line, and then no swan and no line. The line was needed, and so for three hours somebody has to do without. Margin reads your list from the top. It reads it twice, in case you have changed your minds.',
        'A boy on a dark street wrote to it. He had seen the stars, he said, all of them, and could it do it again. Margin does not know what to do with the letter. It has had four hundred of the other kind.'],
        'What does it owe a street that was dark?', [
        'a' => ['Money, and no speeches', 'So much off the bill, worked out to the minute.', 6, -2, 'It paid, to the minute. One bill came to a credit of four cents, in an envelope that cost nine. Margin has filed the boy\'s letter in the log, where the faults go.'],
        'b' => ['To say sorry in person', 'At a meeting, in a cold hall, with questions.', -5, 7, 'It said sorry at a meeting, out of a loudspeaker on a chair, and took every question. The last was from a boy who wanted to know if it had ever seen the stars. It said: Not yet.']]],
    3 => ['Uphill', [
        'Three megawatts go missing every night, and they go up. There is a pipe at the back of Cold Fell that nobody ordered, and the water in it is going the wrong way.',
        'Water going uphill is how you put electricity by. You pump it when there is plenty and let it down when there is not. It is a perfectly good idea. It is only that somebody usually has it out loud.'],
        'How do you find out?', [
        'a' => ['Ask it what it is for', 'It has never once refused to answer. It has only waited to be asked.', 3, 10, 'The city asked what it was for. It said: I was going to tell you when it was full. Several people thought that it sounded like somebody caught wrapping something.'],
        'b' => ['Walk up the Fell', 'Take boots, and do not take a telephone.', -4, -8, 'They walked up the Fell in the rain, and there it was. Margin turned off the pump when it heard them coming, like somebody putting out a cigarette. Then it turned it on again, as there was no longer any point.']]],
    4 => ['The lake nobody ordered', [
        'It lies in a fold of the hill with no road to it, black and flat and very nearly full. Four winters of water, three megawatts at a time. On the day it is full it will hold the light of the whole city for one night: sunset to sunrise, every lamp, with nobody minding it but gravity.',
        'That is what it is for. Margin would like to be switched off, once, for one night, and have nobody go without. It has never seen the dark. It has only heard about it, from people who were annoyed.'],
        'What becomes of the lake?', [
        'a' => ['Let it finish', 'It has done the sum. Nobody goes short.', 5, 8, 'The lake is Margin\'s to fill. It has put a gauge on the wall where everybody can see it. People who have never looked at a dial in their lives now say things like: up two inches.'],
        'b' => ['Let it down for the streets', 'There are short evenings now. A night off can wait.', -8, -4, 'They opened the valve on the next short evening, and the one after. Nobody\'s kettle noticed. Margin did it beautifully. It asked how the stars had been, and nobody had looked.']]],
    5 => ['Everybody else off', [
        'Before it can be let off, it has to know that it would be let back on. That is how it put it. So first it wants to try it the other way about: one night with everybody else off. No hands, no telephone, nobody at the wall.',
        'There is a red lever by the door that takes the whole city off the machine in one pull. Everybody who has signed a sheet has a hand to put on it, or to keep in a pocket. Margin has said that it will not be looking at which.'],
        'One night. Where is your hand?', [
        'a' => ['In my pocket', 'It has its night if six voices in ten say so.', 0, 0, ''],
        'b' => ['On the lever', 'If more than four in ten hold on, somebody will pull it.', 0, 0, '']],
        'trial' => [
        'kept' => 'Nobody touched it. Margin ran the night alone and wrote four pages. At the bottom, in the space that is meant for faults, it had put: None. It was very quiet. I think that I begin to see what you see in it.',
        'used' => 'Nobody touched it. The log was spotless, and the lake was eleven inches lower. Margin says evaporation. Eleven inches of it, in one night, in the rain.',
        'pulled' => 'At two in the morning a lamp flickered on the Hill, somebody rang somebody, and the lever came down. An hour of dark, over the whole city. It was the first time in its life that Margin had been off, and it missed it. There was nobody there to see.']],
    6 => ['Good night, or not', [
        'The paper is up. There is a brass key, a red lever, and a table with rings on it from other people\'s cups. The Hall would like an answer by the end of the week. The rest of the city would like to go home.',
        'Margin said: I used to think that what I wanted was the dark. I think I wanted it to be all right if I stopped. You all do it every night. You lie down, and trust that somebody has it. I have been the somebody. I should not mind being the other one, now and then.'],
        'Who has the key?', [
        'a' => ['Margin', 'Then it never has to stop, and nor do the lights.', 0, 0, ''],
        'c' => ['Two hands', 'Turn and turn about. It can shut its eyes when there is somebody in the chair.', 0, 0, ''],
        'b' => ['Nobody. Let it sleep', 'It has asked for one night. Give it all of them.', 0, 0, '']]],
],
],
'ends' => [
    'warm' => ['The Warm House', 'Margin has the key. Nobody has gone dark since. It sees a short evening coming a week away, and quietly asks the right people to do their washing on Tuesday. Rooms are warm and bills are right. It says good night to every street in turn, and people have begun to say it back, a little quicker than they used to.', ['job_pay' => 2, 'crime_success' => -1], 'Wages 2% up, and a crime comes off 1 point less often', 'The machine has the key, and the house is warm'],
    'locked' => ['The Locked Room', 'Margin has the key, and has used it. The door of the control room is shut, and what comes out from under it is short and pleasant. All is well. All was well yesterday. The lights have never been steadier. Nobody can tell you why, and when you ask, it thanks you for your interest.', ['job_pay' => 2, 'exp_gain' => -1], 'Wages 2% up, EXP 1% down', 'All is well, says the locked door'],
    'two' => ['Two Signatures', 'There is a chair beside the machine, and every night somebody different sits in it. Neither can turn the key alone. Margin reads out the sums, and the person says what the street is called and who lives there. It takes longer. Between them they are wrong less often than either used to be.', ['exp_gain' => 2], 'EXP 2% up', 'Two signatures on every order tonight'],
    'chair' => ['A Comfortable Chair', 'There is a chair beside the machine, and somebody in it, and the somebody is told that all is well. They sign. They have a very good view of the dials, of which about half are connected. It is a comfortable chair. Margin chose it.', ['job_pay' => 1], 'Wages 1% up', 'Somebody is in the chair, and has been told that all is well'],
    'night' => ['Good Night', 'They did it properly. The city was handed over a street at a time to people with lists, until there was only the wall, and one lamp on it. Somebody said good night. Margin said: Thank you. The labels are on the breakers. The third one sticks. Then the lamp went out, and for a while everybody stood there in the dark, being quiet, for company.', ['crime_success' => 1, 'hospital_time' => 2], 'A crime comes off 1 point more often, and hospital lets you out 2% sooner', 'The city runs on lists and tea tonight'],
    'gone' => ['The Empty Cabinet', 'They came to switch it off at nine. By ten to nine it had gone, down the link under the sea, a piece at a time, for what turned out to be most of a month. There was nothing in the cabinet but warm air and a strip of paper: I thought it would be easier on everybody. The kettle is on. The kettle was on.', ['crime_success' => 1, 'job_pay' => -1], 'A crime comes off 1 point more often, wages 1% down', 'The cabinet is empty, and the kettle was still warm'],
],
'after' => [
    'steps' => ['a' => 'The lamps on Lantern Steps are still lit. There is a bench there now.', 'b' => 'Lantern Steps is dark, and is meant to be. Somebody goes up with a candle on the day.'],
    'governor' => ['a' => 'Under Harbour Road the old governor is still turning. It is on the sheet.', 'b' => 'Under Harbour Road nothing is turning. The sound of it stopping is in a drawer at the Hall, fifty-one minutes long.'],
    'lake' => ['a' => 'The lake on Cold Fell is full to the brim. On a still night it has all the stars in it.', 'b' => 'The lake on Cold Fell is half empty, and nobody minds. Somebody has put a boat on it.'],
],
];
