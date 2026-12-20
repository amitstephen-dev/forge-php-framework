<?php
declare(strict_types=1);
namespace Forge\Security;
/** Explicit permission and tenant boundary checks; callers must supply trusted, server-loaded context. */
final class Authorization {
    public function __construct(private array $permissions=[],private ?string $tenantId=null) {}
    public function allows(string $permission): bool { return in_array($permission,$this->permissions,true) || in_array('*',$this->permissions,true); }
    public function require(string $permission): void { if(!$this->allows($permission)) throw new \RuntimeException('Forbidden',403); }
    public function requireTenant(string $resourceTenantId): void {
        if($this->tenantId===null || $resourceTenantId==='' || !hash_equals($this->tenantId,$resourceTenantId)) throw new \RuntimeException('Forbidden',403);
    }
    public function tenantId(): ?string { return $this->tenantId; }
}
