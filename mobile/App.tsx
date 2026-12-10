import React, { useEffect } from 'react';
import { StatusBar } from 'react-native';
import BootSplash from 'react-native-bootsplash';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { RootNavigator } from './src/navigation/RootNavigator';
import { AuthProvider, useAuth } from './src/store/AuthContext';

function BootSplashController(): null {
  const { state } = useAuth();

  useEffect(() => {
    if (state.status === 'loading') {
      return;
    }

    const timer = setTimeout(() => {
      BootSplash.hide({ fade: true }).catch(() => undefined);
    }, 100);

    return () => clearTimeout(timer);
  }, [state.status]);

  return null;
}

function App(): React.JSX.Element {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar barStyle="light-content" />
        <BootSplashController />
        <RootNavigator />
      </AuthProvider>
    </SafeAreaProvider>
  );
}

export default App;
