<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class ToyyibPay extends BaseConfig
{
    public string $mode = 'dev'; // 'dev' | 'live'
    public string $secret = '';
    public string $category = '';

    public string $baseLive = 'https://toyyibpay.com';
    public string $baseDev  = 'https://dev.toyyibpay.com';

    // Optional safety: restrict live usage to allowed hosts (comma-separated in .env)
    public array $liveAllowedHosts = [];

    public function __construct()
    {
        parent::__construct();

        $this->mode = env('toyyibpay.mode', 'dev');

        // Pick the right prefix
        $prefix = $this->mode === 'live' ? 'toyyibpay.live.' : 'toyyibpay.dev.';

        // Resolve secrets for current mode
        $this->secret   = (string) env($prefix . 'secret', '');
        $this->category = (string) env($prefix . 'category', '');

        // Optional: guard live on wrong host
        $allowed = (string) env('toyyibpay.live.allowedHosts', '');
        $this->liveAllowedHosts = array_filter(array_map('trim', explode(',', $allowed)));

        if ($this->mode === 'live' && $this->liveAllowedHosts) {
            $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
            if (!in_array($host, $this->liveAllowedHosts, true)) {
                // force back to dev if host is not allowed
                $this->mode = 'dev';
                $prefix = 'toyyibpay.dev.';
                $this->secret   = (string) env($prefix . 'secret', '');
                $this->category = (string) env($prefix . 'category', '');
            }
        }
    }

    public function baseUrl(): string
    {
        return $this->mode === 'live' ? $this->baseLive : $this->baseDev;
    }
    public function createBillUrl(): string
    {
        return $this->baseUrl() . '/index.php/api/createBill';
    }
    public function getBillTransactionsUrl(): string
    {
        return $this->baseUrl() . '/index.php/api/getBillTransactions';
    }
    public function billUrl(string $billCode): string
    {
        return $this->baseUrl() . '/' . $billCode;
    }
}
