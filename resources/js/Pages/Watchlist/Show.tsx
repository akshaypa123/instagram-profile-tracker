import { Head, router, usePage } from '@inertiajs/react';
import { Profile, Snapshot } from '@/types/profile';

interface Props {
  profile: Profile;
  snapshots: Snapshot[];
}

export default function WatchlistShow({ profile, snapshots }: Props) {
  function refetch() {
    router.post(`/watchlist/${profile.id}/refetch`, {}, {
      onSuccess: () => {/* toast handled by flash */},
    });
  }

  return (
    <>
      <Head title={`@${profile.username}`} />
      <div className="max-w-4xl mx-auto p-6 space-y-6">
        <div className="flex items-start gap-4">
          {profile.profile_picture_url && (
            <img src={profile.profile_picture_url} className="w-16 h-16 rounded-full" alt="" />
          )}
          <div className="flex-1">
            <h1 className="text-xl font-bold">@{profile.username}</h1>
            {profile.full_name && <p className="text-gray-600">{profile.full_name}</p>}
            {profile.bio && <p className="text-sm mt-1">{profile.bio}</p>}
          </div>
          <button
            onClick={refetch}
            className="btn-secondary"
            disabled={profile.status === 'fetching'}
          >
            {profile.status === 'fetching' ? 'Fetching…' : 'Re-fetch now'}
          </button>
        </div>

        {/* Metrics */}
        <div className="grid grid-cols-3 gap-4">
          {[
            { label: 'Followers', value: profile.followers_count },
            { label: 'Following', value: profile.following_count },
            { label: 'Posts',     value: profile.posts_count },
          ].map(m => (
            <div key={m.label} className="border rounded p-4 text-center">
              <div className="text-2xl font-bold">{m.value?.toLocaleString() ?? '—'}</div>
              <div className="text-sm text-gray-500">{m.label}</div>
            </div>
          ))}
        </div>

        {/* Snapshot history */}
        <div>
          <h2 className="text-lg font-semibold mb-2">Snapshot History (30 days)</h2>
          <table className="w-full text-sm border-collapse">
            <thead>
              <tr className="border-b">
                <th className="py-2 px-3 text-left">Date (IST)</th>
                <th className="py-2 px-3 text-right">Followers</th>
                <th className="py-2 px-3 text-right">Delta</th>
              </tr>
            </thead>
            <tbody>
              {snapshots.map(snap => (
                <tr key={snap.id} className="border-b">
                  <td className="py-2 px-3">
                    {new Date(snap.fetched_at).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })}
                  </td>
                  <td className="py-2 px-3 text-right">
                    {snap.followers_count?.toLocaleString() ?? '—'}
                  </td>
                  <td className={`py-2 px-3 text-right font-medium ${
                    snap.follower_delta > 0 ? 'text-green-600' : snap.follower_delta < 0 ? 'text-red-600' : 'text-gray-400'
                  }`}>
                    {snap.follower_delta > 0 ? '+' : ''}
                    {snap.follower_delta.toLocaleString()}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </>
  );
}
