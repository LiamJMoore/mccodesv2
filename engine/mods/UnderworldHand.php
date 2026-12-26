<?php
declare(strict_types=1);

/**
 * LMCodes: a hand in the underworld. What can be done from the owner's room (staff_under.php) to the big gangs of residents and to the bureau. The gangs do the rest themselves: these are nudges, and most of them can still go wrong.
 *
 * EVERY ACT is a function uw_hand_*() that says null when it is done, or in one sentence why not. All of them go through uw_hand(): the residents stand still for it (string_alone()), the question whether a player could be touched
 * is asked before (uw_free()) and again by the part of the engine that does the thing, under its locks, and what was done is written down twice: in the staff log ("The underworld: ..."), which only administrators see these lines of
 * (staff_log_sees()), and in the book as 'hand', which uw_note() never tells anybody. The same thing twice within MCC_UW_HAND_AGAIN seconds is a finger that slipped, whoever's it was.
 *
 * WHAT THE CITY READS is what the people in it did. Where an act has something to show, the part of the engine it belongs to says so in the words it always uses; nothing in here speaks to the city of itself, but for two who stop
 * speaking to each other, which is said as it is when they come to it alone.
 *
 * MONEY. None is made. Arms are paid for out of Old Man Harrow's vault by his own door (harrow_spend()), or out of another gang's kitty, and go into the till of whoever sells them; or they are only lent, and then nobody pays and
 * they are gone again in MCC_UW_HAND_LENT days. An envelope for a detective is out of the kitty of the gang it is from.
 */
const MCC_UW_HAND_AGAIN = 20;
const MCC_UW_HAND_ARMS = 40;               // so many in a hundred of what they need, at once
const MCC_UW_HAND_LENT = 5;                // days
const MCC_UW_HAND_GRIP = 15;
const MCC_UW_HAND_PUSH = 15;
const MCC_UW_HAND_TIP = 12;                // what a word on the telephone is worth in a file
const MCC_UW_HAND_APART = -50;             // trust, when somebody has set two against each other
const MCC_UW_HAND_DAYS = [7, 14, 30];      // of a peace

/** Do it and write it down. $gangs: whom it touches. $what: a name for the act and all it is about, for the slip of a finger. $do(): ?string. $line(): string, once it is done. $more: as uw_note() has it, or a function that says so when it is done. */
function uw_hand(string $what, array $gangs, int $staff, callable $do, callable $line, array|callable $more = []): ?string
{
    global $db;
    if (resident_settings()['paused']) {
        return 'The residents are standing still. Set them going first.';
    }
    return string_alone(function () use ($db, $what, $gangs, $staff, $do, $line, $more): ?string {
        $big = uw_gangs(true);
        foreach ($gangs as $g) {
            if (!isset($big[$g])) {
                return 'That is not one of the big gangs of residents.';
            }
        }
        if (count(array_unique($gangs)) !== count($gangs)) {
            return 'It takes two different gangs.';
        }
        if ($gangs && ($no = uw_free($gangs)) !== null) {
            return rtrim($no, '.') . '. Nothing is done where a player could be touched by it.';
        }
        $once = "under/{$what}";
        if ((int)$db->value('SELECT `at` FROM `v4_staff_once` WHERE `what` = ?', [md5($once)], 0) > time() - MCC_UW_HAND_AGAIN) {
            return 'That was done only a moment ago. Look at what came of it first.';
        }
        if (($no = $do()) !== null) {
            return $no;
        }
        staff_once($once, MCC_UW_HAND_AGAIN);
        uw_gangs(true);
        $says = rtrim($line(), '.') . '.';
        uw_note('hand', $says, (is_callable($more) ? $more() : $more) + ['gang' => $gangs[0] ?? 0, 'other' => $gangs[1] ?? 0, 'staff' => $staff]);
        staff_log("The underworld: {$says}");
        return null;
    }, 'The residents are busy. Try again in a moment.');
}

/** Somebody in a gang, by name, when the residents are asked for nobody else: a member of it who lives here. '' when there is no such person. */
function uw_hand_member(int $gang, int $who): string
{
    global $db;
    return resident_plain((string)$db->value('SELECT `u`.`username` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`userid` = ? AND `u`.`gang` = ? AND `u`.`user_level` = 0', [$who, $gang], ''));
}

