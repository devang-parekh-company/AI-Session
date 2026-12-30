const { Application } = Shopware
const ApiService = Shopware.Classes.ApiService

/**
 * @class
 * @extends ApiService
 */
class ZeobvGetNotifiedPluginVitalsAnalyserService extends ApiService {
    constructor(
        httpClient,
        loginService,
        apiEndpoint = 'zeobv-get-notified/plugin-vitals'
    ) {
        super(httpClient, loginService, apiEndpoint)
        this.name = 'ZeobvGetNotifiedPluginVitalsAnalyserService'
    }

    /**
     * @returns {Promise<T>}
     */
    checkVitals() {
        const headers = {
            ...this.getBasicHeaders(),
            'sw-language-id': Shopware.Context.api.languageId
        }

        return this.httpClient
            .post(`/_action/${this.getApiBasePath()}/check`, '', { headers })
            .then((response) => {
                return ApiService.handleResponse(response)
            })
    }
}

Application.addServiceProvider(
    'ZeobvGetNotifiedPluginVitalsAnalyserService',
    (container) => {
        const initContainer = Application.getContainer('init')

        return new ZeobvGetNotifiedPluginVitalsAnalyserService(
            initContainer.httpClient,
            container.loginService
        )
    }
)
