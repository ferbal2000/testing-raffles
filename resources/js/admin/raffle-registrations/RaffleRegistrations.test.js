import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import RaffleRegistrations from './RaffleRegistrations.vue';
import { mountRaffleRegistrations } from '../../app.js';
import { validateSnapshot } from './snapshot.js';

const url = (page = 1, status = null) => {
    const query = new URLSearchParams();
    if (status) query.set('status', status);
    if (page !== 1) query.set('page', String(page));
    const suffix = query.toString();
    return `${window.location.origin}/raffles/7/registrations${suffix ? `?${suffix}` : ''}`;
};
const statusLabels = { active: 'Activa', flagged: 'Para revisión', cancelled: 'Cancelada' };
const filterLinks = current => [
    ['all', 'Todas'],
    ['active', 'Activas'],
    ['flagged', 'Para revisión'],
    ['cancelled', 'Canceladas'],
].map(([value, label]) => ({
    value,
    label,
    url: url(1, value === 'all' ? null : value),
    current: value === current,
}));
const rowFor = (id, status = 'active') => ({
    id,
    name: `Guest ${id}`,
    email: `guest${id}@example.com`,
    status,
    statusLabel: statusLabels[status],
    createdAt: '2026-07-31 10:00',
    linkedAccount: false,
    linkedAccountLabel: 'Sin cuenta vinculada',
    actions: status === 'active'
        ? [{ kind: 'flag', label: 'Marcar', confirm: '¿Marcar?', url: `${url(id)}/1/flag`, method: 'POST' }]
        : status === 'flagged'
            ? [{ kind: 'restore', label: 'Quitar de revisión', confirm: '¿Quitar?', url: `${url(id)}/1/restore`, method: 'POST' }]
            : [],
});
const snapshot = (page = 1, canonical = url(page)) => {
    const counts = { active: 3, flagged: 0, cancelled: 0, total: 3 };
    return {
        version: 1,
        raffleId: 7,
        filter: 'all',
        filters: filterLinks('all'),
        rows: [rowFor(page)],
        counts,
        pagination: {
            current: page,
            last: 3,
            perPage: 25,
            total: counts.total,
            canonicalUrl: canonical,
            links: [1, 2, 3].map(value => ({ page: value, url: url(value), current: value === page })),
        },
        loginUrl: `${window.location.origin}/login`,
        copy: {
            paginationLabel: 'Páginas',
            page: 'Página',
            navigationError: 'No se pudo cargar la página.',
            mutationError: 'No se pudo confirmar la acción.',
            reconciliationError: 'No se pudo recuperar el estado.',
            retryLabel: 'Reintentar',
            sessionExpired: 'La sesión venció.',
            loginLabel: 'Iniciar sesión',
            filterLabel: 'Filtrar por estado',
            summary: { active: 'Activas', flagged: 'Para revisión', cancelled: 'Canceladas', total: 'Total' },
        },
    };
};
const filteredSnapshot = (status, { page = 1, counts = { active: 2, flagged: 1, cancelled: 0, total: 3 }, rows = null, last = 1, canonical = null } = {}) => {
    const total = counts[status];
    const actualCanonical = canonical ?? url(page, status);
    const base = snapshot(page, actualCanonical);
    const snapshotRows = rows ?? [rowFor(page, status)];
    return {
        ...base,
        filter: status,
        filters: filterLinks(status),
        rows: snapshotRows,
        counts,
        copy: snapshotRows.length === 0
            ? { ...base.copy, emptyTitle: 'No hay inscripciones con este estado.', emptyDescription: 'Probá con otro estado.' }
            : base.copy,
        pagination: {
            current: page,
            last,
            perPage: 25,
            total,
            canonicalUrl: actualCanonical,
            links: [...new Set([1, last])].sort((left, right) => left - right).map(value => ({
                page: value,
                url: url(value, status),
                current: value === page,
            })),
        },
    };
};
const emptySnapshot = () => {
    const base = snapshot(1);
    return {
        ...base,
        rows: [],
        counts: { active: 0, flagged: 0, cancelled: 0, total: 0 },
        pagination: { ...base.pagination, last: 1, total: 0, links: [{ page: 1, url: url(1), current: true }] },
        copy: { ...base.copy, emptyTitle: 'Todavía no hay inscripciones.', emptyDescription: 'Cuando alguien se registre, la lista aparecerá acá.' },
    };
};
const response = (body, status = 200) => ({ ok: status >= 200 && status < 300, status, json: async () => body });
const deferred = () => {
    let resolve;
    const promise = new Promise(done => { resolve = done; });
    return { promise, resolve };
};
const mounted = [];
const render = (initial = snapshot()) => {
    document.body.innerHTML = '<h1 id="registrations-heading" tabindex="-1">Inscripciones</h1>';
    const wrapper = mount(RaffleRegistrations, { attachTo: document.body, props: { initial, headingId: 'registrations-heading', csrfToken: 'token' } });
    mounted.push(wrapper);
    return wrapper;
};

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    document.querySelectorAll('[data-v-app]').forEach(root => root.__vue_app__?.unmount());
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.innerHTML = '';
});

