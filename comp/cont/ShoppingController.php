<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 02:45:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/ShoppingController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Ui;
use homeadmin\models\Family;
use homeadmin\models\Ingredient;
use homeadmin\models\MealPlan;
use homeadmin\models\planning\Plan;
use homeadmin\models\Shop;
use homeadmin\models\ShoppingItem;

/**
 * The shopping list for one shop: built from the plan for a stated number of days ( scaled by who is eating each meal,
 * staples left off, meals already eaten ignored ), plus one-off extras, ticked off in the shop, then finished.
 */
class ShoppingController extends HomeController
{
    /** Quick lengths offered when building: weeks, counted from today */
    public const WEEKS = [1, 2, 3, 4];

    public function index(): string
    {
        $shop = Shop::current($this->family());
        $last = Shop::lastFinished($this->family());

        // how many meals the list was built from: the planned ones in its days that have not been eaten
        $meals = 0;
        if ($shop->date_from) {
            $times = Family::current()->mealTimes();
            $now = new \DateTimeImmutable('now');
            foreach (MealPlan::between($this->family(), $shop->date_from, $shop->date_to) as $row) {
                $meals += (!empty($row['recipe_id']) && !$times->isPast($row['plan_date'], $row['slot'], $now)) ? 1 : 0;
            }
        }

        return $this->render('shopping/shopping', [
            'shop' => $shop,
            'last' => $last,
            'meals' => $meals,
            'stale' => $shop->isStale(),
            'items' => ShoppingItem::forShop($this->family(), (int) $shop->id),
            'weeks' => self::WEEKS,
            'aisles' => Ingredient::AISLES,
        ]);
    }

    /**
     * Build the list: for a number of weeks from today, or for exact dates
     */
    public function build(): string
    {
        $this->guard();
        $today = date('Y-m-d');

        $from = $this->date('from');
        $to = $this->date('to');
        if (!$from || !$to) {
            $weeks = max(1, min(4, $this->int('weeks') ?: 1));
            [$from, $to] = [$today, date('Y-m-d', strtotime("$today +" . (7 * $weeks - 1) . ' days'))];
        }
        if ($to < $from) {
            return $this->go('/shopping', null, 'The end date is before the start');
        }
        if ($to > date('Y-m-d', strtotime("$from +" . (Plan::MAX_DAYS - 1) . ' days'))) {
            return $this->go('/shopping', null, 'A shop covers at most ' . Plan::MAX_DAYS . ' days');
        }

        $shop = Shop::current($this->family());
        [$count, $meals, $signature] = Plan::buildShopping($this->family(), (int) $shop->id, $from, $to, Family::current()->mealTimes(), new \DateTimeImmutable('now'));
        $shop->setRange($from, $to, $signature);

        $where = $shop->rangeLabel();
        return $this->go('/shopping', $count
            ? "Built the list for $where: $count " . ($count === 1 ? 'thing' : 'things') . " from $meals " . ($meals === 1 ? 'meal' : 'meals') . '.'
            : "Nothing to buy for $where. Plan some meals first, or those days have been eaten.");
    }

    /**
     * Close this shop. Ticked is done; what was not ticked carries over to the next shop.
     */
    public function finish(): string
    {
        $this->guard();
        $shop = Shop::current($this->family());
        $label = $shop->rangeLabel();
        // what was bought for is locked, so a roll cannot change meals that already have food in the house
        $locked = ($shop->date_from && $shop->date_to) ? MealPlan::lockRange($this->family(), $shop->date_from, $shop->date_to) : 0;
        $carried = $shop->finish();
        return $this->go('/shopping', 'Shop finished' . ($label ? " ($label)" : '') . '. ' . ($carried ? "$carried " . ($carried === 1 ? 'thing' : 'things') . ' you did not get carried over to the next one.' : 'Nothing left over.')
            . ($locked ? " Locked the $locked planned " . ($locked === 1 ? 'meal' : 'meals') . ' you bought for, so a roll leaves them alone. Unlock a day on the planner to change it.' : ''));
    }

    public function add(): string
    {
        $this->guard();
        $name = $this->text('name', 100);
        if ($name === '') {
            return $this->go('/shopping', null, 'Say what to add');
        }

        $item = new ShoppingItem();
        $item->family_id = $this->family();
        $item->shop_id = (int) Shop::current($this->family())->id;
        $item->name = $name;
        $item->quantity = (string) max(0, (float) $this->text('quantity', 10));
        $item->unit = $this->text('unit', 12);
        $item->aisle = in_array($this->text('aisle', 40), Ingredient::AISLES, true) ? $this->text('aisle', 40) : 'Other';
        $item->create();
        return $this->go('/shopping', 'Added ' . $name);
    }

    public function tick(): string
    {
        $this->guard();
        ShoppingItem::toggleTick($this->family(), $this->int('id'));
        return $this->go('/shopping');
    }

    /**
     * "I already have this" for this shop ( or put it back to buy )
     */
    public function have(): string
    {
        $this->guard();
        ShoppingItem::toggleHave($this->family(), $this->int('id'));
        return $this->go('/shopping');
    }

    /**
     * "I always have this" ( salt, oil ): the ingredient becomes a staple, so no list ever includes it again, and it leaves this one
     */
    public function staple(): string
    {
        $this->guard();
        $item = $this->owned(ShoppingItem::class, $this->int('id'));
        if (!$item || !$item->ingredient_id) {
            return $this->missing('/shopping', 'item');
        }

        Ingredient::setStaple($this->family(), (int) $item->ingredient_id, true);
        ShoppingItem::remove($this->family(), (int) $item->id);
        return $this->go('/shopping', $item->name . ' is now something you always have, so it will not be on any list. Change that on the Ingredients page.');
    }

    public function remove(): string
    {
        $this->guard();
        ShoppingItem::remove($this->family(), $this->int('id'));
        return $this->go('/shopping');
    }

    public function clear(): string
    {
        $this->guard();
        $everything = $this->text('what', 5) === 'all';
        ShoppingItem::clear($this->family(), (int) Shop::current($this->family())->id, $everything);
        return $this->go('/shopping', $everything ? 'Cleared the list built from the plan' : 'Cleared what you have ticked');
    }
}
