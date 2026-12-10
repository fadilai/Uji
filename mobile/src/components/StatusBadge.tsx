import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import type { StatusPermintaan } from '../models/RiwayatStatus';
import { colors } from './theme';

interface StatusTheme {
  label: string;
  bg: string;
  border: string;
  text: string;
  dot: string;
}

const statusThemes: Record<StatusPermintaan, StatusTheme> = {
  diajukan: {
    label: 'Diajukan',
    bg: '#EFF8FF',
    border: '#B2DDFF',
    text: colors.info,
    dot: colors.info,
  },
  diverifikasi: {
    label: 'Diverifikasi',
    bg: '#EEF4FF',
    border: '#C7D7FE',
    text: '#3538CD',
    dot: '#3538CD',
  },
  ditolak: {
    label: 'Ditolak',
    bg: '#FEF3F2',
    border: '#FECDCA',
    text: colors.danger,
    dot: colors.danger,
  },
  disetujui: {
    label: 'Disetujui',
    bg: '#ECFDF3',
    border: '#ABEFC6',
    text: colors.success,
    dot: colors.success,
  },
  dikerjakan: {
    label: 'Dikerjakan',
    bg: '#FFFAEB',
    border: '#FEDF89',
    text: colors.warning,
    dot: colors.warning,
  },
  selesai: {
    label: 'Selesai',
    bg: '#F8FAFC',
    border: '#E2E8F0',
    text: '#475569',
    dot: '#64748B',
  },
};

export function statusLabel(status: StatusPermintaan): string {
  return statusThemes[status]?.label ?? status;
}

export function StatusBadge({ status }: { status: StatusPermintaan }): React.JSX.Element {
  const theme = statusThemes[status] ?? {
    label: status,
    bg: '#F1F5F9',
    border: '#E2E8F0',
    text: colors.muted,
    dot: colors.muted,
  };

  return (
    <View
      style={[
        styles.badge,
        {
          backgroundColor: theme.bg,
          borderColor: theme.border,
        },
      ]}
    >
      <View style={[styles.dot, { backgroundColor: theme.dot }]} />
      <Text style={[styles.text, { color: theme.text }]}>{theme.label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: {
    alignItems: 'center',
    alignSelf: 'flex-start',
    borderRadius: 20,
    borderWidth: 1,
    flexDirection: 'row',
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  dot: {
    borderRadius: 3.5,
    height: 7,
    width: 7,
  },
  text: {
    fontSize: 12,
    fontWeight: '700',
    letterSpacing: 0.1,
  },
});