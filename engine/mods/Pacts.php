<?php
declare(strict_types=1);

/**
 * LMCodes: treaties between gangs. Two gangs choose terms from a list, sign for a number of days, and each may put up a bond
 * which the city holds. The game sees everything the terms are about, so nobody has to be believed: when a promise is broken
 * it knows by whom, pays the other side out of the breaker's bond, tears the paper up and writes it in the book.
 *
 * THE TERMS: 'blocks' neither leans on a block the other's people hold; 'war' neither declares war on the other; 'arms' each
 * comes when the other calls (def: when war is declared on them; any: every war), which means being at war with the enemy
 * within MCC_PACT_CALL_HOURS; 'spies' neither has a spy found out in the other's house; 'cut' one pays the other a share of what
 * the streets bring its vault each Monday. A dowry is held until the treaty has run and then goes to the other side.
 *
 * THE BOOK (v4_pact_book) has a line for each promise once it is known what became of it, kept or broken, and is never cleared.
 * A quiet treaty is in nobody's sight until it ends, is broken, is called on, or a spy finds it.
 *
 * WHO CAN BREAK ONE. Only somebody who may decide on war: racket_refusal() stops an ordinary member at an ally's block, so a
 * bond cannot be lost by one person's temper, or by a spy's: signing 'spies' ends every asking between the two, tells whoever has
 * somebody in there, and gives them MCC_PACT_GRACE to call them home, which happens at once and needs nobody's leave (spy_recall).
 * What a spy does cost goes to nobody: the one breach two friends could arrange between them moves no money from one to the other. What can be lost is said on the paper: never more than a quarter
 * of the vault is put up in the first place (MCC_PACT_SHARE), and only the president signs.
 *
 * MONEY. Nothing is made here. A bond, a dowry and a cut are one vault's money until they are the other's, as a war's stake is.
 *
 * GANGS OF RESIDENTS each have a manner (pact_manner), and stick to it: what they ask for, what makes them break their word,
 * and whose call they answer. The book shows what they did; the rest is for players to work out.
 *
 * The rest of the game calls pact_declared() (GangWar.php), pact_forbids() and pact_leaned() (Rackets.php), pact_fold() (Gang.php)
 * and pact_spied() (SpiesDesk.php).
 */
const MCC_PACT_MOST = 3;                   // treaties a gang can be in at once
const MCC_PACT_OFFERS = 3;                 // offers it can have out
const MCC_PACT_OFFER_DAYS = 3;             // how long an offer stands
const MCC_PACT_LENGTHS = [7, 14, 28];
const MCC_PACT_PENALTIES = [25, 50, 100];  // percent of the breaker's bond that goes to the other side
const MCC_PACT_CUTS = [5, 10, 20];         // percent of the streets' share on a Monday
const MCC_PACT_SHARE = 25;                 // at most this percent of either vault goes into a bond and a dowry
const MCC_PACT_BOND_MAX = 5000000;
const MCC_PACT_RESIDENT_BOND = 5000;      // a gang of residents puts up no more than this: some of them break their word by the calendar, and that must not be a living
const MCC_PACT_NOTICE = 3 * 86400;         // from giving notice to being out of it
const MCC_PACT_CALL_HOURS = 36;            // to answer a call
const MCC_PACT_CALL_EVERY = 7 * 86400;     // from one call by the same gang to the next
const MCC_PACT_CALL_MOST = 2;              // allies that can be called into one war
const MCC_PACT_AGAIN = [86400, 10 * 86400];    // before the same two can sign again: after an ordinary end, and after a broken word
const MCC_PACT_GRACE = 2 * 86400;          // a spy already inside when the paper is signed can be called home in this time
const MCC_PACT_TERMS = [                   // key => [short name, the clause, the icon]
    'blocks' => ['Hands off the blocks', 'Neither of us leans on a block the other holds.', 'map'],
    'war' => ['No war', 'Neither of us declares war on the other.', 'shield'],
    'arms' => ['Come when called', 'When war is declared on one of us and we call, the other is at war with the same people within {hours} hours.', 'swords'],
    'spies' => ['No spies', 'Neither of us has a spy found out in the other\'s house. What that costs stays with the city.', 'eye'],
    'cut' => ['A share of the streets', '{payer} pays {payee} {n}% of what the streets bring its vault each Monday.', 'bank'],
];
/** How each gang of residents deals: [name of it, what is said about them, days they like, the bond they want in thousands]. */
const MCC_PACT_MANNERS = [
    'tally' => ['By the book', 'They read a treaty twice and price it. A promise with nothing behind it is, to them, a greeting.', 14, 5],
    'lamps' => ['Loyal', 'They come when they are called, and sit with you in hospital. They have never forgiven anybody for anything.', 28, 0],
    'choir' => ['Follow the strong', 'Sweet voices, and always beside whoever is doing well. They do not sign what they cannot sing about.', 14, 2],
    'eels' => ['Restless', 'Delightful company for about a week.', 7, 0],
    'widow' => ['Proper', 'Mrs Tolliver minds manners, and she reads the book before she reads you. She will not be written about by strangers in her own house.', 28, 3],
];

/* ---- reading ---- */

/** The terms of a treaty as a list: ['war' => 1, 'arms' => 'def', 'cut' => [10, 'a'], ...]. Anything in it that is not a term is not there. */
function pact_terms(array $p): array
{
    $t = json_decode((string)$p['terms'], true);
    $t = is_array($t) ? array_intersect_key($t, MCC_PACT_TERMS) : [];
    if (isset($t['cut']) && !(is_array($t['cut']) && is_int($t['cut'][0] ?? null) && in_array($t['cut'][1] ?? '', ['a', 'b'], true))) {
        unset($t['cut']);
    }
    return $t;
}

