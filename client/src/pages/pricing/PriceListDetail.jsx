import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Plus, Search, Trash2 } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { formatMoney, getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import Field from '../../components/ui/Field';
import ProductPicker from '../../components/inventory/ProductPicker';
import { useConfirm } from '../../components/ui/ConfirmAlert';

const TYPE_SUGGESTIONS = ['default', 'card', 'wholesale', 'group', 'employee'];
const EMPTY_ITEM = { price: '', valid_from: '', valid_to: '' };

export default function PriceListDetail() {
    const { t } = useI18n();
    const { id } = useParams();
    const navigate = useNavigate();
    const { confirm, confirmElement } = useConfirm();
    const [list, setList] = useState(null);
    const [header, setHeader] = useState({ name: '', type: 'group', is_active: true, is_default: false });
    const [product, setProduct] = useState(null);
    const [item, setItem] = useState(EMPTY_ITEM);
    const [pickerOpen, setPickerOpen] = useState(false);
    const [message, setMessage] = useState('');
    const [tone, setTone] = useState('success');
    const [errors, setErrors] = useState({});
    const [busy, setBusy] = useState(false);

    const notify = (text, t2 = 'success') => {
        setMessage(text);
        setTone(t2);
    };

    const load = () =>
        api.get(`/price-lists/${id}`)
            .then(({ data }) => {
                setList(data.data);
                setHeader({
                    name: data.data.name,
                    type: data.data.type,
                    is_active: !!data.data.is_active,
                    is_default: !!data.data.is_default,
                });
            })
            .catch((err) => notify(getApiError(err), 'error'));

    useEffect(() => {
        load();
    }, [id]);

    const saveHeader = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            const { data } = await api.put(`/price-lists/${id}`, header);
            notify(data.message);
            load();
        } catch (err) {
            notify(getApiError(err), 'error');
        } finally {
            setBusy(false);
        }
    };

    const addItem = async (e) => {
        e.preventDefault();
        if (!product) {
            notify(t('pricing.detail.pick_product'), 'error');
            return;
        }
        setBusy(true);
        setErrors({});
        try {
            const body = {
                product_id: product.id,
                price: Number(item.price),
                valid_from: item.valid_from || null,
                valid_to: item.valid_to || null,
            };
            const { data } = await api.post(`/price-lists/${id}/items`, body);
            notify(data.message);
            setProduct(null);
            setItem(EMPTY_ITEM);
            load();
        } catch (err) {
            if (err.response && err.response.status === 422) {
                setErrors(Object.fromEntries(Object.entries(err.response.data.errors || {}).map(([k, v]) => [k, v[0]])));
            } else {
                notify(getApiError(err), 'error');
            }
        } finally {
            setBusy(false);
        }
    };

    const removeItem = async (row) => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('pricing.detail.remove_confirm', { name: row.product.name }),
            confirmLabel: t('common.delete'),
            cancelLabel: t('common.cancel'),
        });
        if (!ok) return;
        try {
            const { data } = await api.delete(`/price-list-items/${row.id}`);
            notify(data.message);
            load();
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    const deleteList = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('pricing.detail.delete_confirm', { name: list.name }),
            confirmLabel: t('common.delete'),
            cancelLabel: t('common.cancel'),
        });
        if (!ok) return;
        try {
            await api.delete(`/price-lists/${id}`);
            navigate('/pricing/lists');
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    if (!list) {
        return <div className="text-sm text-slate-400">{message || t('common.loading')}</div>;
    }

    return (
        <div className="space-y-6">
            {confirmElement}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">{list.name}</h1>
                    <p className="mt-1 text-sm text-slate-500">{list.type}{list.is_default ? ` · ${t('pricing.lists.default')}` : ''}</p>
                </div>
                <div className="flex gap-2">
                    <Link to="/pricing/lists"><Button variant="secondary">{t('common.back')}</Button></Link>
                    {!list.is_default && <Button variant="danger" onClick={deleteList}><Trash2 className="h-4 w-4" />{t('common.delete')}</Button>}
                </div>
            </div>

            {message && <Alert tone={tone}>{message}</Alert>}

            <Card className="p-6">
                <form onSubmit={saveHeader} className="grid gap-4 md:grid-cols-4">
                    <Field label={t('common.name')} htmlFor="pld-name">
                        <Input id="pld-name" value={header.name} onChange={(e) => setHeader({ ...header, name: e.target.value })} />
                    </Field>
                    <Field label={t('pricing.lists.type')} hint={t('pricing.lists.type_hint')} htmlFor="pld-type">
                        <Input id="pld-type" list="pld-type-options" value={header.type} onChange={(e) => setHeader({ ...header, type: e.target.value })} />
                        <datalist id="pld-type-options">
                            {TYPE_SUGGESTIONS.map((tp) => (
                                <option key={tp} value={tp} />
                            ))}
                        </datalist>
                    </Field>
                    <label className="flex items-center gap-2 self-end pb-2 text-sm text-slate-700">
                        <input type="checkbox" checked={header.is_active} onChange={(e) => setHeader({ ...header, is_active: e.target.checked })} />
                        {t('pricing.lists.active')}
                    </label>
                    <div className="flex items-end justify-end">
                        <Button type="submit" loading={busy}>{t('common.save_changes')}</Button>
                    </div>
                </form>
            </Card>

            <Card className="p-6">
                <h2 className="mb-4 text-sm font-semibold text-slate-900">{t('pricing.detail.add_price')}</h2>
                <form onSubmit={addItem} className="grid gap-4 md:grid-cols-12">
                    <div className="md:col-span-4">
                        <label className="mb-1.5 block text-sm font-medium text-slate-700">{t('pricing.detail.product')}</label>
                        <div className="flex gap-2">
                            <div className="flex-1 truncate rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {product ? product.name : t('pricing.detail.no_product')}
                            </div>
                            <Button type="button" variant="secondary" onClick={() => setPickerOpen(true)}>
                                <Search className="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                    <div className="md:col-span-2">
                        <Field label={t('pricing.detail.price')} error={errors.price} htmlFor="pld-price">
                            <Input id="pld-price" type="number" min="0" step="0.01" value={item.price} onChange={(e) => setItem({ ...item, price: e.target.value })} invalid={!!errors.price} />
                        </Field>
                    </div>
                    <div className="md:col-span-2">
                        <Field label={t('pricing.detail.valid_from')} error={errors.valid_from} htmlFor="pld-from">
                            <Input id="pld-from" type="date" value={item.valid_from} onChange={(e) => setItem({ ...item, valid_from: e.target.value })} invalid={!!errors.valid_from} />
                        </Field>
                    </div>
                    <div className="md:col-span-2">
                        <Field label={t('pricing.detail.valid_to')} error={errors.valid_to} htmlFor="pld-to">
                            <Input id="pld-to" type="date" value={item.valid_to} onChange={(e) => setItem({ ...item, valid_to: e.target.value })} invalid={!!errors.valid_to} />
                        </Field>
                    </div>
                    <div className="md:col-span-12 flex justify-end">
                        <Button type="submit" loading={busy}><Plus className="h-4 w-4" />{t('pricing.detail.save_price')}</Button>
                    </div>
                </form>
            </Card>

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('pricing.detail.product')}</th>
                                <th className="px-6 py-3 text-right">{t('pricing.detail.standard')}</th>
                                <th className="px-6 py-3 text-right">{t('pricing.detail.price')}</th>
                                <th className="px-6 py-3">{t('pricing.detail.valid')}</th>
                                <th className="px-6 py-3 text-right">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {list.items.map((row) => (
                                <tr key={row.id} className="border-b border-slate-100 last:border-0">
                                    <td className="px-6 py-3 text-sm font-medium text-slate-800">{row.product ? row.product.name : '—'}</td>
                                    <td className="px-6 py-3 text-right text-sm text-slate-500">{row.product ? formatMoney(row.product.selling_price) : '—'}</td>
                                    <td className="px-6 py-3 text-right text-sm font-semibold text-slate-900">{formatMoney(row.price)}</td>
                                    <td className="px-6 py-3 text-sm text-slate-500">
                                        {row.valid_from || row.valid_to ? `${row.valid_from || '…'} → ${row.valid_to || '…'}` : t('pricing.detail.always')}
                                    </td>
                                    <td className="px-6 py-3 text-right">
                                        <Button size="sm" variant="ghost" onClick={() => removeItem(row)}><Trash2 className="h-3.5 w-3.5" />{t('common.delete')}</Button>
                                    </td>
                                </tr>
                            ))}
                            {list.items.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-400">{t('pricing.detail.no_items')}</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            <ProductPicker open={pickerOpen} onClose={() => setPickerOpen(false)} onSelect={(p) => { setProduct(p); setPickerOpen(false); }} />
        </div>
    );
}
