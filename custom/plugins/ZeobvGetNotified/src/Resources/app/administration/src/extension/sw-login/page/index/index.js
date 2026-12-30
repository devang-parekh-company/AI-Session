const { Component, Mixin } = Shopware

Component.override('sw-login', {
    inject: ['ZeobvGetNotifiedPluginVitalsAnalyserService'],

    mixins: [Mixin.getByName('notification')],

    methods: {
        loginSuccess() {
            this.$super('loginSuccess')

            this.ZeobvGetNotifiedPluginVitalsAnalyserService.checkVitals().then(
                (response) => {
                    if (response.valid === true) {
                        // All good
                    } else {
                        this.createNotificationError({
                            title: this.$tc(
                                'zeobv-get-notified.vitalsCheck.errorTitle'
                            ),
                            message: this.$tc(response.message),
                            autoClose: false
                        })
                    }
                }
            )
        }
    }
})
