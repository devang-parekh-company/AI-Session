import Plugin from 'src/plugin-system/plugin.class'
import StoreApiClient from '../service/store-api-client.service'

export default class ZeobvStockNotificationForm extends Plugin {
    static options = {
        snippets: {
            successMessage: '',
            updateSuccessMessage: '',
            failedMessage: '',
            exceptionMessage: '',
            salesChannelDomainsExceptionMessage: '',
            invalidEmailMessage: '',
            notificationConfirmationMessageTime: '',

        },
        subscribeData: {
            productId: '',
            checkProductSubscribedUrl: ''
        }
    }

    init() {
        this.client = new StoreApiClient()
        this.isSubmitting = false
        this.formSubmittedByCaptcha = false

        this._initGoogleRecaptcha()

        this._registerEvents()
    }

    _initGoogleRecaptcha() {
        const recaptchaV3Instance = this.el.querySelector('[data-google-re-captcha-v3="true"]')

        if (recaptchaV3Instance) {
            this.recaptchaV3PluginInstances = window.PluginManager.getPluginInstancesFromElement(recaptchaV3Instance)
        }

        if (this.recaptchaV3PluginInstances) {
            this.recaptchaV3PluginInstances.forEach((plugin) => {
                if (typeof plugin.grecaptcha === 'object') {
                    this.grecaptcha = plugin.grecaptcha
                    this.grecaptchaSiteKey = plugin.options.siteKey
                    this.grecaptchaInputSelector = plugin.options.grecaptchaInputSelector
                }
            })
        }

        const recaptchaV2Instance = this.el.querySelector('[data-google-re-captcha-v2="true"]')

        if (recaptchaV2Instance && JSON.parse(recaptchaV2Instance.dataset.googleReCaptchaV2Options).invisible) {
            this._showFeedback(
                false,
                'Invisible Recaptcha V2 is not supported, please use Recaptcha V2 or update to Recaptcha V3',
                10000
            )
        }
    }

    _registerEvents() {
        this._onSubmitHandler = this._onSubmit.bind(this);
        this.el.addEventListener('submit', this._onSubmitHandler);
    }

    sendAjaxFormSubmit() {
        this.url = this.el.dataset.action;
        this._subscribe();
    }

    _onSubmit(event) {
        if (event.target !== this.el) return;

        if (this.formSubmittedByCaptcha) {
            return;
        }

        event.preventDefault();
        this.url = this.el.dataset.action;
        this.email = new FormData(this.el).get('email');

        if (window.currentCustomerEmail) {
            this.email = window.currentCustomerEmail;
        }

        if (!this._validateEmailDomain(this.email)) {
            this._showFeedback(false, this.options.snippets.invalidEmailMessage || 'Invalid email address');
            return;
        }

        if (this.isSubmitting) return;

        if (this.grecaptcha) {
            return;
        }

        this._subscribe();
    }

    _subscribe(additionalFormData = {}) {
        const snippets = this.options.snippets

        const data = new FormData(this.el)

        if (window.currentCustomerEmail) {
            data.set('email', window.currentCustomerEmail)
        }

        this.$emitter.publish('beforeSubmit', {
            url: this.url,
            data: data,
            plugin: this
        })

        // Handle ShopguardCaptcha compatibility
        const shopguardCaptcha = this.el.querySelector('.esmx--shop-guard-captcha');
        if (shopguardCaptcha && navigator.userActivation?.isActive) {
            const captchaValue = shopguardCaptcha.querySelector('.captcha')?.value;
            const timeValue = shopguardCaptcha.querySelector('.time')?.value;
            const email = data.get('email') || window.currentCustomerEmail;

            if (captchaValue && timeValue) {
                data.set('esmx-dh-captcha', captchaValue);
                data.set('esmx-dh-captcha_time', timeValue);
                data.set('esmx-dh-captcha_verify', '');
                data.set('esmx-dh-captcha_verify_name', email + '_verify');
            }
        }

        Object.entries(additionalFormData).forEach(([key, value]) => {
            data.set(key, value);
        });

        this.isSubmitting = true

        this.client
            .post(this.url, data)
            .then((response) => {
                let message

                if (response.success) {
                    // Check if double opt-in is enabled and use appropriate message
                    if (response.doubleOptInEnabled) {
                        message = response.action === 'subscription_updated'
                            ? snippets.doubleOptInUpdateSuccessMessage || snippets.updateSuccessMessage
                            : snippets.doubleOptInSuccessMessage || snippets.successMessage
                    } else {
                        message = response.action === 'subscription_updated'
                            ? snippets.updateSuccessMessage
                            : snippets.successMessage
                    }
                } else {
                    message = this._extractErrorMessage(response)
                }

                var emailInput = document.getElementById('backInStockEmail' + this.options.subscribeData.productId);

                if (emailInput) {
                    emailInput.value = '';
                }
                this._showFeedback(response.success, message)
            })
            .catch((error) => {
                if (error.status >= 500) {
                    this._showFeedback(false, snippets.exceptionMessage)
                    return
                } else if (error.status >= 400) {
                    this._showFeedback(false, snippets.failedMessage)
                    return
                }
            })
            .finally(() => {
                this.isSubmitting = false
            })
    }

