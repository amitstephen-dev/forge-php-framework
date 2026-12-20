<?php
declare(strict_types=1);
namespace Forge\Core;
final class Response {
    public function __construct(private string $body = '', private int $status = 200, private array $headers = ['Content-Type'=>'text/html; charset=utf-8']) {}
    public static function json(array $data, int $status=200): self { return new self(json_encode($data, JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE),$status,['Content-Type'=>'application/json; charset=utf-8','Cache-Control'=>'no-store']); }
    public static function html(string $html, int $status=200): self { return new self($html,$status); }
    public static function redirect(string $to, int $status=303): self { return new self('', $status, ['Location'=>$to,'Cache-Control'=>'no-store']); }
    public function withHeader(string $name, string $value): self { $headers=$this->headers; $headers[$name]=$value; return new self($this->body,$this->status,$headers); }
    public function withoutBody(): self { return new self('', $this->status, $this->headers); }
    public function statusCode(): int { return $this->status; }
    public function headers(): array { return $this->headers; }
    public function send(): never { http_response_code($this->status); foreach($this->headers as $k=>$v) header($k.': '.$v); echo $this->body; exit; }
}
