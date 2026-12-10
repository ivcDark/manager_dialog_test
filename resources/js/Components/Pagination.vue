<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, required: true },
    meta: { type: Object, required: true },
});
</script>

<template>
    <div v-if="meta.last_page > 1" class="flex items-center justify-between text-sm">
        <span class="text-gray-500">
            Показано {{ meta.from }}–{{ meta.to }} из {{ meta.total }}
        </span>
        <div class="flex items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="px-3 py-1.5 rounded-md border"
                    :class="link.active
                        ? 'bg-indigo-600 text-white border-indigo-600'
                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="px-3 py-1.5 rounded-md border border-gray-200 text-gray-300"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
