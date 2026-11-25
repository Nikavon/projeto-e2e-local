<?php

use App\Models\Family;
use App\Models\User;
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
        Schema::create('family_user', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignIdFor(Family::class);
            $table->foreignIdFor(User::class);
        });

        $users = DB::table('users')->select('id', 'family_id')->get();

        foreach ($users as $user) {
            if ($user->family_id) {
                DB::table('family_user')->insert([
                    'user_id' => $user->id,
                    'family_id' => $user->family_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeignIdFor(Family::class);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignIdFor(Family::class)->nullable();
        });

        $accountFamilies = DB::table('family_user')->select('id', 'user_id', 'family_id')->get();

        foreach ($accountFamilies as $accountFamily) {
            DB::table('users')->where('id', $accountFamily->user_id)->update(['family_id' => $accountFamily->family_id]);

            DB::table('family_user')->where('id', $accountFamily->id)->delete();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignIdFor(Family::class)->nullable(false)->change();
        });

        Schema::dropIfExists('family_user');
    }
};
