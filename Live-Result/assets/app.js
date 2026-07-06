import './stimulus_bootstrap.js';
import './styles/app.css';

const favoriteToggleUrl = document.body?.dataset.favoriteToggleUrl ?? '';
const favoriteToken = document.body?.dataset.favoriteToken ?? '';
let guestModeEnabled = document.body?.dataset.guestMode === '1';

const passwordInput = document.querySelector('[data-password-input]');
const passwordRulesBox = document.querySelector('[data-password-rules]');
const passwordSuccess = document.querySelector('[data-password-success]');
const favoriteModal = document.querySelector('[data-favorite-modal]');
const favoriteGuestAction = document.querySelector('[data-favorite-guest-action]');

let pendingFavoritePayload = null;

const passwordChecks = {
    length: (value) => value.length >= 8,
    lower: (value) => /[a-z]/.test(value),
    upper: (value) => /[A-Z]/.test(value),
    digit: (value) => /\d/.test(value),
    special: (value) => /[^A-Za-z\d]/.test(value),
};

function updatePasswordRules() {
    if (!passwordInput || !passwordRulesBox || !passwordSuccess) {
        return;
    }

    const value = passwordInput.value;
    let validRules = 0;

    Object.entries(passwordChecks).forEach(([rule, check]) => {
        const item = passwordRulesBox.querySelector(`[data-password-rule="${rule}"]`);

        if (!item) {
            return;
        }

        const isValid = check(value);
        item.hidden = isValid;

        if (isValid) {
            validRules += 1;
        }
    });

    passwordSuccess.hidden = validRules !== Object.keys(passwordChecks).length;
}

function openFavoriteModal(payload) {
    if (!favoriteModal) {
        return;
    }

    pendingFavoritePayload = payload;
    favoriteModal.hidden = false;
    document.body.classList.add('modal-open');
}

function closeFavoriteModal() {
    if (!favoriteModal) {
        return;
    }

    favoriteModal.hidden = true;
    document.body.classList.remove('modal-open');
}

function normalizeDataset(button) {
    return {
        sport: button.dataset.sport,
        leagueId: Number.parseInt(button.dataset.leagueId ?? '0', 10),
        leagueName: button.dataset.leagueName ?? '',
        leagueCountry: button.dataset.leagueCountry ?? '',
        season: button.dataset.season ?? '',
    };
}

function getLeagueSelector(payload) {
    const selectorParts = [
        `[data-sport="${CSS.escape(payload.sport)}"]`,
        `[data-league-id="${String(payload.leagueId)}"]`,
    ];

    return `[data-favorite-toggle]${selectorParts.join('')}`;
}

function applyFavoriteState(payload, isFavorite) {
    document.querySelectorAll(getLeagueSelector(payload)).forEach((button) => {
        button.classList.toggle('is-active', isFavorite);
        button.setAttribute('aria-label', isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris');
    });
}

async function sendFavoriteToggle(payload, mode = 'account') {
    const response = await fetch(favoriteToggleUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            ...payload,
            mode,
            _token: favoriteToken,
        }),
    });

    const result = await response.json();

    if (result.requiresChoice) {
        openFavoriteModal(payload);
        return;
    }

    if (!response.ok || !result.success) {
        window.alert(result.message ?? 'Impossible de mettre ce favori a jour.');
        return;
    }

    guestModeEnabled = result.guestMode === true || guestModeEnabled;
    applyFavoriteState(payload, result.isFavorite);
}

document.addEventListener('click', (event) => {
    const toggleButton = event.target instanceof Element ? event.target.closest('[data-favorite-toggle]') : null;

    if (toggleButton instanceof HTMLButtonElement) {
        event.preventDefault();
        event.stopPropagation();
        sendFavoriteToggle(normalizeDataset(toggleButton), guestModeEnabled ? 'guest' : 'account');
        return;
    }

    const modalCloseTrigger = event.target instanceof Element ? event.target.closest('[data-favorite-modal-close]') : null;

    if (modalCloseTrigger) {
        closeFavoriteModal();
    }
});

if (favoriteGuestAction instanceof HTMLButtonElement) {
    favoriteGuestAction.addEventListener('click', async () => {
        if (!pendingFavoritePayload) {
            closeFavoriteModal();
            return;
        }

        await sendFavoriteToggle(pendingFavoritePayload, 'guest');
        closeFavoriteModal();
    });
}

if (passwordInput) {
    passwordInput.addEventListener('input', updatePasswordRules);
    updatePasswordRules();
}