/** The treaty two gangs are in with each other, or null. $lock when it is about to be ended. */
function pact_between(int $a, int $b, bool $lock = false): ?array
{
    global $db;
    return $a > 0 && $b > 0 && $a !== $b ? $db->row("SELECT * FROM `v4_pacts` WHERE `state` = 'on' AND ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)) LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$a, $b, $b, $a]) : null;
}

/** 'a' or 'b': which side of a treaty a gang is; '' if neither. */
function pact_side(array $p, int $gang): string
{
    return (int)$p['a'] === $gang ? 'a' : ((int)$p['b'] === $gang ? 'b' : '');
}

function pact_other(string $side): string
{
    return $side === 'a' ? 'b' : 'a';
}

/** The terms in a few words each, plain text. */
function pact_short(array $p): array
{
    $out = [];
    foreach (pact_terms($p) as $k => $v) {
        $out[] = match ($k) {
            'arms' => $v === 'any' ? 'they come to each other\'s wars' : 'they come if the other is attacked',
            'cut' => gang_plain($p["{$v[1]}_name"]) . " pays {$v[0]}% of the streets",
            default => lcfirst(MCC_PACT_TERMS[$k][0]),
        };
    }
    if ((int)$p['dowry'] > 0) {
        $out[] = 'a dowry of ' . money_formatter((int)$p['dowry']);
    }
    return $out;
}

/** One term as a clause, plain text. */
function pact_clause(array $p, string $term, mixed $v): string
{
    $text = MCC_PACT_TERMS[$term][1];
    if ($term === 'arms' && $v === 'any') {
        $text = 'When either of us is at war and calls, the other is at war with the same people within {hours} hours.';
    }
    return strtr($text, ['{hours}' => (string)MCC_PACT_CALL_HOURS] + ($term === 'cut' ? ['{payer}' => gang_plain($p["{$v[1]}_name"]), '{payee}' => gang_plain($p[pact_other($v[1]) . '_name']), '{n}' => (string)$v[0]] : []));
}

/** How a gang has kept its word: ['kept', 'broken', 'lately' => broken in the last 60 days, 'last' => when it last did]. One query. */
function pact_word(int $gang): array
{
    global $db;
    $r = $db->row('SELECT COALESCE(SUM(`kept` = 1), 0) AS `kept`, COALESCE(SUM(`kept` = 0), 0) AS `broken`, COALESCE(SUM(`kept` = 0 AND `at` > ?), 0) AS `lately`, COALESCE(MAX(IF(`kept` = 0, `at`, 0)), 0) AS `last` FROM `v4_pact_book` WHERE `gang` = ?', [time() - 60 * 86400, $gang]);
    return array_map('intval', $r);
}

/** How a gang that residents run deals with others, by its charter: a key of MCC_PACT_MANNERS. '' for a players' gang. */
function pact_manner(int $gang): string
{
    global $db;
    $GLOBALS['mcc_pact_manners'] ??= array_map('resident_manner', array_column($db->all('SELECT `gang`, `charter` FROM `v4_resident_gangs`'), 'charter', 'gang'));
    return (string)($GLOBALS['mcc_pact_manners'][$gang] ?? '');
}

/* ---- offering and signing ---- */

/**
 * What somebody has asked for, made into terms, or a sentence why it will not do. $in: 'blocks', 'war', 'spies' (true), 'arms' ('', 'def',
 * 'any'), 'cut' (percent) and 'cut_by' ('us' or 'them'), 'days', 'bond', 'penalty', 'dowry', 'dowry_by', 'hidden'. The offering side is a.
 */
function pact_draft(array $in): array|string
{
    $terms = [];
    foreach (['blocks', 'war', 'spies'] as $k) {
        if (!empty($in[$k])) {
            $terms[$k] = 1;
        }
    }
    if (in_array($in['arms'] ?? '', ['def', 'any'], true)) {
        $terms['arms'] = $in['arms'];
    }
    if ((int)($in['cut'] ?? 0) > 0) {
        if (!in_array((int)$in['cut'], MCC_PACT_CUTS, true)) {
            return 'A share is ' . implode(', ', MCC_PACT_CUTS) . ' in a hundred.';
        }
        $terms['cut'] = [(int)$in['cut'], ($in['cut_by'] ?? 'us') === 'them' ? 'b' : 'a'];
    }
    [$bond, $dowry] = [(int)($in['bond'] ?? 0), (int)($in['dowry'] ?? 0)];
    return match (true) {
        !$terms => 'It has to say something. Choose at least one term.',
        !in_array((int)($in['days'] ?? 0), MCC_PACT_LENGTHS, true) => 'Choose how long it lasts.',
        !in_array((int)($in['penalty'] ?? 100), MCC_PACT_PENALTIES, true) => 'Choose what a broken word costs.',
        $bond < 0 || $dowry < 0 || $bond > MCC_PACT_BOND_MAX || $dowry > MCC_PACT_BOND_MAX => 'A bond or a dowry is a plain amount, up to ' . money_formatter(MCC_PACT_BOND_MAX) . '.',
        default => ['terms' => $terms, 'length' => (int)$in['days'], 'bond' => $bond, 'penalty' => (int)($in['penalty'] ?? 100), 'dowry' => $dowry, 'payer' => $dowry > 0 ? (($in['dowry_by'] ?? 'us') === 'them' ? 'b' : 'a') : '', 'hidden' => empty($in['hidden']) ? 0 : 1],
    };
}

/** What one side has to put up. */
function pact_stake(array $p, string $side): int
{
    return (int)$p['bond'] + ($p['payer'] === $side ? (int)$p['dowry'] : 0);
}

/** Why these two cannot sign with each other now, or null. Both gangs are locked. */
function pact_bar(int $a, int $b): ?string
{
    global $db;
    $now = time();
    if (gang_war_between($a, $b)) {
        return 'You are at war with each other. End that first.';
    }
    $r = $db->row("SELECT COALESCE(SUM(`state` = 'on' AND (`a` = ? OR `b` = ?)), 0) AS `mine`, COALESCE(SUM(`state` = 'on' AND (`a` = ? OR `b` = ?)), 0) AS `theirs`, COALESCE(MAX(`state` = 'on' AND `a` IN (?, ?) AND `b` IN (?, ?)), 0) AS `both`,
        COALESCE(MAX(IF(`state` = 'over' AND `signed` > 0 AND `a` IN (?, ?) AND `b` IN (?, ?), `ended` + IF(`how` = 'broken', ?, ?), 0)), 0) AS `again` FROM `v4_pacts` WHERE `a` IN (?, ?) OR `b` IN (?, ?)", [$a, $a, $b, $b, $a, $b, $a, $b, $a, $b, $a, $b, MCC_PACT_AGAIN[1], MCC_PACT_AGAIN[0], $a, $b, $a, $b]);
    return match (true) {
        (int)$r['both'] === 1 => 'There is a treaty between you already.',
        (int)$r['again'] > $now => 'The ink on the last one is not dry. The two of you can sign again from ' . date('l j F, H:i', (int)$r['again']) . '.',
        (int)$r['mine'] >= MCC_PACT_MOST => 'You are in ' . MCC_PACT_MOST . ' treaties already. Nobody can keep more promises than that.',
        (int)$r['theirs'] >= MCC_PACT_MOST => 'They are in ' . MCC_PACT_MOST . ' treaties already.',
        default => null,
    };
}

/** Is there enough behind it? A sentence naming the side that is short, or null. */
function pact_short_of(array $p, array $a, array $b): ?string
{
    foreach (['a' => $a, 'b' => $b] as $side => $g) {
        $need = pact_stake($p, $side);
        if ($need > 0 && $need > intdiv(max(0, (int)$g['gangMONEY']) * MCC_PACT_SHARE, 100)) {
            return gang_plain($g['gangNAME']) . ' would have to put up ' . money_formatter($need) . ', and no more than a quarter of a vault may go into a treaty.';
        }
    }
    return null;
}

/** Offer a treaty. A gang of residents answers there and then. Returns ['ok', 'name', 'signed' => bool, 'said' => their words] or ['ok' => false, 'why']. */
function pact_offer(int $gang, int $by, int $to, array $in): array
{
    global $db;
    $draft = pact_draft($in);
    if (is_string($draft)) {
        return ['ok' => false, 'why' => $draft];
    }
    $out = gang_act($gang, $by, 'president', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $to, $draft): array {
        if ($to === $gang || !isset($gangs[$to])) {
            gang_refuse('There is nobody there to sign with.');
        }
        $id = pact_write($g, $gangs[$to], $by, $draft);
        $boss = (int)$gangs[$to]['gangPRESIDENT'];
        if (pact_manner($to) === '') {
            event_add($boss, gang_link($g) . " would like your gang to sign something. <a href='pacts.php#offers'>Read it</a>");
        }
        return ['id' => $id, 'name' => gang_plain($gangs[$to]['gangNAME'])];
    }, array_filter([(int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$to], 0)]), [$to]);
    if ($out['ok'] && pact_manner($to) !== '') {
        $p = $db->row('SELECT * FROM `v4_pacts` WHERE `id` = ?', [$out['id']]);
        [$yes, $said] = pact_judge(pact_manner($to), $p, $gang);
        $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$to], 0);
        $done = $yes ? pact_sign($to, $boss, $out['id']) : pact_refuse($to, $boss, $out['id']);
        return ['signed' => $yes && $done['ok'], 'said' => $yes && !$done['ok'] ? $done['why'] : $said] + $out;
    }
    return $out + ['signed' => false, 'said' => ''];
}

