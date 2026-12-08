<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    foreach (['posts', 'commentaires'] as $t) {
        Schema::table($t, function (Blueprint $table) use ($t) {
            $table->string('ai_status', 20)->default('unchecked');
            $table->string('ai_category', 30)->nullable();
            $table->unsignedTinyInteger('ai_score')->nullable();
            $table->string('ai_reason')->nullable();
            if (!Schema::hasColumn($t, 'is_hidden')) {
                $table->boolean('is_hidden')->default(false);
            }
        });
    }
}

public function down()
{
    foreach (['posts', 'commentaires'] as $t) {
        Schema::table($t, function (Blueprint $table) {
            $table->dropColumn(['ai_status', 'ai_category', 'ai_score', 'ai_reason']);
        });
    }
}
};
