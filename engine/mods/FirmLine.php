<?php
declare(strict_types=1);

/**
 * LMCodes: a line of your own. A company makes one thing that is nobody else's: an idea off the drawing board, four
 * stages in the workshop over two or three weeks, a launch night, a name on the tin, and then a life of its own. It is
 * in fashion or out of it, it is copied, it is caught lying, and if it is still wanted after a year it is a classic.
 *
 * All that is running travels in the company's `st`, so that the night's books (firm_day) need nothing more:
 *   st.shop   what is in the workshop: s [body, character, finish, temper], stage 1 to 6, due (day), q, soul, flaw, lie,
 *             took (somebody else's idea), cost, snag, n (its name), night (the launch as it is being played)
 *   st.line   what is on sale: id (in v4_firm_lines), n, p "a.b.c.t", q, fame 0 to 1000, flaw, lie, took, age, stale, run,
 *             sum, cop (days a copy still hurts), ask, askd, cls (a classic), was (the last lines used, so none comes twice)
 * line_day() is the only part the night calls. It is pure but for chance, so tools/dev/empire_sim.php runs it too.
 * Money is counted in days of ordinary trade (firm_gross), so that it weighs the same on a newsstand and an airline.
 */
const MCC_LINE_TEMPERS = ['plain' => ['Plain', 'Does one thing, and does it.'], 'showy' => ['Showy', 'You notice it across a street.'], 'clever' => ['Clever', 'There is an idea in it. Not everybody will see it.'], 'old' => ['Old-fashioned', 'New, and looks as if it had always been here.']];
/** How many are let out: [name, words, share of a day's trade at full fame, what it does to the fame each day]. */
const MCC_LINE_RUNS = ['few' => ['Hard to find', 'A few a day. Earns less, and people go on talking.', 0.047, 1.5], 'steady' => ['Always there', 'As many as are asked for.', 0.068, 0.0], 'flood' => ['Everywhere', 'In every window. Earns most, and tires them soonest.', 0.094, -4.0]];
const MCC_LINE_MAKING = 0.011;                 // of a day's trade, every day it is on sale: making it, and room on the shelf
const MCC_LINE_ANSWER = 4;                     // days before a question answers itself
const MCC_LINE_REFRESH = [45, 40];             // may be done again after so many days, and costs this % of a day's trade
const MCC_LINE_CLASSIC = [365, 570];           // days on sale, and the fame it takes
const MCC_LINE_KEPT = [3, 0.006];              // classics kept on a corner of the shelf beside whatever is new, and what each brings, as a share of a day's trade
const MCC_LINE_GONE = 110;                     // the fame at which nobody asks for it any more
/** The workshop: stage => key, question, [cost in % of a day's trade, days, q, flaw, soul, more] for each of the three ways. */
const MCC_LINE_STAGES = [
    1 => ['stuff', 'What is it made of?', [[20, 2, 8, 20, 0], [55, 3, 18, 9, 3], [110, 4, 30, 3, 6]]],
    2 => ['hands', 'Whose hands?', [[15, 4, 11, 5, 14], [65, 3, 22, 4, 5], [8, 1, 20, 6, -10, 'took']]],
    3 => ['trial', 'Who tries it first?', [[0, 1, 0, 0, 2], [18, 3, 4, -40, 0], [45, 6, 8, -75, 0]]],
    4 => ['claim', 'What does the label say?', [[5, 1, 0, 0, 6, 0], [8, 1, 0, 0, 0, 1], [8, 1, 0, 0, -6, 2]]],
];
/** Where it is shown for the first time: [name, words, cost in %, talk to begin with, how much harder a mistake falls]. */
const MCC_LINE_PLACES = ['door' => ['At your own door', 'A trestle, a lamp, and whoever is passing.', 12, 8, 0.7], 'hall' => ['A hired room', 'Chairs, a band of three, and a list at the door.', 45, 20, 1.0], 'grand' => ['The Alhambra, on a Saturday', 'Everybody who is anybody, and they know what a flop looks like.', 110, 34, 1.5]];
const MCC_LINE_GUESTS = ['press' => ['The Courier\'s critic', 'Honest. That can go either way.'], 'rival' => ['Your biggest rival', 'Will come. Will smile. Watch the others watching.'], 'crowd' => ['The first forty in the queue', 'Kind, loud, and nobody of importance.']];

