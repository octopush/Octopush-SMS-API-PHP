<?php

declare(strict_types=1);

namespace Octopush;

use GuzzleHttp\Exception\GuzzleException;
use Octopush\Request\BaseRequest;
use Psr\Http\Message\ResponseInterface;

class Client
{
    const BASE_URI = 'https://api.octopush.com/v1/public';

    /** @var string */
    private $apiLogin;

    /** @var string */
    private $apiKey;

    /** @var array */
    private $httpOptions;

    /**
     * @param string $apiLogin
     * @param string $apiKey
     * @param array  $httpOptions Guzzle request options, e.g. ['timeout' => 10, 'proxy' => '...', 'verify' => '/path/to/ca-bundle.pem'].
     *                            The authentication headers are always set by the client.
     */
    public function __construct(string $apiLogin, string $apiKey, array $httpOptions = [])
    {
        $this->apiLogin = $apiLogin;
        $this->apiKey = $apiKey;
        $this->httpOptions = $httpOptions;
    }

    /**
     * @param BaseRequest $request
     *
     * @throws GuzzleException
     * @throws \UnexpectedValueException when the API answers with a body that is not a JSON object
     *
     * @return array
     */
    public function send(BaseRequest $request): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'api-key' => $this->apiKey,
            'api-login' => $this->apiLogin,
        ];
        $reserved = array_map('strtolower', array_keys($headers));

        $options = $this->httpOptions;
        $extraHeaders = array_filter(
            (array) ($options['headers'] ?? []),
            static function ($name) use ($reserved): bool {
                return !in_array(strtolower((string) $name), $reserved, true);
            },
            ARRAY_FILTER_USE_KEY
        );
        $options['headers'] = $extraHeaders + $headers;

        $client = new \GuzzleHttp\Client($options);

        $response = $client->request(
            $request->getMethod(),
            self::BASE_URI . '/' . $request->getUri(),
            $request->getQueryArray()
        );

        return $this->getResponseContent($response);
    }

    /**
     * @param ResponseInterface $response
     *
     * @throws \UnexpectedValueException
     *
     * @return array
     */
    private function getResponseContent(ResponseInterface $response): array
    {
        $body = trim((string) $response->getBody());

        if ($body === '') {
            return [];
        }

        $content = json_decode($body, true);

        if (!is_array($content)) {
            throw new \UnexpectedValueException(sprintf(
                'Octopush API answered HTTP %d with a body that is not a JSON object.',
                $response->getStatusCode()
            ));
        }

        return $content;
    }
}
