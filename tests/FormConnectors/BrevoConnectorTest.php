<?php

namespace ThomasVantuycom\StatamicBrevo\Tests\FormConnectors;

use Brevo\Brevo;
use Brevo\Core\Client\MockHttpClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Form;
use Statamic\Support\VueComponent;
use ThomasVantuycom\StatamicBrevo\FormConnectors\BrevoConnector;
use ThomasVantuycom\StatamicBrevo\Jobs\SubscribeContactToLists;
use ThomasVantuycom\StatamicBrevo\Tests\TestCase;

class BrevoConnectorTest extends TestCase
{
    #[Test]
    public function it_is_configured_when_the_api_key_is_set(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $connector = $this->connector(new MockHttpClient);

        $this->assertTrue($connector->isConfigured());
    }

    #[Test]
    public function it_is_not_configured_when_the_api_key_is_not_set(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient);

        $this->assertFalse($connector->isConfigured());
    }

    #[Test]
    public function it_populates_list_options_in_the_blueprint(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append($this->response([
            'lists' => [
                $this->list(1, 'List 1'),
                $this->list(2, 'List 2'),
            ],
            'count' => 2,
        ]));

        $connector = $this->connector($client, ['getAttributeOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('lists');

        $this->assertSame([
            1 => 'List 1',
            2 => 'List 2',
        ], $field->get('options'));
    }

    #[Test]
    public function it_populates_list_options_in_the_blueprint_across_multiple_pages(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append(
            $this->response([
                'lists' => [
                    ...array_map(fn (int $id) => $this->list($id, "List {$id}"), range(1, 50)),
                ],
                'count' => 51,
            ]),
            $this->response([
                'lists' => [
                    $this->list(51, 'List 51'),
                ],
                'count' => 51,
            ])
        );

        $connector = $this->connector($client, ['getAttributeOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('lists');

        $this->assertSame(
            array_combine(
                range(1, 51),
                array_map(fn ($i) => "List $i", range(1, 51))
            ),
            $field->get('options')
        );
    }

    #[Test]
    public function it_populates_empty_list_options_in_the_blueprint_when_not_configured(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient, ['getAttributeOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('lists');

        $this->assertSame([], $field->get('options'));
    }

    #[Test]
    public function it_sets_a_default_list_option_in_the_blueprint_when_only_one_option(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient, ['getListOptions', 'getAttributeOptions', 'getTemplateOptions'], [1 => 'List 1']);

        $field = $connector->blueprint()->field('lists');

        $this->assertSame(1, $field->get('default'));
    }

    #[Test]
    public function it_sets_no_default_list_option_in_the_blueprint_when_multiple_options(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient, ['getListOptions', 'getAttributeOptions', 'getTemplateOptions'], [1 => 'List 1', 2 => 'List 2']);

        $field = $connector->blueprint()->field('lists');

        $this->assertNull($field->get('default'));
    }

    #[Test]
    public function it_populates_attribute_options_in_the_blueprint(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append($this->response([
            'attributes' => [
                $this->attribute('FIRSTNAME'),
                $this->attribute('LASTNAME'),
            ],
        ]));

        $connector = $this->connector($client, ['getListOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('attribute_fields');

        $this->assertSame([
            'FIRSTNAME' => 'FIRSTNAME',
            'LASTNAME' => 'LASTNAME',
        ], $field->get('fields.0.field.options'));
    }

    #[Test]
    public function it_populates_attribute_options_in_the_blueprint_but_excludes_detected_ones(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append($this->response([
            'attributes' => [
                $this->attribute('FIRSTNAME'),
                $this->attribute('LASTNAME'),
                $this->attribute('_DETECTED_COUNTRY'),
            ],
        ]));

        $connector = $this->connector($client, ['getListOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('attribute_fields');

        $this->assertSame([
            'FIRSTNAME' => 'FIRSTNAME',
            'LASTNAME' => 'LASTNAME',
        ], $field->get('fields.0.field.options'));
    }

    #[Test]
    public function it_populates_attribute_options_in_the_blueprint_but_excludes_calculated_ones(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append($this->response([
            'attributes' => [
                $this->attribute('FIRSTNAME'),
                $this->attribute('LASTNAME'),
                $this->attribute('BLACKLIST', 'COUNT[BLACKLISTED,BLACKLISTED,<,NOW()]'),
            ],
        ]));

        $connector = $this->connector($client, ['getListOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('attribute_fields');

        $this->assertSame([
            'FIRSTNAME' => 'FIRSTNAME',
            'LASTNAME' => 'LASTNAME',
        ], $field->get('fields.0.field.options'));
    }

    #[Test]
    public function it_populates_empty_attribute_options_in_the_blueprint_when_not_configured(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient, ['getListOptions', 'getTemplateOptions']);

        $field = $connector->blueprint()->field('attribute_fields');

        $this->assertSame([], $field->get('fields.0.field.options'));
    }

    #[Test]
    public function it_populates_template_options_in_the_blueprint(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append($this->response([
            'templates' => [
                $this->template(1, 'Template 1'),
                $this->template(2, 'Template 2'),
            ],
            'count' => 2,
        ]));

        $connector = $this->connector($client, ['getListOptions', 'getAttributeOptions']);

        $field = $connector->blueprint()->field('template');

        $this->assertSame([
            1 => 'Template 1',
            2 => 'Template 2',
        ], $field->get('options'));
    }

    #[Test]
    public function it_populates_template_options_in_the_blueprint_across_multiple_pages(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $client = new MockHttpClient;
        $client->append(
            $this->response([
                'templates' => [
                    ...array_map(fn (int $id) => $this->template($id, "Template {$id}"), range(1, 50)),
                ],
                'count' => 51,
            ]),
            $this->response([
                'templates' => [
                    $this->template(51, 'Template 51'),
                ],
                'count' => 51,
            ])
        );

        $connector = $this->connector($client, ['getListOptions', 'getAttributeOptions']);

        $field = $connector->blueprint()->field('template');

        $this->assertSame(
            array_combine(
                range(1, 51),
                array_map(fn ($i) => "Template $i", range(1, 51))
            ),
            $field->get('options')
        );
    }

    #[Test]
    public function it_populates_empty_template_options_in_the_blueprint_when_not_configured(): void
    {
        config(['statamic.brevo.key' => null]);

        $connector = $this->connector(new MockHttpClient, ['getListOptions', 'getAttributeOptions']);

        $field = $connector->blueprint()->field('template');

        $this->assertSame([], $field->get('options'));
    }

    #[Test]
    public function it_renders_the_vue_component(): void
    {
        config(['statamic.brevo.key' => 'xkeysib-test']);

        $connector = $this->connector(new MockHttpClient, ['getListOptions', 'getAttributeOptions', 'getTemplateOptions']);

        $vueComponent = $connector->render();

        $this->assertInstanceOf(VueComponent::class, $vueComponent);
        $this->assertSame('brevo-connector', $vueComponent->toArray()['name']);
        $this->assertSame(['blueprint', 'meta', 'defaults', 'isConfigured'], array_keys($vueComponent->toArray()['props']));
    }

    #[Test]
    public function it_returns_the_job(): void
    {
        $form = Form::make('test')->formFields([
            'fields' => [
                ['handle' => 'first_name', 'field' => ['type' => 'short_answer']],
                ['handle' => 'last_name', 'field' => ['type' => 'short_answer']],
                ['handle' => 'email', 'field' => ['type' => 'email']],
            ],
        ])
            ->connections([
                'brevo' => [
                    [
                        'lists' => [1],
                        'email_field' => 'email',
                        'attribute_fields' => [
                            ['attribute' => 'FIRSTNAME', 'field' => 'first_name'],
                            ['attribute' => 'LASTNAME', 'field' => 'last_name'],
                        ],
                        'use_double_opt_in' => false,
                    ],
                ],
            ]);

        $connector = (new BrevoConnector(
            $this->createStub(Brevo::class)
        ))->forForm($form);

        $jobs = $connector->finalized($form->makeSubmission());

        $this->assertCount(1, $jobs);
        $this->assertInstanceOf(SubscribeContactToLists::class, $jobs[0]);
        $this->assertSame(['id', 'lists', 'email_field', 'attribute_fields', 'use_double_opt_in'], array_keys($jobs[0]->config));
    }

    protected function connector(MockHttpClient $client, array $stubbedMethods = [], array $listOptions = []): BrevoConnector
    {
        $stub = $this->getStubBuilder(BrevoConnector::class)
            ->setConstructorArgs([
                new Brevo(
                    apiKey: config('statamic.brevo.key'),
                    options: [
                        'client' => $client,
                    ]
                ),
            ])
            ->onlyMethods($stubbedMethods)
            ->getStub();

        foreach ($stubbedMethods as $method) {
            $stub->method($method)
                ->willReturn($method === 'getListOptions' ? $listOptions : []);
        }

        return $stub->forForm(Form::make('test'));
    }

    protected function response(array $payload): Response
    {
        return new Response(body: json_encode($payload));
    }

    protected function list(int $id, string $name): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'totalBlacklisted' => 0,
            'totalSubscribers' => 0,
            'uniqueSubscribers' => 0,
            'folderId' => 1,
        ];
    }

    protected function attribute(string $name, ?string $calculatedValue = null): array
    {
        $attribute = [
            'name' => $name,
            'category' => 'normal',
        ];

        if ($calculatedValue !== null) {
            $attribute['calculatedValue'] = $calculatedValue;
        }

        return $attribute;
    }

    protected function template(int $id, string $name): array
    {
        return [
            'createdAt' => '2026-01-01T00:00:00.000Z',
            'htmlContent' => '<p>Hello</p>',
            'id' => $id,
            'isActive' => true,
            'modifiedAt' => '2026-01-01T00:00:00.000Z',
            'name' => $name,
            'replyTo' => 'hello@example.com',
            'sender' => [
                'email' => 'hello@example.com',
                'id' => '1',
                'name' => 'Example',
            ],
            'subject' => $name,
            'tag' => '',
            'testSent' => false,
            'toField' => '',
        ];
    }
}
