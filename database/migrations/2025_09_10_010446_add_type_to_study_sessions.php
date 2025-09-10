<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            // adiciona coluna 'type' para distinguir 'work' e 'break'
            $table->string('type')->default('work')->after('preset_id');
        });
    }

    public function down()
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
