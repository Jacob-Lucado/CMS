<?php

namespace App\Emulator\Drivers\Plus;

use App\Emulator\Contracts\CatalogRepository;
use App\Emulator\Data\CatalogOffer;
use App\Emulator\Data\CatalogPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PlusCatalogRepository implements CatalogRepository
{
    public const MAX_WEB_AMOUNT = 10;

    /** Furni these interactions need linked data an item delivered from the website cannot carry. */
    private const LINKED_INTERACTIONS = ['wired_room_linker', 'dimmer', 'trophy', 'teleport', 'gift', 'roombg', 'gld_item', 'gld_gate', 'guild_forum',
        'badge_display', 'badge', 'bot', 'purchasable_clothing', 'pet'];

    /** Website-buyable offers: one furni the hotel can hand over as is, priced in credits, duckets or diamonds, not limited, no club needed. */
    public function webOffer(int $offerId): ?stdClass
    {
        return $this->webOffers([$offerId])->first();
    }

    /**
     * @param  list<int>  $offerIds
     *
     * @return Collection<int, stdClass>
     */
    private function webOffers(array $offerIds): Collection
    {
        if ($offerIds === []) {
            return collect();
        }

        return DB::table('catalog_offers as o')
            ->join('catalog_offer_products as p', 'p.offer_id', '=', 'o.id')
            ->join('furniture as f', 'f.id', '=', 'p.furniture_id')
            ->whereIn('o.id', $offerIds)->where('o.enabled', 1)->where('o.club_level', 0)
            ->where('p.product_type', 'furni')->where('f.allow_gift', 1)->whereIn('f.type', ['s', 'i'])
            ->whereNotIn('f.interaction_type', self::LINKED_INTERACTIONS)
            ->where(fn ($query) => $query->where('o.cost_points', 0)->orWhereIn('o.points_type', [0, 5]))
            ->whereRaw('o.cost_credits + o.cost_points > 0')
            ->whereNotExists(fn ($query) => $query->from('catalog_offer_limited')->whereColumn('catalog_offer_limited.offer_id', 'o.id'))
            ->whereNotExists(fn ($query) => $query->from('catalog_offer_products as other')->whereColumn('other.offer_id', 'o.id')->whereColumn('other.position', '!=', 'p.position'))
            ->whereExists(fn ($query) => $query->from('catalog_page_offers as po')->join('catalog_pages as pg', 'pg.id', '=', 'po.page_id')
                ->whereColumn('po.offer_id', 'o.id')->where('pg.visible', 1)->where('pg.enabled', 1)->whereNull('pg.required_permission')->where('pg.required_club_level', 0))
            ->get(['o.id', 'o.cost_credits', 'o.cost_points', 'o.points_type', 'o.bulk_purchase', 'p.furniture_id', 'p.amount', 'f.public_name', 'f.item_name'])
            ->keyBy('id');
    }

    /**
     * @param  list<int>  $offerIds
     *
     * @return array<int, true>
     */
    private function webBuyable(array $offerIds): array
    {
        return array_fill_keys($this->webOffers($offerIds)->keys()->map(fn ($id) => (int) $id)->all(), true);
    }

    public function pages(): Collection
    {
        return DB::table('catalog_pages')
            ->where('visible', 1)->where('enabled', 1)->whereNull('required_permission')
            ->orderBy('position')->orderBy('caption')
            ->get(['id', 'parent_id', 'caption'])
            ->map(fn (stdClass $row) => new CatalogPage((int) $row->id, $row->parent_id === null ? null : (int) $row->parent_id, (string) $row->caption));
    }

    public function offers(int $pageId): Collection
    {
        $rows = DB::table('catalog_page_offers')
            ->join('catalog_offers', 'catalog_offers.id', '=', 'catalog_page_offers.offer_id')
            ->where('catalog_page_offers.page_id', $pageId)->where('catalog_offers.enabled', 1)
            ->orderBy('catalog_page_offers.position')
            ->get(['catalog_offers.id', 'catalog_offers.localization_key', 'catalog_offers.cost_credits', 'catalog_offers.cost_points', 'catalog_offers.points_type', 'catalog_offers.bulk_purchase']);

        $buyable = $this->webBuyable(array_values($rows->pluck('id')->map(fn ($id): int => (int) $id)->all()));

        $first = DB::table('catalog_offer_products')
            ->leftJoin('furniture', 'furniture.id', '=', 'catalog_offer_products.furniture_id')
            ->whereIn('catalog_offer_products.offer_id', $rows->pluck('id'))
            ->orderBy('catalog_offer_products.position')
            ->get(['catalog_offer_products.offer_id', 'catalog_offer_products.product_type', 'catalog_offer_products.badge_code', 'furniture.public_name', 'furniture.item_name'])
            ->unique('offer_id')->keyBy('offer_id');

        return $rows->map(function (stdClass $row) use ($first, $buyable): CatalogOffer {
            $product = $first->get($row->id);
            $name = $product?->public_name ?: ($product?->badge_code ?: $row->localization_key);

            return new CatalogOffer(
                (int) $row->id,
                (string) $name,
                (int) $row->cost_credits,
                (int) $row->cost_points,
                (int) $row->points_type,
                $product?->item_name ? $product->item_name . '_icon.png' : null,
                isset($buyable[(int) $row->id]),
                $row->bulk_purchase ? self::MAX_WEB_AMOUNT : 1,
            );
        });
    }
}
