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
  initial_scene_id: number | null;
  initial_scene: {
    scene_key: string;
  } | null;
}

export interface StoryAuthor {
  id: number;
  name: string;
}

export interface StoryScene {
  id: number;
  scene_key: string;
  title: string | null;
  content: string;
  decisions: StoryDecision[];
}

export interface StoryDecision {
  id: number;
  text: string;
  position: number;
  target_scene_key: string;
}