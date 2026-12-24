<?php

use App\Enums\ReservationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('book_id')->constrained('books')->cascadeOnDelete();
            $table->timestamp('reserved_at');
            $table->timestamp('expires_at')->nullable();
            $table->enum('status', ReservationStatus::values())->default(ReservationStatus::Pending->value);
            $table->timestamps();

            $table->index(['book_id', 'status', 'reserved_at']);
            $table->index(['user_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX reservations_one_pending_per_member '
                . "ON reservations (user_id, book_id) WHERE status = 'pending'"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
