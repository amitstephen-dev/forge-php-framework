<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** Revokes individual access JWT IDs until their natural expiry. */
final class JwtRevocation {
 public function __construct(private Database $db) {}
 public function revoke(string $jti,int $expiresAt): void { if($jti!=='')$this->db->run('INSERT INTO revoked_jwts(jti,expires_at) VALUES(?,?) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)',[$jti,gmdate('Y-m-d H:i:s',$expiresAt)]); }
 public function isRevoked(string $jti): bool { return $jti!=='' && $this->db->one('SELECT jti FROM revoked_jwts WHERE jti=? AND expires_at>UTC_TIMESTAMP() LIMIT 1',[$jti])!==null; }
 public function prune(): int { return $this->db->run('DELETE FROM revoked_jwts WHERE expires_at<=UTC_TIMESTAMP()')->rowCount(); }
}
