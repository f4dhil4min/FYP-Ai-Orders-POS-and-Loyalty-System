<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\WalletModel;
use Config\Database;

class CartController extends BaseController
{
    public function index()
    {
        helper(['url']);

        $uid       = (int) (session('user_id') ?? 0);
        $storeName = (string) (session('pickup_store_name') ?? 'Select Pickup Store');

        $wallet_balance_rm = null;
        $eligibleVouchers  = [];
        $points            = ['balance'=>0,'rm_per_point'=>0.01,'min'=>0,'cap_pct'=>100];

        if ($uid > 0) {
            // Wallet
            $wallet = (new WalletModel())->getOrCreateByUser($uid);
            $wallet_balance_rm = (float) ($wallet['balance'] ?? 0);

            // Active vouchers (both claimed and redeemable-with-points)
            $eligibleVouchers = $this->eligibleVouchersForUser($uid);

            // Points policy snapshot
            $points = $this->pointsSnapshot($uid);
        }

        // We round to nearest 0.05 for all payments
        return view('customer/cart', [
            'storeName'          => $storeName,
            'wallet_balance_rm'  => $wallet_balance_rm,
            'eligibleVouchers'   => $eligibleVouchers,
            'points'             => $points,
            'apply_round_cash'   => true,
            'rounding_label'     => 'Rounding (0.05)',
        ]);
    }

    private function pointsSnapshot(int $uid): array
    {
        $db = Database::connect();
        $balance = 0;
        try {
            if ($this->hasTable('user_points')) {
                $row = $db->table('user_points')->select('balance')->where('user_id', $uid)->get()->getFirstRow();
                if ($row) $balance = (int) $row->balance;
            }
        } catch (\Throwable) {}

        $rmPerPoint = 0.01; $minPts = 0; $capPct = 100;
        try {
            if ($this->hasTable('points_policies')) {
                $pp = $db->table('points_policies')->orderBy('id','DESC')->get()->getFirstRow('array') ?: [];
                $rmPerPoint = (float)($pp['redeem_rm_per_point'] ?? $pp['rm_per_point'] ?? $rmPerPoint);
                if ($rmPerPoint <= 0) $rmPerPoint = 0.01;
                $minPts     = (int)  ($pp['min_redeem_points'] ?? $pp['min_redeem'] ?? 0);
                $capPct     = (int)  ($pp['max_redeem_percent'] ?? $pp['cap_percent'] ?? 100);
            }
        } catch (\Throwable) {}

        return [
            'balance'      => max(0, (int)$balance),
            'rm_per_point' => max(0.0001, (float)$rmPerPoint),
            'min'          => max(0, (int)$minPts),
            'cap_pct'      => min(100, max(0, (int)$capPct)),
        ];
    }

    private function hasTable(string $table): bool
    {
        try { return Database::connect()->tableExists($table); }
        catch (\Throwable) { return false; }
    }

    /**
     * Normalize active vouchers:
     * - code, label, type(amount|percent), value
     * - claim_id (if already claimed)
     * - points_cost (0 if free)
     * - apply_ok is not enforced here (UI will allow Apply and server validates)
     */
    private function eligibleVouchersForUser(int $uid): array
    {
        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        $val = static function(array $row, array $candidates, $default=null) {
            foreach ($candidates as $c) if (array_key_exists($c, $row) && $row[$c] !== null && $row[$c] !== '') return $row[$c];
            return $default;
        };
        $num = static function($x): float { return is_numeric($x) ? (float)$x : (float)preg_replace('~[^\d\.]~','',(string)$x); };

        $isActive = static function(array $v, string $now) use ($val): bool {
            $status = strtolower((string)$val($v, ['status','is_active','state'], '1'));
            if (!in_array($status, ['1','active','enabled','published','true','yes','on',''], true) && $status !== '1') return false;
            $start = $val($v, ['start_at','starts_at','start_date','valid_from']);
            $end   = $val($v, ['end_at','ends_at','end_date','expiry_at','expires_at','valid_to','expiry_date']);
            if ($start && $now < $start) return false;
            if ($end   && $now > $end)   return false;
            return true;
        };

        $normalize = static function(array $v, ?int $claimId=null) use ($val, $num): array {
            $code  = strtoupper((string)$val($v, ['code','voucher_code','coupon_code'], ''));
            if ($code === '') return [];
            $label = (string)$val($v, ['name','title','label'], $code);

            $dtype = strtolower((string)$val($v, ['type','discount_type'], ''));
            $pct   = $num($val($v, ['percent_off','percent','discount_percent']));
            $amt   = $num($val($v, ['amount_rm','amount','discount_amount','value_rm']));
            $type  = 'amount'; $value = 0.0;
            if ($dtype === 'percent' || ($pct > 0 && $amt <= 0)) { $type='percent'; $value=$pct; }
            elseif ($dtype === 'amount' || $amt > 0)             { $type='amount';  $value=$amt; }

            $expires = $val($v, ['end_at','ends_at','end_date','expiry_at','expires_at','valid_to','expiry_date']);
            $points  = (int)$num($val($v, ['points_cost','point_cost','points','points_required','redeem_points']));

            return [
                'code'        => $code,
                'label'       => $label,
                'type'        => $type,
                'value'       => round((float)$value, 2),
                'claim_id'    => $claimId,
                'points_cost' => max(0, (int)$points),
                'expires_at'  => $expires ?: null,
            ];
        };

        $out = [];
        if (!$this->hasTable('vouchers')) return $out;

        $claimedByCode = [];
        if ($uid > 0 && $this->hasTable('voucher_claims')) {
            $claims = $db->table('voucher_claims vc')
                ->select('vc.id AS claim_id, v.code, vc.status')
                ->join('vouchers v','v.id=vc.voucher_id','inner')
                ->where('vc.user_id',$uid)->get()->getResultArray();
            foreach ($claims as $c) {
                $s = strtolower((string)($c['status'] ?? ''));
                if (in_array($s, ['claimed','unredeemed','unused','active','1',''], true)) {
                    $claimedByCode[strtoupper((string)$c['code'])] = (int)$c['claim_id'];
                }
            }
        }

        $all = $db->table('vouchers')->get()->getResultArray();
        foreach ($all as $v) {
            if (!$isActive($v, $now)) continue;
            $norm = $normalize($v, $claimedByCode[strtoupper((string)($v['code'] ?? ''))] ?? null);
            if ($norm) $out[$norm['code']] = $norm;
        }

        $list = array_values($out);
        usort($list, static function($a,$b){
            $ae = $a['expires_at'] ?: '9999-12-31 23:59:59';
            $be = $b['expires_at'] ?: '9999-12-31 23:59:59';
            return $ae <=> $be ?: strcmp($a['label'],$b['label']);
        });
        return $list;
    }
}
