<?php
declare(strict_types=1);

/** What somebody hears on a journey: the person in the next seat, the paper left on it, the notice on the wall. All of it made up here. */

const MCC_TRAVEL_TALK = [
    // the paper on the seat
    'The prison has won an award for its garden. The judges could not find the way out either.',
    'Police say crime fell sharply last Tuesday between four and five, when it rained.',
    'A man has been arrested for stealing a police horse. He told officers it was like that when he found it.',
    'The mayor denies taking bribes and asks that people stop sending such small ones.',
    'A bank was robbed twice on the same morning. The second gang has asked for sympathy.',
    'The city&#39;s oldest burglar has retired at 84. He says the stairs did it, not the law.',
    'Seven in ten witnesses saw nothing. The other three have moved.',
    'A lorry carrying nine tons of soap has been hijacked. Police expect a clean getaway.',
    'The new jail has been finished on time by people who will shortly be living in it.',
    'Judge falls asleep, sentences himself to thirty days, says it was the best rest he has had.',
    'A forged painting has been stolen and replaced with the real one. Nobody knows who to charge.',
    'Found, one glass eye, blue. Owner may collect by describing what it has seen.',
    'The casino wishes to make clear that the man who won last week was a mistake.',
    'A getaway driver has been fined for parking. He had been waiting for them since March.',
    'Lost, one parrot. Knows two safe combinations and the name of the man who shot Eddie. Large reward.',
    'The fire brigade put out four fires last night and started one, for balance.',
    'An escaped prisoner has written to complain about the food since he left.',
    'The zoo reports that the lion is well and the night watchman is not.',
    'A hearse was stopped with forty crates of gin in the back. The driver said it was what he would have wanted.',
    'The inquiry into missing police funds has been put off because of missing funds.',
    // the person in the next seat
    '&ldquo;I used to be a locksmith,&rdquo; says the man beside you. &ldquo;Then I found out you could do it without being asked.&rdquo;',
    '&ldquo;My brother went straight,&rdquo; says a woman with a hatbox. &ldquo;Straight over the wall.&rdquo; The hatbox is ticking.',
    '&ldquo;Never trust a man with clean boots,&rdquo; says the old man opposite. You look at his boots. They are spotless.',
    '&ldquo;Is that a gun in your coat?&rdquo; asks a small boy. &ldquo;Mine is bigger,&rdquo; he adds, and goes back to his comic.',
    'A priest offers you a mint. You take it. He writes something down.',
    '&ldquo;I am not running away,&rdquo; says a man with one suitcase and two hats. &ldquo;I am arriving early somewhere else.&rdquo;',
    'The man in the next seat has been reading the same page for an hour. It has two holes cut in it.',
    '&ldquo;I am in insurance,&rdquo; says your neighbour. &ldquo;Lovely place you have. Shame if I described it accurately.&rdquo;',
    'Somebody has fallen asleep on your shoulder. Their hand is in your pocket. You are both being polite about it.',
    '&ldquo;Do you know what I would do with your money?&rdquo; says a stranger. &ldquo;Neither do I, but I would like to find out.&rdquo;',
    'A nun is dealing cards to four sailors. The sailors look worried.',
    '&ldquo;I have never lost a bet,&rdquo; says a man in a barrel.',
    '&ldquo;They said I could not take it with me,&rdquo; says a widow, patting a very heavy urn.',
    'The man by the window says he is a doctor. The man beside him says he is the patient. They swap at the next stop.',
    '&ldquo;Three wives,&rdquo; says the gentleman in tweed. &ldquo;All of them on this service. If you would be good enough to stand just there.&rdquo;',
    'Your neighbour asks what you do. You say imports. They say, &ldquo;Me too,&rdquo; and you both look out of the window.',
    '&ldquo;I left school at nine,&rdquo; says a man with a gold tooth. &ldquo;I was back out by half past, with the silver.&rdquo;',
    'A woman is knitting something with five sleeves. You decide not to ask. She has noticed you deciding.',
    // the notice on the wall
    'Notice: passengers are asked not to throw evidence from the windows.',
    'Notice: in an emergency, remain calm and deny everything.',
    'Notice: the company accepts no blame for goods lost, stolen or resold to you.',
    'Notice: anybody found without a ticket will be sold one, at a price to be decided on the spot.',
    'Notice: please report suspicious persons. Please form an orderly queue.',
    'Notice: the last inspector is still missing. Have your tickets ready anyway.',
    'Notice: do not feed the detective in the third row. He is working.',
    'Notice: bodies must be carried as luggage and labelled at both ends.',
    'Notice: tea is served at four. Do not ask what was in the urn before.',
    // things people say about the trade
    'A smuggler&#39;s rule: if customs smile at you, go home.',
    'A smuggler&#39;s rule: never carry anything that can sing.',
    'A smuggler&#39;s rule: the cheapest crate is always the one that leaks.',
    'A thief&#39;s rule: always wipe your feet. It is only manners, and it is also evidence.',
    'A thief&#39;s rule: count the silver, then count the dogs. Then count the dogs again.',
    'A gambler&#39;s rule: when you are ahead, leave. No gambler has ever tried it, so nobody can say.',
    'A driver&#39;s rule: red lights are for people who are not being followed.',
    'A boss&#39;s rule: never put it in writing. This was found in writing, in a boss&#39;s desk.',
    'They say there is honour among thieves. It was there on Monday. Somebody has had it.',
    'They say money cannot buy happiness. The people who say so have never been asked to put it back.',
    'They say you always hurt the one you love. It is easier. You know where they live.',
    'Nobody has ever robbed the ice cream van by the docks. Nobody has ever said why.',
    'If you can hear the sea, you are nearly there. If you can feel it, you are not in the right boat.',
    'Somewhere below, a man is burying something and hoping that you are not looking down.',
];

/** The lines for one journey, in an order of its own. The first changes every half minute, so a page opened again has something new. */
function travel_talk(int $userid, array $trip, int $many = 8, ?int $now = null): array
{
    $n = count(MCC_TRAVEL_TALK);
    $keys = array_keys(MCC_TRAVEL_TALK);
    usort($keys, fn (int $a, int $b): int => crc32("{$userid}|{$trip['left_at']}|{$a}") <=> crc32("{$userid}|{$trip['left_at']}|{$b}"));
    $from = intdiv(max(0, ($now ?? time()) - $trip['left_at']), 30);
    return array_map(fn (int $i): string => MCC_TRAVEL_TALK[$keys[($from + $i) % $n]], range(0, max(1, min($many, $n)) - 1));
}
