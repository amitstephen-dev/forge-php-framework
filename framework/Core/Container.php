<?php
declare(strict_types=1);
namespace Forge\Core;
use RuntimeException;
final class Container {
    private array $bindings = [];
    private array $instances = [];
    public function set(string $id, callable|string|object $value, bool $shared = true): void { $this->bindings[$id] = [$value, $shared]; }
    public function instance(string $id, object $value): void { $this->instances[$id] = $value; }
    public function get(string $id): mixed {
        if (isset($this->instances[$id])) return $this->instances[$id];
        if (!isset($this->bindings[$id])) {
            if (!class_exists($id)) throw new RuntimeException("Service not found: {$id}");
            $value = $this->autowire($id);
        } else {
            [$factory, $shared] = $this->bindings[$id];
            $value = is_callable($factory) ? $factory($this) : $this->autowire($factory);
            if ($shared) $this->instances[$id] = $value;
        }
        return $value;
    }
    private function autowire(string $class): object {
        $r = new \ReflectionClass($class);
        $ctor = $r->getConstructor();
        if (!$ctor) return new $class();
        $args = [];
        foreach ($ctor->getParameters() as $p) {
            $t = $p->getType();
            if ($t instanceof \ReflectionNamedType && !$t->isBuiltin()) $args[] = $this->get($t->getName());
            elseif ($p->isDefaultValueAvailable()) $args[] = $p->getDefaultValue();
            else throw new RuntimeException("Cannot resolve {$class}::\${$p->getName()}");
        }
        return $r->newInstanceArgs($args);
    }
}