/** What goes wrong in the workshop: text, then three answers: [label, effects, what is said]. Effects as in line_mend(). */
const MCC_LINE_SNAGS = [
    'fire' => ['There has been a small fire. It is out. So is the person who lit it, for some air.', [['Start that part again', ['cash' => -18, 'q' => 3], 'It costs a day and some money, and the second one is better.'], ['Sand off the black', ['flaw' => 6], 'You can hardly tell. You can tell a little.'], ['Leave the scorch in', ['soul' => 6, 'flaw' => 5], 'People ask how you got it to look like that.']]],
    'quit' => ['The best pair of hands in the workshop has put down the tools and asked for more.', [['Pay it', ['cash' => -15, 'soul' => 4], 'The tools are picked up again. There is even humming.'], ['Say no', ['q' => -5], 'You learn how much of the work was in those hands.'], ['Put their name on the bottom, small', ['soul' => 8, 'q' => 1], 'It was never the money.']]],
    'spy' => ['A stranger has been seen drawing at the workshop window, badly.', [['Paint the glass', ['cash' => -4], 'It is dark in there now, and nobody draws.'], ['Buy the drawing', ['cash' => -9, 'soul' => 5], 'It is terrible, and it gives you an idea.'], ['Ask them in and show them the wrong thing', ['soul' => 7, 'flaw' => 2], 'Somewhere across the city, somebody is copying a coat stand.']]],
    'sample' => ['One is missing from the bench, and there is a trail of admirers.', [['Let it go', ['soul' => 6], 'It is passed about. Nobody knows what it is, and everybody wants one.'], ['Get it back', ['cash' => -6, 'flaw' => -4], 'It comes back with a fault you had not seen. Useful.'], ['Lock the room', ['q' => 2], 'Work goes on, in a slight sulk.']]],
    'inspector' => ['A man from the city wants to see your papers for a thing that does not exist yet.', [['Fill in the form', ['cash' => -5, 'flaw' => -6], 'Question nine is a good question. You change something because of it.'], ['Give him one', ['heat' => 8, 'soul' => 2], 'He goes away with it inside his coat.'], ['Say it is a hobby', ['heat' => 3], 'He writes the word down, and looks at it.']]],
    'mother' => ['An old customer has seen it and says it is not how it used to be done.', [['Ask how it used to be done', ['q' => 5, 'cash' => -5], 'It takes an afternoon and a great deal of tea, and she is right.'], ['Thank her and carry on', ['q' => 0, 'soul' => -2], 'She says she will tell people. She does not say what.'], ['Offer her a chair in the workshop', ['soul' => 7, 'flaw' => 3], 'She sits there every day now. Nobody slacks.']]],
    'name' => ['Nobody can agree what it is for, and there has been shouting.', [['Decide it yourself', ['q' => 3], 'There is a silence, and then there is work.'], ['Let them vote', ['soul' => 6, 'q' => -2], 'It comes out a little odd, and it is theirs.'], ['Split it down the middle', ['flaw' => 7, 'soul' => 3], 'It does two things now. One of them fairly well.']]],
    'cheap' => ['A man in the yard has a cartload of just what you need, at half the price, if you do not look at the mark.', [['Buy it', ['cash' => 14, 'flaw' => 11, 'heat' => 5], 'It is the right stuff, nearly.'], ['Send him off', ['q' => 2], 'The cart goes to somebody else, and in time so does the trouble.'], ['Look at the mark', ['soul' => 4], 'It is your own mark. You have a word with your storeman.']]],
    'good' => ['It came out better than anybody meant. Nobody touched anything for a full minute.', [['Write down exactly what was done', ['q' => 7], 'Including the bit where somebody sneezed.'], ['Do it again to be sure', ['cash' => -8, 'q' => 4, 'flaw' => -5], 'It comes out again, and now you know why.'], ['Tell people', ['soul' => 9], 'By the evening it has already won a prize it was not entered for.']]],
    'cold' => ['The workshop is freezing and the work has slowed to the speed of fingers.', [['Buy a stove', ['cash' => -7, 'q' => 3], 'There is soup on it by noon.'], ['Work in gloves', ['q' => -3], 'It looks like something made in gloves.'], ['Send everybody home for the day', ['soul' => 5], 'They come back early, which has never happened.']]],
];

/** The launch: three of these. Text, then [label, what it brings for certain] and [label, odds in %, if it comes off, if not, words if so, words if not]. A good thing raises the odds. */
const MCC_LINE_MOMENTS = [
    'late' => ['It is five past eight and the crate has not arrived.', ['Keep the band playing', 5, 'They play the same four tunes, faster. Nobody minds yet.'], ['Walk on and tell them what they are about to see', 55, 20, -9, 'You have never talked so well. When the crate comes they clap the crate.', 'You run out of words before you run out of minutes.']],
    'heckle' => ['Somebody at the back says, quite loudly, that he has seen better.', ['Pretend not to hear', 4, 'It passes. A few heads turn back.'], ['Ask him up to try it', 60, 19, -12, 'He tries it. He tries it again. He asks whether he can keep it.', 'He tries it, and says it again, louder, from the stage.']],
    'critic' => ['A woman with a notebook has not written anything for ten minutes.', ['Send over a drink', 5, 'She drinks it. She writes one word.'], ['Ask her what is wrong with it', 52, 22, -10, 'She tells you. You agree, out loud, and she writes for a page.', 'She tells you, and the room goes quiet to listen.']],
    'break' => ['The first one breaks in your hands, in front of everybody.', ['Hold up another', 6, 'This one does not break. You smile with your teeth.'], ['Throw it over your shoulder and call for a hammer', 48, 24, -14, 'The hammer bounces off the second one. The room stands up.', 'The hammer does what hammers do.']],
    'lights' => ['The lights go out.', ['Wait for them', 4, 'Somebody laughs, somebody is kissed, the lights come back.'], ['Go on in the dark, with one match', 58, 21, -8, 'They lean in. Every face in the room is lit by it.', 'The match goes out, and so does the thread of what you were saying.']],
    'rival' => ['A rival has got in, and is telling a small circle how much it cost you.', ['Let the door see to it', 5, 'The circle breaks up, and drifts back to the table.'], ['Read out the real figures', 54, 20, -11, 'It is so much worse than the rumour that they cheer.', 'It is worse than the rumour. They do sums.']],
    'child' => ['A child has got under the rope and picked it up.', ['Lift the child down', 6, 'A photograph is taken. It is a nice photograph.'], ['Ask the child what it thinks', 56, 21, -10, '"Mine," says the child. Forty people say the same.', '"It smells," says the child.']],
    'order' => ['A man in a very good coat wants the whole first batch, now, for cash.', ['Take his card', 5, 'He is seen giving it to you, which is worth something.'], ['Tell him to queue', 57, 20, -9, 'He queues. The queue behind him doubles.', 'He leaves. So does the coat, and the people who follow it.']],
    'speech' => ['They are calling for a speech.', ['Three sentences and thank you', 6, 'It is the best speech of the season, because of its length.'], ['Tell them how it really was made', 53, 21, -10, 'The fire, the shouting, all of it. They would follow you into the sea.', 'Some of that was better kept in the workshop.']],
    'rain' => ['The roof has begun to leak, exactly over the table.', ['Move the table', 5, 'It is moved with dignity, by six people.'], ['Leave it out in the wet', 50, 23, -13, 'Water runs off it, and it is better than new. It becomes the picture in the paper.', 'It is not better in the wet.']],
    'police' => ['Two of the Department have come in and are not looking at the food.', ['Offer them a chair', 5, 'They sit. The room relaxes, one shoulder at a time.'], ['Give them the first two', 55, 19, -9, 'One of them smiles. Nobody in the room has seen that before.', 'It looks like what it looks like.']],
    'silence' => ['You take off the cloth. Nobody says anything at all.', ['Say what it costs', 4, 'That breaks it. Somebody asks for two.'], ['Say nothing either', 51, 24, -12, 'It goes on a long time. Then all of it at once, hats and all.', 'It goes on a long time. Then somebody coughs, and somebody finds their coat.']],
    'singer' => ['The singer has lost her voice.', ['Send the band on without her', 5, 'It is pleasant. It is what people talk over.'], ['Get the whole room to sing', 56, 20, -9, 'They are terrible, and they will tell everyone they were here.', 'Four people sing. One of them is you.']],
    'copy' => ['Somebody has one in their pocket already. It is not one of yours.', ['Buy it quietly', 5, 'It comes apart in your hand, in private.'], ['Put the two side by side', 59, 22, -13, 'There is no comparison. There is a small round of applause for yours.', 'There is a comparison.']],
];

