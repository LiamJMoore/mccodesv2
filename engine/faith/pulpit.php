<?php
declare(strict_types=1);

/**
 * What is said in and about a chapel (engine/mods/FaithChapels.php). faith_line('pulpit', key, seed, with) picks one of a key's lines, always the same for the same seed, and puts the {names} in:
 * {who} a preacher, {was} the one before, {chapel}, {foe} the other chapel, {city}, {faith}, {new} a faith that has just begun, {n} a number, {feast}, {day}.
 * It is told what happened, never that anybody asked for it. Under 190 letters with the names in, or the Wire cannot print it. Plain ASCII. Nothing in it is about any belief outside the game.
 */
return [
    /* what a chapel is called, by creed, and where it is */
    'name_owed' => ['The Counter on {street}', 'The Ledger Room, {street}', 'The Pay Window on {street}', 'The Receipt House, {street}'],
    'name_landlord' => ['The Meeting Room on {street}', 'The Back Room, {street}', 'The Tenants Hall on {street}', 'The Bucket and Ladder Room, {street}'],
    'name_waits' => ['The Waiting Room on {street}', 'The Platform, {street}', 'The Left Luggage on {street}', 'The Buffet Room, {street}'],
    'name_sums' => ['The Reading Room on {street}', 'The Copying Room, {street}', 'The Index on {street}', 'The Quiet Desk, {street}'],
    'name_tide' => ['The Boathouse on {street}', 'The Wash House, {street}', 'The Slipway on {street}', 'The Net Loft, {street}'],
    'name_lamp' => ['The Lamp Room on {street}', 'The Top Landing, {street}', 'The Window Seat on {street}', 'The Late House, {street}'],
    'street' => ['Tallow Street', 'Soap Row', 'Ferry Steps', 'Button Lane', 'Lower Nettle Street', 'Gasworks Road', 'Herring Yard', 'Mustard Street', 'Bobbin Alley', 'Old Tannery Road', 'Kettle Street', 'Anchor Row', 'Sixpenny Bridge', 'Turnkey Lane', 'Ropewalk End', 'Upper Coal Street', 'Lantern Hill'],

    /* open and shut */
    'opens' => ['{faith} have a room in {city} now: {chapel}. {who} is preaching, and has asked for quiet, chairs and a kettle.', '{who} has opened {chapel} for {faith} in {city}. It was a carpet shop until Tuesday and still says so.', '{chapel} has opened in {city}. {who} speaks there for {faith}, for as long as it takes and then a little longer.', '{faith} have taken a lease on a room in {city} and hung a sign: {chapel}. {who} speaks there, and the sign is nearly straight.', '{who} asked for chairs, and {city} brought chairs. {chapel} is open, for {faith}, and is one table short.', 'A light was seen in an empty shop in {city}. It was {who}, painting a name on the window: {chapel}. {faith} meet there now.'],
    'opens_none' => ['{faith} have a room in {city} now: {chapel}. So far they are taking turns to say nothing.', '{chapel} has opened in {city}, for {faith}. There is a pulpit, and everybody is being very polite about it.'],
    'shut_empty' => ['{chapel} in {city} has shut. The last of the flock put the chairs up and turned to see who would thank them.', '{chapel} in {city} is closed. There were more hooks than coats.'],
    'shut_over' => ['{chapel} in {city} has shut, there being nobody left to say what it was for.', 'They have taken the sign down at {chapel} in {city}. It is a carpet shop again.'],
    'shut_home' => ['{chapel} in {city} has shut, and the flock has gone back to {old}. Nobody can quite remember what it was about.', '{chapel} in {city} is closed. They walked back in to {old} on the same day, and sat down as if they had been to the shops.'],
    'shut_sent' => ['{chapel} in {city} has shut its doors. There is a note on them, and rain on the note.'],

    /* the pulpit */
    'rises' => ['{who} speaks at {chapel} in {city} from now on. Nobody else had stood up, and then everybody noticed that.', '{chapel} in {city} has a preacher: {who}, who had some notes ready.', '{who} has taken the pulpit at {chapel} in {city}, and has moved it a foot to the left.'],
    'fall_deaf' => ['{chapel} in {city} has asked {who} to stop. It was put to a vote, and the vote was the longest anybody had stayed awake there.', '{who} has preached at {chapel} in {city} for the last time. The back row were told, once they were up.'],
    'fall_strain' => ['{chapel} in {city} could not agree about anything except {who}, who has gone.', 'Half of {chapel} in {city} wanted one thing and half the other. {who} said both halves had a point, and has been replaced.'],
    'fall_shame' => ['The roof of {chapel} in {city} was to be mended out of the plate. {who} turns out to have a very good roof. The chapel wants another preacher.', '{who} of {chapel} in {city} has been asked where the plate went, and gave three answers. The chapel is looking for somebody with one.', 'Somebody has counted the plate at {chapel} in {city} and then counted {who}. The pulpit is empty.'],
    'fall_left' => ['{chapel} in {city} has an empty pulpit. {who} has moved on, and took the good pencil.'],
    'life_rises' => ['took the pulpit at {chapel}', 'began to preach at {chapel}'],
    'life_shame' => ['lost the pulpit at {chapel} over the plate', 'was asked about the plate at {chapel}, and left by the side door'],
    'life_falls' => ['was asked to stop preaching at {chapel}', 'gave up the pulpit at {chapel}, by request'],

    /* the plate. What is said of a purse is what the preacher says of it */
    'plate_poor' => ['The plate at {chapel} went to whoever was short this week. They were asked to sign for it, and did, in several names.', 'The plate at {chapel} was shared out among those who had least. Two of them put some back, for the look of it.', 'There was soup at {chapel}, and an envelope under some of the bowls.'],
    'plate_roof' => ['The plate at {chapel} went to a business round the corner that has had a bad month. It has put up a card about it, spelt nearly right.', 'The plate at {chapel} is keeping a shop open. The shop says it will remember this, and has written it down.'],
    'plate_owed' => ['The plate at {chapel} went where it is owed. Nobody saw it go, and that is thought to be a good sign.', 'The plate at {chapel} was counted, tied with string and left on the step. In the morning there was no string.'],
    'plate_purse' => ['The plate at {chapel} went on the roof, the preacher says.', 'The plate at {chapel} is for the roof again. It is a very thorough roof.'],
    'plate_feast' => ['The plate at {chapel} is being kept for the feast. The tin has a lock on it and a list of who has asked.', 'What was on the plate at {chapel} went into the jar for the feast. There has been a discussion about jelly.'],
    'plate_hall' => ['The plate at {chapel} is being saved for a poster. The preacher has been practising a smile.', 'What was on the plate at {chapel} is put by for the good of the city, which the preacher expects to be asked about.'],

    /* sermons: one key for each of MCC_CHAPEL_THEMES */
    'sermon_rent' => ['{who} spoke about the rent at {chapel}, and went up a little at the end.', 'The sermon at {chapel} was about paying on time. {who} finished late.', '{who} told {chapel} that rent is only gratitude with a date on it.'],
    'sermon_roof' => ['{who} spoke about the roof at {chapel}. The roof joined in.', 'At {chapel} they heard about the roof, who ought to mend it, and who had a ladder.', '{who} told {chapel} that a leak is a question somebody upstairs is asking.'],
    'sermon_train' => ['{who} told {chapel} that the train is only late if you were told a time.', 'The sermon at {chapel} was about luggage: how much of it, and why.', '{who} spoke at {chapel} about the train until most of them had missed the last one.'],
    'sermon_neighbours' => ['{who} told {chapel} to be good to the neighbours, and looked at two people in particular.', 'At {chapel} the sermon was about sugar, and bringing the cup back.', '{who} spoke at {chapel} about the people next door. The people next door knocked on the wall.'],
    'sermon_hall' => ['{who} had a few words at {chapel} about City Hall. They were words the Hall has asked people not to use.', 'The sermon at {chapel} was about forms, and who reads them.', '{who} asked {chapel} who runs this city. Several hands went up.'],
    'sermon_plate' => ['{who} spoke about the plate at {chapel}, slowly, while it went round.', 'The sermon at {chapel} was on generosity, with examples, and the examples were sitting there.', '{who} told {chapel} that buttons are noticed.'],
    'sermon_patience' => ['{who} preached patience at {chapel} for an hour and ten minutes.', 'At {chapel} they were told to wait and see. They have been seeing for some time.', '{who} told {chapel} that everything comes round, and that some of it is on the wrong bus.'],
    'sermon_foe' => ['{who} told {chapel} that they would not be naming anybody, and then spelt it.', 'The sermon at {chapel} was about people who are wrong, and where they meet, and on which evenings.', '{who} asked {chapel} to think kindly of others, starting next week.'],
    'sermon_sums' => ['{who} read out some figures at {chapel}. Nobody could say afterwards what of.', 'The sermon at {chapel} was that somebody is keeping count. Several people counted.', '{who} told {chapel} that it all adds up, and did not say to what.'],
    'sermon_river' => ['{who} spoke at {chapel} about the river, and what it brings back. A man at the back asked about his bicycle.', 'At {chapel} they were told not to own a carpet.', '{who} told {chapel} that everything goes out and comes in again, and left the door open to show them.'],
    'sermon_lamp' => ['{who} told {chapel} about the light upstairs, and asked them to turn that one off.', 'The sermon at {chapel} was about a lit window. Half of them walked home the long way to look.', '{who} said at {chapel} that somebody is always up. A nurse said yes, and that it was her.'],
    'sermon_kettle' => ['{who} kept it short at {chapel}, and put the kettle on. It is being called the best one yet.', 'There was hardly a sermon at {chapel}. There was cake.', '{who} told {chapel} that most things look better after something hot, and proved it.'],

    /* feasts */
    'feast_owed' => ['the Feast of the Paid Bill', 'Settling Night', 'the Feast of Small Change', 'Quarter Day Supper'],
    'feast_landlord' => ['the Night of the Mended Roof', 'Ladder Night', 'the Feast of the Second Floor', 'the Bucket Supper'],
    'feast_waits' => ['the Feast of the Late Arrival', 'Packed Lunch Night', 'the Supper on the Platform', 'Hat and Coat Night'],
    'feast_sums' => ['the Reading Aloud', 'the Feast of the Clean Page', 'Carried Forward Night', 'the Supper of the Long List'],
    'feast_tide' => ['High Water Night', 'the Feast of Things Found', 'Open Door Night', 'the Supper on the Slipway'],
    'feast_lamp' => ['the Night of the Lit Window', 'the Late Supper', 'the Feast of the Top Stair', 'Candle Ends'],
    'feasts' => ['{chapel} in {city} kept {feast}. There was singing, then there was soup, then there was more singing.', 'It was {feast} at {chapel} in {city}. Everybody was given a paper hat and nobody was told why.', '{chapel} in {city} held {feast}, and the street held its ears until the pudding came out.', 'They kept {feast} at {chapel} in {city}. The chairs have been counted since, and there is one more than before.'],

    /* splits */
    'splits' => ['{n} people have walked out of {chapel} in {city} behind {who}. They are {new} now, and have taken a room, a kettle and some of the hymn books.', '{who} stood up in the middle of the sermon at {chapel} in {city} and did not sit down again. {n} followed. They call themselves {new}.', 'There was a disagreement at {chapel} in {city} about a comma. {who} and {n} more have left over it and are calling themselves {new}.'],
    'life_splits' => ['walked out of {chapel} and began {new}', 'stood up at {chapel}, disagreed, and began {new}'],
    'sect' => ['New', 'Strict', 'Quiet', 'Second', 'Upper', 'Lower', 'Early', 'Late', 'Plain', 'Real', 'Left-Hand', 'Other'],
    'sect_owed' => ['Rent Book', 'Payers', 'Receipts', 'Counter'],
    'sect_landlord' => ['Tenants', 'Ladder', 'Lodgers', 'Stairwell'],
    'sect_waits' => ['Platform', 'Passengers', 'Timetable', 'Luggage'],
    'sect_sums' => ['Clerks', 'Ledger', 'Index', 'Footnotes'],
    'sect_tide' => ['Bathers', 'High Water', 'Ferrymen', 'Slipway'],
    'sect_lamp' => ['Lamplighters', 'Window', 'Top Stair', 'Wick'],
    'twist_owed' => ['Everything is owed, but not on a Tuesday.', 'He is owed everything, and would rather have it in small notes.', 'It is all owed, and the others have been paying the wrong man.'],
    'twist_landlord' => ['He is a landlord, and not even a good one.', 'There is a landlord. We have seen the lease, and there is a clause.', 'Never mind the landlord. Whose ladder is it?'],
    'twist_waits' => ['Somebody better is coming, and it is the other platform.', 'The train has been. We were in the buffet.', 'Somebody is coming. We have done the timetable, and theirs is out of date.'],
    'twist_sums' => ['It is being written down, and they have spelt it wrong.', 'Somebody is counting, and starts again whenever we talk.', 'It is all in the book. It is the footnotes that matter.'],
    'twist_tide' => ['It all comes back, and some of it is not ours.', 'The river brings it in. Nobody said to which bank.', 'Leave the door open. No, wider than that.'],
    'twist_lamp' => ['The light is on upstairs, and it is the left-hand window.', 'Somebody is in, and is pretending not to be.', 'We have all seen the light. They were looking at the reflection.'],

    /* feuds: why, what happens in the meantime, and how it ends. Nobody is hurt in any of it */
    'why_hymns' => ['over which of the two sings louder', 'over a hymn that both of them say is theirs'],
    'why_bench' => ['over a bench that went from one to the other in the night', 'over eleven chairs and a bench'],
    'why_window' => ['over a window, and which side it was open from', 'over whose window looks into whose'],
    'why_hours' => ['over both of them ringing the bell at seven', 'over who has the street on a rest day'],
    'why_split' => ['over who walked out on whom', 'over the hymn books that left with the others'],
    'why_words' => ['over something one of the two preachers said about the other, in a sermon, twice', 'over a word that was used, and then explained, which was worse'],
    'feud' => ['{chapel} and {foe} in {city} are not speaking, {why}. They are singing at each other instead.', 'There is trouble in {city} between {chapel} and {foe}, {why}. The police have been asked to bring earplugs.', '{chapel} has fallen out with {foe} in {city}, {why}. Neighbours of both are staying with relations.'],
    'score_hymns' => ['{chapel} opened all its windows and sang for three hours. {foe} could not hear itself disagree.', '{chapel} has borrowed a trombone. {foe} has asked for the name of the lender.', '{chapel} got through nine verses while {foe} was still finding the page.'],
    'score_bench' => ['A bench that belonged to {foe} is in the front row at {chapel}. It has been painted, on one side.', '{foe} has come in to find its chairs facing the wall. {chapel} was at home all evening, and has said so without being asked.', '{chapel} has all its own benches back, and one that nobody has seen before.'],
    'score_window' => ['Somebody has cleaned the windows of {foe}, from the outside, with jam. {chapel} is sorry to hear it.', '{chapel} has put a lamp in the window opposite {foe} and forgotten it there for the night.', '{foe} has put up a curtain. {chapel} is counting that as a win.'],
    'score_hours' => ['{chapel} rang the bell at half past six. {foe} rang it at seven to an empty street.', '{chapel} has booked the street until spring. {foe} has a letter from the Hall that says so too, about autumn.'],
    'score_split' => ['Two people who had left {chapel} came back for their umbrellas and stayed for the sermon. {foe} has their umbrellas too.', '{chapel} has printed a list of who was right. {foe} is not on it.'],
    'score_words' => ['The preacher at {chapel} did a voice. Everybody knew whose. {foe} is writing a letter.', '{chapel} had the better of it today: a sermon in rhyme, and {foe} rhymes with rather a lot.'],
    'feud_ends' => ['{chapel} and {foe} in {city} have stopped. {chapel} says it won, and {n} from the other side have come in to see what the noise was.', 'It is quiet in {city} again. {chapel} had the better of {foe}, who say they were not playing. {n} of theirs have changed seats.'],
    'feud_ends_none' => ['{chapel} and {foe} in {city} have stopped. {chapel} says it won. {foe} says it did not know anybody was counting.', 'It is quiet in {city} again. {chapel} had the better of {foe}, by a bench and two verses.'],
    'feud_off' => ['The trouble between {chapel} and {foe} in {city} is over, one of the two not being there any more.'],

    /* a preacher at City Hall */
    'stands' => ['{who}, who preaches at {chapel}, wants to be Don of {city}. The flock were told first, and then told again.', '{who} of {chapel} is standing for Don of {city}. The poster has been up since the second hymn.'],
    'pledge_owed' => ['Pay what you owe, and I will see that somebody writes it down.', 'A receipt for everybody.', 'I have never been behind with anything. Ask anybody behind me.'],
    'pledge_landlord' => ['I have a ladder. I will use it.', 'A roof on every house and a landlord under it.', 'Hot water by winter, or I will come round and boil it.'],
    'pledge_waits' => ['It will not be long now. Until then, benches.', 'I will keep the seat warm for somebody better.', 'Everything will be on time, once we agree what time.'],
    'pledge_sums' => ['I have read the accounts. I would like to read them to you.', 'Every figure, in public, in a clear voice.', 'I have counted, and you are one short.'],
    'pledge_tide' => ['What went out will come in. I will leave the door open.', 'I promise nothing I cannot float.', 'Drains first, and then the rest of it.'],
    'pledge_lamp' => ['There will be a light on at the Hall, and somebody under it.', 'A lamp on every corner, and one on me.', 'I am up at night anyway.'],
];
