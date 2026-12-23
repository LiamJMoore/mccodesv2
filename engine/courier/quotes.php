<?php
/**
 * LMCodes: the night desk rings. What she asks, and the answers there are to give; which kind of news gets which is MCC_PRESS_SETS
 * in engine/mods/Cuttings.php. Nobody types an answer, so nobody has to read one before it is printed.
 *
 *   sets    set => ['ask' => what she says after reading the line out, 'proud' => answers, 'sly' => answers]
 *   none    what is printed for somebody who had no comment; {who} is the player
 *   said    how a quotation is handed over; {who} said {quote}
 *   thanks  what she says when she has it: proud, sly, none
 */
return [
    'sets' => [
        'robbery' => [
            'ask' => ['I am not asking whether it was you. I am asking how it felt.', 'Three people have rung to say it was them. You have not. That is how I know. Anything to say?', 'I have space for one sentence from somebody who was there. Were you there?', 'My editor wants a quotation. I want to know how you got past the door. Give me whichever is legal.'],
            'proud' => ['We planned it properly, and it went properly. That is all there is to it.', 'They said that place could not be done. They should have asked me first.', 'I have waited a long time to see that door from the inside.', 'It was the best night of my life, and I have had one or two.', 'Tell them to buy a better lock. I will know what to do about it.'],
            'sly' => ['I was at home with a book. It was a long book, and a heavy one.', 'I have never been in the place. The carpet is very nice, I am told.', 'If somebody has mislaid some money, I hope that they find it.', 'I only heard about it from my tailor, who was measuring me for a suit at the time.', 'It is a terrible thing, and very neatly done.']],
        'blunder' => [
            'ask' => ['These things happen. They generally happen to somebody else. Would you care to say anything?', 'I shall print it either way. I thought that you might like a sentence of your own in it.', 'I am sorry to ring. I am not very sorry, I have a page to fill. What went wrong?', 'You may say nothing at all. It will read worse, but you may.'],
            'proud' => ['I would do it again tomorrow, and I would do it the same way.', 'Anybody can have a bad night. It takes nerve to have one in public.', 'You will be hearing from me again. So will they.', 'I have been knocked down before. Ask anybody who was standing over me.', 'I did my part of it well. Print that.'],
            'sly' => ['It all went exactly as planned. It was somebody else\'s plan.', 'I was only there to hold the coats.', 'I should like to thank whoever left that door locked.', 'We were rehearsing. I hope that nobody was put out.', 'Things look different in daylight. They looked different in the dark as well.']],
        'gang' => [
            'ask' => ['People will want to know what sort of person is behind this. Tell them something.', 'The other side has already rung me. They were not brief. Your turn.', 'One sentence, for the record. I am aware that you do not care for records.', 'Is there anything that you would like them to read over breakfast?'],
            'proud' => ['We do not start things that we cannot finish.', 'They were asked politely, and then they were asked again.', 'I would not be anywhere without the people beside me. Neither would they.', 'Remember the name. You will be seeing it on more doors.', 'This city has been waiting for somebody to say it out loud. I have said it.'],
            'sly' => ['It is a social club. We play a great deal of dominoes.', 'I have nothing but respect for them. I keep it in a drawer.', 'There has been a misunderstanding, and they are the ones who had it.', 'We only want peace, and we want it in a particular order.', 'I signed something. I sign a lot of things.']],
        'office' => [
            'ask' => ['The people of the city would like to hear from you, or so I tell them. Go on.', 'A few words for tomorrow. Try to leave out the word "honoured".', 'What would you say to those who voted the other way? You may be brief.', 'Everybody else has given me a speech. I would settle for a sentence.'],
            'proud' => ['I said what I would do, and now everybody can watch me do it.', 'The city can hold me to every word. I have written them down.', 'I did not come this far to sit in a nice chair.', 'They counted the hands, and there were a great many hands.', 'Whatever happens next, I stood up, and they know my name.'],
            'sly' => ['I have always believed in the people. They are so easily counted.', 'I never wanted power. It followed me home.', 'My door is always open. The one behind it is not.', 'I shall be spending more time with my friends, who know who they are.', 'Politics is a dirty business, and I have brought my own soap.']],
        'winner' => [
            'ask' => ['Our readers like a winner. They like one better with a quotation. Have you got one?', 'How did you do it? In a sentence. In a sentence that I can print.', 'There were others who wanted this. Is there anything you would like to say to them?', 'Is it luck? I have ten letters here that say it is luck.'],
            'proud' => ['I worked for this when nobody was looking. Now they are looking.', 'It is not luck. Luck was there, and I told it where to stand.', 'I came second once. I did not care for it.', 'Somebody had to be the best at it this week, and I had the time.', 'My mother will cut this out. Spell my name right.'],
            'sly' => ['I had no idea what I was doing. Please tell the others that.', 'It was somebody else\'s turn, and they were looking the other way.', 'I shall give it all to a good cause. I am thinking of several, and they are all me.', 'I closed my eyes. I recommend it.', 'I should like to thank the others for everything they did wrong.']],
        'money' => [
            'ask' => ['Where does somebody find that kind of money? I am asking for our readers. And for myself.', 'It is a lot of trouble to go to. What is it all for?', 'I am told that it is very grand. Say something grand about it.', 'The bank would not comment. It whistled. Would you?'],
            'proud' => ['I started with one coat and a bad address. Look at it now.', 'I have wanted this since I used to walk past it.', 'Anybody can have money. I wanted something that would still be here.', 'It is mine, it is paid for, and everybody is welcome to look.', 'It will be the best in the city. Come back in a year and tell me that it is not.'],
            'sly' => ['An aunt of mine passed on. I have been very lucky with aunts.', 'I put a little aside every week. Some weeks it was somebody else\'s.', 'It was going cheap. I had a word with the owner, and it went cheaper.', 'My accountant can explain it. He is abroad.', 'It is only a hobby. My other hobbies are quieter.']],
        'escape' => [
            'ask' => ['Half the police force is out looking for you, and I found you in the book. Well?', 'Where are you ringing from? No, do not tell me. Tell me something else.', 'They would like to know how. I would like to know why. You choose.', 'The sergeant says it was a matter of minutes. Have you anything to say to the sergeant?'],
            'proud' => ['They are welcome to try again. I will leave earlier next time.', 'I have never been so frightened, and I would not have missed it.', 'There is not a wall in this city that was built for me.', 'They had the cars, the whistles and the dogs. I had a good pair of shoes.', 'Tell the sergeant that he runs very well for his age.'],
            'sly' => ['I was in a hurry. I had left something on the stove.', 'Nobody told me that they were following me. I would have waited.', 'It must have been somebody in the same coat.', 'The door was open. It was open once I had finished with it.', 'I am a keen walker. Some days I am keener.']],
    ],
    'none' => ['Asked about it, {who} had no comment.', '{who} was asked, and looked at the telephone until it stopped.', 'Asked for a word, {who} did not have one.', '{who} would say only that there was nothing to say.', 'This paper rang {who}, who said that it was a bad line. It was a very good line.'],
    'said' => ['{quote} said {who}.', '{quote} {who} told this paper.', '{who}, when asked: {quote}', '{quote} That is all that {who} would say.'],
    'thanks' => ['proud' => 'Oh, that is good. I shall not change a word. The sub-editor might.', 'sly' => 'I have written it down exactly as you said it, and I believe none of it.', 'none' => 'No comment. Two words, and I still have to make a line of them. Good night.'],
];
