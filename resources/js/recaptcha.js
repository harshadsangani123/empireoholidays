const LOAD_TIMEOUT = 20000;

let apiPromise = null;

/**
 * Load the Google reCAPTCHA v2 API once per page load, in explicit mode.
 * After a failure the next call tries again.
 */
export function loadRecaptcha() {
    if (!apiPromise) {
        apiPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');

            const fail = () => {
                clearTimeout(timer);
                script.remove();
                apiPromise = null;
                reject(new Error('reCAPTCHA could not be loaded'));
            };

            // api.js loads a second script, so onerror alone does not catch every failure.
            const timer = setTimeout(fail, LOAD_TIMEOUT);

            window.onRecaptchaApiReady = () => {
                clearTimeout(timer);
                resolve(window.grecaptcha);
            };

            script.src = 'https://www.google.com/recaptcha/api.js?onload=onRecaptchaApiReady&render=explicit';
            script.async = true;
            script.onerror = fail;
            document.head.appendChild(script);
        });
    }

    return apiPromise;
}
