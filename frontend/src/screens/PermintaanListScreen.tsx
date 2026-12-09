import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Pressable,
  RefreshControl,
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
    : date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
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

      setItems((current) => (
        mode === 'more'
          ? [...current, ...response.data.filter((item) => !current.some((entry) => entry.id === item.id))]
          : response.data
      ));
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
    const retryMode = failed?.mode === 'more'
      ? 'more'
      : items.length === 0
        ? 'initial'
        : 'refresh';
    loadPage(failed?.page ?? 1, retryMode);
  };

  const renderItem = ({ item }: { item: Permintaan }) => (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`Buka ${item.nomor}, ${item.judul}`}
      onPress={() => navigation.navigate('PermintaanDetail', { id: item.id })}
      style={styles.card}
    >
      <View style={styles.cardTop}>
        <Text style={styles.number}>{item.nomor}</Text>
        <StatusBadge status={item.status} />
      </View>
      <Text style={styles.title}>{item.judul}</Text>
      <Text style={styles.department}>{item.perangkat_daerah ?? 'Perangkat daerah tidak tersedia'}</Text>
      <Text style={styles.date}>Target: {formatDate(item.target_tanggal)}</Text>
      {item.prioritas ? (
        <Text style={styles.priority}>Prioritas: {item.prioritas}</Text>
      ) : null}
    </Pressable>
  );

  const listHeader = (
    <View>
      <Text style={styles.heading}>Daftar Permintaan</Text>
      <Text style={styles.subheading}>Pilih status untuk menyaring daftar.</Text>
      <FlatList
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
              style={[styles.filterChip, active && styles.activeFilterChip]}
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
        <ErrorState message={error} onRetry={retry} />
      ) : null}
    </View>
  );

  if (isLoading && items.length === 0) {
    return <LoadingIndicator message="Memuat permintaan..." />;
  }

  if (error && items.length === 0) {
    return (
      <View style={styles.screen}>
        {listHeader}
        <ErrorState message={error} onRetry={retry} />
      </View>
    );
  }

  return (
    <FlatList
      contentContainerStyle={styles.listContent}
      data={items}
      keyExtractor={(item) => String(item.id)}
      ListEmptyComponent={<EmptyState message="Belum ada permintaan untuk status ini." />}
      ListFooterComponent={(
        <View style={styles.footer}>
          {isLoadingMore ? (
            <ActivityIndicator color={colors.primary} />
          ) : items.length < total ? (
            <Pressable accessibilityRole="button" onPress={loadMore} style={styles.moreButton}>
              <Text style={styles.moreButtonText}>Muat lagi</Text>
            </Pressable>
          ) : items.length > 0 ? (
            <Text style={styles.endText}>Semua permintaan sudah ditampilkan.</Text>
          ) : null}
        </View>
      )}
      ListHeaderComponent={listHeader}
      onEndReached={loadMore}
      onEndReachedThreshold={0.35}
      refreshControl={(
        <RefreshControl
          colors={[colors.primary]}
          onRefresh={() => loadPage(1, 'refresh')}
          refreshing={isRefreshing}
          tintColor={colors.primary}
        />
      )}
      renderItem={renderItem}
      style={styles.screen}
    />
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
  },
  listContent: {
    padding: 16,
    paddingBottom: 28,
  },
  heading: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    marginTop: 8,
  },
  subheading: {
    color: colors.muted,
    marginTop: 5,
  },
  filterList: {
    marginBottom: 14,
    marginTop: 14,
  },
  filterChip: {
    backgroundColor: colors.surface,
    borderColor: colors.border,
    borderRadius: 24,
    borderWidth: 1,
    marginRight: 8,
    paddingHorizontal: 14,
    paddingVertical: 9,
  },
  activeFilterChip: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
  },
  filterText: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '600',
  },
  activeFilterText: {
    color: colors.surface,
  },
  card: {
    backgroundColor: colors.surface,
    borderColor: '#E4E7EC',
    borderRadius: 12,
    borderWidth: 1,
    marginBottom: 12,
    padding: 15,
  },
  cardTop: {
    alignItems: 'center',
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    justifyContent: 'space-between',
  },
  number: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
  },
  title: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
    lineHeight: 22,
    marginTop: 10,
  },
  department: {
    color: colors.muted,
    marginTop: 6,
  },
  date: {
    color: colors.muted,
    fontSize: 12,
    marginTop: 10,
  },
  priority: {
    color: colors.text,
    fontSize: 12,
    marginTop: 6,
    textTransform: 'capitalize',
  },
  footer: {
    alignItems: 'center',
    minHeight: 48,
    justifyContent: 'center',
    paddingTop: 8,
  },
  moreButton: {
    borderColor: colors.primary,
    borderRadius: 8,
    borderWidth: 1,
    paddingHorizontal: 18,
    paddingVertical: 10,
  },
  moreButtonText: {
    color: colors.primary,
    fontWeight: '700',
  },
  endText: {
    color: colors.muted,
    fontSize: 12,
  },
});
