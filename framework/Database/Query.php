<?php
declare(strict_types=1);
namespace Forge\Database;
use RuntimeException;
final class Query {
    private array $where=[]; private array $params=[]; private ?string $order=null; private ?int $limit=null; private int $offset=0;
    public function __construct(private Database $db,private string $table) { $this->id($table); }
    public function where(string $column,string $operator,mixed $value): self {
        $this->id($column); if(!in_array(strtoupper($operator),['=','!=','<>','>','>=','<','<=','LIKE'],true)) throw new RuntimeException('Unsupported operator.');
        $this->where[]="`$column` $operator ?";$this->params[]=$value;return $this;
    }
    public function orderBy(string $column,string $direction='ASC'): self { $this->id($column);$d=strtoupper($direction);if(!in_array($d,['ASC','DESC'],true))throw new RuntimeException('Invalid order direction.');$this->order="`$column` $d";return $this; }
    public function limit(int $limit,int $offset=0): self { $this->limit=max(1,min(500,$limit));$this->offset=max(0,$offset);return $this; }
    public function get(): array { return $this->db->all($this->sql(),$this->params); }
    public function first(): ?array { $this->limit(1);return $this->db->one($this->sql(),$this->params); }
    public function count(): int { return (int)($this->db->one("SELECT COUNT(*) total FROM `{$this->table}`".$this->clause(),$this->params)['total']??0); }
    private function sql(): string { return "SELECT * FROM `{$this->table}`".$this->clause().($this->order?' ORDER BY '.$this->order:'').($this->limit!==null?' LIMIT '.$this->offset.','.$this->limit:''); }
    private function clause(): string { return $this->where?' WHERE '.implode(' AND ',$this->where):''; }
    private function id(string $s): void { if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/',$s))throw new RuntimeException('Unsafe SQL identifier.'); }
}
