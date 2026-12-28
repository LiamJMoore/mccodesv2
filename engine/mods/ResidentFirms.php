<?php
declare(strict_types=1);

/**
 * LMCodes: companies residents run, the people in them, and residents' stalls in the market.
 *
 * They are the companies of Business.php, closed each midnight by the same firm_settle(), with `npc` = 1 on the row, and they play by the players' rules: the
 * same prices and levels, the same six sizes, one company and one giant to an owner. Nothing here says how many there may be or who is to have the big one.
 *
 * WHO. About one resident in four (MCC_RESIDENT_MEANS_DRIVE) wants a name over a door. They put money by (v4_resident_means): a share of an ordinary day at their level, larger the
 *     more they want it, less what living costs, which is a part of what they have, and a larger one of a hoard (MCC_RESIDENT_MEANS_RICH): it pays to put it into a company. So what they own finds its own level and does not run away. Every few days they look
 *     round (resident_firm_think()): which trades could they pay for, how crowded is each, is anybody selling up. What they make of it depends on their head for business.
 * HOW MANY. A trade feeds so many (MCC_RESIDENT_FIRM_TRADE, for ten thousand residents), companies of players and of residents together. More than that and residents earn less, the weak ones first.
 *     A good judge stays out of a full trade and a poor one does not. At ten thousand it comes to some 300 companies.
 * WHO WORKS THERE. Residents at the posts, and beyond those a payroll of ordinary hands that grows with the trade and the size: ResidentHands.php.
 * WHO RISES. Head (resident_head()), drive, the trade they come from, money to begin with, weather, prices, mishaps. A good owner sets sensible prices, hires, mends, builds the next size when the last
 *     fortnight's books say it would pay for itself (resident_firm_grow()), trades up, and with luck has a giant. A few want it more than they can judge it and put everything they have into the next size (resident_firm_bold()): that
 *     makes some of the biggest names and a good many of the bankrupt. One in three is slack: dear, dirty, and looks in every fifth day. They go behind with the rent and go bankrupt, sell up at a loss, or
 *     are bought by a rival. tools/dev/resident_days.py plays sixty days of it with the game's own code: most stay small, a handful reach the sixth size, and what residents own altogether stays where it was.
 *
 * WHAT KEEPS PLAYERS SAFE
 *   - They take nothing from a player's company. They are left out of both sums of how crowded a trade is (firm_market(), firm_days_make()), so sales and prices are what they would be without them,
 *     and out of the list of who earned most, tenders, contracts, sales and rough business. tests/v4/resident_firms.py proves the first on two copies of the same week. It goes the other way only: a player who
 *     opens takes trade from residents. They drill in water of their own, and never bid for a plot.
 *   - The best company can always be a player's. Residents clean no money, sell nothing by contract, have nothing of their own make on the shelf, get no city work, and at a post they are worth less than a player.
 *   - No player can get at their money. What they put by, wages included, is in no pocket and in no bank: it cannot be mugged, burgled, borrowed, bid for or won, and no company of theirs can be bought by a player.
 *   - A player can have a post in one. The wage is new money for no work, so it is small: a hired hand's, and never more than MCC_RESIDENT_POST_PAY percent
 *     of an ordinary day at their level (about $550 at level 5, $3,500 at 20, $11,000 at 50). It goes up and down with the level, once a day (resident_firm_look()). No other raises, and thanks without money. MCC_RESIDENT_POSTS players in a small company and one more for each size;
 *     nobody who shares a computer or an address with another who has such a post; and whoever is away for MCC_RESIDENT_POST_AWAY seconds makes way.
 *     Residents fill every post nobody else holds, and one of them goes when a player wants theirs: resident_firm_answer() makes the place in the same breath as it says yes, so a post full of
 *     residents counts as free (resident_firm_free()) for as many players as the company has room for. Nor do their wages stand in a player's way: the till has to carry the players
 *     (resident_firm_room()), and as many residents as it cannot carry as well go, at whatever post.
 *
 * WHAT IT COSTS. All of it is done by resident_firms_step(), once a minute, outside a resident's turn: closing a day may have to wait for the day's prices to be made, and a player who works there must get the credit.
 * Each step works through what is due, most pressing first, for MCC_RESIDENT_FIRM_MS milliseconds. A day of one company takes about ten on a busy machine, so three hundred are closed by two in the morning.
 *
 * FOR OTHERS TO CALL: resident_firms_top(), resident_richest(), resident_head(), resident_firm_open(), resident_firm_places().
 */
const MCC_RESIDENT_FIRM_MS = 60;           // a step stops taking on work after this long. For the host's sake
const MCC_RESIDENT_FIRM_LEAST = 20;        // fewer residents than this have no use for companies
/** How many ordinary companies of a trade ten thousand residents keep busy; with fewer residents, so much less. Small and cheap ones most, as anywhere. */
const MCC_RESIDENT_FIRM_TRADE = ['stand' => 28, 'cart' => 27, 'garage' => 24, 'laundry' => 21, 'press' => 17, 'brewery' => 15, 'club' => 15, 'trucks' => 13, 'studio' => 10, 'ships' => 9, 'mine' => 5, 'airline' => 5, 'casino' => 5, 'rig' => 4];
const MCC_RESIDENT_FIRM_BITE = 0.9;        // how sharply more than that is felt. Players' trades are kinder (MCC_FIRM_MARKET)
const MCC_RESIDENT_FIRM_SPARE = 0.7;       // and a corner of each trade that is there however few they are
const MCC_RESIDENT_MEANS_DRIVE = 75;       // residents with at least this much drive put money by for a company
const MCC_RESIDENT_MEANS_SHARE = [5, 5];   // percent of an ordinary day put by: so much, and one more for each so much drive
const MCC_RESIDENT_MEANS_LIVING = [3.0, 67];       // percent of what they have that a day costs them: so much, less one for each so much drive
const MCC_RESIDENT_MEANS_RICH = [6000000, 3];      // and percent a day of what is over so many dollars: a house, a cook, a cousin with an idea. The less of it the more Old Man Harrow asks, and none at his usual rate. Money that is put into a company does not go that way
const MCC_RESIDENT_MEANS_SEED = 400;       // residents looked at in one step for whether they are the kind
const MCC_RESIDENT_THINK = [3, 9, 21];     // days between one look round and the next, for somebody without a company; and the longest before the first, or a new city would open two hundred in a day
const MCC_RESIDENT_FIRM_STUCK = 3600;      // one that cannot be seen to is left this long, and the others get their turn
const MCC_RESIDENT_POSTS = 2;              // players in a company of size 1; one more for every size
const MCC_RESIDENT_POSTS_FREE = 4;         // places there are for players at any time. With fewer, somebody opens another company this minute
const MCC_RESIDENT_POST_PAY = 4;           // percent of ordinary_day()
const MCC_RESIDENT_POST_AWAY = 48 * 3600;
const MCC_RESIDENT_ANSWER = [120, 13];     // an answer comes after this many seconds, and up to so many minutes more
const MCC_RESIDENT_FIRM_OLD = [21, 45];    // days open before a bad one closes, and before a good one may
const MCC_RESIDENT_FIRM_LENT = 20;         // percent of the opening price that an owner puts in to keep one going before it is left to its creditors
const MCC_RESIDENT_FIRM_ENOUGH = 300;      // after that, one day in so many its owner has had enough of it; twice as rare for one with drive
const MCC_RESIDENT_FIRM_GAIN = 0.03;       // profit in the last fortnight, as a share of an ordinary day's takings, that says a company does well enough to build on
const MCC_RESIDENT_FIRM_BACK = 45;         // days in which a building has to pay for itself, and one more for each point of drive
const MCC_RESIDENT_FIRM_WITH = 75;         // percent of what it costs to run a place that grows with its size. The rest is one door, one sign and one owner, however big it is
const MCC_RESIDENT_FIRM_BOLD = [92, 60];   // an owner with at least so much drive and at most so much head for business overreaches
const MCC_RESIDENT_FIRM_LOW = 3;           // a standing this low, two weeks running
const MCC_RESIDENT_FIRM_DOWN = 3;          // days' notice
const MCC_RESIDENT_FIRM_SALE = [60, 85];   // percent of what went into it that a failing one is offered for, and a sound one. Closing it would fetch MCC_FIRM_CLOSE_PERCENT
const MCC_RESIDENT_FIRM_KEEP = 60;         // days a closed one stays on file, and the books of an open one. Its diary is kept for half of that
/** The trades somebody's own work has taught them something about: worth MCC_RESIDENT_HEAD_TRADE points of head there. */
const MCC_RESIDENT_HEAD_TRADE = 12;
const MCC_RESIDENT_FIRM_KNOWS = ['docks' => ['ships', 'trucks'], 'bar' => ['club', 'brewery'], 'books' => ['laundry'], 'cab' => ['garage', 'trucks', 'airline'], 'tailor' => ['laundry'], 'grease' => ['garage', 'airline'], 'nurse' => ['laundry'], 'press' => ['press', 'stand'],
    'watch' => ['mine'], 'fence' => ['stand'], 'cards' => ['casino'], 'broker' => ['mine', 'rig'], 'pawn' => ['casino'], 'boxer' => ['club'], 'butcher' => ['cart'], 'organ' => ['studio']];
/** What a trade calls itself, and the places it may be called after when the owner's own name is not good enough. */
const MCC_RESIDENT_FIRM_NAMES = ['stand' => ['News', 'Papers', 'Corner', 'Kiosk', 'Late Edition'], 'cart' => ['Franks', 'Hot Dogs', 'Grill', 'Onions', 'Bangers', 'Buns'], 'garage' => ['Garage', 'Motors', 'Cars', 'Repairs', 'Spanners', 'Tyres'],
    'laundry' => ['Laundry', 'Linen', 'Wash', 'Starch', 'Sheets', 'Suds'], 'press' => ['Press', 'Print', 'Type', 'Printers', 'Ink', 'Books'], 'brewery' => ['Brewery', 'Ales', 'Beers', 'Stout', 'Barrels', 'Porter'],
    'club' => ['Ballroom', 'Club', 'Halls', 'Rooms', 'Palais', 'Lounge'], 'trucks' => ['Haulage', 'Trucks', 'Carts', 'Freight', 'Carriers', 'Wheels'], 'studio' => ['Pictures', 'Films', 'Reels', 'Studios', 'Screen', 'Features'],
    'ships' => ['Shipping', 'Line', 'Ships', 'Steamers', 'Cargo', 'Packets'], 'mine' => ['Mines', 'Ore', 'Shafts', 'Mining', 'Metals', 'Deeps'], 'airline' => ['Airways', 'Air', 'Wings', 'Airline', 'Flights', 'Skies'],
    'casino' => ['Casino', 'Tables', 'Wheel', 'Rooms', 'Odds', 'Salon'], 'rig' => ['Oil', 'Drilling', 'Offshore', 'Wells', 'Crude', 'Rigs']];
const MCC_RESIDENT_FIRM_PLACES = ['Anvil', 'Backwater', 'Beacon', 'Bellrope', 'Blackbird', 'Bridge End', 'Candle', 'Causeway', 'Chimney', 'Cinder', 'Clocktower', 'Cobble', 'Copper', 'Crane', 'Crossroads', 'Dockside', 'Dovecote', 'East Gate', 'Ferry', 'Fishmarket', 'Foghorn', 'Foundry', 'Four Winds', 'Gaslight',
    'Granary', 'Half Moon', 'Harbour', 'High Tide', 'Horseshoe', 'Ironbridge', 'Lamplight', 'Lantern', 'Last Stop', 'Lockgate', 'Long Pier', 'Low Road', 'Magpie', 'Marker', 'Milestone', 'Mill Lane', 'Moorhen', 'Nine Elms', 'Northside', 'Old Mint', 'Orchard', 'Overpass', 'Paper Moon', 'Pigeon', 'Pontoon', 'Quayside', 'Red Door',
    'Ropewalk', 'Saltmarsh', 'Sawmill', 'Seven Steps', 'Signal', 'Silver Key', 'Slipway', 'Southbank', 'Stationers', 'Switchback', 'Tannery', 'Three Bells', 'Tidewater', 'Tollgate', 'Tramway', 'Turnstile', 'Two Rivers', 'Underbridge', 'Viaduct', 'Waterside', 'Weathervane', 'Wharf', 'Windmill'];
