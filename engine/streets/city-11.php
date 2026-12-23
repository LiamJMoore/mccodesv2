<?php
// The streets of city 11: the capital, with a flag on every building and a door round the back. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | Embassy Steps | Boats with little flags on. Nobody aboard them can be arrested, and it shows.
= downtown | The Ministries | Nine thousand clerks, and a corridor that goes all the way round and comes back to you.
= market | Petition Street | Forms, ribbon, sealing wax, and men who will queue for you by the hour.
= strip | The Reception | Every night somebody is being received. There are little things on sticks.
= yard | The Parade | Two regiments who have never been to a war, and it is about whose turn it is.
= back | The Back Stairs | It is how the country is really run. Mind the third step.

@ clerk | Mr Dunstable | man | Third clerk. Would be second, if the second would die
@ queue | Hetty Marl | woman | Stands in queues, for people whose time is worth something
@ guard | Private Onslow | guard | Does not move. It is his whole job
@ spy | The man with the newspaper | man | Is not watching you
@ envoy | His Excellency of Lower Morvane | topper | Ambassador of a country that has stopped

# c11_queue | Number four hundred and six | at=market,downtown face=queue nomem=c11queue fig=crowd
The queue goes round the Ministry twice, and Hetty Marl is standing in it on behalf of nine different people. She has nine hats. "I am a widow, a dentist and a deputation," she says. "I have got to be two of them at once in a minute. Can you do a dentist?"
> Do a dentist | IQ 70 | m1.2 x1 f:c11queue=hats | m0.4 x1 f:c11queue=hats
+ They ask you what it is in connection with, and you ask them to open wide. You get the stamp. "You are wasted, outside," says Hetty Marl, and gives you the dentist's money and the hat.
- They have a toothache at window six. You had not been told that there might be a toothache.
> Sell your place | 82 | m1 f:c11queue=hats | m0.3 hp-3 f:c11queue=hats
+ You are not in the queue. You sell it to a man with a goose, who gets in just behind you. Hetty watches this with great attention, and moves up to talk.
- "He was not in front of me," says a voice, and four hundred people turn round. It is about the only power that they have.
> Mind the hats | 100 | m0.6 x2 f:c11queue=hats
+ She is the deputation for forty minutes and gets everything that it wants, and one or two things that she wants. She brings you out an iced bun from the Ministry's own trolley.

# c11_queue2 | A place in the other queue | at=any mem=c11queue:hats face=queue fig=woman
Hetty Marl has only got the one hat on. "There is another queue," she says. "It is on the Back Stairs and it goes up. I have been in it since the spring, on my own account. I am next. I do not know what it is for. I do not like to ask, and I cannot leave to find out."
> Go up and look through the keyhole | agility 66 | m1.6 h2 f:c11queue=friend | hp-4 h3 f:c11queue=friend
+ It is one man, at a desk, with a ribbon and a great many small boxes. It is for honours. You go down and tell her. She comes out a Dame, and sells it before she gets to the bottom step.
- There is an eye at the other side. You look at each other for some time.
> Ask the man behind her | IQ 62 | m1.5 x2 f:c11queue=friend | x2 f:c11queue=friend
+ He says that he saw her, and thought that she would know. It goes the same way all the way down. There are ninety people behind her, and you tell them, one at a time, for a small sum, whatever they were hoping.
- He thinks that it is for coal.
> Hold her place while she goes home for a night | 100 | m0.8 x3 f:c11queue=friend
+ She sleeps for eleven hours. In the morning the door opens, and a voice says "Next", and you look at each other. "After you," says Hetty. It was for pardons. You put it away in case.

# c11_queue3 | Hetty has saved you a place | at=any mem=c11queue:friend face=queue fig=crowd
"Here!" calls Hetty Marl, from about a third of the way along something. She lifts up a rope for you. Several people look at the sky. "I have not found out what this one is yet," she says, "but look at their shoes. It will not be soup."
> Ask at the front, as an official | IQ 66 | m1.4 h2 | h3
+ You tell them that it has been moved. You are not able to tell them where. A very well-shod crowd goes off at a trot, and what they were queueing for has a side of beef in it, and there is only you.
- The front is an official. He has been waiting for someone to ask him, so as to have somebody to report.
> Sell the shoes some shade | labour 72 | m1 x1 | m0.4
+ It is an awning, two poles and a boy. By noon you have extended it, and there is a queue for that.
- It comes down. You are at the bottom of a bishop, a banker and a pole.
> Stand and talk to her | 100 | m0.5 x2 h-4
+ She has queued for three coronations and a hanging. She tells you what they all had in their pockets. You get to the front, in the end, and it is soup, but it is the Minister's.

# c11_guard | He does not move | at=yard,docks face=guard fig=guard
Private Onslow is on guard outside a door. There is a bee on his nose. He is looking straight in front of him, as he has for six years, and there is one tear coming down very slowly on the left-hand side. There is a crowd. They have started to put money on the bee.
> Put your money on Onslow | cost:0.4 64 | m1.7 x1 | x1
+ Four minutes. The bee goes off, to tell other bees. Nothing has moved on him but the tear. As you go by, collecting, one eyelid comes down, and goes up.
- He sneezes. It is the first time since the regiment was raised. They have to send for the colonel to know what to do.
> Take the bee | agility 72 | m1 x2 | hp-2 x1
+ In your hat, and away round the corner with it. Nobody says anything. But when you look at your pocket there is a brass button in it that was not there, and there is a man in Petition Street who gives good money for them.
- You get the nose. There is a sort of a gasp. He does not move. You hope that he is not a man who remembers.
> Walk in at the door behind him | IQ 60 | m1.5 h4 | h5
+ He is there to stand. No one has ever told him that he is there to stop anybody. You are out again in five minutes with an inkstand.
- "Halt," says Private Onslow. He looks as surprised as you do.

