<?php

use App\Support\CustomerIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->select('id_user', 'nama', 'email', 'no_hp')
            ->orderBy('id_user')
            ->get();

        $normalizedUsers = [];
        $seen = [
            'nama' => [],
            'email' => [],
            'no_hp' => [],
        ];
        $duplicates = [];

        foreach ($users as $user) {
            $normalized = [
                'nama' => CustomerIdentity::normalizeName($user->nama),
                'email' => CustomerIdentity::normalizeEmail($user->email),
                'no_hp' => CustomerIdentity::normalizePhone($user->no_hp),
            ];
            $keys = [
                'nama' => CustomerIdentity::nameKey($user->nama),
                'email' => CustomerIdentity::emailKey($user->email),
                'no_hp' => CustomerIdentity::phoneKey($user->no_hp),
            ];

            foreach ($keys as $field => $key) {
                if ($key === null) {
                    continue;
                }

                $seen[$field][$key][] = $user->id_user;

                if (count($seen[$field][$key]) > 1) {
                    $duplicates[$field][$key] = $seen[$field][$key];
                }
            }

            $normalizedUsers[] = [
                'id_user' => $user->id_user,
                'values' => $normalized,
            ];
        }

        if ($duplicates !== []) {
            $affectedIds = [];

            foreach ($duplicates as $groups) {
                foreach ($groups as $ids) {
                    $affectedIds = array_merge($affectedIds, $ids);
                }
            }

            throw new RuntimeException(
                'Customer identity duplicates were found for id_user: '.
                implode(', ', array_unique($affectedIds)).
                '. Resolve them manually before applying this migration.'
            );
        }

        foreach ($normalizedUsers as $user) {
            DB::table('users')
                ->where('id_user', $user['id_user'])
                ->update($user['values']);
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'CREATE UNIQUE INDEX users_nama_unique ON users ((LOWER(nama)))'
            );
        } elseif ($driver === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX users_nama_unique ON users (LOWER(nama))'
            );
        } else {
            throw new RuntimeException(
                'Customer identity indexes are supported only on MySQL and SQLite.'
            );
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('no_hp', 'users_no_hp_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_no_hp_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('DROP INDEX users_nama_unique ON users');
        } else {
            DB::statement('DROP INDEX IF EXISTS users_nama_unique');
        }
    }
};
