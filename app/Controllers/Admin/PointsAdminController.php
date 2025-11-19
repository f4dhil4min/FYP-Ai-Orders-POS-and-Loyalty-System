<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserPointModel;
use App\Models\PointTransactionModel;

class PointsAdminController extends BaseController
{
    public function balances()
    {
        $rows = model(UserPointModel::class)
            ->select('user_points.*, users.name, users.email')
            ->join('users','users.id=user_points.user_id','left')
            ->orderBy('user_points.balance','DESC')
            ->findAll();

        return view('admin/points/balances', [
            'title' => 'Point Balances',
            'rows'  => $rows
        ]);
    }

    public function transactions()
    {
        $rows = model(PointTransactionModel::class)
            ->select('point_transactions.*, users.name, users.email')
            ->join('users','users.id=point_transactions.user_id','left')
            ->orderBy('point_transactions.id','DESC')
            ->findAll();

        return view('admin/points/transactions', [
            'title' => 'Point Transactions',
            'rows'  => $rows
        ]);
    }

    /** OPTIONAL (used by links below) — per-user dashboard */
    public function user($userId)
    {
        $userId = (int)$userId;

        $balanceRow = model(UserPointModel::class)
            ->where('user_id',$userId)->first();

        $user = model('App\Models\UserModel')
            ->select('id,name,email')
            ->find($userId);

        if (!$user) {
            return redirect()->to('admin/points/balances')->with('error','User not found.');
        }

        $tx = model(PointTransactionModel::class)
            ->where('user_id',$userId)
            ->orderBy('id','DESC')
            ->findAll();

        $summary = model(PointTransactionModel::class)
            ->select('LOWER(type) AS type, SUM(points) AS total_points, COUNT(*) AS cnt')
            ->where('user_id',$userId)
            ->groupBy('type')
            ->findAll();

        $totals = ['earn'=>0,'redeem'=>0,'adjust'=>0,'expire'=>0];
        foreach ($summary as $row) {
            $t = strtolower($row['type'] ?? '');
            if (isset($totals[$t])) $totals[$t] = (int)($row['total_points'] ?? 0);
        }

        return view('admin/points/user', [
            'title'       => 'User Points',
            'user'        => $user,
            'balance'     => (int)($balanceRow['balance'] ?? 0),
            'updated_at'  => $balanceRow['updated_at'] ?? null,
            'transactions'=> $tx,
            'totals'      => $totals,
        ]);
    }
}
