export interface Story {
  id: number;
  slug: string;
  status: string;
  current_published_version: StoryVersion;
  author: StoryAuthor;
}

export interface StoryVersion {
  id: number;
  version_number: number;
  title: string;
  synopsis: string | null;
  cover_image_path: string | null;
  status: string;
  published_at: string | null;
}

export interface StoryAuthor {
  id: number;
  name: string;
}