<?php

namespace App\Services;

use App\Models\Question;

class ScoringService
{
 public function score(array $questions, array $answers, string $mode, ?string $threshold='umum'): array
 {
  $by=['TWK'=>0,'TIU'=>0,'TKP'=>0]; $correct=0;$wrong=0;$blank=0;$sub=[];$details=[];
  foreach($questions as $q){$a=$answers[(string)$q->id]??null;$cat=$q->category;$points=0;$status='kosong';
   if($a && $cat==='TKP'){$points=(int)($q->weights[$a]??0);$status='terjawab';}
   elseif($a){$points=$a===$q->answer_key?5:0;$status=$points?'benar':'salah';$points?$correct++:$wrong++;}
   else $blank++;
   $by[$cat]+=$points;$sub[$q->subcategory]['total']=($sub[$q->subcategory]['total']??0)+1;$sub[$q->subcategory]['points']=($sub[$q->subcategory]['points']??0)+$points;$sub[$q->subcategory]['answered']=($sub[$q->subcategory]['answered']??0)+($a?1:0);$sub[$q->subcategory]['correct']=($sub[$q->subcategory]['correct']??0)+($status==='benar'?1:0);$sub[$q->subcategory]['wrong']=($sub[$q->subcategory]['wrong']??0)+($status==='salah'?1:0);$sub[$q->subcategory]['blank']=($sub[$q->subcategory]['blank']??0)+($a?0:1);
   $details[]=['id'=>$q->id,'key'=>$q->question_key,'category'=>$cat,'subcategory'=>$q->subcategory,'selected'=>$a,'answer_key'=>$q->answer_key,'weights'=>$q->weights,'points'=>$points,'status'=>$status,'explanation'=>$q->explanation,'option_explanations'=>$q->option_explanations];
  }
  $total=array_sum($by);$answeredCount=count($answers);$max=$mode==='endless'?$answeredCount*5:count($questions)*5;$thresholds=config('skd.scoring.thresholds.'.$threshold,[]);$passed=$mode==='tryout'&&$threshold==='umum' ? collect(['TWK','TIU','TKP'])->every(fn($k)=>$by[$k]>=($thresholds[$k]??PHP_INT_MAX)) : ($mode==='tryout'&&$threshold!=='umum'&&$thresholds ? $total>=($thresholds['TOTAL']??0)&&$by['TIU']>=($thresholds['TIU']??0):null);
  return ['scores'=>$by,'total'=>$total,'max'=>$max,'percentage'=>$max?round($total/$max*100,1):0,'questions_answered'=>$answeredCount,'correct'=>$correct,'wrong'=>$wrong,'blank'=>$blank,'threshold_status'=>$passed,'threshold_type'=>$threshold,'subcategories'=>$sub,'details'=>$details];
 }
}
