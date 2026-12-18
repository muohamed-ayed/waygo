<?php
/** What every payment gateway has to provide: a name and the step that advances a transaction. */

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /** The name of the gateway. */
    public function name(): string;

    /** Moves a transaction one step forward. */
    public function advance(PaymentTransaction $tx, Request $request): array;
}
