<?php

arch('no debugging calls are left in the code')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('the application code compares with === and !== only')
    ->expect('App')
    ->toUseStrictEquality();
