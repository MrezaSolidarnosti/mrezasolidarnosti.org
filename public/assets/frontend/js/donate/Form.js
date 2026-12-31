import Translator from "../Translator/Translator.js";

const RSD = '1';
const EUR = '2';
const BANK_TRANSFER = '1';
const CURRENCY_NAMES = {[RSD]: 'RSD', [EUR]: 'EUR'};
const PRESETS = {
    [RSD]: [500, 1000, 2000, 3000, 5000],
    [EUR]: [10, 20, 30, 50, 100],
};

export default class Form {

    #setupComplete = false;
    #form;
    eventEmitter;
    #logoElement;
    #titleElement;
    #backToProfileButton;
    #closeFormButton;
    #modeInputs;
    #modeInfo;
    #submitButton;
    #amountInput;
    #currencyInputs;
    #methodInputs;
    #minimumElement;
    #presetsContainer;
    #projectInput;
    #messagesContainer;
    // A second click while the first is on its way would save, or create, everything twice.
    #submitting = false;
    #currentMode = 'monthly';
    #currentCurrency = RSD;
    // A donor with a saved pledge may submit the monthly form empty: that withdraws it.
    #hasSavedPledge = false;
    // Each mode keeps its own values, so switching never carries the monthly pledge into a
    // one-time donation — and switching back restores what was there. Amounts are kept per
    // currency too: 5.000 RSD must not become 5.000 EUR because the switch was pressed.
    #valuesByMode;

    constructor({form, eventEmitter}) {
        this.#form = form;
        this.eventEmitter = eventEmitter;
    }

    init() {
        if(this.#setupComplete) {
            return;
        }
        this.#setElements();
        this.#listenToEvents();
        this.#addListeners();
        this.#setupComplete = true;
    }

