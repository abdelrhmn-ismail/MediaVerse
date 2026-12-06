<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/*
| Feature tests use real MySQL databases (see phpunit.xml), because every site gets
| its own database. DatabaseMigrations is used instead of RefreshDatabase: MySQL
| commits CREATE DATABASE immediately, so the transaction trick cannot be used.
*/

pest()->extend(TestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Feature', '../Modules/*/tests/Feature');
