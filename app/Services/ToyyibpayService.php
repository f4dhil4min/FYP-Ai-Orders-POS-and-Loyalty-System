<?php
namespace App\Services;

use App\Models\PaymentGatewaySettingModel;

class ToyyibpayService
{
    public function getConfig(): array
    {
        $row = (new PaymentGatewaySettingModel())->where('gateway','toyyibpay')->first();
        if (!$row) {
            // fallback to .env if you prefer
            $row = [
                'is_sandbox'     => env('TOYYIBPAY_SANDBOX', true) ? 1 : 0,
                'category_code'  => env('TOYYIBPAY_CATEGORY',''),
                'secret_key'     => env('TOYYIBPAY_SECRET',''),
                'callback_token' => env('TOYYIBPAY_CALLBACK',''),
            ];
        }
        return $row;
    }

    public function createBill(int $amountCents, string $billName, string $returnUrl, string $callbackUrl, string $description=''): array
    {
        $cfg = $this->getConfig();
        $base = $cfg['is_sandbox'] ? 'https://dev.toyyibpay.com' : 'https://toyyibpay.com';
        $url  = $base.'/index.php/api/createBill';

        // toyyibpay expects amount in cents as integer string w/out decimal
        $payload = [
            'userSecretKey' => $cfg['secret_key'],
            'categoryCode'  => $cfg['category_code'],
            'billName'      => $billName,
            'billDescription' => $description ?: $billName,
            'billPriceSetting' => 1, // fixed
            'billPayorInfo'    => 0,
            'billAmount'       => (string)$amountCents,
            'billReturnUrl'    => $returnUrl,
            'billCallbackUrl'  => $callbackUrl, // include your token in query
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20
        ]);
        $res = curl_exec($ch);
        if ($res === false) throw new \RuntimeException('toyyibPay createBill failed: '.curl_error($ch));
        curl_close($ch);

        $data = json_decode($res, true);
        if (!is_array($data) || empty($data[0]['BillCode'])) {
            throw new \RuntimeException('toyyibPay createBill invalid response: '.$res);
        }
        $billCode = $data[0]['BillCode'];
        $payUrl   = ($cfg['is_sandbox'] ? 'https://dev.toyyibpay.com' : 'https://toyyibpay.com').'/'. $billCode;
        return ['billCode'=>$billCode, 'paymentUrl'=>$payUrl];
    }

    public function verifyCallbackToken(string $token): bool
    {
        $cfg = $this->getConfig();
        return hash_equals((string)$cfg['callback_token'], (string)$token);
    }
}
