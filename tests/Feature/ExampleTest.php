<?php

test('la racine redirige vers le panel d\'administration', function () {
    $this->get('/')->assertRedirect('/admin');
});

test('le point de contrôle de santé répond', function () {
    $this->get('/up')->assertSuccessful();
});
