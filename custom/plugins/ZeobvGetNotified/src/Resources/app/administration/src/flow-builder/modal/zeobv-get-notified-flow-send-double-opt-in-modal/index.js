import template from './zeobv-get-notified-flow-send-double-opt-in-modal.html.twig';
import './zeobv-get-notified-flow-send-double-opt-in-modal.scss';

const { Component, Classes: { ShopwareError } } = Shopware;
const { Criteria } = Shopware.Data;
const { mapState } = Component.getComponentHelper();

Component.register('zeobv-get-notified-flow-send-double-opt-in-modal', {
    template,

    inject: [
        'repositoryFactory',
    ],

    props: {
        sequence: {
            type: Object,
            required: true,
        },
    },

    data() {
        return {
            showCreateMailTemplateModal: false,
            mailTemplateId: '',
            mailTemplateIdError: null
        };
    },

    computed: {
        mailTemplateCriteria() {
            const criteria = new Criteria();
            criteria.addAssociation('mailTemplateType');
            criteria.addFilter(Criteria.equals('mailTemplateType.technicalName', 'get_notified.double_opt_in_notification'));

            return criteria;
        },

        isNewMail() {
            return !this.sequence?.id;
        },

        ...mapState('swFlowState', ['mailTemplates']),
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            if (!this.isNewMail) {
                const { config } = this.sequence;

                this.mailTemplateId = config.mailTemplateId;
            }
        },

        onClose() {
            this.$emit('modal-close');
        },

        onAddAction() {
            this.mailTemplateIdError = this.fieldError(this.mailTemplateId);

            if (this.mailTemplateIdError) {
                return;
            }

            const sequence = {
                ...this.sequence,
                config: {
                    mailTemplateId: this.mailTemplateId,
                },
            };

            this.$nextTick(() => {
                this.$emit('process-finish', sequence);
            });
        },

        onCreateMailTemplate() {
            this.showCreateMailTemplateModal = true;
        },

        onCloseCreateMailTemplateModal() {
            this.showCreateMailTemplateModal = false;
        },

        onCreateMailTemplateSuccess(mailTemplate) {
            this.mailTemplateId = mailTemplate.id;
            this.onChangeMailTemplate(mailTemplate.id, mailTemplate);
        },

        onChangeMailTemplate(id, mailTemplate) {
            if (id) {
                this.mailTemplateIdError = null;
            }

            const currentMailTemplate = this.mailTemplates.find(item => item.id === id);
            if (!currentMailTemplate && mailTemplate) {
                Shopware.State.commit('swFlowState/setMailTemplates', [...this.mailTemplates, mailTemplate]);
            }
        },

        fieldError(text) {
            if (!text) {
                return new ShopwareError({
                    code: 'c1051bb4-d103-4f74-8988-acbcafc7fdc3',
                });
            }

            return null;
        },
    },
});
