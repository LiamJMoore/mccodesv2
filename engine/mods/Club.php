<?php
declare(strict_types=1);

/**
 * LMCodes: Your Club. A nightclub that a player owns: the building and what goes in each room, the name over the door,
 * who is booked, who works there, what is poured, and how the door is run. engine/mods/ClubNight.php plays the nights,
 * engine/mods/ClubArt.php draws them, and engine/club/ has the people and the words.
 *
 * One night a date. The owner opens the doors at any time of day and decides three things as it goes: at the door, at
 * the show, and in the small hours, which come a few minutes later. A night that they do not open, or do not finish,
 * is run after midnight by whoever is host, on the standing plan: it earns a little less and never starts trouble with
 * the law. At most MCC_CLUB_AWAY nights are caught up on. Longer away than that and the lamps were simply off: it costs
 * nothing and nobody forgets the name.
 *
 * Every city wants something tonight and is sick of something else (club_mood). It is said in words, not in numbers;
 * a good host puts it plainly. So the same plan is never right two nights running, and themes and acts go stale.
 *
 * MONEY. Everything is in units: one unit is 1% of phone_day(), an ordinary day at the owner's level ($217 at level 5,
 * $936 at 20, $2,804 at 50 and over). Worked out by tests/v4/club_sums.php, over 150 nights of each kind, net of the
 * act, wages, rent and drink but not of the building:
 *   level 5, the small house, planned with care: about $1,000 a night. Level 20, two floors of rooms: $6,600.
 *   Level 50, everything built: $28,000. A careless owner makes about a third of that, and a club left to itself about two fifths.
 * tools/dev/economy.php puts an active day at $14,000, $87,000 and $660,000, so it is 4% to 8% of a day, once a day. The building is
 * the sink: $20,000 to open and about $4m for everything.
 *
 * THE LAW. Heat brings raids (from level three of it). The office can put the takings through the books once a day, which
 * takes a little heat off: less than paying the sergeant, and only after a night that somebody actually came to.
 *
 * NOBODY ELSE'S MONEY. Visitors do one thing a day in a club. It cheers the room by a point or three, eight at most in
 * a night. If they stand a round the money leaves the game: none of it reaches the owner.
 *
 * For other parts: club_of($userid), club_lead_give($userid, $kind, $text), club_reviews($limit) for the newspaper.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
const MCC_CLUB_LEVEL = 5;                  // to open one
const MCC_CLUB_LEVEL_CAP = 50;             // the size of a unit stops growing here
const MCC_CLUB_AWAY = 3;                   // nights that are caught up on
const MCC_CLUB_WAIT = 240;                 // seconds between the show and the small hours
const MCC_CLUB_NAME = [2, 28];
const MCC_CLUB_FLOAT = 60;                 // units that an owner may put in the till
/** What a tier has: price, rooms, people it holds, rent a night in tenths of a unit, percent spent by each guest, standing it takes. */
const MCC_CLUB_TIERS = [
    1 => ['name' => 'The small house', 'price' => 20000, 'rooms' => 4, 'holds' => 110, 'rent' => 3, 'spend' => 128, 'standing' => 0],
    2 => ['name' => 'The corner house', 'price' => 150000, 'rooms' => 6, 'holds' => 150, 'rent' => 10, 'spend' => 100, 'standing' => 100],
    3 => ['name' => 'The whole building', 'price' => 900000, 'rooms' => 8, 'holds' => 190, 'rent' => 28, 'spend' => 80, 'standing' => 300],
];
const MCC_CLUB_ROOM_PRICE = [1 => 6000, 2 => 60000, 3 => 280000];
/** where: 'cellar' only under the ground, 'top' only on the top floor. What each does is in club_effects(). */
const MCC_CLUB_ROOMS = [
    'stage' => ['name' => 'Stage', 'where' => '', 'line' => 'Eleven planks, a curtain, and a nail to watch out for.', 'does' => 'The act draws more'],
    'bar' => ['name' => 'Bar', 'where' => '', 'line' => 'Everything that is wrong with this city, by the glass.', 'does' => 'People spend more'],
    'floor' => ['name' => 'Dance floor', 'where' => '', 'line' => 'Sprung, in one corner.', 'does' => 'Room for more, and loud nights go better'],
    'booth' => ['name' => 'Back booth', 'where' => '', 'line' => 'High backs, one lamp, no questions.', 'does' => 'Deals get done here, and you hear about them'],
    'dress' => ['name' => 'Dressing room', 'where' => '', 'line' => 'A mirror with nine bulbs, and a tenth that sulks.', 'does' => 'Acts think better of you and give less trouble'],
    'cellar' => ['name' => 'Wine cellar', 'where' => 'cellar', 'line' => 'One of the walls is not a wall.', 'does' => 'Holds more, and a raid finds less'],
    'office' => ['name' => 'Office', 'where' => '', 'line' => 'Two sets of books. The good one is in the clock.', 'does' => 'Takings through the books take heat off you, and the house runs better without you'],
    'cloak' => ['name' => 'Cloakroom', 'where' => '', 'line' => 'Hats on the left, revolvers on the right.', 'does' => 'Less trouble at the door, and better-known guests'],
    'kitchen' => ['name' => 'Kitchen', 'where' => '', 'line' => 'It does three things, and one is toast.', 'does' => 'People spend more, and critics soften'],
    'roof' => ['name' => 'Roof terrace', 'where' => 'top', 'line' => 'Paper lamps, a parapet, and the whole city lit up below.', 'does' => 'Room for more, and quiet or strange nights go better'],
];
const MCC_CLUB_PAIRS = [                   // side by side on one floor
    ['stage', 'dress', 'The act gets on in time', 'buzz', 3], ['bar', 'floor', 'Dancers are thirsty', 'spend', 6], ['booth', 'office', 'A second door, so better deals', 'deal', 15],
    ['kitchen', 'cellar', 'Bottles come up with the plates', 'spend', 5], ['floor', 'roof', 'They dance out under the sky', 'buzz', 3], ['cloak', 'bar', 'A drink before the coat is off', 'spend', 4],
];
const MCC_CLUB_TAGS = ['loud', 'quiet', 'rich', 'cheap', 'strange'];
const MCC_CLUB_THEMES = [
    '' => ['name' => 'No theme', 'tags' => [], 'line' => 'The doors, the band, the bar.'],
    'black' => ['name' => 'Black Tie, Red Shoes', 'tags' => ['loud', 'rich'], 'line' => 'Dress up to the neck and no further.'],
    'payday' => ['name' => 'Payday', 'tags' => ['loud', 'cheap'], 'line' => 'Everybody has it, and by morning nobody will.'],
    'harbour' => ['name' => 'Harbour Night', 'tags' => ['loud', 'strange'], 'line' => 'Three ships&rsquo; crews and somebody who swallows things.'],
    'candles' => ['name' => 'Candles Only', 'tags' => ['quiet', 'rich'], 'line' => 'Everybody is better looking, and the bill is harder to read.'],
    'rain' => ['name' => 'Rain Night', 'tags' => ['quiet', 'cheap'], 'line' => 'Wet coats round the stove, soup prices, slow songs.'],
    'wake' => ['name' => 'The Wake', 'tags' => ['quiet', 'strange'], 'line' => 'In memory of somebody who will be along later.'],
    'masks' => ['name' => 'Masks', 'tags' => ['rich', 'strange'], 'line' => 'Off at midnight. That is the only rule, so far.'],
    'amateur' => ['name' => 'Amateur Hour', 'tags' => ['cheap', 'strange'], 'line' => 'Anybody may get up. There is a hook.'],
    'wrong' => ['name' => 'Wrong Clothes', 'tags' => ['rich', 'cheap'], 'line' => 'Dukes in overalls, dockers in tails.'],
];
/** crowd and spend in percent, trouble in points off anything done at the door. */
const MCC_CLUB_DOORS = [
    'open' => ['name' => 'Open door', 'crowd' => 108, 'spend' => 90, 'trouble' => 4, 'likes' => ['loud', 'cheap'], 'line' => 'Anybody who can stand'],
    'coats' => ['name' => 'Coats checked', 'crowd' => 100, 'spend' => 100, 'trouble' => 0, 'likes' => ['loud', 'rich'], 'line' => 'A look, and a look inside the coat'],
    'list' => ['name' => 'By the list', 'crowd' => 80, 'spend' => 130, 'trouble' => -4, 'likes' => ['rich'], 'line' => 'Fewer, and they pay for it'],
    'knock' => ['name' => 'Knock twice', 'crowd' => 75, 'spend' => 118, 'trouble' => -2, 'likes' => ['quiet', 'strange'], 'line' => 'No light over the door. The law finds it harder, too'],
];
/** ticket is thousandths of a unit from each guest; asks is how much the name and the act have to carry. */
const MCC_CLUB_PRICES = ['free' => ['name' => 'Free', 'ticket' => 0, 'asks' => -4], 'fair' => ['name' => 'Fair', 'ticket' => 22, 'asks' => 0], 'stiff' => ['name' => 'Stiff', 'ticket' => 38, 'asks' => 8], 'cruel' => ['name' => 'Cruel', 'ticket' => 56, 'asks' => 18]];
const MCC_CLUB_BAR = 66;                   // thousandths of a unit from each guest at the bar, before anything
const MCC_CLUB_POURS = ['rail' => ['name' => 'House bottles', 'line' => 'From a wholesaler who does not look up'], 'own' => ['name' => 'Your own label', 'line' => 'From your still. They come back for it']];
const MCC_CLUB_GUESTS_A_CASE = 25;
const MCC_CLUB_CASE = 3;                   // a case of house bottles, in tenths of a unit. Fetched in a hurry it is a third dearer
const MCC_CLUB_LOAD = 5;                   // cases in a load from the still
const MCC_CLUB_HOLDS = [14, 8];            // cases, and more for each level of the cellar
/** Goods from the trading post, a unit of them to every MCC_CLUB_GUESTS_A_TREAT people. */
const MCC_CLUB_GUESTS_A_TREAT = 70;
const MCC_CLUB_TREATS = ['whisky' => ['name' => 'Single malt', 'buzz' => 3, 'spend' => 12, 'tag' => 'rich'], 'cigars' => ['name' => 'Cigars', 'buzz' => 4, 'spend' => 5, 'tag' => 'rich'], 'coffee' => ['name' => 'Coffee', 'buzz' => 4, 'spend' => 2, 'tag' => 'quiet'],
    'caviar' => ['name' => 'Caviar', 'buzz' => 7, 'spend' => 12, 'tag' => 'rich'], 'vinyl' => ['name' => 'Rare records', 'buzz' => 3, 'spend' => 0, 'tag' => 'strange'], 'spice' => ['name' => 'Saffron punch', 'buzz' => 7, 'spend' => 8, 'tag' => 'strange']];
