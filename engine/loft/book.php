<?php
declare(strict_types=1);
/**
 * LMCodes: the furniture book. Every piece that can stand in a home (engine/mods/Loft.php), a line each:
 *
 *   key | Name | group | style | price | WxD | layer | colours | more | solids | what the book says | what a caller says of it
 *
 * WxD is the floor it takes, in squares of half a metre, standing with its face to the front of the room.
 * layer: floor, rug (under everything), top (stands on a surface, or on the floor), wall, glass (hangs at a window), ceil.
 * more: top=74 a surface so many centimetres up; won=bosses:5 given for a deed, never sold; gift something a guest may
 *       bring; yours shows what the owner has done.
 * solids: the piece as a few plain blocks, "colour,x,z,up,w,d,h" in centimetres from the middle of its floor. 0 is the
 *       colour that was picked, the letters are in MCC_LOFT_INK. The drawn room is made of them (loft_draw()), and so are
 *       the shadows in the real one. The model itself is in js/loft/things.js under the same key.
 */
return <<<'BOOK'
stool|Bar stool|seats|plain|400|1x1|floor|oxblood bottle ink||0,0,0,68,36,36,8 k,0,0,0,8,8,68|A place to lean from.|Bar height. You have plans for this room.
kitchen|Kitchen chair|seats|country|250|1x1|floor|oak dove teal||0,0,0,42,40,40,5 0,0,-18,47,40,4,42|It has heard every argument in the house.|A kitchen chair. Honest. It has nothing to hide and nowhere to hide it.
bentwood|Bentwood chair|seats|grand|650|1x1|floor|walnut ebony oak||0,0,0,44,40,40,4 0,0,-18,48,36,3,44|Six bends and not one nail.|They have these at the cafe by the station. I am not asking.
wing|Wing chair|seats|grand|4800|2x2|floor|bottle oxblood mustard plum||0,0,4,14,78,72,30 0,0,-32,44,78,14,70 0,-34,0,44,10,58,34 0,34,0,44,10,58,34|High at the sides, so that nobody can read over your shoulder.|You could sit in that for a week and be found very well preserved.
club|Club chair|seats|deco|7500|2x2|floor|tan oxblood ink||0,0,4,8,88,82,34 0,0,-34,42,88,18,38 0,-36,4,42,16,76,22 0,36,4,42,16,76,22|Leather the colour of good whisky.|That chair has cost somebody a cow and a half.
sling|Sling chair|seats|modern|5200|2x2|floor|ink tan mustard||0,0,4,28,66,70,6 0,0,-30,34,66,8,50 k,0,0,0,70,70,4|Steel tube and one long piece of hide.|Is it finished?
rocker|Rocking chair|seats|country|1900|2x2|floor|oak walnut||0,0,4,38,54,50,5 0,0,-24,43,54,6,66 0,0,0,0,56,86,6|For thinking about what you have done.|It was moving when I came in. Was somebody sitting there?
sofa2|Loveseat|seats|country|6500|3x2|floor|rose teal cream||0,0,2,12,136,78,32 0,0,-32,44,136,16,42 0,-62,2,44,14,78,20 0,62,2,44,14,78,20|Two people, or one and a coat.|Room for two. How is that going?
chester|Chesterfield|seats|grand|24000|4x2|floor|oxblood bottle tan||0,0,2,10,194,84,34 0,0,-34,44,194,18,34 0,-88,2,44,18,84,28 0,88,2,44,18,84,28|Four hundred buttons, done by hand.|I counted the buttons while you were seeing to the drinks. There is one missing.
curve|The Aurelian sofa|seats|deco|120000|6x3|floor|cream rose teal||0,0,-20,12,280,80,32 0,0,-56,44,290,20,40 0,-118,20,12,46,84,32 0,118,20,12,46,84,32|Nine feet of velvet that goes round you like good news.|You do not sit on that. You are announced on it.
chaise|Chaise longue|seats|grand|38000|4x2|floor|plum bottle mustard||0,6,0,20,180,74,22 0,-78,0,42,22,74,46 w,0,0,0,176,66,14|For fainting, and for being talked out of things.|My aunt died on one of those. Very elegantly.
pouffe|Leather pouffe|seats|odd|1200|1x1|floor|tan oxblood teal||0,0,0,0,46,46,36|It goes where the feet are.|I nearly fell over that. I believe it moved.
bench|Window bench|seats|plain|3000|4x1|floor|navy bottle mustard||w,0,0,0,190,40,38 0,0,0,38,190,42,8|Three yards of looking out.|You could watch the whole street from there. I expect that is the idea.
crate|Packing crate|tables|plain|50|1x1|floor|oak|top=44|0,0,0,0,46,46,44|It came with the room. It is a table if you say so.|This one says THIS WAY UP and it is not.
side|Side table|tables|country|800|1x1|floor|walnut oak ebony|top=55|0,0,0,52,42,42,3 0,0,0,0,8,8,52|Holds a lamp, a glass and a grudge.|A ring on it already, look. Glasses. Nobody has any respect.
coffee|Coffee table|tables|plain|3200|3x2|floor|walnut oak ebony|top=40|0,0,0,36,136,70,4 0,-58,0,0,6,56,36 0,58,0,0,6,56,36|Low, long and in the way of every shin.|I have met that table. With my shin.
kidney|Kidney table|tables|modern|9500|3x2|floor|walnut cream teal|top=40|0,0,0,36,130,72,4 k,-40,0,0,5,5,36 k,40,0,0,5,5,36|The shape came to somebody in a dream.|Whose kidney?
dining|Dining table|tables|grand|14000|4x2|floor|mahogany walnut ebony|top=75|0,0,0,70,196,94,5 0,-70,0,0,12,60,70 0,70,0,0,12,60,70|Seats six, or two who are not speaking.|You should have people round. Not me. People.
partners|Partners' desk|tables|grand|32000|4x2|floor|walnut mahogany|top=77|0,0,0,72,190,92,5 0,-64,0,0,54,86,72 0,64,0,0,54,86,72 g,0,0,77,150,60,1|Drawers on both sides, for people who trust each other that far.|Two sets of drawers. Two sets of books, I suppose.
console|Console table|tables|deco|8500|3x1|floor|ebony cream walnut|top=82|0,0,0,78,140,38,4 b,-60,0,0,4,30,78 b,60,0,0,4,30,78|Thin, black, and expects flowers.|That wants flowers. Everything wants flowers. I brought none.
cardtable|Card table|tables|plain|6000|2x2|floor|bottle navy oxblood|top=72|w,0,0,68,92,92,4 0,0,0,72,80,80,1 w,0,0,0,10,10,68|Green cloth, and a small burn at the dealer's place.|Do you play? No. Do not tell me. I shall find out.
pedestal|Marble pedestal table|tables|deco|60000|2x2|floor|marble ink jade|top=74|0,0,0,68,94,94,6 0,0,0,0,30,30,68|One leg, half a ton.|How did you get that up the stairs? Who did you get to get that up the stairs?
cot|Iron bed|beds|plain|600|2x4|floor|dove navy oxblood||k,0,0,20,88,190,8 p,0,4,28,86,180,14 0,0,24,40,88,130,6 k,0,-92,20,88,4,74|Came out of a hospital. So did you.|You sleep there? I have slept there. Not there. The same bed.
double|Brass bed|beds|grand|11000|3x4|floor|cream oxblood teal||b,0,0,20,136,192,8 p,0,4,28,134,184,18 0,0,26,44,138,134,8 b,0,-94,20,138,5,100 b,0,94,20,138,5,50|Four brass knobs, one of them hollow.|One of those knobs unscrews. They always do.
roundbed|Round bed|beds|deco|240000|5x5|floor|plum cream ink||w,0,0,0,236,236,22 0,0,0,22,226,226,26 p,0,-70,48,150,50,14 0,0,-104,22,200,24,90|Nobody has ever found the end of it.|How do you know which way to lie? No. I do not want to be told.
screen|Folding screen|beds|odd|5500|3x1|floor|cream bottle ink||0,-46,0,0,46,8,170 0,0,6,0,46,8,170 0,46,0,0,46,8,170|Painted cranes on one side. On the other, whatever you put there.|Is there somebody behind that?
pendant|Enamel pendant|lamps|plain|900|1x1|ceil|bottle cream oxblood||0,0,0,205,40,40,18|A factory lamp that has come up in the world.|I like that light. It makes everybody look as if they had just told the truth.
chandelier|Chandelier|lamps|grand|180000|3x3|ceil|brass steel||v,0,0,200,110,110,60|Nine hundred drops. It rings when the train goes by.|Listen. When the train goes over. There. Like money.
standard|Standard lamp|lamps|country|1400|1x1|floor|cream rose mustard||b,0,0,0,26,26,3 b,0,0,3,4,4,137 l,0,0,140,42,42,28|Stands in the corner and minds its own business.|A good lamp. You can tell a person by whether they sit under the lamp or behind it.
arc|Arc lamp|lamps|modern|22000|3x1|floor|steel brass||m,-56,0,0,30,30,20 s,-56,0,20,4,4,170 l,50,0,170,36,36,16|Comes over from the other side of the room to see what you are reading.|It is looking at me.
torchere|Torchere|lamps|deco|12000|1x1|floor|brass ebony marble||0,0,0,0,30,30,4 0,0,0,4,8,8,160 l,0,0,164,40,40,14|Throws all its light at the ceiling, and lets the ceiling decide.|There were two of these in the foyer of the Aurelia. Before.
banker|Banker's lamp|lamps|grand|700|1x1|top|bottle oxblood navy||b,0,0,0,16,16,2 b,0,0,2,3,3,26 0,0,3,28,28,14,9|Green glass. Whatever you do under it looks like work.|Accounts? At this hour?
tablelamp|Table lamp|lamps|country|1100|1x1|top|teal cream oxblood||0,0,0,0,18,18,26 l,0,0,28,30,30,20|A pot with ideas.|That is a jar with a lamp in it. No, I like it. It is a jar with a lamp in it.
glasslamp|Glass-shade lamp|lamps|grand|35000|1x1|top|jade rose mustard||b,0,0,0,18,18,30 0,0,0,30,44,44,18|Two hundred and twelve pieces of glass and a great deal of lead.|Do not let anybody play ball in here.
candelabra|Candelabra|lamps|odd|900|1x1|top|brass steel||0,0,0,0,30,10,30 l,0,0,30,28,4,10|For when the electric is off, or when you want to be asked about it.|Candles. Either it is romance or it is the bill.
neon|Neon sign|lamps|odd|14000|3x1|wall|coral teal mustard rose||0,0,-18,130,120,6,46|Off the front of a place that is not there any more.|I knew the fellow who fell off the ladder putting that up. Not here. Where it was.
bookcase|Bookcase|cases|country|4200|2x1|floor|walnut oak ebony|top=182|0,0,-4,0,96,34,182|Five shelves. The bottom one is always the interesting one.|I have read that one. And that one. I lent you that one.
library|Library wall|cases|grand|85000|5x1|floor|mahogany walnut ebony||0,0,-4,0,246,36,250 b,60,20,0,40,6,230|With a ladder on a rail, so that you can be found up it.|Have you read them all? No, do not answer. Nobody likes either answer.
dresser|Chest of drawers|cases|plain|3800|2x1|floor|oak walnut cream|top=92|0,0,-2,0,94,42,92|The third drawer sticks. Things are safe in the third drawer.|The third drawer sticks. I was only looking for a spoon.
wardrobe|Wardrobe|cases|country|5600|3x1|floor|walnut oak||0,0,-2,0,134,44,196|Room for ten suits, or one person who should not be here.|I only opened it to hang my coat. Whose are those?
sideboard|Lacquer sideboard|cases|deco|48000|4x1|floor|ink oxblood jade|top=86|0,0,-2,8,190,42,78 b,0,-2,0,170,34,8|Twenty coats of lacquer and a week between each.|I can see my face in that. I shall stand over here.
strongbox|Floor safe|cases|plain|18000|2x2|floor|bottle ink dove|top=96|0,0,-4,0,74,68,96|There is nothing in it. It is there to be looked at while the real one is not.|Everybody has a safe. Everybody. I have been in some lovely ones.
drinksglobe|Drinks globe|cases|odd|26000|2x2|floor|mustard bottle||w,0,0,0,60,60,40 0,0,0,40,58,58,58|The world opens at the equator and there is gin in it.|I had one of those. The gin always comes out at Saltgate.
barcounter|Cocktail bar|cases|deco|150000|5x2|floor|ebony walnut oxblood|top=108|0,0,16,0,240,50,108 0,0,-38,0,240,22,60 v,0,-38,60,230,14,110|A counter, a mirror, forty bottles and a brass rail for the foot.|You have opened a bar and you have not told anybody. That is the best sort.
icebox|Icebox|cases|plain|2600|2x1|floor|white teal cream|top=140|0,0,-2,0,66,44,140|Hums a note just under E flat.|There is one egg in there. I did not touch it.
wireless|Cabinet wireless|play|country|5000|2x1|floor|walnut mahogany|top=100|0,0,-4,0,70,36,100|The dial glows. The news does not improve.|Is it always that station? It is always that station where I live too.
gramophone|Gramophone|play|grand|9000|1x1|top|brass oxblood bottle||w,0,0,0,38,38,16 0,4,-4,40,44,40,44|The horn has a dent in it from being right about a song.|Put something on. Something with no words. I have had enough words.
radiogram|Radiogram|play|modern|36000|3x1|floor|walnut ebony oak||0,0,-2,14,144,42,62 k,0,0,0,120,30,14|The lid is up and it is still going round.|It has been going round since I came in. There is no needle on it. I did not like to say.
upright|Upright piano|play|country|28000|3x2|floor|ebony walnut|top=122|0,0,-18,0,146,44,122 0,0,16,58,146,26,10 0,0,34,0,60,26,46|Out of a chapel. It only really knows hymns.|A above middle C is flat. I am sorry. Once you know, you know.
grand|Concert grand|play|grand|650000|4x4|floor|ebony white mahogany||0,0,-10,66,148,164,32 0,-20,-14,98,120,140,60 k,-60,40,0,10,10,66 k,60,40,0,10,10,66 k,0,-80,0,10,10,66 0,0,86,0,64,26,46|Nine feet of it. They took a window out to get it in.|Do you play? Then it is waiting. They do wait, you know.
bass|Double bass|play|odd|16000|2x1|floor|mahogany oak||0,0,0,4,62,26,110 0,0,-4,114,10,8,74|Left as security. Nobody has been back.|It hums when you talk. Go on. Talk.
billiards|Billiard table|play|grand|210000|6x3|floor|bottle navy oxblood|top=86|w,0,0,60,274,146,22 0,0,0,82,250,122,3 w,-110,-50,0,16,16,60 w,110,-50,0,16,16,60 w,-110,50,0,16,16,60 w,110,50,0,16,16,60|Slate, six pockets, and a slight lean toward whoever owns it.|It runs to the left. I shall not say another word about it.
jukebox|Jukebox|play|modern|75000|2x2|floor|coral teal mustard||0,0,-10,0,86,60,150|A hundred songs, and it only ever wants to play the one.|Who chose these? Number forty-one is a disgrace. Put on number forty-one.
chess|Chess set|play|odd|4000|1x1|top|marble walnut||0,0,0,0,40,40,4 k,-6,0,4,24,30,8|A game somebody left in the middle.|White has it in four. I will not say which four.
fortune|Fortune machine|play|odd|42000|1x1|floor|oxblood navy bottle||w,0,0,0,46,46,86 v,0,0,86,42,42,60 0,0,0,146,48,48,16|A lady in a glass box who knows, and gives you a card.|She gave me a card. It says YOU WILL VISIT A HOUSE. Well.
television|Television set|play|modern|30000|2x1|floor|walnut ebony cream|top=94|0,0,-2,20,72,42,74 k,0,0,0,56,30,20|One channel, four hours a day, mostly the back of a man's head.|Is that him? It is a small picture of him. It is him.
fern|Fern|green|country|300|1x1|top|terracotta cream teal||t,0,0,0,16,16,14 g,0,0,14,36,36,22|Lives on neglect and steam.|You must water that. You must not water that so much.
palm|Parlour palm|green|deco|2400|2x2|floor|brass terracotta ink||0,0,0,0,40,40,38 g,0,0,38,20,20,60 g,0,0,98,96,96,80|Eight feet of somewhere warmer.|I stood behind that for a minute. You get a very good view.
rubber|Rubber plant|green|modern|900|1x1|floor|terracotta cream navy||0,0,0,0,30,30,28 g,0,0,28,40,40,96|You cannot kill it. Several people have tried.|I had a cutting off one of those. It is taller than I am now. It has my coat.
cactus|Cactus|green|odd|250|1x1|top|terracotta mustard||0,0,0,0,14,14,12 g,0,0,12,12,12,22|Asks for nothing. Resents being asked.|We understand each other, it and I.
bonsai|Old pine in a dish|green|odd|45000|1x1|top|teal ink oxblood||0,0,0,0,40,26,8 w,-4,0,8,8,8,18 g,4,0,22,38,28,18|Two hundred years old and a foot high. It remembers the river.|It is older than the city. Do not smoke near it.
orchid|Orchid|green|deco|3000|1x1|top|ivory ink||0,0,0,0,14,14,14 g,0,0,14,16,12,8 r,6,0,22,26,12,30|Flowers once a year, out of spite.|She has come out! That is luck. Or it is the pipes.
aquarium|Fish tank|green|modern|64000|3x1|floor|ebony walnut||0,0,-2,0,144,42,70 v,0,-2,70,140,40,62|Eleven fish. There were twelve.|I counted eleven. Were there not twelve?
birdcage|Birdcage|green|grand|7000|1x1|floor|brass steel||0,0,0,0,24,24,90 0,0,0,90,44,44,76|He has two words, and neither is for company.|He has just told me something about you.
lemon|Lemon tree|green|grand|15000|2x2|floor|terracotta teal white||0,0,0,0,50,50,42 w,0,0,42,6,6,40 g,0,0,80,90,90,84|In a tub, by the glass, pretending.|May I take one? I have taken one.
ragrug|Rag rug|rugs|country|150|3x2|rug|oxblood teal mustard||0,0,0,0,140,92,1|Somebody's shirts, most of a winter.|I had a shirt like that bit there.
persian|Knotted carpet|rugs|grand|54000|6x4|rug|oxblood navy bottle||0,0,0,0,290,190,1|Four hundred knots to the inch, and a mistake in one corner, on purpose.|Find the mistake. There is always one. They leave it for somebody to find.
roundrug|Round rug|rugs|modern|9000|4x4|rug|mustard teal cream plum||0,0,0,0,190,190,1|A good place to put a table, or a person.|Round. Then where do you put the corner?
runner|Runner|rugs|plain|4400|6x2|rug|navy oxblood bottle||0,0,0,0,290,80,1|Shows people the way out.|It leads to the door. I can take a hint.
fanrug|Fan carpet|rugs|deco|88000|6x4|rug|teal ink rose||0,0,0,0,290,190,1|From the smoking room of a liner that was sold in three pieces.|I crossed on her. This was not all that was on the floor.
hide|Hide|rugs|odd|26000|4x3|rug|cream tan ink||0,0,0,0,180,130,1|It was like that when they found it.|It was a cow. It was somebody's favourite cow.
drapes|Velvet drapes|windows|grand|6000|3x1|glass|oxblood bottle plum mustard||0,-56,-14,4,34,14,230 0,56,-14,4,34,14,230|Heavy enough to keep out the cold and the neighbours.|You could hide in those. People do. I am told.
blinds|Slatted blinds|windows|plain|5000|3x1|glass|cream walnut dove||0,0,-18,110,140,5,100|For looking out in slices.|I walked past yesterday and I could see you in strips.
voile|Voile curtains|windows|modern|3500|3x1|glass|white rose sky||0,0,-16,4,140,6,230|They breathe in when a window is open somewhere.|They moved. There is no window open.
poster|Travel poster|walls|modern|200|2x1|wall|coral teal mustard||0,0,-23,118,66,3,96|Come to Halcyon Sound. Nobody says what for.|I have been. The poster is better.
landscape|Oil landscape|walls|grand|22000|3x1|wall|gold ebony||0,0,-22,116,136,5,94|A river, evening, cattle. The cattle are a later hand.|There used to be a man in that picture. By the gate. Look.
abstract|Untitled, No. 7|walls|modern|95000|3x1|wall|white ebony||0,0,-22,112,130,4,104|She painted it in an afternoon and explained it for ten years.|My niece could do that. She did, in fact. That is one of hers.
ancestor|Somebody's ancestor|walls|grand|31000|2x1|wall|gold ebony||0,0,-22,112,78,5,104|He came with the frame.|He does not look like you. He does not look like anybody who has ever been warm.
sunburst|Sunburst mirror|walls|deco|13000|2x1|wall|brass steel||0,0,-22,130,84,5,84|You, with rays coming out.|Everybody looks well in that. It is the only reason to own it.
wallclock|Station clock|walls|plain|1800|1x1|wall|ebony oxblood brass||0,0,-21,160,42,8,42|Four minutes fast, for catching trains.|Is that the time? It is not the time.
citymap|Survey of the city|walls|country|2700|3x1|wall|walnut ebony||0,0,-23,116,136,3,96|Every street, and in pencil, three that are not there.|Somebody has marked your building. In pencil. Quite recently.
stag|The stag|walls|country|17000|2x1|wall|walnut ebony||0,0,-20,150,40,8,40 o,0,0,160,30,40,40|He was here first.|He follows you with his eyes. Not me. You.
vase|Vase|small|deco|900|1x1|top|jade oxblood cream navy||0,0,0,0,18,18,34|Holds umbrellas until it is worth something.|My mother had the pair to that. She had both, in fact, for a while.
bust|Marble bust|small|grand|28000|1x1|top|marble ink||0,0,0,0,30,24,48|A poet or a tax collector. The nose would have told you.|Is it you? It is not unlike you. In a poor light.
telephone|Telephone|small|plain|600|1x1|top|ink cream oxblood||0,0,0,0,24,20,16|It rings when it is raining.|It rang when you were out of the room. I let it.
typewriter|Typewriter|small|plain|1500|1x1|top|ink bottle dove||0,0,0,0,34,32,18|The E is worn down. Whoever had it said "never" a great deal.|There is a sheet in it. It says DEAR SIR and then nothing. We have all been there.
decanter|Decanter and glasses|small|grand|2000|1x1|top|mustard oxblood jade||0,-4,0,0,14,14,26 v,10,4,0,9,9,9|Cut glass. It makes anything look like the good stuff.|Just a small one. That is not a small one.
bookstack|Stack of books|small|plain|120|1x1|top|oxblood navy bottle||0,0,0,0,26,20,18|The ones you mean to read.|You have a tram ticket at page nine in every one of these.
crystalball|Crystal ball|small|odd|5500|1x1|top|sky rose||b,0,0,0,18,18,6 0,0,0,6,20,20,20|It shows the room, upside down. That is all it shows.|There is somebody in there. Oh. It is me.
marblefig|The Bather, in marble|show|grand|400000|2x2|floor|marble ink||m,0,0,0,60,60,70 0,0,0,70,40,36,130|She has been about to step into the water for two thousand years.|She looks cold. Put something on her. Put a lamp on her, I mean.
armoursuit|Suit of armour|show|odd|135000|1x1|floor|steel ebony||k,0,0,0,46,46,8 0,0,0,8,44,30,172|Empty. You can check.|I said good evening to it. Twice.
longcase|Longcase clock|show|country|40000|1x1|floor|mahogany walnut||0,0,-4,0,44,32,214|It has outlived everybody who ever wound it.|I can hear every one of my own minutes going by. Lovely thing.
fountain|Indoor fountain|show|grand|1200000|4x4|floor|marble ink||0,0,0,0,186,186,40 0,0,0,40,24,24,60 0,0,0,100,84,84,14|It was in the square until the Tuesday.|Is that not the one from the square? I shall not ask twice.
telescope|Brass telescope|show|odd|70000|2x2|floor|brass ink||w,0,0,0,60,60,110 0,0,0,110,26,96,40|For stars, and for the fourth floor of the Meridew.|You can read a letter on the ninth floor of the Exchange with that. So I should think.
goldcat|The gold cat|show|deco|2500000|1x1|top|gold||0,0,0,0,26,34,46|Solid. It took two men and a doctor.|That is not brass. That is not brass, is it. I am going to stand very still.
rocket|Lunar model|show|modern|185000|2x2|floor|coral steel||k,0,0,0,60,60,20 0,0,0,20,36,36,170|From a professor's office. It has a small door, and somebody has oiled the hinge.|They say people will go. People will go anywhere if there is a poster.
cabinet|Glass case|yours|deco|0|3x1|floor|ebony walnut|yours|0,0,-4,0,142,36,60 v,0,-4,60,138,34,110|The things you carried up out of the ground.|You dug these up yourself? With those hands?
trophyshelf|Trophy shelf|yours|plain|0|4x1|wall|walnut ebony|yours|0,0,-14,138,180,20,5|One famous thing from every big score. There is always room for the next.|I am not going to ask where that came from. I read the papers.
medalboard|Medal board|yours|grand|0|3x1|wall|navy oxblood ink|yours|0,0,-22,120,132,4,88|Everything the city ever gave you that was not a cell.|You are decorated. In places I did not know there were medals for.
heavybag|The heavy bag|won|plain|0|1x1|ceil|oxblood ink|won=gym:500|0,0,0,90,36,36,110|From the gym, when they bought a new one. You had killed it.|You hit that? Often? I shall sit over here.
bearrug|The bear|won|country|0|4x4|rug|walnut ink|won=bosses:5|0,0,0,0,150,180,3 0,0,84,0,34,34,20|Somebody on the Most Wanted list had it by the fire. Now you do.|It is smiling. Why is it smiling?
wheel|Steering wheel, framed|won|modern|0|2x1|wall|oxblood ebony|won=races_won:25|0,0,-21,130,70,7,70|What was left of the car that came second.|You frame the wheel. Interesting. I should have framed the driver.
helmet|Diver's helmet|won|odd|0|1x1|top|brass|won=relics:20|0,0,0,0,40,40,44|It came up from the Underground with the water still in it.|There was a time when somebody was in that and it was the last good air there was.
stillpot|The first copper|won|country|0|2x2|floor|coral|won=barrels:100|0,0,0,0,62,62,70 0,0,0,70,30,30,50|Your first still. It is retired. It has earned it.|I can still smell it. I can still taste it. I still cannot see very well out of this eye.
vaultdoor|A vault door|won|deco|0|3x1|floor|steel|won=heists:50|0,0,-4,0,140,30,150|Nobody could say what to do with it, so you kept it.|You took the money and then you went back for the door.
flowers|Flowers from the corner|small|country|60|1x1|top|coral white mustard rose|gift|v,0,0,0,12,12,18 0,0,0,18,28,28,20|A dollar's worth of apology.|Who are these from? You have gone a colour.
bottle|A good bottle|small|plain|180|1x1|top|bottle oxblood ink|gift|0,0,0,0,9,9,32|With a ribbon round its neck.|It has not been opened. Why has it not been opened?
novel|A novel, with a page turned down|small|plain|40|1x1|top|teal oxblood mustard|gift|0,0,0,0,15,21,4|Somebody wants you to read page 212.|Have you got to the part with the bridge? Say nothing. You have not got to it.
candle|A tall candle|small|country|25|1x1|top|cream oxblood|gift|b,0,0,0,14,14,3 0,0,0,3,4,4,22|For the next time the lights go.|That was lit for somebody.
sweets|Tin of sugared almonds|small|grand|90|1x1|top|rose teal gold|gift|0,0,0,0,20,20,8|The top layer has gone. It had gone when it was given.|I have had three. I had had two when I said I had had three.
snowglobe|Snow globe|small|odd|120|1x1|top|ink oxblood|gift|0,0,0,0,14,14,6 v,0,0,6,14,14,13|The city, very small, and the weather your own business.|There is a tiny window lit in there. Third floor.
cards|Deck of cards|small|plain|15|1x1|top|navy oxblood|gift|0,0,0,0,9,12,3|Fifty-one. They say that is luck.|Pick one. Put it back. It was the four. It is always the four.
musicbox|Music box|small|grand|260|1x1|top|mahogany ink|gift|0,0,0,0,20,14,10|Plays half a waltz. The other half is in another box somewhere.|I know the other half of that. I shall not sing it.
BOOK;
