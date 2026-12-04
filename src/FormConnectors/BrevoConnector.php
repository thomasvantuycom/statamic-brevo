<?php

namespace ThomasVantuycom\StatamicBrevo\FormConnectors;

use Brevo\Brevo;
use Brevo\Contacts\Requests\GetListsRequest;
use Brevo\TransactionalEmails\Requests\GetSmtpTemplatesRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Blink;
use Statamic\Fields\Blueprint;
use Statamic\Forms\Connectors\Connector;
use Statamic\Support\VueComponent;
use ThomasVantuycom\StatamicBrevo\Jobs\SubscribeContactToLists;

class BrevoConnector extends Connector
{
    protected $developer = 'Thomas Vantuycom';

    public function __construct(
        private Brevo $brevo,
    ) {}

    public function description(): ?string
    {
        return __('brevo::messages.connector_description');
    }

    public function icon(): ?string
    {
        return File::get(__DIR__.'/../../resources/svg/logo.svg');
    }

    public function isConfigured(): bool
    {
        return config('statamic.brevo.key') !== null;
    }

    public function blueprint(): Blueprint
    {
        $listOptions = $this->getListOptions();
        $attributeOptions = $this->getAttributeOptions();
        $templateOptions = $this->getTemplateOptions();

        return Blueprint::makeFromFields([
            'lists' => [
                'type' => 'select',
                'display' => __('Lists'),
                'instructions' => __('brevo::messages.connector_connection_lists_instructions'),
                'options' => $listOptions,
                'multiple' => true,
                'default' => (count($listOptions) === 1) ? array_key_first($listOptions) : null,
                'validate' => ['required'],
                'searchable' => true,
            ],
            'email_field' => [
                'type' => 'form_fields',
                'display' => __('Email Address'),
                'instructions' => __('brevo::messages.connector_connection_email_field_instructions'),
                'form' => $this->form()->handle(),
                'categories' => ['text', 'contact', 'other'],
                'validate' => ['required'],
            ],
            'attribute_fields' => [
                'type' => 'grid',
                'display' => __('Attribute Fields'),
                'instructions' => __('brevo::messages.connector_connection_attribute_fields_instructions'),
                'mode' => 'table',
                'add_row' => __('Add Attribute Field'),
                'fullscreen' => false,
                'fields' => [
                    [
                        'handle' => 'attribute',
                        'field' => [
                            'type' => 'select',
                            'display' => __('Attribute'),
                            'options' => $attributeOptions,
                            'validate' => ['required'],
                            'searchable' => true,
                            'width' => 50,
                        ],
                    ],
                    [
                        'handle' => 'field',
                        'field' => [
                            'type' => 'form_fields',
                            'display' => __('Form Field'),
                            'form' => $this->form()->handle(),
                            'validate' => ['required'],
                            'width' => 50,
                        ],
                    ],
                ],
            ],
            'use_double_opt_in' => [
                'type' => 'toggle',
                'display' => __('Use Double Opt-in'),
                'instructions' => __('brevo::messages.connector_connection_use_double_opt_in_instructions'),
            ],
            'template' => [
                'type' => 'select',
                'display' => __('Template'),
                'instructions' => __('brevo::messages.connector_connection_template_instructions'),
                'options' => $templateOptions,
                'if' => ['use_double_opt_in' => true],
                'validate' => ['sometimes', 'required'],
            ],
            'redirection_url' => [
                'type' => 'text',
                'display' => __('Redirection URL'),
                'instructions' => __('brevo::messages.connector_connection_redirection_url_instructions'),
                'input_type' => 'url',
                'if' => ['use_double_opt_in' => true],
                'validate' => ['sometimes', 'required', 'url'],
            ],
        ]);
    }

    public function render(): VueComponent
    {
        return VueComponent::render('brevo-connector', [
            ...$this->blueprintProps(),
            'isConfigured' => $this->isConfigured(),
        ]);
    }

    protected function connectionRules(): array
    {
        $isFormField = Rule::in($this->form()->formFields()->fields()->keys()->all());

        return [
            'lists' => ['required', 'array'],
            'email_field' => ['required', $isFormField],
            'attribute_fields' => ['array'],
            'attribute_fields.*.attribute' => ['required', 'string', 'distinct'],
            'attribute_fields.*.field' => ['required', $isFormField],
            'use_double_opt_in' => ['boolean'],
            'template' => ['required_if:use_double_opt_in,true', 'integer'],
            'redirection_url' => ['required_if:use_double_opt_in,true', 'url'],
        ];
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        return new SubscribeContactToLists($submission, $connection);
    }

    protected function getListOptions(): array
    {
        return Blink::once('brevo-list-options', function () {
            if (! $this->isConfigured()) {
                return [];
            }

            $options = [];
            $limit = 50;
            $offset = 0;

            do {
                $response = $this->brevo->contacts->getLists(new GetListsRequest([
                    'limit' => $limit,
                    'offset' => $offset,
                ]));

                foreach (($response->lists ?? []) as $list) {
                    $options[$list->id] = $list->name;
                }

                $offset += $limit;
            } while ($offset < ($response->count ?? 0));

            natcasesort($options);

            return $options;
        });
    }

    protected function getAttributeOptions(): array
    {
        return Blink::once('brevo-attribute-options', function () {
            if (! $this->isConfigured()) {
                return [];
            }

            $options = [];

            $response = $this->brevo->contacts->getAttributes();

            foreach (($response->attributes ?? []) as $attribute) {
                if (! str_starts_with($attribute->name, '_') && ($attribute->calculatedValue === null)) {
                    $options[$attribute->name] = $attribute->name;
                }
            }

            natcasesort($options);

            return $options;
        });
    }

    protected function getTemplateOptions(): array
    {
        return Blink::once('brevo-template-options', function () {
            if (! $this->isConfigured()) {
                return [];
            }

            $options = [];
            $limit = 50;
            $offset = 0;

            do {
                $response = $this->brevo->transactionalEmails->getSmtpTemplates(new GetSmtpTemplatesRequest([
                    'templateStatus' => true,
                    'limit' => $limit,
                    'offset' => $offset,
                ]));

                foreach (($response->templates ?? []) as $template) {
                    $options[$template->id] = $template->name;
                }

                $offset += $limit;
            } while ($offset < ($response->count ?? 0));

            natcasesort($options);

            return $options;
        });
    }
}
