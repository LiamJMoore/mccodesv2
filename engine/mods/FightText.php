<?php
declare(strict_types=1);

/**
 * LMCodes: what a fight sounds like. A line for every blow, by what is in the hand and by the moment: a near miss, a coat that
 * takes it, somebody who is nearly done, the last one of all, and now and then the weather. Players read these on attack.php and
 * stance.php; the staff's log keeps the plain wording of fight_line() in FightView.php, and says the same thing.
 *
 * Which line it is comes from the fight's own number and the blow's place in it, so a page reads the same however often it is
 * opened, and no line comes twice in a fight until every one like it has been used.
 *
 * In a line: {A} and {a} are whoever strikes, at the head of a sentence and inside one ("You", "you", or their name); {b} is the
 * other, {b's} what is theirs; {w} the weapon ("your Crowbar"). [take|takes] goes with whoever strikes and <are|is> with the other:
 * first for "you", second for a name. What a player reads must say who did what, so every line names both or could mean only one.
 */

/** What is in the hand: the classes of Arms.php, and bare hands. By kind, by moment. 'down' ends it, 'crit' is a hit for double. */
const MCC_BLOWS = [
    'fists' => [
        'strike' => ['{A} [jab|jabs] {b} twice and [mean|means] the second one', '{A} [hit|hits] {b} square on the chin', '{A} [catch|catches] {b} on the ear', '{A} [put|puts] a short right into {b\'s} ribs', '{A} [open|opens] with the left, and {b} <walk|walks> onto it'],
        'heavy' => ['{A} [bring|brings] one up from the pavement and into {b}', '{A} [throw|throws] all of it at {b}, and most of it lands', '{A} [swing|swings] like a gate, and {b} <are|is> in the way', '{A} [lean|leans] back, [take|takes] {a_own} time, and [flatten|flattens] {b\'s} hat'],
        'aim' => ['{A} [wait|waits], and [put|puts] a fist under {b\'s} ribs', '{A} [pick|picks] a spot on {b\'s} jaw and [post|posts] one there', '{A} [slip|slips] inside and [find|finds] {b\'s} stomach'],
        'crit' => ['{A} [hit|hits] {b} so clean that it makes no noise', '{A} [find|finds] the button, and {b\'s} knees think about it', '{A} [land|lands] the one {b} will describe to people later'],
        'down' => ['{A} [hit|hits] {b} once more, and {b} <sit|sits> down and <stay|stays> there', '{A} [put|puts] {b} on the pavement with a plain right hand', '{A} [finish|finishes] it by hand. {B} <go|goes> over like a hatstand'],
        'miss' => ['{A} [punch|punches] the place where {b} <were|was>', '{A} [swing|swings], and {b} <lean|leans> out of it', '{A} [hit|hits] a wall. {B} <are|is> next to it', '{A} [throw|throws] three at {b} and [land|lands] none'],
    ],
    'club' => [
        'strike' => ['{A} [catch|catches] {b} across the shoulder with {w}', '{A} [rap|raps] {b} over the arm with {w}', '{A} [clip|clips] {b} on the way past with {w}', '{A} [put|puts] {w} into {b\'s} side', '{A} [go|goes] low with {w} and [find|finds] {b\'s} shin'],
        'heavy' => ['{A} [bring|brings] {w} down on {b} from a long way up', '{A} [swing|swings] {w} with both hands, and {b} <stop|stops> it', '{A} [lay|lays] into {b} with {w}, and a window rattles', '{A} [use|uses] {w} on {b} as if there were a nail in it'],
        'aim' => ['{A} [prod|prods] {b} under the ribs with {w}', '{A} [wait|waits] for the elbow to lift, and [put|puts] {w} under {b\'s} arm', '{A} [tap|taps] {b} on the knee with {w}. It is not a friendly tap'],
        'crit' => ['{A} [catch|catches] {b} flush with {w}. Somebody upstairs shuts a window', '{A} [ring|rings] {b} like a dinner bell with {w}', '{A} [land|lands] {w} just so, and {b\'s} hat goes one way and {b} the other'],
        'down' => ['{A} [swing|swings] {w} once more, and {b} <lie|lies> down to think about it', '{A} [put|puts] {b} out like a lamp with {w}', 'One more from {a} with {w}, and {b} <are|is> looking at the sky'],
        'miss' => ['{A} [bring|brings] {w} round, and {b} <are|is> somewhere else', '{A} [take|takes] a piece out of the wall with {w}. {B} <watch|watches>', '{A} [swing|swings] {w} over {b\'s} head', '{A} [hit|hits] the pavement next to {b} with {w}'],
    ],
    'blade' => [
        'strike' => ['{A} [nick|nicks] {b} with {w} and [step|steps] away', '{A} [open|opens] {b\'s} sleeve with {w}', '{A} [flick|flicks] {w} out, and {b} <lose|loses> a button and more', '{A} [reach|reaches] in with {w} and [leave|leaves] {b} a mark', '{A} [catch|catches] {b} along the arm with {w}'],
        'heavy' => ['{A} [step|steps] right in on {b} with {w}, and [mean|means] it', '{A} [go|goes] at {b} with {w}, shoulder first', '{A} [throw|throws] caution over a wall and {w} at {b}. Only one comes back', '{A} [drive|drives] at {b} with {w}, and a coat will need more than a tailor'],
        'aim' => ['{A} [wait|waits], [look|looks], and [put|puts] {w} through the gap in {b\'s} coat', '{A} [slide|slides] {w} in under {b\'s} arm and out again', '{A} [draw|draws] {b} one way and [go|goes] the other with {w}'],
        'crit' => ['{A} [find|finds] the one place {b} had not thought of, with {w}', '{A} [put|puts] {w} exactly where {a} [were|was] looking. {B} <go|goes> pale', '{A} [barely move|barely moves]. {B} <notice|notices> {w} a moment later'],
        'down' => ['{A} [show|shows] {b} {w} for the last time, and {b} <fold|folds>', '{A} [step|steps] past {b} with {w}. {B} <do|does> not turn round. {B} <sit|sits>', 'A small thing with {w}, and {b} <slide|slides> down the wall'],
        'miss' => ['{A} [cut|cuts] the air to ribbons with {w}. {B} <are|is> not in it', '{A} [lunge|lunges] with {w}, and {b} <turn|turns> sideways', '{A} [put|puts] {w} into {b\'s} coat tails, and {b} <keep|keeps> the rest', '{A} [show|shows] {b} {w}. {B} <step|steps> back and <admire|admires> it from there'],
    ],
    'long' => [
        'strike' => ['{A} [reach|reaches] {b} with the end of {w}', '{A} [cut|cuts] across with {w}, and {b} <are|is> a step too near', '{A} [slap|slaps] {b} with the flat of {w}', '{A} [keep|keeps] {b} at arm\'s length with {w}, and [use|uses] the arm', '{A} [catch|catches] {b} on the backswing with {w}'],
        'heavy' => ['{A} [bring|brings] {w} round in a circle, and {b} <are|is> part of it', '{A} [hew|hews] at {b} with {w} as if there were a winter coming', '{A} [swing|swings] {w} like a barn door, and {b} <meet|meets> it', '{A} [take|takes] {w} in both hands. {B} <take|takes> it in the shoulder'],
        'aim' => ['{A} [sight|sights] down {w}, and [put|puts] the point past {b\'s} guard', '{A} [turn|turns] the wrist and [slip|slips] {w} by {b}, nearly by', '{A} [wait|waits] with {w} held low, and [come|comes] up under {b\'s} arm'],
        'crit' => ['{A} [draw|draws] one clean line with {w}, and {b} <are|is> at the end of it', '{A} [land|lands] {w} as it was meant to be landed. {B} <make|makes> a small noise', '{A} [take|takes] half a step and all of {b\'s} breath with {w}'],
        'down' => ['{A} [lower|lowers] {w}. {B} <have|has> lowered everything else', 'One long swing from {a} with {w}, and {b} <are|is> down with the leaves', '{A} [sweep|sweeps] {b} off the street with {w}'],
        'miss' => ['{A} [swing|swings] {w} wide, and {b} <duck|ducks>', '{A} [bury|buries] {w} in a door. {B} <hold|holds> the other side of it', '{A} [carve|carves] a slice of nothing with {w}, a yard from {b}', '{A} [take|takes] the top off a dustbin with {w}. {B} <are|is> not in it'],
    ],
    'hand' => [
        'strike' => ['{A} [snap|snaps] one off at {b} with {w}, and it tells', '{A} [fire|fires] from the hip with {w} and [wing|wings] {b}', '{A} [let|lets] {b} have one from {w}', '{A} [hit|hits] {b} with {w}. The echo goes round the block', '{A} [step|steps] out, [use|uses] {w} on {b}, and [step|steps] back'],
        'heavy' => ['{A} [empty|empties] {w} at {b}, and enough of it arrives', '{A} [walk|walks] straight at {b} behind {w}', '{A} [stand|stands] up in the open and [give|gives] {b} everything in {w}', '{A} [go|goes] through the whole of {w} at {b}. Pigeons leave'],
        'aim' => ['{A} [steady|steadies] {w} on a railing and [pick|picks] {a_own} spot on {b}', '{A} [breathe|breathes] out, and [put|puts] one through the edge of {b\'s} cover with {w}', '{A} [wait|waits] for {b} to look round the corner, with {w} already there'],
        'crit' => ['{A} [fire|fires] {w} once, and {b} <spin|spins> right round', '{A} [make|makes] the shot of {a_own} life with {w}. {B} <disagree|disagrees>', '{A} [put|puts] one from {w} where {b} keep<|s> the spare change. It does not stop there'],
        'down' => ['One more from {w}, and {b} <drop|drops>. {A} [listen|listens] for whistles', '{A} [fire|fires] {w} a last time, and {b} <sit|sits> down in the road', '{A} [put|puts] {w} away. {B} will not be needing any more of it'],
        'miss' => ['{A} [fire|fires] {w} at {b} and [kill|kills] a street lamp', '{A} [put|puts] one through a shop sign with {w}. {B} <read|reads> what is left', '{A} [miss|misses] {b} with {w}. A cat gives notice', '{A} [chip|chips] the brickwork by {b\'s} ear with {w}'],
    ],
    'rifle' => [
        'strike' => ['{A} [catch|catches] {b} from the far end of the alley with {w}', '{A} [bring|brings] {w} up and [touch|touches] {b} with it at forty feet', '{A} [let|lets] fly with {w}, and {b} <take|takes> some of it', '{A} [keep|keeps] {b} at a distance with {w}, and it is the wrong distance', '{A} [swing|swings] the long end of {w} round to {b} and [find|finds] {b_them}'],
        'heavy' => ['{A} [let|lets] {b} have the full weight of {w}', '{A} [put|puts] a shoulder behind {w}, and {b} <go|goes> back three steps', '{A} [give|gives] {b} all that {w} has. It has a good deal', '{A} [plant|plants] both feet and [use|uses] {w}. {B} <lose|loses> both of {b_their}s'],
        'aim' => ['{A} [look|looks] at {b} along {w} for a long moment, then [do|does] it', '{A} [lay|lays] {w} across a barrel and [choose|chooses] a button on {b\'s} coat', '{A} [follow|follows] {b} along the wall with {w}, and [stop|stops] where {b} <stop|stops>'],
        'crit' => ['{A} [find|finds] the gap between two bricks and {b} with {w}', '{A} [need|needs] one with {w}. {B} needed to be anywhere else', '{A} [place|places] it with {w} like a stamp on a letter to {b}'],
        'down' => ['{A} [use|uses] {w} once more. When it is quiet, {b} <are|is> down', '{A} [lower|lowers] {w}. There is nobody standing at the other end. It is {b}', 'A last one from {w}, and {b} <go|goes> down like washing'],
        'miss' => ['{A} [miss|misses] {b} with {w} and [ruin|ruins] somebody\'s chimney', '{A} [track|tracks] {b} with {w} a moment too long', '{A} [put|puts] a hole in a drainpipe with {w}. {B} <were|was> behind the other one', '{A} [hurry|hurries] it with {w}, and {b} <hear|hears> it go by'],
    ],
    'heavy' => [
        'strike' => ['{A} [give|gives] {b} a short talk with {w}', '{A} [turn|turns] {w} on {b} for as long as it takes to blink', '{A} [let|lets] {w} clear its throat at {b}', '{A} [sweep|sweeps] the doorway with {w}. {B} <are|is> in the doorway', '{A} [nudge|nudges] {w} towards {b} and [let|lets] it do the rest'],
        'heavy' => ['{A} [point|points] {w} at {b} and [take|takes] the wall away', '{A} [hold|holds] on to {w} and [hope|hopes]. {B} <get|gets> most of it', '{A} [open|opens] up on {b} with {w}. Three streets away a dog sits down', '{A} [run|runs] {w} until it is hot, and {b} <are|is> on the wrong end of it'],
        'aim' => ['{A} [use|uses] {w} on {b} as if it were a pencil, which takes some doing', '{A} [count|counts] to three behind {w} and [catch|catches] {b} crossing', '{A} [nurse|nurses] {w} round, an inch at a time, to where {b} <are|is>'],
        'crit' => ['{A} [say|says] it with {w}, once, and {b} <hear|hears> all of it', '{A} [catch|catches] {b} full on with {w}. The lamp goes out in sympathy', '{A} [get|gets] {w} and {b} into the same line at last'],
        'down' => ['{A} [let|lets] go of {w}. The dust comes down, and so <have|has> {b}', 'When {w} stops, {b} <have|has> stopped as well', '{A} [turn|turns] {w} on {b} for the last time. The plaster falls, then {b}'],
        'miss' => ['{A} [redecorate|redecorates] the alley with {w}. {B} <are|is> behind a horse trough', '{A} cannot get {w} round in time, and {b} <are|is> past it', '{A} [knock|knocks] down a perfectly good wall with {w}, and not {b}', '{A} [send|sends] {w} high. {B} <are|is> low'],
    ],
];

