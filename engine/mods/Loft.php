<?php
declare(strict_types=1);

/**
 * LMCodes: homes in the round. The rooms at the top of the stairs that a player furnishes and has people round to.
 *
 * Your Place (Hideout.php) is what a house does: fittings with effects. This is what it looks like and who comes. Nothing
 * that stands here has an effect on anything, whatever it cost, and nothing here can be handed to another player for its
 * price: gifts are small things off a fixed list that cannot be sold.
 *
 * The room is a floor of squares half a metre wide. x runs left to right along the windows, y from the windows to the
 * front, and a piece has the square of its top left corner and a quarter turn: 0 faces the front, 1 the right, 2 the
 * windows, 3 the left. There are six layers, and things only get in each other's way within one: rugs, floor, what stands
 * on tables, walls, what hangs at a window, and the ceiling.
 *
 * Files: this one is the rules of the room; LoftCompany.php visitors, marks, gifts and callers; LoftEvening.php evenings;
 * LoftView.php what is sent to the page and the drawn room; engine/loft/ the furniture book, the show homes and the words;
 * js/loft/ the room itself. The page is loft.php. For anybody else's use:
 *
 *     loft_of($userid)                 their home as a row, or null if they have never opened the door
 *     loft_may_enter($home, $userid)   null, or why somebody may not come in. $home is a row from loft_of()
 *     loft_give($userid, 'goldcat')    a piece they have won, in a box by the door
 *     loft_link($userid)               a line with a link to it, '' if there is nothing to see
 *
 * MONEY goes one way. The rooms are $65m from the bottom to the top (you pay the difference), a well furnished one $50,000
 * to $4m, and a piece sells back at MCC_LOFT_RESALE percent. An evening costs the host MCC_PARTY_POURS percent of a day's
 * work (days_share). Nothing here pays money, so there is no line for it in tools/dev/income.php.
 */
const MCC_LOFT_RESALE = 40;                // percent of what was paid
const MCC_LOFT_MOST = 220;                 // things one home may hold, boxes and all...
const MCC_LOFT_OUT = 110;                  // ...and that may stand about at once: what a phone can draw
const MCC_LOFT_UNDO = 20;                  // moves that can be taken back
const MCC_LOFT_NAME = 40;
const MCC_LOFT_REMOVALS = 4;               // percent of a day's work to have it all carried to another city
const MCC_LOFT_DOORS = ['shut' => ['Shut', 'Only people you have given a key'], 'friends' => ['Friends', 'People on your friends list, your gang, and anybody with a key'], 'latch' => ['On the latch', 'Anybody in the game. This is also what puts you among the homes to look at']];
const MCC_LOFT_LAYERS = ['rug', 'floor', 'top', 'wall', 'glass', 'ceil'];
const MCC_LOFT_GROUPS = ['seats' => 'Seats', 'tables' => 'Tables', 'beds' => 'Beds', 'lamps' => 'Lamps', 'cases' => 'Shelves and cases', 'play' => 'Music and play', 'green' => 'Plants and beasts', 'rugs' => 'Rugs',
    'windows' => 'Windows', 'walls' => 'Walls', 'small' => 'Small things', 'show' => 'Showpieces', 'won' => 'Not for sale', 'yours' => 'What you have done'];
const MCC_LOFT_STYLES = ['plain' => 'Plain', 'country' => 'Country', 'modern' => 'Modern', 'deco' => 'Deco', 'grand' => 'Grand', 'odd' => 'Odd'];
/** The colours a piece can be ordered in. */
const MCC_LOFT_COLOURS = ['oxblood' => '#7A2326', 'bottle' => '#1F4A3A', 'navy' => '#26385E', 'mustard' => '#B98A2C', 'cream' => '#D8CBAE', 'rose' => '#B4646A', 'teal' => '#2E6A6E', 'ink' => '#1C1D24', 'tan' => '#9C7146', 'dove' => '#8B8D92',
    'plum' => '#57304F', 'walnut' => '#5B3A24', 'oak' => '#9A6B3C', 'ebony' => '#241E1E', 'mahogany' => '#6E2F22', 'brass' => '#B98A3A', 'steel' => '#8C9298', 'ivory' => '#E6DDC6', 'white' => '#E9E5DA', 'jade' => '#4F9A7A', 'coral' => '#D8694A',
    'gold' => '#E3B53A', 'marble' => '#CFCAC0', 'sky' => '#7FB0D0', 'terracotta' => '#9A5236'];
/** The letters in the solids of the book. */
const MCC_LOFT_INK = ['w' => '#5B3A24', 'o' => '#C9BFA6', 'b' => '#B98A3A', 'k' => '#222327', 's' => '#8C9298', 'l' => '#FFD98A', 'g' => '#3F6B47', 't' => '#9A5236', 'm' => '#CFCAC0', 'r' => '#B5332C', 'v' => '#7FA7AE', 'p' => '#E6DDC6'];

