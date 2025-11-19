<?php
declare(strict_types=1);

use DateTime;
use DateTimeZone;

if (! function_exists('toyyib_base')) {
    function toyyib_base(): string
    {
        $mode = (string) env('toyyibpay.mode', 'live');
        return $mode === 'dev' ? 'https://dev.toyyibpay.com' : 'https://toyyibpay.com';
    }
}

if (! function_exists('to_cents')) {
    function to_cents($rm): int
    {
        return (int) round(((float) $rm) * 100);
    }
}

if (! function_exists('from_cents')) {
    function from_cents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}

if (! function_exists('now_db')) {
    function now_db(): string
    {
        $dt = new DateTime('now', new DateTimeZone('Asia/Kuala_Lumpur'));
        return $dt->format('Y-m-d H:i:s');
    }
}