/** What happens to a thing once it is out: [when it can, text, three answers]. The last answer is what happens if nobody answers. An answer: [label, effects, words] or [label, odds in %, effects, words, effects if not, words if not]. */
const MCC_LINE_LIFE = [
    'copy' => ['copied', '{rival} has brought out something very like {n}. It is in the same coloured box, one shade out.', [['Take them to court', 55, ['cash' => 45, 'fame' => 25], 'The judge puts the two side by side, and does not need long.', ['cash' => -35, 'cop' => 14], 'The judge owns one of theirs.'], ['Print "the first one" on yours', ['cash' => -8, 'fame' => 20, 'cop' => 8], 'It is a small line of type, and people begin to say it.'], ['Say nothing', ['cop' => 24, 'fame' => -25], 'For three weeks, people buy whichever is nearer.']]],
    'scandal' => ['never', '{flaw}. Somebody from the Courier is in the front office.', [['Take every one of them back, and say so', ['cash' => -75, 'fame' => 20, 'flaw' => -80, 'lie' => 0], 'It is a terrible week. The week after, people say that at least you did that.'], ['Pay the ones who complain', ['cash' => -40, 'fame' => -70, 'flaw' => -30], 'They sign something, take the envelope, and tell only their families.'], ['Deny it', 30, ['fame' => -20], 'A bigger scandal arrives on the Thursday. Nobody can remember yours.', ['fame' => -220, 'rep' => -50, 'heat' => 60], 'The paper prints your denial beside the photograph.']]],
    'lie' => ['lied', 'A schoolteacher has written to the Courier. She has done what the label says, for thirty days, with a chart.', [['Change the label', ['cash' => -14, 'fame' => -30, 'lie' => 0], 'The new one is shorter. The teacher sends a card.'], ['Offer her a post', 45, ['fame' => 25, 'lie' => 0, 'cash' => -12], 'She takes it, and rewrites the label herself. It sells better.', ['fame' => -60], 'She adds the offer to the chart.'], ['Question the chart', ['fame' => -110, 'rep' => -25], 'It is a very good chart.']]],
    'took' => ['took', 'A thin man has come from across town with a drawing. It is dated. It is {n}.', [['Buy the drawing', ['cash' => -45, 'took' => 0], 'He counts it twice, and leaves the drawing on the desk, face up.'], ['Offer him a share of the name', ['cash' => -15, 'fame' => 25, 'took' => 0, 'rep' => 10], 'There are two names on it now, and a story, which sells.'], ['Have him shown out', ['fame' => -80, 'heat' => 30], 'He goes to the paper. He is good at it. He has had practice.']]],
    'star' => ['fame', 'A film star has been photographed with one. The star is not looking at it, but it is looking very well.', [['Send her a crate', ['cash' => -9, 'fame' => 45], 'She sends back a photograph with a kiss on it. It hangs over the counter.'], ['Print the picture large', ['cash' => -14, 'fame' => 70, 'flaw' => 2], 'Her agent writes. Then the agent buys one.'], ['Leave her be', ['fame' => 18], 'The picture does the work by itself for a week.']]],
    'order' => ['', 'A hotel up the coast wants {n} for every room, by Friday, with its own crest on.', [['Do it, all night', 65, ['cash' => 40], 'Friday, half past eleven. The porter signs with his eyes shut.', ['cash' => 8, 'fame' => -25], 'Friday, half past eleven, and half of them have the crest upside down.'], ['Do it, without the crest', ['cash' => 18, 'fame' => 8], 'They grumble, and then they are asked where they got it.'], ['Turn it down', ['fame' => 14], 'Being refused does wonders for how much they want it.']]],
    'short' => ['', 'What {n} is made of has doubled in price since a warehouse fell into the harbour.', [['Pay it', ['cash' => -18, 'q' => 1], 'Nobody notices anything, which was the point.'], ['Use something near enough', ['q' => -7, 'flaw' => 10], 'Near enough is a distance.'], ['Make fewer until it passes', ['cash' => -7, 'fame' => 10], 'There is a list on the door with names on it.']]],
    'letter' => ['', 'A letter in pencil: it was the last thing their father asked for. Could they have the name of whoever makes it?', [['Write back yourself', ['fame' => 14, 'rep' => 14], 'You write two pages, and throw one away.'], ['Send a box of them', ['cash' => -4, 'fame' => 20], 'The answer comes at the new year, on better paper.'], ['Pin it up in the workshop', ['q' => 3], 'Work is a little slower that day, and a little better every day after.']]],
    'school' => ['', 'A school has banned {n}. The headmaster has made a list of reasons.', [['Print the list', ['fame' => 50, 'cash' => -7], 'It is the best advertisement you have had. Reason four is quoted in the street.'], ['Go and see him', ['rep' => 18, 'fame' => 6], 'You leave as friends. There is one on his desk, under a newspaper.'], ['Leave it', ['fame' => 20], 'You could not have bought it.']]],
    'song' => ['fame', 'There is a rude song about {n} going round the docks. It has a good tune.', [['Have it played at your door', ['fame' => 45, 'rep' => -14], 'The rude verse is the one that everybody knows.'], ['Pay for a politer one', ['cash' => -11, 'fame' => 12, 'rep' => 6], 'Nobody sings it, but nobody minds it either.'], ['Pretend not to know it', ['fame' => 24], 'You are caught humming it.']]],
    'fashion' => ['', 'A shop on the Hill wants {n} in a new colour, and wants it to cost four times as much.', [['Do it', 50, ['cash' => 24, 'fame' => 38], 'The people who buy the dear one are followed by people who buy the other.', ['cash' => -20, 'fame' => -18], 'The dear one sits in the window, going pale.'], ['Do twelve, numbered', ['cash' => 7, 'fame' => 26], 'Number seven has already been stolen.'], ['It has a colour', ['fame' => 7, 'rep' => 5], 'You hear yourself say it, and are rather pleased.']]],
    'worker' => ['', 'Whoever has made the best part of {n} since the first day wants to go and make their own.', [['Pay them to stay', ['cash' => -19, 'q' => 2], 'They stay. Something has gone out of the whistling.'], ['Shake hands, and order the first one', ['cash' => -7, 'fame' => 14, 'rep' => 14], 'There is a bench by the window with nobody at it. Somebody will grow into it.'], ['Let them go', ['q' => -6], 'You can see the day they left, if you know where to look.']]],
    'museum' => ['old', 'The city museum would like one of the first ones, for a case about how people live now.', [['Give them number one', ['fame' => 55], 'It is between a kettle and a gas mask. It looks at home.'], ['Lend it', ['fame' => 32, 'cash' => 4], 'There is a small card with your name on it, and a small bill for the card.'], ['Say it is not finished', ['q' => 4], 'It is true, too. You go downstairs and change something.']]],
    'price' => ['', 'A chain of shops will put {n} in every window, if it can be a third cheaper.', [['Agree', ['cash' => 34, 'q' => -8, 'fame' => -14], 'It is in every window. So is the difference.'], ['Agree, and give them a smaller one', ['cash' => 17, 'fame' => 6], 'It is called the little one, and people like it.'], ['Refuse', ['fame' => 12], 'The small shops send you a bottle.']]],
    'thief' => ['', 'Somebody is stealing {n} from the back of the van. Only {n}. The van has much better things in it.', [['Lock the van', ['cash' => -5], 'It stops. You are a little sorry.'], ['Follow one', ['heat' => 5, 'fame' => 28], 'It goes to a hospital, bed by bed. The Courier has the story by the weekend.'], ['Count it as advertising', ['cash' => -9, 'fame' => 18], 'It is all over the wrong end of town, and spreading.']]],
    'rumour' => ['', 'They are saying that {n} is made by convicts. Or nuns. It depends which bar.', [['Open the workshop on Sunday', 62, ['fame' => 40, 'cash' => -7], 'Three hundred people file through and touch everything.', ['fame' => -16, 'cash' => -10], 'Three hundred people file through, and one of them finds the mouse.'], ['Say it is nuns', ['fame' => 24, 'rep' => -9], 'The nuns write in. They are very decent about it.'], ['Let them talk', ['fame' => 9], 'By next week it is acrobats.']]],
    'tired' => ['stale', '{n} is still on the shelf. It is just that people\'s eyes go over it now.', [['Put it in the window by itself, under a lamp', ['cash' => -11, 'fame' => 30], 'One thing, one light. They stop.'], ['Hide it, and make them ask', 55, ['fame' => 45], 'They ask. They had not known that they would mind.', ['fame' => -30], 'They do not ask.'], ['Leave it where it is', ['fame' => -12], 'Dust is a slow thing.']]],
    'winter' => ['', 'A bad week in the poor streets. A priest asks what you could let him have.', [['A van full', ['cash' => -17, 'rep' => 22, 'fame' => 24], 'He does not thank you in the sermon. He thanks "somebody", and everyone knows.'], ['What did not pass the check', ['fame' => 6, 'flaw' => 4], 'He turns one over, looks at you, and takes them.'], ['Ask him again in spring', ['rep' => -9], 'He says that he will. He has a very good memory.']]],
    'recipe' => ['fame', 'The drawer where the recipe is kept has been opened, and shut again tidily.', [['Change it a little, and tell nobody', ['q' => 4, 'cash' => -6], 'Whatever they have, it is no longer what you make.'], ['Set a trap', 58, ['cash' => 20, 'fame' => 16], 'They were from {rival}. {rival} would prefer that this stayed between you, and pays for it.', ['cash' => -8], 'You catch your own cleaner, who is not coming back.'], ['Buy a lock', ['cash' => -3, 'cop' => 9], 'A lock, afterwards.']]],
];
const MCC_LINE_RIVALS = ['Pettifer & Low', 'Gallowgate Brothers', 'the Northern', 'Madame Ruelle\'s', 'Stamp & Daughter', 'Oriel House', 'the Quayside Company', 'Bannock\'s'];

