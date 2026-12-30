<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->repairPrimaryKey(
            'pesanan',
            'id_pesanan'
        );
        $this->repairPrimaryKey(
            'detail_pesanan',
            'id_detail'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            'ALTER TABLE `pesanan` MODIFY `id_pesanan` BIGINT UNSIGNED NOT NULL, DROP PRIMARY KEY'
        );
        DB::statement(
            'ALTER TABLE `detail_pesanan` MODIFY `id_detail` BIGINT UNSIGNED NOT NULL, DROP PRIMARY KEY'
        );
    }

    private function repairPrimaryKey(
        string $table,
        string $column
    ): void {
        $definition = DB::selectOne(
            'SHOW COLUMNS FROM `'.$table.'` WHERE Field = ?',
            [$column]
        );

        if (! $definition) {
            throw new RuntimeException(
                'Kolom '.$column.' tidak ditemukan pada tabel '.$table.'.'
            );
        }

        $hasPrimaryKey = $definition->Key === 'PRI';
        $hasAutoIncrement = str_contains(
            strtolower((string) $definition->Extra),
            'auto_increment'
        );

        if ($hasPrimaryKey && $hasAutoIncrement) {
            return;
        }

        $modify = 'ALTER TABLE `'.$table.'` MODIFY `'.$column.'` '
            .'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT';

        if (! $hasPrimaryKey) {
            $modify .= ', ADD PRIMARY KEY (`'.$column.'`)';
        }

        DB::statement($modify);
    }
};
