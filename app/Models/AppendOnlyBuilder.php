<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Lets rows be added and read, never changed or removed. Saving or deleting a
 * model goes through these same methods, so those are refused too.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class AppendOnlyBuilder extends Builder
{
    private const array REFUSED = ['truncate', 'incrementeach', 'decrementeach', 'updatefrom', 'updateorinsert'];

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): never
    {
        $this->refuse();
    }

    /**
     * @param  array<mixed>  $values
     * @param  array<mixed>|string  $uniqueBy
     * @param  array<mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): never
    {
        $this->refuse();
    }

    public function delete(): never
    {
        $this->refuse();
    }

    public function forceDelete(): never
    {
        $this->refuse();
    }

    /**
     * @param  string  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    /**
     * @param  string  $column
     * @param  float|int  $amount
     * @param  array<string, mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): never
    {
        $this->refuse();
    }

    /**
     * Eloquent passes everything it does not define on to the query builder.
     *
     * @param  string  $method
     * @param  array<mixed>  $parameters
     */
    public function __call($method, $parameters): mixed
    {
        if (in_array(strtolower($method), self::REFUSED, true)) {
            $this->refuse();
        }

        return parent::__call($method, $parameters);
    }

    private function refuse(): never
    {
        throw new LogicException('The audit log is append-only.');
    }
}