/** The words for a kind. */
function line_words(string $kind): array
{
    static $all;
    $all ??= require __DIR__ . '/../firms/lines.php';
    return $all[$kind];
}

/** What the town wants in a month: [temper in fashion, temper that is out]. The same for everybody, and never the same twice running. */
function line_vogue(int $month): array
{
    static $seen = [];
    if (!isset($seen[$month])) {
        $at = 0;
        for ($m = min(660, $month); $m <= $month; $m++) {         // each month steps one, two or three along from the last
            $at = ($at + 1 + hexdec(substr(md5('vogue|' . $m), 0, 4)) % 3) % 4;
        }
        $keys = array_keys(MCC_LINE_TEMPERS);
        $seen[$month] = [$keys[$at], $keys[($at + 2) % 4]];
    }
    return $seen[$month];
}

function line_month(int $day): int
{
    return intdiv($day, 30);
}

/** Three sketches on the board this week. The same for this company until the week is out or one is taken. */
function line_sketches(int $firm, int $day, int $made): array
{
    $out = [];
    $h = md5("sketch|{$firm}|" . intdiv($day, 7) . "|{$made}");
    $tempers = array_keys(MCC_LINE_TEMPERS);
    $first = hexdec($h[30]) % 4;
    for ($i = 0; $i < 3; $i++) {
        $out[] = [(hexdec(substr($h, 0, 2)) + $i * 2) % 5, (hexdec(substr($h, 2, 2)) + $i) % 5, (hexdec(substr($h, 4, 2)) + $i * 3) % 5, $tempers[($first + $i) % 4]];
    }
    return $out;
}