describe('hydration schema', () => {
    it('accepts a complete snapshot and rejects incomplete nested data', () => {
        expect(validateSnapshot(snapshot(), 7)).toEqual(snapshot());
        for (const malformed of [
            { ...snapshot(), version: 2 },
            { ...snapshot(), raffleId: 8 },
            { ...snapshot(), rows: [{ ...snapshot().rows[0], email: null }] },
            { ...snapshot(), rows: [{ ...snapshot().rows[0], actions: [{ ...snapshot().rows[0].actions[0], kind: 'delete' }] }] },
            { ...snapshot(), pagination: { ...snapshot().pagination, links: [] } },
            { ...snapshot(), copy: { page: 'Página' } },
        ]) expect(validateSnapshot(malformed, 7)).toBeNull();
    });

    it('accepts filtered snapshots with filtered totals and rejects inconsistent filters', () => {
        const filtered = filteredSnapshot('active');
        expect(validateSnapshot(filtered, 7)).toEqual(filtered);
        const filteredEmpty = filteredSnapshot('flagged', {
            counts: { active: 1, flagged: 0, cancelled: 0, total: 1 },
            rows: [],
        });
        expect(validateSnapshot(filteredEmpty, 7)).toEqual(filteredEmpty);
        for (const malformed of [
            { ...filtered, filter: 'unknown' },
            { ...filtered, filters: filtered.filters.map(filter => filter.value === 'active' ? { ...filter, current: false } : filter) },
            { ...filtered, rows: [{ ...filtered.rows[0], status: 'flagged' }] },
            { ...filtered, pagination: { ...filtered.pagination, total: 3 } },
            { ...filteredEmpty, copy: { ...filteredEmpty.copy, emptyTitle: '' } },
        ]) expect(validateSnapshot(malformed, 7)).toBeNull();
    });

    it('leaves fallback markup untouched unless JSON and schema both validate', async () => {
        document.body.innerHTML = '<div id="raffle-registration-list" data-raffle-id="7">Fallback</div><script id="raffle-registration-snapshot" type="application/json">{"version":2}</script>';
        expect(mountRaffleRegistrations()).toBe(false);
        expect(document.querySelector('#raffle-registration-list').textContent).toBe('Fallback');
        document.querySelector('#raffle-registration-snapshot').textContent = JSON.stringify(snapshot());
        expect(mountRaffleRegistrations()).toBe(true);
        await flushPromises();
        expect(document.body.textContent).toContain('Guest 1');
    });
});

