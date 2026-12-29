<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Gate;

abstract class TestCase extends BaseTestCase
{
    /** Las pruebas de inventario usan usuarios sin rol: se les concede ese permiso. */
    protected bool $conInventario = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->conInventario) {
            Gate::before(fn ($usuario, $permiso) => $permiso === 'sidebar.inventario' ? true : null);
        }
    }
}
