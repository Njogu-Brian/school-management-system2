import { Platform } from 'react-native';

/** Apps that can appear in crash logs / ops filters. */
export type AppCrashAppName = 'users' | 'admin' | 'edulynk';

export type AppCrashPayload = {
  app?: AppCrashAppName | 'combined';
  platform?: string;
  app_version?: string;
  role?: string;
  message: string;
  stack?: string;
  component_stack?: string;
  extra?: Record<string, unknown>;
};

export type AppCrashSendFn = (payload: AppCrashPayload) => Promise<unknown>;

type InstallOptions = {
  app: AppCrashAppName;
  appVersion?: string;
  /** POST /app-issues (or equivalent). Must never throw into the UI. */
  send: AppCrashSendFn;
  /**
   * Soft caps — keep device + API cheap.
   * Defaults are intentionally low; loops of the same bug should not flood AWS.
   */
  maxPerMinute?: number;
  maxPerSession?: number;
  dedupeWindowMs?: number;
};

const MESSAGE_MAX = 500;
const STACK_MAX = 6_000;
const COMPONENT_STACK_MAX = 4_000;

type ErrorUtilsLike = {
  getGlobalHandler?: () => ((error: Error, isFatal?: boolean) => void) | undefined;
  setGlobalHandler?: (handler: (error: Error, isFatal?: boolean) => void) => void;
};

function truncate(value: string | undefined, max: number): string | undefined {
  if (!value) return undefined;
  return value.length <= max ? value : `${value.slice(0, max)}…`;
}

function fingerprint(message: string, stack?: string): string {
  const head = (stack ?? '').split('\n').slice(0, 3).join('|');
  return `${message}::${head}`.slice(0, 280);
}

function normalizeApp(app?: AppCrashPayload['app']): AppCrashAppName {
  if (app === 'admin' || app === 'users' || app === 'edulynk') return app;
  if (app === 'combined') return 'edulynk';
  return 'users';
}

function asError(value: unknown): { message: string; stack?: string; name?: string } {
  if (value instanceof Error) {
    return { message: value.message || 'Error', stack: value.stack, name: value.name };
  }
  if (typeof value === 'string' && value.trim()) {
    return { message: value.trim() };
  }
  if (value && typeof value === 'object' && 'message' in value) {
    const msg = String((value as { message?: unknown }).message ?? 'Unknown error');
    const stack =
      'stack' in value && typeof (value as { stack?: unknown }).stack === 'string'
        ? (value as { stack: string }).stack
        : undefined;
    return { message: msg, stack };
  }
  try {
    return { message: JSON.stringify(value).slice(0, MESSAGE_MAX) };
  } catch {
    return { message: 'Unknown error' };
  }
}

/**
 * In-memory only (no AsyncStorage / disk). Drops excess reports instead of queuing,
 * so a crash loop cannot fill device storage or hammer the API.
 */
