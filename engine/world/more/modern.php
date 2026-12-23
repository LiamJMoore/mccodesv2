<?php
/**
 * More of the ready-made city: the modern things, and the shops that sell them. In the form items.php and places.php explain.
 * A game installed before there were any gets them from schema step 390 (engine/world/Topup.php), once.
 *
 * THE MAKERS. All of them invented, and few, so that a player gets to know them. Each has one joke and keeps to it:
 *   Nearly       the corner shop's own label. Everything is nearly the thing.
 *   Blimey       drinks with a warning on the side.
 *   Haar         vapes. Named after sea fog, and about as good for you.
 *   Whippet      trainers and tracksuits. Built for running; bought for standing about.
 *   Plinth       phones and what goes with them. This year's is last year's. The battery is sealed in.
 *   Thumbs       consoles.
 *   Nosy         drones, doorbells, anything that looks at people.
 *   Brenda       kitchen machines. She has opinions, and she is usually right.
 *   Bodger       yellow power tools. The battery is extra.
 *   Snord        furniture in a flat box, four screws short.
 *   Maison Nigel designer things, by Nigel, of Saltgate.
 *   Serenity     by Dave, who went away once for nine days.
 *   Skedaddle    scooters.
 *   Grimsditch   watches, of Geneva. Geneva Road, Unit 4.
 *   Stillhere    body armour. All of its reviews are from customers.
 *   Gribbly      small plastic people to collect.
 *   Quenby       for those who do not ask. Seriously expensive.
 *
 * PRICES. What is used up costs by the point what the old things of its size do, or a little more (tests/v4/goods_data.php
 * works it out); weapons and armour sit just under the old curve, and well under its top. The rest is for having: it
 * sells for a third to a half. Heirlooms lose a tenth. What is found and not sold is in MCC_TIP_LOCAL (engine/mods/Tip.php).
 */
