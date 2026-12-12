<?php

declare(strict_types=1);

namespace Modules\Media;

use Illuminate\Support\ServiceProvider;

// Concrete media services are resolved by the container; Identity owns its access contract.
final class MediaServiceProvider extends ServiceProvider {}
