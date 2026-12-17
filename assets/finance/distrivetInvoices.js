import '../styles/finance/distrivetInvoices.css';

import {hideLoadingModal, showConfirmModal, showLoadingModal, showMessageModal} from "../components/modal.js";
import {createCopyButtons, makeFetchGet, makeFetchPost} from "../app.js";

document.getElementById('btn__download-invoice').addEventListener('click', () => {
    showConfirmModal({
        title: 'Descargar factura',
        html: '<div class="input-wrapper"><input class="input__distrivet-invoice form-input" type="text" placeholder="FVSxxxx-yyyyy"></div>'
    }, downloadInvoice, 'Descargar');
});

const contentEl = document.querySelector('section.content');

const downloadInvoice = async () => {
    const inputInvoice = document.querySelector('.input__distrivet-invoice');

    if (!inputInvoice || inputInvoice.value.trim() === '') {
        return;
    }

    const invoiceNumber = inputInvoice.value.trim();

    const response = await makeFetchGet(`/finance/invoices/distrivet/invoice/${invoiceNumber}`);

    if (response.status !== 200) {
        contentEl.innerHTML = '';
        throw new Error(response.message);
    }

    contentEl.innerHTML = response.html;
    createCopyButtons();
}

document.addEventListener('click', async (event) => {
    if (event.target.id === 'btn__create-invoice') {
        showLoadingModal();

        try {
            await createInvoice(document.querySelector('[data-invoice]').dataset.invoice);
            hideLoadingModal();

            showMessageModal({type: 'success', message: 'La factura se ha creado correctamente'});
            contentEl.innerHTML = '';

        } catch (error) {

            showMessageModal({
                type: 'error',
                title: 'Ha ocurrido un error al crear la factura',
                message: error.message,
            });
        }
    }
});

async function createInvoice(invoice) {
    const response = await makeFetchPost('/finance/invoices/distrivet/invoice', {
        invoice_number: invoice,
    });

    if (response.status !== 200) {
        throw new Error(response.message);
    }
}
