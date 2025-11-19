<?php
// app/Controllers/Customer/HomeController.php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\UserModel;

class HomeController extends BaseController
{
    public function index()
    {
        // Guard (ok if route already filtered)
        if (!(int) session('user_id')) {
            session()->set('redirect_after_login', current_url());
            return redirect()->to(site_url('app/login'));
        }

        $uid  = (int) session('user_id');
        $user = $uid ? (new UserModel())->find($uid) : null;

        $db = \Config\Database::connect();

        // Wallet balance
        $w = $db->table('wallets')->select('balance')->where('user_id', $uid)->get()->getFirstRow();
        $balance = $w ? (float) $w->balance : 0.00;

        // Ai-Points
        $p = $db->table('user_points')->select('balance')->where('user_id', $uid)->get()->getFirstRow();
        $points = $p ? (int) $p->balance : 0;

        // ---- Banners by placement (centralized) ----
        $now = date('Y-m-d H:i:s');

        $fetchPlacement = function (string $placement) use ($db, $now): array {
            return $db->table('banners')
                ->select('id,title,subtitle,image_path,cta_text,cta_url,starts_at,ends_at,placement,sort_order,status')
                ->where('status', 1)
                ->where('placement', $placement)
                ->groupStart()->where('starts_at <=', $now)->orWhere('starts_at IS NULL', null, false)->groupEnd()
                ->groupStart()->where('ends_at >=', $now)->orWhere('ends_at IS NULL', null, false)->groupEnd()
                ->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')
                ->get()->getResultArray();
        };

        // Hero slider banners (your existing `$banners`)
        $banners = $fetchPlacement('home_hero');

        // Ads rail → map to [{title,img,href}]
        $adsRows = $fetchPlacement('home_ad');
        $ads = array_map(static function(array $r): array {
            return [
                'title' => (string)($r['title'] ?? ''),
                'img'   => (string)($r['image_path'] ?? ''),
                'href'  => (string)($r['cta_url'] ?? site_url('app/menu')),
            ];
        }, $adsRows);

        // News → map to [{title,blurb,href,date}]
        $newsRows = $fetchPlacement('home_news');
        $news = array_map(static function(array $r): array {
            return [
                'title' => (string)($r['title'] ?? 'Update'),
                'blurb' => (string)($r['subtitle'] ?? ''),
                'href'  => (string)($r['cta_url'] ?? site_url('app/news')),
                'date'  => !empty($r['starts_at']) ? (string)$r['starts_at'] : null,
            ];
        }, $newsRows);

        // (Optional) Best sellers / vouchers can be filled here if you want.
        // For now, we leave them empty and let the view's fallbacks handle it.
        $bestSellers = [];  // shape: [{name,image,price?}]
        $vouchers    = [];  // shape: [{code,name,points_cost?,href?,expires_at?}]

        return view('customer/home', [
            'user'        => $user,
            'balance'     => $balance,
            'points'      => $points,
            'banners'     => $banners,     // hero slider
            'ads'         => $ads,         // mini ad rail
            'news'        => $news,        // news list
            'bestSellers' => $bestSellers, // optional
            'vouchers'    => $vouchers,    // optional
        ]);
    }
}