const MCC_CLUB_STAGES = [0 => 'Unknown', 150 => 'Talked about', 350 => 'On the wireless', 600 => 'A star', 850 => 'A household name'];
const MCC_CLUB_FAME_A_DAY = 40;            // the most an act can gain in a day, from every club together
const MCC_CLUB_TOUR = [7, 21];             // days that a new star is on tour, and that a household name is away for before starting again
const MCC_CLUB_STANDINGS = [0 => 'A bulb over a door', 60 => 'People mention it', 160 => 'A name in the street', 320 => 'A name in the city', 520 => 'Where one goes', 760 => 'The room', 920 => 'They will put up a plaque'];
const MCC_CLUB_COOL = [1 => 8, 2 => 12, 3 => 16];        // heat off, by level of the office...
const MCC_CLUB_COOL_COST = 25;                           // ...for this, in tenths of a unit, once in...
const MCC_CLUB_COOL_WAIT = 72000;                        // ...twenty hours
/** What a tip is good for: [bonus kinds => percent or points], hours, and what ends it. */
const MCC_CLUB_LEADS = [
    'heist' => ['name' => 'Word of a job', 'does' => ['heist_success' => 4, 'heist_pay' => 8], 'hours' => 24, 'until' => 'heists', 'says' => 'Heists: +4 points on your chance and 8% more money, until you have pulled one off'],
    'crime' => ['name' => 'A door left open', 'does' => ['crime_success' => 3, 'crime_pay' => 5], 'hours' => 10, 'until' => '', 'says' => 'Crimes: +3 points on your chance and 5% more money'],
    'mug' => ['name' => 'Who carries what', 'does' => ['mug_pay' => 12], 'hours' => 24, 'until' => '', 'says' => 'Muggings pay 12% more'],
];
const MCC_CLUB_VISITS = 3;                 // clubs that a visitor can do something in, in a day
const MCC_CLUB_CHEER = 8;                  // the most that visitors add to a night
const MCC_CLUB_NOTE = 140;
/** What a visitor can do. will is percent of their bar; cost is in tenths of the visitor's own unit, and leaves the game. */
const MCC_CLUB_TURNS = [
    'dance' => ['name' => 'Dance', 'points' => 1, 'will' => 4, 'cost' => 0, 'line' => 'Your will comes back a little'],
    'sing' => ['name' => 'Get up and sing', 'points' => 3, 'will' => 6, 'cost' => 0, 'line' => 'Even odds. They may throw things'],
    'round' => ['name' => 'Stand a round', 'points' => 3, 'will' => 10, 'cost' => 12, 'line' => 'The room will know your name'],
];
const MCC_CLUB_RIVAL = ['name' => 'The Second Wife', 'owner' => 'Cosima Thrale'];
const MCC_CLUB_PLACES = ['The Drowned Bell', 'Number Eleven', 'The Paper Lantern', 'Cafe Nil', 'The Left Shoe', 'Mother Cardiff\'s', 'The Gilded Drain', 'Tuppence', 'The Wet Cat', 'The Eighth Stool', 'Solomon\'s', 'The Understudy', 'The Last Button', 'The Palace of Varnish', 'Under the Bank', 'The Bent Spoon'];
/** What can be done to the rival once a week: chance, cost in tenths of a unit, points off her week, and what it does if it goes wrong. */
const MCC_CLUB_STRIKES = [
    'cook' => ['name' => 'Hire her cook for a week', 'chance' => 74, 'cost' => 18, 'dent' => 22, 'win' => 'He cooks for your staff. They have asked if he can stay. Across town they are eating toast.', 'lose' => 'He took your money and went to the seaside. She paid for his ticket.'],
    'swans' => ['name' => 'Four swans, in at the kitchen door', 'chance' => 52, 'cost' => 9, 'dent' => 38, 'win' => 'There is a photograph. She is on a table. The swans are not at all sorry.', 'lose' => 'She has put bow ties on them. People are asking for a table near the swans.'],
    'word' => ['name' => 'Tell the paper where she waters it', 'chance' => 63, 'cost' => 4, 'dent' => 28, 'win' => 'Half a column, with a diagram of the pump.', 'lose' => 'The paper asked her for a comment. She gave them one about you, and it was funnier.'],
];
const MCC_CLUB_SIGNS = [
    'style' => ['tube' => 'Glass tube', 'bulbs' => 'Bulbs', 'cut' => 'Cut tin', 'hand' => 'By hand'], 'colour' => ['#F2555A' => 'Red', '#F5B73B' => 'Amber', '#5FD0A4' => 'Green', '#6DB9F2' => 'Blue', '#EE86C2' => 'Pink', '#F4EFE0' => 'White'],
    'frame' => ['none' => 'No frame', 'box' => 'Box', 'arch' => 'Arch', 'arrow' => 'Arrow', 'rays' => 'Sunrise'],
    'motif' => ['none' => 'Nothing', 'glass' => 'Glass', 'moon' => 'Moon', 'note' => 'Note', 'cat' => 'Cat', 'shoe' => 'Horseshoe', 'rose' => 'Rose', 'fish' => 'Fish', 'eye' => 'Eye', 'key' => 'Key'],
];

