<script setup lang="ts">
import PageHeader from '@/components/layout/PageHeader.vue';
import FormField from '@/components/forms/FormField.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import StatusBadge from '@/components/ui-kit/StatusBadge.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { shortDateTime } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    email: string | null;
    emailHistory: { id: number; subject: string; status: string; error: string | null; request_code: string | null; at: string }[];
}>();

const form = useForm({ email: props.email ?? '' });
const submit = () => form.put('/account', { preserveScroll: true, onFinish: () => (confirming.value = false) });

const confirming = ref(false);
</script>

<template>
    <Head title="My Account" />

    <AuthenticatedLayout>
        <PageHeader title="My Account" subtitle="The email address where request notifications are delivered." />

        <div class="grid gap-6 lg:grid-cols-2">
            <form class="card space-y-4 p-5" @submit.prevent="confirming = true">
                <FormField id="account-email" label="Email address" :error="form.errors.email">
                    <input id="account-email" v-model="form.email" type="email" required autocomplete="email" placeholder="you@gmail.com" class="field" />
                </FormField>
                <p class="text-sm text-slate-700">Approval, rejection and new-request emails are sent here. In-system notifications work even without an email.</p>
                <button type="submit" class="btn btn-primary">Save email</button>
                <ConfirmDialog v-model:open="confirming" title="Save this email address?" :description="`Notifications will be sent to ${form.email}.`" confirm-label="Yes, save" :busy="form.processing" @confirm="submit" />
            </form>

            <section class="card p-5">
                <h2 class="mb-3 text-lg font-semibold text-slate-900">Recent emails sent to you</h2>
                <ul v-if="emailHistory.length" class="divide-y divide-slate-100">
                    <li v-for="l in emailHistory" :key="l.id" class="py-3">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold text-slate-900">{{ l.subject }}</p>
                            <StatusBadge class="shrink-0" :status="l.status" />
                        </div>
                        <p class="text-sm text-slate-600">{{ shortDateTime(l.at) }}</p>
                        <p v-if="l.error" class="mt-1 text-sm text-red-700">{{ l.error }}</p>
                    </li>
                </ul>
                <p v-else class="py-6 text-center text-slate-600">No emails yet.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
