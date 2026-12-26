<?php
declare(strict_types=1);

/**
 * LMCodes: which topic of the guide explains which page. The "How this works" button on a page opens that topic, and a page that is
 * not here gets the guide's front page. A new page needs a line here: tests/v4/up_guide.py asks every place in the city for its topic.
 *
 * NOT TO BE ADDED: saga.php and secrets.php. Both are found by looking, so the guide says nothing of them. The button on them opens
 * the front page, as on any page without a line, and the test keeps it so.
 *
 * topic => the pages it explains, without .php. 'criminal?see=name' is that page with that one thing asked of it.
 */
return [
    'today' => ['daily', 'missions', 'index', 'loggedin'], 'around' => ['explore', 'hub', 'events', 'prompt'], 'crimes' => ['criminal', 'docrime'], 'elders' => ['criminal?see=name'], 'gym' => ['gym'],
    'levels' => ['skills'], 'story' => ['story'], 'streets' => ['streets'], 'heat' => ['heat', 'chase'], 'court' => ['court'], 'jail' => ['jail', 'jailuser', 'jailbail', 'jailbust', 'hospital', 'fedjail'],
    'inside' => ['inside', 'breakout'], 'fights' => ['attack', 'battletent', 'oclog'], 'bounties' => ['bounties'], 'guards' => ['bodyguards'], 'heists' => ['heist'], 'score' => ['score'], 'wanted' => ['wanted'],
    'hunter' => ['hunter'], 'motors' => ['motors'], 'under' => ['under', 'museum'], 'cases' => ['cases'], 'train' => ['train'], 'drafts' => ['vaults'], 'prowl' => ['prowl'], 'breakin' => ['breakin'],
    'convoy' => ['convoy'], 'con' => ['con'], 'port' => ['port'], 'nightwork' => ['nightwork'], 'dirt' => ['dirt'], 'spies' => ['spy', 'pacts'], 'films' => ['films'], 'bank' => ['bank', 'cyberbank', 'sendcash', 'sendbank', 'sendcyber'],
    'jobs' => ['job'], 'school' => ['education'], 'gear' => ['shops', 'inventory', 'iteminfo', 'craft', 'itembuy', 'itemsell', 'itemsend', 'itemuse', 'equip_weapon', 'equip_armor', 'unequip'], 'selling' => ['itemmarket', 'stall', 'auction', 'imadd'], 'arms' => ['arms'], 'tip' => ['tip', 'pawn'],
    'loans' => ['loanshark'], 'shares' => ['stocks', 'crypto', 'invest'], 'gold' => ['crystalshop', 'cmarket', 'crystaltemple', 'sendcrys'], 'books' => ['ledger', 'books'], 'economy' => ['economy'], 'travel' => ['monorail', 'trade', 'vehicles'], 'island' => ['island'],
    'still' => ['still'], 'outfit' => ['outfit'], 'funny' => ['funny'], 'firms' => ['business'], 'firmwork' => ['firms'], 'tenders' => ['tenders'], 'club' => ['club'], 'insider' => ['insider'],
    'casino' => ['casino', 'backroom', 'slotsmachine', 'roulette', 'lucky'], 'cards' => ['cardroom', 'crosstown'], 'races' => ['track'], 'corner' => ['corner'], 'lottery' => ['lottery'], 'cinema' => ['cinema'],
    'gangs' => ['gangcentral', 'gangs', 'creategang'], 'house' => ['yourgang'], 'wars' => ['gangwars'], 'nights' => ['siege'], 'blocks' => ['turf'], 'cityhall' => ['cityhall'], 'nations' => ['nations'], 'marriage' => ['marriage'], 'loft' => ['loft'],
    'home' => ['home'], 'property' => ['estate', 'deeds', 'house'], 'family' => ['family'], 'souls' => ['souls'], 'phone' => ['phone'], 'folk' => ['residents'], 'known' => ['known', 'block'], 'faith' => ['faith'], 'order' => ['power'], 'world' => ['world'], 'kingmakers' => ['kingmaker'], 'bigmoney' => ['follow'], 'underworld' => ['underworld'], 'finding' => ['search', 'searchname', 'searchlocation', 'targets', 'notebook', 'contactlist', 'userlist', 'usersonline'],
    'friends' => ['invite', 'mentors', 'welcome', 'founders'], 'talk' => ['mailbox', 'chat', 'forums', 'friendslist', 'blacklist'], 'cabs' => ['taxi'], 'landmarks' => ['landmark'], 'powers' => ['dossier'], 'weather' => ['weather'],
    'works' => ['works'], 'bench' => ['hardbench'], 'crisis' => ['crisis'], 'acts' => ['disaster'], 'blackout' => ['blackout'], 'papers' => ['wire', 'stories', 'newspaper', 'press', 'history', 'announcements'], 'season' => ['season'], 'medals' => ['achievements', 'merits', 'fame', 'record'],
    'plates' => ['viewuser', 'plates'], 'pets' => ['pet'], 'year' => ['year'], 'boards' => ['ladders', 'contests', 'halloffame', 'stats'], 'edge' => ['edge'], 'looks' => ['looks', 'booth'], 'masters' => ['mastery'],
    'store' => ['store', 'purchases', 'rush', 'donator', 'willpotion'], 'phoneapp' => ['app', 'preferences'], 'staff' => ['stafflist', 'apply', 'decisions', 'gamerules', 'polling', 'polls_view'], 'grid' => ['grid'], 'control' => ['control'], 'margin' => ['operator'], 'halls' => ['lab'],
    'meter' => ['meter'], 'mate' => ['mate'], 'showroom' => ['showroom'], 'nature' => ['nature'], 'feed' => ['feed'], 'help' => ['tickets', 'preport', 'apidocs', 'apikey'],
];
