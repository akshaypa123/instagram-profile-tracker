export type ProfileStatus = 'pending' | 'fetching' | 'fetched' | 'failed';

export interface Profile {
  id: number;
  username: string;
  platform: string;
  status: ProfileStatus;
  error_message: string | null;
  followers_count: number | null;
  following_count: number | null;
  posts_count: number | null;
  bio: string | null;
  profile_picture_url: string | null;
  full_name: string | null;
  last_refreshed_at: string | null;
}

export interface Snapshot {
  id: number;
  profile_id: number;
  followers_count: number | null;
  follower_delta: number;
  fetched_at: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  links: { url: string | null; label: string; active: boolean }[];
}
