import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useReducer,
} from 'react';
import * as Keychain from 'react-native-keychain';
import { getBaseUrl, normalizeBaseUrl, saveBaseUrl } from '../config/baseUrl';
import type { User } from '../models/User';
import { ApiError, apiClient } from '../services/apiClient';
import { authService } from '../services/authService';

const KEYCHAIN_SERVICE = 'id.go.diskominfo.permintaan.mobile';

interface AuthState {
  status: 'loading' | 'anonymous' | 'authenticated';
  user: User | null;
  token: string | null;
  message: string | null;
}

type AuthAction =
  | { type: 'loading' }
  | { type: 'authenticated'; user: User; token: string }
  | { type: 'anonymous'; message?: string | null };

interface AuthContextValue {
  state: AuthState;
  login: (identity: string, password: string) => Promise<void>;
  logout: () => Promise<string | null>;
  updateBaseUrl: (value: string) => Promise<string | null>;
  clearMessage: () => void;
  retryRestore: () => void;
}

const initialState: AuthState = {
  status: 'loading',
  user: null,
  token: null,
  message: null,
};

const AuthContext = createContext<AuthContextValue | null>(null);

function authReducer(state: AuthState, action: AuthAction): AuthState {
  switch (action.type) {
    case 'loading':
      return { ...initialState, status: 'loading' };
    case 'authenticated':
      return {
        status: 'authenticated',
        user: action.user,
        token: action.token,
        message: null,
      };
    case 'anonymous':
      return {
        status: 'anonymous',
        user: null,
        token: null,
        message: action.message ?? null,
      };
  }
}

function errorMessage(error: unknown): string {
  if (error instanceof Error && error.message.trim()) {
    return error.message;
  }

  return 'Terjadi kesalahan. Silakan coba kembali.';
}

export function AuthProvider({ children }: React.PropsWithChildren): React.JSX.Element {
  const [state, dispatch] = useReducer(authReducer, initialState);

  const clearLocalSession = useCallback(async (message: string | null = null) => {
    apiClient.setAccessToken(null);
    dispatch({ type: 'anonymous', message });

    try {
      const cleared = await Keychain.resetGenericPassword({ service: KEYCHAIN_SERVICE });
      if (!cleared) {
        dispatch({
          type: 'anonymous',
          message: 'Token tidak berhasil dihapus dari penyimpanan aman. Hapus data aplikasi sebelum digunakan kembali.',
        });
      }
    } catch {
      dispatch({
        type: 'anonymous',
        message: 'Penyimpanan token aman gagal diakses. Hapus data aplikasi sebelum masuk kembali.',
      });
    }
  }, []);

  const restoreSession = useCallback(async () => {
    dispatch({ type: 'loading' });

    try {
      const credentials = await Keychain.getGenericPassword({ service: KEYCHAIN_SERVICE });
      if (!credentials) {
        apiClient.setAccessToken(null);
        dispatch({ type: 'anonymous' });
        return;
      }

      apiClient.setAccessToken(credentials.password);
      const response = await authService.me();
      dispatch({
        type: 'authenticated',
        user: response.data,
        token: credentials.password,
      });
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        return;
      }

      apiClient.setAccessToken(null);
      dispatch({
        type: 'anonymous',
        message: errorMessage(error),
      });
    }
  }, []);

  useEffect(() => {
    apiClient.setUnauthorizedHandler(() => {
      return clearLocalSession('Sesi berakhir. Silakan masuk kembali.');
    });

    restoreSession().catch(() => {
      dispatch({ type: 'anonymous', message: 'Sesi tidak dapat dipulihkan.' });
    });

    return () => apiClient.setUnauthorizedHandler(null);
  }, [clearLocalSession, restoreSession]);

  const login = useCallback(async (identity: string, password: string) => {
    try {
      const response = await authService.login(identity, password);
      const { token, user } = response.data;
      const stored = await Keychain.setGenericPassword('access-token', token, {
        service: KEYCHAIN_SERVICE,
        accessible: Keychain.ACCESSIBLE.WHEN_UNLOCKED_THIS_DEVICE_ONLY,
      });

      if (!stored) {
        let revokeWarning = '';
        apiClient.setAccessToken(token);
        try {
          await authService.logout();
        } catch {
          revokeWarning = ' Server tidak dapat dihubungi untuk mencabut token.';
        } finally {
          apiClient.setAccessToken(null);
        }

        throw new Error(`Token tidak dapat disimpan dengan aman di perangkat ini.${revokeWarning}`);
      }

      apiClient.setAccessToken(token);
      dispatch({ type: 'authenticated', user, token });
    } catch (error) {
      dispatch({ type: 'anonymous', message: errorMessage(error) });
      throw error;
    }
  }, []);

  const logout = useCallback(async (): Promise<string | null> => {
    let warning: string | null = null;

    try {
      await authService.logout();
    } catch (error) {
      if (!(error instanceof ApiError && error.status === 401)) {
        warning = 'Tidak dapat menghubungi server untuk mencabut token. Token lokal tetap dihapus.';
      }
    }

    try {
      apiClient.setAccessToken(null);
      const cleared = await Keychain.resetGenericPassword({ service: KEYCHAIN_SERVICE });
      if (!cleared) {
        warning = 'Token server diproses, tetapi token lokal tidak berhasil dihapus.';
      }
    } catch {
      apiClient.setAccessToken(null);
      warning = 'Penyimpanan aman gagal diakses. Hapus data aplikasi sebelum digunakan kembali.';
    }

    dispatch({ type: 'anonymous', message: warning });
    return warning;
  }, []);

  const updateBaseUrl = useCallback(async (value: string): Promise<string | null> => {
    const normalizedUrl = normalizeBaseUrl(value);
    const currentUrl = await getBaseUrl();
    let warning: string | null = null;

    if (normalizedUrl !== currentUrl && state.token !== null) {
      warning = await logout();
    }

    await saveBaseUrl(normalizedUrl);
    return warning;
  }, [logout, state.token]);

  const clearMessage = useCallback(() => {
    dispatch({ type: 'anonymous' });
  }, []);

  const value = useMemo<AuthContextValue>(() => ({
    state,
    login,
    logout,
    updateBaseUrl,
    clearMessage,
    retryRestore: () => {
      restoreSession().catch(() => {
        dispatch({ type: 'anonymous', message: 'Sesi tidak dapat dipulihkan.' });
      });
    },
  }), [clearMessage, login, logout, restoreSession, state, updateBaseUrl]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext);
  if (context === null) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider.');
  }

  return context;
}
