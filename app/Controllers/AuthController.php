<?php
declare(strict_types=1);
namespace App\Controllers;

use Forge\Core\{Request,Response};
use Forge\Security\{Authentication,Security,RefreshTokens,Jwt,JwtRevocation,SessionManager};
use Forge\Support\Env;

/** Browser-cookie authentication endpoints. API clients may use bearer tokens returned only when explicitly enabled. */
final class AuthController
{
    public function __construct(
        private Authentication $auth,
        private RefreshTokens $refresh,
        private Jwt $jwt,
        private JwtRevocation $revocations,
        private SessionManager $sessions
    ) {}

    public function login(Request $request): Response
    {
        $email=filter_var(trim((string)($request->input['email']??'')),FILTER_VALIDATE_EMAIL);
        $password=(string)($request->input['password']??'');
        if($email===false || $password==='' || strlen($password)>4096) return Response::json(['error'=>'invalid_credentials'],401);
        $result=$this->auth->attempt((string)$email,$password,
            isset($request->input['totp_code'])?(string)$request->input['totp_code']:null,
            isset($request->input['recovery_code'])?(string)$request->input['recovery_code']:null,$request->ip,$request->userAgent);
        if(!$result) return Response::json(['error'=>'invalid_credentials'],401);
        Security::setAuthCookies($result['access_token'],$result['refresh_token'],(int)$result['access_expires_in'],(int)Env::get('JWT_REFRESH_TTL',2592000));
        $response=Response::json(['authenticated'=>true,'token_type'=>'cookie','expires_in'=>$result['access_expires_in']]);
        if((bool)Env::get('AUTH_RETURN_TOKENS',false)) $response=Response::json(['authenticated'=>true,'token_type'=>'bearer','expires_in'=>$result['access_expires_in'],'access_token'=>$result['access_token'],'refresh_token'=>$result['refresh_token']]);
        return $response;
    }

    public function refresh(Request $request): Response
    {
        $token=(string)($_COOKIE['forge_refresh']??'');
        if($token==='') return Response::json(['error'=>'unauthorized'],401);
        $result=$this->auth->refresh($token);
        if(!$result){Security::clearAuthCookies();return Response::json(['error'=>'unauthorized'],401);}
        Security::setAuthCookies($result['access_token'],$result['refresh_token'],(int)$result['access_expires_in'],(int)Env::get('JWT_REFRESH_TTL',2592000));
        return Response::json(['authenticated'=>true,'token_type'=>'cookie','expires_in'=>$result['access_expires_in']]);
    }

    public function logout(Request $request): Response
    {
        $refresh=(string)($_COOKIE['forge_refresh']??'');
        if($refresh!=='') {
            $family=$this->refresh->familyForToken($refresh);
            $this->auth->logout($refresh);
            if($family) { $this->refresh->revokeFamily((string)$family['family_id']); $this->sessions->revokeFamily((string)$family['family_id']); }
        }
        $access=(string)($_COOKIE['forge_access']??'');
        if($access!=='') {
            try {$claims=$this->jwt->verify($access);$this->revocations->revoke((string)($claims['jti']??''),(int)($claims['exp']??time()));$sid=(string)($claims['sid']??'');$uid=(string)($claims['sub']??'');if($sid!==''&&$uid!=='')$this->sessions->revoke($uid,$sid);} catch(\Throwable) {}
        }
        Security::clearAuthCookies();
        return Response::json(['authenticated'=>false]);
    }

    public function me(Request $request): Response
    {
        return Response::json(['authenticated'=>true,'user_id'=>$_SERVER['FORGE_USER_ID']??null]);
    }

}
