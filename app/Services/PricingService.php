<?php

namespace App\Services;

class PricingService
{
    /**
     * @return array{operator_cost:int,brokerage_amount:int,service_fee:int,additional_services:int,subtotal:int,tax_amount:int,total_amount:int}
     */
    public function calculate(int $operatorCost, string $brokerageMethod, int $brokerageValue, int $serviceFee = 0, int $additionalServices = 0, int $taxBasisPoints = 0): array
    {
        $brokerage = $brokerageMethod === 'percentage'
            ? (int) round($operatorCost * $brokerageValue / 10000)
            : $brokerageValue;
        $subtotal = $operatorCost + $brokerage + $serviceFee + $additionalServices;
        $tax = (int) round($subtotal * $taxBasisPoints / 10000);

        return ['operator_cost' => $operatorCost, 'brokerage_amount' => $brokerage, 'service_fee' => $serviceFee, 'additional_services' => $additionalServices, 'subtotal' => $subtotal, 'tax_amount' => $tax, 'total_amount' => $subtotal + $tax];
    }
}
