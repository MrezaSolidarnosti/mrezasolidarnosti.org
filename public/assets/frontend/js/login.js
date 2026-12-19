import Translator from "./Translator/Translator.js";

document.addEventListener('DOMContentLoaded', (e) => {
    const forms = document.querySelectorAll('.loginActionContainer');
    if(forms) {
        forms.forEach((form) => {
            const messagesContainer = form.querySelector('.messagesContainer');
            const emailInput = form.querySelector('input[name="email"]');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                let valid = true;
                messagesContainer.innerHTML = '';
                if(emailInput.value.trim() === '') {
                    messagesContainer.appendChild(getMessageElement(Translator.translate('Email is required.'), 'error'));
                    valid = false;
                } else if(!validateEmail(emailInput.value)) {
                    messagesContainer.appendChild(getMessageElement(Translator.translate('Email is not valid.'), 'error'));
                    valid = false;
                }
                if(!valid) {
                    return;
                }
                try {
                    const body = new FormData(form);
                    // Passed on to the emailed login link. baric: tick the donor's "affected
                    // by Barič" box. donate: land on the donate page after login.
                    const params = new URLSearchParams(window.location.search);
                    ['baric', 'donate'].forEach((intent) => {
                        if (params.get(intent) === '1') {
                            body.append(intent, '1');
                        }
                    });
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body
                    });
                    const resData = await res.json();
                    if(!resData.success) {
                        if(resData.data?.errors?.length) {
                            resData.data.errors.forEach((error) => {
                                if (Array.isArray(error)) {
                                    error.forEach((errorEntry) => {
                                        messagesContainer.appendChild(getMessageElement(errorEntry, 'error'));
                                    });
                                } else {
                                    messagesContainer.appendChild(getMessageElement(error, 'error'));
                                }
                            });
                        }
                    } else {
                        if (resData.data.redirect) {
                            window.location.href = resData.data.redirect;
                        }
                    }
                } catch (e) {
                    // Reached when the response is not JSON - a server error page, which
                    // the app currently sends with status 200 - or the network failed.
                    // Without a message the button just looks dead.
                    console.error(e);
                    messagesContainer.innerHTML = '';
                    messagesContainer.appendChild(getMessageElement(
                        Translator.translate('Something went wrong, please try again later.'), 'error'
                    ));
                }
            });
        });
    }

    function getMessageElement(message, type) {
        const messageElement = document.createElement('span');
        messageElement.textContent = message;
        messageElement.classList.add(type);
        return messageElement;
    }

    function validateEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
});