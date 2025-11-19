<?php
// app/Common.php (append this safely)

if (!function_exists('current_branch_id')) {
    function current_branch_id(): int {
        $bid = (int) (session('user.branch_id') ?? 0);
        if ($bid <= 0) $bid = (int) (session('branch_id') ?? 0);
        if ($bid <= 0) $bid = (int) (session('branch.id') ?? 0);
        return $bid;
    }
}