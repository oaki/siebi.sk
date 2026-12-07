// The form works without this file: the server validates and says the same things.
// Here: report an error late (on leaving a field), clear it early (as soon as it is fixed),
// never lose the click on the button, and send only once.
const form = document.querySelector('[data-contact-form]');

// Take the reader to the answer. Only after load: jumping to #contact-form would take the focus away again.
const announce = (element) => {
    const focus = () => setTimeout(() => document.activeElement === document.body && element.focus());
    if (document.readyState === 'complete') focus();
    else window.addEventListener('load', focus, { once: true });
};

const success = document.querySelector('[data-form-success]');
if (success) announce(success);

if (form) {
    const summary = form.querySelector('[data-error-summary]');
    const title = form.querySelector('[data-summary-title]');
    const submit = form.querySelector('[type="submit"]');
    const label = submit.textContent;
    const fields = [...form.querySelectorAll('[aria-describedby]')];
    let attempted = false;

    const problem = (field) => {
        const value = field.value.trim();
        const { msgRequired, msgShort, msgLong, msgFormat, format } = field.dataset;
        if (value === '') return field.required ? msgRequired : '';
        if (field.minLength > 0 && value.length < field.minLength) return msgShort;
        if (field.maxLength > 0 && value.length > field.maxLength) return msgLong;
        if (format && !new RegExp(`^(?:${format})$`).test(value)) return msgFormat;
        return '';
    };

    const show = (field, message) => {
        const box = document.getElementById(`${field.id}-error`);
        box.querySelector('[data-error-text]').textContent = message;
        box.hidden = !message;
        if (message) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
        return message;
    };

    const validate = (field) => show(field, problem(field));

    const summarize = () => {
        const invalid = fields.filter((field) => field.getAttribute('aria-invalid'));
        title.textContent = title.dataset.fieldsTitle;
        summary.querySelector('ul').replaceChildren(
            ...invalid.map((field) => {
                const link = document.createElement('a');
                link.href = `#${field.id}`;
                link.className = 'underline';
                link.textContent = document.querySelector(`#${field.id}-error [data-error-text]`).textContent;
                const item = document.createElement('li');
                item.append(link);
                return item;
            }),
        );
        summary.hidden = invalid.length === 0;
    };

    summary.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!link) return;
        event.preventDefault();
        document.querySelector(link.hash).focus();
    });

    for (const field of fields) {
        field.addEventListener('input', () => {
            if (field.getAttribute('aria-invalid') && !validate(field)) summarize();
        });
        field.addEventListener('blur', () => {
            if (attempted || field.value !== '') validate(field);
        });
    }

    // An error appearing on blur would move the button away from under the pointer.
    submit.addEventListener('mousedown', (event) => event.preventDefault());

    form.addEventListener('submit', (event) => {
        attempted = true;
        const invalid = fields.filter((field) => validate(field));
        if (invalid.length) {
            event.preventDefault();
            summarize();
            summary.focus();
            return;
        }
        submit.disabled = true;
        submit.textContent = form.dataset.sending;
        form.setAttribute('aria-busy', 'true');
    });

    // Coming back with the Back button must not leave a dead button.
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = label;
        form.removeAttribute('aria-busy');
    });

    // Errors from the server: take the reader to them.
    if (!summary.hidden) announce(summary);
}
