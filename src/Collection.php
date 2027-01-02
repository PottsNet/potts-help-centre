<?php
declare(strict_types=1);
namespace PottsMemberHelp;

/** Internal article-list operations, independent of the webtrees collection implementation. */
final class Collection implements \Countable, \IteratorAggregate
{
    public function __construct(private array $items = []) {}
    public function getIterator(): \Traversable { return new \ArrayIterator($this->items); }
    public function count(): int { return count($this->items); }
    public function all(): array { return $this->items; }
    public function isEmpty(): bool { return $this->items === []; }
    public function isNotEmpty(): bool { return !$this->isEmpty(); }
    public function get(int|string $key, mixed $default = null): mixed { return array_key_exists($key, $this->items) ? $this->items[$key] : $default; }
    public function has(int|string $key): bool { return array_key_exists($key, $this->items); }
    private static function field(mixed $item, string|callable $field, int|string $key): mixed
    {
        if (!is_string($field)) { return $field($item, $key); }
        return is_array($item) ? ($item[$field] ?? null) : ($item->$field ?? null);
    }
    public function map(callable $fn): self { $result = []; foreach ($this->items as $key => $item) { $result[$key] = $fn($item, $key); } return new self($result); }
    public function filter(?callable $fn = null): self { return new self($fn === null ? array_filter($this->items) : array_filter($this->items, $fn, ARRAY_FILTER_USE_BOTH)); }
    public function values(): self { return new self(array_values($this->items)); }
    public function first(?callable $fn = null, mixed $default = null): mixed { foreach ($this->items as $key => $item) { if ($fn === null || $fn($item, $key)) { return $item; } } return $default; }
    public function search(callable $fn): int|string|false { foreach ($this->items as $key => $item) { if ($fn($item, $key)) { return $key; } } return false; }
    public function contains(callable $fn): bool { return $this->search($fn) !== false; }
    public function pluck(string $field): self { return $this->map(static fn ($item, $key) => self::field($item, $field, $key))->values(); }
    public function keyBy(string|callable $field): self { $result = []; foreach ($this->items as $key => $item) { $result[self::field($item, $field, $key)] = $item; } return new self($result); }
    public function groupBy(string|callable $field): self { $groups = []; foreach ($this->items as $key => $item) { $groups[self::field($item, $field, $key)][] = $item; } return new self(array_map(static fn (array $items): self => new self($items), $groups)); }
    public function unique(): self { return new self(array_unique($this->items, SORT_REGULAR)); }
    public function take(int $limit): self { return new self($limit >= 0 ? array_slice($this->items, 0, $limit, true) : array_slice($this->items, $limit, null, true)); }
    public function where(string $field, mixed $value): self { return $this->filter(static fn ($item, $key) => self::field($item, $field, $key) == $value); }
    public function sum(string $field): int|float { return array_sum($this->pluck($field)->all()); }
    public function sortKeys(): self { $result = $this->items; ksort($result); return new self($result); }
    public function sortBy(array $fields): self { $result = $this->items; uasort($result, static function ($a, $b) use ($fields): int { foreach ($fields as [$field, $direction]) { $cmp = self::field($a, $field, 0) <=> self::field($b, $field, 0); if ($cmp !== 0) { return $direction === 'desc' ? -$cmp : $cmp; } } return 0; }); return new self($result); }
    public function sortByDesc(callable $fn): self { $scores = $this->map($fn)->all(); arsort($scores); $result = []; foreach ($scores as $key => $score) { $result[$key] = $this->items[$key]; } return new self($result); }
}
