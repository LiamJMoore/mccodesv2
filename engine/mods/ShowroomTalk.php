<?php
declare(strict_types=1);

/**
 * LMCodes: what is said in the showroom. Three people sell, one each day in turn, and each has their own idea of a good
 * drive. The lines go round by the date, so that somebody who looks in daily does not hear one twice in a week: what they
 * make of a customer comes round in nine days at the soonest, their small talk in twenty-seven.
 */

/** key => name, what they do there, face (engine/Person.php), the kind of driving they like and the kind they cannot bear, and how that shows. */
const MCC_SHOWROOM_STAFF = [
    'bexley' => ['Darren Bexley', 'Sales, and has the badge to prove it', ['skin' => 'rose', 'age' => 'young', 'build' => 'broad', 'shape' => 'square', 'eyes' => 'narrow', 'iris' => 'blue', 'brow' => 'raised', 'nose' => 'straight', 'mouth' => 'smirk', 'hair' => 'quiff', 'tint' => 'honey', 'beard' => 'chinstrap', 'air' => 'tilt', 'light' => 'neon', 'wear' => ['coat' => 'suit_navy']], 'quick', 'smooth', 'Drives with one hand and talks with the other. He likes a car to be made to work.'],
    'priya' => ['Priya Lomax', 'Sales. Top of the board since March', ['skin' => 'honey', 'age' => 'grown', 'build' => 'slim', 'shape' => 'heart', 'eyes' => 'almond', 'iris' => 'brown', 'brow' => 'arched', 'nose' => 'narrow', 'mouth' => 'smirk', 'paint' => 'liner', 'hair' => 'bob', 'tint' => 'jet', 'air' => 'tilt', 'light' => 'window', 'wear' => ['coat' => 'suit_skirt']], 'cheeky', 'quick', 'Has sat beside a great many men proving something. She would like to be surprised.'],
    'clive' => ['Clive Ormerod', 'Sales, since they were hearses', ['skin' => 'fair', 'age' => 'old', 'build' => 'slim', 'shape' => 'long', 'eyes' => 'calm', 'iris' => 'grey', 'brow' => 'soft', 'nose' => 'hooked', 'mouth' => 'level', 'hair' => 'side', 'tint' => 'white', 'beard' => 'moustache', 'specs' => 'round', 'air' => 'level', 'light' => 'lamp', 'wear' => ['coat' => 'cardigan_green']], 'smooth', 'cheeky', 'Puts a full cup of tea on the dashboard before every test drive. He is watching the tea.'],
];

/** Norris, and Mrs Tench, who are never on the floor. */
const MCC_SHOWROOM_FACES = [
    'norris' => ['skin' => 'sand', 'age' => 'worn', 'build' => 'heavy', 'shape' => 'round', 'eyes' => 'tired', 'iris' => 'brown', 'brow' => 'heavy', 'nose' => 'broken', 'mouth' => 'level', 'hair' => 'receding', 'tint' => 'dark', 'beard' => 'stubble', 'air' => 'low', 'light' => 'smoke', 'wear' => ['coat' => 'work_blue', 'hat' => '']],
    'tench' => ['skin' => 'porcelain', 'age' => 'old', 'build' => 'even', 'shape' => 'round', 'eyes' => 'calm', 'iris' => 'blue', 'brow' => 'soft', 'nose' => 'button', 'mouth' => 'smile', 'paint' => 'rose', 'hair' => 'rolls', 'tint' => 'steel', 'specs' => 'half', 'air' => 'tilt', 'light' => 'paper', 'wear' => ['coat' => 'blouse_white']],
];

