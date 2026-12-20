import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import Badge from '../../components/ui/Badge';
import Input from '../../components/ui/Input';
import Field from '../../components/ui/Field';

const TYPE_SUGGESTIONS = ['default', 'card', 'wholesale', 'group', 'employee'];
const EMPTY = { name: '', type: '', is_active: true, is_default: false };

export default function PriceListsPage() {
    const { t } = useI18n();
    const [lists, setLists] = useState([]);
    const [form, setForm] = useState(EMPTY);
    const [creating, setCreating] = useState(false);
    const [saving, setSaving] = useState(false);
    const [message, setMessage] = useState('');
    const [tone, setTone] = useState('success');
    const [errors, setErrors] = useState({});

    const load = () =>
        api.get('/price-lists')
            .then(({ data }) => setLists(data.data))
            .catch((err) => {
                setMessage(getApiError(err));
                setTone('error');
            });

    useEffect(() => {
        load();
    }, []);

    const submit = async (e) => {
        e.preventDefault();
        setSaving(true);
        setErrors({});
        try {
            const { data } = await api.post('/price-lists', form);
            setMessage(data.message);
            setTone('success');
            setForm(EMPTY);
            setCreating(false);
            load();
        } catch (err) {
            if (err.response && err.response.status === 422) {
                setErrors(Object.fromEntries(Object.entries(err.response.data.errors || {}).map(([k, v]) => [k, v[0]])));
            } else {
                setMessage(getApiError(err));
                setTone('error');
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-slate-900">{t('pricing.lists.title')}</h1>
                    <p className="mt-1 text-sm text-slate-500">{t('pricing.lists.subtitle')}</p>
                </div>
                <Button onClick={() => setCreating((v) => !v)}>
                    <Plus className="h-4 w-4" />
                    {t('pricing.lists.new')}
                </Button>
            </div>

            {message && <Alert tone={tone}>{message}</Alert>}

            {creating && (
                <Card className="p-6">
                    <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
                        <Field label={`${t('common.name')} *`} error={errors.name} htmlFor="pl-name">
                            <Input id="pl-name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} invalid={!!errors.name} />
                        </Field>
                        <Field label={t('pricing.lists.type')} hint={t('pricing.lists.type_hint')} error={errors.type} htmlFor="pl-type">
                            <Input id="pl-type" list="pl-type-options" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })} invalid={!!errors.type} />
                            <datalist id="pl-type-options">
                                {TYPE_SUGGESTIONS.map((tp) => (
                                    <option key={tp} value={tp} />
                                ))}
                            </datalist>
                        </Field>
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} />
                            {t('pricing.lists.active')}
                        </label>
                        <div className="md:col-span-2 flex justify-end gap-3">
                            <Button type="button" variant="secondary" onClick={() => setCreating(false)}>{t('common.cancel')}</Button>
                            <Button type="submit" loading={saving}>{t('pricing.lists.create')}</Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full text-left">
                        <thead className="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-6 py-3">{t('common.name')}</th>
                                <th className="px-6 py-3">{t('pricing.lists.type')}</th>
                                <th className="px-6 py-3 text-right">{t('pricing.lists.items')}</th>
                                <th className="px-6 py-3">{t('pricing.lists.status')}</th>
                                <th className="px-6 py-3 text-right">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {lists.map((l) => (
                                <tr key={l.id} className="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                                    <td className="px-6 py-3 text-sm font-medium text-slate-800">
                                        {l.name} {l.is_default && <Badge tone="blue">{t('pricing.lists.default')}</Badge>}
                                    </td>
                                    <td className="px-6 py-3 text-sm text-slate-600">{l.type}</td>
                                    <td className="px-6 py-3 text-right text-sm">{l.items_count}</td>
                                    <td className="px-6 py-3">
                                        <Badge tone={l.is_active ? 'emerald' : 'slate'}>{l.is_active ? t('pricing.lists.active_status') : t('pricing.inactive')}</Badge>
                                    </td>
                                    <td className="px-6 py-3 text-right">
                                        <Link to={`/pricing/lists/${l.id}`}>
                                            <Button size="sm" variant="secondary">{t('common.view')}</Button>
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {lists.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="px-6 py-12 text-center text-sm text-slate-400">{t('common.nothing_found')}</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>
    );
}
