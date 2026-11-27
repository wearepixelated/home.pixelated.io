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
    public string $eats = 'vegan';
    public int $need_gluten_free = 0;
    public int $need_garlic_free = 0;
    public int $need_allium_free = 0;
    public int $need_low_fodmap = 0;
    public int $active = 1;

    public static function tableName(): string
    {
        return 'people';
    }

    public function attributes(): array
    {
        return ['family_id', 'user_id', 'name', 'kind', 'serving', 'hue', 'photo', 'eats', 'need_gluten_free', 'need_garlic_free', 'need_allium_free', 'need_low_fodmap', 'active'];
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
        // (rounded to a quarter below)
        // a serving goes in quarters ( 0.25, 0.5, 0.75, 1 ... ) up to 3 adults' worth
        $this->serving = number_format(max(0.25, min(3.0, round($serving * 4) / 4)), 2, '.', '');
        if (!isset(Diet::LEVELS[$this->eats])) {
            $this->eats = 'vegan';
        }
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
        $statement = self::prepare("SELECT id, user_id, name, kind, serving, hue, photo, eats, need_gluten_free, need_garlic_free, need_allium_free, need_low_fodmap, active FROM people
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

    /**
     * Each person's avoided ingredients, for the people given
     *
     * @param      int[]  $person_ids  people
     *
     * @return     array  person id => [ ingredient id => ingredient name ]
     */
    public static function avoidsFor(array $person_ids): array
    {
        $person_ids = array_values(array_map('intval', $person_ids));
        if (!$person_ids) {
            return [];
        }
        $statement = self::prepare("SELECT pa.person_id, i.id, i.name FROM person_avoids pa JOIN ingredients i ON i.id = pa.ingredient_id
                                    WHERE pa.person_id IN (" . implode(',', $person_ids) . ") ORDER BY i.name");
        $statement->execute();
        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['person_id']][(int) $row['id']] = $row['name'];
        }
        return $out;
    }

    /**
     * Add an ingredient to what a person avoids. Both must be this family's ( checked here, not trusted from the form ).
     */
    public static function addAvoid(int $family_id, int $person_id, int $ingredient_id): bool
    {
        $statement = self::prepare("INSERT IGNORE INTO person_avoids (person_id, ingredient_id)
                                    SELECT p.id, i.id FROM people p JOIN ingredients i ON i.family_id = p.family_id
                                    WHERE p.id = :person_id AND i.id = :ingredient_id AND p.family_id = :family_id");
        $statement->bindValue(':person_id', $person_id);
        $statement->bindValue(':ingredient_id', $ingredient_id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    public static function removeAvoid(int $family_id, int $person_id, int $ingredient_id): bool
    {
        $statement = self::prepare("DELETE pa FROM person_avoids pa JOIN people p ON p.id = pa.person_id
                                    WHERE pa.person_id = :person_id AND pa.ingredient_id = :ingredient_id AND p.family_id = :family_id");
        $statement->bindValue(':person_id', $person_id);
        $statement->bindValue(':ingredient_id', $ingredient_id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    /**
     * The Diet need of each of these people, avoided ingredients included
     *
     * @param      array  $people  rows from forFamily()
     *
     * @return     array  person id => need
     */
    public static function needsOf(array $people): array
    {
        $avoids = self::avoidsFor(array_column($people, 'id'));
        $out = [];
        foreach ($people as $person) {
            $out[(int) $person['id']] = self::need($person, array_keys($avoids[(int) $person['id']] ?? []));
        }
        return $out;
    }

    /**
     * What this person needs from a meal, as a Diet need ( with the ingredients they avoid )
     *
     * @param      array  $row    a row from forFamily()
     * @param      int[]  $avoid  ingredient ids from avoidsFor()
     */
    public static function need(array $row, array $avoid = []): array
    {
        return Diet::make([
            'eats' => $row['eats'] ?? 'vegan',
            'gluten_free' => $row['need_gluten_free'] ?? 0,
            'garlic_free' => $row['need_garlic_free'] ?? 0,
            'allium_free' => $row['need_allium_free'] ?? 0,
            'low_fodmap' => $row['need_low_fodmap'] ?? 0,
            'avoid' => $avoid,
        ]);
    }
}
