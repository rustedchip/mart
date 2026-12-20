import React, { useEffect, useRef, useState } from 'react';
import { Printer, Search, Trash2 } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { formatMoney, getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import ProductPicker from '../../components/inventory/ProductPicker';
import { useConfirm } from '../../components/ui/ConfirmAlert';

export default function ShelfTagsPage() {
    const { t } = useI18n();
    const { confirm, confirmElement } = useConfirm();
    const [batch, setBatch] = useState(null);
    const [items, setItems] = useState([]);
    const [totalTags, setTotalTags] = useState(0);
    const [code, setCode] = useState('');
    const [pickerOpen, setPickerOpen] = useState(false);
    const [message, setMessage] = useState('');
    const [tone, setTone] = useState('success');
    const [busy, setBusy] = useState(false);
    const [paper, setPaper] = useState('letter');
    const [sizePreset, setSizePreset] = useState('63.5x31.75');
    const [customW, setCustomW] = useState('60');
    const [customH, setCustomH] = useState('40');
    const inputRef = useRef(null);

    const printParams = () =>
        sizePreset === 'custom'
            ? { paper, tag_width: customW, tag_height: customH }
            : { paper, tag_size: sizePreset };

    const apply = (payload) => {
        setBatch(payload.batch);
        setItems(payload.items);
        setTotalTags(payload.total_tags);
    };

    const notify = (text, t2 = 'success') => {
        setMessage(text);
        setTone(t2);
    };

    const loadCurrent = () =>
        api.get('/tag-batches/current')
            .then(({ data }) => apply(data.data))
            .catch((err) => notify(getApiError(err), 'error'));

    useEffect(() => {
        loadCurrent();
        inputRef.current && inputRef.current.focus();
    }, []);

    const scan = async (e) => {
        e.preventDefault();
        const value = code.trim();
        if (!value || !batch) return;
        setBusy(true);
        try {
            const { data } = await api.post(`/tag-batches/${batch.id}/scan`, { barcode: value });
            if (data.data && data.data.response === 'barcode-not-found') {
                notify(t('tags.not_found', { barcode: value }), 'error');
            } else {
                apply(data.data);
                notify(data.message);
            }
            setCode('');
        } catch (err) {
            notify(getApiError(err), 'error');
        } finally {
            setBusy(false);
            inputRef.current && inputRef.current.focus();
        }
    };

    const addFromPicker = async (product) => {
        setPickerOpen(false);
        try {
            const { data } = await api.post(`/tag-batches/${batch.id}/items`, { product_id: product.id });
            apply(data.data);
            notify(data.message);
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    const setCount = async (item, value) => {
        const count = Number(value);
        if (Number.isNaN(count) || count < 0) return;
        try {
            const { data } = await api.put(`/tag-batches/${batch.id}/items/${item.id}`, { tag_count: count });
            apply(data.data);
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    const print = async () => {
        setBusy(true);
        try {
            const { data } = await api.get(`/tag-batches/${batch.id}/print`, { params: printParams(), responseType: 'blob' });
            const url = window.URL.createObjectURL(data);
            window.open(url, '_blank');
            setTimeout(() => window.URL.revokeObjectURL(url), 30000);
            notify(t('tags.printed'));
            await loadCurrent();
        } catch (err) {
            notify(getApiError(err, t('tags.print_failed')), 'error');
        } finally {
            setBusy(false);
        }
    };

    const clear = async () => {
        const ok = await confirm({
            title: t('common.confirm_title'),
            message: t('tags.clear_confirm'),
            confirmLabel: t('tags.clear'),
            cancelLabel: t('common.cancel'),
        });
        if (!ok) return;
        try {
            const { data } = await api.put(`/tag-batches/${batch.id}/clear`);
            notify(data.message);
            await loadCurrent();
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    return (
        <div className="space-y-6">
            {confirmElement}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">{t('tags.title')}</h1>
                    <p className="mt-1 text-sm text-slate-500">{t('tags.subtitle')}</p>
                </div>
                <div className="flex gap-2">
                    <Button variant="secondary" onClick={clear} disabled={busy || items.length === 0}>
                        <Trash2 className="h-4 w-4" />
                        {t('tags.clear')}
                    </Button>
                    <Button onClick={print} loading={busy} disabled={totalTags === 0}>
                        <Printer className="h-4 w-4" />
                        {t('tags.print')} ({totalTags})
                    </Button>
                </div>
            </div>

            {message && <Alert tone={tone}>{message}</Alert>}

            <Card className="grid gap-4 p-4 lg:grid-cols-[1fr_auto]">
                <form onSubmit={scan} className="flex gap-2">
                    <Input
                        ref={inputRef}
                        value={code}
                        onChange={(e) => setCode(e.target.value)}
                        placeholder={t('tags.scan_placeholder')}
                        disabled={!batch || busy}
                        autoComplete="off"
                    />
                    <Button type="submit" disabled={!batch || busy || !code.trim()}>{t('tags.add')}</Button>
                </form>
                <Button variant="secondary" onClick={() => setPickerOpen(true)} disabled={!batch}>
                    <Search className="h-4 w-4" />
                    {t('tags.search_product')}
                </Button>
            </Card>

            <Card className="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label htmlFor="tag-paper" className="mb-1.5 block text-sm font-medium text-slate-700">{t('tags.paper')}</label>
                    <select id="tag-paper" value={paper} onChange={(e) => setPaper(e.target.value)} className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                        <option value="letter">{t('tags.paper_letter')}</option>
                        <option value="a4">{t('tags.paper_a4')}</option>
                        <option value="legal">{t('tags.paper_legal')}</option>
                    </select>
                </div>
                <div>
                    <label htmlFor="tag-size" className="mb-1.5 block text-sm font-medium text-slate-700">{t('tags.tag_size')}</label>
                    <select id="tag-size" value={sizePreset} onChange={(e) => setSizePreset(e.target.value)} className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                        <option value="63.5x31.75">2.5 x 1.25 in (63.5 x 31.75 mm) - default</option>
                        <option value="60x40">60 x 40 mm</option>
                        <option value="50x30">50 x 30 mm</option>
                        <option value="70x35">70 x 35 mm</option>
                        <option value="100x50">100 x 50 mm</option>
                        <option value="custom">{t('tags.size_custom')}</option>
                    </select>
                </div>
                {sizePreset === 'custom' && (
                    <>
                        <div>
                            <label htmlFor="tag-w" className="mb-1.5 block text-sm font-medium text-slate-700">{t('tags.width_mm')}</label>
                            <Input id="tag-w" type="number" min="20" max="150" value={customW} onChange={(e) => setCustomW(e.target.value)} />
                        </div>
                        <div>
                            <label htmlFor="tag-h" className="mb-1.5 block text-sm font-medium text-slate-700">{t('tags.height_mm')}</label>
                            <Input id="tag-h" type="number" min="15" max="150" value={customH} onChange={(e) => setCustomH(e.target.value)} />
                        </div>
                    </>
                )}
            </Card>

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('tags.col_product')}</th>
                                <th className="px-6 py-3">{t('tags.col_barcode')}</th>
                                <th className="px-6 py-3 text-right">{t('tags.col_price')}</th>
                                <th className="px-6 py-3 text-right">{t('tags.col_tags')}</th>
                                <th className="px-6 py-3 text-right">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.map((i) => (
                                <tr key={i.id} className="border-b border-slate-100 last:border-0">
                                    <td className="px-6 py-3 text-sm font-medium text-slate-800">
                                        {i.name}
                                        {i.sale_unit === 'weight' && <Badge tone="sky" className="ml-2">{t('tags.per_kg')}</Badge>}
                                    </td>
                                    <td className="px-6 py-3 font-mono text-xs text-slate-500">{i.barcode || t('tags.no_barcode')}</td>
                                    <td className="px-6 py-3 text-right text-sm">{formatMoney(i.price)}</td>
                                    <td className="px-6 py-3 text-right">
                                        <input
                                            type="number"
                                            min="0"
                                            defaultValue={i.tag_count}
                                            key={`${i.id}-${i.tag_count}`}
                                            onBlur={(e) => e.target.value !== String(i.tag_count) && setCount(i, e.target.value)}
                                            className="w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-sm"
                                            aria-label={t('tags.col_tags')}
                                        />
                                    </td>
                                    <td className="px-6 py-3 text-right">
                                        <Button size="sm" variant="ghost" onClick={() => setCount(i, 0)}>
                                            <Trash2 className="h-3.5 w-3.5" />
                                            {t('common.delete')}
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                            {items.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-400">{t('tags.empty')}</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            <ProductPicker open={pickerOpen} onClose={() => setPickerOpen(false)} onSelect={addFromPicker} />
        </div>
    );
}