/** "A smoked porter with a red seal". Plain text. */
function line_called(string $kind, array $s): string
{
    $w = line_words($kind);
    $b = $w['b'][$s[1]] ?? $w['b'][0];
    return (preg_match('/^[aeiou]/', $b) ? 'An ' : 'A ') . $b . ' ' . ($w['a'][$s[0]] ?? $w['a'][0]) . (preg_match('/^(with|in|tied|stamped|sold|signed|under|made)\b/', $w['c'][$s[2]] ?? '') ? ' ' : ', ') . ($w['c'][$s[2]] ?? $w['c'][0]);
}

function line_parts(array $l): array
{
    $p = explode('.', (string)($l['p'] ?? '0.0.0.plain'));
    return [min(4, (int)$p[0]), min(4, (int)($p[1] ?? 0)), min(4, (int)($p[2] ?? 0)), isset(MCC_LINE_TEMPERS[$p[3] ?? '']) ? $p[3] : 'plain'];
}

function line_fame_word(int $fame): string
{
    return match (true) { $fame >= 800 => 'everybody has one', $fame >= 620 => 'asked for by name', $fame >= 450 => 'well known', $fame >= 280 => 'liked by those who have it', $fame >= 160 => 'known in a few streets', default => 'nearly forgotten' };
}

/** Put one line of words in, filled out. Plain text. */
function line_say(string $text, array $f, string $name): string
{
    $rival = MCC_LINE_RIVALS[((int)($f['id'] ?? 0) + intdiv((int)($f['st']['line']['age'] ?? 0), 40)) % count(MCC_LINE_RIVALS)];
    return ucfirst(strtr($text, ['{n}' => $name, '{rival}' => $rival, '{flaw}' => line_words($f['kind'])['flaw']]));
}

/**
 * What an answer does, to the thing ($l: the workshop's or the line on sale) and to the company. cash is % of a day's
 * trade and comes out of the till: it returns the dollars moved, or null if the till cannot pay, and then nothing is changed.
 */
function line_mend(array &$f, array &$l, array $does): ?int
{
    $cash = (int)round(firm_gross($f) * ($does['cash'] ?? 0) / 100);
    if ($cash < 0 && (int)$f['till'] < -$cash) {
        return null;
    }
    $f['till'] = (int)$f['till'] + $cash;
    foreach (['q' => 100, 'flaw' => 100, 'fame' => 1000, 'soul' => 100] as $key => $most) {
        if (isset($does[$key])) {
            $l[$key] = max(0, min($most, (int)($l[$key] ?? 0) + $does[$key]));
        }
    }
    foreach (['lie', 'took'] as $key) {
        if (isset($does[$key])) {
            $l[$key] = $does[$key];
        }
    }
    if (isset($does['cop'])) {
        $l['cop'] = max((int)($l['cop'] ?? 0), $does['cop']);
    }
    foreach (['rep', 'heat'] as $key) {
        if (isset($does[$key])) {
            $f[$key] = max(0, min(1000, (int)$f[$key] + $does[$key]));
        }
    }
    return $cash;
}

/** Answer a question about the thing on sale. Returns [dollars moved, words, went well], or null if the till cannot pay for it. */
function line_answer(array &$f, int $pick): ?array
{
    $l = &$f['st']['line'];
    $p = MCC_LINE_LIFE[$l['ask'] ?? ''][2][$pick] ?? null;
    if ($p === null) {
        return null;
    }
    $won = !is_int($p[1]) || firm_chance($p[1]);
    [$does, $words] = is_int($p[1]) ? ($won ? [$p[2], $p[3]] : [$p[4], $p[5]]) : [$p[1], $p[2]];
    $cash = line_mend($f, $l, $does);
    if ($cash === null) {
        return null;
    }
    $l['sum'] = (int)($l['sum'] ?? 0) + $cash;
    $l['ask'] = null;
    $l['askd'] = 0;
    return [$cash, line_say($words, $f, $l['n']), $won && ($does['fame'] ?? 0) >= 0];
}

/** Whether a turn of events fits the thing as it stands. */
function line_fits(string $when, array $l): bool
{
    return match ($when) {
        '' => true, 'copied' => $l['fame'] > 420 && ($l['cop'] ?? 0) <= 0 && empty($l['cls']), 'fame' => $l['fame'] > 450, 'old' => $l['age'] > 180, 'stale' => $l['stale'] > 50,
        'lied' => ($l['lie'] ?? 0) > 0, 'took' => !empty($l['took']), default => false,
    };
}

