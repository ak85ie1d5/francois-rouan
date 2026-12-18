import { getSelectedArtworks } from './selected-artworks.js';

document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('#batch-action-confirmation-title-pdf')) {
        window.EasyAdminApp = new ModalExportToPdf();
    }
});

class ModalExportToPdf {

    constructor() {
        this.#createExportToPdfBatchActions()
    }

    #createExportToPdfBatchActions() {

        const modalTitle = document.querySelector('#batch-action-confirmation-title-pdf');
        const titleContentWithPlaceholders = modalTitle.textContent;

        document.querySelectorAll('[data-action-batch]').forEach((dataActionBatch) => {
            dataActionBatch.addEventListener('click', (event) => {
                event.preventDefault();

                const actionElement = event.currentTarget;
                const actionName = actionElement.textContent.trim() || actionElement.getAttribute('title');
                const selectedItems = getSelectedArtworks();
                modalTitle.textContent = titleContentWithPlaceholders
                    .replace('%action_name%', actionName)
                    .replace('%num_items%', selectedItems.length.toString());

                document.querySelector('#modal-batch-action-button-pdf').addEventListener('click', () => {
                    actionElement.setAttribute('disabled', 'disabled');

                    const batchFormFields = {
                        'batchActionName': actionElement.getAttribute('data-action-name'),
                        'entityFqcn': actionElement.getAttribute('data-entity-fqcn'),
                        'batchActionUrl': actionElement.getAttribute('data-action-url'),
                        'batchActionCsrfToken': actionElement.getAttribute('data-action-csrf-token'),
                    };

                    // A single JSON field, because PHP limits the number of fields (max_input_vars)
                    batchFormFields['selectedArtworks'] = JSON.stringify(selectedItems);

                    // Add checkbox values
                    batchFormFields['includeBibliography'] = document.querySelector('#bibliography').checked;
                    batchFormFields['includeExhibition'] = document.querySelector('#exhibition').checked;
                    batchFormFields['includeExternalLocation'] = document.querySelector('#external-location').checked;
                    batchFormFields['includeInternalLocation'] = document.querySelector('#internal-location').checked;

                    const batchForm = document.createElement('form');
                    batchForm.setAttribute('method', 'POST');
                    batchForm.setAttribute('action', actionElement.getAttribute('data-action-url'));
                    for (let fieldName in batchFormFields) {
                        const formField = document.createElement('input');
                        formField.setAttribute('type', 'hidden');
                        formField.setAttribute('name', fieldName);
                        formField.setAttribute('value', batchFormFields[fieldName]);
                        batchForm.appendChild(formField);
                    }

                    document.body.appendChild(batchForm);
                    batchForm.submit();
                });
            });
        });
    }
}