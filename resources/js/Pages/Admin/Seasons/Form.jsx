import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const fieldClass = 'block w-full rounded-md border-admin-border bg-admin-background text-admin-text focus:border-admin-accent focus:ring-admin-accent';

export default function SeasonForm({ leagues, leagueId, season, statuses }) {
    const title = season ? 'Edit Season' : 'Add Season';
    const { data, setData, post, patch, processing, errors } = useForm({
        league_id: leagues.some((league) => String(league.id) === leagueId) ? leagueId : '',
        name: season?.name ?? '',
        description: season?.description ?? '',
        start_date: season?.start_date ?? '',
        end_date: season?.end_date ?? '',
        status: season?.status ?? 'draft',
    });
    const cancelUrl = season
        ? route('admin.leagues.seasons.show', [leagueId, season.id])
        : route('admin.seasons.index', leagueId ? { league_id: leagueId } : {});

    function submit(event) {
        event.preventDefault();

        if (season) {
            patch(route('admin.leagues.seasons.update', [leagueId, season.id]));
        } else if (data.league_id) {
            post(route('admin.leagues.seasons.store', data.league_id));
        }
    }

    function field(name) {
        return {
            id: name,
            value: data[name],
            onChange: (event) => setData(name, event.target.value),
            'aria-invalid': Boolean(errors[name]),
            'aria-describedby': errors[name] ? `${name}-error` : undefined,
        };
    }

    return (
        <AdminLayout title={title}>
            <Head title={title} />
            <form onSubmit={submit} className="flex max-w-2xl flex-col gap-5 rounded-xl border border-admin-border bg-admin-card p-4 sm:p-6">
                {season ? (
                    <div className="space-y-2">
                        <p className="text-sm text-admin-muted">League</p>
                        <p>{leagues[0].name}</p>
                    </div>
                ) : (
                    <div className="space-y-2">
                        <InputLabel htmlFor="league_id" value="League" />
                        <select {...field('league_id')} required className={fieldClass}>
                            <option value="">Select a league</option>
                            {leagues.map((league) => <option key={league.id} value={league.id}>{league.name}</option>)}
                        </select>
                        {leagues.length === 0 && <p className="text-sm text-admin-muted">Create a league before adding a season.</p>}
                    </div>
                )}
                <div className="space-y-2">
                    <InputLabel htmlFor="name" value="Name" />
                    <TextInput {...field('name')} className="block w-full" required maxLength={255} />
                    <InputError id="name-error" message={errors.name} />
                </div>
                <div className="space-y-2">
                    <InputLabel htmlFor="description" value="Description (optional)" />
                    <textarea {...field('description')} rows={5} maxLength={16000} className={fieldClass} />
                    <InputError id="description-error" message={errors.description} />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="space-y-2">
                        <InputLabel htmlFor="start_date" value="Start date" />
                        <TextInput {...field('start_date')} type="date" className="block w-full" required />
                        <InputError id="start_date-error" message={errors.start_date} />
                    </div>
                    <div className="space-y-2">
                        <InputLabel htmlFor="end_date" value="End date" />
                        <TextInput {...field('end_date')} type="date" className="block w-full" required min={data.start_date || undefined} />
                        <InputError id="end_date-error" message={errors.end_date} />
                    </div>
                </div>
                <div className="space-y-2">
                    <InputLabel htmlFor="status" value="Status" />
                    <select {...field('status')} required className={`${fieldClass} capitalize`}>
                        {statuses.map((status) => <option key={status} value={status}>{status}</option>)}
                    </select>
                    <InputError id="status-error" message={errors.status} />
                </div>
                <div className="flex flex-wrap items-center gap-4">
                    <PrimaryButton disabled={processing || !data.league_id}>{season ? 'Save Changes' : 'Create Season'}</PrimaryButton>
                    <Link href={cancelUrl} className="text-sm text-admin-muted hover:text-admin-text">Cancel</Link>
                </div>
            </form>
        </AdminLayout>
    );
}
