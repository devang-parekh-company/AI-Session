import ZeobvStockNotificationForm from './plugin/zeobv-stock-notification-form.plugin'
import PreLaunchFormPlugin from './plugin/prelaunch-form.plugin'

// Register via the existing PluginManager
const PluginManager = window.PluginManager

PluginManager.register(
    'ZeobvStockNotificationForm',
    ZeobvStockNotificationForm,
    '[data-zeobv-stock-notification-form]'
)

PluginManager.register(
    'PreLaunchForm',
    PreLaunchFormPlugin,
    '[data-prelaunch-form]'
)

// Necessary for the webpack hot module reloading server
if (module.hot) {
    module.hot.accept()
}
