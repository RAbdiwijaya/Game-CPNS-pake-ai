<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('bank:validate', function () {
    $result = app(App\Services\QuestionBankValidator::class)->validate();
    foreach ($result['errors'] as $error) $this->error($error);
    if ($result['errors'] === []) $this->info("Bank valid: {$result['count']} soal aktif dan lolos pemeriksaan.");
    return $result['errors'] === [] ? 0 : 1;
})->purpose('Validasi struktur dan konsistensi bank soal');
