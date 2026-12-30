// Each state coming from the API is displayed with one of these tones: ok, warn, error, info, muted

const tone = (tones, fallback) => (state) => (state ? tones[state] || fallback : "warn");

export const optionTone = tone({ enabled: "ok", delivered: "ok", disabled: "muted", error: "error" }, "warn");

export const taskTone = tone(
    {
        todo: "muted",
        waitingTodo: "muted",
        toCancel: "muted",
        toCreate: "muted",
        fixing: "warn",
        doing: "warn",
        waitingForChilds: "warn",
        done: "ok",
        canceled: "info",
    },
    "error"
);

export const userTone = tone({ delivered: "ok", error: "error" }, "warn");

export const accessTone = tone(
    { admin: "ok", readwrite: "ok", manager: "ok", readonly: "warn", noAccess: "muted", disabled: "muted" },
    "warn"
);

export const deliveryTone = tone({ delivered: "ok", adding: "warn", removing: "warn" }, "error");

export function hostTone(host) {
    if (!host.connectionState) {
        return deliveryTone(host.state);
    }
    if (host.connectionState != "connected") {
        return "error";
    }
    return host.inMaintenance ? "warn" : "ok";
}

export const vmTone = tone({ poweredOn: "ok", suspended: "warn", deleted: "muted" }, "error");

export const faultToleranceTone = tone(
    { running: "ok", enabled: "info", starting: "info", needSecondary: "warn", disabled: "muted", notConfigured: "muted" },
    "warn"
);

export function cpuReadyTone(vm) {
    if (vm.cpuReadyPercent >= 5) return "error";
    return vm.cpuReadyPercent >= 3 ? "warn" : "muted";
}

const TOOLS_VERSIONS = {
    guestToolsCurrent: ["ok", "fa-check"],
    guestToolsSupportedNew: ["ok", "fa-check"],
    guestToolsUnmanaged: ["info", "fa-check"],
    guestToolsNeedUpgrade: ["warn", "fa-check"],
    guestToolsSupportedOld: ["warn", "fa-check"],
    guestToolsTooNew: ["warn", "fa-exclamation-triangle"],
    guestToolsTooOld: ["warn", "fa-exclamation-triangle"],
    guestToolsNotInstalled: ["error", "fa-times"],
    guestToolsBlacklisted: ["error", "fa-times"],
};

/** Badges return [tone, icon], machines managed by OVHcloud being muted as there is nothing to do about them */
const badge = (vm, [badgeTone, icon]) => ({ tone: vm.isOvhVm ? "muted" : badgeTone, icon });

export function vmToolsBadge(vm) {
    const unknown = ["muted", "fa-question-circle"];
    const badges = {
        guestToolsRunning: TOOLS_VERSIONS[vm.vmwareToolsVersion] || unknown,
        guestToolsExecutingScripts: ["warn", "fa-check"],
        guestToolsNotRunning: ["error", "fa-times"],
    };
    return badge(vm, badges[vm.vmwareTools] || unknown);
}

export function vmBackupBadge(vm) {
    if (!vm.backup) return badge(vm, ["error", "fa-times"]);
    if (!vm.backup.state) return badge(vm, ["muted", "fa-question-circle"]);
    const badges = { delivered: ["ok", "fa-check"], removed: ["warn", "fa-exclamation-triangle"] };
    return badge(vm, badges[vm.backup.state] || ["error", "fa-times"]);
}
