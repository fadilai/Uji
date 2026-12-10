import React from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
import { colors } from './theme';

interface LoadingIndicatorProps {
  message?: string;
}

export function LoadingIndicator({
  message = 'Memuat data...',
}: LoadingIndicatorProps): React.JSX.Element {
  return (
    <View style={styles.container} accessibilityRole="progressbar">
      <ActivityIndicator size="large" color={colors.primary} />
      <Text style={styles.message}>{message}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    minHeight: 180,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  message: {
    color: colors.muted,
    marginTop: 12,
    textAlign: 'center',
  },
});
