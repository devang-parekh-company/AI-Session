<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Struct;

use Shopware\Core\Framework\Struct\Struct;

class GetNotifiedConfig extends Struct
{
    public function __construct(
        public bool $replaceAddToCart,
        public bool $showEmailInput,
        public bool $showQuantityInput,
        public bool $show,
        public bool $showPrivacyStatement,
        public bool $allowFormForProductOnCloseout,
        public bool $canShowNotificationBell,
        public bool $showTitle
    ) {
    }
}
