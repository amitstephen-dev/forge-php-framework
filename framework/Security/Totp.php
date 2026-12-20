<?php
declare(strict_types=1);
namespace Forge\Security;
use Forge\Support\Env;
use RuntimeException;
/** RFC 6238 TOTP primitives. Store secrets encrypted and require a second factor at login. */
final class Totp {
 private function key(): string { $key=(string)Env::get('APP_KEY',''); if(strlen($key)<32) throw new RuntimeException('APP_KEY is not configured.'); return hash('sha256',$key,true); }
 public function encrypt(string $secret): string { $iv=random_bytes(12); $tag=''; $cipher=openssl_encrypt($secret,'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,$iv,$tag); if($cipher===false) throw new RuntimeException('MFA encryption failed.'); return base64_encode($iv.$tag.$cipher); }
 public function decrypt(string $encoded): string { $raw=base64_decode($encoded,true); if($raw===false||strlen($raw)<29) throw new RuntimeException('Invalid MFA secret.'); $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16)); if($plain===false) throw new RuntimeException('MFA secret cannot be decrypted.'); return $plain; }
 public function generateSecret(int $bytes=20): string { return $this->base32(random_bytes($bytes)); }
 public function verify(string $secret,string $code,?int $time=null,int $window=1): bool { if(!preg_match('/^\d{6}$/',$code)) return false; $counter=(int)floor(($time??time())/30); for($i=-max(0,min(2,$window));$i<=max(0,min(2,$window));$i++) if(hash_equals($this->code($secret,$counter+$i),$code)) return true; return false; }
 public function code(string $secret,int $counter): string { $key=$this->unbase32($secret); $msg=pack('N2',($counter>>32)&0xffffffff,$counter&0xffffffff); $h=hash_hmac('sha1',$msg,$key,true); $o=ord($h[19])&15; $n=((ord($h[$o])&127)<<24)|((ord($h[$o+1])&255)<<16)|((ord($h[$o+2])&255)<<8)|(ord($h[$o+3])&255); return str_pad((string)($n%1000000),6,'0',STR_PAD_LEFT); }
 private function base32(string $v): string { $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits=''; foreach(str_split($v) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT); $out=''; foreach(str_split($bits,5) as $chunk) if(strlen($chunk)===5)$out.=$alphabet[bindec($chunk)]; return $out; }
 private function unbase32(string $v): string { $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits=''; foreach(str_split(strtoupper(rtrim($v,'='))) as $c){$p=strpos($alphabet,$c);if($p===false)throw new RuntimeException('Invalid base32 secret.');$bits.=str_pad(decbin($p),5,'0',STR_PAD_LEFT);} $out=''; foreach(str_split($bits,8) as $chunk)if(strlen($chunk)===8)$out.=chr(bindec($chunk));return $out; }
}
