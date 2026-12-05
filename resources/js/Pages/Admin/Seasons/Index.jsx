import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import StatusBadge from '@/Components/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';
import { DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const selectClass = 'rounded-md border-admin-border bg-admin-background text-admin-text focus:border-admin-accent focus:ring-admin-accent';

export default function SeasonIndex({ seasons, leagues, filters, statuses, can, success }) {
    const [pendingSeason, setPendingSeason] = useState(null);
    const { delete: deleteSeason, patch, processing, errors, clearErrors } = useForm({});
    const indexUrl = route('admin.seasons.index');
    const showingDeleted = filters.deleted === '1';

    function filterSeasons(event) {
        event.preventDefault();

        const fields = new FormData(event.currentTarget);
        router.get(indexUrl, Object.fromEntries([...fields].filter(([, value]) => value)));
    }

    function closeDialog() {
        setPendingSeason(null);
        clearErrors();
    }

    function submitAction(event) {
        event.preventDefault();

        const parameters = [pendingSeason.league_id, pendingSeason.id];
        const options = { onSuccess: closeDialog };

        if (showingDeleted) {
            patch(route('admin.leagues.seasons.restore', parameters), options);
        } else {
            deleteSeason(route('admin.leagues.seasons.destroy', parameters), options);
        }
    }

    return (
        <AdminLayout title="Seasons">
            <Head title="Seasons" />
            <div className="flex flex-col gap-5">
                {success && (
                    <p role="status" className="rounded-lg border border-admin-success/30 bg-admin-success/10 px-4 py-3 text-sm text-admin-success">
                        {success}
                    </p>
                )}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <form key={JSON.stringify(filters)} onSubmit={filterSeasons} className="flex w-full flex-wrap items-end gap-3 sm:w-auto">
                        <div className="w-full space-y-2 sm:w-56">
                            <InputLabel htmlFor="filter-league" value="League" />
                            <select id="filter-league" name="league_id" defaultValue={filters.league_id} className={`${selectClass} w-full`}>
                                <option value="">All leagues</option>
                                {leagues.map((league) => <option key={league.id} value={league.id}>{league.name}</option>)}
                            </select>
                        </div>
                        <div className="space-y-2">
                            <InputLabel htmlFor="filter-status" value="Status" />
                            <select id="filter-status" name="status" defaultValue={filters.status} className={`${selectClass} capitalize`}>
                                <option value="">All statuses</option>
                                {statuses.map((status) => <option key={status} value={status}>{status}</option>)}
                            </select>
                        </div>
                        {can.delete && (
                            <div className="space-y-2">
                                <InputLabel htmlFor="filter-records" value="Visibility" />
                                <select id="filter-records" name="deleted" defaultValue={filters.deleted} className={selectClass}>
                                    <option value="">Current seasons</option>
                                    <option value="1">Deleted seasons</option>
                                </select>
                            </div>
                        )}
                        <PrimaryButton className="min-h-10">Filter</PrimaryButton>
                        {Object.values(filters).some(Boolean) && (
                            <Link href={indexUrl} className="py-2 text-sm text-admin-muted hover:text-admin-text">Clear filters</Link>
                        )}
                    </form>
                    {can.edit && (
                        <Link
                            href={route('admin.seasons.create', filters.league_id ? { league_id: filters.league_id } : {})}
                            className="inline-flex min-h-10 items-center rounded-md bg-admin-accent px-4 text-sm font-semibold text-admin-sidebar hover:bg-admin-accent/90"
                        >
                            Add Season
                        </Link>
                    )}
                </div>
                <section aria-label="Season results" className="overflow-hidden rounded-xl border border-admin-border bg-admin-card">
                    {seasons.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-admin-topbar text-admin-muted">
                                    <tr>
                                        {['Season name', 'League', 'Start date', 'End date', 'Status'].map((label) => (
                                            <th key={label} scope="col" className="whitespace-nowrap px-4 py-3 font-medium">{label}</th>
                                        ))}
                                        <th scope="col" className="px-4 py-3 text-right font-medium">Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-admin-border">
                                    {seasons.data.map((season) => (
                                        <tr key={season.id}>
                                            <th scope="row" className="min-w-36 wrap-anywhere px-4 py-3 font-medium">{season.name}</th>
                                            <td className="min-w-36 wrap-anywhere px-4 py-3">{season.league?.name}</td>
                                            <td className="whitespace-nowrap px-4 py-3"><time dateTime={season.start_date}>{season.start_date}</time></td>
                                            <td className="whitespace-nowrap px-4 py-3"><time dateTime={season.end_date}>{season.end_date}</time></td>
                                            <td className="px-4 py-3"><StatusBadge status={season.status} /></td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-4">
                                                    {!showingDeleted && (
                                                        <Link href={route('admin.leagues.seasons.show', [season.league_id, season.id])} aria-label={`View ${season.name}`} className="text-admin-accent hover:underline">View</Link>
                                                    )}
                                                    {!showingDeleted && can.edit && (
                                                        <Link href={route('admin.leagues.seasons.edit', [season.league_id, season.id])} aria-label={`Edit ${season.name}`} className="text-admin-accent hover:underline">Edit</Link>
                                                    )}
                                                    {can.delete && (
                                                        <button type="button" onClick={() => setPendingSeason(season)} aria-label={`${showingDeleted ? 'Restore' : 'Delete'} ${season.name}`} className={`${showingDeleted ? 'text-admin-accent' : 'text-admin-danger'} hover:underline`}>
                                                            {showingDeleted ? 'Restore' : 'Delete'}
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
                            {Object.values(filters).some(Boolean) ? 'No seasons match your filters.' : 'No seasons found.'}
                        </p>
                    )}
                    {seasons.last_page > 1 && (
                        <nav aria-label="Season pagination" className="flex flex-wrap items-center justify-between gap-3 border-t border-admin-border px-4 py-3 text-sm">
                            <p className="text-admin-muted">Page {seasons.current_page} of {seasons.last_page}</p>
                            <div className="flex gap-4">
                                {seasons.prev_page_url && <Link href={seasons.prev_page_url} className="text-admin-accent hover:underline">Previous</Link>}
                                {seasons.next_page_url && <Link href={seasons.next_page_url} className="text-admin-accent hover:underline">Next</Link>}
                            </div>
                        </nav>
                    )}
                </section>
            </div>
            <Modal show={Boolean(pendingSeason)} onClose={closeDialog} closeable={!processing} maxWidth="md" className="app-theme">
                <form onSubmit={submitAction} className="space-y-4 p-6">
                    <DialogTitle className="text-lg font-semibold">{showingDeleted ? 'Restore season?' : 'Delete season?'}</DialogTitle>
                    <p className="wrap-anywhere text-sm text-admin-muted">
                        {showingDeleted ? `Restore ${pendingSeason?.name} to the season list?` : `Delete ${pendingSeason?.name} from the season list?`}
                    </p>
                    <div role="alert">
                        <InputError message={errors.start_date} />
                        <InputError message={errors.status} />
                    </div>
                    <div className="flex flex-wrap justify-end gap-3">
                        <SecondaryButton onClick={closeDialog} disabled={processing} data-autofocus>Cancel</SecondaryButton>
                        {showingDeleted
                            ? <PrimaryButton disabled={processing}>Restore Season</PrimaryButton>
                            : <DangerButton disabled={processing}>Delete Season</DangerButton>}
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
