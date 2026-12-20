<?php
declare(strict_types=1);
namespace Forge\Security;
use Redis;
/** Atomic fixed-window limiter for multi-worker/multi-node deployments. */
final class RedisRateLimiter {
    public function __construct(private Redis $redis,private string $prefix='forge:rl:') {}
    public function hit(string $key,int $limit=60,int $window=60): bool {
        $key=$this->prefix.hash('sha256',$key); $count=$this->redis->incr($key);
        if($count===1) $this->redis->expire($key,max(1,$window));
        return $count<=max(1,$limit);
    }
}
