<?php
declare(strict_types=1);

namespace App\Services;

use Config\Database;
use CodeIgniter\Database\BaseConnection;

class BranchCode
{
    private const MAX_SUFFIX = 9999; // 0001..9999

    /** Prefer state_codes table; fallback to first 3 letters uppercased. */
    public function prefixForState(string $state, ?BaseConnection $db = null): string
    {
        $db = $db ?: Database::connect();
        $state = trim($state);

        if ($state !== '') {
            // Case-insensitive exact match (rely on column collation)
            $row = $db->table('state_codes')->select('code')
                ->where('state', $state)->get()->getFirstRow('array');
            if ($row && !empty($row['code'])) {
                return strtoupper(substr($row['code'], 0, 3));
            }
        }

        // Fallback from text safely
        $letters = strtoupper(preg_replace('~[^A-Z]~', '', mb_substr($state, 0, 3)));
        return str_pad($letters ?: 'UNK', 3, 'X');
    }

    /** Format "ABC0001". */
    private function format(string $prefix, int $n): string
    {
        return sprintf('%s%04d', $prefix, $n);
    }

    /**
     * Find the SMALLEST available number (gap fill) for a given prefix.
     * Assumes caller already started a transaction and locked the counter row.
     */
    private function nextAvailableNum(BaseConnection $db, string $prefix): int
    {
        // Get all used suffixes for the prefix, sorted
        $rows = $db->query(
            "SELECT CAST(RIGHT(code,4) AS UNSIGNED) AS n
               FROM branches
              WHERE code LIKE CONCAT(?, '%')
              ORDER BY n ASC",
            [$prefix]
        )->getResultArray();

        $expected = 1;
        foreach ($rows as $r) {
            $n = (int)($r['n'] ?? 0);
            if ($n < 1 || $n > self::MAX_SUFFIX) continue;
            if ($n > $expected) break;     // found a gap at $expected
            if ($n === $expected) $expected++;
        }

        if ($expected > self::MAX_SUFFIX) {
            throw new \RuntimeException('No free branch codes left for prefix ' . $prefix);
        }
        return $expected;
    }

    /** Preview without consuming anything (reads only). */
    public function previewNextCode(string $state): ?string
    {
        $db     = Database::connect();
        $prefix = $this->prefixForState($state, $db);
        $n      = $this->nextAvailableNum($db, $prefix);
        return $this->format($prefix, $n);
    }

    /**
     * Insert a branch and atomically assign a gap-filled code = <PREFIX><NNNN>.
     * Returns inserted ID.
     */
    public function insertWithAutoCode(array $data): int
    {
        $db = Database::connect();
        $db->transException(true)->transStart();

        $prefix = $this->prefixForState((string)($data['state'] ?? ''), $db);

        // Create/lock a single row per prefix to serialize allocations
        $db->query(
            "INSERT INTO branch_code_counters(prefix,last_no) VALUES(?,0)
             ON DUPLICATE KEY UPDATE last_no = last_no",
            [$prefix]
        );
        // Lock that row
        $db->query("SELECT last_no FROM branch_code_counters WHERE prefix=? FOR UPDATE", [$prefix]);

        // Compute smallest available number now that we're serialized
        $n    = $this->nextAvailableNum($db, $prefix);
        $code = $this->format($prefix, $n);

        // Insert branch
        $data['code'] = $code;
        $db->table('branches')->insert($data);
        $id = (int)$db->insertID();

        // Keep last_no monotonic (not required for correctness; useful for ops)
        $db->query(
            "UPDATE branch_code_counters SET last_no = GREATEST(last_no, ?) WHERE prefix=?",
            [$n, $prefix]
        );

        $db->transComplete();
        return $id;
    }

    /**
     * Regenerate code for an existing branch when the state changes.
     * Returns new code.
     */
    public function regenerateCodeForBranch(int $branchId, string $newState): string
    {
        $db = Database::connect();
        $db->transException(true)->transStart();

        $prefix = $this->prefixForState($newState, $db);

        $db->query(
            "INSERT INTO branch_code_counters(prefix,last_no) VALUES(?,0)
             ON DUPLICATE KEY UPDATE last_no = last_no",
            [$prefix]
        );
        $db->query("SELECT last_no FROM branch_code_counters WHERE prefix=? FOR UPDATE", [$prefix]);

        $n    = $this->nextAvailableNum($db, $prefix);
        $code = $this->format($prefix, $n);

        // Update the branch row with the new code
        $db->table('branches')->where('id', $branchId)->update(['code' => $code]);

        $db->query(
            "UPDATE branch_code_counters SET last_no = GREATEST(last_no, ?) WHERE prefix=?",
            [$n, $prefix]
        );

        $db->transComplete();
        return $code;
    }
}
