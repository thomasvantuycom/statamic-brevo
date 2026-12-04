# Brevo addon for Statamic

A Statamic form connector that automatically creates or updates contacts in Brevo when a form is submitted.

This addon integrates Brevo with Statamic's native Form Connections, allowing you to connect forms to Brevo. When a connected form is submitted, the addon can create or update a Brevo contact, subscribe them to one or more lists, map form fields to Brevo contact attributes, and optionally use Brevo's double opt-in process.

## Requirements

- Statamic 6.44.0 or above.
- A Brevo API key with the `contacts:all` and `transactional.email:read` permissions.

## Installation

Install the addon using Composer:

```bash
composer require thomasvantuycom/statamic-brevo
```

Add your Brevo API key to your `.env` file:

```env
BREVO_API_KEY=your-api-key
```

## Usage

Once installed, open a form in the Statamic Control Panel and navigate to the Connect section. Add a new Brevo connection and configure its settings.

- **Lists**: Select the lists you want to subscribe contacts to.
- **Email Field**: Select the form field that contains the contact’s email address.
- **Attribute Fields**: Map form fields to contact attributes to store additional contact information in Brevo.

When a form is submitted, the addon sends the configured contact information to Brevo. Existing contacts are updated using Brevo’s `updateEnabled` option.

## Attribute Fields

Use **Attribute Fields** to map submitted form values to Brevo contact attributes.

For example:

| Form field   | Brevo attribute |
| ------------ | --------------- |
| `first_name` | `FIRSTNAME`     |
| `last_name`  | `LASTNAME`      |

Attribute mappings are optional. If none are configured, the contact is still created using the selected lists and email address.

## Double Opt-in

Enable **Use Double Opt-in** to use Brevo's double opt-in process instead of creating the contact immediately.

When enabled, configure the following settings:

- **Template**: The template for the double opt-in confirmation email.
- **Redirection URL**: The URL to redirect contacts to after confirming their subscription.

Make sure the selected template is a valid Brevo double opt-in template.

## License

MIT
