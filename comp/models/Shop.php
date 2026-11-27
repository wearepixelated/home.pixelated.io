<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 02:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Shop.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\DbModel;

/**
 * One shop: the list you are using and the days it covers. One is open at a time. Finishing it closes it, carries what
 * was not bought to a new open one, and keeps the finished one as history.
 */
class Shop extends DbModel
{
    public int $id = 0;
    public int $family_id = 0;
    public ?string $date_from = null;
    public ?string $date_to = null;
    public string $status = 'open';
    public ?string $plan_hash = null;
    public mixed $created = null;
    public ?string $completed = null;

    public static function tableName(): string
    {
        return 'shops';
    }

    public function attributes(): array
    {
        return ['family_id', 'date_from', 'date_to', 'status', 'plan_hash'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * The family's open shop, made if there is none yet
     */
    public static function current(int $family_id): self
    {
        $shop = self::get(['family_id' => $family_id, 'status' => 'open']);
        if ($shop) {
            return $shop;
        }
        $shop = new self();
        $shop->family_id = $family_id;
        $shop->id = $shop->create();
        return $shop;
    }

    /**
     * Say which days this shop covers
     */
    public function setRange(string $from, string $to, ?string $plan_hash = null): void
    {
        $statement = self::prepare("UPDATE shops SET date_from = :date_from, date_to = :date_to, plan_hash = :plan_hash WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':plan_hash', $plan_hash);
        $statement->bindValue(':date_from', $from);
        $statement->bindValue(':date_to', $to);
        $statement->bindValue(':id', $this->id);
        $statement->bindValue(':family_id', $this->family_id);
        $statement->execute();
        $this->date_from = $from;
        $this->date_to = $to;
        $this->plan_hash = $plan_hash;
    }

    /**
     * Has the plan changed since this list was built ( a meal swapped, rolled again, someone taken off a meal ).
     * A list with no days chosen, or built before this was tracked, is never reported as out of date.
     */
    public function isStale(): bool
    {
        return $this->date_from && $this->date_to && $this->plan_hash
            && $this->plan_hash !== \homeadmin\models\planning\Plan::signature((int) $this->family_id, $this->date_from, $this->date_to);
    }

    /**
     * Close this shop. What was not ticked moves to a new open shop so nothing is forgotten.
     *
     * @return     int  how many things were carried over
     */
    public function finish(): int
    {
        return (int) Application::$app->db->transaction(function () {
            $close = self::prepare("UPDATE shops SET status = 'done', completed = NOW() WHERE id = :id AND family_id = :family_id AND status = 'open'");
            $close->bindValue(':id', $this->id);
            $close->bindValue(':family_id', $this->family_id);
            $close->execute();

            $next = new self();
            $next->family_id = $this->family_id;
            $next_id = $next->create();

            $carry = self::prepare("UPDATE shopping_items SET shop_id = :next WHERE shop_id = :id AND family_id = :family_id AND ticked = 0 AND have = 0");
            $carry->bindValue(':next', $next_id);
            $carry->bindValue(':id', $this->id);
            $carry->bindValue(':family_id', $this->family_id);
            $carry->execute();
            return $carry->rowCount();
        });
    }

    /**
     * The shop finished most recently, for "last shop" on the page
     */
    public static function lastFinished(int $family_id): ?self
    {
        $statement = self::prepare("SELECT * FROM shops WHERE family_id = :family_id AND status = 'done' ORDER BY completed DESC, id DESC LIMIT 1");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchObject(self::class) ?: null;
    }

    /**
     * "Sat 28 Nov to Sun 6 Dec", or null when no days were chosen
     */
    public function rangeLabel(): ?string
    {
        if (!$this->date_from || !$this->date_to) {
            return null;
        }
        return $this->date_from === $this->date_to
            ? date('D j M', strtotime($this->date_from))
            : date('D j M', strtotime($this->date_from)) . ' to ' . date('D j M', strtotime($this->date_to));
    }

    /**
     * How many days the shop covers ( 0 when none chosen )
     */
    public function days(): int
    {
        return ($this->date_from && $this->date_to) ? (int) ((strtotime($this->date_to) - strtotime($this->date_from)) / 86400) + 1 : 0;
    }
}
