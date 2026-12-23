<?php
declare(strict_types=1);

/**
 * LMCodes: the long stories a gang lives through, in chapters, weeks apart. engine/mods/GangTable.php says how to read them; the
 * short ones are in matters.php.
 */
return [

/* ---- the president's cousin ---- */
'cousin1' => ['A cousin of the president', 'bar', 'hat', '',
    ['{Barman} comes up from the door. "There is a {cousin} downstairs with one suitcase and your president&#039;s chin. Says {boss} promised a place here, at a wedding."',
     'Nobody remembers the wedding. The chin is not in dispute.'],
    'The suitcase is empty. I carried it.', 'One more to feed. I have not been asked if we can.',
    [
        'a' => ['Give {cousin} a bed and a job', 1.0, ['Blood is blood.', 'Better in here than talking out there.', 'We all came with one suitcase.'], '{Cousin} has the room over the yard, and has already moved the bed twice.', 'folk+cousin next:cousin2:12', []],
        'b' => ['A month on the door, unpaid', 0, ['Let the weather decide.', 'Nobody walks in at the top.', 'I waited. So can they.'], '{Cousin} stands in the doorway with the collar up, telling everybody it is temporary.', 'folk+cousin r+1 next:cousin2:16', []],
        'c' => ['Pay the fare home', .6, ['I was at that wedding. No, I was not.', 'The chin proves nothing.', 'Send them back before they unpack.'], '{Barman} walks {cousin} to the station and waits until the train has really gone.', 'bar+1', [[1, 9, 'A postcard from {cousin}, addressed to the whole house. It is kind about everybody. It is worse than a complaint.', 'r-1'], [1, 14, 'It turns out {cousin} works for {rival} now, and is said to be very good.', 'r-2']]],
    ]],
'cousin2' => ['What the cousin owes', 'books', 'note', 'never',
    ['Two polite men came while everybody was out. {Cousin} owes {n1} a sum that would buy a small boat, and has given this address.',
     '"They wiped their feet," says {books}. "I did not like that at all."'],
    'A person who hides a thing for three weeks is tired. Ask.', 'I can find the money. I cannot find it twice.',
    [
        'a' => ['Pay it, and own the debt', 2.5, ['Then they owe us, which is better.', 'Nobody collects at our door.', 'Pay it once and make them remember.'], 'The two men count it, thank {books} by name, and leave. {Cousin} does not come down to supper.', 'books-1 next:cousin3a:15', []],
        'b' => ['Go and talk to {n1}', 0, ['Half of any debt is manners.', 'Let them see how many we are.', 'I want to see where they keep the boat.'], 'It is a short conversation in a warm kitchen. {n1} agrees to forget half and to remember the rest.', 'r+2 heat+4 next:cousin3a:18', []],
        'c' => ['Hand {cousin} the hat and the door', 0, ['Our address is not a pocket.', 'I warned you about the chin.', 'They lied first.'], '{Cousin} goes down the back steps without the suitcase. {Books} sends it on.', 'folk-cousin books+1 bar-1 next:cousin3b:21', []],
    ]],
'cousin3a' => ['The cousin has an idea', 'both', 'key', 'never',
    ['{Cousin} has been out every night for a week, and it was not drink. There is a warehouse by {street}. One watchman, one dog, and a clerk who leaves the side door on the latch for a friend.',
     '{Cousin} is the friend. {Cousin} would like, for once, to be the one who brings something home.'],
    'The dog is real. I asked about the clerk and nobody has heard of him.', 'I have done the sum both ways. One way we eat well.',
    [
        'a' => ['Send people with {cousin}', 1.0, ['Give them the chance or stop complaining.', 'I have wanted that warehouse for years.', 'A friend with a door is worth a bed.'], 'They go on a Thursday, in the rain, with a pound of sausages.', 'heat+5', [[6, 3, 'The door was on the latch. The clerk was real. {Cousin} came home last, carrying the dog.', 'v+7 r+2 next:cousin4:20'], [4, 3, 'There was a clerk, and he had brought the police. Everybody got out. {Cousin} went back for the slowest and came home with one shoe.', 'r+1 next:cousin4:20']]],
        'b' => ['Let {cousin} go alone', 0, ['Their idea, their dog.', 'If it is good they can prove it.', 'I am not lending my coat for this.'], '{Cousin} nods as if that were the answer they had expected, and buys the sausages.', '', [[5, 4, '{Cousin} did it alone and put the lot on the table, and has not said a word about who was not there.', 'v+4 bar-1 next:cousin4:18'], [5, 4, '{Cousin} was away two days and will not say where. The dog came home with them.', 'next:cousin4:18']]],
        'c' => ['No. And no more nights out', 0, ['We do not know the clerk.', 'I have heard about friends with doors.', 'Sit down and eat.'], '{Cousin} stays in. You can hear it through the floor.', 'books+1 bar-1', [[1, 10, 'The warehouse by {street} burned. Nobody had been in it. {Cousin} reads the piece aloud, twice.', 'next:cousin4:14']]],
    ]],
'cousin3b' => ['The suitcase comes back', 'bar', 'crate', 'never',
    ['The suitcase you sent after {cousin} has come back by carrier, and it is not empty now. It is full of new banknotes with a ribbon round them. There is a card: "For the bed. I did well after all."',
     'It also has a tag on it from a bank that was in the paper on Tuesday.'],
    'I would have liked to see the face.', 'The numbers run in order. Nobody honest has notes that run in order.',
    [
        'a' => ['Put it in the vault', 0, ['It says for the bed. We did give a bed. Nearly.', 'Money has no memory.', 'I never liked that bank.'], '{Books} feeds it in a little at a time, between old notes, like salt.', 'v+5 heat+6 books-1', [[1, 12, 'A man from the bank came to look at the ledger. {Books} gave him tea for four hours. He left with nothing and a cough.', 'heat+3']]],
        'b' => ['Take it to {n1} and settle the debt', 0, ['They will want it known that they paid.', 'Finish the thing properly.', 'Then nobody has to be ashamed.'], '{n1} takes the ribbon off carefully, and keeps it.', 'r+3 bar+1', [[1, 16, 'A letter from {cousin}, posted a long way off: "I heard what you did with it." That is all it says.', 'r+1']]],
        'c' => ['Hand it in', 0, ['A gift from a thief is a bill.', 'I would like the police to owe us once.', 'Those numbers will be on a list by now.'], 'A constable signs for it with the air of a man being tricked.', 'deed:honest books+1', [[1, 8, 'The bank sent a reward, a small one, and a calendar.', 'v+1.5']]],
    ]],
'cousin4' => ['The cousin wants to be asked', 'both', 'ring', 'never',
    ['{Cousin} has been here long enough that people have stopped saying whose cousin. This morning there was a clean shirt, and a speech, which {barman} has heard through the wall for a week.',
     'The speech is that {cousin} would like to be put up as one of you, properly, or to go and open a small place of their own on {street}, and will do whichever is said.'],
    'The speech is good. Do not interrupt it.', 'A place on {street} would pay us something every month. A chair here would cost us something every month. I only mention it.',
    [
        'a' => ['Make {cousin} one of the house', 1.5, ['They were one before they asked.', 'That dog has better manners than half of us.', 'I would miss the noise.'], 'Glasses, and the president says a few words that nobody can hear. {Cousin} hangs a hat on the last hook, and it stays there.', 'r+3 bar+2 folk=cousin', [[1, 25, '{Cousin} has started telling newcomers to wipe their feet.', 'bar+1']]],
        'b' => ['Set them up on {street}', 3, ['Everybody should have one door of their own.', 'We could use a place that nobody connects with us.', 'It is a loan with a window.'], '{Cousin} paints the front green, then red, then green.', 'folk-cousin books+1', [[7, 15, 'The first month&#039;s envelope from {cousin}&#039;s place. It is heavier than {books} said it would be.', 'v+6'], [3, 15, 'The place on {street} is full every night and takes no money. {Cousin} cannot say no to a hungry face. It has made you a good many friends.', 'v+1 r+4']]],
        'c' => ['Tell them it is still early', 0, ['A year. Then we will see.', 'Ask me when it is not raining.', 'Nobody is made for a speech.'], '{Cousin} says of course. The clean shirt goes back in the drawer.', 'bar-2', [[5, 13, '{Cousin} left in the night. The bed is made. On it are the key, the sausage money, and a list of who had been kind.', 'folk-cousin r-2'], [5, 13, '{Cousin} is still here, and has not said a speech since. The dog looks at you.', '']]],
    ]],

/* ---- the boy on the stairs ---- */
'stairs1' => ['Somebody on the stairs', 'bar', 'cap', 'men=1',
    ['There is a child who sits on your back stairs. Ten or eleven, answers to {kid}, knows the names of all your cars.',
     '{Barman} has been leaving a plate out and calling it the cat&#039;s. We do not have a cat.'],
    'The cat likes gravy.', 'Children who sit still are listening.',
    [
        'a' => ['Let {kid} carry messages', .4, ['Nobody looks at a child.', 'A coin a day. It is honest work.', 'I started on a staircase.'], '{Kid} is fast, and has opinions about your handwriting.', 'folk+kid', [[1, 18, '{Kid} came back early with a message nobody had sent: two men asking the baker which door was yours. You used the other one all week.', 'r+1 next:stairs2:14']]],
        'b' => ['Feed {kid} and ask nothing', .5, ['It is a plate. Let it be a plate.', 'Not everything is a way in.', 'I would rather they had a childhood.'], 'There are two plates out now. {Barman} says the cat has a friend.', 'folk+kid bar+1', [[1, 20, '{Kid} has mended the back step. Nobody asked, and nobody saw it done.', 'next:stairs2:14']]],
        'c' => ['Find out who {kid} belongs to', 0, ['Somebody is looking for that child.', 'I do not want a mother at the door with a brick.', 'This is no house for it.'], 'There is an aunt, three streets off, with five of her own. She looks at your coat, and then for a long time at your face.', 'deed:hid', [[1, 16, 'The aunt has sent a cake. It is a terrible cake. Everybody ate it.', 'bar+1 next:stairs2:20']]],
    ]],
'stairs2' => ['{Kid} can read a ledger', 'books', 'ledger', 'never',
    ['"I left the book open," says {books}, who has never left a book open. "{Kid} read down the page and said, that seven is a one. It was a one."',
     'There is a school on the hill that takes children like that, if somebody signs for them and pays.'],
    '{Kid} will say no. Do not take the first no.', 'I have had grown men here who could not find that seven.',
    [
        'a' => ['Pay for the school', 2.5, ['One of us should know Latin.', 'Do one thing we can tell people about.', 'It is the cheapest lawyer we will ever buy.'], '{Kid} goes up the hill in a coat two sizes too big, not looking back, so that you will know they are not looking back.', 'books+2 folk-kid', [[1, 35, 'A letter from the school. {Kid} is first in sums and has been asked to stop taking bets on it.', 'next:stairs3a:40']]],
        'b' => ['Let {books} teach {kid} here', 0, ['Then we know what they are learning.', 'She would like the company.', 'Schools ask questions.'], 'Every evening at six there are two heads bent under one lamp, and it is best not to speak.', 'books+2', [[1, 28, '{Books} was in bed with a cold for nine days. Nobody noticed. The book is perfect.', 'v+2 next:stairs3b:40']]],
        'c' => ['Keep {kid} on the messages', 0, ['We need fast more than clever.', 'It would only make them sad.', 'I never went, and look at me.'], '{Books} closes the ledger, and puts it in a drawer, and locks the drawer.', 'books-2', [[1, 24, '{Kid} is the best runner on the east side and has begun to charge like it.', 'v-.5 next:stairs3b:40']]],
    ]],
'stairs3a' => ['The letter from the hill', 'both', 'letter', 'never',
    ['{Kid} has passed everything there is to pass. There are two offers in the envelope. One is a clerk&#039;s desk at City Hall, in the office where the permits are signed. The other is a place at the university, a long way off.',
     'At the bottom, small: "What would you like me to do?"'],
    'Read the bottom line again.', 'A friend in the permit office is worth a great deal. I have worked out how much and I have burned the paper.',
    [
        'a' => ['Tell {kid} to take the desk', 0, ['We paid. It is only fair.', 'Think of what crosses that desk.', 'They asked, did they not?'], '{Kid} writes back by return: "Of course." It is very neat.', 'books-1', [[1, 21, 'A form was lost at City Hall, the right one, on the right day. No note came with it.', 'v+7 r+1'], [1, 21, 'City Hall found a permit of yours that had been missing for years. {Kid} no longer comes to supper, but the building is legal.', 'v+5']]],
        'b' => ['Tell {kid} to go as far as they can', 1.0, ['That is what the money was for.', 'One of us should get out and stay out.', 'I want to say I knew them.'], '{Barman} sees {kid} on to the night train and tells everybody it is the smoke.', 'r+3 bar+2 books+1', [[1, 60, 'A book has come by post. It has {kid}&#039;s name on the front. On the first page it says: For the people on the stairs.', 'r+5']]],
    ]],
'stairs3b' => ['{Kid} has been offered something', 'bar', 'coin', 'never',
    ['{Rival} have noticed {kid}. They have offered twice what you pay, a coat with a real collar, and a chair indoors.',
     '{Kid} told you before you could hear it from anybody. {Kid} is standing in the doorway now, waiting, trying to look like somebody with a train to catch.'],
    'Somebody who meant to go would have gone.', 'Twice what we pay is still not much. I have been saying so.',
    [
        'a' => ['Match it, and a chair by the fire', 1.5, ['They are ours. Say it in money.', 'It is what we should have paid anyway.', 'I will not lose to people who bribe with collars.'], '{Kid} takes the chair as if it might be taken back, and by Friday has complained about the draught.', 'folk=kid books+1', [[1, 22, '{Kid} went through three years of the coal man&#039;s bills on a wet Sunday. The coal man has apologised.', 'v+4']]],
        'b' => ['Let {kid} take it, and keep an ear', 0, ['A friend inside {rival} for nothing.', 'They will send word. You will see.', 'Go and eat their food.'], '{Kid} thinks about it for longer than you expected, and nods once.', 'folk-kid', [[6, 18, 'A shopping list in {kid}&#039;s handwriting. The third letter of every line says which night {rival}&#039;s cellar will be empty.', 'v+6 r+1 heat+3'], [4, 18, 'Nothing from {kid}. Then, on a wall you pass every day, in chalk: SORRY.', 'r-2']]],
        'c' => ['Shake hands and wish {kid} well', 0, ['You do not hold somebody by the collar.', 'They told us first. That is worth something.', 'Doors open both ways.'], 'It takes {kid} three tries to get down the back stairs.', 'folk-kid r+1 bar-1', [[1, 45, 'Half of {rival}&#039;s people have fallen out over the accounts. Nobody can say who taught {kid} to read them. The door on your back stairs was open this morning, and the plate was empty.', 'r+3 v+2']]],
    ]],

/* ---- the building ---- */
'rent1' => ['The landlord', 'books', 'key', 'day=6',
    ['It is a surprise to most of you that there is a landlord. His name is {m1}, he is eighty-one, and he has walked up four flights to say that the rent has not gone up in thirty years and that he is sorry.',
     'He would like half as much again. He would also like to sit down.'],
    'He took the stairs so that nobody could say he did not come himself.', 'It is a fair figure. I dislike fair figures. There is nothing to get hold of.',
    [
        'a' => ['Pay what he asks', 1.5, ['It is fair, and he said it to our faces.', 'I like a landlord who can hardly climb.', 'Cheaper than finding another cellar.'], 'He shakes hands with everybody, twice with {barman}, and forgets his hat.', 'r+1 next:rent2a:25', []],
        'b' => ['Offer him a chair and the old rent', 0, ['He wants company more than money.', 'Give him soup and see.', 'Thirty years is a sort of promise.'], 'He has the soup. He comes back on Wednesday, for more soup, and brings a photograph of the building with carriages outside.', 'bar+1 next:rent2a:28', []],
        'c' => ['Explain who lives here', 0, ['He must know. Everybody knows.', 'Rent is for people with other choices.', 'One look at the back room and he will go down again.'], 'He looks round the room at each of you, and says that he taught school for a while, and goes down again a step at a time.', 'v+1 r-2 bar-1 next:rent2b:20', []],
    ]],
'rent2a' => ['The landlord&#039;s chair is empty', 'bar', 'letter', 'never',
    ['{m1} did not come on Wednesday. {Barman} went round. It was in his sleep, with the wireless on.',
     'There is a nephew. The nephew has never seen the building and would like to sell it by the end of the month, to whoever is quickest. There is also an old will in a biscuit tin that is not quite signed.'],
    'He laughed here. I do not think he laughed there.', 'A signature is a small thing. I have a pen. I say nothing more.',
    [
        'a' => ['Buy the building from the nephew', 5, ['Then nobody can ever ask us to leave.', 'He would have liked us to have it.', 'Stop paying for walls we built.'], 'It takes eleven signatures. Afterwards you all stand in the street and look up at it, as if it might have changed.', 'r+3 books+1 folk=deed', [[1, 20, 'With no rent to pay, {books} has found something at the bottom of the month that she does not recognise. It is money.', 'v+8']]],
        'b' => ['Finish signing the will', 0, ['It is what he meant.', 'The nephew has never climbed those stairs.', 'It is one stroke of a pen.'], 'The pen does not shake at all. That is the part people remember.', 'heat+6 folk=deed', [[6, 22, 'The court believed it. The building is yours. Nobody has mentioned Wednesdays.', 'v+5 bar-1'], [4, 22, 'The court did not believe it, and was polite. There is a fine, and a new landlord, and he does not eat soup.', 'v-3 r-1 folk-deed']]],
        'c' => ['Bury him well, and let the rest go', 1.5, ['First things first.', 'He had nobody else to send flowers.', 'The building will still be there on Monday.'], 'There were more people at it than he had known. {Barman} read something short.', 'r+4 bar+2', [[1, 18, 'The nephew was at the back of the church. He has sold the building to somebody else, but put a line in the deed: the people on the top floor stay, at the old rent.', 'v+3']]],
    ]],
'rent2b' => ['The new owner', 'books', 'note', 'never',
    ['{m1} sold. He did not say so. A letter came, on thick paper, from a company with an address on the Hill and no names on it.',
     'They will be "renewing the site". You have until the end of the month. There is a diagram in which your building is a lawn.'],
    'I went to tell the old man what I thought. He gave me tea. I did not tell him.', 'No names means one name they would not want read out. I can find it, in time.',
    [
        'a' => ['Find the name', 1.5, ['Somebody signs the cheques.', 'I want to see the face that wants a lawn.', 'Quietly, and all of it.'], '{Books} takes the tram to the registry every day for a week in her good hat.', 'books+1', [[7, 9, 'The name belongs to a bishop&#039;s brother. It took one photograph of one page. The lawn has been moved to the next street.', 'r+4 v+2'], [3, 9, 'The name turned out to belong to somebody who had been expecting you, and who offered terms. You keep the house. They keep a key.', 'v-2 r-1']]],
        'b' => ['Make the site expensive', 0, ['Builders are superstitious.', 'It would be a pity about the drains.', 'No gang ever lost to a diagram.'], 'The surveyor&#039;s van will not start. Nor will the next one. The drains do something nobody can explain.', 'heat+6 r+1', [[6, 14, 'The company has discovered a rare newt. It says so in the paper. You have never seen a newt.', 'r+3'], [4, 14, 'They came with a court order and a great many hats. You kept the building, and paid for the van.', 'v-3']]],
        'c' => ['Go to {m1} and say sorry', .5, ['We started it.', 'He might still have a page they missed.', 'Take soup.'], 'He lets you stand on the step for some time. Then he goes and gets a biscuit tin.', 'bar+2', [[1, 10, 'In the tin was the ground lease, which he had not sold, because nobody had asked him nicely. It is in your vault.', 'r+2 v+3 folk=deed']]],
    ]],

/* ---- the till ---- */
'till1' => ['The till is short', 'books', 'coin', 'day=14',
    ['{Books} asks to see everybody at once, which has never happened. The bar till has been short every Friday for two months. The same amount, to the coin.',
     'There is one person who closes on Fridays. {Barman} is polishing a glass that is already clean.'],
    '...', 'I have counted it four times. I would have given a good deal for it to be five.',
    [
        'a' => ['Ask {barman}, kindly', 0, ['The same amount to the coin is not greed.', 'Eleven years of clean glasses. Ask.', 'Shut the door first.'], '{Barman} puts the glass down. It is for {n2}, who used to have this job, and who cannot work now, and who would not have taken it if it had been offered. "So I did not offer it. I just took it round."', 'bar+2 next:till2:20', []],
        'b' => ['Say nothing and mark the notes', 0, ['Know first. Speak after.', 'It could be anybody with a key.', 'I want to see where it goes.'], 'On Friday {kid2} from the newsstand follows a marked note across town and up five flights, to a door with a wreath on it, and an old hand that takes it.', 'books+1 next:till2:16', []],
        'c' => ['Out. Tonight', 0, ['A till is a till.', 'If it was me you would do the same.', 'We cannot have it and we cannot be seen to have it.'], '{Barman} folds the apron into four, and lays it on the bar, and leaves the key on top of it. The bar is very quiet. Somebody else will have to be found.', 'firebar books-2 r-1', [[1, 12, 'An old {n2} climbed all your stairs to give back two months of Fridays, in coins. "I did not know where it came from. I thought it was from all of you."', 'v+.5 r-2']]],
    ]],
'till2' => ['Fridays', 'bar', 'glass', 'never',
    ['So now everybody knows about {n2}: forty years behind other people&#039;s bars, eleven of them behind yours, before the hands went.',
     '{Barman} has offered to work it off. {Books} has said, looking at nobody, that there is a column in the ledger with nothing in it.'],
    'I should have asked. I did not like to ask.', 'It could be headed Sundries.',
    [
        'a' => ['Put {n2} in the ledger', 1.2, ['We look after our own. That is the whole idea.', 'One day it will be us up those stairs.', 'Sundries it is.'], 'The column is not headed Sundries. It is headed with the name, in ink.', 'r+3 bar+2 books+1', [[1, 26, 'People have heard about the column. Two old hands who swore they would never work for anybody again have been seen reading your card.', 'r+3']]],
        'b' => ['Bring {n2} back to sit at the bar', .5, ['There is an empty stool by the wall.', 'You do not need hands to tell a story.', 'It would do the young ones good.'], '{n2} sits on the last stool and tells everybody they are doing it wrong. Takings are up.', 'bar+1 folk+elder', [[1, 20, 'It turns out {n2} knows where every wall in this district is thin.', 'v+4']]],
        'c' => ['It is finished. It stops now', 0, ['No more secrets, even good ones.', 'Then it is even. Leave it.', 'We are not a parish.'], '{Barman} says yes, of course, and is on time every day after that, and hums nothing.', 'bar-2', [[1, 15, 'On Friday every one of you, separately, was seen on the same five flights of stairs with something under a coat. Nobody has mentioned it.', 'r+1']]],
    ]],

/* ---- the rival's offer ---- */
'offer1' => ['An offer from {rival}', 'both', 'letter', 'men=2',
    ['{Rival} have sent a card with a black edge, which turns out to be simply the card they had. They would like to talk about {street}. They will take the odd numbers. You would have the even.',
     '"Nobody," it says, "need be woken up at night."'],
    'Their barman is my wife&#039;s brother. He says they are tired.', 'The even side has the bakery. The odd side has the bank. I expect they thought we would not walk down it and look.',
    [
        'a' => ['Take the even numbers', 0, ['A bakery is open every day.', 'I would like to sleep.', 'Half a street without a fight is a whole street.'], 'It is signed on the back of the black card, there being no other paper.', 'v+2 next:offer2:14', []],
        'b' => ['Ask for the bank', 0, ['They wrote first. They are the ones who are tired.', 'Never take the first half.', 'Let them have the bakery and get fat.'], 'There is a silence of six days. Then a new card, white this time. It says: "We walked down it too."', 'r+1 next:offer2:12', []],
        'c' => ['Send the card back in pieces', 0, ['All of it or none.', 'We do not cut streets.', 'I know what tired people do next.'], '{Barman} posts it in an envelope full of flour, from the bakery.', 'r+2 heat+2', [[5, 8, 'They came for the bakery at night. The baker, who is up at three, met them with the long shovel. He sends his bill.', 'v-1.5 r+2'], [5, 8, 'Nothing happened on {street}. It has gone on not happening, every night, and nobody can sleep.', 'r+1']]],
    ]],
'offer2' => ['Dinner with {rival}', 'both', 'glass', 'never',
    ['To seal it, {rival} have asked you to dinner. A long table at {n1}&#039;s, everybody&#039;s back to a wall, which took some arranging.',
     'Between the fish and the meat, one of theirs leaned over and offered to sell you the rest of them.'],
    'I would not buy a person who is selling at table.', 'I would like to know the price. Only to write it down.',
    [
        'a' => ['Buy what he is selling', 2, ['If he will sell them he will not stop at us. Better we hold him.', 'We did not ask. He offered.', 'I want to know where they keep the good stuff.'], 'It goes across under a napkin. He eats very well after that.', 'books-1', [[5, 10, 'What he sold you was true. {Rival} have lost a shipment, and think it was the weather.', 'v+8 heat+4 r-1'], [5, 10, 'What he sold you was a story, and {rival} wrote it. They sent the napkin back, laundered.', 'r-3']]],
        'b' => ['Tell {rival}, at the table', 0, ['We signed something.', 'Then they owe us their whole house.', 'It is the only thing nobody will expect.'], 'Nobody shouts. One chair is empty by the time the meat comes, and the talk turns to horses.', 'r+4 bar+1', [[1, 14, 'A barrel has been left on your step, the good one, the one {rival} do not sell. There is no card. They have run out of cards.', 'v+4 next:offer3:40']]],
        'c' => ['Pretend not to have heard', 0, ['It is a test. Eat your meat.', 'Whoever is behind it wants an answer. Do not give one.', 'I did not come here to work.'], 'You talk about the fish. Across the table two of theirs look at each other, and one of them pays the other something.', 'r+1', [[1, 12, 'It was a test. {Rival} have doubled their half of the street sweeper&#039;s wages, which is a kind of love letter.', 'v+2 next:offer3:45']]],
    ]],
'offer3' => ['{Rival} need a favour', 'bar', 'hat', 'never',
    ['Late, and by the back stairs: the whole head of {rival}&#039;s house, alone, with a small bag. Something has gone very wrong over there, and there is nobody left on that side of {street} to ask.',
     'It is for three nights. "You may say no," they say. "I would."'],
    'There is soup. That is all I am saying.', 'If this were ever found out it would cost us. If we did not, I would have to write that down as well.',
    [
        'a' => ['Three nights. Nobody saw anybody', .5, ['They sat at our table.', 'The day will come when I am on those stairs.', 'Somebody has to be the sort of house that does.'], 'They sleep in the yard room and wash their own cup.', 'r+2 heat+4 bar+2 deed:hid', [[1, 20, '{Rival} are back on their side of the street, thinner and quieter. The bank is yours now, they say. They were never comfortable with banks.', 'v+7 r+3']]],
        'b' => ['Three nights, for the odd numbers', 0, ['A favour has a price when it is this late.', 'They would do it to us. They said so.', 'Get it on the black card.'], 'They sign on the bag. The pen does not work and nobody has another and it takes a long time.', 'v+4 bar-1', [[1, 25, 'You hold the whole of {street}. {Rival} pay what they owe on the day, and cross over when they see you.', 'v+3 r-1']]],
        'c' => ['No', 0, ['We have people of our own up here.', 'It is somebody else&#039;s fire.', 'They told us we could.'], '"Quite right," they say, and lift the bag, and are careful with the door.', 'bar-2 r-2', [[1, 18, 'There is somebody new behind the desk at {rival}&#039;s. They have never heard of the bakery, or of you, or of any card.', 'v-2 r-1']]],
    ]],

/* ---- behind the wall ---- */
'wall1' => ['Behind the plaster', 'both', 'ledger', 'day=21',
    ['A pipe went on Tuesday, and behind it there was a cupboard, and in the cupboard a ledger that is not ours.',
     'Somebody had this house before. The last page is a list of eleven names. Ten are crossed out, neatly, on ten different days. The eleventh is {n2}.'],
    'There was a glass in there as well. I have washed it.', 'It is a very good hand. I would have hired it.',
    [
        'a' => ['Look for {n2}', .8, ['Somebody should tell them it was found.', 'I want to know how it ended.', 'If I were on a list I would like to be asked about it.'], '{Barman} puts a line in the small advertisements: "Will the eleventh kindly call."', 'bar+1', [[1, 12, 'An answer, on lined paper: "I will come when my knee allows."', 'next:wall2:9']]],
        'b' => ['Work through the ledger', 0, ['It is a map if you read it right.', 'They never spent it all. Nobody does.', 'Quietly. Before anyone knows we have it.'], '{Books} takes the ledger to bed with her like a novel.', 'books+1', [[1, 11, 'On page forty the sums stop balancing by exactly one box, and there is a drawing of our own cellar.', 'next:wall2:8']]],
        'c' => ['Wall it up again', .3, ['It was put there by somebody who meant it.', 'Ten is enough.', 'We have our own names to mind.'], 'The plasterer asks no questions. In the wet of the new wall somebody has written eleven initials with a finger.', 'r+1', [[1, 30, 'An old party in a good coat stood across the road for an hour looking up at the new plaster, touched their hat to it, and went.', 'r+3']]],
    ]],
'wall2' => ['The eleventh', 'both', 'crate', 'never',
    ['{n2} is ninety, and sits in your best chair as if it had been kept for the purpose. "We buried a box," says {n2}. "All eleven of us. We swore that the last one would open it. Then I got to be the last one, and I did not care to."',
     'It is under the third flagstone in your cellar. It has been under your feet the whole time.'],
    'Look at the hands. Those are a bartender&#039;s hands.', 'I shall want it counted in front of two people.',
    [
        'a' => ['Open it with {n2}, all together', 0, ['It is not ours. It might be ours to see.', 'Eleven people waited for this.', 'Somebody bring the good glasses. Eleven of them.'], 'It is money, some of it no longer money, and eleven photographs. {n2} takes the photographs, and tells you which one could sing.', 'v+6 r+3 bar+2', [[1, 28, '{n2} has died, at ninety, in a chair. They asked for your people to carry the box. There were only six of you needed. Everybody went.', 'r+4 folk=eleven']]],
        'b' => ['Wait until {n2} has gone home', 0, ['Why upset them?', 'They said themselves they did not care to.', 'It is our cellar.'], 'It comes up at midnight. It is a good deal of money and some pictures. Nobody knows which one could sing.', 'v+8 bar-2', [[1, 15, '{n2} sent a card. "I heard the flagstone had been moved. I had hoped to be asked." {Barman} has pinned it up where everybody has to pass it.', 'r-3']]],
        'c' => ['Leave it where it is', 0, ['A promise is a good foundation.', 'Then we are the twelfth. All of us.', 'I like knowing it is there.'], '{n2} looks at you for some time and then laughs, and asks for a second glass. The cellar is a room people lower their voices in now.', 'r+4 books-1 folk=eleven', [[1, 40, 'A lawyer&#039;s letter. {n2} left you the coat, and a sum "for the upkeep of the third flagstone".', 'v+6 r+1']]],
    ]],
];
