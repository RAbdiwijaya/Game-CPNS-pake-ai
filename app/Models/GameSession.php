<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class GameSession extends Model
{
 use HasUuids;
 protected $fillable=['mode','threshold_type','status','question_ids','answers','started_at','deadline_at','finished_at','time_limit_seconds','result'];
 protected function casts(): array { return ['question_ids'=>'array','answers'=>'array','started_at'=>'immutable_datetime','deadline_at'=>'immutable_datetime','finished_at'=>'immutable_datetime','result'=>'array']; }
}
