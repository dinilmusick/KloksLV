<?php

declare(strict_types=1);

namespace KloksLV;

use KrnlLV\KernelRegistry;

final class CapabilityRegistry
{
    /** @var array<string, array{service: string, dependencies: list<string>}> */
    private array $capabilities = [];

    public function __construct(private readonly KernelRegistry $kernel)
    {
    }

    /** @param list<string> $dependencies */
    public function declare(string $capability, string $service, callable $handler, array $dependencies = []): void
    {
        $this->kernel->register($service, $handler);
        $this->capabilities[$capability] = [
            'service' => $service,
            'dependencies' => $dependencies,
        ];
    }

    public function invoke(string $capability, array $payload = []): mixed
    {
        $entry = $this->capabilities[$capability]
            ?? throw new \InvalidArgumentException("Unknown KloksLV capability: {$capability}");

        return $this->kernel->execute($entry['service'], $payload);
    }

    /** @return list<string> */
    public function capabilities(): array
    {
        return array_keys($this->capabilities);
    }
}
