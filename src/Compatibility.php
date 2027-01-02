<?php
declare(strict_types=1);
namespace PottsMemberHelp;
use Fisharebest\Webtrees\DB;

/** Isolate API differences between webtrees 2.2 and 2.3. */
final class Compatibility
{
    public static function modern(): bool
    {
        return method_exists(DB::class, 'ascending');
    }
    public static function moduleRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\RequestHandlers\ModuleAction::class : 'module';
    }
    public static function controlPanelRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\Controllers\ControlPanel::class : \Fisharebest\Webtrees\Http\RequestHandlers\ControlPanel::class;
    }
    public static function loginRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\Controllers\Login::class : \Fisharebest\Webtrees\Http\RequestHandlers\LoginPage::class;
    }
    public static function passwordRequestRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\Controllers\PasswordRequest::class : \Fisharebest\Webtrees\Http\RequestHandlers\PasswordRequestPage::class;
    }
    public static function treePageRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\Controllers\TreePage::class : \Fisharebest\Webtrees\Http\RequestHandlers\TreePage::class;
    }
    public static function contactRouteName(): string
    {
        return self::modern() ? \Fisharebest\Webtrees\Http\Controllers\Contact::class : \Fisharebest\Webtrees\Http\RequestHandlers\ContactPage::class;
    }
    public static function forbidden(): \Fisharebest\Webtrees\Http\Exceptions\HttpException
    {
        return self::modern()
            ? new \Fisharebest\Webtrees\Http\Exceptions\HttpForbiddenException()
            : new \Fisharebest\Webtrees\Http\Exceptions\HttpAccessDeniedException();
    }
    public static function query(string $table): CompatibilityQuery
    {
        return new CompatibilityQuery(self::modern() ? DB::query($table) : DB::table($table));
    }
}
final class CompatibilityQuery
{
    public function __construct(private object $builder) {}
    public function whereEqual(string $column, mixed $value): self
    {
        $this->builder = Compatibility::modern() ? $this->builder->whereEqual($column, $value) : $this->builder->where($column, '=', $value);
        return $this;
    }
    public function whereIn(string $column, array $values): self
    {
        $this->builder = $this->builder->whereIn($column, $values);
        return $this;
    }
    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $this->builder = Compatibility::modern() ? $this->builder->orderBy($direction === 'desc' ? DB::descending($column) : DB::ascending($column)) : $this->builder->orderBy($column, $direction);
        return $this;
    }
    public function select(string $column): self
    {
        $this->builder = $this->builder->select($column);
        return $this;
    }
    public function get(): Collection
    {
        return Compatibility::modern() ? $this->builder->get(in: Collection::class) : new Collection($this->builder->get()->all());
    }
    public function value(string $column): mixed { return $this->builder->value($column); }
    public function exists(): bool { return $this->builder->exists(); }
    public function insertGetId(array $values, string $column): int
    {
        if (Compatibility::modern()) { return (int) $this->builder->insertGetId($values, $column); }
        $this->builder->insert($values);
        return DB::lastInsertId();
    }
    public function insert(array $values): void { $this->builder->insert($values); }
    public function update(array $values): void { $this->builder->update($values); }
    public function delete(): void { $this->builder->delete(); }
}
