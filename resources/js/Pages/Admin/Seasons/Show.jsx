import StatusBadge from "@/Components/StatusBadge";
import AdminLayout from "@/Layouts/AdminLayout";
import { Head, Link } from "@inertiajs/react";

export default function Show({ league, season, canEdit, success }) {
    return (
        <AdminLayout title={season.name}>
            <Head title={season.name} />
            <div className="flex max-w-2xl flex-col gap-5">
                {success && (
                    <p
                        role="status"
                        className="rounded-lg border border-admin-success/30 bg-admin-success/10 px-4 py-3 text-sm text-admin-success"
                    >
                        {success}
                    </p>
                )}
                <div className="flex flex-wrap gap-4 text-sm">
                    <Link
                        href={route("admin.seasons.index", {
                            league_id: league.id,
                        })}
                        className="text-admin-accent hover:underline"
                    >
                        Back to League Seasons
                    </Link>
                    {canEdit && (
                        <Link
                            href={route("admin.leagues.seasons.edit", [
                                league.id,
                                season.id,
                            ])}
                            className="text-admin-accent hover:underline"
                        >
                            Edit Season
                        </Link>
                    )}
                </div>
                <dl className="grid gap-5 rounded-xl border border-admin-border bg-admin-card p-4 sm:grid-cols-2 sm:p-6">
                    <div>
                        <dt className="mb-1 text-sm text-admin-muted">
                            League
                        </dt>
                        <dd>{league.name}</dd>
                    </div>
                    <div>
                        <dt className="mb-1 text-sm text-admin-muted">
                            Status
                        </dt>
                        <dd>
                            <StatusBadge status={season.status} />
                        </dd>
                    </div>
                    <div>
                        <dt className="mb-1 text-sm text-admin-muted">
                            Start date
                        </dt>
                        <dd>
                            <time dateTime={season.start_date}>
                                {season.start_date}
                            </time>
                        </dd>
                    </div>
                    <div>
                        <dt className="mb-1 text-sm text-admin-muted">
                            End date
                        </dt>
                        <dd>
                            <time dateTime={season.end_date}>
                                {season.end_date}
                            </time>
                        </dd>
                    </div>
                    {season.description && (
                        <div className="sm:col-span-2">
                            <dt className="mb-1 text-sm text-admin-muted">
                                Description
                            </dt>
                            <dd className="whitespace-pre-wrap wrap-anywhere">
                                {season.description}
                            </dd>
                        </div>
                    )}
                </dl>
            </div>
        </AdminLayout>
    );
}