describe('navigation state machine', () => {
    it('aborts superseded GETs and lets only the latest clicked page commit and push', async () => {
        const first = deferred();
        const second = deferred();
        const fetch = vi.fn().mockReturnValueOnce(first.promise).mockReturnValueOnce(second.promise);
        vi.stubGlobal('fetch', fetch);
        const push = vi.spyOn(history, 'pushState');
        const wrapper = render();
        await wrapper.get('[data-page="2"]').trigger('click');
        await wrapper.get('[data-page="3"]').trigger('click');
        expect(fetch.mock.calls[0][1].signal.aborted).toBe(true);
        second.resolve(response(snapshot(3)));
        await flushPromises();
        first.resolve(response(snapshot(2)));
        await flushPromises();
        expect(wrapper.text()).toContain('Guest 3');
        expect(wrapper.text()).not.toContain('Guest 2');
        expect(push).toHaveBeenCalledOnce();
        expect(push).toHaveBeenCalledWith({}, '', url(3));
    });

    it('replaces a server-canonicalized click and performs no request or history write for the same URL', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(response(snapshot(3, url(3)))));
        const replace = vi.spyOn(history, 'replaceState');
        const push = vi.spyOn(history, 'pushState');
        const wrapper = render();
        await wrapper.get('[data-page="2"]').trigger('click');
        await flushPromises();
        expect(replace).toHaveBeenCalledWith({}, '', url(3));
        expect(push).not.toHaveBeenCalled();
        await wrapper.get('[data-page="3"]').trigger('click');
        expect(fetch).toHaveBeenCalledOnce();
        expect(replace).toHaveBeenCalledOnce();
    });

    it('commits only the latest deferred popstate and never writes history', async () => {
        const first = deferred();
        const second = deferred();
        vi.stubGlobal('fetch', vi.fn().mockReturnValueOnce(first.promise).mockReturnValueOnce(second.promise));
        const push = vi.spyOn(history, 'pushState');
        const replace = vi.spyOn(history, 'replaceState');
        const wrapper = render();
        history.replaceState({}, '', url(2));
        dispatchEvent(new PopStateEvent('popstate'));
        history.replaceState({}, '', url(3));
        dispatchEvent(new PopStateEvent('popstate'));
        replace.mockClear();
        second.resolve(response(snapshot(3)));
        await flushPromises();
        first.resolve(response(snapshot(2)));
        await flushPromises();
        expect(wrapper.text()).toContain('Guest 3');
        expect(push).not.toHaveBeenCalled();
        expect(replace).not.toHaveBeenCalled();
    });

    it('focuses and announces success but preserves focus/data and announces invalid failure', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValueOnce(response(snapshot(2))).mockResolvedValueOnce(response({ bad: true })));
        const wrapper = render();
        await wrapper.get('[data-page="2"]').trigger('click');
        await flushPromises();
        expect(document.activeElement.id).toBe('registrations-heading');
        expect(wrapper.get('[aria-live="polite"]').text()).toBe('Página 2 / 3');
        document.body.focus();
        await wrapper.get('[data-page="3"]').trigger('click');
        await flushPromises();
        expect(wrapper.text()).toContain('Guest 2');
        expect(document.activeElement.id).toBe('registrations-heading');
        expect(wrapper.get('[aria-live="polite"]').text()).toBe('No se pudo cargar la página.');
    });

    it.each([401, 419])('makes navigation %i terminal without later commits or history writes', async status => {
        const late = deferred();
        vi.stubGlobal('fetch', vi.fn().mockResolvedValueOnce(response(null, status)).mockReturnValueOnce(late.promise));
        const push = vi.spyOn(history, 'pushState');
        const wrapper = render();
        await wrapper.get('[data-page="2"]').trigger('click');
        await flushPromises();
        expect(wrapper.text()).toContain('La sesión venció.');
        expect(wrapper.get(`a[href="${window.location.origin}/login"]`).text()).toBe('Iniciar sesión');
        await wrapper.get('[data-page="3"]').trigger('click');
        late.resolve(response(snapshot(3)));
        await flushPromises();
        expect(fetch).toHaveBeenCalledOnce();
        expect(wrapper.text()).toContain('Guest 1');
        expect(push).not.toHaveBeenCalled();
    });
});

