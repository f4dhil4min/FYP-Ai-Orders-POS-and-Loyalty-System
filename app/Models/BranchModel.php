<?php
declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BranchModel extends Model
{
    protected $table      = 'branches';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    // include both naming schemes; model will only save keys present in data
    protected $allowedFields = [
        'code','name','state','slug','phone','address','status',
        'lat','lng','latitude','longitude',
        'created_at','updated_at'
    ];

    // keep only status cast; casting NULL -> float can throw in some CI4 versions
    protected array $casts = [
        'status' => 'integer',
    ];

    protected $validationRules = [
        'code'      => 'permit_empty|regex_match[/^[A-Z]{3}[0-9]{4}$/]|is_unique[branches.code,id,{id}]',
        'name'      => 'required|string|max_length[100]',
        'state'     => 'permit_empty|string|max_length[100]',
        'slug'      => 'required|string|max_length[120]|is_unique[branches.slug,id,{id}]',
        'phone'     => 'permit_empty|string|max_length[30]',
        'address'   => 'permit_empty|string|max_length[255]',
        'status'    => 'permit_empty|in_list[0,1]',
        // optional numeric coords (either pair)
        'lat'       => 'permit_empty|numeric',
        'lng'       => 'permit_empty|numeric',
        'latitude'  => 'permit_empty|numeric',
        'longitude' => 'permit_empty|numeric',
    ];

    protected $beforeInsert = ['normalize'];
    protected $beforeUpdate = ['normalize'];

    protected function normalize(array $data): array
    {
        if (!isset($data['data'])) return $data;
        $d =& $data['data'];
        if (isset($d['code']))  $d['code']  = strtoupper(trim((string)$d['code']));
        if (isset($d['state'])) $d['state'] = trim((string)$d['state']);
        if (isset($d['slug']))  $d['slug']  = strtolower(trim((string)$d['slug']));
        return $data;
    }

    public function getByCode(string $code): ?array
    {
        return $this->where('code', strtoupper(trim($code)))->first() ?: null;
    }
}
