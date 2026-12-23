<?php
declare(strict_types=1);

/**
 * LMCodes: how things stand for somebody who has been away: what needs them now, what was lost and why, what is still theirs, and
 * which doors are new. back.php shows it. It only reads, and says nothing it has not looked up: the game does go on without a player
 * (a loan runs, minders leave, a mob comes back to a block), so nobody is told that all is as they left it.
 *
 * A system that can lose or need something adds itself with affairs_from(fn(int $userid, int $since, int $now): array), giving
 * ['now' => [[icon, title, words, href, button], ...], 'lost' => [[icon, words], ...]], all HTML.
 */
const MCC_AFFAIRS_DOORS = 4;               // new places shown at most
const MCC_AFFAIRS_VISIT = 10;              // days without a look at a block before it is worth a word (after MCC_RACKET_AWAY it goes)

function affairs_from(callable $fn): void
{
    $GLOBALS['mcc_affairs'][] = $fn;
}

/** @return array{now: list<array>, lost: list<array>, kept: list<array>} */
function affairs_of(array $ir, int $since, int $until, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $id = (int)$ir['userid'];
    $out = ['now' => [], 'lost' => [], 'kept' => []];
    foreach ($GLOBALS['mcc_affairs'] ?? [] as $fn) {
        $has = $fn($id, $since, $now);
        $out['now'] = [...$out['now'], ...$has['now'] ?? []];
        $out['lost'] = [...$out['lost'], ...$has['lost'] ?? []];
    }
    // what left the pocket and the bank in between, by where it went. What the player has done since is not part of it
    $went = $db->all("SELECT `page`, SUM(-`delta`) AS `n` FROM `v3_ledger` WHERE `userid` = ? AND `at` > ? AND `at` < ? AND `wallet` IN ('money', 'bankmoney') AND `delta` < 0 GROUP BY `page` ORDER BY `n` DESC LIMIT 4", [$id, $since, $until]);
    foreach ($went as $w) {
        $out['lost'][] = ['bank', '<b>' . money_formatter((int)$w['n']) . '</b> left your pocket: ' . lcfirst(e(ledger_label((string)$w['page']))) . ". <a href='ledger.php'>Your statement</a>"];
    }
    foreach (worth_of($ir, $now)['parts'] as $part => $n) {
        if ($n > 0 && isset(MCC_WORTH_PARTS[$part])) {
            $out['kept'][] = [MCC_WORTH_PARTS[$part][0], MCC_WORTH_PARTS[$part][1], $n];
        }
    }
    usort($out['kept'], fn (array $a, array $b): int => $b[2] <=> $a[2]);
    return $out;
}

