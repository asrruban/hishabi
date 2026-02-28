import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createPinia } from 'pinia'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { aliases, mdi } from 'vuetify/iconsets/mdi'
import '@mdi/font/css/materialdesignicons.css'
import 'vuetify/styles'
import '../css/app.css'

const vuetify = createVuetify({
    components,
    directives,
    icons: {
        defaultSet: 'mdi',
        aliases,
        sets: { mdi },
    },
    theme: {
        defaultTheme: 'light',
        themes: {
            light: {
                colors: {
                    primary: '#009688',
                    secondary: '#26a69a',
                    accent: '#80cbc4',
                    error: '#f44336',
                    warning: '#ff9800',
                    info: '#2196f3',
                    success: '#4caf50',
                    background: '#f5f5f5',
                    surface: '#ffffff',
                },
            },
            dark: {
                colors: {
                    primary: '#009688',
                    secondary: '#26a69a',
                    background: '#121212',
                    surface: '#1e1e1e',
                },
            },
        },
    },
    defaults: {
        VBtn: { variant: 'flat' },
        VTextField: { variant: 'outlined', density: 'comfortable' },
        VSelect: { variant: 'outlined', density: 'comfortable' },
        VAutocomplete: { variant: 'outlined', density: 'comfortable' },
    },
})

const pinia = createPinia()

createInertiaApp({
    title: (title) => title ? `${title} - Hishabi` : 'Hishabi',
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(vuetify)
            .use(pinia)
            .mount(el)
    },
    progress: {
        color: '#009688',
    },
})