const MCC_RESIDENT_FIRM_CARDS = ['Help wanted. Ask inside, and wipe your feet.', 'Place going. No references looked at closely.', 'Somebody wanted who turns up.', 'Steady work. The last one left for his health, not ours.', 'Hands wanted. Two of them, attached.', 'Vacancy. Early riser preferred, any riser considered.',
    'Wanted: a pair of hands. The head is optional.', 'There is a stool going. It was his. Do not ask.', 'Honest work, for the most part. Apply at the side.', 'We need one more, or two of you if you are small.', 'Experience helps. So does turning a blind eye.', 'Position open. So is the window, mind your head.',
    'No time wasters. We waste our own.', 'Start tonight. Ask tomorrow why.', 'Must like people, or hide it.', 'Two places, one coat hook. First come.', 'We pay on time. Ask anybody but Friday\'s man.', 'Good prospects, small window.'];
const MCC_RESIDENT_STALLS = [125, 80];     // residents for each stall of theirs, and the most the directory has room for beside players'
const MCC_RESIDENT_STALL_LINES = 5;
const MCC_RESIDENT_STALL_NAMES = ['tailor' => ['Offcuts', 'Buttons and Thread'], 'fence' => ['Nearly New', 'Found Things'], 'pawn' => ['Unclaimed', 'Second Chances'], 'butcher' => ['Counter', 'Cold Cuts'], 'grease' => ['Spares', 'Nuts and Bolts']];

resident_house_step('firms', 50, 'resident_firms_step');
resident_on_depart('resident_firms_depart');
resident_does('firm', 0, fn (): bool => false, 'At their own company, counting the till');      // never drawn: resident_firm_look() says it of an owner
resident_does('stall', ['tailor' => 2, 'fence' => 2, 'pawn' => 2, 'butcher' => 1, 'grease' => 1], fn (array $r, array $u): bool => resident_stall($r, $u), 'Minding their stall');

/* ---- the trades, and what there is to live on in each ---- */

/** How many residents there are, for the trades and the stalls. Residents.php counts them once for everybody, if it can. */
function resident_firm_here(): int
{
    global $db;
    return function_exists('resident_here_count') ? resident_here_count() : (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
}

/** What the trades look like now, asked once a step: ['here' => residents, 'pull' => kind => trade after its customers, in ordinary companies]. Players' companies are in it: it is residents who make room for them. */
function resident_firm_trades(): array
{
    global $db;
    return $GLOBALS['mcc_resident_trades'] ??= ['here' => resident_firm_here(),
        'pull' => array_map(fn (string $n): float => (int)$n / 100, array_column($db->all("SELECT `kind`, SUM(`pull`) AS `n` FROM `v4_firms` WHERE `state` = 'open' GROUP BY `kind` ORDER BY `kind`"), 'n', 'kind'))];
}

/** How many ordinary companies of a trade so many residents keep busy. */
function resident_firm_feeds(string $kind, int $here): float
{
    return $here < MCC_RESIDENT_FIRM_LEAST ? 0.0 : MCC_RESIDENT_FIRM_TRADE[$kind] * $here / 10000;
}

/** What is left for each company of residents in a trade, 1 for all of it, if there were $more on top of those there are. */
function resident_firm_crowd(string $kind, float $more = 0.0): float
{
    $t = resident_firm_trades();
    return min(1.0, (resident_firm_feeds($kind, $t['here']) + MCC_RESIDENT_FIRM_SPARE) / max(0.1, ($t['pull'][$kind] ?? 0) + $more)) ** MCC_RESIDENT_FIRM_BITE;
}

/** The day as one of their companies meets it: a market of their own, and for a maker the city pays that much less too. Nothing is written down that a player's company reads.
 * $city: where it is, for how trade is there and what the city asks (Economy.php). $alone: nobody but residents is in it; where a player has a post, bad times and dear ones pass it by. */
function resident_firm_env(string $kind, array $env, int $city = 0, bool $alone = true): array
{
    $trade = econ_trade($city);
    $fees = econ_fees($city);
    $env['crowd'] = resident_firm_crowd($kind) * ($alone ? $trade : max(1.0, $trade));
    if (($fees = $alone ? $fees : min(1.0, $fees)) !== 1.0) {
        $env['fees'] = $fees;
    }
    if (($good = MCC_FIRMS[$kind]['makes']) !== null) {
        $env['price'][$good] *= $env['crowd'];
    }
    return $env;
}

/* ---- the people who want one ---- */

/** A head for business, 1 to 100, and a little more in a trade they know. Worked out from their number like resident_drive(), and nothing to do with it: plenty of people want it badly and are no good at it. */
function resident_head(int $id, string $kind = '', string $trade = ''): int
{
    return min(100, 1 + (crc32("head/{$id}") & 0x3fffffff) % 100 + (in_array($kind, MCC_RESIDENT_FIRM_KNOWS[$trade] ?? [], true) ? MCC_RESIDENT_HEAD_TRADE : 0));
}

/** What somebody of this level and drive makes and spends in a day: [money put by, the part of what they have that goes on living]. */
function resident_means_day(int $id, int $level): array
{
    $drive = resident_drive($id);
    return [ordinary_day(max(1, $level)) * (MCC_RESIDENT_MEANS_SHARE[0] + $drive / MCC_RESIDENT_MEANS_SHARE[1]) / 100, (MCC_RESIDENT_MEANS_LIVING[0] - $drive / MCC_RESIDENT_MEANS_LIVING[1]) / 100];
}

/** What somebody has to begin with: what a life like theirs comes to, and luck. Some had an aunt. */
function resident_means_first(int $id, int $level): int
{
    [$in, $out] = resident_means_day($id, $level);
    return (int)($in / $out * exp(0.8 * max(-2.0, min(2.0, firm_swing())) - 0.3));
}

/**
 * What somebody has put by, brought up to this minute: what came in since it was last looked at, less what they lived on. Keep it with resident_means_keep(), in the same transaction: the row is held
 * until then, or a wage that came in between would be written over. A company is locked before its owner's or its people's money, never after.
 */
function resident_means(int $id, int $level): array
{
    global $db;
    $is = $db->value('SELECT 1 FROM `v4_resident_means` WHERE `userid` = ?', [$id]) !== null;       // a row that is not there is not held: that would hold up everybody new on either side of it
    $p = array_map('intval', ($is ? $db->row('SELECT * FROM `v4_resident_means` WHERE `userid` = ? FOR UPDATE', [$id]) : null) ?? ['userid' => $id, 'saved' => 0, 'worth' => 0, 'at' => time(), 'next' => 0, 'opened' => 0, 'failed' => 0]);
    if ($p['next'] === MCC_HANDS_NEVER) {                                // what a hand has put by out of a wage. Whoever asks here has other plans for them now
        $p['saved'] = (int)($p['saved'] * exp(-MCC_HANDS_LIVING / 100 * econ_living_of($id) * max(0, time() - $p['at']) / 86400));
        [$p['at'], $p['next']] = [time(), 0];
        return $p;
    }
    [$in, $out] = resident_means_day($id, $level);
    $living = econ_living_of($id);
    $out *= $living > 1.0 && harrow_spared([$id]) ? 1.0 : $living;       // whoever may have to keep a company with a player in it open does not pay dear bread out of what that would take
                                          // here and not there: what Old Man Harrow asks goes by the usual, whatever bread costs
    $days = max(0, time() - $p['at']) / 86400;
    $p['saved'] = max(0, (int)($in / $out + ($p['saved'] - $in / $out) * exp(-$out * $days)));
    [$rich, $more] = MCC_RESIDENT_MEANS_RICH;
    $more *= max(0, 1 - harrow_rate() / MCC_HARROW_FAIR);                // Old Man Harrow has his part of a hoard already (harrow_man_bill()): it goes the one way or the other, not both
    $p['saved'] = $p['saved'] > $rich ? $rich + (int)(($p['saved'] - $rich) * exp(-$more / 100 * $days)) : $p['saved'];
    $p['at'] = time();
    return $p;
}

function resident_means_keep(array $p): void
{
    global $db;
    $db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`, `opened`, `failed`) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `saved` = VALUES(`saved`), `worth` = VALUES(`worth`), `at` = VALUES(`at`), `next` = VALUES(`next`), `opened` = VALUES(`opened`), `failed` = VALUES(`failed`)',
        [$p['userid'], max(0, $p['saved']), max(0, $p['worth']), $p['at'], $p['next'], $p['opened'], $p['failed']]);
}

/** Some minute of their waking hours so many days from now. */
function resident_firm_next(int $starts, int $days): int
{
    return strtotime(date('Y-m-d', time()) . " +{$days} days") + $starts * 3600 + random_int(0, (MCC_RESIDENT_AWAKE - 1) * 3600);
}

/** The next few hundred residents, for whether they are the kind who puts money by for a company. $m['means'] is how far this has got; once round takes half an hour, and begins again the next day for those who have come since. */
function resident_means_seed(array &$m): void
{
    global $db;
    $rows = $db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`starts`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` > ? AND `r`.`state` = 1 ORDER BY `r`.`userid` LIMIT ' . MCC_RESIDENT_MEANS_SEED, [(int)($m['means'] ?? 0)]);
    $new = [];
    foreach ($rows as $r) {
        if (resident_drive((int)$r['userid']) >= MCC_RESIDENT_MEANS_DRIVE) {
            $has = resident_means_first((int)$r['userid'], (int)$r['level']);
            array_push($new, (int)$r['userid'], $has, $has, time(), resident_firm_next((int)$r['starts'], random_int(0, MCC_RESIDENT_THINK[2])));
        }
    }
    if ($new) {
        // one who had a wage before this came round keeps that too, and begins to look about like the rest
        $only = '`next` = ' . MCC_HANDS_NEVER;
        $db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES ' . implode(', ', array_fill(0, intdiv(count($new), 5), '(?, ?, ?, ?, ?)'))
            . " ON DUPLICATE KEY UPDATE `saved` = `saved` + IF({$only}, VALUES(`saved`), 0), `worth` = `worth` + IF({$only}, VALUES(`worth`), 0), `at` = IF({$only}, VALUES(`at`), `at`), `next` = IF({$only}, VALUES(`next`), `next`)", $new);
    }
    $m['means'] = count($rows) < MCC_RESIDENT_MEANS_SEED ? 0 : (int)end($rows)['userid'];
    if ($m['means'] === 0) {
        $m['means_day'] = firm_today();
    }
}

/* ---- the minute ---- */

/** The most a post in one of them pays a player of this level a day. */
function resident_post_wage(string $kind, string $post, int $level): int
{
    return max(1, min(MCC_FIRMS[$kind]['posts'][$post][4], (int)(ordinary_day(max(1, $level)) * MCC_RESIDENT_POST_PAY / 100)));
}