/** Blows that say the same whatever is in the hand. 'near' is a miss by very little; 'stopped' a hit that the other's armour has had most of; 'spoiled' somebody looking for a gap with their head ringing. */
const MCC_BLOWS_ANY = [
    'near' => ['{A} [come|comes] so close with {w} that {b} <feel|feels> the wind of it', '{A} [take|takes] the hat off {b} with {w}, and nothing under it', '{A} [graze|grazes] {b\'s} collar with {w}. The collar is all right', '{A} [miss|misses] {b} by the width of a cigarette paper with {w}', 'An inch to the left, and {w} would have settled it. {B} <know|knows> it too'],
    'stopped' => ['{A} [hit|hits] {b} hard enough with {w}, and {b_their} coat has the best of it', '{A} [land|lands] {w} on something under {b\'s} coat that rings', '{A} [get|gets] through to {b} with {w}, but only the last of it', '{A} [dent|dents] what {b} <are|is> wearing with {w}, and {b} not much', '{A} [catch|catches] {b} with {w}. The armour takes it personally'],
    'wild' => ['{A} [put|puts] everything into {w} and [hit|hits] air. {B} <wait|waits> for {a_them} to come back', '{A} [swing|swings] so hard with {w} that {a_own} hat falls off. {B} <are|is> untouched', '{A} [wind|winds] up with {w}, and {b} <have|has> time to leave and return'],
    'blind' => ['{A} [look|looks] {b} over for a weak spot and [find|finds] none', '{A} [wait|waits] for {b} to open up. {B} <do|does> not', '{A} [see|sees] the gap a moment after {b} <close|closes> it'],
    'spoiled' => ['{A} [look|looks] for a gap with {a_own} ears still ringing. There are two of {b}, and {a} [pick|picks] the wrong one', '{A} [try|tries] to take aim, but {b} <have|has> just moved the street', '{A} had a spot picked out on {b}, before that last one landed'],
    'guard' => ['{A} [cover|covers] up and [let|lets] {b} come', '{A} [tuck|tucks] {a_own} chin in and [wait|waits] for an opening', '{A} [get|gets] behind {a_own} arms and [watch|watches] {b\'s} feet', '{A} [give|gives] a step, and [keep|keeps] {a_own} hands high', '{A} [make|makes] {a_self} small and [wait|waits] for {b} to be careless', '{A} [hold|holds] still, which is harder than it looks'],
    'waited' => ['{A} [see|sees] the big one coming and [get|gets] ready for {b}', '{A} [cover|covers] up under it, and {b} <are|is> wide open behind', '{A} [let|lets] {b} spend it all on {a_own} forearms, and [take|takes] a good look at the gap'],
    'jams' => ['{A} [pull|pulls] on {w}, and it jams. {B} <are|is> grateful', '{W} jams. {A} [look|looks] at it, and {b} <look|looks> at {a_them}', '{A} had {b} cold, and {w} jams'],
    'slips' => ['{W} slips, and {a} [lose|loses] the moment. {B} <do|does> not', '{A} had {b} cold, and {w} turns in {a_own} hand', '{A} [reach|reaches] {b} with everything but {w}, which has slipped'],
];

