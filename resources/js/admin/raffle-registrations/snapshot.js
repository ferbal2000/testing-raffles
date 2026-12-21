const text = value => typeof value === 'string' && value.length > 0;
const integer = value => Number.isInteger(value) && value >= 0;
const url = value => text(value);
const actionKinds = new Set(['flag', 'cancel', 'restore']);
const statuses = new Set(['active', 'flagged', 'cancelled']);
const filterValues = ['all', 'active', 'flagged', 'cancelled'];
const validFilter = filter => filter && typeof filter === 'object'
    && filterValues.includes(filter.value)
    && text(filter.label) && url(filter.url) && typeof filter.current === 'boolean';

const validAction = action => action && typeof action === 'object'
    && actionKinds.has(action.kind)
    && ['label', 'confirm', 'url'].every(key => text(action[key]))
    && action.method === 'POST';

const validRow = row => row && typeof row === 'object'
    && integer(row.id) && row.id > 0
    && ['name', 'email', 'statusLabel', 'createdAt', 'linkedAccountLabel'].every(key => text(row[key]))
    && statuses.has(row.status)
    && typeof row.linkedAccount === 'boolean'
    && Array.isArray(row.actions) && row.actions.every(validAction);

export function validateSnapshot(value, raffleId) {
    if (!value || typeof value !== 'object' || value.version !== 1 || value.raffleId !== raffleId
        || !filterValues.includes(value.filter)
        || !Array.isArray(value.rows) || !value.rows.every(validRow)
        || !Array.isArray(value.filters) || value.filters.length !== filterValues.length
        || !value.filters.every(validFilter)
        || !filterValues.every(filterValue => value.filters.some(filter => filter.value === filterValue))
        || value.filters.filter(filter => filter.current).length !== 1
        || !value.filters.some(filter => filter.current && filter.value === value.filter)) return null;
    if (value.filter !== 'all' && value.rows.some(row => row.status !== value.filter)) return null;
    const { counts, pagination, copy } = value;
    if (!counts || !['active', 'flagged', 'cancelled', 'total'].every(key => integer(counts[key]))
        || counts.active + counts.flagged + counts.cancelled !== counts.total) return null;
    const filteredTotal = value.filter === 'all' ? counts.total : counts[value.filter];
    if (!pagination || !integer(pagination.current) || pagination.current < 1
        || !integer(pagination.last) || pagination.last < pagination.current
        || pagination.perPage !== 25 || pagination.total !== filteredTotal
        || !url(pagination.canonicalUrl) || !Array.isArray(pagination.links)
        || !pagination.links.some(link => link.current && link.page === pagination.current)
        || !pagination.links.every(link => link && integer(link.page) && link.page > 0
            && link.page <= pagination.last && url(link.url) && typeof link.current === 'boolean')) return null;
    if (!url(value.loginUrl) || !copy
        || !['paginationLabel', 'page', 'navigationError', 'mutationError', 'reconciliationError', 'retryLabel', 'sessionExpired', 'loginLabel', 'filterLabel'].every(key => text(copy[key]))
        || !copy.summary || !['active', 'flagged', 'cancelled', 'total'].every(key => text(copy.summary[key]))
        || ['emptyTitle', 'emptyDescription'].some(key => copy[key] !== undefined && !text(copy[key]))
        || (value.rows.length === 0 && !['emptyTitle', 'emptyDescription'].every(key => text(copy[key])))) return null;
    return value;
}
