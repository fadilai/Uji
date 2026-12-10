import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { colors } from './theme';

interface EmptyStateProps {
  title?: string;
  message?: string;
}

export function EmptyState({
  title = 'Belum ada permintaan',
  message = 'Permintaan yang sesuai akan muncul di sini.',
}: EmptyStateProps): React.JSX.Element {
  return (
    <View style={styles.container}>
      <Text style={styles.title}>{title}</Text>
      <Text style={styles.message}>{message}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 24,
    paddingVertical: 36,
  },
  title: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    textAlign: 'center',
  },
  message: {
    color: colors.muted,
    lineHeight: 21,
    marginTop: 8,
    textAlign: 'center',
  },
});
