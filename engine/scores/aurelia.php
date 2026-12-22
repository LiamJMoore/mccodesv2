<?php
// LMCodes: A place for the big scores. How these files are written is explained at the top of engine/mods/ScorePlaces.php.
return <<<'TXT'
name: S.S. Aurelia
level: 20
seat: One night alongside, and then the open sea
text: She ties up at nine and sails with the tide. Six hundred people have given the purser their valuables, because the sea is known to be dishonest.
night: 23
trophy: The Aurelia's Bell Clock | It strikes the watches, not the hours. For as long as you own it you will never quite know what time it is.
at: B
map:
....BBBBBBSSSSSSSSAAAA..
....BBBBBBSSSSSSSSAAAA..
....BBBBBBSSSSSSSSAAAA..
..WWWWWPPPPPPPPPPPEEEEE.
..WWWWWPPPPPPPPPPPEEEEE.
..WWWWWPPPPPPPPPPPEEEEE.
OOOOOOOVVVVVVCCCCCCCCCCC
OOOOOOOVVVVVVCCCCCCCCCCC
OOOOOOOVVVVVVCCCCCCCCCCC
OOOOOOOVVVVVVCCCCCCCCCCC
..HHHHHHHHHHMMMMMMMMMM..
..HHHHHHHHHHMMMMMMMMMM..
..HHHHHHHHHHMMMMMMMMMM..
..HHHHHHHHHHMMMMMMMMMM..
end
room B s Bridge
room S p Saloon
room A p Aft bar
room W s Wireless
room P p Promenade
room E p Gangway
room O s Purser
room V v Strongroom
room C p Cabins
room H b Hold
room M b Engine room
doors: BW- BSl SA- SP- AE- WPl PE- WOl PC- OVs VCs CE- OHl CM- HMl
way front E e The gangway
way back H w The cargo port
way roof B . Up the mooring line
way low M . The coaling hatch
guard The master-at-arms | OWPCPW | Twenty years at sea. Has never once been seasick, and thinks less of those who have.
guard The steward | ASPEA | Knows who is in which cabin, and whose it is.
guard The stoker | MCECMH | Up for air. Not in a mood to be asked about it.
cams: P O
desk: W
vault: V 5 The purser's strongroom
loot V cash 2 34 Six hundred envelopes, six hundred names
loot V stone 1 18 A tray of other people's rings
loot O paper 1 12 The real passenger list
loot H curio 2 17 Two crates marked piano
loot S picture 1 9 The Captain, in oils, at half his age
loot C cash 1 10 The card school in cabin 40
# stowaway | The piano | room=H
One of the crates marked piano says "Bless you." You had not sneezed. You put your ear against it. There are at least two people in there, and they have been there for a while.
> Say nothing, leave your sandwich | nerve 88 | a-3 l:stowaways | a6
+ A hand comes out between the slats and takes it. As you go, the piano tells you what time the stoker comes through.
- They think you are the crew. They start to sing, to explain that they are a piano.
> Tell them which deck to run for | nerve 66 | z l:stowaways | a14
+ They go up like smoke, and half the crew goes up after them. You have the hold to yourself.
- They run for the wrong one.
> Nail it down again | hands 84 | a3 | a10
+ Four nails. Nobody says anything. You will think about it later.
- You hit your thumb. The piano says "Bless you" again.
# dancer | The last dance | room=S
The band has gone, but there is one couple left in the saloon, dancing to nothing. They have been at it so long that they are holding each other up. She sees you over his shoulder.
> Put a record on | feet 74 | a-5 | a11
+ Something slow. She shuts her eyes. You could walk out of there with the walls.
- The needle goes across it like a cat down a curtain.
> Bow, and walk through | nerve 72 | a-2 | a12
+ You bow. She bows. He does not notice anything at all, and never will.
- "Waiter," he says. And then he looks at your boots.
> Go round by the deck | - 100 | t1 | t1
+ It is cold out there, and it takes a while. They are still dancing when you come back.
# tide | She moves | beat=9
The deck tilts, about the width of a coin. The tide has turned early, or somebody has. There is a man on the quay with his hand on the first rope.
> Shout down to him to wait | nerve 64 | a-4 | a16
+ You use the Captain's voice. He has never heard the Captain, but he knows the tone.
- The Captain is standing on the quay beside him.
> Go down and hold the rope | hands 66 | t1 | x t1
+ Nobody asks who you are. When you hold a rope on a dock you are the man holding the rope.
- A ship is heavier than you. It is a thing you know, and then it is a thing you know.
> Let her go, work faster | - 100 | a6 v1 | a6 v1
+ You feel her come off the wall. All of you start to move a little quicker.
# telegram | A telegram for you | room=W
The wireless is ticking away to itself. The tape says: SUSPECT PERSONS ABOARD STOP SEARCH ALL STOP. There is a key, and a pad, and the operator's cocoa, still hot.
> Send back: SEARCHED STOP | nerve 68 | a-12 | a14
+ You add: ALL WELL STOP COLD STOP. It is the cold that convinces them.
- They send back a question. It is only one letter long, and you have no idea what it means.
> Cut the aerial | locks 78 | c a4 | a10
+ The tape stops halfway through a word. So does the picture on the purser's little screen.
- That was the lamp on the foremast. Everybody on the quay looks up.
> Drink the cocoa | - 100 | t1 a-3 | t1 a-3
+ You needed that. You put the cup back where it was. You take the tape.
TXT;
