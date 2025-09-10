<?php
namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class Theme extends Model {
protected $fillable = ['name','color'];


public function sessions() {
return $this->hasMany(StudySession::class);
}
}