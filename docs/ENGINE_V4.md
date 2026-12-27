# Engine v4

v3 made the game safe. v4 makes it act like a game from this decade: things happen in place, the city has a face, and
the last v2 code is gone. `ENGINE_V3.md` still describes the core (money, input, tokens, schema); this adds to it.

## Rules for a page

1. **Act in place.** Put the action in a `play_form()` and show the result with `play_outcome()` (`engine/Play.php`).
   `js/play.js` sends it in the background and swaps in the new page content. The page needs no JavaScript of its own
   and still works with none. Scripts that add behaviour to page content must use delegated events or listen for
   `mcc:swap`, because the content is replaced after each action.
2. **Stop politely.** `page_stop()` and `page_needs_freedom()` in place of `die('...')`.
3. **Bonuses go through one door.** `bonus_apply($pay, $userid, 'crime_pay')` (`engine/Bonus.php`). A system that grants
   bonuses calls `bonus_provide()`; the page that pays never needs to know about it.
4. **News goes on the Wire.** `wire_post('heist', $userid, 'pulled off the Harbour job')` (`engine/Wire.php`), for things
   other players would want to know about, never for routine actions.
5. **Values never go into the SQL string, money moves through `wallet_*`, changes are a POST with a token** (from v3).

## Where things go

| To add | Put it in |
|---|---|
| A feature's code | `engine/mods/Name.php`: loaded by itself |
| A database change | `engine/schema/NNN-name.php`, returning a list of statements: applied by itself, once |
| Styles for one page | `css/page/<page>.css`: linked by itself |
| A script for one page | `js/page/<page>.js`: linked by itself |
| A script for every page | `js/shell/<name>.js` |
| Tests | `tests/v4/<name>.py`: found by `python3 tests/run.py` |
| A script for the command line | `tests/` or `tools/`, with `if (PHP_SAPI !== 'cli') { exit(...); }` before anything else |
| A folder visitors do not open | An `.htaccess` in it that says so, as `engine/` has. Never one in the game's own folder: that file is the host's |

## Putting a new version on a running site

`tools/deploy.sh` lays the new files ready beside the site, shuts the gate (`engine/Gate.php`), moves in what differs, brings the
database up to date (`tools/upgrade.php`) and opens the gate again. If any of it fails the old files come back. What to know when adding to the game:

- Every way in begins with `engine/boot.php`, which asks at the gate first. A root file that does without it has to ask by itself,
  as `sent.php` does, or it may meet half a version.
- A schema step is a list of statements, and the game remembers after which of them it was cut off (`engine/Schema.php`). A statement
  that changes rows is kept together with that mark. One that changes a table commits by itself, so it may be run a second time:
  write `CREATE TABLE IF NOT EXISTS`. An index or a column that is there already is no fault.
- Old files must be able to run on the new database: they come back when a version fails, and the database does not. Add; do not rename or drop.
- A big table is changed while the gate is shut. Keep it to what a slow host does in a minute.
- What the database is asked in an hour is counted (`engine/Questions.php`) and shown on the health page beside what the host allows
  (`max_questions`). A root file that asks the database without the engine calls `questions_note()` before it ends, as `live.php` does.
- A job of the new day (`crons/classes/CronOneDay.php`) that goes through all players uses `updateInBatches()`, or keeps its own place
  with `upTo()`: what a time limit cuts off goes on with the next run (`v4_cron_left`).
- Work for the residents' minute is a house step (`resident_house_step()`). Three are done in a minute whatever they take, and more while all of them
  together have taken less than a twentieth of the round (`MCC_STEP_SHARE`). So keep one under some ten milliseconds, and give it a `$due` if it mostly has nothing to do.

## The shell

Links put the next page in place of the last (`js/shell/go.js`); without JavaScript they are links.

- A script in `js/page/` runs afresh each time its page opens. Its listeners on `document` and `window` and the intervals
  it sets as it starts are taken down when the player leaves. Anything started later stops on `mcc:leave`.
- `mcc:swap` has `detail.nav` true when it is a new page and not the result of an action. The menu, the bell and the page
  are new elements then: look them up when needed.