/* ---- the law ---- */

/** A word on the telephone: a file is opened, with that in it, or there is one more thing in the file there is. */
function uw_hand_tip(int $gang, int $staff): ?string
{
    global $db;
    $new = false;
    return uw_hand("tip/{$gang}", [$gang], $staff, function () use ($db, $gang, &$new): ?string {
        $c = uw_case($gang);
        if ($c !== null && $c['stage'] === 'trial') {
            return 'It is before a jury. They have been told not to answer the telephone.';
        }
        $new = $c === null;
        $line = 'Somebody rang about ' . uw_name($gang) . ' from a call box. They gave no name, and an address that was right';
        try {
            return $db->transaction(function () use ($gang, $new, $line): ?string {
                if (!uw_case_add($gang, 'tip', MCC_UW_HAND_TIP, $line)) {
                    string_no('Somebody has rung about them today as it is. A second call would sound like the first.');
                }
                $no = $new ? uw_case_open($gang, time(), 'Somebody rang, and would not say who it was') : null;
                return $no === null ? null : string_no($no);
            });
        } catch (DomainException $no) {
            return $no->getMessage();
        }
    }, function () use ($gang, &$new): string {
        return 'Had somebody ring the bureau about ' . uw_name($gang) . ($new ? '. There is a file on them now, called ' . (uw_case($gang)['name'] ?? 'something') : '. It is in the file');
    });
}

/** They are told that somebody is coming. The best thing in the file is gone by morning, and a warrant that was signed is for a door that has been painted since. */
function uw_hand_warn(int $gang, int $staff): ?string
{
    $lost = 0;
    return uw_hand("warn/{$gang}", [$gang], $staff, function () use ($gang, &$lost): ?string {
        $c = uw_case($gang);
        if ($c === null) {
            return 'There is no file on them, and nothing to warn them of.';
        }
        if ($c['stage'] === 'trial') {
            return 'It is before a jury. It is too late to clear anything out.';
        }
        $now = time();
        return uw_bureau_with($c['id'], $now, function (array &$c) use ($now, &$lost): ?string {
            $how = 'Somebody at their end was up all night with a stove';
            $lost = uw_bureau_lose($c, $now, $how) === null ? 0 : 1;
            if ($c['stage'] === 'warrant') {
                $lost += uw_bureau_lose($c, $now, $how) === null ? 0 : 1;
                [$c['stage'], $c['next']] = ['build', $now + MCC_BUREAU_LOOK[1]];
                uw_bureau_says($c, $now, 'The warrant is for a door that has been moved since', 0);
                return null;
            }
            return $lost === 0 ? 'There is nothing in the file to clear out.' : null;
        });
    }, fn (): string => 'Told ' . uw_name($gang) . ' who was coming. ' . ($lost === 1 ? 'One thing is' : "{$lost} things are") . ' not in the file any more');
}

/** The door, tonight, by uw_raid(): it wants a file, and finds nothing where the detective is theirs. */
function uw_hand_raid(int $gang, int $staff): ?string
{
    return uw_hand("raid/{$gang}", [$gang], $staff, fn (): ?string => uw_raid($gang, time()), function () use ($gang): string {
        $r = array_reverse(uw_case($gang)['st']['raids'] ?? [])[0] ?? ['took' => [], 'sum' => 0];
        return 'Had the police go through the door of ' . uw_name($gang) . ': ' . count($r['took']) . ' taken along, and ' . money_formatter((int)$r['sum']);
    });
}

/** The file goes in a box. Nobody loses anything by it, so it may be done where there is a player about as well. */
function uw_hand_drop(int $gang, int $staff): ?string
{
    $name = uw_case($gang)['name'] ?? '';
    return uw_hand("drop/{$gang}", [], $staff, fn (): ?string => uw_case_drop($gang, 'Somebody upstairs did not want to hear of it again', time()) ? null : 'There is no file on them.',
        fn (): string => "Had {$name} put away, the file on " . uw_name($gang), ['gang' => $gang]);
}

