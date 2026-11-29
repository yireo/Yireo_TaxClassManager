<?php

declare(strict_types=1);

namespace Yireo\TaxClassManager\Test\Integration\Component;

use Magento\Tax\Api\TaxClassManagementInterface;
use Magento\Tax\Model\ClassModel;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\TaxClassManager\Test\Integration\FixtureTrait\CreateTaxClass;
use Yireo\TaxClassManager\Test\Integration\FixtureTrait\DispatchLokiUpdate;

/**
 * Post grid actions to the Loki Components endpoint, like the tax class grid does
 */
#[DbIsolation(true)]
#[AppIsolation(true)]
#[AppArea('adminhtml')]
final class GridActionsTest extends AbstractBackendController
{
    use CreateTaxClass;
    use DispatchLokiUpdate;

    private const GRID_BLOCK = 'yireo-tax-class-manager.grid';

    protected $uri = 'backend/loki_components/index/html';

    public function testAclHasAccess(): void
    {
        $this->markTestSkipped('Access is covered by the grid controller tests');
    }

    public function testAclNoAccess(): void
    {
        $this->markTestSkipped('Access is covered by the grid controller tests');
    }

    public function testSearchShowsMatchingTaxClassesOnly(): void
    {
        $prefix = 'Grid Search ' . uniqid();
        $matchingClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER, $prefix . ' Match');
        $otherClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER);

        $this->dispatchGridUpdate(['search' => $prefix]);
        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString($matchingClass->getClassName(), $body);
        $this->assertStringNotContainsString($otherClass->getClassName(), $body);
    }

    public function testTypeFilterShowsTaxClassesOfThatTypeOnly(): void
    {
        $prefix = 'Grid Filter ' . uniqid();
        $customerClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER, $prefix . ' Customer');
        $productClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_PRODUCT, $prefix . ' Product');

        $this->dispatchGridUpdate([
            'search' => $prefix,
            'filters' => ['class_type' => TaxClassManagementInterface::TYPE_PRODUCT],
        ]);
        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString($productClass->getClassName(), $body);
        $this->assertStringNotContainsString($customerClass->getClassName(), $body);
    }

    /**
     * The grid has no inline editable columns, so the type of a tax class can not be changed from the grid
     */
    public function testInlineEditDoesNotChangeTaxClass(): void
    {
        $taxClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER);
        $taxClassId = (int)$taxClass->getClassId();

        foreach (['class_type' => TaxClassManagementInterface::TYPE_PRODUCT, 'class_name' => 'Inline'] as $property => $value) {
            $this->dispatchGridUpdate([
                'inline_edit' => ['identifier' => $taxClassId, 'property' => $property, 'value' => $value],
            ]);
            $this->resetRequest();
        }

        $storedTaxClass = $this->_objectManager->create(ClassModel::class)->load($taxClassId);
        $this->assertSame(TaxClassManagementInterface::TYPE_CUSTOMER, $storedTaxClass->getClassType());
        $this->assertSame($taxClass->getClassName(), $storedTaxClass->getClassName());
    }

    private function dispatchGridUpdate(array $update): void
    {
        $this->dispatchLokiUpdate(
            self::GRID_BLOCK,
            ['default', 'tax_class_manager_taxclass_grid'],
            $update,
            [],
            [self::GRID_BLOCK]
        );
    }
}