/** The people of engine/club/cast.php, with names on their columns: 'acts', 'staff' and 'stars'. */
function club_cast(): array
{
    return once('club_cast', function (): array {
        $c = require dirname(__DIR__) . '/club/cast.php';
        $as = fn (array $rows, array $names): array => array_map(fn (array $r): array => array_combine($names, $r), $rows);
        return ['acts' => $as($c['acts'], ['name', 'figure', 'temper', 'likes', 'hates', 'base', 'foe', 'line']), 'staff' => $as($c['staff'], ['name', 'post', 'skill', 'wage', 'quirk', 'line', 'secret']), 'stars' => $as($c['stars'], ['name', 'trade', 'wants', 'line'])];
    });
}

/** Old Fitch comes with the building and fills every post that nobody has. */
function club_staff(array $c, string $post): array
{
    return (club_cast()['staff'][$c['staff'][$post] ?? ''] ?? ['name' => 'Old Fitch', 'post' => $post, 'skill' => 0, 'wage' => 0, 'quirk' => '', 'line' => 'Came with the building.', 'secret' => '']);
}

/** A number of tenths of a unit in money, at a level. */
function club_money(int $level, float $tenths): int
{
    $m = phone_day(max(1, min(MCC_CLUB_LEVEL_CAP, $level))) * $tenths / 1000;
    return (int)round($m / 5) * 5;
}

/** A number that is the same for everybody and different every day: 0 up to, but not, $below. */
function club_dice(string $what, int $below): int
{
    return hexdec(substr(hash('sha256', 'club|' . $what), 0, 8)) % $below;
}

const MCC_CLUB_JSON = ['sign', 'plan', 'staff', 'loyal', 'stock', 'recent', 'echoes', 'plot'];

