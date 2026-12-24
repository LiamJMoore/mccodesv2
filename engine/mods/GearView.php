<?php
declare(strict_types=1);

/**
 * LMCodes: how things of your own look (engine/mods/Gear.php): one of them on its cloth with the plate under it, everybody who had
 * it on luggage tags along a cord, the cities as stickers, and the shelf with all of yours. Shown by iteminfo.php?piece=N and
 * ?mine=1, styled in css/page/iteminfo.css.
 */

/** A thing with its papers, for everybody who has the address. */
function gear_page(int $me, int $id, bool $staff, string $said = ''): void
{
    $said = $said === '' && isset($_POST['do']) ? gear_act($me, $id, $staff) : $said;
    $p = gear_public($id);
    if ($p === null) {
        echo $said;
        page_stop('Nobody has that', 'It went back on a pile, or it went missing. Things do.', 'crate', 'iteminfo.php?mine=1', 'Things of yours');
    }
    $own = $p['owner'] === $me;
    $days = gear_days($p);
    [$word, $feel] = gear_worn($p);
    $name = arms_title($p);
    $what = e((string)$p['itmname']);
    $owner = "<a href='viewuser.php?u={$p['owner']}'>" . e((string)$p['owner_name']) . '</a>';
    $where = match ($p['place']) {
        'pocket' => 'It is in your pocket.', 'wall' => 'It hangs on your wall.', 'bag' => 'It is in your bag.', default => 'You have it on.'
    };
    echo "{$said}<section class='kept'><div class='cloth'>" . arms_draw($p, 230) . '<p class="brass' . ($p['engraved'] === '' ? ' bare' : '') . '">' . ($p['engraved'] !== '' ? '<q>' . text_show($p['engraved']) . '</q>' : 'Nothing cut into it') . "</p></div><div class='kept-is'><h3>{$name}</h3><p class='kind'>"
        . ($p['name'] !== '' || $p['legend'] !== null ? "<a href='iteminfo.php?ID={$p['item']}'>{$what}</a>. " : '') . ($own ? $where : "Belongs to {$owner}.") . '</p><p class="lede">' . e(gear_fame($p)) . "</p><dl class='bits-of'><div><dt>{$word}</dt><dd>{$feel} " . ($days > 0 ? 'Carried for ' . ($days === 1 ? 'a day' : number_format($days) . ' days') . ' in all.' : 'Not carried for a whole day yet.')
        . '</dd></div><div><dt>' . ($p['wins'] === 1 ? '1 win' : number_format($p['wins']) . ' wins') . '</dt><dd>' . ($p['side'] === '' ? 'Fights won with it in a pocket. It takes no credit.' : 'Fights won with it.') . '</dd></div>'
        . ((int)$p['best'] > 0 ? '<div><dt>' . money_formatter((int)$p['best']) . '</dt><dd>The most anybody has given for it.</dd></div>' : '') . '</dl>'
        . ($own ? '' : "<p class='have'><a class='btn ghost' href='deal.php?with={$p['owner']}'>Make them an offer</a></p>") . '</div></section>';

    $hands = gear_hands($id);
    $tags = '';
    foreach ($hands as $n => $o) {
        $until = $hands[$n + 1]['from'] ?? 0;
        if (count($hands) > 9 && $n > 0 && $n < count($hands) - 8) {
            $tags .= $n === 1 ? '<li class="gap"><span>' . (count($hands) - 9) . ' more, then</span></li>' : '';
            continue;
        }
        $tags .= '<li' . ($until === 0 ? ' class="now"' : '') . '><i aria-hidden="true"></i><b>' . ($o['name'] !== null ? "<a href='viewuser.php?u={$o['id']}'>" . e($o['name']) . '</a>' : 'Somebody long gone') . '</b><span>' . ($n === 0 ? 'First, from ' : 'From ') . date('j M Y', $o['from']) . ($until > 0 ? ' to ' . date('j M Y', $until) : ', and still') . '</span>' . ($o['paid'] > 0 ? '<em>Paid ' . money_formatter($o['paid']) . '</em>' : '') . '</li>';
    }
    echo $tags === '' ? '' : "<section class='cord'><h4>Whose it has been</h4><ol>{$tags}</ol></section>";

    $story = '';
    foreach (arms_story($id, 20) as $l) {
        $story .= '<li>' . arms_story_line($l) . ' <small>' . time_ago((int)$l['at']) . '</small></li>';
    }
    $stuck = '';
    $names = city_names();
    foreach (gear_cities($p) as $c) {
        $stuck .= isset($names[$c]) ? "<li class='st" . $c % 6 . "'>" . e((string)$names[$c]) . '</li>' : '';
    }
    echo "<div class='halves life'><section><h4>What has happened to it</h4>" . ($p['past'] !== '' ? "<p class='tale'>" . e($p['past']) . '</p>' : '') . "<ol class='events'>{$story}</ol></section><section><h4>Where it has been</h4>" . ($stuck !== '' ? "<ul class='stickers'>{$stuck}</ul>" : '')
        . "<p class='quiet'>" . ($p['side'] === '' ? 'It gets a sticker for every city it goes to in a pocket.' : 'It gets a sticker for every city it is worn in.') . '</p></section></div>';
    if ($own) {
        echo gear_forms($p);
    } elseif ($p['engraved'] !== '' || $p['name'] !== '') {
        echo "<p class='quiet report'>Words on it that should not be? <a href='preport.php?ID=" . ($p['engraved'] !== '' && $p['engraver_name'] !== null ? (int)$p['engraver'] : $p['owner']) . "'>Tell the staff</a>, and say it is on piece {$id}." . '</p>';
    }
    if ($staff && ($p['engraved'] !== '' || $p['name'] !== '')) {
        echo play_form("iteminfo.php?piece={$id}&do=wipe", 'gear', "<button class='danger'>Staff: clear the name and the engraving</button>", ['do' => 'wipe'], 'keepwipe');
    }
}

