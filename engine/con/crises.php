<?php
/**
 * What goes wrong half way (engine/mods/Con.php). Read by con_book().
 *
 *   @ balk        they stop. The choices are three things to be afraid of (tells.php, "f")
 *   @ comes KIND  whoever they trust has come with them. The choices are ways with three sorts of friend ("t")
 *   @ double      they want more of it
 *   @ secret      what you might say on the way out ("h")
 *   @ sheet       more to say, by kind; each + is one, and goes with what tells.php has
 */
return <<<'BOOK'
@ balk
text+ {Name} has stopped. {They} has put {their} pen down, and squared it up with the edge of the table. "I wonder," {they} says. "I just wonder if one ought to."
text+ "No," says {Name} suddenly. "Do you know, I do not think so." {They} has begun looking for {their} hat.
text+ {Name} would like to sleep on it. There is not going to be anything here in the morning to wake up to.
text+ Somewhere a door shuts. It has let the air in. {Name} blinks, and looks round, as if somebody had turned up a lamp. {They} is thinking. You had hoped to avoid that.
@ lawyer
text+ "I hope that you do not mind," says {Name}. "I asked Pettifer to look in." He is a small man, with a large case, and a cold. He would like to see the papers. He would like to see all of the papers.
@ partner
text+ "This is Joss," says {Name}. Joss has a neck, and does not take off his coat. He used to be in it with {Name}, in the days when it was one coat. He says: "What is this, then?"
@ sister
text+ {Name}'s sister has come. She has a string bag, and wet shoes, and she has already looked at everything twice. "So you are the friend," says Maud.
@ valet
text+ Behind {Name} is a man in black, with {their} coat over his arm. He says nothing. He is looking at your cuffs. It is quite clear that Simmonds has never been wrong about a cuff.
@ doctor
text+ "Pole insisted," says {Name}. The doctor has {their} wrist, and has his watch out. He looks at you over it. "And who is this," says the doctor, "that has been sending the pulse up?"
@ stars
text+ There is a woman in a turban sitting in the good chair. "Madame Zuleika would like to ask them," says {Name}. They are cards. There is a smell of cloves. She has not blinked since you came in.
@ double
text+ "It is not enough," says {Name}. {They} does not mean what you are taking. {They} means what {they} is putting in. {They} could have twice as much by five.
text+ {Name} is walking up and down. "If it is good for that much," {they} says, "why is it not good for double?" You had prepared for a great many things.
text+ {Name} has rung the bank. {They} has done it by {themself}, from the telephone in the hall, and is back with a look like a birthday.
> "I had hoped that you would say so." | stake=45 d=13 pull=-8 | You say it slowly. Somewhere at the back you hear {who} drop something.
> "No. This, and no more. I will not have it on my conscience." | stake=0 d=-9 pull=12 | You mean it, almost, and it shows. {Name} takes hold of your hand. {They} has never been told no by somebody who was taking money from {them}.
> "A little more, then. For you." | stake=18 d=4 pull=2 | "I knew it," says {Name}. It is agreed upon with a nod, like a thing between people of the world.
@ sheet
= blood
+ "They said, whoever is that? I said that you cannot be taught it. You have to have had it in the family."
+ "I said to them, there has been nobody of that blood in this for a century. They went quite quiet."
= rank
+ "They will want to know what to put on the door. Have you considered what you would like to be called?"
+ "There will be a dinner. You would be on the right of the chair."
= taste
+ "I thought that you would hate it. Hardly anybody sees it at first. You saw it."
+ "The others only asked me what it cost."
= wits
+ "Stop me if you have worked it out already. I believe that you have."
+ "I tried it on two bankers. Neither of them asked what you just asked."
= courage
+ "I should think no worse of you if you left. The last one did. He ran."
+ "It wants somebody who has been in a tight corner, and rather liked it."
= looks
+ "They will want your picture. I dare say that you are used to it."
+ "Everybody has turned round. No, do not look. They always do it, I expect."
= quick
+ "There will be nothing to wait for. You could be home for tea, with it in your lap."
+ "It is lying there. I have never known why nobody bends down."
= more
+ "And when that is gone, there is the other one. It is the bigger of the two."
+ "Whatever you were going to say, it is more than that."
= bargain
+ "He would take half. He would take less than half, if you were to look sorry about it."
+ "It is a wicked price. I should not like to be the one who has to sell at it."
= free
+ "You are my guest. I will not hear a word. It is only the little thing at the end."
+ "It would be a present, really. One has to call it something else, for the look of it."
= first
+ "By Friday they will all be in. Today there is only you."
+ "There has to be a number one. I have it here. I have not written on it yet."
= secret
+ "Shut the door. No, shut it properly."
+ "There are four people who know this, and two of them do not know that they do."
= laughed
+ "I suppose that you could say you lost your nerve. People will be very good about it, to your face."
+ "They have a sort of song about people who nearly did. It is rather catching."
= papers
+ "It would only be a paragraph. They do love a name, though, and somebody walking away from something."
+ "There is a girl with a camera outside. Shall I tell her there is nothing to see?"
= poor
+ "And one does hear how quickly it goes, once it starts. First the car. Then it is the good shoes."
+ "I saw old Harbottle's brother last week. He was selling bootlaces. He called me sir."
= law
+ "If you go down now, you will meet them on the stairs. I should give it a quarter of an hour."
+ "I have not put your name to anything, yet. I thought that you would sooner be on the right side of it."
= kin
+ "No, go home. They will be glad to have been right about you."
+ "They need never know. They would know, of course, if you had to go back and ask them for it."
= rival
+ "Harbottle said that you would not. He said it before I had finished telling him your name."
+ "He is downstairs. He asked if your chair was free."
= debt
+ "The bank has been very patient with you, I think. I should hate anybody to hear how patient."
= con
+ "It was the uncle and the mine that gave you away. Mine is an aunt."
= name
+ "It suits you, the new one. I expect that you miss the old one sometimes. I expect somebody does."
= sold
+ "Your old friend asks to be remembered. He has had a good deal of time to remember in."
= cellar
+ "I admire your cellar. So would the excise. I do not think that they need to hear it from me."
= watch
+ "If I am asked, I will have to say how helpful you have been, and to whom. They would hate that, in the Back Streets."
= lawyer
+ Tell the lawyer that you are so glad he has come, as there is a clause that you do not understand yourself.
= partner
+ Look at the partner's hands, and say that he has worked for his. He will like you then, and it will not matter that he does not trust you.
= sister
+ Give the sister the comfortable chair, and do not explain anything until she has her shoes off.
= valet
+ Ask the valet, in front of everybody, if he would have the goodness to look at your collar.
= doctor
+ Say to the doctor that you are worried about the excitement yourself, and could it be put off a month?
= stars
+ Cut the cards with your left hand, and look frightened of the one you get.
BOOK;
