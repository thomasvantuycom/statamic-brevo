<?php

namespace ThomasVantuycom\StatamicBrevo\UpdateScripts;

use Statamic\Facades\Form;
use Statamic\Support\Arr;
use Statamic\UpdateScripts\UpdateScript;

class MoveConfigToConnections extends UpdateScript
{
    public function shouldUpdate($newVersion, $oldVersion)
    {
        return $this->isUpdatingTo('2.0.0');
    }

    public function update()
    {
        foreach (Form::all() as $form) {
            if (! $form->has('brevo')) {
                return;
            }

            $config = Arr::except($form->get('brevo'), ['opt_in_field']);

            $form->connections($form->connections()->put('brevo', [$config]));
            $form->remove('brevo');
            $form->save();
        }
    }
}
