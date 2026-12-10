import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { LiquidGlass, LiquidPressable } from './LiquidGlass';
import { colors } from './theme';

interface ErrorStateProps {
  message: string;
  onRetry: () => void;
}

export function ErrorState({ message, onRetry }: ErrorStateProps): React.JSX.Element {
  return (
    <LiquidGlass variant="thick" borderRadius={22} style={styles.container} contentStyle={styles.content}>
      <View style={styles.icon}>
        <Text style={styles.iconText}>!</Text>
      </View>
      <Text style={styles.title}>Tidak dapat memuat data</Text>
      <Text style={styles.message}>{message}</Text>
      <LiquidPressable
        accessibilityRole="button"
        onPress={onRetry}
        pressedScale={0.96}
        style={styles.button}
      >
        <Text style={styles.buttonText}>Coba lagi</Text>
      </LiquidPressable>
    </LiquidGlass>
  );
}

const styles = StyleSheet.create({
  container: {
    marginVertical: 8,
    paddingHorizontal: 24,
    paddingVertical: 32,
    width: '100%',
  },
  content: {
    alignItems: 'center',
  },
  icon: {
    alignItems: 'center',
    backgroundColor: 'rgba(240, 68, 56, 0.10)',
    borderColor: 'rgba(240, 68, 56, 0.18)',
    borderRadius: 18,
    borderWidth: 1,
    height: 42,
    justifyContent: 'center',
    marginBottom: 12,
    width: 42,
  },
  iconText: {
    color: colors.danger,
    fontSize: 22,
    fontWeight: '900',
  },
  title: {
    color: colors.danger,
    fontSize: 17,
    fontWeight: '800',
    textAlign: 'center',
  },
  message: {
    color: colors.text,
    lineHeight: 21,
    marginTop: 8,
    textAlign: 'center',
  },
  button: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 14,
    marginTop: 18,
    minHeight: 44,
    paddingHorizontal: 20,
    paddingVertical: 11,
  },
  buttonText: {
    color: colors.surface,
    fontWeight: '800',
  },
});
