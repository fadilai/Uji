import type { ApiResponse, PaginationMeta } from '../models/ApiResponse';
import type { Permintaan, PermintaanDetail } from '../models/Permintaan';
import type { StatusPermintaan } from '../models/RiwayatStatus';
import { ApiError, apiClient } from './apiClient';

export interface PermintaanListResponse extends ApiResponse<Permintaan[]> {
  meta: PaginationMeta;
}

export const permintaanService = {
  async list(
    page: number,
    perPage: number,
    status: StatusPermintaan | null,
  ): Promise<PermintaanListResponse> {
    const query = new URLSearchParams({
      page: String(page),
      per_page: String(perPage),
      ...(status ? { status } : {}),
    });

    const response = await apiClient.request<Permintaan[]>(`/permintaan?${query.toString()}`);
    const { page: responsePage, per_page: responsePerPage, total } = response.meta;

    if (
      typeof responsePage !== 'number' ||
      typeof responsePerPage !== 'number' ||
      typeof total !== 'number'
    ) {
      throw new ApiError('Server mengirim metadata paginasi yang tidak valid.');
    }

    return {
      ...response,
      meta: {
        page: responsePage,
        per_page: responsePerPage,
        total,
      },
    };
  },

  detail(id: number): Promise<ApiResponse<PermintaanDetail>> {
    return apiClient.request<PermintaanDetail>(`/permintaan/${id}`);
  },
};
