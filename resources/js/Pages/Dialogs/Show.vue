<script setup>
import { computed, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import ResultBadge from '../../Components/ResultBadge.vue';
import SeverityBadge from '../../Components/SeverityBadge.vue';

const props = defineProps({
    dialog: { type: Object, required: true },
});

const numberById = computed(() => Object.fromEntries(
    props.dialog.messages.map((message) => [message.id, message.number]),
));

const highlighted = reactive(new Set());

function showMessage(messageId) {
    const element = document.getElementById(`message-${messageId}`);
    if (!element) return;

    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
    highlighted.add(messageId);
    setTimeout(() => highlighted.delete(messageId), 1600);
}

function rerunAnalysis() {
    router.post(route('dialogs.analysis', props.dialog.id), {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout>
        <Head :title="`Диалог — ${dialog.client_name}`" />

        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <Link :href="route('dialogs.index')" class="text-sm text-gray-500 hover:text-gray-900">
                    ← К списку диалогов
                </Link>
            </div>
            <button type="button" class="btn-secondary" @click="rerunAnalysis">
                Перезапустить анализ
            </button>
        </div>

        <div class="card px-4 py-3 flex flex-wrap items-center gap-x-6 gap-y-2">
            <div>
                <div class="text-xs text-gray-500">Клиент</div>
                <div class="font-medium">{{ dialog.client_name }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Телефон</div>
                <div>{{ dialog.client_phone ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Менеджер</div>
                <div>{{ dialog.manager.name }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Начат</div>
                <div>{{ dialog.started_at_formatted }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Результат</div>
                <ResultBadge :result="dialog.result.value" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2 space-y-3">
                <div
                    v-for="message in dialog.messages"
                    :key="message.id"
                    :id="`message-${message.id}`"
                    class="flex"
                    :class="message.sender === 'manager' ? 'justify-end' : 'justify-start'"
                >
                    <div
                        class="max-w-[80%] rounded-lg px-4 py-2.5 text-sm shadow-sm transition-colors"
                        :class="[
                            message.sender === 'manager'
                                ? 'bg-indigo-600 text-white'
                                : 'bg-white border border-gray-200 text-gray-900',
                            highlighted.has(message.id)
                                ? 'ring-2 ring-offset-2 ' + (message.sender === 'manager' ? 'ring-indigo-400' : 'ring-sky-400')
                                : '',
                        ]"
                    >
                        <div class="flex items-center gap-2 mb-1">
                            <span
                                class="text-[11px] font-semibold uppercase tracking-wide"
                                :class="message.sender === 'manager' ? 'text-indigo-200' : 'text-gray-400'"
                            >
                                №{{ message.number }} · {{ message.sender_label }}
                            </span>
                            <span
                                class="text-[11px]"
                                :class="message.sender === 'manager' ? 'text-indigo-200' : 'text-gray-400'"
                            >
                                {{ message.sent_at_formatted }}
                            </span>
                        </div>
                        <p class="whitespace-pre-line">{{ message.body }}</p>
                    </div>
                </div>
            </div>

            <div class="space-y-3 lg:sticky lg:top-4">
                <h2 class="text-sm font-semibold text-gray-700">
                    События анализа ({{ dialog.events_count }})
                </h2>

                <div
                    v-if="dialog.events_count === 0"
                    class="card px-4 py-6 text-sm text-gray-500 text-center"
                >
                    Событий не найдено. Проверьте настройки правил или перезапустите анализ.
                </div>

                <div
                    v-for="event in dialog.events"
                    :key="event.id"
                    class="card px-4 py-3 space-y-2"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-medium text-sm leading-snug">{{ event.title }}</div>
                        <SeverityBadge :severity="event.severity" />
                    </div>

                    <p class="text-sm text-gray-600 leading-snug">{{ event.description }}</p>

                    <div class="text-xs text-gray-500 space-y-1">
                        <div>
                            Правило:
                            <span class="font-mono bg-gray-100 px-1.5 py-0.5 rounded">{{ event.rule.slug }}</span>
                            <span class="text-gray-400">({{ event.rule.name }})</span>
                        </div>
                        <div v-if="event.related_message_ids.length > 0" class="flex flex-wrap items-center gap-1">
                            <span>Основание:</span>
                            <button
                                v-for="messageId in event.related_message_ids"
                                :key="messageId"
                                type="button"
                                class="font-mono bg-indigo-50 text-indigo-700 px-1.5 py-0.5 rounded hover:bg-indigo-100"
                                @click="showMessage(messageId)"
                            >
                                №{{ numberById[messageId] ?? '?' }}
                            </button>
                        </div>
                    </div>

                    <details class="text-xs text-gray-500">
                        <summary class="cursor-pointer select-none hover:text-gray-700">
                            Данные вывода
                        </summary>
                        <pre class="mt-1 bg-gray-50 rounded p-2 overflow-x-auto">{{ JSON.stringify(event.payload, null, 2) }}</pre>
                    </details>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
