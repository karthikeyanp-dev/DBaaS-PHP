<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature tests boot the application on the test database (phpunit.xml) and empty it first; tests/TestCase.php refuses
| any database whose name does not end in _test. Unit tests run without the application.
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
