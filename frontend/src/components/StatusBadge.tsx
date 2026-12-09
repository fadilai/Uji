import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import type { StatusPermintaan } from '../models/RiwayatStatus';
import { colors } from './theme';

const labels: Record<StatusPermintaan, string> = {
  diajukan: 'Diajukan',
  diverifikasi: 'Diverifikasi',
  ditolak: 'Ditolak',
  disetujui: 'Disetujui',
  dikerjakan: 'Dikerjakan',
  selesai: 'Selesai',
};

const backgrounds: Record<StatusPermintaan, string> = {
  diajukan: '#EFF8FF',
  diverifikasi: '#EEF4FF',
  ditolak: '#FEF3F2',
  disetujui: '#ECFDF3',
  dikerjakan: '#FFFAEB',
  selesai: '#F2F4F7',
};

const foregrounds: Record<StatusPermintaan, string> = {
  diajukan: colors.info,
  diverifikasi: '#3538CD',
  ditolak: colors.danger,
  disetujui: colors.success,
  dikerjakan: colors.warning,
  selesai: colors.muted,
};

export function statusLabel(status: StatusPermintaan): string {
  return labels[status];
}

export function StatusBadge({ status }: { status: StatusPermintaan }): React.JSX.Element {
  return (
    <View style={[styles.badge, { backgroundColor: backgrounds[status] }]}>
      <Text style={[styles.text, { color: foregrounds[status] }]}>
        {labels[status]}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: {
    alignSelf: 'flex-start',
    borderRadius: 20,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  text: {
    fontSize: 12,
    fontWeight: '700',
  },
});
