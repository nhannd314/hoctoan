<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('parent_name')->nullable()->after('phone');
            $table->string('avatar')->nullable()->after('parent_name');
            $table->unsignedTinyInteger('grade')->nullable()->after('avatar');
            $table->enum('role', ['user', 'admin'])->default('user')->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'parent_name', 'avatar', 'grade', 'role']);
        });
    }
};
