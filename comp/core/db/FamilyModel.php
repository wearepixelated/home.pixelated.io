<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-01 17:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/db/FamilyModel.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core\db;

/**
 * A model whose rows belong to one family ( directly, or through a joined table such as people ). Every query that
 * touches them goes through query(), so the family scope is written once here and never by hand in a model.
 */
abstract class FamilyModel extends DbModel
{
    /**
     * Run a query scoped to one family
     *
     * The token {family} becomes "<this table>.family_id = :family_id_N" and {family:alias} the same for another
     * table or alias ( a joined table that holds the family_id, such as people ). Each token gets its own
     * parameter name, so one query can be scoped twice ( PDO will not reuse a name ).
     *
     * @param      int     $family_id  the family
     * @param      string  $sql        SQL with one or more {family} tokens ( without one the query is not scoped, so it throws )
     * @param      array   $params     name => value, with or without the leading colon
     *
     * @return     \PDOStatement  executed
     */
    public static function query(int $family_id, string $sql, array $params = []): \PDOStatement
    {
        $count = 0;
        $sql = preg_replace_callback('/\{family(?::(\w+))?\}/', function (array $match) use (&$count): string {
            return ($match[1] ?? static::tableName()) . '.family_id = :family_id_' . ++$count;
        }, $sql);
        if ($count === 0) {
            throw new \LogicException('FamilyModel::query() needs a {family} token in the SQL');
        }

        $statement = self::prepare($sql);
        for ($n = 1; $n <= $count; $n++) {
            $statement->bindValue(':family_id_' . $n, $family_id);
        }
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . ltrim((string) $name, ':'), $value);
        }
        $statement->execute();
        return $statement;
    }
}
