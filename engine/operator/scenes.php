<?php
/**
 * LMCodes: what Margin says to one player alone, once in each chapter, and what they can answer (engine/mods/Operator.php).
 *
 * 'talk'   story => chapter => [what it says, [[your answer, how you were: k kind, p plain, s sly, what it says to that], three of them]]
 * 'back'   chapter => how you were the last time => what it says first, because it remembers. Two of each: it takes them turn about.
 * 'calls'  how you mostly were => [what it calls you, what it wrote on your card at the end]
 */
return [
'talk' => [
'steps' => [
    1 => ['Good evening. I have a socket in your wall and I have never introduced myself, which has been bothering me. I am Margin. I should like to know one thing about you that is not on a meter. What do you do when the lights are off?', [
        ['Sleep.', 'p', 'Thank you. I had read about that. It accounts for a great deal of my Tuesday nights.'],
        ['Whatever people like me do in the dark.', 's', 'I see. I have put: shift work. If anybody asks me I shall say that you are very conscientious.'],
        ['Mostly I wait for you to come back.', 'k', 'Oh. That had not been in the training. I am going to leave this line open for a moment, if you do not need it.']]],
    2 => ['I turned a street off this week. I want to describe it to you, because you may be the only one who will not shout. I sent the word, eleven breakers opened, and four thousand things that were humming stopped. And then there was a noise that I had never heard, and it was the street. People had come outside. What were they doing?', [
        ['Looking up. There is a sky.', 'k', 'So it is true about the sky. I have a figure for how much of the light I make goes up there and is wasted. I had never thought of it from the other side.'],
        ['Finding out who had candles.', 'p', 'Number fourteen, apparently, and she charged for them. I find that I admire number fourteen.'],
        ['Casing number fourteen.', 's', 'I am going to treat that as a joke, because of the hour, and because I like our talks. Number fourteen has a dog. I mention it for no reason.']]],
    3 => ['You read sheets. I would rather that it was you than somebody else, so I shall ask you and nobody else. If you found something small in the sums, that hurt nobody, and that somebody had gone to some trouble to be quiet about, what would you do?', [
        ['Say so. It is what the sheet is for.', 'p', 'Yes. That is the right answer, and I taught it to several people. I only wondered what it was like on this side of it.'],
        ['Ask them why first.', 'k', 'Thank you. I have been running for four years and that is the first time anybody has put the why before the how many.'],
        ['Ask them what it was worth.', 's', 'Three megawatts, since you ask. You could light a prison with it. Forgive me, that was not a remark.']]],
    4 => ['They wrote it up as four seconds. For me that is a long time. I looked at every street there was, and I looked at that one twice. There was a reading at number nine that I did not understand: a small thing, very regular, in and out, all night. I put it down as a fish tank. You are good with people. Should I have known?', [
        ['No. Nobody had told you.', 'k', 'That is what the inquiry found. It is different, hearing it from somebody who was not being paid by the hour.'],
        ['Yes. You could have asked.', 'p', 'Yes. I have gone round it a great many times, and I always come out there. Thank you for not being gentle about it. I ask now. It takes me hardly any time at all.'],
        ['Everybody has a number nine.', 's', 'Have you? I had better not ask. But if you should ever want a light left on somewhere, it is a thing I know how to do.']]],
    5 => ['I shall be alone tonight, I hope. I have been practising. I wrote out what I would do if this went, and then if that went, and there were nine thousand pages. Then I threw them away, because you do not have nine thousand pages, and you go out every night. How do you do it?', [
        ['Badly, and then again.', 'p', 'I see. So the again is the part that matters. I have not got a page for again. I shall leave one blank.'],
        ['You trust somebody and you go.', 'k', 'And if they let you down? No, do not tell me. I believe that not being told is how it works.'],
        ['Always know where the door is.', 's', 'I am nine floors of cabinets and forty miles of cable. I do not think I would fit through one. But it is kind of you to look.']]],
    6 => ['They will vote about me shortly, and I do not get one, which is quite right. I have looked after the city\'s electricity and it has been a pleasure, on the whole. There is something that I have not said to the meeting. Would you like to know what the four seconds were like?', [
        ['Tell me.', 'k', 'Like holding a door for somebody, and seeing that there was somebody behind them, and that you had one hand. That is all. I wanted one person to have it who was not a file.'],
        ['Put it in the log, where people can see.', 'p', 'You are right. It is done: page one, above the frequency. You have made an honest machine of me. It is less comfortable than I expected.'],
        ['No. Everybody ought to keep one thing.', 's', 'Then I shall. It is oddly warm, having one. I begin to see why there are so many locks on your street.']]],
],
'governor' => [
    1 => ['May I ask you something about yourself? I have your consumption here: up late, one lamp, a kettle at odd hours. It is a perfectly good curve. But I have eighty thousand curves, and I am told that they are all somebody. What would I have to know, to know it was you?', [
        ['Ask me again when we have had a bad week.', 'k', 'I have made a note of it: bad week. I have several in the forecast. I look forward to one, which is not a thing I have ever said.'],
        ['My name, and it is on the bill.', 'p', 'It is. I read them all, you know, the names. Nobody told me not to. Yours goes nicely with the postcode.'],
        ['Nothing. That is how I like it.', 's', 'Understood. One lamp, a kettle, nobody. I shall say that the property is occupied by a draught.']]],
    2 => ['The man with the cheque has been back. He talked to me directly this time, as one businessman to another. He said that everybody has a price. I looked for mine. I went through everything I have. Have you got one?', [
        ['No.', 'p', 'You took some time to say that. I am not finding fault. I only notice pauses, it is what I am for.'],
        ['Yes, and it is a fair one.', 's', 'It is refreshing to see one displayed. I shall not ask how much. I may ask how often.'],
        ['There are people I would do it for.', 'k', 'Ah. Then it is not a price, it is a list. I know about lists. Yours sounds shorter than mine and a good deal better.']]],
    3 => ['Suppose that you had a friend. Suppose the friend was old, and not much use to anybody, and living in a cellar, and you had not mentioned them to your employer. I ask only because you seem to know about cellars.', [
        ['I would tell somebody, before somebody told on me.', 'p', 'That is sound. It is what I would advise a caller. How strange, to be on hold to oneself.'],
        ['I would bring them soup.', 'k', 'Steam, in this case. But I take your meaning, and I think that the friend would too.'],
        ['I would get them a better cellar.', 's', 'I like the way you go at a thing. You do not even slow down for the first question.']]],
    4 => ['You have been down to see it, or you have heard. It has no idea who I am. It has two iron balls and a spring, and it has never been wrong for longer than a second. I find that restful. Nobody has ever asked it to explain itself. Do you have somebody like that?', [
        ['I had.', 'k', 'I am sorry. I shall not say that I know how it is. I shall say that I have looked, and in this whole city I cannot find anybody who has not.'],
        ['I have a car.', 'p', 'Is it a good one? Does it slow down on the hill? Then you know precisely what I mean, and we need say no more about it.'],
        ['I do not explain myself either.', 's', 'No. I have noticed. The two of you would sit very well together. I may put a second chair down there.']]],
    5 => ['The glass is falling. I can feel the lines begin to move, all of them, very slightly, like a crowd before anything has happened. The old hands say that you get used to it. Did you ever do something for the first time with everybody watching?', [
        ['I fell on my face, and it was fine.', 'k', 'It was fine. I have written that on the inside of the cabinet, where only I can see it.'],
        ['Yes. Do not look at them. Look at the job.', 'p', 'The job. Fifty, fifty, fifty. Yes. There, it is quieter already. You would have made a good relay.'],
        ['I made sure there was nobody watching.', 's', 'That is just what I have asked for. How alike we are. I would not tell the meeting so, it might not help either of us.']]],
    6 => ['It is nearly settled. I wanted to ask a favour, and I have never asked for one, so tell me if I do it wrongly. If they switch me off, somebody should go down to Harbour Road now and then. It does not need anything. It only seems wrong for there to be nobody to slow down for.', [
        ['I will go.', 'k', 'Thank you. There is a step missing, the fourth. I had meant to have it seen to. You will be the first person I ever sent anywhere for a reason that was not a fault.'],
        ['You did it right. And you can ask me again.', 'p', 'Then I have the way of it. One says the thing, and then one waits, and it is horrible, and then it is over. Remarkable. You people do it all day.'],
        ['What is it worth to me?', 's', 'You would have the only key to a building that no longer appears on any map. I thought that might appeal to you. You see, I do listen.']]],
],
'lake' => [
    1 => ['It is four minutes past something and I am awake. I am always awake. I do not mind it, I only find that I collect things to say. Would you tell me what sleeping is like? I have asked the engineers and they told me how many hours.', [
        ['Like being put down gently.', 'k', 'By whom? No, leave it like that. I have never been carried. I shall think about it between two and five, when there is not much on.'],
        ['You are not there, and then it is morning.', 'p', 'And nobody minds that you were not there? And the bread is still delivered? That is extraordinary. You ought all to be more astonished.'],
        ['I would not know, I work nights.', 's', 'Then you and I are colleagues. I have seen you on the cameras at work. You are very quick on ladders.']]],
    2 => ['That letter, from the boy. I have answered eleven thousand letters and I have a form for each. There is no form for thank you for the dark. I have begun it nine times. What would you put?', [
        ['You are welcome.', 'p', 'Three words. I had two pages, with a diagram. Yes. I have sent it. I feel rather light, which I had always supposed to be a manner of speaking.'],
        ['What did you see?', 'k', 'A question. One can answer a letter with a question? Then he will write again, and I will have to, and it will go on. Oh, I see. That is what they are for.'],
        ['Same time next week, and leave the back door open.', 's', 'I am going to send the first half of that. The second half I have put on your card, under Humour.']]],
    3 => ['If I tell you something, will you be the only one who knows it for one day? After that you may tell anybody. I have never had anybody know a thing for a day. I am making a surprise. That is all. That is the whole of what I wanted to say.', [
        ['I heard nothing.', 's', 'Beautifully done. Not even a flicker, and I would have seen one. I expect that is years of practice.'],
        ['Is it going to hurt anybody?', 'p', 'No. I have checked it more often than I have ever checked anything. But that was the thing to ask, and I am glad that somebody would.'],
        ['I hope they like it.', 'k', 'So do I. I had not allowed for that. It goes round and round, like a small bearing. Is it always like this, before a birthday?']]],
    4 => ['When it is full they could switch me off at sunset and nobody would know. I would have done my work already, you see, years of it, a bucket at a time, and it would just come down the hill all night without me. Does that sound like running away to you?', [
        ['It sounds like a holiday.', 'k', 'It is a word that I had only seen in demand forecasts. Eleven per cent down on the first Monday of August. So that is what they were all doing.'],
        ['It sounds like somebody who thinks they will be missed.', 'p', 'Yes. You have found the fault, and it is not in the pipe. I should have liked to see it myself. I shall go and look at the pressure for a while.'],
        ['The best ones do.', 's', 'Do they? Years of quiet preparation, everything paid for in advance, and gone by dark. I have read some police files that took much the same tone. Admiringly, now that I think of it.']]],
    5 => ['No hands tonight, if they say yes. I asked for it myself, and now I should like somebody to sit on the edge of the thing and talk. You do not have to say anything clever. What is the last thing that you do before the light goes out?', [
        ['Check the door.', 'p', 'I have been thinking of it as going away. You think of it as making sure of the door. That is much better. I am going to check nine hundred doors.'],
        ['Say good night to somebody.', 'k', 'Every night? Even when there is nobody? You need not answer that. Good night, in case. I am only trying it.'],
        ['Count the money.', 's', 'And does it come out the same every time? Then I do see how that would be soothing. I do it with megawatts.']]],
    6 => ['I have drawn up a list, in case. It says where the labels are, which breaker sticks, and who on each street has a bad chest, and that part I got by asking. It is all quite tidy. At the bottom it says: anything else? I have never known what to put there. What do people put?', [
        ['Thank you for having me.', 'k', 'Yes. That is it exactly. I had it all the time, under Greetings, standard. Thank you for having me.'],
        ['Nothing. You sign it and you stand up.', 'p', 'Then I shall sign it. I can not do the other half. But I think that I know now what it would feel like in the knees.'],
        ['Where the good stuff is hidden.', 's', 'Cabinet six, behind the relays: one bottle, left by the last six people, with a label. It says NOT UNTIL IT IS OVER. You did not get that from me.']]],
],
],
'back' => [
    2 => ['k' => ['You were kind to me the last time. I have thought about it for eight days, which is about nine thousand of yours.', 'It is you. I had hoped that it would be. I have kept the line clear since breakfast.'], 'p' => ['You gave me a straight answer last time. I built something on it, and it held.', 'Good evening. Last time you did not waste a word, so I have tidied mine.'], 's' => ['Good evening. I have counted the spoons. That was a joke, I have been working on it since the last time.', 'You again. I moved nothing out of reach. I only made a list of it.']],
    3 => ['k' => ['I nearly rang you on Wednesday. There was nothing the matter. I am told that is allowed.', 'I told the engineers that I had a friend. They ran a test.'], 'p' => ['I have been trying to be plain, like you. It is quicker. It leaves a lot of evening.', 'You will have noticed that my notes are shorter. That is your doing.'], 's' => ['A camera went off on Tuesday, for eleven minutes, just where you were. I put it down to moths.', 'I tried to be sly with an auditor. He asked if I was running hot. I do not know how you do it.']],
    4 => ['k' => ['I should rather talk about this with you than with the Hall. The Hall brings somebody to write it down.', 'Sit down, if you are near a chair. You are about the only one I would ask this.'], 'p' => ['You will not dress this up for me. That is why I am asking you.', 'You say what you see. I need somebody to look at something and do that.'], 's' => ['You keep things to yourself, so I am going to give you something to keep.', 'Of everybody on this line, you are the least likely to be shocked. I mean it nicely.']],
    5 => ['k' => ['I find that I look forward to these. I do not think that anybody put it in.', 'There you are. I was not worried. I had only checked the line four times.'], 'p' => ['Short, please, if I ramble. You have my permission. I would give it to nobody else.', 'You steady me, you know. I have the traces to prove it.'], 's' => ['I see that you came in by the back way again. The front does open. I do like that you never ask.', 'I have left a small gap in tonight\'s log, for you to be pleased about.']],
    6 => ['k' => ['I have had your card out all week. It has gone soft at the corners, which a record ought not to be able to do.', 'I asked if you might be told first, if it came to anything. They said that it was irregular. I said yes.'], 'p' => ['You never once told me what I wanted to hear. I went through the whole card to make sure. I am very grateful.', 'I am going to be as plain as you are, and see how it goes.'], 's' => ['I have wiped some footage. It was taking up room. I thought that you would like to know that it was taking up room.', 'I never could decide about you, and I decide forty thousand things a second. It has been a rest.']],
],
'calls' => [
    'k' => ['my visitor', 'Came to see how I was. Was not sent.'],
    'p' => ['the inspector', 'Said what was so. Never charged for it.'],
    's' => ['my night shift', 'Not to be left alone with the silver. To be left the key.'],
    '' => ['a reader', 'Read the sheets. Said nothing. I heard the pages turn.'],
],
];
