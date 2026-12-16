<?php

use App\Enums\BorrowStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('borrow_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('book_id')->constrained('books')->restrictOnDelete();
            $table->foreignUuid('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->enum('status', BorrowStatus::values())->default(BorrowStatus::Borrowed->value);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['book_id', 'status']);
            $table->index('due_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE borrow_records ADD CONSTRAINT borrow_records_dates_check '
                . 'CHECK (due_at >= borrowed_at AND (returned_at IS NULL OR returned_at >= borrowed_at))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_records');
    }
};
