<?php
namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use CodeIgniter\Database\Exceptions\DatabaseException;

class RewardsController extends BaseController
{
    public function index()
    {
        $uid = (int) session('user_id');
        if (!$uid) {
            session()->set('redirect_after_login', current_url());
            return redirect()->to(site_url('app/login'));
        }

        $db = \Config\Database::connect();
        $errorMessage = null;

        try {
            // Membership
            $member = $db->table('memberships')
                ->select('display_code, qr_token, status')
                ->where('user_id', $uid)->orderBy('id','DESC')
                ->get()->getFirstRow('array');

            $displayCode = $member['display_code'] ?? ('AICHA-' . str_pad((string)$uid, 6, '0', STR_PAD_LEFT));
            $qrToken     = trim((string)($member['qr_token'] ?? ''));
            $qrText      = $qrToken !== '' ? $qrToken : ($displayCode !== '' ? $displayCode : null);
            $qrUrl       = $qrText ? ('https://quickchart.io/qr?text=' . rawurlencode($qrText) . '&margin=2&size=220') : null;

            // Points summary
            $row     = $db->table('user_points')->select('balance')->where('user_id', $uid)->get()->getFirstRow('array');
            $balance = (int)($row['balance'] ?? 0);

            $ptxAgg = $db->query(
              "SELECT
                 COALESCE(SUM(CASE WHEN type IN ('earn','award') OR (type='adjust' AND points>0) THEN points ELSE 0 END),0) AS earned,
                 COALESCE(SUM(CASE WHEN type IN ('redeem','expire') OR (type='adjust' AND points<0) THEN -points ELSE 0 END),0) AS spent
               FROM point_transactions
               WHERE user_id = ?", [$uid]


            )->getRowArray();
            $earned = (int)($ptxAgg['earned'] ?? 0);
            $spent  = (int)($ptxAgg['spent'] ?? 0);

            if (!$row) $balance = max(0, $earned - $spent);

            // Activity (latest 12)
           $activities = $db->table('point_transactions')
  ->select('id,type,points,reference_type,reference_id,created_at')
  ->where('user_id', $uid)
  ->orderBy('created_at','DESC')
  ->limit(4)
  ->get()->getResultArray();


            // Eligible vouchers by points + date window
            $now = date('Y-m-d H:i:s');
            $vouchers = $db->table('vouchers')
                ->select('id,code,name,type,amount_rm,percent_off,points_cost,start_at,end_at')
                ->where('status', 1)
                ->groupStart()->where('start_at <=', $now)->orWhere('start_at IS NULL', null, false)->groupEnd()
                ->groupStart()->where('end_at >=', $now)->orWhere('end_at IS NULL', null, false)->groupEnd()
                ->where('points_cost <=', $balance)
                ->orderBy('points_cost','ASC')->orderBy('end_at','ASC')->limit(24)
                ->get()->getResultArray();

            // Mark claimed
            $claimedIds = $db->table('voucher_claims')
                ->select('DISTINCT voucher_id AS id', false)
                ->where('user_id',$uid)->whereIn('status',['claimed','used'])
                ->get()->getResultArray();
            $claimedSet = array_flip(array_map(fn($r)=> (int)$r['id'], $claimedIds));

            foreach ($vouchers as &$v) $v['claimed'] = array_key_exists((int)$v['id'],$claimedSet);
            unset($v);

            return view('customer/rewards', [
                'memberCode'   => $displayCode,
                'qrUrl'        => $qrUrl,
                'totalPoints'  => $balance,
                'earnedPoints' => $earned,
                'spentPoints'  => $spent,
                'activities'   => $activities,
                'vouchers'     => $vouchers,
                'errorMessage' => $errorMessage,
            ]);
        } catch (DatabaseException $e) {
            $errorMessage = 'Database error. Please try again.';
            return view('customer/rewards', [
                'memberCode'   => 'AICHA-' . str_pad((string)$uid, 6, '0', STR_PAD_LEFT),
                'qrUrl'        => null,
                'totalPoints'  => 0,
                'earnedPoints' => 0,
                'spentPoints'  => 0,
                'activities'   => [],
                'vouchers'     => [],
                'errorMessage' => $errorMessage,
            ]);
        }
    }
}
