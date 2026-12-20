<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** Atomic fixed-window limiter using a single MySQL upsert per hit. */
final class RateLimiter {
    public function __construct(private Database $db) {}
    public function hit(string $key,int $limit=60,int $window=60): bool {
        $now=time(); $window=max(1,$window); $limit=max(1,$limit);
        // Evaluate the expiry condition for hits before updating window_start.
        $this->db->run(
            'INSERT INTO rate_limits(rate_key,window_start,hits,expires_at) VALUES(?,?,1,?) '
            .'ON DUPLICATE KEY UPDATE '
            .'hits=IF(window_start + ? <= ?,1,hits+1), '
            .'expires_at=IF(window_start + ? <= ?, ?, expires_at), '
            .'window_start=IF(window_start + ? <= ?, ?, window_start)',
            [$key,$now,$now+$window,$window,$now,$window,$now,$now+$window,$window,$now,$now]
        );
        $row=$this->db->one('SELECT hits FROM rate_limits WHERE rate_key=? LIMIT 1',[$key]);
        return (int)($row['hits']??($limit+1)) <= $limit;
    }
}
