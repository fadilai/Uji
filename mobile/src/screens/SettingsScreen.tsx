import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { getBaseUrl, normalizeBaseUrl } from '../config/baseUrl';
import {
  AmbientBackground,
  LiquidGlass,
  LiquidPressable,
} from '../components/LiquidGlass';
import { Skeleton } from '../components/Skeleton';
import { colors } from '../components/theme';
import { useAuth } from '../store/AuthContext';

export function SettingsScreen(): React.JSX.Element {
  const { updateBaseUrl } = useAuth();
  const [baseUrl, setBaseUrl] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isFocused, setIsFocused] = useState(false);

  useEffect(() => {
    let active = true;

    getBaseUrl()
      .then((url) => {
        if (active) {
          setBaseUrl(url);
        }
      })
      .catch(() => {
        if (active) {
          setError('Alamat server tersimpan tidak dapat dibaca.');
        }
      })
      .finally(() => {
        if (active) {
          setIsLoading(false);
        }
      });

    return () => {
      active = false;
    };
  }, []);

  const save = async () => {
    setError(null);
    let normalizedUrl: string;

    try {
      normalizedUrl = normalizeBaseUrl(baseUrl);
    } catch (validationError) {
      setError(
        validationError instanceof Error
          ? validationError.message
          : 'Alamat server tidak valid.',
      );
      return;
    }

    setIsSaving(true);
    try {
      const warning = await updateBaseUrl(normalizedUrl);
      setBaseUrl(normalizedUrl);
      Alert.alert(
        'Pengaturan disimpan',
        warning
          ? `${warning}\nSilakan masuk kembali menggunakan server baru.`
          : 'Alamat server berhasil disimpan.',
      );
    } catch (saveError) {
      setError(
        saveError instanceof Error
          ? saveError.message
          : 'Alamat server tidak dapat disimpan.',
      );
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <SafeAreaView style={styles.safeArea} edges={['left', 'right', 'bottom']}>
      <AmbientBackground />
      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <LiquidGlass variant="thick" borderRadius={28} style={styles.card}>
          <View style={styles.icon}>
            <Text style={styles.iconText}>S</Text>
          </View>
          <Text style={styles.title}>Alamat Server API</Text>
          <Text style={styles.description}>
            Alamat ini disimpan di perangkat dan dapat diubah tanpa memasang ulang aplikasi.
          </Text>

          {isLoading ? (
            <View style={styles.skeletonFields}>
              <Skeleton width="30%" height={14} />
              <Skeleton height={52} borderRadius={16} />
              <Skeleton width="88%" height={12} />
              <Skeleton height={54} borderRadius={16} />
            </View>
          ) : (
            <>
              <Text style={styles.label}>BASE_URL <Text style={styles.required}>*</Text></Text>
              <View style={[styles.inputWrapper, isFocused && styles.inputWrapperFocused, error && styles.inputWrapperError]}>
                <TextInput
                  accessibilityLabel="Alamat server"
                  autoCapitalize="none"
                  autoCorrect={false}
                  editable={!isSaving}
                  keyboardType="url"
                  onBlur={() => setIsFocused(false)}
                  onChangeText={setBaseUrl}
                  onFocus={() => setIsFocused(true)}
                  placeholder="http://192.168.1.10:8000"
                  placeholderTextColor={colors.muted}
                  style={styles.input}
                  value={baseUrl}
                />
              </View>
              {error ? <Text style={styles.error}>{error}</Text> : null}
              <Text style={styles.help}>
                Masukkan alamat dasar tanpa akhiran /api. Emulator Android menggunakan
                {' '}http://10.0.2.2:8000 untuk localhost komputer. Perangkat fisik memakai
                {' '}IP LAN komputer dan harus terhubung ke Wi-Fi yang sama.
              </Text>
              <LiquidPressable
                accessibilityRole="button"
                disabled={isSaving}
                onPress={save}
                pressedScale={0.975}
                style={[styles.button, isSaving && styles.disabled]}
              >
                {isSaving ? (
                  <ActivityIndicator color={colors.surface} />
                ) : (
                  <Text style={styles.buttonText}>Simpan alamat server</Text>
                )}
              </LiquidPressable>
            </>
          )}
        </LiquidGlass>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    backgroundColor: '#F4F6F9',
    flex: 1,
  },
  content: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 18,
  },
  card: {
    padding: 24,
  },
  icon: {
    alignItems: 'center',
    alignSelf: 'flex-start',
    backgroundColor: 'rgba(109, 94, 252, 0.10)',
    borderColor: 'rgba(109, 94, 252, 0.18)',
    borderRadius: 18,
    borderWidth: 1,
    height: 48,
    justifyContent: 'center',
    marginBottom: 18,
    width: 48,
  },
  iconText: {
    color: colors.primary,
    fontSize: 25,
    fontWeight: '800',
  },
  title: {
    color: colors.text,
    fontSize: 23,
    fontWeight: '900',
    letterSpacing: -0.2,
  },
  description: {
    color: colors.muted,
    lineHeight: 21,
    marginTop: 7,
  },
  skeletonFields: {
    gap: 12,
    marginTop: 24,
  },
  label: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 8,
    marginTop: 24,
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
    minHeight: 52,
    paddingHorizontal: 12,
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
    minHeight: 50,
    paddingVertical: 10,
  },
  error: {
    color: colors.danger,
    lineHeight: 20,
    marginTop: 8,
  },
  help: {
    color: colors.muted,
    fontSize: 12,
    lineHeight: 19,
    marginTop: 12,
  },
  button: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 16,
    justifyContent: 'center',
    marginTop: 24,
    minHeight: 54,
  },
  disabled: {
    opacity: 0.65,
  },
  buttonText: {
    color: colors.surface,
    fontWeight: '900',
  },
});
