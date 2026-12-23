<?php
/**
 * How the city's book is written. Every line is made from what happened when it is read, so names are always today's names.
 *
 *   {who}      the person the line is about      {p:x}  another person        {g:x}  a gang (its name then is in `xn`)
 *   {f:x}      a company (its name in `xn`)      {c:x}  a city                {m:x}  money    {n:x}  a number    {o:x}  first, second...
 *   {x}        words, as they are                {w:x}  what the person the line is about was called then
 *
 * Somebody who has left, or is in federal jail, or has asked not to be named, is "somebody". Plain text: no HTML.
 *
 * 'kinds'   kind => ['sort' the chapter, 'big' 1 to 3, 'once' the facts that make it the only one, 'most' lines a day, 'any' written for residents too, 'words']
 * 'firsts'  key => [what the empty line says, the words when it is filled, where it is done, the counter in engine/Progress.php that settles it, how many]
 *           A key ending in - is a family: score-bank, firm-mine. Those without a counter are found by chronicle_gather().
 * 'best'    board => [what it is called, 'm' money or 'n' number, the words the first time, the words when a mark falls]
 * 'blank'   what a chapter says while it has nothing in it
 */
return [
'kinds' => [
    'opened' => ['sort' => 'people', 'big' => 3, 'once' => [], 'words' => ['The city opened its gates. First off the train was {who}, with one bag, who asked the way to somewhere cheap.']],
    'founder' => ['sort' => 'people', 'big' => 1, 'once' => ['n'], 'words' => ['{who} had a stone cut in the wall. It is number {n:n}, and there are a hundred.', 'Stone number {n:n} in the founders\' wall went to {who}.', 'The mason cut {who} into the wall today, on stone {n:n}.']],
    'wall' => ['sort' => 'people', 'big' => 3, 'once' => [], 'words' => ['The founders\' wall was closed, with {n:n} names in it. The mason took his ladder home. Nobody will be added.']],
    'first' => ['sort' => 'firsts', 'big' => 2, 'once' => ['what'], 'words' => ['{who} was the first to do it, and whatever it was, nobody can read it now.']],
    'record' => ['sort' => 'records', 'big' => 2, 'once' => ['board', 'v'], 'words' => ['{who} set a mark that stood for a time.']],
    'don' => ['sort' => 'hall', 'big' => 1, 'once' => ['city', 'week'], 'words' => [
        '{who} was chosen Don of {c:city}, on {votes}.', '{c:city} voted, and {who} has the desk. It took {votes}.', 'They counted twice in {c:city}. {who} is Don, on {votes}.', '{who} took City Hall in {c:city} with {votes}, and a new hat.']],
    'donagain' => ['sort' => 'hall', 'big' => 1, 'once' => ['city', 'week'], 'words' => [
        '{who} is Don of {c:city} for the {o:terms} time, on {votes}.', '{c:city} went to the polls and came back with {who} again: the {o:terms} time.', 'The {o:terms} time for {who} at City Hall in {c:city}. The hat no longer looks new.']],
    'ousted' => ['sort' => 'hall', 'big' => 2, 'once' => ['city', 'week'], 'words' => ['{who} was put out of City Hall in {c:city} before the week was done. The chair was still warm.', '{c:city} took the desk back from {who}. People stood in the rain to watch the boxes come out.']],
    'work' => ['sort' => 'hall', 'big' => 3, 'once' => ['id'], 'words' => ['{name} was opened in {c:city}. {who} dug the first hole; the whole city paid for the rest.', 'The ribbon was cut on {name}, in {c:city}. It was {who} who began it.']],
    'warbegan' => ['sort' => 'wars', 'big' => 1, 'once' => ['id'], 'any' => true, 'words' => ['{g:a} went to war with {g:b}.', 'War, between {g:a} and {g:b}. {g:a} say they were pushed.', '{g:a} sent {g:b} a letter with no stamp on it. It is war.']],
    'warwon' => ['sort' => 'wars', 'big' => 2, 'once' => ['id'], 'any' => true, 'words' => ['{g:a} beat {g:b}, {score}, and the war is over. It lasted {days}.', 'After {days}, {g:b} had nothing left to send. The war went to {g:a}, {score}.', 'The war is won. {g:a} have it over {g:b}, {score}, in {days}.']],
    'wargave' => ['sort' => 'wars', 'big' => 2, 'once' => ['id'], 'any' => true, 'words' => ['{g:b} gave up the war, and {g:a} had the grace to take it. It lasted {days}.', 'A white shirt on a broom handle: {g:b} surrendered to {g:a} after {days}.']],
    'wardraw' => ['sort' => 'wars', 'big' => 1, 'once' => ['id'], 'any' => true, 'words' => ['{g:a} and {g:b} stopped fighting after {days}, with nothing settled.', 'The war between {g:a} and {g:b} ended level. Both sides are telling it as a win.']],
    'siege' => ['sort' => 'wars', 'big' => 1, 'once' => ['id'], 'any' => true, 'most' => 6, 'words' => ['{g:a} stood for {place} all night against {g:b}, and it was theirs in the morning.', '{place} in {c:city} went to {g:a}. {g:b} were seen walking home.', 'A bad night at {place}. When it was light, {g:a} were still there and {g:b} were not.']],
    'crisis' => ['sort' => 'trouble', 'big' => 3, 'once' => ['id'], 'words' => ['{name} was over. People who were there call the end of it "{end}". {n:people} stood up to be counted.', '"{end}" is what they say about it now, and they mean {name}. {n:people} had a hand in how it ended.']],
    'crisisled' => ['sort' => 'trouble', 'big' => 3, 'once' => ['id'], 'words' => ['{name} was over. People who were there call the end of it "{end}". {n:people} stood up to be counted, and nobody did more than {who}.', '"{end}" is what they say about it now, and they mean {name}. {n:people} had a hand in how it ended, {who} most of all.']],
    'affair' => ['sort' => 'trouble', 'big' => 2, 'once' => ['month'], 'words' => ['{title}, in {c:city}, was settled. It is remembered as "{end}".', 'So ended the business they called {title}, in {c:city}. Mention "{end}" there and somebody will buy you a drink, or not.']],
    'fallen' => ['sort' => 'trouble', 'big' => 1, 'once' => ['id'], 'words' => ['{name} was brought down in {c:city}. {who} landed the last of it.', 'They took the poster of {name} off the walls of {c:city}. The last hit was {who}.', '{name} ran out of road in {c:city}, in front of {who}.']],
    'escaped' => ['sort' => 'trouble', 'big' => 1, 'once' => ['id'], 'words' => ['{name} got out of {c:city} alive. The poster stays up.', '{name} left {c:city} the way they came in, and nobody stopped them.']],
    'score' => ['sort' => 'jobs', 'big' => 1, 'once' => ['id'], 'most' => 5, 'words' => ['{who}{with} did {place}. {m:total} was missing in the morning.', '{place} opened up to find {m:total} gone. It was {who}{with}.', 'A quiet night at {place}, and {m:total} lighter by the end of it. {who}{with}.']],
    'heist' => ['sort' => 'jobs', 'big' => 1, 'once' => ['id'], 'most' => 3, 'words' => ['{who}{with} did {job}, for {m:total}.', '{job} was done at last. It was {who}{with}, and {m:total}.']],
    'legend' => ['sort' => 'people', 'big' => 2, 'once' => ['id'], 'words' => ['{who} won {name} from {p:from}, across a table, fairly.', '{name} changed hands. {p:from} laid down the wrong cards, and {who} took it home.']],
    'found' => ['sort' => 'people', 'big' => 2, 'once' => ['id'], 'words' => ['{name} had been missing. {who} has it now, and is not saying where it was.']],
    'retired' => ['sort' => 'people', 'big' => 1, 'once' => ['id'], 'most' => 3, 'words' => ['{w:name} retired at level {n:level} and left the family business to {who}.', '{w:name} hung up the coat at level {n:level}. {who} has it, and it nearly fits.']],
    'contest' => ['sort' => 'people', 'big' => 1, 'once' => ['id'], 'words' => ['{who} won {name}.', '{name} went to {who}, who has cleared a shelf for it.']],
    'week' => ['sort' => 'people', 'big' => 1, 'once' => ['week'], 'words' => ['{who} had the best week in town: {n:points} points on the ladder.', 'Nobody did more in seven days than {who}. The ladder said {n:points}.',
        'The week went to {who}, on {n:points} points. On Monday it was all rubbed out, except the name.', '{who} stood at the top of the ladder when Sunday ran out, with {n:points}.']],
    'weekagain' => ['sort' => 'people', 'big' => 1, 'once' => ['week'], 'words' => ['{who} had the best week in town, for the {o:times} time, on {n:points} points.', 'The ladder again, and {who} again: {n:points} points, and the {o:times} week won.',
        '{who} won the {o:times} week of a collection, with {n:points}.', 'Sunday ran out with {who} at the top, for the {o:times} time. It took {n:points}.', 'Somebody asked who had the week. It was {who}, with {n:points}, and it was the {o:times} time.']],
    'year' => ['sort' => 'people', 'big' => 3, 'once' => ['year'], 'words' => ['{year} was closed and put on the shelf. {people} got off the train in it, and {n:lines} lines were written here.']],
    'deed' => ['sort' => 'people', 'big' => 1, 'once' => ['key'], 'most' => 6, 'words' => ['{line}']],
],
'firsts' => [
    'gang' => ['found a gang', '{who} founded {g:gang}, the first gang the city ever had.', 'creategang.php'],
    'heist' => ['pull off a heist', '{who} walked out of somewhere with a bag that was not theirs, and a plan that had worked. It was the city\'s first heist.', 'heist.php', 'heists', 1],
    'level10' => ['reach level 10', '{who} was the first to reach level 10. People began to nod to them in doorways.', 'missions.php', 'level', 10],
    'don' => ['be chosen Don of a city', '{who} was the first Don anybody elected, in {c:city}, on {votes}.', 'cityhall.php'],
    'firm' => ['open a company', '{who} opened {f:firm}, {a}. It was the first company in the city, and there was a small queue.', 'firms.php'],
    'warwon' => ['win a war', '{g:a} were the first gang to win a war. They won it from {g:b}.', 'gangwars.php'],
    'boss' => ['help bring down one of the Most Wanted', '{who} was there when the first face came off the posters.', 'wanted.php', 'bosses', 1],
    'fight100' => ['win 100 fights', '{who} won a hundred fights before anybody else had. The hospital sent a card.', 'usersonline.php', 'fights_won', 100],
    'relics' => ['bring up 25 relics from the tunnels', '{who} had brought up twenty-five old things from under the streets before the museum learned to say thank you.', 'under.php', 'relics', 25],
    'case' => ['name the right suspect in a case', '{who} looked at all the papers, put a finger on one name, and was right. It was the first case solved in the city.', 'cases.php', 'cases', 1],
    'race' => ['win a street race', '{who} won the first street race. There was no prize-giving. There was a great deal of leaving.', 'motors.php', 'races_won', 1],
    'club' => ['open a nightclub', '{who} opened {name}, the first nightclub in the city. The neighbours were told it was a tea room.', 'club.php'],
    'island' => ['own an island', '{who} bought an island and called it {name}. Nobody had owned one before.', 'island.php'],
    'wedding' => ['be married here', '{who} and {p:other} were married, the first in the city. Nobody objected, and somebody had brought a list of people who might.', 'marriage.php'],
    'legend' => ['hold one of the eight legends', '{who} was the first to hold one of the eight: {name}.', 'arms.php?tab=legends'],
    'level25' => ['reach level 25', '{who} was the first to reach level 25, and had to have the coats let out.', 'missions.php', 'level', 25],
    'crisis' => ['do most in a crisis', '{who} did more than anybody the first time the whole city was in trouble. They called it {name}.', 'crisis.php'],
    'friend' => ['bring a friend who stays', '{who} was the first to bring somebody here who stayed. They came on one ticket and argued about it.', 'invite.php'],
    'fugitive' => ['bring in a fugitive', '{who} was the first to bring somebody in for the Agency. They came quietly. They had been running for a week.', 'hunter.php', 'hunts', 1],
    'missions100' => ['finish 100 missions', '{who} had done a hundred missions while others were still reading the first.', 'missions.php', 'missions', 100],
    'streak30' => ['turn up 30 days running', '{who} came through the door thirty days running. The first to. The kettle was on.', 'daily.php', 'streak', 30],
    'crimes1000' => ['bring off 1,000 crimes', '{who} brought off a thousandth crime, and nobody else in the city could say so.', 'criminal.php', 'crimes', 1000],
    'story' => ['read the story to its end', '{who} got to the end of the story, the first to know how it comes out, and was asked not to say.', 'story.php', 'story', 10],
    'fourteen' => ['do something in all fourteen cities that cannot be done elsewhere', '{who} was the first to have been everywhere, and done the one thing there is to do in each.', 'landmark.php', 'landmarks', 14],
    'bout' => ['win a bout from the corner', '{who} had a fighter in the ring and a towel on one shoulder when the first bout was won.', 'corner.php', 'bouts', 1],
    'horse' => ['own the winner of a race', '{who} led in the first winner anybody here had owned.', 'track.php', 'horses_won', 1],
    'tourney' => ['win a card tournament', '{who} won the first tournament at the card rooms, with a hand that is still argued about.', 'cardroom.php', 'tourneys', 1],
    'well' => ['strike oil', '{who} struck oil. It was the first time it had happened here. It was in everything for a week.', 'firms.php', 'wells', 1],
    'unmask' => ['unmask a working name', '{who} said a name out loud, in front of everybody, and it was the right one. That had never been done.', 'nightwork.php', 'unmasked', 1],
    'work' => ['begin a great work that is finished', '{name}, in {c:city}, was the first great work the city finished. {who} began it.', 'works.php'],
    'level50' => ['reach level 50', '{who} was the first to reach level 50. Rooms went quiet.', 'missions.php', 'level', 50],
    'gym10000' => ['train 10,000 times', '{who} was the first to have trained ten thousand times. The bar is bent, and they have been asked not to straighten it.', 'gym.php', 'gym', 10000],
    'streak365' => ['turn up every day for a year', '{who} had not missed a day in a year. Nobody had done that. Somebody ought to have baked something.', 'daily.php', 'streak', 365],
    'family' => ['retire, and leave it to an heir', '{w:name} was the first to retire, at level {n:level}, and left it all to {who}.', 'family.php'],
    'level75' => ['reach level 75', '{who} was the first to reach level 75. There was some talk of a statue.', 'missions.php', 'level', 75],
    'level100' => ['reach level 100', '{who} was the first to reach level 100. The bells were rung, and nobody has owned up to it.', 'missions.php', 'level', 100],
    'crimes10000' => ['bring off 10,000 crimes', '{who} had ten thousand crimes behind them, more than any court could read out in a year.', 'criminal.php', 'crimes', 10000],
    'heists150' => ['pull off 150 heists', '{who} had done a hundred and fifty heists. There was not much left to steal that had not been stolen by them already.', 'heist.php', 'heists', 150],
    'streak1000' => ['turn up 1,000 days running', '{who} came in for the thousandth day running. The door knows the hand.', 'daily.php', 'streak', 1000],
    'level150' => ['reach level 150', '{who} was the first to reach level 150. The other numbers were not in use, and had to be dusted.', 'mastery.php', 'level', 150],
    'level200' => ['reach level 200', '{who} was the first to reach level 200. Children were lifted up to see.', 'mastery.php', 'level', 200],
    'score-' => ['', '{who} was the first ever to walk out of {place} with what everybody else had only heard of: {trophy}.', 'score.php'],
    'firm-' => ['', '{who} opened {f:firm}, {a}, the first of its kind in the city.', 'firms.php'],
],
'best' => [
    'job' => ['The biggest job', 'm', '{who} took {m:v} in one night, at {place}. That is the mark to beat.', '{who} took {m:v} in one night, at {place}. The mark had been {m:was}, set by {p:old} {stood} before.'],
    'votes' => ['Most votes for a Don', 'n', '{who} won {c:city} on {votes}. Nobody has had more.', '{who} won {c:city} on {votes}. Nobody has had more: {p:old} had {n:was}, {stood} before.'],
    'streak' => ['Longest run of days', 'n', '{who} has turned up {n:v} days running, longer than anybody.', '{who} has turned up {n:v} days running, and passed {p:old}, whose {n:was} had stood for {stood}.'],
    'level' => ['Highest level', 'n', '{who} stands at level {n:v}, higher than anybody has.', '{who} reached level {n:v}, higher than anybody has stood. {p:old} had held the top step for {stood}.'],
    'draw' => ['Biggest lottery win', 'm', '{who} won {m:v} on a lottery ticket. It has not been beaten.', '{who} won {m:v} on a lottery ticket. The most until then was {m:was}, won by {p:old}.'],
    'hunt' => ['Most hands on one of the Most Wanted', 'n', '{n:v} people went after {name}, in {c:city}. Never so many.', '{n:v} people went after {name}, in {c:city}. Never so many: the most had been {n:was}.'],
    'crisis' => ['Most people in a crisis', 'n', '{n:v} people turned out for {name}. Never so many.', '{n:v} people turned out for {name}. Never so many: the most had been {n:was}, {stood} before.'],
],
'blank' => [
    'all' => 'Nothing has been written here yet.', 'firsts' => 'Every first is still to be had.', 'hall' => 'Nobody has been elected to anything. The desks are empty and the lights are on.',
    'wars' => 'No war has been fought. It has been a good year for windows.', 'trouble' => 'Nothing has gone wrong on a scale that would interest a book.', 'jobs' => 'Nothing large is missing.',
    'records' => 'No mark has been set, so whatever you do will be one.', 'people' => 'Nobody has got off the train.',
],
];
