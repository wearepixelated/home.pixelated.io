<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Plate.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;
use homeadmin\core\Input;

/**
 * A plate: a named set meal made of parts ( fish fingers, beetroot slices, cheese, blueberries ). A part is an ingredient with an amount for one adult
 * serving and a role. The data access for the plates and plate_parts tables, and nothing else.
 */
class Plate extends FamilyModel
{
    // also: setup_db.sql plates.audience
    public const AUDIENCES = ['child' => 'Children', 'adult' => 'Adults', 'any' => 'Anyone'];

    // also: setup_db.sql plate_parts.role
    public const ROLES = ['main' => 'Main', 'side' => 'Side', 'veg' => 'Veg', 'fruit' => 'Fruit', 'afters' => 'Afters'];

    public int $id = 0;
    public int $family_id = 0;
    public string $name = '';
    public string $audience = 'child';
    public string $animal = 'vegan';   // the most permissive diet that can eat it: Diet::ANIMAL, also setup_db.sql plates.animal
    public int $favourite = 0;
    public int $active = 1;

    public static function tableName(): string
    {
        return 'plates';
    }

    public function attributes(): array
    {
        return ['family_id', 'name', 'audience', 'animal', 'favourite', 'active'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['name' => 'Plate name', 'audience' => 'For', 'animal' => 'Contains'];
    }

    public function rules()
    {
        return ['name' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 80]]];
    }

    /**
     * Fill this plate from a submitted form ( its own fields only: the family and the parts are not here )
     */
    public function fromForm(array $input): void
    {
        $this->name = Input::text($input, 'name', 80);
        $audience = Input::text($input, 'audience', 6);
        $this->audience = isset(self::AUDIENCES[$audience]) ? $audience : 'child';
        $animal = Input::text($input, 'animal', 12);
        $this->animal = isset(Diet::ANIMAL[$animal]) ? $animal : 'vegan';
        $this->favourite = (int) isset($input['favourite']);
        $this->active = (int) isset($input['active']);
    }

    /**
     * The part rows a plate form sent, as [ name, quantity, unit, role ]
     */
    public static function rowsFromForm(array $input): array
    {
        $column = fn(string $key): array => is_array($input[$key] ?? null) ? $input[$key] : [];
        $quantities = $column('part_qty');
        $units = $column('part_unit');
        $roles = $column('part_role');

        $rows = [];
        foreach ($column('part_name') as $i => $name) {
            $role = $roles[$i] ?? 'main';
            $rows[] = ['name' => is_string($name) ? $name : '', 'quantity' => $quantities[$i] ?? '', 'unit' => $units[$i] ?? '', 'role' => isset(self::ROLES[$role]) ? $role : 'main'];
        }
        return $rows;
    }

    /**
     * @param      string|null  $audience  keep only plates for this audience ( or for anyone ); none: all
     *
     * @return     array  rows ( id, name, audience, animal, favourite, active, parts ) for the family: favourites first, then by name; parts is the part names in role order
     */
    public static function forFamily(int $family_id, ?string $audience = null): array
    {
        $where = $audience !== null && isset(self::AUDIENCES[$audience]) ? "AND plates.audience IN (:audience, 'any')" : '';
        $params = $where ? ['audience' => $audience] : [];
        $rows = self::query($family_id, "SELECT plates.id, plates.name, plates.audience, plates.animal, plates.favourite, plates.active,
                                                GROUP_CONCAT(ingredients.name ORDER BY FIELD(plate_parts.role, 'main','side','veg','fruit','afters'), ingredients.name SEPARATOR ', ') AS parts
                                         FROM plates
                                         LEFT JOIN plate_parts ON plate_parts.plate_id = plates.id
                                         LEFT JOIN ingredients ON ingredients.id = plate_parts.ingredient_id
                                         WHERE {family:plates} $where
                                         GROUP BY plates.id
                                         ORDER BY plates.favourite DESC, plates.name ASC LIMIT 300", $params)->fetchAll(\PDO::FETCH_ASSOC);
        return $rows;
    }

    /**
     * The parts of one plate, for its form
     *
     * @return     array  rows ( ingredient_id, name, quantity, unit, role )
     */
    public static function parts(int $plate_id): array
    {
        $statement = self::prepare("SELECT ingredients.id AS ingredient_id, ingredients.name, plate_parts.quantity, plate_parts.unit, plate_parts.role
                                    FROM plate_parts
                                    JOIN ingredients ON ingredients.id = plate_parts.ingredient_id
                                    WHERE plate_parts.plate_id = :plate_id
                                    ORDER BY FIELD(plate_parts.role, 'main','side','veg','fruit','afters'), ingredients.name ASC LIMIT 50");
        $statement->bindValue(':plate_id', $plate_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Replace a plate's parts with what the form sent ( see IngredientLines::save )
     *
     * @return     array  error messages, empty when saved
     */
    public static function saveParts(int $plate_id, int $family_id, array $rows): array
    {
        return IngredientLines::save('plate_parts', 'plate_id', $plate_id, $family_id, 'role', 'main', $rows);
    }

    /**
     * The parts of several plates with their amounts, so a plate can be checked against what a person avoids
     *
     * @param      int[]  $plate_ids  plates already known to be this family's ( from forFamily() )
     *
     * @return     array  plate id => [ ingredient id => [ name, quantity, unit, essential ] ]
     */
    public static function linesFor(array $plate_ids): array
    {
        $plate_ids = array_values(array_filter(array_map('intval', $plate_ids)));
        if (!$plate_ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($plate_ids), '?'));
        $statement = self::prepare("SELECT plate_parts.plate_id, ingredients.id AS ingredient_id, ingredients.name, plate_parts.quantity, plate_parts.unit
                                    FROM plate_parts JOIN ingredients ON ingredients.id = plate_parts.ingredient_id
                                    WHERE plate_parts.plate_id IN ($marks) LIMIT 2000");
        $statement->execute($plate_ids);

        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['plate_id']][(int) $row['ingredient_id']] = ['name' => $row['name'], 'quantity' => $row['quantity'], 'unit' => $row['unit'], 'essential' => 0];
        }
        return $out;
    }

    public static function toggleFavourite(int $family_id, int $id): bool
    {
        return (bool) self::query($family_id, "UPDATE plates SET favourite = 1 - favourite WHERE id = :id AND {family}", ['id' => $id]);
    }
}
