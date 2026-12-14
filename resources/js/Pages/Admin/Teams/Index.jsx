import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AdminLayout from '@/Layouts/AdminLayout';
import { DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const selectClass = 'rounded-md border-admin-border bg-admin-background text-admin-text focus:border-admin-accent focus:ring-admin-accent';

export default function TeamIndex({ teams, leagues, filters, can, success }) {
    const [pendingTeam, setPendingTeam] = useState(null);
    const { delete: deleteTeam, processing, errors, clearErrors } = useForm({});
    const indexUrl = route('admin.teams.index');

    function filterTeams(event) {
        event.preventDefault();

        const fields = new FormData(event.currentTarget);
        router.get(indexUrl, Object.fromEntries([...fields].filter(([, value]) => value)));
    }

    function closeDialog() {
        setPendingTeam(null);
        clearErrors();
    }

    function submitAction(event) {
        event.preventDefault();

        deleteTeam(route('admin.teams.destroy', pendingTeam.id), { onSuccess: closeDialog });
    }

    return (
        <AdminLayout title="Teams">
            <Head title="Teams" />
            <div className="flex flex-col gap-5">
                {success && (
                    <p role="status" className="rounded-lg border border-admin-success/30 bg-admin-success/10 px-4 py-3 text-sm text-admin-success">
                        {success}
                    </p>
                )}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <form key={JSON.stringify(filters)} onSubmit={filterTeams} className="flex w-full flex-wrap items-end gap-3 sm:w-auto">
                        <div className="w-full space-y-2 sm:w-56">
                            <InputLabel htmlFor="filter-league" value="League" />
                            <select id="filter-league" name="league_id" defaultValue={filters.league_id} className={`${selectClass} w-full`}>
                                <option value="">All leagues</option>
                                {leagues.map((league) => <option key={league.id} value={league.id}>{league.name}</option>)}
                            </select>
                        </div>
                        <div className="space-y-2">
                            <InputLabel htmlFor="search" value="Search by name" />
                            <TextInput id="search" name="search" type="search" defaultValue={filters.search} maxLength={255} className="w-full" />
                        </div>
                        <PrimaryButton className="min-h-10">Filter</PrimaryButton>
                        {Object.values(filters).some(Boolean) && (
                            <Link href={indexUrl} className="py-2 text-sm text-admin-muted hover:text-admin-text">Clear filters</Link>
                        )}
                    </form>
                    {can.create && (
                        <Link
                            href={route('admin.teams.create', filters.league_id ? { league_id: filters.league_id } : {})}
                            className="inline-flex min-h-10 items-center rounded-md bg-admin-accent px-4 text-sm font-semibold text-admin-sidebar hover:bg-admin-accent/90"
                        >
                            Add Team
                        </Link>
                    )}
                </div>
                <section aria-label="Team results" className="overflow-hidden rounded-xl border border-admin-border bg-admin-card">
                    {teams.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-admin-topbar text-admin-muted">
                                    <tr>
                                        {['Team name', 'League'].map((label) => (
                                            <th key={label} scope="col" className="whitespace-nowrap px-4 py-3 font-medium">{label}</th>
                                        ))}
                                        <th scope="col" className="px-4 py-3 text-right font-medium">Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-admin-border">
                                    {teams.data.map((team) => (
                                        <tr key={team.id}>
                                            <th scope="row" className="min-w-36 wrap-anywhere px-4 py-3 font-medium">{team.name}</th>
                                            <td className="min-w-36 wrap-anywhere px-4 py-3">{team.league?.name}</td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-4">
                                                    {can.edit && (
                                                        <Link href={route('admin.teams.edit', team.id)} aria-label={`Edit ${team.name}`} className="text-admin-accent hover:underline">Edit</Link>
                                                    )}
                                                    {can.delete && (
                                                        <button type="button" onClick={() => setPendingTeam(team)} aria-label={`Delete ${team.name}`} className="text-admin-danger hover:underline">
                                                            Delete
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-4 py-10 text-center text-sm text-admin-muted">
                            {Object.values(filters).some(Boolean) ? 'No teams match your filters.' : 'No teams found.'}
                        </p>
                    )}
                    {teams.last_page > 1 && (
                        <nav aria-label="Team pagination" className="flex flex-wrap items-center justify-between gap-3 border-t border-admin-border px-4 py-3 text-sm">
                            <p className="text-admin-muted">Page {teams.current_page} of {teams.last_page}</p>
                            <div className="flex gap-4">
                                {teams.prev_page_url && <Link href={teams.prev_page_url} className="text-admin-accent hover:underline">Previous</Link>}
                                {teams.next_page_url && <Link href={teams.next_page_url} className="text-admin-accent hover:underline">Next</Link>}
                            </div>
                        </nav>
                    )}
                </section>
            </div>
            <Modal show={Boolean(pendingTeam)} onClose={closeDialog} closeable={!processing} maxWidth="md" className="app-theme">
                <form onSubmit={submitAction} className="space-y-4 p-6">
                    <DialogTitle className="text-lg font-semibold">Delete team?</DialogTitle>
                    <p className="wrap-anywhere text-sm text-admin-muted">
                        Delete {pendingTeam?.name} from the team list? Its season history will be preserved.
                    </p>
                    <InputError role="alert" message={errors.team} />
                    <div className="flex flex-wrap justify-end gap-3">
                        <SecondaryButton onClick={closeDialog} disabled={processing} data-autofocus>Cancel</SecondaryButton>
                        <DangerButton disabled={processing}>Delete Team</DangerButton>
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
