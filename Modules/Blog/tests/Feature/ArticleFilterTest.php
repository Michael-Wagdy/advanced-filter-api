<?php

namespace Modules\Blog\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Blog\Models\Article;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Comment;
use Modules\Blog\Models\Tag;
use Tests\TestCase;

class ArticleFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->create(['slug' => 'tech']);
    }

    private function createArticle(array $overrides = []): Article
    {
        $article = Article::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ], $overrides));

        return $article;
    }

    public function test_baseline_pagination(): void
    {
        Article::factory()->count(25)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles');

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'title', 'slug', 'body', 'status', 'view_count', 'user', 'category', 'tags']],
                'links',
                'meta',
            ]);
    }

    public function test_custom_per_page(): void
    {
        Article::factory()->count(5)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles?per_page=3');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_filter_by_status_exact_match(): void
    {
        Article::factory()->count(3)->published()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);
        Article::factory()->count(2)->draft()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles?filter[status][eq]=published');

        $response->assertOk()
            ->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $article) {
            $this->assertEquals('published', $article['status']);
        }
    }

    public function test_filter_by_view_count_greater_than(): void
    {
        $this->createArticle(['view_count' => 10]);
        $this->createArticle(['view_count' => 50]);
        $this->createArticle(['view_count' => 100]);
        $this->createArticle(['view_count' => 200]);

        $response = $this->getJson('/api/v1/blog/articles?filter[view_count][gt]=50');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filter_by_view_count_less_than_or_equal(): void
    {
        $this->createArticle(['view_count' => 10]);
        $this->createArticle(['view_count' => 50]);
        $this->createArticle(['view_count' => 100]);
        $this->createArticle(['view_count' => 200]);

        $response = $this->getJson('/api/v1/blog/articles?filter[view_count][lte]=50');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filter_by_category_slug(): void
    {
        $techCategory = $this->category;
        $healthCategory = Category::factory()->create(['slug' => 'health']);

        Article::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category_id' => $techCategory->id,
        ]);
        Article::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'category_id' => $healthCategory->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles?filter[category.slug][eq]=tech');

        $response->assertOk()
            ->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $article) {
            $this->assertEquals('tech', $article['category']['slug']);
        }
    }

    public function test_filter_by_comment_author_name(): void
    {
        $author = User::factory()->create(['name' => 'John Doe']);
        $otherAuthor = User::factory()->create(['name' => 'Jane Smith']);

        $articleWithJohn = $this->createArticle();
        Comment::factory()->create([
            'article_id' => $articleWithJohn->id,
            'user_id' => $author->id,
        ]);

        $articleWithJane = $this->createArticle();
        Comment::factory()->create([
            'article_id' => $articleWithJane->id,
            'user_id' => $otherAuthor->id,
        ]);

        $this->createArticle();

        $response = $this->getJson('/api/v1/blog/articles?filter[comments.user.name][like]=John');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEquals($articleWithJohn->id, $response->json('data.0.id'));
    }

    public function test_global_full_text_search(): void
    {
        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Introduction to Laravel Framework',
            'body' => 'Laravel is a powerful PHP framework for web applications.',
        ]);
        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Cooking Italian Pasta',
            'body' => 'Learn how to make authentic Italian pasta at home.',
        ]);
        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Advanced PHP Techniques',
            'body' => 'Master advanced PHP patterns and Laravel features.',
        ]);

        $response = $this->getJson('/api/v1/blog/articles?search=Laravel');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_sort_descending(): void
    {
        $this->createArticle(['view_count' => 10, 'title' => 'Low Views']);
        $this->createArticle(['view_count' => 100, 'title' => 'High Views']);
        $this->createArticle(['view_count' => 50, 'title' => 'Medium Views']);

        $response = $this->getJson('/api/v1/blog/articles?sort=-view_count&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals(100, $data[0]['view_count']);
        $this->assertEquals(50, $data[1]['view_count']);
        $this->assertEquals(10, $data[2]['view_count']);
    }

    public function test_sort_ascending(): void
    {
        $this->createArticle(['title' => 'Zebra Article']);
        $this->createArticle(['title' => 'Apple Article']);
        $this->createArticle(['title' => 'Mango Article']);

        $response = $this->getJson('/api/v1/blog/articles?sort=title&per_page=3');

        $response->assertOk();

        $data = $response->json('data');
        $this->assertEquals('Apple Article', $data[0]['title']);
        $this->assertEquals('Mango Article', $data[1]['title']);
        $this->assertEquals('Zebra Article', $data[2]['title']);
    }

    public function test_filter_in_operator(): void
    {
        Article::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'published',
        ]);
        Article::factory()->count(1)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
        ]);
        Article::factory()->count(1)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'archived',
        ]);

        $response = $this->getJson('/api/v1/blog/articles?filter[status][in]=published,draft');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_filter_filled_operator(): void
    {
        $this->createArticle(['published_at' => now()]);
        $this->createArticle(['published_at' => null]);

        $response = $this->getJson('/api/v1/blog/articles?filter[published_at][filled]=1&per_page=2');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_filter_empty_operator(): void
    {
        $this->createArticle(['published_at' => now()]);
        $this->createArticle(['published_at' => null]);

        $response = $this->getJson('/api/v1/blog/articles?filter[published_at][empty]=1&per_page=2');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_filter_by_date_comparison(): void
    {
        $this->createArticle(['published_at' => now()->subDays(5)]);
        $this->createArticle(['published_at' => now()->subDays(2)]);
        $this->createArticle(['published_at' => now()->addDays(2)]);
        $this->createArticle(['published_at' => null]);

        $response = $this->getJson('/api/v1/blog/articles?filter[published_at][gte]=' . now()->subDays(3)->toDateString());

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_combined_filters(): void
    {
        $otherCategory = Category::factory()->create(['slug' => 'science']);

        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'view_count' => 500,
        ]);
        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
            'view_count' => 50,
        ]);
        Article::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $otherCategory->id,
            'status' => 'published',
            'view_count' => 500,
        ]);

        $response = $this->getJson('/api/v1/blog/articles?filter[status][eq]=published&filter[view_count][gt]=100&filter[category.slug][eq]=tech');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_response_includes_eager_loaded_relations(): void
    {
        $article = $this->createArticle();
        $tag = Tag::factory()->create();
        $article->tags()->attach($tag);
        Comment::factory()->count(2)->create([
            'article_id' => $article->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles?per_page=1');

        $response->assertOk();

        $data = $response->json('data.0');
        $this->assertArrayHasKey('user', $data);
        $this->assertArrayHasKey('category', $data);
        $this->assertArrayHasKey('tags', $data);
        $this->assertArrayHasKey('comments_count', $data);
        $this->assertEquals(2, $data['comments_count']);
    }

    public function test_performance_telemetry_headers_when_debug_enabled(): void
    {
        config(['app.debug' => true]);

        Article::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles');

        $response->assertOk();
        $response->assertHeader('X-Request-Time');
        $response->assertHeader('X-Db-Query-Count');
        $response->assertHeader('X-Db-Query-Time');
        $response->assertHeader('X-Memory-Used');
        $response->assertHeader('X-Memory-Peak');
    }

    public function test_no_telemetry_headers_when_debug_disabled(): void
    {
        config(['app.debug' => false]);

        Article::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->getJson('/api/v1/blog/articles');

        $response->assertOk();
        $response->assertHeaderMissing('X-Request-Time');
        $response->assertHeaderMissing('X-Db-Query-Count');
    }
}
