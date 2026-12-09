import React from 'react';
import {
  Alert,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { NavigationContainer, useNavigation } from '@react-navigation/native';
import {
  createNativeStackNavigator,
  type NativeStackNavigationProp,
  type NativeStackScreenProps,
} from '@react-navigation/native-stack';
import { LoginScreen } from '../screens/LoginScreen';
import { PermintaanDetailScreen } from '../screens/PermintaanDetailScreen';
import { PermintaanListScreen } from '../screens/PermintaanListScreen';
import { SettingsScreen } from '../screens/SettingsScreen';
import { useAuth } from '../store/AuthContext';
import { LoadingIndicator } from '../components/LoadingIndicator';
import { colors } from '../components/theme';

export type RootStackParamList = {
  Login: undefined;
  PermintaanList: undefined;
  PermintaanDetail: { id: number };
  Settings: undefined;
};

const Stack = createNativeStackNavigator<RootStackParamList>();

function LoginRoute(
  props: NativeStackScreenProps<RootStackParamList, 'Login'>,
): React.JSX.Element {
  const { state, retryRestore } = useAuth();

  return (
    <LoginScreen
      {...props}
      startupMessage={state.message}
      onRetryRestore={retryRestore}
    />
  );
}

function ListHeaderActions(): React.JSX.Element {
  const navigation =
    useNavigation<NativeStackNavigationProp<RootStackParamList, 'PermintaanList'>>();
  const { logout } = useAuth();

  const performLogout = async () => {
    const warning = await logout();
    if (warning) {
      Alert.alert('Sesi diakhiri', warning);
    }
  };

  const confirmLogout = () => {
    Alert.alert(
      'Keluar dari Akun',
      'Apakah Anda yakin ingin mengakhiri sesi ini?',
      [
        { text: 'Batal', style: 'cancel' },
        { text: 'Keluar', style: 'destructive', onPress: performLogout },
      ],
    );
  };

  return (
    <View style={styles.headerActions}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Buka pengaturan server"
        onPress={() => navigation.navigate('Settings')}
        hitSlop={6}
        style={({ pressed }) => [
          styles.actionPill,
          styles.settingsPill,
          pressed && styles.pillPressed,
        ]}
      >
        <Text style={styles.settingsPillText}>Server</Text>
      </Pressable>

      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Keluar dari akun"
        onPress={confirmLogout}
        hitSlop={6}
        style={({ pressed }) => [
          styles.actionPill,
          styles.logoutPill,
          pressed && styles.pillPressed,
        ]}
      >
        <Text style={styles.logoutPillText}>Keluar</Text>
      </Pressable>
    </View>
  );
}

export function RootNavigator(): React.JSX.Element {
  const { state } = useAuth();

  if (state.status === 'loading') {
    return <LoadingIndicator message="Memeriksa sesi..." />;
  }

  return (
    <NavigationContainer>
      <Stack.Navigator
        screenOptions={{
          headerStyle: {
            backgroundColor: '#F4F6F9',
          },
          headerShadowVisible: false,
          headerTintColor: colors.text,
          headerTitleStyle: {
            fontSize: 17,
            fontWeight: '800',
            color: colors.text,
          },
          headerBackTitleVisible: false,
          contentStyle: {
            backgroundColor: '#F4F6F9',
          },
          animation: 'slide_from_right',
        }}
      >
        {state.status === 'authenticated' ? (
          <>
            <Stack.Screen
              name="PermintaanList"
              component={PermintaanListScreen}
              options={{
                title: 'SIAP TUBA',
                headerRight: ListHeaderActions,
              }}
            />
            <Stack.Screen
              name="PermintaanDetail"
              component={PermintaanDetailScreen}
              options={{
                title: 'Detail Permintaan',
                headerStyle: { backgroundColor: colors.surface },
                headerShadowVisible: true,
              }}
            />
            <Stack.Screen
              name="Settings"
              component={SettingsScreen}
              options={{
                title: 'Pengaturan Server',
                headerStyle: { backgroundColor: colors.surface },
                headerShadowVisible: true,
              }}
            />
          </>
        ) : (
          <>
            <Stack.Screen
              name="Login"
              component={LoginRoute}
              options={{
                title: 'Masuk',
                headerShown: false,
              }}
            />
            <Stack.Screen
              name="Settings"
              component={SettingsScreen}
              options={{
                title: 'Pengaturan Server',
                headerStyle: { backgroundColor: colors.surface },
                headerShadowVisible: true,
              }}
            />
          </>
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
}

const styles = StyleSheet.create({
  headerActions: {
    alignItems: 'center',
    flexDirection: 'row',
    gap: 8,
  },
  actionPill: {
    borderRadius: 20,
    borderWidth: 1,
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  pillPressed: {
    opacity: 0.75,
    transform: [{ scale: 0.97 }],
  },
  settingsPill: {
    backgroundColor: colors.surface,
    borderColor: '#E2E8F0',
  },
  settingsPillText: {
    color: colors.text,
    fontSize: 12,
    fontWeight: '700',
  },
  logoutPill: {
    backgroundColor: '#FEF3F2',
    borderColor: '#FECDCA',
  },
  logoutPillText: {
    color: colors.danger,
    fontSize: 12,
    fontWeight: '700',
  },
});