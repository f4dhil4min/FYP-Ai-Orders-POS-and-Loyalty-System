<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Models\MenuBranchModel;
use App\Models\CategoryModel;
use App\Models\BranchModel;
use App\Models\MenuSizeModel;
use App\Models\ToppingModel;
use App\Models\MenuToppingModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class MenuController extends BaseController
{
    protected $menuModel;
    protected $menuBranchModel;
    protected $categoryModel;
    protected $branchModel;

    protected $menuSizeModel;
    protected $toppingModel;
    protected $menuToppingModel;

    public function __construct()
    {
        $this->menuModel        = new MenuModel();
        $this->menuBranchModel  = new MenuBranchModel();
        $this->categoryModel    = new CategoryModel();
        $this->branchModel      = new BranchModel();

        // NEW models for sizes & toppings
        $this->menuSizeModel    = new MenuSizeModel();
        $this->toppingModel     = new ToppingModel();
        $this->menuToppingModel = new MenuToppingModel();
    }

    /** List */
    public function index()
    {
        // Include size min/max so we can show a range in the list
        $menus = $this->menuModel
            ->select("
                menus.*,
                categories.name AS category_name,
                COUNT(DISTINCT menu_branches.branch_id) AS branches_count,
                (SELECT MIN(ms.price) FROM menu_sizes ms WHERE ms.menu_id = menus.id AND ms.status = 1) AS size_min,
                (SELECT MAX(ms.price) FROM menu_sizes ms WHERE ms.menu_id = menus.id AND ms.status = 1) AS size_max
            ")
            ->join('categories', 'categories.id = menus.category_id', 'left')
            ->join('menu_branches', 'menu_branches.menu_id = menus.id', 'left')
            ->groupBy('menus.id')
            ->orderBy('menus.name', 'ASC')
            ->findAll();

        // Post-process for view: build price label + numeric order value
        foreach ($menus as &$m) {
            $hasSizes = $m['size_min'] !== null && $m['size_max'] !== null;
            if ($hasSizes) {
                $min = (float) $m['size_min'];
                $max = (float) $m['size_max'];
                $m['price_order'] = $min;
                $m['price_label'] = $min === $max
                    ? 'RM ' . number_format($min, 2)
                    : 'RM ' . number_format($min, 2) . ' – ' . number_format($max, 2);
            } else {
                $base = (float) ($m['price'] ?? 0);
                $m['price_order'] = $base;
                $m['price_label'] = 'RM ' . number_format($base, 2);
            }
        }
        unset($m);

        $categories = $this->categoryModel->select('id, name')->orderBy('name','ASC')->findAll();

        return view('admin/menus/list', [
            'title'      => 'Menu Management',
            'menus'      => $menus,
            'categories' => $categories,
        ]);
    }

    /** Form: create */
    public function create()
    {
        $categories = $this->categoryModel->select('id, name')->orderBy('name','ASC')->findAll();
        $branches   = $this->branchModel->select('id, name')->orderBy('name','ASC')->findAll();
        $toppings   = $this->toppingModel->where('status', 1)->orderBy('name','ASC')->findAll();

        return view('admin/menus/create', [
            'title'      => 'Add New Menu',
            'categories' => $categories,
            'branches'   => $branches,
            'toppings'   => $toppings,
        ]);
    }

    /** Store */
    public function store()
    {
        $rules = [
            'name'        => 'required|min_length[2]|max_length[120]',
            'category_id' => 'required|is_natural_no_zero',
            'price'       => 'required|decimal',
            'status'      => 'required|in_list[0,1]',
        ];

        $file = $this->request->getFile('image');
        if ($file && $file->isValid()) {
            $rules['image'] = 'is_image[image]|max_size[image,4096]|mime_in[image,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name       = trim($this->request->getPost('name'));
        $categoryId = (int)$this->request->getPost('category_id');

        // unique per category
        $exists = $this->menuModel->where('name', $name)->where('category_id', $categoryId)->first();
        if ($exists) {
            return redirect()->back()->withInput()->with('error', 'Menu name already exists in this category.');
        }

        $slug    = $this->makeUniqueSlug($this->slugify($name));
        $imgPath = null;

        if ($file && $file->isValid()) {
            $imgPath = $this->saveImage($file); // stores under public/storage/uploads/menu
        }

        $data = [
            'category_id' => $categoryId,
            'name'        => $name,
            'slug'        => $slug,
            'description' => $this->request->getPost('description') ?: null,
            'price'       => (float)$this->request->getPost('price'),
            'image_path'  => $imgPath,
            'status'      => (int)$this->request->getPost('status'),
            'created_at'  => date('Y-m-d H:i:s'),
        ];

        try {
            $this->menuModel->insert($data);
            $menuId    = (int)$this->menuModel->getInsertID();

            // Branches
            $branchIds = $this->sanitizeIds((array)$this->request->getPost('branch_ids'));
            $this->syncBranches($menuId, $branchIds);

            // Toppings
            $toppingIds = $this->sanitizeIds((array)$this->request->getPost('topping_ids'));
            $this->syncToppings($menuId, $toppingIds);

            // Sizes
            $sizePayload = $this->parseSizesFromRequest();
            $this->insertSizes($menuId, $sizePayload);

        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/menus')->with('success', 'Menu added successfully.');
    }

    /** Form: edit */
    public function edit($id)
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            return redirect()->to('admin/menus')->with('error', 'Menu not found.');
        }

        $categories = $this->categoryModel->select('id, name')->orderBy('name','ASC')->findAll();
        $branches   = $this->branchModel->select('id, name')->orderBy('name','ASC')->findAll();
        $linked     = $this->menuBranchModel->where('menu_id', $id)->findColumn('branch_id') ?? [];

        $sizes      = $this->menuSizeModel->where('menu_id', $id)->orderBy('sort_order ASC, id ASC')->findAll();
        $toppings   = $this->toppingModel->where('status',1)->orderBy('name','ASC')->findAll();
        $selectedToppingIds = $this->menuToppingModel->where('menu_id',$id)->findColumn('topping_id') ?? [];

        return view('admin/menus/edit', [
            'title'               => 'Edit Menu',
            'menu'                => $menu,
            'categories'          => $categories,
            'branches'            => $branches,
            'linked'              => $linked,
            'sizes'               => $sizes,
            'toppings'            => $toppings,
            'selectedToppingIds'  => $selectedToppingIds,
        ]);
    }

    /** Update */
    public function update($id)
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            return redirect()->to('admin/menus')->with('error', 'Menu not found.');
        }

        $rules = [
            'name'        => 'required|min_length[2]|max_length[120]',
            'category_id' => 'required|is_natural_no_zero',
            'price'       => 'required|decimal',
            'status'      => 'required|in_list[0,1]',
        ];

        $file = $this->request->getFile('image');
        if ($file && $file->isValid()) {
            $rules['image'] = 'is_image[image]|max_size[image,4096]|mime_in[image,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name       = trim($this->request->getPost('name'));
        $categoryId = (int)$this->request->getPost('category_id');

        $exists = $this->menuModel->where('name', $name)
            ->where('category_id', $categoryId)
            ->where('id !=', $id)->first();

        if ($exists) {
            return redirect()->back()->withInput()->with('error', 'Menu name already exists in this category.');
        }

        $update = [
            'category_id' => $categoryId,
            'name'        => $name,
            'description' => $this->request->getPost('description') ?: null,
            'price'       => (float)$this->request->getPost('price'),
            'status'      => (int)$this->request->getPost('status'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        if ($name !== ($menu['name'] ?? '')) {
            $update['slug'] = $this->makeUniqueSlug($this->slugify($name), (int)$id);
        }

        if ($file && $file->isValid()) {
            $newPath = $this->saveImage($file); // stores under public/storage/uploads/menu
            if (!empty($menu['image_path'])) {
                $this->safeUnlink(FCPATH . $menu['image_path']);
            }
            $update['image_path'] = $newPath;
        }

        try {
            $this->menuModel->update($id, $update);

            // Branches
            $branchIds = $this->sanitizeIds((array)$this->request->getPost('branch_ids'));
            $this->syncBranches($id, $branchIds);

            // Toppings
            $toppingIds = $this->sanitizeIds((array)$this->request->getPost('topping_ids'));
            $this->syncToppings($id, $toppingIds);

            // Sizes
            $sizePayload = $this->parseSizesFromRequest();
            $this->syncSizes($id, $sizePayload);

        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/menus')->with('success', 'Menu updated successfully.');
    }

    /** Delete */
    public function delete($id)
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            return redirect()->to('admin/menus')->with('error', 'Menu not found.');
        }

        try {
            if (!empty($menu['image_path'])) {
                $this->safeUnlink(FCPATH . $menu['image_path']);
            }

            // Clean related rows (menu_branches has no FK cascade)
            $this->menuBranchModel->where('menu_id', $id)->delete();
            $this->menuSizeModel->where('menu_id', $id)->delete();
            $this->menuToppingModel->where('menu_id', $id)->delete();

            $this->menuModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('admin/menus')->with('error', 'Delete failed: '.$e->getMessage());
        }

        return redirect()->to('admin/menus')->with('success', 'Menu deleted successfully.');
    }

    /** Bulk delete */
    public function bulkDelete()
    {
        $ids = $this->sanitizeIds((array)$this->request->getPost('ids'));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'No menus selected.');
        }

        $imgs = $this->menuModel->select('id, image_path')->whereIn('id', $ids)->findAll();
        foreach ($imgs as $row) {
            if (!empty($row['image_path'])) {
                $this->safeUnlink(FCPATH . $row['image_path']);
            }
        }

        try {
            $this->menuBranchModel->whereIn('menu_id', $ids)->delete();
            $this->menuSizeModel->whereIn('menu_id', $ids)->delete();
            $this->menuToppingModel->whereIn('menu_id', $ids)->delete();
            $this->menuModel->whereIn('id', $ids)->delete();
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error', 'Bulk delete failed: '.$e->getMessage());
        }

        return redirect()->to(site_url('admin/menus'))
            ->with('success', count($ids) . ' menu item(s) deleted.');
    }

    /* ---------- helpers ---------- */

    private function slugify(string $s): string
    {
        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
        return trim($s, '-') ?: 'menu';
    }

    private function makeUniqueSlug(string $base, int $ignoreId = 0): string
    {
        $slug = $base; $n = 2;
        while (true) {
            $b = $this->menuModel->where('slug', $slug);
            if ($ignoreId > 0) $b->where('id !=', $ignoreId);
            if ($b->countAllResults() === 0) return $slug;
            $slug = $base.'-'.$n++;
        }
    }

    /** store under public/storage/uploads/menu */
    private function saveImage(\CodeIgniter\HTTP\Files\UploadedFile $file): string
    {
        $dir = FCPATH . 'storage/uploads/menu';
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $ext   = $file->getClientExtension() ?: $file->getExtension();
        $fname = time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
        $file->move($dir, $fname, true);

        return 'storage/uploads/menu/' . $fname; // relative path to serve via base_url()
    }

    private function safeUnlink(string $path): void
    {
        if (is_file($path) && str_starts_with($path, FCPATH)) {
            @unlink($path);
        }
    }

    private function sanitizeIds(array $ids): array
    {
        $clean = array_values(array_filter(array_map('intval', $ids), static fn($v)=>$v>0));
        return array_values(array_unique($clean));
    }

    /** Many-to-many sync for branches */
    private function syncBranches(int $menuId, array $newBranchIds): void
    {
        $existing = $this->menuBranchModel
            ->where('menu_id', $menuId)
            ->findColumn('branch_id') ?? [];
        $existing = $this->sanitizeIds($existing);

        $toInsert = array_values(array_diff($newBranchIds, $existing));
        $toDelete = array_values(array_diff($existing, $newBranchIds));

        if (!empty($toInsert)) {
            $batch = array_map(fn($bid)=>['menu_id'=>$menuId, 'branch_id'=>$bid], $toInsert);
            $this->menuBranchModel->insertBatch($batch);
        }
        if (!empty($toDelete)) {
            $this->menuBranchModel->where('menu_id', $menuId)->whereIn('branch_id', $toDelete)->delete();
        }
    }

    /** Sizes: parse payload from request */
    private function parseSizesFromRequest(): array
    {
        $in   = (array)$this->request->getPost('sizes');
        $ids  = (array)($in['id'] ?? []);
        $lbls = (array)($in['label'] ?? []);
        $prs  = (array)($in['price'] ?? []);
        $sts  = (array)($in['status'] ?? []);
        $srt  = (array)($in['sort_order'] ?? []);

        $rows = [];
        $n = max(count($lbls), count($prs), count($ids));
        for ($i=0; $i<$n; $i++) {
            $label = trim($lbls[$i] ?? '');
            $price = (string)($prs[$i] ?? '');
            if ($label === '' || $price === '') continue;
            $rows[] = [
                'id'         => (int)($ids[$i] ?? 0),
                'label'      => $label,
                'price'      => (float)$price,
                'status'     => (int)($sts[$i] ?? 1),
                'sort_order' => (int)($srt[$i] ?? 0),
            ];
        }
        return $rows;
    }

    /** Sizes: insert batch for new menu */
    private function insertSizes(int $menuId, array $rows): void
    {
        if (empty($rows)) return;
        $batch = [];
        foreach ($rows as $r) {
            $batch[] = [
                'menu_id'    => $menuId,
                'label'      => $r['label'],
                'price'      => $r['price'],
                'status'     => $r['status'],
                'sort_order' => $r['sort_order'],
            ];
        }
        if (!empty($batch)) $this->menuSizeModel->insertBatch($batch);
    }

    /** Sizes: upsert + delete missing */
    private function syncSizes(int $menuId, array $rows): void
    {
        $existing = $this->menuSizeModel->where('menu_id', $menuId)->findAll();
        $byId = [];
        foreach ($existing as $e) $byId[(int)$e['id']] = $e;

        $keepIds = [];
        foreach ($rows as $r) {
            $rid = (int)$r['id'];
            if ($rid > 0 && isset($byId[$rid])) {
                $this->menuSizeModel->update($rid, [
                    'label'      => $r['label'],
                    'price'      => $r['price'],
                    'status'     => $r['status'],
                    'sort_order' => $r['sort_order'],
                ]);
                $keepIds[] = $rid;
            } else {
                $this->menuSizeModel->insert([
                    'menu_id'    => $menuId,
                    'label'      => $r['label'],
                    'price'      => $r['price'],
                    'status'     => $r['status'],
                    'sort_order' => $r['sort_order'],
                ]);
                $keepIds[] = (int)$this->menuSizeModel->getInsertID();
            }
        }

        $toDelete = array_diff(array_keys($byId), $keepIds);
        if (!empty($toDelete)) {
            $this->menuSizeModel->where('menu_id', $menuId)->whereIn('id', $toDelete)->delete();
        }
    }

    /** Toppings: many-to-many sync */
    private function syncToppings(int $menuId, array $newToppingIds): void
    {
        $existing = $this->menuToppingModel->where('menu_id',$menuId)->findColumn('topping_id') ?? [];
        $existing = $this->sanitizeIds($existing);

        $toInsert = array_values(array_diff($newToppingIds, $existing));
        $toDelete = array_values(array_diff($existing, $newToppingIds));

        if (!empty($toInsert)) {
            $batch = array_map(fn($tid)=>['menu_id'=>$menuId, 'topping_id'=>$tid, 'status'=>1], $toInsert);
            $this->menuToppingModel->insertBatch($batch);
        }
        if (!empty($toDelete)) {
            $this->menuToppingModel->where('menu_id',$menuId)->whereIn('topping_id',$toDelete)->delete();
        }
    }
}
