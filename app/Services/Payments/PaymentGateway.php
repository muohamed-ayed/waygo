<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    public function advance(PaymentTransaction $tx, Request $request): array;
}