/** Do one thing for one company ('f12'), one asker ('a34') or one owner ('o56'). If it cannot be done it is noted, and left for an hour: tried first every time, it would keep all the others waiting for good. */
function resident_firm_try(array &$m, string $which, callable $do): void
{
    if (isset($m['stuck'][$which])) {
        return;
    }
    try {
        $do();
    } catch (Throwable $e) {
        $held = str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');      // somebody else has the row: ordinary, and soon over
        $m['stuck'][$which] = time() + ($held ? 60 : MCC_RESIDENT_FIRM_STUCK);
        if (!$held) {
            error_log("Residents: {$which}: " . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
    }
}

/**
 * What wants doing at the residents' companies, the most pressing first, until the time is up: whoever has asked for a post, doors to shut, days to close, places to give up, and people who look round,
 * at a company they have or for one. $m['firm']: nobody who has none opens one before then.
 */
function resident_firms_step(array &$m, float $ms = MCC_RESIDENT_FIRM_MS): void
{
    global $db;
    $now = time();
    $today = firm_today();
    $until = microtime(true) + $ms / 1000;
    $left = fn (): bool => microtime(true) < $until;
    unset($GLOBALS['mcc_resident_trades']);
    $m['stuck'] = array_filter($m['stuck'] ?? [], fn (int $until): bool => $until > $now);
    foreach ($db->all("SELECT `a`.* FROM `v4_firm_asks` AS `a` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `a`.`firm` AND `f`.`npc` = 1 WHERE `a`.`side` = 'asks' AND `a`.`at` + ? + 60 * MOD(`a`.`id` * 5, ?) <= ? ORDER BY `a`.`at` LIMIT 10", [...MCC_RESIDENT_ANSWER, $now]) as $a) {
        resident_firm_try($m, 'a' . $a['id'], fn () => resident_firm_answer($a));
    }
    // each of these takes one at least, however long the last took, and then as many as there is time for: 40 is more than there ever is
    $doors = $db->all("SELECT `f`.`id` FROM `v4_firms` AS `f` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `f`.`owner` WHERE `f`.`npc` = 1 AND `f`.`state` IN ('open', 'quiet') AND (`f`.`state` = 'quiet' OR `r`.`state` IS NULL OR `r`.`state` <> 1) ORDER BY `f`.`id` LIMIT 40");
    foreach ($doors as $n => $f) {
        if ($n === 0 || $left()) {
            resident_firm_try($m, 'f' . $f['id'], fn () => resident_firm_shut((int)$f['id']));
        }
    }
    $behind = array_filter($db->all("SELECT `id`, `day` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `day` < ? ORDER BY `day`, `id` LIMIT " . (40 + count($m['stuck'])), [$today - 1]), fn (array $f): bool => !isset($m['stuck']['f' . $f['id']]));
    foreach (array_values($behind) as $n => $f) {
        if ($n > 0 && !$left()) {
            break;
        }
        resident_firm_try($m, 'f' . $f['id'], function () use ($db, $f): void {
            firm_settle((int)$f['id'], 1);                               // one day at a time: a second that could not be closed would lose the first one's credit
            if ($db->value("SELECT 1 FROM `v4_firms` WHERE `id` = ? AND `state` = 'open' AND `day` = ?", [(int)$f['id'], (int)$f['day']]) !== null) {
                throw new RuntimeException('its day does not close');
            }
        });
    }
    foreach ($left() ? $db->all('SELECT `s`.`userid`, `s`.`firm` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `f`.`npc` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` <> 0 AND `u`.`laston` < ? AND `s`.`since` < ? LIMIT 5', [$now - MCC_RESIDENT_POST_AWAY, $now - MCC_RESIDENT_POST_AWAY]) : [] as $s) {
        resident_firm_try($m, 'f' . $s['firm'], fn () => resident_firm_let_go((int)$s['firm'], (int)$s['userid']));
    }
    if ($behind && !$left()) {
        return;                                                          // the books first: an owner looks at last night's figures
    }
    // anybody can have a post, from level 1, so there are always some to be had: then nobody waits until a resident has the money (a clock set a day off or more is somebody's who wants none opened)
    if ((int)($m['firm'] ?? 0) < $now + 86400 && resident_firm_posts_free() < MCC_RESIDENT_POSTS_FREE && resident_firm_trades()['here'] >= MCC_RESIDENT_FIRM_LEAST) {
        resident_firm_open();
    }
    $open = (int)($m['firm'] ?? 0) <= $now;
    $own = 'EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `p`.`userid`)';
    foreach ($db->all('SELECT `p`.`userid` FROM `v4_resident_means` AS `p` WHERE `p`.`next` <= ? ' . ($open ? '' : "AND {$own} ") . 'ORDER BY `p`.`next` LIMIT 40', [$now]) as $n => $p) {
        if ($n > 0 && !$left()) {
            return;
        }
        resident_firm_try($m, 'o' . $p['userid'], fn () => resident_firm_think((int)$p['userid'], $open));
    }
    if (!$left()) {
        return;
    }
    if ((int)($m['hands'] ?? 0) > 0) {
        resident_hands_tidy($m);
    } elseif ((int)($m['means'] ?? 0) > 0 || (int)($m['means_day'] ?? 0) < $today) {
        resident_means_seed($m);
    } elseif ((int)($m['firm_day'] ?? 0) < $today) {
        $m['firm_day'] = $today;
        resident_firms_tidy($m);
    }
}

/** Once a day: what has been closed for long is forgotten, and whose company is the biggest is noted when that changes. */
function resident_firms_tidy(array &$m): void
{
    global $db;
    $gone = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'closed' AND `day` < ? ORDER BY `day` LIMIT 40", [firm_today() - MCC_RESIDENT_FIRM_KEEP]), 'id'));
    if ($gone) {
        $in = implode(', ', $gone);
        foreach (['v4_firm_books' => 'firm', 'v4_firm_weeks' => 'firm', 'v4_firm_log' => 'firm', 'v4_firm_owed' => 'firm', 'v4_firms' => 'id'] as $table => $col) {
            $db->exec("DELETE FROM `{$table}` WHERE `{$col}` IN ({$in})");
        }
    }
    $m['hands'] = 1;                                                     // the payrolls from the next step on, a few hundred people at a time
    $top = resident_firms_top(1)[0] ?? null;
    if ($top !== null && $top['id'] !== (int)($m['firm_top'] ?? 0)) {
        if (isset($m['firm_top']) && $top['worth'] >= 1000000) {
            power_note('firm', 'biggest', "{$top['name']}, which belongs to {$top['username']}, is now the biggest company any resident has.", ['weight' => 3, 'who' => $top['owner'], 'firm' => $top['id'], 'city' => $top['city'], 'amount' => $top['worth']]);
            sway_give($top['owner'], 15);
        }
        $m['firm_top'] = $top['id'];
    }
}

/* ---- looking round ---- */

/** One of them looks round: at what they have, and then for what they might. In transactions of its own, one for each company. */
function resident_firm_think(int $id, bool $open = true): void
{
    global $db;
    firm_world();                                                        // today's prices are made now, if nobody has made them: never inside a transaction
    foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1 AND `state` = 'open' ORDER BY `id`", [$id]) as $f) {
        resident_firm_look((int)$f['id']);
    }
    $db->transaction(function () use ($db, $id, $open): void {
        $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`maxwill`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$id]);
        if ($u === null) {
            $db->exec('DELETE FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
            return;
        }
        $drive = resident_drive($id);
        $own = [];
        foreach ($db->all("SELECT `id`, `class` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1 AND `state` = 'open' ORDER BY `id`", [$id]) as $f) {
            $own[(int)$f['class']] = firm_get((int)$f['id'], true);
        }
        $p = resident_means($id, (int)$u['level']);
        // nobody opens a shop from the chair at City Hall (lives_hall())
        $fit = (int)$u['hospital'] === 0 && (int)$u['jail'] === 0 && $db->value('SELECT 1 FROM `v4_hall_terms` WHERE `week` = ? AND `userid` = ? AND `ousted` = 0 LIMIT 1', [turf_week(), $id]) === null;
        $sound = !array_filter($own, fn (array $f): bool => !resident_firm_well($f) || !empty($f['st']['down']) || (int)($f['st']['arrears'] ?? 0) > 0 || time() - $f['opened'] < 14 * 86400);
        if ($fit && ($own || $open) && $sound) {
            if (!resident_firm_shop($u, $p, $own)) {
                foreach ([2, 1] as $class) {
                    if (!isset($own[$class]) && ($kind = resident_firm_choose($u, $p['saved'], $class)) !== '' && ($new = resident_firm_found($u, $p, $kind)) > 0) {
                        $own[$class] = firm_get($new, true);
                        break;
                    }
                }
            }
            if (isset($own[1]) && empty($own[1]['st']['down']) && random_int(1, 2000) <= $drive && ($kind = resident_firm_choose($u, $p['saved'], 1)) !== '' && MCC_FIRMS[$kind]['price'] >= 1.2 * firm_worth($own[1]) && MCC_FIRMS[$kind]['price'] > MCC_FIRMS[$own[1]['kind']]['price']
                && !array_filter(resident_firm_people($own[1]['id']), fn (array $x): bool => (int)$x['user_level'] !== 0)) {      // not over the head of a player who works there
                resident_firm_down($own[1], ', to go in for something bigger', 1);
                firm_save($own[1]);
            }
        }
        resident_firm_flaunt($u, $p);
        $p['worth'] = $p['saved'] + array_sum(array_map(fn (array $f): int => firm_worth($f) + $f['till'], $own));
        $p['next'] = resident_firm_next((int)$u['starts'], $own ? 1 : ($p['opened'] > 0 && $p['worth'] >= 25000 ? random_int(2, 5) : max(1, (int)(random_int(MCC_RESIDENT_THINK[0], MCC_RESIDENT_THINK[1]) * (175 - $drive) / 75 / king_ear($id)))));       // and somebody with clout hears of things sooner
        resident_means_keep($p);
    });
}

/** Which trade somebody would go into with so much money, or '' for none of them. $class: 1 for a company, 2 for a giant. They take the biggest that looks worth it, more or less; a good head for business sees how crowded a trade is, a poor one is out by a good deal. */
function resident_firm_choose(array $u, int $saved, int $class): string
{
    [$best, $most] = ['', 0.0];
    foreach (MCC_RESIDENT_FIRM_TRADE as $kind => $_) {
        $k = MCC_FIRMS[$kind];
        if ($k['class'] !== $class || (int)$u['level'] < $k['level'] || $k['price'] * 1.2 > $saved) {
            continue;
        }
        $looks = resident_firm_looks((int)$u['userid'], $kind, $u['trade'], 1.0);
        $like = $looks * sqrt($k['price'] / $saved) * random_int(70, 130) * (in_array($kind, MCC_RESIDENT_FIRM_KNOWS[$u['trade']] ?? [], true) ? 1.3 : 1);
        if ($looks >= 0.87 && $like > $most) {
            [$best, $most] = [$kind, $like];
        }
    }
    return $best;
}

/** What somebody makes of a trade: what would be left for them in it with $more companies there, as well as they can judge. */
function resident_firm_looks(int $id, string $kind, string $trade, float $more): float
{
    return resident_firm_crowd($kind, $more) + (100 - resident_head($id, $kind, $trade)) * random_int(-100, 100) / 60000;
}

/** Somebody who has the money looks at what is for sale: a failing company, or that of an owner who is moving on. Whoever has a smaller one of the class gives it up for a much better one, unless players work there. $own is class => company. */
function resident_firm_shop(array $u, array &$p, array &$own): bool
{
    global $db;
    foreach ($db->all('SELECT * FROM `v4_firm_sales` WHERE `price` <= ? AND `until` >= ? ORDER BY `price` DESC LIMIT 12', [(int)($p['saved'] * 0.85), firm_today()]) as $s) {
        $class = (int)$s['class'];
        $had = $own[$class] ?? null;
        if (MCC_FIRMS[$s['kind']]['level'] > (int)$u['level'] || random_int(1, 2) === 1 || resident_firm_looks((int)$u['userid'], $s['kind'], $u['trade'], 0.0) < 0.85) {
            continue;
        }
        if ($had !== null) {
            $f = firm_get((int)$s['firm']);
            if ($f === null || firm_worth($f) < 1.5 * firm_worth($had) || array_filter(resident_firm_people($had['id']), fn (array $x): bool => (int)$x['user_level'] !== 0)) {
                continue;
            }
            if (resident_firm_hands_over((int)$s['firm']) === null) {
                continue;
            }
            resident_firm_shut($had['id'], true, $p);
        }
        if (($f = resident_firm_buy($u, $p, (int)$s['firm'], (int)$s['price'])) !== null) {
            $own[$class] = $f;
            return true;
        }
        if ($had !== null) {
            unset($own[$class]);
            return true;
        }
    }
    return false;
}

