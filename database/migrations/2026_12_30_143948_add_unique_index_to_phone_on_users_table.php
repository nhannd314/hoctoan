<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Existing numbers are first rewritten to the format the User model stores. If two accounts share a number, adding
     * the index fails and names that number, so that someone can decide which account keeps it.
     */
    public function up(): void
    {
        DB::table('users')->whereNotNull('phone')->select(['id', 'phone'])->lazyById()->each(function (object $user): void {
            $phone = preg_replace(['/[^0-9+]+/', '/^\+840?/'], ['', '0'], $user->phone) ?: null;

            if ($phone !== $user->phone) {
                DB::table('users')->where('id', $user->id)->update(['phone' => $phone]);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone');
        });
    }

    /**
     * Reverse the migrations. The original spelling of the phone numbers is not restored.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
        });
    }
};