/** A club as its row, with the lists read, or null. $lock holds it: lock the owner's row in users first. */
function club_of(int $userid, bool $lock = false): ?array
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_clubs` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    return $c === null ? null : club_read($c);
}

function club_read(array $c): array
{
    foreach (MCC_CLUB_JSON as $k) {
        $c[$k] = json_decode((string)$c[$k], true) ?: [];
    }
    foreach (['userid', 'city', 'tier', 'standing', 'till', 'grudge', 'lead_until', 'cooled_at', 'critic_at', 'dark', 'cat', 'nights', 'best', 'plaques', 'opened'] as $k) {
        $c[$k] = (int)$c[$k];
    }
    $c['plan'] += ['theme' => '', 'door' => 'coats', 'price' => 'fair', 'pour' => 'rail', 'treat' => '', 'orders' => 'careful'];
    $c['stock'] += ['rail' => 0, 'own' => [], 'fine' => []];
    return $c;
}

/** Write some columns of a club back. The row must be held. */
function club_save(array $c, array $columns): void
{
    global $db;
    $v = [];
    foreach ($columns as $k) {
        $v[] = in_array($k, MCC_CLUB_JSON, true) ? json_encode($c[$k], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) : $c[$k];
    }
    $db->exec('UPDATE `v4_clubs` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", $columns)) . ' WHERE `userid` = ?', [...$v, $c['userid']]);
}

/** The rooms of a club: [kind => ['level', 'room' => 0 if it is boxed up, 'works' => the level it works at]]. */
function club_rooms(int $userid, int $tier): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `kind`, `level`, `room` FROM `v4_club_rooms` WHERE `userid` = ? ORDER BY `room`', [$userid]) as $r) {
        if (isset(MCC_CLUB_ROOMS[$r['kind']])) {
            $room = (int)$r['room'];
            $out[$r['kind']] = ['level' => (int)$r['level'], 'room' => $room, 'works' => club_fits($r['kind'], $room, $tier) === null ? (int)$r['level'] : 0];
        }
    }
    return $out;
}

/** Rooms are numbered from the cellar up, two to a floor. Null if a kind can go in one, or why not. */
function club_fits(string $kind, int $room, int $tier): ?string
{
    $rooms = MCC_CLUB_TIERS[$tier]['rooms'];
    if ($room < 1 || $room > $rooms) {
        return 'There is no such room in this building.';
    }
    return match (MCC_CLUB_ROOMS[$kind]['where']) {
        'cellar' => $room <= 2 ? null : 'A wine cellar goes in the cellar.',
        'top' => $room > $rooms - 2 ? null : 'A roof terrace goes on the top floor.',
        default => null,
    };
}

/** What the rooms add up to: cap, buzz, spend, draw, deal, act, door, star, critic, hold, save, cool, away, and the pairs that are working. */
function club_effects(array $rooms): array
{
    $l = fn (string $k): int => $rooms[$k]['works'] ?? 0;
    $e = ['cap' => 10 * $l('floor') + 8 * $l('roof'), 'buzz' => 0, 'spend' => 8 * $l('bar') + 6 * $l('kitchen'), 'draw' => 2 * $l('stage'), 'deal' => $l('booth') ? 32 + 12 * $l('booth') : 0, 'act' => 5 * $l('dress'),
        'door' => 5 * $l('cloak'), 'star' => 4 * $l('cloak'), 'critic' => 5 * $l('kitchen'), 'hold' => MCC_CLUB_HOLDS[0] + MCC_CLUB_HOLDS[1] * $l('cellar'), 'save' => $l('cellar'), 'cool' => $l('office'), 'away' => 5 * $l('office'),
        'loud' => 2 * $l('floor'), 'soft' => 2 * $l('roof'), 'pairs' => []];
    foreach (MCC_CLUB_PAIRS as [$a, $b, $why, $what, $n]) {
        if ($l($a) && $l($b) && intdiv($rooms[$a]['room'] - 1, 2) === intdiv($rooms[$b]['room'] - 1, 2)) {
            $e[$what] += $n;
            $e['pairs'][] = [$a, $b, $why];
        }
    }
    return $e;
}

/**
 * What a city wants on a day: ['want', 'also', 'sick'] and the words that say so. The same for every club in it.
 * What it wants and what it wants as well always go together in one of the themes.
 */
function club_mood(int $city, string $day): array
{
    static $says = [
        'loud' => ['The foundry let out early. Boots on the pavement, and nobody is going home.', 'Somebody won something. They are shouting it from tram to tram.', 'It has been a week of whispers, and people have had enough of them.', 'The gulls are out-shouted. It is that sort of evening.'],
        'quiet' => ['It has rained since noon, and people are walking close to the walls.', 'There was a funeral with a great many cars. Hats are still being held in hands.', 'Half of the city has a headache, and the other half gave it to them.', 'Snow on the wind. People are speaking low, as if it might hear.'],
        'rich' => ['There is a ship in with a ballroom on it, and the ballroom has been let out.', 'The bank paid its dividend. You can hear the good shoes.', 'The opera has closed for a week with the tickets already paid for. All that velvet, and nowhere to sit.', 'Three taxis in a row, and nobody counting the change.'],
        'cheap' => ['It is two days to payday, and everybody is walking.', 'The mill is on short time. They still want to go out. They want it to be possible.', 'The pawnshop has had to put up a rope for the queue.', 'Somebody has written the price of bread on the town hall, in letters four feet high.'],
        'strange' => ['There is a green light over the river that no paper will explain.', 'All the clocks in the arcade stopped at nine, and nobody has touched them.', 'A circus has gone bankrupt at the station. They are not all accounted for.', 'The fortune-teller has shut up shop and left town. She would not say why.'],
    ];
    static $sick = [
        'loud' => 'There was a brass band under the windows until three. People wince at a door.', 'quiet' => 'It has been so dull that they have started going to lectures.', 'rich' => 'There has been a speech about tightening belts, by a man in braces made of silk. Top hats are being knocked off.',
        'cheap' => 'They have had soup, and soup, and soup.', 'strange' => 'A mesmerist took forty people for their savings last night. Nobody wants to be surprised.',
    ];
    static $plain = ['loud' => 'something loud', 'quiet' => 'something quiet', 'rich' => 'something grand', 'cheap' => 'something that they can afford', 'strange' => 'something odd'];
    $themes = array_values(array_filter(MCC_CLUB_THEMES, fn (array $t): bool => $t['tags'] !== []));
    $n = fn (string $what, int $below): int => club_dice("{$what}|{$city}|{$day}", $below);
    [$a, $b] = $themes[$n('mood', count($themes))]['tags'];
    [$want, $also] = $n('first', 2) ? [$a, $b] : [$b, $a];
    $rest = array_values(array_diff(MCC_CLUB_TAGS, [$want, $also]));
    $no = $rest[$n('sick', 3)];
    return ['want' => $want, 'also' => $also, 'sick' => $no, 'says' => $says[$want][$n('says', 4)], 'and' => $sick[$no], 'plain' => "They want {$plain[$want]}, and {$plain[$also]} would do. Not {$plain[$no]}."];
}

function club_standing(int $n): string
{
    $out = '';
    foreach (MCC_CLUB_STANDINGS as $from => $name) {
        $out = $n >= $from ? $name : $out;
    }
    return $out;
}

/** 0 for unknown up to 4 for a household name. */
function club_stage(int $fame): int
{
    return count(array_filter(array_keys(MCC_CLUB_STAGES), fn (int $from): bool => $fame >= $from)) - 1;
}

function club_stage_name(int $stage): string
{
    return array_values(MCC_CLUB_STAGES)[$stage];
}

/** Every act as it stands: the cast, with 'fame', 'up' since Monday, 'stage', 'away' until, 'made_by', and what they think of $userid: 'bond', 'nights', 'last'. One query. */
function club_acts(int $userid = 0, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $rows = array_column($db->all('SELECT `a`.*, `m`.`bond`, `m`.`nights`, `m`.`last` FROM `v4_acts` AS `a` LEFT JOIN `v4_club_acts` AS `m` ON `m`.`act` = `a`.`act` AND `m`.`userid` = ?', [$userid]), null, 'act');
    $out = [];
    foreach (club_cast()['acts'] as $key => $a) {
        $r = $rows[$key] ?? null;
        $fame = $r === null ? $a['base'] : (int)$r['fame'];
        $out[$key] = $a + ['key' => $key, 'fame' => $fame, 'up' => $r !== null && $r['week'] === turf_week($now) ? $fame - (int)$r['was'] : 0, 'stage' => club_stage($fame), 'away' => $r !== null && (int)$r['away_until'] > $now ? (int)$r['away_until'] : 0,
            'made_by' => (int)($r['made_by'] ?? 0), 'rounds' => (int)($r['rounds'] ?? 0), 'bond' => (int)($r['bond'] ?? 0), 'nights' => (int)($r['nights'] ?? 0), 'last' => (string)($r['last'] ?? '')];
    }
    return $out;
}

/** What an act asks for a night, in tenths of a unit. Friends pay less. */
function club_fee(array $a): int
{
    return (int)max(4, round((6 + $a['fame'] * 0.062) * ($a['temper'] === 'sharp' ? 1.15 : 1) * (100 - max(0, min(30, $a['bond']))) / 100));
}

/** Whether an act can be booked by a club in a city this half-week: null, or why not. Eight are in each city at a time; those who like you come from anywhere. */
function club_act_no(array $a, array $c, string $day): ?string
{
    if ($a['away'] > strtotime($day)) {
        return $a['stage'] >= 3 ? 'On tour until ' . date('j M', $a['away']) : 'Away until ' . date('j M', $a['away']);
    }
    if ($a['bond'] <= -15) {
        return 'Will not set foot in the place';
    }
    if ($a['fame'] > 230 + $c['standing'] + 6 * max(0, $a['bond'])) {
        return 'Too well known to play for you yet';
    }
    return $a['bond'] >= 15 || club_in_town($a['key'], $c['city'], $day) ? null : 'Not in ' . city_name($c['city']) . ' this week';
}

function club_in_town(string $act, int $city, string $day): bool
{
    $keys = array_keys(club_cast()['acts']);
    $turn = intdiv((int)strtotime($day . ' 12:00:00 UTC'), 86400 * 4);
    usort($keys, fn (string $a, string $b): int => club_dice("tour|{$a}|{$city}|{$turn}", 1 << 30) <=> club_dice("tour|{$b}|{$city}|{$turn}", 1 << 30));
    return in_array($act, array_slice($keys, 0, 8), true);
}

/** Who can be hired for a post this week: three of the five, always with somebody cheap among them. */
function club_for_hire(int $userid, string $post, ?string $week = null): array
{
    $week ??= turf_week();
    $all = array_filter(club_cast()['staff'], fn (array $s): bool => $s['post'] === $post);
    $keys = array_keys($all);
    usort($keys, fn (string $a, string $b): int => club_dice("hire|{$a}|{$userid}|{$week}", 1 << 30) <=> club_dice("hire|{$b}|{$userid}|{$week}", 1 << 30));
    $out = array_slice($keys, 0, 3);
    if (!array_filter($out, fn (string $k): bool => $all[$k]['skill'] === 1)) {
        $out[2] = current(array_filter($keys, fn (string $k): bool => $all[$k]['skill'] === 1));
    }
    return $out;
}

function club_stock_count(array $c): int
{
    return (int)$c['stock']['rail'] + array_sum(array_column($c['stock']['own'], 'n')) + array_sum($c['stock']['fine']);
}

/**
 * One piece of business. Any nights that are due are run first and stand whatever happens next. Then the owner's row
 * is held, and the club's, so what is sent from several devices is done in turn. $work($owner, $club, $now) returns
 * what happened as an array, or a sentence saying why not, in which case nothing has changed.
 */
function club_do(int $userid, callable $work, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    club_settle($userid, $now);
    $out = 'You have no club.';
    $db->attempt(function () use ($db, $userid, $work, $now, &$out): bool {
        $u = club_owner($userid);
        $c = club_of($userid, true);
        if ($u === null || $c === null) {
            return false;
        }
        $out = $work($u, $c, $now);
        return is_array($out);
    });
    club_after(is_array($out));
    return $out;
}

/** The owner's row, held. */
function club_owner(int $userid): ?array
{
    global $db;
    return $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `u`.`money`, `u`.`gang`, `s`.`strength` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
}

/** Things to do once the club's own changes are safely in (heat may start a chase; a phone may ring). club_after(true) does them, club_after(false) forgets them. */
function club_later(callable $what): void
{
    $GLOBALS['mcc_club_later'][] = $what;
}

function club_after(bool $do): void
{
    $all = $GLOBALS['mcc_club_later'] ?? [];
    $GLOBALS['mcc_club_later'] = [];
    foreach ($do ? $all : [] as $what) {
        $what();
    }
}

/** Pay for something out of the till first, and out of the owner's pocket for the rest. False, and nothing has changed, if both together are short. */
function club_pay(array &$c, int $amount): bool
{
    $from = min($c['till'], $amount);
    if ($amount > $from && !wallet_take($c['userid'], 'money', $amount - $from)) {
        return false;
    }
    $c['till'] -= $from;
    club_save($c, ['till']);
    return true;
}

// ---- opening it, and the building

/** A name as it will be shown: one line, single spaces. */
function club_name(string $typed): string
{
    return trim((string)preg_replace('/[\x00-\x20\x7f-\xa0]+/', ' ', $typed));
}

/** What two names have to differ in: letters and figures, whatever is put between them. */
function club_name_key(string $name): string
{
    return strtolower((string)preg_replace('/[^A-Za-z0-9\xC0-\xFF]+/', '', $name));
}

function club_name_wrong(string $name, int $userid): ?string
{
    global $db;
    $key = club_name_key($name);
    if (strlen($name) > MCC_CLUB_NAME[1] || strlen($key) < MCC_CLUB_NAME[0]) {
        return 'The sign writer can do ' . MCC_CLUB_NAME[0] . ' to ' . MCC_CLUB_NAME[1] . ' letters.';
    }
    if (in_array($key, array_map('club_name_key', [...MCC_CLUB_PLACES, MCC_CLUB_RIVAL['name']]), true) || $db->value('SELECT 1 FROM `v4_clubs` WHERE `name_key` = ? AND `userid` <> ?', [$key, $userid]) !== null) {
        return 'There is a place of that name already.';
    }
    return null;
}

/** A sign from what was sent, with anything unknown put right. 'dead' is the letter that does not light, counted from 1; 0 for none. */
function club_sign_from(array $given, string $name): array
{
    $out = [];
    foreach (MCC_CLUB_SIGNS as $what => $choices) {
        $v = $given[$what] ?? '';
        $out[$what] = is_string($v) && isset($choices[$v]) ? $v : (string)array_key_first($choices);
    }
    $dead = is_numeric($given['dead'] ?? null) ? (int)$given['dead'] : 0;
    return $out + ['dead' => $dead > 0 && $dead <= strlen($name) && $name[$dead - 1] !== ' ' ? $dead : 0];
}

function club_open(int $userid, string $typed, array $sign, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'You have a club already.';
    $db->attempt(function () use ($db, $userid, $typed, $sign, $now, &$out): bool {
        $u = club_owner($userid);
        if ($u === null || club_of($userid) !== null) {
            return false;
        }
        $name = club_name($typed);
        $out = (int)$u['level'] < MCC_CLUB_LEVEL ? 'Nobody will let you a building with a licence before level ' . MCC_CLUB_LEVEL . '.' : club_name_wrong($name, $userid);
        if ($out !== null) {
            return false;
        }
        if (!wallet_take($userid, 'money', MCC_CLUB_TIERS[1]['price'])) {
            $out = 'The keys are ' . money_formatter(MCC_CLUB_TIERS[1]['price']) . ', and you do not have it on you.';
            return false;
        }
        // yesterday is dealt with, so the first night is today's
        if ($db->exec('INSERT IGNORE INTO `v4_clubs` (`userid`, `name`, `name_key`, `sign`, `city`, `loyal`, `stock`, `recent`, `echoes`, `review`, `day`, `opened`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userid, $name, club_name_key($name), json_encode(club_sign_from($sign, $name)), (int)$u['location'], '{}', '{"rail":8,"own":[],"fine":{}}', '[]', '[]', '', date('Y-m-d', $now - 86400), $now]) !== 1) {
            $out = 'There is a place of that name already.';
            return false;
        }
        $db->run('INSERT INTO `v4_club_rooms` (`userid`, `kind`, `room`) VALUES (?, ?, 3), (?, ?, 4)', [$userid, 'bar', $userid, 'stage']);
        $out = ['money' => -MCC_CLUB_TIERS[1]['price'], 'name' => $name, 'city' => (int)$u['location']];
        return true;
    });
    if (is_array($out)) {
        wire_post('money', $userid, "has opened a nightclub, {$out['name']}", $out['city']);
    }
    return $out;
}

/** A new name, or a new sign for the old one. The sign writer charges for either. */
function club_resign(int $userid, string $typed, array $sign, ?int $now = null): array|string
{
    global $db;
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $typed, $sign): array|string {
        $name = club_name($typed);
        $new = club_sign_from($sign, $name);
        if ($name === $c['name'] && $new == $c['sign']) {
            return 'That is what it says now.';
        }
        if (($why = club_name_wrong($name, $userid)) !== null) {
            return $why;
        }
        $cost = club_money((int)$u['level'], $name === $c['name'] ? 4 : 20);
        if (!club_pay($c, $cost)) {
            return 'The sign writer wants ' . money_formatter($cost) . '.';
        }
        if ($name !== $c['name'] && $db->exec('UPDATE IGNORE `v4_clubs` SET `name` = ?, `name_key` = ? WHERE `userid` = ?', [$name, club_name_key($name), $userid]) !== 1) {
            return 'There is a place of that name already.';
        }
        $c['sign'] = $new;
        club_save($c, ['sign']);
        return ['money' => -$cost];
    }, $now);
}

/** Fit a room, or bring one out of store, or move one. A room that is in the way swaps places. */
function club_fit(int $userid, string $kind, int $room, ?int $now = null): array|string
{
    global $db;
    if (!isset(MCC_CLUB_ROOMS[$kind])) {
        return 'No builder has heard of that.';
    }
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $kind, $room): array|string {
        if (($why = club_fits($kind, $room, $c['tier'])) !== null) {
            return $why;
        }
        $rooms = club_rooms($userid, $c['tier']);
        $there = null;
        foreach ($rooms as $k => $r) {
            $there = $r['room'] === $room ? $k : $there;
        }
        if ($there === $kind) {
            return 'It is there already.';
        }
        $mine = $rooms[$kind] ?? null;
        $cost = $mine === null ? MCC_CLUB_ROOM_PRICE[1] : 0;
        if ($there !== null) {
            $to = $mine['room'] ?? 0;
            if ($to > 0 && ($why = club_fits($there, $to, $c['tier'])) !== null) {
                return $why;
            }
            if ($to === 0 && in_array($there, ['bar', 'stage'], true)) {
                return 'A club needs its ' . strtolower(MCC_CLUB_ROOMS[$there]['name']) . '. Move that somewhere else first.';
            }
        }
        if ($cost > 0 && !club_pay($c, $cost)) {
            return 'The builders want ' . money_formatter($cost) . '.';
        }
        if ($there !== null) {
            $db->exec('UPDATE `v4_club_rooms` SET `room` = NULL WHERE `userid` = ? AND `kind` = ?', [$userid, $there]);
        }
        $db->run('INSERT INTO `v4_club_rooms` (`userid`, `kind`, `room`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `room` = VALUES(`room`)', [$userid, $kind, $room]);
        if ($there !== null && ($mine['room'] ?? 0) > 0) {
            $db->exec('UPDATE `v4_club_rooms` SET `room` = ? WHERE `userid` = ? AND `kind` = ?', [$mine['room'], $userid, $there]);
        }
        return ['money' => -$cost, 'new' => $mine === null, 'out' => $there !== null && ($mine['room'] ?? 0) === 0 ? $there : ''];
    }, $now);
}

function club_better(int $userid, string $kind, int $from, ?int $now = null): array|string
{
    global $db;
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $kind, $from): array|string {
        $r = club_rooms($userid, $c['tier'])[$kind] ?? null;
        if ($r === null || $r['level'] !== $from) {
            return 'That has been done already.';
        }
        $cost = MCC_CLUB_ROOM_PRICE[$from + 1] ?? null;
        if ($cost === null) {
            return 'It is as good as it gets.';
        }
        if ($from + 1 > $c['tier']) {
            return 'This building will not take anything better. ' . MCC_CLUB_TIERS[$c['tier'] + 1]['name'] . ' would.';
        }
        if (!club_pay($c, $cost)) {
            return 'The builders want ' . money_formatter($cost) . '.';
        }
        $db->exec('UPDATE `v4_club_rooms` SET `level` = `level` + 1 WHERE `userid` = ? AND `kind` = ?', [$userid, $kind]);
        return ['money' => -$cost, 'level' => $from + 1];
    }, $now);
}

function club_bigger(int $userid, int $from, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($from): array|string {
        $t = MCC_CLUB_TIERS[$c['tier'] + 1] ?? null;
        if ($c['tier'] !== $from || $t === null) {
            return 'The builders have been already.';
        }
        if ($c['standing'] < $t['standing']) {
            return 'The bank wants a better name behind it: a standing of ' . $t['standing'] . '. Yours is ' . $c['standing'] . '.';
        }
        if (!club_pay($c, $t['price'])) {
            return 'That is ' . money_formatter($t['price']) . '.';
        }
        $c['tier']++;
        club_save($c, ['tier']);
        return ['money' => -$t['price'], 'name' => $t['name']];
    }, $now);
}

/** What moving to another city costs, and the percent of the standing that comes along. */
const MCC_CLUB_MOVE = [150, 75];

function club_move(int $userid, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now): array|string {
        if ((int)$u['location'] === $c['city']) {
            return 'It is in this city now. Go to the one that you want it in.';
        }
        if ((club_tonight($c['userid'], date('Y-m-d', $now))['state'] ?? '') === 'open') {
            return 'There are people in it. Close up first.';
        }
        $cost = club_money((int)$u['level'], MCC_CLUB_MOVE[0]);
        if (!club_pay($c, $cost)) {
            return 'The carters want ' . money_formatter($cost) . '.';
        }
        $c['city'] = (int)$u['location'];
        $c['standing'] = intdiv($c['standing'] * MCC_CLUB_MOVE[1], 100);
        $c['act'] = '';
        club_save($c, ['city', 'standing', 'act']);
        return ['money' => -$cost];
    }, $now);
}

// ---- running it

/** The standing plan. Anything that is not on the list stays as it was. */
function club_plan(int $userid, array $given, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($given): array {
        $lists = ['theme' => MCC_CLUB_THEMES, 'door' => MCC_CLUB_DOORS, 'price' => MCC_CLUB_PRICES, 'pour' => MCC_CLUB_POURS, 'treat' => ['' => 1] + MCC_CLUB_TREATS, 'orders' => ['careful' => 1, 'bold' => 1]];
        foreach ($lists as $k => $list) {
            if (is_string($given[$k] ?? null) && isset($list[$given[$k]])) {
                $c['plan'][$k] = $given[$k];
            }
        }
        club_save($c, ['plan']);
        return [];
    }, $now);
}

/** Book an act from tonight, every night until told otherwise; '' for nobody. */
function club_book(int $userid, string $act, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($act): array|string {
        $day = date('Y-m-d', $now);
        if ($act !== '') {
            $a = club_acts($c['userid'], $now)[$act] ?? null;
            if ($a === null) {
                return 'Nobody has heard of them.';
            }
            if (($why = club_act_no($a, $c, $day)) !== null) {
                return $a['name'] . ': ' . lcfirst($why) . '.';
            }
        }
        $c['act'] = $act;
        club_save($c, ['act']);
        return ['act' => $act];
    }, $now);
}

/** Two nights' wages in advance. Whoever had the post leaves without a word, and will remember it. */
function club_hire(int $userid, string $who, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($who): array|string {
        $s = club_cast()['staff'][$who] ?? null;
        if ($s === null || in_array($who, $c['staff'], true)) {
            return 'They are working for you already.';
        }
        if (!in_array($who, club_for_hire($c['userid'], $s['post'], turf_week($now)), true)) {
            return "{$s['name']} is not looking for work this week.";
        }
        $cost = club_money((int)$u['level'], 2 * $s['wage']);
        if (!club_pay($c, $cost)) {
            return "{$s['name']} wants " . money_formatter($cost) . ' in advance.';
        }
        $c['staff'][$s['post']] = $who;
        club_save($c, ['staff']);
        return ['money' => -$cost, 'name' => $s['name']];
    }, $now);
}

function club_fire(int $userid, string $who, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($who): array|string {
        $post = array_search($who, $c['staff'], true);
        if ($post === false) {
            return 'They do not work for you.';
        }
        unset($c['staff'][$post]);
        club_save($c, ['staff']);
        return ['name' => club_cast()['staff'][$who]['name']];
    }, $now);
}

function club_buy_cases(int $userid, int $n, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($n): array|string {
        $room = club_effects(club_rooms($c['userid'], $c['tier']))['hold'] - club_stock_count($c);
        if ($n < 1 || $n > 50) {
            return 'Say how many.';
        }
        if ($n > $room) {
            return $room > 0 ? "There is room for {$room} more." : 'There is no room for another bottle.';
        }
        $cost = club_money((int)$u['level'], $n * MCC_CLUB_CASE);
        if (!club_pay($c, $cost)) {
            return 'That is ' . money_formatter($cost) . '.';
        }
        $c['stock']['rail'] += $n;
        club_save($c, ['stock']);
        return ['money' => -$cost, 'n' => $n];
    }, $now);
}

/** Bring a bottled load from the owner's still in through the yard. It makes MCC_CLUB_LOAD cases, and is off the still's books. */
function club_bring_load(int $userid, int $barrel, ?int $now = null): array|string
{
    global $db;
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $barrel): array|string {
        if ((int)$u['location'] !== $c['city']) {
            return 'You are carrying it, and the club is in ' . city_name($c['city']) . '.';
        }
        if (club_stock_count($c) + MCC_CLUB_LOAD > club_effects(club_rooms($userid, $c['tier']))['hold']) {
            return 'There is no room for it down there.';
        }
        $b = $db->row("SELECT * FROM `v4_barrels` WHERE `id` = ? AND `userid` = ? AND `state` = 'bottled' FOR UPDATE", [$barrel, $userid]);
        if ($b === null) {
            return 'You are not carrying that.';
        }
        $db->exec("UPDATE `v4_barrels` SET `state` = 'sold', `done_at` = ?, `city` = 0 WHERE `id` = ?", [$now, $barrel]);
        $c['stock']['own'][] = ['l' => still_label($b), 'g' => (int)$b['grade'], 'n' => MCC_CLUB_LOAD];
        usort($c['stock']['own'], fn (array $a, array $b): int => $b['g'] <=> $a['g']);
        club_save($c, ['stock']);
        return ['label' => still_label($b), 'grade' => (int)$b['grade']];
    }, $now);
}

/** Bring goods that the owner is carrying from the trading post. */
function club_bring_goods(int $userid, string $good, int $n, ?int $now = null): array|string
{
    global $db;
    if (!isset(MCC_CLUB_TREATS[$good]) || $n < 1 || $n > 60) {
        return 'Say what, and how many.';
    }
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $good, $n): array|string {
        if ((int)$u['location'] !== $c['city']) {
            return 'You are carrying it, and the club is in ' . city_name($c['city']) . '.';
        }
        if (club_stock_count($c) + $n > club_effects(club_rooms($userid, $c['tier']))['hold']) {
            return 'There is no room for all of that down there.';
        }
        // what was paid for the rest of them stays with the rest
        if ($db->exec('UPDATE `v3_trade_cargo` SET `paid` = `paid` - FLOOR(`paid` * ? / `qty`), `qty` = `qty` - ? WHERE `userid` = ? AND `good` = ? AND `qty` >= ?', [$n, $n, $userid, $good, $n]) !== 1) {
            return 'You are not carrying that many.';
        }
        $c['stock']['fine'][$good] = ($c['stock']['fine'][$good] ?? 0) + $n;
        club_save($c, ['stock']);
        return ['n' => $n];
    }, $now);
}

/** Put the till in the owner's pocket, or some of the pocket in the till so that the club can pay its way while they are gone. */
function club_till(int $userid, int $amount, bool $in, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($amount, $in): array|string {
        if (!$in) {
            $got = $amount > 0 ? min($amount, $c['till']) : $c['till'];
            if ($got < 1) {
                return 'There is a button in it, and a tram ticket.';
            }
            $c['till'] -= $got;
            club_save($c, ['till']);
            wallet_give($c['userid'], 'money', $got);
            return ['money' => $got];
        }
        $most = club_money((int)$u['level'], 10 * MCC_CLUB_FLOAT);
        if ($amount < 1 || $c['till'] + $amount > $most) {
            return 'You can keep up to ' . money_formatter($most) . ' in it as a float. More than that belongs in a bank.';
        }
        if (!wallet_take($c['userid'], 'money', $amount)) {
            return 'You do not have that much on you.';
        }
        $c['till'] += $amount;
        club_save($c, ['till']);
        return ['money' => -$amount];
    }, $now);
}

/** Lamps off, or on again. A dark club has no nights, pays nothing and loses nothing. */
function club_dark(int $userid, bool $dark, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($dark): array {
        $c['dark'] = $dark ? 1 : 0;
        club_save($c, ['dark']);
        return ['dark' => $dark];
    }, $now);
}

/** Put the takings through the books: the owner looks a little more like somebody with a business. */
function club_cool(int $userid, ?int $now = null): array|string
{
    global $db;
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $userid): array|string {
        $office = club_effects(club_rooms($userid, $c['tier']))['cool'];
        if ($office < 1) {
            return 'It takes an office, and a clock with something behind it.';
        }
        if ($c['cooled_at'] > $now - MCC_CLUB_COOL_WAIT) {
            return 'One set of books a day. Any more would look like work.';
        }
        if (heat_facts($userid)['points'] < 1) {
            return 'Nobody is looking at you. Keep your money.';
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_club_nights` WHERE `userid` = ? AND `state` = 'done' AND `guests` >= 30 AND `day` >= ?", [$userid, date('Y-m-d', $now - 2 * 86400)]) < 1) {
            return 'There has to have been a night, lately, for the money to have come from.';
        }
        $cost = club_money((int)$u['level'], MCC_CLUB_COOL_COST);
        if (!club_pay($c, $cost)) {
            return 'The tax on it is ' . money_formatter($cost) . '.';
        }
        $c['cooled_at'] = $now;
        club_save($c, ['cooled_at']);
        $off = MCC_CLUB_COOL[$office];
        club_later(fn () => heat_cool($userid, $off));
        return ['money' => -$cost, 'off' => $off];
    }, $now);
}

