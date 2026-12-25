<?php

namespace App\Support;

use DateTimeImmutable;

class TokenExpiry
{
    /**
     * Срок жетонов одного клиента так, как если бы продление работало с самого начала.
     *
     * @param  array<int, string>  $createdAt  [token_id => дата начисления], все жетоны клиента
     * @return array<int, string>              [token_id => дата сгорания]
     */
    public static function recalculate(array $createdAt, int $days): array
    {
        asort($createdAt);
        $expires = [];

        foreach ($createdAt as $id => $created) {
            $newExpiry = (new DateTimeImmutable($created))
                ->modify("+{$days} days")
                ->format('Y-m-d H:i:s');

            // Продлеваются только жетоны, не сгоревшие на момент этого начисления
            foreach ($expires as $oldId => $oldExpiry) {
                if ($oldExpiry > $created) {
                    $expires[$oldId] = $newExpiry;
                }
            }

            $expires[$id] = $newExpiry;
        }

        return $expires;
    }
}