/** Somebody at the bureau: up, down, out, bend ($gang: who pays them, and it is paid for) or straight. */
function uw_hand_cop(int $id, string $what, int $gang, int $staff): ?string
{
    global $db;
    $was = uw_cop($id);
    if ($was === null || $was['state'] !== 'on') {
        return 'There is nobody of that name at the bureau now.';
    }
    $sum = 0;
    return uw_hand("cop/{$id}/{$what}", $what === 'bend' ? [$gang] : [], $staff, function () use ($db, $id, $what, $gang, &$sum): ?string {
        $c = uw_cop($id);
        if ($c === null || $c['state'] !== 'on') {
            return 'There is nobody of that name at the bureau now.';
        }
        switch ($what) {
            case 'up':
                return $c['rank'] >= 5 ? 'They are the chief. There is nothing above that but the roof.' : uw_cop_rank($id, $c['rank'] + 1);
            case 'down':
                return $c['rank'] <= 1 ? 'They are at the bottom as it is.' : uw_cop_rank($id, $c['rank'] - 1);
            case 'out':
                return uw_cop_rank($id, 0);
            case 'bend':
                if ($c['bent'] > 0) {
                    return $c['bent'] === $gang ? 'They are on that payroll already.' : 'They are on somebody else\'s payroll, and it would be rude to be on two.';
                }
                $sum = uw_bureau_price(uw_gang($gang));
                if ($sum === 0) {
                    return 'There is not enough in the kitty for an envelope worth opening.';
                }
                return uw_bureau_paid($gang, $sum, function () use ($id, $gang, $sum): void {
                    uw_cop_with($id, function (array &$x) use ($gang, $sum): void {
                        [$x['bent'], $x['purse']] = [$gang, $x['purse'] + $sum];
                        $x['st']['sus'] += 5;
                        $x['st']['took'] = array_slice([...($x['st']['took'] ?? []), [time(), $gang, $sum]], -8);
                    }) || string_no('They have gone.');
                }) ? null : 'The envelope did not arrive.';
            case 'straight':
                if ($c['bent'] === 0) {
                    return 'They are honest as it is, as far as anybody can tell.';
                }
                return $db->transaction(function () use ($id): ?string {
                    $purse = 0;
                    $did = uw_cop_with($id, function (array &$x) use (&$purse): void {
                        $purse = $x['purse'];
                        [$x['bent'], $x['purse']] = [0, 0];
                        $x['st']['sus'] -= 30;
                    });
                    $purse > 0 && resident_book('fines', -$purse);
                    return $did ? null : 'They have gone.';
                });
        }
        return 'There is no such thing to do to a detective.';
    }, function () use ($id, $what, $gang, $was, &$sum): string {
        return match ($what) {
            'up' => 'Had ' . uw_cop_title($was) . ' moved up. They are ' . uw_cop_title(uw_cop($id)) . ' now',
            'down' => 'Had ' . uw_cop_title($was) . ' moved down. They are ' . uw_cop_title(uw_cop($id)) . ' now',
            'out' => 'Had ' . uw_cop_title($was) . ' sent home with a clock',
            'bend' => uw_cop_title($was) . ' takes envelopes from ' . uw_name($gang) . ' now. The first had ' . money_formatter($sum) . ' in it',
            'straight' => uw_cop_title($was) . ' takes nothing from ' . uw_name($was['bent']) . ' any more, and has handed in ' . money_formatter($was['purse']),
        };
    }, function () use ($what, $gang, $was, &$sum): array {
        return ['gang' => $what === 'bend' ? $gang : $was['bent'], 'money' => $what === 'straight' ? $was['purse'] : $sum];
    });
}

/* ---- what they want, and what with ---- */

/** The company that would sell a gang what it needs: the one uw_aim_arms() will ask. 0 when there is none that can be asked. */
function uw_hand_gate(int $city): int
{
    global $db;
    $id = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `kind` IN ('" . implode("', '", MCC_UW_ARMS_FROM) . "') AND `state` = 'open' AND `npc` = 1 ORDER BY `city` = ? DESC, `id` LIMIT 1", [$city], 0);
    return $id > 0 && string_firm_free($id) ? $id : 0;
}

