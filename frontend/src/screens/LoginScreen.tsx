import React, { useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  StatusBar,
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

// Dummy assets (bisa diganti dengan require('../assets/...') nantinya)
const DUMMY_BANNER_URL =
  'https://images.unsplash.com/photo-1557683316-973673baf926?auto=format&fit=crop&w=800&q=80';
const DUMMY_LOGO_URL =
  'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=200&q=80';

export function LoginScreen({
  navigation,
  startupMessage,
  onRetryRestore,
}: Props): React.JSX.Element {
  const { login } = useAuth();
  const passwordInputRef = useRef<TextInput>(null);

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
      <StatusBar barStyle="light-content" backgroundColor={colors.primary} />
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {/* Hero / Header Banner */}
          <View style={styles.heroContainer}>
            <Image
              source={{ uri: DUMMY_BANNER_URL }}
              style={styles.heroImage}
              resizeMode="cover"
            />
            <View style={styles.heroOverlay} />
            <View style={styles.heroContent}>
              <View style={styles.logoWrapper}>
                <Image
                  source={{ uri: DUMMY_LOGO_URL }}
                  style={styles.logoImage}
                  resizeMode="cover"
                />
              </View>
              <Text style={styles.heroTitle}>Sistem Permintaan Aplikasi</Text>
              <Text style={styles.heroSubtitle}>
                Portal layanan terpadu pengelolaan dan pengajuan aplikasi
              </Text>
            </View>
          </View>

          {/* Form Card */}
          <View style={styles.formContainer}>
            <View style={styles.card}>
              <Text style={styles.cardTitle}>Selamat Datang</Text>
              <Text style={styles.cardSubtitle}>
                Silakan masuk menggunakan akun yang telah diberikan.
              </Text>

              {visibleMessage ? (
                <View style={styles.errorBox} accessibilityRole="alert">
                  <Text style={styles.errorText}>{visibleMessage}</Text>
                  {startupMessage && !message ? (
                    <Pressable
                      onPress={onRetryRestore}
                      accessibilityRole="button"
                      style={styles.retryButton}
                    >
                      <Text style={styles.retryText}>Coba periksa sesi lagi</Text>
                    </Pressable>
                  ) : null}
                </View>
              ) : null}

              {/* Input Identity */}
              <Text style={styles.label}>Username atau Email</Text>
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
                  value={identity}
                />
              </View>
              {hasIdentityError ? (
                <Text style={styles.fieldError}>
                  {fieldErrors.username?.[0] ?? fieldErrors.email?.[0]}
                </Text>
              ) : null}

              {/* Input Password */}
              <Text style={styles.label}>Kata Sandi</Text>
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
                  value={password}
                />
                <Pressable
                  accessibilityLabel={
                    showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
                  }
                  accessibilityRole="button"
                  hitSlop={8}
                  onPress={() => setShowPassword((prev) => !prev)}
                  style={styles.eyeButton}
                >
                  <Text style={styles.eyeText}>{showPassword ? 'Sembunyikan' : 'Lihat'}</Text>
                </Pressable>
              </View>
              {hasPasswordError ? (
                <Text style={styles.fieldError}>{fieldErrors.password[0]}</Text>
              ) : null}

              {/* Submit Button */}
              <Pressable
                accessibilityRole="button"
                disabled={isLoading}
                onPress={submit}
                style={({ pressed }) => [
                  styles.primaryButton,
                  pressed && styles.primaryButtonPressed,
                  isLoading && styles.disabledButton,
                ]}
              >
                {isLoading ? (
                  <ActivityIndicator color={colors.surface} />
                ) : (
                  <Text style={styles.primaryButtonText}>Masuk ke Sistem</Text>
                )}
              </Pressable>
            </View>

            {/* Footer / Server Settings */}
            <Pressable
              accessibilityRole="button"
              onPress={() => navigation.navigate('Settings')}
              style={styles.settingsButton}
            >
              <Text style={styles.settingsLabel}>Kendala koneksi? </Text>
              <Text style={styles.settingsLink}>Atur alamat server</Text>
            </Pressable>
          </View>
        </ScrollView>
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
  scrollContent: {
    flexGrow: 1,
    paddingBottom: 24,
  },
  heroContainer: {
    backgroundColor: colors.primary,
    height: 250,
    justifyContent: 'center',
    overflow: 'hidden',
    paddingHorizontal: 24,
    paddingBottom: 28,
  },
  heroImage: {
    ...StyleSheet.absoluteFillObject,
    height: '100%',
    width: '100%',
  },
  heroOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: 'rgba(15, 23, 42, 0.58)',
  },
  heroContent: {
    alignItems: 'center',
    zIndex: 1,
  },
  logoWrapper: {
    backgroundColor: colors.surface,
    borderRadius: 18,
    elevation: 4,
    height: 64,
    marginBottom: 14,
    overflow: 'hidden',
    padding: 4,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 8,
    width: 64,
  },
  logoImage: {
    borderRadius: 14,
    height: '100%',
    width: '100%',
  },
  heroTitle: {
    color: '#FFFFFF',
    fontSize: 22,
    fontWeight: '800',
    letterSpacing: 0.2,
    textAlign: 'center',
  },
  heroSubtitle: {
    color: 'rgba(255, 255, 255, 0.85)',
    fontSize: 13,
    lineHeight: 19,
    marginTop: 6,
    maxWidth: 280,
    textAlign: 'center',
  },
  formContainer: {
    flex: 1,
    marginTop: -32,
    paddingHorizontal: 20,
  },
  card: {
    backgroundColor: colors.surface,
    borderRadius: 24,
    elevation: 6,
    padding: 24,
    shadowColor: '#0F172A',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.08,
    shadowRadius: 20,
  },
  cardTitle: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
  },
  cardSubtitle: {
    color: colors.muted,
    fontSize: 14,
    lineHeight: 20,
    marginBottom: 16,
    marginTop: 4,
  },
  errorBox: {
    backgroundColor: '#FEF3F2',
    borderColor: '#FECDCA',
    borderRadius: 12,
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
  },
  retryText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '700',
  },
  label: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '700',
    marginBottom: 8,
    marginTop: 14,
  },
  inputWrapper: {
    alignItems: 'center',
    backgroundColor: '#F8FAFC',
    borderColor: colors.border,
    borderRadius: 12,
    borderWidth: 1.5,
    flexDirection: 'row',
    minHeight: 52,
    paddingHorizontal: 14,
  },
  inputWrapperFocused: {
    backgroundColor: colors.surface,
    borderColor: colors.primary,
  },
  inputWrapperError: {
    borderColor: colors.danger,
  },
  input: {
    color: colors.text,
    flex: 1,
    fontSize: 15,
    paddingVertical: 12,
  },
  eyeButton: {
    marginLeft: 8,
    paddingVertical: 4,
  },
  eyeText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '700',
  },
  fieldError: {
    color: colors.danger,
    fontSize: 12,
    marginTop: 5,
  },
  primaryButton: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 14,
    elevation: 3,
    justifyContent: 'center',
    marginTop: 26,
    minHeight: 52,
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.25,
    shadowRadius: 8,
  },
  primaryButtonPressed: {
    opacity: 0.9,
    transform: [{ scale: 0.99 }],
  },
  disabledButton: {
    opacity: 0.65,
  },
  primaryButtonText: {
    color: colors.surface,
    fontSize: 16,
    fontWeight: '700',
    letterSpacing: 0.3,
  },
  settingsButton: {
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
    marginTop: 20,
    paddingVertical: 12,
  },
  settingsLabel: {
    color: colors.muted,
    fontSize: 14,
  },
  settingsLink: {
    color: colors.primary,
    fontSize: 14,
    fontWeight: '700',
  },
});