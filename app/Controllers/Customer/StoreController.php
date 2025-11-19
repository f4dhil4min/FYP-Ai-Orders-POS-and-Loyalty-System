<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use Config\Database;

class StoreController extends BaseController
{
    public function index()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $rows = $this->queryBranches($q);

        return view('customer/pickup_store', [
            'q'         => $q,
            'stores'    => $rows,
            'storeName' => (string) session('pickup_store_name'),
        ]);
    }

    /** AJAX: list by text search */
    public function search()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $rows = $this->queryBranches($q);
        return view('customer/partials/store_list', ['stores' => $rows]);
    }

    /** Nearby by geolocation (lat,lng) + optional text filter */
    public function nearby()
    {
        $lat = (float) ($this->request->getGet('lat') ?? 0);
        $lng = (float) ($this->request->getGet('lng') ?? 0);
        $q   = trim((string) $this->request->getGet('q')); // optional

        if (!$lat && !$lng) {
            return $this->response->setStatusCode(400)->setBody('Missing coordinates');
        }

        $rows = $this->queryNearby($lat, $lng, $q, 24);

        if ($this->request->isAJAX()) {
            return view('customer/partials/store_list', ['stores' => $rows]);
        }

        return view('customer/pickup_store', [
            'q'         => $q,
            'stores'    => $rows,
            'storeName' => (string) session('pickup_store_name'),
        ]);
    }

    /** Canonical action to select a store */
    public function select($id)
    {
        $db  = Database::connect();
        $row = $db->table('branches')
                  ->select('id, name, address')
                  ->where('id', (int) $id)
                  ->get()->getRowArray();

        if (!$row) {
            return redirect()->back()->with('error', 'Store not found.');
        }

        session()->set([
            'pickup_branch_id'  => (int) $row['id'],
            'pickup_store_name' => (string) $row['name'],
        ]);

        return redirect()->to(site_url('app/menu'))->with('success', 'Store selected.');
    }

    /** Legacy alias so /use/{id} keeps working */
    public function use($id)
    {
        return $this->select($id);
    }

    /* ------------------------- helpers & queries ------------------------- */

    private function hasColumn($db, string $table, string $col): bool
    {
        return $db->query("SHOW COLUMNS FROM {$table} LIKE '{$col}'")->getNumRows() > 0;
    }

    private function queryBranches(string $q = ''): array
    {
        $db = Database::connect();

        $hasAddr  = $this->hasColumn($db, 'branches', 'address');
        $hasState = $this->hasColumn($db, 'branches', 'state');
        $hasPhone = $this->hasColumn($db, 'branches', 'phone');
        $hasStat  = $this->hasColumn($db, 'branches', 'status');

        $select = 'b.id, b.name'
                . ($hasState ? ', b.state' : ", '' AS state")
                . ($hasPhone ? ', b.phone' : ", '' AS phone")
                . ($hasAddr  ? ', b.address' : ", '' AS address");

        $qb = $db->table('branches b')->select($select);
        if ($hasStat) $qb->where('b.status', 1);

        if ($q !== '') {
            $qb->groupStart()
                   ->like('b.name', $q);
            if ($hasState) $qb->orLike('b.state', $q);
            if ($hasPhone) $qb->orLike('b.phone', $q);
            if ($hasAddr)  $qb->orLike('b.address', $q);
            $qb->groupEnd();
        }

        return $qb->orderBy('b.name', 'ASC')->limit(50)->get()->getResultArray();
    }

    /**
     * Haversine nearest list ordered by distance.
     * Supports columns: (latitude, longitude) OR (lat, lng).
     * If coordinates are not present, falls back to queryBranches().
     */
    private function queryNearby(float $lat, float $lng, string $q = '', int $limit = 24): array
    {
        $db = Database::connect();

        $latCol = $this->hasColumn($db, 'branches', 'latitude') ? 'latitude'
                : ($this->hasColumn($db, 'branches', 'lat') ? 'lat' : null);
        $lngCol = $this->hasColumn($db, 'branches', 'longitude') ? 'longitude'
                : ($this->hasColumn($db, 'branches', 'lng') ? 'lng' : null);

        if (!$latCol || !$lngCol) {
            // No geo columns yet → fallback to simple list
            return $this->queryBranches($q);
        }

        // Use escaped constants for the user location (Query Builder won't bind into SELECT text)
        $LAT = $db->escape($lat);
        $LNG = $db->escape($lng);

        $hasAddr  = $this->hasColumn($db, 'branches', 'address');
        $hasState = $this->hasColumn($db, 'branches', 'state');
        $hasPhone = $this->hasColumn($db, 'branches', 'phone');
        $hasStat  = $this->hasColumn($db, 'branches', 'status');

        // IMPORTANT: alias to lat/lng (NOT latitude/longitude) so the view detects them
        $select = "
            b.id, b.name
            " . ($hasState ? ", b.state" : ", '' AS state") . "
            " . ($hasPhone ? ", b.phone" : ", '' AS phone") . "
            " . ($hasAddr  ? ", b.address" : ", '' AS address") . ",
            b.{$latCol} AS lat, b.{$lngCol} AS lng,
            (6371 * ACOS(
                COS(RADIANS($LAT)) * COS(RADIANS(b.{$latCol})) *
                COS(RADIANS(b.{$lngCol}) - RADIANS($LNG)) +
                SIN(RADIANS($LAT)) * SIN(RADIANS(b.{$latCol}))
            )) AS distance_km
        ";

        $qb = $db->table('branches b')->select($select, false);
        if ($hasStat) $qb->where('b.status', 1);

        // Must have sensible coordinates (ignore NULL/empty/0)
        $qb->where("b.{$latCol} IS NOT NULL", null, false)
           ->where("b.{$lngCol} IS NOT NULL", null, false)
           ->where("b.{$latCol} <> 0", null, false)
           ->where("b.{$lngCol} <> 0", null, false);

        if ($q !== '') {
            $qb->groupStart()
                   ->like('b.name', $q);
            if ($hasState) $qb->orLike('b.state', $q);
            if ($hasPhone) $qb->orLike('b.phone', $q);
            if ($hasAddr)  $qb->orLike('b.address', $q);
            $qb->groupEnd();
        }

        return $qb->orderBy('distance_km', 'ASC')
                  ->limit($limit)
                  ->get()
                  ->getResultArray();
    }
}
