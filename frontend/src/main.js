import { createApp } from 'vue'
import { createPinia } from "pinia";
import './style.css'
import App from './App.vue'
import { router } from './router'



//createApp(App).use(createPinia()).use(router).mount('#app')

const app = createApp(App);
app.use(createPinia()); // prepara Pinia para cuando necesitemos manejar el carrito y otros estados compartidos.
app.use(router);
app.mount("#app");