/** One night in the life of the thing on sale. $r is the day's books: what it brings goes to `other`, what it costs to `running`. */
function line_day(array &$f, array &$r, array $env, bool $shut): void
{
    $gross = firm_gross($f);
    foreach ($shut ? [] : array_slice($f['st']['kept'] ?? [], 0, MCC_LINE_KEPT[0]) as $old) {
        firm_earn($r, 'other', $gross * MCC_LINE_KEPT[1]);
    }
    $l = $f['st']['line'] ?? null;
    if (!is_array($l) || !empty($l['over'])) {
        return;
    }
    $l = &$f['st']['line'];
    $day = (int)$env['day'];
    $l['age'] = (int)($l['age'] ?? 0) + 1;
    $l['stale'] = (int)($l['stale'] ?? 0) + 1;
    $t = line_parts($l)[3];
    [$in, $out] = line_vogue(line_month($day));
    $run = MCC_LINE_RUNS[$l['run'] ?? 'steady'] ?? MCC_LINE_RUNS['steady'];
    if (!$shut) {
        $earn = $gross * $run[2] * $l['fame'] / 1000 * (($l['cop'] ?? 0) > 0 ? 0.65 : 1) * random_int(85, 115) / 100;
        firm_earn($r, 'other', $earn);
        $cost = firm_pay($f, $r, 'running', (int)round($gross * MCC_LINE_MAKING));
        $l['sum'] = (int)($l['sum'] ?? 0) + (int)round($earn) - $cost;
    }
    $l['cop'] = max(0, (int)($l['cop'] ?? 0) - 1);
    $want = 130 + 6.2 * $l['q'] + ($t === $in ? 130 : ($t === $out ? -90 : 0)) - max(0, $l['stale'] - 60) * 2.2;
    $l['fame'] = max(!empty($l['cls']) ? 330 : 0, min(1000, (int)round($l['fame'] + (max(0, min(1000, $want)) - $l['fame']) * 0.022 + $run[3] + 2.5 * firm_swing())));
    if (empty($l['cls']) && $l['age'] >= MCC_LINE_CLASSIC[0] && $l['fame'] >= MCC_LINE_CLASSIC[1]) {
        $l['cls'] = 1;
        $r['notes'][] = "{$l['n']} has been on sale for a year and is still asked for. That makes it a classic. It will never be quite forgotten now.";
        $r['wire'][] = ['money', "has a classic on their hands: {$l['n']}, a year on sale and still asked for"];
    } elseif ($l['fame'] < MCC_LINE_GONE && $l['age'] > 20) {
        $l['over'] = $day;
        $l['ask'] = null;
        $r['notes'][] = "Nobody has asked for {$l['n']} this week. The last of it has been put on the high shelf.";
        return;
    }
    if (($l['ask'] ?? null) !== null) {                          // a question nobody answers answers itself, the quiet way, if the till can pay
        if ($day - (int)($l['askd'] ?? $day) >= MCC_LINE_ANSWER) {
            $till = (int)$f['till'];
            $a = line_answer($f, 2);
            $f['till'] = $till;
            if ($a === null) {
                $l['ask'] = null;
            } else {
                $a[0] < 0 ? firm_pay($f, $r, 'losses', -$a[0]) : firm_earn($r, 'other', $a[0]);
                $r['notes'][] = "{$l['n']}: nobody decided, so nothing was done. {$a[1]}";
            }
        }
        return;
    }
    $bad = 0.03 * (int)($l['flaw'] ?? 0) * ($run[2] / 0.068);
    $kind = null;
    if ($l['age'] > 4 && firm_chance($bad)) {
        $kind = 'scandal';
    } elseif (!empty($l['took']) && $l['age'] > 8 && firm_chance(2.2)) {
        $kind = 'took';
    } elseif (($l['lie'] ?? 0) > 0 && $l['age'] > 8 && firm_chance(1.1 * $l['lie'])) {
        $kind = 'lie';
    } elseif ($l['age'] > 3 && firm_chance(9)) {
        $can = array_keys(array_filter(MCC_LINE_LIFE, fn (array $e, string $k): bool => !in_array($k, $l['was'] ?? [], true) && !in_array($k, ['scandal', 'lie', 'took'], true) && line_fits($e[0], $l), ARRAY_FILTER_USE_BOTH));
        $kind = $can ? $can[random_int(0, count($can) - 1)] : null;
    }
    if ($kind !== null) {
        $l['ask'] = $kind;
        $l['askd'] = $day;
        $l['was'] = array_slice([...($l['was'] ?? []), $kind], -9);
        $r['notes'][] = line_say(MCC_LINE_LIFE[$kind][1], $f, $l['n']);
        if ($kind === 'scandal') {
            $r['wire'][] = ['money', "is asked about {$l['n']}. " . line_words($f['kind'])['flaw']];
        }
    }
}

/* ---- the workshop. Each takes the company locked, by reference, and returns [title, words, dollars moved] or why not ---- */

function line_begin(array &$f, int $i): array|string
{
    global $db;
    if (isset($f['st']['shop'])) {
        return 'There is something on the bench already.';
    }
    if ($f['state'] !== 'open') {
        return 'The shutters are down.';
    }
    $made = (int)$db->value('SELECT COUNT(*) FROM `v4_firm_lines` WHERE `firm` = ?', [$f['id']], 0) + (int)($f['st']['binned'] ?? 0);
    $s = line_sketches((int)$f['id'], firm_today(), $made)[$i] ?? null;
    if ($s === null) {
        return 'That sketch is not on the board.';
    }
    $f['st']['shop'] = ['s' => $s, 'stage' => 1, 'due' => firm_today(), 'q' => 12, 'soul' => 10, 'flaw' => 12, 'lie' => 0, 'took' => 0, 'cost' => 0, 'snag' => null, 'did' => []];
    return ['It goes on the bench', line_called($f['kind'], $s) . '. For now it is a drawing with a tea ring on it.', 0];
}

/** Choose the way through a stage. */
function line_step(array &$f, int $stage, int $pick): array|string
{
    $s = &$f['st']['shop'];
    if (!is_array($s) || (int)$s['stage'] !== $stage || !isset(MCC_LINE_STAGES[$stage][2][$pick])) {
        return 'The workshop has moved on since then.';
    }
    if ($s['snag'] !== null) {
        return 'There is something to be settled in the workshop first.';
    }
    if (firm_today() < (int)$s['due']) {
        return 'They are still at it. Give them until ' . firm_date((int)$s['due'], 'l') . '.';
    }
    $way = MCC_LINE_STAGES[$stage][2][$pick];
    $cash = line_mend($f, $s, ['cash' => -$way[0], 'q' => $way[2], 'soul' => $way[4]] + ($way[3] < 0 ? [] : ['flaw' => $way[3]]));
    if ($cash === null) {
        return 'The till cannot pay for that. It costs ' . money_formatter((int)round(firm_gross($f) * $way[0] / 100)) . '.';
    }
    if ($way[3] < 0) {                                            // trying it out finds a share of what is wrong
        $s['flaw'] = (int)round($s['flaw'] * (100 + $way[3]) / 100);
    }
    if (($way[5] ?? null) === 'took') {
        $s['took'] = 1;
    } elseif (is_int($way[5] ?? null)) {
        $s['lie'] = $way[5];
    }
    if ($stage === 2 && $pick === 0) {                            // your own people, as good as they are
        $s['q'] = min(100, $s['q'] + min(12, (int)($f['stars'] ?? 0)));
    }
    $s['cost'] = (int)$s['cost'] - $cash;
    $s['did'][] = $pick;
    $s['stage'] = $stage + 1;
    $s['due'] = firm_today() + $way[1];
    if ($stage < 4 && firm_chance(55)) {
        $keys = array_values(array_diff(array_keys(MCC_LINE_SNAGS), $s['had'] ?? []));
        $s['snag'] = $keys[random_int(0, count($keys) - 1)];
        $s['had'] = [...($s['had'] ?? []), $s['snag']];
    }
    $w = line_words($f['kind']);
    return ['So be it', $w[MCC_LINE_STAGES[$stage][0]][$pick] . '. ' . ($stage === 4 ? 'It needs a name now, and a night.' : 'They will want you again on ' . firm_date($s['due'], 'l') . '.'), $cash];
}

