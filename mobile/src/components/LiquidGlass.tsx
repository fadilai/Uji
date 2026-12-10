import React, { useEffect, useRef, useState } from 'react';
import {
  AccessibilityInfo,
  Animated,
  Pressable,
  StyleSheet,
  View,
  useColorScheme,
  type AccessibilityRole,
  type PressableProps,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { BlurView } from '@react-native-community/blur';

export type LiquidGlassVariant = 'clear' | 'thin' | 'regular' | 'thick' | 'prominent';

interface LiquidGlassProps {
  children?: React.ReactNode;
  variant?: LiquidGlassVariant;
  style?: StyleProp<ViewStyle>;
  contentStyle?: StyleProp<ViewStyle>;
  borderRadius?: number;
  accessibilityRole?: AccessibilityRole;
}

interface LiquidPressableProps extends Omit<PressableProps, 'style'> {
  children?: React.ReactNode;
  style?: PressableProps['style'];
  pressedStyle?: StyleProp<ViewStyle>;
  pressedScale?: number;
}

const AnimatedPressable = Animated.createAnimatedComponent(Pressable);

function useAccessibilityFlag(
  query: () => Promise<boolean>,
  eventName: string,
): boolean {
  const [enabled, setEnabled] = useState(false);

  useEffect(() => {
    let active = true;

    query()
      .then((value) => {
        if (active) setEnabled(Boolean(value));
      })
      .catch(() => undefined);

    const subscription = AccessibilityInfo.addEventListener(
      eventName as never,
      (value: boolean) => setEnabled(Boolean(value)),
    );

    return () => {
      active = false;
      subscription.remove();
    };
  }, [eventName, query]);

  return enabled;
}

export function useReduceMotion(): boolean {
  return useAccessibilityFlag(
    AccessibilityInfo.isReduceMotionEnabled,
    'reduceMotionChanged',
  );
}

export function useAdaptiveMaterial(): {
  dark: boolean;
  reduceTransparency: boolean;
  increasedContrast: boolean;
  reduceMotion: boolean;
  opaque: boolean;
} {
  const colorScheme = useColorScheme();
  const reduceTransparency = useAccessibilityFlag(
    AccessibilityInfo.isReduceTransparencyEnabled,
    'reduceTransparencyChanged',
  );
  const highTextContrast = useAccessibilityFlag(
    AccessibilityInfo.isHighTextContrastEnabled,
    'highTextContrastChanged',
  );
  const darkerSystemColors = useAccessibilityFlag(
    AccessibilityInfo.isDarkerSystemColorsEnabled,
    'darkerSystemColorsChanged',
  );
  const reduceMotion = useReduceMotion();
  const increasedContrast = highTextContrast || darkerSystemColors;

  return {
    dark: colorScheme === 'dark',
    reduceTransparency,
    increasedContrast,
    reduceMotion,
    opaque: reduceTransparency || increasedContrast,
  };
}

export function LiquidGlass({
  children,
  variant = 'regular',
  style,
  contentStyle,
  borderRadius = 20,
  accessibilityRole,
}: LiquidGlassProps): React.JSX.Element {
  const { dark, reduceTransparency, increasedContrast, opaque } = useAdaptiveMaterial();

  const intensity = {
    clear: { blur: 12, tint: dark ? 0.38 : 0.34, elevation: 4 },
    thin: { blur: 16, tint: dark ? 0.46 : 0.46, elevation: 6 },
    regular: { blur: 22, tint: dark ? 0.54 : 0.52, elevation: 8 },
    thick: { blur: 30, tint: dark ? 0.68 : 0.66, elevation: 10 },
    prominent: { blur: 32, tint: dark ? 0.76 : 0.74, elevation: 12 },
  }[variant];

  const backgroundColor = opaque
    ? dark
      ? '#171923'
      : '#FFFFFF'
    : dark
      ? `rgba(24, 26, 36, ${intensity.tint})`
      : `rgba(255, 255, 255, ${intensity.tint})`;

  const borderColor = increasedContrast
    ? dark
      ? 'rgba(255, 255, 255, 0.42)'
      : 'rgba(15, 23, 42, 0.30)'
    : dark
      ? 'rgba(255, 255, 255, 0.17)'
      : 'rgba(255, 255, 255, 0.78)';

  const shadowOpacity = reduceTransparency ? 0.07 : 0.12;
  const sheenColor = dark ? 'rgba(255, 255, 255, 0.13)' : 'rgba(255, 255, 255, 0.82)';
  const innerShade = dark ? 'rgba(0, 0, 0, 0.20)' : 'rgba(15, 23, 42, 0.055)';
  const blurAmount = opaque ? 0 : intensity.blur;
  const materialStyle: ViewStyle = {
    backgroundColor,
    borderColor,
    borderRadius,
    elevation: opaque ? 3 : intensity.elevation,
    shadowOpacity,
  };

  return (
    <View
      accessibilityRole={accessibilityRole}
      style={[styles.glass, materialStyle, style]}
    >
      {!opaque ? (
        <BlurView
          blurAmount={blurAmount}
          blurRadius={blurAmount}
          blurType={dark ? 'dark' : 'light'}
          downsampleFactor={Math.max(1, Math.round(blurAmount / 3))}
          overlayColor={dark ? 'rgba(0, 0, 0, 0.10)' : 'rgba(255, 255, 255, 0.14)'}
          pointerEvents="none"
          reducedTransparencyFallbackColor={dark ? '#171923' : '#FFFFFF'}
          style={StyleSheet.absoluteFill}
        />
      ) : null}
      {!opaque ? (
        <View pointerEvents="none" style={[styles.innerShade, { backgroundColor: innerShade }]} />
      ) : null}
      {!opaque ? <View pointerEvents="none" style={[styles.sheen, { backgroundColor: sheenColor }]} /> : null}
      {!opaque ? <View pointerEvents="none" style={[styles.specular, { backgroundColor: sheenColor }]} /> : null}
      <View style={[styles.content, contentStyle]}>{children}</View>
    </View>
  );
}

export function LiquidPressable({
  children,
  style,
  pressedStyle,
  pressedScale = 0.975,
  onPressIn,
  onPressOut,
  ...props
}: LiquidPressableProps): React.JSX.Element {
  const reduceMotion = useReduceMotion();
  const scale = useRef(new Animated.Value(1)).current;

  const animateScale = (toValue: number) => {
    scale.stopAnimation();
    if (reduceMotion) {
      scale.setValue(1);
      return;
    }

    Animated.spring(scale, {
      toValue,
      damping: 18,
      stiffness: 280,
      mass: 0.65,
      useNativeDriver: true,
    }).start();
  };

  return (
    <AnimatedPressable
      {...props}
      onPressIn={(event) => {
        animateScale(pressedScale);
        onPressIn?.(event);
      }}
      onPressOut={(event) => {
        animateScale(1);
        onPressOut?.(event);
      }}
      style={(pressableState) => [
        { transform: [{ scale }] },
        typeof style === 'function' ? style(pressableState) : style,
        pressableState.pressed ? pressedStyle : null,
      ]}
    >
      {children}
    </AnimatedPressable>
  );
}

export function AmbientBackground(): React.JSX.Element {
  const { dark, reduceTransparency } = useAdaptiveMaterial();
  const backgroundColor = dark ? '#0A0C12' : '#F4F6F9';

  return (
    <View pointerEvents="none" style={[StyleSheet.absoluteFill, { backgroundColor }]}>
      {!reduceTransparency ? (
        <>
          <View
            style={[
              styles.orb,
              styles.orbOne,
              dark ? styles.orbOneDark : styles.orbOneLight,
            ]}
          />
          <View
            style={[
              styles.orb,
              styles.orbTwo,
              dark ? styles.orbTwoDark : styles.orbTwoLight,
            ]}
          />
          <View
            style={[
              styles.orb,
              styles.orbThree,
              dark ? styles.orbThreeDark : styles.orbThreeLight,
            ]}
          />
          <View
            style={[
              styles.orb,
              styles.orbFour,
              dark ? styles.orbFourDark : styles.orbFourLight,
            ]}
          />
        </>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  glass: {
    borderWidth: 1,
    overflow: 'hidden',
    shadowColor: '#0F172A',
    shadowOffset: { width: 0, height: 8 },
    shadowRadius: 24,
  },
  content: {
    zIndex: 2,
  },
  innerShade: {
    ...StyleSheet.absoluteFill,
    zIndex: 0,
  },
  sheen: {
    height: 1,
    left: 14,
    position: 'absolute',
    right: 14,
    top: 0,
    zIndex: 1,
  },
  specular: {
    borderRadius: 999,
    height: 38,
    left: -18,
    opacity: 0.45,
    position: 'absolute',
    top: -24,
    width: 110,
    zIndex: 1,
  },
  orb: {
    position: 'absolute',
  },
  orbOne: {
    borderRadius: 220,
    height: 320,
    left: -120,
    top: 44,
    width: 320,
  },
  orbOneDark: {
    backgroundColor: 'rgba(109, 94, 252, 0.22)',
  },
  orbOneLight: {
    backgroundColor: 'rgba(109, 94, 252, 0.16)',
  },
  orbTwo: {
    borderRadius: 260,
    height: 360,
    right: -150,
    top: 120,
    width: 360,
  },
  orbTwoDark: {
    backgroundColor: 'rgba(56, 189, 248, 0.16)',
  },
  orbTwoLight: {
    backgroundColor: 'rgba(56, 189, 248, 0.18)',
  },
  orbThree: {
    borderRadius: 220,
    bottom: 72,
    height: 300,
    left: 44,
    width: 300,
  },
  orbThreeDark: {
    backgroundColor: 'rgba(244, 114, 182, 0.12)',
  },
  orbThreeLight: {
    backgroundColor: 'rgba(244, 114, 182, 0.13)',
  },
  orbFour: {
    borderRadius: 180,
    height: 220,
    right: 30,
    top: 300,
    width: 220,
  },
  orbFourDark: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
  },
  orbFourLight: {
    backgroundColor: 'rgba(255, 255, 255, 0.62)',
  },
});
