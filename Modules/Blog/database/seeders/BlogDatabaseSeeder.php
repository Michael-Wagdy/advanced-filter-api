<?php

namespace Modules\Blog\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Blog\Models\Article;
use Modules\Blog\Models\Category;
use Modules\Blog\Models\Tag;

class BlogDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Seeding Blog module...');

        $userIds = $this->seedUsers();
        $categoryIds = $this->seedCategories();
        $tagIds = $this->seedTags();

        $this->seedArticles($userIds, $categoryIds, $tagIds);

        $this->command?->info('Blog module seeded successfully.');
    }

    private function seedUsers(): array
    {
        $count = User::count();
        if ($count >= 10) {
            return User::pluck('id')->toArray();
        }

        $users = [];
        $chunks = range(1, 10);
        $batch = [];

        foreach ($chunks as $i) {
            $batch[] = [
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail() . $i,
                'password' => bcrypt('password'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('users')->insert($batch);

        return User::pluck('id')->toArray();
    }

    private function seedCategories(): array
    {
        $categories = [
            'Technology', 'Lifestyle', 'Business', 'Science', 'Health',
            'Education', 'Entertainment', 'Sports', 'Travel', 'Food',
        ];

        $batch = [];
        foreach ($categories as $name) {
            $slug = str($name)->slug()->toString();
            $batch[] = [
                'name' => $name,
                'slug' => $slug,
                'description' => fake()->sentence(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('categories')->insert($batch);

        return Category::pluck('id')->toArray();
    }

    private function seedTags(): array
    {
        $tagNames = [
            'laravel', 'php', 'javascript', 'react', 'vue',
            'docker', 'api', 'database', 'frontend', 'backend',
            'devops', 'testing', 'security', 'performance', 'cloud',
        ];

        $batch = [];
        foreach ($tagNames as $name) {
            $batch[] = [
                'name' => $name,
                'slug' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('tags')->insert($batch);

        return Tag::pluck('id')->toArray();
    }

    private function seedArticles(array $userIds, array $categoryIds, array $tagIds): void
    {
        $totalArticles = 105_000;
        $chunkSize = 5_000;
        $statuses = ['draft', 'published', 'archived'];
        $faker = \Faker\Factory::create();

        $this->command?->info("Generating {$totalArticles} articles...");

        for ($offset = 0; $offset < $totalArticles; $offset += $chunkSize) {
            $articles = [];
            $comments = [];
            $articleTags = [];

            $currentChunk = min($chunkSize, $totalArticles - $offset);

            for ($i = 0; $i < $currentChunk; $i++) {
                $articleId = $offset + $i + 1;
                $title = $faker->sentence(4);
                $status = $statuses[array_rand($statuses)];

                $articles[] = [
                    'id' => $articleId,
                    'user_id' => $userIds[array_rand($userIds)],
                    'category_id' => $categoryIds[array_rand($categoryIds)],
                    'title' => $title,
                    'slug' => str($title)->slug()->toString() . "-{$articleId}",
                    'body' => $faker->paragraphs(3, true),
                    'status' => $status,
                    'view_count' => $faker->numberBetween(0, 10000),
                    'published_at' => $status === 'published' ? $faker->dateTimeBetween('-1 year', 'now') : null,
                    'created_at' => $faker->dateTimeBetween('-2 years', 'now'),
                    'updated_at' => now(),
                ];

                if ($status === 'published' && mt_rand(1, 3) === 1) {
                    $commentCount = mt_rand(1, 5);
                    for ($c = 0; $c < $commentCount; $c++) {
                        $comments[] = [
                            'article_id' => $articleId,
                            'user_id' => $userIds[array_rand($userIds)],
                            'body' => $faker->paragraph(),
                            'created_at' => $faker->dateTimeBetween('-1 year', 'now'),
                            'updated_at' => now(),
                        ];
                    }
                }

                $tagCount = mt_rand(0, 3);
                if ($tagCount > 0 && count($tagIds) > 0) {
                    $shuffled = $tagIds;
                    shuffle($shuffled);
                    $selectedTags = array_slice($shuffled, 0, min($tagCount, count($tagIds)));
                    foreach ($selectedTags as $tagId) {
                        $articleTags[] = [
                            'article_id' => $articleId,
                            'tag_id' => $tagId,
                        ];
                    }
                }
            }

            DB::table('articles')->insert($articles);

            if (!empty($comments)) {
                DB::table('comments')->insert($comments);
            }

            if (!empty($articleTags)) {
                DB::table('article_tag')->insert($articleTags);
            }

            $this->command?->info("  Inserted articles {$offset} to " . ($offset + $currentChunk - 1));
        }

        $this->command?->info("Total articles: " . number_format(Article::count()));
        $this->command?->info("Total comments: " . number_format(DB::table('comments')->count()));
    }
}