function line_snag(array &$f, string $key, int $pick): array|string
{
    $s = &$f['st']['shop'];
    $p = MCC_LINE_SNAGS[$key][1][$pick] ?? null;
    if (!is_array($s) || $p === null || ($s['snag'] ?? null) !== $key || firm_today() < (int)$s['due']) {
        return 'That has been settled already.';
    }
    $cash = line_mend($f, $s, $p[1]);
    if ($cash === null) {
        return 'The till cannot pay for that.';
    }
    $s['cost'] = (int)$s['cost'] - $cash;
    $s['snag'] = null;
    return ['Settled', $p[2], $cash];
}

/** Put it in the bin. What was spent is spent. */
function line_bin(array &$f): array|string
{
    if (!isset($f['st']['shop'])) {
        return 'The bench is empty.';
    }
    unset($f['st']['shop']);
    $f['st']['binned'] = (int)($f['st']['binned'] ?? 0) + 1;
    return ['Cleared', 'The bench is swept. Somebody keeps a piece of it, and thinks that you have not seen.', 0];
}

/** Name it, choose the room and the guest, and open the doors. */
function line_open_night(array &$f, string $name, string $place, string $guest): array|string
{
    $s = &$f['st']['shop'];
    if (!is_array($s) || (int)$s['stage'] !== 5) {
        return 'It is not ready to be shown.';
    }
    if (firm_today() < (int)$s['due']) {
        return 'The labels are still wet. ' . firm_date((int)$s['due'], 'l') . '.';
    }
    $n = firm_name($name);
    if ($n === null) {
        return resident_marked($name) || cast_marked($name) ? firm_name_wrong($name) : 'Three letters at least, or nobody will know what to ask for.';
    }
    if (!isset(MCC_LINE_PLACES[$place], MCC_LINE_GUESTS[$guest])) {
        return 'Choose a room, and somebody to be in it.';
    }
    $cash = line_mend($f, $s, ['cash' => -MCC_LINE_PLACES[$place][2]]);
    if ($cash === null) {
        return 'The till cannot pay for that room.';
    }
    $keys = array_values(array_diff(array_keys(MCC_LINE_MOMENTS), $guest === 'press' ? ['critic'] : ($guest === 'rival' ? ['rival'] : [])));
    shuffle($keys);
    $m = array_slice($keys, 0, 3);
    if ($guest !== 'crowd') {                                     // whoever you asked for has their moment
        $m[1] = $guest === 'press' ? 'critic' : 'rival';
    }
    $s['cost'] = (int)$s['cost'] - $cash;
    $s['n'] = $n;
    $s['stage'] = 6;
    $s['night'] = ['at' => $place, 'who' => $guest, 'm' => $m, 'i' => 0, 'talk' => MCC_LINE_PLACES[$place][3] + ($guest === 'crowd' ? 4 : 0) + intdiv((int)$s['soul'], 3) + 7 * (int)$s['lie'], 'said' => []];
    return ['The doors are open', MCC_LINE_PLACES[$place][0] . ', eight o\'clock. ' . MCC_LINE_GUESTS[$guest][0] . ' has come.', $cash];
}

/** The odds of the bold way, once the thing itself is counted. */
function line_odds(array $s, string $key): int
{
    return max(15, min(88, MCC_LINE_MOMENTS[$key][2][1] + (int)round(((int)$s['q'] - 45) * 0.45) - intdiv((int)$s['flaw'], 5) + ($s['night']['who'] === 'press' ? 4 : 0)));
}

/** Play one moment of the launch. After the third the thing is on sale. */
function line_night(array &$f, int $i, int $bold): array|string
{
    global $db;
    $s = &$f['st']['shop'];
    if (!is_array($s) || !isset($s['night']) || (int)$s['night']['i'] !== $i || !isset($s['night']['m'][$i])) {
        return 'That moment has passed.';
    }
    $key = $s['night']['m'][$i];
    $m = MCC_LINE_MOMENTS[$key];
    $hard = MCC_LINE_PLACES[$s['night']['at']][4];
    $won = true;
    if ($bold === 1) {
        $won = firm_chance(line_odds($s, $key));
        $by = $won ? $m[2][2] : (int)round($m[2][3] * $hard);
        $words = $m[2][$won ? 4 : 5];
    } else {
        [$by, $words] = [$m[1][1], $m[1][2]];
    }
    $s['night']['talk'] += $by;
    $s['night']['said'][] = $words;
    $s['night']['i'] = $i + 1;
    if ($i < 2) {
        return [$won ? ($bold === 1 ? 'It comes off' : 'Steady') : 'Oh', $words, 0, $won];
    }
    $talk = (int)$s['night']['talk'];
    $fame = max(150, min(850, 130 + $talk * 5 + (int)$s['q'] * 2));
    if (isset($f['st']['line'])) {
        line_shelve($f, 'Made way for ' . $s['n']);
    }
    $id = $db->insert('v4_firm_lines', ['firm' => $f['id'], 'owner' => (int)$f['owner'], 'kind' => $f['kind'], 'name' => $s['n'], 'parts' => implode('.', $s['s']), 'day' => firm_today(), 'fame' => $fame, 'made' => -(int)$s['cost']]);
    $f['st']['line'] = ['id' => $id, 'n' => $s['n'], 'p' => implode('.', $s['s']), 'q' => (int)$s['q'], 'fame' => $fame, 'flaw' => (int)$s['flaw'], 'lie' => (int)$s['lie'], 'took' => (int)$s['took'], 'age' => 0, 'stale' => 0, 'run' => 'steady', 'sum' => -(int)$s['cost'], 'cop' => 0, 'ask' => null, 'askd' => 0, 'cls' => 0, 'was' => [], 'day' => firm_today()];
    $n = $s['n'];
    unset($f['st']['shop']);
    wire_post('money', (int)$f['owner'], ($talk >= 60 ? 'had the town on its feet with ' : ($talk >= 34 ? 'has brought out ' : 'has brought out, to polite applause, ')) . $n . ', ' . lcfirst(line_called($f['kind'], line_parts($f['st']['line']))), (int)$f['city']);
    return [$talk >= 60 ? 'They will talk about this for a year' : ($talk >= 34 ? 'A good night' : 'Well. It is out'), $words . ' ' . $n . ' is on sale from tomorrow, and it is ' . line_fame_word($fame) . '.', 0, $won, 'done' => $talk];
}

