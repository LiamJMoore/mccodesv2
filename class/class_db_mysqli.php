<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

if (!defined('MONO_ON')) {
    exit;
}

if (!function_exists('error_critical')) {
    // Umm...
    die('<h1>Error</h1>' . 'Error handler not present');
}

if (!extension_loaded('mysqli')) {
    // dl doesn't work anymore, crash
    error_critical('MySQLi extension not present but required', 'N/A',
        debug_backtrace());
}

/**
 *
 */
require_once dirname(__DIR__) . '/engine/DbPrepared.php';

/** Seconds a page waits for a row that somebody else is changing. The server's own answer is 50, and by then the player has long gone while their connection is one of the few there are. */
const MCC_DB_WAIT = 10;
/** Too many connections, or a server that is starting again: it passes by itself. */
const MCC_DB_BUSY = [1040, 1203, 1226, 2002, 2003, 2006, 2013];

class database
{
    use DbPrepared;

    public string $host;
    public string $user;
    public string $pass;
    public string $database;
    public string $last_query;
    public mysqli_result|bool $result;
    public mysqli|int $connection_id;
    public int $num_queries = 0;
    public array $queries = [];

    /**
     * @param $host
     * @param $user
     * @param $pass
     * @param $database
     * @return int
     */
    public function configure($host, $user, $pass, $database): int
    {
        $this->host     = $host;
        $this->user     = $user;
        $this->pass     = $pass;
        $this->database = $database;
        return 1; //Success.
    }

    /**
     * @return false|mysqli
     */
    public function connect(): false|mysqli
    {
        if (!$this->host) {
            $this->host = 'localhost';
        }
        if (!$this->user) {
            $this->user = 'root';
        }
        $conn = $this->let_in();
        if (mysqli_connect_error()) {
            error_critical(mysqli_connect_errno() . ': ' . mysqli_connect_error(),
                'Attempted to connect to database on ' . $this->host,
                debug_backtrace());
        }
        // The engine was written for MySQL's old, non-strict mode: it inserts
        // rows without filling every TEXT column (registration, mail, forum
        // posts...). Strict mode, the default on MySQL 5.7+/MariaDB 10.2+,
        // rejects those inserts and the page dies. Drop just the two strict
        // flags for this connection, and MySQL's ONLY_FULL_GROUP_BY (MariaDB
        // does not set it), and keep everything else as configured.
        if ($conn) {
            mysqli_query($conn,
                'SET SESSION innodb_lock_wait_timeout = ' . MCC_DB_WAIT . ", sql_mode = TRIM(BOTH ',' FROM REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', ''), 'STRICT_TRANS_TABLES', ''), 'STRICT_ALL_TABLES', ''), ',,', ','), ',,', ','))");
        }
        // The pages are ISO-8859-1, so that is what players' text arrives in.
        // Left alone the connection speaks the server's own utf8mb4: a pound
        // sign, an accent or a phone's curly quote is then not a letter to it,
        // and is kept as "?" by MariaDB and refused, page and all, by MySQL.
        // (To the database "latin1" is Windows-1252, as it is to a browser.)
        if ($conn) {
            mysqli_set_charset($conn, 'latin1');
        }
        // @overridecharset mysqli
        $this->connection_id = $conn;
        return $this->connection_id;
    }

    /**
     * Knock, and knock once more. A shared host lets an account have so many connections at one time (often 20 or 30),
     * and for a moment there may be none left. Nothing has been done yet then, so the page says that and can simply be
     * asked for again: 503, which browsers, Stripe and search engines all take to mean "later".
     */
    private function let_in(): mysqli|false
    {
        for ($try = 0; ; $try++) {
            try {
                return mysqli_connect($this->host, $this->user, $this->pass, $this->database);
            } catch (mysqli_sql_exception $e) {
                if (!in_array((int)$e->getCode(), MCC_DB_BUSY, true)) {
                    throw $e;
                }
                if ($try === 0) {
                    usleep(random_int(150000, 350000));
                    continue;
                }
                error_log('LMCodes: the database let nobody in: ' . $e->getCode() . ' on ' . basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
                if (!function_exists('plain_page') || !function_exists('error_links')) {
                    throw $e;
                }
                if (!headers_sent()) {
                    header('Retry-After: 5');
                    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
                        header('Refresh: 5');
                    }
                }
                plain_page(503, 'Busy just now', '<p>There are a lot of people at the door. Nothing was done, and nothing was lost.</p>', error_links());
            }
        }
    }