/** Write an offer down. Both gangs are locked. */
function pact_write(array $a, array $b, int $by, array $draft): int
{
    global $db;
    [$x, $y] = [(int)$a['gangID'], (int)$b['gangID']];
    $why = pact_bar($x, $y) ?? pact_short_of($draft, $a, $b);
    if ($why !== null) {
        gang_refuse($why);
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_pacts` WHERE `state` = 'offer' AND `a` = ? AND `offered` > ?", [$x, time() - MCC_PACT_OFFER_DAYS * 86400], 0) >= MCC_PACT_OFFERS) {
        gang_refuse('You have ' . MCC_PACT_OFFERS . ' offers out. Wait for an answer to one of them.');
    }
    if ($db->value("SELECT 1 FROM `v4_pacts` WHERE `state` = 'offer' AND `a` IN (?, ?) AND `b` IN (?, ?) AND `offered` > ?", [$x, $y, $x, $y, time() - MCC_PACT_OFFER_DAYS * 86400]) !== null) {
        gang_refuse('There is an offer lying between you already. Answer that, or take it back.');
    }
    if ((int)$a['gangPRESIDENT'] > 0 && (int)$b['gangPRESIDENT'] > 0 && accounts_shared([(int)$a['gangPRESIDENT'], (int)$b['gangPRESIDENT']]) !== []) {
        gang_refuse('A treaty takes two. These two would be signed with the same pen.');
    }
    return $db->insert('v4_pacts', ['a' => $x, 'b' => $y, 'a_name' => $a['gangNAME'], 'b_name' => $b['gangNAME'], 'by_a' => $by, 'terms' => json_encode($draft['terms']), 'hidden' => $draft['hidden'], 'length' => $draft['length'], 'bond' => $draft['bond'],
        'penalty' => $draft['penalty'], 'dowry' => $draft['dowry'], 'payer' => $draft['payer'], 'offered' => time()]);
}

/** An offer to, or from, a gang that is still open; locked. */
function pact_open_offer(int $pact, int $gang, string $side): array
{
    global $db;
    $p = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND `{$side}` = ? AND `state` = 'offer' FOR UPDATE", [$pact, $gang]);
    if ($p === null || (int)$p['offered'] < time() - MCC_PACT_OFFER_DAYS * 86400) {
        gang_refuse('That offer is not on the table any more.');
    }
    return $p;
}

/** Sign what was offered. The bonds and the dowry leave the vaults now, both or neither. */
function pact_sign(int $gang, int $by, int $pact): array
{
    global $db;
    $from = (int)$db->value('SELECT `a` FROM `v4_pacts` WHERE `id` = ? AND `b` = ?', [$pact, $gang], 0);
    $out = gang_act($gang, $by, 'president', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $pact, $from): array {
        $p = pact_open_offer($pact, $gang, 'b');
        $a = $gangs[$from] ?? gang_refuse('They are not a gang any more.');
        if (spy_hands_off($by, $gang) || spy_hands_off((int)$p['by_a'], $from)) {
            gang_refuse('Not with that hand on the pen.');
        }
        $why = pact_bar($gang, $from) ?? pact_short_of($p, $a, $g);
        if ($why === null && accounts_shared([(int)$p['by_a'], $by]) !== []) {
            $why = 'A treaty takes two. These two would be signed with the same pen.';
        }
        if ($why !== null) {
            gang_refuse($why);
        }
        [$x, $y] = [pact_stake($p, 'a'), pact_stake($p, 'b')];
        if (!vault_take($from, $x) || !vault_take($gang, $y)) {
            gang_refuse('One of the vaults does not hold what was promised.');
        }
        $now = time();
        $db->exec("UPDATE `v4_pacts` SET `state` = 'on', `by_b` = ?, `a_name` = ?, `b_name` = ?, `signed` = ?, `ends` = ?, `held_a` = `bond`, `held_b` = `bond`, `held_d` = `dowry`, `week` = ?, `respect_a` = ?, `respect_b` = ? WHERE `id` = ?",
            [$by, $a['gangNAME'], $g['gangNAME'], $now, $now + (int)$p['length'] * 86400, turf_week(), (int)$a['gangRESPECT'], (int)$g['gangRESPECT'], $pact]);
        $line = fn (array $x, int $put): string => 'A treaty with ' . gang_link($x) . " is signed, for {$p['length']} days" . ($put > 0 ? ', with ' . money_formatter($put) . ' of ours held by the city' : '') . ". <a href='pacts.php'>Read it</a>";
        gang_log($gang, $line($a, $y));
        gang_log($from, $line($g, $x));
        if (pact_manner($from) === '' && isset($people[(int)$a['gangPRESIDENT']])) {
            event_add((int)$a['gangPRESIDENT'], gang_link($g) . " have signed. The treaty is in force. <a href='pacts.php'>Read it</a>");
        }
        if ((int)$p['hidden'] === 0) {
            wire_post('gang', $by, 'signed a treaty with ' . gang_plain($a['gangNAME']) . ' for ' . gang_plain($g['gangNAME']));
        }
        return ['name' => gang_plain($a['gangNAME']), 'put' => $y, 'spies' => isset(pact_terms($p)['spies'])];
    }, array_filter([$from > 0 ? (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$from], 0) : 0]), $from > 0 ? [$from] : []);
    if ($out['ok'] && $out['spies']) {
        spy_papers($gang, $from, time() + MCC_PACT_GRACE);
    }
    return $out;
}

/** Turn an offer down, or with $mine take your own back. */
function pact_refuse(int $gang, int $by, int $pact, bool $mine = false): array
{
    global $db;
    return gang_act($gang, $by, 'president', function () use ($db, $gang, $pact, $mine): array {
        $p = pact_open_offer($pact, $gang, $mine ? 'a' : 'b');
        $db->exec("UPDATE `v4_pacts` SET `state` = 'over', `how` = ?, `ended` = ? WHERE `id` = ?", [$mine ? 'back' : 'refused', time(), $pact]);
        if (!$mine && pact_manner($gang) === '') {
            gang_log((int)$p['a'], e(gang_plain($p['b_name'])) . ' read our treaty and handed it back unsigned.');
        }
        return ['name' => gang_plain($p[$mine ? 'b_name' : 'a_name'])];
    });
}

/** End it decently: three days from now, with everything still in force until then. Not while a call is waiting for an answer. */
function pact_give_notice(int $gang, int $by, int $pact): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g) use ($db, $gang, $pact): array {
        $p = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND `state` = 'on' AND (`a` = ? OR `b` = ?) FOR UPDATE", [$pact, $gang, $gang]);
        if ($p === null) {
            gang_refuse('That is not a treaty of yours, or it is over.');
        }
        $ends = time() + MCC_PACT_NOTICE;
        if ($p['notice'] !== '' || (int)$p['ends'] <= $ends) {
            gang_refuse('It is nearly over as it is.');
        }
        if ($db->value("SELECT 1 FROM `v4_pact_calls` WHERE `pact` = ? AND `called` = ? AND `state` = 'open' FOR UPDATE", [$pact, $gang]) !== null) {
            gang_refuse('They have called you. Answer that first: nobody gives notice with the bell ringing.');
        }
        $side = pact_side($p, $gang);
        $db->exec('UPDATE `v4_pacts` SET `notice` = ?, `ends` = ? WHERE `id` = ?', [$side, $ends, $pact]);
        $them = (int)$p[pact_other($side)];
        gang_log($gang, 'We have given notice to ' . e(gang_plain($p[pact_other($side) . '_name'])) . '. The treaty holds until ' . date('l H:i', $ends) . '.');
        gang_log($them, gang_link($g) . ' have given notice. The treaty holds until ' . date('l H:i', $ends) . '.');
        return ['name' => gang_plain($p[pact_other($side) . '_name']), 'ends' => $ends];
    });
}

/** Tear it up, to their faces. It costs what the paper says. */
function pact_tear(int $gang, int $by, int $pact): array
{
    global $db;
    $p = $db->row("SELECT `a`, `b` FROM `v4_pacts` WHERE `id` = ? AND (`a` = ? OR `b` = ?)", [$pact, $gang, $gang]);
    return gang_act($gang, $by, 'president', function (array $g) use ($db, $gang, $pact): array {
        $p = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND `state` = 'on' AND (`a` = ? OR `b` = ?) FOR UPDATE", [$pact, $gang, $gang]);
        if ($p === null) {
            gang_refuse('That is not a treaty of yours, or it is over.');
        }
        $side = pact_side($p, $gang);
        return ['name' => gang_plain($p[pact_other($side) . '_name']), 'cost' => pact_break($p, $side, 'word', 'Tore it up')];
    }, [], $p === null ? [] : [(int)$p['a'], (int)$p['b']]);
}

/* ---- the end of one ---- */

/** Write one line in the book. */
function pact_book(array $p, string $side, string $term, bool $kept, string $note): void
{
    global $db;
    $them = pact_other($side);
    $db->insert('v4_pact_book', ['gang' => (int)$p[$side], 'gang_name' => $p["{$side}_name"], 'other' => (int)$p[$them], 'other_name' => $p["{$them}_name"], 'pact' => (int)$p['id'], 'term' => $term, 'kept' => $kept ? 1 : 0, 'at' => time(), 'note' => substr($note, 0, 255)]);
}

/** A promise has been broken by one side. Pays the penalty and ends the treaty; returns what it cost them. Both gangs and the row are locked. */
function pact_break(array $p, string $side, string $term, string $note): int
{
    $cost = pact_over($p, 'broken', $side, $term, $note);
    [$who, $them] = [gang_plain($p["{$side}_name"]), gang_plain($p[pact_other($side) . '_name'])];
    $line = '<b>' . e($who) . '</b> broke the treaty with <b>' . e($them) . '</b>: ' . e(lcfirst($note)) . '.' . ($cost > 0 ? ' ' . money_formatter($cost) . ' of their bond ' . ($term === 'spies' ? 'is forfeit, and stays with the city.' : 'has gone to ' . e($them) . '.') : '') . " <a href='pacts.php?gang={$p[$side]}'>It is in the book</a>";
    gang_log((int)$p['a'], $line);
    gang_log((int)$p['b'], $line);
    wire_post('gang', 0, substr($who, 0, 60) . ' broke their treaty with ' . substr($them, 0, 60) . '. ' . $note);
    return $cost;
}

/**
 * Settle a treaty. 'kept': it ran its time, bonds go back and the dowry to whoever it was for. 'notice': the same, and the dowry is
 * shared by the days that were served. 'broken' by $side: their penalty goes across, and the dowry to whoever kept their word.
 * 'void': staff set it aside; every side has back what it put up. 'folded': $side is no more; its bond and any dowry it was paying are returned here as the result, for gang_close() to share out.
 * Whatever the city held is paid out to the last dollar, to a vault that exists. Returns the penalty, or for 'folded' what is owed.
 */
function pact_over(array $p, string $how, string $side = '', string $term = '', string $note = ''): int
{
    global $db;
    $now = time();
    [$a, $b, $d] = [(int)$p['held_a'], (int)$p['held_b'], (int)$p['held_d']];
    $payer = $p['payer'];
    $fine = 0;
    $to = ['a' => $a, 'b' => $b];
    if ($how === 'broken') {
        $fine = intdiv($to[$side] * (int)$p['penalty'], 100);
        $to[$side] -= $fine;
        $to[pact_other($side)] += $term === 'spies' ? 0 : $fine;       // over a spy it is forfeit, and goes to neither
    }
    if ($d > 0) {
        $gets = pact_other($payer);
        if ($how === 'kept' || ($how === 'broken' && $side === $payer)) {
            $to[$gets] += $d;
        } elseif ($how === 'notice') {
            $part = (int)floor($d * min(1, max(0, $now - (int)$p['signed']) / max(1, (int)$p['length'] * 86400)));
            $to[$gets] += $part;
            $to[$payer] += $d - $part;
        } else {
            $to[$payer] += $d;
        }
    }
    if ($db->exec("UPDATE `v4_pacts` SET `state` = 'over', `how` = ?, `ended` = ?, `broke` = ?, `broke_term` = ?, `paid` = ?, `held_a` = 0, `held_b` = 0, `held_d` = 0 WHERE `id` = ? AND `state` = 'on'", [$how, $now, $how === 'broken' ? $side : '', $term, $fine, (int)$p['id']]) !== 1) {
        return 0;
    }
    foreach ($to as $s => $sum) {
        if ($sum > 0 && !($how === 'folded' && $s === $side)) {
            vault_give((int)$p[$s], $sum);
        }
    }
    $db->exec("UPDATE `v4_pact_calls` SET `state` = 'void' WHERE `pact` = ? AND `state` = 'open'", [(int)$p['id']]);
    if ($how === 'broken') {
        pact_book($p, $side, $term, false, $note);
        pact_book($p, pact_other($side), 'word', true, 'Kept to it until the other side did not');
    } elseif ($how === 'kept') {
        foreach (pact_terms($p) as $k => $v) {
            foreach ($k === 'cut' ? [$v[1]] : ['a', 'b'] as $s) {
                pact_book($p, $s, $k, true, "For {$p['length']} days");
            }
        }
        if ($d > 0) {
            pact_book($p, $payer, 'dowry', true, money_formatter($d) . ', paid over in full');
        }
    } elseif ($how === 'notice') {
        pact_book($p, $p['notice'] ?: 'a', 'notice', true, 'Gave notice, and kept to it until the end');
    }
    if ($how === 'kept' || $how === 'notice') {
        foreach (['a', 'b'] as $s) {
            gang_log((int)$p[$s], 'The treaty with ' . e(gang_plain($p[pact_other($s) . '_name'])) . ' has run its time' . ($how === 'kept' ? ', and every word of it was kept' : '') . '.' . ($to[$s] > 0 ? ' ' . money_formatter($to[$s]) . ' came back from the city.' : ''));
        }
    }
    return $how === 'folded' ? $to[$side] : $fine;
}

/** For staff: a treaty is over as if it had never been. Each side has back what it put up, nobody broke anything, and the book says nothing. Returns the row, or null. */
function pact_void(int $id): ?array
{
    return pact_locked($id, function (array $p): array {
        pact_over($p, 'void');
        foreach (['a', 'b'] as $s) {
            $sum = pact_stake($p, $s);
            gang_log((int)$p[$s], 'The people who run the city have set aside the treaty with ' . e(gang_plain($p[pact_other($s) . '_name'])) . '. Nobody broke it.' . ($sum > 0 ? ' ' . money_formatter($sum) . ' came back from the city.' : ''));
        }
        return $p;
    });
}

/** A gang is closing: end its treaties, and hand back what the city holds of its money for gang_close() to share out. The gang is locked. */
function pact_fold(int $gang): int
{
    global $db;
    $sum = 0;
    foreach ($db->all("SELECT * FROM `v4_pacts` WHERE `state` = 'on' AND (`a` = ? OR `b` = ?) ORDER BY `id` FOR UPDATE", [$gang, $gang]) as $p) {
        $side = pact_side($p, $gang);
        $sum += pact_over($p, 'folded', $side);
        gang_log((int)$p[pact_other($side)], e(gang_plain($p["{$side}_name"])) . ' are no more, and the treaty with them has gone the same way.');
    }
    $db->exec("UPDATE `v4_pacts` SET `state` = 'over', `how` = 'folded', `ended` = ? WHERE `state` = 'offer' AND (`a` = ? OR `b` = ?)", [time(), $gang, $gang]);
    return $sum;
}

/* ---- what the rest of the game reports ---- */

/**
 * War has been declared. If the two had promised not to, that is that. And if somebody had called the declarer into a war with
 * these people, the call is answered. Runs inside gang_declare(), with both gangs locked.
 */
function pact_declared(int $gang, int $on): void
{
    global $db;
    $p = pact_between($gang, $on, true);
    if ($p !== null && array_intersect_key(pact_terms($p), ['war' => 1, 'arms' => 1])) {
        pact_break($p, pact_side($p, $gang), 'war', 'Declared war on them');
    }
    foreach ($db->all("SELECT `c`.`id` AS `call`, `p`.* FROM `v4_pact_calls` AS `c` INNER JOIN `v4_pacts` AS `p` ON `p`.`id` = `c`.`pact` WHERE `c`.`called` = ? AND `c`.`enemy` = ? AND `c`.`state` = 'open' FOR UPDATE", [$gang, $on]) as $c) {
        pact_answered($c, $gang);
    }
}

/** A call has been answered. */
function pact_answered(array $c, int $gang): void
{
    global $db;
    if ($db->exec("UPDATE `v4_pact_calls` SET `state` = 'met' WHERE `id` = ? AND `state` = 'open'", [(int)$c['call']]) === 1) {
        $side = pact_side($c, $gang);
        pact_book($c, $side, 'arms', true, 'Came when they were called');
        gang_log((int)$c[pact_other($side)], e(gang_plain($c["{$side}_name"])) . ' have come. It is their war too now.');
    }
}

/** Why an ordinary member may not lean on this block's holder, or null: their gang has promised not to. Whoever may decide on war can break it. */
function pact_forbids(int $gang, int $theirs, int $userid): ?string
{
    if ($gang === 0 || $theirs === 0 || $gang === $theirs) {
        return null;
    }
    $p = once("pact_{$gang}_{$theirs}", fn (): array => [pact_between($gang, $theirs)])[0];
    if ($p === null || !isset(pact_terms($p)['blocks'])) {
        return null;
    }
    global $db;
    $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
    return $g !== null && !gang_can(gang_powers($g, $userid), 'war') ? 'Your gang has signed a treaty with theirs, and this block is in it. It is not yours to break.' : null;
}

/** What it would cost to lean on this holder, as a line of HTML for somebody who may; '' when nothing is in the way. */
function pact_warning(int $gang, int $theirs): string
{
    if ($gang === 0 || $theirs === 0 || $gang === $theirs) {
        return '';
    }
    $p = once("pact_{$gang}_{$theirs}", fn (): array => [pact_between($gang, $theirs)])[0];
    if ($p === null || !isset(pact_terms($p)['blocks'])) {
        return '';
    }
    $cost = intdiv((int)$p['bond'] * (int)$p['penalty'], 100);
    return "<p class='why'>" . ui_icon('news', 18) . '<span>This breaks your treaty with <b>' . e(gang_plain($p[pact_other(pact_side($p, $gang)) . '_name'])) . '</b>. ' . ($cost > 0 ? money_formatter($cost) . ' of your bond goes to them, and it' : 'It') . ' stays in the book for good.</span></p>';
}

/** Somebody has sent word that they are taking a block from a player. If their gangs had promised, one of them has just broken it. */
function pact_leaned(int $userid, int $block): void
{
    global $db;
    $l = $db->row('SELECT `u`.`gang`, `v`.`gang` AS `theirs` FROM `v4_leans` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`by_user` INNER JOIN `users` AS `v` ON `v`.`userid` = `l`.`against` WHERE `l`.`block` = ? AND `l`.`live` = 1 AND `l`.`by_user` = ?', [$block, $userid]);
    if ($l === null || (int)$l['gang'] === 0 || (int)$l['theirs'] === 0 || (int)$l['gang'] === (int)$l['theirs']) {
        return;
    }
    $db->transaction(function () use ($l, $block): void {
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [(int)$l['gang'], (int)$l['theirs']]);
        $p = pact_between((int)$l['gang'], (int)$l['theirs'], true);
        if ($p !== null && isset(pact_terms($p)['blocks'])) {
            pact_break($p, pact_side($p, (int)$l['gang']), 'blocks', 'Went after ' . racket_block($block)['name'] . ' in ' . city_name(intdiv($block, 100)));
        }
    });
}

/** A hearing has found a spy from one gang in another. If there was a promise about that, it is broken. One who was in there before it was signed has two days to be called home, and a gang with nobody at its head to call them is let off. */
function pact_spied(int $home, int $target, string $name): void
{
    global $db;
    $db->transaction(function () use ($db, $home, $target, $name): void {
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$home, $target]);
        $p = pact_between($home, $target, true);
        if ($p !== null && isset(pact_terms($p)['spies']) && (int)$p['signed'] < time() - MCC_PACT_GRACE
            && $db->value('SELECT 1 FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangID` = ?', [$home]) !== null) {
            pact_break($p, pact_side($p, $home), 'spies', "{$name} was found writing home to them");
        }
    });
}

