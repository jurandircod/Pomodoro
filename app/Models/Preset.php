<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class Preset extends Model {
protected $fillable = ['name','work_minutes','break_minutes','long_break_minutes','cycles_before_long'];


public function sessions() {
return $this->hasMany(StudySession::class);
}
}