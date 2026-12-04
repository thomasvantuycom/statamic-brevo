<?php

namespace ThomasVantuycom\StatamicBrevo\Tests\Jobs;

use Brevo\Brevo;
use Brevo\Core\Client\MockHttpClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\RequestInterface;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;
use ThomasVantuycom\StatamicBrevo\Jobs\SubscribeContactToLists;
use ThomasVantuycom\StatamicBrevo\Tests\TestCase;

class SubscribeContactToListsTest extends TestCase
{
    #[Test]
    public function it_creates_a_contact(): void
    {
        $submission = $this->submission([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'johndoe@email.com',
        ]);

        $config = $this->config();

        $job = new SubscribeContactToLists($submission, $config);

        $client = new MockHttpClient;
        $client->append($this->response([]));

        $brevo = $this->brevo($client);

        $job->handle($brevo);

        $lastRequest = $client->getLastRequest();

        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/contacts', $lastRequest->getUri());

        $this->assertSame([
            'attributes' => [
                'FIRSTNAME' => 'John',
                'LASTNAME' => 'Doe',
            ],
            'email' => 'johndoe@email.com',
            'listIds' => [1],
            'updateEnabled' => true,
        ], $this->requestBody($lastRequest));
    }

    #[Test]
    public function it_creates_a_double_opt_in_contact(): void
    {
        $submission = $this->submission([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'johndoe@email.com',
        ]);

        $config = $this->config(true);

        $job = new SubscribeContactToLists($submission, $config);

        $client = new MockHttpClient;
        $client->append($this->response([]));

        $brevo = $this->brevo($client);

        $job->handle($brevo);

        $lastRequest = $client->getLastRequest();

        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/contacts/doubleOptinConfirmation', $lastRequest->getUri());

        $this->assertSame([
            'attributes' => [
                'FIRSTNAME' => 'John',
                'LASTNAME' => 'Doe',
            ],
            'email' => 'johndoe@email.com',
            'includeListIds' => [1],
            'redirectionUrl' => 'https://www.example.com/thanks/',
            'templateId' => 1,
        ], $this->requestBody($lastRequest));
    }

    protected function submission(array $data): Submission
    {
        return Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'first_name', 'field' => ['type' => 'short_answer']],
                ['handle' => 'last_name', 'field' => ['type' => 'short_answer']],
                ['handle' => 'email', 'field' => ['type' => 'email']],
            ],
        ])->makeSubmission()->merge($data);
    }

    protected function config(bool $useDoubleOptIn = false): array
    {
        $config = [
            'lists' => [1],
            'email_field' => 'email',
            'attribute_fields' => [
                ['attribute' => 'FIRSTNAME', 'field' => 'first_name'],
                ['attribute' => 'LASTNAME', 'field' => 'last_name'],
            ],
            'use_double_opt_in' => $useDoubleOptIn,
        ];

        if ($useDoubleOptIn) {
            $config['template'] = 1;
            $config['redirection_url'] = 'https://www.example.com/thanks/';
        }

        return $config;
    }

    protected function brevo(MockHttpClient $client): Brevo
    {
        return new Brevo(
            apiKey: 'xkeysib-test',
            options: [
                'client' => $client,
            ]
        );
    }

    protected function response(array $payload): Response
    {
        return new Response(body: json_encode($payload));
    }

    protected function requestBody(RequestInterface $request): array
    {
        return json_decode((string) $request->getBody(), true);
    }
}