/**
 * The shapes a home can have, cheapest first. w and d are squares, h and everything else centimetres. panes: [wall, from,
 * to, bottom, top] with from and to along the wall (from the left, or from the windows), or ['roof', x, x, y, y]. fire: the first square on
 * the left wall, how many, and what sort. posts are columns, a square each. up: how high over the street it is.
 */
const MCC_LOFT_SHAPES = [
    'rented' => ['name' => 'The rented room', 'price' => 0, 'w' => 9, 'd' => 8, 'h' => 270, 'up' => 9, 'wall' => 'sprig', 'floor' => 'boards', 'panes' => [['back', 140, 310, 80, 225]], 'fire' => [3, 2, 'stove'], 'posts' => [], 'line' => 'Third floor back. A stove, a sash window and somebody else\'s wallpaper.'],
    'flat' => ['name' => 'The corner flat', 'price' => 45000, 'w' => 12, 'd' => 9, 'h' => 290, 'up' => 16, 'wall' => 'cream', 'floor' => 'boards', 'panes' => [['back', 60, 230, 45, 245], ['back', 370, 540, 45, 245]], 'fire' => [3, 3, 'brick'], 'posts' => [], 'line' => 'Two tall windows and a fireplace that draws. People have been happy here.'],
    'studio' => ['name' => 'The painter\'s studio', 'price' => 240000, 'w' => 14, 'd' => 11, 'h' => 420, 'up' => 24, 'wall' => 'white', 'floor' => 'boards', 'panes' => [['back', 50, 650, 90, 390], ['roof', 100, 600, 40, 240]], 'fire' => [4, 2, 'stove'], 'posts' => [], 'line' => 'North light, a wall of small panes, and paint on the boards that will never come up.'],
    'loft' => ['name' => 'The warehouse loft', 'price' => 950000, 'w' => 18, 'd' => 12, 'h' => 440, 'up' => 30, 'wall' => 'brick', 'floor' => 'planks', 'panes' => [['back', 60, 280, 50, 360], ['back', 340, 560, 50, 360], ['back', 620, 840, 50, 360]], 'fire' => [4, 4, 'brick'], 'posts' => [[5, 3], [12, 3]], 'line' => 'Brick, iron, three great windows. They used to keep tea here, and later on they said it was tea.'],
    'deco' => ['name' => 'The Aurelian suite', 'price' => 4200000, 'w' => 18, 'd' => 13, 'h' => 380, 'up' => 62, 'wall' => 'panel', 'floor' => 'parquet', 'panes' => [['back', 45, 855, 35, 335]], 'fire' => [4, 4, 'deco'], 'posts' => [], 'line' => 'Walnut to the ceiling and one long window, from the year they thought it would go on for ever.'],
    'pent' => ['name' => 'The penthouse', 'price' => 16000000, 'w' => 22, 'd' => 14, 'h' => 360, 'up' => 105, 'wall' => 'cream', 'floor' => 'marble', 'panes' => [['back', 20, 1080, 6, 340], ['right', 20, 330, 6, 340]], 'fire' => [5, 4, 'marble'], 'posts' => [], 'line' => 'Glass on two sides. The weather comes to you before it comes to anybody else.'],
    'crown' => ['name' => 'The glass crown', 'price' => 65000000, 'w' => 24, 'd' => 16, 'h' => 500, 'up' => 175, 'wall' => 'ink', 'floor' => 'lacquer', 'panes' => [['back', 15, 1185, 6, 480], ['left', 15, 330, 6, 480], ['right', 15, 380, 6, 480], ['roof', 60, 1140, 30, 480]], 'fire' => [9, 4, 'marble'], 'posts' => [], 'line' => 'The top of the tallest thing there is. Glass overhead. On a wet night you live inside the rain.'],
];
/** What can be put on the walls and the floor: name, price, colour in the drawn room. Each shape comes with its own, which is always free. */
const MCC_LOFT_WALLS = ['sprig' => ['Sprigged paper', 300, '#5E5A48'], 'cream' => ['Cream plaster', 1200, '#8E8069'], 'white' => ['Whitewash', 900, '#9A968C'], 'stripe' => ['Regency stripe', 6000, '#2E4A46'], 'oxblood' => ['Oxblood damask', 28000, '#5A2224'], 'bottle' => ['Bottle green cloth', 28000, '#23423A'],
    'brick' => ['Bare brick', 18000, '#6A4234'], 'panel' => ['Walnut panels', 140000, '#4A3020'], 'ink' => ['Blue-black lacquer', 90000, '#20222E'], 'fans' => ['Gold fans on black', 260000, '#3A3020']];