affairs_from(function (int $id, int $since, int $now): array {
    global $db;
    $r = $db->row("SELECT (SELECT GROUP_CONCAT(CONCAT(`name`, ':', `why`) ORDER BY `gone` SEPARATOR '|') FROM `v4_guard_men` WHERE `userid` = ? AND `gone` > ? AND `why` IN ('money', 'enough')) AS `men`,
            (SELECT COUNT(*) FROM `v4_mortgages` WHERE `userid` = ? AND `state` = 'taken' AND `since` > ?) AS `houses`,
            (SELECT COUNT(*) FROM `v4_block_news` WHERE `userid` = ? AND `at` > ? AND `text` LIKE 'Nobody has seen you on %') AS `blocks`,
            (SELECT GROUP_CONCAT(`a`.`legend`) FROM `v4_arms_log` AS `l` INNER JOIN `v4_arms` AS `a` ON `a`.`id` = `l`.`piece` WHERE `l`.`what` = 'lost' AND `l`.`who` = ? AND `l`.`at` > ?) AS `arms`,
            (SELECT CONCAT(COUNT(*), '|', COALESCE(MIN(`tended`), 0)) FROM `v4_blocks` WHERE `userid` = ?) AS `held`,
            (SELECT `last_fed` FROM `v3_pets` WHERE `userid` = ?) AS `fed`,
            (SELECT CONCAT(`paid_until`, '|', `unpaid_since`, '|', `name`) FROM `v4_islands` WHERE `userid` = ?) AS `isle`,
            (SELECT `matures` FROM `v3_investments` WHERE `userid` = ?) AS `invest`", [$id, $since, $id, $since, $id, $since, $id, $since, $id, $id, $id, $id]);
    $do = $lost = [];
    $l = loan_of($id, $now);
    if ($l !== null && $l['owed'] > 0 && $l['share'] === 0) {
        $do[] = ['bank', 'The loan shark: ' . money_formatter($l['owed']), ($l['overdue'] ? 'It was due on ' . date('j F', $l['due']) . '. His men come once a day.' : 'It is due on ' . date('j F', $l['due']) . '.') . ' If you cannot pay it, there are other ways to settle.', 'loanshark.php' . (loan_talks($l, $now) ? '#talk' : ''), $l['overdue'] ? 'Talk to him' : 'See him'];
    }
    foreach (array_map('deed_ints', $db->all("SELECT * FROM `v4_mortgages` WHERE `userid` = ? AND `state` = 'on' AND `missed` > 0 ORDER BY `missed` DESC, `due` LIMIT 2", [$id])) as $m) {
        $do[] = ['key', 'A mortgage payment was missed', ($m['missed'] > 1 ? 'The bank sells the house unless ' : 'The bank asks again for ') . money_formatter(mortgage_sums($m, $now)['weekly']) . ($m['missed'] > 1 ? ' is there by ' : ' on ') . date('j F', $m['due']) . '.', 'deeds.php?at=bank', 'Pay the bank'];
    }
    if ((int)$r['houses'] > 0) {
        $lost[] = ['key', ((int)$r['houses'] === 1 ? 'A house' : (int)$r['houses'] . ' houses') . ', sold by the bank: the mortgage was missed three times running. What was left over came to you.'];
    }
    foreach (array_slice(array_filter(explode('|', (string)$r['men'])), 0, 6) as $man) {
        [$name, $why] = explode(':', $man) + ['', ''];
        $lost[] = ['user', '<b>' . e($name) . '</b> ' . ($why === 'money' ? 'went a week without wages, and left.' : 'had had enough of the job, and left.')];
    }
    if ((int)$r['blocks'] > 0) {
        $lost[] = ['flag', ((int)$r['blocks'] === 1 ? 'A block' : (int)$r['blocks'] . ' blocks') . ' you ran. Nobody had seen you there for two weeks, so the mob moved back in. Your part of the till was sent on.'];
    }
    foreach (array_filter(explode(',', (string)$r['arms'])) as $legend) {
        $lost[] = ['swords', e(MCC_ARMS_LEGENDS[$legend]['name'] ?? 'A famous weapon') . '. The city does not leave one with somebody it has not seen for two weeks. It can be found again.'];
    }
    [$held, $tended] = array_map('intval', explode('|', (string)$r['held']) + [0, 0]);
    if ($held > 0 && $tended < $now - MCC_AFFAIRS_VISIT * 86400) {
        $do[] = ['flag', $held === 1 ? 'Your block has not seen you' : 'Your blocks have not seen you', 'After two weeks without a visit the mob moves back in.', 'turf.php', 'Go and be seen'];
    }
    $firms = $slow = 0;
    foreach (firm_mine($id) as $f) {
        if ((int)$f['owner'] === $id && $f['state'] === 'quiet') {
            $do[] = ['briefcase', e($f['name']) . ' has its shutters down', 'It costs nothing like that, and earns nothing.', "business.php?f={$f['id']}", 'Open up'];
        } elseif ((int)$f['owner'] === $id && $f['state'] === 'open') {
            $firms++;
            $slow = max($slow, (int)round(100 - 100 * firm_minding((int)$f['tended'], firm_today($now))));
        }
    }
    if ($firms > 0 && $slow > 0) {
        $do[] = ['briefcase', $firms === 1 ? 'Your company misses you' : 'Your companies miss you', "Trade is down by up to {$slow}% because nobody has looked in. It is put right the day you do.", 'business.php', 'Look in'];
    }
    if ($r['isle'] !== null) {
        [$paid, $wages, $name] = explode('|', (string)$r['isle'], 3);
        if ((int)$paid <= $now || (int)$wages > 0) {
            $do[] = ['house', e($name) . ' is behind on its bills', 'The ' . ((int)$paid <= $now ? 'upkeep' : 'wages') . ' could not be found, so nothing works there until it is paid. Nothing is taken from you.', 'island.php', 'See to it'];
        }
    }
    if ($r['fed'] !== null && ($now - (int)$r['fed']) * MCC_PET_HUNGER_PER_HOUR >= 50 * 3600) {
        $do[] = ['heart', 'Your pet is hungry', 'It is all right, and it is waiting by the door.', 'pet.php', 'Feed it'];
    }
    if ($r['invest'] !== null && (int)$r['invest'] <= $now) {
        $do[] = ['vault', 'Your investment has matured', 'It can be collected.', 'invest.php', 'Collect it'];
    }
    return ['now' => $do, 'lost' => $lost];
});

// ---- new doors

/** Write down any page of the city that was not there before. The first time ever, all of them were always there. Asked once a day (crons/classes/CronOneDay.php): one query, unless something is new. */
function doors_look(array $ir): void
{
    global $db;
    $had = array_column($db->all('SELECT `page` FROM `v4_doors`'), 'page');
    $new = array_values(array_filter(array_diff(array_keys(doors_all($ir)), $had), fn (string $p): bool => strlen($p) <= 40));
    if ($new) {
        $seen = $had ? time() : 0;
        $db->run('INSERT IGNORE INTO `v4_doors` (`page`, `seen`) VALUES ' . implode(', ', array_fill(0, count($new), '(?, ?)')), array_merge(...array_map(fn (string $p): array => [$p, $seen], $new)));
    }
}

/** The pages with a door on the street: page => [icon, name, what it is], or null for one that is there but not in this player's city. */
function doors_all(array $ir): array
{
    $out = [];
    foreach (city_places($ir) as $district) {
        foreach ($district['places'] as $href => $p) {
            $page = strtok((string)$href, '?');
            if (!isset($out[$page]) && city_page_exists($page)) {
                $out[$page] = $p === null ? null : [$p['icon'], $p['name'], $p['line']];
            }
        }
    }
    return $out;
}

/** What has opened since, newest first: [[href, icon, name, words], ...]. */
function doors_new(array $ir, int $since): array
{
    global $db;
    $all = doors_all($ir);
    $out = [];
    foreach ($db->all('SELECT `page` FROM `v4_doors` WHERE `seen` > ? ORDER BY `seen` DESC, `page` LIMIT 30', [$since]) as $d) {
        if (isset($all[$d['page']]) && count($out) < MCC_AFFAIRS_DOORS) {
            $out[] = [$d['page'], ...$all[$d['page']]];
        }
    }
    return $out;
}
