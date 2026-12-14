import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const fieldClass = 'block w-full rounded-md border-admin-border bg-admin-background text-admin-text focus:border-admin-accent focus:ring-admin-accent';

export default function TeamForm({ leagues, leagueId, team, leagueLocked }) {
    const title = team ? 'Edit Team' : 'Add Team';
    const { data, setData, post, patch, processing, errors } = useForm({
        league_id: leagues.some((league) => String(league.id) === leagueId) ? leagueId : '',
        name: team?.name ?? '',
        description: team?.description ?? '',
    });
    const cancelUrl = route('admin.teams.index', leagueId ? { league_id: leagueId } : {});

    function submit(event) {
        event.preventDefault();

        if (team) {
            patch(route('admin.teams.update', team.id));
        } else if (data.league_id) {
            post(route('admin.teams.store'));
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
                <div className="space-y-2">
                    <InputLabel htmlFor="name" value="Name" />
                    <TextInput {...field('name')} className="block w-full" required maxLength={255} />
                    <InputError id="name-error" message={errors.name} />
                </div>
                <div className="space-y-2">
                    <InputLabel htmlFor="league_id" value="League" />
                    <select {...field('league_id')} required disabled={leagueLocked} className={fieldClass}>
                        <option value="">Select a league</option>
                        {leagues.map((league) => <option key={league.id} value={league.id}>{league.name}</option>)}
                    </select>
                    {leagues.length === 0 && <p className="text-sm text-admin-muted">Create a league before adding a team.</p>}
                    {leagueLocked && <p className="text-sm text-admin-muted">This team has joined a season and can no longer change leagues.</p>}
                    <InputError id="league_id-error" message={errors.league_id} />
                </div>
                <div className="space-y-2">
                    <InputLabel htmlFor="description" value="Description (optional)" />
                    <textarea {...field('description')} rows={5} maxLength={16000} className={fieldClass} />
                    <InputError id="description-error" message={errors.description} />
                </div>
                <div className="flex flex-wrap items-center gap-4">
                    <PrimaryButton disabled={processing || !data.league_id}>{team ? 'Save Changes' : 'Create Team'}</PrimaryButton>
                    <Link href={cancelUrl} className="text-sm text-admin-muted hover:text-admin-text">Cancel</Link>
                </div>
            </form>
        </AdminLayout>
    );
}
