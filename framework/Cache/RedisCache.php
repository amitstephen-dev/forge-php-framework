<?php
declare(strict_types=1);
namespace Forge\Cache;
use Redis;
use RuntimeException;
/** Optional ext-redis adapter. Keys are namespaced and values are serialized locally. */
final class RedisCache {
    public function __construct(private Redis $redis,private string $prefix='forge:') {}
    public function get(string $key,mixed $default=null): mixed { $v=$this->redis->get($this->prefix.$key); if($v===false) return $default; $out=@unserialize($v,['allowed_classes'=>false]); return $out===false && $v!=='b:0;'?$default:$out; }
    public function set(string $key,mixed $value,int $ttl=60): bool { return $this->redis->setex($this->prefix.$key,max(1,$ttl),serialize($value)); }
    public function delete(string $key): bool { return $this->redis->del($this->prefix.$key)>0; }
}