    /**
     * @return int
     */
    public function disconnect(): int
    {
        if ($this->connection_id) {
            mysqli_close($this->connection_id);
            $this->connection_id = 0;
            return 1;
        } else {
            return 0;
        }
    }

    /**
     * @param $database
     * @return void
     */
    public function change_db($database): void
    {
        if (!mysqli_select_db($this->connection_id, $database)) {
            error_critical(mysqli_errno($this->connection_id) . ': '
                . mysqli_error($this->connection_id),
                'Attempted to select database: ' . $database,
                debug_backtrace());
        }
        $this->database = $database;
    }

    /**
     * @param $query
     * @return mysqli_result|bool
     */
    public function query($query): mysqli_result|bool
    {
        $this->last_query = $query;
        $this->queries[]  = $query;
        $this->num_queries++;
        try {
            $this->result =
                mysqli_query($this->connection_id, $this->last_query);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() !== 1213) {
                throw $e;
            }
            // undone because it and another waited for each other: undone() sends it, or its transaction, again
            $this->result = $this->undone($query, $e);
        }
        if ($this->result === false) {
            error_critical(mysqli_errno($this->connection_id) . ': '
                . mysqli_error($this->connection_id),
                'Attempted to execute query: ' . nl2br($this->last_query),
                debug_backtrace());
        }
        return $this->result;
    }

    /**
     * @param mysqli_result|int $result
     * @return false|array|null
     */
    public function fetch_row(mysqli_result|int $result = 0): false|array|null
    {
        if (!$result) {
            $result = $this->result;
        }
        return mysqli_fetch_assoc($result);
    }

    /**
     * @param mysqli_result|int $result
     * @return int|string
     */
    public function num_rows(mysqli_result|int $result = 0): int|string
    {
        if (!$result) {
            $result = $this->result;
        }
        return mysqli_num_rows($result);
    }

    /**
     * @return int|string
     */
    public function insert_id(): int|string
    {
        return mysqli_insert_id($this->connection_id);
    }

    /**
     * @param mysqli_result|int $result
     * @return mixed
     */
    public function fetch_single(mysqli_result|int $result = 0): mixed
    {
        if (!$result) {
            $result = $this->result;
        }
        //Ugly hack here
        mysqli_data_seek($result, 0);
        $temp = mysqli_fetch_array($result);
        return $temp[0];
    }

    /**
     * @param $table
     * @param $data
     * @return mysqli_result|bool
     */
    public function easy_insert($table, $data): mysqli_result|bool
    {
        $query = "INSERT INTO `$table` (";
        $i     = 0;
        foreach ($data as $k => $v) {
            $i++;
            if ($i > 1) {
                $query .= ', ';
            }
            $query .= $k;
        }
        $query .= ') VALUES(';
        $i     = 0;
        foreach ($data as $k => $v) {
            $i++;
            if ($i > 1) {
                $query .= ', ';
            }
            $query .= "'" . $this->escape($v) . "'";
        }
        $query .= ')';
        return $this->query($query);
    }

    /**
     * @param $text
     * @return string
     */
    public function escape($text): string
    {
        return mysqli_real_escape_string($this->connection_id, $text);
    }

    /**
     * @return int|string
     */
    public function affected_rows(): int|string
    {
        return mysqli_affected_rows($this->connection_id);
    }

    /**
     * @param mysqli_result|int $result
     * @return void
     */
    public function free_result(mysqli_result|int $result): void
    {
        mysqli_free_result($result);
    }

    /**
     * @param string $name
     * @param array $arguments
     * @return void
     */
    public function __call(string $name, array $arguments)
    {
        call_user_func_array([$this->connection_id, $name], $arguments);
    }

}
