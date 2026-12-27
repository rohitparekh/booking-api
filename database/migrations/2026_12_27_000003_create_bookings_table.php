<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            // Times are stored in UTC.
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at');
            $table->string('status');
            $table->unsignedInteger('price_cents');
            $table->timestamps();
        });

        // One person cannot have two bookings whose times overlap. PostgreSQL
        // enforces this even when two requests arrive at the same moment.
        // A booking may start exactly when the previous one ends.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement(<<<'SQL'
            ALTER TABLE bookings ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (staff_id WITH =, tsrange(starts_at, ends_at) WITH &&)
            WHERE (status <> 'cancelled')
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
