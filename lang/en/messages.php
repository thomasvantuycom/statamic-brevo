<?php

return [
    'connector_description' => 'Add contacts to Brevo lists.',
    'connector_setup_heading' => 'Connect your Brevo account',
    'connector_setup_description' => 'Your site needs an API key to add contacts to Brevo. You only need to set this up once.',
    'connector_setup_key' => 'Create an API key and grant it the :contacts and :transactional permissions.',
    'connector_setup_env' => 'Copy the API key and add it to your site’s .env file.',
    'connector_setup_developer' => 'You’ll need access to your server to complete this step, so you may need help from a developer. Once the key is configured, reload this page.',
    'connector_connection_description' => 'Automatically add contacts to Brevo lists whenever someone submits this form.',
    'connector_connection_delete_confirmation' => 'Are you sure you want to delete this subscription?',
    'connector_connection_lists_instructions' => 'Select the lists you want to subscribe contacts to.',
    'connector_connection_email_field_instructions' => 'Select the form field that contains the contact’s email address.',
    'connector_connection_attribute_fields_instructions' => 'Map form fields to contact attributes to store additional contact information in Brevo.',
    'connector_connection_use_double_opt_in_instructions' => 'Require contacts to confirm their subscription before being subscribed.',
    'connector_connection_template_instructions' => 'The template for the double opt-in confirmation email.',
    'connector_connection_redirection_url_instructions' => 'The URL to redirect contacts to after confirming their subscription.',
];
