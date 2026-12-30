# Reference: plugin scaffold templates

Open this file in step 4 of `SKILL.md`. Replace each `{{PluginName}}` with the PascalCase name and `{{vendor-name}}` with a lowercase Composer vendor name. Take the Shopware and PHP versions from `PROJECT-FACTS.json`.

## Folder tree

```
custom/plugins/{{PluginName}}/
├── composer.json
├── README.md
├── src/
│   ├── {{PluginName}}.php
│   └── Resources/
│       └── config/
│           └── services.xml
└── tests/
```

## composer.json

```json
{
    "name": "{{vendor-name}}/{{plugin-name-kebab}}",
    "description": "{{One-line description from the approved plan}}",
    "type": "shopware-platform-plugin",
    "version": "0.1.0",
    "license": "proprietary",
    "require": {
        "php": "~8.2.0 || ~8.3.0 || ~8.4.0 || ~8.5.0",
        "shopware/core": "~6.7.0"
    },
    "extra": {
        "shopware-plugin-class": "{{Vendor}}\\{{PluginName}}\\{{PluginName}}",
        "label": {
            "en-GB": "{{PluginName}}"
        }
    },
    "autoload": {
        "psr-4": {
            "{{Vendor}}\\{{PluginName}}\\": "src/"
        }
    }
}
```

Notes:
- The PHP range comes from `supportedByShopware` in `PROJECT-FACTS.json`. Update it if that value changes.
- `{{Vendor}}` is the approved vendor prefix. `PROJECT-FACTS.json` recommends a vendor prefix. If none has been approved, stop and ask (UNCERTAIN).

## Base plugin class: src/{{PluginName}}.php

```php
<?php declare(strict_types=1);

namespace {{Vendor}}\{{PluginName}};

use Shopware\Core\Framework\Plugin;

class {{PluginName}} extends Plugin
{
}
```

The class stays empty. Lifecycle methods (install, activate, uninstall) are added only in a later, approved change.

## services.xml: src/Resources/config/services.xml

```xml
<?xml version="1.0" encoding="UTF-8"?>
<container xmlns="http://symfony.com/schema/dic/services"
           xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
           xsi:schemaLocation="http://symfony.com/schema/dic/services https://symfony.com/schema/dic/services/services-1.0.xsd">

    <services>
    </services>
</container>
```

No services are registered by the skeleton.

## README.md

```markdown
# {{PluginName}}

{{One-line description from the approved plan}}

Status: skeleton only. No functionality has been added yet.
```
