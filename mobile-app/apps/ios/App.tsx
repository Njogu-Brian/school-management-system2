import {
  appIssuesApi,
  AuthProvider,
  BiometricAuthProvider,
  createAppCrashReporter,
  RbacProvider,
  SchoolProvider,
  SessionProvider,
} from '@erp/core';
import { AppErrorBoundary, registerAppIssueReporter, useTheme } from '@erp/ui';
import Constants from 'expo-constants';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect } from 'react';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { IosRootNavigator } from './src/navigation/IosRootNavigator';
import { AppThemeProvider } from './src/providers/AppThemeProvider';
import { IosPushNotifications } from './src/providers/IosPushNotifications';
import { PersistedQueryProvider } from './src/providers/PersistedQueryProvider';

const ThemedStatusBar: React.FC = () => {
  const { isDark } = useTheme();
  return <StatusBar style={isDark ? 'light' : 'dark'} />;
};

function AppRoot(): React.JSX.Element {
  return (
    <>
      <ThemedStatusBar />
      <SchoolProvider>
        <SessionProvider>
          <AuthProvider>
            <PersistedQueryProvider>
              <RbacProvider>
                <BiometricAuthProvider>
                  <IosPushNotifications />
                  <IosRootNavigator />
                </BiometricAuthProvider>
              </RbacProvider>
            </PersistedQueryProvider>
          </AuthProvider>
        </SessionProvider>
      </SchoolProvider>
    </>
  );
}

export default function App(): React.JSX.Element {
  useEffect(() => {
    // iOS shell is the combined product surface — report under edulynk.
    const { report, installGlobalHandlers } = createAppCrashReporter({
      app: 'edulynk',
      appVersion: Constants.expoConfig?.version ?? Constants.nativeAppVersion ?? undefined,
      send: (payload) => appIssuesApi.report(payload),
    });
    registerAppIssueReporter(report);
    const uninstall = installGlobalHandlers();
    return () => {
      uninstall();
      registerAppIssueReporter(null);
    };
  }, []);

  return (
    <GestureHandlerRootView style={{ flex: 1 }}>
      <SafeAreaProvider>
        <AppErrorBoundary appName="edulynk">
          <AppThemeProvider>
            <AppRoot />
          </AppThemeProvider>
        </AppErrorBoundary>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}
