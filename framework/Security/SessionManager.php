<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** Server-side device/session inventory linked to refresh-token families. */
final class SessionManager {
 public function __construct(private Database $db) {}
 public function create(string $userId,string $familyId,?string $ip,?string $ua,int $ttl=2592000): string { $id=bin2hex(random_bytes(16)); $this->db->insert('auth_sessions',['id'=>$id,'user_id'=>$userId,'refresh_family_id'=>$familyId,'ip_hash'=>$ip?hash('sha256',$ip):null,'user_agent_hash'=>$ua?hash('sha256',substr($ua,0,500)):null,'last_seen_at'=>gmdate('Y-m-d H:i:s'),'expires_at'=>gmdate('Y-m-d H:i:s',time()+max(60,$ttl))]); return $id; }
 public function revoke(string $userId,string $sessionId): void { $this->db->run('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP() WHERE id=? AND user_id=? AND revoked_at IS NULL',[$sessionId,$userId]); $row=$this->db->one('SELECT refresh_family_id FROM auth_sessions WHERE id=? AND user_id=?',[$sessionId,$userId]); if($row)$this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE family_id=? AND revoked_at IS NULL',[$row['refresh_family_id']]); }
 public function revokeFamily(string $familyId): void { if($familyId==='')return; $this->db->run('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP() WHERE refresh_family_id=? AND revoked_at IS NULL',[$familyId]); }
 public function revokeAll(string $userId): void { $this->db->run('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$userId]); $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$userId]); }
 public function isActive(string $userId,string $sessionId): bool { return $this->db->one('SELECT id FROM auth_sessions WHERE id=? AND user_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP() LIMIT 1',[$sessionId,$userId])!==null; }
 public function touch(string $userId,string $sessionId): void { $this->db->run('UPDATE auth_sessions SET last_seen_at=UTC_TIMESTAMP() WHERE id=? AND user_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP()',[$sessionId,$userId]); }
 public function list(string $userId): array { return $this->db->all('SELECT id,last_seen_at,expires_at,created_at FROM auth_sessions WHERE user_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY last_seen_at DESC',[$userId]); }
}
