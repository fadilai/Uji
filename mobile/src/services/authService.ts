import type { ApiResponse } from '../models/ApiResponse';
import type { User } from '../models/User';
import { apiClient } from './apiClient';

export interface LoginData {
  token: string;
  user: User;
}

export const authService = {
  login(identity: string, password: string): Promise<ApiResponse<LoginData>> {
    const key = identity.includes('@') ? 'email' : 'username';

    return apiClient.request<LoginData>('/login', {
      method: 'POST',
      authenticated: false,
      body: { [key]: identity.trim(), password },
    });
  },

  me(): Promise<ApiResponse<User>> {
    return apiClient.request<User>('/me');
  },

  logout(): Promise<ApiResponse<null>> {
    return apiClient.request<null>('/logout', { method: 'POST' });
  },
};
