import React, { useEffect, useRef } from 'react';
import {
  Animated,
  Easing,
  StyleSheet,
  View,
  useColorScheme,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { LiquidGlass, useReduceMotion } from './LiquidGlass';

interface SkeletonProps {
  width?: ViewStyle['width'];
  height?: number;
  borderRadius?: number;
  style?: StyleProp<ViewStyle>;
}

export function Skeleton({
  width = '100%',
  height = 16,
  borderRadius = 8,
  style,
}: SkeletonProps): React.JSX.Element {
  const reduceMotion = useReduceMotion();
  const dark = useColorScheme() === 'dark';
  const opacity = useRef(new Animated.Value(0.48)).current;

  useEffect(() => {
    if (reduceMotion) {
      opacity.setValue(0.62);
      return;
    }

    const animation = Animated.loop(
      Animated.sequence([
        Animated.timing(opacity, {
          toValue: 0.9,
          duration: 650,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
        Animated.timing(opacity, {
          toValue: 0.48,
          duration: 650,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
      ]),
    );

    animation.start();
    return () => animation.stop();
  }, [opacity, reduceMotion]);

  return (
    <Animated.View
      pointerEvents="none"
      style={[
        styles.skeleton,
        dark ? styles.skeletonDark : styles.skeletonLight,
        {
          borderRadius,
          height,
          opacity,
          width,
        },
        style,
      ]}
    />
  );
}

export function PermintaanListSkeleton({ count = 4 }: { count?: number }): React.JSX.Element {
  return (
    <View style={styles.list}>
      {Array.from({ length: count }, (_, index) => (
        <View key={index} style={styles.card}>
          <View style={styles.row}>
            <Skeleton width={104} height={22} borderRadius={999} />
            <Skeleton width={82} height={24} borderRadius={999} />
          </View>
          <Skeleton width="82%" height={20} style={styles.marginTop12} />
          <Skeleton width="56%" height={14} style={styles.marginTop8} />
          <View style={styles.divider} />
          <View style={styles.row}>
            <View style={styles.flex}>
              <Skeleton width="45%" height={11} />
              <Skeleton width="65%" height={15} style={styles.marginTop6} />
            </View>
            <Skeleton width={72} height={26} borderRadius={12} />
          </View>
        </View>
      ))}
    </View>
  );
}

export function PermintaanDetailSkeleton(): React.JSX.Element {
  return (
    <View style={styles.detail}>
      <LiquidGlass variant="regular" borderRadius={24} style={styles.detailCard}>
        <View style={styles.row}>
          <Skeleton width={110} height={24} borderRadius={999} />
          <Skeleton width={86} height={24} borderRadius={999} />
        </View>
        <Skeleton width="86%" height={24} style={styles.marginTop16} />
        <Skeleton width="58%" height={24} style={styles.marginTop8} />
        <View style={styles.divider} />
        <View style={styles.metaGrid}>
          <Skeleton height={48} style={styles.metaItem} />
          <Skeleton height={48} style={styles.metaItem} />
          <Skeleton height={48} style={styles.metaItem} />
          <Skeleton height={48} style={styles.metaItem} />
        </View>
        <View style={styles.divider} />
        <Skeleton width="38%" height={12} />
        <Skeleton height={72} borderRadius={12} style={styles.marginTop10} />
      </LiquidGlass>

      <LiquidGlass variant="regular" borderRadius={24} style={styles.detailCard}>
        <View style={styles.row}>
          <Skeleton width="42%" height={20} />
          <Skeleton width={32} height={32} borderRadius={12} />
        </View>
        <View style={styles.timeline}>
          {[0, 1, 2].map((item) => (
            <View key={item} style={styles.timelineRow}>
              <Skeleton width={18} height={18} borderRadius={999} />
              <View style={styles.flex}>
                <Skeleton width="55%" height={18} borderRadius={999} />
                <Skeleton width="75%" height={14} style={styles.marginTop8} />
                <Skeleton width="45%" height={14} style={styles.marginTop8} />
              </View>
            </View>
          ))}
        </View>
      </LiquidGlass>

      <LiquidGlass variant="regular" borderRadius={24} style={styles.detailCard}>
        <View style={styles.row}>
          <Skeleton width="32%" height={20} />
          <Skeleton width={32} height={32} borderRadius={12} />
        </View>
        <Skeleton height={64} borderRadius={12} style={styles.marginTop14} />
        <Skeleton height={64} borderRadius={12} style={styles.marginTop10} />
      </LiquidGlass>
    </View>
  );
}

const styles = StyleSheet.create({
  skeleton: {},
  skeletonDark: {
    backgroundColor: 'rgba(255, 255, 255, 0.11)',
  },
  skeletonLight: {
    backgroundColor: 'rgba(15, 23, 42, 0.09)',
  },
  list: {
    gap: 14,
    paddingBottom: 32,
    paddingHorizontal: 20,
    paddingTop: 16,
  },
  card: {
    backgroundColor: 'rgba(255, 255, 255, 0.45)',
    borderColor: 'rgba(15, 23, 42, 0.08)',
    borderRadius: 24,
    borderWidth: 1,
    marginBottom: 0,
    padding: 18,
  },
  row: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'space-between',
    gap: 10,
  },
  flex: {
    flex: 1,
  },
  divider: {
    backgroundColor: 'rgba(15, 23, 42, 0.07)',
    height: 1,
    marginVertical: 14,
  },
  marginTop6: {
    marginTop: 6,
  },
  marginTop8: {
    marginTop: 8,
  },
  marginTop10: {
    marginTop: 10,
  },
  marginTop12: {
    marginTop: 12,
  },
  marginTop14: {
    marginTop: 14,
  },
  marginTop16: {
    marginTop: 16,
  },
  detail: {
    gap: 16,
    padding: 20,
    paddingBottom: 36,
  },
  detailCard: {
    marginBottom: 0,
    padding: 20,
  },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 14,
    rowGap: 14,
  },
  metaItem: {
    width: '45%',
  },
  timeline: {
    gap: 18,
    marginTop: 18,
  },
  timelineRow: {
    flexDirection: 'row',
    gap: 14,
  },
});
