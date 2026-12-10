import { Platform } from 'react-native';
import ReactNativeBlobUtil from 'react-native-blob-util';
import type { Lampiran } from '../models/Permintaan';
import { getBaseUrl } from '../config/baseUrl';
import { apiClient } from './apiClient';

function getFileExtension(fileName: string): string | undefined {
  const parts = fileName.split('.');
  if (parts.length < 2) return undefined;
  return parts.pop()?.toLowerCase().replace(/[^a-z0-9]/g, '') || undefined;
}

export const attachmentService = {
  async open(attachment: Lampiran): Promise<void> {
    const baseUrl = await getBaseUrl();
    const token = apiClient.getAccessToken();

    if (!token) {
      throw new Error('Sesi berakhir. Silakan masuk kembali.');
    }

    const url = `${baseUrl}/api/lampiran/${attachment.id}/download`;
    const extension = getFileExtension(attachment.nama_file);
    const mimeType = attachment.tipe || 'application/octet-stream';

    let response;
    try {
      response = await ReactNativeBlobUtil.config({
        appendExt: extension,
        fileCache: true,
        overwrite: true,
      }).fetch('GET', url, {
        Accept: '*/*',
        Authorization: `Bearer ${token}`,
      });
    } catch {
      throw new Error('Lampiran tidak dapat diunduh. Periksa koneksi dan coba lagi.');
    }

    const status = response.respInfo.status;
    if (status < 200 || status >= 300) {
      if (status === 401) {
        throw new Error('Sesi berakhir. Silakan masuk kembali.');
      }
      if (status === 403) {
        throw new Error('Anda tidak memiliki izin untuk melihat lampiran ini.');
      }
      if (status === 404) {
        throw new Error('Lampiran tidak ditemukan atau berkasnya sudah hilang.');
      }
      throw new Error(`Lampiran tidak dapat diunduh (${status}).`);
    }

    const path = response.path();
    if (!path) {
      throw new Error('Lampiran berhasil diunduh tetapi lokasi berkas tidak ditemukan.');
    }

    if (Platform.OS === 'android') {
      await ReactNativeBlobUtil.android.actionViewIntent(path, mimeType);
    } else if (Platform.OS === 'ios') {
      await ReactNativeBlobUtil.ios.presentPreview(path);
    }
  },
};
