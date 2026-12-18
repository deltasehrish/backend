<?php

namespace App\Observers;

use App\Models\User;
use App\Services\WalletService;

class UserObserver
{
    public function __construct(protected WalletService $wallets) {}

    /**
     * Give every new account a wallet, so the API never has to answer "what
     * balance?" with a null. Seeders that mute model events, and accounts that
     * predate the wallet tables, are covered by User::ensureWallet() instead.
     */
    public function created(User $user): void
    {
        $this->wallets->for($user);
    }
}