/** The company, locked, if it can change hands today: for sale, open, and nothing owed in wages that the till cannot pay. */
function resident_firm_hands_over(int $firm): ?array
{
    $f = firm_get($firm, true);
    if ($f === null || !$f['npc'] || $f['state'] !== 'open' || empty($f['st']['down']) || $f['owner'] === null) {
        return null;
    }
    if (firm_pay_owed($f) > 0) {
        firm_save($f);                                       // whether it is sold or not, that money has left the till
    }
    return firm_owed_total($firm) > 0 ? null : $f;
}

/** One buys another's company: the machines, the people and the name for $price, with an empty till, as between players. */
function resident_firm_buy(array $u, array &$p, int $firm, int $price): ?array
{
    global $db;
    $id = (int)$u['userid'];
    $f = $price > $p['saved'] ? null : resident_firm_hands_over($firm);
    if ($f === null || $f['owner'] === $id) {
        return null;
    }
    $seller = $f['owner'];
    // the key allows one of a class to an owner, here as for players
    if ($db->exec('UPDATE IGNORE `v4_firms` SET `owner` = ? WHERE `id` = ? AND `owner` = ?', [$id, $firm, $seller]) !== 1) {
        return null;
    }
    $p['saved'] += resident_firm_quits($id, $f);
    $db->exec('DELETE FROM `v4_firm_sales` WHERE `firm` = ?', [$firm]);
    $s = $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$seller]);
    $theirs = resident_means($seller, (int)$s['level']);
    $theirs['saved'] += max(0, $price + $f['till'] - (int)($f['st']['arrears'] ?? 0));
    resident_means_keep($theirs);
    firm_book($firm, ['drawn' => $f['till']]);
    $p['saved'] -= $price;
    $p['opened']++;
    $f['owner'] = $id;
    $f['till'] = $f['st']['arrears'] = $f['st']['short'] = 0;
    unset($f['st']['down'], $f['st']['bust'], $f['st']['lent']);
    $f['st']['from'] = firm_today();
    resident_firm_owner($f, $u['trade']);
    resident_firm_put($f, $p, resident_firm_float($f, firm_reserve($firm)), 0.4);
    resident_firm_run($f);
    resident_firm_card($f);
    firm_save($f);
    firm_note($firm, ['Under new management: ' . $u['username'] . '.']);
    foreach (resident_firm_people($firm) as $x) {
        if ((int)$x['user_level'] !== 0) {
            event_add((int)$x['userid'], e($f['name']) . ' has been bought by ' . e($u['username']) . '. The doors stay open, and your post is safe.');
        }
    }
    resident_firm_tell('bought', $f, $id, "{$u['username']} bought {$f['name']} from {$s['username']} for $" . number_format($price) . '.', $price, 3 + min(25, intdiv($price, 400000)), $seller);
    resident_news('firm', $id, 'has bought ' . resident_plain($f['name']) . ' from ' . resident_plain((string)$s['username']), $f['city'], 2, $seller);
    return $f;
}

/** Something for the record of who has power, and clout for it. Small shops are a detail; from a million on it is news, and a giant is history. */
function resident_firm_tell(string $kind, array $f, int $who, string $line, int $amount, int $clout, int $other = 0): void
{
    $price = MCC_FIRMS[$f['kind']]['price'];
    power_note('firm', $kind, $line, ['weight' => MCC_FIRMS[$f['kind']]['class'] === 2 ? 3 : ($price >= 1000000 ? 2 : 1), 'city' => $f['city'], 'who' => $who, 'other' => $other, 'firm' => $f['id'], 'amount' => $amount]);
    sway_give($who, $clout);
}

/** Money that has been made is there to be seen: a better address, and a better car. Both are what players have, at the price players pay. */
function resident_firm_flaunt(array $u, array &$p): void
{
    global $db;
    static $houses = null;
    if ($p['saved'] < 50000 || random_int(1, 4) !== 1) {
        return;
    }
    $houses ??= $db->all('SELECT `hWILL`, `hPRICE`, `hNAME` FROM `houses` WHERE `hWILL` <> ' . MCC_ROCK_WILL . ' ORDER BY `hPRICE` DESC');
    foreach ($houses as $h) {
        if ((int)$h['hPRICE'] * 6 <= $p['saved']) {
            if ((int)$h['hWILL'] > (int)$u['maxwill'] && $db->exec('UPDATE `users` SET `maxwill` = ? WHERE `userid` = ? AND `maxwill` < ?', [(int)$h['hWILL'], (int)$u['userid'], (int)$h['hWILL']]) === 1) {
                $p['saved'] -= (int)$h['hPRICE'];
                if ((int)$h['hPRICE'] >= 1000000) {
                    resident_news('want', (int)$u['userid'], 'has moved. The new address is ' . $h['hNAME'], (int)$u['home'], 2);
                }
                return;
            }
            break;
        }
    }
    if ($p['saved'] >= 1000000 && (int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [(int)$u['userid']]) < 2) {
        resident_car((int)$u['userid'], max(array_values(MCC_MOTORS_CLASS_LEVEL)));
        $p['saved'] -= max(array_column(array_filter(MCC_MOTORS_MODELS, fn (array $x): bool => $x[1] === max(array_keys(MCC_MOTORS_CLASS_LEVEL))), 3));
    }
}

/* ---- opening and closing ---- */

/** A name for one, that nobody trades under and nobody has lately: the owner's own, or some corner of the city's, and what it does. At most 30 letters with the mark. */
function resident_firm_name(string $kind, string $owner): string
{
    global $db;
    $last = (string)substr((string)strrchr(' ' . resident_plain($owner), ' '), 1);
    $pick = fn (array $of): string => $of[random_int(0, count($of) - 1)];
    for ($try = 0; $try < 14; $try++) {
        $word = $pick(MCC_RESIDENT_FIRM_NAMES[$kind]);
        $name = match ($try > 9 ? 9 : random_int(0, 9)) {
            0, 1, 2 => "{$last}'s {$word}", 3, 4 => "{$last} {$word}", 5 => "{$last} and " . $pick(['Sons', 'Daughters', 'Co', 'Niece', 'Partner', 'Nobody']), 6 => "The {$pick(MCC_RESIDENT_FIRM_PLACES)}", default => $pick(MCC_RESIDENT_FIRM_PLACES) . " {$word}",
        };
        // not a player's name for theirs either, with or without the mark
        if (strlen("{$name} (residents)") <= 30 && $db->value('SELECT 1 FROM `v4_firms` WHERE `name` IN (?, ?) LIMIT 1', [$name, "{$name} (residents)"]) === null) {
            return "{$name} (residents)";
        }
    }
    return '';
}

/** Whose head is running it now, kept with the company so that nobody has to be asked. One in three is slack. */
function resident_firm_owner(array &$f, string $trade): void
{
    $f['st']['head'] = resident_head((int)$f['owner'], $f['kind'], $trade);
    $f['st']['slack'] = $f['st']['head'] <= 33 ? 1 : 0;
}

/** Somebody is about to have a company of their own, and nobody works for somebody else and for themselves: out of their post or off the payroll. Returns the last of their pay, for a caller who has what they put by in hand. $f: a company the caller holds. */
function resident_firm_quits(int $id, ?array &$f = null): int
{
    global $db;
    resident_hands_leave($id);
    $s = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ?', [$id]);
    if ($s === null) {
        return 0;
    }
    if ($f !== null && $f['id'] === (int)$s['firm']) {
        return firm_part($f, $s);
    }
    $at = firm_get((int)$s['firm'], true);
    $paid = $at === null ? 0 : firm_part($at, $s);
    $at === null || firm_save($at);
    return $paid;
}

/** Somebody opens a company, for what players pay (firm_begin()), out of what they have put by. $u: userid, username, trade, location, home. Returns its number, or 0. In a transaction, with today's prices made. */
function resident_firm_found(array $u, array &$p, string $kind): int
{
    global $db;
    $k = MCC_FIRMS[$kind];
    $id = (int)$u['userid'];
    $name = resident_firm_name($kind, (string)$u['username']);
    if ($name === '' || $p['saved'] < $k['price']) {
        return 0;
    }
    $p['saved'] += resident_firm_quits($id);
    $firm = firm_begin($id, $kind, $name, (int)$u['location'] ?: (int)$u['home'], 1);
    if ($firm === 0) {
        return 0;
    }
    $p['saved'] -= $k['price'];
    $p['opened']++;
    $f = firm_get($firm, true);
    resident_firm_owner($f, $u['trade']);
    $f['st']['look'] = firm_today();
    resident_firm_run($f);
    resident_firm_crew($f);
    resident_hands_look($f);
    resident_firm_card($f);
    firm_save($f);
    resident_book('opened');
    resident_did($id, 'firm');
    $a = strtolower($k['name']);
    $a = (in_array($a[0], ['a', 'o'], true) ? 'an ' : 'a ') . $a;
    resident_news('firm', $id, 'opened ' . resident_plain($name) . ", {$a}, and is looking for people", $f['city'], $k['class'] === 2 ? 3 : 2);
    resident_firm_tell('opened', $f, $id, "{$u['username']} opened {$name}, {$a}.", $k['price'], 2 + min(40, intdiv($k['price'], 300000)));
    if (isset($GLOBALS['mcc_resident_trades'])) {
        $GLOBALS['mcc_resident_trades']['pull'][$kind] = ($GLOBALS['mcc_resident_trades']['pull'][$kind] ?? 0) + 1;
    }
    return $firm;
}

/** Somebody or other opens one, with the money made for it: for staff, tests, and a city that wants a start. $kind: '' for the trade with most room. Returns its number, or 0. Outside a transaction. */
function resident_firm_open(string $kind = ''): int
{
    global $db;
    firm_world();
    unset($GLOBALS['mcc_resident_trades']);
    if ($kind === '') {
        $room = [];
        foreach (MCC_RESIDENT_FIRM_TRADE as $k => $_) {
            $room[$k] = MCC_FIRMS[$k]['class'] === 1 ? resident_firm_crowd($k, 1.0) : 0;
        }
        arsort($room);
        foreach (array_keys(array_filter($room)) as $kind) {             // a young city has nobody yet who could run a studio
            if (($id = resident_firm_pick(MCC_FIRMS[$kind]['level']) ?: resident_firm_pick(MCC_FIRMS[$kind]['level'], 0, true)) > 0) {
                break;
            }
        }
    }
    $id = ($id ?? 0) ?: (resident_firm_pick(MCC_FIRMS[$kind]['level']) ?: resident_firm_pick(MCC_FIRMS[$kind]['level'], 0, true));
    $firm = 0;
    if ($id > 0) {
        $db->attempt(function () use ($db, $id, $kind, &$firm): bool {
            $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$id]);
            $p = resident_means($id, (int)$u['level']);
            $p['saved'] += MCC_FIRMS[$kind]['price'];
            $firm = resident_firm_found($u, $p, $kind);
            $p['next'] = resident_firm_next((int)$u['starts'], 1);
            $p['worth'] = $p['saved'] + MCC_FIRMS[$kind]['price'];
            resident_means_keep($p);
            return $firm > 0;
        });
    }
    return $firm;
}

