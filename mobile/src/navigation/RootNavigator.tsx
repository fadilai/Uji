import React from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';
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
import {
  AmbientBackground,
  LiquidGlass,
  LiquidPressable,
  useReduceMotion,
} from '../components/LiquidGlass';
import { PermintaanListSkeleton } from '../components/Skeleton';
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
      <LiquidPressable
        accessibilityRole="button"
        accessibilityLabel="Buka pengaturan server"
        onPress={() => navigation.navigate('Settings')}
        hitSlop={6}
        pressedScale={0.94}
        style={[styles.actionPill, styles.settingsPill]}
      >
        <Text style={styles.settingsPillText}>Server</Text>
      </LiquidPressable>

      <LiquidPressable
        accessibilityRole="button"
        accessibilityLabel="Keluar dari akun"
        onPress={confirmLogout}
        hitSlop={6}
        pressedScale={0.94}
        style={[styles.actionPill, styles.logoutPill]}
      >
        <Text style={styles.logoutPillText}>Keluar</Text>
      </LiquidPressable>
    </View>
  );
}

function GlassHeaderBackground(): React.JSX.Element {
  return <LiquidGlass variant="thin" borderRadius={0} style={styles.headerGlass} />;
}

export function RootNavigator(): React.JSX.Element {
  const { state } = useAuth();
  const reduceMotion = useReduceMotion();

  if (state.status === 'loading') {
    return (
      <View style={styles.loadingScreen}>
        <AmbientBackground />
        <PermintaanListSkeleton count={3} />
      </View>
    );
  }

  return (
    <NavigationContainer>
      <Stack.Navigator
        screenOptions={{
          headerBackground: GlassHeaderBackground,
          headerStyle: {
            backgroundColor: 'transparent',
          },
          headerShadowVisible: false,
          headerTintColor: colors.primary,
          headerTitleStyle: {
            fontSize: 17,
            fontWeight: '800',
            color: colors.text,
          },
          headerBackButtonDisplayMode: 'minimal',
          contentStyle: {
            backgroundColor: 'transparent',
          },
          animation: reduceMotion ? 'none' : 'slide_from_right',
        }}
      >
        {state.status === 'authenticated' ? (
          <>
            <Stack.Screen
              name="PermintaanList"
              component={PermintaanListScreen}
              options={{
                title: 'DISKOMINFO',
                headerRight: ListHeaderActions,
              }}
            />
            <Stack.Screen
              name="PermintaanDetail"
              component={PermintaanDetailScreen}
              options={{
                title: 'Detail Permintaan',
                headerStyle: { backgroundColor: 'transparent' },
                headerShadowVisible: false,
              }}
            />
            <Stack.Screen
              name="Settings"
              component={SettingsScreen}
              options={{
                title: 'Pengaturan Server',
                headerStyle: { backgroundColor: 'transparent' },
                headerShadowVisible: false,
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
                headerStyle: { backgroundColor: 'transparent' },
                headerShadowVisible: false,
              }}
            />
          </>
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
}

const styles = StyleSheet.create({
  loadingScreen: {
    backgroundColor: '#F4F6F9',
    flex: 1,
  },
  headerGlass: {
    bottom: 0,
    borderBottomWidth: 1,
    borderLeftWidth: 0,
    borderRightWidth: 0,
    borderTopWidth: 0,
    elevation: 0,
    left: 0,
    position: 'absolute',
    right: 0,
    shadowOpacity: 0,
    top: 0,
  },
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
  settingsPill: {
    backgroundColor: 'rgba(255, 255, 255, 0.58)',
    borderColor: 'rgba(15, 23, 42, 0.10)',
  },
  settingsPillText: {
    color: colors.text,
    fontSize: 12,
    fontWeight: '700',
  },
  logoutPill: {
    backgroundColor: 'rgba(240, 68, 56, 0.09)',
    borderColor: 'rgba(240, 68, 56, 0.18)',
  },
  logoutPillText: {
    color: colors.danger,
    fontSize: 12,
    fontWeight: '700',
  },
});