- Do not poll. `js/shell/channel.js` asks `live.php` for the whole browser and sends `mcc:live` with bars, money, news and clocks.
- Something a player waits for: `swift_clock(fn (int $userid, int $now) => [['key', 'kind', 'at', 'text', 'url']])` in your
  file in `engine/mods/`. It is announced on the page, and on the phone of anybody who asked (`Push.php`).
- A page whose GET changes nothing may be added to `SWIFT_AHEAD` (`engine/mods/Swift.php`), to be fetched a moment early.
- Something to do from the Go to box: push `{ say, page, form }` to `MCC.doings` (`js/shell/palette.js`).
- `tests/v4/swift.py` holds the size budgets. What runs by itself runs from `clock.php`, once a minute from a crontab, or from page loads: `engine/mods/Clock.php` has the list (where a crontab runs, pages and open tabs leave it the first twenty seconds: `clock_grace()`), and a new clock on the skyline (`mcc_scene_notes`) has to be added to it by name.

## The look

`css/v4.css` holds the tokens and the shared pieces: `.grid`, `.box`, `.bar`, `.facts`, `.tag`, `.tabs`, `.lede`,
`.stop`, `button.ghost`, `button.danger`, `button.big`. `engine/Art.php` draws each city's skyline and each player's
face from their number (`art_face_img($userid)`, `art_city_url($city)`); nothing is stored or uploaded.

## Running the tests

`python3 tests/run.py` runs every set side by side, each on its own copy of the game and its own database.

## What each system is

Each has its rules in `engine/mods/`, a page or two, its tables in `engine/schema/`, and its checks in `tests/v4/`.