/** Said after a blow that leaves somebody with very little: {b} is who took it. */
const MCC_BLOWS_NEARLY = ['{B} <are|is> holding on to a wall.', '{B} <are|is> still up, out of habit.', '{B} <look|looks> for something to lean on.', '{B} <spit|spits> out a word and a tooth.', '{B} <do|does> not know what day it is.', '{B\'s} knees have started a conversation of their own.', 'One more would do it, and {b} <know|knows> it.', '{B} <are|is> standing up mostly by reputation.'];

/** A line about where it is, now and then, after a blow. {b} and {a} as above, but most of them need nobody. */
const MCC_BLOWS_PLACE = [
    'rain' => ['Rain runs off the gutter and down everybody\'s neck.', 'The cobbles are wet, and take no sides.', 'It rains harder, as if it had paid for a seat.', 'Somewhere a drain gives up.', 'Both hats are ruined.', 'The rain washes the chalk off the wall, and the score with it.'],
    'dark' => ['The lamp flickers. Neither of you looks up.', 'It is dark enough here to hit a friend.', 'A light goes on upstairs, thinks better of it, and goes off.', 'Somewhere a clock strikes, and strikes better than some.', 'Something small runs along the wall and does not stop to watch.', 'A tram goes by at the end of the street, all lit up, with nobody looking out.'],
    'day' => ['A boy with a hoop stops to watch.', 'Somebody moves a pram.', 'A shopkeeper turns his sign to Closed.', 'Two men on a corner agree on a price for the winner.', 'A window opens, for the view.', 'The milk cart waits for you both to finish.'],
    'tent' => ['The front row lifts its drinks out of the way.', 'Somebody at the back wants their money\'s worth.', 'The canvas breathes in, and holds it.', 'A man with a tray says peanuts, more quietly.', 'The bell is hit by accident. Nobody minds it.', 'Sawdust gets up, looks round, and settles.'],
];
const MCC_BLOWS_PLACE_EVERY = 4;           // a word about the place after about one round in so many

