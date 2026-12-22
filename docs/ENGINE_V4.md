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
- `tests/v4/swift.py` holds the size budgets. Notifications are best sent by a crontab: `push_run.php`.

## The look

`css/v4.css` holds the tokens and the shared pieces: `.grid`, `.box`, `.bar`, `.facts`, `.tag`, `.tabs`, `.lede`,
`.stop`, `button.ghost`, `button.danger`, `button.big`. `engine/Art.php` draws each city's skyline and each player's
face from their number (`art_face_img($userid)`, `art_city_url($city)`); nothing is stored or uploaded.

## Running the tests

`python3 tests/run.py` runs every set side by side, each on its own copy of the game and its own database.
