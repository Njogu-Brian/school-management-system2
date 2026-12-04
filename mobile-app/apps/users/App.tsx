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
import { UsersRootNavigator } from './src/navigation/UsersRootNavigator';
import { AppThemeProvider } from './src/providers/AppThemeProvider';
import { PersistedQueryProvider } from './src/providers/PersistedQueryProvider';
import { ScreenRefreshBridge } from './src/providers/ScreenRefreshBridge';
import { UsersPushNotifications } from './src/providers/UsersPushNotifications';
import { useExpoOtaUpdates } from './src/hooks/useExpoOtaUpdates';

const ThemedStatusBar: React.FC = () => {
  const { isDark } = useTheme();
  return <StatusBar style={isDark ? 'light' : 'dark'} />;
};

function AppRoot(): React.JSX.Element {
  useExpoOtaUpdates();
  return (
    <>
      <ThemedStatusBar />
      <SchoolProvider>
        <SessionProvider>
          <AuthProvider>
            <PersistedQueryProvider>
              <ScreenRefreshBridge>
                <RbacProvider>
                  <BiometricAuthProvider>
                    <UsersPushNotifications />
                    <UsersRootNavigator />
                  </BiometricAuthProvider>
                </RbacProvider>
              </ScreenRefreshBridge>
            </PersistedQueryProvider>
          </AuthProvider>
        </SessionProvider>
      </SchoolProvider>
    </>
  );
}

export default function App(): React.JSX.Element {
  useEffect(() => {
    const { report, installGlobalHandlers } = createAppCrashReporter({
      app: 'users',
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
        <AppErrorBoundary appName="users">
          <AppThemeProvider>
            <AppRoot />
          </AppThemeProvider>
        </AppErrorBoundary>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}
