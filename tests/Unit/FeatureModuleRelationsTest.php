<?php

namespace Tests\Unit;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Auth\Models\User;
use Modules\Merchant\Models\Merchant;
use Modules\Rental\Models\RentalRequest;
use PHPUnit\Framework\TestCase;

class FeatureModuleRelationsTest extends TestCase
{
    public function test_feature_models_keep_existing_morph_type_and_cross_module_relations(): void
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';

        try {
            $app->make(Kernel::class)->bootstrap();

            $this->assertSame('App\\Models\\User', (new User())->getMorphClass());
            $this->assertSame(User::class, Relation::getMorphedModel('App\\Models\\User'));
            $this->assertInstanceOf(HasMany::class, (new Merchant())->facilityReports());
            $this->assertInstanceOf(BelongsTo::class, (new RentalRequest())->slot());
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
