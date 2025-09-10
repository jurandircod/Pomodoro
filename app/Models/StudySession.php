<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudySession extends Model {
    protected $fillable = ['theme_id','preset_id','started_at','ended_at','duration_minutes','type'];

    protected $dates = ['started_at','ended_at'];

    public function theme() { return $this->belongsTo(Theme::class); }
    public function preset() { return $this->belongsTo(Preset::class); }
}
