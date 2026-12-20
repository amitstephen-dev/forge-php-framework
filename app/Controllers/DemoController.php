<?php
declare(strict_types=1);
namespace App\Controllers;
use Forge\Core\{Request,Response};
use Forge\Security\{Security,Jwt,Validator};
use Forge\Support\Env;
final class DemoController {
    public function __construct(private Jwt $jwt,private Validator $validator) {}
    public function home(Request $r): Response {
        $csrf=Security::csrfToken(); $started=time();
        $html='<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forge Framework Lab</title><link rel="stylesheet" href="'.Security::escape(asset('app.css')).'"><body data-base-path="'.Security::escape(app_base_path()).'"><main><header><span>FORGE / FRAMEWORK LAB</span><h1>Secure foundation.<br><em>Ready to extend.</em></h1><p>A tiny demo application exercising framework security, API and database building blocks.</p></header><section class="grid"><article><h2>Security checks</h2><ul><li>CSRF double-submit token</li><li>HttpOnly cookie support</li><li>Honeypot + form timing</li><li>Input validation and output escaping</li><li>Parameterized SQL and rate limits</li><li>JWT issue / verify</li><li>Security response headers</li></ul></article><article><h2>Test a protected form</h2><form method="post" action="'.Security::escape(url('/demo/submit')).'"><input type="hidden" name="_csrf" value="'.Security::escape($csrf).'"><input type="hidden" name="_form_started" value="'.$started.'"><label>Your display name<input name="name" maxlength="80" required></label><label class="trap">Website<input name="website_url" tabindex="-1" autocomplete="off"></label><button>Validate and submit</button></form><p class="hint">The hidden trap field should remain empty.</p></article><article><h2>API playground</h2><p>Fetch the CSRF token, then POST JSON to <code>/api/v1/echo</code> with <code>X-CSRF-Token</code>.</p><button id="api-test" type="button">Test JSON API</button><pre id="api-result">Waiting…</pre></article><article><h2>JWT test</h2><form method="post" action="'.Security::escape(url('/demo/login')).'"><input type="hidden" name="_csrf" value="'.Security::escape($csrf).'"><button>Issue short-lived demo JWT cookie</button></form><p class="hint">Demo only: production login must verify a real user password and persist refresh-token hashes.</p><a href="'.Security::escape(url('/api/v1/private')).'">Open protected API endpoint</a></article></section><footer>Forge Framework · Development demo · Do not expose with demo credentials</footer></main><script src="'.Security::escape(asset('app.js')).'" defer></script></body></html>';
        return Response::html($html);
    }
    public function submit(Request $r): Response {
        if(!Security::honeypot($r->input)||!Security::validFormTiming($r->input)) return Response::html('Submission rejected by anti-bot checks.',422);
        $errors=$this->validator->validate($r->input,['name'=>['required','min:2','max:80']]);
        if($errors) return Response::html('Validation failed: '.Security::escape(json_encode($errors)),422);
        return Response::html('<h1>Form accepted</h1><p>Hello, '.Security::escape((string)$r->input['name']).'</p><p><a href="'.Security::escape(url('/')).'">Back</a></p>');
    }
    public function login(Request $r): Response {
        if ((string)Env::get('APP_ENV','local') !== 'local' || !(bool)Env::get('DEMO_LOGIN_ENABLED',false)) return Response::html('Demo login is disabled.',404);
        $token=$this->jwt->issue(['sub'=>'demo-user','scope'=>['demo.read']],300);
        Security::cookie('forge_access',$token,time()+300,true,'/');
        return Response::html('<h1>Demo JWT cookie issued</h1><p><a href="'.Security::escape(url('/api/v1/private')).'">Try protected endpoint</a></p>');
    }
}
