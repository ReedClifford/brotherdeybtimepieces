<?php
$root = dirname(__DIR__);
putenv('APP_ENV=local'); $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
putenv('DB_CONNECTION=mysql'); $_ENV['DB_CONNECTION'] = $_SERVER['DB_CONNECTION'] = 'mysql';
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'mysql','database.connections.mysql.database'=>'brotherdeyb_demo','database.connections.mysql.url'=>null,'database.connections.mysql.engine'=>'InnoDB']);
$conn = \Illuminate\Support\Facades\DB::connection('mysql');
$conn->setPdo(new class("sqlite::memory:") extends PDO { public function getAttribute(int $attribute): mixed { return $attribute === PDO::ATTR_SERVER_VERSION ? "5.5.5-10.4.32-MariaDB" : parent::getAttribute($attribute); } });
$files = glob($root.'/database/migrations/*.php');
sort($files);
$queries = $conn->pretend(function () use ($files) {
    \Illuminate\Support\Facades\Schema::create('migrations',function($t){$t->increments('id');$t->string('migration');$t->integer('batch');});
    foreach($files as $file) (require $file)->up();
});
$schema = '';
foreach($queries as $q) {
    if (preg_match('/^(create|alter) table\b/i',$q['query'])) $schema .= $q['query'].";\n";
}
if (!str_contains($schema,'stock_movements') || !str_contains($schema,'active_fingerprint')) throw new RuntimeException('Incomplete migration schema');
$schema .= "INSERT INTO `migrations` (`migration`,`batch`) VALUES\n".implode(",\n",array_map(fn($f)=>"('".basename($f,'.php')."',1)",$files)).";\n";
$create = fn($name) => "CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nUSE `$name`;\n".$schema;
$main = $create('brotherdeyb');
$demo = $create('brotherdeyb_demo');
$source = $root.'/database/demo.sqlite';
if (!is_file($source)) throw new RuntimeException('Missing SQLite demo snapshot');
$pdo = new PDO('sqlite:'.$source,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA query_only = ON');
$pdo->beginTransaction();
$tables = ['users','watches','orders','expenses','transaction_posts','order_payments','stock_movements'];
$quote = fn($v) => $v === null ? 'NULL' : (is_int($v)||is_float($v) ? (string)$v : "CONVERT(X'".bin2hex($v)."' USING utf8mb4)");
$demo .= "START TRANSACTION;\n";
foreach($tables as $table) {
    $rows = $pdo->query("SELECT * FROM \"$table\"")->fetchAll(PDO::FETCH_ASSOC);
    echo $table.': '.count($rows).PHP_EOL;
    foreach($rows as $row) {
        if($table==='users') $row['remember_token']=null;
        $demo .= 'INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',array_map($quote,array_values($row))).");\n";
    }
}
$pdo->rollBack();
$demo .= "COMMIT;\n";
file_put_contents($root.'/storage/mysql-store-schema.sql',$main);
file_put_contents($root.'/storage/mysql-demo-import.sql',$demo);
echo "Generated clean-store schema and demo snapshot.\n";
