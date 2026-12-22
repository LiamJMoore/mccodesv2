<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the city's secrets. Write a hunt as text, have it checked, open it and close it. A hunt that cannot be solved
 * by reading it is not let out. The form it is written in is explained at the top of engine/mods/SecretsBook.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('sglobals.php');
staff_need('administrator');

const MCC_SECRETS_EXAMPLE = <<<'TXT'
@ ferry | The Ferry That Is Late | lv=1
var where: district
var when: hours 19-23,20-0
var code: digits 3
* A bell on the water | at=map by=dusk,night sign=boat pic=boat
~ [A boat] with nobody rowing it
There is a ticket nailed to the seat. It says {where}, {when}, and please bring the ticket.
* The ferryman | at=streets:{where} by={when} wait=4 pic=hat
~ An old ferryman is [looking for the river].
"It used to come up to here," says the ferryman, and says it again, and then, lower: "{code|words}."
? The ticket says where, and when.
? {where}, {when}.
* The locker | at=page:monorail.php wait=12 ask=code:{code} pic=tin
~ One of the station lockers is [dripping].
It is full of river. You shut it again, quite gently.
? The ferryman told you the number.
? {code}.
= Low water | gives=keep:ferrybell,map
The ferry runs again on Thursday. Nobody has told the river.
+ ferrybell | A ferry bell | shelf pic=bell | Rings when it rains, a little before.
TXT;

