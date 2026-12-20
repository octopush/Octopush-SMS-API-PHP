<?php

declare(strict_types=1);

namespace Octopush\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Octopush\Client;
use Octopush\Constant\TypeEnum;
use Octopush\Request\GetCreditRequest;
use Octopush\Request\SmsCampaign\SendSmsCampaignRequest;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    /** @var array */
    private $history = [];

    private function client(Response $response, array $options = []): Client
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler([$response]));
        $stack->push(Middleware::history($this->history));

        return new Client('login@example.com', 'secret-key', $options + ['handler' => $stack]);
    }

    public function testSendsAuthenticatedJsonRequestAndDecodesTheAnswer(): void
    {
        $client = $this->client(new Response(201, [], '{"sms_ticket":"sms_1","number_of_contacts":1}'));

        $request = new SendSmsCampaignRequest();
        $request->setRecipients([['phone_number' => '+33600000000']]);
        $request->setSender('AnySender');
        $request->setText('Hello');
        $request->setType(TypeEnum::SMS_PREMIUM);

        $content = $client->send($request);

        self::assertSame(['sms_ticket' => 'sms_1', 'number_of_contacts' => 1], $content);
        self::assertCount(1, $this->history);
        $sent = $this->history[0]['request'];
        self::assertSame('POST', $sent->getMethod());
        self::assertSame('https://api.octopush.com/v1/public/sms-campaign/send', (string) $sent->getUri());
        self::assertSame('secret-key', $sent->getHeaderLine('api-key'));
        self::assertSame('login@example.com', $sent->getHeaderLine('api-login'));
        self::assertSame('application/json', $sent->getHeaderLine('Content-Type'));
        $body = json_decode((string) $sent->getBody(), true);
        self::assertSame('Hello', $body['text']);
        self::assertSame('AnySender', $body['sender']);
    }

    public function testSendsTheCreditQueryString(): void
    {
        $client = $this->client(new Response(200, [], '{"amount":12.5}'));

        $request = new GetCreditRequest();
        $request->setProductName('Premium');
        $request->setCountryCode('FR');

        self::assertSame(['amount' => 12.5], $client->send($request));
        $sent = $this->history[0]['request'];
        self::assertSame('GET', $sent->getMethod());
        self::assertSame('product_name=Premium&country_code=FR', $sent->getUri()->getQuery());
    }

    public function testAnEmptyBodyGivesAnEmptyArray(): void
    {
        self::assertSame([], $this->client(new Response(200, [], ''))->send(new GetCreditRequest()));
    }

    public function testABodyThatIsNotAJsonObjectThrows(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('HTTP 200');

        $this->client(new Response(200, [], '<html>maintenance</html>'))->send(new GetCreditRequest());
    }

    public function testHttpOptionsAreUsedButCannotReplaceTheAuthenticationHeaders(): void
    {
        $client = $this->client(new Response(200, [], '{}'), [
            'headers' => ['api-key' => 'other', 'Api-Login' => 'other', 'CONTENT-TYPE' => 'text/plain', 'X-Trace' => 'abc'],
            'timeout' => 3,
        ]);

        $client->send(new GetCreditRequest());

        $sent = $this->history[0]['request'];
        self::assertSame('secret-key', $sent->getHeaderLine('api-key'));
        self::assertSame('login@example.com', $sent->getHeaderLine('api-login'));
        self::assertSame('application/json', $sent->getHeaderLine('Content-Type'));
        self::assertSame('abc', $sent->getHeaderLine('X-Trace'));
        self::assertSame(3, $this->history[0]['options']['timeout']);
    }
}
