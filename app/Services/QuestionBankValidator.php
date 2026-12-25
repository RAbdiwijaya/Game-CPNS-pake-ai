<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\DB;

class QuestionBankValidator
{
 public function validate(): array
 {
  $errors=[]; $count=0;
  foreach (Question::query()->where('active',true)->where('quality_status','approved')->get() as $q) {
   $count++; $opts=$q->options;
   if (!$q->question_key || !$q->subcategory || !$q->prompt || !$q->explanation) $errors[]="{$q->question_key}: field wajib kosong";
   if (!is_array($opts)||count($opts)!==5||array_diff(['A','B','C','D','E'],array_keys($opts))) $errors[]="{$q->question_key}: pilihan harus A-E";
   if (!in_array($q->difficulty,['mudah','sedang','sulit'],true)) $errors[]="{$q->question_key}: difficulty tidak valid";
   if (in_array($q->category,['TWK','TIU'],true) && (!in_array($q->answer_key,['A','B','C','D','E'],true)||$q->weights)) $errors[]="{$q->question_key}: kunci TWK/TIU tidak konsisten";
   if ($q->category==='TKP' && ($q->answer_key!==null||!is_array($q->weights)||count($q->weights)!==5||min($q->weights)<1||max($q->weights)>5||count(array_filter($q->weights,fn($v)=>(int)$v===5))!==1)) $errors[]="{$q->question_key}: bobot TKP harus 1-5, satu opsi optimal, dan tanpa kunci benar/salah";
   if ($q->category==='TKP' && is_array($q->weights)) { $sorted=array_values($q->weights);sort($sorted);if($sorted!==[1,2,3,4,5])$errors[]="{$q->question_key}: setiap bobot TKP harus muncul sekali dari 1 sampai 5"; }
   if (is_array($opts) && count(array_unique($opts))!==5) $errors[]="{$q->question_key}: terdapat pilihan jawaban duplikat";
   if ($q->category==='TIU' && ($expected=$this->expectedTiuAnswer($q))!==null && ($opts[$q->answer_key]??null)!==$expected) $errors[]="{$q->question_key}: kunci tidak sesuai perhitungan atau pola";
   if ($q->category==='TWK' && !$q->reference) $errors[]="{$q->question_key}: materi TWK tanpa referensi kisi-kisi";
   if ($q->category==='TIU' && in_array($q->subcategory,['Serial gambar','Analogi gambar','Penalaran matriks'],true) && empty($q->stimulus['items'])) $errors[]="{$q->question_key}: stimulus figural tidak tersedia";
   if (!in_array($q->category,['TWK','TIU','TKP'],true)) $errors[]="{$q->question_key}: kategori tidak valid";
  }
  $dupes=DB::table('questions')->select('prompt')->where('active',true)->groupBy('prompt')->havingRaw('COUNT(*) > 1')->pluck('prompt');
  foreach($dupes as $prompt) $errors[]='Pertanyaan duplikat: '.mb_substr($prompt,0,80);
  foreach(['TWK'=>100,'TIU'=>110,'TKP'=>135] as $cat=>$target){$actual=Question::where('active',true)->where('quality_status','approved')->where('category',$cat)->count();if($actual<$target)$errors[]="{$cat}: $actual/$target soal aktif";}
  $required=['TWK'=>['Nasionalisme','Integritas','Bela Negara','Pancasila','UUD Negara Republik Indonesia Tahun 1945','NKRI','Bhinneka Tunggal Ika','Bahasa Indonesia'],'TIU'=>['Silogisme','Penalaran induktif','Analitis','Berhitung','Deret angka','Perbandingan kuantitatif','Soal cerita','Serial gambar','Analogi gambar','Penalaran matriks'],'TKP'=>['Pelayanan publik','Jejaring kerja','Sosial budaya','Adaptasi perkembangan teknologi informasi dan komunikasi','Profesionalisme','Anti-radikalisme']];foreach($required as $cat=>$subs)foreach($subs as $sub)if(!Question::where('active',true)->where('quality_status','approved')->where('category',$cat)->where('subcategory',$sub)->exists())$errors[]="$cat: subkategori $sub belum tersedia";
  return ['count'=>$count,'errors'=>$errors];
 }

 private function expectedTiuAnswer(Question $q): ?string
 {
  $prompt=$q->prompt;
  if($q->subcategory==='Berhitung'&&preg_match('/Hitung hasil (\d+) × (\d+)\./u',$prompt,$m))return (string)((int)$m[1]*(int)$m[2]);
  if($q->subcategory==='Deret angka'&&preg_match('/deret (\d+), (\d+), (\d+), (\d+),/u',$prompt,$m))return (string)((int)$m[4]+((int)$m[2]-(int)$m[1]));
  if($q->subcategory==='Perbandingan kuantitatif'&&preg_match('/P = (\d+)\/(\d+) dan Q = (\d+)\/(\d+)/u',$prompt,$m)){$left=(int)$m[1]*(int)$m[4];$right=(int)$m[3]*(int)$m[2];return $left===$right?'Kuantitas P sama dengan Q':($left>$right?'Kuantitas P lebih besar':'Kuantitas Q lebih besar');}
  if($q->subcategory==='Soal cerita'&&preg_match('/berisi (\d+) barang.*?Rp(\d+)\.000/u',$prompt,$m))return (string)((int)$m[1]*(int)$m[2]);
  if($q->subcategory==='Analitis'&&preg_match('/^(\w+) dijadwalkan sebelum (\w+)\./u',$prompt,$m))return $m[1];
  if(in_array($q->subcategory,['Serial gambar','Analogi gambar','Penalaran matriks'],true)&&preg_match('/siklus bentuk pola \d+: (.*?)\./u',$prompt,$m)){$cycle=explode(' → ',$m[1]);$last=null;if(preg_match('/stimulus \[(.*?)\] → \[(.*?)\] → \[(.*?)\]/u',$prompt,$s))$last=$s[3];elseif(preg_match('/Jika (.*?) berubah menjadi (.*?), maka (.*?) berubah menjadi/u',$prompt,$s))$last=$s[3];elseif(preg_match('/Matriksnya \[(.*?)\] \[(.*?)\] \/ \[(.*?)\] \[\?\]/u',$prompt,$s))$last=$s[3];$index=$last===null?false:array_search($last,$cycle,true);if($index!==false)return $cycle[($index+1)%count($cycle)];}
  if($q->subcategory==='Silogisme'&&preg_match('/Semua anggota kelompok \w+ mengikuti latihan\. (\w+) termasuk kelompok/u',$prompt,$m))return $m[1].' mengikuti latihan';
  if($q->subcategory==='Penalaran induktif'&&preg_match('/Dalam (\d+) dari (\d+) pengamatan/u',$prompt,$m))return (2*(int)$m[1]>(int)$m[2])?'Pola tersebut muncul pada sebagian besar pengamatan, tetapi belum tentu pada semua keadaan':'Tidak ada dasar untuk menyatakan pola itu muncul pada sebagian besar pengamatan';
  return null;
 }
}
