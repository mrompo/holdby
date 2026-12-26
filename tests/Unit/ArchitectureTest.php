<?php

arch('C2: el dominio solo depende de sí mismo y de PHP')
    ->expect('App\Domain')
    ->toOnlyUse('App\Domain');