const MCC_LOFT_FLOORS = ['boards' => ['Pine boards', 800, '#6E4E30'], 'planks' => ['Warehouse planks', 9000, '#54402E'], 'parquet' => ['Walnut herringbone', 60000, '#4E301D'], 'check' => ['Black and white tile', 45000, '#6E6C68'], 'lacquer' => ['Black lacquer', 120000, '#1A191E'], 'marble' => ['Pale marble', 320000, '#8E8A82']];
/** What everybody finds inside the first time: kind, colour, x, y, turn. */
const MCC_LOFT_FIRST = [['cot', 0, 6, 1, 0], ['kitchen', 0, 3, 4, 1], ['crate', 0, 4, 4, 0], ['standard', 0, 5, 1, 0], ['ragrug', 0, 3, 5, 0], ['trophyshelf', 0, 8, 0, 3], ['medalboard', 0, 0, 0, 1], ['cabinet', 0, 0, 0, 0]];

// ---- the book

/** Every piece there is: key => ['name', 'group', 'style', 'price', 'w', 'd', 'layer', 'cols', 'top' (cm or 0), 'won' => [counter, n] or null, 'gift', 'yours', 'solids', 'tall', 'line', 'says']. */
function loft_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    foreach (explode("\n", require dirname(__DIR__) . '/loft/book.php') as $line) {
        [$key, $name, $group, $style, $price, $size, $layer, $cols, $more, $solids, $says, $said] = explode('|', $line);
        [$w, $d] = array_map('intval', explode('x', $size));
        $boxes = array_map(fn (string $b): array => (function (array $n): array { return [$n[0], ...array_map('intval', array_slice($n, 1))]; })(explode(',', $b)), explode(' ', $solids));
        preg_match('/top=(\d+)/', $more, $top);
        preg_match('/won=(\w+):(\d+)/', $more, $won);
        $book[$key] = ['name' => $name, 'group' => $group, 'style' => $style, 'price' => (int)$price, 'w' => $w, 'd' => $d, 'layer' => $layer, 'cols' => explode(' ', $cols), 'top' => (int)($top[1] ?? 0), 'won' => $won ? [$won[1], (int)$won[2]] : null,
            'gift' => $more === 'gift', 'yours' => $more === 'yours', 'solids' => $boxes, 'tall' => max(array_map(fn (array $b): int => $b[3] + $b[6], $boxes)), 'line' => $says, 'says' => $said];
    }
    return $book;
}

function loft_name(string $kind): string
{
    return loft_book()[$kind]['name'] ?? 'Something';
}

/** The name in the middle of a sentence: "the wing chair", "the gold cat", "somebody's ancestor". */
function loft_the(string $kind): string
{
    $n = loft_name($kind);
    return preg_match('/^(Somebody|Untitled)/', $n) ? lcfirst($n) : 'the ' . lcfirst((string)preg_replace('/^(The|A) /', '', $n));
}

function loft_shape_no(string $shape): int
{
    return (int)array_search($shape, array_keys(MCC_LOFT_SHAPES), true);
}

/** What it costs to go up to a shape from the best one paid for: the difference. */
function loft_shape_price(string $shape, int $best): int
{
    return max(0, MCC_LOFT_SHAPES[$shape]['price'] - array_values(MCC_LOFT_SHAPES)[$best]['price']);
}

function loft_resale(array $thing): int
{
    return $thing['how'] === 'new' ? intdiv((int)$thing['paid'] * MCC_LOFT_RESALE, 100) : 0;
}

// ---- where things go

/** The squares a piece takes, as [x, y, w, d]. */
function loft_rect(string $kind, int $x, int $y, int $turn): array
{
    $b = loft_book()[$kind];
    return $turn % 2 === 1 ? [$x, $y, $b['d'], $b['w']] : [$x, $y, $b['w'], $b['d']];
}

function loft_meet(array $a, array $b): bool
{
    return $a[0] < $b[0] + $b[2] && $b[0] < $a[0] + $a[2] && $a[1] < $b[1] + $b[3] && $b[1] < $a[1] + $a[3];
}

/** What is built in: the hearth, the door and the posts, [[x, y, w, d], what]. */
function loft_built(string $shape): array
{
    $s = MCC_LOFT_SHAPES[$shape];
    $out = [[[0, $s['fire'][0], 1, $s['fire'][1]], $s['fire'][2] === 'stove' ? 'the stove' : 'the hearth'], [[$s['w'] - 1, $s['d'] - 3, 1, 2], 'the door']];
    foreach ($s['posts'] as [$x, $y]) {
        $out[] = [[$x, $y, 1, 1], 'a post'];
    }
    return $out;
}

/** The wall a piece hangs on, or stands with its back to: 'back', 'left', 'right' or ''. */
function loft_against(string $shape, array $r, int $turn): string
{
    $s = MCC_LOFT_SHAPES[$shape];
    return $turn === 0 && $r[1] === 0 ? 'back' : ($turn === 1 && $r[0] === 0 ? 'left' : ($turn === 3 && $r[0] + $r[2] === $s['w'] ? 'right' : ''));
}

