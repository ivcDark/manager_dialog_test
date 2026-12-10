<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import SeverityBadge from '../../Components/SeverityBadge.vue';

defineProps({
    rules: { type: Array, required: true },
    available_handlers: { type: Array, required: true },
});

function toggle(rule) {
    router.patch(route('rules.toggle', rule.id), {
        is_active: !rule.is_active,
    }, {
        preserveScroll: true,
    });
}

// Человекочитаемый вид конфигурации: ключ: значение (списки — через запятую).
function formatConfig(config) {
    return Object.entries(config)
        .map(([key, value]) => `${key}: ${Array.isArray(value) ? value.join(', ') : value}`)
        .join('\n');
}
</script>

<template>
    <AppLayout>
        <Head title="Правила анализа" />

        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold">Правила анализа</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Активные правила применяются при анализе диалогов. Изменения конфигурации применяются
                    при следующем перезапуске анализа.
                </p>
            </div>
            <Link
                v-if="available_handlers.length > 0"
                :href="route('rules.create')"
                class="btn-primary"
            >
                Добавить правило
            </Link>
        </div>

        <div class="space-y-3">
            <div
                v-for="rule in rules"
                :key="rule.id"
                class="card px-4 py-4"
                :class="!rule.is_active ? 'opacity-60' : ''"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-medium">{{ rule.name }}</span>
                            <SeverityBadge :severity="rule.severity" />
                            <span
                                v-if="!rule.handler_available"
                                class="inline-flex items-center rounded-full bg-red-100 text-red-800 border border-red-200 px-2 py-0.5 text-xs"
                            >
                                обработчик недоступен
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">{{ rule.description }}</p>
                        <div class="text-xs text-gray-500 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>
                                Тип:
                                <span class="font-mono bg-gray-100 px-1.5 py-0.5 rounded">{{ rule.handler }}</span>
                            </span>
                            <span v-if="rule.slug !== rule.handler">
                                Slug: <span class="font-mono bg-gray-100 px-1.5 py-0.5 rounded">{{ rule.slug }}</span>
                            </span>
                            <span v-if="rule.updated_at" class="text-gray-400">
                                обновлено {{ new Date(rule.updated_at).toLocaleString('ru-RU') }}
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 min-w-0">
                            Конфигурация:
                            <pre class="mt-1 block bg-gray-50 rounded px-2 py-1.5 text-gray-600 whitespace-pre-wrap break-words">{{ formatConfig(rule.config) }}</pre>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                            <input
                                type="checkbox"
                                :checked="rule.is_active"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                @change="toggle(rule)"
                            />
                            {{ rule.is_active ? 'Включено' : 'Выключено' }}
                        </label>
                        <Link
                            v-if="rule.handler_available"
                            :href="route('rules.edit', rule.id)"
                            class="btn-secondary"
                        >
                            Редактировать
                        </Link>
                    </div>
                </div>
            </div>

            <div
                v-if="available_handlers.length === 0 && rules.length === 0"
                class="card px-4 py-10 text-center text-sm text-gray-500"
            >
                Ни одного правила нет, и нет доступных обработчиков.
            </div>
        </div>
    </AppLayout>
</template>
