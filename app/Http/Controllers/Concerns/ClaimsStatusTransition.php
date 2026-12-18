<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\StaleActionException;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

trait ClaimsStatusTransition
{
    /**
     * Move a request out of the status it is expected to be in, and refuse if
     * something already moved it.
     *
     * The affected-row count is the whole point: the read and the write are one
     * statement, so two admins hitting Approve at the same moment cannot both
     * pass the check. Only the one whose UPDATE matched a pending row proceeds
     * to touch the wallet; the other gets a 409.
     *
     * Call inside a transaction so the money and the status commit together.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  BackedEnum|list<BackedEnum>  $from
     * @param  array<string, mixed>  $attributes
     */
    protected function claim(Builder $query, BackedEnum|array $from, array $attributes, string $message): void
    {
        $claimed = $query->whereIn('status', Arr::wrap($from))->update($attributes);

        if ($claimed === 0) {
            throw new StaleActionException($message);
        }
    }
}