/** Whether these squares of a wall are glass. */
function loft_glass(string $shape, string $wall, array $r): bool
{
    [$from, $to] = $wall === 'back' ? [$r[0] * 50, ($r[0] + $r[2]) * 50] : [$r[1] * 50, ($r[1] + $r[3]) * 50];
    foreach (MCC_LOFT_SHAPES[$shape]['panes'] as $p) {
        if ($p[0] === $wall && $p[1] < $to - 10 && $p[2] > $from + 10) {
            return true;
        }
    }
    return false;
}

/**
 * Whether a piece can go somewhere in a room, among the things already in it: null, or why not, in words. $things are rows with
 * id, kind, x, y and turn that stand in the room; the one with the id $not is left out. js/page/loft.js has the same rules, to
 * show a player as they drag; these are the ones that count.
 */
function loft_fits(string $shape, array $things, string $kind, int $x, int $y, int $turn, int $not = 0): ?string
{
    $book = loft_book();
    $b = $book[$kind] ?? null;
    if ($b === null || $turn < 0 || $turn > 3) {
        return 'There is no such thing.';
    }
    $s = MCC_LOFT_SHAPES[$shape];
    $r = loft_rect($kind, $x, $y, $turn);
    if ($x < 0 || $y < 0 || $r[0] + $r[2] > $s['w'] || $r[1] + $r[3] > $s['d']) {
        return 'That is through the wall.';
    }
    $l = $b['layer'];
    $wall = $l === 'wall' || $l === 'glass' ? loft_against($shape, $r, $turn) : '';
    if ($wall === '' && ($l === 'wall' || $l === 'glass')) {
        return $l === 'wall' ? 'It hangs on a wall. Put its back to one.' : 'It hangs at a window, so it needs a wall behind it.';
    }
    if ($l === 'wall' && loft_glass($shape, $wall, $r)) {
        return 'You cannot hang that on glass.';
    }
    if ($l !== 'rug' && $l !== 'ceil') {
        foreach (loft_built($shape) as [$at, $what]) {
            if (loft_meet($r, $at)) {
                return "That is where {$what} is.";
            }
        }
    }
    $on = false;
    foreach ($things as $t) {
        if ((int)$t['id'] === $not || !isset($book[$t['kind']])) {
            continue;
        }
        $o = $book[$t['kind']];
        if (!loft_meet($r, $q = loft_rect($t['kind'], (int)$t['x'], (int)$t['y'], (int)$t['turn']))) {
            continue;
        }
        if ($o['layer'] === $l && ($l !== 'wall' && $l !== 'glass' || (int)$t['turn'] === $turn)) {
            return ucfirst(loft_the($t['kind'])) . ' is in the way.';
        }
        if ($l === 'top' && $o['layer'] === 'floor' && $o['top'] === 0 || $l === 'floor' && $o['layer'] === 'top' && $b['top'] === 0) {
            return $l === 'top' ? 'Nothing will stand on ' . loft_the($t['kind']) . '.' : 'It would crush ' . loft_the($t['kind']) . '.';
        }
        // something tall in front of something on the wall
        if ($l === 'wall' && $o['layer'] === 'floor' && $o['tall'] > 125 && $wall === loft_against($shape, $q, (int)$t['turn']) || $l === 'floor' && $o['layer'] === 'wall' && $b['tall'] > 125 && loft_against($shape, $r, $turn) !== '' && (int)$t['turn'] === $turn) {
            return 'Nobody would see ' . loft_the($l === 'wall' ? $kind : $t['kind']) . ' behind ' . loft_the($l === 'wall' ? $t['kind'] : $kind) . '.';
        }
    }
    return null;
}

/** The first place a piece fits: [x, y, turn], or null. It looks where such a thing would go: walls for what has a back, tables for what is small, the middle for rugs. */
function loft_spot(string $shape, array $things, string $kind): ?array
{
    $b = loft_book()[$kind];
    $s = MCC_LOFT_SHAPES[$shape];
    if ($b['layer'] === 'top') {
        foreach ($things as $t) {
            $o = loft_book()[$t['kind']] ?? null;
            if ($o === null || $o['top'] === 0 || $o['layer'] !== 'floor') {
                continue;
            }
            $r = loft_rect($t['kind'], (int)$t['x'], (int)$t['y'], (int)$t['turn']);
            for ($y = $r[1]; $y < $r[1] + $r[3]; $y++) {
                for ($x = $r[0]; $x < $r[0] + $r[2]; $x++) {
                    if (loft_fits($shape, $things, $kind, $x, $y, (int)$t['turn']) === null) {
                        return [$x, $y, (int)$t['turn']];
                    }
                }
            }
        }
    }
    $best = null;
    $edge = in_array($b['layer'], ['wall', 'glass'], true) || $b['tall'] > 95;
    foreach ([0, 1, 3] as $turn) {
        for ($y = 0; $y < $s['d']; $y++) {
            for ($x = 0; $x < $s['w']; $x++) {
                $r = loft_rect($kind, $x, $y, $turn);
                $off = abs($r[0] + $r[2] / 2 - $s['w'] / 2) + abs($r[1] + $r[3] / 2 - $s['d'] / 2);
                $off = $edge && loft_against($shape, $r, $turn) === '' ? $off + 50 : $off + $turn / 10;
                if (($best === null || $off < $best[0]) && loft_fits($shape, $things, $kind, $x, $y, $turn) === null) {
                    $best = [$off, $x, $y, $turn];
                }
            }
        }
    }
    return $best === null ? null : array_slice($best, 1);
}

