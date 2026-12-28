import {createApp} from 'vue'
import App from './App.vue'
createApp(App).mount('#app')
if (!document.querySelector('.hero canvas') || location.hash) {
    window.dispatchEvent(new Event('bd:ready'))
}
