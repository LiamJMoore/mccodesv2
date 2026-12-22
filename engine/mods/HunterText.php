<?php
declare(strict_types=1);

/**
 * LMCodes: the words of the hunter's trade. Plain text, not HTML: the page passes all of it through e().
 *
 * In the lines below {she} {her} {hers} {self} are the fugitive (she/her/her/herself or he/him/his/himself; with a
 * capital at the start of a sentence), {name} the surname, {T} a time by the station clock unless a note says
 * otherwise, {C} a city, {D} a part of town, {W} a witness, {P} a public house, {S} a street. A clue may be as dry as
 * it likes, but the fact in it must be impossible to misread: hunt_fits() hangs on it. Where a witness is wrong, the
 * note under the card says how, always.
 */
const MCC_HUNT_FIRST = [
    'f' => ['Nell', 'Ada', 'Vera', 'Lottie', 'Maud', 'Ines', 'Rosalind', 'Hester', 'Dulcie', 'Agnes', 'Cora', 'Winifred', 'Mabel', 'Greta', 'Philippa', 'Odette', 'Ivy', 'Constance', 'Tilda', 'Beatrix', 'Moira', 'Sadie', 'Honor', 'Lenore', 'Pearl', 'Edith', 'Yvette', 'Bridie', 'Zelda', 'Thora', 'Clementine', 'Augusta', 'Freda', 'Marguerite', 'Sylvie', 'Olwen'],
    'm' => ['Silas', 'Mort', 'Eddie', 'Lucian', 'Barnaby', 'Otto', 'Clyde', 'Ambrose', 'Fitz', 'Gideon', 'Harvey', 'Ivor', 'Jasper', 'Lionel', 'Marcus', 'Ned', 'Oswald', 'Percy', 'Quentin', 'Rufus', 'Stanley', 'Teddy', 'Ulric', 'Vincent', 'Walter', 'Alfie', 'Bertram', 'Conrad', 'Duncan', 'Emile', 'Felix', 'Gus', 'Hector', 'Ignatius', 'Jock', 'Leopold']];
const MCC_HUNT_LAST = ['Crane', 'Vail', 'Pettibone', 'Marlowe-Finch', 'Ashdown', 'Bellweather', 'Corrigan', 'Dace', 'Eversole', 'Farrow', 'Gantry', 'Harkness', 'Inkpen', 'Jessop', 'Kettering', 'Larkspur', 'Mossop', 'Nightly', 'Oakes', 'Penhallow', 'Quick', 'Rourke', 'Sallow', 'Tarrant', 'Underhill', 'Vane', 'Wetherby', 'Yarrow', 'Zeller', 'Bright', 'Coldwater', 'Drummond',
    'Easterling', 'Fennimore', 'Greaves', 'Holloway', 'Ironside', 'Juniper', 'Kells', 'Lomax', 'Mundy', 'Nesbit', 'Orlov', 'Pike', 'Ravel', 'Sixsmith', 'Thackeray', 'Usher', 'Voss', 'Whitlock', 'Birdwhistle', 'Cutter', 'Dashwood', 'Ember', 'Flint', 'Garrity', 'Hush', 'Kingfisher', 'Lovelace', 'Merriweather'];
/** Witnesses, barmen, friends: a surname with something in front of it. */
const MCC_HUNT_FOLK = ['Old Marnie', 'Dutch Pete', 'Mrs Abernathy', 'Little Tam', 'Sister Bernice', 'Corky Doyle', 'Mr Plimpton', 'Fat Lucian', 'Peg Ransome', 'The Colonel', 'Ruby Tuckwell', 'Jimmy Two-Hats', 'Miss Lacey', 'Hob Farthing', 'Auntie Vi', 'Stan the Post', 'Madame Olga', 'Curly Watts', 'Nan Gethin', 'Blind Arthur', 'Mr Szabo', 'Polly Dunmore', 'Wilf Garside', 'The Deacon', 'Joan of the Buns',
    'Terence Oddy', 'Big Irma', 'Sidney Lamb', 'Kitty Malone', 'Uncle Bohdan', 'Mr Ferreira', 'Gladys Pym', 'Whistling Joe', 'Dora Spragg', 'The Major', 'Nurse Tolliver', 'Barney Loach', 'Elsie Crumb', 'Mr Lightfoot', 'Dot Hanrahan'];
const MCC_HUNT_PUBS = ['the Blue Anchor', 'the Drowned Rat', 'the Lamplighter', 'the Seven Sleepers', 'the Moon and Ladder', 'the Quiet Woman', 'the Last Shilling', 'the Bishop\'s Elbow', 'the Three Widows', 'the Tin Whistle', 'the Cat and Custard', 'the Slow Clock', 'the Honest Lawyer', 'the Brass Monkey', 'the Pickled Admiral', 'the Second Opinion', 'the Hole in the Wall', 'the Parrot', 'the Glass Eye', 'the Railway Arms'];
const MCC_HUNT_STREETS = ['Pell', 'Garnet', 'Chandler', 'Mercy', 'Cooper', 'Tallow', 'Finch', 'Orchard', 'Vine', 'Ropewalk', 'Needle', 'Salt', 'Candle', 'Bishop', 'Gunner', 'Lime', 'Widow', 'Furnace', 'Paternoster', 'Hangman'];