/* ---- shared wars ---- */

/** Call an ally into a war. Their time to answer starts now, and a quiet treaty is quiet no longer. */
function pact_call(int $gang, int $by, int $pact, int $war): array
{
    global $db;
    $p = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND (`a` = ? OR `b` = ?)", [$pact, $gang, $gang]);
    $ally = $p === null ? 0 : (int)$p[pact_other(pact_side($p, $gang))];
    $enemy = gang_war_against($gang, $war);
    $out = gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $pact, $war, $ally, $enemy): array {
        $now = time();
        $p = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND `state` = 'on' AND (`a` = ? OR `b` = ?) FOR UPDATE", [$pact, $gang, $gang]);
        $arms = $p === null ? null : (pact_terms($p)['arms'] ?? null);
        $w = $db->row('SELECT `w`.*, `t`.`ends` FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE `w`.`warID` = ? AND ' . MCC_WAR_LIVE, [$war]);
        $why = match (true) {
            $arms === null || !isset($gangs[$ally]) => 'They never promised to come.',
            $w === null || $enemy === 0 || !isset($gangs[$enemy]) => 'That war is over.',
            $enemy === $ally => 'It is them you are at war with.',
            $arms === 'def' && (int)$w['warDECLARED'] !== $gang => 'They promised to come if war was declared on you. You declared this one yourself.',
            $db->value('SELECT 1 FROM `v4_pact_calls` WHERE `pact` = ? AND `caller` = ? AND (`war` = ? OR `at` > ?)', [$pact, $gang, $war, $now - MCC_PACT_CALL_EVERY]) !== null => 'You have called them already. An ally is not a doorbell: once a week.',
            (int)$db->value("SELECT COUNT(*) FROM `v4_pact_calls` WHERE `war` = ? AND `enemy` = ? AND `state` IN ('open', 'met')", [$war, $enemy], 0) >= MCC_PACT_CALL_MOST => 'You have ' . MCC_PACT_CALL_MOST . ' allies in this war already, and more would not be a war.',
            (int)$db->value('SELECT MAX(`ended`) FROM `v4_wars` WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)', [$ally, $enemy, $enemy, $ally], 0) > $now - MCC_WAR_TRUCE_HOURS * 3600 => 'They have only just made peace with those people, and the truce holds them. Ask again when it is over.',
            pact_manner($ally) !== '' && pact_manner($enemy) === '' && !gang_war_between($ally, $enemy) && resident_war_rest($enemy) => 'Residents have begun a war on those people in the last fortnight, and will not begin another. Nobody has broken their word.',
            default => null,
        };
        if ($why !== null) {
            gang_refuse($why);
        }
        $id = $db->insert('v4_pact_calls', ['pact' => $pact, 'war' => $war, 'caller' => $gang, 'called' => $ally, 'enemy' => $enemy, 'enemy_name' => $gangs[$enemy]['gangNAME'], 'at' => $now, 'due' => $now + MCC_PACT_CALL_HOURS * 3600]);
        $db->exec('UPDATE `v4_pacts` SET `hidden` = 0 WHERE `id` = ?', [$pact]);
        gang_log($gang, 'We have called on ' . gang_link($gangs[$ally]) . ' to come to the war with ' . gang_link($gangs[$enemy]) . '.');
        gang_log($ally, gang_link($g) . ' have called on us. We are to be at war with ' . gang_link($gangs[$enemy]) . ' by ' . date('l H:i', $now + MCC_PACT_CALL_HOURS * 3600) . ", or our word is broken. <a href='pacts.php#calls'>Answer</a>");
        gang_log($enemy, gang_link($g) . ' have called ' . gang_link($gangs[$ally]) . ' into the war against us.');
        if (pact_manner($ally) === '') {
            event_add((int)$gangs[$ally]['gangPRESIDENT'], gang_link($g) . ' have called on your gang to come to their war. You have ' . MCC_PACT_CALL_HOURS . " hours. <a href='pacts.php#calls'>Answer</a>");
        }
        $already = gang_war_between($ally, $enemy);
        if ($already) {
            pact_answered(['call' => $id] + $p, $ally);
        }
        return ['id' => $id, 'name' => gang_plain($gangs[$ally]['gangNAME']), 'came' => $already];
    }, array_filter([$ally > 0 ? (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$ally], 0) : 0]), array_values(array_filter([$ally, $enemy])));
    if ($out['ok'] && !$out['came'] && pact_manner($ally) !== '') {
        $out['came'] = pact_resident_answer($ally, $out['id']);
    }
    return $out;
}

