<?php

use App\Models\Modifier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_modifier', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'modifier_id']);
        });

        Modifier::query()
            ->whereNotNull('product_id')
            ->each(fn (Modifier $modifier) => DB::table('product_modifier')->insert([
                'product_id' => $modifier->product_id,
                'modifier_id' => $modifier->id,
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('product_modifier');
    }
};