    #setElements() {
        this.#logoElement = this.#form.querySelector('#donationFormLogo');
        this.#titleElement = this.#form.querySelector('h2');
        this.#backToProfileButton = this.#form.querySelector('#backToProfile');
        this.#closeFormButton = this.#form.querySelector('#closeForm');
        this.#modeInputs = Array.from(this.#form.querySelectorAll('#donationModes input'));
        this.#modeInfo = this.#form.querySelector('#donationModeInfo');
        this.#submitButton = this.#form.querySelector('#donationFormActions button[type="submit"]');
        this.#amountInput = this.#form.querySelector('#donationAmount');
        this.#currencyInputs = Array.from(this.#form.querySelectorAll('#donationCurrencies input'));
        this.#methodInputs = Array.from(this.#form.querySelectorAll('#donationMethods input'));
        this.#minimumElement = this.#form.querySelector('#donationMinimum');
        this.#presetsContainer = this.#form.querySelector('#amountPresets');
        this.#projectInput = document.getElementById('projectInput');
        this.#messagesContainer = document.querySelector('.messagesContainer');
    }

    #listenToEvents() {
        this.eventEmitter.on('showForm', (project) => {
            window.scrollTo({
                top: 0,
                left: 0,
            });
            this.#form.className = '';
            this.#form.classList.add('active');
            this.#form.classList.add(project.id);
            this.#logoElement.innerHTML = project.logo;
            this.#titleElement.textContent = project.thankYouTitle;
            this.#projectInput.value = project.projectId;
            // Every open starts clean on the monthly mode; prefillForm (if the donor has a
            // pledge for this project) arrives right after and fills it in.
            this.#hasSavedPledge = false;
            this.#valuesByMode = {monthly: this.#emptyValues(), onetime: this.#emptyValues()};
            this.#applyMode('monthly');
        });
        this.eventEmitter.on('prefillForm', (data) => {
            this.#prefill(data);
        });
    }

    #emptyValues() {
        return {currency: RSD, amounts: {[RSD]: '', [EUR]: ''}, methods: []};
    }

    // Pre-fills the donor's saved monthly pledge. The one-time action persists nothing, so
    // there is never anything else to restore.
    #prefill(data) {
        const methods = (data.methods ?? []).map(String);
        const values = this.#emptyValues();
        values.methods = methods;
        if (data.amount) {
            values.currency = String(data.currency);
            values.amounts[values.currency] = String(data.amount);
        }
        this.#hasSavedPledge = methods.length > 0;
        this.#valuesByMode.monthly = values;
        if (this.#currentMode === 'monthly') {
            this.#applyValues(values);
        }
    }

    /**
     * Switch the form between saving a monthly pledge and creating a one-time instruction:
     * retarget the submit, relabel it, swap the explanatory line, and put that mode's own
     * values on screen.
     */
    #applyMode(mode) {
        this.#currentMode = mode;
        const input = this.#modeInputs.find((modeInput) => modeInput.value === mode);
        input.checked = true;
        this.#form.action = input.getAttribute('data-action');
        const label = input.getAttribute('data-label');
        this.#submitButton.textContent = label;
        this.#submitButton.title = label;
        // Write into the text node only, so the info icon beside it survives.
        this.#modeInfo.querySelector('.infoText').textContent = this.#modeInfo.getAttribute(`data-info-${mode}`) ?? '';
        this.#applyValues(this.#valuesByMode[mode]);
    }

    #applyValues(values) {
        this.#currentCurrency = values.currency;
        this.#currencyInputs.forEach((input) => {
            input.checked = input.value === values.currency;
        });
        this.#methodInputs.forEach((input) => {
            input.checked = values.methods.includes(input.value);
        });
        this.#amountInput.value = values.amounts[values.currency];
        this.#renderPresets();
        this.#refresh();
    }

    /** Remember what is on screen before a mode or currency switch replaces it. */
    #storeValues() {
        const values = this.#valuesByMode[this.#currentMode];
        values.currency = this.#currentCurrency;
        values.amounts[this.#currentCurrency] = this.#amountInput.value;
        values.methods = this.#selectedMethods();
    }

    #selectedMethods() {
        return this.#methodInputs.filter((input) => input.checked).map((input) => input.value);
    }

    /**
     * Mirrors Validator\DonorDonationData::minimumAmount(): 500 RSD by bank transfer, 10 EUR
     * abroad — so dinars that can only go abroad must be worth 10 EUR (117.5 each).
     */
    #minimumAmount() {
        if (this.#currentCurrency === EUR) {
            return 10;
        }
        const methods = this.#selectedMethods();
        return !methods.length || methods.includes(BANK_TRANSFER) ? 500 : 1175;
    }

    #format(amount) {
        return String(amount).replace(/\B(?=(\d{3})+$)/g, '.');
    }

    #renderPresets() {
        this.#presetsContainer.replaceChildren(...PRESETS[this.#currentCurrency].map((amount) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = this.#format(amount);
            button.dataset.amount = amount;
            button.addEventListener('click', () => {
                this.#amountInput.value = amount;
                this.#refresh();
            });
            return button;
        }));
    }

    /** Everything that follows from the current input: minimum, suggestions, submit. */
    #refresh() {
        const minimum = this.#minimumAmount();
        const amount = Number(this.#amountInput.value);
        this.#minimumElement.textContent =
            `${this.#minimumElement.getAttribute('data-label')} ${this.#format(minimum)} ${CURRENCY_NAMES[this.#currentCurrency]}`;
        this.#presetsContainer.querySelectorAll('button').forEach((button) => {
            const preset = Number(button.dataset.amount);
            button.disabled = preset < minimum;
            button.classList.toggle('active', preset === amount);
        });

        const methods = this.#selectedMethods();
        const complete = methods.length > 0 && Number.isInteger(amount) && amount >= minimum;
        const withdrawing = this.#currentMode === 'monthly' && this.#hasSavedPledge
            && !methods.length && this.#amountInput.value === '' && !this.#amountInput.validity.badInput;
        this.#submitButton.disabled = !complete && !withdrawing;
    }

    #addListeners() {
        this.#backToProfileButton.addEventListener('click', this.#close);
        this.#closeFormButton.addEventListener('click', this.#close);
        this.#modeInputs.forEach((input) => {
            input.addEventListener('change', () => {
                this.#storeValues();
                this.#applyMode(input.value);
            });
        });
        this.#currencyInputs.forEach((input) => {
            input.addEventListener('change', () => {
                this.#storeValues();
                const values = this.#valuesByMode[this.#currentMode];
                values.currency = input.value;
                this.#applyValues(values);
            });
        });
        this.#methodInputs.forEach((input) => {
            input.addEventListener('change', () => this.#refresh());
        });
        this.#amountInput.addEventListener('input', () => this.#refresh());

        this.#form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (this.#submitting) {
                return;
            }
            this.#submitting = true;
            let leaving = false;
            try {
                leaving = await this.#submit();
            } finally {
                this.#submitting = leaving;
            }
        });
        // The back button can bring this page back exactly as it was left: locked.
        window.addEventListener('pageshow', () => {
            this.#submitting = false;
        });
    }

    /** @returns {Promise<boolean>} true when the browser is on its way to another page */
    async #submit() {
        this.#messagesContainer.innerHTML = '';
        // Retargeted by #applyMode: the monthly pledge and the one-time instruction are
        // different endpoints. (Deliberately not e.submitter.formAction — with no
        // formaction attribute that getter returns the document URL, not the form's.)
        const action = this.#form.action;
        const res = await fetch(action, {
            method: 'POST',
            body: new FormData(this.#form)
        });
        // A 400/401 still carries a JSON body with the errors to show, so status alone
        // is not the check — only a body we cannot parse (a 404's or a fatal's HTML) is
        // unrecoverable. Without this the rejected json() killed the handler silently.
        let resData;
        try {
            resData = await res.json();
        } catch (parseError) {
            console.error(`${action} responded ${res.status} with a non-JSON body`, parseError);
            this.#messagesContainer.appendChild(this.#getMessageElement(
                Translator.translate('Došlo je do greške, pokušajte ponovo.'),
                'error'
            ));
            this.#scrollToMessagesContainer();
            return false;
        }
        if(!resData.success) {
            if(resData.data.errors.length) {
                resData.data.errors.forEach((error) => {
                    if (Array.isArray(error)) {
                        error.forEach((errorEntry) => {
                            this.#messagesContainer.appendChild(this.#getMessageElement(errorEntry, 'error'));
                        });
                        this.#scrollToMessagesContainer();
                    } else {
                        this.#messagesContainer.appendChild(this.#getMessageElement(error, 'error'));
                        this.#scrollToMessagesContainer();
                    }
                });
            }
        } else {
            // A save is the only thing that moves the donor's chosen direction — merely
            // opening a card and closing it must leave the previous choice alone.
            this.eventEmitter.emit('donationSaved', this.#projectInput.value);
            if(resData?.data?.redirect) {
                window.location.href = resData.data.redirect;
                return true;
            }
        }
        if(resData.data.token) {
            this.#replaceCsrf(resData.data.token);
        }
        return false;
    }

    #scrollToMessagesContainer() {
        const top = this.#messagesContainer.getBoundingClientRect().top + window.scrollY - 100;

        window.scrollTo({
            top,
            behavior: 'smooth'
        });
    }

    #getMessageElement(message, type, asHTML = false) {
        const messageElement = document.createElement('span');
        if(!asHTML) {
            messageElement.textContent = message;
        } else {
            messageElement.innerHTML = message;
        }
        messageElement.classList.add(type);
        return messageElement;
    }

    #replaceCsrf(val) {
        this.#form.querySelector('input[name^="_csrf"]').value = val;
    }

    #close = (e) => {
        e.preventDefault();
        this.#form.className = '';
        this.#form.classList.remove('active');
        this.eventEmitter.emit('formClosed');
    }
}