<?php
$pdo=new PDO('sqlite:'.__DIR__.'/../../database/database.sqlite');
foreach (['users','watches','orders','order_payments','expenses','transaction_posts'] as $t) echo "$t: ".$pdo->query("SELECT count(*) FROM $t")->fetchColumn().PHP_EOL;
