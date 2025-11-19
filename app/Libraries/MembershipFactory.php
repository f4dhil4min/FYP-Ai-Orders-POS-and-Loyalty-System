<?php
namespace App\Libraries;

use App\Models\UserModel;
use App\Models\MembershipModel;

class MembershipFactory
{
    public function __construct(
        private ?UserModel $users = null,
        private ?MembershipModel $memberships = null,
        private ?QrService $qr = null
    ) {
        $this->users       ??= new UserModel();
        $this->memberships ??= new MembershipModel();
        $this->qr          ??= new QrService();
    }

    /**
     * Ensure a membership exists for a customer. If not, create one and write PNG:
     *   public/storage/uploads/memberships/{userId}.png
     * Returns array membership row.
     */
    public function ensureForCustomer(int $userId): array
    {
        $user = $this->users->find($userId);
        if (!$user) {
            throw new \RuntimeException("User #{$userId} not found.");
        }
        if (($user['role'] ?? null) !== 'customer') {
            // No-op for non-customers
            return [];
        }

        // Already has one?
        $existing = $this->memberships->where('user_id', $userId)->first();
        if ($existing) {
            // Make sure PNG exists
            $this->maybeRebuildPng($existing);
            return $existing;
        }

        // Create new
        $display = $this->uniqueDisplayCode();
        $token   = $this->uniqueToken();
        $card    = $this->nextCardNo();

        $id = $this->memberships->insert([
            'user_id'      => $userId,
            'card_no'      => $card,
            'display_code' => $display,
            'qr_token'     => $token,
            'status'       => 1,
        ], true);

        if (!$id) {
            throw new \RuntimeException('Failed to insert membership.');
        }

        // Generate server-side QR PNG
        $this->qr->generateForToken($token, $userId);

        return $this->memberships->withUser($id);
    }

    /* ---------------- helpers (same logic as controller) ---------------- */

    private function nextCardNo(): string
    {
        $max = $this->memberships->selectMax('card_no', 'max_card')->first()['max_card'] ?? null;
        $n = 0;
        if ($max && preg_match('~MC(\d+)~', $max, $m)) $n = (int)$m[1];
        $n++;
        return 'MC' . str_pad((string)$n, 8, '0', STR_PAD_LEFT);
    }

    private function uniqueDisplayCode(): string
    {
        for ($tries=0; $tries<12; $tries++) {
            $code = $this->randomCode(8);
            if (!$this->memberships->where('display_code', $code)->first()) {
                return $code;
            }
        }
        throw new \RuntimeException('Unable to generate unique display code.');
    }

    private function randomCode(int $len): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no O0I1
        $out = '';
        for ($i=0; $i<$len; $i++) $out .= $alphabet[random_int(0, strlen($alphabet)-1)];
        return $out;
    }

    private function uniqueToken(): string
    {
        for ($i=0; $i<12; $i++) {
            $token = bin2hex(random_bytes(32)); // 64 hex
            if (!$this->memberships->where('qr_token', $token)->first()) return $token;
        }
        throw new \RuntimeException('Unable to generate unique token.');
    }

    private function maybeRebuildPng(array $membership): void
    {
        $userId = (int)$membership['user_id'];
        $file = rtrim(FCPATH, DIRECTORY_SEPARATOR).'/storage/uploads/memberships/'.$userId.'.png';
        if (!is_file($file)) {
            $this->qr->generateForToken((string)$membership['qr_token'], $userId);
        }
    }
}
