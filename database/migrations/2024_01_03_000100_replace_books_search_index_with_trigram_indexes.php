<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Book::scopeSearch() matches substrings with ILIKE '%term%'. The original
 * tsvector GIN index only serves the @@ full-text operator, so the planner never
 * used it for these queries. Trigram (pg_trgm) GIN indexes do serve ILIKE with a
 * leading wildcard, one per searched column. The author match is resolved to
 * ids first and filtered through books.author_id, which PostgreSQL does not
 * index automatically for foreign keys; category_id is indexed for the filter.
 */
return new class () extends Migration {
    private const TRIGRAM_INDEXES = [
        'books_title_trgm' => ['books', 'title'],
        'books_isbn_trgm' => ['books', 'isbn'],
        'books_publisher_trgm' => ['books', 'publisher'],
        'authors_name_trgm' => ['authors', 'name'],
    ];

    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->index('author_id');
            $table->index('category_id');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('DROP INDEX IF EXISTS books_search_idx');

        foreach (self::TRIGRAM_INDEXES as $index => [$table, $column]) {
            DB::statement("CREATE INDEX {$index} ON {$table} USING GIN ({$column} gin_trgm_ops)");
        }
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex(['author_id']);
            $table->dropIndex(['category_id']);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (array_keys(self::TRIGRAM_INDEXES) as $index) {
            DB::statement("DROP INDEX IF EXISTS {$index}");
        }

        DB::statement(
            'CREATE INDEX books_search_idx ON books USING GIN '
            . "(to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(isbn, '')))"
        );
    }
};
