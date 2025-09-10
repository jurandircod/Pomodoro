<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
public function up() {
Schema::create('study_sessions', function (Blueprint $table) {
$table->id();
$table->foreignId('theme_id')->constrained('themes')->onDelete('cascade');
$table->foreignId('preset_id')->constrained('presets')->onDelete('cascade');
$table->timestamp('started_at');
$table->timestamp('ended_at')->nullable();
$table->integer('duration_minutes')->nullable();
$table->timestamps();
});
}


public function down() {
Schema::dropIfExists('study_sessions');
}
};