/** What was on sale goes into the book, and off the counter. */
function line_shelve(array &$f, string $why): void
{
    global $db;
    $l = $f['st']['line'] ?? null;
    if (!is_array($l)) {
        return;
    }
    $db->exec("UPDATE `v4_firm_lines` SET `state` = 'shelf', `off` = ?, `fame` = ?, `classic` = ?, `made` = ?, `end` = ? WHERE `id` = ?", [(int)($l['over'] ?? 0) ?: firm_today(), (int)$l['fame'], (int)($l['cls'] ?? 0), (int)$l['sum'], substr($why, 0, 160), (int)$l['id']]);
    if (!empty($l['cls'])) {                                      // a classic stays on a corner of the shelf, the newest few of them
        $f['st']['kept'] = array_slice([['n' => $l['n'], 'p' => $l['p'], 'id' => (int)$l['id']], ...($f['st']['kept'] ?? [])], 0, MCC_LINE_KEPT[0]);
    }
    unset($f['st']['line']);
}

function line_run(array &$f, string $run): array|string
{
    if (!isset($f['st']['line']) || !isset(MCC_LINE_RUNS[$run])) {
        return 'There is nothing on sale to change.';
    }
    $f['st']['line']['run'] = $run;
    return [MCC_LINE_RUNS[$run][0], MCC_LINE_RUNS[$run][1], 0];
}

/** Bring it up to date: new label, new corner of the shelf, same thing. */
function line_refresh(array &$f): array|string
{
    $l = &$f['st']['line'];
    if (!is_array($l) || !empty($l['over'])) {
        return 'There is nothing on sale to freshen up.';
    }
    if ((int)$l['stale'] < MCC_LINE_REFRESH[0]) {
        return 'It is still fresh. Again in ' . max(1, MCC_LINE_REFRESH[0] - (int)$l['stale']) . ' days.';
    }
    $cash = line_mend($f, $l, ['cash' => -MCC_LINE_REFRESH[1], 'fame' => 60]);
    if ($cash === null) {
        return 'The till cannot pay for that.';
    }
    $l['sum'] = (int)$l['sum'] + $cash;
    $l['new'] = (int)($l['new'] ?? 0) + 1;                       // each time it does a little less
    $l['stale'] = min(55, 14 * $l['new']);
    return ['Up to date', 'A new label, a new place on the shelf, and the same thing inside. People say they have never seen it before.', $cash];
}

/** What can be posted from the tab. Returns the outcome, drawn. */
function line_do(int $firm, int $userid, string $do, array $post): string
{
    $r = firm_change($firm, $userid, 'line', in_int('v', 0, $post), function (array &$f) use ($do, $post): array|string {
        $out = match ($do) {
            'l-idea' => line_begin($f, in_int('i', -1, $post)),
            'l-step' => line_step($f, in_int('s', 0, $post), in_int('i', -1, $post)),
            'l-snag' => line_snag($f, in_str('k', 10, '', $post), in_int('i', -1, $post)),
            'l-bin' => line_bin($f),
            'l-open' => line_open_night($f, in_str('name', 40, '', $post), in_str('place', 8, '', $post), in_str('guest', 8, '', $post)),
            'l-night' => line_night($f, in_int('s', -1, $post), in_int('i', 0, $post)),
            'l-run' => line_run($f, in_str('run', 8, '', $post)),
            'l-new' => line_refresh($f),
            'l-off' => isset($f['st']['line']) ? (function () use (&$f) { line_shelve($f, 'Taken off sale by the owner'); return ['Off sale', 'The last one goes on the shelf in the office, where you can see it.', 0]; })() : 'There is nothing on sale.',
            'l-life' => ($f['st']['line']['ask'] ?? null) !== null && ($f['st']['line']['ask'] === in_str('k', 10, '', $post))
                ? (($a = line_answer($f, in_int('i', -1, $post))) === null ? 'The till cannot pay for that.' : [$a[2] ? 'So it goes' : 'It costs you', $a[1], $a[0], $a[2]]) : 'That has settled itself.',
            default => 'Nobody here knows how to do that.',
        };
        if (is_array($out)) {
            $cash = $out[2];
            if ($cash !== 0) {
                firm_book((int)$f['id'], $cash < 0 ? ['built' => -$cash] : ['other' => $cash]);
            }
            if (in_array($do, ['l-snag', 'l-life', 'l-off'], true) || isset($out['done'])) {
                firm_note((int)$f['id'], [$out[1]]);
            }
        }
        return $out;
    });
    if (is_string($r)) {
        return play_outcome('info', 'Not now', e($r));
    }
    $moved = $r[2] < 0 ? ' ' . money_formatter(-$r[2]) . ' from the till.' : ($r[2] > 0 ? ' ' . money_formatter($r[2]) . ' into the till.' : '');
    return play_outcome(isset($r['done']) && $r['done'] >= 60 ? 'jackpot' : (($r[3] ?? true) ? 'win' : 'lose'), e($r[0]), e($r[1]) . $moved);
}

/** For the tab's mark: something is wanted of the owner. */
function line_waits(array $f): int
{
    $s = $f['st']['shop'] ?? null;
    return (int)(($f['st']['line']['ask'] ?? null) !== null) + (int)(is_array($s) && firm_today() >= (int)$s['due']);
}