/** The calls a gang has to answer: with the names on both sides. */
function pact_calls(int $gang): array
{
    global $db;
    return $db->all("SELECT `c`.*, IF(`p`.`a` = `c`.`caller`, `p`.`a_name`, `p`.`b_name`) AS `caller_name`, `p`.`bond`, `p`.`penalty` FROM `v4_pact_calls` AS `c` INNER JOIN `v4_pacts` AS `p` ON `p`.`id` = `c`.`pact` WHERE `c`.`called` = ? AND `c`.`state` = 'open' ORDER BY `c`.`due`", [$gang]);
}

/** Answer a call: declare war on the enemy, with nothing staked. gang_declare() tells pact_declared(), which writes it down. */
function pact_come(int $gang, int $by, int $call): array
{
    global $db;
    $enemy = (int)$db->value("SELECT `enemy` FROM `v4_pact_calls` WHERE `id` = ? AND `called` = ? AND `state` = 'open'", [$call, $gang], 0);
    return $enemy > 0 ? gang_declare($gang, $by, $enemy, 0, true) : ['ok' => false, 'why' => 'Nobody is calling you.'];
}

/* ---- the clock ---- */

/** Whatever has come due: offers nobody answered, treaties that have run, calls nobody came to, the Monday shares, and what residents are up to. */
function pacts_tick(?int $now = null): void
{
    global $db;
    $now ??= time();
    $db->exec("UPDATE `v4_pacts` SET `state` = 'over', `how` = 'lapsed', `ended` = ? WHERE `state` = 'offer' AND `offered` < ?", [$now, $now - MCC_PACT_OFFER_DAYS * 86400]);
    foreach ($db->all("SELECT `id`, `pact` FROM `v4_pact_calls` WHERE `state` = 'open' AND `due` <= ? LIMIT 20", [$now]) as $c) {
        spy_try(fn () => pact_call_due((int)$c['id'], $now));
    }
    foreach ($db->all("SELECT `id` FROM `v4_pacts` WHERE `state` = 'on' AND `week` <> ? AND `terms` LIKE '%\"cut\"%' LIMIT 40", [turf_week($now)]) as $p) {
        spy_try(fn () => pact_cut((int)$p['id'], $now));
    }
    foreach ($db->all("SELECT `id` FROM `v4_pacts` WHERE `state` = 'on' AND `ends` <= ? LIMIT 40", [$now]) as $p) {
        spy_try(fn () => pact_locked((int)$p['id'], function (array $p) use ($now): void {
            if ((int)$p['ends'] <= $now) {
                pact_over($p, $p['notice'] !== '' ? 'notice' : 'kept');
            }
        }));
    }
    // a gang that went without gang_close() cannot hold anybody to anything: the other side has its own back
    foreach ($db->all("SELECT `p`.`id`, `x`.`gangID` AS `is_a`, `y`.`gangID` AS `is_b` FROM `v4_pacts` AS `p` LEFT JOIN `gangs` AS `x` ON `x`.`gangID` = `p`.`a` LEFT JOIN `gangs` AS `y` ON `y`.`gangID` = `p`.`b` WHERE `p`.`state` = 'on' AND (`x`.`gangID` IS NULL OR `y`.`gangID` IS NULL) LIMIT 20") as $r) {
        spy_try(fn () => pact_locked((int)$r['id'], fn (array $p): int => pact_over($p, 'folded', $r['is_a'] === null ? 'a' : 'b')));
    }
    if (spy_residents_may()) {
        spy_try(fn () => pact_residents($now));
    }
}