/** What they did: [headline, what happened, who wants them, how that person sounds] */
const MCC_HUNT_CRIMES = [
    ['The parish organ', 'Sold a church organ to three different churches. It was a real organ. It was the fourth church\'s.', 'Three vicars and a bishop', 'They have forgiven {her}. They would like it in writing, from a cell.'],
    ['A widow\'s premium', 'Insured a husband who did not exist, buried him beautifully, and was paid. The mistake was a second husband.', 'Pelican Mutual', 'The company cried at the funeral. It feels foolish.'],
    ['Payday at the foundry', 'Walked out of a foundry with four hundred pay packets in a pram. There was also a baby in the pram, borrowed.', 'The foundrymen\'s union', 'The baby is back. Nobody is laughing.'],
    ['The mayor\'s other set of books', 'Kept two sets of books for a mayor, then took both home. The mayor sleeps badly.', 'A mayor who would rather not be named', 'He wants {her} found. He would settle for the books.'],
    ['Forty cases of whisky', 'Drove a lorry of good whisky to the wrong warehouse, twice, on purpose.', 'Two warehouses', 'They do not agree on whose whisky it was. They agree about {her}.'],
    ['The understudy', 'Locked the leading player in a trunk and went on in the part. The notices were better.', 'The Orpheum Theatre', 'The critics have asked us not to be too quick about it.'],
    ['Seven kinds of doctor', 'Practised medicine in five towns. Never lost a patient, which is how they caught on.', 'The Medical Board', 'The patients want {her} back too. For an appointment.'],
    ['The violin', 'Borrowed a violin worth a street of houses to play at a wedding. The wedding was in spring.', 'The Halcyon String Quartet', 'There are three of them and a chair.'],
    ['Dynamite, one crate', 'Signed for a crate of dynamite meant for a quarry. Somebody has since blown the door off an empty safe, very neatly.', 'Carrow Quarries', 'They would like the crate. They would like it carried slowly.'],
    ['The racehorse and the bathtub', 'Hid a racehorse on the third floor of a boarding house for nine days. It came down by crane.', 'A syndicate of colonels', 'The horse has not run since. It just looks out of windows.'],
    ['Counterfeit fares', 'Printed eleven thousand tram tickets. They were nicer than ours.', 'The Tramways Office', 'The Office wants the plates. The passengers want more tickets.'],
    ['Room service', 'Lived for two years in an hotel by never being in the same room for two nights. Ran up nothing. Nobody knew.', 'The Grand Alma Hotel', 'They only found out from the thank-you letter.'],
    ['The judge\'s wig', 'Sat as a judge for a week in a town that was short of one. Let eleven people go and fined a duke.', 'The Lord Chief Justice', 'Nine of the eleven have written in to say it was very fair.'],
    ['Sugar', 'Sold a shipload of sand as sugar. It got as far as the tasting.', 'Meridian Sugar', 'One of the directors has lost a tooth and all sense of humour.'],
    ['The lighthouse', 'Turned off a lighthouse for eleven minutes. A boat came in that was not on any list.', 'The harbour master', 'He does not sleep. He sits up there with the lamp.'],
    ['A quiet fire', 'Burned down an empty office. It was empty because {she} had telephoned everybody first and told them to go home.', 'Voss and Daughters, underwriters', 'There were some papers in it. There are not now.'],
    ['The bride\'s side', 'Has been a guest at sixty-one weddings to which nobody asked {her}. The presents never made the honeymoon.', 'Sixty-one couples', 'Fifty-eight couples now. It was not all {hers} doing.'],
    ['The champion', 'Bet on a boxer to fall down in the fourth, then told him the date of his mother\'s birthday was wrong. He fell down in the fourth.', 'A bookmaker named Osgood', 'He pays his debts. He expects the same.'],
    ['One careful owner', 'Sold the same motor car eleven times in a day. The twelfth buyer was a policeman and paid cash.', 'Eleven motorists and a constable', 'They share it now. It is not going well.'],
    ['The census', 'Went from door to door as the census and left with the names, the ages and the silver.', 'The Registrar General', 'The figures were excellent. We are using them.'],
    ['The bank that was not there', 'Opened a branch of a bank for one Saturday. Took deposits all morning, gave everybody a calendar, and folded it up.', 'The bank that was', 'They say it had better manners than any of theirs.'],
    ['Evidence', 'Walked into a station house and carried off the evidence in nine trials, by asking.', 'The Department', 'We do not wish to discuss how {she} asked.'],
    ['Eels', 'Put forty stone of live eels in the private bath of an alderman. There was a cheque under the soap dish. There is not now.', 'Alderman Groat', 'He bathes at his sister\'s.'],
    ['The archive', 'Stole one page from the city archive. Nobody can say which page, and everybody important is nervous.', 'Several people, separately', 'Each of them asked us not to tell the others.'],
    ['Saint Orrin\'s toe', 'Lifted a relic from under the nose of a sleeping canon. It has since been offered to three cathedrals, as three toes.', 'The Dean and Chapter', 'They have two of the toes and are not sure about either.'],
    ['The strike fund', 'Looked after a strike fund. When the strike was over so was the fund.', 'The Ropewalk', 'They have asked us, and not their own people, as a kindness to {her}.'],
    ['Sleeping partner', 'Married into a pawnbroking family, learned the safe, and left a note that said "sorry about the clocks".', 'Four brothers-in-law', 'All the clocks were set to the same minute. They have not touched them.'],
    ['Emeralds for the duchess', 'Delivered a necklace to a duchess, and was thanked, and was tipped. The box had a very nice pebble in it.', 'The jeweller', 'The duchess has had the pebble set.'],
    ['The good poison', 'Sold a poison to people who wanted rid of somebody. It was peppermint. Six husbands have come forward to say thank you.', 'Eleven disappointed customers', 'They cannot very well go to the police.'],
    ['Eleven hundred umbrellas', 'Cornered the umbrella market on the Monday and bribed a man at the weather bureau on the Tuesday.', 'The Chamber of Commerce', 'It did not rain. They are still furious.'],
    ['The ghost of Number Nine', 'Haunted a hotel until the price came down. Then bought it. Then sold it to the ghost\'s family.', 'A very large hotel company', 'The nights have been quiet. They rather miss it.'],
    ['Prison governor for a day', 'Released the wrong man from the right cell. The right man is still in there and is being decent about it.', 'The Prisons Office', 'They want {her} so that they can say it was {her} and not them.'],
    ['The map', 'Sold nine people the same map to the same buried money. All nine turned up with spades. There was money.', 'Eight of them', 'The ninth has moved away and sends his regards.'],
    ['Long distance', 'Sat in an exchange for a year listening to brokers, and got richer than any of them.', 'The Stock Exchange', 'They say it is cheating. They say it very quietly, on the telephone.'],
    ['The medals', 'Awarded {self} a medal, then a better one. Inspected a regiment. Found it wanting.', 'The War Office', 'The regiment has improved a great deal since.'],
    ['The last tram', 'Took a tram home. All of it.', 'The Tramways Office', 'It was found outside a cottage with washing on it.'],
    ['Three thousand pigeons', 'Sold racing pigeons that knew the way back. To {her}.', 'The Fanciers\' League', 'They would like {her} brought in, and let go, and followed.'],
    ['Fine art', 'Hung {hers} own picture in the city gallery. It was up for six years. It is on the postcards.', 'The Trustees', 'They cannot take it down. People ask for it.'],
    ['The clockmaker\'s thumb', 'Knew when the vault opened because {she} had made the clock. It has been opening for {her} at four in the morning ever since.', 'The Reserve Vault at Carrow', 'They have a man sitting in it now. He is not happy.'],
    ['Bread', 'Robbed a bakery van every Friday for a year and gave the lot away on the corner. The baker let it go. The baker\'s insurers did not.', 'Pelican Mutual', 'The baker has asked if he might bring {her} something while {she} waits.'],
];
/** What they are waiting for: [what the file says, what happens if nobody finds them] */
const MCC_HUNT_PLANS = [
    ['There is a boat, and a berth on it in another name.', 'took the boat, waved from the rail, and has written since to complain about the food'],
    ['A forger is making {her} a passport, and forgers do not like to be hurried.', 'became somebody else at breakfast. Somebody else has no record at all'],
    ['{She} is waiting for a wedding. Not {hers}. {She} means to stop it.', 'stopped the wedding, and left with the bride\'s brother and the cake'],
    ['Somebody is coming with money owed for nine years.', 'was paid in full after nine years, and bought a hat shop'],
    ['{She} buried something, and is waiting for the builders to go home.', 'dug it up in the dark and was gone before the concrete was dry'],
    ['There is one more job in it, and it needs a night with no moon.', 'did the last job on a night with no moon. We only know because {she} sent a receipt'],
    ['A sister is out of hospital on the last day, and {she} has promised to be at the gate.', 'was at the hospital gate, with flowers, and then was not anywhere'],
    ['{She} has a ticket for a ship that does not take ticket holders\' names.', 'sailed, and has started a small newspaper on an island'],
    ['There is a witness {she} wants to talk to before the trial does.', 'talked to the witness. The witness has remembered it differently'],
    ['{She} is waiting for a letter. When it comes {she} will either run or give up. {She} does not know which.', 'had the letter, read it twice, and ran'],
    ['A pilot owes {her} a favour and is waiting on the weather.', 'went over the lights of the city at two in the morning, quite low, and tipped a wing'],
    ['{She} means to say goodbye to somebody. {She} has been putting it off.', 'said goodbye, and meant it'],
    ['There is a card game at the end of it with a chair kept for {her}.', 'sat down with a dollar and got up with a hotel'],
    ['The money is in a locker. The key is in the post.', 'met the postman in the street, and tipped him'],
    ['{She} is waiting for the reward to go up. {She} thinks it is low.', 'has written to say that we should have offered more'],
    ['A tailor is letting out a uniform.', 'walked out through the front gate of somewhere, saluting'],
];
/** What they cannot leave alone, and so where they are found after dark: [the word, the three parts of town, the line in the file] */
const MCC_HUNT_VICES = [
    'cards' => ['cards', ['strip', 'back', 'docks'], 'Plays cards every night {she} is free. There is a table on the Strip, in the Back Streets and at the Docks, and nowhere else.'],
    'dogs' => ['the dogs', ['yard', 'strip', 'market'], 'Follows the dogs. After dark that means the track in the Yard, the bookmakers on the Strip or the traps in the Market.'],
    'music' => ['music', ['strip', 'docks', 'downtown'], 'Will cross a city for a good band. They play at night on the Strip, at the Docks and Downtown.'],
    'candles' => ['a candle for somebody', ['downtown', 'market', 'back'], 'Lights a candle for somebody every night. The churches that stay open are Downtown, in the Market and in the Back Streets.'],
    'rye' => ['rye', ['docks', 'back', 'yard'], 'Drinks rye, after dark, with people who do not talk. That is the Docks, the Back Streets and the Yard.'],
    'cues' => ['billiards', ['back', 'downtown', 'strip'], 'Cannot pass a billiard hall with the lights on. Downtown has one, and the Strip, and the Back Streets.'],
    'boxing' => ['the boxing', ['yard', 'market', 'docks'], 'Goes to the boxing, every night there is any. The rings are in the Yard, the Market and the Docks.'],
    'pictures' => ['the pictures', ['downtown', 'strip', 'market'], 'Sits through the late picture twice. The houses that run one are Downtown, on the Strip and in the Market.'],
    'pigeons' => ['pigeons', ['yard', 'back', 'market'], 'Keeps company with pigeon men, who are only sober at night. Yard, Back Streets, Market.'],
    'chess' => ['chess', ['docks', 'market', 'back'], 'Plays chess for money after supper. The boards are out at the Docks, in the Market and in the Back Streets.'],
];
/** How they are when a door opens: 'runs' or 'swings', and the line that says so */
const MCC_HUNT_TEMPERS = [
    'runs' => ['Has been cornered twice. Went out of a window both times.', 'Does not fight. Does not need to: did the mile for a county once.', 'Always sits near the back door, and has always just paid.', 'Three men went to fetch {her} in the spring. They are still talking about the roofs.'],
    'swings' => ['Has been cornered twice. The other side went to hospital both times.', 'Does not run. Says it is bad for the knees.', 'Boxed under another name. The other name won.', 'The last man who took {hers} arm got it back in a sling.']];
