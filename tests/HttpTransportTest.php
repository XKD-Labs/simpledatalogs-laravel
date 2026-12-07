<?php

namespace SimpleDataLogs\Laravel\Tests;

use SimpleDataLogs\Laravel\HttpTransport;

use GuzzleHttp\Client;
use GuzzleHttp\Middleware;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Handler\MockHandler;

/**
 * The real transport's request: the headers ingest reads, and a User-Agent that names this release.
 */
class HttpTransportTest extends TestCase
{
    public function test_the_user_agent_names_the_newest_changelog_version(): void
    {
        // Record the one request the transport sends.
        $sentRequests = [];
        $handlerStack = HandlerStack::create(new MockHandler([new Response(202)]));
        $handlerStack->push(Middleware::history($sentRequests));

        $transport = new HttpTransport("https://edge.example.test/v1/events", "sdl_sec_test", new Client(["handler" => $handlerStack]));
        $answer = $transport->send("{\"name\":\"order_placed\"}\n");

        // The newest version heading in the changelog, such as "## [1.0.1] - 2026-12-07".
        $changelogText = file_get_contents(__DIR__ . "/../CHANGELOG.md");
        preg_match('/^## \[(\d+\.\d+\.\d+)\]/m', $changelogText, $versionMatch);

        $this->assertSame(202, $answer["status"]);
        $this->assertSame($versionMatch[1], HttpTransport::VERSION);
        $this->assertSame("simpledatalogs-laravel/" . HttpTransport::VERSION, $sentRequests[0]["request"]->getHeaderLine("User-Agent"));
        $this->assertSame("Bearer sdl_sec_test", $sentRequests[0]["request"]->getHeaderLine("Authorization"));
    }
}
