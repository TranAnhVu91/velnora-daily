<?php
namespace Database\Seeders;
use App\Models\Newsletter;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 10 email đăng ký nhận tin mẫu, duy nhất. */
class NewsletterSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        DB::transaction(function () {
            for ($n = 1; $n <= 10; $n++) {
                Newsletter::updateOrCreate(
                    ['email' => sprintf('newsletter%02d@example.com', $n)],
                    [
                        'status' => $n === 10 ? 'unsubscribed' : 'subscribed',
                        'source' => 'seed',
                        'subscribed_at' => '2026-12-0'.min($n, 9).' 09:00:00',
                        'unsubscribed_at' => $n === 10 ? '2026-12-12 09:00:00' : null,
                    ]
                );
            }
        });
    }
}
