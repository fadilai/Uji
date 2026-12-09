export type FieldErrors = Record<string, string[]>;

export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
  meta: Record<string, unknown>;
  errors?: FieldErrors;
}

export interface PaginationMeta {
  [key: string]: unknown;
  page: number;
  per_page: number;
  total: number;
}
