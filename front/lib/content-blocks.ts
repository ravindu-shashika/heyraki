import type { ApiContentBlock, ApiContentBlockStyles } from '@/lib/api';
import type { CSSProperties } from 'react';

export type ContentBlockMap = Record<string, ApiContentBlock>;

export function indexContentBlocks(blocks: ApiContentBlock[]): ContentBlockMap {
  return Object.fromEntries(blocks.map((b) => [b.key, b]));
}

export function blockBody(
  map: ContentBlockMap,
  key: string,
  fallback: string
): string {
  const body = map[key]?.body;
  return body != null && String(body).trim() !== '' ? String(body) : fallback;
}

export function blockUrl(map: ContentBlockMap, key: string): string | null {
  const url = map[key]?.url;
  if (url == null) return null;
  const trimmed = String(url).trim();
  return trimmed !== '' ? trimmed : null;
}

export function blockStyle(
  map: ContentBlockMap,
  key: string,
  fallback: CSSProperties = {}
): CSSProperties {
  const styles: ApiContentBlockStyles = map[key]?.styles || {};
  return {
    ...fallback,
    ...(styles.fontSize ? { fontSize: styles.fontSize } : {}),
    ...(styles.color ? { color: styles.color } : {}),
    ...(styles.backgroundColor ? { backgroundColor: styles.backgroundColor } : {}),
    ...(styles.fontWeight ? { fontWeight: styles.fontWeight as CSSProperties['fontWeight'] } : {}),
    ...(styles.letterSpacing ? { letterSpacing: styles.letterSpacing } : {}),
  };
}
