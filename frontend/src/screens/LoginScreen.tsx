import React, { useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { colors } from '../components/theme';
import { ApiError } from '../services/apiClient';
import { useAuth } from '../store/AuthContext';
import type { RootStackParamList } from '../navigation/RootNavigator';

type Props = NativeStackScreenProps<RootStackParamList, 'Login'> & {
  startupMessage: string | null;
  onRetryRestore: () => void;
};

export function LoginScreen({
  navigation,
  startupMessage,
  onRetryRestore,
}: Props): React.JSX.Element {
  const { login } = useAuth();
  const [identity, setIdentity] = useState('');
  const [password, setPassword] = useState('');
  const [message, setMessage] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(false);

  const submit = async () => {
    setMessage(null);
    setFieldErrors({});

    if (!identity.trim() || !password) {
      setMessage('Username atau email dan kata sandi wajib diisi.');
      return;
    }

    setIsLoading(true);
    try {
      await login(identity, password);
    } catch (error) {
      if (error instanceof ApiError) {
        setMessage(error.message);
        setFieldErrors(error.errors ?? {});
      } else {
        setMessage(error instanceof Error ? error.message : 'Login tidak dapat diproses.');
      }
    } finally {
      setIsLoading(false);
    }
  };

  const visibleMessage = message ?? startupMessage;

  return (
    <KeyboardAvoidingView
      style={styles.flex}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
      >
        <View style={styles.card}>
          <Text style={styles.title}>Sistem Permintaan Aplikasi</Text>
          <Text style={styles.subtitle}>Masuk menggunakan akun yang telah diberikan.</Text>

          {visibleMessage ? (
            <View style={styles.errorBox} accessibilityRole="alert">
              <Text style={styles.errorText}>{visibleMessage}</Text>
              {startupMessage && !message ? (
                <Pressable onPress={onRetryRestore} accessibilityRole="button">
                  <Text style={styles.retryText}>Coba periksa sesi lagi</Text>
                </Pressable>
              ) : null}
            </View>
          ) : null}

          <Text style={styles.label}>Username atau email</Text>
          <TextInput
            accessibilityLabel="Username atau email"
            autoCapitalize="none"
            autoCorrect={false}
            editable={!isLoading}
            keyboardType="email-address"
            onChangeText={(value) => {
              setIdentity(value);
              setMessage(null);
            }}
            onSubmitEditing={submit}
            placeholder="Masukkan username atau email"
            returnKeyType="next"
            style={styles.input}
            value={identity}
          />
          {fieldErrors.username?.[0] || fieldErrors.email?.[0] ? (
            <Text style={styles.fieldError}>
              {fieldErrors.username?.[0] ?? fieldErrors.email?.[0]}
            </Text>
          ) : null}

          <Text style={styles.label}>Kata sandi</Text>
          <TextInput
            accessibilityLabel="Kata sandi"
            editable={!isLoading}
            onChangeText={(value) => {
              setPassword(value);
              setMessage(null);
            }}
            onSubmitEditing={submit}
            placeholder="Masukkan kata sandi"
            returnKeyType="done"
            secureTextEntry
            style={styles.input}
            value={password}
          />
          {fieldErrors.password?.[0] ? (
            <Text style={styles.fieldError}>{fieldErrors.password[0]}</Text>
          ) : null}

          <Pressable
            accessibilityRole="button"
            disabled={isLoading}
            onPress={submit}
            style={[styles.primaryButton, isLoading && styles.disabledButton]}
          >
            {isLoading ? (
              <ActivityIndicator color={colors.surface} />
            ) : (
              <Text style={styles.primaryButtonText}>Masuk</Text>
            )}
          </Pressable>

          <Pressable
            accessibilityRole="button"
            onPress={() => navigation.navigate('Settings')}
            style={styles.settingsButton}
          >
            <Text style={styles.settingsText}>Pengaturan alamat server</Text>
          </Pressable>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  flex: {
    flex: 1,
  },
  content: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
  },
  card: {
    backgroundColor: colors.surface,
    borderRadius: 16,
    elevation: 2,
    padding: 22,
  },
  title: {
    color: colors.text,
    fontSize: 24,
    fontWeight: '800',
  },
  subtitle: {
    color: colors.muted,
    lineHeight: 21,
    marginBottom: 22,
    marginTop: 8,
  },
  label: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
    marginBottom: 7,
    marginTop: 14,
  },
  input: {
    backgroundColor: colors.surface,
    borderColor: colors.border,
    borderRadius: 9,
    borderWidth: 1,
    color: colors.text,
    minHeight: 48,
    paddingHorizontal: 13,
  },
  errorBox: {
    backgroundColor: '#FEF3F2',
    borderRadius: 8,
    padding: 12,
  },
  errorText: {
    color: colors.danger,
    lineHeight: 20,
  },
  retryText: {
    color: colors.primary,
    fontWeight: '700',
    marginTop: 8,
  },
  fieldError: {
    color: colors.danger,
    fontSize: 12,
    marginTop: 5,
  },
  primaryButton: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 9,
    justifyContent: 'center',
    marginTop: 24,
    minHeight: 48,
  },
  disabledButton: {
    opacity: 0.65,
  },
  primaryButtonText: {
    color: colors.surface,
    fontSize: 16,
    fontWeight: '700',
  },
  settingsButton: {
    alignSelf: 'center',
    padding: 14,
  },
  settingsText: {
    color: colors.primary,
    fontWeight: '700',
  },
});
