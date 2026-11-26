<?php

namespace Nevadskiy\Position\Tests;

use Illuminate\Database\Eloquent\Model;
use Nevadskiy\Position\HasPosition;
use Nevadskiy\Position\Tests\App\Models\Category;
use PHPUnit\Framework\Attributes\Test;

/**
 * Regression tests for booting the trait. Laravel 13 throws a LogicException
 * when Model::observe() runs while the model is still booting.
 */
class BootTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Make sure every test exercises the first boot of the model.
        // Flush first: flushEventListeners() instantiates (and therefore boots) the model.
        Category::flushEventListeners();
        Model::clearBootedModels();
    }

    /**
     * @test
     */
    #[Test]
    public function it_can_be_instantiated_on_first_boot(): void
    {
        $category = new Category();

        static::assertInstanceOf(Category::class, $category);
    }

    /**
     * @test
     */
    #[Test]
    public function it_can_be_queried_on_first_boot(): void
    {
        static::assertCount(0, Category::query()->get());
    }

    /**
     * @test
     */
    #[Test]
    public function it_boots_a_model_that_was_never_loaded_before(): void
    {
        $model = new FreshlyBootedCategory();

        static::assertInstanceOf(FreshlyBootedCategory::class, $model);
        static::assertTrue($model->hasGlobalScope(\Nevadskiy\Position\PositioningScope::class));
    }

    /**
     * @test
     */
    #[Test]
    public function it_registers_position_observer_events_once_booted(): void
    {
        new Category();

        $dispatcher = Category::getEventDispatcher();

        foreach (['saving', 'created', 'updated', 'deleted'] as $event) {
            static::assertTrue(
                $dispatcher->hasListeners("eloquent.{$event}: ".Category::class),
                "Expected a listener for the [{$event}] event."
            );
        }
    }

    /**
     * @test
     */
    #[Test]
    public function it_positions_models_created_on_first_boot(): void
    {
        $first = Category::query()->create();
        $second = Category::query()->create();

        static::assertSame(0, $first->fresh()->position);
        static::assertSame(1, $second->fresh()->position);
    }

    /**
     * @test
     */
    #[Test]
    public function it_registers_the_observer_only_once(): void
    {
        new Category();
        new Category();
        Category::query()->create();

        $listeners = Category::getEventDispatcher()->getListeners('eloquent.created: '.Category::class);

        static::assertCount(1, $listeners);
    }

    /**
     * @test
     */
    #[Test]
    public function it_shifts_positions_after_delete_on_first_boot(): void
    {
        $a = Category::query()->create();
        $b = Category::query()->create();
        $c = Category::query()->create();

        $b->delete();

        static::assertSame(0, $a->fresh()->position);
        static::assertSame(1, $c->fresh()->position);
    }
}

class FreshlyBootedCategory extends Model
{
    use HasPosition;

    protected $table = 'categories';

    protected $guarded = [];
}
