<?php
require "C:/xampp/htdocs/fullisp/vendor/autoload.php";
$app = require "C:/xampp/htdocs/fullisp/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\ClientDisconnectService;
use App\Models\Client;
$client = Client::where("username", $argv[1] ?? "")->first();
if (!$client) { echo "ERR"; exit(1); }
app(ClientDisconnectService::class)->disconnect($client, "kicked", block: false);
echo "OK";
