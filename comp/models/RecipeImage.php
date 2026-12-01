<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Date:    2026-12-01 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/RecipeImage.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\FamilyModel;

/**
 * Which photos a recipe has, and in what order. Position 1 is the main one, and it is also copied onto the recipe row
 * ( recipes.image, image_credit, image_source ) so a list of recipes needs no join: every change here ends in syncCover().
 * The files themselves are RecipePhoto's.
 */
class RecipeImage extends FamilyModel
{
    public const MAX = 12;

    public int $id = 0;
    public int $family_id = 0;
    public int $recipe_id = 0;
    public string $file = '';
    public string $credit = '';
    public ?string $source = null;
    public int $position = 1;

    public static function tableName(): string
    {
        return 'recipe_images';
    }

    public function attributes(): array
    {
        return ['family_id', 'recipe_id', 'file', 'credit', 'source', 'position'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * @return     array  rows ( id, file, credit, source, position ) of one recipe, the main photo first
     */
    public static function forRecipe(int $family_id, int $recipe_id): array
    {
        return self::query($family_id, "SELECT id, file, credit, source, position FROM recipe_images
                                        WHERE {family} AND recipe_id = :recipe_id ORDER BY position ASC, id ASC LIMIT " . self::MAX,
                           ['recipe_id' => $recipe_id])->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Is there room for another photo on this recipe
     */
    public static function hasRoom(int $family_id, int $recipe_id): bool
    {
        return count(self::forRecipe($family_id, $recipe_id)) < self::MAX;
    }

    /**
     * Add a photo at the end ( it becomes the main one when it is the first )
     *
     * @throws     \RuntimeException  when the recipe is full, or already has this file
     */
    public static function add(int $family_id, int $recipe_id, string $file, string $credit, ?string $source): void
    {
        $rows = self::forRecipe($family_id, $recipe_id);
        if (count($rows) >= self::MAX) {
            throw new \RuntimeException('A recipe can have ' . self::MAX . ' photos. Remove one first.');
        }
        if (in_array($file, array_column($rows, 'file'), true)) {
            throw new \RuntimeException('That photo is already on this recipe.');
        }

        $image = new self();
        $image->family_id = $family_id;
        $image->recipe_id = $recipe_id;
        $image->file = $file;
        $image->credit = mb_substr($credit, 0, 300);
        $image->source = $source !== null ? mb_substr($source, 0, 300) : null;
        $image->position = count($rows) + 1;
        $image->create();
        self::syncCover($family_id, $recipe_id);
    }

    /**
     * Move a photo: to the front ( main ), or one place earlier or later
     *
     * @param      string  $to  main, up or down
     */
    public static function move(int $family_id, int $recipe_id, int $id, string $to): void
    {
        $ids = array_map('intval', array_column(self::forRecipe($family_id, $recipe_id), 'id'));
        $at = array_search($id, $ids, true);
        if ($at === false) {
            return;
        }
        array_splice($ids, $at, 1);
        $new = match ($to) {
            'main' => 0,
            'up' => max(0, $at - 1),
            'down' => min(count($ids), $at + 1),
            default => $at,
        };
        array_splice($ids, $new, 0, [$id]);
        self::number($family_id, $recipe_id, $ids);
    }

    /**
     * Take a photo off a recipe
     *
     * @return     string|null  the file to delete from disk, or null when another row still uses it
     */
    public static function remove(int $family_id, int $recipe_id, int $id): ?string
    {
        $rows = self::forRecipe($family_id, $recipe_id);
        $gone = array_values(array_filter($rows, fn($r) => (int) $r['id'] === $id))[0] ?? null;
        if (!$gone) {
            return null;
        }
        self::query($family_id, "DELETE FROM recipe_images WHERE id = :id AND recipe_id = :recipe_id AND {family}", ['id' => $id, 'recipe_id' => $recipe_id]);
        self::number($family_id, $recipe_id, array_map('intval', array_diff(array_column($rows, 'id'), [$id])));

        $still = self::query($family_id, "SELECT COUNT(*) FROM recipe_images WHERE {family} AND file = :file", ['file' => $gone['file']])->fetch(\PDO::FETCH_COLUMN);
        return $still ? null : $gone['file'];
    }

    /**
     * Give the photos positions 1, 2, 3 ... in the order of these ids, then refresh the copy on the recipe
     *
     * @param      int[]  $ids  the recipe's photo ids, in the order wanted
     */
    private static function number(int $family_id, int $recipe_id, array $ids): void
    {
        Application::$app->db->transaction(function () use ($family_id, $recipe_id, $ids) {
            foreach (array_values($ids) as $n => $id) {
                self::query($family_id, "UPDATE recipe_images SET position = :position WHERE id = :id AND recipe_id = :recipe_id AND {family}",
                            ['position' => $n + 1, 'id' => $id, 'recipe_id' => $recipe_id]);
            }
        });
        self::syncCover($family_id, $recipe_id);
    }

    /**
     * Copy the main photo onto the recipe ( or clear it when there are none ). Also: recipes.image, image_credit, image_source.
     */
    private static function syncCover(int $family_id, int $recipe_id): void
    {
        self::query($family_id, "UPDATE recipes
                                 LEFT JOIN recipe_images ON recipe_images.id = (SELECT id FROM recipe_images WHERE recipe_id = recipes.id ORDER BY position ASC, id ASC LIMIT 1)
                                 SET recipes.image = recipe_images.file, recipes.image_credit = recipe_images.credit, recipes.image_source = recipe_images.source
                                 WHERE recipes.id = :recipe_id AND {family:recipes}", ['recipe_id' => $recipe_id]);
    }
}
