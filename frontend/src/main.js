import { createApp } from 'vue'
import './css/app.css'
import App from './App.vue'
import router from './router'
import { applyLocale, locale } from './i18n'

applyLocale(locale.value)

createApp(App).use(router).mount('#app')
