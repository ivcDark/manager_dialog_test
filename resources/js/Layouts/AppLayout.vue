<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const flash = computed(() => page.props.flash ?? {});
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
                <div class="flex items-center gap-6">
                    <span class="font-semibold text-gray-900">Dialog Analytics</span>
                    <nav class="flex items-center gap-1 text-sm">
                        <Link
                            :href="route('dialogs.index')"
                            :class="[
                                'px-3 py-1.5 rounded-md',
                                route().current('dialogs.*')
                                    ? 'bg-indigo-50 text-indigo-700 font-medium'
                                    : 'text-gray-600 hover:text-gray-900',
                            ]"
                        >Диалоги</Link>
                        <Link
                            :href="route('rules.index')"
                            :class="[
                                'px-3 py-1.5 rounded-md',
                                route().current('rules.*')
                                    ? 'bg-indigo-50 text-indigo-700 font-medium'
                                    : 'text-gray-600 hover:text-gray-900',
                            ]"
                        >Правила анализа</Link>
                    </nav>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    <span class="text-gray-600">{{ user?.name }}</span>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-red-600 hover:text-red-800"
                    >Выйти</Link>
                </div>
            </div>
        </header>

        <main class="max-w-6xl mx-auto px-4 py-6 space-y-4">
            <div
                v-if="flash.success"
                class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash.error"
                class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800"
            >
                {{ flash.error }}
            </div>

            <slot />
        </main>
    </div>
</template>
