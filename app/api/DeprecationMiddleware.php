<?php

class DeprecationMiddleware
{
    public function before(): void
    {
        $reponse = Flight::response();
        $reponse->header('Deprecation', 'true');
        $reponse->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $reponse->header('Link', '</api/v2>; rel="successor-version"');
    }
}