/** What would make them stop. Five, each with what a lead says about it and what you would say to them. */
const MCC_HUNT_WHYS = [
    'home' => ['Somebody at home',
        ['A letter, burned at one corner: "...and tell the boy I shall be there for his birthday if I have to walk it."', 'A child\'s glove, washed and darned, in a coat that has not been washed at all.', '"Showed me a photograph," says the maid. "Small house, big dog, old lady. Put it away as if it was hot."', 'A money order, every Friday, to the same small address. Never signed. Never missed.'],
        ['They are still setting a place for you at home.', 'Come in now and you can write to them tonight. Properly, with your name on it.', 'You have a door to go back to. I have met people who do not.']],
    'fear' => ['Somebody else is after them',
        ['A chair under the door handle, and the bed never slept in. Whoever {she} is afraid of, it is not us.', '"Asked me three times if a man with a ring had been in," says the porter. "White as that cup."', 'A list of number plates, in pencil, going back a month. One of them is on it nine times.', 'A bullet, on the washstand, stood on its end. Not {hers}. It had come in by the window.'],
        ['The others are an hour behind me, and they do not carry papers.', 'A cell has a lock on both sides. Think about that.', 'I found you with a tram ticket. How long do you think he will take?']],
    'pride' => ['Being thought small',
        ['Every newspaper with a word about it, cut out and pasted in a book. Corrections in the margin.', '"Told me the reward," says the barber. "Told me it was an insult, and what it ought to be."', 'A letter to an editor, never posted: "Sir, your account of my methods is that of a child."', 'A cutting on the mirror: BUNGLED. The word is underlined until the paper tore.'],
        ['They are saying in the papers that somebody else did it.', 'Anybody can be missing. You would fill a courtroom.', 'I read your file twice. I have never read a file twice.']],
    'tired' => ['Being tired of it',
        ['Nine hotel keys in a sock, none of them handed back. On the ninth {she} has written "enough".', '"Slept in the chair with {hers} shoes on," says the landlady. "Said good morning to me as if it was the end of something."', 'A half-finished letter to nobody: "I should like to buy a loaf and be there when it goes stale."', 'The chemist sold {her} powders for sleeping. "They do not work," {she} told him. "I keep getting up to look at the street."'],
        ['When did you last sleep with your shoes off?', 'It is over. You can sit down.', 'There is a bed at the station, and nobody will knock.']],
    'money' => ['What it is costing',
        ['A column of figures on the wallpaper, in pencil. Every day on the run, priced. It does not come out.', '"Counted my change for me," says the grocer. "I had given {her} a penny too much and {she} told me. Then {she} told me what I was losing on the eggs."', 'Pawn tickets, eleven, in order of value. {She} has kept the receipts for running away.', 'An accounts book with two columns: what {she} took, and what it has cost {her} since. The second is longer.'],
        ['Add it up. Running has cost you more than the job made.', 'Give back half and the insurers will not turn up. I have seen the letter.', 'A lawyer is cheaper than another month of this. I did the sum.']],
];
/** Who they trust, told by a lead. {F} is the friend. */
const MCC_HUNT_FRIENDS = [
    ['An address book', 'Every name in it is crossed out but one: {F}.'],
    ['A postcard, never sent', '"{F}, you were right about all of them. Nobody else gets this address."'],
    ['The laundry girl', '"There was one visitor {she} let past the chain. {F}. Everybody else, {she} was not in."'],
    ['A flower shop\'s order book', 'A dozen white ones for {F}, paid in advance, with a card: "For the night on the bridge."'],
    ['A hospital form', 'Next of kin: {F}. Relation: "none, thank God. A friend."'],
    ['Two theatre stubs', 'Row F, side by side. On the back of one: "{F} laughed in the wrong place. Best evening in years."'],
    ['The night porter', '"{She} said if {F} came I was to wake {her}, whatever the hour. If it was anybody else I was to say {she} had died."'],
    ['A will, on hotel paper', 'It leaves everything to {F}. Everything is a watch, a hat and a dog that is staying with {F} already.'],
];

/**
 * The leads on a leg of the journey. Each is [who or what it is, how it is got (talk, paper, ground, wire, box), what
 * it says, the note]. A kind with a second list, 'x:fast' and so on, is the same fact from a witness who is wrong in
 * that way.
 */
