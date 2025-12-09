<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'table_id')) {
                $table->foreignId('table_id')->after('id')->constrained('dining_tables')->cascadeOnDelete();
            }
            if (Schema::hasColumn('bookings', 'table_number')) {
                $table->dropColumn('table_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'table_id')) {
                $table->dropConstrainedForeignId('table_id');
            }
            if (!Schema::hasColumn('bookings', 'table_number')) {
                $table->unsignedTinyInteger('table_number')->after('id')->default(1);
            }
        });
    }
};

