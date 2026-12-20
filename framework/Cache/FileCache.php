<?php
declare(strict_types=1);
namespace Forge\Cache;
/** Local single-host cache. Do not use for shared multi-node state or security decisions. */
final class FileCache {
    public function __construct(private string $directory) { if(!is_dir($directory)) @mkdir($directory,0700,true); }
    private function path(string $key): string { return rtrim($this->directory,'/\\').DIRECTORY_SEPARATOR.hash('sha256',$key).'.cache'; }
    public function get(string $key,mixed $default=null): mixed {
        $path=$this->path($key); if(!is_file($path)) return $default;
        $raw=@file_get_contents($path); $item=$raw===false?false:@unserialize($raw,['allowed_classes'=>false]);
        if(!is_array($item)||!isset($item['expires'])||$item['expires']<time()) { @unlink($path); return $default; }
        return $item['value']??$default;
    }
    public function set(string $key,mixed $value,int $ttl=60): bool {
        $path=$this->path($key); $tmp=$path.'.'.bin2hex(random_bytes(5)).'.tmp';
        $ok=@file_put_contents($tmp,serialize(['expires'=>time()+max(1,$ttl),'value'=>$value]),LOCK_EX)!==false;
        if(!$ok) return false; @chmod($tmp,0600); return @rename($tmp,$path);
    }
    public function delete(string $key): bool { $p=$this->path($key); return !is_file($p)||@unlink($p); }
}
