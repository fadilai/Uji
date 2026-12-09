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

  const handleLogout = async () => {
    const warning = await logout();
    if (warning) {
      Alert.alert('Sesi diakhiri', warning);
    }
  };

  return (
    <View style={styles.headerActions}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Buka pengaturan server"
        onPress={() => navigation.navigate('Settings')}
        hitSlop={8}
      >
        <Text style={styles.headerButton}>Pengaturan</Text>
      </Pressable>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Keluar dari akun"
        onPress={handleLogout}
        hitSlop={8}
      >
        <Text style={styles.headerButton}>Keluar</Text>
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
          headerStyle: { backgroundColor: colors.primary },
          headerTintColor: colors.surface,
          headerTitleStyle: { fontWeight: '700' },
          contentStyle: { backgroundColor: colors.background },
        }}
      >
        {state.status === 'authenticated' ? (
          <>
            <Stack.Screen
              name="PermintaanList"
              component={PermintaanListScreen}
              options={{ title: 'Permintaan', headerRight: ListHeaderActions }}
            />
            <Stack.Screen
              name="PermintaanDetail"
              component={PermintaanDetailScreen}
              options={{ title: 'Detail Permintaan' }}
            />
            <Stack.Screen
              name="Settings"
              component={SettingsScreen}
              options={{ title: 'Pengaturan Server' }}
            />
          </>
        ) : (
          <>
            <Stack.Screen
              name="Login"
              component={LoginRoute}
              options={{ title: 'Masuk', headerShown: false }}
            />
            <Stack.Screen
              name="Settings"
              component={SettingsScreen}
              options={{ title: 'Pengaturan Server' }}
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
    gap: 16,
  },
  headerButton: {
    color: colors.surface,
    fontSize: 13,
    fontWeight: '700',
  },
});
