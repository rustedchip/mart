import React, { useEffect, useState } from 'react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { useAuth } from '../../auth/AuthContext';
import { getApiError } from '../../utils/format';
import Alert from '../ui/Alert';
import { useConfirm } from '../ui/ConfirmAlert';

export default function InvoicePriceListSelect({ invoice, onChanged }) {
    const { t } = useI18n();
    const { isAdmin } = useAuth();
    const { confirm, confirmElement } = useConfirm();
    const [options, setOptions] = useState([]);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [tone, setTone] = useState('success');

    const paid = Number(invoice.total) > 0 && Number(invoice.balance) <= 0.005;
    const locked = paid && !isAdmin;

    useEffect(() => {
        api.get('/pricing/options')
            .then(({ data }) => setOptions(data.data))
            .catch(() => setOptions([]));
    }, []);

    const send = async (listId, confirmed) => {
        setBusy(true);
        setMessage('');
        try {
            const { data } = await api.put(`/invoices/${invoice.id}/price-list`, {
                price_list_id: listId,
                confirm: confirmed,
            });
            setTone('success');
            setMessage(data.message);
            onChanged && onChanged(data.data.invoice);
        } catch (err) {
            if (err.response && err.response.status === 409 && err.response.data.data && err.response.data.data.requires_confirmation) {
                const ok = await confirm({
                    title: t('common.confirm_title'),
                    message: err.response.data.message,
                    confirmLabel: t('pricing.invoice_list_confirm'),
                    cancelLabel: t('common.cancel'),
                });
                if (ok) await send(listId, true);
            } else {
                setTone('error');
                setMessage(getApiError(err));
            }
        } finally {
            setBusy(false);
        }
    };

    const onSelect = (e) => {
        const value = Number(e.target.value);
        if (!value || value === invoice.price_list_id) return;
        send(value, false);
    };

    return (
        <div className="space-y-2">
            {confirmElement}
            <div className="flex flex-wrap items-center gap-3">
                <label htmlFor="invoice-price-list" className="text-sm font-medium text-slate-700">
                    {t('pricing.invoice_list')}
                </label>
                <select
                    id="invoice-price-list"
                    value={invoice.price_list_id || ''}
                    onChange={onSelect}
                    disabled={locked || busy || options.length === 0}
                    className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 disabled:opacity-60"
                >
                    {!invoice.price_list_id && <option value="">{t('pricing.standard_option')}</option>}
                    {options.map((o) => (
                        <option key={o.id} value={o.id}>
                            {o.name}{o.is_default ? ` (${t('pricing.lists.default')})` : ''}
                        </option>
                    ))}
                </select>
                {locked && <span className="text-xs text-slate-500">{t('pricing.invoice_list_locked')}</span>}
            </div>
            <p className="text-xs text-slate-400">{t('pricing.invoice_list_hint')}</p>
            {message && <Alert tone={tone}>{message}</Alert>}
        </div>
    );
}
