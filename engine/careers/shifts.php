<?php
/**
 * What happens on a shift, trade by trade (engine/mods/Careers.php).
 *
 * Each happening: what is going on, then three ways to deal with it, easiest first: [what you do, the stat it leans on and
 * teaches, how it reads when it comes off, how it reads when it does not]. 'offers' are what a stranger asks at the end of
 * some shifts: [the ask, what taking it is called, how it went, how it was found out]. Plain text: the page escapes it.
 */
return [
'docks' => ['offers' => [
    ['A driver wants one crate put on the wrong lorry. He has already folded the money.', 'Move the crate', 'The lorry leaves. Nobody counts to forty twice.', 'Forty crates were signed for. Thirty-nine are standing in front of the boss.'],
    ['Customs come at six. A man in a good coat would like you to be looking at the sea.', 'Look at the sea', 'It is a fine evening for it.', 'Customs ask what you were looking at. So does everybody else.']],
  'happens' => [
    ['A crate is hung badly and turning in the wind, over men who have not looked up.', [
        ['Shout until they move', 'guard', 'They scatter. The crate comes down where they were.', 'The wind takes the words. It misses them by a hat.'],
        ['Take the rope and steady it', 'labour', 'You walk it down like a dog on a lead.', 'The rope burns through your gloves and it lands on a corner.'],
        ['Ride the hook down with it', 'strength', 'You step off at the bottom. The whole quay has stopped to watch.', 'You come down faster than the crate does.']]],
    ['Two ships want the same berth, and both captains have found you.', [
        ['Send them to the office', 'IQ', 'They argue with somebody better paid.', 'The office sends them back.'],
        ['Clear a second berth yourself', 'labour', 'An hour of rope and swearing, and both are in.', 'You clear half of one. Now three ships are waiting.'],
        ['Tell the bigger captain to wait', 'guard', 'There is a silence. Then the captain waits.', 'The captain does not wait. You get out of the way of a ship.']]],
    ['Sixty sacks of flour, one gangplank, and rain in ten minutes.', [
        ['One sack at a time', 'labour', 'The last one is under cover as it starts.', 'The last ten become dough.'],
        ['Two at a time', 'strength', 'Your knees complain. The flour does not.', 'One splits. You work the rest of the shift as a ghost.'],
        ['Run it', 'agility', 'You are done before the first drop, and so is the gangplank.', 'You and a sack go into the harbour. The sack sinks first.']]],
    ['The winch has jammed with a car hanging from it. It is somebody\'s car.', [
        ['Chock it and fetch a mechanic', 'labour', 'It hangs there politely until help arrives.', 'The chock slips. The car drops a yard and stops, with a sigh.'],
        ['Find out what is caught', 'IQ', 'A glove. Nobody asks where the hand is.', 'You find out what was holding it up.'],
        ['Wind it down by hand', 'strength', 'Four hundred turns. Not a scratch on it.', 'The handle comes round and finds your ribs.']]],
    ['A crate is moving by itself. Something in it wants to come out.', [
        ['Put it at the back, facing the wall', 'strength', 'Whatever it is calms down in the dark.', 'It turns itself round again.'],
        ['Read the label properly', 'IQ', 'It says LIVE. You find the zoo\'s number underneath.', 'It is in a language with no vowels.'],
        ['Open it a little', 'agility', 'A very large bird looks at you. You close it again in time.', 'A very large bird is now on the roof of the harbour office.']]]]],
'door' => ['offers' => [
    ['A guest would like to come in with something under the coat, and offers to pay its cloakroom ticket now.', 'Take the ticket money', 'It stays under the coat all night.', 'It comes out from under the coat. Everybody remembers who was on the door.'],
    ['Somebody wants to know which nights the owner carries the takings home.', 'Mention a night', 'You mention the wrong night. They paid anyway.', 'The owner hears of it before you have finished your drink.']],
  'happens' => [
    ['A party of eight is on the list. The list says six.', [
        ['Count them in slowly', 'guard', 'Two discover that they are tired.', 'They count along with you, and get to eight.'],
        ['Ask which two are not invited', 'IQ', 'They settle it between them, outside, for an hour.', 'All eight look at you.'],
        ['Pick the two yourself', 'strength', 'You pick well. The other six thank you.', 'You pick the one whose name is over the door.']]],
    ['A man says he knows the owner. The owner is behind you, shaking his head.', [
        ['Say it is full tonight', 'guard', 'He looks past you at the empty tables, and understands.', 'He looks past you at the empty tables, and says so.'],
        ['Walk him to a taxi', 'agility', 'He is in it before he has finished the sentence.', 'He gets out on the other side.'],
        ['Carry him to a taxi', 'strength', 'He is lighter than his opinion of himself.', 'He is not.']]],
    ['Somebody has been in the cloakroom, and is leaving in a better coat than they came in.', [
        ['Hold the door shut and smile', 'guard', 'The coat goes back. So does a second one.', 'There is another door.'],
        ['Read the name in the collar aloud', 'IQ', 'It is a magistrate\'s. The coat comes off by itself.', 'It is their own coat. You apologise for some time.'],
        ['Go after them down the alley', 'agility', 'You bring back the coat, and nothing else needs saying.', 'It was a very good coat. It ran well.']]],
    ['Two regulars have reached the part where they take their jackets off.', [
        ['Stand between them', 'guard', 'It is hard to be angry through somebody.', 'They find that they can both reach you.'],
        ['Hold the jackets, and hide them', 'agility', 'By the time they have found them it is raining and they are friends.', 'The jackets are found. So is a new grievance.'],
        ['One collar in each hand', 'strength', 'They leave together, without touching the floor.', 'You have the collars. They have kept the rest.']]],
    ['The band has not come. The room is starting to notice.', [
        ['Turn the lamps down', 'IQ', 'People talk more quietly. It passes for atmosphere.', 'People go home to be in the dark for nothing.'],
        ['Fetch the band out of the other bar', 'strength', 'Four of them, one drum, and an apology.', 'You bring back the wrong band.'],
        ['Sing', 'guard', 'You stand very still and do it as if daring anybody to stop you. Nobody does.', 'Somebody stops you.']]]]],
'press' => ['offers' => [
    ['A councillor would pay to see tomorrow\'s front page today.', 'Leave a proof on the bench', 'He reads it on the bench and goes home to pack.', 'He complains about a comma. In writing. To the editor.'],
    ['A photograph is worth more to the person in it than it is to the paper.', 'Lose the negative', 'It is lost. It was a poor likeness.', 'There was a second negative.']],
  'happens' => [
    ['A tip comes in: there is a body in the fountain. The fountain is across the city, and so is everybody else.', [
        ['Telephone the kiosk beside it', 'IQ', 'The kiosk describes it better than the police will.', 'The kiosk would like to know what it is worth.'],
        ['Take the tram', 'agility', 'You are second there. The first cannot spell.', 'The tram stops for a horse. The horse is asleep.'],
        ['Take the editor\'s bicycle', 'agility', 'First there, and back before it is missed.', 'You return with half the story and half the bicycle.']]],
    ['It is ten minutes to press and page four has a hole in it the size of a hand.', [
        ['Print the tide table', 'IQ', 'Eleven people write in to say thank you.', 'It is last year\'s tide table. Two boats write in.'],
        ['Write something about a cat', 'IQ', 'The cat is the most read thing in the paper.', 'The cat turns out to have a lawyer.'],
        ['Write what everybody knows about the mayor', 'guard', 'You stand by every word, and so in the end does the paper.', 'You stand by every word, alone.']]],
    ['A witness will only talk on a roof.', [
        ['Take notes from the street', 'IQ', 'They have a carrying voice.', 'So has everybody else on the street.'],
        ['Go up the stairs', 'guard', 'It is all true, and you have it in writing.', 'They lose their nerve, and you find that you have caught it.'],
        ['Go up the outside', 'agility', 'Nobody sees you come. The story runs for a week.', 'Everybody sees you come. The witness helps you down.']]],
    ['The presses have stopped. There is a man inside one of them, looking for his glasses.', [
        ['Turn the power off, then ask', 'labour', 'The glasses are on his head.', 'You have turned off the lights instead.'],
        ['Read him the time every minute', 'guard', 'At four minutes he finds he can see without them.', 'He starts to argue with your watch.'],
        ['Reach in and take him out', 'strength', 'He comes out reading tomorrow\'s headline backwards, off his own shirt.', 'Now it has both of you.']]],
    ['Somebody is in the front office with a rolled up copy of the paper and a brother.', [
        ['Offer them the letters page', 'IQ', 'They sit down and write four hundred good words.', 'They cannot write. They were hoping not to say so.'],
        ['Say that the writer has left', 'guard', 'They leave you a message for yourself. It is quite polite.', 'Your name is on your desk.'],
        ['Go out by the window', 'agility', 'You file the piece from a cafe.', 'The brother was waiting under the window.']]]]],
'garage' => ['offers' => [
    ['A saloon needs to be green by morning. It has been in the papers as a blue one.', 'Mix some green', 'It drives out at five, green, and still a little wet.', 'A policeman leans on it. He is now green.'],
    ['A customer would like the garage\'s keys for an hour, and does not want them back.', 'Leave them on the hook', 'They are back on the hook by noon.', 'Three cars are missing, and one of them was the boss\'s.']],
  'happens' => [
    ['A car makes a noise only when its owner is in it.', [
        ['Drive with the owner', 'IQ', 'It is their bracelet.', 'You hear nothing for an hour. Then you hear about their marriage.'],
        ['Take the engine half apart', 'labour', 'There it is: a spanner, with your boss\'s initials on it.', 'You now have half an engine and a noise.'],
        ['Take it out and drive it hard', 'agility', 'It makes the noise once, very loudly, and never again.', 'It makes the noise, and then no noise at all.']]],
    ['The jack is slipping, and there are boots sticking out from under the car.', [
        ['Kick the blocks in', 'agility', 'The car sits down on them with an inch to spare.', 'You kick the boots. They complain, so that is something.'],
        ['Pull the boots', 'strength', 'Somebody comes with them, unhurt and offended.', 'Only the boots come.'],
        ['Hold the car', 'strength', 'Four seconds. It is remembered as a minute.', 'You hold most of it.']]],
    ['Six cars promised for noon, and one of you.', [
        ['Do three of them properly', 'labour', 'Three are perfect. The rest are told a story about parts.', 'You do two and a half.'],
        ['Do all six, quickly', 'labour', 'All six start. You do not ask for how long.', 'One leaves without a door.'],
        ['Rob one to mend the others', 'IQ', 'Five go home. The sixth was ugly anyway.', 'The sixth was the one that was paid for.']]],
    ['There is a hole in a windscreen, and the driver would rather you did not mention it.', [
        ['Do not mention it', 'guard', 'You fit the new glass and discuss the weather.', 'You discuss the weather so hard that he gets nervous.'],
        ['Find what made it', 'IQ', 'It is in the back seat. You put it in an ashtray, and he tips you.', 'He watches you find it.'],
        ['Have it out and in before he sits down', 'agility', 'Nine minutes. He checks that it is there by knocking.', 'He sits down. In the glass.']]],
    ['The ramp is stuck in the air with the boss\'s own car on top.', [
        ['Bleed it down slowly', 'labour', 'It comes down like a hotel lift.', 'It stops again at the height of your head. You find out how.'],
        ['Look it up in the manual', 'IQ', 'Page forty, a drawing of exactly this, with a tick beside it.', 'The manual is in the car.'],
        ['Climb up and drive it off', 'agility', 'There is a plank. There was a moment. Nobody speaks of it.', 'There was a plank.']]]]],
'ward' => ['offers' => [
    ['A visitor would like to see a chart, and has brought flowers with money in them.', 'Leave the chart on the bed', 'They read it, and take the flowers away again.', 'The patient can read too.'],
    ['Somebody is out in the corridor who should not be in any book. They can pay for a quiet cupboard and some thread.', 'Find the thread', 'They are gone by morning, with better stitches than they paid for.', 'They faint into the arms of the person who keeps the book.']],
  'happens' => [
    ['Two stretchers, one lift.', [
        ['Ask which of them can walk', 'IQ', 'One of them can. It surprises everybody, them most.', 'They both say yes. Neither can.'],
        ['Take one down the stairs', 'strength', 'Four floors, not one bump.', 'You meet a third stretcher coming up.'],
        ['Put both in, on end', 'labour', 'It is undignified, and quick.', 'The lift stops between floors to think about it.']]],
    ['A patient in bed nine says that he is dead, and would like it recorded.', [
        ['Take his pulse and show him', 'guard', 'He is persuaded, and a little let down.', 'You cannot find it either.'],
        ['Write it down', 'IQ', 'He reads it, corrects the time, and sleeps well.', 'The clerk files it. It takes a week to bring him back.'],
        ['Tell him it is time to get up, then', 'strength', 'Out of bed for the first time in a month.', 'He lands badly. He was right about his knee.']]],
    ['Somebody has labelled two bottles with the same label.', [
        ['Lock both of them away', 'guard', 'Nobody is hurt by an empty shelf.', 'Somebody asks for the key by name.'],
        ['Smell them', 'IQ', 'One is for wounds. The other is somebody\'s lunch.', 'You wake up in bed ten.'],
        ['Run to the pharmacy before the round', 'agility', 'You beat the trolley by one bed.', 'The trolley has wheels.']]],
    ['A crowd has come with one patient, and wants to come in with him.', [
        ['Give each of them a form', 'IQ', 'The form has nine pages. The crowd has one pencil.', 'They fill them in. All of them. Now they must be read.'],
        ['Stand in the doorway', 'guard', 'They talk to you, and then more quietly, and then to each other.', 'It is a wide doorway.'],
        ['Take him in by the kitchen', 'agility', 'He is stitched before they notice he has gone.', 'The kitchen is where the rest of them are.']]],
    ['It is four in the morning and the night bell has been ringing for a minute, from an empty room.', [
        ['Go and look', 'guard', 'A window, a curtain and a bell pull. You shut the window.', 'You look for some time. It rings behind you.'],
        ['Mend the wire', 'labour', 'It was the wire. You decide that it was the wire.', 'Now they all ring.'],
        ['Ring back', 'IQ', 'It stops.', 'It answers.']]]]],
'office' => ['offers' => [
    ['A builder has left his gloves on your desk. There is something in both of them.', 'Send the gloves back, empty', 'His permit is found at the top of the pile.', 'He had written the amount in the gloves, and in his accounts.'],
    ['A name should be on a list, and is prepared to pay by the letter.', 'Add the name', 'It is a long name. Nobody reads to the end.', 'Somebody reads to the end.']],
  'happens' => [
    ['A widow has filled in the right form in the wrong colour.', [
        ['Lend her your pen', 'IQ', 'You both say nothing. It is the best work done here today.', 'It is the pen that leaks.'],
        ['Copy it out for her', 'labour', 'Nine pages. Your hand stops shaking at supper.', 'You copy the wrong date nine times.'],
        ['Change the rule', 'guard', 'You say that blue is black now, and look at everybody until it is.', 'The rule has been here longer than you have.']]],
    ['Two departments each say that a bridge belongs to the other. It has begun to lean.', [
        ['Write to both', 'IQ', 'Each repairs half, out of spite. It is a very good bridge.', 'Both write back, to each other, about you.'],
        ['Go and look at the bridge', 'agility', 'There is a plate on it with a name. It is the third department.', 'There was a plate on it.'],
        ['Send the bill to the minister', 'guard', 'It is paid by return of post. Nobody dares to ask.', 'The minister calls. In person.']]],
    ['The file everybody wants is at the bottom of a cupboard that has not been opened since the war.', [
        ['Ask what was in it', 'IQ', 'Everybody tells you. You write a new one.', 'Everybody tells you something different.'],
        ['Empty the cupboard', 'labour', 'You find it, and a sandwich, and a resignation.', 'You are found under it at five.'],
        ['Pull', 'strength', 'It comes out, and the cupboard stays where it is.', 'It does not stay where it is.']]],
    ['A man at window three has been here since Tuesday and has started to sing.', [
        ['Stamp something for him', 'guard', 'He does not read it. He weeps, and goes.', 'He reads it. It is a fishing licence.'],
        ['Find where he is stuck', 'IQ', 'He is waiting for window four. There is no window four. You open one.', 'You are now both waiting.'],
        ['Join in', 'agility', 'The whole queue does the last verse and goes home.', 'The director comes down to hear it.']]],
    ['The minister speaks in an hour, and somebody has typed the truth on page two.', [
        ['Take out page two', 'IQ', 'Nobody notices a page. Nobody ever has.', 'He numbers them with his thumb.'],
        ['Type it again', 'labour', 'By page three it means the reverse, and is better for it.', 'The machine sticks on the word sorry.'],
        ['Leave it in', 'guard', 'He reads it out. They cheer. He asks who wrote it.', 'He reads it out. He asks who wrote it.']]]]],
'stage' => ['offers' => [
    ['A gentleman in row A will pay for a certain door to be open during the second act.', 'Leave it on the latch', 'He slips out, somebody slips in, and the play goes on.', 'It is the door in the scenery. The audience applauds him.'],
    ['Ninety seats, a hundred and twenty tickets. The extra thirty could be yours to sell.', 'Sell thirty', 'It rains. Thirty stay at home.', 'It is a hit. They sit on each other, and ask who sold it to them.']],
  'happens' => [
    ['The castle is falling over. The king is in front of it and has eleven lines left.', [
        ['Lean on it from behind', 'strength', 'The king speaks. The castle breathes a little, that is all.', 'Your hand comes through the drawbridge.'],
        ['Drop the curtain on the ninth', 'labour', 'It looks like a decision.', 'It looks like a castle under a curtain.'],
        ['Go on as a guard and hold it up', 'guard', 'You stand there with great feeling. One paper mentions you.', 'The king asks who you are. In verse.']]],
    ['The lead has lost her voice, and is telling everybody so, loudly.', [
        ['Bring honey and agree with her', 'IQ', 'She is on in ten minutes, and has never been better.', 'She is allergic to agreement.'],
        ['Find the understudy', 'agility', 'Two streets away, in curlers. She knows every word.', 'She is in the audience. She has brought her family to see somebody else.'],
        ['Speak the lines from the wings', 'IQ', 'The house never knows. She takes your bow.', 'You have a deep voice, and it is a love scene.']]],
    ['The rope to the moon is frayed.', [
        ['Take the moon out of the play', 'IQ', 'They say it was a dark night. The critics find it brave.', 'Four people sing to where it was.'],
        ['Splice it during the interval', 'labour', 'The moon rises a minute late, as it does in life.', 'The moon rises, and goes on rising.'],
        ['Climb up and hold the moon', 'agility', 'Twenty minutes in the roof with a moon in your arms.', 'It sets early, on the tenor.']]],
    ['A dog has got on to the stage and the audience prefers it.', [
        ['Whistle from the wings', 'agility', 'It comes. There is a groan from the stalls.', 'Three more come.'],
        ['Write it in', 'IQ', 'By the third act it has a motive.', 'It has eaten the letter that explains the plot.'],
        ['Go on and carry it off', 'strength', 'It licks your face. The applause lasts a minute.', 'It bites the villain. He leaves the profession.']]],
    ['Quick change: forty seconds, eleven hooks, one of you.', [
        ['Pins', 'agility', 'She goes on looking wonderful from the front.', 'She goes on, and says a word that is not in the play.'],
        ['Every hook', 'labour', 'Eleven, in thirty eight. You could do it in your sleep, and soon you will.', 'Ten.'],
        ['Send her on in the old one with a shawl', 'guard', 'You say it as if it were always so. Next week it is.', 'It is the shawl she is murdered in later.']]]]],
'tables' => ['offers' => [
    ['A player would like to be told, by the way you hold your hands, when to stop.', 'Hold your hands', 'He stops when you do. So does the house\'s luck.', 'The man upstairs has been watching your hands for a week.'],
    ['One chip is on the floor. It is a large one. A guest has seen that you have seen it.', 'Stand on it', 'You walk very evenly to the cloakroom.', 'You walk very evenly past the manager, who asks you to dance.']],
  'happens' => [
    ['A lady has won eleven times. She is not looking at the wheel. She is looking at you.', [
        ['Smile and change the ball', 'agility', 'She stops at twelve, and leaves you one.', 'She wins the next one too, and thanks you for the ball.'],
        ['Work out what she sees', 'IQ', 'You breathe in on red. You stop breathing in on red.', 'You are still working it out at thirteen.'],
        ['Tell her the table is closing', 'guard', 'It closes. It reopens a yard to the left.', 'The gentleman beside her owns the table.']]],
    ['A man puts down his house keys on black.', [
        ['Say that the table does not take keys', 'guard', 'He looks at them for a while. He goes home and uses them.', 'He puts down the deeds.'],
        ['Fetch him a brandy and a long story', 'IQ', 'By the end of it the wheel has been covered up.', 'He has a longer one.'],
        ['Spin slowly', 'agility', 'Black. He takes his keys and never comes back.', 'You now know where he lives. He would rather not.']]],
    ['The count is out by one chip.', [
        ['Count it again', 'labour', 'There it is, under the ashtray.', 'It is out by two.'],
        ['Look at who is not looking', 'IQ', 'A waiter hands you a glass with a chip in it.', 'It is the manager\'s nephew. You wish you had not looked.'],
        ['Lock the doors', 'guard', 'It rolls out from under a hundred raised feet.', 'A bishop is in the room. It takes some explaining.']]],
    ['Two men sat down as strangers, and have the same shoes.', [
        ['Mention shoes', 'IQ', 'They remember another engagement.', 'They like your shoes too.'],
        ['Deal it straight, and very fast', 'agility', 'There is no time for a signal. They lose like honest men.', 'You deal one of them five aces.'],
        ['Take a hand on each shoulder', 'strength', 'They are shown a side of the building that few guests see.', 'They have friends, in the same shoes.']]],
    ['The lights fail. There is a sound like rain, which is chips.', [
        ['Lie on the table', 'strength', 'When they come on you are embracing nine thousand dollars.', 'When they come on you are embracing a colonel.'],
        ['Strike a match and say: nobody move', 'guard', 'Nobody does. It is very well said.', 'Somebody blows it out.'],
        ['Count the footsteps', 'IQ', 'Three people went to the left. You go and find three people.', 'You count your own.']]]]],
'pit' => ['offers' => [
    ['Somebody will pay for dynamite that was used up on paper.', 'Use some up on paper', 'It leaves in a lunch tin. You eat with a friend.', 'There is a bang across the valley, and an inventory.'],
    ['A rival would like to know how far the new seam goes.', 'Draw it on a cigarette packet', 'You draw it going the other way.', 'The packet comes back to the pit in the boss\'s hand.']],
  'happens' => [
    ['The pony will not go into the east tunnel.', [
        ['Do what the pony does', 'guard', 'The roof comes in at noon. The pony has sugar.', 'You sit with the pony. Nothing happens all day. It is noted.'],
        ['Go in and look', 'labour', 'A cracked prop. You put in two.', 'You look at it until it looks at you.'],
        ['Pull the cart yourself', 'strength', 'Nine carts. The pony watches with respect.', 'You see what the pony meant.']]],
    ['A prop has started to talk. It is only creaking, so far.', [
        ['Get everybody out, quietly', 'guard', 'You are the last out and nobody ran.', 'Somebody hears the word quietly, and runs.'],
        ['Put another one beside it', 'labour', 'The two of them settle down together.', 'It was the other one.'],
        ['Hold it while they set the new one', 'strength', 'They take their time. You will be an inch shorter.', 'They take their time.']]],
    ['The lamp burns blue.', [
        ['Put it out and walk', 'guard', 'You count sixty steps in the dark, and there is the air.', 'You count sixty steps in the dark, and there is a wall.'],
        ['Open the west doors', 'agility', 'The wind comes through like a train, and the flame goes yellow.', 'They open inwards. The wind does not.'],
        ['Work out where it comes from', 'IQ', 'An old shaft that is on nobody\'s map. It is on yours.', 'You work it out sitting down, and have to be carried.']]],
    ['A rock the size of a piano is on the rails, and the cage goes up in half an hour.', [
        ['Break it up', 'labour', 'By the end it is only a lot of small ones.', 'It is a very good rock.'],
        ['Roll it', 'strength', 'It goes over, thinks, and goes the rest of the way.', 'It goes over, thinks, and comes back.'],
        ['One stick, well placed', 'IQ', 'It opens like a book.', 'The rock is gone. So are the rails.']]],
    ['Your side has been set against the night shift, for a barrel.', [
        ['Keep a steady pace', 'labour', 'They burn out at two. You are still going at five.', 'They do not burn out.'],
        ['Take the narrow end', 'agility', 'Nobody else fits. It is all coal in there.', 'You fit in. Out is another matter.'],
        ['Hit it like it owes you money', 'strength', 'The barrel is opened in your name.', 'You break the pick, and then the other pick.']]]]],
];
