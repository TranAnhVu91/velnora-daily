<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

/**
 * Chặn seed dữ liệu mẫu trên production.
 *
 * Mọi seeder mẫu đều gọi guardSampleData() ở đầu run() nên cả
 * `db:seed` lẫn `db:seed --class=...` đều bị chặn khi APP_ENV=production,
 * trừ khi người vận hành đặt cờ xác nhận rõ ràng
 * SEED_ALLOW_PRODUCTION=true trong môi trường (không đặt sẵn ở đâu).
 * Seeder không bao giờ tự truncate/migrate:fresh.
 */
trait GuardsSampleData
{
    protected function guardSampleData(): void
    {
        $env = (string) config('app.env', 'production');

        if ($env === 'production'
            && ! filter_var(env('SEED_ALLOW_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException(
                'Đã chặn seed dữ liệu mẫu trên production (APP_ENV=production). '
                .'Nếu thật sự muốn seed, hãy đặt SEED_ALLOW_PRODUCTION=true một cách có chủ đích.'
            );
        }
    }
}