/** What so much of it costs them: [how many in a hundred they get, for how much]. What was only lent goes back when they buy their own. */
function uw_hand_arms(array $g): array
{
    $g['arms'] = uw_hand_lent($g) ? 0 : $g['arms'];
    $rent = max(1, resident_gang_rent($g['members'], $g['near']));
    $n = min(MCC_UW_HAND_ARMS, 100 - $g['arms']);
    return [$n, max(MCC_HARROW_SPEND_LEAST, (int)ceil($n * $rent / MCC_UW_ARMS_PRICE))];
}

/** Whether what a gang has is only lent. */
function uw_hand_lent(array $g): bool
{
    return $g['arms'] > 0 && (int)($g['st']['lent'] ?? 0) === $g['arms_until'];
}

/** What they need for leaning on people. $from: 'harrow' (his vault), 'lent' (nobody pays, and it goes back), or the number of the gang whose kitty it comes out of. */
function uw_hand_arm(int $gang, string $from, int $staff): ?string
{
    global $db;
    $payer = ctype_digit($from) ? (int)$from : 0;
    if ($payer === 0 && !in_array($from, ['harrow', 'lent'], true)) {
        return 'Say who is to pay for it.';
    }
    $sum = $n = 0;
    return uw_hand("arm/{$gang}", $payer > 0 ? [$gang, $payer] : [$gang], $staff, function () use ($db, $gang, $from, $payer, $staff, &$sum, &$n): ?string {
        $g = uw_gang($gang);
        [$n, $sum] = uw_hand_arms($g);
        if ($n < 5) {
            return 'They have all they can carry.';
        }
        if ($from === 'lent') {
            $sum = 0;
            if ($g['arms'] > 0) {
                return 'They have some already. More can be lent to them when that has gone.';
            }
            $until = time() + MCC_UW_HAND_LENT * 86400;                // the two have to say the same (uw_hand_lent())
            uw_gang_set($gang, ['arms' => $n, 'arms_until' => $until]);
            uw_gang_mark($gang, 'lent', $until);
            return null;
        }
        if (uw_hand_gate($g['city']) === 0) {
            return 'Nobody with a back gate wide enough would sell them anything today.';
        }
        $rent = max(1, resident_gang_rent($g['members'], $g['near']));
        $g['arms'] = uw_hand_lent($g) ? 0 : $g['arms'];
        $buy = function () use ($g, $gang, $sum, $rent): void {
            uw_aim_arms(['id' => $gang], $g, $sum, $rent, time()) ?? string_no('Nobody with a back gate wide enough would sell them anything today.');
        };
        if ($from === 'harrow') {
            $did = harrow_spend('gang', $gang, $sum, $staff, $buy);
            return $did['ok'] ? null : $did['why'];              // his book has a line of it as well
        }
        return uw_locked([$gang, $payer], function () use ($db, $gang, $payer, $sum, $buy): void {
            $x = $db->row('SELECT `kitty`, `members`, `near` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$payer]);
            if ((int)$x['kitty'] < $sum + MCC_UW_AIM_KEEP * resident_gang_rent((int)$x['members'], (int)$x['near'])) {
                string_no(uw_name($payer) . ' need what is in the kitty for the rent.');
            }
            uw_kitty($payer, -$sum) && uw_kitty($gang, $sum) || string_no('The money went missing.');
            $buy();
        });
    }, function () use ($gang, $from, $payer, &$sum, &$n): string {
        return uw_name($gang) . " have been given {$n} in a hundred of what they need: " . match (true) {
            $from === 'lent' => 'it is only lent, nobody has paid for it, and it goes back in ' . MCC_UW_HAND_LENT . ' days',
            $from === 'harrow' => money_formatter($sum) . ' of it out of Old Man Harrow\'s vault',
            default => 'the ' . money_formatter($sum) . ' came out of the kitty of ' . uw_name($payer) . ', who think that somebody cannot count',
        };
    }, function () use (&$sum): array {
        return ['money' => $sum];
    });
}

/** They want something else from now on. $aim: of MCC_UW_AIMS, or 'none' to let go of what they want. $at: 'city', 'target', 'trade'; what is left out is found. */
function uw_hand_aim(int $gang, string $aim, array $at, int $staff): ?string
{
    global $db;
    $at = array_filter(array_intersect_key($at, ['city' => 1, 'target' => 1, 'trade' => 1]));
    return uw_hand("aim/{$gang}/{$aim}/" . json_encode($at), [$gang], $staff, function () use ($db, $gang, $aim, $at): ?string {
        [$now, $g, $has] = [time(), uw_gang($gang), uw_plan($gang)];
        if ($aim === 'none') {
            return uw_plan_end($gang, 'left', 'They were talked out of it, by somebody they listen to', $now) ? null : 'They want nothing as it is.';
        }
        if (!isset(MCC_UW_AIMS[$aim])) {
            return 'Nobody wants that.';
        }
        if ($g['boss'] === 0) {
            return 'Nobody has the chair there, and nobody to want anything.';
        }
        // asked before the old one is let go of, and what it found is what they get
        $got = uw_aim_pick($g, $aim, $at, $now);
        if (is_string($got)) {
            return $got;
        }
        if ($has !== null && [$has['aim'], $has['city'], $has['trade'], $has['target']] === [$aim, $got[0]['city'], $got[0]['trade'], $got[0]['target']]) {
            return 'That is what they want as it is.';
        }
        $at += array_filter(array_intersect_key($got[0], $aim === 'city' ? ['city' => 1] : ($aim === 'trade' ? ['trade' => 1] : [])));
        try {
            return $db->transaction(function () use ($gang, $aim, $at, $has, $now): ?string {
                $has !== null && uw_plan_end($gang, 'left', 'They were talked out of it, by somebody they listen to', $now);
                $no = uw_plan_start($gang, $aim, $at, $now);
                return $no === null ? null : string_no($no);
            });
        } catch (DomainException $no) {
            return $no->getMessage();
        }
    }, function () use ($gang, $aim): string {
        $p = uw_plan($gang);
        return $p === null ? 'Talked ' . uw_name($gang) . ' out of what they wanted' : 'Put something in the head of ' . uw_name($gang) . '. ' . uw_aim_want($p);
    });
}

/** A piece of luck for what they want, or a spoke in the wheel. */
function uw_hand_push(int $gang, bool $up, int $staff): ?string
{
    $is = 0;
    return uw_hand("push/{$gang}/" . (int)$up, [$gang], $staff, function () use ($gang, $up, &$is): ?string {
        $p = uw_plan($gang);
        if ($p === null) {
            return 'They want nothing just now. There is nothing to ' . ($up ? 'help' : 'spoil') . '.';
        }
        if ($p['score'] === ($up ? 100 : 0)) {
            return $up ? 'It could not go better than it does.' : 'It could not go worse than it does.';
        }
        $is = max(0, min(100, $p['score'] + ($up ? MCC_UW_HAND_PUSH : -MCC_UW_HAND_PUSH)));
        return uw_plan_push($gang, $up ? MCC_UW_HAND_PUSH : -MCC_UW_HAND_PUSH, $up ? 'A piece of luck. Nobody can say where it came from, and nobody has asked twice' : 'Everything that could be late was late, and the rest had been moved') ? null : 'They have only just let go of it.';
    }, function () use ($gang, $up, &$is): string {
        return ($up ? 'Helped' : 'Spoiled') . ' what ' . uw_name($gang) . " are at. It stands at {$is} in a hundred";
    });
}

/* ---- at home ---- */

/** The boss sits more firmly, or less. */
function uw_hand_grip(int $gang, bool $up, int $staff): ?string
{
    $is = 0;
    return uw_hand("grip/{$gang}/" . (int)$up, [$gang], $staff, function () use ($gang, $up, &$is): ?string {
        $was = uw_gang($gang)['grip'];
        if ($was === ($up ? 100 : 0)) {
            return $up ? 'Nobody could sit more firmly than that.' : 'There is nothing left to loosen.';
        }
        $is = uw_grip($gang, $up ? MCC_UW_HAND_GRIP : -MCC_UW_HAND_GRIP, $up ? 'a good word went round, and nobody knows who began it' : 'something was said on the stairs, and it was believed');
        return null;
    }, function () use ($gang, $up, &$is): string {
        return ($up ? 'Put in a good word for the boss of ' : 'Had something said about the boss of ') . uw_name($gang) . ". The grip is {$is} in a hundred";
    });
}

/** Who comes after, said out loud by the boss, as uw_house_name() has it: with the second chair, and whoever ought to have been it does not forget. */
function uw_hand_heir(int $gang, int $who, int $staff): ?string
{
    global $db;
    $name = '';
    return uw_hand("heir/{$gang}/{$who}", [$gang], $staff, function () use ($db, $gang, $who, &$name): ?string {
        $g = uw_gang($gang);
        $all = uw_house_people($g);
        if (!isset($all[$who])) {
            return $who === $g['boss'] ? 'They have the chair. They cannot come after themselves.' : 'They are not one of that gang.';
        }
        if ($g['heir'] === $who) {
            return 'That is who comes after as it is.';
        }
        if (($no = uw_house_touch([$who])) !== null) {
            return $no;
        }
        $name = resident_plain($all[$who]['name']);
        try {
            $db->transaction(function () use ($db, $g, $gang, $who): void {
                $row = gang_lock('SELECT `userid`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who])[$who] ?? null;
                $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
                if ((int)($row['gang'] ?? 0) !== $gang) {
                    string_no('They have left that gang.');
                }
                if (($no = uw_free([$gang], true) ?? uw_house_touch([$who], true)) !== null) {
                    string_no($no);
                }
                if ($db->exec('UPDATE `gangs` SET `gangVICEPRES` = ? WHERE `gangID` = ? AND `gangPRESIDENT` = ? AND `gangVICEPRES` <> ?', [$who, $gang, $g['boss'], $who]) !== 1 && (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0) !== $g['boss']) {
                    string_no('Somebody else has the chair by now. Look again.');
                }
                uw_house_keep($gang, ['named' => 'able'], ['heir' => $who]);
            });
        } catch (DomainException $no) {
            return $no->getMessage();
        }
        $best = (int)array_key_first($all);
        $best !== $who && uw_house_sore($gang, $best, 'passed');
        uw_note('heir', uw_house_line('heir_able', ['boss' => $g['boss_name'], 'who' => $name, 'gang' => $g['name']]), ['open' => 1, 'gang' => $gang, 'city' => $g['city'], 'who' => $who]);
        return null;
    }, function () use ($gang, &$name): string {
        return "Had {$name} named to come after at " . uw_name($gang);
    }, ['who' => $who]);
}

/** Somebody has the chair in the morning (uw_coup()), or walks out with whoever would come (uw_split()). */
function uw_hand_blow(int $gang, string $how, int $who, int $staff): ?string
{
    if (!in_array($how, ['coup', 'split'], true)) {
        return 'That is not a way for it to end.';
    }
    $name = uw_hand_member($gang, $who);
    if ($name === '') {
        return 'They are not one of that gang.';
    }
    $was = uw_name($gang);
    return uw_hand("{$how}/{$gang}", [$gang], $staff, fn (): ?string => $how === 'coup' ? uw_coup($gang, $who, "{$name} was asked what they were waiting for") : uw_split($gang, $who, "{$name} was told that they would be better off alone"),
        fn (): string => $how === 'coup' ? "Told {$name} that the chair of {$was} was free. It is not free now" : "Told {$name} to try it alone. They have walked out of {$was}, and not by themselves", ['who' => $who]);
}

/** Somebody in there begins to talk. $to: 'law', or the number of the gang that hears it, and pays for it. */
function uw_hand_ear(int $gang, string $to, int $staff): ?string
{
    $for = ctype_digit($to) ? (int)$to : 0;
    if ($for === 0 && $to !== 'law') {
        return 'Say who is to hear it.';
    }
    return uw_hand("ear/{$gang}/{$to}", $for > 0 ? [$gang, $for] : [$gang], $staff, fn (): ?string => uw_ear_plant($gang, $for > 0 ? 'gang' : 'law', $for > 0 ? $for : (int)(uw_case($gang)['cop'] ?? 0), time()), function () use ($gang, $for): string {
        $e = array_reverse(uw_ears($gang))[0] ?? ['name' => 'Somebody'];
        return "{$e['name']} of " . uw_name($gang) . ' talks to ' . ($for > 0 ? uw_name($for) : 'the bureau') . ' now';
    });
}

/* ---- between them ---- */

/** Peace between two of them: a war that is on is over and nobody has won, and nobody starts another for so many days. */
function uw_hand_peace(int $a, int $b, int $days, int $staff): ?string
{
    if (!in_array($days, MCC_UW_HAND_DAYS, true)) {
        return 'Say for how long.';
    }
    [$a, $b] = [min($a, $b), max($a, $b)];
    return uw_hand("peace/{$a}/{$b}", [$a, $b], $staff, function () use ($a, $b, $days): ?string {
        $t = uw_tie($a, $b);
        if (!gang_war_between($a, $b) && ($t['kind'] === 'friend' || ($t['kind'] === 'truce' && $t['until'] >= time() + $days * 86400))) {
            return $t['kind'] === 'friend' ? 'They are friends as it is.' : 'They have a truce for longer than that.';
        }
        return uw_peace([$a, $b], $days, 'Somebody they both owed a favour asked them to', time());
    }, fn (): string => 'Made peace between ' . uw_name($a) . ' and ' . uw_name($b) . " for {$days} days");
}

/** Two of them are set against each other. Friends stay friends until they next look at each other (UnderworldTable.php), and a truce holds until one of them breaks it. */
function uw_hand_apart(int $a, int $b, int $staff): ?string
{
    [$a, $b] = [min($a, $b), max($a, $b)];
    return uw_hand("apart/{$a}/{$b}", [$a, $b], $staff, function () use ($a, $b): ?string {
        $was = uw_tie($a, $b);
        if ($was['trust'] <= -90) {
            return 'They could not think less of each other than they do.';
        }
        $now = time();
        $no = uw_locked([$a, $b], function () use ($a, $b): void {
            uw_trust($a, $b, MCC_UW_HAND_APART, 'one of them has heard what the other said about them');
        });
        if ($no === null && $was['kind'] !== 'foe' && uw_tie($a, $b)['kind'] === 'foe') {
            $big = uw_gangs();                           // and it is told, and remembered, as it is when they fall out by themselves (uw_small_thing())
            uw_note('foe', uw_say('foe', "foe/{$a}/{$b}/{$now}", ['a' => uw_name($a), 'b' => uw_name($b)]), ['open' => 1, 'gang' => $a, 'other' => $b, 'city' => $big[$a]['city']]);
            $big[$a]['foe'] === 0 && uw_grudge($a, $b, $now + 3 * 86400);
        }
        return $no;
    }, fn (): string => 'Set ' . uw_name($a) . ' and ' . uw_name($b) . ' against each other. The trust is ' . str_replace('-', 'minus ', (string)uw_tie($a, $b)['trust']));
}

/** One of two friends means to go back on it, a day or two from now. */
function uw_hand_betray(int $gang, int $friend, int $staff): ?string
{
    $at = time() + random_int(86400, 2 * 86400);
    return uw_hand("betray/{$gang}/{$friend}", [$gang, $friend], $staff, fn (): ?string => uw_turn_plan($gang, $friend, $at), fn (): string => 'Gave ' . uw_name($gang) . ' a reason to go back on ' . uw_name($friend) . ', on ' . date('l j F', $at) . ' or so');
}

/** Somebody old sends for them all. $city: 0 for where the worst of it is. */
function uw_hand_table(int $city, int $staff): ?string
{
    if ($city !== 0 && !isset(city_names()[$city])) {
        return 'There is no such city.';
    }
    return uw_hand('table', [], $staff, fn (): ?string => uw_table_call(0, $city, time()), function (): string {
        $t = uw_table();
        return $t === null ? 'Had a table laid' : "Had {$t['st']['who']} ask " . count($t['st']['in']) . ' of them to a table in ' . city_name($t['city']);
    }, ['city' => $city]);
}

/** And the chairs are put back, with nothing signed. */
function uw_hand_table_off(int $staff): ?string
{
    return uw_hand('table/off', [], $staff, fn (): ?string => uw_table_end('off', '', time()) ? null : 'There is no table laid.', fn (): string => 'Had the table cleared before anybody could sign anything');
}
