import React, { useCallback, useEffect, useState } from 'react';
import {
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ErrorState } from '../components/ErrorState';
import { LoadingIndicator } from '../components/LoadingIndicator';
import { StatusBadge } from '../components/StatusBadge';
import { colors } from '../components/theme';
import type { PermintaanDetail } from '../models/Permintaan';
import { permintaanService } from '../services/permintaanService';
import type { RootStackParamList } from '../navigation/RootNavigator';

type Props = NativeStackScreenProps<RootStackParamList, 'PermintaanDetail'>;

function formatDate(value: string | null): string {
  if (!value) {
    return 'Belum ditentukan';
  }

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
}

function formatSize(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`;
  }

  return `${(bytes / 1024).toFixed(1)} KB`;
}

export function PermintaanDetailScreen({ route }: Props): React.JSX.Element {
  const { id } = route.params;
  const [detail, setDetail] = useState<PermintaanDetail | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const loadDetail = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const response = await permintaanService.detail(id);
      setDetail(response.data);
    } catch (loadError) {
      setError(
        loadError instanceof Error
          ? loadError.message
          : 'Detail permintaan tidak dapat dimuat.',
      );
    } finally {
      setIsLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadDetail();
  }, [loadDetail]);

  if (isLoading && detail === null) {
    return <LoadingIndicator message="Memuat detail permintaan..." />;
  }

  if (error && detail === null) {
    return <ErrorState message={error} onRetry={() => loadDetail()} />;
  }

  if (detail === null) {
    return <ErrorState message="Detail permintaan tidak tersedia." onRetry={() => loadDetail()} />;
  }

  return (
    <ScrollView contentContainerStyle={styles.content}>
      {error ? <ErrorState message={error} onRetry={() => loadDetail()} /> : null}
      <View style={styles.card}>
        <Text style={styles.number}>{detail.nomor}</Text>
        <Text style={styles.title}>{detail.judul}</Text>
        <View style={styles.badgeRow}>
          <StatusBadge status={detail.status} />
          {detail.prioritas ? (
            <Text style={styles.priority}>Prioritas {detail.prioritas}</Text>
          ) : null}
        </View>
        <Text style={styles.label}>Perangkat daerah</Text>
        <Text style={styles.value}>{detail.perangkat_daerah ?? 'Tidak tersedia'}</Text>
        <Text style={styles.label}>Jenis permintaan</Text>
        <Text style={styles.value}>{detail.jenis.replace(/_/g, ' ')}</Text>
        <Text style={styles.label}>Target tanggal</Text>
        <Text style={styles.value}>{formatDate(detail.target_tanggal)}</Text>
        <Text style={styles.label}>Deskripsi</Text>
        <Text style={styles.description}>{detail.deskripsi}</Text>
        {detail.alasan_penolakan ? (
          <>
            <Text style={styles.label}>Alasan penolakan</Text>
            <Text style={styles.description}>{detail.alasan_penolakan}</Text>
          </>
        ) : null}
        <Text style={styles.label}>Pemohon</Text>
        <Text style={styles.value}>{detail.pemohon?.nama ?? 'Tidak tersedia'}</Text>
        <Text style={styles.label}>Developer</Text>
        <Text style={styles.value}>{detail.developer?.nama ?? 'Belum ditugaskan'}</Text>
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Riwayat Status</Text>
        {detail.riwayat_status.length === 0 ? (
          <Text style={styles.muted}>Belum ada riwayat status.</Text>
        ) : (
          detail.riwayat_status.map((item, index) => (
            <View key={item.id} style={styles.timelineRow}>
              <View style={styles.timelineMarker}>
                <View style={styles.timelineDot} />
                {index < detail.riwayat_status.length - 1 ? (
                  <View style={styles.timelineLine} />
                ) : null}
              </View>
              <View style={styles.timelineBody}>
                <StatusBadge status={item.status_ke} />
                <Text style={styles.timelineActor}>{item.user.nama}</Text>
                <Text style={styles.timelineDate}>{formatDate(item.waktu)}</Text>
                {item.catatan ? <Text style={styles.description}>{item.catatan}</Text> : null}
              </View>
            </View>
          ))
        )}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Lampiran</Text>
        {detail.lampiran.length === 0 ? (
          <Text style={styles.muted}>Tidak ada lampiran.</Text>
        ) : (
          detail.lampiran.map((attachment) => (
            <View key={attachment.id} style={styles.attachment}>
              <Text style={styles.attachmentName}>{attachment.nama_file}</Text>
              <Text style={styles.muted}>
                {formatSize(attachment.ukuran)} · {attachment.tipe}
              </Text>
            </View>
          ))
        )}
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    padding: 16,
    paddingBottom: 30,
  },
  card: {
    backgroundColor: colors.surface,
    borderColor: '#E4E7EC',
    borderRadius: 12,
    borderWidth: 1,
    marginBottom: 14,
    padding: 16,
  },
  number: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '800',
  },
  title: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
    lineHeight: 27,
    marginTop: 7,
  },
  badgeRow: {
    alignItems: 'center',
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
    marginTop: 12,
  },
  priority: {
    color: colors.muted,
    fontSize: 12,
    textTransform: 'capitalize',
  },
  label: {
    color: colors.muted,
    fontSize: 12,
    fontWeight: '700',
    marginTop: 16,
  },
  value: {
    color: colors.text,
    fontSize: 15,
    marginTop: 4,
    textTransform: 'capitalize',
  },
  description: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 21,
    marginTop: 7,
  },
  sectionTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '800',
    marginBottom: 16,
  },
  muted: {
    color: colors.muted,
    lineHeight: 20,
  },
  timelineRow: {
    flexDirection: 'row',
    minHeight: 88,
  },
  timelineMarker: {
    alignItems: 'center',
    marginRight: 13,
    width: 18,
  },
  timelineDot: {
    backgroundColor: colors.primary,
    borderRadius: 6,
    height: 12,
    marginTop: 4,
    width: 12,
  },
  timelineLine: {
    backgroundColor: '#D0D5DD',
    flex: 1,
    marginTop: 4,
    width: 2,
  },
  timelineBody: {
    flex: 1,
    paddingBottom: 18,
  },
  timelineActor: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '700',
    marginTop: 8,
  },
  timelineDate: {
    color: colors.muted,
    fontSize: 12,
    marginTop: 3,
  },
  attachment: {
    borderTopColor: '#EAECF0',
    borderTopWidth: 1,
    paddingVertical: 11,
  },
  attachmentName: {
    color: colors.text,
    fontWeight: '700',
  },
});
