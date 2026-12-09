<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = (string) config('services.groq.api_key');
$url = rtrim((string) config('services.groq.api_url'), '/').'/models';
$response = Illuminate\Support\Facades\Http::withToken($key)->get($url);
echo 'status='.$response->status().PHP_EOL;
$data = $response->json('data') ?? [];
foreach ($data as $row) {
    if (! is_array($row)) {
        continue;
    }
    echo ($row['id'] ?? '?').PHP_EOL;
}