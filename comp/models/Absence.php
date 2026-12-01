<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Absence.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;

/**
 * Someone not eating for a while: a fast, a trip. A date range and the meals missed.
 */
class Absence extends FamilyModel
{
    public const SLOTS = ['both' => 'Lunch and dinner', 'lunch' => 'Lunch only', 'dinner' => 'Dinner only'];

    public int $id = 0;
    public int $person_id = 0;
    public string $start_date = '';
    public string $end_date = '';
    public string $slot = 'both';
    public string $note = '';

    public static function tableName(): string
    {
        return 'absences';
    }

    public function attributes(): array
    {
        return ['person_id', 'start_date', 'end_date', 'slot', 'note'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['person_id' => 'Who', 'start_date' => 'From', 'end_date' => 'To', 'slot' => 'Meals', 'note' => 'Note'];
    }

    public function rules()
    {
        return [
            'person_id' => [self::RULE_REQUIRED],
            'start_date' => [self::RULE_REQUIRED],
            'end_date' => [self::RULE_REQUIRED],
            'note' => [[self::RULE_MAX, 'max' => 120]],
        ];
    }

    /**
     * Valid dates, end not before start, a known slot
     */
    public function check(): bool
    {
        $valid = fn(string $d) => \DateTime::createFromFormat('Y-m-d', $d) !== false && \DateTime::createFromFormat('Y-m-d', $d)->format('Y-m-d') === $d;
        if (!$valid($this->start_date) || !$valid($this->end_date)) {
            $this->addError('start_date', 'Use real dates');
        } elseif ($this->end_date < $this->start_date) {
            $this->addError('end_date', 'The end cannot be before the start');
        }
        if (!isset(self::SLOTS[$this->slot])) {
            $this->addError('slot', 'Pick which meals');
        }
        return empty($this->errors);
    }

    /**
     * Absences that touch a date window, for people of this family. Used by the planner and the shopping list.
     *
     * @return     array  rows ( id, person_id, start_date, end_date, slot, note )
     */
    public static function overlapping(int $family_id, string $from, string $to): array
    {
        // an absence has no family of its own: it is the family of its person
        $statement = self::query($family_id, "SELECT absences.id, absences.person_id, absences.start_date, absences.end_date, absences.slot, absences.note
                                    FROM absences
                                    JOIN people ON people.id = absences.person_id
                                    WHERE {family:people} AND absences.end_date >= :from_date AND absences.start_date <= :to_date
                                    ORDER BY absences.start_date ASC LIMIT 500", ['from_date' => $from, 'to_date' => $to]);
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Switch one meal of one person between here and away ( see Away for the ranges it splits and adds )
     */
    public static function toggleMeal(int $family_id, int $person_id, string $date, string $slot): void
    {
        $rows = array_values(array_filter(self::overlapping($family_id, $date, $date), fn($a) => (int) $a['person_id'] === $person_id));
        $change = \homeadmin\models\planning\Away::toggle($rows, $date, $slot);

        foreach ($change['delete'] as $id) {
            self::remove($family_id, (int) $id);
        }
        foreach ($change['insert'] as $row) {
            $statement = self::prepare("INSERT INTO absences (person_id, start_date, end_date, slot, note) VALUES (:person_id, :start_date, :end_date, :slot, :note)");
            $statement->bindValue(':person_id', $person_id);
            foreach ($row as $key => $value) {
                $statement->bindValue(':' . $key, $value);
            }
            $statement->execute();
        }
    }

    /**
     * Delete one absence, only if it is one of this family's people's
     */
    public static function remove(int $family_id, int $id): void
    {
        self::query($family_id, "DELETE absences FROM absences JOIN people ON people.id = absences.person_id WHERE absences.id = :id AND {family:people}", ['id' => $id]);
    }

    /**
     * Ones that have not finished yet, soonest first, with the person's name and colour
     *
     * @return     array  rows
     */
    public static function upcoming(int $family_id): array
    {
        $statement = self::query($family_id, "SELECT absences.id, absences.person_id, absences.start_date, absences.end_date, absences.slot, absences.note,
                                           people.name AS person_name, people.hue, people.photo
                                    FROM absences
                                    JOIN people ON people.id = absences.person_id
                                    WHERE {family:people} AND absences.end_date >= CURDATE()
                                    ORDER BY absences.start_date ASC LIMIT 100");
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Each person's absence that includes today or comes next, for a summary line
     *
     * @return     array  person id => [ start_date, end_date ]
     */
    public static function awayNow(int $family_id): array
    {
        $out = [];
        foreach (self::upcoming($family_id) as $row) {
            $out[(int) $row['person_id']] ??= ['start_date' => $row['start_date'], 'end_date' => $row['end_date']];
        }
        return $out;
    }
}
