import '../styles/warehouse/shoppinglist.css';

import {htmlToElement, makeFetchDelete, makeFetchJSON} from "../app.js";
import {createAutoComplete} from "../autocomplete.js";
import {
    hideLoadingModal,
    hideModal,
    showConfirmModal,
    showLoadingModal,
    showMessageModal
} from "../components/modal.js";

document.addEventListener('selection', event => {
    selectProduct(event.detail.selection.value);
});

document.getElementById('btn__product-add').addEventListener('click', event => {
    clearSelectedProductEl();

    showConfirmModal({
        title: 'Añadir nuevo producto',
        size: 'xl',
        html: `<div class="header-modal"><i class="fa-solid fa-magnifying-glass icon-search" aria-hidden="true"></i><input id="input__autocomplete" class="input-autocomplete" type="search" placeholder="busca un producto por nombre o código"></div>`,
    }, addProduct, 'Añadir');

    createAutoComplete('#input__autocomplete', {excludeKC: false});
    document.getElementById('input__autocomplete').focus();
});

function clearSelectedProductEl() {
    const el = document.querySelector('.app-modal-product');

    if (el) {
        el.innerHTML = '';
    }
}

const addProduct = async () => {
    if (!document.querySelector('.app-modal-product')) {
        return;
    }

    const response = await makeFetchJSON('/shoppinglist/product', {
        sku: document.querySelector('.app-modal-product span:nth-child(1)').textContent,
        quantity: parseInt(document.querySelector('.app-modal-product input').value),
    });

    if (response.status !== 200) {
        throw new Error(response.message);
    }

    hideModal();

    showLoadingModal();

    window.location.reload();
}

function selectProduct({sku, name}) {
    const element = document.querySelector('.app-modal-product');

    function getHtml() {
        return `<span>${sku}</span>
                <span>${name}</span>
                <input type="number" name="quantity" id="input__product-quantity" min="1" step="1" value="1">`;
    }

    if (!element) {
        document.querySelector('.app-modal__content').appendChild(htmlToElement(`<div class="app-modal-product">${getHtml()}</div>`));
    } else {
        element.innerHTML = getHtml();
    }
}

document.querySelectorAll('tr[data-sku] .remove-product').forEach(el => {
    el.addEventListener('click', async(event) => {
        const tr = event.target.closest('tr[data-sku]');

        const response = await makeFetchDelete(`/shoppinglist/product/${tr.dataset.sku}`)

        if (response.status === 200) {
            tr.remove();
        }
    })
});

document.body.addEventListener('change', event => {
    if (!event.target.matches('input.quantity')) {
        return;
    }
    event.target.nextElementSibling.classList.toggle('hidden', event.target.value === event.target.dataset.initial);
});

document.querySelectorAll('.save-quantity').forEach(buttonEl => {
    buttonEl.addEventListener('click', async (event) => {
        showLoadingModal();

        const tr = event.target.closest('tr[data-sku]');
        const inputEl = tr.querySelector('input.quantity');

        const response = await makeFetchJSON('/shoppinglist/product', {
            sku: tr.dataset.sku,
            quantity: parseInt(inputEl.value),
        });

        hideLoadingModal();

        if (response.status !== 200) {
            showMessageModal({
                type: 'error',
                message: response.message,
            });
            return;
        }

        inputEl.setAttribute('initial', inputEl.value);
        buttonEl.classList.add('hidden');
    });
});


