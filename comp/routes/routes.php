<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/routes/routes.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\comp\routes;

use homeadmin\cont\AbsencesController;
use homeadmin\cont\DashboardController;
use homeadmin\cont\FourofourController;
use homeadmin\cont\IngredientsController;
use homeadmin\cont\PeopleController;
use homeadmin\cont\PlannerController;
use homeadmin\cont\PlatesController;
use homeadmin\cont\ProfileController;
use homeadmin\cont\RecipePhotosController;
use homeadmin\cont\RecipesController;
use homeadmin\cont\ShoppingController;
use homeadmin\cont\SiteController;
use homeadmin\cont\users\UsersController;

// Site
$app->router->get('/', [DashboardController::class, 'index']);
$app->router->get('/login', [SiteController::class, 'login']);
$app->router->post('/login', [SiteController::class, 'login']);
$app->router->get('/logout', [SiteController::class, 'logout']);
$app->router->get('/fourofour', [FourofourController::class, 'index']);

// Planner
$app->router->get('/planner', [PlannerController::class, 'index']);
$app->router->get('/planner/change', [PlannerController::class, 'change']);
$app->router->post('/planner/needs', [PlannerController::class, 'needsAction']);
$app->router->post('/planner/roll', [PlannerController::class, 'roll']);
$app->router->post('/planner/reroll', [PlannerController::class, 'reroll']);
$app->router->get('/planner/plate', [PlannerController::class, 'plate']);
$app->router->post('/planner/plate', [PlannerController::class, 'plateSet']);
$app->router->post('/planner/plate/reroll', [PlannerController::class, 'plateReroll']);
$app->router->post('/planner/set', [PlannerController::class, 'set']);
$app->router->post('/planner/lock', [PlannerController::class, 'lock']);
$app->router->post('/planner/clear', [PlannerController::class, 'clear']);
$app->router->post('/planner/undo', [PlannerController::class, 'undo']);

// Recipes and ingredients
$app->router->get('/recipes', [RecipesController::class, 'index']);
$app->router->get('/recipe', [RecipesController::class, 'show']);
$app->router->get('/recipe/edit', [RecipesController::class, 'edit']);
$app->router->get('/recipe/plan', [RecipesController::class, 'plan']);
$app->router->post('/recipe', [RecipesController::class, 'save']);
$app->router->post('/recipe/favourite', [RecipesController::class, 'favourite']);
$app->router->post('/recipe/delete', [RecipesController::class, 'delete']);
$app->router->get('/plates', [PlatesController::class, 'index']);
$app->router->get('/plate/edit', [PlatesController::class, 'edit']);
$app->router->post('/plate', [PlatesController::class, 'save']);
$app->router->post('/plate/favourite', [PlatesController::class, 'favourite']);
$app->router->post('/plate/delete', [PlatesController::class, 'delete']);
$app->router->post('/recipe/photo', [RecipePhotosController::class, 'add']);
$app->router->post('/recipe/photo/remove', [RecipePhotosController::class, 'remove']);
$app->router->post('/recipe/photo/move', [RecipePhotosController::class, 'move']);
$app->router->get('/ingredients', [IngredientsController::class, 'index']);
$app->router->post('/ingredients', [IngredientsController::class, 'save']);
$app->router->get('/ingredients/diet', [IngredientsController::class, 'diet']);
$app->router->post('/ingredients/diet', [IngredientsController::class, 'saveDiet']);

// Shopping
$app->router->get('/shopping', [ShoppingController::class, 'index']);
$app->router->post('/shopping/build', [ShoppingController::class, 'build']);
$app->router->post('/shopping/finish', [ShoppingController::class, 'finish']);
$app->router->post('/shopping/add', [ShoppingController::class, 'add']);
$app->router->post('/shopping/tick', [ShoppingController::class, 'tick']);
$app->router->post('/shopping/have', [ShoppingController::class, 'have']);
$app->router->post('/shopping/staple', [ShoppingController::class, 'staple']);
$app->router->post('/shopping/remove', [ShoppingController::class, 'remove']);
$app->router->post('/shopping/clear', [ShoppingController::class, 'clear']);

// Away ( fasts, trips )
$app->router->get('/absences', [AbsencesController::class, 'index']);
$app->router->post('/absence', [AbsencesController::class, 'create']);
$app->router->post('/absence/toggle', [AbsencesController::class, 'toggle']);
$app->router->post('/absence/delete', [AbsencesController::class, 'delete']);

// Admin: the family and its people, and the logins
$app->router->get('/people', [PeopleController::class, 'index']);
$app->router->post('/people/family', [PeopleController::class, 'saveFamily']);
$app->router->post('/person', [PeopleController::class, 'save']);
$app->router->get('/person', [PeopleController::class, 'person']);
$app->router->post('/person/diet', [PeopleController::class, 'diet']);
$app->router->post('/person/ingredient', [PeopleController::class, 'ingredient']);
$app->router->post('/person/group', [PeopleController::class, 'group']);
$app->router->post('/person/delete', [PeopleController::class, 'delete']);
$app->router->get('/users', [UsersController::class, 'index']);
$app->router->get('/user', [UsersController::class, 'get']);
$app->router->get('/user/create', [UsersController::class, 'getCreate']);
$app->router->post('/user', [UsersController::class, 'update']);
$app->router->post('/user/create', [UsersController::class, 'create']);
$app->router->post('/user/password', [UsersController::class, 'password']);
$app->router->post('/user/delete', [UsersController::class, 'delete']);

// You
$app->router->get('/profile', [ProfileController::class, 'index']);
$app->router->post('/profile/password', [ProfileController::class, 'password']);