/** Do something with a treaty that is in force, with both gangs and the row locked. */
function pact_locked(int $id, callable $do): mixed
{
    global $db;
    $p = $db->row('SELECT `a`, `b` FROM `v4_pacts` WHERE `id` = ?', [$id]);
    return $p === null ? null : $db->transaction(function () use ($db, $id, $p, $do): mixed {
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [(int)$p['a'], (int)$p['b']]);
        $row = $db->row("SELECT * FROM `v4_pacts` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [$id]);
        return $row === null ? null : $do($row);
    });
}

/** The time to answer a call is up. They came, or there is nothing left to come to, or their word is broken. */
function pact_call_due(int $id, int $now): void
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_pact_calls` WHERE `id` = ?', [$id]);
    pact_locked((int)$c['pact'], function (array $p) use ($db, $id): void {
        $c = $db->row("SELECT * FROM `v4_pact_calls` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$id]);
        if ($c === null) {
            return;
        }
        $called = (int)$c['called'];
        if (gang_war_between($called, (int)$c['enemy'])) {
            pact_answered(['call' => $id] + $p, $called);
        } elseif (!fight_at_war((int)$c['caller'], (int)$c['enemy']) || (int)$db->value('SELECT MAX(`ended`) FROM `v4_wars` WHERE `started` >= ? AND ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?))', [(int)$c['at'] - 86400, $called, (int)$c['enemy'], (int)$c['enemy'], $called], 0) > 0) {
            $db->exec("UPDATE `v4_pact_calls` SET `state` = 'void' WHERE `id` = ?", [$id]);          // the war is over, or they came and it ended
        } else {
            $db->exec("UPDATE `v4_pact_calls` SET `state` = 'broken' WHERE `id` = ?", [$id]);
            pact_break($p, pact_side($p, $called), 'arms', 'Did not come when they were called against ' . gang_plain($c['enemy_name']));
        }
    });
}

/** The Monday share: a part of what the streets brought the payer's vault for each week that has been settled since the last. A vault with nothing left in it is a broken word. */
function pact_cut(int $id, int $now): void
{
    global $db;
    $week = turf_week($now);
    if ((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_turf_week'", [], '') !== $week) {
        return;                                                     // Monday's money is not out yet
    }
    pact_locked($id, function (array $p) use ($db, $week): void {
        [$n, $side] = pact_terms($p)['cut'] ?? [0, 'a'];
        if ($n === 0 || $p['week'] === $week) {
            return;
        }
        [$from, $to] = [(int)$p[$side], (int)$p[pact_other($side)]];
        $sum = intdiv((int)$db->value('SELECT SUM(`money`) FROM `v4_block_pay` WHERE `gang` = ? AND `week` >= ? AND `week` < ?', [$from, $p['week'], $week], 0) * (int)$n, 100);
        $db->exec('UPDATE `v4_pacts` SET `week` = ? WHERE `id` = ?', [$week, (int)$p['id']]);
        if ($sum === 0) {
            return;
        }
        if (!vault_take($from, $sum)) {
            pact_break($p, $side, 'cut', 'The share was due and the vault was empty');
            return;
        }
        vault_give($to, $sum);
        gang_log($from, money_formatter($sum) . ' of the streets\' money went to ' . e(gang_plain($p[pact_other($side) . '_name'])) . ', as promised.');
        gang_log($to, money_formatter($sum) . ' came from ' . e(gang_plain($p["{$side}_name"])) . ', our share of their streets.');
    });
}

/* ---- residents ---- */

/** What a gang of residents says to an offer: [yes or no, their words]. The same offer from the same gang always gets the same answer. */
function pact_judge(string $charter, array $p, int $from): array
{
    global $db;
    $t = pact_terms($p);
    $word = pact_word($from);
    $me = pact_side($p, $from) === 'a' ? 'b' : 'a';
    if (($t['cut'][1] ?? '') === $me || $p['payer'] === $me) {
        return [false, 'They read as far as the part where they pay you, and passed the paper back.'];
    }
    if ($word['last'] > time() - 14 * 86400) {
        return [false, 'They have the book open at your page. "Not this fortnight," somebody says, and turns it round so that you can read it too.'];
    }
    if ((int)$p['bond'] > MCC_PACT_RESIDENT_BOND) {
        return [false, '"That is a lot of money to leave with the city," they say. They put up ' . money_formatter(MCC_PACT_RESIDENT_BOND) . ' for a promise and never more.'];
    }
    $them = $db->row('SELECT `gangRESPECT` AS `r` FROM `gangs` WHERE `gangID` = ?', [$from]);
    $us = $db->row('SELECT `gangRESPECT` AS `r` FROM `gangs` WHERE `gangID` = ?', [(int)$p[$me]]);
    return match ($charter) {
        'tally' => (int)$p['bond'] < 5000 ? [false, '"And if you do not?" they ask, about each line. They want something behind it: a bond of $5,000 at the least.'] : ((int)$p['penalty'] < 100 ? [true, 'They sign, and one of them works out on the blotter what it would cost to stop.'] : [true, 'They sign in three places and give you a receipt.']),
        'lamps' => $word['broken'] > 0 ? [false, 'They remember a promise you broke, and the date, and what the weather was like.'] : (!isset($t['arms']) ? [false, '"Would you come if we called?" they ask. It does not say so, so they will not sign.'] : [true, 'They sign, all of them, in a row. One of them shakes your hand for too long.']),
        'choir' => (int)$p['hidden'] === 1 ? [false, 'They do not sign what they cannot sing about. Offer it in the open.'] : ((int)($them['r'] ?? 0) < (int)(($us['r'] ?? 0) * 0.6) ? [false, 'They are very polite about it. They would like to see you do a little better first.'] : [true, 'They sign, and then they sing. You wait for it to be over.']),
        'eels' => [true, (int)$p['length'] > 7 ? 'They sign without reading it. Somebody whistles when they see how long it is.' : 'They sign without reading it, and order for everybody.'],
        'widow' => !isset($t['spies']) ? [false, 'Mrs Tolliver takes off her glasses. "It does not say anything here about spies, dear."'] : ($word['lately'] > 0 ? [false, 'Mrs Tolliver has read the book. She does not say so. She offers you a biscuit and wishes you well.'] : [true, 'Mrs Tolliver signs, blots it, and puts it in the drawer with the others. "I do hope so," she says.']),
        default => [false, 'They do not sign things.'],
    };
}

/** Would this gang of residents break this treaty now? Each has one reason, and only that one. */
function pact_breaks(string $charter, array $p, string $side, int $now): bool
{
    global $db;
    $gone = ($now - (int)$p['signed']) / 86400;
    $them = pact_other($side);
    return match ($charter) {
        'tally' => (int)$p['penalty'] < 100 && $gone >= (int)$p['length'] * 2 / 3,       // when it costs less than it is worth to them
        'choir' => (int)$db->value('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [(int)$p[$them]], 0) < (int)$p["respect_{$them}"] * 0.8,         // when you are not doing well any more
        'eels' => $gone >= 8,                                                            // when they are bored
        'widow' => $db->value('SELECT 1 FROM `v4_pact_book` WHERE `gang` = ? AND `kept` = 0 AND `at` > ? LIMIT 1', [(int)$p[$them], (int)$p['signed']]) !== null,   // when you have broken your word to anybody
        default => false,                                                                // the lamplighters do not
    };
}

/** Whose call do they answer? */
function pact_comes(string $charter, array $p, string $side, array $c): bool
{
    global $db;
    return match ($charter) {
        'lamps' => true,
        'tally' => (int)$p['penalty'] === 100,
        'eels' => (int)$c['at'] < (int)$p['signed'] + 7 * 86400,
        'choir' => (int)$db->value('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [(int)$c['caller']], 0) >= (int)$db->value('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [(int)$c['enemy']], 0),
        'widow' => (int)$db->value('SELECT `warDECLARED` FROM `gangwars` WHERE `warID` = ?', [(int)$c['war']], 0) === (int)$c['caller'],
        default => false,
    };
}

/** A gang of residents has been called. True if they came. If they will not, they say nothing, and the time runs out. */
function pact_resident_answer(int $gang, int $call): bool
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_pact_calls` WHERE `id` = ?', [$call]);
    $p = $db->row('SELECT * FROM `v4_pacts` WHERE `id` = ?', [(int)($c['pact'] ?? 0)]);
    if ($c === null || $p === null || !pact_comes(pact_manner($gang), $p, pact_side($p, $gang), $c)) {
        return false;
    }
    return pact_come($gang, (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0), $call)['ok'];
}

