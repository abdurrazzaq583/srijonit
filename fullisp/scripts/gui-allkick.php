<?php
require "C:/xampp/htdocs/fullisp/vendor/autoload.php";
$app = require "C:/xampp/htdocs/fullisp/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\MikroTikService;
use App\Models\Router;
$count=0;
foreach (Router::where("status","online")->get() as $r) {
  $srv = app(MikroTikService::class);
  if (empty($r->username)) { $r->username="admin"; }
  if (empty($r->password)) { $r->password=""; }
  $srv->connect($r);
  $res = $srv->kickAllUsers();
  $count++;
}
echo "OK".$count;
