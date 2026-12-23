<?php
declare(strict_types=1);

/**
 * The words of the story. A blank line starts a paragraph; one that opens with [finch=kept] is shown only to players
 * who made that choice, or who did that in a moment they played (moments.php): the conditions are those of engine/mods/Saga.php. A line
 * with only ~ on it is where the moment of the chapter comes; without one it comes after the last line. Straight quotes are turned into curly ones on the page. 'after' is what the player reads once
 * the work is done; 'end' scenes are the three ways it finishes.
 */
const MCC_STORY_SCENES = [
    1 => ['scene' => <<<'T'
        The last train puts you down at a quarter to one with a bag, a coat and a name nobody here has heard. The only light on the street belongs to a bar called the Lantern, so that is where you go.

        The woman behind the counter looks at your shoes, then at your hands. She pours something and does not ask for money.

        "Mags Dunmore," she says. "I let the room upstairs. Rent is Friday. I don't care where it comes from, but I'd like to know you can find it."

        She nods at the window. Out there are telephone boxes, wishing wells, coats left on the backs of chairs.

        "Small things," says Mags. "Start with small things. Everybody who ever ran this town started with somebody else's change."
        T, 'after' => <<<'T'
        You put the money on the bar. Mags counts it without appearing to. "Well," she says. "You're not the worst I've had up there."
        T],
    2 => ['scene' => <<<'T'
        The room has a bed, a basin and a view of a wall. In the morning a card comes under the door: the address of a gym and, in pencil, GO.

        Mags is there before you, holding the bag for a girl half your size who is hitting it twice as hard as you could.

        "I had a lodger last winter," she says. "Clever. Could talk the lock off a safe. Somebody asked him a question in an alley, and he hadn't the wind to run from it." The bag thumps. "I still have his hat."

        She throws you a pair of gloves that have belonged to several people, not all of them lucky.

        "Clever is for later," says Mags. "First, be hard to knock over."
        T, 'after' => <<<'T'
        Your arms have stopped speaking to you. The girl from the bag nods as she goes by, once, the way you would to a person.
        T],
    3 => ['scene' => <<<'T'
        There is a man in your chair when you get back. Flat cap, thin face, a scar somebody took their time over. He stands up twice: once to go, once to stay.

        "Tobias Finch," he says. "Twice, they call me. I've been caught twice and married twice, and when I'm nervous I say things twice. I'm nervous."

        He has a page torn from a ledger. Names, dates, sums. It belongs to Aldous Crane, who owns the harbour and most of what comes through it. Crane would like it back, and Finch with it.

        "Get yourself something to hold," says Finch. "Anything with weight. I'd sleep easier with you on the stairs."

        It is not your trouble. It is, however, in your chair.
        T, 'after' => <<<'T'
        You come back with something under your coat. Finch sees the shape of it and breathes out. From the foot of the stairs Mags calls up, wanting to know who has been in the house.

        [stairs=towel,sneeze,cap]She wants to know, she says, because she is a towel short.
        T],
    4 => ['scene' => <<<'T'
        [finch=kept]Somebody followed Finch. Since Finch is asleep on your floor, what they have found is you.

        [finch=told]Mags moved Finch on before breakfast, and asked you nothing more about it. Crane's man comes anyway. He has the right address and the wrong lodger.

        He is waiting where the streetlamp is broken. A big coat, good gloves, a voice like a drawer closing. "There is a page," he says. "Mr Crane is sentimental about his stationery."

        ~

        You think of Mags and the hat. You think about running and find, to your surprise, that you don't care to. He looks at you for a long moment and goes, which is worse.

        Across the road a policeman in a brown hat has seen all of it. "They ask you once in this town whether you'll stand up for yourself," says Inspector Calloway. "Everybody listens to the answer. Find somebody worth beating, and answer loudly."
        T, 'after' => <<<'T'
        By morning the story has three men in it. By noon, four. Calloway finishes his coffee and does not write any of it down.

        [alley=button]Mags sews your button back on. She does not ask how it came to be in your pocket. She uses black thread, doubled, and bites it off.
        T],
    5 => ['scene' => <<<'T'
        The invitation is on thick paper. The restaurant has no prices on the menu and only one customer.

        "Sit," says Aldous Crane. He is older than you expected, and a great deal more polite. He cuts his food very small. "You have cost me a page and some peace of mind. I could be angry. I find I am curious."

        [finch=kept]"You hid Mr Finch and never asked him for a penny. Loyalty is rare. It is also expensive."

        [finch=told]"You gave up Mr Finch for five hundred dollars. I would have paid a thousand. Learn to haggle."

        [alley=stairs]"I was given your message, about the stairs," he adds. "I did not laugh."

        [alley=columns]"And you have never seen anything with columns in it," he adds. "It has been a great comfort to me."

        [alley=page]"My man has begun to ask me what it says," he adds. "He never used to ask me things."

        ~

        He lays an envelope beside your plate and keeps two fingers on it.

        "Make a little more of a name first," he says. "I don't hire beginners. Then come back and tell me whether you would rather be paid by me, or noticed by me."
        T, 'after' => <<<'T'
        You come back with a name. The table is the same, and so is the envelope. "Well?" says Crane.
        T],
    6 => ['scene' => <<<'T'
        Somebody has been through your room. Nothing is broken. Everything is an inch to the left.

        ~

        [plate=toast]There is a clean plate on the table that was not there this morning. It has a piece of toast on it. It is burnt.

        [crane=took]"Crane counts what he's bought," says Mags. She does not mention the envelope. She has a way of not mentioning things that you can hear from the street.

        [crane=refused]"That's Crane saying good morning," says Mags. "You told him no. He isn't used to the word, so he sent somebody round to look at it."

        She turns back the mattress and shows you the slit, very neat, where a careful hand went looking for cash.

        "A mattress is a bank for people who want to be robbed," she says. "Get an account. Marble floor, man with a moustache, your name in a book. What's in there, nobody can take off you in an alley."
        T, 'after' => <<<'T'
        Your name is in the book, spelled right. On the bar at the Lantern there is a new key. "I've changed the lock," says Mags. "I'll change it again tomorrow."
        T],
    7 => ['scene' => <<<'T'
        Inspector Calloway drinks one coffee a night at the end of the bar and pays for it, which makes him unusual among policemen.

        "I know what you are," he tells you, quite kindly. "I've a drawer full of you. Do you know what everybody in the drawer has in common? They could all pick a lock. Not one could read a balance sheet."

        He slides a sheet of paper along the bar. It is Finch's page, or a careful copy of it.

        "Crane has never been arrested with a gun in his hand. He does it with paper. Shipping weights, companies with no doors, a signature here and there. If you want to hurt him, learn to read what he writes."

        ~

        He leaves a school prospectus beside the saucer, and the exact change.
        T, 'after' => <<<'T'
        The third column is not a weight. It is a price, and the fourth is a person. You read the page again from the top, and this time it reads back.

        [page=june]Ninety is what it cost M.B. to be married. She has been paying it every June since.
        T],
    8 => ['scene' => <<<'T'
        The telephone in the hall rings once, stops, and rings again. That is how you know it is Finch.

        "I've got to say this quick. I've got to say this quick. The page has an address on it. Not here. Down the line, another city. That's where Crane keeps the other set of books."

        [finch=kept]"You gave me a floor when I needed one, so you should have it first. There's a man at the station buffet. I've told him you're good for it."

        [finch=told]"I know it was you told Mags. In your shoes I'd have done the same. But the way I count it, you owe me one train ride."

        There is a noise behind him: a door, or something being used as one. "Go and look. Don't write it down." The line goes quiet. This time he does not ring twice.
        T, 'after' => <<<'T'
        [blind=bench,way,ticket,sky,cabbage]You come home on the last train, with four other people and no conversation. You have not written anything down.

        [blind!=bench,way,ticket,sky,cabbage]The address is a shipping office with the blinds down. You count the men on the door, then the minutes between them, and you write nothing down.
        T],
    9 => ['scene' => <<<'T'
        Nobody robs Aldous Crane alone. Several people have tried, and Mags can point to where each of them used to sit.

        "You need people," she says. "Proper ones. People who'd be annoyed if you were dead."

        [crane=took]She lets that settle. "They'll want to know about the envelope. Tell them before he does."

        [crane=refused]"It helps that you turned him down. Half the town has heard, and the other half says it was their idea."

        She has a list, in pencil, of crews that are taking on. Some of the names are crossed out in ink.

        "Or go about on your own and hit things until they respect you. That works too. It's hard on the hands." She folds the list into your pocket. "Either way, finish what you started at that school. We need one of us who can count."
        T, 'after' => <<<'T'
        There are five chairs round the back table at the Lantern, and for once somebody is in all of them. Finch has brought tide tables. He has brought two copies.
        T],
    10 => ['scene' => <<<'T'
        It is raining in the thorough way it does near water. Crane has brought his books home: a safe on the second floor of the harbour office, behind a painting of a better harbour.

        Finch has the tides. Mags has a van, and is not discussing whose. Calloway has mentioned, twice and clearly, which night he will be at his sister's.

        [crane=took]Crane's own envelope paid for the drill. You like to think he would see the funny side.

        [crane=refused]Crane has doubled the guard since you pushed that envelope back. It is the nicest thing he has ever said about you.

        The telephone boxes, the bag, the alley, the school: all of it was practice.

        "Small things," says Mags, and starts the engine. "That's all this is. A lot of small things, one after the other."
        T, 'after' => <<<'T'
        The books are in your hands before the rain stops. Everybody in the city is in there, with a figure beside them. Mags, Finch and Calloway look at the books, and then at you.
        T],
    'burn' => ['scene' => <<<'T'
        You feed them to the grate at the Lantern, a page at a time. It takes until morning. Mags opens the windows. Finch watches his own name go up, and then, because he is Finch, asks to see it again.

        By Monday Aldous Crane is an old man with a good table. People you have never met hold doors for you and don't say why.

        There is a hat on the peg by your door. Mags says it was only taking up room.
        T],
    'give' => ['scene' => <<<'T'
        Calloway reads all night at the end of the bar. At six he folds his glasses, pays for eleven coffees and goes to arrest Aldous Crane, who is at breakfast, and who asks politely whether he might finish his egg.

        The drawer with your name on it is empty when you next hear of it. Mislaid, says the inspector. These things happen.

        There is a hat on the peg by your door. Mags says it was only taking up room.
        T],
    'keep' => ['scene' => <<<'T'
        You put them in the bank. Marble floor, man with a moustache, your name in the book. Then you go round to the restaurant with no prices, and sit down without being asked.

        Crane looks at you for some time. "Ah," he says, and moves his plate a little to the left, to make room.

        There is a hat on the peg by your door. Mags put it there and has not said a word about it. You heard her not saying it from the street.
        T],
];

/** Text for the page: escaped, quotes curled, paragraphs made, and the ones for other choices left out. */
function story_text(string $text, array $choices): string
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim($text)) as $p) {
        if (preg_match('/^\[([^\]]+)\]/', $p, $m)) {
            if (!saga_holds(saga_condition($m[1]), $choices)) {
                continue;
            }
            $p = substr($p, strlen($m[0]));
        }
        $out .= '<p>' . story_quotes($p) . '</p>';
    }
    return $out;
}

function story_quotes(string $text): string
{
    return str_replace(['"', "'"], ['&rdquo;', '&rsquo;'], (string)preg_replace('/(^|[\s(])"/', '$1&ldquo;', $text));
}
