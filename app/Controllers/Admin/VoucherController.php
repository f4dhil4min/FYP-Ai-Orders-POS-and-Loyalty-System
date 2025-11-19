<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\VoucherModel;
use App\Models\VoucherMenuModel;
use App\Models\VoucherClaimModel;
use App\Models\MenuModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class VoucherController extends BaseController
{
    protected $voucherModel;
    protected $voucherMenuModel;
    protected $voucherClaimModel;
    protected $menuModel;

    public function __construct()
    {
        $this->voucherModel      = new VoucherModel();
        $this->voucherMenuModel  = new VoucherMenuModel();
        $this->voucherClaimModel = new VoucherClaimModel();
        $this->menuModel         = new MenuModel();
    }

    /* -------------------- CRUD -------------------- */

    public function index()
    {
        $rows = $this->voucherModel
            ->select('vouchers.*, COUNT(voucher_menus.menu_id) AS menu_count')
            ->join('voucher_menus', 'voucher_menus.voucher_id = vouchers.id', 'left')
            ->groupBy('vouchers.id')
            ->orderBy('vouchers.created_at','DESC')
            ->findAll();

        return view('admin/vouchers/list', [
            'title' => 'Voucher Management',
            'rows'  => $rows
        ]);
    }

    public function create()
    {
        $menus = $this->menuModel->select('id,name,price')->orderBy('name','ASC')->findAll();
        return view('admin/vouchers/create', [
            'title' => 'Add Voucher',
            'menus' => $menus
        ]);
    }

    public function store()
    {
        // Keep it simple: basic fields only + type-specific
        $rules = [
            'code'        => 'required|alpha_dash|max_length[40]|is_unique[vouchers.code]',
            'name'        => 'required|min_length[3]|max_length[120]',
            'type'        => 'required|in_list[amount,percent,menu]',
            'points_cost' => 'required|integer|greater_than_equal_to[0]',
            'status'      => 'required|in_list[0,1]',
        ];

        $type = (string)$this->request->getPost('type');
        if ($type === 'amount') {
            $rules['amount_rm'] = 'required|decimal|greater_than[0]';
        } elseif ($type === 'percent') {
            $rules['percent_off'] = 'required|decimal|greater_than[0]|less_than_equal_to[100]';
        } else { // menu
            $rules['menu_ids']      = 'required';
            $rules['menu_free_qty'] = 'required|integer|greater_than_equal_to[1]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        [$startAt, $endAt] = $this->readWindow();

        $data = [
            'code'          => strtoupper(trim($this->request->getPost('code'))),
            'name'          => $this->request->getPost('name'),
            'type'          => $type,
            'amount_rm'     => $type === 'amount'  ? $this->request->getPost('amount_rm') : null,
            'percent_off'   => $type === 'percent' ? $this->request->getPost('percent_off') : null,
            'menu_free_qty' => (int)($this->request->getPost('menu_free_qty') ?: 1),
            'points_cost'   => (int)$this->request->getPost('points_cost'),
            'start_at'      => $startAt,
            'end_at'        => $endAt,
            'status'        => (int)$this->request->getPost('status'),
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        try {
            $this->voucherModel->insert($data);
            $voucherId = (int)$this->voucherModel->getInsertID();

            if ($type === 'menu') {
                $menuIds = $this->sanitizeIds((array)$this->request->getPost('menu_ids'));
                if (empty($menuIds)) {
                    return redirect()->back()->withInput()->with('error','Please select at least one menu.');
                }
                $this->syncMenus($voucherId, $menuIds);
            }
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error','Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/vouchers')->with('success','Voucher created.');
    }

    public function edit($id)
    {
        $row = $this->voucherModel->find($id);
        if (!$row) return redirect()->to('admin/vouchers')->with('error','Voucher not found.');

        $menus  = $this->menuModel->select('id,name,price')->orderBy('name','ASC')->findAll();
        $linked = $this->voucherMenuModel->where('voucher_id',$id)->findColumn('menu_id') ?? [];

        return view('admin/vouchers/edit', [
            'title'  => 'Edit Voucher',
            'row'    => $row,
            'menus'  => $menus,
            'linked' => $linked
        ]);
    }

    public function update($id)
    {
        $row = $this->voucherModel->find($id);
        if (!$row) return redirect()->to('admin/vouchers')->with('error','Voucher not found.');

        $type = (string)$this->request->getPost('type');

        $rules = [
            'code'        => "required|alpha_dash|max_length[40]|is_unique[vouchers.code,id,{$id}]",
            'name'        => 'required|min_length[3]|max_length[120]',
            'type'        => 'required|in_list[amount,percent,menu]',
            'points_cost' => 'required|integer|greater_than_equal_to[0]',
            'status'      => 'required|in_list[0,1]',
        ];
        if ($type === 'amount') {
            $rules['amount_rm'] = 'required|decimal|greater_than[0]';
        } elseif ($type === 'percent') {
            $rules['percent_off'] = 'required|decimal|greater_than[0]|less_than_equal_to[100]';
        } else {
            $rules['menu_ids']      = 'required';
            $rules['menu_free_qty'] = 'required|integer|greater_than_equal_to[1]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        [$startAt, $endAt] = $this->readWindow();

        $update = [
            'code'          => strtoupper(trim($this->request->getPost('code'))),
            'name'          => $this->request->getPost('name'),
            'type'          => $type,
            'amount_rm'     => $type === 'amount'  ? $this->request->getPost('amount_rm') : null,
            'percent_off'   => $type === 'percent' ? $this->request->getPost('percent_off') : null,
            'menu_free_qty' => (int)($this->request->getPost('menu_free_qty') ?: 1),
            'points_cost'   => (int)$this->request->getPost('points_cost'),
            'start_at'      => $startAt,
            'end_at'        => $endAt,
            'status'        => (int)$this->request->getPost('status'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        try {
            $this->voucherModel->update($id, $update);

            if ($type === 'menu') {
                $menuIds = $this->sanitizeIds((array)$this->request->getPost('menu_ids'));
                $this->syncMenus((int)$id, $menuIds);
            } else {
                // clear menu links if no longer "menu" type
                $this->voucherMenuModel->where('voucher_id',$id)->delete();
            }
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error','Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/vouchers')->with('success','Voucher updated.');
    }

    public function delete($id)
    {
        $row = $this->voucherModel->find($id);
        if (!$row) return redirect()->to('admin/vouchers')->with('error','Voucher not found.');
        try { $this->voucherModel->delete($id); }
        catch (DatabaseException $e) {
            return redirect()->to('admin/vouchers')->with('error','Delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/vouchers')->with('success','Voucher deleted.');
    }

    public function bulkDelete()
    {
        $ids = $this->sanitizeIds((array)$this->request->getPost('ids'));
        if (empty($ids)) return redirect()->back()->with('error','No vouchers selected.');
        try { $this->voucherModel->whereIn('id',$ids)->delete(); }
        catch (DatabaseException $e) {
            return redirect()->back()->with('error','Bulk delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/vouchers')->with('success',count($ids).' voucher(s) deleted.');
    }

    /* -------------------- Claims (existing per-voucher) -------------------- */

    public function claims($voucherId)
    {
        $voucher = $this->voucherModel->find($voucherId);
        if (!$voucher) return redirect()->to('admin/vouchers')->with('error','Voucher not found.');
        $rows = $this->voucherClaimModel
            ->select('voucher_claims.*, users.name AS user_name, users.email AS user_email')
            ->join('users','users.id=voucher_claims.user_id','left')
            ->where('voucher_id',$voucherId)->orderBy('id','DESC')->findAll();

        return view('admin/vouchers/claims', [
            'title'   => 'Voucher Claims — '.$voucher['name'],
            'voucher' => $voucher,
            'rows'    => $rows
        ]);
    }

    /* -------------------- NEW: Admin monitoring -------------------- */

    /** All claims (searchable by user/voucher/status) */
    public function claimsAll()
    {
        $rows = $this->voucherClaimModel
            ->select('voucher_claims.*, users.name AS user_name, users.email AS user_email, vouchers.code AS voucher_code, vouchers.name AS voucher_name')
            ->join('users','users.id=voucher_claims.user_id','left')
            ->join('vouchers','vouchers.id=voucher_claims.voucher_id','left')
            ->orderBy('voucher_claims.id','DESC')
            ->findAll();

        return view('admin/vouchers/claims_all', [
            'title' => 'All Voucher Claims',
            'rows'  => $rows
        ]);
    }

    /** Aggregated by user */
    public function users()
    {
        $rows = $this->voucherClaimModel
            ->select('voucher_claims.user_id, users.name, users.email, COUNT(*) AS total_claims, SUM(IF(voucher_claims.status="used",1,0)) AS used_count, MAX(voucher_claims.used_at) AS last_used_at', false)
            ->join('users','users.id=voucher_claims.user_id','left')
            ->groupBy('voucher_claims.user_id, users.name, users.email')
            ->orderBy('total_claims','DESC')
            ->findAll();

        return view('admin/vouchers/users', [
            'title' => 'User Voucher Claims',
            'rows'  => $rows
        ]);
    }

    /** Detail for one user */
    public function user($userId)
    {
        $user = model('App\Models\UserModel')->select('id,name,email')->find((int)$userId);
        if (!$user) return redirect()->to('admin/vouchers/users')->with('error','User not found.');

        $claims = $this->voucherClaimModel
            ->select('voucher_claims.*, vouchers.code AS voucher_code, vouchers.name AS voucher_name')
            ->join('vouchers','vouchers.id=voucher_claims.voucher_id','left')
            ->where('voucher_claims.user_id', (int)$userId)
            ->orderBy('voucher_claims.id','DESC')
            ->findAll();

        return view('admin/vouchers/user', [
            'title'  => 'User Voucher Claims',
            'user'   => $user,
            'claims' => $claims
        ]);
    }

    /* -------------------- helpers -------------------- */

    private function readWindow(): array
    {
        $s = $this->request->getPost('start_at');
        $e = $this->request->getPost('end_at');
        $startAt = $s ? date('Y-m-d H:i:s', strtotime($s)) : null;
        $endAt   = $e ? date('Y-m-d H:i:s', strtotime($e)) : null;
        return [$startAt, $endAt];
    }

    private function sanitizeIds(array $ids): array
    {
        $clean = array_values(array_filter(array_map('intval',$ids), static fn($v)=>$v>0));
        return array_values(array_unique($clean));
    }

    private function syncMenus(int $voucherId, array $menuIds): void
    {
        $existing = $this->voucherMenuModel->where('voucher_id',$voucherId)->findColumn('menu_id') ?? [];
        $existing = $this->sanitizeIds($existing);

        $toInsert = array_values(array_diff($menuIds, $existing));
        $toDelete = array_values(array_diff($existing, $menuIds));

        if (!empty($toInsert)) {
            $batch = array_map(fn($mid)=>['voucher_id'=>$voucherId,'menu_id'=>$mid], $toInsert);
            $this->voucherMenuModel->insertBatch($batch);
        }
        if (!empty($toDelete)) {
            $this->voucherMenuModel->where('voucher_id',$voucherId)->whereIn('menu_id',$toDelete)->delete();
        }
    }
}