/** Do something to the rival house, once a week. */
function club_strike(int $userid, string $how, ?int $now = null): array|string
{
    global $db;
    $s = MCC_CLUB_STRIKES[$how] ?? null;
    if ($s === null) {
        return 'Even Fitch thinks that is a bad idea.';
    }
    return club_do($userid, function (array $u, array $c, int $now) use ($db, $s): array|string {
        $week = turf_week($now);
        if ($c['hit_week'] === $week) {
            return 'Once a week. She has to have time to be furious.';
        }
        $cost = club_money((int)$u['level'], $s['cost']);
        if (!club_pay($c, $cost)) {
            return 'It would cost ' . money_formatter($cost) . '.';
        }
        $ok = random_int(1, 100) <= $s['chance'];
        $c['hit_week'] = $week;
        $c['grudge'] = min(100, $c['grudge'] + ($ok ? 14 : 6));
        $c['standing'] = max(0, min(1000, $c['standing'] + ($ok ? 2 : -4)));
        club_save($c, ['hit_week', 'grudge', 'standing']);
        if ($ok) {
            $db->run('INSERT INTO `v4_club_rival` (`city`, `week`, `dent`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `dent` = LEAST(120, `dent` + VALUES(`dent`))', [$c['city'], $week, $s['dent']]);
        }
        return ['money' => -$cost, 'ok' => $ok, 'text' => $ok ? $s['win'] : $s['lose']];
    }, $now);
}

