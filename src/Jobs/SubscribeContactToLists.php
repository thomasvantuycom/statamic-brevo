<?php

namespace ThomasVantuycom\StatamicBrevo\Jobs;

use Brevo\Brevo;
use Brevo\Contacts\Requests\CreateContactRequest;
use Brevo\Contacts\Requests\CreateDoiContactRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Statamic\Contracts\Forms\Submission;

class SubscribeContactToLists implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Submission $submission,
        public array $config,
    ) {}

    public function backoff(): array
    {
        return [10, 30, 120, 600];
    }

    public function handle(Brevo $brevo): void
    {
        $email = $this->getEmail();

        if ($email === null) {
            return;
        }

        $lists = $this->config['lists'];
        $attributes = $this->getAttributes();
        $useDoubleOptIn = $this->config['use_double_opt_in'];

        if ($useDoubleOptIn) {
            $template = $this->config['template'];
            $redirectionUrl = $this->config['redirection_url'];

            $brevo->contacts->createDoiContact(new CreateDoiContactRequest([
                'includeListIds' => $lists,
                'email' => $email,
                'attributes' => $attributes,
                'templateId' => $template,
                'redirectionUrl' => $redirectionUrl,
            ]));
        } else {
            $brevo->contacts->createContact(new CreateContactRequest([
                'listIds' => $lists,
                'email' => $email,
                'attributes' => $attributes,
                'updateEnabled' => true,
            ]));
        }

    }

    protected function getValue(string $field): ?string
    {
        return $this->submission->get($field);
    }

    protected function getEmail(): string
    {
        return $this->getValue($this->config['email_field']);
    }

    protected function getAttributes(): array
    {
        $attributes = [];

        foreach (($this->config['attribute_fields'] ?? []) as $item) {
            $value = $this->getValue($item['field']);

            if ($value !== null) {
                $attributes[$item['attribute']] = $value;
            }
        }

        return $attributes;
    }
}
