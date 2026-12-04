document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('oidc-status');
    if (!container) {
        return;
    }

    // Mode 1: Simple redirect (used by oidcStart.php)
    var redirectUrl = container.getAttribute('data-redirect-url');
    if (redirectUrl) {
        window.location.replace(redirectUrl);
        return;
    }

    // Mode 2: Background AJAX login (used by redirect.php)
    var ajaxUrl = container.getAttribute('data-ajax-url');
    r = "";
    if (ajaxUrl) {
        fetch(ajaxUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || data.error) {
                    throw new Error(data.error + '!!!' || 'Authentication failed.', data.file, data.line);
                }
                return data;
            });
        })
        .then(function (data) {
            container.textContent = 'Login done.';
            window.location.replace(data.redirect);
        })
        .catch(function (err) {
            container.textContent = r +'Sign-in error: '+ err.message +
              (err.fileName ? ' ('+ err.fileName +': '+ err.lineNumber +')' : '');
        });
    }
});

