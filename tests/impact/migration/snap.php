<?php
// Empreinte JSON de chaque table d'une base (nombre de lignes et hachage du contenu).
require __DIR__ . '/lib.php';
echo json_encode(snapshot(pdo($argv[1])));