export function createAppCrashReporter(options: InstallOptions): {
  report: AppCrashSendFn;
  installGlobalHandlers: () => () => void;
} {
  const maxPerMinute = options.maxPerMinute ?? 3;
  const maxPerSession = options.maxPerSession ?? 15;
  const dedupeWindowMs = options.dedupeWindowMs ?? 60_000;

  let sessionCount = 0;
  let inFlight = 0;
  const recentFingerprints = new Map<string, number>();
  const sentAt: number[] = [];

  const prune = (now: number) => {
    while (sentAt.length > 0 && now - sentAt[0]! > 60_000) {
      sentAt.shift();
    }
    for (const [key, at] of recentFingerprints) {
      if (now - at > dedupeWindowMs) recentFingerprints.delete(key);
    }
    // Hard cap map size in case of many unique noisy errors
    if (recentFingerprints.size > 40) {
      const oldest = [...recentFingerprints.entries()].sort((a, b) => a[1] - b[1]).slice(0, 20);
      for (const [key] of oldest) recentFingerprints.delete(key);
    }
  };

  const report: AppCrashSendFn = (payload) => {
    const now = Date.now();
    prune(now);

    if (sessionCount >= maxPerSession) return Promise.resolve(undefined);
    if (sentAt.length >= maxPerMinute) return Promise.resolve(undefined);
    // Never pile up concurrent POSTs on a dying UI thread
    if (inFlight >= 1) return Promise.resolve(undefined);

    const message = truncate(payload.message?.trim() || 'Unknown error', MESSAGE_MAX) ?? 'Unknown error';
    const stack = truncate(payload.stack, STACK_MAX);
    const componentStack = truncate(payload.component_stack, COMPONENT_STACK_MAX);
    const key = fingerprint(message, stack);
    const last = recentFingerprints.get(key);
    if (last != null && now - last < dedupeWindowMs) {
      return Promise.resolve(undefined);
    }

    recentFingerprints.set(key, now);
    sentAt.push(now);
    sessionCount += 1;
    inFlight += 1;

    const body: AppCrashPayload = {
      app: normalizeApp(payload.app ?? options.app),
      platform: payload.platform ?? Platform.OS,
      app_version: payload.app_version ?? options.appVersion,
      role: payload.role,
      message,
      stack,
      component_stack: componentStack,
      extra: {
        ...(payload.extra ?? {}),
        reporter: 'lightweight',
      },
    };

    // Defer off the current call stack so render / fatal handlers stay snappy.
    return new Promise<unknown>((resolve) => {
      const run = () => {
        void options
          .send(body)
          .catch(() => undefined)
          .finally(() => {
            inFlight = Math.max(0, inFlight - 1);
            resolve(undefined);
          });
      };
      if (typeof setTimeout === 'function') {
        setTimeout(run, 0);
      } else {
        run();
      }
    });
  };

  const installGlobalHandlers = (): (() => void) => {
    const g = globalThis as typeof globalThis & { ErrorUtils?: ErrorUtilsLike };
    const errorUtils = g.ErrorUtils;
    const previous =
      typeof errorUtils?.getGlobalHandler === 'function' ? errorUtils.getGlobalHandler() : undefined;

    if (typeof errorUtils?.setGlobalHandler === 'function') {
      errorUtils.setGlobalHandler((error, isFatal) => {
        const normalized = asError(error);
        void report({
          app: options.app,
          message: normalized.message,
          stack: normalized.stack,
          extra: { name: normalized.name, source: 'global', is_fatal: Boolean(isFatal) },
        });
        try {
          previous?.(error, isFatal);
        } catch {
          /* never throw from handler */
        }
      });
    }

    const onRejection = (event: { reason?: unknown }) => {
      const normalized = asError(event?.reason);
      void report({
        app: options.app,
        message: normalized.message,
        stack: normalized.stack,
        extra: { name: normalized.name, source: 'unhandled_rejection' },
      });
    };

    let rejectionTrackingDisable: (() => void) | undefined;
    try {
      // RN promise polyfill (optional — absent on some Hermes builds).
      // eslint-disable-next-line @typescript-eslint/no-require-imports
      const tracking = require('promise/setimmediate/rejection-tracking') as {
        enable: (opts: {
          allRejections: boolean;
          onUnhandled: (id: number, error: unknown) => void;
          onHandled: () => void;
        }) => void;
        disable: () => void;
      };
      tracking.enable({
        allRejections: true,
        onUnhandled: (_id, error) => onRejection({ reason: error }),
        onHandled: () => undefined,
      });
      rejectionTrackingDisable = () => {
        try {
          tracking.disable();
        } catch {
          /* ignore */
        }
      };
    } catch {
      const target = globalThis as typeof globalThis & {
        addEventListener?: (type: string, listener: (event: { reason?: unknown }) => void) => void;
        removeEventListener?: (type: string, listener: (event: { reason?: unknown }) => void) => void;
      };
      if (typeof target.addEventListener === 'function') {
        target.addEventListener('unhandledrejection', onRejection);
        rejectionTrackingDisable = () => {
          target.removeEventListener?.('unhandledrejection', onRejection);
        };
      }
    }

    return () => {
      if (typeof errorUtils?.setGlobalHandler === 'function') {
        errorUtils.setGlobalHandler(previous ?? (() => undefined));
      }
      rejectionTrackingDisable?.();
    };
  };

  return { report, installGlobalHandlers };
}
