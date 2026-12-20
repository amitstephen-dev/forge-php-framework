<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
use Forge\Mail\Mailer;
/** Single-use email verification workflow. Token delivery is delegated to the configured mail transport. */
final class EmailVerification {
 public function __construct(private Database $db,private Mailer $mailer,private string $baseUrl) {}
 public function send(string $userId,string $email,int $ttl=86400): void {
  $token=Security::randomToken(32); $this->db->run('UPDATE email_verifications SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL',[$userId]);
  $this->db->insert('email_verifications',['user_id'=>$userId,'token_hash'=>hash('sha256',$token),'expires_at'=>gmdate('Y-m-d H:i:s',time()+max(300,min($ttl,604800)))]);
  $url=rtrim($this->baseUrl,'/').'/verify-email?token='.rawurlencode($token);
  $this->mailer->send($email,'Verify your email','Verify your email using this link (expires soon): '.$url);
 }
 public function consume(string $token): bool {
  if($token===''||strlen($token)>256)return false; $hash=hash('sha256',$token);
  return $this->db->transaction(function()use($hash){
   $row=$this->db->one('SELECT * FROM email_verifications WHERE token_hash=? FOR UPDATE',[$hash]);
   if(!$row||$row['used_at']!==null||strtotime($row['expires_at'].' UTC')<=time())return false;
   $this->db->run('UPDATE email_verifications SET used_at=UTC_TIMESTAMP() WHERE id=? AND used_at IS NULL',[$row['id']]);
   $this->db->run('UPDATE users SET email_verified_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE id=?',[$row['user_id']]);
   return true;
  });
 }
}
