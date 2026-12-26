<?php
declare(strict_types=1);

/**
 * LMCodes: their trouble, the first six of twelve, and what is common to them all (engine/mods/AmongTrouble.php; the other six are in trouble_more.php). All of it plain ASCII, made safe where it is shown.
 *
 * {R} {r} are the full and the first name of whoever asks, {rhe} {rhim} {rhis} their pronouns, {Rhe} {Rhis} the same at the start of a sentence; {O} {o} {ohe} and so on whoever it is about, {W} {w} a third one.
 * {rel}: what the second is to the first. {sum} {half}: money. {city}: where it is. {there}: another city. {what} {n}: whatever the kind has (see AmongTroubleFind.php).
 *
 * A kind:  title, icon; hook (one of these is said when they ask for a word); ask (the whole of it); at (stage => text and ways); ends.
 * A way:   say, and small print in `ask`. pay [sum|half, to whom: o, r, w, out], his (the same out of the pocket of whoever asks), energy, brave: what it takes. odds [out of a hundred, trust|fear]: then `ok` and `bad`.
 *          risk: said beforehand. if: only when that can be done. at: 'there' when the player has to be in the other city. do: what changes (among_trouble_do()). go: the next stage, `wait` hours later. end: how it ends.
 * An end:  t, x: what the player reads. is: done or failed. fee: they pay for it. mine, his, who [tone, by how much, what the first, second and third remember]. kin: what the family of the first remembers.
 *          note, onote, wnote: a line of a life, for everybody to read, so with no player in it. still: what is looked at weeks later (among_trouble_still_so()), and yes or no what is said then, by any of the family.
 */
