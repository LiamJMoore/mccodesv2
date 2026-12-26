<?php
/**
 * LMCodes: what the paper says when something comes over a city that nobody in it did (engine/mods/Acts.php; engine/acts/paper.php puts it together). For each kind and each of its stages
 * a headline (h), the news (a) and a remark (b), and the same for when it is over (_end). `act`, `act_luck`, `act_on` and `act_end` are for any kind, and are printed when a kind has no fresh
 * words left; they have the last sentence (c) and what there is to watch (w) for all of them. `act_count` and `act_cost` are the figures, and `act_judge` is what is made of the Don.
 *
 * {city} is always there. {it} is "the fire" or "the good year". A figure that is nothing is not a fact, and a line that asks for it is passed over. The offices, the forms and the queues are the
 * joke here, and nobody who lost anything is. Plain ASCII, escaped when printed.
 */
return [
    // ---- any kind: a trouble begins, a stroke of luck begins, how it goes on, and it is over
    'act' => [
        'h' => ['Trouble comes to {city}', '{city} has its hands full', 'A bad day in {city}', 'All eyes on {city}', '{city} asks for help', 'What has happened in {city}'],
        'a' => ['{city} woke up to {it}, and will not be doing much else for some days.', 'The news today is {city}, and the news in {city} is {it}.', 'Everything else on this page can wait, because {city} has {it} to deal with.', 'Nobody in {city} did anything to bring it on. All the same, {it} is theirs now.', 'There is one subject in {city} today, and it is {it}.'],
        'b' => ['The Hall has a plan for such a day. It is in a drawer, and the drawer has been sent for.', 'There is a form for this. There turned out to be nine of them.', 'The first official statement asked for calm. The second asked who had written the first.', 'A desk has been put out in front of the Hall, and a queue has formed at it to find out what it is for.', 'The neighbours have been told, and are looking up what they said the last time.', 'An emergency committee has been formed, and has gone out to look for a room.'],
        'c' => ['There is work there for anybody with two hands, and it is paid.', 'We shall have somebody there until it is over.', 'The trains are running to {city}, and there are seats on them.', 'More tomorrow, when more is known.', 'If you have a spare blanket, {city} has a use for it.', 'The rest of the city page has been held over.', 'Nobody was available to say how long. That is usually the answer.', 'We will count it when it has stopped.'],
        'w' => ['What will the Don do first, and what will be done without waiting?', 'Which of the neighbours sends help, and which sends regards?', 'Who turns up in {city} with a spade, and who with a price list?', 'Will the Hall open its purse, and how wide?', 'How much of {city} is still standing in the way of it?', 'Who is going to remember, afterwards, who came?'],
    ],
    'act_luck' => [
        'h' => ['Good news from {city}', '{city} cannot believe its luck', 'Something nice happens in {city}', 'Look at {city}', '{city} is in luck', 'For once, {city} is smiling'],
        'a' => ['It does not happen often, so we print it large: {city} has {it}.', 'The talk today is of {city}, and the talk in {city} is of {it}.', '{city} has done nothing to deserve {it}, and is not going to argue.', 'Everything else on this page can wait, because {city} has {it} to show for itself.', 'There is one subject in {city} today, and for once it is a good one: {it}.'],
        'b' => ['The Hall had plans for a disaster, and has been left holding them.', 'There is no form for good luck. One is being drafted.', 'The Hall has let it be known that it was behind it all along.', 'A committee has been formed to find out who is responsible, so that they may be thanked, or taxed.', 'The neighbours have sent their congratulations, unsigned.', 'Officials have warned against enjoying it too soon.'],
        'c' => ['Anybody who can carry something will be paid to carry it.', 'We shall have somebody there until it is over. There were volunteers.', 'The trains to {city} are running, and they are full.', 'It will not last, says everybody who said it would not come.', 'There will be more, unless our reporter has stopped reporting.', 'The bad news is on the other pages, where it always is.', 'We looked for the catch and will go on looking.', 'Nobody was asked for a deposit.'],
        'w' => ['Who does well out of it, and who only hears about it?', 'How long before somebody puts a fence round it?', 'Will the Don manage not to get in its way?', 'Who has bought a ticket to {city}, and only one way?', 'What will be left of it when the bill comes?', 'Which of the neighbours can bear to say well done?'],
    ],
    'act_on' => [
        'h' => ['{city}: how it stands', 'Still {it}, still {city}', 'The latest from {city}', '{city} carries on', 'Another day of it in {city}', 'Word from {city}'],
        'a' => ['{city} is still in the middle of {it}.', 'It is not over in {city}, where {it} has the city to itself.', 'Our reporter in {city} writes that {it} goes on, and that so do the meetings about it.', 'There is still nothing in {city} that is bigger than {it}.', 'Those who hoped that {it} would be gone from {city} by now have been asked to hope a little longer.'],
        'b' => ['The Hall has put up a map with pins in it. The pins have been moved, and so has the map.', 'The queue at the desk in front of the Hall now has a queue of its own, for enquiries.', 'A second committee has been formed to find the first.', 'The leaflet about it has been printed. It is about something else.', 'The clerks at the Hall have learned each other\'s names, which is the kind of thing that happens in an emergency.', 'An official count was announced and then counted again, by somebody else, in pen.'],
        'c' => ['It is not over.', 'There is still work there for anybody who turns up.', 'We go on counting.', 'Our reporter has asked for dry socks, and has filled in the form.', 'The trains are still running to {city}.', 'There will be more of this tomorrow.', 'The rest is being written down as it happens.', 'Those are the figures, until the next ones.'],
        'w' => ['Is the worst of it past, or only the first of it?', 'Is there enough in the relief fund, and who is looking after the key?', 'Who has been seen there two days running?', 'Is the Don up to it? The city is making up its mind.', 'Which of the neighbours has gone quiet?', 'What will {city} look like when it is over?'],
    ],
    'act_end' => [
        'h' => ['It is over in {city}', '{city} adds it up', '{city}, afterwards', 'The end of it, in {city}', '{city} sweeps the step', 'What it came to in {city}'],
        'a' => ['{it} is over in {city}, and the adding up has begun.', '{city} has seen the end of {it}.', 'What there was of {it} in {city} is done, and here is what it came to.', 'It can be said without crossing anything: {city} is through with {it}.', '{it} has left {city}, and has left it a certain amount of paper.'],
        'b' => ['The Hall has announced that lessons will be learned, and has not said by whom.', 'An inquiry has been opened. It is expected to outlive several of those who asked for it.', 'The desk in front of the Hall has been taken in. The queue has been told, and is thinking about it.', 'The emergency committee has voted to go on meeting, in case.', 'All forms must be handed in by Friday. It has not been said which Friday.', 'The plan for such a day has been put back in its drawer, unopened, and in excellent condition.'],
        'c' => ['The pins are out of the map.', '{city} has gone back to its ordinary troubles, and seems glad to see them.', 'That is the account of it, and the sums have been checked twice.', 'The trams are on time again, which is to say that they are late.', 'We have called our reporter home.', 'Somebody has swept the steps of the Hall.', 'The rest of the page is ordinary news. Readers will be relieved.', 'Those who came to help may go home. Those who came for something else already have.'],
        'w' => ['Will the city remember this when it next votes?', 'Who is owed a favour in {city} now, and who thinks that they are?', 'Has anybody mended the thing that was wrong before?', 'What will the neighbours be asked to explain?', 'Will the plan be read before the next time?', 'Who has come out of this larger than they went in?'],
    ],

    // ---- fire
    'act_fire_smoke' => [
        'h' => ['Fire in {city}', '{city} smells smoke', 'Smoke over {city}'],
        'a' => ['There is a fire in {city}, and it does not look like one that will stop where it started.', 'Smoke was seen over {city}, and under the smoke was a fire.', 'A fire has started in {city}. It is in one block, and the next one is watching it closely.'],
        'b' => ['The brigade was called, and asked for the address, the postal district and a daytime telephone number.', 'The hydrants are where the plan says they are. The plan is where the fire is.', 'The Hall smelled it at once, and opened a window.'],
    ],
    'act_fire_burning' => [
        'h' => ['{city} is burning', 'The fire in {city} spreads', 'Block by block, {city} burns'],
        'a' => ['{city} is on fire, and the fire is not asking anybody which block comes next.', 'The fire in {city} has got away from those who were putting it out.', 'You can read this page by the light of {city}. The fire there has not been stopped.'],
        'b' => ['People are standing in lines and passing buckets. The lines are straighter than anything the Hall has ever organised.', 'The wind has been asked for a statement by three departments.', 'The insurance offices have closed early, out of respect.'],
    ],
    'act_fire_ashes' => [
        'h' => ['The fire in {city} is out', 'Ashes in {city}', '{city} counts what is left'],
        'a' => ['The fire in {city} is out. The streets are grey, and people are going through them with their sleeves over their mouths.', 'It has stopped burning in {city}. What comes now is slower.', 'There are no more flames in {city}. There is a good deal of everything else.'],
        'b' => ['Everybody who lost a door has been asked to call at an office, and to bring proof of the door.', 'The Hall is looking for the cause of it, and has begun with other people\'s chimneys.', 'Tea is being given out from a cart. It was not in the plan, and it is the part that works.'],
    ],
    'act_fire_building' => [
        'h' => ['{city} is putting itself back', 'Hammers in {city}', 'After the fire, the scaffolding'],
        'a' => ['{city} is building where it burned.', 'There is scaffolding up in {city}, and the smell is of cut wood instead of the other thing.', 'After the fire comes the hammering, and {city} can be heard from the train.'],
        'b' => ['Planning permission for what was there before takes six weeks. People have started without it, and an official has come to admire the walls.', 'Every new door is to be a standard width. A committee is finding out what that is.', 'The Hall has ordered bricks. It has ordered them to be delivered to the Hall.'],
    ],
    'act_fire_end' => [
        'h' => ['The fire in {city}: the account', '{city} after the fire', 'The last of the fire in {city}'],
        'a' => ['The fire in {city} is a matter for the books now, and these are the books.', '{city} has seen the last of its fire.', 'The great fire of {city} is over, and is already being called that by people who sell postcards.'],
        'b' => ['A plaque is planned. Its wording is with a subcommittee.', 'The brigade has asked for a second ladder, and has been thanked for the first one.'],
    ],
    // ---- earthquake
    'act_quake_shaking' => [
        'h' => ['Earthquake in {city}', 'The ground moves under {city}', 'One minute in {city}'],
        'a' => ['The ground moved under {city}. It took a minute, and the city will be a good while longer over it.', 'There has been an earthquake in {city}.', 'Every clock in {city} has stopped at the same time, which had never been managed before. It was an earthquake.'],
        'b' => ['The Hall said that the building had been designed for it, from the street in front of the building.', 'The office for earthquakes has two people in it. Both were at lunch, and it is thought that this is why they are well.', 'People have been advised to stand in a doorway. There is some disagreement about which are still doorways.'],
    ],
    'act_quake_digging' => [
        'h' => ['{city} digs', 'Lamps and spades in {city}', 'They are still digging in {city}'],
        'a' => ['{city} is digging, by lamp when it has to.', 'In {city} they are moving stones by hand, and stopping every few minutes to listen.', 'Everybody in {city} who has a spade is using it, and so is everybody next to them.'],
        'b' => ['Several officials have come to be seen with a shovel. They were given one, and shown which end.', 'A form for reporting missing walls has been withdrawn after questions.', 'Nobody has asked to see anybody\'s permit. It has been remarked on.'],
    ],
    'act_quake_propping' => [
        'h' => ['Props and beams in {city}', '{city} leans, and is held up', 'Chalk crosses in {city}'],
        'a' => ['{city} is standing on props. There is a beam against every second wall, and a chalk mark that says how long it may stay.', 'What is left standing in {city} is being asked to stay so, with the help of timber.', 'The digging in {city} has turned to propping. Everything that leans has been given something to lean on.'],
        'b' => ['An inspector is marking the walls that are safe. The inspector does it from across the road.', 'The Hall has published a list of streets to be avoided. It has the Hall\'s own street on it, in very small print.', 'A regulation about falling masonry has been brought in, and has been read out to some.'],
    ],
    'act_quake_building' => [
        'h' => ['{city} goes up again', 'Straight walls for {city}', '{city} rebuilds'],
        'a' => ['{city} is building again, and this time with a spirit level.', 'They have started on new walls in {city}.', 'The props are coming out in {city}, one at a time, with everybody watching.'],
        'b' => ['New rules say how strong a wall has to be. The old rules said it as well, and were kept in the cellar of a building that is not there.', 'Three architects have come forward to say that they said so.', 'The mortar has to dry for two days. It is the only thing in {city} that has been allowed to sit down.'],
    ],
    'act_quake_end' => [
        'h' => ['{city} stands still', 'The earthquake in {city}: the account', 'The ground in {city} holds'],
        'a' => ['The ground under {city} has kept still, and people have begun to put cups on shelves again.', 'The earthquake in {city} is over, the small ones after it included.', '{city} is done with its earthquake, and these are the figures.'],
        'b' => ['The clocks have been set going again. They agree with one another less than they did.', 'The office for earthquakes has asked for a third person, and for a table to get under.'],
    ],
    // ---- storm
    'act_storm_warning' => [
        'h' => ['Storm on its way to {city}', '{city} boards up', 'Six hours for {city}'],
        'a' => ['A great storm is on its way to {city}, and there are some hours left to find the hammer.', 'The glass is falling in {city}, and planks are going up in price.', '{city} has been told to expect a storm, and for once the forecast has been believed.'],
        'b' => ['The Hall has given out sandbags. The sand is to follow.', 'Residents have been told to tie down anything loose. A number of councillors are said to be uneasy.', 'The weather office has asked it to be noted that it said so first.'],
    ],
    'act_storm_blowing' => [
        'h' => ['The storm is over {city}', 'Roofs off in {city}', '{city} holds on to its hat'],
        'a' => ['The storm has reached {city}, and is trying all the doors.', 'It is blowing in {city} as nobody there has heard it blow.', 'There is a storm over {city}, and there are tiles in the air.'],
        'b' => ['The flag on the Hall is flying at half mast. The other half of the mast is in the next street.', 'The weather office can no longer be reached, and neither can its roof.', 'Everybody has been told to stay indoors by a man with a loudspeaker, who was outdoors.'],
    ],
    'act_storm_after' => [
        'h' => ['The morning after in {city}', '{city} opens its shutters', 'Quiet over {city}, and no lamps'],
        'a' => ['The wind has dropped in {city}. People have come out to see what is where.', 'It is quiet in {city} this side of the storm, and it is dark, because the lamp oil has run low.', 'The storm has gone through {city} and out at the other end.'],
        'b' => ['Roofs may be collected from the park on presentation of a chimney.', 'The Hall has found its flag, and is looking for its weathercock and its accounts for last year.', 'Lost property has asked for a larger field.'],
    ],
    'act_storm_building' => [
        'h' => ['New tiles for {city}', '{city} mends its roofs', 'Ladders all over {city}'],
        'a' => ['There is a ladder against every other house in {city}.', '{city} is putting its roofs back, and nailing them this time.', 'After the storm the ladders: {city} is mending what can be mended from above.'],
        'b' => ['The price of a nail has been looked into, and has been found to be the price of a nail.', 'Applications for a new roof have to be made in writing, on dry paper, which is being handed out at the end of the queue.', 'A resolution against wind has been passed without a vote against.'],
    ],
    'act_storm_end' => [
        'h' => ['{city} after the storm', 'The storm in {city}: the account', 'Dry again in {city}'],
        'a' => ['The storm is behind {city}, and so is most of the hammering.', '{city} has come to the end of its storm, and to the bill.', 'The great storm of {city} is over, and people have stopped looking up.'],
        'b' => ['The weather office has been given a medal, and has predicted that it will rain on the ceremony.', 'Two weathercocks have been handed in that nobody admits to.'],
    ],
    // ---- heat
    'act_heat_hot' => [
        'h' => ['{city} is melting', 'Too hot in {city}', 'No shade left in {city}'],
        'a' => ['There is a heatwave in {city}, and people are walking on whichever side of the street the shade is.', 'It is hot in {city}, and it is not going to be less so tomorrow.', 'The tar is soft in {city}, and so are most of the arguments. The heat has come to stay.'],
        'b' => ['Officials may take their jackets off, says a circular of eleven pages. It has been much used as a fan.', 'The Hall has opened its windows. The windows had been painted shut, so it has opened a tender.', 'Residents have been told to drink water and to save water. A further leaflet will explain.'],
    ],
    'act_heat_dry' => [
        'h' => ['The pumps are dry in {city}', '{city} queues for water', 'Not a drop in {city}'],
        'a' => ['The pumps in {city} have run dry, and people are queueing with buckets at the ones that have not been told.', 'There is not enough water in {city}. The heat has had it.', 'You can hear the pumps in {city} from a long way off. That is because there is nothing in them.'],
        'b' => ['The water office has asked everybody to be patient, and has been asked what is in its glass.', 'Ice is being sold by the piece, to those who can get it home.', 'The fountain in front of the Hall has been turned off, after a discussion that took the fountain\'s side.'],
    ],
    'act_heat_rain' => [
        'h' => ['It rains in {city}', '{city} stands in the rain', 'The heat breaks over {city}'],
        'a' => ['It is raining in {city}, and nobody has gone indoors.', 'The heat has broken over {city}. The first to notice were the hats.', 'After all that, {city} has rain, and people are standing in it on purpose.'],
        'b' => ['The Hall has taken in its awnings and the credit.', 'An order against the use of water has been lifted by the gutter.', 'Umbrellas have been seen, held upside down.'],
    ],
    'act_heat_end' => [
        'h' => ['{city} has cooled down', 'The heat in {city}: the account', 'Jackets on again in {city}'],
        'a' => ['The heatwave in {city} is over, and people are speaking to their neighbours again.', '{city} can touch its own railings. The heat has gone.', 'The heat has let go of {city}, and this is what it cost.'],
        'b' => ['The circular about jackets has been withdrawn, by a longer one.', 'The water office has published its figures, which are fluid.'],
    ],
    // ---- cold
    'act_cold_frost' => [
        'h' => ['The river freezes at {city}', 'Hard frost in {city}', '{city} is turning white'],
        'a' => ['It has begun to freeze in {city}, and it means it.', 'There is ice on the river at {city}, and the coal is on the other side of it.', 'A hard winter has come to {city}. The puddles went first.'],
        'b' => ['The Hall has issued gloves to its clerks, who can no longer hold the stamps.', 'Grit has been laid in front of all public buildings that have a front.', 'The office for heating is closed because of the cold.'],
    ],
    'act_cold_deep' => [
        'h' => ['Nothing moves in {city}', '{city} is frozen shut', 'No coal in {city}'],
        'a' => ['Nothing is moving in {city}. The trams have frozen to the rails and the pipes have frozen to the walls.', '{city} is burning its coal by the shovel and counting the shovels.', 'It is the kind of cold in {city} that makes people talk quietly. There is too little coal, and those who have some are being asked about it.'],
        'b' => ['The statue in front of the Hall has icicles, and has been fenced off from the public, for the public.', 'The Hall has set up warm rooms, and a cold corridor to wait in.', 'Meetings at the Hall are held standing up. They have never been so short.'],
    ],
    'act_cold_thaw' => [
        'h' => ['{city} thaws', 'It drips in {city}', 'The ice goes out at {city}'],
        'a' => ['It is dripping in {city}, from everything.', 'The ice has gone out of the river at {city}, with a noise like furniture.', 'The thaw has come to {city}, and with it all the pipes that had been waiting to be found out.'],
        'b' => ['The plumbers of {city} have been given the keys to the city, and have asked for the keys to its cellars.', 'The Hall has lifted its ban on icicles. They had come down by themselves.', 'A tram has moved. It was cheered.'],
    ],
    'act_cold_end' => [
        'h' => ['{city} takes its scarf off', 'The winter in {city}: the account', 'The cold has left {city}'],
        'a' => ['The hard winter in {city} is over, and somebody has seen a crocus, or a sweet paper.', '{city} has put its coat on a hook. The cold has gone.', 'The cold has left {city}, and has left the bill.'],
        'b' => ['The gloves that went to the clerks have to be handed back in pairs.', 'The coal has come, and there is a great deal of it now that it is not wanted.'],
    ],
    // ---- harvest
    'act_harvest_thin' => [
        'h' => ['Thin loaves in {city}', 'The harvest fails at {city}', 'Bread is dearer in {city}'],
        'a' => ['The harvest round {city} has come in, and it did not need the big cart.', 'A loaf in {city} costs more than it did, and there is less of it to hold.', 'It has been a bad harvest at {city}. You can see it in the bread, and nearly through it.'],
        'b' => ['The Hall has fixed the weight of a loaf. The bakers have fixed the size of the hole in it.', 'An official has been sent to count the grain, and has come back with a round figure.', 'The council has given up biscuits at meetings, as an example. The minutes have grown sharper.'],
    ],
    'act_harvest_hungry' => [
        'h' => ['{city} queues for bread', 'No bread in {city} by noon', 'The bread queue in {city}'],
        'a' => ['There is a queue for bread in {city}, and it starts before the baker does.', '{city} is short of bread, and has stopped pretending otherwise.', 'The shelves are bare in {city} by the middle of the morning.'],
        'b' => ['Ration cards have been printed. There is a queue for those too, and people have asked which is the shorter.', 'The neighbours have bread. It is being discussed in the tone in which one discusses somebody else\'s piano.', 'A recipe has been put out by the Hall. It begins with bread.'],
    ],
    'act_harvest_carts' => [
        'h' => ['Carts on the road to {city}', 'The bread is coming to {city}', 'Grain for {city}'],
        'a' => ['There are carts on the road to {city}, and there is flour on them.', 'The carts have come to {city}. People went out to meet them, and walked back beside them.', '{city} can smell baking.'],
        'b' => ['Every sack has been weighed, stamped and weighed again, and is now slightly lighter.', 'The drivers have been asked for their papers, and have asked for their breakfast.', 'The Hall sent a band. The carts were let through first, on the advice of the band.'],
    ],
    'act_harvest_end' => [
        'h' => ['{city} has bread again', 'The bad harvest at {city}: the account', 'Crusts are being left in {city}'],
        'a' => ['There is bread in {city}, and nobody is standing outside for it.', 'The bad harvest at {city} is behind it, and the price of a loaf can be said out loud.', '{city} has got through to the next loaf, and here is what it took.'],
        'b' => ['There are ration cards left over. They are being kept, in alphabetical order.', 'The biscuits are back at the council table, and the minutes are longer again.'],
    ],
    // ---- gold
    'act_gold_word' => [
        'h' => ['Gold at {city}', 'Somebody finds gold in {city}', 'They say there is gold at {city}'],
        'a' => ['There is gold at {city}. Somebody found some, told one person, and that was that.', 'Gold has been found at {city}, by somebody who was looking for something else.', 'They have found gold at {city}, and the price of a shovel there has not been the same since.'],
        'b' => ['The Hall has issued a form for claims. It asks for the depth, in figures and in words.', 'The one who found it is said to have asked for a little peace and quiet, and was seen buying a hat.', 'The bank has sent a man with a small pair of scales and a large bag.'],
    ],
    'act_gold_rush' => [
        'h' => ['The rush to {city}', 'Everybody is digging in {city}', 'No beds left in {city}'],
        'a' => ['Everybody has gone to {city}, and is digging.', 'The trains to {city} are full of people with shovels who say that they are visiting an aunt.', 'There is a rush on at {city}. There are holes where there were flower beds, and people asleep in some of them.'],
        'b' => ['Beds are let by the half night. The other half is let to somebody else.', 'The best business in town is said to be a barrow that sells shovels, sandwiches and directions.', 'The clerk for claims has staked one, on the desk.'],
    ],
    'act_gold_dregs' => [
        'h' => ['The last of the gold at {city}', 'Deeper holes, smaller finds in {city}', '{city} scrapes the pan'],
        'a' => ['The gold at {city} is running out, and the holes are getting deeper.', 'They are washing the same gravel for the third time in {city}.', 'It is mostly mud now, at {city}, with here and there a shout.'],
        'b' => ['Shovels can be had second hand, and with the reason thrown in.', 'The Hall has asked those who are leaving to fill in the hole, or at least the form.', 'The bank\'s man has put his scales away and is pricing the hotel.'],
    ],
    'act_gold_end' => [
        'h' => ['The gold at {city} is gone', 'The rush is over in {city}', '{city} fills in the holes'],
        'a' => ['The gold rush at {city} is over. The shops did best, as they do.', 'There is no more gold at {city}, or nobody who will bend down for it.', '{city} has been dug over, and is being raked.'],
        'b' => ['The largest nugget is to go in a glass case at the Hall, as soon as the Hall can remember who has it.', 'A hole has been kept open for visitors. It is a good hole, and there is a rail.'],
    ],
    // ---- comet
    'act_comet_seen' => [
        'h' => ['A smudge over {city}', 'Something in the sky over {city}', '{city} looks up'],
        'a' => ['There is a comet over {city}. At present it is a smudge, and has to be pointed at.', 'Somebody in {city} has cleaned a window and found that it was not the window. It is a comet.', 'A comet has been seen from {city}, by an astronomer, a night porter and a dog.'],
        'b' => ['The Hall has stated that it is not within the city limits.', 'Smoked glass is being sold to look at it. It is not that sort of thing at all.', 'The observatory has had more callers in a night than since it was built, and has asked them to wipe their feet.'],
    ],
    'act_comet_near' => [
        'h' => ['The comet, as big as a coin', 'Nobody sleeps in {city}', '{city} and its comet'],
        'a' => ['The comet over {city} is as big as a coin now, and nobody is asleep.', '{city} is on its roofs with a blanket and a flask. The comet has a tail.', 'You can see the comet from any street in {city}, and people have stopped in all of them.'],
        'b' => ['It does nothing at all. It has been sent two letters asking it to stop.', 'A number of people have repented, and a number of others have taken their names.', 'Astronomers have explained what it is. Demand was greater for those who explained what it meant.'],
    ],
    'act_comet_gone' => [
        'h' => ['The comet is leaving', '{city} waves it off', 'Smaller every night over {city}'],
        'a' => ['The comet is going, and {city} can see less of it each time it looks.', 'It is getting smaller over {city}. There was some waving.', 'The comet has somewhere else to be, and {city} has work in the morning.'],
        'b' => ['Those who gave away their furniture have been asking about it.', 'The Hall has thanked the public for remaining calm, on the grounds that some of it did.', 'The smoked glass can be had for half price, and looks well in a bathroom.'],
    ],
    'act_comet_end' => [
        'h' => ['The sky over {city} is empty', '{city} goes back to bed', 'It did nothing, and it is over'],
        'a' => ['The comet has gone. It did nothing whatever to {city}, and {city} will never forget it.', 'There is nothing over {city} but the usual.', 'The comet is over, {city} is tired, and the world has not ended, although it was given every chance.'],
        'b' => ['It will be back in some hundreds of years. The Hall has made a note of it, in pencil.', 'The dog that saw it first has been given a bone by public subscription.'],
    ],
    // ---- a good year
    'act_good_good' => [
        'h' => ['A good year for {city}', 'Everything comes up in {city}', '{city} is doing well, and says so'],
        'a' => ['It is a good year in {city}. Everything has come up, come in or come off.', '{city} is having the kind of year that people will bore their grandchildren with.', 'There is more of everything in {city} than there are people to carry it.'],
        'b' => ['The office for complaints has been painted, for something to do.', 'The Hall has balanced its books, and has gone over them again to see what is wrong.', 'Farmers were asked whether it was a good year, and said that it was not bad. It is without precedent.'],
    ],
    'act_good_feast' => [
        'h' => ['The long table in {city}', '{city} sits down to eat', 'Everybody to the table in {city}'],
        'a' => ['There is a table in {city} that goes down the whole of the main street, and people are sitting at it.', '{city} is having its dinner out of doors, all of it, and all at once.', 'They have put the tables end to end in {city}, and nobody can see the head of it, which has settled several arguments.'],
        'b' => ['The Don\'s speech was to have been about prudence. Somebody passed the potatoes.', 'The seating plan was drawn up by a committee and is being used under a short leg.', 'Officials have been seen carrying plates, and doing it rather well.'],
    ],
    'act_good_end' => [
        'h' => ['{city} clears the table', 'That was a good year', '{city} lets its belt out'],
        'a' => ['The good year in {city} is over, and nobody there can fasten anything.', '{city} has cleared the table, and folded the cloth, and looked at it for a moment.', 'That was the good year, in {city}. The ordinary ones begin again tomorrow.'],
        'b' => ['The office for complaints has reopened, and there was a queue. People had missed it.', 'There is still a chair out in the main street, in case.'],
    ],

    // ---- the figures. While it lasts...
    'act_count' => [
        'harm' => ['So far {blocks} have been damaged, and {worst} has had the worst of it.', 'The map at the Hall has {blocks} marked on it, and the darkest mark is on {worst}.', 'It has got into {blocks} up to now, most of all into {worst}.', 'By the last count it has done harm in {blocks}, with {worst} hit hardest.'],
        'firms' => ['{firms} there cannot open as they did.', 'It has damaged {firms}.', 'Of the city\'s businesses it has been into {firms}.', 'The register of companies has {firms} down as damaged.'],
        'folk' => ['There are {hall} asleep in the school hall tonight.', '{hall} have no bed of their own to go to, and are sleeping in the school.', 'The school hall has {hall} on its floor, and somebody goes round with tea.', 'Blankets have been given to {hall}, who are staying in the school.'],
        'hurt' => ['The hospital has {hurt} from it.', '{hurt} have been taken to hospital, and are being looked after.', 'The nurses have {hurt} to see to, and nobody has been sent away.', 'In the wards there are {hurt} who were in the way of it.'],
        'away' => ['{away} have gone to stay in other cities until it is over.', 'Other cities have taken in {away}.', 'There are {away} staying out of town, with whoever had room.', 'Counted at the station: {away}, gone to sleep somewhere else.'],
        'fund' => ['The relief fund has taken in {in}, and has paid out {spent}.', 'Of the {in} that has come into the relief fund, {spent} is already spent.', '{in} has gone into the relief fund up to now, and {spent} has come out of it for work and goods.'],
        'purse' => ['There is {in} in the book of the relief fund, and nothing has been spent yet.', 'The relief fund has been given {in}. It is being counted, and then it will be used.', 'People, companies and the Hall have put {in} into a relief fund.'],
        'help' => ['{helper} has sent {gave}, and has not asked for a receipt.', 'Most of the money from outside is from {helper}: {gave}.', '{helper} has put {gave} into the relief fund.', 'There is a line in the fund\'s book that says {helper}, and after it {gave}.'],
        'sell' => ['{seller} has what is wanted, and has sent the price list.', '{seller} is selling to {city}. It has called this solidarity, on the invoice.', 'What {city} is short of can be had from {seller}, for money.'],
        'shut' => ['{shut} has been asked, and is washing its hair.', '{shut} has sent its sympathy and nothing with it.', 'From {shut} there has been a letter. It is a very well written letter.'],
        'hand' => ['{hand} has done more there than anybody else who came: {turns}, up to now.', 'Among those who turned up is {hand}, who has put in {turns}.', 'If {city} is giving out thanks it might begin with {hand}, who has done {turns} there.'],
        'only' => ['{only} has come to help, and has put in {turns} up to now.', 'There is somebody from outside in it with their sleeves up: {only}, with {turns}.', 'If {city} is giving out thanks it might start with {only}, who has turned up and done {turns}.'],
        'crowd' => ['{hands} have come to help, and have done {all} between them.', 'The foreman has written down {all}, by {hands} who came to help.', 'Those who came to help are {hands}, with {all} to their names.'],
        'mend' => ['Of the work on what is broken, {done} percent is done.', 'The rebuilding stands at {done} percent.', '{done} percent of the mending is done, by the foreman\'s own chalk.'],
        'came' => ['{came} have come for the gold.', 'The hotels have counted {came} who came for the gold, and have stopped counting beds.', 'There are {came} in {city} who were not there before it, and all of them have a shovel.'],
    ],
    // ...and when it is over
    'act_cost' => [
        'harm' => ['It damaged {blocks}, and {worst} worst of all.', '{blocks} were damaged by it. The one that had the most of it was {worst}.', 'In the end it had been in {blocks}, and nowhere as badly as in {worst}.', 'The count of what was hit is closed at {blocks}, with {worst} at the top of the list.'],
        'firms' => ['{firms} were damaged.', 'It was in the premises of {firms}.', 'The register has a note beside {firms}, in red.', 'Among businesses the count of the damaged is {firms}.'],
        'folk' => ['{people} were hurt, or had to sleep somewhere that was not home.', 'It put {people} out of their beds, or into the hospital.', 'By the count of those who did the counting, it came to {people}, hurt or without a bed.', '{people} had to be looked after, in a ward, a school or somebody else\'s spare room.'],
        'stayed' => ['{stayed} went to other cities and have not come back.', 'Of those who left, {stayed} have stayed where they went.', '{stayed} have sent for the rest of their things, from another city.'],
        'fund' => ['The relief fund took in {in}, and {spent} of it was spent.', 'It cost the relief fund {spent}.', 'The bill came to {spent}, out of the {in} that had been put in.', 'What was paid out for work, goods and mending is {spent}.'],
        'back' => ['{back} was left over, and has gone back to the Hall, which was surprised.', 'What was not needed was {back}. The Hall has it again.', 'The fund had {back} left at the end, and that is with the Hall now.'],
        'help' => ['{helper} sent {gave}, and that will be remembered.', 'The neighbour that gave most was {helper}, with {gave}.', 'Of the neighbours, {helper} put its hand deepest in its pocket: {gave}.'],
        'sell' => ['{seller} sold {city} what it was short of, and made {made} on it.', '{made} went to {seller}, for goods. The invoices were very prompt.', '{seller} took {made} for what {city} could not do without.'],
        'shut' => ['{shut} did nothing, and did it from the beginning to the end.', '{shut} was asked for help and sent its regards. {city} has kept the letter.', 'Nothing came from {shut}, for which it has an explanation, and the explanation has footnotes.'],
        'hand' => ['Nobody who came to help did more than {hand}, with {turns}.', 'The name at the top of the foreman\'s list is {hand}: {turns}.', '{hand} put in {turns}, more than any other of those who came.'],
        'only' => ['{only} came to help, and put in {turns}.', 'The foreman has {only} on the list of those who turned up, with {turns}.', '{only} did not have to come, and did {turns}.'],
        'crowd' => ['{hands} came to help, and did {all} between them.', 'There were {hands} who turned up to help. The foreman has {all} written down.', 'It took {all} from {hands} who did not have to come.'],
        'came' => ['{came} came for the gold.', 'It brought {came} to {city}, with shovels.', 'The hotels say that {came} came, and most of them asked for breakfast.'],
        'settled' => ['For good, and with a key to the door, {settled} have stayed.', 'In {city} they are putting up curtains: {settled} came with a shovel and have taken a room for good.', 'Not all of them have left: {settled} have asked about schools.'],
    ],

    // ---- what is made of whoever ran the city: a resident and never a player
    'act_judge' => [
        'fine' => ['{don} was Don through all of it, and {city} thinks well of what was done.', 'In the queue they say that {don} did it right. It is not a queue that says so lightly.', '{city} has made up its mind about {don}, who was where a Don ought to be.', 'Those who were asked about {don} said "good", and were asked again, and said it again.'],
        'fair' => ['{don}, who is Don there, is held to have managed.', 'Of {don} it is said in {city} that it could have been worse, which there is praise.', '{city} gives {don} a pass, with some remarks in the margin.', 'On the whole {city} has nothing much against how {don} went about it.'],
        'even' => ['What {city} makes of {don} is hard to say. It has been put in the drawer with the plan.', 'Opinion on {don}, the Don, is divided into two halves, and they are not speaking.', '{don} did some of it well and some of it late, and {city} has left it at that.', 'Asked about {don}, {city} shrugged, and then the other half of {city} shrugged.'],
        'poor' => ['{city} had expected more of {don}, who is Don, and has said so.', '{don} is thought to have been slow about it. The word used in {city} was shorter.', 'There is not much thanks for {don} in {city}, and there have been letters.', '{don} issued statements. {city} would have preferred nearly anything else.'],
        'bad' => ['{city} will not forgive {don} for this in a hurry. A Don is there for such days, and {don} was somewhere else.', 'Nobody in {city} has a good word for {don}, though several have offered other words.', '{don} will hear about this for as long as {don} is in {city}.', 'The verdict of {city} on {don} is plain, and cannot be printed.'],
    ],
    // ---- under the picture on the front page
    'act_picture' => [
        'any' => ['{city}, drawn by somebody who was there.', '{city}, as seen from the train.', '{city}. The artist was asked to stand further back.', '{city} yesterday, from across the river.'],
    ],
];
