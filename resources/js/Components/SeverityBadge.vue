<script setup>
import { computed } from 'vue';

const props = defineProps({
    severity: { type: String, required: true },
});

const styles = computed(() => ({
    high: 'bg-red-100 text-red-800 border-red-200',
    medium: 'bg-amber-100 text-amber-800 border-amber-200',
    low: 'bg-sky-100 text-sky-800 border-sky-200',
}[props.severity] ?? 'bg-gray-100 text-gray-700 border-gray-200'));
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold uppercase tracking-wide"
        :class="styles"
    >
        {{ { high: 'HIGH', medium: 'MEDIUM', low: 'LOW' }[severity] ?? severity }}
    </span>
</template>