/** What kind of thing somebody has in that hand: a class of Arms.php, or 'fists'. A weapon that staff have made up is what its name or its strength says it is. */
function fight_kind(array $kit, string $slot): string
{
    $w = $kit['weapons'][$slot] ?? [0, 0];
    if ((int)$w[0] === 0 && ($w[2]['base'] ?? '') === '') {
        return 'fists';
    }
    $name = (string)($w[2]['base'] ?? '') ?: (string)(fight_items([(int)$w[0]])[(int)$w[0]]['itmname'] ?? '');
    $shape = item_art_kind(['itmname' => $name, 'weapon' => max(1, (int)$w[1]), 'art' => $name]);         // a legend's 'base' is a shape already
    $kind = arms_class($shape, 'weapon');
    return isset(MCC_BLOWS[$kind]) ? $kind : 'club';
}

/** Fill in one line. $a strikes and $b is struck: names already made safe, or 'you'. $w is the weapon's name as HTML, 'fists' for bare hands. */
function fight_say(string $line, string $a, string $b, string $w): string
{
    $ya = $a === 'you';
    $yb = $b === 'you';
    $line = (string)preg_replace(['/\[([^\]|]*)\|([^\]|]*)\]/', '/<([^>|]*)\|([^>|]*)>/'], [$ya ? '$1' : '$2', $yb ? '$1' : '$2'], $line);
    $own = $ya ? 'your ' : 'their ';
    if (str_starts_with($w, 'The ')) {                  // a thing with a name of its own
        [$own, $w] = ['the ', substr($w, 4)];
    }
    return strtr($line, ['{A}' => $ya ? 'You' : $a, '{a}' => $a, '{B}' => $yb ? 'You' : $b, '{b}' => $b, "{b's}" => $yb ? 'your' : "{$b}'s", "{B's}" => $yb ? 'Your' : "{$b}'s",
        '{w}' => $own . $w, '{W}' => ucfirst($own) . $w, '{a_own}' => $ya ? 'your' : 'their', '{a_them}' => $ya ? 'you' : 'them', '{a_self}' => $ya ? 'yourself' : 'themselves', '{b_them}' => $yb ? 'you' : 'them', '{b_their}' => $yb ? 'your' : 'their']);
}

