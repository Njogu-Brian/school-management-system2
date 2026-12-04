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
import { EdulynkRootNavigator } from './src/navigation/EdulynkRootNavigator';
import { useExpoOtaUpdates } from './src/hooks/useExpoOtaUpdates';
import { AppThemeProvider } from './src/providers/AppThemeProvider';
import { EdulynkPushNotifications } from './src/providers/EdulynkPushNotifications';
import { PersistedQueryProvider } from './src/providers/PersistedQueryProvider';

const ThemedStatusBar: React.FC = () => {
  const { isDark } = useTheme();
  return <StatusBar style={isDark ? 'light' : 'dark'} />;
};

function AppRoot(): React.JSX.Element {
  useExpoOtaUpdates();
  return (
    <>
      <ThemedStatusBar />
      <SessionProvider>
        <AuthProvider>
          <PersistedQueryProvider>
            <RbacProvider>
              <BiometricAuthProvider>
                <EdulynkPushNotifications />
                <EdulynkRootNavigator />
              </BiometricAuthProvider>
            </RbacProvider>
          </PersistedQueryProvider>
        </AuthProvider>
      </SessionProvider>
    </>
  );
}

export default function App(): React.JSX.Element {
  useEffect(() => {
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
          <SchoolProvider>
            <AppThemeProvider>
              <AppRoot />
            </AppThemeProvider>
          </SchoolProvider>
        </AppErrorBoundary>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}
