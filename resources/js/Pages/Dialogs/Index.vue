<script setup>
import AppLayout from '../../Layouts/AppLayout.vue';
import ResultBadge from '../../Components/ResultBadge.vue';
import Pagination from '../../Components/Pagination.vue';

defineProps({
    dialogs: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head title="Диалоги" />

        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Диалоги менеджеров с клиентами</h1>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Клиент</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Менеджер</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Начат</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Результат</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">События анализа</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr
                        v-for="dialog in dialogs.data"
                        :key="dialog.id"
                        class="hover:bg-gray-50 cursor-pointer"
                        @click="$inertia.get(route('dialogs.show', dialog.id))"
                    >
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ dialog.client_name }}</div>
                            <div class="text-xs text-gray-500">{{ dialog.client_phone ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ dialog.manager.name }}</td>
                        <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                            {{ dialog.started_at_formatted }}
                        </td>
                        <td class="px-4 py-3">
                            <ResultBadge :result="dialog.result.value" />
                        </td>
                        <td class="px-4 py-3">
                            <div v-if="dialog.events_count > 0" class="flex items-center gap-1.5">
                                <span
                                    v-if="dialog.events.high > 0"
                                    class="inline-flex items-center rounded-full bg-red-100 text-red-800 px-2 py-0.5 text-xs font-semibold"
                                    title="HIGH"
                                >{{ dialog.events.high }}</span>
                                <span
                                    v-if="dialog.events.medium > 0"
                                    class="inline-flex items-center rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-xs font-semibold"
                                    title="MEDIUM"
                                >{{ dialog.events.medium }}</span>
                                <span
                                    v-if="dialog.events.low > 0"
                                    class="inline-flex items-center rounded-full bg-sky-100 text-sky-800 px-2 py-0.5 text-xs font-semibold"
                                    title="LOW"
                                >{{ dialog.events.low }}</span>
                                <span class="text-xs text-gray-400">всего {{ dialog.events_count }}</span>
                            </div>
                            <span v-else class="text-xs text-gray-400">событий нет</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="dialogs.links" :meta="dialogs.meta" />
    </AppLayout>
</template>
