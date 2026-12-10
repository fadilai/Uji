import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { getBaseUrl, normalizeBaseUrl } from '../config/baseUrl';
import { colors } from '../components/theme';
import { useAuth } from '../store/AuthContext';

export function SettingsScreen(): React.JSX.Element {
  const { updateBaseUrl } = useAuth();
  const [baseUrl, setBaseUrl] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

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
    <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      <View style={styles.card}>
        <Text style={styles.title}>Alamat Server API</Text>
        <Text style={styles.description}>
          Alamat ini disimpan di perangkat dan dapat diubah tanpa memasang ulang aplikasi.
        </Text>

        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : (
          <>
            <Text style={styles.label}>BASE_URL</Text>
            <TextInput
              accessibilityLabel="Alamat server"
              autoCapitalize="none"
              autoCorrect={false}
              editable={!isSaving}
              keyboardType="url"
              onChangeText={setBaseUrl}
              placeholder="http://192.168.1.10:8000"
              style={styles.input}
              value={baseUrl}
            />
            {error ? <Text style={styles.error}>{error}</Text> : null}
            <Text style={styles.help}>
              Masukkan alamat dasar tanpa akhiran /api. Emulator Android menggunakan
              {' '}http://10.0.2.2:8000 untuk localhost komputer. Perangkat fisik memakai
              {' '}IP LAN komputer dan harus terhubung ke Wi-Fi yang sama.
            </Text>
            <Pressable
              accessibilityRole="button"
              disabled={isSaving}
              onPress={save}
              style={[styles.button, isSaving && styles.disabled]}
            >
              {isSaving ? (
                <ActivityIndicator color={colors.surface} />
              ) : (
                <Text style={styles.buttonText}>Simpan alamat server</Text>
              )}
            </Pressable>
          </>
        )}
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    flexGrow: 1,
    padding: 16,
  },
  card: {
    backgroundColor: colors.surface,
    borderColor: '#E4E7EC',
    borderRadius: 12,
    borderWidth: 1,
    padding: 18,
  },
  title: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
  },
  description: {
    color: colors.muted,
    lineHeight: 21,
    marginTop: 7,
  },
  loader: {
    marginVertical: 30,
  },
  label: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
    marginBottom: 7,
    marginTop: 24,
  },
  input: {
    borderColor: colors.border,
    borderRadius: 9,
    borderWidth: 1,
    color: colors.text,
    minHeight: 48,
    paddingHorizontal: 12,
  },
  error: {
    color: colors.danger,
    lineHeight: 20,
    marginTop: 8,
  },
  help: {
    color: colors.muted,
    lineHeight: 21,
    marginTop: 12,
  },
  button: {
    alignItems: 'center',
    backgroundColor: colors.primary,
    borderRadius: 9,
    justifyContent: 'center',
    marginTop: 22,
    minHeight: 48,
  },
  disabled: {
    opacity: 0.65,
  },
  buttonText: {
    color: colors.surface,
    fontWeight: '700',
  },
});