/** What each makes of a customer: by their level, by their clothes (look_air()), and by what they came in. {car} is the car, {name} the player. */
const MCC_SHOWROOM_SIZING = [
    'level' => [
        'bexley' => ['low' => 'He looks at you the way he looks at a bus. "Touch what you like, mate. Touch it with the back of your hand."', 'mid' => '"You have got the look," says Darren. "Two good weeks from something daft. I love that look."',
            'high' => '"I know who you are," says Darren, and stands up, and remembers his jacket, and sits down, and stands up in it.', 'top' => 'Darren has already moved the finance leaflets out of your sight. "Not that you would," he says. "I mean. You could."'],
        'priya' => ['low' => '"The small ones are honest and the big ones are dear," says Priya. "Start with honest. Everybody else gets it the wrong way round."', 'mid' => '"You are somebody\'s next big customer," says Priya. "I would like it written down that I was nice first."',
            'high' => 'Priya shuts her laptop. In nine months nobody has seen it shut. "Right," she says. "Shall we?"', 'top' => '"I have a target and you have a reputation," says Priya. "I think we can both be home by six."'],
        'clive' => ['low' => '"I sold a man his first car in here and his last one," says Clive. "Same man. It takes a while. Sit down."', 'mid' => 'Clive looks at your shoes, then your hands, then your eyes, in the order he was taught in 1974. He seems content.',
            'high' => '"They said you would be taller," says Clive kindly, and offers you the good chair.', 'top' => 'Clive buttons his jacket. All of it. "We do not often get the actual person," he says. "It is usually the driver."'],
    ],
    'air' => [
        'bexley' => ['smart' => '"Nice cloth," says Darren. "You will want something that does not crease it." He has already looked at the four-by-fours.', 'flash' => '"Now that," says Darren, meaning your coat, "wants a car that can keep up with it."', 'rough' => 'Darren sees your boots and quietly moves the white one\'s sign to say Please Ask.',
            'quiet' => 'Darren serves the man behind you for four minutes before noticing there is no man behind you.', '' => '"Just looking?" says Darren. It is what he says. He said it to the postman.'],
        'priya' => ['smart' => '"Court or wedding?" says Priya. "It matters. One of them you want to arrive slowly."', 'flash' => 'Priya puts her sunglasses on, indoors, at night, to talk to your coat.', 'rough' => '"There are rubber mats," says Priya. "I am not saying anything. I am telling you what there are."',
            'quiet' => '"You have been in before," says Priya. "I think. Have you? You have one of those faces that has just left."', '' => '"No tie, no rush, no leaflet in your hand," says Priya. "You are either very serious or very lost."'],
        'clive' => ['smart' => 'Clive approves of the collar. He does not say so. He straightens his own.', 'flash' => '"I had a tie like that," says Clive. "I was a different man, and it was a different decade, and I was asked to leave."', 'rough' => '"Working man\'s hands," says Clive. "Best sort. They know a door that shuts properly."',
            'quiet' => 'Clive says good evening to the coat stand, then to you, then looks at the coat stand again.', '' => '"Take your time," says Clive. "The cars are going nowhere. It is the great weakness of a showroom."'],
    ],
    'came' => [
        'bexley' => ['tram' => 'He looks past you for a car, finds a tram stop, and is very brave about it. "Eco," he says. "Respect."', 'old' => '"Is that your {car}?" says Darren. "My granddad had one. He had it buried."', 'new' => '"You came in a {car}," says Darren. "So you know. I do not have to do the bit with the leaflet."',
            'hot' => 'Darren looks at the {car} outside, then at you, then very hard at the ceiling. "Park it round the side," he tells the ceiling.', 'worn' => '"Whose is the {car}?" says Darren. "Only there is a bit of it by the gate."'],
        'priya' => ['tram' => '"Tram?" says Priya. "Good. Nobody who came by tram has ever argued with me about their part exchange."', 'old' => 'Priya walks round your {car} once. "That has got more character than the whole of this floor," she says. "I never said that."', 'new' => '"The {car}. One of ours?" says Priya. "Do not tell me. If it is not, I shall only be hurt."',
            'hot' => '"There is a policeman across the road writing down your {car}," says Priya. "He is on the second page. I would keep looking at this one, if I were you."', 'worn' => '"You drove that?" says Priya, at your {car}. "Here? On a road? With people?"'],
        'clive' => ['tram' => '"I come by tram myself," says Clive. "Forty-one years. You see what it is that people are getting away from."', 'old' => 'Clive has gone out to look at your {car}. He is out there some time. When he comes back he has polished one headlamp.', 'new' => '"A {car}," says Clive. "Very capable. I understand it telephones people."',
            'hot' => '"That is a beautiful {car}," says Clive. "I sold it. Not to you." He goes to see about the tea.', 'worn' => 'Clive listens to your {car} cooling down outside. He takes his glasses off for a moment, as one does.'],
    ],
];

