<?php
// The jobs the city's own people have drawn, from gentle to fiendish. How they are written: draft_city() in engine/mods/DraftsNight.php.
// tests/v4/drafts.py finds a way through each of them. Changing one here changes nothing in a game that has it already.
return <<<'TXT'
@ urn | nettie | 1 | The Tea Urn | It is only a canteen. The takings are behind the urn. Wipe your feet.
######V#####
#..........#
#.##.##.##.#
#.##.##.##.#
#..........#
#.##.##.##.#
#.##.##.##.#
#..........#
#.##.##.##.#
#..........#
#####.######
#...#.#....#
#...d.d....#
#####E######
guard B5 K5 back
run NNNNWNNNNNNNNEENNNNWWSSSSSSSSESSSS
@ forty | augusta | 1 | Room Forty, After Five | The office is shut. The office is always shut. That has never stopped anybody asking.
############
#...#..V...#
#...#......#
#...d......#
#...####d###
#...#......#
##d##......#
#....d.....#
#....#.....#
#....#######
#....d.....#
######.#####
#.....d....#
#E##########
guard C11 C8 back
guard I2 I4 F4 back
run NEEEEENNWWNNNENNEEEN.NNWNNNNWWSWWSSWSSEESSSEESSWWWWWS
@ sonnet | pip | 2 | The Watchman's Sonnet | I go round once for every line. Fourteen lines, and then I start again. Nobody has noticed yet.
#####E######
#..........#
#.###.####.#
#.#......#.#
#.#.####.#.#
#.d.#V.#.d.#
#.#.#..#.#.#
#.#.##d#.#.#
#.#......#.#
#.###.####.#
#.#......#.#
#.####.###.#
#..........#
############
guard B2 K2 K13 B13 round
guard D4 I4 I9 D9 round
run ....SNSNSNSSSEEESSSSSWWNNNWWWWSSSWWWNNNNNEENNN
@ butler | cosimo | 2 | The Butler Knew | One does not run in the hall. One does not look at the silver. One is, however, asked to count it.
####V#######
#..#.#.....#
#..d.d.....#
#..#.#..#..#
####.####d##
#..........#
#..........#
##d###d#####
#....#.....#
#....#.....#
#....d.....#
##l######d##
#..........#
##########E#
guard B6 K6 back
guard C10 C9 back
cam B14 n round
run NSNSNWNNNNWWWNNNWWNNNNNNNNSSSSSWWSSEESSEEEEESSES
@ shoes | barnaby | 2 | Two Left Shoes | A tailor's, and above a tailor's, a safe. The mirrors are all cloth. The boards are all boards.
########X###
#..d.....d.#
#V.#.....#.#
####..##.#.#
#....##..#.#
#..........#
#.##.#.#.###
#..#.#.#...#
#..#.#.#.b.#
####.d.#...#
#....###d###
#..b.......#
#..........#
######E#####
guard E3 I3 back
guard B6 K6 back
guard B12 B13 K13 K12 round
run NS....NNWWNNNNNSNNNNNNWWSWWWWNEEEEEEN
@ lens | ilse | 3 | A Study in Glass | You will find that light goes where it likes and people do not. This is the whole of my subject.
############
#..=.....=.#
#..=.....=.#
#..=.#V#.=.#
#..=.....=.#
#..=.....=.#
#.....#....#
###=s#####=#
#..........#
#..##==##..#
#..#K...#..#
#..#....#..#
#..........#
#####E######
guard F9 K9 K13 H13 back
guard E2 E6 I6 I2 round
cam G7 n round
run NNNEESNSNWESNSNSNSNSNSNSNWWWSSWWNNNNEE.NNNNEENEE.WWNNNSWSWSSWWSSSSEEES
@ window | perpetua | 4 | Window Four | You will take a number. You will sit. You will be called when there is somebody to call you.
############
#V..d......#
#...#.####.#
##l##.#..#.#
#.....#..#.#
#.###.d..d.#
#.#...##.#.#
#.#.#.##.#.#
#..........#
#.#.####s###
#.#......#K#
#.######.#d#
#..........#
#E##########
guard F2 F9 back
guard B12 B5 back
guard C13 K13 back
guard K2 K9 F9 back
cam H8 s swing
run NNNNNEENNEENNSEENSW.WNNNNWWSNWWWWWSSSSSSWSSSSEENSW.WSSSSS
@ boards | vesper | 4 | Number Nine, Back Bedroom | Mind the landing, dear. And the stairs. And the bit outside Mr Pell's door. They all say something.
####X#######
#...b..#.V.#
#.####.#...#
#.#..#.#...#
#.#..d.##d##
#.#..#..b..#
#.####.###.#
#..b.......#
#.###.####.#
#.#...#..#.#
#.#...d..d.#
#.#####..#.#
#..........#
######E#####
guard B2 B13 back
guard G2 G8 K8 K6 back
guard I11 n turn
run NENNNEWSNEWEWEWSWWNNNEEEEENNWNNNNNNNSSSESSSSSSSWWWWS
@ shift | bram | 3 | The Long Shift | Winding house, lamp room, pay office. Three men on, and they have done it so long that they do it asleep. Do not count on that.
#E##########
#....#.....#
#.##.#.###.#
#.#..d.#V..#
#.#.##.#...#
#....#.###d#
#.#..#.....#
#.##.#.###.#
#....#.#...#
##d###.l...#
#......#...#
#.####.#####
#..........#
############
guard B2 B6 D6 back
guard G2 G9 back
guard K5 K9 back
guard B13 K13 back
run SNSNSNSNSN....SEEESSEENNEEEW.EESNSSWWSNWWWENNWWWWSSWWNNWWWN
@ nine | dinah | 4 | Table Nine | The house always wins, and here is the house. Eyes in the ceiling, gentlemen on the floor, and the money in a room with no corners.
############
#....#V#...#
#.##..d.##.#
#...####.#.#
#.#......#.#
#...#==#...#
###.=..=.###
#...=..=...#
#...#==#...#
#.#......#.#
#.##.##.##.#
#....##....#
#.########.#
#E########X#
guard D5 I5 I10 D10 round
guard B2 B6 D6 back
guard K6 K2 I2 back
cam E9 w swing
cam G4 s swing
run NNNNSSNSNNSSNSEEENNWNN.NNNE..WNWWNNEEEWWEESEENWENNNWWNWWWSSEESE..EWEEEESSSEESSSSSS
@ duke | duke | 4 | Eight Rounds With the Duke | They gave me a belt. I put it in the wall. Come and take it off me, only do not wake the wife.
############
#V.d...#...#
####.#.#.#.#
#..#.#...#.#
#..d.###.#.#
####.#...#.#
#......#...#
#.##.#######
#.#....l...#
#.#.##.#.#.#
#...##.#.#.#
#.#....#...#
#.#.##.###d#
###E####...#
guard E2 E7 G7 back
guard G2 G4 I4 I2 K2 K7 back
guard B12 B9 back
guard D9 G9 G12 D12 round
run NNNSSS.NSNNNNNENSEEEEEWWNSNNNNWWNSNSEENNNWWWWWWEESSSSSSSEESSSWWWSS
@ zero | noor | 3 | Box Zero | Seven levers, four lamps, one switch. If you put the lamps out you have ten breaths. I have timed it. I have timed everything.
############
#V..#......#
#...#.####.#
#...#.#..#.#
##d##.#..#.#
#.....#P.d.#
#.###.##.#.#
#.#......#.#
#.#.####.#.#
#...d......#
#.#.#.####.#
#.#...#....#
#.###.#.##.#
#####E######
guard B6 F6 F2 back
guard K2 K12 back
cam A6 e swing
cam E11 e swing
cam C8 s still
cam G14 n still
run NNNNEWWEEEENNNNNSWSSWWWNNWWWNNNNWWWWSSSSWSSNSSSEEEESSSS
@ plan | wendell | 5 | Not on the Plan | There is a floor between the third and the fourth. I sweep it. I have been asked not to say what is in the corner of it.
############
#....d.....#
#.##.#.###.#
#.#V.#.#...#
#.####.#.#.#
#......#.#.#
###s####.#.#
#....#...d.#
#.##.#.###.#
#.K#.t.#...#
#.##.#.#.###
#....#.....#
##d##b.###.#
#E..d......#
guard B6 G6 G2 back
guard B12 B8 E8 E12 round
guard K2 K8 I8 I4 back
guard K14 G14 G9 back
cam H11 n round
run ENNEEWWSNEWS.NWNNEWNNEENNWWNNNNEEESSWWWWNNWWWSSSSEESSESSSSWWSSW
@ apology | tobit | 5 | Tobit's Apology | I am sorry about the locks. I am sorry about the other lock. I did say that nobody should try it.
#E##########
#...l......#
#.###.####.#
#.###.#K.#.#
#...#.#..d.#
#.#.#.##.#.#
#.#.#......#
#.#.####s###
#...#..#...#
#.###..#.V.#
#...d..#...#
#.########t#
#......#.b.#
########X###
guard B4 B13 G13 back
guard F2 K2 K7 F7 round
guard K9 K11 I11 I9 round
cam H11 e round
run SNSNSNSEEEEEEEEEEEESSSWWNWESSSSSEESSWNWNEENNN.SSESWNNWWWNNNNNWWWWN
@ ledger | lazar | 5 | The Honest Dealer | Everything in this shop is exactly what I say it is, except the wall, the floor, the clock, and the man asleep in the chair.
####E#######
#..........#
#.##=##.##.#
#.#...#..#.#
#.=...=t.#.#
#.#...#..d.#
#.##d##.##.#
#..........#
###.####.###
#...#..#...#
#.#.d..s.#.#
#.#.#V.#.#K#
#.t...b....#
######X#####
guard B2 K2 K8 B8 round
guard D4 F4 F6 D6 round
guard D10 D13 J13 back
guard K13 K10 I10 back
cam H9 s swing
run ...SNSNSEEESSESSWSSWWWWSSSEESSSSWWNWWEWEENNWWNNNNNNEEEN
TXT;