const MCC_HUNT_LEG_TEXT = [
    'after' => [
        ['The barman at {P}', 'talk', '"{She} paid up at {T}. I looked at the clock because I wanted to go home."'],
        ['A bar tab from {P}', 'paper', 'Two ryes, one sandwich, paid in small coins. The till has printed the time on it: {T}.'],
        ['Left luggage', 'paper', 'One brown case, collected by somebody with {hers} face. The stamp on the counterfoil says {T}.'],
        ['The call box on {S} Street', 'box', 'The exchange writes everything down. A call from this box, three minutes, to a number that now says it has no telephone. It ended at {T}.'],
        ['The paper boy', 'talk', '"Bought the late one off me and gave me a coin too many. {T} by the town hall. I remember a coin too many."'],
        ['A pawnbroker\'s ledger', 'paper', 'One signet ring, pledged at {T}. The signature is a drawing of a bird.'],
        ['A parking summons', 'paper', 'A constable wrote {her} up for leaving a van across the tram lines at {T}. {She} signed for it, neatly, in the constable\'s own name.'],
        ['The chemist on {S} Street', 'paper', 'The book by the till says: headache powders, one packet, {T}. "And {she} looked as if {she} had earned it."'],
        ['A theatre programme', 'talk', '"{She} was in the circle until {T}," says the usher. "Left before the murder. They do, the ones who know how it ends."'],
        ['The shoe-shine on the station steps', 'talk', '"Left shoe, right shoe, {T}. {She} told me to keep the change and I have kept it."'],
        ['A weighing machine card', 'paper', 'They print the hour as well as the weight. {T}, nine stone four, and on the back: "You are about to travel." They all say that.'],
        ['The bank on {S} Street', 'paper', 'Somebody changed a large note for small ones at {T}. The clerk has drawn the face on his blotter. He should have been an artist.'],
        ['The flower seller', 'talk', '"One carnation, at {T}. {She} asked did I have a red one. I said it would be red by the time it got to anybody."'],
        ['A dentist\'s appointment card', 'paper', 'The appointment was at {T}, and {she} kept it. The dentist says {she} did not make a sound. He found that worrying.'],
    ],
    'after:fast' => [
        ['The barman at {P}', 'talk', '"{She} was on that stool at {T} by the clock there. I never forget a tip."', 'The clock over the bar is {N} minutes fast. He keeps it that way so that they go home.'],
        ['The billiard marker', 'talk', '"Potted the black at {T} by our clock, put the cue back in the rack, and said good night to the table."', 'The billiard hall clock runs {N} minutes fast. They charge by the hour.'],
        ['The factory girl', 'talk', '"I passed {her} on {S} Street when the hooter went. {T}, by the works clock."', 'The works clock is set {N} minutes fast, to get them in early.'],
        ['The cook at the all-night counter', 'talk', '"Eggs. {T} on the wall there. Ate them standing up, looking at the door."', 'The clock on the wall is {N} minutes fast. The cook likes to feel ahead.'],
    ],
    'after:slow' => [
        ['The widow at the window', 'talk', '"I see everything on {S} Street. {She} went by at {T}, by my mantel clock, looking at nobody."', 'Her mantel clock is {N} minutes slow. It was her husband\'s and so was he.'],
        ['The cloakroom at {P}', 'talk', '"Handed {hers} coat back at {T} by that clock. Heavy coat. I did not ask."', 'The cloakroom clock loses. Today it is {N} minutes slow.'],
        ['The sacristan', 'talk', '"In the back pew until {T}. I had it off the vestry clock. I do not think that it was prayer."', 'The vestry clock is {N} minutes slow, like the sermons.'],
        ['The tea stall', 'talk', '"One tea, {T} by that thing there, and {she} held the cup as if it was the only warm thing in the city."', 'That thing there is {N} minutes slow.'],
    ],
    'after:mirror' => [
        ['The barber on {S} Street', 'talk', '"I had the clock in my glass the whole time I did {hers} neck. {T}, {part}, when {she} got out of the chair."', 'He saw the clock in the mirror. In a mirror a clock runs the wrong way round: ten past nine looks like ten to three.'],
        ['The dancer at {P}', 'talk', '"I watch the clock in the mirror behind the bar. {T}, {part}, and {she} was still there not dancing."', 'She was reading a clock in a mirror, left for right: a quarter past four looks like a quarter to eight.'],
        ['The hatter\'s assistant', 'talk', '"I was holding the glass up for {her}, and I could see our clock in it. {T}, {part}."', 'A clock in a hand glass is back to front: five to one looks like five past eleven.'],
    ],
    'rain' => [
        ['Footprints by the station steps', 'ground', 'The rain began at {R0} and stopped at {R1}. {Hers} heel is pressed deep into the mud, and it is full of water: it was wet when {she} trod there, and it rained on it after.', '', 'began'],
        ['Prints in the flower bed', 'ground', 'It rained from {R0} to {R1}. These went in when the ground was soft, and there is not a drop in them. The rain was over.', '', 'over'],
        ['A dry place on the bench', 'ground', 'It rained from {R0} until {R1}. There is one dry place on the station bench, the width of a coat. {She} sat through all of it.', '', 'over'],
        ['The umbrella stand at {P}', 'ground', 'It rained from {R0} until {R1}. {Hers} umbrella is still here, and it has dripped a pool the size of a plate. {She} came in out of the rain, had one, and went on.', '', 'began'],
        ['Wheel marks at the kerb', 'ground', 'The rain came at {R0} and went at {R1}. A taxi set {her} down here in the dry after it: two clean tracks across wet stone, and one clean shoe.', '', 'over'],
    ],
    'before' => [
        ['The man on the barrier', 'talk', '"They put me on the gate at {T} with {hers} picture in my hand. I have looked at every face for every train since. Not that one."'],
        ['Window number three', 'talk', '"I came on at {T}. Every ticket since then went over this counter, and I would have known {her}. {She} had gone already."'],
        ['A glove, handed in', 'paper', 'Lost property has a glove with {hers} initials. Found on an empty platform at {T}. The train had gone by then and taken the other glove.'],
        ['A wire from the next signal box', 'wire', 'EVERY CARRIAGE STOPPED AND SEARCHED FROM {T} ONWARDS STOP NOT ABOARD ANY STOP MUST HAVE BEEN AHEAD OF US'],
        ['The flower seller by the gate', 'talk', '"I packed up at {T}, and {hers} train had already pulled out. I know because {she} waved, and I had nothing in my hands to wave with."'],
        ['The landlady on {S} Street', 'talk', '"{She} sent the key back with a guard off the train itself. It was in my hand at {T}."'],
        ['A porter, off duty', 'talk', '"I carried that case to the train myself, saw it off, and was home by {T}. Ask the wife. Do not ask the wife."'],
        ['The platform sweeper', 'talk', '"Swept up after {hers} train at {T}. Orange peel, a hatpin, and half a crossword. All the hard ones done."'],
    ],
    'before:fast' => [
        ['The buffet on the station', 'talk', '"{Hers} train was gone by {T}, by our clock. {She} left half a bun."', 'The buffet clock is {N} minutes fast. It makes people drink up.'],
        ['The news stand', 'talk', '"I shut at {T} by that clock and {hers} train had gone. I sold {her} the paper with {her} in it."', 'The clock over the news stand is {N} minutes fast.'],
    ],
    'before:slow' => [
        ['The waiting room attendant', 'talk', '"All quiet by {T} on the waiting room clock. Seen {her} off by then, whoever {she} was."', 'The waiting room clock is {N} minutes slow. They wait.'],
        ['The left luggage boy', 'talk', '"The train had gone when I looked up, and it was {T} in here."', 'The clock in left luggage is {N} minutes slow, and so is he.'],
    ],
    'plat' => [
        ['A porter called {W}', 'talk', '"Platforms {A} are mine. I put {hers} bag on a train at one of them. Do not ask me which. It was a bag."'],
        ['A cigarette end', 'ground', 'Turkish, gold tip, bitten: {hers}. The sweeper swears that it came off platform {O}.'],
        ['A platform ticket', 'paper', 'Dropped by the friend who came to wave. It is good for platforms {A} and no others.'],
        ['The wheel-tapper', 'talk', '"I work {A}. I saw the face go by at a window, and I thought: that is somebody not looking out."'],
        ['Fresh paint', 'ground', 'There is green paint on the step {she} sat on. They have only been painting along platforms {A} today, and {she} caught {hers} train there.'],
    ],
    'plat:liar' => [
        ['{W}', 'talk', '"Platform {O}. I saw {her} on to it. Go on, go and look."', 'They were at school together. {W} would lie to a bishop for {her}, and lies about this.'],
        ['{W}, a cousin', 'talk', '"It went from {O}, that train. I would swear to it."', 'A cousin, and a loyal one. Anything {W} swears to about {her} is not so.'],
    ],
    'digit' => [
        ['Half a ticket', 'paper', 'Torn across. What is left of the train\'s number ends in a {O}.'],
        ['A stub in an ashtray', 'paper', 'Scorched, but the last figure of the train number has come through it: {O}.'],
        ['The guard\'s bad handwriting', 'paper', 'A note of the train, for {hers} left-behind umbrella. Two of the figures could be anything. The last is a {O}.'],
        ['A chalk mark on a trunk', 'ground', 'The loaders chalk on the last figure of the train. This trunk was {hers}, and the figure is {O}.'],
    ],
    'head' => [
        ['A ticket punched through', 'paper', 'The hole has taken the end of the number. The train begins with a {O}.'],
        ['The departures man', 'talk', '"I called it out myself. Train {O}-something. I have a cold, I was not listening."'],
        ['A betting slip', 'paper', 'On the back, a train number and then a coffee ring. The first figure is {O}. The rest is coffee.'],
    ],
    'dir' => [
        ['The ticket clerk', 'talk', '"Somewhere {O} of here. I remember, because I said I had never been {O} of here, and {she} said I should."'],
        ['The corner of a luggage label', 'paper', 'All that is left is the colour. The company has a colour for each way out of town, and this one is for places to the {O} of here.'],
        ['A compass, of all things', 'ground', '{She} asked the ship\'s chandler on {S} Street to set the needle for {her}. He says that the place {she} pointed it at lies {O} of here.'],
        ['A man who minds the signals', 'talk', '"Its tail lamp went off {O}wards. I watched it. There is not a lot else."'],
        ['A torn map', 'paper', 'Pulled out of the station\'s own atlas. The half {she} took is everything to the {O} of here.'],
    ],
    'dir:liar' => [
        ['{W}', 'talk', '"Try the {O}. It was {O} of here {she} went, I put {her} on the train."', '{W} was once got out of a very bad place by {her}. Whatever {W} tells you about {her}, it is the other way.'],
    ],
    'water' => [
        ['The outfitter', 'talk', '"Asked me what people wear in a place on {O}. I said the same, but damp."'],
        ['A bookshop on {S} Street', 'talk', '"Bought a guide with a fold-out map, for a city on {O}. Did not haggle. I nearly called somebody."'],
        ['A page from a notebook', 'paper', 'Mostly sums. At the bottom: "a room, not too dear, in a place on {O}. Pay in advance. Smile."'],
        ['A fishing-tackle shop', 'talk', '"I asked was it for sea or river. For a city on {O}, {she} said. Then {she} bought a net. Just the net."'],
    ],
    'sort' => [
        ['A picture postcard, not sent', 'paper', '"By the time you have this I shall be somewhere {O}. You would hate it."'],
        ['The travel bureau', 'talk', '"{She} took one leaflet, and it was for a city {O}. We have a rack for each kind."'],
        ['The taxi driver', 'talk', '"Said {she} was sick of this place and wanted one {O}. I said, where is that? And {she} paid me."'],
        ['A child on the station bench', 'talk', '"The lady or the gentleman said they were going to a city {O}, and gave me a toffee not to say."'],
    ],
    'exch' => [
        ['The call box by the station', 'box', 'The operator is not allowed to say where the trunk call went. She is allowed to say that it was {X} exchange. "Asking for a room," she adds, "and I never said that either."'],
        ['A number on the back of a hand', 'talk', '"Wrote it on {hers} hand in my own ink," says the hotel clerk. "It began with {X}. I went to look at the rest and {she} put {hers} glove on."'],
        ['A telephone bill', 'paper', 'One trunk call, reversed charges, to the {X} exchange, and beside it in pencil: "book for tonight".'],
        ['The operator, off shift', 'box', '"I put the call through. {X}. The other end said the bed was made up, and rang off."'],
    ],
    'kind' => [
        ['The way {she} smelled', 'talk', '"I sat next to {her} a minute on the platform. {She} was for the {O}, same as my brother."'],
        ['The supplement', 'paper', 'A slip for an extra fare. They are only sold for one sort of train, and this is for the {O}.'],
        ['The coat-check at {P}', 'talk', '"In no hurry. Said the {O} had never yet left without {her}."'],
        ['A rug, hired by the journey', 'paper', 'The rug company books them by the sort of train. This went on a {O}, and has not come back.'],
    ],
    'short' => [
        ['A flask of tea', 'talk', '"I said mine keep hot for {H}. {She} said that would do, {she} would be off the train before it was cold."'],
        ['The dog-minder', 'talk', '"Left a dog with me while {she} asked about the train. Said it was less than {H} in the carriage, or the dog would not have stood it. Then {she} gave me the dog."'],
        ['The buffet car man', 'talk', '"We only serve on runs of over {H}. {She} asked, and I looked up {hers} train, and I had to say sorry."'],
    ],
    'long' => [
        ['The bookstall', 'talk', '"Wanted something to last. I said how long is the journey? {She} said better than {H}. I sold {her} the Russian."'],
        ['A packet of sandwiches', 'talk', '"I do them by the hour. {She} said the train took more than {H}, so I put in an egg."'],
        ['A cushion', 'talk', '"Nobody hires a cushion for under {H}," says the boy with the cushions, "and I would not have given {her} one. {She} had one."'],
    ],
    'arrby' => [
        ['A telegram form', 'paper', 'The top copy went. The pencil came through on the next: "TRAIN GETS IN BEFORE {T} STOP TELL NOBODY STOP BRING SOUP"'],
        ['A left-behind diary', 'paper', 'Today has one line in it: "There by {T}. Do not look pleased."'],
        ['The hotel telephone', 'box', '"I heard {her} say it," says the girl on the desk. "The train is in before {T}, and leave the back door."'],
    ],
    'arrat' => [
        ['The lodging-house boy', 'talk', '"I heard {her} tell them not to wait up. The train does not get in until after {T}."'],
        ['A telegram, returned', 'wire', 'CANNOT MEET TRAIN IF AFTER {T} STOP and then, in {hers} hand, on the back: "Then do not. It is."'],
    ],
    'not' => [
        ['The {C} window', 'talk', '"I do nothing but {C}. Eleven tickets, all day, and I could draw you every one of them. Not {her}."'],
        ['The guard off the {C} trains', 'talk', '"I walk the train twice, end to end. Nobody like that has gone to {C}, and I would tell you: I need the money."'],
        ['An old friend\'s warning', 'paper', 'A letter, steamed open: "Whatever you do, not {C}. They remember you in {C}." {She} has written "agreed" on it.'],
        ['The bus company', 'talk', '"{C}? {She} asked, I told {her} what a room costs there, and {she} laughed until I had to laugh. {She} was not going to {C}."'],
    ],
    'not:liar' => [
        ['{W}', 'talk', '"{C}. {She} has gone to {C}. On my mother\'s grave."', '{W}\'s mother runs a sweet shop. {W} loves {her}, always has, and lies about where {she} is.'],
        ['{W}, by letter', 'wire', '"Since you ask, {she} is in {C} and sends you {hers} best."', '{W} is {hers} oldest friend and has never yet told the truth to anybody with a licence.'],
        ['The former partner', 'talk', '"{C}, if you must know. Now get off my step."', 'Still soft on {her}. The neighbours say that if {W} tells you one city, you can cross it off.'],
    ],
    'two' => [
        ['Two brothers at a domino table', 'talk', '"{C}," says one. "{C2}," says the other. "{She} told us."', 'The Pettifer brothers never agree, and one of them is always right.'],
        ['A map with two pins in it', 'paper', 'It was on {hers} wall. One pin in {C}, one in {C2}, and a coin on the floor, heads up.', 'The maid saw {her} toss for it. It was one or the other.'],
        ['Two tickets, one used', 'paper', '{She} bought one to {C} and one to {C2}. One was found in the bin. The rain has had the ink.', 'One of the two was used.'],
        ['The sisters at the wool shop', 'talk', '"{C}, dear." "{C2}, Edie, you never listen." "It was one or the other, dear."'],
    ],
    'half' => [
        ['{W}, who knows everything', 'talk', '"I will tell you two things for nothing. {S1}. And {S2}."', 'Everybody knows {W}: two things at a time, and exactly one of them is ever true.'],
        ['{W}, on the bench', 'talk', '"{S1}. That is the first thing. And {S2}. That is the second."', '{W} sells tips. One in every pair is good. It is never both, and it is never neither.'],
        ['An unsigned note', 'paper', '"{S1}. {S2}. One of these is a kindness and one is a lie. Work it out."'],
    ],
];

