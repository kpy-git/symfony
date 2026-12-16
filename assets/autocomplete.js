import AutoComplete from '@tarekraafat/autocomplete.js';
import '@tarekraafat/autocomplete.js/dist/css/autoComplete.02.min.css'

import {makeFetchPost} from "./app.js";


export const createAutoComplete = (selector = "#input-search", params = {}, url = '/search/product/aqua') => {
    const inputSearch = document.querySelector(selector);

    return new AutoComplete({
        selector: selector,
        placeHolder: inputSearch.placeHolder,
        data: {
            src: async(query) => {
                const payload = {...params, query: query}
                const response = await makeFetchPost(url, payload);
                return response.products;
            },
            keys: ['sku', 'name'],
        },
        //query: input => input.toUpperCase(),
        threshold: 3, // número de caracteres necesarios para empezar a buscar
        debounce: 400,  // tiempo de espera desde que se deja de escribir antes de empezar a buscar
        highlight: true,
        resultsList: {
            element: (list, data) => {
                if (!data.results.length) {
                    // Create "No Results" message element
                    const message = document.createElement("div");
                    // Add class to the created element
                    message.classList.add("p-3", "bga-light", "text-danger", "fw-bold");
                    // Add message text content
                    message.innerHTML = `No se ha encontrado ningún producto`;
                    // Append message element to the results list
                    list.prepend(message);
                }
            },
            noResults: true,
            maxResults: 50,
        },
        resultItem: {
            element: (item, data) => {
                let itemContent = (data.key === 'name')
                    ? `${data.value.sku} | ${data.match}`
                    : `${data.match} | ${data.value.name}`;

                item.classList.add('item-result');
                item.innerHTML = `<span class="item-result-match">${itemContent}</span>
                    <span class="item-result-weight">${data.value.formatWeight}</span>`;
            },
            highlight: true,
        },
        searchEngine: 'loose',
    });
}
