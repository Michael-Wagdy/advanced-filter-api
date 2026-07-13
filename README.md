# Forbse — Advanced Filtering System (Laravel Modules)

Modular Laravel application demonstrating clean architecture with an advanced filter engine.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class="Modules\Blog\Database\Seeders\BlogDatabaseSeeder"
```

### Seeder

The seeder runs as a single `BlogDatabaseSeeder` that bulk-inserts all data using `DB::table()`:

| Entity | Count | Method |
|--------|-------|--------|
| Users | 10 | Bulk insert (if not already present) |
| Categories | 10 | Hardcoded list (Technology, Lifestyle, Business, etc.) |
| Tags | 15 | Hardcoded list (laravel, php, javascript, react, etc.) |
| Articles | 105,000 | Bulk insert in 5,000-chunk batches |
| Comments | ~35,000 | 1–5 comments per published article (33% chance) |
| Article–Tag pivot | ~150,000 | 0–3 random tags per article |

## Running Tests

```bash
php artisan test --testsuite=ModuleFeature
```

Or run all tests:

```bash
php artisan test
```

## Architecture

### Models & Relationships

```
User
 ├── hasMany → Article
 └── hasMany → Comment

Category
 └── hasMany → Article

Article
 ├── belongsTo → User
 ├── belongsTo → Category
 ├── belongsToMany → Tag (pivot: article_tag)
 └── hasMany → Comment

Tag
 └── belongsToMany → Article

Comment
 ├── belongsTo → Article
 └── belongsTo → User
```

### Filter Engine (`app/Filters/`)

Reusable, config-driven pipeline filters that live in the main app (not the module) so they can be shared across any module:

| Filter | Purpose |
|--------|---------|
| `FieldFilter` | Filters on direct model fields (`status`, `view_count`, `published_at`, etc.) |
| `RelationFilter` | Filters on related model fields (`category.slug`, `user.name`, nested `comments.user.name`) |
| `SearchFilter` | Full-text search across columns (LIKE on SQLite, `whereFullText` on MySQL/Postgres) |
| `SortFilter` | Whitelisted sort with `-field` prefix for descending |
| `Operators` (trait) | Shared operator logic: `eq`, `gt`, `gte`, `lt`, `lte`, `like`, `in`, `empty`, `filled` |

### API Endpoints

| Method | URI | Description |
|--------|-----|-------------|
| GET | `/api/v1/blog/articles` | List articles with filtering, search, sort, pagination |
| GET | `/api/v1/blog/categories` | List categories with filtering, sort, pagination |
| GET | `/api/v1/blog/tags` | List tags with filtering, sort, pagination |

### Filtering Examples

```
# Exact match
GET /api/v1/blog/articles?filter[status][eq]=published

# Number comparison
GET /api/v1/blog/articles?filter[view_count][gt]=100
GET /api/v1/blog/articles?filter[view_count][lte]=500

# Date comparison
GET /api/v1/blog/articles?filter[published_at][gte]=2024-01-01

# Multiple values
GET /api/v1/blog/articles?filter[status][in]=published,draft

# Empty / filled
GET /api/v1/blog/articles?filter[published_at][filled]=1

# Text matching
GET /api/v1/blog/articles?filter[name][like]=Laravel

# Related model filter
GET /api/v1/blog/articles?filter[category.slug][eq]=tech

# Nested relation filter
GET /api/v1/blog/articles?filter[comments.user.name][like]=John

# Global search
GET /api/v1/blog/articles?search=Laravel

# Combined filters + sort + pagination
GET /api/v1/blog/articles?filter[status][eq]=published&filter[view_count][gte]=50&sort=-view_count&per_page=10
```

## Future Extensibility: Scaling to Millions of Records via Search Engines

As your dataset grows beyond what a relational database can efficiently handle (typically 1M+ rows), you can integrate external search engines like **Elasticsearch**, **Meilisearch**, or **Algolia** to maintain performant filtering.

### Integration Strategy

1. **Index Sync**: Use Laravel Observers or Event Listeners to sync database changes to the search engine index in real-time or via queued jobs.

2. **Filter Adaptation**: Extend the existing filter classes to support search engine queries while maintaining the same API contract:
   ```php
   class ArticleSearchFilter extends FieldFilter
   {
       public function applyToSearch($query): mixed
       {
           // Convert filter parameters to Elasticsearch/Meilisearch query DSL
       }
   }
   ```

3. **Query Offloading**: Modify the repository/controller layer to route queries to the appropriate backend based on dataset size or configuration:
   ```php
   if ($articlesCount > config('services.search.threshold')) {
       return $this->searchService->filter($filters);
   }
   return Article::filter($filters)->paginate();
   ```

4. **Full-Text Search**: Leverage built-in full-text capabilities (already defined in migrations) as a fallback while integrating advanced search features like typo tolerance, faceted search, and relevance scoring.

### Performance Considerations

- **Compound indexes** on `[status, view_count]` and `[category_id, status]` for efficient filtered queries on 100k+ rows.
- **Queue Indexing**: Use Laravel's queue system (Redis, SQS) for index synchronization to avoid blocking HTTP requests.
- **Caching Caveat**: Avoid naive query-result caching — high-cardinality filter combinations cause cache explosion and stale-data invalidation problems. Prefer search engine offloading (Elasticsearch, OpenSearch) or ETag-based HTTP caching instead.
- **Read Replicas**: For write-heavy workloads, route read queries to database replicas.
- **Lazy Indexing**: For extremely large datasets, index asynchronously and accept eventual consistency.