/** What its owner can do with it. */
function gear_forms(array $p): string
{
    global $ir;
    $token = request_csrf_code('gear');
    $form = fn (string $do, string $inner, string $class = ''): string => play_form("iteminfo.php?piece={$p['id']}&do={$do}", 'gear', $inner, ['do' => $do], $class, $token);
    $price = money_formatter(gear_cut_price((int)$ir['level']));
    if ($p['legend'] !== null) {
        return "<p class='quiet'>What can be done with a legend is done at <a href='arms.php?piece={$p['id']}'>Grist&rsquo;s</a>.</p>";
    }
    $carry = $p['side'] !== '' ? "<p>It wears in while you wear it.</p><a class='btn' href='arms.php?piece={$p['id']}'>Put it on, or fit it out, at Grist&rsquo;s</a>"
        : ($p['place'] === 'pocket' ? '<p>It goes where you go, and sees what you see.</p>' . $form('unpocket', "<button class='ghost'>Put it in the bag</button>")
            : '<p>There is room for one thing. It wears in there, and remembers where it went and who lost.</p>' . $form('pocket', '<button>Put it in your pocket</button>'));
    return "<section class='yours'><h4>It is yours, so</h4><div class='yours-do'>
<div><h5>" . ($p['side'] === '' ? 'Carry it' : 'Wear it') . "</h5>{$carry}</div>
<div><h5>Have it engraved</h5>" . $form('engrave', "<label for='cut'>Up to " . MCC_GEAR_TEXT . " letters. Dot Pemble cuts them at a folding table under the station clock. They stay on, whoever has it next.</label><input id='cut' name='text' type='text' maxlength='" . MCC_GEAR_TEXT . "' value='" . text_show($p['engraved']) . "' autocomplete='off' /><button class='ghost'>"
            . ($p['engraved'] === '' ? 'Cut it in' : 'Change it, or file it off') . ", {$price}</button>") . "</div>
<div><h5>Give it a name</h5>" . $form('name', "<label for='nm'>Up to " . MCC_ARMS_NAME . " letters. Free, and you can change your mind.</label><input id='nm' name='name' type='text' maxlength='" . MCC_ARMS_NAME . "' value='" . text_show($p['name']) . "' autocomplete='off' /><button class='ghost'>Call it that</button>") . '</div>
<div><h5>Let it go</h5>' . ($p['place'] === 'bag' ? $form('give', "<label for='to'>To whom? A name or a number. Its history goes with it.</label><input id='to' name='who' type='text' maxlength='40' required autocomplete='off' /><button class='ghost'>Give it away</button>")
        . "<p class='quiet'>To sell it, put it on the table in <a href='deal.php'>a deal</a>. What was paid goes in its history.</p><details><summary>Put it back with the others</summary>" . $form('back', '<p>It becomes one of many again. The name, the engraving and everything that happened to it are gone for good.' . ($p['cond'] < 100 ? ' It has to be put in order first, at up to ' . money_formatter(arms_service_price($p, 0)) . '.' : '') . '</p><button class="danger">Put it back</button>') . '</details>'
        : "<p>It has to be in your bag before you can give it away or sell it. That gives you time to think.</p>") . '</div></div></section>';
}

