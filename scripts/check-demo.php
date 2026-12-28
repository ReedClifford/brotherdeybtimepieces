<?php
// In-process demo verification when local HTTP sockets are unavailable.
$root = dirname(__DIR__);
if (!is_file($root.'/storage/demo.key')) {
    throw new RuntimeException('Prepare the demonstration database first.');
}
$vars = [
    'APP_ENV'=>'demo','APP_KEY'=>trim(file_get_contents($root.'/storage/demo.key')),
    'DB_CONNECTION'=>'mysql','DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_DATABASE'=>'brotherdeyb_demo','DB_URL'=>'','DB_SOCKET'=>'','SESSION_DRIVER'=>'array',
    'CACHE_STORE'=>'array','QUEUE_CONNECTION'=>'sync','MAIL_MAILER'=>'array',
];
foreach ($vars as $name=>$value) {
    putenv($name.'='.$value);
    $_ENV[$name]=$_SERVER[$name]=$value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel=$app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$get=function($uri) use ($kernel) {
    $response = $kernel->handle(\Illuminate\Http\Request::create($uri,'GET',[],[],[],['HTTP_ACCEPT'=>'application/json']));
    if ($response->getStatusCode() !== 200) throw new RuntimeException($uri.' returned HTTP '.$response->getStatusCode());
    return $response->getContent();
};
$catalog=json_decode($get('/catalog'),true,512,JSON_THROW_ON_ERROR);
$posts=json_decode($get('/transactions'),true,512,JSON_THROW_ON_ERROR);
\Illuminate\Support\Facades\Auth::setUser(\App\Models\User::where('is_admin',true)->firstOrFail());
$records=json_decode($get('/records'),true,512,JSON_THROW_ON_ERROR);
$html=$get('/');
if (count($catalog)!==30 || count($records['watches'])!==30 || count($records['orders'])!==12 || count($records['expenses'])!==6 || !str_contains($html,'name="bd-demo" content="1"')) {
    throw new RuntimeException('Presentation data did not match expected seeded state.');
}
file_put_contents($root.'/storage/demo-preview.json',json_encode(compact('catalog','posts','records'),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo "PASS: actual demo catalogue, admin records, sample gallery and presentation HTML.\n";
