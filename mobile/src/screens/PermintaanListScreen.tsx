import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Pressable,
  RefreshControl,
  SafeAreaView,
  StatusBar,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingIndicator } from '../components/LoadingIndicator';
import { StatusBadge } from '../components/StatusBadge';
import { colors } from '../components/theme';
import type { Permintaan } from '../models/Permintaan';
import type { StatusPermintaan } from '../models/RiwayatStatus';
import { permintaanService } from '../services/permintaanService';
import type { RootStackParamList } from '../navigation/RootNavigator';

type Props = NativeStackScreenProps<RootStackParamList, 'PermintaanList'>;
type LoadMode = 'initial' | 'refresh' | 'more';

const PAGE_SIZE = 10;
const FILTERS: Array<{ value: StatusPermintaan | null; label: string }> = [
  { value: null, label: 'Semua' },
  { value: 'diajukan', label: 'Diajukan' },
  { value: 'diverifikasi', label: 'Diverifikasi' },
  { value: 'ditolak', label: 'Ditolak' },
  { value: 'disetujui', label: 'Disetujui' },
  { value: 'dikerjakan', label: 'Dikerjakan' },
  { value: 'selesai', label: 'Selesai' },
];

function formatDate(value: string | null): string {
  if (!value) {
    return 'Belum ditentukan';
  }

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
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

export function PermintaanListScreen({ navigation }: Props): React.JSX.Element {
  const [items, setItems] = useState<Permintaan[]>([]);
  const [selectedStatus, setSelectedStatus] = useState<StatusPermintaan | null>(null);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isLoadingMore, setIsLoadingMore] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const requestId = useRef(0);
  const loadingMoreLock = useRef(false);
  const failedRequest = useRef<{ page: number; mode: LoadMode } | null>(null);

  const loadPage = useCallback(async (requestedPage: number, mode: LoadMode) => {
    if (mode === 'more' && loadingMoreLock.current) {
      return;
    }

    if (mode === 'more') {
      loadingMoreLock.current = true;
    }

    const currentRequestId = ++requestId.current;

    if (mode === 'initial') {
      setIsLoading(true);
      setError(null);
      setItems([]);
      setTotal(0);
      setPage(1);
    } else if (mode === 'refresh') {
      setIsRefreshing(true);
      setError(null);
    } else {
      setIsLoadingMore(true);
    }

    try {
      const response = await permintaanService.list(requestedPage, PAGE_SIZE, selectedStatus);
      if (requestId.current !== currentRequestId) {
        return;
      }

      setItems((current) =>
        mode === 'more'
          ? [
              ...current,
              ...response.data.filter((item) => !current.some((entry) => entry.id === item.id)),
            ]
          : response.data,
      );
      setPage(response.meta.page);
      setTotal(response.meta.total);
      setError(null);
      failedRequest.current = null;
    } catch (loadError) {
      if (requestId.current === currentRequestId) {
        failedRequest.current = { page: requestedPage, mode };
        setError(
          loadError instanceof Error
            ? loadError.message
            : 'Permintaan tidak dapat dimuat. Periksa jaringan dan alamat server.',
        );
      }
    } finally {
      if (mode === 'more') {
        loadingMoreLock.current = false;
      }

      if (requestId.current === currentRequestId) {
        setIsLoading(false);
        setIsRefreshing(false);
        setIsLoadingMore(false);
      }
    }
  }, [selectedStatus]);

  useEffect(() => {
    loadPage(1, 'initial');
  }, [loadPage]);

  const loadMore = () => {
    if (!isLoading && !isLoadingMore && items.length < total) {
      loadPage(page + 1, 'more');
    }
  };

  const retry = () => {
    const failed = failedRequest.current;
    const retryMode =
      failed?.mode === 'more' ? 'more' : items.length === 0 ? 'initial' : 'refresh';
    loadPage(failed?.page ?? 1, retryMode);
  };

  const renderItem = ({ item }: { item: Permintaan }) => {
    const priorityTheme = getPriorityStyle(item.prioritas);

    return (
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={`Buka ${item.nomor}, ${item.judul}`}
        onPress={() => navigation.navigate('PermintaanDetail', { id: item.id })}
        style={({ pressed }) => [styles.card, pressed && styles.cardPressed]}
      >
        {/* Top Row: Nomor Tiket + Status Badge */}
        <View style={styles.cardTop}>
          <View style={styles.numberBadge}>
            <Text style={styles.number}>#{item.nomor}</Text>
          </View>
          <StatusBadge status={item.status} />
        </View>

        {/* Main Content: Judul & Perangkat Daerah */}
        <Text style={styles.title} numberOfLines={2}>
          {item.judul}
        </Text>
        <Text style={styles.department} numberOfLines={1}>
          {item.perangkat_daerah ?? 'Perangkat daerah tidak tersedia'}
        </Text>

        {/* Divider */}
        <View style={styles.cardDivider} />

        {/* Footer Meta: Target Tanggal & Prioritas */}
        <View style={styles.cardFooter}>
          <View style={styles.metaGroup}>
            <Text style={styles.metaLabel}>Target Selesai</Text>
            <Text style={styles.metaValue}>{formatDate(item.target_tanggal)}</Text>
          </View>

          {item.prioritas ? (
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
                {item.prioritas}
              </Text>
            </View>
          ) : null}
        </View>
      </Pressable>
    );
  };

  const headerSection = (
    <View style={styles.headerContainer}>
      <View style={styles.headerTitleRow}>
        <View style={styles.headerTextBlock}>
          <Text style={styles.heading}>Daftar Permintaan</Text>
          <Text style={styles.subheading}>Pantau progres dan detail pengajuan aplikasi</Text>
        </View>
        {!isLoading ? (
          <View style={styles.totalBadge}>
            <Text style={styles.totalBadgeText}>{total} Data</Text>
          </View>
        ) : null}
      </View>

      <FlatList
        contentContainerStyle={styles.filterListContent}
        data={FILTERS}
        horizontal
        keyExtractor={(item) => item.value ?? 'semua'}
        renderItem={({ item }) => {
          const active = selectedStatus === item.value;
          return (
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ selected: active }}
              onPress={() => setSelectedStatus(item.value)}
              style={({ pressed }) => [
                styles.filterChip,
                active && styles.activeFilterChip,
                pressed && styles.filterChipPressed,
              ]}
            >
              <Text style={[styles.filterText, active && styles.activeFilterText]}>
                {item.label}
              </Text>
            </Pressable>
          );
        }}
        showsHorizontalScrollIndicator={false}
        style={styles.filterList}
      />

      {error && items.length > 0 ? (
        <View style={styles.inlineErrorWrapper}>
          <ErrorState message={error} onRetry={retry} />
        </View>
      ) : null}
    </View>
  );

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar barStyle="dark-content" backgroundColor="#F4F6F9" />
      {headerSection}

      {isLoading && items.length === 0 ? (
        <View style={styles.centerState}>
          <LoadingIndicator message="Memuat permintaan..." />
        </View>
      ) : error && items.length === 0 ? (
        <View style={styles.centerState}>
          <ErrorState message={error} onRetry={retry} />
        </View>
      ) : (
        <FlatList
          contentContainerStyle={styles.listContent}
          data={items}
          keyExtractor={(item) => String(item.id)}
          ListEmptyComponent={
            <View style={styles.emptyWrapper}>
              <EmptyState message="Belum ada permintaan untuk status ini." />
            </View>
          }
          ListFooterComponent={
            <View style={styles.footer}>
              {isLoadingMore ? (
                <ActivityIndicator color={colors.primary} />
              ) : items.length < total ? (
                <Pressable
                  accessibilityRole="button"
                  onPress={loadMore}
                  style={({ pressed }) => [
                    styles.moreButton,
                    pressed && styles.moreButtonPressed,
                  ]}
                >
                  <Text style={styles.moreButtonText}>Muat lebih banyak</Text>
                </Pressable>
              ) : items.length > 0 ? (
                <Text style={styles.endText}>Semua permintaan telah ditampilkan</Text>
              ) : null}
            </View>
          }
          onEndReached={loadMore}
          onEndReachedThreshold={0.35}
          refreshControl={
            <RefreshControl
              colors={[colors.primary]}
              onRefresh={() => loadPage(1, 'refresh')}
              refreshing={isRefreshing}
              tintColor={colors.primary}
            />
          }
          renderItem={renderItem}
          showsVerticalScrollIndicator={false}
          style={styles.screen}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    backgroundColor: '#F4F6F9',
    flex: 1,
  },
  screen: {
    flex: 1,
  },
  headerContainer: {
    backgroundColor: '#F4F6F9',
    borderBottomColor: '#E2E8F0',
    borderBottomWidth: 1,
    paddingTop: 12,
  },
  headerTitleRow: {
    alignItems: 'flex-start',
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
  },
  headerTextBlock: {
    flex: 1,
    paddingRight: 12,
  },
  heading: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    letterSpacing: 0.1,
  },
  subheading: {
    color: colors.muted,
    fontSize: 13,
    marginTop: 4,
  },
  totalBadge: {
    backgroundColor: colors.surface,
    borderColor: '#E2E8F0',
    borderRadius: 20,
    borderWidth: 1,
    marginTop: 2,
    paddingHorizontal: 12,
    paddingVertical: 5,
  },
  totalBadgeText: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '700',
  },
  filterList: {
    marginTop: 14,
  },
  filterListContent: {
    paddingBottom: 14,
    paddingHorizontal: 20,
  },
  filterChip: {
    backgroundColor: colors.surface,
    borderColor: '#E2E8F0',
    borderRadius: 20,
    borderWidth: 1,
    marginRight: 8,
    paddingHorizontal: 15,
    paddingVertical: 8,
  },
  activeFilterChip: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
    elevation: 2,
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.2,
    shadowRadius: 4,
  },
  filterChipPressed: {
    opacity: 0.85,
  },
  filterText: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '600',
  },
  activeFilterText: {
    color: colors.surface,
    fontWeight: '700',
  },
  inlineErrorWrapper: {
    paddingBottom: 12,
    paddingHorizontal: 20,
  },
  centerState: {
    flex: 1,
    justifyContent: 'center',
    paddingHorizontal: 20,
  },
  emptyWrapper: {
    paddingTop: 32,
  },
  listContent: {
    paddingBottom: 32,
    paddingHorizontal: 20,
    paddingTop: 16,
  },
  card: {
    backgroundColor: colors.surface,
    borderColor: '#EEF2F6',
    borderRadius: 18,
    borderWidth: 1,
    elevation: 3,
    marginBottom: 14,
    padding: 18,
    shadowColor: '#0F172A',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.05,
    shadowRadius: 12,
  },
  cardPressed: {
    opacity: 0.94,
    transform: [{ scale: 0.99 }],
  },
  cardTop: {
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
    fontSize: 16,
    fontWeight: '700',
    lineHeight: 22,
    marginTop: 12,
  },
  department: {
    color: colors.muted,
    fontSize: 13,
    marginTop: 5,
  },
  cardDivider: {
    backgroundColor: '#F1F5F9',
    height: 1,
    marginVertical: 14,
  },
  cardFooter: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  metaGroup: {
    flex: 1,
  },
  metaLabel: {
    color: colors.muted,
    fontSize: 11,
    fontWeight: '600',
    letterSpacing: 0.2,
    textTransform: 'uppercase',
  },
  metaValue: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '600',
    marginTop: 2,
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
  footer: {
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 52,
    paddingTop: 8,
  },
  moreButton: {
    backgroundColor: colors.surface,
    borderColor: colors.primary,
    borderRadius: 12,
    borderWidth: 1.5,
    paddingHorizontal: 20,
    paddingVertical: 11,
  },
  moreButtonPressed: {
    opacity: 0.85,
  },
  moreButtonText: {
    color: colors.primary,
    fontSize: 14,
    fontWeight: '700',
  },
  endText: {
    color: colors.muted,
    fontSize: 12,
  },
});