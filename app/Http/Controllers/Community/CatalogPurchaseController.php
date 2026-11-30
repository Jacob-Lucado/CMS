<?php

namespace App\Http\Controllers\Community;

use App\Actions\ChargeCurrency;
use App\Contracts\Rcon;
use App\Emulator\Contracts\CatalogRepository;
use App\Emulator\Drivers\Plus\PlusCatalogRepository;
use App\Enums\CurrencyTypes;
use App\Exceptions\CurrencyGrantException;
use App\Exceptions\NotEnoughCurrencyException;
use App\Http\Controllers\Controller;
use App\Services\Social\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Buys catalog furni from the website. The price is taken first and given back if the furni cannot be delivered.
 */
class CatalogPurchaseController extends Controller
{
    public function __invoke(Request $request, CatalogRepository $catalog, ChargeCurrency $charge, Rcon $rcon, Notifier $notifier, int $offer): RedirectResponse
    {
        abort_unless($catalog instanceof PlusCatalogRepository, 404);

        $row = $catalog->webOffer($offer);
        abort_if($row === null, 404);

        $amount = (int) $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:' . ($row->bulk_purchase ? PlusCatalogRepository::MAX_WEB_AMOUNT : 1)]])['amount'];
        $user = $this->player($request);
        $name = $row->public_name ?: $row->item_name;
        $pieces = $amount * max(1, (int) $row->amount);

        if (! $this->connected($rcon)) {
            return back()->withErrors(['catalog' => __('The hotel is resting right now. Please try again soon.')]);
        }

        $points = (int) $row->points_type === 5 ? CurrencyTypes::Diamonds : CurrencyTypes::Duckets;

        try {
            $charge->run($user, CurrencyTypes::Credits, (int) $row->cost_credits * $amount,
                fn () => $charge->run($user, $points, (int) $row->cost_points * $amount, function () use ($rcon, $user, $row, $pieces): void {
                    $response = $rcon->sendCommand('deliver_user_furni', [
                        'parameter_0' => $user->id,
                        'parameter_1' => 'web-' . Str::uuid()->toString(),
                        'parameter_2' => (int) $row->furniture_id,
                        'parameter_3' => $pieces,
                    ]);

                    if (! $response->successful()) {
                        throw new RuntimeException("Furni delivery failed: {$response->message}");
                    }
                }));
        } catch (NotEnoughCurrencyException $exception) {
            return back()->withErrors(['catalog' => __('You do not have enough :currency.', ['currency' => strtolower($exception->currency->name)])]);
        } catch (CurrencyGrantException) {
            return back()->withErrors(['catalog' => __('The hotel is resting right now. Please try again soon.')]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['catalog' => __('That could not be delivered, so you were not charged.')]);
        }

        $notifier->send($user, 'purchase', trans_choice('You bought :name. It is in your inventory.|You bought :count :name. They are in your inventory.', $pieces, ['name' => $name, 'count' => $pieces]), route('catalog.index'));

        return back()->with('success', trans_choice('You bought :name. It is in your inventory.|You bought :count :name. They are in your inventory.', $pieces, ['name' => $name, 'count' => $pieces]));
    }

    private function connected(Rcon $rcon): bool
    {
        try {
            return $rcon->isConnected();
        } catch (Throwable) {
            return false;
        }
    }
}