// ---- the home

/** A home as its row, or null if its owner has never been up to look. $lock holds it: lock the owner's row in users first. */
function loft_of(int $userid, bool $lock = false): ?array
{
    global $db;
    $h = $db->row('SELECT * FROM `v4_lofts` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    return $h === null ? null : loft_read($h);
}

function loft_read(array $h): array
{
    foreach (['userid', 'city', 'best', 'stars', 'votes', 'score', 'called', 'seen', 'opened'] as $k) {
        $h[$k] = (int)$h[$k];
    }
    $h['shape'] = isset(MCC_LOFT_SHAPES[$h['shape']]) ? $h['shape'] : 'rented';
    $h['wall'] = isset(MCC_LOFT_WALLS[$h['wall']]) ? $h['wall'] : MCC_LOFT_SHAPES[$h['shape']]['wall'];
    $h['floor'] = isset(MCC_LOFT_FLOORS[$h['floor']]) ? $h['floor'] : MCC_LOFT_SHAPES[$h['shape']]['floor'];
    return $h;
}

/** Everything in it, boxes too. $lock holds the rows as they are now, whatever the transaction has read before. */
function loft_things(int $userid, bool $lock = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_loft_things` WHERE `userid` = ? ORDER BY `id`' . ($lock ? ' FOR UPDATE' : ''), [$userid]) as $t) {
        foreach (['id', 'userid', 'col', 'placed', 'x', 'y', 'turn', 'by_id', 'paid', 'got'] as $k) {
            $t[$k] = (int)$t[$k];
        }
        if (isset(loft_book()[$t['kind']])) {
            $out[$t['id']] = $t;
        }
    }
    return $out;
}

function loft_out(array $things): array
{
    return array_filter($things, fn (array $t): bool => $t['placed'] === 1);
}

/** The first time up the stairs: the rented room, and what somebody left in it. */
function loft_open(int $userid): array
{
    global $db;
    $db->transaction(function () use ($db, $userid): void {
        $u = $db->row('SELECT `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $now = time();
        if ($u === null || $db->exec("INSERT IGNORE INTO `v4_lofts` (`userid`, `city`, `undo`, `called`, `seen`, `opened`) VALUES (?, ?, '', ?, ?, ?)", [$userid, (int)$u['location'], $now + 600, $now, $now]) !== 1) {
            return;
        }
        foreach (MCC_LOFT_FIRST as [$kind, $col, $x, $y, $turn]) {
            $db->insert('v4_loft_things', ['userid' => $userid, 'kind' => $kind, 'col' => $col, 'placed' => 1, 'x' => $x, 'y' => $y, 'turn' => $turn, 'how' => 'first', 'got' => $now]);
        }
    });
    return loft_of($userid) ?? page_stop('Nobody lives there', 'The street has no such number.', 'home', 'home.php', 'Your place');
}

/** Run one change to a home under its lock. $work gets the home and what is in it, and returns null, or why not (and then nothing is changed). */
function loft_do(int $userid, callable $work): ?string
{
    global $db;
    $why = 'You have not been up there yet.';
    $db->attempt(function () use ($db, $userid, $work, &$why): bool {
        $why = 'You have not been up there yet.';
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $h = loft_of($userid, true);
        if ($h !== null) {
            $why = $work($h, loft_things($userid, true));
        }
        return $why === null;
    });
    return $why;
}

/** Remember how some things stood, so that it can be taken back. $were: rows as they were. */
function loft_remember(array $h, array $were): void
{
    global $db;
    $undo = json_decode($h['undo'], true) ?: [];
    $undo[] = array_map(fn (array $t): array => [$t['id'], $t['placed'], $t['x'], $t['y'], $t['turn']], array_values($were));
    $db->exec('UPDATE `v4_lofts` SET `undo` = ? WHERE `userid` = ?', [json_encode(array_slice($undo, -MCC_LOFT_UNDO)), $h['userid']]);
}

function loft_place(int $id, bool $out, int $x = 0, int $y = 0, int $turn = 0): void
{
    global $db;
    $db->exec('UPDATE `v4_loft_things` SET `placed` = ?, `x` = ?, `y` = ?, `turn` = ? WHERE `id` = ?', [(int)$out, $x, $y, $turn, $id]);
}

