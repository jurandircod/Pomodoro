<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
public function up() {
Schema::create('presets', function (Blueprint $table) {
$table->id();
$table->string('name');
$table->integer('work_minutes');
$table->integer('break_minutes');
$table->integer('long_break_minutes')->default(15);
$table->integer('cycles_before_long')->default(4);
$table->timestamps();
});
}


public function down() {
Schema::dropIfExists('presets');
}
};