# LMCodes

LMCodes is the engine behind Harrow Cross, a crime RPG played in the browser. Version 4 is a rebuild: a new core, new pages and new things to do. How it works inside is in `docs/`.

It grew out of [MCCodes v2](https://github.com/davemacaulay/mccodesv2) by Dabomstew, ColdBlooded, Dave Macaulay and others, released under the MIT licence. Their copyright notice stays in `LICENSE` and in the files that came from it.

## Setting up a game

You need web hosting at the top of a domain or subdomain, with PHP 8.1 or later, an empty MySQL or MariaDB database, and `https`. The installer checks the rest and says in plain words what is missing.

1. **Make the database.** In your host's control panel, create an empty database and a user who may do everything in it. Write down the name, the user and the password.
2. **Upload the files**, all of them, to the folder your domain points at (often `public_html`). Some folders hold a file named `.htaccess`, which keeps visitors out of them. Your upload program may hide it: turn on "show hidden files". The folders `tests`, `tools` and `docs` can stay at home.
3. **Open `https://your.game/installer.php`** and answer its questions: the database, the name of the game, and your own login. Choose a ready-made city if you want players to find items, shops, jobs and places on the first day.
4. **Choose who runs the timed jobs.** The easy choice runs them when somebody opens a page. The steadier one is the server's own timer: the installer gives you four lines to paste into your host's Cron Jobs page. Never both.
5. **Delete `installer.php`, `installer_head.php` and `installer_foot.php`** when it has finished.

On cPanel you can have the files from GitHub instead of step 2. In **Git Version Control**, clone this repository into `repositories/harrowcross` (not into `public_html`), then under **Manage**, **Pull or Deploy**, press **Deploy HEAD Commit**. `tools/deploy.sh` copies the game to `public_html`.

Then log in and open the control room from the menu. Three things to do before you invite anybody:

- **Settings:** the game's name, whether people can sign up, and the prices.
- **What staff are paid each day**, on the ladder. The starting amounts are generous.
- **Economy, The store, Setting up:** how to take money. It walks through Stripe step by step, in test mode first. PayPal is optional. Have the wording beside the pay button checked, and ask an accountant about VAT.

## The city's clock

One line in your host's cron page (**Cron Jobs** in cPanel) keeps the city going with nobody in it: energy and jail, shares, auctions, wars, the residents, notifications on players' phones.

```
* * * * * php /path/to/clock.php code=THE_CODE_IN_CONFIG_PHP
```

A host that can only fetch an address can fetch `https://your.game/clock.php?code=THE_CODE_IN_CONFIG_PHP` once a minute. The staff panel has the exact line, under **Residents**, and says whether it works. Without it the game runs from visitors' page loads. An older game's four `CronHandler.php` lines and `push_run.php` still work, but do less: this one line takes their place. Trading prices, what the clients of tenders want and the marks that recognise a device are worked out from the same code and change with it, so change it only if it has leaked, best on the first day of a quarter.

## The Twelve

Twelve characters can live in the city whom Claude, an AI, plays through the same pages and by the same rules as everybody else. Each is marked "(AI)", they are counted as nobody's players, and they win no prize a player could have had. They are off until an administrator switches them on, in the staff panel under **The Twelve**. For that they need `anthropic_key` in `config.php`, the clock above on a timer, and a host that allows PHP's `proc_open`; the page says which of these is missing. What they may cost in a month is set there, and one press stops them all. `thetwelve.php` tells players who they are.

## Upgrading

Back up the database, then upload the new files over the old ones. Keep your `config.php`. The game adds its new tables by itself the first time a page is opened, and visitors see "Nearly ready" until it has finished. On cPanel, press **Update from Remote** and then **Deploy HEAD Commit**: your `config.php` is left alone, and the installer does not come back. Or let it look after itself: in **Cron Jobs**, run `/bin/bash $HOME/repositories/harrowcross/tools/update.sh` every five minutes, and whatever reaches the main branch is on the site soon after. Players can stay in the game meanwhile: the new files are laid ready beside the site and put in place in one go, and pages opened in those seconds wait or say "Nearly ready". Before a version that changes the database, a copy of it goes into `backups-before-updates`, outside the site, where the last three are kept. A version that does not work is taken off again by itself: the old files come back, and the cron job's mail says why. (To put a copy of the database back, use **Import** in phpMyAdmin.) For a copy of the database every night, run `/bin/bash $HOME/repositories/harrowcross/tools/backup.sh` once a day: the last 14 are kept in `backups`, outside the site.

## Working on it

`docs/ENGINE_V3.md` describes the core (money, input, database), `docs/ENGINE_V4.md` how pages and features are added, and what every system is. The tests run with `python3 tests/run.py`.
