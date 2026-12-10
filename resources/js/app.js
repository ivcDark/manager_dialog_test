import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head } from '@inertiajs/vue3';
import '../css/app.css';

createInertiaApp({
    title: (title) => (title ? `${title} — Dialog Analytics` : 'Dialog Analytics'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // Ziggy выводит глобальный route() через @routes в app.blade.php.
        // Vue-шаблоны не видят window-глобалы, поэтому регистрируем его
        // в globalProperties — тогда route() доступен во всех компонентах.
        app.config.globalProperties.route = window.route;

        app.use(plugin)
            .component('Link', Link)
            .component('Head', Head)
            .mount(el);
    },
    progress: {
        color: '#4f46e5',
    },
});
