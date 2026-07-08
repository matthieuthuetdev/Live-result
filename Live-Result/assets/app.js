import './stimulus_bootstrap.js';
import './styles/app.css';

let guestModeEnabled = document.body?.dataset.guestMode === '1';

const favoriteModal = document.querySelector('[data-favorite-modal]');
const favoriteGuestAction = document.querySelector('[data-favorite-guest-action]');

let pendingFavoriteRequest = null;

const passwordChecks = {
    length: (value) => value.length >= 8,
    lower: (value) => /[a-z]/.test(value),
    upper: (value) => /[A-Z]/.test(value),
    digit: (value) => /\d/.test(value),
    special: (value) => /[^A-Za-z\d]/.test(value),
};

function updatePasswordRules() {
    const passwordInput = document.querySelector('[data-password-input]');
    const passwordRulesBox = document.querySelector('[data-password-rules]');
    const passwordSuccess = document.querySelector('[data-password-success]');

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

function initializePasswordRules() {
    updatePasswordRules();
}

function isUserAuthenticated() {
    return document.body?.dataset.userAuthenticated === '1';
}

function openFavoriteModal(requestConfig) {
    if (!favoriteModal) {
        return;
    }

    pendingFavoriteRequest = requestConfig;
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

function buildLeagueDomKey(payload) {
    const sport = String(payload.sport ?? '').trim().toLowerCase();
    const leagueId = Number.parseInt(String(payload.leagueId ?? '0'), 10);
    const leagueName = String(payload.leagueName ?? '').trim().toLowerCase();
    const season = String(payload.season ?? '').trim().toLowerCase();

    return `${sport}::${leagueId}::${leagueName}::${season}`;
}

function buildMatchDomKey(payload) {
    const sport = String(payload.sport ?? '').trim().toLowerCase();
    const matchId = Number.parseInt(String(payload.matchId ?? '0'), 10);

    return `${sport}::${matchId}`;
}

function normalizeLeagueDataset(button) {
    return {
        sport: button.dataset.sport,
        leagueId: Number.parseInt(button.dataset.leagueId ?? '0', 10),
        leagueName: button.dataset.leagueName ?? '',
        leagueCountry: button.dataset.leagueCountry ?? '',
        season: button.dataset.season ?? '',
        domKey: buildLeagueDomKey({
            sport: button.dataset.sport,
            leagueId: button.dataset.leagueId,
            leagueName: button.dataset.leagueName,
            season: button.dataset.season,
        }),
    };
}

function normalizeMatchDataset(button) {
    return {
        sport: button.dataset.sport,
        matchId: Number.parseInt(button.dataset.matchId ?? '0', 10),
        homeTeamName: button.dataset.homeTeamName ?? '',
        awayTeamName: button.dataset.awayTeamName ?? '',
        leagueName: button.dataset.leagueName ?? '',
        leagueCountry: button.dataset.leagueCountry ?? '',
        matchDate: button.dataset.matchDate ?? '',
        domKey: buildMatchDomKey({
            sport: button.dataset.sport,
            matchId: button.dataset.matchId,
        }),
    };
}

function getLeagueButtons(payload) {
    return [...document.querySelectorAll('[data-favorite-toggle]')].filter((button) => (
        button instanceof HTMLButtonElement
        && buildLeagueDomKey(normalizeLeagueDataset(button)) === payload.domKey
    ));
}

function getMatchButtons(payload) {
    return [...document.querySelectorAll('[data-favorite-match-toggle]')].filter((button) => (
        button instanceof HTMLButtonElement
        && buildMatchDomKey(normalizeMatchDataset(button)) === payload.domKey
    ));
}

function setFavoritePending(kind, payload, isPending) {
    const buttons = 'match' === kind ? getMatchButtons(payload) : getLeagueButtons(payload);

    buttons.forEach((button) => {
        button.disabled = isPending;
        button.classList.toggle('is-loading', isPending);
    });
}

function applyFavoriteState(kind, payload, isFavorite) {
    const buttons = 'match' === kind ? getMatchButtons(payload) : getLeagueButtons(payload);

    buttons.forEach((button) => {
        button.classList.toggle('is-active', isFavorite);
        button.setAttribute('aria-label', isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris');
    });
}

function getRequestConfig(kind) {
    if ('match' === kind) {
        return {
            url: document.body?.dataset.favoriteMatchToggleUrl ?? '',
            token: document.body?.dataset.favoriteMatchToken ?? '',
            errorMessage: 'Impossible de mettre ce match en favori pour le moment.',
        };
    }

    return {
        url: document.body?.dataset.favoriteToggleUrl ?? '',
        token: document.body?.dataset.favoriteToken ?? '',
        errorMessage: 'Impossible de mettre ce favori à jour.',
    };
}

async function sendFavoriteToggle(kind, payload, mode = 'account') {
    const config = getRequestConfig(kind);
    setFavoritePending(kind, payload, true);

    try {
        if (!config.url || !config.token) {
            window.alert('La page doit être rechargée avant de modifier les favoris.');
            return;
        }

        const response = await fetch(config.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                ...payload,
                mode,
                _token: config.token,
            }),
        });

        const result = await response.json();

        if (response.status === 403 && result.message === 'Jeton de sécurité invalide.') {
            window.alert('La page a expiré. Elle va être rechargée pour récupérer un nouveau jeton de sécurité.');
            window.location.reload();
            return;
        }

        if (result.requiresChoice) {
            openFavoriteModal({ kind, payload });
            return;
        }

        if (!response.ok || !result.success) {
            window.alert(result.message ?? config.errorMessage);
            return;
        }

        guestModeEnabled = result.guestMode === true || guestModeEnabled;
        applyFavoriteState(kind, payload, result.isFavorite);
    } catch (error) {
        window.alert(config.errorMessage);
    } finally {
        setFavoritePending(kind, payload, false);
    }
}

document.addEventListener('click', (event) => {
    const matchToggleButton = event.target instanceof Element ? event.target.closest('[data-favorite-match-toggle]') : null;

    if (matchToggleButton instanceof HTMLButtonElement) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        if (!guestModeEnabled && !isUserAuthenticated()) {
            openFavoriteModal({ kind: 'match', payload: normalizeMatchDataset(matchToggleButton) });
            return;
        }

        sendFavoriteToggle('match', normalizeMatchDataset(matchToggleButton), guestModeEnabled ? 'guest' : 'account');
        return;
    }

    const leagueToggleButton = event.target instanceof Element ? event.target.closest('[data-favorite-toggle]') : null;

    if (leagueToggleButton instanceof HTMLButtonElement) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        if (!guestModeEnabled && !isUserAuthenticated()) {
            openFavoriteModal({ kind: 'league', payload: normalizeLeagueDataset(leagueToggleButton) });
            return;
        }

        sendFavoriteToggle('league', normalizeLeagueDataset(leagueToggleButton), guestModeEnabled ? 'guest' : 'account');
        return;
    }

    const modalCloseTrigger = event.target instanceof Element ? event.target.closest('[data-favorite-modal-close]') : null;

    if (modalCloseTrigger) {
        closeFavoriteModal();
    }
});

if (favoriteGuestAction instanceof HTMLButtonElement) {
    favoriteGuestAction.addEventListener('click', async () => {
        if (!pendingFavoriteRequest) {
            closeFavoriteModal();
            return;
        }

        await sendFavoriteToggle(pendingFavoriteRequest.kind, pendingFavoriteRequest.payload, 'guest');
        closeFavoriteModal();
    });
}

document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-password-input]')) {
        updatePasswordRules();
    }
});

document.addEventListener('turbo:load', initializePasswordRules);
initializePasswordRules();
