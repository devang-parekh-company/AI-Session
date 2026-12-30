import template from './zeobv-notifier-pluginconfig-recommendation-list.html.twig';
import './zeobv-notifier-pluginconfig-recommendation-list.scss';

// eslint-disable-next-line no-undef
const {Component} = Shopware;

Component.register('zeobv-notifier-pluginconfig-recommendation-list', {
    template,

    inject: ['recommendationsService'],

    data() {
        return {
            plugins: []
        }
    },

    mounted() {
        this.getRecommendations();
    },

    methods: {
        getRecommendations() {
            const language = Shopware.State.get('session').currentLocale;

            this.recommendationsService.getRecommendations({
                language,
                region: 'international',
                category: 'conversion'
            }).then((response) => {
                this.plugins = response.items;
            });
        },
    }
});
