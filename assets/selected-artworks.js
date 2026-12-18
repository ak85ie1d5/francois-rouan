// Shared storage of the selected artworks.
// localStorage is used instead of a cookie because a cookie is limited to about 4 KB,
// which is not enough to store the ids of the whole collection.
const STORAGE_KEY = 'selectedArtworks';
const LIFETIME = 24 * 60 * 60 * 1000;

export function getSelectedArtworks() {
    try {
        const stored = JSON.parse(localStorage.getItem(STORAGE_KEY));

        if (stored && Array.isArray(stored.ids) && stored.expires > Date.now()) {
            return stored.ids;
        }
    } catch (e) {
        console.error('Error parsing the selected artworks:', e);
    }

    return [];
}

export function setSelectedArtworks(ids) {
    const uniqueIds = [...new Set(ids.map(String))];

    localStorage.setItem(STORAGE_KEY, JSON.stringify({ids: uniqueIds, expires: Date.now() + LIFETIME}));
}
