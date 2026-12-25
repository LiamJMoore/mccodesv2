<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * LMCodes: sets the game up. Three steps: check the server, ask for the details, build it.
 *
 *   - It never touches a game that is there already. If config.php exists, or the database holds any table the game
 *     would make, it stops and says so.
 *   - config.php is written last. If anything fails before that, the tables it made are taken out again, so a second try
 *     starts clean.
 *   - Nothing here needs the engine to be up. It has to run on a server that has never seen the game, so this file keeps
 *     to syntax that older PHP can read: that is how it can say that PHP is too old.
 */
define('INSTALLER_PHP', '8.1.0');
define('INSTALLER_PASSWORD_MIN', 8);

if (version_compare(PHP_VERSION, INSTALLER_PHP) < 0) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('This game needs PHP ' . INSTALLER_PHP . ' or newer. This server runs ' . PHP_VERSION . '. Most hosts let you change the version in their control panel.');
}
chdir(__DIR__);
if (!defined('MONO_ON')) {
    define('MONO_ON', 1);
}
ini_set('serialize_precision', '-1');             // as engine/boot.php does, and for the same reason
require_once __DIR__ . '/lib/plain_page.php';
require_once __DIR__ . '/lib/installer_error_handler.php';
require_once __DIR__ . '/installer_head.php';
require_once __DIR__ . '/installer_foot.php';

if (is_file('installer.lock') || (is_file('config.php') && filesize('config.php') > 0)) {
    plain_page(403, 'Already installed', '<p>There is a game here, and the installer will not touch it.</p><p class="quiet">If you own it, delete installer.php from the server. If you mean to start again with a new database, take away '
        . (is_file('installer.lock') ? 'installer.lock and ' : '') . 'config.php first, and keep a copy.</p>', [['login.php', 'To the game']]);
}
$code = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';
$bad  = installer_blocked();
if ($code === 'install' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$bad) {
    installer_run();
} elseif ($code !== '' && !$bad) {
    installer_form(installer_blank(), []);
} else {
    installer_check();
}

/** What the server is like: [what, state (ok, warn or bad), what to do about it]. */
function installer_checks(): array
{
    $has = function (string $ext, string $why, string $state = 'bad'): array {
        return [$why, extension_loaded($ext) ? 'ok' : $state, 'Turn on the PHP extension "' . $ext . '" at your host.'];
    };
    return [
        ['PHP ' . PHP_VERSION, 'ok', ''],
        $has('mysqli', 'PHP can talk to the database'),
        $has('mbstring', 'PHP can handle text in other alphabets'),
        ['The game\'s files are all here', is_readable('dbdata.sql') && is_readable('engine/boot.php') && is_readable('class/class_db_mysqli.php') ? 'ok' : 'bad', 'Upload the whole game again: some of its files are missing or cannot be read.'],
        ['The game may write in its own folder', is_writable('.') ? 'ok' : 'warn', 'You can go on. At the end you will be given config.php to save yourself.'],
        $has('gd', 'PHP can draw the picture check for new players', 'warn'),
        $has('curl', 'PHP can reach the card payment service', 'warn'),
    ];
}

/** Whether anything makes it pointless to go on. */
function installer_blocked(): bool
{
    return in_array('bad', array_column(installer_checks(), 1), true);
}

function installer_check(): void
{
    installer_head('Set up your city', 1);
    echo '<p class="in-lede">First, a look at the server. Then you give it a database and a name, and it builds the game. Have your database\'s name, user and password to hand: your host gives you those.</p><ul class="in-checks">';
    $words = ['ok' => 'Fine', 'warn' => 'You can do without', 'bad' => 'Has to be put right'];
    foreach (installer_checks() as $c) {
        echo "<li class='{$c[1]}'><b>" . installer_safe($c[0]) . "</b> <span>{$words[$c[1]]}</span>" . ($c[1] === 'ok' ? '' : '<p>' . installer_safe($c[2]) . '</p>') . '</li>';
    }
    echo '</ul>';
    echo installer_blocked() ? "<p class='in-stop' role='alert'>Put right what is marked, then <a href='installer.php'>look again</a>.</p>" : "<p><a class='btn' href='installer.php?code=config'>Go on</a></p>";
    installer_foot();
}

function installer_safe(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'ISO-8859-1');
}

