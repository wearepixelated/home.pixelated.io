<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/ShoppingController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Ingredient;
use homeadmin\models\planning\Plan;
use homeadmin\models\ShoppingItem;

/**
 * The shopping list: built from the plan for a date range ( scaled by who is eating each meal, staples left off ),
 * plus one-off extras, ticked off in the shop.
 */
class ShoppingController extends HomeController
{
    public function index(): string
    {
        $from = $this->date('from', date('Y-m-d'));
        $to = $this->date('to', date('Y-m-d', strtotime("$from +6 days")));

        return $this->render('shopping/shopping', [
            'items' => ShoppingItem::forFamily($this->family()),
            'from' => $from,
            'to' => $to,
            'aisles' => Ingredient::AISLES,
        ]);
    }

    public function build(): string
    {
        $this->guard();
        $from = $this->date('from', date('Y-m-d'));
        $to = $this->date('to', $from);
        if ($to < $from) {
            return $this->go('/shopping', null, 'The end date is before the start');
        }
        if ($to > date('Y-m-d', strtotime("$from +" . (Plan::MAX_DAYS - 1) . ' days'))) {
            return $this->go('/shopping?from=' . $from, null, 'A list covers at most ' . Plan::MAX_DAYS . ' days');
        }

        $count = Plan::buildShopping($this->family(), $from, $to);
        return $this->go("/shopping?from=$from&to=$to", $count ? "Built a list of $count item" . ($count === 1 ? '' : 's') : 'Nothing to buy for those days');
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
        ShoppingItem::clear($this->family(), $everything);
        return $this->go('/shopping', $everything ? 'Cleared the built list' : 'Cleared what you have ticked');
    }
}
