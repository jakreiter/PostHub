import { Controller } from '@hotwired/stimulus';
import organizationSelectAjaxize from '../js/organizationSelectAjaxize';
import makeUniqueFormFieldIds from '../js/makeUnikeFormFieldIds';

export default class extends Controller {
    static targets = ['rows', 'template'];

    connect() {
        this.nextId = 0;
        this.addRows(10, false);
        this.element.addEventListener('submit', event => {
            event.preventDefault();
            this.save(event.target);
        });
    }

    addOne() { this.addRows(1, true); }
    addFive() { this.addRows(5, true); }

    addRows(count, focus) {
        let first;
        for (let i = 0; i < count; i++) {
            const row = document.createElement('div');
            row.className = 'multi-row';
            row.id = 'ifp' + this.nextId;
            row.innerHTML = makeUniqueFormFieldIds(this.templateTarget.innerHTML, this.nextId);
            this.rowsTarget.appendChild(row);
            organizationSelectAjaxize(this.nextId++);
            if (!first) first = row;
        }
        if (focus) first.querySelector('.ltr_title').focus();
    }

    async submitAll() {
        if (this.sending) return;
        this.sending = true;
        for (const form of this.rowsTarget.querySelectorAll('form')) {
            if (!form.querySelector('.ltr_title').value && !form.querySelector('.ltr_organization').value && !form.querySelector('input[type=file]').value && !form.querySelector('[name="letter[barcodeNumber]"]')?.value) continue;
            if (await this.save(form) === 'session') break;
        }
        this.sending = false;
    }

    async save(form) {
        if (form.dataset.sending) return;
        const title = form.querySelector('.ltr_title');
        const organization = form.querySelector('.ltr_organization');
        title.classList.toggle('is-invalid', !title.value.trim());
        organization.classList.toggle('is-invalid', !organization.value);
        if (!title.value.trim() || !organization.value) return;
        const message = form.querySelector('.multi-message');
        const data = new FormData(form);
        form.dataset.sending = '1';
        form.querySelector('fieldset').disabled = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const html = await response.text();
            if (response.redirected || html.includes('form-signin')) {
                message.textContent = this.element.dataset.session;
                const link = document.createElement('a');
                link.href = '/login';
                link.target = '_blank';
                link.textContent = ' ' + this.element.dataset.login;
                message.appendChild(link);
                return 'session';
            }
            if (!response.ok || !html.includes('data-letter-saved')) {
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const errors = Array.from(parsed.querySelectorAll('.invalid-feedback, .form-error-message, li')).map(item => item.textContent.trim()).filter(Boolean);
                message.textContent = errors.join(' ') || this.element.dataset.error;
                return;
            }
            form.closest('.multi-row').innerHTML = html;
        } catch (error) {
            message.textContent = this.element.dataset.error;
        } finally {
            delete form.dataset.sending;
            form.querySelector('fieldset').disabled = false;
        }
    }
}
