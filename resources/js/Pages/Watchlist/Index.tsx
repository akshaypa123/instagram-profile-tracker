import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Profile, PaginatedResponse, ProfileStatus } from '@/types/profile';

interface Props {
  profiles: PaginatedResponse<Profile>;
  filters: { q?: string; status?: string };
}

const STATUS_COLORS: Record<ProfileStatus, string> = {
  pending:  'bg-yellow-100 text-yellow-800',
  fetching: 'bg-blue-100 text-blue-800',
  fetched:  'bg-green-100 text-green-800',
  failed:   'bg-red-100 text-red-800',
};

export default function WatchlistIndex({ profiles, filters }: Props) {
  const [search, setSearch] = useState(filters.q ?? '');
  const [status, setStatus] = useState(filters.status ?? '');

  function applyFilters() {
    router.get('/watchlist', { q: search, status }, { preserveState: true, replace: true });
  }

  return (
    <>
      <Head title="Watchlist" />
      <div className="max-w-6xl mx-auto p-6 space-y-4">
        <div className="flex items-center justify-between">
          <h1 className="text-2xl font-bold">Watchlist</h1>
          <Link href="/watchlist/create" className="btn-primary">+ Add Handle</Link>
        </div>

        {/* Filters */}
        <div className="flex gap-3">
          <input
            className="border rounded px-3 py-2 text-sm flex-1"
            placeholder="Search username…"
            value={search}
            onChange={e => setSearch(e.target.value)}
            onKeyDown={e => e.key === 'Enter' && applyFilters()}
          />
          <select
            className="border rounded px-3 py-2 text-sm"
            value={status}
            onChange={e => { setStatus(e.target.value); }}
          >
            <option value="">All statuses</option>
            {(['pending','fetching','fetched','failed'] as ProfileStatus[]).map(s => (
              <option key={s} value={s}>{s}</option>
            ))}
          </select>
          <button className="btn-secondary" onClick={applyFilters}>Filter</button>
        </div>

        {/* Table */}
        <table className="w-full border-collapse text-sm">
          <thead>
            <tr className="border-b text-left">
              <th className="py-2 px-3">Username</th>
              <th className="py-2 px-3">Status</th>
              <th className="py-2 px-3">Followers</th>
              <th className="py-2 px-3">Last Refreshed</th>
              <th className="py-2 px-3"></th>
            </tr>
          </thead>
          <tbody>
            {profiles.data.map(profile => (
              <tr key={profile.id} className="border-b hover:bg-gray-50">
                <td className="py-2 px-3 font-mono">@{profile.username}</td>
                <td className="py-2 px-3">
                  <span className={`text-xs font-medium px-2 py-1 rounded-full ${STATUS_COLORS[profile.status]}`}>
                    {profile.status}
                  </span>
                </td>
                <td className="py-2 px-3">
                  {profile.followers_count?.toLocaleString() ?? '—'}
                </td>
                <td className="py-2 px-3 text-gray-500">
                  {profile.last_refreshed_at
                    ? new Date(profile.last_refreshed_at).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })
                    : '—'}
                </td>
                <td className="py-2 px-3">
                  <Link href={`/watchlist/${profile.id}`} className="text-blue-600 hover:underline">
                    View →
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>

        {/* Pagination */}
        <div className="flex gap-1">
          {profiles.links.map((link, i) => (
            <Link
              key={i}
              href={link.url ?? '#'}
              className={`px-3 py-1 rounded border text-sm ${link.active ? 'bg-blue-600 text-white' : 'bg-white'}`}
              dangerouslySetInnerHTML={{ __html: link.label }}
            />
          ))}
        </div>
      </div>
    </>
  );
}
