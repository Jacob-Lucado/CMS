<?php

namespace App\Actions;

use App\Contracts\Rcon;
use App\Emulator\Contracts\CurrencyRepository;
use App\Emulator\Emulator;
use App\Enums\CurrencyTypes;
use App\Exceptions\CurrencyGrantException;
use App\Exceptions\NotEnoughCurrencyException;
use App\Models\User;
use Closure;
use Throwable;

/**
 * Takes currency for something bought on the website. A player in game holds their balance in the emulator's
 * memory and saves it on logout, so on PlusEMU the charge goes through the emulator, which refuses a short balance.
 */
class ChargeCurrency
{
    public function __construct(
        private readonly Rcon $rcon,
        private readonly CurrencyRepository $currencies,
        private readonly SendCurrency $send,
    ) {}

    /**
     * Charges, then runs the purchase. If the purchase fails the charge is given back.
     *
     * @template T
     *
     * @param  Closure(): T  $purchase
     *
     * @throws NotEnoughCurrencyException
     * @throws CurrencyGrantException
     *
     * @return T
     */
    public function run(User $user, CurrencyTypes $currency, int $amount, Closure $purchase): mixed
    {
        $this->take($user, $currency, $amount);

        try {
            return $purchase();
        } catch (Throwable $exception) {
            $this->giveBack($user, $currency, $amount);

            throw $exception;
        }
    }

    /** @throws NotEnoughCurrencyException */
    public function take(User $user, CurrencyTypes $currency, int $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        if (Emulator::driver() === 'plus' && $this->rcon->isConnected()) {
            $response = $this->rcon->sendCommand('take_user_currency', [
                'parameter_0' => $user->id,
                'parameter_1' => match ($currency) {
                    CurrencyTypes::Credits => 'credits',
                    CurrencyTypes::Duckets => 'duckets',
                    CurrencyTypes::Diamonds => 'diamonds',
                    CurrencyTypes::Points => 'gotw',
                },
                'parameter_2' => $amount,
            ]);

            if (! $response->successful()) {
                throw new NotEnoughCurrencyException($currency, $amount);
            }

            return;
        }

        // Without the emulator a balance held in game would be overwritten on logout.
        if (Emulator::driver() === 'plus' && $user->online) {
            throw new CurrencyGrantException("Cannot charge online player {$user->id} without a connected RCON.");
        }

        if (! $this->currencies->deduct($user, $currency, $amount)) {
            throw new NotEnoughCurrencyException($currency, $amount);
        }
    }

    public function giveBack(User $user, CurrencyTypes $currency, int $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        try {
            $this->send->execute($user, $currency, $amount);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