$said = '';
$text = '';
$bad = null;                                          // what is wrong with the text that was sent, once it has been looked at
$cities = array_map('intval', array_column($db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityid`'), 'cityminlevel', 'cityid'));
$own = $db->all('SELECT * FROM `v4_secret_hunts` ORDER BY `at` DESC');

if (staff_sent('staff_secrets', $said)) {
    $do = in_choice('do', ['check', 'save', 'open', 'close'], '', $_POST);
    $id = in_str('id', 24, '', $_POST);
    if ($do === 'check' || $do === 'save') {
        $text = str_replace("\r\n", "\n", in_str('text', 30000, '', $_POST));
        $read = secret_parse($text);
        $id = (string)(array_key_first($read['hunts']) ?? '');
        $bad = $read['bad'];
        if (count($read['hunts']) !== 1 || $read['finds']) {
            $bad[] = 'Write one hunt at a time: one line that starts with @, and what follows it.';
        } else {
            $keeps = $read['keeps'] + secret_files()['keeps'];
            $bad = array_merge($bad, secret_check($id, $read['hunts'][$id], $cities, $keeps));
            if (isset(secret_files()['hunts'][$id]) || preg_match(MCC_SECRET_WEEK, $id)) {
                $bad[] = "The game has a hunt called {$id} already.";
            }
            foreach ($read['keeps'] as $k => $d) {
                if (!preg_match('/^[a-z0-9-]{2,24}$/', (string)$k) || isset(secret_files()['keeps'][$k])) {
                    $bad[] = "The keepsake {$k} needs an id of its own, in small letters and numbers.";
                }
                if (!in_array($d['kind'], MCC_SECRET_KINDS, true) || !isset(MCC_SECRET_PICS[$d['pic']]) || ($d['kind'] === 'power') !== in_array($d['does'], MCC_SECRET_DOES, true)) {
                    $bad[] = "The keepsake {$k}: check its kind, its picture, and what it does.";
                }
            }
            $old = array_column($own, null, 'id')[$id] ?? null;
            if ($old !== null && (int)$db->value('SELECT COUNT(*) FROM `v4_secret_threads` WHERE `hunt` = ?', [$id]) > 0 && count(secret_parse((string)$old['text'])['hunts'][$id]['steps'] ?? []) !== count($read['hunts'][$id]['steps'])) {
                $bad[] = 'Players are in the middle of this one. Mend the words as you like, but keep the same number of steps.';
            }
        }
        if ($do === 'save' && !$bad) {
            $db->run('INSERT INTO `v4_secret_hunts` (`id`, `text`, `open`, `by`, `at`) VALUES (?, ?, 0, ?, ?) ON DUPLICATE KEY UPDATE `text` = VALUES(`text`), `by` = VALUES(`by`), `at` = VALUES(`at`)', [$id, $text, (int)$userid, time()]);
            staff_log("Wrote the hunt {$id}");
            $said = play_outcome('win', 'Kept', isset($old) && (int)$old['open'] === 1 ? 'It is open, and players see the new words now.' : 'It is shut. Open it below when you are ready.');
        }
    } elseif ($do === 'open' || $do === 'close') {
        if ($db->exec('UPDATE `v4_secret_hunts` SET `open` = ? WHERE `id` = ?', [$do === 'open' ? 1 : 0, $id]) === 1) {
            staff_log(($do === 'open' ? 'Opened' : 'Closed') . " the hunt {$id}");
            $said = play_outcome('win', $do === 'open' ? 'It is out there' : 'Closed', $do === 'open' ? 'Nobody is told. That is the idea.' : 'Nobody new can start it. Whoever has started can finish.');
        } else {
            $said = staff_error('That is how it was already.');
        }
    }
    if ($said !== '' && $do !== 'check') {
        // every player's short list is made again
        $db->exec("UPDATE `settings` SET `conf_value` = `conf_value` + 1 WHERE `conf_name` = 'engine_secrets_rev'");
        $own = $db->all('SELECT * FROM `v4_secret_hunts` ORDER BY `at` DESC');
    }
}
$edit = in_str('edit', 24, '', $_GET);
$text = $text !== '' ? $text : (string)(array_column($own, 'text', 'id')[$edit] ?? '');
$token = request_csrf_code('staff_secrets');

echo staff_page_head('Secrets', 'Things hidden in the city, and the hunts they lead to. This page gives them away, so read it only if you do not mean to play them.') . $said;
if ($bad) {
    echo "<section class='ss-bad' role='alert'><h4>It cannot go out like this</h4><ul>" . implode('', array_map(fn (string $b): string => '<li>' . e($b) . '</li>', array_slice($bad, 0, 20))) . '</ul></section>';
} elseif ($bad === [] && $said === '') {
    echo "<section class='ss-good' role='status'><h4>It can be solved</h4><p>Everything a player is asked for is told to them first. This is how it would read to you:</p><ol>";
    $hunt = $read['hunts'][$id];
    $vars = secret_vars($id, $hunt, (int)$userid, $cities);
    foreach ($hunt['steps'] as $s) {
        $seed = secret_seed((int)$userid, $id);
        echo '<li><b>' . e($s['title']) . '</b> <i>' . str_replace(['[', ']'], '', secret_text($s['pass'], $vars, (int)$ir['location'], $seed)) . '</i><div>' . secret_text($s['body'], $vars, (int)$ir['location'], $seed) . '</div></li>';
    }
    echo '</ol></section>';
}

$on = array_column($db->all('SELECT `hunt`, COUNT(*) AS `n`, SUM(`done` > 0) AS `d` FROM `v4_secret_threads` GROUP BY `hunt`'), null, 'hunt');
echo '<h4>Yours</h4>' . staff_table(['Hunt', 'State', 'Started', 'Finished', ''], array_map(fn (array $o): array => [
    "<a href='staff_secrets.php?edit=" . e($o['id']) . "#text'>" . e(secret_parse((string)$o['text'])['hunts'][$o['id']]['title'] ?? $o['id']) . '</a>', (int)$o['open'] === 1 ? 'Open' : 'Shut', number_format((int)($on[$o['id']]['n'] ?? 0)), number_format((int)($on[$o['id']]['d'] ?? 0)),
    staff_button('staff_secrets.php', 'staff_secrets', (int)$o['open'] === 1 ? 'Close' : 'Open', ['do' => (int)$o['open'] === 1 ? 'close' : 'open', 'id' => $o['id']], 'ghost', $token)], $own), 'You have not written any. The one in the box below works as it stands.');

echo "<h4 id='text'>Write one</h4>" . play_form('staff_secrets.php', 'staff_secrets', "<label for='ss-text'>The hunt</label><textarea id='ss-text' name='text' rows='24' spellcheck='false'>" . e($text !== '' ? $text : MCC_SECRETS_EXAMPLE)
    . "</textarea><div class='ss-go'><button name='do' value='check' class='ghost'>Check it</button><button name='do' value='save'>Keep it</button></div>", [], 'ss-write', $token)
    . "<details class='ss-how'><summary>How it is written</summary><dl>
<dt><code>@ id | Title | lv=1</code></dt><dd>Starts the hunt. lv is the level it can be noticed from.</dd>
<dt><code>var name: kind</code></dt><dd>Something that is different for every player: district, city, person, word, digits 3, tune 5, hours 21-1,22-2, or ledger.</dd>
<dt><code>* Title | at= c= by= wait= sign= pic= ask=</code></dt><dd>A step. Then a line that starts with ~, seen in passing, with the part to press in [brackets]; then what it turns out to be.</dd>
<dt><code>at=</code></dt><dd>map, line, paper, streets:docks, streets:{where}, page:bank.php, or item:Brass_Lighter.</dd>
<dt><code>by= &nbsp; wait=</code></dt><dd>dawn, day, dusk, night or {when}. Hours to wait after the step before.</dd>
<dt><code>ask=</code></dt><dd>code:{x}, word:{x}, tune:{x} or pick:{x}. An earlier step has to have said it: {x}, or hidden: {x|words}, {x|roman}, {x|tally}, {x|back}, {x|shift}, {x|morse}, {x|acrostic}, {x|stave}, {x|table}.</dd>
<dt><code>? hint</code></dt><dd>Offered after a day of being stuck, the next after three, the next after a week.</dd>
<dt><code>&gt; a | A choice</code></dt><dd>After the last step. Each choice needs an end with way=a.</dd>
<dt><code>= Title | gives=keep:id,map,exp:2</code></dt><dd>The end. It can give a piece of the map, exp up to " . MCC_SECRET_MOST['exp'] . " percent of a level, crystals up to " . MCC_SECRET_MOST['crystals'] . ", money up to " . MCC_SECRET_MOST['money'] . " percent of a day.</dd>
<dt><code>&amp; 72 | Words</code></dt><dd>A letter that comes so many hours later.</dd>
<dt><code>+ id | Name | shelf pic=bell | A line</code></dt><dd>A keepsake: shelf, wear, room, or power with does=" . implode(', ', MCC_SECRET_DOES) . ".</dd>
<dt>Signs</dt><dd>" . implode(', ', array_keys(MCC_SECRET_SIGNS)) . "</dd>
<dt>Pictures</dt><dd>" . implode(', ', array_keys(MCC_SECRET_PICS)) . '</dd></dl></details>';

$week = secret_week();
$rows = [];
foreach (secret_files()['hunts'] + [$week => secret_compose($week)] as $k => $q) {
    $rows[] = [e($q['title']) . ($k === $week ? ' (this week)' : ''), (string)count($q['steps']), number_format((int)($on[$k]['n'] ?? 0)), number_format((int)($on[$k]['d'] ?? 0))];
}
$n = $db->row('SELECT (SELECT COUNT(DISTINCT `userid`) FROM `v4_secrets`) AS `who`, (SELECT COUNT(*) FROM `v4_secrets`) AS `what`, (SELECT COUNT(*) FROM `v4_secret_wall`) AS `wall`, (SELECT COUNT(*) FROM `v4_secret_book` WHERE `told` > 0) AS `told`, (SELECT COUNT(*) FROM `v4_secret_keeps` WHERE `keep` = \'survey\') AS `maps`');
echo "<h4>How it is going</h4><p>" . number_format((int)$n['who']) . ' players have noticed something, ' . number_format((int)$n['what']) . ' times in all. Of the last call, ' . (int)$n['wall'] . ' words of ' . count(secret_wall_words()) . ' are sure. The night has been told ' . number_format((int)$n['told']) . ' times, and the map pasted ' . number_format((int)$n['maps']) . ' times.</p>'
    . staff_table(['The game\'s own', 'Steps', 'Started', 'Finished'], $rows);
$h->endpage();
