<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** Single-use, hashed password-reset tokens. Deliver the returned token only through a trusted mailer. */
final class PasswordReset {
 public function __construct(private Database $db) {}
 public function create(string $userId,int $ttl=1800): string {
  $token=Security::randomToken(32); $this->db->run('UPDATE password_resets SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL',[$userId]);
  $this->db->insert('password_resets',['user_id'=>$userId,'token_hash'=>hash('sha256',$token),'expires_at'=>gmdate('Y-m-d H:i:s',time()+max(60,min($ttl,3600)))]); return $token;
 }
 public function consume(string $token,string $newPassword): bool {
  if($token==='' || strlen($token)>256 || strlen($newPassword)<12) return false; $hash=hash('sha256',$token);
  return $this->db->transaction(function()use($hash,$newPassword){
   $row=$this->db->one('SELECT * FROM password_resets WHERE token_hash=? FOR UPDATE',[$hash]);
   if(!$row || $row['used_at']!==null || strtotime($row['expires_at'].' UTC')<=time()) return false;
   $this->db->run('UPDATE password_resets SET used_at=UTC_TIMESTAMP() WHERE id=? AND used_at IS NULL',[$row['id']]);
   $this->db->run('UPDATE users SET password_hash=?,updated_at=UTC_TIMESTAMP() WHERE id=?',[Password::hash($newPassword),$row['user_id']]);
   $this->db->run('UPDATE refresh_tokens SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$row['user_id']]);
   $this->db->run('UPDATE auth_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$row['user_id']]);
   $this->db->run('UPDATE password_resets SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL',[$row['user_id']]);
   return true;
  });
 }
}
