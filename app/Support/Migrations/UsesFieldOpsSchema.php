<?php

namespace App\Support\Migrations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;

/**
 * Shared schema primitives for the FieldOps MySQL/MariaDB schema.
 *
 * All timestamps are DATETIME(6) in UTC; public identifiers are CHAR(26)
 * ascii_bin; tenant-owned tables use composite foreign keys so a row can
 * never reference a parent belonging to another tenant.
 */
trait UsesFieldOpsSchema
{
    protected function timestamps6(Blueprint $table): void
    {
        $table->dateTime('created_at', 6)->nullable();
        $table->dateTime('updated_at', 6)->nullable();
    }

    protected function softDeletes6(Blueprint $table): void
    {
        $table->dateTime('deleted_at', 6)->nullable();
    }

    protected function ulidColumn(Blueprint $table, string $name = 'public_id'): ColumnDefinition
    {
        return $table->char($name, 26)->charset('ascii')->collation('ascii_bin');
    }

    protected function asciiColumn(Blueprint $table, string $name, int $length): ColumnDefinition
    {
        return $table->string($name, $length)->charset('ascii')->collation('ascii_bin');
    }

    protected function tenantOwned(Blueprint $table): void
    {
        $name = $table->getTable();

        $table->unsignedBigInteger('tenant_id');
        $table->unique(['tenant_id', 'id'], "uq_{$name}_tenant_id");
        $table->foreign('tenant_id', "fk_{$name}_tenant")
            ->references('id')->on('tenants')
            ->restrictOnDelete()->restrictOnUpdate();
    }

    /**
     * Composite FK to another tenant-owned table — blocks cross-tenant links.
     */
    protected function tenantFk(
        Blueprint $table,
        string $column,
        string $parentTable,
        ?string $constraint = null,
    ): void {
        $constraint ??= 'fk_'.$table->getTable().'_'.$column;

        $table->foreign(['tenant_id', $column], $constraint)
            ->references(['tenant_id', 'id'])->on($parentTable)
            ->restrictOnDelete()->restrictOnUpdate();
    }

    /**
     * Single-column FK to a global or platform table.
     */
    protected function globalFk(
        Blueprint $table,
        string $column,
        string $parentTable,
        ?string $constraint = null,
        string $referencedColumn = 'id',
    ): void {
        $constraint ??= 'fk_'.$table->getTable().'_'.$column;

        $table->foreign($column, $constraint)
            ->references($referencedColumn)->on($parentTable)
            ->restrictOnDelete()->restrictOnUpdate();
    }

    protected function money(Blueprint $table, string $name, bool $nullable = false): ColumnDefinition
    {
        $column = $table->decimal($name, 19, 4);

        return $nullable ? $column->nullable() : $column;
    }

    protected function quantity(Blueprint $table, string $name, bool $nullable = false): ColumnDefinition
    {
        $column = $table->decimal($name, 20, 6);

        return $nullable ? $column->nullable() : $column;
    }

    protected function percent(Blueprint $table, string $name, bool $nullable = false): ColumnDefinition
    {
        $column = $table->decimal($name, 9, 6);

        return $nullable ? $column->nullable() : $column;
    }

    protected function coordinates(Blueprint $table, string $name, bool $nullable = true): ColumnDefinition
    {
        $column = $table->decimal($name, 10, 7);

        return $nullable ? $column->nullable() : $column;
    }

    protected function state(Blueprint $table, string $name = 'status'): ColumnDefinition
    {
        return $table->string($name, 30);
    }

    /**
     * Generated column that keeps a code unique while allowing soft deletes.
     */
    protected function activeCode(Blueprint $table, string $code = 'code', int $length = 50): void
    {
        $table->string("{$code}_active", $length)
            ->storedAs("if(deleted_at is null, {$code}, null)");
    }

    /**
     * Laravel's schema builder does not expose CHECK constraints; add them
     * explicitly where the database must reject structurally invalid data.
     */
    protected function addCheck(string $table, string $name, string $condition): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$condition})");
        }
    }
}