/** Somebody of this level or more with no company and no post, from this city if there is anybody; a hand on somebody's payroll will do, whoever asks has better to offer. With $posts one who has a post will do as well. They are found from a number thrown at random onwards: with ten thousand of them a list in a random order would be read whole for every one taken on. */
function resident_firm_pick(int $level, int $city = 0, bool $posts = false): int
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents`');
    $from = random_int((int)$ends['a'], max((int)$ends['a'], (int)$ends['b']));
    foreach ($city > 0 ? [[$from, $city], [0, $city], [0, 0]] : [[$from, 0], [0, 0]] as [$at, $in]) {
        $id = (int)$db->value('SELECT STRAIGHT_JOIN `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` >= ? AND `r`.`state` = 1 AND `u`.`level` >= ? AND ' . ($in > 0 ? '`u`.`location` = ?' : '`u`.`location` > ?') . ' AND `u`.`hospital` = 0 AND `u`.`jail` = 0
            ' . ($posts ? '' : 'AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `u`.`userid`) ') . 'AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `u`.`userid`) ORDER BY `r`.`userid` LIMIT 1', [$at, $level, $in], 0);
        if ($id > 0) {
            return $id;
        }
    }
    return 0;
}

/** Give notice: the doors close in a few days unless somebody buys the place first. $why follows the name of the company in the story. $sound: 1 for one that does well, which fetches more. The company is locked; the caller saves it. */
function resident_firm_down(array &$f, string $why, int $sound = 0): void
{
    global $db;
    $f['st']['down'] = firm_today() + MCC_RESIDENT_FIRM_DOWN;
    $f['hiring'] = '';
    $db->run('REPLACE INTO `v4_firm_sales` (`firm`, `kind`, `class`, `price`, `until`) VALUES (?, ?, ?, ?, ?)', [$f['id'], $f['kind'], $f['class'], intdiv(firm_worth($f) * MCC_RESIDENT_FIRM_SALE[$sound], 100), $f['st']['down']]);
    $on = firm_date($f['st']['down'], 'l');
    firm_note($f['id'], ["The doors close for good on {$on}, unless somebody buys the place."]);
    foreach (resident_firm_people($f['id']) as $s) {
        if ((int)$s['user_level'] !== 0) {
            event_add((int)$s['userid'], e($f['name']) . " closes for good on {$on}, unless another resident buys it. You are paid to the last hour. <a href='firms.php'>See who else is hiring</a>");
        }
    }
    resident_news('firm', (int)$f['owner'], 'is closing ' . resident_plain($f['name']) . $why, $f['city'], 2);
}

/**
 * Close one for good. Everybody is paid to the hour, out of what the place fetches if the till is short. The owner gets the till and half of what was built, as a player would, less the rent that is behind; one who
 * could not pay the rent is bankrupt, and gets nothing. $staying: false for an owner on their way out of the city. $p: what the owner has put by, for a caller who has it in hand.
 * Asks for no prices, so it can be done inside a transaction (a resident who leaves the city).
 */
function resident_firm_shut(int $id, bool $staying = true, ?array &$p = null): void
{
    global $db;
    $db->transaction(function () use ($db, $id, $staying, &$p): void {
        $f = firm_get($id, true);
        if ($f === null || !$f['npc'] || $f['state'] === 'closed') {
            return;
        }
        foreach ($db->all('SELECT `userid` FROM `v4_firm_asks` WHERE `firm` = ? ORDER BY `userid`', [$id]) as $a) {
            event_add((int)$a['userid'], e($f['name']) . " has closed down, so there is no post there. <a href='firms.php'>See who else is hiring</a>");
        }
        $bust = $f['state'] === 'quiet' || !empty($f['st']['bust']);
        $f['till'] += intdiv(firm_worth($f) * MCC_FIRM_CLOSE_PERCENT, 100);
        firm_clear_out($f, "{$f['name']} has closed down");
        $hands = $db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` = ?', [$id]);
        firm_pay_owed($f);
        firm_book($id, ['drawn' => $f['till']]);
        firm_note($id, [$bust ? 'The bailiffs left the doormat.' : 'The doors closed for the last time.']);
        $db->exec('DELETE FROM `v4_firm_sales` WHERE `firm` = ?', [$id]);
        $o = $f['owner'] === null ? null : $db->row('SELECT `u`.`username`, `u`.`level` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `r`.`state` = 1', [$f['owner']]);
        if ($o !== null) {
            $who = $f['owner'];
            $days = intdiv(time() - $f['opened'], 86400);
            if ($staying) {
                $mine = $p ?? resident_means($who, (int)$o['level']);
                $mine['saved'] = $bust ? intdiv($mine['saved'], 2) : $mine['saved'] + max(0, $f['till'] - (int)($f['st']['arrears'] ?? 0));      // they had signed for some of it themselves
                $mine['failed'] += $bust ? 1 : 0;
                if ($p === null) {
                    resident_means_keep($mine);
                } else {
                    $p = $mine;
                }
            }
            $after = $days > 0 ? " after {$days} " . ($days === 1 ? 'day' : 'days') : '';
            resident_firm_tell($bust ? 'bankrupt' : 'closed', $f, $who, $bust ? "{$f['name']} went bankrupt{$after}, and took a good part of {$o['username']}'s savings with it." . ($hands >= MCC_HANDS_NEWS ? " {$hands} people are looking for work." : '') : ($staying ? "{$o['username']} closed {$f['name']}{$after}." : "{$f['name']} closed{$after} when {$o['username']} left the city."),
                $f['till'], $bust ? -5 - intdiv(sway_of($who), 3) : 0);
        }
        $f = ['till' => 0, 'state' => 'closed', 'owner' => null, 'hiring' => ''] + $f;
        $f['st']['stock'] = [];
        firm_save($f);
        resident_book('closed');
    });
}

/** Why it should close now, as the end of a sentence, or ''. $days: how long it has been open. $weeks: how it stood at the end of the last two, latest first. $players: whether any work there. */
function resident_firm_fails(array $f, int $days, array $weeks, bool $players): string
{
    if ($days < MCC_RESIDENT_FIRM_OLD[0]) {
        return '';
    }
    if ((int)($f['st']['arrears'] ?? 0) > 3 * firm_gross($f) * MCC_FIRMS[$f['kind']]['fees']) {
        return ': the landlord has stopped knocking and started writing';
    }
    if (count($weeks) === 2 && max($weeks) <= MCC_RESIDENT_FIRM_LOW) {
        return ', which nobody could find a good word for';
    }
    $tired = MCC_RESIDENT_FIRM_ENOUGH * (resident_drive((int)($f['owner'] ?? 0)) >= 90 ? 2 : 1);
    return $days >= MCC_RESIDENT_FIRM_OLD[1] && !$players && random_int(1, $tired) === 1 ? ', having done well enough out of it' : '';
}

/* ---- running one ---- */

/** How well it is run, 1 to 100. Those that are older than this have no head on file: a slack owner or an ordinary one. */
function resident_firm_head(array $f): int
{
    return empty($f['st']['slack']) ? max(34, (int)($f['st']['head'] ?? 60)) : min(33, (int)($f['st']['head'] ?? 20));
}

/** The dials and the week's work, as this owner likes them. $env: today's 'price' and 'sky', if they read the papers. */
function resident_firm_run(array &$f, array $env = []): void
{
    $slack = !empty($f['st']['slack']);
    $head = resident_firm_head($f);
    $sharp = $head > 70;
    firm_dials($f, $slack ? ['price' => 125, 'ads' => 0, 'upkeep' => 0, 'train' => 0, 'cover' => 0] : ['price' => $sharp ? 98 : random_int(96, 106), 'ads' => $sharp ? 2 : random_int(0, 1), 'upkeep' => $sharp ? 2 : 1, 'train' => $sharp ? 1 : random_int(0, 1), 'cover' => 1], true);
    if ($slack) {
        return;
    }
    $u = &$f['st']['units'];
    switch ($f['kind']) {
        case 'cart':
            $f['st']['roster'] = 'ssddtpp';
            break;
        case 'club':
            $f['st']['roster'] = $sharp ? 'bbssnns' : 'bbbssnb';
            break;
        case 'laundry':
            $f['st']['plan'] = $sharp ? 'late' : 'day';
            break;
        case 'garage':
            $f['st']['plan'] = $sharp && $f['rep'] < 800 ? 'fine' : 'honest';
            break;
        case 'press':
            foreach ($u as $i => &$x) {
                if ($x['t'] !== 'book' || (int)($x['left'] ?? 0) <= 0) {
                    $x = $i % 2 && $i > 1 || ($sharp && $i === 1) ? ['t' => 'book', 'left' => 5] : ['t' => $i === (int)$sharp * 2 ? 'posters' : 'papers'];
                }
            }
            break;
        case 'brewery':
            foreach ($u as $i => &$x) {
                $x['next'] = $sharp && $i % 2 ? 'reserve' : ($i % 2 ? 'stout' : 'ale');
            }
            break;
        case 'trucks':
            foreach ($u as $i => &$x) {
                $x['t'] = ($x['c'] ?? 85) < ($x['t'] === 'yard' ? 90 : ($sharp ? 45 : 32)) ? 'yard' : ($i % 2 ? 'coast' : ($sharp && $i % 4 === 0 ? 'night' : 'town'));
            }
            break;
        case 'studio':
            foreach ($u as &$x) {
                if ($x['t'] === 'rent') {
                    $what = array_keys(MCC_FIRM_TITLES);
                    $wants = array_intersect_key($env['price'] ?? [], MCC_FIRM_TITLES);
                    $x = firm_picture($sharp && $wants ? (string)array_search(max($wants), $wants, true) : $what[random_int(0, count($what) - 1)], $sharp ? 'lavish' : ($head > 50 ? 'proper' : 'cheap'));
                }
            }
            break;
        case 'ships':
            foreach ($u as $i => &$x) {
                $x['t'] = ($x['c'] ?? 85) < ($sharp ? 50 : 35) ? 'dock' : ($sharp ? ((float)($env['price']['ocean'] ?? 100) >= 85 ? 'ocean' : 'channel') : ['coast', 'channel', 'ocean'][$i % 3]);
            }
            break;
        case 'mine':
            foreach ($u as &$x) {
                if ($x['t'] !== 'deepen') {
                    $x['t'] = $x['g'] < ($sharp ? 90 : 65) ? 'deepen' : ($x['props'] < ($sharp ? 58 : 40) || ($x['t'] === 'prop' && $x['props'] < 85) ? 'prop' : 'dig');
                }
            }
            break;
        case 'airline':
            foreach ($sharp ? ['overseas', 'capital'] : ['capital', 'overseas'] as $route) {
                if (!in_array($route, $f['st']['licences'] ?? [], true) && $f['till'] > 2 * firm_licence_price($route) && isset($f['id'])) {
                    firm_licence($f, $route);
                }
            }
            $can = [...array_reverse($f['st']['licences'] ?? []), 'hop'];
            foreach ($f['st']['units'] as $i => &$x) {
                $x['t'] = ($x['c'] ?? 85) < ($x['t'] === 'hangar' ? 88 : ($sharp ? 55 : 38)) ? 'hangar' : $can[$i % count($can)];
            }
            break;
        case 'casino':
            foreach ($u as $i => &$x) {
                $x['t'] = ($sharp ? ['cards', 'wheel', 'slots', 'cards', 'salon', 'wheel', 'slots', 'cards'] : ['slots', 'cards', 'wheel'])[$i % ($sharp ? 8 : 3)];
            }
            break;
    }
}

