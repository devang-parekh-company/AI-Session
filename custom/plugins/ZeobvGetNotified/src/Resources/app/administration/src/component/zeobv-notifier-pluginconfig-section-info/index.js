import template from './zeobv-notifier-pluginconfig-section-info.html.twig';
import './zeobv-notifier-pluginconfig-section-info.scss';

// eslint-disable-next-line no-undef
const { Component, State } = Shopware

Component.register('zeobv-notifier-pluginconfig-section-info', {
    template,

    computed: {
        title() {
            let text = this.$tc('zeobv-get-notified.config.info.title')

            text = text.replace('##userName##', this.userName)

            return text
        },

        description() {
            return this.$tc('zeobv-get-notified.config.info.description')
        },

        descriptionFooter() {
            return this.$tc('zeobv-get-notified.config.info.descriptionFooter')
        },

        premiumInfo() {
            return this.$tc('zeobv-get-notified.config.info.premiumInfo')
        },

        userName() {
            // eslint-disable-next-line no-undef
            const user = State.get('session').currentUser

            if (!user) {
                return ''
            }

            if (user.firstName === '') {
                return user.username
            }

            return user.firstName
        },
    },

    methods: {
        scrollToPremiumCard() {
            const element = document.querySelector('[id*="premium"][id*="card"]');
            if (element) {
                element.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }
})
