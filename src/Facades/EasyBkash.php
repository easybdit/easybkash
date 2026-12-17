<?php

namespace EasyBkash\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \EasyBkash\Client default()
 * @method static \EasyBkash\Client forAccount(array|\EasyBkash\Account $account)
 * @method static array createPayment(string|int|float $amount, string $merchantInvoiceNumber, string $callbackUrl, string $payerReference = '1', array $extra = [])
 * @method static array executePayment(string $paymentId)
 * @method static array queryPayment(string $paymentId)
 * @method static array searchTransaction(string $trxId)
 * @method static array refund(string $paymentId, string $trxId, string|int|float $amount, string $reason = 'Refund', string $sku = 'refund')
 */
class EasyBkash extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \EasyBkash\Manager::class;
    }
}
