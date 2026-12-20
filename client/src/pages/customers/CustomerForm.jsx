import React, { useEffect, useState } from 'react';
import { useNavigate, useParams, Link } from 'react-router-dom';
import { Save } from 'lucide-react';
import api from '../../api/client';
import { useI18n } from '../../i18n/I18nContext';
import { getApiError } from '../../utils/format';
import Card from '../../components/ui/Card';
import Button from '../../components/ui/Button';
import Alert from '../../components/ui/Alert';
import CustomerFields from '../../components/customers/CustomerFields';

const EMPTY = {
    first_name: '',
    last_name: '',
    phone: '',
    email: '',
    address: '',
    city: '',
    state: '',
    zip: '',
    company: '',
    price_list_id: '',
};

export default function CustomerForm() {
    const { id } = useParams();
    const navigate = useNavigate();
    const { t } = useI18n();
    const isEdit = Boolean(id);

    const [form, setForm] = useState(EMPTY);
    const [errors, setErrors] = useState({});
    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [loading, setLoading] = useState(isEdit);
    const [priceLists, setPriceLists] = useState([]);
    const [pricingEnabled, setPricingEnabled] = useState(false);

    useEffect(() => {
        api.get('/price-lists')
            .then(({ data }) => {
                setPriceLists(data.data);
                setPricingEnabled(true);
            })
            .catch(() => {});
        if (!isEdit) return;
        api.get(`/customers/${id}`)
            .then(({ data }) => {
                const { first_name, last_name, phone, email, address, city, state, zip, company, price_list_id } =
                    data.data.customer;
                setForm({ first_name, last_name, phone, email, address, city, state, zip, company, price_list_id: price_list_id ? String(price_list_id) : '' });
            })
            .catch((err) => setError(getApiError(err, 'Could not load this customer.')))
            .finally(() => setLoading(false));
    }, [id, isEdit]);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setSuccess('');
        setErrors({});
        setSubmitting(true);
        try {
            const payload = { ...form, price_list_id: form.price_list_id ? Number(form.price_list_id) : null };
            if (!pricingEnabled) {
                delete payload.price_list_id;
            }
            const { data } = isEdit
                ? await api.put(`/customers/${id}`, payload)
                : await api.post('/customers', payload);
            if (isEdit) {
                setSuccess(data.message);
            } else {
                navigate(`/customers/${data.data.id}`);
            }
        } catch (err) {
            const response = err.response;
            if (response && response.data && response.data.errors) {
                setErrors(response.data.errors);
                setError(response.data.message);
            } else {
                setError(getApiError(err));
            }
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="mx-auto max-w-3xl space-y-6">
            <Link to="/customers" className="text-sm font-medium text-blue-700 hover:underline">
                &larr; {t('customers.back')}
            </Link>
            <div>
                <h1 className="text-2xl font-bold tracking-tight text-slate-900">
                    {isEdit ? t('customers.edit') : t('customers.create')}
                </h1>
                <p className="mt-1 text-sm text-slate-500">
                    {isEdit
                        ? t('customers.edit_subtitle')
                        : t('customers.create_subtitle')}
                </p>
            </div>

            {error && (
                <Alert tone="error">{error}</Alert>
            )}
            {success && (
                <Alert tone="success">{success}</Alert>
            )}

            <Card className="p-6">
                {loading ? (
                    <div className="py-8 text-center text-sm text-slate-400">{t('common.loading')}</div>
                ) : (
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <CustomerFields value={form} onChange={setForm} errors={errors} />
                        {pricingEnabled && (
                        <div>
                            <label className="mb-1.5 block text-sm font-medium text-slate-700" htmlFor="customer-price-list">
                                {t('pricing.customer_list')}
                            </label>
                            <select
                                id="customer-price-list"
                                value={form.price_list_id}
                                onChange={(e) => setForm((f) => ({ ...f, price_list_id: e.target.value }))}
                                className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                            >
                                <option value="">{t('pricing.standard_option')}</option>
                                {priceLists.map((l) => (
                                    <option key={l.id} value={l.id}>{l.name}{l.is_active ? '' : ` (${t('pricing.inactive')})`}</option>
                                ))}
                            </select>
                            <p className="mt-1 text-xs text-slate-400">{t('pricing.customer_list_hint')}</p>
                        </div>
                        )}
                        <div className="flex justify-end gap-3 border-t border-slate-100 pt-5">
                            <Link to="/customers">
                                <Button type="button" variant="secondary">
                                    {t('common.cancel')}
                                </Button>
                            </Link>
                            <Button type="submit" loading={submitting}>
                                <Save className="h-4 w-4" />
                                {isEdit ? t('customers.update') : t('customers.create')}
                            </Button>
                        </div>
                    </form>
                )}
            </Card>
        </div>
    );
}