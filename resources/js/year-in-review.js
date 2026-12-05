import { i18nVue } from 'laravel-vue-i18n';
import { createApp } from 'vue';
import YearInReview from '../vue/full-pages/year-in-review.vue';
import './maplibre';

createApp(YearInReview)
    .use(i18nVue, {
        fallbackLang: 'en',
        fallbackMissingTranslations: true,
        resolve: (lang) => import(`../../lang/${lang}.json`),
    })
    .mount('#year-in-review-app');