describe('status filter navigation', () => {
    it('navigates filter links through the URL and preserves the filter across pagination and history', async () => {
        const counts = { active: 30, flagged: 1, cancelled: 0, total: 31 };
        const active = filteredSnapshot('active', { page: 1, counts, last: 2 });
        const activePageTwo = filteredSnapshot('active', { page: 2, counts, last: 2 });
        const flagged = filteredSnapshot('flagged', { page: 1, counts, last: 1 });
        const fetch = vi.fn()
            .mockResolvedValueOnce(response(active))
            .mockResolvedValueOnce(response(activePageTwo))
            .mockResolvedValueOnce(response(flagged));
        vi.stubGlobal('fetch', fetch);
        const push = vi.spyOn(history, 'pushState');
        const wrapper = render();

        await wrapper.get('[data-filter="active"]').trigger('click');
        await flushPromises();
        expect(fetch.mock.calls[0][0]).toBe(url(1, 'active'));
        expect(push).toHaveBeenLastCalledWith({}, '', url(1, 'active'));
        expect(wrapper.text()).toContain('Página 1 / 2');

        await wrapper.get('[data-page="2"]').trigger('click');
        await flushPromises();
        expect(fetch.mock.calls[1][0]).toBe(url(2, 'active'));
        expect(push).toHaveBeenLastCalledWith({}, '', url(2, 'active'));
        expect(wrapper.text()).toContain('Guest 2');

        history.replaceState({}, '', url(1, 'flagged'));
        dispatchEvent(new PopStateEvent('popstate'));
        await flushPromises();
        expect(fetch.mock.calls[2][0]).toBe(url(1, 'flagged'));
        expect(wrapper.text()).toContain('Para revisión');
        expect(push).toHaveBeenCalledTimes(2);
    });

    it('renders distinct filtered-zero and truly empty states', () => {
        const filtered = render(filteredSnapshot('flagged', {
            counts: { active: 1, flagged: 0, cancelled: 0, total: 1 },
            rows: [],
        }));
        expect(filtered.text()).toContain('No hay inscripciones con este estado.');
        expect(filtered.text()).not.toContain('Todavía no hay inscripciones.');
        filtered.unmount();
        mounted.pop();
        document.body.innerHTML = '';

        const empty = render(emptySnapshot());
        expect(empty.text()).toContain('Todavía no hay inscripciones.');
        expect(empty.text()).not.toContain('No hay inscripciones con este estado.');
    });
});

