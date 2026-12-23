<?php
/**
 * What somebody learns by turning up to work, and the big job at each kind of place (engine/mods/Insider.php). Plain text: the page escapes it.
 *
 * 'spots'  three places to keep your eyes: [name, what is learned there, [pieces]]. A piece is [what sort of thing it is, its name, what it is].
 *          The sorts are those of MCC_INSIDER_FORMS: tip, key, coat, eye, file.
 * 'eye'    the place's own detective: [name, the number their face is drawn from, method (MCC_INSIDER_METHODS), who they are].
 * 'job'    [what it is called, what there is to take, the three things to get ready, the three moments of the night].
 *          To get ready: [name, the careful way, the bold way]. A moment: [what is in front of you, the quiet way, the greedy way], a way being [what you do, how it goes, how it does not].
 */
return [
'docks' => [
    'eye' => ['Mr Amos Dredge', 123, 'things', 'Tallyman to the harbour company for thirty years. Counts a room before he says good evening to it.'],
    'spots' => [
        ['The bonded shed', 'Keys, and which crate is which', [
            ['tip', 'Container forty-one', 'It came off the Marigold on Monday with the paperwork for tinned pears. Four men carried it. Nobody carries pears like that.'],
            ['key', 'The key to shed nine', 'The watchman has two, and has reported one of them lost. He was right, for a day.'],
            ['tip', 'A crane that is out of order', 'It is not. It stands over the wrong berth until Thursday, because somebody wants the light off that corner.'],
            ['key', 'A customs seal, not yet used', 'It goes back in the drawer on inspection day. Until then it will close anything as if it had never been open.']]],
        ['The gangway', 'Who looks away, and what they wear', [
            ['eye', 'A watchman who reads', 'He is on the last chapter. Between two and three he would not notice a brass band.'],
            ['coat', 'A pilot\'s jacket', 'Left on a rail by a man who went home happy. Nobody has ever stopped a pilot to ask him anything.'],
            ['eye', 'The harbour launch', 'It turns back at the second buoy this week. The engine is sulking, and so is the sergeant.'],
            ['coat', 'Two oilskins with a number on the back', 'The number belongs to a gang of six that is on holiday.']]],
        ['The manifest office', 'Papers, and what they leave out', [
            ['file', 'A page missing from the ledger', 'You know which page, because you were sent to buy the glue.'],
            ['tip', 'A berth booked in a dead man\'s name', 'He has been dead two years and is expected on the Friday tide, with six tons.'],
            ['file', 'A manifest with two weights on it', 'One is for the ship and one is for the taxman. Somebody will want them never to meet.'],
            ['tip', 'The pay boat', 'Wages for nine ships come over the water in a rowing boat, because nobody would believe it.']]]],
    'job' => ['The strongroom of the Marigold', 'She is laid up for repairs with her strongroom still full, and the only people allowed aboard are the people mending her. You are one of those.', [
        ['The way aboard', 'Loosen one bolt of the gangway rail a shift', 'Walk off with the second mate\'s keys for an hour'],
        ['The empty hour', 'Learn who sleeps where, by bringing them tea', 'Change the watch list in your own hand'],
        ['The boat', 'Row past every evening until nobody looks up', 'Leave a boat tied under the stern, and hope']], [
        ['Twenty to three. The gangway creaks for everybody but the cat.', ['Go up behind the cat', 'You step where it steps. It seems to approve.', 'The cat was taking a different route. A plank says so, loudly.'], ['Go up with a handcart', 'You look like work. Nobody looks at work.', 'The wheel wants oil. You had noticed that on Tuesday.']],
        ['The strongroom door is older than the ship, and so is the lock.', ['Take the top shelf only', 'Small boxes, wrapped in newspaper from another country.', 'The top shelf is the one with the bell on it.'], ['Take the bottom shelf as well', 'It is heavy in the way that you hoped.', 'It is heavy in the way that floors remember. One box goes through to the bilge.']],
        ['The tide has turned early. So has somebody with a lamp.', ['Lie flat and drift', 'The lamp counts the bollards, finds them all, and goes home.', 'The boat drifts beautifully, straight to the police steps.'], ['Go back for the last box', 'He is lighting his pipe. It takes him three matches. You need two.', 'It takes him one match.']]]]],
'door' => [
    'eye' => ['Mrs Halima Reyes', 144, 'people', 'Used to run the cloakroom. Will sit down beside you, ask after your mother, and know everything by the time the ice has melted.'],
    'spots' => [
        ['The cloakroom', 'What is in the pockets', [
            ['key', 'A hotel key with no name on it', 'It fell out of a fur. The fur has not been asked about it and would rather not be.'],
            ['coat', 'A chauffeur\'s cap and gloves', 'He went home with the cook. He will want them back on Tuesday.'],
            ['key', 'A copy of the cellar key', 'The original hangs by the owner\'s bed. This one was cut from a bar of soap.'],
            ['coat', 'A waiter\'s jacket, size large', 'With a tray you can go anywhere. The jacket is only for people who look twice.']]],
        ['The queue', 'Who is coming, and who will not be looking', [
            ['eye', 'A constable with a tab', 'It is a long tab. He would take a different street home if it were ever torn up.'],
            ['tip', 'A jeweller, celebrating', 'He has told four people that the shop is shut until Wednesday. He was holding the door open at the time.'],
            ['eye', 'The doorman across the road', 'You nod to each other. This week it is his turn not to have seen anything.'],
            ['tip', 'A wedding party\'s hired cars', 'Eleven rich houses, one night, and everybody in the same room with a band.']]],
        ['The owner\'s table', 'What gets said when the music is loud', [
            ['file', 'A napkin with sums on it', 'He burned the other one. He thought that this was the other one.'],
            ['tip', 'The night the takings go early', 'Not Saturday, for once. He has got nervous, and it has made him regular.'],
            ['file', 'The members\' book', 'Forty people were here on a night when they have sworn that they were not.'],
            ['tip', 'A buyer who carries cash', 'He does not trust banks, and says so to strangers, and pats the pocket.']]]],
    'job' => ['The Friday takings', 'Four nights of money go down to the cellar in a hatbox, because the owner thinks that nobody has noticed the hatbox.', [
        ['The cellar door', 'File a little off the bolt each night', 'Take the lock out, and put back one like it'],
        ['The loud half hour', 'Ask the band which number runs long', 'Tell the dancers that it is somebody\'s birthday'],
        ['The way home', 'Carry something out every night, until it is what you do', 'Pay the taxi rank to be elsewhere']], [
        ['The trumpet has started. You have six minutes, and he has eight choruses.', ['Go down with a crate of empties', 'Everybody moves out of the way of empties.', 'One bottle rolls. It takes every stair separately.'], ['Go down with a dinner', 'The guard is hungry and says that you are a saint.', 'The guard has eaten, and has questions about the fish.']],
        ['There is the hatbox. There are, in fact, three hatboxes.', ['Take the scuffed one', 'It is always the scuffed one.', 'Inside is a hat. By now you have been a while.'], ['Take all three', 'Two of money and one hat, which suits you.', 'You drop one in the light. It is the honest one, and it rolls.']],
        ['The queue is still round the corner, and all of it can see you.', ['Go out past them, yawning', 'They hope that you are leaving because there is room now.', 'Somebody asks if it is a hat shop.'], ['Stop and let two of them in', 'They will swear that you were at the door all night, and mean it.', 'You let in the owner\'s brother.']]]]],
'press' => [
    'eye' => ['Miss Constance Ley', 139, 'paper', 'Chief proofreader. Can tell who typed a thing from which key sticks, and has a tin of samples.'],
    'spots' => [
        ['The news desk', 'What will be printed on Friday', [
            ['tip', 'Friday\'s front page', 'It is about a bank, and it is true, and until Friday only five people know it. The bank is not one of them.'],
            ['tip', 'A society wedding\'s seating plan', 'With the names of the houses that will be empty. It goes on page nine, for anybody with patience.'],
            ['file', 'A story that was spiked', 'Somebody paid for it not to exist. It exists in your drawer.'],
            ['tip', 'A tip about a tip', 'The police have told the paper to be at a corner on Thursday. So they will not be at any other.']]],
        ['The darkroom corridor', 'Who may go where', [
            ['coat', 'A press card with a bad photograph', 'It looks like nobody, which is to say like you.'],
            ['eye', 'A police reporter\'s friend', 'He plays cards with the night desk on Wednesdays. On Wednesdays the night desk is slow.'],
            ['coat', 'A photographer\'s coat', 'Flash powder in one pocket, sandwiches in the other. Doors open for both.'],
            ['eye', 'A censor who has given up', 'He signs whatever is under his hand by four o\'clock. You have seen what is under his hand.']]],
        ['The morgue, downstairs', 'Old papers that still bite', [
            ['file', 'A cutting about a judge', 'Thirty years old. He was young, and so was the horse.'],
            ['key', 'The key to the plate store', 'Every banknote advertisement this city ever ran is in there, on copper.'],
            ['file', 'Two photographs of one alibi', 'He was at the opera. The opera has a clock. So has the other photograph.'],
            ['key', 'A skeleton key marked PRESS', 'It opens every kiosk in the city. It has opened some other things too.']]]],
    'job' => ['The Sunday wages', 'Three editions, two hundred wages, and one safe behind the obituaries. On Saturday night nobody in the building is looking at anything but the clock.', [
        ['The safe', 'Listen to it being opened, from the next desk', 'Send the cashier\'s spectacles to be mended'],
        ['The deadline', 'Learn which page is always late', 'Lose a page yourself, and find it again at ten'],
        ['The bundles', 'Tie bundles with the van boys until they stop asking why', 'Put your own man on the van']], [
        ['The presses start. From now on nobody can hear, and nobody will be asked to.', ['Walk down with a proof in your hand', 'You frown at it. Four people get out of your way.', 'Somebody frowns back, and points at a comma.'], ['Run, shouting HOLD THE FRONT', 'They all run the other way.', 'They hold the front. Now everybody wants to know why.']],
        ['The safe is open a finger\'s width. The cashier has gone to see about his tie.', ['Take the packets from the back', 'They will count the front ones first. They always do.', 'The back row is stuck down with toffee. It tears.'], ['Take the petty cash book as well', 'It was never petty. That is why they hid it.', 'It is chained to the shelf. You find that out with the whole shelf.']],
        ['Four hundred bundles are going down the chute. One of them is yours.', ['Send it ninth', 'Nine is a number that nobody counts.', 'The van boy sits on it. He says that it is lumpy news.'], ['Ride down with it', 'It is the best way to leave any newspaper.', 'You arrive before the bundle does, at the foreman\'s feet.']]]]],
'garage' => [
    'eye' => ['Tobias Wrenn', 135, 'things', 'Stores keeper. Hangs every spanner on its own painted outline, and looks at the outlines.'],
    'spots' => [
        ['The ramp', 'What is under other people\'s cars', [
            ['key', 'A key pressed in putty', 'The car was in for its brakes. The house was on the same ring.'],
            ['tip', 'A boot with a false floor', 'You tightened it for him. He tipped you too much, and drives on Thursdays.'],
            ['key', 'The bank manager\'s spare', 'It hangs on your board with a tag on it, until his radiator comes.'],
            ['tip', 'An armoured van with a slow leak', 'It will stop at the top of the hill on every run until somebody finds the nail. You have found the nail.']]],
        ['The breakdown lorry', 'Where nobody asks what you are doing', [
            ['coat', 'Overalls from the electric company', 'They came in round a gearbox. They are clean on the outside.'],
            ['eye', 'A traffic man who owes you a clutch', 'He could find himself on the other side of town, admiring a junction.'],
            ['coat', 'A tow company\'s jacket and a hook', 'You could take a car from under its owner and be thanked.'],
            ['eye', 'The night man at the car pound', 'He sleeps in whichever is the best car. It is never the one by the gate.']]],
        ['The invoice spike', 'Bills, and who they are really for', [
            ['file', 'A bill for a dent', 'The date is right and the dent is right. The man on trial for it is somebody else.'],
            ['tip', 'Nine cars, one address', 'All of them in on the same day for quieter engines. That is a plan, or a choir.'],
            ['file', 'A logbook with a page cut out', 'You have the page. It was wedging the door.'],
            ['tip', 'The day the fuel money goes across', 'In a biscuit tin, on the back seat, under a dog that likes you.']]]],
    'job' => ['The count of the hire cars', 'Forty hire cars bring their money in on the last night of the month, and it all sits in the inspection pit under a sheet of plywood, because who would look there.', [
        ['The pit', 'Take one brick a shift out of the drain wall', 'Swap the plywood for some of your own'],
        ['The dead time', 'Learn when the boss has his supper', 'Ring him from the box on the corner, as his wife'],
        ['A car nobody knows', 'Build one out of the scrap, slowly', 'Borrow a customer\'s, and hope it is not wanted']], [
        ['The lamp in the office goes out. Then it goes on again. Then out.', ['Wait for the third out', 'He had forgotten his hat. Now he has it.', 'You wait so well that the dog comes to wait with you, and barks about it.'], ['Go on the second', 'You are in the pit before he has found the door.', 'He had forgotten his hat, and it is beside you.']],
        ['Forty tins. Each has a name on it, and some of them are friends.', ['Take from every tin, a little', 'Nobody will be sure for weeks.', 'It takes an age, and you put a lid on the wrong tin.'], ['Take the tins', 'All forty, in a tyre. It rolls.', 'All forty, in a tyre. It rolls the wrong way.']],
        ['The big door is on a chain. The chain has things to say.', ['Oil it, link by link', 'It goes up like a curtain.', 'You run out of oil two feet from the top.'], ['Go through the front, with the lamps on', 'A constable salutes. It is that sort of car.', 'A constable salutes, and then thinks about it.']]]]],
'ward' => [
    'eye' => ['Matron Philippa Ord', 107, 'hours', 'Knows how long everything takes. If you were gone eleven minutes, she would like to hear about the other four.'],
    'spots' => [
        ['The night admissions', 'Who came in, and with what', [
            ['tip', 'A hole in a good coat', 'He came in at three and was gone by five. He asked twice whether the safe had shut. The coat has a tailor\'s label with an address.'],
            ['file', 'A night with no name in the book', 'You stitched him. You remember the hour, and what he said it was, and it was not a railing.'],
            ['tip', 'A guard with his arm in plaster', 'He is on again tonight anyway, at the left-hand door, and cannot lift anything heavier than a cup.'],
            ['file', 'A bullet in an envelope', 'Somebody will want it to be a different size. Envelopes get mixed up.']]],
        ['The linen room', 'Whites, and the people who trust them', [
            ['coat', 'A doctor\'s coat, pressed', 'With a pen in the pocket. The pen is what does it.'],
            ['eye', 'An ambulance crew that owes you', 'They can be a long time coming, or very quick, and nobody will ask which they were.'],
            ['coat', 'A porter\'s jacket and a trolley', 'A sheet, a trolley, and an expression. People take their hats off.'],
            ['eye', 'A constable sat by a bed', 'He is allergic to something. You know which vase it is in.']]],
        ['The medicine cupboard', 'Keys, and what is signed for', [
            ['key', 'The spare to the dispensary', 'It lives in the skeleton\'s ribs, for a joke that everybody has forgotten.'],
            ['tip', 'A specialist\'s house calls', 'Six rich houses, in order, with the hours. The dogs are marked with a cross.'],
            ['key', 'The key to the chapel passage', 'It comes out behind three banks. Nobody has died that way in years.'],
            ['tip', 'A patient who talks in his sleep', 'It is a number. He says it in the same order every night.']]]],
    'job' => ['The founder\'s legacy', 'Old Mrs Brandreth left the infirmary her diamonds and a clause that they never leave the building. They are in the pharmacy safe, behind the castor oil.', [
        ['The pharmacy', 'Count the steps in the dark until you can do it asleep', 'Have the lock changed for the good of the patients'],
        ['The quiet corridor', 'Move one bed a night, always for a reason', 'Close the corridor for a fever that nobody has'],
        ['The laundry', 'Learn the laundry man\'s children\'s names', 'Send your own basket, with your own label']], [
        ['Ten past four, when even the clocks lower their voices.', ['Go in your socks', 'The only sound is somebody dreaming about a train.', 'Bed nine asks for water. Then so does bed ten.'], ['Go with a trolley, whistling', 'You are so plainly at work that you are invisible.', 'You wake the ward. They request a different tune.']],
        ['The safe has two dials and a holy picture.', ['Leave the settings, take the stones', 'It will look whole until the bishop comes.', 'One stone goes into the castor oil. You go in after it.'], ['Take the settings too', 'They were in gold. She was that sort of founder.', 'A tiara does not go up a sleeve quietly.']],
        ['The laundry van is early, and Matron is on the stairs.', ['Be ill', 'She feels your forehead and sends you home. You were warm.', 'She feels your forehead. It is a doctor that she sends for.'], ['Help her carry something', 'She will say that you were with her. You were, for nine minutes.', 'She asks you to hold the lamp. It lights your pockets.']]]]],
'office' => [
    'eye' => ['Mr Lucian Fold', 155, 'paper', 'Internal audit, one room, no window. Has never raised his voice, or closed a file.'],
    'spots' => [
        ['The registry', 'Which file is thin', [
            ['file', 'A thin file', 'It was thick in March. You know who had it in April, because you carried it.'],
            ['tip', 'An address that is not an address', 'It is a wall. The city pays rent for it, every month, in cash.'],
            ['file', 'A complaint, twice stamped', 'If the second stamp was ever wrong, a good many things fall down behind it.'],
            ['tip', 'The plans of a bank\'s new vault', 'They need a permit for the drains. The drains are drawn beautifully.']]],
        ['The front counter', 'Who is let through, and who lets them', [
            ['coat', 'An inspector\'s badge and hat', 'Weights and measures. People will show you anything, so as to be rid of you.'],
            ['eye', 'A clerk of the court with a bad back', 'He will be lying down on Thursday, and what he does not list does not happen until he can stand up.'],
            ['coat', 'A surveyor\'s jacket and a striped pole', 'You may stand in the middle of any road in the city and be driven round.'],
            ['eye', 'A licensing man who is retiring', 'He has stopped reading them. He has two weeks to go, and a boat.']]],
        ['The key room', 'Everything the city has ever locked', [
            ['key', 'A master for the municipal doors', 'Baths, bandstands, and one door in a bridge.'],
            ['key', 'The key to the old post office', 'The post office moved. The tunnel to the bank did not.'],
            ['tip', 'The day the meters are emptied', 'All of them, across four districts, by one man with a cart and a bad knee.'],
            ['key', 'A box marked LOST, SAFES', 'It has eleven keys in it. One has a tag that you recognise.']]]],
    'job' => ['The parking fund', 'Forty years of fines were to build a park. There is no park. There is a very full safe on the third floor, and a committee that meets to feel bad about it.', [
        ['The third floor', 'Get your name on one more list each week', 'Sign yourself in as the committee'],
        ['The minutes', 'Learn which meeting always runs over', 'Call a meeting, about chairs'],
        ['The paper that says so', 'Fill in the right form, a line at a time', 'Fill in the wrong form and stamp it twice']], [
        ['The committee has gone in. Item one is the apologies.', ['Wait for item two', 'Item two is the biscuits. You have an hour.', 'There is no item two. Eleven people come out.'], ['Go in and take the minutes', 'They thank you, and ask you to fetch the file. From the safe.', 'They ask you to read the minutes back.']],
        ['The safe wants two signatures. You have been practising both.', ['Take the old notes', 'Nobody has the numbers. The man who had them retired.', 'The old notes are in with the old mice.'], ['Take the new notes too', 'They still have the bank\'s band round them, like a present.', 'They have numbers, and somebody likes numbers.']],
        ['The man at the front door has a book, and wants your time in it.', ['Write the true time', 'Nobody checks a true thing.', 'It is the only true time in the book. It stands out.'], ['Ask him for a hand with the bag', 'He carries it down for you. He tells you about his feet.', 'He asks what the city has in it that is so heavy.']]]]],
'stage' => [
    'eye' => ['Ferdinand Astley-Moore', 72, 'people', 'Stage manager. Watches faces for a living and has seen every one of yours, from the side.'],
    'spots' => [
        ['The wardrobe', 'You can be anybody by the interval', [
            ['coat', 'A police inspector, complete', 'Act two. It has a real whistle, and boots that he left behind.'],
            ['coat', 'A bishop\'s travelling outfit', 'Nobody has ever searched a bishop. There is room in the sleeves for a small organ.'],
            ['key', 'The key to the scene dock', 'It lets a house in at one end of the building, and out at the other.'],
            ['coat', 'Four sets of footman\'s livery', 'The buttons are painted. By candle nobody can tell, and the rich love a candle.']]],
        ['The dressing rooms', 'What people say with half a face on', [
            ['tip', 'A leading man\'s creditors', 'They meet on Tuesdays to decide about him, and all of them bring what they have collected.'],
            ['eye', 'A detective who loves a dancer', 'He is in the third row every night until ten. He could be in the third row for longer.'],
            ['tip', 'An admirer\'s emeralds', 'She has sent them back four times. They come and go by the same boy, on the same bicycle.'],
            ['eye', 'A judge who wrote a play', 'He would so like to know whether it might be put on. He is in a listening mood.']]],
        ['The box office', 'Where everybody will be, and until when', [
            ['tip', 'The gala seating plan', 'Two hundred of the best houses in the city, with nobody in them from eight until eleven.'],
            ['file', 'A ticket stub, torn at the wrong hour', 'It says that he was in row F. Row F says that he was not.'],
            ['tip', 'The night the takings are counted twice', 'The manager does not trust the manager. For an hour it is all on one table.'],
            ['file', 'A photograph of a first night', 'You are looking at the stage. Somebody ought to have been looking at the box on the left.']]]],
    'job' => ['The angel\'s money', 'A backer has paid for a new musical in cash, in a trunk, and the trunk is on stage every night as a trunk. It was his idea. He finds it very funny.', [
        ['The trunk', 'Have a copy made, one hinge at a time', 'Paint another trunk in the interval'],
        ['The blackout', 'Time the lights every night for a week', 'Ask for a longer blackout, for art'],
        ['The stage door', 'Leave late with the same bag until it is a joke', 'Tell the doorkeeper that you are getting married']], [
        ['The lights go. The orchestra holds a chord, and so does your heart.', ['Change trunks on the beat', 'One down, one up. The tenor sits on the new one.', 'The tenor sits down a beat early, on nothing.'], ['Go on as a peasant', 'There are eleven peasants. Nobody has ever counted.', 'The spotlight likes your face. You have a line now.']],
        ['Under the stage, by one candle, with a waltz going on overhead.', ['Take what is on top', 'It was packed by somebody who trusted the bottom less.', 'The waltz stops. You do not.'], ['Take it to the boards', 'There is a second layer, and a note that says HA.', 'The note says I KNEW IT. It is dated.']],
        ['They are calling everybody back for the bow.', ['Take the bow', 'You were there. Nine hundred people saw you.', 'Your costume rustles. The front row looks up.'], ['Leave during the applause', 'It feels, for once, as if it were for you.', 'The doorkeeper asks how it went. He asks how everything went.']]]]],
'tables' => [
    'eye' => ['Count Ilya Brazhnik', 115, 'hours', 'House eye. Not a count. Sits under the clock with a cold tea and knows what every hand in the room was doing at ten past.'],
    'spots' => [
        ['The cage', 'When the money moves', [
            ['tip', 'The hour the cage is changed', 'For four minutes there are two cashiers and no guard, and each thinks that the other has it.'],
            ['key', 'A chip box key', 'All the boxes are the same make. The maker had one idea, and it was a good one.'],
            ['tip', 'A courier with a limp', 'It is not a limp. It is forty thousand, in the left shoe.'],
            ['key', 'The key to the money lift', 'A dumb waiter with a very good education. It goes down to the street.']]],
        ['The private room', 'Who is losing, and what they would give', [
            ['eye', 'A captain in the hole', 'He is down more than he makes. He would lose a report before he would lose his house.'],
            ['tip', 'A man who has staked his gallery', 'He lost. The pictures have not been told, and are still on the wall until Monday.'],
            ['eye', 'A night watchman with a system', 'The system needs him here from one until four. The warehouse needs him then too.'],
            ['tip', 'The safe behind the good loser', 'He smiled all evening. Then he gave the address of his house to a cab, and told it not to hurry.']]],
        ['The marker drawer', 'Who owes, and who signed', [
            ['file', 'A signature that was at the tables', 'He swore on a bible that he was at home with a cold. Here he is, with a pair of eights.'],
            ['coat', 'A dealer\'s waistcoat', 'It has no pockets. That is why people trust it, and why you have sewn one in.'],
            ['file', 'A marker nobody has called in', 'He would do a good deal to have it go on being nobody.'],
            ['coat', 'A high roller\'s evening clothes', 'He left in a barrel. They were cut for somebody who is expected everywhere.']]]],
    'job' => ['The house reserve', 'If everybody won at once the house would need a great deal of money by morning. It keeps it under the roulette, where people lean on it.', [
        ['The wheel', 'Loosen one screw of the table a night', 'Have the table sent out to be polished'],
        ['A long run of luck', 'Learn whose luck everybody watches', 'Give somebody some luck'],
        ['The cards out of it', 'Carry the dead decks to the bins every night', 'Order a hundred new decks, in one large box']], [
        ['Somebody at the far table has won nine times. The whole room has gone to stand behind them.', ['Go under with a dropped chip', 'You are looking for a chip. Take all the time you like.', 'A guest kindly gets down and helps you look.'], ['Close the table, and draw the curtain', 'The house is always closing something.', 'The Count looks at the clock. It is not a time for closing things.']],
        ['There it is, in rows, under the felt, warm from a year of elbows.', ['Take every other bundle', 'It still feels full when you lean on it.', 'It sags. The ball starts to favour red.'], ['Take every bundle, and put in decks', 'Fifty-two at a time. The weight is almost right.', 'You run out of cards at the corner that people lean on.']],
        ['The tenth time, they lose, and three hundred people turn round.', ['Be dealing', 'You were dealing all along. Look, there are the cards.', 'You were dealing all along, to nobody.'], ['Be the first to groan', 'Everybody groans with you. A man buys you a drink.', 'You groan a little before the ball stops.']]]]],
'pit' => [
    'eye' => ['Old Hesketh Pound', 81, 'hours', 'Lamp man. Every lamp that goes down is written in his book with the minute, and so is every lamp that comes up.'],
    'spots' => [
        ['The powder store', 'Things that open other things', [
            ['key', 'Six sticks that were never counted', 'Signed for as damp. They are not damp. Any door will tell you the same.'],
            ['tip', 'A gallery that comes up under a street', 'It was dug on the wrong bearing in your grandfather\'s day. The street has a jeweller on it now.'],
            ['key', 'The key to the powder magazine', 'The foreman hangs it on the nail. You have a nail as well.'],
            ['tip', 'The dust that is not coal', 'Somebody has been sending home gold in the bath water, and takes his bath on Fridays.']]],
        ['The cage', 'Who goes down, and who looks at them', [
            ['coat', 'A mine inspector\'s helmet', 'White. They will stop the whole pit if you look at a beam and breathe in.'],
            ['eye', 'A constable whose brother is on your shift', 'You brought him up on your back, that time. The family does not mention it, and does not forget.'],
            ['coat', 'A rescue party\'s jackets', 'Six of them, on a hook by the road. Everybody stands aside for those.'],
            ['eye', 'The night banksman', 'He is deaf when he likes. He could like.']]],
        ['The weigh house', 'Two sets of weights', [
            ['file', 'The other weights', 'They have been a pound out since the strike. You have chalked them, every day, and kept the board.'],
            ['tip', 'The pay train', 'It waits outside the tunnel for the coal to clear. You decide when the coal clears.'],
            ['file', 'An accident report, first version', 'There are two. This one has the time in it.'],
            ['tip', 'A truck that weighs too much', 'Every Wednesday, going out, under the slack. It is not coal, and it is not on the board.']]]],
    'job' => ['The Monday pay chest', 'The company pays in coin, because it is afraid of forgers. Two chests come up the hill, and spend one night in the old lamp room, with rock on five sides.', [
        ['The sixth side', 'Cut a hand\'s breadth a shift, and shovel it into your own tubs', 'Use the uncounted sticks, one at a time, when the shift blows'],
        ['The noise', 'Learn when the pumps run', 'Break a pump, and then be the one who mends it'],
        ['The way up', 'Clear the old air shaft, a bucket at a time', 'Hang a rope down it in daylight and say that it is for the vicar']], [
        ['A foot of rock left. On the other side, somebody coughs.', ['Wait for the pumps', 'They start, and the mountain clears its throat for you.', 'They start. Your pick has a rhythm, and the pumps have another.'], ['Come through beside him', 'He is asleep, and coughs for company.', 'He is not asleep. He is delighted to see anybody.']],
        ['Two chests, and you have two hands and a wheelbarrow.', ['Take the small coin', 'It spends anywhere, and nobody bites it.', 'The bag was mended by the same people as the pump.'], ['Take both chests', 'The barrow says no. You explain it to the barrow.', 'The barrow says no, on a slope.']],
        ['Ninety feet of ladder. The third rung from the top has always been a liar.', ['Go up slowly, and step over it', 'You come out by the chapel, among the primroses.', 'It was the fourth rung.'], ['Haul it all up in one', 'The rope sings one note and holds it.', 'The rope sings two notes.']]]]],
];