| System | Page | Rules | Worth knowing |
|---|---|---|---|
| Residents | `residents.php`, `staff_residents.php` | `Residents.php`, `ResidentLife.php`, `ResidentCrime.php`, `ResidentGear.php`, `ResidentCare.php`, `ResidentWork.php` | Computer players, always labelled. They arrive some forty a minute while the timer keeps up, until the city has its number, and can be paused. Four thousand or more live faster while the host has room for it (`resident_pace_next()`) |
| Players first | every list of people | `RealFirst.php`, `ResidentMatch.php`, `FirstFaces.php` | A list of people puts players before residents and marks them: `real_first_sql()` for the order, `folk_tabs()` and `folk_asked()` for the choice of whom to see, `people_row()` for a line. Whatever puts a player forward by name leaves out who should not be: `real_shown_sql()`. Residents answer a player's bid once, at what a shop pays and never above it (`resident_auction()`), and leave what a player has just put up for sale alone for twelve hours when another player has been about (`MCC_RESIDENT_PICK`, `ResidentTrade.php`) |
| Residents' lives, and the great houses | `viewuser.php`, `dynasties.php` | `ResidentLives.php`, `ResidentHouses.php`, `ResidentHousesView.php` | Residents walk out with one another, marry, part, pick who comes after them, retire and leave them the gang or the company; now and then one who runs a gang goes from the chair to a cell. What happened to them is written down as it happens (`life_note()`), and told on their profile. Families put a name over a door: at most 40 houses of 5 to 16 people, joined by weddings and split by feuds, with a tree on the wall. Houses back their own when a city votes, when a gang does, and in which gang they join: `great_backs($resident, $people)` says what one makes of others. Players are in none of it. `php tools/dev/lives.php --days=30` plays a month |
| City Hall | `cityhall.php` | `CityHall.php`, `HallCampaign.php`, `ResidentHall.php`, `HallTable.php`, `engine/hall/` | A Don for each city each week. All the residents of a city count one player's vote between them. `hall_count()` is the count, `hall_government()` the coalition of the Dons |
| Residents' companies | `firms.php` | `ResidentFirms.php`, `ResidentHands.php` | Residents with drive put money by, open companies by the players' rules, buy each other out and go bankrupt. They take no trade from players. Beyond the posts they keep a payroll of ordinary residents (`v4_resident_hands`), paid out of the till at the end of each day into what those have put by, where no player can reach it. `resident_firms_top()` and `resident_richest()` say who has what; `tools/dev/resident_days.py` plays sixty days of it on a copy |
| The Kingmakers | `kingmaker.php`, a panel on `viewuser.php` | `Kingmaker.php`, `KingmakerView.php` | Players stand behind residents, speak for or against them twice a day, are owed favours, and betray or are betrayed. Moves residents' clout (`ResidentSway.php`), which counts in a gang's votes and succession, in who opens the hall of an old gang, at City Hall, and in how often somebody looks round for a company |
| Power among them | `power.php` | `ResidentSway.php`, `ResidentPower.php`, `PowerView.php` | Who leads the government, the gangs and the companies, and the record of what changed hands. It only reads. `tools/dev/society.php --days=30` lets a development game live a month and says who came out on top |
| While you were out | `loggedin.php`, `back.php`, `wire.php?since=` | `CityDigest.php`, `ResidentTies.php` | Who is new, by name, what players did, the city, then a few residents, for somebody away three hours or more. The bell and home_events() put players first in the same way (event_rank(), `Notify.php`), and residents' purchases in one line. Residents have feuds, and old hands retire |
| Follow the Money | `follow.php` | `BigMoney*.php` | Residents' gangs, companies and the Hall pull at each other: envelopes, robberies, contracts, crackdowns, booms and slumps. One house step (`big_step()`), a line in `v4_big_flows` for whatever moves. When gangs merge or split the round goes with them (`big_gang_into()`, `big_gang_split()`). Only residents can lose by it. After `tools/dev/society.php`, `tools/dev/big_money.php` says what it came to |
| The Underworld | `underworld.php` | `UnderworldView.php` (the thinking is in `Underworld*.php`) | What everybody knows of the big gangs of residents: a map of who holds what, who pays whom, sides, the truce table, the detective bureau and the cells |
| The Cost of Living | `economy.php`, `staff_bank.php` | `Economy*.php` | Prices, pay, work, homes, moving and strikes among the residents, worked out once a day by one house step (`econ_step()`) into `v4_econ_days`, city 0 being all of them. What is so today is one setting (`econ_now()`), so asking costs no query, and everything is 1.0 while there is nothing in it. The Reserve is an administrator's: each lever takes days and has a bill. `EconomyView.php` only reads. No player is ever charged; freight to a short city earns a player up to `MCC_ECON_FREIGHT` more. Acts, floods, wars and what cities do to each other are only read (`econ_troubles()`), and where one is on `econ_reasons()` says nothing about pay, so that trade does not hear of it twice. Shares and coins must never follow it: a shortage anybody can read would tell the next price |
| Foreign affairs | `nations.php`, `staff_nations.php` | `Nation*.php`, `engine/nation/` | Cities that behave like countries: how every two of them get on and why (`nation_why()`), deals, a short war, laws, unrest, and a rising against Old Man Harrow. `Nation.php` is the part the others stand on: they hang on it with `nation_part()`, `nation_lever()` (what an administrator can do, by `nation_pull()`) and `nation_say()` (what a player can say, by `nation_says()`), and give the pages plain cards (`nation_card()`) that `NationView.php` draws. One house step for all of it (`nation_step()`): each part says when it wants to be called again. It happens among residents: nothing here may cost a player anything, and a city whose Don is a player (`nation_player()`) is never made to do anything |
| The strings | `staff_strings.php`, a choice on `cityhall.php` | `Strings*.php`, `engine/strings/` | What an administrator can set going among the residents: a flood, a sickness, a war, a gang without its head, a government without a majority. `string_pull()` and `string_stop()` do it, `string_step()` (a house step) carries it on, and `StringsView.php` has everything a page shows. A string is an event and never an outcome, it ends by itself, and nothing with a player in it can be chosen: `string_bar()` asks for the form and again under the locks. `string_gate_player()` is for a player who is Don while a city is under water. `v4_string_eco` has who had the money, hour by hour |
| The Eye | `staff_eye.php`, `world.php` | `Eye*.php` | The whole world on one map, by the hour. `eye_count()`, a house step, writes one row a city, one a route that was taken and one for the hour, in seven parts of a few milliseconds; the pages read those rows and count nothing. `eye_odd()` picks what is worth looking at by how far a number is from what it usually is there at that time of day. `eye_at($hour, $staff)` takes out what players are not told (`MCC_EYE_KEPT`), and `EyeCity.php` leaves out everybody who is not to be found. A new layer is a column in `v4_eye_city`, a part that fills it, and a line in `MCC_EYE_LAYERS`, `eye_marks()` and `eye_words()`. Kept for 60 days; players see 14. |
| Acts of God | `disaster.php`, `staff_acts.php` | `Acts*.php`, `engine/acts/` | What comes over a city that nobody in it did: a fire, an earthquake, a storm, a heatwave, a hard winter, a bad harvest, a gold find, a comet, a good year. One is a row in `v4_act`, which goes through the stages of its kind by the clock; `act_send()` and `act_stop()` begin and end it, `act_step()` (a house step) carries it on a small piece at a time, and `act_{kind,town,relief}_{go,stage,piece,over}()` are found by their names. Some come by themselves (`ActsSky.php`, `act_alone()` is the switch). Only residents are hurt or moved, only companies with no player in them are damaged (`string_firm_free()`), and a Don who is a player is asked nothing and judged for nothing. The relief fund moves only through `act_fund()`, with the other end in the same transaction. Whoever moves it or a block takes the act's row first. `acts_known()` says what is on without a query. The words are in `engine/acts/words.php` (`act_line()`: a key without lines says nothing), and what the paper makes of it is `engine/acts/paper.php`: a story in every stage and one with the bill, the lead of the Courier on the first day and the last |
| Old Man Harrow | `staff_harrow.php` | `Harrow*.php`, `engine/harrow/` | Nobody has ever seen him, and all residents with anything pay him a share (`harrow_rate()`). An administrator has his chair. What comes in goes into one number in `v4_harrow`, which is in nobody's wallet and never reaches a player. Players never pay: he takes from what a resident spends on living, from savings, from what an owner draws and from a gang's kitty, and leaves alone any company or gang with a player in it. Money a gang needs to ask nobody for dues (`resident_gang_ample()`) stays where it is, because dues come out of the pockets players are paid from, and an owner who was away for longer than two days is billed for one. He tells resident Dons what to do and they may say no (`HarrowOrders.php`). For players everything stays as the Don had chosen it: `own_policy` and `own` in `hall_state()`, also after a scandal, and `big_told()` and `big_told_police()` say when the odds, covers, contracts and moods that touch a player have to go by that. He cannot send police or a scandal while a player has a side in a robbery there. He also spends on gangs, shops and people on the way up (`HarrowVault.php`), and on everybody at once, for good or bad: the same sum to every company, gang or resident, beds and cells, broken windows, and strings that he pays for (`HarrowPlans.php`; MCC_HARROW_PLANS is the list). The HCCI names those in a plot and puts them in a cell (`HarrowHcci.php`), and if he asks too much they hide money, plot, and stop paying (`HarrowPlots.php`). To come down while they plot is a promise, whichever button he does it with. The city hears rumours (`HarrowTales.php`) and never who he is, unless he says so himself, once (`harrow_reveal()`). From then on the paper and Earwig have other lines for him (`harrowafter`). Nobody else can take the name (`staff_name_harrow()`), and his lines in the staff log are for administrators (`staff_log_sees()`). `HarrowView.php` draws the room and only reads. `php tools/dev/harrow.php` says what it has come to |
| The wiretap | `staff_under.php` | `UnderworldRoom.php`, `UnderworldHand.php` | What the big gangs of residents and the detective bureau have in mind (`Underworld*.php`), all of it, for administrators, and a hand in it. The first file only reads. Every act is a `uw_hand_*()` that says null when it is done or in a sentence why not; `uw_hand()` round it keeps the residents still, asks `uw_free()` whether a player could be touched, refuses the same thing twice within twenty seconds, and writes it down in the staff log (`The underworld: ...`, which only administrators see) and in the book as `hand`, which nobody is told. What the city reads of it is said by the part of the engine that does it, in the words it always uses. Arms are paid for by the vault or by another gang, or are lent; an envelope for a detective comes out of the kitty of the gang that sends it |
| The Hand | `staff_god.php` | `God*.php`, `engine/god/` | An administrator reaches into one resident's life, and a story goes on for days after it. `god_power()` puts a power on the list, `god_do()` does it under the residents' lock, `god_step()` (a house step) carries it on, and `god_ripple()` is what others make of it. Residents only, and nobody a player is counting on when it does harm. Money comes out of Old Man Harrow's vault and goes back into it. `resident_lead()` gives one of them something in mind before their turn is drawn. Another page of this kind puts a door in the room with `$GLOBALS['mcc_god_doors']['key'] = ['name' => , 'line' => , 'page' => , 'icon' => , 'now' => fn(): string]` |
| Faith | `faith.php`, `staff_faith.php` | `Faith*.php`, `engine/faith/`, `engine/schema/490-faith.php` | What residents believe about whoever is above them. All of it is invented, and nothing in it is about anything outside the game. `faith_look()` goes round everybody and works out what each holds with, from trade, temper, family, the chapel in their city and what has happened (`faith_happened()` is one row, and each of them feels it when their turn comes). Two house steps: `faith` and `prayers`. `FaithChapels.php` has chapels, preachers, the plate, feasts, splits, feuds and a preacher at City Hall. `FaithPrayers.php` has what they pray for, which is always something that is so, and does what an answer promises. `FaithHand.php` is for administrators: a new faith, a prophet, an omen. What an administrator did is in `v4_faith_acts` and the staff log and nowhere a player can read. Players sit in the pews (`FaithPew.php`): a candle a day, a little standing, and the keys of a chapel (`faith_keeper()`), which choose the sermon and where the plate goes. No player's money, office, company or gang is touched by any of it, and nothing here can be spent |
| People | `souls.php` | `Souls*.php`, `engine/souls/` | Characters with a day of their own, who remember. `souls_day()` moves them on |
| Families | `family.php` | `Family.php` | A character retires at 80; the heir keeps part |
| Masters | `mastery.php` | `Mastery.php` | For players past level 100 |
| Territory | `turf.php` | `Rackets.php` | Gangs hold blocks of a city and earn from them |
| Big Scores | `score.php` | `Score*.php`, `engine/scores/` | A job for a crew, prepared over days. A new one is a file in `engine/scores/` |
| The law | `court.php` | `Law.php` | Being caught with heat 3 or more opens a case. The trial is 44 hours later |
| Secrets | `secrets.php`, `staff_secrets.php` | `Secrets*.php`, `engine/secrets/` | Hidden finds and hunts. `secret_here()` puts a sign on a page |
| The Fourth Column | `saga.php` | `Saga.php`, `engine/saga/` | The second story. Hidden until the first is finished. `saga_did()` tells it something happened |
| Crises | `crisis.php`, `staff_crisis.php` | `Crisis.php` | Everybody in a city against one thing, for a few days |
| The Port | `port.php` | `Port*.php` | Ships keep a timetable that is worked out, not stored |
| The Agency | `hunter.php` | `Hunter*.php` | Fugitives to find by deduction, from level 8 |
| Clubs | `club.php` | `Club*.php`, `engine/club/` | A player's own nightclub |
| Bodyguards | `bodyguards.php` | `Minders*.php` | A guard only helps when somebody attacks their player. What one is worth is in `minder_worth()`, under caps; `tests/v4/minders_odds.php` plays it. `minders_at_house($userid)`, `minders_house_hit()`, `minders_with($userid)` |
| The Corner | `corner.php` | `Corner*.php`, `engine/corner/` | Boxers to train and match. Fight nights are worked out from the date |
| The Races | `track.php` | `Track*.php`, `engine/track/` | `track_tick()` runs whatever is due. No result exists before the off |
| Card rooms | `cardroom.php`, `crosstown.php`, `staff_tables.php` | `Tables*.php`, `Crosstown.php` | Poker for six and a game for two. Staff can see money moving between pairs |
| Looks | `looks.php`, `booth.php` | `Looks.php`, `Booth.php`, `engine/Person.php`, `Clothes.php`, `Figure.php` | `look_give()` gives a garment, `face_mark()` leaves a mark |
| Darkroom | `dirt.php`, `staff_dirt.php` | `Dirt*.php`, `engine/dirt/` | Pictures of deeds the game already recorded (`DIRT_DEEDS`). Nothing can be typed. `dirt_truce($a, $b)` |
| Funny money | `funny.php` | `Funny*.php` | False notes are a stock, never money in a wallet, and never pass between players |
| Double agents | `spy.php` | `Spies*.php` | The spy really is a member. Bad news for them comes from traces, a planted story, or a hearing |
| Treaties | `pacts.php` | `Pacts*.php` | The game holds the bond and knows who broke what. The book is never cleared |
| The Night Mail | `train.php` | `Rail*.php` | The timetable is worked out from the clock. `tools/dev/rail_odds.php` plays it and fails if one player gains by taking both sides |
| The Drafting Room | `vaults.php` | `Drafts*.php`, `js/page/vaults*.js` | The server replays every move. A job goes up only after its own designer has done it |
| The craft of crime | `criminal.php` | `Caper*.php` | Eight trades, kits, near things, and jobs done in 2 to 4 decisions. The words are in `engine/capers/book.php`; `tools/dev/capers.php` checks the balance |
| Pace | every page that gives EXP | `Pace.php` | What a day can teach. `tools/dev/pace.php` plays a year of it |
| Night Work | `nightwork.php` | `Nightwork*.php` | Working names. Nothing that says who wears one leaves the server until they are unmasked |
| Films | `films.php`, `replay.php` | `Replay*.php` | `replay.php` is public. Another part adds its own kind with `replay_offer()` |
| Your rooms | `loft.php` | `Loft*.php`, `engine/loft/`, `js/loft/` | A room in WebGL 2, and a drawn one where there is none; the lists do everything the room does. Furniture is worth nothing in play |
| Weather | `weather.php` | `Weather*.php` | `weather_at($city)`. The setting `engine_weather` is empty (runs), `off`, or `fog:<until>` |
| The store | `store.php`, `purchases.php`, `rush.php`, `staff_store.php` | `Store*.php`, `Members.php`, `Codes.php`, `Rush.php` | `patron_extra($userid, 'place')` is how much more of a thing a player may have |
| Nameplates | `plates.php` | `Plates.php`, `images/plates/` | A page that lists people prints `plate_name($id, $username)`. The pictures are drawn by `tools/dev/plates.py` |
| Subjects at school | `education.php` | `School.php` | A course finds its own subject by the stat it gives most of |
| Your edge | `edge.php` | `engine/Bonus.php` | Every bonus and where it comes from: give `bonus_provide()` a name and a page |
| Landmarks | `landmark.php` | `Landmark*.php` | One place per city, by number; a city the owner adds gets the milestone. `tools/dev/landmark_odds.php` plays the four contests |
| The Picture House | `cinema.php` | `Cinema.php`, `engine/cinema/book.php` | Each week's biggest public deeds as silent pictures, and a vote |
| The Hard Bench | `hardbench.php` | `Bench.php` | Give money or things; the city fills three shelves for shared bonuses |
| The Tip, the pawnbroker | `tip.php`, `pawn.php` | `Tip.php`, `Pawn.php` | What a shop gives nothing for lands on the Tip: `tip_leave()` |
| Gyms | `gym.php` | `Gym.php`, `GymArt.php` | Eight gyms and three rooms, joined once by training and a fee, each adding percent by stat under the `gym_gain` cap |
| Casino floor | `casino.php`, `slotsmachine.php`, `roulette.php`, `lucky.php` | | Odds are counted from the strips; one daily limit with the Back Room |
| Crimes as scenes | `criminal.php` | `CrimeScene.php` | Each kind has its place; "Why" shows what makes the chance |
| The bag | `inventory.php`, `iteminfo.php` | `Kit.php`, `KitArt.php` | A starred thing cannot be sold, sent, listed, pawned or thrown away: ask `kit_starred()` |
| The daily paper | `newspaper.php` | `Courier*.php`, `SmallAds.php`, `engine/courier/` | Teach it a new Wire line in `MCC_COURIER_KNOWS` |
| The AI writer | `newspaper.php?see=desk` | `Writer.php`, `CourierWriter.php` | Off until an administrator turns it on. `writer_ask()` is the one door to Claude: a monthly limit, words only, and the caller checks them. The key is `anthropic_key` in `config.php` |
| The Twelve | `thetwelve.php`, `staff_twelve.php` | `Cast.php`, `CastPlay.php`, `CastHall.php`, `CastView.php` | Twelve characters an AI plays by the players' rules, off until an administrator turns them on. They are `user_level` 1 and marked (AI). Whatever counts players or gives them a prize adds `cast_not_sql()` to its WHERE; a list marks them with `folk_kind()`. A new page goes into `MCC_CAST_PAGES` or, with a reason, `MCC_CAST_NOT` (`tests/v4/cast_play.py` fails if it is in neither). Whatever is a player's alone, such as a prize only one can have, a friend's album or a name, asks `cast_is()`. They may stand for Don, one to a city and never beside a player: `hall_stand()` takes theirs down when a player's goes up, and `hall_count()` marks them `ai`. Each has a company to open first (`firm`), a giant after it (`dream`) and a `rival` in `MCC_CAST`; `cast_plan()` works out from the game how far they are and what to see to, and goes with every question. They have no way to give a player anything, and what they buy from players in a day is capped (`cast_dear()`). Their moves are the last step of `clock.php`, each page in a PHP of its own (`engine/cast_page.php`). Where the host forbids `proc_open` the game asks its own web server for the page instead (`cast_door.php`, signed), at the address an administrator last opened `staff_twelve.php` by (`cast_home`); they have their own monthly limit (`cast_cap`) |
| The books | `books.php` | `Worth.php`, `WorthView.php` | One line a day per active player; `worth_of()` is the only net worth sum |
| Finding people | `search.php`, `targets.php`, `notebook.php` | `Seek.php`, `Notebook.php`, `Contacts.php` | `seek_unseen()` says whose city must not be named |
| Gangs with room | `gangcentral.php` | | A gang pins a card to its door; players apply, walk in or put their name up |
| Club room | `store.php` | `ClubRoom.php` | The club's panel, and a member's monthly keepsake |
| First hour | `index.php` | | New players are signed in at once and led through eight steps; the full home page opens afterwards |
| Cabs | `taxi.php` | `Cab*.php` | Drivers remember a player and sometimes pass on a true tip; two shifts a day |
| Sound | | `js/sound/engine.js`, `js/shell/sound.js` | Off until a player turns it on. `MCC.play(kind)`; the rooms are `MCC_SOUND_ROOMS` |
| Pages in place | `live.php`, `pack.php`, `app.php` | `Swift.php`, `js/shell/go.js` | `mcc:leave` and `mcc:swap` are sent when a page changes |
| Notifications | `push.php`, `push_run.php`, `clock.php` | `Push.php` | Needs `https` |
| The old hands | `criminal.php?see=name` | `Elders.php`, `Wake.php` | Eight masters teach the trades; jobs leave consequences and a name |
| Housebreaking | `prowl.php` | `Prowl*.php` | Case a street, then one house a day. No dice inside: every step shows its minutes and noise |
| The long con | `con.php` | `Con*.php` | Meet a mark daily and keep your lies straight; nothing on the page repeats what a player said |
| The night roads | `convoy.php` | `Convoy*.php` | One load every 20 hours; a player can lose only what they put in |
| Nights | `siege.php` | `Siege*.php` | Gangs fight for a precinct by orders left beforehand. The rules are `SiegeRules.php`, simulated by `tools/dev/siege_sim.php` |
| The house | `yourgang.php?action=table` | `Gang*.php` | A table to argue at, orders, a way to be made, and a past |
| People in companies | `business.php?t=crew` | `Firm*.php` | Companies hire people by name; what happens between them runs for days |
| Lines and tenders | `business.php`, `tenders.php` | `FirmLine*.php`, `FirmTender*.php` | A line of a company's own, and sealed bids for city work |
| Working life | `job.php` | `CareerFolk.php`, `engine/careers/` | Colleagues, a story for each trade, directions, references |
| The insider | `insider.php` | `Insider*.php` | Shifts turn up dated secrets to use, sell or keep |
| The school | `education.php` | `School*.php` | Courses teach abilities: ask `school_knows($id, 'locks')`. Lessons, exams and degrees are optional |
| Life inside | `inside.php`, `breakout.php` | `Yard*.php` | Prisoners and guards who remember, a trade, a cell, parcels, and breakouts planned from outside |
| Founders and friends | `founders.php`, `invite.php` | `Founders.php`, `Invites.php` | A hundred numbered stones; both sides of an invitation are paid at levels 5, 10 and 25 |
| The city's book | `history.php` | `Chronicle*.php` | Writes itself every half hour; other parts call `chronicle_later()`, and staff can ink out a line |
| The Grid | `grid.php` | `Grid*.php` | One system for the whole country, a row each half hour. `grid_now()` for its price and state, `grid_deed()` when a player helps or harms it |
| Grid Control | `control.php` | `Control*.php` | Two shifts a day at a desk and in a van. Paid by score, simulated by `tools/dev/control_sim.php` |
| Margin | `operator.php` | `Operator*.php` | A story in six chapters that everybody votes in. `operator_say('grid')` for a line of its own |
| The machine halls | `lab.php` | `Lab*.php` | Racks, models and their mistakes. `lab_power()` is what they all draw |
| The meter | `meter.php` | `Meter*.php` | One bill a week. `meter_use($id, 'lab', $mwh)` puts something on it |
| Your machine | `mate.php` | `Mate.php`, `engine/mate/` | Answers from the player's own figures and the guide, by rules. No outside service is asked |
| The showroom | `showroom.php` | `Showroom*.php`, `ModernCars.php` | New cars, finance, plates, the Sunday meet. `motors_new()` puts a car in somebody's garage |
| Nature | `nature.php` | `Nature*.php` | What kind of person a character is, out of what they did. Nothing may ask it for a number |
| Earwig | `feed.php` | `Feed*.php`, `engine/feed/` | The feed. The city's posts are written beforehand and chosen by what truly happened |
| Up and Down, and following | `stories.php` | `Tales.php`, `TaleDesk.php`, `TalesView.php`, `Follow.php`, `engine/power/` | Who rose and who fell, told from the books and never made up. The clock writes a few a day; the paper, Earwig, the digest and the machine read them from `tale_list()`. No sentence comes round twice in a week. `follow_button()` goes on any page. From `power_note()` these words have sentences of their own when the tables bear them out: `coup`, `founded`, `takeover`, `bought`, `broke`, `bankrupt`, `closed`; `elected` and `recall` are told from the Hall's terms instead, and every other word with the line as it was written, from weight 2 up. So the line has to be true by itself, a coup that failed goes under another word, and a third resident in a line has `(resident)` after the name. Where `other` is a gang and not a person, the word belongs in `MCC_TALE_GANGS`. At most 14 stories a day, two of a kind; four players rung a step, once in six hours each, who can turn it off |
| A life among them | `known.php`, `block.php` | `Among*.php`, `engine/among/` | A name in each city, residents' trouble, your block, and three people for somebody new. `among_did($id, 'wages', $city)` puts a deed on a name. `known.php` and `block.php` only read; tea and soup on a block move a bond to 3 and 5 at most, and pay nothing |
| The Big Blackout | `blackout.php` | `Blackout*.php` | Called, moved or stopped from the switchboard; off when the setting `engine_happening` is off |

A few percent here and there add up: when a system pays money, compare it with a day's income in
`tools/dev/economy.php` first, and let what it adds go through `bonus_provide()`, where the caps are.

Two more rules that were learned the hard way:

- **A clock on the skyline goes first and says nothing.** `ui_scene()` stops at the first system with something to say,
  so work that must run is added with `array_unshift()` and returns `''`.
- **A lock carries the name of the database**, or two games on one server hold each other up.

**What it all pays.** `php tools/dev/income.php` adds up a day of everything, level by level, beside an ordinary day of crime and missions
(`ordinary_day()` in `engine/mods/Payday.php`). Price anything new as a share of that day, and add its line to the tool: `tests/engine.php`
fails if the total runs away.
