<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Test\Integration\Fixture;

use Hryvinskyi\HeadTagManager\Model\HeadTagManager;

/**
 * A head tag manager a project puts in place of the module's own through a DI preference
 */
class ReplacementHeadTagManager extends HeadTagManager
{
}
