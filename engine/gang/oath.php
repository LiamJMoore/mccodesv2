<?php
declare(strict_types=1);

/**
 * LMCodes: what is said when somebody is made, and what they are asked on the way. The president picks one of each four parts; until
 * then the house has its own. The tests: nobody passes or fails. What they did is written down, and somebody will bring it up at the wrong moment.
 */
return [
'oath' => [
    'hand' => ['How it is done', ['A hand flat on the ledger.', 'A candle end, held until it is said.', 'A coin, cut in two. You keep a half.', 'A glass of the worst the bar has.', 'Your coat off, and hung with the others.', 'The lights out. Everybody knows where everybody is.', 'A key on the table, and your hand over it.', 'Your name written by you, in the book, in ink.']],
    'keep' => ['What you will keep', ['What I hear in this house I will forget at the door.', 'I will keep the door, the book and my temper.', 'I will keep my word even when it was a stupid thing to say.', 'I will keep no secret from this table, and no secret of it from anybody else.', 'I will keep a place for whoever is late.', 'I will keep my hands off what is ours, and my eyes on it.', 'I will keep quiet when I am asked and speak when I am not.', 'I will keep going back for the slowest.']],
    'owe' => ['What you owe', ['If you fall I will carry you, and complain about it for years.', 'Whatever I bring in, I bring here first.', 'I will come when I am called, dressed or not.', 'I owe each of you one night, any night, no questions.', 'Your trouble is mine by breakfast.', 'I will stand in front when I can, and behind when I must.', 'Nobody in this room eats alone or goes to court alone.', 'I will tell you to your face.']],
    'else' => ['And if you do not', ['And if I break it, take my name off the wall and leave the nail.', 'And if I break it, let nobody in this city know me.', 'And if I break it, I will not wait to be asked to go.', 'And if I break it, tell my mother the truth.', 'And if I break it, may every door in this city open outwards.', 'And if I break it, drink my share.', 'And if I break it, may I be remembered for exactly that.', 'And if I break it, you know where I live.']],
],
/** key => [title, text, [letter => [what they do, what happens, the word for it, what the sponsor says about it in front of everybody]]] */
'tests' => [
    'envelope' => ['The envelope', 'There is an envelope on the bar with your name on it and nobody near it. It is full of money. {barman} is at the far end with a cloth, taking a long time over a glass.', [
        'a' => ['Hand it over the bar, sealed', '"Oh," says {barman}. "That." And puts it back under the till, where you see there is a small pile of them, each with a name.', 'straight', '{who} gave the envelope back and did not even ask what it was for. I would have asked.'],
        'b' => ['Count it, and say it is four short', '{barman} counts it again. It is four short. Somebody else has some explaining to do, and there is a drink in front of you.', 'exact', '{who} told the bar its own envelope was short. It was.'],
        'c' => ['Buy the whole room a drink with it', 'There is a cheer. {barman} pours, rather slowly, and when the envelope is empty, says: "I had a speech ready for the other two."', 'open', '{who} was handed a fortune and it was gone in one round. We all had one. It was very good.'],
    ]],
    'corner' => ['The wrong corner', 'You were told to stand on the corner of the market until somebody came. It has been six hours and it is raining. Nobody has come.', [
        'a' => ['Stay until somebody comes', 'At midnight {books} comes with an umbrella. "We forgot you," she says. "We were all sure that you would have gone home."', 'patient', '{who} stood on a corner for nine hours because one of us said to. None of us will say which one.'],
        'b' => ['Go in, and ask what the job was', 'There was no job. "Good," says {barman}. "The last one caught pneumonia."', 'sharp', '{who} was told to wait, and came in to ask what for. There are generals who never thought of it.'],
        'c' => ['Pay a boy to stand there', 'The boy is so good at it that {books} gives him an umbrella. He is still there on Tuesday.', 'clever', '{who} hired somebody else to be initiated. I put it to the table that this is management.'],
    ]],
    'friend' => ['An old friend', 'Somebody you knew before all this buys you a drink across town, and asks, quite lightly, what the inside of the house is like. Is there a back door, say.', [
        'a' => ['Talk about football until they give up', 'It takes three hours. You had not known you knew so much about football.', 'deep', '{who} was asked about our back door and spoke for three hours about a goalkeeper.'],
        'b' => ['Describe a different house', 'You are thorough. There is a dog in it. A week later somebody breaks into a dentist&#039;s on {street} and is very surprised.', 'inventive', '{who} told somebody where our back door is. It is at the dentist&#039;s.'],
        'c' => ['Tell them you can never have that drink again', 'They laugh. Then they see your face. They pay for both, and do not finish theirs.', 'loyal', '{who} gave up a friend for this, before any of us had earned it.'],
    ]],
    'parcel' => ['The parcel', '"Take this to {n1}," says {books}. "Do not look in it." It is warm. It moves.', [
        'a' => ['Do not look', '{n1} opens it in front of you. It is a pie, on a spring. {n1} has been waiting for somebody to not look for eleven years.', 'steady', '{who} carried a thing that moved across the whole city, and did not look, and has not stopped talking about it.'],
        'b' => ['Look', 'It is a pie, on a spring. There is a slip of paper under it: "Everybody looks. Were you going to say so?" You say so. {books} takes the slip back and files it.', 'honest', '{who} looked in the parcel. Everybody looks. {who} said so.'],
        'c' => ['Take it back and ask her to tell you', '"No," says {books}. You stand there. So does she. The pie moves. "It is a pie," she says at last, and nobody has ever got that out of her before.', 'stubborn', '{who} out-waited our bookkeeper. I did not think that it could be done by a living person.'],
    ]],
    'blame' => ['Somebody else&#039;s mistake', 'A window was left open and it rained in on a week&#039;s takings. It was not you. You know who it was. {books} has asked the room, and nobody is speaking.', [
        'a' => ['Say it was you', 'It costs you a week of ironing banknotes. The one who did it irons beside you, every evening, and neither of you ever brings it up.', 'generous', '{who} once ironed forty thousand dollars for something that was not their fault.'],
        'b' => ['Look at whoever it was until they say so', 'It takes a minute and a half. Then somebody coughs, and stands up, and it is over, and there is more respect in the room than there was.', 'heavy', '{who} got the truth out of somebody without opening their mouth. I was there. I nearly confessed.'],
        'c' => ['Shut the window', 'It was still open. In the whole time that everybody was looking at one another, it had gone on raining in.', 'useful', 'While we were all deciding whose fault it was, {who} got up and shut the window.'],
    ]],
    'dog' => ['The dog on the other side', 'You are to fetch a ledger from a yard. Nobody mentioned the dog. It is the size of a sofa, and it is between you and the ledger, and it has not made up its mind.', [
        'a' => ['Give it your supper', 'It eats your supper, and the paper, and walks you to the ledger, and afterwards home. It has to be taken back twice.', 'kind', '{who} went for a ledger and came back with a ledger and a dog.'],
        'b' => ['Go over the roof', 'You go over the roof, with the ledger in your teeth. The dog watches you the whole way, like somebody at the theatre.', 'nimble', '{who} came home over the roofs with a book in their mouth. {books} still has the page with the teeth in it.'],
        'c' => ['Walk past it as if you lived there', 'You say good evening. It moves over.', 'cool', '{who} said good evening to that dog. It has said it to nobody since.'],
    ]],
    'seat' => ['The president&#039;s chair', 'It is late and the room is full. There is one chair free, and it is the one that nobody sits in. {barman} says, without looking round, "Sit down, you are in the way."', [
        'a' => ['Stand', 'You stand until two. Somebody finally brings you a crate. It has your initial on it. It has had it all week.', 'modest', '{who} stood for four hours sooner than sit in the wrong chair. The crate was my idea.'],
        'b' => ['Sit in it', 'It is quiet for about as long as it takes to die. "Well," says somebody, "it does fit," and the noise starts again.', 'bold', '{who} sat in the chair. I have been in this house a good deal longer, and I have never sat in the chair.'],
        'c' => ['Fetch a chair for the next one in', 'You go down and bring up a chair from the yard, and give it away, and go down for another. By midnight everybody has one.', 'thoughtful', 'Every chair in this room was carried up by {who}, one at a time, on a night when nobody asked.'],
    ]],
    'story' => ['Two stories', 'Two of the house have fallen out over a horse. Both have told you their side. Both have asked you, privately, which of them is right.', [
        'a' => ['Tell each of them the truth, to their face', 'Each is furious until the other hears of it. They have made it up now, over what a nerve you have.', 'frank', '{who} told two of us, on the same day, that we were wrong. We were. I still do not like it.'],
        'b' => ['Say you have not heard the horse&#039;s side', 'It is repeated all evening. By closing time neither can say it with a straight face.', 'dry', '{who} ended a feud with one joke. I will not repeat it. It was about a horse.'],
        'c' => ['Lock them both in the yard', 'There is shouting, then talking, then a long silence, then a request for sandwiches.', 'practical', '{who} locked two grown people in a yard until they were friends. The horse was never found.'],
    ]],
],
];
