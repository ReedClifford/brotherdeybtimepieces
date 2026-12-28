<?php

namespace App;

use Illuminate\Http\Request;

class Downpayment
{
    public static function requirement(Request $request, int $price): array
    {
        $percent = $request->validate(['dp_percent' => 'required|numeric|decimal:0,2|min:0.01|max:100'])['dp_percent'];
        // Store the agreed amount in whole pesos, consistent with order prices.
        $basisPoints = (int) round((float) $percent * 100);
        $amount = intdiv($price * $basisPoints + 5000, 10000);
        abort_if($amount < 1, 422, 'The required downpayment must be at least one peso.');

        return ['dp_percent' => $percent, 'dp_required' => $amount];
    }
}
