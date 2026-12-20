<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
/** One-time MFA recovery codes. Plaintext is returned once and never stored. */
final class RecoveryCodes {
 public function __construct(private Database $db) {}
 /** @return list<string> */
 public function replace(string $userId,int $count=10): array {
  if($userId==='' || strlen($userId)>100) throw new \InvalidArgumentException('Invalid user ID.');
  $count=max(5,min(12,$count)); $codes=[];
  $this->db->transaction(function() use($userId,$count,&$codes){
   $this->db->run('DELETE FROM mfa_recovery_codes WHERE user_id=?',[$userId]);
   for($i=0;$i<$count;$i++){ $code=strtoupper(bin2hex(random_bytes(5))); $codes[]=$code; $this->db->insert('mfa_recovery_codes',['user_id'=>$userId,'code_hash'=>password_hash($code,PASSWORD_DEFAULT)]); }
  });
  return $codes;
 }
 public function consume(string $userId,string $code): bool {
  $normalized=strtoupper(preg_replace('/[^a-f0-9]/i','',$code)??''); if(strlen($normalized)!==20)return false;
  return $this->db->transaction(function()use($userId,$normalized){
   $rows=$this->db->all('SELECT id,code_hash FROM mfa_recovery_codes WHERE user_id=? AND used_at IS NULL FOR UPDATE',[$userId]);
   foreach($rows as $row){ if(password_verify($normalized,(string)$row['code_hash'])) { $this->db->run('UPDATE mfa_recovery_codes SET used_at=UTC_TIMESTAMP() WHERE id=? AND used_at IS NULL',[$row['id']]); return true; } }
   return false;
  });
 }
}