/** Buy a piece. It is put where it fits, or in a box if it fits nowhere. $got is its row. */
function loft_buy(int $userid, string $kind, int $col, ?array &$got = null): ?string
{
    global $db;
    $b = loft_book()[$kind] ?? null;
    if ($b === null || !isset($b['cols'][$col]) || $b['won'] !== null || $b['yours']) {
        return 'Nobody sells that.';
    }
    return loft_do($userid, function (array $h, array $things) use ($db, $userid, $kind, $col, $b, &$got): ?string {
        if (count($things) >= MCC_LOFT_MOST) {
            return 'There is no room for one more thing, not even in a box. Sell something.';
        }
        if (!wallet_take($userid, 'money', $b['price'])) {
            return 'It costs ' . money_formatter($b['price']) . ' and you do not have that on you.';
        }
        $out = loft_out($things);
        $at = count($out) < MCC_LOFT_OUT ? loft_spot($h['shape'], $out, $kind) : null;
        $got = ['userid' => $userid, 'kind' => $kind, 'col' => $col, 'placed' => $at === null ? 0 : 1, 'x' => $at[0] ?? 0, 'y' => $at[1] ?? 0, 'turn' => $at[2] ?? 0, 'how' => 'new', 'paid' => $b['price'], 'got' => time()];
        $got['id'] = $db->insert('v4_loft_things', $got);
        return null;
    });
}

/** Put a piece somewhere, or move it. With no place it goes to the first that fits. */
function loft_put(int $userid, int $id, ?int $x = null, ?int $y = null, int $turn = 0): ?string
{
    return loft_do($userid, function (array $h, array $things) use ($id, $x, $y, $turn): ?string {
        $t = $things[$id] ?? null;
        if ($t === null) {
            return 'That is not yours to move.';
        }
        $out = loft_out($things);
        if ($t['placed'] === 0 && count($out) >= MCC_LOFT_OUT) {
            return 'There are ' . MCC_LOFT_OUT . ' things standing about already. Box something first.';
        }
        if ($x === null || $y === null) {
            unset($out[$id]);
            [$x, $y, $turn] = loft_spot($h['shape'], $out, $t['kind']) ?? [-1, -1, 0];
            if ($x < 0) {
                return 'There is nowhere it fits. Box something, or move house.';
            }
        }
        $why = loft_fits($h['shape'], $out, $t['kind'], $x, $y, $turn, $id);
        if ($why === null && [$t['placed'], $t['x'], $t['y'], $t['turn']] !== [1, $x, $y, $turn]) {
            loft_remember($h, [$t]);
            loft_place($id, true, $x, $y, $turn);
        }
        return $why;
    });
}

/** Into a box. $all boxes everything. */
function loft_box(int $userid, int $id, bool $all = false): ?string
{
    return loft_do($userid, function (array $h, array $things) use ($id, $all): ?string {
        $go = $all ? loft_out($things) : (($things[$id]['placed'] ?? 0) === 1 ? [$things[$id]] : []);
        if (!$go) {
            return $all ? 'The room is bare already.' : 'That is not standing anywhere.';
        }
        loft_remember($h, $go);
        foreach ($go as $t) {
            loft_place($t['id'], false);
        }
        return null;
    });
}

/** Take back the last move that still makes sense. */
function loft_undo(int $userid): ?string
{
    return loft_do($userid, function (array $h, array $things) use ($userid): ?string {
        global $db;
        $undo = json_decode($h['undo'], true) ?: [];
        $kinds = array_column($things, 'kind', 'id');
        while ($last = array_pop($undo)) {
            $last = array_filter($last, fn (array $m): bool => isset($things[$m[0]]));      // sold or thrown out since
            $done = 0;
            foreach ($last as [$id]) {
                unset($things[$id]);
            }
            foreach ($last as [$id, $placed, $x, $y, $turn]) {
                $t = ['id' => $id, 'kind' => $kinds[$id], 'placed' => $placed, 'x' => $x, 'y' => $y, 'turn' => $turn];
                if ($placed === 0 || loft_fits($h['shape'], loft_out($things), $t['kind'], $x, $y, $turn) === null) {
                    loft_place($id, $placed === 1, $x, $y, $turn);
                    $things[$id] = $t;
                    $done++;
                }
            }
            if ($done > 0) {
                $db->exec('UPDATE `v4_lofts` SET `undo` = ? WHERE `userid` = ?', [json_encode($undo), $userid]);
                return null;
            }
        }
        return 'There is nothing to take back.';
    });
}