/** Can the residents start a war here without being bound by a treaty? resident_gang_feud() asks before it picks on anybody. */
function pact_free(int $gang, int $on): bool
{
    return pact_between($gang, $on) === null;
}

/** The residents' business with treaties, a little at a time: breaking one, calling for help, and offering a new one. */
function pact_residents(int $now): void
{
    global $db;
    $boss = array_column($db->all('SELECT `x`.`gang`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`'), 'gangPRESIDENT', 'gang');
    if (!$boss) {
        return;
    }
    $marks = implode(', ', array_fill(0, count($boss), '?'));
    $ids = array_map('intval', array_keys($boss));
    foreach ($db->all("SELECT * FROM `v4_pacts` WHERE `state` = 'on' AND (`a` IN ({$marks}) OR `b` IN ({$marks})) ORDER BY RAND() LIMIT 40", [...$ids, ...$ids]) as $p) {
        foreach (['a', 'b'] as $side) {
            $g = (int)$p[$side];
            if (!isset($boss[$g])) {
                continue;
            }
            if (pact_breaks(pact_manner($g), $p, $side, $now)) {
                pact_tear($g, (int)$boss[$g], (int)$p['id']);
                continue 2;
            }
            $arms = pact_terms($p)['arms'] ?? null;
            $war = $arms === null ? null : $db->row('SELECT `w`.`warID`, `w`.`warDECLARER` FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE `w`.`warDECLARED` = ? AND `w`.`warDECLARER` <> ? AND `w`.`warTIME` < ? AND ' . MCC_WAR_LIVE . ' LIMIT 1', [$g, (int)$p[pact_other($side)], $now - 2 * 3600]);
            if ($war !== null && !(isset($boss[(int)$p[pact_other($side)]], $boss[(int)$war['warDECLARER']]) && resident_wars() >= resident_wars_most())) {
                pact_call($g, (int)$boss[$g], (int)$p['id'], (int)$war['warID']);          // refused if they have called this week
            }
        }
    }
    if (random_int(1, 8) === 1) {
        pact_resident_offer($ids[random_int(0, count($ids) - 1)], $now);
    }
}

