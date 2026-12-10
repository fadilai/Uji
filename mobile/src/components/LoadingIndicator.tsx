import React from 'react';
import { ActivityIndicator, StyleSheet, Text } from 'react-native';
import { LiquidGlass } from './LiquidGlass';
import { colors } from './theme';

interface LoadingIndicatorProps {
  message?: string;
}

export function LoadingIndicator({
  message = 'Memuat data...',
}: LoadingIndicatorProps): React.JSX.Element {
  return (
    <LiquidGlass
      accessibilityRole="progressbar"
      borderRadius={22}
      variant="thin"
      style={styles.container}
      contentStyle={styles.content}
    >
      <ActivityIndicator size="large" color={colors.primary} />
      <Text style={styles.message}>{message}</Text>
    </LiquidGlass>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    margin: 16,
    minHeight: 180,
    padding: 24,
    width: 'auto',
  },
  content: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  message: {
    color: colors.muted,
    marginTop: 12,
    textAlign: 'center',
  },
});
