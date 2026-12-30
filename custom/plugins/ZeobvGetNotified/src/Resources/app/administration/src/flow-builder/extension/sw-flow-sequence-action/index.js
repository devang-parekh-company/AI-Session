import { ACTION } from '../../constant/zeobv-get-notified.contant'

import '../../snippet/en-GB.json'
import '../../snippet/de-DE.json'
import '../../snippet/nl-NL.json'

const { Component } = Shopware

Component.override('sw-flow-sequence-action', {
    computed: {
        modalName() {
            if (
                this.selectedAction ===
                ACTION.ZEOBV_GET_NOTIFIED_SEND_NOTIFICATION
            ) {
                return 'zeobv-get-notified-flow-send-notification-modal'
            }

            if (
                this.selectedAction ===
                ACTION.ZEOBV_GET_NOTIFIED_SEND_DOUBLE_OPT_IN
            ) {
                return 'zeobv-get-notified-flow-send-double-opt-in-modal'
            }

            return this.$super('modalName')
        },

        actionDescription() {
            const actionDescriptionList = this.$super('actionDescription')

            return {
                ...actionDescriptionList,
                [ACTION.ZEOBV_GET_NOTIFIED_SEND_NOTIFICATION]: (_config) =>
                    this.getDescription(),
                [ACTION.ZEOBV_GET_NOTIFIED_SEND_DOUBLE_OPT_IN]: (_config) =>
                    this.getDescription()
            }
        }
    },

    methods: {
        getDescription() {
            switch (this.selectedAction) {
                case ACTION.ZEOBV_GET_NOTIFIED_SEND_NOTIFICATION:
                    return this.$tc(
                        'zeobv-get-notified.flowBuilder.action.descriptionSendNotification'
                    )
                case ACTION.ZEOBV_GET_NOTIFIED_SEND_DOUBLE_OPT_IN:
                    return this.$tc(
                        'zeobv-get-notified.flowBuilder.action.descriptionSendDoubleOptIn'
                    )
                default:
                    return 'Action description not found.'
            }
        },

        getActionTitle(actionName) {
            switch (actionName) {
                case ACTION.ZEOBV_GET_NOTIFIED_SEND_NOTIFICATION:
                    return {
                        value: actionName,
                        icon: 'regular-envelope',
                        label: this.$tc(
                            'zeobv-get-notified.flowBuilder.action.titleSendNotification'
                        )
                    }
                case ACTION.ZEOBV_GET_NOTIFIED_SEND_DOUBLE_OPT_IN:
                    return {
                        value: actionName,
                        icon: 'regular-envelope',
                        label: this.$tc(
                            'zeobv-get-notified.flowBuilder.action.titleSendDoubleOptIn'
                        )
                    }
                default:
                    return this.$super('getActionTitle', actionName)
            }
        }
    }
})
