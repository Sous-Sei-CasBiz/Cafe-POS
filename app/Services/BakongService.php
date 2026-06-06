<?php

namespace App\Services;

use KHQR\BakongKHQR;
use KHQR\Helpers\KHQRData;
use KHQR\Models\IndividualInfo;
use RuntimeException;

class BakongService
{
    public function generateKhqrPayload(int $orderId, string $currency, float $amount, string $reference): array
    {
        $accountId = (string) config('services.bakong.account_id');
        $merchantName = (string) config('services.bakong.merchant_name');
        $merchantCity = (string) config('services.bakong.merchant_city');

        if ($accountId === '' || $merchantName === '' || $merchantCity === '') {
            throw new RuntimeException('Bakong merchant configuration is incomplete.');
        }

        $merchant = new IndividualInfo(
            bakongAccountID: $accountId,
            merchantName: $merchantName,
            merchantCity: $merchantCity,
            currency: strtoupper($currency) === 'USD' ? KHQRData::CURRENCY_USD : KHQRData::CURRENCY_KHR,
            amount: $amount,
            billNumber: $reference,
            storeLabel: 'Cafe POS',
            terminalLabel: 'POS-1',
            purposeOfTransaction: 'Order #'.$orderId,
        );

        $response = BakongKHQR::generateIndividual($merchant);
        $data = $response->data ?? [];

        if (! isset($data['qr'], $data['md5'])) {
            throw new RuntimeException('Bakong KHQR generation failed.');
        }

        return [
            'payload' => (string) $data['qr'],
            'md5' => (string) $data['md5'],
        ];
    }

    public function checkTransactionByMd5(string $md5): array
    {
        $token = (string) config('services.bakong.token');

        if ($token === '') {
            throw new RuntimeException('Bakong API token is missing.');
        }

        $bakong = new BakongKHQR($token);

        return $bakong->checkTransactionByMD5($md5, (bool) config('services.bakong.is_test', true));
    }
}