function installer_blank(): array
{
    return ['hostname' => 'localhost', 'username' => '', 'password' => '', 'database' => '', 'game_name' => 'Harrow Cross', 'game_owner' => '', 'game_description' => '', 'paypal' => '',
        'a_username' => '', 'a_password' => '', 'a_cpassword' => '', 'a_email' => '', 'gender' => 'Male', 'world' => '1', 'jobs' => 'pages'];
}

/** One labelled field, with what is wrong with it beside it. */
function installer_field(array $v, array $wrong, string $name, string $label, string $hint = '', string $type = 'text', string $auto = 'off'): string
{
    $says = '';
    $by   = [];
    if (isset($wrong[$name])) {
        $says .= "<small class='wrong' id='{$name}-w'>" . installer_safe($wrong[$name]) . '</small>';
        $by[]  = "{$name}-w";
    }
    if ($hint !== '') {
        $says .= "<small id='{$name}-h'>" . installer_safe($hint) . '</small>';
        $by[]  = "{$name}-h";
    }
    $attr = " id='{$name}' name='{$name}'" . ($by ? " aria-describedby='" . implode(' ', $by) . "'" : '') . (isset($wrong[$name]) ? " aria-invalid='true'" : '');
    $box  = $type === 'textarea' ? "<textarea rows='3'{$attr}>" . installer_safe($v[$name]) . '</textarea>'
        : "<input type='{$type}'{$attr} autocomplete='{$auto}' value='" . ($type === 'password' ? '' : installer_safe($v[$name])) . "' />";      // a password is never sent back
    return "<div class='in-f'><label for='{$name}'>" . installer_safe($label) . "</label>{$box}{$says}</div>";
}

function installer_form(array $v, array $wrong): void
{
    installer_head('The details', 2);
    if (isset($wrong[''])) {
        echo "<p class='in-stop' role='alert'>" . installer_safe($wrong['']) . '</p>';
    } elseif ($wrong) {
        echo "<p class='in-stop' role='alert'>" . (count($wrong) === 1 ? 'One thing needs' : count($wrong) . ' things need') . ' another look. Nothing has been installed. Passwords have to be typed again.</p>';
    }
    $on = function (bool $is): string {
        return $is ? " checked='checked'" : '';
    };
    echo "<form action='installer.php?code=install' method='post'><section><h2>The database</h2><p>An empty one is best. The installer will not go near a table that is already there.</p>"
        . installer_field($v, $wrong, 'database', 'Database name') . installer_field($v, $wrong, 'username', 'Database user') . installer_field($v, $wrong, 'password', 'Its password', '', 'password', 'new-password')
        . installer_field($v, $wrong, 'hostname', 'Where it is', 'Almost always localhost.')
        . '</section><section><h2>The game</h2><p>All of this can be changed later, from the staff panel.</p>'
        . installer_field($v, $wrong, 'game_name', 'Name of the game') . installer_field($v, $wrong, 'game_owner', 'Who runs it', 'Your name, a nickname or a company. It is at the foot of the front page.')
        . installer_field($v, $wrong, 'game_description', 'Welcome text', 'What people read beside the login form.', 'textarea') . installer_field($v, $wrong, 'paypal', 'PayPal address', 'Only if you mean to take donations. You can leave it empty.', 'email')
        . "</section><section><h2>You</h2><p>The first account, which runs everything.</p>" . installer_field($v, $wrong, 'a_username', 'Username', '', 'text', 'username') . installer_field($v, $wrong, 'a_email', 'Email', 'It is where a lost password is sent.', 'email', 'email')
        . installer_field($v, $wrong, 'a_password', 'Password', 'At least ' . INSTALLER_PASSWORD_MIN . ' characters, and not the database\'s.', 'password', 'new-password') . installer_field($v, $wrong, 'a_cpassword', 'The same again', '', 'password', 'new-password')
        . "<div class='in-f'><label for='gender'>Gender in the game</label><select id='gender' name='gender'><option" . ($v['gender'] === 'Male' ? ' selected' : '') . '>Male</option><option' . ($v['gender'] === 'Female' ? ' selected' : '') . '>Female</option></select></div>'
        . "</section><section><h2>The city</h2><label class='in-pick'><input type='checkbox' name='world' id='world' value='1'" . $on($v['world'] === '1') . " /><span><b>Start with a ready-made city</b><small>Whole cities, with crimes, shops, items, houses, jobs, courses and people to fight. You can change all of it. Leave it out to build your own from nothing.</small></span></label>"
        . "</section><section><h2>What keeps time</h2><p>Energy, jail and wages move by the clock. Something has to wind it.</p><label class='in-pick'><input type='radio' name='jobs' value='pages'" . $on($v['jobs'] !== 'server') . " /><span><b>Visitors</b><small>Each page somebody opens does whatever is due. There is nothing to set up. Choose this if you are not sure.</small></span></label>"
        . "<label class='in-pick'><input type='radio' name='jobs' value='server'" . $on($v['jobs'] === 'server') . " /><span><b>The server's own timer</b><small>Steadier for a busy game. The city goes on with nobody in it. You will be given one line for its cron page.</small></span></label></section>"
        . "<p class='in-go'><button>Build the game</button> <small>It takes up to a minute. Press it once.</small></p></form>";
    installer_foot();
}

