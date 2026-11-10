<?php

use PHPUnit\Framework\TestCase;

class ResourceForceDeleteWithModelTestResource {
    /**
     * @var array
     */
    public static $calls = [];

    /**
     * @var int
     */
    public $id;

    public function __construct($id) {
        $this->id = $id;
    }

    public function delete() {
        static::$calls[] = 'delete:' . $this->id;
    }

    public function forceDelete() {
        static::$calls[] = 'forceDelete:' . $this->id;
    }
}

class ResourceForceDeleteWithModelTestRelation {
    /**
     * @var bool
     */
    public $withTrashed = false;

    public function getModel() {
        return new CApp_Model_Resource();
    }

    public function withTrashed() {
        $this->withTrashed = true;

        return $this;
    }

    public function get() {
        return c::collect([new ResourceForceDeleteWithModelTestResource(1), new ResourceForceDeleteWithModelTestResource(2)]);
    }
}

class ResourceForceDeleteWithModelTestParent extends CModel implements CModel_HasResourceInterface {
    use CModel_SoftDelete_SoftDeleteTrait;
    use CModel_HasResource_HasResourceTrait;

    /**
     * @var string
     */
    protected $table = 'tabel_uji';

    /**
     * @var ResourceForceDeleteWithModelTestRelation
     */
    public $relation;

    public function resource() {
        if ($this->relation === null) {
            $this->relation = new ResourceForceDeleteWithModelTestRelation();
        }

        return $this->relation;
    }
}

/**
 * forceDelete induk soft-delete: resource ikut dihapus permanen (berkasnya juga) hanya bila
 * resource.force_delete_with_model menyala; bawaan tetap soft delete.
 */
class ResourceForceDeleteWithModelTest extends TestCase {
    protected function setUp(): void {
        ResourceForceDeleteWithModelTestResource::$calls = [];
    }

    protected function tearDown(): void {
        CConfig::instance('resource')->set('force_delete_with_model', false);
    }

    /**
     * @param bool $force
     *
     * @return ResourceForceDeleteWithModelTestParent
     */
    protected function fireDeleting($force) {
        $model = new ResourceForceDeleteWithModelTestParent();
        $property = new ReflectionProperty($model, 'forceDeleting');
        $property->setAccessible(true);
        $property->setValue($model, $force);
        $method = new ReflectionMethod($model, 'fireModelEvent');
        $method->setAccessible(true);
        $method->invoke($model, 'deleting');

        return $model;
    }

    public function testDefaultKeepsSoftDeletingResources() {
        $this->fireDeleting(true);

        $this->assertSame(['delete:1', 'delete:2'], ResourceForceDeleteWithModelTestResource::$calls);
    }

    public function testOptionForceDeletesResourcesIncludingTrashed() {
        CConfig::instance('resource')->set('force_delete_with_model', true);

        $model = $this->fireDeleting(true);

        $this->assertSame(['forceDelete:1', 'forceDelete:2'], ResourceForceDeleteWithModelTestResource::$calls);
        $this->assertTrue($model->relation->withTrashed);
    }

    public function testSoftDeleteOfParentLeavesResourcesAlone() {
        CConfig::instance('resource')->set('force_delete_with_model', true);

        $this->fireDeleting(false);

        $this->assertSame([], ResourceForceDeleteWithModelTestResource::$calls);
    }
}
