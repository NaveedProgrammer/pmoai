<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = (string) config('services.groq.api_key');
echo 'key_configured='.($key !== '' ? 'yes' : 'no').' len='.strlen($key).' tail='.substr($key, -4).PHP_EOL;
$model = $argv[1] ?? config('services.groq.model');
echo 'model='.$model.PHP_EOL;

$url = rtrim((string) config('services.groq.api_url'), '/').'/chat/completions';
$response = Illuminate\Support\Facades\Http::withToken($key)
    ->timeout(30)
    ->post($url, [
        'model' => $model,
        'messages' => [['role' => 'user', 'content' => 'Reply with one word: OK']],
        'max_tokens' => 16,
    ]);

echo 'status='.$response->status().PHP_EOL;
echo substr($response->body(), 0, 500).PHP_EOL;