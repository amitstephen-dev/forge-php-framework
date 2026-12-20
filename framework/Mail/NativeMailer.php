<?php
declare(strict_types=1);
namespace Forge\Mail;
use RuntimeException;
/** Minimal PHP mail() adapter. Production apps should prefer an authenticated SMTP/API provider adapter. */
final class NativeMailer implements Mailer {
 public function __construct(private string $from) { if(!filter_var($from,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('A valid sender email is required.'); }
 public function send(string $to,string $subject,string $text): void {
  if(!filter_var($to,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$subject)) throw new RuntimeException('Invalid email message headers.');
  $headers=['From: '.$this->from,'Content-Type: text/plain; charset=UTF-8','X-Mailer: Forge'];
  if(!mail($to,$subject,$text,implode("\r\n",$headers))) throw new RuntimeException('Mail transport rejected the message.');
 }
}
