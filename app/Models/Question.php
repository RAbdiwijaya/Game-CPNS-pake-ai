<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
 protected $fillable=['question_key','category','subcategory','difficulty','prompt','stimulus','options','answer_key','weights','explanation','option_explanations','reference','active','quality_status'];
 protected function casts(): array { return ['stimulus'=>'array','options'=>'array','weights'=>'array','option_explanations'=>'array','active'=>'boolean']; }
}
