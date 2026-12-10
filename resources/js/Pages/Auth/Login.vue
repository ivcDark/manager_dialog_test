<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login.store'));
}
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex items-center justify-center px-4">
        <div class="w-full max-w-sm">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Dialog Analytics</h1>
                <p class="text-sm text-gray-500 mt-1">Анализ диалогов менеджеров с клиентами</p>
            </div>

            <form class="card px-6 py-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label class="label" for="email">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="input"
                        required
                        autofocus
                        autocomplete="username"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="label" for="password">Пароль</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        class="input"
                        required
                        autocomplete="current-password"
                    />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    Запомнить меня
                </label>

                <button type="submit" class="btn-primary w-full justify-center" :disabled="form.processing">
                    Войти
                </button>
            </form>

            <div class="card mt-4 px-6 py-4 text-xs text-gray-500 space-y-1">
                <div class="font-medium text-gray-700 text-sm mb-1">Демо-доступ</div>
                <div>admin@example.com / password</div>
                <div>maria@example.com / password</div>
                <div>dmitry@example.com / password</div>
            </div>
        </div>
    </div>
</template>
