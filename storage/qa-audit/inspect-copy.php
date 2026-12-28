<?php
$p=new PDO('sqlite:'.__DIR__.'/db-inspection.sqlite');
echo 'Last migration: '.$p->query('select max(migration) from migrations')->fetchColumn().PHP_EOL;
foreach (['users','watches','orders','order_payments','expenses','transaction_posts'] as $t) echo "$t: ".$p->query("SELECT count(*) FROM $t")->fetchColumn().PHP_EOL;
