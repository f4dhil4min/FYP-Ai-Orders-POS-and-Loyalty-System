<?php
namespace App\Controllers\Branch;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Models\CategoryModel;
use App\Models\MenuBranchModel;
use App\Models\MenuSizeModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class MenuController extends BaseController
{
    protected $menuModel;
    protected $categoryModel;
    protected $menuBranchModel;
    protected $menuSizeModel;

    public function __construct()
    {
        $this->menuModel       = new MenuModel();
        $this->categoryModel   = new CategoryModel();
        $this->menuBranchModel = new MenuBranchModel();
        $this->menuSizeModel   = new MenuSizeModel();
    }

    /** List & edit grid for a branch */
    public function index()
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) {
            return redirect()->to('/app/login')->with('error','Branch session missing.');
        }

        $q        = trim((string)$this->request->getGet('q'));
        $catId    = (int)($this->request->getGet('category_id') ?? 0);
        $statusQ  = $this->request->getGet('status');

        // Pull all menus + joined branch row for this branch
        $builder = $this->menuModel
            ->select("
                menus.*,
                categories.name AS category_name,
                mb.id AS mb_id,
                mb.is_available,
                mb.branch_price,
                (SELECT MIN(ms.price) FROM menu_sizes ms WHERE ms.menu_id = menus.id AND ms.status = 1) AS size_min,
                (SELECT MAX(ms.price) FROM menu_sizes ms WHERE ms.menu_id = menus.id AND ms.status = 1) AS size_max
            ")
            ->join('categories', 'categories.id = menus.category_id', 'left')
            ->join('menu_branches mb', 'mb.menu_id = menus.id AND mb.branch_id = '.$branchId, 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('menus.name', $q)
                ->orLike('categories.name', $q)
                ->groupEnd();
        }
        if ($catId > 0) $builder->where('menus.category_id', $catId);
        if ($statusQ !== null && $statusQ !== '') $builder->where('menus.status', (int)$statusQ);

        $builder->orderBy('menus.name','ASC');
        $menus = $builder->findAll();

        // Build price label (range if sizes exist)
        foreach ($menus as &$m) {
            $hasSizes = $m['size_min'] !== null && $m['size_max'] !== null;
            if ($hasSizes) {
                $min = (float)$m['size_min'];
                $max = (float)$m['size_max'];
                $m['price_label'] = $min === $max
                    ? 'RM ' . number_format($min, 2)
                    : 'RM ' . number_format($min, 2) . ' – ' . number_format($max, 2);
                $m['price_order'] = $min;
            } else {
                $base = (float)($m['price'] ?? 0);
                $m['price_label'] = 'RM ' . number_format($base, 2);
                $m['price_order'] = $base;
            }
        }
        unset($m);

        $categories = $this->categoryModel->select('id,name')->orderBy('name','ASC')->findAll();

        return view('branch/menus/index', [
            'title'      => 'Branch Menus',
            'menus'      => $menus,
            'categories' => $categories,
            'q'          => $q,
            'categoryId' => $catId,
            'status'     => $statusQ,
        ]);
    }

    /** Save grid (availability + price override) */
    public function save()
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) {
            return redirect()->to('/app/login')->with('error','Branch session missing.');
        }

        $payload = (array)$this->request->getPost('menu'); // menu[<id>][is_available], [branch_price]
        if (empty($payload)) {
            return redirect()->back()->with('error','No changes submitted.');
        }

        $db = db_connect();
        $db->transStart();

        try {
            foreach ($payload as $menuIdStr => $data) {
                $menuId = (int)$menuIdStr;
                if ($menuId <= 0) continue;

                $availChecked = isset($data['is_available']) ? 1 : 0;
                $priceRaw     = isset($data['branch_price']) ? trim((string)$data['branch_price']) : '';
                $priceVal     = ($priceRaw === '' ? null : (float)$priceRaw);
                if ($priceVal !== null && $priceVal < 0) $priceVal = 0.00;

                $row = $this->menuBranchModel
                    ->where('menu_id', $menuId)
                    ->where('branch_id', $branchId)
                    ->first();

                // If not available & no override => keep table clean
                if ($availChecked === 0 && $priceVal === null) {
                    if ($row) {
                        $this->menuBranchModel
                             ->where('menu_id', $menuId)
                             ->where('branch_id', $branchId)
                             ->delete();
                    }
                    continue;
                }

                // Upsert
                if ($row) {
                    $this->menuBranchModel->update($row['id'], [
                        'is_available' => $availChecked,
                        'branch_price' => $priceVal,
                    ]);
                } else {
                    $this->menuBranchModel->insert([
                        'menu_id'      => $menuId,
                        'branch_id'    => $branchId,
                        'is_available' => $availChecked,
                        'branch_price' => $priceVal,
                    ]);
                }
            }

            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Branch menus save failed: '.$e->getMessage());
            return redirect()->back()->with('error','Failed to save changes.');
        }

        return redirect()->to(site_url('branch/menus'))->with('success','Changes saved.');
    }

    /** Row: set available = 1 */
    public function enable($menuId)
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) return redirect()->to('/app/login');

        $menuId = (int)$menuId;
        if ($menuId <= 0) return redirect()->back();

        $row = $this->menuBranchModel
            ->where('menu_id', $menuId)->where('branch_id', $branchId)->first();

        if ($row) {
            $this->menuBranchModel->update($row['id'], ['is_available' => 1]);
        } else {
            $this->menuBranchModel->insert([
                'menu_id'      => $menuId,
                'branch_id'    => $branchId,
                'is_available' => 1,
                'branch_price' => null,
            ]);
        }
        return redirect()->back()->with('success','Menu enabled for this branch.');
    }

    /** Row: set available = 0 */
    public function disable($menuId)
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) return redirect()->to('/app/login');

        $menuId = (int)$menuId;
        if ($menuId <= 0) return redirect()->back();

        $row = $this->menuBranchModel
            ->where('menu_id', $menuId)->where('branch_id', $branchId)->first();

        if ($row) {
            $this->menuBranchModel->update($row['id'], ['is_available' => 0]);
        } else {
            $this->menuBranchModel->insert([
                'menu_id'      => $menuId,
                'branch_id'    => $branchId,
                'is_available' => 0,
                'branch_price' => null,
            ]);
        }
        return redirect()->back()->with('success','Menu disabled for this branch.');
    }

    /** Bulk: enable list */
    public function bulkEnable()
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) return redirect()->to('/app/login');

        $ids = $this->sanitizeIds((array)$this->request->getPost('ids'));
        if (empty($ids)) return redirect()->back()->with('error','No items selected.');

        $db = db_connect();
        $db->transStart();

        try {
            foreach ($ids as $menuId) {
                $row = $this->menuBranchModel
                    ->where('menu_id', $menuId)->where('branch_id', $branchId)->first();
                if ($row) {
                    $this->menuBranchModel->update($row['id'], ['is_available' => 1]);
                } else {
                    $this->menuBranchModel->insert([
                        'menu_id'      => $menuId,
                        'branch_id'    => $branchId,
                        'is_available' => 1,
                        'branch_price' => null,
                    ]);
                }
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error','Bulk enable failed.');
        }

        return redirect()->back()->with('success', count($ids).' item(s) enabled.');
    }

    /** Bulk: disable list */
    public function bulkDisable()
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) return redirect()->to('/app/login');

        $ids = $this->sanitizeIds((array)$this->request->getPost('ids'));
        if (empty($ids)) return redirect()->back()->with('error','No items selected.');

        $db = db_connect();
        $db->transStart();

        try {
            foreach ($ids as $menuId) {
                $row = $this->menuBranchModel
                    ->where('menu_id', $menuId)->where('branch_id', $branchId)->first();
                if ($row) {
                    $this->menuBranchModel->update($row['id'], ['is_available' => 0]);
                } else {
                    $this->menuBranchModel->insert([
                        'menu_id'      => $menuId,
                        'branch_id'    => $branchId,
                        'is_available' => 0,
                        'branch_price' => null,
                    ]);
                }
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error','Bulk disable failed.');
        }

        return redirect()->back()->with('success', count($ids).' item(s) disabled.');
    }

    /** Clear price override (keep availability as-is) */
    public function clearOverride($menuId)
    {
        $branchId = $this->currentBranchId();
        if ($branchId <= 0) {
            return redirect()->to('/app/login')->with('error','Branch session missing.');
        }

        $menuId = (int)$menuId;
        if ($menuId <= 0) return redirect()->back();

        $row = $this->menuBranchModel
            ->where('menu_id',$menuId)->where('branch_id',$branchId)->first();

        if ($row) {
            $this->menuBranchModel->update($row['id'], ['branch_price' => null]);
            return redirect()->back()->with('success','Override cleared.');
        }
        return redirect()->back();
    }

    /* ---------------- helpers ---------------- */

    private function currentBranchId(): int
    {
        // Try common session keys your app uses
        $bid = (int)(session('branch_id') ?? 0);
        if ($bid <= 0) $bid = (int)(session('branch.id') ?? 0);
        if ($bid <= 0) $bid = (int)(session('user.branch_id') ?? 0);
        return $bid;
    }

    private function sanitizeIds(array $ids): array
    {
        $clean = array_values(array_filter(array_map('intval', $ids), static fn($v)=>$v>0));
        return array_values(array_unique($clean));
    }
}
