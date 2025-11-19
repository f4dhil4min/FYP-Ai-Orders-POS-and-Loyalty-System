<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BannerModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class Banners extends BaseController
{
    /** Placements used across Home & other surfaces (single source of truth) */
    private array $placements = [
        'home_hero' => 'Home • Hero Slider',
        'home_ad'   => 'Home • Ads Rail',
        'home_news' => 'Home • News Card',
    ];

    /** Resolve placement label */
    private function placementName(?string $key): string
    {
        return $this->placements[$key] ?? ucfirst((string) $key ?: '—');
    }

    /** Move uploaded banner image and return relative public path */
    private function saveUploadedImage(?UploadedFile $file): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }
        $ext = strtolower($file->getClientExtension() ?: $file->guessExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $relDir = 'storage/uploads/banners';
        $absDir = rtrim(FCPATH, '/\\') . '/' . $relDir;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }

        $name = 'bnr_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $file->move($absDir, $name);
        return $relDir . '/' . $name;
    }

    /** GET /admin/banners */
    public function index()
    {
        $m = new BannerModel();
        $db = db_connect();

        // Filters (GET)
        $placement = (string) ($this->request->getGet('placement') ?? '');
        $q         = trim((string) ($this->request->getGet('q') ?? ''));
        $statusRaw = (string) ($this->request->getGet('status') ?? '');     // '1'|'0'|''
        $state     = (string) ($this->request->getGet('state') ?? '');      // 'active'|'disabled'|'scheduled'|'ended'|''
        $from      = (string) ($this->request->getGet('from') ?? '');       // YYYY-MM-DD
        $to        = (string) ($this->request->getGet('to') ?? '');         // YYYY-MM-DD
        $now       = date('Y-m-d H:i:s');

        $b = $m->builder();

        if ($placement !== '') {
            $b->where('placement', $placement);
        }

        if ($q !== '') {
            // group LIKEs so they don't break with other AND filters
            $b->groupStart()
                  ->like('title', $q)
                  ->orLike('subtitle', $q)
              ->groupEnd();
        }

        // Raw boolean status (enabled/disabled)
        if ($statusRaw !== '' && ($statusRaw === '0' || $statusRaw === '1')) {
            $b->where('status', (int) $statusRaw);
        }

        // High-level computed "state" filter (active, scheduled, ended)
        if ($state !== '') {
            switch ($state) {
                case 'active':
                    $b->where('status', 1)
                      ->groupStart()
                        ->where('start_at <=', $now)
                        ->orWhere('start_at IS NULL', null, false)
                      ->groupEnd()
                      ->groupStart()
                        ->where('end_at >=', $now)
                        ->orWhere('end_at IS NULL', null, false)
                      ->groupEnd();
                    break;

                case 'scheduled':
                    $b->where('status', 1)
                      ->where('start_at >', $now);
                    break;

                case 'ended':
                    $b->where('status', 1)
                      ->where('end_at <', $now);
                    break;

                case 'disabled':
                    $b->where('status', 0);
                    break;
            }
        }

        // Date window (inclusive)
        if ($from !== '') {
            $b->where('COALESCE(start_at, created_at) >=', $from . ' 00:00:00');
        }
        if ($to !== '') {
            $b->where('COALESCE(end_at, "9999-12-31 23:59:59") <=', $to . ' 23:59:59');
        }

        $banners = $b->orderBy('placement', 'ASC')
                     ->orderBy('sort_order', 'ASC')
                     ->orderBy('id', 'DESC')
                     ->get()->getResultArray();

        // Quick counters (unfiltered)
        $counts = [
            'all' => (int) $db->table('banners')->countAllResults(),
            'act' => (int) $db->table('banners')->where('status', 1)->countAllResults(),
            'off' => (int) $db->table('banners')->where('status', 0)->countAllResults(),
        ];

        return view('admin/banners/index', [
            'banners'    => $banners,
            'placements' => $this->placements,
            'placement'  => $placement,
            'q'          => $q,
            'status'     => $statusRaw,
            'state'      => $state,
            'from'       => $from,
            'to'         => $to,
            'counts'     => $counts,
        ]);
    }

    /** GET /admin/banners/create */
    public function create()
    {
        return view('admin/banners/form', [
            'banner'     => null,
            'placements' => $this->placements,
        ]);
    }

    /** POST /admin/banners/store */
    public function store()
    {
        $m = new BannerModel();

        $imgPath = $this->saveUploadedImage($this->request->getFile('image'));

        // Allow both new (button_*) and legacy (cta_/link_) field names from the form
        $btnText = (string) ($this->request->getPost('button_text') ?? $this->request->getPost('cta_label') ?? '');
        $btnUrl  = (string) ($this->request->getPost('button_url')  ?? $this->request->getPost('link_url')  ?? '');

        // Next sort order within placement
        $placement = (string) $this->request->getPost('placement');
        $row       = $m->selectMax('sort_order')->where('placement', $placement)->get()->getFirstRow('array');
        $nextSort  = (int) ($row['sort_order'] ?? 0) + 1;

        $data = [
            'placement'  => $placement,
            'title'      => (string) $this->request->getPost('title'),
            'subtitle'   => (string) $this->request->getPost('subtitle'),
            'image_path' => $imgPath,
            'link_url'   => $btnUrl,
            'cta_label'  => $btnText,
            'status'     => (int) ($this->request->getPost('status') ? 1 : 0),
            'start_at'   => $this->request->getPost('start_at') ?: null,
            'end_at'     => $this->request->getPost('end_at')   ?: null,
            'sort_order' => $nextSort,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if (!$m->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Failed to save banner.');
        }
        return redirect()->to(site_url('admin/banners'))->with('success', 'Banner created.');
    }

    /** GET /admin/banners/{id}/edit */
    public function edit(int $id)
    {
        $m = new BannerModel();
        $banner = $m->find($id);
        if (!$banner) {
            return redirect()->to(site_url('admin/banners'))->with('error', 'Banner not found.');
        }

        return view('admin/banners/form', [
            'banner'     => $banner,
            'placements' => $this->placements,
        ]);
    }

    /** POST /admin/banners/{id}/update */
    public function update(int $id)
    {
        $m = new BannerModel();
        $banner = $m->find($id);
        if (!$banner) {
            return redirect()->to(site_url('admin/banners'))->with('error', 'Banner not found.');
        }

        $imgPath = $this->saveUploadedImage($this->request->getFile('image')) ?: ($banner['image_path'] ?? null);

        $btnText = (string) ($this->request->getPost('button_text') ?? $this->request->getPost('cta_label') ?? '');
        $btnUrl  = (string) ($this->request->getPost('button_url')  ?? $this->request->getPost('link_url')  ?? '');

        $data = [
            'placement'  => (string) $this->request->getPost('placement'),
            'title'      => (string) $this->request->getPost('title'),
            'subtitle'   => (string) $this->request->getPost('subtitle'),
            'image_path' => $imgPath,
            'link_url'   => $btnUrl,
            'cta_label'  => $btnText,
            'status'     => (int) ($this->request->getPost('status') ? 1 : 0),
            'start_at'   => $this->request->getPost('start_at') ?: null,
            'end_at'     => $this->request->getPost('end_at')   ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if (!$m->update($id, $data)) {
            return redirect()->back()->withInput()->with('error', 'Update failed.');
        }
        return redirect()->to(site_url('admin/banners'))->with('success', 'Banner updated.');
    }

    /** POST /admin/banners/{id}/delete */
    public function delete(int $id)
    {
        $m = new BannerModel();
        $m->delete($id);
        return redirect()->to(site_url('admin/banners'))->with('success', 'Banner deleted.');
    }

    /** POST /admin/banners/toggle/{id} */
    public function toggle(int $id)
    {
        $m = new BannerModel();
        $b = $m->find($id);
        if ($b) {
            $m->update($id, [
                'status'     => (int) !((int) ($b['status'] ?? 0)),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to(site_url('admin/banners'));
    }

    /** POST /admin/banners/reorder */
    public function reorder()
    {
        // Expect order[]=id1&order[]=id2...
        $ids       = (array) ($this->request->getPost('order') ?? []);
        $placement = (string) ($this->request->getPost('placement') ?? '');

        if (!$ids) {
            return redirect()->back()->with('error', 'Nothing to reorder.');
        }

        $m = new BannerModel();
        $sort = 1;
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) continue;

            // Optional: ensure we only reorder within placement if provided
            if ($placement !== '') {
                $row = $m->select('id')->where('id', $id)->where('placement', $placement)->get()->getFirstRow();
                if (!$row) continue;
            }

            $m->update($id, [
                'sort_order' => $sort++,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->back()->with('success', 'Order updated.');
    }

    /**
     * Optional JSON feed for Home:
     * Returns {hero:[], ads:[], news:[]}, only active items.
     * Requires BannerModel::forPlacement($key) to implement active filtering.
     */
    public function feed()
    {
        $m = new BannerModel();
        return $this->response->setJSON([
            'hero' => $m->forPlacement('home_hero'),
            'ads'  => $m->forPlacement('home_ad'),
            'news' => $m->forPlacement('home_news'),
        ]);
    }
}
