import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { LiquidGlass } from './LiquidGlass';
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
    <LiquidGlass variant="thin" borderRadius={22} style={styles.container} contentStyle={styles.content}>
      <View style={styles.icon}>
        <Text style={styles.iconText}>i</Text>
      </View>
      <Text style={styles.title}>{title}</Text>
      <Text style={styles.message}>{message}</Text>
    </LiquidGlass>
  );
}

const styles = StyleSheet.create({
  container: {
    marginHorizontal: 4,
    marginVertical: 8,
    paddingHorizontal: 24,
    paddingVertical: 36,
    width: '100%',
  },
  content: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  icon: {
    alignItems: 'center',
    backgroundColor: 'rgba(109, 94, 252, 0.10)',
    borderColor: 'rgba(109, 94, 252, 0.16)',
    borderRadius: 18,
    borderWidth: 1,
    height: 42,
    justifyContent: 'center',
    marginBottom: 12,
    width: 42,
  },
  iconText: {
    color: colors.primary,
    fontSize: 22,
    fontWeight: '700',
  },
  title: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '800',
    textAlign: 'center',
  },
  message: {
    color: colors.muted,
    lineHeight: 21,
    marginTop: 8,
    textAlign: 'center',
  },
});
