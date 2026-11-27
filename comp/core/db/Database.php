<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-10-19 16:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/db/Database.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core\db;

/** @package homeadmin\core\db */
class Database
{
    public \PDO $pdo;

    /**
     * Constructs a new DB instance.
     *
     * @param      array  $dbConfig  The database configuration ( dsn, user, password )
     */
    public function __construct(array $dbConfig = [])
    {
        try {
            $this->pdo = new \PDO(
                $dbConfig['dsn'] ?? '',
                $dbConfig['user'] ?? '',
                $dbConfig['password'] ?? ''
            );
            $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        } catch (\PDOException $e) {
            // The PDO message carries the user name and host, never the password
            error_log('DB connection failed: ' . $e->getMessage());
            echo 'Cannot connect to DB';
            die;
        }
    }

    /**
     * PDO prepare statement wrapper
     *
     * @param      string  $sql  The sql
     *
     * @return     \PDOStatement
     */
    public function prepare(string $sql): object
    {
        return $this->pdo->prepare($sql);
    }

    /**
     * Begins a PDO transaction.
     *
     * @return     bool  Success
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit a PDO transaction
     *
     * @return     bool  Success
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * Rollback a PDO transaction
     *
     * @return     bool  Success
     */
    public function rollback(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * Run several statements as one: all of them happen or none do. An exception rolls everything
     * back and is thrown again. Inside a transaction already, the work simply joins it.
     *
     * @param      callable  $work   what to do
     *
     * @return     mixed     whatever $work returns
     */
    public function transaction(callable $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Gets the last insert identifier.
     *
     * @return     int  The last insert identifier.
     */
    public function getLastInsertId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }
}