/** The leads on where somebody is in a city. {By} is "By day" or "After dark", {by} the same in the middle of a line. */
const MCC_HUNT_DEN_TEXT = [
    'yes' => [
        'tar' => [['The bootblack', 'talk', '"There is tar on those soles, fresh. {By} {she} is somewhere it comes up through the ground."'], ['A pair of trousers at the cleaner\'s', 'paper', 'Tar on both knees. The ticket says "worn {by}".']],
        'lights' => [['A sleepless landlord', 'talk', '"Asked me for thicker curtains. {By} {she} is somewhere the signs never go off."'], ['A burned-out bulb', 'ground', 'Pink glass, from a sign, in the turn-up of {hers} trousers. The coat tells you {she} wears them {by}. {She} is where the signs are lit all night.']],
        'cobbles' => [['The cobbler', 'talk', '"Heels like that are off cobbles, and nothing else. {By}, {she} said, when I asked when {she} wore them."'], ['A turned ankle', 'talk', '"I strapped it up," says the nurse. "{She} did it on the cobbles outside, {by}, going home."']],
        'trains' => [['The chambermaid', 'talk', '"{By} {she} is somewhere you can hear the trains. {She} told me the freights are better than a clock."'], ['A letter, half written', 'paper', '"{By} I lie here and count the wagons go by. Forty-one. Forty-two."']],
        'stairs' => [['The coalman', 'talk', '"{By} {she} is up one of those tall houses, five floors if it is one. I know because I carried it."'], ['The doctor on {S} Street', 'talk', '"Bad knee. I told {her} to keep off stairs. {She} said {by} there was nothing else."']],
        'early' => [['The milkman', 'talk', '"One of my early streets. {By} {she} is somewhere that is up and shouting by four in the morning."'], ['A note under a door', 'paper', '"I cannot stay another week where I am {by}. The barrows start at four."']],
        'bells' => [['A headache', 'talk', '"Bells," {she} told the chemist. "{By} I am right underneath them."'], ['The bell-ringer', 'talk', '"{She} shouted up to ask us to stop. {By}, that is where {she} is: under a church."']],
        'cheap' => [['A receipt for a bed', 'paper', '{By}, one bed, by the night, no questions, no sheets. They only let them like that in certain parts of town.'], ['The man at the soup kitchen', 'talk', '"{By} {she} is somewhere they rent the beds by the night. {She} asked me which of the blankets walked."']],
    ],
    'no' => [
        'tar' => [['The boots outside {hers} door', 'ground', 'Clean soles. Wherever {she} is {by}, there is no tar on the ground.'], ['A white dog', 'ground', '{She} walks it {by}, and it is still white. There is no tar where that dog goes.']],
        'lights' => [['The candle ends', 'ground', 'Eleven, burned to nothing. {By} {she} is somewhere with no signs lit.'], ['A torch, nearly flat', 'ground', '{She} needs it {by} to find the keyhole. No signs where {she} is.']],
        'cobbles' => [['A pair of dancing shoes', 'ground', 'Thin as paper and not a mark on them. {By} {she} has not set foot on a cobble.'], ['The pram man', 'talk', '"Sold {her} a trolley with little wheels. I asked about cobbles. {By}, {she} said, there is not one."']],
        'trains' => [['The piano tuner', 'talk', '"{By} {she} is somewhere quiet. Not a train in earshot. I would have noticed: I notice for a living."'], ['A borrowed violin', 'talk', '"{She} practises {by}," says the owner, "because there is no train to drown it. I wish there were."']],
        'stairs' => [['The dog-walker', 'talk', '"{By}, {she} says, it is all low roofs round {her}. Nothing over two floors. You can see weather."'], ['The window cleaner', 'talk', '"Short ladder, that is all I take where {she} is {by}. There is nothing tall to put a long one against."']],
        'early' => [['The paper round', 'talk', '"Nobody is up before eight where {she} is {by}. I get chased by nothing at all."'], ['A note to the milkman', 'paper', '"Not before nine, please. It is a quiet street and we are proud of it." It is from where {she} is {by}.']],
        'bells' => [['The watchmaker', 'talk', '"{She} is late for everything {by}. No church near {her}, {she} says, to tell {her} the time."'], ['A broken alarm clock', 'talk', '"{She} had to buy another," says the ironmonger. "{By} {she} cannot hear a church from where {she} is, not one."']],
        'cheap' => [['A laundry list', 'paper', 'Linen sheets, two. {By} {she} is nowhere that lets beds by the night.'], ['A visiting card', 'paper', 'Engraved. On the back: "{By}, ask the porter." Nobody lets a bed by the night where there is a porter.']],
    ],
    'drunk' => [
        ['{W}, at a corner table', 'talk', '"I know where {she} is {by}," says {W}. "{Fact}."', '{W} starts at breakfast, and has day and night the wrong way round. Is right about everything else.'],
        ['{W}, asleep on a bench', 'talk', '"{By}, yes. {Fact}. I have seen it with this eye."', '{W} works nights and drinks days, and calls each by the other\'s name. Otherwise reliable.'],
        ['{W}, holding up a lamp post', 'talk', '"Ask me about {her}. {By}, it is like this: {Fact}. That is for nothing."', '{W} has the days and the nights mixed up, and has had since the spring. The rest is sound.'],
        ['{W}, singing', 'talk', '"{Fact}," sings {W}, "{by}, {by}, {by}."', '{W} says day for night and night for day. Everything else in the song is true.'],
    ],
    'notin' => [
        ['The constable for {D}', 'talk', '"I walk {D} {by}, every door of it. {She} is not on my beat."'],
        ['The caretaker', 'talk', '"I have keys to half of {D}. {By}? Not a soul I do not know."'],
        ['The knocker-up', 'talk', '"{D} is mine, every window. {She} is not in it {by}."'],
        ['A gang of small boys', 'talk', '"We looked. All over {D}, {by}, for a dollar. Not there. Can we keep the dollar?"'],
        ['The rent collector', 'talk', '"{D} is my round, and I go {by}. There is nobody new, and nobody who can pay."'],
        ['The cat woman', 'talk', '"I feed every cat in {D}, {by}. They would have told me."'],
        ['The postwoman', 'talk', '"New name on a door? Not {by}, not in {D}. I should have had to bend down."'],
    ],
    'notin:liar' => [
        ['{W}', 'talk', '"{D}. That is where {she} is {by}. I would hurry."', '{W} is in love with {her}, and says whatever will send you the wrong way.'],
        ['{W}, at the stage door', 'talk', '"Oh, {by}? {D}, darling. Everybody knows that."', '{W} is paid by {her} by the week to say so. It is not so.'],
        ['{W}, in a hurry', 'talk', '"{D}, {by}. Must run. Good luck."', '{W} still owes {her} money and does not want {her} found. It is anywhere but there.'],
        ['{W}, at the florist\'s', 'talk', '"Sent flowers to {her}, {by}, in {D}. Lilies."', 'There were no lilies. {W} was asked to say so, and it is not true.'],
        ['{W}, very sure', 'talk', '"I would swear to it in church. {By} it is {D}."', '{W} has sworn to a great many things in church. This one is false.'],
    ],
    'tram' => [
        ['A tram ticket', 'paper', 'From where {she} spends the day to where {she} spends the night, {N} on the ring, whichever way round you go shortest.'],
        ['The conductor', 'talk', '"Same fare each evening. Gets on by where {she} has been all day, and off for the night {N} along, by the short way round."'],
        ['A season ticket', 'paper', 'They sell them by the distance. This one covers {hers} days and {hers} nights, and they are {N} apart on the tram ring.'],
        ['A transfer, chewed', 'ground', 'It is punched for {N}. That is all there is between {hers} day bed and {hers} evenings, by the ring.'],
        ['The lost property window', 'talk', '"One umbrella, between {hers} day place and {hers} night place, going the short way. That is {N}. {She} had it back."'],
        ['A map with thumb marks', 'paper', 'One thumb on where {she} is by day, one on where {she} is at night. Between them it is {N} on the ring, by the short side.'],
        ['The lamp boy on the trams', 'talk', '"I ride with {her} every night. We get {N} for a chat, from {hers} day place to {hers} night one. It goes the short way."'],
    ],
    'friend' => [
        ['{W}, who does not mind saying', 'talk', '"I live in {D}. {By} {she} is no more than one stop from me on the tram. {She} comes for the bath."'],
        ['The pie shop in {D}', 'talk', '"I send a pie round {by}. The boy walks it: here, or the next stop on the ring either way. It is hot when it gets there."'],
        ['A borrowed ladder', 'talk', '"Mine," says {W}, of {D}. "{She} carried it back {by}. It is a heavy ladder. {She} is here or one stop along, not more."'],
        ['The fishwife from {D}', 'talk', '"I can shout to where {she} is {by}. I can shout one stop on the tram, dear, and no further. Or {she} is right here."'],
        ['{W}\'s little brother', 'talk', '"{She} gave me a ride home to {D}, {by}. One stop, or it was none. I was asleep for some of it."'],
        ['A bucket of hot coals', 'talk', '"I lent it from {D}, {by}," says {W}. "It was still red when {she} got it in, so call it one stop at the outside. Or next door."'],
    ],
    'two' => [
        ['The twins from the bakery', 'talk', '"{By}? {D}," says one. "{D2}," says the other.', 'One of them always has it right, and they take turns.'],
        ['A bill with two addresses', 'paper', 'Two rooms, one in {D} and one in {D2}. One is where {she} is {by}. The other is for people like you.'],
        ['The locksmith', 'talk', '"I fitted a new lock for {her}, where {she} is {by}. I did two that morning, one in {D} and one in {D2}. One of them was {hers}."'],
        ['A coin with two addresses', 'talk', '"We tossed for it," say the two delivery boys. "One of us went to {D} {by}, and one to {D2}. One of us found {her}. We have fallen out about which."'],
        ['Two sets of keys', 'paper', 'One says {D}, one says {D2}. {By} {she} uses one of them. The other opens a cupboard.'],
        ['The debt collector', 'talk', '"{By}? It is {D} or it is {D2}. I have it down to a door in each, and one of them bit me."'],
    ],
    'near' => [
        ['{W}', 'talk', '"{She} never sets foot in {D}. Not by day, not by night. Cross it off."', '{W} is {hers} old driver, and still on {hers} side. It is a lie: {she} is there for one or the other.'],
        ['A very helpful stranger', 'talk', '"I should not bother with {D} at all, day or night, if I were you."', 'The stranger was seen taking an envelope from {her}. What you were told is the opposite of true.'],
        ['{W}, who was not asked', 'talk', '"Funny thing, {she} hates {D}. Would not go there by day or by night."', '{W} was told to say it. {She} is in fact there, for the day or for the night.'],
        ['A letter to the paper', 'paper', '"I have it for certain that the person you want is never in {D}, morning or evening. Signed, A Friend."', 'It is in {hers} own handwriting, and it is a lie.'],
        ['The clerk with the new watch', 'talk', '"{D}? No. Not for bed, not for breakfast."', 'The watch is from {her}. The truth is the other way about: it is there for one of the two.'],
    ],
    'half' => [
        ['{W}, who knows everything', 'talk', '"Two things. {S1}. And {S2}."', 'Everybody knows {W}: two things at a time, and exactly one of them is ever true.'],
        ['A fortune teller', 'talk', '"I see two things. {S1}. {S2}. The cards are never wrong twice."', 'She is right once in every pair. Never both, never neither.'],
        ['The parrot at the tobacconist\'s', 'talk', '"{S1}," says the parrot. "{S2}," says the parrot.', 'It had one of them from {her} and one from the wireless. It is never both.'],
        ['{W}, by candlelight', 'talk', '"I will tell you two things, for a drink. {S1}. {S2}."', '{W} makes one up each time, out of pride. The other is always so.'],
        ['A page torn from a diary', 'paper', '"{S1}. {S2}."', '{She} writes one lie on each line, in case. One of the two is true.'],
    ],
];