/** Small talk, nine lines each. */
const MCC_SHOWROOM_CHAT = [
    'bexley' => ['Darren is on the telephone to a customer. He says "hundred per cent" nine times, about four different things.', '"Rule one," says Darren. "Never ask what it does to the gallon. If you have to ask, it is a lifestyle, not a car."', 'Darren has started a podcast. He is in it, and so is his cousin. It is about winning.',
        'There is a photograph of Darren with a supercar on his desk. If you look closely there is also a rope.', '"I had a man in last week, paid cash," says Darren. "All in tens. It took us two hours and he knew the total. Nobody knows the total."', 'Darren revs a car with his mouth to show you the difference between two engines. It is, in fairness, quite clear.',
        '"The white ones show the dirt and the black ones show the dirt," says Darren. "I sell a lot of grey."', 'Darren sprays something called Midnight Alpha on himself, and then, after some thought, on the car.', 'Someone has written HERO on Darren\'s mug. He says it was the team. There are three of them, and the other two are looking at the floor.'],
    'priya' => ['"He says it is for his wife," says Priya of a man leaving. "She was in this morning. She says it is for him."', 'Priya is eating a sandwich in the back seat of the most expensive car in the building. "Quality control," she says.', '"Everybody kicks the tyre," says Priya. "Nobody knows what they are kicking it for. I have started nodding when they do it."',
        'Priya has a list of the worst things ever found in a part exchange. She will tell you three of them. The third is still being looked for.', '"I can tell you the noise it makes at a hundred and ten," says Priya. "I cannot tell you how I know."', 'There is a bell to ring when somebody sells a car. Priya has had it moved closer to her desk, to save time.',
        '"A man asked me yesterday if I was allowed to drive them," says Priya. "I drove his. Into the wash. It was very dirty."', 'Priya signs a delivery, sends an e-mail and shuts a door with her foot. "Go on," she says. "I am listening. The door was the listening bit."', '"There are two sorts of customer," says Priya, "and they are usually married."'],
    'clive' => ['Clive has a duster in his top pocket where other men have a handkerchief. It is monogrammed.', '"They used to come with a starting handle," says Clive. "Now they come with an app. I got more exercise from the handle."', 'Clive will not say the word "pre-owned". He says "second hand", quietly, like a man holding a door.',
        '"It will park itself," says Clive of the car beside you. "I watched it do so on Tuesday. It took longer than my brother-in-law."', 'Clive winds the showroom clock at the same time every evening. It is electric. Nobody has the heart.', '"I was asked to make a video," says Clive. "I stood by the car and said good evening. They tell me it did very well."',
        'Clive has kept every key he ever forgot to hand over. There are three. He knows whose they are, and is waiting for them to come back.', '"You buy a car with your eyes, and you keep it with your backside," says Clive. "Forgive me. It was a seat man who said it."', 'Clive offers you a biscuit from a tin with a coronation on it. It is not clear which coronation.'],
];