/** Sell a piece for part of what it cost, or throw out one that was given. $paid is the money. */
function loft_sell(int $userid, int $id, int &$paid = 0): ?string
{
    global $db;
    return loft_do($userid, function (array $h, array $things) use ($db, $userid, $id, &$paid): ?string {
        $t = $things[$id] ?? null;
        if ($t === null) {
            return 'You do not have that any more.';
        }
        if (loft_book()[$t['kind']]['yours'] || $t['how'] === 'won') {
            return 'That is not for sale at any price. Put it in a box if you cannot look at it.';
        }
        $paid = loft_resale($t);
        return $db->exec('DELETE FROM `v4_loft_things` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) === 1 && ($paid === 0 || wallet_give($userid, 'money', $paid)) ? null : 'The buyer walked away.';
    });
}

/** Paint or cover a piece again, for a tenth of its price. */
function loft_recolour(int $userid, int $id, int $col, int &$paid = 0): ?string
{
    global $db;
    return loft_do($userid, function (array $h, array $things) use ($db, $userid, $id, $col, &$paid): ?string {
        $t = $things[$id] ?? null;
        $b = loft_book()[$t['kind'] ?? ''] ?? null;
        if ($b === null || !isset($b['cols'][$col])) {
            return 'It does not come in that.';
        }
        if ($t['col'] === $col) {
            return 'It is that colour now.';
        }
        $paid = intdiv($b['price'], 10);
        if ($paid > 0 && !wallet_take($userid, 'money', $paid)) {
            return 'The upholsterer wants ' . money_formatter($paid) . '.';
        }
        $db->exec('UPDATE `v4_loft_things` SET `col` = ? WHERE `id` = ?', [$col, $id]);
        return null;
    });
}

/** Move to another shape: up for the difference in price, or back to one already paid for. What no longer fits goes into boxes. $said is told how many. */
function loft_move(int $userid, string $shape, int &$paid = 0, int &$boxed = 0): ?string
{
    global $db;
    if (!isset(MCC_LOFT_SHAPES[$shape])) {
        return 'There is no such address.';
    }
    $city = 0;
    $why = loft_do($userid, function (array $h, array $things) use ($db, $userid, $shape, &$paid, &$boxed, &$city): ?string {
        if ($h['shape'] === $shape) {
            return 'You live there.';
        }
        $n = loft_shape_no($shape);
        $paid = $n > $h['best'] ? loft_shape_price($shape, $h['best']) : 0;
        if ($paid > 0 && !wallet_take($userid, 'money', $paid)) {
            return 'They want ' . money_formatter($paid) . ' and you do not have that on you.';
        }
        $boxed = 0;
        $kept = [];
        $was = MCC_LOFT_SHAPES[$h['shape']];
        $is = MCC_LOFT_SHAPES[$shape];
        // rugs and tables first, so that what stands on them has something to stand on
        $out = loft_out($things);
        uasort($out, fn (array $a, array $b): int => array_search(loft_book()[$a['kind']]['layer'], MCC_LOFT_LAYERS, true) <=> array_search(loft_book()[$b['kind']]['layer'], MCC_LOFT_LAYERS, true) ?: $a['id'] <=> $b['id']);
        foreach ($out as $id => $t) {
            $r = loft_rect($t['kind'], $t['x'], $t['y'], $t['turn']);
            $x = $t['turn'] === 3 && $r[0] + $r[2] === $was['w'] ? $is['w'] - $r[2] : $t['x'];     // what stood against the right wall still does
            if (loft_fits($shape, $kept, $t['kind'], $x, $t['y'], $t['turn']) === null) {
                $kept[$id] = ['x' => $x] + $t;
                loft_place($id, true, $x, $t['y'], $t['turn']);
            } else {
                loft_place($id, false);
                $boxed++;
            }
        }
        $db->exec("UPDATE `v4_lofts` SET `shape` = ?, `best` = GREATEST(`best`, ?), `wall` = '', `floor` = '', `undo` = '' WHERE `userid` = ?", [$shape, $n, $userid]);
        $city = $h['city'];
        return null;
    });
    if ($why === null && $paid >= 1000000) {
        wire_post('money', $userid, 'has taken ' . lcfirst(MCC_LOFT_SHAPES[$shape]['name']), $city);
    }
    return $why;
}

/** New walls or a new floor. What the shape came with is free. */
function loft_finish(int $userid, string $what, string $key, int &$paid = 0): ?string
{
    global $db;
    $all = $what === 'wall' ? MCC_LOFT_WALLS : ($what === 'floor' ? MCC_LOFT_FLOORS : []);
    if (!isset($all[$key])) {
        return 'Nobody makes that.';
    }
    return loft_do($userid, function (array $h) use ($db, $userid, $what, $key, $all, &$paid): ?string {
        if ($h[$what] === $key) {
            return 'It is that already.';
        }
        $paid = MCC_LOFT_SHAPES[$h['shape']][$what] === $key ? 0 : $all[$key][1];
        if ($paid > 0 && !wallet_take($userid, 'money', $paid)) {
            return 'That is ' . money_formatter($paid) . ', and you do not have it on you.';
        }
        $db->exec($what === 'wall' ? 'UPDATE `v4_lofts` SET `wall` = ? WHERE `userid` = ?' : 'UPDATE `v4_lofts` SET `floor` = ? WHERE `userid` = ?', [$key, $userid]);
        return null;
    });
}

/** Have it all carried to the city the player is in. The view, the hour and the weather are that city's from then on. */
function loft_carry(int $userid, int &$paid = 0): ?string
{
    global $db;
    return loft_do($userid, function (array $h) use ($db, $userid, &$paid): ?string {
        $u = $db->row('SELECT `location`, `level` FROM `users` WHERE `userid` = ?', [$userid]);
        if ((int)$u['location'] === $h['city']) {
            return 'It is in this city already.';
        }
        $paid = days_share(MCC_LOFT_REMOVALS, (int)$u['level']);
        if (!wallet_take($userid, 'money', $paid)) {
            return 'The removal men want ' . money_formatter($paid) . ', and they want it first.';
        }
        $db->exec('UPDATE `v4_lofts` SET `city` = ? WHERE `userid` = ?', [(int)$u['location'], $userid]);
        return null;
    });
}

/** What it is called, and how the door stands. A name others read is short, plain text. */
function loft_plate(int $userid, string $typed, string $door): ?string
{
    global $db;
    if (!isset(MCC_LOFT_DOORS[$door])) {
        return 'A door is open or it is shut.';
    }
    $name = substr(trim((string)preg_replace('/[\x00-\x20\x7f-\xa0]+/', ' ', $typed)), 0, MCC_LOFT_NAME);
    return loft_do($userid, function (array $h) use ($db, $userid, $name, $door): ?string {
        if ($name !== '' && $name !== $h['name'] && (int)$db->value('SELECT `mailban` FROM `users` WHERE `userid` = ?', [$userid]) > 0) {
            return 'You are not allowed to write to people at the moment.';
        }
        $db->exec('UPDATE `v4_lofts` SET `name` = ?, `door` = ? WHERE `userid` = ?', [$name, $door, $userid]);
        return null;
    });
}

// ---- things that are not bought

/** What a player's deeds have earned and they have not carried home: kind => [have, need]. $counts from progress_all(). */
function loft_owed(array $things, array $counts): array
{
    $have = array_column($things, 'kind', 'kind');
    $out = [];
    foreach (loft_book() as $kind => $b) {
        if ($b['won'] !== null && !isset($have[$kind])) {
            $out[$kind] = [(int)($counts[$b['won'][0]] ?? 0), $b['won'][1]];
        }
    }
    return $out;
}

function loft_claim(int $userid, string $kind): ?string
{
    $won = loft_book()[$kind]['won'] ?? null;
    if ($won === null) {
        return 'Nobody is keeping that for you.';
    }
    return loft_do($userid, function (array $h, array $things) use ($userid, $kind, $won): ?string {
        if (in_array($kind, array_column($things, 'kind'), true)) {
            return 'You have it already.';
        }
        if (progress_get($userid, $won[0]) < $won[1]) {
            return 'You have not earned that yet.';
        }
        return loft_add($h, $things, $kind, 'won');
    });
}

/** Add a piece that was not paid for, in the room if it fits and in a box if not. The home must be held. Null, or why not. */
function loft_add(array $h, array $things, string $kind, string $how, int $by = 0, string $who = '', int $col = 0): ?string
{
    global $db;
    if (count($things) >= MCC_LOFT_MOST) {
        return 'There is no room for one more thing.';
    }
    $out = loft_out($things);
    $at = count($out) < MCC_LOFT_OUT ? loft_spot($h['shape'], $out, $kind) : null;
    $db->insert('v4_loft_things', ['userid' => $h['userid'], 'kind' => $kind, 'col' => $col, 'placed' => $at === null ? 0 : 1, 'x' => $at[0] ?? 0, 'y' => $at[1] ?? 0, 'turn' => $at[2] ?? 0, 'how' => $how, 'by_id' => $by, 'by_who' => $who, 'got' => time()]);
    return null;
}

/** For other parts of the game: hand a player a piece they have won. It cannot be sold. */
function loft_give(int $userid, string $kind): ?string
{
    if (!isset(loft_book()[$kind])) {
        return 'There is no such thing.';
    }
    loft_of($userid) ?? loft_open($userid);
    return loft_do($userid, fn (array $h, array $things): ?string => loft_add($h, $things, $kind, 'won'));
}

/** A line for another page, linking to the rooms. One query for somebody else's, none for your own. */
function loft_link(int $userid, bool $mine): string
{
    global $db;
    if ($mine) {
        return "<a href='loft.php'>Up to your rooms</a>: furnish them, and have people round.";
    }
    $door = $db->value('SELECT `door` FROM `v4_lofts` WHERE `userid` = ?', [$userid]);
    return $door === null ? '' : "<a href='loft.php?u={$userid}'>Go up to their rooms</a>" . ($door === 'latch' ? '. The door is on the latch.' : '.');
}
