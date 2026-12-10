import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ErrorState } from '../components/ErrorState';
import {
  AmbientBackground,
  LiquidGlass,
  LiquidPressable,
} from '../components/LiquidGlass';
import { PermintaanDetailSkeleton } from '../components/Skeleton';
import { StatusBadge } from '../components/StatusBadge';
import { colors } from '../components/theme';
import type { Lampiran, PermintaanDetail } from '../models/Permintaan';
import { attachmentService } from '../services/attachmentService';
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
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      });
}

function formatSize(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`;
  }
  if (bytes < 1024 * 1024) {
    return `${(bytes / 1024).toFixed(1)} KB`;
  }
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function getPriorityStyle(priority: string | null | undefined) {
  const normalized = (priority ?? '').toLowerCase();
  if (normalized.includes('tinggi') || normalized.includes('high') || normalized.includes('urgent')) {
    return { bg: '#FEF3F2', text: '#B42318', border: '#FECDCA' };
  }
  if (normalized.includes('sedang') || normalized.includes('medium')) {
    return { bg: '#FFFAEB', text: '#B54708', border: '#FEDF89' };
  }
  return { bg: '#F1F5F9', text: '#475569', border: '#E2E8F0' };
}

function getFileExtensionLabel(fileName: string, mimeType: string): string {
  const parts = fileName.split('.');
  if (parts.length > 1) {
    return parts.pop()?.toUpperCase().slice(0, 4) ?? 'FILE';
  }
  const mimePart = mimeType.split('/').pop();
  return mimePart ? mimePart.toUpperCase().slice(0, 4) : 'FILE';
}

export function PermintaanDetailScreen({ route }: Props): React.JSX.Element {
  const { id } = route.params;
  const [detail, setDetail] = useState<PermintaanDetail | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [openingAttachmentId, setOpeningAttachmentId] = useState<number | null>(null);
  const [attachmentError, setAttachmentError] = useState<string | null>(null);

  const loadDetail = useCallback(
    async (refresh = false) => {
      if (refresh) {
        setIsRefreshing(true);
      } else {
        setIsLoading(true);
      }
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
        setIsRefreshing(false);
      }
    },
    [id],
  );

  const openAttachment = async (attachment: Lampiran): Promise<void> => {
    if (openingAttachmentId !== null) return;

    setAttachmentError(null);
    setOpeningAttachmentId(attachment.id);
    try {
      await attachmentService.open(attachment);
    } catch (openError) {
      setAttachmentError(
        openError instanceof Error
          ? openError.message
          : 'Lampiran tidak dapat dibuka. Silakan coba lagi.',
      );
    } finally {
      setOpeningAttachmentId(null);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [loadDetail]);

  if (isLoading && detail === null) {
    return (
      <SafeAreaView style={styles.safeArea}>
        <AmbientBackground />
        <PermintaanDetailSkeleton />
      </SafeAreaView>
    );
  }

  if (error && detail === null) {
    return (
      <SafeAreaView style={styles.safeArea}>
        <AmbientBackground />
        <View style={styles.centerState}>
          <ErrorState message={error} onRetry={() => loadDetail()} />
        </View>
      </SafeAreaView>
    );
  }

  if (detail === null) {
    return (
      <SafeAreaView style={styles.safeArea}>
        <AmbientBackground />
        <View style={styles.centerState}>
          <ErrorState
            message="Detail permintaan tidak tersedia."
            onRetry={() => loadDetail()}
          />
        </View>
      </SafeAreaView>
    );
  }

  const priorityTheme = getPriorityStyle(detail.prioritas);

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar barStyle="dark-content" />
      <AmbientBackground />
      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={
          <RefreshControl
            colors={[colors.primary]}
            onRefresh={() => loadDetail(true)}
            refreshing={isRefreshing}
            tintColor={colors.primary}
          />
        }
        showsVerticalScrollIndicator={false}
      >
        {error ? (
          <View style={styles.errorWrapper}>
            <ErrorState message={error} onRetry={() => loadDetail()} />
          </View>
        ) : null}

        <LiquidGlass variant="regular" borderRadius={24} style={styles.card}>
          <View style={styles.topMetaRow}>
            <View style={styles.numberBadge}>
              <Text style={styles.number}>#{detail.nomor}</Text>
            </View>
            <StatusBadge status={detail.status} />
          </View>

          <Text style={styles.title}>{detail.judul}</Text>

          {detail.prioritas ? (
            <View style={styles.priorityRow}>
              <View
                style={[
                  styles.priorityPill,
                  {
                    backgroundColor: priorityTheme.bg,
                    borderColor: priorityTheme.border,
                  },
                ]}
              >
                <Text style={[styles.priorityText, { color: priorityTheme.text }]}>
                  Prioritas {detail.prioritas}
                </Text>
              </View>
            </View>
          ) : null}

          <View style={styles.divider} />

          {/* Grid Metadata 2 Kolom */}
          <View style={styles.metaGrid}>
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Jenis Permintaan</Text>
              <Text style={styles.metaValue}>
                {detail.jenis.replace(/_/g, ' ')}
              </Text>
            </View>

            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Target Tanggal</Text>
              <Text style={styles.metaValue}>
                {formatDate(detail.target_tanggal)}
              </Text>
            </View>

            <View style={styles.metaItemFull}>
              <Text style={styles.metaLabel}>Perangkat Daerah</Text>
              <Text style={styles.metaValue}>
                {detail.perangkat_daerah ?? 'Tidak tersedia'}
              </Text>
            </View>

            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Pemohon</Text>
              <Text style={styles.metaValue}>
                {detail.pemohon?.nama ?? 'Tidak tersedia'}
              </Text>
            </View>

            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Developer</Text>
              <Text style={styles.metaValue}>
                {detail.developer?.nama ?? 'Belum ditugaskan'}
              </Text>
            </View>
          </View>

          <View style={styles.divider} />

          {/* Deskripsi */}
          <Text style={styles.metaLabel}>Deskripsi Permintaan</Text>
          <View style={styles.descriptionBox}>
            <Text style={styles.description}>{detail.deskripsi}</Text>
          </View>

          {/* Alasan Penolakan (jika ada) */}
          {detail.alasan_penolakan ? (
            <View style={styles.rejectionBox}>
              <Text style={styles.rejectionTitle}>Alasan Penolakan</Text>
              <Text style={styles.rejectionText}>{detail.alasan_penolakan}</Text>
            </View>
          ) : null}
        </LiquidGlass>

        <LiquidGlass variant="regular" borderRadius={24} style={styles.card}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Riwayat Status</Text>
            <View style={styles.countBadge}>
              <Text style={styles.countBadgeText}>
                {detail.riwayat_status.length}
              </Text>
            </View>
          </View>

          {detail.riwayat_status.length === 0 ? (
            <Text style={styles.muted}>Belum ada riwayat status.</Text>
          ) : (
            <View style={styles.timelineContainer}>
              {detail.riwayat_status.map((item, index) => {
                const isFirst = index === 0;
                const isLast = index === detail.riwayat_status.length - 1;

                return (
                  <View key={item.id} style={styles.timelineRow}>
                    <View style={styles.timelineMarker}>
                      <View
                        style={[
                          styles.timelineDotOuter,
                          isFirst && styles.timelineDotOuterActive,
                        ]}
                      >
                        <View
                          style={[
                            styles.timelineDotInner,
                            isFirst && styles.timelineDotInnerActive,
                          ]}
                        />
                      </View>
                      {!isLast ? <View style={styles.timelineLine} /> : null}
                    </View>

                    <View
                      style={[
                        styles.timelineBody,
                        isLast && styles.timelineBodyLast,
                      ]}
                    >
                      <View style={styles.timelineTopRow}>
                        <StatusBadge status={item.status_ke} />
                        <Text style={styles.timelineDate}>
                          {formatDate(item.waktu)}
                        </Text>
                      </View>

                      <Text style={styles.timelineActor}>
                        Oleh {item.user.nama}
                      </Text>

                      {item.catatan ? (
                        <View style={styles.noteBubble}>
                          <Text style={styles.noteText}>{item.catatan}</Text>
                        </View>
                      ) : null}
                    </View>
                  </View>
                );
              })}
            </View>
          )}
        </LiquidGlass>

        <LiquidGlass variant="regular" borderRadius={24} style={styles.card}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Lampiran</Text>
            <View style={styles.countBadge}>
              <Text style={styles.countBadgeText}>{detail.lampiran.length}</Text>
            </View>
          </View>

          {detail.lampiran.length === 0 ? (
            <Text style={styles.muted}>Tidak ada lampiran yang disertakan.</Text>
          ) : (
            <View style={styles.attachmentList}>
              {detail.lampiran.map((attachment) => (
                <LiquidPressable
                  key={attachment.id}
                  accessibilityRole="button"
                  accessibilityLabel={`Buka lampiran ${attachment.nama_file}`}
                  accessibilityState={{
                    busy: openingAttachmentId === attachment.id,
                    disabled: openingAttachmentId !== null,
                  }}
                  disabled={openingAttachmentId !== null}
                  onPress={() => openAttachment(attachment)}
                  pressedScale={0.985}
                  style={styles.attachmentCard}
                >
                  <View style={styles.fileBadge}>
                    <Text style={styles.fileBadgeText}>
                      {getFileExtensionLabel(
                        attachment.nama_file,
                        attachment.tipe,
                      )}
                    </Text>
                  </View>
                  <View style={styles.attachmentInfo}>
                    <Text style={styles.attachmentName} numberOfLines={1}>
                      {attachment.nama_file}
                    </Text>
                    <Text style={styles.attachmentMeta}>
                      {formatSize(attachment.ukuran)} · {attachment.tipe}
                    </Text>
                  </View>
                  <View style={styles.attachmentAction}>
                    {openingAttachmentId === attachment.id ? (
                      <ActivityIndicator color={colors.primary} />
                    ) : (
                      <Text style={styles.attachmentOpenText}>Buka</Text>
                    )}
                  </View>
                </LiquidPressable>
              ))}
              {attachmentError ? (
                <Text style={styles.attachmentError} accessibilityRole="alert">
                  {attachmentError}
                </Text>
              ) : null}
            </View>
          )}
        </LiquidGlass>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    backgroundColor: '#F4F6F9',
    flex: 1,
  },
  centerState: {
    flex: 1,
    justifyContent: 'center',
    padding: 20,
  },
  content: {
    padding: 20,
    paddingBottom: 36,
  },
  errorWrapper: {
    marginBottom: 14,
  },
  card: {
    marginBottom: 16,
    padding: 20,
  },
  topMetaRow: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  numberBadge: {
    backgroundColor: '#F1F5F9',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  number: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
    letterSpacing: 0.3,
  },
  title: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
    lineHeight: 28,
    marginTop: 14,
  },
  priorityRow: {
    flexDirection: 'row',
    marginTop: 10,
  },
  priorityPill: {
    borderRadius: 12,
    borderWidth: 1,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  priorityText: {
    fontSize: 12,
    fontWeight: '700',
    textTransform: 'capitalize',
  },
  divider: {
    backgroundColor: '#F1F5F9',
    height: 1,
    marginVertical: 18,
  },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    rowGap: 16,
  },
  metaItem: {
    paddingRight: 10,
    width: '50%',
  },
  metaItemFull: {
    width: '100%',
  },
  metaLabel: {
    color: colors.muted,
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 0.3,
    textTransform: 'uppercase',
  },
  metaValue: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '600',
    lineHeight: 20,
    marginTop: 4,
    textTransform: 'capitalize',
  },
  descriptionBox: {
    backgroundColor: '#F8FAFC',
    borderColor: '#E2E8F0',
    borderRadius: 12,
    borderWidth: 1,
    marginTop: 8,
    padding: 14,
  },
  description: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 22,
  },
  rejectionBox: {
    backgroundColor: '#FEF3F2',
    borderColor: '#FECDCA',
    borderRadius: 12,
    borderWidth: 1,
    marginTop: 16,
    padding: 14,
  },
  rejectionTitle: {
    color: colors.danger,
    fontSize: 12,
    fontWeight: '800',
    letterSpacing: 0.2,
    textTransform: 'uppercase',
  },
  rejectionText: {
    color: '#912018',
    fontSize: 14,
    lineHeight: 20,
    marginTop: 4,
  },
  sectionHeader: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 18,
  },
  sectionTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '800',
  },
  countBadge: {
    backgroundColor: '#F1F5F9',
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 3,
  },
  countBadgeText: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
  },
  muted: {
    color: colors.muted,
    fontSize: 14,
    lineHeight: 20,
  },
  timelineContainer: {
    paddingTop: 2,
  },
  timelineRow: {
    flexDirection: 'row',
  },
  timelineMarker: {
    alignItems: 'center',
    marginRight: 14,
    width: 20,
  },
  timelineDotOuter: {
    alignItems: 'center',
    backgroundColor: '#E2E8F0',
    borderRadius: 9,
    height: 18,
    justifyContent: 'center',
    marginTop: 3,
    width: 18,
  },
  timelineDotOuterActive: {
    backgroundColor: '#DBEAFE',
  },
  timelineDotInner: {
    backgroundColor: '#94A3B8',
    borderRadius: 4,
    height: 8,
    width: 8,
  },
  timelineDotInnerActive: {
    backgroundColor: colors.primary,
  },
  timelineLine: {
    backgroundColor: '#E2E8F0',
    flex: 1,
    marginVertical: 4,
    width: 2,
  },
  timelineBody: {
    flex: 1,
    paddingBottom: 22,
  },
  timelineBodyLast: {
    paddingBottom: 4,
  },
  timelineTopRow: {
    alignItems: 'center',
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    justifyContent: 'space-between',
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
  },
  noteBubble: {
    backgroundColor: '#F8FAFC',
    borderColor: '#E2E8F0',
    borderRadius: 10,
    borderWidth: 1,
    marginTop: 8,
    padding: 10,
  },
  noteText: {
    color: colors.text,
    fontSize: 13,
    lineHeight: 19,
  },
  attachmentList: {
    gap: 10,
  },
  attachmentCard: {
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    borderColor: '#E2E8F0',
    borderRadius: 12,
    borderWidth: 1,
    flexDirection: 'row',
    padding: 12,
  },
  fileBadge: {
    alignItems: 'center',
    backgroundColor: '#EFF6FF',
    borderColor: '#BFDBFE',
    borderRadius: 10,
    borderWidth: 1,
    height: 42,
    justifyContent: 'center',
    marginRight: 12,
    width: 46,
  },
  fileBadgeText: {
    color: colors.primary,
    fontSize: 11,
    fontWeight: '800',
  },
  attachmentInfo: {
    flex: 1,
  },
  attachmentName: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
  },
  attachmentMeta: {
    color: colors.muted,
    fontSize: 12,
    marginTop: 3,
  },
  attachmentAction: {
    alignItems: 'center',
    justifyContent: 'center',
    marginLeft: 10,
    minHeight: 44,
    minWidth: 44,
  },
  attachmentOpenText: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
  },
  attachmentError: {
    color: colors.danger,
    fontSize: 13,
    lineHeight: 19,
    marginTop: 4,
  },
});