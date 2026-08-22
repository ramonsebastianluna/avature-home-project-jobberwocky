<?php

namespace App\Tests\Unit;

use App\Router;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
    }

    public function test_it_dispatches_matching_get_route(): void
    {
        $called = false;
        $this->router->get('/test', function () use (&$called) {
            $called = true;
        });

        // Suppress sendJson exit header during test
        ob_start();
        $this->router->dispatch('GET', '/test');
        ob_end_clean();

        $this->assertTrue($called);
    }
}
