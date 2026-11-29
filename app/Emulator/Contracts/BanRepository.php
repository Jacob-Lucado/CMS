<?php

namespace App\Emulator\Contracts;

use App\Emulator\Data\BanInfo;
use App\Models\User;

/**
 * Answers whether a visitor or account is banned on the emulator database.
 * Arcturus stores bans in one typed table; Ada separates player and IP bans.
 */
interface BanRepository
{
    public function activeIpBan(string $ip): ?BanInfo;

    public function activeAccountBan(User $user): ?BanInfo;

    /** Ends the account's active bans, and the address's when one is given. Returns how many were lifted. */
    public function lift(User $user, ?string $ip = null): int;
}
