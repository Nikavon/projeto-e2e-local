<?php

use App\Enums\FlowTypes;
use App\Models\Family;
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
        Schema::create('planned_transactions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignIdFor(Family::class);
            $table->string('signature');
            $table->string('description');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->double('expected_amount')->default(0);
            $table->enum('type', FlowTypes::cases());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planned_transactions');
    }
};
