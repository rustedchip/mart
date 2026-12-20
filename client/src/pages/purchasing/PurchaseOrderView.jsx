import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Ban, CheckCheck, Mail, PackageCheck, Pencil, Printer, Trash2 } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { formatDate, formatMoney, getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import Field from '../../components/ui/Field';
import { useConfirm } from '../../components/ui/ConfirmAlert';
import { statusTone } from './statusTone';

const num = (v) => Number(v) || 0;

export default function PurchaseOrderView() {
    const { t } = useI18n();
    const { id } = useParams();
    const navigate = useNavigate();
    const { confirm, confirmElement } = useConfirm();
    const [po, setPo] = useState(null);
    const [message, setMessage] = useState('');
    const [messageTone, setMessageTone] = useState('success');
    const [busy, setBusy] = useState(false);
    const [receiving, setReceiving] = useState(false);
    const [emailing, setEmailing] = useState(false);
    const [receiveRows, setReceiveRows] = useState({});
    const [receiveNotes, setReceiveNotes] = useState('');
    const [overDelivery, setOverDelivery] = useState(false);
    const [receiveErrors, setReceiveErrors] = useState({});
    const [emailSubject, setEmailSubject] = useState('');
    const [emailMessage, setEmailMessage] = useState('');

    const notify = (text, tone = 'success') => {
        setMessage(text);
        setMessageTone(tone);
    };

    const load = () =>
        api.get(`/purchase-orders/${id}`)
            .then(({ data }) => setPo(data.data))
            .catch((err) => notify(getApiError(err), 'error'));

    useEffect(() => {
        load();
    }, [id]);

    const run = async (fn) => {
        setBusy(true);
        try {
            await fn();
        } catch (err) {
            notify(getApiError(err), 'error');
        } finally {
            setBusy(false);
        }
    };

    const doAction = (url, method = 'put') =>
        run(async () => {
            const { data } = await api[method](url);
            notify(data.message);
            if (data.data && data.data.id) setPo(data.data);
            else await load();
        });

    const handleSend = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('purchasing.view.send_confirm'),
            confirmLabel: t('purchasing.view.send'),
            cancelLabel: t('common.cancel'),
        });
        if (ok) doAction(`/purchase-orders/${id}/send`);
    };

    const handleCancel = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('purchasing.view.cancel_confirm'),
            confirmLabel: t('purchasing.view.cancel_order'),
            cancelLabel: t('common.cancel'),
        });
        if (ok) doAction(`/purchase-orders/${id}/cancel`);
    };

    const handleClose = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('purchasing.view.close_confirm'),
            confirmLabel: t('purchasing.view.close'),
            cancelLabel: t('common.cancel'),
        });
        if (ok) doAction(`/purchase-orders/${id}/close`);
    };

    const handleDelete = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('purchasing.view.delete_confirm', { number: po.po_number }),
            confirmLabel: t('common.delete'),
            cancelLabel: t('common.cancel'),
        });
        if (!ok) return;
        run(async () => {
            await api.delete(`/purchase-orders/${id}`);
            navigate('/purchasing/orders');
        });
    };

    const handlePrint = () =>
        run(async () => {
            const { data } = await api.get(`/purchase-orders/${id}/print`, { responseType: 'blob' });
            const url = window.URL.createObjectURL(data);
            window.open(url, '_blank');
            setTimeout(() => window.URL.revokeObjectURL(url), 30000);
        });

    const openReceive = () => {
        const rows = {};
        po.items
            .filter((i) => i.status !== 'cancelled' && num(i.outstanding_qty) > 0)
            .forEach((i) => {
                rows[i.id] = { qty: String(num(i.outstanding_qty)), cost: String(i.estimated_unit_cost) };
            });
        setReceiveRows(rows);
        setReceiveNotes('');
        setOverDelivery(false);
        setReceiveErrors({});
        setReceiving(true);
    };

    const submitReceive = async (e) => {
        e.preventDefault();
        const rows = Object.entries(receiveRows)
            .filter(([, r]) => Number(r.qty) > 0)
            .map(([itemId, r]) => ({
                purchase_order_item_id: Number(itemId),
                received_qty: Number(r.qty),
                actual_unit_cost: Number(r.cost),
            }));

        if (rows.length === 0) {
            notify(t('purchasing.view.receive_nothing'), 'error');
            return;
        }

        setBusy(true);
        setReceiveErrors({});
        try {
            const { data } = await api.post(`/purchase-orders/${id}/receive`, {
                items: rows,
                notes: receiveNotes || null,
                confirm_over_delivery: overDelivery,
            });
            notify(data.message);
            setPo(data.data);
            setReceiving(false);
        } catch (err) {
            if (err.response && err.response.status === 422 && err.response.data.errors) {
                notify(err.response.data.message || t('purchasing.view.receive_check'), 'error');
                const flat = {};
                Object.entries(err.response.data.errors).forEach(([k, v]) => {
                    flat[k] = v[0];
                });
                setReceiveErrors(flat);
            } else {
                notify(getApiError(err), 'error');
            }
        } finally {
            setBusy(false);
        }
    };

    const submitEmail = (e) => {
        e.preventDefault();
        run(async () => {
            const body = {};
            if (emailSubject) body.subject = emailSubject;
            if (emailMessage) body.message = emailMessage;
            const { data } = await api.post(`/purchase-orders/${id}/email`, body);
            notify(data.message);
            setPo(data.data);
            setEmailing(false);
        });
    };

    if (!po) {
        return <div className="text-sm text-slate-400">{t('common.loading')}</div>;
    }

    const status = po.status;
    const canEdit = status === 'draft';
    const canSend = status === 'draft';
    const canCancel = status === 'draft' || status === 'sent';
    const canReceive = status === 'sent' || status === 'partially_received';
    const canClose = status === 'partially_received' || status === 'received';
    const canEmail = status === 'draft' || status === 'sent';
    const canDelete = status === 'draft';

    return (
        <div className="space-y-6">
            {confirmElement}

            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div className="flex items-center gap-3">
                        <h1 className="font-mono text-2xl font-bold tracking-tight text-slate-900">{po.po_number}</h1>
                        <Badge tone={statusTone(status)} solid>{t(`purchasing.status.${status}`)}</Badge>
                    </div>
                    <p className="mt-1 text-sm text-slate-500">
                        {po.supplier ? po.supplier.name : ''} · {formatDate(po.order_date)}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Link to="/purchasing/orders"><Button variant="secondary">{t('common.back')}</Button></Link>
                    {canEdit && <Link to={`/purchasing/orders/${id}/edit`}><Button variant="secondary"><Pencil className="h-4 w-4" />{t('common.edit')}</Button></Link>}
                    <Button variant="secondary" onClick={handlePrint} loading={busy}><Printer className="h-4 w-4" />{t('purchasing.view.print')}</Button>
                    {canEmail && <Button variant="secondary" onClick={() => setEmailing((v) => !v)}><Mail className="h-4 w-4" />{t('purchasing.view.email')}</Button>}
                    {canSend && <Button onClick={handleSend} disabled={busy}><CheckCheck className="h-4 w-4" />{t('purchasing.view.send')}</Button>}
                    {canReceive && <Button onClick={openReceive} disabled={busy}><PackageCheck className="h-4 w-4" />{t('purchasing.view.receive')}</Button>}
                    {canClose && <Button variant="secondary" onClick={handleClose} disabled={busy}>{t('purchasing.view.close')}</Button>}
                    {canCancel && <Button variant="danger" onClick={handleCancel} disabled={busy}><Ban className="h-4 w-4" />{t('purchasing.view.cancel_order')}</Button>}
                    {canDelete && <Button variant="danger" onClick={handleDelete} disabled={busy}><Trash2 className="h-4 w-4" />{t('common.delete')}</Button>}
                </div>
            </div>

            {message && <Alert tone={messageTone}>{message}</Alert>}

            {emailing && (
                <Card className="p-6">
                    <form onSubmit={submitEmail} className="grid gap-4 md:grid-cols-2">
                        <Field label={t('purchasing.view.email_subject')} hint={t('purchasing.view.email_subject_hint')}>
                            <Input value={emailSubject} onChange={(e) => setEmailSubject(e.target.value)} />
                        </Field>
                        <Field label={t('purchasing.view.email_message')}>
                            <Input value={emailMessage} onChange={(e) => setEmailMessage(e.target.value)} />
                        </Field>
                        <div className="md:col-span-2 flex justify-end gap-3">
                            <Button type="button" variant="secondary" onClick={() => setEmailing(false)}>{t('common.cancel')}</Button>
                            <Button type="submit" loading={busy}><Mail className="h-4 w-4" />{t('purchasing.view.email_send')}</Button>
                        </div>
                    </form>
                </Card>
            )}

            {receiving && (
                <Card className="p-6">
                    <form onSubmit={submitReceive} className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">{t('purchasing.view.receive_title')}</h2>
                            <p className="text-xs text-slate-500">{t('purchasing.view.receive_hint')}</p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-left text-sm">
                                <thead className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-4">{t('purchasing.view.col_product')}</th>
                                        <th className="py-2 pr-4 text-right">{t('purchasing.view.col_outstanding')}</th>
                                        <th className="py-2 pr-4">{t('purchasing.view.receive_qty')}</th>
                                        <th className="py-2">{t('purchasing.view.receive_cost')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {Object.keys(receiveRows).map((itemId) => {
                                        const item = po.items.find((i) => String(i.id) === itemId);
                                        const row = receiveRows[itemId];
                                        const index = po.items.findIndex((i) => String(i.id) === itemId);
                                        const qtyError = receiveErrors[`items.${index}.received_qty`] || receiveErrors[`items.${index}.purchase_order_item_id`];
                                        const over = Number(row.qty) > num(item.outstanding_qty);
                                        return (
                                            <tr key={itemId} className="border-t border-slate-100">
                                                <td className="py-2 pr-4 font-medium text-slate-800">{item.name}</td>
                                                <td className="py-2 pr-4 text-right text-slate-600">{num(item.outstanding_qty)}</td>
                                                <td className="py-2 pr-4">
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        step="0.001"
                                                        className="w-32"
                                                        value={row.qty}
                                                        invalid={!!qtyError}
                                                        onChange={(e) => setReceiveRows((r) => ({ ...r, [itemId]: { ...r[itemId], qty: e.target.value } }))}
                                                    />
                                                    {qtyError && <p className="mt-1 text-xs text-red-600">{qtyError}</p>}
                                                </td>
                                                <td className="py-2">
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        className="w-32"
                                                        value={row.cost}
                                                        onChange={(e) => setReceiveRows((r) => ({ ...r, [itemId]: { ...r[itemId], cost: e.target.value } }))}
                                                    />
                                                    {over && <p className="mt-1 text-xs text-amber-600">{t('purchasing.view.over_warning')}</p>}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" checked={overDelivery} onChange={(e) => setOverDelivery(e.target.checked)} />
                            {t('purchasing.view.confirm_over_delivery')}
                        </label>
                        <Field label={t('purchasing.view.receive_notes')}>
                            <Input value={receiveNotes} onChange={(e) => setReceiveNotes(e.target.value)} />
                        </Field>
                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="secondary" onClick={() => setReceiving(false)}>{t('common.cancel')}</Button>
                            <Button type="submit" loading={busy}><PackageCheck className="h-4 w-4" />{t('purchasing.view.receive_submit')}</Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('purchasing.view.col_product')}</th>
                                <th className="px-6 py-3">{t('purchasing.view.col_barcode')}</th>
                                <th className="px-6 py-3 text-right">{t('purchasing.view.col_ordered')}</th>
                                <th className="px-6 py-3 text-right">{t('purchasing.view.col_received')}</th>
                                <th className="px-6 py-3 text-right">{t('purchasing.view.col_outstanding')}</th>
                                <th className="px-6 py-3 text-right">{t('purchasing.view.col_cost')}</th>
                                <th className="px-6 py-3 text-right">{t('purchasing.view.col_line_total')}</th>
                                <th className="px-6 py-3">{t('purchasing.orders.col_status')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {po.items.map((i) => {
                                const lineTotal = num(i.ordered_qty) * Number(i.estimated_unit_cost) * (1 + Number(i.tax_rate) / 100);
                                return (
                                    <tr key={i.id} className={`border-b border-slate-100 last:border-0 ${i.status === 'cancelled' ? 'text-slate-400 line-through' : ''}`}>
                                        <td className="px-6 py-3 text-sm font-medium text-slate-800">
                                            {i.name}
                                            {!i.product_id && <span className="ml-2 text-xs text-sky-600">{t('purchasing.view.new_product')}</span>}
                                        </td>
                                        <td className="px-6 py-3 font-mono text-xs text-slate-500">{i.barcode || '—'}</td>
                                        <td className="px-6 py-3 text-right text-sm">{num(i.ordered_qty)}</td>
                                        <td className="px-6 py-3 text-right text-sm">{num(i.received_qty)}</td>
                                        <td className="px-6 py-3 text-right text-sm">{num(i.outstanding_qty)}</td>
                                        <td className="px-6 py-3 text-right text-sm">{formatMoney(i.estimated_unit_cost)}</td>
                                        <td className="px-6 py-3 text-right text-sm">{formatMoney(lineTotal)}</td>
                                        <td className="px-6 py-3 text-sm text-slate-600">{t(`purchasing.line_status.${i.status}`)}</td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
                <div className="flex justify-end border-t border-slate-200 px-6 py-4">
                    <div className="w-full max-w-xs space-y-1 text-sm">
                        <div className="flex justify-between text-slate-600"><span>{t('purchasing.view.totals_subtotal')}</span><span>{formatMoney(po.totals.estimated_subtotal)}</span></div>
                        <div className="flex justify-between text-slate-600"><span>{t('purchasing.view.totals_tax')}</span><span>{formatMoney(po.totals.estimated_tax)}</span></div>
                        <div className="flex justify-between border-t border-slate-200 pt-1 font-semibold text-slate-900"><span>{t('purchasing.view.totals_total')}</span><span>{formatMoney(po.totals.estimated_total)}</span></div>
                    </div>
                </div>
            </Card>

            {po.notes && (
                <Card className="p-6">
                    <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{t('purchasing.form.notes')}</p>
                    <p className="mt-1 text-sm text-slate-700">{po.notes}</p>
                </Card>
            )}
        </div>
    );
}
