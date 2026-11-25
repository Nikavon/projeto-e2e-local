<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->string('invite_code')->nullable()->after('name');
        });

        DB::table('families')->get()->each(function ($family) {
            $invite_code = random_sha256();
            DB::table('families')->where('id', $family->id)->update(['invite_code' => $invite_code]);
        });

        Schema::table('families', function (Blueprint $table) {
            $table->string('invite_code')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn('invite_code');
        });
    }
};