/** What was sent, and what is wrong with it: [values, field => why]. */
function installer_read(): array
{
    $v = installer_blank();
    foreach ($v as $k => $_) {
        $v[$k] = isset($_POST[$k]) && is_string($_POST[$k]) ? str_replace("\0", '', $_POST[$k]) : '';
        if ($k !== 'password' && $k !== 'a_password' && $k !== 'a_cpassword') {
            $v[$k] = trim($v[$k]);
        }
    }
    $v['gender'] = $v['gender'] === 'Female' ? 'Female' : 'Male';
    $wrong = [];
    foreach (['hostname' => 'It needs an address. Try localhost.', 'username' => 'It needs a user.', 'database' => 'It needs a name.', 'game_description' => 'Write a line or two.'] as $k => $why) {
        if ($v[$k] === '') {
            $wrong[$k] = $why;
        }
    }
    foreach (['game_name', 'game_owner'] as $k) {              // the rule staff.php has for changing them
        if (strlen($v[$k]) < 2 || strlen($v[$k]) > 60 || !preg_match('/^[a-z0-9_.]+([\s]{1}[a-z0-9_.]|[a-z0-9_.])+$/i', $v[$k])) {
            $wrong[$k] = 'Use 2 to 60 letters, numbers, dots and single spaces.';
        }
    }
    if (strlen($v['a_username']) < 3 || strlen($v['a_username']) > 31 || !preg_match('/^[a-z0-9_]+([\s]{1}[a-z0-9_]|[a-z0-9_])+$/i', $v['a_username'])) {
        $wrong['a_username'] = 'Use 3 to 31 letters, numbers and single spaces.';
    }
    if (!filter_var($v['a_email'], FILTER_VALIDATE_EMAIL)) {
        $wrong['a_email'] = 'That is not an email address.';
    }
    if ($v['paypal'] !== '' && !filter_var($v['paypal'], FILTER_VALIDATE_EMAIL)) {
        $wrong['paypal'] = 'That is not an email address. You can leave it empty.';
    }
    if (strlen($v['a_password']) < INSTALLER_PASSWORD_MIN) {
        $wrong['a_password'] = 'It needs at least ' . INSTALLER_PASSWORD_MIN . ' characters.';
    } elseif ($v['a_password'] === $v['password']) {
        $wrong['a_password'] = 'Choose one that is not the database\'s.';
    } elseif ($v['a_password'] !== $v['a_cpassword']) {
        $wrong['a_cpassword'] = 'The two are not the same.';
    }
    return [$v, $wrong];
}

/** What the database said when it would not open, as something to do about it: [field, why]. */
function installer_db_says(Throwable $e): array
{
    switch ((int)$e->getCode()) {
        case 1045:
        case 1698:
            return ['username', 'The database does not know that user and password.'];
        case 1044:
            return ['database', 'That user is not allowed into that database. Give it all rights on it at your host.'];
        case 1049:
            return ['database', 'There is no database of that name. Make it at your host first.'];
        case 2002:
        case 2003:
        case 2005:
        case 2006:
            return ['hostname', 'Nothing answers there. Some hosts give the database an address of its own.'];
    }
    return ['database', 'The database said: ' . $e->getMessage()];
}

/** The tables in the database now. */
function installer_tables(database $db): array
{
    return array_column($db->all('SELECT `TABLE_NAME` AS `t` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE()'), 't');
}

