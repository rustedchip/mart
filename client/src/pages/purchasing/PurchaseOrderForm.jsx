import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Plus, Save, Search, Trash2 } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { formatMoney, getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Input from '../../components/ui/Input';
import Field from '../../components/ui/Field';
import ProductPicker from '../../components/inventory/ProductPicker';

const blankNewLine = () => ({
    key: `new-${Math.random().toString(36).slice(2)}`,
    product_id: null,
    name: '',
    barcode: '',
    category_id: '',
    selling_price: '',
    ordered_qty: '1',
    estimated_unit_cost: '',
    tax_rate: '0',
    sale_unit: 'unit',
});

export default function PurchaseOrderForm() {
    const { t } = useI18n();
    const navigate = useNavigate();
    const { id } = useParams();
    const isEdit = Boolean(id);
    const [suppliers, setSuppliers] = useState([]);
    const [categories, setCategories] = useState([]);
    const [pickerOpen, setPickerOpen] = useState(false);
    const [form, setForm] = useState({ supplier_id: '', currency: '', order_date: '', expected_date: '', notes: '' });
    const [items, setItems] = useState([]);
    const [error, setError] = useState('');
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);
    const [loaded, setLoaded] = useState(!isEdit);

    useEffect(() => {
        api.get('/suppliers', { params: { active: 1 } })
            .then(({ data }) => setSuppliers(data.data.data))
            .catch((err) => setError(getApiError(err)));
        api.get('/inventory/categories')
            .then(({ data }) => setCategories(data.data.data))
            .catch(() => {});
    }, []);

    useEffect(() => {
        if (!isEdit) return;
        api.get(`/purchase-orders/${id}`)
            .then(({ data }) => {
                const po = data.data;
                if (po.status !== 'draft') {
                    navigate(`/purchasing/orders/${id}`, { replace: true });
                    return;
                }
                setForm({
                    supplier_id: String(po.supplier_id),
                    currency: po.currency || '',
                    order_date: po.order_date || '',
                    expected_date: po.expected_date || '',
                    notes: po.notes || '',
                });
                setItems(
                    po.items.map((i) => ({
                        key: `db-${i.id}`,
                        product_id: i.product_id,
                        name: i.name,
                        barcode: i.barcode || '',
                        category_id: i.category_id ? String(i.category_id) : '',
                        selling_price: i.selling_price ?? '',
                        ordered_qty: String(i.ordered_qty),
                        estimated_unit_cost: String(i.estimated_unit_cost),
                        tax_rate: String(i.tax_rate),
                        sale_unit: i.sale_unit || 'unit',
                    }))
                );
                setLoaded(true);
            })
            .catch((err) => setError(getApiError(err)));
    }, [id]);

    const setField = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }));

    const updateItem = (key, field) => (e) =>
        setItems((rows) => rows.map((r) => (r.key === key ? { ...r, [field]: e.target.value } : r)));

    const removeItem = (key) => setItems((rows) => rows.filter((r) => r.key !== key));

    const addExisting = (product) => {
        setItems((rows) => [
            ...rows,
            {
                key: `p-${product.id}-${Math.random().toString(36).slice(2)}`,
                product_id: product.id,
                name: product.name,
                barcode: product.barcode || '',
                category_id: product.category_id ? String(product.category_id) : '',
                selling_price: product.selling_price ?? '',
                ordered_qty: '1',
                estimated_unit_cost: '',
                tax_rate: '0',
                sale_unit: product.sale_unit || 'unit',
            },
        ]);
        setPickerOpen(false);
    };

    const addNewLine = () => setItems((rows) => [...rows, blankNewLine()]);

    const totals = items.reduce(
        (acc, r) => {
            const line = (Number(r.ordered_qty) || 0) * (Number(r.estimated_unit_cost) || 0);
            acc.subtotal += line;
            acc.tax += line * ((Number(r.tax_rate) || 0) / 100);
            return acc;
        },
        { subtotal: 0, tax: 0 }
    );

    const buildPayload = () => ({
        supplier_id: Number(form.supplier_id),
        currency: form.currency || null,
        order_date: form.order_date || null,
        expected_date: form.expected_date || null,
        notes: form.notes || null,
        items: items.map((r) => {
            const base = {
                ordered_qty: Number(r.ordered_qty),
                estimated_unit_cost: Number(r.estimated_unit_cost),
                tax_rate: Number(r.tax_rate || 0),
            };
            if (r.product_id) return { ...base, product_id: r.product_id };
            return {
                ...base,
                name: r.name,
                barcode: r.barcode || null,
                category_id: r.category_id ? Number(r.category_id) : null,
                selling_price: r.selling_price === '' ? null : Number(r.selling_price),
                sale_unit: r.sale_unit || 'unit',
            };
        }),
    });

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setErrors({});

        if (items.length === 0) {
            setError(t('purchasing.form.need_items'));
            return;
        }

        setSaving(true);
        try {
            const payload = buildPayload();
            const { data } = isEdit
                ? await api.put(`/purchase-orders/${id}`, payload)
                : await api.post('/purchase-orders', payload);
            navigate(`/purchasing/orders/${data.data.id}`);
        } catch (err) {
            if (err.response && err.response.status === 422 && err.response.data.errors) {
                const apiErrors = err.response.data.errors;
                setErrors(Object.fromEntries(Object.entries(apiErrors).map(([k, v]) => [k, v[0]])));
                setError(err.response.data.message || t('purchasing.form.check_fields'));
            } else {
                setError(getApiError(err));
            }
        } finally {
            setSaving(false);
        }
    };

    const itemError = (index, field) => errors[`items.${index}.${field}`];

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                        {isEdit ? t('purchasing.form.edit_title') : t('purchasing.form.new_title')}
                    </h1>
                    <p className="mt-1 text-sm text-slate-500">{t('purchasing.form.subtitle')}</p>
                </div>
                <Link to={isEdit ? `/purchasing/orders/${id}` : '/purchasing/orders'}>
                    <Button variant="secondary">{t('common.cancel')}</Button>
                </Link>
            </div>

            {error && <Alert tone="error">{error}</Alert>}

            {loaded && (
                <form onSubmit={handleSubmit} className="space-y-6">
                    <Card className="grid gap-4 p-6 md:grid-cols-2">
                        <Field label={`${t('purchasing.form.supplier')} *`} error={errors.supplier_id} htmlFor="po-supplier">
                            <select
                                id="po-supplier"
                                value={form.supplier_id}
                                onChange={setField('supplier_id')}
                                className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                            >
                                <option value="">{t('purchasing.form.select_supplier')}</option>
                                {suppliers.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </Field>
                        <Field label={t('purchasing.form.currency')} hint={t('purchasing.form.currency_hint')} error={errors.currency} htmlFor="po-currency">
                            <Input id="po-currency" value={form.currency} onChange={setField('currency')} maxLength={3} placeholder="USD" invalid={!!errors.currency} />
                        </Field>
                        <Field label={t('purchasing.form.order_date')} error={errors.order_date} htmlFor="po-order_date">
                            <Input id="po-order_date" type="date" value={form.order_date} onChange={setField('order_date')} invalid={!!errors.order_date} />
                        </Field>
                        <Field label={t('purchasing.form.expected_date')} error={errors.expected_date} htmlFor="po-expected_date">
                            <Input id="po-expected_date" type="date" value={form.expected_date} onChange={setField('expected_date')} invalid={!!errors.expected_date} />
                        </Field>
                        <div className="md:col-span-2">
                            <Field label={t('purchasing.form.notes')} error={errors.notes} htmlFor="po-notes">
                                <Input id="po-notes" value={form.notes} onChange={setField('notes')} invalid={!!errors.notes} />
                            </Field>
                        </div>
                    </Card>

                    <Card className="space-y-4 p-6">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-sm font-semibold text-slate-900">{t('purchasing.form.items')}</h2>
                            <div className="flex gap-2">
                                <Button type="button" variant="secondary" onClick={() => setPickerOpen(true)}>
                                    <Search className="h-4 w-4" />
                                    {t('purchasing.form.add_product')}
                                </Button>
                                <Button type="button" variant="secondary" onClick={addNewLine}>
                                    <Plus className="h-4 w-4" />
                                    {t('purchasing.form.add_new_line')}
                                </Button>
                            </div>
                        </div>
                        <p className="text-xs text-slate-500">{t('purchasing.form.new_product_hint')}</p>

                        {items.length === 0 && (
                            <p className="py-8 text-center text-sm text-slate-400">{t('purchasing.form.empty_items')}</p>
                        )}

                        {items.map((r, index) => (
                            <div key={r.key} className="grid gap-3 rounded-lg border border-slate-200 p-4 md:grid-cols-12">
                                <div className="md:col-span-4">
                                    <label className="mb-1 block text-xs font-medium text-slate-600">
                                        {r.product_id ? t('purchasing.form.existing_product') : t('purchasing.form.line_name')}
                                    </label>
                                    {r.product_id ? (
                                        <div className="text-sm font-medium text-slate-800">{r.name}{r.barcode ? ` · ${r.barcode}` : ''}</div>
                                    ) : (
                                        <Input value={r.name} onChange={updateItem(r.key, 'name')} invalid={!!itemError(index, 'name')} />
                                    )}
                                    {itemError(index, 'name') && <p className="mt-1 text-xs text-red-600">{itemError(index, 'name')}</p>}
                                </div>
                                {!r.product_id && (
                                    <>
                                        <div className="md:col-span-2">
                                            <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_barcode')}</label>
                                            <Input value={r.barcode} onChange={updateItem(r.key, 'barcode')} />
                                        </div>
                                        <div className="md:col-span-2">
                                            <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_category')}</label>
                                            <select
                                                value={r.category_id}
                                                onChange={updateItem(r.key, 'category_id')}
                                                className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                            >
                                                <option value="">—</option>
                                                {categories.map((c) => (
                                                    <option key={c.id} value={c.id}>{c.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="md:col-span-2">
                                            <label className="mb-1 block text-xs font-medium text-slate-600">{t('inventory.sale_unit')}</label>
                                            <select
                                                value={r.sale_unit}
                                                onChange={updateItem(r.key, 'sale_unit')}
                                                className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                                            >
                                                <option value="unit">{t('inventory.sale_unit_unit')}</option>
                                                <option value="weight">{t('inventory.sale_unit_weight')}</option>
                                            </select>
                                        </div>
                                        <div className="md:col-span-2">
                                            <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_selling_price')}</label>
                                            <Input type="number" min="0" step="0.01" value={r.selling_price} onChange={updateItem(r.key, 'selling_price')} />
                                        </div>
                                    </>
                                )}
                                <div className="md:col-span-1">
                                    <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_qty')}</label>
                                    <Input type="number" min="0" step="0.001" value={r.ordered_qty} onChange={updateItem(r.key, 'ordered_qty')} invalid={!!itemError(index, 'ordered_qty')} />
                                </div>
                                <div className="md:col-span-2">
                                    <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_cost')}</label>
                                    <Input type="number" min="0" step="0.01" value={r.estimated_unit_cost} onChange={updateItem(r.key, 'estimated_unit_cost')} invalid={!!itemError(index, 'estimated_unit_cost')} />
                                </div>
                                <div className="md:col-span-1">
                                    <label className="mb-1 block text-xs font-medium text-slate-600">{t('purchasing.form.line_tax')}</label>
                                    <Input type="number" min="0" max="100" step="0.01" value={r.tax_rate} onChange={updateItem(r.key, 'tax_rate')} />
                                </div>
                                <div className="flex items-end md:col-span-12 md:justify-end">
                                    <Button type="button" variant="ghost" size="sm" onClick={() => removeItem(r.key)}>
                                        <Trash2 className="h-3.5 w-3.5" />
                                        {t('purchasing.form.remove_line')}
                                    </Button>
                                </div>
                            </div>
                        ))}

                        <div className="flex justify-end">
                            <div className="w-full max-w-xs space-y-1 text-sm">
                                <div className="flex justify-between text-slate-600"><span>{t('purchasing.view.totals_subtotal')}</span><span>{formatMoney(totals.subtotal)}</span></div>
                                <div className="flex justify-between text-slate-600"><span>{t('purchasing.view.totals_tax')}</span><span>{formatMoney(totals.tax)}</span></div>
                                <div className="flex justify-between border-t border-slate-200 pt-1 font-semibold text-slate-900"><span>{t('purchasing.view.totals_total')}</span><span>{formatMoney(totals.subtotal + totals.tax)}</span></div>
                            </div>
                        </div>
                    </Card>

                    <div className="flex justify-end">
                        <Button type="submit" loading={saving}>
                            <Save className="h-4 w-4" />
                            {isEdit ? t('purchasing.form.update_draft') : t('purchasing.form.save_draft')}
                        </Button>
                    </div>
                </form>
            )}

            <ProductPicker open={pickerOpen} onClose={() => setPickerOpen(false)} onSelect={addExisting} />
        </div>
    );
}
