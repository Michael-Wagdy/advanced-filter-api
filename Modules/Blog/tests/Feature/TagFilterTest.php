<?php

namespace Modules\Blog\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Blog\Models\Article;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Tag;
use Tests\TestCase;

class TagFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_pagination(): void
    {
        Tag::factory()->count(20)->create();

        $response = $this->getJson('/api/v1/blog/tags');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'articles_count', 'created_at', 'updated_at']],
                'links',
                'meta',
            ]);
    }

    public function test_custom_per_page(): void
    {
        Tag::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/blog/tags?per_page=3');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_filter_by_name_exact(): void
    {
        Tag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        Tag::factory()->create(['name' => 'Vue', 'slug' => 'vue']);
        Tag::factory()->create(['name' => 'Lumen', 'slug' => 'lumen']);

        $response = $this->getJson('/api/v1/blog/tags?filter[name][eq]=Laravel');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEquals('Laravel', $response->json('data.0.name'));
    }

    public function test_filter_by_name_like(): void
    {
        Tag::factory()->create(['name' => 'Laravel']);
        Tag::factory()->create(['name' => 'Vue']);
        Tag::factory()->create(['name' => 'Lumen']);

        $response = $this->getJson('/api/v1/blog/tags?filter[name][like]=Lar');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_filter_by_slug_exact(): void
    {
        Tag::factory()->create(['slug' => 'php']);
        Tag::factory()->create(['slug' => 'javascript']);

        $response = $this->getJson('/api/v1/blog/tags?filter[slug][eq]=php');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEquals('php', $response->json('data.0.slug'));
    }

    public function test_sort_by_name_ascending(): void
    {
        Tag::factory()->create(['name' => 'Zebra']);
        Tag::factory()->create(['name' => 'Apple']);
        Tag::factory()->create(['name' => 'Mango']);

        $response = $this->getJson('/api/v1/blog/tags?sort=name&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals('Apple', $data[0]['name']);
        $this->assertEquals('Mango', $data[1]['name']);
        $this->assertEquals('Zebra', $data[2]['name']);
    }

    public function test_sort_by_name_descending(): void
    {
        Tag::factory()->create(['name' => 'Zebra']);
        Tag::factory()->create(['name' => 'Apple']);
        Tag::factory()->create(['name' => 'Mango']);

        $response = $this->getJson('/api/v1/blog/tags?sort=-name&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals('Zebra', $data[0]['name']);
        $this->assertEquals('Mango', $data[1]['name']);
        $this->assertEquals('Apple', $data[2]['name']);
    }

    public function test_articles_count_is_accurate(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        Article::factory()->count(4)->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ])->each(fn ($article) => $article->tags()->attach($tag));

        $response = $this->getJson('/api/v1/blog/tags?per_page=1');

        $response->assertOk();

        $this->assertEquals(4, $response->json('data.0.articles_count'));
    }

    public function test_filter_in_operator(): void
    {
        Tag::factory()->create(['slug' => 'laravel']);
        Tag::factory()->create(['slug' => 'vue']);
        Tag::factory()->create(['slug' => 'react']);

        $response = $this->getJson('/api/v1/blog/tags?filter[slug][in]=laravel,vue&per_page=5');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
