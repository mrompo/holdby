<?php

test('la página pública responde y avisa de que está en construcción', function () {
    $this->get('/')->assertOk()->assertSee('HoldBy')->assertSee('En construcción');
});
