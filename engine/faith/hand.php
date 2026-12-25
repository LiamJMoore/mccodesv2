<?php
/**
 * What the city is told when a faith is founded, when somebody becomes a prophet and when something is seen in the sky (engine/mods/FaithHand.php). faith_line() picks one and puts the {names} in.
 * It is told what happened, and never that anybody meant it to. Officials, forms and habits are the joke, and nobody's trouble is. Under 190 letters with the names in, or the Wire cannot print it. Plain ASCII.
 * An omen has two sets: for one city, and (_all) for every city at once.
 */
return [
    'found' => [
        'There is a new faith in {city}. It is called {faith}, {who} explains it, and {n} people have already asked where to leave their umbrellas.',
        '{who} hired a room in {city}, put out chairs and began to explain {faith}. {n} people stayed after the biscuits had gone.',
        '{faith} began in {city} on a borrowed box. {who} was on the box, and {n} people were round it by the time the owner wanted it back.',
        '{n} people in {city} have stopped saying they believe in nothing. They say {faith}, and that {who} puts it better.',
        'The Hall in {city} has a form for new faiths. {who} filled it in for {faith}, with {n} signatures, and the Hall is looking for where it goes.',
    ],
    'prophet' => [
        '{faith} have a prophet. It is {who}, of {city}, who says it came as a surprise and had a speech ready.',
        '{who} of {city} woke up as the prophet of {faith}, and has asked the neighbours to knock from now on.',
        '{faith} have been waiting for somebody to say it properly. {who} of {city} has started, and shows no sign of stopping.',
        'It has fallen on {who} of {city} to speak for {faith}. Several people had cleared their throats and have had to sit down again.',
    ],
    'prophet_after' => [
        '{faith} have a new prophet: {who}, of {city}. {was} has gone back to the third row and is being very good about it.',
        '{was} is no longer the prophet of {faith}. {who} of {city} is, and has had the good chair re-covered.',
        '{who} of {city} speaks for {faith} now. {was} has handed over the notes, with the best page missing.',
        '{faith} have changed prophets without raising their voices. {who} of {city} is in, {was} is out, and the tea was at four as usual.',
    ],

    // good
    'lights' => [
        'Every street lamp in {city} came on at once last night, an hour early. The lamplighter was at home and has a witness.',
        'The lamps of {city} all came on together, including the one that was disconnected. The Hall is billing itself to be safe.',
        'All the lights in {city} came on by themselves, and people stood in the road and were pleasant to each other for nearly ten minutes.',
    ],
    'lights_all' => [
        'Every street lamp in every city came on at the same moment. The lighting department has sent itself a letter of thanks.',
        'The lamps came on everywhere at once, all down the line. Several people were seen to look up who had not looked up in years.',
    ],
    'bread' => [
        'All of {city} smelled of new bread this morning. The bakers say they had the day off.',
        '{city} woke to the smell of bread with nobody baking any. The queue formed anyway, and was in very good spirits.',
        'There was a smell of warm bread over {city} until noon. An inspector was sent to find where it came from and came back with butter.',
    ],
    'bread_all' => [
        'Every city on the line smelled of new bread this morning. Nobody had baked more than usual, and nobody minded.',
        'It smelled of bread everywhere at once, even at the tannery. The bakers have been asked for a statement and have asked for one themselves.',
    ],
    'cat' => [
        'A white cat sat on the steps of the Hall in {city} from nine until five, with an hour for lunch. People are calling it a good sign and an example.',
        'A white cat has walked into the Hall in {city}, looked round and lain down. It is the first caller to be satisfied since records began.',
        'A white cat followed people to work in {city} and saw each of them to the door. They have been unbearable about it since.',
    ],
    'cat_all' => [
        'There was a white cat on the steps of every Hall this morning. The cities have compared notes, and it is the same cat.',
        'Each city says a white cat chose its Hall to sit on. The Halls are pleased, and are preparing a joint statement about whose it is.',
    ],
    'clocks' => [
        'All the clocks in {city} agreed at noon. Strangers shook hands. One man missed a train he had been catching by accident for years.',
        'For one minute every clock in {city} told the same time. The clockmaker has gone to lie down, and has asked not to be thanked.',
        'The clocks of {city} struck twelve together, and it was twelve. Older people say they never thought they would hear it.',
    ],
    'clocks_all' => [
        'Every clock in every city struck noon at the same moment, and the station clock was among them. The railway has denied it.',
        'The clocks agreed today, all of them, everywhere. By one o\'clock it was over, but there are people who heard it.',
    ],
    'starlings' => [
        'The starlings over {city} wrote something in the evening sky. Everybody agrees that it was kind and that the spelling was poor.',
        'Starlings over {city} made a word, and half the street says the word was "soon". The other half says it was a very good "goose".',
        'The birds over {city} drew a hand, waving. A good many people waved back and are not embarrassed about it.',
    ],
    'starlings_all' => [
        'Starlings wrote the same thing over every city at dusk. Nobody could read it, and everybody went home cheered up.',
        'The birds were out over every city this evening, in lines, like handwriting. Somebody is thought to be on speaking terms with us.',
    ],

    // bad
    'milk' => [
        'All the milk in {city} turned at noon, on the stroke, in every jug. The dairy blames the jugs.',
        'At noon the milk went off in every kitchen in {city}. The Hall says it is a coincidence, and is taking its tea black.',
        'The milk of {city} has turned, including a pint that had been bought for a painting. An expert was sent for and has asked for lemon.',
    ],
    'milk_all' => [
        'The milk turned everywhere at noon, in every city at once. The dairies have issued one statement between them, and it is about thunder.',
        'All the milk on the line went off at the same minute. The railway says it did not carry it, and nobody had asked yet.',
    ],
    'crows' => [
        'Crows are sitting along every wire in {city}, all facing the same way. People have started crossing the road and cannot say from what.',
        'There are crows on the wires of {city}, shoulder to shoulder, looking at the Hall. The Hall has drawn its blinds and calls that routine.',
        'The crows of {city} have lined up on the wires as if somebody were about to be late. Nobody wants it to be them.',
    ],
    'crows_all' => [
        'There are crows on the wires in every city, and all of them face the same way. A man with a map says the lines meet in the river.',
        'The crows have come out along the line from one end to the other and are saying nothing. It is the manners of it that people dislike.',
    ],
    'fog' => [
        'A fog came up in {city} with a shape in it. The shape was reported to the desk sergeant, who asked for its address.',
        'There was a fog in {city} last night, and something tall was standing in it. It had gone by morning and had not used the crossing.',
        'Fog in {city}, thick, with a figure in it that did not cough. That is what people keep coming back to: everybody coughs.',
    ],
    'fog_all' => [
        'Fog in every city, and a tall shape in all of them at the same hour. The weather office has confirmed the fog.',
        'The fog came down along the whole line, and somebody was standing in it, everywhere. The police would like to hear from him. Not urgently.',
    ],
    'bell' => [
        'People in {city} heard a bell last night from the chapel that was pulled down. It rang the quarter, and it was slow.',
        'A bell rang in {city} at three this morning, out of an empty lot. The noise department went round and gave the lot a warning.',
        'The old bell was heard again in {city}. It was melted down for doorknobs, and several people have stopped touching theirs.',
    ],
    'bell_all' => [
        'A bell was heard in every city at three this morning, the same bell. The Halls have each written to the others to complain.',
        'Somewhere a bell rang, and it was heard at every stop on the line. Nobody has a bell like that, and everybody has checked.',
    ],

    // and the ones nobody can agree about
    'moon' => [
        'The moon came up behind the gasworks in {city}, where it does not come up. Half the city says it means yes. The other half would like to know what the question was.',
        'In {city} the moon rose from the wrong side, large, and in no hurry. There have been two fights about it already and a pamphlet.',
        'The moon over {city} came up in the west. Those who saw it are divided into those it was looking at and those it was looking past.',
    ],
    'moon_all' => [
        'The moon came up in the wrong place, and every city says it was their wrong place. The pews are not on speaking terms.',
        'Everybody saw the moon rise on the wrong side last night, and no two of them can sit in the same room and discuss it.',
    ],
    'rain' => [
        'It rained in {city} on one side of the street only. Each side says that it is the one that was being spoken to.',
        'Rain fell down the left of one street in {city} and not on the right. Which of them that was meant for is now a matter of principle.',
        'One half of {city} got wet at four o\'clock and the other half did not. Both of them have been insufferable about it since.',
    ],
    'rain_all' => [
        'In every city it rained on one side of the street only. The wet side says it was chosen, and the dry side says the same.',
        'It rained everywhere this afternoon, down the odd numbers. The even numbers have formed a committee to ask what they did, or did not do.',
    ],
];
