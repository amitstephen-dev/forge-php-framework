<?php
declare(strict_types=1);
require dirname(__DIR__).'/autoload.php';

use Forge\Database\Database;
use Forge\Security\RefreshTokens;
use Forge\Security\SessionManager;

$dsn=(string)getenv('FORGE_TEST_DSN');
if($dsn==='') { fwrite(STDOUT,"SKIP - Set FORGE_TEST_DSN to run MySQL integration tests.\n"); exit(0); }
if(!str_starts_with($dsn,'mysql:')) { fwrite(STDERR,"FAIL - Integration suite requires a dedicated MySQL test database.\n"); exit(2); }
if(!extension_loaded('pdo_mysql')) { fwrite(STDERR,"FAIL - pdo_mysql is not installed.\n"); exit(2); }

$db=new Database(['dsn'=>$dsn,'username'=>(string)getenv('FORGE_TEST_DB_USERNAME'),'password'=>(string)getenv('FORGE_TEST_DB_PASSWORD'),'persistent'=>false]);
$pdo=$db->pdo();
// Temporary tables isolate this suite from application tables and disappear with the connection.
$pdo->exec("CREATE TEMPORARY TABLE refresh_tokens (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id VARCHAR(100) NOT NULL,family_id CHAR(32) NOT NULL,token_hash CHAR(64) NOT NULL UNIQUE,expires_at DATETIME NOT NULL,revoked_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_family(family_id)) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE auth_sessions (id CHAR(32) PRIMARY KEY,user_id VARCHAR(100) NOT NULL,refresh_family_id CHAR(32) NOT NULL,ip_hash CHAR(64) NULL,user_agent_hash CHAR(64) NULL,last_seen_at DATETIME NOT NULL,expires_at DATETIME NOT NULL,revoked_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_family(refresh_family_id)) ENGINE=InnoDB");
$tests=0;$fail=0;
$check=static function(bool $ok,string $label)use(&$tests,&$fail):void{$tests++;echo($ok?'PASS':'FAIL')." - {$label}\n";if(!$ok)$fail++;};

$before=$db->queryStats();
$db->one('SELECT 1 AS ok');
$check($db->queryStats()['count']===$before['count']+1,'Database query profiler counts executed statements');

$nested=$db->transaction(function(Database $db):string {
    $db->run('CREATE TEMPORARY TABLE IF NOT EXISTS forge_tx_probe (id INT PRIMARY KEY) ENGINE=InnoDB');
    $db->run('INSERT INTO forge_tx_probe(id) VALUES(1)');
    try {$db->transaction(function(Database $db):void{$db->run('INSERT INTO forge_tx_probe(id) VALUES(2)');throw new RuntimeException('rollback nested');});} catch(RuntimeException $e) {}
    return (string)$db->one('SELECT COUNT(*) AS n FROM forge_tx_probe')['n'];
});
$check($nested==='1','Nested transaction rollback preserves outer transaction');

$refresh=new RefreshTokens($db);
$sessions=new SessionManager($db);
$original=$refresh->create('integration-user',600);
$family=$refresh->familyForToken($original);
$check($family!==null,'Refresh token is stored as a hash and can be resolved to its family');
$sessionId=$sessions->create('integration-user',(string)$family['family_id'],'127.0.0.1','Forge integration test',600);
$check($sessions->isActive('integration-user',$sessionId),'New server-side session is active');
$rotated=$refresh->rotate($original,600);
$check(is_array($rotated)&&isset($rotated['refresh_token']),'Refresh token rotates successfully');
$check($refresh->rotate($original,600)===null,'Consumed refresh token is rejected on replay');
$check(!$sessions->isActive('integration-user',$sessionId),'Refresh-token replay revokes the linked session family');
$check($refresh->rotate((string)($rotated['refresh_token']??''),600)===null,'Replay revokes the rotated descendant token');

fwrite(STDOUT,"\n{$tests} MySQL integration checks, {$fail} failures.\n");
exit($fail?1:0);
