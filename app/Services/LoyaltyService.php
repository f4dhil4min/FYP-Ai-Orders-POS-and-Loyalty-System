<?php
declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

final class LoyaltyService
{
    public function __construct(private BaseConnection $db) {}

    /** Lookup member by display_code / qr_token / card_no / email / phone */
    public function findMember(string $key): ?array
    {
        $sql = <<<SQL
SELECT m.*, u.id AS uid, u.name AS user_name, u.email, u.phone,
       COALESCE(up.balance, 0) AS points_balance,
       COALESCE(w.balance, 0.00) AS wallet_balance
FROM memberships m
JOIN users u       ON u.id = m.user_id
LEFT JOIN user_points up ON up.user_id = u.id
LEFT JOIN wallets w      ON w.user_id  = u.id
WHERE m.status = 1
  AND (
        m.display_code = ?
     OR m.qr_token     = ?
     OR m.card_no      = ?
     OR u.email        = ?
     OR REPLACE(u.phone,' ','') = REPLACE(?, ' ', '')
  )
LIMIT 1
SQL;
        $row = $this->db->query($sql, [$key,$key,$key,$key,$key])->getRowArray();
        return $row ?: null;
    }

    /** Claimed-but-unused vouchers for user (DB truth) */
    public function getAvailableClaims(int $userId): array
    {
        $sql = <<<SQL
SELECT vc.id AS claim_id, v.*
FROM voucher_claims vc
JOIN vouchers v ON v.id = vc.voucher_id AND v.status=1
WHERE vc.user_id = ?
  AND vc.status  = 'claimed'
  AND (v.start_at IS NULL OR v.start_at <= NOW())
  AND (v.end_at   IS NULL OR v.end_at   >= NOW())
ORDER BY vc.id DESC
SQL;
        return $this->db->query($sql, [$userId])->getResultArray();
    }

    /**
     * Vouchers the user can still claim with points right now.
     * $cartMenus = [menu_id => qty, ...] (for type='menu' eligibility)
     */
    public function getClaimableWithPoints(int $userId, array $cartMenus = []): array
    {
        // current points
        $points = (int) ($this->db->table('user_points')->select('balance')
                    ->where('user_id', $userId)->get()->getRow('balance') ?? 0);

        // active vouchers
        $vouchers = $this->db->query(<<<SQL
SELECT v.*
FROM vouchers v
WHERE v.status=1
  AND (v.start_at IS NULL OR v.start_at <= NOW())
  AND (v.end_at   IS NULL OR v.end_at   >= NOW())
ORDER BY v.id DESC
SQL)->getResultArray();

        // Build set of menu-locked voucher menus
        $vm = [];
        if (!empty($cartMenus)) {
            $voucherMenus = $this->db->table('voucher_menus')->get()->getResultArray();
            foreach ($voucherMenus as $row) {
                $vm[(int)$row['voucher_id']][] = (int)$row['menu_id'];
            }
        }

        $eligible = [];
        foreach ($vouchers as $v) {
            $need = (int)$v['points_cost'];
            if ($need > 0 && $points < $need) continue; // not enough points

            if ($v['type'] === 'menu') {
                $ok = false;
                $allowedMenus = $vm[(int)$v['id']] ?? [];
                if ($allowedMenus && $cartMenus) {
                    foreach ($allowedMenus as $mid) {
                        if (!empty($cartMenus[$mid])) { $ok = true; break; }
                    }
                }
                if (!$ok) continue;
            }
            $eligible[] = $v;
        }
        return $eligible;
    }

    /** Utility: Malaysian rounding to nearest 0.05 */
    public static function roundMalaysia(float $amount): float
    {
        // nearest 5 sen: round(amount * 20) / 20
        return round($amount * 20) / 20;
    }
}
