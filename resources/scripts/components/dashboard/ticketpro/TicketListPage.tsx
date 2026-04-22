import React, { useEffect, useState } from 'react';
import { useHistory, useLocation } from 'react-router-dom';
import http from '@/api/http';
import TicketCreatePage from './TicketCreatePage';
import TicketDetailPage from './TicketDetailPage';
import PageContentBlock from '@/components/elements/PageContentBlock';
import Spinner from '@/components/elements/Spinner';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faTicketAlt,
    faPlus,
    faSearch,
    faFilter,
    faChevronLeft,
    faChevronRight,
    faExclamationCircle,
} from '@fortawesome/free-solid-svg-icons';
import { useTranslation } from 'react-i18next';

interface Ticket {
    id: number;
    subject: string;
    priority: string;
    department_name: string;
    status_name: string;
    status_color: string;
    is_closed_state: boolean;
    created_at: string;
    updated_at: string;
}

interface StatusOption {
    id: number;
    name: string;
    color: string;
}

interface TicketsResponse {
    tickets: {
        data: Ticket[];
        current_page: number;
        last_page: number;
        total: number;
    };
    stats: {
        open: number;
        total: number;
    };
    statuses: StatusOption[];
}

const priorityColors: Record<string, string> = {
    low: 'bg-gray-500',
    medium: 'bg-blue-500',
    high: 'bg-yellow-500',
    critical: 'bg-red-500',
};

export default () => {
    const location = useLocation();
    const queryParams = new URLSearchParams(location.search);

    // Route to sub-views based on query params
    if (queryParams.get('action') === 'create') {
        return <TicketCreatePage />;
    }
    if (queryParams.get('id')) {
        return <TicketDetailPage />;
    }

    return <TicketList />;
};

