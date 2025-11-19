<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Services\BranchCode;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;

class BranchController extends BaseController
{
    protected BranchModel $branchModel;
    protected BranchCode $codeSvc;

    public function __construct()
    {
        $this->branchModel = new BranchModel();
        $this->codeSvc     = new BranchCode();
    }

    public function index()
    {
        $branches = $this->branchModel
            ->orderBy('state', 'ASC')
            ->orderBy('code',  'ASC')
            ->orderBy('name',  'ASC')
            ->findAll();

        return view('admin/branches/list', [
            'title'    => 'Branch Management',
            'branches' => $branches,
        ]);
    }

    public function create()
    {
        $state    = trim((string)($this->request->getGet('state') ?? ''));
        $nextCode = $state !== '' ? $this->codeSvc->previewNextCode($state) : null;

        return view('admin/branches/create', [
            'title'    => 'Add New Branch',
            'state'    => $state,
            'nextCode' => $nextCode,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'    => 'required|min_length[2]|max_length[100]',
            'state'   => 'required|max_length[100]',
            'phone'   => 'permit_empty|max_length[30]',
            'address' => 'permit_empty|max_length[255]',
            'status'  => 'required|in_list[0,1]',

            // coords are optional; if present we validate as numeric here lightly
            'lat'       => 'permit_empty|numeric',
            'lng'       => 'permit_empty|numeric',
            'latitude'  => 'permit_empty|numeric',
            'longitude' => 'permit_empty|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name  = trim((string)$this->request->getPost('name'));
        $state = trim((string)$this->request->getPost('state'));
        $slug  = $this->makeUniqueSlug($this->slugify($name . '-' . $state));

        $data = [
            'name'       => $name,
            'state'      => $state,
            'phone'      => $this->request->getPost('phone') ?: null,
            'address'    => $this->request->getPost('address') ?: null,
            'status'     => (int)$this->request->getPost('status'),
            'slug'       => $slug,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        // ---- Optional coordinates (lat/lng OR latitude/longitude) ----
        $coords = $this->normalizeCoordsFromPost();
        $this->applyCoordsToData($data, $coords); // only sets if columns exist & values valid

        try {
            $id = $this->codeSvc->insertWithAutoCode($data);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/branches')->with('success', 'Branch added successfully (ID '.$id.').');
    }

    public function edit($id)
    {
        $branch = $this->branchModel->find($id);
        if (!$branch) return redirect()->to('admin/branches')->with('error', 'Branch not found.');

        $predicted = $this->codeSvc->previewNextCode((string)$branch['state']);

        return view('admin/branches/edit', [
            'title'     => 'Edit Branch',
            'branch'    => $branch,
            'nextCode'  => $predicted,
        ]);
    }

    public function update($id)
    {
        $branch = $this->branchModel->find($id);
        if (!$branch) return redirect()->to('admin/branches')->with('error', 'Branch not found.');

        $rules = [
            'name'    => 'required|min_length[2]|max_length[100]',
            'state'   => 'required|max_length[100]',
            'phone'   => 'permit_empty|max_length[30]',
            'address' => 'permit_empty|max_length[255]',
            'status'  => 'required|in_list[0,1]',

            'lat'       => 'permit_empty|numeric',
            'lng'       => 'permit_empty|numeric',
            'latitude'  => 'permit_empty|numeric',
            'longitude' => 'permit_empty|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name  = trim((string)$this->request->getPost('name'));
        $state = trim((string)$this->request->getPost('state'));

        $update = [
            'name'       => $name,
            'state'      => $state,
            'phone'      => $this->request->getPost('phone') ?: null,
            'address'    => $this->request->getPost('address') ?: null,
            'status'     => (int)$this->request->getPost('status'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        // slug refresh if name/state changed
        if ($name !== ($branch['name'] ?? '') || $state !== ($branch['state'] ?? '')) {
            $update['slug'] = $this->makeUniqueSlug($this->slugify($name . '-' . $state), (int)$id);
        }

        // coords (optional)
        $coords = $this->normalizeCoordsFromPost();
        $this->applyCoordsToData($update, $coords);

        try {
            // If state changed, regenerate the code atomically
            if ($state !== (string)($branch['state'] ?? '')) {
                $newCode = $this->codeSvc->regenerateCodeForBranch((int)$id, $state);
                $update['code'] = $newCode;
            }
            $this->branchModel->update($id, $update);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/branches')->with('success', 'Branch updated successfully.');
    }

    public function delete($id)
    {
        $branch = $this->branchModel->find($id);
        if (!$branch) return redirect()->to('admin/branches')->with('error', 'Branch not found.');
        try {
            $this->branchModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('admin/branches')->with('error', 'Delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/branches')->with('success', 'Branch deleted successfully.');
    }

    public function bulkDelete()
    {
        $ids = (array)$this->request->getPost('ids');
        $ids = array_values(array_filter(array_map('intval', $ids), static fn($v)=>$v>0));
        if (!$ids) return redirect()->back()->with('error', 'No branches selected.');
        try {
            $this->branchModel->whereIn('id', $ids)->delete();
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error', 'Bulk delete failed: '.$e->getMessage());
        }
        return redirect()->to(site_url('admin/branches'))->with('success', count($ids).' branch(es) deleted.');
    }

    /** JSON: GET /admin/branches/preview-code?state=Kuala%20Lumpur */
    public function previewCode()
    {
        $state = (string)$this->request->getGet('state');
        $code  = $state ? $this->codeSvc->previewNextCode($state) : null;
        return $this->response->setJSON(['code' => $code]);
    }

    // -------------------- helpers --------------------

    private function slugify(string $s): string
    {
        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
        $s = trim($s, '-');
        return $s ?: 'branch';
    }

    private function makeUniqueSlug(string $base, int $ignoreId = 0): string
    {
        $slug = $base; $n = 2;
        while (true) {
            $b = $this->branchModel->where('slug', $slug);
            if ($ignoreId > 0) $b->where('id !=', $ignoreId);
            if ($b->countAllResults() === 0) return $slug;
            $slug = $base.'-'.$n++;
        }
    }

    /** Return ['lat'=>?float, 'lng'=>?float] from POST (accepts lat/lng or latitude/longitude) */
    private function normalizeCoordsFromPost(): array
    {
        // accept either field names
        $latRaw = (string)($this->request->getPost('lat') ?? $this->request->getPost('latitude') ?? '');
        $lngRaw = (string)($this->request->getPost('lng') ?? $this->request->getPost('longitude') ?? '');

        $lat = $this->parseCoord($latRaw, 'lat');
        $lng = $this->parseCoord($lngRaw, 'lng');

        // if only one provided, require both to avoid half-coordinates
        if ($lat === null || $lng === null) {
            return ['lat' => null, 'lng' => null];
        }
        return ['lat' => $lat, 'lng' => $lng];
    }

    /** Parse and range-check lat/lng; returns float with 6dp or null if invalid/empty */
    private function parseCoord(?string $v, string $which): ?float
    {
        $t = trim((string)$v);
        if ($t === '') return null;
        // allow comma decimals
        $t = str_replace(',', '.', $t);
        if (!is_numeric($t)) return null;
        $n = (float)$t;
        if ($which === 'lat' && ($n < -90 || $n > 90))   return null;
        if ($which === 'lng' && ($n < -180 || $n > 180)) return null;
        return round($n, 6);
    }

    /** Apply coords to $data respecting whichever columns exist: lat/lng or latitude/longitude */
    private function applyCoordsToData(array &$data, array $coords): void
    {
        if ($coords['lat'] === null || $coords['lng'] === null) return;

        $db = Database::connect();
        $hasLat  = $this->hasCol($db, 'branches', 'lat');
        $hasLng  = $this->hasCol($db, 'branches', 'lng');
        $hasLat2 = $this->hasCol($db, 'branches', 'latitude');
        $hasLng2 = $this->hasCol($db, 'branches', 'longitude');

        if ($hasLat && $hasLng) {
            $data['lat'] = $coords['lat'];
            $data['lng'] = $coords['lng'];
        } elseif ($hasLat2 && $hasLng2) {
            $data['latitude']  = $coords['lat'];
            $data['longitude'] = $coords['lng'];
        }
        // if neither pair exists, we silently skip (so save doesn’t fail)
    }

    private function hasCol($db, string $table, string $col): bool
{
    $cols = array_map('strtolower', $db->getFieldNames($table) ?: []);
    return in_array(strtolower($col), $cols, true);
}

private function stripNullCoords(array &$data): void
{
    foreach (['lat','lng','latitude','longitude'] as $k) {
        if (array_key_exists($k, $data) && $data[$k] === null) unset($data[$k]);
    }
}


}
