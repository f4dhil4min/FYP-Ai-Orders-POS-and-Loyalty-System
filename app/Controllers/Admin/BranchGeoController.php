<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class BranchGeoController extends BaseController
{
    /** Max rows per call (keep polite to OSM) */
    private int $batch = 40;

    private function client()
    {
        return \Config\Services::curlrequest([
            'timeout' => 12,
            'headers' => [
                'User-Agent'       => $this->userAgent(),
                'Accept'           => 'application/json',
                'Accept-Language'  => 'en-MY,en;q=0.8',
            ],
        ]);
    }

    private function userAgent(): string
    {
        // Nominatim policy: real UA with contact
        return getenv('GEO_USER_AGENT') ?: 'AiOrders/1.0 (+admin@example.com)';
    }

    private function endpoint(): string
    {
        return rtrim(getenv('GEO_NOMINATIM_URL') ?: 'https://nominatim.openstreetmap.org/search', '/');
    }

    /** GET /admin/branches/geocode-missing */
    public function geocodeMissing()
    {
        $db = Database::connect();

        [$latCol, $lngCol] = $this->coordColumns($db);
        if (!$latCol || !$lngCol) {
            return $this->failJson(
                "branches table has no geo columns. Add DECIMAL columns 'lat' & 'lng' (or 'latitude' & 'longitude') first."
            );
        }

        // Build SELECT fields (only those that exist)
        $cols = ['id','name'];
        foreach (['address','city','state','postcode'] as $c) {
            if ($this->hasCol($db, 'branches', $c)) $cols[] = $c;
        }

        // Rows missing coords: NULL or numeric zero (and tolerate empty-string if host coerced)
        $missing = $db->table('branches')->select(implode(',', $cols))
            ->groupStart()
                ->where("$latCol IS NULL", null, false)
                ->orWhere("$lngCol IS NULL", null, false)
                ->orWhere("$latCol = 0", null, false)
                ->orWhere("$lngCol = 0", null, false)
                ->orWhere("$latCol = ''", null, false)
                ->orWhere("$lngCol = ''", null, false)
            ->groupEnd()
            ->limit($this->batch)
            ->get()->getResultArray();

        if (!$missing) {
            return $this->respondJson(['ok' => true, 'done' => 0, 'msg' => 'Nothing to geocode']);
        }

        $done = 0; $skipped = 0; $errors = 0;
        foreach ($missing as $r) {
            $id = (int)$r['id'];
            $q  = $this->buildQuery($r);

            try {
                $res = $this->client()->get($this->endpoint(), [
                    'query' => [
                        'q'              => $q,
                        'format'         => 'json',
                        'limit'          => 1,
                        'addressdetails' => 0,
                        'countrycodes'   => 'my', // Malaysia
                    ],
                ]);

                if ($res->getStatusCode() === 200) {
                    $data = json_decode($res->getBody() ?? '[]', true) ?: [];
                    if (!empty($data[0]['lat']) && !empty($data[0]['lon'])) {
                        $lat = round((float)$data[0]['lat'], 6);
                        $lng = round((float)$data[0]['lon'], 6);

                        $db->table('branches')->where('id', $id)->update([
                            $latCol => $lat,
                            $lngCol => $lng,
                        ]);
                        $done++;
                    } else {
                        $skipped++;
                    }
                } else {
                    $errors++;
                }
            } catch (\Throwable $e) {
                $errors++;
            }

            // Courtesy to Nominatim: ~1.1s + small jitter
            usleep(1100000 + random_int(0, 150000));
        }

        return $this->respondJson([
            'ok'      => true,
            'done'    => $done,
            'skipped' => $skipped,
            'errors'  => $errors,
            'hint'    => 'Reload this endpoint again until done=0',
        ]);
    }

    /** POST /admin/branches/geocode-one/{id} */
    public function geocodeOne(int $id)
    {
        $db = Database::connect();

        [$latCol, $lngCol] = $this->coordColumns($db);
        if (!$latCol || !$lngCol) {
            return $this->failJson("branches table has no geo columns.", 400);
        }

        $cols = ['id','name'];
        foreach (['address','city','state','postcode'] as $c) {
            if ($this->hasCol($db, 'branches', $c)) $cols[] = $c;
        }

        $row = $db->table('branches')->select(implode(',', $cols))
            ->where('id', $id)->get()->getRowArray();

        if (!$row) return $this->failJson('Branch not found', 404);

        $q = $this->buildQuery($row);

        try {
            $res = $this->client()->get($this->endpoint(), [
                'query' => [
                    'q'              => $q,
                    'format'         => 'json',
                    'limit'          => 1,
                    'addressdetails' => 0,
                    'countrycodes'   => 'my',
                ],
            ]);

            if ($res->getStatusCode() !== 200) {
                return $this->failJson('Geocode request failed', $res->getStatusCode());
            }

            $data = json_decode($res->getBody() ?? '[]', true) ?: [];
            if (empty($data[0]['lat']) || empty($data[0]['lon'])) {
                return $this->failJson('No match for that branch');
            }

            $lat = round((float)$data[0]['lat'], 6);
            $lng = round((float)$data[0]['lon'], 6);
            $db->table('branches')->where('id', $id)->update([$latCol => $lat, $lngCol => $lng]);

            return $this->respondJson(['ok' => true, 'lat' => $lat, 'lng' => $lng]);
        } catch (\Throwable $e) {
            return $this->failJson('Error: '.$e->getMessage(), 500);
        }
    }

    /* ---------------- helpers ---------------- */

    private function coordColumns($db): array
    {
        $latCol = null; $lngCol = null;
        if ($this->hasCol($db, 'branches', 'lat') && $this->hasCol($db, 'branches', 'lng')) {
            $latCol = 'lat'; $lngCol = 'lng';
        } elseif ($this->hasCol($db, 'branches', 'latitude') && $this->hasCol($db, 'branches', 'longitude')) {
            $latCol = 'latitude'; $lngCol = 'longitude';
        }
        return [$latCol, $lngCol];
    }

    private function hasCol($db, string $table, string $col): bool
    {
        return $db->query("SHOW COLUMNS FROM {$table} LIKE '{$col}'")->getNumRows() > 0;
    }

    private function buildQuery(array $r): string
    {
        // Prefer detailed address; fallbacks still often work
        $parts = [];
        foreach (['name','address','city','state','postcode'] as $k) {
            if (!empty($r[$k])) $parts[] = (string)$r[$k];
        }
        $parts[] = 'Malaysia';
        return trim(implode(' ', $parts));
    }

    private function respondJson(array $payload, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    private function failJson(string $msg, int $status = 400): ResponseInterface
    {
        return $this->respondJson(['ok' => false, 'msg' => $msg], $status);
    }
}
