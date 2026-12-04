<script setup>
import { ConnectionList, ConnectionSummary } from '@statamic/cms';
import {
    Badge,
    Button,
    Description,
    Heading,
    Icon,
    Input,
    Label,
} from '@statamic/cms/ui';
import ConnectionSetupStep from './ConnectionSetupStep.vue';

defineEmits(['update:modelValue']);

const props = defineProps({
    form: Object,
    modelValue: { type: Array, default: () => [] },
    errors: { type: Object, default: () => ({}) },
    blueprint: Object,
    meta: { type: Object, default: () => ({}) },
    defaults: Object,
    isConfigured: Boolean,
});

const listNames = (subscription) => {
    if (Array.isArray(subscription.lists)) {
        const selectedLists = props.defaults.meta.lists.options?.filter(
            (list) => (subscription.lists ?? []).includes(list.value),
        );

        return selectedLists.length > 0
            ? selectedLists.map((list) => list.label).join(', ')
            : null;
    } else {
        const selectedLists = props.defaults.meta.lists.options?.filter(
            (list) => subscription.lists === list.value,
        );

        return selectedLists.length > 0
            ? selectedLists.map((list) => list.label).join(', ')
            : null;
    }
};
</script>

<template>
    <div v-if="isConfigured">
        <Label :text="__('Subscriptions')" class="mb-2" />

        <ConnectionList
            :model-value="modelValue"
            :errors
            :defaults
            :blueprint
            :meta
            name="brevo-connection"
            :add-label="__('Add Subscription')"
            :description="
                __('brevo::messages.connector_connection_description')
            "
            :delete-heading="__('Delete Subscription')"
            :delete-description="
                __('brevo::messages.connector_connection_delete_confirmation')
            "
            :always-label="__('Always subscribe')"
            :if-label="__('Subscribe if...')"
            @update:model-value="$emit('update:modelValue', $event)"
        >
            <template #header="{ item: subscription, collapsed }">
                <Badge
                    size="lg"
                    pill
                    color="white"
                    class="px-3 text-gray-950 gap-1"
                >
                    <Icon name="brevo::logo" class="size-3.5 me-1" />
                    {{ listNames(subscription) ?? __('New Subscription') }}
                </Badge>
                <ConnectionSummary
                    v-show="collapsed"
                    :conditions="subscription.conditions"
                />
            </template>
        </ConnectionList>
    </div>
    <div
        v-else
        class="[&_code]:rounded-sm [&_code]:bg-gray-100 [&_code]:px-1 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-xs dark:[&_code]:bg-gray-800"
    >
        <Heading
            size="lg"
            :text="__('brevo::messages.connector_setup_heading')"
        />
        <Description
            class="mt-1.5"
            :text="__('brevo::messages.connector_setup_description')"
        />

        <ol class="mt-6 space-y-6">
            <li class="flex gap-4">
                <ConnectionSetupStep step="1" />
                <div class="flex-1 space-y-3">
                    <p
                        v-html="
                            __('brevo::messages.connector_setup_key', {
                                contacts: '<code>contacts:all</code>',
                                transactional:
                                    '<code>transactional.email:read</code>',
                            })
                        "
                    />
                    <Button
                        size="sm"
                        icon="external-link"
                        href="https://app.brevo.com/settings/keys/api"
                        target="_blank"
                        :text="__('Add an API Key')"
                    />
                </div>
            </li>
            <li class="flex gap-4">
                <ConnectionSetupStep step="2" />
                <div class="flex-1 space-y-3">
                    <p
                        v-html="
                            __('brevo::messages.connector_setup_env', {
                                file: '<code>.env</code>',
                            })
                        "
                    />
                    <Input
                        model-value="BREVO_API_KEY=your-api-key"
                        read-only
                        copyable
                        class="font-mono text-xs"
                    />
                    <Description
                        :text="__('brevo::messages.connector_setup_developer')"
                    />
                </div>
            </li>
        </ol>
    </div>
</template>
