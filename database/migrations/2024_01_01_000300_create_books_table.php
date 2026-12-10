<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->constrained('categories')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignUuid('author_id')->constrained('authors')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('isbn', 17)->unique();
            $table->string('title')->index();
            $table->string('publisher', 150)->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->string('language', 40)->default('English');
            $table->string('shelf_location', 40)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE books ADD CONSTRAINT books_copies_check '
                . 'CHECK (available_copies >= 0 AND available_copies <= total_copies)'
            );
            DB::statement(
                'CREATE INDEX books_search_idx ON books USING GIN '
                . "(to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(isbn, '')))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
