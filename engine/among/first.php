<?php
// The first ten minutes (engine/mods/AmongFirst.php): what three residents have to say to somebody new. Plain ASCII, our own words.
// {name} the one who speaks, {no} and {street} their door, {trade} what they are, {mate} husband, wife or whom they walk out with, {rival} whom they cannot stand,
// {post}, {firm} and {wage} their work. A line is only used when all of it is true: first_topic() sees to that.
return [
// one line under their name, on the home page and on welcome.php. 'door' has one for each temper, here and under 'hello'
'card' => [
    'cell' => ['{no} {street}. {mate} is in a cell.', '{no} {street}. {mate} is in a cell, and it is quiet.'],
    'ward' => ['{no} {street}. {mate} is in hospital.', '{no} {street}. {mate} is in hospital, and so is dinner.'],
    'near' => ['{no} {street}. Not speaking to {rival}.', '{no} {street}. Would like {rival} to move.', '{no} {street}. {rival} is a sore point.'],
    'door' => ['hot' => '{no} {street}. {trade}, and slams the door both ways.', 'cold' => '{no} {street}. {trade}. Nods once, if it is owed.', 'sly' => '{no} {street}. {trade}, and knows whose post is whose.',
        'proud' => '{no} {street}. {trade}, with the only polished step in the street.', 'kind' => '{no} {street}. {trade}, and leaves the light on for people.', 'nervy' => '{no} {street}. {trade}, and a light sleeper.'],
    'work' => ['{post} at {firm}, {wage} a day.', '{wage} a day at {firm}, before tea.'],
    'idle' => ['{trade}, on nobody\'s books.', '{trade}, and between wages.'],
    'sore' => ['{trade}. Has fallen out with {rival}.', '{trade}. In the right, and {rival} is not.'],
    'asks' => ['{trade}. Has something to ask you.', '{trade}, with something on their mind.'],
    'open' => ['{trade}. Is waiting to hear from you.'],
],
// what they say when the player says hello: it ends in a question, and the answers to it are under 'answers'
'hello' => [
    'cell' => ['You are the new one. {name}, number {no}. {mate} is in a cell, so you are spared the introductions. What brought you here?'],
    'ward' => ['You are the new one. {name}, number {no}. {mate} is in hospital, so there is soup going. What brought you here?'],
    'near' => ['You are the new one. {name}, number {no}. If you hear shouting, it is me and {rival}, and I started it. What brought you here?', 'New, are you? {name}, number {no}. Whatever {rival} has told you about me, some of it is true. What brought you here?'],
    'door' => ['hot' => 'You are the new one. {name}, number {no}. If my door wakes you, it was meant for somebody else. What brought you here?', 'cold' => 'You are the new one. {name}, number {no}. I do not borrow and I do not lend, so we should get on. What brought you here?',
        'sly' => 'New, are you? {name}, number {no}. I have not been through your post, and there was not much of it. What brought you here?', 'proud' => 'You are the new one. {name}, number {no}. You will have heard of me. No? Then it is as well that I came down. What brought you here?',
        'kind' => 'You are the new one. {name}, number {no}. There is a light on the stairs, and I leave it on. What brought you here?', 'nervy' => 'You are the new one. {name}, number {no}. I hear everybody on the stairs, so I may as well know the name. What brought you here?'],
    'work' => ['{name}. {post}, {firm}. They pay me {wage} at midnight and I have earned it by ten. Are you after work?', '{name}, from {firm}. {wage} a day, and they count it out twice in case it is too much. Are you after work?'],
    'idle' => ['{name}. {trade} by trade. No company has me on its books, and I have asked the ones with chairs. Are you after work as well?', '{name}. {trade}, when anybody wants one. Nobody has me on their books this week. Are you after work as well?'],
    'sore' => ['{name}. You have only just got here, so you can be fair. {rival} and I have fallen out, and I am in the right. What do you say?', '{name}. {rival} will tell you it was my fault. I got to you first. What do you say?'],
],
// for each of those, which answers there are
'ask' => ['cell' => ['money', 'low', 'name'], 'ward' => ['money', 'low', 'name'], 'near' => ['money', 'low', 'name'], 'door' => ['money', 'low', 'name'], 'work' => ['job', 'other', 'like'], 'idle' => ['job', 'other'], 'sore' => ['right', 'both', 'none']],
// key => [the player's answer, what they say to that, what they say weeks later, what the home page says the day after]
'answers' => [
    'money' => ['The money', 'It is about somewhere. It is mostly in other people\'s coats.', 'You told me you came here for the money. If you found any, I live where I always did.', 'Asks whether you have found the money yet.'],
    'low' => ['Keeping my head down', 'Then you have come to the right street. Nobody here has seen anything since the spring.', 'You told me you had come to keep your head down. I have mentioned it to nobody, which is more than I can say for you.', 'Has told nobody that you are keeping your head down.'],
    'name' => ['To be somebody', 'We had one of those. He is a plaque now, by the canal.', 'You told me you had come here to be somebody. I said I would look out for it.', 'Says you came here to be somebody, and is looking out for it.'],
    'job' => ['I could use some', 'The city hires anybody who can stand up. Tell them you can also read. It confuses them.', 'You were after work when we met. I hope you got some. I hope it had a chair.', 'Asks if you got any work.'],
    'other' => ['I had a better idea', 'They all have. Some of them are out by now.', 'You told me you had a better idea than work. I have been reading the court page with interest.', 'Wonders how the better idea is going.'],
    'like' => ['What is it like there?', 'Dry, when it is not raining. I have had worse, and I have been worse.', 'You asked me what it was like at work. Nobody had asked before. It has not improved.', 'Says work is no better for your asking.'],
    'right' => ['You are in the right', 'I knew it. I shall say an independent party has looked into it.', 'You said I was in the right, that first day. You had known me a minute, and it was still the right answer.', 'Counts you as an independent party.'],
    'both' => ['It takes two', 'It does, and one of them was wrong. Think it over.', 'You told me it takes two. I have thought about it, and it took one.', 'Maintains that it did not take two.'],
    'none' => ['It is not my business', 'Quite right. I wish somebody had told me that at your age.', 'You said it was none of your business, and you have kept to it. I do not meet many who do.', 'Respects that it was none of your business.'],
],
];
