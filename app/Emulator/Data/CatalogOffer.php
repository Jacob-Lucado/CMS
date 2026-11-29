<?php

namespace App\Emulator\Data;

/**
 * One thing for sale on a catalog page, with its prices and icon. Buyable offers can be bought on the website.
 */
final readonly class CatalogOffer
{
    public function __construct(
        public int $id,
        public string $name,
        public int $cost_credits,
        public int $cost_points,
        public int $points_type,
        public ?string $icon,
        public bool $buyable = false,
        public int $maxAmount = 1,
    ) {}
}
