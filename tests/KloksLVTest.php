<?php

declare(strict_types=1);

namespace KloksLV\Tests;

use KloksLV\AikoRuntime;
use PHPUnit\Framework\TestCase;

final class KloksLVTest extends TestCase
{
    public function testKloksParity(): void
    {
        $aiko = new AikoRuntime();
        $this->assertTrue($aiko->validateContract('c1', 'workflow'));

        $aiko->registerFunction('double', static fn(int $x): int => $x * 2);
        $aiko->registerFunction('inc', static fn(int $x): int => $x + 1);
        $this->assertSame([6, 7], $aiko->executePipeline(['double', 'inc'], 3));

        $aiko->addNode('start', static fn(array $s): array => ['step' => ($s['step'] ?? 0) + 1]);
        $aiko->addNode('end', static fn(array $s): array => ['done' => true]);
        $aiko->addEdge('start', 'end');
        $res = $aiko->runGraph('start', ['step' => 1]);
        $this->assertTrue($res['done']);
        $this->assertSame(['start', 'end'], $res['_visited']);

        $aiko->route('/ping', static fn(array $req): array => ['pong' => $req['v'] ?? null]);
        $this->assertSame(['ok' => true, 'data' => ['pong' => 42]], $aiko->request('/ping', ['v' => 42]));
        $this->assertSame('play', $aiko->resolveIntent('Play Track')['intent']);

        $aiko->loadWasm('math', ['add' => static fn(int $a, int $b): int => $a + $b]);
        $this->assertSame(5, $aiko->callWasm('math', 'add', 2, 3));

        $aiko->emitMidi(1, 60);
        $this->assertCount(1, $aiko->midiEvents());
    }
}
