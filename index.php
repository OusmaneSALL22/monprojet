<?php
$pdo = new PDO('mysql:host=localhost;dbname=monprojet', 'amadou', 'amadou');
foreach ($pdo->query('SELECT * FROM eleves') as $ligne) {
    echo $ligne['nom'] . '<br>';
}
