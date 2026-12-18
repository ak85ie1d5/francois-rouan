import { getSelectedArtworks, setSelectedArtworks } from './selected-artworks.js';

document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.batch-actions')) {
        new SelectionMultiple();
    }
});

class SelectionMultiple {
    constructor() {
        this.selectedArtworks = getSelectedArtworks();

        this.#loadSelections();
        this.#getSelection();
        this.#attachCheckAllHandler();
        this.#displayBatchActions();
        this.#attachUncheckAllHandler();
    }

    // Function to load selected checkboxes from the storage
    #loadSelections() {
        this.selectedArtworks.forEach(id => {
            let checkbox = document.querySelector(`.form-batch-checkbox[value="${id}"]`);
            if (checkbox) {
                checkbox.checked = true;
            }
        });
    }

    // Function to handle selection
    #getSelection() {
        let checkboxes = document.querySelectorAll('.form-batch-checkbox');

        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                this.#updateSelection(checkbox.value, checkbox.checked);
            });
        });
    }

    // Function to update selection in the storage
    #updateSelection(id, isSelected) {
        if (isSelected) {
            if (!this.selectedArtworks.includes(id)) {
                this.selectedArtworks.push(id);
            }
        } else {
            this.selectedArtworks = this.selectedArtworks.filter(item => item !== id);
        }
        setSelectedArtworks(this.selectedArtworks);
    }

    // Select (or deselect) the artworks of all the pages, not only those of the current one.
    // EasyAdmin already updates the checkboxes of the current page.
    #attachCheckAllHandler() {
        const checkAll = document.querySelector('#form-batch-checkbox-all');
        if (!checkAll) {
            return;
        }

        checkAll.addEventListener('change', async () => {
            const isSelected = checkAll.checked;
            const batchButtons = document.querySelectorAll('.batch-actions [data-action-batch]');

            // Prevent exporting an incomplete selection while the ids are loading
            checkAll.disabled = true;
            batchButtons.forEach(button => button.classList.add('disabled'));

            try {
                const ids = await this.#fetchAllIds();

                if (isSelected) {
                    this.selectedArtworks = [...new Set([...this.selectedArtworks, ...ids])];
                } else {
                    const idsToRemove = new Set(ids);
                    this.selectedArtworks = this.selectedArtworks.filter(id => !idsToRemove.has(id));
                }
                setSelectedArtworks(this.selectedArtworks);
            } catch (e) {
                console.error('Error loading the artworks of the other pages:', e);
                alert("Les œuvres des autres pages n'ont pas pu être prises en compte. Seules celles de la page en cours l'ont été.");
            } finally {
                checkAll.disabled = false;
                batchButtons.forEach(button => button.classList.remove('disabled'));
            }
        });
    }

    // Fetch the ids of all the artworks matching the current search and filters
    async #fetchAllIds() {
        const url = new URL(window.location.href);
        url.searchParams.delete('page');
        url.searchParams.set('allIds', '1');

        const response = await fetch(url, {headers: {'Accept': 'application/json'}});
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        return (await response.json()).map(String);
    }

    #displayBatchActions() {
        let batchActions = document.querySelector('.batch-actions');
        let dataGridFilters = document.querySelector('.datagrid-filters');
        let globalActions = document.querySelector('.global-actions');

        if (this.selectedArtworks.length > 0) {
            batchActions.classList.remove('d-none');
            batchActions.classList.add('d-block');

            dataGridFilters.classList.add('d-none');
            dataGridFilters.classList.remove('d-block');
            globalActions.classList.add('d-none');
            globalActions.classList.remove('d-block');

        } else {
            batchActions.classList.add('d-none');
        }
    }

    // Function to attach the uncheck all handler
    #attachUncheckAllHandler() {
        let uncheckAllButton = document.querySelector('#modal-batch-action-button-uncheck-all');
        if (uncheckAllButton) {
            uncheckAllButton.addEventListener('click', () => {
                this.#clearSelection();
            });
        }
    }

    // Function to clear the selection
    #clearSelection() {
        this.selectedArtworks = [];
        setSelectedArtworks(this.selectedArtworks);

        let checkboxes = document.querySelectorAll('.form-batch-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
        });

        this.#displayBatchActions();
    }
}
