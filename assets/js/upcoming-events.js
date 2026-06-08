(function () {
    var className = 'uce-events-container';

    function renderError(container, message) {
        var error = document.createElement('div');
        error.className = 'uce-error';
        error.textContent = message;

        container.innerHTML = '';
        container.appendChild(error);
    }

    function renderLoading(container) {
        container.innerHTML = '<div class="uce-loading"><span class="uce-spinner" aria-hidden="true"></span><span>Loading upcoming events&hellip;</span></div>';
    }

    function renderContent(container, html) {
        container.innerHTML = html;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var containers = document.querySelectorAll('.' + className);

        if (!containers.length) {
            return;
        }

        containers.forEach(function (container) {
            var payload = container.dataset.uceAttributes;
            if (!payload) {
                renderError(container, 'Invalid event payload.');
                return;
            }

            try {
                payload = JSON.parse(payload);
            } catch (e) {
                renderError(container, 'Unable to read event configuration.');
                return;
            }

            renderLoading(container);

            var requestBody = new URLSearchParams();
            requestBody.set('action', 'uce_render_events');
            requestBody.set('nonce', uceSettings.nonce);
            requestBody.set('count', payload.count);
            requestBody.set('days_ahead', payload.days_ahead);
            requestBody.set('show_description', payload.show_description ? 'true' : 'false');
            requestBody.set('google_calendar_id', payload.google_calendar_id);

            fetch(uceSettings.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: requestBody.toString()
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (data.success && data.data.html) {
                        renderContent(container, data.data.html);
                    } else {
                        renderError(container, data.data && data.data.message ? data.data.message : 'Unable to load events.');
                    }
                })
                .catch(function () {
                    renderError(container, 'A network error prevented loading calendar events.');
                });
        });
    });
})();
