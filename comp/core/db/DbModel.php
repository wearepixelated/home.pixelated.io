<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:23:06
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/db/DbModel.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-10-10 12:25:42

------------------------------------------------------------------------------*/


namespace homeadmin\core\db;

use homeadmin\core\Application;
use homeadmin\core\Model;


abstract class DbModel extends Model
{
    abstract public static function tableName(): string;

    public int $id = 0;
    public string $search_value = '';
    public string $bind = '';
    public int $bind_id = 0;

    protected ?string $field = null;
    protected ?string $value = null;


    /**
     * Set the primary key
     *
     * @return     string  ( description_of_the_return_value )
     */
    public static function primaryKey(): string
    {
        return 'id';
    }

    /**
     * PDO prepare wrapper
     *
     * @param      <type>         $sql    The sql
     *
     * @return     object  Returns a PDOStatement
     */
    public static function prepare($sql): object
    {
        return Application::$app->db->prepare($sql);
    }

    /**
     * Begins a PDO transaction.
     *
     * @return     bool  ( Success )
     */
    public function beginTransaction(): bool
    {
        return Application::$app->db->beginTransaction();
    }

    /**
     * Commit a PDO transaction
     *
     * @return     bool  ( Success )
     */
    public function commit(): bool
    {
        return Application::$app->db->commit();
    }

    /**
     * Rollback a PDO transaction
     *
     * @return     bool  ( Success )
     */
    public function rollback(): bool
    {
        return Application::$app->db->rollback();
    }

    /**
     * Gets the last insert identifier.
     *
     * @return     int   The last insert identifier.
     */
    public function getLastInsertId(): int
    {
        return Application::$app->db->getLastInsertId();
    }

