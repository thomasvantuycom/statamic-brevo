<?php

namespace ThomasVantuycom\StatamicBrevo\Tests\UpdateScripts;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Form;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use Statamic\Testing\Concerns\RunsUpdateScripts;
use ThomasVantuycom\StatamicBrevo\Tests\TestCase;
use ThomasVantuycom\StatamicBrevo\UpdateScripts\MoveConfigToConnections;

class MoveConfigToConnectionsTest extends TestCase
{
    use PreventsSavingStacheItemsToDisk, RunsUpdateScripts;

    #[Test]
    public function it_can_move_the_config_to_connections(): void
    {
        $config = [
            'lists' => [1],
            'email_field' => 'email',
            'attribute_fields' => [
                ['attribute' => 'FIRSTNAME', 'field' => 'first_name'],
                ['attribute' => 'LASTNAME', 'field' => 'last_name'],
            ],
            'use_double_opt_in' => false,
        ];

        Form::make('test')->set('brevo', $config)
            ->save();

        $this->runUpdateScript(MoveConfigToConnections::class);

        $form = Form::find('test');

        $this->assertFalse($form->has('brevo'));
        $this->assertIsArray($form->connections()->get('brevo'));
        $this->assertSame(['id', 'lists', 'email_field', 'attribute_fields', 'use_double_opt_in'], array_keys($form->connections()->get('brevo')[0]));
    }

    #[Test]
    public function it_removes_the_opt_in_field_from_the_config(): void
    {
        $config = [
            'lists' => [1],
            'email_field' => 'email',
            'attribute_fields' => [
                ['attribute' => 'FIRSTNAME', 'field' => 'first_name'],
                ['attribute' => 'LASTNAME', 'field' => 'last_name'],
            ],
            'opt_in_field' => 'consent',
            'use_double_opt_in' => false,
        ];

        Form::make('test')->set('brevo', $config)
            ->save();

        $this->runUpdateScript(MoveConfigToConnections::class);

        $form = Form::find('test');

        $this->assertFalse($form->has('brevo'));
        $this->assertIsArray($form->connections()->get('brevo'));
        $this->assertSame(['id', 'lists', 'email_field', 'attribute_fields', 'use_double_opt_in'], array_keys($form->connections()->get('brevo')[0]));
    }
}
