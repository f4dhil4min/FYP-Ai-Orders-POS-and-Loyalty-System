<?php

namespace App\Models;

use CodeIgniter\Model;

class UserSettingsModel extends Model
{
    protected $table            = 'user_settings';
    protected $primaryKey       = 'user_id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'user_id','push','order_updates','promos','location',
        'store_suggestions','dark_mode','language','text_scale'
    ];

    /** UI->DB key map */
    private array $map = [
        'push_notifications'      => 'push',
        'notify_order_updates'    => 'order_updates',
        'notify_promos'           => 'promos',
        'location_enabled'        => 'location',
        'smart_store_suggestions' => 'store_suggestions',
        'dark_mode'               => 'dark_mode',
        'language'                => 'language',
        'text_scale_pct'          => 'text_scale', // pct→ratio (÷100)
    ];

    /** Ensure row exists; return merged + UI-friendly keys */
    public function getForUser(int $userId): array
    {
        $row = $this->find($userId);
        if (!$row) {
            $row = [
                'user_id'          => $userId,
                'push'             => 1,
                'order_updates'    => 1,
                'promos'           => 1,
                'location'         => 1,
                'store_suggestions'=> 1,
                'dark_mode'        => 0,
                'language'         => 'English',
                'text_scale'       => 1.00,
            ];
            $this->insert($row, false);
        }

        // add UI names
        $ui = [
            'push_notifications'      => (int)$row['push'],
            'notify_order_updates'    => (int)$row['order_updates'],
            'notify_promos'           => (int)$row['promos'],
            'location_enabled'        => (int)$row['location'],
            'smart_store_suggestions' => (int)$row['store_suggestions'],
            'dark_mode'               => (int)$row['dark_mode'],
            'language'                => (string)$row['language'],
            'text_scale_pct'          => (int)round(((float)$row['text_scale']) * 100),
        ];

        return array_merge($row, $ui);
    }

    /** Bulk save from UI keys */
    public function saveBulk(int $userId, array $uiData): bool
    {
        $dbData = $this->translateToDb($uiData);
        // ensure row exists
        $this->getForUser($userId);

        return (bool) $this->update($userId, $dbData);
    }

    /** Toggle/set a single key using UI name */
    public function setKey(int $userId, string $uiKey, $value): bool
    {
        if (!array_key_exists($uiKey, $this->map)) return false;

        $dbKey = $this->map[$uiKey];
        $dbVal = $this->normalizeValue($dbKey, $value);

        $this->getForUser($userId);
        return (bool) $this->update($userId, [$dbKey => $dbVal]);
    }

    /** Translate UI keys to DB columns */
    private function translateToDb(array $uiData): array
    {
        $out = [];
        foreach ($uiData as $k => $v) {
            if (!array_key_exists($k, $this->map)) continue;
            $dbKey = $this->map[$k];
            $out[$dbKey] = $this->normalizeValue($dbKey, $v);
        }
        return $out;
    }

    /** Coerce types & convert pct → ratio */
    private function normalizeValue(string $dbKey, $value)
    {
        switch ($dbKey) {
            case 'push':
            case 'order_updates':
            case 'promos':
            case 'location':
            case 'store_suggestions':
            case 'dark_mode':
                return (int) (in_array($value, [1,'1',true,'true','on','yes'], true) ? 1 : 0);

            case 'text_scale':
                // UI sends 80–130 (percent)
                $pct = max(80, min(130, (int)$value));
                return $pct / 100.0;

            case 'language':
                $allow = ['English','Bahasa Melayu','中文'];
                return in_array($value, $allow, true) ? $value : 'English';

            default:
                return $value;
        }
    }
}