/** One thing done, and what is said of it. */
function gear_act(int $me, int $id, bool $staff): string
{
    global $db;
    $do = in_str('do', 12, '', $_POST);
    $no = fn (?string $why): string => play_outcome('info', 'Nothing done', e((string)$why));
    if (!verify_csrf_code('gear', in_str('verf', 64, '', $_POST))) {
        return play_expired();
    }
    if ($do === 'wipe') {
        if (!$staff) {
            return $no('That is for staff.');
        }
        $db->exec("UPDATE `v4_arms` SET `name` = '', `engraved` = '', `engraver` = 0 WHERE `id` = ? AND `legend` IS NULL", [$id]);
        $db->exec("DELETE FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'named'", [$id]);
        stafflog_add('Cleared the name and the engraving of piece ' . $id);
        return play_outcome('info', 'Cleared', 'It says nothing now.');
    }
    $paid = 0;
    switch ($do) {
        case 'engrave':
            $why = gear_engrave($me, $id, in_str('text', 400, '', $_POST), $paid);
            $bare = trim(in_str('text', 400, '', $_POST)) === '';
            return $why !== null ? $no($why) : play_outcome('win', $bare ? 'Filed smooth' : 'It is in there for good', $bare ? 'Dot blew the dust off and did not ask.' : ['Dot read it back to you, twice, without expression.', 'Dot said she has cut worse, and then said how much worse.', 'Dot checked the spelling. She says nobody thanks her for that part.'][$id % 3], ['money' => -$paid]);
        case 'name':
            $why = arms_name($me, $id, in_str('name', 200, '', $_POST));
            return $why !== null ? $no($why) : play_outcome('info', trim(in_str('name', 200, '', $_POST)) === '' ? 'It has no name again' : 'It has a name', 'It did not object.');
        case 'pocket':
            $why = gear_pocket($me, $id);
            return $why !== null ? $no($why) : play_outcome('win', 'In your pocket', 'Whatever was in there before is in your bag.');
        case 'unpocket':
            $why = gear_unpocket($me, $id);
            return $why !== null ? $no($why) : play_outcome('info', 'In your bag', 'It will keep what it has learned.');
        case 'give':
            $why = arms_give($me, $id, in_str('who', 40, '', $_POST));
            return $why !== null ? $no($why) : play_outcome('win', 'It is theirs now', 'Everything it has been through went along with it, you included.');
        case 'back':
            $why = arms_unpaper($me, $id, $paid);
            return $why !== null ? $no($why) : play_outcome('info', 'One of many again', 'You could not pick it out now if you tried.', ['money' => -$paid]);
    }
    return $no('That is not something you can do with it.');
}

/** The shelf: everything of a player's with papers, and what else in their bag could be kept. */
function gear_shelf(int $me): void
{
    $all = arms_list($me, true);
    echo "<section class='shelf-top'><h3>Things of yours</h3><p class='lede'>Most of what you own is one of many. These are not. They remember who had them, where they went and what was said about them, and they take it all along when you let them go.</p></section>";
    if ($all) {
        $out = '';
        foreach ($all as $p) {
            $where = ['pocket' => 'In your pocket', 'bag' => 'In your bag', 'wall' => 'On your wall'][$p['place']] ?? 'On you';
            $out .= "<li><a href='iteminfo.php?piece={$p['id']}'><span class='cloth'>" . arms_draw($p, 84) . '</span><span class="say"><b>' . arms_title($p) . '</b><small>' . ($p['name'] !== '' || $p['legend'] !== null ? e((string)$p['itmname']) . '. ' : '') . "{$where}. " . gear_worn($p)[0] . '.</small>' . ($p['engraved'] !== '' ? '<q>' . text_show($p['engraved']) . '</q>' : '') . '<span class="known">' . e(gear_fame($p)) . '</span></span></a></li>';
        }
        echo "<ul class='shelf'>{$out}</ul><p class='quiet'>" . count($all) . ' of ' . MCC_ARMS_MOST . ' kept.</p>';
    } else {
        echo "<p class='bare-shelf'>There is nothing on the shelf yet. Pick one thing you would be sorry to lose.</p>";
    }
    $may = '';
    foreach (array_slice(array_filter(kit_stacks($me), 'gear_may'), 0, 12) as $i) {
        $may .= "<li><a href='iteminfo.php?ID={$i['itmid']}#keep'>" . item_icon($i, 48) . '<b>' . e((string)$i['itmname']) . '</b><small>' . ((int)$i['inv_qty'] === 1 ? 'You have one' : number_format((int)$i['inv_qty']) . ' in your bag') . '</small></a></li>';
    }
    echo $may === '' ? "<p>Nothing in <a href='inventory.php'>your bag</a> is the keeping kind. Food, drink and pills are made to go.</p>" : "<section class='goes'><h4>In your bag, and nobody&rsquo;s in particular</h4><ul>{$may}</ul></section>";
}

/** On the page of an item a player has in the bag: the door to keeping one. */
function gear_door(array $item, int $me): string
{
    global $ir;
    if (!gear_may($item)) {
        return '';
    }
    $say = arms_side($item) === '' ? 'It comes off the pile and becomes one of a kind: you can name it, carry it and have something cut into it, and it keeps its own history. It does nothing for you beyond that.' : 'Grist writes the papers. It comes off the pile with a maker, a condition and a history of its own, and can be named and engraved.';
    return "<section class='keep' id='keep'><div><h4>Make one yours</h4><p>{$say}</p></div>" . play_form("iteminfo.php?ID={$item['itmid']}&do=keep", 'gear', '<button class="ghost">Keep this one, ' . money_formatter(gear_price($item, $me)) . '</button>', ['do' => 'keep']) . '</section>';
}