/** What an owner on a rig does of a morning. The sea bed is theirs: a plot of the kind players bid for (rig_plot_new()), at the price of having it at once, but never one of theirs. */
function resident_firm_rig(array &$f, int $head): void
{
    global $db;
    foreach (array_keys($f['st']['units']) as $i) {
        $w = $f['st']['units'][$i];
        $first = empty($f['st']['oil']);
        if ($i > 0 && $first) {
            break;                                                       // one well at a time until there is oil
        }
        if ($w['s'] === 'kick') {
            $said = $wire = [];
            rig_answer($f, $i, $head <= 33, firm_crew($f, []), $said, $wire);
            firm_note($f['id'], $said);
            $w = $f['st']['units'][$i];
        }
        if ($w['s'] === 'blown' && $f['till'] > 2 * $w['cost']) {
            $f['till'] -= $w['cost'];
            firm_book($f['id'], ['running' => $w['cost']]);
            $w = ['s' => 'empty'];
        }
        if ($w['s'] === 'dry' || ($w['s'] === 'flow' && $w['left'] < 80000)) {
            $w = ['s' => 'empty'];
        }
        $need = $first ? 1900000 : 2400000;
        if ($w['s'] === 'empty' && $f['till'] > $need) {
            [$best, $most] = [null, 0.0];
            for ($n = $head > 70 ? 5 : ($head > 33 ? 3 : 1); $n > 0; $n--) {
                $plot = rig_plot_new() + ['id' => 0, 'name' => MCC_RIG_NAMES[random_int(0, count(MCC_RIG_NAMES) - 1)]];
                $f['till'] -= MCC_RIG_SURVEY;
                firm_book($f['id'], ['running' => MCC_RIG_SURVEY]);
                $worth = rig_reading($plot['size']) * 24 - MCC_RIG_ASK[$plot['word']] * MCC_RIG_NOW;
                if ($best === null || $worth > $most) {
                    [$best, $most] = [$plot, $worth];
                }
            }
            $cost = (int)(MCC_RIG_ASK[$best['word']] * MCC_RIG_NOW);
            $f['till'] -= $cost;
            firm_book($f['id'], ['built' => $cost]);
            $w = rig_well($best) + ['on' => 1];
        }
        $f['st']['units'][$i] = $w;
        if ($w['s'] === 'drill' && (int)$w['ready'] === 0) {
            $f['st']['units'][$i]['on'] = 1;
            $had = $f['till'];
            if (rig_drill($f, $i, 'steady', time())) {
                firm_book($f['id'], ['running' => $had - $f['till']]);
            }
        }
    }
}

/** What this owner leaves in the till: $wages is a day of them. */
function resident_firm_float(array $f, int $wages): int
{
    return (int)(firm_gross($f) * (empty($f['st']['slack']) ? 1 + resident_firm_head($f) / 25 : 0.1)) + 4 * $wages + 3 * max(array_column(MCC_FIRMS[$f['kind']]['posts'], 4));
}

/** The owner puts money in, up to $need in the till, and never more than a $part of what they have. */
function resident_firm_put(array &$f, array &$p, int $need, float $part): int
{
    $n = min($need - $f['till'], (int)($p['saved'] * $part));
    if ($n <= 0) {
        return 0;
    }
    $p['saved'] -= $n;
    $f['till'] += $n;
    firm_book($f['id'], ['put' => $n]);
    return $n;
}

/** The owner's morning: the dials, whoever is waiting for an answer, repairs, the till, and whether to build. The company is locked. $p: what the owner has put by. */
function resident_firm_tend(array &$f, array &$p): void
{
    $slack = !empty($f['st']['slack']);
    $head = resident_firm_head($f);
    $days = max(1, firm_today() - (int)$f['tended']);                    // that whatever is drawn was made in
    $f['tended'] = firm_today();
    if (($key = $f['st']['event']['key'] ?? '') !== '' && isset(MCC_FIRM_EVENTS[$key])) {
        firm_answer($f, $key, random_int(0, count(MCC_FIRM_EVENTS[$key]['picks']) - 1));
    }
    resident_firm_run($f, firm_world()[firm_today()] ?? []);
    if (!$slack && $f['cond'] < 600) {
        firm_mend($f);
    }
    $gross = firm_gross($f);
    $wages = firm_reserve($f['id']) + resident_hands_of($f['id'])[1];
    $behind = (int)($f['st']['arrears'] ?? 0);
    // a till that is all but empty, or rent that is behind: out of their own pocket, until they have had enough of it. A slack owner has not noticed
    $most = MCC_FIRMS[$f['kind']]['price'] * MCC_RESIDENT_FIRM_LENT / 100 - (int)($f['st']['lent'] ?? 0);
    if (!$slack && $most > 0 && $f['till'] < $behind + $wages + $gross / 5) {
        $f['st']['lent'] = (int)($f['st']['lent'] ?? 0) + resident_firm_put($f, $p, (int)min($f['till'] + $most, $behind + 2 * $wages + $gross / 2), 0.3);
    }
    if ($f['kind'] === 'rig') {
        if (empty($f['st']['oil']) && $f['till'] < 2000000) {
            resident_firm_put($f, $p, 3500000, 0.6);                     // a dry hole, and another go
        }
        resident_firm_rig($f, $head);
    }
    $keep = resident_firm_float($f, $wages);
    if ($behind > 0 || firm_owed_total($f['id']) > 0) {
        return;
    }
    if (resident_firm_grow($f, $p, $keep)) {
        return;
    }
    $over = $f['till'] - max($keep, $wages);
    if ($over >= $gross / 4) {
        $f['till'] -= $over;
        $p['saved'] += harrow_firm($f, $over, $days);                    // less what goes to Old Man Harrow (engine/mods/Harrow.php): the company has parted with it already
        $f['st']['lent'] = max(0, (int)($f['st']['lent'] ?? 0) - $over);
        firm_book($f['id'], ['drawn' => $over]);
        resident_book('firms', $over);
    }
}

/** Whether a company does well enough to put money into: it has made something in the last fortnight and has a passable name. Before there is a week of books, the name alone. */
function resident_firm_well(array &$f): bool
{
    $r = resident_firm_results($f);
    return $r['days'] < 7 ? $f['stars'] >= 5 : $f['stars'] >= 3 && $r['net'] >= MCC_RESIDENT_FIRM_GAIN * firm_gross($f);
}

/** The days in which another size would have paid for itself, as this owner reckons it from the last fortnight. More trade for the same custom means a little less for each: a good head sees that, and a poor one hardly. */
function resident_firm_payback(array &$f, int $price): float
{
    $r = resident_firm_results($f);
    $now = max(0.01, resident_firm_crowd($f['kind']));
    $then = resident_firm_crowd($f['kind'], MCC_FIRM_SIZE_GAIN);
    $grown = firm_scale($f['size'] + 1) / firm_scale($f['size']);
    $sees = resident_firm_head($f) / 100;
    $costs = ($r['take'] - $r['net']) * (1 + ($grown - 1) * MCC_RESIDENT_FIRM_WITH / 100);
    $gain = $r['take'] * $grown * (1 - $sees * (1 - $then / $now)) - $costs - $r['net'];
    return $gain > 0 ? $price / $gain : INF;
}

/** Somebody who wants it more than they can judge it: puts everything they have into the next size, and leaves next to nothing in the till. Some of the biggest names began like that, and most of the bankrupt. */
function resident_firm_bold(array $f): bool
{
    return resident_drive((int)$f['owner']) >= MCC_RESIDENT_FIRM_BOLD[0] && resident_firm_head($f) <= MCC_RESIDENT_FIRM_BOLD[1];
}

/**
 * Whether to build, and then what: another size or an improvement, at the price and in the order players have (firm_build()). When it makes money and would make more, sooner the more they want it,
 * out of the till first and their own money after that. A poor head for business does not see that the trade is full.
 */
function resident_firm_grow(array &$f, array &$p, int $keep): bool
{
    $drive = resident_drive((int)$f['owner']);
    if (time() - $f['opened'] < 7 * 86400 || random_int(1, 300) > $drive || !resident_firm_well($f)) {
        return false;
    }
    $bold = resident_firm_bold($f);
    $what = ['size', 'size', 'size', 'wa', 'wb'][random_int(0, 4)];
    $price = firm_build_price($f, $what) ?? firm_build_price($f, $what = 'size');
    $keep = $bold ? intdiv($keep, 3) : $keep;
    $have = max(0, $f['till'] - $keep);
    if ($price === null || $price > $have + $p['saved'] * ($bold ? 0.95 : $drive / 150)) {
        return false;
    }
    // is there custom for it? One with books of its own to go by lives with a fuller trade than one that has to guess
    $known = resident_firm_results($f)['days'] >= 7;
    if (!($known && $bold) && resident_firm_crowd($f['kind'], MCC_FIRM_SIZE_GAIN) < ($known ? 0.62 : 0.82) - (100 - resident_firm_head($f)) / 400) {
        return false;
    }
    if ($known && ($what === 'size' ? resident_firm_payback($f, $price) > ($bold ? 2 : 1) * (MCC_RESIDENT_FIRM_BACK + $drive) : $price > 40 * resident_firm_results($f)['net'])) {
        return false;
    }
    resident_firm_put($f, $p, $keep + $price, 1.0);
    if (!is_array(firm_build($f, $what))) {
        return false;
    }
    if ($what === 'size') {
        $k = MCC_FIRMS[$f['kind']];
        sway_give((int)$f['owner'], 1 + min(20, intdiv($price, 500000)));
        if ($f['size'] >= 4) {
            resident_news('firm', (int)$f['owner'], 'has built ' . strtolower($k['size']) . ' on to ' . resident_plain($f['name']) . '. That makes it size ' . $f['size'], $f['city'], 2);
            resident_firm_tell('grew', $f, (int)$f['owner'], "{$f['name']} has grown to size {$f['size']}" . ($f['size'] === MCC_FIRM_SIZE_MAX ? ', which is as big as they come.' : '.'), $price, 0);
        }
    }
    return true;
}

/** Everybody who works there. */
function resident_firm_people(int $firm): array
{
    global $db;
    return $db->all('SELECT `s`.*, `u`.`username`, `u`.`user_level`, `u`.`level` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = ? ORDER BY `s`.`userid`', [$firm]);
}

/** How many players one takes on. */
function resident_firm_posts(int $size): int
{
    return MCC_RESIDENT_POSTS + max(1, $size) - 1;
}

/** Residents at every post nobody holds, those on the payroll here first: they cost what a hired hand with no name would. One of them gives the place up as soon as a player wants it (resident_firm_answer()). The company is locked. */
function resident_firm_crew(array &$f): void
{
    global $db;
    $held = array_count_values(array_column($db->all('SELECT `post` FROM `v4_firm_staff` WHERE `firm` = ?', [$f['id']]), 'post'));
    $free = [];
    foreach (firm_places($f['kind'], $f['size']) as $post => $n) {
        array_push($free, ...array_fill(0, max(0, $n - ($held[$post] ?? 0)), $post));
    }
    if (!$free) {
        return;
    }
    $level = MCC_FIRMS[$f['kind']]['level'];
    $ready = array_map('intval', array_column($db->all('SELECT `h`.`userid` FROM `v4_resident_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`firm` = ? AND `u`.`level` >= ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 ORDER BY `u`.`level` DESC, `h`.`userid` LIMIT ' . count($free), [$f['id'], $level]), 'userid'));
    $took = 0;
    foreach ($free as $post) {
        if (!resident_firm_room($f, MCC_FIRMS[$f['kind']]['posts'][$post][4])) {
            break;                                                       // a chair stays empty rather than unpaid
        }
        $who = array_shift($ready) ?? resident_firm_pick($level, $f['city']);
        if ($who === 0) {
            break;
        }
        resident_hands_leave($who);                                      // one job each
        $ask = ['firm' => $f['id'], 'userid' => $who, 'post' => $post, 'wage' => MCC_FIRMS[$f['kind']]['posts'][$post][4], 'side' => 'asks', 'at' => time()];
        is_array(firm_hire($f, ['id' => $db->insert('v4_firm_asks', $ask)] + $ask)) && $took++;
    }
    $took > 0 && resident_book('taken', 0, $took);
}

/**
 * Somebody who is new in a city asks round the companies of theirs there, and one of them takes them on: for a post with two places free, so that one is left for a player, and while there is
 * money in the till for the wage. Not one with a player at a post, whose days are their own. Returns its number, or 0. In a transaction.
 */
