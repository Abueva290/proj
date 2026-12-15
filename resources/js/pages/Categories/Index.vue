<script setup lang="ts">
import FormField from '@/components/forms/FormField.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui-kit/ConfirmDialog.vue';
import EmptyState from '@/components/ui-kit/EmptyState.vue';
import Modal from '@/components/ui-kit/Modal.vue';
import TableCard from '@/components/ui-kit/TableCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Tags } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface CategoryRow {
    id: number;
    name: string;
    items: number;
}

defineProps<{ categories: CategoryRow[] }>();

const open = ref(false);
const confirming = ref(false);
const editing = ref<CategoryRow | null>(null);
const form = useForm({ name: '' });

const confirmTitle = computed(() => (editing.value ? `Rename ${editing.value.name} to ${form.name}?` : `Add ${form.name}?`));
const confirmText = computed(() => {
    if (!editing.value) return 'You can choose it when you add or edit an item.';
    const n = editing.value.items;
    return n ? `${n} ${n === 1 ? 'item' : 'items'} in this category will show the new name.` : 'No items use this category yet.';
});

function openForm(category: CategoryRow | null) {
    editing.value = category;
    form.clearErrors();
    form.name = category?.name ?? '';
    open.value = true;
}

function save() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false), onFinish: () => (confirming.value = false) };
    if (editing.value) form.put(`/categories/${editing.value.id}`, options);
    else form.post('/categories', options);
}
</script>

<template>
    <Head title="Categories" />

    <AuthenticatedLayout>
        <PageHeader title="Categories" subtitle="Groups for your inventory items, such as Meat or Produce.">
            <button class="btn btn-primary" @click="openForm(null)"><Plus class="h-4 w-4" aria-hidden="true" /> Add Category</button>
        </PageHeader>

        <TableCard title="Categories" subtitle="Click the number of items to see them in Inventory Records">
            <table v-if="categories.length" class="data-table">
                <caption class="sr-only">Categories</caption>
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col" class="num">Items</th>
                        <th scope="col" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in categories" :key="c.id">
                        <td class="font-semibold text-slate-900">{{ c.name }}</td>
                        <td class="num">
                            <Link v-if="c.items" :href="`/inventory-records?category=${c.id}`" :aria-label="`${c.items} items in ${c.name}. View items`" class="font-semibold text-emerald-800 underline underline-offset-2">{{ c.items }}</Link>
                            <span v-else class="text-slate-700">0</span>
                        </td>
                        <td class="text-right"><button class="btn btn-secondary btn-sm" :aria-label="`Rename ${c.name}`" @click="openForm(c)">Rename</button></td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else title="No categories yet" text="Add a category so you can choose it when you add an item." :icon="Tags" />
        </TableCard>

        <Modal v-model:open="open" :title="editing ? `Rename ${editing.name}` : 'Add Category'" :description="editing ? 'Its items stay in this category.' : 'For example: Meat, Seafood, Beverages.'">
            <form class="space-y-4" @submit.prevent="confirming = true">
                <FormField id="c-name" label="Category name" :error="form.errors.name"><input id="c-name" v-model="form.name" required maxlength="50" class="field" /></FormField>
                <button type="submit" class="btn btn-primary">{{ editing ? 'Save Changes' : 'Add Category' }}</button>
                <ConfirmDialog v-model:open="confirming" :title="confirmTitle" :description="confirmText" :confirm-label="editing ? 'Yes, rename' : 'Yes, add'" :busy="form.processing" @confirm="save" />
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