function installer_run(): void
{
    list($v, $wrong) = installer_read();
    if ($wrong) {
        installer_form($v, $wrong);
        return;
    }
    @set_time_limit(300);
    ignore_user_abort(true);                      // closing the window half way does not leave half a game
    require_once __DIR__ . '/global_func.php';
    require_once __DIR__ . '/class/class_db_mysqli.php';
    $db = new database();
    try {
        $db->configure($v['hostname'], $v['username'], $v['password'], $v['database']);
        $db->connect();
    } catch (Throwable $e) {
        list($field, $why) = installer_db_says($e);
        installer_form($v, [$field => $why]);
        return;
    }
    $GLOBALS['db'] = $db;                         // the engine's files look for it there
    // two presses of the button: the second waits, and then finds a game
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_install_', LEFT(MD5(DATABASE()), 16)), 60)") !== 1 || is_file('config.php') && filesize('config.php') > 0) {
        installer_form($v, ['' => 'The game is already being installed in another window. Look there.']);
        return;
    }
    $before = installer_tables($db);
    $sql    = (string)file_get_contents('dbdata.sql');
    preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i', $sql, $m);
    $clash = array_values(array_intersect($m[1], $before));
    if ($clash) {
        installer_form($v, ['database' => 'It already has tables the game would use (' . implode(', ', array_slice($clash, 0, 3)) . (count($clash) > 3 ? ' and ' . (count($clash) - 3) . ' more' : '') . '). Use an empty database. Nothing in this one was touched.']);
        return;
    }
    $code = bin2hex(random_bytes(16));
    try {
        installer_tables_make($db, $sql);
        installer_people($db, $v);
        require_once __DIR__ . '/engine/Schema.php';
        schema_upgrade(INF);                      // every table the engine adds, so the first visitor does not wait for them
        $city = $v['world'] === '1' ? installer_city() : null;
    } catch (Throwable $e) {
        error_log('installer: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
        $left = installer_undo($db, $before);
        installer_form($v, ['' => 'It stopped part of the way: ' . $e->getMessage() . '. ' . ($left ? 'Some of what it made could not be taken out again, so empty the database before you try again.' : 'What it had made has been taken out again, so you can put this right and try once more.')]);
        return;
    }
    $config = "<?php\n\$_CONFIG = [\n";
    foreach (['hostname' => $v['hostname'], 'username' => $v['username'], 'password' => $v['password'], 'database' => $v['database'], 'persistent' => 0, 'driver' => 'mysqli', 'code' => $code] as $k => $x) {
        $config .= "    '{$k}' => " . var_export($x, true) . ",\n";
    }
    $config .= "];\n";
    $kept = is_writable('.') && @file_put_contents('config.php', $config, LOCK_EX) === strlen($config);
    if ($kept) {
        @chmod('config.php', 0640);
        $kept = is_readable('config.php');
    } else {
        @unlink('config.php');                    // half a file is worse than none
    }
    installer_done($v, $code, $kept ? '' : $config, $city);
}

/** Load dbdata.sql: a statement ends on the line that has its semicolon. */
function installer_tables_make(database $db, string $sql): void
{
    $query = '';
    foreach (explode("\n", $sql) as $line) {
        if (strncmp($line, '--', 2) !== 0 && trim($line) !== '') {
            $query .= $line;
            if (strpos($line, ';') !== false) {
                $db->query($query);
                $query = '';
            }
        }
    }
}