/** The kind of treaty a gang of residents writes. */
function pact_resident_draft(string $charter, int $most): array
{
    [, , $days, $bond] = MCC_PACT_MANNERS[$charter] ?? ['', '', 7, 0];
    $terms = ['tally' => ['war' => 1, 'blocks' => 1], 'lamps' => ['war' => 1, 'arms' => 'def'], 'choir' => ['war' => 1, 'spies' => 1], 'eels' => ['war' => 1, 'arms' => 'any'], 'widow' => ['war' => 1, 'spies' => 1, 'blocks' => 1]][$charter] ?? ['war' => 1];
    return ['terms' => $terms, 'length' => $days, 'bond' => $bond * 1000 <= $most ? $bond * 1000 : 0, 'penalty' => 100, 'dowry' => 0, 'payer' => '', 'hidden' => $charter !== 'choir' && random_int(1, 3) === 1 ? 1 : 0];
}

/** One of their gangs looks for a friend: one of the others, and one time in two a players' gang with somebody at home. */
function pact_resident_offer(int $gang, int $now, int $to = 0): ?int
{
    global $db;
    $free = "NOT EXISTS (SELECT 1 FROM `v4_pacts` AS `p` WHERE ((`p`.`a` = `g`.`gangID` AND `p`.`b` = ?) OR (`p`.`b` = `g`.`gangID` AND `p`.`a` = ?)) AND (`p`.`state` <> 'over' OR `p`.`ended` > ?))";
    $args = [$gang, $gang, $now - 10 * 86400];
    if ($to === 0 && random_int(1, 2) === 1) {
        // a players' gang hears from residents once in four days at most, and not at all if nobody is there
        $to = (int)$db->value("SELECT `g`.`gangID` FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE `u`.`laston` > ? AND `u`.`user_level` <> 0 AND {$free} AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `g`.`gangID`)
            AND NOT EXISTS (SELECT 1 FROM `v4_pacts` AS `q` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `q`.`a` WHERE `q`.`b` = `g`.`gangID` AND `q`.`offered` > ?) ORDER BY RAND() LIMIT 1", [$now - 3 * 86400, ...$args, $now - 4 * 86400], 0);
    }
    $to = $to ?: (int)$db->value("SELECT `g`.`gangID` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` <> ? AND {$free}
        AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `m` WHERE `m`.`gang` IN (`g`.`gangID`, ?) AND (SELECT COUNT(*) FROM `v4_pacts` AS `k` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = IF(`k`.`a` = `m`.`gang`, `k`.`b`, `k`.`a`) WHERE `k`.`state` = 'on' AND (`k`.`a` = `m`.`gang` OR `k`.`b` = `m`.`gang`)) >= 2)
        ORDER BY RAND() LIMIT 1", [$gang, ...$args, $gang], 0);         // two friends of their own kind each, or there would be nobody left to quarrel with
    if ($to === 0) {
        return null;
    }
    $both = array_column($db->all('SELECT `gangID`, `gangMONEY` FROM `gangs` WHERE `gangID` IN (?, ?)', [$gang, $to]), 'gangMONEY', 'gangID');
    $draft = pact_resident_draft(pact_manner($gang), (int)(min(array_map('intval', $both ?: [0])) * MCC_PACT_SHARE / 100));
    $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    $out = gang_act($gang, $boss, 'president', function (array $g, array $people, array $gangs) use ($to, $boss, $draft): array {
        if (!isset($gangs[$to])) {
            gang_refuse('');
        }
        $id = pact_write($g, $gangs[$to], $boss, $draft);
        if (pact_manner($to) === '') {
            event_add((int)$gangs[$to]['gangPRESIDENT'], gang_link($g) . " would like your gang to sign something. <a href='pacts.php#offers'>Read it</a>");
        }
        return ['id' => $id];
    }, array_filter([(int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$to], 0)]), [$to]);
    if (!$out['ok']) {
        return null;
    }
    if (pact_manner($to) !== '') {
        pact_sign($to, (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$to], 0), $out['id']);
    }
    return $out['id'];
}

/* ---- what gets out ---- */

/** A gang that has read about a quiet treaty gives it to the paper. Everybody can see it from then on. */
function pact_expose(int $gang, int $by, int $report): array
{
    global $db;
    return gang_act($gang, $by, 'war', function () use ($db, $gang, $report): array {
        $p = $db->row("SELECT `p`.* FROM `v4_spy_reports` AS `r` INNER JOIN `v4_spies` AS `s` ON `s`.`id` = `r`.`spy` INNER JOIN `v4_pacts` AS `p` ON `p`.`id` = `r`.`ref` WHERE `r`.`id` = ? AND `r`.`kind` = 'pact' AND `s`.`home` = ? AND `p`.`state` = 'on' AND `p`.`hidden` = 1", [$report, $gang]);
        if ($p === null || $db->exec('UPDATE `v4_pacts` SET `hidden` = 0 WHERE `id` = ? AND `hidden` = 1', [(int)$p['id']]) !== 1) {
            gang_refuse('There is nothing quiet about that one any more.');
        }
        [$a, $b] = [gang_plain($p['a_name']), gang_plain($p['b_name'])];
        wire_post('gang', 0, 'A quiet treaty has come to light, between ' . substr($a, 0, 60) . ' and ' . substr($b, 0, 60));
        foreach ([(int)$p['a'], (int)$p['b']] as $g) {
            gang_log($g, 'Our treaty with ' . e($g === (int)$p['a'] ? $b : $a) . ' is in the paper. Somebody has been writing to somebody.');
        }
        return ['a' => $a, 'b' => $b];
    });
}
