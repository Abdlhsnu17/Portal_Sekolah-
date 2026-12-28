<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('entitlement_days')->default(12);
            $table->timestamps();
            $table->unique(['teacher_id', 'year']);
            $table->unique(['staff_member_id', 'year']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('request_type', 20)->nullable()->after('approval_status');
            $table->string('request_group')->nullable()->index()->after('request_type');
            $table->unsignedSmallInteger('leave_year')->nullable()->after('request_group');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex(['request_group']);
            $table->dropColumn(['request_type', 'request_group', 'leave_year']);
        });
        Schema::dropIfExists('leave_balances');
    }
};
