const form = document.querySelector('[data-applicant-form]');

if (form) {
    const steps = [...form.querySelectorAll('[data-application-step]')];
    const links = [...document.querySelectorAll('[data-application-link]')];
    const review = form.querySelector('[data-application-review]');
    let current = steps[0];

    function fillReview() {
        for (const table of review.querySelectorAll('[data-review-for]')) {
            const selectedSteps = table.dataset.reviewFor.split(' ');
            const fields = steps.filter(step => selectedSteps.includes(step.id))
                .flatMap(step => [...step.querySelectorAll('input[name], select[name], textarea[name]')]);
            const rows = [];

            for (const field of fields) {
                if (['checkbox', 'radio'].includes(field.type) && !field.checked) continue;
                const label = field.labels[0]?.cloneNode(true);
                label?.querySelectorAll('input, select, textarea').forEach(control => control.remove());
                const labelText = label?.textContent.trim().replace(/\s+/g, ' ');
                const value = field.type === 'file' ? field.files[0]?.name
                    : field.tagName === 'SELECT' ? (field.value && field.selectedOptions[0]?.textContent.trim())
                    : ['radio', 'checkbox'].includes(field.type) ? labelText : field.value;
                const caption = ['radio', 'checkbox'].includes(field.type)
                    ? field.closest('fieldset')?.querySelector('legend')?.textContent.trim()
                    : field.dataset.reviewLabel || labelText;

                if (!caption || !value) continue;
                const row = document.createElement('tr');
                row.insertCell().textContent = caption;
                row.insertCell().textContent = value;
                rows.push(row);
            }

            const body = table.querySelector('tbody');
            body.replaceChildren(...rows);
            if (!rows.length) {
                const cell = body.insertRow().insertCell();
                cell.colSpan = 2;
                cell.textContent = 'No information entered.';
            }
        }
    }

    function openStep(step, focus = true) {
        current = step;
        if (step.id === 'review-submit') fillReview();
        for (const panel of steps) panel.hidden = panel !== step;
        for (const link of links) {
            const active = link.hash === '#' + step.id;
            link.classList.toggle('current', active);
            if (active) link.setAttribute('aria-current', 'step');
            else link.removeAttribute('aria-current');
        }
        if (focus) {
            history.replaceState(null, '', '#' + step.id);
            step.querySelector('h1').focus();
        }
    }

    function visit(step) {
        if (steps.indexOf(step) > steps.indexOf(current)) {
            const invalid = steps.slice(0, steps.indexOf(step))
                .flatMap(panel => [...panel.querySelectorAll('input, select, textarea')])
                .find(field => field.willValidate && !field.validity.valid);
            if (invalid) {
                openStep(invalid.closest('[data-application-step]'));
                invalid.reportValidity();
                return;
            }
        }
        openStep(step);
    }

    for (const link of links) {
        link.addEventListener('click', event => {
            const step = steps.find(panel => '#' + panel.id === link.hash);
            if (!step) return;
            event.preventDefault();
            visit(step);
        });
    }

    form.addEventListener('invalid', event => {
        const step = event.target.closest('[data-application-step]');
        if (step?.hidden) {
            event.preventDefault();
            if (!form.querySelector('[aria-invalid="true"]')) {
                event.target.setAttribute('aria-invalid', 'true');
                requestAnimationFrame(() => {
                    openStep(step);
                    event.target.removeAttribute('aria-invalid');
                    event.target.reportValidity();
                });
            }
        }
    }, true);

    review.hidden = false;
    for (const control of form.querySelectorAll('[data-application-controls]')) control.hidden = false;
    openStep(steps[0], false);
    const linkStep = steps.find(panel => '#' + panel.id === location.hash);
    if (linkStep && linkStep !== steps[0]) visit(linkStep);
}