// ---- leads

/** Give a club's owner a tip: 'heist', 'crime' or 'mug'. A new one takes the place of the last. */
function club_lead_give(int $userid, string $kind, string $text, ?int $now = null): void
{
    global $db;
    $db->exec('UPDATE `v4_clubs` SET `lead` = ?, `lead_until` = ?, `lead_text` = ? WHERE `userid` = ?', [$kind, ($now ?? time()) + MCC_CLUB_LEADS[$kind]['hours'] * 3600, substr($text, 0, 255), $userid]);
    unset($GLOBALS['mcc_club_lead'][$userid]);
}

/** What a tip is worth to whatever is being paid out. One query, kept, and only for the kinds that a tip can be about. */
function club_bonus(int $userid, string $kind): int
{
    global $db;
    if (!in_array($kind, ['heist_success', 'heist_pay', 'crime_success', 'crime_pay', 'mug_pay'], true)) {
        return 0;
    }
    $GLOBALS['mcc_club_lead'][$userid] ??= $db->row('SELECT `lead`, `lead_until` FROM `v4_clubs` WHERE `userid` = ?', [$userid]) ?? ['lead' => '', 'lead_until' => 0];
    $l = $GLOBALS['mcc_club_lead'][$userid];
    return (int)$l['lead_until'] > time() ? MCC_CLUB_LEADS[$l['lead']]['does'][$kind] ?? 0 : 0;
}

