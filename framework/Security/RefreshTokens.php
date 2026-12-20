<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** Hashed, single-use refresh tokens with family-wide reuse revocation. Requires 002_security.sql. */
final class RefreshTokens {
    public function __construct(private Database $db) {}
    public function create(string $userId,int $ttl=2592000,?string $familyId=null): string {
        $token=Security::randomToken(48); $familyId ??= bin2hex(random_bytes(16));
        $this->db->insert('refresh_tokens',['user_id'=>$userId,'family_id'=>$familyId,'token_hash'=>hash('sha256',$token),'expires_at'=>gmdate('Y-m-d H:i:s',time()+max(60,$ttl))]);
        return $token;
    }
    /** Returns null for invalid/expired tokens. Reuse of a consumed token revokes its entire family. */
    public function rotate(string $token,int $ttl=2592000): ?array {
        if($token==='') return null; $hash=hash('sha256',$token);
        return $this->db->transaction(function() use($hash,$ttl) {
            $row=$this->db->one('SELECT * FROM refresh_tokens WHERE token_hash=? FOR UPDATE',[$hash]);
            if(!$row) return null;
            if($row['revoked_at']!==null) {
                $this->db->run('UPDATE refresh_tokens SET revoked_at=COALESCE(revoked_at,UTC_TIMESTAMP()) WHERE family_id=?',[$row['family_id']]);
                $this->db->run('UPDATE auth_sessions SET revoked_at=COALESCE(revoked_at,UTC_TIMESTAMP()) WHERE refresh_family_id=?',[$row['family_id']]);
                return null;
            }
            if(strtotime($row['expires_at'].' UTC')<=time()) { $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE id=?',[$row['id']]); return null; }
            $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE id=? AND revoked_at IS NULL',[$row['id']]);
            if($this->db->pdo()->query('SELECT ROW_COUNT()')->fetchColumn()!=1) return null;
            return ['user_id'=>(string)$row['user_id'],'family_id'=>(string)$row['family_id'],'refresh_token'=>$this->create((string)$row['user_id'],$ttl,(string)$row['family_id'])];
        });
    }

    public function familyForToken(string $token): ?array {
        if ($token === '') return null;
        return $this->db->one('SELECT user_id,family_id FROM refresh_tokens WHERE token_hash=? LIMIT 1',[hash('sha256',$token)]);
    }
    public function revokeFamily(string $familyId): void { if($familyId!=='') $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE family_id=? AND revoked_at IS NULL',[$familyId]); }
    public function revoke(string $token): void { if($token!=='') $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE token_hash=? AND revoked_at IS NULL',[hash('sha256',$token)]); }
    public function revokeAllForUser(string $userId): void { $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$userId]); }
}