/** What it is like to sit in each. */
const MCC_SHOWROOM_SIT = [
    'pico' => 'Your knees meet the dashboard and are introduced. Everything is within reach, including the back window.',
    'jotter' => 'It smells of sawdust that has not happened yet. There is a pen behind the sun visor. There is always a pen.',
    'hexgti' => 'The tartan has your back. The gear knob is a golf ball, and will be explained to every passenger you ever have.',
    'minx' => 'You do not get in so much as put it on. The rev counter is where the clock ought to be, and quite right.',
    'dogger' => 'You climb. From up here you can see the tram stop, and a river it has never been asked to cross.',
    'hexr' => 'Nothing in here says it is quick. You notice the seat has rather a lot of hold of you.',
    'volta3' => 'There is one screen and no buttons. It greets you by name. You had not told it your name.',
    'type4' => 'Bucket seat, big red dial, and a wing across the whole of the mirror. You can see where you have been in two halves.',
    'adler3' => 'The wheel is thick and the seat is low. The indicator stalk still has its plastic on.',
    'sternc' => 'You turn the key a little and the whole room stops talking. You turn it back. They start again, more quietly.',
    'roninr' => 'The plastics are from a cheaper car and the dials are from an aeroplane. Nobody has ever minded.',
    'stagv8' => 'The bonnet goes on for some time. Somebody has left a dent in the roof lining, about where a head would go.',
    'warden' => 'Wipe-clean floor, grab handles, a compass. There is half a rusk down the side of the seat.',
    'rs6' => 'Room for the dog, the other dog and the alibi. Your foot rests on a pedal with six hundred horses under it.',
    'rsq8' => 'From outside nobody can see in. From inside it is like being famous, and having to park it.',
    'gwagen' => 'The door shuts and that is the end of the matter. Three switches lock three things. You feel you could be besieged in here.',
    'sovereign' => 'It is quiet enough to hear a man in Accounts being disappointed. The armrest has an armrest.',
    'carrera' => 'Five dials, and the one in the middle is not the speed. The key is on the wrong side. It has never apologised for either.',
    'voltap' => 'It is as calm as a bath. There is a button marked with a heart, and beneath it, in small letters, a paragraph from the lawyers.',
    'toro' => 'You go down, back, and sideways, and the door comes out of the sky after you. The start button is under a little red flap, like a missile.',
    'uragano' => 'It is a fighter plane with somewhere to put the baby. There are hexagons on the hexagons.',
    'cavallo' => 'Everything is on the wheel, as if it did not want your hands wandering. It is red in here. It would have been red whatever you asked for.',
    'phantasm' => 'You are in the back before anybody asks. The door shuts itself. The clock is the loudest thing in here, and they are working on the clock.',
    'veloce' => 'There are four dials, and one of them is only for the power you are using. It has never yet gone past the first quarter. Clive has locked the showroom door.',
];

/**
 * The test drive: three of these, one after another. key => what happens, and what you can do about it: style => [words on the button, what came of it].
 * Somewhere in each there is a way to be quick, a way to be smooth and a way to be cheeky.
 */