/** What each part of town is like, for the guide and for the clue that is told in half a sentence. */
const MCC_HUNT_TRAITS = [
    'tar' => ['Tar underfoot', ['docks', 'yard'], 'there is tar underfoot'], 'lights' => ['Signs lit all night', ['strip', 'downtown'], 'the signs are lit all night'],
    'cobbles' => ['Cobbles', ['docks', 'market', 'back'], 'it is all cobbles'], 'trains' => ['Trains in earshot', ['yard', 'back', 'market'], 'you can hear the trains'],
    'stairs' => ['Tall houses', ['downtown', 'back', 'strip'], 'the houses are tall'], 'early' => ['Awake by four', ['market', 'docks', 'yard'], 'they are up and shouting by four'],
    'bells' => ['Church bells', ['downtown', 'market', 'back'], 'the church is right on top of you'], 'cheap' => ['Beds by the night', ['docks', 'yard', 'back'], 'they let the beds by the night'],
];

/** What they have changed about themselves, by what it is. {V} is the new state of it. */
const MCC_HUNT_LOOK_TEXT = [
    'hair' => [['The barber on {S} Street', 'talk', '"Went in one colour and came out another: {V}, now. I did it myself and I would do it better today."'], ['A bottle under a basin', 'paper', 'Hair dye, empty. The shade on the label: {V}. There are two fingerprints on it and a good deal of regret.'], ['The bath, still wet', 'ground', 'A ring round it the colour of the dye. Whoever got out of this bath has {V} hair.'], ['The chemist\'s girl', 'talk', '"One bottle of dye and one bad fringe. It is {V} now. Everybody makes the same mistake at the back."'], ['A comb', 'ground', 'Two hairs in it, both {V}, and both from this week.']],
    'hat' => [['The hatter', 'talk', '"Part exchange. Walked out of here in a {V}, and has not been seen without it since."'], ['A hat box', 'paper', 'Empty, new, and labelled: one {V}.'], ['The cloakroom', 'talk', '"Hung up the same hat every night this week. A {V}. I steamed it for {her}."'], ['A photograph in a window', 'paper', 'A crowd at a launching, last Thursday. Third from the left, under a {V}, looking away.'], ['The parking boy', 'talk', '"Tipped me and tipped it. A {V}, brand new, with the ticket still in."']],
    'coat' => [['A pawn ticket', 'paper', 'One coat left. One coat taken in its place: {V}.'], ['The dressmaker\'s dummy', 'talk', '"{She} bought the coat off the dummy," says the tailor. "{V}. I have had to put the dummy in a sheet."'], ['A thread on a nail', 'ground', '{V}, good wool, caught on the way out. That is the new coat.'], ['The bus stop', 'talk', '"New coat, you could smell the shop. It was {V}."'], ['A tailor\'s bill', 'paper', 'To one coat, {V}, ready made, worn out of the shop.']],
    'specs' => [['The optician', 'talk', '"{V} now. I did not ask why. I put it down as vanity."'], ['A spectacle case', 'paper', '{V} these days, by the prescription pad beside it.'], ['The hotel photographer', 'paper', 'He takes everybody. In this week\'s picture: {V}.'], ['The waiter at the station', 'talk', '"{V}, this time. The other times I am not sure of. I would know that menu squint anywhere."'], ['A new identity card', 'paper', 'It fell out of a new coat. The picture on it: {V}.']],
];
const MCC_HUNT_BLIND = [['The tram conductor', 'talk', '"A {V} coat. New. I looked at it all the way to the terminus."', 'He cannot tell red from green. To him they are one colour, and he picks a word.'], ['The boy from the grocer\'s', 'talk', '"{V} coat. Saw it go round the corner by itself, near enough."', 'The boy is colour-blind, red and green. It is one of the two.']];
const MCC_HUNT_LOOKS = [
    'tall' => ['short', 'middling', 'tall'], 'hand' => ['left', 'right'], 'mark' => ['a scar on the cheek', 'a broken nose', 'a mole by the mouth', 'a gold tooth', 'a split eyebrow'],
    'hair' => ['black', 'red', 'fair', 'grey', 'brown'], 'hat' => ['flat cap', 'homburg', 'beret', 'straw hat', 'bowler'], 'coat' => ['grey', 'red', 'green', 'blue', 'tan'], 'specs' => ['wearing spectacles', 'not wearing spectacles'],
];

