<?php
namespace Database\Factories;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Page> */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Trang nội dung '.Str::upper(Str::random(5));
        return [
            'title' => $title, 'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'content' => 'Bản dự thảo — chờ phê duyệt. Nội dung chính thức sẽ được cập nhật trước khi vận hành thật.',
            'status' => 'draft', 'meta_title' => $title.' | VELNORA DAILY',
            'meta_description' => $title.' tại VELNORA DAILY.', 'published_at' => null,
        ];
    }
    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published', 'published_at' => now()->subDay()]);
    }
}