    _extractErrorMessage(response) {
        if (response && response.error) {
            if (response.error === 'invalidEmailMessage') {
                return this.options.snippets.invalidEmailMessage
            }
            if (response.error === 'salesChannelDomainsExceptionMessage') {
                return this.options.snippets.salesChannelDomainsExceptionMessage
            }

            return response.error
        }

        if (Array.isArray(response) && response[0] && response[0].alert) {
            const tempEl = document.createElement('div')
            tempEl.innerHTML = response[0].alert
            return tempEl.querySelector('.alert-content')?.innerHTML || this.options.snippets.failedMessage
        }

        return this.options.snippets.failedMessage
    }

    _showFeedback(success, message, timeout = this.options.snippets.notificationConfirmationMessageTime) {
        const messageContainer = this.el.querySelector('#message-container')
        const messageElement = messageContainer.querySelector('#message-label')

        messageElement.innerHTML = message
        if (success) {
            messageContainer.classList.remove('alert-danger')
            messageContainer.classList.add('alert-success')
        } else {
            messageContainer.classList.remove('alert-success')
            messageContainer.classList.add('alert-danger')
        }
        messageContainer.classList.replace('d-none', 'd-flex')
        messageContainer.classList.add('alert-has-icon')

        setTimeout(() => {
            messageContainer.classList.replace('d-flex', 'd-none')
            messageContainer.classList.remove('alert-has-icon')
        }, timeout)
    }

    _validateEmailDomain(email) {
        const allowedDomainsString = window.allowedEmailDomains;
        if (typeof allowedDomainsString === 'undefined' || allowedDomainsString === null || allowedDomainsString === 'null' || allowedDomainsString === '') {
            return true;
        }
        const allowedDomains = allowedDomainsString.split(',').map(t => t.trim().toLowerCase());
        if (!email || typeof email !== 'string') {
            return false;
        }

        const emailParts = email.split('@');
        if (emailParts.length !== 2) {
            return false;
        }

        const domainParts = emailParts[1].split('.');
        if (domainParts.length < 2) {
            return false;
        }

        const tld = domainParts.pop().toLowerCase();

        return allowedDomains.includes(tld);
    }

    subscribedProduct(additionalFormData = {}) {

        const productIds = JSON.stringify({"productId": this.options.subscribeData.productId});

        // Extracting productId value from the JSON string
        const parsedProductId = JSON.parse(productIds);
        const productId = parsedProductId.productId;

        // Creating an array with the key-value pair
        const productIdData = [{productId: productId}];
        this.client
            .post(
                this.options.subscribeData.checkProductSubscribedUrl, productIdData)
            .then((response) => {
                if (response.success) {
                    this._showSubscribedProductMessage();
                }
            })
            .catch((error) => {

            })
    }

    _showSubscribedProductMessage() {
        const messageContainer = this.el.querySelector('#message-container-'+this.options.subscribeData.productId)
        messageContainer.classList.remove('alert-danger')
        messageContainer.classList.add('alert-success')
        messageContainer.classList.replace('d-none', 'd-flex')
        setTimeout(() => {
            messageContainer.classList.replace('d-flex', 'd-none')
        }, 4000)
    }
}
