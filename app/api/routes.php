<?php

Flight::group('/api/v1', function () use ($commandesApiV1) {
    Flight::route('GET /commandes',      [$commandesApiV1, 'lister']);
    Flight::route('GET /commandes/@id',  [$commandesApiV1, 'lire']);
    Flight::route('POST /commandes',     [$commandesApiV1, 'creer']);
    Flight::route('PUT /commandes/@id',  [$commandesApiV1, 'modifier']);
    Flight::route('DELETE /commandes/@id', [$commandesApiV1, 'supprimer']);
});

?>
