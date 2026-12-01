<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Date:    2026-12-01 19:40:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/RecipePhotosController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Recipe;
use homeadmin\models\RecipeImage;
use homeadmin\models\RecipePhoto;

/**
 * A recipe's photos: add one ( a file or a link ), take one off, make one the main photo, move one earlier or later.
 * Every action sends the person back to the Photos part of the recipe's edit page.
 */
class RecipePhotosController extends HomeController
{
    public function add(): string
    {
        $this->guard();
        $recipe = $this->owned(Recipe::class, $this->int('id'));
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }
        $back = $this->back($recipe);

        $url = $this->text('photo_url', 500);
        $credit = $this->text('credit', 300);
        if ($url !== '' && $credit === '') {
            return $this->go($back, null, 'Say who took the photo, it is shown under it.');
        }
        if (!RecipeImage::hasRoom($this->family(), (int) $recipe->id)) {
            return $this->go($back, null, 'A recipe can have ' . RecipeImage::MAX . ' photos. Remove one first.');
        }

        try {
            $file = RecipePhoto::fromRequest((int) $recipe->id, $_FILES['photo'] ?? null, $url);
            if ($file === null) {
                return $this->go($back, null, 'Choose a picture, or paste a link to one.');
            }
            RecipeImage::add($this->family(), (int) $recipe->id, $file, $credit !== '' ? $credit : 'Our own photo', $this->text('source', 300) ?: ($url ?: null));
        } catch (\RuntimeException $e) {
            return $this->go($back, null, $e->getMessage());
        }
        return $this->go($back, 'Photo added');
    }

    public function remove(): string
    {
        $this->guard();
        $recipe = $this->owned(Recipe::class, $this->int('id'));
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }
        RecipePhoto::delete(RecipeImage::remove($this->family(), (int) $recipe->id, $this->int('photo')));
        return $this->go($this->back($recipe), 'Photo removed');
    }

    /**
     * Make a photo the main one, or move it one place earlier or later ( the "to" field: main, up or down )
     */
    public function move(): string
    {
        $this->guard();
        $recipe = $this->owned(Recipe::class, $this->int('id'));
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }
        RecipeImage::move($this->family(), (int) $recipe->id, $this->int('photo'), $this->text('to', 4));
        return $this->go($this->back($recipe));
    }

    private function back(Recipe $recipe): string
    {
        return '/recipe/edit?id=' . (int) $recipe->id . '#photos';
    }
}
