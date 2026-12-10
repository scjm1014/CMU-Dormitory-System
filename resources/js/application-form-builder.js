const form = document.getElementById('application-form-builder');

if (form) {
    const sections = form.querySelector('[data-sections]');
    const sectionTemplate = document.getElementById('application-section-template');
    const questionTemplate = document.getElementById('application-question-template');
    const definition = form.elements.definition;
    const choiceTypes = ['select', 'radio', 'checkboxes'];

    function updateQuestionType(row) {
        row.querySelector('[data-options-label]').hidden = !choiceTypes.includes(row.querySelector('[data-question-type]').value);
    }

    function addQuestion(section, question = {}) {
        const row = questionTemplate.content.firstElementChild.cloneNode(true);
        row.dataset.questionId = question.id || Array.from(crypto.getRandomValues(new Uint8Array(16)), (value) => value.toString(16).padStart(2, "0")).join("");
        row.querySelector('[data-question-label]').value = question.label || '';
        row.querySelector('[data-question-type]').value = question.type || 'text';
        row.querySelector('[data-question-enabled]').checked = question.enabled ?? true;
        row.querySelector('[data-question-required]').checked = question.required ?? false;
        row.querySelector('[data-question-options]').value = (question.options || []).join('\n');
        updateQuestionType(row);
        section.querySelector('[data-questions]').append(row);
        updateDestinations();
    }

    function addSection(data = {}) {
        const section = sectionTemplate.content.firstElementChild.cloneNode(true);
        section.querySelector('[data-section-title]').value = data.title || '';
        sections.append(section);
        for (const question of data.questions || []) {
            addQuestion(section, question);
        }
        updateDestinations();
    }

    function updateDestinations() {
        const rows = [...sections.children];
        rows.forEach((section, currentIndex) => {
            for (const select of section.querySelectorAll('[data-move-question]')) {
                select.replaceChildren(new Option('Move to section…', ''));
                rows.forEach((destination, index) => {
                    if (index !== currentIndex) {
                        const title = destination.querySelector('[data-section-title]').value.trim();
                        select.add(new Option(title || 'Section ' + (index + 1), String(index)));
                    }
                });
            }
        });
    }

    function move(row, direction) {
        const sibling = direction === 'up' ? row.previousElementSibling : row.nextElementSibling;
        if (sibling) {
            sibling[direction === 'up' ? 'before' : 'after'](row);
        }
        updateDestinations();
    }

    let initialSections;
    try {
        initialSections = JSON.parse(definition.value);
    } catch {
        initialSections = [];
    }
    if (Array.isArray(initialSections)) {
        initialSections.forEach(addSection);
    }

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }
        const question = button.closest('[data-question-id]');
        const section = question?.parentElement.closest('fieldset') || button.closest('fieldset');
        switch (button.dataset.action) {
            case 'add-section': addSection(); break;
            case 'add-question': addQuestion(section); break;
            case 'remove-section': section.remove(); updateDestinations(); break;
            case 'remove-question': question.remove(); break;
            case 'section-up': move(section, 'up'); break;
            case 'section-down': move(section, 'down'); break;
            case 'question-up': move(question, 'up'); break;
            case 'question-down': move(question, 'down'); break;
        }
    });

    form.addEventListener('change', (event) => {
        const input = event.target;
        if (input.matches('[data-question-type]')) {
            updateQuestionType(input.closest('[data-question-id]'));
        }
        if (input.matches('[data-section-title]')) {
            updateDestinations();
        }
        if (input.matches('[data-move-question]') && input.value !== '') {
            sections.children[Number(input.value)].querySelector('[data-questions]').append(input.closest('[data-question-id]'));
            updateDestinations();
        }
    });

    form.addEventListener('submit', () => {
        definition.value = JSON.stringify([...sections.children].map((section) => ({
            title: section.querySelector('[data-section-title]').value.trim(),
            questions: [...section.querySelector('[data-questions]').children].map((row) => ({
                id: row.dataset.questionId,
                label: row.querySelector('[data-question-label]').value.trim(),
                type: row.querySelector('[data-question-type]').value,
                enabled: row.querySelector('[data-question-enabled]').checked,
                required: row.querySelector('[data-question-required]').checked,
                options: row.querySelector('[data-question-options]').value.split(/\r?\n/).map((value) => value.trim()).filter(Boolean),
            })),
        })));
    });
}
