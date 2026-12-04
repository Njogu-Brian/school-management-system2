import {
  appIssuesApi,
  AuthProvider,
  BiometricAuthProvider,
  createAppCrashReporter,
  RbacProvider,
  SchoolProvider,
  SessionProvider,
} from '@erp/core';
import { AppErrorBoundary, registerAppIssueReporter, ScreenContainerDefaultsProvider, useTheme } from '@erp/ui';
import { AppThemeProvider } from './src/providers/AppThemeProvider';
import Constants from 'expo-constants';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect } from 'react';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { useExpoOtaUpdates } from './src/hooks/useExpoOtaUpdates';
import { AdminRootNavigator } from './src/navigation/AdminRootNavigator';
import { AdminPushNotifications } from './src/providers/AdminPushNotifications';
import { PersistedQueryProvider } from './src/providers/PersistedQueryProvider';
import { ScreenRefreshBridge } from './src/providers/ScreenRefreshBridge';

const ThemedStatusBar: React.FC = () => {
  const { isDark } = useTheme();
  return <StatusBar style={isDark ? 'light' : 'dark'} />;
};

function OtaGate(): React.JSX.Element | null {
  useExpoOtaUpdates();
  return null;
}

export default function App(): React.JSX.Element {
  useEffect(() => {
    const { report, installGlobalHandlers } = createAppCrashReporter({
      app: 'admin',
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
        <AppErrorBoundary appName="admin">
          <AppThemeProvider>
            <OtaGate />
            <ThemedStatusBar />
            <SchoolProvider>
              <SessionProvider>
                <AuthProvider>
                  <PersistedQueryProvider>
                    <ScreenRefreshBridge>
                      <RbacProvider>
                        <BiometricAuthProvider>
                          <AdminPushNotifications />
                          <ScreenContainerDefaultsProvider edges={['bottom']}>
                            <AdminRootNavigator />
                          </ScreenContainerDefaultsProvider>
                        </BiometricAuthProvider>
                      </RbacProvider>
                    </ScreenRefreshBridge>
                  </PersistedQueryProvider>
                </AuthProvider>
              </SessionProvider>
            </SchoolProvider>
          </AppThemeProvider>
        </AppErrorBoundary>
      </SafeAreaProvider>
    </GestureHandlerRootView>
  );
}
