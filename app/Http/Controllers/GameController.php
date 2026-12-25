<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Question;
use App\Services\ScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GameController
{
 public function start(Request $request): JsonResponse
 {
  $data=$request->validate(['mode'=>'required|in:endless,tryout','categories'=>'array','categories.*'=>'in:TWK,TIU,TKP','difficulty'=>'array','difficulty.*'=>'in:mudah,sedang,sulit','duration'=>'nullable|in:100,130','threshold'=>'nullable|in:umum,cumlaude_diaspora,disabilitas_papua,olahragawan','question_ids'=>'sometimes|array|min:1','question_ids.*'=>'integer']);
  $q=Question::where('active',true)->where('quality_status','approved');
  if(!empty($data['question_ids']))$q->whereIn('id',$data['question_ids']);
  if(($data['mode']??'')==='endless'){if(empty($data['question_ids'])&&!empty($data['categories']))$q->whereIn('category',$data['categories']);if(empty($data['question_ids'])&&!empty($data['difficulty']))$q->whereIn('difficulty',$data['difficulty']);$questions=$q->inRandomOrder()->get();$limit=null;}
  else {$counts=config('skd.tryout.counts');$questions=collect();foreach($counts as $category=>$count){$batch=(clone $q)->where('category',$category)->inRandomOrder()->limit($count)->get();if($batch->count()<$count)return response()->json(['message'=>"Bank soal $category belum cukup tersedia."],422);$questions=$questions->concat($batch);} $questions=$questions->shuffle()->values();$limit=(int)($data['duration']??100)*60;}
  if($questions->isEmpty())return response()->json(['message'=>'Belum ada soal aktif untuk pilihan ini.'],422);
  $now=now();$maps=[];$public=[];
  foreach($questions as $question){$items=[];foreach($question->options as $key=>$text){$oid=(string)Str::uuid();$items[]=['id'=>$oid,'text'=>$text];$maps[(string)$question->id][$oid]=$key;}shuffle($items);$public[]=['id'=>$question->id,'key'=>$question->question_key,'category'=>$question->category,'subcategory'=>$question->subcategory,'difficulty'=>$question->difficulty,'prompt'=>$question->prompt,'stimulus'=>$question->stimulus,'options'=>$items];}
  $session=GameSession::create(['mode'=>$data['mode'],'threshold_type'=>$data['threshold']??'umum','question_ids'=>$questions->pluck('id')->all(),'answers'=>['__map'=>$maps,'items'=>[]],'started_at'=>$now,'deadline_at'=>$limit?$now->copy()->addSeconds($limit):null,'time_limit_seconds'=>$limit]);
  return response()->json(['session_id'=>$session->id,'mode'=>$session->mode,'server_now'=>$now->toIso8601String(),'started_at'=>$now->toIso8601String(),'deadline_at'=>$session->deadline_at?->toIso8601String(),'duration_seconds'=>$limit,'questions'=>$public]);
 }
 public function answer(Request $request,string $id): JsonResponse
 {
  $data=$request->validate(['question_id'=>'required|integer','option_id'=>'nullable|string','elapsed_ms'=>'required|integer|min:0|max:86400000','opened'=>'required|boolean','flagged'=>'sometimes|boolean']);
  $s=GameSession::whereKey($id)->where('status','active')->firstOrFail();$expired=$this->expired($s);
  abort_unless(in_array((int)$data['question_id'],$s->question_ids,true),404);$state=$s->answers;$maps=$state['__map'];$items=$state['items']??[];$qid=(string)$data['question_id'];
  if(!empty($data['option_id'])&&!isset($maps[$qid][$data['option_id']]))return response()->json(['message'=>'Pilihan tidak valid.'],422);
  $prev=$items[$qid]??['elapsed_ms'=>0];$requested=$data['option_id']??($prev['option_id']??null);$accepted=$expired&&$requested!==($prev['option_id']??null)?($prev['option_id']??null):$requested;$items[$qid]=['option_id'=>$accepted,'elapsed_ms'=>max((int)($prev['elapsed_ms']??0),(int)$data['elapsed_ms']),'opened'=>(bool)($data['opened']||($prev['opened']??false)),'flagged'=>(bool)($data['flagged']??($prev['flagged']??false))];
  $state['items']=$items;$s->answers=$state;$s->save();if($expired)return response()->json(['message'=>'Waktu tryout habis.'],409);return response()->json(['ok'=>true,'saved_at'=>now()->toIso8601String()]);
 }
 public function finish(Request $request,string $id,ScoringService $scoring): JsonResponse
 {
  $s=GameSession::whereKey($id)->where('status','active')->firstOrFail();if(!$this->expired($s))$request->validate(['confirm'=>'required|accepted']);
  $items=$s->answers['items']??[];$selected=[];$seconds=[];foreach($items as $qid=>$item){$oid=$item['option_id']??null;$key=$oid?($s->answers['__map'][$qid][$oid]??null):null;if($key)$selected[$qid]=$key;$seconds[$qid]=round(($item['elapsed_ms']??0)/1000,1);}
  $questions=Question::whereIn('id',$s->question_ids)->get()->keyBy('id');$ordered=collect($s->question_ids)->map(fn($qid)=>$questions[$qid])->filter()->values();$result=$scoring->score($ordered->all(),$selected,$s->mode,$s->threshold_type);
  foreach($result['details'] as $index=>&$detail){$q=$questions[$detail['id']];$answer=$items[(string)$q->id]??[];$detail['number']=$index+1;$detail['duration_seconds']=$seconds[(string)$q->id]??0;$detail['opened']=(bool)($answer['opened']??false);$detail['flagged']=(bool)($answer['flagged']??false);$detail['prompt']=$q->prompt;$detail['options']=$q->options;$detail['difficulty']=$q->difficulty;$detail['stimulus']=$q->stimulus;}unset($detail);
  $result['session_id']=$s->id;$result['mode']=$s->mode;$result['started_at']=$s->started_at->toIso8601String();$result['finished_at']=now()->toIso8601String();$result['duration_seconds']=$s->started_at->diffInSeconds(now());$result['remaining_seconds']=$s->deadline_at?max(0,now()->diffInSeconds($s->deadline_at,false)):null;$result['answered']=count($selected);$result['seen']=collect($items)->where('opened',true)->count();$result['time_stats']=$this->timeStats($result['details']);
  $s->status='finished';$s->finished_at=now();$s->result=$result;$s->save();return response()->json($result);
 }
 public function result(string $id): JsonResponse { $s=GameSession::whereKey($id)->where('status','finished')->firstOrFail();return response()->json($s->result); }
 private function expired(GameSession $s): bool {return $s->deadline_at && now()->greaterThanOrEqualTo($s->deadline_at);}
 private function timeStats(array $details): array { $out=[];foreach(['TWK','TIU','TKP'] as $cat){$all=array_values(array_filter($details,fn($d)=>$d['category']===$cat));$rows=array_values(array_filter($all,fn($d)=>$d['opened']));$sum=array_sum(array_column($rows,'duration_seconds'));$out[$cat]=['seconds'=>round($sum,1),'average_seconds'=>count($rows)?round($sum/count($rows),1):0,'questions'=>count($rows),'total_questions'=>count($all)];} $subs=[];foreach($details as $d){if(!$d['opened'])continue;$key=$d['subcategory'];$subs[$key]['seconds']=($subs[$key]['seconds']??0)+$d['duration_seconds'];$subs[$key]['count']=($subs[$key]['count']??0)+1;}foreach($subs as &$s)$s['average_seconds']=round($s['seconds']/$s['count'],1);$seen=array_values(array_filter($details,fn($d)=>$d['opened']));return ['categories'=>$out,'subcategories'=>$subs,'slowest'=>collect($seen)->sortByDesc('duration_seconds')->first(),'fastest'=>collect($seen)->sortBy('duration_seconds')->first()];}
}