# c11_spy | The man with the newspaper | at=strip,back,downtown face=spy fig=man
The man on the bench is reading a newspaper with two holes in it. It is Tuesday's. "I am not watching you," he says. "I thought that I would say so. I was watching him, but he has gone in to lunch, and one gets into the habit." One of his eyes moves over to the other hole. "Do you happen to be anybody?"
> Say that you are | IQ 66 | m1.4 h3 f:c11spy=watch | h6
+ You say it out of the corner of your mouth. He gets very excited. He gives you an envelope, and he says that the geese fly high. You agree that they do.
- He writes it down. You had thought it would be the kind of conversation that nobody writes down.
> Watch somebody for him while he has a sandwich | 80 | m1 x1 f:c11spy=watch | x1 f:c11spy=watch
+ She goes to the hat shop, and then she goes to the other hat shop. You write "hats". He reads it over three times and goes white. "So it has begun," he says, and pays you out of a sock.
- You have been watching a lamp-post. In that hat it was very like him.
> Turn the page for him | 100 | x3 m0.4 f:c11spy=watch
+ He has been at page four since the morning. There is a crossword on five. You can hear him behind you, when you go. "Seven letters," he is saying, softly. "Oh, thank God."

# c11_spy2 | Tuesday's paper, on a Friday | at=any mem=c11spy:watch face=spy fig=pair
The man with the newspaper is sharing a bench with another man with a newspaper. They have a hole each. "This is my opposite number," he says. "We have been watching one another for eleven years. They are shutting down both our departments, and it comes to the same office. We thought that we might have one last thing to report."
> Be the last thing | agility 62 | m1.7 h3 f:c11spy=done | h5 m0.6 f:c11spy=done
+ You run past with a bag marked PLANS. They chase you, one on either side, over two bridges, and they are both laughing. In the bag is a month of both their salaries. "Expenses," they shout.
- You run past with a bag marked PLANS. There is a third man, with a third newspaper. No one had thought of that.
> Sell each of them the other's notebook | IQ 62 | m1.6 x1 f:c11spy=done | m0.6 f:c11spy=done
+ They pay, and then they read. "You noticed the hat," says one. "You never said that you had seen me fall in," says the other. You go and look at a statue for a while.
- It turns out to be the same notebook. They had been taking turns to fill it in.
> Do the crossword with them | 100 | x3 m0.7 h-6 f:c11spy=done
+ Seven letters, a person who watches. It is not "sleuths". It is some time before either of them will say it, and then they both do. "Friend" has only got six.

# c11_clerk | The second clerk is unwell | at=downtown,back face=clerk fig=man
"He coughed," says Mr Dunstable. "This morning. Twice." He has been third clerk for twenty-two years, and he would be second clerk if there were not one. He has a bunch of flowers with him, and he has not decided what sort they are. "I am not a wicked man," he says. "But I have measured the desk."
> Go and look at the second clerk | IQ 68 | m1.2 x1 | x1
+ He is as well as you are. He coughs on Tuesdays because he likes to hear Mr Dunstable run. He gives you something not to say so, and Mr Dunstable gives you something for the bad news.
- He is out. He is seeing how the first clerk is.
> Move the plates on the doors | labour 70 | m1.3 h2 | h4
+ Two screws each. In the morning everybody sits down where it says. Nothing whatever happens. By the afternoon Mr Dunstable is signing things, and he has signed something for you.
- You are half way through when the first clerk comes along, looking for his door.
> Help him with the flowers | 100 | m0.6 x2
+ You take out the lilies. "Get well soon," he writes, and looks at it, and adds, with a struggle, "if possible."

# c11_envoy | A country that has stopped | at=strip,docks,market face=envoy fig=topper
His Excellency the Ambassador of Lower Morvane is at every reception, and he fills his pockets. "We were between two other countries," he says, wrapping up a vol-au-vent. "One day they met." He still has the embassy, and the flag, and he can still not be arrested. "I have got nothing else to sell, you see," he says. "But I do have the bag."
> Send something in the diplomatic bag | cost:0.4 78 | m1.8 h-4 | m0.4
+ It goes through nine customs posts, with a seal on it, and it is saluted. He would like you to know that it is the first thing in it for years that was not laundry.
- The bag gets there. It is sent back. There is not anywhere for it to be from.
> Become a citizen | 100 | m0.4 x3 h-6
+ There are now two of you. He finds a passport, and he has to blow the dust off it. He sings you the anthem. He only knows the one part, so that you do the other.
> Challenge the caterer on his behalf | guard 64 | m1.3 x1 | hp-7 m0.3
+ There has been an insult to a sovereign nation, and it was about a sausage. The caterer apologises to both of its inhabitants, and pays them reparations.
- The caterer accepts, and he chooses ladles.
TXT;