return [
'*' => [
    'say' => ['Have you got a minute? Not here.', 'I would like a word. It is not about money. It is a bit about money.', 'You look like somebody who can keep a thing to themselves.', 'I was going to ask somebody else. They were out.'],
    'open' => ['Is there any news? You can tell me standing up.', 'I have not said anything to anybody. Have you?', 'I keep looking at the door. Do not mind me.'],
    'street' => ['is standing under the lamp by the corner, and would like a word', 'has walked past you twice, and would like a word', 'is reading a paper from last week, and would like a word'],
    'word' => ['{who} has been asking where you drink. It is about something.', '{who} would like a word with you, when nobody is listening.', 'Somebody has been told to look out for you. It was {who}, who would like a word.'],
    'due' => '{who} is ready for you. You said that you would come back.',
    'later' => ['You ran into {who} today.', '{who} crossed the road to talk to you.', '{who} had something to say to you, and has had it for weeks.'],
    'since' => 'A good deal has happened since then, and not all of it held. I have not forgotten that you came.',         // by whoever asked, when things have changed
    'away' => 'We do not see much of anybody from those days. You did come, though, and it was noticed.',
    'wait' => ['jail' => '{who} is in a cell just now. Come back when they have let go', 'hospital' => '{who} is in hospital just now. Come back when that has mended', 'road' => '{who} is on the road just now. Come back in a while', 'busy' => '{who} has promised somebody else an evening first. Come back in a day or two'],         // why nobody can pack a bag just now. {who}: a first name
    'late' => ['t' => 'You did not come back', 'x' => '{r} waited, and then stopped waiting. It has gone the way it was going to go without you.', 'mine' => 'I told you all of it, and you never came back. I waited in, you know.', 'kin' => '{R} sat up for you two nights running. I made the tea.', 'note' => 'waited in for somebody who did not come',
        'yes' => 'You are the one who did not come. It is all right. We managed. We generally do.'],
    'drop' => ['t' => 'You let it go', 'x' => 'You tell {r} that you are out of it. {Rhe} says that {rhe} quite understands, in a voice that does not.', 'mine' => 'You said you would see to it, and then you said you would not. The first bit was worse.', 'kin' => 'You left {R} standing there half way through. We heard about it at supper.', 'note' => 'was let down by somebody, and finished the job alone',
        'yes' => 'You walked off half way through, that time. We finished it without you. It took longer.'],
    'gone' => [
        'self' => '{R} has left the city, and taken the trouble along. It would have been civil to say so.',
        'left' => '{o} has left the city, and taken the trouble along. {r} says thank you all the same.',
        'third' => '{w} has left the city, and there was no going on without {w}. {r} says thank you all the same.',
        'out' => '{o} is out already. They must have needed the bed. {r} says thank you, and that you may sit down.',
        'settled' => 'It has settled itself while you were thinking about it. {r} looks almost sorry. {Rhe} says thank you all the same.',
        'near' => 'They live in the same city now. Nobody asked either of you. {r} says thank you all the same.',
        'apart' => 'They are not together any more, so there is nothing left to see to. {r} says thank you, and looks at the wall.',
        'wed' => 'They have gone and got married without you. {r} shows you the ring, and says thank you all the same.',
        'full' => 'There was no place there for {r} by the time that it came to it, and that was nobody\'s doing. {Rhe} says thank you all the same.',
        'hired' => '{r} has found work. {Rhe} says it was a matter of standing in the right doorway, and thanks you all the same.',
        'down' => 'The poster has come down. {r} has kept one for the kitchen. {Rhe} says thank you all the same.',
        'up' => '{o} is on {ohis} feet again, and will not talk about it. {r} says thank you all the same.',
    ],
],

'cell' => ['title' => 'Somebody inside', 'icon' => 'bars', 'life' => 'jail',
    'hook' => ['{O} is in a cell. I am told that I look calm.', 'They have put {O} away, and I have got {ohis} coat.', 'I have been to the desk about {O}. They were very polite. That is a bad sign.'],
    'ask' => 'My {rel} {O} has gone in for {n} minutes. {Ohe} does not do well in small rooms. There is a fine of {sum} and a sergeant with a kind face, and I have been there twice today and they have started to hide the chairs. I would like {ohim} home.',
    'at' => [
        'a' => ['text' => 'The desk at Blackmoor shuts for nobody. You can go now.', 'ways' => [
            'b' => ['say' => 'Pay the fine', 'pay' => ['sum', 'out'], 'do' => 'free', 'end' => 'out'],
            'h' => ['say' => 'Pay half, and {r} the other half', 'pay' => ['half', 'out'], 'his' => ['half', 'out'], 'do' => 'free', 'end' => 'halves'],
            's' => ['say' => 'Have a word with the sergeant', 'energy' => 5, 'odds' => [50, 'trust'], 'risk' => 'If he takes against you, {o} stays in for twenty minutes more', 'ok' => ['do' => 'free', 'end' => 'word'], 'bad' => ['do' => 'longer', 'go' => 'c']],
            'm' => ['say' => 'Leave {ohim} there, and carry a message in', 'go' => 'm'],
        ]],
        'c' => ['text' => 'The sergeant has added twenty minutes for {o}, and opened the book at a clean page. He says there has to be a name in it tonight, and that he is not particular whose.', 'ways' => [
            'p' => ['say' => 'Pay the fine after all', 'pay' => ['sum', 'out'], 'do' => 'free', 'end' => 'out'],
            'i' => ['say' => 'Give him your own name', 'risk' => 'You go into a cell for ten minutes, and {o} walks out', 'do' => 'free cell', 'end' => 'taken'],
            'l' => ['say' => 'Leave it there', 'end' => 'left'],
        ]],
        'm' => ['text' => '{O} is sitting on the bunk with {ohis} hat on. "Tell {r} not to wait up," {ohe} says. "Tell {rhim} I knew that it was stupid before I did it. I would sooner {rhe} heard that from you than from me."', 'ways' => [
            't' => ['say' => 'Tell {r} all of it, as it was said', 'do' => 'cool', 'end' => 'told'],
            'k' => ['say' => 'Tell {r} that {o} sends love', 'do' => 'warm', 'end' => 'kind'],
        ]],
    ],
    'ends' => [
        'out' => ['t' => '{O} is out', 'x' => 'You count {sum} onto the desk. A door opens somewhere, and {o} comes up the stairs with {ohis} laces in {ohis} hand. {r} says nothing at all, and says it for some time.', 'is' => 'done', 'fee' => 1, 'note' => 'fetched {O} home from a cell', 'onote' => 'was bailed out of a cell, and walked home with {R}',
            'mine' => [1, 3, 'You put your own money on that desk for {O}. I have not forgotten what it was, to the dollar.'], 'kin' => 'It was you who got {O} out. {R} still tells it, and it gets longer.', 'his' => [1, 3, 'You paid to get me out, and you did not even know me. I had thought of a speech. That was it.'], 'still' => 'free', 'yes' => '{O} is walking about because of you. {Ohe} is no better for it, but {ohe} is walking.', 'no' => '{O} is back inside. It is not your doing. It was a very good week and a half.'],
        'halves' => ['t' => '{O} is out', 'x' => 'You put down {half}, and {r} puts down {half}, most of it in coins. The sergeant counts {rhis} twice. Then {o} comes up the stairs, and wants to know who won.', 'is' => 'done', 'fee' => 1, 'note' => 'went halves on getting {O} out of a cell', 'onote' => 'was bailed out of a cell by {R} and a friend',
            'mine' => [1, 3, 'Half each, for {O}. I liked that you did not offer to pay the lot. I would have let you.'], 'kin' => 'You went halves to get {O} out. {R} says it was the first straight half anybody ever gave {rhim}.', 'his' => [1, 2, 'I hear I cost you {half}. I would have said less.'], 'still' => 'free', 'yes' => '{O} is still out, and has paid us back about a third.', 'no' => '{O} is inside again. We are not going halves on it this time.'],
        'word' => ['t' => 'The sergeant looks the other way', 'x' => 'You talk about his feet, his pension, and the stairs. Then he remembers that he never did write {o} down properly, and one ought not to hold somebody who is not there. {o} leaves by the kitchen.', 'is' => 'done', 'fee' => 1, 'note' => 'got {O} out of a cell without paying for it', 'onote' => 'was let out by the kitchen door, for want of a form',
            'mine' => [1, 3, 'You talked {O} out of a cell. Not a cent. I have tried it since, about a parking ticket. It is harder than it looked.'], 'kin' => 'You are the one who talked the sergeant round over {O}. We say please to you.', 'his' => [1, 2, 'I went out through the kitchen because of you. I took a pie. I felt that you would have wanted it.'], 'still' => 'free', 'yes' => '{O} is still out. The sergeant asked after you, and after the pie.', 'no' => 'They have got {O} again, and this time they wrote it down.'],
        'taken' => ['t' => 'It is your name in the book', 'x' => 'The sergeant writes it slowly, and asks you how it is spelled. They pass you on the stairs, {o} going up and you going down. {Ohe} takes {ohis} hat off to you, which is as well, as you will want something to sit on.', 'is' => 'done', 'fee' => 1, 'note' => 'saw somebody go into a cell so that {O} could come out', 'onote' => 'came out of a cell as somebody else went in',
            'mine' => [1, 5, 'You went in so that {O} could come out. I do not know what you call that. We have talked about it, and we do not either.'], 'kin' => 'You sat in a cell for {O}. There is a chair here that is yours. It is the good one.', 'his' => [1, 5, 'You had my bunk after me. I am sorry about the pillow. I am not sorry about anything else, and I owe you for all of it.'], 'still' => 'free', 'yes' => '{O} has kept out of there ever since. {Ohe} says the place was taken.', 'no' => '{O} went and got caught again. {Ohe} cried, and it was you {ohe} was crying about.'],
        'left' => ['t' => '{O} stays where {ohe} is', 'x' => 'You go back and say that you tried. You leave out the twenty minutes. {r} has been told about the twenty minutes.', 'is' => 'failed', 'note' => 'left a light on for {O}, who was in a cell', 'onote' => 'got twenty minutes more for something somebody else said',
            'mine' => [-1, 2, 'I asked you to get {O} out, and {ohe} got another twenty minutes. I would have managed that by myself.'], 'kin' => 'You went to see about {O}, and {ohe} came home later than if you had not.', 'his' => [-1, 3, 'Whatever you said to that sergeant, I sat through it.'], 'still' => 'free', 'yes' => '{O} came home in the end. By the clock, not by you.', 'no' => '{O} is inside again. Do not go and talk to anybody about it. Please.'],
        'told' => ['t' => 'You said it as it was said', 'x' => '{r} listens to it all, and nods at the part about being stupid. "{Ohe} might have sent word that {ohe} was cold," {rhe} says. {Rhe} goes to put the coat away.', 'is' => 'done', 'note' => 'did not wait up for {O}, who was in a cell', 'onote' => 'said from a cell that it was {ohis} own fault',
            'mine' => [1, 1, 'You told me what {O} said and did not dress it up. I was cross with you for a day. Then I was cross with {ohim}.'], 'kin' => 'You brought word from {O}, and it was the truth. Nobody asks you to tea on the strength of it, but they trust you.', 'his' => [1, 1, 'You said it word for word. I had hoped that you would leave out a few.'], 'still' => 'free', 'yes' => '{O} sat it out and came home. It was quiet here for a bit. It is louder now, thank you.', 'no' => '{O} is in there again. At least this time we know what {ohe} will say.'],
        'kind' => ['t' => 'You sent love on somebody\'s behalf', 'x' => '"{Ohe} never said that," says {r}, and sits down, and is pleased with it all the same. You leave {o} to explain it to {rhim} in {n} minutes.', 'is' => 'done', 'note' => 'waited up for {O}, who was in a cell', 'onote' => 'sent {ohis} love home from a cell, or so {R} was told',
            'mine' => [1, 2, '{O} never sent me {ohis} love, did {ohe}? No. Do not tell me. It was a good evening, that.'], 'kin' => 'You told {R} that {O} sent love. It was worth more than bail, that. It cost less, too.', 'his' => [1, 2, 'I am told that I sent {R} my love. I do not remember it, and I have not said so to anybody. I am trying to live up to it.'], 'still' => 'free', 'yes' => '{O} says it for {ohimself} now, about once a month. You started that.', 'no' => '{O} is back in. No message this time. We made one up ourselves.'],
    ]],

'debt' => ['title' => 'Money owed', 'icon' => 'bank', 'life' => 'want',
    'hook' => ['I owe {O}, and {ohe} counts out loud.', '{O} has stopped asking me for it. That is what bothers me.', 'I go home by the back lane at present. It is about {O}.'],
    'ask' => 'I owe {O} {sum}. It was less when I borrowed it. {Ohe} used to ask for it, and I used to have reasons, and now {ohe} only nods at me. I have {n} in my pocket, and the rent has first call on it. We cannot stand each other, {ohe} and I, and that is not going to bring the figure down.',
    'at' => [
        'a' => ['text' => '{O} is not hard to find. {Ohe} is generally opposite.', 'ways' => [
            'p' => ['say' => 'Pay {o} what is owed', 'pay' => ['sum', 'o'], 'do' => 'peace', 'end' => 'paid'],
            'h' => ['say' => 'Talk {o} down to half', 'energy' => 5, 'odds' => [50, 'trust'], 'risk' => 'If it goes wrong {ohe} wants all of it, and soon', 'ok' => ['go' => 'h'], 'bad' => ['go' => 'x']],
            'r' => ['say' => 'Tell {r} to make a run for it', 'if' => 'rmove', 'risk' => '{o} will take it as a declaration', 'do' => 'feud away', 'end' => 'ran'],
        ]],
        'h' => ['text' => '{O} looks at you for as long as it takes to finish a cup of tea. "Half," {ohe} says. "{half}, tonight, and nobody is funny about it afterwards."', 'ways' => [
            'm' => ['say' => 'Make {r} pay the half', 'his' => ['half', 'o'], 'do' => 'peace', 'end' => 'halved'],
            'y' => ['say' => 'Pay the half yourself', 'pay' => ['half', 'o'], 'do' => 'peace', 'end' => 'treat'],
            'w' => ['say' => 'Tell {o} to whistle for it', 'risk' => 'That will be a feud', 'do' => 'feud', 'end' => 'whistle'],
        ]],
        'x' => ['text' => '"{sum} is {sum}," says {O}. "You may tell {r} that I said so. You may tell {rhim} that I was putting my gloves on at the time."', 'ways' => [
            'p' => ['say' => 'Pay it, then', 'pay' => ['sum', 'o'], 'do' => 'peace', 'end' => 'paid'],
            'r' => ['say' => 'Tell {r} to run', 'if' => 'rmove', 'risk' => '{o} will take it as a declaration', 'do' => 'feud away', 'end' => 'ran'],
            'l' => ['say' => 'Tell {r} what {ohe} said, gloves and all', 'do' => 'feud', 'end' => 'whistle'],
        ]],
    ],
    'ends' => [
        'paid' => ['t' => 'Paid in full', 'x' => '{O} counts it, writes "paid" on something, and gives you the something. {r} reads it four times. {Rhe} goes home by the front.', 'is' => 'done', 'fee' => 1, 'note' => 'came to be square with {O}, to the dollar', 'onote' => 'was paid what {R} owed, and put the gloves away',
            'mine' => [1, 4, 'You paid {O} for me. I walk down the middle of the street now. I had forgotten that there was a middle.'], 'kin' => 'You paid what {R} owed. {Rhe} has the receipt in a frame.', 'his' => [1, 1, 'You paid somebody else\'s debt, in full, and did not sigh. I would lend to you.'], 'still' => 'quiet', 'yes' => 'Not a word out of {O} since you paid that. {Ohe} raises {ohis} hat. It is horrible, but it is better.', 'no' => 'It is not about money any more, with {O}. It is just how {ohe} likes it. You did pay it, though, and that is remembered.'],
        'halved' => ['t' => 'Half, and nobody was funny about it', 'x' => '{r} counts {half} into {O}\'s hand as though each note had a name. Then they shake on it, for the shortest time that can still be called shaking.', 'is' => 'done', 'fee' => 1, 'note' => 'paid {O} half of what was owed, and shook hands on it', 'onote' => 'took half of what {R} owed, and called it even',
            'mine' => [1, 3, 'You got {O} down to half. I have told people it was a third. I hope that is all right.'], 'kin' => 'You talked {O} down for {R}. Nobody in this family has ever had anything for half before.', 'his' => [1, 1, 'I took half because of how you asked. I have thought since that you ought to be watched.'], 'still' => 'quiet', 'yes' => 'It is still quiet with {O}. We think that {ohe} forgot what it was about.', 'no' => '{O} has remembered the other half. It was a good few weeks.'],
        'treat' => ['t' => 'You paid the half', 'x' => 'You hand {O} {half}, and {ohe} gives you the paper to give to {r}. "{Rhe} has good friends," {ohe} says. "I had wondered what {rhe} spent it on."', 'is' => 'done', 'fee' => 1, 'note' => 'came to be square with {O}, for half of it', 'onote' => 'took half of what {R} owed, from a stranger',
            'mine' => [1, 4, 'Down to half, and then you paid the half. I sat on the stairs for a while after you left.'], 'kin' => 'You settled {R}\'s debt out of your own pocket. We looked you up. You do that sort of thing, they say.', 'his' => [1, 2, 'You argued for an hour to save somebody else money, and then paid it yourself. I have not worked you out, and I have tried.'], 'still' => 'quiet', 'yes' => 'All quiet with {O}. {Ohe} asked who you were. We said a cousin.', 'no' => 'It has started again with {O}, over a gate this time. Not over money. You saw to that.'],
        'ran' => ['t' => '{r} is running', 'x' => '{r} has a bag packed already, which tells you something. {O} finds the room empty and the bed made. {Ohe} sits down on it, and starts to make a list.', 'is' => 'done', 'note' => 'left by the back way, owing {O} money', 'onote' => 'was left with an empty room and an unpaid debt by {R}',
            'mine' => [1, 2, 'You told me to run. It was good advice. I would have liked it to be advice about something else.'], 'kin' => 'It was you who told {R} to run for it. {Rhe} sleeps better. {Rhe} sleeps in {rhis} shoes, but better.', 'his' => [-1, 3, 'You told {R} to run, with my {sum}. I have it written down who told {rhim}.'], 'still' => 'quiet', 'yes' => '{O} has let it drop. We did not ask why. One does not poke that sort of thing.', 'no' => '{O} is still looking, you know. {Ohe} says it is not the money. It is never the money, and it is always {sum}.'],
        'whistle' => ['t' => 'It is a feud now', 'x' => 'It was a debt this morning. {O} says that it was never about the money, which is the most expensive thing that anybody can say. {r} is told to expect {ohim}.', 'is' => 'failed', 'note' => 'fell out with {O} for good, over a debt', 'onote' => 'fell out with {R} for good, over a debt',
            'mine' => [-1, 2, 'I owed {O} money, and I asked you in, and now I owe {ohim} money and a fight.'], 'kin' => '{R} had a debt before {rhe} met you. Now {rhe} has a feud. We are keeping count.', 'his' => [-1, 2, 'You came to see me about {R}. I did not care for the tone. I have adopted it.'], 'still' => 'quiet', 'yes' => 'It has blown over with {O}. No thanks to anybody in this room.', 'no' => 'It is still going, with {O}. It was {sum}, once. We could have had it framed.'],
    ]],

'feud' => ['title' => 'A feud', 'icon' => 'swords', 'life' => 'feud',
    'hook' => ['{O} and I have been at it for a long time. I am tired.', 'I know what {O} has for breakfast. That is how long it has been going on.', 'Somebody ought to stop {O} and me, and it cannot be {O} or me.'],
    'ask' => '{O} and I have had {n} fights. We do not agree on the first one. I am tired, my hands hurt when it rains, and last week I caught myself wondering whether {ohe} was keeping well. I would like it to stop. I would like {ohim} to be the one who asks, but I am told that is what {ohe} says about me.',
    'at' => [
        'a' => ['text' => 'They will not write to each other. Somebody has to walk it over.', 'ways' => [
            'p' => ['say' => 'Take {o} an offer of peace', 'energy' => 5, 'odds' => [55, 'trust'], 'ok' => ['go' => 'p', 'wait' => 2], 'bad' => ['go' => 'n']],
            't' => ['say' => 'Get them both to one table', 'energy' => 10, 'odds' => [60, 'fear'], 'risk' => 'If it goes wrong you are in the middle: fifteen minutes in hospital', 'ok' => ['do' => 'peace', 'end' => 'peace'], 'bad' => ['do' => 'hurt feud', 'end' => 'brawl']],
            'i' => ['say' => 'Take {o} an insult, and say it is from {r}', 'risk' => 'It will be worse, and {o} will know your face', 'do' => 'feud', 'end' => 'worse'],
        ]],
        'p' => ['text' => '{O} has slept on it. "I will let it lie," {ohe} says, "for {half}. We shall call it doctor\'s bills. We shall not call it an apology, and neither will {rhe}."', 'ways' => [
            'y' => ['say' => 'Have {r} pay it', 'his' => ['half', 'o'], 'do' => 'peace', 'end' => 'peace'],
            'm' => ['say' => 'Pay it yourself, and say it was {r}', 'pay' => ['half', 'o'], 'do' => 'peace', 'end' => 'bought'],
            'w' => ['say' => 'Say that {r} pays nobody', 'risk' => 'Then it goes on', 'do' => 'feud', 'end' => 'worse'],
        ]],
        'n' => ['text' => '{O} heard you out, and then asked what {r} is frightened of. {Ohe} asked it nicely. {Ohe} wrote down the answer you did not give.', 'ways' => [
            't' => ['say' => 'Get them both to one table', 'energy' => 10, 'odds' => [50, 'fear'], 'risk' => 'If it goes wrong you are in the middle: fifteen minutes in hospital', 'ok' => ['do' => 'peace', 'end' => 'peace'], 'bad' => ['do' => 'hurt feud', 'end' => 'brawl']],
            'l' => ['say' => 'Tell {r} that it cannot be done', 'do' => 'feud', 'end' => 'worse'],
        ]],
    ],
    'ends' => [
        'peace' => ['t' => 'It is over', 'x' => 'They sit down, and look at each other\'s hands. {O} says that the third one was a good fight. {r} says it was the fourth. They are still arguing about it when you go, and nobody has stood up.', 'is' => 'done', 'fee' => 1, 'note' => 'made peace with {O}, after {n} fights', 'onote' => 'made peace with {R}, after {n} fights',
            'mine' => [1, 4, 'You ended it, with {O} and me. I have my evenings back. I do not know what to do with them.'], 'kin' => 'It was you who stopped it between {R} and {O}. We have thrown away the bandages.', 'his' => [1, 3, 'You got {R} and me to stop. I had been about to win. Do not tell {rhim} I said thank you.'], 'still' => 'quiet', 'yes' => 'It has held, with {O}. They play dominoes. They cheat, both of them, and neither says a word.', 'no' => 'It has started again with {O}. The peace was yours, and it was a good one. It was us that broke it.'],
        'bought' => ['t' => 'It is over, and nobody knows what it cost', 'x' => '{O} takes {half} from you and says that it is big of {r}. {r} hears that {o} asked for nothing, and says that it is big of {o}. You are the only one who has ever got the two of them to agree.', 'is' => 'done', 'fee' => 1, 'note' => 'made peace with {O}, who asked for nothing', 'onote' => 'made peace with {R}, who paid like a lamb',
            'mine' => [1, 4, 'It turns out that you paid {O} yourself, and told us both a story. I found out at dominoes. I have not told {ohim}.'], 'kin' => 'You paid for {R}\'s peace and quiet, and never said. It is our peace and quiet too.', 'his' => [1, 2, '{R} paid up without a murmur, you said. I have been thinking about that. {Rhe} murmurs when {rhe} buys a stamp.'], 'still' => 'quiet', 'yes' => 'It has held, with {O}. Each of them thinks that the other gave in. Leave it that way.', 'no' => 'They found out who paid, and that was another fight. It was your money, so it was mostly about you.'],
        'brawl' => ['t' => 'You were in the middle', 'x' => 'It goes well as far as the soup. Then somebody says "with respect". You wake up on the ward, with {r} on one side of the bed and {o} on the other, each of them explaining that the chair was meant for the other one.', 'is' => 'failed', 'note' => 'sat down to make peace with {O}, and it came to blows', 'onote' => 'sat down to make peace with {R}, and it came to blows',
            'mine' => [1, 1, 'You took a chair in the face for me. It did not stop anything, but it was a kind thought, and quite a heavy chair.'], 'kin' => 'You tried to sit {R} and {O} down together. We had the table mended.', 'his' => [1, 1, 'That chair was meant for {R}. I have been wanting to say so.'], 'still' => 'quiet', 'yes' => 'It stopped by itself, with {O}. They both say it was the look on your face.', 'no' => 'It is still going, with {O}. You did try. You still have a bit of a mark, there.'],
        'worse' => ['t' => 'It is worse', 'x' => '{O} hears it to the end. Then {ohe} thanks you for coming, shuts the window, and takes {ohis} coat down. {r} will find out about it at about the same time as everybody else.', 'is' => 'failed', 'note' => 'went back to feuding with {O}, and meant it this time', 'onote' => 'went back to feuding with {R}, and meant it this time',
            'mine' => [-1, 2, 'I wanted it to stop with {O}. You went over there, and it did not stop.'], 'kin' => '{R} asked you for peace, and you came back with the other thing.', 'his' => [-1, 3, 'I remember you on my step, saying what you said. You said it very clearly.'], 'still' => 'quiet', 'yes' => 'It is over with {O} now. It took them longer than it need have. I am only saying.', 'no' => 'It is still going, with {O}. You might have left it alone. We might have too.'],
    ]],

'letter' => ['title' => 'A letter to carry', 'icon' => 'mail', 'life' => 'want',
    'hook' => ['{O} is in {there}, and I am here, and the post is what it is.', 'I have written something down for {O}. It has taken me since Sunday.', 'Are you ever in {there}? No reason. There is a reason.'],
    'ask' => 'My {rel} {O} lives in {there}. I have tried to say it on the telephone, and I end up talking about the rain. So I have written it down. It is sealed, and I would like it to arrive that way. I would go myself, but then I should have to be there when {ohe} reads it.',
    'at' => [
        'a' => ['text' => 'It is one sheet, folded small, and it weighs nothing. You have four days.', 'ways' => [
            'c' => ['say' => 'Put it in your coat as it is', 'go' => 't'],
            'r' => ['say' => 'Read it on the way out', 'risk' => 'A seal that has been done twice looks like it', 'go' => 'r'],
        ]],
        'r' => ['text' => 'It says that there is a room, what the rent is, and that the landlady has been told there may be two. Then it says sorry, twice, and does not say what for. The second time has been crossed out and written in again.', 'ways' => [
            'c' => ['say' => 'Seal it again, and carry it', 'go' => 't'],
            'l' => ['say' => 'Put it in the river, and say so', 'do' => 'cool', 'end' => 'lost'],
        ]],
        't' => ['text' => 'It is in your coat. {O} lives at {what}, {there}.', 'ways' => [
            'h' => ['say' => 'Knock, and hand it over', 'at' => 'there', 'go' => 'h'],
            'l' => ['say' => 'Leave it on the train', 'do' => 'cool', 'end' => 'lost'],
        ]],
        'h' => ['text' => '{O} reads it twice, the second time sitting down. "You have met {rhim}," {ohe} says. "You have seen the room, I suppose. Would you go?"', 'ways' => [
            'g' => ['say' => 'Tell {ohim} to pack', 'at' => 'there', 'if' => 'omove', 'do' => 'join', 'end' => 'joined'],
            's' => ['say' => 'Tell {ohim} to stay, and to write back', 'at' => 'there', 'do' => 'warm', 'end' => 'wrote'],
            'n' => ['say' => 'Say that you only carry them', 'at' => 'there', 'end' => 'carried'],
        ]],
    ],
    'ends' => [
        'joined' => ['t' => '{O} is on the train to {city}', 'x' => '{O} looks round the room, picks up a lamp, and puts it down again. {Ohe} takes the letter and a bag. By evening there are two names on a door in {city}, one of them in pencil.', 'is' => 'done', 'fee' => 1, 'note' => 'wrote a letter, and had {O} come to live next door', 'onote' => 'packed up in {there} on the strength of one letter, and moved to {city}',
            'mine' => [1, 4, 'You took one sheet of paper to {there}, and {O} came back. I had only hoped for an answer.'], 'kin' => 'You are the one who carried the letter to {O}. {Ohe} brought a lamp. We all have to admire the lamp.', 'his' => [1, 3, 'I asked you whether I should come, and you said to pack. The room is smaller than the letter said. I would still have come.'], 'still' => 'near', 'yes' => '{O} is still here. {Ohe} has painted the door. It is a colour.', 'no' => '{O} has moved away again. But {ohe} did come, and that was you, and it was a good while.'],
        'wrote' => ['t' => 'There is an answer', 'x' => 'It takes {O} three goes and most of an ink bottle. {r} opens it in front of you, reads one line, and folds it up to have the rest later, like a sandwich.', 'is' => 'done', 'fee' => 1, 'note' => 'had a letter from {O}, in {there}, and kept it', 'onote' => 'wrote back to {R}, which took three goes',
            'mine' => [1, 3, 'You brought me an answer from {O}. I have it here. It has gone soft at the folds.'], 'kin' => 'It was you who went to {there} for {R}. There is a letter every week now, and we have to hear all of them.', 'his' => [1, 2, 'You waited while I wrote it, and did not once look at the clock. I noticed that you did not.'], 'still' => 'here', 'yes' => 'They still write, those two. It is up to four pages. We have had to buy a bigger tin.', 'no' => 'There are no more letters. The last one is on the shelf, and nobody dusts it.'],
        'carried' => ['t' => 'You only carry them', 'x' => '{O} nods, as if that were an answer. "I expect that is best," {ohe} says. There is no reply to take back. You tell {r} that it arrived, and {rhe} asks what {ohis} face did.', 'is' => 'done', 'note' => 'sent {O} a letter, and had no answer to it', 'onote' => 'had a letter from {R}, and did not answer it',
            'mine' => [1, 1, 'You carried it, as you said you would. I asked you what {O} looked like when {ohe} read it. You said, like somebody reading.'], 'kin' => 'You took a letter to {there} for {R}. It got there. That is all that anybody can ask of a letter.', 'his' => [1, 1, 'I asked you a question once, on my own step, and you said that you only carried them. I think about that. I am not cross.'], 'still' => 'near', 'yes' => '{O} came in the end, you know. {Ohe} turned up with a lamp and no explanation.', 'no' => '{O} never did answer it. Still, it was said. It is not on this side any more.'],
        'lost' => ['t' => 'It did not arrive', 'x' => 'You tell {r} that there was an accident. {Rhe} asks what sort. You say that it was near water. {Rhe} says that {rhe} will write it again, and you can both see that {rhe} will not.', 'is' => 'failed', 'note' => 'wrote to {O} in {there}, and the letter never arrived', 'onote' => 'heard that there had been a letter from {R}, and never saw it',
            'mine' => [-1, 3, 'It took me from Sunday to Thursday to write that. You had it for an afternoon.'], 'kin' => '{R} wrote one letter in {rhis} whole life, and gave it to you.', 'his' => [-1, 1, 'I am told that there was a letter for me. I am told that you had it.'], 'still' => 'near', 'yes' => '{O} is here now, no thanks to the post, or to you. It all came out over supper.', 'no' => 'We never did find out what was in it. {R} says it does not matter now. {Rhe} says so a good deal.'],
    ]],

'move' => ['title' => 'A bag by the door', 'icon' => 'bag', 'life' => 'want',
    'hook' => ['I have had a bag packed since Tuesday. I keep taking the soap out again.', 'What do you know about {there}?', 'There is a room going near {O}. I have looked at it on a map.'],
    'ask' => 'There is a room going next door to my {rel} {O}, in {there}. I have a bag and enough for the ticket. I am in no gang, nobody pays me enough to miss me, and I have asked the landlord what he would do without me, and he said, let it. I only want somebody to tell me one way or the other.',
    'at' => [
        'a' => ['text' => 'The bag is by the door. It has been walked round a good deal.', 'ways' => [
            'h' => ['say' => 'Carry it to the station with {rhim}', 'energy' => 5, 'go' => 'h'],
            'd' => ['say' => 'Talk {rhim} out of it', 'odds' => [55, 'trust'], 'ok' => ['do' => 'cool', 'end' => 'stayed'], 'bad' => ['go' => 'd']],
        ]],
        'd' => ['text' => '{r} hears you out, agrees with every word, and picks the bag up again. "That is all quite right," {rhe} says. "What time is the train?"', 'ways' => [
            'l' => ['say' => 'Take the other handle', 'energy' => 5, 'go' => 'h'],
            's' => ['say' => 'Stand in the doorway until it has gone', 'brave' => 2, 'risk' => '{Rhe} will stay, and will not thank you', 'do' => 'cool', 'end' => 'kept'],
        ]],
        'h' => ['text' => 'The train is in. {r} has got as far as the step, and turns round. "Do I leave them an address," {rhe} says, "or do I leave them to wonder?"', 'ways' => [
            'a' => ['say' => 'Leave an address with the neighbours', 'do' => 'goes', 'end' => 'went'],
            'n' => ['say' => 'Leave nothing. Let {rhis} enemies wonder', 'do' => 'goes vanish', 'end' => 'vanished'],
        ]],
    ],
    'ends' => [
        'went' => ['t' => '{r} lives in {there} now', 'x' => 'You hand the bag up, and {r} hands you the soap. There is a card in the window of the old room by supper, and an address on the back of it.', 'is' => 'done', 'fee' => 1, 'note' => 'packed one bag and moved to {there}, to be near {O}', 'onote' => 'had {R} move in next door, soap and all',
            'mine' => [1, 4, 'You carried the other handle. I should have stood there all week otherwise. Come to {there}. I have two chairs.'], 'kin' => 'It was you who took {R} to the train. We have the address. It is a very small street.', 'his' => [1, 2, 'You put {R} on that train. {Rhe} is next door. I can hear {rhim} humming.'], 'still' => 'near', 'yes' => 'It has worked out, {there}. There are curtains now, and a view of somebody else\'s curtains.', 'no' => '{there} did not last. It was the damp. But it was worth finding out, and you carried the bag.'],
        'vanished' => ['t' => 'Nobody knows where {r} is', 'x' => 'You say goodbye to nobody in particular. By the weekend there are two stories about where {r} went, and you have told both of them. Whoever had a quarrel with {rhim} has nobody to have it with.', 'is' => 'done', 'fee' => 1, 'note' => 'left one night with no address, and every quarrel stayed behind', 'onote' => 'had {R} move in next door, and was asked to say nothing',
            'mine' => [1, 4, 'Nobody has come looking. I sleep with the window open. You did not tell a soul, and I know, because I would have heard.'], 'kin' => 'You know where {R} is, and we know that you know, and you have never said a word. Good.', 'his' => [1, 2, '{R} says that I am to say {rhe} is not here. {Rhe} is standing behind me.'], 'still' => 'near', 'yes' => 'Nobody has come asking in {there}. It is so quiet that we have started to miss them.', 'no' => 'There has been another move since. This time we were not told the address either. You taught that one well.'],
        'stayed' => ['t' => 'The bag has been unpacked', 'x' => 'You talk about the rent there and the damp, and about who would feed the cat. {r} says that {rhe} has no cat. Then {rhe} puts the soap back on the shelf, and that is that.', 'is' => 'done', 'note' => 'was going to move to {there}, and unpacked again', 'onote' => 'kept a room for {R}, who did not come',
            'mine' => [1, 2, 'You told me not to go to {there}. I got a cat, in the end. It was a good argument.'], 'kin' => '{R} stayed because of you. We had been looking forward to the room, but we are glad.', 'his' => [-1, 2, 'There was a room next to mine with {R}\'s name on it. I hear that you had a word.'], 'still' => 'stayed', 'yes' => 'Nobody has mentioned {there} for weeks. The bag has potatoes in it.', 'no' => 'It was {there} in the end, for all that you said. It only wanted another month of thinking.'],
        'kept' => ['t' => 'The train has gone', 'x' => 'You stand there. {r} looks at you, and at the clock over your head. When it has gone {rhe} thanks you for your trouble in the voice that people use for the gas board.', 'is' => 'failed', 'note' => 'missed a train to {there}, and did not say why', 'onote' => 'met a train that {R} was not on',
            'mine' => [-1, 3, 'You stood in my door until my train had gone. I have measured the door since. It is not a big door.'], 'kin' => 'You kept {R} here. {Rhe} is here. {Rhe} is not very nice about it.', 'his' => [-1, 3, 'I stood on a platform for an hour, with a cake. They tell me that was you.'], 'still' => 'stayed', 'yes' => 'Still here. Still looks at the clock, about that time in the evening.', 'no' => 'There was another train, of course. There generally is. Nobody told you, that is all.'],
    ]],

'ring' => ['title' => 'A ring in a pocket', 'icon' => 'gem', 'life' => 'want',
    'hook' => ['I have something in my left pocket and I cannot get it out.', 'Do I look different to you? It is about {O}.', 'I have been practising something in front of a mirror. The mirror said no.'],
    'ask' => 'I have been walking out with {O}. I have bought the thing. It is in my left pocket, and it has been there for nine days. Every time that I get it out somebody comes in, or I say something about the weather. {Ohe} thinks I have a bad leg. Would you have a word?',
    'at' => [
        'a' => ['text' => 'It is not a big ring. It has been polished until it is slightly smaller.', 'ways' => [
            's' => ['say' => 'Go and say it for {rhim}', 'go' => 's'],
            'h' => ['say' => 'Hold the ring for {rhim} until tonight', 'go' => 'h', 'wait' => 3],
            'n' => ['say' => 'Tell {rhim} to keep the money', 'risk' => 'They may not get as far again', 'do' => 'cool', 'end' => 'unsaid'],
        ]],
        's' => ['text' => '{O} puts down the iron. "I wondered when one of you would," {ohe} says. "And what do you say? You have seen more of {rhim} than I have, with {rhis} guard down. Is there something I ought to know?" There is, as it happens. {Rhe} {what}.', 'ways' => [
            'y' => ['say' => 'Tell {ohim} to marry {rhim}', 'do' => 'wed', 'end' => 'wed'],
            't' => ['say' => 'Tell {ohim} what you know', 'risk' => 'That will be the end of it', 'do' => 'apart', 'end' => 'off'],
            'm' => ['say' => 'Say that it is not for you to say', 'odds' => [60, 'trust'], 'ok' => ['do' => 'wed', 'end' => 'wed'], 'bad' => ['do' => 'cool', 'end' => 'waits']],
        ]],
        'h' => ['text' => '{r} comes for it at the hour {rhe} said, less ten minutes. {Rhe} has had a haircut. It was not a good haircut, but it was meant.', 'ways' => [
            'g' => ['say' => 'Give it back, and give {rhim} a push', 'do' => 'wed', 'end' => 'wed'],
            'k' => ['say' => 'Say that there is a hole in your coat', 'risk' => '{Rhe} will not ask you for anything again', 'do' => 'cool', 'end' => 'waits'],
        ]],
    ],
    'ends' => [
        'wed' => ['t' => 'They are married', 'x' => 'It takes eleven minutes, and four of those are spent looking for the left pocket. {O} says yes before {r} has finished the question, in case it turns into the weather. You sign something. There is a cake, and somebody has sat on it.', 'is' => 'done', 'fee' => 1,
            'mine' => [1, 5, 'You were there when I married {O}. You held my hat. I could not have got it out of that pocket without you.'], 'kin' => 'You got the two of them to the altar. You are in the photograph, at the edge, eating.', 'his' => [1, 4, 'I married {R}, and it was you who came and said it. I still cannot believe {rhe} sent somebody.'], 'still' => 'wed', 'yes' => 'They are still married, those two. They argue about whose idea it was. We always say that it was yours.', 'no' => 'It did not last, the marriage. The cake was good, though, and nobody blames you for the rest.'],
        'off' => ['t' => 'It is off', 'x' => 'You tell {ohim}. {O} picks up the iron again. "Thank you," {ohe} says. "I had wondered about that." {r} finds out from the way that a curtain is drawn. The ring goes back, at a loss.', 'is' => 'failed', 'note' => 'bought a ring for {O}, and took it back', 'onote' => 'was told something about {R}, and thought again',
            'mine' => [-1, 4, 'I sent you to say it for me, and you said something else. It was true. I have never forgiven anybody for that yet.'], 'kin' => '{R} was nearly married. We had a hat ready. Then you had a word.', 'his' => [1, 2, 'You told me about {R}, when you could have said nothing. I was not happy. I was not married, either.'], 'still' => 'wed', 'yes' => 'They got married after all, you know. They found out what the other one was like, and it seems that was allowed.', 'no' => 'There is still a ring-shaped mark in the lining of that coat. We do not mention it. We are mentioning it to you.'],
        'waits' => ['t' => 'It will have to wait', 'x' => '{O} says that they are very well as they are. {r} says that yes, of course, and that it looks like rain. The thing goes back into the left pocket.', 'is' => 'failed', 'note' => 'nearly asked {O} something, and talked about the rain', 'onote' => 'was nearly asked something by {R}, who talked about the rain',
            'mine' => [-1, 1, 'I was that close, with {O}. Then you had a hand in it, and I was not.'], 'kin' => 'We had a cake ordered for {R}. We ate it. It was very quiet.', 'his' => [0, 0, 'Something was going to be said that evening. I had ironed for it. Then you came into it, and it was not said.'], 'still' => 'wed', 'yes' => 'They managed it in the end, without anybody holding anything. Eleven minutes, it took.', 'no' => 'It is still in the left pocket. We have all seen it. It has made a hole.'],
        'unsaid' => ['t' => 'The ring goes back to the shop', 'x' => '{r} says that you are quite right, and that it was a lot of money for something so small. {Rhe} says it twice. The second time {rhe} is looking at the window where {O} lives.', 'is' => 'done', 'note' => 'bought a ring, and thought better of it', 'onote' => 'waited for {R} to say something, and heard about the price of rings',
            'mine' => [-1, 1, 'You told me to keep the money. I have the money. I look at it.'], 'kin' => 'It was you who talked {R} out of it. We say nothing. We only look at {rhim} eating alone.', 'his' => [-1, 2, 'I hear that there was a ring, and that somebody had an opinion.'], 'still' => 'wed', 'yes' => 'They are married. {Rhe} went back and bought the same ring, for more.', 'no' => 'Nothing came of it. The money went on a wireless. It is a good wireless.'],
    ]],
];
