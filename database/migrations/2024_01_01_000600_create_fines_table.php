<?php

use App\Enums\FineStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('borrow_record_id')->unique()->constrained('borrow_records')->cascadeOnDelete();
            $table->unsignedInteger('days_overdue');
            $table->decimal('amount', 10, 2);
            $table->enum('status', FineStatus::values())->default(FineStatus::Unpaid->value)->index();
            $table->timestamp('paid_at')->nullable();
            $table->foreignUuid('settled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE fines ADD CONSTRAINT fines_amount_check CHECK (amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