/** A tip about a job is used up by a job. And whoever takes the daily reward has the nights that they missed run and told, without going to look. */
function club_counted(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    if ($stat === 'heists') {
        $db->exec("UPDATE `v4_clubs` SET `lead_until` = 0 WHERE `userid` = ? AND `lead` = 'heist'", [$userid]);
        unset($GLOBALS['mcc_club_lead'][$userid]);
    } elseif ($stat === 'daily') {
        register_shutdown_function(fn () => club_settle($userid));       // once the reward is safely in
    }
}

// ---- other people

/** Do one thing in somebody's club, once a day, and leave a line with it if there is one. */
function club_visit(int $visitor, int $owner, string $turn, string $note, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $t = MCC_CLUB_TURNS[$turn] ?? null;
    if ($t === null) {
        return 'They do not do that here.';
    }
    if ($visitor === $owner) {
        return 'It is your own floor. You may sweep it.';
    }
    $note = substr(trim((string)preg_replace('/[\x00-\x20\x7f-\xa0]+/', ' ', $note)), 0, MCC_CLUB_NOTE);
    $out = 'There is no such place.';
    $db->attempt(function () use ($db, $visitor, $owner, $turn, $t, $note, $now, &$out): bool {
        $me = $db->row('SELECT `level`, `username`, `location`, `mailban`, `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$visitor]);
        $c = $db->row('SELECT `city`, `name`, `dark` FROM `v4_clubs` WHERE `userid` = ?', [$owner]);
        if ($me === null || $c === null) {
            return false;
        }
        $day = date('Y-m-d', $now);
        $out = match (true) {
            (int)$c['dark'] === 1 => 'The lamps are off. Try another night.',
            (int)$me['location'] !== (int)$c['city'] => 'It is in ' . city_name((int)$c['city']) . ', and you are not.',
            $note !== '' && (int)$me['mailban'] > 0 => 'You are not allowed to write to people at the moment.',
            $db->value('SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ? LIMIT 1', [$owner, $visitor]) !== null => 'You are not on the list. You are on another list.',
            (int)$db->value('SELECT COUNT(*) FROM `v4_club_guests` WHERE `visitor` = ? AND `day` = ?', [$visitor, $day]) >= MCC_CLUB_VISITS => 'You have been seen in ' . MCC_CLUB_VISITS . ' clubs today. Drink some water.',
            default => null,
        };
        if ($out !== null) {
            return false;
        }
        $cost = club_money((int)$me['level'], $t['cost']);
        $ok = $turn !== 'sing' || random_int(0, 1) === 1;
        if ($db->exec('INSERT IGNORE INTO `v4_club_guests` (`club`, `visitor`, `day`, `turn`, `points`, `note`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$owner, $visitor, $day, $ok ? $turn : 'booed', $ok ? $t['points'] : 0, $note, $now]) !== 1) {
            $out = 'You have had your turn here today.';
            return false;
        }
        if ($cost > 0 && !wallet_take($visitor, 'money', $cost)) {
            $out = 'A round is ' . money_formatter($cost) . ', and you do not have it on you.';
            return false;
        }
        $will = $ok ? (int)ceil((int)$me['maxwill'] * $t['will'] / 100) : 0;
        $db->exec('UPDATE `users` SET `will` = LEAST(`maxwill`, `will` + ?) WHERE `userid` = ? AND `will` < `maxwill`', [$will, $visitor]);
        event_add($owner, "<a href='viewuser.php?u={$visitor}'>" . e($me['username']) . '</a> ' . ['dance' => 'danced at', 'sing' => $ok ? 'got up and sang at' : 'got up, sang, and was helped down again at', 'round' => 'stood the whole room a drink at'][$turn] . ' ' . e($c['name']) . ($note !== '' ? ', and left you a line' : '') . ". <a href='club.php'>Your club</a>");
        $out = ['money' => -$cost, 'ok' => $ok, 'will' => $will, 'name' => (string)$c['name'], 'city' => (int)$c['city']];
        return true;
    });
    if (is_array($out) && $turn === 'round') {
        wire_post('money', $visitor, "stood the whole room a drink at {$out['name']}", $out['city']);
    }
    return $out;
}

/** The owner takes a line off the wall. */
function club_unnote(int $owner, int $id): bool
{
    global $db;
    return $db->exec("UPDATE `v4_club_guests` SET `gone` = 1, `note` = '' WHERE `id` = ? AND `club` = ? AND `gone` = 0 AND `note` <> ''", [$id, $owner]) === 1;
}

/** Who has been in, newest first. */
function club_guests(int $owner, int $limit = 24): array
{
    global $db;
    return $db->all('SELECT `g`.`id`, `g`.`visitor`, `g`.`day`, `g`.`turn`, `g`.`note`, `g`.`at`, `u`.`username` FROM `v4_club_guests` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`visitor` WHERE `g`.`club` = ? ORDER BY `g`.`id` DESC LIMIT ' . $limit, [$owner]);
}

// ---- the chart

/** The points of a house that nobody owns, in a city's week: her week is decided on Monday and shows a day at a time. */
function club_npc_points(string $name, int $city, string $week, int $days, int $dent = 0): int
{
    [$lo, $hi] = $name === MCC_CLUB_RIVAL['name'] ? [290, 410] : [70, 215];
    return max(0, intdiv(($lo + club_dice("week|{$name}|{$city}|{$week}", $hi - $lo + 1)) * min(5, $days), 5) - $dent);
}

/** A city's chart for a week, best first: [['name', 'points', 'userid' => 0 for the others, 'username'], ...]. A club's points are its five best nights. */
function club_chart(int $city, string $week, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $out = array_map(fn (array $r): array => ['name' => (string)$r['name'], 'points' => (int)$r['points'], 'userid' => (int)$r['userid'], 'username' => (string)$r['username']],
        $db->all('SELECT `w`.`userid`, `w`.`points`, `c`.`name`, `u`.`username` FROM `v4_club_weeks` AS `w` INNER JOIN `v4_clubs` AS `c` ON `c`.`userid` = `w`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`week` = ? AND `w`.`city` = ? ORDER BY `w`.`points` DESC, `w`.`userid` LIMIT 12', [$week, $city]));
    $days = $week === turf_week($now) ? (int)date('N', $now) : 7;
    $dent = (int)$db->value('SELECT `dent` FROM `v4_club_rival` WHERE `city` = ? AND `week` = ?', [$city, $week], 0);
    $out[] = ['name' => MCC_CLUB_RIVAL['name'], 'points' => club_npc_points(MCC_CLUB_RIVAL['name'], $city, $week, $days, $dent), 'userid' => 0, 'username' => MCC_CLUB_RIVAL['owner']];
    $at = club_dice("places|{$city}", count(MCC_CLUB_PLACES));
    for ($i = 0; $i < 3; $i++) {
        $name = MCC_CLUB_PLACES[($at + $i * 5) % count(MCC_CLUB_PLACES)];
        $out[] = ['name' => $name, 'points' => club_npc_points($name, $city, $week, $days), 'userid' => 0, 'username' => ''];
    }
    usort($out, fn (array $a, array $b): int => $b['points'] <=> $a['points'] ?: $b['userid'] <=> $a['userid']);
    return $out;
}

/** The last few reviews, for the paper: [['name', 'userid', 'review'], ...]. */
function club_reviews(int $limit = 3): array
{
    global $db;
    return $db->all("SELECT `userid`, `name`, `city`, `critic_at`, `review` FROM `v4_clubs` WHERE `review` <> '' ORDER BY `critic_at` DESC LIMIT " . max(1, min(10, $limit)));
}

bonus_provide('club_bonus', 'A tip from your club', 'club.php');
$GLOBALS['mcc_progress_listeners'][] = 'club_counted';          // as progress_listen()
