(() => {
    const widget = document.querySelector('[data-assistant-widget]');
    if (!widget) return;

    const panel = widget.querySelector('[data-assistant-panel]');
    const toggles = document.querySelectorAll('[data-assistant-toggle]');
    const close = widget.querySelector('[data-assistant-close]');
    const form = widget.querySelector('[data-assistant-form]');
    const input = form.querySelector('textarea');
    const submit = form.querySelector('button[type="submit"]');
    const messages = widget.querySelector('[data-assistant-messages]');
    const status = widget.querySelector('[data-assistant-status]');
    const isInternalAssistant = widget.classList.contains('assistant-widget-internal');
    const history = [];

    if (isInternalAssistant) {
        const pageHeading = document.querySelector('#main-content .page-heading');
        if (pageHeading) {
            pageHeading.append(widget);
            widget.classList.add('assistant-widget-inline');
        }
    }

    const positionPanel = () => {
        if (!widget.classList.contains('assistant-widget-inline')) return;

        const trigger = widget.querySelector('[data-assistant-toggle]');
        const triggerBounds = trigger.getBoundingClientRect();
        const top = Math.min(triggerBounds.bottom + 10, Math.max(12, window.innerHeight - 320));

        widget.style.setProperty('--assistant-panel-top', `${Math.ceil(top)}px`);
        widget.style.setProperty('--assistant-panel-right', `${Math.max(12, Math.ceil(window.innerWidth - triggerBounds.right))}px`);
    };

    const setOpen = open => {
        if (open && isInternalAssistant) positionPanel();
        panel.hidden = !open;
        toggles.forEach(toggle => toggle.setAttribute('aria-expanded', String(open)));
        if (open) input.focus();
    };

    const addMessage = (text, kind) => {
        const message = document.createElement('p');
        message.className = `assistant-message assistant-message-${kind}`;
        message.textContent = text;
        messages.append(message);
        messages.scrollTop = messages.scrollHeight;
    };

    const addLinks = results => {
        if (!Array.isArray(results) || results.length === 0) return;
        const links = document.createElement('div');
        links.className = 'assistant-links';
        results.forEach(result => {
            if (!result || typeof result.label !== 'string') return;
            const suggestion = document.createElement('button');
            suggestion.type = 'button';
            suggestion.textContent = `Ask: ${result.label}`;
            suggestion.addEventListener('click', () => {
                input.value = result.label;
                form.requestSubmit();
            });
            links.append(suggestion);
        });
        if (links.childElementCount > 0) messages.append(links);
        messages.scrollTop = messages.scrollHeight;
    };

    toggles.forEach(toggle => {
        toggle.addEventListener('click', event => {
            event.preventDefault();
            setOpen(panel.hidden);
        });
    });
    close.addEventListener('click', () => setOpen(false));
    window.addEventListener('resize', positionPanel);

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const question = input.value.trim();
        if (!question) return;

        addMessage(question, 'user');
        input.value = '';
        submit.disabled = true;
        status.textContent = 'Thinking...';

        try {
            const response = await fetch(widget.dataset.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ question, history }),
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'The assistant could not answer right now.');
            }

            addMessage(data.answer, 'bot');
            history.push({ role: 'user', text: question }, { role: 'model', text: data.answer });
            if (history.length > 8) history.splice(0, history.length - 8);
            addLinks(data.results);
            status.textContent = '';
        } catch (error) {
            addMessage(error.message || 'The assistant could not answer right now.', 'bot');
            status.textContent = '';
        } finally {
            submit.disabled = false;
            input.focus();
        }
    });
})();
