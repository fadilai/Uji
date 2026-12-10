jest.mock('react-native-bootsplash', () => ({
  __esModule: true,
  default: {
    hide: jest.fn().mockResolvedValue(undefined),
  },
}));

jest.mock('@react-native-community/blur', () => ({
  BlurView: () => null,
}));

jest.mock('@react-native-async-storage/async-storage', () =>
  (() => {
    const values = new Map();
    const storage = {
      clear: jest.fn(async () => values.clear()),
      getItem: jest.fn(async (key) => values.get(key) ?? null),
      getAllKeys: jest.fn(async () => Array.from(values.keys())),
      removeItem: jest.fn(async (key) => values.delete(key)),
      setItem: jest.fn(async (key, value) => values.set(key, value)),
    };

    return { __esModule: true, default: storage };
  })(),
);

jest.mock('react-native-keychain', () => ({
  ACCESSIBLE: { WHEN_UNLOCKED_THIS_DEVICE_ONLY: 'WHEN_UNLOCKED_THIS_DEVICE_ONLY' },
  getGenericPassword: jest.fn().mockResolvedValue(false),
  resetGenericPassword: jest.fn().mockResolvedValue(true),
  setGenericPassword: jest.fn().mockResolvedValue(true),
}));

jest.mock('react-native-safe-area-context', () => {
  const React = require('react');
  const { View } = require('react-native');

  return {
    SafeAreaProvider: ({ children }) => React.createElement(View, null, children),
    SafeAreaView: View,
    useSafeAreaInsets: () => ({ top: 0, right: 0, bottom: 0, left: 0 }),
  };
});

jest.mock('./src/navigation/RootNavigator', () => ({
  RootNavigator: () => null,
}));
