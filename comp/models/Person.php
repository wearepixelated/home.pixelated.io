<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Person.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\DbModel;

/**
 * Someone who eats. Not a login: the child has none.
 */
class Person extends DbModel
{
    public const HUES = ['rose' => 'Rose', 'teal' => 'Teal', 'sun' => 'Sun', 'sage' => 'Sage', 'plum' => 'Plum'];
    public const KINDS = ['adult' => 'Adult', 'child' => 'Child'];

    public int $id = 0;
    public int $family_id = 0;
    public ?int $user_id = null;
    public string $name = '';
    public string $kind = 'adult';
    public string $serving = '1.00';
    public string $hue = 'sage';
    public ?string $photo = null;
    public int $active = 1;

    public static function tableName(): string
    {
        return 'people';
    }

    public function attributes(): array
    {
        return ['family_id', 'user_id', 'name', 'kind', 'serving', 'hue', 'photo', 'active'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['name' => 'Name', 'kind' => 'Adult or child', 'serving' => 'Serving', 'hue' => 'Colour'];
    }

    public function rules()
    {
        return [
            'name' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 60]],
        ];
    }

    /**
     * Portion is a share of one adult: sensible bounds, and a default from the kind when blank
     */
    public function normalise(): void
    {
        $serving = (float) $this->serving;
        if ($serving <= 0) {
            $serving = $this->kind === 'child' ? 0.5 : 1.0;
        }
        $this->serving = number_format(min($serving, 3), 2, '.', '');
        if (!isset(self::HUES[$this->hue])) {
            $this->hue = 'sage';
        }
        if (!isset(self::KINDS[$this->kind])) {
            $this->kind = 'adult';
        }
    }

    /**
     * @return     array  rows ( id, name, kind, serving, hue, photo, active ) for the family, active ones only unless $all
     */
    public static function forFamily(int $family_id, bool $all = false): array
    {
        $statement = self::prepare("SELECT id, user_id, name, kind, serving, hue, photo, active FROM people
                                    WHERE family_id = :family_id" . ($all ? '' : ' AND active = 1') . "
                                    ORDER BY kind ASC, id ASC LIMIT 50");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Set or clear a person's picture ( a file name from PersonPhoto::store(), or null )
     */
    public static function setPhoto(int $family_id, int $id, ?string $file): bool
    {
        $statement = self::prepare("UPDATE people SET photo = :photo WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':photo', $file, $file === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }
}
