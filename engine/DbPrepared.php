<?php
declare(strict_types=1);

/** The database undid a whole transaction because it and another waited for each other. transaction() does it again. */
final class DbDeadlock extends RuntimeException
{
}

/**
 * Queries with bound parameters, for the game's database class.
 *
 * The v2 way was to build SQL as a string and remember to escape or cast every value by hand:
 *
 *     $db->query("SELECT * FROM `users` WHERE `userid` = {$id} AND `username` = '" . $db->escape($name) . "'");
 *
 * One forgotten escape is an SQL injection. The v3 way sends the statement and the values separately, so a value
 * can never be read as SQL, whatever it holds:
 *
 *     $user = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `username` = ?', [$id, $name]);
 *
 * Every method records the statement in $db->queries and counts it, as query() does, and stops the page with the
 * game's own error screen if the database refuses it.
 */
trait DbPrepared
{
    /** Run a statement with its values bound. Returns the result for a SELECT, true for anything else. */
    public function run(string $sql, array $params = []): mysqli_result|bool
    {
        $this->last_query = $sql;
        $this->queries[]  = $sql;
        $this->num_queries++;
        try {
            $stmt = mysqli_prepare($this->connection_id, $sql);
            if ($stmt === false) {
                $this->prepared_failed($sql);
            }
            if ($params) {
                $types = '';
                $bound = [];
                foreach (array_values($params) as $v) {
                    if (is_bool($v)) {
                        $v = (int)$v;
                    }
                    $types  .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
                    $bound[] = $v;
                }
                mysqli_stmt_bind_param($stmt, $types, ...$bound);
            }
            if (!mysqli_stmt_execute($stmt)) {
                $this->prepared_failed($sql);
            }
            $this->prepared_affected = mysqli_stmt_affected_rows($stmt);
            $this->prepared_insert_id = mysqli_stmt_insert_id($stmt);
            $result = mysqli_stmt_get_result($stmt);
            mysqli_stmt_close($stmt);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1213 && $this->tx_depth === 0 && $this->alone_again < 8 && !($GLOBALS['mcc_db_throw'] ?? false)) {
                $this->alone_again++;                        // a statement on its own was undone whole, so it can simply be sent again
                usleep(random_int(2000, 20000));
                try {
                    return $this->run($sql, $params);
                } finally {
                    $this->alone_again = 0;
                }
            }
            $this->prepared_failed($sql, $e->getCode() . ': ' . $e->getMessage());
        }
        $this->result = $result === false ? true : $result;
        return $this->result;
    }

    /** The first row as an array, or null when there is none. */
    public function row(string $sql, array $params = []): ?array
    {
        $r = $this->run($sql, $params);
        if (!$r instanceof mysqli_result) {
            return null;
        }
        $row = mysqli_fetch_assoc($r);
        mysqli_free_result($r);
        return $row ?: null;
    }

    /**
     * The first row with v2's idea of each column's type, taken from the result itself: a TINYINT is a bool, a DECIMAL a
     * float, and an empty number or text from a table that had nothing to join is 0 or ''. The player's row is read this way.
     */
    public function typed_row(string $sql, array $params = []): ?array
    {
        $r = $this->run($sql, $params);
        $row = mysqli_fetch_row($r);
        if (!$row) {
            return null;
        }
        $out = [];
        foreach (mysqli_fetch_fields($r) as $i => $f) {
            $type = match ($f->type) {
                MYSQLI_TYPE_TINY => 'bool',
                MYSQLI_TYPE_SHORT, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG => 'int',
                MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_NEWDECIMAL => 'float',
                MYSQLI_TYPE_VAR_STRING, MYSQLI_TYPE_STRING, MYSQLI_TYPE_BLOB, MYSQLI_TYPE_TINY_BLOB, MYSQLI_TYPE_MEDIUM_BLOB, MYSQLI_TYPE_LONG_BLOB => 'string',
                default => null,
            };
            if ($type !== null) {
                settype($row[$i], $type);
            }
            $out[$f->name] = $row[$i];
        }
        mysqli_free_result($r);
        return $out;
    }

    /**
     * Run a statement that changes a table, unless it has been run before. Each such statement is all or nothing, so
     * "that is already there" means an upgrade was cut short after it and is now being finished.
     */
    public function change_table(string $sql): void
    {
        $this->queries[] = $sql;
        $this->num_queries++;
        try {
            if (mysqli_query($this->connection_id, $sql) === false) {
                $code = mysqli_errno($this->connection_id);
                in_array($code, [1050, 1060, 1061, 1091], true) || $this->prepared_failed($sql);
            }
        } catch (mysqli_sql_exception $e) {
            in_array($e->getCode(), [1050, 1060, 1061, 1091], true) || $this->prepared_failed($sql, $e->getCode() . ': ' . $e->getMessage());
        }
    }

    /** The first column of the first row, or $default when there is no row. */
    public function value(string $sql, array $params = [], mixed $default = null): mixed
    {
        $r = $this->run($sql, $params);
        if (!$r instanceof mysqli_result) {
            return $default;
        }
        $row = mysqli_fetch_row($r);
        mysqli_free_result($r);
        return $row ? $row[0] : $default;
    }

    /** Every row, as a list of arrays. */
    public function all(string $sql, array $params = []): array
    {
        $r = $this->run($sql, $params);
        if (!$r instanceof mysqli_result) {
            return [];
        }
        $rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
        mysqli_free_result($r);
        return $rows;
    }

    /** Run an INSERT, UPDATE or DELETE and return how many rows it changed. */
    public function exec(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return max(0, (int)$this->prepared_affected);
    }

    /** Insert one row from column => value, and return its new id. Column names are checked, values are bound. */
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        foreach (array_merge([$table], $cols) as $name) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', (string)$name)) {
                $this->prepared_failed("INSERT INTO {$table}", 'Not a valid table or column name: ' . $name);
            }
        }
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $this->run($sql, array_values($data));
        return (int)$this->prepared_insert_id;
    }

    /**
     * Run several statements as one: all of them happen, or none do. Use it wherever two rows must change together
     * (money leaving one player and reaching another). The callback's return value is passed back.
     * One transaction may be started inside another: the inner one becomes a savepoint, so it can be undone
     * by itself without ending the outer one.
     *
     * Two requests that wait for each other are a normal thing in a busy database: it undoes one of them whole and says
     * "try again". So the work may be run more than once. Anything it adds up outside the database (a variable taken
     * by reference) must start from nothing inside the callback, or be added after it.
     */
    public function transaction(callable $work): mixed
    {
        for ($try = 1; ; $try++) {
            $seen = $this->tx_depth === 0 ? array_filter($GLOBALS, fn ($v, $k): bool => is_array($v) && preg_match('/^mcc_\w+_later$/', (string)$k) === 1, ARRAY_FILTER_USE_BOTH) : [];
            try {
                return $this->transaction_once($work);
            } catch (DbDeadlock $e) {
                if ($this->tx_depth > 0 || ($GLOBALS['mcc_db_throw'] ?? false)) {
                    throw $e;                                // the outermost one starts again; the residents' work is simply left for later
                }
                if ($try >= 5) {
                    $this->prepared_failed($this->last_query, $e->getMessage());
                }
                foreach (preg_grep('/^mcc_\w+_later$/', array_keys($GLOBALS)) as $k) {
                    $GLOBALS[$k] = $seen[$k] ?? [];          // what the undone try had put off until afterwards
                }
                usleep(random_int(2000, 20000) * $try);
            }
        }
    }

    private function transaction_once(callable $work): mixed
    {
        $depth = $this->tx_depth++;
        $depth === 0 ? mysqli_begin_transaction($this->connection_id) : mysqli_query($this->connection_id, "SAVEPOINT mcc_sp{$depth}");
        try {
            $out = $work($this);
            $depth === 0 ? mysqli_commit($this->connection_id) : mysqli_query($this->connection_id, "RELEASE SAVEPOINT mcc_sp{$depth}");
            return $out;
        } catch (DbDeadlock $e) {
            if ($depth === 0) {
                mysqli_rollback($this->connection_id);       // the savepoints went with the transaction
            }
            throw $e;
        } catch (Throwable $e) {
            $depth === 0 ? mysqli_rollback($this->connection_id) : mysqli_query($this->connection_id, "ROLLBACK TO SAVEPOINT mcc_sp{$depth}");
            throw $e;
        } finally {
            $this->tx_depth--;
        }
    }

    /**
     * Try a set of changes that must all succeed. The callback returns true when every step worked; if it returns
     * false, everything it did is undone and attempt() returns false.
     *
     *     $ok = $db->attempt(fn () => listing_claim('itemmarket', $id, $qty) && wallet_send($buyer, $seller, 'money', $price));
     */
    public function attempt(callable $steps): bool
    {
        try {
            return (bool)$this->transaction(function () use ($steps) {
                if (!$steps($this)) {
                    throw new DomainException('a step failed');
                }
                return true;
            });
        } catch (DomainException) {
            return false;
        }
    }

    /** query() was picked as the one to undo: inside a transaction the whole of it starts again, alone it is sent once more. */
    private function undone(string $sql, mysqli_sql_exception $e): mysqli_result|bool
    {
        if ($this->tx_depth > 0) {
            throw new DbDeadlock($e->getCode() . ': ' . $e->getMessage());
        }
        usleep(random_int(2000, 20000));
        return mysqli_query($this->connection_id, $sql);
    }

    private int $tx_depth = 0;
    private int $alone_again = 0;
    public int|string $prepared_affected = 0;
    public int|string $prepared_insert_id = 0;

    /** The page stops here: what it had half done is undone now, and not when PHP gets round to closing the connection. Others may be waiting for those rows, and what is still written (that the press broke) must stay. */
    public function let_go(): void
    {
        if ($this->tx_depth > 0) {
            $this->tx_depth = 0;
            try {
                mysqli_rollback($this->connection_id);
            } catch (Throwable) {
                // the connection has gone, and all of it with it
            }
        }
    }

    private function prepared_failed(string $sql, ?string $why = null): never
    {
        $why = $why ?? (mysqli_errno($this->connection_id) . ': ' . mysqli_error($this->connection_id));
        if ($this->tx_depth > 0 && str_starts_with($why, '1213')) {
            throw new DbDeadlock($why);
        }
        if (($GLOBALS['mcc_db_throw'] ?? false) || ($GLOBALS['mcc_db_contain'] ?? false)) {             // work nobody asked for (backstage() in helpers.php, and the residents): the page goes on without it
            throw new RuntimeException($why);
        }
        $this->let_go();
        if (function_exists('error_critical')) {
            error_critical($why, 'Attempted to execute query: ' . nl2br($sql), debug_backtrace());
        }
        throw new RuntimeException($why);
    }
}
