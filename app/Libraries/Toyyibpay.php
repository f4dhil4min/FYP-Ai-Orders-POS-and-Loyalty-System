<?php
// app/Libraries/Toyyibpay.php
declare(strict_types=1);

namespace App\Libraries;

final class Toyyibpay
{
    private string $secret;
    private string $category;
    private string $host;

    /**
     * ENV keys (case-sensitive):
     *   toyyibpay.secret=YOUR_PROD_SECRET
     *   toyyibpay.category=YOUR_PROD_CATEGORY
     *   ToyyibPay.dev=false     ; true = sandbox (dev.toyyibpay.com), false = prod
     */
    public function __construct(?string $secret = null, ?string $category = null, ?bool $dev = null)
    {
        $this->secret   = (string) ($secret   ?? env('toyyibpay.secret', ''));
        $this->category = (string) ($category ?? env('toyyibpay.category', ''));

        // Safely parse ToyyibPay.dev as boolean
        if ($dev !== null) {
            $isDev = (bool) $dev;
        } else {
            $raw   = strtolower(trim((string) env('ToyyibPay.dev', 'false')));
            $isDev = in_array($raw, ['1', 'true', 'on', 'yes'], true);
        }

        $this->host = $isDev ? 'https://dev.toyyibpay.com' : 'https://toyyibpay.com';

        if ($this->secret === '' || $this->category === '') {
            throw new \RuntimeException('ToyyibPay not configured (secret/category missing)');
        }
    }

    /**
     * Create a bill at ToyyibPay.
     *
     * $opt keys:
     *   - name?: string
     *   - desc?: string
     *   - amount_cents: int     (>= 100)
     *   - return_url: string
     *   - callback_url: string
     *   - ref?: string
     *   - payer_name?: string
     *   - payer_email?: string
     *   - payer_phone?: string
     *   - expiry?: string       (YYYY-MM-DD hh:mm:ss)
     *
     * @return array{billCode:string, url:string, raw:array}
     */
    public function createBill(array $opt): array
    {
        $payload = [
            'userSecretKey'           => $this->secret,
            'categoryCode'            => $this->category,
            'billName'                => (string)($opt['name'] ?? 'Wallet Top-up'),
            'billDescription'         => (string)($opt['desc'] ?? 'Top-up'),
            // ToyyibPay expects amount in CENTS as integer
            'billAmount'              => (int) ($opt['amount_cents'] ?? 0),
            'billReturnUrl'           => (string)($opt['return_url'] ?? ''),
            'billCallbackUrl'         => (string)($opt['callback_url'] ?? ''),
            'billExternalReferenceNo' => (string)($opt['ref'] ?? ''),
            // Helpful switches
            'billPriceSetting'        => 1, // variable amount allowed
            'billPayorInfo'           => 1, // request payer info (often reduces WAF trips)
        ];

        if ($payload['billAmount'] <= 0) {
            throw new \InvalidArgumentException('Invalid amount_cents (must be >= 1)');
        }

        // optional payer details
        if (!empty($opt['payer_name']))  { $payload['billTo']    = (string)$opt['payer_name']; }
        if (!empty($opt['payer_email'])) { $payload['billEmail'] = (string)$opt['payer_email']; }
        if (!empty($opt['payer_phone'])) { $payload['billPhone'] = (string)$opt['payer_phone']; }
        if (!empty($opt['expiry']))      { $payload['billExpiryDate'] = (string)$opt['expiry']; }

        // Call API
        $res = $this->post('/index.php/api/createBill', $payload);

        // API returns an array; first element has BillCode
        $billCode = $res[0]['BillCode'] ?? $res[0]['billCode'] ?? $res['BillCode'] ?? $res['billCode'] ?? null;
        if (!$billCode) {
            throw new \RuntimeException('No BillCode returned from ToyyibPay');
        }

        return [
            'billCode' => (string)$billCode,
            'url'      => rtrim($this->host, '/') . '/' . $billCode,
            'raw'      => $res,
        ];
    }

    /**
     * Query bill transactions by BillCode.
     * @return array<int, array<string,mixed>>
     */
    public function getBillTransactions(string $billCode): array
    {
        $payload = [
            'billCode'      => $billCode,
            'userSecretKey' => $this->secret,
            // 'billpaymentStatus' => 1, // uncomment to filter successful only
        ];
        $res = $this->post('/index.php/api/getBillTransactions', $payload);
        return is_array($res) ? $res : [];
    }

    /**
     * Internal POST helper:
     * - Forces application/x-www-form-urlencoded (NOT multipart)
     * - Adds normal headers & UA (v1.aiorders.my)
     * - Forces IPv4 + HTTP/1.1 (some WAFs dislike HTTP/2)
     * - Throws descriptive error on non-200 or non-JSON (e.g., Cloudflare HTML page)
     *
     * @return array<string,mixed>|array<int,mixed>
     */
    private function post(string $path, array $data)
    {
        $url  = rtrim($this->host, '/') . $path;
        $body = http_build_query($data, '', '&', PHP_QUERY_RFC3986); // form-encode (NOT multipart)

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json, text/plain, */*',
                'Accept-Language: en',
            ],
            CURLOPT_USERAGENT      => 'AiOrders/1.0 (+https://v1.aiorders.my)',
            CURLOPT_ENCODING       => '',                    // allow gzip/deflate
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,     // prefer IPv4
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1, // avoid HTTP/2 WAF hiccups
        ]);

        $out  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ct   = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '');
        if ($out === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('ToyyibPay HTTP error: ' . $err);
        }
        curl_close($ch);

        $json   = json_decode($out, true);
        $isJson = is_array($json);

        if ($code !== 200 || !$isJson || stripos($ct, 'json') === false) {
            // Return first ~2KB so logs show CF "Just a moment..." etc.
            $snippet = mb_substr($out, 0, 2000);
            throw new \RuntimeException("ToyyibPay bad response ($code, $ct): " . $snippet);
        }

        return $json;
    }
}
