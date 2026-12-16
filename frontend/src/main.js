import { createApp } from 'vue';
import '@fontsource/manrope/400.css';
import '@fontsource/manrope/500.css';
import '@fontsource/manrope/600.css';
import '@fontsource/manrope/700.css';
import App from './App.vue';
import router from './router';
import './style.css';

const app = createApp(App);

app.use(router);

app.mount('#app');
