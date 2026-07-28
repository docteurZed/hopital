import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'

import './assets/ts/mode-transition'

import './assets/css/main.css'
import 'vue-sonner/style.css'
import { getCookies } from '@/services/backend'

const app = createApp(App)

app.use(createPinia())
app.use(router)

getCookies()
    .then(() => app.mount('#app'))
    .catch(() => app.mount('#app'))
