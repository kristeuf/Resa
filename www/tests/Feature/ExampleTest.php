<?php

test('la racine redirige vers le panel d\'administration', function () {
    $this->get('/')->assertRedirect('/admin');
});
