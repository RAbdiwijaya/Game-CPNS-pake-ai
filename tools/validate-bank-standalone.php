<?php

namespace Illuminate\Database {
    class Seeder {}
}

namespace {
    require dirname(__DIR__).'/database/seeders/QuestionBankSeeder.php';

    $seed = new Database\Seeders\QuestionBankSeeder();
    $method = new ReflectionMethod($seed, 'bank');
    $method->setAccessible(true);
    $questions = $method->invoke($seed);
    $secondRun = $method->invoke($seed);
    $expectedTiu = function (array $q): ?string {
        $p = $q['prompt'];
        if ($q['subcategory']==='Berhitung' && preg_match('/Hitung hasil (\d+) × (\d+)\./u',$p,$m)) return (string)((int)$m[1]*(int)$m[2]);
        if ($q['subcategory']==='Deret angka' && preg_match('/deret (\d+), (\d+), (\d+), (\d+),/u',$p,$m)) return (string)((int)$m[4]+(int)$m[2]-(int)$m[1]);
        if ($q['subcategory']==='Perbandingan kuantitatif' && preg_match('/P = (\d+)\/(\d+) dan Q = (\d+)\/(\d+)/u',$p,$m)) { $a=(int)$m[1]*(int)$m[4];$b=(int)$m[3]*(int)$m[2];return $a===$b?'Kuantitas P sama dengan Q':($a>$b?'Kuantitas P lebih besar':'Kuantitas Q lebih besar'); }
        if ($q['subcategory']==='Soal cerita' && preg_match('/berisi (\d+) barang.*?Rp(\d+)\.000/u',$p,$m)) return (string)((int)$m[1]*(int)$m[2]);
        if ($q['subcategory']==='Silogisme' && preg_match('/Semua anggota kelompok \w+ mengikuti latihan\. (\w+) termasuk kelompok/u',$p,$m)) return $m[1].' mengikuti latihan';
        if ($q['subcategory']==='Penalaran induktif' && preg_match('/Dalam (\d+) dari (\d+) pengamatan/u',$p,$m)) return (2*(int)$m[1]>(int)$m[2])?'Pola tersebut muncul pada sebagian besar pengamatan, tetapi belum tentu pada semua keadaan':'Tidak ada dasar untuk menyatakan pola itu muncul pada sebagian besar pengamatan';
        if ($q['subcategory']==='Analitis' && preg_match('/^(\w+) dijadwalkan sebelum /u',$p,$m)) return $m[1];
        if (in_array($q['subcategory'],['Serial gambar','Analogi gambar','Penalaran matriks'],true) && preg_match('/siklus bentuk pola \d+: (.*?)\./u',$p,$m)) { $cycle=explode(' → ',$m[1]);$last=null;if(preg_match('/stimulus \[(.*?)\] → \[(.*?)\] → \[(.*?)\]/u',$p,$s))$last=$s[3];elseif(preg_match('/Jika (.*?) berubah menjadi (.*?), maka (.*?) berubah menjadi/u',$p,$s))$last=$s[3];elseif(preg_match('/Matriksnya \[(.*?)\] \[(.*?)\] \/ \[(.*?)\] \[\?\]/u',$p,$s))$last=$s[3];$at=$last===null?false:array_search($last,$cycle,true);if($at!==false)return $cycle[($at+1)%count($cycle)]; }
        return null;
    };
    $errors = [];
    $counts = ['TWK'=>0,'TIU'=>0,'TKP'=>0];
    $keys = [];
    $prompts = [];
    if (serialize($questions)!==serialize($secondRun)) $errors[]='Seeder menghasilkan data berbeda saat dijalankan ulang';
    $subcategories = [];
    foreach ($questions as $q) {
        $id = $q['question_key'] ?? '(tanpa id)';
        if (isset($keys[$id])) $errors[] = "$id: ID ganda";
        $keys[$id] = true;
        if (!isset($counts[$q['category']])) { $errors[] = "$id: kategori tidak valid"; continue; }
        $counts[$q['category']]++;
        $subcategories[$q['category']][$q['subcategory']] = ($subcategories[$q['category']][$q['subcategory']] ?? 0) + 1;
        if (isset($prompts[$q['prompt']])) $errors[] = "$id: prompt sama dengan {$prompts[$q['prompt']]} — ".mb_substr($q['prompt'],0,90);
        $prompts[$q['prompt']] = $id;
        if (trim($q['prompt']) === '' || trim($q['explanation']) === '') $errors[] = "$id: prompt atau pembahasan kosong";
        if (!in_array($q['difficulty'], ['mudah','sedang','sulit'], true)) $errors[] = "$id: tingkat kesulitan tidak valid";
        if (array_keys($q['options']) !== ['A','B','C','D','E']) $errors[] = "$id: pilihan bukan A-E";
        if (count(array_unique($q['options'])) !== 5) $errors[] = "$id: pilihan jawaban duplikat";
        if (!$q['active'] || $q['quality_status'] !== 'approved') $errors[] = "$id: soal aktif belum disetujui";
        if (in_array($q['category'], ['TWK','TIU'], true) && !array_key_exists($q['answer_key'], $q['options'])) $errors[] = "$id: kunci tidak ada pada opsi";
        if ($q['category']==='TIU' && ($expected=$expectedTiu($q))!==null && $q['options'][$q['answer_key']]!==$expected) $errors[] = "$id: kunci tidak sesuai hitungan atau pola";
        if ($q['category'] === 'TKP') {
            if ($q['answer_key'] !== null) $errors[] = "$id: TKP tidak boleh memiliki kunci benar/salah";
            $sortedWeights=array_values($q['weights']);sort($sortedWeights);
            if (array_keys($q['weights']) !== ['A','B','C','D','E'] || $sortedWeights !== [1,2,3,4,5]) $errors[] = "$id: bobot TKP tidak valid";
            if (count($q['option_explanations']) !== 5) $errors[] = "$id: penjelasan pilihan TKP kurang";
        }
        if ($q['category'] === 'TIU' && str_contains($q['subcategory'], 'gambar') && empty($q['stimulus']['items'])) $errors[] = "$id: soal figural tanpa stimulus";
    }
    foreach (['TWK'=>100,'TIU'=>110,'TKP'=>135] as $category=>$target) if ($counts[$category] !== $target) $errors[] = "$category: {$counts[$category]}/$target soal";
    echo json_encode(['jumlah'=>$counts,'total'=>count($questions),'subkategori'=>$subcategories,'errors'=>$errors], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit($errors ? 1 : 0);
}