const TicketList = () => {
    const { t } = useTranslation('dashboard/tickets');
    const history = useHistory();
    const [data, setData] = useState<TicketsResponse | null>(null);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [statusFilter, setStatusFilter] = useState('');
    const [priorityFilter, setPriorityFilter] = useState('');
    const [search, setSearch] = useState('');

    const fetchTickets = (p: number = 1) => {
        setLoading(true);
        const params = new URLSearchParams();
        params.append('page', String(p));
        if (statusFilter) params.append('status_id', statusFilter);
        if (priorityFilter) params.append('priority', priorityFilter);
        if (search) params.append('search', search);

        http.get('/api/client/account/ticketpro/tickets?' + params.toString())
            .then((response) => {
                setData(response.data);
            })
            .catch(() => {})
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        fetchTickets(page);
    }, [page, statusFilter, priorityFilter]);

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        setPage(1);
        fetchTickets(1);
    };

    if (loading && !data) {
        return (
            <PageContentBlock title={t('title')}>
                <div className="flex justify-center items-center h-64">
                    <Spinner size="large" />
                </div>
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={t('title')}>
            {/* Header */}
            <div className="rounded-lg p-6 mb-6">
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <div className="bg-white/20 rounded-full p-4">
                            <FontAwesomeIcon icon={faTicketAlt} className="w-8 h-8 text-white" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-white">{t('support_tickets')}</h1>
                            <p className="text-blue-100">{t('manage_requests')}</p>
                        </div>
                    </div>
                    <button
                        onClick={() => history.push('/tickets?action=create')}
                        className="bg-white/20 hover:bg-white/30 text-white font-semibold py-3 px-6 rounded-lg transition-colors flex items-center gap-2"
                    >
                        <FontAwesomeIcon icon={faPlus} />
                        {t('new_ticket')}
                    </button>
                </div>
                {data && (
                    <div className="mt-4 flex items-center gap-4">
                        <div className="bg-white/10 rounded-lg px-4 py-2">
                            <span className="text-blue-100 text-sm">{t('open')}:</span>
                            <span className="text-white font-bold ml-2">{data.stats.open}</span>
                        </div>
                        <div className="bg-white/10 rounded-lg px-4 py-2">
                            <span className="text-blue-100 text-sm">{t('total')}:</span>
                            <span className="text-white font-bold ml-2">{data.stats.total}</span>
                        </div>
                    </div>
                )}
            </div>

            {/* Filters */}
            <div className="rounded-lg p-4 mb-6 flex flex-wrap gap-4 items-center">
                <div className="flex items-center gap-2">
                    <FontAwesomeIcon icon={faFilter} className="text-neutral-400" />
                    <select
                        value={statusFilter}
                        onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}
                        className="bg-neutral-700 border border-neutral-600 text-white rounded px-3 py-2 text-sm"
                    >
                        <option value="">{t('all_statuses')}</option>
                        {data?.statuses.map((s) => (
                            <option key={s.id} value={s.id}>{s.name}</option>
                        ))}
                    </select>
                    <select
                        value={priorityFilter}
                        onChange={(e) => { setPriorityFilter(e.target.value); setPage(1); }}
                        className="bg-neutral-700 border border-neutral-600 text-white rounded px-3 py-2 text-sm"
                    >
                        <option value="">{t('all_priorities')}</option>
                        <option value="low">{t('priority.low')}</option>
                        <option value="medium">{t('priority.medium')}</option>
                        <option value="high">{t('priority.high')}</option>
                        <option value="critical">{t('priority.critical')}</option>
                    </select>
                </div>
                <form onSubmit={handleSearch} className="flex items-center gap-2 ml-auto">
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={t('search_placeholder')}
                        className="bg-neutral-700 border border-neutral-600 text-white rounded px-3 py-2 text-sm placeholder-neutral-400"
                    />
                    <button type="submit" className="bg-blue-600 hover:bg-blue-500 text-white px-3 py-2 rounded text-sm">
                        <FontAwesomeIcon icon={faSearch} />
                    </button>
                </form>
            </div>

            {/* Ticket List */}
            {loading ? (
                <div className="flex justify-center py-8">
                    <Spinner size="large" />
                </div>
            ) : data && data.tickets.data.length > 0 ? (
                <div className="space-y-3">
                    {data.tickets.data.map((ticket) => (
                        <div
                            key={ticket.id}
                            onClick={() => history.push(`/tickets?id=${ticket.id}`)}
                            className="hover:bg-neutral-750 border border-neutral-700 hover:border-neutral-600 rounded-lg p-4 cursor-pointer transition-all"
                        >
                            <div className="flex items-center justify-between">
                                <div className="flex-1">
                                    <div className="flex items-center gap-3 mb-1">
                                        <span
                                            className="inline-block w-3 h-3 rounded-full"
                                            style={{ backgroundColor: ticket.status_color }}
                                        />
                                        <h3 className="text-white font-medium">{ticket.subject}</h3>
                                    </div>
                                    <div className="flex items-center gap-4 text-sm text-neutral-400">
                                        <span>#{ticket.id}</span>
                                        <span>{ticket.department_name}</span>
                                        <span className={`text-xs px-2 py-0.5 rounded ${priorityColors[ticket.priority]} text-white`}>
                                            {t(`priority.${ticket.priority}`)}
                                        </span>
                                    </div>
                                </div>
                                <div className="text-right text-sm text-neutral-400">
                                    <span
                                        className="inline-block px-2 py-1 rounded text-xs text-white"
                                        style={{ backgroundColor: ticket.status_color }}
                                    >
                                        {ticket.status_name}
                                    </span>
                                    <div className="mt-1">{new Date(ticket.updated_at).toLocaleDateString('en-US')}</div>
                                </div>
                            </div>
                        </div>
                    ))}

                    {/* Pagination */}
                    {data.tickets.last_page > 1 && (
                        <div className="flex justify-center items-center gap-4 pt-4">
                            <button
                                onClick={() => setPage(Math.max(1, page - 1))}
                                disabled={page <= 1}
                                className="bg-neutral-700 hover:bg-neutral-600 disabled:opacity-50 text-white px-3 py-2 rounded"
                            >
                                <FontAwesomeIcon icon={faChevronLeft} />
                            </button>
                            <span className="text-neutral-400 text-sm">
                                {t('page_info', { current: data.tickets.current_page, last: data.tickets.last_page })}
                            </span>
                            <button
                                onClick={() => setPage(Math.min(data.tickets.last_page, page + 1))}
                                disabled={page >= data.tickets.last_page}
                                className="bg-neutral-700 hover:bg-neutral-600 disabled:opacity-50 text-white px-3 py-2 rounded"
                            >
                                <FontAwesomeIcon icon={faChevronRight} />
                            </button>
                        </div>
                    )}
                </div>
            ) : (
                <div className="rounded-lg p-8 text-center">
                    <FontAwesomeIcon icon={faExclamationCircle} className="w-16 h-16 mx-auto text-neutral-500 mb-4" />
                    <h2 className="text-xl font-semibold text-white mb-2">{t('no_tickets')}</h2>
                    <p className="text-neutral-400 mb-4">{t('no_tickets_desc')}</p>
                    <button
                        onClick={() => history.push('/tickets?action=create')}
                        className="bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-6 rounded-lg transition-colors"
                    >
                        <FontAwesomeIcon icon={faPlus} className="mr-2" />
                        {t('create_first')}
                    </button>
                </div>
            )}
        </PageContentBlock>
    );
};