const MCC_SHOWROOM_DRIVE = [
    'gate' => ['Out of the gate and on to the ring road. There is a gap, if you call that a gap.', [
        'quick' => ['Take the gap', 'You are in it before the van behind has finished its opinion. The folder on the back seat is now on the front seat.'], 'smooth' => ['Wait for a better one', 'A better one comes. You slide into it like a letter into an envelope, and nobody lifts a foot.'], 'cheeky' => ['Flash the van and wave', 'He thinks he knows you. He lets you out, waves back, and spends the evening wondering.']]],
    'lights' => ['Red light at the gasworks. The car in the next lane is revving at you. He has a sticker about his ex-wife.', [
        'quick' => ['Go on green. Really go', 'Green. By the time he has let the clutch in you are a rumour. A set of keys, a pen and a mint go past your ear.'], 'smooth' => ['Pull away as if he were not there', 'He leaves in a cloud. You meet him again at the next light, and the one after that. He has stopped looking across.'], 'cheeky' => ['Wind the window down and ask him the way', 'He turns the engine down to hear you, and is still explaining the second roundabout when it goes green and you do not need him.']]],
    'wet' => ['The underpass has a puddle in it the size of a bus, and on the pavement beside it there is a wedding.', [
        'quick' => ['Through before anybody sees', 'You are out the other side ahead of your own splash. In the mirror a best man shakes his fist, dry, but only just.'], 'smooth' => ['Crawl round it', 'You go round it at the pace of a hearse. The bride\'s mother nods to you. It is the nicest thing anybody has done all day.'], 'cheeky' => ['Stop, and offer the bride a lift', 'She gets in. She gets in! Two hundred yards, train and all, to the hall, and there is confetti in the vents now for good.']]],
    'camera' => ['There is a yellow camera ahead, and beyond it a very good straight.', [
        'quick' => ['Brake hard, then make up for it', 'It does nought to camera to a great deal more than camera, all inside one sentence.'], 'smooth' => ['Thirty, all the way', 'Thirty. The needle might be painted on. Somewhere a man in an office has nothing to do because of you.'], 'cheeky' => ['Smile for it', 'You go past at twenty-nine, both of you, teeth and all. It does not flash. It looks as though it would have liked to.']]],
    'bend' => ['The long left under the viaduct. It gets tighter in the middle, and everybody finds that out in the middle.', [
        'quick' => ['Turn in late and put your foot down', 'The back steps out, thinks about it, and steps in again. That is a sound you will want to hear another time.'], 'smooth' => ['One line, one lift, one breath', 'It goes round as if the road had been poured for it. The indicator ticks off by itself.'], 'cheeky' => ['Commentate, like the racing', '"And the outsider takes the viaduct bend," you say, "with a member of staff aboard." The member of staff holds on and does not laugh. Nearly.']]],
    'police' => ['A patrol car comes up behind and sits there, the way they do.', [
        'quick' => ['Let it see what this does', 'You are not over the limit, exactly. You are just at the limit a great deal sooner. The patrol car turns off to have its feelings.'], 'smooth' => ['Mirror, signal, nothing at all', 'You drive like the first page of the book. After a mile it gets bored and goes to find somebody with a tail lamp out.'], 'cheeky' => ['Pull over and ask if they want to swap', 'The sergeant walks round it twice. He sits in it. "What is it on the insurance?" he says, and that is the end of his good mood.']]],
    'bridge' => ['The swing bridge starts to ring its bell. It takes eleven minutes, and there is just about time.', [
        'quick' => ['Just about is enough', 'The barrier comes down on where you were. The bridge-keeper says a word that carries very well over water.'], 'smooth' => ['Stop, switch off, watch the boat', 'A coal barge goes through with a dog on the roof of it. Nobody says anything for eleven minutes. It is a very good seat.'], 'cheeky' => ['Get out and work the bell for him', 'He has wanted a hand with that bell since the spring. He lets you do the lever too. You are now, technically, the harbour authority.']]],
    'market' => ['They have shut the main road for the night market, and the way round is through it. There is a pie stall with its wing mirror folded in.', [
        'quick' => ['Straight through, lamps on', 'The crowd opens like curtains. Nobody is touched, but a man who was holding two pies finds he is holding three.'], 'smooth' => ['Walking pace, windows down', 'People put a hand on the roof as you go by, as they would with a horse. Not a mark on it, and it smells of onions.'], 'cheeky' => ['Buy three pies on the way', 'You never quite stop. Money out, pies in, one for the back seat. It is the best service anybody has had from that window.']]],
    'hill' => ['Convent Hill, one in five, with a milk float half way up it doing its best.', [
        'quick' => ['Drop two gears and go by', 'The hill turns out to be flat. The milkman sees a colour, and tells people about it.'], 'smooth' => ['Sit behind it, without a jerk', 'Second gear, a steady foot, and not one bottle hears a thing. This is the sort of driving they never write songs about, and they should.'], 'cheeky' => ['Push it up, gently, bumper to crate', 'It gains four miles an hour and a new view of life. The milkman does not look round. A pint of gold top is held out of the window for you.']]],
];

/** How each takes the end of a drive: three things to their liking, some, or none. */
const MCC_SHOWROOM_AFTER = [
    'bexley' => ['"You," says Darren, "are wasted on whatever it is you do." He is still holding the handle over the door.', '"Yeah, not bad," says Darren. "Bit safe in places. Bit like my dad." He has met worse. He lives with worse.', 'Darren looks at his watch in the way of a man who has been driven home by an aunt.'],
    'priya' => ['Priya is laughing, and annoyed about it. "Nobody makes me laugh on a Tuesday," she says. She says it whatever day it is.', '"I have been driven worse," says Priya. "By better dressed people." It counts as praise. Ask Darren.', '"And that was you being yourself, was it?" says Priya, and writes something short on the form.'],
    'clive' => ['Clive holds the cup up to the lamp. It is full to the brim. He looks at you the way he looked at the coronation.', 'There is a little tea in the saucer. "It is a lively road," says Clive, who is a generous man.', 'Clive wrings out his tie. The cup is on the back seat, and the tea is not in it.'],
];

/** Round the back: Norris, who knows where cars are left. By the date, seven for each. */
const MCC_SHOWROOM_NORRIS = [
    '"Front of the shop, you get a brochure," says Norris. "Back of the shop, you get a car."', '"I do not steal cars," says Norris. "I introduce them to people."', 'Norris is eating soup from the lid of a flask, next to a car with no doors. The doors are next to somebody else\'s car.',
    '"Anything you want," says Norris, "somebody has got. That is not a problem. That is an address."', 'There is a dog asleep across the drain. "That is Clutch," says Norris. "He bites auditors."', '"My mother thinks I am in recovery," says Norris. "I am. I recover them."', 'Norris writes with a pencil the length of a tooth. When he has finished he eats the paper, and then has to ask you again.',
    '"You will want to run it round the block a few times before you love it," says Norris. "It has had a stressful evening."',
];

