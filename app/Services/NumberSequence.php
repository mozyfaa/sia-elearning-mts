<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use OverflowException;

/** The caller must save the generated number before generating another and commit in the same transaction. */
class NumberSequence
{
    public function next(string $modelClass, string $column, string $prefix): string
    {
        /** @var Model $model */
        $model = new $modelClass;
        $connection = $model->getConnection();
        if ($connection->transactionLevel() === 0) {
            throw new LogicException('Generator nomor harus dipanggil dalam transaksi database.');
        }
        // SQLite has one writer; this branch exists only for isolated application tests.
        if ($connection->getDriverName() === 'sqlite' && app()->environment('testing')) {
            $last = $model->newQuery()->where($column, 'like', $prefix.'%')->pluck($column)
                ->filter(fn ($number) => preg_match('/^'.preg_quote($prefix, '/').'[0-9]{4}$/D', $number))->sortDesc()->first();
            $next = $last === null ? 1 : (int) substr($last, -4) + 1;
            if ($next > 9999) {
                throw new OverflowException('Urutan nomor empat digit telah habis.');
            }

            return $prefix.sprintf('%04d', $next);
        }
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new LogicException('Generator nomor memerlukan penguncian baris MySQL atau MariaDB.');
        }

        // A persistent row serializes even the first allocation, when no numbered row exists.
        $anchor = $connection->table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first();
        if (! $anchor) {
            throw new LogicException('Baris pengunci migrasi users tidak ditemukan.');
        }

        $last = $model->newQuery()->where($column, 'like', $prefix.'%')
            ->whereRaw("CHAR_LENGTH(`$column`) = ?", [strlen($prefix) + 4])
            ->whereRaw("RIGHT(`$column`, 4) REGEXP '^[0-9]{4}$'")
            ->orderByDesc($column)->lockForUpdate()->value($column);
        $next = $last === null ? 1 : ((int) substr($last, -4)) + 1;
        if ($next > 9999) {
            throw new OverflowException('Urutan nomor empat digit telah habis.');
        }

        return $prefix.sprintf('%04d', $next);
    }
}
