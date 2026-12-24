import Translator from "./Translator/Translator.js";

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formProfileData');
    const messagesContainer = form.querySelector('.messagesContainer');
    const firstNameInput = form.querySelector('input[name="firstName"]');
    const lastNameInput = form.querySelector('input[name="lastName"]');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        let valid = true;
        messagesContainer.innerHTML = '';
        if(firstNameInput.value.trim() === '') {
            messagesContainer.appendChild(getMessageElement(Translator.translate('Name is required.'), 'error'));
            valid = false;
        }
        if(lastNameInput.value.trim() === '') {
            messagesContainer.appendChild(getMessageElement(Translator.translate('Surname is required.'), 'error'));
            valid = false;
        }
        if(!valid) {
            return;
        }
        let resData = null;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form)
            });
            resData = await res.json();
            if (!resData.success) {
                if (resData.data.errors.length) {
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
                messagesContainer.appendChild(getMessageElement(Translator.translate('Data has been changed successfully.'), 'success'));
            }
        } catch (e) {

        } finally {
            if (resData?.data?.token) {
                replaceCsrf(form, resData?.data?.token);
            }
        }
    });


    // --- Barič support application -------------------------------------------------
    // The card lives outside the profile form and posts its own endpoint, so applying does
    // not also save whatever is currently typed in the name fields. The page is reloaded on
    // success so the card's next state is rendered server-side, from one source of truth.
    const baricCard = document.getElementById('baricApply');
    if (baricCard) {
        const baricDialog = document.getElementById('baricApplyDialog');
        const openButton = document.getElementById('baricApplyOpen');

        if (openButton && baricDialog) {
            openButton.addEventListener('click', () => {
                baricDialog.showModal();
                document.body.classList.add('freeze');
            });
            baricDialog.querySelector('.baricApplyCancel')?.addEventListener('click', () => baricDialog.close());
            baricDialog.addEventListener('click', (e) => {
                if (e.target === baricDialog) {
                    baricDialog.close();
                }
            });
            // Covers Escape, which closes a dialog without going through the button.
            baricDialog.addEventListener('close', () => document.body.classList.remove('freeze'));
        }

        document.querySelectorAll('.baricApplyConfirm, .baricApplyWithdraw').forEach((button) => {
            button.addEventListener('click', async () => {
                button.disabled = true;
                const body = new FormData();
                body.append('affectedByBarich', button.dataset.value);
                // The form's token is the one the session currently holds.
                const csrf = form.querySelector('input[name^="_csrf"]');
                if (csrf) {
                    body.append(csrf.name, csrf.value);
                }

                try {
                    const res = await fetch('/donor/baricApplication', { method: 'POST', body });
                    const resData = await res.json();
                    if (resData?.data?.token) {
                        replaceCsrf(form, resData.data.token);
                    }
                    if (resData.success) {
                        window.location.reload();
                        return;
                    }
                } catch (e) {
                    // fall through to re-enabling the button
                }
                button.disabled = false;
            });
        });
    }

    // --- Newsletter checkbox --------------------------------------------------------
    const newsletterCard = document.getElementById('newsletterSettings');
    if (newsletterCard) {
        const checkbox = document.getElementById('newsletterSubscribed');
        const error = newsletterCard.querySelector('.profileActionError');

        checkbox.addEventListener('change', async () => {
            const wanted = checkbox.checked;
            checkbox.disabled = true;
            error.hidden = true;
            const saved = await post('/donor/newsletter', { subscribed: wanted ? '1' : '0' });
            if (!saved) {
                checkbox.checked = !wanted;
                error.hidden = false;
            }
            const current = checkbox.checked ? '1' : '0';
            newsletterCard.querySelectorAll('[data-subscribed]').forEach((status) => {
                status.hidden = status.dataset.subscribed !== current;
            });
            checkbox.disabled = false;
        });
    }

    // --- Profile deletion -----------------------------------------------------------
    const deleteDialog = document.getElementById('deleteProfileDialog');
    if (deleteDialog) {
        const confirmButton = document.getElementById('deleteProfileConfirm');
        const error = deleteDialog.querySelector('.profileActionError');

        document.getElementById('deleteProfileOpen').addEventListener('click', () => {
            error.hidden = true;
            deleteDialog.showModal();
            document.body.classList.add('freeze');
        });
        document.getElementById('deleteProfileCancel').addEventListener('click', () => deleteDialog.close());
        deleteDialog.addEventListener('click', (e) => {
            if (e.target === deleteDialog) {
                deleteDialog.close();
            }
        });
        deleteDialog.addEventListener('close', () => document.body.classList.remove('freeze'));

        confirmButton.addEventListener('click', async () => {
            confirmButton.disabled = true;
            error.hidden = true;
            if (await post('/donor/deleteProfile')) {
                window.location.href = '/';
                return;
            }
            error.hidden = false;
            confirmButton.disabled = false;
        });
    }

    /** POSTs with the page's CSRF token, keeps the token current, and answers whether it worked. */
    async function post(url, fields = {}) {
        const body = new FormData();
        Object.entries(fields).forEach(([name, value]) => body.append(name, value));
        const csrf = form.querySelector('input[name^="_csrf"]');
        body.append(csrf.name, csrf.value);
        try {
            const res = await fetch(url, { method: 'POST', body });
            const resData = await res.json();
            if (resData?.data?.token) {
                replaceCsrf(form, resData.data.token);
            }
            return resData.success === true;
        } catch (e) {
            return false;
        }
    }

    function getMessageElement(message, type) {
        const messageElement = document.createElement('span');
        messageElement.textContent = message;
        messageElement.classList.add(type);
        return messageElement;
    }

    function replaceCsrf(form, val) {
        form.querySelector('input[name^="_csrf"]').value = val;
    }

});