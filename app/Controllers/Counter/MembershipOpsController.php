<?php

namespace App\Controllers\Counter;

use App\Controllers\BaseController;
use App\Models\MembershipModel;
use App\Models\MembershipScanModel;
use App\Models\UserPointModel;
use App\Models\PointTransactionModel;
use App\Models\PointsPolicyModel;
use App\Models\VoucherClaimModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class MembershipOpsController extends BaseController
{
    protected function counterUser()
    {
        $u = session('user') ?? null;
        if (!$u || !in_array($u['role'] ?? '', ['counter','administrator','branch'], true)) {
            return null;
        }
        return $u;
    }

    public function lookup()
    {
        $staff = $this->counterUser();
        if (!$staff) return $this->jsonFail('Unauthorized', 401);

        $t = trim((string)$this->request->getGet('t'));
        $c = trim((string)$this->request->getGet('c'));

        $m = model(MembershipModel::class);
        if ($t !== '') $row = $m->byToken($t);
        elseif ($c !== '') $row = $m->byCode($c);
        else return $this->jsonFail('Missing token or code');

        if (!$row || (int)$row['status'] !== 1) return $this->jsonFail('Invalid or disabled membership');

        $this->logScan((int)$row['id'], $staff, $t !== '' ? 'qr' : 'code', 'lookup', null, null, null);

        return $this->response->setJSON([
            'ok'=>true,
            'membership'=>[
                'id'        => (int)$row['id'],
                'user_id'   => (int)$row['user_id'],
                'card_no'   => $row['card_no'],
                'display'   => $row['display_code'],
                'user_name' => $row['user_name'] ?? null,
                'user_email'=> $row['user_email'] ?? null,
            ]
        ]);
    }

    public function earn()
    {
        $staff = $this->counterUser();
        if (!$staff) return $this->jsonFail('Unauthorized', 401);

        $membershipId = (int)$this->request->getPost('membership_id');
        $amountRM     = (float)$this->request->getPost('amount_rm');

        if ($membershipId < 1 || $amountRM <= 0) return $this->jsonFail('Invalid input');

        $m = model(MembershipModel::class);
        $row = $m->withUser($membershipId);
        if (!$row || (int)$row['status'] !== 1) return $this->jsonFail('Membership not found/disabled');

        // Find active policy
        $policy = model(PointsPolicyModel::class)
            ->where('status',1)
            ->groupStart()->where('start_at <=', date('Y-m-d H:i:s'))->orWhere('start_at', null)->groupEnd()
            ->groupStart()->where('end_at >=', date('Y-m-d H:i:s'))->orWhere('end_at', null)->groupEnd()
            ->orderBy('start_at','DESC')->first();

        $earnRate   = (float)($policy['earn_rate'] ?? 1.0);
        $expiryDays = (int)($policy['expiry_days'] ?? 365);
        $rounding   = (string)($policy['rounding'] ?? 'floor');

        $points = $earnRate * $amountRM;
        $points = $rounding === 'ceil' ? (int)ceil($points) : ($rounding === 'round' ? (int)round($points) : (int)floor($points));

        // credit user balance + ledger
        $uid = (int)$row['user_id'];
        $balanceModel = model(UserPointModel::class);
        $ptxModel     = model(PointTransactionModel::class);

        $bal = $balanceModel->where('user_id',$uid)->first();
        if (!$bal) $balanceModel->insert(['user_id'=>$uid,'balance'=>0,'updated_at'=>date('Y-m-d H:i:s')]);

        $this->db->transStart();
        $balanceModel->where('user_id',$uid)->set('balance',"balance+{$points}",false)->update();
        $ptxModel->insert([
            'user_id'   => $uid,
            'policy_id' => $policy['id'] ?? null,
            'type'      => 'earn',
            'points'    => $points,
            'amount'    => $amountRM,
            'reference_type' => 'counter',
            'reference_id'   => $membershipId,
            'expires_at'=> date('Y-m-d H:i:s', strtotime("+{$expiryDays} days")),
            'created_at'=> date('Y-m-d H:i:s'),
        ]);
        $this->db->transComplete();

        if ($this->db->transStatus() === false) return $this->jsonFail('Failed to credit points');

        $this->logScan($membershipId, $staff, 'code', 'earn', $points, $amountRM, null);

        return $this->response->setJSON(['ok'=>true,'points'=>$points]);
    }

    public function redeemVoucher()
    {
        $staff = $this->counterUser();
        if (!$staff) return $this->jsonFail('Unauthorized', 401);

        $membershipId = (int)$this->request->getPost('membership_id');
        $claimCode    = trim((string)$this->request->getPost('claim_code'));
        if ($membershipId < 1 || $claimCode === '') return $this->jsonFail('Invalid input');

        $m = model(MembershipModel::class);
        $row = $m->withUser($membershipId);
        if (!$row || (int)$row['status'] !== 1) return $this->jsonFail('Membership not found/disabled');

        $claimModel = model(VoucherClaimModel::class);
        $claim = $claimModel->where('claim_code',$claimCode)->first();
        if (!$claim || (int)$claim['user_id'] !== (int)$row['user_id']) return $this->jsonFail('Claim not found for this member');
        if ($claim['status'] !== 'claimed') return $this->jsonFail('Claim already used/void/expired');

        try {
            $claimModel->update((int)$claim['id'], [
                'status'   => 'used',
                'used_at'  => date('Y-m-d H:i:s')
            ]);
        } catch (DatabaseException $e) {
            return $this->jsonFail('Redeem failed: '.$e->getMessage());
        }

        $this->logScan($membershipId, $staff, 'code', 'redeem_voucher', null, null, (int)$claim['id']);

        return $this->response->setJSON(['ok'=>true,'message'=>'Voucher redeemed.']);
    }

    private function logScan(int $membershipId, array $staff, string $source, string $action, ?int $pointsDelta, ?float $amountRM, ?int $claimId): void
    {
        model(MembershipScanModel::class)->insert([
            'membership_id'   => $membershipId,
            'branch_id'       => $staff['branch_id'] ?? null,
            'staff_id'        => $staff['id'] ?? null,
            'source'          => $source,
            'action'          => $action,
            'points_delta'    => $pointsDelta,
            'amount_rm'       => $amountRM,
            'voucher_claim_id'=> $claimId,
            'ip'              => $this->request->getIPAddress(),
            'user_agent'      => substr((string)$this->request->getUserAgent(),0,255),
            'created_at'      => date('Y-m-d H:i:s')
        ]);
        // touch last_used_at
        model(MembershipModel::class)->update($membershipId, ['last_used_at'=>date('Y-m-d H:i:s')]);
    }

    private function jsonFail(string $msg, int $code=400)
    {
        return $this->response->setStatusCode($code)->setJSON(['ok'=>false,'error'=>$msg]);
    }
}