/** The first account and the game's settings. Text is kept as the pages expect it: safe to print. */
function installer_people(database $db, array $v): void
{
    $html = function (string $t): string {
        $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML401, 'Windows-1252');
        return (string)preg_replace_callback('/[\x80-\xFF]/', function (array $m): string {
            return '&#' . mb_ord(mb_convert_encoding($m[0], 'UTF-8', 'Windows-1252'), 'UTF-8') . ';';
        }, installer_safe($t));
    };
    $ip   = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $salt = generate_pass_salt();
    $id   = $db->insert('users', ['username' => $v['a_username'], 'login_name' => $v['a_username'], 'userpass' => encode_password($v['a_password'], $salt), 'level' => 1, 'money' => 100, 'crystals' => 0, 'donatordays' => 0,
        'user_level' => 2, 'energy' => 12, 'maxenergy' => 12, 'will' => 100, 'maxwill' => 100, 'brave' => 5, 'maxbrave' => 5, 'hp' => 100, 'maxhp' => 100, 'location' => 1, 'gender' => $v['gender'], 'signedup' => time(),
        'email' => $v['a_email'], 'bankmoney' => -1, 'lastip' => $ip, 'lastip_signup' => $ip, 'pass_salt' => $salt, 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
    $db->run('INSERT INTO `userstats` VALUES (?, 10, 10, 10, 10, 10)', [$id]);
    foreach (['game_name' => $v['game_name'], 'game_owner' => $v['game_owner'], 'paypal' => $v['paypal'], 'game_description' => $html(strip_tags($v['game_description']))] as $k => $x) {
        $db->insert('settings', ['conf_name' => $k, 'conf_value' => $x, 'data_type' => 'string']);
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'use_timestamps_over_crons'", [$v['jobs'] === 'server' ? '0' : '1']);
}

/** The ready-made city: what was built, or why it was not. The game is whole without it, so this is no reason to stop. */
function installer_city()
{
    try {
        require_once __DIR__ . '/engine/world/World.php';
        return world_install();
    } catch (Throwable $e) {
        error_log('installer, the ready-made city: ' . $e->getMessage());
        return $e->getMessage();
    }
}

/** Take out the tables this run made, and only those. Returns how many would not go. */
function installer_undo(database $db, array $before): int
{
    try {
        $db->run('SET FOREIGN_KEY_CHECKS = 0');
        foreach (array_diff(installer_tables($db), $before) as $t) {
            $db->run('DROP TABLE `' . str_replace('`', '``', $t) . '`');
        }
        return count(array_diff(installer_tables($db), $before));
    } catch (Throwable $e) {
        return 1;
    }
}

function installer_done(array $v, string $code, string $config, $city): void
{
    $gone = false;
    if ($config === '') {
        $gone = @unlink('installer.php') && !is_file('installer.php');
        if (!$gone) {
            @touch('installer.lock');
        }
    }
    installer_head($config === '' ? 'Your city is open' : 'One thing left to do', 3, 'Installation Complete');
    if ($config !== '') {
        echo "<p class='in-stop' role='alert'>The game is built, but the server would not let it write config.php. Save this as config.php, in the same folder as index.php, and the doors open.</p>
            <label class='in-f' for='config'>config.php</label><textarea id='config' rows='11' readonly='readonly' spellcheck='false'>" . installer_safe($config) . '</textarea><p>It holds your database password, so keep it to yourself. Then delete installer.php.</p>';
    } else {
        echo '<p class="in-lede">' . installer_safe($v['game_name']) . ' is running. Log in as ' . installer_safe($v['a_username']) . ' with the password you chose.</p>';
    }
    if (is_array($city)) {
        echo '<h2>In the city</h2><p>' . installer_safe(implode(', ', array_map(function ($what, $n): string {
            return number_format((int)$n) . ' ' . $what;
        }, array_keys($city), $city))) . '. The staff panel changes all of it.</p>';
    } elseif (is_string($city)) {
        echo "<h2>In the city</h2><p class='in-stop'>Not built: " . installer_safe($city) . '. The game itself is fine. Try again from the staff panel, under Ready-made city.</p>';
    } else {
        echo '<h2>In the city</h2><p>Nothing yet, as you asked. Build it from the staff panel, or change your mind there under Ready-made city.</p>';
    }
    $php = @is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : 'php';
    echo '<h2>The city\'s clock</h2><p>' . ($v['jobs'] === 'server' ? 'Add this one line to your host\'s cron page (Cron Jobs in cPanel). Until you do, nobody heals and nothing refills.'
        : 'Visitors wind it, as you asked. With this one line in your host\'s cron page (Cron Jobs in cPanel) the city also goes on when nobody is in it.') . ' The staff panel has it too, under Residents, where it also says whether it works.</p><pre tabindex="0">'
        . installer_safe('* * * * * ' . escapeshellarg($php) . ' ' . escapeshellarg(__DIR__ . '/clock.php') . ' ' . escapeshellarg("code={$code}") . ' >/dev/null 2>&1') . '</pre>';
    if ($config === '') {
        echo '<h2>Before you tell anybody</h2><ul class="in-list">' . ($gone ? '<li>The installer has deleted itself.</li>'
            : (is_file('installer.lock') ? '<li><b>Delete installer.php from the server.</b> It could not do that itself, so it has locked itself.</li>' : '<li><b>Delete installer.php from the server now.</b> It could neither delete nor lock itself.</li>'))
            . '<li>Set up a nightly backup of the database. The staff panel has a Health page that will watch it for you.</li><li>If the address does not begin with https, turn that on at your host first: passwords should not cross the network in the open.</li></ul>'
            . "<p><a class='btn' href='login.php'>Log in</a></p>";
    }
    installer_foot();
    if ($gone) {
        @unlink('installer_head.php');
        @unlink('installer_foot.php');
    }
}
