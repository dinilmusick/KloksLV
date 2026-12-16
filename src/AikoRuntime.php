<?php

declare(strict_types=1);

namespace KloksLV;

use FrnlLV\FrnlFacade;
use GutLV\GutStrings;
use KrnlLV\ServiceRuntime;

class AikoRuntime
{
    private ServiceRuntime $kernel;
    private FrnlFacade $frontend;
    /** @var array<string, callable> */
    private array $functions = [];
    /** @var array<string, callable> */
    private array $nodes = [];
    /** @var array<string, array<int, string>> */
    private array $edges = [];
    /** @var array<string, callable> */
    private array $routes = [];
    /** @var array<string, array<string, callable>> */
    private array $wasm = [];
    /** @var array<int, array<string, mixed>> */
    private array $midiEvents = [];

    public function __construct(?ServiceRuntime $kernel = null)
    {
        $this->kernel = $kernel ?? new ServiceRuntime();
        $this->frontend = new FrnlFacade($this->kernel);
    }

    public function kernel(): ServiceRuntime { return $this->kernel; }
    public function frontend(): FrnlFacade { return $this->frontend; }

    public function validateContract(string $id, string $kind): bool
    {
        return !GutStrings::isBlank($id) && !GutStrings::isBlank($kind);
    }

    public function registerFunction(string $name, callable $fn): void
    {
        $this->functions[$name] = $fn;
    }

    /** @return array<int, mixed> */
    public function executePipeline(array $steps, mixed $payload): array
    {
        $out = [];
        $cur = $payload;
        foreach ($steps as $step) {
            $cur = ($this->functions[$step])($cur);
            $out[] = $cur;
        }
        return $out;
    }

    public function addNode(string $id, callable $fn): void
    {
        $this->nodes[$id] = $fn;
        $this->edges[$id] ??= [];
    }

    public function addEdge(string $src, string $dst): void
    {
        $this->edges[$src][] = $dst;
    }

    public function runGraph(string $start, array $state = []): array
    {
        $ctx = $state;
        $visited = [];
        $cur = $start;
        while ($cur !== null && !in_array($cur, $visited, true)) {
            $visited[] = $cur;
            if (isset($this->nodes[$cur])) {
                $ctx = array_merge($ctx, ($this->nodes[$cur])($ctx));
            }
            $cur = $this->edges[$cur][0] ?? null;
        }
        $ctx['_visited'] = $visited;
        return $ctx;
    }

    public function route(string $endpoint, callable $handler): void
    {
        $this->routes[$endpoint] = $handler;
    }

    public function request(string $endpoint, array $req = []): array
    {
        if (!isset($this->routes[$endpoint])) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        return ['ok' => true, 'data' => ($this->routes[$endpoint])($req)];
    }

    public function resolveIntent(string $utterance): array
    {
        $tokens = preg_split('/\s+/', strtolower(trim($utterance))) ?: [];
        $tokens = array_values(array_filter($tokens, static fn(string $t): bool => $t !== ''));
        return ['intent' => $tokens[0] ?? 'none', 'tokens' => $tokens];
    }

    public function loadWasm(string $module, array $exports): void
    {
        $this->wasm[$module] = $exports;
    }

    public function callWasm(string $module, string $export, mixed ...$args): mixed
    {
        return ($this->wasm[$module][$export])(...$args);
    }

    public function emitMidi(int $channel, int $note, int $velocity = 100, string $kind = 'note_on'): void
    {
        $this->midiEvents[] = compact('channel', 'note', 'velocity', 'kind');
    }

    public function midiEvents(): array
    {
        return $this->midiEvents;
    }
}