return [
    'types' => ['clothes' => 'Clothes and Shoes', 'gadget' => 'Gadgets', 'home' => 'House and Garden'],
    'items' => [
        // ---- the corner shop
        'nearlybread' => ['food', 'Nearly Bread', 95, 32, 'Keeps for three weeks. It will not say how, and it has stopped blinking.', ['does' => [['hp', 35]]]],
        'nearlybeans' => ['food', 'Nearly Beans', 105, 35, 'Four tins for the price of three, if you can live with four.', ['does' => [['energy', 1], ['hp', 5]]]],
        'nearlysausages' => ['food', 'Nearly Sausages', 330, 115, 'Eight in a pack. Contains pork, and a short statement about the rest.', ['does' => [['energy', 3], ['hp', 15]]]],
        'nearlyeggs' => ['food', 'Nearly Eggs', 210, 72, 'From hens who have been shown a photograph of a field.', ['does' => [['energy', 2], ['hp', 10]]]],
        'nearlycola' => ['food', 'Nearly Cola', 190, 66, 'It has the colour, the bubbles and the confidence.', ['does' => [['energy', 2]]]],
        'nearlycrisps' => ['food', 'Nearly Crisps', 115, 40, 'A bag of air with a rumour of onion in it.', ['does' => [['will', 8]]]],
        'mealdeal' => ['food', 'Nearly Meal Deal', 500, 180, 'You have stood here for nine minutes, and it was always going to be the chicken.', ['does' => [['energy', 5]]]],
        'nearlygin' => ['food', 'Nearly Gin', 500, 175, 'Juniper was in the room.', ['does' => [['will', 33], ['hp', -5]]]],
        'fullnearly' => ['food', 'The Full Nearly', 0, 520, 'Sausage, egg, beans and fried bread, for a morning after. Every part of it is nearly breakfast.', ['does' => [['energy', 14], ['hp', 60]]]],
        'blimey' => ['food', 'Blimey Energy Drink', 185, 64, 'Tastes of blue. Do not read the side of the can while you are holding the can.', ['does' => [['energy', 2]]]],
        'blimeyzero' => ['food', 'Blimey Zero', 410, 140, 'No sugar. What there is instead has a number.', ['does' => [['energy', 4]]]],
        'blimeybig' => ['food', 'Blimey Colossal Can', 1500, 525, 'A litre. The ring pull takes both hands, and soon you will not be able to feel either.', ['does' => [['energy', 14], ['hp', -10]]]],
        'blimeynight' => ['food', 'Blimey Midnight', 5150, 1800, 'Banned in one country and compulsory in another. You can hear your own hair.', ['does' => [['energy', 26], ['will', -20]]]],
        'haarblue' => ['food', 'Haar Blue Vape', 255, 88, 'Blue flavour. It was a fruit once, in a meeting.', ['does' => [['will', 15]]]],
        'haarcustard' => ['food', 'Haar Custard Vape', 510, 180, 'You have not left the room, but the room has left you.', ['does' => [['will', 32]]]],
        'haarplain' => ['food', 'Haar Unflavoured Vape', 130, 45, 'For purists. There are two of them, and they do not get on.', ['does' => [['will', 9]]]],
        'haarmachine' => ['food', 'Haar Cloud Machine', 2300, 820, 'Ships have been turned away from the coast.', ['does' => [['will', 133]]]],
        'bagforlife' => ['keep', 'Bag for Life', 40, 12, 'This is your ninth life.', []],

        // ---- the grill
        'kebab' => ['food', 'Cheeky Kebab', 690, 240, 'It seemed like a good idea at the time, and the time was two in the morning.', ['does' => [['energy', 7]]]],
        'doner' => ['food', 'Large Doner With Everything', 2130, 745, 'Everything includes the napkin, so go carefully.', ['does' => [['energy', 16], ['hp', 50]]]],
        'cheesychips' => ['food', 'Chips and Cheese', 560, 195, 'One fork, three friends, and a treaty about the corners.', ['does' => [['energy', 5], ['hp', 30]]]],
        'battered' => ['food', 'Battered Sausage', 430, 150, 'It has been battered twice and it does not wish to press charges.', ['does' => [['energy', 4], ['hp', 10]]]],
        'currysauce' => ['food', 'Curry Sauce in a Tub', 170, 58, 'Neither a curry nor, strictly, a sauce. Nobody has ever sent it back.', ['does' => [['will', 11]]]],
        'chillisauce' => ['food', 'Sign Here Chilli Sauce', 650, 225, 'There is mild, there is hot, and there is a form.', ['does' => [['will', 45], ['hp', -15]]]],
        'bucket' => ['food', 'Family Chicken Bucket', 2800, 975, 'Serves four. Served one. Say nothing.', ['does' => [['energy', 20], ['hp', '10%']]]],
        'pizza' => ['food', 'Midnight Pizza', 1350, 470, 'Half of it is for tomorrow. Tomorrow has been told not to get its hopes up.', ['does' => [['energy', 11], ['hp', 40]]]],
        'lambleg' => ['melee', 'Frozen Leg of Lamb', 4900, 1900, 'A blunt instrument at midnight, and by one in the afternoon, lunch.', ['weapon' => 15]],

        // ---- screens and dreams
        'plinth' => ['gadget', 'Plinth Phone 14', 1250, 440, 'The same as the 13, in a colour called Regret.', ['does' => [['will', 80]]]],
        'plinthbig' => ['gadget', 'Plinth Phone 14 Enormous', 4500, 1600, 'It does not fit the pocket, the hand or the budget.', ['does' => [['will', 220]]]],
        'plinthbuds' => ['gadget', 'Plinth Buds', 830, 290, 'One for each ear. By Friday, one.', ['does' => [['will', 53]]]],
        'plinthtablet' => ['gadget', 'Plinth Tablet', 3200, 1120, 'Bought for work. They have never been introduced.', ['does' => [['will', 170]]]],
        'plinthlaptop' => ['gadget', 'Plinth Laptop', 8200, 2900, 'One hole in the side, for everything, and the wrong shape for all of it.', ['does' => [['IQ', 5]]]],
        'plinthband' => ['gadget', 'Plinth Wrist Thing', 2700, 950, 'It tells you to stand up. You were running from the police.', ['does' => [['agility', 45]]]],
        'ringlight' => ['gadget', 'Ring Light', 620, 215, 'Makes anybody look rested, innocent, or interrogated.', ['does' => [['will', 40]]]],
        'busspeaker' => ['gadget', 'Speaker for the Back of the Bus', 1180, 410, 'One song, forty strangers, and not a pair of headphones between them.', ['does' => [['will', 74]]]],
        'selfiestick' => ['melee', 'Selfie Stick', 330, 115, 'Extends to three feet. So does the disapproval.', ['weapon' => 6]],
        'buttonphone' => ['gadget', 'Phone With Buttons', 480, 190, 'It does calls, texts and a snake. Last charged in another century, and still at ninety percent.', []],
        'flipphone' => ['gadget', 'Flip Phone', 720, 290, 'There has never been a better way to end a conversation.', []],
        'burner' => ['gadget', 'Burner Phone', 340, 130, 'Three numbers in it, and two of those are the same man.', []],
        'keyphone' => ['gadget', 'Phone With a Tiny Keyboard', 950, 380, 'A generation of businessmen wore their thumbs out on this, and for what.', []],
        'cable' => ['gadget', 'Mystery Cable', 60, 20, 'It fits nothing you own. The day you throw it out, it will.', []],
        'adapter' => ['gadget', 'Adapter for an Adapter', 140, 50, 'It turns the wrong plug into a different wrong plug.', []],
        'lostcharger' => ['gadget', 'Charger for a Phone You Lost', 90, 30, 'Kept in case the phone comes back and is hungry.', []],

        // ---- container nine
        'runners' => ['clothes', 'Whippet Runners', 3400, 1100, 'Worn by athletes in the advert, and by everybody else outside the off licence.', ['does' => [['agility', 60]]]],
        'hightops' => ['clothes', 'Whippet High Tops', 5800, 1950, 'Ankle support, for people whose ankles have been called as witnesses.', ['does' => [['agility', 100]]]],
        'airless' => ['clothes', 'Whippet Airless', 1750, 600, 'The only trainer with the air taken out. You pay extra for the nothing.', ['does' => [['agility', 30]]]],
        'sliders' => ['clothes', 'Whippet Sliders', 480, 165, 'With socks they are a uniform. Without, they are a confession.', ['does' => [['will', 31]]]],
        'tracksuit' => ['clothes', 'Whippet Tracksuit', 3400, 1100, 'It has never been near a track. It has been near a great many magistrates.', ['does' => [['guard', 60]]]],
        'joggers' => ['clothes', 'Whippet Bottoms', 1150, 390, 'The top half went to court without you.', ['does' => [['strength', 20]]]],
        'puffer' => ['armour', 'Whippet Puffer Jacket', 2700, 1100, 'Nine hundred ducks gave something up for this, and none of them looked half as good in it.', ['armor' => 5]],
        'buckethat' => ['clothes', 'Whippet Bucket Hat', 700, 245, 'Brim all the way round, so nobody can tell which way you are lying.', ['does' => [['will', 45]]]],
        'nanbalaclava' => ['armour', 'Balaclava From Your Nan', 310, 110, 'She knows exactly what it is for. She has done lovely work round the eyes.', ['armor' => 2]],
        'nextshirt' => ['clothes', 'Football Shirt From Next Season', 1550, 540, 'Somebody else is already number nine on it. He has not been told either.', ['does' => [['will', 96]]]],
        'scooter' => ['gadget', 'Skedaddle E-Scooter', 8700, 3000, 'Fifteen miles an hour, silent, and legal nowhere that you have ever seen one.', ['does' => [['agility', 150]]]],
        'scooterlid' => ['armour', 'Skedaddle Helmet', 800, 280, 'Comes in the box with the scooter, and stays in it.', ['armor' => 3]],
        'boxfresh' => ['heirloom', 'Unworn Whippet Ones', 30000, 26500, 'Never worn, never laced, never breathed on. The box has its own box.', []],

        // ---- maison nigel
        'nigelbag' => ['keep', 'Nigel Carrier Bag', 150, 50, 'Stiff paper, rope handles. It outlives whatever was in it by eleven years.', []],
        'nigelkeyring' => ['keep', 'Nigel Keyring', 900, 330, 'The cheapest thing in the shop. They wrap it in tissue, slowly, so that you know.', []],
        'nigelbum' => ['keep', 'Nigel Belt Bag', 3900, 1550, 'It was called something else when your dad wore it, and it cost what this one charges for the zip.', []],
        'nigelshades' => ['gift', 'Nigel Sunglasses', 2250, 790, 'For indoors, chiefly.', ['does' => [['will', 131]]]],
        'nigelcandle' => ['gift', 'Nigel Scented Candle', 1550, 540, 'Notes of leather, wet dog and the Saltgate ring road.', ['does' => [['will', 97]]]],
        'nigelhim' => ['gift', 'Nigel for Him', 3100, 1090, 'Two sprays is a man. Three is a warning.', ['does' => [['will', 168]]]],
        'nigelcap' => ['gift', 'Nigel Baseball Cap', 1180, 410, 'It says Nigel on it. That is the design.', ['does' => [['will', 76]]]],
        'nigeldog' => ['gift', 'Nigel Coat for a Small Dog', 5200, 1850, 'The dog knows what it cost. The dog has changed.', ['does' => [['will', 245]]]],
        'nigelweekend' => ['gift', 'Nigel Weekend Bag', 26000, 9500, 'Big enough for two shirts, a passport and a sudden decision.', ['does' => [['will', 730]]]],
        'nigelsmall' => ['gift', 'The Small Nigel', 52000, 19000, 'A handbag that holds a lipstick or a grudge, but not both.', ['does' => [['will', 1250]]]],
        'nigelcoat' => ['armour', 'Nigel Trench Coat', 58000, 27000, 'There are eleven pockets, and he will only tell you about nine.', ['armor' => 17]],

        // ---- the trade counter
        'drill' => ['gadget', 'Bodger Cordless Drill', 2850, 1000, 'Comes with everything but the battery, which is where the money is.', ['does' => [['labour', 60]]]],
        'grinder' => ['gadget', 'Bodger Angle Grinder', 4800, 1700, 'Makes the noise that gets a whole street to close its windows.', ['does' => [['labour', 100]]]],
        'laser' => ['gadget', 'Bodger Laser Level', 6000, 2100, 'Proves that the wall is wrong. The wall was here first.', ['does' => [['IQ', 4]]]],
        'siteradio' => ['gadget', 'Bodger Site Radio', 1120, 390, 'Covered in paint. Gets one station, which is also covered in paint.', ['does' => [['will', 72]]]],
        'tapemeasure' => ['gadget', 'Bodger Tape Measure', 640, 220, 'Nobody can pick it up without letting it snap back and saying right then.', ['does' => [['labour', 13]]]],
        'workboots' => ['clothes', 'Bodger Work Boots', 1950, 680, 'Steel toes, tested by dropping things on Gary.', ['does' => [['labour', 40]]]],
        'hivis' => ['tonic', 'Bodger Hi-Vis Vest', 1950, 650, 'Carry a clipboard and a ladder and you may walk out of anywhere.', ['does' => [['jail', -21]]]],
        'gaffer' => ['medical', 'Roll of Gaffer Tape', 170, 58, 'Not a medical product, says the doctor, admiring the work.', ['does' => [['hp', 70]]]],
        'bigbox' => ['gadget', 'Bodger Big Yellow Toolbox', 9800, 3400, 'Four trays, ninety drawers, and one ten millimetre socket, missing.', ['does' => [['labour', 200]]]],
        'breaker' => ['melee', 'Bodger Breaker Bar', 14000, 5300, 'For undoing what the last man did up, or the last man.', ['weapon' => 21]],
        'nailgun' => ['gun', 'Bodger Nail Gun', 9800, 3800, 'For putting up shelves, and for putting up with nobody.', ['weapon' => 19]],
        'chainsaw' => ['melee', 'Bodger Chainsaw', 68000, 26000, 'Starts on the ninth pull, which is the one with the feeling in it.', ['weapon' => 36]],

        // ---- the outdoor room
        'snordchair' => ['home', 'Snord Garden Chair', 1100, 380, 'Four screws short. So was whoever drew the instructions.', ['does' => [['will', 70]]]],
        'snordsofa' => ['home', 'Snord Rattan Corner Sofa', 26500, 9300, 'Seats nine in the brochure and one cat in practice.', ['does' => [['will', 745]]]],
        'snordshed' => ['home', 'Snord Flat Pack Shed', 14500, 5000, 'Day one, the floor. Day two, the walls. Day three, you live in the car.', ['does' => [['labour', 290]]]],
        'patioheater' => ['home', 'Patio Heater', 3150, 1100, 'Warms the whole sky by a very small amount.', ['does' => [['will', 169]]]],
        'firepit' => ['home', 'Fire Pit', 5500, 1900, 'A hole with a delivery charge. By ten everybody is telling the truth.', ['does' => [['will', 252]]]],
        'barbecue' => ['home', 'Barbecue With Its Own Fridge', 47000, 16500, 'Six burners, two lamps and a sink. The sausages will still be black.', ['does' => [['will', 1170]]]],
        'hottub' => ['home', 'Hot Tub With a Past', 98000, 34000, 'Its last owners were a rugby club. It has been emptied. It has not been forgiven.', ['does' => [['will', 2000]]]],
        'mower' => ['home', 'Robot Lawnmower', 14600, 5110, 'It has a map of your garden, a name, and no loyalty at all.', ['does' => [['will', 480]]]],
        'jetwash' => ['home', 'Pressure Washer', 6900, 2400, 'Somebody has written their name across the patio, in clean.', ['does' => [['labour', 145]]]],
        'flamingo' => ['gift', 'Inflatable Flamingo', 560, 195, 'Goes down slowly over an evening, like everybody.', ['does' => [['will', 36]]]],
        'trimmer' => ['melee', 'Bodger Hedge Trimmer', 29500, 11200, 'It does privet, laurel, and people who lean over the privet.', ['weapon' => 27]],
        'boulder' => ['melee', 'Decorative Boulder', 1150, 400, 'It is a rock. It costs forty times what a rock costs, because it has been chosen.', ['weapon' => 9]],
        'fishgnome' => ['home', 'Fishing Gnome', 850, 320, 'Forty years without a bite. He is thinking of telling his wife.', []],
        'spygnome' => ['home', 'Gnome With Binoculars', 1100, 420, 'He faces the house.', []],
        'holdgnome' => ['home', 'Gnome on Hold', 1300, 500, 'He is ninth in the queue, and his call is important to somebody.', []],
        'wallgnome' => ['home', 'Gnome Facing the Wall', 1500, 580, 'Do not ask what he did. He will tell you.', []],
        'serenegummies' => ['gift', 'Serenity Gummies by Dave', 780, 270, 'Dave went away for nine days once. Now there are gummies.', ['does' => [['will', 50]]]],
        'serenepowder' => ['tonic', 'Serenity Protein by Dave', 3450, 1100, 'Chocolate flavour. Flavour is the only word of that they would put in writing.', ['does' => [['strength', 60]]]],
        'serenemat' => ['tonic', 'Serenity Yoga Mat by Dave', 1150, 380, 'Every pose is named after an animal in some kind of difficulty.', ['does' => [['guard', 20]]]],
        'sereneplunge' => ['tonic', 'Serenity Ice Barrel by Dave', 8700, 3000, 'You get in, you see God, you get out, and you tell everybody at work about it.', ['does' => [['guard', 150]]]],
        'serenedrip' => ['medical', 'Serenity Vitamin Drip by Dave', 8600, 3000, 'The same as a glass of squash and a lie down, but through the arm.', ['does' => [['hp', '100%'], ['will', 150], ['hospital', -25]]]],

        // ---- thumbs up
        'thumbsfive' => ['gadget', 'Thumbs Five', 13900, 4865, 'Out of stock for two years, and out of date a week after that.', ['does' => [['will', 465]]]],
        'thumbspocket' => ['gadget', 'Thumbs Pocket', 3200, 1120, 'Turns any train into your train.', ['does' => [['will', 171]]]],
        'thumbsface' => ['gadget', 'Thumbs Headset', 25500, 8900, 'You can be anywhere in the universe, as far as the coffee table.', ['does' => [['will', 720]]]],
        'thumbsdrift' => ['gadget', 'Thumbs Controller With a Drift', 470, 165, 'Walks slightly to the left for ever. So did your uncle.', ['does' => [['will', 30]]]],
        'simrig' => ['gadget', 'Racing Seat With No Car', 48500, 17000, 'Costs what a car costs, corners better, and has never once been to the shops.', ['does' => [['will', 1190]]]],
        'gamechair' => ['gadget', 'Chair for a Champion', 6300, 2200, 'Built like the seat of a racing car, for people who have not stood up since Tuesday.', ['does' => [['will', 280]]]],
        'glowkeys' => ['gadget', 'Keyboard With Every Colour In It', 1580, 550, 'Clicks like a typewriter falling downstairs. You type no faster, but you type visibly.', ['does' => [['will', 98]]]],
        'arcade' => ['gadget', 'Retired Pub Fruit Machine', 112000, 39000, 'Three lemons, stuck. The pub closed round it.', ['does' => [['will', 2160]]]],
        'drone' => ['gadget', 'Nosy Little Drone', 6000, 2100, 'It can see over the fence, and it does not like what they have done with the extension.', ['does' => [['IQ', 4]]]],
        'dronepro' => ['gadget', 'Nosy Big Drone', 28800, 10080, 'Four rotors, two cameras and one injunction.', ['does' => [['IQ', 16]]]],
        'doorbell' => ['gadget', 'Nosy Doorbell', 2750, 960, 'Forty hours of a cat, and one minute missing, which was the minute.', ['does' => [['IQ', 2]]]],
        'boxedone' => ['heirloom', 'Thumbs One Still Sealed', 78000, 69000, 'Nobody has opened it. It contains a console, a brick or a lesson.', []],

        // ---- the brenda outlet
        'airfryer' => ['home', 'Brenda Air Fryer', 1080, 375, 'Chips, salmon, toast, and once a sock. Whoever owns one will be telling you about it.', ['does' => [['energy', 10], ['hp', 20]]]],
        'kettle' => ['home', 'Brenda Kettle', 400, 140, 'Boils in one minute and asks how you are for ten.', ['does' => [['will', 25]]]],
        'toaster' => ['home', 'Brenda Toaster', 320, 110, 'There are nine settings. Eight of them are charcoal.', ['does' => [['energy', 3], ['hp', 10]]]],
        'slowcooker' => ['home', 'Brenda Slow Cooker', 2600, 905, 'Put it on at eight, forget it, and come home to somebody who has been thinking of you.', ['does' => [['energy', 19], ['hp', '10%']]]],
        'podmachine' => ['home', 'Brenda Coffee Pod Machine', 7200, 2520, 'One pod, one sip, one small landfill.', ['does' => [['energy', 31]]]],
        'speaker' => ['home', 'Brenda in a Speaker', 1650, 575, 'She hears everything and she is not angry, just disappointed.', ['does' => [['will', 101]]]],
        'robovac' => ['home', 'Brenda Robot Vacuum', 5900, 2050, 'It found your other Bud on Friday. It ate it on Friday.', ['does' => [['will', 265]]]],
        'smartfridge' => ['home', 'Brenda Fridge With a Screen', 64000, 22000, 'It knows what you ate, at what time, and that you were standing up.', ['does' => [['will', 1450]]]],
        'pan' => ['melee', 'Brenda Heavy Pan', 2600, 990, 'Eggs slide straight off it. So do people.', ['weapon' => 12]],
        'juicer' => ['home', 'Brenda Juicer', 3600, 1260, 'A sack of carrots goes in, and a small glass of being right comes out.', ['does' => [['hp', '100%']]]],
        'blanket' => ['medical', 'Brenda Electric Blanket', 1300, 455, 'Three heats: chilly, lovely, and a visit from the fire brigade.', ['does' => [['hospital', -16], ['will', 5]]]],

        // ---- small plastic people
        'gribkeith' => ['keep', 'Gribbly Called Keith', 650, 260, 'Two inches high and already tired. One of six.', []],
        'gribkeithnot' => ['keep', 'Gribbly Who Is Not Keith', 650, 255, 'He would like that made clear. One of six.', []],
        'gribsusan' => ['keep', 'Gribbly Called Susan', 700, 280, 'Comes with a clipboard. The clipboard is not removable. One of six.', []],
        'gribcolonel' => ['keep', 'Gribbly Called the Colonel', 780, 300, 'No other Gribbly will confirm his service record. One of six.', []],
        'gribtwo' => ['keep', 'Gribbly With Two Heads', 900, 350, 'A mistake at the factory. The left one says that it is the right one. One of six.', []],
        'blindbox' => ['gift', 'Blind Box of Regret', 570, 200, 'You wanted to know what was in it. Now you do, and it is another Keith.', ['does' => [['will', 37]]]],
        'goosecard' => ['keep', 'Trading Card of a Goose', 2400, 1000, 'Attack, nine. Defence, nine. Weakness, none known.', []],
        'shinygoose' => ['heirloom', 'Shiny Goose First Printing', 120000, 106000, 'Somebody will always pay this for a goose. Somebody always has.', []],
        'jigsaw' => ['tonic', 'Jigsaw of a White Wall', 2700, 940, 'A thousand pieces, nine hundred and ninety nine of them in the box.', ['does' => [['IQ', 2]]]],
        'boardgame' => ['tonic', 'Board Game With a Long Rulebook', 6000, 2100, 'Four hours, of which three are Martin reading out loud.', ['does' => [['IQ', 4]]]],
        'foamsword' => ['melee', 'Foam Sword', 95, 32, 'For ages six and up. You are up.', ['weapon' => 4]],
        'signednobody' => ['keep', 'Signed Photograph of Nobody', 480, 170, 'To Darren, best wishes. Nobody can place him, but they all agree he was lovely.', []],
        'bossmug' => ['keep', 'Fairly Good Boss Mug', 260, 95, 'They had a whip round, and then a discussion.', []],
        'bankmug' => ['keep', 'Mug From a Bank That Failed', 420, 160, 'The handle has been guaranteed by the taxpayer.', []],
        'insidemug' => ['keep', 'Mug With the Handle Inside', 560, 210, 'It won a prize for design and burned three of the judges.', []],

        // ---- stillhere seconds
        'ankles' => ['armour', 'Stillhere Ankle Guards', 180, 62, 'For the two percent of you that nobody has ever aimed at.', ['armor' => 1]],
        'riothelmet' => ['armour', 'Stillhere Visor Helmet', 5400, 2300, 'The dent was there when they bought it. So was the last owner.', ['armor' => 7]],
        'stabvest' => ['armour', 'Stillhere Stab Vest', 16500, 7200, 'Machine washable, and it has needed to be.', ['armor' => 11]],
        'leathers' => ['armour', 'Set of Motorbike Leathers', 25500, 11200, 'There is a long scrape down the left side, and he is still proud of it.', ['armor' => 13]],
        'undervest' => ['armour', 'Stillhere Under Shirt', 74000, 33000, 'Nobody can tell that you are wearing it until they are cross and out of bullets.', ['armor' => 19]],
        'softvest' => ['armour', 'Stillhere Soft Vest', 152000, 67000, 'Five stars. Would be shot again.', ['armor' => 25]],
        'carrier' => ['armour', 'Stillhere Plate Carrier', 530000, 235000, 'Forty loops on the front for things you will not be able to reach.', ['armor' => 37]],
        'ceramic' => ['armour', 'Stillhere Ceramic Plates', 1800000, 790000, 'The same stuff as your bathroom, except that it is on your side.', ['armor' => 52]],
        'fullkit' => ['armour', 'Stillhere Whole Outfit', 9000000, 3950000, 'You will need a friend to put it on, and a wider door.', ['armor' => 82]],
        'mints' => ['food', 'Tin of Stillhere Mints', 150, 52, 'Given away with every vest. Some of the tins have a dent in them too.', ['does' => [['will', 10]]]],
        'trauma' => ['medical', 'Stillhere Trauma Kit', 5700, 2000, 'The instructions are in pictures, for when you have gone off words.', ['does' => [['hospital', -50], ['hp', '25%']]]],
        'coldpack' => ['medical', 'Stillhere Cold Pack', 1250, 440, 'Squeeze, shake, and press it to the decision you made.', ['does' => [['hospital', -16]]]],

        // ---- quenby of carrow
        'grimdiver' => ['keep', 'Grimsditch Diver', 14000, 5900, 'Good to three hundred metres. You are good to about four.', []],
        'grimpilot' => ['keep', 'Grimsditch Pilot', 21000, 8800, 'Shows the time in two cities, so you can be late in both.', []],
        'grimdress' => ['keep', 'Grimsditch Evening', 36000, 15000, 'So thin that there is no room in it for the seconds.', []],
        'winder' => ['gift', 'Machine That Wears Your Watch', 72000, 25000, 'It walks about all day on your behalf, so that the watch does not feel neglected.', ['does' => [['will', 1600]]]],
        'quenbypen' => ['gift', 'Quenby Fountain Pen', 19600, 6860, 'For signing things that will be denied later in ballpoint.', ['does' => [['will', 595]]]],
        'putter' => ['melee', 'Quenby Golf Putter', 125000, 58000, 'It reads the green, it reads the room, and it follows through.', ['weapon' => 44]],
        'quenbyair' => ['gift', 'Quenby Jar of Air', 7400, 2600, 'Bottled at the top of a mountain by a man who was paid not to breathe out.', ['does' => [['will', 316]]]],
        'quenbybed' => ['home', 'Quenby Bed', 172000, 60000, 'Stuffed by hand with horsehair, silk and the weekends of eleven people.', ['does' => [['will', 2990]]]],
        'goldphone' => ['gadget', 'Quenby Gold Phone', 850000, 390000, 'There is a Plinth inside it. There is also a button for the butler, and there is a butler.', []],
        'quenbywatch' => ['heirloom', 'Quenby Perpetual', 420000, 375000, 'It will still be right in four hundred years. You will be late.', []],
        'dogcollar' => ['heirloom', 'Diamond Collar for a Bad Dog', 1300000, 1160000, 'Nobody tells him off now. Nobody can afford to.', []],
        'blankcanvas' => ['heirloom', 'Signed Blank Canvas', 5200000, 4650000, 'The artist says that it is finished. The artist says that about most people.', []],
        'ninthjet' => ['heirloom', 'One Ninth of a Jet', 14000000, 12500000, 'You own it on alternate Thursdays. Your part is mostly wing.', []],
        'submarine' => ['heirloom', 'Submarine With Two Seats', 38000000, 34000000, 'A cup holder, a bell and a view of the inside of the sea.', []],

        // ---- nobody sells these: they turn up at the Tip, each in its own kind of rubbish
        'scratchcard' => ['keep', 'Scratched Scratchcard', 0, 60, 'Somebody else has already been disappointed, so it is really very relaxing.', []],
        'oldcheese' => ['keep', 'Cheese From a Previous Year', 0, 210, 'It has outlived the fridge, the flat and the relationship.', []],
        'gribnone' => ['keep', 'Gribbly With No Name', 0, 640, 'They stopped making him after a week and will not discuss it. The sixth of six.', []],
        'foamfinger' => ['keep', 'Giant Foam Finger', 0, 230, 'Number one, it says, from the bottom of a skip.', []],
        'workmug' => ['keep', 'Mug Stolen From Work', 0, 310, 'It says do not take this mug. It has been said on nine desks.', []],
        'lanyard' => ['keep', 'Lanyard From a Conference', 0, 180, 'Hello, my name is Ian. Any door in the city will open for Ian.', []],
        'badgnome' => ['home', 'Gnome With No Explanation', 0, 760, 'The other gnomes stop talking when he is put down among them.', []],
        'allenkey' => ['gadget', 'Allen Key of Unknown Origin', 0, 90, 'It came with something. Whatever it was is now slightly loose.', []],
        'niglebag' => ['keep', 'Nigle Handbag', 0, 1400, 'It says Nigle. The stitching is a good deal better than on the real one.', []],
        'lefttrainer' => ['clothes', 'Left Trainer', 0, 260, 'Size nine. The right one is in another container, getting on with its life.', []],
        'brickphone' => ['gadget', 'Phone the Size of a Brick', 0, 900, 'It took one call in its life, on a beach, from another man with one of these.', []],
        'grimstopped' => ['keep', 'Grimsditch That Has Stopped', 0, 1900, 'Ten past four. Something happened at ten past four.', []],

        // ---- and these are sets, put together in the workshop
        'drawer' => ['heirloom', 'The Drawer', 0, 260, 'Every house has one. If it is ever emptied, the house falls down.', []],
        'mugtree' => ['heirloom', 'Mug Tree of Shame', 0, 1200, 'Four mugs, four stories, and a tea towel to put over it when people come round.', []],
        'phonewall' => ['heirloom', 'Every Phone You Ever Had', 0, 2700, 'Framed, in order. You can watch yourself becoming easier to find.', []],
        'gnomes' => ['heirloom', 'Parliament of Gnomes', 0, 4400, 'Five of them in a ring. They have formed a government, and it is not the worst this year.', []],
        'gribblies' => ['heirloom', 'All Six Gribblies in a Case', 0, 3700, 'The one with no name is at the back. In the morning he is always nearer the front.', []],
        'nigelall' => ['heirloom', 'The Complete Nigel', 0, 28000, 'Everything he ever made, on one shelf, and beside it the one that he did not.', []],
        'watchroll' => ['heirloom', 'Watch Roll of Grimsditches', 0, 58000, 'Four watches and four times. The one that has stopped is right twice a day, which is the record.', []],
    ],
    // [city, name, description, stock]
    'shops' => [
        [1, 'Nearly Local', 'Open till eleven. The self checkout does not believe you either.', ['nearlybread', 'nearlybeans', 'nearlysausages', 'nearlyeggs', 'nearlycola', 'nearlycrisps', 'mealdeal', 'nearlygin', 'blimey', 'blimeyzero', 'blimeybig', 'bagforlife', 'gribkeith']],
        [1, 'Screens and Dreams', 'They mend phones, unlock phones, and look at you when you say it is your phone.', ['plinth', 'plinthbig', 'plinthbuds', 'plinthtablet', 'plinthlaptop', 'plinthband', 'ringlight', 'busspeaker', 'selfiestick', 'burner', 'buttonphone', 'cable', 'adapter', 'lostcharger', 'haarblue', 'haarcustard', 'haarplain']],
        [2, 'Elbow Grease Grill', 'Shut from noon until it matters.', ['kebab', 'doner', 'cheesychips', 'battered', 'currysauce', 'chillisauce', 'pizza', 'bucket', 'lambleg', 'nearlycola']],
        [2, 'Container Nine', 'It fell off the back of a ship. It has been falling off for years.', ['runners', 'hightops', 'airless', 'sliders', 'tracksuit', 'joggers', 'puffer', 'buckethat', 'nanbalaclava', 'nextshirt', 'scooter', 'scooterlid', 'boxfresh', 'flipphone', 'haarmachine', 'gribkeithnot']],
        [3, 'Maison Nigel', 'You may touch it. They would rather that you did not.', ['nigelbag', 'nigelkeyring', 'nigelbum', 'nigelshades', 'nigelcandle', 'nigelhim', 'nigelcap', 'nigeldog', 'nigelweekend', 'nigelsmall', 'nigelcoat']],
        [4, 'Bodger Trade Counter', 'Trade only. Look as if your back hurts and nobody will ask.', ['drill', 'grinder', 'laser', 'siteradio', 'tapemeasure', 'workboots', 'hivis', 'gaffer', 'bigbox', 'breaker', 'nailgun', 'jetwash', 'trimmer', 'chainsaw', 'bossmug']],
        [5, 'The Outdoor Room', 'It used to be called a garden centre. There is a cafe, and past the cafe there is a man called Dave.', ['snordchair', 'snordsofa', 'snordshed', 'patioheater', 'firepit', 'barbecue', 'hottub', 'mower', 'boulder', 'fishgnome', 'spygnome', 'holdgnome', 'wallgnome', 'flamingo', 'serenegummies', 'serenepowder', 'serenemat', 'sereneplunge', 'serenedrip']],
        [6, 'Thumbs Up', 'No windows and no clock. The carpet has seen things and was chosen for it.', ['thumbsfive', 'thumbspocket', 'thumbsface', 'thumbsdrift', 'simrig', 'gamechair', 'glowkeys', 'arcade', 'boxedone', 'drone', 'dronepro', 'doorbell', 'keyphone', 'blimeynight', 'gribsusan']],
        [7, 'Brenda Factory Outlet', 'Slightly marked, slightly cross. No returns; she would only worry.', ['airfryer', 'kettle', 'toaster', 'slowcooker', 'podmachine', 'speaker', 'robovac', 'smartfridge', 'pan', 'juicer', 'blanket', 'bankmug']],
        [8, 'Small Plastic People', 'Nothing here has ever been taken out of its box, and that includes the owner.', ['gribkeith', 'gribkeithnot', 'gribcolonel', 'gribtwo', 'blindbox', 'goosecard', 'shinygoose', 'jigsaw', 'boardgame', 'foamsword', 'signednobody', 'insidemug']],
        [9, 'Stillhere Factory Seconds', 'Tested here, on site. Mind the wall. Mind Kevin.', ['ankles', 'riothelmet', 'stabvest', 'leathers', 'undervest', 'softvest', 'carrier', 'ceramic', 'fullkit', 'mints', 'trauma', 'coldpack']],
        [11, 'Quenby of Carrow', 'There is no price in the window. There is a chair, for afterwards.', ['grimdiver', 'grimpilot', 'grimdress', 'winder', 'quenbypen', 'putter', 'quenbyair', 'quenbybed', 'goldphone', 'quenbywatch', 'dogcollar', 'blankcanvas', 'ninthjet', 'submarine']],
    ],
    // the workshop: [name, makes, how many, level, fee, needs]
    'recipes' => [
        ['A Morning After', 'fullnearly', 1, 2, 60, ['nearlysausages' => 2, 'nearlyeggs' => 2, 'nearlybeans' => 1, 'nearlybread' => 1]],
        ['The Drawer Everybody Has', 'drawer', 1, 5, 50, ['cable' => 1, 'adapter' => 1, 'lostcharger' => 1, 'bagforlife' => 1, 'allenkey' => 1]],
        ['Six Gribblies, One Case', 'gribblies', 1, 42, 350, ['gribkeith' => 1, 'gribkeithnot' => 1, 'gribsusan' => 1, 'gribcolonel' => 1, 'gribtwo' => 1, 'gribnone' => 1]],
        ['Four Mugs and a Tree', 'mugtree', 1, 42, 100, ['bossmug' => 1, 'bankmug' => 1, 'insidemug' => 1, 'workmug' => 1]],
        ['Your Life in Handsets', 'phonewall', 1, 35, 250, ['brickphone' => 1, 'buttonphone' => 1, 'flipphone' => 1, 'keyphone' => 1, 'burner' => 1]],
        ['A Quorum of Gnomes', 'gnomes', 1, 22, 500, ['fishgnome' => 1, 'spygnome' => 1, 'holdgnome' => 1, 'wallgnome' => 1, 'badgnome' => 1]],
        ['All of Nigel', 'nigelall', 1, 20, 1500, ['nigelbag' => 1, 'nigelkeyring' => 1, 'nigelbum' => 1, 'nigelshades' => 1, 'nigelweekend' => 1, 'niglebag' => 1]],
        ['Four Watches, One Roll', 'watchroll', 1, 67, 3000, ['grimdiver' => 1, 'grimpilot' => 1, 'grimdress' => 1, 'grimstopped' => 1]],
    ],
];
