<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    mode: { type: String, required: true }, // 'create' | 'edit'
    rule: { type: Object, default: null },
    handlers: { type: Array, default: () => [] },
    severities: { type: Object, required: true },
});

const isEdit = props.mode === 'edit';

const selectedHandlerKey = ref('');

const form = useForm({
    handler: '',
    name: '',
    description: '',
    severity: 'medium',
    is_active: true,
    config: {},
});

const configFields = ref(isEdit ? [...props.rule.config_fields] : []);

if (isEdit) {
    form.name = props.rule.name;
    form.description = props.rule.description;
    form.severity = props.rule.severity;
    form.is_active = props.rule.is_active;
    form.config = { ...props.rule.config };
}

function onSelectHandler(key) {
    const handler = props.handlers.find((item) => item.key === key);
    if (!handler) return;

    selectedHandlerKey.value = key;
    form.handler = key;
    form.name = handler.type_name;
    form.description = handler.type_description;
    form.config = { ...handler.default_config };
    configFields.value = handler.config_fields;
}

function updateList(key, value) {
    form.config[key] = value
        .split('\n')
        .map((item) => item.trim())
        .filter(Boolean);
}

function submit() {
    const options = { preserveScroll: true };

    if (isEdit) {
        form.put(route('rules.update', props.rule.id), options);
    } else {
        form.post(route('rules.store'), options);
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Редактирование правила' : 'Новое правило'" />

        <div class="max-w-2xl">
            <Link :href="route('rules.index')" class="text-sm text-gray-500 hover:text-gray-900">
                ← К списку правил
            </Link>

            <h1 class="text-xl font-semibold mt-2">
                {{ isEdit ? `Редактирование: ${rule.name}` : 'Новое правило' }}
            </h1>

            <form class="card px-4 py-4 mt-4 space-y-4" @submit.prevent="submit">
                <div v-if="!isEdit">
                    <label class="label" for="handler">Тип правила</label>
                    <select
                        id="handler"
                        v-model="selectedHandlerKey"
                        class="input"
                        @change="onSelectHandler(selectedHandlerKey)"
                    >
                        <option value="" disabled>Выберите обработчик…</option>
                        <option v-for="handler in handlers" :key="handler.key" :value="handler.key">
                            {{ handler.type_name }} ({{ handler.key }})
                        </option>
                    </select>
                    <p v-if="form.errors.handler" class="mt-1 text-xs text-red-600">{{ form.errors.handler }}</p>
                    <p v-if="selectedHandlerKey" class="mt-1 text-xs text-gray-500">
                        {{ handlers.find((item) => item.key === selectedHandlerKey)?.type_description }}
                    </p>
                </div>

                <div v-if="isEdit && !rule.handler_available" class="rounded-md bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-800">
                    Обработчик этого правила ({{ rule.handler }}) не зарегистрирован в системе.
                    Конфигурацию изменить нельзя, правило не участвует в анализе.
                </div>

                <template v-if="isEdit || selectedHandlerKey">
                    <div>
                        <label class="label" for="name">Название</label>
                        <input id="name" v-model="form.name" type="text" class="input" required />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="label" for="description">Описание</label>
                        <textarea id="description" v-model="form.description" rows="3" class="input" />
                        <p v-if="form.errors.description" class="mt-1 text-xs text-red-600">{{ form.errors.description }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="label" for="severity">Критичность</label>
                            <select id="severity" v-model="form.severity" class="input">
                                <option
                                    v-for="(label, value) in severities"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </option>
                            </select>
                            <p v-if="form.errors.severity" class="mt-1 text-xs text-red-600">{{ form.errors.severity }}</p>
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input
                                    v-model="form.is_active"
                                    type="checkbox"
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                Правило активно
                            </label>
                        </div>
                    </div>

                    <div v-if="configFields.length > 0" class="space-y-3 border-t border-gray-100 pt-4">
                        <h2 class="text-sm font-semibold text-gray-700">Конфигурация</h2>

                        <div v-for="field in configFields" :key="field.key">
                            <label class="label" :for="`config-${field.key}`">{{ field.label }}</label>

                            <input
                                v-if="field.type === 'number'"
                                :id="`config-${field.key}`"
                                v-model.number="form.config[field.key]"
                                type="number"
                                class="input"
                                :min="1"
                            />
                            <textarea
                                v-else-if="field.type === 'list'"
                                :id="`config-${field.key}`"
                                class="input font-mono"
                                rows="5"
                                :value="(form.config[field.key] ?? field.default ?? []).join('\n')"
                                @input="updateList(field.key, $event.target.value)"
                            />
                            <label
                                v-else-if="field.type === 'boolean'"
                                class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer"
                            >
                                <input
                                    v-model="form.config[field.key]"
                                    type="checkbox"
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                Да
                            </label>
                            <input
                                v-else
                                :id="`config-${field.key}`"
                                v-model="form.config[field.key]"
                                type="text"
                                class="input"
                            />

                            <p v-if="field.help" class="mt-1 text-xs text-gray-400">{{ field.help }}</p>
                            <p v-if="form.errors[`config.${field.key}`]" class="mt-1 text-xs text-red-600">
                                {{ form.errors[`config.${field.key}`] }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="btn-primary" :disabled="form.processing">
                            {{ isEdit ? 'Сохранить' : 'Создать правило' }}
                        </button>
                        <Link :href="route('rules.index')" class="btn-secondary">Отмена</Link>
                    </div>
                </template>
            </form>
        </div>
    </AppLayout>
</template>
