import React, { useEffect, useState } from 'react';
import { Pencil, Plus, Power, X } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import Field from '../../components/ui/Field';
import Pagination from '../../components/ui/Pagination';

const emptyForm = { name: '', contact_name: '', email: '', phone: '', address: '', notes: '' };

export default function SuppliersList() {
    const { t } = useI18n();
    const [data, setData] = useState(null);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [message, setMessage] = useState('');
    const [messageTone, setMessageTone] = useState('success');
    const [editing, setEditing] = useState(null);
    const [form, setForm] = useState(emptyForm);
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);

    const load = () => {
        api.get('/suppliers', { params: { search, page } })
            .then(({ data }) => setData(data.data))
            .catch((err) => notify(getApiError(err), 'error'));
    };

    useEffect(() => {
        load();
    }, [search, page]);

    const notify = (text, tone = 'success') => {
        setMessage(text);
        setMessageTone(tone);
    };

    const openCreate = () => {
        setEditing({ id: null });
        setForm(emptyForm);
        setErrors({});
    };

    const openEdit = (supplier) => {
        setEditing({ id: supplier.id });
        setForm({
            name: supplier.name || '',
            contact_name: supplier.contact_name || '',
            email: supplier.email || '',
            phone: supplier.phone || '',
            address: supplier.address || '',
            notes: supplier.notes || '',
        });
        setErrors({});
    };

    const close = () => {
        setEditing(null);
        setErrors({});
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setErrors({});
        try {
            const body = Object.fromEntries(Object.entries(form).map(([k, v]) => [k, v === '' ? null : v]));
            body.name = form.name;
            const { data: res } = editing.id
                ? await api.put(`/suppliers/${editing.id}`, body)
                : await api.post('/suppliers', body);
            notify(res.message);
            close();
            load();
        } catch (err) {
            if (err.response && err.response.status === 422) {
                const apiErrors = err.response.data.errors || {};
                setErrors(Object.fromEntries(Object.entries(apiErrors).map(([k, v]) => [k, v[0]])));
            } else {
                notify(getApiError(err), 'error');
            }
        } finally {
            setSaving(false);
        }
    };

    const toggle = async (supplier) => {
        try {
            const { data: res } = await api.put(`/suppliers/${supplier.id}/toggle-active`);
            notify(res.message);
            load();
        } catch (err) {
            notify(getApiError(err), 'error');
        }
    };

    const setField = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }));
    const suppliers = data ? data.data : [];

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">{t('purchasing.suppliers.title')}</h1>
                    <p className="mt-1 text-sm text-slate-500">{t('purchasing.suppliers.subtitle')}</p>
                </div>
                <Button onClick={openCreate}>
                    <Plus className="h-4 w-4" />
                    {t('purchasing.suppliers.new')}
                </Button>
            </div>

            {message && <Alert tone={messageTone}>{message}</Alert>}

            {editing && (
                <Card className="p-6">
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-slate-900">
                                {editing.id ? t('purchasing.suppliers.edit') : t('purchasing.suppliers.new')}
                            </h2>
                            <button type="button" onClick={close} className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label={`${t('common.name')} *`} error={errors.name} htmlFor="supplier-name">
                                <Input id="supplier-name" value={form.name} onChange={setField('name')} invalid={!!errors.name} />
                            </Field>
                            <Field label={t('purchasing.suppliers.contact_name')} error={errors.contact_name} htmlFor="supplier-contact_name">
                                <Input id="supplier-contact_name" value={form.contact_name} onChange={setField('contact_name')} invalid={!!errors.contact_name} />
                            </Field>
                            <Field label={t('purchasing.suppliers.email')} error={errors.email} htmlFor="supplier-email">
                                <Input id="supplier-email" type="email" value={form.email} onChange={setField('email')} invalid={!!errors.email} />
                            </Field>
                            <Field label={t('purchasing.suppliers.phone')} error={errors.phone} htmlFor="supplier-phone">
                                <Input id="supplier-phone" value={form.phone} onChange={setField('phone')} invalid={!!errors.phone} />
                            </Field>
                            <Field label={t('purchasing.suppliers.address')} error={errors.address} htmlFor="supplier-address">
                                <Input id="supplier-address" value={form.address} onChange={setField('address')} invalid={!!errors.address} />
                            </Field>
                            <Field label={t('purchasing.suppliers.notes')} error={errors.notes} htmlFor="supplier-notes">
                                <Input id="supplier-notes" value={form.notes} onChange={setField('notes')} invalid={!!errors.notes} />
                            </Field>
                        </div>
                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="secondary" onClick={close}>{t('common.cancel')}</Button>
                            <Button type="submit" loading={saving}>
                                {editing.id ? t('common.save_changes') : t('purchasing.suppliers.create')}
                            </Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card className="p-4">
                <Input
                    placeholder={t('purchasing.suppliers.search_placeholder')}
                    value={search}
                    onChange={(e) => {
                        setPage(1);
                        setSearch(e.target.value);
                    }}
                />
            </Card>

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('purchasing.suppliers.col_name')}</th>
                                <th className="px-6 py-3">{t('purchasing.suppliers.col_contact')}</th>
                                <th className="px-6 py-3">{t('purchasing.suppliers.col_email')}</th>
                                <th className="px-6 py-3">{t('purchasing.suppliers.col_status')}</th>
                                <th className="px-6 py-3 text-right">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {suppliers.map((s) => (
                                <tr key={s.id} className="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                                    <td className="px-6 py-3 text-sm font-medium text-slate-800">{s.name}</td>
                                    <td className="px-6 py-3 text-sm text-slate-600">{s.contact_name || '—'}</td>
                                    <td className="px-6 py-3 text-sm text-slate-600">{s.email || '—'}</td>
                                    <td className="px-6 py-3">
                                        <Badge tone={s.is_active ? 'emerald' : 'slate'}>
                                            {s.is_active ? t('purchasing.suppliers.active') : t('purchasing.suppliers.inactive')}
                                        </Badge>
                                    </td>
                                    <td className="px-6 py-3 text-right">
                                        <div className="flex justify-end gap-2">
                                            <Button size="sm" variant="secondary" onClick={() => openEdit(s)}>
                                                <Pencil className="h-3.5 w-3.5" />
                                                {t('common.edit')}
                                            </Button>
                                            <Button size="sm" variant="ghost" onClick={() => toggle(s)}>
                                                <Power className="h-3.5 w-3.5" />
                                                {s.is_active ? t('purchasing.suppliers.deactivate') : t('purchasing.suppliers.activate')}
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {data && suppliers.length === 0 && (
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