/** Which set of lines a blow is told with: [the set, its name]. $before is the blow before it in the same turn, if there was one, and $other the move the other side is making. */
function fight_moment(array $b, string $kind, ?array $before, string $other): array
{
    $key = match (true) {
        $b['move'] === 'guard' => $other === 'heavy' ? 'waited' : 'guard',
        isset($b['fails']) => $b['fails'] === 'jams' ? 'jams' : 'slips',
        $b['result'] === 'miss' => match (true) {
            isset($b['near']) => 'near',
            $b['move'] === 'heavy' => 'wild',
            $b['move'] === 'aim' => $before !== null && $before['move'] === 'strike' && $before['damage'] > 0 ? 'spoiled' : 'blind',
            default => 'miss',
        },
        (int)$b['left'] === 0 => 'down',
        $b['result'] === 'crit' => 'crit',
        isset($b['stopped']) => 'stopped',
        default => $b['move'],
    };
    return isset(MCC_BLOWS_ANY[$key]) ? [MCC_BLOWS_ANY[$key], $key] : [MCC_BLOWS[$kind][$key], "{$kind} {$key}"];
}

/**
 * Every blow of a fight in words, in the order they fell, as HTML without the paragraph: [index in the log => line]. $a and $d are the
 * attacker's and the defender's names, made safe already, or 'you' for whoever is reading.
 */
