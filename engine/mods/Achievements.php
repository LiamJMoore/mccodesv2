<?php
declare(strict_types=1);

/**
 * Achievements: permanent badges for reaching a total, each paying a one-off reward.
 *
 * To add one, add a line. The key (left) is stored against players, so never change a key once the game is live;
 * everything else can be edited freely. 'stat' is a counter from engine/Progress.php. 'page' names a page that has to be
 * installed for the medal to be shown to somebody who does not have it. 'merit' => false: this one is for the wall and pays a
 * little money, no merit, so that what merits buy costs what it always did. 'hidden': not shown until its counter has moved.
 * 'level': it waits for that level too. For the big medals that take money and patience and no work, so that an account
 * nobody plays does not earn them.
 */
const MCC_ACHIEVEMENTS = [
    'crimes_10' => ['name' => 'Petty Thief', 'stat' => 'crimes', 'target' => 10, 'money' => 1000, 'crystals' => 0],
    'crimes_100' => ['name' => 'Career Criminal', 'stat' => 'crimes', 'target' => 100, 'money' => 10000, 'crystals' => 5],
    'crimes_1000' => ['name' => 'Crime Lord', 'stat' => 'crimes', 'target' => 1000, 'money' => 100000, 'crystals' => 25],
    'crimes_10000' => ['name' => 'Public Enemy', 'stat' => 'crimes', 'target' => 10000, 'money' => 1000000, 'crystals' => 100],
    'capers_10' => ['name' => 'Took Your Time', 'stat' => 'capers', 'target' => 10, 'money' => 3000, 'crystals' => 2],
    'capers_250' => ['name' => 'Craftsmanship', 'stat' => 'capers', 'target' => 250, 'money' => 60000, 'crystals' => 15],
    'crime_money_100k' => ['name' => 'Ill-Gotten Gains', 'stat' => 'crime_money', 'target' => 100000, 'money' => 10000, 'crystals' => 5],
    'crime_money_10m' => ['name' => 'Crime Pays', 'stat' => 'crime_money', 'target' => 10000000, 'money' => 500000, 'crystals' => 50],
    'gym_100' => ['name' => 'Gym Member', 'stat' => 'gym', 'target' => 100, 'money' => 1000, 'crystals' => 0],
    'gym_1000' => ['name' => 'Gym Rat', 'stat' => 'gym', 'target' => 1000, 'money' => 10000, 'crystals' => 5],
    'gym_10000' => ['name' => 'Iron Body', 'stat' => 'gym', 'target' => 10000, 'money' => 100000, 'crystals' => 25],
    'gym_100000' => ['name' => 'Living Weapon', 'stat' => 'gym', 'target' => 100000, 'money' => 1000000, 'crystals' => 100],
    'fights_1' => ['name' => 'First Blood', 'stat' => 'fights_won', 'target' => 1, 'money' => 500, 'crystals' => 1],
    'fights_25' => ['name' => 'Brawler', 'stat' => 'fights_won', 'target' => 25, 'money' => 10000, 'crystals' => 5],
    'fights_250' => ['name' => 'Enforcer', 'stat' => 'fights_won', 'target' => 250, 'money' => 100000, 'crystals' => 25, 'level' => 10],
    'fights_2500' => ['name' => 'Warlord', 'stat' => 'fights_won', 'target' => 2500, 'money' => 1000000, 'crystals' => 100, 'level' => 25],
    'shop_10' => ['name' => 'Window Shopper', 'stat' => 'shop_buy', 'target' => 10, 'money' => 500, 'crystals' => 0],
    'shop_500' => ['name' => 'Big Spender', 'stat' => 'shop_buy', 'target' => 500, 'money' => 25000, 'crystals' => 10, 'level' => 10],
    'daily_7' => ['name' => 'Regular', 'stat' => 'streak', 'target' => 7, 'money' => 5000, 'crystals' => 5],
    'daily_30' => ['name' => 'Devoted', 'stat' => 'streak', 'target' => 30, 'money' => 50000, 'crystals' => 25],
    'daily_100' => ['name' => 'Never Misses', 'stat' => 'streak', 'target' => 100, 'money' => 250000, 'crystals' => 100],
    'level_5' => ['name' => 'Finding Your Feet', 'stat' => 'level', 'target' => 5, 'money' => 2500, 'crystals' => 2],
    'level_10' => ['name' => 'Made', 'stat' => 'level', 'target' => 10, 'money' => 10000, 'crystals' => 5],
    'level_25' => ['name' => 'Respected', 'stat' => 'level', 'target' => 25, 'money' => 100000, 'crystals' => 20],
    'level_50' => ['name' => 'Feared', 'stat' => 'level', 'target' => 50, 'money' => 500000, 'crystals' => 50],
    'level_100' => ['name' => 'Legend', 'stat' => 'level', 'target' => 100, 'money' => 2500000, 'crystals' => 150],
    'missions_10' => ['name' => 'Reliable', 'stat' => 'missions', 'target' => 10, 'money' => 5000, 'crystals' => 3],
    'missions_100' => ['name' => 'Professional', 'stat' => 'missions', 'target' => 100, 'money' => 100000, 'crystals' => 30],
    'bounties_1' => ['name' => 'Bounty Hunter', 'stat' => 'bounties', 'target' => 1, 'money' => 1000, 'crystals' => 1],
    'bounties_50' => ['name' => 'Manhunter', 'stat' => 'bounties', 'target' => 50, 'money' => 100000, 'crystals' => 25],
    'crafted_1' => ['name' => 'Tinkerer', 'stat' => 'crafted', 'target' => 1, 'money' => 500, 'crystals' => 1],
    'crafted_100' => ['name' => 'Master Craftsman', 'stat' => 'crafted', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'level' => 10],
    // the new counters of engine v4
    'heists_1' => ['name' => 'Inside Job', 'stat' => 'heists', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'heist.php'],
    'heists_25' => ['name' => 'Safe Pair of Hands', 'stat' => 'heists', 'target' => 25, 'money' => 50000, 'crystals' => 15, 'page' => 'heist.php'],
    'heists_150' => ['name' => 'Nothing Left to Steal', 'stat' => 'heists', 'target' => 150, 'money' => 500000, 'crystals' => 60, 'page' => 'heist.php'],
    'heist_money_1m' => ['name' => 'The Million', 'stat' => 'heist_money', 'target' => 1000000, 'money' => 100000, 'crystals' => 20, 'page' => 'heist.php'],
    'bosses_1' => ['name' => 'Part of the Mob', 'stat' => 'bosses', 'target' => 1, 'money' => 2500, 'crystals' => 2, 'page' => 'wanted.php'],
    'bosses_10' => ['name' => 'Usual Suspect', 'stat' => 'bosses', 'target' => 10, 'money' => 40000, 'crystals' => 15, 'page' => 'wanted.php'],
    'bosses_50' => ['name' => 'Last Face They Saw', 'stat' => 'bosses', 'target' => 50, 'money' => 400000, 'crystals' => 60, 'page' => 'wanted.php'],
    'boss_damage_100k' => ['name' => 'Heavy Hand', 'stat' => 'boss_damage', 'target' => 100000, 'money' => 75000, 'crystals' => 15, 'page' => 'wanted.php'],
    'story_1' => ['name' => 'Off the Train', 'stat' => 'story', 'target' => 1, 'money' => 500, 'crystals' => 1, 'page' => 'story.php'],
    'story_10' => ['name' => 'The Whole of It', 'stat' => 'story', 'target' => 10, 'money' => 50000, 'crystals' => 20, 'page' => 'story.php'],
    'courses_1' => ['name' => 'Took Notes', 'stat' => 'courses', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'education.php'],
    'courses_10' => ['name' => 'Too Clever by Half', 'stat' => 'courses', 'target' => 10, 'money' => 75000, 'crystals' => 20, 'page' => 'education.php'],
    'trade_100k' => ['name' => 'Nothing to Declare', 'stat' => 'trade_profit', 'target' => 100000, 'money' => 15000, 'crystals' => 5, 'page' => 'trade.php'],
    'trade_5m' => ['name' => 'Owns the Docks', 'stat' => 'trade_profit', 'target' => 5000000, 'money' => 400000, 'crystals' => 50, 'page' => 'trade.php'],
    'barrels_5' => ['name' => 'Bathtub Vintage', 'stat' => 'barrels', 'target' => 5, 'money' => 4000, 'crystals' => 2, 'page' => 'still.php'],
    'barrels_100' => ['name' => 'House Reserve', 'stat' => 'barrels', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'still.php'],
    'forecasts_5' => ['name' => 'Wet Finger', 'stat' => 'forecasts', 'target' => 5, 'money' => 2500, 'crystals' => 2, 'page' => 'weather.php'],
    'forecasts_60' => ['name' => 'Weather Eye', 'stat' => 'forecasts', 'target' => 60, 'money' => 60000, 'crystals' => 20, 'page' => 'weather.php'],
    'wonders_1' => ['name' => 'Went Out in It', 'stat' => 'wonders', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'weather.php'],
    'wonders_25' => ['name' => 'Storm Chaser', 'stat' => 'wonders', 'target' => 25, 'money' => 90000, 'crystals' => 25, 'page' => 'weather.php'],
    'errands_10' => ['name' => 'Somebody\'s Boss', 'stat' => 'errands', 'target' => 10, 'money' => 3000, 'crystals' => 2, 'page' => 'outfit.php'],
    'errands_300' => ['name' => 'Never Seen Doing It', 'stat' => 'errands', 'target' => 300, 'money' => 100000, 'crystals' => 25, 'page' => 'outfit.php'],
    'cars_5' => ['name' => 'Left It Running', 'stat' => 'cars_stolen', 'target' => 5, 'money' => 4000, 'crystals' => 2, 'page' => 'motors.php'],
    'cars_100' => ['name' => 'Every Make and Model', 'stat' => 'cars_stolen', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'motors.php'],
    'races_5' => ['name' => 'Clean Pair of Heels', 'stat' => 'races_won', 'target' => 5, 'money' => 5000, 'crystals' => 3, 'page' => 'motors.php'],
    'races_100' => ['name' => 'No Brakes', 'stat' => 'races_won', 'target' => 100, 'money' => 150000, 'crystals' => 30, 'page' => 'motors.php'],
    'relics_5' => ['name' => 'Dirt Under the Nails', 'stat' => 'relics', 'target' => 5, 'money' => 3000, 'crystals' => 2, 'page' => 'under.php'],
    'relics_100' => ['name' => 'Curator', 'stat' => 'relics', 'target' => 100, 'money' => 100000, 'crystals' => 25, 'page' => 'under.php'],
    'cases_1' => ['name' => 'Elementary', 'stat' => 'cases', 'target' => 1, 'money' => 2000, 'crystals' => 2, 'page' => 'cases.php'],
    'cases_30' => ['name' => 'Nobody Lies to You', 'stat' => 'cases', 'target' => 30, 'money' => 100000, 'crystals' => 25, 'page' => 'cases.php'],
    'votes_1' => ['name' => 'Upstanding Citizen', 'stat' => 'votes_cast', 'target' => 1, 'money' => 1000, 'crystals' => 1, 'page' => 'cityhall.php'],
    'landmarks_3' => ['name' => 'Seen the Sights', 'stat' => 'landmarks', 'target' => 3, 'money' => 2500, 'crystals' => 2, 'page' => 'landmark.php'],
    'landmarks_14' => ['name' => 'End of the Line', 'stat' => 'landmarks', 'target' => 14, 'money' => 100000, 'crystals' => 25, 'page' => 'landmark.php'],
    'votes_10' => ['name' => 'Kingmaker', 'stat' => 'votes_cast', 'target' => 10, 'money' => 25000, 'crystals' => 10, 'page' => 'cityhall.php'],
    // one for everything else there is a counter for. No merit with these, and no gold (tests/v4/up_guide.py).
    // Work that pays on the spot has no medal for the first time: what its page says it paid is then all that came in
    'encounters_25' => ['name' => 'Knows the Corners', 'stat' => 'encounters', 'target' => 25, 'money' => 500, 'crystals' => 0, 'page' => 'streets.php', 'merit' => false],
    'encounters_1000' => ['name' => 'The Streets Know You', 'stat' => 'encounters', 'target' => 1000, 'money' => 6000, 'crystals' => 0, 'page' => 'streets.php', 'merit' => false],
    'cons_3' => ['name' => 'Butter Would Not Melt', 'stat' => 'cons', 'target' => 3, 'money' => 1500, 'crystals' => 0, 'page' => 'con.php', 'merit' => false],
    'cons_20' => ['name' => 'A Pleasure Doing Business', 'stat' => 'cons', 'target' => 20, 'money' => 12500, 'crystals' => 0, 'page' => 'con.php', 'merit' => false],
    'chases_3' => ['name' => 'They Lost You', 'stat' => 'chases', 'target' => 3, 'money' => 1000, 'crystals' => 0, 'page' => 'chase.php', 'merit' => false],
    'chases_100' => ['name' => 'Taillights', 'stat' => 'chases', 'target' => 100, 'money' => 10000, 'crystals' => 0, 'page' => 'chase.php', 'merit' => false],
    'runs_10' => ['name' => 'Keep the Engine Running', 'stat' => 'runs', 'target' => 10, 'money' => 1000, 'crystals' => 0, 'page' => 'trade.php', 'merit' => false],
    'runs_300' => ['name' => 'Owns the Night Bus', 'stat' => 'runs', 'target' => 300, 'money' => 10000, 'crystals' => 0, 'page' => 'trade.php', 'merit' => false],
    'run_profit_250k' => ['name' => 'After Expenses', 'stat' => 'run_profit', 'target' => 250000, 'money' => 5000, 'crystals' => 0, 'page' => 'trade.php', 'merit' => false],
    'travel_10' => ['name' => 'Return, Please', 'stat' => 'travel', 'target' => 10, 'money' => 500, 'crystals' => 0, 'page' => 'monorail.php', 'merit' => false],
    'travel_250' => ['name' => 'Lives Out of a Bag', 'stat' => 'travel', 'target' => 250, 'money' => 7500, 'crystals' => 0, 'page' => 'monorail.php', 'merit' => false],
    'hunts_5' => ['name' => 'Wrong Platform', 'stat' => 'hunts', 'target' => 5, 'money' => 1500, 'crystals' => 0, 'page' => 'hunter.php', 'merit' => false],
    'hunts_50' => ['name' => 'Nobody Gets Away', 'stat' => 'hunts', 'target' => 50, 'money' => 15000, 'crystals' => 0, 'page' => 'hunter.php', 'merit' => false],
    'phone_jobs_5' => ['name' => 'Good on the Phone', 'stat' => 'phone_jobs', 'target' => 5, 'money' => 1000, 'crystals' => 0, 'page' => 'phone.php', 'merit' => false],
    'phone_jobs_150' => ['name' => 'First Number They Ring', 'stat' => 'phone_jobs', 'target' => 150, 'money' => 10000, 'crystals' => 0, 'page' => 'phone.php', 'merit' => false],
    'nights_3' => ['name' => 'Stood Their Ground', 'stat' => 'nights', 'target' => 3, 'money' => 1500, 'crystals' => 0, 'page' => 'siege.php', 'merit' => false],
    'nights_20' => ['name' => 'Still Standing', 'stat' => 'nights', 'target' => 20, 'money' => 12500, 'crystals' => 0, 'page' => 'siege.php', 'merit' => false],
    'sprung_1' => ['name' => 'Left the Gate Open', 'stat' => 'sprung', 'target' => 1, 'money' => 1500, 'crystals' => 0, 'page' => 'breakout.php', 'merit' => false],
    'sprung_10' => ['name' => 'Blackmoor Knows Your Face', 'stat' => 'sprung', 'target' => 10, 'money' => 10000, 'crystals' => 0, 'page' => 'breakout.php', 'merit' => false],
    'jobs_beaten_5' => ['name' => 'Reads Blueprints', 'stat' => 'jobs_beaten', 'target' => 5, 'money' => 1000, 'crystals' => 0, 'page' => 'vaults.php', 'merit' => false],
    'jobs_beaten_100' => ['name' => 'No Such Thing as a Safe Place', 'stat' => 'jobs_beaten', 'target' => 100, 'money' => 10000, 'crystals' => 0, 'page' => 'vaults.php', 'merit' => false],
    'jobs_drawn_1' => ['name' => 'Drew It on a Napkin', 'stat' => 'jobs_drawn', 'target' => 1, 'money' => 1000, 'crystals' => 0, 'page' => 'vaults.php', 'merit' => false],
    'jobs_drawn_10' => ['name' => 'The Architect', 'stat' => 'jobs_drawn', 'target' => 10, 'money' => 7500, 'crystals' => 0, 'page' => 'vaults.php', 'merit' => false],
    'pots_10' => ['name' => 'Played the Hand', 'stat' => 'pots', 'target' => 10, 'money' => 500, 'crystals' => 0, 'page' => 'cardroom.php', 'merit' => false],
    'pots_500' => ['name' => 'Never Shows the Cards', 'stat' => 'pots', 'target' => 500, 'money' => 7500, 'crystals' => 0, 'page' => 'cardroom.php', 'merit' => false],
    'tourneys_1' => ['name' => 'Last at the Table', 'stat' => 'tourneys', 'target' => 1, 'money' => 2000, 'crystals' => 0, 'page' => 'cardroom.php', 'merit' => false],
    'tourneys_10' => ['name' => 'They Watch You Shuffle', 'stat' => 'tourneys', 'target' => 10, 'money' => 10000, 'crystals' => 0, 'page' => 'cardroom.php', 'merit' => false],
    'horses_won_1' => ['name' => 'By a Nose', 'stat' => 'horses_won', 'target' => 1, 'money' => 1500, 'crystals' => 0, 'page' => 'track.php', 'merit' => false],
    'horses_won_25' => ['name' => 'Owner in the Good Hat', 'stat' => 'horses_won', 'target' => 25, 'money' => 12500, 'crystals' => 0, 'page' => 'track.php', 'merit' => false],
    'bouts_5' => ['name' => 'Good Corner', 'stat' => 'bouts', 'target' => 5, 'money' => 1500, 'crystals' => 0, 'page' => 'corner.php', 'merit' => false],
    'bouts_40' => ['name' => 'A Stable of Champions', 'stat' => 'bouts', 'target' => 40, 'money' => 12500, 'crystals' => 0, 'page' => 'corner.php', 'merit' => false],
    'club_nights_5' => ['name' => 'Doors at Ten', 'stat' => 'club_nights', 'target' => 5, 'money' => 1000, 'crystals' => 0, 'page' => 'club.php', 'merit' => false],
    'club_nights_150' => ['name' => 'The Place to Be Seen', 'stat' => 'club_nights', 'target' => 150, 'money' => 12500, 'crystals' => 0, 'page' => 'club.php', 'merit' => false],
    'firms_3' => ['name' => 'Name Over the Door', 'stat' => 'firms', 'target' => 3, 'money' => 1000, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'shifts_10' => ['name' => 'Clocked In', 'stat' => 'shifts', 'target' => 10, 'money' => 500, 'crystals' => 0, 'page' => 'firms.php', 'merit' => false],
    'shifts_150' => ['name' => 'Part of the Furniture', 'stat' => 'shifts', 'target' => 150, 'money' => 7500, 'crystals' => 0, 'page' => 'firms.php', 'merit' => false],
    'contracts_5' => ['name' => 'Signed and Settled', 'stat' => 'contracts', 'target' => 5, 'money' => 1000, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'contracts_100' => ['name' => 'Reads the Small Print', 'stat' => 'contracts', 'target' => 100, 'money' => 10000, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'firm_tens_1' => ['name' => 'Ten Out of Ten', 'stat' => 'firm_tens', 'target' => 1, 'money' => 3000, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'firm_tens_15' => ['name' => 'Standards', 'stat' => 'firm_tens', 'target' => 15, 'money' => 12500, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'wells_1' => ['name' => 'Smelled It First', 'stat' => 'wells', 'target' => 1, 'money' => 2000, 'crystals' => 0, 'page' => 'business.php', 'merit' => false],
    'prowls_3' => ['name' => 'Nobody Woke', 'stat' => 'prowls', 'target' => 3, 'money' => 1000, 'crystals' => 0, 'page' => 'prowl.php', 'merit' => false],
    'prowls_50' => ['name' => 'Knows Which Stair Creaks', 'stat' => 'prowls', 'target' => 50, 'money' => 10000, 'crystals' => 0, 'page' => 'prowl.php', 'merit' => false],
    'unmasked_1' => ['name' => 'Never Forgets a Face', 'stat' => 'unmasked', 'target' => 1, 'money' => 2000, 'crystals' => 0, 'page' => 'nightwork.php', 'merit' => false],
    'unmasked_10' => ['name' => 'Everybody Has a Name', 'stat' => 'unmasked', 'target' => 10, 'money' => 10000, 'crystals' => 0, 'page' => 'nightwork.php', 'merit' => false],
    'secrets_3' => ['name' => 'What Was That', 'stat' => 'secrets', 'target' => 3, 'money' => 500, 'crystals' => 0, 'page' => 'secrets.php', 'merit' => false, 'hidden' => true],
    'roads_5' => ['name' => 'Before It Got Light', 'stat' => 'roads', 'target' => 5, 'money' => 1500, 'crystals' => 0, 'page' => 'convoy.php', 'merit' => false],
    'roads_60' => ['name' => 'Every Milestone by Name', 'stat' => 'roads', 'target' => 60, 'money' => 10000, 'crystals' => 0, 'page' => 'convoy.php', 'merit' => false],
    'sittings_5' => ['name' => 'Who Did You Say You Were', 'stat' => 'sittings', 'target' => 5, 'money' => 500, 'crystals' => 0, 'page' => 'con.php', 'merit' => false],
    'sittings_100' => ['name' => 'A Face for Every Occasion', 'stat' => 'sittings', 'target' => 100, 'money' => 6000, 'crystals' => 0, 'page' => 'con.php', 'merit' => false],
    'lessons_10' => ['name' => 'Sat at the Front', 'stat' => 'lessons', 'target' => 10, 'money' => 500, 'crystals' => 0, 'page' => 'education.php', 'merit' => false],
    'lessons_150' => ['name' => 'They Kept Your Desk', 'stat' => 'lessons', 'target' => 150, 'money' => 6000, 'crystals' => 0, 'page' => 'education.php', 'merit' => false],
    'insides_10' => ['name' => 'Perks of the Job', 'stat' => 'insides', 'target' => 10, 'money' => 500, 'crystals' => 0, 'page' => 'insider.php', 'merit' => false],
    'insides_100' => ['name' => 'Nobody Counts the Spoons', 'stat' => 'insides', 'target' => 100, 'money' => 6000, 'crystals' => 0, 'page' => 'insider.php', 'merit' => false],
    'inside_jobs_1' => ['name' => 'It Was Like That When I Came In', 'stat' => 'inside_jobs', 'target' => 1, 'money' => 1500, 'crystals' => 0, 'page' => 'insider.php', 'merit' => false],
    'inside_jobs_10' => ['name' => 'Employee of the Month', 'stat' => 'inside_jobs', 'target' => 10, 'money' => 10000, 'crystals' => 0, 'page' => 'insider.php', 'merit' => false],
    'relief_1' => ['name' => 'Held the Other End', 'stat' => 'relief', 'target' => 1, 'money' => 500, 'crystals' => 0, 'page' => 'disaster.php', 'merit' => false],
    'relief_25' => ['name' => 'First in the Line of Buckets', 'stat' => 'relief', 'target' => 25, 'money' => 1000, 'crystals' => 0, 'page' => 'disaster.php', 'merit' => false],
    'relief_150' => ['name' => 'Still There on the Thursday', 'stat' => 'relief', 'target' => 150, 'money' => 3000, 'crystals' => 0, 'page' => 'disaster.php', 'merit' => false],
    'secrets_60' => ['name' => 'Pays Attention', 'stat' => 'secrets', 'target' => 60, 'money' => 7500, 'crystals' => 0, 'page' => 'secrets.php', 'merit' => false, 'hidden' => true],
];
/** Counters nobody else is shown: their medals are left off what others see, and off a profile. The owner sees everything. */
const MCC_QUIET_COUNTERS = ['prowls', 'unmasked', 'secrets', 'insides', 'inside_jobs'];

/** "Commit 100 successful crimes" and so on: what an achievement asks for, in words. */
function achievement_goal(array $a): string
{
    $n = number_format($a['target']);
    $most = MCC_PROGRESS_DAY[$a['stat']] ?? $a['target'];
    return match ($a['stat']) {
        'crimes' => "Commit {$n} successful crimes",
        'capers' => "Do {$n} crimes properly, to the end",
        'crime_money' => 'Make ' . money_formatter($a['target']) . ' from crimes',
        'gym' => "Train {$n} times in the gym",
        'fights_won' => $a['target'] === 1 ? 'Win a fight' : "Win {$n} fights" . (isset($a['level']) ? ", and reach level {$a['level']}" : ''),
        'shop_buy' => "Buy {$n} items from shops" . ($most < $a['target'] ? ", counting the first {$most} of each day" : '') . (isset($a['level']) ? ", and reach level {$a['level']}" : ''),
        'streak' => "Claim the daily reward {$n} days in a row",
        'level' => "Reach level {$n}",
        'missions' => "Complete {$n} missions",
        'bounties' => $a['target'] === 1 ? 'Collect a bounty' : "Collect {$n} bounties",
        'crafted' => $a['target'] === 1 ? 'Craft an item' : "Craft {$n} items" . ($most < $a['target'] ? ", counting the first {$most} of each day" : '') . (isset($a['level']) ? ", and reach level {$a['level']}" : ''),
        'heists' => $a['target'] === 1 ? 'Pull off a heist' : "Pull off {$n} heists",
        'heist_money' => 'Make ' . money_formatter($a['target']) . ' from heists',
        'bosses' => $a['target'] === 1 ? 'Help take down one of the Most Wanted' : "Help take down {$n} of the Most Wanted",
        'boss_damage' => "Do {$n} damage to the Most Wanted",
        'story' => $a['target'] === 1 ? 'Finish a chapter of the story' : "Finish {$n} chapters of the story",
        'courses' => $a['target'] === 1 ? 'Finish a course' : "Finish {$n} courses",
        'trade_profit' => 'Make ' . money_formatter($a['target']) . ' carrying goods',
        'barrels' => "Sell {$n} barrels",
        'errands' => "Have your outfit run {$n} errands",
        'cars_stolen' => "Steal {$n} cars",
        'races_won' => "Win {$n} street races",
        'relics' => "Bring up {$n} relics",
        'cases' => $a['target'] === 1 ? 'Crack a case' : "Crack {$n} cases",
        'votes_cast' => $a['target'] === 1 ? 'Vote in an election' : "Vote in {$n} elections",
        'forecasts' => "Call {$n} days of weather right",
        'wonders' => $a['target'] === 1 ? 'Go out in rare weather' : "Go out in rare weather {$n} times",
        'relief' => $a['target'] === 1 ? 'Do a turn when a city needs it' : "Do {$n} turns when a city needs them",
        'landmarks' => "Use the landmarks of {$n} cities",
        'encounters' => "Meet {$n} things on the streets",
        'cons' => "Bring off {$n} long cons",
        'chases' => "Win {$n} chases",
        'runs' => "Make {$n} trading runs",
        'run_profit' => 'Clear ' . money_formatter($a['target']) . ' on trading runs, after the fare',
        'travel' => "Travel to another city {$n} times",
        'hunts' => "Bring in {$n} fugitives",
        'phone_jobs' => "Do {$n} jobs for people on the phone",
        'nights' => "Stand {$n} nights for a gang",
        'sprung' => $a['target'] === 1 ? 'Get somebody out of Blackmoor' : "Get {$n} people out of Blackmoor",
        'jobs_beaten' => "Beat {$n} jobs in the Drafting Room",
        'jobs_drawn' => $a['target'] === 1 ? 'Put up a job of your own' : "Put up {$n} jobs of your own",
        'pots' => "Win {$n} pots at the card rooms",
        'tourneys' => $a['target'] === 1 ? 'Win a card tournament' : "Win {$n} card tournaments",
        'horses_won' => $a['target'] === 1 ? 'Win a race with your horse' : "Win {$n} races with your horses",
        'bouts' => "Win {$n} bouts from your corner",
        'club_nights' => "Open your club {$n} nights",
        'firms' => "Open {$n} companies",
        'shifts' => "Work {$n} days in a company",
        'contracts' => "Settle {$n} contracts with other companies",
        'firm_tens' => $a['target'] === 1 ? 'Have a company stand at ten for a week' : "Have a company stand at ten for {$n} weeks",
        'wells' => 'Strike oil',
        'roads' => "Bring in {$n} loads by the night roads",
        'sittings' => "Keep {$n} appointments as somebody else",
        'lessons' => "Go to {$n} lessons at the school",
        'insides' => "Put {$n} things from work to use",
        'inside_jobs' => $a['target'] === 1 ? 'Walk away from an inside job' : "Walk away from {$n} inside jobs",
        'prowls' => "Do {$n} houses with nobody woken",
        'unmasked' => $a['target'] === 1 ? 'Unmask a working name' : "Unmask {$n} working names",
        'secrets' => "Find {$n} things nobody mentioned",
        default => MCC_PROGRESS[$a['stat']] . ": {$n}",
    };
}

/** The highest level somebody has been, for the medals that wait for one. */
function achievement_level(int $userid): int
{
    global $db;
    return max(progress_get($userid, 'level'), (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 0));
}

/** The keys of the achievements a player has, with when: ['crimes_10' => unix time]. */
function achievements_earned(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `ach`, `earned` FROM `v3_achievements` WHERE `userid` = ?', [$userid]) as $r) {
        $out[$r['ach']] = (int)$r['earned'];
    }
    return $out;
}

/** Whether a medal gives a merit to spend (engine/mods/Merits.php). */
function achievement_merit(string $key): bool
{
    return MCC_ACHIEVEMENTS[$key]['merit'] ?? isset(MCC_ACHIEVEMENTS[$key]);
}

/** Of the medals somebody holds, those that others may see. Takes and returns what achievements_earned() returns. */
function achievements_public(array $earned): array
{
    return array_filter(array_intersect_key($earned, MCC_ACHIEVEMENTS), fn (string $k): bool => !in_array(MCC_ACHIEVEMENTS[$k]['stat'], MCC_QUIET_COUNTERS, true), ARRAY_FILTER_USE_KEY);
}

/** Medals that were made after somebody had done what they are for, and whose money is still waiting (engine/schema/326-medals.php): [how many, money]. */
function achievements_past(int $userid): array
{
    global $db;
    $keys = array_column($db->all('SELECT `ach` FROM `v3_achievements` WHERE `userid` = ? AND `past` = 1', [$userid]), 'ach');
    return [count($keys), array_sum(array_map(fn (string $k): int => MCC_ACHIEVEMENTS[$k]['money'] ?? 0, $keys))];
}

/** Take that money, all of it, once. Returns what it came to: nothing, for whoever is second. */
function achievements_past_take(int $userid): int
{
    global $db;
    $money = 0;
    $db->attempt(function () use ($db, $userid, &$money): bool {
        $money = 0;
        foreach ($db->all('SELECT `ach` FROM `v3_achievements` WHERE `userid` = ? AND `past` = 1 FOR UPDATE', [$userid]) as $r) {
            $money += MCC_ACHIEVEMENTS[$r['ach']]['money'] ?? 0;
        }
        return $money > 0 && $db->exec('UPDATE `v3_achievements` SET `past` = 0 WHERE `userid` = ? AND `past` = 1', [$userid]) > 0 && wallet_give($userid, 'money', $money);
    }) || $money = 0;
    return $money;
}

/** How many people hold a medal, out of how many: [n, of]. Residents and other accounts nobody plays are not counted. */
function achievement_holders(string $key): array
{
    global $db;
    return [(int)$db->value('SELECT COUNT(*) FROM `v3_achievements` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`ach` = ? AND `u`.`user_level` <> 0' . cast_not_sql(), [$key]),
        (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0' . cast_not_sql('`userid`'))];
}

/**
 * Award anything the player's total now qualifies for. Called whenever a counter moves. The row is the receipt:
 * its primary key means each achievement is awarded, and paid, once, whatever arrives at the same moment.
 */
function achievements_check(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    $due = [];
    $total = isset(MCC_PROGRESS_DAY[$stat]) ? progress_medal($userid, $stat) : $total;
    foreach (MCC_ACHIEVEMENTS as $key => $a) {
        // only those this change could have reached: the total was below the target before, or close to it
        if ($a['stat'] === $stat ? $total >= $a['target'] && (!isset($a['level']) || achievement_level($userid) >= $a['level'])
            : $stat === 'level' && isset($a['level']) && $total >= $a['level'] && progress_medal($userid, $a['stat']) >= $a['target']) {
            $due[$key] = $a;
        }
    }
    if (!$due) {
        return;
    }
    $have = achievements_earned($userid);
    foreach (array_diff_key($due, $have) as $key => $a) {
        $won = $db->attempt(function () use ($db, $userid, $key, $a) {
            if ($db->exec('INSERT IGNORE INTO `v3_achievements` (`userid`, `ach`, `earned`, `told`) VALUES (?, ?, ?, 0)', [$userid, $key, time()]) !== 1) {
                return false;
            }
            if ($a['money'] > 0) {
                wallet_give($userid, 'money', $a['money']);
            }
            if ($a['crystals'] > 0) {
                wallet_give($userid, 'crystals', $a['crystals']);
            }
            event_add($userid, "Achievement unlocked: <b>" . e($a['name']) . '</b> (' . e(achievement_goal($a)) . '). Reward: ' . money_formatter($a['money'])
                . ($a['crystals'] ? " and {$a['crystals']} gold" : '') . ". <a href='achievements.php'>See your achievements</a>");
            return true;
        });
        $won ? moment_note($userid, 'medal', $key) : null;       // it is pinned on under the result (engine/mods/Moments.php)
    }
}

progress_listen('achievements_check');
