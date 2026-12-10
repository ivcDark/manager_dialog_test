<script setup>
import { computed } from 'vue';

const props = defineProps({
    result: { type: String, required: true },
});

const map = {
    sale: { label: 'Купил', cls: 'bg-green-100 text-green-800 border-green-200' },
    no_sale: { label: 'Не купил', cls: 'bg-red-100 text-red-800 border-red-200' },
    abandoned: { label: 'Общение прекращено', cls: 'bg-gray-100 text-gray-600 border-gray-200' },
};

const item = computed(() => map[props.result] ?? { label: props.result, cls: 'bg-gray-100 text-gray-600 border-gray-200' });
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="item.cls"
    >
        {{ item.label }}
    </span>
</template>
