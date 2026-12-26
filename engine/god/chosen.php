<?php
declare(strict_types=1);

/**
 * The words of the chosen one's page (engine/mods/GodChosen.php). The first part is what two looks at one life have to say that no book of the city has: sentences without a subject, as in a diary somebody else keeps. Then come
 * the lines that begin day_, about now. Only administrators read them. {them} is another resident. Plain ASCII.
 */
return [
'chose' => ['{name} it is. From now on somebody is writing it down.', 'It is {name}. They have not noticed, and will not.', '{name} has been chosen. Nothing about the day has changed, except that it counts.', 'From here on the life of {name} is a book. They think it is a Tuesday.'],
'level' => ['Got to level {n}, by the usual road.', 'Went up in the world: level {n}.', 'Is at level {n} now. Nobody rang a bell.', 'Made it to level {n}, a little at a time.'],
'went' => ['Turned up in {city}.', 'Went to {city}, with one bag.', 'Took a train, and was next seen in {city}.', 'Left for {city}. It was raining in one of the two places.'],
'came_home' => ['Came home to {city}.', 'Was back in {city}, and in their own bed.', 'Got off the train in {city} and knew the way from there.', 'Returned to {city}. Nobody had moved the chair.'],
'home' => ['Moved house. Home is {city} now.', 'Lives in {city} these days.', 'Carried everything they own to {city}, in two trips.', 'Has a door of their own in {city} now.'],
'rich' => ['Came into money, one way and another: {sum}, where there was {was}.', 'Did well. It stands at {sum}, up from {was}.', 'Counted it twice. It was {sum}, and had been {was}.', 'Was worth {sum}, after {was} a few hours before.'],
'poor' => ['Got through a good deal of money. There is {sum} left of {was}.', 'Went down from {was} to {sum}, and has not said on what.', 'Counted it, and there was {sum}. There had been {was}.', 'Parted with money. It was {was}, and it is {sum}.'],
'gang_in' => ['Went in with {gang}.', 'Is one of {gang} now.', 'Has a chair and a cup at {gang}.', 'Joined {gang}, and learnt the knock.'],
'gang_out' => ['Is no longer with {gang}.', 'Parted from {gang}. The cup was theirs to keep.', 'Left {gang} behind, or was left.', 'Has no gang any more. It was {gang}.'],
'chair_in' => ['Sits at the head of {gang} now.', 'Has the chair of {gang}.', 'Is president of {gang}, and has tried how far the chair tips.', 'Runs {gang} now, and knows what the rent is.'],
'chair_out' => ['Is out of the chair of {gang}, and still in the room.', 'Does not run {gang} any more.', 'Gave up the chair of {gang}, or it was taken.', 'Moved down the table at {gang}. It is further from the window.'],
'job_in' => ['Has work, at {firm}.', 'Started at {firm}, with a broom.', 'Is on the payroll of {firm}.', 'Goes to work at {firm} now, like people do.'],
'job_out' => ['Does not work at {firm} any more.', 'Is out of a job. It was at {firm}.', 'Came home from {firm} with their mug.', 'Left {firm}, or {firm} left them.'],
'wed' => ['Is married, to {them}.', 'Got married. It is {them}.', 'Has a ring on, and {them} has the other one.', 'Came back from an appointment married to {them}.'],
'sweet' => ['Is walking out with {them}.', 'Has been seen arm in arm with {them}.', 'Has bought a comb. It is on account of {them}.', 'Goes the long way round, past where {them} lives.'],
'rival' => ['Has fallen out with {them}.', 'Cannot hear the name of {them} without putting something down.', 'Has a new enemy: {them}.', 'Has got it in for {them}, or {them} for them.'],
'bed' => ['Was in hospital when somebody looked.', 'Landed in a hospital bed.', 'Had to be carried, and is lying down.', 'Was in a ward, by the window, with a view of the bins.'],
'cell' => ['Was in a cell when somebody looked.', 'Got locked up.', 'Is seeing the city through bars.', 'Had a door shut on them, by somebody with a key.'],
'want' => ['Wants something else now: {dream}.', 'Has a new dream: {dream}.', 'Changed their mind about what they are after. It is this: {dream}.', 'Put the old dream away and took out another: {dream}.'],
'fought' => ['Fought {them}. The score between the two is {won} to {lost}.', 'Met {them}, and it came to blows. That makes {won} to {lost}.', 'Had another go at {them}, or {them} at them. It stands at {won} to {lost}.', 'Came to blows with {them}. Won {won}, lost {lost}, all told.'],
'feud' => ['Was at it again with {them}. The feud stands at {won} to {lost}.', 'Crossed the road to {them}, and not to talk. In the feud it is {won} to {lost}.', 'Fought {them} once more. They keep the score, and it is {won} to {lost}.', 'Kept the feud with {them} warm: {won} to {lost}.'],
/* now */
'day_bed' => ['{name} is in hospital, for another {left}. There is soup.', '{name} is lying in a ward, for another {left}, and has counted the ceiling.', '{name} is in a hospital bed. They will be let out in {left}.', '{name} is being told to lie still, for another {left}.'],
'day_cell' => ['{name} is in a cell, for another {left}.', '{name} is behind bars. The door opens in {left}.', '{name} is inside, for another {left}, with time to think.', '{name} is sitting it out in a cell. It is {left} yet.'],
'day_road' => ['{name} is on a train to {city}, and will be there in {left}.', '{name} is between two cities. {city} is {left} away.', '{name} is looking out of a train window. Next is {city}, in {left}.', '{name} is on the way to {city}, with {left} to go.'],
'day_sleep' => ['{name} is asleep, {where}, until about {hour}.', '{name} is in bed, {where}. They get up at about {hour}.', 'It is quiet. {name} is {where}, asleep, and will be up at about {hour}.', '{name} is {where} with the curtains drawn. The day begins at about {hour}.'],
'day_next' => ['They will be up to something again {next}, and in bed by about {hour}.', 'Something else will come to them {next}. They turn in at about {hour}.', 'They stir again {next}, and call it a day at about {hour}.', 'The next thing is {next}. The last is bed, at about {hour}.'],
'day_want' => ['What they want is {dream}: {n} of {m} {what}.', 'They are after one thing, which is {dream}. So far it is {n} of {m} {what}.', 'Ask what they want, and it is {dream}. It stands at {n} of {m} {what}.', 'The dream is {dream}, and they have got to {n} of {m} {what}.'],
'day_rival' => ['The one they look out for is {them}.', 'They would rather not meet {them}, or would, depending on the hour.', 'There is also {them}, whom they cannot stand.', 'If a glass breaks, it is probably about {them}.'],
];
