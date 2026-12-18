<?php

namespace App\Http\Requests\Admin;

class UpdateWithdrawalChargeRequest extends StoreWithdrawalChargeRequest
{
    /**
     * Editing a charge keeps whatever QR it already has unless a new file is
     * picked, so the upload field is optional here.
     */
    protected function imageRule(): string
    {
        return 'nullable';
    }
}
