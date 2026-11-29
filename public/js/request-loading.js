(function () {
    var loader = document.getElementById('twRequestLoader');

    if (!loader) {
        return;
    }

    var activeRequests = 0;
    var formSubmitting = false;
    var title = loader.querySelector('.tw-title');
    var subtitle = loader.querySelector('.tw-sub');
    var status = loader.querySelector('.tw-status-text');

    var setLoaderCopy = function (form) {
        title.textContent = form && form.dataset.loadingTitle
            ? form.dataset.loadingTitle
            : 'Getting your study space ready.';
        subtitle.textContent = form && form.dataset.loadingSubtitle
            ? form.dataset.loadingSubtitle
            : 'A fresh start for your tasks, classes, and little wins.';
        status.textContent = form && form.dataset.loadingStatus
            ? form.dataset.loadingStatus
            : 'Loading your workspace';
    };

    var showLoader = function () {
        loader.hidden = false;
        loader.setAttribute('aria-hidden', 'false');
        document.documentElement.setAttribute('aria-busy', 'true');
    };

    var hideLoader = function () {
        if (activeRequests || formSubmitting) {
            return;
        }

        loader.hidden = true;
        loader.setAttribute('aria-hidden', 'true');
        document.documentElement.removeAttribute('aria-busy');
    };

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) {
            return;
        }

        if (event.target.target && event.target.target !== '_self') {
            return;
        }

        setLoaderCopy(event.target);
        formSubmitting = true;
        showLoader();
    });

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        var link = event.target.closest('a[data-request-loading]');

        if (
            !link ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            link.target === '_blank'
        ) {
            return;
        }

        setLoaderCopy(null);
        showLoader();
    });

    if (window.fetch) {
        var originalFetch = window.fetch;

        window.fetch = function () {
            activeRequests += 1;
            setLoaderCopy(null);
            showLoader();

            return originalFetch.apply(this, arguments).finally(function () {
                activeRequests -= 1;
                hideLoader();
            });
        };
    }

    window.addEventListener('pageshow', function () {
        formSubmitting = false;
        setLoaderCopy(null);
        hideLoader();
    });
})();
