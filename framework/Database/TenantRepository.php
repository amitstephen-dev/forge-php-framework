<?php
declare(strict_types=1);
namespace Forge\Database;
use RuntimeException;
/** Explicit tenant-scoped access. Never accept tenant ID from an untrusted request parameter. */
final class TenantRepository {
 public function __construct(private Database $db,private string $tenantId) { if($tenantId===''||strlen($tenantId)>100)throw new RuntimeException('A valid authenticated tenant ID is required.'); }
 public function tenantId(): string { return $this->tenantId; }
 public function find(string $table,string|int $id): ?array { $this->identifier($table);return $this->db->one("SELECT * FROM `{$table}` WHERE id=? AND tenant_id=? LIMIT 1",[$id,$this->tenantId]); }
 public function all(string $table,int $limit=100): array { $this->identifier($table);$limit=max(1,min(500,$limit));return $this->db->all("SELECT * FROM `{$table}` WHERE tenant_id=? LIMIT {$limit}",[$this->tenantId]); }
 public function insert(string $table,array $data): string { $this->identifier($table);if(isset($data['tenant_id']) && (string)$data['tenant_id']!==$this->tenantId)throw new RuntimeException('Cross-tenant write rejected.');$data['tenant_id']=$this->tenantId;return $this->db->insert($table,$data); }
 public function delete(string $table,string|int $id): int { $this->identifier($table);return $this->db->run("DELETE FROM `{$table}` WHERE id=? AND tenant_id=?",[$id,$this->tenantId])->rowCount(); }
 public function update(string $table,string|int $id,array $data): int { $this->identifier($table);unset($data['tenant_id']);if(!$data)return 0;$sets=[];foreach(array_keys($data) as $key){$this->identifier((string)$key);$sets[]="`{$key}`=?";}return $this->db->run("UPDATE `{$table}` SET ".implode(',',$sets).' WHERE id=? AND tenant_id=?',[...array_values($data),$id,$this->tenantId])->rowCount(); }
 private function identifier(string $id): void { if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/',$id))throw new RuntimeException('Unsafe SQL identifier.'); }
}
