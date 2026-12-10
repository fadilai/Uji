import { getBaseUrl } from '../config/baseUrl';
import type { ApiResponse, FieldErrors } from '../models/ApiResponse';

interface ApiRequestOptions {
  method?: 'GET' | 'POST';
  body?: Record<string, unknown>;
  authenticated?: boolean;
}

export class ApiError extends Error {
  constructor(
    message: string,
    readonly status?: number,
    readonly errors?: FieldErrors,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isApiResponse<T>(value: unknown): value is ApiResponse<T> {
  return (
    isRecord(value) &&
    typeof value.success === 'boolean' &&
    typeof value.message === 'string' &&
    'data' in value &&
    isRecord(value.meta)
  );
}

function readFieldErrors(value: unknown): FieldErrors | undefined {
  if (!isRecord(value)) {
    return undefined;
  }

  const errors: FieldErrors = {};
  for (const [field, messages] of Object.entries(value)) {
    if (Array.isArray(messages)) {
      errors[field] = messages.filter((message): message is string => typeof message === 'string');
    }
  }

  return Object.keys(errors).length > 0 ? errors : undefined;
}

const REQUEST_TIMEOUT_MS = 15_000;

class ApiClient {
  private accessToken: string | null = null;
  private unauthorizedHandler: (() => void | Promise<void>) | null = null;

  setAccessToken(token: string | null): void {
    this.accessToken = token;
  }

  getAccessToken(): string | null {
    return this.accessToken;
  }

  setUnauthorizedHandler(handler: (() => void | Promise<void>) | null): void {
    this.unauthorizedHandler = handler;
  }

  async request<T>(
    path: string,
    options: ApiRequestOptions = {},
  ): Promise<ApiResponse<T>> {
    let baseUrl: string;

    try {
      baseUrl = await getBaseUrl();
    } catch {
      throw new ApiError('Alamat server tersimpan tidak dapat dibaca. Periksa Pengaturan.');
    }

    const requestToken = options.authenticated === false ? null : this.accessToken;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
    let response: Response;

    try {
      response = await fetch(`${baseUrl}/api${path}`, {
        method: options.method ?? 'GET',
        headers: {
          Accept: 'application/json',
          ...(options.body ? { 'Content-Type': 'application/json' } : {}),
          ...(requestToken ? { Authorization: `Bearer ${requestToken}` } : {}),
        },
        ...(options.body ? { body: JSON.stringify(options.body) } : {}),
        signal: controller.signal,
      });
    } catch {
      if (controller.signal.aborted) {
        throw new ApiError('Waktu tunggu habis. Periksa koneksi dan alamat server.');
      }

      throw new ApiError('Tidak dapat menghubungi server. Periksa koneksi dan alamat server.');
    } finally {
      clearTimeout(timeoutId);
    }

    let payload: unknown;
    try {
      payload = await response.json();
    } catch {
      if (response.status === 401) {
        await this.handleUnauthorized(requestToken);
        throw new ApiError('Sesi berakhir. Silakan masuk kembali.', 401);
      }

      throw new ApiError('Server mengirim respons yang tidak dapat dibaca.', response.status);
    }

    if (response.status === 401) {
      await this.handleUnauthorized(requestToken);
    }

    if (!isApiResponse<T>(payload)) {
      throw new ApiError('Format respons server tidak sesuai.', response.status);
    }

    if (!response.ok || !payload.success) {
      throw new ApiError(
        payload.message || 'Permintaan tidak dapat diproses.',
        response.status,
        readFieldErrors(payload.errors),
      );
    }

    return payload;
  }

  private async handleUnauthorized(token: string | null): Promise<void> {
    if (token === null) {
      return;
    }

    this.accessToken = null;
    await this.unauthorizedHandler?.();
  }
}

export const apiClient = new ApiClient();
