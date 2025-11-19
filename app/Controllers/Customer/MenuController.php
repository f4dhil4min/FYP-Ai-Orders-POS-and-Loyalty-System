<?php
namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use Config\Database;

class MenuController extends BaseController
{
    public function index()
    {
        helper(['url']);

        if (!(int) session('user_id')) {
            session()->set('redirect_after_login', current_url());
            return redirect()->to(site_url('app/login'));
        }

        $db        = Database::connect();
        $branchId  = (int) (session('pickup_branch_id') ?? 0);
        $storeName = session('pickup_store_name') ?? null;

        // probes
        $hasMenusStatus   = $db->query("SHOW COLUMNS FROM menus LIKE 'status'")->getNumRows() > 0;
        $hasMenusTag      = $db->query("SHOW COLUMNS FROM menus LIKE 'tag'")->getNumRows() > 0;
        $hasMenusImage    = $db->query("SHOW COLUMNS FROM menus LIKE 'image_path'")->getNumRows() > 0;

        $hasMenuBranches  = $db->query("SHOW TABLES LIKE 'menu_branches'")->getNumRows() > 0;
        $mbHasIsAvailable = $hasMenuBranches
            ? $db->query("SHOW COLUMNS FROM menu_branches LIKE 'is_available'")->getNumRows() > 0
            : false;
        $mbHasBranchPrice = $hasMenuBranches
            ? $db->query("SHOW COLUMNS FROM menu_branches LIKE 'branch_price'")->getNumRows() > 0
            : false;

        $hasMenuSizes     = $db->query("SHOW TABLES LIKE 'menu_sizes'")->getNumRows() > 0;
        $msHasStatus      = $hasMenuSizes
            ? $db->query("SHOW COLUMNS FROM menu_sizes LIKE 'status'")->getNumRows() > 0
            : false;

        // categories for names
        $cats = $db->table('categories')->select('id, name')->orderBy('name','ASC')->get()->getResultArray();
        $catNameById = [];
        foreach ($cats as $c) $catNameById[(int)$c['id']] = $c['name'];

        if ($branchId <= 0 || !$hasMenuBranches) {
            return view('customer/menu', ['storeName'=>$storeName, 'catalog'=>[], 'slotsToday'=>null]);
        }

        $select = [
            'm.id', 'm.name', 'm.price AS base_price',
            'm.category_id', 'c.name AS category_name'
        ];
        if ($hasMenusImage) $select[] = 'm.image_path';
        if ($hasMenusTag)   $select[] = 'm.tag';

        if ($hasMenuSizes) {
            $statusFilter = $msHasStatus ? "AND ms.status = 1" : "";
            $select[] = "(SELECT MIN(ms.price) FROM menu_sizes ms WHERE ms.menu_id = m.id {$statusFilter}) AS size_min";
            $select[] = "(SELECT MAX(ms.price) FROM menu_sizes ms WHERE ms.menu_id = m.id {$statusFilter}) AS size_max";
        }
        if ($mbHasBranchPrice) $select[] = 'mb.branch_price';
        if ($mbHasIsAvailable) $select[] = 'mb.is_available';

        $qb = $db->table('menus m')
                 ->select(implode(', ', $select))
                 ->join('categories c', 'c.id = m.category_id', 'left');

        if ($hasMenusStatus) $qb->where('m.status', 1);

        // require a row in mb for this branch (no row => not visible)
        $qb->join('menu_branches mb', 'mb.menu_id = m.id AND mb.branch_id = '.(int)$branchId, 'inner');
        if ($mbHasIsAvailable) $qb->where('mb.is_available', 1);

        $rows = $qb->orderBy('c.name','ASC')->orderBy('m.name','ASC')->get()->getResultArray();

        // Build catalog with robust price_label
        $catalog = [];
        foreach ($rows as $r) {
            $catName = $r['category_name'] ?? ($catNameById[(int)($r['category_id'] ?? 0)] ?? 'Others');
            $image   = $hasMenusImage
                ? (trim((string)($r['image_path'] ?? '')) ?: 'assets/img/placeholder/menu.png')
                : 'assets/img/placeholder/menu.png';

            $branchOverride = $mbHasBranchPrice ? ($r['branch_price'] ?? null) : null;
            $hasRange = $hasMenuSizes && $r['size_min'] !== null && $r['size_max'] !== null;

            if ($branchOverride !== null && $branchOverride !== '') {
                $priceValue = (float)$branchOverride;
                $priceLabel = 'RM ' . number_format($priceValue, 2);
            } elseif ($hasRange) {
                $min = (float)$r['size_min']; $max = (float)$r['size_max'];
                $priceValue = $min;
                $priceLabel = $min === $max
                    ? 'RM ' . number_format($min, 2)
                    : 'RM ' . number_format($min, 2) . ' – ' . number_format($max, 2);
            } else {
                $base = (float)($r['base_price'] ?? 0);
                $priceValue = $base;
                $priceLabel = 'RM ' . number_format($base, 2);
            }

            $catalog[$catName][] = [
                'id'          => (string)$r['id'],
                'name'        => (string)$r['name'],
                'image'       => $image,
                'tag'         => $hasMenusTag ? ($r['tag'] ?? null) : null,
                'price'       => $priceValue,     // numeric for sorting
                'price_label' => $priceLabel,     // display-safe label
            ];
        }

        return view('customer/menu', [
            'storeName' => $storeName,
            'catalog'   => $catalog,
            'slotsToday'=> null,
        ]);
    }
}
