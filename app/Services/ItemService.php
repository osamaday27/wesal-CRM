<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Item;

class ItemService
{
    public function create(array $data): Item
    {
        return Item::create($this->only($data));
    }

    public function update(Item $item, array $data): Item
    {
        $item->update($this->only($data));

        return $item;
    }

    public function delete(Item $item): void
    {
        if ($item->transactions()->withTrashed()->exists()) {
            throw new BusinessRuleException('لا يمكن حذف بند مستخدم في حركات مالية.');
        }

        $item->delete();
    }

    private function only(array $data): array
    {
        return array_intersect_key($data, array_flip(['name', 'type', 'status']));
    }
}
