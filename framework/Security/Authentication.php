<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Database\Database;
use Forge\Support\Env;
/** Minimal database-backed identity service. Application owns user registration and account policy. */
final class Authentication {
    private static ?string $dummyPasswordHash = null;
    public function __construct(private Database $db,private Jwt $jwt,private RefreshTokens $refresh,private ?SessionManager $sessions=null) {}
    public function attempt(string $email,string $password,?string $totpCode=null,?string $recoveryCode=null,?string $ip=null,?string $userAgent=null): ?array {
        $user=$this->db->one('SELECT id,email,password_hash,status FROM users WHERE email=? LIMIT 1',[strtolower(trim($email))]);
        if(!$user) { self::$dummyPasswordHash ??= password_hash('forge-dummy-password-never-valid', PASSWORD_DEFAULT); password_verify($password,self::$dummyPasswordHash); return null; }
        $passwordOk=Password::verify($password,(string)$user['password_hash']);
        if(!$passwordOk || ($user['status']??'active')!=='active') return null;
        $mfa=$this->db->one('SELECT secret_encrypted,enabled_at FROM user_mfa WHERE user_id=? LIMIT 1',[$user['id']]);
        if($mfa && $mfa['enabled_at']!==null){ $totpOk=$totpCode!==null && (new Totp())->verify((new Totp())->decrypt((string)$mfa['secret_encrypted']),$totpCode); $recoveryOk=!$totpOk && $recoveryCode!==null && (new RecoveryCodes($this->db))->consume((string)$user['id'],$recoveryCode); if(!$totpOk && !$recoveryOk) return null; }
        if(Password::needsRehash((string)$user['password_hash'])) $this->db->update('users',['password_hash'=>Password::hash($password)],'id=?',[$user['id']]);
        return $this->issue((string)$user['id'],$ip,$userAgent);
    }
    public function beginTotpEnrollment(string $userId): string { $secret=(new Totp())->generateSecret(); $encrypted=(new Totp())->encrypt($secret); $this->db->run('INSERT INTO user_mfa(user_id,secret_encrypted,enabled_at) VALUES(?,?,NULL) ON DUPLICATE KEY UPDATE secret_encrypted=VALUES(secret_encrypted),enabled_at=NULL',[$userId,$encrypted]); return $secret; }
    public function confirmTotpEnrollment(string $userId,string $code): bool { $row=$this->db->one('SELECT secret_encrypted FROM user_mfa WHERE user_id=? AND enabled_at IS NULL',[$userId]); if(!$row)return false; $totp=new Totp(); if(!$totp->verify($totp->decrypt((string)$row['secret_encrypted']),$code))return false; $this->db->run('UPDATE user_mfa SET enabled_at=UTC_TIMESTAMP() WHERE user_id=? AND enabled_at IS NULL',[$userId]); return true; }
    public function disableTotp(string $userId,string $code): bool { $row=$this->db->one('SELECT secret_encrypted,enabled_at FROM user_mfa WHERE user_id=?',[$userId]); if(!$row||$row['enabled_at']===null)return false; $totp=new Totp(); if(!$totp->verify($totp->decrypt((string)$row['secret_encrypted']),$code))return false; $this->db->run('DELETE FROM user_mfa WHERE user_id=?',[$userId]); return true; }
    public function issue(string $userId,?string $ip=null,?string $userAgent=null): array {
        $accessTtl=max(60,(int)Env::get('JWT_ACCESS_TTL',600));
        $refreshTtl=max(300,(int)Env::get('JWT_REFRESH_TTL',2592000));
        $refresh=$this->refresh->create($userId,$refreshTtl);
        $family=$this->refresh->familyForToken($refresh);
        $sessionId=$family && $this->sessions ? $this->sessions->create($userId,(string)$family['family_id'],$ip,$userAgent,$refreshTtl) : null;
        $claims=['sub'=>$userId,'jti'=>Security::randomToken(16)];
        if($sessionId!==null)$claims['sid']=$sessionId;
        $access=$this->jwt->issue($claims,$accessTtl);
        return ['access_token'=>$access,'refresh_token'=>$refresh,'access_expires_in'=>$accessTtl,'session_id'=>$sessionId];
    }
    public function refresh(string $token): ?array {
        $rotated=$this->refresh->rotate($token,max(300,(int)Env::get('JWT_REFRESH_TTL',2592000)));
        if(!$rotated) return null;
        $user=$this->db->one('SELECT id,status FROM users WHERE id=? LIMIT 1',[$rotated['user_id']]);
        if(!$user || ($user['status']??'active')!=='active') { $this->refresh->revokeAllForUser($rotated['user_id']); if($this->sessions)$this->sessions->revokeAll($rotated['user_id']); return null; }
        $accessTtl=max(60,(int)Env::get('JWT_ACCESS_TTL',600));
        $sessionId=null;
        if($this->sessions) {
            $familyId=(string)($rotated['family_id']??'');
            $existing=$familyId!==''?$this->db->one('SELECT id FROM auth_sessions WHERE refresh_family_id=? AND user_id=? AND revoked_at IS NULL LIMIT 1',[$familyId,$user['id']]):null;
            if($existing){$sessionId=(string)$existing['id'];$this->sessions->touch((string)$user['id'],$sessionId);}
            else if($familyId!=='') $sessionId=$this->sessions->create((string)$user['id'],$familyId,null,null,max(300,(int)Env::get('JWT_REFRESH_TTL',2592000)));
        }
        $claims=['sub'=>(string)$user['id'],'jti'=>Security::randomToken(16)]; if($sessionId!==null)$claims['sid']=$sessionId;
        $access=$this->jwt->issue($claims,$accessTtl);
        return ['access_token'=>$access,'refresh_token'=>$rotated['refresh_token'],'access_expires_in'=>$accessTtl,'session_id'=>$sessionId];
    }
    public function logout(string $refreshToken): void { $this->refresh->revoke($refreshToken); }
}
