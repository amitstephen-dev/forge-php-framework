<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
use Forge\Mail\Mailer;
/** Enumeration-resistant password-reset request facade. Always returns the same public response. */
final class PasswordRecoveryWorkflow {
 public function __construct(private Database $db,private PasswordReset $resets,private Mailer $mailer,private string $baseUrl) {}
 public function request(string $email): void {
  $user=$this->db->one('SELECT id,email FROM users WHERE email=? AND status=? LIMIT 1',[strtolower(trim($email)),'active']);
  if(!$user)return;
  $token=$this->resets->create((string)$user['id']);
  $url=rtrim($this->baseUrl,'/').'/reset-password?token='.rawurlencode($token);
  $this->mailer->send((string)$user['email'],'Reset your password','Use this single-use password reset link: '.$url);
 }
 public function publicMessage(): string { return 'If the account exists, password reset instructions will be sent.'; }
}
