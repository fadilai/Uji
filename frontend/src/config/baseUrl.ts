import AsyncStorage from '@react-native-async-storage/async-storage';

export const DEFAULT_BASE_URL = 'https://permintaan.direbahin.id';
const BASE_URL_STORAGE_KEY = 'permintaan.baseUrl';

export function normalizeBaseUrl(value: string): string {
  let url: URL;

  try {
    url = new URL(value.trim());
  } catch {
    throw new Error('Masukkan alamat server yang valid, misalnya http://10.0.2.2:8000.');
  }

  if (
    !['http:', 'https:'].includes(url.protocol) ||
    !url.hostname ||
    url.username ||
    url.password ||
    url.pathname !== '/' ||
    url.search ||
    url.hash
  ) {
    throw new Error('Gunakan alamat HTTP/HTTPS tanpa path, parameter, atau kredensial.');
  }

  return url.origin;
}

export async function getBaseUrl(): Promise<string> {
  const savedUrl = await AsyncStorage.getItem(BASE_URL_STORAGE_KEY);
  return savedUrl === null ? DEFAULT_BASE_URL : normalizeBaseUrl(savedUrl);
}

export async function saveBaseUrl(value: string): Promise<string> {
  const normalizedUrl = normalizeBaseUrl(value);
  await AsyncStorage.setItem(BASE_URL_STORAGE_KEY, normalizedUrl);
  return normalizedUrl;
}