    /**
     * Gets the specified where.
     *
     * @param      array   $where  The where
     *
     * @return     <type>  ( description_of_the_return_value )
     */
    public static function get(array $where)
    {
        $tableName = static::tableName();
        $attributes = array_keys($where);
        $sql = implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));

        $statement = self::prepare("SELECT * FROM $tableName WHERE $sql");
        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }
        $statement->execute();
        return $statement->fetchObject(static::class);
    }

    /**
     * Gets the specified count where.
     *
     * @param      array   $where  The where
     *
     * @return     int  count
     */
    public static function getCount(array $where): int
    {
        $tableName = static::tableName();
        $attributes = array_keys($where);
        $sql = implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));

        $statement = self::prepare("SELECT COUNT(*) FROM $tableName WHERE $sql");
        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }
        $statement->execute();
        return $statement->fetch(\PDO::FETCH_COLUMN);
    }

    /**
     * Return a list
     *
     * @param      array       $where   The where
     * @param      int         $offset  The offset
     * @param      int         $limit   The limit
     * @param      string      $order   The order
     *
     * @return     object      the list
     */
    public static function list(array $where, int $offset = 1, int $limit = 999, ?string $order = null)
    {
        $offset = ( $offset - 1 ) * $limit;

        $tableName = static::tableName();
        $sql = '';
        if( !empty($where) ){
            $attributes = array_keys($where);
            $sql = ' WHERE ';
            $sql .= implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));
        }

        $sql .= ( isset($order) && strlen($order) > 1 ) ? ' ORDER BY ' . $order : ' ORDER BY id';
        $sql .= ' LIMIT ' . $offset . ', ' . $limit;

        $statement = self::prepare("SELECT * FROM $tableName $sql");
        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_OBJ);
    }

    /**
     * Return a lists pagination data
     *
     * @param      array     $where   The where
     * @param      int       $offset  The offset
     * @param      int       $limit   The limit
     *
     * @return     stdClass  Pagination Object.
     */
    public static function listPagination(array $where, int $offset = 1, int $limit = 20)
    {

        $pagination = new \stdClass();
        $page = $offset;
        $offset = ( $offset - 1 ) * $limit;

        $tableName = static::tableName();
        $sql = '';
        if( !empty($where) ){
            $attributes = array_keys($where);
            $sql = ' WHERE ';
            $sql .= implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));
        }
        $statement = self::prepare("SELECT COUNT(*) AS full_count FROM $tableName $sql");
        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }
        $statement->execute();
        $pagination->full_count = $statement->fetch(\PDO::FETCH_COLUMN);
        $pagination->limit = $limit;
        $pagination->offset = $offset;
        $pagination->total_pages = ceil($pagination->full_count / $pagination->limit);
        $pagination->offset_current = ( $pagination->offset > 1 ) ? ( $pagination->offset - $pagination->limit ) : 1;

        $pagination->page_current = $page;
        $pagination->page_last = $pagination->page_current - 1;
        $pagination->page_next = $pagination->page_current + 1;

        return $pagination;
    }

    /**
     * Return DB row object where value is in array.
     *
     * @param      array   $where  The where
     * @param      array   $in     array of values
     *
     * @return     <type>  In.
     */
    public static function getIn(array $where, array $in)
    {
        $tableName = static::tableName();

        $attributes = array_keys($where);
        $sql = implode(" AND", array_map(fn($attr) => "$attr = :$attr", $attributes));

        foreach( $in as $key => $item){
            if ( is_numeric( $item[0] ) ){
                $list = implode(',', $item);
                $sql .= " AND $key IN ($list)";
            }
        }

        $statement = self::prepare("SELECT * FROM $tableName WHERE $sql");

        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }

        $statement->execute();
        return $statement->fetchObject(static::class);
    }

    /**
     * Create a DB row
     *
     * Uses attributes()
     *
     * @return     int   last DB Insert id
     */
    public function create(): int
    {
        $tableName = $this->tableName();
        $attributes = $this->attributes();
        $params = array_map(fn($attr) => ":$attr", $attributes);
        $statement = self::prepare("INSERT INTO $tableName (" . implode(",", $attributes) . ") 
                VALUES (" . implode(",", $params) . ")");
        foreach ($attributes as $attribute) {
            $statement->bindValue(":$attribute", $this->{$attribute});
        }
        $statement->execute();
        return Application::$app->db->getLastInsertId();
    }


    /**
     * Updates the db row
     * 
     * Uses attributes()
     *
     * @return     int number of affected rows
     */
    public function update(): int
    {
        $tableName = $this->tableName();
        $attributes = $this->attributes();
        $assigners = $this->assigners();

        $sql  = "UPDATE $tableName SET ";
        $sql .= implode(", ", array_map(fn($attr) => "$attr = :$attr", $attributes));
        $sql .= ' WHERE ';
        $sql .= implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $assigners));

        $statement = self::prepare($sql);

        foreach ($attributes as $attribute) {
            $statement->bindValue(":$attribute", $this->{$attribute});
        }

        foreach ($assigners as $assign) {
            $statement->bindValue(":$assign", $this->{$assign});
        }
        
        $statement->execute();

        return $statement->rowCount();
    }


    /**
     * Deletes the given where.
     *
     * @param      array  $where  The where
     *
     * @return     int    number of affected rows
     */
    public static function delete(array $where): int
    {

        $tableName = static::tableName();
        $attributes = array_keys($where);
        $sql = implode(" AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));
        $statement = self::prepare("DELETE FROM $tableName WHERE $sql");
        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }
        $statement->execute();
        return $statement->rowCount();
    }

    /**
     * Searches for all matches in a given table.
     *
     * Uses attributes()
     *
     * @param      bool   $id_search  The identifier search
     *
     * @return     array  results list
     */
    public function search( bool $id_search = true ): array
    {
        $limit = 15;

        $tableName = $this->tableName();
        $attributes = $this->attributes();


        // Patch id as a search value and dont bork up controller attributes
        if( $id_search ){
            array_push($attributes, 'id');
        }

        $sql = implode(", ", array_map(fn($attr) => " $attr", $attributes));
        $sql_like = " LIKE :search_value";

        $statement = self::prepare("SELECT * FROM $tableName WHERE CONCAT_WS(' ', $sql ) $sql_like LIMIT $limit;");
        $statement->bindValue(":search_value", "%" . $this->search_value . "%");
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_OBJ);
    }


    /**
     * Toggle a boolean field ( eg published status )
     *
     * @return     int   number of affected rows
     */
    public function toggleField(): int
    {
        $tableName = $this->tableName();
        $id = $this->{'id'};
        $toggle_field = $this->{'field'};

        $sql = "UPDATE
                $tableName
                SET $toggle_field = IF($toggle_field = 1, 0, 1)
                WHERE id = :id";
        $statement = self::prepare($sql);
        $statement->bindValue(":id", $id);
        $statement->execute();
        return $statement->rowCount();
    }


}