/** Rooms where they are found, by part of town: what you see when you open the door. */
const MCC_HUNT_ROOMS = [
    'docks' => ['A bar with a boat for a ceiling. Six people are looking into six glasses.', 'The seamen\'s reading room. Nobody in it is reading.', 'A shed where they mend nets, and tonight where they sit and wait for one.'],
    'downtown' => ['A hotel lounge with too many palms. Everybody has a newspaper, and one of them is upside down.', 'The late counter at a bank of a restaurant. Marble, silence, six stools.', 'The waiting room of a lawyer who never comes out.'],
    'market' => ['A tea stall with a canvas side. Steam, elbows, and nobody looking up too fast.', 'The back of a flower warehouse. It smells like a funeral, and is about as talkative.', 'An all-day breakfast. The bacon goes on. The talk does not.'],
    'strip' => ['A club, before the band. They are putting out the chairs, and somebody has sat on one.', 'A dance hall with the lights half up. Six people, no dancing.', 'The bar behind the slot machines, where they go to stop hearing them.'],
    'yard' => ['The engine crews\' canteen. Oil on the tables, and a stove you could marry.', 'A signalmen\'s hut with a card game in it and too many coats on the door.', 'A pigeon loft with benches. The pigeons are the only ones talking.'],
    'back' => ['A front parlour with six chairs and one lamp. Somebody has just stopped talking.', 'A billiard room, two tables, one of them in use as a bed.', 'The kitchen of a house with no number. There is soup. Nobody has told them about you, yet.'],
];

/** How it goes when you speak to them. */
const MCC_HUNT_ENDS = [
    'talk+' => ['{She} looks at you for a long time. Then {she} finishes {hers} drink, puts on {hers} hat and holds out {hers} wrists. "You could have said that a month ago," {she} says.', '"Who told you that?" {she} says. Nobody answers. {She} gets up like somebody getting off a very long train.', '{She} laughs, and it goes wrong half way. "All right," {she} says. "All right. Let me get my coat."'],
    'talk-' => ['"You have got me mixed up with somebody who cares about that," {she} says, and the table goes over.', '{She} smiles at you quite kindly, and you see that it was the wrong thing to say, and so does everybody.', '"Is that what it says in the file?" {she} says, and looks past you at the door.'],
    'trick+' => ['The boy says who sent him, and {she} is out in the alley before he has finished. You are already in it. {She} looks at you, and at the empty alley, and sits down on a crate and laughs.', '{She} takes the note, reads the name on it and comes outside with {hers} hat in {hers} hand, looking ten years younger. You feel that one for a while.'],
    'trick-' => ['The boy says who sent him. {She} gives the boy a coin, and stands up slowly. "Now I know that you are lying," {she} says to the whole room.', '{She} reads the name on the note and goes quite still. Whoever that is, they are the last person {she} would have come out for.'],
    'corner+' => ['One man at the back, one at the side, and you. {She} counts it, and gets three, and puts both hands on the table.', 'The back door opens and there is somebody in it, and so does the side one. "Well," {she} says. "I am flattered."'],
    'corner-' => ['There is a third door. There is always a third door.', 'Your man at the side has gone for cigarettes. {She} goes for the side.'],
    'gone' => ['Out, over, and away. You get as far as the corner and stand there, holding a hat that is not even {hers}.', 'You hear {hers} feet go, and then you hear nothing, and then you hear yourself breathing.', 'By the time you are up, there is a door swinging, and rain coming in at it.'],
    'floor' => ['You are looking at a ceiling. It is quite an ordinary one. Somebody is asking you how many fingers.', 'The last thing you remember thinking is that the file did mention it.'],
    'held' => ['You have {her} by the sleeve, and then by the arm, and then there is no more running left in either of you.', '{She} stops, bends over, and puts up one hand: wait. You wait. You need it as well.'],
    'beaten' => ['{She} sits down in the broken glass and says that you might have asked.', 'It takes both of you a minute to notice that it is finished.'],
];

/** What comes back, days later, when somebody you dealt with has had time to think. {name} in full. */
const MCC_HUNT_LATER_TEXT = [
    'cells' => [
        'back' => ['{Full} is out. A postcard came to your office: a picture of a railway station, and on the back only the time.', '{Full} was let out this morning, and asked at the gate how to spell your name.', 'They have opened the door for {Full}. The governor sends a note: "A model prisoner. I should look behind you."'],
        'straight' => ['{Full} is out, and has taken a job on the trams. There was a letter. It said: "You were civil about it. Not many are."', 'A parcel came from {Full}, who is out and working in a bakery. It was a loaf. It is a good loaf.', '{Full} has served it, all of it, and has asked you to be a witness at a wedding. You are thinking about it.'],
    ],
    'away' => [
        'back' => ['{Full} has been seen, and wanted to be. There was a ticket stub pushed under your door with a kiss on it.', 'A bunch of flowers came to your office from {Full}, with a note: "For the one who nearly."', '{Full} is telling people about you in bars. You are quite good in it. You lose.'],
    ],
    'paid' => [
        'back' => ['The money that {Full} gave you has run out for one of you. {She} is working again, and thinks you will not come.', '{Full} has done it again. The agency has the papers on the desk and has not said anything. They are looking at you.'],
        'tip' => ['{Full} has not forgotten. There was an envelope at the desk with a name in it: a man who sees everything and will talk to you, once.', 'A telephone call, no voice, then an address. {Full} pays what {she} owes.'],
        'told' => ['Somebody told the agency how {Full} came to walk away from you, and about what was in the envelope. Nobody has shouted. It has been written down.', 'The clerk has {Full}\'s file open when you come in, and closes it. Your name has gone down the board a little.'],
    ],
    'hidden' => [
        'money' => ['{Full} is over the border and safe. There was a parcel at the desk, tied with bootlace, and it was full of money.', 'A child handed you a biscuit tin in the street and ran. It is from {Full}. It is not biscuits.'],
        'tip' => ['{Full} has gone to ground for good, and has told two people that you are to be told things. They will be in touch.', '{Full} is a barber now, two streets from the station, and hears a great deal. "Any time," says the note.'],
        'found' => ['They found the room where {Full} had been. {She} was gone, but the rent book was not, and it was in your handwriting.', 'Somebody talked about {Full}\'s room. The Department would like to know who was paying for the milk.'],
    ],
];

/** The half of a two-sided statement, by the kind of fact in it. */
const MCC_HUNT_BITS = ['dir' => 'It was somewhere {O} of here', 'water' => 'It was a place on {O}', 'plat' => 'The train stood at platform {O}', 'kind' => 'It was the {O}', 'digit' => 'The number of the train ended in {O}'];
const MCC_HUNT_WATER = ['coast' => 'the coast', 'river' => 'a river'];
const MCC_HUNT_SORT = ['towers' => ['all towers', 'Towers'], 'docks' => ['full of cranes', 'Cranes'], 'oldtown' => ['all gables', 'Gables'], 'factories' => ['full of chimneys', 'Chimneys'], 'hills' => ['built on hills', 'Hills']];
const MCC_HUNT_EXCH = ['LAMb', 'ORChard', 'STErling', 'FOXley'];
const MCC_HUNT_TRAINS = ['mail' => 'night mail', 'milk' => 'milk train', 'express' => 'express', 'slow' => 'stopping train', 'goods' => 'goods with one carriage', 'sleeper' => 'sleeper'];

/**
 * The partners. Each: name, what they were, what they are good for, the look of them (for the drawing), and what they
 * say when. {n} is a number of possibilities, {C} a city.
 */
