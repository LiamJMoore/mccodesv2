<?php
/**
 * Who you can be (engine/mods/Con.php), and who can be hired to stand beside you. Read by con_book().
 *
 *   @ key | Name | what they are | rank it takes | suits=tag,tag jars=tag play=key,key
 *   line: / card+ what the part is, as you learned it
 *   @ key | Name | what they do | percent of a day | roper=N inside=N table=N     (under "cast")
 */
return ['personas' => <<<'BOOK'
@ captain | Captain Loy | Late of a survey ship | 0 | suits=bold,plain jars=idle play=ship,engine
line: Has drawn the edges of countries, and says little about the middles.
card+ Brown, quiet, and not used to chairs. Loy went everywhere there was to go in a small boat, with a pencil.
@ cadet | The Honourable Robin Ashby | The youngest of a great many | 0 | suits=grand,idle jars=plain play=heir,order
line: Fourth child of a third son. There is a castle, and there are eleven people in front of you for it.
card+ Has never paid for a drink or opened a letter. Ashby is good company, and always about to be very well off.
@ agent | Marlow Finch | Who finds things for people | 0 | suits=sharp,bold jars=learned play=wire,ship
line: Buys for people who would rather not be seen buying.
card+ Never says for whom. Finch looks at the door before answering, and has usually just been on the telephone.
@ scholar | Dr Amory Thring | Who wrote the book on it | 1 | suits=learned,plain jars=sharp play=paint,heir
line: A doctor of old things. Would be happier if you had not asked, and is longing to tell you.
card+ Ink on the cuff, and nothing in the pockets. Thring has been right about something, once, and was not believed.
@ engineer | Teddy Wragg | Who can make it go | 2 | suits=sharp,learned jars=grand play=engine,wire
line: Has a workshop, a burned thumb and no head for money whatever.
card+ Wragg talks with a pencil. The great work is nearly finished. It has been nearly finished for a long time.
@ secretary | Lee Carraway | Private secretary | 3 | suits=grand,learned jars=bold play=order,paint
line: To somebody who cannot be named. You have said too much already.
card+ Carraway has a locked case, and never puts it down. People lean towards you to hear what you are not saying.
BOOK,
'cast' => <<<'BOOK'
@ bisque | Florian Bisque | Has played a Dane for thirty years | 0.55 | roper=48 inside=70 table=40
line: Magnificent in a chair. He will add a speech, if nobody stops him.
slip+ Bisque has found a speech in it. It is a very good speech, and it is out of another play.
slip+ Bisque dies, beautifully, at the wrong moment. He was only supposed to sit down.
@ tansy | Tansy Plum | Four foot ten, and could sell you your own hat | 0.6 | roper=74 inside=46 table=56
line: Everybody tells Tansy everything. She has never had to ask.
slip+ Tansy has got on so well with somebody at the bar that she has forgotten which of them she came with.
slip+ Tansy laughs. It is the wrong place for it, and she has a laugh that you could hang washing on.
@ osgood | The Osgood brothers | Two of them, for the price of one and a half | 0.7 | roper=40 inside=38 table=78
line: They can be a crowd. They have been a riot.
slip+ Both Osgoods have come on as the same man.
slip+ The Osgoods are having an argument under their breath, and it is about whose turn it is with the moustache.
@ fontaine | Miss Vera Fontaine | Very good, and knows it | 0.95 | roper=70 inside=82 table=66
line: Worth it. She will want the good chair, and to be told so afterwards.
slip+ Miss Fontaine has stopped, and is waiting for whoever is rustling to finish.
slip+ Miss Fontaine turns to the light. There is a second when she looks like nothing but an actress, and it is a long second.
@ pellow | Old Pellow | Prompter, thirty-one years, never on | 0.3 | roper=38 inside=50 table=58
line: Has always wanted to. He moves his lips when other people are speaking.
slip+ Pellow says his line, and then says yours.
slip+ Pellow has dried. He looks into the wings, where there would have been a Pellow.
@ sprague | Mr Sprague | Really is a bank manager | 0.45 | roper=30 inside=74 table=44
line: On his afternoons off. Nobody looks more like one. He worries, though.
slip+ Mr Sprague says that he does not feel that he can recommend it. It is force of habit.
slip+ Mr Sprague has looked at the clock. The bank shuts at three, and he has gone the colour of a form.
@ merridew | Merridew | A person of about any age, from about anywhere | 0.8 | roper=66 inside=62 table=68
line: You have worked with Merridew twice, or possibly it was two people.
slip+ Merridew has come as somebody that you do not recognise either.
slip+ Merridew's accent has gone out for a moment and come back as another.
@ skeat | Skeat and his concertina | A street corner, wherever you put him | 0.25 | roper=42 inside=25 table=62
line: He is cheap. There is a reason, and it has eighteen keys.
slip+ Skeat was told no concertina. He has brought a small one.
slip+ Skeat nods to {Name}, and says "Evening, guv'nor", and winks. It is noon.
BOOK];