function resident_firm_ask(int $who, int $level, int $city): int
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_firm_staff` WHERE `userid` = ? UNION SELECT 1 FROM `v4_firms` WHERE `owner` = ? AND `state` <> 'closed' LIMIT 1", [$who, $who]) !== null) {
        return 0;
    }
    $tried = 0;
    foreach ($db->all("SELECT `f`.`id`, `f`.`kind`, `f`.`size`, COUNT(`s`.`userid`) AS `n` FROM `v4_firms` AS `f` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? GROUP BY `f`.`id`, `f`.`kind`, `f`.`size` ORDER BY RAND()", [$city]) as $x) {
        if ($level < MCC_FIRMS[$x['kind']]['level'] || array_sum(firm_places($x['kind'], (int)$x['size'])) - (int)$x['n'] < 2) {
            continue;                                                    // they can see that from the street
        }
        if (++$tried > 5) {
            return 0;
        }
        $f = firm_get((int)$x['id'], true);
        if ($f === null || !$f['npc'] || $f['state'] !== 'open' || !empty($f['st']['down']) || array_filter($staff = resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0)) {
            continue;
        }
        $held = array_count_values(array_column($staff, 'post'));
        foreach (firm_places($f['kind'], $f['size']) as $post => $n) {
            $wage = MCC_FIRMS[$f['kind']]['posts'][$post][4];
            if ($n - ($held[$post] ?? 0) >= 2 && resident_firm_room($f, $wage)) {
                $ask = ['firm' => $f['id'], 'userid' => $who, 'post' => $post, 'wage' => $wage, 'side' => 'asks', 'at' => time()];
                return is_array(firm_hire($f, ['id' => $db->insert('v4_firm_asks', $ask)] + $ask)) ? $f['id'] : 0;
            }
        }
    }
    return 0;
}

/** The card in the window: there while a player who asked could get in. */
function resident_firm_card(array &$f): void
{
    $free = empty($f['st']['down']) && resident_firm_room($f, min(array_column(MCC_FIRMS[$f['kind']]['posts'], 4)), true) && array_sum(resident_firm_free($f['kind'], $f['size'], array_column(array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0), 'post'))) > 0;
    $f['hiring'] = $free ? MCC_RESIDENT_FIRM_CARDS[$f['id'] % count(MCC_RESIDENT_FIRM_CARDS)] : '';
}

/** Whether the till has three days of wages in it, with one more like this. For a player only the players there count: residents go if it cannot carry them as well (resident_firm_make_way()). */
function resident_firm_room(array $f, int $wage, bool $player = false): bool
{
    $bill = $player ? array_sum(array_column(array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0), 'wage')) : firm_reserve($f['id']);
    return $f['till'] >= 3 * ($bill + $wage);
}

/** Residents give up their places: one at this post if it is full, or with no post as many as the till cannot carry beside the players, the dearest first. The company is locked; the caller saves it. */
function resident_firm_make_way(array &$f, string $post = ''): void
{
    $them = array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] === 0 && ($post === '' || $s['post'] === $post));
    usort($them, fn (array $a, array $b): int => [(int)$b['wage'], (int)$b['userid']] <=> [(int)$a['wage'], (int)$a['userid']]);
    foreach ($them as $s) {
        if ($post !== '' ? firm_free($f, $post) > 0 : resident_firm_room($f, 0)) {
            return;
        }
        firm_part($f, $s);
    }
}

/** Places a player could have, by post, where players hold $posts already: residents give theirs up. */
function resident_firm_free(string $kind, int $size, array $posts): array
{
    $held = array_count_values($posts);
    $left = max(0, resident_firm_posts($size) - count($posts));
    $out = [];
    foreach (firm_places($kind, $size) as $post => $n) {
        $out[$post] = min($left, max(0, $n - ($held[$post] ?? 0)));
    }
    return $out;
}

/** What players could have in the companies that show a card: trade => [company => ['free' => altogether, 'posts' => post => places]]. One query. */
function resident_firm_places(string $kind = ''): array
{
    global $db;
    $f = $posts = $out = [];
    foreach ($db->all("SELECT `f`.`id`, `f`.`kind`, `f`.`size`, `f`.`hiring`, `s`.`post` FROM `v4_firms` AS `f` LEFT JOIN (`v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0) ON `s`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open'" . ($kind !== '' ? ' AND `f`.`kind` = ?' : ''), $kind !== '' ? [$kind] : []) as $r) {
        $f[(int)$r['id']] = $r;
        $posts[(int)$r['id']][] = $r['post'];
    }
    foreach ($f as $id => $r) {
        $players = array_filter($posts[$id], fn (?string $p): bool => $p !== null);
        $free = resident_firm_free($r['kind'], (int)$r['size'], $players);
        $free = $r['hiring'] !== '' ? $free : array_fill_keys(array_keys($free), 0);
        $out[$r['kind']][$id] = ['free' => min(max(0, resident_firm_posts((int)$r['size']) - count($players)), array_sum($free)), 'posts' => $free];
    }
    return $out;
}

/** How many posts there are for players altogether. */
function resident_firm_posts_free(): int
{
    return array_sum(array_map(fn (array $all): int => array_sum(array_column($all, 'free')), resident_firm_places()));
}

/** Why a player cannot have this post, or null. For firm_ask(), which says it at once, and again when the owner answers. */
function resident_firm_full(array $f, string $post): ?string
{
    if (!empty($f['st']['down'])) {
        return 'They are closing down.';
    }
    $posts = array_column(array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0), 'post');
    if (count($posts) >= resident_firm_posts($f['size'])) {
        return 'They have ' . resident_firm_posts($f['size']) . ' players working for them, which is as many as they take.';
    }
    return resident_firm_free($f['kind'], $f['size'], $posts)[$post] < 1 ? 'Every place at that post is taken by a player.' : null;
}

/** Once a week an owner who minds the place has a word of thanks for a player who saw to something that did it good (FirmTurn.php). A word, never a purse: it goes on their card, and there is no money in it. The company is locked. */
function resident_firm_thanks(array &$f, array $staff): void
{
    global $db;
    $players = array_map('intval', array_column(array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0), 'userid'));
    if (!$players || !empty($f['st']['slack']) || (int)($f['st']['thanked'] ?? 0) > firm_today() - 7) {
        return;
    }
    $t = $db->row('SELECT `userid`, `day` FROM `v4_firm_turns` WHERE `userid` IN (' . implode(', ', $players) . ") AND `firm` = ? AND `day` BETWEEN ? AND ? AND `closed` = 1 AND `counted` <> '' AND `won` <> 0 AND `thanks` = 0 ORDER BY `day` DESC, `at` LIMIT 1", [$f['id'], firm_today() - MCC_TURN_THANK_DAYS + 1, firm_today() - 1]);
    if ($t !== null) {
        firm_turn_thank($f, (int)$t['userid'], (int)$t['day'], false);
    }
}

/** The owner's round of one company, once a day. */
function resident_firm_look(int $id): void
{
    global $db;
    $db->transaction(function () use ($db, $id): void {
        $f = firm_get($id, true);
        $today = firm_today();
        if ($f === null || !$f['npc'] || $f['state'] !== 'open') {
            return;
        }
        if (!empty($f['st']['down']) && $f['st']['down'] <= $today) {
            resident_firm_shut($id);
            return;
        }
        $f['st']['look'] = $today;
        $p = resident_means((int)$f['owner'], (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$f['owner']], 1));
        if (firm_dow($today) === 1 && $f['day'] === $today - 1) {        // on a Monday: what last week was worth to their name, and yesterday's papers go out
            $made = (int)$db->value('SELECT `net` FROM `v4_firm_weeks` WHERE `firm` = ? ORDER BY `week` DESC LIMIT 1', [$id], 0);
            sway_give((int)$f['owner'], $made > 0 ? min(30, (int)sqrt($made / 20000)) : 0);
            $db->exec('DELETE FROM `v4_firm_books` WHERE `firm` = ? AND `day` < ?', [$id, $today - MCC_RESIDENT_FIRM_KEEP]);
            $db->exec('DELETE FROM `v4_firm_log` WHERE `firm` = ? AND `at` < ?', [$id, time() - MCC_RESIDENT_FIRM_KEEP * 43200]);
        }
        $staff = resident_firm_people($id);
        foreach ($staff as $s) {                                         // a player is paid by their level, whichever way it has gone since yesterday
            $had = (int)$s['wage'];
            $pays = (int)$s['user_level'] !== 0 ? resident_post_wage($f['kind'], $s['post'], (int)$s['level']) : $had;
            if ($pays !== $had) {
                $db->exec('UPDATE `v4_firm_staff` SET `wage` = ? WHERE `userid` = ?', [$pays, (int)$s['userid']]);
                event_add((int)$s['userid'], e($f['name']) . ($pays > $had ? ' pays by level, and you have gone up in the world. Your wage is ' : ' pays by level, and yours is not what it was. It is ') . money_formatter($pays) . ' a day from now on.');
            }
        }
        if (empty($f['st']['down'])) {
            $weeks = array_map('intval', array_column($db->all('SELECT `stars` FROM `v4_firm_weeks` WHERE `firm` = ? ORDER BY `week` DESC LIMIT 2', [$id]), 'stars'));
            $weeks = $today - (int)($f['st']['from'] ?? 0) < 15 ? [] : $weeks;       // whoever has just bought it is given two weeks of their own
            $why = resident_firm_fails($f, intdiv(time() - $f['opened'], 86400), $weeks, (bool)array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0));
            if ($why !== '') {
                $f['st']['bust'] = (int)($f['st']['arrears'] ?? 0) > 0 ? 1 : 0;
                resident_firm_down($f, $why, max($weeks ?: [0]) >= 5 ? 1 : 0);
            } else {
                if (empty($f['st']['slack']) || $today - $f['tended'] >= 5) {
                    resident_firm_tend($f, $p);
                }
                resident_firm_thanks($f, $staff);
                resident_firm_crew($f);
                resident_hands_look($f);
                resident_firm_card($f);
            }
        }
        firm_save($f);
        resident_means_keep($p);
        if (resident_awake((int)$db->value('SELECT `starts` FROM `v4_residents` WHERE `userid` = ?', [$f['owner']], 0))) {
            resident_did((int)$f['owner'], 'firm');
        }
    });
}

/* ---- players who work there ---- */

/** Somebody has asked for a post: yes, or no and why. */
function resident_firm_answer(array $ask): void
{
    global $db;
    $db->transaction(function () use ($db, $ask): void {
        $f = firm_get((int)$ask['firm'], true);
        $a = $db->row("SELECT * FROM `v4_firm_asks` WHERE `id` = ? AND `side` = 'asks' FOR UPDATE", [(int)$ask['id']]);
        if ($f === null || $a === null) {
            return;
        }
        $id = (int)$a['userid'];
        $wage = resident_post_wage($f['kind'], $a['post'], (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$id], 0));
        if ($wage !== (int)$a['wage']) {                                 // paid by the level they have now, not the one they asked at
            $db->exec('UPDATE `v4_firm_asks` SET `wage` = ? WHERE `id` = ?', [$wage, (int)$a['id']]);
        }
        $why = $f['state'] !== 'open' ? 'The doors are shut.' : (resident_firm_full($f, $a['post'])
            ?? (resident_firm_room($f, $wage, true) ? null : 'There is not enough in the till to promise anybody a wage. Try again in a few days.')
            ?? (($kin = resident_firm_kin($id)) ? 'Somebody who shares your computer or your address has a post with a resident already, and one between you is all there is.' : null));
        if ($why === null) {
            resident_firm_make_way($f, (string)$a['post']);
        }
        $yes = $why === null ? firm_take_on($f, (int)$f['owner'], (int)$a['id'], $wage) : $why;
        if (is_string($yes)) {
            firm_ask_drop((int)$a['id'], 0, $f['id']);
            if ($kin ?? false) {                                         // welcome.php and job.php leave them alone about it for a while (faces_post())
                $db->run("INSERT INTO `v4_prompts` (`userid`, `prompt`, `at`) VALUES (?, 'no-post', ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)", [$id, time()]);
            }
            event_add($id, e($f['name']) . " said no to you. {$yes} <a href='firms.php'>See who else is hiring</a>");
        } else {
            resident_firm_make_way($f);
            resident_firm_crew($f);
            resident_book('hired');
        }
        resident_firm_card($f);
        firm_save($f);
    });
}