describe('status filter presentation', () => {
    const stylesheet = () => readFileSync(resolve(process.cwd(), 'resources/css/app.css'), 'utf8');
    const rule = (selector, source) => {
        const escaped = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return source.match(new RegExp(`${escaped}\\s*\\{([^}]*)\\}`))?.[1] ?? '';
    };

    it('renders a visible filter label, shared styling hook, and non-color current selection', () => {
        const wrapper = render(filteredSnapshot('active'));
        const label = wrapper.get('#registration-status-filter-label');
        expect(label.text()).toBe('Filtrar por estado');
        expect(label.classes()).toContain('registration-status-filter__label');
        const nav = wrapper.get('nav[aria-labelledby="registration-status-filter-label"]');
        expect(nav.classes()).toContain('registration-status-filter__nav');
        expect(wrapper.get('.registration-status-filter').classes()).toContain('registration-status-filter');
        const links = wrapper.findAll('.registration-status-filter__link');
        expect(links).toHaveLength(4);
        const current = links.filter(link => link.attributes('aria-current') === 'page');
        expect(current).toHaveLength(1);
        expect(current[0].text()).toBe('Activas');
        expect(current[0].attributes('href')).toBe(url(1, 'active'));
        expect(links.find(link => link.attributes('data-filter') === 'flagged').attributes('aria-current')).toBeUndefined();
    });

    it('defines shared layout, touch target, focus, and selected-state styles in the scoped stylesheet', () => {
        const source = stylesheet();
        const root = rule('.registration-status-filter', source);
        const nav = rule('.registration-status-filter__nav', source);
        const link = rule('.registration-status-filter__link', source);
        const current = rule('.registration-status-filter__link[aria-current="page"]', source);
        const focus = rule('.registration-status-filter__link:focus-visible', source);
        expect(root).toMatch(/display:\s*flex/);
        expect(root).toMatch(/flex-wrap:\s*wrap/);
        expect(root).toMatch(/gap:/);
        expect(nav).toMatch(/flex-wrap:\s*wrap/);
        expect(link).toMatch(/display:\s*inline-flex/);
        expect(link).toMatch(/min-height:\s*2\.75rem/);
        expect(link).toMatch(/border:[^;]*var\(--color-slate-300\)/);
        expect(link).toMatch(/color:[^;]*var\(--color-slate-700\)/);
        expect(current).toMatch(/font-weight:\s*600/);
        expect(current).toMatch(/border-color:[^;]*var\(--color-slate-/);
        expect(focus).toMatch(/outline:\s*2px solid/);
        expect(focus).toMatch(/outline-offset:/);
    });
});

describe('mutation and reconciliation state machine', () => {
    it('sends the selected filter with status actions and renders filtered consequences', async () => {
        const initial = filteredSnapshot('active', {
            counts: { active: 1, flagged: 1, cancelled: 0, total: 2 },
            rows: [rowFor(1, 'active')],
        });
        const after = filteredSnapshot('active', {
            counts: { active: 0, flagged: 2, cancelled: 0, total: 2 },
            rows: [],
        });
        const fetch = vi.fn().mockResolvedValueOnce(response({ snapshot: after, feedback: 'La inscripción se marcó para revisión.' }));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render(initial);

        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({ page: 1, status: 'active' });
        expect(wrapper.text()).toContain('La inscripción se marcó para revisión.');
        expect(wrapper.text()).toContain('No hay inscripciones con este estado.');
        expect(wrapper.text()).not.toContain('Todavía no hay inscripciones.');
    });

    it.each(['response', 'reconciliation'])('replaces the filtered URL when a mutation clamps the page through %s', async source => {
        const initial = filteredSnapshot('active', {
            page: 2, last: 2, counts: { active: 26, flagged: 0, cancelled: 0, total: 26 },
        });
        const after = filteredSnapshot('active', {
            counts: { active: 25, flagged: 1, cancelled: 0, total: 26 },
        });
        history.replaceState({ marker: true }, '', url(2, 'active'));
        const historyLength = history.length;
        const fetch = vi.fn();
        if (source === 'reconciliation') {
            fetch.mockRejectedValueOnce(new TypeError('offline')).mockResolvedValueOnce(response(after));
        } else {
            fetch.mockResolvedValueOnce(response({ snapshot: after, feedback: 'La inscripción se marcó para revisión.' }));
        }
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render(initial);

        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(wrapper.text()).toContain('Guest 1');
        expect(window.location.href).toBe(url(1, 'active'));
        expect(history.length).toBe(historyLength);
        expect(history.state).toEqual({ marker: true });
    });

    it('keeps the unfiltered mutation payload and browser history unchanged', async () => {
        history.replaceState({}, '', url(2));
        const fetch = vi.fn().mockResolvedValueOnce(response({ snapshot: snapshot(), feedback: 'La inscripción se marcó para revisión.' }));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render(snapshot(2));

        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({ page: 2 });
        expect(window.location.href).toBe(url(2));
    });
    it.each([200, 409])('keeps confirmed data while a %i action is pending and commits its authoritative response once', async status => {
        const pending = deferred();
        const fetch = vi.fn().mockReturnValue(pending.promise);
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render();
        await wrapper.get('form').trigger('submit');
        await wrapper.get('form').trigger('submit');
        expect(wrapper.text()).toContain('Guest 1');
        expect(fetch).toHaveBeenCalledOnce();
        pending.resolve(response({ snapshot: { ...snapshot(), rows: [{ ...snapshot().rows[0], name: 'Confirmed Guest' }] }, feedback: 'Estado confirmado.' }, status));
        await flushPromises();
        expect(wrapper.text()).toContain('Confirmed Guest');
        expect(wrapper.get('[aria-live="polite"]').text()).toBe('Estado confirmado.');
    });

    it.each([
        ['422', () => response({ errors: {} }, 422)],
        ['non-JSON response', () => ({ ok: true, status: 200, json: async () => { throw new SyntaxError('html'); } })],
        ['network loss', () => Promise.reject(new TypeError('offline'))],
    ])('reconciles %s once without repeating POST', async (label, uncertain) => {
        const fetch = vi.fn().mockImplementationOnce(uncertain).mockResolvedValueOnce(response({ ...snapshot(), rows: [{ ...snapshot().rows[0], name: 'Reconciled Guest' }] }));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render();
        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(wrapper.text()).toContain('Reconciled Guest');
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch.mock.calls.map(call => call[1].method ?? 'GET')).toEqual(['POST', 'GET']);
    });

    it('blocks after failed reconciliation, retries with GET only, then consumes the latest deferred popstate once', async () => {
        const retry = deferred();
        const deferredPage = deferred();
        const fetch = vi.fn().mockRejectedValueOnce(new TypeError('post lost')).mockRejectedValueOnce(new TypeError('get lost'))
            .mockReturnValueOnce(retry.promise).mockReturnValueOnce(deferredPage.promise);
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render();
        await wrapper.get('form').trigger('submit');
        history.replaceState({}, '', url(2)); dispatchEvent(new PopStateEvent('popstate'));
        history.replaceState({}, '', url(3)); dispatchEvent(new PopStateEvent('popstate'));
        await flushPromises();
        expect(wrapper.get('button[data-retry]').text()).toBe('Reintentar');
        await wrapper.get('button[data-retry]').trigger('click');
        retry.resolve(response(snapshot())); await flushPromises();
        deferredPage.resolve(response(snapshot(3))); await flushPromises();
        expect(wrapper.text()).toContain('Guest 3');
        expect(fetch.mock.calls.map(call => call[1].method ?? 'GET')).toEqual(['POST', 'GET', 'GET', 'GET']);
    });

    it.each([401, 419])('makes mutation %i terminal without reconciliation or data loss', async status => {
        const fetch = vi.fn().mockResolvedValue(response(null, status));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render();
        await wrapper.get('form').trigger('submit'); await flushPromises();
        expect(wrapper.text()).toContain('Guest 1');
        expect(wrapper.text()).toContain('La sesión venció.');
        expect(fetch).toHaveBeenCalledOnce();
    });

    it.each([[401, 'reconciliation'], [419, 'reconciliation'], [401, 'retry'], [419, 'retry']])('makes %s during %s terminal', async (status, stage) => {
        const fetch = vi.fn().mockRejectedValueOnce(new TypeError('post lost'));
        if (stage === 'retry') fetch.mockRejectedValueOnce(new TypeError('get lost'));
        fetch.mockResolvedValueOnce(response(null, status));
        vi.stubGlobal('fetch', fetch);
        vi.stubGlobal('confirm', vi.fn(() => true));
        const wrapper = render();
        await wrapper.get('form').trigger('submit'); await flushPromises();
        if (stage === 'retry') {
            await wrapper.get('button[data-retry]').trigger('click'); await flushPromises();
        }
        expect(wrapper.text()).toContain('La sesión venció.');
        expect(wrapper.text()).toContain('Guest 1');
    });
});
