import Polyfill from "../Polyfill";
import {Helpers} from "../../../common/js/Helpers";

/**
 * The payment and shipping methods are cards with a radio each. The
 * container of the picked method carries "is-selected", which highlights
 * the card and reveals the details of the method; the styles live in
 * checkout.less.
 */

function updatePaymentForSelectedField() {

    let paymentInputFields = document.querySelectorAll('input[name=paymentid]');

    for(let i=0; i<paymentInputFields.length; i++) {
        let field = paymentInputFields[i];
        let container = Helpers.getParent(field, '.payment-container');

        if (field.checked) {
            document.dispatchEvent(Polyfill.createNewEvent('eventgallery.payment.selected', {field}));
            container.classList.add('is-selected');
        } else {
            document.dispatchEvent(Polyfill.createNewEvent('eventgallery.payment.unselected', {field}));
            container.classList.remove('is-selected');
        }
    }
}

function updateShippingForSelectedField() {

    let shippingInputFields = document.querySelectorAll('input[name=shippingid]');

    for(let i=0; i<shippingInputFields.length; i++) {
        let field = shippingInputFields[i];
        let container = Helpers.getParent(field, '.shipping-container');

        container.classList.toggle('is-selected', field.checked);
    }
}

document.addEventListener('DOMContentLoaded', () => {

    // Handle Payment
    let paymentInputFields = document.querySelectorAll('input[name=paymentid]');

    for(let i=0; i<paymentInputFields.length; i++) {
        paymentInputFields[i].addEventListener('click', ()=> {
            updatePaymentForSelectedField()
        })
    }

    updatePaymentForSelectedField();

    // Handle Shipping

    let shippinginputFields = document.querySelectorAll('input[name=shippingid]');
    for(let i=0; i<shippinginputFields.length; i++) {
        shippinginputFields[i].addEventListener('click', ()=> {
            updateShippingForSelectedField()
        })
    }

    updateShippingForSelectedField();
});
