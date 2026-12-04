import { registerIconSet } from '@statamic/cms/ui';
import BrevoConnector from './components/forms/connections/BrevoConnector.vue';

registerIconSet(
    'brevo',
    import.meta.glob('../svg/*.svg', { query: '?raw', import: 'default' }),
);

Statamic.booting(() => {
    Statamic.component('brevo-connector', BrevoConnector);
});
