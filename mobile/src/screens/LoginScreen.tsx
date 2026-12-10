import React, { useRef, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  View,
  type TextInputInstance,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { SafeAreaView } from 'react-native-safe-area-context';
import {
  AmbientBackground,
  LiquidGlass,
  LiquidPressable,
} from '../components/LiquidGlass';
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
  const passwordInputRef = useRef<TextInputInstance>(null);

  const [identity, setIdentity] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [focusedField, setFocusedField] = useState<'identity' | 'password' | null>(null);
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
  const hasIdentityError = Boolean(fieldErrors.username?.[0] || fieldErrors.email?.[0]);
  const hasPasswordError = Boolean(fieldErrors.password?.[0]);

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar barStyle="dark-content" />
      <AmbientBackground />
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <View style={styles.heroContent}>
            <View style={styles.logoWrapper}>
              <Text style={styles.logoText}>P</Text>
            </View>
            <Text style={styles.eyebrow}>Akses terpadu</Text>
            <Text style={styles.heroTitle}>Sistem Permintaan Aplikasi</Text>
            <Text style={styles.heroSubtitle}>
              Pengelolaan dan pengajuan aplikasi perangkat daerah
            </Text>
          </View>

          <LiquidGlass variant="thick" borderRadius={30} style={styles.card}>
            <Text style={styles.cardTitle}>Selamat Datang</Text>
            <Text style={styles.cardSubtitle}>
              Masuk menggunakan akun yang telah diberikan admin.
            </Text>

            {visibleMessage ? (
              <View style={styles.errorBox} accessibilityRole="alert">
                <Text style={styles.errorText}>{visibleMessage}</Text>
                {startupMessage && !message ? (
                  <LiquidPressable
                    onPress={onRetryRestore}
                    accessibilityRole="button"
                    style={styles.retryButton}
                    pressedScale={0.96}
                  >
                    <Text style={styles.retryText}>Coba periksa sesi lagi</Text>
                  </LiquidPressable>
                ) : null}
              </View>
            ) : null}

            <Text style={styles.label}>Username atau Email <Text style={styles.required}>*</Text></Text>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'identity' && styles.inputWrapperFocused,
                hasIdentityError && styles.inputWrapperError,
              ]}
            >
              <TextInput
                accessibilityLabel="Username atau email"
                autoCapitalize="none"
                autoCorrect={false}
                editable={!isLoading}

                keyboardType="email-address"
                onFocus={() => setFocusedField('identity')}
                onBlur={() => setFocusedField(null)}
                onChangeText={(value) => {
                  setIdentity(value);
                  setMessage(null);
                }}
                onSubmitEditing={() => passwordInputRef.current?.focus()}
                placeholder="contoh: nama@instansi.go.id"
                placeholderTextColor={colors.muted}
                returnKeyType="next"
                style={styles.input}
                textAlignVertical="center"
                value={identity}
              />
            </View>
            <Text style={styles.helpText}>Masukkan username atau email akun yang terdaftar.</Text>
            {hasIdentityError ? (
              <Text style={styles.fieldError}>
                {fieldErrors.username?.[0] ?? fieldErrors.email?.[0]}
              </Text>
            ) : null}

            <Text style={styles.label}>Kata Sandi <Text style={styles.required}>*</Text></Text>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'password' && styles.inputWrapperFocused,
                hasPasswordError && styles.inputWrapperError,
              ]}
            >
              <TextInput
                ref={passwordInputRef}
                accessibilityLabel="Kata sandi"
                editable={!isLoading}

                onFocus={() => setFocusedField('password')}
                onBlur={() => setFocusedField(null)}
                onChangeText={(value) => {
                  setPassword(value);
                  setMessage(null);
                }}
                onSubmitEditing={submit}
                placeholder="Masukkan kata sandi"
                placeholderTextColor={colors.muted}
                returnKeyType="done"
                secureTextEntry={!showPassword}
                style={styles.input}
                textAlignVertical="center"
                value={password}
              />
              <LiquidPressable
                accessibilityLabel={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                accessibilityRole="button"
                accessibilityState={{ expanded: showPassword }}
                hitSlop={8}
                onPress={() => setShowPassword((prev) => !prev)}
                pressedScale={0.92}
                style={styles.eyeButton}
              >
                <Text style={styles.eyeText}>{showPassword ? 'Sembunyikan' : 'Lihat'}</Text>
              </LiquidPressable>
            </View>
            <Text style={styles.helpText}>Perhatikan huruf besar dan kecil.</Text>
            {hasPasswordError ? <Text style={styles.fieldError}>{fieldErrors.password?.[0]}</Text> : null}
          </LiquidGlass>
        </ScrollView>

        <View style={styles.bottomActions}>
          <LiquidPressable
            accessibilityRole="button"
            disabled={isLoading}
            onPress={submit}
            pressedScale={0.985}
            style={[styles.primaryButton, styles.primaryButtonBottom, isLoading && styles.disabledButton]}
          >
            {isLoading ? (
              <ActivityIndicator color={colors.surface} />
            ) : (
              <Text style={styles.primaryButtonText}>Masuk ke Sistem</Text>
            )}
          </LiquidPressable>

          <LiquidPressable
            accessibilityRole="button"
            onPress={() => navigation.navigate('Settings')}
            pressedScale={0.96}
            style={styles.settingsButton}
          >
            <View style={styles.settingsButtonContent}>
              <Text style={styles.settingsLabel}>Kendala koneksi? </Text>
              <Text style={styles.settingsLink}>Atur alamat server</Text>
            </View>
          </LiquidPressable>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    backgroundColor: '#F4F6F9',
    flex: 1,
  },
  flex: {
    flex: 1,
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
    paddingBottom: 32,
    paddingTop: 28,
  },
  heroContent: {
    alignItems: 'center',
    marginBottom: 24,
  },
  logoWrapper: {
    alignItems: 'center',
    backgroundColor: 'rgba(109, 94, 252, 0.12)',
    borderColor: 'rgba(109, 94, 252, 0.18)',
    borderRadius: 22,
    borderWidth: 1,
    height: 72,
    justifyContent: 'center',
    marginBottom: 16,
    width: 72,
  },
  logoText: {
    color: colors.primary,
    fontSize: 30,
    fontWeight: '900',
  },
  eyebrow: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginBottom: 6,
    textTransform: 'uppercase',
  },
  heroTitle: {
    color: colors.text,
    fontSize: 24,
    fontWeight: '900',
    letterSpacing: -0.3,
    textAlign: 'center',
  },
  heroSubtitle: {
    color: colors.muted,
    fontSize: 14,
    lineHeight: 20,
    marginTop: 8,
    maxWidth: 300,
    textAlign: 'center',
  },
  card: {
    marginTop: 4,
    padding: 24,
  },
  cardTitle: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '900',
    letterSpacing: -0.2,
  },
  cardSubtitle: {
    color: colors.muted,
    fontSize: 14,
    lineHeight: 20,
    marginBottom: 14,
    marginTop: 5,
  },
  errorBox: {
    backgroundColor: 'rgba(240, 68, 56, 0.09)',
    borderColor: 'rgba(240, 68, 56, 0.18)',
    borderRadius: 14,
    borderWidth: 1,
    marginBottom: 8,
    padding: 12,
  },
  errorText: {
    color: colors.danger,
    fontSize: 13,
    lineHeight: 19,
  },
  retryButton: {
    alignSelf: 'flex-start',
    marginTop: 8,
    paddingVertical: 4,
  },
  retryText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '800',
  },
  label: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 8,
    marginTop: 14,
  },
  required: {
    color: colors.danger,
  },
  inputWrapper: {
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.58)',
    borderColor: 'rgba(15, 23, 42, 0.14)',
    borderRadius: 16,
    borderWidth: 1,
    flexDirection: 'row',
    height: 54,
    minHeight: 54,
    overflow: 'hidden',
    paddingHorizontal: 14,
  },
  inputWrapperFocused: {
    backgroundColor: 'rgba(255, 255, 255, 0.82)',
    borderColor: colors.primary,
  },
  inputWrapperError: {
    borderColor: colors.danger,
  },
  input: {
    color: colors.text,
    flex: 1,
    fontSize: 15,
    paddingBottom: 0,
    paddingTop: 0,
    paddingVertical: 0,
  },
  helpText: {
    color: colors.muted,
    fontSize: 12,
    lineHeight: 17,
    marginTop: 5,
  },
  eyeButton: {
    marginLeft: 8,
    minHeight: 44,
    minWidth: 78,
    paddingHorizontal: 4,
    paddingVertical: 4,
    alignItems: 'center',
    justifyContent: 'center',
  },
  eyeText: {
    color: colors.primary,
    fontSize: 12,
    fontWeight: '800',
  },
  fieldError: {
    color: colors.danger,
    fontSize: 12,
    marginTop: 5,
  },
  bottomActions: {
    backgroundColor: 'rgba(244, 246, 249, 0.94)',
    borderTopColor: 'rgba(15, 23, 42, 0.08)',
    borderTopWidth: 1,
    flexShrink: 0,
    paddingBottom: 8,
    paddingHorizontal: 20,
    paddingTop: 12,
  },
  primaryButton: {
    alignItems: 'center',
    alignSelf: 'stretch',
    backgroundColor: colors.primary,
    borderRadius: 16,
    height: 54,
    justifyContent: 'center',
    marginTop: 24,
    minHeight: 54,
    overflow: 'hidden',
    paddingHorizontal: 16,
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.24,
    shadowRadius: 14,
    width: '100%',
  },
  primaryButtonBottom: {
    marginTop: 0,
  },
  disabledButton: {
    opacity: 0.65,
  },
  primaryButtonText: {
    color: colors.surface,
    fontSize: 16,
    fontWeight: '900',
    letterSpacing: 0.2,
  },
  settingsButton: {
    marginTop: 12,
    paddingVertical: 8,
    width: '100%',
  },
  settingsButtonContent: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
    width: '100%',
  },
  settingsLabel: {
    color: colors.muted,
    fontSize: 14,
  },
  settingsLink: {
    color: colors.primary,
    fontSize: 14,
    fontWeight: '800',
  },
});
