<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\PendingCommand;
use Laravel\Fortify\Features;
use LogicException;
use Override;

abstract class TestCase extends BaseTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * O artisan() do Laravel pode devolver int; aqui a saída é sempre conferida.
     */
    protected function command(string $name): PendingCommand
    {
        $command = $this->artisan($name);

        return $command instanceof PendingCommand ? $command : throw new LogicException('Saída do console não está simulada.');
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? sprintf('Fortify feature [%s] is not enabled.', $feature));
        }
    }
}
