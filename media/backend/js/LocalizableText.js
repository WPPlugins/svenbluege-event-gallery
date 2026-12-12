(function(){
    "use strict";

    document.addEventListener("DOMContentLoaded", () => {
        window.document.dispatchEvent(new Event("eventgallery.localizableContentLoaded", {
            bubbles: true,
            cancelable: true
        }));
    }, {once: true});

    /**
     * the event eventgallery.localizableContentLoaded is fired and the editor will start
     * initializing.
     */
    document.addEventListener("eventgallery.localizableContentLoaded", () => {

        let elements = document.querySelectorAll('input[data-localizabletext]');

        for (let i=0; i<elements.length; i++) {
            let element = elements[i];

            if (element.getAttribute('data-localizedtext-enabled')) {
                continue;
            }
            element.setAttribute('data-localizedtext-enabled', true);

            let container = element.closest(".localizabletext");
            let inputFields = container.getElementsByClassName('lc_' + element.id);
            let kept = storedElsewhere(element.value, inputFields);
            let fallback = shownFallback(element.value, kept, inputFields[0]);

            for (let i=0; i<inputFields.length; i++) {
                inputFields[i].addEventListener('blur', () => collectData(element, kept, fallback));
            }
        }
    });


    /**
     * The stored texts of the languages the field has no input for - a language the site does not
     * have (any more), en-GB on a WordPress site in en-US: they stay when the texts are written.
     */
    let storedElsewhere = function (stored, inputFields) {
        let texts;
        try {
            texts = JSON.parse(stored);
        } catch (e) {
            return {};
        }
        if (texts === null || typeof texts !== 'object' || Array.isArray(texts)) {
            return {};
        }
        for (let i=0; i<inputFields.length; i++) {
            delete texts[inputFields[i].getAttribute("data-tag")];
        }
        return texts;
    }

    /**
     * The kept text which LanguageSwitcherMarkup::values() shows in the input of the default
     * language when that language has no text of its own, or null. Once that input is changed or
     * cleared, the shown text goes: else a cleared input would bring it back on every save.
     */
    let shownFallback = function (stored, kept, first) {
        if (!first || first.value.trim().length === 0) {
            return null;
        }
        let own;
        try {
            own = JSON.parse(stored)[first.getAttribute("data-tag")];
        } catch (e) {
            return null;
        }
        if (own !== undefined && own !== null && String(own).trim().length > 0) {
            return null;
        }
        return Object.values(kept).some(text => String(text) === first.value) ? first.value : null;
    }

    let collectData = function (element, kept, fallback) {
        let data = Object.assign({}, kept);
        let container = element.closest(".localizabletext");
        let inputFields = container.getElementsByClassName('lc_' + element.id);

        if (fallback !== null && inputFields[0].value !== fallback) {
            for (let tag in data) {
                if (String(data[tag]) === fallback) {
                    delete data[tag];
                }
            }
        }

        for (let i=0; i<inputFields.length; i++) {
            let field = inputFields[i];
            let value = field.value;
            let languageTag = field.getAttribute("data-tag");

            if (value.trim().length > 0) {
                data[languageTag] = value;
            }
        }

        let jsonData = JSON.stringify(data);
        if (jsonData.length < 3) {
            jsonData = "";
        }

        element.value = jsonData;
    }

})();