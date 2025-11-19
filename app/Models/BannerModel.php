<?php
namespace App\Models;

use CodeIgniter\Model;

class BannerModel extends Model
{
    protected $table         = 'banners';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useSoftDeletes= false;
    protected $allowedFields = [
        'title','subtitle','image_path','cta_text','cta_url',
        'status','sort_order','starts_at','ends_at',
        'placement', // NEW: where to show (home_hero, home_ad, home_news)
    ];

    protected $validationRules = [
        'title'     => 'required|min_length[2]|max_length[120]',
        'subtitle'  => 'permit_empty|max_length[160]',
        'image_path'=> 'permit_empty|max_length[255]',
        'cta_text'  => 'permit_empty|max_length[50]',
        'cta_url'   => 'permit_empty|valid_url_strict|max_length[255]',
        'status'    => 'required|in_list[0,1]',
        'sort_order'=> 'permit_empty|integer',
        'starts_at' => 'permit_empty|valid_date[Y-m-d H:i:s]',
        'ends_at'   => 'permit_empty|valid_date[Y-m-d H:i:s]',
        'placement' => 'required|in_list[home_hero,home_ad,home_news]',
    ];

    protected $validationMessages = [
        'placement' => [
            'in_list' => 'Invalid placement selected.',
        ],
    ];

    /** Active now (status=1 and within schedule window). */
    public function scopeActiveNow()
    {
        $now = date('Y-m-d H:i:s');
        return $this->where('status', 1)
            ->groupStart()
                ->where('starts_at IS NULL')
                ->orWhere('starts_at <=', $now)
            ->groupEnd()
            ->groupStart()
                ->where('ends_at IS NULL')
                ->orWhere('ends_at >=', $now)
            ->groupEnd();
    }

    /** Convenience: fetch banners for a placement, active & ordered. */
    public function forPlacement(string $placement): array
    {
        return $this->select('*')
            ->where('placement', $placement)
            ->scopeActiveNow()
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
