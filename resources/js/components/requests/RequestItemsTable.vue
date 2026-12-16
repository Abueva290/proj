<script setup lang="ts">
import { num } from '@/lib/format';
import type { InventoryRequestRow } from '@/types';
import { computed } from 'vue';

const props = defineProps<{ request: InventoryRequestRow }>();
const approved = computed(() => ['approved', 'received'].includes(props.request.status));
const adjusted = (l: InventoryRequestRow['items'][number]) => l.quantity_approved !== null && l.quantity_approved !== l.quantity;
</script>

<template>
    <div class="overflow-x-auto rounded-lg border border-slate-200">
        <table class="data-table">
            <caption class="sr-only">Requested items</caption>
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col">Location</th>
                    <th scope="col" class="num">Requested</th>
                    <th v-if="approved" scope="col" class="num">Approved</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="line in request.items" :key="line.id">
                    <td class="font-semibold text-slate-900">{{ line.name }}</td>
                    <td class="text-slate-700">{{ line.location ?? 'Not set' }}</td>
                    <td class="num text-slate-700">{{ num(line.quantity) }} {{ line.unit }}</td>
                    <td v-if="approved" class="num font-semibold text-slate-900">
                        {{ num(line.quantity_approved ?? line.quantity) }} {{ line.unit }}
                        <span v-if="adjusted(line)" class="block text-xs font-normal text-amber-800">adjusted</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
