<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use Config\Database;

class CustomizeController extends BaseController
{
    public function show(int $id)
    {
        helper(['url']);

        if (!(int) session('user_id')) {
            session()->set('redirect_after_login', current_url());
            return redirect()->to(site_url('app/login'));
        }

        $db       = Database::connect();
        $branchId = (int) (session('pickup_branch_id') ?? 0);

        // ----- base menu row (+ optional category)
        $mSel = 'm.id, m.name, m.price AS base_price, m.image_path';
        $qb   = $db->table('menus m')->select($mSel)->where('m.id', $id);

        $hasCatId = $this->fieldExists($db,'menus','category_id');
        if ($hasCatId && $this->fieldExists($db,'categories','name')) {
            $qb->select('c.name AS category')->join('categories c', 'c.id = m.category_id', 'left');
        }

        $menuRow = $qb->get()->getRowArray();
        if (!$menuRow) return redirect()->to('/app/menu')->with('error','Menu item not found.');

        $basePrice = (float)($menuRow['base_price'] ?? 0);
        $branchPrice = null;

        // ----- branch availability + override (require mapping to exist)
        if ($branchId > 0 && $this->tableExists($db,'menu_branches')) {
            $mb = $db->table('menu_branches')
                     ->where(['menu_id'=>$id, 'branch_id'=>$branchId])
                     ->get()->getRowArray();

            if (!$mb) {
                return redirect()->to('/app/menu')->with('error','This item is not available at the selected store.');
            }

            // availability column: prefer is_available, then enabled, then status
            $mbCols = $this->getCols($db, 'menu_branches');
            $available = true;
            foreach (['is_available','enabled','status'] as $col) {
                if (in_array($col, $mbCols, true) && array_key_exists($col, $mb)) {
                    $available = (int)$mb[$col] === 1;
                    break;
                }
            }
            if (!$available) {
                return redirect()->to('/app/menu')->with('error','This item is not available at the selected store.');
            }

            // price override (support several column names)
            foreach (['branch_price','price','price_rm'] as $col) {
                if (array_key_exists($col, $mb) && $mb[$col] !== null && $mb[$col] !== '') {
                    $branchPrice = (float)$mb[$col];
                    break;
                }
            }
        }

        // ----- sizes (collect first, we may need its min for display)
        $sizes = [];
        if ($this->tableExists($db, 'menu_sizes')) {
            $cols = $this->getCols($db, 'menu_sizes');
            $sel  = 'id, label';
            $hasPrice  = in_array('price', $cols, true);
            $hasDelta  = in_array('price_delta', $cols, true);
            $hasStatus = in_array('status', $cols, true);

            if ($hasPrice) $sel .= ', price';
            if ($hasDelta) $sel .= ', price_delta';

            $orderCol = $this->pickFirst($cols, ['sort','sort_order','position','label','id'], 'id');

            $msQB = $db->table('menu_sizes')->select($sel, false)->where('menu_id', $id)->orderBy($orderCol, 'ASC');
            if ($hasStatus) $msQB->where('status', 1);

            foreach ($msQB->get()->getResultArray() as $r) {
                $abs = $hasPrice ? (float)$r['price'] : ($basePrice + (float)($r['price_delta'] ?? 0));
                $sizes[] = ['id'=>(int)$r['id'], 'label'=>(string)($r['label'] ?? ''), 'price'=>round($abs,2)];
            }
        }

        // compute display-safe price: branch override → min size → base
        $minSizePrice = null;
        foreach ($sizes as $s) $minSizePrice = $minSizePrice === null ? $s['price'] : min($minSizePrice, $s['price']);
        $finalDisplayPrice = $branchPrice !== null ? $branchPrice : ($minSizePrice !== null ? $minSizePrice : $basePrice);

        // ----- sugars
        $sugars = [];
        if ($this->tableExists($db, 'sugar_levels')) {
            $cols    = $this->getCols($db, 'sugar_levels');
            $orderBy = $this->pickFirst($cols, ['sort','sort_order','percent','label','id'], 'id');
            $qbSug   = $db->table('sugar_levels')->select('label', false);
            if (in_array('status', $cols, true)) $qbSug->where('status', 1);
            foreach ($qbSug->orderBy($orderBy, 'ASC')->get()->getResultArray() as $r) {
                if (isset($r['label']) && $r['label'] !== '') $sugars[] = (string)$r['label'];
            }
        }

        // ----- toppings
        $toppings = [];
        if ($this->tableExists($db, 'menu_toppings') && $this->tableExists($db, 'toppings')) {
            $tCols = $this->getCols($db, 'toppings');
            $priceCol = in_array('price', $tCols, true) ? 'price' : (in_array('price_rm', $tCols, true) ? 'price_rm' : null);
            $sel = 't.id, t.name'; if ($priceCol) $sel .= ", t.{$priceCol} AS price";

            $sql = $db->table('menu_toppings mt')
                      ->select($sel, false)
                      ->join('toppings t', 't.id = mt.topping_id', 'inner')
                      ->where('mt.menu_id', $id);

            if (in_array('status', $this->getCols($db,'menu_toppings'), true)) $sql->where('mt.status', 1);
            if (in_array('status', $tCols, true))                               $sql->where('t.status', 1);

            foreach ($sql->orderBy('t.name','ASC')->get()->getResultArray() as $r) {
                $toppings[] = ['id'=>(int)$r['id'], 'label'=>(string)$r['name'], 'price'=>round((float)($r['price'] ?? 0), 2)];
            }
        }

        $enableSizeSugar = (count($sizes) > 0) || (count($sugars) > 0);

        $menu = [
            'id'       => (int)$menuRow['id'],
            'name'     => (string)$menuRow['name'],
            'price'    => (float)$finalDisplayPrice,  // display-safe base
            'image'    => (string)($menuRow['image_path'] ?? 'assets/img/placeholder/menu.png'),
            'category' => (string)($menuRow['category'] ?? ''),
        ];

        return view('customer/order/customize', [
            'menu'            => $menu,
            'enableSizeSugar' => $enableSizeSugar,
            'sizes'           => $sizes,
            'sugars'          => $sugars,
            'toppings'        => $toppings,
        ]);
    }

    // ------------ helpers ------------
    private function tableExists($db, string $table): bool
    {
        try { return method_exists($db,'tableExists') ? $db->tableExists($table) : $db->query('SHOW TABLES LIKE '.$db->escape($table))->getNumRows() > 0; }
        catch (\Throwable $e) { return false; }
    }
    private function fieldExists($db, string $table, string $col): bool
    {
        try { return method_exists($db,'fieldExists') ? $db->fieldExists($col,$table) : $db->query("SHOW COLUMNS FROM {$table} LIKE ".$db->escape($col))->getNumRows() > 0; }
        catch (\Throwable $e) { return false; }
    }
    private function getCols($db, string $table): array
    {
        try { return array_map('strtolower', $db->getFieldNames($table) ?: []); }
        catch (\Throwable $e) { return []; }
    }
    private function pickFirst(array $cols, array $candidates, string $fallback): string
    {
        foreach ($candidates as $c) if (in_array(strtolower($c), $cols, true)) return $c;
        return $fallback;
    }
}