/** The accounts office, which is one woman and a spider plant. By how it went. */
const MCC_SHOWROOM_ACCOUNTS = [
    'took' => ['Thank you for this week\'s payment on the {car}, {sum}. {left} to go. The spider plant has had a baby. Mrs Tench, Accounts', 'We have had {sum} from you for the {car}, on the day, which is more than I can say for the Mayor. {left} to go. Mrs Tench, Accounts', '{sum} safely in for the {car}. {left} to go. You are one of my good ones, and I have a drawer for the others. Mrs Tench, Accounts'],
    'paid' => ['That was the last one. The {car} is yours, every nut of it. I have put the papers in a nice envelope. It has been a pleasure. Mrs Tench, Accounts'],
    'miss1' => ['I called for this week\'s {sum} on the {car} and it was not there. I expect it slipped your mind. I shall look again in three days, and nothing is added. Mrs Tench, Accounts'],
    'miss2' => ['It is me again, about the {car}. Still no {sum}, and I do worry. In three days I have to send the lads for it, and they do not wipe their feet. Do have a look down the sofa. Mrs Tench, Accounts'],
    'back' => ['The lads have been for the {car}. They say you kept it lovely. It is sold, the books are square and you do not owe us a penny.{back} I am sorry, dear. Come and see us in a month. Mrs Tench, Accounts'],
];

/** Which day it is, for everything that goes round by the date. */
function showroom_day(int $now): int
{
    return intdiv((int)strtotime(date('Y-m-d', $now) . ' 12:00:00 UTC'), 86400);
}

/** Who is on the floor today. */
function showroom_who(int $now): string
{
    return array_keys(MCC_SHOWROOM_STAFF)[showroom_day($now) % count(MCC_SHOWROOM_STAFF)];
}

/** What they say to this customer today: two lines, plain text. $car is what is outside: ['name', 'how' => tram, old, new, hot or worn]. */
function showroom_patter(int $now, int $level, string $air, array $car): array
{
    $who = showroom_who($now);
    $turn = intdiv(showroom_day($now), count(MCC_SHOWROOM_STAFF));             // a new one each time they are on
    $by = array_keys(MCC_SHOWROOM_SIZING)[$turn % count(MCC_SHOWROOM_SIZING)];
    $key = ['level' => $level < 8 ? 'low' : ($level < 28 ? 'mid' : ($level < 60 ? 'high' : 'top')), 'air' => $air, 'came' => $car['how']][$by];
    $lines = MCC_SHOWROOM_SIZING[$by][$who];
    $chat = MCC_SHOWROOM_CHAT[$who];
    return [str_replace('{car}', $car['name'], $lines[$key] ?? $lines[''] ?? reset($lines)), $chat[$turn % count($chat)]];
}

/** The three stretches of a test drive, from the number it was given when it began. */
function showroom_route(int $seed): array
{
    $r = art_random($seed);
    $all = array_keys(MCC_SHOWROOM_DRIVE);
    $out = [];
    for ($i = 0; $i < 3; $i++) {
        $k = $r(0, count($all) - 1);
        $out[] = $all[$k];
        array_splice($all, $k, 1);
    }
    return $out;
}

/** How a drive went down with whoever sat beside you: 3 at best, -3 at worst. */
function showroom_marks(string $who, array $picks): int
{
    [, , , $likes, $loathes] = MCC_SHOWROOM_STAFF[$who];
    return array_sum(array_map(fn (string $p): int => $p === $likes ? 1 : ($p === $loathes ? -1 : 0), $picks));
}

/** A letter from Accounts. $n picks which, where there is more than one. */
function showroom_letter(string $kind, array $with, int $n = 0): string
{
    $all = MCC_SHOWROOM_ACCOUNTS[$kind];
    return strtr($all[$n % count($all)], array_combine(array_map(fn (string $k): string => '{' . $k . '}', array_keys($with)), array_values($with)));
}