/** Whether another account of the same person has a post in any of the residents' companies. */
function resident_firm_kin(int $player): bool
{
    global $db;
    $there = array_map('intval', array_column($db->all('SELECT `s`.`userid` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `f`.`npc` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` <> 0 AND `s`.`userid` <> ?', [$player]), 'userid'));
    foreach ($there ? array_keys(accounts_shared([$player, ...$there])) : [] as $pair) {
        if (in_array((string)$player, explode('-', $pair), true)) {
            return true;
        }
    }
    return false;
}

/** Somebody who has not been seen for two days makes way for somebody who will be. */
function resident_firm_let_go(int $firm, int $player): void
{
    global $db;
    $db->transaction(function () use ($db, $firm, $player): void {
        $f = firm_get($firm, true);
        $s = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ? FOR UPDATE', [$player, $firm]);
        if ($f === null || $s === null) {
            return;
        }
        $paid = firm_part($f, $s);
        event_add($player, e($f['name']) . ' had not seen you for two days and has given up your post. You were paid ' . money_formatter($paid) . " for the last of it. <a href='firms.php?f={$firm}'>Ask again</a> if you want it back.");
        resident_firm_card($f);
        firm_save($f);
    });
}

/** Who is paid for the day that ended at $end: by the hour for those who started in it, so nobody is paid for one day by two companies. */
function resident_firm_hours(array $staff, int $end): array
{
    $out = [];
    foreach ($staff as $s) {
        if ((int)$s['since'] < $end) {
            $s['wage'] = max(1, (int)((int)$s['wage'] * min(86400, $end - (int)$s['since']) / 86400));
            $out[] = $s;
        }
    }
    return $out;
}

/** Keep account of what players were paid for a day. In the transaction that closes it. */
function resident_firm_paid(array $paid): void
{
    if (array_sum($paid) > 0) {
        resident_book('posts', (int)array_sum($paid), count($paid));
    }
}

/** A resident leaves the city: out of their post, and out of business. */
function resident_firms_depart(int $id): void
{
    global $db;
    $firm = (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$id], 0);
    $f = $firm > 0 ? firm_get($firm, true) : null;
    if ($f !== null) {
        firm_part($f, $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ?', [$id]));
        firm_save($f);
    }
    $db->exec('DELETE FROM `v4_firm_owed` WHERE `userid` = ?', [$id]);
    resident_hands_leave($id);
    foreach ($db->all('SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1', [$id]) as $f) {
        resident_firm_shut((int)$f['id'], false);
    }
    $db->exec('DELETE FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
}

/* ---- who has what: for the story page ---- */

/**
 * The biggest companies residents run, by what has gone into building them and what is in the till: rows of id, name, kind, trade (what the kind is called), size, city, owner, username, staff (at the posts and on the payroll), worth,
 * week (profit over the last seven closed days), stars and since (when it opened). Two queries.
 */
function resident_firms_top(int $n): array
{
    global $db;
    $rows = $db->all("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`size`, `f`.`wa`, `f`.`wb`, `f`.`till`, `f`.`city`, `f`.`owner`, `f`.`stars`, `f`.`opened`, `u`.`username`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) + (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `staff`
        FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `u`.`user_level` = 0");
    $out = [];
    foreach ($rows as $f) {
        $out[] = ['id' => (int)$f['id'], 'name' => $f['name'], 'kind' => $f['kind'], 'trade' => MCC_FIRMS[$f['kind']]['name'] ?? '', 'size' => (int)$f['size'], 'city' => (int)$f['city'], 'owner' => (int)$f['owner'], 'username' => $f['username'], 'staff' => (int)$f['staff'],
            'worth' => (isset(MCC_FIRMS[$f['kind']]) ? firm_worth($f) : 0) + (int)$f['till'], 'week' => 0, 'stars' => (int)$f['stars'], 'since' => (int)$f['opened']];
    }
    usort($out, fn (array $a, array $b): int => [$b['worth'], $a['id']] <=> [$a['worth'], $b['id']]);
    $out = array_slice($out, 0, max(0, $n));
    if ($out) {
        $today = firm_today();
        $made = array_column($db->all('SELECT `firm`, SUM(`sales` + `other` - `goods` - `wages` - `hands` - `running` - `fees` - `upkeep` - `losses`) AS `net` FROM `v4_firm_books` WHERE `firm` IN (' . implode(', ', array_column($out, 'id')) . ') AND `day` BETWEEN ? AND ? GROUP BY `firm`', [$today - 7, $today - 1]), 'net', 'firm');
        foreach ($out as &$f) {
            $f['week'] = (int)($made[$f['id']] ?? 0);
        }
    }
    return $out;
}

/** The residents who own most, as they last counted it: rows of userid, username, level, worth (what they have put by, and their companies), saved, opened (companies in their time) and failed (how many went bankrupt). One query. */
function resident_richest(int $n): array
{
    global $db;
    return array_map(fn (array $r): array => ['username' => $r['username']] + array_map('intval', $r), $db->all('SELECT `p`.`userid`, `u`.`username`, `u`.`level`, `p`.`worth`, `p`.`saved`, `p`.`opened`, `p`.`failed` FROM `v4_resident_means` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` ORDER BY `p`.`worth` DESC, `p`.`userid` LIMIT ' . max(1, min(200, $n))));
}

/* ---- what is shown ---- */

/** The form for a post in one of them, on its page: there is nothing to haggle over. '' when a player could not get in. $form as in firms.php. */
function resident_firm_ask_html(array $f, array $staff, int $level, Closure $form): string
{
    $free = $f['hiring'] === '' ? [] : array_filter(resident_firm_free($f['kind'], $f['size'], array_column(array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0), 'post')));
    if (!$free) {
        return "<p class='quiet'>" . (empty($f['st']['down']) ? 'They are not taking anybody on just now.' : 'They are closing for good on ' . firm_date($f['st']['down'], 'l') . '.') . '</p>';
    }
    $opts = [];
    foreach ($free as $post => $n) {
        $opts[] = [$post, MCC_FIRMS[$f['kind']]['posts'][$post][0] . ', ' . money_formatter(resident_post_wage($f['kind'], $post, $level)) . ' a day', false];
    }
    return '<h4>Ask for a post</h4>' . $form('<label>Post ' . fv_select('post', $opts, '', 'Post') . '</label><button>Ask</button>', ['do' => 'ask', 'n' => $f['id'], 'f' => $f['id'], 'x' => 0], 'inline')
        . "<p class='quiet'>You hear within half an hour, and are paid at midnight. Two days without a sign of you and they give the post to somebody else. It does not touch your city job.</p>";
}

/** Who else is there, for a player who works in one (firm_staff_page()). */
function resident_firm_crew_html(array $f, int $me): string
{
    $others = array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['userid'] !== $me);
    $o = '<section><h4>Who is here</h4>';
    if ($others) {
        $o .= "<ul class='people'>";
        foreach ($others as $s) {
            $o .= '<li>' . art_face_img((int)$s['userid'], 48) . "<div><b><a href='viewuser.php?u={$s['userid']}'>" . e($s['username']) . '</a></b><small>' . MCC_FIRMS[$f['kind']]['posts'][$s['post']][0] . '</small></div></li>';
        }
        $o .= '</ul>';
    }
    return $o . '<p>' . ($others ? 'The other places are filled by' : 'You, the owner, and') . ' hired hands, who have never been asked what they are called.</p></section>';
}

/* ---- stalls ---- */

function resident_stalls_want(int $here): int
{
    return $here < 20 ? 0 : min(MCC_RESIDENT_STALLS[1], 1 + intdiv($here, MCC_RESIDENT_STALLS[0]));
}

/**
 * A turn at a stall of their own: open one, or put something on it, or take something off. Goods are bought and priced as resident_lists() does it: never under the ask,
 * so nothing bought here can be sold to another resident for more, and never under a player who is selling the thing, at the market or on a stall.
 */
function resident_stall(array $r, array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    $lines = $db->all('SELECT `id` FROM `v3_stall_stock` WHERE `userid` = ? ORDER BY `id`', [$id]);
    $has = $lines || $db->value('SELECT 1 FROM `v3_stalls` WHERE `userid` = ?', [$id]) !== null;
    if (!$has && ((int)$u['level'] < 10 || (int)$db->value('SELECT COUNT(*) FROM `v3_stalls` AS `s` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `s`.`userid`') >= resident_stalls_want(resident_firm_here()))) {
        return false;
    }
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);
    if ($lines && random_int(1, count($lines) >= MCC_RESIDENT_STALL_LINES ? 2 : 10) === 1) {
        $off = stall_remove($id, (int)$lines[random_int(0, count($lines) - 1)]['id']);
        $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);          // nobody wanted it, and they carry nothing about
        return $off;
    }
    if (count($lines) >= MCC_RESIDENT_STALL_LINES) {
        return false;
    }
    $sold = "FROM `v3_stall_stock` AS `%1\$s` WHERE `%1\$s`.`item` = `p`.`item`";
    $p = $db->row("SELECT `p`.*, (SELECT IF(`i`.`itmbuyable` = 1, `i`.`itmbuyprice`, 0) FROM `items` AS `i` WHERE `i`.`itmid` = `p`.`item`) AS `new`,
        (SELECT MIN(`m`.`imPRICE`) FROM `itemmarket` AS `m` INNER JOIN `users` AS `x` ON `x`.`userid` = `m`.`imADDER` AND `x`.`user_level` <> 0 WHERE `m`.`imITEM` = `p`.`item` AND `m`.`imCURRENCY` = 'money') AS `player`,
        (SELECT MIN(`k`.`price`) " . sprintf($sold, 'k') . " AND `k`.`userid` NOT IN (SELECT `userid` FROM `v4_residents`)) AS `stall`
        FROM `v4_resident_prices` AS `p` WHERE `p`.`ask` > 0 AND `p`.`cost` BETWEEN ? AND ? AND (SELECT COUNT(*) FROM `itemmarket` AS `n` WHERE `n`.`imITEM` = `p`.`item`) + (SELECT COUNT(*) " . sprintf($sold, 'q') . ') < 2 AND NOT EXISTS (SELECT 1 ' . sprintf($sold, 'o') . ' AND `o`.`userid` = ?) ORDER BY RAND() LIMIT 1', [intdiv((int)$u['money'], 400), intdiv((int)$u['money'], 2), $id]);
    if ($p === null) {
        return false;
    }
    $most = (int)$p['new'] > (int)$p['ask'] ? (int)$p['new'] : (int)((int)$p['ask'] * 1.1);
    $price = max(random_int((int)$p['ask'], max((int)$p['ask'], $most)), (int)$p['player'], (int)$p['stall']);
    $qty = max(1, min(random_int(1, 4), intdiv((int)$u['money'], 2 * max(1, (int)$p['cost']))));
    return $db->attempt(function () use ($db, $id, $r, $u, $has, $p, $qty, $price): bool {
        players_lock($id);
        if (!$has) {
            // stall_open() keeps the residents' mark out of names, so not through there. No fee: it would be made and gone in the same moment
            $words = MCC_RESIDENT_STALL_NAMES[$r['trade']] ?? ['Odds and Ends'];
            $name = explode(' ', (string)$u['username'])[0] . "'s " . $words[random_int(0, count($words) - 1)] . ' ' . MCC_RESIDENT_MARK;
            if ($db->exec('INSERT IGNORE INTO `v3_stalls` (`userid`, `name`, `opened`) VALUES (?, ?, ?)', [$id, $name, time()]) !== 1) {
                return false;
            }
        }
        if (!resident_pay($id, -$qty * (int)$p['cost'], 'stock')) {
            return false;
        }
        item_add($id, (int)$p['item'], $qty);
        $inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? ORDER BY `inv_id` LIMIT 1', [$id, (int)$p['item']], 0);
        resident_book('stall', 0, $qty);
        return stall_add($id, $inv, $qty, $price) === null;
    });
}
