import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Eye, Plus } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { formatDate, getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import Pagination from '../../components/ui/Pagination';
import { statusTone } from './statusTone';

const STATUSES = ['draft', 'sent', 'partially_received', 'received', 'closed', 'cancelled'];

export default function PurchaseOrdersList() {
    const { t } = useI18n();
    const [data, setData] = useState(null);
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('');
    const [page, setPage] = useState(1);
    const [error, setError] = useState('');

    useEffect(() => {
        const params = { page };
        if (search) params.search = search;
        if (status) params.status = status;
        api.get('/purchase-orders', { params })
            .then(({ data }) => setData(data.data))
            .catch((err) => setError(getApiError(err)));
    }, [search, status, page]);

    const orders = data ? data.data : [];

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">{t('purchasing.orders.title')}</h1>
                    <p className="mt-1 text-sm text-slate-500">{t('purchasing.orders.subtitle')}</p>
                </div>
                <Link to="/purchasing/orders/create">
                    <Button>
                        <Plus className="h-4 w-4" />
                        {t('purchasing.orders.new')}
                    </Button>
                </Link>
            </div>

            {error && <Alert tone="error">{error}</Alert>}

            <Card className="grid gap-3 p-4 md:grid-cols-2">
                <Input
                    placeholder={t('purchasing.orders.search_placeholder')}
                    value={search}
                    onChange={(e) => {
                        setPage(1);
                        setSearch(e.target.value);
                    }}
                />
                <select
                    value={status}
                    onChange={(e) => {
                        setPage(1);
                        setStatus(e.target.value);
                    }}
                    className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                >
                    <option value="">{t('purchasing.orders.all_statuses')}</option>
                    {STATUSES.map((s) => (
                        <option key={s} value={s}>{t(`purchasing.status.${s}`)}</option>
                    ))}
                </select>
            </Card>

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('purchasing.orders.col_number')}</th>
                                <th className="px-6 py-3">{t('purchasing.orders.col_supplier')}</th>
                                <th className="px-6 py-3">{t('purchasing.orders.col_date')}</th>
                                <th className="px-6 py-3">{t('purchasing.orders.col_status')}</th>
                                <th className="px-6 py-3 text-right">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.map((po) => (
                                <tr key={po.id} className="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                                    <td className="px-6 py-3 font-mono text-sm font-semibold text-slate-800">{po.po_number}</td>
                                    <td className="px-6 py-3 text-sm text-slate-600">{po.supplier ? po.supplier.name : '—'}</td>
                                    <td className="px-6 py-3 text-sm text-slate-500">{formatDate(po.order_date)}</td>
                                    <td className="px-6 py-3">
                                        <Badge tone={statusTone(po.status)}>{t(`purchasing.status.${po.status}`)}</Badge>
                                    </td>
                                    <td className="px-6 py-3 text-right">
                                        <Link to={`/purchasing/orders/${po.id}`}>
                                            <Button size="sm" variant="secondary">
                                                <Eye className="h-3.5 w-3.5" />
                                                {t('common.view')}
                                            </Button>
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {data && orders.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-400">{t('common.nothing_found')}</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>
            <Pagination paginator={data} onChangePage={setPage} />
        </div>
    );
}