const MCC_HUNT_PARTNERS = [
    'otti' => ['name' => 'Ottilie Marsh', 'was' => 'Nineteen years on the trunk exchange', 'does' => 'Wires and calls are answered at once.', 'look' => ['hair' => 'grey', 'hat' => 'beret', 'coat' => 'blue', 'specs' => 'wearing spectacles', 'mark' => ''], 'say' => [
        'offers' => ['All on the desk, love. I have read them. I read everything, it is a disease.', 'Pick one. I have the kettle on and the lines open.', 'Quiet morning. Somebody is running, though. Somebody always is.'],
        'leg' => ['They have moved. They always ring somebody first. Find out who.', 'Start with whoever is paid to look at a clock.', 'Read me the times slowly, and tell me whose clock it was.'],
        'many' => ['That still leaves {n} trains. Do not guess, love. Guessing is what they do.', '{n} left. Ask one more. I never put a call through on half a number.'],
        'one' => ['There is only one place left, and it is {C}. I would have had the call through by now.', '{C}. It cannot be anywhere else. Get your coat.'],
        'den' => ['They got off here. I can feel it in my teeth. Now: where by day, and where by night?', 'Same city as us. Speak quietly and count the tram stops.'],
        'dens' => ['{n} ways it could be, still. One more knock on the right door.', 'Not yet, love. {n} left.'],
        'found' => ['By day it is {D}. By night, {D2}. Look at the clock before you go.', '{D} in daylight, {D2} after dark. There. Was that so hard?'],
        'cold' => ['Nobody got off here. We have been very clever, and wrong.', 'No. Wrong number.'],
        'miss' => ['An empty room. Somebody will have seen you leave it.', 'Nobody there. Now they know that we knock.'],
        'wait' => ['They are sitting tight. The next train will tell us. Have a biscuit.', 'Nothing on the wires yet. Come back when there is.'],
        'in' => ['Signed for, and sleeping. I sent down a blanket.', 'That is that. I have put a pin in the map. A gold one.'],
        'lost' => ['The line has gone dead, love. It happens. It never stops being horrible.', 'Gone. Take your shoes off. We start again tomorrow.'],
        'let' => ['I was powdering my nose, and I heard nothing. That is what I shall say.', 'I hope that it was a lot.'],
        'hid' => ['You great soft thing. I will see to the milk.', 'I never saw that. I would have done it as well.']]],
    'bram' => ['name' => 'Bram Tulley', 'was' => 'Eleven years a heavyweight, nine of them upright', 'does' => 'Ten points on cornering somebody, and on a fight.', 'look' => ['hair' => 'brown', 'hat' => 'flat cap', 'coat' => 'tan', 'specs' => '', 'mark' => 'a broken nose'], 'say' => [
        'offers' => ['New ones. I like the look of the one on top. I always do.', 'Whichever. I will carry the bag.', 'Read us the bit about what they did again. The first bit.'],
        'leg' => ['Off, are they? Right. Who saw them?', 'I will ask the barmen. Barmen like me. I break things quietly.', 'Boots, bars and barriers. That is how you find somebody.'],
        'many' => ['Could be {n} trains, that. I would not go in on it.', '{n}. That is not a plan, that is a raffle.'],
        'one' => ['{C}. Has to be. Even I can see it.', 'It is {C}, then. I will get the sandwiches.'],
        'den' => ['They are in this town. I can smell a packed bag.', 'Here, are they? Day bed and a night place. There are always two.'],
        'dens' => ['{n} doors it might be. I can only do one at a time.', 'Still {n}. Ask another. I will stand behind you, looking sorry.'],
        'found' => ['{D} by day, {D2} by night. I will take the back.', '{D} in the light. {D2} in the dark. Go in smiling.'],
        'cold' => ['Never been here. Nice station, though.', 'No. Well. We have seen it now.'],
        'miss' => ['Wrong door. I apologised to the lady.', 'Empty. I fixed the lock again. It only took a minute.'],
        'wait' => ['Sat still, they are. So we sit still. I am good at this one.', 'Nothing doing till they move. I have got a book. I am on page nine.'],
        'in' => ['There. Nobody hurt. Nobody much.', 'They gave me a cigarette, in the van. Nice manners.'],
        'lost' => ['I had the sleeve. I had it. I have still got it, look.', 'Went ten rounds with a feller like that. You never lay a glove on them.'],
        'let' => ['I was looking at the pigeons, boss.', 'I do not count what is not mine. Looked thick, though.'],
        'hid' => ['Good. I did not fancy it either.', 'I will take a pie round, Thursdays.']]],
    'wren' => ['name' => 'Wren', 'was' => 'Messenger, eighteen, four bicycles lost', 'does' => 'Ten points on every turning when you run somebody down.', 'look' => ['hair' => 'red', 'hat' => 'flat cap', 'coat' => 'green', 'specs' => '', 'mark' => ''], 'say' => [
        'offers' => ['New ones! That one ran from four people. Four! Can it be that one?', 'I have been up since five. I read them all twice. I did voices.', 'Quick, pick, I have left the bicycle on the tram lines.'],
        'leg' => ['They are off! Trains, trains, who has got a timetable? I have got a timetable.', 'I will do the boys on the corner. They tell me things for nothing. For toffee.', 'Somebody will have seen the shoes. Everybody looks at shoes.'],
        'many' => ['Ooh. {n} trains, still. I could ride to all of them. I could not.', '{n} left! One more, one more, ask the next one.'],
        'one' => ['{C}! It is {C}! Is it {C}? It is!', 'There is only {C} left. I crossed the rest out. I went through the paper.'],
        'den' => ['They are HERE. In this actual city. Do not look round.', 'Two places, one for day and one for night. I had a cat like that.'],
        'dens' => ['{n} ways it could be. I have drawn them. That one is a dog.', 'Nearly! {n}! Who have we not asked?'],
        'found' => ['Daytime, {D}. Night, {D2}. I will hold the bicycle.', 'It is {D} when it is light and {D2} when it is not, and I got there before you, slightly.'],
        'cold' => ['Nobody. I asked the station cat and everything.', 'Oh. It is a nice clock, though.'],
        'miss' => ['That was somebody\'s granny.', 'Not there. The bed was cold. I put my hand on it.'],
        'wait' => ['They are not moving. Why are they not moving? I would be moving.', 'Shall I go round the block? I will go round the block.'],
        'in' => ['We GOT one. I am going to tell everybody. Can I tell everybody?', 'They asked me how old I was. I said forty.'],
        'lost' => ['I nearly had the coat. I am going to be sick. No. No, I am all right.', 'I fell off. I am sorry. I fell off.'],
        'let' => ['How much was it? No. Do not tell me. How much was it?', 'So we do not tell anybody that one.'],
        'hid' => ['I can take them their letters! I am very good at not being followed.', 'I think that was right. I think so.']]],
    'ives' => ['name' => 'Professor Ives', 'was' => 'Handwriting, lately forged; released early for legibility', 'does' => 'Crosses out one wrong thing to say, and one wrong name.', 'look' => ['hair' => 'fair', 'hat' => 'bowler', 'coat' => 'grey', 'specs' => 'wearing spectacles', 'mark' => ''], 'say' => [
        'offers' => ['Some little histories. I should begin with the punctuation.', 'One reads the file, and then one reads the person who typed it.', 'They have misspelt "larceny". Shall we begin?'],
        'leg' => ['Departed. People run toward something, you know, far more than away.', 'Every witness is a document. Ask what sort of ink.', 'I should start with whoever has least reason to lie, and then the liar. A liar is so precise.'],
        'many' => ['{n} trains remain. A theory with {n} endings is merely a novel.', 'It is not proved. {n} still stand. I went to prison over less.'],
        'one' => ['{C}. Quod erat, as they used to say before they took my chair away.', 'Then it is {C}, and nothing else will do. How satisfying.'],
        'den' => ['Here. One can always tell: a city holds its breath.', 'Two addresses, naturally. A bad conscience never sleeps where it dines.'],
        'dens' => ['{n} readings of the text remain. Fetch me another line.', 'We have {n} answers, which is to say none.'],
        'found' => ['{D} by daylight and {D2} by night. I would stake my own signature on it. Any of them.', 'By day {D}, by night {D2}. Mind the step.'],
        'cold' => ['A blank page. How humbling.', 'Nobody. I shall sit on this bench and reconsider my methods.'],
        'miss' => ['An empty chair. One feels rather observed.', 'I believe we have just introduced ourselves to the wrong household.'],
        'wait' => ['Patience. They cannot bear the silence as long as I can. I have had practice.', 'There is nothing more to read until they write it.'],
        'in' => ['They signed the form beautifully. I nearly kept it.', 'Concluded. I shall miss the handwriting.'],
        'lost' => ['An unfinished sentence. I detest those.', 'They have edited themselves out. One must admire it. One does not have to like it.'],
        'let' => ['I could have made you the banknotes, you know. Cheaper.', 'I shall enter it as an act of God.'],
        'hid' => ['I will do them some papers. Good ones. It will be like old times.', 'A kindness. How very irregular.']]],
];
