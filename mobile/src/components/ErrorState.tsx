import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { LiquidGlass, LiquidPressable } from './LiquidGlass';
import { colors } from './theme';

export type ErrorStateKind =
  | 'auto'
  | 'general'
  | 'server'
  | 'network'
  | 'permission'
  | 'notFound'
  | 'session';

interface ErrorStateProps {
  message: string;
  onRetry: () => void;
  kind?: ErrorStateKind;
  title?: string;
  retryLabel?: string;
}

const titles: Record<Exclude<ErrorStateKind, 'auto'>, string> = {
  general: 'Tidak dapat memuat data',
  server: 'Server error',
  network: 'Koneksi ke server gagal',
  permission: 'Akses ditolak',
  notFound: 'Data tidak ditemukan',
  session: 'Sesi berakhir',
};

function inferErrorKind(message: string): Exclude<ErrorStateKind, 'auto'> {
  const normalized = message.toLowerCase();

  if (normalized.includes('sesi') && normalized.includes('masuk')) return 'session';
  if (normalized.includes('sesi berakhir')) return 'session';
  if (normalized.includes('tidak memiliki izin') || normalized.includes('akses ditolak')) return 'permission';
  if (normalized.includes('tidak ditemukan')) return 'notFound';
  if (
    normalized.includes('tidak dapat menghubungi server') ||
    normalized.includes('waktu tunggu') ||
    normalized.includes('koneksi')
  ) {
    return 'network';
  }
  if (
    normalized.includes('server') ||
    normalized.includes('respons') ||
    normalized.includes('kesalahan internal') ||
    normalized.includes('tidak dapat diproses')
  ) {
    return 'server';
  }

  return 'general';
}

export function ErrorState({
  message,
  onRetry,
  kind = 'auto',
  title,
  retryLabel = 'Coba lagi',
}: ErrorStateProps): React.JSX.Element {
  const resolvedKind = kind === 'auto' ? inferErrorKind(message) : kind;
  const resolvedTitle = title ?? titles[resolvedKind];
  const iconText =
    resolvedKind === 'server'
      ? 'S'
      : resolvedKind === 'network'
        ? 'N'
        : resolvedKind === 'permission'
          ? 'A'
          : resolvedKind === 'notFound'
            ? '?'
            : resolvedKind === 'session'
              ? 'U'
              : '!';

  return (
    <LiquidGlass
      accessibilityRole="alert"
      variant="thick"
      borderRadius={22}
      style={styles.container}
      contentStyle={styles.content}
    >
      <View style={styles.icon}>
        <Text style={styles.iconText}>{iconText}</Text>
      </View>
      <Text style={styles.eyebrow}>{resolvedKind === 'server' ? 'Screen server error' : 'Status'}</Text>
      <Text style={styles.title}>{resolvedTitle}</Text>
      <View style={styles.messagePanel}>
        <Text style={styles.message}>{message}</Text>
      </View>
      <Text style={styles.hint}>
        {resolvedKind === 'server'
          ? 'Periksa koneksi dan coba lagi. Jika masih gagal, periksa log server.'
          : resolvedKind === 'network'
            ? 'Pastikan server aktif, alamat server benar, dan perangkat terhubung ke jaringan.'
            : resolvedKind === 'permission'
              ? 'Gunakan akun yang memiliki akses atau hubungi admin.'
              : resolvedKind === 'notFound'
                ? 'Data mungkin sudah dihapus atau tidak tersedia untuk akun ini.'
                : resolvedKind === 'session'
                  ? 'Silakan masuk kembali untuk melanjutkan.'
                  : 'Periksa kembali dan coba lagi.'}
      </Text>
      <LiquidPressable
        accessibilityRole="button"
        onPress={onRetry}
        pressedScale={0.96}
        style={styles.button}
      >
        <Text style={styles.buttonText}>{retryLabel}</Text>
      </LiquidPressable>
    </LiquidGlass>
  );
}

const styles = StyleSheet.create({
  container: {
    marginVertical: 8,
    paddingHorizontal: 24,
    paddingVertical: 32,
    width: '100%',
  },
  content: {
    alignItems: 'center',
  },
  icon: {
    alignItems: 'center',
    backgroundColor: 'rgba(240, 68, 56, 0.10)',
    borderColor: 'rgba(240, 68, 56, 0.18)',
    borderRadius: 18,
    borderWidth: 1,
    height: 48,
    justifyContent: 'center',
    marginBottom: 12,
    width: 48,
  },
  iconText: {
    color: colors.danger,
    fontSize: 22,
    fontWeight: '900',
  },
  eyebrow: {
    color: colors.danger,
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.5,
    marginBottom: 5,
    textTransform: 'uppercase',
  },
  title: {
    color: colors.danger,
    fontSize: 20,
    fontWeight: '900',
    textAlign: 'center',
  },
  messagePanel: {
    backgroundColor: 'rgba(240, 68, 56, 0.07)',
    borderColor: 'rgba(240, 68, 56, 0.14)',
    borderRadius: 14,
    borderWidth: 1,
    marginTop: 12,
    maxWidth: 360,
    paddingHorizontal: 14,
    paddingVertical: 12,
    width: '100%',
  },
  message: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 21,
    textAlign: 'center',
  },
  hint: {
    color: colors.muted,
    fontSize: 12,
    lineHeight: 18,
    marginTop: 10,
    maxWidth: 330,
    textAlign: 'center',
  },
  button: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 14,
    marginTop: 18,
    minHeight: 46,
    paddingHorizontal: 22,
    paddingVertical: 11,
  },
  buttonText: {
    color: colors.surface,
    fontWeight: '800',
  },
});
