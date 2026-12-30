import Plugin from 'src/plugin-system/plugin.class';
import HttpClient from 'src/service/http-client.service';

export default class PreLaunchFormPlugin extends Plugin {
    static options = {
        snippets: {
            successMessage: '',
            invalidEmailMessage: '',
            failedMessage: '',
        },
    };

    init() {
        this._client = new HttpClient();
        this._emailForm = this.el.querySelector('#prelaunch-email-form');
        this._successMessage = this.el.dataset.successMessage;
        this.el.addEventListener('submit', this._onSubmit.bind(this), true);
    }

    _onSubmit(event) {
        event.preventDefault();
        event.stopPropagation();

        const formData = new FormData(this.el);
        const url = this.el.dataset.action;

        this._client.post(url, formData, (response) => {
            const data = JSON.parse(response);
            
            if (data.success) {
                if (this._emailForm) this._emailForm.classList.add('d-none');
                this._showMessage('alert-success', this._successMessage);
            } else {
                this._showMessage('alert-danger', data.message || 'An error occurred');
            }
        });
    }

    _showMessage(type, message) {
        const container = this.el.querySelector('#prelaunch-message-container');
        if (!container) return;
        
        const content = container.querySelector('.alert-content');
        if (!content) return;
        
        container.classList.remove('d-none', 'alert-success', 'alert-danger');
        container.classList.add(type, 'alert-has-icon');
        content.textContent = message;
    }
}
