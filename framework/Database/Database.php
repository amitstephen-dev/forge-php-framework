<?php
declare(strict_types=1);
namespace Forge\Database;
use PDO;
use PDOException;
use RuntimeException;
use Forge\Support\Env;
final class Database {
    private ?PDO $pdo=null;
    private int $transactionDepth=0;
    private int $queryCount=0;
    private float $queryTimeMs=0.0;
    public function __construct(private array $config) {}
    public function table(string $name): Query { return new Query($this,$name); }
    public function pdo(): PDO {
        if($this->pdo) return $this->pdo;
        $dsn=$this->config['dsn']??sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',$this->config['host'],$this->config['port'],$this->config['database'],$this->config['charset']);
        try { return $this->pdo=new PDO($dsn,$this->config['username'],$this->config['password'],[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false,
            PDO::ATTR_PERSISTENT=>(bool)($this->config['persistent']??false)
        ]); } catch(PDOException $e) { throw new RuntimeException('Database connection failed. Check configuration.',0,$e); }
    }
    public function run(string $sql,array $params=[]): \PDOStatement {
        $started=hrtime(true);
        try { $stmt=$this->pdo()->prepare($sql);$stmt->execute($params);return $stmt; }
        finally {
            $elapsed=(hrtime(true)-$started)/1_000_000;$this->queryCount++;$this->queryTimeMs+=$elapsed;
            $slow=(float)Env::get('DB_SLOW_QUERY_MS',250);
            if($slow>0 && $elapsed >= $slow) error_log(sprintf('[Forge slow query] %.2fms %s',$elapsed,preg_replace('/\\s+/',' ',substr($sql,0,1000))));
        }
    }
    public function queryStats(bool $reset=false): array {
        $stats=['count'=>$this->queryCount,'time_ms'=>round($this->queryTimeMs,3)];
        if($reset){$this->queryCount=0;$this->queryTimeMs=0.0;} return $stats;
    }
    public function one(string $sql,array $params=[]): ?array { $r=$this->run($sql,$params)->fetch();return $r===false?null:$r; }
    public function all(string $sql,array $params=[]): array { return $this->run($sql,$params)->fetchAll(); }
    public function insert(string $table,array $data): string {
        $this->identifier($table);if(!$data)throw new RuntimeException('Insert data is empty.');$cols=array_keys($data);foreach($cols as $c)$this->identifier((string)$c);
        $sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';$this->run($sql,array_values($data));return $this->pdo()->lastInsertId();
    }
    public function update(string $table,array $data,string $where,array $params=[]): int {
        $this->identifier($table);if(!$data)return 0;$sets=[];foreach($data as $k=>$v){$this->identifier((string)$k);$sets[]="`$k` = ?";}
        if(trim($where)==='')throw new RuntimeException('UPDATE requires a WHERE clause.');
        return $this->run('UPDATE `'.$table.'` SET '.implode(',',$sets).' WHERE '.$where,[...array_values($data),...$params])->rowCount();
    }
    public function transaction(callable $callback): mixed {
        $pdo=$this->pdo();$level=$this->transactionDepth;$savepoint='forge_sp_'.$level;
        if($level===0)$pdo->beginTransaction();else $pdo->exec('SAVEPOINT '.$savepoint);
        $this->transactionDepth++;
        try {$result=$callback($this);$this->transactionDepth--;if($level===0)$pdo->commit();else $pdo->exec('RELEASE SAVEPOINT '.$savepoint);return $result;}
        catch(\Throwable $e){$this->transactionDepth=max(0,$this->transactionDepth-1);if($pdo->inTransaction()){if($level===0)$pdo->rollBack();else{$pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);$pdo->exec('RELEASE SAVEPOINT '.$savepoint);}}throw $e;}
    }
    /** Keyset pagination: SQL must contain a single ordered cursor column named by $column. */
    public function paginateCursor(string $sql,string $column,array $params=[],int|string|null $after=null,int $perPage=25,string $direction='ASC'): array {
        $this->identifier($column); $direction=strtoupper($direction); if(!in_array($direction,['ASC','DESC'],true)) throw new RuntimeException('Invalid cursor direction.');
        $perPage=max(1,min(100,$perPage));
        if($after!==null) { $operator=$direction==='ASC'?'>':'<'; $sql=rtrim(rtrim($sql),';').' AND `'.$column.'` '.$operator.' ?'; $params[]=$after; }
        $rows=$this->all(rtrim(rtrim($sql),';').' ORDER BY `'.$column.'` '.$direction.' LIMIT '.($perPage+1),$params);
        $hasMore=count($rows)>$perPage; if($hasMore) array_pop($rows); $last=$rows?($rows[array_key_last($rows)][$column]??null):null;
        return ['data'=>$rows,'next_cursor'=>$hasMore?$last:null,'has_more'=>$hasMore,'per_page'=>$perPage];
    }
    public function paginate(string $sql,string $countSql,array $params=[],int $page=1,int $perPage=25): array {
        $page=max(1,$page);$perPage=max(1,min(100,$perPage));$total=(int)($this->one($countSql,$params)['total']??0);
        $offset=($page-1)*$perPage;$rows=$this->all($sql.' LIMIT '.$perPage.' OFFSET '.$offset,$params);
        return ['data'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage,'pages'=>(int)ceil($total/$perPage)];
    }
    private function identifier(string $id): void { if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/',$id))throw new RuntimeException('Unsafe SQL identifier.'); }
}