function fight_told(array $f, string $a, string $d): array
{
    $out = $used = $kinds = [];
    $names = ['a' => $a, 'd' => $d];
    $lot = fn (string $of): int => hexdec(substr(md5("{$f['id']}|{$of}"), 0, 7));
    // of so many lines like it, the next in an order that is this fight's own
    $next = function (array $lines, string $set) use (&$used, $lot): string {
        $n = $used[$set] = ($used[$set] ?? -1) + 1;
        usort($lines, fn (string $x, string $y): int => [$lot("{$set}|{$x}"), $x] <=> [$lot("{$set}|{$y}"), $y]);
        return $lines[$n % count($lines)];
    };
    $low = ['a' => false, 'd' => false];
    $turn = [];
    foreach ($f['log'] as $b) {
        $turn[$b['turn']][$b['side']] = $b;
    }
    $place = $f['kit']['place'] ?? [];
    $where = isset($f['kit']['d']['habit']) ? 'tent' : (!empty($place['in']) || !$place ? '' : (!empty($place['rain']) ? 'rain' : (!empty($place['night']) ? 'dark' : 'day')));
    foreach ($f['log'] as $i => $b) {
        $side = $b['side'];
        $foe = $side === 'a' ? 'd' : 'a';
        $w = $b['slot'] === 'fists' || $b['move'] === 'guard' ? 'fists' : fight_weapon($f['kit'][$side], $b['slot']);
        $kind = $b['move'] === 'guard' ? 'fists' : ($kinds[$side . $b['slot']] ??= fight_kind($f['kit'][$side], $b['slot']));
        [$lines, $set] = fight_moment($b, $kind, $side === 'd' ? ($turn[$b['turn']]['a'] ?? null) : null, $turn[$b['turn']][$foe]['move'] ?? '');
        $said = fight_say($next($lines, $set), $names[$side], $names[$foe], $w) . '.';
        $left = (int)$b['left'];
        $hit = (int)$b['damage'] > 0;
        $near = $hit && $left > 0 && !isset($b['man_away']) && $left < 0.2 * $f["{$foe}_max"] && !$low[$foe];
        if ($near) {
            $low[$foe] = true;                                             // said once of each
            $said .= ' ' . fight_say($next(MCC_BLOWS_NEARLY, 'nearly'), $names[$side], $names[$foe], $w);
        }
        if ($hit) {
            $said .= ' <b>' . number_format((int)$b['damage']) . '</b>' . ($b['result'] === 'crit' ? ' <em>critical</em>' : '') . minder_line($b, $f['kit'], $names['d']);
        }
        if ($where !== '' && $side === 'd' && $left > 0 && !$near && $lot("place{$b['turn']}") % MCC_BLOWS_PLACE_EVERY === 0) {
            $said .= ' <i>' . $next(MCC_BLOWS_PLACE[$where], 'place') . '</i>';
        }
        $out[$i] = $said;
    }
    return $out;
}
